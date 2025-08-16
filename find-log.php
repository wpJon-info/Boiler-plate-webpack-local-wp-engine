<?php
// Create a file called find-log.php in your theme directory
// Access it at: yoursite.com/wp-content/themes/duinav/find-log.php

// Load WordPress
require_once('../../../wp-load.php');

// Check if user is admin
if (!current_user_can('manage_options')) {
    die('Admin access required');
}

echo "<h1>Debug Log Finder</h1>";

// Test error logging
error_log('TEST LOG ENTRY: ' . date('Y-m-d H:i:s'));

// Check various locations
$locations = [
    'Standard location' => WP_CONTENT_DIR . '/debug.log',
    'Alternative 1' => ABSPATH . 'wp-content/debug.log',
    'Alternative 2' => ABSPATH . 'debug.log',
    'Alternative 3' => WP_CONTENT_DIR . '/uploads/debug.log',
];

echo "<h2>Checking debug.log locations:</h2>";
echo "<pre>";
foreach ($locations as $name => $path) {
    echo "$name: $path\n";
    if (file_exists($path)) {
        echo "  ✓ FILE EXISTS!\n";
        echo "  Size: " . filesize($path) . " bytes\n";
        echo "  Last modified: " . date('Y-m-d H:i:s', filemtime($path)) . "\n";
        
        // Show last 5 lines
        $lines = file($path);
        $last_lines = array_slice($lines, -5);
        echo "  Last 5 lines:\n";
        foreach ($last_lines as $line) {
            echo "    " . trim($line) . "\n";
        }
    } else {
        echo "  ✗ Not found\n";
    }
    echo "\n";
}
echo "</pre>";

// Show PHP error log location
echo "<h2>PHP Error Log:</h2>";
echo "<pre>";
echo "error_log setting: " . ini_get('error_log') . "\n";
echo "</pre>";

// Test direct error display
echo "<h2>Testing Direct Error Output:</h2>";
echo "<pre>";
ini_set('display_errors', 1);
error_reporting(E_ALL);

// This should show an error
@trigger_error('This is a test error', E_USER_NOTICE);
echo "If you don't see an error above, error display is still disabled.\n";
echo "</pre>";
?>