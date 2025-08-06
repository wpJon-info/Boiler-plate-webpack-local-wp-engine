/**
 * Single Lesson JavaScript
 * Handles lesson interactions and dashboard sync
 */

class SingleLessonApp {
    constructor() {
        this.autoSaveTimeout = null;
        this.lessonId = this.getLessonId();
        
        this.init();
    }

    init() {
        this.setupNotesSystem();
        this.setupEventListeners();
        this.setupUserDropdown();
    }

    /**
     * Get lesson ID from the page
     */
    getLessonId() {
        const notesTextarea = document.querySelector('.notes-textarea');
        return notesTextarea ? notesTextarea.dataset.lessonId : null;
    }

    /**
     * Setup user avatar dropdown functionality
     */
    setupUserDropdown() {
        const avatarButton = document.getElementById('userAvatarButton');
        const dropdown = document.getElementById('userDropdown');
        
        if (!avatarButton || !dropdown) return;
        
        avatarButton.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
        });
        
        document.addEventListener('click', function(e) {
            if (!avatarButton.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.remove('show');
            }
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                dropdown.classList.remove('show');
            }
        });
    }

    setupEventListeners() {
        // Notes auto-save
        const notesTextarea = document.querySelector('.notes-textarea');
        if (notesTextarea) {
            notesTextarea.addEventListener('input', () => this.autoSaveNotes());
            this.loadSavedNotes();
        }

        // Mark complete button
        const markCompleteBtn = document.getElementById('mark-complete-btn');
        if (markCompleteBtn) {
            markCompleteBtn.addEventListener('click', (e) => {
                // If already completed, go back to dashboard
                if (markCompleteBtn.classList.contains('completed')) {
                    const dashboardUrl = markCompleteBtn.dataset.dashboardUrl;
                    window.location.href = dashboardUrl;
                } else {
                    // Mark as complete
                    this.markComplete(e.target);
                }
            });
        }
    }

    setupNotesSystem() {
        const notesTextarea = document.querySelector('.notes-textarea');
        if (notesTextarea) {
            this.loadSavedNotes();
        }
    }

    autoSaveNotes() {
        if (this.autoSaveTimeout) {
            clearTimeout(this.autoSaveTimeout);
        }
        
        this.autoSaveTimeout = setTimeout(() => {
            this.saveNotes();
        }, 2000);
    }

    saveNotes() {
        const notesTextarea = document.querySelector('.notes-textarea');
        if (!notesTextarea) return;

        const lessonId = notesTextarea.dataset.lessonId;
        if (lessonId) {
            const notes = notesTextarea.value;
            localStorage.setItem(`duinav_notes_${lessonId}`, notes);
            this.showNotification('Notes saved', 'success');
        }
    }

    loadSavedNotes() {
        const notesTextarea = document.querySelector('.notes-textarea');
        if (!notesTextarea) return;

        const lessonId = notesTextarea.dataset.lessonId;
        if (lessonId) {
            const savedNotes = localStorage.getItem(`duinav_notes_${lessonId}`);
            if (savedNotes) {
                notesTextarea.value = savedNotes;
            }
        }
    }

    markComplete(button) {
        if (button.classList.contains('completed')) return;
        
        const moduleId = parseInt(button.dataset.moduleId);
        const lessonIndex = parseInt(button.dataset.lessonIndex);
        const lessonId = parseInt(button.dataset.lessonId);
        const dashboardUrl = button.dataset.dashboardUrl;
        
        button.disabled = true;
        button.textContent = 'Saving...';
        
        // Save to database using the same structure as dashboard
        this.saveProgressToDatabase(moduleId, lessonIndex, true)
            .then(() => {
                button.textContent = '✓ Back to Dashboard';
                button.classList.add('completed');
                button.disabled = false;
                this.showNotification('Lesson marked as complete!', 'success');
                
                // Update any dashboard data in sessionStorage to sync
                this.updateDashboardCache(moduleId, lessonIndex, true);
                
                // Optional: Auto-redirect after a short delay
                // setTimeout(() => {
                //     window.location.href = dashboardUrl;
                // }, 2000);
            })
            .catch(error => {
                console.error('Error marking lesson complete:', error);
                button.disabled = false;
                button.textContent = 'Mark as Complete';
                this.showNotification('Error saving progress. Please try again.', 'error');
            });
    }

    /**
     * Update dashboard cache to sync progress between pages
     */
    updateDashboardCache(moduleId, lessonIndex, completed) {
        // Store the update in sessionStorage so dashboard can check for updates
        const updates = JSON.parse(sessionStorage.getItem('duinav_progress_updates') || '{}');
        updates[`${moduleId}_${lessonIndex}`] = {
            moduleId: moduleId,
            lessonIndex: lessonIndex,
            completed: completed,
            timestamp: Date.now()
        };
        sessionStorage.setItem('duinav_progress_updates', JSON.stringify(updates));
    }

    saveProgressToDatabase(moduleId, lessonId, isCompleted) {
        // Debug logging
        console.log('Attempting to save progress...');
        console.log('Module ID:', moduleId);
        console.log('Lesson ID:', lessonId);
        console.log('Is Completed:', isCompleted);
        
        if (typeof duinavSingleLessonData === 'undefined') {
            console.error('Single lesson data not available');
            console.error('Please check that the script is properly localized');
            return Promise.reject('Configuration missing');
        }
        
        console.log('AJAX URL:', duinavSingleLessonData.ajaxurl);
        console.log('Nonce:', duinavSingleLessonData.nonce);
        
        const data = {
            action: 'duinav_ajax_handler',
            action_type: 'update_lesson_progress',
            module_id: moduleId,
            lesson_id: lessonId,
            completed: isCompleted ? 1 : 0,
            nonce: duinavSingleLessonData.nonce
        };
        
        console.log('Request data:', data);
        console.log('Request URL:', duinavSingleLessonData.ajaxurl);
        
        return fetch(duinavSingleLessonData.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response OK:', response.ok);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return response.text(); // Get as text first to see what's returned
        })
        .then(text => {
            console.log('Raw response:', text);
            
            try {
                const data = JSON.parse(text);
                console.log('Parsed response:', data);
                
                if (data.success) {
                    return data;
                } else {
                    throw new Error(data.message || data.data || 'Unknown error');
                }
            } catch (e) {
                console.error('Failed to parse response:', e);
                console.error('Response was:', text);
                throw new Error('Invalid response from server');
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            throw error;
        });
    }

    showNotification(message, type = 'info') {
        const existingNotification = document.querySelector('.notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            background: ${type === 'success' ? '#22c55e' : type === 'error' ? '#ef4444' : '#3b82f6'};
            color: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            transform: translateX(400px);
            transition: transform 0.3s ease;
            z-index: 1000;
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            notification.style.transform = 'translateX(0)';
        }, 100);
        
        setTimeout(() => {
            notification.style.transform = 'translateX(400px)';
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.parentNode.removeChild(notification);
                }
            }, 300);
        }, 3000);
    }
}

// Initialize the app when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    new SingleLessonApp();
});