<?php
// Debug info - shows for everyone temporarily
$current_user = wp_get_current_user();
echo '<!-- Debug Info -->';
echo '<!-- User ID: ' . $current_user->ID . ' -->';
echo '<!-- User Roles: ' . implode(', ', $current_user->roles) . ' -->';
echo '<!-- User Caps: ' . implode(', ', array_keys($current_user->allcaps)) . ' -->';
echo '<!-- Is User A: ' . (function_exists('duinav_is_user_a') && duinav_is_user_a() ? 'Yes' : 'No') . ' -->';
echo '<!-- Can view order: ' . (current_user_can('view_order') ? 'Yes' : 'No') . ' -->';
echo '<!-- WooCommerce Active: ' . (class_exists('WooCommerce') ? 'Yes' : 'No') . ' -->';
echo '<!-- Cart Empty: ' . (class_exists('WooCommerce') && WC()->cart->is_empty() ? 'Yes' : 'No') . ' -->';
?>

<?php
/**
 * Template Name: WooCommerce Checkout
 * 
 * @package duinav
 */

get_header();
?>



<main id="primary" class="site-main woocommerce-checkout-page">
    <div class="container">
        <h1 class="page-title">Complete Your Upgrade</h1>
        
        <?php
        // Check if WooCommerce is active
        if (class_exists('WooCommerce')) {
            
            // Check if cart is empty and add product if needed
            if (WC()->cart->is_empty() && isset($_GET['add-to-cart'])) {
                $product_id = intval($_GET['add-to-cart']);
                if ($product_id === 163 && wc_get_product($product_id)) {
                    WC()->cart->add_to_cart($product_id);
                }
            }
            
            // Display WooCommerce checkout form
            echo do_shortcode('[woocommerce_checkout]');
            
        } else {
            // WooCommerce not active
            ?>
            <div class="woocommerce-notice">
                <h2>WooCommerce Not Active</h2>
                <p>Please activate WooCommerce to enable checkout.</p>
            </div>
            <?php
        }
        ?>
    </div>
</main>

<style>
.woocommerce-checkout-page {
    padding: 60px 0;
    background-color: #f8f9fa;
}

.woocommerce-checkout-page .container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.page-title {
    text-align: center;
    font-size: 2.5rem;
    margin-bottom: 40px;
    color: #1a1a2e;
}

.woocommerce-notice {
    background: #fff;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
}

.woocommerce-notice h2 {
    color: #e74c3c;
    margin-bottom: 20px;
}

/* Custom styles for WooCommerce checkout form */
.woocommerce-checkout .woocommerce-form-coupon-toggle,
.woocommerce-checkout .woocommerce-form-login-toggle {
    display: none; /* Hide coupon and login forms since user is already logged in */
}

.woocommerce-checkout #order_review_heading {
    font-size: 1.5rem;
    color: #1a1a2e;
    margin-top: 40px;
}

.woocommerce-checkout .woocommerce-checkout-review-order {
    background: #fff;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.woocommerce-checkout .place-order {
    margin-top: 30px;
}

.woocommerce-checkout #place_order {
    background: #00a651;
    color: white;
    font-size: 1.25rem;
    padding: 16px 40px;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    width: 100%;
    cursor: pointer;
    transition: all 0.3s ease;
}

.woocommerce-checkout #place_order:hover {
    background: #008c44;
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,166,81,0.3);
}
</style>

<?php
get_footer();
?>