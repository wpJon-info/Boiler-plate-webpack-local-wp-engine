<?php
/**
 * LMS Data Functions
 * Core data retrieval and progress tracking functions
 *
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get all modules with their lessons from the database
 * Now supports filtering by state
 *
 * @param int|null $state_id Optional state post ID to filter modules
 * @return array Modules structure for dashboard display
 */
if (!function_exists('duinav_get_modules_structure')) {
    function duinav_get_modules_structure($state_id = null) {
        $modules = array();
        
        // Build query args
        $args = array(
            'post_type' => 'duinav_module',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_key' => 'module_order',
            'orderby' => 'meta_value_num',
            'order' => 'ASC'
        );
        
        // Add state filter if provided
        if ($state_id) {
            $args['meta_query'] = array(
                array(
                    'key' => 'module_state',
                    'value' => $state_id,
                    'compare' => '='
                )
            );
        }
        
        // Get all published modules ordered by module_order
        $module_posts = get_posts($args);
        
        foreach ($module_posts as $module_post) {
            $module_id = get_field('module_order', $module_post->ID);
            $module_status = get_field('module_status', $module_post->ID);
            $module_description = get_field('module_description', $module_post->ID);
            $module_icon = get_field('module_icon', $module_post->ID);
            $module_state = get_field('module_state', $module_post->ID);
            
            // Skip if module_id is empty (ACF field not set)
            if (empty($module_id)) {
                error_log("DUINAV: Skipping module {$module_post->ID} - no module_order set");
                continue;
            }
            
            // Get lessons for this module
            $lesson_posts = get_posts(array(
                'post_type' => 'duinav_lesson',
                'numberposts' => -1,
                'post_status' => 'publish',
                'meta_key' => 'parent_module',
                'meta_value' => $module_post->ID,
                'orderby' => 'menu_order',
                'order' => 'ASC'
            ));
            
            $lessons = array();
            foreach ($lesson_posts as $lesson_post) {
                $lesson_order = get_field('lesson_order', $lesson_post->ID);
                $lesson_index = $lesson_order ? $lesson_order - 1 : count($lessons); // Convert to 0-based index
                $lessons[$lesson_index] = $lesson_post->post_title;
            }
            
            // Sort lessons by index to ensure proper order
            ksort($lessons);
            
            $modules[$module_id] = array(
                'title' => $module_post->post_title,
                'description' => $module_description ?: 'Module description',
                'icon' => $module_icon,
                'status' => $module_status ?: 'available',
                'lessons' => $lessons,
                'post_id' => $module_post->ID,
                'state_id' => $module_state ? $module_state->ID : null,
                'state_name' => $module_state ? $module_state->post_title : null
            );
        }
        
        return $modules;
    }
}

/**
 * Get user's progress for all modules
 * Now supports filtering by state
 *
 * @param int $user_id User ID
 * @param int|null $state_id Optional state post ID to filter modules
 * @return array Progress data structure
 */
if (!function_exists('duinav_get_user_progress')) {
    function duinav_get_user_progress($user_id, $state_id = null) {
        $modules_structure = duinav_get_modules_structure($state_id);
        $progress = array(
            'modules' => array(),
            'overall' => array(
                'percentage' => 0,
                'completed_modules' => 0,
                'total_modules' => count($modules_structure),
                'completed_lessons' => 0,
                'total_lessons' => 0,
                'state_id' => $state_id
            )
        );
        
        $total_lessons = 0;
        $total_completed_lessons = 0;
        $completed_modules = 0;
        
        foreach ($modules_structure as $module_id => $module) {
            $module_lessons = count($module['lessons']);
            $completed_lessons = 0;
            
            // Count completed lessons in this module
            foreach ($module['lessons'] as $lesson_index => $lesson_title) {
                if (duinav_is_lesson_completed($module_id, $lesson_index, $user_id, $state_id)) {
                    $completed_lessons++;
                }
            }
            
            // Calculate module percentage
            $module_percentage = $module_lessons > 0 ? round(($completed_lessons / $module_lessons) * 100) : 0;
            
            // Determine module status
            $module_status = duinav_get_module_status($module_id, $user_id, $module_percentage);
            
            if ($module_percentage === 100) {
                $completed_modules++;
            }
            
            $progress['modules'][$module_id] = array(
                'percentage' => $module_percentage,
                'completed_lessons' => $completed_lessons,
                'total_lessons' => $module_lessons,
                'status' => $module_status
            );
            
            $total_lessons += $module_lessons;
            $total_completed_lessons += $completed_lessons;
        }
        
        // Calculate overall progress
        $overall_percentage = $total_lessons > 0 ? round(($total_completed_lessons / $total_lessons) * 100) : 0;
        
        $progress['overall'] = array(
            'percentage' => $overall_percentage,
            'completed_modules' => $completed_modules,
            'total_modules' => count($modules_structure),
            'completed_lessons' => $total_completed_lessons,
            'total_lessons' => $total_lessons,
            'state_id' => $state_id
        );
        
        return $progress;
    }
}

/**
 * Check if a specific lesson is completed by user
 * Now includes optional state context for future expansion
 *
 * @param int $module_id Module ID
 * @param int $lesson_id Lesson index (0-based)
 * @param int $user_id User ID
 * @param int|null $state_id Optional state ID for context
 * @return bool True if lesson is completed
 */
if (!function_exists('duinav_is_lesson_completed')) {
    function duinav_is_lesson_completed($module_id, $lesson_id, $user_id, $state_id = null) {
        // For now, progress is still global, but we can add state-specific progress later
        $progress_key = "lesson_progress_{$module_id}_{$lesson_id}";
        return (bool) get_user_meta($user_id, $progress_key, true);
    }
}

/**
 * Mark a lesson as completed or uncompleted
 * Now includes optional state context for future expansion
 *
 * @param int $module_id Module ID
 * @param int $lesson_id Lesson index (0-based)
 * @param int $user_id User ID
 * @param bool $completed Whether lesson is completed
 * @param int|null $state_id Optional state ID for context
 * @return bool Success status
 */
if (!function_exists('duinav_update_lesson_progress')) {
    function duinav_update_lesson_progress($module_id, $lesson_id, $user_id, $completed, $state_id = null) {
        // For now, progress is still global, but we can add state-specific progress later
        $progress_key = "lesson_progress_{$module_id}_{$lesson_id}";
        
        if ($completed) {
            return update_user_meta($user_id, $progress_key, 1);
        } else {
            return delete_user_meta($user_id, $progress_key);
        }
    }
}

/**
 * Get module status based on progress and locking rules
 * FIXED: Now checks user role to unlock content for User B
 *
 * @param int $module_id Module ID
 * @param int $user_id User ID
 * @param int $percentage Optional percentage override
 * @param int|null $state_id Optional state ID for context
 * @return string Module status (completed, current, locked, available)
 */
if (!function_exists('duinav_get_module_status')) {
    function duinav_get_module_status($module_id, $user_id, $percentage = null, $state_id = null) {
        // Check if user is User B - they should never see locked content
        if (function_exists('duinav_is_user_b') && duinav_is_user_b($user_id)) {
            if ($percentage === null) {
                $progress = duinav_get_user_progress($user_id, $state_id);
                $percentage = isset($progress['modules'][$module_id]) ? $progress['modules'][$module_id]['percentage'] : 0;
            }
            
            // User B can access everything - no locked status
            if ($percentage === 100) {
                return 'completed';
            } elseif ($percentage > 0) {
                return 'current';
            } else {
                return 'available';
            }
        }
        
        // For User A or non-logged in users, apply locking rules
        if ($percentage === null) {
            $progress = duinav_get_user_progress($user_id, $state_id);
            $percentage = isset($progress['modules'][$module_id]) ? $progress['modules'][$module_id]['percentage'] : 0;
        }
        
        // Check module settings
        $modules_structure = duinav_get_modules_structure($state_id);
        $module_status = isset($modules_structure[$module_id]['status']) ? $modules_structure[$module_id]['status'] : 'available';
        
        // If module is locked in settings, respect that for User A
        if ($module_status === 'locked' || $module_status === 'coming_soon') {
            return $module_status;
        }
        
        // Determine status based on progress
        if ($percentage === 100) {
            return 'completed';
        } elseif ($percentage > 0) {
            return 'current';
        } else {
            return 'available';
        }
    }
}

/**
 * Get lesson post by module ID and lesson index
 *
 * @param int $module_id Module ID
 * @param int $lesson_index Lesson index (0-based)
 * @param int|null $state_id Optional state ID for context
 * @return WP_Post|null Lesson post object or null
 */
if (!function_exists('duinav_get_lesson_post')) {
    function duinav_get_lesson_post($module_id, $lesson_index, $state_id = null) {
        $modules_structure = duinav_get_modules_structure($state_id);
        
        if (!isset($modules_structure[$module_id])) {
            return null;
        }
        
        $module_post_id = $modules_structure[$module_id]['post_id'];
        
        // Additional safety check
        if (!$module_post_id) {
            return null;
        }
        
        // Get lessons for this module
        $lesson_posts = get_posts(array(
            'post_type' => 'duinav_lesson',
            'numberposts' => -1,
            'post_status' => 'publish',
            'meta_key' => 'parent_module',
            'meta_value' => $module_post_id,
            'orderby' => 'menu_order',
            'order' => 'ASC'
        ));
        
        return isset($lesson_posts[$lesson_index]) ? $lesson_posts[$lesson_index] : null;
    }
}

/**
 * Get lesson URL by module ID and lesson index
 *
 * @param int $module_id Module ID
 * @param int $lesson_index Lesson index (0-based)
 * @param int|null $state_id Optional state ID for context
 * @return string|null Lesson URL or null
 */
if (!function_exists('duinav_get_lesson_url')) {
    function duinav_get_lesson_url($module_id, $lesson_index, $state_id = null) {
        $lesson_post = duinav_get_lesson_post($module_id, $lesson_index, $state_id);
        return $lesson_post ? get_permalink($lesson_post->ID) : null;
    }
}

/**
 * Get next incomplete lesson for "Continue Learning" functionality
 * Now supports filtering by state
 *
 * @param int $user_id User ID
 * @param int|null $state_id Optional state ID to filter modules
 * @return array|null Array with module_id, lesson_id, and URL, or null
 */
if (!function_exists('duinav_get_next_lesson')) {
    function duinav_get_next_lesson($user_id, $state_id = null) {
        $modules_structure = duinav_get_modules_structure($state_id);
        
        foreach ($modules_structure as $module_id => $module) {
            // Check if user can access this module
            $module_status = duinav_get_module_status($module_id, $user_id, null, $state_id);
            
            // Skip locked modules
            if ($module_status === 'locked' || $module_status === 'coming_soon') {
                continue;
            }
            
            foreach ($module['lessons'] as $lesson_index => $lesson_title) {
                if (!duinav_is_lesson_completed($module_id, $lesson_index, $user_id, $state_id)) {
                    return array(
                        'module_id' => $module_id,
                        'lesson_id' => $lesson_index,
                        'lesson_title' => $lesson_title,
                        'module_title' => $module['title'],
                        'url' => duinav_get_lesson_url($module_id, $lesson_index, $state_id)
                    );
                }
            }
        }
        
        return null; // All lessons completed
    }
}

/**
 * Helper function to get lesson details for display
 *
 * @param int $module_id Module ID
 * @param int $lesson_index Lesson index (0-based)
 * @param int|null $state_id Optional state ID for context
 * @return array|null Lesson details array or null
 */
if (!function_exists('duinav_get_lesson_details')) {
    function duinav_get_lesson_details($module_id, $lesson_index, $state_id = null) {
        $lesson_post = duinav_get_lesson_post($module_id, $lesson_index, $state_id);
        
        if (!$lesson_post) {
            return null;
        }
        
        return array(
            'id' => $lesson_post->ID,
            'title' => $lesson_post->post_title,
            'content' => $lesson_post->post_content,
            'excerpt' => $lesson_post->post_excerpt,
            'url' => get_permalink($lesson_post->ID),
            'duration' => get_field('lesson_duration', $lesson_post->ID) ?: '15 min',
            'type' => get_field('lesson_type', $lesson_post->ID) ?: 'reading',
            'video_url' => get_field('lesson_video_url', $lesson_post->ID),
            'download_file' => get_field('lesson_download_file', $lesson_post->ID),
            'is_free' => get_field('lesson_is_free', $lesson_post->ID),
            'order' => get_field('lesson_order', $lesson_post->ID)
        );
    }
}

/**
 * Get module details for display
 *
 * @param int $module_id Module ID
 * @param int|null $state_id Optional state ID for context
 * @return array|null Module details array or null
 */
if (!function_exists('duinav_get_module_details')) {
    function duinav_get_module_details($module_id, $state_id = null) {
        $modules_structure = duinav_get_modules_structure($state_id);
        
        if (!isset($modules_structure[$module_id])) {
            return null;
        }
        
        $module = $modules_structure[$module_id];
        $module_post = get_post($module['post_id']);
        
        if (!$module_post) {
            return null;
        }
        
        return array(
            'id' => $module_post->ID,
            'module_id' => $module_id,
            'title' => $module_post->post_title,
            'description' => $module['description'],
            'content' => $module_post->post_content,
            'excerpt' => $module_post->post_excerpt,
            'icon' => $module['icon'],
            'status' => $module['status'],
            'lessons' => $module['lessons'],
            'lesson_count' => count($module['lessons']),
            'state_id' => $module['state_id'],
            'state_name' => $module['state_name']
        );
    }
}

/**
 * Get user's completion rate for a specific module
 *
 * @param int $module_id Module ID
 * @param int $user_id User ID
 * @param int|null $state_id Optional state ID for context
 * @return array Module completion data
 */
if (!function_exists('duinav_get_module_completion')) {
    function duinav_get_module_completion($module_id, $user_id, $state_id = null) {
        $modules_structure = duinav_get_modules_structure($state_id);
        
        if (!isset($modules_structure[$module_id])) {
            return array(
                'percentage' => 0,
                'completed_lessons' => 0,
                'total_lessons' => 0,
                'status' => 'not_found'
            );
        }
        
        $module = $modules_structure[$module_id];
        $total_lessons = count($module['lessons']);
        $completed_lessons = 0;
        
        foreach ($module['lessons'] as $lesson_index => $lesson_title) {
            if (duinav_is_lesson_completed($module_id, $lesson_index, $user_id, $state_id)) {
                $completed_lessons++;
            }
        }
        
        $percentage = $total_lessons > 0 ? round(($completed_lessons / $total_lessons) * 100) : 0;
        
        return array(
            'percentage' => $percentage,
            'completed_lessons' => $completed_lessons,
            'total_lessons' => $total_lessons,
            'status' => duinav_get_module_status($module_id, $user_id, $percentage, $state_id)
        );
    }
}

/**
 * Check if user can access a specific lesson
 * FIXED: Now checks user role for access
 *
 * @param int $module_id Module ID
 * @param int $lesson_index Lesson index (0-based)
 * @param int $user_id User ID
 * @param int|null $state_id Optional state ID for context
 * @return bool True if user can access lesson
 */
if (!function_exists('duinav_can_access_lesson')) {
    function duinav_can_access_lesson($module_id, $lesson_index, $user_id = null, $state_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        // Get lesson details
        $lesson_details = duinav_get_lesson_details($module_id, $lesson_index, $state_id);
        
        if (!$lesson_details) {
            return false;
        }
        
        // Check if lesson is free (accessible to all)
        if ($lesson_details['is_free']) {
            return true;
        }
        
        // Check if user is logged in
        if (!$user_id) {
            return false;
        }
        
        // User B can access everything
        if (function_exists('duinav_is_user_b') && duinav_is_user_b($user_id)) {
            return true;
        }
        
        // Check module status for User A
        $module_status = duinav_get_module_status($module_id, $user_id, null, $state_id);
        
        // Allow access if module is available, current, or completed
        return in_array($module_status, array('available', 'current', 'completed'));
    }
}

/**
 * Get state post by ID or slug
 *
 * @param mixed $state State post ID or slug
 * @return WP_Post|null State post object or null
 */
if (!function_exists('duinav_get_state')) {
    function duinav_get_state($state) {
        if (is_numeric($state)) {
            $state_post = get_post($state);
            if ($state_post && $state_post->post_type === 'duinav_state') {
                return $state_post;
            }
        } else {
            $state_posts = get_posts(array(
                'post_type' => 'duinav_state',
                'name' => $state,
                'posts_per_page' => 1
            ));
            
            if (!empty($state_posts)) {
                return $state_posts[0];
            }
        }
        
        return null;
    }
}

/**
 * Get all active states
 *
 * @return array Array of state post objects
 */
if (!function_exists('duinav_get_states')) {
    function duinav_get_states() {
        return get_posts(array(
            'post_type' => 'duinav_state',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'post_status' => 'publish'
        ));
    }
}

/**
 * NOTE: AJAX handler is managed in /inc/api/ajax-handlers.php
 * This keeps data functions separate from AJAX handling
 */