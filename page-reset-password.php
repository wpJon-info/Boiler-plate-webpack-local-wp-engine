<?php
/*
Template Name: Reset Password
*/

get_header();

// DEBUG: Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo '<div style="background: yellow; border: 2px solid red; padding: 20px; margin: 20px 0;">';
    echo '<h3>DEBUG: Form Submitted!</h3>';
    echo '<pre>';
    echo 'POST data: ' . print_r($_POST, true);
    echo '</pre>';
    
    // Check if handler is being called
    if (isset($_POST['reset_password'])) {
        echo '<p><strong>reset_password field is set - handler should trigger</strong></p>';
        
        // Check if the handler function exists
        if (function_exists('duinav_handle_reset_password_form')) {
            echo '<p>✓ Handler function exists</p>';
        } else {
            echo '<p>✗ Handler function NOT FOUND!</p>';
        }
    } else {
        echo '<p><strong>WARNING: reset_password field NOT SET - handler will NOT trigger!</strong></p>';
    }
    echo '</div>';
}

// Check if we have the required parameters
$action = isset($_GET['action']) ? $_GET['action'] : '';
$key = isset($_GET['key']) ? $_GET['key'] : '';
$email = isset($_GET['email']) ? urldecode($_GET['email']) : '';

$valid_reset = false;
$user = null;
$debug_message = '';

if ($action === 'reset' && !empty($key) && !empty($email)) {
    // Validate the reset request
    $user = get_user_by('email', $email);
    
    if ($user) {
        $stored_key = get_user_meta($user->ID, 'duinav_reset_key', true);
        $expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
        
        // Compare plain text tokens directly
        if ($stored_key && $key === $stored_key && $expiry > time()) {
            $valid_reset = true;
        } else {
            if (!$stored_key) {
                $debug_message = 'No reset token found for this user.';
            } elseif ($key !== $stored_key) {
                $debug_message = 'Invalid reset token.';
            } elseif ($expiry <= time()) {
                $debug_message = 'Reset token has expired.';
            }
        }
    } else {
        $debug_message = 'No user found with this email address.';
    }
} else {
    if ($action !== 'reset') $debug_message .= 'Missing action parameter. ';
    if (empty($key)) $debug_message .= 'Missing key parameter. ';
    if (empty($email)) $debug_message .= 'Missing email parameter. ';
}
?>

<div class="reset-password-container">
    <div class="reset-password-form">
        <?php if ($valid_reset) : ?>
            <div class="form-header">
                <h2 class="form-title">Create New Password</h2>
                <p class="form-subtitle">Please enter your new password below</p>
            </div>

            <?php if (isset($_GET['error'])) : ?>
                <div class="message error" role="alert"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
            <?php endif; ?>

            <form method="POST" action="" id="resetPasswordForm" class="reset-password-form-inner" novalidate>
                <!-- No JavaScript Submit Button - Added for debugging -->
                <div style="background: #ffcccc; padding: 15px; margin: 10px 0; border: 2px solid red;">
                    <p><strong>DEBUG: Having trouble? Use this button to bypass JavaScript:</strong></p>
                    <input type="submit" name="reset_password" value="Reset Password (No JS)" style="background: red; color: white; padding: 10px; cursor: pointer;">
                </div>
                
                <?php wp_nonce_field('duinav_reset_password', 'reset_password_nonce'); ?>
                <input type="hidden" name="user_email" value="<?php echo esc_attr($email); ?>">
                <input type="hidden" name="reset_key" value="<?php echo esc_attr($key); ?>">
                <!-- Add hidden field to ensure handler triggers -->
                <input type="hidden" name="reset_password" value="1">
                
                <div class="form-group">
                    <label for="new_password">New Password <span class="required" aria-label="required">*</span></label>
                    <input type="password" 
                           id="new_password" 
                           name="new_password" 
                           class="form-input" 
                           required 
                           aria-required="true"
                           aria-describedby="password-error"
                           minlength="8">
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
                           minlength="8">
                    <span id="confirm-error" class="field-error" role="alert"></span>
                </div>

                <button type="submit" class="submit-btn">
                    Reset Password
                </button>
            </form>
        <?php else : ?>
            <div class="form-header">
                <h2 class="form-title">Invalid or Expired Link</h2>
                <p class="form-subtitle">This password reset link is invalid or has expired</p>
            </div>
            
            <div class="message error" role="alert">
                The password reset link you clicked is no longer valid. This could be because:
                <ul>
                    <li>The link has expired (links are valid for 1 hour)</li>
                    <li>You've already used this link to reset your password</li>
                    <li>The link was copied incorrectly</li>
                </ul>
                <?php if (WP_DEBUG && !empty($debug_message)) : ?>
                    <p style="margin-top: 10px; padding: 10px; background: #f0f0f0; font-family: monospace; font-size: 12px;">
                        Debug: <?php echo esc_html($debug_message); ?>
                    </p>
                <?php endif; ?>
            </div>
            
            <div class="form-actions">
                <a href="<?php echo home_url('/lost-password/'); ?>" class="submit-btn">
                    Request New Reset Link
                </a>
            </div>
        <?php endif; ?>

        <div class="form-footer">
            <p class="back-to-login">
                <a href="<?php echo get_permalink(get_page_by_path('login')); ?>">Back to Login</a>
            </p>
        </div>
    </div>
</div>

<?php get_footer(); ?>