<?php
/**
 * User Authentication System
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Include rate limiting functions
require_once get_template_directory() . '/inc/features/security-rate-limiting.php';

/**
 * Get the dashboard URL (state-aware)
 * 
 * @param int|null $user_id User ID to check for assigned state
 * @return string Dashboard URL
 */
function duinav_get_dashboard_url($user_id = null) {
    // First check if there's a state in the session or cookie
    if (isset($_COOKIE['duinav_last_state'])) {
        $state_id = intval($_COOKIE['duinav_last_state']);
        $state_post = get_post($state_id);
        if ($state_post && $state_post->post_type === 'duinav_state') {
            return get_permalink($state_post);
        }
    }
    
    // Check if user has a default state assigned (future feature)
    // You could add a user meta field for default state
    if ($user_id) {
        $user_state = get_user_meta($user_id, 'default_state', true);
        if ($user_state) {
            $state_post = get_post($user_state);
            if ($state_post && $state_post->post_type === 'duinav_state') {
                return get_permalink($state_post);
            }
        }
    }
    
    // Default to Florida state
    $florida_state = get_page_by_path('florida', OBJECT, 'duinav_state');
    if ($florida_state) {
        return get_permalink($florida_state);
    }
    
    // If Florida doesn't exist, check if we only have one state - if so, use it
    $states = get_posts(array(
        'post_type' => 'duinav_state',
        'posts_per_page' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
        'post_status' => 'publish'
    ));
    
    if (count($states) === 1) {
        return get_permalink($states[0]);
    }
    
    // Fall back to regular dashboard page if it exists
    $dashboard_page = get_page_by_path('dashboard');
    if ($dashboard_page) {
        return get_permalink($dashboard_page);
    }
    
    // Last resort - home URL
    return home_url('/');
}

/**
 * Set state cookie when viewing a state page
 */
function duinav_track_state_visit() {
    if (is_singular('duinav_state')) {
        setcookie('duinav_last_state', get_the_ID(), time() + (86400 * 30), '/'); // 30 days
    }
}
add_action('template_redirect', 'duinav_track_state_visit');

// ===============================
// USER REGISTRATION FUNCTIONALITY
// ===============================

/**
 * Validate password strength
 * 
 * @param string $password Password to validate
 * @return array Array of error messages (empty if valid)
 */
function duinav_validate_password_strength($password) {
    $errors = array();
    
    // Minimum length
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    
    // Must contain lowercase
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter.';
    }
    
    // Must contain uppercase
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter.';
    }
    
    // Must contain number
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number.';
    }
    
    // Must contain special character
    if (!preg_match('/[!@#$%^&*()\-_=+{};:,<.>]/', $password)) {
        $errors[] = 'Password must contain at least one special character (!@#$%^&*).';
    }
    
    // Check for common weak passwords
    $common_passwords = array('password', '12345678', 'qwerty', 'abc123', 'password123');
    if (in_array(strtolower($password), $common_passwords)) {
        $errors[] = 'This password is too common. Please choose a more unique password.';
    }
    
    return $errors;
}

/**
 * Check for honeypot fields to detect bots
 * 
 * @return bool True if bot detected
 */
function duinav_check_honeypot() {
    // Check multiple honeypot fields
    $honeypot_fields = array('website', 'duinav_phone');
    
    foreach ($honeypot_fields as $field) {
        if (isset($_POST[$field]) && !empty($_POST[$field])) {
            // Bot detected - field should be empty
            return true;
        }
    }
    
    // Check submission time - if form submitted too quickly (under 3 seconds), likely a bot
    if (isset($_POST['duinav_registration_time'])) {
        $submission_time = intval($_POST['duinav_registration_time']);
        $current_time = time();
        
        if (($current_time - $submission_time) < 3) {
            // Form submitted too quickly
            return true;
        }
        
        // Also check if timestamp is too old (over 1 hour) or in the future
        if (($current_time - $submission_time) > 3600 || $submission_time > $current_time) {
            // Suspicious timestamp
            return true;
        }
    }
    
    return false;
}

add_action('init', 'duinav_process_custom_registration');

function duinav_process_custom_registration() {
    if (isset($_POST['register_user'])) {
        duinav_handle_user_registration();
    }
}

function duinav_handle_user_registration() {
    // Check honeypot first (before rate limiting to avoid using up legitimate attempts)
    if (duinav_check_honeypot()) {
        duinav_log_security_event('bot_detected_honeypot', array(
            'ip' => duinav_get_user_ip(),
            'honeypot_data' => array(
                'website' => $_POST['website'] ?? '',
                'phone' => $_POST['duinav_phone'] ?? '',
                'time_taken' => isset($_POST['duinav_registration_time']) ? (time() - intval($_POST['duinav_registration_time'])) : 0
            )
        ));
        
        // Silently fail or redirect to avoid alerting the bot
        wp_redirect(duinav_get_dashboard_url());
        exit;
    }
    
    // Check rate limiting
    $rate_check = duinav_check_registration_rate_limit();
    if (!$rate_check['allowed']) {
        wp_redirect(add_query_arg('error', urlencode($rate_check['message']), wp_get_referer()));
        exit;
    }
    
    // Check if IP is blacklisted
    $user_ip = duinav_get_user_ip();
    if (duinav_is_ip_blacklisted($user_ip)) {
        wp_redirect(add_query_arg('error', urlencode('Registration is not allowed from your location.'), wp_get_referer()));
        exit;
    }
    
    if (!wp_verify_nonce($_POST['registration_nonce'], 'custom_registration')) {
        duinav_record_failed_registration();
        duinav_log_security_event('registration_invalid_nonce');
        wp_redirect(add_query_arg('error', urlencode('Security check failed.'), wp_get_referer()));
        exit;
    }
    
    $firstname = sanitize_text_field($_POST['firstname']);
    $email = sanitize_email($_POST['email']);
    $username = sanitize_user($_POST['username']);
    $password = $_POST['password'];
    
    $is_user_a = isset($_POST['is_user_a']);
    $is_user_b = isset($_POST['is_user_b']);
    
    if (empty($firstname) || empty($email) || empty($username) || empty($password)) {
        duinav_record_failed_registration();
        wp_redirect(add_query_arg('error', urlencode('All fields are required.'), wp_get_referer()));
        exit;
    }
    
    // Validate password strength
    $password_errors = duinav_validate_password_strength($password);
    if (!empty($password_errors)) {
        duinav_record_failed_registration();
        wp_redirect(add_query_arg('error', urlencode(implode(' ', $password_errors)), wp_get_referer()));
        exit;
    }
    
    if (!$is_user_a && !$is_user_b) {
        duinav_record_failed_registration();
        wp_redirect(add_query_arg('error', urlencode('Please select either User A or User B.'), wp_get_referer()));
        exit;
    }
    
    if ($is_user_a && $is_user_b) {
        duinav_record_failed_registration();
        wp_redirect(add_query_arg('error', urlencode('Please select only one user type.'), wp_get_referer()));
        exit;
    }
    
    if (username_exists($username) || email_exists($email)) {
        duinav_record_failed_registration();
        wp_redirect(add_query_arg('error', urlencode('Username or email already exists.'), wp_get_referer()));
        exit;
    }
    
    $user_type = $is_user_a ? 'user_a' : 'user_b';
    $user_id = wp_create_user($username, $password, $email);
    
    if (is_wp_error($user_id)) {
        duinav_record_failed_registration();
        duinav_log_security_event('registration_failed', array('error' => $user_id->get_error_message()));
        wp_redirect(add_query_arg('error', urlencode('Error: ' . $user_id->get_error_message()), wp_get_referer()));
        exit;
    }
    
    // Success - log the event
    duinav_log_security_event('registration_success', array(
        'user_id' => $user_id, 
        'username' => $username,
        'form_completion_time' => isset($_POST['duinav_registration_time']) ? (time() - intval($_POST['duinav_registration_time'])) : 0
    ));
    
    $user = new WP_User($user_id);
    $user->set_role($user_type);
    
    update_user_meta($user_id, 'first_name', $firstname);
    update_user_meta($user_id, 'user_type', $user_type);
    update_user_meta($user_id, 'registration_ip', $user_ip);
    update_user_meta($user_id, 'registration_time', current_time('mysql'));
    
    // Initialize user progress
    duinav_get_user_progress($user_id);
    
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);
    
    // Use state-aware dashboard URL instead of hardcoded
    wp_redirect(duinav_get_dashboard_url($user_id));
    exit;
}

// ===============================
// USER LOGIN FUNCTIONALITY
// ===============================

add_action('init', 'duinav_process_custom_login');

function duinav_process_custom_login() {
    if (isset($_POST['login_user'])) {
        duinav_handle_user_login();
    }
}

function duinav_handle_user_login() {
    $username_email = sanitize_text_field($_POST['username_email'] ?? '');
    
    // Check rate limiting first
    $rate_check = duinav_check_login_rate_limit($username_email);
    if (!$rate_check['allowed']) {
        wp_redirect(add_query_arg('error', urlencode($rate_check['message']), wp_get_referer()));
        exit;
    }
    
    // Check if IP is blacklisted
    $user_ip = duinav_get_user_ip();
    if (duinav_is_ip_blacklisted($user_ip)) {
        wp_redirect(add_query_arg('error', urlencode('Login is not allowed from your location.'), wp_get_referer()));
        exit;
    }
    
    if (!wp_verify_nonce($_POST['login_nonce'], 'custom_login')) {
        duinav_record_failed_login($username_email);
        duinav_log_security_event('login_invalid_nonce');
        wp_redirect(add_query_arg('error', urlencode('Security check failed.'), wp_get_referer()));
        exit;
    }
    
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);
    $redirect_state = isset($_POST['redirect_state']) ? intval($_POST['redirect_state']) : null;
    
    if (empty($username_email) || empty($password)) {
        duinav_record_failed_login($username_email);
        wp_redirect(add_query_arg('error', urlencode('Please fill in all fields.'), wp_get_referer()));
        exit;
    }
    
    $login_data = array(
        'user_login'    => $username_email,
        'user_password' => $password,
        'remember'      => $remember_me
    );
    
    $user_verify = wp_signon($login_data, false);
    
    if (is_wp_error($user_verify)) {
        duinav_record_failed_login($username_email);
        duinav_log_security_event('login_failed', array(
            'username_email' => $username_email,
            'error' => $user_verify->get_error_message()
        ));
        
        // Check if we should blacklist this IP due to too many attempts
        $ip_check = duinav_check_rate_limit('login_ip', $user_ip, 10, 900);
        if ($ip_check['attempt_data']['count'] >= 8) {
            // Consider blacklisting after 8 attempts
            duinav_log_security_event('potential_brute_force', array(
                'ip' => $user_ip,
                'attempts' => $ip_check['attempt_data']['count']
            ));
        }
        
        wp_redirect(add_query_arg('error', urlencode('Invalid username/email or password.'), wp_get_referer()));
        exit;
    }
    
    // Success - log the event
    duinav_log_security_event('login_success', array(
        'user_id' => $user_verify->ID,
        'username' => $user_verify->user_login
    ));
    
    wp_set_current_user($user_verify->ID);
    
    // Update last login info
    update_user_meta($user_verify->ID, 'last_login_ip', $user_ip);
    update_user_meta($user_verify->ID, 'last_login_time', current_time('mysql'));
    
    // Initialize user progress if not exists
    duinav_get_user_progress($user_verify->ID);
    
    // Check if we have a specific state to redirect to
    if ($redirect_state) {
        $state_post = get_post($redirect_state);
        if ($state_post && $state_post->post_type === 'duinav_state') {
            wp_redirect(get_permalink($state_post));
            exit;
        }
    }
    
    // Otherwise use state-aware dashboard URL
    wp_redirect(duinav_get_dashboard_url($user_verify->ID));
    exit;
}

// ===============================
// USER LOGOUT FUNCTIONALITY
// ===============================

function duinav_handle_custom_logout() {
    if (isset($_GET['action']) && $_GET['action'] === 'logout' && isset($_GET['_wpnonce'])) {
        if (wp_verify_nonce($_GET['_wpnonce'], 'logout')) {
            wp_logout();
            wp_redirect(home_url('/login?success=' . urlencode('You have been logged out successfully.')));
            exit;
        }
    }
}
add_action('init', 'duinav_handle_custom_logout');

function duinav_get_custom_logout_url() {
    return wp_nonce_url(add_query_arg('action', 'logout', home_url()), 'logout');
}

function duinav_redirect_logged_in_users_from_login() {
    if (is_user_logged_in() && (is_page_template('page-login.php') || is_page('login'))) {
        // Use state-aware dashboard URL instead of hardcoded
        wp_redirect(duinav_get_dashboard_url(get_current_user_id()));
        exit;
    }
}
add_action('template_redirect', 'duinav_redirect_logged_in_users_from_login');

// Legacy function aliases for backwards compatibility
function process_custom_registration() {
    duinav_process_custom_registration();
}

function handle_user_registration() {
    duinav_handle_user_registration();
}

function process_custom_login() {
    duinav_process_custom_login();
}

function handle_user_login() {
    duinav_handle_user_login();
}

function handle_custom_logout() {
    duinav_handle_custom_logout();
}

function get_custom_logout_url() {
    return duinav_get_custom_logout_url();
}

function redirect_logged_in_users_from_login() {
    duinav_redirect_logged_in_users_from_login();
}