<?php
/**
 * Admin page - Sub-users detail for a specific school
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$table_relationships = $wpdb->prefix . 'tbb_school_relationships';
$school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : 0;

// Handle delete action
if (isset($_POST['delete_subuser']) && isset($_POST['subuser_id'])) {
    check_admin_referer('tbb_delete_subuser_' . $_POST['subuser_id']);
    
    $subuser_id = intval($_POST['subuser_id']);
    $user = get_userdata($subuser_id);
    
    // Cleanup roles before deletion
    if ($user) {
        // Remove 'school' role if present (should never be there)
        if (in_array('school', $user->roles)) {
            $user->remove_role('school');
        }
        
        // Remove 'teacher' secondary role if present
        if (in_array('teacher', $user->roles)) {
            $user->remove_role('teacher');
            error_log('TBB School Accounts: Removed "teacher" secondary role from user ' . $subuser_id . ' (manually deleted from admin)');
        }
        
        // Remove 'parents' secondary role if present
        if (in_array('parents', $user->roles)) {
            $user->remove_role('parents');
            error_log('TBB School Accounts: Removed "parents" secondary role from user ' . $subuser_id . ' (manually deleted from admin)');
        }
        
        error_log('TBB School Accounts: Cleaned up roles for user ' . $subuser_id . '. Final roles: ' . implode(', ', $user->roles));
    }
    
    // Delete from relationship table
    $wpdb->delete($table_relationships, array('subuser_id' => $subuser_id), array('%d'));
    
    // Remove from MemberPress Corporate
    if (class_exists('MPCA_Corporate_Account')) {
        $corporate_accounts = MPCA_Corporate_Account::get_all_by_user_id($school_id);
        if (!empty($corporate_accounts)) {
            $ca = new MPCA_Corporate_Account($corporate_accounts[0]->id);
            $ca->remove_sub_account_user($subuser_id);
        }
    }
    
    // Optionally delete the WordPress user
    if (isset($_POST['delete_wp_user'])) {
        require_once(ABSPATH . 'wp-admin/includes/user.php');
        wp_delete_user($subuser_id);
    }
    
    echo '<div class="notice notice-success is-dismissible"><p>Sub-user deleted successfully.</p></div>';
}

// Handle role change
if (isset($_POST['change_role']) && isset($_POST['subuser_id']) && isset($_POST['new_role'])) {
    check_admin_referer('tbb_change_role_' . $_POST['subuser_id']);
    
    $subuser_id = intval($_POST['subuser_id']);
    $new_role = sanitize_text_field($_POST['new_role']);
    
    if (in_array($new_role, array('teacher', 'parents'))) {
        // Update WordPress role
        $user = new WP_User($subuser_id);
        
        // CRITICAL: Remove 'school' role if present (should never be there)
        if (in_array('school', $user->roles)) {
            $user->remove_role('school');
        }
        
        // Remove old teacher/parents role if present
        if (in_array('teacher', $user->roles)) {
            $user->remove_role('teacher');
        }
        if (in_array('parents', $user->roles)) {
            $user->remove_role('parents');
        }
        
        // Ensure primary role is 'subscriber'
        if (!in_array('subscriber', $user->roles)) {
            $user->set_role('subscriber');
        }
        
        // Add the new role as SECONDARY role
        $user->add_role($new_role);
        
        // Update in relationship table
        $wpdb->update(
            $table_relationships,
            array('relationship_type' => $new_role),
            array('subuser_id' => $subuser_id),
            array('%s'),
            array('%d')
        );
        
        echo '<div class="notice notice-success is-dismissible"><p>Role updated successfully.</p></div>';
    }
}

// Get school info
$school = get_userdata($school_id);
if (!$school) {
    echo '<div class="wrap"><h1>Error</h1><p>School not found.</p></div>';
    return;
}

// Get all sub-users for this school
$subusers = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $table_relationships WHERE school_user_id = %d ORDER BY created_at DESC",
    $school_id
));

// Get corporate account info
$ca_info = null;
if (class_exists('MPCA_Corporate_Account')) {
    $corporate_accounts = MPCA_Corporate_Account::get_all_by_user_id($school_id);
    if (!empty($corporate_accounts)) {
        $ca_info = new MPCA_Corporate_Account($corporate_accounts[0]->id);
    }
}

?>
<div class="wrap">
    <h1>
        <a href="<?php echo admin_url('admin.php?page=tbb-school-accounts'); ?>" class="page-title-action">
            ← Back to All Schools
        </a>
        Sub-Users for <?php echo esc_html($school->display_name); ?>
    </h1>
    
    <div style="background: #fff; padding: 20px; margin: 20px 0; border-left: 4px solid #2563eb;">
        <h3 style="margin-top: 0;">School Information</h3>
        <table style="width: 100%; max-width: 600px;">
            <tr>
                <td style="padding: 8px 0;"><strong>User ID:</strong></td>
                <td><?php echo $school_id; ?></td>
            </tr>
            <tr>
                <td style="padding: 8px 0;"><strong>Name:</strong></td>
                <td><?php echo esc_html($school->display_name); ?></td>
            </tr>
            <tr>
                <td style="padding: 8px 0;"><strong>Email:</strong></td>
                <td><?php echo esc_html($school->user_email); ?></td>
            </tr>
            <?php if ($ca_info): ?>
                <tr>
                    <td style="padding: 8px 0;"><strong>Corporate Account ID:</strong></td>
                    <td><?php echo $ca_info->id; ?></td>
                </tr>
                <tr>
                    <td style="padding: 8px 0;"><strong>Sub-Accounts Used:</strong></td>
                    <td>
                        <strong style="font-size: 16px;">
                            <?php echo $ca_info->num_sub_accounts_used(); ?> / 
                            <?php echo $ca_info->num_sub_accounts == 2147483647 ? '∞' : $ca_info->num_sub_accounts; ?>
                        </strong>
                    </td>
                </tr>
                <tr>
                    <td style="padding: 8px 0;"><strong>Status:</strong></td>
                    <td>
                        <?php if ($ca_info->is_enabled()): ?>
                            <span style="color: #00a32a; font-weight: 600;">✓ Active</span>
                        <?php else: ?>
                            <span style="color: #dc2626; font-weight: 600;">✗ Disabled</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endif; ?>
        </table>
    </div>
    
    <h2>Sub-Users (<?php echo count($subusers); ?>)</h2>
    
    <?php if (!empty($subusers)): ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th style="width: 120px; text-align: center;">Role</th>
                    <th style="width: 150px;">Registered</th>
                    <th style="width: 120px; text-align: center;">Login Activity</th>
                    <th style="width: 100px; text-align: center;">Status</th>
                    <th style="width: 280px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subusers as $relationship) : 
                    $user = get_userdata($relationship->subuser_id);
                    if (!$user) continue;
                    
                    // Check if user has active MemberPress transaction
                    $has_access = false;
                    if (class_exists('MeprUser')) {
                        $mepr_user = new MeprUser($user->ID);
                        $has_access = $mepr_user->is_active();
                    }
                    
                    // Get login count
                    $login_count = 0;
                    if ( class_exists( 'TBB_Login_Activity_Tracker' ) ) {
                        $subuser_stats = TBB_Login_Activity_Tracker::instance()->get_user_stats( $user->ID );
                        $login_count   = isset( $subuser_stats['total_logins'] ) ? (int) $subuser_stats['total_logins'] : 0;
                    }
                ?>
                    <tr>
                        <td><?php echo $user->ID; ?></td>
                        <td>
                            <strong><?php echo esc_html($user->display_name); ?></strong>
                            <br>
                            <small style="color: #666;">
                                Username: <?php echo esc_html($user->user_login); ?>
                            </small>
                        </td>
                        <td><?php echo esc_html($user->user_email); ?></td>
                        <td style="text-align: center;">
                            <span class="tbb-badge-<?php echo esc_attr($relationship->relationship_type); ?>">
                                <?php echo $relationship->relationship_type === 'teacher' ? 'Teacher' : 'Parent'; ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('M j, Y', strtotime($relationship->created_at)); ?>
                            <br>
                            <small style="color: #666;">
                                <?php echo human_time_diff(strtotime($relationship->created_at), current_time('timestamp')); ?> ago
                            </small>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($login_count > 0): ?>
                                <a href="<?php echo admin_url('admin.php?page=tbb-school-accounts&school_id=' . $school_id . '&action=view_activity&user_id=' . $user->ID); ?>" 
                                   class="button button-primary">
                                    📊 <?php echo $login_count; ?> Login<?php echo $login_count != 1 ? 's' : ''; ?>
                                </a>
                            <?php else: ?>
                                <em style="color: #999;">No logins yet</em>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($has_access): ?>
                                <span style="color: #00a32a; font-weight: 600;">✓ Active</span>
                            <?php else: ?>
                                <span style="color: #dc2626; font-weight: 600;">✗ Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <!-- Change Role -->
                            <form method="post" style="display: inline-block; margin-right: 5px;">
                                <?php wp_nonce_field('tbb_change_role_' . $user->ID); ?>
                                <input type="hidden" name="subuser_id" value="<?php echo $user->ID; ?>">
                                <input type="hidden" name="change_role" value="1">
                                <select name="new_role" style="font-size: 11px; padding: 2px 4px;">
                                    <option value="teacher" <?php selected($relationship->relationship_type, 'teacher'); ?>>Teacher</option>
                                    <option value="parents" <?php selected($relationship->relationship_type, 'parents'); ?>>Parent</option>
                                </select>
                                <button type="submit" class="button button-small">
                                    Change Role
                                </button>
                            </form>
                            
                            <!-- Delete -->
                            <form method="post" style="display: inline-block;" 
                                  onsubmit="return confirm('Delete <?php echo esc_js($user->display_name); ?>?\n\nThis will:\n- Remove from sub-accounts\n- Remove MemberPress access\n- Optionally delete WordPress user');">
                                <?php wp_nonce_field('tbb_delete_subuser_' . $user->ID); ?>
                                <input type="hidden" name="subuser_id" value="<?php echo $user->ID; ?>">
                                <input type="hidden" name="delete_subuser" value="1">
                                <label style="font-size: 11px; margin-right: 5px;">
                                    <input type="checkbox" name="delete_wp_user" value="1">
                                    Delete WP user
                                </label>
                                <button type="submit" class="button button-small" style="background: #dc2626; color: #fff; border-color: #dc2626;">
                                    🗑 Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div style="background: #f0f9ff; padding: 30px; text-align: center; border-radius: 8px;">
            <p style="font-size: 16px; color: #666;">No sub-users found for this school.</p>
            <p>Sub-users will appear here when they register via the school's registration URLs.</p>
        </div>
    <?php endif; ?>
    
    <div style="margin-top: 30px; padding: 20px; background: #f9f9f9; border-radius: 8px;">
        <h3>Registration URLs for This School</h3>
        <?php
        // Get active tokens
        $table_tokens = $wpdb->prefix . 'tbb_school_tokens';
        $teacher_token = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_tokens WHERE school_user_id = %d AND user_type = 'teacher' AND is_active = 1",
            $school_id
        ));
        $parent_token = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_tokens WHERE school_user_id = %d AND user_type = 'parents' AND is_active = 1",
            $school_id
        ));
        ?>
        
        <table class="widefat" style="margin-top: 15px;">
            <tr>
                <th style="width: 150px;">Teacher URL:</th>
                <td>
                    <?php if ($teacher_token): ?>
                        <input type="text" readonly value="<?php echo esc_url(add_query_arg('token', $teacher_token->token, home_url('/school-registration/'))); ?>" 
                               style="width: 100%; font-family: monospace; font-size: 12px; padding: 5px;" 
                               onclick="this.select();">
                    <?php else: ?>
                        <em>No active token</em>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Parent URL:</th>
                <td>
                    <?php if ($parent_token): ?>
                        <input type="text" readonly value="<?php echo esc_url(add_query_arg('token', $parent_token->token, home_url('/school-registration/'))); ?>" 
                               style="width: 100%; font-family: monospace; font-size: 12px; padding: 5px;" 
                               onclick="this.select();">
                    <?php else: ?>
                        <em>No active token</em>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        <p style="margin-top: 10px;">
            <small style="color: #666;">
                School owners can generate and regenerate these URLs from their account dashboard.
            </small>
        </p>
    </div>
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

