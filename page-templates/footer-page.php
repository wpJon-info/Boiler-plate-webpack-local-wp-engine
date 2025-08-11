<?php
/**
 * Template Name: Footer Page
 * Description: A clean template for footer pages like Privacy Policy, Terms of Service, etc.
 *
 * @package DUINAV
 */

get_header();
?>

<main id="primary" class="site-main footer-page-main">
    <div class="footer-page-container">
        
        <?php
        while ( have_posts() ) :
            the_post();
        ?>
            
            <article id="post-<?php the_ID(); ?>" <?php post_class( 'footer-page-content' ); ?>>
                
                <!-- Page Header -->
                <header class="footer-page-header">
                    <h1 class="footer-page-title"><?php the_title(); ?></h1>
                    
                    <!-- Breadcrumbs -->
                    <nav class="breadcrumbs">
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>">Home</a>
                        <span class="separator">/</span>
                        <span class="current"><?php the_title(); ?></span>
                    </nav>
                </header>

                <!-- Page Content -->
                <div class="footer-page-body">
                    <?php the_content(); ?>
                </div>

                <!-- Last Updated -->
                <footer class="footer-page-meta">
                    <p class="last-updated">
                        Last updated: <?php echo get_the_modified_date(); ?>
                    </p>
                </footer>

            </article>

        <?php
        endwhile; // End of the loop.
        ?>
        
        <!-- Sidebar with other footer pages -->
        <aside class="footer-page-sidebar">
            <h3>Legal & Policies</h3>
            <ul class="footer-pages-list">
                <li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>" <?php if(is_page('privacy-policy')) echo 'class="current-page"'; ?>>Privacy Policy</a></li>
                <li><a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>" <?php if(is_page('terms-of-service')) echo 'class="current-page"'; ?>>Terms of Service</a></li>
                <li><a href="<?php echo esc_url( home_url( '/cookie-policy/' ) ); ?>" <?php if(is_page('cookie-policy')) echo 'class="current-page"'; ?>>Cookie Policy</a></li>
                <li><a href="<?php echo esc_url( home_url( '/accessibility-statement/' ) ); ?>" <?php if(is_page('accessibility-statement')) echo 'class="current-page"'; ?>>Accessibility Statement</a></li>
            </ul>
            
            <h3>Company</h3>
            <ul class="footer-pages-list">
                <li><a href="<?php echo esc_url( home_url( '/learn-more-about-us/' ) ); ?>" <?php if(is_page('learn-more-about-us')) echo 'class="current-page"'; ?>>About Us</a></li>
                <li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>" <?php if(is_page('contact-us')) echo 'class="current-page"'; ?>>Contact Us</a></li>
            </ul>
        </aside>

    </div>
</main>

<?php
get_footer();