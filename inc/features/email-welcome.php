<?php
/**
 * Welcome Email Functions
 * 
 * Handles sending welcome emails after successful email verification
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Send welcome email to user after email verification
 * 
 * @param int $user_id User ID
 * @return bool Whether the email was sent successfully
 */
function duinav_send_welcome_email($user_id) {
    $user = get_user_by('id', $user_id);
    if (!$user) {
        error_log('DUINAV: Failed to send welcome email - user not found: ' . $user_id);
        return false;
    }
    
    $site_name = get_bloginfo('name');
    $site_url = home_url();
    $user_name = $user->display_name ?: $user->user_login;
    $dashboard_url = home_url('/dashboard/');
    $profile_url = home_url('/dashboard/profile/');
    
    // Email subject
    $subject = sprintf('Welcome to %s - Your Journey Begins!', $site_name);
    
    // Check if HTML template file exists
    $html_template_path = get_template_directory() . '/email-templates/welcome-email.php';
    
    if (file_exists($html_template_path)) {
        // Get email body from template
        ob_start();
        // Make variables available to the template
        include $html_template_path;
        $html = ob_get_clean();
    } else {
        // Use default HTML
        $html = duinav_get_welcome_email_html($user_name, $dashboard_url, $profile_url, $site_name, $site_url);
    }
    
    // Get plain text content
    $plain = duinav_get_welcome_email_plain($user_name, $dashboard_url, $profile_url, $site_name, $site_url);
    
    // Set up email headers for multipart
    $boundary = md5(time());
    $headers = array(
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . $site_name . ' <hello@duinav.com>'
    );
    
    // Build the multipart message
    $message = "--{$boundary}\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $plain . "\r\n";
    $message .= "--{$boundary}\r\n";
    $message .= "Content-Type: text/html; charset=UTF-8\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $html . "\r\n";
    $message .= "--{$boundary}--";
    
    // Send email
    $sent = wp_mail(
        $user->user_email,
        $subject,
        $message,
        $headers
    );
    
    // Log the attempt
    if ($sent) {
        error_log('DUINAV: Welcome email sent to user ' . $user_id);
        update_user_meta($user_id, 'duinav_welcome_email_sent', time());
        
        // Log security event if function exists
        if (function_exists('duinav_log_security_event')) {
            duinav_log_security_event('welcome_email_sent', array(
                'user_id' => $user_id,
                'email' => $user->user_email
            ));
        }
    } else {
        error_log('DUINAV: Failed to send welcome email to user ' . $user_id);
    }
    
    return $sent;
}

/**
 * Get welcome email HTML version (default)
 * 
 * @param string $user_name User's display name
 * @param string $dashboard_url Dashboard URL
 * @param string $profile_url Profile URL
 * @param string $site_name Site name
 * @param string $site_url Site URL
 * @return string HTML content
 */
function duinav_get_welcome_email_html($user_name, $dashboard_url, $profile_url, $site_name, $site_url) {
    $primary_color = '#6366f1'; // Indigo-500
    $secondary_color = '#8b5cf6'; // Purple-500
    $success_color = '#10b981'; // Emerald-500
    
    $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to ' . esc_html($site_name) . '</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background-color: #f5f5f5;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f5f5f5;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header with celebration -->
                    <tr>
                        <td align="center" style="padding: 40px 40px 20px; background: linear-gradient(135deg, ' . $primary_color . ' 0%, ' . $secondary_color . ' 100%); border-radius: 8px 8px 0 0;">
                            <div style="font-size: 60px; margin-bottom: 20px;">🎉</div>
                            <h1 style="margin: 0; color: #ffffff; font-size: 32px; font-weight: 700; letter-spacing: -0.5px;">
                                Welcome to ' . esc_html($site_name) . '!
                            </h1>
                            <p style="margin: 10px 0 0; color: rgba(255, 255, 255, 0.9); font-size: 18px;">
                                Your email has been verified successfully
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Success Badge -->
                    <tr>
                        <td align="center" style="padding: 30px 40px 0;">
                            <div style="display: inline-block; padding: 8px 20px; background-color: ' . $success_color . '; color: #ffffff; border-radius: 20px; font-size: 14px; font-weight: 600;">
                                ✓ Account Activated
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Body -->
                    <tr>
                        <td style="padding: 30px 40px;">
                            <h2 style="margin: 0 0 20px; color: #1a1a1a; font-size: 24px; font-weight: 600;">
                                Hi ' . esc_html($user_name) . '! 👋
                            </h2>
                            
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.6; color: #4a4a4a;">
                                Congratulations! Your account is now fully activated and you\'re ready to begin your recovery journey with us.
                            </p>
                            
                            <p style="margin: 0 0 30px; font-size: 16px; line-height: 1.6; color: #4a4a4a;">
                                We\'re thrilled to have you as part of our supportive community. Here\'s what you can do next:
                            </p>
                            
                            <!-- Next Steps -->
                            <div style="background-color: #f8f9fa; border-radius: 8px; padding: 25px; margin: 0 0 30px;">
                                <h3 style="margin: 0 0 15px; color: #1a1a1a; font-size: 18px; font-weight: 600;">
                                    Your Next Steps:
                                </h3>
                                <ul style="margin: 0; padding: 0 0 0 20px; color: #4a4a4a;">
                                    <li style="margin: 0 0 10px; font-size: 15px; line-height: 1.6;">
                                        <strong>Complete your profile</strong> - Add more details to personalize your experience
                                    </li>
                                    <li style="margin: 0 0 10px; font-size: 15px; line-height: 1.6;">
                                        <strong>Explore courses</strong> - Browse our recovery programs and resources
                                    </li>
                                    <li style="margin: 0 0 10px; font-size: 15px; line-height: 1.6;">
                                        <strong>Join the community</strong> - Connect with others on similar journeys
                                    </li>
                                    <li style="margin: 0; font-size: 15px; line-height: 1.6;">
                                        <strong>Set your goals</strong> - Track your progress and celebrate milestones
                                    </li>
                                </ul>
                            </div>
                            
                            <!-- CTA Buttons -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td align="center">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td style="padding-right: 10px;">
                                                    <a href="' . esc_url($dashboard_url) . '" target="_blank" style="display: inline-block; padding: 14px 28px; font-size: 16px; font-weight: 600; color: #ffffff; text-decoration: none; background: linear-gradient(135deg, ' . $primary_color . ' 0%, ' . $secondary_color . ' 100%); border-radius: 6px;">
                                                        Go to Dashboard
                                                    </a>
                                                </td>
                                                <td style="padding-left: 10px;">
                                                    <a href="' . esc_url($profile_url) . '" target="_blank" style="display: inline-block; padding: 14px 28px; font-size: 16px; font-weight: 600; color: ' . $primary_color . '; text-decoration: none; background-color: #ffffff; border: 2px solid ' . $primary_color . '; border-radius: 6px;">
                                                        Complete Profile
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Tips Section -->
                    <tr>
                        <td style="padding: 0 40px 40px;">
                            <div style="background-color: #fef3c7; border-radius: 8px; padding: 20px; margin-top: 30px;">
                                <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #92400e;">
                                    <strong>💡 Quick Tip:</strong> Enable email notifications in your profile settings to stay updated on new courses, community events, and your progress milestones.
                                </p>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 40px; border-top: 1px solid #e0e0e0; background-color: #f8f8f8; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0 0 15px; font-size: 14px; color: #666666;">
                                Questions? We\'re here to help!<br>
                                <a href="mailto:hello@duinav.com" style="color: ' . $primary_color . '; text-decoration: none; font-weight: 600;">hello@duinav.com</a>
                            </p>
                            
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="padding: 0 10px;">
                                        <a href="' . esc_url($site_url . '/about/') . '" style="color: #666666; text-decoration: none; font-size: 14px;">About</a>
                                    </td>
                                    <td style="color: #999999;">|</td>
                                    <td style="padding: 0 10px;">
                                        <a href="' . esc_url($site_url . '/support/') . '" style="color: #666666; text-decoration: none; font-size: 14px;">Support</a>
                                    </td>
                                    <td style="color: #999999;">|</td>
                                    <td style="padding: 0 10px;">
                                        <a href="' . esc_url($site_url . '/privacy/') . '" style="color: #666666; text-decoration: none; font-size: 14px;">Privacy</a>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="margin: 15px 0 0; font-size: 12px; color: #999999;">
                                &copy; ' . date('Y') . ' ' . esc_html($site_name) . '. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    
    return $html;
}

/**
 * Get welcome email plain text version
 * 
 * @param string $user_name User's display name
 * @param string $dashboard_url Dashboard URL
 * @param string $profile_url Profile URL
 * @param string $site_name Site name
 * @param string $site_url Site URL
 * @return string Plain text content
 */
function duinav_get_welcome_email_plain($user_name, $dashboard_url, $profile_url, $site_name, $site_url) {
    $plain = "Welcome to {$site_name}!\n\n";
    $plain .= "Hi {$user_name}! 👋\n\n";
    $plain .= "Congratulations! Your email has been verified and your account is now fully activated.\n\n";
    $plain .= "We're thrilled to have you as part of our supportive community. ";
    $plain .= "You're now ready to begin your recovery journey with us.\n\n";
    $plain .= "YOUR NEXT STEPS:\n";
    $plain .= "----------------\n";
    $plain .= "• Complete your profile - Add more details to personalize your experience\n";
    $plain .= "• Explore courses - Browse our recovery programs and resources\n";
    $plain .= "• Join the community - Connect with others on similar journeys\n";
    $plain .= "• Set your goals - Track your progress and celebrate milestones\n\n";
    $plain .= "GET STARTED NOW:\n";
    $plain .= "Go to Dashboard: {$dashboard_url}\n";
    $plain .= "Complete Profile: {$profile_url}\n\n";
    $plain .= "💡 QUICK TIP: Enable email notifications in your profile settings to stay ";
    $plain .= "updated on new courses, community events, and your progress milestones.\n\n";
    $plain .= "Questions? We're here to help!\n";
    $plain .= "Contact us at: hello@duinav.com\n\n";
    $plain .= "Helpful Links:\n";
    $plain .= "About: {$site_url}/about/\n";
    $plain .= "Support: {$site_url}/support/\n";
    $plain .= "Privacy: {$site_url}/privacy/\n\n";
    $plain .= "--\n";
    $plain .= "© " . date('Y') . " {$site_name}. All rights reserved.\n";
    
    return $plain;
}

/**
 * Hook to send welcome email after email verification
 * This is triggered by the duinav_email_verified action
 */
add_action('duinav_email_verified', 'duinav_send_welcome_email', 10, 1);