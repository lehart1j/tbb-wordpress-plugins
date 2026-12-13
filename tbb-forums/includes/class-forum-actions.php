<?php
/**
 * Forum Actions - Handle post submissions and replies
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Actions {
    
    public function __construct() {
        add_action('wp_ajax_tbb_submit_forum_post', array($this, 'handle_new_post'));
        add_action('wp_ajax_nopriv_tbb_submit_forum_post', array($this, 'handle_new_post_nopriv'));
        
        add_action('comment_post', array($this, 'handle_forum_reply'), 10, 3);
        
        // Add meta box for forum selection in admin
        add_action('add_meta_boxes', array($this, 'add_forum_meta_boxes'));
        add_action('save_post_tbb_forum', array($this, 'save_forum_meta'));
        add_action('save_post_tbb_forum_post', array($this, 'save_post_meta'));
        
        // Allow admins to enable/disable comments in quick edit
        add_filter('quick_edit_show_taxonomy', array($this, 'show_comments_quick_edit'), 10, 3);
        
        // Admin AJAX actions
        add_action('wp_ajax_tbb_admin_toggle_comments', array($this, 'admin_toggle_comments'));
        add_action('wp_ajax_tbb_admin_delete_post', array($this, 'admin_delete_post'));
        add_action('wp_ajax_tbb_admin_delete_comment', array($this, 'admin_delete_comment'));
        add_action('wp_ajax_tbb_get_mergeable_posts', array($this, 'get_mergeable_posts'));
        add_action('wp_ajax_tbb_admin_merge_posts', array($this, 'admin_merge_posts'));
    }
    
    /**
     * Show comments option in quick edit for admins
     */
    public function show_comments_quick_edit($show, $taxonomy_name, $post_type) {
        if ($post_type === 'tbb_forum_post') {
            return true;
        }
        return $show;
    }
    
    /**
     * Handle new forum post submission (AJAX)
     */
    public function handle_new_post() {
        check_ajax_referer('tbb_forum_nonce', 'tbb_forum_nonce');
        
        $user_id = get_current_user_id();
        if (!$user_id) {
            wp_send_json_error(array('message' => __('You must be logged in to post.', 'tbb-forums')));
        }
        
        $forum_id = intval($_POST['forum_id']);
        $post_title = sanitize_text_field($_POST['post_title']);
        $post_content = wp_kses_post($_POST['post_content']);
        
        // Check permissions
        if (!TBB_Forum_Permissions::can_access_forum($forum_id, $user_id)) {
            wp_send_json_error(array('message' => __('You do not have permission to post in this forum.', 'tbb-forums')));
        }
        
        // Validate
        if (empty($post_title) || empty($post_content)) {
            wp_send_json_error(array('message' => __('Please fill in all fields.', 'tbb-forums')));
        }
        
        // Create post
        $post_id = wp_insert_post(array(
            'post_title' => $post_title,
            'post_content' => $post_content,
            'post_type' => 'tbb_forum_post',
            'post_status' => 'publish',
            'post_author' => $user_id,
        ));
        
        if (is_wp_error($post_id)) {
            wp_send_json_error(array('message' => __('Failed to create post. Please try again.', 'tbb-forums')));
        }
        
        // Save forum association
        update_post_meta($post_id, '_forum_id', $forum_id);
        
        wp_send_json_success(array(
            'message' => __('Your discussion has been posted!', 'tbb-forums'),
            'post_url' => get_permalink($post_id),
            'reload' => true
        ));
    }
    
    /**
     * Handle non-logged in users
     */
    public function handle_new_post_nopriv() {
        wp_send_json_error(array('message' => __('You must be logged in to post.', 'tbb-forums')));
    }
    
    /**
     * Handle forum reply
     */
    public function handle_forum_reply($comment_id, $comment_approved, $commentdata) {
        $post_id = $commentdata['comment_post_ID'];
        
        if (get_post_type($post_id) === 'tbb_forum_post') {
            // Update reply count or trigger notifications here
            do_action('tbb_forum_new_reply', $comment_id, $post_id);
        }
    }
    
    /**
     * Add meta boxes for forums
     */
    public function add_forum_meta_boxes() {
        add_meta_box(
            'forum_settings',
            __('Forum Settings', 'tbb-forums'),
            array($this, 'render_forum_settings_meta_box'),
            'tbb_forum',
            'side',
            'default'
        );
        
        add_meta_box(
            'forum_post_settings',
            __('Forum', 'tbb-forums'),
            array($this, 'render_post_forum_meta_box'),
            'tbb_forum_post',
            'side',
            'default'
        );
        
        add_meta_box(
            'forum_post_comment_control',
            __('Discussion Settings', 'tbb-forums'),
            array($this, 'render_comment_control_meta_box'),
            'tbb_forum_post',
            'side',
            'default'
        );
    }
    
    /**
     * Render forum settings meta box
     */
    public function render_forum_settings_meta_box($post) {
        $allowed_roles = get_post_meta($post->ID, '_forum_allowed_roles', true);
        if (!is_array($allowed_roles)) {
            $allowed_roles = array();
        }
        
        $all_roles = array(
            'school' => 'School',
            'teacher' => 'Teacher',
            'parents' => 'Parents',
            'administrator' => 'Administrator'
        );
        
        wp_nonce_field('forum_settings_nonce', 'forum_settings_nonce');
        
        echo '<div class="forum-roles-selection">';
        echo '<p><strong>' . __('Who can access this forum?', 'tbb-forums') . '</strong></p>';
        
        foreach ($all_roles as $role_key => $role_label) {
            $checked = in_array($role_key, $allowed_roles) ? 'checked' : '';
            echo '<label style="display: block; margin-bottom: 8px;">';
            echo '<input type="checkbox" name="forum_allowed_roles[]" value="' . esc_attr($role_key) . '" ' . $checked . '> ';
            echo esc_html($role_label);
            echo '</label>';
        }
        
        echo '</div>';
    }
    
    /**
     * Render post forum selection meta box
     */
    public function render_post_forum_meta_box($post) {
        $selected_forum = get_post_meta($post->ID, '_forum_id', true);
        
        $forums = get_posts(array(
            'post_type' => 'tbb_forum',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC'
        ));
        
        wp_nonce_field('forum_post_settings_nonce', 'forum_post_settings_nonce');
        
        echo '<select name="forum_id" style="width: 100%;">';
        echo '<option value="">' . __('Select Forum', 'tbb-forums') . '</option>';
        
        foreach ($forums as $forum) {
            $selected = ($selected_forum == $forum->ID) ? 'selected' : '';
            echo '<option value="' . esc_attr($forum->ID) . '" ' . $selected . '>';
            echo esc_html($forum->post_title);
            echo '</option>';
        }
        
        echo '</select>';
    }
    
    /**
     * Render comment control meta box (Admin only)
     */
    public function render_comment_control_meta_box($post) {
        if (!current_user_can('administrator')) {
            return;
        }
        
        $comment_status = $post->comment_status;
        
        echo '<p><strong>' . __('Allow Replies?', 'tbb-forums') . '</strong></p>';
        echo '<p class="description">' . __('Only administrators can close discussions.', 'tbb-forums') . '</p>';
        echo '<label style="display: block; margin: 10px 0;">';
        echo '<input type="checkbox" name="enable_comments" value="1" ' . checked($comment_status, 'open', false) . '> ';
        echo __('Allow users to reply to this discussion', 'tbb-forums');
        echo '</label>';
    }
    
    /**
     * Save forum meta data
     */
    public function save_forum_meta($post_id) {
        if (!isset($_POST['forum_settings_nonce']) || !wp_verify_nonce($_POST['forum_settings_nonce'], 'forum_settings_nonce')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $allowed_roles = isset($_POST['forum_allowed_roles']) ? $_POST['forum_allowed_roles'] : array();
        update_post_meta($post_id, '_forum_allowed_roles', $allowed_roles);
    }
    
    /**
     * Save forum post meta data
     */
    public function save_post_meta($post_id) {
        if (!isset($_POST['forum_post_settings_nonce']) || !wp_verify_nonce($_POST['forum_post_settings_nonce'], 'forum_post_settings_nonce')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        if (isset($_POST['forum_id'])) {
            update_post_meta($post_id, '_forum_id', intval($_POST['forum_id']));
        }
        
        // Allow admins to control comment status
        if (current_user_can('administrator')) {
            $comment_status = isset($_POST['enable_comments']) && $_POST['enable_comments'] == '1' ? 'open' : 'closed';
            wp_update_post(array(
                'ID' => $post_id,
                'comment_status' => $comment_status
            ), true);
        }
    }
    
    /**
     * Admin: Toggle comments open/closed (AJAX)
     */
    public function admin_toggle_comments() {
        // Log the start of the request
        error_log('TBB Forums: admin_toggle_comments called');
        
        check_ajax_referer('tbb_forum_nonce', 'nonce');
        
        if (!current_user_can('administrator')) {
            error_log('TBB Forums: Permission denied');
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $post_id = intval($_POST['post_id']);
        $action = sanitize_text_field($_POST['comment_action']);
        
        error_log('TBB Forums: Post ID: ' . $post_id . ', Action: ' . $action);
        
        // Verify post exists and is a forum post
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'tbb_forum_post') {
            error_log('TBB Forums: Invalid post or post type');
            wp_send_json_error(array('message' => 'Invalid post'));
        }
        
        $new_status = ($action === 'close') ? 'closed' : 'open';
        error_log('TBB Forums: New status will be: ' . $new_status);
        
        // Get current status before update
        global $wpdb;
        $before_status = $wpdb->get_var($wpdb->prepare(
            "SELECT comment_status FROM {$wpdb->posts} WHERE ID = %d",
            $post_id
        ));
        error_log('TBB Forums: Status BEFORE update: ' . $before_status);
        
        // Remove filters that might interfere
        remove_all_filters('pre_post_update');
        remove_all_filters('wp_insert_post_data');
        
        // Temporarily disable Disable Comments plugin if active
        remove_filter('get_post_metadata', 'Disable_Comments::filter_comment_status', 10);
        
        // Update using direct database query for reliability
        $db_result = $wpdb->update(
            $wpdb->posts,
            array('comment_status' => $new_status),
            array('ID' => $post_id),
            array('%s'),
            array('%d')
        );
        
        error_log('TBB Forums: Database update result: ' . var_export($db_result, true));
        error_log('TBB Forums: wpdb->last_error: ' . $wpdb->last_error);
        
        // Clear post cache
        clean_post_cache($post_id);
        wp_cache_delete($post_id, 'posts');
        wp_cache_delete($post_id, 'post_meta');
        
        // Verify the update actually worked by getting fresh data from DB
        $actual_status = $wpdb->get_var($wpdb->prepare(
            "SELECT comment_status FROM {$wpdb->posts} WHERE ID = %d",
            $post_id
        ));
        
        error_log('TBB Forums: Status AFTER update: ' . $actual_status);
        error_log('TBB Forums: Expected: ' . $new_status . ', Actual: ' . $actual_status . ', Match: ' . ($actual_status === $new_status ? 'YES' : 'NO'));
        
        // Verify the database update worked
        if ($db_result === false) {
            error_log('TBB Forums: Database update returned FALSE');
            wp_send_json_error(array(
                'message' => 'Database update failed',
                'wpdb_error' => $wpdb->last_error,
                'before' => $before_status,
                'expected' => $new_status,
                'actual' => $actual_status
            ));
        }
        
        if ($actual_status === $new_status) {
            error_log('TBB Forums: SUCCESS - Status updated correctly');
            wp_send_json_success(array(
                'message' => $action === 'close' ? 'Replies closed successfully' : 'Replies opened successfully',
                'new_status' => $new_status,
                'verified' => true,
                'before' => $before_status,
                'after' => $actual_status
            ));
        } else {
            error_log('TBB Forums: FAILURE - Status did not update correctly');
            wp_send_json_error(array(
                'message' => 'Update verification failed',
                'expected' => $new_status,
                'actual' => $actual_status,
                'db_result' => $db_result,
                'before' => $before_status,
                'wpdb_error' => $wpdb->last_error
            ));
        }
    }
    
    /**
     * Admin: Delete post (AJAX)
     */
    public function admin_delete_post() {
        check_ajax_referer('tbb_forum_nonce', 'nonce');
        
        if (!current_user_can('administrator')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $post_id = intval($_POST['post_id']);
        $post = get_post($post_id);
        
        if (!$post || $post->post_type !== 'tbb_forum_post') {
            wp_send_json_error(array('message' => 'Invalid post'));
        }
        
        // Get forum ID for redirect
        $forum_id = get_post_meta($post_id, '_forum_id', true);
        
        // Delete the post and all its comments
        $result = wp_delete_post($post_id, true);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => 'Post deleted successfully',
                'redirect' => get_permalink($forum_id)
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to delete post'));
        }
    }
    
    /**
     * Admin: Delete comment (AJAX)
     */
    public function admin_delete_comment() {
        check_ajax_referer('tbb_forum_nonce', 'nonce');
        
        if (!current_user_can('administrator')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $comment_id = intval($_POST['comment_id']);
        $comment = get_comment($comment_id);
        
        if (!$comment) {
            wp_send_json_error(array('message' => 'Invalid comment'));
        }
        
        // Delete the comment (permanently)
        $result = wp_delete_comment($comment_id, true);
        
        if ($result) {
            wp_send_json_success(array(
                'message' => 'Comment deleted successfully'
            ));
        } else {
            wp_send_json_error(array('message' => 'Failed to delete comment'));
        }
    }
    
    /**
     * Get posts that can be merged with (AJAX)
     */
    public function get_mergeable_posts() {
        check_ajax_referer('tbb_forum_nonce', 'nonce');
        
        if (!current_user_can('administrator')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $current_post_id = intval($_POST['post_id']);
        $forum_id = intval($_POST['forum_id']);
        
        // Get other posts in the same forum
        $posts = get_posts(array(
            'post_type' => 'tbb_forum_post',
            'meta_query' => array(
                array(
                    'key' => '_forum_id',
                    'value' => $forum_id
                )
            ),
            'post__not_in' => array($current_post_id),
            'posts_per_page' => -1,
            'orderby' => 'date',
            'order' => 'DESC'
        ));
        
        if (empty($posts)) {
            wp_send_json_error(array('message' => 'No other discussions found in this forum'));
        }
        
        $post_list = array();
        foreach ($posts as $post) {
            $post_list[] = array(
                'id' => $post->ID,
                'title' => $post->post_title,
                'replies' => get_comments_number($post->ID)
            );
        }
        
        wp_send_json_success(array('posts' => $post_list));
    }
    
    /**
     * Admin: Merge posts (AJAX)
     */
    public function admin_merge_posts() {
        check_ajax_referer('tbb_forum_nonce', 'nonce');
        
        if (!current_user_can('administrator')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $source_post_id = intval($_POST['source_post_id']);
        $target_post_id = intval($_POST['target_post_id']);
        
        // Verify both posts exist and are forum posts
        $source = get_post($source_post_id);
        $target = get_post($target_post_id);
        
        if (!$source || !$target || $source->post_type !== 'tbb_forum_post' || $target->post_type !== 'tbb_forum_post') {
            wp_send_json_error(array('message' => 'Invalid posts'));
        }
        
        // Get all comments from source post
        $comments = get_comments(array(
            'post_id' => $source_post_id,
            'status' => 'approve'
        ));
        
        // Move each comment to target post
        foreach ($comments as $comment) {
            wp_update_comment(array(
                'comment_ID' => $comment->comment_ID,
                'comment_post_ID' => $target_post_id
            ));
        }
        
        // Add merge note to target post content
        $merge_note = "\n\n<p><em><strong>Merged Discussion:</strong> \"" . esc_html($source->post_title) . "\" was merged into this discussion on " . date('F j, Y \a\t g:i A') . "</em></p>";
        
        $updated_content = $target->post_content . $merge_note;
        
        wp_update_post(array(
            'ID' => $target_post_id,
            'post_content' => $updated_content
        ));
        
        // Delete the source post
        wp_delete_post($source_post_id, true);
        
        wp_send_json_success(array(
            'message' => 'Posts merged successfully',
            'redirect' => get_permalink($target_post_id)
        ));
    }
}

