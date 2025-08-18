<?php
/**
 * Templates Management Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PS_Templates {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('ps_render_templates_page', array($this, 'render_templates_page'));
        add_action('wp_ajax_ps_save_template', array($this, 'save_template'));
        add_action('wp_ajax_ps_delete_template', array($this, 'delete_template'));
        add_action('wp_ajax_ps_get_template', array($this, 'get_template'));
    }
    
    /**
     * Render templates management page
     */
    public function render_templates_page() {
        $templates = ps_get_templates();
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        $template_id = isset($_GET['template']) ? sanitize_key($_GET['template']) : '';
        
        switch ($action) {
            case 'edit':
            case 'add':
                $this->render_template_form($action, $template_id);
                break;
            default:
                $this->render_templates_list($templates);
                break;
        }
    }
    
    /**
     * Render templates list
     */
    private function render_templates_list($templates) {
        ?>
        <div class="wrap">
            <h1>
                <?php _e('Manage Templates', 'prints-spirit-generator'); ?>
                <a href="<?php echo admin_url('admin.php?page=ps-templates&action=add'); ?>" class="page-title-action"><?php _e('Add New', 'prints-spirit-generator'); ?></a>
            </h1>
            
            <div class="ps-templates-list">
                <?php if (empty($templates)): ?>
                    <div class="notice notice-info">
                        <p><?php _e('No templates found. Add your first template to get started.', 'prints-spirit-generator'); ?></p>
                    </div>
                <?php else: ?>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th><?php _e('Name', 'prints-spirit-generator'); ?></th>
                                <th><?php _e('Description', 'prints-spirit-generator'); ?></th>
                                <th><?php _e('Category', 'prints-spirit-generator'); ?></th>
                                <th><?php _e('Fields', 'prints-spirit-generator'); ?></th>
                                <th><?php _e('Actions', 'prints-spirit-generator'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($templates as $id => $template): ?>
                                <tr>
                                    <td><strong><?php echo esc_html($template['name']); ?></strong></td>
                                    <td><?php echo esc_html($template['description']); ?></td>
                                    <td><?php echo esc_html($template['category']); ?></td>
                                    <td><?php echo count($template['fields']); ?></td>
                                    <td>
                                        <a href="<?php echo admin_url('admin.php?page=ps-templates&action=edit&template=' . $id); ?>" class="button button-small"><?php _e('Edit', 'prints-spirit-generator'); ?></a>
                                        <button type="button" class="button button-small delete-template" data-template-id="<?php echo esc_attr($id); ?>"><?php _e('Delete', 'prints-spirit-generator'); ?></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('.delete-template').on('click', function() {
                if (!confirm('<?php _e('Are you sure you want to delete this template?', 'prints-spirit-generator'); ?>')) {
                    return;
                }
                
                var templateId = $(this).data('template-id');
                var row = $(this).closest('tr');
                
                $.post(ajaxurl, {
                    action: 'ps_delete_template',
                    template_id: templateId,
                    nonce: '<?php echo wp_create_nonce('ps_delete_template'); ?>'
                }, function(response) {
                    if (response.success) {
                        row.fadeOut();
                    } else {
                        alert(response.data);
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render template form
     */
    private function render_template_form($action, $template_id) {
        $template = array();
        $is_edit = ($action === 'edit' && $template_id);
        
        if ($is_edit) {
            $template = ps_get_template($template_id);
            if (!$template) {
                wp_die(__('Template not found', 'prints-spirit-generator'));
            }
        }
        
        // Default template structure
        $default_template = array(
            'name' => '',
            'description' => '',
            'category' => '',
            'placid_template_id' => '',
            'fields' => array()
        );
        
        $template = array_merge($default_template, $template);
        ?>
        <div class="wrap">
            <h1>
                <?php echo $is_edit ? __('Edit Template', 'prints-spirit-generator') : __('Add New Template', 'prints-spirit-generator'); ?>
                <a href="<?php echo admin_url('admin.php?page=ps-templates'); ?>" class="page-title-action"><?php _e('Back to Templates', 'prints-spirit-generator'); ?></a>
            </h1>
            
            <form id="template-form" method="post">
                <table class="form-table">
                    <tr>
                        <th><label for="template-name"><?php _e('Template Name', 'prints-spirit-generator'); ?></label></th>
                        <td><input type="text" id="template-name" name="name" value="<?php echo esc_attr($template['name']); ?>" class="regular-text" required /></td>
                    </tr>
                    <tr>
                        <th><label for="template-description"><?php _e('Description', 'prints-spirit-generator'); ?></label></th>
                        <td><textarea id="template-description" name="description" class="large-text" rows="3"><?php echo esc_textarea($template['description']); ?></textarea></td>
                    </tr>
                    <tr>
                        <th><label for="template-category"><?php _e('Category', 'prints-spirit-generator'); ?></label></th>
                        <td><input type="text" id="template-category" name="category" value="<?php echo esc_attr($template['category']); ?>" class="regular-text" /></td>
                    </tr>
                    <tr>
                        <th><label for="placid-template-id"><?php _e('Placid Template ID', 'prints-spirit-generator'); ?></label></th>
                        <td><input type="text" id="placid-template-id" name="placid_template_id" value="<?php echo esc_attr($template['placid_template_id']); ?>" class="regular-text" required /></td>
                    </tr>
                </table>
                
                <h2><?php _e('Template Fields', 'prints-spirit-generator'); ?></h2>
                <div id="template-fields">
                    <?php if (!empty($template['fields'])): ?>
                        <?php foreach ($template['fields'] as $field_name => $field_data): ?>
                            <?php $this->render_field_row($field_name, $field_data); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <p>
                    <button type="button" id="add-field" class="button"><?php _e('Add Field', 'prints-spirit-generator'); ?></button>
                </p>
                
                <p class="submit">
                    <input type="submit" class="button button-primary" value="<?php echo $is_edit ? __('Update Template', 'prints-spirit-generator') : __('Save Template', 'prints-spirit-generator'); ?>" />
                    <input type="hidden" name="action" value="ps_save_template" />
                    <input type="hidden" name="template_id" value="<?php echo esc_attr($template_id); ?>" />
                    <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ps_save_template'); ?>" />
                </p>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            var fieldIndex = <?php echo count($template['fields']); ?>;
            
            // Add new field
            $('#add-field').on('click', function() {
                var fieldHtml = <?php echo json_encode($this->get_field_row_html('', array())); ?>;
                fieldHtml = fieldHtml.replace(/FIELD_INDEX/g, fieldIndex);
                $('#template-fields').append(fieldHtml);
                fieldIndex++;
            });
            
            // Remove field
            $(document).on('click', '.remove-field', function() {
                $(this).closest('.field-row').remove();
            });
            
            // Submit form
            $('#template-form').on('submit', function(e) {
                e.preventDefault();
                
                var formData = $(this).serialize();
                
                // Collect field data
                var fields = {};
                $('.field-row').each(function() {
                    var fieldName = $(this).find('.field-name').val();
                    if (fieldName) {
                        fields[fieldName] = {
                            type: $(this).find('.field-type').val(),
                            label: $(this).find('.field-label').val(),
                            required: $(this).find('.field-required').is(':checked'),
                            placeholder: $(this).find('.field-placeholder').val(),
                            description: $(this).find('.field-description').val()
                        };
                    }
                });
                
                formData += '&fields=' + encodeURIComponent(JSON.stringify(fields));
                
                $.post(ajaxurl, formData, function(response) {
                    if (response.success) {
                        alert('<?php _e('Template saved successfully!', 'prints-spirit-generator'); ?>');
                        window.location.href = '<?php echo admin_url('admin.php?page=ps-templates'); ?>';
                    } else {
                        alert(response.data);
                    }
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render field row
     */
    private function render_field_row($field_name, $field_data) {
        echo $this->get_field_row_html($field_name, $field_data);
    }
    
    /**
     * Get field row HTML
     */
    private function get_field_row_html($field_name = '', $field_data = array()) {
        $field_data = array_merge(array(
            'type' => 'text',
            'label' => '',
            'required' => false,
            'placeholder' => '',
            'description' => ''
        ), $field_data);
        
        ob_start();
        ?>
        <div class="field-row" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 10px; background: #f9f9f9;">
            <table class="form-table">
                <tr>
                    <th><label><?php _e('Field Name', 'prints-spirit-generator'); ?></label></th>
                    <td><input type="text" class="field-name" value="<?php echo esc_attr($field_name); ?>" placeholder="field_name" /></td>
                </tr>
                <tr>
                    <th><label><?php _e('Field Type', 'prints-spirit-generator'); ?></label></th>
                    <td>
                        <select class="field-type">
                            <option value="text" <?php selected($field_data['type'], 'text'); ?>><?php _e('Text', 'prints-spirit-generator'); ?></option>
                            <option value="textarea" <?php selected($field_data['type'], 'textarea'); ?>><?php _e('Textarea', 'prints-spirit-generator'); ?></option>
                            <option value="url" <?php selected($field_data['type'], 'url'); ?>><?php _e('URL', 'prints-spirit-generator'); ?></option>
                            <option value="number" <?php selected($field_data['type'], 'number'); ?>><?php _e('Number', 'prints-spirit-generator'); ?></option>
                            <option value="color" <?php selected($field_data['type'], 'color'); ?>><?php _e('Color', 'prints-spirit-generator'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th><label><?php _e('Label', 'prints-spirit-generator'); ?></label></th>
                    <td><input type="text" class="field-label" value="<?php echo esc_attr($field_data['label']); ?>" /></td>
                </tr>
                <tr>
                    <th><label><?php _e('Required', 'prints-spirit-generator'); ?></label></th>
                    <td><input type="checkbox" class="field-required" <?php checked($field_data['required']); ?> /></td>
                </tr>
                <tr>
                    <th><label><?php _e('Placeholder', 'prints-spirit-generator'); ?></label></th>
                    <td><input type="text" class="field-placeholder" value="<?php echo esc_attr($field_data['placeholder']); ?>" /></td>
                </tr>
                <tr>
                    <th><label><?php _e('Description', 'prints-spirit-generator'); ?></label></th>
                    <td><input type="text" class="field-description" value="<?php echo esc_attr($field_data['description']); ?>" /></td>
                </tr>
            </table>
            <p><button type="button" class="button remove-field"><?php _e('Remove Field', 'prints-spirit-generator'); ?></button></p>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Save template via AJAX
     */
    public function save_template() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['nonce'], 'ps_save_template')) {
            wp_send_json_error(__('Security check failed', 'prints-spirit-generator'));
        }
        
        $template_id = sanitize_key($_POST['template_id']);
        $is_new = empty($template_id);
        
        if ($is_new) {
            $template_id = sanitize_key($_POST['name']);
        }
        
        $template_data = array(
            'name' => sanitize_text_field($_POST['name']),
            'description' => sanitize_textarea_field($_POST['description']),
            'category' => sanitize_text_field($_POST['category']),
            'placid_template_id' => sanitize_text_field($_POST['placid_template_id']),
            'fields' => array()
        );
        
        // Process fields
        if (!empty($_POST['fields'])) {
            $fields = json_decode(stripslashes($_POST['fields']), true);
            if ($fields) {
                foreach ($fields as $field_name => $field_data) {
                    $template_data['fields'][sanitize_key($field_name)] = array(
                        'type' => sanitize_text_field($field_data['type']),
                        'label' => sanitize_text_field($field_data['label']),
                        'required' => (bool) $field_data['required'],
                        'placeholder' => sanitize_text_field($field_data['placeholder']),
                        'description' => sanitize_text_field($field_data['description'])
                    );
                }
            }
        }
        
        // Save template
        $templates = ps_get_templates();
        $templates[$template_id] = $template_data;
        
        if (ps_update_templates($templates)) {
            wp_send_json_success(__('Template saved successfully!', 'prints-spirit-generator'));
        } else {
            wp_send_json_error(__('Failed to save template', 'prints-spirit-generator'));
        }
    }
    
    /**
     * Delete template via AJAX
     */
    public function delete_template() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['nonce'], 'ps_delete_template')) {
            wp_send_json_error(__('Security check failed', 'prints-spirit-generator'));
        }
        
        $template_id = sanitize_key($_POST['template_id']);
        $templates = ps_get_templates();
        
        if (isset($templates[$template_id])) {
            unset($templates[$template_id]);
            
            if (ps_update_templates($templates)) {
                wp_send_json_success(__('Template deleted successfully!', 'prints-spirit-generator'));
            } else {
                wp_send_json_error(__('Failed to delete template', 'prints-spirit-generator'));
            }
        } else {
            wp_send_json_error(__('Template not found', 'prints-spirit-generator'));
        }
    }
    
    /**
     * Get template via AJAX
     */
    public function get_template() {
        if (!wp_verify_nonce($_POST['nonce'], 'ps_get_template')) {
            wp_send_json_error(__('Security check failed', 'prints-spirit-generator'));
        }
        
        $template_id = sanitize_key($_POST['template_id']);
        $template = ps_get_template($template_id);
        
        if ($template) {
            wp_send_json_success($template);
        } else {
            wp_send_json_error(__('Template not found', 'prints-spirit-generator'));
        }
    }
}