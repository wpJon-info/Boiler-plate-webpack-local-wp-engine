<?php
/**
 * Password Reset Security Functions - SIMPLIFIED VERSION
 * 
 * Basic functions to get email working first
 * 
 * @package Duinav
 * @since 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generate a secure password reset token
 */
if (!function_exists('duinav_generate_password_reset_token')) {
    function duinav_generate_password_reset_token($user_id) {
        $user = get_user_by('id', $user_id);
        if (!$user) {
            return false;
        }
        
        // Generate a simple token
        $token = wp_generate_password(32, false);
        
        // Store it directly (we'll add hashing later)
        update_user_meta($user_id, 'duinav_reset_key', $token);
        update_user_meta($user_id, 'duinav_reset_key_expiry', time() + HOUR_IN_SECONDS);
        
        return $token;
    }
}

/**
 * Validate a password reset token
 */
if (!function_exists('duinav_validate_password_reset_token')) {
    function duinav_validate_password_reset_token($user_id, $token) {
        $stored_token = get_user_meta($user_id, 'duinav_reset_key', true);
        $expiration = get_user_meta($user_id, 'duinav_reset_key_expiry', true);
        
        if (empty($stored_token) || empty($expiration)) {
            return new WP_Error('no_token', 'No password reset token found.');
        }
        
        if (time() > $expiration) {
            duinav_clear_password_reset_token($user_id);
            return new WP_Error('expired_token', 'Your password reset link has expired.');
        }
        
        if ($token !== $stored_token) {
            return new WP_Error('invalid_token', 'Invalid password reset token.');
        }
        
        return true;
    }
}

/**
 * Clear password reset token
 */
if (!function_exists('duinav_clear_password_reset_token')) {
    function duinav_clear_password_reset_token($user_id) {
        delete_user_meta($user_id, 'duinav_reset_key');
        delete_user_meta($user_id, 'duinav_reset_key_expiry');
    }
}

/**
 * TEMPORARY STUBS - We'll add these later
 */
if (!function_exists('duinav_check_password_reset_rate_limit')) {
    function duinav_check_password_reset_rate_limit($identifier, $type = 'user') {
        // Always return true for now
        return true;
    }
}

if (!function_exists('duinav_validate_password_strength')) {
    function duinav_validate_password_strength($password, $user = null) {
        // Always return true for now
        return true;
    }
}

if (!function_exists('duinav_invalidate_user_sessions')) {
    function duinav_invalidate_user_sessions($user_id) {
        // Do nothing for now
    }
}

if (!function_exists('duinav_get_user_by_login')) {
    function duinav_get_user_by_login($user_login) {
        $user_login = trim($user_login);
        if (empty($user_login)) {
            return false;
        }
        
        if (is_email($user_login)) {
            return get_user_by('email', $user_login);
        } else {
            return get_user_by('login', $user_login);
        }
    }
}

if (!function_exists('duinav_user_can_reset_password')) {
    function duinav_user_can_reset_password($user) {
        // Everyone can reset for now
        return true;
    }
}