<?php
/**
 * Batch Ingestion REST API Endpoint with Enhanced Security
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Api;

use DUINAV\LeadsDashboard\Database\Migrations;

class BatchIngestionEndpoint {
    
    /**
     * API namespace
     */
    const NAMESPACE = 'leads/v1';
    
    /**
     * Max payload size in bytes (5MB)
     */
    const MAX_PAYLOAD_SIZE = 5242880;
    
    /**
     * Max leads per batch
     */
    const MAX_LEADS_PER_BATCH = 1000;
    
    /**
     * Initialize the endpoint
     */
    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'register_routes'));
    }
    
    /**
     * Register REST API routes
     */
    public static function register_routes() {
        // Main batch ingestion endpoint
        register_rest_route(self::NAMESPACE, '/ingest-batch', array(
            'methods'             => 'POST',
            'callback'            => array(__CLASS__, 'handle_batch_ingestion'),
            'permission_callback' => array(__CLASS__, 'verify_api_access'),
            'args'                => array(
                'test_mode' => array(
                    'required'          => false,
                    'type'              => 'boolean',
                    'default'           => false,
                    'description'       => 'Test mode flag for validation without processing',
                ),
            ),
        ));
        
        // Health check endpoint
        register_rest_route(self::NAMESPACE, '/health', array(
            'methods'             => 'GET',
            'callback'            => array(__CLASS__, 'health_check'),
            'permission_callback' => array(__CLASS__, 'verify_api_access'),
        ));
    }
    
    /**
     * Verify API access with enhanced security
     */
    public static function verify_api_access($request) {
        // Force HTTPS in production
        if (defined('WP_ENV') && WP_ENV === 'production' && !is_ssl()) {
            self::log_security_event('https_required', $request);
            return new \WP_Error(
                'https_required',
                'HTTPS is required for API access',
                array('status' => 403)
            );
        }
        
        // Check IP whitelist if configured
        $client_ip = self::get_client_ip();
        if (defined('DUINAV_WEBHOOK_IPS') && is_array(DUINAV_WEBHOOK_IPS)) {
            if (!in_array($client_ip, DUINAV_WEBHOOK_IPS)) {
                self::log_security_event('ip_not_whitelisted', $request);
                return new \WP_Error(
                    'ip_not_allowed',
                    'Access denied from this IP address',
                    array('status' => 403)
                );
            }
        }
        
        // Rate limit check for IP (before API key check)
        if (self::is_rate_limited($client_ip)) {
            self::log_security_event('rate_limited', $request);
            return new \WP_Error(
                'rate_limited',
                'Too many requests. Please try again later.',
                array('status' => 429)
            );
        }
        
        // Validate API key
        $validator = new ApiKeyValidator();
        $validation_result = $validator->validate($request);
        
        if (is_wp_error($validation_result)) {
            self::log_security_event('invalid_api_key', $request);
            return $validation_result;
        }
        
        // Check daily limit (unless disabled or in test mode)
        $test_mode = $request->get_param('test_mode');
        if (!$test_mode && !self::is_batch_limit_disabled()) {
            $limit_check = self::validate_daily_limit();
            if (is_wp_error($limit_check)) {
                return $limit_check;
            }
        }
        
        return true;
    }
    
    /**
     * Check if batch limit is disabled in settings
     */
    private static function is_batch_limit_disabled() {
        $settings = get_option('duinav_leads_settings', array());
        return isset($settings['disable_batch_limit']) && $settings['disable_batch_limit'];
    }
    
    /**
     * Validate daily batch limit
     */
    private static function validate_daily_limit() {
        $today = date('Y-m-d');
        $transient_key = 'duinav_leads_batch_' . $today;
        
        if (get_transient($transient_key)) {
            return new \WP_Error(
                'batch_limit_exceeded',
                'Daily batch already processed for ' . $today,
                array('status' => 429)
            );
        }
        
        return true;
    }
    
    /**
     * Handle batch ingestion with security checks
     */
    public static function handle_batch_ingestion($request) {
        global $wpdb;
        
        // Check payload size
        $content_length = $_SERVER['CONTENT_LENGTH'] ?? 0;
        if ($content_length > self::MAX_PAYLOAD_SIZE) {
            self::log_api_request($request, 'payload_too_large', 413);
            return ResponseHandler::error(
                'Payload too large. Maximum size is 5MB.',
                413
            );
        }
        
        // Get JSON data
        $batch_data = $request->get_json_params();
        $test_mode = $request->get_param('test_mode');
        
        // Log the request
        self::log_api_request($request, 'batch_ingestion_attempt');
        
        // Check batch size
        if (is_array($batch_data) && count($batch_data) > self::MAX_LEADS_PER_BATCH) {
            self::log_api_request($request, 'batch_too_large', 400);
            return ResponseHandler::error(
                'Too many leads in batch. Maximum is ' . self::MAX_LEADS_PER_BATCH,
                400
            );
        }
        
        // Validate batch structure
        $validation_errors = self::validate_batch_structure($batch_data);
        if (!empty($validation_errors)) {
            self::log_api_request($request, 'validation_failed', 400);
            return ResponseHandler::error(
                'Invalid batch data structure',
                400,
                array('validation_errors' => $validation_errors)
            );
        }
        
        // Sanitize data
        $batch_data = self::sanitize_batch_data($batch_data);
        
        // Check if it's an array of leads
        if (!is_array($batch_data) || empty($batch_data)) {
            self::log_api_request($request, 'empty_batch', 400);
            return ResponseHandler::error('Batch must be a non-empty array', 400);
        }
        
        // Generate batch ID
        $batch_id = wp_generate_uuid4();
        
        // Check if batch limit is disabled for development
        $batch_limit_disabled = self::is_batch_limit_disabled();
        
        // When batch limit is disabled, add timestamp to make batch_date unique
        $today = $batch_limit_disabled ? date('Y-m-d H:i:s') : date('Y-m-d');
        
        // If test mode, just validate and return
        if ($test_mode) {
            self::log_api_request($request, 'test_mode_success', 200);
            return ResponseHandler::success(array(
                'message'     => 'Test validation successful',
                'batch_id'    => $batch_id,
                'leads_count' => count($batch_data),
                'test_mode'   => true,
            ));
        }
        
        // Create batch record
        $batch_inserted = $wpdb->insert(
            $wpdb->prefix . 'duinav_leads_daily_batches',
            array(
                'batch_date'         => $today,
                'batch_id'           => $batch_id,
                'total_leads'        => count($batch_data),
                'processing_status'  => 'received',
                'received_at'        => current_time('mysql'),
            ),
            array('%s', '%s', '%d', '%s', '%s')
        );
        
        if (!$batch_inserted) {
            self::log_api_request($request, 'database_error', 500);
            error_log('[DUINAV Leads] Database error: ' . $wpdb->last_error);
            return ResponseHandler::error('Failed to create batch record', 500);
        }
        
        // Store raw batch data for processing
        $option_key = 'duinav_leads_batch_' . $batch_id;
        $stored = update_option($option_key, $batch_data, false);
        
        if (!$stored) {
            // Rollback batch record
            $wpdb->delete(
                $wpdb->prefix . 'duinav_leads_daily_batches',
                array('batch_id' => $batch_id)
            );
            
            self::log_api_request($request, 'storage_error', 500);
            return ResponseHandler::error('Failed to store batch data', 500);
        }
        
        // Set daily limit transient (only if limit is enabled)
        if (!$batch_limit_disabled) {
            $transient_key = 'duinav_leads_batch_' . date('Y-m-d');
            set_transient($transient_key, $batch_id, DAY_IN_SECONDS);
        }
        
        // Schedule async processing (10 seconds delay)
        $scheduled = wp_schedule_single_event(
            time() + 10,
            'duinav_process_leads_batch',
            array($batch_id)
        );
        
        if (!$scheduled) {
            error_log('DUINAV Leads: Failed to schedule batch processing for ' . $batch_id);
        }
        
        // Log success with development mode indicator
        $log_message = 'batch_received';
        if ($batch_limit_disabled) {
            $log_message .= ' (dev_mode)';
            error_log('[DUINAV Leads] Batch received in development mode - daily limit bypassed');
        }
        self::log_api_request($request, $log_message, 200);
        
        // Return success response
        $response_data = array(
            'message'          => 'Batch received and queued for processing',
            'batch_id'         => $batch_id,
            'batch_date'       => $today,
            'leads_count'      => count($batch_data),
            'processing_eta'   => '10-30 seconds',
            'status_endpoint'  => rest_url(self::NAMESPACE . '/batch-status/' . $batch_id),
        );
        
        // Add development mode indicator
        if ($batch_limit_disabled) {
            $response_data['development_mode'] = true;
            $response_data['daily_limit_bypassed'] = true;
        }
        
        return ResponseHandler::success($response_data);
    }
    
    /**
     * Sanitize batch data
     */
    private static function sanitize_batch_data($batch_data) {
        if (!is_array($batch_data)) {
            return $batch_data;
        }
        
        foreach ($batch_data as &$lead) {
            if (!is_array($lead)) {
                continue;
            }
            
            // Sanitize each field
            if (isset($lead['Defendant Name'])) {
                $lead['Defendant Name'] = sanitize_text_field($lead['Defendant Name']);
            }
            if (isset($lead['Mailing Address'])) {
                $lead['Mailing Address'] = sanitize_textarea_field($lead['Mailing Address']);
            }
            if (isset($lead['Email Addresses'])) {
                // Sanitize each email
                $emails = explode(';', $lead['Email Addresses']);
                $sanitized_emails = array_map('sanitize_email', array_map('trim', $emails));
                $lead['Email Addresses'] = implode('; ', array_filter($sanitized_emails));
            }
            if (isset($lead['Phone Numbers'])) {
                // Remove any non-phone characters
                $lead['Phone Numbers'] = preg_replace('/[^0-9\s\-\(\)\+\;]/', '', $lead['Phone Numbers']);
            }
        }
        
        return $batch_data;
    }
    
    /**
     * Check if IP is rate limited
     */
    private static function is_rate_limited($ip) {
        $transient_key = 'duinav_api_attempts_' . md5($ip);
        $attempts = get_transient($transient_key) ?: 0;
        
        if ($attempts >= 10) { // 10 attempts per hour
            return true;
        }
        
        set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);
        return false;
    }
    
    /**
     * Log security events
     */
    private static function log_security_event($event_type, $request) {
        $log_data = array(
            'timestamp'  => current_time('mysql'),
            'event_type' => $event_type,
            'ip_address' => self::get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'api_key'    => substr($request->get_header('X-API-Key') ?: 'none', 0, 12) . '...',
        );
        
        // Store in options table (you might want a dedicated table for this)
        $logs = get_option('duinav_security_logs', array());
        array_unshift($logs, $log_data);
        $logs = array_slice($logs, 0, 1000); // Keep last 1000 entries
        update_option('duinav_security_logs', $logs);
        
        // Send alert for critical events
        if (in_array($event_type, array('ip_not_whitelisted', 'rate_limited'))) {
            $admin_email = get_option('admin_email');
            $subject = 'DUINAV Leads API Security Alert: ' . $event_type;
            $message = "Security event detected:\n\n" . print_r($log_data, true);
            
            // Throttle email alerts
            $email_throttle_key = 'duinav_security_email_' . $event_type;
            if (!get_transient($email_throttle_key)) {
                wp_mail($admin_email, $subject, $message);
                set_transient($email_throttle_key, true, HOUR_IN_SECONDS);
            }
        }
    }
    
    /**
     * Health check endpoint
     */
    public static function health_check($request) {
        global $wpdb;
        
        $tables = Migrations::get_table_names();
        $tables_exist = Migrations::tables_exist();
        
        // Get last batch info
        $last_batch = $wpdb->get_row(
            "SELECT batch_date, processing_status, total_leads 
             FROM {$tables['leads_daily_batches']} 
             ORDER BY id DESC LIMIT 1"
        );
        
        // Check if today's batch has been received
        $today = date('Y-m-d');
        $today_batch_id = get_transient('duinav_leads_batch_' . $today);
        
        // Check batch limit setting
        $batch_limit_disabled = self::is_batch_limit_disabled();
        
        return ResponseHandler::success(array(
            'status'           => 'healthy',
            'api_version'      => 'v1',
            'tables_ready'     => $tables_exist,
            'schema_version'   => Migrations::get_current_version(),
            'last_batch'       => $last_batch,
            'todays_batch'     => $today_batch_id ? 'received' : 'pending',
            'batch_limit'      => $batch_limit_disabled ? 'disabled' : 'enabled',
            'server_time'      => current_time('mysql'),
            'timezone'         => wp_timezone_string(),
            'security'         => array(
                'https_required' => (defined('WP_ENV') && WP_ENV === 'production'),
                'ip_whitelist'   => defined('DUINAV_WEBHOOK_IPS'),
            ),
        ));
    }
    
    /**
     * Validate batch structure
     */
    private static function validate_batch_structure($batch_data) {
        $errors = array();
        
        if (!is_array($batch_data)) {
            $errors[] = 'Batch must be an array';
            return $errors;
        }
        
        // Required fields for each lead
        $required_fields = array(
            'Defendant Name',
            'Mailing Address',
            'DOB',
            'Phone Numbers',
            'Email Addresses',
            'State'
        );
        
        foreach ($batch_data as $index => $lead) {
            if (!is_array($lead)) {
                $errors[] = "Lead at index {$index} is not an array";
                continue;
            }
            
            // Check required fields
            foreach ($required_fields as $field) {
                if (!isset($lead[$field])) {
                    $errors[] = "Lead at index {$index} missing required field: {$field}";
                }
            }
            
            // Validate DOB is a year
            if (isset($lead['DOB']) && !empty($lead['DOB'])) {
                if (!preg_match('/^\d{4}$/', $lead['DOB'])) {
                    $errors[] = "Lead at index {$index}: DOB must be a 4-digit year";
                }
            }
            
            // Validate email format
            if (isset($lead['Email Addresses']) && $lead['Email Addresses'] !== 'No email' && $lead['Email Addresses'] !== 'nan') {
                $emails = explode(';', $lead['Email Addresses']);
                foreach ($emails as $email) {
                    $email = trim($email);
                    if ($email && !is_email($email)) {
                        $errors[] = "Lead at index {$index}: Invalid email format: {$email}";
                    }
                }
            }
        }
        
        // Limit error messages to prevent response bloat
        if (count($errors) > 10) {
            $error_count = count($errors);
            $errors = array_slice($errors, 0, 10);
            $errors[] = "... and " . ($error_count - 10) . " more errors";
        }
        
        return $errors;
    }
    
    /**
     * Log API request
     */
    private static function log_api_request($request, $action, $response_code = null) {
        global $wpdb;
        
        $api_key = $request->get_header('X-API-Key');
        $masked_key = $api_key ? substr($api_key, 0, 8) . '...' : 'none';
        
        $wpdb->insert(
            $wpdb->prefix . 'duinav_leads_api_logs',
            array(
                'batch_date'       => date('Y-m-d'),
                'api_key_used'     => $masked_key,
                'request_ip'       => self::get_client_ip(),
                'response_code'    => $response_code,
                'response_message' => $action,
                'created_at'       => current_time('mysql'),
            ),
            array('%s', '%s', '%s', '%d', '%s', '%s')
        );
    }
    
    /**
     * Get client IP address (secure version)
     */
    private static function get_client_ip() {
        // Only use REMOTE_ADDR by default for security
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        
        // Only check forwarded headers if explicitly trusted
        if (defined('DUINAV_TRUST_PROXY') && DUINAV_TRUST_PROXY) {
            $ip_keys = array('HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR');
            
            foreach ($ip_keys as $key) {
                if (!empty($_SERVER[$key])) {
                    $forwarded_ip = $_SERVER[$key];
                    if (strpos($forwarded_ip, ',') !== false) {
                        $forwarded_ip = explode(',', $forwarded_ip)[0];
                    }
                    $forwarded_ip = trim($forwarded_ip);
                    
                    // Validate IP format
                    if (filter_var($forwarded_ip, FILTER_VALIDATE_IP)) {
                        return $forwarded_ip;
                    }
                }
            }
        }
        
        return $ip;
    }
}