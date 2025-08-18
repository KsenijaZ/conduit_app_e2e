# Quick Start Guide - P&S Generator

## 5-Minute Setup

### Step 1: Install Plugin
1. Upload `prints-spirit-generator` folder to `/wp-content/plugins/`
2. Activate via **Plugins** page in WordPress admin
3. Look for "P&S Generator" in admin menu

### Step 2: Configure Placid API
1. Create account at [placid.app](https://placid.app)
2. Create a PDF template in Placid dashboard
3. Copy your API key
4. Go to **P&S Generator > Settings**
5. Paste API key in "Placid API Key" field
6. Click "Save Changes"

### Step 3: Test Storage
1. In Settings page, click "Test Storage" button
2. Verify you see "Storage test successful!" message
3. If not, check file permissions on your server

### Step 4: Configure Templates
1. Go to **P&S Generator > Templates**
2. Edit existing templates or create new ones
3. For each template:
   - Set the **Placid Template ID** (from your Placid dashboard)
   - Configure fields to match your template layers
   - Save changes

### Step 5: Add to Page
1. Edit any page or post
2. Add shortcode: `[ps_posters_form]`
3. Publish and test

## Default Template Setup

### House Rules Template
**Placid Template Requirements:**
- Layer: `property_name` (text)
- Layer: `rule_1_title` (text)
- Layer: `rule_1_text` (text)
- Layer: `rule_2_title` (text)
- Layer: `rule_2_text` (text)
- Layer: `guide_url` (text/URL)

### Welcome Sign Template
**Placid Template Requirements:**
- Layer: `property_name` (text)
- Layer: `welcome_message` (text)
- Layer: `host_name` (text)
- Layer: `host_phone` (text)
- Layer: `qr_code_url` (image/QR)

### WiFi Access Template
**Placid Template Requirements:**
- Layer: `network_name` (text)
- Layer: `network_password` (text)
- Layer: `qr_code_data` (QR code - auto-generated)

## Testing Checklist

- [ ] Plugin activated successfully
- [ ] API key configured and saved
- [ ] Storage test passes
- [ ] Template configured with correct Placid ID
- [ ] Shortcode displays form on frontend
- [ ] Form validation works
- [ ] PDF generation succeeds
- [ ] Download works correctly

## Common First-Time Issues

### "No templates available"
**Fix:** Go to Templates and ensure at least one template is configured

### "Placid API key not configured"
**Fix:** Add your API key in Settings > API Configuration

### "Template not found"
**Fix:** Verify Placid Template ID matches exactly between plugin and Placid dashboard

### Form doesn't display
**Fix:** Check if theme supports shortcodes. Try adding to a Text widget or page content.

### PDF generation fails
**Fix:** 
1. Verify API key is correct
2. Check Placid template exists and is published
3. Ensure field names match template layers
4. Check error logs in WP Debug

## Next Steps

Once basic setup works:

1. **Customize styling** - Add CSS to match your theme
2. **Configure access gates** - Add password/token protection if needed
3. **Set up storage** - Choose appropriate storage mode for your needs
4. **Add more templates** - Create additional PDF templates
5. **Configure cleanup** - Set file retention period in settings

## Getting Support

If you encounter issues:

1. Enable WP Debug mode
2. Check error logs
3. Test with default templates first
4. Verify Placid account and templates are working
5. Check file/folder permissions