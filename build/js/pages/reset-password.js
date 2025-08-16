/******/ (() => { // webpackBootstrap
/*!**********************************************!*\
  !*** ./resources/js/pages/reset-password.js ***!
  \**********************************************/
document.addEventListener('DOMContentLoaded', function () {
  // Get form elements
  const form = document.getElementById('resetPasswordForm');
  const newPasswordInput = document.getElementById('new_password');
  const confirmPasswordInput = document.getElementById('confirm_password');
  const submitBtn = document.querySelector('.submit-btn');
  if (!form) return;

  // Password validation
  if (newPasswordInput) {
    newPasswordInput.addEventListener('blur', function () {
      validatePassword(this);
    });
    newPasswordInput.addEventListener('input', function () {
      clearError(this);
      if (confirmPasswordInput.value) {
        validatePasswordMatch();
      }
    });
  }
  if (confirmPasswordInput) {
    confirmPasswordInput.addEventListener('blur', function () {
      validatePasswordMatch();
    });
    confirmPasswordInput.addEventListener('input', function () {
      clearError(this);
      validatePasswordMatch();
    });
  }

  // Form submission - FIXED VERSION
  form.addEventListener('submit', function (e) {
    // Clear previous errors
    clearAllErrors();

    // Validate form
    let isValid = true;
    if (!validatePassword(newPasswordInput)) {
      isValid = false;
    }
    if (!validatePasswordMatch()) {
      isValid = false;
    }
    if (!isValid) {
      // Only prevent submission if validation fails
      e.preventDefault();
      return false;
    }

    // If validation passes, show loading state and let form submit naturally
    setLoadingState(true);
    // Don't call e.preventDefault() here - let the form submit!
  });

  // Validate password strength
  function validatePassword(input) {
    const value = input.value;
    const errorElement = document.getElementById('password-error');
    const errors = [];
    if (!value) {
      showError(input, errorElement, 'Password is required.');
      return false;
    }

    // Check minimum length
    if (value.length < 8) {
      errors.push('Password must be at least 8 characters long.');
    }

    // Check for lowercase
    if (!/[a-z]/.test(value)) {
      errors.push('Password must contain at least one lowercase letter.');
    }

    // Check for uppercase
    if (!/[A-Z]/.test(value)) {
      errors.push('Password must contain at least one uppercase letter.');
    }

    // Check for number
    if (!/[0-9]/.test(value)) {
      errors.push('Password must contain at least one number.');
    }

    // Check for special character
    if (!/[!@#$%^&*(),.?":{}|<>]/.test(value)) {
      errors.push('Password must contain at least one special character.');
    }
    if (errors.length > 0) {
      showError(input, errorElement, errors[0]); // Show first error
      return false;
    }
    clearError(input);
    return true;
  }

  // Validate password match
  function validatePasswordMatch() {
    const newPassword = newPasswordInput.value;
    const confirmPassword = confirmPasswordInput.value;
    const errorElement = document.getElementById('confirm-error');
    if (!confirmPassword) {
      showError(confirmPasswordInput, errorElement, 'Please confirm your password.');
      return false;
    }
    if (newPassword !== confirmPassword) {
      showError(confirmPasswordInput, errorElement, 'Passwords do not match.');
      return false;
    }
    clearError(confirmPasswordInput);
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
    const errorElement = document.getElementById(input.id.replace('_', '-') + '-error');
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

  // Set loading state
  function setLoadingState(isLoading) {
    if (isLoading) {
      submitBtn.classList.add('loading');
      submitBtn.disabled = true;
      newPasswordInput.disabled = true;
      confirmPasswordInput.disabled = true;
    } else {
      submitBtn.classList.remove('loading');
      submitBtn.disabled = false;
      newPasswordInput.disabled = false;
      confirmPasswordInput.disabled = false;
    }
  }

  // Auto-focus first password field
  if (newPasswordInput) {
    newPasswordInput.focus();
  }
});
/******/ })()
;
//# sourceMappingURL=reset-password.js.map