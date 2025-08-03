<?php
/**
 * duinav functions and definitions - Enhanced with User-Specific Progress (No Locking)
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
 */
function duinav_setup() {
	load_theme_textdomain( 'duinav', get_template_directory() . '/languages' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );

	register_nav_menus(
		array(
			'menu-1' => esc_html__( 'Primary', 'duinav' ),
		)
	);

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

	add_theme_support( 'customize-selective-refresh-widgets' );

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

function duinav_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'duinav_content_width', 640 );
}
add_action( 'after_setup_theme', 'duinav_content_width', 0 );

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
	// Load main compiled CSS
	$css_asset_file = get_theme_file_path( 'public/style-style.asset.php' );
	if (file_exists($css_asset_file)) {
		$css_asset = include $css_asset_file;
		wp_enqueue_style( 
			'duinav-style', 
			get_theme_file_uri( 'public/style-style.css' ),
			$css_asset['dependencies'],
			$css_asset['version']
		);
	} else {
		wp_enqueue_style( 'duinav-style', get_stylesheet_uri(), array(), _S_VERSION );
	}
	
	// Handle RTL styles
	if (file_exists(get_theme_file_path('public/style-style-rtl.css'))) {
		wp_enqueue_style( 
			'duinav-style-rtl', 
			get_theme_file_uri( 'public/style-style-rtl.css' ),
			array('duinav-style'),
			_S_VERSION
		);
		wp_style_add_data( 'duinav-style-rtl', 'rtl', 'replace' );
	}
	
	// Load main compiled JavaScript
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
		
		// FIXED: Use 'duinavDashboardData' to match your JavaScript
		wp_localize_script( 'duinav-theme-script', 'duinavDashboardData', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('duinav_ajax_nonce'),
			'currentPage' => get_page_template_slug(),
			'userId' => get_current_user_id()
		));
	}
	
	// Load header JavaScript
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
	
	// Keep existing navigation script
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

	// Lesson post type assets - ADD THIS
	if ( is_singular( 'lesson' ) ) {
		duinav_enqueue_page_asset( 'video-lessons' );
	}
	
	// Dashboard page assets - FIXED AJAX DATA
	if ( is_page_template( 'page-dashboard.php' ) || 
		 is_page( 'dashboard' ) || 
		 ( is_page() && get_post_field( 'post_name' ) === 'dashboard' ) ) {
		duinav_enqueue_page_asset( 'dashboard' );
		
		// Ensure dashboard script gets the right AJAX data
		wp_enqueue_script( 'dashboard-ajax', get_template_directory_uri() . '/js/dashboard.js', array('jquery'), _S_VERSION, true );
		wp_localize_script( 'dashboard-ajax', 'duinavDashboardData', array(
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('duinav_ajax_nonce'),
			'userId' => get_current_user_id(),
			'userProgress' => duinav_get_user_progress(get_current_user_id())
		));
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
 */
function duinav_enqueue_page_asset( $page_name ) {
	// Enqueue page-specific CSS
	$css_asset_file = get_theme_file_path( "public/pages/{$page_name}.asset.php" );
	if ( file_exists( $css_asset_file ) ) {
		$css_asset = include $css_asset_file;
		wp_enqueue_style( 
			"duinav-{$page_name}-style", 
			get_theme_file_uri( "public/pages/{$page_name}.css" ),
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
		
		// Add page-specific localized data with user-specific information
		$page_data = apply_filters( "duinav_{$page_name}_script_data", array(
			'pageName' => $page_name,
			'ajaxurl' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce("duinav_{$page_name}_nonce"),
			'userId' => get_current_user_id(),
			'userProgress' => duinav_get_user_progress(get_current_user_id())
		));
		
		wp_localize_script( "duinav-{$page_name}-script", "duinav" . ucfirst($page_name) . "Data", $page_data );
	}
}

/**
 * Enqueue block editor assets
 */
function duinav_editor_assets() {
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
	
	$css_asset_file = get_theme_file_path( 'public/editor.asset.php' );
	if (file_exists($css_asset_file)) {
		$css_asset = include $css_asset_file;
		wp_enqueue_style(
			'duinav-editor-style',
			get_theme_file_uri( 'public/editor.css' ),
			$css_asset['dependencies'],
			$css_asset['version']
		);
	}
}
add_action( 'enqueue_block_editor_assets', 'duinav_editor_assets' );

function duinav_add_editor_styles() {
	$editor_css = get_theme_file_path( 'public/editor.css' );
	if (file_exists($editor_css)) {
		add_editor_style( 'public/editor.css' );
	}
}
add_action( 'after_setup_theme', 'duinav_add_editor_styles' );

function duinav_body_classes( $classes ) {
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

// ===============================
// USER-SPECIFIC PROGRESS FUNCTIONALITY
// ===============================

/**
 * Get user's course progress
 */
function duinav_get_user_progress($user_id) {
	if (!$user_id) {
		return array();
	}
	
	$progress = get_user_meta($user_id, 'duinav_course_progress', true);
	
	if (!$progress || !is_array($progress)) {
		// Initialize default progress structure
		$progress = array(
			'lessons' => array(), // lesson completion by module
			'modules' => array(), // module completion status
			'overall' => array(
				'completed_modules' => 0,
				'total_modules' => 8,
				'percentage' => 0,
				'last_updated' => current_time('timestamp')
			)
		);
		
		// Save default progress
		update_user_meta($user_id, 'duinav_course_progress', $progress);
	}
	
	return $progress;
}

/**
 * Update user's lesson progress
 */
function duinav_update_lesson_progress($user_id, $module_id, $lesson_id, $completed) {
	$progress = duinav_get_user_progress($user_id);
	
	// Update lesson completion
	if (!isset($progress['lessons'][$module_id])) {
		$progress['lessons'][$module_id] = array();
	}
	
	$progress['lessons'][$module_id][$lesson_id] = (bool) $completed;
	
	// Recalculate module progress
	$progress = duinav_recalculate_progress($progress, $user_id);
	
	// Save updated progress
	$result = update_user_meta($user_id, 'duinav_course_progress', $progress);
	
	// Debug logging
	error_log("DUINAV: Saving progress for user {$user_id}, result: " . ($result ? 'success' : 'failed'));
	error_log("DUINAV: Progress data: " . print_r($progress, true));
	
	return $progress;
}

/**
 * Recalculate overall progress based on lesson completion
 */
function duinav_recalculate_progress($progress, $user_id) {
	// Get module structure (you might want to store this in options or constants)
	$modules_structure = duinav_get_modules_structure();
	
	$completed_modules = 0;
	$total_lessons = 0;
	$completed_lessons = 0;
	
	foreach ($modules_structure as $module_id => $module) {
		if (empty($module['lessons'])) continue;
		
		$module_lessons = count($module['lessons']);
		$module_completed_lessons = 0;
		
		// Count completed lessons in this module
		if (isset($progress['lessons'][$module_id])) {
			foreach ($progress['lessons'][$module_id] as $lesson_completed) {
				if ($lesson_completed) {
					$module_completed_lessons++;
					$completed_lessons++;
				}
			}
		}
		
		$total_lessons += $module_lessons;
		
		// Update module completion status
		$module_percentage = $module_lessons > 0 ? ($module_completed_lessons / $module_lessons) * 100 : 0;
		$progress['modules'][$module_id] = array(
			'percentage' => round($module_percentage),
			'completed_lessons' => $module_completed_lessons,
			'total_lessons' => $module_lessons,
			'status' => duinav_determine_module_status($module_id, $module_percentage, $progress['modules'])
		);
		
		// Count as completed if 100%
		if ($module_percentage >= 100) {
			$completed_modules++;
		}
	}
	
	// Update overall progress
	$overall_percentage = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
	
	$progress['overall'] = array(
		'completed_modules' => $completed_modules,
		'total_modules' => count($modules_structure),
		'percentage' => $overall_percentage,
		'completed_lessons' => $completed_lessons,
		'total_lessons' => $total_lessons,
		'last_updated' => current_time('timestamp')
	);
	
	return $progress;
}

/**
 * Determine module status based on completion - SIMPLIFIED (No Locking)
 */
function duinav_determine_module_status($module_id, $percentage, $modules_progress) {
	// All modules are always available - no locking
	return $percentage >= 100 ? 'completed' : ($percentage > 0 ? 'current' : 'current');
}

/**
 * Get modules structure - you can customize this based on your needs
 */
function duinav_get_modules_structure() {
	return array(
		1 => array(
			'title' => 'Personalized Assessment & Action Plan',
			'description' => 'Complete questionnaire and receive your customized roadmap',
			'lessons' => array(
				0 => 'Complete Initial Assessment',
				1 => 'Review Your Personalized Plan', 
				2 => 'Download Action Checklist'
			)
		),
		2 => array(
			'title' => 'Emergency "Getting Started" Checklist',
			'description' => 'Critical first 10 days to protect your driving privileges',
			'lessons' => array(
				0 => 'Understanding Your Timeline',
				1 => 'DMV Hearing Request',
				2 => 'License Protection Strategies', 
				3 => 'Emergency Contact List'
			)
		),
		3 => array(
			'title' => 'Vetted Resource Directory',
			'description' => 'Pre-approved DUI schools, IID providers, and applications',
			'lessons' => array(
				0 => 'DUI School Directory',
				1 => 'IID Provider Comparison'
			)
		),
		4 => array(
			'title' => 'Sanctions & Reinstatement Masterclass',
			'description' => 'Understanding fines, penalties, and license reinstatement',
			'lessons' => array(
				0 => 'Fine Structure Overview',
				1 => 'License Suspension Process',
				2 => 'Reinstatement Requirements',
				3 => 'Payment Plan Options',
				4 => 'Timeline Planning'
			)
		),
		5 => array(
			'title' => 'Ignition Interlock Device (IID) Complete Guide',
			'description' => 'Everything you need to know about IID requirements and installation',
			'lessons' => array(
				0 => 'Understanding IID Requirements',
				1 => 'Choosing the Right Provider',
				2 => 'Installation Process',
				3 => 'Maintenance & Calibration',
				4 => 'Removal Process'
			)
		),
		6 => array(
			'title' => 'DETER Program Deep Dive',
			'description' => 'Wet reckless plea bargain program eligibility and process',
			'lessons' => array(
				0 => 'DETER Eligibility Requirements',
				1 => 'Application Process',
				2 => 'Program Requirements',
				3 => 'Success Strategies'
			)
		),
		7 => array(
			'title' => 'Interactive Forms & Court Prep',
			'description' => 'Downloadable resources and court preparation materials',
			'lessons' => array(
				0 => 'Court Forms Overview',
				1 => 'Filing Procedures',
				2 => 'Document Preparation',
				3 => 'Court Appearance Tips',
				4 => 'Follow-up Requirements',
				5 => 'Record Keeping'
			)
		),
		8 => array(
			'title' => 'Attorney Selection & Legal Strategy',
			'description' => 'Finding the right attorney and working effectively with counsel',
			'lessons' => array(
				0 => 'Finding the Right Attorney',
				1 => 'Working with Legal Counsel',
				2 => 'Legal Strategy Planning'
			)
		)
	);
}

/**
 * Enhanced AJAX handler for user-specific progress updates - FIXED
 */
function duinav_ajax_handler() {
	// Verify nonce - check multiple possible nonce names
	$nonce_verified = false;
	
	if (isset($_POST['nonce'])) {
		if (wp_verify_nonce($_POST['nonce'], 'duinav_ajax_nonce')) {
			$nonce_verified = true;
		}
	}
	
	if (!$nonce_verified) {
		error_log('DUINAV AJAX: Nonce verification failed');
		wp_send_json_error('Security check failed');
	}
	
	// Check if user is logged in
	if (!is_user_logged_in()) {
		error_log('DUINAV AJAX: User not logged in');
		wp_send_json_error('User not logged in');
	}
	
	$user_id = get_current_user_id();
	$action_type = sanitize_text_field($_POST['action_type']);
	
	// Add debugging
	error_log('DUINAV AJAX: Action type: ' . $action_type);
	error_log('DUINAV AJAX: User ID: ' . $user_id);
	error_log('DUINAV AJAX: POST data: ' . print_r($_POST, true));
	
	switch ($action_type) {
		case 'update_lesson_progress':
			$module_id = intval($_POST['module_id']);
			$lesson_id = intval($_POST['lesson_id']);
			$completed = intval($_POST['completed']);
			
			// Add debugging
			error_log("DUINAV AJAX: Updating Module {$module_id}, Lesson {$lesson_id}, Completed: {$completed}");
			
			// Validate input
			if ($module_id < 1 || $module_id > 8 || $lesson_id < 0) {
				error_log('DUINAV AJAX: Invalid module or lesson ID');
				wp_send_json_error('Invalid module or lesson ID');
			}
			
			// Update progress
			$updated_progress = duinav_update_lesson_progress($user_id, $module_id, $lesson_id, $completed);
			
			// Add debugging
			error_log('DUINAV AJAX: Progress updated successfully');
			
			wp_send_json_success(array(
				'message' => 'Progress updated successfully',
				'progress' => $updated_progress,
				'module_id' => $module_id,
				'lesson_id' => $lesson_id,
				'completed' => (bool) $completed
			));
			break;
			
		case 'get_user_progress':
			$progress = duinav_get_user_progress($user_id);
			wp_send_json_success(array(
				'progress' => $progress
			));
			break;
			
		case 'dashboard_data':
			// Handle dashboard-specific AJAX requests
			$progress = duinav_get_user_progress($user_id);
			wp_send_json_success(array(
				'data' => 'Dashboard data here',
				'progress' => $progress
			));
			break;
			
		default:
			error_log('DUINAV AJAX: Unknown action: ' . $action_type);
			wp_send_json_error('Unknown action');
	}
}
add_action('wp_ajax_duinav_ajax_handler', 'duinav_ajax_handler');
add_action('wp_ajax_nopriv_duinav_ajax_handler', 'duinav_ajax_handler');

/**
 * Helper function to check if lesson is completed for current user
 */
function duinav_is_lesson_completed($module_id, $lesson_id, $user_id = null) {
	if (!$user_id) {
		$user_id = get_current_user_id();
	}
	
	if (!$user_id) {
		return false;
	}
	
	$progress = duinav_get_user_progress($user_id);
	return isset($progress['lessons'][$module_id][$lesson_id]) && $progress['lessons'][$module_id][$lesson_id];
}

/**
 * Helper function to get module status for current user - SIMPLIFIED (No Locking)
 */
function duinav_get_module_status($module_id, $user_id = null) {
	if (!$user_id) {
		$user_id = get_current_user_id();
	}
	
	if (!$user_id) {
		return 'current'; // Default to current instead of locked
	}
	
	$progress = duinav_get_user_progress($user_id);
	if (isset($progress['modules'][$module_id]['status'])) {
		return $progress['modules'][$module_id]['status'];
	}
	
	// Calculate status based on completion
	if (isset($progress['modules'][$module_id]['percentage'])) {
		$percentage = $progress['modules'][$module_id]['percentage'];
		return $percentage >= 100 ? 'completed' : ($percentage > 0 ? 'current' : 'current');
	}
	
	return 'current'; // Default to current instead of locked
}

// ===============================
// USER REGISTRATION FUNCTIONALITY
// ===============================

// Create custom user roles
function create_user_a_and_user_b_roles() {
    if (!get_role('user_a')) {
        add_role('user_a', 'User A', array('read' => true, 'edit_posts' => false, 'upload_files' => false));
    }
    
    if (!get_role('user_b')) {
        add_role('user_b', 'User B', array('read' => true, 'edit_posts' => false, 'upload_files' => false));
    }
}
add_action('after_switch_theme', 'create_user_a_and_user_b_roles');
add_action('init', 'create_user_a_and_user_b_roles');

function remove_user_a_and_user_b_roles() {
    remove_role('user_a');
    remove_role('user_b');
}
add_action('switch_theme', 'remove_user_a_and_user_b_roles');

add_action('init', 'process_custom_registration');

function process_custom_registration() {
    if (isset($_POST['register_user'])) {
        handle_user_registration();
    }
}

function handle_user_registration() {
    if (!wp_verify_nonce($_POST['registration_nonce'], 'custom_registration')) {
        wp_redirect(add_query_arg('error', urlencode('Security check failed.'), wp_get_referer()));
        exit;
    }
    
    $firstname = sanitize_text_field($_POST['firstname']);
    $email = sanitize_email($_POST['email']);
    $username = sanitize_user($_POST['username']);
    $password = $_POST['password'];
    
    $is_user_a = isset($_POST['is_user_a']);
    $is_user_b = isset($_POST['is_user_b']);
    
    if (empty($firstname) || empty($email) || empty($username) || empty($password)) {
        wp_redirect(add_query_arg('error', urlencode('All fields are required.'), wp_get_referer()));
        exit;
    }
    
    if (!$is_user_a && !$is_user_b) {
        wp_redirect(add_query_arg('error', urlencode('Please select either User A or User B.'), wp_get_referer()));
        exit;
    }
    
    if ($is_user_a && $is_user_b) {
        wp_redirect(add_query_arg('error', urlencode('Please select only one user type.'), wp_get_referer()));
        exit;
    }
    
    if (username_exists($username) || email_exists($email)) {
        wp_redirect(add_query_arg('error', urlencode('Username or email already exists.'), wp_get_referer()));
        exit;
    }
    
    $user_type = $is_user_a ? 'user_a' : 'user_b';
    $user_id = wp_create_user($username, $password, $email);
    
    if (is_wp_error($user_id)) {
        wp_redirect(add_query_arg('error', urlencode('Error: ' . $user_id->get_error_message()), wp_get_referer()));
        exit;
    }
    
    $user = new WP_User($user_id);
    $user->set_role($user_type);
    
    update_user_meta($user_id, 'first_name', $firstname);
    update_user_meta($user_id, 'user_type', $user_type);
    
    // Initialize user progress
    duinav_get_user_progress($user_id);
    
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);
    wp_redirect(home_url('/dashboard'));
    exit;
}

function is_user_a($user_id = null) {
    if (!$user_id) $user_id = get_current_user_id();
    if (!$user_id) return false;
    
    $user = get_userdata($user_id);
    return $user && in_array('user_a', $user->roles);
}

function is_user_b($user_id = null) {
    if (!$user_id) $user_id = get_current_user_id();
    if (!$user_id) return false;
    
    $user = get_userdata($user_id);
    return $user && in_array('user_b', $user->roles);
}

// ===============================
// USER LOGIN FUNCTIONALITY
// ===============================

add_action('init', 'process_custom_login');

function process_custom_login() {
    if (isset($_POST['login_user'])) {
        handle_user_login();
    }
}

function handle_user_login() {
    if (!wp_verify_nonce($_POST['login_nonce'], 'custom_login')) {
        wp_redirect(add_query_arg('error', urlencode('Security check failed.'), wp_get_referer()));
        exit;
    }
    
    $username_email = sanitize_text_field($_POST['username_email']);
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($username_email) || empty($password)) {
        wp_redirect(add_query_arg('error', urlencode('Please fill in all fields.'), wp_get_referer()));
        exit;
    }
    
    $login_data = array(
        'user_login'    => $username_email,
        'user_password' => $password,
        'remember'      => $remember_me
    );
    
    $user_verify = wp_signon($login_data, false);
    
    if (is_wp_error($user_verify)) {
        wp_redirect(add_query_arg('error', urlencode('Invalid username/email or password.'), wp_get_referer()));
        exit;
    }
    
    wp_set_current_user($user_verify->ID);
    
    // Initialize user progress if not exists
    duinav_get_user_progress($user_verify->ID);
    
    wp_redirect(home_url('/dashboard'));
    exit;
}

function handle_custom_logout() {
    if (isset($_GET['action']) && $_GET['action'] === 'logout' && isset($_GET['_wpnonce'])) {
        if (wp_verify_nonce($_GET['_wpnonce'], 'logout')) {
            wp_logout();
            wp_redirect(home_url('/login?success=' . urlencode('You have been logged out successfully.')));
            exit;
        }
    }
}
add_action('init', 'handle_custom_logout');

function get_custom_logout_url() {
    return wp_nonce_url(add_query_arg('action', 'logout', home_url()), 'logout');
}

function redirect_logged_in_users_from_login() {
    if (is_user_logged_in() && (is_page_template('page-login.php') || is_page('login'))) {
        wp_redirect(home_url('/dashboard'));
        exit;
    }
}
add_action('template_redirect', 'redirect_logged_in_users_from_login');

// ===============================
// DEBUG FUNCTIONS (TEMPORARY - Remove after fixing)
// ===============================

/**
 * TEMPORARY DEBUG FUNCTIONS - Add these for testing
 * Remove once the issue is fixed
 */

// Add this hook to see what's being saved
add_action('updated_user_meta', 'debug_user_meta_update', 10, 4);
function debug_user_meta_update($meta_id, $user_id, $meta_key, $meta_value) {
    if ($meta_key === 'duinav_course_progress') {
        error_log("DUINAV DEBUG: User {$user_id} progress updated: " . print_r($meta_value, true));
    }
}

// Add a shortcode to check current user progress
add_shortcode('debug_progress', 'debug_user_progress_shortcode');
function debug_user_progress_shortcode() {
    if (!is_user_logged_in()) {
        return 'Not logged in';
    }
    
    $user_id = get_current_user_id();
    $progress = duinav_get_user_progress($user_id);
    
    return '<pre>' . print_r($progress, true) . '</pre>';
}

// Add admin menu to view user progress
add_action('admin_menu', 'add_debug_progress_menu');
function add_debug_progress_menu() {
    add_menu_page(
        'User Progress Debug',
        'Progress Debug',
        'manage_options',
        'progress-debug',
        'progress_debug_page'
    );
}

function progress_debug_page() {
    if (isset($_GET['user_id'])) {
        $user_id = intval($_GET['user_id']);
        $progress = duinav_get_user_progress($user_id);
        $user = get_userdata($user_id);
        
        echo '<h1>Progress for ' . $user->display_name . ' (ID: ' . $user_id . ')</h1>';
        echo '<pre>' . print_r($progress, true) . '</pre>';
        
        // Show raw meta value
        $raw_meta = get_user_meta($user_id, 'duinav_course_progress', true);
        echo '<h2>Raw Meta Value:</h2>';
        echo '<pre>' . print_r($raw_meta, true) . '</pre>';
        
        // Test saving
        echo '<h2>Test Save:</h2>';
        $test_result = update_user_meta($user_id, 'test_meta', 'test_value_' . time());
        echo 'Test save result: ' . ($test_result ? 'SUCCESS' : 'FAILED') . '<br>';
        
        // Check if we can read it back
        $test_read = get_user_meta($user_id, 'test_meta', true);
        echo 'Test read result: ' . $test_read . '<br>';
        
    } else {
        echo '<h1>Select a user to debug:</h1>';
        $users = get_users();
        foreach ($users as $user) {
            echo '<a href="?page=progress-debug&user_id=' . $user->ID . '">' . $user->display_name . ' (ID: ' . $user->ID . ')</a><br>';
        }
    }
}

// Test AJAX endpoint directly
add_action('wp_ajax_test_progress_save', 'test_progress_save');
function test_progress_save() {
    $user_id = get_current_user_id();
    
    // Test saving directly
    $test_progress = array(
        'lessons' => array(
            1 => array(0 => true, 1 => true, 2 => false)
        ),
        'modules' => array(),
        'overall' => array(
            'completed_modules' => 0,
            'total_modules' => 8,
            'percentage' => 0,
            'last_updated' => current_time('timestamp')
        )
    );
    
    $result = update_user_meta($user_id, 'duinav_course_progress', $test_progress);
    
    if ($result) {
        wp_send_json_success('Test progress saved');
    } else {
        wp_send_json_error('Failed to save test progress');
    }
}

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