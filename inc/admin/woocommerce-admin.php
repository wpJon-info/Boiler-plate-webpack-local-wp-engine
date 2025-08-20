<?php
/**
 * WooCommerce Admin Functions
 * 
 * Provides admin interface for managing User A/B upgrades
 * 
 * @package duinav
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Add upgrade status column to WooCommerce orders list
 */
add_filter('manage_edit-shop_order_columns', 'duinav_add_upgrade_status_column');

function duinav_add_upgrade_status_column($columns) {
    $columns['duinav_upgrade'] = __('User Upgrade', 'duinav');
    return $columns;
}

/**
 * Display upgrade status in orders list
 */
add_action('manage_shop_order_posts_custom_column', 'duinav_show_upgrade_status_column', 10, 2);

function duinav_show_upgrade_status_column($column, $post_id) {
    if ($column === 'duinav_upgrade') {
        $order = wc_get_order($post_id);
        
        // Check if order contains upgrade product
        $upgrade_product_id = 163;
        $contains_upgrade = false;
        
        foreach ($order->get_items() as $item) {
            if ($item->get_product_id() == $upgrade_product_id) {
                $contains_upgrade = true;
                break;
            }
        }
        
        if ($contains_upgrade) {
            $processed = get_post_meta($post_id, '_duinav_upgrade_processed', true);
            $user_id = $order->get_user_id();
            
            if ($processed) {
                echo '<span style="color: #00a651;">✓ Processed</span>';
                
                // Show current user role
                if ($user_id) {
                    if (duinav_is_user_b($user_id)) {
                        echo '<br><small>User B</small>';
                    } else {
                        echo '<br><small style="color: #e74c3c;">Not User B</small>';
                    }
                }
            } else {
                echo '<span style="color: #ff9800;">⏳ Pending</span>';
                
                // Show manual process button
                $process_url = wp_nonce_url(
                    add_query_arg(array(
                        'action' => 'duinav_manual_upgrade',
                        'order_id' => $post_id
                    ), admin_url('admin-post.php')),
                    'duinav_manual_upgrade_' . $post_id
                );
                
                echo '<br><a href="' . esc_url($process_url) . '" class="button button-small" onclick="return confirm(\'Process upgrade for this order?\')">Process</a>';
            }
        } else {
            echo '<span style="color: #999;">—</span>';
        }
    }
}

/**
 * Handle manual upgrade processing
 */
add_action('admin_post_duinav_manual_upgrade', 'duinav_handle_manual_upgrade');

function duinav_handle_manual_upgrade() {
    if (!current_user_can('manage_woocommerce')) {
        wp_die('Unauthorized');
    }
    
    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
    
    // Verify nonce
    if (!wp_verify_nonce($_GET['_wpnonce'], 'duinav_manual_upgrade_' . $order_id)) {
        wp_die('Invalid nonce');
    }
    
    if ($order_id) {
        // Force process the upgrade
        delete_post_meta($order_id, '_duinav_upgrade_processed');
        duinav_handle_upgrade_after_payment($order_id);
        
        // Add admin notice
        set_transient('duinav_admin_notice', 'Upgrade processed successfully!', 5);
    }
    
    // Redirect back to orders
    wp_redirect(admin_url('edit.php?post_type=shop_order'));
    exit;
}

/**
 * Add user upgrade history to user profile
 */
add_action('show_user_profile', 'duinav_show_upgrade_history');
add_action('edit_user_profile', 'duinav_show_upgrade_history');

function duinav_show_upgrade_history($user) {
    if (!current_user_can('manage_woocommerce')) {
        return;
    }
    
    $is_user_a = duinav_is_user_a($user->ID);
    $is_user_b = duinav_is_user_b($user->ID);
    $upgrade_date = get_user_meta($user->ID, 'duinav_upgrade_date', true);
    $upgrade_order_id = get_user_meta($user->ID, 'duinav_upgrade_order_id', true);
    ?>
    
    <h3><?php _e('DUI Navigate Membership', 'duinav'); ?></h3>
    <table class="form-table">
        <tr>
            <th><?php _e('Current Status', 'duinav'); ?></th>
            <td>
                <?php if ($is_user_b): ?>
                    <span style="color: #00a651; font-weight: bold;">✓ User B (Premium)</span>
                <?php elseif ($is_user_a): ?>
                    <span style="color: #0073aa;">User A (Free)</span>
                <?php else: ?>
                    <span style="color: #999;">No membership</span>
                <?php endif; ?>
            </td>
        </tr>
        
        <?php if ($upgrade_date): ?>
        <tr>
            <th><?php _e('Upgrade Date', 'duinav'); ?></th>
            <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($upgrade_date))); ?></td>
        </tr>
        <?php endif; ?>
        
        <?php if ($upgrade_order_id): ?>
        <tr>
            <th><?php _e('Upgrade Order', 'duinav'); ?></th>
            <td>
                <a href="<?php echo admin_url('post.php?post=' . $upgrade_order_id . '&action=edit'); ?>">
                    #<?php echo esc_html($upgrade_order_id); ?>
                </a>
            </td>
        </tr>
        <?php endif; ?>
        
        <tr>
            <th><?php _e('Manual Role Change', 'duinav'); ?></th>
            <td>
                <?php if ($is_user_b): ?>
                    <button type="button" class="button" onclick="duinavDowngradeUser(<?php echo $user->ID; ?>)">
                        Downgrade to User A
                    </button>
                <?php elseif ($is_user_a): ?>
                    <button type="button" class="button button-primary" onclick="duinavUpgradeUser(<?php echo $user->ID; ?>)">
                        Upgrade to User B
                    </button>
                <?php else: ?>
                    <button type="button" class="button" onclick="duinavMakeUserA(<?php echo $user->ID; ?>)">
                        Make User A
                    </button>
                <?php endif; ?>
                <span class="spinner" style="float: none;"></span>
            </td>
        </tr>
    </table>
    
    <script>
    function duinavUpgradeUser(userId) {
        if (!confirm('Upgrade this user to User B?')) return;
        duinavChangeUserRole(userId, 'upgrade');
    }
    
    function duinavDowngradeUser(userId) {
        if (!confirm('Downgrade this user to User A?')) return;
        duinavChangeUserRole(userId, 'downgrade');
    }
    
    function duinavMakeUserA(userId) {
        if (!confirm('Make this user a User A member?')) return;
        duinavChangeUserRole(userId, 'make_user_a');
    }
    
    function duinavChangeUserRole(userId, action) {
        jQuery('.spinner').addClass('is-active');
        
        jQuery.post(ajaxurl, {
            action: 'duinav_change_user_role',
            user_id: userId,
            role_action: action,
            nonce: '<?php echo wp_create_nonce('duinav_change_role'); ?>'
        }, function(response) {
            jQuery('.spinner').removeClass('is-active');
            if (response.success) {
                location.reload();
            } else {
                alert('Error: ' + response.data);
            }
        });
    }
    </script>
    <?php
}

/**
 * AJAX handler for manual role changes
 */
add_action('wp_ajax_duinav_change_user_role', 'duinav_ajax_change_user_role');

function duinav_ajax_change_user_role() {
    // Check permissions
    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error('Unauthorized');
    }
    
    // Verify nonce
    if (!wp_verify_nonce($_POST['nonce'], 'duinav_change_role')) {
        wp_send_json_error('Invalid nonce');
    }
    
    $user_id = intval($_POST['user_id']);
    $action = sanitize_text_field($_POST['role_action']);
    $user = new WP_User($user_id);
    
    switch ($action) {
        case 'upgrade':
            $user->remove_role('user_a');
            $user->add_role('user_b');
            update_user_meta($user_id, 'duinav_manual_upgrade', current_time('mysql'));
            duinav_log_role_change($user_id, 'user_a', 'user_b', 'manual_admin_change');
            break;
            
        case 'downgrade':
            $user->remove_role('user_b');
            $user->add_role('user_a');
            update_user_meta($user_id, 'duinav_manual_downgrade', current_time('mysql'));
            duinav_log_role_change($user_id, 'user_b', 'user_a', 'manual_admin_change');
            break;
            
        case 'make_user_a':
            // Remove any existing roles and add user_a
            $user->set_role('user_a');
            break;
            
        default:
            wp_send_json_error('Invalid action');
    }
    
    clean_user_cache($user_id);
    wp_send_json_success('Role updated successfully');
}

/**
 * Add upgrade statistics to WooCommerce reports
 */
add_action('woocommerce_admin_reports', 'duinav_add_upgrade_report');

function duinav_add_upgrade_report($reports) {
    $reports['duinav'] = array(
        'title' => __('User Upgrades', 'duinav'),
        'reports' => array(
            'upgrades' => array(
                'title' => __('Upgrade Statistics', 'duinav'),
                'description' => '',
                'hide_title' => false,
                'callback' => 'duinav_render_upgrade_report'
            )
        )
    );
    
    return $reports;
}

/**
 * Render upgrade statistics report
 */
function duinav_render_upgrade_report() {
    // Count User A and User B
    $user_a_count = count(get_users(array('role' => 'user_a')));
    $user_b_count = count(get_users(array('role' => 'user_b')));
    
    // Get recent upgrades
    $recent_upgrades = get_users(array(
        'role' => 'user_b',
        'meta_key' => 'duinav_upgrade_date',
        'orderby' => 'meta_value',
        'order' => 'DESC',
        'number' => 10
    ));
    ?>
    
    <div class="duinav-upgrade-report">
        <h3>Membership Statistics</h3>
        
        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px;">
            <div style="background: #f0f0f1; padding: 20px; text-align: center; border-radius: 5px;">
                <h2 style="margin: 0; color: #0073aa;"><?php echo $user_a_count; ?></h2>
                <p>User A (Free)</p>
            </div>
            
            <div style="background: #f0f0f1; padding: 20px; text-align: center; border-radius: 5px;">
                <h2 style="margin: 0; color: #00a651;"><?php echo $user_b_count; ?></h2>
                <p>User B (Premium)</p>
            </div>
            
            <div style="background: #f0f0f1; padding: 20px; text-align: center; border-radius: 5px;">
                <h2 style="margin: 0; color: #333;"><?php echo $user_a_count + $user_b_count; ?></h2>
                <p>Total Members</p>
            </div>
        </div>
        
        <h3>Recent Upgrades</h3>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Email</th>
                    <th>Upgrade Date</th>
                    <th>Order</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_upgrades as $user): 
                    $upgrade_date = get_user_meta($user->ID, 'duinav_upgrade_date', true);
                    $order_id = get_user_meta($user->ID, 'duinav_upgrade_order_id', true);
                ?>
                <tr>
                    <td>
                        <a href="<?php echo get_edit_user_link($user->ID); ?>">
                            <?php echo esc_html($user->display_name); ?>
                        </a>
                    </td>
                    <td><?php echo esc_html($user->user_email); ?></td>
                    <td><?php echo $upgrade_date ? date_i18n(get_option('date_format'), strtotime($upgrade_date)) : '—'; ?></td>
                    <td>
                        <?php if ($order_id): ?>
                            <a href="<?php echo admin_url('post.php?post=' . $order_id . '&action=edit'); ?>">
                                #<?php echo $order_id; ?>
                            </a>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Display admin notices
 */
add_action('admin_notices', 'duinav_display_admin_notices');

function duinav_display_admin_notices() {
    $notice = get_transient('duinav_admin_notice');
    if ($notice) {
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($notice) . '</p></div>';
        delete_transient('duinav_admin_notice');
    }
}