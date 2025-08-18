<?php
/*
Template Name: Sign Up
*/

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Redirect if already logged in
if (is_user_logged_in()) {
    wp_redirect(duinav_get_dashboard_url(get_current_user_id()));
    exit;
}

// Get any stored errors
$error_key = 'duinav_signup_errors_' . md5($_SERVER['REMOTE_ADDR']);
$stored_errors = get_transient($error_key);

// Get saved form data
$form_data_key = 'duinav_signup_form_data_' . md5($_SERVER['REMOTE_ADDR']);
$saved_form_data = get_transient($form_data_key);

// DEBUG - Remove this after testing
error_log('Signup page loaded');
error_log('Error key: ' . $error_key);
error_log('GET params: ' . print_r($_GET, true));
error_log('Stored errors: ' . print_r($stored_errors, true));
error_log('Saved form data: ' . print_r($saved_form_data, true));

if ($stored_errors) {
    delete_transient($error_key);
}
if ($saved_form_data) {
    delete_transient($form_data_key);
}

// Get field-specific errors
$field_errors = $stored_errors['fields'] ?? array();

get_header();
?>

<div class="signup-container">
    <div class="signup-form">
        <div class="form-header">
            <h2 class="form-title">Create Your Account</h2>
            <p class="form-subtitle">Start your recovery journey today</p>
        </div>

        <?php if (isset($_GET['error']) && $stored_errors && !empty($field_errors)) : ?>
            <div class="message error" role="alert">
                <strong>Please fix the following errors:</strong>
                <ul>
                    <?php foreach ($field_errors as $field => $error) : ?>
                        <li><?php echo esc_html($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php elseif (isset($_GET['error'])) : ?>
            <div class="message error" role="alert">
                <?php echo esc_html(urldecode($_GET['error'])); ?>
            </div>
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
                       class="form-input <?php echo isset($field_errors['firstname']) ? 'error' : ''; ?>" 
                       value="<?php echo esc_attr($saved_form_data['firstname'] ?? $_POST['firstname'] ?? ''); ?>"
                       required 
                       aria-required="true"
                       aria-describedby="firstname-error"
                       minlength="2"
                       maxlength="50"
                       pattern="[a-zA-Z\s\-']+"
                       title="First name can only contain letters, spaces, hyphens, and apostrophes">
                <?php if (isset($field_errors['firstname'])) : ?>
                    <span id="firstname-error" class="field-error" role="alert" style="display: block;">
                        <?php echo esc_html($field_errors['firstname']); ?>
                    </span>
                <?php else : ?>
                    <span id="firstname-error" class="field-error" role="alert"></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="email">Email Address <span class="required" aria-label="required">*</span></label>
                <input type="email" 
                       id="email" 
                       name="email" 
                       class="form-input <?php echo isset($field_errors['email']) ? 'error' : ''; ?>" 
                       value="<?php echo esc_attr($saved_form_data['email'] ?? $_POST['email'] ?? ''); ?>"
                       required 
                       aria-required="true"
                       aria-describedby="email-error"
                       maxlength="100"
                       title="Please enter a valid email address">
                <p class="field-note" style="margin-top: 5px; margin-bottom: 5px; font-size: 0.85em; color: #666;">
                    Your username will be created automatically from your email address.
                </p>
                <?php if (isset($field_errors['email'])) : ?>
                    <span id="email-error" class="field-error" role="alert" style="display: block;">
                        <?php echo esc_html($field_errors['email']); ?>
                    </span>
                <?php else : ?>
                    <span id="email-error" class="field-error" role="alert"></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="phone">Phone Number <span class="required" aria-label="required">*</span></label>
                <input type="tel" 
                       id="phone" 
                       name="phone" 
                       class="form-input <?php echo isset($field_errors['phone']) ? 'error' : ''; ?>" 
                       value="<?php echo esc_attr($saved_form_data['phone'] ?? $_POST['phone'] ?? ''); ?>"
                       required 
                       aria-required="true"
                       aria-describedby="phone-error phone-hint"
                       placeholder="(123) 456-7890"
                       maxlength="14"
                       pattern="\([0-9]{3}\) [0-9]{3}-[0-9]{4}"
                       title="Please enter phone in format: (123) 456-7890">
                <span id="phone-hint" class="field-hint">US phone number only</span>
                <?php if (isset($field_errors['phone'])) : ?>
                    <span id="phone-error" class="field-error" role="alert" style="display: block;">
                        <?php echo esc_html($field_errors['phone']); ?>
                    </span>
                <?php else : ?>
                    <span id="phone-error" class="field-error" role="alert"></span>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="password">Password <span class="required" aria-label="required">*</span></label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       class="form-input <?php echo isset($field_errors['password']) ? 'error' : ''; ?>" 
                       required 
                       aria-required="true"
                       aria-describedby="password-error"
                       minlength="8"
                       maxlength="128"
                       title="Password must be at least 8 characters long">
                <?php if (isset($field_errors['password'])) : ?>
                    <span id="password-error" class="field-error" role="alert" style="display: block;">
                        <?php echo esc_html($field_errors['password']); ?>
                    </span>
                <?php else : ?>
                    <span id="password-error" class="field-error" role="alert"></span>
                <?php endif; ?>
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
                <?php if (isset($field_errors['state'])) : ?>
                    <span class="field-error" role="alert" style="display: block;">
                        <?php echo esc_html($field_errors['state']); ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Honeypot field - hidden from real users -->
            <div class="form-group" style="position: absolute; left: -9999px; top: -9999px;">
                <label for="website">Website</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>
            
            <!-- Alternative honeypot using CSS -->
            <div class="form-group duinav-hp-field">
                <label for="fax">Fax</label>
                <input type="text" id="fax" name="duinav_fax" tabindex="-1" autocomplete="off">
            </div>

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
                <a href="<?php echo esc_url(get_permalink(get_page_by_path('login'))); ?>">Log In here</a>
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

.message.error {
    background-color: #fee;
    border: 2px solid #f44336;
    color: #d32f2f;
    padding: 15px 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    animation: slideDown 0.3s ease-out;
}

.message.error strong {
    display: block;
    margin-bottom: 8px;
}

.message.error ul {
    margin: 0;
    padding-left: 20px;
}

.message.error ul li {
    margin-bottom: 5px;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* Honeypot CSS - make sure this is in your theme's style.css or this file */
.duinav-hp-field {
    position: absolute !important;
    left: -9999px !important;
    top: -9999px !important;
    height: 0 !important;
    width: 0 !important;
    z-index: -1 !important;
    overflow: hidden !important;
}
</style>

<?php get_footer(); ?>