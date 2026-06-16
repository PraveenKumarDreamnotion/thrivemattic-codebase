# AI Share - WordPress Plugin

A WordPress plugin that adds AI-powered sharing functionality to your content, similar to AddToAny but specifically designed for sharing with ChatGPT and other AI platforms.

## Description

AI Share allows visitors to easily share your content with AI platforms like ChatGPT. When enabled, a share button appears on your posts and pages. Clicking the button redirects users to ChatGPT with a pre-filled prompt containing your content URL and any custom instructions you've defined.

## Features

### 🎛️ Admin Settings
- **Global ChatGPT Prompt**: Set a default prompt that will be used when sharing content
- **Content Type Control**: Enable/disable the feature for Posts, Pages, and Custom Post Types
- **Button Positioning**: Choose where the share button appears (above/below content, or both)
- **Button Customization**: Customize button text, style, and appearance
- **Analytics**: Track share clicks and view usage statistics

### 📝 Per-Post/Page Settings
- **Individual Control**: Enable or disable AI Share for specific posts/pages
- **Custom Prompts**: Override the global prompt with post-specific instructions
- **Share Statistics**: View how many times each post has been shared

### 🎨 Frontend Features
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices
- **Multiple Styles**: Choose from different button styles (default, minimal, rounded)
- **Shortcode Support**: Use `[ai_share]` shortcode to place buttons anywhere
- **Accessibility**: Full keyboard navigation and screen reader support
- **Dark Mode**: Automatic dark mode detection and styling

### 🔒 Security & Performance
- **Custom Database Tables**: All data stored in dedicated tables (no interference with WordPress core)
- **Nonce Verification**: All forms and AJAX requests are secured
- **Data Sanitization**: All user inputs are properly sanitized and validated
- **Performance Optimized**: Minimal impact on page load times

## Installation

1. **Upload the Plugin**
   - Upload the `ai-share` folder to your `/wp-content/plugins/` directory
   - Or upload the plugin ZIP file through WordPress admin

2. **Activate the Plugin**
   - Go to **Plugins > Installed Plugins** in your WordPress admin
   - Find "AI Share" and click **Activate**

3. **Configure Settings**
   - Go to **AI Share > Settings** in your admin menu
   - Set your ChatGPT prompt and configure other options
   - Save your settings

## Configuration

### Global Settings

Navigate to **AI Share > Settings** to configure:

- **ChatGPT Prompt**: The default prompt that will be sent to ChatGPT
- **Enable for Content Types**: Choose which post types should show the share button
- **Button Position**: Select where the button appears (above content, below content, or both)
- **Button Style**: Choose from different visual styles
- **Analytics**: Enable/disable share tracking

### Per-Post Settings

When editing any post or page:

1. Look for the **AI Share** meta box in the sidebar
2. Check "Enable AI Share" to activate for this specific post
3. Optionally add a custom prompt (overrides the global prompt)
4. Save your post

### Shortcode Usage

Use the shortcode `[ai_share]` anywhere in your content to manually place a share button:

```
[ai_share]
```

## Database Structure

The plugin creates three custom tables to store all data:

- `wp_ai_share_settings`: Global plugin settings
- `wp_ai_share_posts`: Per-post configuration and statistics
- `wp_ai_share_analytics`: Share click tracking and analytics

## File Structure

```
ai-share/
├── ai-share.php                 # Main plugin file
├── README.md                    # This file
├── includes/
│   ├── class-ai-share-database.php
│   ├── class-ai-share-admin.php
│   ├── class-ai-share-frontend.php
│   ├── class-ai-share-meta-box.php
│   └── class-ai-share-settings.php
├── assets/
│   ├── css/
│   │   ├── ai-share-admin.css
│   │   └── ai-share-frontend.css
│   └── js/
│       ├── ai-share-admin.js
│       ├── ai-share-frontend.js
│       └── ai-share-meta-box.js
└── docs/
    └── prd.txt                  # Product Requirements Document
```

## Hooks and Filters

### Actions

- `ai_share_before_button`: Fires before the share button is rendered
- `ai_share_after_button`: Fires after the share button is rendered
- `ai_share_button_clicked`: Fires when a share button is clicked
- `ai_share_settings_saved`: Fires when settings are saved

### Filters

- `ai_share_button_html`: Modify the button HTML output
- `ai_share_prompt`: Modify the prompt before sending to ChatGPT
- `ai_share_enabled_post_types`: Modify which post types are enabled
- `ai_share_button_position`: Modify button positioning logic

## API Functions

### Core Functions

```php
// Check if AI Share is enabled for a post
ai_share_is_enabled($post_id);

// Get the prompt for a specific post
ai_share_get_prompt($post_id);

// Get share statistics for a post
ai_share_get_share_count($post_id);

// Manually render a share button
ai_share_render_button($post_id, $args = array());
```

### Database Functions

```php
// Get a setting value
ai_share_get_setting($key, $default = null);

// Set a setting value
ai_share_set_setting($key, $value);

// Get post-specific settings
ai_share_get_post_settings($post_id);

// Record a share click
ai_share_record_share($post_id);
```

## Troubleshooting

### Common Issues

**Share button not appearing:**
- Check if AI Share is enabled for the post type in settings
- Verify the post/page has AI Share enabled in the meta box
- Check if the button position setting matches your expectations

**Button styling issues:**
- Clear your browser cache
- Check for CSS conflicts with your theme
- Verify the CSS files are loading properly

**Analytics not working:**
- Ensure analytics are enabled in settings
- Check browser console for JavaScript errors
- Verify AJAX is working on your site

### Debug Mode

Enable WordPress debug mode to see detailed error messages:

```php
// Add to wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

## Changelog

### Version 1.0.0
- Initial release
- Basic share functionality
- Admin settings page
- Per-post configuration
- Analytics tracking
- Custom database tables
- Responsive design
- Accessibility features

## Support

For support, feature requests, or bug reports:

1. Check the troubleshooting section above
2. Review the WordPress debug log for errors
3. Test with a default theme to rule out conflicts
4. Contact the plugin developer with detailed information

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This plugin is licensed under the GPL v2 or later.

## Credits

- Built with WordPress best practices
- Uses jQuery for enhanced interactivity
- Follows WordPress coding standards
- Implements proper security measures

---

**AI Share** - Making AI-powered content sharing simple and effective.
