<?php
/**
 * WP-CLI Commands for DUINAV Leads Dashboard
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\CLI;

use DUINAV\LeadsDashboard\Database\Migrations;

class Commands {
    
    /**
     * Create database tables
     * 
     * ## EXAMPLES
     *     wp duinav-leads create-tables
     */
    public function create_tables($args, $assoc_args) {
        \WP_CLI::line('Creating DUINAV Leads tables...');
        
        if (Migrations::tables_exist() && !Migrations::needs_migration()) {
            \WP_CLI::warning('Tables already exist and are up to date.');
            return;
        }
        
        $result = Migrations::create_tables();
        
        if ($result) {
            \WP_CLI::success('Tables created successfully!');
        } else {
            \WP_CLI::error('Failed to create tables.');
        }
    }
    
    /**
     * Drop database tables
     * 
     * ## OPTIONS
     * [--yes]
     * : Skip confirmation prompt
     * 
     * ## EXAMPLES
     *     wp duinav-leads drop-tables --yes
     */
    public function drop_tables($args, $assoc_args) {
        if (empty($assoc_args['yes'])) {
            \WP_CLI::confirm('Are you sure you want to drop all DUINAV Leads tables? This will delete all data!');
        }
        
        \WP_CLI::line('Dropping DUINAV Leads tables...');
        Migrations::drop_tables();
        \WP_CLI::success('Tables dropped.');
    }
    
    /**
     * Check table status
     * 
     * ## EXAMPLES
     *     wp duinav-leads status
     */
    public function status($args, $assoc_args) {
        $tables = Migrations::get_table_names();
        $all_exist = true;
        
        \WP_CLI::line('DUINAV Leads Table Status:');
        \WP_CLI::line('');
        
        foreach ($tables as $key => $table_name) {
            global $wpdb;
            $exists = $wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name));
            $status = $exists ? \WP_CLI::colorize('%G✓ Exists%n') : \WP_CLI::colorize('%R✗ Missing%n');
            
            \WP_CLI::line(sprintf('%-25s %s', $key . ':', $status));
            
            if (!$exists) {
                $all_exist = false;
            }
        }
        
        \WP_CLI::line('');
        \WP_CLI::line('Schema Version: ' . Migrations::get_current_version());
        \WP_CLI::line('Required Version: ' . Migrations::SCHEMA_VERSION);
        
        if (Migrations::needs_migration()) {
            \WP_CLI::warning('Migration required!');
        }
    }
    
    /**
     * Show migration logs
     * 
     * ## EXAMPLES
     *     wp duinav-leads logs
     */
    public function logs($args, $assoc_args) {
        $logs = Migrations::get_migration_logs();
        
        if (empty($logs)) {
            \WP_CLI::line('No migration logs found.');
            return;
        }
        
        $formatted_logs = array();
        foreach ($logs as $log) {
            $formatted_logs[] = array(
                'Timestamp' => $log['timestamp'],
                'Type'      => $log['type'],
                'Message'   => $log['message'],
                'Version'   => $log['version']
            );
        }
        
        \WP_CLI\Utils\format_items('table', $formatted_logs, array('Timestamp', 'Type', 'Message', 'Version'));
    }
    
    /**
     * Generate a new API key
     * 
     * ## OPTIONS
     * [--name=<name>]
     * : Name for the API key
     * default: 'API Key'
     * 
     * [--ips=<ips>]
     * : Comma-separated list of allowed IPs
     * 
     * ## EXAMPLES
     *     wp duinav-leads generate-api-key --name="Whitepages Scraper"
     *     wp duinav-leads generate-api-key --name="Test Key" --ips="192.168.1.1,10.0.0.1"
     */
    public function generate_api_key($args, $assoc_args) {
        $name = $assoc_args['name'] ?? 'API Key';
        $ips = array();
        
        if (!empty($assoc_args['ips'])) {
            $ips = array_map('trim', explode(',', $assoc_args['ips']));
        }
        
        $api_key = \DUINAV\LeadsDashboard\Api\ApiKeyValidator::generate_api_key($name, $ips);
        
        \WP_CLI::success("API key generated: {$api_key}");
        \WP_CLI::line("Name: {$name}");
        
        if (!empty($ips)) {
            \WP_CLI::line("Allowed IPs: " . implode(', ', $ips));
        }
        
        \WP_CLI::warning("Store this key securely. It won't be shown again in full.");
    }
    
    /**
     * List all API keys
     * 
     * ## EXAMPLES
     *     wp duinav-leads list-api-keys
     */
    public function list_api_keys($args, $assoc_args) {
        $keys = \DUINAV\LeadsDashboard\Api\ApiKeyValidator::list_api_keys();
        
        if (empty($keys)) {
            \WP_CLI::line('No API keys found.');
            return;
        }
        
        \WP_CLI\Utils\format_items('table', $keys, array(
            'name',
            'key_preview',
            'active',
            'created_at',
            'last_used',
        ));
    }
    
    /**
     * Revoke an API key
     * 
     * ## OPTIONS
     * <key>
     * : The full API key to revoke
     * 
     * ## EXAMPLES
     *     wp duinav-leads revoke-api-key duinav_abc123...
     */
    public function revoke_api_key($args, $assoc_args) {
        if (empty($args[0])) {
            \WP_CLI::error('Please provide the API key to revoke.');
        }
        
        $key = $args[0];
        $revoked = \DUINAV\LeadsDashboard\Api\ApiKeyValidator::revoke_api_key($key);
        
        if ($revoked) {
            \WP_CLI::success('API key revoked successfully.');
        } else {
            \WP_CLI::error('API key not found.');
        }
    }
}