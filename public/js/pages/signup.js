/******/ (() => { // webpackBootstrap
/*!**************************************!*\
  !*** ./resources/js/pages/signup.js ***!
  \**************************************/
document.addEventListener('DOMContentLoaded', function () {
  // Get checkbox elements
  const userACheckbox = document.getElementById('user_a');
  const userBCheckbox = document.getElementById('user_b');

  // Ensure only one checkbox can be selected at a time
  if (userACheckbox && userBCheckbox) {
    userACheckbox.addEventListener('change', function () {
      if (this.checked) {
        userBCheckbox.checked = false;
      }
    });
    userBCheckbox.addEventListener('change', function () {
      if (this.checked) {
        userACheckbox.checked = false;
      }
    });
  }
});
/******/ })()
;
//# sourceMappingURL=signup.js.map