<?php
/**
 * Admin page - Detailed User Activity Log
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$user_id = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$school_id = isset($_GET['school_id']) ? intval($_GET['school_id']) : 0;

if (!$user_id) {
    echo '<div class="wrap"><h1>Error</h1><p>No user specified.</p></div>';
    return;
}

$user = get_userdata($user_id);
if (!$user) {
    echo '<div class="wrap"><h1>Error</h1><p>User not found.</p></div>';
    return;
}

// Get school info if provided
$school = $school_id ? get_userdata($school_id) : null;

if ( ! class_exists( 'TBB_Login_Activity_Tracker' ) ) {
    echo '<div class="wrap"><h1>Error</h1><p>The login activity tracker plugin is not active. Please enable the TBB Login Activity Tracker plugin.</p></div>';
    return;
}

$tracker = TBB_Login_Activity_Tracker::instance();
$login_history = $tracker->get_user_sessions(
    $user_id,
    array(
        'limit'  => 100,
        'offset' => 0,
        'order'  => 'DESC',
    )
);
$stats = $tracker->get_user_stats($user_id);
$pageview_counts = $tracker->get_session_pageview_counts(wp_list_pluck($login_history, 'id'));

$unique_ips = array();
foreach ($login_history as $session) {
    if (!empty($session->ip_address) && !in_array($session->ip_address, $unique_ips, true)) {
        $unique_ips[] = $session->ip_address;
    }
}

// Helper function to format duration
if (!function_exists('tbb_login_tracker_format_duration')) {
    function tbb_login_tracker_format_duration($seconds) {
        $seconds = (int) $seconds;
        if ($seconds <= 0) {
            return '0s';
        }
        if ($seconds < 60) {
            return $seconds . 's';
        }
        if ($seconds < 3600) {
            $minutes = floor($seconds / 60);
            $remaining = $seconds % 60;
            return $minutes . 'm ' . $remaining . 's';
        }
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        return $hours . 'h ' . $minutes . 'm';
    }
}

// Helper function to parse user agent
function parse_user_agent($ua) {
    if (empty($ua)) return 'Unknown';
    
    // Simple browser detection
    if (stripos($ua, 'Chrome') !== false && stripos($ua, 'Edg') === false) {
        $browser = 'Chrome';
    } elseif (stripos($ua, 'Firefox') !== false) {
        $browser = 'Firefox';
    } elseif (stripos($ua, 'Safari') !== false && stripos($ua, 'Chrome') === false) {
        $browser = 'Safari';
    } elseif (stripos($ua, 'Edg') !== false) {
        $browser = 'Edge';
    } elseif (stripos($ua, 'MSIE') !== false || stripos($ua, 'Trident') !== false) {
        $browser = 'IE';
    } else {
        $browser = 'Other';
    }
    
    // Device detection
    if (stripos($ua, 'Mobile') !== false || stripos($ua, 'Android') !== false) {
        $device = '📱 Mobile';
    } elseif (stripos($ua, 'Tablet') !== false || stripos($ua, 'iPad') !== false) {
        $device = '📱 Tablet';
    } else {
        $device = '💻 Desktop';
    }
    
    return $device . ' • ' . $browser;
}

?>
<div class="wrap">
    <h1>
        <a href="<?php echo admin_url('admin.php?page=tbb-school-accounts' . ($school_id ? '&school_id=' . $school_id : '')); ?>" class="page-title-action">
            ← Back to <?php echo $school ? 'Sub-Users' : 'Schools'; ?>
        </a>
        Activity Log: <?php echo esc_html($user->display_name); ?>
    </h1>
    
    <!-- User Info Card -->
    <div style="background: #fff; padding: 20px; margin: 20px 0; border-left: 4px solid #2563eb; border-radius: 4px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
            <div>
                <h3 style="margin: 0 0 10px 0;">User Information</h3>
                <p style="margin: 5px 0;"><strong>Name:</strong> <?php echo esc_html($user->display_name); ?></p>
                <p style="margin: 5px 0;"><strong>Email:</strong> <?php echo esc_html($user->user_email); ?></p>
                <p style="margin: 5px 0;"><strong>Username:</strong> <?php echo esc_html($user->user_login); ?></p>
                <p style="margin: 5px 0;"><strong>Role:</strong> 
                    <?php 
                    $role = in_array('teacher', $user->roles) ? 'Teacher' : (in_array('parents', $user->roles) ? 'Parent' : implode(', ', $user->roles));
                    echo '<span class="tbb-badge-' . (in_array('teacher', $user->roles) ? 'teacher' : 'parents') . '">' . esc_html($role) . '</span>';
                    ?>
                </p>
                <?php if ($school): ?>
                    <p style="margin: 5px 0;"><strong>School:</strong> <?php echo esc_html($school->display_name); ?></p>
                <?php endif; ?>
            </div>
            
            <div>
                <h3 style="margin: 0 0 10px 0;">Activity Statistics</h3>
                <p style="margin: 5px 0;">
                    <strong>Total Logins:</strong> 
                    <span style="font-size: 18px; color: #2563eb; font-weight: 600;"><?php echo esc_html( number_format_i18n( $stats['total_logins'] ) ); ?></span>
                </p>
                <p style="margin: 5px 0;">
                    <strong>Sessions with Logout:</strong> <?php echo esc_html( number_format_i18n( $stats['sessions_with_time'] ) ); ?>
                </p>
                <p style="margin: 5px 0;">
                    <strong>Average Session:</strong> <?php echo esc_html( tbb_login_tracker_format_duration( $stats['average_duration'] ) ); ?>
                </p>
                <p style="margin: 5px 0;">
                    <strong>Total Time:</strong> <?php echo esc_html( tbb_login_tracker_format_duration( $stats['total_duration'] ) ); ?>
                </p>
                <p style="margin: 5px 0;">
                    <strong>Unique IPs:</strong> <?php echo count($unique_ips); ?>
                </p>
            </div>
            
            <div>
                <h3 style="margin: 0 0 10px 0;">Recent Activity</h3>
                <?php if (!empty($login_history)): 
                    $latest = $login_history[0];
                ?>
                    <p style="margin: 5px 0;">
                        <strong>Last Login:</strong><br>
                        <?php echo date('M j, Y \a\t g:i A', strtotime($latest->login_time)); ?>
                        <br>
                        <small style="color: #666;">
                            <?php echo human_time_diff(strtotime($latest->login_time), current_time('timestamp')); ?> ago
                        </small>
                    </p>
                    <p style="margin: 5px 0;">
                        <strong>Last IP:</strong> <code><?php echo esc_html($latest->ip_address); ?></code>
                    </p>
                    <?php if (!empty($latest->logout_time)): ?>
                        <p style="margin: 5px 0;">
                            <strong>Last Session:</strong> <?php echo esc_html( tbb_login_tracker_format_duration( $latest->session_duration ) ); ?>
                        </p>
                    <?php else: ?>
                        <p style="margin: 5px 0;">
                            <strong>Status:</strong> <span style="color: #00a32a;">● Currently Logged In</span>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Login History Table -->
    <h2>Login History (Last 100 Sessions)</h2>
    
    <?php if (!empty($login_history)): ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th style="width: 50px;">#</th>
                    <th style="width: 180px;">Login Time</th>
                    <th style="width: 180px;">Logout Time</th>
                    <th style="width: 100px; text-align: center;">Duration</th>
                    <th style="width: 140px;">IP Address</th>
                    <th>Device / Browser</th>
                    <th style="width: 80px; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $counter = 1;
                foreach ($login_history as $session) :
                    $is_active        = empty($session->logout_time);
                    $device_info      = isset($session->user_agent) ? parse_user_agent($session->user_agent) : 'Unknown';
                    $login_timestamp  = strtotime($session->login_time);
                    $logout_timestamp = $session->logout_time ? strtotime($session->logout_time) : null;
                    $duration_seconds = $session->session_duration ? (int) $session->session_duration : 0;

                    if ($is_active && $login_timestamp) {
                        $duration_seconds = time() - $login_timestamp;
                    }
                ?>
                    <tr>
                        <td><?php echo $counter++; ?></td>
                        <td>
                            <strong><?php echo date('M j, Y', $login_timestamp); ?></strong>
                            <br>
                            <small style="color: #666;">
                                <?php echo date('g:i:s A', $login_timestamp); ?>
                            </small>
                        </td>
                        <td>
                            <?php if ($is_active): ?>
                                <em style="color: #666;">Still logged in</em>
                            <?php else: ?>
                                <strong><?php echo date('M j, Y', $logout_timestamp); ?></strong>
                                <br>
                                <small style="color: #666;">
                                    <?php echo date('g:i:s A', $logout_timestamp); ?>
                                </small>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($duration_seconds > 0): ?>
                                <strong style="color: #2563eb; font-size: 14px;">
                                    <?php echo esc_html( tbb_login_tracker_format_duration( $duration_seconds ) ); ?>
                                </strong>
                            <?php elseif ($is_active): ?>
                                <span style="color: #00a32a;">
                                    <?php echo esc_html( tbb_login_tracker_format_duration( max( 0, time() - $login_timestamp ) ) ); ?>
                                </span>
                            <?php else: ?>
                                <em style="color: #999;">N/A</em>
                            <?php endif; ?>
                        </td>
                        <td>
                            <code style="font-size: 12px;"><?php echo esc_html($session->ip_address); ?></code>
                        </td>
                        <td>
                            <?php echo esc_html($device_info); ?>
                        </td>
                        <td style="text-align: center;">
                            <?php if ($is_active): ?>
                                <span style="display: inline-block; width: 8px; height: 8px; background: #00a32a; border-radius: 50%; animation: pulse 2s infinite;" title="Currently logged in"></span>
                            <?php else: ?>
                                <span style="display: inline-block; width: 8px; height: 8px; background: #666; border-radius: 50%;" title="Logged out"></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div style="margin-top: 20px; padding: 15px; background: #f0f9ff; border-radius: 4px;">
            <p style="margin: 5px 0;"><strong>Note:</strong></p>
            <ul style="margin: 10px 0; padding-left: 25px;">
                <li>Duration is only calculated for sessions where the user explicitly logged out</li>
                <li>Active sessions show current duration (updates on page refresh)</li>
                <li>IP addresses may show proxy/CDN IPs rather than actual user IPs</li>
                <li>Showing last 100 sessions</li>
            </ul>
        </div>
        
    <?php else: ?>
        <div style="background: #f0f9ff; padding: 30px; text-align: center; border-radius: 8px;">
            <p style="font-size: 16px; color: #666;">No login history found for this user.</p>
        </div>
    <?php endif; ?>
</div>

<style>
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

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

