<?php
/**
 * Template Name: Dashboard
 * The dashboard page template
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package duinav
 */

// Redirect if not logged in
if (!is_user_logged_in()) {
    wp_redirect(home_url('/login'));
    exit;
}

$current_user = wp_get_current_user();
$user_progress = get_user_meta(get_current_user_id(), 'course_progress', true);
if (!$user_progress) {
    $user_progress = array(
        'completed_modules' => 4,
        'total_modules' => 8,
        'percentage' => 50
    );
}

get_header();
?>

<main id="primary" class="site-main dashboard-page">
    <!-- Header -->
    <header class="dashboard-header">
        <div class="header-content">
            <div class="welcome-message">
                <h1 class="welcome-title">
                    <?php 
                    $display_name = $current_user->first_name ? $current_user->first_name : $current_user->display_name;
                    printf(esc_html__('Welcome %s', 'duinav'), esc_html($display_name)); 
                    ?>
                </h1>
                <p class="welcome-subtitle"><?php esc_html_e('Continue your DUI recovery journey', 'duinav'); ?></p>
            </div>
            <div class="user-menu">
                <div class="user-progress">
                    <div class="progress-ring" data-percentage="<?php echo $user_progress['percentage']; ?>">
                        <span><?php echo $user_progress['percentage']; ?>%</span>
                    </div>
                    <span><?php echo $user_progress['completed_modules']; ?> of <?php echo $user_progress['total_modules']; ?> modules completed</span>
                </div>
                <div class="user-avatar-container">
                    <div class="user-avatar" id="userAvatarButton">
                        <?php echo strtoupper(substr($current_user->first_name, 0, 1) . substr($current_user->last_name, 0, 1)); ?>
                    </div>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-header">
                            <div class="user-info">
                                <div class="user-name"><?php echo esc_html($display_name); ?></div>
                                <div class="user-email"><?php echo esc_html($current_user->user_email); ?></div>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <div class="dropdown-item">
                            <a href="<?php echo wp_logout_url(home_url()); ?>" class="logout-link">
                                <span class="logout-icon">🚪</span>
                                <?php esc_html_e('Sign Out', 'duinav'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <div class="main-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-section">
                <h3 class="sidebar-title"><?php esc_html_e('Your Progress', 'duinav'); ?></h3>
                <div class="progress-overview">
                    <div class="progress-circle" data-percentage="<?php echo $user_progress['percentage']; ?>">
                        <span><?php echo $user_progress['percentage']; ?>%</span>
                    </div>
                    <div class="progress-stats">
                        <div class="stat">
                            <div class="stat-number"><?php echo $user_progress['completed_modules']; ?></div>
                            <div class="stat-label"><?php esc_html_e('Completed', 'duinav'); ?></div>
                        </div>
                        <div class="stat">
                            <div class="stat-number"><?php echo $user_progress['total_modules'] - $user_progress['completed_modules']; ?></div>
                            <div class="stat-label"><?php esc_html_e('Remaining', 'duinav'); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="sidebar-section">
                <h3 class="sidebar-title"><?php esc_html_e('Quick Actions', 'duinav'); ?></h3>
                <ul class="quick-actions">
                    <li><a href="#" class="active">📚 <?php esc_html_e('Course Overview', 'duinav'); ?></a></li>
                    <li><a href="#">📋 <?php esc_html_e('Assessment Results', 'duinav'); ?></a></li>
                    <li><a href="#">📁 <?php esc_html_e('My Documents', 'duinav'); ?></a></li>
                    <li><a href="#">🔗 <?php esc_html_e('Resource Links', 'duinav'); ?></a></li>
                    <li><a href="#">📞 <?php esc_html_e('Attorney Directory', 'duinav'); ?></a></li>
                    <li><a href="#">❓ <?php esc_html_e('Get Help', 'duinav'); ?></a></li>
                </ul>
            </div>

            <div class="sidebar-section">
                <h3 class="sidebar-title"><?php esc_html_e('Important Deadlines', 'duinav'); ?></h3>
                <div class="deadline-alert">
                    <div class="deadline-title"><?php esc_html_e('DMV Hearing', 'duinav'); ?></div>
                    <div class="deadline-date"><?php esc_html_e('March 15, 2025 (7 days)', 'duinav'); ?></div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="content-header">
                <div class="breadcrumb">
                    <a href="<?php echo home_url(); ?>"><?php esc_html_e('Home', 'duinav'); ?></a> › 
                    <a href="#"><?php esc_html_e('Courses', 'duinav'); ?></a> › 
                    <?php esc_html_e('Florida DUI Recovery System', 'duinav'); ?>
                </div>
                <h1 class="page-title"><?php esc_html_e('Florida DUI Recovery System', 'duinav'); ?></h1>
                <p class="page-subtitle"><?php esc_html_e('Your complete step-by-step guide to navigating your DUI case', 'duinav'); ?></p>
            </div>

            <div class="content-body">
                <div class="modules-list">
                    <?php
                    $modules = array(
                        array(
                            'id' => 1,
                            'title' => 'Personalized Assessment & Action Plan',
                            'description' => 'Complete questionnaire and receive your customized roadmap',
                            'status' => 'completed',
                            'progress' => 100,
                            'lessons_completed' => 3,
                            'total_lessons' => 3,
                            'lessons' => array(
                                array('title' => 'Complete Initial Assessment', 'duration' => '15 min', 'completed' => true),
                                array('title' => 'Review Your Personalized Plan', 'duration' => '10 min', 'completed' => true),
                                array('title' => 'Download Action Checklist', 'duration' => '5 min', 'completed' => true)
                            )
                        ),
                        array(
                            'id' => 2,
                            'title' => 'Emergency "Getting Started" Checklist',
                            'description' => 'Critical first 10 days to protect your driving privileges',
                            'status' => 'completed',
                            'progress' => 100,
                            'lessons_completed' => 4,
                            'total_lessons' => 4,
                            'lessons' => array()
                        ),
                        array(
                            'id' => 3,
                            'title' => 'Vetted Resource Directory',
                            'description' => 'Pre-approved DUI schools, IID providers, and applications',
                            'status' => 'completed',
                            'progress' => 100,
                            'lessons_completed' => 2,
                            'total_lessons' => 2,
                            'lessons' => array()
                        ),
                        array(
                            'id' => 4,
                            'title' => 'Sanctions & Reinstatement Masterclass',
                            'description' => 'Understanding fines, penalties, and license reinstatement',
                            'status' => 'completed',
                            'progress' => 100,
                            'lessons_completed' => 5,
                            'total_lessons' => 5,
                            'lessons' => array()
                        ),
                        array(
                            'id' => 5,
                            'title' => 'Ignition Interlock Device (IID) Complete Guide',
                            'description' => 'Everything you need to know about IID requirements and installation',
                            'status' => 'current',
                            'progress' => 60,
                            'lessons_completed' => 3,
                            'total_lessons' => 5,
                            'lessons' => array(
                                array('title' => 'Understanding IID Requirements', 'duration' => '20 min', 'completed' => true),
                                array('title' => 'Choosing the Right Provider', 'duration' => '15 min', 'completed' => true),
                                array('title' => 'Installation Process', 'duration' => '12 min', 'completed' => true),
                                array('title' => 'Maintenance & Calibration', 'duration' => '18 min', 'completed' => false),
                                array('title' => 'Removal Process', 'duration' => '10 min', 'completed' => false)
                            )
                        ),
                        array(
                            'id' => 6,
                            'title' => 'DETER Program Deep Dive',
                            'description' => 'Wet reckless plea bargain program eligibility and process',
                            'status' => 'locked',
                            'progress' => 0,
                            'lessons_completed' => 0,
                            'total_lessons' => 4,
                            'lessons' => array()
                        ),
                        array(
                            'id' => 7,
                            'title' => 'Interactive Forms & Court Prep',
                            'description' => 'Downloadable resources and court preparation materials',
                            'status' => 'locked',
                            'progress' => 0,
                            'lessons_completed' => 0,
                            'total_lessons' => 6,
                            'lessons' => array()
                        ),
                        array(
                            'id' => 8,
                            'title' => 'Attorney Selection & Legal Strategy',
                            'description' => 'Finding the right attorney and working effectively with counsel',
                            'status' => 'locked',
                            'progress' => 0,
                            'lessons_completed' => 0,
                            'total_lessons' => 3,
                            'lessons' => array()
                        )
                    );

                    foreach ($modules as $module): ?>
                        <div class="module-item <?php echo $module['status']; ?>" data-module-id="<?php echo $module['id']; ?>">
                            <div class="module-header">
                                <div class="module-icon">
                                    <?php if ($module['status'] === 'completed'): ?>
                                        ✓
                                    <?php elseif ($module['status'] === 'locked'): ?>
                                        🔒
                                    <?php else: ?>
                                        <?php echo $module['id']; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="module-info">
                                    <h3><?php esc_html_e('Module ' . $module['id'] . ': ' . $module['title'], 'duinav'); ?></h3>
                                    <p><?php echo esc_html($module['description']); ?></p>
                                </div>
                                <div class="module-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $module['progress']; ?>%"></div>
                                    </div>
                                    <span><?php echo $module['lessons_completed']; ?>/<?php echo $module['total_lessons']; ?></span>
                                </div>
                                <div class="module-status status-<?php echo $module['status']; ?>">
                                    <?php if ($module['status'] === 'completed'): ?>
                                        <?php esc_html_e('Completed', 'duinav'); ?>
                                    <?php elseif ($module['status'] === 'current'): ?>
                                        <?php esc_html_e('In Progress', 'duinav'); ?>
                                    <?php else: ?>
                                        <?php esc_html_e('Locked', 'duinav'); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($module['lessons'])): ?>
                                <div class="module-details">
                                    <ul class="lessons-list">
                                        <?php foreach ($module['lessons'] as $index => $lesson): ?>
                                            <li class="lesson-item">
                                                <div class="lesson-check <?php echo $lesson['completed'] ? 'completed' : ''; ?>">
                                                    <?php echo $lesson['completed'] ? '✓' : ($index + 1); ?>
                                                </div>
                                                <div class="lesson-info">
                                                    <div class="lesson-title"><?php echo esc_html($lesson['title']); ?></div>
                                                    <div class="lesson-duration"><?php echo esc_html($lesson['duration']); ?></div>
                                                </div>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Next Steps -->
                <div class="next-steps">
                    <h3>🎯 <?php esc_html_e('Your Next Step', 'duinav'); ?></h3>
                    <p><?php esc_html_e('Complete Module 5 to unlock the DETER Program Deep Dive and learn about potential plea bargain opportunities.', 'duinav'); ?></p>
                    <a href="#" class="btn-continue"><?php esc_html_e('Continue Learning', 'duinav'); ?> →</a>
                </div>
            </div>
        </main>
    </div>
</main>

<?php
get_footer();
?>