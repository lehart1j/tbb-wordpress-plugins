<?php
/**
 * Enable Comments on Existing Forum Posts
 * Run this once to enable comments on all existing forum posts
 * 
 * Usage: Visit this file in browser: /wp-content/plugins/tbb-forums/enable-comments.php
 */

// Load WordPress
require_once('../../../wp-load.php');

// Check if user is admin
if (!current_user_can('administrator')) {
    die('You must be an administrator to run this script.');
}

echo '<h1>TBB Forums - Enable Comments on All Forum Posts</h1>';
echo '<style>body{font-family:sans-serif;padding:40px;max-width:800px;margin:0 auto;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>';

// Get all forum posts
$forum_posts = get_posts(array(
    'post_type' => 'tbb_forum_post',
    'posts_per_page' => -1,
    'post_status' => 'any'
));

if (empty($forum_posts)) {
    echo '<p class="info">No forum posts found.</p>';
    exit;
}

echo '<p class="info">Found ' . count($forum_posts) . ' forum post(s). Enabling comments...</p>';
echo '<ul>';

$updated = 0;
$already_open = 0;

foreach ($forum_posts as $post) {
    echo '<li><strong>' . esc_html($post->post_title) . '</strong> (ID: ' . $post->ID . '): ';
    
    if ($post->comment_status === 'open') {
        echo '<span class="success">Already open</span>';
        $already_open++;
    } else {
        $result = wp_update_post(array(
            'ID' => $post->ID,
            'comment_status' => 'open'
        ), true);
        
        if (!is_wp_error($result)) {
            echo '<span class="success">Enabled!</span>';
            $updated++;
        } else {
            echo '<span class="error">Failed: ' . $result->get_error_message() . '</span>';
        }
    }
    
    echo '</li>';
}

echo '</ul>';
echo '<hr>';
echo '<h2>Summary</h2>';
echo '<p><span class="success">✓ ' . $updated . ' post(s) updated</span></p>';
echo '<p><span class="info">Already open: ' . $already_open . '</span></p>';
echo '<p><strong>Note:</strong> All new forum posts will automatically have comments enabled.</p>';
echo '<hr>';
echo '<p><a href="' . home_url('/welcome/') . '">→ Go to Welcome Page</a></p>';
echo '<p><strong>Tip:</strong> You can delete this file after running it once.</p>';

