<?php
/**
 * Plugin Name: TBB Forums
 * Plugin URI: https://lehartpro.co.uk
 * Description: Role based forum
 * Version: 1.1.0
 * Author: James Lehart | Lehart Productions Limited
 * Author URI: https://lehartpro.co.uk
 * Text Domain: tbb-forums
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TBB_FORUMS_VERSION', '1.1.0');
define('TBB_FORUMS_PATH', plugin_dir_path(__FILE__));
define('TBB_FORUMS_URL', plugin_dir_url(__FILE__));

/**
 * Main plugin class
 */
class TBB_Forums {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init();
    }
    
    private function init() {
        $this->load_dependencies();
        $this->init_modules();
        
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('admin_init', array($this, 'maybe_create_forums'));
        
        // Override Disable Comments plugin for forum templates
        add_action('template_redirect', array($this, 'override_disable_comments'), 1);
        
        // Activation/Deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Override Disable Comments plugin for forum post types
     * This ensures replies work even if Disable Comments is active
     */
    public function override_disable_comments() {
        global $post;
        if (is_singular('tbb_forum_post') && isset($post)) {
            // Remove Disable Comments filters for this specific post type
            remove_filter('comments_template', 'Disable_Comments::dummy_comments_template', 20);
            remove_filter('comments_array', 'Disable_Comments::filter_existing_comments', 20);
        }
    }
    
    /**
     * Check if forums exist, create them if not
     */
    public function maybe_create_forums() {
        // Only check once per session
        if (get_transient('tbb_forums_checked')) {
            return;
        }
        
        // Check if any forums exist
        $existing_forums = get_posts(array(
            'post_type' => 'tbb_forum',
            'posts_per_page' => 1,
            'post_status' => 'any'
        ));
        
        // If no forums exist, create them
        if (empty($existing_forums)) {
            $this->create_default_forums();
        }
        
        // Set transient so we don't check on every page load (check daily)
        set_transient('tbb_forums_checked', true, DAY_IN_SECONDS);
    }
    
    private function load_dependencies() {
        require_once TBB_FORUMS_PATH . 'includes/class-post-types.php';
        require_once TBB_FORUMS_PATH . 'includes/class-permissions.php';
        require_once TBB_FORUMS_PATH . 'includes/class-forum-display.php';
        require_once TBB_FORUMS_PATH . 'includes/class-forum-actions.php';
        require_once TBB_FORUMS_PATH . 'includes/class-shortcodes.php';
        require_once TBB_FORUMS_PATH . 'includes/class-styles.php';
        require_once TBB_FORUMS_PATH . 'includes/class-functions.php';
        require_once TBB_FORUMS_PATH . 'includes/class-admin.php';
    }
    
    private function init_modules() {
        new TBB_Forum_Post_Types();
        new TBB_Forum_Permissions();
        new TBB_Forum_Display();
        new TBB_Forum_Actions();
        new TBB_Forum_Shortcodes();
        new TBB_Forum_Styles();
        new TBB_Forum_Admin();
    }
    
    public function load_textdomain() {
        load_plugin_textdomain('tbb-forums', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    public function activate() {
        // Create custom post types
        TBB_Forum_Post_Types::register_post_types();
        TBB_Forum_Post_Types::register_taxonomies();
        
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Create default forums
        $this->create_default_forums();
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Public method to create forums (can be called from admin)
     */
    public function create_default_forums_public() {
        return $this->create_default_forums();
    }
    
    private function create_default_forums() {
        $forums = array(
            array(
                'title' => 'School Forum',
                'slug' => 'school-forum',
                'description' => 'Discussion forum for school administrators and teachers',
                'roles' => array('school', 'administrator')
            ),
            array(
                'title' => 'Parents Forum',
                'slug' => 'parents-forum',
                'description' => 'Discussion forum for parents',
                'roles' => array('parents', 'administrator')
            ),
            array(
                'title' => 'Teacher Forum',
                'slug' => 'teacher-forum',
                'description' => 'Discussion forum for teachers',
                'roles' => array('teacher', 'school', 'administrator')
            )
        );
        
        foreach ($forums as $forum) {
            // Check if forum already exists
            $exists = get_page_by_path($forum['slug'], OBJECT, 'tbb_forum');
            
            if (!$exists) {
                $forum_id = wp_insert_post(array(
                    'post_title' => $forum['title'],
                    'post_name' => $forum['slug'],
                    'post_content' => $forum['description'],
                    'post_status' => 'publish',
                    'post_type' => 'tbb_forum',
                    'post_author' => 1
                ));
                
                if ($forum_id) {
                    update_post_meta($forum_id, '_forum_allowed_roles', $forum['roles']);
                }
            }
        }
    }
}

/**
 * Initialize plugin
 */
function tbb_forums_init() {
    return TBB_Forums::get_instance();
}

add_action('plugins_loaded', 'tbb_forums_init', 20);

