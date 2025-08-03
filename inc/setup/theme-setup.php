<?php
/**
 * Theme Setup and Configuration
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function duinav_setup() {
    // Make theme available for translation
    load_theme_textdomain('duinav', get_template_directory() . '/languages');

    // Add default posts and comments RSS feed links to head
    add_theme_support('automatic-feed-links');

    // Let WordPress manage the document title
    add_theme_support('title-tag');

    // Enable support for Post Thumbnails on posts and pages
    add_theme_support('post-thumbnails');

    // Register navigation menus
    register_nav_menus(array(
        'menu-1' => esc_html__('Primary', 'duinav'),
    ));

    // Switch default core markup for search form, comment form, and comments
    // to output valid HTML5
    add_theme_support('html5', array(
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ));

    // Set up the WordPress core custom background feature
    add_theme_support('custom-background', apply_filters('duinav_custom_background_args', array(
        'default-color' => 'ffffff',
        'default-image' => '',
    )));

    // Add theme support for selective refresh for widgets
    add_theme_support('customize-selective-refresh-widgets');

    // Add support for core custom logo
    add_theme_support('custom-logo', array(
        'height'      => 250,
        'width'       => 250,
        'flex-width'  => true,
        'flex-height' => true,
    ));
}
add_action('after_setup_theme', 'duinav_setup');

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 */
function duinav_content_width() {
    $GLOBALS['content_width'] = apply_filters('duinav_content_width', 640);
}
add_action('after_setup_theme', 'duinav_content_width', 0);

/**
 * Add body classes for different page types
 */
function duinav_body_classes($classes) {
    if (is_front_page() || is_home()) {
        $classes[] = 'page-home';
    }
    
    if (is_page_template('page-dashboard.php') || is_page('dashboard')) {
        $classes[] = 'page-dashboard';
    }
    
    if (is_page_template('page-login.php') || is_page('login')) {
        $classes[] = 'page-login';
    }
    
    if (is_page_template('page-signup.php') || is_page('signup') || is_page('register')) {
        $classes[] = 'page-signup';
    }
    
    return $classes;
}
add_filter('body_class', 'duinav_body_classes');