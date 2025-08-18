<?php
/**
 * Helper Functions
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get plugin settings
 */
function ps_get_settings() {
    return get_option('ps_settings', array());
}

/**
 * Get specific setting
 */
function ps_get_setting($key, $default = '') {
    $settings = ps_get_settings();
    return isset($settings[$key]) ? $settings[$key] : $default;
}

/**
 * Update plugin settings
 */
function ps_update_settings($settings) {
    return update_option('ps_settings', $settings);
}

/**
 * Get templates
 */
function ps_get_templates() {
    return get_option('ps_templates', array());
}

/**
 * Get specific template
 */
function ps_get_template($template_id) {
    $templates = ps_get_templates();
    return isset($templates[$template_id]) ? $templates[$template_id] : null;
}

/**
 * Update templates
 */
function ps_update_templates($templates) {
    return update_option('ps_templates', $templates);
}

/**
 * Sanitize input by type
 */
function ps_sanitize_input($value, $type = 'text') {
    switch ($type) {
        case 'text':
            return sanitize_text_field($value);
        case 'textarea':
            return sanitize_textarea_field($value);
        case 'url':
            return esc_url_raw($value);
        case 'email':
            return sanitize_email($value);
        case 'number':
            return intval($value);
        case 'color':
            return sanitize_hex_color($value);
        default:
            return sanitize_text_field($value);
    }
}

/**
 * Validate URL is HTTPS and not local
 */
function ps_validate_url($url) {
    // Must be HTTPS
    if (strpos($url, 'https://') !== 0) {
        return false;
    }
    
    // Parse URL
    $parsed = parse_url($url);
    if (!$parsed || !isset($parsed['host'])) {
        return false;
    }
    
    // Check if it's a local/private IP
    $ip = gethostbyname($parsed['host']);
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return false;
    }
    
    return true;
}

/**
 * Generate secure filename
 */
function ps_generate_filename($original_name = 'document') {
    $extension = '.pdf';
    $timestamp = time();
    $random = wp_generate_password(8, false);
    $sanitized = sanitize_file_name($original_name);
    
    return $sanitized . '_' . $timestamp . '_' . $random . $extension;
}

/**
 * Get storage directory path
 */
function ps_get_storage_path() {
    $storage_mode = ps_get_setting('storage_mode', 'media');
    
    switch ($storage_mode) {
        case 'public':
            $upload_dir = wp_upload_dir();
            $public_dir = ps_get_setting('public_directory', 'ps-files');
            return $upload_dir['basedir'] . '/' . $public_dir;
            
        case 'private':
            $private_dir = ps_get_setting('private_directory', 'ps-private');
            return WP_CONTENT_DIR . '/' . $private_dir;
            
        case 'media':
        default:
            $upload_dir = wp_upload_dir();
            return $upload_dir['basedir'] . '/ps-generated';
    }
}

/**
 * Get storage directory URL
 */
function ps_get_storage_url() {
    $storage_mode = ps_get_setting('storage_mode', 'media');
    
    switch ($storage_mode) {
        case 'public':
            $upload_dir = wp_upload_dir();
            $public_dir = ps_get_setting('public_directory', 'ps-files');
            return $upload_dir['baseurl'] . '/' . $public_dir;
            
        case 'private':
            // Private files are served via REST API
            return null;
            
        case 'media':
        default:
            $upload_dir = wp_upload_dir();
            return $upload_dir['baseurl'] . '/ps-generated';
    }
}

/**
 * Create storage directory if it doesn't exist
 */
function ps_create_storage_directory() {
    $storage_path = ps_get_storage_path();
    
    if (!file_exists($storage_path)) {
        wp_mkdir_p($storage_path);
        
        // Create .htaccess for public directory protection
        if (ps_get_setting('storage_mode') === 'public') {
            $htaccess_content = "# Protect against direct access\n";
            $htaccess_content .= "<Files *.pdf>\n";
            $htaccess_content .= "    Order Deny,Allow\n";
            $htaccess_content .= "    Deny from all\n";
            $htaccess_content .= "</Files>\n";
            
            file_put_contents($storage_path . '/.htaccess', $htaccess_content);
        }
        
        // Create index.php to prevent directory listing
        file_put_contents($storage_path . '/index.php', '<?php // Silence is golden');
    }
    
    return $storage_path;
}

/**
 * Clean up old files
 */
function ps_cleanup_old_files() {
    $retention_days = ps_get_setting('retention_days', 7);
    $storage_path = ps_get_storage_path();
    
    if (!is_dir($storage_path)) {
        return;
    }
    
    $cutoff_time = time() - ($retention_days * DAY_IN_SECONDS);
    $files = glob($storage_path . '/*.pdf');
    
    foreach ($files as $file) {
        if (filemtime($file) < $cutoff_time) {
            unlink($file);
        }
    }
}

/**
 * Check rate limit
 */
function ps_check_rate_limit($ip, $limit = 20) {
    $transient_key = 'ps_rate_limit_' . md5($ip);
    $current_count = get_transient($transient_key);
    
    if ($current_count === false) {
        set_transient($transient_key, 1, HOUR_IN_SECONDS);
        return true;
    }
    
    if ($current_count >= $limit) {
        return false;
    }
    
    set_transient($transient_key, $current_count + 1, HOUR_IN_SECONDS);
    return true;
}

/**
 * Generate signed token for file download
 */
function ps_generate_signed_token($file_path, $expiry = 3600) {
    $data = array(
        'file' => basename($file_path),
        'expires' => time() + $expiry
    );
    
    $payload = base64_encode(json_encode($data));
    $signature = hash_hmac('sha256', $payload, wp_salt('auth'));
    
    return $payload . '.' . $signature;
}

/**
 * Verify signed token
 */
function ps_verify_signed_token($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 2) {
        return false;
    }
    
    list($payload, $signature) = $parts;
    
    // Verify signature
    $expected_signature = hash_hmac('sha256', $payload, wp_salt('auth'));
    if (!hash_equals($expected_signature, $signature)) {
        return false;
    }
    
    // Decode payload
    $data = json_decode(base64_decode($payload), true);
    if (!$data) {
        return false;
    }
    
    // Check expiry
    if (time() > $data['expires']) {
        return false;
    }
    
    return $data;
}

/**
 * Log plugin errors
 */
function ps_log_error($message, $context = array()) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('[P&S Generator] ' . $message . ' Context: ' . print_r($context, true));
    }
}

/**
 * Get client IP address
 */
function ps_get_client_ip() {
    $ip_keys = array('HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR');
    
    foreach ($ip_keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            // Handle comma-separated IPs (from proxies)
            if (strpos($ip, ',') !== false) {
                $ip = trim(explode(',', $ip)[0]);
            }
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

/**
 * Validate honeypot field
 */
function ps_validate_honeypot($value) {
    return empty($value);
}

/**
 * Generate WiFi QR code data
 */
function ps_generate_wifi_qr_data($ssid, $password, $security = 'WPA') {
    return "WIFI:T:{$security};S:{$ssid};P:{$password};;";
}