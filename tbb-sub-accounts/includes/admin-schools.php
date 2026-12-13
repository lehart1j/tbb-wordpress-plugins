<?php
// Admin page for managing schools
global $wpdb;
$table_relationships = $wpdb->prefix . 'tbb_school_relationships';

// Check if viewing user activity
if (isset($_GET['action']) && $_GET['action'] === 'view_activity' && isset($_GET['user_id'])) {
    include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/admin-user-activity.php';
    return;
}

// Check if viewing a specific school's sub-users
$viewing_school = isset($_GET['school_id']) ? intval($_GET['school_id']) : 0;

if ($viewing_school) {
    // Show sub-users for this school
    include TBB_SCHOOL_ACCOUNTS_PATH . 'includes/admin-subusers-detail.php';
    return;
}

// Get all schools - these are users who OWN a MemberPress Corporate account
$school_data = array();

if (class_exists('MPCA_Corporate_Account')) {
    // Get all corporate accounts
    $all_corporate_accounts = MPCA_Corporate_Account::get_all();
    
    // Build data with corporate account info
    foreach ($all_corporate_accounts as $ca_data) {
        $user = get_userdata($ca_data->user_id);
        if (!$user) continue;
        
        // Convert to proper object to get methods
        $ca_obj = new MPCA_Corporate_Account($ca_data->id);
        
        $school_data[] = array(
            'user_id' => $user->ID,
            'ca_id' => $ca_data->id,
            'name' => $user->display_name,
            'email' => $user->user_email,
            'limit' => $ca_obj->num_sub_accounts,
            'used' => $ca_obj->num_sub_accounts_used(),
            'user' => $user,
            'ca' => $ca_obj
        );
    }
}

?>
<div class="wrap">
    <h1>
        <?php _e('Corporate Accounts Management', 'tbb-school-accounts'); ?>
        <a href="<?php echo admin_url('admin.php?page=tbb-school-debug'); ?>" class="page-title-action">
            Debug Info
        </a>
    </h1>
    
    <?php if (!empty($school_data)): ?>
        <div style="background: #fff; padding: 20px; margin: 20px 0; border-left: 4px solid #00a32a;">
            <p><strong>✓ Found <?php echo count($school_data); ?> Corporate Account(s)</strong></p>
            <p>These are users who own MemberPress Corporate memberships and can have sub-accounts.</p>
        </div>
    <?php endif; ?>
    
    <table class="wp-list-table widefat fixed striped">
        <thead>
            <tr>
                <th style="width: 60px;">ID</th>
                <th>School Name</th>
                <th>Email</th>
                <th style="width: 100px; text-align: center;">Teachers</th>
                <th style="width: 100px; text-align: center;">Parents</th>
                <th style="width: 120px; text-align: center;">Total / Limit</th>
                <th style="width: 100px; text-align: center;">Status</th>
                <th style="width: 200px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($school_data)): ?>
                <?php foreach ($school_data as $school) : 
                    $teacher_count = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM $table_relationships WHERE school_user_id = %d AND relationship_type = 'teacher'",
                        $school['user_id']
                    ));
                    $parent_count = $wpdb->get_var($wpdb->prepare(
                        "SELECT COUNT(*) FROM $table_relationships WHERE school_user_id = %d AND relationship_type = 'parents'",
                        $school['user_id']
                    ));
                    
                    $total = intval($teacher_count) + intval($parent_count);
                    $limit = $school['limit'];
                    $percentage = $limit > 0 ? ($total / $limit) * 100 : 0;
                    $status_color = $percentage > 90 ? '#dc2626' : ($percentage > 70 ? '#f59e0b' : '#00a32a');
                ?>
                    <tr>
                        <td><?php echo $school['user_id']; ?></td>
                        <td>
                            <strong style="font-size: 14px;"><?php echo esc_html($school['name']); ?></strong>
                            <?php if ($school['ca']->is_disabled()): ?>
                                <span style="color: #dc2626; font-size: 11px; margin-left: 8px;">● Disabled</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo esc_html($school['email']); ?></td>
                        <td style="text-align: center;">
                            <span class="tbb-badge-teacher"><?php echo intval($teacher_count); ?></span>
                        </td>
                        <td style="text-align: center;">
                            <span class="tbb-badge-parents"><?php echo intval($parent_count); ?></span>
                        </td>
                        <td style="text-align: center;">
                            <strong style="color: <?php echo $status_color; ?>; font-size: 15px;">
                                <?php echo $total; ?> / <?php echo $limit == 2147483647 ? '∞' : $limit; ?>
                            </strong>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($school['ca']->is_enabled()): ?>
                                <span style="color: #00a32a; font-weight: 600;">✓ Active</span>
                            <?php else: ?>
                                <span style="color: #dc2626; font-weight: 600;">✗ Disabled</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?php echo admin_url('admin.php?page=tbb-school-accounts&school_id=' . $school['user_id']); ?>" 
                               class="button button-primary">
                                View Sub-Users
                            </a>
                            <a href="<?php echo admin_url('user-edit.php?user_id=' . $school['user_id']); ?>" 
                               class="button">
                                Edit User
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 40px;">
                        <p style="font-size: 16px; color: #666;">No corporate accounts found.</p>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
    
    <?php if (empty($school_data)): ?>
        <div style="background: #fff3cd; border: 1px solid #ffc107; padding: 20px; margin-top: 20px; border-radius: 4px;">
            <h3 style="margin-top: 0; color: #856404;">⚠️ No Corporate Accounts Found</h3>
            <p><strong>This means:</strong></p>
            <ul>
                <li>No users currently own a MemberPress Corporate account</li>
                <li>OR MemberPress Corporate is not active</li>
            </ul>
            <p><strong>To fix this:</strong></p>
            <ol>
                <li>Make sure MemberPress Corporate is installed and activated</li>
                <li>Create a corporate membership product in MemberPress</li>
                <li>Have users purchase a corporate membership</li>
                <li>Those users will then appear here as "schools"</li>
            </ol>
            <p><strong>Debug Info:</strong></p>
            <p>MPCA_Corporate_Account class: <?php echo class_exists('MPCA_Corporate_Account') ? '<span style="color: green;">✓ Found</span>' : '<span style="color: red;">✗ Not Found</span>'; ?></p>
        </div>
    <?php endif; ?>
</div>

