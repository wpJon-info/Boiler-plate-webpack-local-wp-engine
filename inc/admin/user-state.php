<?php
/**
 * User State Admin Functionality
 * Adds state column to users table in WP Admin
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add State column to users table
 * 
 * @param array $columns Existing columns
 * @return array Modified columns
 */
function duinav_add_state_column($columns) {
    // Add state column after email
    $new_columns = array();
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'email') {
            $new_columns['user_state'] = __('State', 'duinav');
        }
    }
    
    // If email column doesn't exist, add at the end
    if (!isset($new_columns['user_state'])) {
        $new_columns['user_state'] = __('State', 'duinav');
    }
    
    return $new_columns;
}
add_filter('manage_users_columns', 'duinav_add_state_column');

/**
 * Display state in the column
 * 
 * @param string $value Column value
 * @param string $column_name Column name
 * @param int $user_id User ID
 * @return string Column content
 */
function duinav_show_state_column($value, $column_name, $user_id) {
    if ('user_state' === $column_name) {
        $state_id = get_user_meta($user_id, 'user_state', true);
        
        if ($state_id) {
            $state_post = get_post($state_id);
            if ($state_post && $state_post->post_type === 'duinav_state') {
                return '<strong>' . esc_html($state_post->post_title) . '</strong>';
            }
        }
        
        return '<span style="color: #999;">—</span>';
    }
    
    return $value;
}
add_action('manage_users_custom_column', 'duinav_show_state_column', 10, 3);

/**
 * Make the state column sortable
 * 
 * @param array $columns Sortable columns
 * @return array Modified sortable columns
 */
function duinav_make_state_column_sortable($columns) {
    $columns['user_state'] = 'user_state';
    return $columns;
}
add_filter('manage_users_sortable_columns', 'duinav_make_state_column_sortable');

/**
 * Handle the sorting query for state column
 * 
 * @param WP_User_Query $query User query object
 */
function duinav_sort_users_by_state($query) {
    if (!is_admin()) {
        return;
    }
    
    $orderby = $query->get('orderby');
    
    if ('user_state' === $orderby) {
        // Join with posts table to sort by state name
        global $wpdb;
        
        $query->query_from .= " LEFT JOIN {$wpdb->usermeta} AS um ON {$wpdb->users}.ID = um.user_id AND um.meta_key = 'user_state'";
        $query->query_from .= " LEFT JOIN {$wpdb->posts} AS p ON um.meta_value = p.ID";
        
        $order = $query->get('order') === 'DESC' ? 'DESC' : 'ASC';
        $query->query_orderby = "ORDER BY p.post_title {$order}";
    }
}
add_action('pre_get_users', 'duinav_sort_users_by_state');

/**
 * Add state filter dropdown to users list
 * 
 * @param string $which Top or bottom of table
 */
function duinav_add_state_filter_dropdown($which) {
    if ($which !== 'top') {
        return;
    }
    
    // Get all states
    $states = get_posts(array(
        'post_type' => 'duinav_state',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'post_status' => 'publish'
    ));
    
    if (empty($states)) {
        return;
    }
    
    $current_state = isset($_GET['filter_state']) ? intval($_GET['filter_state']) : '';
    ?>
    <label class="screen-reader-text" for="filter_state"><?php _e('Filter by state', 'duinav'); ?></label>
    <select name="filter_state" id="filter_state" style="float: none; margin-left: 5px;">
        <option value=""><?php _e('All States', 'duinav'); ?></option>
        <?php foreach ($states as $state) : ?>
            <option value="<?php echo esc_attr($state->ID); ?>" <?php selected($current_state, $state->ID); ?>>
                <?php echo esc_html($state->post_title); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php
    submit_button(__('Filter', 'duinav'), 'secondary', 'filter_users', false);
}
add_action('restrict_manage_users', 'duinav_add_state_filter_dropdown');

/**
 * Handle state filter in user query
 * 
 * @param WP_User_Query $query User query object
 */
function duinav_filter_users_by_state($query) {
    if (!is_admin()) {
        return;
    }
    
    if (isset($_GET['filter_state']) && !empty($_GET['filter_state'])) {
        $state_id = intval($_GET['filter_state']);
        
        $query->set('meta_query', array(
            array(
                'key' => 'user_state',
                'value' => $state_id,
                'compare' => '='
            )
        ));
    }
}
add_action('pre_get_users', 'duinav_filter_users_by_state');

/**
 * Add bulk action to assign state
 * 
 * @param array $actions Existing bulk actions
 * @return array Modified bulk actions
 */
function duinav_add_bulk_state_actions($actions) {
    // Get all states
    $states = get_posts(array(
        'post_type' => 'duinav_state',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'post_status' => 'publish'
    ));
    
    if (!empty($states)) {
        $actions['assign_state'] = __('Assign State', 'duinav');
    }
    
    return $actions;
}
add_filter('bulk_actions-users', 'duinav_add_bulk_state_actions');

/**
 * Add state statistics to user count
 */
function duinav_user_state_statistics() {
    // Get all states
    $states = get_posts(array(
        'post_type' => 'duinav_state',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'post_status' => 'publish'
    ));
    
    if (empty($states)) {
        return;
    }
    
    echo '<h3>' . __('Users by State', 'duinav') . '</h3>';
    echo '<table class="widefat" style="max-width: 400px;">';
    echo '<thead><tr><th>' . __('State', 'duinav') . '</th><th>' . __('Users', 'duinav') . '</th></tr></thead>';
    echo '<tbody>';
    
    $total_with_state = 0;
    
    foreach ($states as $state) {
        $users = get_users(array(
            'meta_key' => 'user_state',
            'meta_value' => $state->ID,
            'count_total' => true
        ));
        
        $count = count($users);
        $total_with_state += $count;
        
        echo '<tr>';
        echo '<td><strong>' . esc_html($state->post_title) . '</strong></td>';
        echo '<td>' . $count . '</td>';
        echo '</tr>';
    }
    
    // Users without state
    $all_users = count_users();
    $users_without_state = $all_users['total_users'] - $total_with_state;
    
    if ($users_without_state > 0) {
        echo '<tr style="background: #f0f0f0;">';
        echo '<td><em>' . __('No State Assigned', 'duinav') . '</em></td>';
        echo '<td>' . $users_without_state . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody></table>';
}

/**
 * Add state info to user profile page (read-only)
 * 
 * @param WP_User $user User object
 */
function duinav_show_user_state_profile($user) {
    $state_id = get_user_meta($user->ID, 'user_state', true);
    $state_name = '—';
    
    if ($state_id) {
        $state_post = get_post($state_id);
        if ($state_post && $state_post->post_type === 'duinav_state') {
            $state_name = $state_post->post_title;
        }
    }
    ?>
    <h3><?php _e('Location Information', 'duinav'); ?></h3>
    <table class="form-table">
        <tr>
            <th><label><?php _e('State', 'duinav'); ?></label></th>
            <td>
                <strong><?php echo esc_html($state_name); ?></strong>
                <p class="description"><?php _e('State selection is permanent and was chosen during registration.', 'duinav'); ?></p>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'duinav_show_user_state_profile');
add_action('edit_user_profile', 'duinav_show_user_state_profile');