<?php
// Save this as test-reset-final.php in your theme directory
// Access at: https://duinavcom.local/wp-content/themes/duinav/test-reset-final.php

// Load WordPress
$wp_load = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
require_once($wp_load);

if (!current_user_can('manage_options')) {
    die('Admin access required');
}

// Load required files
require_once get_template_directory() . '/inc/features/password-reset-security.php';
require_once get_template_directory() . '/inc/features/password-reset-emails.php';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Link Final Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 1000px; margin: 40px auto; padding: 20px; }
        .test-section { background: #f9f9f9; padding: 20px; margin: 20px 0; border: 1px solid #ddd; border-radius: 5px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        .code { background: #fff; padding: 15px; font-family: monospace; border: 1px solid #ddd; margin: 10px 0; overflow-x: auto; }
        button { padding: 10px 20px; background: #0073aa; color: white; border: none; cursor: pointer; }
        button:hover { background: #005a87; }
        .warning { background: #fff3cd; padding: 10px; border: 1px solid #ffeaa7; margin: 10px 0; }
    </style>
</head>
<body>
    <h1>Password Reset Final Test</h1>
    
    <div class="test-section">
        <h2>Step 1: Create Test User</h2>
        <?php
        $test_email = 'reset-test-' . time() . '@example.com';
        $test_username = 'resettest' . time();
        
        // Create a fresh test user
        $user_id = wp_create_user($test_username, 'TestPass123!', $test_email);
        
        if (is_wp_error($user_id)) {
            echo '<p class="error">Failed to create test user: ' . $user_id->get_error_message() . '</p>';
            die();
        }
        
        $user = get_user_by('id', $user_id);
        echo '<p class="success">✓ Test user created successfully!</p>';
        echo '<div class="code">';
        echo 'Username: ' . $user->user_login . '<br>';
        echo 'Email: ' . $user->user_email . '<br>';
        echo 'User ID: ' . $user->ID;
        echo '</div>';
        ?>
    </div>
    
    <div class="test-section">
        <h2>Step 2: Generate Reset Token</h2>
        <?php
        // Clear any existing tokens first
        delete_user_meta($user->ID, 'duinav_reset_key');
        delete_user_meta($user->ID, 'duinav_reset_key_expiry');
        
        $token = duinav_generate_password_reset_token($user->ID);
        
        if (!$token) {
            echo '<p class="error">✗ Failed to generate token!</p>';
            die();
        }
        
        echo '<p class="success">✓ Token generated successfully!</p>';
        echo '<div class="code">';
        echo 'Token (first 20 chars): ' . substr($token, 0, 20) . '...<br>';
        echo 'Token length: ' . strlen($token) . ' characters';
        echo '</div>';
        
        // Verify storage
        $stored_token = get_user_meta($user->ID, 'duinav_reset_key', true);
        $stored_expiry = get_user_meta($user->ID, 'duinav_reset_key_expiry', true);
        
        echo '<h3>Storage Verification:</h3>';
        echo '<div class="code">';
        echo 'Stored token exists: ' . ($stored_token ? '<span class="success">YES</span>' : '<span class="error">NO</span>') . '<br>';
        echo 'Stored token matches generated: ' . ($stored_token === $token ? '<span class="success">YES</span>' : '<span class="error">NO</span>') . '<br>';
        echo 'Expiry timestamp: ' . $stored_expiry . '<br>';
        echo 'Expiry date: ' . date('Y-m-d H:i:s', $stored_expiry) . '<br>';
        echo 'Current time: ' . date('Y-m-d H:i:s') . '<br>';
        echo 'Minutes until expiry: ' . round(($stored_expiry - time()) / 60) . ' minutes';
        echo '</div>';
        ?>
    </div>
    
    <div class="test-section">
        <h2>Step 3: Generate Reset URL</h2>
        <?php
        $reset_url = duinav_generate_password_reset_url($user->ID, $token);
        
        echo '<p class="success">✓ Reset URL generated!</p>';
        echo '<div class="code" style="word-break: break-all;">';
        echo htmlspecialchars($reset_url);
        echo '</div>';
        
        // Parse URL for debugging
        $parsed = parse_url($reset_url);
        parse_str($parsed['query'] ?? '', $params);
        
        echo '<h3>URL Analysis:</h3>';
        echo '<div class="code">';
        echo 'Base URL: ' . $parsed['scheme'] . '://' . $parsed['host'] . $parsed['path'] . '<br>';
        echo 'Query Parameters:<br>';
        echo '  - action: ' . ($params['action'] ?? 'NOT SET') . '<br>';
        echo '  - key: ' . (isset($params['key']) ? substr($params['key'], 0, 20) . '...' : 'NOT SET') . '<br>';
        echo '  - email: ' . ($params['email'] ?? 'NOT SET') . '<br>';
        echo '</div>';
        
        // Verify parameters match
        echo '<h3>Parameter Verification:</h3>';
        echo '<div class="code">';
        echo 'Email matches user: ' . (urldecode($params['email']) === $user->user_email ? '<span class="success">YES</span>' : '<span class="error">NO</span>') . '<br>';
        echo 'Key matches token: ' . ($params['key'] === $token ? '<span class="success">YES</span>' : '<span class="error">NO</span>') . '<br>';
        echo 'Action is "reset": ' . ($params['action'] === 'reset' ? '<span class="success">YES</span>' : '<span class="error">NO</span>');
        echo '</div>';
        ?>
    </div>
    
    <div class="test-section">
        <h2>Step 4: Test Token Validation</h2>
        <?php
        // Test the validation function
        $validation_result = duinav_validate_password_reset_token($user->ID, $token);
        
        if (is_wp_error($validation_result)) {
            echo '<p class="error">✗ Token validation failed: ' . $validation_result->get_error_message() . '</p>';
        } else {
            echo '<p class="success">✓ Token validation passed!</p>';
        }
        ?>
    </div>
    
    <div class="test-section">
        <h2>Step 5: Test the Reset Link</h2>
        <div class="warning">
            <strong>Important:</strong> Before clicking the test link, let's add debug mode to the reset page.
        </div>
        
        <p>Add this to the top of your <code>page-reset-password.php</code> file (after <code>get_header();</code>):</p>
        <div class="code">
// DEBUG MODE
if (isset($_GET['debug']) && current_user_can('manage_options')) {
    echo '&lt;div style="background: #f0f0f0; padding: 20px; margin: 20px 0;"&gt;';
    echo '&lt;h3&gt;Debug Information:&lt;/h3&gt;';
    echo '&lt;pre&gt;';
    echo 'GET Parameters: ' . print_r($_GET, true);
    echo 'Decoded email: ' . urldecode($_GET['email'] ?? '') . "\n";
    echo '&lt;/pre&gt;';
    echo '&lt;/div&gt;';
}
        </div>
        
        <h3>Test Links:</h3>
        <p>
            <a href="<?php echo esc_url($reset_url); ?>" target="_blank" style="display: inline-block; padding: 10px 20px; background: #0073aa; color: white; text-decoration: none; margin-right: 10px;">
                Test Reset Link (Normal)
            </a>
            <a href="<?php echo esc_url($reset_url . '&debug=1'); ?>" target="_blank" style="display: inline-block; padding: 10px 20px; background: #46b450; color: white; text-decoration: none;">
                Test Reset Link (Debug Mode)
            </a>
        </p>
    </div>
    
    <div class="test-section">
        <h2>Step 6: Cleanup</h2>
        <form method="post">
            <input type="hidden" name="cleanup_user_id" value="<?php echo $user->ID; ?>">
            <button type="submit">Delete Test User</button>
        </form>
        <?php
        if (isset($_POST['cleanup_user_id'])) {
            wp_delete_user($_POST['cleanup_user_id']);
            echo '<p class="success">Test user deleted.</p>';
        }
        ?>
    </div>
    
    <div class="test-section">
        <h2>Troubleshooting Tips</h2>
        <ul>
            <li>If the link shows "Invalid or Expired Link", check the token validation in page-reset-password.php</li>
            <li>Make sure you're using direct string comparison, not wp_check_password()</li>
            <li>Check if there are any URL encoding issues with the email parameter</li>
            <li>Verify the reset page template is loading correctly</li>
        </ul>
    </div>
</body>
</html>