# P&S Generator WordPress Plugin

A comprehensive WordPress plugin that allows customers to generate ready-to-print A4 PDFs from Placid templates by filling simple forms. Features secure access control, Elementor compatibility, and administrative template management.

## Features

### 🎯 Core Functionality
- **Dynamic PDF Generation**: Connect with Placid API to generate professional PDFs
- **Template Management**: Admin interface for creating and managing PDF templates
- **Form Builder**: Flexible form system with multiple field types
- **Secure Storage**: Three storage modes (Media Library, Public, Private)
- **Access Control**: Password gates, token gates, and WooCommerce integration

### 🔒 Security Features
- **CSRF Protection**: WordPress nonce verification
- **Honeypot Protection**: Spam prevention
- **Rate Limiting**: 20 requests per hour per IP
- **URL Validation**: HTTPS-only with allowlist checking
- **Secure File Serving**: Signed tokens for private downloads
- **Path Traversal Protection**: Safe file handling

### 🎨 User Experience
- **Responsive Design**: Mobile-optimized interface
- **Template Selector**: Visual template chooser
- **Real-time Validation**: Instant form feedback
- **Progress Indicators**: Loading states and success messages
- **CTA Integration**: Customizable call-to-action banners

### ⚙️ Admin Features
- **Settings Dashboard**: Comprehensive configuration panel
- **Template Editor**: CRUD interface for template management
- **Storage Testing**: Built-in storage validation
- **Statistics**: Usage metrics and file counts
- **Cleanup Automation**: Scheduled file retention

## Installation

### Requirements
- **WordPress**: 6.0 or higher
- **PHP**: 7.4 or higher
- **Placid Account**: API key required for PDF generation

### Quick Install
1. Upload the `prints-spirit-generator` folder to `/wp-content/plugins/`
2. Activate the plugin through WordPress admin
3. Go to **P&S Generator > Settings** to configure
4. Add your Placid API key
5. Use `[ps_posters_form]` shortcode on any page

## Configuration

### Placid API Setup
1. Create account at [placid.app](https://placid.app)
2. Design your PDF templates in Placid
3. Copy your API key from the dashboard
4. Enter the API key in plugin settings

### Storage Configuration
Choose from three storage modes:

#### Media Library (Default)
- Files stored in WordPress media library
- Direct URL access
- WordPress media management integration

#### Public Directory
- Files stored in custom public directory
- Protected by .htaccess rules
- Configurable directory name

#### Private Directory
- Files stored outside web root
- Token-based download access
- Maximum security

### Template Setup
1. Navigate to **P&S Generator > Templates**
2. Click **Add New** to create templates
3. Configure field types and validation
4. Map fields to Placid template layers

## Usage

### Shortcodes

#### Main Form
```php
[ps_posters_form]
```
Display the complete PDF generator form with template selector.

**Attributes:**
- `template` - Pre-select specific template
- `show_selector` - Show/hide template selector (true/false)
- `class` - Additional CSS classes

**Examples:**
```php
[ps_posters_form template="wifi"]
[ps_posters_form show_selector="false" class="custom-form"]
```

#### Password Gate
```php
[ps_gate_password]
```
Require password before accessing content.

**Attributes:**
- `title` - Gate title text
- `message` - Instructions for users
- `placeholder` - Input placeholder text

#### Token Gate
```php
[ps_gate_token]
```
Require access token before accessing content.

#### WooCommerce Gate
```php
[ps_gate_wc product_id="123"]
```
Require product purchase before accessing content.

### Template Fields

#### Supported Field Types
- **Text**: Single-line text input
- **Textarea**: Multi-line text input
- **URL**: URL input with HTTPS validation
- **Number**: Numeric input
- **Color**: Color picker

#### Field Configuration
- **Label**: Display name for field
- **Required**: Mark field as mandatory
- **Placeholder**: Input placeholder text
- **Description**: Help text for users

### Default Templates

#### House Rules
Property management template with:
- Property name
- Multiple rule sections with titles and descriptions
- Guide URL for additional information

#### Welcome Sign
Hospitality template with:
- Property name
- Welcome message
- Host contact details
- QR code integration

#### WiFi Access
Connectivity template with:
- Network name (SSID)
- Network password
- Automatic WiFi QR code generation

## REST API

### Endpoints

#### Generate PDF
```
POST /wp-json/ps/v1/render
```

**Parameters:**
- `template_id` - Template identifier
- `form_data` - Field values object
- `nonce` - Security nonce
- `honeypot` - Spam protection field

**Response:**
```json
{
  "success": true,
  "file_url": "https://example.com/path/to/file.pdf",
  "download_token": "signed-token-here",
  "message": "PDF generated successfully"
}
```

#### Download File
```
GET /wp-json/ps/v1/download?token=SIGNED_TOKEN
```

Serve private files with signed token verification.

#### Generate Token (Admin Only)
```
POST /wp-json/ps/v1/make-token
```

Create signed download tokens for existing files.

## Elementor Integration

### Using Shortcode Widget
1. Add **Shortcode** widget to your page
2. Enter `[ps_posters_form]` in shortcode field
3. Customize appearance with Additional CSS

### Custom Widget (Optional)
The plugin is designed to work seamlessly with Elementor's shortcode system. For advanced integration, you can create a custom Elementor widget wrapper.

## Security Considerations

### Data Protection
- All user inputs are sanitized by type
- SQL injection protection through parameterized queries
- XSS prevention via proper escaping

### File Security
- Generated files have randomized names
- Private storage mode for sensitive content
- Automatic cleanup prevents disk overflow
- Path traversal protection

### API Security
- Nonce verification on all requests
- Rate limiting prevents abuse
- Honeypot fields catch bots
- URL validation ensures safe requests

## Customization

### CSS Customization
All styles are namespaced with `.ps-` prefix to prevent conflicts.

**Key Classes:**
- `.ps-posters-form` - Main form container
- `.ps-template-card` - Template selection cards
- `.ps-form-fields` - Form field container
- `.ps-field-group` - Individual field wrapper

### JavaScript Hooks
The plugin exposes `PSGenerator` object for custom integrations:

```javascript
// Access the main application
window.PSGenerator.config.currentTemplate

// Hook into events
$(document).on('ps_template_selected', function(e, templateId) {
    // Custom logic here
});
```

### PHP Hooks
WordPress action and filter hooks are available:

```php
// Modify template data before saving
add_filter('ps_template_data', 'custom_template_modifier');

// Hook into PDF generation
add_action('ps_pdf_generated', 'custom_pdf_handler');
```

## Troubleshooting

### Common Issues

#### "Placid API key not configured"
**Solution:** Add your Placid API key in Settings > API Configuration

#### "Failed to generate PDF"
**Possible causes:**
- Invalid API key
- Template not found in Placid
- Network connectivity issues
- Rate limiting

**Solution:** Check Settings > Storage and use Test Storage feature

#### "Security check failed"
**Causes:**
- Expired nonce tokens
- Bot detection (honeypot)
- Rate limiting

**Solution:** Refresh page and try again

#### Files not downloading
**For private storage:**
- Verify token generation
- Check file permissions
- Confirm storage directory exists

### Debug Mode
Enable WordPress debug mode to see detailed error logs:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

Logs will appear in `/wp-content/debug.log`

## Support & Contributing

### Getting Help
- Check the troubleshooting section
- Review error logs
- Test with default templates first

### Contributing
The plugin is designed with extensibility in mind. Key areas for contribution:
- Additional field types
- Template importers/exporters
- Advanced access control
- Performance optimizations

## License

GPL v2 or later - Same as WordPress

## Changelog

### Version 1.0.0
- Initial release
- Complete Placid integration
- Three default templates
- Admin management interface
- Security implementation
- REST API endpoints
- Shortcode system
- Elementor compatibility