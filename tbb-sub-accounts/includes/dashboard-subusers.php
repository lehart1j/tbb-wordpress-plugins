<?php
/**
 * School Dashboard - Sub-Users List
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;
$table_relationships = $wpdb->prefix . 'tbb_school_relationships';

// Get all sub-users for this school
$subusers = $wpdb->get_results($wpdb->prepare(
    "SELECT * FROM $table_relationships WHERE school_user_id = %d ORDER BY created_at DESC",
    $school_id
));

?>

<div class="tbb-subusers-list">
    <h2>Your Sub-Account Users</h2>
    
    <?php if (empty($subusers)) : ?>
        <p>No sub-users have registered yet. Share your registration links to get started!</p>
    <?php else : ?>
        <table class="tbb-users-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Type</th>
                    <th>Registered</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subusers as $relationship) : 
                    $user = get_userdata($relationship->subuser_id);
                    if (!$user) continue;
                ?>
                    <tr>
                        <td><?php echo esc_html($user->display_name); ?></td>
                        <td><?php echo esc_html($user->user_email); ?></td>
                        <td><span class="tbb-badge tbb-badge-<?php echo esc_attr($relationship->relationship_type); ?>">
                            <?php echo ucfirst($relationship->relationship_type); ?>
                        </span></td>
                        <td><?php echo date('M j, Y', strtotime($relationship->created_at)); ?></td>
                        <td>
                            <button class="tbb-delete-user-btn" data-user-id="<?php echo $user->ID; ?>" data-user-name="<?php echo esc_attr($user->display_name); ?>">
                                Delete
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.tbb-subusers-list {
    max-width: 1200px;
    padding: 20px;
    background: #fff;
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.tbb-users-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

.tbb-users-table th {
    background: #f3f4f6;
    padding: 12px;
    text-align: left;
    font-weight: 600;
    border-bottom: 2px solid #e5e7eb;
}

.tbb-users-table td {
    padding: 12px;
    border-bottom: 1px solid #e5e7eb;
}

.tbb-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
}

.tbb-badge-teacher {
    background: #dbeafe;
    color: #1e40af;
}

.tbb-badge-parents {
    background: #fce7f3;
    color: #9f1239;
}

.tbb-delete-user-btn {
    padding: 6px 12px;
    background: #dc2626;
    color: #fff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 13px;
}

.tbb-delete-user-btn:hover {
    background: #b91c1c;
}
</style>

