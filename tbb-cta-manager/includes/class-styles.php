<?php
/**
 * Styles and Scripts Handler
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

class TBB_CTA_Styles {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        // CSS
        wp_enqueue_style(
            'tbb-cta-frontend',
            TBB_CTA_URL . 'assets/css/frontend.css',
            array(),
            TBB_CTA_VERSION
        );
        
        // JavaScript
        wp_enqueue_script(
            'tbb-cta-frontend',
            TBB_CTA_URL . 'assets/js/frontend.js',
            array('jquery'),
            TBB_CTA_VERSION,
            true
        );
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        // Only load on CTA reorder page
        if ($hook === 'tbb_cta_page_tbb-cta-reorder') {
            wp_enqueue_script('jquery-ui-sortable');
        }
    }
}

