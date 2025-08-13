<?php
/**
 * Security Monitoring for Leads Dashboard
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Security;

class SecurityMonitor {
    
    /**
     * Initialize security monitoring
     */
    public static function init() {
        // Add admin page for security logs
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
        
        // Schedule cleanup of old logs
        if (!wp_next_scheduled('duinav_cleanup_security_logs')) {
            wp_schedule_event(time(), 'daily', 'duinav_cleanup_security_logs');
        }
        add_action('duinav_cleanup_security_logs', array(__CLASS__, 'cleanup_old_logs'));
        
        // Add dashboard widget
        add_action('wp_dashboard_setup', array(__CLASS__, 'add_dashboard_widget'));
    }
    
    /**
     * Add admin menu for security logs
     */
    public static function add_admin_menu() {
        add_submenu_page(
            'tools.php',
            'Leads API Security Logs',
            'Leads Security',
            'manage_options',
            'duinav-security-logs',
            array(__CLASS__, 'render_security_page')
        );
    }
    
    /**
     * Add dashboard widget
     */
    public static function add_dashboard_widget() {
        if (current_user_can('manage_options')) {
            wp_add_dashboard_widget(
                'duinav_leads_security',
                'Leads API Security Status',
                array(__CLASS__, 'render_dashboard_widget')
            );
        }
    }
    
    /**
     * Render dashboard widget
     */
    public static function render_dashboard_widget() {
        global $wpdb;
        
        // Get today's stats
        $today = date('Y-m-d');
        $table_name = $wpdb->prefix . 'duinav_leads_api_logs';
        
        $today_requests = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} WHERE batch_date = %s",
            $today
        ));
        
        $failed_requests = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} 
             WHERE batch_date = %s AND response_code >= 400",
            $today
        ));
        
        $security_logs = get_option('duinav_security_logs', array());
        $recent_alerts = array_slice($security_logs, 0, 5);
        
        ?>
        <div class="duinav-security-widget">
            <p>
                <strong>Today's API Activity:</strong><br>
                Total Requests: <?php echo intval($today_requests); ?><br>
                Failed Requests: <?php echo intval($failed_requests); ?>
            </p>
            
            <?php if (!empty($recent_alerts)): ?>
                <p><strong>Recent Security Events:</strong></p>
                <ul style="margin-left: 20px;">
                    <?php foreach ($recent_alerts as $alert): ?>
                        <li>
                            <?php echo esc_html($alert['event_type']); ?> - 
                            <?php echo esc_html($alert['timestamp']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p style="color: green;">✓ No recent security events</p>
            <?php endif; ?>
            
            <p>
                <a href="<?php echo admin_url('tools.php?page=duinav-security-logs'); ?>" 
                   class="button button-secondary">View All Logs</a>
            </p>
        </div>
        <?php
    }
    
    /**
     * Render security logs page
     */
    public static function render_security_page() {
        global $wpdb;
        
        // Get logs
        $security_logs = get_option('duinav_security_logs', array());
        $api_logs_table = $wpdb->prefix . 'duinav_leads_api_logs';
        
        // Get recent API logs
        $recent_api_logs = $wpdb->get_results(
            "SELECT * FROM {$api_logs_table} 
             ORDER BY created_at DESC 
             LIMIT 100"
        );
        
        ?>
        <div class="wrap">
            <h1>Leads API Security Logs</h1>
            
            <div class="card">
                <h2>Security Configuration</h2>
                <table class="form-table">
                    <tr>
                        <th>HTTPS Required</th>
                        <td><?php echo (defined('WP_ENV') && WP_ENV === 'production') ? '✓ Yes' : '✗ No (Development Mode)'; ?></td>
                    </tr>
                    <tr>
                        <th>IP Whitelist</th>
                        <td>
                            <?php 
                            if (defined('DUINAV_WEBHOOK_IPS') && is_array(DUINAV_WEBHOOK_IPS)) {
                                echo '✓ Enabled: ' . esc_html(implode(', ', DUINAV_WEBHOOK_IPS));
                            } else {
                                echo '✗ Disabled (All IPs allowed)';
                            }
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Proxy Trust</th>
                        <td><?php echo defined('DUINAV_TRUST_PROXY') && DUINAV_TRUST_PROXY ? '✓ Enabled' : '✗ Disabled'; ?></td>
                    </tr>
                </table>
            </div>
            
            <?php if (!empty($security_logs)): ?>
                <div class="card">
                    <h2>Security Events</h2>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Event Type</th>
                                <th>IP Address</th>
                                <th>API Key</th>
                                <th>User Agent</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($security_logs, 0, 50) as $log): ?>
                                <tr>
                                    <td><?php echo esc_html($log['timestamp']); ?></td>
                                    <td>
                                        <span style="color: <?php echo self::get_event_color($log['event_type']); ?>">
                                            <?php echo esc_html($log['event_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo esc_html($log['ip_address']); ?></td>
                                    <td><code><?php echo esc_html($log['api_key']); ?></code></td>
                                    <td><?php echo esc_html(substr($log['user_agent'], 0, 50)); ?>...</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <h2>Recent API Requests</h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>IP Address</th>
                            <th>API Key</th>
                            <th>Action</th>
                            <th>Response Code</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_api_logs as $log): ?>
                            <tr>
                                <td><?php echo esc_html($log->created_at); ?></td>
                                <td><?php echo esc_html($log->request_ip); ?></td>
                                <td><code><?php echo esc_html($log->api_key_used); ?></code></td>
                                <td><?php echo esc_html($log->response_message); ?></td>
                                <td>
                                    <span style="color: <?php echo $log->response_code < 400 ? 'green' : 'red'; ?>">
                                        <?php echo esc_html($log->response_code ?: 'N/A'); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
    
    /**
     * Get color for event type
     */
    private static function get_event_color($event_type) {
        $colors = array(
            'https_required'     => '#ff9800',
            'ip_not_whitelisted' => '#f44336',
            'rate_limited'       => '#ff5722',
            'invalid_api_key'    => '#e91e63',
        );
        
        return $colors[$event_type] ?? '#9e9e9e';
    }
    
    /**
     * Cleanup old logs
     */
    public static function cleanup_old_logs() {
        global $wpdb;
        
        // Clean up API logs older than 30 days
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}duinav_leads_api_logs 
             WHERE created_at < %s",
            date('Y-m-d H:i:s', strtotime('-30 days'))
        ));
        
        // Trim security logs to last 1000 entries
        $logs = get_option('duinav_security_logs', array());
        if (count($logs) > 1000) {
            $logs = array_slice($logs, 0, 1000);
            update_option('duinav_security_logs', $logs);
        }
    }
}
