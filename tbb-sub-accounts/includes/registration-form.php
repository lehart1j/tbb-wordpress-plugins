<?php
/**
 * Sub-User Registration Form
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Get token from URL
$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';

if (empty($token)) {
    echo '<div class="tbb-error">Invalid registration link. Please contact your school for a valid registration link.</div>';
    return;
}

// Validate token
global $wpdb;
$table_tokens = $wpdb->prefix . 'tbb_school_tokens';
$token_data = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM $table_tokens WHERE token = %s AND is_active = 1",
    $token
));

if (!$token_data) {
    echo '<div class="tbb-error">This registration link has expired or is invalid. Please contact your school for a new link.</div>';
    return;
}

// Get school information
$school = get_userdata($token_data->school_user_id);
$account_type = ($token_data->user_type === 'teacher') ? 'Teacher' : 'Parent';

// Check if user is already logged in
$is_logged_in = is_user_logged_in();
$current_user_id = $is_logged_in ? get_current_user_id() : 0;

// Check if user is already signed up to this school with an ACTIVE sub-account
$already_signed_up = false;
$has_active_subaccount = false;
if ($is_logged_in) {
    global $wpdb;
    
    // First check if relationship exists
    $existing_relationship = $wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM {$wpdb->prefix}tbb_school_relationships 
        WHERE school_user_id = %d AND subuser_id = %d",
        $token_data->school_user_id,
        $current_user_id
    ));
    
    if ($existing_relationship > 0) {
        // Check if user has an ACTIVE sub-account transaction
        if (class_exists('MeprDb')) {
            $mepr_db = new MeprDb();
            $active_txn = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$mepr_db->transactions} 
                WHERE user_id = %d 
                AND txn_type = 'sub_account' 
                AND status = 'complete' 
                AND (expires_at IS NULL OR expires_at = '' OR expires_at >= %s)",
                $current_user_id,
                current_time('mysql', 1)
            ));
            
            // Only consider them "already signed up" if they have an active transaction
            $has_active_subaccount = (intval($active_txn) > 0);
            $already_signed_up = $has_active_subaccount;
        } else {
            // If MeprDb not available, fall back to relationship check
            $already_signed_up = true;
        }
    }
}

?>

<div class="tbb-registration-form-container">
    <div class="tbb-registration-header">
        <h2><?php echo $is_logged_in ? 'Sign Up to ' . esc_html($school->display_name) : 'Create Your ' . esc_html($account_type) . ' Account'; ?></h2>
        <p>You've been invited by <strong><?php echo esc_html($school->display_name); ?></strong><?php echo $is_logged_in ? ' to sign up as a ' . strtolower($account_type) . '.' : ' to create an account.'; ?></p>
    </div>
    
    <?php if ($is_logged_in && !$already_signed_up): ?>
        <!-- Logged in user - show signup button -->
        <div class="tbb-logged-in-signup">
            <p style="text-align: center; margin: 30px 0;">You're logged in as <strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong></p>
            <button id="tbb-complete-signup-btn" 
                    class="tbb-submit-btn" 
                    style="width: 100%;"
                    data-token="<?php echo esc_attr($token); ?>"
                    data-nonce="<?php echo esc_attr(wp_create_nonce('tbb_school_accounts_nonce')); ?>"
                    data-ajax-url="<?php echo esc_attr(admin_url('admin-ajax.php')); ?>">
                Sign Up to <?php echo esc_html($school->display_name); ?>
            </button>
        </div>
    <?php elseif ($is_logged_in && $already_signed_up): ?>
        <!-- Already signed up -->
        <div class="tbb-already-signed-up">
            <p style="text-align: center; padding: 20px; background: #d1fae5; border-radius: 4px; color: #065f46;">
                ✓ You're already signed up to <?php echo esc_html($school->display_name); ?> as a <?php echo strtolower($account_type); ?>.
            </p>
        </div>
    <?php else: ?>
        <!-- Not logged in - show registration form -->
        <form method="post" action="" class="tbb-registration-form">
        <?php wp_nonce_field('tbb_subuser_registration'); ?>
        <input type="hidden" name="token" value="<?php echo esc_attr($token); ?>">
        <input type="hidden" name="role" value="<?php echo esc_attr($token_data->user_type); ?>">
        <input type="hidden" name="tbb_register_subuser" value="1">
        
        <div class="tbb-form-row">
            <div class="tbb-form-group">
                <label for="first_name">First Name <span class="required">*</span></label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            
            <div class="tbb-form-group">
                <label for="last_name">Last Name <span class="required">*</span></label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
        </div>
        
        <div class="tbb-form-group">
            <label for="email">Email Address <span class="required">*</span></label>
            <input type="email" id="email" name="email" required>
            <small>This will be your username for logging in</small>
            <div id="tbb-email-exists-message" class="tbb-email-exists-message" style="display: none; margin-top: 10px; padding: 12px; background: #fef3c7; border-left: 4px solid #f59e0b; border-radius: 4px;"></div>
        </div>
        
        <div class="tbb-form-row">
            <div class="tbb-form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" id="password" name="password" required minlength="8">
                <small>Minimum 8 characters</small>
            </div>
            
            <div class="tbb-form-group">
                <label for="password_confirm">Confirm Password <span class="required">*</span></label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>
        </div>
        
        <div class="tbb-form-group">
            <label>
                <input type="checkbox" name="agree_terms" required>
                I agree to the <a href="<?php echo home_url('/terms/'); ?>" target="_blank">Terms and Conditions</a>
            </label>
        </div>
        
        <div class="tbb-form-actions">
            <button type="submit" class="tbb-submit-btn">Create Account</button>
        </div>
        
        <div class="tbb-form-footer">
            <p>Already have an account? <a href="<?php echo esc_url(add_query_arg(array('token' => $token, 'redirect_to' => urlencode(add_query_arg('token', $token, get_permalink()))), wp_login_url())); ?>">Log in here</a> to sign up to <?php echo esc_html($school->display_name); ?></p>
        </div>
    </form>
    <?php endif; ?>
</div>

<style>
.tbb-registration-form-container {
    max-width: 600px;
    margin: 40px auto;
    padding: 40px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.tbb-registration-header {
    text-align: center;
    margin-bottom: 30px;
}

.tbb-registration-header h2 {
    margin: 0 0 10px;
    color: #1e40af;
}

.tbb-registration-form {
    margin-top: 30px;
}

.tbb-form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}

.tbb-form-group {
    margin-bottom: 20px;
}

.tbb-form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.tbb-form-group input[type="text"],
.tbb-form-group input[type="email"],
.tbb-form-group input[type="password"] {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 15px;
    transition: border-color 0.3s;
}

.tbb-form-group input:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

.tbb-form-group small {
    display: block;
    margin-top: 5px;
    font-size: 13px;
    color: #666;
}

.required {
    color: #dc2626;
}

.tbb-form-actions {
    margin-top: 30px;
}

.tbb-submit-btn {
    width: 100%;
    padding: 14px;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 4px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.3s;
}

.tbb-submit-btn:hover {
    background: #1d4ed8;
}

.tbb-form-footer {
    text-align: center;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.tbb-error {
    max-width: 600px;
    margin: 40px auto;
    padding: 20px;
    background: #fee2e2;
    border: 1px solid #dc2626;
    border-radius: 4px;
    color: #7f1d1d;
}

.tbb-email-exists-message {
    font-size: 14px;
    color: #92400e;
}

.tbb-email-exists-message a {
    color: #2563eb;
    font-weight: 600;
    text-decoration: underline;
}

@media (max-width: 768px) {
    .tbb-form-row {
        grid-template-columns: 1fr;
    }
    
    .tbb-registration-form-container {
        padding: 20px;
    }
}
</style>

<script>
jQuery(document).ready(function($) {
    var emailCheckTimeout;
    var ajaxUrl = '<?php echo esc_js(admin_url('admin-ajax.php')); ?>';
    var nonce = '<?php echo esc_js(wp_create_nonce('tbb_school_accounts_nonce')); ?>';
    var token = '<?php echo esc_js($token); ?>';
    
    // Check email on blur
    $('#email').on('blur', function() {
        var email = $(this).val();
        var $message = $('#tbb-email-exists-message');
        
        if (!email || email.length < 3) {
            $message.hide();
            return;
        }
        
        // Clear previous timeout
        clearTimeout(emailCheckTimeout);
        
        // Debounce the check
        emailCheckTimeout = setTimeout(function() {
            $.ajax({
                url: ajaxUrl,
                type: 'POST',
                data: {
                    action: 'tbb_check_email_exists',
                    nonce: nonce,
                    email: email,
                    token: token
                },
                success: function(response) {
                    if (response.success && response.data.exists) {
                        $message.html(response.data.message).show();
                    } else {
                        $message.hide();
                    }
                },
                error: function() {
                    // Silently fail - don't show error for email check
                    $message.hide();
                }
            });
        }, 500);
    });
    
    // Hide message when email is changed
    $('#email').on('input', function() {
        $('#tbb-email-exists-message').hide();
    });
    
    // Handle signup button click for logged-in users
    $('#tbb-complete-signup-btn').on('click', function() {
        var $btn = $(this);
        var token = $btn.data('token');
        var nonce = $btn.data('nonce');
        var ajaxUrl = $btn.data('ajax-url');
        
        $btn.prop('disabled', true).text('Signing up...');
        
        $.ajax({
            url: ajaxUrl,
            type: 'POST',
            data: {
                action: 'tbb_complete_signup',
                nonce: nonce,
                token: token
            },
            success: function(response) {
                if (response.success) {
                    $btn.text('✓ Signed Up!').css('background', '#10b981');
                    setTimeout(function() {
                        window.location.href = 'https://thebehaviourbank.com/welcome';
                    }, 5000);
                } else {
                    alert('Error: ' + (response.data || 'Failed to complete signup'));
                    $btn.prop('disabled', false).text('Sign Up to <?php echo esc_js($school->display_name); ?>');
                }
            },
            error: function() {
                alert('Error completing signup. Please try again.');
                $btn.prop('disabled', false).text('Sign Up to <?php echo esc_js($school->display_name); ?>');
            }
        });
    });
    
    $('.tbb-registration-form').on('submit', function(e) {
        var password = $('#password').val();
        var confirm = $('#password_confirm').val();
        
        if (password !== confirm) {
            e.preventDefault();
            alert('Passwords do not match!');
            return false;
        }
        
        if (password.length < 8) {
            e.preventDefault();
            alert('Password must be at least 8 characters long!');
            return false;
        }
    });
});
</script>

