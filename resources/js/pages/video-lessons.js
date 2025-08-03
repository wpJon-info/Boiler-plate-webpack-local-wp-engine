/**
 * Video Lessons JavaScript
 * Handles video player simulation, progress tracking, and lesson interactions
 */

class VideoLessonsApp {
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
        const markCompleteBtn = document.querySelector('.btn-primary');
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
        if (typeof duinavDashboardData === 'undefined') {
            console.warn('DUINAV: Dashboard data not available');
            return;
        }

        // Update lesson statuses based on user progress
        const moduleId = document.querySelector('[data-module-id]')?.dataset.moduleId;
        if (!moduleId) return;

        const lessonItems = document.querySelectorAll('.lesson-item[data-lesson-id]');
        lessonItems.forEach(item => {
            const lessonId = parseInt(item.dataset.lessonId);
            const isCompleted = this.isLessonCompleted(moduleId, lessonId);
            const statusElement = item.querySelector('.lesson-status');
            
            if (isCompleted && statusElement) {
                statusElement.classList.remove('current', 'upcoming');
                statusElement.classList.add('completed');
                statusElement.innerHTML = '✓';
            }
        });

        this.updateModuleProgress();
    }

    isLessonCompleted(moduleId, lessonId) {
        if (typeof duinavDashboardData === 'undefined' || !duinavDashboardData.userProgress) {
            return false;
        }

        const progress = duinavDashboardData.userProgress;
        return progress.lessons && 
               progress.lessons[moduleId] && 
               progress.lessons[moduleId][lessonId] === true;
    }

    updateModuleProgress() {
        // Update overall module progress display
        const moduleId = document.querySelector('[data-module-id]')?.dataset.moduleId;
        if (!moduleId) return;

        const progressBar = document.querySelector('.module-progress-bar .progress-fill');
        const progressText = document.querySelector('.progress-text');
        
        if (progressBar && progressText && duinavDashboardData.userProgress) {
            const moduleProgress = duinavDashboardData.userProgress.modules?.[moduleId];
            if (moduleProgress) {
                const percentage = moduleProgress.percentage || 0;
                progressBar.style.width = percentage + '%';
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

        const moduleId = document.querySelector('[data-module-id]')?.dataset.moduleId;
        const lessonId = document.querySelector('[data-lesson-id]')?.dataset.lessonId;
        
        if (moduleId && lessonId) {
            const notes = notesTextarea.value;
            localStorage.setItem(`duinav_notes_${moduleId}_${lessonId}`, notes);
        }
    }

    loadSavedNotes() {
        const notesTextarea = document.querySelector('.notes-textarea');
        if (!notesTextarea) return;

        const moduleId = document.querySelector('[data-module-id]')?.dataset.moduleId;
        const lessonId = document.querySelector('[data-lesson-id]')?.dataset.lessonId;
        
        if (moduleId && lessonId) {
            const savedNotes = localStorage.getItem(`duinav_notes_${moduleId}_${lessonId}`);
            if (savedNotes) {
                notesTextarea.value = savedNotes;
            }
        }
    }

    goToPreviousLesson() {
        // Navigate to previous lesson logic
        console.log('Navigate to previous lesson');
    }

    goToNextLesson() {
        // Navigate to next lesson logic  
        console.log('Navigate to next lesson');
    }

    markComplete(button) {
        // Mark lesson as complete
        console.log('Mark lesson complete');
        button.disabled = true;
        button.textContent = 'Completed ✓';
    }
}

// Initialize the app when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    new VideoLessonsApp();
});