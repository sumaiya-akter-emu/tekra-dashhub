<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( function() {

$settings = get_option( 'tekra_dashhub_settings', array() );
$active_form    = isset( $settings['active_form_provider'] ) ? $settings['active_form_provider'] : 'fluent_form';
$active_booking = isset( $settings['active_booking_provider'] ) ? $settings['active_booking_provider'] : 'fluent_booking';

// Customization Variables
$hub_main_title        = isset( $settings['hub_main_title'] ) ? $settings['hub_main_title'] : 'Operations & Submission Hub';
$hub_subtitle          = isset( $settings['hub_subtitle'] ) ? $settings['hub_subtitle'] : 'Live applicant logs paired with reviewer profile management.';
$form_section_title    = isset( $settings['form_section_title'] ) ? $settings['form_section_title'] : 'Form System Information';
$form_section_desc     = isset( $settings['form_section_desc'] ) ? $settings['form_section_desc'] : 'Registry of intake forms, creators, creation dates, and submission metrics.';
$booking_section_title = isset( $settings['booking_section_title'] ) ? $settings['booking_section_title'] : 'Booking System Information';
$booking_section_desc  = isset( $settings['booking_section_desc'] ) ? $settings['booking_section_desc'] : 'Registry of appointment schedules, hosts, created dates, and reservation counts.';

// Personnel Profile Variables
$personnel_name        = isset( $settings['personnel_name'] ) ? $settings['personnel_name'] : '';
$personnel_role        = isset( $settings['personnel_role'] ) ? $settings['personnel_role'] : 'Operations Specialist';
$personnel_email       = isset( $settings['personnel_email'] ) ? $settings['personnel_email'] : '';
$personnel_location    = isset( $settings['personnel_location'] ) ? $settings['personnel_location'] : '';
$personnel_joined      = isset( $settings['personnel_joined'] ) ? $settings['personnel_joined'] : '';
$personnel_bio         = isset( $settings['personnel_bio'] ) ? $settings['personnel_bio'] : '';
$personnel_badge_text  = isset( $settings['personnel_badge_text'] ) ? $settings['personnel_badge_text'] : 'Verified Lead';
$personnel_avatar_url  = isset( $settings['personnel_avatar_url'] ) ? $settings['personnel_avatar_url'] : '';
$show_personnel_profile = isset( $settings['show_personnel_profile'] ) ? (bool) $settings['show_personnel_profile'] : true;

// Dynamic Data Source Settings (True = pull dynamically from WP user, False = use manual input)
// Check both legacy override_* settings and dynamic_* keys for backward compatibility
$dynamic_avatar        = isset( $settings['dynamic_avatar'] ) ? (bool) $settings['dynamic_avatar'] : ( empty( $settings['override_avatar'] ) );
$dynamic_name          = isset( $settings['dynamic_name'] ) ? (bool) $settings['dynamic_name'] : ( empty( $settings['override_name'] ) );
$dynamic_role          = isset( $settings['dynamic_role'] ) ? (bool) $settings['dynamic_role'] : ( ! isset( $settings['override_role'] ) || ! $settings['override_role'] );
$dynamic_email         = isset( $settings['dynamic_email'] ) ? (bool) $settings['dynamic_email'] : ( empty( $settings['override_email'] ) );
$dynamic_location      = isset( $settings['dynamic_location'] ) ? (bool) $settings['dynamic_location'] : ( ! isset( $settings['override_location'] ) || ! $settings['override_location'] );
$dynamic_joined        = isset( $settings['dynamic_joined'] ) ? (bool) $settings['dynamic_joined'] : ( empty( $settings['override_joined'] ) );
$dynamic_bio           = isset( $settings['dynamic_bio'] ) ? (bool) $settings['dynamic_bio'] : ( empty( $settings['override_bio'] ) );

// Visibility / Display Settings (True = show on frontend, False = hide completely)
$show_avatar           = isset( $settings['show_avatar'] ) ? (bool) $settings['show_avatar'] : true;
$show_name             = isset( $settings['show_name'] ) ? (bool) $settings['show_name'] : true;
$show_role             = isset( $settings['show_role'] ) ? (bool) $settings['show_role'] : true;
$show_email            = isset( $settings['show_email'] ) ? (bool) $settings['show_email'] : true;
$show_location         = isset( $settings['show_location'] ) ? (bool) $settings['show_location'] : true;
$show_joined           = isset( $settings['show_joined'] ) ? (bool) $settings['show_joined'] : true;
$show_bio              = isset( $settings['show_bio'] ) ? (bool) $settings['show_bio'] : true;

// Helper to resolve current 3-state mode ('dynamic', 'custom', or 'hidden')
$mode_avatar   = ! $show_avatar ? 'hidden' : ( $dynamic_avatar ? 'dynamic' : 'custom' );
$mode_name     = ! $show_name ? 'hidden' : ( $dynamic_name ? 'dynamic' : 'custom' );
$mode_role     = ! $show_role ? 'hidden' : ( $dynamic_role ? 'dynamic' : 'custom' );
$mode_email    = ! $show_email ? 'hidden' : ( $dynamic_email ? 'dynamic' : 'custom' );
$mode_location = ! $show_location ? 'hidden' : ( $dynamic_location ? 'dynamic' : 'custom' );
$mode_joined   = ! $show_joined ? 'hidden' : ( $dynamic_joined ? 'dynamic' : 'custom' );
$mode_bio      = ! $show_bio ? 'hidden' : ( $dynamic_bio ? 'dynamic' : 'custom' );

// Fetch active WP user info for dynamic preview hints
$preview_user          = wp_get_current_user();
$preview_name          = ( $preview_user && $preview_user->ID ) ? ( ! empty( $preview_user->display_name ) ? $preview_user->display_name : $preview_user->user_login ) : 'Active User';
$preview_role          = 'Subscriber';
if ( $preview_user && ! empty( $preview_user->roles ) ) {
	$p_roles           = (array) $preview_user->roles;
	$p_role_key        = reset( $p_roles );
	$all_wp_roles      = wp_roles();
	$preview_role      = isset( $all_wp_roles->role_names[ $p_role_key ] ) ? translate_user_role( $all_wp_roles->role_names[ $p_role_key ] ) : ucfirst( $p_role_key );
}
$preview_email         = ( $preview_user && $preview_user->ID ) ? $preview_user->user_email : 'user@example.com';
$preview_location      = 'San Francisco, CA';
if ( $preview_user && $preview_user->ID ) {
	$u_addr = get_user_meta( $preview_user->ID, 'tekra_user_address', true );
	if ( empty( $u_addr ) ) {
		$b_addr  = get_user_meta( $preview_user->ID, 'billing_address_1', true );
		$b_city  = get_user_meta( $preview_user->ID, 'billing_city', true );
		$b_state = get_user_meta( $preview_user->ID, 'billing_state', true );
		if ( ! empty( $b_city ) || ! empty( $b_addr ) ) {
			$u_addr = implode( ', ', array_filter( array( $b_addr, $b_city, $b_state ) ) );
		}
	}
	if ( ! empty( $u_addr ) ) {
		$preview_location = $u_addr;
	}
}
$preview_joined        = ( $preview_user && $preview_user->ID && ! empty( $preview_user->user_registered ) ) ? 'Joined ' . date_i18n( 'M Y', strtotime( $preview_user->user_registered ) ) : 'Joined Today';
$preview_avatar        = ( $preview_user && $preview_user->ID ) ? get_avatar_url( $preview_user->ID, array( 'size' => 100, 'default' => 'mp' ) ) : '';
$preview_bio           = ( $preview_user && $preview_user->ID ) ? get_user_meta( $preview_user->ID, 'description', true ) : '';

$primary_color         = isset( $settings['primary_color'] ) ? $settings['primary_color'] : '#4f46e5';
$header_bg_color       = isset( $settings['header_bg_color'] ) ? $settings['header_bg_color'] : '#ffffff';
$header_text_color     = isset( $settings['header_text_color'] ) ? $settings['header_text_color'] : '#94a3b8';
$sidebar_active_bg     = isset( $settings['sidebar_active_bg'] ) ? $settings['sidebar_active_bg'] : '#0f172a';
$sidebar_active_color  = isset( $settings['sidebar_active_color'] ) ? $settings['sidebar_active_color'] : '#ffffff';
$logo_height           = isset( $settings['logo_height'] ) ? absint( $settings['logo_height'] ) : 34;
$app_slug              = isset( $settings['app_slug'] ) ? $settings['app_slug'] : 'tekra-dashhub';

$restricted_title          = isset( $settings['restricted_title'] ) ? $settings['restricted_title'] : 'Restricted Portal Access';
$restricted_message        = isset( $settings['restricted_message'] ) ? $settings['restricted_message'] : 'This operations hub is restricted to logged-in administrators and authorized users.';
$restricted_bg_color       = ! empty( $settings['restricted_bg_color'] ) ? $settings['restricted_bg_color'] : '#f8fafc';
$restricted_card_bg        = ! empty( $settings['restricted_card_bg'] ) ? $settings['restricted_card_bg'] : '#ffffff';
$restricted_text_color     = ! empty( $settings['restricted_text_color'] ) ? $settings['restricted_text_color'] : '#0f172a';
$restricted_btn_color            = ! empty( $settings['restricted_btn_color'] ) ? $settings['restricted_btn_color'] : '#4f46e5';
$restricted_login_btn_text_color = ! empty( $settings['restricted_login_btn_text_color'] ) ? $settings['restricted_login_btn_text_color'] : '#ffffff';
$restricted_home_btn_bg          = ! empty( $settings['restricted_home_btn_bg'] ) ? $settings['restricted_home_btn_bg'] : '#ffffff';
$restricted_home_btn_text_color  = ! empty( $settings['restricted_home_btn_text_color'] ) ? $settings['restricted_home_btn_text_color'] : '#0f172a';
$restricted_show_icon            = isset( $settings['restricted_show_icon'] ) ? (bool) $settings['restricted_show_icon'] : true;
$restricted_icon_color           = ! empty( $settings['restricted_icon_color'] ) ? $settings['restricted_icon_color'] : '#4f46e5';
$restricted_icon_bg              = ! empty( $settings['restricted_icon_bg'] ) ? $settings['restricted_icon_bg'] : '#eef2ff';
$restricted_show_login_btn       = isset( $settings['restricted_show_login_btn'] ) ? (bool) $settings['restricted_show_login_btn'] : true;
$restricted_login_btn_text = ! empty( $settings['restricted_login_btn_text'] ) ? $settings['restricted_login_btn_text'] : 'Log In';
$restricted_login_btn_url  = isset( $settings['restricted_login_btn_url'] ) ? $settings['restricted_login_btn_url'] : '';
$restricted_show_home_btn  = isset( $settings['restricted_show_home_btn'] ) ? (bool) $settings['restricted_show_home_btn'] : true;
$restricted_home_btn_text  = ! empty( $settings['restricted_home_btn_text'] ) ? $settings['restricted_home_btn_text'] : 'Back to Home';
$restricted_home_btn_url   = isset( $settings['restricted_home_btn_url'] ) ? $settings['restricted_home_btn_url'] : '';
?>

<div class="tdh-admin-wrap">
	<div class="tdh-admin-container">
		
		<!-- Header -->
		<div class="tdh-admin-header">
			<div class="tdh-admin-header-left">
				<h1 class="tdh-admin-title"><?php esc_html_e( 'System Configuration & Integration', 'tekra-dashhub' ); ?></h1>
				<p class="tdh-admin-subtitle"><?php esc_html_e( 'Manage data ingestion pipelines and configure active form & booking system providers.', 'tekra-dashhub' ); ?></p>
			</div>
			<div class="tdh-admin-header-right">
				<a href="<?php echo esc_url( \TekraDashHub\App\App::getPortalUrl() ); ?>" target="_blank" id="tdh-header-preview-btn" class="tdh-btn-primary"><?php esc_html_e( 'Preview', 'tekra-dashhub' ); ?></a>
			</div>
		</div>

		<!-- Tabs Navigation -->
		<div class="tdh-tabs-nav">
			<button type="button" class="tdh-tab-btn active" data-target="tab-system">⚙️ <?php esc_html_e( 'System Configuration', 'tekra-dashhub' ); ?></button>
			<button type="button" class="tdh-tab-btn" data-target="tab-appearance">🎨 <?php esc_html_e( 'Appearance & Profile', 'tekra-dashhub' ); ?></button>
			<button type="button" class="tdh-tab-btn" data-target="tab-advanced">🚀 <?php esc_html_e( 'Advanced & Embed', 'tekra-dashhub' ); ?></button>
		</div>

		<!-- Tab Content: System Configuration -->
		<div id="tab-system" class="tdh-tab-content active">

			<!-- Card 1: Form System -->
			<div class="tdh-card tdh-collapsible-card" id="tdh-card-forms">
				<div class="tdh-card-header tdh-card-toggle" data-target="tdh-card-forms-body">
					<div class="tdh-card-header-main">
						<div class="tdh-card-icon purple-bg">📋</div>
						<div class="tdh-card-header-text">
							<h2 class="tdh-card-title"><?php esc_html_e( 'Form System', 'tekra-dashhub' ); ?></h2>
							<p class="tdh-card-desc"><?php esc_html_e( 'Choose the active form engine supplying submissions and records to the portal.', 'tekra-dashhub' ); ?></p>
						</div>
					</div>
					<div class="tdh-card-header-meta">
						<span class="tdh-header-pill" id="tdh-form-header-badge">
							<?php 
							if ( 'fluent_form' === $active_form ) {
								esc_html_e( 'Fluent Form', 'tekra-dashhub' );
							} elseif ( 'gravity_forms' === $active_form ) {
								esc_html_e( 'Gravity Forms', 'tekra-dashhub' );
							} elseif ( 'ninja_forms' === $active_form ) {
								esc_html_e( 'Ninja Forms', 'tekra-dashhub' );
							} elseif ( 'formidable_forms' === $active_form ) {
								esc_html_e( 'Formidable Forms', 'tekra-dashhub' );
							} else {
								esc_html_e( 'Not Selected', 'tekra-dashhub' );
							}
							?>
						</span>
						<svg class="tdh-collapse-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
					</div>
				</div>

				<div class="tdh-card-body" id="tdh-card-forms-body" style="display:none;">
					<div class="tdh-form-group">
						<label for="tdh-active-form-select" class="tdh-label"><?php esc_html_e( 'Select Active Form System', 'tekra-dashhub' ); ?></label>
						<select id="tdh-active-form-select" class="tdh-select">
							<option value="" <?php selected( $active_form, '' ); ?>><?php esc_html_e( '-- Select Form System --', 'tekra-dashhub' ); ?></option>
							<option value="fluent_form" <?php selected( $active_form, 'fluent_form' ); ?>>Fluent Form</option>
							<option value="gravity_forms" <?php selected( $active_form, 'gravity_forms' ); ?>>Gravity Forms</option>
							<option value="ninja_forms" <?php selected( $active_form, 'ninja_forms' ); ?>>Ninja Forms</option>
							<option value="formidable_forms" <?php selected( $active_form, 'formidable_forms' ); ?>>Formidable Forms</option>
						</select>
						<p class="tdh-help-text"><?php esc_html_e( 'Selecting a form system immediately updates the dataset feed sent to the frontend view.', 'tekra-dashhub' ); ?></p>
					</div>

					<div class="tdh-status-banner" id="tdh-form-status-banner">
						<div class="tdh-status-left">
							<div class="tdh-status-check" id="tdh-form-status-icon">✓</div>
							<div>
								<div class="tdh-status-tag" id="tdh-form-status-tag"><?php esc_html_e( 'Active Pipeline', 'tekra-dashhub' ); ?></div>
								<div class="tdh-status-name" id="tdh-active-form-name">Form System Provider</div>
								<div class="tdh-notice-text" id="tdh-form-notice-msg" style="display:none; font-size:12px; color:#d97706; margin-top:4px;"></div>
							</div>
						</div>
						<div class="tdh-status-right">
							<span class="tdh-meta-item">📁 <strong id="tdh-form-count">0</strong> <?php esc_html_e( 'Forms Configured', 'tekra-dashhub' ); ?></span>
							<span class="tdh-meta-item">💾 <?php esc_html_e( 'Sync State:', 'tekra-dashhub' ); ?> <strong id="tdh-form-sync-state" class="text-green"><?php esc_html_e( 'Synchronized', 'tekra-dashhub' ); ?></strong></span>
						</div>
					</div>

				</div>
			</div>

			<!-- Card 2: Booking System -->
			<div class="tdh-card tdh-collapsible-card" id="tdh-card-bookings">
				<div class="tdh-card-header tdh-card-toggle" data-target="tdh-card-bookings-body">
					<div class="tdh-card-header-main">
						<div class="tdh-card-icon green-bg">📅</div>
						<div class="tdh-card-header-text">
							<h2 class="tdh-card-title"><?php esc_html_e( 'Booking System', 'tekra-dashhub' ); ?></h2>
							<p class="tdh-card-desc"><?php esc_html_e( 'Choose the active booking engine supplying appointment schedules and attendee records.', 'tekra-dashhub' ); ?></p>
						</div>
					</div>
					<div class="tdh-card-header-meta">
						<span class="tdh-header-pill" id="tdh-booking-header-badge">
							<?php 
							if ( 'bookly' === $active_booking ) {
								esc_html_e( 'Bookly', 'tekra-dashhub' );
							} else {
								esc_html_e( 'Fluent Booking', 'tekra-dashhub' );
							}
							?>
						</span>
						<svg class="tdh-collapse-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
					</div>
				</div>

				<div class="tdh-card-body" id="tdh-card-bookings-body" style="display:none;">
					<div class="tdh-form-group">
						<label for="tdh-active-booking-select" class="tdh-label"><?php esc_html_e( 'Select Active Booking System', 'tekra-dashhub' ); ?></label>
						<select id="tdh-active-booking-select" class="tdh-select">
							<option value="fluent_booking" <?php selected( $active_booking, 'fluent_booking' ); ?>>Fluent Booking</option>
							<option value="bookly" <?php selected( $active_booking, 'bookly' ); ?>>Bookly</option>
						</select>
						<p class="tdh-help-text"><?php esc_html_e( 'Selecting a booking engine immediately updates the schedule feed sent to the frontend view.', 'tekra-dashhub' ); ?></p>
					</div>

					<div class="tdh-status-banner" id="tdh-booking-status-banner">
						<div class="tdh-status-left">
							<div class="tdh-status-check" id="tdh-booking-status-icon">✓</div>
							<div>
								<div class="tdh-status-tag" id="tdh-booking-status-tag"><?php esc_html_e( 'Active Pipeline', 'tekra-dashhub' ); ?></div>
								<div class="tdh-status-name" id="tdh-active-booking-name">Fluent Booking Provider</div>
								<div class="tdh-notice-text" id="tdh-booking-notice-msg" style="display:none; font-size:12px; color:#d97706; margin-top:4px;"></div>
							</div>
						</div>
						<div class="tdh-status-right">
							<span class="tdh-meta-item">🗓️ <strong id="tdh-booking-count">0</strong> <?php esc_html_e( 'Schedules Configured', 'tekra-dashhub' ); ?></span>
							<span class="tdh-meta-item">💾 <?php esc_html_e( 'Sync State:', 'tekra-dashhub' ); ?> <strong id="tdh-booking-sync-state" class="text-green"><?php esc_html_e( 'Synchronized', 'tekra-dashhub' ); ?></strong></span>
						</div>
					</div>

				</div>
			</div>
		
		</div> <!-- End Tab Content: System Configuration -->

		<!-- Tab Content: Appearance & Profile -->
		<div id="tab-appearance" class="tdh-tab-content" style="display:none;">

			<!-- Card 1: Portal Titles & Section Copy (Collapsible Card) -->
			<div class="tdh-card tdh-collapsible-card" id="tdh-card-typography">
				<div class="tdh-card-header tdh-card-toggle" data-target="tdh-card-typography-body">
					<div class="tdh-card-header-main">
						<div class="tdh-card-icon" style="background:#f0f9ff; color:#0284c7;">✍️</div>
						<div class="tdh-card-header-text">
							<h2 class="tdh-card-title"><?php esc_html_e( 'Portal Titles & Section Content', 'tekra-dashhub' ); ?></h2>
							<p class="tdh-card-desc"><?php esc_html_e( 'Customize the main portal header and individual section titles and subtitles.', 'tekra-dashhub' ); ?></p>
						</div>
					</div>
					<div class="tdh-card-header-meta">
						<span class="tdh-header-pill"><?php esc_html_e( 'Content', 'tekra-dashhub' ); ?></span>
						<svg class="tdh-collapse-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
					</div>
				</div>

				<div class="tdh-card-body" id="tdh-card-typography-body" style="display:none;">
					
					<!-- Accordion: Main Portal Header -->
					<div class="tdh-accordion open">
						<div class="tdh-accordion-header">
							<span><?php esc_html_e( 'Main Portal Header', 'tekra-dashhub' ); ?></span>
							<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
						</div>
						<div class="tdh-accordion-content" style="display: block;">
							<div class="tdh-grid-2">
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-hub-main-title"><?php esc_html_e( 'Hub Main Title', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-hub-main-title" value="<?php echo esc_attr( $hub_main_title ); ?>" placeholder="e.g. Operations & Submission Hub">
								</div>
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-hub-subtitle"><?php esc_html_e( 'Hub Subtitle', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-hub-subtitle" value="<?php echo esc_attr( $hub_subtitle ); ?>" placeholder="e.g. Live applicant logs paired with reviewer profile management.">
								</div>
							</div>
						</div>
					</div>

					<!-- Accordion: Form System Section -->
					<div class="tdh-accordion">
						<div class="tdh-accordion-header">
							<span><?php esc_html_e( 'Form System Section', 'tekra-dashhub' ); ?></span>
							<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
						</div>
						<div class="tdh-accordion-content" style="display: none;">
							<div class="tdh-grid-2">
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-form-section-title"><?php esc_html_e( 'Form Section Title', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-form-section-title" value="<?php echo esc_attr( $form_section_title ); ?>" placeholder="e.g. Form System Information">
								</div>
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-form-section-desc"><?php esc_html_e( 'Form Section Description', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-form-section-desc" value="<?php echo esc_attr( $form_section_desc ); ?>" placeholder="e.g. Registry of intake forms, creators, creation dates, and submission metrics.">
								</div>
							</div>
						</div>
					</div>

					<!-- Accordion: Booking System Section -->
					<div class="tdh-accordion">
						<div class="tdh-accordion-header">
							<span><?php esc_html_e( 'Booking System Section', 'tekra-dashhub' ); ?></span>
							<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
						</div>
						<div class="tdh-accordion-content" style="display: none;">
							<div class="tdh-grid-2">
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-booking-section-title"><?php esc_html_e( 'Booking Section Title', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-booking-section-title" value="<?php echo esc_attr( $booking_section_title ); ?>" placeholder="e.g. Booking System Information">
								</div>
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-booking-section-desc"><?php esc_html_e( 'Booking Section Description', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-booking-section-desc" value="<?php echo esc_attr( $booking_section_desc ); ?>" placeholder="e.g. Registry of appointment schedules, hosts, created dates, and reservation counts.">
								</div>
							</div>
						</div>
					</div>

					<!-- Accordion: Restricted Access Notice -->
					<div class="tdh-accordion">
						<div class="tdh-accordion-header">
							<span><?php esc_html_e( 'Restricted Access Notice', 'tekra-dashhub' ); ?></span>
							<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
						</div>
						<div class="tdh-accordion-content" style="display: none;">
							<div class="tdh-grid-2">
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-restricted-title"><?php esc_html_e( 'Notice Title', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-restricted-title" value="<?php echo esc_attr( $restricted_title ); ?>" placeholder="e.g. Restricted Portal Access">
								</div>
								<div class="tdh-form-group tdh-modern-input">
									<label for="tdh-restricted-message"><?php esc_html_e( 'Notice Message', 'tekra-dashhub' ); ?></label>
									<input type="text" id="tdh-restricted-message" value="<?php echo esc_attr( $restricted_message ); ?>" placeholder="e.g. This operations hub is restricted to logged-in administrators and authorized users.">
								</div>
							</div>
							<div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
								<div>
									<div style="font-size: 13px; font-weight: 600; color: #1e293b;"><?php esc_html_e( 'Show Lock Icon', 'tekra-dashhub' ); ?></div>
									<div style="font-size: 12px; color: #64748b;"><?php esc_html_e( 'Display the lock icon badge above the restricted notice title.', 'tekra-dashhub' ); ?></div>
								</div>
								<label class="tdh-switch-wrap">
									<input type="checkbox" id="tdh-restricted-show-icon" <?php checked( $restricted_show_icon ); ?>>
									<span class="tdh-switch-slider"></span>
								</label>
							</div>
							<div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0;">
								<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px;">
									<div>
										<div style="font-size: 13px; font-weight: 600; color: #1e293b;"><?php esc_html_e( 'Show Log In Button', 'tekra-dashhub' ); ?></div>
										<div style="font-size: 12px; color: #64748b;"><?php esc_html_e( 'Display a login button on the restricted notice screen.', 'tekra-dashhub' ); ?></div>
									</div>
									<label class="tdh-switch-wrap">
										<input type="checkbox" id="tdh-restricted-show-login" <?php checked( $restricted_show_login_btn ); ?>>
										<span class="tdh-switch-slider"></span>
									</label>
								</div>
								<div class="tdh-grid-2">
									<div class="tdh-form-group tdh-modern-input">
										<label for="tdh-restricted-login-text"><?php esc_html_e( 'Log In Button Text', 'tekra-dashhub' ); ?></label>
										<input type="text" id="tdh-restricted-login-text" value="<?php echo esc_attr( $restricted_login_btn_text ); ?>" placeholder="Log In">
									</div>
									<div class="tdh-form-group tdh-modern-input">
										<label for="tdh-restricted-login-url"><?php esc_html_e( 'Custom Log In URL (Optional)', 'tekra-dashhub' ); ?></label>
										<input type="url" id="tdh-restricted-login-url" value="<?php echo esc_attr( $restricted_login_btn_url ); ?>" placeholder="<?php esc_attr_e( 'Leave empty for default WordPress login', 'tekra-dashhub' ); ?>">
									</div>
								</div>
							</div>
							<div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0;">
								<div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 10px;">
									<div>
										<div style="font-size: 13px; font-weight: 600; color: #1e293b;"><?php esc_html_e( 'Show Back to Home Button', 'tekra-dashhub' ); ?></div>
										<div style="font-size: 12px; color: #64748b;"><?php esc_html_e( 'Display a return button on the restricted notice screen.', 'tekra-dashhub' ); ?></div>
									</div>
									<label class="tdh-switch-wrap">
										<input type="checkbox" id="tdh-restricted-show-home" <?php checked( $restricted_show_home_btn ); ?>>
										<span class="tdh-switch-slider"></span>
									</label>
								</div>
								<div class="tdh-grid-2">
									<div class="tdh-form-group tdh-modern-input">
										<label for="tdh-restricted-home-text"><?php esc_html_e( 'Back to Home Button Text', 'tekra-dashhub' ); ?></label>
										<input type="text" id="tdh-restricted-home-text" value="<?php echo esc_attr( $restricted_home_btn_text ); ?>" placeholder="Back to Home">
									</div>
									<div class="tdh-form-group tdh-modern-input">
										<label for="tdh-restricted-home-url"><?php esc_html_e( 'Custom Back to Home URL (Optional)', 'tekra-dashhub' ); ?></label>
										<input type="url" id="tdh-restricted-home-url" value="<?php echo esc_attr( $restricted_home_btn_url ); ?>" placeholder="<?php esc_attr_e( 'Leave empty for site home page', 'tekra-dashhub' ); ?>">
									</div>
								</div>
							</div>
						</div>
					</div>

				</div>
			</div>

			<!-- Card 2: Personnel Profile & Data Source (Collapsible Card) -->
			<div class="tdh-card tdh-collapsible-card" id="tdh-card-personnel">
				<div class="tdh-card-header tdh-card-toggle" data-target="tdh-card-personnel-body">
					<div class="tdh-card-header-main">
						<div class="tdh-card-icon" style="background:#fef3c7; color:#d97706;">👤</div>
						<div class="tdh-card-header-text">
							<h2 class="tdh-card-title"><?php esc_html_e( 'Personnel Profile & Data Source', 'tekra-dashhub' ); ?></h2>
							<p class="tdh-card-desc"><?php esc_html_e( 'Control whether profile data is dynamically pulled from WordPress, set manually, or selectively mixed.', 'tekra-dashhub' ); ?></p>
						</div>
					</div>
					<div class="tdh-card-header-meta">
						<label class="tdh-switch-wrap" title="<?php esc_attr_e( 'Toggle Profile Card visibility on frontend', 'tekra-dashhub' ); ?>" onclick="event.stopPropagation();">
							<input type="checkbox" id="tdh-toggle-show-profile" <?php checked( $show_personnel_profile, true ); ?>>
							<span class="tdh-switch-slider"></span>
						</label>
						<span class="tdh-header-pill" id="tdh-profile-status-pill"><?php echo $show_personnel_profile ? esc_html__( 'Visible', 'tekra-dashhub' ) : esc_html__( 'Hidden', 'tekra-dashhub' ); ?></span>
						<svg class="tdh-collapse-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
					</div>
				</div>

				<div class="tdh-card-body" id="tdh-card-personnel-body" style="display:none;">

					<p style="font-size:13px; color:#64748b; margin:0 0 16px 0;">
						Configure how each profile detail is displayed on the frontend card. Use the switcher to choose between <strong>Dynamic WP</strong> (synced with WordPress), <strong>Custom</strong> (manual value), or <strong>Hidden</strong>.
					</p>

					<!-- Avatar Media Upload Area -->
					<div class="tdh-field-block" id="tdh-block-avatar" style="padding:16px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; margin-bottom:20px;">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
							<div style="font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Profile Avatar', 'tekra-dashhub' ); ?></div>
							<div class="tdh-seg-ctrl" data-field="avatar">
								<input type="hidden" id="tdh-mode-avatar" value="<?php echo esc_attr( $mode_avatar ); ?>">
								<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_avatar ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
								<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_avatar ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
								<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_avatar ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
							</div>
						</div>

						<div class="tdh-hidden-notice" id="tdh-hidden-notice-avatar" style="display:<?php echo 'hidden' === $mode_avatar ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
							🚫 <?php esc_html_e( 'Avatar is hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
						</div>

						<!-- Dynamic Hint Preview -->
						<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-avatar" style="display:<?php echo 'dynamic' === $mode_avatar ? 'flex' : 'none'; ?>; align-items:center; gap:12px; padding:10px 14px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px;">
							<img src="<?php echo esc_url( $preview_avatar ); ?>" style="width:36px; height:36px; border-radius:50%; object-fit:cover; border:1px solid #93c5fd;" alt="<?php esc_attr_e( 'WP Gravatar', 'tekra-dashhub' ); ?>">
							<span style="font-size:12px; color:#1e40af; font-weight:500;">
								<?php esc_html_e( 'Active dynamic source:', 'tekra-dashhub' ); ?> <strong><?php esc_html_e( "Logged-in user's WordPress Gravatar", 'tekra-dashhub' ); ?></strong>
							</span>
						</div>

						<!-- Manual Input / Upload Wrapper -->
						<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-avatar" style="display:<?php echo 'custom' === $mode_avatar ? 'flex' : 'none'; ?>; align-items:center; gap:20px;">
							<div id="tdh-avatar-preview-wrap" style="width:58px; height:58px; border-radius:50%; overflow:hidden; background:#e2e8f0; display:flex; align-items:center; justify-content:center; border:2px solid #cbd5e1; flex-shrink:0;">
								<?php if ( ! empty( $personnel_avatar_url ) ) : ?>
									<img src="<?php echo esc_url( $personnel_avatar_url ); ?>" id="tdh-avatar-preview-img" style="width:100%; height:100%; object-fit:cover;" alt="<?php esc_attr_e( 'Avatar Preview', 'tekra-dashhub' ); ?>">
								<?php else : ?>
									<span id="tdh-avatar-preview-placeholder" style="font-size:24px;">👤</span>
								<?php endif; ?>
							</div>
							<div style="flex:1;">
								<p style="font-size:12px; color:#64748b; margin:0 0 8px 0;"><?php esc_html_e( 'Upload a custom personnel photo or company logo to use instead of Gravatar.', 'tekra-dashhub' ); ?></p>
								<div style="display:flex; gap:10px; align-items:center;">
									<input type="hidden" id="tdh-personnel-avatar-url" value="<?php echo esc_attr( $personnel_avatar_url ); ?>">
									<button type="button" id="tdh-upload-avatar-btn" class="tdh-btn-secondary" style="font-size:12px; padding:6px 12px; background:#fff; border:1px solid #cbd5e1; border-radius:6px; cursor:pointer; font-weight:600; color:#334155;">
										📷 <?php esc_html_e( 'Upload / Choose Image', 'tekra-dashhub' ); ?>
									</button>
									<button type="button" id="tdh-remove-avatar-btn" class="tdh-btn-secondary" style="font-size:12px; padding:6px 12px; background:#fee2e2; border:1px solid #fecaca; border-radius:6px; cursor:pointer; font-weight:600; color:#b91c1c; <?php echo empty( $personnel_avatar_url ) ? 'display:none;' : ''; ?>">
										✕ <?php esc_html_e( 'Remove', 'tekra-dashhub' ); ?>
									</button>
								</div>
							</div>
						</div>
					</div>

					<div class="tdh-grid-2">
						<!-- Representative Name -->
						<div class="tdh-form-group tdh-modern-input tdh-field-block" id="tdh-block-name">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
								<label for="tdh-personnel-name" style="margin:0; font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Representative Name', 'tekra-dashhub' ); ?></label>
								<div class="tdh-seg-ctrl" data-field="name">
									<input type="hidden" id="tdh-mode-name" value="<?php echo esc_attr( $mode_name ); ?>">
									<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_name ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_name ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_name ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
								</div>
							</div>

							<div class="tdh-hidden-notice" id="tdh-hidden-notice-name" style="display:<?php echo 'hidden' === $mode_name ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
								🚫 <?php esc_html_e( 'Name is hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
							</div>

							<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-name" style="display:<?php echo 'dynamic' === $mode_name ? 'block' : 'none'; ?>; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af;">
								⚡ Using WP Profile: <strong><?php echo esc_html( $preview_name ); ?></strong>
							</div>

							<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-name" style="display:<?php echo 'custom' === $mode_name ? 'block' : 'none'; ?>;">
								<input type="text" id="tdh-personnel-name" value="<?php echo esc_attr( $personnel_name ); ?>" placeholder="e.g. Sarah Jenkins">
							</div>
						</div>

						<!-- Role / Department Title -->
						<div class="tdh-form-group tdh-modern-input tdh-field-block" id="tdh-block-role">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
								<label for="tdh-personnel-role" style="margin:0; font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Role / Department Title', 'tekra-dashhub' ); ?></label>
								<div class="tdh-seg-ctrl" data-field="role">
									<input type="hidden" id="tdh-mode-role" value="<?php echo esc_attr( $mode_role ); ?>">
									<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_role ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_role ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_role ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
								</div>
							</div>

							<div class="tdh-hidden-notice" id="tdh-hidden-notice-role" style="display:<?php echo 'hidden' === $mode_role ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
								🚫 <?php esc_html_e( 'Role is hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
							</div>

							<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-role" style="display:<?php echo 'dynamic' === $mode_role ? 'block' : 'none'; ?>; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af;">
								⚡ Using WP Role: <strong><?php echo esc_html( $preview_role ); ?></strong>
							</div>

							<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-role" style="display:<?php echo 'custom' === $mode_role ? 'block' : 'none'; ?>;">
								<input type="text" id="tdh-personnel-role" value="<?php echo esc_attr( $personnel_role ); ?>" placeholder="e.g. Lead Operations Specialist">
							</div>
						</div>
					</div>

					<div class="tdh-grid-2">
						<!-- Contact Email -->
						<div class="tdh-form-group tdh-modern-input tdh-field-block" id="tdh-block-email">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
								<label for="tdh-personnel-email" style="margin:0; font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Contact Email', 'tekra-dashhub' ); ?></label>
								<div class="tdh-seg-ctrl" data-field="email">
									<input type="hidden" id="tdh-mode-email" value="<?php echo esc_attr( $mode_email ); ?>">
									<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_email ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_email ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_email ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
								</div>
							</div>

							<div class="tdh-hidden-notice" id="tdh-hidden-notice-email" style="display:<?php echo 'hidden' === $mode_email ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
								🚫 <?php esc_html_e( 'Email button is hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
							</div>

							<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-email" style="display:<?php echo 'dynamic' === $mode_email ? 'block' : 'none'; ?>; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af;">
								⚡ Using WP Email: <strong><?php echo esc_html( $preview_email ); ?></strong>
							</div>

							<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-email" style="display:<?php echo 'custom' === $mode_email ? 'block' : 'none'; ?>;">
								<input type="email" id="tdh-personnel-email" value="<?php echo esc_attr( $personnel_email ); ?>" placeholder="e.g. ops@example.com">
							</div>
						</div>

						<!-- Office / Location -->
						<div class="tdh-form-group tdh-modern-input tdh-field-block" id="tdh-block-location">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
								<label for="tdh-personnel-location" style="margin:0; font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Office / Location', 'tekra-dashhub' ); ?></label>
								<div class="tdh-seg-ctrl" data-field="location">
									<input type="hidden" id="tdh-mode-location" value="<?php echo esc_attr( $mode_location ); ?>">
									<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_location ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_location ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_location ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
								</div>
							</div>

							<div class="tdh-hidden-notice" id="tdh-hidden-notice-location" style="display:<?php echo 'hidden' === $mode_location ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
								🚫 <?php esc_html_e( 'Location is hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
							</div>

							<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-location" style="display:<?php echo 'dynamic' === $mode_location ? 'block' : 'none'; ?>; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af;">
								⚡ Using WP Location: <strong><?php echo esc_html( $preview_location ); ?></strong>
							</div>

							<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-location" style="display:<?php echo 'custom' === $mode_location ? 'block' : 'none'; ?>;">
								<input type="text" id="tdh-personnel-location" value="<?php echo esc_attr( $personnel_location ); ?>" placeholder="e.g. San Francisco, CA">
							</div>
						</div>
					</div>

					<div class="tdh-grid-2">
						<!-- Tenure / Join Date -->
						<div class="tdh-form-group tdh-modern-input tdh-field-block" id="tdh-block-joined">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
								<label for="tdh-personnel-joined" style="margin:0; font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Tenure / Join Date', 'tekra-dashhub' ); ?></label>
								<div class="tdh-seg-ctrl" data-field="joined">
									<input type="hidden" id="tdh-mode-joined" value="<?php echo esc_attr( $mode_joined ); ?>">
									<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_joined ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_joined ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
									<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_joined ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
								</div>
							</div>

							<div class="tdh-hidden-notice" id="tdh-hidden-notice-joined" style="display:<?php echo 'hidden' === $mode_joined ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
								🚫 <?php esc_html_e( 'Join Date is hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
							</div>

							<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-joined" style="display:<?php echo 'dynamic' === $mode_joined ? 'block' : 'none'; ?>; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af;">
								⚡ Using WP Registered Date: <strong><?php echo esc_html( $preview_joined ); ?></strong>
							</div>

							<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-joined" style="display:<?php echo 'custom' === $mode_joined ? 'block' : 'none'; ?>;">
								<input type="text" id="tdh-personnel-joined" value="<?php echo esc_attr( $personnel_joined ); ?>" placeholder="e.g. March 2023">
							</div>
						</div>
					</div>

					<!-- Additional Bio / Notes Area -->
					<div class="tdh-form-group tdh-modern-input tdh-field-block" id="tdh-block-bio" style="margin-top: 16px;">
						<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
							<label for="tdh-personnel-bio" style="margin:0; font-weight:700; font-size:13px; color:#1e293b;"><?php esc_html_e( 'Additional Bio / Notes', 'tekra-dashhub' ); ?></label>
							<div class="tdh-seg-ctrl" data-field="bio">
								<input type="hidden" id="tdh-mode-bio" value="<?php echo esc_attr( $mode_bio ); ?>">
								<button type="button" class="tdh-seg-btn <?php echo 'dynamic' === $mode_bio ? 'active' : ''; ?>" data-mode="dynamic">⚡ <?php esc_html_e( 'Dynamic WP', 'tekra-dashhub' ); ?></button>
								<button type="button" class="tdh-seg-btn <?php echo 'custom' === $mode_bio ? 'active' : ''; ?>" data-mode="custom">✏️ <?php esc_html_e( 'Custom', 'tekra-dashhub' ); ?></button>
								<button type="button" class="tdh-seg-btn <?php echo 'hidden' === $mode_bio ? 'active' : ''; ?>" data-mode="hidden">🚫 <?php esc_html_e( 'Hidden', 'tekra-dashhub' ); ?></button>
							</div>
						</div>

						<div class="tdh-hidden-notice" id="tdh-hidden-notice-bio" style="display:<?php echo 'hidden' === $mode_bio ? 'block' : 'none'; ?>; font-size:12px; color:#94a3b8; font-style:italic; padding:6px 0;">
							🚫 <?php esc_html_e( 'Bio / Additional notes are hidden from the frontend profile card.', 'tekra-dashhub' ); ?>
						</div>

						<div class="tdh-dynamic-hint" id="tdh-dynamic-hint-bio" style="display:<?php echo 'dynamic' === $mode_bio ? 'block' : 'none'; ?>; padding:8px 12px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:6px; font-size:12px; color:#1e40af;">
							⚡ <?php esc_html_e( 'Using WP Biographical Info:', 'tekra-dashhub' ); ?> <strong><?php echo ! empty( $preview_bio ) ? esc_html( wp_trim_words( $preview_bio, 25, '...' ) ) : esc_html__( 'No WP biographical info set yet.', 'tekra-dashhub' ); ?></strong>
						</div>

						<div class="tdh-manual-field-wrap" id="tdh-manual-wrap-bio" style="display:<?php echo 'custom' === $mode_bio ? 'block' : 'none'; ?>;">
							<textarea id="tdh-personnel-bio" rows="3" style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:10px 14px; font-size:13px; color:#334155; resize:vertical; font-family:inherit; box-sizing:border-box;" placeholder="<?php esc_attr_e( 'Add any background notes, role details, or contact guidelines...', 'tekra-dashhub' ); ?>"><?php echo esc_textarea( $personnel_bio ); ?></textarea>
						</div>
					</div>

				</div>
			</div>

			<!-- Card 3: Color Schema & Dimensions (Collapsible Card) -->
			<div class="tdh-card tdh-collapsible-card" id="tdh-card-styling" style="padding-bottom: 0; overflow: hidden;">
				<div class="tdh-card-header tdh-card-toggle" data-target="tdh-card-styling-body">
					<div class="tdh-card-header-main">
						<div class="tdh-card-icon" style="background:#fff1f2; color:#e11d48;">🎨</div>
						<div class="tdh-card-header-text">
							<h2 class="tdh-card-title"><?php esc_html_e( 'Color Schema & Dimensions', 'tekra-dashhub' ); ?></h2>
							<p class="tdh-card-desc"><?php esc_html_e( 'Design your interface with precision using advanced component coloring and logo sizing.', 'tekra-dashhub' ); ?></p>
						</div>
					</div>
					<div class="tdh-card-header-meta">
						<span class="tdh-header-pill"><?php esc_html_e( 'Styling', 'tekra-dashhub' ); ?></span>
						<svg class="tdh-collapse-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
					</div>
				</div>

				<div class="tdh-card-body" id="tdh-card-styling-body" style="display:none;">

					<div class="tdh-color-schema-wrapper" style="margin-top:0;">
						
						<!-- Global Brand -->
						<div class="tdh-color-item">
							<div class="tdh-color-picker-wrap">
								<div class="tdh-color-circle" style="background-color: <?php echo esc_attr($primary_color); ?>;"></div>
								<input type="color" id="tdh-primary-color" value="<?php echo esc_attr($primary_color); ?>" class="tdh-hidden-color-input">
							</div>
							<div class="tdh-color-info">
								<span class="tdh-color-label"><?php esc_html_e( 'Primary Brand Color', 'tekra-dashhub' ); ?></span>
								<span class="tdh-help-text" style="margin:0;"><?php esc_html_e( 'Applies to buttons and primary accents.', 'tekra-dashhub' ); ?></span>
							</div>
						</div>

						<!-- Accordion: Header -->
						<div class="tdh-accordion">
							<div class="tdh-accordion-header">
								<span><?php esc_html_e( 'Header Options', 'tekra-dashhub' ); ?></span>
								<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
							</div>
							<div class="tdh-accordion-content" style="display: none;">
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr($header_bg_color); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-header-bg-color" value="<?php echo esc_attr($header_bg_color); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr($header_text_color); ?>;"></div>
										<input type="color" id="tdh-header-text-color" value="<?php echo esc_attr($header_text_color); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Text/Link Color', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item tdh-logo-size-item">
									<div class="tdh-logo-size-icon" style="width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; font-size: 16px; background: #f1f5f9; border-radius: 6px; flex-shrink: 0;">📐</div>
									<div class="tdh-logo-size-content" style="flex: 1;">
										<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
											<span class="tdh-color-label"><?php esc_html_e( 'Logo Height', 'tekra-dashhub' ); ?></span>
											<span id="tdh-logo-height-val" style="font-size: 12px; font-weight: 700; color: #4f46e5; background: #eef2ff; padding: 2px 8px; border-radius: 6px;"><?php echo esc_html( $logo_height ); ?>px</span>
										</div>
										<div style="display: flex; align-items: center; gap: 12px;">
											<input type="range" id="tdh-logo-height" min="18" max="80" value="<?php echo esc_attr( $logo_height ); ?>" style="flex: 1; height: 6px; accent-color: #4f46e5; cursor: pointer;">
											<input type="number" id="tdh-logo-height-num" min="18" max="80" value="<?php echo esc_attr( $logo_height ); ?>" style="width: 60px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; text-align: center;">
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- Accordion: Sidebar / Tabs -->
						<div class="tdh-accordion">
							<div class="tdh-accordion-header">
								<span><?php esc_html_e( 'Navigation Tabs', 'tekra-dashhub' ); ?></span>
								<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
							</div>
							<div class="tdh-accordion-content" style="display: none;">
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr($sidebar_active_bg); ?>;"></div>
										<input type="color" id="tdh-sidebar-active-bg" value="<?php echo esc_attr($sidebar_active_bg); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Active Item Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr($sidebar_active_color); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-sidebar-active-color" value="<?php echo esc_attr($sidebar_active_color); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Active Item Color', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
							</div>
						</div>

						<!-- Accordion: Restricted Access Screen -->
						<div class="tdh-accordion">
							<div class="tdh-accordion-header">
								<span><?php esc_html_e( 'Restricted Access Screen', 'tekra-dashhub' ); ?></span>
								<svg class="tdh-accordion-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
							</div>
							<div class="tdh-accordion-content" style="display: none;">
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_bg_color ); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-restricted-bg-color" value="<?php echo esc_attr( $restricted_bg_color ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Page Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_card_bg ); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-restricted-card-bg" value="<?php echo esc_attr( $restricted_card_bg ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Card Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_text_color ); ?>;"></div>
										<input type="color" id="tdh-restricted-text-color" value="<?php echo esc_attr( $restricted_text_color ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Text Color', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_icon_color ); ?>;"></div>
										<input type="color" id="tdh-restricted-icon-color" value="<?php echo esc_attr( $restricted_icon_color ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Icon Color', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_icon_bg ); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-restricted-icon-bg" value="<?php echo esc_attr( $restricted_icon_bg ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Icon Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_btn_color ); ?>;"></div>
										<input type="color" id="tdh-restricted-btn-color" value="<?php echo esc_attr( $restricted_btn_color ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Log In Button Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_login_btn_text_color ); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-restricted-login-btn-text-color" value="<?php echo esc_attr( $restricted_login_btn_text_color ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Log In Button Text', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_home_btn_bg ); ?>; border: 1px solid #e2e8f0;"></div>
										<input type="color" id="tdh-restricted-home-btn-bg" value="<?php echo esc_attr( $restricted_home_btn_bg ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Back to Home Button Background', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
								<div class="tdh-color-item">
									<div class="tdh-color-picker-wrap">
										<div class="tdh-color-circle" style="background-color: <?php echo esc_attr( $restricted_home_btn_text_color ); ?>;"></div>
										<input type="color" id="tdh-restricted-home-btn-text-color" value="<?php echo esc_attr( $restricted_home_btn_text_color ); ?>" class="tdh-hidden-color-input">
									</div>
									<div class="tdh-color-info">
										<span class="tdh-color-label"><?php esc_html_e( 'Back to Home Button Text', 'tekra-dashhub' ); ?></span>
									</div>
								</div>
							</div>
						</div>

					</div>

				</div>
			</div>

			<!-- Unified Save Button Bar for Appearance & Profile -->
			<div style="margin-top: 20px; padding: 18px 24px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
				<span style="font-size: 13px; color: #64748b;"><?php esc_html_e( 'Save all typography, personnel profile, and appearance adjustments', 'tekra-dashhub' ); ?></span>
				<button type="button" id="tdh-save-appearance-btn" class="tdh-btn-primary" style="padding: 10px 24px; font-size: 14px;"><?php esc_html_e( 'Save Appearance & Profile', 'tekra-dashhub' ); ?></button>
			</div>

		</div> <!-- End Tab Content: Appearance & Profile -->

		<!-- Tab Content: Advanced & Embed -->
		<div id="tab-advanced" class="tdh-tab-content" style="display:none;">

		<!-- Card: Change Portal URL -->
		<div class="tdh-card">
			<div class="tdh-card-header" style="justify-content: center; text-align: center; display: flex; flex-direction: column; align-items: center;">
				<div class="tdh-card-icon" style="background:#f3f4f6; color:#4f46e5; margin-bottom: 12px; width: 48px; height: 48px; border-radius: 12px; font-size: 24px;">🔗</div>
				<h2 class="tdh-card-title" style="font-size: 1.25rem;"><?php esc_html_e( 'Change Portal URL', 'tekra-dashhub' ); ?></h2>
				<p class="tdh-card-desc" style="max-width: 600px;"><?php esc_html_e( 'We do not recommend changing the URL of your portal if you have already shared it with your team. All portal-related URLs will immediately reflect your new slug.', 'tekra-dashhub' ); ?></p>
			</div>

			<div class="tdh-form-group" style="max-width: 620px; margin: 20px auto 0 auto;">
				<label class="tdh-label" for="tdh-app-slug" style="margin-bottom: 8px; display: block; font-weight: 600; color: #334155;"><?php esc_html_e( 'Portal URL Slug', 'tekra-dashhub' ); ?></label>
				<div style="display:flex; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: border-color 0.2s;" id="tdh-slug-input-wrapper">
					<span style="background: #f8fafc; padding: 10px 14px; color: #64748b; font-size: 14px; border-right: 1px solid #e2e8f0; display: flex; align-items: center; white-space: nowrap; font-family: monospace;">
						<?php echo esc_html( trailingslashit( home_url() ) ); ?>
					</span>
					<input type="text" id="tdh-app-slug" value="<?php echo esc_attr( $app_slug ); ?>" placeholder="tekra-dashhub" style="flex: 1; border: none; padding: 10px 14px; font-size: 14px; outline: none; width: 100%; box-shadow: none; font-family: monospace; color: #0f172a;">
					<button type="button" id="tdh-reset-slug-btn" title="<?php esc_attr_e( 'Reset to default slug (tekra-dashhub)', 'tekra-dashhub' ); ?>" style="background: #f1f5f9; border: none; border-left: 1px solid #e2e8f0; color: #64748b; font-size: 12px; font-weight: 600; padding: 0 14px; cursor: pointer; transition: all 0.2s; white-space: nowrap;">
						<?php esc_html_e( 'Reset Default', 'tekra-dashhub' ); ?>
					</button>
				</div>
				<div id="tdh-slug-error-box" style="display: none; margin-top: 10px; padding: 10px 14px; background: rgba(239, 68, 68, 0.08); border: 1px solid rgba(239, 68, 68, 0.35); border-radius: 8px; color: #b91c1c; font-size: 13px; line-height: 1.5;" role="alert"></div>
				<div style="display: flex; justify-content: space-between; align-items: center; margin-top: 12px; flex-wrap: wrap; gap: 10px;">
					<p class="tdh-help-text" style="margin: 0; font-size: 12px; color: #64748b;">
						<?php esc_html_e( 'Leaving this field empty automatically restores the default slug', 'tekra-dashhub' ); ?> (<code>tekra-dashhub</code>).
					</p>
					<button type="button" id="tdh-save-advanced-btn" class="tdh-btn-primary" style="background: #3b82f6;"><?php esc_html_e( 'Save Portal URL', 'tekra-dashhub' ); ?></button>
				</div>
			</div>

			<!-- Active Destination Card (Results after saving) -->
			<div class="tdh-portal-preview-card" style="max-width: 620px; margin: 20px auto 0 auto; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
				<div style="display: flex; flex-direction: column; gap: 4px; min-width: 240px; flex: 1;">
					<span style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; letter-spacing: 0.5px;"><?php esc_html_e( 'Active Portal Destination', 'tekra-dashhub' ); ?></span>
					<a href="<?php echo esc_url( \TekraDashHub\App\App::getPortalUrl() ); ?>" id="tdh-live-portal-link" target="_blank" style="font-size: 13px; font-weight: 600; color: #2563eb; text-decoration: none; word-break: break-all; font-family: monospace;">
						<?php echo esc_html( \TekraDashHub\App\App::getPortalUrl() ); ?>
					</a>
				</div>
				<div style="display: flex; gap: 8px;">
					<button type="button" id="tdh-copy-portal-url-btn" class="tdh-btn-secondary" style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 4px;">
						📋 <?php esc_html_e( 'Copy URL', 'tekra-dashhub' ); ?>
					</button>
					<a href="<?php echo esc_url( \TekraDashHub\App\App::getPortalUrl() ); ?>" id="tdh-open-portal-btn" target="_blank" style="background: #0f172a; color: #ffffff; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 4px;">
						↗ <?php esc_html_e( 'Open', 'tekra-dashhub' ); ?>
					</a>
				</div>
			</div>
		</div>

		<!-- Card: Shortcode Embed -->
		<div class="tdh-card" style="margin-top: 20px;">
			<div class="tdh-card-header" style="justify-content: center; text-align: center; display: flex; flex-direction: column; align-items: center;">
				<div class="tdh-card-icon" style="background:#eef2ff; color:#4f46e5; margin-bottom: 12px; width: 48px; height: 48px; border-radius: 12px; font-size: 22px;">🧩</div>
				<h2 class="tdh-card-title" style="font-size: 1.25rem;"><?php esc_html_e( 'Embed Hub via Shortcode', 'tekra-dashhub' ); ?></h2>
				<p class="tdh-card-desc" style="max-width: 600px;"><?php esc_html_e( 'Place this shortcode inside any WordPress page or post to render the operations hub inline. Access is restricted to logged-in administrators.', 'tekra-dashhub' ); ?></p>
			</div>

			<div class="tdh-portal-preview-card" style="max-width: 620px; margin: 20px auto 0 auto; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
				<code id="tdh-shortcode-text" style="font-size: 14px; font-weight: 600; color: #0f172a; background: #fff; padding: 6px 12px; border: 1px solid #cbd5e1; border-radius: 6px;">[tekra_dashhub]</code>
				<button type="button" id="tdh-copy-shortcode-btn" class="tdh-btn-secondary" style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; padding: 6px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 4px;">
					<?php esc_html_e( 'Copy Shortcode', 'tekra-dashhub' ); ?>
				</button>
			</div>
		</div>

		</div> <!-- End Tab Content: Advanced & Embed -->

		<!-- Toast Notification -->
		<div id="tdh-toast" class="tdh-toast" style="display: none;">
			<span id="tdh-toast-message"><?php esc_html_e( 'Settings saved successfully!', 'tekra-dashhub' ); ?></span>
		</div>

	</div>
</div>
<?php
} );

