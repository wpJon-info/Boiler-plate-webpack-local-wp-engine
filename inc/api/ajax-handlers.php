<?php
/**
 * AJAX Request Handlers
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Enhanced AJAX handler for user-specific progress updates
 */
function duinav_ajax_handler() {
    // Enhanced nonce verification
    $nonce_verified = false;
    
    if (isset($_POST['nonce'])) {
        if (wp_verify_nonce($_POST['nonce'], 'duinav_ajax_nonce')) {
            $nonce_verified = true;
        }
    }
    
    if (!$nonce_verified) {
        error_log('DUINAV AJAX ERROR: Nonce verification failed');
        error_log('DUINAV AJAX ERROR: Received nonce: ' . ($_POST['nonce'] ?? 'none'));
        error_log('DUINAV AJAX ERROR: Expected nonce action: duinav_ajax_nonce');
        wp_send_json_error('Security check failed');
    }
    
    // Check if user is logged in
    if (!is_user_logged_in()) {
        error_log('DUINAV AJAX ERROR: User not logged in');
        wp_send_json_error('User not logged in');
    }
    
    $user_id = get_current_user_id();
    $action_type = sanitize_text_field($_POST['action_type'] ?? '');
    
    // Enhanced debugging
    error_log('DUINAV AJAX SUCCESS: Action type: ' . $action_type);
    error_log('DUINAV AJAX SUCCESS: User ID: ' . $user_id);
    error_log('DUINAV AJAX SUCCESS: POST data: ' . print_r($_POST, true));
    
    switch ($action_type) {
        case 'update_lesson_progress':
            $module_id = intval($_POST['module_id'] ?? 0);
            $lesson_id = intval($_POST['lesson_id'] ?? 0);
            $completed = intval($_POST['completed'] ?? 0) === 1;
            
            error_log("DUINAV AJAX: Updating Module {$module_id}, Lesson {$lesson_id}, Completed: " . ($completed ? 'true' : 'false'));
            
            // Validate input - Updated for new LMS system (modules can be any number now)
            if ($module_id < 1 || $lesson_id < 0) {
                error_log('DUINAV AJAX ERROR: Invalid module or lesson ID');
                wp_send_json_error('Invalid module or lesson ID');
            }
            
            // Check if function exists
            if (!function_exists('duinav_update_lesson_progress')) {
                error_log('DUINAV AJAX ERROR: duinav_update_lesson_progress function not found');
                wp_send_json_error('Progress function not available');
            }
            
            // Update progress - UPDATED parameter order for new LMS system
            $success = duinav_update_lesson_progress($module_id, $lesson_id, $user_id, $completed);
            
            if ($success === false) {
                error_log('DUINAV AJAX ERROR: Failed to update progress');
                wp_send_json_error('Failed to update progress');
            }
            
            error_log('DUINAV AJAX SUCCESS: Progress updated successfully');
            
            // Get updated progress data
            $updated_progress = array();
            if (function_exists('duinav_get_user_progress')) {
                $updated_progress = duinav_get_user_progress($user_id);
            }
            
            wp_send_json_success(array(
                'message' => 'Progress updated successfully',
                'progress' => $updated_progress,
                'module_id' => $module_id,
                'lesson_id' => $lesson_id,
                'completed' => $completed,
                'debug' => array(
                    'user_id' => $user_id,
                    'timestamp' => current_time('timestamp'),
                    'progress_key' => "lesson_progress_{$module_id}_{$lesson_id}"
                )
            ));
            break;
            
        case 'get_user_progress':
            if (!function_exists('duinav_get_user_progress')) {
                wp_send_json_error('Progress function not available');
            }
            
            $progress = duinav_get_user_progress($user_id);
            wp_send_json_success(array(
                'progress' => $progress,
                'user_id' => $user_id
            ));
            break;
            
        case 'get_module_progress':
            $module_id = intval($_POST['module_id'] ?? 0);
            
            if ($module_id < 1) {
                wp_send_json_error('Invalid module ID');
            }
            
            if (!function_exists('duinav_get_module_completion')) {
                wp_send_json_error('Module progress function not available');
            }
            
            $module_progress = duinav_get_module_completion($module_id, $user_id);
            wp_send_json_success(array(
                'module_progress' => $module_progress,
                'module_id' => $module_id,
                'user_id' => $user_id
            ));
            break;
            
        case 'get_next_lesson':
            if (!function_exists('duinav_get_next_lesson')) {
                wp_send_json_error('Next lesson function not available');
            }
            
            $next_lesson = duinav_get_next_lesson($user_id);
            wp_send_json_success(array(
                'next_lesson' => $next_lesson,
                'user_id' => $user_id
            ));
            break;
            
        default:
            error_log('DUINAV AJAX ERROR: Unknown action: ' . $action_type);
            wp_send_json_error('Unknown action: ' . $action_type);
    }
}
add_action('wp_ajax_duinav_ajax_handler', 'duinav_ajax_handler');
add_action('wp_ajax_nopriv_duinav_ajax_handler', 'duinav_ajax_handler');

/**
 * Debug AJAX endpoint for testing LMS functions
 */
add_action('wp_ajax_test_lms_functions', 'duinav_test_lms_functions');
function duinav_test_lms_functions() {
    $user_id = get_current_user_id();
    
    if (!$user_id) {
        wp_send_json_error('Not logged in');
    }
    
    $debug_info = array(
        'user_id' => $user_id,
        'functions_available' => array(
            'duinav_get_modules_structure' => function_exists('duinav_get_modules_structure'),
            'duinav_get_user_progress' => function_exists('duinav_get_user_progress'),
            'duinav_update_lesson_progress' => function_exists('duinav_update_lesson_progress'),
            'duinav_is_lesson_completed' => function_exists('duinav_is_lesson_completed'),
            'duinav_get_module_status' => function_exists('duinav_get_module_status'),
        ),
        'modules_structure' => array(),
        'user_progress' => array()
    );
    
    // Test modules structure
    if (function_exists('duinav_get_modules_structure')) {
        $debug_info['modules_structure'] = duinav_get_modules_structure();
    }
    
    // Test user progress
    if (function_exists('duinav_get_user_progress')) {
        $debug_info['user_progress'] = duinav_get_user_progress($user_id);
    }
    
    // Test lesson completion check
    if (function_exists('duinav_is_lesson_completed')) {
        $debug_info['test_lesson_check'] = duinav_is_lesson_completed(1, 0, $user_id);
    }
    
    wp_send_json_success($debug_info);
}

/**
 * Legacy test endpoint (keep for backward compatibility)
 */
add_action('wp_ajax_test_progress_save', 'duinav_test_progress_save');
function duinav_test_progress_save() {
    $user_id = get_current_user_id();
    
    if (!$user_id) {
        wp_send_json_error('Not logged in');
    }
    
    // Test the new LMS system instead of old progress format
    if (function_exists('duinav_update_lesson_progress')) {
        // Test updating a lesson
        $test_result = duinav_update_lesson_progress(1, 0, $user_id, true);
        
        if ($test_result) {
            $progress = function_exists('duinav_get_user_progress') ? duinav_get_user_progress($user_id) : array();
            
            wp_send_json_success(array(
                'message' => 'New LMS test progress saved',
                'user_id' => $user_id,
                'test_lesson' => 'Module 1, Lesson 0 set to completed',
                'current_progress' => $progress
            ));
        } else {
            wp_send_json_error('Failed to save test progress with new LMS system');
        }
    } else {
        wp_send_json_error('New LMS functions not available');
    }
}