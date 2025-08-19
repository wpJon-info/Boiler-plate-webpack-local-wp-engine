/**
 * Upgrade Page JavaScript
 * Handles upgrade page interactions and payment button clicks
 */

console.log("js file loading")

document.addEventListener('DOMContentLoaded', function() {
    // Get all upgrade buttons
    const upgradeButtons = document.querySelectorAll('.btn-upgrade');
    const loginOverlay = document.getElementById('loginOverlay');
    
    // Smooth scroll to pricing section
    const pricingLinks = document.querySelectorAll('a[href="#pricing"]');
    pricingLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const pricingSection = document.getElementById('pricing');
            if (pricingSection) {
                pricingSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });
    
    // Handle upgrade button clicks
    upgradeButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get price from button data attribute
            const price = this.getAttribute('data-price') || '97';
            
            // Check if user is logged in (you'll need to pass this from PHP)
            const isLoggedIn = document.body.classList.contains('logged-in');
            
            if (!isLoggedIn) {
                // Show login overlay
                if (loginOverlay) {
                    loginOverlay.style.display = 'flex';
                }
                return;
            }
            
            // If logged in, proceed with payment
            handlePayment(price);
        });
    });
    
    // Close login overlay when clicking outside
    if (loginOverlay) {
        loginOverlay.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });
    }
    
    // Handle payment (placeholder for now)
    function handlePayment(price) {
        console.log('Processing payment for $' + price);
        
        // Show loading state
        const button = event.target;
        const originalText = button.textContent;
        button.textContent = 'Processing...';
        button.disabled = true;
        
        // This is where you'll integrate with your payment processor
        // For now, just simulate a payment process
        setTimeout(() => {
            // In production, this would be the callback from your payment processor
            alert('Payment integration will be implemented here. Price: $' + price);
            
            // Reset button
            button.textContent = originalText;
            button.disabled = false;
        }, 1000);
    }
    
    // Track which module/lesson user came from
    const urlParams = new URLSearchParams(window.location.search);
    const fromModule = urlParams.get('from');
    const fromState = urlParams.get('state');
    
    if (fromModule || fromState) {
        // Track this for analytics or personalization
        console.log('User came from:', { module: fromModule, state: fromState });
        
        // You could highlight specific benefits based on what they tried to access
        highlightRelevantBenefits(fromModule);
    }
    
    // Highlight benefits based on what user tried to access
    function highlightRelevantBenefits(moduleId) {
        // Add visual emphasis to relevant features
        const relevantFeatures = {
            '3': ['DMV Hearing Prep', 'Court Appearance Guidance'],
            '4': ['Legal Document Templates', 'Attorney Directory'],
            '5': ['Insurance & SR-22 Help', 'Cost Calculators'],
            // Add more module mappings as needed
        };
        
        if (relevantFeatures[moduleId]) {
            relevantFeatures[moduleId].forEach(feature => {
                // Find and highlight matching features
                const featureCards = document.querySelectorAll('.feature-card h3');
                featureCards.forEach(card => {
                    if (card.textContent.includes(feature)) {
                        card.closest('.feature-card').classList.add('highlight-feature');
                    }
                });
            });
        }
    }
    
    // Add animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -100px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
            }
        });
    }, observerOptions);
    
    // Observe all feature cards and testimonials
    document.querySelectorAll('.feature-card, .testimonial, .faq-item').forEach(el => {
        observer.observe(el);
    });
});