<?php
/**
 * Template Name: Upgrade
 * 
 * Upgrade page template for converting User A to User B
 *
 * @package duinav
 */

// Get current user info
$current_user = wp_get_current_user();
$user_id = get_current_user_id();
$is_logged_in = is_user_logged_in();

// Check user role if functions exist
$is_user_a = false;
$is_user_b = false;

if ($is_logged_in) {
    if (function_exists('duinav_is_user_a')) {
        $is_user_a = duinav_is_user_a($user_id);
    } else {
        // Fallback to checking roles directly
        $user = get_userdata($user_id);
        $is_user_a = $user && in_array('user_a', $user->roles);
    }
    
    if (function_exists('duinav_is_user_b')) {
        $is_user_b = duinav_is_user_b($user_id);
    } else {
        // Fallback to checking roles directly
        $user = get_userdata($user_id);
        $is_user_b = $user && in_array('user_b', $user->roles);
    }
}

// Get state context if provided
$from_module = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : '';
$state_param = isset($_GET['state']) ? sanitize_text_field($_GET['state']) : '';

// If user is already User B, maybe redirect to dashboard
if ($is_user_b) {
    // You might want to show a "already upgraded" message instead
    // wp_redirect(duinav_get_dashboard_url($user_id));
    // exit;
}

get_header();

// Temporary debug - remove after testing
echo '<!-- Page Template: ' . basename(get_page_template()) . ' -->';
echo '<!-- Is Page Template: ' . (is_page_template('page-upgrade.php') ? 'YES' : 'NO') . ' -->';
?>

<main id="primary" class="site-main upgrade-page">




<!-- Pricing Section -->
    <section id="pricing" class="pricing-section">
        <div class="container">
            
            <!-- New Section Header -->
            <div class="section-header" style="text-align: center; margin-bottom: 4rem;">
                <h2 class="section-title" style="font-size: 2.5rem; font-weight: 700; color: #1a1a2e; margin-bottom: 1.5rem;">Unlock Your Complete DUI Defense System</h2>
                <p class="section-subtitle" style="font-size: 1.125rem; color: #666; max-width: 800px; margin: 0 auto 3rem auto; line-height: 1.6; padding: 0 20px;">
                    Join thousands who've successfully navigated their DUI case with confidence. 
                    Get instant access to expert guidance, state-specific strategies, and proven templates 
                    that have helped over 10,000 people minimize penalties and protect their future.
                </p>
            </div>
            
            <div class="pricing-content">
                <div class="pricing-card">
                    <div class="price-badge">BEST VALUE</div>
                    <h3 class="price-title">Lifetime Access</h3>
                    <div class="price-amount">
                        <span class="currency">$</span>
                        <span class="amount">97</span>
                        <span class="period">one-time</span>
                    </div>
                    
                    <ul class="price-features">
                        <li>✓ Instant access to all 12 modules</li>
                        <li>✓ All 50 states included</li>
                        <li>✓ Downloadable resources & templates</li>
                        <li>✓ Attorney directory access</li>
                        <li>✓ Lifetime updates</li>
                        <li>✓ 30-day money-back guarantee</li>
                    </ul>
                    
                    <div class="price-comparison">
                        <p>Compare to: <span class="strike">$497</span> for a DUI attorney consultation</p>
                    </div>
                    
                    <button class="btn-upgrade btn-primary btn-large" data-price="97" onclick="window.location.href='<?php echo esc_url(add_query_arg('add-to-cart', 163, home_url('/checkout-woocommerce/'))); ?>'">
                        Upgrade to User B Now
                    </button>
                    
                    <div class="payment-methods">
                        <p>Secure payment via:</p>
                        <div class="payment-icons">
                            <span>💳</span> <!-- Replace with actual payment icons -->
                        </div>
                    </div>
                </div>
                
                <div class="pricing-testimonials">
                    <h4>What Our Users Say</h4>
                    
                    <div class="testimonial">
                        <div class="stars">⭐⭐⭐⭐⭐</div>
                        <p>"The state-specific guidance was invaluable. I knew exactly what to expect at each step of my case."</p>
                        <cite>- Sarah M., California</cite>
                    </div>
                    
                    <div class="testimonial">
                        <div class="stars">⭐⭐⭐⭐⭐</div>
                        <p>"Worth every penny. The DMV hearing prep alone saved my license and my job."</p>
                        <cite>- Michael R., Texas</cite>
                    </div>
                    
                    <div class="testimonial">
                        <div class="stars">⭐⭐⭐⭐⭐</div>
                        <p>"I was lost after my DUI arrest. This system gave me a clear path forward and peace of mind."</p>
                        <cite>- Jennifer L., Florida</cite>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- What's Included -->
    <section class="whats-included">
        <div class="container">
            <h2 class="section-title">Everything You Need to Navigate Your DUI Case</h2>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">📚</div>
                    <h3>12 Comprehensive Modules</h3>
                    <p>Step-by-step guidance through every stage of your DUI case, from arrest to license reinstatement.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🗺️</div>
                    <h3>50-State Coverage</h3>
                    <p>State-specific laws, procedures, and requirements tailored to your location.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📄</div>
                    <h3>Legal Document Templates</h3>
                    <p>Pre-written templates for court letters, DMV forms, and other essential documents.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">⚖️</div>
                    <h3>Attorney Directory</h3>
                    <p>Curated list of DUI attorneys in your area with ratings and specializations.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🚗</div>
                    <h3>DMV Hearing Prep</h3>
                    <p>Complete guide to requesting and winning your DMV hearing to save your license.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">💰</div>
                    <h3>Cost Calculators</h3>
                    <p>Estimate fines, fees, and total costs specific to your state and situation.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits Comparison -->
    <section class="benefits-comparison">
        <div class="container">
            <h2 class="section-title">See What You're Missing</h2>
            <p class="section-subtitle">Upgrade to User B and unlock the complete DUI recovery system</p>
            
            <div class="comparison-table">
                <div class="comparison-header">
                    <div class="col-feature">Features</div>
                    <div class="col-user-a">
                        <h3>User A</h3>
                        <span class="label">Free</span>
                    </div>
                    <div class="col-user-b">
                        <h3>User B</h3>
                        <span class="label">Premium</span>
                    </div>
                </div>
                
                <div class="comparison-row">
                    <div class="col-feature">Basic DUI Information</div>
                    <div class="col-user-a"><span class="check">✓</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row">
                    <div class="col-feature">First 2 Modules</div>
                    <div class="col-user-a"><span class="check">✓</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">All 12 Comprehensive Modules</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">State-Specific Legal Guidance</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">Downloadable Resources & Templates</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">Attorney Directory Access</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">DMV Hearing Preparation</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">Court Appearance Guidance</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">Insurance & SR-22 Help</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
                
                <div class="comparison-row highlight">
                    <div class="col-feature">Lifetime Updates</div>
                    <div class="col-user-a"><span class="cross">✗</span></div>
                    <div class="col-user-b"><span class="check">✓</span></div>
                </div>
            </div>
        </div>
    </section>


<!-- FAQ Section -->
    <section class="faq-section">
        <div class="container">
            <h2 class="section-title">Frequently Asked Questions</h2>
            
            <div class="faq-grid">
                <div class="faq-item">
                    <h3>How do I get access after payment?</h3>
                    <p>Immediately after payment, your account will be upgraded to User B status. You'll have instant access to all locked content without any waiting period.</p>
                </div>
                
                <div class="faq-item">
                    <h3>Is this a subscription or one-time payment?</h3>
                    <p>This is a one-time payment of $97. You'll have lifetime access to all content and future updates. No recurring charges.</p>
                </div>
                
                <div class="faq-item">
                    <h3>What if I'm not satisfied?</h3>
                    <p>We offer a 30-day money-back guarantee. If you're not completely satisfied, contact us for a full refund.</p>
                </div>
                
                <div class="faq-item">
                    <h3>Will this work for my state?</h3>
                    <p>Yes! Our system covers all 50 states with specific guidance for each state's laws, procedures, and requirements.</p>
                </div>
                
                <div class="faq-item">
                    <h3>Do I need a lawyer if I use this?</h3>
                    <p>While our system provides comprehensive guidance, we always recommend consulting with an attorney for your specific case. We even provide a directory of qualified DUI attorneys.</p>
                </div>
                
                <div class="faq-item">
                    <h3>How long do I have access?</h3>
                    <p>Forever! Once you upgrade to User B, you have lifetime access to all content and any future updates we add to the system.</p>
                </div>
            </div>
        </div>
    </section>













    <!-- Hero Section -->
    <!-- <section class="upgrade-hero">
        <div class="container">
            <div class="hero-content">
                <div class="hero-badge">🔓 UNLOCK FULL ACCESS</div>
                <h1 class="hero-title">
                    Complete Your DUI Recovery Journey with 
                    <span class="highlight">Unlimited Access</span>
                </h1>
                <p class="hero-subtitle">
                    Get instant access to all modules, lessons, and resources across all states. 
                    Join thousands who have successfully navigated their DUI cases with our comprehensive system.
                </p>
                
                <?php if ($from_module): ?>
                <div class="context-message">
                    <p>👋 We noticed you were trying to access <strong>Module <?php echo esc_html($from_module); ?></strong>. 
                    Upgrade now to unlock this module and everything else!</p>
                </div>
                <?php endif; ?>
                
                <div class="hero-cta">
                    <a href="#pricing" class="btn-primary btn-large">
                        Upgrade Now - Only $97
                    </a>
                    <p class="guarantee">30-day money-back guarantee</p>
                </div>
                
                <div class="hero-stats">
                    <div class="stat">
                        <strong>15,000+</strong>
                        <span>Success Stories</span>
                    </div>
                    <div class="stat">
                        <strong>50</strong>
                        <span>States Covered</span>
                    </div>
                    <div class="stat">
                        <strong>98%</strong>
                        <span>Satisfaction Rate</span>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

    

    

   

    

    <!-- Final CTA -->
    <!-- <section class="final-cta">
        <div class="container">
            <h2>Ready to Take Control of Your DUI Case?</h2>
            <p>Join thousands who have successfully navigated their DUI with our proven system.</p>
            <a href="#pricing" class="btn-primary btn-large">
                Upgrade to User B - Just $97
            </a>
            <p class="guarantee">
                <span class="icon">🛡️</span>
                30-day money-back guarantee · Secure payment · Instant access
            </p>
        </div>
    </section> -->

    <?php if (!$is_logged_in): ?>
    <!-- Login Prompt for Non-logged in Users -->
    <div class="login-overlay" id="loginOverlay">
        <div class="login-modal">
            <h3>Please Log In to Continue</h3>
            <p>You need to be logged in to upgrade your account.</p>
            <a href="<?php echo home_url('/login'); ?>" class="btn-primary">Log In</a>
            <a href="<?php echo home_url('/signup'); ?>" class="btn-secondary">Create Account</a>
        </div>
    </div>
    <?php endif; ?>

</main>

<?php
get_footer();
?>