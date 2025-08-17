<?php
/*
Template Name: Login
*/

get_header();
?>

<div class="duinav-login-wrapper">
    <div class="duinav-login-box">
        <div class="duinav-login-header">
            <h2 class="duinav-login-title">Welcome Back</h2>
            <p class="duinav-login-subtitle">Sign in to continue your journey</p>
        </div>

        <?php if (isset($_GET['error'])) : ?>
            <div class="duinav-alert duinav-alert-error"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])) : ?>
            <div class="duinav-alert duinav-alert-success"><?php echo esc_html(urldecode($_GET['success'])); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['email_not_verified'])) : ?>
            <div class="duinav-alert duinav-alert-warning">
                <p>Please verify your email address before logging in.</p>
                <p>Check your inbox for the verification email or <a href="#" id="showResendForm">request a new one</a>.</p>
            </div>
            <div id="resendVerificationBox" style="display: none; margin-top: 15px;">
                <form id="resendVerificationForm">
                    <input type="email" 
                           name="email" 
                           placeholder="Enter your email" 
                           required 
                           class="duinav-field-input"
                           style="margin-bottom: 10px;">
                    <button type="submit" class="duinav-secondary-button">Resend Verification Email</button>
                </form>
                <div id="resendMessage" class="duinav-alert" style="margin-top: 10px; display: none;"></div>
            </div>
        <?php endif; ?>

        <form method="POST" action="" id="duinavLoginForm" class="duinav-login-form">
            <?php wp_nonce_field('custom_login', 'login_nonce'); ?>
            
            <div class="duinav-form-field">
                <label for="duinav_username_email" class="duinav-field-label">Username or Email</label>
                <input type="text" id="duinav_username_email" name="username_email" class="duinav-field-input" required>
            </div>

            <div class="duinav-form-field">
                <label for="duinav_password" class="duinav-field-label">Password</label>
                <input type="password" id="duinav_password" name="password" class="duinav-field-input" required>
            </div>

            <div class="duinav-form-actions">
                <label class="duinav-remember-option">
                    <input type="checkbox" name="remember_me" value="1" class="duinav-checkbox">
                    <span class="duinav-checkbox-mark"></span>
                    <span class="duinav-remember-text">Remember me</span>
                </label>
                
                <a href="<?php echo home_url('/lost-password/'); ?>" class="duinav-forgot-link">
                    Forgot password?
                </a>
            </div>
            
            <!-- Honeypot field for bot protection -->
            <div style="position: absolute; left: -9999px;">
                <label for="duinav_website">Website</label>
                <input type="text" id="duinav_website" name="website" tabindex="-1" autocomplete="off">
            </div>
            
            <!-- Timestamp for bot detection -->
            <input type="hidden" name="duinav_login_timestamp" value="<?php echo time(); ?>">

            <button type="submit" class="duinav-login-button" name="login_user">
                Sign In
            </button>
        </form>

        <div class="duinav-login-footer">
            <p class="duinav-signup-prompt">
                Don't have an account? 
                <a href="<?php echo get_permalink(get_page_by_path('signup')); ?>" class="duinav-signup-link">Create one here</a>
            </p>
        </div>
    </div>
</div>

<style>
/* Additional styles for email verification alerts */
.duinav-alert-warning {
    background-color: #fef3c7;
    border: 1px solid #f59e0b;
    color: #92400e;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}

.duinav-alert-warning p {
    margin: 0 0 8px;
}

.duinav-alert-warning p:last-child {
    margin-bottom: 0;
}

.duinav-alert-warning a {
    color: #d97706;
    text-decoration: underline;
}

.duinav-alert-warning a:hover {
    color: #92400e;
}

.duinav-secondary-button {
    background-color: #e5e7eb;
    color: #374151;
    padding: 10px 20px;
    border: none;
    border-radius: 6px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
}

.duinav-secondary-button:hover {
    background-color: #d1d5db;
}

#resendMessage.duinav-alert-success {
    background-color: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
    display: block;
}

#resendMessage.duinav-alert-error {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
    display: block;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle resend verification form
    const showResendLink = document.getElementById('showResendForm');
    const resendBox = document.getElementById('resendVerificationBox');
    const resendForm = document.getElementById('resendVerificationForm');
    const resendMessage = document.getElementById('resendMessage');
    
    if (showResendLink) {
        showResendLink.addEventListener('click', function(e) {
            e.preventDefault();
            resendBox.style.display = 'block';
            showResendLink.style.display = 'none';
        });
    }
    
    if (resendForm) {
        resendForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = resendForm.querySelector('input[name="email"]').value;
            const submitBtn = resendForm.querySelector('button[type="submit"]');
            
            // Disable submit button
            submitBtn.disabled = true;
            submitBtn.textContent = 'Sending...';
            
            // Create form data
            const formData = new FormData();
            formData.append('action', 'duinav_resend_verification');
            formData.append('nonce', '<?php echo wp_create_nonce('duinav_resend_verification'); ?>');
            formData.append('email', email);
            
            // Send AJAX request
            fetch('<?php echo admin_url('admin-ajax.php'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                resendMessage.style.display = 'block';
                if (data.success) {
                    resendMessage.className = 'duinav-alert duinav-alert-success';
                    resendMessage.textContent = data.data.message;
                    resendForm.style.display = 'none';
                } else {
                    resendMessage.className = 'duinav-alert duinav-alert-error';
                    resendMessage.textContent = data.data.message || 'An error occurred. Please try again.';
                }
            })
            .catch(error => {
                resendMessage.style.display = 'block';
                resendMessage.className = 'duinav-alert duinav-alert-error';
                resendMessage.textContent = 'An error occurred. Please try again.';
            })
            .finally(() => {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = 'Resend Verification Email';
            });
        });
    }
    
    // Check URL parameters for email verification redirect
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('action') && urlParams.get('action') === 'resend_verification') {
        const userEmail = urlParams.get('user');
        if (userEmail && resendBox) {
            resendBox.style.display = 'block';
            const emailInput = resendForm.querySelector('input[name="email"]');
            if (emailInput) {
                emailInput.value = userEmail;
            }
        }
    }
});
</script>

<?php get_footer(); ?>