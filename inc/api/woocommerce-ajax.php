<?php
/**
 * WooCommerce AJAX Handlers
 * 
 * Handles frontend AJAX requests related to user upgrades
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check upgrade status via AJAX
 */
add_action('wp_ajax_duinav_check_upgrade_status', 'duinav_ajax_check_upgrade_status');
add_action('wp_ajax_nopriv_duinav_check_upgrade_status', 'duinav_ajax_check_upgrade_status');

function duinav_ajax_check_upgrade_status() {
    // Check nonce
    if (!wp_verify_nonce($_POST['nonce'], 'duinav_ajax_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }
    
    $user_id = get_current_user_id();
    $response = array(
        'is_user_a' => duinav_is_user_a($user_id),
        'is_user_b' => duinav_is_user_b($user_id),
        'can_upgrade' => duinav_is_user_a($user_id),
        'upgrade_date' => get_user_meta($user_id, 'duinav_upgrade_date', true),
        'has_pending_order' => duinav_user_has_pending_upgrade($user_id)
    );
    
    wp_send_json_success($response);
}

/**
 * Check if user has a pending upgrade order
 */
function duinav_user_has_pending_upgrade($user_id) {
    $args = array(
        'customer_id' => $user_id,
        'status' => array('pending', 'processing', 'on-hold'),
        'limit' => 1,
        'return' => 'ids'
    );
    
    $orders = wc_get_orders($args);
    
    if (!empty($orders)) {
        foreach ($orders as $order_id) {
            $order = wc_get_order($order_id);
            foreach ($order->get_items() as $item) {
                if ($item->get_product_id() == 163) { // Upgrade product ID
                    return true;
                }
            }
        }
    }
    
    return false;
}

/**
 * Get upgrade pricing via AJAX
 */
add_action('wp_ajax_duinav_get_upgrade_pricing', 'duinav_ajax_get_upgrade_pricing');
add_action('wp_ajax_nopriv_duinav_get_upgrade_pricing', 'duinav_ajax_get_upgrade_pricing');

function duinav_ajax_get_upgrade_pricing() {
    $product_id = 163; // Upgrade product ID
    $product = wc_get_product($product_id);
    
    if (!$product) {
        wp_send_json_error('Product not found');
    }
    
    $response = array(
        'price' => $product->get_price(),
        'regular_price' => $product->get_regular_price(),
        'sale_price' => $product->get_sale_price(),
        'formatted_price' => $product->get_price_html(),
        'currency' => get_woocommerce_currency(),
        'currency_symbol' => get_woocommerce_currency_symbol(),
        'is_on_sale' => $product->is_on_sale()
    );
    
    wp_send_json_success($response);
}

/**
 * Add product to cart via AJAX
 */
add_action('wp_ajax_duinav_add_upgrade_to_cart', 'duinav_ajax_add_upgrade_to_cart');
add_action('wp_ajax_nopriv_duinav_add_upgrade_to_cart', 'duinav_ajax_add_upgrade_to_cart');

function duinav_ajax_add_upgrade_to_cart() {
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'duinav_ajax_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    if (!is_user_logged_in()) {
        wp_send_json_error(array(
            'message' => 'Please login to continue',
            'redirect' => wp_login_url(home_url('/upgrade'))
        ));
    }
    
    $user_id = get_current_user_id();
    
    // Check if user is already User B
    if (duinav_is_user_b($user_id)) {
        wp_send_json_error(array(
            'message' => 'You already have full access!',
            'redirect' => home_url('/dashboard')
        ));
    }
    
    // Check if user is User A
    if (!duinav_is_user_a($user_id)) {
        wp_send_json_error('Invalid user role');
    }
    
    // Clear cart first (optional - ensures only upgrade product is in cart)
    WC()->cart->empty_cart();
    
    // Add upgrade product to cart
    $product_id = 163;
    $quantity = 1;
    
    try {
        $cart_item_key = WC()->cart->add_to_cart($product_id, $quantity);
        
        if ($cart_item_key) {
            wp_send_json_success(array(
                'message' => 'Upgrade added to cart',
                'redirect' => wc_get_checkout_url(),
                'cart_url' => wc_get_cart_url(),
                'cart_count' => WC()->cart->get_cart_contents_count()
            ));
        } else {
            wp_send_json_error('Failed to add to cart');
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
}

/**
 * Check order status after redirect from payment
 */
add_action('wp_ajax_duinav_check_order_status', 'duinav_ajax_check_order_status');

function duinav_ajax_check_order_status() {
    if (!is_user_logged_in()) {
        wp_send_json_error('Not logged in');
    }
    
    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
    
    if (!$order_id) {
        // Try to get the most recent order for this user
        $user_id = get_current_user_id();
        $orders = wc_get_orders(array(
            'customer_id' => $user_id,
            'limit' => 1,
            'orderby' => 'date',
            'order' => 'DESC',
            'return' => 'ids'
        ));
        
        if (!empty($orders)) {
            $order_id = $orders[0];
        }
    }
    
    if (!$order_id) {
        wp_send_json_error('No order found');
    }
    
    $order = wc_get_order($order_id);
    
    if (!$order || $order->get_user_id() != get_current_user_id()) {
        wp_send_json_error('Invalid order');
    }
    
    $response = array(
        'order_id' => $order_id,
        'status' => $order->get_status(),
        'is_paid' => $order->is_paid(),
        'is_completed' => in_array($order->get_status(), array('completed', 'processing')),
        'upgrade_processed' => get_post_meta($order_id, '_duinav_upgrade_processed', true),
        'user_is_b' => duinav_is_user_b(get_current_user_id()),
        'total' => $order->get_total(),
        'payment_method' => $order->get_payment_method_title()
    );
    
    wp_send_json_success($response);
}

/**
 * Apply coupon code via AJAX
 */
add_action('wp_ajax_duinav_apply_coupon', 'duinav_ajax_apply_coupon');

function duinav_ajax_apply_coupon() {
    if (!wp_verify_nonce($_POST['nonce'], 'duinav_ajax_nonce')) {
        wp_send_json_error('Invalid security token');
    }
    
    $coupon_code = isset($_POST['coupon_code']) ? sanitize_text_field($_POST['coupon_code']) : '';
    
    if (empty($coupon_code)) {
        wp_send_json_error('Please enter a coupon code');
    }
    
    // Apply coupon
    $result = WC()->cart->apply_coupon($coupon_code);
    
    if ($result) {
        $response = array(
            'message' => 'Coupon applied successfully!',
            'cart_total' => WC()->cart->get_cart_total(),
            'discount_total' => WC()->cart->get_discount_total()
        );
        wp_send_json_success($response);
    } else {
        // Get specific error message
        $notices = wc_get_notices('error');
        $error_message = !empty($notices) ? strip_tags($notices[0]['notice']) : 'Invalid coupon code';
        wc_clear_notices();
        
        wp_send_json_error($error_message);
    }
}

/**
 * Enqueue AJAX scripts
 */
add_action('wp_enqueue_scripts', 'duinav_enqueue_woocommerce_ajax_scripts');

function duinav_enqueue_woocommerce_ajax_scripts() {
    // Only load on relevant pages
    if (!is_page(array('upgrade', 'dashboard', 'checkout')) && !is_checkout() && !is_order_received_page()) {
        return;
    }
    
    wp_enqueue_script(
        'duinav-woocommerce-ajax',
        get_template_directory_uri() . '/build/js/woocommerce-ajax.js',
        array(), // No jQuery dependency
        '1.0.0',
        true
    );
    
    wp_localize_script('duinav-woocommerce-ajax', 'duinav_wc_ajax', array(
        'ajax_url' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('duinav_ajax_nonce'),
        'upgrade_product_id' => 163,
        'is_logged_in' => is_user_logged_in(),
        'checkout_url' => wc_get_checkout_url(),
        'dashboard_url' => home_url('/dashboard'),
        'login_url' => wp_login_url(),
        'i18n' => array(
            'processing' => __('Processing...', 'duinav'),
            'redirecting' => __('Redirecting...', 'duinav'),
            'error' => __('An error occurred. Please try again.', 'duinav'),
            'upgrade_complete' => __('Upgrade complete! Redirecting to dashboard...', 'duinav')
        )
    ));
}

/**
 * Handle post-payment success page
 */
add_action('woocommerce_thankyou', 'duinav_handle_upgrade_success_page', 10, 1);

function duinav_handle_upgrade_success_page($order_id) {
    $order = wc_get_order($order_id);
    
    if (!$order) {
        return;
    }
    
    // Check if order contains upgrade product
    $contains_upgrade = false;
    foreach ($order->get_items() as $item) {
        if ($item->get_product_id() == 163) {
            $contains_upgrade = true;
            break;
        }
    }
    
    if (!$contains_upgrade) {
        return;
    }
    
    // Add success message and upgrade status
    $user_id = $order->get_user_id();
    $is_upgraded = duinav_is_user_b($user_id);
    ?>
    
    <div class="duinav-upgrade-success" style="background: #f0f8f4; padding: 20px; border-radius: 8px; margin: 20px 0; text-align: center;">
        <?php if ($is_upgraded): ?>
            <h2 style="color: #00a651; margin-bottom: 10px;">🎉 Upgrade Complete!</h2>
            <p>You now have full access to all DUI Navigate content.</p>
            <a href="<?php echo home_url('/dashboard'); ?>" class="button button-primary" style="margin-top: 15px;">Go to Dashboard</a>
        <?php else: ?>
            <h2 style="color: #ff9800; margin-bottom: 10px;">⏳ Processing Upgrade...</h2>
            <p>Your payment was successful. Your account will be upgraded within a few moments.</p>
            <p><small>If your access isn't updated within 5 minutes, please contact support.</small></p>
            <script>
            // Auto-check upgrade status
            setTimeout(function() {
                fetch(duinav_wc_ajax.ajax_url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=duinav_check_upgrade_status&nonce=' + duinav_wc_ajax.nonce
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.data.is_user_b) {
                        window.location.href = duinav_wc_ajax.dashboard_url;
                    }
                });
            }, 3000);
            </script>
        <?php endif; ?>
    </div>
    <?php
}