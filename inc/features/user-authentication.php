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

add_action('init', 'duinav_process_custom_registration');

function duinav_process_custom_registration() {
    if (isset($_POST['register_user'])) {
        duinav_handle_user_registration();
    }
}

function duinav_handle_user_registration() {
    if (!wp_verify_nonce($_POST['registration_nonce'], 'custom_registration')) {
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
        wp_redirect(add_query_arg('error', urlencode('All fields are required.'), wp_get_referer()));
        exit;
    }
    
    // Validate password strength
    $password_errors = duinav_validate_password_strength($password);
    if (!empty($password_errors)) {
        wp_redirect(add_query_arg('error', urlencode(implode(' ', $password_errors)), wp_get_referer()));
        exit;
    }
    
    if (!$is_user_a && !$is_user_b) {
        wp_redirect(add_query_arg('error', urlencode('Please select either User A or User B.'), wp_get_referer()));
        exit;
    }
    
    if ($is_user_a && $is_user_b) {
        wp_redirect(add_query_arg('error', urlencode('Please select only one user type.'), wp_get_referer()));
        exit;
    }
    
    if (username_exists($username) || email_exists($email)) {
        wp_redirect(add_query_arg('error', urlencode('Username or email already exists.'), wp_get_referer()));
        exit;
    }
    
    $user_type = $is_user_a ? 'user_a' : 'user_b';
    $user_id = wp_create_user($username, $password, $email);
    
    if (is_wp_error($user_id)) {
        wp_redirect(add_query_arg('error', urlencode('Error: ' . $user_id->get_error_message()), wp_get_referer()));
        exit;
    }
    
    $user = new WP_User($user_id);
    $user->set_role($user_type);
    
    update_user_meta($user_id, 'first_name', $firstname);
    update_user_meta($user_id, 'user_type', $user_type);
    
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
    if (!wp_verify_nonce($_POST['login_nonce'], 'custom_login')) {
        wp_redirect(add_query_arg('error', urlencode('Security check failed.'), wp_get_referer()));
        exit;
    }
    
    $username_email = sanitize_text_field($_POST['username_email']);
    $password = $_POST['password'];
    $remember_me = isset($_POST['remember_me']);
    $redirect_state = isset($_POST['redirect_state']) ? intval($_POST['redirect_state']) : null;
    
    if (empty($username_email) || empty($password)) {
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
        wp_redirect(add_query_arg('error', urlencode('Invalid username/email or password.'), wp_get_referer()));
        exit;
    }
    
    wp_set_current_user($user_verify->ID);
    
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