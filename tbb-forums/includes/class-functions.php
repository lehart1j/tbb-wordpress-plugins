<?php
/**
 * Helper Functions for Forums
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom comment callback for forum replies
 */
function tbb_forum_comment_callback($comment, $args, $depth) {
    $GLOBALS['comment'] = $comment;
    $comment_author = get_comment_author();
    $comment_date = get_comment_date('U');
    $time_ago = human_time_diff($comment_date, current_time('timestamp'));
    ?>
    
    <li <?php comment_class('forum-reply-item'); ?> id="comment-<?php comment_ID(); ?>">
        <article class="forum-reply">
            <div class="reply-author-info">
                <?php echo get_avatar($comment, 48); ?>
                <div class="author-details">
                    <strong><?php echo esc_html($comment_author); ?></strong>
                    <span class="reply-time"><?php echo esc_html($time_ago); ?> ago</span>
                </div>
            </div>
            
            <div class="reply-content">
                <?php comment_text(); ?>
            </div>
            
            <div class="reply-actions">
                <?php if ($depth < $args['max_depth']) : ?>
                    <?php
                    comment_reply_link(array_merge($args, array(
                        'depth' => $depth,
                        'max_depth' => $args['max_depth'],
                        'reply_text' => '↩ Reply'
                    )));
                    ?>
                <?php endif; ?>
                
                <?php if (current_user_can('administrator')) : ?>
                    <button class="admin-delete-comment-btn" data-comment-id="<?php comment_ID(); ?>" style="margin-left: 10px;">
                        🗑️ Delete
                    </button>
                <?php endif; ?>
            </div>
        </article>
    <?php
}

