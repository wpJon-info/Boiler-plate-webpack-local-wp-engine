<?php
/**
 * User Progress Tracking System
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get user's course progress
 */
function duinav_get_user_progress($user_id) {
    if (!$user_id) {
        error_log('DUINAV PROGRESS ERROR: No user ID provided');
        return array();
    }
    
    $progress = get_user_meta($user_id, 'duinav_course_progress', true);
    
    if (!$progress || !is_array($progress)) {
        error_log("DUINAV PROGRESS: Initializing default progress for user {$user_id}");
        
        // Initialize default progress structure
        $progress = array(
            'lessons' => array(), 
            'modules' => array(), 
            'overall' => array(
                'completed_modules' => 0,
                'total_modules' => 8,
                'percentage' => 0,
                'last_updated' => current_time('timestamp')
            )
        );
        
        // Save default progress
        $save_result = update_user_meta($user_id, 'duinav_course_progress', $progress);
        error_log("DUINAV PROGRESS: Default progress save result: " . ($save_result ? 'success' : 'failed'));
    }
    
    return $progress;
}

/**
 * Update user's lesson progress
 */
function duinav_update_lesson_progress($user_id, $module_id, $lesson_id, $completed) {
    if (!$user_id) {
        error_log('DUINAV PROGRESS ERROR: No user ID provided for update');
        return false;
    }
    
    error_log("DUINAV PROGRESS: Starting update for user {$user_id}, module {$module_id}, lesson {$lesson_id}, completed: " . ($completed ? 'true' : 'false'));
    
    $progress = duinav_get_user_progress($user_id);
    
    if (!is_array($progress)) {
        error_log('DUINAV PROGRESS ERROR: Could not get valid progress data');
        return false;
    }
    
    // Update lesson completion
    if (!isset($progress['lessons'][$module_id])) {
        $progress['lessons'][$module_id] = array();
    }
    
    $progress['lessons'][$module_id][$lesson_id] = (bool) $completed;
    
    // Recalculate module progress
    $progress = duinav_recalculate_progress($progress, $user_id);
    
    // Save updated progress
    $result = update_user_meta($user_id, 'duinav_course_progress', $progress);
    
    // Enhanced debugging
    error_log("DUINAV PROGRESS: Save result for user {$user_id}: " . ($result ? 'SUCCESS' : 'FAILED'));
    if (!$result) {
        error_log("DUINAV PROGRESS ERROR: Failed to save progress data: " . print_r($progress, true));
    } else {
        error_log("DUINAV PROGRESS SUCCESS: Progress saved successfully");
    }
    
    return $result ? $progress : false;
}

/**
 * Recalculate overall progress based on lesson completion
 */
function duinav_recalculate_progress($progress, $user_id) {
    // Get module structure
    if (!function_exists('duinav_get_modules_structure')) {
        error_log('DUINAV PROGRESS ERROR: duinav_get_modules_structure function not found');
        return $progress;
    }
    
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
 * Determine module status based on completion
 */
function duinav_determine_module_status($module_id, $percentage, $modules_progress) {
    return $percentage >= 100 ? 'completed' : ($percentage > 0 ? 'current' : 'current');
}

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
 * Helper function to get module status for current user
 */
function duinav_get_module_status($module_id, $user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return 'current';
    }
    
    $progress = duinav_get_user_progress($user_id);
    if (isset($progress['modules'][$module_id]['status'])) {
        return $progress['modules'][$module_id]['status'];
    }
    
    if (isset($progress['modules'][$module_id]['percentage'])) {
        $percentage = $progress['modules'][$module_id]['percentage'];
        return $percentage >= 100 ? 'completed' : ($percentage > 0 ? 'current' : 'current');
    }
    
    return 'current';
}