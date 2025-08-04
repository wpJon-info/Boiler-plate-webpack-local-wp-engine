/**
 * Dynamic Leads Dashboard
 * File: /resources/js/pages/leads-dynamic.js
 * 
 * API-connected version that replaces the static leads.js
 */

class LeadsDashboard {
    constructor() {
        this.apiBase = '/wp-json/duinav/v1/leads';
        this.currentPage = 1;
        this.perPage = 20;
        this.filters = {
            status: 'all',
            search: '',
            date_from: '',
            date_to: ''
        };
        
        this.loading = false;
        this.cache = new Map();
        this.totalPages = 1;
        
        this.init();
    }
    
    async init() {
        console.log('Dynamic Leads Dashboard initialized');
        
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.bindEvents());
        } else {
            this.bindEvents();
        }
        
        // Load initial data
        await this.loadDashboardData();
    }
    
    bindEvents() {
        console.log('Binding events...');
        
        // Filter controls
        const applyBtn = document.getElementById('apply-filters');
        const resetBtn = document.getElementById('reset-filters');
        const refreshBtn = document.getElementById('refresh-data');
        
        if (applyBtn) {
            applyBtn.addEventListener('click', () => this.applyFilters());
        }
        
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this.resetFilters());
        }
        
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.refreshData());
        }
        
        // Per page change
        const perPageSelect = document.getElementById('per-page');
        if (perPageSelect) {
            perPageSelect.addEventListener('change', (e) => {
                this.perPage = parseInt(e.target.value);
                this.currentPage = 1;
                this.loadLeads();
            });
        }
        
        // Search on enter
        const searchInput = document.getElementById('search-filter');
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.applyFilters();
                }
            });
        }
        
        // Modal controls
        const modalClose = document.getElementById('modal-close');
        const modalOverlay = document.getElementById('lead-modal-overlay');
        
        if (modalClose) {
            modalClose.addEventListener('click', () => this.closeModal());
        }
        
        if (modalOverlay) {
            modalOverlay.addEventListener('click', (e) => {
                if (e.target.id === 'lead-modal-overlay') {
                    this.closeModal();
                }
            });
        }
        
        // Status change events (delegated)
        document.addEventListener('change', (e) => {
            if (e.target.classList.contains('status-select')) {
                const leadId = e.target.dataset.leadId;
                const newStatus = e.target.value;
                this.updateLeadStatus(leadId, newStatus);
            }
        });
        
        // View lead details (delegated)
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('view-lead-btn') || 
                e.target.closest('.view-lead-btn')) {
                
                const btn = e.target.classList.contains('view-lead-btn') ? 
                           e.target : e.target.closest('.view-lead-btn');
                const leadId = btn.dataset.leadId;
                this.showLeadModal(leadId);
            }
        });
        
        // Pagination buttons (delegated)
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('pagination-btn')) {
                const page = e.target.textContent;
                if (page === 'Previous') {
                    this.previousPage();
                } else if (page === 'Next') {
                    this.nextPage();
                } else if (!isNaN(page)) {
                    this.goToPage(parseInt(page));
                }
            }
        });
        
        console.log('All events bound successfully!');
    }
    
    async loadDashboardData() {
        try {
            this.showLoading();
            
            // Load both stats and leads data
            const [statsResponse, leadsResponse] = await Promise.all([
                this.fetchStats(),
                this.fetchLeads()
            ]);
            
            if (statsResponse.success) {
                this.updateSummaryCards(statsResponse.data);
            }
            
            if (leadsResponse.success) {
                this.renderLeads(leadsResponse.data);
                this.updatePagination(leadsResponse.data);
            }
            
        } catch (error) {
            console.error('Failed to load dashboard data:', error);
            this.showError('Failed to load dashboard data');
        } finally {
            this.hideLoading();
        }
    }
    
    async fetchStats() {
        const response = await fetch(`${this.apiBase}/stats`);
        return await response.json();
    }
    
    async fetchLeads() {
        const queryParams = new URLSearchParams({
            page: this.currentPage,
            per_page: this.perPage,
            ...this.filters
        });
        
        // Remove empty parameters
        for (const [key, value] of [...queryParams.entries()]) {
            if (!value || value === 'all') {
                queryParams.delete(key);
            }
        }
        
        const response = await fetch(`${this.apiBase}?${queryParams}`);
        return await response.json();
    }
    
    async loadLeads() {
        try {
            this.showTableLoading();
            const response = await this.fetchLeads();
            
            if (response.success) {
                this.renderLeads(response.data);
                this.updatePagination(response.data);
            } else {
                this.showError('Failed to load leads');
            }
        } catch (error) {
            console.error('Failed to load leads:', error);
            this.showError('Failed to load leads');
        } finally {
            this.hideTableLoading();
        }
    }
    
    updateSummaryCards(stats) {
        const cards = {
            'total': stats.total,
            'new': stats.new,
            'contacted': stats.contacted,
            'converted': stats.converted
        };
        
        Object.entries(cards).forEach(([type, count]) => {
            const cardElement = document.querySelector(`[data-stat="${type}"] .card-number`);
            if (cardElement) {
                cardElement.textContent = count;
            }
        });
    }
    
    renderLeads(data) {
        const tbody = document.querySelector('.leads-table tbody');
        if (!tbody) {
            console.error('Leads table body not found');
            return;
        }
        
        if (!data.leads || data.leads.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="empty-state">
                        <div class="empty-icon">📝</div>
                        <h3>No leads found</h3>
                        <p>Try adjusting your filters or refresh the data.</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        tbody.innerHTML = data.leads.map(lead => this.renderLeadRow(lead)).join('');
    }
    
    renderLeadRow(lead) {
        return `
            <tr class="lead-row" data-lead-id="${lead.id}">
                <td class="lead-info">
                    <div class="lead-details">
                        <div class="lead-name">${this.escapeHtml(lead.name)}</div>
                        <div class="lead-id">#${lead.id.toString().padStart(3, '0')}</div>
                    </div>
                </td>
                <td class="contact-info">
                    <div class="email">
                        <span class="icon">✉️</span>
                        ${lead.email ? 
                            `<a href="mailto:${lead.email}">${this.escapeHtml(lead.email)}</a>` : 
                            '<span class="no-email">No email</span>'
                        }
                    </div>
                    <div class="phone">
                        <span class="icon">📞</span>
                        ${lead.phone ? 
                            `<a href="tel:${lead.phone}">${this.escapeHtml(lead.phone)}</a>` : 
                            '<span class="no-phone">No phone</span>'
                        }
                    </div>
                    <div class="address">
                        <span class="icon">📍</span>
                        <span>${this.escapeHtml(lead.address || 'No address')}</span>
                    </div>
                </td>
                <td class="lead-status">
                    <select class="status-select status-${lead.status}" data-lead-id="${lead.id}">
                        <option value="new" ${lead.status === 'new' ? 'selected' : ''}>New</option>
                        <option value="contacted" ${lead.status === 'contacted' ? 'selected' : ''}>Contacted</option>
                        <option value="qualified" ${lead.status === 'qualified' ? 'selected' : ''}>Qualified</option>
                        <option value="converted" ${lead.status === 'converted' ? 'selected' : ''}>Converted</option>
                        <option value="lost" ${lead.status === 'lost' ? 'selected' : ''}>Lost</option>
                    </select>
                </td>
                <td class="lead-source">
                    <span class="source-badge">${this.escapeHtml(lead.source || 'Unknown')}</span>
                </td>
                <td class="lead-date">
                    <div class="date-info">
                        <div class="created-date">${this.formatDate(lead.created_date)}</div>
                        <div class="time-ago">${lead.time_ago}</div>
                    </div>
                </td>
                <td class="lead-actions">
                    <button class="btn btn-sm btn-outline view-lead-btn" data-lead-id="${lead.id}">
                        <span class="icon">👁️</span> View
                    </button>
                </td>
            </tr>
        `;
    }
    
    async updateLeadStatus(leadId, newStatus) {
        try {
            const response = await fetch(`${this.apiBase}/${leadId}/status`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': this.getNonce()
                },
                body: JSON.stringify({ status: newStatus })
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Update visual appearance
                const statusSelect = document.querySelector(`[data-lead-id="${leadId}"].status-select`);
                if (statusSelect) {
                    statusSelect.className = `status-select status-${newStatus}`;
                }
                
                this.showNotification(`Status updated to ${newStatus}`, 'success');
                
                // Refresh stats
                this.refreshStats();
            } else {
                this.showNotification('Failed to update status', 'error');
            }
        } catch (error) {
            console.error('Failed to update lead status:', error);
            this.showNotification('Failed to update status', 'error');
        }
    }
    
    async showLeadModal(leadId) {
        try {
            const response = await fetch(`${this.apiBase}/${leadId}`);
            const result = await response.json();
            
            if (result.success) {
                this.renderLeadModal(result.data);
            } else {
                this.showNotification('Failed to load lead details', 'error');
            }
        } catch (error) {
            console.error('Failed to load lead details:', error);
            this.showNotification('Failed to load lead details', 'error');
        }
    }
    
    renderLeadModal(lead) {
        const modalBody = document.getElementById('modal-body');
        const modalTitle = document.getElementById('modal-title');
        const modalOverlay = document.getElementById('lead-modal-overlay');
        
        if (!modalBody || !modalTitle || !modalOverlay) {
            console.log('Modal elements not found');
            return;
        }
        
        modalTitle.textContent = `${lead.name} - Lead Details`;
        modalBody.innerHTML = `
            <div class="lead-details-content">
                <div class="lead-header">
                    <div class="lead-info">
                        <h3>${this.escapeHtml(lead.name)}</h3>
                        <p class="lead-id">Lead ID: #${lead.id.toString().padStart(3, '0')}</p>
                        <div class="status-badge status-${lead.status}">${lead.status}</div>
                    </div>
                </div>
                
                <div class="lead-details-grid">
                    <div class="detail-section">
                        <h4>Contact Information</h4>
                        <div class="detail-item">
                            <label>Email:</label>
                            <span>${lead.email ? 
                                `<a href="mailto:${lead.email}">${this.escapeHtml(lead.email)}</a>` : 
                                'No email'
                            }</span>
                        </div>
                        <div class="detail-item">
                            <label>Phone:</label>
                            <span>${lead.phone ? 
                                `<a href="tel:${lead.phone}">${this.escapeHtml(lead.phone)}</a>` : 
                                'No phone'
                            }</span>
                        </div>
                        <div class="detail-item">
                            <label>Address:</label>
                            <span>${this.escapeHtml(lead.address || 'No address')}</span>
                        </div>
                        <div class="detail-item">
                            <label>Date of Birth:</label>
                            <span>${this.escapeHtml(lead.dob || 'Not provided')}</span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h4>Lead Information</h4>
                        <div class="detail-item">
                            <label>Source:</label>
                            <span>${this.escapeHtml(lead.source || 'Unknown')}</span>
                        </div>
                        <div class="detail-item">
                            <label>Status:</label>
                            <span class="status-badge status-${lead.status}">${lead.status}</span>
                        </div>
                        <div class="detail-item">
                            <label>Created:</label>
                            <span>${this.formatDate(lead.created_date)}</span>
                        </div>
                        <div class="detail-item">
                            <label>Last Updated:</label>
                            <span>${this.formatDate(lead.updated_date)}</span>
                        </div>
                    </div>
                    
                    <div class="detail-section full-width">
                        <h4>Notes</h4>
                        <div class="notes-content">
                            <textarea id="lead-notes" rows="4" style="width: 100%; padding: 10px; border: 1px solid #e2e8f0; border-radius: 6px;">${this.escapeHtml(lead.notes || '')}</textarea>
                            <button class="btn btn-primary save-notes-btn" data-lead-id="${lead.id}" style="margin-top: 10px;">
                                Save Notes
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="modal-actions">
                    ${lead.email ? `
                        <button class="btn btn-primary" onclick="window.open('mailto:${lead.email}', '_blank')">
                            <span class="icon">✉️</span> Send Email
                        </button>
                    ` : ''}
                    ${lead.phone ? `
                        <button class="btn btn-secondary" onclick="window.open('tel:${lead.phone}', '_self')">
                            <span class="icon">📞</span> Call
                        </button>
                    ` : ''}
                </div>
            </div>
        `;
        
        // Bind save notes event
        const saveNotesBtn = modalBody.querySelector('.save-notes-btn');
        if (saveNotesBtn) {
            saveNotesBtn.addEventListener('click', () => {
                this.saveNotes(lead.id);
            });
        }
        
        modalOverlay.style.display = 'flex';
        
        // Fade in animation
        modalOverlay.style.opacity = '0';
        setTimeout(() => {
            modalOverlay.style.opacity = '1';
        }, 10);
    }
    
    async saveNotes(leadId) {
        const notesTextarea = document.getElementById('lead-notes');
        const saveBtn = document.querySelector('.save-notes-btn');
        
        if (!notesTextarea) return;
        
        const notes = notesTextarea.value;
        const originalBtnText = saveBtn ? saveBtn.innerHTML : '';
        
        if (saveBtn) {
            saveBtn.innerHTML = '<span class="icon">⏳</span> Saving...';
            saveBtn.disabled = true;
        }
        
        try {
            const response = await fetch(`${this.apiBase}/${leadId}/notes`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-WP-Nonce': this.getNonce()
                },
                body: JSON.stringify({ notes })
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.showNotification('Notes saved successfully', 'success');
                if (saveBtn) {
                    saveBtn.innerHTML = '<span class="icon">✅</span> Saved';
                    setTimeout(() => {
                        saveBtn.innerHTML = originalBtnText;
                    }, 2000);
                }
            } else {
                this.showNotification('Failed to save notes', 'error');
            }
        } catch (error) {
            console.error('Failed to save notes:', error);
            this.showNotification('Failed to save notes', 'error');
        } finally {
            if (saveBtn) {
                saveBtn.disabled = false;
                setTimeout(() => {
                    saveBtn.innerHTML = originalBtnText;
                }, 2000);
            }
        }
    }
    
    closeModal() {
        const modalOverlay = document.getElementById('lead-modal-overlay');
        if (modalOverlay) {
            modalOverlay.style.opacity = '0';
            setTimeout(() => {
                modalOverlay.style.display = 'none';
            }, 300);
        }
        console.log('Modal closed');
    }
    
    async applyFilters() {
        const statusFilter = document.getElementById('status-filter');
        const searchFilter = document.getElementById('search-filter');
        const dateFromFilter = document.getElementById('date-from');
        const dateToFilter = document.getElementById('date-to');
        
        this.filters = {
            status: statusFilter ? statusFilter.value : 'all',
            search: searchFilter ? searchFilter.value.trim() : '',
            date_from: dateFromFilter ? dateFromFilter.value : '',
            date_to: dateToFilter ? dateToFilter.value : ''
        };
        
        this.currentPage = 1; // Reset to first page
        await this.loadLeads();
        
        console.log('Filters applied:', this.filters);
        this.showNotification('Filters applied successfully!', 'success');
    }
    
    async resetFilters() {
        // Reset form fields
        const statusFilter = document.getElementById('status-filter');
        const searchFilter = document.getElementById('search-filter');
        const dateFromFilter = document.getElementById('date-from');
        const dateToFilter = document.getElementById('date-to');
        
        if (statusFilter) statusFilter.value = 'all';
        if (searchFilter) searchFilter.value = '';
        if (dateFromFilter) dateFromFilter.value = '';
        if (dateToFilter) dateToFilter.value = '';
        
        this.filters = {
            status: 'all',
            search: '',
            date_from: '',
            date_to: ''
        };
        
        this.currentPage = 1;
        await this.loadLeads();
        
        console.log('Filters reset');
        this.showNotification('Filters reset!', 'info');
    }
    
    async refreshData() {
        await this.loadDashboardData();
        this.showNotification('Data refreshed!', 'success');
    }
    
    async refreshStats() {
        try {
            const response = await this.fetchStats();
            if (response.success) {
                this.updateSummaryCards(response.data);
            }
        } catch (error) {
            console.error('Failed to refresh stats:', error);
        }
    }
    
    updatePagination(data) {
        const paginationInfo = document.querySelector('.pagination-info');
        const paginationControls = document.querySelector('.pagination-controls');
        
        this.totalPages = data.pages;
        
        if (paginationInfo) {
            const start = (data.current_page - 1) * data.per_page + 1;
            const end = Math.min(start + data.per_page - 1, data.total);
            paginationInfo.textContent = `Showing ${start} - ${end} of ${data.total} leads`;
        }
        
        if (paginationControls) {
            paginationControls.innerHTML = this.renderPaginationControls(data);
        }
    }
    
    renderPaginationControls(data) {
        const { current_page, pages } = data;
        let controls = '';
        
        // Previous button
        controls += `<button class="btn btn-outline pagination-btn" ${current_page <= 1 ? 'disabled' : ''}>Previous</button>`;
        
        // Page numbers
        const maxVisiblePages = 5;
        let startPage = Math.max(1, current_page - Math.floor(maxVisiblePages / 2));
        let endPage = Math.min(pages, startPage + maxVisiblePages - 1);
        
        if (endPage - startPage < maxVisiblePages - 1) {
            startPage = Math.max(1, endPage - maxVisiblePages + 1);
        }
        
        for (let i = startPage; i <= endPage; i++) {
            const isActive = i === current_page;
            controls += `<button class="btn ${isActive ? 'btn-primary' : 'btn-outline'} pagination-btn">${i}</button>`;
        }
        
        // Ellipsis and last page
        if (endPage < pages) {
            if (endPage < pages - 1) {
                controls += '<span class="pagination-ellipsis">...</span>';
            }
            controls += `<button class="btn btn-outline pagination-btn">${pages}</button>`;
        }
        
        // Next button
        controls += `<button class="btn btn-outline pagination-btn" ${current_page >= pages ? 'disabled' : ''}>Next</button>`;
        
        return controls;
    }
    
    async goToPage(page) {
        if (page < 1 || page > this.totalPages) return;
        
        this.currentPage = page;
        await this.loadLeads();
        this.showNotification(`Navigated to page ${page}`, 'info');
    }
    
    async previousPage() {
        if (this.currentPage > 1) {
            this.currentPage--;
            await this.loadLeads();
        }
    }
    
    async nextPage() {
        if (this.currentPage < this.totalPages) {
            this.currentPage++;
            await this.loadLeads();
        }
    }
    
    showLoading() {
        const summaryCards = document.querySelector('.summary-cards');
        if (summaryCards) {
            summaryCards.classList.add('loading');
        }
    }
    
    hideLoading() {
        const summaryCards = document.querySelector('.summary-cards');
        if (summaryCards) {
            summaryCards.classList.remove('loading');
        }
    }
    
    showTableLoading() {
        const tableContainer = document.querySelector('.table-container');
        if (tableContainer) {
            tableContainer.style.position = 'relative';
            
            // Remove existing loader
            const existingLoader = tableContainer.querySelector('.table-loader');
            if (existingLoader) {
                existingLoader.remove();
            }
            
            // Add loader
            const loader = document.createElement('div');
            loader.className = 'table-loader';
            loader.innerHTML = `
                <div class="loading-state">
                    <div class="loading-spinner"></div>
                    <h3>Loading leads...</h3>
                </div>
            `;
            loader.style.cssText = `
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 255, 255, 0.9);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10;
            `;
            
            tableContainer.appendChild(loader);
        }
    }
    
    hideTableLoading() {
        const loader = document.querySelector('.table-loader');
        if (loader) {
            loader.remove();
        }
    }
    
    showError(message) {
        const tbody = document.querySelector('.leads-table tbody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="error-state">
                        <div class="error-icon">⚠️</div>
                        <h3>Error</h3>
                        <p>${this.escapeHtml(message)}</p>
                        <button class="btn btn-primary" onclick="location.reload()">Retry</button>
                    </td>
                </tr>
            `;
        }
    }
    
    showNotification(message, type = 'info') {
        console.log(`Notification (${type}):`, message);
        
        // Remove existing notifications
        const existingNotifications = document.querySelectorAll('.notification');
        existingNotifications.forEach(notification => notification.remove());
        
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span class="notification-message">${this.escapeHtml(message)}</span>
            <button class="notification-close">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 4 seconds
        setTimeout(() => {
            this.fadeOut(notification, () => notification.remove());
        }, 4000);
        
        // Manual close
        const closeBtn = notification.querySelector('.notification-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                this.fadeOut(notification, () => notification.remove());
            });
        }
    }
    
    fadeOut(element, callback) {
        element.style.opacity = '0';
        setTimeout(() => {
            if (callback) callback();
        }, 300);
    }
    
    // Utility functions
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }
    
    getNonce() {
        // Try to get nonce from meta tag
        const nonceMeta = document.querySelector('meta[name="wp-nonce"]');
        if (nonceMeta) {
            return nonceMeta.getAttribute('content');
        }
        
        // Fallback to global variable if available
        if (typeof wpApiSettings !== 'undefined' && wpApiSettings.nonce) {
            return wpApiSettings.nonce;
        }
        
        // Last resort: try duinavLeadsData
        if (typeof duinavLeadsData !== 'undefined' && duinavLeadsData.nonce) {
            return duinavLeadsData.nonce;
        }
        
        console.warn('WP nonce not found');
        return '';
    }
    
    buildQueryString() {
        const params = new URLSearchParams({
            page: this.currentPage,
            per_page: this.perPage,
            ...this.filters
        });
        
        // Remove empty parameters
        for (const [key, value] of [...params.entries()]) {
            if (!value || value === 'all') {
                params.delete(key);
            }
        }
        
        return params.toString();
    }
    
    // Auto-refresh functionality (optional)
    startAutoRefresh(intervalSeconds = 300) {
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
        }
        
        this.autoRefreshInterval = setInterval(() => {
            this.refreshStats();
        }, intervalSeconds * 1000);
        
        console.log(`Auto-refresh started (${intervalSeconds}s interval)`);
    }
    
    stopAutoRefresh() {
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
            this.autoRefreshInterval = null;
            console.log('Auto-refresh stopped');
        }
    }
    
    // Cleanup on page unload
    destroy() {
        this.stopAutoRefresh();
        // Clear any other resources
    }
}

// Global reference for external access
let leadsDashboardInstance = null;

// Initialize the dashboard when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing dynamic leads dashboard...');
    leadsDashboardInstance = new LeadsDashboard();
    
    // Make it globally accessible
    window.leadsDashboardInstance = leadsDashboardInstance;
});

// Cleanup on page unload
window.addEventListener('beforeunload', () => {
    if (leadsDashboardInstance) {
        leadsDashboardInstance.destroy();
    }
});

// Export for module systems (if used)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = LeadsDashboard;
} 