<?php
/**
 * LMS Custom Post Types Registration
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register Module Custom Post Type
 */
function duinav_register_module_cpt() {
    $labels = array(
        'name'                  => _x('Modules', 'Post Type General Name', 'duinav'),
        'singular_name'         => _x('Module', 'Post Type Singular Name', 'duinav'),
        'menu_name'             => __('Modules', 'duinav'),
        'name_admin_bar'        => __('Module', 'duinav'),
        'archives'              => __('Module Archives', 'duinav'),
        'attributes'            => __('Module Attributes', 'duinav'),
        'parent_item_colon'     => __('Parent Module:', 'duinav'),
        'all_items'             => __('All Modules', 'duinav'),
        'add_new_item'          => __('Add New Module', 'duinav'),
        'add_new'               => __('Add New', 'duinav'),
        'new_item'              => __('New Module', 'duinav'),
        'edit_item'             => __('Edit Module', 'duinav'),
        'update_item'           => __('Update Module', 'duinav'),
        'view_item'             => __('View Module', 'duinav'),
        'view_items'            => __('View Modules', 'duinav'),
        'search_items'          => __('Search Module', 'duinav'),
        'not_found'             => __('Not found', 'duinav'),
        'not_found_in_trash'    => __('Not found in Trash', 'duinav'),
        'featured_image'        => __('Featured Image', 'duinav'),
        'set_featured_image'    => __('Set featured image', 'duinav'),
        'remove_featured_image' => __('Remove featured image', 'duinav'),
        'use_featured_image'    => __('Use as featured image', 'duinav'),
        'insert_into_item'      => __('Insert into module', 'duinav'),
        'uploaded_to_this_item' => __('Uploaded to this module', 'duinav'),
        'items_list'            => __('Modules list', 'duinav'),
        'items_list_navigation' => __('Modules list navigation', 'duinav'),
        'filter_items_list'     => __('Filter modules list', 'duinav'),
    );
    
    $args = array(
        'label'                 => __('Module', 'duinav'),
        'description'           => __('Course modules for the LMS', 'duinav'),
        'labels'                => $labels,
        'supports'              => array('title', 'editor', 'excerpt', 'thumbnail', 'page-attributes'),
        'taxonomies'            => array(),
        'hierarchical'          => false,
        'public'                => false,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'menu_position'         => 20,
        'menu_icon'             => 'dashicons-list-view',
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => false,
        'can_export'            => true,
        'has_archive'           => false,
        'exclude_from_search'   => true,
        'publicly_queryable'    => false,
        'capability_type'       => 'post',
        'show_in_rest'          => false,
        'rewrite'              => false,
    );
    
    register_post_type('duinav_module', $args);
}
add_action('init', 'duinav_register_module_cpt', 0);

/**
 * Register Lesson Custom Post Type
 */
function duinav_register_lesson_cpt() {
    $labels = array(
        'name'                  => _x('Lessons', 'Post Type General Name', 'duinav'),
        'singular_name'         => _x('Lesson', 'Post Type Singular Name', 'duinav'),
        'menu_name'             => __('Lessons', 'duinav'),
        'name_admin_bar'        => __('Lesson', 'duinav'),
        'archives'              => __('Lesson Archives', 'duinav'),
        'attributes'            => __('Lesson Attributes', 'duinav'),
        'parent_item_colon'     => __('Parent Lesson:', 'duinav'),
        'all_items'             => __('All Lessons', 'duinav'),
        'add_new_item'          => __('Add New Lesson', 'duinav'),
        'add_new'               => __('Add New', 'duinav'),
        'new_item'              => __('New Lesson', 'duinav'),
        'edit_item'             => __('Edit Lesson', 'duinav'),
        'update_item'           => __('Update Lesson', 'duinav'),
        'view_item'             => __('View Lesson', 'duinav'),
        'view_items'            => __('View Lessons', 'duinav'),
        'search_items'          => __('Search Lesson', 'duinav'),
        'not_found'             => __('Not found', 'duinav'),
        'not_found_in_trash'    => __('Not found in Trash', 'duinav'),
        'featured_image'        => __('Featured Image', 'duinav'),
        'set_featured_image'    => __('Set featured image', 'duinav'),
        'remove_featured_image' => __('Remove featured image', 'duinav'),
        'use_featured_image'    => __('Use as featured image', 'duinav'),
        'insert_into_item'      => __('Insert into lesson', 'duinav'),
        'uploaded_to_this_item' => __('Uploaded to this lesson', 'duinav'),
        'items_list'            => __('Lessons list', 'duinav'),
        'items_list_navigation' => __('Lessons list navigation', 'duinav'),
        'filter_items_list'     => __('Filter lessons list', 'duinav'),
    );
    
    $args = array(
        'label'                 => __('Lesson', 'duinav'),
        'description'           => __('Individual lessons within modules', 'duinav'),
        'labels'                => $labels,
        'supports'              => array('title', 'editor', 'excerpt', 'thumbnail', 'page-attributes'),
        'taxonomies'            => array(),
        'hierarchical'          => false,
        'public'                => true,
        'show_ui'               => true,
        'show_in_menu'          => true,
        'menu_position'         => 21,
        'menu_icon'             => 'dashicons-media-document',
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => true,
        'can_export'            => true,
        'has_archive'           => false,
        'exclude_from_search'   => false,
        'publicly_queryable'    => true,
        'capability_type'       => 'post',
        'show_in_rest'          => true,
        'rewrite'               => array(
            'slug'          => 'lesson',
            'with_front'    => false,
        ),
    );
    
    register_post_type('duinav_lesson', $args);
}
add_action('init', 'duinav_register_lesson_cpt', 0);

/**
 * Flush rewrite rules on activation
 * Call this function after adding the CPTs to ensure URLs work
 */
function duinav_flush_rewrites() {
    duinav_register_module_cpt();
    duinav_register_lesson_cpt();
    flush_rewrite_rules();
}

// Uncomment this line ONCE after adding these CPTs, then comment it back out
// add_action('init', 'duinav_flush_rewrites');

/**
 * Add custom columns to Module admin list
 */
function duinav_module_columns($columns) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = $columns['title'];
    $new_columns['lesson_count'] = __('Lessons', 'duinav');
    $new_columns['date'] = $columns['date'];
    return $new_columns;
}
add_filter('manage_duinav_module_posts_columns', 'duinav_module_columns');

/**
 * Populate custom columns for Module admin list
 */
function duinav_module_column_content($column, $post_id) {
    switch ($column) {
        case 'lesson_count':
            $lessons = get_posts(array(
                'post_type' => 'duinav_lesson',
                'meta_key' => 'parent_module',
                'meta_value' => $post_id,
                'numberposts' => -1,
                'post_status' => 'publish'
            ));
            echo count($lessons);
            break;
    }
}
add_action('manage_duinav_module_posts_custom_column', 'duinav_module_column_content', 10, 2);

/**
 * Add custom columns to Lesson admin list
 */
function duinav_lesson_columns($columns) {
    $new_columns = array();
    $new_columns['cb'] = $columns['cb'];
    $new_columns['title'] = $columns['title'];
    $new_columns['parent_module'] = __('Module', 'duinav');
    $new_columns['lesson_order'] = __('Order', 'duinav');
    $new_columns['date'] = $columns['date'];
    return $new_columns;
}
add_filter('manage_duinav_lesson_posts_columns', 'duinav_lesson_columns');

/**
 * Populate custom columns for Lesson admin list
 */
function duinav_lesson_column_content($column, $post_id) {
    switch ($column) {
        case 'parent_module':
            $module = get_field('parent_module', $post_id);
            if ($module) {
                $edit_link = get_edit_post_link($module->ID);
                printf('<a href="%s">%s</a>', esc_url($edit_link), esc_html($module->post_title));
            } else {
                echo '—';
            }
            break;
        case 'lesson_order':
            $order = get_post_field('menu_order', $post_id);
            echo $order ? $order : '0';
            break;
    }
}
add_action('manage_duinav_lesson_posts_custom_column', 'duinav_lesson_column_content', 10, 2);

/**
 * Make lesson admin columns sortable
 */
function duinav_lesson_sortable_columns($columns) {
    $columns['parent_module'] = 'parent_module';
    $columns['lesson_order'] = 'menu_order';
    return $columns;
}
add_filter('manage_edit-duinav_lesson_sortable_columns', 'duinav_lesson_sortable_columns');

/**
 * Handle sorting for lesson admin columns
 */
function duinav_lesson_orderby($query) {
    if (!is_admin() || !$query->is_main_query()) {
        return;
    }
    
    if ('parent_module' == $query->get('orderby')) {
        $query->set('meta_key', 'parent_module');
        $query->set('orderby', 'meta_value');
    }
}
add_action('pre_get_posts', 'duinav_lesson_orderby');