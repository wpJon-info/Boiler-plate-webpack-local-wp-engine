// Dashboard functionality 
(function() {
    'use strict';
    
    const Dashboard = {
        data: {
            stats: {},
            refreshing: false
        },
        
        init: function() {
            this.bindEvents();
            this.loadDashboardData();
            this.initCharts();
        },
        
        bindEvents: function() {
            // Navigation items
            const navItems = document.querySelectorAll('.nav-item');
            navItems.forEach(item => {
                item.addEventListener('click', this.handleNavClick.bind(this));
            });
            
            // Refresh button
            const refreshBtn = document.querySelector('.data-refresh');
            if (refreshBtn) {
                refreshBtn.addEventListener('click', this.refreshData.bind(this));
            }
            
            // Sidebar toggle for mobile
            const sidebarToggle = document.querySelector('.sidebar-toggle');
            if (sidebarToggle) {
                sidebarToggle.addEventListener('click', this.toggleSidebar.bind(this));
            }
            
            // Auto-refresh every 5 minutes
            setInterval(() => {
                this.refreshData();
            }, 300000);
        },
        
        handleNavClick: function(e) {
            // Remove active class from all nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Add active class to clicked item
            e.currentTarget.classList.add('active');
            
            // Load content for selected section
            const section = e.currentTarget.dataset.section;
            this.loadSection(section);
        },
        
        loadSection: function(sectionName) {
            console.log(`Loading section: ${sectionName}`);
            
            // Hide all content sections
            document.querySelectorAll('.dashboard-section').forEach(section => {
                section.style.display = 'none';
            });
            
            // Show selected section
            const targetSection = document.querySelector(`[data-section="${sectionName}"]`);
            if (targetSection) {
                targetSection.style.display = 'block';
            }
        },
        
        toggleSidebar: function() {
            const sidebar = document.querySelector('.dashboard-sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
            }
        },
        
        loadDashboardData: function() {
            // Show loading state
            this.showLoadingState();
            
            // Make AJAX request to get dashboard data
            if (typeof duinavAjax !== 'undefined') {
                const formData = new FormData();
                formData.append('action', 'duinav_ajax_handler');
                formData.append('action_type', 'dashboard_data');
                formData.append('nonce', duinavAjax.nonce);
                
                fetch(duinavAjax.ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.updateDashboardStats(data.data);
                    } else {
                        console.error('Failed to load dashboard data');
                    }
                })
                .catch(error => {
                    console.error('Error loading dashboard data:', error);
                })
                .finally(() => {
                    this.hideLoadingState();
                });
            }
        },
        
        refreshData: function() {
            if (this.data.refreshing) return;
            
            this.data.refreshing = true;
            const refreshBtn = document.querySelector('.data-refresh');
            
            if (refreshBtn) {
                refreshBtn.classList.add('spinning');
                refreshBtn.disabled = true;
            }
            
            // Simulate refresh delay
            setTimeout(() => {
                this.loadDashboardData();
                this.data.refreshing = false;
                
                if (refreshBtn) {
                    refreshBtn.classList.remove('spinning');
                    refreshBtn.disabled = false;
                }
            }, 1000);
        },
        
        updateDashboardStats: function(stats) {
            // Update stat cards
            Object.keys(stats).forEach(key => {
                const statElement = document.querySelector(`[data-stat="${key}"]`);
                if (statElement) {
                    const numberElement = statElement.querySelector('.stat-number');
                    if (numberElement) {
                        this.animateNumber(numberElement, stats[key]);
                    }
                }
            });
            
            this.data.stats = stats;
        },
        
        animateNumber: function(element, targetNumber) {
            const startNumber = parseInt(element.textContent) || 0;
            const duration = 1000;
            const startTime = Date.now();
            
            const updateNumber = () => {
                const elapsed = Date.now() - startTime;
                const progress = Math.min(elapsed / duration, 1);
                
                const currentNumber = Math.floor(startNumber + (targetNumber - startNumber) * progress);
                element.textContent = currentNumber.toLocaleString();
                
                if (progress < 1) {
                    requestAnimationFrame(updateNumber);
                }
            };
            
            updateNumber();
        },
        
        showLoadingState: function() {
            const loadingElements = document.querySelectorAll('.loading-placeholder');
            loadingElements.forEach(el => el.style.display = 'block');
        },
        
        hideLoadingState: function() {
            const loadingElements = document.querySelectorAll('.loading-placeholder');
            loadingElements.forEach(el => el.style.display = 'none');
        },
        
        initCharts: function() {
            // Initialize charts if Chart.js is available
            const chartCanvas = document.getElementById('statsChart');
            if (chartCanvas && typeof Chart !== 'undefined') {
                const ctx = chartCanvas.getContext('2d');
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                        datasets: [{
                            label: 'Stats',
                            data: [12, 19, 3, 5, 2, 3],
                            borderColor: '#3498db',
                            backgroundColor: 'rgba(52, 152, 219, 0.1)'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
            }
        }
    };
    
    // Initialize when DOM is ready and we're on the dashboard page
    document.addEventListener('DOMContentLoaded', function() {
        if (document.body.classList.contains('page-dashboard')) {
            Dashboard.init();
        }
    });
    
    // Export for external use
    window.Dashboard = Dashboard;
    
})();