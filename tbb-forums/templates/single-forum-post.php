<?php
/**
 * Single Forum Post Template
 * Displays a forum discussion thread with replies
 */

get_header();

$post_id = get_the_ID();
$forum_id = get_post_meta($post_id, '_forum_id', true);
$forum = get_post($forum_id);

// Check access to parent forum
if (!TBB_Forum_Permissions::can_access_forum($forum_id)) {
    ?>
    <div class="forum-access-denied-page">
        <h1><?php _e('Access Denied', 'tbb-forums'); ?></h1>
        <p><?php _e('You do not have permission to access this discussion.', 'tbb-forums'); ?></p>
        <a href="<?php echo home_url('/welcome/'); ?>" class="back-btn">← <?php _e('Back to Dashboard', 'tbb-forums'); ?></a>
    </div>
    <?php
    get_footer();
    exit;
}

$author_id = get_post_field('post_author', $post_id);
$author = get_userdata($author_id);
$post_date = get_post_time('U');
$time_ago = human_time_diff($post_date, current_time('timestamp'));
?>

<section class="elementor-section elementor-top-section elementor-element elementor-section-boxed elementor-section-height-default" data-id="4930222" data-element_type="section" data-settings='{"background_background":"gradient","shape_divider_bottom":"curve","shape_divider_bottom_negative":"yes"}' style="background: linear-gradient(135deg, #45a0ab 0%, #3d8e98 100%); padding: 30px 0 50px; margin-bottom: 0;">
    <div class="elementor-shape elementor-shape-bottom" data-negative="true">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" preserveAspectRatio="none">
            <path class="elementor-shape-fill" style="fill:#f5f5f5;" d="M500,97C126.7,96.3,0.8,19.8,0,0v100l1000,0V1C1000,19.4,873.3,97.8,500,97z"></path>
        </svg>
    </div>
    <div class="elementor-container elementor-column-gap-default">
        <div class="elementor-column elementor-col-100 elementor-top-column elementor-element" data-element_type="column">
            <div class="elementor-widget-wrap elementor-element-populated" style="text-align: center;">
                <div class="elementor-element elementor-widget elementor-widget-heading" data-element_type="widget" data-widget_type="heading.default">
                    <div class="elementor-widget-container">
                        <div class="forum-back-link" style="margin-bottom: 15px;">
                            <a href="<?php echo get_permalink($forum_id); ?>" class="back-welcome-btn" style="display: inline-block; padding: 8px 20px; background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; border-radius: 5px; font-weight: 600; transition: all 0.3s;">← Back to <?php echo esc_html($forum->post_title); ?></a>
                        </div>
                        <h1 class="elementor-heading-title elementor-size-default" style="color: #fff; margin-bottom: 5px; font-size: 32px; font-weight: 600;"><?php the_title(); ?></h1>
                        <div class="forum-breadcrumb" style="font-size: 13px; margin-top: 8px; color: rgba(255,255,255,0.85);">
                            <a href="<?php echo home_url('/welcome/'); ?>" style="color: inherit;">Dashboard</a>
                            <span> › </span>
                            <a href="<?php echo get_permalink($forum_id); ?>" style="color: inherit;"><?php echo esc_html($forum->post_title); ?></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="forum-container">
    <main role="main" class="forum-post-main">
        <article class="forum-post-detail">
            <div class="forum-post-header">
                <div class="post-author-info">
                    <?php echo get_avatar($author_id, 64); ?>
                    <div class="author-details">
                        <strong><?php echo esc_html($author->display_name); ?></strong>
                        <span class="post-time"><?php echo esc_html($time_ago); ?> ago</span>
                    </div>
                </div>
                
                <?php if (current_user_can('administrator')) : ?>
                    <div class="forum-admin-controls">
                        <?php wp_nonce_field('tbb_forum_nonce', 'tbb_forum_nonce_field', false); ?>
                        <button class="admin-btn admin-close-btn" data-post-id="<?php echo $post_id; ?>" data-action="<?php echo get_post_field('comment_status', $post_id) === 'open' ? 'close' : 'open'; ?>">
                            <?php echo get_post_field('comment_status', $post_id) === 'open' ? '🔒 Close Replies' : '🔓 Open Replies'; ?>
                        </button>
                        <button class="admin-btn admin-merge-btn" data-post-id="<?php echo $post_id; ?>" data-forum-id="<?php echo $forum_id; ?>">
                            🔀 Merge Post
                        </button>
                        <button class="admin-btn admin-delete-btn" data-post-id="<?php echo $post_id; ?>">
                            🗑️ Delete Post
                        </button>
                    </div>
                    <script>
                        //Make nonce available to admin button handlers
                        if (typeof tbbForums === 'undefined') {
                            var tbbForums = {};
                        }
                        tbbForums.nonce = '<?php echo wp_create_nonce('tbb_forum_nonce'); ?>';
                        tbbForums.ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
                    </script>
                <?php endif; ?>
            </div>

            
            <div class="forum-post-body">
                <?php the_content(); ?>
            </div>
        </article>
        
        <div class="forum-replies-section">
            <?php
            // Force load comments for this post
            $comments = get_comments(array(
                'post_id' => $post_id,
                'status' => 'approve',
                'order' => 'ASC'
            ));
            $comment_count = count($comments);
            ?>
            
            <h3><?php _e('Replies', 'tbb-forums'); ?> (<?php echo $comment_count; ?>)</h3>
            
            <?php
            // Display comments
            if (!empty($comments)) :
                ?>
                <ul class="forum-replies-list">
                    <?php
                    wp_list_comments(array(
                        'callback' => 'tbb_forum_comment_callback',
                        'style' => 'ul',
                        'avatar_size' => 48,
                        'max_depth' => 3
                    ), $comments);
                    ?>
                </ul>
                
                <?php
                // Comment pagination
                if (get_comment_pages_count($comments) > 1 && get_option('page_comments')) :
                    ?>
                    <nav class="forum-comment-navigation">
                        <div class="nav-previous"><?php previous_comments_link(__('← Older Replies', 'tbb-forums')); ?></div>
                        <div class="nav-next"><?php next_comments_link(__('Newer Replies →', 'tbb-forums')); ?></div>
                    </nav>
                <?php endif; ?>
            <?php else : ?>
                <p style="text-align: center; color: #999; padding: 30px 0;"><?php _e('No replies yet. Be the first to reply!', 'tbb-forums'); ?></p>
            <?php endif; ?>
            
            <?php
            // Reply form - check if discussion is closed
            $is_discussion_closed = get_post_field('comment_status', $post_id) === 'closed';
            
            if ($is_discussion_closed) {
                echo '<p class="comments-closed">🔒 ' . __('This discussion has been closed. No new replies can be added.', 'tbb-forums') . '</p>';
            } else if (is_user_logged_in() && TBB_Forum_Permissions::can_access_forum($forum_id)) {
                comment_form(array(
                    'title_reply' => __('Add Your Reply', 'tbb-forums'),
                    'label_submit' => __('Post Reply', 'tbb-forums'),
                    'class_submit' => 'forum-submit-btn',
                    'comment_field' => '<p class="comment-form-comment"><label for="comment">' . __('Your Reply', 'tbb-forums') . '</label><textarea id="comment" name="comment" cols="45" rows="6" required></textarea></p>',
                    'must_log_in' => '<p class="must-log-in">' . sprintf(__('You must be <a href="%s">logged in</a> to reply.', 'tbb-forums'), wp_login_url(get_permalink())) . '</p>',
                ));
            } else if (!is_user_logged_in()) {
                echo '<p class="must-log-in">' . sprintf(__('You must be <a href="%s">logged in</a> to reply.', 'tbb-forums'), wp_login_url(get_permalink())) . '</p>';
            } else {
                echo '<p class="comments-closed">' . __('You do not have permission to reply to this discussion.', 'tbb-forums') . '</p>';
            }
            ?>
        </div>
    </main>
</div>

<?php get_footer(); ?>

