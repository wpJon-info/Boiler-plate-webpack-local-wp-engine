<?php
/**
 * The front page template file
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package duinav
 */

get_header();
?>

<main id="primary" class="site-main">

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-container">
            <div class="hero-content">
                <h1 class="hero-title">
                    Navigate Your Florida DUI with <span class="highlight">Complete Confidence</span>
                </h1>
                
                <p class="hero-subtitle">
                    <?php 
                    $hero_subtitle = get_theme_mod( 'hero_subtitle', __( 'The comprehensive online course that\'s helped 2,847+ Floridians successfully resolve their DUI case and get their life back on track.', 'duinav' ) );
                    echo esc_html( $hero_subtitle );
                    ?>
                </p>
                
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-number">2,847+</span>
                        <span class="stat-label"><?php esc_html_e( 'Students', 'duinav' ); ?></span>
                    </div>
                    <div class="stat">
                        <span class="stat-number">94%</span>
                        <span class="stat-label"><?php esc_html_e( 'Success Rate', 'duinav' ); ?></span>
                    </div>
                    <div class="stat">
                        <span class="stat-number">$3,200</span>
                        <span class="stat-label"><?php esc_html_e( 'Avg. Savings', 'duinav' ); ?></span>
                    </div>
                </div>

                <div class="hero-cta">
                    <a href="<?php echo esc_url( home_url( '/signup' ) ); ?>" class="btn-primary cta-button">
                        <?php esc_html_e( 'Start Your Recovery Today', 'duinav' ); ?>
                    </a>
                    <div class="price-info">
                        <span class="price-original">$497</span>
                        <span class="price-current">$297</span>
                        <div class="price-save"><?php esc_html_e( 'Save $200 Today', 'duinav' ); ?></div>
                    </div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="course-preview">
                    <div class="preview-header">
                        <div class="preview-icon">📚</div>
                        <div class="preview-title"><?php esc_html_e( 'Course Preview', 'duinav' ); ?></div>
                    </div>
                    <ul class="module-list">
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'Personalized Assessment & Action Plan', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'Emergency 10-Day Checklist', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'Vetted Resource Directory', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'Sanctions & Reinstatement Guide', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'IID Complete Handbook', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'DETER Program Mastery', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'Court Preparation Kit', 'duinav' ); ?></span>
                        </li>
                        <li>
                            <div class="module-check">✓</div>
                            <span><?php esc_html_e( 'Attorney Selection Guide', 'duinav' ); ?></span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Social Proof -->
    <section class="social-proof">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title"><?php esc_html_e( 'Trusted by Thousands of Florida Residents', 'duinav' ); ?></h2>
                <p class="section-subtitle"><?php esc_html_e( 'See how our systematic approach has helped people just like you navigate their DUI case successfully', 'duinav' ); ?></p>
            </div>

            <div class="testimonials-grid">
                <div class="testimonial-card fade-in">
                    <div class="testimonial-content">
                        <?php esc_html_e( '"This course was a lifesaver. The step-by-step approach eliminated all the guesswork and stress. I got my license back 3 months faster than my friend who went through this alone."', 'duinav' ); ?>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">SM</div>
                        <div class="author-info">
                            <h4><?php esc_html_e( 'Sarah Martinez', 'duinav' ); ?></h4>
                            <p><?php esc_html_e( 'Tampa, FL • Marketing Manager', 'duinav' ); ?></p>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card fade-in">
                    <div class="testimonial-content">
                        <?php esc_html_e( '"The personalized assessment was incredibly accurate. It told me exactly what I needed to do and when. Probably saved me $5,000+ in potential mistakes and attorney fees."', 'duinav' ); ?>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">MR</div>
                        <div class="author-info">
                            <h4><?php esc_html_e( 'Michael Rodriguez', 'duinav' ); ?></h4>
                            <p><?php esc_html_e( 'Miami, FL • Small Business Owner', 'duinav' ); ?></p>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card fade-in">
                    <div class="testimonial-content">
                        <?php esc_html_e( '"I was completely lost after my arrest. This system gave me clarity and confidence. The resource directory alone was worth the entire price of the course."', 'duinav' ); ?>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">JL</div>
                        <div class="author-info">
                            <h4><?php esc_html_e( 'Jennifer Lee', 'duinav' ); ?></h4>
                            <p><?php esc_html_e( 'Jacksonville, FL • Teacher', 'duinav' ); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Course Content -->
    <section class="course-content">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title"><?php esc_html_e( 'Everything You Need to Navigate Your DUI Case', 'duinav' ); ?></h2>
                <p class="section-subtitle"><?php esc_html_e( '8 comprehensive modules designed to take you from confusion to clarity', 'duinav' ); ?></p>
            </div>

            <div class="modules-grid">
                <div class="module-card fade-in">
                    <div class="module-icon">1</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Personalized Assessment & Action Plan', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Complete our comprehensive questionnaire and receive your customized roadmap with immediate next steps, deadlines, and priorities based on your specific arrest circumstances.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">2</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Emergency "Getting Started" Checklist', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Critical tasks you must complete in the first 10 days to protect your driving privileges and avoid automatic license suspension.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">3</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Vetted Resource Directory', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Pre-approved DUI schools, certified ignition interlock device providers, and hardship license application resources - no more endless searching.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">4</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Sanctions & Reinstatement Masterclass', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Complete breakdown of fines, jail time possibilities, FR-44 insurance requirements, and the exact license reinstatement process.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">5</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Ignition Interlock Device (IID) Complete Guide', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Duration tables, vendor comparisons, installation scheduling, maintenance requirements, and tips to minimize costs and hassle.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">6</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'DETER Program Deep Dive', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Eligibility requirements, application process, and timeline for the wet reckless plea bargain program that could significantly reduce your penalties.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">7</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Interactive Forms & Court Prep', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'Downloadable checklists and preparation materials for hearings, class enrollments, and IID installations - never be unprepared again.', 'duinav' ); ?></p>
                    </div>
                </div>

                <div class="module-card fade-in">
                    <div class="module-icon">8</div>
                    <div class="module-info">
                        <h3><?php esc_html_e( 'Attorney Selection & Legal Strategy', 'duinav' ); ?></h3>
                        <p><?php esc_html_e( 'How to find and evaluate the right attorney for your case, plus tips on working effectively with legal counsel to get the best outcome.', 'duinav' ); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Final CTA -->
    <section class="final-cta" id="enroll">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title"><?php esc_html_e( 'Ready to Take Control of Your DUI Case?', 'duinav' ); ?></h2>
                <p class="section-subtitle"><?php esc_html_e( 'Join 2,847+ Floridians who\'ve successfully navigated their DUI with our proven system', 'duinav' ); ?></p>
            </div>

            <div class="cta-card">
                <div class="timer">
                    <div class="timer-title">⏰ <?php esc_html_e( 'Special Pricing Expires Soon', 'duinav' ); ?></div>
                    <div class="timer-display" id="countdown">23:47:12</div>
                </div>

                <div class="price-info" style="margin: 32px 0;">
                    <span class="price-original"><?php esc_html_e( 'Regular Price: $497', 'duinav' ); ?></span>
                    <span class="price-current"><?php esc_html_e( 'Today: $297', 'duinav' ); ?></span>
                    <div class="price-save"><?php esc_html_e( 'You Save $200', 'duinav' ); ?></div>
                </div>

                <a href="<?php echo esc_url( home_url( '/signup' ) ); ?>" class="btn-primary" style="width: 100%; margin-bottom: 16px;">
                    🔒 <?php esc_html_e( 'Get Instant Access - $297', 'duinav' ); ?>
                </a>
                
                <p style="color: #6b7280; font-size: 0.875rem;">
                    ✅ <?php esc_html_e( 'Instant Access', 'duinav' ); ?> • ✅ <?php esc_html_e( '60-Day Guarantee', 'duinav' ); ?> • ✅ <?php esc_html_e( 'Lifetime Updates', 'duinav' ); ?>
                </p>
            </div>
        </div>
    </section>

</main><!-- #main -->

<?php
get_footer();