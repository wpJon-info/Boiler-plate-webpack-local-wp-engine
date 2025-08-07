document.addEventListener('DOMContentLoaded', function() {
    // Get checkbox elements
    const userACheckbox = document.getElementById('user_a');
    const userBCheckbox = document.getElementById('user_b');

    // Ensure only one checkbox can be selected at a time
    if (userACheckbox && userBCheckbox) {
        userACheckbox.addEventListener('change', function() {
            if (this.checked) {
                userBCheckbox.checked = false;
            }
        });

        userBCheckbox.addEventListener('change', function() {
            if (this.checked) {
                userACheckbox.checked = false;
            }
        });
    }

    // Password strength checker
    const passwordInput = document.getElementById('password');
    const form = document.getElementById('signupForm');
    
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
        
        // Insert after password input
        passwordInput.parentNode.insertBefore(passwordStrengthDiv, passwordInput.nextSibling);
        
        // Check password on input
        passwordInput.addEventListener('input', function() {
            const result = checkPasswordStrength(this.value);
            updatePasswordStrengthUI(result, passwordStrengthDiv);
        });
        
        // Show requirements on focus
        passwordInput.addEventListener('focus', function() {
            passwordStrengthDiv.classList.add('show-requirements');
        });
        
        // Prevent form submission if password is weak
        if (form) {
            form.addEventListener('submit', function(e) {
                const result = checkPasswordStrength(passwordInput.value);
                if (result.score < 3) {
                    e.preventDefault();
                    passwordInput.classList.add('error');
                    passwordStrengthDiv.classList.add('error-shake');
                    setTimeout(() => passwordStrengthDiv.classList.remove('error-shake'), 500);
                }
            });
        }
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