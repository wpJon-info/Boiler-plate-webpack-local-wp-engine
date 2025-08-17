<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Changed Successfully</title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 40px 20px 30px; background-color: #059669; border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; font-size: 32px; font-weight: 700; color: #ffffff; letter-spacing: -0.5px;">
                                <?php echo esc_html($site_name); ?>
                            </h1>
                            <p style="margin: 10px 0 0; font-size: 16px; color: #d1fae5;">
                                Password Changed Successfully
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Icon -->
                    <tr>
                        <td align="center" style="padding: 0;">
                            <div style="display: inline-block; background-color: #059669; border-radius: 50%; padding: 16px; margin-top: -30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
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
                                This email confirms that your password for <strong><?php echo esc_html($site_name); ?></strong> has been successfully changed.
                            </p>
                            
                            <!-- Security Info Box -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f0fdf4; border-radius: 6px; border: 1px solid #bbf7d0; padding: 16px; margin: 30px 0;">
                                <tr>
                                    <td>
                                        <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #166534;">
                                            ✅ What happens next:
                                        </p>
                                        <ul style="margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.6; color: #166534;">
                                            <li style="margin-bottom: 5px;">You can now log in with your new password</li>
                                            <li style="margin-bottom: 5px;">All other sessions have been logged out for security</li>
                                            <li>You'll need to log in again on any other devices</li>
                                        </ul>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Warning Box -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #fef2f2; border-radius: 6px; border: 1px solid #fecaca; padding: 16px; margin: 30px 0;">
                                <tr>
                                    <td>
                                        <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #991b1b;">
                                            ⚠️ Didn't make this change?
                                        </p>
                                        <p style="margin: 0 0 10px; font-size: 13px; line-height: 1.6; color: #dc2626;">
                                            If you did not change your password, please contact us immediately:
                                        </p>
                                        <p style="margin: 0; font-size: 14px;">
                                            <a href="mailto:<?php echo esc_attr(get_option('admin_email')); ?>" style="color: #dc2626; font-weight: 600;">
                                                <?php echo esc_html(get_option('admin_email')); ?>
                                            </a>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Login Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin: 30px auto;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo esc_url($login_url); ?>" target="_blank" style="display: inline-block; padding: 14px 32px; font-size: 16px; font-weight: 600; color: #ffffff; background-color: #059669; text-decoration: none; border-radius: 6px; box-shadow: 0 4px 6px rgba(5, 150, 105, 0.25);">
                                            Log In to Your Account
                                        </a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 40px; background-color: #f9fafb; border-top: 1px solid #e5e7eb; border-radius: 0 0 8px 8px;">
                            <p style="margin: 0 0 10px; font-size: 14px; color: #6b7280;">
                                Thanks for being part of our community
                            </p>
                            <p style="margin: 0 0 10px; font-size: 14px;">
                                <a href="<?php echo esc_url(home_url()); ?>" style="color: #059669; text-decoration: none; font-weight: 500;">
                                    Visit <?php echo esc_html($site_name); ?>
                                </a>
                            </p>
                            <p style="margin: 20px 0 0; font-size: 12px; color: #9ca3af;">
                                © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>