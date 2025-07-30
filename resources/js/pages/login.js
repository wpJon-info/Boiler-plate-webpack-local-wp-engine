// Login page functionality 
(function() {
    'use strict';
    
    const LoginPage = {
        form: null,
        
        init: function() {
            this.form = document.querySelector('.login-form');
            if (this.form) {
                this.bindEvents();
            }
        },
        
        bindEvents: function() {
            // Form submission
            this.form.addEventListener('submit', this.handleLogin.bind(this));
            
            // Field validation on blur
            const inputs = this.form.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('blur', this.validateField.bind(this));
                input.addEventListener('input', this.clearErrors.bind(this));
            });
            
            // Show/hide password toggle
            const passwordToggle = document.querySelector('.password-toggle');
            if (passwordToggle) {
                passwordToggle.addEventListener('click', this.togglePassword.bind(this));
            }
            
            // Remember me functionality
            const rememberCheckbox = document.querySelector('[name="remember_me"]');
            if (rememberCheckbox) {
                this.loadRememberedData();
                rememberCheckbox.addEventListener('change', this.handleRememberMe.bind(this));
            }
        },
        
        handleLogin: function(e) {
            e.preventDefault();
            
            if (!this.validateForm()) {
                return;
            }
            
            const formData = new FormData(this.form);
            const loginData = {
                username: formData.get('username'),
                password: formData.get('password'),
                remember_me: formData.get('remember_me') === 'on'
            };
            
            // Show loading state
            this.setLoadingState(true);
            
            // Make login request
            this.submitLogin(loginData);
        },
        
        submitLogin: function(loginData) {
            if (typeof duinavAjax !== 'undefined') {
                const formData = new FormData();
                formData.append('action', 'duinav_ajax_handler');
                formData.append('action_type', 'login_validation');
                formData.append('username', loginData.username);
                formData.append('password', loginData.password);
                formData.append('remember_me', loginData.remember_me);
                formData.append('nonce', duinavAjax.nonce);
                
                fetch(duinavAjax.ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.handleLoginSuccess(data);
                    } else {
                        this.handleLoginError(data.message || 'Login failed');
                    }
                })
                .catch(error => {
                    console.error('Login error:', error);
                    this.handleLoginError('Network error occurred');
                })
                .finally(() => {
                    this.setLoadingState(false);
                });
            } else {
                // Fallback for when AJAX is not available
                setTimeout(() => {
                    this.setLoadingState(false);
                    this.showMessage('AJAX not configured', 'error');
                }, 1000);
            }
        },
        
        handleLoginSuccess: function(data) {
            this.showMessage('Login successful! Redirecting...', 'success');
            
            // Save remember me data if needed
            if (document.querySelector('[name="remember_me"]').checked) {
                this.saveRememberData();
            }
            
            // Redirect after a short delay
            setTimeout(() => {
                window.location.href = data.redirect_url || '/dashboard';
            }, 1500);
        },
        
        handleLoginError: function(message) {
            this.showMessage(message, 'error');
            
            // Clear password field
            const passwordField = document.querySelector('[name="password"]');
            if (passwordField) {
                passwordField.value = '';
                passwordField.focus();
            }
        },
        
        validateForm: function() {
            let isValid = true;
            const requiredFields = this.form.querySelectorAll('input[required]');
            
            requiredFields.forEach(field => {
                if (!this.validateField({ target: field })) {
                    isValid = false;
                }
            });
            
            return isValid;
        },
        
        validateField: function(e) {
            const field = e.target;
            const value = field.value.trim();
            let isValid = true;
            
            // Remove existing error states
            this.clearFieldError(field);
            
            // Required field validation
            if (field.hasAttribute('required') && !value) {
                this.showFieldError(field, 'This field is required');
                isValid = false;
            }
            
            // Email validation
            if (field.type === 'email' && value) {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                if (!emailRegex.test(value)) {
                    this.showFieldError(field, 'Please enter a valid email address');
                    isValid = false;
                }
            }
            
            // Password validation
            if (field.type === 'password' && value && value.length < 6) {
                this.showFieldError(field, 'Password must be at least 6 characters');
                isValid = false;
            }
            
            return isValid;
        },
        
        showFieldError: function(field, message) {
            field.classList.add('error');
            
            let errorElement = field.parentNode.querySelector('.field-error');
            if (!errorElement) {
                errorElement = document.createElement('div');
                errorElement.className = 'field-error';
                field.parentNode.appendChild(errorElement);
            }
            errorElement.textContent = message;
        },
        
        clearFieldError: function(field) {
            field.classList.remove('error');
            const errorElement = field.parentNode.querySelector('.field-error');
            if (errorElement) {
                errorElement.remove();
            }
        },
        
        clearErrors: function(e) {
            this.clearFieldError(e.target);
        },
        
        setLoadingState: function(loading) {
            const submitButton = this.form.querySelector('.login-button');
            const inputs = this.form.querySelectorAll('input');
            
            if (loading) {
                submitButton.disabled = true;
                submitButton.textContent = 'Logging in...';
                inputs.forEach(input => input.disabled = true);
            } else {
                submitButton.disabled = false;
                submitButton.textContent = 'Log In';
                inputs.forEach(input => input.disabled = false);
            }
        },
        
        showMessage: function(message, type = 'info') {
            // Remove existing messages
            const existingMessage = document.querySelector('.login-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            
            // Create new message
            const messageElement = document.createElement('div');
            messageElement.className = `login-message ${type}`;
            messageElement.textContent = message;
            
            // Insert before form
            this.form.parentNode.insertBefore(messageElement, this.form);
            
            // Auto-remove after 5 seconds for non-success messages
            if (type !== 'success') {
                setTimeout(() => {
                    if (messageElement.parentNode) {
                        messageElement.remove();
                    }
                }, 5000);
            }
        },
        
        togglePassword: function() {
            const passwordField = document.querySelector('[name="password"]');
            const toggleButton = document.querySelector('.password-toggle');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleButton.textContent = 'Hide';
            } else {
                passwordField.type = 'password';
                toggleButton.textContent = 'Show';
            }
        },
        
        saveRememberData: function() {
            const username = document.querySelector('[name="username"]').value;
            localStorage.setItem('rememberedUsername', username);
        },
        
        loadRememberedData: function() {
            const rememberedUsername = localStorage.getItem('rememberedUsername');
            if (rememberedUsername) {
                const usernameField = document.querySelector('[name="username"]');
                const rememberCheckbox = document.querySelector('[name="remember_me"]');
                
                if (usernameField) {
                    usernameField.value = rememberedUsername;
                }
                if (rememberCheckbox) {
                    rememberCheckbox.checked = true;
                }
            }
        },
        
        handleRememberMe: function(e) {
            if (!e.target.checked) {
                localStorage.removeItem('rememberedUsername');
            }
        }
    };
    
    // Initialize when DOM is ready and we're on the login page
    document.addEventListener('DOMContentLoaded', function() {
        if (document.body.classList.contains('page-login')) {
            LoginPage.init();
        }
    });
    
    // Export for external use
    window.LoginPage = LoginPage;
    
})();