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
 * Register ACF Field Groups for State CPT
 */
function duinav_register_state_fields() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group(array(
        'key' => 'group_state_settings',
        'title' => 'State Settings',
        'fields' => array(
            array(
                'key' => 'field_state_selector',
                'label' => 'State',
                'name' => 'state_selector',
                'type' => 'select',
                'instructions' => 'Select the US state',
                'required' => 1,
                'choices' => array(
                    'AL' => 'Alabama',
                    'AK' => 'Alaska',
                    'AZ' => 'Arizona',
                    'AR' => 'Arkansas',
                    'CA' => 'California',
                    'CO' => 'Colorado',
                    'CT' => 'Connecticut',
                    'DE' => 'Delaware',
                    'FL' => 'Florida',
                    'GA' => 'Georgia',
                    'HI' => 'Hawaii',
                    'ID' => 'Idaho',
                    'IL' => 'Illinois',
                    'IN' => 'Indiana',
                    'IA' => 'Iowa',
                    'KS' => 'Kansas',
                    'KY' => 'Kentucky',
                    'LA' => 'Louisiana',
                    'ME' => 'Maine',
                    'MD' => 'Maryland',
                    'MA' => 'Massachusetts',
                    'MI' => 'Michigan',
                    'MN' => 'Minnesota',
                    'MS' => 'Mississippi',
                    'MO' => 'Missouri',
                    'MT' => 'Montana',
                    'NE' => 'Nebraska',
                    'NV' => 'Nevada',
                    'NH' => 'New Hampshire',
                    'NJ' => 'New Jersey',
                    'NM' => 'New Mexico',
                    'NY' => 'New York',
                    'NC' => 'North Carolina',
                    'ND' => 'North Dakota',
                    'OH' => 'Ohio',
                    'OK' => 'Oklahoma',
                    'OR' => 'Oregon',
                    'PA' => 'Pennsylvania',
                    'RI' => 'Rhode Island',
                    'SC' => 'South Carolina',
                    'SD' => 'South Dakota',
                    'TN' => 'Tennessee',
                    'TX' => 'Texas',
                    'UT' => 'Utah',
                    'VT' => 'Vermont',
                    'VA' => 'Virginia',
                    'WA' => 'Washington',
                    'WV' => 'West Virginia',
                    'WI' => 'Wisconsin',
                    'WY' => 'Wyoming',
                ),
                'default_value' => '',
                'allow_null' => 0,
                'multiple' => 0,
                'ui' => 1,
                'ajax' => 0,
                'return_format' => 'value',
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'duinav_state',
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
add_action('acf/init', 'duinav_register_state_fields');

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
                'key' => 'field_module_state',
                'label' => 'State',
                'name' => 'module_state',
                'type' => 'post_object',
                'instructions' => 'Select which state this module belongs to',
                'required' => 1,
                'post_type' => array('duinav_state'),
                'taxonomy' => '',
                'allow_null' => 0,
                'multiple' => 0,
                'return_format' => 'object',
                'ui' => 1,
            ),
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
 * Register ACF Field Groups for Lesson Course CPT
 */
function duinav_register_lesson_course_fields() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group(array(
        'key' => 'group_lesson_course_settings',
        'title' => 'Lesson Course Settings',
        'fields' => array(
            array(
                'key' => 'field_course_description',
                'label' => 'Course Description',
                'name' => 'course_description',
                'type' => 'textarea',
                'instructions' => 'Short description of this lesson course',
                'required' => 1,
                'default_value' => '',
                'placeholder' => 'e.g., Step-by-step guide to understanding IID requirements',
                'maxlength' => 300,
                'rows' => 4,
            ),
            array(
                'key' => 'field_course_icon',
                'label' => 'Course Icon',
                'name' => 'course_icon',
                'type' => 'text',
                'instructions' => 'Icon or emoji to display for this course (optional)',
                'required' => 0,
                'default_value' => '',
                'placeholder' => '📖',
                'maxlength' => 10,
            ),
            array(
                'key' => 'field_course_order',
                'label' => 'Course Order',
                'name' => 'course_order',
                'type' => 'number',
                'instructions' => 'Order in which this course appears within its parent module',
                'required' => 1,
                'default_value' => 1,
                'min' => 1,
                'step' => 1,
            ),
            array(
                'key' => 'field_parent_module_for_course',
                'label' => 'Parent Module',
                'name' => 'parent_module',
                'type' => 'post_object',
                'instructions' => 'Select which module this course belongs to',
                'required' => 1,
                'post_type' => array('duinav_module'),
                'taxonomy' => '',
                'allow_null' => 0,
                'multiple' => 0,
                'return_format' => 'object',
                'ui' => 1,
            ),
            array(
                'key' => 'field_course_status',
                'label' => 'Course Status',
                'name' => 'course_status',
                'type' => 'select',
                'instructions' => 'Control course availability',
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
            array(
                'key' => 'field_course_duration',
                'label' => 'Estimated Duration',
                'name' => 'course_duration',
                'type' => 'text',
                'instructions' => 'Total estimated time to complete all lessons in this course',
                'required' => 0,
                'default_value' => '1 hour',
                'placeholder' => 'e.g., 45 minutes',
                'maxlength' => 50,
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'duinav_lesson_course',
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
add_action('acf/init', 'duinav_register_lesson_course_fields');

/**
 * Register ACF Field Groups for Lesson CPT (Updated)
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
                'key' => 'field_lesson_parent_type',
                'label' => 'Parent Type',
                'name' => 'parent_type',
                'type' => 'select',
                'instructions' => 'Choose whether this lesson belongs to a Module or a Lesson Course',
                'required' => 1,
                'choices' => array(
                    'module' => 'Module',
                    'lesson_course' => 'Lesson Course',
                ),
                'default_value' => 'module',
                'allow_null' => 0,
                'multiple' => 0,
            ),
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
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_lesson_parent_type',
                            'operator' => '==',
                            'value' => 'module',
                        ),
                    ),
                ),
            ),
            array(
                'key' => 'field_parent_lesson_course',
                'label' => 'Parent Lesson Course',
                'name' => 'parent_lesson_course',
                'type' => 'post_object',
                'instructions' => 'Select which lesson course this lesson belongs to',
                'required' => 1,
                'post_type' => array('duinav_lesson_course'),
                'taxonomy' => '',
                'allow_null' => 0,
                'multiple' => 0,
                'return_format' => 'object',
                'ui' => 1,
                'conditional_logic' => array(
                    array(
                        array(
                            'field' => 'field_lesson_parent_type',
                            'operator' => '==',
                            'value' => 'lesson_course',
                        ),
                    ),
                ),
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
                'key' => 'field_lesson_video',
                'label' => 'Lesson Video',
                'name' => 'lesson_video',
                'type' => 'file',
                'instructions' => 'Select a video from the media library for this lesson',
                'required' => 0,
                'return_format' => 'array',
                'library' => 'all',
                'min_size' => '',
                'max_size' => '',
                'mime_types' => 'mp4,m4v,webm,ogv,wmv,flv',
            ),
            array(
                'key' => 'field_lesson_video_url',
                'label' => 'External Video URL (Optional)',
                'name' => 'lesson_video_url',
                'type' => 'url',
                'instructions' => 'Alternatively, use a YouTube, Vimeo, or direct video URL',
                'required' => 0,
            ),
            array(
                'key' => 'field_lesson_download_file',
                'label' => 'Downloadable Resources',
                'name' => 'lesson_download_file',
                'type' => 'file',
                'instructions' => 'Add downloadable files or resources for this lesson',
                'required' => 0,
                'return_format' => 'array',
                'library' => 'all',
            ),
            array(
                'key' => 'field_lesson_order',
                'label' => 'Lesson Order',
                'name' => 'lesson_order',
                'type' => 'number',
                'instructions' => 'Order within the parent (1, 2, 3, etc.)',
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
 * Register ACF Field Group for Lesson Summary
 */
function duinav_register_lesson_summary_field() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group(array(
        'key' => 'group_lesson_summary',
        'title' => 'Lesson Summary',
        'fields' => array(
            array(
                'key' => 'field_lesson_summary',
                'label' => 'Lesson Summary',
                'name' => 'lesson_summary',
                'type' => 'textarea',
                'instructions' => 'Provide a brief summary of what this lesson covers. This appears before the lesson objectives.',
                'required' => 0,
                'default_value' => '',
                'placeholder' => 'Enter a concise summary of the lesson content...',
                'maxlength' => 1000,
                'rows' => 6,
                'new_lines' => 'wpautop',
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
        'menu_order' => 1,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => 'Summary content for the lesson',
    ));
}
add_action('acf/init', 'duinav_register_lesson_summary_field');

/**
 * Auto-populate lesson order field based on existing lessons in the same parent
 */
function duinav_auto_populate_lesson_order($field) {
    global $post;
    
    if (!$post || $post->post_type !== 'duinav_lesson') {
        return $field;
    }
    
    // Get the parent type and parent post
    $parent_type = get_field('parent_type', $post->ID) ?: 'module';
    
    if ($parent_type === 'module') {
        $parent = get_field('parent_module', $post->ID);
        $meta_key = 'parent_module';
    } else {
        $parent = get_field('parent_lesson_course', $post->ID);
        $meta_key = 'parent_lesson_course';
    }
    
    if ($parent) {
        // Count existing lessons in this parent
        $existing_lessons = get_posts(array(
            'post_type' => 'duinav_lesson',
            'meta_key' => $meta_key,
            'meta_value' => $parent->ID,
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
    
    if ($screen && in_array($screen->post_type, array('duinav_state', 'duinav_module', 'duinav_lesson', 'duinav_lesson_course'))) {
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


/**
 * Register ACF Field Group for Lesson Learning Objectives
 * Since we can't use repeater fields in free version, we'll create 5 individual fields
 */
if( function_exists('acf_add_local_field_group') ):

acf_add_local_field_group(array(
    'key' => 'group_lesson_learning_objectives',
    'title' => 'Learning Objectives',
    'fields' => array(
        // Enable/Disable custom objectives
        array(
            'key' => 'field_use_custom_objectives',
            'label' => 'Use Custom Learning Objectives',
            'name' => 'use_custom_objectives',
            'type' => 'true_false',
            'instructions' => 'Enable this to use custom learning objectives instead of the default ones.',
            'default_value' => 0,
            'ui' => 1,
            'ui_on_text' => 'Custom',
            'ui_off_text' => 'Default',
        ),
        
        // Learning Objective 1
        array(
            'key' => 'field_learning_objective_1',
            'label' => 'Learning Objective 1',
            'name' => 'learning_objective_1',
            'type' => 'text',
            'instructions' => 'Enter the first learning objective for this lesson.',
            'conditional_logic' => array(
                array(
                    array(
                        'field' => 'field_use_custom_objectives',
                        'operator' => '==',
                        'value' => '1',
                    ),
                ),
            ),
            'wrapper' => array(
                'width' => '',
                'class' => '',
                'id' => '',
            ),
            'default_value' => '',
            'placeholder' => 'e.g., Understand the legal implications of a DUI arrest',
            'prepend' => '✓',
        ),
        
        // Learning Objective 2
        array(
            'key' => 'field_learning_objective_2',
            'label' => 'Learning Objective 2',
            'name' => 'learning_objective_2',
            'type' => 'text',
            'instructions' => 'Enter the second learning objective for this lesson.',
            'conditional_logic' => array(
                array(
                    array(
                        'field' => 'field_use_custom_objectives',
                        'operator' => '==',
                        'value' => '1',
                    ),
                ),
            ),
            'default_value' => '',
            'placeholder' => 'e.g., Learn about DMV hearing procedures and deadlines',
            'prepend' => '✓',
        ),
        
        // Learning Objective 3
        array(
            'key' => 'field_learning_objective_3',
            'label' => 'Learning Objective 3',
            'name' => 'learning_objective_3',
            'type' => 'text',
            'instructions' => 'Enter the third learning objective for this lesson.',
            'conditional_logic' => array(
                array(
                    array(
                        'field' => 'field_use_custom_objectives',
                        'operator' => '==',
                        'value' => '1',
                    ),
                ),
            ),
            'default_value' => '',
            'placeholder' => 'e.g., Identify key steps to take immediately after arrest',
            'prepend' => '✓',
        ),
        
        // Learning Objective 4
        array(
            'key' => 'field_learning_objective_4',
            'label' => 'Learning Objective 4',
            'name' => 'learning_objective_4',
            'type' => 'text',
            'instructions' => 'Enter the fourth learning objective for this lesson (optional).',
            'conditional_logic' => array(
                array(
                    array(
                        'field' => 'field_use_custom_objectives',
                        'operator' => '==',
                        'value' => '1',
                    ),
                ),
            ),
            'default_value' => '',
            'placeholder' => 'e.g., Know your rights and responsibilities',
            'prepend' => '✓',
        ),
        
        // Learning Objective 5
        array(
            'key' => 'field_learning_objective_5',
            'label' => 'Learning Objective 5',
            'name' => 'learning_objective_5',
            'type' => 'text',
            'instructions' => 'Enter the fifth learning objective for this lesson (optional).',
            'conditional_logic' => array(
                array(
                    array(
                        'field' => 'field_use_custom_objectives',
                        'operator' => '==',
                        'value' => '1',
                    ),
                ),
            ),
            'default_value' => '',
            'placeholder' => 'e.g., Prepare for potential outcomes and next steps',
            'prepend' => '✓',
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
    'menu_order' => 2,
    'position' => 'normal',
    'style' => 'default',
    'label_placement' => 'top',
    'instruction_placement' => 'label',
    'active' => true,
    'description' => 'Custom learning objectives for this lesson',
));

endif;