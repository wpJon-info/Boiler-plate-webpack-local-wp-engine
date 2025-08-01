/******/ (() => { // webpackBootstrap
/*!*************************************!*\
  !*** ./resources/js/pages/login.js ***!
  \*************************************/
// Simple Login Page JavaScript
document.addEventListener('DOMContentLoaded', function () {
  // Focus on first input field
  const firstInput = document.querySelector('#username_email');
  if (firstInput) {
    firstInput.focus();
  }

  // Auto-dismiss success messages after 5 seconds
  const successMessages = document.querySelectorAll('.message.success');
  successMessages.forEach(message => {
    setTimeout(() => {
      message.style.opacity = '0';
      setTimeout(() => message.remove(), 300);
    }, 5000);
  });
});
/******/ })()
;
//# sourceMappingURL=login.js.map