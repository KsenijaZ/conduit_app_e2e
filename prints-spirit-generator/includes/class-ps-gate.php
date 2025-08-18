<?php
/**
 * Gates Class - Access control and shortcodes
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class PS_Gate {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'register_shortcodes'));
        add_action('wp_ajax_ps_verify_password', array($this, 'verify_password'));
        add_action('wp_ajax_nopriv_ps_verify_password', array($this, 'verify_password'));
        add_action('wp_ajax_ps_verify_token', array($this, 'verify_token'));
        add_action('wp_ajax_nopriv_ps_verify_token', array($this, 'verify_token'));
    }
    
    /**
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('ps_posters_form', array($this, 'render_posters_form'));
        add_shortcode('ps_gate_password', array($this, 'render_password_gate'));
        add_shortcode('ps_gate_token', array($this, 'render_token_gate'));
        add_shortcode('ps_gate_wc', array($this, 'render_woocommerce_gate'));
    }
    
    /**
     * Render main posters form
     */
    public function render_posters_form($atts) {
        $atts = shortcode_atts(array(
            'template' => '',
            'show_selector' => 'true',
            'class' => ''
        ), $atts);
        
        // Check if we need to show a gate first
        if ($this->should_show_gate()) {
            return $this->render_gate_content();
        }
        
        $templates = ps_get_templates();
        
        if (empty($templates)) {
            return '<div class="ps-error">' . __('No templates available', 'prints-spirit-generator') . '</div>';
        }
        
        ob_start();
        ?>
        <div class="ps-posters-form <?php echo esc_attr($atts['class']); ?>" id="ps-form-container">
            <?php if ($atts['show_selector'] === 'true' && empty($atts['template'])): ?>
                <div class="ps-template-selector">
                    <h3><?php _e('Select a Template', 'prints-spirit-generator'); ?></h3>
                    <div class="ps-template-grid">
                        <?php foreach ($templates as $template_id => $template): ?>
                            <div class="ps-template-card" data-template-id="<?php echo esc_attr($template_id); ?>">
                                <h4><?php echo esc_html($template['name']); ?></h4>
                                <p><?php echo esc_html($template['description']); ?></p>
                                <button type="button" class="ps-select-template button"><?php _e('Select', 'prints-spirit-generator'); ?></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <div class="ps-form-section" style="<?php echo ($atts['show_selector'] === 'true' && empty($atts['template'])) ? 'display: none;' : ''; ?>">
                <form id="ps-generator-form" class="ps-form">
                    <div class="ps-form-header">
                        <h3 class="ps-selected-template-name"></h3>
                        <?php if ($atts['show_selector'] === 'true'): ?>
                            <button type="button" class="ps-change-template button-link"><?php _e('Change Template', 'prints-spirit-generator'); ?></button>
                        <?php endif; ?>
                    </div>
                    
                    <div class="ps-form-fields" id="ps-form-fields">
                        <!-- Dynamic fields will be loaded here -->
                    </div>
                    
                    <!-- Honeypot field -->
                    <input type="text" name="website" style="display: none;" autocomplete="off" />
                    
                    <div class="ps-form-actions">
                        <button type="submit" class="ps-submit-btn button button-primary"><?php _e('Generate PDF', 'prints-spirit-generator'); ?></button>
                        <div class="ps-loading" style="display: none;">
                            <span class="ps-spinner"></span>
                            <span class="ps-loading-text"><?php _e('Generating PDF...', 'prints-spirit-generator'); ?></span>
                        </div>
                    </div>
                    
                    <div class="ps-result" style="display: none;">
                        <div class="ps-success">
                            <h4><?php _e('PDF Generated Successfully!', 'prints-spirit-generator'); ?></h4>
                            <div class="ps-download-section">
                                <a href="#" class="ps-download-btn button button-primary" target="_blank"><?php _e('Download PDF', 'prints-spirit-generator'); ?></a>
                            </div>
                            <div class="ps-cta-banner" style="display: none;">
                                <!-- CTA content will be loaded here -->
                            </div>
                        </div>
                        <div class="ps-error">
                            <h4><?php _e('Error', 'prints-spirit-generator'); ?></h4>
                            <p class="ps-error-message"></p>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if (!empty($atts['template'])): ?>
            <script>
            jQuery(document).ready(function($) {
                // Auto-select template if specified
                setTimeout(function() {
                    $('.ps-template-card[data-template-id="<?php echo esc_js($atts['template']); ?>"] .ps-select-template').click();
                }, 100);
            });
            </script>
        <?php endif; ?>
        
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render password gate
     */
    public function render_password_gate($atts) {
        $atts = shortcode_atts(array(
            'title' => __('Access Required', 'prints-spirit-generator'),
            'message' => __('Please enter the password to access this content.', 'prints-spirit-generator'),
            'placeholder' => __('Enter password', 'prints-spirit-generator')
        ), $atts);
        
        if ($this->is_password_verified()) {
            return; // Don't show gate if already verified
        }
        
        ob_start();
        ?>
        <div class="ps-password-gate">
            <div class="ps-gate-content">
                <h3><?php echo esc_html($atts['title']); ?></h3>
                <p><?php echo esc_html($atts['message']); ?></p>
                <form id="ps-password-form" class="ps-gate-form">
                    <input type="password" name="password" placeholder="<?php echo esc_attr($atts['placeholder']); ?>" required />
                    <button type="submit" class="button button-primary"><?php _e('Submit', 'prints-spirit-generator'); ?></button>
                    <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ps_verify_password'); ?>" />
                </form>
                <div class="ps-gate-error" style="display: none;"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render token gate
     */
    public function render_token_gate($atts) {
        $atts = shortcode_atts(array(
            'title' => __('Access Token Required', 'prints-spirit-generator'),
            'message' => __('Please enter your access token.', 'prints-spirit-generator'),
            'placeholder' => __('Enter access token', 'prints-spirit-generator')
        ), $atts);
        
        if ($this->is_token_verified()) {
            return; // Don't show gate if already verified
        }
        
        ob_start();
        ?>
        <div class="ps-token-gate">
            <div class="ps-gate-content">
                <h3><?php echo esc_html($atts['title']); ?></h3>
                <p><?php echo esc_html($atts['message']); ?></p>
                <form id="ps-token-form" class="ps-gate-form">
                    <input type="text" name="token" placeholder="<?php echo esc_attr($atts['placeholder']); ?>" required />
                    <button type="submit" class="button button-primary"><?php _e('Submit', 'prints-spirit-generator'); ?></button>
                    <input type="hidden" name="nonce" value="<?php echo wp_create_nonce('ps_verify_token'); ?>" />
                </form>
                <div class="ps-gate-error" style="display: none;"></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Render WooCommerce gate
     */
    public function render_woocommerce_gate($atts) {
        if (!class_exists('WooCommerce')) {
            return '<div class="ps-error">' . __('WooCommerce is not available', 'prints-spirit-generator') . '</div>';
        }
        
        $atts = shortcode_atts(array(
            'product_id' => '',
            'title' => __('Purchase Required', 'prints-spirit-generator'),
            'message' => __('You need to purchase this product to access the content.', 'prints-spirit-generator')
        ), $atts);
        
        if ($this->has_purchased_product($atts['product_id'])) {
            return; // Don't show gate if user has purchased
        }
        
        ob_start();
        ?>
        <div class="ps-wc-gate">
            <div class="ps-gate-content">
                <h3><?php echo esc_html($atts['title']); ?></h3>
                <p><?php echo esc_html($atts['message']); ?></p>
                <?php if (!empty($atts['product_id'])): ?>
                    <p><a href="<?php echo get_permalink($atts['product_id']); ?>" class="button button-primary"><?php _e('Purchase Now', 'prints-spirit-generator'); ?></a></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Check if we should show a gate
     */
    private function should_show_gate() {
        // This is a simplified check - in practice, you'd implement more complex logic
        // based on your specific gate requirements
        return false;
    }
    
    /**
     * Render gate content
     */
    private function render_gate_content() {
        return '<div class="ps-gate-required">' . __('Access gate required', 'prints-spirit-generator') . '</div>';
    }
    
    /**
     * Check if password is verified
     */
    private function is_password_verified() {
        return isset($_SESSION['ps_password_verified']) && $_SESSION['ps_password_verified'] === true;
    }
    
    /**
     * Check if token is verified
     */
    private function is_token_verified() {
        return isset($_SESSION['ps_token_verified']) && $_SESSION['ps_token_verified'] === true;
    }
    
    /**
     * Check if user has purchased product
     */
    private function has_purchased_product($product_id) {
        if (!class_exists('WooCommerce') || !is_user_logged_in()) {
            return false;
        }
        
        $current_user = wp_get_current_user();
        $customer = new WC_Customer($current_user->ID);
        
        // Check if user has purchased the product
        $orders = wc_get_orders(array(
            'customer' => $current_user->ID,
            'status' => 'completed',
            'limit' => -1
        ));
        
        foreach ($orders as $order) {
            foreach ($order->get_items() as $item) {
                if ($item->get_product_id() == $product_id) {
                    return true;
                }
            }
        }
        
        return false;
    }
    
    /**
     * Verify password via AJAX
     */
    public function verify_password() {
        if (!wp_verify_nonce($_POST['nonce'], 'ps_verify_password')) {
            wp_send_json_error(__('Security check failed', 'prints-spirit-generator'));
        }
        
        $password = sanitize_text_field($_POST['password']);
        $global_password = ps_get_setting('global_password');
        
        if (empty($global_password)) {
            wp_send_json_error(__('Password gate not configured', 'prints-spirit-generator'));
        }
        
        if ($password === $global_password) {
            if (!session_id()) {
                session_start();
            }
            $_SESSION['ps_password_verified'] = true;
            wp_send_json_success(__('Password verified', 'prints-spirit-generator'));
        } else {
            wp_send_json_error(__('Invalid password', 'prints-spirit-generator'));
        }
    }
    
    /**
     * Verify token via AJAX
     */
    public function verify_token() {
        if (!wp_verify_nonce($_POST['nonce'], 'ps_verify_token')) {
            wp_send_json_error(__('Security check failed', 'prints-spirit-generator'));
        }
        
        $token = sanitize_text_field($_POST['token']);
        
        // Verify the token (this is a simplified implementation)
        // In practice, you'd implement your own token verification logic
        $token_data = ps_verify_signed_token($token);
        
        if ($token_data) {
            if (!session_id()) {
                session_start();
            }
            $_SESSION['ps_token_verified'] = true;
            wp_send_json_success(__('Token verified', 'prints-spirit-generator'));
        } else {
            wp_send_json_error(__('Invalid token', 'prints-spirit-generator'));
        }
    }
}