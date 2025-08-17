document.addEventListener('DOMContentLoaded', function() {
    // Get form elements
    const form = document.getElementById('passwordResetConfirmedForm');
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    // Password strength checker
    if (newPasswordInput) {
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
            newPasswordInput.parentNode.insertBefore(passwordStrengthDiv, passwordError);
        } else {
            newPasswordInput.parentNode.appendChild(passwordStrengthDiv);
        }
        
        // Check password on input
        newPasswordInput.addEventListener('input', function() {
            const result = checkPasswordStrength(this.value);
            updatePasswordStrengthUI(result, passwordStrengthDiv);
            
            // Also validate password match if confirm field has value
            if (confirmPasswordInput.value) {
                validatePasswordMatch();
            }
        });
        
        // Show requirements on focus
        newPasswordInput.addEventListener('focus', function() {
            passwordStrengthDiv.classList.add('show-requirements');
        });
    }
    
    // Validate password match
    function validatePasswordMatch() {
        const confirmError = document.getElementById('confirm-error');
        if (newPasswordInput.value !== confirmPasswordInput.value) {
            confirmPasswordInput.classList.add('error');
            confirmPasswordInput.setAttribute('aria-invalid', 'true');
            if (confirmError) {
                confirmError.textContent = 'Passwords do not match.';
                confirmError.style.display = 'block';
            }
            return false;
        } else {
            confirmPasswordInput.classList.remove('error');
            confirmPasswordInput.setAttribute('aria-invalid', 'false');
            if (confirmError) {
                confirmError.textContent = '';
                confirmError.style.display = 'none';
            }
            return true;
        }
    }
    
    // Add real-time validation for confirm password
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', validatePasswordMatch);
        confirmPasswordInput.addEventListener('blur', validatePasswordMatch);
    }
    
    // Form submission validation
    if (form) {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const errors = [];
            
            // Check password strength
            const passwordResult = checkPasswordStrength(newPasswordInput.value);
            const passwordStrengthDiv = document.querySelector('.password-strength-indicator');
            
            if (passwordResult.score < 3 || !passwordResult.allRequirementsMet) {
                isValid = false;
                newPasswordInput.classList.add('error');
                newPasswordInput.setAttribute('aria-invalid', 'true');
                
                const passwordError = document.getElementById('password-error');
                if (passwordError) {
                    passwordError.textContent = 'Please create a stronger password that meets all requirements.';
                    passwordError.style.display = 'block';
                }
                
                if (passwordStrengthDiv) {
                    passwordStrengthDiv.classList.add('error-shake');
                    setTimeout(() => passwordStrengthDiv.classList.remove('error-shake'), 500);
                }
                
                errors.push('Please create a stronger password.');
            }
            
            // Check password match
            if (!validatePasswordMatch()) {
                isValid = false;
                errors.push('Passwords do not match.');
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