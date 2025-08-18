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
    // First check if user has a saved state
    if ($user_id) {
        $user_state_id = get_user_meta($user_id, 'user_state', true);
        if ($user_state_id) {
            $state_post = get_post($user_state_id);
            if ($state_post && $state_post->post_type === 'duinav_state' && $state_post->post_status === 'publish') {
                return get_permalink($state_post) . 'dashboard/';
            }
        }
    }
    
    // Default to Florida state for ALL users (including those without a state)
    $florida_state = get_page_by_path('florida', OBJECT, 'duinav_state');
    if ($florida_state) {
        return get_permalink($florida_state) . 'dashboard/';
    }
    
    // Then check if there's a state in the session or cookie
    if (isset($_COOKIE['duinav_last_state'])) {
        $state_id = intval($_COOKIE['duinav_last_state']);
        $state_post = get_post($state_id);
        if ($state_post && $state_post->post_type === 'duinav_state') {
            return get_permalink($state_post) . 'dashboard/';
        }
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
// VALIDATION & SANITIZATION FUNCTIONS
// ===============================

/**
 * Sanitize and validate first name
 * 
 * @param string $firstname Raw first name input
 * @return array ['value' => sanitized value, 'errors' => array of errors]
 */
function duinav_sanitize_validate_firstname($firstname) {
    $errors = array();
    
    // Remove whitespace from beginning and end
    $firstname = trim($firstname);
    
    // Basic sanitization
    $firstname = sanitize_text_field($firstname);
    
    // Remove any HTML tags
    $firstname = wp_strip_all_tags($firstname);
    
    // Check if empty
    if (empty($firstname)) {
        $errors[] = 'First name is required.';
        return array('value' => '', 'errors' => $errors);
    }
    
    // Check length
    if (strlen($firstname) < 2) {
        $errors[] = 'First name must be at least 2 characters long.';
    }
    if (strlen($firstname) > 50) {
        $errors[] = 'First name must not exceed 50 characters.';
    }
    
    // Check for valid characters (letters, spaces, hyphens, apostrophes)
    if (!preg_match("/^[a-zA-Z\s\-']+$/", $firstname)) {
        $errors[] = 'First name can only contain letters, spaces, hyphens, and apostrophes.';
    }
    
    // Check for SQL injection patterns
    $sql_patterns = array('DROP', 'DELETE', 'INSERT', 'UPDATE', 'SELECT', '--', '/*', '*/');
    foreach ($sql_patterns as $pattern) {
        if (stripos($firstname, $pattern) !== false) {
            $errors[] = 'Invalid characters detected in first name.';
            break;
        }
    }
    
    return array('value' => $firstname, 'errors' => $errors);
}

/**
 * Sanitize and validate email
 * 
 * @param string $email Raw email input
 * @return array ['value' => sanitized value, 'errors' => array of errors]
 */
function duinav_sanitize_validate_email($email) {
    $errors = array();
    
    // Remove whitespace
    $email = trim($email);
    
    // Convert to lowercase
    $email = strtolower($email);
    
    // WordPress email sanitization
    $email = sanitize_email($email);
    
    // Check if empty
    if (empty($email)) {
        $errors[] = 'Email address is required.';
        return array('value' => '', 'errors' => $errors);
    }
    
    // Validate email format
    if (!is_email($email)) {
        $errors[] = 'Please enter a valid email address.';
    }
    
    // Check email length
    if (strlen($email) > 100) {
        $errors[] = 'Email address is too long.';
    }
    
    // Check for disposable email domains
    $disposable_domains = array(
        'tempmail.com', 'throwaway.email', '10minutemail.com', 
        'guerrillamail.com', 'mailinator.com', 'temp-mail.org',
        'temporarymail.net', 'throwawaymail.com', 'yopmail.com'
    );
    
    $email_domain = substr(strrchr($email, "@"), 1);
    if (in_array($email_domain, $disposable_domains)) {
        $errors[] = 'Please use a permanent email address.';
    }
    
    // Check for suspicious patterns
    if (preg_match('/[<>\"\'%;()&\\\\]/', $email)) {
        $errors[] = 'Email contains invalid characters.';
    }
    
    return array('value' => $email, 'errors' => $errors);
}

/**
 * Sanitize and validate US phone number
 * 
 * @param string $phone Raw phone input
 * @return array ['value' => sanitized value, 'errors' => array of errors]
 */
function duinav_sanitize_validate_phone($phone) {
    $errors = array();
    
    // Remove all non-numeric characters for validation
    $phone_digits = preg_replace('/[^0-9]/', '', $phone);
    
    // Check if empty
    if (empty($phone_digits)) {
        $errors[] = 'Phone number is required.';
        return array('value' => '', 'errors' => $errors);
    }
    
    // Must be exactly 10 digits for US number
    if (strlen($phone_digits) !== 10) {
        $errors[] = 'Phone number must be exactly 10 digits.';
        return array('value' => $phone_digits, 'errors' => $errors);
    }
    
    // Validate US phone number format
    // Check area code (first 3 digits)
    $area_code = substr($phone_digits, 0, 3);
    $prefix = substr($phone_digits, 3, 3);
    $line_number = substr($phone_digits, 6, 4);
    
    // Invalid US area codes (cannot start with 0 or 1)
    if ($area_code[0] === '0' || $area_code[0] === '1') {
        $errors[] = 'Invalid US area code.';
    }
    
    // Invalid prefix (cannot start with 0 or 1)
    if ($prefix[0] === '0' || $prefix[0] === '1') {
        $errors[] = 'Invalid phone number prefix.';
    }
    
    // Check for invalid patterns
    if (preg_match('/^(\d)\1{9}$/', $phone_digits)) {
        $errors[] = 'Phone number cannot be all the same digit.';
    }
    
    // Check for test numbers
    $test_numbers = array('5555555555', '1234567890', '0123456789');
    if (in_array($phone_digits, $test_numbers)) {
        $errors[] = 'Please enter a valid phone number.';
    }
    
    // Format phone for storage
    if (empty($errors)) {
        $formatted_phone = sprintf('(%s) %s-%s', $area_code, $prefix, $line_number);
        return array('value' => $formatted_phone, 'errors' => $errors);
    }
    
    return array('value' => $phone_digits, 'errors' => $errors);
}

/**
 * Check if phone number already exists
 * 
 * @param string $phone Formatted phone number
 * @return int|false User ID if exists, false otherwise
 */
function duinav_phone_exists($phone) {
    global $wpdb;
    
    // Also check with just digits
    $phone_digits = preg_replace('/[^0-9]/', '', $phone);
    
    $query = $wpdb->prepare(
        "SELECT user_id FROM {$wpdb->usermeta} 
        WHERE meta_key = 'phone_number' 
        AND (meta_value = %s OR REPLACE(REPLACE(REPLACE(meta_value, '(', ''), ')', ''), ' ', '') = %s)
        LIMIT 1",
        $phone,
        $phone_digits
    );
    
    $user_id = $wpdb->get_var($query);
    return $user_id ? intval($user_id) : false;
}

/**
 * Generate username from email address
 * 
 * @param string $email Email address
 * @return string Generated username
 */
function duinav_generate_username_from_email($email) {
    // Get the part before @ symbol
    $username_base = strstr($email, '@', true);
    
    // Sanitize to create valid username
    $username = sanitize_user($username_base, true);
    
    // Ensure it starts with a letter
    if (!preg_match('/^[a-z]/i', $username)) {
        $username = 'user' . $username;
    }
    
    // Remove any remaining invalid characters
    $username = preg_replace('/[^a-z0-9_-]/i', '', $username);
    
    // Ensure minimum length
    if (strlen($username) < 3) {
        $username = $username . rand(100, 999);
    }
    
    // Make username unique if it already exists
    $original_username = $username;
    $counter = 1;
    
    while (username_exists($username)) {
        $username = $original_username . $counter;
        $counter++;
    }
    
    return strtolower($username);
}


/**
 * Sanitize and validate username
 * 
 * @param string $username Raw username input
 * @return array ['value' => sanitized value, 'errors' => array of errors]
 */
function duinav_sanitize_validate_username($username) {
    $errors = array();
    
    // Remove whitespace
    $username = trim($username);
    
    // Convert to lowercase
    $username = strtolower($username);
    
    // WordPress username sanitization
    $username = sanitize_user($username, true);
    
    // Check if empty
    if (empty($username)) {
        $errors[] = 'Username is required.';
        return array('value' => '', 'errors' => $errors);
    }
    
    // Check length
    if (strlen($username) < 3) {
        $errors[] = 'Username must be at least 3 characters long.';
    }
    if (strlen($username) > 60) {
        $errors[] = 'Username must not exceed 60 characters.';
    }
    
    // Check for valid characters (alphanumeric, underscores, hyphens)
    if (!preg_match('/^[a-z0-9_-]+$/', $username)) {
        $errors[] = 'Username can only contain lowercase letters, numbers, underscores, and hyphens.';
    }
    
    // Check if starts with letter
    if (!preg_match('/^[a-z]/', $username)) {
        $errors[] = 'Username must start with a letter.';
    }
    
    // Check for reserved usernames
    $reserved_usernames = array(
        'admin', 'administrator', 'root', 'user', 'test', 'guest',
        'demo', 'api', 'www', 'ftp', 'mail', 'email', 'sa', 'support',
        'operator', 'manager', 'service', 'daemon', 'nobody', 'system'
    );
    
    if (in_array($username, $reserved_usernames)) {
        $errors[] = 'This username is reserved. Please choose another.';
    }
    
    // Check for profanity (basic list - expand as needed)
    $profanity_patterns = array('/fuck/i', '/shit/i', '/ass/i', '/dick/i');
    foreach ($profanity_patterns as $pattern) {
        if (preg_match($pattern, $username)) {
            $errors[] = 'Username contains inappropriate language.';
            break;
        }
    }
    
    return array('value' => $username, 'errors' => $errors);
}

/**
 * Validate password strength
 * 
 * @param string $password Password to validate
 * @return array Array of error messages (empty if valid)
 */
function duinav_validate_password_strength($password) {
    $errors = array();
    
    // Check for null or non-string
    if (!is_string($password)) {
        $errors[] = 'Invalid password format.';
        return $errors;
    }
    
    // Minimum length
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    
    // Maximum length
    if (strlen($password) > 128) {
        $errors[] = 'Password must not exceed 128 characters.';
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
    $common_passwords = array(
        'password', '12345678', 'password123', 'admin123', 'qwerty123',
        'letmein', 'welcome', 'monkey', '1234567890', 'qwertyuiop',
        'abc123', 'Password1', 'password1', '123456789', 'welcome123',
        '12345', '123456', '1234567', 'qwerty', 'abc123', 'football',
        'monkey', 'letmein', 'dragon', '111111', 'baseball', 'iloveyou',
        'trustno1', 'sunshine', 'master', '123123', 'welcome', 'shadow',
        'ashley', 'football', 'jesus', 'michael', 'ninja', 'mustang'
    );
    
    if (in_array(strtolower($password), $common_passwords)) {
        $errors[] = 'This password is too common. Please choose a more unique password.';
    }
    
    // Check for sequential characters
    if (preg_match('/(012|123|234|345|456|567|678|789|890|abc|bcd|cde|def|efg|fgh|ghi|hij|ijk|jkl|klm|lmn|mno|nop|opq|pqr|qrs|rst|stu|tuv|uvw|vwx|wxy|xyz)/i', $password)) {
        $errors[] = 'Password should not contain sequential characters.';
    }
    
    // Check for repeated characters
    if (preg_match('/(.)\1{3,}/', $password)) {
        $errors[] = 'Password should not contain more than 3 repeated characters.';
    }
    
    return $errors;
}

/**
 * Check for honeypot fields to detect bots
 * 
 * @return bool True if bot detected
 */
function duinav_check_honeypot() {
    // Check multiple honeypot fields - UPDATED to include duinav_fax instead of duinav_phone
    $honeypot_fields = array('website', 'duinav_fax', 'duinav_email_confirm', 'email_confirm');
    
    foreach ($honeypot_fields as $field) {
        if (isset($_POST[$field]) && !empty($_POST[$field])) {
            // Bot detected - field should be empty
            return true;
        }
    }
    
    // Check submission time - if form submitted too quickly (under 2 seconds for login, 3 for registration)
    $min_time = isset($_POST['login_user']) ? 2 : 3;
    $timestamp_field = isset($_POST['duinav_login_timestamp']) ? 'duinav_login_timestamp' : 'duinav_registration_time';
    
    // Check for password reset timestamp
    if (isset($_POST['request_reset'])) {
        $min_time = 2;
        $timestamp_field = 'duinav_reset_timestamp';
    }
    
    if (isset($_POST[$timestamp_field])) {
        $submission_time = intval($_POST[$timestamp_field]);
        $current_time = time();
        
        // For JavaScript timestamps (milliseconds), convert to seconds
        if ($submission_time > 1000000000000) {
            $submission_time = $submission_time / 1000;
        }
        
        $time_taken = $current_time - $submission_time;
        
        if ($time_taken < $min_time) {
            // Form submitted too quickly
            return true;
        }
        
        // Also check if timestamp is too old (over 1 hour) or in the future
        if ($time_taken > 3600 || $submission_time > $current_time) {
            // Suspicious timestamp
            return true;
        }
    }
    
    return false;
}

// ===============================
// USER REGISTRATION FUNCTIONALITY
// ===============================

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
                'fax' => $_POST['duinav_fax'] ?? '',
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
    
    // Collect all errors
    $all_errors = array();
    
    // Sanitize and validate first name
    $firstname_result = duinav_sanitize_validate_firstname($_POST['firstname'] ?? '');
    $firstname = $firstname_result['value'];
    if (!empty($firstname_result['errors'])) {
        $all_errors = array_merge($all_errors, $firstname_result['errors']);
    }
    
    // Sanitize and validate email
    $email_result = duinav_sanitize_validate_email($_POST['email'] ?? '');
    $email = $email_result['value'];
    if (!empty($email_result['errors'])) {
        $all_errors = array_merge($all_errors, $email_result['errors']);
    }
    
    // Sanitize and validate phone number
    $phone_result = duinav_sanitize_validate_phone($_POST['phone'] ?? '');
    $phone = $phone_result['value'];
    if (!empty($phone_result['errors'])) {
        $all_errors = array_merge($all_errors, $phone_result['errors']);
    }
    
  
    // Auto-generate username from email
    $username = duinav_generate_username_from_email($email);

    // Get password (don't sanitize passwords, but validate)
    $password = $_POST['password'] ?? '';
    
    // Validate password
    $password_errors = duinav_validate_password_strength($password);
    if (!empty($password_errors)) {
        $all_errors = array_merge($all_errors, $password_errors);
    }
    
    // Validate state selection
    $user_state = isset($_POST['user_state']) ? intval($_POST['user_state']) : 0;
    $state_post = null;
    
    if (!$user_state) {
        $all_errors[] = 'Please select your state.';
    } else {
        // Verify the state exists and is published
        $state_post = get_post($user_state);
        if (!$state_post || $state_post->post_type !== 'duinav_state' || $state_post->post_status !== 'publish') {
            $all_errors[] = 'Invalid state selected.';
        }
    }
    
    // Default to user_a since we removed the selection
    $is_user_a = true;
    $is_user_b = false;
    
    // If there are any validation errors, return them all
    if (!empty($all_errors)) {
        duinav_record_failed_registration();
        
        // Create a more detailed error structure
        $error_data = array(
            'general' => implode(' ', $all_errors),
            'fields' => array()
        );
        
        // Add field-specific errors
        if (!empty($firstname_result['errors'])) {
            $error_data['fields']['firstname'] = $firstname_result['errors'][0];
        }
        if (!empty($email_result['errors'])) {
            $error_data['fields']['email'] = $email_result['errors'][0];
        }
        if (!empty($phone_result['errors'])) {
            $error_data['fields']['phone'] = $phone_result['errors'][0];
        }
        if (!empty($password_errors)) {
            $error_data['fields']['password'] = $password_errors[0];
        }
        if (!$user_state) {
            $error_data['fields']['state'] = 'Please select your state.';
        }
        
        // Store errors in session or pass as JSON
        set_transient('duinav_signup_errors_' . md5($_SERVER['REMOTE_ADDR']), $error_data, 60);
        
        // Also preserve form data
        $form_data = array(
            'firstname' => $firstname,
            'email' => $email,
            'phone' => $phone
        );
        set_transient('duinav_signup_form_data_' . md5($_SERVER['REMOTE_ADDR']), $form_data, 60);
        
        wp_redirect(add_query_arg('error', '1', wp_get_referer()));
        exit;
    }
    
    // Check if username or email already exists
    if (username_exists($username)) {
        duinav_record_failed_registration();
        
        // Store field-specific error
        $error_data = array(
            'general' => 'Username already exists. Please choose another.',
            'fields' => array(
                'email' => 'This username is already taken.'
            )
        );
        set_transient('duinav_signup_errors_' . md5($_SERVER['REMOTE_ADDR']), $error_data, 60);
        
        // Also preserve form data
        $form_data = array(
            'firstname' => $firstname,
            'phone' => $phone
        );
        set_transient('duinav_signup_form_data_' . md5($_SERVER['REMOTE_ADDR']), $form_data, 60);
        
        wp_redirect(add_query_arg('error', '1', wp_get_referer()));
        exit;
    }
    
    if (email_exists($email)) {
        duinav_record_failed_registration();
        
        // Store field-specific error
        $error_data = array(
            'general' => 'Email address is already registered. Please use another email or log in.',
            'fields' => array(
                'email' => 'This email address is already registered.'
            )
        );
        set_transient('duinav_signup_errors_' . md5($_SERVER['REMOTE_ADDR']), $error_data, 60);
        
        // Also preserve form data
        $form_data = array(
            'firstname' => $firstname,
            'phone' => $phone
        );
        set_transient('duinav_signup_form_data_' . md5($_SERVER['REMOTE_ADDR']), $form_data, 60);
        
        wp_redirect(add_query_arg('error', '1', wp_get_referer()));
        exit;
    }
    
    // Check if phone already exists
    if (!empty($phone) && duinav_phone_exists($phone)) {
        duinav_record_failed_registration();
        
        // Store field-specific error
        $error_data = array(
            'general' => 'This phone number is already registered.',
            'fields' => array(
                'phone' => 'This phone number is already registered.'
            )
        );
        set_transient('duinav_signup_errors_' . md5($_SERVER['REMOTE_ADDR']), $error_data, 60);
        
        // Also preserve form data
        $form_data = array(
            'firstname' => $firstname,
            'email' => $email
        );
        set_transient('duinav_signup_form_data_' . md5($_SERVER['REMOTE_ADDR']), $form_data, 60);
        
        wp_redirect(add_query_arg('error', '1', wp_get_referer()));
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
    update_user_meta($user_id, 'user_state', $user_state);
    update_user_meta($user_id, 'registration_ip', $user_ip);
    update_user_meta($user_id, 'registration_time', current_time('mysql'));
    
    // Save phone number
    if (!empty($phone)) {
        update_user_meta($user_id, 'phone_number', $phone);
    }
    
    // Initialize user progress
    duinav_get_user_progress($user_id);
    
    // Send verification email
    $verification_sent = duinav_send_verification_email($user_id, $email);
    
    if (!$verification_sent) {
        // Log the issue but don't prevent registration
        error_log('DUINAV: Failed to send verification email to user ' . $user_id);
    }
    
    // Don't log the user in automatically - they need to verify email first
    // wp_set_current_user($user_id);
    // wp_set_auth_cookie($user_id);
    
    // Redirect to signup page with success message
    $signup_page = get_page_by_path('signup');
    if ($signup_page) {
        $redirect_url = add_query_arg('success', 'registered', get_permalink($signup_page));
    } else {
        $redirect_url = add_query_arg('success', 'registered', home_url('/signup/'));
    }
    
    wp_redirect($redirect_url);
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
    // Check honeypot first
    if (duinav_check_honeypot()) {
        duinav_log_security_event('bot_detected_honeypot_login', array(
            'ip' => duinav_get_user_ip(),
            'timestamp' => isset($_POST['duinav_login_timestamp']) ? $_POST['duinav_login_timestamp'] : 'not set'
        ));
        
        // Silently redirect
        wp_redirect(duinav_get_dashboard_url());
        exit;
    }
    
    // Get and sanitize username/email
    $username_email = isset($_POST['username_email']) ? trim($_POST['username_email']) : '';
    
    // Basic XSS prevention
    $username_email = wp_strip_all_tags($username_email);
    
    // Limit length to prevent buffer overflow attacks
    if (strlen($username_email) > 100) {
        wp_redirect(add_query_arg('error', urlencode('Invalid username or email.'), wp_get_referer()));
        exit;
    }
    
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
    
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';
    $redirect_to = isset($_POST['redirect_to']) ? esc_url_raw($_POST['redirect_to']) : '';
    $redirect_state = isset($_POST['redirect_state']) ? intval($_POST['redirect_state']) : null;
    
    if (empty($username_email) || empty($password)) {
        duinav_record_failed_login($username_email);
        wp_redirect(add_query_arg('error', urlencode('Please fill in all fields.'), wp_get_referer()));
        exit;
    }
    
    // Additional validation for redirect_state
    if ($redirect_state !== null && $redirect_state < 0) {
        $redirect_state = null;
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
            'username_email' => substr($username_email, 0, 3) . '***', // Log partial username for privacy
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
    
    // Set remember me cookie if requested
    if ($remember_me) {
        setcookie('duinav_remember_me', '1', time() + (86400 * 14), '/');
    }
    
    // Update last login info
    update_user_meta($user_verify->ID, 'last_login_ip', $user_ip);
    update_user_meta($user_verify->ID, 'last_login_time', current_time('mysql'));
    
    // Initialize user progress if not exists
    duinav_get_user_progress($user_verify->ID);
    
    // Determine redirect URL
    $redirect_url = '';
    
    // Priority 1: Custom redirect_to parameter
    if (!empty($redirect_to)) {
        $redirect_url = $redirect_to;
    }
    // Priority 2: User's saved state
    elseif (!$redirect_url) {
        $user_state_id = get_user_meta($user_verify->ID, 'user_state', true);
        if ($user_state_id) {
            $state_post = get_post($user_state_id);
            if ($state_post && $state_post->post_type === 'duinav_state' && $state_post->post_status === 'publish') {
                $redirect_url = get_permalink($state_post) . 'dashboard/';
            }
        }
    }
    
    // Default: Use state-aware dashboard URL
    if (empty($redirect_url)) {
        $redirect_url = duinav_get_dashboard_url($user_verify->ID);
    }
    
    wp_redirect($redirect_url);
    exit;
}

// ===============================
// AJAX LOGIN HANDLER
// ===============================

/**
 * AJAX Login Handler
 * Provides better UX with async login without page reload
 */
function duinav_ajax_login_handler() {
    // Check nonce
    if (!isset($_POST['login_nonce']) || !wp_verify_nonce($_POST['login_nonce'], 'custom_login')) {
        wp_send_json_error(array(
            'message' => __('Security check failed. Please refresh the page and try again.', 'duinav'),
            'code' => 'invalid_nonce'
        ));
    }
    
    // Check honeypot
    if (duinav_check_honeypot()) {
        duinav_log_security_event('bot_detected_honeypot_ajax_login', array(
            'ip' => duinav_get_user_ip()
        ));
        
        // Fake success to confuse bots
        wp_send_json_success(array(
            'message' => 'Login successful',
            'redirect' => home_url()
        ));
    }
    
    // Get and sanitize inputs
    $username_email = isset($_POST['username_email']) ? trim($_POST['username_email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $remember_me = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';
    $redirect_to = isset($_POST['redirect_to']) ? esc_url_raw($_POST['redirect_to']) : '';
    $redirect_state = isset($_POST['redirect_state']) ? intval($_POST['redirect_state']) : null;
    
    // Basic XSS prevention
    $username_email = wp_strip_all_tags($username_email);
    
    // Length check
    if (strlen($username_email) > 100) {
        wp_send_json_error(array(
            'message' => __('Invalid username or email.', 'duinav'),
            'code' => 'invalid_input'
        ));
    }
    
    // Check rate limiting
    $rate_check = duinav_check_login_rate_limit($username_email);
    if (!$rate_check['allowed']) {
        wp_send_json_error(array(
            'message' => $rate_check['message'],
            'code' => 'rate_limited',
            'remaining_attempts' => 0,
            'reset_time' => $rate_check['reset_time']
        ));
    }
    
    // Check if IP is blacklisted
    $user_ip = duinav_get_user_ip();
    if (duinav_is_ip_blacklisted($user_ip)) {
        wp_send_json_error(array(
            'message' => __('Login is not allowed from your location.', 'duinav'),
            'code' => 'ip_blacklisted'
        ));
    }
    
    // Validate inputs
    if (empty($username_email) || empty($password)) {
        duinav_record_failed_login($username_email);
        wp_send_json_error(array(
            'message' => __('Please fill in all fields.', 'duinav'),
            'code' => 'empty_fields'
        ));
    }
    
    // Attempt login
    $login_data = array(
        'user_login'    => $username_email,
        'user_password' => $password,
        'remember'      => $remember_me
    );
    
    $user_verify = wp_signon($login_data, false);
    
    if (is_wp_error($user_verify)) {
        duinav_record_failed_login($username_email);
        duinav_log_security_event('ajax_login_failed', array(
            'username_email' => substr($username_email, 0, 3) . '***',
            'error' => $user_verify->get_error_message()
        ));
        
        // Check for potential brute force
        $ip_check = duinav_check_rate_limit('login_ip', $user_ip, 10, 900);
        $remaining_attempts = $ip_check['remaining'];
        
        if ($ip_check['attempt_data']['count'] >= 8) {
            duinav_log_security_event('potential_brute_force_ajax', array(
                'ip' => $user_ip,
                'attempts' => $ip_check['attempt_data']['count']
            ));
        }
        
        wp_send_json_error(array(
            'message' => __('Invalid username/email or password.', 'duinav'),
            'code' => 'invalid_credentials',
            'remaining_attempts' => $remaining_attempts
        ));
    }
    
    // Success
    duinav_log_security_event('ajax_login_success', array(
        'user_id' => $user_verify->ID,
        'username' => $user_verify->user_login
    ));
    
    wp_set_current_user($user_verify->ID);
    wp_set_auth_cookie($user_verify->ID, $remember_me);
    
    // Set remember me cookie if requested
    if ($remember_me) {
        setcookie('duinav_remember_me', '1', time() + (86400 * 14), '/');
    }
    
    // Update last login info
    update_user_meta($user_verify->ID, 'last_login_ip', $user_ip);
    update_user_meta($user_verify->ID, 'last_login_time', current_time('mysql'));
    
    // Initialize user progress if not exists
    duinav_get_user_progress($user_verify->ID);
    
    // Determine redirect URL
    $redirect_url = '';
    
    if (!empty($redirect_to)) {
        $redirect_url = $redirect_to;
    } elseif (!$redirect_url) {
        $user_state_id = get_user_meta($user_verify->ID, 'user_state', true);
        if ($user_state_id) {
            $state_post = get_post($user_state_id);
            if ($state_post && $state_post->post_type === 'duinav_state' && $state_post->post_status === 'publish') {
                $redirect_url = get_permalink($state_post) . 'dashboard/';
            }
        }
    }
    
    if (empty($redirect_url)) {
        $redirect_url = duinav_get_dashboard_url($user_verify->ID);
    }
    
    wp_send_json_success(array(
        'message' => __('Login successful! Redirecting...', 'duinav'),
        'redirect' => $redirect_url,
        'user' => array(
            'id' => $user_verify->ID,
            'display_name' => $user_verify->display_name,
            'email' => $user_verify->user_email
        )
    ));
}
add_action('wp_ajax_nopriv_duinav_ajax_login', 'duinav_ajax_login_handler');
add_action('wp_ajax_duinav_ajax_login', 'duinav_ajax_login_handler'); // Just in case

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