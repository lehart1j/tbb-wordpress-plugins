<?php
/**
 * Plugin Name: TBB Page Popups
 * Plugin URI: https://lehartpro.co.uk
 * Description: Custom pop-up system for specific pages with video tracking and user preferences
 * Version: 1.0.0
 * Author: James Lehart | Lehart Productions Limited
 * Text Domain: tbb-page-popups
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TBB_POPUPS_VERSION', '1.0.0');
define('TBB_POPUPS_PATH', plugin_dir_path(__FILE__));
define('TBB_POPUPS_URL', plugin_dir_url(__FILE__));

class TBB_Page_Popups {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        // Activation/Deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Include required files
        $this->includes();
        
        // Init hooks
        add_action('init', array($this, 'init'), 5); // Earlier priority
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('wp_enqueue_scripts', array($this, 'frontend_enqueue_scripts'));
        add_action('wp_footer', array($this, 'display_popup'));
        
        // Register shortcode early
        add_action('init', array($this, 'register_shortcodes'), 1);
        
        // AJAX handlers
        add_action('wp_ajax_tbb_save_popup_preference', array($this, 'save_popup_preference'));
        add_action('wp_ajax_tbb_video_watched', array($this, 'video_watched'));
    }
    
    /**
     * Register shortcodes
     */
    public function register_shortcodes() {
        add_shortcode('tbb_popup', array($this, 'popup_shortcode'));
    }
    
    /**
     * Include required files
     */
    private function includes() {
        require_once TBB_POPUPS_PATH . 'includes/metaboxes.php';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_popup_preferences';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            popup_id bigint(20) NOT NULL,
            dont_show_again tinyint(1) DEFAULT 0,
            video_watched tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_popup (user_id, popup_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Nothing to do on deactivation for now
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Register custom post type for popups
        $this->register_popup_post_type();
    }
    
    /**
     * Register popup custom post type
     */
    private function register_popup_post_type() {
        $labels = array(
            'name'               => 'Page Popups',
            'singular_name'      => 'Popup',
            'menu_name'          => 'Page Popups',
            'add_new'            => 'Add New',
            'add_new_item'       => 'Add New Popup',
            'edit_item'          => 'Edit Popup',
            'new_item'           => 'New Popup',
            'view_item'          => 'View Popup',
            'search_items'       => 'Search Popups',
            'not_found'          => 'No popups found',
            'not_found_in_trash' => 'No popups found in trash'
        );
        
        $args = array(
            'labels'              => $labels,
            'public'              => false,
            'show_ui'             => true,
            'show_in_menu'        => true,
            'menu_icon'           => 'dashicons-format-chat',
            'capability_type'     => 'post',
            'hierarchical'        => false,
            'supports'            => array('title', 'editor'),
            'has_archive'         => false,
            'rewrite'             => false,
            'query_var'           => false
        );
        
        register_post_type('tbb_popup', $args);
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=tbb_popup',
            'Popup Settings',
            'Settings',
            'manage_options',
            'tbb-popup-settings',
            array($this, 'settings_page')
        );
    }
    
    /**
     * Settings page callback
     */
    public function settings_page() {
        include TBB_POPUPS_PATH . 'includes/admin-settings.php';
    }
    
    /**
     * Enqueue admin scripts
     */
    public function admin_enqueue_scripts($hook) {
        global $post_type;
        
        if ('tbb_popup' === $post_type || strpos($hook, 'tbb-popup-settings') !== false) {
            wp_enqueue_style('tbb-popups-admin', TBB_POPUPS_URL . 'assets/css/admin.css', array(), TBB_POPUPS_VERSION);
            wp_enqueue_script('tbb-popups-admin', TBB_POPUPS_URL . 'assets/js/admin.js', array('jquery'), TBB_POPUPS_VERSION, true);
        }
    }
    
    /**
     * Enqueue frontend scripts
     */
    public function frontend_enqueue_scripts() {
        if (!is_user_logged_in()) {
            return;
        }
        
        wp_enqueue_style('tbb-popups-frontend', TBB_POPUPS_URL . 'assets/css/popup.css', array(), TBB_POPUPS_VERSION);
        wp_enqueue_script('tbb-popups-frontend', TBB_POPUPS_URL . 'assets/js/popup.js', array('jquery'), TBB_POPUPS_VERSION, true);
        
        wp_localize_script('tbb-popups-frontend', 'tbbPopups', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tbb_popups_nonce')
        ));
    }
    
    /**
     * Display popup in footer
     */
    public function display_popup() {
        if (!is_user_logged_in()) {
            return;
        }
        
        // Check if popups are globally enabled
        if (!get_option('tbb_popup_global_enabled', 1)) {
            return;
        }
        
        $user_id = get_current_user_id();
        $current_page_id = get_queried_object_id();
        
        // Query for popups assigned to current page
        $args = array(
            'post_type' => 'tbb_popup',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'meta_query' => array(
                'relation' => 'OR',
                array(
                    'key' => 'popup_pages',
                    'value' => serialize(strval($current_page_id)),
                    'compare' => 'LIKE'
                ),
                array(
                    'key' => 'popup_show_all_pages',
                    'value' => '1',
                    'compare' => '='
                )
            )
        );
        
        $popup_query = new WP_Query($args);
        
        if ($popup_query->have_posts()) {
            while ($popup_query->have_posts()) {
                $popup_query->the_post();
                $popup_id = get_the_ID();
                
                // Check if user has preferences set
                if ($this->should_show_popup($user_id, $popup_id)) {
                    $this->render_popup($popup_id);
                }
            }
            wp_reset_postdata();
        }
    }
    
    /**
     * Check if popup should be shown to user
     */
    private function should_show_popup($user_id, $popup_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_popup_preferences';
        
        $preference = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE user_id = %d AND popup_id = %d",
            $user_id,
            $popup_id
        ));
        
        if ($preference) {
            // Don't show if user clicked "don't show again"
            if ($preference->dont_show_again) {
                return false;
            }
            
            // Don't show if user watched video completely
            if ($preference->video_watched) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Render popup HTML
     */
    private function render_popup($popup_id, $auto_show = true) {
        $content = get_post_field('post_content', $popup_id);
        $video_url = get_post_meta($popup_id, 'popup_video_url', true);
        $has_video = !empty($video_url);
        ?>
        <div id="tbb-popup-<?php echo $popup_id; ?>" class="tbb-popup-overlay" data-popup-id="<?php echo $popup_id; ?>" data-has-video="<?php echo $has_video ? '1' : '0'; ?>" data-auto-show="<?php echo $auto_show ? '1' : '0'; ?>">
            <div class="tbb-popup-container">
                <button class="tbb-popup-close" aria-label="Close popup">&times;</button>
                <div class="tbb-popup-content">
                    <h2><?php echo get_the_title($popup_id); ?></h2>
                    
                    <?php if ($has_video) : ?>
                        <div class="tbb-popup-video">
                            <?php echo do_shortcode($video_url); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="tbb-popup-text">
                        <?php echo wpautop($content); ?>
                    </div>
                    
                    <div class="tbb-popup-footer">
                        <label class="tbb-popup-checkbox">
                            <input type="checkbox" id="tbb-dont-show-<?php echo $popup_id; ?>" class="tbb-dont-show-checkbox">
                            <span>Don't show this again</span>
                        </label>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Shortcode: [tbb_popup id="123"]
     * Also supports: [tbb_popup id="123" trigger="button" button_text="Open Popup"]
     */
    public function popup_shortcode($atts) {
        // Clean and validate attributes
        $atts = shortcode_atts(array(
            'id' => 0,
            'trigger' => 'auto', // auto, button, link
            'button_text' => 'View More',
            'button_class' => 'tbb-popup-trigger-btn',
            'link_text' => 'Click here',
            'skip_checks' => 'no' // Allow bypassing checks for testing
        ), $atts, 'tbb_popup');
        
        $popup_id = intval($atts['id']);
        
        // Basic validation only
        if (!$popup_id) {
            return '';
        }
        
        $popup_post = get_post($popup_id);
        if (!$popup_post || get_post_type($popup_id) !== 'tbb_popup') {
            return '';
        }
        
        if (get_post_status($popup_id) !== 'publish') {
            return '';
        }
        
        // Skip permission checks if requested OR if not logged in (to allow testing)
        if ($atts['skip_checks'] !== 'yes') {
            if (!is_user_logged_in()) {
                return '';
            }
            
            $user_id = get_current_user_id();
            
            // Check if popup should be shown based on user preferences
            if (!$this->should_show_popup($user_id, $popup_id)) {
                return '';
            }
        }
        
        // Enqueue scripts if not already enqueued
        $this->frontend_enqueue_scripts();
        
        // Buffer output
        ob_start();
        
        // Render the popup (auto-show based on trigger type)
        $auto_show = ($atts['trigger'] === 'auto');
        $this->render_popup($popup_id, $auto_show);
        
        // Render trigger based on type
        if ($atts['trigger'] === 'button') {
            echo '<button class="' . esc_attr($atts['button_class']) . '" data-tbb-popup-trigger="' . esc_attr($popup_id) . '">' . esc_html($atts['button_text']) . '</button>';
        } elseif ($atts['trigger'] === 'link') {
            echo '<a href="#" class="tbb-popup-trigger-link" data-tbb-popup-trigger="' . esc_attr($popup_id) . '">' . esc_html($atts['link_text']) . '</a>';
        }
        
        return ob_get_clean();
    }
    
    /**
     * AJAX: Save popup preference
     */
    public function save_popup_preference() {
        check_ajax_referer('tbb_popups_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $user_id = get_current_user_id();
        $popup_id = intval($_POST['popup_id']);
        $dont_show = isset($_POST['dont_show']) ? 1 : 0;
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_popup_preferences';
        
        $wpdb->replace(
            $table_name,
            array(
                'user_id' => $user_id,
                'popup_id' => $popup_id,
                'dont_show_again' => $dont_show
            ),
            array('%d', '%d', '%d')
        );
        
        wp_send_json_success();
    }
    
    /**
     * AJAX: Mark video as watched
     */
    public function video_watched() {
        check_ajax_referer('tbb_popups_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('User not logged in');
        }
        
        $user_id = get_current_user_id();
        $popup_id = intval($_POST['popup_id']);
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_popup_preferences';
        
        $wpdb->replace(
            $table_name,
            array(
                'user_id' => $user_id,
                'popup_id' => $popup_id,
                'video_watched' => 1
            ),
            array('%d', '%d', '%d')
        );
        
        wp_send_json_success();
    }
}

// Initialize the plugin
TBB_Page_Popups::get_instance();

