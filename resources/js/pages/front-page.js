/**
 * Front Page JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    // Countdown timer
    function updateCountdown() {
        const endTime = Date.now() + (24 * 60 * 60 * 1000); // 24 hours from now
        
        const interval = setInterval(() => {
            const now = Date.now();
            const timeLeft = endTime - now;
            
            if (timeLeft <= 0) {
                clearInterval(interval);
                const display = document.getElementById('countdown');
                if (display) {
                    display.textContent = '00:00:00';
                }
                return;
            }
            
            const hours = Math.floor(timeLeft / (1000 * 60 * 60));
            const minutes = Math.floor((timeLeft % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((timeLeft % (1000 * 60)) / 1000);
            
            const display = document.getElementById('countdown');
            if (display) {
                display.textContent = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
            }
        }, 1000);
    }

    // Initialize countdown
    const countdownElement = document.getElementById('countdown');
    if (countdownElement) {
        updateCountdown();
    }

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            const targetId = this.getAttribute('href');
            if (targetId === '#') return;
            
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                e.preventDefault();
                targetElement.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Fade in animation on scroll
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                // Optionally unobserve after animation
                // observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Observe all elements with fade-in class
    document.querySelectorAll('.fade-in').forEach(el => {
        observer.observe(el);
    });

    // CTA button tracking (optional)
    document.querySelectorAll('.btn-primary, .cta-button').forEach(button => {
        button.addEventListener('click', function() {
            // You can add analytics tracking here
            console.log('CTA clicked:', this.textContent);
        });
    });
});