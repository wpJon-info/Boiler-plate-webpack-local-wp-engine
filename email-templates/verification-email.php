<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email - <?php echo esc_html($site_name); ?></title>
</head>
<body style="margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; background-color: #f4f4f4;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f4f4f4;">
        <tr>
            <td align="center" style="padding: 40px 20px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
                    <!-- Header -->
                    <tr>
                        <td align="center" style="padding: 40px 20px 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 8px 8px 0 0;">
                            <h1 style="margin: 0; font-size: 32px; font-weight: 700; color: #ffffff; letter-spacing: -0.5px;">
                                <?php echo esc_html($site_name); ?>
                            </h1>
                            <p style="margin: 10px 0 0; font-size: 16px; color: #e9d8fd;">
                                Verify Your Email Address
                            </p>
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
                            
                            <!-- What happens next -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #f3f4f6; border-radius: 8px; padding: 24px; margin: 30px 0;">
                                <tr>
                                    <td>
                                        <h3 style="margin: 0 0 16px; font-size: 18px; font-weight: 600; color: #111827;">
                                            ✨ What happens after verification?
                                        </h3>
                                        <ul style="margin: 0; padding-left: 20px; font-size: 15px; line-height: 1.8; color: #4b5563;">
                                            <li style="margin-bottom: 8px;"><strong>Instant access</strong> to your personalized dashboard</li>
                                            <li style="margin-bottom: 8px;"><strong>Unlock all modules</strong> and recovery resources</li>
                                            <li style="margin-bottom: 8px;"><strong>Start tracking</strong> your recovery progress</li>
                                            <li><strong>Receive tips</strong> via our welcome email</li>
                                        </ul>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- CTA Buttons -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center" style="margin: 30px auto;">
                                <tr>
                                    <td align="center">
                                        <a href="<?php echo esc_url($verification_url); ?>" target="_blank" style="display: inline-block; padding: 14px 28px; font-size: 16px; font-weight: 600; color: #ffffff; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); text-decoration: none; border-radius: 6px; box-shadow: 0 4px 6px rgba(102, 126, 234, 0.25);">
                                            Verify My Email Address
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Tips Section -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #fef3c7; border-radius: 8px; border: 1px solid #fcd34d; padding: 20px; margin: 30px 0;">
                                <tr>
                                    <td>
                                        <p style="margin: 0 0 8px; font-size: 14px; font-weight: 600; color: #92400e;">
                                            🔒 Security Information:
                                        </p>
                                        <ul style="margin: 0; padding-left: 20px; font-size: 13px; line-height: 1.6; color: #92400e;">
                                            <li style="margin-bottom: 5px;">This verification link will expire in <strong>48 hours</strong></li>
                                            <li style="margin-bottom: 5px;">The link can only be used once</li>
                                            <li>If you didn't create an account, please ignore this email</li>
                                        </ul>
                                    </td>
                                </tr>
                            </table>
                            
                            <!-- Divider -->
                            <div style="text-align: center; margin-top: 40px; padding-top: 30px; border-top: 1px solid #e5e7eb;">
                                <h4 style="margin: 0 0 10px; font-size: 16px; font-weight: 600; color: #111827;">
                                    Having Trouble?
                                </h4>
                                <p style="margin: 0 0 15px; font-size: 14px; color: #6b7280;">
                                    If the button doesn't work, copy and paste this link into your browser:
                                </p>
                                <p style="margin: 0 0 20px; font-size: 12px; line-height: 1.5; word-break: break-all;">
                                    <a href="<?php echo esc_url($verification_url); ?>" style="color: #5b21b6; text-decoration: underline;">
                                        <?php echo esc_html($verification_url); ?>
                                    </a>
                                </p>
                            </div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding: 30px 40px; background-color: #f9fafb; border-top: 1px solid #e5e7eb; border-radius: 0 0 8px 8px;">
                            <!-- <p style="margin: 0 0 10px; font-size: 14px; color: #6b7280;">
                                Need help? Our support team is here for you
                            </p> -->
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                                
                            </table> 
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