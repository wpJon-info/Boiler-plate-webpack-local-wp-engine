<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email - <?php echo esc_html($site_name); ?></title>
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
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 40px 20px 30px; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; font-size: 32px; font-weight: 700; color: #ffffff; letter-spacing: -0.5px;">
                                <?php echo esc_html($site_name); ?>
                            </h1>
                            <p style="margin: 10px 0 0; font-size: 16px; color: #dbeafe;">
                                Verify Your Email Address
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Icon -->
                    <tr>
                        <td align="center" style="padding: 0;">
                            <div style="display: inline-block; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); border-radius: 50%; padding: 16px; margin-top: -30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 8L10.89 13.26C11.2187 13.4793 11.6049 13.5963 12 13.5963C12.3951 13.5963 12.7813 13.4793 13.11 13.26L21 8M5 19H19C19.5304 19 20.0391 18.7893 20.4142 18.4142C20.7893 18.0391 21 17.5304 21 17V7C21 6.46957 20.7893 5.96086 20.4142 5.58579C20.0391 5.21071 19.5304 5 19 5H5C4.46957 5 3.96086 5.21071 3.58579 5.58579C3.21071 5.96086 3 6.46957 3 7V17C3 17.5304 3.21071 18.0391 3.58579 18.4142C3.96086 18.7893 4.46957 19 5 19Z" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 30px 40px 40px;">
                            <h2 style="margin: 0 0 20px; font-size: 28px; font-weight: 600; color: #111827; text-align: center;">
                                Welcome <?php echo esc_html($user_name); ?>! 👋
                            </h2>
                            
                            <p style="margin: 0 0 20px; font-size: 16px; line-height: 1.6; color: #4b5563; text-align: center;">
                                We're thrilled you've decided to join <?php echo esc_html($site_name); ?>! You're just one click away from starting your recovery journey.
                            </p>
                            
                            <p style="margin: 0 0 30px; font-size: 16px; line-height: 1.6; color: #4b5563; text-align: center;">
                                Please verify your email address to unlock all the features and resources we have prepared for you.
                            </p>
                            
                            <!-- CTA Button -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin: 30px auto;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo esc_url($verification_url); ?>" target="_blank" style="display: inline-block; padding: 16px 36px; font-size: 16px; font-weight: 600; color: #ffffff; background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%); text-decoration: none; border-radius: 6px; box-shadow: 0 4px 6px rgba(59, 130, 246, 0.25);">
                                            Verify My Email Address
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- What happens next -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #eff6ff; border-radius: 8px; padding: 24px; margin: 30px 0;">
                                <tr>
                                    <td>
                                        <h3 style="margin: 0 0 16px; font-size: 18px; font-weight: 600; color: #1e40af;">
                                            ✨ What happens after verification?
                                        </h3>
                                        <ul style="margin: 0; padding-left: 20px; font-size: 15px; line-height: 1.8; color: #3730a3;">
                                            <li style="margin-bottom: 8px;">Instant access to your personalized dashboard</li>
                                            <li style="margin-bottom: 8px;">Unlock all learning modules and resources</li>
                                            <li style="margin-bottom: 8px;">Start tracking your recovery progress</li>
                                            <li>Receive a welcome email with helpful tips</li>
                                        </ul>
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
                                <a href="<?php echo esc_url($verification_url); ?>" style="color: #2563eb; text-decoration: underline;">
                                    <?php echo esc_html($verification_url); ?>
                                </a>
                            </p>
                            
                            <!-- Security notice -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #fef3c7; border-radius: 8px; border: 1px solid #fcd34d; padding: 20px;">
                                <tr>
                                    <td>
                                        <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #92400e;">
                                            🔒 Security Information
                                        </p>
                                        <ul style="margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.6; color: #92400e;">
                                            <li style="margin-bottom: 5px;">This verification link will expire in <strong>48 hours</strong></li>
                                            <li style="margin-bottom: 5px;">The link can only be used once</li>
                                            <li>If you didn't create an account, please ignore this email</li>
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
                                Need help? Our support team is here for you
                            </p>
                            <p style="margin: 0 0 15px; font-size: 14px;">
                                <a href="mailto:<?php echo esc_attr(get_option('admin_email')); ?>" style="display: inline-block; padding: 10px 20px; font-size: 14px; font-weight: 500; color: #2563eb; background-color: transparent; text-decoration: none; border: 1px solid #2563eb; border-radius: 6px;">
                                    Contact Support
                                </a>
                            </p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                                <tr>
                                    <td style="padding: 0 10px;">
                                        <a href="<?php echo esc_url(home_url('/about')); ?>" style="color: #2563eb; text-decoration: none; font-size: 13px;">About</a>
                                    </td>
                                    <td style="padding: 0 10px; color: #d1d5db;">|</td>
                                    <td style="padding: 0 10px;">
                                        <a href="<?php echo esc_url(home_url('/help')); ?>" style="color: #2563eb; text-decoration: none; font-size: 13px;">Help</a>
                                    </td>
                                    <td style="padding: 0 10px; color: #d1d5db;">|</td>
                                    <td style="padding: 0 10px;">
                                        <a href="<?php echo esc_url(home_url('/privacy')); ?>" style="color: #2563eb; text-decoration: none; font-size: 13px;">Privacy</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 20px 0 0; font-size: 12px; color: #9ca3af;">
                                © <?php echo date('Y'); ?> <?php echo esc_html($site_name); ?>. All rights reserved.
                            </p>
                            <p style="margin: 5px 0 0; font-size: 11px; color: #9ca3af;">
                                You're receiving this email because you recently signed up for an account.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>