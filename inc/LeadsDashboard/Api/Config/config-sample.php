<?php
/**
 * DUINAV Leads Configuration Sample
 * 
 * Copy this file to config-production.php and update with your actual values
 * DO NOT commit config-production.php to version control!
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

return array(
    // API Configuration
    'api' => array(
        'enabled'     => true,
        'rate_limit'  => 1, // Requests per day
        'timeout'     => 30, // Seconds
    ),
    
    // Email Notifications
    'notifications' => array(
        'enabled'         => true,
        'recipient_email' => 'admin@example.com',
        'from_email'      => 'noreply@example.com',
        'from_name'       => 'DUINAV Leads System',
    ),
    
    // Processing Configuration
    'processing' => array(
        'batch_size'      => 50, // Leads per processing chunk
        'max_retries'     => 3,
        'retry_delay'     => 300, // Seconds (5 minutes)
    ),
    
    // Security Configuration
    'security' => array(
        'log_requests'    => true,
        'mask_api_keys'   => true,
        'allowed_ips'     => array(), // Empty = allow all
    ),
    
    // Debug Configuration
    'debug' => array(
        'enabled'         => false,
        'log_level'       => 'error', // error, warning, info, debug
        'log_file'        => WP_CONTENT_DIR . '/duinav-leads-debug.log',
    ),
    
    // Environment
    'environment' => 'production', // development, staging, production
);
