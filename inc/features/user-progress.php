<?php
/**
 * User Progress Tracking System - Bridge to CPT Progress
 * 
 * This file provides a clean interface to the CPT-based progress system
 * while maintaining the expected file structure and naming conventions.
 * 
 * All actual progress logic is in /inc/lms/data-functions.php
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * IMPORTANT: This file acts as a bridge/wrapper for the CPT progress system
 * 
 * The actual progress functions are defined in /inc/lms/data-functions.php:
 * - duinav_get_user_progress()
 * - duinav_update_lesson_progress()
 * - duinav_is_lesson_completed()
 * - duinav_get_module_status()
 * - duinav_get_module_completion()
 * - etc.
 * 
 * This file can contain any additional user progress utilities that don't
 * conflict with the core CPT functions.
 */

/**
 * Get a user's overall completion percentage
 * Helper function that uses the CPT progress system
 * 
 * @param int $user_id User ID
 * @return int Percentage (0-100)
 */
function duinav_get_user_completion_percentage($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return 0;
    }
    
    $progress = duinav_get_user_progress($user_id);
    return isset($progress['overall']['percentage']) ? $progress['overall']['percentage'] : 0;
}

/**
 * Check if user has completed all modules
 * 
 * @param int $user_id User ID
 * @return bool True if all modules completed
 */
function duinav_has_user_completed_course($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return false;
    }
    
    $progress = duinav_get_user_progress($user_id);
    
    if (!isset($progress['overall']['completed_modules']) || !isset($progress['overall']['total_modules'])) {
        return false;
    }
    
    return $progress['overall']['completed_modules'] === $progress['overall']['total_modules'];
}

/**
 * Get user's current module (first incomplete module)
 * 
 * @param int $user_id User ID
 * @return int|null Module ID or null if all completed
 */
function duinav_get_user_current_module($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return null;
    }
    
    $modules_structure = duinav_get_modules_structure();
    $progress = duinav_get_user_progress($user_id);
    
    foreach ($modules_structure as $module_id => $module) {
        $module_progress = isset($progress['modules'][$module_id]) ? $progress['modules'][$module_id] : null;
        
        if (!$module_progress || $module_progress['percentage'] < 100) {
            return $module_id;
        }
    }
    
    return null; // All modules completed
}

/**
 * Get user's progress summary for display
 * 
 * @param int $user_id User ID
 * @return array Formatted progress summary
 */
function duinav_get_user_progress_summary($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return array(
            'status' => 'not_started',
            'percentage' => 0,
            'message' => __('Start your journey today!', 'duinav'),
            'next_action' => __('Begin Module 1', 'duinav')
        );
    }
    
    $progress = duinav_get_user_progress($user_id);
    $percentage = $progress['overall']['percentage'];
    
    if ($percentage === 0) {
        $status = 'not_started';
        $message = __('Ready to begin your DUI recovery journey?', 'duinav');
        $next_action = __('Start Learning', 'duinav');
    } elseif ($percentage < 25) {
        $status = 'just_started';
        $message = __('Great start! Keep going!', 'duinav');
        $next_action = __('Continue Learning', 'duinav');
    } elseif ($percentage < 50) {
        $status = 'making_progress';
        $message = __('You\'re making excellent progress!', 'duinav');
        $next_action = __('Continue Learning', 'duinav');
    } elseif ($percentage < 75) {
        $status = 'halfway_there';
        $message = __('You\'re more than halfway there!', 'duinav');
        $next_action = __('Keep Going', 'duinav');
    } elseif ($percentage < 100) {
        $status = 'almost_done';
        $message = __('Almost finished! You\'re doing great!', 'duinav');
        $next_action = __('Complete Course', 'duinav');
    } else {
        $status = 'completed';
        $message = __('Congratulations! You\'ve completed the course!', 'duinav');
        $next_action = __('Review Materials', 'duinav');
    }
    
    return array(
        'status' => $status,
        'percentage' => $percentage,
        'message' => $message,
        'next_action' => $next_action,
        'completed_modules' => $progress['overall']['completed_modules'],
        'total_modules' => $progress['overall']['total_modules']
    );
}

/**
 * Reset user's progress (admin function)
 * 
 * @param int $user_id User ID
 * @return bool Success status
 */
function duinav_reset_user_progress($user_id) {
    if (!$user_id || !current_user_can('manage_options')) {
        return false;
    }
    
    // Get all modules and lessons
    $modules_structure = duinav_get_modules_structure();
    
    foreach ($modules_structure as $module_id => $module) {
        foreach ($module['lessons'] as $lesson_index => $lesson_title) {
            duinav_update_lesson_progress($module_id, $lesson_index, $user_id, false);
        }
    }
    
    return true;
}

/**
 * Hook into user registration to initialize progress
 */
function duinav_initialize_user_progress($user_id) {
    // Just trigger a progress check which will initialize if needed
    duinav_get_user_progress($user_id);
}
add_action('user_register', 'duinav_initialize_user_progress');

/**
 * Add progress info to user profile (admin)
 */
function duinav_show_user_progress_in_profile($user) {
    if (!current_user_can('manage_options')) {
        return;
    }
    
    $progress_summary = duinav_get_user_progress_summary($user->ID);
    ?>
    <h3><?php _e('Course Progress', 'duinav'); ?></h3>
    <table class="form-table">
        <tr>
            <th><?php _e('Overall Progress', 'duinav'); ?></th>
            <td>
                <strong><?php echo $progress_summary['percentage']; ?>%</strong>
                (<?php printf(
                    __('%d of %d modules completed', 'duinav'),
                    $progress_summary['completed_modules'],
                    $progress_summary['total_modules']
                ); ?>)
                <br>
                <em><?php echo esc_html($progress_summary['message']); ?></em>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'duinav_show_user_progress_in_profile');
add_action('edit_user_profile', 'duinav_show_user_progress_in_profile');

/**
 * Log progress events for debugging
 */
function duinav_log_progress_event($event_type, $user_id, $data = array()) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'DUINAV Progress Event: %s | User: %d | Data: %s',
            $event_type,
            $user_id,
            json_encode($data)
        ));
    }
}