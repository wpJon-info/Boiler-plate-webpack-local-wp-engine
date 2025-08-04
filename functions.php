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

// User progress tracking system
duinav_require('features/user-progress.php');

// ===================================
// LMS CUSTOM POST TYPES & FUNCTIONALITY
// ===================================

// LMS Custom Post Types
duinav_require('lms/cpt-registration.php');

// LMS ACF Field Groups
duinav_require('lms/acf-fields.php');

// LMS Data Functions
duinav_require('lms/data-functions.php');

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