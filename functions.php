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
// PASSWORD RESET SYSTEM
// ===================================

// Password Reset Security Functions
duinav_require('features/password-reset-security.php');

// Password Reset Email Functions
duinav_require('features/password-reset-emails.php');

// Password Reset Form Handlers
duinav_require('features/password-reset-handlers.php');


// ===================================
// EMAIL VERIFICATION SYSTEM
// ===================================

// Email Verification System
duinav_require('features/email-verification.php');
duinav_require('features/email-templates.php');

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
    duinav_require('admin/user-state.php');
    duinav_require('admin/user-phone-number.php');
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
// LEADS DASHBOARD SYSTEM
// ===================================

// Database
duinav_require('LeadsDashboard/Database/Migrations.php');
duinav_require('LeadsDashboard/Database/MigrationHooks.php');
\DUINAV\LeadsDashboard\Database\MigrationHooks::init();

// API
duinav_require('LeadsDashboard/Api/ApiLoader.php');
\DUINAV\LeadsDashboard\Api\ApiLoader::init();

// Admin Interface
duinav_require('LeadsDashboard/Admin/ApiKeyManager.php');
\DUINAV\LeadsDashboard\Admin\ApiKeyManager::init();

// Batch Processor and Parser
duinav_require('LeadsDashboard/Processing/BatchProcessor.php');
duinav_require('LeadsDashboard/Processing/WhitepagesParser.php');
\DUINAV\LeadsDashboard\Processing\BatchProcessor::init();

// Auto-trigger cron if enabled in settings
add_action('admin_init', function() {
    $settings = get_option('duinav_leads_settings', array());
    if (isset($settings['auto_trigger_cron']) && $settings['auto_trigger_cron']) {
        if (!defined('DOING_CRON') && !wp_doing_ajax()) {
            spawn_cron();
        }
    }
});

// ===================================
// TEMPORARY DEBUG FUNCTIONS
// ===================================

// Process existing batch
add_action('init', function() {
    if (isset($_GET['process_old_batch']) && current_user_can('manage_options')) {
        global $wpdb;
        $batch = $wpdb->get_row("
            SELECT batch_id 
            FROM {$wpdb->prefix}duinav_leads_daily_batches 
            WHERE processing_status = 'received' 
            ORDER BY id DESC 
            LIMIT 1
        ");
        
        if ($batch) {
            error_log('[MANUAL TRIGGER] Found batch: ' . $batch->batch_id);
            do_action('duinav_process_leads_batch', $batch->batch_id);
            wp_die('Processing triggered for batch: ' . $batch->batch_id . '<br>Check wp-content/debug.log for results');
        } else {
            wp_die('No unprocessed batches found');
        }
    }
});

// Check batch status
add_action('init', function() {
    if (isset($_GET['check_batch_status']) && current_user_can('manage_options')) {
        global $wpdb;
        $batches = $wpdb->get_results("
            SELECT * FROM {$wpdb->prefix}duinav_leads_daily_batches 
            ORDER BY id DESC 
            LIMIT 5
        ");
        
        echo '<h2>Batch Status</h2>';
        echo '<table border="1" cellpadding="5">';
        echo '<tr><th>Date</th><th>Batch ID</th><th>Status</th><th>Total</th><th>Processed</th><th>Failed</th><th>Time</th></tr>';
        
        foreach ($batches as $batch) {
            echo '<tr>';
            echo '<td>' . $batch->batch_date . '</td>';
            echo '<td>' . substr($batch->batch_id, 0, 8) . '...</td>';
            echo '<td>' . $batch->processing_status . '</td>';
            echo '<td>' . $batch->total_leads . '</td>';
            echo '<td>' . $batch->processed_leads . '</td>';
            echo '<td>' . $batch->failed_leads . '</td>';
            echo '<td>' . ($batch->processing_time_seconds ?: '-') . '</td>';
            echo '</tr>';
        }
        
        echo '</table>';
        wp_die();
    }
});

// Check latest batch
add_action('init', function() {
    if (isset($_GET['check_latest_batch']) && current_user_can('manage_options')) {
        global $wpdb;
        
        // Get the most recent batch
        $batch = $wpdb->get_row("
            SELECT * FROM {$wpdb->prefix}duinav_leads_daily_batches 
            ORDER BY id DESC 
            LIMIT 1
        ");
        
        echo '<h2>Latest Batch Details</h2>';
        echo '<pre>';
        print_r($batch);
        echo '</pre>';
        
        // Check leads in database
        $lead_count = $wpdb->get_var("
            SELECT COUNT(*) FROM {$wpdb->prefix}duinav_leads_data
        ");
        
        echo '<h2>Total Leads in Database: ' . $lead_count . '</h2>';
        
        // Show recent leads
        $recent_leads = $wpdb->get_results("
            SELECT id, defendant_name, state, city, primary_email, created_at 
            FROM {$wpdb->prefix}duinav_leads_data 
            ORDER BY id DESC 
            LIMIT 10
        ");
        
        echo '<h2>Recent Leads</h2>';
        echo '<pre>';
        print_r($recent_leads);
        echo '</pre>';
        
        // Check if batch data still exists for processing
        if ($batch) {
            $batch_data = get_option('duinav_leads_batch_' . $batch->batch_id);
            echo '<h2>Batch Data Status</h2>';
            echo '<pre>';
            print_r($batch_data ? 'Data exists (' . count($batch_data) . ' leads)' : 'Data cleaned up (normal after processing)');
            echo '</pre>';
        }
        
        wp_die();
    }
});

// View all leads
add_action('init', function() {
    if (isset($_GET['view_all_leads']) && current_user_can('manage_options')) {
        global $wpdb;
        
        $leads = $wpdb->get_results("
            SELECT * FROM {$wpdb->prefix}duinav_leads_data 
            ORDER BY id DESC
        ");
        
        echo '<h2>All Leads in Database</h2>';
        echo '<pre>';
        print_r($leads);
        echo '</pre>';
        wp_die();
    }
});



// ========================================
// PASSWORD RESET DEBUG - CLEANED VERSION
// ========================================

// 1. Simple debug log function (keep only one version)
if (!function_exists('duinav_debug_log')) {
    function duinav_debug_log($message) {
        error_log('DUINAV: ' . $message);
    }
}

// 2. Token status checker (consolidated version)
add_action('init', function() {
    if (isset($_GET['check_token_status']) && current_user_can('manage_options')) {
        $email = isset($_GET['email']) ? sanitize_email($_GET['email']) : 'j.aquarone@gmail.com';
        $user = get_user_by('email', $email);
        
        echo '<h2>Token Status for: ' . esc_html($email) . '</h2>';
        echo '<pre style="background: #f5f5f5; padding: 20px;">';
        
        if ($user) {
            $token = get_user_meta($user->ID, 'duinav_reset_key', true);
            $expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
            
            echo "User ID: " . $user->ID . "\n";
            echo "Stored Token: " . ($token ? $token : 'NONE') . "\n";
            echo "Token Length: " . strlen($token) . "\n";
            echo "Expiry: " . ($expiry ? date('Y-m-d H:i:s', $expiry) : 'NONE') . "\n";
            echo "Current Time: " . date('Y-m-d H:i:s') . "\n";
            echo "Is Expired: " . ($expiry && $expiry < time() ? 'YES' : 'NO') . "\n";
        } else {
            echo "User not found!";
        }
        
        echo '</pre>';
        echo '<p><a href="?clear_user_token=' . urlencode($email) . '">Clear Token</a></p>';
        wp_die();
    }
    
    // Clear token
    if (isset($_GET['clear_user_token']) && current_user_can('manage_options')) {
        $email = sanitize_email($_GET['clear_user_token']);
        $user = get_user_by('email', $email);
        
        if ($user) {
            delete_user_meta($user->ID, 'duinav_reset_key');
            delete_user_meta($user->ID, 'duinav_reset_key_expiry');
            echo 'Token cleared for ' . esc_html($email);
        }
        
        wp_die();
    }
});

// 3. Log token generation
add_action('updated_user_meta', function($meta_id, $user_id, $meta_key, $meta_value) {
    if ($meta_key === 'duinav_reset_key') {
        duinav_debug_log('Token stored for user ' . $user_id . ' - Token: ' . $meta_value);
    }
}, 10, 4);

// 4. Log when reset page is visited
add_action('template_redirect', function() {
    if (is_page('reset-password') && isset($_GET['action']) && $_GET['action'] === 'reset') {
        $email = isset($_GET['email']) ? urldecode($_GET['email']) : 'none';
        $key = isset($_GET['key']) ? $_GET['key'] : 'none';
        
        duinav_debug_log('Reset page visited - Email: ' . $email . ', Key: ' . $key);
        
        if ($email !== 'none') {
            $user = get_user_by('email', $email);
            if ($user) {
                $stored = get_user_meta($user->ID, 'duinav_reset_key', true);
                duinav_debug_log('Stored key: ' . $stored);
                duinav_debug_log('Keys match: ' . ($key === $stored ? 'YES' : 'NO'));
            }
        }
    }
});

// 5. Simple email test
add_action('init', function() {
    if (isset($_GET['test_simple_email']) && current_user_can('manage_options')) {
        $to = get_option('admin_email');
        $result = wp_mail($to, 'Test Email', 'If you receive this, email is working.');
        wp_die('Email test sent to ' . $to . ' - Result: ' . ($result ? 'SUCCESS' : 'FAILED'));
    }
});




// Temporary debug - add after your includes
add_action('wp_head', function() {
    echo "<!-- CSS Debug Info:\n";
    
    // Check main style
    $theme_dir = get_template_directory();
    $css_file = $theme_dir . '/build/style.css';
    $css_asset_file = $theme_dir . '/build/style.asset.php';
    
    echo "Main CSS exists: " . (file_exists($css_file) ? 'YES' : 'NO') . "\n";
    echo "Main CSS asset exists: " . (file_exists($css_asset_file) ? 'YES' : 'NO') . "\n";
    echo "Main CSS URL: " . get_theme_file_uri('build/style.css') . "\n";
    
    // Check if we're on home page
    echo "Is front page: " . (is_front_page() ? 'YES' : 'NO') . "\n";
    echo "Is home: " . (is_home() ? 'YES' : 'NO') . "\n";
    
    // Check home page CSS
    $home_css = $theme_dir . '/build/pages/home.css';
    $home_asset = $theme_dir . '/build/pages/home.asset.php';
    
    echo "Home CSS exists: " . (file_exists($home_css) ? 'YES' : 'NO') . "\n";
    echo "Home CSS asset exists: " . (file_exists($home_asset) ? 'YES' : 'NO') . "\n";
    
    // Check what styles are enqueued
    global $wp_styles;
    echo "\nEnqueued styles:\n";
    foreach($wp_styles->queue as $handle) {
        echo "- " . $handle . "\n";
    }
    
    echo "-->\n";
}, 999);


