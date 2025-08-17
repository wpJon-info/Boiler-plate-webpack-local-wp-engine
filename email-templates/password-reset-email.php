<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Reset Request</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 40px 20px 30px; background-color: #dc2626; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; font-size: 32px; font-weight: 700; color: #ffffff; letter-spacing: -0.5px;">
                                <?php echo esc_html($site_name); ?>
                            </h1>
                            <p style="margin: 10px 0 0; font-size: 16px; color: #fecaca;">
                                Password Reset Request
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Icon -->
                    <tr>
                        <td align="center" style="padding: 0;">
                            <div style="display: inline-block; background-color: #dc2626; border-radius: 50%; padding: 16px; margin-top: -30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="3" y="11" width="18" height="10" rx="2" ry="2" stroke="#ffffff" stroke-width="2"/>
                                    <path d="M7 11V7a5 5 0 0110 0v4" stroke="#ffffff" stroke-width="2"/>
                                </svg>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 30px 40px 40px;">
                            <h2 style="margin: 0 0 20px; font-size: 24px; font-weight: 600; color: #111827; text-align: center;">
                                Hello <?php echo esc_html($user_name); ?>,
                            </h2>
                            
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.6; color: #4b5563; text-align: center;">
                                You recently requested to reset your password for your <?php echo esc_html($site_name); ?> account. Click the button below to reset it:
                            </p>
                            
                            <!-- CTA Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin: 30px auto;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo esc_url($reset_url); ?>" target="_blank" style="display: inline-block; padding: 16px 36px; font-size: 16px; font-weight: 600; color: #ffffff; background-color: #dc2626; text-decoration: none; border-radius: 6px; box-shadow: 0 4px 6px rgba(220, 38, 38, 0.25);">
                                            Reset Your Password
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Divider -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="margin: 40px 0;">
                                <tr>
                                    <td style="border-bottom: 1px solid #e5e7eb;"></td>
                                </tr>
                            </table>
                            
                            <!-- Alternative link -->
                            <p style="margin: 0 0 10px; font-size: 14px; line-height: 1.5; color: #6b7280; text-align: center;">
                                Having trouble with the button? Copy and paste this link into your browser:
                            </p>
                            <p style="margin: 0 0 30px; font-size: 12px; line-height: 1.5; text-align: center; word-break: break-all;">
                                <a href="<?php echo esc_url($reset_url); ?>" style="color: #dc2626; text-decoration: underline;">
                                    <?php echo esc_html($reset_url); ?>
                                </a>
                            </p>
                            
                            <!-- Security notice -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #fef2f2; border-radius: 6px; border: 1px solid #fecaca; padding: 16px;">
                                <tr>
                                    <td>
                                        <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #991b1b;">
                                            ⚠️ Security Information
                                        </p>
                                        <ul style="margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.6; color: #dc2626;">
                                            <li style="margin-bottom: 5px;">This password reset link will expire in <strong><?php echo esc_html($expiration_hours); ?> hour(s)</strong></li>
                                            <li style="margin-bottom: 5px;">If you didn't request this, please ignore this email</li>
                                            <li>For security, all other sessions will be logged out after reset</li>
                                        </ul>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 40px; background-color: #f9fafb; border-top: 1px solid #e5e7eb; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0 0 10px; font-size: 14px; color: #6b7280;">
                                Need help? Contact our support team
                            </p>
                            <p style="margin: 0 0 10px; font-size: 14px;">
                                <a href="mailto:<?php echo esc_attr(get_option('admin_email')); ?>" style="color: #dc2626; text-decoration: none; font-weight: 500;">
                                    <?php echo esc_html(get_option('admin_email')); ?>
                                </a>
                            </p>
                            <p style="margin: 20px 0 0; font-size: 12px; color: #9ca3af;">
                                © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. All rights reserved.
                            </p>
                            <p style="margin: 5px 0 0; font-size: 11px; color: #9ca3af;">
                                This is an automated message. Please do not reply to this email.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>