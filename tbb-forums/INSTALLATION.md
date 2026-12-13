# TBB Forums Installation & Setup Guide

## Quick Start (5 Minutes)

### Step 1: Activate the Plugin
1. Go to **WordPress Admin** → **Plugins**
2. Find **"TBB Forums"**
3. Click **"Activate"**

✅ Three forums are automatically created: School, Parents, and Teacher

### Step 2: Add Forum Button to Welcome Page

#### Option A: Edit the Template File (Recommended)

Open `wp-content/themes/astra-child/template-welcome.php` and add this code after line 223 (after the search section):

```php
<!-- Community Forums Section -->
<div class="forum-section tending_videos" style="margin-top: 40px;">
    <h2 class="elementor-heading-title elementor-size-default well_page_members_title">
        Community Forums
    </h2>
    <?php echo do_shortcode('[tbb_forum_button]'); ?>
</div>
```

#### Option B: Use Elementor/Page Builder

1. Edit the Welcome page in Elementor
2. Add a Shortcode widget
3. Insert: `[tbb_forum_button]`
4. Style as needed

### Step 3: Test the Forums

1. Log in as a **Teacher** user
2. Go to `/welcome/` page
3. You should see forum buttons
4. Click a forum button
5. Try posting a discussion
6. Try replying to a post

### Step 4: Verify Permissions

Test with different roles:

**As Teacher:**
- ✅ Can access Teacher Forum
- ✅ Can access School Forum
- ❌ Cannot access Parents Forum

**As Parent:**
- ✅ Can access Parents Forum
- ❌ Cannot access Teacher Forum
- ❌ Cannot access School Forum

**As School:**
- ✅ Can access School Forum
- ✅ Can access Teacher Forum
- ❌ Cannot access Parents Forum

## Detailed Configuration

### Customizing Forum Permissions

1. Go to **Forums** in admin
2. Edit any forum
3. Look for **"Forum Settings"** meta box (right sidebar)
4. Check/uncheck roles that should have access
5. **Save** the forum

### Creating New Forums

1. Go to **Forums** → **Add New**
2. Enter forum title and description
3. Set allowed roles in "Forum Settings"
4. Publish

### Styling Integration

The forums automatically use your site's existing styles:
- Primary color: `#45a0ab` (teal)
- Buttons match `.bheavbutton` styling
- Cards match `.members.categories` styling
- Responsive breakpoints align with existing templates

### Advanced Options

#### Change Posts Per Page

Edit `wp-content/plugins/tbb-forums/includes/class-forum-display.php`:

```php
'posts_per_page' => 20, // Line 81 - change this number
```

#### Customize Button Icons

Edit `wp-content/plugins/tbb-forums/includes/class-shortcodes.php`:

```php
private function get_forum_icon($forum_type) {
    $icons = array(
        'school' => '🏫',    // Change these emojis
        'parents' => '👨‍👩‍👧‍👦',
        'teacher' => '👨‍🏫',
        'general' => '💬'
    );
    return $icons[$forum_type];
}
```

#### Enable/Disable Features

In `wp-content/plugins/tbb-forums/includes/class-forum-actions.php`, you can:
- Require admin approval for posts (change `post_status` to 'pending')
- Enable/disable comments on posts
- Add custom fields to post form

## Integration Examples

### Example 1: Welcome Page Integration

Add to `template-welcome.php` around line 720 (after the socials section):

```php
<!-- Community Forums Section -->
<div class="forum-section tending_videos">
    <?php if (get_field('forum_section_title', 'options')) : ?>
        <h2><?php echo get_field('forum_section_title', 'options'); ?></h2>
    <?php else : ?>
        <h2>Community Forums</h2>
    <?php endif; ?>
    
    <div class="forum-buttons-wrapper">
        <?php echo do_shortcode('[tbb_forum_button]'); ?>
    </div>
</div>
```

### Example 2: Dedicated Forums Page

Create a new page called "Forums" and use this shortcode:

```
[tbb_forums_list]
```

This displays all accessible forums in a grid matching your site's category layout.

### Example 3: ACF Integration (Optional)

Add an ACF field for forum section:

1. Create ACF field "Show Forums Section" (Yes/No)
2. Add to Options page
3. Conditionally show forums:

```php
<?php if (get_field('show_forums_section', 'options') == 'yes') : ?>
    <?php echo do_shortcode('[tbb_forum_button]'); ?>
<?php endif; ?>
```

## Testing Checklist

After activation, test the following:

### Basic Functionality
- [ ] Plugin activates without errors
- [ ] Three forums are created
- [ ] Forums appear in admin menu
- [ ] Shortcode displays on welcome page

### Permissions - Teacher Role
- [ ] Can see Teacher Forum button
- [ ] Can see School Forum button
- [ ] Cannot see Parents Forum button
- [ ] Can access and post in allowed forums
- [ ] Redirected from Parents forum if tries to access directly

### Permissions - Parents Role
- [ ] Can see Parents Forum button
- [ ] Cannot see Teacher or School buttons
- [ ] Can access and post in Parents forum
- [ ] Redirected from other forums

### Permissions - School Role
- [ ] Can see School Forum button
- [ ] Can see Teacher Forum button
- [ ] Cannot see Parents Forum button
- [ ] Can access allowed forums

### Posting & Replies
- [ ] Can create new discussion
- [ ] AJAX submission works (no page reload)
- [ ] Success message appears
- [ ] New post appears in forum
- [ ] Can reply to discussions
- [ ] Nested replies work
- [ ] Avatars display correctly

### Design & Responsive
- [ ] Buttons match site style
- [ ] Colors are correct (#45a0ab)
- [ ] Mobile responsive
- [ ] Forms are user-friendly
- [ ] Pagination works

## Troubleshooting

### Issue: Forums not appearing in admin
**Solution:** Deactivate and reactivate the plugin, then refresh permalinks (Settings → Permalinks → Save)

### Issue: 404 errors on forum pages
**Solution:** Go to Settings → Permalinks → Click "Save Changes" (flushes rewrite rules)

### Issue: AJAX not working
**Solution:** 
1. Check browser console for errors
2. Verify jQuery is loaded
3. Hard refresh (Ctrl+F5 / Cmd+Shift+R)

### Issue: Permission denied errors
**Solution:**
1. Check user role is correct
2. Edit forum → verify allowed roles are checked
3. Clear cache

### Issue: Styles not matching site
**Solution:**
1. Clear browser cache
2. Check `assets/css/forums.css` is loading
3. Verify color variables in theme

## Database Tables Used

The plugin uses existing WordPress tables:
- `wp_posts` - Forums and forum posts
- `wp_postmeta` - Forum settings and associations
- `wp_comments` - Forum replies
- `wp_users` - User information

**No custom tables created** - fully compatible with WordPress core.

## Uninstalling

If you need to remove the plugin:

1. **Backup first!** Export forum content if needed
2. Deactivate the plugin
3. Delete forum posts/forums manually if desired
4. Delete plugin folder

## Support

For issues or questions:
1. Check this README
2. Review browser console for errors
3. Check WordPress debug.log
4. Verify all prerequisites are met

## Prerequisites

- WordPress 5.0+
- PHP 7.4+
- MemberPress (for role integration)
- Logged-in users with roles: school, teacher, parents, or administrator

## Version

**1.0.0** - Initial Release

