<?php
/**
 * Template Name: Dashboard
 * 
 * This template can be used for both:
 * 1. Regular pages (with Template selection)
 * 2. State CPT posts (automatically)
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package duinav
 */

// Redirect if not logged in
if (!is_user_logged_in()) {
    // Store current state in session if on state page
    if (is_singular('duinav_state')) {
        setcookie('duinav_redirect_state', get_the_ID(), time() + 3600, '/'); // 1 hour
    }
    wp_redirect(home_url('/login'));
    exit;
}

$current_user = wp_get_current_user();
$user_id = get_current_user_id();

// DEBUG - Remove this after testing
if (current_user_can('manage_options') || true) { // Show for all users during testing
    echo "<!-- DUINAV Debug Info\n";
    echo "User ID: " . $user_id . "\n";
    echo "User Roles: " . print_r($current_user->roles, true) . "\n";
    echo "Is User A: " . (function_exists('duinav_is_user_a') && duinav_is_user_a($user_id) ? 'YES' : 'NO') . "\n";
    echo "Is User B: " . (function_exists('duinav_is_user_b') && duinav_is_user_b($user_id) ? 'YES' : 'NO') . "\n";
    echo "duinav_is_user_b function exists: " . (function_exists('duinav_is_user_b') ? 'YES' : 'NO') . "\n";
    echo "-->\n";
}

// If we're on the generic dashboard page, try to redirect to a state dashboard
if (!is_singular('duinav_state') && is_page('dashboard')) {
    $redirect_url = duinav_get_dashboard_url($user_id);
    // Only redirect if we found a different URL than the current page
    if ($redirect_url && $redirect_url !== get_permalink()) {
        wp_redirect($redirect_url);
        exit;
    }
}

// Determine if we're on a state post or a page
$is_state_post = (get_post_type() === 'duinav_state');
$state_id = null;
$state_title = '';
$state_code = '';

if ($is_state_post) {
    // We're viewing a state post
    $state_id = get_the_ID();
    $state_title = get_the_title();
    $state_code = get_field('state_selector');
} else {
    // We're on a regular page - try to determine the state
    
    // Check if there's a state in the cookie (last visited state)
    if (isset($_COOKIE['duinav_last_state'])) {
        $cookie_state_id = intval($_COOKIE['duinav_last_state']);
        $cookie_state = get_post($cookie_state_id);
        if ($cookie_state && $cookie_state->post_type === 'duinav_state') {
            $state_id = $cookie_state->ID;
            $state_title = $cookie_state->post_title;
            $state_code = get_field('state_selector', $cookie_state->ID);
        }
    }
    
    // If no cookie state, check if user has a default state
    if (!$state_id) {
        $user_default_state = get_user_meta($user_id, 'default_state', true);
        if ($user_default_state) {
            $default_state = get_post($user_default_state);
            if ($default_state && $default_state->post_type === 'duinav_state') {
                $state_id = $default_state->ID;
                $state_title = $default_state->post_title;
                $state_code = get_field('state_selector', $default_state->ID);
            }
        }
    }
    
    // If still no state and only one state exists, use it
    if (!$state_id) {
        $all_states = duinav_get_states();
        if (count($all_states) === 1) {
            $state_id = $all_states[0]->ID;
            $state_title = $all_states[0]->post_title;
            $state_code = get_field('state_selector', $all_states[0]->ID);
        } elseif (empty($all_states)) {
            // No states exist
            $state_title = 'DUI Recovery System';
        } else {
            // Multiple states exist but none selected
            $state_title = 'All States';
        }
    }
}

// Get user's progress from CPT data (filtered by state if applicable)
$user_progress = duinav_get_user_progress($user_id, $state_id);

// Build the page title
if ($state_title && $state_title !== 'All States' && $state_title !== 'DUI Recovery System') {
    $page_title = $state_title . ' DUI Recovery System';
} else {
    $page_title = $state_title;
}

get_header();
?>

<main id="primary" class="site-main dashboard-page" <?php if ($state_code): ?>data-state="<?php echo esc_attr($state_code); ?>"<?php endif; ?>>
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
                    <?php echo esc_html($page_title); ?>
                </div>
                <h1 class="page-title"><?php echo esc_html($page_title); ?></h1>
                <p class="page-subtitle"><?php esc_html_e('Your complete step-by-step guide to navigating your DUI case', 'duinav'); ?></p>
            </div>

            <div class="content-body">
                <div class="modules-list">
                    <?php
                    $modules_structure = duinav_get_modules_structure($state_id);
                    
                    if (empty($modules_structure)):
                        ?>
                        <div class="no-modules-message">
                            <h3><?php esc_html_e('No Modules Available', 'duinav'); ?></h3>
                            <p><?php 
                                if ($is_state_post) {
                                    printf(
                                        esc_html__('No modules are currently available for %s. Please check back later.', 'duinav'),
                                        esc_html($state_title)
                                    );
                                } else {
                                    esc_html_e('Modules will appear here once they are published. Please check back later.', 'duinav');
                                }
                            ?></p>
                            <?php if (current_user_can('edit_posts')): ?>
                                <a href="<?php echo admin_url('post-new.php?post_type=duinav_module'); ?>" class="btn-primary">
                                    <?php esc_html_e('Add First Module', 'duinav'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php
                    else:
                        foreach ($modules_structure as $module_id => $module): 
                            // Get module progress data
                            $module_progress = isset($user_progress['modules'][$module_id]) ? $user_progress['modules'][$module_id] : array(
                                'percentage' => 0,
                                'completed_lessons' => 0,
                                'total_lessons' => count($module['lessons']),
                                'status' => 'available'
                            );
                            
                            // OVERRIDE FOR USER B - unlock all modules
                            if (function_exists('duinav_is_user_b') && duinav_is_user_b($user_id)) {
                                if ($module_progress['status'] === 'locked') {
                                    $module_progress['status'] = 'available';
                                }
                            }
                            ?>
                            <div class="module-item <?php echo esc_attr($module_progress['status']); ?>" 
                                 data-module-id="<?php echo esc_attr($module_id); ?>" 
                                 data-progress="<?php echo esc_attr($module_progress['percentage']); ?>" 
                                 data-completed-lessons="<?php echo esc_attr($module_progress['completed_lessons']); ?>" 
                                 data-total-lessons="<?php echo esc_attr($module_progress['total_lessons']); ?>">
                                
                                <div class="module-header">
                                    <div class="module-icon">
                                        <?php if ($module_progress['status'] === 'completed'): ?>
                                            ✓
                                        <?php elseif ($module_progress['status'] === 'locked'): ?>
                                            🔒
                                        <?php elseif (!empty($module['icon'])): ?>
                                            <?php echo esc_html($module['icon']); ?>
                                        <?php else: ?>
                                            <?php echo esc_html($module_id); ?>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="module-info">
                                        <h3><?php echo esc_html($module['title']); ?></h3>
                                        <p><?php echo esc_html($module['description']); ?></p>
                                        <?php if (!$is_state_post && $module['state_name']): ?>
                                            <span class="module-state-badge"><?php echo esc_html($module['state_name']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="module-progress">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo esc_attr($module_progress['percentage']); ?>%"></div>
                                        </div>
                                        <span><?php echo esc_html($module_progress['completed_lessons'] . '/' . $module_progress['total_lessons']); ?></span>
                                    </div>
                                    
                                    <div class="module-status status-<?php echo esc_attr($module_progress['status']); ?>">
                                        <?php 
                                        switch ($module_progress['status']) {
                                            case 'completed':
                                                esc_html_e('Completed', 'duinav');
                                                break;
                                            case 'current':
                                                esc_html_e('In Progress', 'duinav');
                                                break;
                                            case 'locked':
                                                esc_html_e('Locked', 'duinav');
                                                break;
                                            case 'coming_soon':
                                                esc_html_e('Coming Soon', 'duinav');
                                                break;
                                            default:
                                                esc_html_e('Available', 'duinav');
                                                break;
                        }
                        ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($module['lessons']) && $module_progress['status'] !== 'locked'): ?>
                                    <div class="module-details">
                                        <ul class="lessons-list">
                                            <?php foreach ($module['lessons'] as $lesson_id => $lesson_title): 
                                                $is_completed = duinav_is_lesson_completed($module_id, $lesson_id, $user_id);
                                                $lesson_url = duinav_get_lesson_url($module_id, $lesson_id);
                                                
                                                // Get lesson post for additional data
                                                $lesson_post = duinav_get_lesson_post($module_id, $lesson_id);
                                                $lesson_duration = $lesson_post ? get_field('lesson_duration', $lesson_post->ID) : '15 min';
                                                ?>
                                                <li class="lesson-item <?php echo $is_completed ? 'completed' : ''; ?>" 
                                                    data-lesson-id="<?php echo esc_attr($lesson_id); ?>">
                                                    
                                                    <!-- Checkbox (on the left) -->
                                                    <div class="lesson-checkbox-wrapper">
                                                        <input type="checkbox" 
                                                               id="lesson-<?php echo esc_attr($module_id . '-' . $lesson_id); ?>" 
                                                               class="lesson-checkbox" 
                                                               <?php checked($is_completed); ?>
                                                               data-module-id="<?php echo esc_attr($module_id); ?>" 
                                                               data-lesson-id="<?php echo esc_attr($lesson_id); ?>">
                                                        <label for="lesson-<?php echo esc_attr($module_id . '-' . $lesson_id); ?>" class="checkbox-label">
                                                            <span class="checkbox-custom"></span>
                                                        </label>
                                                    </div>
                                                    
                                                    <!-- Lesson number (non-clickable) -->
                                                    <div class="lesson-number">
                                                        <?php echo $lesson_id + 1; ?>
                                                    </div>
                                                    
                                                    <div class="lesson-info">
                                                        <div class="lesson-title"><?php echo esc_html($lesson_title); ?></div>
                                                        <div class="lesson-duration"><?php echo esc_html($lesson_duration ?: '15 min'); ?></div>
                                                    </div>
                                                    
                                                    <!-- View Course button -->
                                                    <a href="<?php echo esc_url($lesson_url); ?>" class="btn-view-course">
                                                        <?php esc_html_e('View Course', 'duinav'); ?>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Next Steps -->
                <div class="next-steps">
                    <h3>🎯 <?php esc_html_e('Your Next Step', 'duinav'); ?></h3>
                    <?php 
                    $next_lesson = duinav_get_next_lesson($user_id, $state_id);
                    if ($next_lesson): 
                        ?>
                        <p><?php printf(
                            esc_html__('Continue with "%s" in %s to advance in your DUI recovery journey.', 'duinav'),
                            esc_html($next_lesson['lesson_title']),
                            esc_html($next_lesson['module_title'])
                        ); ?></p>
                        <a href="<?php echo esc_url($next_lesson['url']); ?>" class="btn-continue">
                            <?php esc_html_e('Continue Learning', 'duinav'); ?> →
                        </a>
                        <?php 
                    else: 
                        ?>
                        <p><?php esc_html_e('Congratulations! You have completed all available lessons. Check back for new content.', 'duinav'); ?></p>
                        <a href="#" class="btn-continue" disabled>
                            <?php esc_html_e('All Lessons Complete', 'duinav'); ?> ✓
                        </a>
                        <?php 
                    endif; 
                    ?>
                </div>
            </div>
        </main>
    </div>
</main>

<?php
get_footer();
?>