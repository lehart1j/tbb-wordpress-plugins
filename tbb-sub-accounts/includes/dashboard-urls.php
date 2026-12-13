<?php
/**
 * School Dashboard - Registration URLs
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$table_tokens = $wpdb->prefix . 'tbb_school_tokens';

// Get active tokens for this school
$teacher_token = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM $table_tokens WHERE school_user_id = %d AND user_type = 'teacher' AND is_active = 1",
    $school_id
));

$parent_token = $wpdb->get_row($wpdb->prepare(
    "SELECT * FROM $table_tokens WHERE school_user_id = %d AND user_type = 'parents' AND is_active = 1",
    $school_id
));

?>

<div class="tbb-school-registration-urls">
    <h2>Registration Links for Your School</h2>
    <p>Share these unique links with teachers and parents to allow them to create their accounts.</p>
    
    <div class="tbb-url-section">
        <h3>Teacher Registration Link</h3>
        <?php if ($teacher_token) : 
            $teacher_url = add_query_arg('token', $teacher_token->token, home_url('/school-registration/'));
        ?>
            <div class="tbb-url-box">
                <input type="text" readonly value="<?php echo esc_url($teacher_url); ?>" id="teacher-url" class="tbb-url-input">
                <button class="tbb-copy-btn" data-target="teacher-url">Copy</button>
            </div>
            <p class="tbb-url-info">Created: <?php echo date('F j, Y', strtotime($teacher_token->created_at)); ?></p>
            <button class="tbb-regenerate-btn" data-school-id="<?php echo $school_id; ?>" data-type="teacher">
                Regenerate Link
            </button>
        <?php else : ?>
            <p>No active teacher registration link.</p>
            <button class="tbb-generate-btn" data-school-id="<?php echo $school_id; ?>" data-type="teacher">
                Generate Teacher Link
            </button>
        <?php endif; ?>
    </div>
    
    <div class="tbb-url-section">
        <h3>Parent Registration Link</h3>
        <?php if ($parent_token) : 
            $parent_url = add_query_arg('token', $parent_token->token, home_url('/school-registration/'));
        ?>
            <div class="tbb-url-box">
                <input type="text" readonly value="<?php echo esc_url($parent_url); ?>" id="parent-url" class="tbb-url-input">
                <button class="tbb-copy-btn" data-target="parent-url">Copy</button>
            </div>
            <p class="tbb-url-info">Created: <?php echo date('F j, Y', strtotime($parent_token->created_at)); ?></p>
            <button class="tbb-regenerate-btn" data-school-id="<?php echo $school_id; ?>" data-type="parents">
                Regenerate Link
            </button>
        <?php else : ?>
            <p>No active parent registration link.</p>
            <button class="tbb-generate-btn" data-school-id="<?php echo $school_id; ?>" data-type="parents">
                Generate Parent Link
            </button>
        <?php endif; ?>
    </div>
    
    <div class="tbb-instructions">
        <h4>How to use these links:</h4>
        <ol>
            <li>Copy the link for the type of account (Teacher or Parent)</li>
            <li>Share it via email, website, or any other method</li>
            <li>Users will click the link and fill out a registration form</li>
            <li>Once registered, they will be automatically linked to your school</li>
            <li>You can regenerate links at any time (this will invalidate the old link)</li>
        </ol>
    </div>
</div>

<style>
.tbb-school-registration-urls {
    max-width: 900px;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.tbb-url-section {
    margin: 30px 0;
    padding: 20px;
    background: #f9f9f9;
    border-left: 4px solid #2563eb;
    border-radius: 4px;
}

.tbb-url-box {
    display: flex;
    gap: 10px;
    margin: 15px 0;
}

.tbb-url-input {
    flex: 1;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-family: monospace;
    font-size: 14px;
}

.tbb-copy-btn, .tbb-generate-btn, .tbb-regenerate-btn {
    padding: 12px 24px;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-weight: 500;
    transition: background 0.3s;
}

.tbb-copy-btn:hover, .tbb-generate-btn:hover, .tbb-regenerate-btn:hover {
    background: #1d4ed8;
}

.tbb-url-info {
    font-size: 13px;
    color: #666;
    margin: 10px 0;
}

.tbb-instructions {
    margin-top: 40px;
    padding: 20px;
    background: #f0f9ff;
    border-radius: 4px;
}

.tbb-instructions h4 {
    margin-top: 0;
    color: #1e40af;
}

.tbb-instructions ol {
    margin: 15px 0;
    padding-left: 25px;
}

.tbb-instructions li {
    margin: 8px 0;
    line-height: 1.6;
}
</style>

