<?php
/*
Template Name: Lost Password
*/

get_header();
?>

<div class="lost-password-container">
    <div class="lost-password-form">
        <div class="form-header">
            <h2 class="form-title">Reset Your Password</h2>
            <p class="form-subtitle">Enter your email address and we'll send you a link to reset your password</p>
        </div>

        <?php if (isset($_GET['error'])) : ?>
            <div class="message error" role="alert"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])) : ?>
            <div class="message success" role="alert"><?php echo esc_html(urldecode($_GET['success'])); ?></div>
        <?php endif; ?>

        <?php if (!isset($_GET['success'])) : ?>
        <form method="POST" action="" id="lostPasswordForm" class="lost-password-form-inner" novalidate>
            <?php wp_nonce_field('duinav_lost_password', 'lost_password_nonce'); ?>
            
            <div class="form-group">
                <label for="user_email">Email Address <span class="required" aria-label="required">*</span></label>
                <input type="email" 
                       id="user_email" 
                       name="user_email" 
                       class="form-input" 
                       required 
                       aria-required="true"
                       aria-describedby="email-error"
                       placeholder="Enter your email address">
                <span id="email-error" class="field-error" role="alert"></span>
            </div>

            <!-- Honeypot field -->
            <div class="form-group duinav-hp-field">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <!-- Timestamp field -->
            <input type="hidden" name="duinav_reset_timestamp" value="<?php echo time(); ?>">

            <button type="submit" class="submit-btn" name="request_reset">
                Send Reset Link
            </button>
        </form>
        <?php endif; ?>

        <div class="form-footer">
            <p class="back-to-login">
                Remember your password? 
                <a href="<?php echo get_permalink(get_page_by_path('login')); ?>">Back to Login</a>
            </p>
        </div>
    </div>
</div>

<?php get_footer(); ?>