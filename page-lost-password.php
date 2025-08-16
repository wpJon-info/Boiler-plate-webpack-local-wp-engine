<?php
/*
Template Name: Lost Password
*/

get_header();



// DEBUG: Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo '<div style="background: yellow; padding: 20px; margin: 20px; border: 2px solid red;">';
    echo '<h2>POST REQUEST DETECTED!</h2>';
    echo '<p>request_reset isset: ' . (isset($_POST['request_reset']) ? 'YES' : 'NO') . '</p>';
    echo '<p>Email submitted: ' . (isset($_POST['user_email']) ? $_POST['user_email'] : 'NOT SET') . '</p>';
    echo '<p>All POST data:</p>';
    echo '<pre>' . print_r($_POST, true) . '</pre>';
    echo '</div>';
    
    // Also log it
    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('POST in template - Email: ' . $_POST['user_email']);
    }
}

// DEBUG: Show handler function status
echo '<div style="background: lightgreen; padding: 10px; margin: 10px;">';
echo '<p>Handler function exists: ' . (function_exists('duinav_handle_lost_password_form') ? 'YES' : 'NO') . '</p>';
echo '<p>Init action fired: ' . (did_action('init') ? 'YES' : 'NO') . '</p>';
echo '<p>Template redirect fired: ' . (did_action('template_redirect') ? 'YES' : 'NO') . '</p>';
echo '</div>';

// Show log
$log_file = WP_CONTENT_DIR . '/duinav-debug.log';
if (file_exists($log_file)) {
    echo '<div style="background: lightblue; padding: 10px; margin: 10px;">';
    echo '<h3>Debug Log:</h3>';
    echo '<pre>' . file_get_contents($log_file) . '</pre>';
    echo '</div>';
}
?>


<div class="lost-password-container">
    <div class="lost-password-form">
        <div class="form-header">
            <h2 class="form-title">Reset Your Password</h2>
            <p class="form-subtitle">Enter your email address and we'll send you a link to reset your password</p>
        </div>

        <?php if (isset($_GET['error'])) : ?>
            <div class="message error" role="alert"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])) : ?>
            <div class="message success" role="alert"><?php echo esc_html(urldecode($_GET['success'])); ?></div>
        <?php endif; ?>

        <?php if (!isset($_GET['success'])) : ?>
        <form method="POST" action="" id="lostPasswordForm" class="lost-password-form-inner" novalidate>
            <?php wp_nonce_field('duinav_lost_password', 'lost_password_nonce'); ?>
            
            <div class="form-group">
                <label for="user_email">Email Address <span class="required" aria-label="required">*</span></label>
                <input type="email" 
                       id="user_email" 
                       name="user_email" 
                       class="form-input" 
                       required 
                       aria-required="true"
                       aria-describedby="email-error"
                       placeholder="Enter your email address">
                <span id="email-error" class="field-error" role="alert"></span>
            </div>

            <!-- Honeypot field -->
            <div class="form-group duinav-hp-field">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <!-- Timestamp field -->
            <input type="hidden" name="duinav_reset_timestamp" value="<?php echo time(); ?>">

            <button type="submit" class="submit-btn" name="request_reset">
                Send Reset Link
            </button>
        </form>
        <?php endif; ?>

        <div class="form-footer">
            <p class="back-to-login">
                Remember your password? 
                <a href="<?php echo get_permalink(get_page_by_path('login')); ?>">Back to Login</a>
            </p>
        </div>
    </div>
</div>

<?php get_footer(); ?>