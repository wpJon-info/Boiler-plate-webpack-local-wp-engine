<?php
/**
 * LMS Admin Filters and Customizations
 * 
 * Adds custom filters and columns to LMS post types in WP Admin
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// ===============================
// LESSON ADMIN FILTERS
// ===============================

/**
 * Add State filter dropdown to Lessons admin
 */
function duinav_add_lesson_state_filter() {
    global $typenow;
    
    if ($typenow == 'duinav_lesson') {
        // Get all states for the dropdown
        $states = get_posts(array(
            'post_type' => 'duinav_state',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'post_status' => 'publish'
        ));
        
        if (!empty($states)) {
            $selected_state = isset($_GET['lesson_state_filter']) ? $_GET['lesson_state_filter'] : '';
            ?>
            <select name="lesson_state_filter" id="lesson_state_filter">
                <option value=""><?php _e('All States', 'duinav'); ?></option>
                <?php foreach ($states as $state): ?>
                    <option value="<?php echo $state->ID; ?>" <?php selected($selected_state, $state->ID); ?>>
                        <?php echo esc_html($state->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php
        }
    }
}
add_action('restrict_manage_posts', 'duinav_add_lesson_state_filter');

/**
 * Filter lessons query based on selected state
 */
function duinav_filter_lessons_by_state($query) {
    global $pagenow, $typenow;
    
    if ($pagenow == 'edit.php' && $typenow == 'duinav_lesson' && isset($_GET['lesson_state_filter']) && $_GET['lesson_state_filter'] != '') {
        
        $state_id = intval($_GET['lesson_state_filter']);
        
        // First get all modules that belong to this state
        $modules_in_state = get_posts(array(
            'post_type' => 'duinav_module',
            'posts_per_page' => -1,
            'meta_key' => 'module_state',
            'meta_value' => $state_id,
            'fields' => 'ids'
        ));
        
        if (!empty($modules_in_state)) {
            // Now filter lessons that belong to these modules
            $meta_query = array(
                array(
                    'key' => 'parent_module',
                    'value' => $modules_in_state,
                    'compare' => 'IN'
                )
            );
            
            $query->set('meta_query', $meta_query);
        } else {
            // If no modules found for this state, show no results
            $query->set('post__in', array(0));
        }
    }
}
add_filter('parse_query', 'duinav_filter_lessons_by_state');

/**
 * Add State column to lessons admin
 */
function duinav_add_state_to_lesson_columns($columns) {
    // Insert State column after Module column
    $new_columns = array();
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key == 'parent_module') {
            $new_columns['lesson_state'] = __('State', 'duinav');
        }
    }
    return $new_columns;
}
add_filter('manage_duinav_lesson_posts_columns', 'duinav_add_state_to_lesson_columns');

/**
 * Display state in the lesson state column
 */
function duinav_display_lesson_state_column($column, $post_id) {
    if ($column == 'lesson_state') {
        $parent_module = get_field('parent_module', $post_id);
        if ($parent_module) {
            $module_state = get_field('module_state', $parent_module->ID);
            if ($module_state) {
                echo '<a href="' . get_edit_post_link($module_state->ID) . '">' . esc_html($module_state->post_title) . '</a>';
            } else {
                echo '—';
            }
        } else {
            // Check if it's a lesson course parent
            $parent_course = get_field('parent_lesson_course', $post_id);
            if ($parent_course) {
                $course_module = get_field('parent_module', $parent_course->ID);
                if ($course_module) {
                    $module_state = get_field('module_state', $course_module->ID);
                    if ($module_state) {
                        echo '<a href="' . get_edit_post_link($module_state->ID) . '">' . esc_html($module_state->post_title) . '</a>';
                    }
                }
            } else {
                echo '—';
            }
        }
    }
}
add_action('manage_duinav_lesson_posts_custom_column', 'duinav_display_lesson_state_column', 10, 2);

// ===============================
// MODULE ADMIN FILTERS
// ===============================

/**
 * Add State filter dropdown to Modules admin
 */
function duinav_add_module_state_filter() {
    global $typenow;
    
    if ($typenow == 'duinav_module') {
        // Get all states for the dropdown
        $states = get_posts(array(
            'post_type' => 'duinav_state',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
            'post_status' => 'publish'
        ));
        
        if (!empty($states)) {
            $selected_state = isset($_GET['module_state_filter']) ? $_GET['module_state_filter'] : '';
            ?>
            <select name="module_state_filter" id="module_state_filter">
                <option value=""><?php _e('All States', 'duinav'); ?></option>
                <?php foreach ($states as $state): ?>
                    <option value="<?php echo $state->ID; ?>" <?php selected($selected_state, $state->ID); ?>>
                        <?php echo esc_html($state->post_title); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php
        }
    }
}
add_action('restrict_manage_posts', 'duinav_add_module_state_filter');

/**
 * Filter modules query based on selected state
 */
function duinav_filter_modules_by_state($query) {
    global $pagenow, $typenow;
    
    if ($pagenow == 'edit.php' && $typenow == 'duinav_module' && isset($_GET['module_state_filter']) && $_GET['module_state_filter'] != '') {
        
        $state_id = intval($_GET['module_state_filter']);
        
        $meta_query = array(
            array(
                'key' => 'module_state',
                'value' => $state_id,
                'compare' => '='
            )
        );
        
        $query->set('meta_query', $meta_query);
    }
}
add_filter('parse_query', 'duinav_filter_modules_by_state');

// ===============================
// ADMIN STYLES
// ===============================

/**
 * Add custom admin styles for filters
 */
function duinav_admin_filter_styles() {
    global $typenow;
    
    if (in_array($typenow, array('duinav_lesson', 'duinav_module'))) {
        ?>
        <style>
            #lesson_state_filter,
            #module_state_filter {
                margin-right: 5px;
            }
            
            .column-lesson_state {
                width: 10%;
            }
            
            .column-module_state {
                width: 10%;
            }
        </style>
        <?php
    }
}
add_action('admin_head', 'duinav_admin_filter_styles');