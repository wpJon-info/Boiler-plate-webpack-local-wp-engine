<?php
/**
 * DUINAV Leads Dashboard Migration Hooks
 * 
 * @package DUINAV
 * @subpackage LeadsDashboard
 */

namespace DUINAV\LeadsDashboard\Database;

class MigrationHooks {
    
    /**
     * Initialize migration hooks
     */
    public static function init() {
        // Check tables on admin init (with caching)
        add_action('admin_init', array(__CLASS__, 'maybe_create_tables'));
        
        // Admin notices for table status
        add_action('admin_notices', array(__CLASS__, 'table_status_notice'));
        
        // Register CLI commands if WP-CLI is available
        if (defined('WP_CLI') && WP_CLI) {
            \WP_CLI::add_command('duinav-leads', '\DUINAV\LeadsDashboard\CLI\Commands');
        }
    }
    
    /**
     * Check and create tables if needed (cached)
     */
    public static function maybe_create_tables() {
        // Only run for administrators
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Check transient cache
        $cache_key = 'duinav_leads_tables_checked';
        if (get_transient($cache_key)) {
            return;
        }
        
        // Check if tables exist or need migration
        if (!Migrations::tables_exist() || Migrations::needs_migration()) {
            Migrations::create_tables();
        }
        
        // Set transient for 24 hours
        set_transient($cache_key, true, DAY_IN_SECONDS);
    }
    
    /**
     * Display admin notice if tables are missing
     */
    public static function table_status_notice() {
        // Only show to administrators
        if (!current_user_can('manage_options')) {
            return;
        }
        
        // Check if we're on a relevant admin page
        $screen = get_current_screen();
        if (!$screen || !in_array($screen->id, array('dashboard', 'toplevel_page_duinav-leads'))) {
            return;
        }
        
        // Check table status
        if (!Migrations::tables_exist()) {
            ?>
            <div class="notice notice-error">
                <p>
                    <strong>DUINAV Leads Dashboard:</strong> 
                    Required database tables are missing. 
                    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=duinav_create_leads_tables'), 'duinav_create_tables'); ?>" 
                       class="button button-primary">Create Tables Now</a>
                </p>
            </div>
            <?php
        } elseif (Migrations::needs_migration()) {
            ?>
            <div class="notice notice-warning">
                <p>
                    <strong>DUINAV Leads Dashboard:</strong> 
                    Database migration required (current: <?php echo esc_html(Migrations::get_current_version()); ?>, 
                    required: <?php echo esc_html(Migrations::SCHEMA_VERSION); ?>).
                    <a href="<?php echo wp_nonce_url(admin_url('admin-post.php?action=duinav_migrate_leads_tables'), 'duinav_migrate_tables'); ?>" 
                       class="button button-primary">Run Migration</a>
                </p>
            </div>
            <?php
        }
    }
}

// Manual table creation handler
add_action('admin_post_duinav_create_leads_tables', function() {
    if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'duinav_create_tables')) {
        wp_die('Unauthorized');
    }
    
    \DUINAV\LeadsDashboard\Database\Migrations::create_tables();
    delete_transient('duinav_leads_tables_checked');
    
    wp_redirect(admin_url('?duinav_tables_created=1'));
    exit;
});

// Migration handler
add_action('admin_post_duinav_migrate_leads_tables', function() {
    if (!current_user_can('manage_options') || !wp_verify_nonce($_GET['_wpnonce'], 'duinav_migrate_tables')) {
        wp_die('Unauthorized');
    }
    
    \DUINAV\LeadsDashboard\Database\Migrations::create_tables();
    delete_transient('duinav_leads_tables_checked');
    
    wp_redirect(admin_url('?duinav_tables_migrated=1'));
    exit;
});

// Success message
add_action('admin_notices', function() {
    if (isset($_GET['duinav_tables_created'])) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>Success!</strong> DUINAV Leads tables have been created.</p>
        </div>
        <?php
    } elseif (isset($_GET['duinav_tables_migrated'])) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>Success!</strong> DUINAV Leads tables have been migrated.</p>
        </div>
        <?php
    }
});