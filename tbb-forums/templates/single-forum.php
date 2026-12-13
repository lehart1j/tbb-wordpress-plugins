<?php
/**
 * Single Forum Template
 * Displays a forum with all its posts
 */

get_header();

$forum_id = get_the_ID();
$forum_type = TBB_Forum_Permissions::get_forum_type($forum_id);
$stats = TBB_Forum_Display::get_forum_stats($forum_id);

// Check access
if (!TBB_Forum_Permissions::can_access_forum($forum_id)) {
    ?>
    <div class="forum-access-denied-page">
        <h1><?php _e('Access Denied', 'tbb-forums'); ?></h1>
        <p><?php _e('You do not have permission to access this forum.', 'tbb-forums'); ?></p>
        <a href="<?php echo home_url('/welcome/'); ?>" class="back-btn">← <?php _e('Back to Dashboard', 'tbb-forums'); ?></a>
    </div>
    <?php
    get_footer();
    exit;
}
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
                        <div class="forum-back-link" style="margin-bottom: 20px;">
                            <a href="<?php echo home_url('/welcome/'); ?>" class="back-welcome-btn" style="display: inline-block; padding: 8px 20px; background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; border-radius: 5px; font-weight: 600; transition: all 0.3s;">← Back to Dashboard</a>
                        </div>
                        <h1 class="elementor-heading-title elementor-size-default" style="color: #fff; margin-bottom: 10px; font-size: 32px; font-weight: 600;"><?php the_title(); ?></h1>
                        <div class="forum-stats-header" style="font-size: 14px; margin-top: 8px;">
                            <span><?php echo $stats['posts']; ?> <?php echo $stats['posts'] == 1 ? 'Discussion' : 'Discussions'; ?></span>
                            <span> • </span>
                            <span><?php echo $stats['replies']; ?> <?php echo $stats['replies'] == 1 ? 'Reply' : 'Replies'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="forum-container">
    <main role="main" class="forum-main">
        
        <?php if (get_the_content()) : ?>
            <div class="forum-description">
                <?php the_content(); ?>
            </div>
        <?php endif; ?>
        
        <!-- New Post Button (Top) -->
        <?php if (is_user_logged_in()) : ?>
            <div class="forum-action-bar">
                <button id="tbb-new-post-btn" class="forum-new-post-btn">
                    <span class="btn-icon">💬</span>
                    <span class="btn-text">Start New Discussion</span>
                </button>
            </div>
        <?php else : ?>
            <div class="forum-login-prompt">
                <p><a href="<?php echo wp_login_url(get_permalink()); ?>">Log in</a> to start a new discussion</p>
            </div>
        <?php endif; ?>
        
        <!-- Forum Posts List -->
        <div class="forum-posts-section">
            <h3>Recent Discussions <span class="post-count">(<?php echo TBB_Forum_Display::get_forum_stats(get_the_ID())['posts']; ?>)</span></h3>
            
            <?php
            $forum_posts = TBB_Forum_Display::get_forum_posts(get_the_ID());
            
            if ($forum_posts->have_posts()) :
                ?>
                <div class="forum-posts-list">
                    <?php
                    while ($forum_posts->have_posts()) : $forum_posts->the_post();
                        $author_id = get_the_author_meta('ID');
                        $post_date = get_post_time('U');
                        $time_ago = human_time_diff($post_date, current_time('timestamp'));
                        $reply_count = get_comments_number();
                        $is_closed = get_post_field('comment_status', get_the_ID()) === 'closed';
                        ?>
                        <div class="forum-post-item <?php echo $is_closed ? 'post-closed' : ''; ?>">
                            <div class="forum-post-avatar">
                                <?php echo get_avatar($author_id, 48); ?>
                            </div>
                            <div class="forum-post-content">
                                <h4 class="forum-post-title">
                                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                                    <?php if ($is_closed) : ?>
                                        <span class="closed-badge">🔒 Closed</span>
                                    <?php endif; ?>
                                </h4>
                                <div class="forum-post-meta">
                                    <span class="post-author">
                                        <strong><?php the_author(); ?></strong>
                                    </span>
                                    <span class="post-date">
                                        <?php echo esc_html($time_ago); ?> ago
                                    </span>
                                    <span class="post-replies">
                                        💬 <?php echo $reply_count; ?> <?php echo $reply_count == 1 ? 'reply' : 'replies'; ?>
                                    </span>
                                </div>
                                <div class="forum-post-excerpt">
                                    <?php echo wp_trim_words(get_the_excerpt(), 20); ?>
                                </div>
                            </div>
                        </div>
                        <?php
                    endwhile;
                    wp_reset_postdata();
                    ?>
                </div>
                <?php
            else :
                ?>
                <div class="forum-no-posts">
                    <p>No discussions yet. Be the first to start one!</p>
                </div>
                <?php
            endif;
            ?>
        </div>
    </main>
</div>

<!-- New Post Modal -->
<div id="tbb-new-post-modal" class="tbb-modal" style="display: none;">
    <div class="tbb-modal-overlay"></div>
    <div class="tbb-modal-content">
        <div class="tbb-modal-header">
            <h3>Start a New Discussion</h3>
            <button class="tbb-modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="tbb-modal-body">
            <form id="tbb-forum-new-post" class="forum-post-form" method="post">
                <input type="hidden" name="tbb_forum_nonce" id="tbb_forum_nonce" value="<?php echo wp_create_nonce('tbb_forum_nonce'); ?>">
                <input type="hidden" name="forum_id" value="<?php echo get_the_ID(); ?>">
                <input type="hidden" name="action" value="tbb_submit_forum_post">
                
                <div class="form-group">
                    <label for="post_title">Topic Title <span class="required">*</span></label>
                    <input type="text" id="post_title" name="post_title" required placeholder="What would you like to discuss?" maxlength="200">
                </div>
                
                <div class="form-group">
                    <label for="post_content">Your Message <span class="required">*</span></label>
                    <textarea id="post_content" name="post_content" rows="8" required placeholder="Share your thoughts..."></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="forum-cancel-btn tbb-modal-close">Cancel</button>
                    <button type="submit" class="forum-submit-btn">Post Discussion</button>
                </div>
                <div class="forum-message"></div>
            </form>
        </div>
    </div>
</div>

<?php get_footer(); ?>

