<?php
/**
 * The template for displaying single lesson posts
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#single-post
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
$lesson_id = get_the_ID();

// Get lesson ACF fields
$parent_type = get_field('parent_type', $lesson_id) ?: 'module'; // Default to module for backward compatibility
$lesson_duration = get_field('lesson_duration', $lesson_id) ?: '15 min';
$lesson_video = get_field('lesson_video', $lesson_id); // Media library video
$video_url = get_field('lesson_video_url', $lesson_id); // External video URL
$download_file = get_field('lesson_download_file', $lesson_id);
$lesson_order = get_field('lesson_order', $lesson_id);

// Determine which video source to use (media library takes precedence)
$video_source = '';
if ($lesson_video && !empty($lesson_video['url'])) {
    $video_source = $lesson_video['url'];
} elseif ($video_url) {
    $video_source = $video_url;
}

// Check post type for compatibility
$lesson_post_type = get_post_type($lesson_id);

// Get parent data based on parent type
if ($parent_type === 'lesson_course') {
    // Lesson belongs to a Lesson Course
    $parent_lesson_course = get_field('parent_lesson_course', $lesson_id);
    
    if ($parent_lesson_course) {
        $parent_title = $parent_lesson_course->post_title;
        $parent_id = $parent_lesson_course->ID;
        
        // Get the module that the course belongs to
        $parent_module = get_field('parent_module', $parent_lesson_course->ID);
        if ($parent_module) {
            $module_id = get_field('module_order', $parent_module->ID);
            $module_title = $parent_module->post_title;
        } else {
            $module_id = 1;
            $module_title = 'Module';
        }
        
        // Get all lessons for this course
        $module_lessons = get_posts(array(
            'post_type' => array('lesson', 'duinav_lesson'),
            'meta_key' => 'parent_lesson_course',
            'meta_value' => $parent_id,
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ));
    } else {
        // Fallback
        $parent_title = 'Course';
        $parent_id = 0;
        $module_id = 1;
        $module_title = 'Module';
        $module_lessons = array();
    }
} else {
    // Lesson belongs directly to a Module (original behavior)
    $parent_module = get_field('parent_module', $lesson_id);
    
    if ($parent_module) {
        $parent_title = $parent_module->post_title;
        $parent_id = $parent_module->ID;
        $module_id = get_field('module_order', $parent_module->ID);
        $module_title = $parent_module->post_title;
        
        // Get all lessons for this module
        $module_lessons = get_posts(array(
            'post_type' => array('lesson', 'duinav_lesson'),
            'meta_key' => 'parent_module',
            'meta_value' => $parent_module->ID,
            'meta_query' => array(
                array(
                    'key' => 'parent_module',
                    'value' => $parent_module->ID,
                    'compare' => '='
                )
            ),
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ));
    } else {
        // Fallback
        $parent_title = 'Module';
        $parent_id = 0;
        $module_id = 1;
        $module_title = 'Module';
        $module_lessons = array();
    }
}

// Get the lesson index for this lesson
$lesson_index = 0;
if ($parent_type === 'lesson_course' && $parent_lesson_course) {
    // For course-based lessons, find the index within the course
    foreach ($module_lessons as $index => $lesson) {
        if ($lesson->ID == $lesson_id) {
            $lesson_index = $index;
            break;
        }
    }
} else {
    // For module-based lessons, find the index within the module
    if ($parent_module) {
        $all_lessons = get_posts(array(
            'post_type' => array('lesson', 'duinav_lesson'),
            'meta_key' => 'parent_module',
            'meta_value' => $parent_module->ID,
            'orderby' => 'menu_order',
            'order' => 'ASC',
            'posts_per_page' => -1,
            'post_status' => 'publish'
        ));
        
        foreach ($all_lessons as $index => $lesson) {
            if ($lesson->ID == $lesson_id) {
                $lesson_index = $index;
                break;
            }
        }
    }
}

// Check if lesson is already completed
$is_completed = function_exists('duinav_is_lesson_completed') ? duinav_is_lesson_completed($module_id, $lesson_index, $user_id) : false;

// Get module completion data
$module_completion = function_exists('duinav_get_module_completion') ? duinav_get_module_completion($module_id, $user_id) : array();

get_header();
?>

<main id="primary" class="site-main single-lesson-page">
    <!-- Header -->
    <header class="dashboard-header">
        <div class="header-content">
            <div class="breadcrumb-nav">
                <a href="<?php echo home_url('/dashboard'); ?>" class="back-btn">
                    ← <?php _e('Back to Dashboard', 'duinav'); ?>
                </a>
            </div>
            <div class="user-menu">
                <!-- Mark Complete Button -->
                <button id="mark-complete-btn" 
                        class="btn-mark-complete-header <?php echo $is_completed ? 'completed' : ''; ?>"
                        data-module-id="<?php echo esc_attr($module_id); ?>"
                        data-lesson-index="<?php echo esc_attr($lesson_index); ?>"
                        data-lesson-id="<?php echo esc_attr($lesson_id); ?>"
                        data-dashboard-url="<?php echo esc_url(home_url('/dashboard')); ?>"
                        <?php echo $is_completed ? '' : ''; ?>>
                    <?php echo $is_completed ? __('✓ Back to Dashboard', 'duinav') : __('Mark as Complete', 'duinav'); ?>
                </button>
                
                <div class="user-avatar-container">
                    <div class="user-avatar" id="userAvatarButton">
                        <?php 
                        $display_name = $current_user->first_name ? $current_user->first_name : $current_user->display_name;
                        echo strtoupper(substr($current_user->first_name, 0, 1) . substr($current_user->last_name, 0, 1)); 
                        ?>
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

    <!-- Lesson Header Section -->
    <section class="lesson-header-section">
        <div class="lesson-header-content">
            <h1 class="lesson-title"><?php the_title(); ?></h1>
            <div class="lesson-meta">
                <div class="meta-item">
                    <span>⏱</span>
                    <span><?php echo esc_html($lesson_duration); ?></span>
                </div>
                <?php if ($video_source): ?>
                <div class="meta-item">
                    <span>🎥</span>
                    <span><?php _e('Video Lesson', 'duinav'); ?></span>
                </div>
                <?php endif; ?>
                <?php 
                $lesson_views = get_post_meta($lesson_id, 'lesson_views', true);
                if (!$lesson_views) $lesson_views = 0;
                ?>
                <div class="meta-item">
                    <span>👁</span>
                    <span><?php echo number_format($lesson_views); ?> <?php _e('views', 'duinav'); ?></span>
                </div>
            </div>
            <div class="breadcrumb">
                <a href="<?php echo home_url('/dashboard'); ?>"><?php _e('Dashboard', 'duinav'); ?></a> › 
                <?php if ($parent_type === 'lesson_course' && isset($parent_lesson_course)): ?>
                    <span><?php echo sprintf(__('Module %d', 'duinav'), $module_id); ?>: <?php echo esc_html($module_title); ?></span> › 
                    <span><?php echo esc_html($parent_title); ?></span> › 
                <?php else: ?>
                    <span><?php echo esc_html($parent_title); ?></span> › 
                <?php endif; ?>
                <span><?php echo sprintf(__('Lesson %d', 'duinav'), $lesson_order); ?></span>
            </div>
        </div>
    </section>

    <!-- Main Container - Flexbox Layout -->
    <div class="main-container">
        <!-- Content Area -->
        <div class="content-area">
            <?php if ($video_source): ?>
            <!-- Video Container -->
            <div class="video-container">
                <div class="video-wrapper">
                    <video controls>
                        <source src="<?php echo esc_url($video_source); ?>" type="video/mp4">
                        <?php _e('Your browser does not support the video tag.', 'duinav'); ?>
                    </video>
                </div>
            </div>
            <?php endif; ?>

            <!-- Lesson Content -->
            <div class="lesson-content">
                <div class="lesson-description">
                  
                </div>

                <?php 
                // Get lesson summary field
                $lesson_summary = get_field('lesson_summary', $lesson_id);

                // Only display the summary section if content exists
                if ($lesson_summary) : ?>
                    <div class="lesson-objectives">
                        <h3 class="objectives-title"><?php _e('Lesson Summary:', 'duinav'); ?></h3>
                        <div class="lesson-full-content">
                            <?php echo wp_kses_post($lesson_summary); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php 
                // Check if custom objectives are enabled
                $use_custom_objectives = get_field('use_custom_objectives', $lesson_id);

                if ($use_custom_objectives) {
                    // Get custom learning objectives
                    $objectives = array();
                    for ($i = 1; $i <= 5; $i++) {
                        $objective = get_field('learning_objective_' . $i, $lesson_id);
                        if (!empty($objective)) {
                            $objectives[] = $objective;
                        }
                    }
                    
                    // Display custom objectives if any exist
                    if (!empty($objectives)) : ?>
                        <div class="lesson-objectives">
                            <h3 class="objectives-title"><?php _e('What you\'ll learn:', 'duinav'); ?></h3>
                            <ul class="objectives-list">
                                <?php foreach ($objectives as $objective) : ?>
                                    <li><?php echo esc_html($objective); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else : ?>
                        <!-- Fallback to default if no custom objectives entered -->
                        <div class="lesson-objectives">
                            <h3 class="objectives-title"><?php _e('What you\'ll learn:', 'duinav'); ?></h3>
                            <ul class="objectives-list">
                                <li><?php _e('Key concepts and fundamentals', 'duinav'); ?></li>
                                <li><?php _e('Practical applications and examples', 'duinav'); ?></li>
                                <li><?php _e('Best practices and recommendations', 'duinav'); ?></li>
                            </ul>
                        </div>
                    <?php endif;
                } else {
                    // Display default objectives
                    ?>
                    <div class="lesson-objectives">
                        <h3 class="objectives-title"><?php _e('What you\'ll learn:', 'duinav'); ?></h3>
                        <ul class="objectives-list">
                            <li><?php _e('Key concepts and fundamentals', 'duinav'); ?></li>
                            <li><?php _e('Practical applications and examples', 'duinav'); ?></li>
                            <li><?php _e('Best practices and recommendations', 'duinav'); ?></li>
                        </ul>
                    </div>
                    <?php
                }
                ?>

                <div class="lesson-objectives lesson-content-section">
                    <h3 class="objectives-title"><?php _e('Lesson Content:', 'duinav'); ?></h3>
                    <div class="lesson-full-content">
                        <?php 
                        global $post;
                        setup_postdata($post);
                        the_content();
                        wp_reset_postdata();
                        ?>
                    </div>
                </div>

                <?php if ($download_file && !empty($download_file['url'])): ?>
                <div class="download-section">
                    <h3><?php _e('Resources', 'duinav'); ?></h3>
                    <a href="<?php echo esc_url($download_file['url']); ?>" class="download-btn" download>
                        📥 <?php echo esc_html($download_file['filename']); ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="notes-section">
                <h3 class="notes-title"><?php _e('My Notes', 'duinav'); ?></h3>
                <textarea class="notes-textarea" 
                          id="lesson-notes"
                          data-lesson-id="<?php echo esc_attr($lesson_id); ?>"
                          placeholder="<?php _e('Add your notes about this lesson...', 'duinav'); ?>"></textarea>
            </div>
        </aside>
    </div>
</main>

<?php
get_footer();
?>