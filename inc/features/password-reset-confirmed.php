<?php
/*
Template Name: Password Reset Confirmed
*/

// Include our standalone handler
require_once get_template_directory() . '/inc/features/password-reset-confirmed.php';

// Process form submission BEFORE any output
$process_result = duinav_process_password_reset_confirmed_form();

// Handle redirect if password was successfully reset
if ($process_result && $process_result['success']) {
    wp_redirect($process_result['redirect']);
    exit;
}

// Get any error from processing
$error_message = '';
if ($process_result && !$process_result['success'] && !empty($process_result['error'])) {
    $error_message = $process_result['error'];
}

get_header();

// Check if we should show the reset form
$show_form = duinav_should_show_reset_form();

// Check for errors in URL (from previous attempts)
if (empty($error_message) && isset($_GET['reset_error'])) {
    $error_message = urldecode($_GET['reset_error']);
} elseif (empty($error_message) && !$show_form && isset($_GET['action'])) {
    // Get specific error for invalid link
    $error_message = duinav_get_reset_link_error();
}

// Get URL parameters for form
$email = isset($_GET['email']) ? urldecode($_GET['email']) : '';
$key = isset($_GET['key']) ? $_GET['key'] : '';

// DEBUG: Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST' && WP_DEBUG) {
    echo '<div style="background: yellow; padding: 20px; margin: 20px; border: 2px solid red;">';
    echo '<h2>POST REQUEST DETECTED!</h2>';
    echo '<p>duinav_confirm_password_reset isset: ' . (isset($_POST['duinav_confirm_password_reset']) ? 'YES' : 'NO') . '</p>';
    echo '<p>Email submitted: ' . (isset($_POST['user_email']) ? $_POST['user_email'] : 'NOT SET') . '</p>';
    echo '<p>Process result: ' . ($process_result ? print_r($process_result, true) : 'No processing occurred') . '</p>';
    echo '<p>All POST data:</p>';
    echo '<pre>' . print_r($_POST, true) . '</pre>';
    echo '</div>';
}

// DEBUG: Show handler function status
if (WP_DEBUG) {
    echo '<div style="background: lightgreen; padding: 10px; margin: 10px;">';
    echo '<p>Handler function exists: ' . (function_exists('duinav_process_password_reset_confirmed_form') ? 'YES' : 'NO') . '</p>';
    echo '<p>Validation function exists: ' . (function_exists('duinav_validate_reset_token_standalone') ? 'YES' : 'NO') . '</p>';
    echo '<p>Show form: ' . ($show_form ? 'YES' : 'NO') . '</p>';
    echo '</div>';
}

// Show log
if (WP_DEBUG) {
    $log_file = WP_CONTENT_DIR . '/debug.log';
    if (file_exists($log_file)) {
        echo '<div style="background: lightblue; padding: 10px; margin: 10px;">';
        echo '<h3>Debug Log (last 20 lines):</h3>';
        $lines = file($log_file);
        $last_lines = array_slice($lines, -20);
        echo '<pre>' . implode('', $last_lines) . '</pre>';
        echo '</div>';
    }
}
?>

<div class="lost-password-container">
    <div class="lost-password-form">
        
        <?php if ($show_form) : ?>
            <!-- Password Reset Form -->
            <div class="form-header">
                <h2 class="form-title">Create New Password</h2>
                <p class="form-subtitle">Please enter your new password below</p>
            </div>
            
            <?php if ($error_message) : ?>
                <div class="message error" role="alert"><?php echo esc_html($error_message); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="passwordResetConfirmedForm" class="lost-password-form-inner" novalidate>
                <?php wp_nonce_field('duinav_password_reset_confirmed', 'reset_nonce'); ?>
                <input type="hidden" name="duinav_confirm_password_reset" value="1">
                <input type="hidden" name="user_email" value="<?php echo esc_attr($email); ?>">
                <input type="hidden" name="reset_key" value="<?php echo esc_attr($key); ?>">
                
                <div class="form-group">
                    <label for="new_password">New Password <span class="required" aria-label="required">*</span></label>
                    <input type="password" 
                           id="new_password" 
                           name="new_password" 
                           class="form-input"
                           required 
                           aria-required="true"
                           aria-describedby="password-error"
                           minlength="8"
                           autocomplete="new-password"
                           placeholder="Enter your new password (min. 8 characters)">
                    <span id="password-error" class="field-error" role="alert"></span>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required" aria-label="required">*</span></label>
                    <input type="password" 
                           id="confirm_password" 
                           name="confirm_password" 
                           class="form-input"
                           required 
                           aria-required="true"
                           aria-describedby="confirm-error"
                           minlength="8"
                           autocomplete="new-password"
                           placeholder="Confirm your new password">
                    <span id="confirm-error" class="field-error" role="alert"></span>
                </div>
                
                <button type="submit" class="submit-btn" name="reset_password">
                    Reset Password
                </button>
            </form>
            
        <?php else : ?>
            <!-- Error State -->
            <div class="form-header">
                <h2 class="form-title">Password Reset Link Invalid</h2>
                <p class="form-subtitle">This password reset link is invalid or has expired</p>
            </div>
            
            <div class="message error" role="alert">
                <?php if ($error_message) : ?>
                    <?php echo esc_html($error_message); ?>
                <?php else : ?>
                    The password reset link you clicked is no longer valid.
                <?php endif; ?>
                
                <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #ec7063;">
                    <strong>This could happen because:</strong>
                    <ul style="margin: 10px 0 0 20px; list-style-type: disc;">
                        <li>The link has expired (valid for 1 hour)</li>
                        <li>You've already used this link to reset your password</li>
                        <li>The link was copied incorrectly</li>
                    </ul>
                </div>
            </div>
            
            <a href="<?php echo home_url('/lost-password/'); ?>" class="submit-btn">
                Request New Password Reset
            </a>
        <?php endif; ?>
        
        <div class="form-footer">
            <p class="back-to-login">
                <a href="<?php echo get_permalink(get_page_by_path('login')); ?>">Back to Login</a>
            </p>
        </div>
    </div>
</div>

<?php 
// Additional debug info at bottom of page
if (WP_DEBUG && isset($_GET['email']) && !empty($_GET['email'])) : 
    $debug_user = get_user_by('email', urldecode($_GET['email']));
?>
    <div style="margin: 40px auto; max-width: 600px; padding: 20px; background: #f5f5f5; border: 1px solid #ddd; font-family: monospace; font-size: 12px;">
        <h3>Debug Information</h3>
        <pre>
URL Parameters:
- action: <?php echo esc_html(isset($_GET['action']) ? $_GET['action'] : 'not set'); ?>
- key: <?php echo esc_html(isset($_GET['key']) ? substr($_GET['key'], 0, 10) . '...' : 'not set'); ?>
- email: <?php echo esc_html(isset($_GET['email']) ? $_GET['email'] : 'not set'); ?>

User Check:
- User found: <?php echo $debug_user ? 'YES (ID: ' . $debug_user->ID . ')' : 'NO'; ?>
<?php if ($debug_user) : ?>
- Has reset token: <?php echo get_user_meta($debug_user->ID, 'duinav_reset_key', true) ? 'YES' : 'NO'; ?>
- Token expires: <?php 
    $expiry = get_user_meta($debug_user->ID, 'duinav_reset_key_expiry', true);
    if ($expiry) {
        echo date('Y-m-d H:i:s', $expiry) . ' (' . human_time_diff(time(), $expiry) . ')';
    } else {
        echo 'Not set';
    }
?>
<?php endif; ?>
        </pre>
    </div>
<?php endif; ?>

<?php get_footer(); ?>