<?php
/**
 * Email Verification System
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Temporary function definitions if they don't exist
if (!function_exists('duinav_log_security_event')) {
    function duinav_log_security_event($event_type, $data = array()) {
        // Simple logging to error log
        error_log('DUINAV Security Event: ' . $event_type . ' - ' . json_encode($data));
    }
}

if (!function_exists('duinav_get_user_ip')) {
    function duinav_get_user_ip() {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            return $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            return $_SERVER['REMOTE_ADDR'];
        }
    }
}

/**
 * Generate a unique verification token
 * 
 * @return string 32-character token
 */
function duinav_generate_verification_token() {
    return bin2hex(random_bytes(16));
}

/**
 * Send verification email to user
 * 
 * @param int $user_id User ID
 * @param string $email User email
 * @return bool True if sent successfully
 */
function duinav_send_verification_email($user_id, $email) {
    // Generate verification token
    $token = duinav_generate_verification_token();
    
    // Store token and timestamp
    update_user_meta($user_id, 'duinav_email_verification_token', $token);
    update_user_meta($user_id, 'duinav_email_verification_sent', time());
    update_user_meta($user_id, 'duinav_email_verified', 'no');
    
    // Get user's first name
    $user = get_userdata($user_id);
    $first_name = get_user_meta($user_id, 'first_name', true);
    $display_name = !empty($first_name) ? $first_name : $user->user_login;
    
    // Build verification URL
    $verify_page = get_page_by_path('verify-email');
    if (!$verify_page) {
        error_log('DUINAV: Verify email page not found');
        return false;
    }
    
    $verification_url = add_query_arg(array(
        'token' => $token,
        'email' => urlencode($email)
    ), get_permalink($verify_page));
    
    // Get email content
    $email_data = duinav_get_verification_email_content($display_name, $verification_url);
    
    // Email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
    );
    
    // Send email
    $sent = wp_mail(
        $email,
        $email_data['subject'],
        $email_data['html'],
        $headers
    );
    
    // Log the attempt
    if ($sent) {
        duinav_log_security_event('verification_email_sent', array(
            'user_id' => $user_id,
            'email' => $email
        ));
    } else {
        duinav_log_security_event('verification_email_failed', array(
            'user_id' => $user_id,
            'email' => $email
        ));
    }
    
    return $sent;
}

/**
 * Verify email token
 * 
 * @param string $token Verification token
 * @param string $email Email address
 * @return array Result array with 'success' and 'message'
 */
function duinav_verify_email_token($token, $email) {
    // Sanitize inputs
    $token = sanitize_text_field($token);
    $email = sanitize_email($email);
    
    // Check if email is valid
    if (!is_email($email)) {
        return array(
            'success' => false,
            'message' => 'Invalid email address provided.'
        );
    }
    
    // Get user by email
    $user = get_user_by('email', $email);
    if (!$user) {
        return array(
            'success' => false,
            'message' => 'No account found with this email address.'
        );
    }
    
    // Check if already verified
    $is_verified = get_user_meta($user->ID, 'duinav_email_verified', true);
    if ($is_verified === 'yes') {
        return array(
            'success' => false,
            'message' => 'This email has already been verified.',
            'already_verified' => true
        );
    }
    
    // Get stored token
    $stored_token = get_user_meta($user->ID, 'duinav_email_verification_token', true);
    
    // Check if token exists
    if (empty($stored_token)) {
        return array(
            'success' => false,
            'message' => 'No verification token found. Please request a new verification email.'
        );
    }
    
    // Verify token matches
    if (!hash_equals($stored_token, $token)) {
        duinav_log_security_event('email_verification_invalid_token', array(
            'user_id' => $user->ID,
            'email' => $email
        ));
        
        return array(
            'success' => false,
            'message' => 'Invalid verification token. Please check your email or request a new verification link.'
        );
    }
    
    // Check token expiration (48 hours)
    $sent_time = get_user_meta($user->ID, 'duinav_email_verification_sent', true);
    $expiration_time = 48 * 60 * 60; // 48 hours in seconds
    
    if ((time() - intval($sent_time)) > $expiration_time) {
        return array(
            'success' => false,
            'message' => 'This verification link has expired. Please request a new one.',
            'expired' => true
        );
    }
    
    // Mark email as verified
    update_user_meta($user->ID, 'duinav_email_verified', 'yes');
    update_user_meta($user->ID, 'duinav_email_verified_at', time());
    
    // Clear the token
    delete_user_meta($user->ID, 'duinav_email_verification_token');
    delete_user_meta($user->ID, 'duinav_email_verification_sent');
    
    // Send welcome email
    if (function_exists('duinav_send_welcome_email')) {
        duinav_send_welcome_email($user->ID);
    }
    
    // Log successful verification
    duinav_log_security_event('email_verified_success', array(
        'user_id' => $user->ID,
        'email' => $email
    ));
    
    return array(
        'success' => true,
        'message' => 'Your email has been successfully verified!',
        'user_id' => $user->ID
    );
}

/**
 * Check if user's email is verified
 * 
 * @param int $user_id User ID
 * @return bool True if verified
 */
function duinav_is_email_verified($user_id) {
    $verified = get_user_meta($user_id, 'duinav_email_verified', true);
    return $verified === 'yes';
}

/**
 * Check if user can resend verification email
 * 
 * @param int $user_id User ID
 * @return array Result with 'allowed' and 'message'
 */
function duinav_can_resend_verification($user_id) {
    // Check if already verified
    if (duinav_is_email_verified($user_id)) {
        return array(
            'allowed' => false,
            'message' => 'Your email is already verified.'
        );
    }
    
    // Check last sent time (rate limit: 1 email per 5 minutes)
    $last_sent = get_user_meta($user_id, 'duinav_email_verification_sent', true);
    if (!empty($last_sent)) {
        $time_since_last = time() - intval($last_sent);
        $wait_time = 5 * 60; // 5 minutes
        
        if ($time_since_last < $wait_time) {
            $remaining = $wait_time - $time_since_last;
            $minutes = ceil($remaining / 60);
            
            return array(
                'allowed' => false,
                'message' => sprintf('Please wait %d more minute%s before requesting another verification email.', 
                    $minutes, 
                    $minutes > 1 ? 's' : ''
                ),
                'remaining_seconds' => $remaining
            );
        }
    }
    
    // Check daily limit (max 5 per day)
    $daily_count = get_user_meta($user_id, 'duinav_verification_daily_count', true);
    $daily_date = get_user_meta($user_id, 'duinav_verification_daily_date', true);
    
    if ($daily_date === date('Y-m-d') && intval($daily_count) >= 5) {
        return array(
            'allowed' => false,
            'message' => 'You have reached the daily limit for verification emails. Please try again tomorrow.'
        );
    }
    
    return array(
        'allowed' => true,
        'message' => 'You can request a new verification email.'
    );
}

/**
 * Resend verification email
 * 
 * @param int $user_id User ID
 * @return array Result with 'success' and 'message'
 */
function duinav_resend_verification_email($user_id) {
    // Check if can resend
    $can_resend = duinav_can_resend_verification($user_id);
    if (!$can_resend['allowed']) {
        return array(
            'success' => false,
            'message' => $can_resend['message']
        );
    }
    
    // Get user data
    $user = get_userdata($user_id);
    if (!$user) {
        return array(
            'success' => false,
            'message' => 'User not found.'
        );
    }
    
    // Update daily count
    $daily_date = get_user_meta($user_id, 'duinav_verification_daily_date', true);
    if ($daily_date !== date('Y-m-d')) {
        update_user_meta($user_id, 'duinav_verification_daily_date', date('Y-m-d'));
        update_user_meta($user_id, 'duinav_verification_daily_count', 1);
    } else {
        $count = intval(get_user_meta($user_id, 'duinav_verification_daily_count', true));
        update_user_meta($user_id, 'duinav_verification_daily_count', $count + 1);
    }
    
    // Send new verification email
    $sent = duinav_send_verification_email($user_id, $user->user_email);
    
    if ($sent) {
        return array(
            'success' => true,
            'message' => 'A new verification email has been sent. Please check your inbox.'
        );
    } else {
        return array(
            'success' => false,
            'message' => 'Failed to send verification email. Please try again later or contact support.'
        );
    }
}

/**
 * Handle verification requirement on login
 * 
 * @param WP_User|WP_Error $user
 * @param string $username
 * @param string $password
 * @return WP_User|WP_Error
 */
function duinav_check_email_verification_on_login($user, $username, $password) {
    // If there's already an error, return it
    if (is_wp_error($user)) {
        return $user;
    }
    
    // If user is valid, check email verification
    if ($user instanceof WP_User) {
        // Skip verification check for administrators
        if (in_array('administrator', $user->roles)) {
            return $user;
        }
        
        if (!duinav_is_email_verified($user->ID)) {
            // Log out the user
            wp_logout();
            
            // Return error
            return new WP_Error(
                'email_not_verified',
                sprintf(
                    'Please verify your email address before logging in. <a href="%s">Resend verification email</a>',
                    add_query_arg(array(
                        'action' => 'resend_verification',
                        'user' => $user->user_email
                    ), wp_login_url())
                )
            );
        }
    }
    
    return $user;
}
add_filter('authenticate', 'duinav_check_email_verification_on_login', 30, 3);

/**
 * Add verification status to user list in admin
 */
function duinav_add_verification_column($columns) {
    $columns['email_verified'] = 'Email Verified';
    return $columns;
}
add_filter('manage_users_columns', 'duinav_add_verification_column');

/**
 * Show verification status in user list
 */
function duinav_show_verification_status($value, $column_name, $user_id) {
    if ($column_name === 'email_verified') {
        $is_verified = duinav_is_email_verified($user_id);
        if ($is_verified) {
            $verified_at = get_user_meta($user_id, 'duinav_email_verified_at', true);
            $date = $verified_at ? date('Y-m-d H:i', $verified_at) : 'Yes';
            return '<span style="color: green;">✓ ' . $date . '</span>';
        } else {
            $token = get_user_meta($user_id, 'duinav_email_verification_token', true);
            if ($token) {
                return '<span style="color: orange;">⏳ Pending</span>';
            } else {
                return '<span style="color: red;">✗ Not verified</span>';
            }
        }
    }
    return $value;
}
add_filter('manage_users_custom_column', 'duinav_show_verification_status', 10, 3);

/**
 * Add manual verification action in user profile (admin)
 */
function duinav_add_manual_verification_field($user) {
    if (!current_user_can('manage_options')) {
        return;
    }
    ?>
    <h3>Email Verification</h3>
    <table class="form-table">
        <tr>
            <th><label>Verification Status</label></th>
            <td>
                <?php if (duinav_is_email_verified($user->ID)) : ?>
                    <span style="color: green;">✓ Verified</span>
                    <?php 
                    $verified_at = get_user_meta($user->ID, 'duinav_email_verified_at', true);
                    if ($verified_at) {
                        echo ' on ' . date('F j, Y g:i a', $verified_at);
                    }
                    ?>
                <?php else : ?>
                    <span style="color: red;">✗ Not verified</span>
                    <p>
                        <button type="button" class="button" onclick="if(confirm('Manually verify this user\'s email?')) { document.getElementById('duinav_manual_verify').value='1'; }">
                            Manually Verify Email
                        </button>
                        <input type="hidden" name="duinav_manual_verify" id="duinav_manual_verify" value="0" />
                    </p>
                <?php endif; ?>
            </td>
        </tr>
    </table>
    <?php
}
add_action('show_user_profile', 'duinav_add_manual_verification_field');
add_action('edit_user_profile', 'duinav_add_manual_verification_field');

/**
 * Handle manual verification
 */
function duinav_save_manual_verification($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return;
    }
    
    if (isset($_POST['duinav_manual_verify']) && $_POST['duinav_manual_verify'] === '1') {
        update_user_meta($user_id, 'duinav_email_verified', 'yes');
        update_user_meta($user_id, 'duinav_email_verified_at', time());
        delete_user_meta($user_id, 'duinav_email_verification_token');
        delete_user_meta($user_id, 'duinav_email_verification_sent');
        
        // Send welcome email when manually verified
        if (function_exists('duinav_send_welcome_email')) {
            duinav_send_welcome_email($user_id);
        }
        
        duinav_log_security_event('email_manually_verified', array(
            'user_id' => $user_id,
            'verified_by' => get_current_user_id()
        ));
    }
}
add_action('personal_options_update', 'duinav_save_manual_verification');
add_action('edit_user_profile_update', 'duinav_save_manual_verification');

/**
 * AJAX handler for resending verification email
 */
function duinav_ajax_resend_verification() {
    // Check nonce
    if (!check_ajax_referer('duinav_resend_verification', 'nonce', false)) {
        wp_send_json_error(array('message' => 'Security check failed.'));
    }
    
    // Get user email
    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    
    if (empty($email) || !is_email($email)) {
        wp_send_json_error(array('message' => 'Invalid email address.'));
    }
    
    // Get user
    $user = get_user_by('email', $email);
    if (!$user) {
        wp_send_json_error(array('message' => 'No account found with this email address.'));
    }
    
    // Resend verification
    $result = duinav_resend_verification_email($user->ID);
    
    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error($result);
    }
}
add_action('wp_ajax_nopriv_duinav_resend_verification', 'duinav_ajax_resend_verification');
add_action('wp_ajax_duinav_resend_verification', 'duinav_ajax_resend_verification');


