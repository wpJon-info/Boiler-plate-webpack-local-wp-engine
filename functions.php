<?php
/**
 * duinav functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package duinav
 */

if ( ! defined( '_S_VERSION' ) ) {
	// Replace the version number of the theme on each release.
	define( '_S_VERSION', '1.0.0' );
}

/**
 * Sets up theme defaults and registers support for various WordPress features.
 *
 * Note that this function is hooked into the after_setup_theme hook, which
 * runs before the init hook. The init hook is too late for some features, such
 * as indicating support for post thumbnails.
 */
function duinav_setup() {
	/*
		* Make theme available for translation.
		* Translations can be filed in the /languages/ directory.
		* If you're building a theme based on duinav, use a find and replace
		* to change 'duinav' to the name of your theme in all the template files.
		*/
	load_theme_textdomain( 'duinav', get_template_directory() . '/languages' );

	// Add default posts and comments RSS feed links to head.
	add_theme_support( 'automatic-feed-links' );

	/*
		* Let WordPress manage the document title.
		* By adding theme support, we declare that this theme does not use a
		* hard-coded <title> tag in the document head, and expect WordPress to
		* provide it for us.
		*/
	add_theme_support( 'title-tag' );

	/*
		* Enable support for Post Thumbnails on posts and pages.
		*
		* @link https://developer.wordpress.org/themes/functionality/featured-images-post-thumbnails/
		*/
	add_theme_support( 'post-thumbnails' );

	// This theme uses wp_nav_menu() in one location.
	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'duinav' ),
		)
	);

	/*
		* Switch default core markup for search form, comment form, and comments
		* to output valid HTML5.
		*/
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Set up the WordPress core custom background feature.
	add_theme_support(
		'custom-background',
		apply_filters(
			'duinav_custom_background_args',
			array(
				'default-color' => 'ffffff',
				'default-image' => '',
			)
		)
	);

	// Add theme support for selective refresh for widgets.
	add_theme_support( 'customize-selective-refresh-widgets' );

	/**
	 * Add support for core custom logo.
	 *
	 * @link https://codex.wordpress.org/Theme_Logo
	 */
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 250,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);
}
add_action( 'after_setup_theme', 'duinav_setup' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 *
 * Priority 0 to make it available to lower priority callbacks.
 *
 * @global int $content_width
 */
function duinav_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'duinav_content_width', 640 );
}
add_action( 'after_setup_theme', 'duinav_content_width', 0 );

/**
 * Register widget area.
 *
 * @link https://developer.wordpress.org/themes/functionality/sidebars/#registering-a-sidebar
 */
function duinav_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'duinav' ),
			'id'            => 'sidebar-1',
			'description'   => esc_html__( 'Add widgets here.', 'duinav' ),
			'before_widget' => '<section id="%1$s" class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'duinav_widgets_init' );

/**
 * Enqueue scripts and styles with modern build process
 */
function duinav_scripts() {
	// Load main compiled CSS from build process
	$css_asset_file = get_theme_file_path( 'public/css/style.asset.php' );
	if (file_exists($css_asset_file)) {
		$css_asset = include $css_asset_file;
		wp_enqueue_style( 
			'duinav-style', 
			get_theme_file_uri( 'public/css/style-style.css' ),
			$css_asset['dependencies'],
			$css_asset['version']
		);
	} else {
		// Fallback to original style.css if build hasn't run yet
		wp_enqueue_style( 'duinav-style', get_stylesheet_uri(), array(), _S_VERSION );
	}
	
	// Handle RTL styles
	wp_style_add_data( 'duinav-style', 'rtl', 'replace' );
	
	// Load main compiled JavaScript from build process
	$js_asset_file = get_theme_file_path( 'public/js/theme.asset.php' );
	if (file_exists($js_asset_file)) {
		$js_asset = include $js_asset_file;
		wp_enqueue_script( 
			'duinav-theme-script', 
			get_theme_file_uri( 'public/js/theme.js' ),
			$js_asset['dependencies'],
			$js_asset['version'],
			true 
		);
		
		// Localize script for AJAX functionality
		wp_localize_script( 'duinav-theme-script', 'duinavAjax', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('duinav_ajax_nonce'),
			'currentPage' => get_page_template_slug()
		));
	}
	
	// Load header JavaScript (global - loads on all pages)
	$header_js_asset_file = get_theme_file_path( 'public/js/header.asset.php' );
	if (file_exists($header_js_asset_file)) {
		$header_js_asset = include $header_js_asset_file;
		wp_enqueue_script( 
			'duinav-header-script', 
			get_theme_file_uri( 'public/js/header.js' ),
			$header_js_asset['dependencies'],
			$header_js_asset['version'],
			true 
		);
	}
	
	// Load page-specific assets
	duinav_enqueue_page_specific_assets();
	
	// Keep existing navigation script for now (you can move this to theme.js later)
	wp_enqueue_script( 'duinav-navigation', get_template_directory_uri() . '/js/navigation.js', array(), _S_VERSION, true );

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'duinav_scripts' );

/**
 * Enqueue page-specific assets based on current page/template
 */
function duinav_enqueue_page_specific_assets() {
	// Homepage assets
	if ( is_front_page() || is_home() ) {
		duinav_enqueue_page_asset( 'home' );
	}
	
	// Dashboard page assets (customize this condition based on your dashboard page setup)
	if ( is_page_template( 'page-dashboard.php' ) || 
		 is_page( 'dashboard' ) || 
		 ( is_page() && get_post_field( 'post_name' ) === 'dashboard' ) ) {
		duinav_enqueue_page_asset( 'dashboard' );
	}
	
	// Login page assets
	if ( is_page_template( 'page-login.php' ) || 
		 is_page( 'login' ) || 
		 ( is_page() && get_post_field( 'post_name' ) === 'login' ) ) {
		duinav_enqueue_page_asset( 'login' );
	}
	
	// Signup page assets
	if ( is_page_template( 'page-signup.php' ) || 
		 is_page( 'signup' ) || 
		 is_page( 'register' ) ||
		 ( is_page() && in_array( get_post_field( 'post_name' ), array( 'signup', 'register' ) ) ) ) {
		duinav_enqueue_page_asset( 'signup' );
	}
}

/**
 * Helper function to enqueue page-specific CSS and JS
 * 
 * @param string $page_name The page name (home, dashboard, login, signup)
 */
function duinav_enqueue_page_asset( $page_name ) {
	// Enqueue page-specific CSS
	$css_asset_file = get_theme_file_path( "public/css/pages/{$page_name}.asset.php" );
	if ( file_exists( $css_asset_file ) ) {
		$css_asset = include $css_asset_file;
		wp_enqueue_style( 
			"duinav-{$page_name}-style", 
			get_theme_file_uri( "public/css/pages/{$page_name}.css" ),
			array_merge( array( 'duinav-style' ), $css_asset['dependencies'] ),
			$css_asset['version']
		);
	}
	
	// Enqueue page-specific JavaScript
	$js_asset_file = get_theme_file_path( "public/js/pages/{$page_name}.asset.php" );
	if ( file_exists( $js_asset_file ) ) {
		$js_asset = include $js_asset_file;
		wp_enqueue_script( 
			"duinav-{$page_name}-script", 
			get_theme_file_uri( "public/js/pages/{$page_name}.js" ),
			array_merge( array( 'duinav-theme-script' ), $js_asset['dependencies'] ),
			$js_asset['version'],
			true 
		);
		
		// Add page-specific localized data if needed
		$page_data = apply_filters( "duinav_{$page_name}_script_data", array(
			'pageName' => $page_name,
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce("duinav_{$page_name}_nonce")
		));
		
		wp_localize_script( "duinav-{$page_name}-script", "duinav" . ucfirst($page_name) . "Data", $page_data );
	}
}

/**
 * Enqueue block editor assets
 */
function duinav_editor_assets() {
	// Editor JavaScript
	$js_asset_file = get_theme_file_path( 'public/js/editor.asset.php' );
	if (file_exists($js_asset_file)) {
		$js_asset = include $js_asset_file;
		wp_enqueue_script(
			'duinav-editor-script',
			get_theme_file_uri( 'public/js/editor.js' ),
			$js_asset['dependencies'],
			$js_asset['version'],
			true
		);
	}
	
	// Editor CSS
	$css_asset_file = get_theme_file_path( 'public/css/editor.asset.php' );
	if (file_exists($css_asset_file)) {
		$css_asset = include $css_asset_file;
		wp_enqueue_style(
			'duinav-editor-style',
			get_theme_file_uri( 'public/css/editor.css' ),
			$css_asset['dependencies'],
			$css_asset['version']
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'duinav_editor_assets' );

/**
 * Add editor styles
 */
function duinav_add_editor_styles() {
	$editor_css = get_theme_file_path( 'public/css/editor.css' );
	if (file_exists($editor_css)) {
		add_editor_style( 'public/css/editor.css' );
	}
}
add_action( 'after_setup_theme', 'duinav_add_editor_styles' );

/**
 * Add body classes for easier page-specific styling
 */
function duinav_body_classes( $classes ) {
	// Add page-specific body classes
	if ( is_front_page() || is_home() ) {
		$classes[] = 'page-home';
	}
	
	if ( is_page_template( 'page-dashboard.php' ) || is_page( 'dashboard' ) ) {
		$classes[] = 'page-dashboard';
	}
	
	if ( is_page_template( 'page-login.php' ) || is_page( 'login' ) ) {
		$classes[] = 'page-login';
	}
	
	if ( is_page_template( 'page-signup.php' ) || is_page( 'signup' ) || is_page( 'register' ) ) {
		$classes[] = 'page-signup';
	}
	
	return $classes;
}
add_filter( 'body_class', 'duinav_body_classes' );

/**
 * AJAX handler example for page-specific functionality
 */
function duinav_ajax_handler() {
	// Verify nonce
	if ( ! wp_verify_nonce( $_POST['nonce'], 'duinav_ajax_nonce' ) ) {
		wp_die( 'Security check failed' );
	}
	
	$action_type = sanitize_text_field( $_POST['action_type'] );
	
	switch ( $action_type ) {
		case 'dashboard_data':
			// Handle dashboard-specific AJAX requests
			$response = array(
				'success' => true,
				'data' => 'Dashboard data here'
			);
			break;
			
		case 'login_validation':
			// Handle login form validation
			$response = array(
				'success' => true,
				'message' => 'Login validation passed'
			);
			break;
			
		default:
			$response = array(
				'success' => false,
				'message' => 'Unknown action'
			);
	}
	
	wp_send_json( $response );
}
add_action( 'wp_ajax_duinav_ajax_handler', 'duinav_ajax_handler' );
add_action( 'wp_ajax_nopriv_duinav_ajax_handler', 'duinav_ajax_handler' );

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Functions which enhance the theme by hooking into WordPress.
 */
require get_template_directory() . '/inc/template-functions.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Load Jetpack compatibility file.
 */
if ( defined( 'JETPACK__VERSION' ) ) {
	require get_template_directory() . '/inc/jetpack.php';
}