<?php
/**
 * Shortcode Handler
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TBB_CTA_Shortcode {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode('tbb_ctas', array($this, 'render_ctas'));
    }
    
    /**
     * Render CTAs shortcode
     * 
     * Usage: [tbb_ctas limit="9" columns="3"]
     */
    public function render_ctas($atts) {
        $atts = shortcode_atts(array(
            'limit'   => 9,
            'columns' => 3,
        ), $atts, 'tbb_ctas');
        
        // Get CTAs
        $args = array(
            'post_type'      => 'tbb_cta',
            'posts_per_page' => intval($atts['limit']),
            'post_status'    => 'publish',
            'meta_key'       => '_tbb_cta_order',
            'orderby'        => 'meta_value_num',
            'order'          => 'ASC',
        );
        
        $ctas = new WP_Query($args);
        
        if (!$ctas->have_posts()) {
            return '<p>' . __('No CTAs found.', 'tbb-cta-manager') . '</p>';
        }
        
        ob_start();
        ?>
        
        <div class="tbb-cta-grid" data-columns="<?php echo esc_attr($atts['columns']); ?>">
            <?php while ($ctas->have_posts()) : $ctas->the_post(); 
                $post_id = get_the_ID();
                $price = get_post_meta($post_id, '_tbb_cta_price', true);
                $short_desc = get_post_meta($post_id, '_tbb_cta_short_desc', true);
                $long_desc = get_post_meta($post_id, '_tbb_cta_long_desc', true);
                $purchase_url = get_post_meta($post_id, '_tbb_cta_purchase_url', true);
                $bg_color = get_post_meta($post_id, '_tbb_cta_bg_color', true);
                
                // Default background
                if (empty($bg_color)) {
                    $bg_color = '#e0e8a4';
                }
            ?>
            
            <div class="tbb-cta-item" style="background-color: <?php echo esc_attr($bg_color); ?>;">
                <div class="tbb-cta-content">
                    <h2 class="tbb-cta-title"><?php the_title(); ?></h2>
                    
                    <?php if ($price) : ?>
                        <p class="tbb-cta-price"><strong><?php echo esc_html($price); ?></strong></p>
                    <?php endif; ?>
                    
                    <?php if ($short_desc) : ?>
                        <div class="tbb-cta-description">
                            <?php echo wpautop(esc_html($short_desc)); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="tbb-cta-buttons">
                        <?php if ($purchase_url) : ?>
                            <a href="<?php echo esc_url($purchase_url); ?>" class="tbb-cta-button tbb-cta-button-primary" target="_blank">
                                <?php _e('Book Now', 'tbb-cta-manager'); ?>
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($long_desc) : ?>
                            <button class="tbb-cta-button tbb-cta-button-secondary tbb-cta-more-info" data-cta-id="<?php echo esc_attr($post_id); ?>">
                                <?php _e('More Info', 'tbb-cta-manager'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Hidden modal content -->
                <?php if ($long_desc) : ?>
                    <div class="tbb-cta-modal-content" id="tbb-cta-modal-<?php echo esc_attr($post_id); ?>" style="display: none;">
                        <h2><?php the_title(); ?></h2>
                        <?php if ($price) : ?>
                            <p class="tbb-cta-modal-price"><strong><?php echo esc_html($price); ?></strong></p>
                        <?php endif; ?>
                        <div class="tbb-cta-modal-description">
                            <?php echo wpautop($long_desc); ?>
                        </div>
                        <?php if ($purchase_url) : ?>
                            <a href="<?php echo esc_url($purchase_url); ?>" class="tbb-cta-button tbb-cta-button-primary" target="_blank">
                                <?php _e('Book Now', 'tbb-cta-manager'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php endwhile; ?>
        </div>
        
        <!-- Modal Container -->
        <div id="tbb-cta-modal-overlay" class="tbb-cta-modal-overlay" style="display: none;">
            <div class="tbb-cta-modal">
                <button class="tbb-cta-modal-close" aria-label="<?php esc_attr_e('Close', 'tbb-cta-manager'); ?>">&times;</button>
                <div class="tbb-cta-modal-body"></div>
            </div>
        </div>
        
        <?php
        wp_reset_postdata();
        
        return ob_get_clean();
    }
}

