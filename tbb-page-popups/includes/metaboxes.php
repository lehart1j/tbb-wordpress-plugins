<?php
/**
 * Meta Boxes for Popup Post Type
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Add meta boxes
add_action('add_meta_boxes', 'tbb_popup_add_meta_boxes');
function tbb_popup_add_meta_boxes() {
    add_meta_box(
        'tbb_popup_settings',
        'Popup Settings',
        'tbb_popup_settings_callback',
        'tbb_popup',
        'normal',
        'high'
    );
}

// Meta box callback
function tbb_popup_settings_callback($post) {
    wp_nonce_field('tbb_popup_settings_meta', 'tbb_popup_settings_nonce');
    
    $video_url = get_post_meta($post->ID, 'popup_video_url', true);
    $show_all_pages = get_post_meta($post->ID, 'popup_show_all_pages', true);
    $selected_pages = get_post_meta($post->ID, 'popup_pages', true);
    if (!is_array($selected_pages)) {
        $selected_pages = array();
    }
    
    // Get all pages
    $pages = get_pages(array('sort_column' => 'post_title'));
    ?>
    <div class="tbb-popup-metabox">

        <?php if ($post->post_status === 'publish') : ?>
            <div style="background: #f0f9ff; border: 2px solid #3b82f6; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
                <h3 style="margin: 0 0 10px; color: #1e40af;">Shortcode Options</h3>

                <p style="margin: 5px 0;"><strong>Auto-popup (shows after 1 second):</strong></p>
                <code style="background: #fff; padding: 5px 10px; display: inline-block; border-radius: 3px; font-size: 13px;">[tbb_popup id="<?php echo $post->ID; ?>"]</code>

                <p style="margin: 15px 0 5px;"><strong>Buttin trigger:</strong></p>
                <code style="background: #fff; padding: 5px 10px; display: inline-block; border-radius: 3px; font-size: 13px;"><[tbb_popup id="<?php echo $post->ID; ?>" trigger="button" button_text="View More"]</code>

                <p style="maring: 15px 0 5px;"><strong>Link trigger:</strong></p>
                <code style="background: #fff; padding: 5px 10px; display: inline-block; border-radius: 3px; font-size: 13px;">[tbb_popup id="<?php echo $post->ID; ?>" trigger="link" link_text="Click here"]</code>

                <p style="margin: 15px 0 0; font-size: 12px; color: #64748b;">
                    <em>Use these sortcodes in any page, post, or template file. Customise button_text and link_text as needed.</em>
                </p>
            </div>
            <?php endif; ?>
        <p>
            <label for="popup_video_url"><strong>Video URL/Shortcode:</strong></label><br>
            <input type="text" id="popup_video_url" name="popup_video_url" value="<?php echo esc_attr($video_url); ?>" style="width: 100%;" placeholder="[presto_player id=123] or video shortcode">
            <span class="description">Enter a video shortcode. If provided, the popup will track when video is watched completely.</span>
        </p>
        
        <hr>
        
        <p>
            <label>
                <input type="checkbox" name="popup_show_all_pages" value="1" <?php checked($show_all_pages, '1'); ?> id="show_all_pages_toggle">
                <strong>Show on all pages</strong>
            </label>
        </p>
        
        <div id="page_selector" style="<?php echo $show_all_pages ? 'display:none;' : ''; ?>">
            <p><strong>Or select specific pages:</strong></p>
            <div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; padding: 10px; background: #f9f9f9;">
                <?php foreach ($pages as $page) : ?>
                    <label style="display: block; margin-bottom: 5px;">
                        <input type="checkbox" name="popup_pages[]" value="<?php echo $page->ID; ?>" <?php checked(in_array($page->ID, $selected_pages)); ?>>
                        <?php echo esc_html($page->post_title); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        $('#show_all_pages_toggle').on('change', function() {
            if ($(this).is(':checked')) {
                $('#page_selector').hide();
            } else {
                $('#page_selector').show();
            }
        });
    });
    </script>
    
    <style>
    .tbb-popup-metabox p {
        margin: 15px 0;
    }
    </style>
    <?php
}

// Save meta box data
add_action('save_post_tbb_popup', 'tbb_popup_save_meta_boxes');
function tbb_popup_save_meta_boxes($post_id) {
    // Check nonce
    if (!isset($_POST['tbb_popup_settings_nonce']) || !wp_verify_nonce($_POST['tbb_popup_settings_nonce'], 'tbb_popup_settings_meta')) {
        return;
    }
    
    // Check autosave
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    // Check permissions
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    // Save video URL
    if (isset($_POST['popup_video_url'])) {
        update_post_meta($post_id, 'popup_video_url', sanitize_text_field($_POST['popup_video_url']));
    }
    
    // Save show all pages
    $show_all = isset($_POST['popup_show_all_pages']) ? '1' : '0';
    update_post_meta($post_id, 'popup_show_all_pages', $show_all);
    
    // Save selected pages
    $pages = isset($_POST['popup_pages']) ? array_map('intval', $_POST['popup_pages']) : array();
    update_post_meta($post_id, 'popup_pages', $pages);
}

