// Staggered Pop-up Animation for Cards
(function() {
    'use strict';
    
    const PopUpAnimation = {
        init: function() {
            this.setupPopUpAnimation();
        },
        
        setupPopUpAnimation: function() {
            // Find all elements that should pop up
            const popUpElements = document.querySelectorAll('.fade-in');
            
            if (popUpElements.length === 0) {
                console.log('No .fade-in elements found'); // Debug
                return;
            }
            
            // Observer to trigger pop-up when elements come into view
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        this.animateGroup(entry.target);
                        // Stop observing this element
                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.1, // Trigger when 10% visible
                rootMargin: '0px 0px -50px 0px'
            });
            
            // Group elements by their parent container
            const containers = this.groupElementsByContainer(popUpElements);
            
            // Start observing the first element in each container
            containers.forEach(container => {
                if (container.elements.length > 0) {
                    observer.observe(container.elements[0]);
                }
            });
        },
        
        groupElementsByContainer: function(elements) {
            const containers = new Map();
            
            elements.forEach(element => {
                const parent = element.parentElement;
                
                if (!containers.has(parent)) {
                    containers.set(parent, { elements: [] });
                }
                
                containers.get(parent).elements.push(element);
            });
            
            return Array.from(containers.values());
        },
        
        animateGroup: function(triggerElement) {
            // Find all sibling elements with fade-in class
            const parent = triggerElement.parentElement;
            const siblings = parent.querySelectorAll('.fade-in');
            
            // Animate each element with a staggered delay
            siblings.forEach((element, index) => {
                setTimeout(() => {
                    element.classList.add('visible');
                }, index * 450); // 150ms delay between each element
            });
        }
    };
    
    // Start when page loads
    document.addEventListener('DOMContentLoaded', function() {
        // Only run on homepage
        if (document.body.classList.contains('page-home') || 
            document.body.classList.contains('home')) {
            PopUpAnimation.init();
        }
    });
    
})();