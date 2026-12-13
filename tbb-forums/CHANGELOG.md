# TBB Forums - Changelog

## Version 1.1.0 - October 28, 2025

### ✨ New Features
- **Delete Individual Comments** - Administrators can now delete individual replies/comments
  - Delete button (🗑️) appears next to each comment for admins
  - Smooth fade-out animation when deleting
  - Automatic reply count update after deletion
  - Confirmation dialog prevents accidental deletions
  - AJAX-powered for instant removal without page reload

### 🐛 Critical Bug Fixes

#### Fixed Duplicate Content Rendering Issue
- **Fixed "old layout stacking above new layout"** - Content no longer renders twice
- Disabled redundant `display_forum_content` filter that conflicted with custom template
- Single template (`single-forum.php`) now handles all layout rendering
- Eliminated duplicate forum posts/threads display

#### Fixed "Start New Discussion" Button
- **Form submission now works correctly** - No more "leave page" warnings
- Implemented proper event delegation for dynamic form handling
- Fixed nonce retrieval from form element instead of global variable
- Improved `formChanged` tracking to only apply to new post modal
- Reset form state correctly on modal close or successful submission
- Modal closes automatically after successful post submission

#### Fixed "Close/Open Replies" Functionality ✅
- **Admin can now properly close and open discussions** - The button actually works!
- **Root cause identified and fixed:** Filter was always returning `true`, overriding database status
- Modified `enable_comments_on_forum_posts()` in `class-post-types.php` to:
  - Read actual `comment_status` from database using direct SQL query
  - Respect admin-set "closed" status instead of forcing all comments open
  - Still override Disable Comments plugin for posts that should be open
- Enhanced AJAX handler (`admin_toggle_comments`) with:
  - Direct database updates using `$wpdb->update()`
  - Aggressive cache clearing (`clean_post_cache`, `wp_cache_delete`)
  - Status verification before and after update
  - Comprehensive error logging for debugging
- Frontend template (`single-forum-post.php`) correctly shows:
  - Reply form when discussion is open
  - "Discussion closed" message when closed
  - Button toggles between 🔒 Close Replies / 🔓 Open Replies

### 🔧 Technical Improvements
- **Enhanced error logging** - Extensive debug logs for comment status changes
  - Logs every step of AJAX toggle process
  - Shows status BEFORE and AFTER database update
  - Tracks database update result and MySQL errors
  - Helps diagnose issues quickly with `TBB Forums:` prefixed log entries
- **Better JavaScript debugging** - Full JSON response logging in console
  - Detailed error messages with expected vs actual values
  - Clearer console output for troubleshooting
- **Improved event handling** - All admin buttons use event delegation
  - Works with dynamically added elements
  - Prevents timing issues with script loading
  - More reliable button functionality
- **Version bumps for cache busting** - Ensured latest assets load after updates

### 🎨 UI/UX Improvements
- **Comment delete button styling** - Smaller, inline style that fits naturally in comment flow
- **Smooth animations** - Comments fade out gracefully when deleted
- **Better admin controls** - All moderation tools now fully functional and consistent
- **Improved feedback** - Success/error messages for all admin actions

### 📝 Code Quality
- **Consistent nonce handling** - Standardized to `tbb_forum_nonce` throughout plugin
- **Proper security checks** - All AJAX handlers verify permissions and nonces
- **Clean separation of concerns** - Template handles display, classes handle logic
- **Better code documentation** - Added comments explaining complex logic

---

## Version 1.0.2 - October 28, 2025

### 🔧 Critical Layout Fix
- **Fixed sidebar display issue** - Teal section now displays as top header, not left sidebar
- **Added aggressive layout overrides** to prevent Astra theme flex layout from creating side-by-side display
- **Force vertical layout** with `display: block !important` on all container elements
- **Proper content width** - Max-width 1200px with responsive padding
- **Smaller header** - Reduced from 60px to 30px padding for cleaner look
- **Compact title** - 32px font size (down from 42px)
- **Inline stats** - Stats display inline with bullet separator instead of separate badges

### ✨ Major UX Improvements
- **Modal-based new post creation** - Clean interface with "Start New Discussion" button
- **Cleaner forum list view** - No inline form, just button at top + list of discussions
- **Better mobile experience** - Modal works great on small screens

### 🛠️ Admin Features (New!)
- **Delete posts** - Administrators can delete any discussion
- **Close/Open replies** - Control whether users can reply to specific discussions
- **Merge posts** - Combine duplicate/similar discussions into one (moves all replies)
- **Admin-only controls** - Buttons only visible to administrators
- **Confirmation dialogs** - Prevent accidental deletions/merges
- **Merge notes** - Automatic note added to merged discussions showing source

### 🎨 Design Improvements
- **Cleaner cards** - Reduced shadows and border-radius for more subtle look
- **Better spacing** - Optimized padding throughout for modern feel
- **Consistent styling** - All sections use left teal accent border (4px)
- **Improved mobile responsive** - Better padding and font sizes on small screens
- **Modal animations** - Smooth slide-in effect with backdrop blur
- **Color-coded admin buttons** - Orange (close), Blue (merge), Red (delete)
- **Consistent card design** - all sections use white cards with left border accent
- **Simplified color scheme** - dark gray headings, lighter shadows, cleaner borders
- **Better visual hierarchy** - smaller, more readable font sizes throughout
- **Modern spacing** - consistent padding and margins across all elements
- **Mobile-first responsive** - looks great on all devices

### 🔧 Disable Comments Plugin Compatibility ✅
- **Added 4 high-priority filters** (priority 999) to completely override Disable Comments
  - `comments_open` - force comments open on forum posts
  - `pings_open` - enable pingbacks override
  - `comments_array` - show actual comments instead of empty array
  - `get_comments_number` - return real comment count instead of 0
- **Template override** - prevents Disable Comments from hiding comment template
- **Full compatibility** - both plugins work perfectly together
- **No configuration needed** - automatic override for `tbb_forum_post` type only

### 🐛 Bug Fixes
- **Fixed reply visibility** - replies now display using direct `get_comments()` call
- **Fixed comment form** - always shows for logged-in users with access
- **Fixed comment count** - displays actual number of replies
- **Fixed nested replies** - proper threading up to 3 levels deep
- **Removed temporary scripts** - `enable-comments.php` deleted (no longer needed)

### 📚 Documentation
- Added Plugin Compatibility section to README
- Created CHANGELOG.md for version tracking
- Documented Disable Comments integration with technical details
- Updated installation instructions
- Added troubleshooting tips

### 🎯 Design Philosophy
The new design follows these principles:
- **Clean and minimal** - removed visual clutter
- **Content-first** - wider content area, smaller header
- **Consistent styling** - unified card design with left border accent
- **Better readability** - improved typography and spacing
- **Professional appearance** - modern shadows and subtle effects

---

## Version 1.0.0 - Initial Release

### Features
- Three role-based forums (School, Parents, Teachers)
- Permission system based on WordPress roles
- Discussion threading with nested replies
- AJAX form submission
- Mobile-responsive design
- Admin moderation controls
- Forum statistics
- Modern teal gradient design

