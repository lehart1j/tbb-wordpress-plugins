<?php
/**
 * Forum Display - Handles front-end rendering
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Display {
    
    public function __construct() {
        add_filter('the_content', array($this, 'display_forum_content'));
        add_filter('single_template', array($this, 'load_forum_template'));
    }
    
    /**
     * Load custom template for forums
     */
    public function load_forum_template($template) {
        if (is_singular('tbb_forum')) {
            $custom_template = TBB_FORUMS_PATH . 'templates/single-forum.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        
        if (is_singular('tbb_forum_post')) {
            $custom_template = TBB_FORUMS_PATH . 'templates/single-forum-post.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        
        return $template;
    }
    
    /**
     * Display forum content with posts
     * DISABLED - Using custom template instead (single-forum.php)
     */
    public function display_forum_content($content) {
        // Don't filter content on single forum pages - we use custom template
        return $content;
    }
    
    /**
     * Get forum posts for display
     */
    public static function get_forum_posts($forum_id) {
        $args = array(
            'post_type' => 'tbb_forum_post',
            'posts_per_page' => 20,
            'meta_query' => array(
                array(
                    'key' => '_forum_id',
                    'value' => $forum_id,
                    'compare' => '='
                )
            ),
            'orderby' => 'date',
            'order' => 'DESC'
        );
        
        return new WP_Query($args);
    }
    
    /**
     * Get forum statistics
     */
    public static function get_forum_stats($forum_id) {
        global $wpdb;
        
        $post_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_forum_id' 
            AND pm.meta_value = %d
            AND p.post_status = 'publish'
            AND p.post_type = 'tbb_forum_post'",
            $forum_id
        ));
        
        $comment_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->comments} c
            INNER JOIN {$wpdb->postmeta} pm ON c.comment_post_ID = pm.post_id
            WHERE pm.meta_key = '_forum_id'
            AND pm.meta_value = %d
            AND c.comment_approved = '1'",
            $forum_id
        ));
        
        return array(
            'posts' => (int) $post_count,
            'replies' => (int) $comment_count
        );
    }
}

