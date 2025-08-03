/**
 * Dashboard Page JavaScript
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
    setupLessonCheckboxes(); // New functionality
    
    // Add any additional initialization here
    console.log('Dashboard initialized successfully');
}

/**
 * Module expanding/collapsing functionality - FIXED (No Locking)
 */
function setupModuleToggling() {
    const moduleItems = document.querySelectorAll('.module-item');
    
    moduleItems.forEach(moduleElement => {
        moduleElement.addEventListener('click', function(e) {
            // Prevent toggling if clicking on a lesson item or checkbox
            if (e.target.closest('.lesson-item') || e.target.closest('.lesson-checkbox')) {
                return;
            }
            
            toggleModule(moduleElement);
        });
    });
}

function toggleModule(moduleElement) {
    // ALL MODULES CAN BE EXPANDED - NO LOCKING CHECK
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
    
    // Update the percentage text
    const percentageSpan = element.querySelector('span');
    if (percentageSpan) {
        percentageSpan.textContent = percentage + '%';
    }
}

/**
 * Setup lesson checkbox functionality - UPDATED
 */
function setupLessonCheckboxes() {
    document.querySelectorAll('.lesson-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function(e) {
            e.stopPropagation(); // Prevent module toggle
            
            const lessonItem = this.closest('.lesson-item');
            const moduleItem = this.closest('.module-item');
            const moduleId = parseInt(moduleItem.dataset.moduleId);
            const lessonId = parseInt(this.dataset.lessonId);
            
            // Update lesson visual state
            updateLessonState(lessonItem, this.checked);
            
            // Recalculate and update module progress
            updateModuleProgress(moduleItem);
            
            // Recalculate and update overall progress
            updateOverallProgress();
            
            // Save to database
            saveProgressToDatabase(moduleId, lessonId, this.checked);
        });
    });
}

/**
 * Update individual lesson visual state
 */
function updateLessonState(lessonItem, isCompleted) {
    const lessonCheck = lessonItem.querySelector('.lesson-check');
    const checkbox = lessonItem.querySelector('.lesson-checkbox');
    
    if (isCompleted) {
        lessonCheck.classList.add('completed');
        lessonCheck.textContent = '✓';
        lessonItem.classList.add('completed');
    } else {
        lessonCheck.classList.remove('completed');
        // Get lesson number from data attribute
        const lessonId = parseInt(checkbox.dataset.lessonId);
        lessonCheck.textContent = lessonId + 1;
        lessonItem.classList.remove('completed');
    }
}

/**
 * Update module progress based on completed lessons
 */
function updateModuleProgress(moduleItem) {
    const lessons = moduleItem.querySelectorAll('.lesson-item');
    const completedLessons = moduleItem.querySelectorAll('.lesson-checkbox:checked');
    const totalLessons = lessons.length;
    const completedCount = completedLessons.length;
    
    // Calculate percentage
    const percentage = totalLessons > 0 ? Math.round((completedCount / totalLessons) * 100) : 0;
    
    // Update progress bar
    const progressFill = moduleItem.querySelector('.progress-fill');
    if (progressFill) {
        progressFill.style.width = percentage + '%';
    }
    
    // Update lesson count display
    const progressText = moduleItem.querySelector('.module-progress span');
    if (progressText) {
        progressText.textContent = `${completedCount}/${totalLessons}`;
    }
    
    // Update module status
    updateModuleStatus(moduleItem, percentage, completedCount, totalLessons);
    
    // Store progress data on element for overall calculation
    moduleItem.dataset.progress = percentage;
    moduleItem.dataset.completedLessons = completedCount;
    moduleItem.dataset.totalLessons = totalLessons;
}

/**
 * Update module status (completed/current) - SIMPLIFIED (No Locking)
 */
function updateModuleStatus(moduleItem, percentage, completedCount, totalLessons) {
    const statusElement = moduleItem.querySelector('.module-status');
    const moduleIcon = moduleItem.querySelector('.module-icon');
    const moduleId = parseInt(moduleItem.dataset.moduleId);
    
    // Remove existing status classes
    moduleItem.classList.remove('completed', 'current', 'locked');
    statusElement.classList.remove('status-completed', 'status-current', 'status-locked');
    
    if (percentage === 100) {
        // Module completed
        moduleItem.classList.add('completed');
        statusElement.classList.add('status-completed');
        statusElement.textContent = 'Completed';
        moduleIcon.textContent = '✓';
        
    } else if (percentage > 0) {
        // Module in progress
        moduleItem.classList.add('current');
        statusElement.classList.add('status-current');
        statusElement.textContent = 'In Progress';
        moduleIcon.textContent = moduleId;
        
    } else {
        // Module available but not started
        moduleItem.classList.add('current');
        statusElement.classList.add('status-current');
        statusElement.textContent = 'Available';
        moduleIcon.textContent = moduleId;
    }
}

/**
 * Update overall progress indicators
 */
function updateOverallProgress() {
    const allModules = document.querySelectorAll('.module-item');
    let totalModules = allModules.length;
    let completedModules = 0;
    let totalLessons = 0;
    let completedLessons = 0;
    
    allModules.forEach(module => {
        const progress = parseInt(module.dataset.progress) || 0;
        const moduleCompletedLessons = parseInt(module.dataset.completedLessons) || 0;
        const moduleTotalLessons = parseInt(module.dataset.totalLessons) || 0;
        
        if (progress === 100) {
            completedModules++;
        }
        
        totalLessons += moduleTotalLessons;
        completedLessons += moduleCompletedLessons;
    });
    
    // Calculate overall percentage
    const overallPercentage = totalLessons > 0 ? Math.round((completedLessons / totalLessons) * 100) : 0;
    
    // Update progress rings
    updateProgressRingElements(overallPercentage);
    
    // Update module count displays
    updateModuleCountDisplays(completedModules, totalModules);
    
    // Update sidebar stats
    updateSidebarStats(completedModules, totalModules);
}

/**
 * Update all progress ring elements
 */
function updateProgressRingElements(percentage) {
    // Update header progress ring
    const headerRing = document.querySelector('.dashboard-header .progress-ring');
    if (headerRing) {
        headerRing.dataset.percentage = percentage;
        updateProgressRing(headerRing, percentage);
    }
    
    // Update sidebar progress circle
    const sidebarCircle = document.querySelector('.sidebar .progress-circle');
    if (sidebarCircle) {
        sidebarCircle.dataset.percentage = percentage;
        updateProgressRing(sidebarCircle, percentage);
    }
}

/**
 * Update module count displays - FIXED SELECTOR
 */
function updateModuleCountDisplays(completedModules, totalModules) {
    // Update header module count - USE SPECIFIC CLASS
    const headerModuleCount = document.querySelector('.dashboard-header .module-count-text');
    if (headerModuleCount) {
        headerModuleCount.textContent = `${completedModules} of ${totalModules} modules completed`;
    }
}

/**
 * Update sidebar statistics
 */
function updateSidebarStats(completedModules, totalModules) {
    const remainingModules = totalModules - completedModules;
    
    // Update completed count
    const completedStat = document.querySelector('.sidebar .progress-stats .stat:first-child .stat-number');
    if (completedStat) {
        completedStat.textContent = completedModules;
    }
    
    // Update remaining count
    const remainingStat = document.querySelector('.sidebar .progress-stats .stat:last-child .stat-number');
    if (remainingStat) {
        remainingStat.textContent = remainingModules;
    }
}

/**
 * Save progress to database via AJAX
 */
function saveProgressToDatabase(moduleId, lessonId, isCompleted) {
    if (typeof duinavDashboardData === 'undefined') {
        console.warn('Dashboard data not available for AJAX');
        return;
    }
    
    const data = {
        action: 'duinav_ajax_handler',
        action_type: 'update_lesson_progress',
        module_id: moduleId,
        lesson_id: lessonId,
        completed: isCompleted ? 1 : 0,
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
            console.log('Progress saved successfully');
        } else {
            console.error('Error saving progress:', data.message);
        }
    })
    .catch(error => {
        console.error('Network error saving progress:', error);
    });
}

/**
 * Lesson navigation functionality
 */
function setupLessonNavigation() {
    document.querySelectorAll('.lesson-item').forEach(lesson => {
        lesson.addEventListener('click', function(e) {
            // Don't navigate if clicking on checkbox
            if (e.target.closest('.lesson-checkbox')) {
                return;
            }
            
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