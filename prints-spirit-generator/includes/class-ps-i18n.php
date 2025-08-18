<?php
/**
 * Internationalization Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PS_I18n {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'load_plugin_textdomain'));
    }
    
    /**
     * Load the plugin text domain for translation
     */
    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'prints-spirit-generator',
            false,
            dirname(dirname(plugin_basename(__FILE__))) . '/languages/'
        );
    }
    
    /**
     * Get translated strings for JavaScript
     */
    public static function get_js_translations() {
        return array(
            'processing' => __('Processing...', 'prints-spirit-generator'),
            'error' => __('An error occurred. Please try again.', 'prints-spirit-generator'),
            'success' => __('PDF generated successfully!', 'prints-spirit-generator'),
            'download' => __('Download PDF', 'prints-spirit-generator'),
            'generating' => __('Generating PDF...', 'prints-spirit-generator'),
            'select_template' => __('Please select a template', 'prints-spirit-generator'),
            'fill_required' => __('Please fill all required fields', 'prints-spirit-generator'),
            'invalid_url' => __('Please enter a valid URL', 'prints-spirit-generator'),
            'rate_limit' => __('Too many requests. Please try again later.', 'prints-spirit-generator'),
            'honeypot_error' => __('Security check failed. Please try again.', 'prints-spirit-generator')
        );
    }
}