<?php
/**
 * Forum Shortcodes
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Shortcodes {
    
    public function __construct() {
        add_shortcode('tbb_forum_button', array($this, 'forum_button_shortcode'));
        add_shortcode('tbb_forums_list', array($this, 'forums_list_shortcode'));
        add_action('admin_notices', array($this, 'check_forums_created'));
    }
    
    /**
     * Check if forums exist and show admin notice if not
     */
    public function check_forums_created() {
        $screen = get_current_screen();
        if (!$screen || $screen->id !== 'plugins') {
            return;
        }
        
        $forums = get_posts(array('post_type' => 'tbb_forum', 'posts_per_page' => 1));
        
        if (empty($forums)) {
            ?>
            <div class="notice notice-warning is-dismissible">
                <p><strong>TBB Forums:</strong> No forums found! 
                <a href="<?php echo plugin_dir_url(dirname(__FILE__)) . 'create-forums.php'; ?>" target="_blank">Click here to create them manually</a>
                or deactivate and reactivate the plugin.</p>
            </div>
            <?php
        }
    }
    
    /**
     * Display forum button based on user role
     * Usage: [tbb_forum_button]
     */
    public function forum_button_shortcode($atts) {
        // Debug mode - remove this after testing
        $debug = isset($_GET['forum_debug']) || current_user_can('administrator');
        
        if (!is_user_logged_in()) {
            if ($debug) {
                return '<div class="forum-debug" style="padding:20px;background:#fff3cd;border:1px solid #ffc107;border-radius:5px;">
                    <strong>Forum Debug:</strong> User not logged in. Please log in to see forums.
                </div>';
            }
            return '';
        }
        
        $user = wp_get_current_user();
        $user_roles = (array) $user->roles;
        
        // Get accessible forums
        $forums = TBB_Forum_Permissions::get_accessible_forums();
        
        if (empty($forums)) {
            if ($debug) {
                return '<div class="forum-debug" style="padding:20px;background:#fff3cd;border:1px solid #ffc107;border-radius:5px;">
                    <strong>Forum Debug:</strong> No accessible forums found.<br>
                    User roles: ' . implode(', ', $user_roles) . '<br>
                    Try activating the TBB Forums plugin or check forum permissions.
                </div>';
            }
            return '';
        }
        
        ob_start();
        ?>
        <div class="tbb-forum-buttons">
            <?php foreach ($forums as $forum) : 
                $forum_type = TBB_Forum_Permissions::get_forum_type($forum->ID);
                $icon = $this->get_forum_icon($forum_type);
                $stats = TBB_Forum_Display::get_forum_stats($forum->ID);
                ?>
                <a href="<?php echo get_permalink($forum->ID); ?>" class="forum-button forum-button-<?php echo esc_attr($forum_type); ?>">
                    <span class="forum-icon"><?php echo $icon; ?></span>
                    <span class="forum-info">
                        <strong><?php echo esc_html($forum->post_title); ?></strong>
                        <small><?php echo $stats['posts']; ?> discussions</small>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Display forums list with statistics
     * Usage: [tbb_forums_list]
     */
    public function forums_list_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<div class="forum-login-required"><p>' . __('Please log in to access the forums.', 'tbb-forums') . '</p></div>';
        }
        
        $forums = TBB_Forum_Permissions::get_accessible_forums();
        
        if (empty($forums)) {
            return '<div class="forum-no-access"><p>' . __('You do not have access to any forums.', 'tbb-forums') . '</p></div>';
        }
        
        ob_start();
        ?>
        <div class="forums-list-container">
            <div class="team_members category_box forums-grid">
                <ul class="members_list category_list">
                    <?php foreach ($forums as $forum) : 
                        $stats = TBB_Forum_Display::get_forum_stats($forum->ID);
                        $forum_type = TBB_Forum_Permissions::get_forum_type($forum->ID);
                        $icon = $this->get_forum_icon($forum_type);
                        ?>
                        <li>
                            <div class="members categories forum-card">
                                <div class="forum-card-icon"><?php echo $icon; ?></div>
                                <h3><a href="<?php echo get_permalink($forum->ID); ?>"><?php echo esc_html($forum->post_title); ?></a></h3>
                                <div class="forum-card-stats">
                                    <span><?php echo $stats['posts']; ?> discussions</span>
                                    <span><?php echo $stats['replies']; ?> replies</span>
                                </div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
    
    /**
     * Get icon for forum type
     */
    private function get_forum_icon($forum_type) {
        $icons = array(
            'school' => '🏫',
            'parents' => '👨‍👩‍👧‍👦',
            'teacher' => '👨‍🏫',
            'general' => '💬'
        );
        
        return isset($icons[$forum_type]) ? $icons[$forum_type] : $icons['general'];
    }
}

