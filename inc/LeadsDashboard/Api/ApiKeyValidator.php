<?php
/**
 * API Key Validator - Corrected with proper option name
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Api;

class ApiKeyValidator {
    
    /**
     * Option name for storing API keys
     * FIXED: Using the correct option name that matches what's in the database
     */
    const API_KEY_OPTION = 'duinav_leads_api_keys';
    
    /**
     * Validate API key from request
     */
    public function validate($request) {
        // Get API key from header
        $provided_key = $request->get_header('X-API-Key');
        
        if (empty($provided_key)) {
            return new \WP_Error(
                'missing_api_key',
                'API key is required',
                array('status' => 401)
            );
        }
        
        // Get valid API keys
        $valid_keys = $this->get_valid_api_keys();
        
        if (empty($valid_keys)) {
            error_log('DUINAV Leads: No API keys configured');
            return new \WP_Error(
                'no_api_keys',
                'API not configured',
                array('status' => 503)
            );
        }
        
        // Check if provided key is valid
        $key_data = $this->find_key_data($provided_key, $valid_keys);
        
        if (!$key_data) {
            return new \WP_Error(
                'invalid_api_key',
                'Invalid API key',
                array('status' => 401)
            );
        }
        
        // Check if key is active
        if (!$key_data['active']) {
            return new \WP_Error(
                'inactive_api_key',
                'API key is inactive',
                array('status' => 401)
            );
        }
        
        // Check IP restrictions if configured
        if (!empty($key_data['allowed_ips'])) {
            $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
            if (!in_array($client_ip, $key_data['allowed_ips'])) {
                return new \WP_Error(
                    'ip_not_allowed',
                    'Access denied from this IP address',
                    array('status' => 403)
                );
            }
        }
        
        // Update last used timestamp
        $this->update_key_last_used($provided_key);
        
        return true;
    }
    
    /**
     * Get valid API keys
     */
    private function get_valid_api_keys() {
        $keys = get_option(self::API_KEY_OPTION, array());
        
        // If no keys exist, check for legacy single key
        if (empty($keys)) {
            $legacy_key = get_option('leads_api_key');
            if ($legacy_key) {
                $keys = array(
                    array(
                        'id'          => wp_generate_uuid4(),
                        'key'         => $legacy_key,
                        'name'        => 'Legacy Key',
                        'active'      => true,
                        'created_at'  => current_time('mysql'),
                        'last_used'   => null,
                        'allowed_ips' => array(),
                    )
                );
                
                // Migrate to new format
                update_option(self::API_KEY_OPTION, $keys);
                delete_option('leads_api_key');
            }
        }
        
        // Ensure all keys have IDs (for backward compatibility)
        $updated = false;
        foreach ($keys as &$key_data) {
            if (!isset($key_data['id'])) {
                $key_data['id'] = wp_generate_uuid4();
                $updated = true;
            }
        }
        
        if ($updated) {
            update_option(self::API_KEY_OPTION, $keys);
        }
        
        return $keys;
    }
    
    /**
     * Find key data by key value
     */
    private function find_key_data($key, $keys_array) {
        foreach ($keys_array as $key_data) {
            if (hash_equals($key_data['key'], $key)) {
                return $key_data;
            }
        }
        return false;
    }
    
    /**
     * Update key last used timestamp
     */
    private function update_key_last_used($key) {
        $keys = $this->get_valid_api_keys();
        
        foreach ($keys as &$key_data) {
            if (hash_equals($key_data['key'], $key)) {
                $key_data['last_used'] = current_time('mysql');
                break;
            }
        }
        
        update_option(self::API_KEY_OPTION, $keys);
    }
    
    /**
     * Generate a new API key
     */
    public static function generate_api_key($name = 'API Key', $allowed_ips = array()) {
        $key = 'duinav_' . bin2hex(random_bytes(24));
        
        $keys = get_option(self::API_KEY_OPTION, array());
        
        $keys[] = array(
            'id'          => wp_generate_uuid4(),
            'key'         => $key,
            'name'        => $name,
            'active'      => true,
            'created_at'  => current_time('mysql'),
            'last_used'   => null,
            'allowed_ips' => $allowed_ips,
        );
        
        update_option(self::API_KEY_OPTION, $keys);
        
        return $key;
    }
    
    /**
     * Revoke an API key by ID
     */
    public static function revoke_api_key_by_id($id) {
        $keys = get_option(self::API_KEY_OPTION, array());
        
        foreach ($keys as &$key_data) {
            if ($key_data['id'] === $id) {
                $key_data['active'] = false;
                $key_data['revoked_at'] = current_time('mysql');
                update_option(self::API_KEY_OPTION, $keys);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Delete an API key by ID
     */
    public static function delete_api_key_by_id($id) {
        $keys = get_option(self::API_KEY_OPTION, array());
        $found = false;
        
        foreach ($keys as $index => $key_data) {
            if ($key_data['id'] === $id) {
                unset($keys[$index]);
                $found = true;
                break;
            }
        }
        
        if ($found) {
            // Re-index array
            $keys = array_values($keys);
            update_option(self::API_KEY_OPTION, $keys);
            return true;
        }
        
        return false;
    }
    
    /**
     * Revoke an API key (legacy method for backward compatibility)
     */
    public static function revoke_api_key($key) {
        $keys = get_option(self::API_KEY_OPTION, array());
        
        foreach ($keys as &$key_data) {
            if ($key_data['key'] === $key) {
                $key_data['active'] = false;
                $key_data['revoked_at'] = current_time('mysql');
                update_option(self::API_KEY_OPTION, $keys);
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * List all API keys (masked)
     */
    public static function list_api_keys() {
        $keys = get_option(self::API_KEY_OPTION, array());
        $masked_keys = array();
        
        // Ensure all keys have IDs
        $validator = new self();
        $keys = $validator->get_valid_api_keys();
        
        foreach ($keys as $key_data) {
            $masked_keys[] = array(
                'id'          => $key_data['id'],
                'name'        => $key_data['name'],
                'key_preview' => substr($key_data['key'], 0, 12) . '...',
                'active'      => $key_data['active'],
                'created_at'  => $key_data['created_at'],
                'last_used'   => $key_data['last_used'],
                'allowed_ips' => $key_data['allowed_ips'],
            );
        }
        
        return $masked_keys;
    }
}