# TBB Forums Plugin

A custom role-based forum system built specifically for The Behaviour Bank (TBB) platform.

## Features

### 🔐 Role-Based Access Control
- **School Forum** - Accessible by School and Teacher roles
- **Parents Forum** - Accessible by Parents only
- **Teacher Forum** - Accessible by Teachers and School roles
- **Administrator** - Full access to all forums

### 👥 User Management
- Only registered and logged-in users can view and post
- Automatic role detection and permission enforcement
- User avatars and profile integration

### 💬 Forum Functionality
- Create discussion threads
- Reply to discussions with nested comments
- Real-time AJAX posting (no page reload)
- Comment threading and pagination
- User-friendly forms with validation

### 🎨 Design Integration
- Matches existing TBB site styling
- Uses same color scheme (#45a0ab teal, white text)
- Responsive design for mobile/tablet/desktop
- Consistent with portal-style.css design patterns

## Installation

1. The plugin folder is already in `/wp-content/plugins/tbb-forums/`
2. Go to WordPress Admin → Plugins
3. Find "TBB Forums"
4. Click "Activate"

The plugin will automatically create three default forums on activation.

## Usage

### Adding Forum Buttons to Welcome Page

Add this shortcode to your welcome page template or via Elementor:

```php
[tbb_forum_button]
```

This will display forum buttons based on the logged-in user's role.

### Displaying Forums List

To show all accessible forums in a grid:

```php
[tbb_forums_list]
```

### Manual Template Integration

Add to `template-welcome.php`:

```php
<div class="forum-section">
    <h2>Community Forums</h2>
    <?php echo do_shortcode('[tbb_forum_button]'); ?>
</div>
```

## Permission Matrix

| User Role      | School Forum | Parents Forum | Teacher Forum |
|----------------|--------------|---------------|---------------|
| Administrator  | ✅ Full      | ✅ Full       | ✅ Full       |
| School         | ✅ Access    | ❌ No Access  | ✅ Access     |
| Teacher        | ✅ Access    | ❌ No Access  | ✅ Access     |
| Parents        | ❌ No Access | ✅ Access     | ❌ No Access  |
| Not Logged In  | ❌ Redirect  | ❌ Redirect   | ❌ Redirect   |

## Plugin Structure

```
tbb-forums/
├── tbb-forums.php                      # Main plugin file
├── includes/
│   ├── class-post-types.php           # Forum and forum post registration
│   ├── class-permissions.php          # Access control logic
│   ├── class-forum-display.php        # Front-end rendering
│   ├── class-forum-actions.php        # Post/reply handling
│   ├── class-shortcodes.php           # Shortcodes for buttons
│   ├── class-styles.php               # CSS/JS enqueuing
│   └── class-functions.php            # Helper functions
├── templates/
│   ├── single-forum.php               # Forum view template
│   └── single-forum-post.php          # Discussion thread template
├── assets/
│   ├── css/
│   │   └── forums.css                 # Forum styles
│   └── js/
│       └── forums.js                  # AJAX and interactions
└── README.md                          # This file
```

## Admin Features

### Managing Forums

1. Go to **Forums** in WordPress admin
2. Edit any forum
3. Use the "Forum Settings" meta box to control who can access it
4. Check/uncheck roles: School, Teacher, Parents, Administrator

### Managing Forum Posts (Frontend - NEW!)

**Administrators now have powerful moderation controls directly on the forum pages:**

#### **On Any Discussion Post:**
Administrators will see three action buttons at the top of each discussion:

1. **🔒 Close Replies / 🔓 Open Replies**
   - Click to close or reopen replies for a specific discussion
   - Closed discussions show "Replies are closed" message
   - Useful for resolved topics or off-topic discussions

2. **🔀 Merge Post**
   - Combine duplicate or similar discussions into one
   - Opens a modal showing all other discussions in the same forum
   - Select target discussion to merge into
   - **All replies are moved** to the target discussion
   - Source discussion is deleted
   - Merge note is automatically added to target discussion
   - **Cannot be undone** - confirmation required

3. **🗑️ Delete Post**
   - Permanently delete a discussion and all its replies
   - **Cannot be undone** - confirmation required
   - Redirects back to forum after deletion

### Managing Forum Posts (Backend)

- View all forum posts in **Forums → Forum Posts**
- Moderate discussions from WordPress admin
- Assign posts to different forums
- Edit post content
- Use "Discussion Settings" meta box to control comment status

## User Features

### Creating a New Discussion

1. Navigate to any forum you have access to
2. Click the **"Start New Discussion"** button at the top
3. Fill in the topic title and your message
4. Click **"Post Discussion"**
5. The page will reload showing your new discussion

### Replying to Discussions

1. Click on any discussion to view it
2. Scroll to the **"Add Your Reply"** section at the bottom
3. Type your reply
4. Click **"Post Reply"**

### Visual Indicators

- **🔒 Closed discussions** show a red "Closed" badge - no new replies allowed
- **Closed discussions** appear slightly faded in the list
- **Reply counts** shown on each discussion

## Technical Details

### Closing Discussions (Admin)

Frontend method:
1. Open any discussion post
2. Look for "Discussion Settings" meta box (right sidebar)
3. Uncheck "Allow users to reply to this discussion"
4. Save the post

**Note:** All discussions are open by default. Only admins can close them.

## Default Forums Created

On activation, three forums are automatically created:

1. **School Forum**
   - Accessible by: School, Teacher, Administrator
   - For school-wide discussions

2. **Parents Forum**
   - Accessible by: Parents, Administrator
   - For parent-specific topics

3. **Teacher Forum**
   - Accessible by: Teacher, School, Administrator
   - For teacher collaboration

## Features

### AJAX Form Submission
- Post new discussions without page reload
- Real-time validation
- Success/error messages
- Auto-redirect after successful post

### User Experience
- Avatar display for all users
- "Time ago" formatting (e.g., "2 hours ago")
- Character counter on post titles (200 char max)
- Auto-resizing textareas
- Smooth scrolling to forms
- Unsaved changes warning

### Security
- WordPress nonce verification
- User capability checks
- Input sanitization and validation
- SQL injection protection
- XSS prevention

## Customization

### Changing Forum Icons

Edit `includes/class-shortcodes.php`, method `get_forum_icon()`:

```php
private function get_forum_icon($forum_type) {
    $icons = array(
        'school' => '🏫',
        'parents' => '👨‍👩‍👧‍👦',
        'teacher' => '👨‍🏫',
        'general' => '💬'
    );
    return isset($icons[$forum_type]) ? $icons[$forum_type] : $icons['general'];
}
```

### Changing Colors

Edit `assets/css/forums.css` and update:
- `#45a0ab` - Primary teal color
- `var(--e-global-color-astglobalcolor4)` - Hover state color

### Posts Per Page

Edit `includes/class-forum-display.php`, method `render_forum_posts()`:

```php
'posts_per_page' => 20, // Change this number
```

## Integration with Existing Site

### Matching Design Elements
- Uses same button styles as `.bheavbutton`
- Matches `.back-welcome-btn` styling
- Follows `.lodmorebutton` patterns
- Uses site color variables
- Responsive breakpoints match existing templates

### Compatible With
- MemberPress membership system
- Astra theme
- Elementor page builder
- ACF (Advanced Custom Fields)
- Existing user roles (school, teacher, parents)

## Shortcode Reference

### `[tbb_forum_button]`
Displays role-appropriate forum access buttons

**Usage:**
```
[tbb_forum_button]
```

**Output:** Buttons for all forums the current user can access

### `[tbb_forums_list]`
Displays grid of accessible forums with statistics

**Usage:**
```
[tbb_forums_list]
```

**Output:** Grid layout matching site's category cards

## Support & Maintenance

### Updating Forum Permissions

1. Edit a forum in admin
2. Use "Forum Settings" sidebar
3. Check/uncheck allowed roles
4. Save changes

### Troubleshooting

**Forums not showing?**
- Check user is logged in
- Verify user has correct role
- Check forum permissions in admin

**AJAX not working?**
- Check browser console for errors
- Verify jQuery is loaded
- Check nonce is being generated

**Styling issues?**
- Clear cache
- Check CSS file is loading
- Verify theme compatibility

## 🔌 Plugin Compatibility

### Disable Comments Plugin

**✅ Fully Compatible!** The TBB Forums plugin works perfectly alongside the "Disable Comments" plugin.

Even if you have Disable Comments active on your site to prevent spam on regular posts/pages, **forum discussions will always allow replies**. The plugin automatically:

- ✅ Forces comments to be **open** on all forum posts (priority 999 filters)
- ✅ Shows **actual comment counts** (not zero)
- ✅ Displays **all replies** properly  
- ✅ Allows users to **post new replies**
- ✅ Overrides Disable Comments filters specifically for `tbb_forum_post` post type

**No configuration needed** - it just works! You can safely keep both plugins active.

---

## 🎯 Usage Guide

### For Regular Users

1. **Access a forum** - Click a forum button from your dashboard
2. **Browse discussions** - See all recent discussions with reply counts
3. **Start a discussion** - Click "Start New Discussion" button, fill in the modal form
4. **Reply to discussions** - Click any discussion, scroll to reply form at bottom
5. **Closed discussions** - Marked with 🔒 badge, cannot be replied to

### For Administrators

All regular user features PLUS:

1. **Close/Open discussions** - Click the 🔒 button on any discussion post
2. **Delete discussions** - Click the 🗑️ button (permanently removes post and all replies)
3. **Merge discussions** - Click 🔀 to combine duplicate topics
   - Select which discussion to merge into
   - All replies are moved
   - Original post is deleted
   - Merge note added automatically

**Admin buttons only appear when viewing individual discussion posts (not on the forum list page).**

---

## Version History

- **1.0.0** - Initial release
  - Three default forums
  - Role-based permissions
  - AJAX posting
  - Comment threading
  - Mobile responsive
  - Disable Comments plugin compatibility

## Future Enhancements (Potential)

- Email notifications for replies
- Sticky posts
- Forum moderators
- Post reactions/likes
- File attachments
- Search functionality
- User reputation system
- Post categories/tags

