<?php
/**
 * Meta Boxes for CTAs
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TBB_CTA_Meta_Boxes {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post_tbb_cta', array($this, 'save_meta_boxes'), 10, 2);
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'tbb_cta_details',
            __('CTA Details', 'tbb-cta-manager'),
            array($this, 'render_details_meta_box'),
            'tbb_cta',
            'normal',
            'high'
        );
    }
    
    /**
     * Render CTA details meta box
     */
    public function render_details_meta_box($post) {
        wp_nonce_field('tbb_cta_meta_box', 'tbb_cta_meta_box_nonce');
        
        $price = get_post_meta($post->ID, '_tbb_cta_price', true);
        $short_desc = get_post_meta($post->ID, '_tbb_cta_short_desc', true);
        $long_desc = get_post_meta($post->ID, '_tbb_cta_long_desc', true);
        $purchase_url = get_post_meta($post->ID, '_tbb_cta_purchase_url', true);
        $order = get_post_meta($post->ID, '_tbb_cta_order', true);
        $background_color = get_post_meta($post->ID, '_tbb_cta_bg_color', true);
        
        // Default order
        if (empty($order)) {
            $order = 0;
        }
        
        // Default background color
        if (empty($background_color)) {
            $background_color = '#e0e8a4'; // Default yellow/green from your site
        }
        ?>
        
        <div class="tbb-cta-meta-fields">
            <p>
                <label for="tbb_cta_price"><strong><?php _e('Price', 'tbb-cta-manager'); ?></strong></label><br>
                <input type="text" id="tbb_cta_price" name="tbb_cta_price" value="<?php echo esc_attr($price); ?>" class="widefat" placeholder="e.g., £600">
                <span class="description"><?php _e('Enter the price (e.g., £600, £1,500)', 'tbb-cta-manager'); ?></span>
            </p>
            
            <p>
                <label for="tbb_cta_short_desc"><strong><?php _e('Short Description', 'tbb-cta-manager'); ?></strong></label><br>
                <textarea id="tbb_cta_short_desc" name="tbb_cta_short_desc" rows="4" class="widefat"><?php echo esc_textarea($short_desc); ?></textarea>
                <span class="description"><?php _e('Brief description shown in the CTA box', 'tbb-cta-manager'); ?></span>
            </p>
            
            <p>
                <label for="tbb_cta_long_desc"><strong><?php _e('Detailed Description (Modal)', 'tbb-cta-manager'); ?></strong></label><br>
                <?php
                wp_editor($long_desc, 'tbb_cta_long_desc', array(
                    'textarea_name' => 'tbb_cta_long_desc',
                    'textarea_rows' => 8,
                    'media_buttons' => true,
                    'teeny'         => false,
                    'tinymce'       => true,
                ));
                ?>
                <span class="description"><?php _e('Detailed description shown in the modal popup', 'tbb-cta-manager'); ?></span>
            </p>
            
            <p>
                <label for="tbb_cta_purchase_url"><strong><?php _e('Purchase Page URL', 'tbb-cta-manager'); ?></strong></label><br>
                <input type="url" id="tbb_cta_purchase_url" name="tbb_cta_purchase_url" value="<?php echo esc_url($purchase_url); ?>" class="widefat" placeholder="https://thebehaviourbank.com/product-page/">
                <span class="description"><?php _e('URL where the "Book Now" / "Sign Up" button will link to', 'tbb-cta-manager'); ?></span>
            </p>
            
            <p>
                <label for="tbb_cta_bg_color"><strong><?php _e('Background Color', 'tbb-cta-manager'); ?></strong></label><br>
                <input type="color" id="tbb_cta_bg_color" name="tbb_cta_bg_color" value="<?php echo esc_attr($background_color); ?>">
                <span class="description"><?php _e('Choose a background color for this CTA', 'tbb-cta-manager'); ?></span>
            </p>
            
            <p>
                <label for="tbb_cta_order"><strong><?php _e('Display Order', 'tbb-cta-manager'); ?></strong></label><br>
                <input type="number" id="tbb_cta_order" name="tbb_cta_order" value="<?php echo esc_attr($order); ?>" min="0" step="1">
                <span class="description"><?php _e('Lower numbers appear first. Use the "Reorder CTAs" page for drag-and-drop ordering.', 'tbb-cta-manager'); ?></span>
            </p>
        </div>
        
        <style>
            .tbb-cta-meta-fields p {
                margin: 15px 0;
            }
            .tbb-cta-meta-fields label {
                display: inline-block;
                margin-bottom: 5px;
            }
            .tbb-cta-meta-fields .description {
                display: block;
                margin-top: 5px;
                font-style: italic;
                color: #666;
            }
        </style>
        <?php
    }
    
    /**
     * Save meta box data
     */
    public function save_meta_boxes($post_id, $post) {
        // Check if nonce is set
        if (!isset($_POST['tbb_cta_meta_box_nonce'])) {
            return;
        }
        
        // Verify nonce
        if (!wp_verify_nonce($_POST['tbb_cta_meta_box_nonce'], 'tbb_cta_meta_box')) {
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
        
        // Save fields
        $fields = array(
            'tbb_cta_price'         => 'sanitize_text_field',
            'tbb_cta_short_desc'    => 'sanitize_textarea_field',
            'tbb_cta_long_desc'     => 'wp_kses_post',
            'tbb_cta_purchase_url'  => 'esc_url_raw',
            'tbb_cta_order'         => 'absint',
            'tbb_cta_bg_color'      => 'sanitize_hex_color',
        );
        
        foreach ($fields as $field => $sanitize_callback) {
            if (isset($_POST[$field])) {
                $value = call_user_func($sanitize_callback, $_POST[$field]);
                update_post_meta($post_id, '_' . $field, $value);
            }
        }
    }
}

