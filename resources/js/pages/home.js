// Homepage functionality 
(function() {
    'use strict';
    
    const HomePage = {
        init: function() {
            this.bindEvents();
            this.initAnimations();
        },
        
        bindEvents: function() {
            const ctaButtons = document.querySelectorAll('.cta-button');
            ctaButtons.forEach(button => {
                button.addEventListener('click', this.handleCTAClick.bind(this));
            });
        },
        
        handleCTAClick: function(e) {
            e.preventDefault();
            
            const featuresSection = document.querySelector('.features-section');
            if (featuresSection) {
                // Smooth scroll to features
                featuresSection.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
            
            // Track CTA clicks if analytics is available
            if (typeof gtag !== 'undefined') {
                gtag('event', 'click', {
                    event_category: 'CTA',
                    event_label: e.target.textContent
                });
            }
        },
        
        initAnimations: function() {
            // Intersection Observer for scroll animations
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-in');
                        // Unobserve after animation to improve performance
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            });
            
            // Observe feature cards
            const featureCards = document.querySelectorAll('.feature-card');
            featureCards.forEach(card => {
                observer.observe(card);
            });
            
            // Simple fade-in for hero section
            const heroSection = document.querySelector('.hero-section');
            if (heroSection) {
                setTimeout(() => {
                    heroSection.classList.add('fade-in');
                }, 100);
            }
        },
        
        // Utility method for API calls
        makeRequest: function(url, options = {}) {
            const defaultOptions = {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                }
            };
            
            return fetch(url, { ...defaultOptions, ...options })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .catch(error => {
                    console.error('Request failed:', error);
                    throw error;
                });
        }
    };
    
    // Initialize when DOM is ready and we're on the home page
    document.addEventListener('DOMContentLoaded', function() {
        if (document.body.classList.contains('page-home')) {
            HomePage.init();
        }
    });
    
    // Export for potential external use
    window.HomePage = HomePage;
    
})();