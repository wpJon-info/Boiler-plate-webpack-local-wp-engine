/**
 * Single Lesson JavaScript
 * Handles video player simulation, progress tracking, and lesson interactions
 */

class SingleLessonApp {
    constructor() {
        this.isPlaying = false;
        this.currentTime = 0;
        this.totalTime = 750; // Default 12:30 in seconds
        this.progressInterval = null;
        this.autoSaveTimeout = null;
        
        this.init();
    }

    init() {
        this.setupVideoPlayer();
        this.setupProgressTracking();
        this.setupNotesSystem();
        this.loadUserProgress();
        this.setupEventListeners();
        this.setupUserDropdown();
        this.initializeProgressRings();
    }

    /**
     * Initialize progress ring displays
     */
    initializeProgressRings() {
        const progressRings = document.querySelectorAll('.progress-ring[data-percentage]');
        progressRings.forEach(ring => {
            const percentage = parseInt(ring.dataset.percentage) || 0;
            this.updateProgressRing(ring, percentage);
        });
    }

    updateProgressRing(element, percentage) {
        const degrees = (percentage / 100) * 360;
        element.style.background = `conic-gradient(#3b82f6 0deg ${degrees}deg, #334155 ${degrees}deg 360deg)`;
    }

    /**
     * Setup user avatar dropdown functionality
     */
    setupUserDropdown() {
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

    setupVideoPlayer() {
        // Get video duration from meta or default
        const durationMeta = document.querySelector('[data-lesson-duration]');
        if (durationMeta) {
            this.totalTime = this.parseDuration(durationMeta.dataset.lessonDuration);
        }

        // Set initial time display
        this.updateTimeDisplay();
    }

    setupEventListeners() {
        // Play button events
        const playButton = document.querySelector('.play-button');
        const controlPlayButton = document.querySelector('.video-controls .control-btn:nth-child(2)');
        
        if (playButton) {
            playButton.addEventListener('click', () => this.togglePlayPause());
        }
        
        if (controlPlayButton) {
            controlPlayButton.addEventListener('click', () => this.togglePlayPause());
        }

        // Progress bar click
        const progressBar = document.querySelector('.progress-bar');
        if (progressBar) {
            progressBar.addEventListener('click', (e) => this.seekToPosition(e));
        }

        // Notes auto-save
        const notesTextarea = document.querySelector('.notes-textarea');
        if (notesTextarea) {
            notesTextarea.addEventListener('input', () => this.autoSaveNotes());
            this.loadSavedNotes();
        }

        // Previous/Next lesson buttons
        const prevButton = document.querySelector('.video-controls .control-btn:first-child');
        const nextButton = document.querySelector('.video-controls .control-btn:nth-child(3)');
        
        if (prevButton) {
            prevButton.addEventListener('click', () => this.goToPreviousLesson());
        }
        
        if (nextButton) {
            nextButton.addEventListener('click', () => this.goToNextLesson());
        }

        // Mark complete button
        const markCompleteBtn = document.getElementById('mark-complete-btn');
        if (markCompleteBtn && !markCompleteBtn.disabled) {
            markCompleteBtn.addEventListener('click', (e) => this.markComplete(e.target));
        }
    }

    togglePlayPause() {
        this.isPlaying = !this.isPlaying;
        
        const playButton = document.querySelector('.play-button');
        const controlButton = document.querySelector('.video-controls .control-btn:nth-child(2)');
        
        if (this.isPlaying) {
            if (playButton) playButton.innerHTML = '⏸';
            if (controlButton) controlButton.innerHTML = '⏸';
            this.startProgress();
        } else {
            if (playButton) playButton.innerHTML = '▶';
            if (controlButton) controlButton.innerHTML = '▶';
            this.stopProgress();
        }
    }

    startProgress() {
        this.progressInterval = setInterval(() => {
            if (!this.isPlaying) {
                this.stopProgress();
                return;
            }
            
            this.currentTime += 1;
            this.updateProgress();
            
            // Auto-complete lesson when video ends
            if (this.currentTime >= this.totalTime) {
                this.stopProgress();
                this.isPlaying = false;
                this.currentTime = this.totalTime;
                this.updateProgress();
                this.onVideoComplete();
            }
        }, 1000);
    }

    stopProgress() {
        if (this.progressInterval) {
            clearInterval(this.progressInterval);
            this.progressInterval = null;
        }
    }

    updateProgress() {
        const progressFill = document.querySelector('.progress-fill');
        if (progressFill) {
            const percentage = (this.currentTime / this.totalTime) * 100;
            progressFill.style.width = percentage + '%';
        }
        
        this.updateTimeDisplay();
    }

    updateTimeDisplay() {
        const timeDisplay = document.querySelector('.time-display');
        if (timeDisplay) {
            const currentFormatted = this.formatTime(this.currentTime);
            const totalFormatted = this.formatTime(this.totalTime);
            timeDisplay.textContent = `${currentFormatted} / ${totalFormatted}`;
        }
    }

    seekToPosition(e) {
        const progressBar = e.currentTarget;
        const rect = progressBar.getBoundingClientRect();
        const clickX = e.clientX - rect.left;
        const percentage = clickX / rect.width;
        this.currentTime = Math.floor(this.totalTime * percentage);
        this.updateProgress();
    }

    formatTime(seconds) {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;
        return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
    }

    parseDuration(duration) {
        // Parse duration like "12:30" or "12 minutes"
        if (duration.includes(':')) {
            const [minutes, seconds] = duration.split(':').map(Number);
            return (minutes * 60) + (seconds || 0);
        } else {
            const matches = duration.match(/(\d+)/);
            return matches ? parseInt(matches[1]) * 60 : 750;
        }
    }

    onVideoComplete() {
        // Auto-mark lesson as complete when video finishes
        const markCompleteBtn = document.getElementById('mark-complete-btn');
        if (markCompleteBtn && !markCompleteBtn.disabled) {
            setTimeout(() => {
                this.markComplete(markCompleteBtn);
            }, 1000);
        }
    }

    setupProgressTracking() {
        // Load initial progress state
        this.updateModuleProgress();
    }

    loadUserProgress() {
        if (typeof duinavSingleLessonData === 'undefined') {
            console.warn('DUINAV: Single lesson data not available');
            return;
        }

        // Update lesson statuses based on user progress
        const moduleId = document.querySelector('[data-module-id]')?.dataset.moduleId;
        if (!moduleId) return;

        const lessonItems = document.querySelectorAll('.lesson-item[data-lesson-index]');
        lessonItems.forEach(item => {
            const lessonIndex = parseInt(item.dataset.lessonIndex);
            const isCompleted = this.isLessonCompleted(moduleId, lessonIndex);
            const statusElement = item.querySelector('.lesson-status');
            
            if (isCompleted && statusElement) {
                statusElement.classList.remove('current', 'upcoming');
                statusElement.classList.add('completed');
                statusElement.innerHTML = '✓';
            }
        });

        this.updateModuleProgress();
    }

    isLessonCompleted(moduleId, lessonIndex) {
        if (typeof duinavSingleLessonData === 'undefined' || !duinavSingleLessonData.userProgress) {
            return false;
        }

        const progress = duinavSingleLessonData.userProgress;
        return progress.lessons && 
               progress.lessons[moduleId] && 
               progress.lessons[moduleId][lessonIndex] === true;
    }

    updateModuleProgress() {
        const moduleId = document.querySelector('[data-module-id]')?.dataset.moduleId;
        if (!moduleId) return;

        const progressRing = document.querySelector('.module-progress .progress-ring');
        const progressText = document.querySelector('.progress-text');
        
        if (progressRing && progressText && duinavSingleLessonData && duinavSingleLessonData.userProgress) {
            const moduleProgress = duinavSingleLessonData.userProgress.modules?.[moduleId];
            if (moduleProgress) {
                const percentage = moduleProgress.percentage || 0;
                this.updateProgressRing(progressRing, percentage);
                progressText.textContent = `${moduleProgress.completed_lessons || 0} of ${moduleProgress.total_lessons || 0} lessons completed`;
            }
        }
    }

    setupNotesSystem() {
        // Notes functionality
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
        }, 2000); // Save after 2 seconds of no typing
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

    goToPreviousLesson() {
        const currentLesson = document.querySelector('.lesson-item.current');
        if (currentLesson) {
            const prevLesson = currentLesson.previousElementSibling;
            if (prevLesson) {
                const prevLink = prevLesson.querySelector('.lesson-link');
                if (prevLink) {
                    window.location.href = prevLink.href;
                }
            }
        }
    }

    goToNextLesson() {
        const currentLesson = document.querySelector('.lesson-item.current');
        if (currentLesson) {
            const nextLesson = currentLesson.nextElementSibling;
            if (nextLesson) {
                const nextLink = nextLesson.querySelector('.lesson-link');
                if (nextLink) {
                    window.location.href = nextLink.href;
                }
            }
        }
    }

    markComplete(button) {
        if (button.disabled) return;
        
        const moduleId = parseInt(button.dataset.moduleId);
        const lessonIndex = parseInt(button.dataset.lessonIndex);
        
        // Disable button and show loading state
        button.disabled = true;
        button.textContent = 'Saving...';
        
        // Save progress to database
        this.saveProgressToDatabase(moduleId, lessonIndex, true)
            .then(() => {
                button.textContent = 'Completed ✓';
                this.showNotification('Lesson marked as complete!', 'success');
                
                // Update visual state
                const currentLessonItem = document.querySelector('.lesson-item.current');
                if (currentLessonItem) {
                    const statusIcon = currentLessonItem.querySelector('.lesson-status');
                    if (statusIcon) {
                        statusIcon.classList.remove('current');
                        statusIcon.classList.add('completed');
                        statusIcon.innerHTML = '✓';
                    }
                }
                
                // Update module progress
                this.updateModuleProgress();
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
        // Remove any existing notifications
        const existingNotification = document.querySelector('.notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        
        // Add notification styles if not already in CSS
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
}

// Initialize the app when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    new SingleLessonApp();
});