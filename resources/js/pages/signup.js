document.addEventListener('DOMContentLoaded', function() {
    // Get form elements
    const form = document.getElementById('signupForm');
    const userACheckbox = document.getElementById('user_a');
    const userBCheckbox = document.getElementById('user_b');
    const firstnameInput = document.getElementById('firstname');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const passwordInput = document.getElementById('password');
    const stateSelect = document.getElementById('user_state');

    // Ensure only one checkbox can be selected at a time
    if (userACheckbox && userBCheckbox) {
        userACheckbox.addEventListener('change', function() {
            if (this.checked) {
                userBCheckbox.checked = false;
                clearError('user-type-error');
            }
        });

        userBCheckbox.addEventListener('change', function() {
            if (this.checked) {
                userACheckbox.checked = false;
                clearError('user-type-error');
            }
        });
    }

    // Real-time validation functions
    function validateField(input, validationFn) {
        const result = validationFn(input.value);
        const errorElement = document.getElementById(input.id + '-error');
        
        if (result.errors.length > 0) {
            input.classList.add('error');
            input.setAttribute('aria-invalid', 'true');
            if (errorElement) {
                errorElement.textContent = result.errors[0];
                errorElement.style.display = 'block';
            }
            return false;
        } else {
            input.classList.remove('error');
            input.setAttribute('aria-invalid', 'false');
            if (errorElement) {
                errorElement.textContent = '';
                errorElement.style.display = 'none';
            }
            return true;
        }
    }

    function clearError(errorId) {
        const errorElement = document.getElementById(errorId);
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }
    }

    // Validation rules
    function validateFirstname(value) {
        const errors = [];
        value = value.trim();
        
        if (!value) {
            errors.push('First name is required.');
        } else if (value.length < 2) {
            errors.push('First name must be at least 2 characters long.');
        } else if (value.length > 50) {
            errors.push('First name must not exceed 50 characters.');
        } else if (!/^[a-zA-Z\s\-']+$/.test(value)) {
            errors.push('First name can only contain letters, spaces, hyphens, and apostrophes.');
        }
        
        return { errors };
    }

    function validateEmail(value) {
        const errors = [];
        value = value.trim().toLowerCase();
        
        if (!value) {
            errors.push('Email address is required.');
        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            errors.push('Please enter a valid email address.');
        } else if (value.length > 100) {
            errors.push('Email address is too long.');
        }
        
        return { errors };
    }

    function validatePhone(value) {
        const errors = [];
        // Remove all non-numeric characters
        const phoneDigits = value.replace(/[^0-9]/g, '');
        
        if (!phoneDigits) {
            errors.push('Phone number is required.');
        } else if (phoneDigits.length !== 10) {
            errors.push('Phone number must be exactly 10 digits.');
        } else {
            // Check area code
            const areaCode = phoneDigits.substring(0, 3);
            if (areaCode[0] === '0' || areaCode[0] === '1') {
                errors.push('Invalid US area code.');
            }
            
            // Check prefix
            const prefix = phoneDigits.substring(3, 6);
            if (prefix[0] === '0' || prefix[0] === '1') {
                errors.push('Invalid phone number prefix.');
            }
            
            // Check for all same digits
            if (/^(\d)\1{9}$/.test(phoneDigits)) {
                errors.push('Phone number cannot be all the same digit.');
            }
        }
        
        return { errors };
    }

    function formatPhoneNumber(input) {
        const value = input.value.replace(/[^\d]/g, '');
        let formattedValue = '';
        
        if (value.length > 0) {
            if (value.length <= 3) {
                formattedValue = `(${value}`;
            } else if (value.length <= 6) {
                formattedValue = `(${value.slice(0, 3)}) ${value.slice(3)}`;
            } else {
                formattedValue = `(${value.slice(0, 3)}) ${value.slice(3, 6)}-${value.slice(6, 10)}`;
            }
        }
        
        input.value = formattedValue;
    }


    function validateState(value) {
        const errors = [];
        if (!value || value === '') {
            errors.push('Please select your state.');
        }
        return { errors };
    }

    // Add real-time validation
    if (firstnameInput) {
        firstnameInput.addEventListener('blur', function() {
            validateField(this, validateFirstname);
        });
    }

    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            validateField(this, validateEmail);
        });
    }

    if (phoneInput) {
        phoneInput.addEventListener('blur', function() {
            validateField(this, validatePhone);
        });
        
        // Format as user types
        phoneInput.addEventListener('input', function() {
            formatPhoneNumber(this);
        });
    }


    if (stateSelect) {
        stateSelect.addEventListener('blur', function() {
            validateField(this, validateState);
        });

        // Also validate on change for better UX
        stateSelect.addEventListener('change', function() {
            if (this.value) {
                validateField(this, validateState);
            }
        });
    }

    // Password strength checker
    if (passwordInput) {
        // Create password strength indicator
        const passwordStrengthDiv = document.createElement('div');
        passwordStrengthDiv.className = 'password-strength-indicator';
        passwordStrengthDiv.innerHTML = `
            <div class="strength-bars">
                <span class="strength-bar"></span>
                <span class="strength-bar"></span>
                <span class="strength-bar"></span>
                <span class="strength-bar"></span>
                <span class="strength-bar"></span>
            </div>
            <p class="strength-text"></p>
            <ul class="password-requirements">
                <li data-requirement="length">At least 8 characters</li>
                <li data-requirement="lowercase">One lowercase letter</li>
                <li data-requirement="uppercase">One uppercase letter</li>
                <li data-requirement="number">One number</li>
                <li data-requirement="special">One special character (!@#$%^&*)</li>
            </ul>
        `;

        // Insert after password input but before error span
        const passwordError = document.getElementById('password-error');
        if (passwordError) {
            passwordInput.parentNode.insertBefore(passwordStrengthDiv, passwordError);
        } else {
            passwordInput.parentNode.appendChild(passwordStrengthDiv);
        }

        // Check password on input
        passwordInput.addEventListener('input', function() {
            const result = checkPasswordStrength(this.value);
            updatePasswordStrengthUI(result, passwordStrengthDiv);
        });

        // Show requirements on focus
        passwordInput.addEventListener('focus', function() {
            passwordStrengthDiv.classList.add('show-requirements');
        });
    }

    // Form submission validation
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const errors = [];

            // Validate all fields
            if (!validateField(firstnameInput, validateFirstname)) {
                isValid = false;
                errors.push('Please correct the first name field.');
            }

            if (!validateField(emailInput, validateEmail)) {
                isValid = false;
                errors.push('Please correct the email field.');
            }

            if (!validateField(phoneInput, validatePhone)) {
                isValid = false;
                errors.push('Please correct the phone number field.');
            }

          
            // Check password strength
            const passwordResult = checkPasswordStrength(passwordInput.value);
            if (passwordResult.score < 3 || !passwordResult.allRequirementsMet) {
                isValid = false;
                passwordInput.classList.add('error');
                const passwordStrengthDiv = passwordInput.parentNode.querySelector('.password-strength-indicator');
                if (passwordStrengthDiv) {
                    passwordStrengthDiv.classList.add('error-shake');
                    setTimeout(() => passwordStrengthDiv.classList.remove('error-shake'), 500);
                }
                errors.push('Please create a stronger password.');
            }

            // Validate state selection
            if (!validateField(stateSelect, validateState)) {
                isValid = false;
                errors.push('Please select your state.');
            }

            // Check user type selection (if checkboxes exist)
            if (userACheckbox && userBCheckbox) {
                if (!userACheckbox.checked && !userBCheckbox.checked) {
                    isValid = false;
                    const userTypeError = document.getElementById('user-type-error');
                    if (userTypeError) {
                        userTypeError.textContent = 'Please select an account type.';
                        userTypeError.style.display = 'block';
                    }
                    errors.push('Please select an account type.');
                }
            }

            if (!isValid) {
                e.preventDefault();

                // Focus on first error field
                const firstError = form.querySelector('.error');
                if (firstError) {
                    firstError.focus();
                }

                // Show summary error if needed
                console.error('Form validation errors:', errors);
            }
        });
    }

    function checkPasswordStrength(password) {
        let score = 0;
        const requirements = {
            length: false,
            lowercase: false,
            uppercase: false,
            number: false,
            special: false
        };

        // Check each requirement
        if (password.length >= 8) {
            score++;
            requirements.length = true;
        }
        if (password.length >= 12) score++; // Bonus for extra length

        if (/[a-z]/.test(password)) {
            score++;
            requirements.lowercase = true;
        }

        if (/[A-Z]/.test(password)) {
            score++;
            requirements.uppercase = true;
        }

        if (/[0-9]/.test(password)) {
            score++;
            requirements.number = true;
        }

        if (/[^A-Za-z0-9]/.test(password)) {
            score++;
            requirements.special = true;
        }

        // Bonus for mixing multiple character types
        const typeCount = Object.values(requirements).filter(Boolean).length;
        if (typeCount >= 4) score++;

        return {
            score: Math.min(score, 5),
            requirements: requirements,
            allRequirementsMet: Object.values(requirements).every(Boolean)
        };
    }

    function updatePasswordStrengthUI(result, element) {
        const strengthTexts = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
        const strengthClasses = ['very-weak', 'weak', 'fair', 'good', 'strong', 'very-strong'];

        // Update strength bars
        const bars = element.querySelectorAll('.strength-bar');
        bars.forEach((bar, index) => {
            if (index < result.score) {
                bar.classList.add('active');
                bar.className = 'strength-bar active ' + strengthClasses[result.score - 1];
            } else {
                bar.className = 'strength-bar';
            }
        });

        // Update strength text
        const strengthText = element.querySelector('.strength-text');
        strengthText.textContent = result.score > 0 ? strengthTexts[result.score - 1] : '';
        strengthText.className = 'strength-text ' + (result.score > 0 ? strengthClasses[result.score - 1] : '');

        // Update requirements list
        const requirementItems = element.querySelectorAll('.password-requirements li');
        requirementItems.forEach(item => {
            const req = item.getAttribute('data-requirement');
            if (result.requirements[req]) {
                item.classList.add('met');
            } else {
                item.classList.remove('met');
            }
        });

        // Update main indicator class
        element.className = 'password-strength-indicator';
        if (result.score > 0) {
            element.classList.add(strengthClasses[result.score - 1]);
        }
        if (result.allRequirementsMet) {
            element.classList.add('all-requirements-met');
        }
    }
});