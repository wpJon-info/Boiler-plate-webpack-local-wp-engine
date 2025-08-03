<?php
/**
 * Debug Functions for Development
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Add this hook to see what's being saved
add_action('updated_user_meta', 'duinav_debug_user_meta_update', 10, 4);
function duinav_debug_user_meta_update($meta_id, $user_id, $meta_key, $meta_value) {
    if ($meta_key === 'duinav_course_progress') {
        error_log("DUINAV DEBUG: User {$user_id} progress updated: " . print_r($meta_value, true));
    }
}

// Add a shortcode to check current user progress
add_shortcode('debug_progress', 'duinav_debug_user_progress_shortcode');
function duinav_debug_user_progress_shortcode() {
    if (!is_user_logged_in()) {
        return 'Not logged in';
    }
    
    $user_id = get_current_user_id();
    $progress = duinav_get_user_progress($user_id);
    
    return '<pre>' . print_r($progress, true) . '</pre>';
}

// Add admin menu to view user progress
add_action('admin_menu', 'duinav_add_debug_progress_menu');
function duinav_add_debug_progress_menu() {
    add_menu_page(
        'User Progress Debug',
        'Progress Debug',
        'manage_options',
        'progress-debug',
        'duinav_progress_debug_page'
    );
}

function duinav_progress_debug_page() {
    if (isset($_GET['user_id'])) {
        $user_id = intval($_GET['user_id']);
        $progress = duinav_get_user_progress($user_id);
        $user = get_userdata($user_id);
        
        echo '<div class="wrap">';
        echo '<h1>Progress for ' . esc_html($user->display_name) . ' (ID: ' . $user_id . ')</h1>';
        echo '<pre>' . esc_html(print_r($progress, true)) . '</pre>';
        
        // Show raw meta value
        $raw_meta = get_user_meta($user_id, 'duinav_course_progress', true);
        echo '<h2>Raw Meta Value:</h2>';
        echo '<pre>' . esc_html(print_r($raw_meta, true)) . '</pre>';
        
        // Test saving
        echo '<h2>Test Save:</h2>';
        $test_result = update_user_meta($user_id, 'test_meta', 'test_value_' . time());
        echo 'Test save result: ' . ($test_result ? 'SUCCESS' : 'FAILED') . '<br>';
        
        // Check if we can read it back
        $test_read = get_user_meta($user_id, 'test_meta', true);
        echo 'Test read result: ' . esc_html($test_read) . '<br>';
        echo '</div>';
        
    } else {
        echo '<div class="wrap">';
        echo '<h1>Select a user to debug:</h1>';
        $users = get_users();
        foreach ($users as $user) {
            $url = add_query_arg(array(
                'page' => 'progress-debug',
                'user_id' => $user->ID
            ), admin_url('admin.php'));
            echo '<a href="' . esc_url($url) . '">' . esc_html($user->display_name) . ' (ID: ' . $user->ID . ')</a><br>';
        }
        echo '</div>';
    }
}

// Legacy function aliases
function debug_user_meta_update($meta_id, $user_id, $meta_key, $meta_value) {
    duinav_debug_user_meta_update($meta_id, $user_id, $meta_key, $meta_value);
}

function debug_user_progress_shortcode() {
    return duinav_debug_user_progress_shortcode();
}

function add_debug_progress_menu() {
    duinav_add_debug_progress_menu();
}

function progress_debug_page() {
    duinav_progress_debug_page();
}