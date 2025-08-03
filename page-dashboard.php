<?php
/**
 * Template Name: Dashboard
 * The dashboard page template with clickable checkboxes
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
$user_id = get_current_user_id();

// Get user's progress
$user_progress = duinav_get_user_progress($user_id);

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
                    <div class="progress-ring" data-percentage="<?php echo $user_progress['overall']['percentage']; ?>">
                        <span><?php echo $user_progress['overall']['percentage']; ?>%</span>
                    </div>
                    <span class="module-count-text"><?php echo $user_progress['overall']['completed_modules']; ?> of <?php echo $user_progress['overall']['total_modules']; ?> modules completed</span>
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
                    <div class="progress-circle" data-percentage="<?php echo $user_progress['overall']['percentage']; ?>">
                        <span><?php echo $user_progress['overall']['percentage']; ?>%</span>
                    </div>
                    <div class="progress-stats">
                        <div class="stat">
                            <div class="stat-number"><?php echo $user_progress['overall']['completed_modules']; ?></div>
                            <div class="stat-label"><?php esc_html_e('Completed', 'duinav'); ?></div>
                        </div>
                        <div class="stat">
                            <div class="stat-number"><?php echo $user_progress['overall']['total_modules'] - $user_progress['overall']['completed_modules']; ?></div>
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
                    $modules_structure = duinav_get_modules_structure();
                    
                    foreach ($modules_structure as $module_id => $module): 
                        // Get module progress data
                        $module_progress = isset($user_progress['modules'][$module_id]) ? $user_progress['modules'][$module_id] : array(
                            'percentage' => 0,
                            'completed_lessons' => 0,
                            'total_lessons' => count($module['lessons']),
                            'status' => duinav_get_module_status($module_id, $user_id)
                        );
                        ?>
                        <div class="module-item <?php echo $module_progress['status']; ?>" data-module-id="<?php echo $module_id; ?>" data-progress="<?php echo $module_progress['percentage']; ?>" data-completed-lessons="<?php echo $module_progress['completed_lessons']; ?>" data-total-lessons="<?php echo $module_progress['total_lessons']; ?>">
                            <div class="module-header">
                                <div class="module-icon">
                                    <?php if ($module_progress['status'] === 'completed'): ?>
                                        ✓
                                    <?php elseif ($module_progress['status'] === 'locked'): ?>
                                        🔒
                                    <?php else: ?>
                                        <?php echo $module_id; ?>
                                    <?php endif; ?>
                                </div>
                                <div class="module-info">
                                    <h3><?php echo esc_html('Module ' . $module_id . ': ' . $module['title']); ?></h3>
                                    <p><?php echo esc_html($module['description'] ?? 'Module description'); ?></p>
                                </div>
                                <div class="module-progress">
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $module_progress['percentage']; ?>%"></div>
                                    </div>
                                    <span><?php echo $module_progress['completed_lessons']; ?>/<?php echo $module_progress['total_lessons']; ?></span>
                                </div>
                                <div class="module-status status-<?php echo $module_progress['status']; ?>">
                                    <?php if ($module_progress['status'] === 'completed'): ?>
                                        <?php esc_html_e('Completed', 'duinav'); ?>
                                    <?php elseif ($module_progress['status'] === 'current'): ?>
                                        <?php esc_html_e('In Progress', 'duinav'); ?>
                                    <?php else: ?>
                                        <?php esc_html_e('Available', 'duinav'); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($module['lessons'])): ?>
                                <div class="module-details">
                                    <ul class="lessons-list">
                                        <?php foreach ($module['lessons'] as $lesson_id => $lesson_title): 
                                            $is_completed = duinav_is_lesson_completed($module_id, $lesson_id, $user_id);
                                            ?>
                                            <li class="lesson-item <?php echo $is_completed ? 'completed' : ''; ?>" data-lesson-id="<?php echo $lesson_id; ?>">
                                                <div class="lesson-checkbox-container">
                                                    <input type="checkbox" 
                                                           id="lesson-<?php echo $module_id; ?>-<?php echo $lesson_id; ?>" 
                                                           class="lesson-checkbox" 
                                                           <?php checked($is_completed); ?>
                                                           data-module-id="<?php echo $module_id; ?>" 
                                                           data-lesson-id="<?php echo $lesson_id; ?>">
                                                    <label for="lesson-<?php echo $module_id; ?>-<?php echo $lesson_id; ?>" class="lesson-check <?php echo $is_completed ? 'completed' : ''; ?>">
                                                        <?php echo $is_completed ? '✓' : ($lesson_id + 1); ?>
                                                    </label>
                                                </div>
                                                <div class="lesson-info">
                                                    <div class="lesson-title"><?php echo esc_html($lesson_title); ?></div>
                                                    <div class="lesson-duration">
                                                        <?php 
                                                        // Add durations for each lesson (you can customize these)
                                                        $durations = array('15 min', '12 min', '10 min', '8 min', '20 min', '18 min', '16 min', '14 min');
                                                        echo esc_html($durations[$lesson_id % count($durations)]);
                                                        ?>
                                                    </div>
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
                    <p><?php esc_html_e('Continue with your current module to unlock more content and advance in your DUI recovery journey.', 'duinav'); ?></p>
                    <a href="#" class="btn-continue"><?php esc_html_e('Continue Learning', 'duinav'); ?> →</a>
                </div>
            </div>
        </main>
    </div>
</main>

<?php
get_footer();
?>