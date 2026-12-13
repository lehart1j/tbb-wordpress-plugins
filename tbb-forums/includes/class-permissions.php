<?php
/**
 * Forum Permissions and Access Control
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Permissions {
    
    public function __construct() {
        add_action('template_redirect', array($this, 'check_forum_access'));
        add_filter('pre_get_posts', array($this, 'filter_forum_posts_by_permission'));
    }
    
    /**
     * Check if user can access a specific forum
     */
    public static function can_access_forum($forum_id, $user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        // Not logged in = no access
        if (!$user_id) {
            return false;
        }
        
        $user = get_userdata($user_id);
        $user_roles = (array) $user->roles;
        
        // Admins can access all forums
        if (in_array('administrator', $user_roles)) {
            return true;
        }
        
        // Get allowed roles for this forum
        $allowed_roles = get_post_meta($forum_id, '_forum_allowed_roles', true);
        if (!is_array($allowed_roles)) {
            $allowed_roles = array();
        }
        
        // Check if user has any of the allowed roles
        return !empty(array_intersect($user_roles, $allowed_roles));
    }
    
    /**
     * Get all forums accessible to current user
     */
    public static function get_accessible_forums($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return array();
        }
        
        $user = get_userdata($user_id);
        $user_roles = (array) $user->roles;
        
        $args = array(
            'post_type' => 'tbb_forum',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'menu_order title',
            'order' => 'ASC'
        );
        
        $forums = get_posts($args);
        $accessible = array();
        
        foreach ($forums as $forum) {
            if (self::can_access_forum($forum->ID, $user_id)) {
                $accessible[] = $forum;
            }
        }
        
        return $accessible;
    }
    
    /**
     * Get forum type based on allowed roles
     */
    public static function get_forum_type($forum_id) {
        $allowed_roles = get_post_meta($forum_id, '_forum_allowed_roles', true);
        
        if (!is_array($allowed_roles)) {
            return 'general';
        }
        
        // Determine primary forum type
        if (in_array('school', $allowed_roles) && count($allowed_roles) <= 3) {
            return 'school';
        } elseif (in_array('parents', $allowed_roles) && count($allowed_roles) == 2) {
            return 'parents';
        } elseif (in_array('teacher', $allowed_roles)) {
            return 'teacher';
        }
        
        return 'general';
    }
    
    /**
     * Redirect unauthorized users from forums
     */
    public function check_forum_access() {
        if (!is_singular('tbb_forum')) {
            return;
        }
        
        $forum_id = get_the_ID();
        
        if (!self::can_access_forum($forum_id)) {
            if (!is_user_logged_in()) {
                wp_redirect(home_url('/login/'));
                exit;
            } else {
                wp_redirect(home_url('/welcome/'));
                exit;
            }
        }
    }
    
    /**
     * Filter forum posts query based on user permissions
     */
    public function filter_forum_posts_by_permission($query) {
        if (is_admin() || !$query->is_main_query()) {
            return;
        }
        
        if ($query->get('post_type') === 'tbb_forum_post') {
            $user_id = get_current_user_id();
            
            if (!$user_id) {
                $query->set('post__in', array(0)); // Return no posts
                return;
            }
            
            // Get accessible forums
            $accessible_forums = self::get_accessible_forums($user_id);
            $forum_ids = wp_list_pluck($accessible_forums, 'ID');
            
            if (empty($forum_ids)) {
                $query->set('post__in', array(0));
                return;
            }
            
            // Filter posts by accessible forums
            $meta_query = array(
                array(
                    'key' => '_forum_id',
                    'value' => $forum_ids,
                    'compare' => 'IN'
                )
            );
            
            $query->set('meta_query', $meta_query);
        }
    }
}

