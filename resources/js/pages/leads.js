/**
 * Leads Dashboard 
 * File: /resources/js/pages/leads.js
 */

class LeadsDashboard {
    constructor() {
        this.currentPage = 1;
        this.perPage = 20;
        this.filters = {
            status: 'all',
            search: '',
            date_from: '',
            date_to: ''
        };
        
        this.init();
    }
    
    init() {
        console.log('Leads Dashboard initialized (no API mode)');
        
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.bindEvents());
        } else {
            this.bindEvents();
        }
    }
    
    bindEvents() {
        console.log('Binding events...');
        
        // Filter controls
        const applyBtn = document.getElementById('apply-filters');
        const resetBtn = document.getElementById('reset-filters');
        const refreshBtn = document.getElementById('refresh-data');
        
        if (applyBtn) {
            applyBtn.addEventListener('click', () => {
                console.log('Apply filters clicked');
                this.applyFilters();
            });
        }
        
        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                console.log('Reset filters clicked');
                this.resetFilters();
            });
        }
        
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => {
                console.log('Refresh clicked');
                this.showNotification('Data refreshed!', 'success');
            });
        }
        
        // Per page change
        const perPageSelect = document.getElementById('per-page');
        if (perPageSelect) {
            perPageSelect.addEventListener('change', (e) => {
                console.log('Per page changed to:', e.target.value);
                this.perPage = parseInt(e.target.value);
                this.showNotification(`Changed to ${this.perPage} items per page`, 'info');
            });
        }
        
        // Search on enter
        const searchInput = document.getElementById('search-filter');
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    console.log('Search entered:', e.target.value);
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
                const leadId = e.target.dataset.leadId || 'unknown';
                const newStatus = e.target.value;
                console.log(`Status changed for lead ${leadId} to: ${newStatus}`);
                
                // Update visual appearance
                e.target.className = `status-select status-${newStatus}`;
                this.showNotification(`Status updated to ${newStatus}`, 'success');
            }
        });
        
        // View lead details (delegated)
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('view-lead-btn') || 
                e.target.closest('.view-lead-btn')) {
                
                const btn = e.target.classList.contains('view-lead-btn') ? 
                           e.target : e.target.closest('.view-lead-btn');
                const leadId = btn.dataset.leadId || 'sample';
                console.log('View lead details:', leadId);
                this.showSampleModal();
            }
        });
        
        // Pagination buttons (delegated)
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('pagination-btn')) {
                const page = e.target.textContent;
                console.log('Pagination clicked:', page);
                this.showNotification(`Navigated to page ${page}`, 'info');
                
                // Update active state
                document.querySelectorAll('.pagination-btn').forEach(btn => {
                    btn.classList.remove('btn-primary');
                    btn.classList.add('btn-outline');
                });
                e.target.classList.remove('btn-outline');
                e.target.classList.add('btn-primary');
            }
        });
        
        console.log('All events bound successfully!');
    }
    
    applyFilters() {
        const statusFilter = document.getElementById('status-filter');
        const searchFilter = document.getElementById('search-filter');
        const dateFromFilter = document.getElementById('date-from');
        const dateToFilter = document.getElementById('date-to');
        
        const filters = {
            status: statusFilter ? statusFilter.value : 'all',
            search: searchFilter ? searchFilter.value.trim() : '',
            date_from: dateFromFilter ? dateFromFilter.value : '',
            date_to: dateToFilter ? dateToFilter.value : ''
        };
        
        console.log('Filters applied:', filters);
        this.showNotification('Filters applied successfully!', 'success');
    }
    
    resetFilters() {
        // Reset form fields
        const statusFilter = document.getElementById('status-filter');
        const searchFilter = document.getElementById('search-filter');
        const dateFromFilter = document.getElementById('date-from');
        const dateToFilter = document.getElementById('date-to');
        
        if (statusFilter) statusFilter.value = 'all';
        if (searchFilter) searchFilter.value = '';
        if (dateFromFilter) dateFromFilter.value = '';
        if (dateToFilter) dateToFilter.value = '';
        
        console.log('Filters reset');
        this.showNotification('Filters reset!', 'info');
    }
    
    showSampleModal() {
        const modalBody = document.getElementById('modal-body');
        const modalTitle = document.getElementById('modal-title');
        const modalOverlay = document.getElementById('lead-modal-overlay');
        
        if (!modalBody || !modalTitle || !modalOverlay) {
            console.log('Modal elements not found');
            return;
        }
        
        modalTitle.textContent = 'John Smith - Lead Details';
        modalBody.innerHTML = `
            <div class="lead-details-content">
                <div class="lead-header">
                    <div class="lead-avatar-large">
                        <img src="https://via.placeholder.com/80" alt="John Smith" class="avatar">
                    </div>
                    <div class="lead-info">
                        <h3>John Smith</h3>
                        <p class="lead-id">Lead ID: #001</p>
                        <div class="status-badge status-new">New</div>
                    </div>
                </div>
                
                <div class="lead-details-grid">
                    <div class="detail-section">
                        <h4>Contact Information</h4>
                        <div class="detail-item">
                            <label>Email:</label>
                            <span><a href="mailto:john@example.com">john@example.com</a></span>
                        </div>
                        <div class="detail-item">
                            <label>Phone:</label>
                            <span><a href="tel:+1234567890">+1 (234) 567-890</a></span>
                        </div>
                    </div>
                    
                    <div class="detail-section">
                        <h4>Lead Information</h4>
                        <div class="detail-item">
                            <label>Course Interest:</label>
                            <span>Web Development Bootcamp</span>
                        </div>
                        <div class="detail-item">
                            <label>Source:</label>
                            <span>Website Form</span>
                        </div>
                        <div class="detail-item">
                            <label>Created:</label>
                            <span>Dec 15, 2024 at 2:30 PM</span>
                        </div>
                    </div>
                    
                    <div class="detail-section full-width">
                        <h4>Notes</h4>
                        <div class="notes-content">
                            Interested in full-stack development. Has some HTML/CSS experience but wants to learn JavaScript and backend technologies.
                        </div>
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button class="btn btn-primary" onclick="window.open('mailto:john@example.com', '_blank')">
                        <span class="icon">✉️</span> Send Email
                    </button>
                    <button class="btn btn-secondary" onclick="window.open('tel:+1234567890', '_self')">
                        <span class="icon">📞</span> Call
                    </button>
                </div>
            </div>
        `;
        
        modalOverlay.style.display = 'flex';
        
        // Fade in animation
        modalOverlay.style.opacity = '0';
        setTimeout(() => {
            modalOverlay.style.opacity = '1';
        }, 10);
        
        console.log('Sample modal displayed');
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
    
    showNotification(message, type = 'info') {
        console.log(`Notification (${type}):`, message);
        
        // Remove existing notifications
        const existingNotifications = document.querySelectorAll('.notification');
        existingNotifications.forEach(notification => notification.remove());
        
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span class="notification-message">${message}</span>
            <button class="notification-close">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            this.fadeOut(notification, () => notification.remove());
        }, 3000);
        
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
}

// Initialize the dashboard when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing leads dashboard...');
    new LeadsDashboard();
});