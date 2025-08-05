<?php
/**
 * The header for our theme
 *
 * This is the template that displays all of the <head> section and everything up until <div id="content">
 *
 * @link https://developer.wordpress.org/themes/basics/template-files/#template-partials
 *
 * @package duinav
 */

?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="https://gmpg.org/xfn/11">

	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<div id="page" class="site">
	<a class="skip-link screen-reader-text" href="#primary"><?php esc_html_e( 'Skip to content', 'duinav' ); ?></a>

	<!-- Promo Banner -->
	<?php 
	// Check if we should show the promo banner
	$show_promo = get_theme_mod( 'show_promo_banner', true );
	$is_dashboard = is_page('dashboard');
	$is_lesson = is_singular(array('lesson', 'duinav_lesson'));
	
	// Only show promo banner if enabled AND not on dashboard or lesson pages
	if ( $show_promo && !$is_dashboard && !$is_lesson ) : 
	?>
	<div class="promo-banner">
		<?php 
		$promo_text = get_theme_mod( 'promo_banner_text', __( '🎓 Limited Time: Save $200 on your Florida DUI Recovery System - Offer expires in 24 hours', 'duinav' ) );
		echo esc_html( $promo_text );
		?>
	</div>
	<?php endif; ?>

	<header id="masthead" class="site-header header">
		<nav class="nav" role="navigation" aria-label="<?php esc_attr_e( 'Primary Navigation', 'duinav' ); ?>">
			<div class="site-branding">
				<?php
				the_custom_logo();
				if ( is_front_page() && is_home() ) :
					?>
					<h1 class="site-title logo">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
							DUI<span style="color: #3b82f6;">Nav</span>
						</a>
					</h1>
					<?php
				else :
					?>
					<p class="site-title logo">
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
							DUI<span style="color: #3b82f6;">Nav</span>
						</a>
					</p>
					<?php
				endif;
				$duinav_description = get_bloginfo( 'description', 'display' );
				if ( $duinav_description || is_customize_preview() ) :
					?>
					<p class="site-description"><?php echo $duinav_description; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
				<?php endif; ?>
			</div><!-- .site-branding -->

			<button class="menu-toggle" aria-controls="primary-menu" aria-expanded="false">
				<?php esc_html_e( 'Primary Menu', 'duinav' ); ?>
			</button>
			
			<?php
			if ( is_user_logged_in() ) {
				// Show logged-in user menu
				wp_nav_menu(
					array(
						'theme_location' => 'logged-in-menu',
						'menu_id'        => 'primary-menu',
						'menu_class'     => 'main-navigation',
						'fallback_cb'    => false,
					)
				);
			} else {
				// Show logged-out user menu
				wp_nav_menu(
					array(
						'theme_location' => 'logged-out-menu',
						'menu_id'        => 'primary-menu',
						'menu_class'     => 'main-navigation',
						'fallback_cb'    => false,
					)
				);
			}
			?>

			<!-- UPDATED: Header CTA with both buttons -->
			<div class="header-cta">
				<?php if ( is_user_logged_in() ) : ?>
					<!-- Logged-in users see Dashboard button -->
					<a href="<?php echo esc_url( home_url( '/dashboard' ) ); ?>" class="nav-cta">
						<?php esc_html_e( 'Dashboard', 'duinav' ); ?>
					</a>
				<?php else : ?>
					<!-- Logged-out users see both Get Started and Log In buttons -->
					<a href="<?php echo esc_url( home_url( '/signup' ) ); ?>" class="nav-cta">
						<?php esc_html_e( 'Get Started', 'duinav' ); ?>
					</a>
					<a href="<?php echo esc_url( home_url( '/login' ) ); ?>" class="nav-login">
						<?php esc_html_e( 'Log In', 'duinav' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</nav><!-- #site-navigation -->
	</header><!-- #masthead -->