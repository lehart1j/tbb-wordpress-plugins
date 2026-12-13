<?php
// Admin page for viewing all tokens
global $wpdb;
$table_tokens = $wpdb->prefix . 'tbb_school_tokens';

// Get active tokens only, grouped by school
$tokens = $wpdb->get_results("
    SELECT * FROM $table_tokens 
    WHERE is_active = 1 
    ORDER BY school_user_id ASC, user_type ASC
");

// Group by school
$schools_with_tokens = array();
foreach ($tokens as $token) {
    if (!isset($schools_with_tokens[$token->school_user_id])) {
        $schools_with_tokens[$token->school_user_id] = array();
    }
    $schools_with_tokens[$token->school_user_id][$token->user_type] = $token;
}

?>
<div class="wrap">
    <h1>
        <?php _e('Active Registration Tokens', 'tbb-school-accounts'); ?>
        <a href="<?php echo admin_url('admin.php?page=tbb-school-accounts'); ?>" class="page-title-action">
            View All Schools
        </a>
    </h1>
    
    <div style="background: #fff; padding: 15px; margin: 20px 0; border-left: 4px solid #2563eb;">
        <p><strong>Active Tokens:</strong> <?php echo count($tokens); ?></p>
        <p>These are currently active registration URLs that schools can share with teachers and parents.</p>
    </div>
    
    <?php if (!empty($schools_with_tokens)): ?>
        <?php foreach ($schools_with_tokens as $school_id => $school_tokens): 
            $school = get_userdata($school_id);
            if (!$school) continue;
        ?>
            <div style="background: #fff; padding: 20px; margin-bottom: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3 style="margin-top: 0; border-bottom: 2px solid #e5e7eb; padding-bottom: 10px;">
                    <?php echo esc_html($school->display_name); ?>
                    <small style="color: #666; font-weight: normal; font-size: 13px;">
                        (User ID: <?php echo $school_id; ?>)
                    </small>
                </h3>
                
                <table class="widefat" style="margin-top: 15px;">
                    <thead>
                        <tr>
                            <th style="width: 100px;">Type</th>
                            <th>Token</th>
                            <th style="width: 150px;">Created</th>
                            <th>Registration URL</th>
                            <th style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (isset($school_tokens['teacher'])): 
                            $token = $school_tokens['teacher'];
                            $url = add_query_arg('token', $token->token, home_url('/school-registration/'));
                        ?>
                            <tr>
                                <td><span class="tbb-badge-teacher">Teacher</span></td>
                                <td>
                                    <code style="font-size: 11px;"><?php echo esc_html(substr($token->token, 0, 30)) . '...'; ?></code>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($token->created_at)); ?></td>
                                <td>
                                    <input type="text" readonly value="<?php echo esc_url($url); ?>" 
                                           style="width: 100%; font-family: monospace; font-size: 11px; padding: 4px;" 
                                           onclick="this.select();">
                                </td>
                                <td>
                                    <a href="<?php echo esc_url($url); ?>" target="_blank" class="button button-small">
                                        Test URL
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                        
                        <?php if (isset($school_tokens['parents'])): 
                            $token = $school_tokens['parents'];
                            $url = add_query_arg('token', $token->token, home_url('/school-registration/'));
                        ?>
                            <tr>
                                <td><span class="tbb-badge-parents">Parent</span></td>
                                <td>
                                    <code style="font-size: 11px;"><?php echo esc_html(substr($token->token, 0, 30)) . '...'; ?></code>
                                </td>
                                <td><?php echo date('M j, Y', strtotime($token->created_at)); ?></td>
                                <td>
                                    <input type="text" readonly value="<?php echo esc_url($url); ?>" 
                                           style="width: 100%; font-family: monospace; font-size: 11px; padding: 4px;" 
                                           onclick="this.select();">
                                </td>
                                <td>
                                    <a href="<?php echo esc_url($url); ?>" target="_blank" class="button button-small">
                                        Test URL
                                    </a>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div style="background: #fff3cd; padding: 30px; text-align: center; border-radius: 8px;">
            <p style="font-size: 16px; color: #666;">No active registration tokens found.</p>
            <p>Schools can generate tokens from their account dashboard.</p>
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

