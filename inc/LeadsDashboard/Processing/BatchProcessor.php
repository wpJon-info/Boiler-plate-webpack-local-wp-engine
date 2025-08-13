<?php
/**
 * Batch Processor for DUINAV Leads
 * 
 * Handles asynchronous processing of lead batches via WordPress cron
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Processing;

class BatchProcessor {
    
    /**
     * Initialize the batch processor
     */
    public static function init() {
        // Register the cron hook
        add_action('duinav_process_leads_batch', array(__CLASS__, 'process_batch'), 10, 1);
        
        // Add admin action for manual processing (useful for testing)
        add_action('admin_post_duinav_process_batch_manually', array(__CLASS__, 'manual_process_trigger'));
    }
    
    /**
     * Main batch processing method
     * 
     * @param string $batch_id The UUID of the batch to process
     */
    public static function process_batch($batch_id) {
        global $wpdb;
        
        // Log the start
        error_log(sprintf('[DUINAV Leads] Starting batch processing for ID: %s', $batch_id));
        
        // Validate batch ID
        if (empty($batch_id) || !wp_is_uuid($batch_id)) {
            error_log('[DUINAV Leads] Invalid batch ID provided');
            return;
        }
        
        // Get batch record from database
        $batch = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}duinav_leads_daily_batches WHERE batch_id = %s",
            $batch_id
        ));
        
        if (!$batch) {
            error_log(sprintf('[DUINAV Leads] Batch not found in database: %s', $batch_id));
            return;
        }
        
        // Check if already processed
        if ($batch->processing_status === 'completed') {
            error_log(sprintf('[DUINAV Leads] Batch already completed: %s', $batch_id));
            return;
        }
        
        // Check if already processing (prevent double processing)
        if ($batch->processing_status === 'processing') {
            $started_at = strtotime($batch->processing_started_at);
            $timeout = 30 * MINUTE_IN_SECONDS; // 30 minute timeout
            
            if ((time() - $started_at) < $timeout) {
                error_log(sprintf('[DUINAV Leads] Batch still processing: %s', $batch_id));
                return;
            }
            
            // If timeout exceeded, continue processing
            error_log(sprintf('[DUINAV Leads] Batch processing timeout exceeded, retrying: %s', $batch_id));
        }
        
        // Update status to processing
        $wpdb->update(
            $wpdb->prefix . 'duinav_leads_daily_batches',
            array(
                'processing_status' => 'processing',
                'processing_started_at' => current_time('mysql')
            ),
            array('batch_id' => $batch_id),
            array('%s', '%s'),
            array('%s')
        );
        
        // Get batch data from options
        $option_key = 'duinav_leads_batch_' . $batch_id;
        $batch_data = get_option($option_key);
        
        if (empty($batch_data) || !is_array($batch_data)) {
            self::mark_batch_failed($batch_id, 'Batch data not found or invalid');
            return;
        }
        
        error_log(sprintf('[DUINAV Leads] Found %d leads to process', count($batch_data)));
        
        // Initialize counters
        $processed = 0;
        $failed = 0;
        $errors = array();
        $start_time = microtime(true);
        
        try {
            // Process each lead
            foreach ($batch_data as $index => $lead_data) {
                try {
                    // Parse the lead data
                    $parsed_lead = WhitepagesParser::parse_lead($lead_data);
                    
                    if (!$parsed_lead) {
                        throw new \Exception('Failed to parse lead data');
                    }
                    
                    // Validate the parsed data
                    if (!WhitepagesParser::validate_lead($parsed_lead)) {
                        throw new \Exception('Lead data validation failed');
                    }
                    
                    // Add batch reference
                    $parsed_lead['batch_id'] = $batch_id;
                    $parsed_lead['batch_date'] = $batch->batch_date;
                    
                    // Check for duplicates
                    $existing_lead = self::check_duplicate($parsed_lead);
                    
                    if ($existing_lead) {
                        // Update existing lead
                        self::update_existing_lead($existing_lead->id, $parsed_lead);
                        error_log(sprintf('[DUINAV Leads] Updated existing lead: %s', 
                            $parsed_lead['full_name']
                        ));
                    } else {
                        // Insert new lead
                        self::insert_new_lead($parsed_lead);
                        error_log(sprintf('[DUINAV Leads] Inserted new lead: %s', 
                            $parsed_lead['full_name']
                        ));
                    }
                    
                    $processed++;
                    
                } catch (\Exception $e) {
                    $failed++;
                    $error_msg = sprintf('Lead %d (%s): %s', 
                        $index + 1, 
                        $lead_data['Defendant Name'] ?? 'Unknown',
                        $e->getMessage()
                    );
                    $errors[] = $error_msg;
                    error_log('[DUINAV Leads] ' . $error_msg);
                }
                
                // Prevent timeout on large batches
                if (($index + 1) % 50 === 0) {
                    // Every 50 leads, check if we're approaching timeout
                    if ((microtime(true) - $start_time) > 20) {
                        error_log('[DUINAV Leads] Approaching timeout, scheduling continuation...');
                        // Schedule continuation
                        wp_schedule_single_event(time() + 5, 'duinav_process_leads_batch', array($batch_id));
                        return;
                    }
                }
            }
            
            // Calculate processing time
            $processing_time = microtime(true) - $start_time;
            
            // Mark batch as completed
            self::complete_batch_processing($batch_id, $processed, $failed, $errors, $processing_time);
            
            // Send notification email
            self::send_completion_email($batch_id, $processed, $failed, $errors);
            
        } catch (\Exception $e) {
            error_log(sprintf('[DUINAV Leads] Batch processing error: %s', $e->getMessage()));
            self::mark_batch_failed($batch_id, $e->getMessage());
        }
    }
    
    /**
     * Check for duplicate lead
     */
    private static function check_duplicate($parsed_lead) {
        global $wpdb;
        
        // Map to actual column names for duplicate check
        $defendant_name = $parsed_lead['full_name'];
        $state = $parsed_lead['state'];
        $dob_year = $parsed_lead['dob_year'];
        
        // Check by name and state (fuzzy match)
        $existing = $wpdb->get_row($wpdb->prepare(
            "SELECT id, defendant_name FROM {$wpdb->prefix}duinav_leads_data 
             WHERE defendant_name = %s AND state = %s AND dob_year = %s
             LIMIT 1",
            $defendant_name,
            $state,
            $dob_year
        ));
        
        return $existing;
    }
    
    /**
     * Convert phone/email string to JSON array format
     */
    private static function convert_to_json_array($data_string) {
        if (empty($data_string)) {
            return json_encode([]);
        }
        
        // Split by semicolon and clean up
        $items = array_map('trim', explode(';', $data_string));
        $items = array_filter($items); // Remove empty values
        
        return json_encode(array_values($items));
    }
    
    /**
     * Insert new lead
     */
    private static function insert_new_lead($lead_data) {
        global $wpdb;
        
        // Convert phone numbers and emails to JSON format
        $phone_json = self::convert_to_json_array($lead_data['all_phones']);
        $email_json = self::convert_to_json_array($lead_data['all_emails']);
        
        // Map the parsed data to your actual database columns
        $db_data = array(
            'defendant_name' => $lead_data['full_name'],
            'first_name' => $lead_data['first_name'],
            'middle_name' => $lead_data['middle_name'],
            'last_name' => $lead_data['last_name'],
            'mailing_address' => $lead_data['full_address'],
            'street_address' => $lead_data['street_address'],
            'city' => $lead_data['city'],
            'state' => $lead_data['state'],
            'state_abbr' => strlen($lead_data['state']) > 2 ? 'FL' : $lead_data['state'], // Default to FL for full state names
            'zip_code' => $lead_data['zip_code'],
            'dob_year' => !empty($lead_data['dob_year']) ? intval($lead_data['dob_year']) : null,
            'phone_numbers' => $phone_json,
            'email_addresses' => $email_json,
            'primary_phone' => $lead_data['primary_phone'],
            'primary_email' => $lead_data['primary_email'],
            'source' => $lead_data['source'],
            'batch_date' => date('Y-m-d', strtotime($lead_data['batch_date'])), // Ensure date format
            'import_batch_id' => $lead_data['batch_id'],
            'raw_json' => $lead_data['raw_data'],
            'status' => 'new',
            'created_at' => $lead_data['created_at'],
            'updated_at' => $lead_data['updated_at']
        );
        
        $result = $wpdb->insert(
            $wpdb->prefix . 'duinav_leads_data',
            $db_data
        );
        
        if ($result === false) {
            throw new \Exception('Database insert failed: ' . $wpdb->last_error);
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Update existing lead
     */
    private static function update_existing_lead($lead_id, $lead_data) {
        global $wpdb;
        
        // Convert phone numbers and emails to JSON format
        $phone_json = self::convert_to_json_array($lead_data['all_phones']);
        $email_json = self::convert_to_json_array($lead_data['all_emails']);
        
        // Map the parsed data to your actual database columns
        $db_data = array(
            'defendant_name' => $lead_data['full_name'],
            'first_name' => $lead_data['first_name'],
            'middle_name' => $lead_data['middle_name'],
            'last_name' => $lead_data['last_name'],
            'mailing_address' => $lead_data['full_address'],
            'street_address' => $lead_data['street_address'],
            'city' => $lead_data['city'],
            'state' => $lead_data['state'],
            'state_abbr' => strlen($lead_data['state']) > 2 ? 'FL' : $lead_data['state'],
            'zip_code' => $lead_data['zip_code'],
            'dob_year' => !empty($lead_data['dob_year']) ? intval($lead_data['dob_year']) : null,
            'phone_numbers' => $phone_json,
            'email_addresses' => $email_json,
            'primary_phone' => $lead_data['primary_phone'],
            'primary_email' => $lead_data['primary_email'],
            'source' => $lead_data['source'],
            'batch_date' => date('Y-m-d', strtotime($lead_data['batch_date'])),
            'import_batch_id' => $lead_data['batch_id'],
            'raw_json' => $lead_data['raw_data'],
            'updated_at' => $lead_data['updated_at']
        );
        
        $result = $wpdb->update(
            $wpdb->prefix . 'duinav_leads_data',
            $db_data,
            array('id' => $lead_id)
        );
        
        if ($result === false) {
            throw new \Exception('Database update failed: ' . $wpdb->last_error);
        }
    }
    
    /**
     * Send completion email
     */
    private static function send_completion_email($batch_id, $processed, $failed, $errors) {
        $email_config = get_option('duinav_leads_email_config', array());
        
        if (empty($email_config['notification_email'])) {
            return;
        }
        
        $subject = sprintf('[DUINAV Leads] Batch %s Processing Complete', substr($batch_id, 0, 8));
        
        $message = sprintf(
            "Batch processing completed for %s\n\n" .
            "Results:\n" .
            "- Total Processed: %d\n" .
            "- Successful: %d\n" .
            "- Failed: %d\n\n",
            date('Y-m-d'),
            $processed + $failed,
            $processed,
            $failed
        );
        
        if (!empty($errors)) {
            $message .= "Errors:\n";
            foreach (array_slice($errors, 0, 10) as $error) {
                $message .= "- " . $error . "\n";
            }
            if (count($errors) > 10) {
                $message .= sprintf("... and %d more errors\n", count($errors) - 10);
            }
        }
        
        $message .= "\nView details at: " . admin_url('tools.php?page=duinav-leads-api-keys');
        
        wp_mail($email_config['notification_email'], $subject, $message);
    }
    
    /**
     * Mark batch as completed
     */
    private static function complete_batch_processing($batch_id, $processed, $failed, $errors, $processing_time) {
        global $wpdb;
        
        $wpdb->update(
            $wpdb->prefix . 'duinav_leads_daily_batches',
            array(
                'processing_status' => 'completed',
                'processing_completed_at' => current_time('mysql'),
                'processed_leads' => $processed,
                'failed_leads' => $failed,
                'processing_time_seconds' => round($processing_time, 2),
                'error_log' => !empty($errors) ? json_encode($errors) : null
            ),
            array('batch_id' => $batch_id),
            array('%s', '%s', '%d', '%d', '%f', '%s'),
            array('%s')
        );
        
        // Clean up the option
        delete_option('duinav_leads_batch_' . $batch_id);
        
        error_log(sprintf(
            '[DUINAV Leads] Batch completed: %s (Processed: %d, Failed: %d, Time: %.2fs)',
            $batch_id,
            $processed,
            $failed,
            $processing_time
        ));
    }
    
    /**
     * Mark batch as failed
     */
    private static function mark_batch_failed($batch_id, $error_message) {
        global $wpdb;
        
        $wpdb->update(
            $wpdb->prefix . 'duinav_leads_daily_batches',
            array(
                'processing_status' => 'failed',
                'processing_completed_at' => current_time('mysql'),
                'error_log' => json_encode(array('fatal_error' => $error_message))
            ),
            array('batch_id' => $batch_id),
            array('%s', '%s', '%s'),
            array('%s')
        );
        
        error_log(sprintf('[DUINAV Leads] Batch failed: %s - %s', $batch_id, $error_message));
        
        // Send failure notification
        $email_config = get_option('duinav_leads_email_config', array());
        if (!empty($email_config['notification_email'])) {
            wp_mail(
                $email_config['notification_email'],
                '[DUINAV Leads] Batch Processing Failed',
                sprintf("Batch %s failed to process.\n\nError: %s", $batch_id, $error_message)
            );
        }
    }
    
    /**
     * Manual trigger for testing
     */
    public static function manual_process_trigger() {
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        $batch_id = $_GET['batch_id'] ?? '';
        
        if (empty($batch_id) || !wp_verify_nonce($_GET['_wpnonce'], 'process_batch_' . $batch_id)) {
            wp_die('Invalid request');
        }
        
        // Trigger processing
        self::process_batch($batch_id);
        
        // Redirect back with message
        wp_redirect(add_query_arg(
            array('page' => 'duinav-leads-api-keys', 'batch_processed' => 1),
            admin_url('tools.php')
        ));
        exit;
    }
    
    /**
     * Check if batch processing is supported
     */
    public static function is_processing_supported() {
        // Check if WP Cron is disabled
        if (defined('DISABLE_WP_CRON') && DISABLE_WP_CRON) {
            // Could still work with external cron
            return true;
        }
        
        return true;
    }
    
    /**
     * Get processing statistics
     */
    public static function get_processing_stats() {
        global $wpdb;
        
        $stats = $wpdb->get_row("
            SELECT 
                COUNT(*) as total_batches,
                SUM(CASE WHEN processing_status = 'completed' THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN processing_status = 'failed' THEN 1 ELSE 0 END) as failed,
                SUM(CASE WHEN processing_status = 'processing' THEN 1 ELSE 0 END) as processing,
                SUM(processed_leads) as total_processed,
                SUM(failed_leads) as total_failed,
                AVG(processing_time_seconds) as avg_processing_time
            FROM {$wpdb->prefix}duinav_leads_daily_batches
        ");
        
        return $stats;
    }
}