<?php
/**
 * Password Reset Email Functions
 * 
 * Handles all email functionality for password reset
 * Configured to work with WP Mail SMTP Pro and Zoho Mail
 * 
 * @package Duinav
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generate password reset URL
 * 
 * @param int $user_id User ID
 * @param string $token Reset token
 * @return string Reset URL
 */
function duinav_generate_password_reset_url($user_id, $token) {
    $user = get_user_by('id', $user_id);
    if (!$user) {
        return '';
    }
    
    // Get the password reset confirmed page
    $reset_page = get_page_by_path('password-reset-confirmed');
    
    if ($reset_page) {
        $reset_url = get_permalink($reset_page->ID);
    } else {
        // Fallback to home URL with page slug
        $reset_url = home_url('/password-reset-confirmed/');
    }
    
    // Add reset parameters
    $reset_url = add_query_arg(array(
        'action' => 'reset',
        'key' => $token,
        'email' => urlencode($user->user_email)
    ), $reset_url);
    
    // Log the generated URL for debugging
    error_log('DUINAV: Generated reset URL: ' . $reset_url);
    
    return $reset_url;
}

/**
 * Send password reset email
 * 
 * @param WP_User $user User object
 * @param string $token Reset token
 * @return bool|WP_Error True on success, WP_Error on failure
 */
function duinav_send_password_reset_email($user, $token) {
    // Debug logging
    error_log('DUINAV: Starting password reset email for user: ' . $user->user_email);
    
    // Generate reset URL
    $reset_url = duinav_generate_password_reset_url($user->ID, $token);
    error_log('DUINAV: Reset URL generated: ' . $reset_url);
    
    // Get email subject
    $subject = duinav_get_password_reset_email_subject($user);
    
    // Prepare variables for template
    $user_name = $user->display_name;
    $site_name = get_bloginfo('name');
    $expiration_hours = apply_filters('duinav_password_reset_expiration', HOUR_IN_SECONDS) / HOUR_IN_SECONDS;
    
    // Check if template file exists
    $template_path = get_template_directory() . '/email-templates/password-reset-email.php';
    
    if (file_exists($template_path)) {
        // Get email body from template
        ob_start();
        include $template_path;
        $message = ob_get_clean();
        
        // HTML email headers
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );
    } else {
        // Fallback to plain text
        $message = duinav_get_password_reset_email_body($user, $reset_url);
        $headers = array('Content-Type: text/plain; charset=UTF-8');
    }
    
    // Allow filtering of email parameters
    $subject = apply_filters('duinav_password_reset_email_subject', $subject, $user);
    $message = apply_filters('duinav_password_reset_email_message', $message, $user, $reset_url);
    $headers = apply_filters('duinav_password_reset_email_headers', $headers);
    
    // DEBUG: Enhanced logging
    error_log('DUINAV DEBUG: About to send password reset email');
    error_log('DUINAV DEBUG: To: ' . $user->user_email);
    error_log('DUINAV DEBUG: User ID: ' . $user->ID);
    error_log('DUINAV DEBUG: User login: ' . $user->user_login);
    error_log('DUINAV DEBUG: Subject: ' . $subject);
    error_log('DUINAV DEBUG: Admin email (for comparison): ' . get_option('admin_email'));
    
    // Add filter to check what wp_mail actually receives
    add_filter('wp_mail', function($args) {
        error_log('DUINAV DEBUG: wp_mail args: ' . print_r($args, true));
        return $args;
    }, 999);
    
    // Send email
    $sent = wp_mail($user->user_email, $subject, $message, $headers);
    
    // Remove the debug filter
    remove_filter('wp_mail', '__return_true', 999);
    
    // Debug log result
    error_log('DUINAV: Email sent result: ' . ($sent ? 'SUCCESS' : 'FAILED'));
    
    if (!$sent) {
        error_log('DUINAV: wp_mail failed - check WP Mail SMTP logs');
        return new WP_Error('email_failed', __('Failed to send password reset email. Please try again or contact support.', 'duinav'));
    }
    
    // Log email sent (without sensitive data)
    do_action('duinav_password_reset_email_sent', $user->ID);
    
    return true;
}

/**
 * Send password changed confirmation email
 * 
 * @param WP_User $user User object
 * @return bool
 */
function duinav_send_password_changed_email($user) {
    // Get email subject
    $subject = duinav_get_password_changed_email_subject($user);
    
    // Prepare variables for template
    $user_name = $user->display_name;
    $site_name = get_bloginfo('name');
    $login_url = wp_login_url();
    
    // Check if template file exists
    $template_path = get_template_directory() . '/email-templates/password-changed-email.php';
    
    if (file_exists($template_path)) {
        // Get email body from template
        ob_start();
        include $template_path;
        $message = ob_get_clean();
        
        // HTML email headers
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
        );
    } else {
        // Fallback to plain text
        $message = duinav_get_password_changed_email_body($user);
        $headers = array('Content-Type: text/plain; charset=UTF-8');
    }
    
    // Allow filtering
    $subject = apply_filters('duinav_password_changed_email_subject', $subject, $user);
    $message = apply_filters('duinav_password_changed_email_message', $message, $user);
    $headers = apply_filters('duinav_password_changed_email_headers', $headers);
    
    // DEBUG: Log password changed email
    error_log('DUINAV DEBUG: Sending password changed email to: ' . $user->user_email);
    
    // Send email
    $sent = wp_mail($user->user_email, $subject, $message, $headers);
    
    error_log('DUINAV DEBUG: Password changed email result: ' . ($sent ? 'SUCCESS' : 'FAILED'));
    
    // Log email sent
    do_action('duinav_password_changed_email_sent', $user->ID);
    
    return $sent;
}

/**
 * Get password reset email subject
 * 
 * @param WP_User $user User object
 * @return string
 */
function duinav_get_password_reset_email_subject($user) {
    $blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
    
    /* translators: %s: Site name */
    $subject = sprintf(__('[%s] Password Reset Request', 'duinav'), $blogname);
    
    return $subject;
}

/**
 * Get password reset email body (plain text fallback)
 * 
 * @param WP_User $user User object
 * @param string $reset_url Reset URL
 * @return string
 */
function duinav_get_password_reset_email_body($user, $reset_url) {
    $blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
    $expiration_duration = apply_filters('duinav_password_reset_expiration', HOUR_IN_SECONDS);
    $expiration_hours = $expiration_duration / HOUR_IN_SECONDS;
    
    // Build email message
    $message = sprintf(__('Hello %s,', 'duinav'), $user->display_name) . "\r\n\r\n";
    
    $message .= sprintf(
        __('You recently requested to reset your password for your %s account. Click the link below to reset it:', 'duinav'),
        $blogname
    ) . "\r\n\r\n";
    
    $message .= $reset_url . "\r\n\r\n";
    
    $message .= sprintf(
        __('This password reset link will expire in %s hour(s).', 'duinav'),
        $expiration_hours
    ) . "\r\n\r\n";
    
    $message .= __('If you did not request a password reset, please ignore this email or contact support if you have concerns.', 'duinav') . "\r\n\r\n";
    
    $message .= __('Thanks,', 'duinav') . "\r\n";
    $message .= $blogname . "\r\n";
    
    // Add footer with security notice
    $message .= "\r\n" . str_repeat('-', 50) . "\r\n";
    $message .= __('This is an automated message. Please do not reply to this email.', 'duinav') . "\r\n";
    
    return $message;
}

/**
 * Get password changed email subject
 * 
 * @param WP_User $user User object
 * @return string
 */
function duinav_get_password_changed_email_subject($user) {
    $blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
    
    /* translators: %s: Site name */
    $subject = sprintf(__('[%s] Your Password Has Been Changed', 'duinav'), $blogname);
    
    return $subject;
}

/**
 * Get password changed email body (plain text fallback)
 * 
 * @param WP_User $user User object
 * @return string
 */
function duinav_get_password_changed_email_body($user) {
    $blogname = wp_specialchars_decode(get_option('blogname'), ENT_QUOTES);
    $admin_email = get_option('admin_email');
    
    // Build email message
    $message = sprintf(__('Hello %s,', 'duinav'), $user->display_name) . "\r\n\r\n";
    
    $message .= sprintf(
        __('This email confirms that your password for %s has been successfully changed.', 'duinav'),
        $blogname
    ) . "\r\n\r\n";
    
    $message .= __('If you did not make this change, please contact us immediately at:', 'duinav') . "\r\n";
    $message .= $admin_email . "\r\n\r\n";
    
    $message .= __('For security reasons, all of your other sessions have been logged out. You will need to log in again on any other devices.', 'duinav') . "\r\n\r\n";
    
    $message .= __('Thanks,', 'duinav') . "\r\n";
    $message .= $blogname . "\r\n";
    
    return $message;
}

/**
 * Get email headers - Simplified for WP Mail SMTP Pro
 * 
 * @return array
 */
function duinav_get_email_headers() {
    // WP Mail SMTP Pro handles From headers automatically
    // Only set content type
    return array('Content-Type: text/plain; charset=UTF-8');
}

/**
 * Get HTML email template
 * 
 * @param string $content Email content
 * @param string $type Email type (reset or changed)
 * @return string
 */
function duinav_get_html_email_template($content, $type = 'reset') {
    // This function can be used if you want to send HTML emails
    // For now, we're using plain text emails for better deliverability
    
    $template = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . esc_html(get_option('blogname')) . '</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background-color: #f4f4f4; padding: 20px; text-align: center; }
        .content { padding: 20px; background-color: #fff; }
        .button { display: inline-block; padding: 10px 20px; background-color: #0073aa; color: #fff; text-decoration: none; border-radius: 3px; }
        .footer { background-color: #f4f4f4; padding: 20px; text-align: center; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>' . esc_html(get_option('blogname')) . '</h1>
        </div>
        <div class="content">
            ' . nl2br(esc_html($content)) . '
        </div>
        <div class="footer">
            <p>' . __('This is an automated message. Please do not reply to this email.', 'duinav') . '</p>
        </div>
    </div>
</body>
</html>';
    
    return $template;
}

/**
 * Test email configuration
 * 
 * @param string $to Email address to send test to
 * @return bool|WP_Error
 */
function duinav_test_email_configuration($to) {
    $subject = '[Test] Password Reset Email Configuration';
    $message = 'This is a test email to verify that password reset emails are working correctly.';
    $headers = array('Content-Type: text/plain; charset=UTF-8');
    
    error_log('DUINAV: Sending test email to: ' . $to);
    
    $sent = wp_mail($to, $subject, $message, $headers);
    
    error_log('DUINAV: Test email result: ' . ($sent ? 'SUCCESS' : 'FAILED'));
    
    if (!$sent) {
        return new WP_Error('test_email_failed', __('Test email failed to send. Please check your email configuration.', 'duinav'));
    }
    
    return true;
}

/**
 * Debug: Check for email filters
 */
function duinav_debug_email_filters() {
    global $wp_filter;
    
    $email_filters = array(
        'wp_mail' => array(),
        'wp_mail_from' => array(),
        'wp_mail_from_name' => array(),
        'wp_mail_content_type' => array(),
        'phpmailer_init' => array()
    );
    
    foreach ($email_filters as $hook => $data) {
        if (isset($wp_filter[$hook])) {
            $email_filters[$hook] = $wp_filter[$hook];
        }
    }
    
    return $email_filters;
}

// Add test email function to easily test from admin
add_action('init', function() {
    if (isset($_GET['test_password_reset_email']) && current_user_can('manage_options')) {
        $result = duinav_test_email_configuration(get_option('admin_email'));
        
        if (is_wp_error($result)) {
            wp_die('Email test failed: ' . $result->get_error_message());
        } else {
            wp_die('Test email sent successfully! Check your inbox.');
        }
    }
    
    // Debug email filters
    if (isset($_GET['debug_email_filters']) && current_user_can('manage_options')) {
        $filters = duinav_debug_email_filters();
        echo '<h2>Email-related Filters</h2><pre>';
        print_r($filters);
        echo '</pre>';
        wp_die();
    }
});