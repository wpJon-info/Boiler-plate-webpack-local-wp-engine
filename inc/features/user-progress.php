<?php
/**
 * User Progress Tracking System - CPT Bridge
 * 
 * This file bridges to the CPT-based progress system for backwards compatibility
 * while maintaining the expected file naming convention.
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * IMPORTANT: This file ensures the CPT progress functions are available
 * The actual implementations are in /inc/lms/data-functions.php
 */

// Only define these wrapper functions if the CPT versions aren't loaded yet
if (!function_exists('duinav_get_user_progress')) {
    /**
     * Get user's course progress - Bridge to CPT version
     */
    function duinav_get_user_progress($user_id) {
        // Include the CPT data functions if not already loaded
        $cpt_functions_file = get_template_directory() . '/inc/lms/data-functions.php';
        if (file_exists($cpt_functions_file)) {
            require_once $cpt_functions_file;
        }
        
        // This will now use the CPT version
        return duinav_get_user_progress($user_id);
    }
}

// Add any additional progress-related utilities here that don't conflict with CPT functions

/**
 * Get progress summary text for display
 */
function duinav_get_progress_summary_text($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    $progress = duinav_get_user_progress($user_id);
    $percentage = $progress['overall']['percentage'];
    
    if ($percentage == 0) {
        return __('Ready to start your journey', 'duinav');
    } elseif ($percentage < 25) {
        return __('Great start! Keep going!', 'duinav');
    } elseif ($percentage < 50) {
        return __('Making excellent progress!', 'duinav');
    } elseif ($percentage < 75) {
        return __('More than halfway there!', 'duinav');
    } elseif ($percentage < 100) {
        return __('Almost finished!', 'duinav');
    } else {
        return __('Congratulations! Course completed!', 'duinav');
    }
}

/**
 * Check if user has started the course
 */
function duinav_user_has_started($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    $progress = duinav_get_user_progress($user_id);
    return $progress['overall']['percentage'] > 0;
}

/**
 * Get user's current learning streak (days)
 */
function duinav_get_learning_streak($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    // This would need additional tracking logic
    // For now, return 0
    return 0;
}