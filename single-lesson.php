<?php
/**
 * The template for displaying single lesson posts
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/#single-post
 *
 * @package duinav
 */

get_header();
?>

<main id="primary" class="site-main">

	<?php while ( have_posts() ) : the_post(); ?>

		<div class="main-container">
			<!-- Video Section -->
			<div class="video-section">
				<div class="video-container">
					<div class="video-player">
						<div class="video-placeholder">
							<button class="play-button">▶</button>
							<div style="color: #64748b;"><?php the_title(); ?> - <?php echo get_post_meta(get_the_ID(), 'lesson_duration', true) ?: '12:30'; ?></div>
						</div>
						
						<!-- Video Controls -->
						<div class="video-controls">
							<button class="control-btn">⏮</button>
							<button class="control-btn">⏸</button>
							<button class="control-btn">⏭</button>
							<div class="progress-bar">
								<div class="progress-fill"></div>
							</div>
							<div class="time-display">0:00 / <?php echo get_post_meta(get_the_ID(), 'lesson_duration', true) ?: '12:30'; ?></div>
							<button class="control-btn">⚙</button>
							<button class="control-btn">⛶</button>
						</div>
					</div>
				</div>

				<!-- Video Info -->
				<div class="video-info">
					<div class="lesson-header">
						<div class="breadcrumb">
							<?php
							$module_id = get_post_meta(get_the_ID(), 'module_id', true) ?: 5;
							$module_title = get_post_meta(get_the_ID(), 'module_title', true) ?: 'IID Complete Guide';
							$lesson_number = get_post_meta(get_the_ID(), 'lesson_number', true) ?: 3;
							?>
							<a href="<?php echo home_url('/dashboard'); ?>">Module <?php echo $module_id; ?></a> › 
							<a href="#"><?php echo $module_title; ?></a> › 
							Lesson <?php echo $lesson_number; ?>
						</div>
						<h1 class="lesson-title"><?php the_title(); ?></h1>
						<div class="lesson-meta">
							<div class="meta-item">
								<span>⏱</span>
								<span><?php echo get_post_meta(get_the_ID(), 'lesson_duration', true) ?: '12 minutes'; ?></span>
							</div>
							<div class="meta-item">
								<span>📊</span>
								<span><?php echo get_post_meta(get_the_ID(), 'lesson_difficulty', true) ?: 'Beginner'; ?></span>
							</div>
							<div class="meta-item">
								<span>👁</span>
								<span><?php echo get_post_meta(get_the_ID(), 'lesson_views', true) ?: '1,247'; ?> views</span>
							</div>
						</div>
					</div>

					<div class="lesson-description">
						<?php 
						if (has_excerpt()) {
							the_excerpt();
						} else {
							echo wp_trim_words(get_the_content(), 30);
						}
						?>
					</div>

					<?php 
					$objectives = get_post_meta(get_the_ID(), 'lesson_objectives', true);
					if ($objectives && is_array($objectives)) : 
					?>
					<div class="lesson-objectives">
						<h3 class="objectives-title">What you'll learn:</h3>
						<ul class="objectives-list">
							<?php foreach ($objectives as $objective) : ?>
								<li><?php echo esc_html($objective); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- Sidebar -->
			<aside class="sidebar">
				<div class="sidebar-header">
					<div class="module-info">
						<div class="module-title">Module <?php echo $module_id; ?></div>
						<div class="module-name"><?php echo $module_title; ?></div>
					</div>
					<div class="module-progress">
						<div class="progress-ring" data-module-id="<?php echo $module_id; ?>">
							<span>0%</span>
						</div>
						<div class="progress-text">0 of 0 lessons completed</div>
					</div>
				</div>

				<div class="lessons-container">
					<ul class="lessons-list">
						<?php
						// Get all lessons for this module
						$lessons = get_posts(array(
							'post_type' => 'lesson',
							'meta_query' => array(
								array(
									'key' => 'module_id',
									'value' => $module_id,
									'compare' => '='
								)
							),
							'meta_key' => 'lesson_number',
							'orderby' => 'meta_value_num',
							'order' => 'ASC',
							'posts_per_page' => -1
						));

						$current_lesson_id = get_the_ID();
						
						foreach ($lessons as $lesson) :
							$lesson_num = get_post_meta($lesson->ID, 'lesson_number', true);
							$lesson_duration = get_post_meta($lesson->ID, 'lesson_duration', true) ?: '10m';
							$lesson_subtitle = get_post_meta($lesson->ID, 'lesson_subtitle', true);
							$is_current = ($lesson->ID == $current_lesson_id);
							
							// Determine lesson status based on user progress
							$user_id = get_current_user_id();
							$is_completed = duinav_is_lesson_completed($module_id, $lesson_num - 1, $user_id);
						?>
						<li class="lesson-item <?php echo $is_current ? 'current' : ''; ?>" data-lesson-id="<?php echo $lesson_num - 1; ?>">
							<a href="<?php echo get_permalink($lesson->ID); ?>" class="lesson-link">
								<div class="lesson-header-item">
									<div class="lesson-status <?php echo $is_completed ? 'completed' : ($is_current ? 'current' : 'upcoming'); ?>">
										<?php echo $is_completed ? '✓' : $lesson_num; ?>
									</div>
									<div class="lesson-name"><?php echo $lesson->post_title; ?></div>
									<div class="lesson-duration"><?php echo $lesson_duration; ?></div>
								</div>
								<?php if ($lesson_subtitle) : ?>
									<div class="lesson-subtitle"><?php echo esc_html($lesson_subtitle); ?></div>
								<?php endif; ?>
							</a>
						</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="action-section">
					<button class="btn-primary" 
							data-module-id="<?php echo $module_id; ?>" 
							data-lesson-id="<?php echo $lesson_number - 1; ?>"
							onclick="markComplete(this)">
						Mark as Complete
					</button>
					<a href="#" class="btn-secondary">Download Resources</a>
				</div>

				<div class="notes-section">
					<h3 class="notes-title">My Notes</h3>
					<textarea class="notes-textarea" 
							  data-lesson-id="<?php echo get_the_ID(); ?>"
							  placeholder="Add your notes about this lesson..."></textarea>
				</div>
			</aside>
		</div>

	<?php endwhile; ?>

</main>

<?php
get_footer();