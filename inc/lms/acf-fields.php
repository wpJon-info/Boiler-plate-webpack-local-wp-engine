<?php
/**
 * LMS ACF Field Groups
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register ACF Field Groups for Module CPT
 */
function duinav_register_module_fields() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group(array(
        'key' => 'group_module_settings',
        'title' => 'Module Settings',
        'fields' => array(
            array(
                'key' => 'field_module_description',
                'label' => 'Module Description',
                'name' => 'module_description',
                'type' => 'textarea',
                'instructions' => 'Short description that appears below the module title on dashboard',
                'required' => 1,
                'default_value' => '',
                'placeholder' => 'e.g., Complete questionnaire and receive your customized roadmap',
                'maxlength' => 200,
                'rows' => 3,
            ),
            array(
                'key' => 'field_module_icon',
                'label' => 'Module Icon',
                'name' => 'module_icon',
                'type' => 'text',
                'instructions' => 'Icon or emoji to display in module header (optional)',
                'required' => 0,
                'default_value' => '',
                'placeholder' => '📚',
                'maxlength' => 10,
            ),
            array(
                'key' => 'field_module_order',
                'label' => 'Module Order',
                'name' => 'module_order',
                'type' => 'number',
                'instructions' => 'Order in which this module appears (1, 2, 3, etc.)',
                'required' => 1,
                'default_value' => 1,
                'min' => 1,
                'step' => 1,
            ),
            array(
                'key' => 'field_module_status',
                'label' => 'Module Status',
                'name' => 'module_status',
                'type' => 'select',
                'instructions' => 'Control module availability',
                'required' => 1,
                'choices' => array(
                    'available' => 'Available',
                    'locked' => 'Locked',
                    'coming_soon' => 'Coming Soon',
                ),
                'default_value' => 'available',
                'allow_null' => 0,
                'multiple' => 0,
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'duinav_module',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
    ));
}
add_action('acf/init', 'duinav_register_module_fields');

/**
 * Register ACF Field Groups for Lesson CPT
 */
function duinav_register_lesson_fields() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group(array(
        'key' => 'group_lesson_settings',
        'title' => 'Lesson Settings',
        'fields' => array(
            array(
                'key' => 'field_parent_module',
                'label' => 'Parent Module',
                'name' => 'parent_module',
                'type' => 'post_object',
                'instructions' => 'Select which module this lesson belongs to',
                'required' => 1,
                'post_type' => array('duinav_module'),
                'taxonomy' => '',
                'allow_null' => 0,
                'multiple' => 0,
                'return_format' => 'object',
                'ui' => 1,
            ),
            array(
                'key' => 'field_lesson_duration',
                'label' => 'Lesson Duration',
                'name' => 'lesson_duration',
                'type' => 'text',
                'instructions' => 'Estimated time to complete this lesson',
                'required' => 0,
                'default_value' => '15 min',
                'placeholder' => '15 min',
                'maxlength' => 20,
            ),
            array(
                'key' => 'field_lesson_type',
                'label' => 'Lesson Type',
                'name' => 'lesson_type',
                'type' => 'select',
                'instructions' => 'Type of lesson content',
                'required' => 1,
                'choices' => array(
                    'video' => 'Video',
                    'reading' => 'Reading',
                    'quiz' => 'Quiz',
                    'download' => 'Download',
                    'interactive' => 'Interactive',
                    'assessment' => 'Assessment',
                ),
                'default_value' => 'reading',
                'allow_null' => 0,
                'multiple' => 0,
            ),
            array(
                'key' => 'field_lesson_video_url',
                'label' => 'Video URL',
                'name' => 'lesson_video_url',
                'type' => 'url',
                'instructions' => 'YouTube, Vimeo, or direct video URL (for video lessons)',
                'required' => 0,
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_lesson_type',
                            'operator' => '==',
                            'value' => 'video',
                        ),
                    ),
                ),
            ),
            array(
                'key' => 'field_lesson_download_file',
                'label' => 'Download File',
                'name' => 'lesson_download_file',
                'type' => 'file',
                'instructions' => 'File to download (for download lessons)',
                'required' => 0,
                'return_format' => 'array',
                'library' => 'all',
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_lesson_type',
                            'operator' => '==',
                            'value' => 'download',
                        ),
                    ),
                ),
            ),
            array(
                'key' => 'field_lesson_order',
                'label' => 'Lesson Order',
                'name' => 'lesson_order',
                'type' => 'number',
                'instructions' => 'Order within the module (1, 2, 3, etc.)',
                'required' => 1,
                'default_value' => 1,
                'min' => 1,
                'step' => 1,
            ),
            array(
                'key' => 'field_lesson_is_free',
                'label' => 'Free Lesson',
                'name' => 'lesson_is_free',
                'type' => 'true_false',
                'instructions' => 'Allow non-logged-in users to access this lesson',
                'required' => 0,
                'default_value' => 0,
                'ui' => 1,
                'ui_on_text' => 'Yes',
                'ui_off_text' => 'No',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'duinav_lesson',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => '',
    ));
}
add_action('acf/init', 'duinav_register_lesson_fields');

/**
 * Auto-populate lesson order field based on existing lessons in the same module
 */
function duinav_auto_populate_lesson_order($field) {
    global $post;
    
    if (!$post || $post->post_type !== 'duinav_lesson') {
        return $field;
    }
    
    // Get the selected module
    $parent_module = get_field('parent_module', $post->ID);
    
    if ($parent_module) {
        // Count existing lessons in this module
        $existing_lessons = get_posts(array(
            'post_type' => 'duinav_lesson',
            'meta_key' => 'parent_module',
            'meta_value' => $parent_module->ID,
            'numberposts' => -1,
            'post_status' => array('publish', 'draft'),
            'exclude' => array($post->ID) // Exclude current post
        ));
        
        // Set default value to next available number
        $field['default_value'] = count($existing_lessons) + 1;
    }
    
    return $field;
}
add_filter('acf/load_field/name=lesson_order', 'duinav_auto_populate_lesson_order');

/**
 * Sync menu_order with lesson_order field
 */
function duinav_sync_lesson_order($post_id) {
    // Only run for lesson post type
    if (get_post_type($post_id) !== 'duinav_lesson') {
        return;
    }
    
    // Avoid infinite loops
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    
    $lesson_order = get_field('lesson_order', $post_id);
    
    if ($lesson_order) {
        // Remove the action to prevent infinite loop
        remove_action('acf/save_post', 'duinav_sync_lesson_order');
        
        // Update the menu_order
        wp_update_post(array(
            'ID' => $post_id,
            'menu_order' => intval($lesson_order)
        ));
        
        // Re-add the action
        add_action('acf/save_post', 'duinav_sync_lesson_order');
    }
}
add_action('acf/save_post', 'duinav_sync_lesson_order');

/**
 * Add helpful admin notices for field setup
 */
function duinav_acf_admin_notices() {
    $screen = get_current_screen();
    
    if ($screen && in_array($screen->post_type, array('duinav_module', 'duinav_lesson'))) {
        if (!function_exists('get_field')) {
            ?>
            <div class="notice notice-warning">
                <p><strong>ACF Required:</strong> Advanced Custom Fields plugin is required for the LMS functionality to work properly.</p>
            </div>
            <?php
        }
    }
}
add_action('admin_notices', 'duinav_acf_admin_notices');