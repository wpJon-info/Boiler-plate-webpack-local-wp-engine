document.addEventListener('DOMContentLoaded', function() {
    // Get form elements
    const form = document.getElementById('lostPasswordForm');
    const emailInput = document.getElementById('user_email');
    const submitBtn = document.querySelector('.submit-btn');

    if (!form) {
        console.log('DUINAV DEBUG: No form found');
        return;
    }

    console.log('DUINAV DEBUG: Lost password form initialized');

    // Email validation regex
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    // Real-time email validation
    if (emailInput) {
        emailInput.addEventListener('blur', function() {
            validateEmail(this);
        });

        emailInput.addEventListener('input', function() {
            clearError(this);
        });
    }

    // Form submission
    form.addEventListener('submit', function(e) {
        console.log('DUINAV DEBUG: Form submit event triggered');
        console.log('DUINAV DEBUG: Email value:', emailInput.value);
        
        e.preventDefault();

        // Clear previous errors
        clearAllErrors();

        // Validate email
        let isValid = true;
        
        if (!validateEmail(emailInput)) {
            isValid = false;
            console.log('DUINAV DEBUG: Email validation failed');
        }

        if (isValid) {
            console.log('DUINAV DEBUG: Validation passed, submitting form with email:', emailInput.value);
            
            // Show loading state
            setLoadingState(true);
            
            // IMPORTANT: Set the email value to ensure it's submitted
            emailInput.disabled = false; // Make sure it's not disabled
            emailInput.value = emailInput.value.trim(); // Ensure clean value
            
            // Log all form data
            const formData = new FormData(form);
            console.log('DUINAV DEBUG: Form data being submitted:');
            for (let [key, value] of formData.entries()) {
                console.log(`  ${key}: ${value}`);
            }
            
            // FIX: Create a hidden input for request_reset since button name might not be submitted
            let requestResetInput = document.createElement('input');
            requestResetInput.type = 'hidden';
            requestResetInput.name = 'request_reset';
            requestResetInput.value = '1';
            form.appendChild(requestResetInput);
            
            // Submit form using a timeout to ensure all values are set
            setTimeout(function() {
                // Make sure email is not disabled before submitting
                emailInput.disabled = false;
                form.submit();
            }, 100);
        } else {
            console.log('DUINAV DEBUG: Validation failed, not submitting');
        }
    });

    // Validate email function
    function validateEmail(input) {
        const value = input.value.trim();
        const errorElement = document.getElementById('email-error');
        
        console.log('DUINAV DEBUG: Validating email:', value);
        
        if (!value) {
            showError(input, errorElement, 'Email address is required.');
            return false;
        }
        
        if (!emailRegex.test(value)) {
            showError(input, errorElement, 'Please enter a valid email address.');
            return false;
        }
        
        clearError(input);
        return true;
    }

    // Show error
    function showError(input, errorElement, message) {
        input.classList.add('error');
        input.setAttribute('aria-invalid', 'true');
        if (errorElement) {
            errorElement.textContent = message;
            errorElement.style.display = 'block';
        }
    }

    // Clear error
    function clearError(input) {
        input.classList.remove('error');
        input.setAttribute('aria-invalid', 'false');
        const errorElement = document.getElementById(input.id + '-error');
        if (errorElement) {
            errorElement.textContent = '';
            errorElement.style.display = 'none';
        }
    }

    // Clear all errors
    function clearAllErrors() {
        const inputs = form.querySelectorAll('.form-input');
        inputs.forEach(input => clearError(input));
    }

    // Set loading state - FIXED to not disable email field
    function setLoadingState(isLoading) {
        if (isLoading) {
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            // DON'T disable the email input - it needs to be submitted!
            // emailInput.disabled = true; // REMOVED THIS LINE
        } else {
            submitBtn.classList.remove('loading');
            submitBtn.disabled = false;
            emailInput.disabled = false;
        }
    }

    // Auto-focus email field
    if (emailInput && !emailInput.value) {
        emailInput.focus();
    }
    
    // TEMPORARY: Add option to bypass JS validation
    window.bypassValidation = function() {
        form.onsubmit = null;
        console.log('DUINAV DEBUG: JS validation bypassed, form will submit normally');
    };
    console.log('DUINAV DEBUG: To bypass JS validation, run: bypassValidation()');
});