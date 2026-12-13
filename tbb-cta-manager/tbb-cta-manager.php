<?php
/**
 * Plugin Name: TBB Call-to-Action Manager
 * Plugin URI: https://lehartpro.co.uk
 * Description: Manage Call-to-Action boxes with uniform styling, modal popups, and drag-and-drop ordering
 * Version: 1.0.0
 * Author: James Lehart | Lehart Productions Limited
 * Author URI: https://lehartpro.co.uk
 * Text Domain: tbb-cta-manager
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.8
 * Requires PHP: 7.4
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TBB_CTA_VERSION', '1.0.0');
define('TBB_CTA_PATH', plugin_dir_path(__FILE__));
define('TBB_CTA_URL', plugin_dir_url(__FILE__));

/**
 * Main Plugin Class
 */
class TBB_CTA_Manager {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
    }
    
    /**
     * Initialize plugin
     */
    private function init() {
        $this->load_dependencies();
        $this->init_modules();
        
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Activation/Deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Load dependencies
     */
    private function load_dependencies() {
        require_once TBB_CTA_PATH . 'includes/class-post-types.php';
        require_once TBB_CTA_PATH . 'includes/class-meta-boxes.php';
        require_once TBB_CTA_PATH . 'includes/class-shortcode.php';
        require_once TBB_CTA_PATH . 'includes/class-admin-order.php';
        require_once TBB_CTA_PATH . 'includes/class-styles.php';
    }
    
    /**
     * Initialize modules
     */
    private function init_modules() {
        new TBB_CTA_Post_Types();
        new TBB_CTA_Meta_Boxes();
        new TBB_CTA_Shortcode();
        new TBB_CTA_Admin_Order();
        new TBB_CTA_Styles();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain('tbb-cta-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Activation hook
     */
    public function activate() {
        // Register post type
        TBB_CTA_Post_Types::register_post_type();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Deactivation hook
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
}

// Initialize plugin
function tbb_cta_manager() {
    return TBB_CTA_Manager::get_instance();
}

// Start the plugin
tbb_cta_manager();

