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
            $completed = intval($_POST['completed'] ?? 0);
            
            error_log("DUINAV AJAX: Updating Module {$module_id}, Lesson {$lesson_id}, Completed: {$completed}");
            
            // Validate input
            if ($module_id < 1 || $module_id > 8 || $lesson_id < 0) {
                error_log('DUINAV AJAX ERROR: Invalid module or lesson ID');
                wp_send_json_error('Invalid module or lesson ID');
            }
            
            // Check if function exists
            if (!function_exists('duinav_update_lesson_progress')) {
                error_log('DUINAV AJAX ERROR: duinav_update_lesson_progress function not found');
                wp_send_json_error('Progress function not available');
            }
            
            // Update progress
            $updated_progress = duinav_update_lesson_progress($user_id, $module_id, $lesson_id, $completed);
            
            if ($updated_progress === false) {
                error_log('DUINAV AJAX ERROR: Failed to update progress');
                wp_send_json_error('Failed to update progress');
            }
            
            error_log('DUINAV AJAX SUCCESS: Progress updated successfully');
            
            wp_send_json_success(array(
                'message' => 'Progress updated successfully',
                'progress' => $updated_progress,
                'module_id' => $module_id,
                'lesson_id' => $lesson_id,
                'completed' => (bool) $completed,
                'debug' => array(
                    'user_id' => $user_id,
                    'timestamp' => current_time('timestamp')
                )
            ));
            break;
            
        case 'get_user_progress':
            if (!function_exists('duinav_get_user_progress')) {
                wp_send_json_error('Progress function not available');
            }
            
            $progress = duinav_get_user_progress($user_id);
            wp_send_json_success(array(
                'progress' => $progress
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
 * Test AJAX endpoint for debugging
 */
add_action('wp_ajax_test_progress_save', 'duinav_test_progress_save');
function duinav_test_progress_save() {
    $user_id = get_current_user_id();
    
    if (!$user_id) {
        wp_send_json_error('Not logged in');
    }
    
    // Test saving directly
    $test_progress = array(
        'lessons' => array(
            1 => array(0 => true, 1 => true, 2 => false)
        ),
        'modules' => array(),
        'overall' => array(
            'completed_modules' => 0,
            'total_modules' => 8,
            'percentage' => 25,
            'last_updated' => current_time('timestamp')
        )
    );
    
    $result = update_user_meta($user_id, 'duinav_course_progress', $test_progress);
    
    if ($result) {
        wp_send_json_success(array(
            'message' => 'Test progress saved',
            'user_id' => $user_id,
            'data' => $test_progress
        ));
    } else {
        wp_send_json_error('Failed to save test progress');
    }
}