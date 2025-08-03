<?php
/**
 * User Roles Management
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Create custom user roles
function duinav_create_user_a_and_user_b_roles() {
    if (!get_role('user_a')) {
        add_role('user_a', 'User A', array('read' => true, 'edit_posts' => false, 'upload_files' => false));
    }
    
    if (!get_role('user_b')) {
        add_role('user_b', 'User B', array('read' => true, 'edit_posts' => false, 'upload_files' => false));
    }
}
add_action('after_switch_theme', 'duinav_create_user_a_and_user_b_roles');
add_action('init', 'duinav_create_user_a_and_user_b_roles');

function duinav_remove_user_a_and_user_b_roles() {
    remove_role('user_a');
    remove_role('user_b');
}
add_action('switch_theme', 'duinav_remove_user_a_and_user_b_roles');

function duinav_is_user_a($user_id = null) {
    if (!$user_id) $user_id = get_current_user_id();
    if (!$user_id) return false;
    
    $user = get_userdata($user_id);
    return $user && in_array('user_a', $user->roles);
}

function duinav_is_user_b($user_id = null) {
    if (!$user_id) $user_id = get_current_user_id();
    if (!$user_id) return false;
    
    $user = get_userdata($user_id);
    return $user && in_array('user_b', $user->roles);
}

// Legacy function aliases for backwards compatibility
function create_user_a_and_user_b_roles() {
    duinav_create_user_a_and_user_b_roles();
}

function remove_user_a_and_user_b_roles() {
    duinav_remove_user_a_and_user_b_roles();
}

function is_user_a($user_id = null) {
    return duinav_is_user_a($user_id);
}

function is_user_b($user_id = null) {
    return duinav_is_user_b($user_id);
}