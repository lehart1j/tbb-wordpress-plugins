# TBB CTA Manager

A WordPress plugin for managing uniform Call-to-Action boxes with modal popups and drag-and-drop ordering.

## Features

- ✅ Create unlimited CTAs
- ✅ Uniform sizing for all CTAs
- ✅ Price display
- ✅ Short description (shown in CTA box)
- ✅ Detailed description (shown in modal popup)
- ✅ Purchase page URL
- ✅ Custom background colors per CTA
- ✅ Modal popup with "More Info" button
- ✅ Modal closes on: ESC key, click outside, close button
- ✅ Drag-and-drop reordering in admin
- ✅ Responsive 3x3 grid (adjusts to 2x2 on tablet, 1 column on mobile)
- ✅ Matches your site's color scheme

## Installation

1. Upload the `tbb-cta-manager` folder to `/wp-content/plugins/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. Go to **CTA Manager** in the admin menu to create CTAs

## Usage

### Creating CTAs

1. Go to **CTA Manager > Add New** in WordPress admin
2. Enter a title (e.g., "TBBS Growth Day")
3. Fill in the fields:
   - **Price**: e.g., £600
   - **Short Description**: Brief text shown in the CTA box
   - **Detailed Description**: Full details shown in modal popup
   - **Purchase Page URL**: Link for the "Book Now" button
   - **Background Color**: Choose a color (defaults to #e0e8a4)
   - **Display Order**: Set order number (or use drag-and-drop)
4. Click **Publish**

### Reordering CTAs

1. Go to **CTA Manager > Reorder CTAs**
2. Drag and drop CTAs to reorder
3. Changes save automatically

### Displaying CTAs

Use the shortcode on any page:

```
[tbb_ctas]
```

**Optional parameters:**
- `limit` - Number of CTAs to display (default: 9)
- `columns` - Number of columns (default: 3)

Examples:
```
[tbb_ctas limit="6" columns="2"]
[tbb_ctas limit="9" columns="3"]
```

## Styling

The plugin matches your site's existing styles:
- **Primary Color**: #45a0ab (teal)
- **Text Color**: #646467 (gray)
- **Background**: Custom per CTA (default: #e0e8a4)
- **Buttons**: Uppercase, 12px, letter-spacing 2px

## File Structure

```
tbb-cta-manager/
├── tbb-cta-manager.php          # Main plugin file
├── includes/
│   ├── class-post-types.php     # Register CTA post type
│   ├── class-meta-boxes.php     # CTA fields
│   ├── class-shortcode.php      # Display shortcode
│   ├── class-admin-order.php    # Drag-and-drop ordering
│   └── class-styles.php         # Enqueue assets
├── assets/
│   ├── css/
│   │   └── frontend.css         # Frontend styles
│   └── js/
│       └── frontend.js          # Modal functionality
└── README.md                    # Documentation
```

## Support

For issues or questions, contact TBB Development Team.

## Changelog

### Version 1.0.0
- Initial release
- CTA post type with custom fields
- Modal popup functionality
- Drag-and-drop reordering
- Responsive grid layout
- Shortcode implementation

