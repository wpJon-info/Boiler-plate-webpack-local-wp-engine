<?php
// Save this as test-reset.php in your theme directory
// Access at: yoursite.com/wp-content/themes/duinav/test-reset.php

// Adjust path for Local setup
$wp_load = dirname(dirname(dirname(dirname(__FILE__)))) . '/wp-load.php';
require_once($wp_load);

if (!current_user_can('manage_options')) {
    die('Admin access required');
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reset Link Test</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 40px auto; padding: 20px; }
        .box { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 5px; }
        .success { color: green; }
        .error { color: red; }
        .code { background: #fff; padding: 10px; font-family: monospace; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>Password Reset Link Test</h1>
    
    <?php
    // Load required files
    $files = [
        '/inc/features/password-reset-security.php',
        '/inc/features/password-reset-emails.php',
        '/inc/features/password-reset-handlers.php'
    ];
    
    foreach ($files as $file) {
        $path = get_template_directory() . $file;
        if (file_exists($path)) {
            require_once $path;
            echo "<p class='success'>✓ Loaded: $file</p>";
        } else {
            echo "<p class='error'>✗ Missing: $file</p>";
        }
    }
    ?>
    
    <div class="box">
        <h2>1. Test User Creation</h2>
        <?php
        // Get or create test user
        $test_email = 'test@example.com';
        $user = get_user_by('email', $test_email);
        
        if (!$user) {
            echo "<p>Creating test user...</p>";
            $user_id = wp_create_user('testuser', 'testpass123', $test_email);
            $user = get_user_by('id', $user_id);
        }
        
        if ($user) {
            echo "<p class='success'>✓ Test user ready: {$user->user_email} (ID: {$user->ID})</p>";
        } else {
            echo "<p class='error'>✗ Could not create test user</p>";
        }
        ?>
    </div>
    
    <?php if ($user): ?>
    <div class="box">
        <h2>2. Generate Reset Token</h2>
        <?php
        $token = duinav_generate_password_reset_token($user->ID);
        if ($token) {
            echo "<p class='success'>✓ Token generated successfully</p>";
            echo "<div class='code'>Token (first 10 chars): " . substr($token, 0, 10) . "...</div>";
            
            // Check if stored correctly
            $stored = get_user_meta($user->ID, 'duinav_reset_key', true);
            echo "<p>Stored token matches generated: " . ($stored === $token ? '<span class="success">YES</span>' : '<span class="error">NO</span>') . "</p>";
        } else {
            echo "<p class='error'>✗ Failed to generate token</p>";
        }
        ?>
    </div>
    
    <?php if ($token): ?>
    <div class="box">
        <h2>3. Generate Reset URL</h2>
        <?php
        $reset_url = duinav_generate_password_reset_url($user->ID, $token);
        echo "<p class='success'>✓ URL generated:</p>";
        echo "<div class='code' style='word-break: break-all;'>" . htmlspecialchars($reset_url) . "</div>";
        
        // Parse URL
        $parsed = parse_url($reset_url);
        parse_str($parsed['query'] ?? '', $params);
        
        echo "<h3>URL Components:</h3>";
        echo "<div class='code'>";
        echo "Base: " . $parsed['scheme'] . '://' . $parsed['host'] . $parsed['path'] . "\n";
        echo "Parameters:\n";
        foreach ($params as $key => $value) {
            echo "  - $key: " . ($key === 'key' ? substr($value, 0, 10) . '...' : $value) . "\n";
        }
        echo "</div>";
        ?>
        
        <h3>Test the Link:</h3>
        <p><a href="<?php echo esc_url($reset_url); ?>" target="_blank" class="button">Click to Test Reset Link →</a></p>
    </div>
    
    <div class="box">
        <h2>4. Check Reset Page</h2>
        <?php
        $reset_page = get_page_by_path('reset-password');
        if ($reset_page) {
            echo "<p class='success'>✓ Reset page exists</p>";
            echo "<div class='code'>";
            echo "Page ID: " . $reset_page->ID . "\n";
            echo "Status: " . $reset_page->post_status . "\n";
            echo "URL: " . get_permalink($reset_page->ID);
            echo "</div>";
            
            // Check template
            $template = get_page_template_slug($reset_page->ID);
            echo "<p>Template: " . ($template ?: 'Default (page-reset-password.php)') . "</p>";
        } else {
            echo "<p class='error'>✗ No page with slug 'reset-password' found!</p>";
            echo "<p>You need to create a page in WordPress with:</p>";
            echo "<ul><li>Title: Reset Password</li><li>Slug: reset-password</li></ul>";
        }
        ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
    
    <div class="box">
        <h2>5. Debug Mode</h2>
        <p>Add <code>?debug=1</code> to your reset URL to see debug information.</p>
    </div>
</body>
</html>