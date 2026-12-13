# TBB Forums - Administrator Quick Reference

## 🎯 Admin Controls Overview

As an administrator, you have **three powerful moderation tools** available directly on forum discussion pages.

## Where to Find Admin Controls

1. Navigate to any forum (School, Parents, or Teachers)
2. Click on **any discussion** to open it
3. Look at the **top-right** of the discussion post
4. You'll see three colored buttons (only visible to admins):
   - **🔒 Orange** = Close/Open Replies
   - **🔀 Blue** = Merge Post
   - **🗑️ Red** = Delete Post

---

## 🔒 Close/Open Replies

### When to Use
- Topic has been resolved
- Discussion is off-topic
- Temporary lock during investigation
- Want to prevent further replies

### How to Use
1. Click the **🔒 Close Replies** button
2. Confirm the action
3. Discussion is now closed
   - Users see "Replies are closed for this discussion"
   - No new replies can be added
   - Existing replies remain visible

### To Re-Open
1. Click the **🔓 Open Replies** button
2. Confirm the action
3. Users can now reply again

### Visual Indicators
- Closed discussions show **🔒 Closed** badge in the forum list
- Closed posts appear slightly faded (75% opacity)

---

## 🗑️ Delete Post

### When to Use
- Spam or inappropriate content
- Duplicate discussion (or use Merge instead)
- User request to remove content
- Violates forum rules

### How to Use
1. Click the **🗑️ Delete Post** button
2. Confirm: "Are you sure you want to delete this discussion?"
3. Discussion and **all replies** are permanently deleted
4. You're redirected back to the forum page

### ⚠️ Warning
- **Cannot be undone**
- Deletes the post AND all replies
- No trash/recovery option

---

## 🔀 Merge Posts

### When to Use
- Duplicate discussions on the same topic
- Similar questions that should be consolidated
- Want to combine related conversations
- Reduce clutter in the forum

### How to Use
1. Open the discussion you want to **merge FROM** (this will be deleted)
2. Click the **🔀 Merge Post** button
3. A modal opens showing all other discussions in the same forum
4. Select the target discussion to **merge INTO**
5. Review the warning message
6. Click **"Merge Posts"**
7. Confirm: "Are you absolutely sure?"
8. Merge completes:
   - All replies moved to target discussion
   - Merge note added to target post content
   - Source discussion deleted
   - You're redirected to the merged discussion

### What Happens
- **All replies** from source → moved to target
- **Merge note** automatically added:
  ```
  [Merged Discussion: "Original Title" was merged into this discussion on October 28, 2025 at 3:45 PM]
  ```
- **Source post** permanently deleted
- **Target post** gains all the replies
- **Reply count** updates automatically

### Example Workflow

**Scenario:** Two users created similar discussions:
- Post A: "How do I reset my password?"
- Post B: "Password reset not working"

**Action:**
1. Open Post B (the one to delete)
2. Click 🔀 Merge
3. Select "How do I reset my password?" from the dropdown
4. Confirm merge
5. Result: Post A now has all replies from both discussions

### ⚠️ Important
- **Cannot be undone**
- Choose the target carefully
- All source discussion data (except replies) is lost
- Replies maintain their original timestamps and authors

---

## 💡 Best Practices

### Before Deleting
- Consider closing instead (can be reversed)
- Check if it should be merged with another discussion
- Take a screenshot if you need a record

### Before Merging
- Read both discussions to ensure they're truly similar
- Choose the better-written/more popular post as the target
- Notify users if needed (add a reply before merging)

### Communication
- Consider adding a reply explaining why you're closing/merging
- Be transparent with your community
- Document your moderation decisions

---

## 🔐 Security

- Admin buttons only visible to users with `administrator` role
- All actions check user permissions server-side
- AJAX calls verify nonces to prevent CSRF attacks
- Confirmation dialogs prevent accidental actions
- Cannot delete/merge posts from other forums

---

## 📱 Mobile Support

All admin controls work perfectly on mobile devices:
- Buttons stack vertically on small screens
- Modal dialogs are mobile-responsive
- Touch-friendly button sizes
- Confirmation dialogs work on all devices

---

## 🐛 Troubleshooting

### "Permission denied" error
- Ensure you're logged in as an administrator
- Try logging out and back in
- Clear browser cache

### Buttons not visible
- Check you have administrator role
- Ensure you're on a discussion POST page (not the forum list)
- Check browser console for JavaScript errors

### Merge not working
- Ensure target discussion exists
- Check both posts are in the same forum
- Verify you have at least 2 discussions in the forum

---

**For more help, see README.md or contact support.**

