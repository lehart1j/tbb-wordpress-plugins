# TBB Page Popups

A custom WordPress plugin for displaying targeted pop-ups on specific pages with advanced user tracking and video completion detection.

## Features

✅ **Page-Specific Targeting** - Show popups on specific pages or all pages  
✅ **User Authentication** - Only displays to logged-in users  
✅ **Video Tracking** - Automatically hides popup after video is watched completely  
✅ **User Preferences** - "Don't show this again" checkbox  
✅ **Theme Integration** - Matches your site's theme styling  
✅ **Multi-Video Support** - Works with YouTube, Vimeo, HTML5 video, and video shortcodes  
✅ **Responsive Design** - Mobile-friendly popups  
✅ **Easy Management** - Custom post type for creating and managing popups  

## Installation

1. Upload the `tbb-page-popups` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. The database table will be created automatically on activation

## Usage

### Creating a Popup

1. Go to **Page Popups > Add New** in your WordPress admin
2. Enter a title for your popup (this will be displayed as the heading)
3. Add content in the editor (supports text, HTML, and shortcodes)
4. In the **Popup Settings** meta box:
   - Add a video URL or shortcode (optional) - e.g., `[presto_player id=123]`
   - Choose to show on all pages OR select specific pages
5. Click **Publish**

### Video Tracking

If you add a video URL/shortcode:
- The plugin will automatically detect when the video is watched completely
- The popup will auto-close 2 seconds after video completion
- The user won't see the popup again (video watched status is saved)

Supported video formats:
- YouTube embeds (iframe)
- Vimeo embeds (iframe)
- HTML5 video tags
- Video shortcodes (Presto Player, etc.)

### Settings

Go to **Page Popups > Settings** to:
- Enable/disable all popups globally
- View user preferences and tracking data
- Reset individual user preferences

## User Experience

When a logged-in user visits a page with a popup:

1. Popup appears after 1 second delay
2. User can:
   - Watch the video (if included)
   - Read the content
   - Check "Don't show this again"
   - Close with X button, ESC key, or clicking outside
3. If video is watched completely OR "don't show again" is checked, the popup won't appear again

## Database

The plugin creates a table `wp_tbb_popup_preferences` to store:
- User ID
- Popup ID
- Don't show again preference
- Video watched status
- Timestamps

## Developer Notes

### Hooks Available

You can extend the plugin functionality using WordPress hooks.

### File Structure

```
tbb-page-popups/
├── assets/
│   ├── css/
│   │   ├── admin.css
│   │   └── popup.css
│   └── js/
│       ├── admin.js
│       └── popup.js
├── includes/
│   ├── admin-settings.php
│   └── metaboxes.php
├── tbb-page-popups.php
└── README.md
```

## Support

For issues or questions, contact the TBB development team.

## Changelog

### Version 1.0.0
- Initial release
- Page-specific popup targeting
- Video tracking functionality
- User preference management
- Theme-matched styling

