<?php
/**
 * Plugin Name: P&S Generator
 * Plugin URI: https://github.com/KsenijaZ/conduit_app_e2e
 * Description: Generate ready-to-print A4 PDFs from Placid templates by filling a simple form. Secure, Elementor-friendly, and admin-manageable.
 * Version: 1.0.0
 * Author: P&S Team
 * Author URI: https://github.com/KsenijaZ/conduit_app_e2e
 * Text Domain: prints-spirit-generator
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('PS_PLUGIN_VERSION', '1.0.0');
define('PS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('PS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('PS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main Plugin Class
 */
class PrintsSpiritGenerator {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
    }
    
    /**
     * Initialize plugin
     */
    private function init() {
        // Load text domain
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Include required files
        $this->includes();
        
        // Initialize components
        add_action('init', array($this, 'init_components'));
        
        // Register activation/deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Add admin assets
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        
        // Add public assets
        add_action('wp_enqueue_scripts', array($this, 'public_enqueue_scripts'));
    }
    
    /**
     * Include required files
     */
    private function includes() {
        require_once PS_PLUGIN_PATH . 'includes/helpers.php';
        require_once PS_PLUGIN_PATH . 'includes/class-ps-i18n.php';
        require_once PS_PLUGIN_PATH . 'includes/class-ps-admin.php';
        require_once PS_PLUGIN_PATH . 'includes/class-ps-templates.php';
        require_once PS_PLUGIN_PATH . 'includes/class-ps-render.php';
        require_once PS_PLUGIN_PATH . 'includes/class-ps-gate.php';
    }
    
    /**
     * Initialize components
     */
    public function init_components() {
        // Initialize internationalization
        new PS_I18n();
        
        // Initialize admin
        if (is_admin()) {
            new PS_Admin();
        }
        
        // Initialize templates
        new PS_Templates();
        
        // Initialize render system
        new PS_Render();
        
        // Initialize gates
        new PS_Gate();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'prints-spirit-generator',
            false,
            dirname(PS_PLUGIN_BASENAME) . '/languages'
        );
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create default settings
        $default_settings = array(
            'placid_api_key' => '',
            'storage_mode' => 'media',
            'public_directory' => 'ps-files',
            'private_directory' => 'ps-private',
            'retention_days' => 7,
            'cta_download_url' => '',
            'cta_not_now_url' => '',
            'global_password' => '',
            'cta_hide_days' => 30
        );
        
        if (!get_option('ps_settings')) {
            update_option('ps_settings', $default_settings);
        }
        
        // Initialize default templates
        $this->init_default_templates();
        
        // Schedule cleanup cron
        if (!wp_next_scheduled('ps_cleanup_files')) {
            wp_schedule_event(time(), 'daily', 'ps_cleanup_files');
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Clear scheduled cron
        wp_clear_scheduled_hook('ps_cleanup_files');
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Initialize default templates
     */
    private function init_default_templates() {
        $templates = get_option('ps_templates', array());
        
        if (empty($templates)) {
            $default_templates = array(
                'house' => array(
                    'name' => __('House Rules', 'prints-spirit-generator'),
                    'description' => __('Property rules and guidelines', 'prints-spirit-generator'),
                    'category' => 'property',
                    'placid_template_id' => 'house-rules-template',
                    'fields' => array(
                        'property_name' => array(
                            'type' => 'text',
                            'label' => __('Property Name', 'prints-spirit-generator'),
                            'required' => true,
                            'placeholder' => __('Enter property name', 'prints-spirit-generator')
                        ),
                        'rule_1_title' => array(
                            'type' => 'text',
                            'label' => __('Rule 1 Title', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'rule_1_text' => array(
                            'type' => 'textarea',
                            'label' => __('Rule 1 Description', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'rule_2_title' => array(
                            'type' => 'text',
                            'label' => __('Rule 2 Title', 'prints-spirit-generator'),
                            'required' => false
                        ),
                        'rule_2_text' => array(
                            'type' => 'textarea',
                            'label' => __('Rule 2 Description', 'prints-spirit-generator'),
                            'required' => false
                        ),
                        'guide_url' => array(
                            'type' => 'url',
                            'label' => __('Guide URL', 'prints-spirit-generator'),
                            'required' => false
                        )
                    )
                ),
                'welcome' => array(
                    'name' => __('Welcome Sign', 'prints-spirit-generator'),
                    'description' => __('Welcome message for guests', 'prints-spirit-generator'),
                    'category' => 'hospitality',
                    'placid_template_id' => 'welcome-sign-template',
                    'fields' => array(
                        'property_name' => array(
                            'type' => 'text',
                            'label' => __('Property Name', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'welcome_message' => array(
                            'type' => 'textarea',
                            'label' => __('Welcome Message', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'host_name' => array(
                            'type' => 'text',
                            'label' => __('Host Name', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'host_phone' => array(
                            'type' => 'text',
                            'label' => __('Host Phone', 'prints-spirit-generator'),
                            'required' => false
                        ),
                        'qr_code_url' => array(
                            'type' => 'url',
                            'label' => __('QR Code URL', 'prints-spirit-generator'),
                            'required' => false
                        )
                    )
                ),
                'wifi' => array(
                    'name' => __('WiFi Access', 'prints-spirit-generator'),
                    'description' => __('WiFi network credentials', 'prints-spirit-generator'),
                    'category' => 'connectivity',
                    'placid_template_id' => 'wifi-access-template',
                    'fields' => array(
                        'network_name' => array(
                            'type' => 'text',
                            'label' => __('Network Name (SSID)', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'network_password' => array(
                            'type' => 'text',
                            'label' => __('Network Password', 'prints-spirit-generator'),
                            'required' => true
                        ),
                        'qr_code_data' => array(
                            'type' => 'text',
                            'label' => __('QR Code Data', 'prints-spirit-generator'),
                            'required' => false,
                            'description' => __('Auto-generated WiFi QR code data', 'prints-spirit-generator'),
                            'readonly' => true
                        )
                    )
                )
            );
            
            update_option('ps_templates', $default_templates);
        }
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'ps-') !== false) {
            wp_enqueue_style(
                'ps-admin-style',
                PS_PLUGIN_URL . 'assets/admin.css',
                array(),
                PS_PLUGIN_VERSION
            );
        }
    }
    
    /**
     * Enqueue public scripts and styles
     */
    public function public_enqueue_scripts() {
        wp_enqueue_style(
            'ps-public-style',
            PS_PLUGIN_URL . 'assets/public.css',
            array(),
            PS_PLUGIN_VERSION
        );
        
        wp_enqueue_script(
            'ps-public-script',
            PS_PLUGIN_URL . 'assets/public.js',
            array('jquery'),
            PS_PLUGIN_VERSION,
            true
        );
        
        // Localize script
        wp_localize_script('ps-public-script', 'ps_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('ps/v1/'),
            'nonce' => wp_create_nonce('ps_nonce'),
            'i18n' => array(
                'processing' => __('Processing...', 'prints-spirit-generator'),
                'error' => __('An error occurred. Please try again.', 'prints-spirit-generator'),
                'success' => __('PDF generated successfully!', 'prints-spirit-generator')
            )
        ));
    }
}

// Initialize plugin
PrintsSpiritGenerator::get_instance();

// Schedule cleanup action
add_action('ps_cleanup_files', 'ps_cleanup_old_files');