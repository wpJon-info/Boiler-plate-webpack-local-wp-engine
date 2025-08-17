<?php
/**
 * Email Template Functions
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Get verification email content
 * 
 * @param string $user_name User's display name
 * @param string $verification_url Verification URL
 * @return array Array with 'subject' and 'html' keys
 */
function duinav_get_verification_email_content($user_name, $verification_url) {
    $site_name = get_bloginfo('name');
    $site_url = home_url();
    
    // Email subject
    $subject = sprintf('[%s] Please verify your email address', $site_name);
    
    // Load HTML template
    $template_path = get_template_directory() . '/email-templates/verification-email.php';
    
    if (file_exists($template_path)) {
        // Use template file
        ob_start();
        // Make variables available to the template
        include $template_path;
        $html = ob_get_clean();
    } else {
        // Fallback to default
        $html = duinav_get_default_verification_email_html($user_name, $verification_url, $site_name, $site_url);
    }
    
    // Also create plain text version
    $plain = duinav_get_verification_email_plain($user_name, $verification_url, $site_name, $site_url);
    
    return array(
        'subject' => $subject,
        'html' => $html,
        'plain' => $plain
    );
}

/**
 * Get default verification email HTML
 * 
 * @param string $user_name User's display name
 * @param string $verification_url Verification URL
 * @param string $site_name Site name
 * @param string $site_url Site URL
 * @return string HTML content
 */
function duinav_get_default_verification_email_html($user_name, $verification_url, $site_name, $site_url) {
    $logo_url = get_theme_file_uri('assets/images/logo.png'); // Update with your logo path
    $primary_color = '#1a73e8'; // Update with your brand color
    
    $html = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 0;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 40px 20px; border-bottom: 1px solid #e0e0e0;">
                            <h1 style="margin: 0; font-size: 28px; color: #333333;">' . esc_html($site_name) . '</h1>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px 40px 20px;">
                            <h2 style="margin: 0 0 20px; font-size: 24px; color: #333333;">
                                Hi ' . esc_html($user_name) . ',
                            </h2>
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.6; color: #666666;">
                                Welcome to ' . esc_html($site_name) . '! Please verify your email address to complete your registration and start your recovery journey.
                            </p>
                            <p style="margin: 0 0 30px; font-size: 16px; line-height: 1.6; color: #666666;">
                                Click the button below to verify your email address:
                            </p>
                            
                            <!-- CTA Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                                <tr>
                                    <td align="center" style="border-radius: 4px; background-color: ' . $primary_color . ';">
                                        <a href="' . esc_url($verification_url) . '" target="_blank" style="display: inline-block; padding: 16px 32px; font-size: 16px; font-weight: bold; color: #ffffff; text-decoration: none; border-radius: 4px;">
                                            Verify Email Address
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <p style="margin: 30px 0 0; font-size: 14px; line-height: 1.6; color: #999999;">
                                Or copy and paste this link into your browser:
                            </p>
                            <p style="margin: 10px 0 0; font-size: 14px; line-height: 1.6; color: #999999; word-break: break-all;">
                                ' . esc_html($verification_url) . '
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Notice -->
                    <tr>
                        <td style="padding: 20px 40px 30px;">
                            <p style="margin: 0; font-size: 14px; line-height: 1.6; color: #999999;">
                                This verification link will expire in 48 hours. If you did not create an account with ' . esc_html($site_name) . ', please ignore this email.
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 40px; border-top: 1px solid #e0e0e0; background-color: #f8f8f8; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0 0 10px; font-size: 14px; color: #666666;">
                                Need help? Contact us at <a href="mailto:' . esc_attr(get_option('admin_email')) . '" style="color: ' . $primary_color . '; text-decoration: none;">' . esc_html(get_option('admin_email')) . '</a>
                            </p>
                            <p style="margin: 0; font-size: 12px; color: #999999;">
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
 * Get verification email plain text version
 * 
 * @param string $user_name User's display name
 * @param string $verification_url Verification URL
 * @param string $site_name Site name
 * @param string $site_url Site URL
 * @return string Plain text content
 */
function duinav_get_verification_email_plain($user_name, $verification_url, $site_name, $site_url) {
    $plain = "Hi {$user_name},\n\n";
    $plain .= "Welcome to {$site_name}! Please verify your email address to complete your registration and start your recovery journey.\n\n";
    $plain .= "Click the link below to verify your email address:\n";
    $plain .= "{$verification_url}\n\n";
    $plain .= "This verification link will expire in 48 hours.\n\n";
    $plain .= "If you did not create an account with {$site_name}, please ignore this email.\n\n";
    $plain .= "Need help? Contact us at " . get_option('admin_email') . "\n\n";
    $plain .= "Best regards,\n";
    $plain .= "The {$site_name} Team\n\n";
    $plain .= "--\n";
    $plain .= "{$site_name}\n";
    $plain .= "{$site_url}\n";
    
    return $plain;
}

/**
 * Get welcome email content (sent after verification)
 * 
 * @param string $user_name User's display name
 * @return array Array with 'subject' and 'html' keys
 */
function duinav_get_welcome_email_content($user_name) {
    $site_name = get_bloginfo('name');
    $site_url = home_url();
    $dashboard_url = duinav_get_dashboard_url();
    
    $subject = sprintf('Welcome to %s!', $site_name);
    
    $html = '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome!</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 0;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 40px 20px; border-bottom: 1px solid #e0e0e0;">
                            <h1 style="margin: 0; font-size: 28px; color: #333333;">' . esc_html($site_name) . '</h1>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 40px 40px 20px;">
                            <h2 style="margin: 0 0 20px; font-size: 24px; color: #333333;">
                                Welcome aboard, ' . esc_html($user_name) . '!
                            </h2>
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.6; color: #666666;">
                                Your email has been verified successfully. You\'re now ready to start your recovery journey with us.
                            </p>
                            <p style="margin: 0 0 30px; font-size: 16px; line-height: 1.6; color: #666666;">
                                Here\'s what you can do next:
                            </p>
                            
                            <ul style="margin: 0 0 30px; padding-left: 20px; font-size: 16px; line-height: 1.8; color: #666666;">
                                <li>Access your personalized dashboard</li>
                                <li>Browse our learning modules</li>
                                <li>Track your progress</li>
                                <li>Connect with our community</li>
                            </ul>
                            
                            <!-- CTA Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                                <tr>
                                    <td align="center" style="border-radius: 4px; background-color: #1a73e8;">
                                        <a href="' . esc_url($dashboard_url) . '" target="_blank" style="display: inline-block; padding: 16px 32px; font-size: 16px; font-weight: bold; color: #ffffff; text-decoration: none; border-radius: 4px;">
                                            Go to Dashboard
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 40px; border-top: 1px solid #e0e0e0; background-color: #f8f8f8; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0 0 10px; font-size: 14px; color: #666666;">
                                Need help? Contact us at <a href="mailto:' . esc_attr(get_option('admin_email')) . '" style="color: #1a73e8; text-decoration: none;">' . esc_html(get_option('admin_email')) . '</a>
                            </p>
                            <p style="margin: 0; font-size: 12px; color: #999999;">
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
    
    return array(
        'subject' => $subject,
        'html' => $html
    );
}

/**
 * Send welcome email after email verification
 * 
 * @param int $user_id User ID
 * @return bool True if sent successfully
 */
function duinav_send_welcome_email($user_id) {
    // Get user data
    $user = get_userdata($user_id);
    if (!$user) {
        return false;
    }
    
    // Get user's first name
    $first_name = get_user_meta($user_id, 'first_name', true);
    $user_name = !empty($first_name) ? $first_name : $user->user_login;
    
    // Prepare variables for template
    $site_name = get_bloginfo('name');
    $site_url = home_url();
    $dashboard_url = duinav_get_dashboard_url($user_id);
    $profile_url = home_url('/profile/'); // Update with your actual profile URL
    
    // Email subject
    $subject = sprintf('Welcome to %s! 🎉', $site_name);
    
    // Check if template file exists
    $template_path = get_template_directory() . '/email-templates/welcome-email.php';
    
    if (file_exists($template_path)) {
        // Get email body from template
        ob_start();
        include $template_path;
        $html = ob_get_clean();
    } else {
        // Fallback to default
        $email_content = duinav_get_welcome_email_content($user_name);
        $html = $email_content['html'];
    }
    
    // Email headers
    $headers = array(
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
    );
    
    // Send email
    $sent = wp_mail(
        $user->user_email,
        $subject,
        $html,
        $headers
    );
    
    // Log the attempt
    if ($sent) {
        error_log('DUINAV: Welcome email sent to user ' . $user_id);
    } else {
        error_log('DUINAV: Failed to send welcome email to user ' . $user_id);
    }
    
    return $sent;
}

/**
 * Configure WordPress to send HTML emails
 */
function duinav_set_html_mail_content_type() {
    return 'text/html';
}

/**
 * Send HTML email wrapper
 * 
 * @param string $to Recipient email
 * @param string $subject Email subject
 * @param string $html HTML content
 * @param array $headers Additional headers
 * @return bool Whether email was sent
 */
function duinav_send_html_email($to, $subject, $html, $headers = array()) {
    // Set content type to HTML
    add_filter('wp_mail_content_type', 'duinav_set_html_mail_content_type');
    
    // Default headers
    $default_headers = array(
        'From: ' . get_bloginfo('name') . ' <' . get_option('admin_email') . '>'
    );
    
    $headers = array_merge($default_headers, $headers);
    
    // Send email
    $sent = wp_mail($to, $subject, $html, $headers);
    
    // Reset content type
    remove_filter('wp_mail_content_type', 'duinav_set_html_mail_content_type');
    
    return $sent;
}

/**
 * Add custom email settings to WordPress
 */
function duinav_email_settings_init() {
    // Add settings section
    add_settings_section(
        'duinav_email_settings',
        'Email Verification Settings',
        'duinav_email_settings_callback',
        'general'
    );
    
    // Add settings fields
    add_settings_field(
        'duinav_require_email_verification',
        'Require Email Verification',
        'duinav_require_verification_field',
        'general',
        'duinav_email_settings'
    );
    
    add_settings_field(
        'duinav_verification_expiry',
        'Verification Link Expiry',
        'duinav_verification_expiry_field',
        'general',
        'duinav_email_settings'
    );
    
    // Register settings
    register_setting('general', 'duinav_require_email_verification');
    register_setting('general', 'duinav_verification_expiry');
}
add_action('admin_init', 'duinav_email_settings_init');

/**
 * Email settings section callback
 */
function duinav_email_settings_callback() {
    echo '<p>Configure email verification settings for user registration.</p>';
}

/**
 * Require verification field callback
 */
function duinav_require_verification_field() {
    $value = get_option('duinav_require_email_verification', 'yes');
    ?>
    <label>
        <input type="checkbox" name="duinav_require_email_verification" value="yes" <?php checked($value, 'yes'); ?> />
        Require users to verify their email address before they can log in
    </label>
    <?php
}

/**
 * Verification expiry field callback
 */
function duinav_verification_expiry_field() {
    $value = get_option('duinav_verification_expiry', '48');
    ?>
    <input type="number" name="duinav_verification_expiry" value="<?php echo esc_attr($value); ?>" min="1" max="168" style="width: 60px;" />
    <span class="description">hours (default: 48)</span>
    <?php
}