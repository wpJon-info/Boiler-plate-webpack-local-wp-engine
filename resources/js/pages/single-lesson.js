/**
 * Single Lesson JavaScript
 * Handles lesson interactions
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
        if (markCompleteBtn && !markCompleteBtn.disabled) {
            markCompleteBtn.addEventListener('click', (e) => this.markComplete(e.target));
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
        if (button.disabled) return;
        
        const moduleId = parseInt(button.dataset.moduleId);
        const lessonIndex = parseInt(button.dataset.lessonIndex);
        
        button.disabled = true;
        button.textContent = 'Saving...';
        
        this.saveProgressToDatabase(moduleId, lessonIndex, true)
            .then(() => {
                button.textContent = 'Completed ✓';
                button.classList.add('completed');
                this.showNotification('Lesson marked as complete!', 'success');
            })
            .catch(error => {
                console.error('Error marking lesson complete:', error);
                button.disabled = false;
                button.textContent = 'Mark as Complete';
                this.showNotification('Error saving progress. Please try again.', 'error');
            });
    }

    saveProgressToDatabase(moduleId, lessonId, isCompleted) {
        if (typeof duinavSingleLessonData === 'undefined') {
            console.error('Single lesson data not available');
            return Promise.reject('Configuration missing');
        }
        
        const data = {
            action: 'duinav_ajax_handler',
            action_type: 'update_lesson_progress',
            module_id: moduleId,
            lesson_id: lessonId,
            completed: isCompleted ? 1 : 0,
            nonce: duinavSingleLessonData.nonce
        };
        
        return fetch(duinavSingleLessonData.ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                return data;
            } else {
                throw new Error(data.message || 'Unknown error');
            }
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