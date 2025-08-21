<?php
/**
 * Template Name: WooCommerce Checkout
 * 
 * @package duinav
 */

// Hide warnings in production
if (!defined('WP_DEBUG') || !WP_DEBUG) {
    @ini_set('display_errors', 0);
}

get_header();

// Get current user info
$current_user = wp_get_current_user();
$display_name = $current_user->first_name ? $current_user->first_name : $current_user->display_name;
?>

<main id="primary" class="site-main dashboard-checkout-page">
    <!-- Header matching dashboard style -->
    

    <!-- Main checkout container -->
    <div class="checkout-container">
        <div class="checkout-content">
            <!-- Page title -->
            <div class="checkout-page-header">
                <h1 class="page-title">Complete Your Upgrade</h1>
                <p class="page-subtitle">Unlock all modules and accelerate your DUI recovery journey</p>
            </div>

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
                
                // Custom checkout wrapper
                echo '<div class="checkout-form-wrapper">';
                echo do_shortcode('[woocommerce_checkout]');
                echo '</div>';
                
            } else {
                // WooCommerce not active
                ?>
                <div class="checkout-notice-card">
                    <div class="notice-icon">⚠️</div>
                    <h2>WooCommerce Not Active</h2>
                    <p>Please activate WooCommerce to enable checkout.</p>
                    <a href="<?php echo admin_url('plugins.php'); ?>" class="btn-primary">Go to Plugins</a>
                </div>
                <?php
            }
            ?>

            <!-- Security badges -->
            <div class="security-badges">
                <div class="badge">
                    <span class="badge-icon">🔒</span>
                    <span class="badge-text">SSL Secure</span>
                </div>
                <div class="badge">
                    <span class="badge-icon">🛡️</span>
                    <span class="badge-text">Safe Checkout</span>
                </div>
                <div class="badge">
                    <span class="badge-icon">💳</span>
                    <span class="badge-text">PCI Compliant</span>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
get_footer();
?>