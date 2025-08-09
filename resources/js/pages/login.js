// Enhanced Login Page JavaScript with Security & Form Validation
document.addEventListener('DOMContentLoaded', function() {
    
    // Configuration
    const config = {
        messageTimeout: 5000,
        debounceDelay: 300,
        minPasswordLength: 8,
        ajaxUrl: window.duinavLoginData?.ajaxurl || '/wp-admin/admin-ajax.php',
        nonce: window.duinavLoginData?.nonce || ''
    };
    
    // Debug - remove after testing
    console.log('Login JS loaded');
    console.log('Config:', config);
    console.log('Available data:', window.duinavLoginData);
    
    // Cache DOM elements
    const elements = {
        form: document.getElementById('loginForm'),
        usernameInput: document.getElementById('username_email'),
        passwordInput: document.getElementById('password'),
        submitBtn: document.querySelector('.submit-btn'),
        rememberCheckbox: document.querySelector('input[name="remember_me"]'),
        nonceField: document.querySelector('input[name="login_nonce"]'),
        messages: {
            container: null, // Will create dynamically
            success: document.querySelectorAll('.message.success'),
            error: document.querySelectorAll('.message.error')
        }
    };
    
    // Validation patterns
    const patterns = {
        email: /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/,
        username: /^[a-zA-Z0-9_-]{3,60}$/,
        // Security patterns to detect malicious input
        sqlInjection: /(\b(union|select|insert|update|delete|drop|create|alter|exec|script)\b|--|\/\*|\*\/|;)/i,
        xssPatterns: /<[^>]*>|javascript:|on\w+\s*=/i,
        dangerousChars: /[<>\"'%;()&\\]/
    };
    
    // Form state
    let formState = {
        isSubmitting: false,
        errors: {},
        touched: {}
    };
    
    // Create message container for dynamic messages
    function createMessageContainer() {
        const container = document.createElement('div');
        container.id = 'login-messages';
        container.className = 'login-messages';
        elements.form.parentNode.insertBefore(container, elements.form);
        elements.messages.container = container;
    }
    
    // Setup all event listeners
    function setupEventListeners() {
        // Form submission
        elements.form.addEventListener('submit', handleFormSubmit);
        
        // Real-time validation
        elements.usernameInput.addEventListener('blur', () => validateField('username'));
        elements.usernameInput.addEventListener('input', debounce(() => {
            if (formState.touched.username) validateField('username');
        }, config.debounceDelay));
        
        elements.passwordInput.addEventListener('blur', () => validateField('password'));
        elements.passwordInput.addEventListener('input', debounce(() => {
            if (formState.touched.password) validateField('password');
        }, config.debounceDelay));
        
        // Mark fields as touched
        elements.usernameInput.addEventListener('focus', () => formState.touched.username = true);
        elements.passwordInput.addEventListener('focus', () => formState.touched.password = true);
        
        // Prevent copy/paste in username field (optional security measure)
        elements.usernameInput.addEventListener('paste', (e) => {
            const pastedText = (e.clipboardData || window.clipboardData).getData('text');
            if (patterns.dangerousChars.test(pastedText)) {
                e.preventDefault();
                showFieldError(elements.usernameInput, 'Invalid characters detected');
            }
        });
    }
    
    // Setup password visibility toggle
    function setupPasswordToggle() {
        const toggleBtn = document.querySelector('.toggle-password');
        const passwordInput = elements.passwordInput;
        const showIcon = document.querySelector('.show-icon');
        const hideIcon = document.querySelector('.hide-icon');
        
        if (toggleBtn && passwordInput) {
            toggleBtn.addEventListener('click', function() {
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                if (type === 'text') {
                    showIcon.style.display = 'none';
                    hideIcon.style.display = 'inline';
                    this.setAttribute('aria-label', 'Hide password');
                } else {
                    showIcon.style.display = 'inline';
                    hideIcon.style.display = 'none';
                    this.setAttribute('aria-label', 'Show password');
                }
            });
            
            // Ensure password is hidden when form is submitted
            elements.form.addEventListener('submit', () => {
                passwordInput.setAttribute('type', 'password');
                if (showIcon && hideIcon) {
                    showIcon.style.display = 'inline';
                    hideIcon.style.display = 'none';
                }
            });
        }
    }
    
    // Handle form submission
    async function handleFormSubmit(e) {
        e.preventDefault();
        console.log('Form submitted via AJAX');
        
        if (formState.isSubmitting) return;
        
        // Clear previous messages and errors
        clearMessages();
        clearAllFieldErrors();
        
        // Validate all fields
        const isValid = validateForm();
        if (!isValid) {
            showValidationErrors();
            return;
        }
        
        // Check for security threats
        if (!securityCheck()) {
            showMessage('Security check failed. Please refresh and try again.', 'error');
            return;
        }
        
        // Set loading state
        setLoadingState(true);
        formState.isSubmitting = true;
        
        try {
            // Create FormData with explicit field values
            const formData = new FormData();
            
            // Add the main form fields explicitly
            formData.append('username_email', elements.usernameInput.value.trim());
            formData.append('password', elements.passwordInput.value);
            formData.append('remember_me', elements.rememberCheckbox && elements.rememberCheckbox.checked ? '1' : '0');
            formData.append('login_nonce', elements.nonceField.value);
            formData.append('action', 'duinav_ajax_login');
            
            // Add other hidden fields
            const wpHttpReferer = elements.form.querySelector('input[name="_wp_http_referer"]');
            if (wpHttpReferer) {
                formData.append('_wp_http_referer', wpHttpReferer.value);
            }
            
            // Add honeypot fields (should be empty)
            const honeypotFields = elements.form.querySelectorAll('.duinav-hp');
            honeypotFields.forEach(field => {
                formData.append(field.name, field.value);
            });
            
            // Add timestamp
            const timestampField = document.getElementById('duinav_login_timestamp');
            if (timestampField) {
                formData.append('duinav_login_timestamp', timestampField.value);
            }
            
            // Debug log
            console.log('Sending form data:');
            for (let [key, value] of formData.entries()) {
                console.log(key + ':', value);
            }
            
            const response = await fetch(config.ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            
            const data = await response.json();
            
            if (data.success) {
                showMessage('Login successful! Redirecting...', 'success');
                // Store success in session storage for dashboard welcome message
                sessionStorage.setItem('loginSuccess', 'true');
                setTimeout(() => {
                    window.location.href = data.data?.redirect || '/dashboard';
                }, 1000);
            } else {
                // Handle specific error types
                const errorData = data.data || {};
                const errorMessage = errorData.message || 'Invalid username/email or password.';
                const errorCode = errorData.code;
                const errorField = errorData.field;
                
                // Show the main error message
                showMessage(errorMessage, 'error');
                
                // Highlight the specific field with error
                if (errorField === 'username_email') {
                    showFieldError(elements.usernameInput, errorMessage);
                    elements.usernameInput.focus();
                } else if (errorField === 'password') {
                    showFieldError(elements.passwordInput, errorMessage);
                    // Clear password field on error
                    elements.passwordInput.value = '';
                    elements.passwordInput.focus();
                }
                
                // Show remaining attempts if provided
                if (errorData.remaining_attempts !== undefined && errorData.remaining_attempts < 5) {
                    showMessage(`You have ${errorData.remaining_attempts} login attempts remaining.`, 'warning');
                }
                
                // Handle specific error codes
                switch (errorCode) {
                    case 'email_not_found':
                    case 'username_not_found':
                        // Optionally offer to go to signup
                        const signupLink = document.querySelector('.signup-link a');
                        if (signupLink) {
                            setTimeout(() => {
                                const signupMessage = document.createElement('div');
                                signupMessage.className = 'message info';
                                signupMessage.innerHTML = `New user? <a href="${signupLink.href}">Create an account here</a>`;
                                signupMessage.setAttribute('role', 'alert');
                                signupMessage.setAttribute('aria-live', 'polite');
                                elements.messages.container.appendChild(signupMessage);
                            }, 500);
                        }
                        break;
                    
                    case 'wrong_password':
                        // Optionally highlight forgot password link
                        const forgotLink = document.querySelector('.forgot-password');
                        if (forgotLink) {
                            forgotLink.style.animation = 'pulse 2s ease-in-out';
                            // Remove animation after it completes
                            setTimeout(() => {
                                forgotLink.style.animation = '';
                            }, 2000);
                        }
                        break;
                    
                    case 'rate_limited':
                        // Disable form for rate limiting
                        elements.form.style.opacity = '0.6';
                        elements.submitBtn.disabled = true;
                        if (errorData.reset_time) {
                            const resetDate = new Date(errorData.reset_time * 1000);
                            const timeString = resetDate.toLocaleTimeString();
                            showMessage(`Too many attempts. Try again at ${timeString}`, 'error');
                        }
                        break;
                }
            }
        } catch (error) {
            console.error('Login error:', error);
            showMessage('Connection error. Please check your internet and try again.', 'error');
        } finally {
            setLoadingState(false);
            formState.isSubmitting = false;
        }
    }
    
    // Clear all field errors
    function clearAllFieldErrors() {
        clearFieldError(elements.usernameInput);
        clearFieldError(elements.passwordInput);
        formState.errors = {};
    }
    
    // Validate entire form
    function validateForm() {
        const usernameValid = validateField('username');
        const passwordValid = validateField('password');
        return usernameValid && passwordValid;
    }
    
    // Validate individual field
    function validateField(fieldName) {
        let isValid = true;
        let errorMessage = '';
        
        switch (fieldName) {
            case 'username':
                const usernameValue = elements.usernameInput.value.trim();
                
                if (!usernameValue) {
                    errorMessage = 'Username or email is required';
                    isValid = false;
                } else if (usernameValue.length > 100) {
                    errorMessage = 'Username or email is too long';
                    isValid = false;
                } else if (patterns.sqlInjection.test(usernameValue) || patterns.xssPatterns.test(usernameValue)) {
                    errorMessage = 'Invalid characters detected';
                    isValid = false;
                } else if (usernameValue.includes('@')) {
                    // Validate as email
                    if (!patterns.email.test(usernameValue)) {
                        errorMessage = 'Please enter a valid email address';
                        isValid = false;
                    }
                } else {
                    // Validate as username
                    if (!patterns.username.test(usernameValue)) {
                        errorMessage = 'Username can only contain letters, numbers, underscores, and hyphens';
                        isValid = false;
                    }
                }
                
                if (isValid) {
                    clearFieldError(elements.usernameInput);
                } else {
                    showFieldError(elements.usernameInput, errorMessage);
                }
                formState.errors.username = !isValid ? errorMessage : null;
                break;
                
            case 'password':
                const passwordValue = elements.passwordInput.value;
                
                if (!passwordValue) {
                    errorMessage = 'Password is required';
                    isValid = false;
                } else if (passwordValue.length < config.minPasswordLength) {
                    errorMessage = `Password must be at least ${config.minPasswordLength} characters`;
                    isValid = false;
                } else if (passwordValue.length > 128) {
                    errorMessage = 'Password is too long';
                    isValid = false;
                }
                
                if (isValid) {
                    clearFieldError(elements.passwordInput);
                } else {
                    showFieldError(elements.passwordInput, errorMessage);
                }
                formState.errors.password = !isValid ? errorMessage : null;
                break;
        }
        
        return isValid;
    }
    
    // Security check
    function securityCheck() {
        // Check if nonce exists
        if (!elements.nonceField || !elements.nonceField.value) {
            console.error('Security: No nonce field found');
            return false;
        }
        
        // Check honeypot fields
        const honeypotFields = document.querySelectorAll('.duinav-hp');
        for (let field of honeypotFields) {
            if (field.value) {
                // Bot detected
                console.warn('Bot detected via honeypot');
                return false;
            }
        }
        
        // Check submission time (form should take at least 2 seconds to fill)
        const timestampField = document.getElementById('duinav_login_timestamp');
        if (timestampField) {
            const submissionTime = Date.now() - parseInt(timestampField.value);
            if (submissionTime < 2000) {
                console.warn('Form submitted too quickly');
                return false;
            }
        }
        
        return true;
    }
    
    // Show field error
    function showFieldError(field, message) {
        field.classList.add('error');
        field.setAttribute('aria-invalid', 'true');
        
        // Remove existing error message
        const existingError = field.parentElement.querySelector('.field-error');
        if (existingError) existingError.remove();
        
        // Add new error message
        const errorElement = document.createElement('span');
        errorElement.className = 'field-error';
        errorElement.textContent = message;
        errorElement.setAttribute('role', 'alert');
        field.parentElement.appendChild(errorElement);
    }
    
    // Clear field error
    function clearFieldError(field) {
        field.classList.remove('error');
        field.setAttribute('aria-invalid', 'false');
        
        const errorElement = field.parentElement.querySelector('.field-error');
        if (errorElement) errorElement.remove();
    }
    
    // Show validation errors
    function showValidationErrors() {
        const errors = Object.values(formState.errors).filter(error => error);
        if (errors.length > 0) {
            showMessage('Please correct the errors below and try again.', 'error');
        }
    }
    
    // Show message
    function showMessage(message, type = 'info') {
        const messageElement = document.createElement('div');
        messageElement.className = `message ${type}`;
        messageElement.textContent = message;
        messageElement.setAttribute('role', 'alert');
        messageElement.setAttribute('aria-live', 'polite');
        
        // For messages with HTML content (like links)
        if (message.includes('<a')) {
            messageElement.innerHTML = message;
        }
        
        elements.messages.container.appendChild(messageElement);
        
        // Auto-dismiss success messages
        if (type === 'success') {
            setTimeout(() => {
                messageElement.style.opacity = '0';
                setTimeout(() => messageElement.remove(), 300);
            }, config.messageTimeout);
        }
    }
    
    // Clear all messages
    function clearMessages() {
        if (elements.messages.container) {
            elements.messages.container.innerHTML = '';
        }
    }
    
    // Set loading state
    function setLoadingState(isLoading) {
        if (isLoading) {
            elements.submitBtn.classList.add('loading');
            elements.submitBtn.disabled = true;
            elements.form.classList.add('is-submitting');
            // Disable form inputs
            elements.usernameInput.disabled = true;
            elements.passwordInput.disabled = true;
        } else {
            elements.submitBtn.classList.remove('loading');
            elements.submitBtn.disabled = false;
            elements.form.classList.remove('is-submitting');
            // Re-enable form inputs
            elements.usernameInput.disabled = false;
            elements.passwordInput.disabled = false;
        }
    }
    
    // Handle initial focus
    function handleInitialFocus() {
        if (elements.usernameInput && !elements.usernameInput.value) {
            elements.usernameInput.focus();
        } else if (elements.passwordInput) {
            elements.passwordInput.focus();
        }
    }
    
    // Setup message handling for existing messages
    function setupMessageHandling() {
        // Auto-dismiss existing success messages
        elements.messages.success.forEach(message => {
            setTimeout(() => {
                message.style.opacity = '0';
                setTimeout(() => message.remove(), 300);
            }, config.messageTimeout);
        });
    }
    
    // Add honeypot fields for bot protection
    function addHoneypotFields() {
        // Email honeypot
        const emailHoneypot = document.createElement('input');
        emailHoneypot.type = 'email';
        emailHoneypot.name = 'email_confirm';
        emailHoneypot.className = 'duinav-hp';
        emailHoneypot.tabIndex = -1;
        emailHoneypot.setAttribute('aria-hidden', 'true');
        emailHoneypot.style.position = 'absolute';
        emailHoneypot.style.left = '-9999px';
        elements.form.appendChild(emailHoneypot);
        
        // Website honeypot
        const websiteHoneypot = document.createElement('input');
        websiteHoneypot.type = 'text';
        websiteHoneypot.name = 'website';
        websiteHoneypot.className = 'duinav-hp';
        websiteHoneypot.tabIndex = -1;
        websiteHoneypot.setAttribute('aria-hidden', 'true');
        websiteHoneypot.style.position = 'absolute';
        websiteHoneypot.style.left = '-9999px';
        elements.form.appendChild(websiteHoneypot);
    }
    
    // Add timestamp field
    function addTimestampField() {
        const timestampField = document.createElement('input');
        timestampField.type = 'hidden';
        timestampField.name = 'duinav_login_timestamp';
        timestampField.id = 'duinav_login_timestamp';
        timestampField.value = Date.now();
        elements.form.appendChild(timestampField);
    }
    
    // Utility: Debounce function
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Initialize
    function init() {
        if (!elements.form) {
            console.warn('Login form not found');
            return;
        }
        
        createMessageContainer();
        setupEventListeners();
        handleInitialFocus();
        setupMessageHandling();
        setupPasswordToggle();
        addHoneypotFields();
        addTimestampField();
        
        console.log('Login form initialized successfully');
    }
    
    // Start the app
    init();
    
    // Prevent form resubmission on page refresh
    if (window.history.replaceState) {
        window.history.replaceState(null, null, window.location.href);
    }
});