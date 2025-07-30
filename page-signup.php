<?php
/**
 * Template Name: Signup
 * The template for displaying the signup/registration page
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package duinav
 */

// Redirect logged-in users to dashboard
if ( is_user_logged_in() ) {
    wp_redirect( home_url( '/dashboard' ) );
    exit;
}

get_header();
?>

<main id="primary" class="site-main">
    
    <div class="signup-container">
        
        <div class="signup-header">
            <h1><?php esc_html_e( 'Create Account', 'duinav' ); ?></h1>
            <p class="signup-subtitle"><?php esc_html_e( 'Join us today and get started', 'duinav' ); ?></p>
        </div>

        <form class="signup-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            
            <input type="hidden" name="action" value="custom_user_registration">
            <?php wp_nonce_field( 'user_registration', 'registration_nonce' ); ?>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="first_name"><?php esc_html_e( 'First Name', 'duinav' ); ?></label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>
                
                <div class="form-group">
                    <label for="last_name"><?php esc_html_e( 'Last Name', 'duinav' ); ?></label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="user_login"><?php esc_html_e( 'Username', 'duinav' ); ?></label>
                <input type="text" id="user_login" name="user_login" required>
                <small class="form-help"><?php esc_html_e( 'Choose a unique username', 'duinav' ); ?></small>
            </div>
            
            <div class="form-group">
                <label for="user_email"><?php esc_html_e( 'Email Address', 'duinav' ); ?></label>
                <input type="email" id="user_email" name="user_email" required>
            </div>
            
            <div class="form-group">
                <label for="user_pass"><?php esc_html_e( 'Password', 'duinav' ); ?></label>
                <div class="password-wrapper">
                    <input type="password" id="user_pass" name="user_pass" required>
                    <button type="button" class="password-toggle"><?php esc_html_e( 'Show', 'duinav' ); ?></button>
                </div>
                <div class="password-strength"></div>
                <small class="form-help"><?php esc_html_e( 'Must be at least 8 characters with uppercase, lowercase, number, and special character', 'duinav' ); ?></small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password"><?php esc_html_e( 'Confirm Password', 'duinav' ); ?></label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            
            <div class="form-group">
                <label for="phone"><?php esc_html_e( 'Phone Number', 'duinav' ); ?> <span class="optional"><?php esc_html_e( '(Optional)', 'duinav' ); ?></span></label>
                <input type="tel" id="phone" name="phone">
            </div>
            
            <div class="form-group">
                <label for="company"><?php esc_html_e( 'Company', 'duinav' ); ?> <span class="optional"><?php esc_html_e( '(Optional)', 'duinav' ); ?></span></label>
                <input type="text" id="company" name="company">
            </div>
            
            <div class="form-group checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="terms_accepted" value="1" required>
                    <span class="checkmark"></span>
                    <?php 
                    printf( 
                        esc_html__( 'I agree to the %s and %s', 'duinav' ),
                        '<a href="' . esc_url( home_url( '/terms' ) ) . '" target="_blank">' . esc_html__( 'Terms of Service', 'duinav' ) . '</a>',
                        '<a href="' . esc_url( home_url( '/privacy' ) ) . '" target="_blank">' . esc_html__( 'Privacy Policy', 'duinav' ) . '</a>'
                    );
                    ?>
                </label>
            </div>
            
            <div class="form-group checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="marketing_emails" value="1">
                    <span class="checkmark"></span>
                    <?php esc_html_e( 'I would like to receive marketing emails and updates', 'duinav' ); ?>
                </label>
            </div>
            
            <button type="submit" class="signup-button">
                <?php esc_html_e( 'Create Account', 'duinav' ); ?>
            </button>
            
            <div class="form-links">
                <div class="login-link">
                    <?php esc_html_e( 'Already have an account?', 'duinav' ); ?>
                    <a href="<?php echo esc_url( home_url( '/login' ) ); ?>">
                        <?php esc_html_e( 'Sign in', 'duinav' ); ?>
                    </a>
                </div>
            </div>
            
        </form>
        
        <!-- Social Signup Options -->
        <div class="social-signup">
            <div class="divider">
                <span><?php esc_html_e( 'Or sign up with', 'duinav' ); ?></span>
            </div>
            
            <div class="social-buttons">
                <button type="button" class="social-btn google-btn">
                    <span class="social-icon">🔍</span>
                    <?php esc_html_e( 'Google', 'duinav' ); ?>
                </button>
                
                <button type="button" class="social-btn facebook-btn">
                    <span class="social-icon">📘</span>
                    <?php esc_html_e( 'Facebook', 'duinav' ); ?>
                </button>
            </div>
        </div>

    </div>

</main><!-- #main -->

<style>
/* Additional styles specific to signup page */
body.page-signup {
    margin: 0;
    padding: 0;
}

body.page-signup .site-header,
body.page-signup .site-footer {
    display: none;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

@media (max-width: 768px) {
    .form-row {
        grid-template-columns: 1fr;
    }
}

.password-wrapper {
    position: relative;
}

.password-toggle {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #666;
    cursor: pointer;
    font-size: 0.875rem;
}

.password-strength {
    margin-top: 0.5rem;
    font-size: 0.875rem;
    font-weight: 500;
}

.password-strength.very-weak { color: #dc3545; }
.password-strength.weak { color: #fd7e14; }
.password-strength.fair { color: #ffc107; }
.password-strength.good { color: #20c997; }
.password-strength.strong { color: #28a745; }

.form-help {
    display: block;
    margin-top: 0.25rem;
    color: #666;
    font-size: 0.875rem;
}

.optional {
    color: #999;
    font-weight: normal;
}

.checkbox-group {
    display: flex;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.checkbox-label {
    display: flex;
    align-items: flex-start;
    cursor: pointer;
    font-size: 0.9rem;
    line-height: 1.4;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin-right: 8px;
    margin-top: 2px;
    flex-shrink: 0;
}

.form-links {
    text-align: center;
    margin-top: 1.5rem;
}

.form-links a {
    color: var(--secondary-color, #2ecc71);
    text-decoration: none;
}

.form-links a:hover {
    text-decoration: underline;
}

.login-link {
    margin-top: 1rem;
    font-size: 0.9rem;
}

.social-signup {
    margin-top: 2rem;
}

.divider {
    text-align: center;
    margin: 1.5rem 0;
    position: relative;
}

.divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: #ddd;
}

.divider span {
    background: white;
    padding: 0 1rem;
    color: #666;
    font-size: 0.875rem;
}

.social-buttons {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.social-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.75rem;
    border: 1px solid #ddd;
    border-radius: 4px;
    background: white;
    cursor: pointer;
    font-size: 0.9rem;
    transition: background 0.3s ease;
}

.social-btn:hover {
    background: #f8f9fa;
}

.field-error {
    color: #dc3545;
    font-size: 0.875rem;
    margin-top: 0.25rem;
    display: block;
}

input.error {
    border-color: #dc3545;
}
</style>

<?php
get_footer();
?>