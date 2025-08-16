<?php
/*
Template Name: Login
*/

get_header();
?>

<div class="login-container">
    <div class="login-form">
        <div class="form-header">
            <h2 class="form-title">Welcome Back</h2>
            <p class="form-subtitle">Sign in to continue your journey</p>
        </div>

        <?php if (isset($_GET['error'])) : ?>
            <div class="message error"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['success'])) : ?>
            <div class="message success"><?php echo esc_html(urldecode($_GET['success'])); ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="loginForm" class="login-form-inner">
            <?php wp_nonce_field('custom_login', 'login_nonce'); ?>
            
            <div class="form-group">
                <label for="username_email">Username or Email</label>
                <input type="text" id="username_email" name="username_email" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" required>
            </div>

            <div class="form-options">
                <label class="remember-me">
                    <input type="checkbox" name="remember_me" value="1">
                    <span class="checkmark"></span>
                    Remember me
                </label>
                
                <a href="<?php echo home_url('/lost-password/'); ?>" class="forgot-password">
                    Forgot password?
                </a>
            </div>

            <button type="submit" class="submit-btn" name="login_user">
                Sign In
            </button>
        </form>

        <div class="form-footer">
            <p class="signup-link">
                Don't have an account? 
                <a href="<?php echo get_permalink(get_page_by_path('signup')); ?>">Create one here</a>
            </p>
        </div>
    </div>
</div>

<?php get_footer(); ?>