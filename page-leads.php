<?php
/**
 * Template Name: Leads Dashboard Dynamic
 * File: page-leads-dynamic.php
 * 
 * This template displays actual leads data from the database
 */

get_header(); 

// Get database instance
global $wpdb;
$leads_table = $wpdb->prefix . 'duinav_leads_data';

// Get filter parameters
$status_filter = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'all';
$search_query = isset($_GET['search']) ? sanitize_text_field($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? sanitize_text_field($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize_text_field($_GET['date_to']) : '';
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

// Get sort parameters
$orderby = isset($_GET['orderby']) ? sanitize_text_field($_GET['orderby']) : 'created_at';
$order = isset($_GET['order']) ? sanitize_text_field($_GET['order']) : 'DESC';

// Validate sort parameters - added source to allowed columns
$allowed_orderby = array('defendant_name', 'state', 'created_at', 'status', 'source');
if (!in_array($orderby, $allowed_orderby)) {
    $orderby = 'created_at';
}
$order = strtoupper($order) === 'ASC' ? 'ASC' : 'DESC';

// Build WHERE clause
$where_conditions = array('1=1');
$where_values = array();

if ($status_filter !== 'all') {
    $where_conditions[] = 'status = %s';
    $where_values[] = $status_filter;
}

if (!empty($search_query)) {
    $where_conditions[] = '(defendant_name LIKE %s OR primary_email LIKE %s OR primary_phone LIKE %s OR mailing_address LIKE %s)';
    $search_like = '%' . $wpdb->esc_like($search_query) . '%';
    $where_values[] = $search_like;
    $where_values[] = $search_like;
    $where_values[] = $search_like;
    $where_values[] = $search_like;
}

if (!empty($date_from)) {
    $where_conditions[] = 'created_at >= %s';
    $where_values[] = $date_from . ' 00:00:00';
}

if (!empty($date_to)) {
    $where_conditions[] = 'created_at <= %s';
    $where_values[] = $date_to . ' 23:59:59';
}

$where_clause = implode(' AND ', $where_conditions);

// Get total count
$total_query = "SELECT COUNT(*) FROM {$leads_table} WHERE {$where_clause}";
if (!empty($where_values)) {
    $total_query = $wpdb->prepare($total_query, $where_values);
}
$total_leads = $wpdb->get_var($total_query);

// Calculate pagination
$total_pages = ceil($total_leads / $per_page);
$offset = ($current_page - 1) * $per_page;

// Get leads with sorting
$leads_query = "SELECT * FROM {$leads_table} WHERE {$where_clause} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
$query_values = array_merge($where_values, array($per_page, $offset));
$leads = $wpdb->get_results($wpdb->prepare($leads_query, $query_values));

// Get statistics with new status options
$stats = $wpdb->get_row("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
        SUM(CASE WHEN status = 'phoned' THEN 1 ELSE 0 END) as phoned_count,
        SUM(CASE WHEN status = 'emailed' THEN 1 ELSE 0 END) as emailed_count,
        SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted_count,
        SUM(CASE WHEN status = 'no_response' THEN 1 ELSE 0 END) as no_response_count
    FROM {$leads_table}
");

// Helper function to build sort URL
function get_sort_url($column, $current_orderby, $current_order) {
    $new_order = ($current_orderby === $column && $current_order === 'ASC') ? 'DESC' : 'ASC';
    
    // Preserve all existing GET parameters
    $params = $_GET;
    $params['orderby'] = $column;
    $params['order'] = $new_order;
    
    // Remove 'paged' when changing sort to go back to first page
    unset($params['paged']);
    
    return '?' . http_build_query($params);
}

?>

<div class="leads-dashboard-wrapper">
    <div class="container">
        
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-content">
                <h1 class="dashboard-title">
                    <span class="icon">📊</span>
                    Leads Management
                </h1>
                <p class="dashboard-subtitle">Manage and track your course leads</p>
            </div>
            
            <!-- Summary Cards -->
            <div class="summary-cards">
                <div class="summary-card" data-stat="total">
                    <div class="card-icon">👥</div>
                    <div class="card-content">
                        <div class="card-number"><?php echo number_format($stats->total); ?></div>
                        <div class="card-label">Total Leads</div>
                    </div>
                </div>
                
                <div class="summary-card" data-stat="new">
                    <div class="card-icon">🆕</div>
                    <div class="card-content">
                        <div class="card-number"><?php echo number_format($stats->new_count); ?></div>
                        <div class="card-label">New Leads</div>
                    </div>
                </div>
                
                <div class="summary-card" data-stat="contacted">
                    <div class="card-icon">📞</div>
                    <div class="card-content">
                        <div class="card-number"><?php echo number_format($stats->phoned_count + $stats->emailed_count); ?></div>
                        <div class="card-label">Contacted</div>
                    </div>
                </div>
                
                <div class="summary-card" data-stat="converted">
                    <div class="card-icon">✅</div>
                    <div class="card-content">
                        <div class="card-number"><?php echo number_format($stats->converted_count); ?></div>
                        <div class="card-label">Converted</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Dashboard Controls -->
        <div class="dashboard-controls">
            <form method="get" action="">
                <input type="hidden" name="page_id" value="<?php echo get_the_ID(); ?>">
                <input type="hidden" name="orderby" value="<?php echo esc_attr($orderby); ?>">
                <input type="hidden" name="order" value="<?php echo esc_attr($order); ?>">
                
                <div class="filters-section">
                    <div class="filter-group">
                        <label for="status-filter">Status</label>
                        <select name="status" id="status-filter" class="filter-select">
                            <option value="all" <?php selected($status_filter, 'all'); ?>>All Status</option>
                            <option value="new" <?php selected($status_filter, 'new'); ?>>New</option>
                            <option value="phoned" <?php selected($status_filter, 'phoned'); ?>>Phoned</option>
                            <option value="emailed" <?php selected($status_filter, 'emailed'); ?>>Emailed</option>
                            <option value="converted" <?php selected($status_filter, 'converted'); ?>>Converted</option>
                            <option value="no_response" <?php selected($status_filter, 'no_response'); ?>>No Response</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="search-filter">Search</label>
                        <input type="text" name="search" id="search-filter" class="filter-input" 
                               placeholder="Search leads..." value="<?php echo esc_attr($search_query); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="date-from">From Date</label>
                        <input type="date" name="date_from" id="date-from" class="filter-input" 
                               value="<?php echo esc_attr($date_from); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label for="date-to">To Date</label>
                        <input type="date" name="date_to" id="date-to" class="filter-input" 
                               value="<?php echo esc_attr($date_to); ?>">
                    </div>
                </div>
                
                <div class="controls-section">
                    <button type="submit" class="btn btn-primary">
                        <span class="icon">🔍</span> Apply Filters
                    </button>
                    <a href="<?php echo get_permalink(); ?>" class="btn btn-outline">
                        <span class="icon">🔄</span> Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Leads Table -->
        <div class="leads-table-wrapper">
            <div class="table-container">
                <table class="leads-table">
                    <thead>
                        <tr>
                            <th class="sortable">
                                <a href="<?php echo get_sort_url('defendant_name', $orderby, $order); ?>">
                                    Name 
                                    <?php if ($orderby === 'defendant_name'): ?>
                                        <span class="sort-indicator"><?php echo $order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th>Address</th>
                            <th>Contact Info</th>
                            <th class="sortable">
                                <a href="<?php echo get_sort_url('status', $orderby, $order); ?>">
                                    Status
                                    <?php if ($orderby === 'status'): ?>
                                        <span class="sort-indicator"><?php echo $order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th class="sortable">
                                <a href="<?php echo get_sort_url('source', $orderby, $order); ?>">
                                    Source
                                    <?php if ($orderby === 'source'): ?>
                                        <span class="sort-indicator"><?php echo $order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th class="sortable">
                                <a href="<?php echo get_sort_url('created_at', $orderby, $order); ?>">
                                    Date
                                    <?php if ($orderby === 'created_at'): ?>
                                        <span class="sort-indicator"><?php echo $order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                            <th class="sortable">
                                <a href="<?php echo get_sort_url('state', $orderby, $order); ?>">
                                    State
                                    <?php if ($orderby === 'state'): ?>
                                        <span class="sort-indicator"><?php echo $order === 'ASC' ? '▲' : '▼'; ?></span>
                                    <?php endif; ?>
                                </a>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($leads)): ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <div class="empty-icon">📝</div>
                                    <h3>No leads found</h3>
                                    <p>Try adjusting your filters or check back later.</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($leads as $lead): 
                                $phones = json_decode($lead->phone_numbers, true) ?: array();
                                $emails = json_decode($lead->email_addresses, true) ?: array();
                            ?>
                                <tr data-lead-id="<?php echo esc_attr($lead->id); ?>">
                                    <td>
                                        <div class="lead-name">
                                            <strong><?php echo esc_html($lead->defendant_name); ?></strong>
                                            <?php if ($lead->dob_year): ?>
                                                <br>
                                                <small class="text-muted dob">DOB: <?php echo esc_html($lead->dob_year); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="address-info">
                                            <?php if (!empty($lead->mailing_address)): ?>
                                                <?php echo esc_html($lead->mailing_address); ?>
                                            <?php else: ?>
                                                <?php 
                                                $address_parts = array_filter(array(
                                                    $lead->street_address,
                                                    $lead->city,
                                                    $lead->state_abbr ?: $lead->state,
                                                    $lead->zip_code
                                                ));
                                                echo esc_html(implode(', ', $address_parts));
                                                ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="contact-info">
                                            <?php if (!empty($lead->primary_email)): ?>
                                                <div>📧 <?php echo esc_html($lead->primary_email); ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($lead->primary_phone)): ?>
                                                <div>📱 <?php echo esc_html($lead->primary_phone); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <select class="status-dropdown" data-lead-id="<?php echo esc_attr($lead->id); ?>">
                                            <option value="new" <?php selected($lead->status, 'new'); ?>>New</option>
                                            <option value="phoned" <?php selected($lead->status, 'phoned'); ?>>Phoned</option>
                                            <option value="emailed" <?php selected($lead->status, 'emailed'); ?>>Emailed</option>
                                            <option value="converted" <?php selected($lead->status, 'converted'); ?>>Converted</option>
                                            <option value="no_response" <?php selected($lead->status, 'no_response'); ?>>No Response</option>
                                        </select>
                                    </td>
                                    <td>
                                        <span class="source-badge">
                                            <?php echo esc_html(ucfirst($lead->source)); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo esc_html(date('M j, Y', strtotime($lead->created_at))); ?>
                                    </td>
                                    <td>
                                        <span class="state-badge">
                                            <?php echo esc_html($lead->state); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div class="pagination-wrapper">
                <div class="pagination-info">
                    <span>
                        Showing <?php echo $offset + 1; ?> to 
                        <?php echo min($offset + $per_page, $total_leads); ?> of 
                        <?php echo $total_leads; ?> leads
                    </span>
                </div>
                <div class="pagination-controls">
                    <?php if ($current_page > 1): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, array('paged' => $current_page - 1))); ?>" 
                           class="btn btn-outline pagination-btn">Previous</a>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= min($total_pages, 5); $i++): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, array('paged' => $i))); ?>" 
                           class="btn <?php echo $i == $current_page ? 'btn-primary' : 'btn-outline'; ?> pagination-btn">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                        <a href="?<?php echo http_build_query(array_merge($_GET, array('paged' => $current_page + 1))); ?>" 
                           class="btn btn-outline pagination-btn">Next</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        
    </div>
</div>

<!-- Lead Details Modal -->
<div id="lead-modal-overlay" class="modal-overlay" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h3 id="modal-title">Lead Details</h3>
            <button id="modal-close" class="modal-close">&times;</button>
        </div>
        <div class="modal-body" id="modal-body">
            <!-- Modal content will be populated via JavaScript -->
        </div>
    </div>
</div>

<style>
/* Table header styling */
.leads-table th.sortable {
    cursor: pointer;
    user-select: none;
    position: relative;
}

.leads-table th.sortable a {
    color: inherit;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    width: 100%;
    padding: 8px 0;
}

.leads-table th.sortable a:hover {
    color: #0073aa;
    text-decoration: underline;
}

.sort-indicator {
    font-size: 10px;
    color: #0073aa;
    margin-left: 4px;
}

/* Table styling additions */
.leads-table {
    border-collapse: collapse;
    width: 100%;
}

.leads-table th {
    padding: 12px 8px;
    text-align: left;
    font-weight: 600;
    color: #333;
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
}

.leads-table th.sortable {
    background-color: #f8f9fa;
    transition: background-color 0.2s ease;
}

.leads-table th.sortable:hover {
    background-color: #e9ecef;
}

/* Ensure links fill the entire cell for better clickability */
.leads-table th.sortable a {
    display: block;
    margin: -12px -8px;
    padding: 12px 8px;
}

/* Lead name styling */
.lead-name strong {
    color: #333;
    font-size: 14px;
}

.lead-name .dob {
    color: #666;
    font-size: 12px;
}

/* Address styling */
.address-info {
    font-size: 13px;
    color: #555;
    max-width: 250px;
    line-height: 1.4;
}

/* Status dropdown styling */
.status-dropdown {
    padding: 4px 8px;
    border-radius: 4px;
    border: 1px solid #ddd;
    font-size: 13px;
    background-color: #fff;
    cursor: pointer;
}

.status-dropdown[value="new"] { background-color: #e3f2fd; }
.status-dropdown[value="phoned"] { background-color: #fff3cd; }
.status-dropdown[value="emailed"] { background-color: #e8f5e9; }
.status-dropdown[value="converted"] { background-color: #d4edda; }
.status-dropdown[value="no_response"] { background-color: #f8d7da; }

/* Update the dropdown background based on selection */
.status-dropdown option[value="new"] { background-color: #e3f2fd; }
.status-dropdown option[value="phoned"] { background-color: #fff3cd; }
.status-dropdown option[value="emailed"] { background-color: #e8f5e9; }
.status-dropdown option[value="converted"] { background-color: #d4edda; }
.status-dropdown option[value="no_response"] { background-color: #f8d7da; }

.source-badge, .state-badge {
    background: #f0f0f0;
    padding: 4px 12px;
    border-radius: 12px;
    font-size: 12px;
    display: inline-block;
}

.state-badge {
    background: #e8f4fd;
    color: #1976d2;
    font-weight: 600;
}

.contact-info {
    font-size: 13px;
    line-height: 1.5;
}

.contact-info div {
    margin-bottom: 4px;
}

/* Loading state for dropdown */
.status-dropdown.loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Success/Error feedback */
.status-update-success {
    animation: successFlash 0.5s ease;
}

.status-update-error {
    animation: errorFlash 0.5s ease;
}

@keyframes successFlash {
    0%, 100% { background-color: inherit; }
    50% { background-color: #4caf50; }
}

@keyframes errorFlash {
    0%, 100% { background-color: inherit; }
    50% { background-color: #f44336; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle status dropdown changes
    document.querySelectorAll('.status-dropdown').forEach(dropdown => {
        dropdown.addEventListener('change', function() {
            const leadId = this.dataset.leadId;
            const newStatus = this.value;
            const dropdown = this;
            
            // Add loading state
            dropdown.classList.add('loading');
            
            // Update the background color immediately
            dropdown.style.backgroundColor = getStatusColor(newStatus);
            
            // Make AJAX request to update status
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    'action': 'update_lead_status',
                    'lead_id': leadId,
                    'status': newStatus,
                    'nonce': '<?php echo wp_create_nonce('update_lead_status'); ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                dropdown.classList.remove('loading');
                if (data.success) {
                    dropdown.classList.add('status-update-success');
                    setTimeout(() => dropdown.classList.remove('status-update-success'), 500);
                } else {
                    dropdown.classList.add('status-update-error');
                    setTimeout(() => dropdown.classList.remove('status-update-error'), 500);
                    // Revert on error
                    dropdown.value = data.previous_status || 'new';
                    dropdown.style.backgroundColor = getStatusColor(dropdown.value);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                dropdown.classList.remove('loading');
                dropdown.classList.add('status-update-error');
                setTimeout(() => dropdown.classList.remove('status-update-error'), 500);
            });
        });
    });
    
    // Close modal
    document.getElementById('modal-close').addEventListener('click', function() {
        document.getElementById('lead-modal-overlay').style.display = 'none';
    });
    
    // Helper function to get status color
    function getStatusColor(status) {
        const colors = {
            'new': '#e3f2fd',
            'phoned': '#fff3cd',
            'emailed': '#e8f5e9',
            'converted': '#d4edda',
            'no_response': '#f8d7da'
        };
        return colors[status] || '#ffffff';
    }
});
</script>

<?php get_footer(); ?>