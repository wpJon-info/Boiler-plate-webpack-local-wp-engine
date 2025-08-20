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
// WOOCOMMERCE INTEGRATION - FIXED LOADING
// ===================================

// Load WooCommerce integrations IMMEDIATELY when WordPress initializes
// This ensures hooks are registered before any orders can be processed
add_action('after_setup_theme', function() {
    // Load the files directly without checking for WooCommerce class yet
    require_once DUINAV_INC_DIR . '/integrations/woocommerce-upgrade.php';
    require_once DUINAV_INC_DIR . '/admin/woocommerce-admin.php';
    require_once DUINAV_INC_DIR . '/api/woocommerce-ajax.php';
}, 1);

// Initialize the upgrade system as soon as WooCommerce is available
add_action('plugins_loaded', function() {
    if (class_exists('WooCommerce') && function_exists('duinav_init_woocommerce_upgrade')) {
        duinav_init_woocommerce_upgrade();
        
        // Debug: Log that initialization happened
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DUINAV: WooCommerce upgrade system initialized at plugins_loaded');
        }
    }
}, 20); // After WooCommerce loads at priority 0

// Double-check initialization on init hook as a fallback
add_action('init', function() {
    if (class_exists('WooCommerce') && function_exists('duinav_init_woocommerce_upgrade')) {
        // Only init if not already done
        if (!has_action('woocommerce_payment_complete', 'duinav_handle_upgrade_after_payment')) {
            duinav_init_woocommerce_upgrade();
            
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('DUINAV: WooCommerce upgrade system initialized at init (fallback)');
            }
        }
    }
}, 5);

// ===================================
// LESSON TEMPLATE SUPPORT
// ===================================

/**
 * Enable page template selection for duinav_lesson post type
 */
add_filter('theme_duinav_lesson_templates', 'duinav_add_lesson_page_templates', 10, 4);
function duinav_add_lesson_page_templates($templates, $theme, $post, $post_type) {
    $templates['single-lesson.php'] = 'Single Lesson Template';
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
        $args['template'] = array();
        $args['template_lock'] = false;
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
// DEBUG MODE (Enable only when needed)
// ===================================

// To enable debug mode, add this to wp-config.php:
// define('DUINAV_DEBUG_MODE', true);

if (defined('DUINAV_DEBUG_MODE') && DUINAV_DEBUG_MODE) {
    duinav_require('admin/debug-tools.php');
}

// ===================================
// WOOCOMMERCE HELPERS & FIXES
// ===================================

// Fix WooCommerce address field warnings
add_filter('woocommerce_checkout_fields', function($fields) {
    // Ensure all address fields have proper defaults
    if (isset($fields['billing'])) {
        foreach ($fields['billing'] as $key => &$field) {
            if (!isset($field['class'])) {
                $field['class'] = array();
            }
            if (!isset($field['priority'])) {
                $field['priority'] = 50;
            }
        }
    }
    return $fields;
}, 10);

/**
 * Limit upgrade product to quantity of 1 and prevent multiple adds
 */
add_filter('woocommerce_add_to_cart_validation', 'duinav_limit_upgrade_product_quantity', 10, 3);

function duinav_limit_upgrade_product_quantity($passed, $product_id, $quantity) {
    $upgrade_product_id = 163;
    
    // Check if this is the upgrade product
    if ($product_id == $upgrade_product_id) {
        // Check if already in cart
        if (WC()->cart->find_product_in_cart(WC()->cart->generate_cart_id($product_id))) {
            wc_add_notice('This upgrade is already in your cart.', 'error');
            return false;
        }
        
        // Force quantity to 1
        if ($quantity > 1) {
            wc_add_notice('You can only purchase one upgrade.', 'error');
            return false;
        }
    }
    
    return $passed;
}

/**
 * Prevent quantity changes for upgrade product
 */
add_filter('woocommerce_quantity_input_args', 'duinav_upgrade_quantity_input_args', 10, 2);

function duinav_upgrade_quantity_input_args($args, $product) {
    if ($product->get_id() == 163) {
        $args['max_value'] = 1;
        $args['min_value'] = 1;
        $args['step'] = 1;
    }
    return $args;
}

/**
 * Hide quantity selector on cart page for upgrade product
 */
add_filter('woocommerce_cart_item_quantity', 'duinav_cart_item_quantity', 10, 3);

function duinav_cart_item_quantity($product_quantity, $cart_item_key, $cart_item) {
    if ($cart_item['product_id'] == 163) {
        return '1'; // Just show "1" instead of quantity selector
    }
    return $product_quantity;
}

// ===================================
// TAKE THESE OUT BEFORE PUSHING TO PROD
// ===================================

// Add test payment gateway
add_filter('woocommerce_payment_gateways', 'duinav_add_test_gateway');

function duinav_add_test_gateway($gateways) {
    $gateways[] = 'WC_Gateway_Test_Success';
    return $gateways;
}

class WC_Gateway_Test_Success extends WC_Payment_Gateway {
    
    public function __construct() {
        $this->id = 'test_success';
        $this->method_title = __('Test Gateway (Always Succeeds)', 'duinav');
        $this->method_description = __('Testing gateway that always approves payments', 'duinav');
        $this->has_fields = false;
        
        $this->init_form_fields();
        $this->init_settings();
        
        $this->title = $this->get_option('title', 'Test Payment');
        $this->description = $this->get_option('description', 'This is for testing only!');
        
        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
    }
    
    public function init_form_fields() {
        $this->form_fields = array(
            'enabled' => array(
                'title' => __('Enable/Disable', 'duinav'),
                'type' => 'checkbox',
                'label' => __('Enable Test Gateway', 'duinav'),
                'default' => 'yes'
            ),
            'title' => array(
                'title' => __('Title', 'duinav'),
                'type' => 'text',
                'default' => __('Test Payment', 'duinav')
            ),
            'description' => array(
                'title' => __('Description', 'duinav'),
                'type' => 'textarea',
                'default' => __('Testing payment method - always succeeds', 'duinav')
            )
        );
    }
    
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        
        // Log for debugging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('DUINAV Test Gateway: Processing payment for order ' . $order_id);
        }
        
        // Mark order as complete - this triggers all necessary hooks
        $order->payment_complete();
        
        // Return success
        return array(
            'result' => 'success',
            'redirect' => $this->get_return_url($order)
        );
    }
}

// ===================================
// DEBUG & TESTING HELPERS
// ===================================

