<?php
/**
 * Register Custom Post Types
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TBB_CTA_Post_Types {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'register_post_type'));
    }
    
    /**
     * Register CTA post type
     */
    public static function register_post_type() {
        $labels = array(
            'name'                  => _x('CTAs', 'Post type general name', 'tbb-cta-manager'),
            'singular_name'         => _x('CTA', 'Post type singular name', 'tbb-cta-manager'),
            'menu_name'             => _x('CTA Manager', 'Admin Menu text', 'tbb-cta-manager'),
            'name_admin_bar'        => _x('CTA', 'Add New on Toolbar', 'tbb-cta-manager'),
            'add_new'               => __('Add New', 'tbb-cta-manager'),
            'add_new_item'          => __('Add New CTA', 'tbb-cta-manager'),
            'new_item'              => __('New CTA', 'tbb-cta-manager'),
            'edit_item'             => __('Edit CTA', 'tbb-cta-manager'),
            'view_item'             => __('View CTA', 'tbb-cta-manager'),
            'all_items'             => __('All CTAs', 'tbb-cta-manager'),
            'search_items'          => __('Search CTAs', 'tbb-cta-manager'),
            'parent_item_colon'     => __('Parent CTAs:', 'tbb-cta-manager'),
            'not_found'             => __('No CTAs found.', 'tbb-cta-manager'),
            'not_found_in_trash'    => __('No CTAs found in Trash.', 'tbb-cta-manager'),
        );
        
        $args = array(
            'labels'                => $labels,
            'public'                => false,
            'publicly_queryable'    => false,
            'show_ui'               => true,
            'show_in_menu'          => true,
            'query_var'             => true,
            'rewrite'               => false,
            'capability_type'       => 'post',
            'has_archive'           => false,
            'hierarchical'          => false,
            'menu_position'         => 20,
            'menu_icon'             => 'dashicons-megaphone',
            'supports'              => array('title'),
            'show_in_rest'          => false,
        );
        
        register_post_type('tbb_cta', $args);
    }
}