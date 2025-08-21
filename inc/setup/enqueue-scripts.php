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
    $css_file = $theme_dir . '/build/style-style-index.css';
    
    if (file_exists($css_file)) {
        wp_enqueue_style(
            'duinav-style',
            get_theme_file_uri('build/style-style-index.css'),
            array(),
            filemtime($css_file)
        );
    } else {
        // Fallback to theme root style.css if compiled version doesn't exist
        wp_enqueue_style('duinav-style', get_stylesheet_uri(), array(), _S_VERSION);
    }





    
    // Load main compiled JavaScript
    $js_asset_file = $theme_dir . '/build/js/theme.asset.php';
    $js_file = $theme_dir . '/build/js/theme.js';
    
    if (file_exists($js_asset_file) && file_exists($js_file)) {
        $js_asset = include $js_asset_file;
        wp_enqueue_script(
            'duinav-theme-script',
            get_theme_file_uri('build/js/theme.js'),
            $js_asset['dependencies'],
            $js_asset['version'],
            true
        );
        
        // Always localize script with AJAX data
        wp_localize_script('duinav-theme-script', 'duinavThemeData', array(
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

    // Password Reset Confirmed page assets
    if (is_page_template('page-password-reset-confirmed.php') || is_page('password-reset-confirmed')) {
        duinav_enqueue_page_asset('password-reset-confirmed');
    }
    
    // Dashboard page assets - UPDATED to include state posts
    if (is_page_template('page-dashboard.php') || 
        is_page('dashboard') || 
        (is_page() && get_post_field('post_name') === 'dashboard') ||
        is_singular('duinav_state')) { // NEW: Load dashboard assets for state posts
        
        duinav_enqueue_page_asset('dashboard');
    }
    
    // Single Lesson page assets - UPDATED
    if (is_singular('lesson') || is_singular('duinav_lesson')) {
        // Enqueue the single-lesson styles and JS
        duinav_enqueue_page_asset('single-lesson');
    }
    
    // Leads page assets
    if (is_page_template('page-leads.php') || 
        is_page('leads') || 
        (is_page() && get_post_field('post_name') === 'leads')) {
        
        duinav_enqueue_page_asset('leads');
    }
    
    // Front page assets
    if (is_front_page()) {
        duinav_enqueue_page_asset('front-page');
    }

    // Blog/home page assets (if different from front page)
    if (is_home() && !is_front_page()) {
        duinav_enqueue_page_asset('home');
    }
    
    if (is_page_template('page-login.php') || is_page('login')) {
        duinav_enqueue_page_asset('login');
    }
    
    if (is_page_template('page-signup.php') || is_page('signup') || is_page('register')) {
        duinav_enqueue_page_asset('signup');
    }
    
    // Footer page template assets
    if (is_page_template('page-templates/footer-page.php')) {
        duinav_enqueue_page_asset('footer-page');
    }
    
    // Lost password page assets
    if (is_page_template('page-lost-password.php') || is_page('lost-password')) {
        duinav_enqueue_page_asset('lost-password');
    }
    
    // Reset password page assets
    if (is_page_template('page-reset-password.php') || is_page('reset-password')) {
        duinav_enqueue_page_asset('reset-password');
    }
    
    // Upgrade page assets
    if (is_page_template('page-upgrade.php') || is_page('upgrade') || is_page('unlock')) {
        duinav_enqueue_page_asset('upgrade');
    }
    
    // WooCommerce Checkout page assets
    if (is_page_template('page-checkout-woocommerce.php') || 
        is_page('checkout') || 
        (function_exists('is_checkout') && is_checkout())) {
        
        duinav_enqueue_page_asset('checkout-woocommerce');
    }
}

/**
 * Helper function to enqueue page-specific CSS and JS
 */
function duinav_enqueue_page_asset($page_name) {
    $theme_dir = get_template_directory();
    
    // Enqueue page-specific CSS
    $css_asset_file = $theme_dir . "/build/pages/{$page_name}.asset.php";
    $css_file = $theme_dir . "/build/pages/{$page_name}.css";
    
    if (file_exists($css_asset_file) && file_exists($css_file)) {
        $css_asset = include $css_asset_file;
        wp_enqueue_style(
            "duinav-{$page_name}-style",
            get_theme_file_uri("build/pages/{$page_name}.css"),
            array_merge(array('duinav-style'), $css_asset['dependencies']),
            $css_asset['version']
        );
    }
    
    // Enqueue page-specific JavaScript
    $js_asset_file = $theme_dir . "/build/js/pages/{$page_name}.asset.php";
    $js_file = $theme_dir . "/build/js/pages/{$page_name}.js";
    
    if (file_exists($js_asset_file) && file_exists($js_file)) {
        $js_asset = include $js_asset_file;
        wp_enqueue_script(
            "duinav-{$page_name}-script",
            get_theme_file_uri("build/js/pages/{$page_name}.js"),
            array(), // Using vanilla JS - no jQuery dependency
            $js_asset['version'],
            true
        );
        
        // Add localized data for interactive pages (skip leads for static demo)
        if ($page_name !== 'leads') {
            // Determine state ID if we're on a state post
            $state_id = null;
            if (is_singular('duinav_state')) {
                $state_id = get_the_ID();
            }
            
            // Get user progress data safely (with state context if applicable)
            $user_progress = array();
            if (function_exists('duinav_get_user_progress') && is_user_logged_in()) {
                $user_progress = duinav_get_user_progress(get_current_user_id(), $state_id);
            }
            
            // Use specific variable names for each page
            $localize_var = '';
            $localize_data = array(
                'pageName' => $page_name,
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                'userId' => get_current_user_id(),
                'userProgress' => $user_progress,
                'stateId' => $state_id, // NEW: Include state ID for AJAX calls
                'isStatePage' => is_singular('duinav_state') // NEW: Flag for JS to know context
            );
            
            switch($page_name) {
                case 'dashboard':
                    $localize_var = 'duinavDashboardData';
                    // Add state-specific data if on a state post
                    if (is_singular('duinav_state')) {
                        $localize_data['stateTitle'] = get_the_title();
                        $localize_data['stateCode'] = get_field('state_selector');
                    }
                    $localize_data['logoutUrl'] = duinav_get_custom_logout_url();
                    
                    // Add upgrade URL and user role info for locked content handling
                    $localize_data['upgradeUrl'] = function_exists('duinav_get_upgrade_url') ? duinav_get_upgrade_url() : home_url('/upgrade/');
                    $localize_data['isUserA'] = function_exists('duinav_is_user_a') ? duinav_is_user_a() : false;
                    $localize_data['isUserB'] = function_exists('duinav_is_user_b') ? duinav_is_user_b() : false;
                    break;
                    
                case 'single-lesson':
                    $localize_var = 'duinavSingleLessonData';
                    $localize_data['lessonId'] = get_the_ID();
                    $localize_data['debug'] = WP_DEBUG;
                    break;
                    
                case 'login':
                    $localize_var = 'duinavLoginData';
                    // This is what your login.js expects
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'homeUrl' => home_url(),
                        'dashboardUrl' => function_exists('duinav_get_dashboard_url') ? duinav_get_dashboard_url() : home_url('/dashboard/')
                    );
                    break;
                    
                case 'signup':
                    $localize_var = 'duinavSignupData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'homeUrl' => home_url(),
                        'loginUrl' => get_permalink(get_page_by_path('login'))
                    );
                    break;
                    
                case 'footer-page':
                    $localize_var = 'duinavFooterPageData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'pageId' => get_the_ID(),
                        'homeUrl' => home_url()
                    );
                    break;
                    
                case 'lost-password':
                    $localize_var = 'duinavLostPasswordData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'homeUrl' => home_url(),
                        'loginUrl' => get_permalink(get_page_by_path('login'))
                    );
                    break;
                    
                case 'reset-password':
                    $localize_var = 'duinavResetPasswordData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'homeUrl' => home_url(),
                        'loginUrl' => get_permalink(get_page_by_path('login'))
                    );
                    break;
                    
                case 'password-reset-confirmed':
                    $localize_var = 'duinavPasswordResetConfirmedData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'homeUrl' => home_url(),
                        'loginUrl' => get_permalink(get_page_by_path('login'))
                    );
                    break;
                    
                case 'upgrade':
                    $localize_var = 'duinavUpgradeData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('upgrade_nonce'),
                        'isLoggedIn' => is_user_logged_in(),
                        'isUserA' => function_exists('duinav_is_user_a') ? duinav_is_user_a() : false,
                        'isUserB' => function_exists('duinav_is_user_b') ? duinav_is_user_b() : false,
                        'homeUrl' => home_url(),
                        'loginUrl' => get_permalink(get_page_by_path('login')),
                        'dashboardUrl' => function_exists('duinav_get_dashboard_url') ? duinav_get_dashboard_url() : home_url('/dashboard/')
                    );
                    break;
                    
                case 'checkout-woocommerce':
                    $localize_var = 'duinavCheckoutData';
                    $localize_data = array(
                        'ajaxurl' => admin_url('admin-ajax.php'),
                        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
                        'homeUrl' => home_url(),
                        'dashboardUrl' => function_exists('duinav_get_dashboard_url') ? duinav_get_dashboard_url() : home_url('/dashboard/'),
                        'isLoggedIn' => is_user_logged_in(),
                        'isUserA' => function_exists('duinav_is_user_a') ? duinav_is_user_a() : false,
                        'isUserB' => function_exists('duinav_is_user_b') ? duinav_is_user_b() : false
                    );
                    
                    // Add WooCommerce specific data if WooCommerce is active
                    if (class_exists('WooCommerce')) {
                        $localize_data['wc_checkout_params'] = array(
                            'ajax_url' => WC()->ajax_url(),
                            'checkout_nonce' => wp_create_nonce('woocommerce-process_checkout')
                        );
                    }
                    break;
                    
                default:
                    $localize_var = "duinav" . ucfirst($page_name) . "Data";
            }
            
            wp_localize_script("duinav-{$page_name}-script", $localize_var, $localize_data);
        }
        // Leads page gets no wp_localize_script - pure static demo
    }
}