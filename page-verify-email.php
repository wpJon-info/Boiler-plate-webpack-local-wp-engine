<?php
/*
Template Name: Verify Email
*/

// Process verification if token and email are present
$verification_result = null;
$token = isset($_GET['token']) ? sanitize_text_field($_GET['token']) : '';
$email = isset($_GET['email']) ? sanitize_email(urldecode($_GET['email'])) : '';

if (!empty($token) && !empty($email)) {
    $verification_result = duinav_verify_email_token($token, $email);
}

get_header();
?>

<div class="verify-email-container">
    <div class="verify-email-box">
        <?php if ($verification_result) : ?>
            <?php if ($verification_result['success']) : ?>
                <!-- Success State -->
                <div class="verification-status success">
                    <div class="status-icon">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polyline points="16 8 10 14 7 11"></polyline>
                        </svg>
                    </div>
                    <h1 class="status-title">Email Verified Successfully!</h1>
                    <p class="status-message"><?php echo esc_html($verification_result['message']); ?></p>
                    <p class="status-submessage">You can now log in to your account and start your recovery journey.</p>
                    <div class="action-buttons">
                        <a href="<?php echo get_permalink(get_page_by_path('login')); ?>" class="btn btn-primary">
                            Log In to Your Account
                        </a>
                    </div>
                </div>
            <?php else : ?>
                <!-- Error State -->
                <div class="verification-status error">
                    <div class="status-icon">
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <h1 class="status-title">Verification Failed</h1>
                    <p class="status-message"><?php echo esc_html($verification_result['message']); ?></p>
                    
                    <?php if (isset($verification_result['expired']) && $verification_result['expired']) : ?>
                        <p class="status-submessage">Your verification link has expired. Please request a new one.</p>
                    <?php elseif (isset($verification_result['already_verified']) && $verification_result['already_verified']) : ?>
                        <p class="status-submessage">Your email is already verified. You can log in to your account.</p>
                    <?php endif; ?>
                    
                    <div class="action-buttons">
                        <?php if (!isset($verification_result['already_verified']) || !$verification_result['already_verified']) : ?>
                            <button type="button" class="btn btn-primary" id="resendVerification">
                                Request New Verification Email
                            </button>
                        <?php endif; ?>
                        <a href="<?php echo get_permalink(get_page_by_path('login')); ?>" class="btn btn-secondary">
                            Go to Login
                        </a>
                    </div>
                    
                    <!-- Resend Form (Hidden by default) -->
                    <div id="resendForm" style="display: none; margin-top: 20px;">
                        <form id="resendVerificationForm">
                            <div class="form-group">
                                <label for="resend_email">Enter your email address:</label>
                                <input type="email" 
                                       id="resend_email" 
                                       name="email" 
                                       class="form-input" 
                                       required 
                                       placeholder="your@email.com"
                                       value="<?php echo esc_attr($email); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary">Send Verification Email</button>
                            <button type="button" class="btn btn-secondary" id="cancelResend">Cancel</button>
                        </form>
                        <div id="resendMessage" style="margin-top: 15px;"></div>
                    </div>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <!-- No Token State -->
            <div class="verification-status info">
                <div class="status-icon">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="16"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                </div>
                <h1 class="status-title">Email Verification</h1>
                <p class="status-message">This page is used to verify your email address.</p>
                <p class="status-submessage">If you're trying to verify your email, please click the link in the verification email we sent you.</p>
                <div class="action-buttons">
                    <a href="<?php echo get_permalink(get_page_by_path('login')); ?>" class="btn btn-primary">
                        Go to Login
                    </a>
                    <a href="<?php echo home_url(); ?>" class="btn btn-secondary">
                        Back to Home
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.verify-email-container {
    min-height: calc(100vh - 200px);
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background-color: #f3f4f6;
}

.verify-email-box {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
    padding: 40px;
    max-width: 500px;
    width: 100%;
    text-align: center;
}

.verification-status {
    animation: fadeIn 0.5s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.status-icon {
    margin-bottom: 24px;
}

.status-icon svg {
    width: 64px;
    height: 64px;
}

.verification-status.success .status-icon svg {
    color: #10b981;
}

.verification-status.error .status-icon svg {
    color: #ef4444;
}

.verification-status.info .status-icon svg {
    color: #3b82f6;
}

.status-title {
    font-size: 28px;
    font-weight: 700;
    margin: 0 0 16px;
    color: #111827;
}

.status-message {
    font-size: 16px;
    color: #4b5563;
    margin: 0 0 8px;
    line-height: 1.6;
}

.status-submessage {
    font-size: 14px;
    color: #6b7280;
    margin: 0 0 24px;
}

.action-buttons {
    display: flex;
    gap: 12px;
    justify-content: center;
    flex-wrap: wrap;
}

.btn {
    display: inline-block;
    padding: 12px 24px;
    font-size: 16px;
    font-weight: 500;
    text-decoration: none;
    border-radius: 6px;
    transition: all 0.3s ease;
    cursor: pointer;
    border: none;
    text-align: center;
}

.btn-primary {
    background-color: #1a56db;
    color: white;
}

.btn-primary:hover {
    background-color: #1e40af;
    transform: translateY(-1px);
}

.btn-secondary {
    background-color: #e5e7eb;
    color: #374151;
}

.btn-secondary:hover {
    background-color: #d1d5db;
}

.form-group {
    margin-bottom: 16px;
    text-align: left;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #374151;
}

.form-input {
    width: 100%;
    padding: 10px 14px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

.form-input:focus {
    outline: none;
    border-color: #1a56db;
    box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.1);
}

#resendMessage {
    padding: 12px;
    border-radius: 6px;
    font-size: 14px;
    display: none;
}

#resendMessage.success {
    background-color: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
    display: block;
}

#resendMessage.error {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    display: block;
}

@media (max-width: 640px) {
    .verify-email-box {
        padding: 30px 20px;
    }
    
    .status-title {
        font-size: 24px;
    }
    
    .action-buttons {
        flex-direction: column;
        width: 100%;
    }
    
    .btn {
        width: 100%;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const resendBtn = document.getElementById('resendVerification');
    const resendForm = document.getElementById('resendForm');
    const cancelBtn = document.getElementById('cancelResend');
    const resendVerificationForm = document.getElementById('resendVerificationForm');
    const resendMessage = document.getElementById('resendMessage');
    
    if (resendBtn) {
        resendBtn.addEventListener('click', function() {
            resendForm.style.display = 'block';
            resendBtn.style.display = 'none';
        });
    }
    
    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            resendForm.style.display = 'none';
            resendBtn.style.display = 'inline-block';
            resendMessage.style.display = 'none';
        });
    }
    
    if (resendVerificationForm) {
        resendVerificationForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('resend_email').value;
            const submitBtn = resendVerificationForm.querySelector('button[type="submit"]');
            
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
                if (data.success) {
                    resendMessage.className = 'success';
                    resendMessage.textContent = data.data.message;
                    resendMessage.style.display = 'block';
                    resendVerificationForm.style.display = 'none';
                } else {
                    resendMessage.className = 'error';
                    resendMessage.textContent = data.data.message || 'An error occurred. Please try again.';
                    resendMessage.style.display = 'block';
                }
            })
            .catch(error => {
                resendMessage.className = 'error';
                resendMessage.textContent = 'An error occurred. Please try again.';
                resendMessage.style.display = 'block';
            })
            .finally(() => {
                // Re-enable submit button
                submitBtn.disabled = false;
                submitBtn.textContent = 'Send Verification Email';
            });
        });
    }
});
</script>

<?php get_footer(); ?>