<?php
/**
 * Admin Ordering Interface
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TBB_CTA_Admin_Order {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('wp_ajax_tbb_cta_update_order', array($this, 'ajax_update_order'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        add_submenu_page(
            'edit.php?post_type=tbb_cta',
            __('Reorder CTAs', 'tbb-cta-manager'),
            __('Reorder CTAs', 'tbb-cta-manager'),
            'edit_posts',
            'tbb-cta-reorder',
            array($this, 'render_reorder_page')
        );
    }
    
    /**
     * Render reorder page
     */
    public function render_reorder_page() {
        // Get all CTAs
        $args = array(
            'post_type'      => 'tbb_cta',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_key'       => '_tbb_cta_order',
            'orderby'        => 'meta_value_num',
            'order'          => 'ASC',
        );
        
        $ctas = new WP_Query($args);
        ?>
        
        <div class="wrap">
            <h1><?php _e('Reorder CTAs', 'tbb-cta-manager'); ?></h1>
            <p><?php _e('Drag and drop to reorder your CTAs. Changes are saved automatically.', 'tbb-cta-manager'); ?></p>
            
            <?php if ($ctas->have_posts()) : ?>
                
                <div id="tbb-cta-order-message" class="notice" style="display: none;">
                    <p></p>
                </div>
                
                <ul id="tbb-cta-sortable" class="tbb-cta-sortable-list">
                    <?php while ($ctas->have_posts()) : $ctas->the_post(); 
                        $post_id = get_the_ID();
                        $order = get_post_meta($post_id, '_tbb_cta_order', true);
                    ?>
                        <li class="tbb-cta-sortable-item" data-id="<?php echo esc_attr($post_id); ?>">
                            <span class="tbb-cta-drag-handle">&#8597;</span>
                            <span class="tbb-cta-item-title"><?php the_title(); ?></span>
                            <span class="tbb-cta-item-order"><?php printf(__('Order: %d', 'tbb-cta-manager'), $order); ?></span>
                        </li>
                    <?php endwhile; ?>
                </ul>
                
            <?php else : ?>
                <p><?php _e('No CTAs found. Create some CTAs first!', 'tbb-cta-manager'); ?></p>
            <?php endif; ?>
            
            <?php wp_reset_postdata(); ?>
        </div>
        
        <style>
            .tbb-cta-sortable-list {
                list-style: none;
                padding: 0;
                margin: 20px 0;
                max-width: 800px;
            }
            
            .tbb-cta-sortable-item {
                background: #fff;
                border: 1px solid #ddd;
                padding: 15px 20px;
                margin-bottom: 10px;
                cursor: move;
                display: flex;
                align-items: center;
                gap: 15px;
                transition: all 0.2s ease;
            }
            
            .tbb-cta-sortable-item:hover {
                background: #f9f9f9;
                border-color: #45a0ab;
            }
            
            .tbb-cta-sortable-item.ui-sortable-helper {
                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                border-color: #45a0ab;
            }
            
            .tbb-cta-drag-handle {
                font-size: 24px;
                color: #666;
                cursor: move;
            }
            
            .tbb-cta-item-title {
                flex: 1;
                font-weight: 600;
                font-size: 16px;
            }
            
            .tbb-cta-item-order {
                color: #666;
                font-size: 14px;
            }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            $('#tbb-cta-sortable').sortable({
                handle: '.tbb-cta-drag-handle',
                placeholder: 'tbb-cta-sortable-placeholder',
                update: function(event, ui) {
                    var order = [];
                    $('#tbb-cta-sortable li').each(function(index) {
                        order.push({
                            id: $(this).data('id'),
                            order: index
                        });
                    });
                    
                    // Save order via AJAX
                    $.ajax({
                        url: ajaxurl,
                        type: 'POST',
                        data: {
                            action: 'tbb_cta_update_order',
                            nonce: '<?php echo wp_create_nonce('tbb_cta_order_nonce'); ?>',
                            order: order
                        },
                        success: function(response) {
                            if (response.success) {
                                // Update order numbers in UI
                                $('#tbb-cta-sortable li').each(function(index) {
                                    $(this).find('.tbb-cta-item-order').text('Order: ' + index);
                                });
                                
                                // Show success message
                                $('#tbb-cta-order-message')
                                    .removeClass('notice-error')
                                    .addClass('notice-success')
                                    .find('p')
                                    .text('Order updated successfully!')
                                    .parent()
                                    .fadeIn()
                                    .delay(3000)
                                    .fadeOut();
                            } else {
                                $('#tbb-cta-order-message')
                                    .removeClass('notice-success')
                                    .addClass('notice-error')
                                    .find('p')
                                    .text('Failed to update order.')
                                    .parent()
                                    .fadeIn();
                            }
                        }
                    });
                }
            });
        });
        </script>
        
        <?php
    }
    
    /**
     * AJAX handler for updating order
     */
    public function ajax_update_order() {
        check_ajax_referer('tbb_cta_order_nonce', 'nonce');
        
        if (!current_user_can('edit_posts')) {
            wp_send_json_error(array('message' => 'Permission denied'));
        }
        
        $order = isset($_POST['order']) ? $_POST['order'] : array();
        
        if (empty($order)) {
            wp_send_json_error(array('message' => 'No order data'));
        }
        
        foreach ($order as $item) {
            $post_id = intval($item['id']);
            $order_num = intval($item['order']);
            
            update_post_meta($post_id, '_tbb_cta_order', $order_num);
        }
        
        wp_send_json_success(array('message' => 'Order updated'));
    }
}

