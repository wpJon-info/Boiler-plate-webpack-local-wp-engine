<?php
/**
 * LMS Custom Post Type Registration
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register States CPT
 */
function duinav_register_states_cpt() {
    $labels = array(
        'name'                  => _x('States', 'Post type general name', 'duinav'),
        'singular_name'         => _x('State', 'Post type singular name', 'duinav'),
        'menu_name'             => _x('LMS States', 'Admin Menu text', 'duinav'),
        'name_admin_bar'        => _x('State', 'Add New on Toolbar', 'duinav'),
        'add_new'               => __('Add New', 'duinav'),
        'add_new_item'          => __('Add New State', 'duinav'),
        'new_item'              => __('New State', 'duinav'),
        'edit_item'             => __('Edit State', 'duinav'),
        'view_item'             => __('View State', 'duinav'),
        'all_items'             => __('All States', 'duinav'),
        'search_items'          => __('Search States', 'duinav'),
        'parent_item_colon'     => __('Parent States:', 'duinav'),
        'not_found'             => __('No states found.', 'duinav'),
        'not_found_in_trash'    => __('No states found in Trash.', 'duinav'),
        'featured_image'        => _x('State Header Image', 'Overrides the "Featured Image" phrase', 'duinav'),
        'set_featured_image'    => _x('Set header image', 'Overrides the "Set featured image" phrase', 'duinav'),
        'remove_featured_image' => _x('Remove header image', 'Overrides the "Remove featured image" phrase', 'duinav'),
        'use_featured_image'    => _x('Use as header image', 'Overrides the "Use as featured image" phrase', 'duinav'),
        'archives'              => _x('State archives', 'The post type archive label', 'duinav'),
        'insert_into_item'      => _x('Insert into state', 'Overrides the "Insert into post" phrase', 'duinav'),
        'uploaded_to_this_item' => _x('Uploaded to this state', 'Overrides the "Uploaded to this post" phrase', 'duinav'),
        'filter_items_list'     => _x('Filter states list', 'Screen reader text', 'duinav'),
        'items_list_navigation' => _x('States list navigation', 'Screen reader text', 'duinav'),
        'items_list'            => _x('States list', 'Screen reader text', 'duinav'),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array(
            'slug' => 'state',
            'with_front' => false,
            'pages' => false,
            'feeds' => false
        ),
        'capability_type'    => 'post',
        'has_archive'        => false,
        'hierarchical'       => false,
        'menu_position'      => 3.2,
        'menu_icon'          => 'dashicons-location-alt',
        'supports'           => array('title', 'thumbnail'),
        'show_in_rest'       => true,
    );

    register_post_type('duinav_state', $args);
}
add_action('init', 'duinav_register_states_cpt');

/**
 * Register Module CPT
 */
function duinav_register_module_cpt() {
    $labels = array(
        'name'                  => _x('Modules', 'Post type general name', 'duinav'),
        'singular_name'         => _x('Module', 'Post type singular name', 'duinav'),
        'menu_name'             => _x('LMS Modules', 'Admin Menu text', 'duinav'),
        'name_admin_bar'        => _x('Module', 'Add New on Toolbar', 'duinav'),
        'add_new'               => __('Add New', 'duinav'),
        'add_new_item'          => __('Add New Module', 'duinav'),
        'new_item'              => __('New Module', 'duinav'),
        'edit_item'             => __('Edit Module', 'duinav'),
        'view_item'             => __('View Module', 'duinav'),
        'all_items'             => __('All Modules', 'duinav'),
        'search_items'          => __('Search Modules', 'duinav'),
        'parent_item_colon'     => __('Parent Modules:', 'duinav'),
        'not_found'             => __('No modules found.', 'duinav'),
        'not_found_in_trash'    => __('No modules found in Trash.', 'duinav'),
        'featured_image'        => _x('Module Cover Image', 'Overrides the "Featured Image" phrase', 'duinav'),
        'set_featured_image'    => _x('Set cover image', 'Overrides the "Set featured image" phrase', 'duinav'),
        'remove_featured_image' => _x('Remove cover image', 'Overrides the "Remove featured image" phrase', 'duinav'),
        'use_featured_image'    => _x('Use as cover image', 'Overrides the "Use as featured image" phrase', 'duinav'),
        'archives'              => _x('Module archives', 'The post type archive label', 'duinav'),
        'insert_into_item'      => _x('Insert into module', 'Overrides the "Insert into post" phrase', 'duinav'),
        'uploaded_to_this_item' => _x('Uploaded to this module', 'Overrides the "Uploaded to this post" phrase', 'duinav'),
        'filter_items_list'     => _x('Filter modules list', 'Screen reader text', 'duinav'),
        'items_list_navigation' => _x('Modules list navigation', 'Screen reader text', 'duinav'),
        'items_list'            => _x('Modules list', 'Screen reader text', 'duinav'),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array(
            'slug' => 'state/%state%/module',
            'with_front' => false
        ),
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 3.1,
        'menu_icon'          => 'dashicons-welcome-learn-more',
        'supports'           => array('title', 'editor', 'thumbnail', 'excerpt'),
        'show_in_rest'       => true,
    );

    register_post_type('duinav_module', $args);
}
add_action('init', 'duinav_register_module_cpt');

/**
 * Register Lesson CPT
 */
function duinav_register_lesson_cpt() {
    $labels = array(
        'name'                  => _x('Lessons', 'Post type general name', 'duinav'),
        'singular_name'         => _x('Lesson', 'Post type singular name', 'duinav'),
        'menu_name'             => _x('LMS Lessons', 'Admin Menu text', 'duinav'),
        'name_admin_bar'        => _x('Lesson', 'Add New on Toolbar', 'duinav'),
        'add_new'               => __('Add New', 'duinav'),
        'add_new_item'          => __('Add New Lesson', 'duinav'),
        'new_item'              => __('New Lesson', 'duinav'),
        'edit_item'             => __('Edit Lesson', 'duinav'),
        'view_item'             => __('View Lesson', 'duinav'),
        'all_items'             => __('All Lessons', 'duinav'),
        'search_items'          => __('Search Lessons', 'duinav'),
        'parent_item_colon'     => __('Parent Lessons:', 'duinav'),
        'not_found'             => __('No lessons found.', 'duinav'),
        'not_found_in_trash'    => __('No lessons found in Trash.', 'duinav'),
        'featured_image'        => _x('Lesson Thumbnail', 'Overrides the "Featured Image" phrase', 'duinav'),
        'set_featured_image'    => _x('Set thumbnail', 'Overrides the "Set featured image" phrase', 'duinav'),
        'remove_featured_image' => _x('Remove thumbnail', 'Overrides the "Remove featured image" phrase', 'duinav'),
        'use_featured_image'    => _x('Use as thumbnail', 'Overrides the "Use as featured image" phrase', 'duinav'),
        'archives'              => _x('Lesson archives', 'The post type archive label', 'duinav'),
        'insert_into_item'      => _x('Insert into lesson', 'Overrides the "Insert into post" phrase', 'duinav'),
        'uploaded_to_this_item' => _x('Uploaded to this lesson', 'Overrides the "Uploaded to this post" phrase', 'duinav'),
        'filter_items_list'     => _x('Filter lessons list', 'Screen reader text', 'duinav'),
        'items_list_navigation' => _x('Lessons list navigation', 'Screen reader text', 'duinav'),
        'items_list'            => _x('Lessons list', 'Screen reader text', 'duinav'),
    );

    $args = array(
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => array(
            'slug' => 'state/%state%/lesson',
            'with_front' => false
        ),
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 3.3,
        'menu_icon'          => 'dashicons-media-document',
        'supports'           => array('title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'custom-fields'),
        'show_in_rest'       => true,
    );

    register_post_type('duinav_lesson', $args);
}
add_action('init', 'duinav_register_lesson_cpt');




/**
 * Add state_view as a query var
 */
add_filter('query_vars', 'duinav_add_state_query_vars');
function duinav_add_state_query_vars($vars) {
    $vars[] = 'state_view';
    return $vars;
}

/**
 * Add rewrite rules for lessons, modules, and state dashboard
 */
add_action('init', 'duinav_add_rewrite_rules', 10);
function duinav_add_rewrite_rules() {
    // Add rules for state dashboard pages
    add_rewrite_rule(
        '^state/([^/]+)/dashboard/?$',
        'index.php?duinav_state=$matches[1]&state_view=dashboard',
        'top'
    );
    
    // Keep the regular state view
    add_rewrite_rule(
        '^state/([^/]+)/?$',
        'index.php?duinav_state=$matches[1]',
        'top'
    );
    
    // Add rules for lessons with state
    add_rewrite_rule(
        '^state/([^/]+)/lesson/([^/]+)/?$',
        'index.php?duinav_lesson=$matches[2]',
        'top'
    );
    
    // Add rules for modules with state
    add_rewrite_rule(
        '^state/([^/]+)/module/([^/]+)/?$',
        'index.php?duinav_module=$matches[2]',
        'top'
    );
}

/**
 * Use dashboard template for state dashboard URLs
 */
add_filter('template_include', 'duinav_state_template_router');
function duinav_state_template_router($template) {
    // Check if we're viewing a state with dashboard view
    if (is_singular('duinav_state') && get_query_var('state_view') === 'dashboard') {
        $dashboard_template = locate_template('page-dashboard.php');
        if ($dashboard_template) {
            return $dashboard_template;
        }
    }
    
    return $template;
}

/**
 * Filter permalinks for lessons and modules (NOT states)
 */
add_filter('post_type_link', 'duinav_cpt_permalinks', 10, 2);
function duinav_cpt_permalinks($permalink, $post) {
    // Handle lessons
    if ($post->post_type === 'duinav_lesson') {
        // Get the parent module
        $parent_type = get_field('parent_type', $post->ID) ?: 'module';
        
        if ($parent_type === 'lesson_course') {
            // For course-based lessons
            $parent_course = get_field('parent_lesson_course', $post->ID);
            if ($parent_course) {
                $parent_module = get_field('parent_module', $parent_course->ID);
            } else {
                $parent_module = null;
            }
        } else {
            // For module-based lessons
            $parent_module = get_field('parent_module', $post->ID);
        }
        
        if (!$parent_module) {
            // No parent module, remove state placeholder
            return str_replace('state/%state%/', '', $permalink);
        }
        
        // Get the state from the module
        $state = get_field('module_state', $parent_module->ID);
        if (!$state) {
            // No state, remove state placeholder
            return str_replace('state/%state%/', '', $permalink);
        }
        
        // Replace the placeholder with actual state slug
        return str_replace('%state%', $state->post_name, $permalink);
    }
    
    // Handle modules
    if ($post->post_type === 'duinav_module') {
        // Get the state from the module
        $state = get_field('module_state', $post->ID);
        if (!$state) {
            // No state, remove state placeholder
            return str_replace('state/%state%/', '', $permalink);
        }
        
        // Replace the placeholder with actual state slug
        return str_replace('%state%', $state->post_name, $permalink);
    }
    
    return $permalink;
}

/**
 * Helper function to get the dashboard URL for a state
 */
function duinav_get_state_dashboard_url($state_id) {
    return trailingslashit(get_permalink($state_id)) . 'dashboard/';
}

/**
 * Flush rewrite rules on activation
 */
function duinav_rewrite_flush() {
    duinav_register_states_cpt();
    duinav_register_module_cpt();
    duinav_register_lesson_cpt();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'duinav_rewrite_flush');

/**
 * Add custom columns to admin list views
 */

// State columns
function duinav_state_columns($columns) {
    $new_columns = array();
    
    foreach ($columns as $key => $value) {
        if ($key == 'date') {
            $new_columns['state_code'] = __('State Code', 'duinav');
            $new_columns['module_count'] = __('Modules', 'duinav');
        }
        $new_columns[$key] = $value;
    }
    
    return $new_columns;
}
add_filter('manage_duinav_state_posts_columns', 'duinav_state_columns');

function duinav_state_column_content($column, $post_id) {
    switch ($column) {
        case 'state_code':
            echo get_field('state_selector', $post_id) ?: '-';
            break;
        case 'module_count':
            $modules = get_posts(array(
                'post_type' => 'duinav_module',
                'meta_key' => 'module_state',
                'meta_value' => $post_id,
                'posts_per_page' => -1
            ));
            echo count($modules);
            break;
    }
}
add_action('manage_duinav_state_posts_custom_column', 'duinav_state_column_content', 10, 2);

// Module columns
function duinav_module_columns($columns) {
    $new_columns = array();
    
    foreach ($columns as $key => $value) {
        if ($key == 'date') {
            $new_columns['module_state'] = __('State', 'duinav');
            $new_columns['module_order'] = __('Order', 'duinav');
            $new_columns['module_status'] = __('Status', 'duinav');
            $new_columns['lesson_count'] = __('Lessons', 'duinav');
        }
        $new_columns[$key] = $value;
    }
    
    return $new_columns;
}
add_filter('manage_duinav_module_posts_columns', 'duinav_module_columns');

function duinav_module_column_content($column, $post_id) {
    switch ($column) {
        case 'module_state':
            $state = get_field('module_state', $post_id);
            if ($state) {
                echo '<a href="' . get_edit_post_link($state->ID) . '">' . $state->post_title . '</a>';
            } else {
                echo '-';
            }
            break;
        case 'module_order':
            echo get_field('module_order', $post_id) ?: '-';
            break;
        case 'module_status':
            $status = get_field('module_status', $post_id) ?: 'available';
            echo '<span class="status-' . esc_attr($status) . '">' . ucfirst($status) . '</span>';
            break;
        case 'lesson_count':
            $lessons = get_posts(array(
                'post_type' => 'duinav_lesson',
                'meta_key' => 'parent_module',
                'meta_value' => $post_id,
                'posts_per_page' => -1
            ));
            echo count($lessons);
            break;
    }
}
add_action('manage_duinav_module_posts_custom_column', 'duinav_module_column_content', 10, 2);

// Lesson columns
function duinav_lesson_columns($columns) {
    $new_columns = array();
    
    foreach ($columns as $key => $value) {
        if ($key == 'date') {
            $new_columns['parent_module'] = __('Module', 'duinav');
            $new_columns['lesson_order'] = __('Order', 'duinav');
            $new_columns['lesson_type'] = __('Type', 'duinav');
            $new_columns['lesson_duration'] = __('Duration', 'duinav');
        }
        $new_columns[$key] = $value;
    }
    
    return $new_columns;
}
add_filter('manage_duinav_lesson_posts_columns', 'duinav_lesson_columns');

function duinav_lesson_column_content($column, $post_id) {
    switch ($column) {
        case 'parent_module':
            $parent_module = get_field('parent_module', $post_id);
            if ($parent_module) {
                echo '<a href="' . get_edit_post_link($parent_module->ID) . '">' . $parent_module->post_title . '</a>';
            } else {
                echo '-';
            }
            break;
        case 'lesson_order':
            echo get_field('lesson_order', $post_id) ?: '-';
            break;
        case 'lesson_type':
            echo ucfirst(get_field('lesson_type', $post_id) ?: 'reading');
            break;
        case 'lesson_duration':
            echo get_field('lesson_duration', $post_id) ?: '-';
            break;
    }
}
add_action('manage_duinav_lesson_posts_custom_column', 'duinav_lesson_column_content', 10, 2);

/**
 * Make columns sortable
 */
function duinav_sortable_columns($columns) {
    $columns['module_order'] = 'module_order';
    $columns['lesson_order'] = 'lesson_order';
    return $columns;
}
add_filter('manage_edit-duinav_module_sortable_columns', 'duinav_sortable_columns');
add_filter('manage_edit-duinav_lesson_sortable_columns', 'duinav_sortable_columns');

/**
 * Redirect old lesson URLs to new hierarchical URLs
 * This ensures backward compatibility
 */
add_action('template_redirect', 'duinav_redirect_old_lesson_urls');
function duinav_redirect_old_lesson_urls() {
    // Only run on 404 pages
    if (!is_404()) {
        return;
    }
    
    // Check if this might be an old lesson URL
    $request_uri = $_SERVER['REQUEST_URI'];
    if (preg_match('/^\/lesson\/([^\/]+)\/?$/', $request_uri, $matches)) {
        $lesson_slug = $matches[1];
        
        // Try to find the lesson
        $lesson = get_page_by_path($lesson_slug, OBJECT, 'duinav_lesson');
        if ($lesson) {
            // Get the new URL
            $new_url = get_permalink($lesson->ID);
            if ($new_url) {
                wp_redirect($new_url, 301);
                exit;
            }
        }
    }
}

/**
 * Redirect state base URLs to dashboard
 */
add_action('template_redirect', 'duinav_redirect_state_to_dashboard');
function duinav_redirect_state_to_dashboard() {
    // Check if we're on a single state page without the dashboard endpoint
    if (is_singular('duinav_state') && !get_query_var('state_view')) {
        $current_url = $_SERVER['REQUEST_URI'];
        
        // Check if URL doesn't already end with /dashboard
        if (!preg_match('/\/dashboard\/?$/', $current_url)) {
            // Redirect to dashboard view
            $redirect_url = duinav_get_state_dashboard_url(get_the_ID());
            wp_redirect($redirect_url, 301);
            exit;
        }
    }
}