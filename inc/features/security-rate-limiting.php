<?php
/**
 * Security Rate Limiting System
 * Protects against brute force attacks and spam registrations
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Check if an action is rate limited
 * 
 * @param string $action The action being performed (e.g., 'registration', 'login')
 * @param string $identifier Unique identifier (IP address, user ID, etc.)
 * @param int $max_attempts Maximum attempts allowed
 * @param int $window Time window in seconds
 * @return array ['allowed' => bool, 'remaining' => int, 'reset_time' => int]
 */
function duinav_check_rate_limit($action, $identifier, $max_attempts = 5, $window = 3600) {
    $transient_key = 'duinav_rl_' . $action . '_' . md5($identifier);
    $attempt_data = get_transient($transient_key);
    
    if ($attempt_data === false) {
        $attempt_data = array(
            'count' => 0,
            'first_attempt' => time(),
            'last_attempt' => 0
        );
    }
    
    // Check if window has expired
    if (($attempt_data['first_attempt'] + $window) < time()) {
        // Reset the counter
        $attempt_data = array(
            'count' => 0,
            'first_attempt' => time(),
            'last_attempt' => 0
        );
    }
    
    $remaining = $max_attempts - $attempt_data['count'];
    $reset_time = $attempt_data['first_attempt'] + $window;
    
    return array(
        'allowed' => $remaining > 0,
        'remaining' => max(0, $remaining),
        'reset_time' => $reset_time,
        'attempt_data' => $attempt_data
    );
}

/**
 * Record an attempt for rate limiting
 * 
 * @param string $action The action being performed
 * @param string $identifier Unique identifier
 * @param int $window Time window in seconds
 * @return void
 */
function duinav_record_rate_limit_attempt($action, $identifier, $window = 3600) {
    $transient_key = 'duinav_rl_' . $action . '_' . md5($identifier);
    $attempt_data = get_transient($transient_key);
    
    if ($attempt_data === false) {
        $attempt_data = array(
            'count' => 1,
            'first_attempt' => time(),
            'last_attempt' => time()
        );
    } else {
        $attempt_data['count']++;
        $attempt_data['last_attempt'] = time();
    }
    
    set_transient($transient_key, $attempt_data, $window);
}

/**
 * Get user's IP address
 * Handles various proxy configurations
 * 
 * @return string IP address
 */
function duinav_get_user_ip() {
    $ip_keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR');
    
    foreach ($ip_keys as $key) {
        if (array_key_exists($key, $_SERVER) === true) {
            $ip = $_SERVER[$key];
            
            // Handle comma-separated IPs (from proxies)
            if (strpos($ip, ',') !== false) {
                $ip = explode(',', $ip);
                $ip = trim($ip[0]);
            }
            
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                return $ip;
            }
        }
    }
    
    return isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
}

/**
 * Check if registration is allowed based on rate limits
 * 
 * @return array ['allowed' => bool, 'message' => string]
 */
function duinav_check_registration_rate_limit() {
    $ip = duinav_get_user_ip();
    
    // Check IP-based rate limit (5 attempts per hour)
    $ip_check = duinav_check_rate_limit('registration_ip', $ip, 5, 3600);
    
    if (!$ip_check['allowed']) {
        $minutes_until_reset = ceil(($ip_check['reset_time'] - time()) / 60);
        return array(
            'allowed' => false,
            'message' => sprintf(
                'Too many registration attempts. Please try again in %d minutes.',
                $minutes_until_reset
            )
        );
    }
    
    // Check global rate limit (50 registrations per hour across all IPs)
    $global_check = duinav_check_rate_limit('registration_global', 'global', 50, 3600);
    
    if (!$global_check['allowed']) {
        return array(
            'allowed' => false,
            'message' => 'Registration is temporarily unavailable due to high demand. Please try again later.'
        );
    }
    
    return array('allowed' => true, 'message' => '');
}

/**
 * Check if login is allowed based on rate limits
 * 
 * @param string $username_email Username or email being used
 * @return array ['allowed' => bool, 'message' => string]
 */
function duinav_check_login_rate_limit($username_email) {
    $ip = duinav_get_user_ip();
    
    // Check IP-based rate limit (10 attempts per 15 minutes)
    $ip_check = duinav_check_rate_limit('login_ip', $ip, 10, 900);
    
    if (!$ip_check['allowed']) {
        $minutes_until_reset = ceil(($ip_check['reset_time'] - time()) / 60);
        return array(
            'allowed' => false,
            'message' => sprintf(
                'Too many login attempts from your IP. Please try again in %d minutes.',
                $minutes_until_reset
            )
        );
    }
    
    // Check username-specific rate limit (5 attempts per 15 minutes)
    $username_check = duinav_check_rate_limit('login_user', $username_email, 5, 900);
    
    if (!$username_check['allowed']) {
        $minutes_until_reset = ceil(($username_check['reset_time'] - time()) / 60);
        return array(
            'allowed' => false,
            'message' => sprintf(
                'Too many login attempts for this account. Please try again in %d minutes.',
                $minutes_until_reset
            )
        );
    }
    
    return array('allowed' => true, 'message' => '');
}

/**
 * Record failed registration attempt
 */
function duinav_record_failed_registration() {
    $ip = duinav_get_user_ip();
    duinav_record_rate_limit_attempt('registration_ip', $ip, 3600);
    duinav_record_rate_limit_attempt('registration_global', 'global', 3600);
}

/**
 * Record failed login attempt
 * 
 * @param string $username_email Username or email used in attempt
 */
function duinav_record_failed_login($username_email) {
    $ip = duinav_get_user_ip();
    duinav_record_rate_limit_attempt('login_ip', $ip, 900);
    duinav_record_rate_limit_attempt('login_user', $username_email, 900);
}

/**
 * Check if an IP is blacklisted
 * 
 * @param string $ip IP address to check
 * @return bool True if blacklisted
 */
function duinav_is_ip_blacklisted($ip) {
    $blacklist = get_option('duinav_ip_blacklist', array());
    return in_array($ip, $blacklist);
}

/**
 * Add IP to blacklist
 * 
 * @param string $ip IP address to blacklist
 * @param string $reason Reason for blacklisting
 */
function duinav_blacklist_ip($ip, $reason = '') {
    $blacklist = get_option('duinav_ip_blacklist', array());
    
    if (!in_array($ip, $blacklist)) {
        $blacklist[] = $ip;
        update_option('duinav_ip_blacklist', $blacklist);
        
        // Log the blacklisting
        if (function_exists('duinav_log_security_event')) {
            duinav_log_security_event('ip_blacklisted', array(
                'ip' => $ip,
                'reason' => $reason,
                'time' => current_time('mysql')
            ));
        }
    }
}

/**
 * Log security events
 * 
 * @param string $event_type Type of security event
 * @param array $data Event data
 */
function duinav_log_security_event($event_type, $data = array()) {
    $log_entry = array(
        'event_type' => $event_type,
        'timestamp' => current_time('mysql'),
        'ip' => duinav_get_user_ip(),
        'data' => $data
    );
    
    // Store in database or file
    $security_logs = get_option('duinav_security_logs', array());
    
    // Keep only last 1000 entries
    if (count($security_logs) >= 1000) {
        array_shift($security_logs);
    }
    
    $security_logs[] = $log_entry;
    update_option('duinav_security_logs', $security_logs);
    
    // Also log to error log in debug mode
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('DUINAV Security Event: ' . json_encode($log_entry));
    }
}

/**
 * Clean up old rate limit transients
 * Scheduled to run daily
 */
function duinav_cleanup_rate_limits() {
    global $wpdb;
    
    // Clean up expired transients
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
        WHERE option_name LIKE '_transient_timeout_duinav_rl_%' 
        AND option_value < " . time()
    );
    
    // Clean up orphaned transients
    $wpdb->query(
        "DELETE FROM {$wpdb->options} 
        WHERE option_name LIKE '_transient_duinav_rl_%' 
        AND option_name NOT IN (
            SELECT CONCAT('_transient_', SUBSTRING(option_name, 19)) 
            FROM (SELECT * FROM {$wpdb->options}) AS t 
            WHERE option_name LIKE '_transient_timeout_duinav_rl_%'
        )"
    );
}

// Schedule cleanup
if (!wp_next_scheduled('duinav_cleanup_rate_limits')) {
    wp_schedule_event(time(), 'daily', 'duinav_cleanup_rate_limits');
}
add_action('duinav_cleanup_rate_limits', 'duinav_cleanup_rate_limits');

/**
 * Display rate limit status in admin
 */
function duinav_add_rate_limit_admin_page() {
    add_submenu_page(
        'users.php',
        'Rate Limiting',
        'Rate Limiting',
        'manage_options',
        'duinav-rate-limiting',
        'duinav_rate_limit_admin_page'
    );
}
add_action('admin_menu', 'duinav_add_rate_limit_admin_page');

/**
 * Rate limit admin page
 */
function duinav_rate_limit_admin_page() {
    $security_logs = get_option('duinav_security_logs', array());
    $blacklisted_ips = get_option('duinav_ip_blacklist', array());
    
    ?>
    <div class="wrap">
        <h1>Rate Limiting & Security</h1>
        
        <h2>Recent Security Events</h2>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>Event Type</th>
                    <th>IP Address</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $recent_logs = array_slice(array_reverse($security_logs), 0, 50);
                foreach ($recent_logs as $log) {
                    echo '<tr>';
                    echo '<td>' . esc_html($log['timestamp']) . '</td>';
                    echo '<td>' . esc_html($log['event_type']) . '</td>';
                    echo '<td>' . esc_html($log['ip']) . '</td>';
                    echo '<td>' . esc_html(json_encode($log['data'])) . '</td>';
                    echo '</tr>';
                }
                ?>
            </tbody>
        </table>
        
        <h2>Blacklisted IPs</h2>
        <ul>
            <?php foreach ($blacklisted_ips as $ip): ?>
                <li><?php echo esc_html($ip); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}