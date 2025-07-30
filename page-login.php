<?php
/**
 * Template Name: Login
 * The template for displaying the login page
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
    
    <div class="login-container">
        
        <div class="login-header">
            <h1><?php esc_html_e( 'Welcome Back', 'duinav' ); ?></h1>
            <p class="login-subtitle"><?php esc_html_e( 'Please sign in to your account', 'duinav' ); ?></p>
        </div>

        <form class="login-form" method="post" action="<?php echo esc_url( wp_login_url() ); ?>">
            
            <div class="form-group">
                <label for="username"><?php esc_html_e( 'Username or Email', 'duinav' ); ?></label>
                <input type="text" id="username" name="log" required>
            </div>
            
            <div class="form-group">
                <label for="password"><?php esc_html_e( 'Password', 'duinav' ); ?></label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="pwd" required>
                    <button type="button" class="password-toggle"><?php esc_html_e( 'Show', 'duinav' ); ?></button>
                </div>
            </div>
            
            <div class="form-group checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="rememberme" value="forever">
                    <span class="checkmark"></span>
                    <?php esc_html_e( 'Remember me', 'duinav' ); ?>
                </label>
            </div>
            
            <?php wp_nonce_field( 'login_nonce', 'login_nonce_field' ); ?>
            
            <button type="submit" class="login-button">
                <?php esc_html_e( 'Sign In', 'duinav' ); ?>
            </button>
            
            <div class="form-links">
                <div class="forgot-password">
                    <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">
                        <?php esc_html_e( 'Forgot your password?', 'duinav' ); ?>
                    </a>
                </div>
                
                <div class="signup-link">
                    <?php esc_html_e( "Don't have an account?", 'duinav' ); ?>
                    <a href="<?php echo esc_url( home_url( '/signup' ) ); ?>">
                        <?php esc_html_e( 'Sign up', 'duinav' ); ?>
                    </a>
                </div>
            </div>
            
        </form>
        
        <!-- Social Login Options -->
        <div class="social-login">
            <div class="divider">
                <span><?php esc_html_e( 'Or continue with', 'duinav' ); ?></span>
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
/* Additional styles specific to login page */
body.page-login {
    margin: 0;
    padding: 0;
}

body.page-login .site-header,
body.page-login .site-footer {
    display: none;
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

.checkbox-group {
    display: flex;
    align-items: center;
}

.checkbox-label {
    display: flex;
    align-items: center;
    cursor: pointer;
    font-size: 0.9rem;
}

.checkbox-label input[type="checkbox"] {
    width: auto;
    margin-right: 8px;
}

.form-links {
    text-align: center;
    margin-top: 1.5rem;
}

.form-links a {
    color: var(--primary-color, #3498db);
    text-decoration: none;
}

.form-links a:hover {
    text-decoration: underline;
}

.signup-link {
    margin-top: 1rem;
    font-size: 0.9rem;
}

.social-login {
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
</style>

<?php
get_footer();
?>