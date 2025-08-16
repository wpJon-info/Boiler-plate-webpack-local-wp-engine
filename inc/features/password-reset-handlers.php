<?php
/**
 * Password Reset Form Handlers for Duinav Theme
 * 
 * Handles form processing for password reset functionality
 * 
 * @package Duinav
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Initialize password reset handlers
 */
function duinav_init_password_reset_handlers() {
    // Handle lost password form submission
    add_action('template_redirect', 'duinav_handle_lost_password_form');
    add_action('template_redirect', 'duinav_handle_reset_password_form');
}
add_action('init', 'duinav_init_password_reset_handlers');

/**
 * Handle lost password form submission
 */
function duinav_handle_lost_password_form() {
    if (!isset($_POST['request_reset']) || !isset($_POST['lost_password_nonce'])) {
        return;
    }

    // ENHANCED DEBUG CODE
    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('FORM DEBUG: Lost password form submitted');
        duinav_debug_log('FORM DEBUG: Raw POST data: ' . print_r($_POST, true));
        duinav_debug_log('FORM DEBUG: user_email field value: ' . (isset($_POST['user_email']) ? $_POST['user_email'] : 'NOT SET'));
        duinav_debug_log('FORM DEBUG: Current page URL: ' . $_SERVER['REQUEST_URI']);
        duinav_debug_log('FORM DEBUG: Referrer: ' . (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'No referrer'));
    }

    // Verify nonce
    if (!wp_verify_nonce($_POST['lost_password_nonce'], 'duinav_lost_password')) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('Nonce verification failed');
        }
        wp_redirect(add_query_arg('error', urlencode('Security check failed. Please try again.'), wp_get_referer()));
        exit;
    }

    // Check honeypot
    if (!empty($_POST['website'])) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('Honeypot triggered');
        }
        wp_redirect(add_query_arg('error', urlencode('Invalid form submission.'), wp_get_referer()));
        exit;
    }

    // Check timestamp (minimum 3 seconds)
    $timestamp = isset($_POST['duinav_reset_timestamp']) ? intval($_POST['duinav_reset_timestamp']) : 0;
    if (time() - $timestamp < 3) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('Form submitted too quickly');
        }
        wp_redirect(add_query_arg('error', urlencode('Please wait a moment before submitting.'), wp_get_referer()));
        exit;
    }

    // Get and validate email
    $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
    
    // MORE DEBUG
    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('FORM DEBUG: After sanitize_email: ' . $user_email);
        duinav_debug_log('FORM DEBUG: Is email valid: ' . (is_email($user_email) ? 'YES' : 'NO'));
    }
    
    if (empty($user_email)) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('Empty email address');
        }
        wp_redirect(add_query_arg('error', urlencode('Please enter your email address.'), wp_get_referer()));
        exit;
    }

    if (!is_email($user_email)) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('Invalid email format: ' . $user_email);
        }
        wp_redirect(add_query_arg('error', urlencode('Please enter a valid email address.'), wp_get_referer()));
        exit;
    }

    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('Processing password reset for email: ' . $user_email);
    }

    // Check rate limiting by IP
    $user_ip = $_SERVER['REMOTE_ADDR'];
    if (!duinav_check_password_reset_rate_limit($user_ip, 'ip')) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('IP rate limit exceeded for: ' . $user_ip);
        }
        wp_redirect(add_query_arg('error', urlencode('Too many reset attempts. Please try again later.'), wp_get_referer()));
        exit;
    }

    // Get user by email
    $user = get_user_by('email', $user_email);
    
    // ENHANCED DEBUG: Check if something is filtering the user lookup
    if ($user) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('DEBUG: Found user - Email: ' . $user->user_email . ', ID: ' . $user->ID . ', Login: ' . $user->user_login);
            duinav_debug_log('DEBUG: User display name: ' . $user->display_name);
            duinav_debug_log('DEBUG: Comparing requested email (' . $user_email . ') with user email (' . $user->user_email . ')');
            
            // Check if emails match
            if ($user_email !== $user->user_email) {
                duinav_debug_log('WARNING: Email mismatch! Requested: ' . $user_email . ', Found: ' . $user->user_email);
            }
        }
    } else {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('DEBUG: No user found with email: ' . $user_email);
        }
        
        // Try alternate lookup methods for debugging
        global $wpdb;
        $check_email = $wpdb->get_var($wpdb->prepare(
            "SELECT user_email FROM {$wpdb->users} WHERE user_email = %s",
            $user_email
        ));
        
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('DEBUG: Direct DB check for email: ' . ($check_email ? 'Found - ' . $check_email : 'Not found'));
        }
        
        // Also check if there's a similar email
        $similar_emails = $wpdb->get_results($wpdb->prepare(
            "SELECT user_email FROM {$wpdb->users} WHERE user_email LIKE %s",
            '%' . $wpdb->esc_like($user_email) . '%'
        ));
        if ($similar_emails && function_exists('duinav_debug_log')) {
            duinav_debug_log('DEBUG: Similar emails found: ' . print_r($similar_emails, true));
        }
    }
    
    // Always show success message to prevent user enumeration
    $success_message = 'If an account exists with that email address, you will receive a password reset link shortly. Please check your spam folder.';
    
    if ($user) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('User found - ID: ' . $user->ID);
        }
        
        // Check user-based rate limiting
        if (duinav_check_password_reset_rate_limit($user->user_email, 'user')) {
            if (function_exists('duinav_debug_log')) {
                duinav_debug_log('User rate limit check passed');
            }
            
            // Check if user can reset password
            $can_reset = duinav_user_can_reset_password($user);
            
            if (!is_wp_error($can_reset)) {
                if (function_exists('duinav_debug_log')) {
                    duinav_debug_log('User can reset password - generating token');
                }
                
                // Generate reset token
                $token = duinav_generate_password_reset_token($user->ID);
                
                if ($token) {
                    if (function_exists('duinav_debug_log')) {
                        duinav_debug_log('Token generated successfully');
                        duinav_debug_log('DEBUG: Token (first 10 chars): ' . substr($token, 0, 10) . '...');
                        
                        // FINAL DEBUG before sending email
                        duinav_debug_log('FINAL CHECK: About to send email to user:');
                        duinav_debug_log('FINAL CHECK: User ID: ' . $user->ID);
                        duinav_debug_log('FINAL CHECK: User Email: ' . $user->user_email);
                        duinav_debug_log('FINAL CHECK: User Login: ' . $user->user_login);
                    }
                    
                    // Send reset email
                    $email_result = duinav_send_password_reset_email($user, $token);
                    
                    if (is_wp_error($email_result)) {
                        if (function_exists('duinav_debug_log')) {
                            duinav_debug_log('Email send error: ' . $email_result->get_error_message());
                        }
                    } else {
                        if (function_exists('duinav_debug_log')) {
                            duinav_debug_log('Password reset email sent successfully');
                        }
                    }
                } else {
                    if (function_exists('duinav_debug_log')) {
                        duinav_debug_log('Failed to generate token');
                    }
                }
            } else {
                if (function_exists('duinav_debug_log')) {
                    duinav_debug_log('User cannot reset password: ' . $can_reset->get_error_message());
                }
            }
        } else {
            if (function_exists('duinav_debug_log')) {
                duinav_debug_log('User rate limit exceeded');
            }
        }
    } else {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('No user found with email: ' . $user_email);
        }
    }
    
    // Always redirect with success message
    wp_redirect(add_query_arg('success', urlencode($success_message), wp_get_referer()));
    exit;
}

/**
 * Handle reset password form submission
 */
function duinav_handle_reset_password_form() {
    if (!isset($_POST['reset_password']) || !isset($_POST['reset_password_nonce'])) {
        return;
    }

    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('Reset password form submitted');
    }

    // Verify nonce
    if (!wp_verify_nonce($_POST['reset_password_nonce'], 'duinav_reset_password')) {
        wp_redirect(add_query_arg('error', urlencode('Security check failed. Please try again.'), wp_get_referer()));
        exit;
    }

    // Get form data
    $user_email = isset($_POST['user_email']) ? sanitize_email($_POST['user_email']) : '';
    $reset_key = isset($_POST['reset_key']) ? sanitize_text_field($_POST['reset_key']) : '';
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm_password = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

    // DEBUG: Log reset attempt
    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('DEBUG: Reset password attempt for email: ' . $user_email);
        duinav_debug_log('DEBUG: Reset key (first 10 chars): ' . substr($reset_key, 0, 10) . '...');
    }

    // Validate inputs
    if (empty($user_email) || empty($reset_key)) {
        wp_redirect(add_query_arg('error', urlencode('Invalid reset link.'), wp_get_referer()));
        exit;
    }

    // Get user
    $user = get_user_by('email', $user_email);
    if (!$user) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('DEBUG: No user found for reset with email: ' . $user_email);
        }
        wp_redirect(add_query_arg('error', urlencode('Invalid reset link.'), wp_get_referer()));
        exit;
    }

    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('DEBUG: Found user for reset - ID: ' . $user->ID . ', Email: ' . $user->user_email);
    }

    // Validate token
    $token_valid = duinav_validate_password_reset_token($user->ID, $reset_key);
    if (is_wp_error($token_valid)) {
        if (function_exists('duinav_debug_log')) {
            duinav_debug_log('DEBUG: Token validation failed: ' . $token_valid->get_error_message());
        }
        wp_redirect(add_query_arg('error', urlencode($token_valid->get_error_message()), wp_get_referer()));
        exit;
    }

    // Validate passwords
    if (empty($new_password)) {
        wp_redirect(add_query_arg('error', urlencode('Please enter a new password.'), wp_get_referer()));
        exit;
    }

    if ($new_password !== $confirm_password) {
        wp_redirect(add_query_arg('error', urlencode('Passwords do not match.'), wp_get_referer()));
        exit;
    }

    // Validate password strength
    $password_valid = duinav_validate_password_strength($new_password, $user);
    if (is_wp_error($password_valid)) {
        $error_message = implode(' ', $password_valid->get_error_messages());
        wp_redirect(add_query_arg('error', urlencode($error_message), wp_get_referer()));
        exit;
    }

    // Update password
    wp_set_password($new_password, $user->ID);
    
    // Clear reset token
    duinav_clear_password_reset_token($user->ID);
    
    // Invalidate all sessions
    duinav_invalidate_user_sessions($user->ID);
    
    // Send confirmation email
    duinav_send_password_changed_email($user);
    
    // Log the password change
    do_action('duinav_password_reset_completed', $user->ID);
    
    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('Password reset completed for user ID: ' . $user->ID);
    }
    
    // Redirect to login with success message
    $login_page = get_page_by_path('login');
    if ($login_page) {
        $login_url = get_permalink($login_page->ID);
    } else {
        // Fallback to wp-login.php if no custom login page exists
        $login_url = wp_login_url();
    }
    
    // Add success parameter
    $login_url = add_query_arg('reset', 'success', $login_url);
    
    // Debug the redirect
    if (function_exists('duinav_debug_log')) {
        duinav_debug_log('DEBUG: Attempting redirect to: ' . $login_url);
    }
    
    // Ensure no output before redirect
    if (!headers_sent()) {
        wp_redirect($login_url);
        exit;
    } else {
        // If headers already sent, use JavaScript redirect as fallback
        echo '<script>window.location.href = "' . esc_url($login_url) . '";</script>';
        echo '<p>Password reset successful. <a href="' . esc_url($login_url) . '">Click here to login</a></p>';
        exit;
    }
}

/**
 * Debug function to check user lookup
 */
add_action('init', function() {
    if (isset($_GET['debug_user_lookup']) && current_user_can('manage_options')) {
        $email = isset($_GET['email']) ? sanitize_email($_GET['email']) : '';
        
        if (!$email) {
            wp_die('Please provide an email parameter');
        }
        
        echo '<h2>Debug User Lookup for: ' . esc_html($email) . '</h2>';
        
        // Method 1: get_user_by
        $user = get_user_by('email', $email);
        echo '<h3>get_user_by result:</h3><pre>';
        if ($user) {
            echo 'User found!' . "\n";
            echo 'ID: ' . $user->ID . "\n";
            echo 'Email: ' . $user->user_email . "\n";
            echo 'Login: ' . $user->user_login . "\n";
            echo 'Display Name: ' . $user->display_name . "\n";
        } else {
            echo 'No user found';
        }
        echo '</pre>';
        
        // Method 2: Direct DB query
        global $wpdb;
        $db_user = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->users} WHERE user_email = %s",
            $email
        ));
        
        echo '<h3>Direct DB query result:</h3><pre>';
        print_r($db_user);
        echo '</pre>';
        
        // Method 3: Check all users
        echo '<h3>All users in database:</h3><pre>';
        $all_users = $wpdb->get_results("SELECT ID, user_email, user_login FROM {$wpdb->users}");
        foreach ($all_users as $u) {
            echo 'ID: ' . $u->ID . ', Email: ' . $u->user_email . ', Login: ' . $u->user_login . "\n";
        }
        echo '</pre>';
        
        wp_die();
    }
});

/**
 * Debug JavaScript values being submitted
 */
add_action('wp_footer', function() {
    if (is_page('lost-password')) {
        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var form = document.getElementById('lostPasswordForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    var emailInput = document.getElementById('user_email');
                    console.log('DUINAV JS DEBUG: Email value on submit:', emailInput.value);
                    
                    // Check if any JavaScript is modifying the value
                    var originalValue = emailInput.value;
                    setTimeout(function() {
                        if (emailInput.value !== originalValue) {
                            console.error('DUINAV JS DEBUG: Email value changed after submit!');
                            console.error('Original:', originalValue);
                            console.error('New:', emailInput.value);
                        }
                    }, 10);
                });
            }
        });
        </script>
        <?php
    }
});