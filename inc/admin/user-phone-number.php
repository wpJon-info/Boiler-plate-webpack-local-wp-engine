<?php
/**
 * User Phone Number Admin Functionality
 * Adds phone number column to users table in WP Admin
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add Phone Number column to users table
 * 
 * @param array $columns Existing columns
 * @return array Modified columns
 */
function duinav_add_phone_column($columns) {
    // Reorder columns to add phone between state and role
    $new_columns = array();
    
    foreach ($columns as $key => $value) {
        // Add columns in order
        if ($key === 'user_state') {
            $new_columns[$key] = $value;
            $new_columns['phone_number'] = __('Phone Number', 'duinav');
        } else {
            $new_columns[$key] = $value;
        }
    }
    
    // If state column doesn't exist, add phone before role column
    if (!isset($new_columns['phone_number'])) {
        $temp_columns = array();
        foreach ($new_columns as $key => $value) {
            if ($key === 'role') {
                $temp_columns['phone_number'] = __('Phone Number', 'duinav');
            }
            $temp_columns[$key] = $value;
        }
        $new_columns = $temp_columns;
    }
    
    return $new_columns;
}
add_filter('manage_users_columns', 'duinav_add_phone_column', 15); // Priority 15 to run after state column

/**
 * Display phone number in the column
 * 
 * @param string $value Column value
 * @param string $column_name Column name
 * @param int $user_id User ID
 * @return string Column content
 */
function duinav_show_phone_column($value, $column_name, $user_id) {
    if ('phone_number' === $column_name) {
        $phone = get_user_meta($user_id, 'phone_number', true);
        
        if ($phone) {
            // Format phone for display if it's a valid US number
            $phone_digits = preg_replace('/[^0-9]/', '', $phone);
            
            if (strlen($phone_digits) === 10) {
                $formatted = sprintf('(%s) %s-%s', 
                    substr($phone_digits, 0, 3),
                    substr($phone_digits, 3, 3),
                    substr($phone_digits, 6, 4)
                );
                // Make it clickable
                return '<a href="tel:+1' . esc_attr($phone_digits) . '">' . esc_html($formatted) . '</a>';
            } else {
                // Return as-is if not a standard US number
                return '<a href="tel:' . esc_attr($phone) . '">' . esc_html($phone) . '</a>';
            }
        }
        
        return '<span style="color: #999;">—</span>';
    }
    
    return $value;
}
add_action('manage_users_custom_column', 'duinav_show_phone_column', 10, 3);

/**
 * Make the phone column sortable
 * 
 * @param array $columns Sortable columns
 * @return array Modified sortable columns
 */
function duinav_make_phone_column_sortable($columns) {
    $columns['phone_number'] = 'phone_number';
    return $columns;
}
add_filter('manage_users_sortable_columns', 'duinav_make_phone_column_sortable');

/**
 * Handle the sorting query for phone column
 * 
 * @param WP_User_Query $query User query object
 */
function duinav_sort_users_by_phone($query) {
    if (!is_admin()) {
        return;
    }
    
    $orderby = $query->get('orderby');
    
    if ('phone_number' === $orderby) {
        $query->set('meta_key', 'phone_number');
        $query->set('orderby', 'meta_value');
    }
}
add_action('pre_get_users', 'duinav_sort_users_by_phone');

/**
 * Add phone field to user profile
 * 
 * @param WP_User $user User object
 */
function duinav_show_user_phone_profile($user) {
    $phone = get_user_meta($user->ID, 'phone_number', true);
    ?>
    <h3><?php _e('Contact Information', 'duinav'); ?></h3>
    <table class="form-table">
        <tr>
            <th><label for="user_phone"><?php _e('Phone Number', 'duinav'); ?></label></th>
            <td>
                <input type="tel" 
                       name="user_phone" 
                       id="user_phone" 
                       value="<?php echo esc_attr($phone); ?>" 
                       class="regular-text" 
                       placeholder="(123) 456-7890"
                       pattern="\([0-9]{3}\) [0-9]{3}-[0-9]{4}" />
                <p class="description"><?php _e('US phone number format: (123) 456-7890', 'duinav'); ?></p>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'duinav_show_user_phone_profile');
add_action('edit_user_profile', 'duinav_show_user_phone_profile');

/**
 * Save phone field from user profile
 * 
 * @param int $user_id User ID
 */
function duinav_save_user_phone_profile($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return;
    }
    
    if (isset($_POST['user_phone'])) {
        // Use the same validation function from user-authentication.php
        if (function_exists('duinav_sanitize_validate_phone')) {
            $phone_result = duinav_sanitize_validate_phone($_POST['user_phone']);
            if (empty($phone_result['errors']) && !empty($phone_result['value'])) {
                update_user_meta($user_id, 'phone_number', $phone_result['value']);
            } elseif (empty($_POST['user_phone'])) {
                // Allow clearing the phone number
                delete_user_meta($user_id, 'phone_number');
            }
        } else {
            // Fallback if validation function doesn't exist
            $phone = sanitize_text_field($_POST['user_phone']);
            update_user_meta($user_id, 'phone_number', $phone);
        }
    }
}
add_action('personal_options_update', 'duinav_save_user_phone_profile');
add_action('edit_user_profile_update', 'duinav_save_user_phone_profile');

/**
 * Add phone statistics to dashboard widget (optional)
 * 
 * @return array Statistics array
 */
function duinav_get_phone_statistics() {
    global $wpdb;
    
    // Count users with phone numbers
    $users_with_phone = $wpdb->get_var(
        "SELECT COUNT(DISTINCT user_id) 
        FROM {$wpdb->usermeta} 
        WHERE meta_key = 'phone_number' 
        AND meta_value != ''"
    );
    
    // Total users
    $total_users = count_users();
    
    return array(
        'with_phone' => $users_with_phone,
        'without_phone' => $total_users['total_users'] - $users_with_phone,
        'percentage' => $total_users['total_users'] > 0 ? round(($users_with_phone / $total_users['total_users']) * 100, 1) : 0
    );
}