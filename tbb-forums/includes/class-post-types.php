<?php
/**
 * Register Custom Post Types for Forums
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Post_Types {
    
    public function __construct() {
        add_action('init', array($this, 'register_post_types'));
        add_action('init', array($this, 'register_taxonomies'));
        
        // Use priority 999 to override Disable Comments plugin (priority 20)
        add_filter('comments_open', array($this, 'enable_comments_on_forum_posts'), 999, 2);
        add_filter('pings_open', array($this, 'enable_comments_on_forum_posts'), 999, 2);
        add_filter('comments_array', array($this, 'show_forum_post_comments'), 999, 2);
        add_filter('get_comments_number', array($this, 'get_forum_comments_number'), 999, 2);
        
        add_action('wp_insert_post', array($this, 'set_default_comment_status'), 10, 2);
    }
    
    public static function register_post_types() {
        // Register Forum Post Type
        register_post_type('tbb_forum', array(
            'labels' => array(
                'name' => __('Forums', 'tbb-forums'),
                'singular_name' => __('Forum', 'tbb-forums'),
                'add_new' => __('Add New Forum', 'tbb-forums'),
                'add_new_item' => __('Add New Forum', 'tbb-forums'),
                'edit_item' => __('Edit Forum', 'tbb-forums'),
                'view_item' => __('View Forum', 'tbb-forums'),
                'all_items' => __('All Forums', 'tbb-forums'),
            ),
            'public' => true,
            'has_archive' => true,
            'show_in_menu' => true,
            'menu_icon' => 'dashicons-groups',
            'supports' => array('title', 'editor', 'thumbnail'),
            'rewrite' => array('slug' => 'forums'),
            'capability_type' => 'post',
            'show_in_rest' => true,
        ));
        
        // Register Forum Post (Thread) Post Type
        register_post_type('tbb_forum_post', array(
            'labels' => array(
                'name' => __('Forum Posts', 'tbb-forums'),
                'singular_name' => __('Forum Post', 'tbb-forums'),
                'add_new' => __('Add New Post', 'tbb-forums'),
                'add_new_item' => __('Add New Forum Post', 'tbb-forums'),
                'edit_item' => __('Edit Forum Post', 'tbb-forums'),
                'view_item' => __('View Forum Post', 'tbb-forums'),
                'all_items' => __('All Forum Posts', 'tbb-forums'),
            ),
            'public' => true,
            'has_archive' => false,
            'show_in_menu' => 'edit.php?post_type=tbb_forum',
            'supports' => array('title', 'editor', 'author', 'comments'),
            'rewrite' => array('slug' => 'forum-post'),
            'capability_type' => 'post',
            'show_in_rest' => true,
        ));
    }
    
    public static function register_taxonomies() {
        // Register Forum Category taxonomy to link posts to forums
        register_taxonomy('tbb_forum_category', 'tbb_forum_post', array(
            'labels' => array(
                'name' => __('Forum Categories', 'tbb-forums'),
                'singular_name' => __('Forum Category', 'tbb-forums'),
            ),
            'hierarchical' => true,
            'public' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'show_in_rest' => true,
            'rewrite' => array('slug' => 'forum-category'),
        ));
    }
    
    /**
     * Force comments to be open on forum posts UNLESS admin has closed them
     * Override Disable Comments plugin but respect admin-set closed status
     * Priority 999 to run after Disable Comments plugin (priority 20)
     */
    public function enable_comments_on_forum_posts($open, $post_id) {
        $post = get_post($post_id);
        if ($post && $post->post_type === 'tbb_forum_post') {
            // Get the actual comment_status from database
            global $wpdb;
            $status = $wpdb->get_var($wpdb->prepare(
                "SELECT comment_status FROM {$wpdb->posts} WHERE ID = %d",
                $post_id
            ));
            
            // Respect admin-closed discussions, but override Disable Comments for open ones
            return ($status === 'open');
        }
        return $open;
    }
    
    /**
     * Show existing comments on forum posts (override Disable Comments filter)
     * The Disable Comments plugin returns empty array - we need actual comments
     */
    public function show_forum_post_comments($comments, $post_id) {
        $post = get_post($post_id);
        if ($post && $post->post_type === 'tbb_forum_post') {
            // Return the actual comments, not filtered/empty array
            return get_comments(array(
                'post_id' => $post_id,
                'status' => 'approve',
                'order' => 'ASC'
            ));
        }
        return $comments;
    }
    
    /**
     * Get correct comment count for forum posts
     * Disable Comments plugin returns 0 - we need real count
     */
    public function get_forum_comments_number($count, $post_id) {
        $post = get_post($post_id);
        if ($post && $post->post_type === 'tbb_forum_post') {
            $actual_count = wp_count_comments($post_id);
            return $actual_count->approved;
        }
        return $count;
    }
    
    /**
     * Set default comment status to open when creating forum posts
     */
    public function set_default_comment_status($post_id, $post) {
        if ($post->post_type === 'tbb_forum_post' && $post->post_status !== 'auto-draft') {
            // Only update if not already set
            if (empty($post->comment_status) || $post->comment_status === 'closed') {
                wp_update_post(array(
                    'ID' => $post_id,
                    'comment_status' => 'open',
                    'ping_status' => 'closed'
                ), true);
            }
        }
    }
}

