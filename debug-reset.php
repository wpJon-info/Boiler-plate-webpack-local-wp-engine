<?php
/**
 * Password Reset Debugger
 * Save this as debug-reset.php in your theme folder
 * Access it at: yoursite.com/wp-content/themes/duinav/debug-reset.php?email=YOUR_EMAIL
 */

// Load WordPress
$wp_load_path = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
if (file_exists($wp_load_path)) {
    require_once($wp_load_path);
} else {
    die('Could not load WordPress');
}

// Check if user is admin
if (!current_user_can('manage_options')) {
    die('You must be logged in as an administrator to use this tool.');
}

$email = isset($_GET['email']) ? sanitize_email($_GET['email']) : '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Reset Debugger</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1200px; margin: 20px auto; padding: 20px; }
        .debug-section { background: #f5f5f5; padding: 15px; margin: 15px 0; border-radius: 5px; }
        .success { color: green; }
        .error { color: red; }
        .info { color: blue; }
        pre { background: #fff; padding: 10px; overflow-x: auto; }
        code { background: #ffe; padding: 2px 5px; }
    </style>
</head>
<body>
    <h1>Password Reset Link Debugger</h1>
    
    <?php if (!$email): ?>
        <div class="debug-section error">
            <h2>Enter Email to Debug</h2>
            <form method="get">
                <input type="email" name="email" placeholder="user@example.com" required>
                <button type="submit">Debug Reset Link</button>
            </form>
        </div>
    <?php else: ?>
        <div class="debug-section">
            <h2>Debugging Password Reset for: <?php echo esc_html($email); ?></h2>
        </div>
        
        <?php
        // Check if user exists
        $user = get_user_by('email', $email);
        ?>
        
        <div class="debug-section">
            <h3>1. User Lookup</h3>
            <?php if ($user): ?>
                <p class="success">✓ User found!</p>
                <pre>
User ID: <?php echo $user->ID; ?>
Username: <?php echo $user->user_login; ?>
Email: <?php echo $user->user_email; ?>
Display Name: <?php echo $user->display_name; ?>
                </pre>
            <?php else: ?>
                <p class="error">✗ No user found with email: <?php echo esc_html($email); ?></p>
            <?php endif; ?>
        </div>
        
        <?php if ($user): ?>
            <div class="debug-section">
                <h3>2. Current Reset Token Status</h3>
                <?php
                $stored_token = get_user_meta($user->ID, 'duinav_reset_key', true);
                $token_expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
                ?>
                
                <?php if ($stored_token): ?>
                    <p class="info">Token exists in database</p>
                    <pre>
Token (first 10 chars): <?php echo substr($stored_token, 0, 10); ?>...
Token length: <?php echo strlen($stored_token); ?> characters
Expiry timestamp: <?php echo $token_expiry; ?>
Expiry date: <?php echo date('Y-m-d H:i:s', $token_expiry); ?>
Current time: <?php echo date('Y-m-d H:i:s'); ?>
Is expired: <?php echo (time() > $token_expiry) ? 'YES' : 'NO'; ?>
                    </pre>
                <?php else: ?>
                    <p class="error">✗ No reset token found for this user</p>
                <?php endif; ?>
            </div>
            
            <div class="debug-section">
                <h3>3. Generate Test Reset Link</h3>
                <?php
                // Load the functions if not already loaded
                $security_file = get_template_directory() . '/inc/features/password-reset-security.php';
                if (file_exists($security_file)) {
                    require_once $security_file;
                }
                
                if (function_exists('duinav_generate_password_reset_token')) {
                    // Generate a new token
                    $new_token = duinav_generate_password_reset_token($user->ID);
                    
                    if ($new_token) {
                        // Generate URL
                        $reset_url = duinav_generate_password_reset_url($user->ID, $new_token);
                        ?>
                        <p class="success">✓ New test token generated!</p>
                        <pre>
Token (first 10 chars): <?php echo substr($new_token, 0, 10); ?>...
Reset URL: <?php echo esc_html($reset_url); ?>
                        </pre>
                        
                        <p><strong>Click this link to test:</strong><br>
                        <a href="<?php echo esc_url($reset_url); ?>" target="_blank"><?php echo esc_html($reset_url); ?></a></p>
                        
                        <?php
                        // Parse the URL
                        $parsed = parse_url($reset_url);
                        parse_str($parsed['query'] ?? '', $params);
                        ?>
                        <h4>URL Structure:</h4>
                        <pre>
Base URL: <?php echo $parsed['scheme'] . '://' . $parsed['host'] . $parsed['path']; ?>
Parameters:
<?php foreach ($params as $key => $value): ?>
  - <?php echo $key; ?>: <?php echo ($key === 'key') ? substr($value, 0, 10) . '...' : $value; ?>
<?php endforeach; ?>
                        </pre>
                    <?php } else { ?>
                        <p class="error">✗ Failed to generate token</p>
                    <?php } ?>
                <?php } else { ?>
                    <p class="error">✗ Token generation function not found</p>
                <?php } ?>
            </div>
            
            <div class="debug-section">
                <h3>4. Check Reset Page</h3>
                <?php
                $reset_page = get_page_by_path('reset-password');
                if ($reset_page): ?>
                    <p class="success">✓ Reset password page exists</p>
                    <pre>
Page ID: <?php echo $reset_page->ID; ?>
Page Status: <?php echo $reset_page->post_status; ?>
Page URL: <?php echo get_permalink($reset_page->ID); ?>
                    </pre>
                <?php else: ?>
                    <p class="error">✗ No page found with slug "reset-password"</p>
                    <p>You need to create a page with the slug "reset-password" and assign the "Reset Password" template to it.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="debug-section">
            <h3>5. Email Configuration</h3>
            <p>Send a test email to check if emails are working:</p>
            <form method="post">
                <input type="hidden" name="test_email" value="1">
                <input type="hidden" name="email" value="<?php echo esc_attr($email); ?>">
                <button type="submit">Send Test Email</button>
            </form>
            
            <?php
            if (isset($_POST['test_email'])) {
                $subject = 'Test Email from Password Reset Debugger';
                $message = 'This is a test email to verify email sending is working.';
                $headers = array('Content-Type: text/plain; charset=UTF-8');
                
                $sent = wp_mail($email, $subject, $message, $headers);
                
                if ($sent) {
                    echo '<p class="success">✓ Test email sent successfully!</p>';
                } else {
                    echo '<p class="error">✗ Failed to send test email</p>';
                }
            }
            ?>
        </div>
    <?php endif; ?>
</body>
</html>