<?php
/**
 * Template Name: Dashboard
 * The template for displaying the user dashboard page
 *
 * @link https://developer.wordpress.org/themes/basics/template-hierarchy/
 *
 * @package duinav
 */

get_header();
?>

<main id="primary" class="site-main">
	
	<div class="dashboard-container">
		
		<!-- Dashboard Sidebar -->
		<aside class="dashboard-sidebar">
			<div class="sidebar-header">
				<h2><?php esc_html_e( 'Dashboard', 'duinav' ); ?></h2>
			</div>
			
			<nav class="dashboard-nav">
				<div class="nav-item active" data-section="overview">
					<span class="nav-icon">📊</span>
					<?php esc_html_e( 'Overview', 'duinav' ); ?>
				</div>
				<div class="nav-item" data-section="profile">
					<span class="nav-icon">👤</span>
					<?php esc_html_e( 'Profile', 'duinav' ); ?>
				</div>
				<div class="nav-item" data-section="settings">
					<span class="nav-icon">⚙️</span>
					<?php esc_html_e( 'Settings', 'duinav' ); ?>
				</div>
				<div class="nav-item" data-section="activity">
					<span class="nav-icon">📈</span>
					<?php esc_html_e( 'Activity', 'duinav' ); ?>
				</div>
			</nav>
		</aside>

		<!-- Dashboard Content -->
		<div class="dashboard-content">
			
			<!-- Dashboard Header -->
			<header class="dashboard-header">
				<h1><?php esc_html_e( 'Welcome back!', 'duinav' ); ?></h1>
				<div class="dashboard-actions">
					<button class="data-refresh" type="button">
						<?php esc_html_e( 'Refresh Data', 'duinav' ); ?>
					</button>
				</div>
			</header>

			<!-- Overview Section -->
			<section class="dashboard-section" data-section="overview" style="display: block;">
				
				<!-- Stats Cards -->
				<div class="stats-cards">
					<div class="stat-card" data-stat="total_views">
						<div class="stat-number">1,234</div>
						<div class="stat-label"><?php esc_html_e( 'Total Views', 'duinav' ); ?></div>
					</div>
					<div class="stat-card" data-stat="total_users">
						<div class="stat-number">567</div>
						<div class="stat-label"><?php esc_html_e( 'Total Users', 'duinav' ); ?></div>
					</div>
					<div class="stat-card" data-stat="revenue">
						<div class="stat-number">$12,345</div>
						<div class="stat-label"><?php esc_html_e( 'Revenue', 'duinav' ); ?></div>
					</div>
					<div class="stat-card" data-stat="conversion_rate">
						<div class="stat-number">3.2%</div>
						<div class="stat-label"><?php esc_html_e( 'Conversion Rate', 'duinav' ); ?></div>
					</div>
				</div>

				<!-- Chart Section -->
				<div class="dashboard-widget">
					<h3><?php esc_html_e( 'Analytics Overview', 'duinav' ); ?></h3>
					<div class="chart-container">
						<canvas id="statsChart" width="400" height="200"></canvas>
					</div>
				</div>

				<!-- Recent Activity -->
				<div class="dashboard-widget">
					<h3><?php esc_html_e( 'Recent Activity', 'duinav' ); ?></h3>
					<div class="activity-list">
						<div class="activity-item">
							<div class="activity-icon">👥</div>
							<div class="activity-content">
								<p><?php esc_html_e( 'New user registered', 'duinav' ); ?></p>
								<span class="activity-time"><?php esc_html_e( '2 minutes ago', 'duinav' ); ?></span>
							</div>
						</div>
						<div class="activity-item">
							<div class="activity-icon">💰</div>
							<div class="activity-content">
								<p><?php esc_html_e( 'Payment received', 'duinav' ); ?></p>
								<span class="activity-time"><?php esc_html_e( '15 minutes ago', 'duinav' ); ?></span>
							</div>
						</div>
						<div class="activity-item">
							<div class="activity-icon">📝</div>
							<div class="activity-content">
								<p><?php esc_html_e( 'New content published', 'duinav' ); ?></p>
								<span class="activity-time"><?php esc_html_e( '1 hour ago', 'duinav' ); ?></span>
							</div>
						</div>
					</div>
				</div>

			</section>

			<!-- Profile Section -->
			<section class="dashboard-section" data-section="profile" style="display: none;">
				<h2><?php esc_html_e( 'User Profile', 'duinav' ); ?></h2>
				
				<div class="profile-form">
					<div class="form-group">
						<label for="display_name"><?php esc_html_e( 'Display Name', 'duinav' ); ?></label>
						<input type="text" id="display_name" name="display_name" value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>">
					</div>
					
					<div class="form-group">
						<label for="user_email"><?php esc_html_e( 'Email Address', 'duinav' ); ?></label>
						<input type="email" id="user_email" name="user_email" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
					</div>
					
					<div class="form-group">
						<label for="description"><?php esc_html_e( 'Bio', 'duinav' ); ?></label>
						<textarea id="description" name="description" rows="4"><?php echo esc_textarea( get_user_meta( get_current_user_id(), 'description', true ) ); ?></textarea>
					</div>
					
					<button type="submit" class="btn-primary">
						<?php esc_html_e( 'Update Profile', 'duinav' ); ?>
					</button>
				</div>
			</section>

			<!-- Settings Section -->
			<section class="dashboard-section" data-section="settings" style="display: none;">
				<h2><?php esc_html_e( 'Account Settings', 'duinav' ); ?></h2>
				
				<div class="settings-form">
					<div class="form-group">
						<label>
							<input type="checkbox" name="email_notifications" checked>
							<?php esc_html_e( 'Email Notifications', 'duinav' ); ?>
						</label>
					</div>
					
					<div class="form-group">
						<label>
							<input type="checkbox" name="marketing_emails">
							<?php esc_html_e( 'Marketing Emails', 'duinav' ); ?>
						</label>
					</div>
					
					<div class="form-group">
						<label for="timezone"><?php esc_html_e( 'Timezone', 'duinav' ); ?></label>
						<select id="timezone" name="timezone">
							<option value="America/New_York">Eastern Time</option>
							<option value="America/Chicago">Central Time</option>
							<option value="America/Denver">Mountain Time</option>
							<option value="America/Los_Angeles">Pacific Time</option>
						</select>
					</div>
					
					<button type="submit" class="btn-primary">
						<?php esc_html_e( 'Save Settings', 'duinav' ); ?>
					</button>
				</div>
			</section>

			<!-- Activity Section -->
			<section class="dashboard-section" data-section="activity" style="display: none;">
				<h2><?php esc_html_e( 'Activity Log', 'duinav' ); ?></h2>
				
				<div class="activity-filters">
					<select name="activity_filter">
						<option value="all"><?php esc_html_e( 'All Activities', 'duinav' ); ?></option>
						<option value="logins"><?php esc_html_e( 'Logins', 'duinav' ); ?></option>
						<option value="purchases"><?php esc_html_e( 'Purchases', 'duinav' ); ?></option>
						<option value="content"><?php esc_html_e( 'Content Updates', 'duinav' ); ?></option>
					</select>
				</div>
				
				<div class="activity-log">
					<div class="log-item">
						<div class="log-time"><?php esc_html_e( 'Today, 2:30 PM', 'duinav' ); ?></div>
						<div class="log-action"><?php esc_html_e( 'Logged in from Chrome on MacOS', 'duinav' ); ?></div>
					</div>
					<div class="log-item">
						<div class="log-time"><?php esc_html_e( 'Yesterday, 4:15 PM', 'duinav' ); ?></div>
						<div class="log-action"><?php esc_html_e( 'Updated profile information', 'duinav' ); ?></div>
					</div>
					<div class="log-item">
						<div class="log-time"><?php esc_html_e( '2 days ago, 1:22 PM', 'duinav' ); ?></div>
						<div class="log-action"><?php esc_html_e( 'Made a purchase - Order #12345', 'duinav' ); ?></div>
					</div>
				</div>
			</section>

		</div>

	</div>

</main><!-- #main -->

<?php
get_footer();
?>