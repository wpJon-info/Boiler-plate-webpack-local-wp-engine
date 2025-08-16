<?php
/*
Template Name: Password Reset Confirmed
*/

// Start output buffering to prevent any header issues
ob_start();

get_header();

// Initialize variables
$valid_reset = false;
$user = null;
$error_message = '';
$success_message = '';
$show_form = false;

// Get URL parameters
$action = isset($_GET['action']) ? $_GET['action'] : '';
$key = isset($_GET['key']) ? $_GET['key'] : '';
$email = isset($_GET['email']) ? urldecode($_GET['email']) : '';

// Debug output for URL parameters
if (WP_DEBUG) {
    echo '<div class="debug-box debug-info">';
    echo '<h3>DEBUG: URL Parameters</h3>';
    echo '<pre>';
    echo 'Action: ' . esc_html($action) . "\n";
    echo 'Key: ' . esc_html(substr($key, 0, 20)) . "...\n";
    echo 'Email: ' . esc_html($email) . "\n";
    echo '</pre>';
    echo '</div>';
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password_confirmed'])) {
    
    // Debug output for POST data
    if (WP_DEBUG) {
        echo '<div class="debug-box debug-warning">';
        echo '<h3>DEBUG: Form Submitted!</h3>';
        echo '<pre>';
        echo 'POST data: ' . print_r($_POST, true);
        echo '</pre>';
        echo '</div>';
    }
    
    // Verify nonce
    if (!isset($_POST['reset_nonce']) || !wp_verify_nonce($_POST['reset_nonce'], 'duinav_reset_password_confirmed')) {
        $error_message = 'Security check failed. Please try again.';
    } else {
        // Get form data
        $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
        $reset_key = isset($_POST['reset_key']) ? sanitize_text_field($_POST['reset_key']) : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
        
        // Basic validation
        if (empty($new_password)) {
            $error_message = 'Please enter a new password.';
        } elseif (strlen($new_password) < 8) {
            $error_message = 'Password must be at least 8 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $error_message = 'Passwords do not match.';
        } else {
            // Get user
            $user = get_user_by('email', $user_email);
            
            if ($user) {
                // Validate token (simple check for now)
                $stored_key = get_user_meta($user->ID, 'duinav_reset_key', true);
                $expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
                
                if ($stored_key && $reset_key === $stored_key && $expiry > time()) {
                    // Update password
                    wp_set_password($new_password, $user->ID);
                    
                    // Clear reset token
                    delete_user_meta($user->ID, 'duinav_reset_key');
                    delete_user_meta($user->ID, 'duinav_reset_key_expiry');
                    
                    // Clear all user sessions
                    $sessions = WP_Session_Tokens::get_instance($user->ID);
                    $sessions->destroy_all();
                    
                    $success_message = 'Your password has been successfully reset! You can now login with your new password.';
                    
                    // Send confirmation email
                    if (function_exists('duinav_send_password_changed_email')) {
                        duinav_send_password_changed_email($user);
                    }
                    
                    // Log success
                    error_log('DUINAV: Password successfully reset for user ID: ' . $user->ID);
                } else {
                    $error_message = 'This reset link is invalid or has expired.';
                    error_log('DUINAV: Invalid or expired token for user ID: ' . $user->ID);
                }
            } else {
                $error_message = 'Invalid reset request.';
                error_log('DUINAV: No user found with email: ' . $user_email);
            }
        }
    }
} else {
    // Initial page load - validate the reset link
    if ($action === 'reset' && !empty($key) && !empty($email)) {
        $user = get_user_by('email', $email);
        
        if ($user) {
            $stored_key = get_user_meta($user->ID, 'duinav_reset_key', true);
            $expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
            
            if ($stored_key && $key === $stored_key && $expiry > time()) {
                $valid_reset = true;
                $show_form = true;
            } else {
                if (!$stored_key) {
                    $error_message = 'No reset token found. Please request a new password reset.';
                } elseif ($key !== $stored_key) {
                    $error_message = 'Invalid reset link. Please request a new password reset.';
                } elseif ($expiry <= time()) {
                    $error_message = 'This reset link has expired. Please request a new password reset.';
                }
            }
        } else {
            $error_message = 'No user found with this email address.';
        }
    } else {
        $error_message = 'Invalid reset link. Missing required information.';
    }
}
?>

<div class="reset-password-container">
    <div class="reset-password-box">
        
        <?php if ($success_message) : ?>
            <!-- Success State -->
            <div class="success-state">
                <h2>Password Reset Successful</h2>
                <div class="message success">
                    <?php echo esc_html($success_message); ?>
                </div>
                <a href="<?php echo home_url('/login/'); ?>" class="btn-link">
                    Go to Login Page
                </a>
            </div>
            
        <?php elseif ($show_form) : ?>
            <!-- Form State -->
            <div class="form-state">
                <h2>Create New Password</h2>
                <p class="form-subtitle">Please enter your new password below</p>
                
                <?php if ($error_message) : ?>
                    <div class="message error">
                        <?php echo esc_html($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <?php wp_nonce_field('duinav_reset_password_confirmed', 'reset_nonce'); ?>
                    <input type="hidden" name="reset_password_confirmed" value="1">
                    <input type="hidden" name="user_email" value="<?php echo esc_attr($email); ?>">
                    <input type="hidden" name="reset_key" value="<?php echo esc_attr($key); ?>">
                    
                    <div class="form-group">
                        <label for="new_password">
                            New Password <span class="required">*</span>
                        </label>
                        <input type="password" 
                               id="new_password" 
                               name="new_password" 
                               required 
                               minlength="8"
                               placeholder="Enter new password">
                        <small>Minimum 8 characters</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">
                            Confirm Password <span class="required">*</span>
                        </label>
                        <input type="password" 
                               id="confirm_password" 
                               name="confirm_password" 
                               required 
                               minlength="8"
                               placeholder="Confirm new password">
                    </div>
                    
                    <button type="submit">
                        Reset Password
                    </button>
                </form>
            </div>
            
        <?php else : ?>
            <!-- Error State -->
            <div class="error-state">
                <h2>Invalid or Expired Link</h2>
                <div class="message error">
                    <?php echo esc_html($error_message); ?>
                </div>
                <a href="<?php echo home_url('/lost-password/'); ?>" class="btn-link">
                    Request New Password Reset
                </a>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<?php 
get_footer();
ob_end_flush();
?>