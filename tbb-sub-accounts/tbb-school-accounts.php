<?php
/**
 * Plugin Name: TBB School Sub-Accounts
 * Plugin URI: https//thebehaviourbank.com
 * Description: Allows schools to create sub-accounts for teachers & parents via unique registration urls
 * Version: 1.0.3.9
 * Author: James Lehart | Lehart Productions Limited
 * Author URI: https://lehartpro.co.uk
 * Text Domain: tbb-school-accounts
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('TBB_SCHOOL_ACCOUNTS_VERSION', '1.0.3.9');
define('TBB_SCHOOL_ACCOUNTS_PATH', plugin_dir_path(__FILE__));
define('TBB_SCHOOL_ACCOUNTS_URL', plugin_dir_url(__FILE__));

class TBB_School_Accounts {
    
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
        
        // Init hooks
        add_action('init', array($this, 'init'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('template_redirect', array($this, 'handle_registration_page'));
        add_action('wp_login', array($this, 'handle_login_with_token'), 10, 2);
        add_action('login_init', array($this, 'store_token_in_session'));
        // Use very high priority to override other login redirect plugins
        // Note: WordPress filters run in order - same priority = order of registration
        // peters-login-redirect uses 999999999, so we use PHP_INT_MAX to ensure we run last
        add_filter('login_redirect', array($this, 'redirect_after_login_with_token'), PHP_INT_MAX, 3);
        // Also hook into MemberPress specific filter (runs after standard login_redirect)
        add_filter('mepr_process_login_redirect_url', array($this, 'redirect_after_login_with_token_mepr'), PHP_INT_MAX, 2);
        // Use template_redirect as a fallback to catch redirects that bypass filters
        add_action('template_redirect', array($this, 'check_and_redirect_after_login'), 1);
        
        // Shortcodes for school dashboard
        add_shortcode('tbb_school_registration_urls', array($this, 'school_dashboard_shortcode'));
        add_shortcode('tbb_school_subusers_list', array($this, 'school_subusers_list_shortcode'));
        
        // MemberPress integration - show URLs on sub-accounts page
        // Use priority 20 to ensure it fires after MemberPress Corporate's template renders
        add_action('mepr_account_nav_content', array($this, 'display_on_memberpress_subaccounts'), 20, 1);
        
        // AJAX handlers
        add_action('wp_ajax_tbb_generate_school_token', array($this, 'generate_school_token'));
        add_action('wp_ajax_tbb_delete_subuser', array($this, 'delete_subuser'));
        add_action('wp_ajax_tbb_toggle_confirmation_emails', array($this, 'toggle_confirmation_emails'));
        add_action('wp_ajax_tbb_check_email_exists', array($this, 'check_email_exists'));
        add_action('wp_ajax_nopriv_tbb_check_email_exists', array($this, 'check_email_exists'));
        add_action('wp_ajax_tbb_complete_signup', array($this, 'complete_signup_for_logged_in_user'));
        
        // MemberPress hooks for role cleanup
        add_action('mpca_remove_sub_account', array($this, 'cleanup_subuser_roles'), 10, 2);
        add_action('mepr_transaction_expired', array($this, 'handle_transaction_expired'), 10, 2);
        add_action('mepr_txn_expired', array($this, 'handle_transaction_expired'), 10, 2);
        add_action('mepr_subscription_transition_status', array($this, 'handle_subscription_status_change'), 10, 3);
        // Use before_delete_post instead of delete_post to catch before deletion, and only for actual deletions
        add_action('before_delete_post', array($this, 'handle_transaction_deleted'), 10, 1);
        
        // Assets
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        
        // Table for school tokens
        $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
        $sql_tokens = "CREATE TABLE IF NOT EXISTS $table_tokens (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            school_user_id bigint(20) NOT NULL,
            token varchar(64) NOT NULL,
            user_type varchar(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            expires_at datetime NULL,
            is_active tinyint(1) DEFAULT 1,
            PRIMARY KEY (id),
            UNIQUE KEY token (token),
            KEY school_user_id (school_user_id)
        ) $charset_collate;";
        
        // Table for school-user relationships
        $table_relationships = $wpdb->prefix . 'tbb_school_relationships';
        $sql_relationships = "CREATE TABLE IF NOT EXISTS $table_relationships (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            school_user_id bigint(20) NOT NULL,
            subuser_id bigint(20) NOT NULL,
            relationship_type varchar(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY school_subuser (school_user_id, subuser_id),
            KEY school_user_id (school_user_id),
            KEY subuser_id (subuser_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_tokens);
        dbDelta($sql_relationships);
        
        // Create registration page if it doesn't exist
        $this->create_registration_page();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Create registration page
     */
    private function create_registration_page() {
        $page_slug = 'school-registration';
        $page = get_page_by_path($page_slug);
        
        if (!$page) {
            wp_insert_post(array(
                'post_title'    => 'School Registration',
                'post_name'     => $page_slug,
                'post_content'  => '[tbb_school_registration_form]',
                'post_status'   => 'publish',
                'post_type'     => 'page',
                'post_author'   => 1
            ));
        }
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Register shortcode for registration form
        add_shortcode('tbb_school_registration_form', array($this, 'registration_form_shortcode'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_menu_page(
            'School Accounts',
            'School Accounts',
            'manage_options',
            'tbb-school-accounts',
            array($this, 'admin_page'),
            'dashicons-groups',
            30
        );
        
        add_submenu_page(
            'tbb-school-accounts',
            'All Schools',
            'All Schools',
            'manage_options',
            'tbb-school-accounts',
            array($this, 'admin_page')
        );
        
        add_submenu_page(
            'tbb-school-accounts',
            'Registration Tokens',
            'Registration Tokens',
            'manage_options',
            'tbb-school-tokens',
            array($this, 'tokens_page')
        );

        add_submenu_page(
            'tbb-school-accounts',
            'Debug Info',
            'Debug Info',
            'manage_options',
            'tbb-school-debug',
            array($this, 'debug_page')
        );
    }
    
    /**
     * Admin page callback
     */
    public function admin_page() {
        include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/admin-schools.php';
    }
    
    /**
     * Tokens page callback
     */
    public function tokens_page() {
        include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/admin-tokens.php';
    }

    /**
     * Debug page callback
     */
    public function debug_page() {
        global $wpdb;
        ?>
        <div class="wrap">
            <h1>
                <?php _e('Debug Information', 'tbb-school-accounts'); ?>
                <a href="<?php echo admin_url('admin.php?page=tbb-school-accounts'); ?>" class="page-title-action">
                    Back to Schools
                </a>
            </h1>
            
            <h2>System Status</h2>
            <table class="widefat" style="max-width: 800px;">
                <tr>
                    <th style="width: 300px;">Check</th>
                    <th>Status</th>
                </tr>
                <tr>
                    <td>MemberPress Plugin</td>
                    <td>
                        <?php echo class_exists('MeprUser') ? '<span style="color:green; font-weight: 600;">✓ Active</span>' : '<span style="color:red; font-weight: 600;">✗ Not Active</span>'; ?>
                    </td>
                </tr>
                <tr>
                    <td>MemberPress Corporate Plugin</td>
                    <td>
                        <?php echo class_exists('MPCA_Corporate_Account') ? '<span style="color:green; font-weight: 600;">✓ Active</span>' : '<span style="color:red; font-weight: 600;">✗ Not Active</span>'; ?>
                    </td>
                </tr>
                <tr>
                    <td>TBB Plugin Version</td>
                    <td><?php echo TBB_SCHOOL_ACCOUNTS_VERSION; ?></td>
                </tr>
                <tr>
                    <td>Database Tables</td>
                    <td>
                        <?php
                        $tokens_table = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}tbb_school_tokens'");
                        $rels_table = $wpdb->get_var("SHOW TABLES LIKE '{$wpdb->prefix}tbb_school_relationships'");
                        
                        echo $tokens_table ? '✓ Tokens table exists<br>' : '✗ Tokens table missing<br>';
                        echo $rels_table ? '✓ Relationships table exists' : '✗ Relationships table missing';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Total Corporate Accounts</td>
                    <td>
                        <?php 
                        $ca_count = 0;
                        if (class_exists('MPCA_Corporate_Account')) {
                            $all_ca = MPCA_Corporate_Account::get_all();
                            $ca_count = count($all_ca);
                        }
                        echo '<strong>' . $ca_count . '</strong>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Total Registered Sub-Users</td>
                    <td>
                        <?php
                        $total_subs = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tbb_school_relationships");
                        echo '<strong>' . intval($total_subs) . '</strong>';
                        ?>
                    </td>
                </tr>
                <tr>
                    <td>Active Registration Tokens</td>
                    <td>
                        <?php
                        $active_tokens = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}tbb_school_tokens WHERE is_active = 1");
                        echo '<strong>' . intval($active_tokens) . '</strong>';
                        ?>
                    </td>
                </tr>
            </table>
            
            <h2 style="margin-top: 40px;">WordPress Roles</h2>
            <div style="background: #fff; padding: 15px; max-width: 800px;">
                <p>Available roles (teacher and parents must exist):</p>
                <ul style="columns: 2; list-style: none; padding: 0;">
                    <?php 
                    $wp_roles = wp_roles();
                    foreach ($wp_roles->roles as $role_key => $role) {
                        $is_required = in_array($role_key, array('teacher', 'parents'));
                        $color = $is_required ? 'color: #00a32a; font-weight: 600;' : '';
                        echo '<li style="padding: 5px 0; ' . $color . '">';
                        echo ($is_required ? '✓ ' : '• ');
                        echo '<strong>' . esc_html($role_key) . '</strong>: ' . esc_html($role['name']);
                        echo '</li>';
                    }
                    ?>
                </ul>
            </div>
            
            <h2 style="margin-top: 40px;">Recent Registrations (Last 10)</h2>
            <?php
            $table = $wpdb->prefix . 'tbb_school_relationships';
            $recent = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC LIMIT 10");
            
            if ($recent): ?>
                <table class="wp-list-table widefat striped" style="max-width: 1200px;">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>School</th>
                            <th>MemberPress Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $row) : 
                            $user = get_userdata($row->subuser_id);
                            $school = get_userdata($row->school_user_id);
                            $user_roles = $user ? implode(', ', $user->roles) : 'N/A';
                            $mpca_id = get_user_meta($row->subuser_id, 'mpca_corporate_account_id', true);
                            
                            // Check if user has active access
                            $has_access = false;
                            if ($user && class_exists('MeprUser')) {
                                $mepr_user = new MeprUser($user->ID);
                                $has_access = $mepr_user->is_active();
                            }
                        ?>
                            <tr>
                                <td>
                                    <?php if ($user): ?>
                                        <strong><?php echo esc_html($user->display_name); ?></strong>
                                        <br><small style="color: #666;">ID: <?php echo $row->subuser_id; ?></small>
                                    <?php else: ?>
                                        User not found
                                    <?php endif; ?>
                                </td>
                                <td><?php echo $user ? esc_html($user->user_email) : 'N/A'; ?></td>
                                <td>
                                    <span class="tbb-badge-<?php echo esc_attr($row->relationship_type); ?>">
                                        <?php echo $row->relationship_type === 'teacher' ? 'Teacher' : 'Parent'; ?>
                                    </span>
                                    <br>
                                    <small style="color: #666;">WP: <?php echo esc_html($user_roles); ?></small>
                                </td>
                                <td>
                                    <?php if ($school): ?>
                                        <strong><?php echo esc_html($school->display_name); ?></strong>
                                        <br><small style="color: #666;">ID: <?php echo $row->school_user_id; ?></small>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($mpca_id): ?>
                                        <span style="color: #00a32a;">✓ Linked (CA: <?php echo $mpca_id; ?>)</span>
                                        <br>
                                        <?php if ($has_access): ?>
                                            <small style="color: #00a32a;">● Active Access</small>
                                        <?php else: ?>
                                            <small style="color: #dc2626;">● No Access</small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span style="color: #dc2626;">✗ Not Linked</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php echo date('M j, Y', strtotime($row->created_at)); ?>
                                    <br>
                                    <small style="color: #666;">
                                        <?php echo human_time_diff(strtotime($row->created_at), current_time('timestamp')); ?> ago
                                    </small>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="background: #f0f9ff; padding: 30px; text-align: center; border-radius: 8px; max-width: 800px;">
                    <p style="font-size: 16px; color: #666;">No registrations yet.</p>
                    <p>Sub-users will appear here once they register via school registration URLs.</p>
                </div>
            <?php endif; ?>
            
        </div>
        
        <style>
        .tbb-badge-teacher {
            display: inline-block;
            padding: 4px 12px;
            background: #dbeafe;
            color: #1e40af;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .tbb-badge-parents {
            display: inline-block;
            padding: 4px 12px;
            background: #fce7f3;
            color: #9f1239;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }
        </style>
        <?php
    }
    
    
    /**
     * Enqueue frontend scripts
     */
    public function enqueue_scripts() {
        wp_enqueue_style('tbb-school-accounts', TBB_SCHOOL_ACCOUNTS_URL . 'assets/css/frontend.css', array(), TBB_SCHOOL_ACCOUNTS_VERSION);
        wp_enqueue_script('tbb-school-accounts', TBB_SCHOOL_ACCOUNTS_URL . 'assets/js/frontend.js', array('jquery'), TBB_SCHOOL_ACCOUNTS_VERSION, true);
        
        wp_localize_script('tbb-school-accounts', 'tbbSchoolAccounts', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('tbb_school_accounts_nonce')
        ));
    }
    
    /**
     * Enqueue admin scripts
     */
    public function admin_enqueue_scripts($hook) {
        if (strpos($hook, 'tbb-school') !== false) {
            wp_enqueue_style('tbb-school-accounts-admin', TBB_SCHOOL_ACCOUNTS_URL . 'assets/css/admin.css', array(), TBB_SCHOOL_ACCOUNTS_VERSION);
            wp_enqueue_script('tbb-school-accounts-admin', TBB_SCHOOL_ACCOUNTS_URL . 'assets/js/admin.js', array('jquery'), TBB_SCHOOL_ACCOUNTS_VERSION, true);
            
            wp_localize_script('tbb-school-accounts-admin', 'tbbSchoolAccounts', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('tbb_school_accounts_nonce')
            ));
        }
    }
    
    /**
     * Generate or regenerate school token
     */
    public function generate_school_token() {
        check_ajax_referer('tbb_school_accounts_nonce', 'nonce');
        
        if (!current_user_can('manage_options') && !$this->is_school_account()) {
            wp_send_json_error('Unauthorized');
        }
        
        $school_id = isset($_POST['school_id']) ? intval($_POST['school_id']) : get_current_user_id();
        $user_type = sanitize_text_field($_POST['user_type']); // 'teacher' or 'parents'
        
        if (!in_array($user_type, array('teacher', 'parents'))) {
            wp_send_json_error('Invalid user type');
        }
        
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_school_tokens';
        
        // Generate unique token
        $token = bin2hex(random_bytes(32));
        
        // Deactivate old tokens for this school and type
        $wpdb->update(
            $table_name,
            array('is_active' => 0),
            array(
                'school_user_id' => $school_id,
                'user_type' => $user_type
            ),
            array('%d'),
            array('%d', '%s')
        );
        
        // Insert new token
        $wpdb->insert(
            $table_name,
            array(
                'school_user_id' => $school_id,
                'token' => $token,
                'user_type' => $user_type,
                'is_active' => 1
            ),
            array('%d', '%s', '%s', '%d')
        );
        
        $registration_url = add_query_arg('token', $token, home_url('/school-registration/'));
        
        wp_send_json_success(array(
            'token' => $token,
            'url' => $registration_url,
            'type' => $user_type
        ));
    }
    
    /**
     * Check if current user is a school account (has a MemberPress Corporate account)
     */
    private function is_school_account() {
        if (!is_user_logged_in()) {
            return false;
        }
        
        $user_id = get_current_user_id();
        $user = wp_get_current_user();
        
        // Check if user is administrator (always has access)
        if (in_array('administrator', $user->roles)) {
            return true;
        }
        
        // Check if user has 'school' role (if it exists)
        if (in_array('school', $user->roles)) {
            return true;
        }
        
        // MAIN CHECK: Does this user OWN a MemberPress Corporate account?
        if (class_exists('MPCA_Corporate_Account')) {
            $corporate_accounts = MPCA_Corporate_Account::get_all_by_user_id($user_id);
            if (!empty($corporate_accounts)) {
                return true;
            }
        }
        
        // Check if user has MemberPress Corporate account capability
        if (function_exists('mepr_is_active_account')) {
            // Check if they have sub-account management capability
            if (current_user_can('mepr-corporate-acct-view-subaccounts')) {
                return true;
            }
        }
        
        // Always show for users on the manage_sub_accounts page
        if (isset($_GET['action']) && $_GET['action'] === 'manage_sub_accounts') {
            return true;
        }
        
        return false;
    }
    
    /**
     * School dashboard shortcode - displays registration URLs
     */
    public function school_dashboard_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>Please log in to view registration URLs.</p>';
        }
        
        $school_id = get_current_user_id();
        
        ob_start();
        include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/dashboard-urls.php';
        return ob_get_clean();
    }
    
    /**
     * School sub-users list shortcode
     */
    public function school_subusers_list_shortcode($atts) {
        if (!is_user_logged_in()) {
            return '<p>Please log in to view your sub-users.</p>';
        }
        
        $school_id = get_current_user_id();
        
        ob_start();
        include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/dashboard-subusers.php';
        return ob_get_clean();
    }
    
    /**
     * Registration form shortcode
     */
    public function registration_form_shortcode($atts) {
        ob_start();
        include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/registration-form.php';
        return ob_get_clean();
    }
    
    /**
     * Handle registration page logic
     */
    public function handle_registration_page() {
        if (!isset($_POST['tbb_register_subuser'])) {
            return;
        }
        
        try {
            error_log('TBB School Accounts: === REGISTRATION STARTED ===');
            error_log('TBB School Accounts: POST data received');
            
            check_admin_referer('tbb_subuser_registration');
            
            $token = sanitize_text_field($_POST['token']);
            $email = sanitize_email($_POST['email']);
            $password = $_POST['password'];
            $first_name = sanitize_text_field($_POST['first_name']);
            $last_name = sanitize_text_field($_POST['last_name']);
            
            error_log('TBB School Accounts: Email: ' . $email);
            error_log('TBB School Accounts: Name: ' . $first_name . ' ' . $last_name);
        } catch (Exception $e) {
            error_log('TBB School Accounts: CRITICAL ERROR at start: ' . $e->getMessage());
            wp_die('Registration error: ' . $e->getMessage());
        }
        
        // Validate token
        global $wpdb;
        $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
        $token_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
            $token
        ));
        
        if (!$token_data) {
            wp_die('Invalid or expired registration token.');
        }
        
        // Check if user already exists
        if (email_exists($email)) {
            // Redirect to login with token
            $login_url = add_query_arg('token', $token, wp_login_url());
            wp_redirect($login_url);
            exit;
        }
        
        // Create user 
        $username = sanitize_user($email);
        $role = $token_data->user_type; // 'teacher' or 'parents'
        
        //Create WordPress User
        $user_id = wp_create_user($username, $password, $email);
        
        if (is_wp_error($user_id)) {
            wp_die('Error creating account: ' . $user_id->get_error_message());
        }
        
        //Update baisc user info
        wp_update_user(array(
            'ID' => $user_id,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'display_name' => $first_name . ' ' . $last_name
        ));

        // Set roles - ensure 'school' role is NEVER added, add teacher/parents as SECONDARY role
        $wp_roles = wp_roles();
            $new_user = new WP_User($user_id);
        
        // CRITICAL: Remove 'school' role if it somehow got added (should never happen)
        $new_user->remove_role('school');
        
        // Set primary role to 'subscriber' (default WordPress role)
        // This ensures sub-users have a standard primary role
        $new_user->set_role('subscriber');
        
        // Verify the secondary role exists before adding it
        if (isset($wp_roles->roles[$role])) {
            // Add the role as SECONDARY role (teacher or parents)
            // This adds it without removing the primary 'subscriber' role
            $new_user->add_role($role);
            
            error_log('TBB School Accounts: User ' . $user_id . ' assigned PRIMARY role: subscriber, SECONDARY role: ' . $role);
        } else {
            // Role doesn't exist, log it but keep subscriber as primary
            error_log('TBB School Accounts: WARNING - Role "' . $role . '" does not exist. User ' . $user_id . ' has subscriber role only.');
        }
        
        // Final check: ensure 'school' role is NEVER present
        if (in_array('school', $new_user->roles)) {
            error_log('TBB School Accounts: CRITICAL ERROR - School role detected on sub-user ' . $user_id . ', removing it.');
            $new_user->remove_role('school');
        }
        
        error_log('TBB School Accounts: Final roles for user ' . $user_id . ': ' . implode(', ', $new_user->roles));   
             
        // MemberPress Corporate integration - CRITICAL FOR SUB-ACCOUNTS
        if (class_exists('MPCA_Corporate_Account')) {
            try {
                error_log('TBB School Accounts: Starting MemberPress Corporate integration for user ' . $token_data->school_user_id);
                
                // Find ALL corporate accounts for this school user
                $corporate_accounts = MPCA_Corporate_Account::get_all_by_user_id($token_data->school_user_id);
                
                if (empty($corporate_accounts)) {
                    error_log('TBB School Accounts: ERROR - No corporate accounts found for user ' . $token_data->school_user_id);
                    error_log('TBB School Accounts: This user will NOT have access to membership content!');
                } else {
                    // Use the first corporate account (schools typically have one)
                    $ca_data = $corporate_accounts[0];
                    
                    // Convert stdClass to MPCA_Corporate_Account object
                    $corporate_account = new MPCA_Corporate_Account($ca_data->id);
                    
                    error_log('TBB School Accounts: Found corporate account ID: ' . $corporate_account->id);
                    error_log('  - Limit: ' . $corporate_account->num_sub_accounts);
                    error_log('  - Currently used: ' . $corporate_account->num_sub_accounts_used());
                    
                    $obj = $corporate_account->get_obj();
                    error_log('  - Product ID: ' . ($obj ? $obj->product_id : 'N/A'));
                    
                    // CRITICAL: Add sub-account user using MemberPress Corporate's official method
                    // This method handles:
                    // 1. Adding mpca_corporate_account_id user meta
                    // 2. Creating the transaction with proper type and expiry
                    // 3. Giving user access to the membership
                    $transaction = $corporate_account->add_sub_account_user($user_id);
                    
                    if (is_wp_error($transaction)) {
                        error_log('TBB School Accounts: ERROR adding to MemberPress Corporate: ' . $transaction->get_error_message());
                        error_log('  - Error code: ' . $transaction->get_error_code());
                    } else {
                        error_log('TBB School Accounts: ✓ SUCCESS! User added to MemberPress Corporate');
                        error_log('  - Transaction ID: ' . $transaction->id);
                        error_log('  - Transaction type: ' . $transaction->txn_type);
                        error_log('  - Status: ' . $transaction->status);
                        error_log('  - Product ID: ' . $transaction->product_id);
                        error_log('  - Expires: ' . $transaction->expires_at);
                        
                        // Verify the meta was set
                        $meta_check = get_user_meta($user_id, 'mpca_corporate_account_id', true);
                        error_log('  - Meta check (mpca_corporate_account_id): ' . ($meta_check ? $meta_check : 'NOT SET!'));
                    }
                }
            } catch (Exception $e) {
                error_log('TBB School Accounts: EXCEPTION in MemberPress Corporate: ' . $e->getMessage());
                error_log('  - Exception trace: ' . $e->getTraceAsString());
            }
        } else {
            error_log('TBB School Accounts: WARNING - MPCA_Corporate_Account class not found!');
            error_log('  - MemberPress Corporate may not be active');
            error_log('  - User will NOT have access to membership content');
        }
        
        // Create our own relationship tracking
        $table_relationships = $wpdb->prefix . 'tbb_school_relationships';
        $wpdb->insert(
            $table_relationships,
            array(
                'school_user_id' => $token_data->school_user_id,
                'subuser_id' => $user_id,
                'relationship_type' => $token_data->user_type
            ),
            array('%d', '%d', '%s')
        );
        
        // Send welcome email to new user
        $this->send_registration_notification($user_id, $token_data->school_user_id, $password);
        
        // Send confirmation email to corporate account owner (if enabled)
        $this->send_corporate_confirmation_email($user_id, $token_data->school_user_id, $role);

        // Log success for debugging with detailed info
        $user_obj = get_userdata($user_id);
        $actual_roles = $user_obj->roles;
        $mpca_parent = get_user_meta($user_id, 'mpca_corporate_account_id', true);
        $parent_subs = get_user_meta($token_data->school_user_id, 'mpca_sub_account_users', true);
        
        error_log('TBB School Accounts: User ' . $user_id . ' created successfully');
        error_log('  - Intended role: ' . $role);
        error_log('  - Actual roles: ' . implode(', ', $actual_roles));
        error_log('  - Parent ID: ' . $token_data->school_user_id);
        error_log('  - MPCA parent meta: ' . ($mpca_parent ? $mpca_parent : 'Not set'));
        error_log('  - Parent sub-accounts count: ' . (is_array($parent_subs) ? count($parent_subs) : '0'));
        
        // Auto login
        wp_set_auth_cookie($user_id);
        
        // Store success message in session for display
        if (!session_id()) {
            session_start();
        }
        $_SESSION['tbb_registration_success'] = array(
            'user_id' => $user_id,
            'role' => $role,
            'parent_id' => $token_data->school_user_id
        );
        
        // Redirect to dashboard or welcome page
        error_log('TBB School Accounts: === REGISTRATION COMPLETE ===');
        error_log('TBB School Accounts: Redirecting to /welcome/');
        wp_redirect(home_url('/welcome/'));
        exit;
    }
    
    /**
     * Send registration notification to new user
     */
    private function send_registration_notification($user_id, $school_id, $password) {
        $user = get_userdata($user_id);
        $school = get_userdata($school_id);
        
        if (!$user || !$school) {
            error_log('TBB School Accounts: Cannot send welcome email - user or school not found');
            return;
        }
        
        $subject = 'Welcome to TBB - Account Created';
        
        // HTML email with proper formatting
        $message = '<html><body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">';
        $message .= '<div style="max-width: 600px; margin: 0 auto; padding: 20px;">';
        $message .= '<h2 style="color: #2563eb;">Welcome to TBB!</h2>';
        $message .= '<p>Hello ' . esc_html($user->first_name) . ',</p>';
        $message .= '<p>Your account has been successfully created by <strong>' . esc_html($school->display_name) . '</strong>.</p>';
        $message .= '<div style="background: #f9f9f9; padding: 15px; border-radius: 4px; margin: 20px 0;">';
        $message .= '<p style="margin: 5px 0;"><strong>Email:</strong> ' . esc_html($user->user_email) . '</p>';
        $message .= '<p style="margin: 5px 0;"><strong>Password:</strong> ' . esc_html($password) . '</p>';
        $message .= '</div>';
        $message .= '<p><a href="' . esc_url(home_url('/account/')) . '" style="display: inline-block; padding: 12px 24px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px; margin: 20px 0;">Log In to Your Account</a></p>';
        $message .= '<p style="color: #666; font-size: 14px;"><strong>Important:</strong> We recommend changing your password after your first login for security.</p>';
        $message .= '<p style="margin-top: 30px; color: #666; font-size: 14px;">If you have any questions, please contact ' . esc_html($school->display_name) . '.</p>';
        $message .= '</div></body></html>';
        
        // Set headers for HTML email
        $headers = array('Content-Type: text/html; charset=UTF-8');
        
        $sent = wp_mail($user->user_email, $subject, $message, $headers);
        
        if ($sent) {
            error_log('TBB School Accounts: Welcome email sent to ' . $user->user_email);
        } else {
            error_log('TBB School Accounts: Failed to send welcome email to ' . $user->user_email);
        }
    }
    
    /**
     * Send confirmation email to corporate account owner
     */
    private function send_corporate_confirmation_email($user_id, $school_id, $role) {
        $user = get_userdata($user_id);
        $school = get_userdata($school_id);
        
        if (!$user || !$school) {
            return;
        }
        
        // Check if corporate account wants confirmation emails (default: yes)
        $send_confirmation = get_user_meta($school_id, 'tbb_send_confirmation_emails', true);
        
        // Default to true if not set (default behavior)
        if ($send_confirmation === '' || $send_confirmation === '1' || $send_confirmation === true) {
            $subject = 'New Sub-Account Registration - ' . esc_html($user->display_name);
            
            $message = '<html><body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">';
            $message .= '<div style="max-width: 600px; margin: 0 auto; padding: 20px;">';
            $message .= '<h2 style="color: #2563eb;">New Sub-Account Registration</h2>';
            $message .= '<p>Hello ' . esc_html($school->display_name) . ',</p>';
            $message .= '<p>A new ' . esc_html($role === 'teacher' ? 'Teacher' : 'Parent') . ' account has been registered for your corporate account.</p>';
            $message .= '<div style="background: #f9f9f9; padding: 15px; border-radius: 4px; margin: 20px 0;">';
            $message .= '<p style="margin: 5px 0;"><strong>Name:</strong> ' . esc_html($user->display_name) . '</p>';
            $message .= '<p style="margin: 5px 0;"><strong>Email:</strong> ' . esc_html($user->user_email) . '</p>';
            $message .= '<p style="margin: 5px 0;"><strong>Role:</strong> ' . esc_html(ucfirst($role)) . '</p>';
            $message .= '<p style="margin: 5px 0;"><strong>Registered:</strong> ' . date('F j, Y \a\t g:i A') . '</p>';
            $message .= '</div>';
            $message .= '<p><a href="' . esc_url(admin_url('admin.php?page=tbb-school-accounts&school_id=' . $school_id)) . '" style="display: inline-block; padding: 12px 24px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px; margin: 20px 0;">View Sub-Accounts</a></p>';
            $message .= '</div></body></html>';
            
            $headers = array('Content-Type: text/html; charset=UTF-8');
            
            $sent = wp_mail($school->user_email, $subject, $message, $headers);
            
            if ($sent) {
                error_log('TBB School Accounts: Confirmation email sent to corporate account owner: ' . $school->user_email);
            } else {
                error_log('TBB School Accounts: Failed to send confirmation email to corporate account owner');
            }
        } else {
            error_log('TBB School Accounts: Confirmation emails disabled for corporate account ' . $school_id);
        }
    }
    
    /**
     * Cleanup sub-user roles when removed from corporate account
     */
    public function cleanup_subuser_roles($sub_account_txn_id, $parent_txn_id) {
        // Safety check
        if (!$sub_account_txn_id || !is_numeric($sub_account_txn_id)) {
            return;
        }
        
        try {
            global $wpdb;
            
            // Get the transaction to find the user
            if (!class_exists('MeprDb')) {
                return;
            }
            
            $mepr_db = new MeprDb();
            $txn = $wpdb->get_row($wpdb->prepare(
                "SELECT user_id FROM {$mepr_db->transactions} WHERE id = %d AND txn_type = 'sub_account'",
                $sub_account_txn_id
            ));
            
            if (!$txn || !isset($txn->user_id) || !$txn->user_id) {
                return;
            }
            
            $user_id = intval($txn->user_id);
            $this->remove_subuser_secondary_roles($user_id, 'sub-account removed via MemberPress');
        } catch (Exception $e) {
            error_log('TBB School Accounts: Error in cleanup_subuser_roles: ' . $e->getMessage());
            // Don't throw - just log and continue
        } catch (Error $e) {
            error_log('TBB School Accounts: Fatal error in cleanup_subuser_roles: ' . $e->getMessage());
            // Don't throw - just log and continue
        }
    }
    
    /**
     * Remove secondary roles (teacher/parents) from a sub-user
     * This is called when sub-account is deleted, expired, or removed
     */
    private function remove_subuser_secondary_roles($user_id, $context = '') {
        $user = get_userdata($user_id);
        
        if (!$user) {
            return;
        }
        
        $roles_removed = array();
        
        // Remove 'school' role if present (should never be there for sub-users)
        if (in_array('school', $user->roles)) {
            $user->remove_role('school');
            $roles_removed[] = 'school';
            error_log('TBB School Accounts: Removed "school" role from user ' . $user_id . ' (' . $context . ')');
        }
        
        // Remove 'teacher' secondary role if present
        if (in_array('teacher', $user->roles)) {
            $user->remove_role('teacher');
            $roles_removed[] = 'teacher';
            error_log('TBB School Accounts: Removed "teacher" secondary role from user ' . $user_id . ' (' . $context . ')');
        }
        
        // Remove 'parents' secondary role if present
        if (in_array('parents', $user->roles)) {
            $user->remove_role('parents');
            $roles_removed[] = 'parents';
            error_log('TBB School Accounts: Removed "parents" secondary role from user ' . $user_id . ' (' . $context . ')');
        }
        
        // User should now only have 'subscriber' as primary role (or whatever default role)
        if (!empty($roles_removed)) {
            error_log('TBB School Accounts: Cleaned up roles for user ' . $user_id . '. Removed: ' . implode(', ', $roles_removed) . '. Final roles: ' . implode(', ', $user->roles));
        }
    }
    
    /**
     * Handle transaction expiration - cleanup roles
     */
    public function handle_transaction_expired($txn, $sub_status = false) {
        // Safety checks - don't process if transaction is invalid
        if (!$txn || !is_object($txn)) {
            return;
        }
        
        // Don't process if transaction doesn't have required properties
        if (!isset($txn->txn_type) || $txn->txn_type !== 'sub_account') {
            return;
        }
        
        if (!isset($txn->user_id) || !$txn->user_id) {
            return;
        }
        
        // Don't process if transaction is being created (no ID yet)
        if (!isset($txn->id) || empty($txn->id)) {
            return;
        }
        
        try {
            $user_id = intval($txn->user_id);
            
            // Check if user still has active sub-account transaction
            $mpca_id = get_user_meta($user_id, 'mpca_corporate_account_id', true);
            
            if (empty($mpca_id)) {
                // No longer linked to corporate account - remove secondary roles
                $this->remove_subuser_secondary_roles($user_id, 'transaction expired');
            } else {
                // Still linked, but check if they have any active sub_account transactions
                // If not, they might have been removed from all corporate accounts
                if (!class_exists('MeprDb')) {
                    return;
                }
                
                global $wpdb;
                $mepr_db = new MeprDb();
                $active_txn = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$mepr_db->transactions} 
                    WHERE user_id = %d 
                    AND txn_type = 'sub_account' 
                    AND status = 'complete' 
                    AND (expires_at IS NULL OR expires_at = '' OR expires_at >= %s)",
                    $user_id,
                    current_time('mysql', 1)
                ));
                
                if (intval($active_txn) === 0) {
                    // No active sub-account transactions - remove secondary roles
                    $this->remove_subuser_secondary_roles($user_id, 'no active sub-account transactions');
                }
            }
        } catch (Exception $e) {
            error_log('TBB School Accounts: Error in handle_transaction_expired: ' . $e->getMessage());
            // Don't throw - just log and continue
        } catch (Error $e) {
            error_log('TBB School Accounts: Fatal error in handle_transaction_expired: ' . $e->getMessage());
            // Don't throw - just log and continue
        }
    }
    
    /**
     * Handle subscription status changes - cleanup roles if corporate account subscription expires
     */
    public function handle_subscription_status_change($old_status, $new_status, $subscription) {
        // Safety checks - don't process if subscription is invalid or being created
        if (!$subscription || !is_object($subscription)) {
            return;
        }
        
        // Don't process if subscription doesn't have an ID yet (being created)
        if (!isset($subscription->id) || empty($subscription->id)) {
            return;
        }
        
        // Check if MeprSubscription class exists and constants are defined
        if (!class_exists('MeprSubscription')) {
            return;
        }
        
        // Only process if subscription is expiring or being cancelled
        $expired_statuses = array(
            property_exists('MeprSubscription', 'cancelled_str') ? MeprSubscription::$cancelled_str : 'cancelled',
            property_exists('MeprSubscription', 'expired_str') ? MeprSubscription::$expired_str : 'expired',
            property_exists('MeprSubscription', 'suspended_str') ? MeprSubscription::$suspended_str : 'suspended'
        );
        
        if (!in_array($new_status, $expired_statuses)) {
            return;
        }
        
        // Check if this subscription has a corporate account
        if (!class_exists('MPCA_Corporate_Account')) {
            return;
        }
        
        try {
            $corporate_account = MPCA_Corporate_Account::find_corporate_account_by_obj($subscription);
            
            if ($corporate_account && is_object($corporate_account) && isset($corporate_account->id) && $corporate_account->is_enabled() === false) {
                // Corporate account is disabled - cleanup all sub-users
                $this->handle_corporate_account_disabled($corporate_account->id);
            }
        } catch (Exception $e) {
            error_log('TBB School Accounts: Error in handle_subscription_status_change: ' . $e->getMessage());
            // Don't throw - just log and continue
        } catch (Error $e) {
            error_log('TBB School Accounts: Fatal error in handle_subscription_status_change: ' . $e->getMessage());
            // Don't throw - just log and continue
        }
    }
    
    /**
     * Handle corporate account being disabled - cleanup all sub-users' roles
     */
    public function handle_corporate_account_disabled($corporate_account_id) {
        if (!class_exists('MPCA_Corporate_Account') || !$corporate_account_id) {
            return;
        }
        
        // Get all sub-user IDs for this corporate account
        if (!class_exists('MPCA_Sync_Transactions')) {
            return;
        }
        
        $sub_user_ids = MPCA_Sync_Transactions::get_sub_user_ids($corporate_account_id);
        
        if (empty($sub_user_ids)) {
            return;
        }
        
        error_log('TBB School Accounts: Corporate account ' . $corporate_account_id . ' disabled. Cleaning up ' . count($sub_user_ids) . ' sub-users.');
        
        foreach ($sub_user_ids as $user_id) {
            $this->remove_subuser_secondary_roles($user_id, 'corporate account subscription expired/disabled');
        }
    }
    
    /**
     * Handle transaction deletion (when manually deleted from admin)
     */
    public function handle_transaction_deleted($post_id) {
        // Safety check - don't process during creation or if invalid
        if (empty($post_id) || !is_numeric($post_id)) {
            return;
        }
        
        // Don't process if we're in an AJAX request (could be during creation)
        if (defined('DOING_AJAX') && DOING_AJAX) {
            return;
        }
        
        // Check if this is a transaction post type - use get_post() to safely check
        $post = get_post($post_id);
        if (!$post || $post->post_type !== 'memberpress_transaction') {
            return;
        }
        
        // Get transaction data before it's deleted
        if (!class_exists('MeprTransaction')) {
            return;
        }
        
        try {
            $txn = new MeprTransaction($post_id);
            
            // Validate transaction object
            if (!is_object($txn) || !isset($txn->txn_type)) {
                return;
            }
            
            // Only process sub_account transactions
            if ($txn->txn_type !== 'sub_account' || !isset($txn->user_id) || !$txn->user_id) {
                return;
            }
            
            $user_id = intval($txn->user_id);
            
            // Check if user still has other active sub-account transactions
            if (!class_exists('MeprDb')) {
                return;
            }
            
            global $wpdb;
            $mepr_db = new MeprDb();
            $active_txn = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$mepr_db->transactions} 
                WHERE user_id = %d 
                AND id != %d
                AND txn_type = 'sub_account' 
                AND status = 'complete' 
                AND (expires_at IS NULL OR expires_at = '' OR expires_at >= %s)",
                $user_id,
                $post_id,
                current_time('mysql', 1)
            ));
            
            if (intval($active_txn) === 0) {
                // No other active sub-account transactions - remove secondary roles
                $this->remove_subuser_secondary_roles($user_id, 'transaction manually deleted from admin');
            }
        } catch (Exception $e) {
            error_log('TBB School Accounts: Error in handle_transaction_deleted: ' . $e->getMessage());
            // Don't throw - just log and continue
        } catch (Error $e) {
            error_log('TBB School Accounts: Fatal error in handle_transaction_deleted: ' . $e->getMessage());
            // Don't throw - just log and continue
        }
    }
    
    /**
     * Toggle confirmation emails preference (AJAX)
     */
    public function toggle_confirmation_emails() {
        check_ajax_referer('tbb_school_accounts_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Unauthorized');
        }
        
        $user_id = get_current_user_id();
        
        // Check if user is a corporate account owner
        if (!$this->is_school_account()) {
            wp_send_json_error('Not a corporate account owner');
        }
        
        $enabled = isset($_POST['enabled']) ? ($_POST['enabled'] === 'true' || $_POST['enabled'] === '1') : false;
        
        update_user_meta($user_id, 'tbb_send_confirmation_emails', $enabled ? '1' : '0');
        
        wp_send_json_success(array(
            'enabled' => $enabled,
            'message' => $enabled ? 'Confirmation emails enabled' : 'Confirmation emails disabled'
        ));
    }
    
    /**
     * Display registration URLs on MemberPress sub-accounts page
     */
    public function display_on_memberpress_subaccounts($action) {
        // Only show on manage_sub_accounts page
        if ($action !== 'manage_sub_accounts') {
            return;
        }
        
        if (!is_user_logged_in()) {
            return;
        }
        
        $school_id = get_current_user_id();
        
        // Check if user has permission to manage sub-accounts (school account)
        $user = wp_get_current_user();
        if (!$this->is_school_account()) {
            return;
        }
        
        // Enqueue scripts
        $this->enqueue_scripts();
        
        // Use JavaScript to inject email preference checkbox after the "Sub Accounts Used" section
        // This ensures it appears in the right place on the MemberPress Corporate template
        $send_emails = get_user_meta($school_id, 'tbb_send_confirmation_emails', true);
        // Default to checked (enabled) if not set
        $is_checked = ($send_emails === '' || $send_emails === '1' || $send_emails === true);
        
        // Generate AJAX URL and nonce for the inline script
        $ajax_url = admin_url('admin-ajax.php');
        $nonce = wp_create_nonce('tbb_school_accounts_nonce');
        
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            function injectEmailPreferenceCheckbox() {
                // Check if the email preference section already exists
                if ($('.tbb-email-preference-section').length > 0) {
                    return; // Already exists, don't add again
                }
                
                // Find the "Sub Accounts Used" section and insert checkbox after it
                var $subAccountsUsed = $('#mpca_sub_accounts_used');
                if ($subAccountsUsed.length > 0) {
                    var isChecked = <?php echo $is_checked ? 'true' : 'false'; ?>;
                    var schoolId = <?php echo intval($school_id); ?>;
                    var ajaxUrl = '<?php echo esc_js($ajax_url); ?>';
                    var nonce = '<?php echo esc_js($nonce); ?>';
                    
                    var checkboxHtml = '<div class="tbb-email-preference-section mpca-fat-bottom" style="background: #f0f9ff; padding: 20px; border-radius: 4px; border-left: 4px solid #2563eb; margin-top: 20px;">' +
                        '<h4 style="margin-top: 0; color: #1e40af; font-size: 16px;">Email Notifications</h4>' +
                        '<p style="margin-bottom: 15px; color: #333;">Would you like to receive email notifications when new sub-accounts register via your registration links?</p>' +
                        '<label style="display: flex; align-items: center; cursor: pointer; font-weight: normal;">' +
                        '<input type="checkbox" id="tbb-confirmation-emails-mp" class="tbb-confirmation-emails-checkbox" data-school-id="' + schoolId + '" data-ajax-url="' + ajaxUrl + '" data-nonce="' + nonce + '"' + (isChecked ? ' checked' : '') + '>' +
                        '<span style="margin-left: 10px; color: #333;">Send me email notifications when new sub-accounts register</span>' +
                        '</label>' +
                        '<p style="margin-top: 10px; font-size: 13px; color: #666; margin-bottom: 0;">' +
                        '<small>When enabled, you\'ll receive an email each time a teacher or parent registers via your registration links.</small>' +
                        '</p>' +
                        '</div>';
                    $subAccountsUsed.after(checkboxHtml);
                }
            }
            
            // Try immediately
            injectEmailPreferenceCheckbox();
            
            // Try again after delays in case template is still rendering
            setTimeout(injectEmailPreferenceCheckbox, 200);
            setTimeout(injectEmailPreferenceCheckbox, 500);
            setTimeout(injectEmailPreferenceCheckbox, 1000);
        });
        </script>
        <?php
        
        // Display the registration URLs
        echo '<div class="tbb-memberpress-integration">';
        echo '<h3 style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #e5e7eb;">Registration Links for Sub-Accounts</h3>';
        echo '<p>Share these links to allow teachers and parents to create their accounts:</p>';
        
        ob_start();
        include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/dashboard-urls.php';
        echo ob_get_clean();
        
        echo '</div>';
    }
    
    /**
     * Delete sub-user AJAX
     */
    public function delete_subuser() {
        check_ajax_referer('tbb_school_accounts_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('Unauthorized');
        }
        
        $subuser_id = intval($_POST['subuser_id']);
        $school_id = get_current_user_id();
        
        // Verify relationship
        global $wpdb;
        $table_name = $wpdb->prefix . 'tbb_school_relationships';
        $relationship = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE school_user_id = %d AND subuser_id = %d",
            $school_id,
            $subuser_id
        ));
        
        if (!$relationship && !current_user_can('manage_options')) {
            wp_send_json_error('You do not have permission to delete this user');
        }
        
        // Delete relationship
        $wpdb->delete($table_name, array('subuser_id' => $subuser_id), array('%d'));
        
        // Optionally delete the user account
        require_once(ABSPATH . 'wp-admin/includes/user.php');
        wp_delete_user($subuser_id);
        
        wp_send_json_success();
    }
    
    /**
     * Check if email exists (AJAX)
     */
    public function check_email_exists() {
        check_ajax_referer('tbb_school_accounts_nonce', 'nonce');
        
        $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        
        if (empty($email) || empty($token)) {
            wp_send_json_error('Missing required fields');
        }
        
        $exists = email_exists($email);
        
        if ($exists) {
            // Get school info for the message
            global $wpdb;
            $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
            $token_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
                $token
            ));
            
            if ($token_data) {
                $school = get_userdata($token_data->school_user_id);
                $login_url = add_query_arg('token', $token, wp_login_url());
                
                wp_send_json_success(array(
                    'exists' => true,
                    'message' => sprintf(
                        'An account with this email already exists. <a href="%s">Login here</a> to sign up to %s.',
                        esc_url($login_url),
                        esc_html($school->display_name)
                    ),
                    'login_url' => $login_url,
                    'school_name' => $school->display_name
                ));
            }
        }
        
        wp_send_json_success(array('exists' => false));
    }
    
    /**
     * Store token in session when visiting login page with token
     */
    public function store_token_in_session() {
        $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
        
        if (!empty($token)) {
            if (!session_id()) {
                session_start();
            }
            
            // Validate token before storing
            global $wpdb;
            $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
            $token_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
                $token
            ));
            
            if ($token_data) {
                $_SESSION['tbb_pending_signup_token'] = $token;
                $_SESSION['tbb_pending_signup_school_id'] = $token_data->school_user_id;
                $_SESSION['tbb_pending_signup_role'] = $token_data->user_type;
            }
        }
    }
    
    /**
     * Redirect after login if token is present
     * Uses very high priority to override other login redirect plugins
     */
    public function redirect_after_login_with_token($redirect_to, $requested_redirect_to, $user) {
        $token = '';
        
        // FIRST: Check redirect_to parameter for token (most reliable - from current request)
        if (!empty($requested_redirect_to)) {
            $parsed = parse_url($requested_redirect_to);
            if (isset($parsed['query'])) {
                parse_str($parsed['query'], $query_params);
                if (isset($query_params['token'])) {
                    $token = $query_params['token'];
                    // Use the redirect_to URL if it contains token (preserves the original URL)
                    if (strpos($requested_redirect_to, 'token=') !== false) {
                        return $requested_redirect_to;
                    }
                }
            }
        }
        
        // SECOND: Check GET parameter directly (for direct login URLs)
        if (empty($token) && isset($_GET['token'])) {
            $token = sanitize_text_field($_GET['token']);
        }
        
        // THIRD: Check POST parameter (MemberPress login form)
        if (empty($token) && isset($_POST['redirect_to'])) {
            $redirect_to_post = $_POST['redirect_to'];
            $parsed = parse_url($redirect_to_post);
            if (isset($parsed['query'])) {
                parse_str($parsed['query'], $query_params);
                if (isset($query_params['token'])) {
                    $token = $query_params['token'];
                }
            }
        }
        
        // LAST: Check session (only if set during current login flow)
        // This is OK because this filter runs during login, so session would be fresh
        if (empty($token)) {
            if (!session_id()) {
                session_start();
            }
            $token = isset($_SESSION['tbb_pending_signup_token']) ? $_SESSION['tbb_pending_signup_token'] : '';
        }
        
        if (!empty($token)) {
            // Validate token and redirect back to registration page
            global $wpdb;
            $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
            $token_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
                $token
            ));
            
            if ($token_data) {
                // Get the registration page URL (assuming it's /school-registration/)
                $registration_url = add_query_arg('token', $token, home_url('/school-registration/'));
                // Force the redirect by returning early
                return $registration_url;
            }
        }
        
        return $redirect_to;
    }
    
    /**
     * Redirect after login for MemberPress (alternative hook)
     */
    public function redirect_after_login_with_token_mepr($redirect_to, $user) {
        // Same logic as main redirect function
        return $this->redirect_after_login_with_token($redirect_to, '', $user);
    }
    
    /**
     * Check and redirect after login using template_redirect (fallback method)
     * This catches redirects that bypass the filter system
     * ONLY redirects if token is in current request or fresh transient from login
     */
    public function check_and_redirect_after_login() {
        // Only run on frontend and if user is logged in
        if (is_admin() || !is_user_logged_in()) {
            return;
        }
        
        $user_id = get_current_user_id();
        $token = '';
        
        // FIRST: Check if token is in CURRENT URL/request (most reliable)
        if (isset($_GET['token'])) {
            $token = sanitize_text_field($_GET['token']);
        }
        
        // SECOND: Check transient (set during login, deleted immediately after use)
        // This is only valid if set during the current login session
        if (empty($token)) {
            $token = get_transient('tbb_redirect_after_login_' . $user_id);
            if ($token) {
                // Delete immediately - this is a one-time use flag
                delete_transient('tbb_redirect_after_login_' . $user_id);
            }
        }
        
        // Do NOT check session or user meta - these can be stale from previous visits
        // Only redirect if we have a token from CURRENT request or fresh transient
        
        if (!empty($token)) {
            // Validate token
            global $wpdb;
            $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
            $token_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
                $token
            ));
            
            if ($token_data) {
                // Get current page slug/URL
                $current_url = home_url(add_query_arg(array(), $_SERVER['REQUEST_URI']));
                $account_page_id = get_option('mepr_account_page_id');
                $account_page_url = $account_page_id ? get_permalink($account_page_id) : home_url('/account/');
                
                // Check if we're on the account page (MemberPress default redirect)
                // Only redirect if we're actually on the account page, not if we already have token in URL
                if (is_page('account') || 
                    strpos($current_url, '/account/') !== false || 
                    strpos($current_url, $account_page_url) !== false) {
                    
                    // Check if token is not already in URL to prevent redirect loop
                    if (strpos($current_url, 'token=') === false && strpos($current_url, '/school-registration/') === false) {
                        // Redirect to registration page
                        $registration_url = add_query_arg('token', $token, home_url('/school-registration/'));
                        wp_safe_redirect($registration_url);
                        exit;
                    }
                }
            }
        }
    }
    
    /**
     * Handle login with token parameter
     */
    public function handle_login_with_token($user_login, $user) {
        // Check if token is in URL or session
        $token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
        
        if (empty($token)) {
            // Check session for stored token
            if (!session_id()) {
                session_start();
            }
            $token = isset($_SESSION['tbb_pending_signup_token']) ? $_SESSION['tbb_pending_signup_token'] : '';
        }
        
        // Also check POST data (MemberPress login form)
        if (empty($token) && isset($_POST['redirect_to'])) {
            $redirect_to = $_POST['redirect_to'];
            $parsed = parse_url($redirect_to);
            if (isset($parsed['query'])) {
                parse_str($parsed['query'], $query_params);
                if (isset($query_params['token'])) {
                    $token = $query_params['token'];
                }
            }
        }
        
        if (!empty($token)) {
            // Validate token
            global $wpdb;
            $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
            $token_data = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
                $token
            ));
            
            if ($token_data) {
                // Store token in user meta for signup completion
                update_user_meta($user->ID, 'tbb_pending_signup_token', $token);
                
                // Also store in session
                if (!session_id()) {
                    session_start();
                }
                $_SESSION['tbb_pending_signup_token'] = $token;
                $_SESSION['tbb_pending_signup_school_id'] = $token_data->school_user_id;
                $_SESSION['tbb_pending_signup_role'] = $token_data->user_type;
                
                // Set a flag to trigger redirect on next page load
                set_transient('tbb_redirect_after_login_' . $user->ID, $token, 60);
            }
        }
    }
    
    /**
     * Complete signup for logged-in user (AJAX)
     */
    public function complete_signup_for_logged_in_user() {
        check_ajax_referer('tbb_school_accounts_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error('You must be logged in');
        }
        
        $user_id = get_current_user_id();
        $token = isset($_POST['token']) ? sanitize_text_field($_POST['token']) : '';
        
        if (empty($token)) {
            wp_send_json_error('Missing token');
        }
        
        // Validate token
        global $wpdb;
        $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
        $token_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
            $token
        ));
        
        if (!$token_data) {
            wp_send_json_error('Invalid or expired token');
        }
        
        // Check if already signed up with ACTIVE transaction
        $existing_relationship = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}tbb_school_relationships 
            WHERE school_user_id = %d AND subuser_id = %d",
            $token_data->school_user_id,
            $user_id
        ));
        
        if ($existing_relationship > 0) {
            // Check if they have an ACTIVE sub-account transaction
            $has_active_subaccount = false;
            if (class_exists('MeprDb')) {
                $mepr_db = new MeprDb();
                $active_txn = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM {$mepr_db->transactions} 
                    WHERE user_id = %d 
                    AND txn_type = 'sub_account' 
                    AND status = 'complete' 
                    AND (expires_at IS NULL OR expires_at = '' OR expires_at >= %s)",
                    $user_id,
                    current_time('mysql', 1)
                ));
                $has_active_subaccount = (intval($active_txn) > 0);
            }
            
            // Only prevent signup if they have an active transaction
            if ($has_active_subaccount) {
                wp_send_json_error('You are already signed up to this school with an active account');
            }
            // If no active transaction, allow them to sign up again (will create new transaction)
        }
        
        // Get user info
        $user = get_userdata($user_id);
        $role = $token_data->user_type; // 'teacher' or 'parents'
        
        // Set roles - ensure 'school' role is NEVER added, add teacher/parents as SECONDARY role
        $wp_roles = wp_roles();
        $wp_user = new WP_User($user_id);
        
        // CRITICAL: Remove 'school' role if it somehow got added
        $wp_user->remove_role('school');
        
        // Ensure primary role is 'subscriber'
        if (!in_array('subscriber', $wp_user->roles)) {
            $wp_user->set_role('subscriber');
        }
        
        // Add the secondary role
        if (isset($wp_roles->roles[$role])) {
            $wp_user->add_role($role);
        }
        
        // MemberPress Corporate integration
        if (class_exists('MPCA_Corporate_Account')) {
            try {
                $corporate_accounts = MPCA_Corporate_Account::get_all_by_user_id($token_data->school_user_id);
                
                if (!empty($corporate_accounts)) {
                    $ca_data = $corporate_accounts[0];
                    $corporate_account = new MPCA_Corporate_Account($ca_data->id);
                    $transaction = $corporate_account->add_sub_account_user($user_id);
                    
                    if (is_wp_error($transaction)) {
                        error_log('TBB School Accounts: Error adding to MemberPress Corporate: ' . $transaction->get_error_message());
                    }
                }
            } catch (Exception $e) {
                error_log('TBB School Accounts: Exception in MemberPress Corporate: ' . $e->getMessage());
            }
        }
        
        // Create or update relationship (in case it exists but transaction expired)
        $table_relationships = $wpdb->prefix . 'tbb_school_relationships';
        $existing_rel = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_relationships 
            WHERE school_user_id = %d AND subuser_id = %d",
            $token_data->school_user_id,
            $user_id
        ));
        
        if ($existing_rel > 0) {
            // Update existing relationship
            $wpdb->update(
                $table_relationships,
                array('relationship_type' => $role),
                array(
                    'school_user_id' => $token_data->school_user_id,
                    'subuser_id' => $user_id
                ),
                array('%s'),
                array('%d', '%d')
            );
        } else {
            // Create new relationship
            $wpdb->insert(
                $table_relationships,
                array(
                    'school_user_id' => $token_data->school_user_id,
                    'subuser_id' => $user_id,
                    'relationship_type' => $role
                ),
                array('%d', '%d', '%s')
            );
        }
        
        // Send confirmation email to corporate account owner (if enabled)
        $this->send_corporate_confirmation_email($user_id, $token_data->school_user_id, $role);
        
        // Clean up pending signup
        delete_user_meta($user_id, 'tbb_pending_signup_token');
        if (session_id()) {
            unset($_SESSION['tbb_pending_signup_token']);
            unset($_SESSION['tbb_pending_signup_school_id']);
            unset($_SESSION['tbb_pending_signup_role']);
        }
        
        $school = get_userdata($token_data->school_user_id);
        
        wp_send_json_success(array(
            'message' => 'Successfully signed up!',
            'school_name' => $school->display_name
        ));
    }
}

// Initialize the plugin
TBB_School_Accounts::get_instance();