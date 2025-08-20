/**
 * WooCommerce AJAX JavaScript (Vanilla JS)
 * Handles frontend interactions for user upgrades
 */

(function() {
    'use strict';

    // Wait for DOM to be ready
    document.addEventListener('DOMContentLoaded', function() {
        // Check upgrade status on dashboard
        if (document.body.classList.contains('page-template-page-dashboard')) {
            checkUpgradeStatus();
        }
        
        // Handle upgrade button clicks
        document.addEventListener('click', function(e) {
            if (e.target.matches('.btn-upgrade, .upgrade-cta')) {
                // If it's a regular link to checkout, let it work normally
                if (e.target.href && e.target.href.includes('/checkout')) {
                    return;
                }
                
                e.preventDefault();
                addUpgradeToCart(e.target);
            }
        });
        
        // Handle coupon form submission
        const couponForm = document.getElementById('duinav-coupon-form');
        if (couponForm) {
            couponForm.addEventListener('submit', function(e) {
                e.preventDefault();
                applyCoupon();
            });
        }
        
        // Check order status on success page
        if (document.body.classList.contains('woocommerce-order-received')) {
            checkOrderCompletion();
        }
    });

    /**
     * Make AJAX request
     */
    function ajaxRequest(action, data = {}) {
        const formData = new FormData();
        formData.append('action', action);
        formData.append('nonce', duinav_wc_ajax.nonce);
        
        // Add any additional data
        for (const key in data) {
            formData.append(key, data[key]);
        }
        
        return fetch(duinav_wc_ajax.ajax_url, {
            method: 'POST',
            body: formData
        }).then(response => response.json());
    }

    /**
     * Check user's upgrade status
     */
    function checkUpgradeStatus() {
        ajaxRequest('duinav_check_upgrade_status')
            .then(response => {
                if (response.success) {
                    const data = response.data;
                    
                    // Update UI based on status
                    if (data.is_user_b) {
                        const upgradePrompts = document.querySelectorAll('.upgrade-prompt');
                        upgradePrompts.forEach(el => el.style.display = 'none');
                        
                        const lockedContent = document.querySelectorAll('.locked-content');
                        lockedContent.forEach(el => {
                            el.classList.remove('locked');
                            el.classList.add('unlocked');
                        });
                    } else if (data.has_pending_order) {
                        showNotification('You have a pending upgrade order. Please complete payment to unlock full access.', 'info');
                    }
                }
            })
            .catch(error => console.error('Error checking upgrade status:', error));
    }

    /**
     * Add upgrade product to cart
     */
    function addUpgradeToCart(button) {
        const originalText = button.textContent;
        button.textContent = duinav_wc_ajax.i18n.processing;
        button.disabled = true;
        
        ajaxRequest('duinav_add_upgrade_to_cart')
            .then(response => {
                if (response.success) {
                    showNotification('Upgrade added to cart! Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = response.data.redirect;
                    }, 1000);
                } else {
                    showNotification(response.data.message || duinav_wc_ajax.i18n.error, 'error');
                    
                    if (response.data.redirect) {
                        setTimeout(() => {
                            window.location.href = response.data.redirect;
                        }, 2000);
                    }
                }
            })
            .catch(error => {
                showNotification(duinav_wc_ajax.i18n.error, 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                button.textContent = originalText;
                button.disabled = false;
            });
    }

    /**
     * Apply coupon code
     */
    function applyCoupon() {
        const couponInput = document.getElementById('duinav-coupon-code');
        const couponCode = couponInput ? couponInput.value.trim() : '';
        
        if (!couponCode) {
            showNotification('Please enter a coupon code', 'error');
            return;
        }
        
        const applyButton = document.querySelector('#duinav-coupon-form button');
        if (applyButton) {
            applyButton.disabled = true;
            applyButton.textContent = duinav_wc_ajax.i18n.processing;
        }
        
        ajaxRequest('duinav_apply_coupon', { coupon_code: couponCode })
            .then(response => {
                if (response.success) {
                    showNotification(response.data.message, 'success');
                    
                    // Update displayed totals if they exist
                    const cartTotal = document.querySelector('.cart-total');
                    if (cartTotal && response.data.cart_total) {
                        cartTotal.textContent = response.data.cart_total;
                    }
                } else {
                    showNotification(response.data || 'Invalid coupon code', 'error');
                }
            })
            .catch(error => {
                showNotification(duinav_wc_ajax.i18n.error, 'error');
                console.error('Error:', error);
            })
            .finally(() => {
                if (applyButton) {
                    applyButton.disabled = false;
                    applyButton.textContent = 'Apply';
                }
            });
    }

    /**
     * Check order completion status
     */
    function checkOrderCompletion() {
        let checkCount = 0;
        const maxChecks = 10;
        
        const checkStatus = () => {
            ajaxRequest('duinav_check_order_status')
                .then(response => {
                    if (response.success && response.data.user_is_b) {
                        showNotification(duinav_wc_ajax.i18n.upgrade_complete, 'success');
                        setTimeout(() => {
                            window.location.href = duinav_wc_ajax.dashboard_url;
                        }, 2000);
                    } else if (checkCount < maxChecks) {
                        checkCount++;
                        setTimeout(checkStatus, 3000); // Check again in 3 seconds
                    }
                })
                .catch(error => console.error('Error checking order status:', error));
        };
        
        // Start checking after 2 seconds
        setTimeout(checkStatus, 2000);
    }

    /**
     * Show notification message
     */
    function showNotification(message, type = 'info') {
        // Remove any existing notifications
        const existingNotifications = document.querySelectorAll('.duinav-notification');
        existingNotifications.forEach(el => el.remove());
        
        // Create new notification
        const notification = document.createElement('div');
        notification.className = `duinav-notification duinav-notification-${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            background: ${type === 'success' ? '#00a651' : type === 'error' ? '#e74c3c' : '#3498db'};
            color: white;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            z-index: 9999;
            max-width: 300px;
            animation: slideIn 0.3s ease-out;
        `;
        notification.textContent = message;
        
        // Add animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
        
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease-in';
            notification.style.animationFillMode = 'forwards';
            setTimeout(() => notification.remove(), 300);
        }, 5000);
    }

    // Expose functions to global scope if needed
    window.duinavCheckUpgradeStatus = checkUpgradeStatus;
    window.duinavAddUpgradeToCart = addUpgradeToCart;

})();