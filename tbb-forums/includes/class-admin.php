<?php
/**
 * Admin Interface for TBB Forums
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Admin {
    
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'handle_create_forums'));
    }
    
    /**
     * Add admin menu page
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=tbb_forum',
            __('Forum Setup', 'tbb-forums'),
            __('Setup', 'tbb-forums'),
            'manage_options',
            'tbb-forums-setup',
            array($this, 'render_setup_page')
        );
    }
    
    /**
     * Handle forum creation
     */
    public function handle_create_forums() {
        if (!isset($_GET['tbb_create_forums']) || !current_user_can('manage_options')) {
            return;
        }
        
        check_admin_referer('tbb_create_forums');
        
        // Delete the transient so forums can be recreated
        delete_transient('tbb_forums_checked');
        
        // Get the main plugin instance and create forums
        $plugin = TBB_Forums::get_instance();
        $plugin->create_default_forums_public();
        
        // Redirect with success message
        wp_redirect(add_query_arg(array(
            'page' => 'tbb-forums-setup',
            'post_type' => 'tbb_forum',
            'forums_created' => '1'
        ), admin_url('edit.php')));
        exit;
    }
    
    /**
     * Render setup page
     */
    public function render_setup_page() {
        // Check for success message
        $forums_created = isset($_GET['forums_created']) && $_GET['forums_created'] == '1';
        
        ?>
        <div class="wrap">
            <h1><?php _e('TBB Forums Setup', 'tbb-forums'); ?></h1>
            
            <?php if ($forums_created) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><strong><?php _e('Success!', 'tbb-forums'); ?></strong> <?php _e('Forums have been created/updated.', 'tbb-forums'); ?></p>
                </div>
            <?php endif; ?>
            
            <div class="card" style="max-width: 800px;">
                <h2><?php _e('Forum Status', 'tbb-forums'); ?></h2>
                
                <?php
                // Check existing forums
                $forums = get_posts(array(
                    'post_type' => 'tbb_forum',
                    'posts_per_page' => -1,
                    'post_status' => 'any'
                ));
                
                if (!empty($forums)) {
                    echo '<p class="description" style="color:green;"><strong>✓ ' . count($forums) . ' forum(s) found</strong></p>';
                    echo '<table class="widefat" style="margin-top:20px;">';
                    echo '<thead><tr><th>Forum</th><th>Allowed Roles</th><th>Status</th><th>URL</th></tr></thead>';
                    echo '<tbody>';
                    
                    foreach ($forums as $forum) {
                        $roles = get_post_meta($forum->ID, '_forum_allowed_roles', true);
                        $roles_display = is_array($roles) ? implode(', ', $roles) : 'None set';
                        
                        echo '<tr>';
                        echo '<td><strong>' . esc_html($forum->post_title) . '</strong></td>';
                        echo '<td>' . esc_html($roles_display) . '</td>';
                        echo '<td>' . esc_html($forum->post_status) . '</td>';
                        echo '<td><a href="' . get_permalink($forum->ID) . '" target="_blank">View →</a></td>';
                        echo '</tr>';
                    }
                    
                    echo '</tbody></table>';
                } else {
                    echo '<p class="description" style="color:red;"><strong>⚠ No forums found!</strong></p>';
                    echo '<p>Click the button below to create the default forums.</p>';
                }
                ?>
                
                <hr>
                
                <h3><?php _e('Create/Reset Default Forums', 'tbb-forums'); ?></h3>
                <p class="description">
                    This will create three default forums: School, Parents, and Teacher.<br>
                    If forums already exist, it will update their permissions.
                </p>
                
                <a href="<?php echo wp_nonce_url(add_query_arg('tbb_create_forums', '1'), 'tbb_create_forums'); ?>" 
                   class="button button-primary button-large" 
                   style="margin-top:15px;">
                    <?php _e('Create/Update Forums Now', 'tbb-forums'); ?>
                </a>
            </div>
            
            <div class="card" style="max-width: 800px; margin-top: 20px;">
                <h2><?php _e('Quick Start', 'tbb-forums'); ?></h2>
                <ol>
                    <li>Create forums using the button above</li>
                    <li>Add <code>[tbb_forum_button]</code> to your welcome page</li>
                    <li>Test by logging in as different user roles</li>
                </ol>
                
                <h3><?php _e('Shortcodes', 'tbb-forums'); ?></h3>
                <ul>
                    <li><code>[tbb_forum_button]</code> - Shows forum buttons based on user role</li>
                    <li><code>[tbb_forums_list]</code> - Shows grid of accessible forums</li>
                </ul>
                
                <h3><?php _e('Need Help?', 'tbb-forums'); ?></h3>
                <p>Check the <code>README.md</code> and <code>INSTALLATION.md</code> files in the plugin folder for detailed documentation.</p>
            </div>
        </div>
        <?php
    }
}

