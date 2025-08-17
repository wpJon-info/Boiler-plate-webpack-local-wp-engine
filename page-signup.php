<?php
/*
Template Name: Sign Up
*/

get_header();
?>

<div class="signup-container">
    <div class="signup-form">
        <div class="form-header">
            <h2 class="form-title">Create Your Account</h2>
            <p class="form-subtitle">Start your recovery journey today</p>
        </div>

        <?php if (isset($_GET['error'])) : ?>
            <div class="message error" role="alert"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
        <?php endif; ?>
        
        <?php if (isset($_GET['success']) && $_GET['success'] === 'registered') : ?>
            <div class="message success" role="alert">
                <h3>Registration Successful!</h3>
                <p>Please check your email to verify your account. We've sent a verification link to your email address.</p>
                <p>The verification link will expire in 48 hours.</p>
            </div>
        <?php else : ?>

        <form method="POST" action="" id="signupForm" class="registration-form" novalidate>
            <?php wp_nonce_field('custom_registration', 'registration_nonce'); ?>
            
            <div class="form-group">
                <label for="firstname">First Name <span class="required" aria-label="required">*</span></label>
                <input type="text" 
                       id="firstname" 
                       name="firstname" 
                       class="form-input" 
                       required 
                       aria-required="true"
                       aria-describedby="firstname-error"
                       minlength="2"
                       maxlength="50"
                       pattern="[a-zA-Z\s\-']+"
                       title="First name can only contain letters, spaces, hyphens, and apostrophes">
                <span id="firstname-error" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="email">Email Address <span class="required" aria-label="required">*</span></label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       class="form-input" 
                       required 
                       aria-required="true"
                       aria-describedby="email-error"
                       maxlength="100"
                       title="Please enter a valid email address">
                <span id="email-error" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="username">Username <span class="required" aria-label="required">*</span></label>
                <input type="text" 
                       id="username" 
                       name="username" 
                       class="form-input" 
                       required 
                       aria-required="true"
                       aria-describedby="username-error"
                       minlength="3"
                       maxlength="60"
                       pattern="[a-z][a-z0-9_-]+"
                       title="Username must start with a letter and can only contain lowercase letters, numbers, underscores, and hyphens">
                <span id="username-error" class="field-error" role="alert"></span>
            </div>

            <div class="form-group">
                <label for="password">Password <span class="required" aria-label="required">*</span></label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-input" 
                       required 
                       aria-required="true"
                       aria-describedby="password-error"
                       minlength="8"
                       maxlength="128"
                       title="Password must be at least 8 characters long">
                <span id="password-error" class="field-error" role="alert"></span>
                <!-- Password strength indicator will be inserted here by JavaScript -->
            </div>

            <div class="form-group">
                <label for="user_state">Your State</label>
                <?php
                // Get Florida state
                $florida_state = get_page_by_path('florida', OBJECT, 'duinav_state');
                $florida_state_id = $florida_state ? $florida_state->ID : '';
                ?>
                <input type="text" 
                       id="user_state_display" 
                       class="form-input" 
                       value="Florida" 
                       disabled
                       style="background-color: #f5f5f5; cursor: not-allowed;">
                <input type="hidden" name="user_state" value="<?php echo esc_attr($florida_state_id); ?>">
            </div>

            <!-- Honeypot field - hidden from real users -->
            <div class="form-group" style="position: absolute; left: -9999px; top: -9999px;">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            
            <!-- Alternative honeypot using CSS -->
            <div class="form-group duinav-hp-field">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="duinav_phone" tabindex="-1" autocomplete="off">
            </div>

            <?php /* Commented out for now - Account Type Selection
            <div class="user-type-selection">
                <h3 class="selection-title">Choose Your Account Type <span class="required" aria-label="required">*</span></h3>
                <div id="user-type-error" class="field-error" role="alert"></div>
                
                <div class="checkbox-options">
                    <div class="checkbox-option">
                        <input type="checkbox" 
                               id="user_a" 
                               name="is_user_a" 
                               value="1"
                               aria-describedby="user-type-error">
                        <label for="user_a" class="checkbox-card">
                            <div class="option-content">
                                <div class="option-title">User A</div>
                                <div class="option-description">Basic account with standard features</div>
                            </div>
                        </label>
                    </div>

                    <div class="checkbox-option">
                        <input type="checkbox" 
                               id="user_b" 
                               name="is_user_b" 
                               value="1"
                               aria-describedby="user-type-error">
                        <label for="user_b" class="checkbox-card">
                            <div class="option-content">
                                <div class="option-title">User B</div>
                                <div class="option-description">Advanced account with premium features</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>
            */ ?>

            <!-- Default to User A for now -->
            <input type="hidden" name="is_user_a" value="1">

            <!-- Timestamp field for additional bot detection -->
            <input type="hidden" name="duinav_registration_time" value="<?php echo time(); ?>">

            <button type="submit" class="submit-btn" name="register_user">
                Create Account
            </button>
            
            <p class="form-note"><span class="required">*</span> indicates required fields</p>
            <p class="form-note" style="margin-top: 10px; font-size: 14px; color: #666;">
                By creating an account, you agree to verify your email address before accessing the platform.
            </p>
        </form>
        
        <?php endif; ?>

        <div class="form-footer">
            <p class="signup-link">
                Have an account? 
                <a href="<?php echo get_permalink(get_page_by_path('login')); ?>">Log In here</a>
            </p>
        </div>
    </div>
</div>

<style>
.message.success {
    background-color: #d4edda;
    border: 1px solid #c3e6cb;
    color: #155724;
    padding: 20px;
    border-radius: 4px;
    margin-bottom: 20px;
}

.message.success h3 {
    margin-top: 0;
    margin-bottom: 10px;
    font-size: 20px;
}

.message.success p {
    margin-bottom: 10px;
}

.message.success p:last-child {
    margin-bottom: 0;
}
</style>

<?php get_footer(); ?>