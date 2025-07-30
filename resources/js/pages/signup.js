// Signup page functionality - Vanilla JS
(function() {
    'use strict';
    
    const SignupPage = {
        form: null,
        passwordStrengthMeter: null,
        
        init: function() {
            this.form = document.querySelector('.signup-form');
            if (this.form) {
                this.bindEvents();
                this.initPasswordStrength();
            }
        },
        
        bindEvents: function() {
            // Form submission
            this.form.addEventListener('submit', this.handleSignup.bind(this));
            
            // Field validation
            const inputs = this.form.querySelectorAll('input');
            inputs.forEach(input => {
                input.addEventListener('blur', this.validateField.bind(this));
                input.addEventListener('input', this.clearErrors.bind(this));
            });
            
            // Special handling for specific fields
            const emailField = document.querySelector('[name="email"]');
            if (emailField) {
                emailField.addEventListener('blur', this.checkEmailAvailability.bind(this));
            }
            
            const passwordField = document.querySelector('[name="password"]');
            if (passwordField) {
                passwordField.addEventListener('input', this.updatePasswordStrength.bind(this));
            }
            
            const confirmPasswordField = document.querySelector('[name="confirm_password"]');
            if (confirmPasswordField) {
                confirmPasswordField.addEventListener('input', this.validatePasswordMatch.bind(this));
            }
        },
        
        handleSignup: function(e) {
            e.preventDefault();
            
            if (!this.validateForm()) {
                return;
            }
            
            const formData = new FormData(this.form);
            const signupData = {
                firstName: formData.get('first_name'),
                lastName: formData.get('last_name'),
                email: formData.get('email'),
                password: formData.get('password'),
                confirmPassword: formData.get('confirm_password'),
                termsAccepted: formData.get('terms_accepted') === 'on'
            };
            
            // Final validation
            if (!this.finalValidation(signupData)) {
                return;
            }
            
            // Show loading state
            this.setLoadingState(true);
            
            // Submit signup
            this.submitSignup(signupData);
        },
        
        submitSignup: function(signupData) {
            if (typeof duinavAjax !== 'undefined') {
                const formData = new FormData();
                formData.append('action', 'duinav_ajax_handler');
                formData.append('action_type', 'user_signup');
                Object.keys(signupData).forEach(key => {
                    formData.append(key, signupData[key]);
                });
                formData.append('nonce', duinavAjax.nonce);
                
                fetch(duinavAjax.ajaxurl, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        this.handleSignupSuccess(data);
                    } else {
                        this.handleSignupError(data.message || 'Signup failed');
                    }
                })
                .catch(error => {
                    console.error('Signup error:', error);
                    this.handleSignupError('Network error occurred');
                })
                .finally(() => {
                    this.setLoadingState(false);
                });
            } else {
                // Fallback
                setTimeout(() => {
                    this.setLoadingState(false);
                    this.showMessage('AJAX not configured', 'error');
                }, 1000);
            }
        },
        
        handleSignupSuccess: function(data) {
            this.showMessage('Account created successfully! Please check your email to verify your account.', 'success');
            
            // Clear form
            this.form.reset();
            
            // Redirect after delay
            setTimeout(() => {
                window.location.href = data.redirect_url || '/login';
            }, 3000);
        },
        
        handleSignupError: function(message) {
            this.showMessage(message, 'error');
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
            
            // Clear existing errors
            this.clearFieldError(field);
            
            // Required field validation
            if (field.hasAttribute('required') && !value) {
                this.showFieldError(field, 'This field is required');
                isValid = false;
            }
            
            // Specific field validations
            if (value) {
                switch (field.name) {
                    case 'first_name':
                    case 'last_name':
                        if (value.length < 2) {
                            this.showFieldError(field, 'Name must be at least 2 characters');
                            isValid = false;
                        }
                        break;
                        
                    case 'email':
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(value)) {
                            this.showFieldError(field, 'Please enter a valid email address');
                            isValid = false;
                        }
                        break;
                        
                    case 'password':
                        if (value.length < 8) {
                            this.showFieldError(field, 'Password must be at least 8 characters');
                            isValid = false;
                        } else if (!this.isPasswordStrong(value)) {
                            this.showFieldError(field, 'Password must contain uppercase, lowercase, number, and special character');
                            isValid = false;
                        }
                        break;
                        
                    case 'confirm_password':
                        const passwordField = document.querySelector('[name="password"]');
                        if (value !== passwordField.value) {
                            this.showFieldError(field, 'Passwords do not match');
                            isValid = false;
                        }
                        break;
                }
            }
            
            return isValid;
        },
        
        finalValidation: function(signupData) {
            // Check terms acceptance
            if (!signupData.termsAccepted) {
                this.showMessage('Please accept the terms and conditions', 'error');
                return false;
            }
            
            // Password match validation
            if (signupData.password !== signupData.confirmPassword) {
                this.showMessage('Passwords do not match', 'error');
                return false;
            }
            
            return true;
        },
        
        isPasswordStrong: function(password) {
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumbers = /\d/.test(password);
            const hasSpecialChar = /[!@#$%^&*(),.?":{}|<>]/.test(password);
            
            return hasUppercase && hasLowercase && hasNumbers && hasSpecialChar;
        },
        
        updatePasswordStrength: function(e) {
            const password = e.target.value;
            const strengthMeter = document.querySelector('.password-strength');
            
            if (!strengthMeter) return;
            
            let strength = 0;
            let strengthText = '';
            let strengthClass = '';
            
            if (password.length >= 8) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[!@#$%^&*(),.?":{}|<>]/.test(password)) strength++;
            
            switch (strength) {
                case 0:
                case 1:
                    strengthText = 'Very Weak';
                    strengthClass = 'very-weak';
                    break;
                case 2:
                    strengthText = 'Weak';
                    strengthClass = 'weak';
                    break;
                case 3:
                    strengthText = 'Fair';
                    strengthClass = 'fair';
                    break;
                case 4:
                    strengthText = 'Good';
                    strengthClass = 'good';
                    break;
                case 5:
                    strengthText = 'Strong';
                    strengthClass = 'strong';
                    break;
            }
            
            strengthMeter.textContent = strengthText;
            strengthMeter.className = `password-strength ${strengthClass}`;
        },
        
        validatePasswordMatch: function(e) {
            const confirmPassword = e.target.value;
            const password = document.querySelector('[name="password"]').value;
            
            this.clearFieldError(e.target);
            
            if (confirmPassword && confirmPassword !== password) {
                this.showFieldError(e.target, 'Passwords do not match');
            }
        },
        
        checkEmailAvailability: function(e) {
            const email = e.target.value.trim();
            
            if (!email || !this.isValidEmail(email)) return;
            
            // Show checking indicator
            const checkingIndicator = document.createElement('span');
            checkingIndicator.className = 'email-checking';
            checkingIndicator.textContent = 'Checking availability...';
            e.target.parentNode.appendChild(checkingIndicator);
            
            // Simulate email availability check
            setTimeout(() => {
                checkingIndicator.remove();
                
                // This would normally be an AJAX call to check email availability
                const isAvailable = !email.includes('taken'); // Simulate logic
                
                if (!isAvailable) {
                    this.showFieldError(e.target, 'This email is already registered');
                }
            }, 1000);
        },
        
        isValidEmail: function(email) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(email);
        },
        
        initPasswordStrength: function() {
            const passwordField = document.querySelector('[name="password"]');
            if (passwordField && !document.querySelector('.password-strength')) {
                const strengthMeter = document.createElement('div');
                strengthMeter.className = 'password-strength';
                passwordField.parentNode.appendChild(strengthMeter);
            }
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
            const submitButton = this.form.querySelector('.signup-button');
            const inputs = this.form.querySelectorAll('input');
            
            if (loading) {
                submitButton.disabled = true;
                submitButton.textContent = 'Creating Account...';
                inputs.forEach(input => input.disabled = true);
            } else {
                submitButton.disabled = false;
                submitButton.textContent = 'Create Account';
                inputs.forEach(input => input.disabled = false);
            }
        },
        
        showMessage: function(message, type = 'info') {
            // Remove existing messages
            const existingMessage = document.querySelector('.signup-message');
            if (existingMessage) {
                existingMessage.remove();
            }
            
            // Create new message
            const messageElement = document.createElement('div');
            messageElement.className = `signup-message ${type}`;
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
        }
    };
    
    // Initialize when DOM is ready and we're on the signup page
    document.addEventListener('DOMContentLoaded', function() {
        if (document.body.classList.contains('page-signup')) {
            SignupPage.init();
        }
    });
    
    // Export for external use
    window.SignupPage = SignupPage;
    
})();