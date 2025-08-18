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

        <!-- Related Pages -->
        <aside class="footer-page-sidebar">
            <h3>Legal Information</h3>
            <ul class="footer-pages-list">
                <li><a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a></li>
                <li><a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>">Terms of Service</a></li>
                <li><a href="<?php echo esc_url( home_url( '/disclaimer/' ) ); ?>">Disclaimer</a></li>
                <li><a href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Contact Us</a></li>
            </ul>
        </aside>

    </div>
</main>

<?php
get_footer();
?>