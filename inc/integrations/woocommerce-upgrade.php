<?php
/**
 * WooCommerce User Role Upgrade Integration
 * 
 * Handles automatic user role changes from User A to User B after successful payment
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize WooCommerce upgrade integration
 */
function duinav_init_woocommerce_upgrade() {
    // Hook into various order completion events to ensure we catch all payment methods
    add_action('woocommerce_payment_complete', 'duinav_handle_upgrade_after_payment', 10, 1);
    add_action('woocommerce_order_status_completed', 'duinav_handle_upgrade_after_payment', 10, 1);
    add_action('woocommerce_order_status_processing', 'duinav_handle_upgrade_after_payment', 10, 1);
    
    // Hook for manual order status changes in admin
    add_action('woocommerce_order_status_changed', 'duinav_handle_order_status_change', 10, 4);
}
add_action('init', 'duinav_init_woocommerce_upgrade');

/**
 * Main handler for upgrading user after payment
 * 
 * @param int $order_id WooCommerce order ID
 */
function duinav_handle_upgrade_after_payment($order_id) {
    // Prevent multiple executions
    if (get_post_meta($order_id, '_duinav_upgrade_processed', true)) {
        return;
    }
    
    // Get order object
    $order = wc_get_order($order_id);
    if (!$order) {
        return;
    }
    
    // Check if order contains our upgrade product
    $upgrade_product_id = 163; // Your User B upgrade product ID
    $contains_upgrade = false;
    
    foreach ($order->get_items() as $item) {
        if ($item->get_product_id() == $upgrade_product_id) {
            $contains_upgrade = true;
            break;
        }
    }
    
    if (!$contains_upgrade) {
        return;
    }
    
    // Get user ID from order
    $user_id = $order->get_user_id();
    if (!$user_id) {
        duinav_log_upgrade_error($order_id, 'No user ID found for order');
        return;
    }
    
    // Verify user currently has User A role
    if (!duinav_is_user_a($user_id)) {
        duinav_log_upgrade_error($order_id, 'User is not User A', $user_id);
        return;
    }
    
    // Perform the upgrade
    $upgrade_result = duinav_upgrade_user_role($user_id, $order_id);
    
    if ($upgrade_result) {
        // Mark as processed to prevent duplicate upgrades
        update_post_meta($order_id, '_duinav_upgrade_processed', true);
        update_post_meta($order_id, '_duinav_upgrade_date', current_time('mysql'));
        
        // Add order note
        $order->add_order_note(__('User successfully upgraded from User A to User B', 'duinav'));
        
        // Trigger additional actions
        do_action('duinav_user_upgraded', $user_id, $order_id);
        
        // Send confirmation email
        duinav_send_upgrade_confirmation_email($user_id, $order_id);
        
        // Clear any user-related caches
        clean_user_cache($user_id);
        
        // Log success
        duinav_log_upgrade_success($order_id, $user_id);
    } else {
        // Log failure
        duinav_log_upgrade_error($order_id, 'Failed to upgrade user role', $user_id);
        $order->add_order_note(__('Failed to upgrade user role - manual intervention required', 'duinav'));
    }
}

/**
 * Handle order status changes (for manual status updates)
 */
function duinav_handle_order_status_change($order_id, $from_status, $to_status, $order) {
    // Only process if changing TO completed or processing
    if (!in_array($to_status, array('completed', 'processing'))) {
        return;
    }
    
    // Only process if changing FROM a non-completed status
    if (in_array($from_status, array('completed', 'processing'))) {
        return;
    }
    
    // Run the upgrade handler
    duinav_handle_upgrade_after_payment($order_id);
}

/**
 * Upgrade user role from User A to User B
 * 
 * @param int $user_id User ID to upgrade
 * @param int $order_id Order ID for reference
 * @return bool Success status
 */
function duinav_upgrade_user_role($user_id, $order_id) {
    try {
        // Get user object
        $user = new WP_User($user_id);
        
        // Store current roles for logging
        $old_roles = $user->roles;
        
        // Remove User A role
        $user->remove_role('user_a');
        
        // Add User B role
        $user->add_role('user_b');
        
        // Log the role change
        if (function_exists('duinav_log_role_change')) {
            duinav_log_role_change($user_id, 'user_a', 'user_b', 'woocommerce_order_' . $order_id);
        }
        
        // Store upgrade metadata
        update_user_meta($user_id, 'duinav_upgraded_to_user_b', true);
        update_user_meta($user_id, 'duinav_upgrade_date', current_time('mysql'));
        update_user_meta($user_id, 'duinav_upgrade_order_id', $order_id);
        
        // Store previous role for potential rollback
        update_user_meta($user_id, 'duinav_previous_roles', $old_roles);
        
        return true;
        
    } catch (Exception $e) {
        error_log('DUINAV Upgrade Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send upgrade confirmation email
 * 
 * @param int $user_id User ID
 * @param int $order_id Order ID
 */
function duinav_send_upgrade_confirmation_email($user_id, $order_id) {
    $user = get_userdata($user_id);
    if (!$user) {
        return;
    }
    
    $to = $user->user_email;
    $subject = __('Welcome to User B - Full Access Unlocked!', 'duinav');
    
    // Build email content
    $message = sprintf(
        __("Hi %s,\n\n", 'duinav'),
        $user->first_name ?: $user->display_name
    );
    
    $message .= __("Congratulations! Your upgrade to User B is complete.\n\n", 'duinav');
    $message .= __("You now have full access to:\n", 'duinav');
    $message .= __("✓ All 12 comprehensive modules\n", 'duinav');
    $message .= __("✓ State-specific legal guidance\n", 'duinav');
    $message .= __("✓ Downloadable templates and resources\n", 'duinav');
    $message .= __("✓ Attorney directory\n", 'duinav');
    $message .= __("✓ Lifetime updates\n\n", 'duinav');
    
    $message .= sprintf(
        __("Access your dashboard here: %s\n\n", 'duinav'),
        home_url('/dashboard')
    );
    
    $message .= sprintf(
        __("Order Reference: #%s\n\n", 'duinav'),
        $order_id
    );
    
    $message .= __("If you have any questions, please don't hesitate to contact our support team.\n\n", 'duinav');
    $message .= __("Best regards,\nThe DUI Navigate Team", 'duinav');
    
    // Set headers
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
    );
    
    // Send email
    wp_mail($to, $subject, $message, $headers);
}

/**
 * Log successful upgrade
 */
function duinav_log_upgrade_success($order_id, $user_id) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log(sprintf(
            'DUINAV Upgrade Success: User %d upgraded via Order %d',
            $user_id,
            $order_id
        ));
    }
}

/**
 * Log upgrade errors
 */
function duinav_log_upgrade_error($order_id, $message, $user_id = 0) {
    error_log(sprintf(
        'DUINAV Upgrade Error: Order %d - %s (User: %d)',
        $order_id,
        $message,
        $user_id
    ));
}

/**
 * Handle refunds - downgrade user back to User A
 */
add_action('woocommerce_order_status_refunded', 'duinav_handle_upgrade_refund');

function duinav_handle_upgrade_refund($order_id) {
    // Check if this order was an upgrade
    if (!get_post_meta($order_id, '_duinav_upgrade_processed', true)) {
        return;
    }
    
    $order = wc_get_order($order_id);
    $user_id = $order->get_user_id();
    
    if ($user_id && duinav_is_user_b($user_id)) {
        // Downgrade back to User A
        $user = new WP_User($user_id);
        $user->remove_role('user_b');
        $user->add_role('user_a');
        
        // Update metadata
        delete_user_meta($user_id, 'duinav_upgraded_to_user_b');
        update_user_meta($user_id, 'duinav_downgrade_date', current_time('mysql'));
        update_user_meta($user_id, 'duinav_downgrade_reason', 'refund_order_' . $order_id);
        
        // Log the change
        if (function_exists('duinav_log_role_change')) {
            duinav_log_role_change($user_id, 'user_b', 'user_a', 'refund_order_' . $order_id);
        }
        
        // Add order note
        $order->add_order_note(__('User downgraded from User B to User A due to refund', 'duinav'));
        
        // Clear cache
        clean_user_cache($user_id);
    }
}

/**
 * Add custom order actions in admin
 */
add_filter('woocommerce_order_actions', 'duinav_add_order_upgrade_action', 10, 2);

function duinav_add_order_upgrade_action($actions, $order) {
    // Only show for orders containing upgrade product
    $upgrade_product_id = 163;
    $contains_upgrade = false;
    
    foreach ($order->get_items() as $item) {
        if ($item->get_product_id() == $upgrade_product_id) {
            $contains_upgrade = true;
            break;
        }
    }
    
    if ($contains_upgrade) {
        $actions['duinav_process_upgrade'] = __('Process User Upgrade', 'duinav');
    }
    
    return $actions;
}

// Handle the custom action
add_action('woocommerce_order_action_duinav_process_upgrade', 'duinav_process_upgrade_action');

function duinav_process_upgrade_action($order) {
    // Force process the upgrade
    delete_post_meta($order->get_id(), '_duinav_upgrade_processed');
    duinav_handle_upgrade_after_payment($order->get_id());
}