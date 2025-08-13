<?php
/**
 * Menus and Widgets Setup
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register widget areas
 */
function duinav_widgets_init() {
    register_sidebar(array(
        'name'          => esc_html__('Sidebar', 'duinav'),
        'id'            => 'sidebar-1',
        'description'   => esc_html__('Add widgets here.', 'duinav'),
        'before_widget' => '<section id="%1$s" class="widget %2$s">',
        'after_widget'  => '</section>',
        'before_title'  => '<h2 class="widget-title">',
        'after_title'   => '</h2>',
    ));
}
add_action('widgets_init', 'duinav_widgets_init');


/**
 * Register navigation menus
 */
function duinav_register_nav_menus() {
    register_nav_menus( array(
        'primary' => esc_html__( 'Primary Menu', 'duinav' ),
        'footer'  => esc_html__( 'Footer Menu', 'duinav' ),
    ) );
}
add_action( 'after_setup_theme', 'duinav_register_nav_menus' );