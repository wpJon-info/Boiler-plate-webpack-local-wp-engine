/**
 * Dashboard Page JavaScript
 * Handles dashboard interactions and progress updates
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
});

/**
 * Initialize all dashboard functionality
 */
function initializeDashboard() {
    setupModuleToggling();
    updateProgressRings();
    setupLessonNavigation();
    setupQuickActions();
    setupContinueLearning();
    setupUserDropdown();
    
    // Add any additional initialization here
    console.log('Dashboard initialized successfully');
}

/**
 * Module expanding/collapsing functionality
 */
function setupModuleToggling() {
    const moduleItems = document.querySelectorAll('.module-item');
    
    moduleItems.forEach(moduleElement => {
        moduleElement.addEventListener('click', function(e) {
            // Prevent toggling if clicking on a lesson item
            if (e.target.closest('.lesson-item')) {
                return;
            }
            
            toggleModule(moduleElement);
        });
    });
}

function toggleModule(moduleElement) {
    // Only allow expanding for completed or current modules
    if (moduleElement.classList.contains('locked')) {
        return;
    }

    // Close all other expanded modules
    document.querySelectorAll('.module-item.expanded').forEach(item => {
        if (item !== moduleElement) {
            item.classList.remove('expanded');
        }
    });

    // Toggle current module
    moduleElement.classList.toggle('expanded');
}

/**
 * Update progress rings based on data attributes
 */
function updateProgressRings() {
    const progressRings = document.querySelectorAll('.progress-ring[data-percentage]');
    const progressCircles = document.querySelectorAll('.progress-circle[data-percentage]');
    
    progressRings.forEach(ring => {
        const percentage = parseInt(ring.dataset.percentage) || 0;
        updateProgressRing(ring, percentage);
    });

    progressCircles.forEach(circle => {
        const percentage = parseInt(circle.dataset.percentage) || 0;
        updateProgressRing(circle, percentage);
    });
}

function updateProgressRing(element, percentage) {
    const degrees = (percentage / 100) * 360;
    element.style.background = `conic-gradient(#3b82f6 0deg ${degrees}deg, #e5e7eb ${degrees}deg 360deg)`;
}

/**
 * Lesson navigation functionality
 */
function setupLessonNavigation() {
    document.querySelectorAll('.lesson-item').forEach(lesson => {
        lesson.addEventListener('click', function(e) {
            e.stopPropagation(); // Prevent module toggle
            
            const lessonCheck = this.querySelector('.lesson-check');
            const lessonTitle = this.querySelector('.lesson-title');
            
            if (!lessonCheck.classList.contains('completed')) {
                // Navigate to lesson content or handle lesson click
                console.log('Navigate to lesson:', lessonTitle.textContent);
                
                // You can add actual navigation logic here
                // For example: window.location.href = '/lesson/' + lessonId;
            }
        });
    });
}

/**
 * Quick actions navigation
 */
function setupQuickActions() {
    document.querySelectorAll('.quick-actions a').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Remove active class from all links
            document.querySelectorAll('.quick-actions a').forEach(l => l.classList.remove('active'));
            
            // Add active class to clicked link
            this.classList.add('active');
            
            // Handle navigation based on the link
            const linkText = this.textContent.trim();
            console.log('Quick action clicked:', linkText);
            
            // Add your navigation logic here
            switch(linkText) {
                case '📚 Course Overview':
                    // Already on this page
                    break;
                case '📋 Assessment Results':
                    // Navigate to assessment results
                    break;
                case '📁 My Documents':
                    // Navigate to documents
                    break;
                case '🔗 Resource Links':
                    // Navigate to resources
                    break;
                case '📞 Attorney Directory':
                    // Navigate to attorney directory
                    break;
                case '❓ Get Help':
                    // Navigate to help
                    break;
            }
        });
    });
}

/**
 * Handle continue learning button
 */
function setupContinueLearning() {
    const continueBtn = document.querySelector('.btn-continue');
    if (continueBtn) {
        continueBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Find the current module and navigate to it
            const currentModule = document.querySelector('.module-item.current');
            if (currentModule) {
                currentModule.scrollIntoView({ behavior: 'smooth' });
                
                // Expand the module if it has lessons
                if (currentModule.querySelector('.module-details')) {
                    currentModule.classList.add('expanded');
                }
            }
        });
    }
}

/**
 * Setup user avatar dropdown functionality
 */
function setupUserDropdown() {
    const avatarButton = document.getElementById('userAvatarButton');
    const dropdown = document.getElementById('userDropdown');
    
    if (!avatarButton || !dropdown) return;
    
    // Toggle dropdown on avatar click
    avatarButton.addEventListener('click', function(e) {
        e.stopPropagation();
        dropdown.classList.toggle('show');
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!avatarButton.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.remove('show');
        }
    });
    
    // Close dropdown on escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            dropdown.classList.remove('show');
        }
    });
}

/**
 * Update progress based on user interactions
 */
function updateUserProgress(moduleId, lessonCompleted = false) {
    // This would typically make an AJAX call to update progress in the database
    if (typeof duinavDashboardData !== 'undefined') {
        const data = {
            action: 'duinav_ajax_handler',
            action_type: 'update_progress',
            module_id: moduleId,
            lesson_completed: lessonCompleted,
            nonce: duinavDashboardData.nonce
        };
        
        fetch(duinavDashboardData.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI based on new progress
                console.log('Progress updated successfully');
            }
        })
        .catch(error => {
            console.error('Error updating progress:', error);
        });
    }
}