<?php
/*
Template Name: Password Reset Confirmed
*/

// Process form submission at the very top, before any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['duinav_confirm_password_reset'])) {
    
    // Verify nonce
    if (!isset($_POST['reset_nonce']) || !wp_verify_nonce($_POST['reset_nonce'], 'duinav_password_reset_confirmed')) {
        $process_error = 'Security check failed. Please try again.';
    } else {
        // Get form data
        $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
        $reset_key = isset($_POST['reset_key']) ? sanitize_text_field($_POST['reset_key']) : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        
        // Validation
        $process_error = '';
        
        if (empty($user_email) || empty($reset_key)) {
            $process_error = 'Invalid password reset request.';
        } elseif (empty($new_password)) {
            $process_error = 'Please enter a new password.';
        } elseif (strlen($new_password) < 8) {
            $process_error = 'Password must be at least 8 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $process_error = 'Passwords do not match.';
        } else {
            // Get user
            $user = get_user_by('email', $user_email);
            
            if (!$user) {
                $process_error = 'Invalid password reset request.';
            } else {
                // Validate token
                $stored_token = get_user_meta($user->ID, 'duinav_reset_key', true);
                $expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
                
                if (empty($stored_token) || empty($expiry)) {
                    $process_error = 'No password reset request found. Please request a new password reset.';
                } elseif (time() > intval($expiry)) {
                    delete_user_meta($user->ID, 'duinav_reset_key');
                    delete_user_meta($user->ID, 'duinav_reset_key_expiry');
                    $process_error = 'This password reset link has expired. Please request a new one.';
                } elseif ($reset_key !== $stored_token) {
                    $process_error = 'Invalid password reset link. Please request a new one.';
                } else {
                    // SUCCESS! Update the password
                    wp_set_password($new_password, $user->ID);
                    
                    // Clear the reset token
                    delete_user_meta($user->ID, 'duinav_reset_key');
                    delete_user_meta($user->ID, 'duinav_reset_key_expiry');
                    
                    // Destroy all user sessions
                    $sessions = WP_Session_Tokens::get_instance($user->ID);
                    $sessions->destroy_all();
                    
                    // Send confirmation email if function exists
                    if (function_exists('duinav_send_password_changed_email')) {
                        duinav_send_password_changed_email($user);
                    }
                    
                    // Redirect to login with success message
                    $login_url = home_url('/login/');
                    $login_url = add_query_arg('password_reset', 'success', $login_url);
                    
                    wp_redirect($login_url);
                    exit;
                }
            }
        }
    }
}

// Now start the page output
get_header();

// Get URL parameters
$action = isset($_GET['action']) ? $_GET['action'] : '';
$key = isset($_GET['key']) ? $_GET['key'] : '';
$email = isset($_GET['email']) ? urldecode($_GET['email']) : '';

// Check if we should show the form
$show_form = false;
$error_message = isset($process_error) ? $process_error : '';

if ($action === 'reset' && !empty($key) && !empty($email)) {
    // Validate the reset link
    $user = get_user_by('email', $email);
    
    if ($user) {
        $stored_token = get_user_meta($user->ID, 'duinav_reset_key', true);
        $expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
        
        if ($stored_token && $key === $stored_token && $expiry > time()) {
            $show_form = true;
        } else {
            if (!$stored_token) {
                $error_message = 'No password reset request found. Please request a new password reset.';
            } elseif ($key !== $stored_token) {
                $error_message = 'Invalid password reset link. Please request a new one.';
            } elseif ($expiry <= time()) {
                $error_message = 'This password reset link has expired. Please request a new one.';
            }
        }
    } else {
        $error_message = 'Invalid password reset request.';
    }
} else {
    $error_message = 'Invalid password reset link. Missing required information.';
}

// Check for errors in URL (from redirects)
if (empty($error_message) && isset($_GET['reset_error'])) {
    $error_message = urldecode($_GET['reset_error']);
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
            
            <?php if (!empty($error_message)) : ?>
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
                           maxlength="128"
                           autocomplete="new-password"
                           placeholder="Enter your new password (min. 8 characters)"
                           title="Password must be at least 8 characters long">
                    <span id="password-error" class="field-error" role="alert"></span>
                    <!-- Password strength indicator will be inserted here by JavaScript -->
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
                           maxlength="128"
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
                <?php if (!empty($error_message)) : ?>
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
                <a href="<?php echo home_url('/login/'); ?>">Back to Login</a>
            </p>
        </div>
    </div>
</div>

<?php get_footer(); ?>