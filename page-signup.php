<?php
/*
Template Name: Sign Up
*/

get_header();
?>

<style>
.password-strength-indicator {
    margin-top: 10px;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.password-strength-indicator.show-requirements .password-requirements {
    max-height: 200px;
    opacity: 1;
}

.strength-bars {
    display: flex;
    gap: 4px;
    margin-bottom: 8px;
}

.strength-bar {
    height: 4px;
    flex: 1;
    background: #e0e0e0;
    border-radius: 2px;
    transition: all 0.3s ease;
}

.strength-bar.active {
    background: #4caf50;
}

.strength-bar.active.very-weak { background: #f44336; }
.strength-bar.active.weak { background: #ff9800; }
.strength-bar.active.fair { background: #ffc107; }
.strength-bar.active.good { background: #8bc34a; }
.strength-bar.active.strong { background: #4caf50; }
.strength-bar.active.very-strong { background: #2e7d32; }

.strength-text {
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 10px;
    transition: color 0.3s ease;
}

.strength-text.very-weak { color: #f44336; }
.strength-text.weak { color: #ff9800; }
.strength-text.fair { color: #ffc107; }
.strength-text.good { color: #8bc34a; }
.strength-text.strong { color: #4caf50; }
.strength-text.very-strong { color: #2e7d32; }

.password-requirements {
    list-style: none;
    padding: 0;
    margin: 0;
    font-size: 13px;
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transition: all 0.3s ease;
}

.password-requirements li {
    padding: 4px 0;
    color: #666;
    position: relative;
    padding-left: 20px;
}

.password-requirements li:before {
    content: '✗';
    position: absolute;
    left: 0;
    color: #ccc;
}

.password-requirements li.met {
    color: #4caf50;
}

.password-requirements li.met:before {
    content: '✓';
    color: #4caf50;
}

.password-strength-indicator.error-shake {
    animation: shake 0.5s;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-10px); }
    75% { transform: translateX(10px); }
}

input#password.error {
    border-color: #f44336;
}
</style>

<div class="signup-container">
    <div class="signup-form">
        <div class="form-header">
            <h2 class="form-title">Create Your Account</h2>
            <p class="form-subtitle">Start your recovery journey today</p>
        </div>

        <?php if (isset($_GET['error'])) : ?>
            <div class="message error"><?php echo esc_html(urldecode($_GET['error'])); ?></div>
        <?php endif; ?>

        <form method="POST" action="" id="signupForm" class="registration-form">
            <?php wp_nonce_field('custom_registration', 'registration_nonce'); ?>
            
            <div class="form-group">
                <label for="firstname">First Name</label>
                <input type="text" id="firstname" name="firstname" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" class="form-input" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-input" required>
                <!-- Password strength indicator will be inserted here by JavaScript -->
            </div>

            <div class="user-type-selection">
                <h3 class="selection-title">Choose Your Account Type</h3>
                
                <div class="checkbox-options">
                    <div class="checkbox-option">
                        <input type="checkbox" id="user_a" name="is_user_a" value="1">
                        <label for="user_a" class="checkbox-card">
                            <div class="option-content">
                                <div class="option-title">User A</div>
                                <div class="option-description">Basic account with standard features</div>
                            </div>
                        </label>
                    </div>

                    <div class="checkbox-option">
                        <input type="checkbox" id="user_b" name="is_user_b" value="1">
                        <label for="user_b" class="checkbox-card">
                            <div class="option-content">
                                <div class="option-title">User B</div>
                                <div class="option-description">Advanced account with premium features</div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="submit-btn" name="register_user">
                Create Account
            </button>
        </form>

        <div class="form-footer">
            <p class="signup-link">
                Have an account? 
                <a href="<?php echo get_permalink(get_page_by_path('login')); ?>">Log In here</a>
            </p>
        </div>
    </div>
</div>

<?php get_footer(); ?>