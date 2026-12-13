<?php
/**
 * Manual Forum Creation Script
 * Run this if forums weren't created on activation
 * 
 * Usage: Visit this file in browser: /wp-content/plugins/tbb-forums/create-forums.php
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check if user is admin
if (!current_user_can('administrator')) {
    die('You must be an administrator to run this script.');
}

echo '<h1>TBB Forums - Manual Creation</h1>';
echo '<style>body{font-family:sans-serif;padding:40px;max-width:800px;margin:0 auto;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>';

$forums = array(
    array(
        'title' => 'School Forum',
        'slug' => 'school-forum',
        'description' => 'Discussion forum for school administrators and teachers',
        'roles' => array('school', 'teacher', 'administrator')
    ),
    array(
        'title' => 'Parents Forum',
        'slug' => 'parents-forum',
        'description' => 'Discussion forum for parents',
        'roles' => array('parents', 'administrator')
    ),
    array(
        'title' => 'Teacher Forum',
        'slug' => 'teacher-forum',
        'description' => 'Discussion forum for teachers',
        'roles' => array('teacher', 'school', 'administrator')
    )
);

echo '<h2>Creating Forums...</h2>';

foreach ($forums as $forum) {
    echo '<p><strong>' . esc_html($forum['title']) . '</strong>: ';
    
    // Check if forum already exists
    $exists = get_page_by_path($forum['slug'], OBJECT, 'tbb_forum');
    
    if ($exists) {
        echo '<span class="info">Already exists (ID: ' . $exists->ID . ')</span>';
        // Update roles just in case
        update_post_meta($exists->ID, '_forum_allowed_roles', $forum['roles']);
        echo ' - <span class="success">Permissions updated</span>';
    } else {
        $forum_id = wp_insert_post(array(
            'post_title' => $forum['title'],
            'post_name' => $forum['slug'],
            'post_content' => $forum['description'],
            'post_status' => 'publish',
            'post_type' => 'tbb_forum',
            'post_author' => get_current_user_id()
        ));
        
        if ($forum_id && !is_wp_error($forum_id)) {
            update_post_meta($forum_id, '_forum_allowed_roles', $forum['roles']);
            echo '<span class="success">Created successfully! (ID: ' . $forum_id . ')</span>';
        } else {
            echo '<span class="error">Failed to create</span>';
            if (is_wp_error($forum_id)) {
                echo ' - Error: ' . $forum_id->get_error_message();
            }
        }
    }
    echo '</p>';
}

echo '<hr>';
echo '<h2>Verification</h2>';

// List all forums
$all_forums = get_posts(array(
    'post_type' => 'tbb_forum',
    'posts_per_page' => -1,
    'post_status' => 'any'
));

if (!empty($all_forums)) {
    echo '<p class="success">Found ' . count($all_forums) . ' forum(s):</p>';
    echo '<ul>';
    foreach ($all_forums as $f) {
        $roles = get_post_meta($f->ID, '_forum_allowed_roles', true);
        echo '<li><strong>' . esc_html($f->post_title) . '</strong> (ID: ' . $f->ID . ') - Status: ' . $f->post_status;
        echo '<br>Allowed roles: ' . (is_array($roles) ? implode(', ', $roles) : 'None set');
        echo '<br>URL: <a href="' . get_permalink($f->ID) . '">' . get_permalink($f->ID) . '</a>';
        echo '</li>';
    }
    echo '</ul>';
} else {
    echo '<p class="error">No forums found! The post type might not be registered.</p>';
    echo '<p>Try deactivating and reactivating the TBB Forums plugin.</p>';
}

echo '<hr>';
echo '<p><a href="' . admin_url('edit.php?post_type=tbb_forum') . '">→ Go to Forums Admin</a></p>';
echo '<p><a href="' . home_url('/welcome/') . '">→ Go to Welcome Page</a></p>';
echo '<p><strong>Note:</strong> You can delete this file after forums are created.</p>';

