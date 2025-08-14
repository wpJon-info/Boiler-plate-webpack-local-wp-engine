<?php
/**
 * Admin Interface for API Key Management - DEBUG VERSION
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Admin;

use DUINAV\LeadsDashboard\Api\ApiKeyValidator;

class ApiKeyManager {
    
    /**
     * Initialize admin interface
     */
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_admin_menu'));
        add_action('admin_post_duinav_generate_api_key', array(__CLASS__, 'handle_generate_key'));
        add_action('admin_post_duinav_revoke_api_key', array(__CLASS__, 'handle_revoke_key'));
        add_action('admin_post_duinav_delete_api_key', array(__CLASS__, 'handle_delete_key'));
        add_action('admin_post_duinav_update_leads_settings', array(__CLASS__, 'handle_update_settings'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_styles'));
        
        // Debug action to clear all keys
        add_action('admin_post_duinav_clear_all_keys', array(__CLASS__, 'handle_clear_all_keys'));
    }
    
    /**
     * Add admin menu page
     */
    public static function add_admin_menu() {
        add_submenu_page(
            'tools.php',
            'DUINAV Leads API Keys',
            'Leads API Keys',
            'manage_options',
            'duinav-leads-api-keys',
            array(__CLASS__, 'render_admin_page')
        );
    }
    
    /**
     * Render admin page
     */
    public static function render_admin_page() {
        // Check if we just generated a key
        $new_key = get_transient('duinav_new_api_key_' . get_current_user_id());
        if ($new_key) {
            delete_transient('duinav_new_api_key_' . get_current_user_id());
        }
        
        // Check for messages
        if (isset($_GET['settings_updated'])) {
            echo '<div class="notice notice-success is-dismissible"><p>Settings updated successfully.</p></div>';
        }
        if (isset($_GET['key_deleted'])) {
            echo '<div class="notice notice-success is-dismissible"><p>API key deleted successfully.</p></div>';
        }
        if (isset($_GET['all_keys_cleared'])) {
            echo '<div class="notice notice-success is-dismissible"><p>All API keys have been cleared!</p></div>';
        }
        
        $api_keys = ApiKeyValidator::list_api_keys();
        $settings = get_option('duinav_leads_settings', array());
        $batch_limit_disabled = isset($settings['disable_batch_limit']) && $settings['disable_batch_limit'];
        $auto_cron_enabled = isset($settings['auto_trigger_cron']) && $settings['auto_trigger_cron'];
        ?>
        <div class="wrap">
            <h1>DUINAV Leads API Keys</h1>
            
            <!-- DEBUG SECTION -->
            <?php if (current_user_can('manage_options')): ?>
            <div class="notice notice-warning">
                <h3>🔍 DEBUG INFORMATION</h3>
                
                <?php
                global $wpdb;
                
                // Check option directly
                $raw_option = get_option('duinav_api_keys', 'OPTION_NOT_FOUND');
                echo '<p><strong>get_option("duinav_api_keys") returns:</strong></p>';
                echo '<pre style="background: #f0f0f0; padding: 10px; overflow: auto;">';
                var_dump($raw_option);
                echo '</pre>';
                
                // Check database directly
                $db_check = $wpdb->get_results("
                    SELECT option_name, LENGTH(option_value) as value_length 
                    FROM {$wpdb->options} 
                    WHERE option_name LIKE '%api_key%' 
                    OR option_name LIKE '%duinav%key%'
                ");
                
                echo '<p><strong>Database options containing "api_key" or "duinav+key":</strong></p>';
                echo '<pre style="background: #f0f0f0; padding: 10px;">';
                foreach ($db_check as $row) {
                    echo "Option: {$row->option_name} (Length: {$row->value_length} bytes)\n";
                }
                echo '</pre>';
                
                // Check what ApiKeyValidator returns
                echo '<p><strong>ApiKeyValidator::list_api_keys() returns:</strong></p>';
                echo '<pre style="background: #f0f0f0; padding: 10px; overflow: auto;">';
                var_dump($api_keys);
                echo '</pre>';
                
                // Check for legacy option
                $legacy_check = get_option('leads_api_key', 'NOT_FOUND');
                echo '<p><strong>Legacy option check - get_option("leads_api_key"):</strong> ' . esc_html($legacy_check) . '</p>';
                ?>
                
                <p>
                    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=duinav_clear_all_keys'), 'clear_all_keys'); ?>" 
                       class="button button-primary"
                       onclick="return confirm('This will DELETE ALL API keys from the database. Are you sure?');"
                       style="background: #dc3232; border-color: #dc3232;">
                        🗑️ Force Clear All API Keys
                    </a>
                </p>
            </div>
            <?php endif; ?>
            <!-- END DEBUG SECTION -->
            
            <?php if ($batch_limit_disabled || $auto_cron_enabled): ?>
                <div class="notice notice-warning">
                    <p><strong>⚠️ Development Mode Active:</strong>
                    <?php 
                    $warnings = array();
                    if ($batch_limit_disabled) $warnings[] = 'Daily batch limit is disabled';
                    if ($auto_cron_enabled) $warnings[] = 'Auto-cron is enabled (cron runs on every admin page)';
                    echo implode(' • ', $warnings);
                    ?>
                    . Remember to disable for production.</p>
                </div>
            <?php endif; ?>
            
            <?php if ($new_key): ?>
                <div class="notice notice-success">
                    <p><strong>New API Key Generated!</strong></p>
                    <p>Please copy this key now. It won't be shown again:</p>
                    <p class="api-key-display">
                        <code style="background: #f0f0f0; padding: 10px; display: block; font-family: monospace;">
                            <?php echo esc_html($new_key); ?>
                        </code>
                    </p>
                    <p>
                        <button class="button" onclick="copyApiKey()">Copy to Clipboard</button>
                    </p>
                </div>
                <script>
                function copyApiKey() {
                    const key = '<?php echo esc_js($new_key); ?>';
                    navigator.clipboard.writeText(key).then(function() {
                        alert('API key copied to clipboard!');
                    }, function(err) {
                        alert('Failed to copy. Please copy manually.');
                    });
                }
                </script>
            <?php endif; ?>
            
            <?php if (isset($_GET['revoked'])): ?>
                <div class="notice notice-success is-dismissible">
                    <p>API key revoked successfully.</p>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <h2>Generate New API Key</h2>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                    <?php wp_nonce_field('duinav_generate_api_key'); ?>
                    <input type="hidden" name="action" value="duinav_generate_api_key">
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="key_name">Key Name</label>
                            </th>
                            <td>
                                <input type="text" 
                                       id="key_name" 
                                       name="key_name" 
                                       value="Whitepages Scraper" 
                                       class="regular-text" 
                                       required>
                                <p class="description">A descriptive name for this API key</p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="allowed_ips">Allowed IPs</label>
                            </th>
                            <td>
                                <textarea id="allowed_ips" 
                                          name="allowed_ips" 
                                          rows="3" 
                                          class="large-text"
                                          placeholder="Leave empty to allow all IPs"></textarea>
                                <p class="description">One IP address per line. Leave empty to allow all IPs.</p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">Generate API Key</button>
                    </p>
                </form>
            </div>
            
            <div class="card">
                <h2>Existing API Keys</h2>
                <?php if (empty($api_keys)): ?>
                    <p>No API keys found. Generate one above.</p>
                <?php else: ?>
                    <p><strong>Total keys found: <?php echo count($api_keys); ?></strong></p>
                    <table class="wp-list-table widefat fixed striped">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Key Preview</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Last Used</th>
                                <th>Allowed IPs</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($api_keys as $key): ?>
                                <tr>
                                    <td><?php echo esc_html($key['name']); ?></td>
                                    <td><code><?php echo esc_html($key['key_preview']); ?></code></td>
                                    <td>
                                        <?php if ($key['active']): ?>
                                            <span style="color: green;">✓ Active</span>
                                        <?php else: ?>
                                            <span style="color: red;">✗ Revoked</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($key['created_at']); ?></td>
                                    <td><?php echo esc_html($key['last_used'] ?: 'Never'); ?></td>
                                    <td>
                                        <?php 
                                        if (empty($key['allowed_ips'])) {
                                            echo 'All';
                                        } else {
                                            echo esc_html(implode(', ', $key['allowed_ips']));
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php if ($key['active']): ?>
                                            <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=duinav_revoke_api_key&id=' . (isset($key['id']) ? $key['id'] : urlencode($key['key_preview']))), 'duinav_revoke_key'); ?>" 
                                               class="button button-small"
                                               onclick="return confirm('Are you sure you want to revoke this API key?');">
                                                Revoke
                                            </a>
                                        <?php endif; ?>
                                        
                                        <?php if (!$key['last_used']): ?>
                                            <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=duinav_delete_api_key&id=' . (isset($key['id']) ? $key['id'] : urlencode($key['key_preview']))), 'duinav_delete_key'); ?>" 
                                            class="button button-small button-link-delete"
                                            onclick="return confirm('Are you sure you want to permanently delete this API key? This cannot be undone.');">
                                                Delete
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            
            <div class="card">
                <h2>Development Settings</h2>
                <form method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                    <?php wp_nonce_field('duinav_update_settings'); ?>
                    <input type="hidden" name="action" value="duinav_update_leads_settings">
                    
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="disable_batch_limit">Daily Batch Limit</label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           id="disable_batch_limit" 
                                           name="disable_batch_limit" 
                                           value="1"
                                           <?php checked($batch_limit_disabled); ?>>
                                    Disable daily batch limit (for testing only)
                                </label>
                                <p class="description">
                                    <?php if ($batch_limit_disabled): ?>
                                        <span style="color: #d63638;">⚠️ Batch limit is currently DISABLED. Multiple batches per day are allowed.</span>
                                    <?php else: ?>
                                        <span style="color: #00a32a;">✓ Batch limit is ENABLED. Only one batch per day is allowed (production mode).</span>
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row">
                                <label for="auto_trigger_cron">Auto-Trigger Cron</label>
                            </th>
                            <td>
                                <label>
                                    <input type="checkbox" 
                                           id="auto_trigger_cron" 
                                           name="auto_trigger_cron" 
                                           value="1"
                                           <?php checked($auto_cron_enabled); ?>>
                                    Auto-trigger WordPress cron on admin pages (for testing only)
                                </label>
                                <p class="description">
                                    <?php if ($auto_cron_enabled): ?>
                                        <span style="color: #d63638;">⚠️ Auto-cron is ENABLED. Cron will run on every admin page load.</span>
                                        <br><small>Your batches will process automatically within seconds of submission.</small>
                                    <?php else: ?>
                                        <span style="color: #00a32a;">✓ Auto-cron is DISABLED. Cron runs normally (production mode).</span>
                                        <br><small>You may need to manually trigger batch processing or wait for natural cron runs.</small>
                                    <?php endif; ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">Save Settings</button>
                    </p>
                </form>
            </div>
            
            <div class="card">
                <h2>Testing Your API</h2>
                <p>Use these commands to test your API (replace with your actual domain and API key):</p>
                
                <h3>1. Test Health Endpoint:</h3>
                <pre style="background: #f0f0f0; padding: 10px; overflow-x: auto;">
curl -X GET https://<?php echo esc_html($_SERVER['HTTP_HOST']); ?>/wp-json/leads/v1/health \
  -H "X-API-Key: YOUR_API_KEY_HERE"</pre>
                
                <h3>2. Test Batch Ingestion <?php echo $batch_limit_disabled ? '(Limit Disabled)' : '(One per Day)'; ?>:</h3>
                <pre style="background: #f0f0f0; padding: 10px; overflow-x: auto;">
curl -X POST https://<?php echo esc_html($_SERVER['HTTP_HOST']); ?>/wp-json/leads/v1/ingest-batch \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_API_KEY_HERE" \
  -d '[{"Defendant Name":"TEST USER","Mailing Address":"123 Test St FL 12345","DOB":"1990","Phone Numbers":"555-0100","Email Addresses":"test@example.com","State":"Florida"}]'</pre>
                
                <h3>3. Test Mode (Always Available):</h3>
                <pre style="background: #f0f0f0; padding: 10px; overflow-x: auto;">
curl -X POST https://<?php echo esc_html($_SERVER['HTTP_HOST']); ?>/wp-json/leads/v1/ingest-batch?test_mode=true \
  -H "Content-Type: application/json" \
  -H "X-API-Key: YOUR_API_KEY_HERE" \
  -d '[{"Defendant Name":"TEST USER","Mailing Address":"123 Test St FL 12345","DOB":"1990","Phone Numbers":"555-0100","Email Addresses":"test@example.com","State":"Florida"}]'</pre>
            </div>
            
            <?php 
            // Display batch status
            self::display_batch_status(); 
            ?>
        </div>
        <?php
    }
    
    /**
     * Display batch processing status
     */
    private static function display_batch_status() {
        global $wpdb;
        
        $settings = get_option('duinav_leads_settings', array());
        $batch_limit_disabled = isset($settings['disable_batch_limit']) && $settings['disable_batch_limit'];
        
        // Get recent batches
        $recent_batches = $wpdb->get_results("
            SELECT * FROM {$wpdb->prefix}duinav_leads_daily_batches 
            ORDER BY id DESC 
            LIMIT 10
        ");
        
        if (empty($recent_batches)) {
            return;
        }
        
        ?>
        <div class="card" style="margin-top: 20px;">
            <h2>Recent Batch Processing Status</h2>
            <?php if ($batch_limit_disabled): ?>
                <p style="color: #d63638;"><strong>Note:</strong> Multiple batches per day are currently allowed (development mode).</p>
            <?php endif; ?>
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th>Batch Date</th>
                        <th>Batch ID</th>
                        <th>Status</th>
                        <th>Total/Processed/Failed</th>
                        <th>Processing Time</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_batches as $batch): ?>
                        <tr>
                            <td><?php echo esc_html($batch->batch_date); ?></td>
                            <td><code><?php echo esc_html(substr($batch->batch_id, 0, 8)); ?>...</code></td>
                            <td>
                                <span class="batch-status status-<?php echo esc_attr($batch->processing_status); ?>">
                                    <?php echo esc_html(ucfirst($batch->processing_status)); ?>
                                </span>
                            </td>
                            <td>
                                <?php echo esc_html($batch->total_leads); ?> / 
                                <?php echo esc_html($batch->processed_leads); ?> / 
                                <?php echo esc_html($batch->failed_leads); ?>
                            </td>
                            <td>
                                <?php echo $batch->processing_time_seconds 
                                    ? esc_html(round($batch->processing_time_seconds, 2) . 's') 
                                    : '-'; ?>
                            </td>
                            <td>
                                <?php if ($batch->processing_status === 'received'): ?>
                                    <a href="<?php echo wp_nonce_url(
                                        admin_url('admin-post.php?action=duinav_process_batch_manually&batch_id=' . $batch->batch_id),
                                        'process_batch_' . $batch->batch_id
                                    ); ?>" class="button button-small">Process Now</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <style>
                .batch-status {
                    padding: 3px 8px;
                    border-radius: 3px;
                    font-size: 12px;
                    font-weight: 600;
                }
                .status-received { background: #f0f0f0; color: #666; }
                .status-processing { background: #fff3cd; color: #856404; }
                .status-completed { background: #d4edda; color: #155724; }
                .status-failed { background: #f8d7da; color: #721c24; }
            </style>
        </div>
        <?php
    }
    
    /**
     * Handle clearing all API keys
     */
    public static function handle_clear_all_keys() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'clear_all_keys')) {
            wp_die('Unauthorized');
        }
        
        // Delete the option completely
        delete_option('duinav_api_keys');
        
        // Also check for similar option names and clear them
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '%duinav%api%key%'");
        
        // Clear any caches
        wp_cache_delete('duinav_api_keys', 'options');
        wp_cache_delete('alloptions', 'options');
        
        wp_redirect(admin_url('tools.php?page=duinav-leads-api-keys&all_keys_cleared=1'));
        exit;
    }
    
    /**
     * Handle settings update
     */
    public static function handle_update_settings() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'duinav_update_settings')) {
            wp_die('Unauthorized');
        }
        
        $settings = array();
        $settings['disable_batch_limit'] = isset($_POST['disable_batch_limit']) ? true : false;
        $settings['auto_trigger_cron'] = isset($_POST['auto_trigger_cron']) ? true : false;
        
        update_option('duinav_leads_settings', $settings);
        
        // Log the change
        error_log(sprintf(
            '[DUINAV Leads] Settings updated - Batch limit: %s, Auto-cron: %s (by %s)',
            $settings['disable_batch_limit'] ? 'DISABLED' : 'ENABLED',
            $settings['auto_trigger_cron'] ? 'ENABLED' : 'DISABLED',
            wp_get_current_user()->user_login
        ));
        
        wp_redirect(admin_url('tools.php?page=duinav-leads-api-keys&settings_updated=1'));
        exit;
    }
    
    /**
     * Handle generate key form submission
     */
    public static function handle_generate_key() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_POST['_wpnonce'], 'duinav_generate_api_key')) {
            wp_die('Unauthorized');
        }
        
        $name = sanitize_text_field($_POST['key_name']);
        $allowed_ips = array();
        
        if (!empty($_POST['allowed_ips'])) {
            $ips = explode("\n", $_POST['allowed_ips']);
            $allowed_ips = array_map('trim', $ips);
            $allowed_ips = array_filter($allowed_ips);
        }
        
        $new_key = ApiKeyValidator::generate_api_key($name, $allowed_ips);
        
        // Store temporarily to show on next page
        set_transient('duinav_new_api_key_' . get_current_user_id(), $new_key, 60);
        
        wp_redirect(admin_url('tools.php?page=duinav-leads-api-keys'));
        exit;
    }
    
    /**
     * Handle revoke key
     */
    public static function handle_revoke_key() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'duinav_revoke_key')) {
            wp_die('Unauthorized');
        }
        
        $key_id = $_GET['id'] ?? '';
        
        if ($key_id) {
            ApiKeyValidator::revoke_api_key_by_id($key_id);
        }
        
        wp_redirect(admin_url('tools.php?page=duinav-leads-api-keys&revoked=1'));
        exit;
    }
    
    /**
     * Handle delete key
     */
    public static function handle_delete_key() {
        if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'duinav_delete_key')) {
            wp_die('Unauthorized');
        }
        
        $key_id = $_GET['id'] ?? '';
        
        if ($key_id) {
            // Clear cache first
            wp_cache_delete('duinav_api_keys', 'options');
            wp_cache_delete('alloptions', 'options');
            
            // Try to delete by ID
            $result = ApiKeyValidator::delete_api_key_by_id($key_id);
            
            // If that didn't work, try direct deletion
            if (!$result) {
                $api_keys = get_option('duinav_api_keys', array());
                $new_keys = array();
                
                foreach ($api_keys as $key) {
                    // Skip the key we want to delete
                    if ((isset($key['id']) && $key['id'] === $key_id) || 
                        (isset($key['key_preview']) && $key['key_preview'] === $key_id)) {
                        continue;
                    }
                    $new_keys[] = $key;
                }
                
                // Force update
                delete_option('duinav_api_keys');
                if (!empty($new_keys)) {
                    add_option('duinav_api_keys', $new_keys);
                }
            }
        }
        
        wp_redirect(admin_url('tools.php?page=duinav-leads-api-keys&key_deleted=1'));
        exit;
    }
    
    /**
     * Enqueue admin styles
     */
    public static function enqueue_admin_styles($hook) {
        if ('tools_page_duinav-leads-api-keys' !== $hook) {
            return;
        }
        
        // Add inline styles properly
        add_action('admin_head', function() {
            echo '<style>
                .card {
                    background: #fff;
                    border: 1px solid #ccd0d4;
                    padding: 20px;
                    margin-top: 20px;
                    box-shadow: 0 1px 1px rgba(0,0,0,.04);
                }
                .api-key-display {
                    margin: 10px 0;
                }
                .button-link-delete {
                    color: #a00;
                }
                .button-link-delete:hover {
                    color: #dc3232;
                }
            </style>';
        });
    }
} // This closing brace was missing!