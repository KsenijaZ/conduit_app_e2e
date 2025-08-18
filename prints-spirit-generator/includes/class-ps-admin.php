<?php
/**
 * Admin Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PS_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'admin_init'));
        add_action('wp_ajax_ps_test_storage', array($this, 'test_storage'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            __('P&S Generator', 'prints-spirit-generator'),
            __('P&S Generator', 'prints-spirit-generator'),
            'manage_options',
            'ps-generator',
            array($this, 'admin_page'),
            'dashicons-pdf',
            30
        );
        
        add_submenu_page(
            'ps-generator',
            __('Settings', 'prints-spirit-generator'),
            __('Settings', 'prints-spirit-generator'),
            'manage_options',
            'ps-settings',
            array($this, 'settings_page')
        );
        
        add_submenu_page(
            'ps-generator',
            __('Templates', 'prints-spirit-generator'),
            __('Templates', 'prints-spirit-generator'),
            'manage_options',
            'ps-templates',
            array($this, 'templates_page')
        );
    }
    
    /**
     * Initialize admin settings
     */
    public function admin_init() {
        register_setting('ps_settings_group', 'ps_settings', array($this, 'sanitize_settings'));
        
        // Settings sections
        add_settings_section(
            'ps_api_section',
            __('API Configuration', 'prints-spirit-generator'),
            array($this, 'api_section_callback'),
            'ps-settings'
        );
        
        add_settings_section(
            'ps_storage_section',
            __('Storage Configuration', 'prints-spirit-generator'),
            array($this, 'storage_section_callback'),
            'ps-settings'
        );
        
        add_settings_section(
            'ps_security_section',
            __('Security Settings', 'prints-spirit-generator'),
            array($this, 'security_section_callback'),
            'ps-settings'
        );
        
        add_settings_section(
            'ps_cta_section',
            __('CTA Settings', 'prints-spirit-generator'),
            array($this, 'cta_section_callback'),
            'ps-settings'
        );
        
        // Settings fields
        $this->add_settings_fields();
    }
    
    /**
     * Add settings fields
     */
    private function add_settings_fields() {
        // API fields
        add_settings_field(
            'placid_api_key',
            __('Placid API Key', 'prints-spirit-generator'),
            array($this, 'text_field_callback'),
            'ps-settings',
            'ps_api_section',
            array('field' => 'placid_api_key', 'type' => 'password')
        );
        
        // Storage fields
        add_settings_field(
            'storage_mode',
            __('Storage Mode', 'prints-spirit-generator'),
            array($this, 'select_field_callback'),
            'ps-settings',
            'ps_storage_section',
            array(
                'field' => 'storage_mode',
                'options' => array(
                    'media' => __('Media Library', 'prints-spirit-generator'),
                    'public' => __('Public Directory', 'prints-spirit-generator'),
                    'private' => __('Private Directory', 'prints-spirit-generator')
                )
            )
        );
        
        add_settings_field(
            'public_directory',
            __('Public Directory', 'prints-spirit-generator'),
            array($this, 'text_field_callback'),
            'ps-settings',
            'ps_storage_section',
            array('field' => 'public_directory', 'description' => __('Relative to uploads directory', 'prints-spirit-generator'))
        );
        
        add_settings_field(
            'private_directory',
            __('Private Directory', 'prints-spirit-generator'),
            array($this, 'text_field_callback'),
            'ps-settings',
            'ps_storage_section',
            array('field' => 'private_directory', 'description' => __('Relative to wp-content directory', 'prints-spirit-generator'))
        );
        
        add_settings_field(
            'retention_days',
            __('File Retention (days)', 'prints-spirit-generator'),
            array($this, 'number_field_callback'),
            'ps-settings',
            'ps_storage_section',
            array('field' => 'retention_days', 'min' => 1, 'max' => 365)
        );
        
        // Security fields
        add_settings_field(
            'global_password',
            __('Global Password', 'prints-spirit-generator'),
            array($this, 'text_field_callback'),
            'ps-settings',
            'ps_security_section',
            array('field' => 'global_password', 'type' => 'password')
        );
        
        // CTA fields
        add_settings_field(
            'cta_download_url',
            __('Download CTA URL', 'prints-spirit-generator'),
            array($this, 'url_field_callback'),
            'ps-settings',
            'ps_cta_section',
            array('field' => 'cta_download_url')
        );
        
        add_settings_field(
            'cta_not_now_url',
            __('Not Now CTA URL', 'prints-spirit-generator'),
            array($this, 'url_field_callback'),
            'ps-settings',
            'ps_cta_section',
            array('field' => 'cta_not_now_url')
        );
        
        add_settings_field(
            'cta_hide_days',
            __('CTA Hide Days', 'prints-spirit-generator'),
            array($this, 'number_field_callback'),
            'ps-settings',
            'ps_cta_section',
            array('field' => 'cta_hide_days', 'min' => 1, 'max' => 365)
        );
    }
    
    /**
     * Section callbacks
     */
    public function api_section_callback() {
        echo '<p>' . __('Configure your Placid API settings.', 'prints-spirit-generator') . '</p>';
    }
    
    public function storage_section_callback() {
        echo '<p>' . __('Configure how generated files are stored.', 'prints-spirit-generator') . '</p>';
        echo '<button type="button" id="test-storage" class="button">' . __('Test Storage', 'prints-spirit-generator') . '</button>';
        echo '<div id="storage-test-result"></div>';
    }
    
    public function security_section_callback() {
        echo '<p>' . __('Configure security settings.', 'prints-spirit-generator') . '</p>';
    }
    
    public function cta_section_callback() {
        echo '<p>' . __('Configure call-to-action URLs and behavior.', 'prints-spirit-generator') . '</p>';
    }
    
    /**
     * Field callbacks
     */
    public function text_field_callback($args) {
        $settings = ps_get_settings();
        $value = isset($settings[$args['field']]) ? $settings[$args['field']] : '';
        $type = isset($args['type']) ? $args['type'] : 'text';
        
        echo '<input type="' . $type . '" id="' . $args['field'] . '" name="ps_settings[' . $args['field'] . ']" value="' . esc_attr($value) . '" class="regular-text" />';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . $args['description'] . '</p>';
        }
    }
    
    public function url_field_callback($args) {
        $settings = ps_get_settings();
        $value = isset($settings[$args['field']]) ? $settings[$args['field']] : '';
        
        echo '<input type="url" id="' . $args['field'] . '" name="ps_settings[' . $args['field'] . ']" value="' . esc_attr($value) . '" class="regular-text" />';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . $args['description'] . '</p>';
        }
    }
    
    public function number_field_callback($args) {
        $settings = ps_get_settings();
        $value = isset($settings[$args['field']]) ? $settings[$args['field']] : '';
        $min = isset($args['min']) ? $args['min'] : '';
        $max = isset($args['max']) ? $args['max'] : '';
        
        echo '<input type="number" id="' . $args['field'] . '" name="ps_settings[' . $args['field'] . ']" value="' . esc_attr($value) . '" min="' . $min . '" max="' . $max . '" class="small-text" />';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . $args['description'] . '</p>';
        }
    }
    
    public function select_field_callback($args) {
        $settings = ps_get_settings();
        $value = isset($settings[$args['field']]) ? $settings[$args['field']] : '';
        
        echo '<select id="' . $args['field'] . '" name="ps_settings[' . $args['field'] . ']">';
        foreach ($args['options'] as $option_value => $option_label) {
            echo '<option value="' . esc_attr($option_value) . '"' . selected($value, $option_value, false) . '>' . esc_html($option_label) . '</option>';
        }
        echo '</select>';
        
        if (isset($args['description'])) {
            echo '<p class="description">' . $args['description'] . '</p>';
        }
    }
    
    /**
     * Sanitize settings
     */
    public function sanitize_settings($input) {
        $sanitized = array();
        
        if (isset($input['placid_api_key'])) {
            $sanitized['placid_api_key'] = sanitize_text_field($input['placid_api_key']);
        }
        
        if (isset($input['storage_mode'])) {
            $allowed_modes = array('media', 'public', 'private');
            $sanitized['storage_mode'] = in_array($input['storage_mode'], $allowed_modes) ? $input['storage_mode'] : 'media';
        }
        
        if (isset($input['public_directory'])) {
            $sanitized['public_directory'] = sanitize_file_name($input['public_directory']);
        }
        
        if (isset($input['private_directory'])) {
            $sanitized['private_directory'] = sanitize_file_name($input['private_directory']);
        }
        
        if (isset($input['retention_days'])) {
            $sanitized['retention_days'] = max(1, min(365, intval($input['retention_days'])));
        }
        
        if (isset($input['cta_download_url'])) {
            $sanitized['cta_download_url'] = esc_url_raw($input['cta_download_url']);
        }
        
        if (isset($input['cta_not_now_url'])) {
            $sanitized['cta_not_now_url'] = esc_url_raw($input['cta_not_now_url']);
        }
        
        if (isset($input['global_password'])) {
            $sanitized['global_password'] = sanitize_text_field($input['global_password']);
        }
        
        if (isset($input['cta_hide_days'])) {
            $sanitized['cta_hide_days'] = max(1, min(365, intval($input['cta_hide_days'])));
        }
        
        return $sanitized;
    }
    
    /**
     * Admin page
     */
    public function admin_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('P&S Generator', 'prints-spirit-generator'); ?></h1>
            <div class="ps-dashboard">
                <div class="ps-stats">
                    <h2><?php _e('Statistics', 'prints-spirit-generator'); ?></h2>
                    <?php $this->display_stats(); ?>
                </div>
                <div class="ps-quick-actions">
                    <h2><?php _e('Quick Actions', 'prints-spirit-generator'); ?></h2>
                    <p><a href="<?php echo admin_url('admin.php?page=ps-settings'); ?>" class="button button-primary"><?php _e('Configure Settings', 'prints-spirit-generator'); ?></a></p>
                    <p><a href="<?php echo admin_url('admin.php?page=ps-templates'); ?>" class="button button-secondary"><?php _e('Manage Templates', 'prints-spirit-generator'); ?></a></p>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Settings page
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('P&S Generator Settings', 'prints-spirit-generator'); ?></h1>
            <form method="post" action="options.php">
                <?php
                settings_fields('ps_settings_group');
                do_settings_sections('ps-settings');
                submit_button();
                ?>
            </form>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('#test-storage').on('click', function() {
                var button = $(this);
                var result = $('#storage-test-result');
                
                button.prop('disabled', true).text('<?php _e('Testing...', 'prints-spirit-generator'); ?>');
                
                $.post(ajaxurl, {
                    action: 'ps_test_storage',
                    nonce: '<?php echo wp_create_nonce('ps_test_storage'); ?>'
                }, function(response) {
                    if (response.success) {
                        result.html('<div class="notice notice-success"><p>' + response.data + '</p></div>');
                    } else {
                        result.html('<div class="notice notice-error"><p>' + response.data + '</p></div>');
                    }
                }).always(function() {
                    button.prop('disabled', false).text('<?php _e('Test Storage', 'prints-spirit-generator'); ?>');
                });
            });
        });
        </script>
        <?php
    }
    
    /**
     * Templates page
     */
    public function templates_page() {
        // This will be implemented in the PS_Templates class
        do_action('ps_render_templates_page');
    }
    
    /**
     * Display statistics
     */
    private function display_stats() {
        $templates = ps_get_templates();
        $template_count = count($templates);
        
        // Get file count (simplified for now)
        $storage_path = ps_get_storage_path();
        $file_count = 0;
        if (is_dir($storage_path)) {
            $files = glob($storage_path . '/*.pdf');
            $file_count = count($files);
        }
        
        ?>
        <table class="form-table">
            <tr>
                <th><?php _e('Templates', 'prints-spirit-generator'); ?></th>
                <td><?php echo $template_count; ?></td>
            </tr>
            <tr>
                <th><?php _e('Generated Files', 'prints-spirit-generator'); ?></th>
                <td><?php echo $file_count; ?></td>
            </tr>
            <tr>
                <th><?php _e('Storage Mode', 'prints-spirit-generator'); ?></th>
                <td><?php echo esc_html(ps_get_setting('storage_mode', 'media')); ?></td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Test storage functionality
     */
    public function test_storage() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['nonce'], 'ps_test_storage')) {
            wp_die(__('Security check failed', 'prints-spirit-generator'));
        }
        
        try {
            $storage_path = ps_create_storage_directory();
            
            // Try to write a test file
            $test_file = $storage_path . '/test.txt';
            if (file_put_contents($test_file, 'test') !== false) {
                unlink($test_file);
                wp_send_json_success(__('Storage test successful!', 'prints-spirit-generator'));
            } else {
                wp_send_json_error(__('Failed to write test file', 'prints-spirit-generator'));
            }
        } catch (Exception $e) {
            wp_send_json_error(__('Storage test failed: ', 'prints-spirit-generator') . $e->getMessage());
        }
    }
}