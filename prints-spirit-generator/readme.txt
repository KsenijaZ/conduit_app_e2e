=== P&S Generator ===
Contributors: psteam
Tags: pdf, generator, placid, templates, print
Requires at least: 6.0
Tested up to: 6.4
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPL v2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate ready-to-print A4 PDFs from Placid templates by filling a simple form. Secure, Elementor-friendly, and admin-manageable.

== Description ==

P&S Generator is a powerful WordPress plugin that allows your customers to generate beautiful, ready-to-print A4 PDFs from Placid templates by simply filling out a form. Perfect for property managers, hosts, and businesses that need customizable printed materials.

= Key Features =

* **Easy Form Builder**: Create custom forms with various field types (text, textarea, URL, number, color)
* **Placid Integration**: Seamlessly connects with Placid API for professional PDF generation
* **Multiple Templates**: Comes with pre-built templates for house rules, welcome signs, and WiFi access
* **Secure Access Control**: Password gates, token gates, and WooCommerce integration
* **Flexible Storage**: Choose between media library, public directory, or private storage
* **Elementor Compatible**: Works perfectly with Elementor page builder
* **Mobile Responsive**: Beautiful forms that work on all devices
* **Security Features**: CSRF protection, honeypot spam protection, rate limiting
* **Automatic Cleanup**: Configurable file retention and cleanup

= Default Templates =

1. **House Rules**: Create property rules with customizable titles and descriptions
2. **Welcome Sign**: Generate welcome messages with host details and QR codes
3. **WiFi Access**: Create WiFi credential cards with automatic QR code generation

= Shortcodes =

* `[ps_posters_form]` - Display the main generator form
* `[ps_gate_password]` - Password protection gate
* `[ps_gate_token]` - Token-based access gate
* `[ps_gate_wc]` - WooCommerce product-based gate

= Security Features =

* CSRF protection with WordPress nonces
* Honeypot spam protection
* Rate limiting (20 requests per hour per IP)
* URL allowlist for Placid API responses
* Secure file storage with signed download tokens
* Path traversal protection

= Storage Options =

1. **Media Library**: Store files in WordPress media library
2. **Public Directory**: Store in public directory with .htaccess protection
3. **Private Directory**: Store in private directory with token-based access

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/prints-spirit-generator` directory, or install the plugin through the WordPress plugins screen directly.
2. Activate the plugin through the 'Plugins' screen in WordPress.
3. Go to P&S Generator > Settings to configure your Placid API key and other settings.
4. Use the Templates section to manage your PDF templates.
5. Add the `[ps_posters_form]` shortcode to any page or post where you want the form to appear.

== Configuration ==

= Placid API Setup =

1. Create an account at placid.app
2. Create your PDF templates in Placid
3. Copy your API key from Placid dashboard
4. Enter the API key in P&S Generator > Settings

= Template Configuration =

1. Go to P&S Generator > Templates
2. Add new templates or edit existing ones
3. Configure field types, labels, and validation
4. Map fields to your Placid template layers

== Frequently Asked Questions ==

= Do I need a Placid account? =

Yes, this plugin requires a Placid account and API key to generate PDFs. Placid is a professional PDF generation service.

= Can I customize the form styling? =

Yes, the plugin includes comprehensive CSS classes that you can override in your theme. All styles are namespaced to avoid conflicts.

= Is it compatible with Elementor? =

Yes, you can use the shortcode in Elementor's Shortcode widget, or create a custom Elementor widget wrapper.

= How does the security work? =

The plugin includes multiple security layers including nonce verification, honeypot protection, rate limiting, and secure file storage options.

= Can I add custom templates? =

Yes, you can add unlimited custom templates through the admin interface. Each template can have different field types and configurations.

= What file formats are supported? =

The plugin generates PDF files through the Placid API. All generated files are in PDF format optimized for A4 printing.

== Screenshots ==

1. Main admin dashboard showing statistics and quick actions
2. Template management interface with CRUD functionality
3. Settings page with API configuration and storage options
4. Public form interface with template selector
5. Generated PDF download with CTA options

== Changelog ==

= 1.0.0 =
* Initial release
* Placid API integration
* Template management system
* Security features (CSRF, honeypot, rate limiting)
* Multiple storage modes
* Shortcode system
* Default templates (house rules, welcome, WiFi)
* Elementor compatibility
* Mobile responsive design
* Automatic file cleanup
* REST API endpoints

== Upgrade Notice ==

= 1.0.0 =
Initial release of P&S Generator. Make sure to configure your Placid API key after installation.

== Support ==

For support and feature requests, please visit our GitHub repository or contact our support team.

== Privacy Policy ==

This plugin integrates with Placid API to generate PDFs. Data submitted through forms is sent to Placid servers for processing. Please review Placid's privacy policy and ensure your own privacy policy covers this data processing.

The plugin stores generated PDF files locally on your server according to your storage configuration. Files are automatically cleaned up based on your retention settings.

== Third-Party Services ==

This plugin relies on the following third-party services:

= Placid API =
* Service: https://placid.app
* Purpose: PDF generation from templates
* Data sent: Form field values as configured in templates
* Privacy Policy: https://placid.app/privacy
* Terms of Service: https://placid.app/terms

== Credits ==

* Plugin development by P&S Team
* Integrates with Placid API for PDF generation
* Built with WordPress best practices and security in mind