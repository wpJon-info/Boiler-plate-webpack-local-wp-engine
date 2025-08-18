/******/ (() => { // webpackBootstrap
/*!*******************************!*\
  !*** ./resources/js/theme.js ***!
  \*******************************/
/******/(() => {
  // webpackBootstrap
  /*!*******************************!*\
    !*** ./resources/js/theme.js ***!
    \*******************************/
  // Main theme JavaScript for Duinav
  // This will be compiled and optimized by wp-scripts

  document.addEventListener('DOMContentLoaded', function () {
    console.log('🚀 Duinav theme loaded with modern build process!');

    // DEBUG: Check what's on the page
    console.log('Debug: Looking for test-button...');
    const heroButton = document.getElementById('test-button');
    console.log('Debug: Button found?', heroButton);
    console.log('Debug: All buttons on page:', document.querySelectorAll('button'));

    // FRONT PAGE INTERACTIVITY

    // Hero button functionality
    if (heroButton) {
      console.log('Debug: Adding click event to button');
      heroButton.addEventListener('click', function () {
        alert('🎉 Hero button clicked! Your JavaScript is working perfectly!');
      });
    } else {
      console.log('Debug: Button not found - front-page.php might not be active');
    }

    // Feature cards interaction
    const featureCards = document.querySelectorAll('.feature-card');
    const resultDiv = document.getElementById('interaction-result');
    featureCards.forEach(card => {
      card.addEventListener('click', function () {
        const feature = this.getAttribute('data-feature');
        let message = '';
        switch (feature) {
          case 'scss':
            message = '🎨 SCSS is working! Variables, nesting, and functions are all compiled correctly.';
            break;
          case 'js':
            message = '⚡ JavaScript is working! Modern ES6+ features are transpiled for browser compatibility.';
            break;
          case 'build':
            message = '🔧 Build process is working! File watching, compilation, and optimization are all functional.';
            break;
          default:
            message = '✅ Everything is working!';
        }
        if (resultDiv) {
          resultDiv.querySelector('p').textContent = message;
          resultDiv.classList.add('active');

          // Remove active class after animation
          setTimeout(() => {
            resultDiv.classList.remove('active');
          }, 2000);
        }
        console.log(`Feature clicked: ${feature}`);
      });
    });

    // Your existing navigation functionality
    const mobileMenuButton = document.querySelector('.menu-toggle');
    const navigation = document.querySelector('.main-navigation');
    if (mobileMenuButton && navigation) {
      mobileMenuButton.addEventListener('click', function () {
        navigation.classList.toggle('toggled');
      });
    }
    console.log('✅ All front page interactions loaded successfully!');
  });
  /******/
})();
/******/ })()
;
//# sourceMappingURL=theme.js.map