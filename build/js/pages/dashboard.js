/******/ (() => { // webpackBootstrap
/*!*****************************************!*\
  !*** ./resources/js/pages/dashboard.js ***!
  \*****************************************/
/******/(() => {
  // webpackBootstrap
  /*!*****************************************!*\
    !*** ./resources/js/pages/dashboard.js ***!
    \*****************************************/
  /**
   * Dashboard Page JavaScript - Updated for CPT Integration and Progress Sync
   */

  document.addEventListener('DOMContentLoaded', function () {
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
    setupLessonCheckboxes();
    fixInitialModuleStates(); // Fix module states on page load

    checkForProgressUpdates(); // Check for updates from single lesson page
    setupProgressUpdateListener(); // Listen for ongoing updates

    console.log('Dashboard initialized successfully with CPT integration and progress sync');
  }

  /**
   * Check for progress updates from single lesson page
   */
  function checkForProgressUpdates() {
    const updates = JSON.parse(sessionStorage.getItem('duinav_progress_updates') || '{}');
    Object.values(updates).forEach(update => {
      // Find the module element
      const moduleElement = document.querySelector(`.module-item[data-module-id="${update.moduleId}"]`);
      if (moduleElement) {
        // Find the corresponding checkbox - use lesson index as the data-lesson-id
        const checkboxes = moduleElement.querySelectorAll('.lesson-checkbox');
        const targetCheckbox = checkboxes[update.lessonIndex];
        if (targetCheckbox) {
          // Update the checkbox state if it's different
          if (targetCheckbox.checked !== update.completed) {
            targetCheckbox.checked = update.completed;

            // Update visual states
            const lessonItem = targetCheckbox.closest('.lesson-item');
            updateLessonState(lessonItem, update.completed);
            updateModuleProgress(moduleElement);
            updateOverallProgress();
            console.log(`Updated lesson ${update.lessonIndex} in module ${update.moduleId} to ${update.completed ? 'completed' : 'incomplete'}`);
          }
        }
      }
    });

    // Clear the updates after processing
    if (Object.keys(updates).length > 0) {
      sessionStorage.removeItem('duinav_progress_updates');
      showNotification('Progress synced from lesson page', 'success');
    }
  }

  /**
   * Listen for when user returns to dashboard or has multiple tabs
   */
  function setupProgressUpdateListener() {
    // Check for updates when page gains focus (user switches tabs)
    window.addEventListener('focus', checkForProgressUpdates);

    // Also check periodically in case user has multiple tabs open
    setInterval(checkForProgressUpdates, 5000); // Check every 5 seconds
  }

  /**
   * Module expanding/collapsing functionality
   */
  function setupModuleToggling() {
    const moduleItems = document.querySelectorAll('.module-item');
    moduleItems.forEach(moduleElement => {
      moduleElement.addEventListener('click', function (e) {
        // Prevent toggling if clicking on a lesson item, checkbox, button, or if module is locked
        if (e.target.closest('.lesson-item') || e.target.closest('.lesson-checkbox') || e.target.closest('.btn-view-course') || e.target.closest('.checkbox-label') || this.classList.contains('locked')) {
          return;
        }
        toggleModule(moduleElement);
      });
    });
  }
  function toggleModule(moduleElement) {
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
    const degrees = percentage / 100 * 360;
    element.style.background = `conic-gradient(#3b82f6 0deg ${degrees}deg, #e5e7eb ${degrees}deg 360deg)`;

    // Update the percentage text
    const percentageSpan = element.querySelector('span');
    if (percentageSpan) {
      percentageSpan.textContent = percentage + '%';
    }
  }

  /**
   * Setup lesson checkbox functionality - Updated for CPT structure
   */
  function setupLessonCheckboxes() {
    document.querySelectorAll('.lesson-checkbox').forEach(checkbox => {
      checkbox.addEventListener('change', function (e) {
        e.stopPropagation(); // Prevent module toggle

        const lessonItem = this.closest('.lesson-item');
        const moduleItem = this.closest('.module-item');

        // Check if moduleItem exists
        if (!moduleItem) {
          console.error('Module item not found');
          return;
        }
        const moduleId = parseInt(moduleItem.dataset.moduleId);
        const lessonId = parseInt(this.dataset.lessonId);

        // Show loading state
        moduleItem.classList.add('updating');

        // Update lesson visual state
        updateLessonState(lessonItem, this.checked);

        // Recalculate and update module progress
        updateModuleProgress(moduleItem);

        // Recalculate and update overall progress
        updateOverallProgress();

        // Save to database with proper error handling
        saveProgressToDatabase(moduleId, lessonId, this.checked).then(() => {
          console.log('Progress saved successfully');
        }).catch(error => {
          console.error('Error saving progress:', error);
          // Revert the checkbox state on error
          this.checked = !this.checked;
          updateLessonState(lessonItem, this.checked);
          updateModuleProgress(moduleItem);
          updateOverallProgress();
        }).finally(() => {
          // Always remove loading state
          moduleItem.classList.remove('updating');
        });
      });
    });
  }

  /**
   * Update individual lesson visual state
   */
  function updateLessonState(lessonItem, isCompleted) {
    if (isCompleted) {
      lessonItem.classList.add('completed');
    } else {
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
    const percentage = totalLessons > 0 ? Math.round(completedCount / totalLessons * 100) : 0;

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
   * Update module status (completed/current/available) - FIXED
   */
  function updateModuleStatus(moduleItem, percentage, completedCount, totalLessons) {
    const statusElement = moduleItem.querySelector('.module-status');
    const moduleIcon = moduleItem.querySelector('.module-icon');
    const moduleId = parseInt(moduleItem.dataset.moduleId);

    // Don't update if module is locked or coming soon
    if (moduleItem.classList.contains('locked') || moduleItem.classList.contains('coming_soon')) {
      return;
    }

    // Remove existing status classes
    moduleItem.classList.remove('completed', 'current', 'available');
    statusElement.classList.remove('status-completed', 'status-current', 'status-available');

    // Special check: if no checkboxes are marked at all, ensure module number is shown
    if (completedCount === 0) {
      moduleItem.classList.add('available');
      statusElement.classList.add('status-available');
      statusElement.textContent = 'Available';
      moduleIcon.textContent = moduleId; // Always show module number when nothing is checked
      moduleIcon.style.background = ''; // Remove inline style to use CSS
    } else if (percentage === 100) {
      // Module completed
      moduleItem.classList.add('completed');
      statusElement.classList.add('status-completed');
      statusElement.textContent = 'Completed';
      moduleIcon.textContent = '✓';
      moduleIcon.style.background = ''; // Remove inline style to use CSS
    } else {
      // Module in progress (some lessons checked but not all)
      moduleItem.classList.add('current');
      statusElement.classList.add('status-current');
      statusElement.textContent = 'In Progress';
      moduleIcon.textContent = moduleId; // Show module number when in progress
      moduleIcon.style.background = ''; // Remove inline style to use CSS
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
    const overallPercentage = totalLessons > 0 ? Math.round(completedLessons / totalLessons * 100) : 0;

    // Update progress rings
    updateProgressRingElements(overallPercentage);

    // Update module count displays
    updateModuleCountDisplays(completedModules, totalModules);

    // Update sidebar stats
    updateSidebarStats(completedModules, totalModules);

    // Update next steps if all lessons are completed
    updateNextSteps(completedLessons, totalLessons);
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
   * Update module count displays
   */
  function updateModuleCountDisplays(completedModules, totalModules) {
    // Update header module count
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
   * Update next steps section based on progress
   */
  function updateNextSteps(completedLessons, totalLessons) {
    const nextStepsSection = document.querySelector('.next-steps');
    const continueBtn = nextStepsSection?.querySelector('.btn-continue');
    const nextStepsText = nextStepsSection?.querySelector('p');
    if (!nextStepsSection) return;
    if (completedLessons === totalLessons && totalLessons > 0) {
      // All lessons completed
      if (nextStepsText) {
        nextStepsText.textContent = 'Congratulations! You have completed all available lessons. Check back for new content.';
      }
      if (continueBtn) {
        continueBtn.textContent = 'All Lessons Complete ✓';
        continueBtn.classList.add('disabled');
        continueBtn.removeAttribute('href');
      }
    }
  }

  /**
   * Save progress to database via AJAX - Updated for better error handling
   */
  function saveProgressToDatabase(moduleId, lessonId, isCompleted) {
    console.log('Attempting to save progress:', {
      moduleId,
      lessonId,
      isCompleted
    });
    if (typeof duinavDashboardData === 'undefined') {
      console.error('CRITICAL: duinavDashboardData is not defined!');
      console.warn('Dashboard data not available for AJAX');
      showNotification('Error: AJAX configuration missing', 'error');
      return Promise.reject('Dashboard data not available');
    }
    console.log('AJAX URL:', duinavDashboardData.ajaxurl);
    console.log('Nonce:', duinavDashboardData.nonce);
    const data = {
      action: 'duinav_ajax_handler',
      action_type: 'update_lesson_progress',
      module_id: moduleId,
      lesson_id: lessonId,
      completed: isCompleted ? 1 : 0,
      nonce: duinavDashboardData.nonce
    };
    console.log('Sending data:', data);
    return fetch(duinavDashboardData.ajaxurl, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: new URLSearchParams(data)
    }).then(response => response.json()).then(data => {
      console.log('Server response:', data);
      if (data.success) {
        console.log('Progress saved successfully');
        showNotification('Progress saved successfully', 'success');
        return data;
      } else {
        console.error('Error saving progress:', data.message);
        showNotification('Error saving progress: ' + (data.message || 'Unknown error'), 'error');
        throw new Error(data.message || 'Unknown error');
      }
    }).catch(error => {
      console.error('Network error saving progress:', error);
      showNotification('Network error saving progress', 'error');
      throw error;
    });
  }

  /**
   * Show notification to user
   */
  function showNotification(message, type = 'info') {
    // Remove any existing notifications
    const existingNotification = document.querySelector('.notification');
    if (existingNotification) {
      existingNotification.remove();
    }

    // Create notification element
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.textContent = message;

    // Add to page
    document.body.appendChild(notification);

    // Show notification
    setTimeout(() => {
      notification.style.transform = 'translateX(0)';
    }, 100);

    // Hide notification after 3 seconds
    setTimeout(() => {
      notification.style.transform = 'translateX(400px)';
      setTimeout(() => {
        if (notification.parentNode) {
          notification.parentNode.removeChild(notification);
        }
      }, 300);
    }, 3000);
  }

  /**
   * Lesson navigation functionality - Updated for new structure
   */
  function setupLessonNavigation() {
    // Remove any click handlers on lesson items since only the button should navigate
    document.querySelectorAll('.lesson-item').forEach(lesson => {
      // Remove any existing click handlers
      lesson.style.cursor = 'default';
    });

    // The View Course buttons already have href attributes, so they'll work naturally
  }

  /**
   * Quick actions navigation
   */
  function setupQuickActions() {
    document.querySelectorAll('.quick-actions a').forEach(link => {
      link.addEventListener('click', function (e) {
        e.preventDefault();

        // Remove active class from all links
        document.querySelectorAll('.quick-actions a').forEach(l => l.classList.remove('active'));

        // Add active class to clicked link
        this.classList.add('active');

        // Handle navigation based on the link
        const linkText = this.textContent.trim();
        console.log('Quick action clicked:', linkText);

        // Add your navigation logic here
        switch (linkText) {
          case '📚 Course Overview':
            // Already on this page
            break;
          case '📋 Assessment Results':
            // Navigate to assessment results
            showNotification('Assessment results coming soon', 'info');
            break;
          case '📁 My Documents':
            // Navigate to documents
            showNotification('Documents section coming soon', 'info');
            break;
          case '🔗 Resource Links':
            // Navigate to resources
            showNotification('Resource links coming soon', 'info');
            break;
          case '📞 Attorney Directory':
            // Navigate to attorney directory
            showNotification('Attorney directory coming soon', 'info');
            break;
          case '❓ Get Help':
            // Navigate to help
            showNotification('Help section coming soon', 'info');
            break;
        }
      });
    });
  }

  /**
   * Handle continue learning button - Updated for CPT structure
   */
  function setupContinueLearning() {
    const continueBtn = document.querySelector('.btn-continue');
    if (continueBtn && !continueBtn.classList.contains('disabled')) {
      continueBtn.addEventListener('click', function (e) {
        // If it has a href, let it navigate normally
        if (this.getAttribute('href') && this.getAttribute('href') !== '#') {
          return; // Let the link work normally
        }
        e.preventDefault();

        // Find the first incomplete lesson
        const incompleteLesson = findNextIncompleteLesson();
        if (incompleteLesson) {
          // Scroll to and expand the module
          const moduleElement = incompleteLesson.closest('.module-item');
          if (moduleElement) {
            moduleElement.scrollIntoView({
              behavior: 'smooth',
              block: 'center'
            });
            moduleElement.classList.add('expanded');

            // Highlight the lesson briefly
            setTimeout(() => {
              incompleteLesson.style.backgroundColor = 'rgba(59, 130, 246, 0.1)';
              setTimeout(() => {
                incompleteLesson.style.backgroundColor = '';
              }, 2000);
            }, 500);
          }
        } else {
          showNotification('All lessons completed!', 'success');
        }
      });
    }
  }

  /**
   * Find the next incomplete lesson
   */
  function findNextIncompleteLesson() {
    const modules = document.querySelectorAll('.module-item');
    for (let module of modules) {
      // Skip locked modules
      if (module.classList.contains('locked')) {
        continue;
      }
      const lessons = module.querySelectorAll('.lesson-item');
      for (let lesson of lessons) {
        const checkbox = lesson.querySelector('.lesson-checkbox');
        if (checkbox && !checkbox.checked) {
          return lesson;
        }
      }
    }
    return null;
  }

  /**
   * Setup user avatar dropdown functionality
   */
  function setupUserDropdown() {
    const avatarButton = document.getElementById('userAvatarButton');
    const dropdown = document.getElementById('userDropdown');
    if (!avatarButton || !dropdown) return;

    // Toggle dropdown on avatar click
    avatarButton.addEventListener('click', function (e) {
      e.stopPropagation();
      dropdown.classList.toggle('show');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', function (e) {
      if (!avatarButton.contains(e.target) && !dropdown.contains(e.target)) {
        dropdown.classList.remove('show');
      }
    });

    // Close dropdown on escape key
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        dropdown.classList.remove('show');
      }
    });
  }

  /**
   * Handle module-specific features based on status
   */
  function handleModuleStatus() {
    document.querySelectorAll('.module-item').forEach(module => {
      if (module.classList.contains('locked') || module.classList.contains('coming_soon')) {
        // Disable interaction for locked/coming soon modules
        module.style.cursor = 'not-allowed';

        // Add click handler to show info
        module.addEventListener('click', function (e) {
          e.preventDefault();
          e.stopPropagation();
          const status = this.classList.contains('locked') ? 'locked' : 'coming soon';
          showNotification(`This module is ${status}`, 'info');
        });
      }
    });
  }

  // Initialize module status handling
  document.addEventListener('DOMContentLoaded', function () {
    handleModuleStatus();
  });

  /**
   * Fix initial module states on page load
   * Ensures module icons show numbers when no lessons are completed
   */
  function fixInitialModuleStates() {
    document.querySelectorAll('.module-item').forEach(moduleItem => {
      // Skip locked or coming soon modules
      if (moduleItem.classList.contains('locked') || moduleItem.classList.contains('coming_soon')) {
        return;
      }
      const moduleId = parseInt(moduleItem.dataset.moduleId);
      const completedLessons = parseInt(moduleItem.dataset.completedLessons) || 0;
      const totalLessons = parseInt(moduleItem.dataset.totalLessons) || 0;
      const percentage = parseInt(moduleItem.dataset.progress) || 0;
      const moduleIcon = moduleItem.querySelector('.module-icon');
      const statusElement = moduleItem.querySelector('.module-status');

      // Check if module is 100% complete
      if (percentage === 100 && totalLessons > 0 && completedLessons === totalLessons) {
        // Module is complete - fix the state
        moduleItem.classList.remove('available', 'current');
        moduleItem.classList.add('completed');

        // Fix status element
        if (statusElement) {
          statusElement.classList.remove('status-current', 'status-available');
          statusElement.classList.add('status-completed');
          statusElement.textContent = 'Completed';
        }

        // Show checkmark for completed modules
        if (moduleIcon) {
          moduleIcon.textContent = '✓';
          moduleIcon.style.background = ''; // Let CSS handle the color
        }
      } else if (completedLessons === 0) {
        // Force fix modules with 0 completed lessons
        moduleItem.classList.remove('current', 'completed');
        moduleItem.classList.add('available');

        // Fix status element
        if (statusElement) {
          statusElement.classList.remove('status-current', 'status-completed');
          statusElement.classList.add('status-available');
          statusElement.textContent = 'Available';
        }

        // Fix module icon - ensure it shows the number
        if (moduleIcon) {
          moduleIcon.textContent = moduleId;
          moduleIcon.style.background = ''; // Let CSS handle the color
        }
      } else if (moduleIcon && moduleIcon.textContent !== '✓') {
        // Ensure module number is shown for in-progress modules
        moduleIcon.textContent = moduleId;
      }
    });
  }
  /******/
})();

/**
 * Dashboard Locked Content Click Handlers
 * Add this to your existing dashboard.js file
 */

// Function to handle locked content clicks
function initializeLockedContentHandlers() {
  // Get upgrade URL from localized data or use fallback
  const upgradeUrl = duinavDashboardData?.upgradeUrl || '/upgrade/';

  // Handle clicks on locked modules
  const lockedModules = document.querySelectorAll('.module-item.locked');
  lockedModules.forEach(module => {
    // Make the entire module clickable
    module.style.cursor = 'pointer';
    module.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();

      // Get module ID from data attribute
      const moduleId = this.getAttribute('data-module-id');
      const moduleTitle = this.querySelector('.module-info h3')?.textContent || 'Module';

      // Redirect to upgrade page with context
      const params = new URLSearchParams({
        from: moduleId,
        module: moduleTitle,
        ref: 'dashboard_module'
      });
      window.location.href = `${upgradeUrl}?${params.toString()}`;
    });
  });

  // Handle clicks on locked lessons within unlocked modules
  const allLessons = document.querySelectorAll('.lesson-item');
  allLessons.forEach(lesson => {
    const moduleItem = lesson.closest('.module-item');
    const isModuleLocked = moduleItem?.classList.contains('locked');

    // Skip if the entire module is locked (already handled above)
    if (isModuleLocked) return;

    // Check if this specific lesson is locked (you might need to add this class based on your logic)
    const viewCourseBtn = lesson.querySelector('.btn-view-course');

    // For now, let's assume lessons in modules 3+ are locked for User A
    const moduleId = moduleItem?.getAttribute('data-module-id');
    const isLessonLocked = parseInt(moduleId) > 2 && !duinavDashboardData?.isUserB;
    if (isLessonLocked && viewCourseBtn) {
      viewCourseBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        const lessonTitle = lesson.querySelector('.lesson-title')?.textContent || 'Lesson';
        const moduleTitle = moduleItem.querySelector('.module-info h3')?.textContent || 'Module';

        // Redirect to upgrade page with context
        const params = new URLSearchParams({
          from: moduleId,
          lesson: lessonTitle,
          module: moduleTitle,
          ref: 'dashboard_lesson'
        });
        window.location.href = `${upgradeUrl}?${params.toString()}`;
      });

      // Add visual indicator that it's locked
      viewCourseBtn.style.opacity = '0.7';
      viewCourseBtn.innerHTML = '🔒 ' + viewCourseBtn.textContent;
    }
  });

  // Add hover effects for locked content
  addLockedContentStyles();
}

// Function to add visual styles for locked content
function addLockedContentStyles() {
  const style = document.createElement('style');
  style.textContent = `
        .module-item.locked {
            position: relative;
            overflow: hidden;
        }
        
        .module-item.locked::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, transparent 0%, rgba(0,0,0,0.05) 100%);
            pointer-events: none;
        }
        
        .module-item.locked:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        
        .module-item.locked:hover .module-icon {
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-10deg); }
            75% { transform: rotate(10deg); }
        }
        
        .btn-view-course[href*="upgrade"] {
            position: relative;
        }
        
        .btn-view-course[href*="upgrade"]:hover {
            background-color: #f97316 !important;
            color: white !important;
        }
    `;
  document.head.appendChild(style);
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function () {
  // Your existing dashboard code here...

  // Initialize locked content handlers
  initializeLockedContentHandlers();
});

// If you're using a different initialization method, call it there:
// initializeLockedContentHandlers();
/******/ })()
;
//# sourceMappingURL=dashboard.js.map