/**
 * P&S Generator Public JavaScript
 */

(function($) {
    'use strict';
    
    /**
     * Main application object
     */
    var PSGenerator = {
        
        // Configuration
        config: {
            templates: {},
            currentTemplate: null,
            isGenerating: false
        },
        
        // Cache DOM elements
        cache: {
            container: null,
            templateSelector: null,
            formSection: null,
            form: null,
            formFields: null,
            templateName: null,
            submitBtn: null,
            loading: null,
            result: null,
            downloadBtn: null,
            ctaBanner: null
        },
        
        /**
         * Initialize the application
         */
        init: function() {
            this.cacheElements();
            this.bindEvents();
            this.loadTemplates();
            this.initializeGates();
        },
        
        /**
         * Cache DOM elements
         */
        cacheElements: function() {
            this.cache.container = $('#ps-form-container');
            this.cache.templateSelector = $('.ps-template-selector');
            this.cache.formSection = $('.ps-form-section');
            this.cache.form = $('#ps-generator-form');
            this.cache.formFields = $('#ps-form-fields');
            this.cache.templateName = $('.ps-selected-template-name');
            this.cache.submitBtn = $('.ps-submit-btn');
            this.cache.loading = $('.ps-loading');
            this.cache.result = $('.ps-result');
            this.cache.downloadBtn = $('.ps-download-btn');
            this.cache.ctaBanner = $('.ps-cta-banner');
        },
        
        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;
            
            // Template selection
            $(document).on('click', '.ps-select-template', function(e) {
                e.preventDefault();
                var templateId = $(this).closest('.ps-template-card').data('template-id');
                self.selectTemplate(templateId);
            });
            
            // Change template
            $(document).on('click', '.ps-change-template', function(e) {
                e.preventDefault();
                self.showTemplateSelector();
            });
            
            // Form submission
            this.cache.form.on('submit', function(e) {
                e.preventDefault();
                self.submitForm();
            });
            
            // Real-time validation
            $(document).on('input change', '.ps-form-fields input, .ps-form-fields textarea, .ps-form-fields select', function() {
                self.validateField($(this));
            });
            
            // CTA actions
            $(document).on('click', '.ps-cta-not-now', function(e) {
                e.preventDefault();
                self.handleNotNow();
            });
            
            $(document).on('click', '.ps-cta-close', function(e) {
                e.preventDefault();
                self.handleClose();
            });
        },
        
        /**
         * Load templates via AJAX
         */
        loadTemplates: function() {
            var self = this;
            
            // Get templates from localized data or make AJAX request
            if (typeof ps_templates !== 'undefined') {
                this.config.templates = ps_templates;
            } else {
                // Fallback: could load via REST API if needed
                console.log('Templates not loaded');
            }
        },
        
        /**
         * Select a template
         */
        selectTemplate: function(templateId) {
            var template = this.config.templates[templateId];
            if (!template) {
                this.showError(ps_ajax.i18n.error);
                return;
            }
            
            this.config.currentTemplate = templateId;
            this.cache.templateName.text(template.name);
            this.buildForm(template);
            this.showFormSection();
            this.hideResult();
        },
        
        /**
         * Show template selector
         */
        showTemplateSelector: function() {
            this.cache.templateSelector.show();
            this.cache.formSection.hide();
            this.config.currentTemplate = null;
        },
        
        /**
         * Show form section
         */
        showFormSection: function() {
            this.cache.templateSelector.hide();
            this.cache.formSection.show();
        },
        
        /**
         * Build form fields based on template
         */
        buildForm: function(template) {
            var html = '';
            var self = this;
            
            $.each(template.fields, function(fieldName, fieldConfig) {
                html += self.buildFieldHtml(fieldName, fieldConfig);
            });
            
            this.cache.formFields.html(html);
        },
        
        /**
         * Build individual field HTML
         */
        buildFieldHtml: function(fieldName, fieldConfig) {
            var required = fieldConfig.required ? 'required' : '';
            var requiredClass = fieldConfig.required ? 'required' : '';
            var placeholder = fieldConfig.placeholder || '';
            var description = fieldConfig.description || '';
            
            var html = '<div class="ps-field-group">';
            html += '<label for="ps-field-' + fieldName + '" class="' + requiredClass + '">' + fieldConfig.label + '</label>';
            
            switch (fieldConfig.type) {
                case 'textarea':
                    html += '<textarea id="ps-field-' + fieldName + '" name="' + fieldName + '" placeholder="' + placeholder + '" ' + required + '></textarea>';
                    break;
                case 'url':
                    html += '<input type="url" id="ps-field-' + fieldName + '" name="' + fieldName + '" placeholder="' + placeholder + '" ' + required + ' />';
                    break;
                case 'number':
                    html += '<input type="number" id="ps-field-' + fieldName + '" name="' + fieldName + '" placeholder="' + placeholder + '" ' + required + ' />';
                    break;
                case 'color':
                    html += '<input type="color" id="ps-field-' + fieldName + '" name="' + fieldName + '" ' + required + ' />';
                    break;
                default:
                    html += '<input type="text" id="ps-field-' + fieldName + '" name="' + fieldName + '" placeholder="' + placeholder + '" ' + required + ' />';
                    break;
            }
            
            if (description) {
                html += '<div class="field-description">' + description + '</div>';
            }
            
            html += '<div class="ps-field-error" id="ps-error-' + fieldName + '"></div>';
            html += '</div>';
            
            return html;
        },
        
        /**
         * Validate individual field
         */
        validateField: function($field) {
            var fieldName = $field.attr('name');
            var value = $field.val();
            var $error = $('#ps-error-' + fieldName);
            var isValid = true;
            var errorMessage = '';
            
            // Required field validation
            if ($field.prop('required') && !value.trim()) {
                isValid = false;
                errorMessage = ps_ajax.i18n.fill_required;
            }
            
            // URL validation
            if (isValid && $field.attr('type') === 'url' && value) {
                var urlPattern = /^https:\/\/.+/;
                if (!urlPattern.test(value)) {
                    isValid = false;
                    errorMessage = ps_ajax.i18n.invalid_url;
                }
            }
            
            // Show/hide error
            if (isValid) {
                $error.hide().text('');
                $field.removeClass('error');
            } else {
                $error.show().text(errorMessage);
                $field.addClass('error');
            }
            
            return isValid;
        },
        
        /**
         * Validate entire form
         */
        validateForm: function() {
            var self = this;
            var isValid = true;
            
            this.cache.formFields.find('input, textarea, select').each(function() {
                if (!self.validateField($(this))) {
                    isValid = false;
                }
            });
            
            return isValid;
        },
        
        /**
         * Submit form
         */
        submitForm: function() {
            if (this.config.isGenerating) {
                return;
            }
            
            if (!this.config.currentTemplate) {
                this.showError(ps_ajax.i18n.select_template);
                return;
            }
            
            if (!this.validateForm()) {
                return;
            }
            
            this.config.isGenerating = true;
            this.showLoading();
            this.hideResult();
            
            var formData = this.getFormData();
            
            $.ajax({
                url: ps_ajax.rest_url + 'render',
                type: 'POST',
                data: {
                    template_id: this.config.currentTemplate,
                    form_data: formData,
                    nonce: ps_ajax.nonce,
                    honeypot: $('input[name="website"]').val()
                },
                success: this.handleSuccess.bind(this),
                error: this.handleError.bind(this),
                complete: this.handleComplete.bind(this)
            });
        },
        
        /**
         * Get form data
         */
        getFormData: function() {
            var data = {};
            
            this.cache.formFields.find('input, textarea, select').each(function() {
                var $field = $(this);
                var name = $field.attr('name');
                if (name) {
                    data[name] = $field.val();
                }
            });
            
            return data;
        },
        
        /**
         * Handle successful response
         */
        handleSuccess: function(response) {
            if (response.success) {
                this.showSuccess(response.file_url);
                this.loadCTA();
            } else {
                this.showError(response.message || ps_ajax.i18n.error);
            }
        },
        
        /**
         * Handle error response
         */
        handleError: function(xhr) {
            var message = ps_ajax.i18n.error;
            
            if (xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            } else if (xhr.status === 429) {
                message = ps_ajax.i18n.rate_limit;
            }
            
            this.showError(message);
        },
        
        /**
         * Handle request completion
         */
        handleComplete: function() {
            this.config.isGenerating = false;
            this.hideLoading();
        },
        
        /**
         * Show loading state
         */
        showLoading: function() {
            this.cache.submitBtn.prop('disabled', true);
            this.cache.loading.show();
        },
        
        /**
         * Hide loading state
         */
        hideLoading: function() {
            this.cache.submitBtn.prop('disabled', false);
            this.cache.loading.hide();
        },
        
        /**
         * Show success message
         */
        showSuccess: function(fileUrl) {
            this.cache.downloadBtn.attr('href', fileUrl);
            this.cache.result.find('.ps-success').show();
            this.cache.result.find('.ps-error').hide();
            this.cache.result.show();
            
            // Scroll to result
            $('html, body').animate({
                scrollTop: this.cache.result.offset().top - 20
            }, 500);
        },
        
        /**
         * Show error message
         */
        showError: function(message) {
            this.cache.result.find('.ps-error-message').text(message);
            this.cache.result.find('.ps-error').show();
            this.cache.result.find('.ps-success').hide();
            this.cache.result.show();
        },
        
        /**
         * Hide result
         */
        hideResult: function() {
            this.cache.result.hide();
            this.cache.ctaBanner.hide();
        },
        
        /**
         * Load CTA banner
         */
        loadCTA: function() {
            // Check if CTA should be shown (not implemented in this example)
            // This would check localStorage for previous dismissals, etc.
            setTimeout(this.showCTA.bind(this), 2000);
        },
        
        /**
         * Show CTA banner
         */
        showCTA: function() {
            var downloadUrl = ''; // Get from settings
            var notNowUrl = ''; // Get from settings
            
            if (!downloadUrl && !notNowUrl) {
                return;
            }
            
            var html = '<h5>Love this tool?</h5>';
            html += '<p>Get access to more templates and features!</p>';
            html += '<div class="ps-cta-actions">';
            
            if (downloadUrl) {
                html += '<a href="' + downloadUrl + '" class="ps-cta-btn ps-cta-primary" target="_blank">Learn More</a>';
            }
            
            html += '<button type="button" class="ps-cta-btn ps-cta-secondary ps-cta-not-now">Not Now</button>';
            html += '<button type="button" class="ps-cta-btn ps-cta-secondary ps-cta-close">Close Page</button>';
            html += '</div>';
            
            this.cache.ctaBanner.html(html).show();
        },
        
        /**
         * Handle "Not Now" action
         */
        handleNotNow: function() {
            this.cache.ctaBanner.hide();
            
            // Set localStorage to remember choice
            localStorage.setItem('ps_cta_dismissed', Date.now());
            
            // Redirect if URL is configured
            var notNowUrl = ''; // Get from settings
            if (notNowUrl) {
                window.location.href = notNowUrl;
            }
        },
        
        /**
         * Handle "Close" action
         */
        handleClose: function() {
            if (confirm('Are you sure you want to close this page?')) {
                window.close();
            }
        },
        
        /**
         * Initialize gates
         */
        initializeGates: function() {
            this.initPasswordGate();
            this.initTokenGate();
        },
        
        /**
         * Initialize password gate
         */
        initPasswordGate: function() {
            $('#ps-password-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $error = $('.ps-gate-error');
                var password = $form.find('input[name="password"]').val();
                var nonce = $form.find('input[name="nonce"]').val();
                
                $.post(ps_ajax.ajax_url, {
                    action: 'ps_verify_password',
                    password: password,
                    nonce: nonce
                }, function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        $error.text(response.data).show();
                    }
                });
            });
        },
        
        /**
         * Initialize token gate
         */
        initTokenGate: function() {
            $('#ps-token-form').on('submit', function(e) {
                e.preventDefault();
                
                var $form = $(this);
                var $error = $('.ps-gate-error');
                var token = $form.find('input[name="token"]').val();
                var nonce = $form.find('input[name="nonce"]').val();
                
                $.post(ps_ajax.ajax_url, {
                    action: 'ps_verify_token',
                    token: token,
                    nonce: nonce
                }, function(response) {
                    if (response.success) {
                        location.reload();
                    } else {
                        $error.text(response.data).show();
                    }
                });
            });
        }
    };
    
    /**
     * Initialize when document is ready
     */
    $(document).ready(function() {
        if ($('.ps-posters-form').length) {
            PSGenerator.init();
        }
    });
    
    /**
     * Expose PSGenerator globally for debugging
     */
    window.PSGenerator = PSGenerator;
    
})(jQuery);