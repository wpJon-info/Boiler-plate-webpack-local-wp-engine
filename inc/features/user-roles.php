<?php
/**
 * User Roles Management
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Create custom user roles on theme activation
 */
function duinav_create_user_a_and_user_b_roles() {
    // Remove existing roles first to ensure clean setup
    remove_role('user_a');
    remove_role('user_b');
    
    // Create User A role with WooCommerce customer capabilities
    add_role('user_a', 'User A', array(
        'read' => true,
        'edit_posts' => false,
        'upload_files' => false,
        // WooCommerce customer capabilities
        'view_order' => true,
        'pay_for_order' => true,
        'cancel_order' => true,
        'order_again' => true,
        'read_private_shop_orders' => true,
        'read_private_shop_coupons' => true,
        'edit_shop_orders' => true,
        'edit_shop_coupons' => true
    ));
    
    // Create User B role with same capabilities
    add_role('user_b', 'User B', array(
        'read' => true,
        'edit_posts' => false,
        'upload_files' => false,
        // WooCommerce customer capabilities
        'view_order' => true,
        'pay_for_order' => true,
        'cancel_order' => true,
        'order_again' => true,
        'read_private_shop_orders' => true,
        'read_private_shop_coupons' => true,
        'edit_shop_orders' => true,
        'edit_shop_coupons' => true
    ));
}
add_action('after_switch_theme', 'duinav_create_user_a_and_user_b_roles');
add_action('init', 'duinav_create_user_a_and_user_b_roles');

/**
 * Remove custom user roles on theme deactivation
 */
function duinav_remove_user_a_and_user_b_roles() {
    remove_role('user_a');
    remove_role('user_b');
}
add_action('switch_theme', 'duinav_remove_user_a_and_user_b_roles');

/**
 * Check if user is User A
 * 
 * @param int $user_id Optional user ID, defaults to current user
 * @return bool True if user has user_a role
 */
function duinav_is_user_a($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return false;
    }
    
    $user = get_userdata($user_id);
    return $user && in_array('user_a', $user->roles);
}

/**
 * Check if user is User B
 * 
 * @param int $user_id Optional user ID, defaults to current user
 * @return bool True if user has user_b role
 */
function duinav_is_user_b($user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    if (!$user_id) {
        return false;
    }
    
    $user = get_userdata($user_id);
    return $user && in_array('user_b', $user->roles);
}

/**
 * Legacy function aliases for backwards compatibility
 */
function create_user_a_and_user_b_roles() {
    duinav_create_user_a_and_user_b_roles();
}

function remove_user_a_and_user_b_roles() {
    duinav_remove_user_a_and_user_b_roles();
}

function is_user_a($user_id = null) {
    return duinav_is_user_a($user_id);
}

function is_user_b($user_id = null) {
    return duinav_is_user_b($user_id);
}

/**
 * Add custom columns to users list in admin
 */
function duinav_add_user_role_column($columns) {
    $columns['user_type'] = __('User Type', 'duinav');
    return $columns;
}
add_filter('manage_users_columns', 'duinav_add_user_role_column');

/**
 * Display user type in admin users list
 */
function duinav_show_user_role_column($value, $column_name, $user_id) {
    if ($column_name === 'user_type') {
        if (duinav_is_user_a($user_id)) {
            return '<span style="color: #0073aa;">User A</span>';
        } elseif (duinav_is_user_b($user_id)) {
            return '<span style="color: #00a32a;">User B</span>';
        } else {
            return '<span style="color: #999;">—</span>';
        }
    }
    return $value;
}
add_filter('manage_users_custom_column', 'duinav_show_user_role_column', 10, 3);

/**
 * Add user type filter dropdown in admin users list
 */
function duinav_add_user_type_filter() {
    if (isset($_GET['user_type'])) {
        $user_type = sanitize_text_field($_GET['user_type']);
        ?>
        <select name="user_type" id="user_type">
            <option value=""><?php _e('All User Types', 'duinav'); ?></option>
            <option value="user_a" <?php selected($user_type, 'user_a'); ?>>User A</option>
            <option value="user_b" <?php selected($user_type, 'user_b'); ?>>User B</option>
        </select>
        <?php
    }
}
add_action('restrict_manage_users', 'duinav_add_user_type_filter');

/**
 * Filter users by type in admin
 */
function duinav_filter_users_by_type($query) {
    global $pagenow;
    
    if (is_admin() && $pagenow === 'users.php' && isset($_GET['user_type']) && !empty($_GET['user_type'])) {
        $query->set('role__in', array($_GET['user_type']));
    }
}
add_action('pre_get_users', 'duinav_filter_users_by_type');

/**
 * Get module access for user
 * 
 * @param int $module_id Module ID
 * @param int $user_id User ID
 * @return bool True if user can access module
 */
function duinav_user_can_access_module($module_id, $user_id = null) {
    if (!$user_id) {
        $user_id = get_current_user_id();
    }
    
    // User B can access all modules
    if (duinav_is_user_b($user_id)) {
        return true;
    }
    
    // User A can only access modules 1-2 by default
    if (duinav_is_user_a($user_id)) {
        return intval($module_id) <= 2;
    }
    
    // Admins can access everything
    $user = get_userdata($user_id);
    if ($user && $user->has_cap('manage_options')) {
        return true;
    }
    
    return false;
}

/**
 * Log role changes for tracking
 * 
 * @param int $user_id User ID
 * @param string $from_role Previous role
 * @param string $to_role New role
 * @param string $context Context of change (e.g., 'woocommerce_order_123')
 */
function duinav_log_role_change($user_id, $from_role, $to_role, $context = '') {
    // Get existing history
    $history = get_user_meta($user_id, 'duinav_role_change_history', true);
    if (!is_array($history)) {
        $history = array();
    }
    
    // Add new entry
    $history[] = array(
        'from' => $from_role,
        'to' => $to_role,
        'date' => current_time('mysql'),
        'timestamp' => current_time('timestamp'),
        'context' => $context,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? ''
    );
    
    // Keep only last 50 entries
    if (count($history) > 50) {
        $history = array_slice($history, -50);
    }
    
    // Save history
    update_user_meta($user_id, 'duinav_role_change_history', $history);
    
    // Also update a simple "last change" meta
    update_user_meta($user_id, 'duinav_last_role_change', array(
        'from' => $from_role,
        'to' => $to_role,
        'date' => current_time('mysql'),
        'context' => $context
    ));
    
    // Log to error log if debugging
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'DUINAV Role Change: User %d changed from %s to %s (Context: %s)',
            $user_id,
            $from_role,
            $to_role,
            $context
        ));
    }
}