<?php
/**
 * DUINAV Leads Dashboard Database Migrations
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Database;

class Migrations {
    
    /**
     * Table version for tracking schema changes
     */
    const SCHEMA_VERSION = '1.0.0';
    
    /**
     * Get table names with proper prefix
     */
    public static function get_table_names() {
        global $wpdb;
        
        return array(
            'leads_data'         => $wpdb->prefix . 'duinav_leads_data',
            'leads_daily_batches' => $wpdb->prefix . 'duinav_leads_daily_batches',
            'leads_api_logs'     => $wpdb->prefix . 'duinav_leads_api_logs',
        );
    }
    
    /**
     * Check if all required tables exist
     */
    public static function tables_exist() {
        global $wpdb;
        $tables = self::get_table_names();
        
        foreach ($tables as $table) {
            $query = $wpdb->prepare("SHOW TABLES LIKE %s", $table);
            if (!$wpdb->get_var($query)) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Create all required tables
     */
    public static function create_tables() {
        global $wpdb;
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        $charset_collate = $wpdb->get_charset_collate();
        $tables = self::get_table_names();
        
        // Create wp_duinav_leads_data table
        $sql_leads_data = "CREATE TABLE {$tables['leads_data']} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            defendant_name VARCHAR(255) NOT NULL,
            first_name VARCHAR(100),
            last_name VARCHAR(100),
            mailing_address TEXT,
            street_address VARCHAR(255),
            city VARCHAR(100),
            state VARCHAR(50),
            state_abbr VARCHAR(2),
            zip_code VARCHAR(10),
            dob_year INT(4),
            phone_numbers JSON,
            email_addresses JSON,
            primary_phone VARCHAR(50),
            primary_email VARCHAR(255),
            source VARCHAR(100) DEFAULT 'whitepages',
            batch_date DATE,
            import_batch_id VARCHAR(36),
            raw_json JSON,
            status ENUM('new', 'contacted', 'qualified', 'converted', 'lost') DEFAULT 'new',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_batch_date (batch_date),
            INDEX idx_defendant_name (defendant_name),
            INDEX idx_primary_email (primary_email),
            INDEX idx_status (status),
            INDEX idx_import_batch (import_batch_id)
        ) $charset_collate;";
        
        // Create wp_duinav_leads_daily_batches table
        $sql_daily_batches = "CREATE TABLE {$tables['leads_daily_batches']} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            batch_date DATE,
            batch_id VARCHAR(36),
            received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            total_leads INT(11),
            processed_leads INT(11) DEFAULT 0,
            failed_leads INT(11) DEFAULT 0,
            processing_status ENUM('received', 'processing', 'completed', 'failed') DEFAULT 'received',
            processing_started_at TIMESTAMP NULL,
            processing_completed_at TIMESTAMP NULL,
            processing_time_seconds FLOAT,
            error_log JSON,
            notification_sent BOOLEAN DEFAULT FALSE,
            PRIMARY KEY (id),
            UNIQUE KEY unique_batch_date (batch_date),
            UNIQUE KEY unique_batch_id (batch_id),
            INDEX idx_processing_status (processing_status)
        ) $charset_collate;";
        
        // Create wp_duinav_leads_api_logs table
        $sql_api_logs = "CREATE TABLE {$tables['leads_api_logs']} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            batch_date DATE,
            api_key_used VARCHAR(255),
            request_ip VARCHAR(45),
            response_code INT(11),
            response_message TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            INDEX idx_batch_date (batch_date),
            INDEX idx_created_at (created_at)
        ) $charset_collate;";
        
        // Execute table creation
        dbDelta($sql_leads_data);
        dbDelta($sql_daily_batches);
        dbDelta($sql_api_logs);
        
        // Update schema version
        update_option('duinav_leads_schema_version', self::SCHEMA_VERSION);
        
        // Log the creation
        self::log_migration('Tables created successfully', 'success');
        
        return true;
    }
    
    /**
     * Drop all tables (use with caution!)
     */
    public static function drop_tables() {
        global $wpdb;
        $tables = self::get_table_names();
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS {$table}");
        }
        
        delete_option('duinav_leads_schema_version');
        self::log_migration('Tables dropped', 'warning');
    }
    
    /**
     * Get current schema version
     */
    public static function get_current_version() {
        return get_option('duinav_leads_schema_version', '0.0.0');
    }
    
    /**
     * Check if migration is needed
     */
    public static function needs_migration() {
        return version_compare(self::get_current_version(), self::SCHEMA_VERSION, '<');
    }
    
    /**
     * Log migration events
     */
    private static function log_migration($message, $type = 'info') {
        $log_entry = array(
            'timestamp' => current_time('mysql'),
            'message'   => $message,
            'type'      => $type,
            'version'   => self::SCHEMA_VERSION
        );
        
        $logs = get_option('duinav_leads_migration_logs', array());
        $logs[] = $log_entry;
        
        // Keep only last 50 logs
        if (count($logs) > 50) {
            $logs = array_slice($logs, -50);
        }
        
        update_option('duinav_leads_migration_logs', $logs);
    }
    
    /**
     * Get migration logs
     */
    public static function get_migration_logs() {
        return get_option('duinav_leads_migration_logs', array());
    }
}