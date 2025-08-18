<?php
/**
 * Render Class - Handles PDF generation
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PS_Render {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        add_action('wp_ajax_ps_render_pdf', array($this, 'render_pdf_ajax'));
        add_action('wp_ajax_nopriv_ps_render_pdf', array($this, 'render_pdf_ajax'));
    }
    
    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        register_rest_route('ps/v1', '/render', array(
            'methods' => 'POST',
            'callback' => array($this, 'render_pdf_endpoint'),
            'permission_callback' => '__return_true'
        ));
        
        register_rest_route('ps/v1', '/download', array(
            'methods' => 'GET',
            'callback' => array($this, 'download_file_endpoint'),
            'permission_callback' => '__return_true'
        ));
        
        register_rest_route('ps/v1', '/make-token', array(
            'methods' => 'POST',
            'callback' => array($this, 'make_token_endpoint'),
            'permission_callback' => array($this, 'admin_permission_callback')
        ));
    }
    
    /**
     * Admin permission callback
     */
    public function admin_permission_callback() {
        return current_user_can('manage_options');
    }
    
    /**
     * Render PDF endpoint
     */
    public function render_pdf_endpoint($request) {
        try {
            // Security checks
            if (!$this->verify_security_checks($request)) {
                return new WP_Error('security_failed', __('Security check failed', 'prints-spirit-generator'), array('status' => 403));
            }
            
            // Rate limiting
            $client_ip = ps_get_client_ip();
            if (!ps_check_rate_limit($client_ip)) {
                return new WP_Error('rate_limit', __('Too many requests', 'prints-spirit-generator'), array('status' => 429));
            }
            
            // Get request data
            $template_id = sanitize_key($request->get_param('template_id'));
            $form_data = $request->get_param('form_data');
            
            if (!$template_id || !$form_data) {
                return new WP_Error('missing_data', __('Missing required data', 'prints-spirit-generator'), array('status' => 400));
            }
            
            // Validate template
            $template = ps_get_template($template_id);
            if (!$template) {
                return new WP_Error('invalid_template', __('Invalid template', 'prints-spirit-generator'), array('status' => 400));
            }
            
            // Validate and sanitize form data
            $sanitized_data = $this->validate_form_data($form_data, $template);
            if (is_wp_error($sanitized_data)) {
                return $sanitized_data;
            }
            
            // Generate PDF
            $result = $this->generate_pdf($template, $sanitized_data);
            if (is_wp_error($result)) {
                return $result;
            }
            
            return rest_ensure_response(array(
                'success' => true,
                'file_url' => $result['file_url'],
                'download_token' => $result['download_token'] ?? null,
                'message' => __('PDF generated successfully', 'prints-spirit-generator')
            ));
            
        } catch (Exception $e) {
            ps_log_error('PDF generation failed: ' . $e->getMessage());
            return new WP_Error('generation_failed', __('PDF generation failed', 'prints-spirit-generator'), array('status' => 500));
        }
    }
    
    /**
     * Download file endpoint
     */
    public function download_file_endpoint($request) {
        $token = sanitize_text_field($request->get_param('token'));
        
        if (!$token) {
            return new WP_Error('missing_token', __('Missing download token', 'prints-spirit-generator'), array('status' => 400));
        }
        
        // Verify token
        $token_data = ps_verify_signed_token($token);
        if (!$token_data) {
            return new WP_Error('invalid_token', __('Invalid or expired token', 'prints-spirit-generator'), array('status' => 403));
        }
        
        // Get file path
        $storage_path = ps_get_storage_path();
        $file_path = $storage_path . '/' . $token_data['file'];
        
        // Validate file exists and is safe
        if (!file_exists($file_path) || !$this->is_safe_file_path($file_path, $storage_path)) {
            return new WP_Error('file_not_found', __('File not found', 'prints-spirit-generator'), array('status' => 404));
        }
        
        // Serve file
        $this->serve_file($file_path);
        exit;
    }
    
    /**
     * Make token endpoint (admin only)
     */
    public function make_token_endpoint($request) {
        $filename = sanitize_file_name($request->get_param('filename'));
        
        if (!$filename) {
            return new WP_Error('missing_filename', __('Missing filename', 'prints-spirit-generator'), array('status' => 400));
        }
        
        $storage_path = ps_get_storage_path();
        $file_path = $storage_path . '/' . $filename;
        
        if (!file_exists($file_path)) {
            return new WP_Error('file_not_found', __('File not found', 'prints-spirit-generator'), array('status' => 404));
        }
        
        $token = ps_generate_signed_token($file_path);
        
        return rest_ensure_response(array(
            'success' => true,
            'token' => $token,
            'download_url' => rest_url('ps/v1/download?token=' . $token)
        ));
    }
    
    /**
     * AJAX render PDF handler
     */
    public function render_pdf_ajax() {
        // Convert to REST API call for consistency
        $request = new WP_REST_Request('POST', '/ps/v1/render');
        $request->set_param('template_id', $_POST['template_id'] ?? '');
        $request->set_param('form_data', $_POST['form_data'] ?? array());
        $request->set_param('nonce', $_POST['nonce'] ?? '');
        $request->set_param('honeypot', $_POST['honeypot'] ?? '');
        
        $response = $this->render_pdf_endpoint($request);
        
        if (is_wp_error($response)) {
            wp_send_json_error($response->get_error_message());
        } else {
            wp_send_json_success($response->data);
        }
    }
    
    /**
     * Verify security checks
     */
    private function verify_security_checks($request) {
        // Nonce verification
        $nonce = $request->get_param('nonce');
        if (!wp_verify_nonce($nonce, 'ps_nonce')) {
            return false;
        }
        
        // Honeypot check
        $honeypot = $request->get_param('honeypot');
        if (!ps_validate_honeypot($honeypot)) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Validate form data
     */
    private function validate_form_data($form_data, $template) {
        $sanitized_data = array();
        
        foreach ($template['fields'] as $field_name => $field_config) {
            $value = isset($form_data[$field_name]) ? $form_data[$field_name] : '';
            
            // Check required fields
            if ($field_config['required'] && empty($value)) {
                return new WP_Error('missing_field', 
                    sprintf(__('Field "%s" is required', 'prints-spirit-generator'), $field_config['label']),
                    array('status' => 400)
                );
            }
            
            // Sanitize based on field type
            $sanitized_value = ps_sanitize_input($value, $field_config['type']);
            
            // Additional validation for URLs
            if ($field_config['type'] === 'url' && !empty($sanitized_value)) {
                if (!ps_validate_url($sanitized_value)) {
                    return new WP_Error('invalid_url',
                        sprintf(__('Field "%s" must be a valid HTTPS URL', 'prints-spirit-generator'), $field_config['label']),
                        array('status' => 400)
                    );
                }
            }
            
            $sanitized_data[$field_name] = $sanitized_value;
        }
        
        return $sanitized_data;
    }
    
    /**
     * Generate PDF using Placid API
     */
    private function generate_pdf($template, $form_data) {
        $api_key = ps_get_setting('placid_api_key');
        
        if (empty($api_key)) {
            return new WP_Error('no_api_key', __('Placid API key not configured', 'prints-spirit-generator'));
        }
        
        // Prepare Placid API request
        $placid_data = array();
        foreach ($form_data as $field_name => $value) {
            // Handle special WiFi QR code generation
            if ($field_name === 'qr_code_data' && $template['placid_template_id'] === 'wifi-access-template') {
                $ssid = $form_data['network_name'] ?? '';
                $password = $form_data['network_password'] ?? '';
                if ($ssid && $password) {
                    $value = ps_generate_wifi_qr_data($ssid, $password);
                }
            }
            
            $placid_data[$field_name] = $value;
        }
        
        // Make API request to Placid
        $response = wp_remote_post('https://api.placid.app/api/rest/' . $template['placid_template_id'], array(
            'headers' => array(
                'Authorization' => 'Bearer ' . $api_key,
                'Content-Type' => 'application/json'
            ),
            'body' => json_encode($placid_data),
            'timeout' => 30
        ));
        
        if (is_wp_error($response)) {
            ps_log_error('Placid API request failed: ' . $response->get_error_message());
            return new WP_Error('api_request_failed', __('Failed to generate PDF', 'prints-spirit-generator'));
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);
        
        if ($response_code !== 200) {
            ps_log_error('Placid API returned error: ' . $response_code . ' - ' . $response_body);
            return new WP_Error('api_error', __('PDF generation service error', 'prints-spirit-generator'));
        }
        
        $placid_response = json_decode($response_body, true);
        
        if (!$placid_response || !isset($placid_response['url'])) {
            ps_log_error('Invalid Placid API response: ' . $response_body);
            return new WP_Error('invalid_response', __('Invalid response from PDF service', 'prints-spirit-generator'));
        }
        
        // Validate the response URL
        if (!ps_validate_url($placid_response['url'])) {
            ps_log_error('Invalid URL in Placid response: ' . $placid_response['url']);
            return new WP_Error('invalid_url', __('Invalid URL from PDF service', 'prints-spirit-generator'));
        }
        
        // Download and store the PDF
        return $this->download_and_store_pdf($placid_response['url'], $template);
    }
    
    /**
     * Download and store PDF file
     */
    private function download_and_store_pdf($pdf_url, $template) {
        // Create storage directory
        $storage_path = ps_create_storage_directory();
        
        // Generate filename
        $filename = ps_generate_filename($template['name']);
        $file_path = $storage_path . '/' . $filename;
        
        // Download PDF
        $pdf_response = wp_remote_get($pdf_url, array(
            'timeout' => 60,
            'stream' => true,
            'filename' => $file_path
        ));
        
        if (is_wp_error($pdf_response)) {
            ps_log_error('Failed to download PDF: ' . $pdf_response->get_error_message());
            return new WP_Error('download_failed', __('Failed to download PDF', 'prints-spirit-generator'));
        }
        
        // Verify file was created and is valid
        if (!file_exists($file_path) || filesize($file_path) < 1000) {
            ps_log_error('Invalid PDF file created: ' . $file_path);
            return new WP_Error('invalid_file', __('Invalid PDF file generated', 'prints-spirit-generator'));
        }
        
        // Generate response based on storage mode
        $storage_mode = ps_get_setting('storage_mode', 'media');
        $result = array();
        
        switch ($storage_mode) {
            case 'private':
                // Generate signed token for private downloads
                $token = ps_generate_signed_token($file_path, 3600); // 1 hour expiry
                $result['download_token'] = $token;
                $result['file_url'] = rest_url('ps/v1/download?token=' . $token);
                break;
                
            case 'public':
            case 'media':
            default:
                // Direct URL for public access
                $storage_url = ps_get_storage_url();
                $result['file_url'] = $storage_url . '/' . $filename;
                break;
        }
        
        return $result;
    }
    
    /**
     * Serve file for download
     */
    private function serve_file($file_path) {
        $filename = basename($file_path);
        
        // Set headers
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($file_path));
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: 0');
        
        // Serve file
        readfile($file_path);
    }
    
    /**
     * Check if file path is safe (prevent directory traversal)
     */
    private function is_safe_file_path($file_path, $base_path) {
        $real_file_path = realpath($file_path);
        $real_base_path = realpath($base_path);
        
        return $real_file_path && $real_base_path && strpos($real_file_path, $real_base_path) === 0;
    }
}