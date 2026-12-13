<?php
/**
 * Admin Settings Page
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Handle form submission
if (isset($_POST['tbb_popup_settings_submit'])) {
    check_admin_referer('tbb_popup_settings');
    
    // Save settings
    update_option('tbb_popup_global_enabled', isset($_POST['global_enabled']) ? 1 : 0);
    
    echo '<div class="notice notice-success"><p>Settings saved successfully!</p></div>';
}

// Handle clear all preferences
if (isset($_POST['tbb_clear_all_preferences'])) {
    check_admin_referer('tbb_clear_preferences');
    global $wpdb;
    $table_name = $wpdb->prefix . 'tbb_popup_preferences';
    $wpdb->query("TRUNCATE TABLE $table_name");
    echo '<div class="notice notice-success"><p>All popup preferences cleared!</p></div>';
}

// Handle delete specific preference
if (isset($_GET['tbb_delete_pref']) && isset($_GET['_wpnonce'])) {
    if (wp_verify_nonce($_GET['_wpnonce'], 'delete_pref_' . $_GET['tbb_delete_pref'])) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_popup_preferences';
        $wpdb->delete($table_name, array('id' => intval($_GET['tbb_delete_pref'])), array('%d'));
        echo '<div class="notice notice-success"><p>Preference deleted!</p></div>';
    }
}

$global_enabled = get_option('tbb_popup_global_enabled', 1);
?>

<div class="wrap">
    <h1>TBB Page Popups Settings</h1>
    
    <div class="tbb-popup-settings">
        <form method="post" action="">
            <?php wp_nonce_field('tbb_popup_settings'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="global_enabled">Enable Popups</label>
                    </th>
                    <td>
                        <label>
                            <input type="checkbox" name="global_enabled" id="global_enabled" value="1" <?php checked($global_enabled, 1); ?>>
                            Enable popups site-wide
                        </label>
                        <p class="description">Uncheck to disable all popups temporarily.</p>
                    </td>
                </tr>
            </table>
            
            <p class="submit">
                <input type="submit" name="tbb_popup_settings_submit" class="button button-primary" value="Save Settings">
            </p>
        </form>
        
        <hr>
        
        <h2>How to Use</h2>
        <ol>
            <li>Create a new popup from <a href="<?php echo admin_url('post-new.php?post_type=tbb_popup'); ?>">Add New Popup</a></li>
            <li>Add your title and content (supports text and shortcodes)</li>
            <li>In the "Popup Settings" meta box:
                <ul>
                    <li>Add a video URL/shortcode if you want video tracking</li>
                    <li>Select which pages to display the popup on (for auto-display)</li>
                    <li>Or enable "Show on all pages"</li>
                </ul>
            </li>
            <li>Publish the popup</li>
            <li>Copy the shortcode from the meta box and use it anywhere!</li>
        </ol>
        
        <h3>Shortcode Usage</h3>
        <p>After creating a popup, you can embed it using shortcodes:</p>
        <ul>
            <li><code>[tbb_popup id="123"]</code> - Auto-shows after 1 second</li>
            <li><code>[tbb_popup id="123" trigger="button" button_text="View More"]</code> - Shows when button is clicked</li>
            <li><code>[tbb_popup id="123" trigger="link" link_text="Click here"]</code> - Shows when link is clicked</li>
        </ul>
        <p>Use in posts, pages, templates, or even in your custom <code>template-welcome.php</code> file!</p>
        
        <h3>Features</h3>
        <ul>
            <li>✓ Only shows to logged-in users</li>
            <li>✓ Users can check "Don't show this again"</li>
            <li>✓ Automatically hides after video is watched completely</li>
            <li>✓ Page-specific targeting</li>
            <li>✓ Matches site theme styling</li>
        </ul>
        
        <hr>
        
        <h2>User Preferences</h2>
        <p>View and manage user popup preferences:</p>
        
        <?php
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_popup_preferences';
        $preferences = $wpdb->get_results("SELECT * FROM $table_name ORDER BY updated_at DESC LIMIT 100");
        $total_count = $wpdb->get_var("SELECT COUNT(*) FROM $table_name");
        
        if ($preferences) :
        ?>
            <p><strong>Total Preferences: <?php echo $total_count; ?></strong></p>
            
            <form method="post" style="margin-bottom: 20px;">
                <?php wp_nonce_field('tbb_clear_preferences'); ?>
                <button type="submit" name="tbb_clear_all_preferences" class="button button-secondary" 
                        onclick="return confirm('Are you sure you want to clear ALL popup preferences? This cannot be undone!');">
                    Clear All Preferences
                </button>
                <span class="description">This will allow all popups to show again for all users.</span>
            </form>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User ID</th>
                        <th>Username</th>
                        <th>Popup ID</th>
                        <th>Popup Title</th>
                        <th>Don't Show Again</th>
                        <th>Video Watched</th>
                        <th>Created</th>
                        <th>Last Updated</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($preferences as $pref) : 
                        $user = get_userdata($pref->user_id);
                        $popup = get_post($pref->popup_id);
                        $delete_url = add_query_arg(array(
                            'tbb_delete_pref' => $pref->id,
                            '_wpnonce' => wp_create_nonce('delete_pref_' . $pref->id)
                        ));
                    ?>
                        <tr>
                            <td><?php echo $pref->id; ?></td>
                            <td><?php echo $pref->user_id; ?></td>
                            <td><?php echo $user ? $user->user_login : '<em>User not found</em>'; ?></td>
                            <td><?php echo $pref->popup_id; ?></td>
                            <td><?php echo $popup ? $popup->post_title : '<em>Popup not found</em>'; ?></td>
                            <td><?php echo $pref->dont_show_again ? '✓ Yes' : '— No'; ?></td>
                            <td><?php echo $pref->video_watched ? '✓ Yes' : '— No'; ?></td>
                            <td><?php echo $pref->created_at; ?></td>
                            <td><?php echo $pref->updated_at; ?></td>
                            <td>
                                <a href="<?php echo esc_url($delete_url); ?>" 
                                   class="button button-small"
                                   onclick="return confirm('Delete this preference?');">Delete</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($total_count > 100) : ?>
                <p><em>Showing 100 most recent preferences out of <?php echo $total_count; ?> total.</em></p>
            <?php endif; ?>
        <?php else : ?>
            <p><strong>No user preferences recorded yet.</strong></p>
            <p>Preferences will appear here when users check "Don't show this again" or watch videos completely.</p>
        <?php endif; ?>
    </div>
</div>

<style>
.tbb-popup-settings {
    max-width: 900px;
}
.tbb-popup-settings h2 {
    margin-top: 30px;
}
.tbb-popup-settings ul,
.tbb-popup-settings ol {
    margin-left: 20px;
}
.tbb-popup-settings li {
    margin-bottom: 8px;
}
</style>

