<?php
/**
 * Enqueue Styles and Scripts for Forums
 */

if (!defined('ABSPATH')) {
    exit;
}

class TBB_Forum_Styles {
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }
    
    public function enqueue_styles() {
        // Only load on forum pages or when shortcode might be used
        if (is_singular(array('tbb_forum', 'tbb_forum_post')) || is_page('welcome') || is_page_template('template-welcome.php')) {
            wp_enqueue_style(
                'tbb-forums-style',
                TBB_FORUMS_URL . 'assets/css/forums.css',
                array(),
                TBB_FORUMS_VERSION
            );
        }
    }
    
    public function enqueue_scripts() {
        if (is_singular(array('tbb_forum', 'tbb_forum_post'))) {
            wp_enqueue_script(
                'tbb-forums-script',
                TBB_FORUMS_URL . 'assets/js/forums.js',
                array('jquery'),
                TBB_FORUMS_VERSION,
                true
            );
            
            wp_localize_script('tbb-forums-script', 'tbbForums', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('tbb_forum_nonce'),
                'strings' => array(
                    'posting' => __('Posting...', 'tbb-forums'),
                    'success' => __('Posted successfully!', 'tbb-forums'),
                    'error' => __('An error occurred. Please try again.', 'tbb-forums'),
                )
            ));
        }
    }
}

