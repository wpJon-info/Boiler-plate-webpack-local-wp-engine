<?php
/**
 * DUINAV Theme Functions - Modularized
 * 
 * This file only contains includes for organized functionality.
 * All actual functions are in the /inc directory.
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define theme version and constants
if (!defined('_S_VERSION')) {
    define('_S_VERSION', '1.0.0');
}

define('DUINAV_THEME_DIR', get_template_directory());
define('DUINAV_THEME_URI', get_template_directory_uri());
define('DUINAV_INC_DIR', DUINAV_THEME_DIR . '/inc');

/**
 * Helper function for cleaner includes
 */
function duinav_require($file) {
    $file_path = DUINAV_INC_DIR . '/' . $file;
    if (file_exists($file_path)) {
        require_once $file_path;
    } else {
        error_log("DUINAV: Could not load file: {$file_path}");
    }
}

// ===================================
// CORE THEME SETUP & CONFIGURATION
// ===================================

// Theme setup and basic configuration
duinav_require('setup/theme-setup.php');

// Asset management (CSS/JS enqueuing)
duinav_require('setup/enqueue-scripts.php');

// Navigation menus and widgets
duinav_require('setup/menus-widgets.php');

// ===================================
// USER FUNCTIONALITY
// ===================================

// User registration and authentication
duinav_require('features/user-authentication.php');

// User roles and permissions
duinav_require('features/user-roles.php');

// ===================================
// LMS CUSTOM POST TYPES & FUNCTIONALITY
// ===================================

// LMS Custom Post Types (Modules, Lessons, States)
duinav_require('lms/cpt-registration.php');

// LMS ACF Field Groups (Module settings, State selector, etc.)
duinav_require('lms/acf-fields.php');

// LMS Data Functions - LOAD THIS FIRST
// Includes state-aware module filtering and progress tracking
duinav_require('lms/data-functions.php');

// LMS Admin Filters and Customizations
duinav_require('lms/admin-filters.php');

// ===================================
// USER PROGRESS (LOADS AFTER LMS)
// ===================================

// User progress tracking system - Now loads AFTER LMS data functions
duinav_require('features/user-progress.php');

// ===================================
// API & AJAX HANDLERS
// ===================================

// AJAX request handlers
duinav_require('api/ajax-handlers.php');

// ===================================
// ADMIN & DEBUG
// ===================================

// Admin-specific functionality
if (is_admin()) {
    duinav_require('admin/debug-functions.php');
}

// ===================================
// WORDPRESS CORE INCLUDES
// ===================================

// Keep existing WordPress core includes
duinav_require('custom-header.php');
duinav_require('template-tags.php');
duinav_require('template-functions.php');
duinav_require('customizer.php');

// Load Jetpack compatibility if available
if (defined('JETPACK__VERSION')) {
    duinav_require('jetpack.php');
}

// ===================================
// LESSON TEMPLATE SUPPORT
// ===================================

/**
 * Enable page template selection for duinav_lesson post type
 */
add_filter('theme_duinav_lesson_templates', 'duinav_add_lesson_page_templates', 10, 4);
function duinav_add_lesson_page_templates($templates, $theme, $post, $post_type) {
    $templates['single-lesson.php'] = 'Single Lesson Template';
    // Add any other templates you want available for lessons
    return $templates;
}

/**
 * Show page attributes metabox for lessons to enable template selection
 */
add_action('add_meta_boxes', 'duinav_add_template_metabox');
function duinav_add_template_metabox() {
    add_meta_box(
        'pageparentdiv',
        __('Page Attributes'),
        'page_attributes_meta_box',
        'duinav_lesson',
        'side',
        'default'
    );
}

/**
 * Make sure the template is used when viewing the lesson
 */
add_filter('single_template', 'duinav_lesson_single_template');
function duinav_lesson_single_template($template) {
    global $post;
    
    if ($post && $post->post_type == 'duinav_lesson') {
        $page_template = get_post_meta($post->ID, '_wp_page_template', true);
        
        if ($page_template && $page_template != 'default') {
            $new_template = locate_template($page_template);
            if ($new_template) {
                return $new_template;
            }
        }
        
        // Default to single-lesson.php if it exists
        $default_template = locate_template('single-lesson.php');
        if ($default_template) {
            return $default_template;
        }
    }
    
    return $template;
}

/**
 * Alternative method: Add template support using the block editor
 */
add_filter('register_post_type_args', 'duinav_lesson_template_support', 10, 2);
function duinav_lesson_template_support($args, $post_type) {
    if ($post_type === 'duinav_lesson') {
        $args['template'] = array(); // Enable template support
        $args['template_lock'] = false; // Allow template changes
    }
    return $args;
}

/**
 * Track lesson views
 */
function duinav_track_lesson_views() {
    if (is_singular('duinav_lesson')) {
        $post_id = get_the_ID();
        $views = get_post_meta($post_id, 'lesson_views', true);
        $views = $views ? $views + 1 : 1;
        update_post_meta($post_id, 'lesson_views', $views);
    }
}
add_action('wp_head', 'duinav_track_lesson_views');

// ===================================
// STATE POST TYPE TEMPLATE SUPPORT
// ===================================

/**
 * States CPT uses the dashboard template automatically
 * via single-duinav_state.php template file
 * 
 * States allow for state-specific module organization
 * Each state can have its own set of modules and lessons
 */


// ===================================
// ADMIN & DEBUG
// ===================================

// Admin-specific functionality
if (is_admin()) {
    duinav_require('admin/debug-functions.php');
    duinav_require('admin/user-state.php');  // ADD THIS LINE
}