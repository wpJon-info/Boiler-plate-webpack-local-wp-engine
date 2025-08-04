<?php
/**
 * Asset Management - Scripts and Styles
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enqueue scripts and styles with modern build process
 */
function duinav_scripts() {
    // Load main compiled CSS
    $theme_dir = get_template_directory();
    $css_asset_file = $theme_dir . '/public/style-style.asset.php';
    $css_file = $theme_dir . '/public/style-style-style.css';
    
    if (file_exists($css_asset_file) && file_exists($css_file)) {
        $css_asset = include $css_asset_file;
        wp_enqueue_style(
            'duinav-style',
            get_theme_file_uri('public/style-style-style.css'),
            $css_asset['dependencies'],
            $css_asset['version']
        );
    } else {
        wp_enqueue_style('duinav-style', get_stylesheet_uri(), array(), _S_VERSION);
    }
    
    // Load main compiled JavaScript
    $js_asset_file = $theme_dir . '/public/js/theme.asset.php';
    $js_file = $theme_dir . '/public/js/theme.js';
    
    if (file_exists($js_asset_file) && file_exists($js_file)) {
        $js_asset = include $js_asset_file;
        wp_enqueue_script(
            'duinav-theme-script',
            get_theme_file_uri('public/js/theme.js'),
            $js_asset['dependencies'],
            $js_asset['version'],
            true
        );
        
        // Always localize script with AJAX data
        wp_localize_script('duinav-theme-script', 'duinavDashboardData', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('duinav_ajax_nonce'),
            'currentPage' => get_page_template_slug(),
            'userId' => get_current_user_id()
        ));
    }
    
    // Load page-specific assets
    duinav_enqueue_page_specific_assets();
    
    // Keep existing navigation script
    wp_enqueue_script('duinav-navigation', get_template_directory_uri() . '/js/navigation.js', array(), _S_VERSION, true);

    // Comment reply script for threaded comments
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
}
add_action('wp_enqueue_scripts', 'duinav_scripts');

/**
 * Enqueue page-specific assets based on current page/template
 */
function duinav_enqueue_page_specific_assets() {
    $theme_dir = get_template_directory();
    
    // Dashboard page assets
    if (is_page_template('page-dashboard.php') || 
        is_page('dashboard') || 
        (is_page() && get_post_field('post_name') === 'dashboard')) {
        
        duinav_enqueue_page_asset('dashboard');
        
        // Ensure dashboard gets AJAX data even if no separate JS file
        if (!wp_script_is('duinav-theme-script', 'enqueued')) {
            wp_enqueue_script('duinav-dashboard-ajax', get_template_directory_uri() . '/js/navigation.js', array('jquery'), _S_VERSION, true);
            wp_localize_script('duinav-dashboard-ajax', 'duinavDashboardData', array(
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                'userId' => get_current_user_id(),
                'userProgress' => function_exists('duinav_get_user_progress') ? duinav_get_user_progress(get_current_user_id()) : array()
            ));
        }
    }
    
    // Lesson page assets (for your single-lesson.php template)
    if (is_singular('duinav_lesson')) {
        duinav_enqueue_page_asset('video-lessons');
    }
    
    // Legacy lesson support (if you have old lesson posts)
    if (is_singular('lesson')) {
        duinav_enqueue_page_asset('video-lessons');
    }
    
    // Leads page assets
    if (is_page_template('page-leads.php') || 
        is_page('leads') || 
        (is_page() && get_post_field('post_name') === 'leads')) {
        
        duinav_enqueue_page_asset('leads');
    }
    
    // Other page assets
    if (is_front_page() || is_home()) {
        duinav_enqueue_page_asset('home');
    }
    
    if (is_page_template('page-login.php') || is_page('login')) {
        duinav_enqueue_page_asset('login');
    }
    
    if (is_page_template('page-signup.php') || is_page('signup') || is_page('register')) {
        duinav_enqueue_page_asset('signup');
    }
}

/**
 * Helper function to enqueue page-specific CSS and JS
 */
function duinav_enqueue_page_asset($page_name) {
    $theme_dir = get_template_directory();
    
    // Enqueue page-specific CSS
    $css_asset_file = $theme_dir . "/public/pages/{$page_name}.asset.php";
    $css_file = $theme_dir . "/public/pages/{$page_name}.css";
    
    if (file_exists($css_asset_file) && file_exists($css_file)) {
        $css_asset = include $css_asset_file;
        wp_enqueue_style(
            "duinav-{$page_name}-style",
            get_theme_file_uri("public/pages/{$page_name}.css"),
            array_merge(array('duinav-style'), $css_asset['dependencies']),
            $css_asset['version']
        );
    }
    
    // Enqueue page-specific JavaScript
    $js_asset_file = $theme_dir . "/public/js/pages/{$page_name}.asset.php";
    $js_file = $theme_dir . "/public/js/pages/{$page_name}.js";
    
    if (file_exists($js_asset_file) && file_exists($js_file)) {
        $js_asset = include $js_asset_file;
        wp_enqueue_script(
            "duinav-{$page_name}-script",
            get_theme_file_uri("public/js/pages/{$page_name}.js"),
            array(), // Using vanilla JS - no jQuery dependency
            $js_asset['version'],
            true
        );
        
        // Add localized data for interactive pages (skip leads for static demo)
        if ($page_name !== 'leads') {
            // Get user progress data safely
            $user_progress = array();
            if (function_exists('duinav_get_user_progress') && is_user_logged_in()) {
                $user_progress = duinav_get_user_progress(get_current_user_id());
            }
            
            wp_localize_script("duinav-{$page_name}-script", "duinav" . ucfirst($page_name) . "Data", array(
                'pageName' => $page_name,
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                'userId' => get_current_user_id(),
                'userProgress' => $user_progress
            ));
        }
        // Leads page gets no wp_localize_script - pure static demo
    }
}