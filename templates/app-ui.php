<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( function() {

$current_user = wp_get_current_user();
$is_logged_in = is_user_logged_in();
$settings     = get_option( 'tekra_dashhub_settings', array() );

$profile_mode = isset( $settings['profile_mode'] ) ? $settings['profile_mode'] : 'hybrid';

// Determine WP Dynamic values if logged in
$wp_name     = '';
$wp_role     = '';
$wp_email    = '';
$wp_location = '';
$wp_joined   = '';
$wp_avatar   = '';

if ( $is_logged_in && $current_user->ID > 0 ) {
	$wp_name = ! empty( $current_user->display_name ) ? $current_user->display_name : $current_user->user_login;
	$roles   = (array) $current_user->roles;
	if ( ! empty( $roles ) ) {
		$role_key = reset( $roles );
		$wp_roles = wp_roles();
		$wp_role  = isset( $wp_roles->role_names[ $role_key ] ) ? translate_user_role( $wp_roles->role_names[ $role_key ] ) : ucfirst( $role_key );
	}
	$wp_email = ! empty( $current_user->user_email ) ? $current_user->user_email : '';
	$custom_address = get_user_meta( $current_user->ID, 'tekra_user_address', true );
	if ( empty( $custom_address ) ) {
		$billing_addr  = get_user_meta( $current_user->ID, 'billing_address_1', true );
		$billing_city  = get_user_meta( $current_user->ID, 'billing_city', true );
		$billing_state = get_user_meta( $current_user->ID, 'billing_state', true );
		if ( ! empty( $billing_city ) || ! empty( $billing_addr ) ) {
			$custom_address = implode( ', ', array_filter( array( $billing_addr, $billing_city, $billing_state ) ) );
		}
	}
	$wp_location = ! empty( $custom_address ) ? $custom_address : '';
	$registered_ts = strtotime( $current_user->user_registered );
	$wp_joined    = $registered_ts ? esc_html__( 'Joined', 'tekra-dashhub' ) . ' ' . date_i18n( 'M Y', $registered_ts ) : '';
	$wp_bio       = get_user_meta( $current_user->ID, 'description', true );
	$custom_avatar = get_user_meta( $current_user->ID, 'tekra_user_custom_avatar', true );
	if ( ! empty( $custom_avatar ) ) {
		$wp_avatar = $custom_avatar;
	} else {
		$wp_avatar = get_avatar_url( $current_user->ID, array( 'size' => 200, 'default' => 'mp' ) );
	}
}

// Custom / Manual Configured values
$custom_name     = ! empty( $settings['personnel_name'] ) ? $settings['personnel_name'] : '';
$custom_role     = ! empty( $settings['personnel_role'] ) ? $settings['personnel_role'] : 'Lead Operations Specialist';
$custom_email    = isset( $settings['personnel_email'] ) ? $settings['personnel_email'] : '';
$custom_location = isset( $settings['personnel_location'] ) ? $settings['personnel_location'] : '';
$custom_joined   = isset( $settings['personnel_joined'] ) ? $settings['personnel_joined'] : '';
$custom_bio      = isset( $settings['personnel_bio'] ) ? $settings['personnel_bio'] : '';
$custom_avatar   = ! empty( $settings['personnel_avatar_url'] ) ? $settings['personnel_avatar_url'] : '';

// Determine dynamic states per field (Dynamic = true pulls from WP user if logged in; false = uses manual input)
$is_dynamic_name     = isset( $settings['dynamic_name'] ) ? (bool) $settings['dynamic_name'] : ( empty( $settings['override_name'] ) );
$is_dynamic_role     = isset( $settings['dynamic_role'] ) ? (bool) $settings['dynamic_role'] : ( ! isset( $settings['override_role'] ) || ! $settings['override_role'] );
$is_dynamic_email    = isset( $settings['dynamic_email'] ) ? (bool) $settings['dynamic_email'] : ( empty( $settings['override_email'] ) );
$is_dynamic_avatar   = isset( $settings['dynamic_avatar'] ) ? (bool) $settings['dynamic_avatar'] : ( empty( $settings['override_avatar'] ) );
$is_dynamic_location = isset( $settings['dynamic_location'] ) ? (bool) $settings['dynamic_location'] : ( ! isset( $settings['override_location'] ) || ! $settings['override_location'] );
$is_dynamic_joined   = isset( $settings['dynamic_joined'] ) ? (bool) $settings['dynamic_joined'] : ( empty( $settings['override_joined'] ) );
$is_dynamic_bio      = isset( $settings['dynamic_bio'] ) ? (bool) $settings['dynamic_bio'] : ( empty( $settings['override_bio'] ) );

// Master Profile Visibility
$show_personnel_profile = isset( $settings['show_personnel_profile'] ) ? (bool) $settings['show_personnel_profile'] : true;

if ( ! $is_logged_in ) {
	// Guest visitor fallback: always use manual inputs
	$p_name       = $custom_name;
	$p_role       = $custom_role;
	$p_email      = $custom_email;
	$p_location   = $custom_location;
	$p_join     = $custom_joined;
	$p_bio      = $custom_bio;
	$avatar_url = ! empty( $custom_avatar ) ? $custom_avatar : get_avatar_url( 0, array( 'size' => 200, 'default' => 'mp' ) );
} else {
	// Logged-in user: resolve per-field dynamic vs manual choice
	$p_name       = ( $is_dynamic_name && ! empty( $wp_name ) ) ? $wp_name : $custom_name;
	$p_role       = ( $is_dynamic_role && ! empty( $wp_role ) ) ? $wp_role : $custom_role;
	$p_email      = ( $is_dynamic_email && ! empty( $wp_email ) ) ? $wp_email : $custom_email;
	$p_location   = ( $is_dynamic_location && ! empty( $wp_location ) ) ? $wp_location : $custom_location;
	$p_join     = ( $is_dynamic_joined && ! empty( $wp_joined ) ) ? $wp_joined : $custom_joined;
	$p_bio      = ( $is_dynamic_bio && ! empty( $wp_bio ) ) ? $wp_bio : $custom_bio;
	$avatar_url = ( $is_dynamic_avatar && ! empty( $wp_avatar ) ) ? $wp_avatar : ( ! empty( $custom_avatar ) ? $custom_avatar : get_avatar_url( 0, array( 'size' => 200, 'default' => 'mp' ) ) );
}


// Visibility / Display Settings (True = show on frontend, False = hide completely)
$show_avatar   = isset( $settings['show_avatar'] ) ? (bool) $settings['show_avatar'] : true;
$show_name     = isset( $settings['show_name'] ) ? (bool) $settings['show_name'] : true;
$show_role     = isset( $settings['show_role'] ) ? (bool) $settings['show_role'] : true;
$show_email    = isset( $settings['show_email'] ) ? (bool) $settings['show_email'] : true;
$show_location = isset( $settings['show_location'] ) ? (bool) $settings['show_location'] : true;
$show_joined   = isset( $settings['show_joined'] ) ? (bool) $settings['show_joined'] : true;
$show_bio      = isset( $settings['show_bio'] ) ? (bool) $settings['show_bio'] : true;

$rest_url = esc_url_raw( rest_url( 'tekra-dashhub/v1/' ) );
$nonce    = wp_create_nonce( 'wp_rest' );

$personnel_badge_text  = isset( $settings['personnel_badge_text'] ) ? $settings['personnel_badge_text'] : 'Verified Lead';
$form_section_title    = isset( $settings['form_section_title'] ) ? $settings['form_section_title'] : 'Form System Information';
$form_section_desc     = isset( $settings['form_section_desc'] ) ? $settings['form_section_desc'] : 'Registry of intake forms, creators, creation dates, and submission metrics.';
$booking_section_title = isset( $settings['booking_section_title'] ) ? $settings['booking_section_title'] : 'Booking System Information';
$booking_section_desc  = isset( $settings['booking_section_desc'] ) ? $settings['booking_section_desc'] : 'Registry of appointment schedules, hosts, created dates, and reservation counts.';

$primary_color        = isset( $settings['primary_color'] ) ? $settings['primary_color'] : '#4f46e5';
$header_bg_color      = isset( $settings['header_bg_color'] ) ? $settings['header_bg_color'] : '#ffffff';
$header_text_color    = isset( $settings['header_text_color'] ) ? $settings['header_text_color'] : '#1e293b';
$sidebar_active_bg    = isset( $settings['sidebar_active_bg'] ) ? $settings['sidebar_active_bg'] : '#0f172a';
$sidebar_active_color = isset( $settings['sidebar_active_color'] ) ? $settings['sidebar_active_color'] : '#ffffff';
$hub_main_title       = isset( $settings['hub_main_title'] ) ? $settings['hub_main_title'] : 'Operations & Submission Hub';
$hub_subtitle         = isset( $settings['hub_subtitle'] ) ? $settings['hub_subtitle'] : 'Live applicant logs paired with reviewer profile management.';
$logo_height          = isset( $settings['logo_height'] ) ? absint( $settings['logo_height'] ) : 34;

$custom_logo_id = get_theme_mod( 'custom_logo' );
$logo_url       = $custom_logo_id ? wp_get_attachment_image_url( $custom_logo_id, 'full' ) : '';
$site_name      = get_bloginfo( 'name' );
?>
    <!-- Top Navigation Bar (Full Width) -->
    <header class="header-bar">
        <div class="header-bar-container">
            <div class="header-left">
                <span class="nav-label" style="display:flex; align-items:center;">
                    <?php if ( $logo_url ) : ?>
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="header-logo-link">
                            <img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $site_name ); ?>" />
                        </a>
                    <?php else : ?>
                        <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="header-logo-link" style="text-decoration:none;">
                            <span style="font-weight:700; font-size:16px; color: var(--header-text);"><?php echo esc_html( $site_name ); ?></span>
                        </a>
                    <?php endif; ?>
                </span>
            </div>

            <div class="header-right">
                <!-- Hamburger Trigger Button (Mobile) -->
                <button type="button" class="tdh-hamburger-btn" id="tdh-hamburger-btn" aria-label="<?php esc_attr_e( 'Toggle navigation menu', 'tekra-dashhub' ); ?>">
                    <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
                </button>
                <nav class="nav-tabs" id="nav-tabs">
                    <button class="nav-tab active-tab" id="tab-all" data-target="all"><?php esc_html_e( 'All', 'tekra-dashhub' ); ?></button>
                    <button class="nav-tab" id="tab-forms" data-target="forms">
                        <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                        <?php esc_html_e( 'Form System', 'tekra-dashhub' ); ?>
                        <span class="nav-tab-badge" id="badge-forms-count">0</span>
                    </button>
                    <button class="nav-tab" id="tab-bookings" data-target="bookings">
                        <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/></svg>
                        <?php esc_html_e( 'Booking System', 'tekra-dashhub' ); ?>
                        <span class="nav-tab-badge" id="badge-bookings-count">0</span>
                    </button>
                </nav>

                <!-- Mobile / Tablet Header Profile Trigger -->
                <?php if ( $show_personnel_profile && $show_avatar ) :
                    $p_initials = '';
                    $name_parts = preg_split( '/\s+/', trim( (string) $p_name ) );
                    if ( ! empty( $name_parts[0] ) ) {
                        $p_initials .= strtoupper( substr( $name_parts[0], 0, 1 ) );
                        if ( ! empty( $name_parts[1] ) ) {
                            $p_initials .= strtoupper( substr( $name_parts[1], 0, 1 ) );
                        }
                    }
                    if ( empty( $p_initials ) ) {
                        $p_initials = 'TD';
                    }
                ?>
                <button type="button" class="tdh-mobile-profile-trigger" id="tdh-mobile-profile-trigger" title="<?php esc_attr_e( 'View Personnel Profile', 'tekra-dashhub' ); ?>">
                    <span class="tdh-mobile-avatar-inner">
                        <?php if ( $avatar_url && strpos( $avatar_url, 'gravatar.com' ) === false ) : ?>
                            <img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $p_name ); ?>" />
                        <?php else : ?>
                            <span class="tdh-mobile-avatar-placeholder"><?php echo esc_html( $p_initials ); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="tdh-mobile-profile-caret" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="hub-container">

        <div class="content-grid<?php echo ! $show_personnel_profile ? ' no-sidebar' : ''; ?>">

            <?php if ( $show_personnel_profile ) : ?>
            <aside class="sidebar-col">
                
                <div class="profile-card">
                    <?php if ( $show_avatar ) : ?>
                    <!-- Avatar Container -->
                    <div class="avatar-container">
                        <div class="avatar-wrapper">
                            <?php if ( $avatar_url && strpos( $avatar_url, 'gravatar.com' ) === false ) : ?>
                                <img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $p_name ); ?>" style="width:100%;height:100%;object-fit:cover;" />
                            <?php else : ?>
                                <svg class="icon-lg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Profile Information -->
                    <div class="profile-details">
                        <?php if ( $show_name || ( $show_role && ! empty( $p_role ) ) ) : ?>
                        <div>
                            <?php if ( $show_name ) : ?>
                                <h2 class="profile-name"><?php echo esc_html( $p_name ); ?></h2>
                            <?php endif; ?>
                            <?php if ( $show_role && ! empty( $p_role ) ) : ?>
                                <p class="profile-role-title"><?php echo esc_html( $p_role ); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if ( $show_email && ! empty( $p_email ) ) : ?>
                        <!-- Email Box with Click Action -->
                        <div class="profile-email-wrap">
                            <a href="mailto:<?php echo esc_attr( $p_email ); ?>" class="profile-email-link" title="<?php esc_attr_e( 'Send Email', 'tekra-dashhub' ); ?>">
                                <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                                <span id="email-text"><?php echo esc_html( $p_email ); ?></span>
                            </a>
                        </div>
                        <?php endif; ?>

                        <?php if ( $show_bio && ! empty( $p_bio ) ) : ?>
                        <div class="profile-bio">
                            <?php echo nl2br( esc_html( $p_bio ) ); ?>
                        </div>
                        <?php endif; ?>

                        <?php if ( ( $show_location && ! empty( $p_location ) ) || ( $show_joined && ! empty( $p_join ) ) ) : ?>
                        <!-- Metadata -->
                        <div class="profile-meta" style="flex-direction:column; gap:8px;">
                            <?php if ( $show_location && ! empty( $p_location ) ) : ?>
                            <div style="display:flex;align-items:center;gap:0.5rem;">
                                <svg class="icon-md" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                <span><?php echo esc_html( $p_location ); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ( $show_joined && ! empty( $p_join ) ) : ?>
                            <div style="display:flex;align-items:center;gap:0.5rem;">
                                <svg class="icon-md" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/></svg>
                                <span><?php echo esc_html( $p_join ); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </aside>
            <?php endif; ?>

            <main class="main-col">
            
                <!-- Main Title Header (shown on "All" tab only, hidden on Forms/Bookings tabs) -->
                <?php if ( '' !== trim( (string) $hub_main_title ) || '' !== trim( (string) $hub_subtitle ) ) : ?>
                <div class="main-header" id="tdh-main-header" style="margin-bottom: 0.5rem; text-align: center;">
                    <?php if ( '' !== trim( (string) $hub_main_title ) ) : ?>
                    <h1 class="main-title"><?php echo esc_html( $hub_main_title ); ?></h1>
                    <?php endif; ?>
                    <?php if ( '' !== trim( (string) $hub_subtitle ) ) : ?>
                    <p class="main-subtitle"><?php echo esc_html( $hub_subtitle ); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- SECTION 1: Form System Information -->
                <section class="content-card" id="section-forms">
                    
                    <!-- Form Header -->
                    <div class="card-header">
                        <div>
                            <?php if ( '' !== trim( (string) $form_section_title ) ) : ?>
                            <h2 class="card-header-title"><?php echo esc_html( $form_section_title ); ?></h2>
                            <?php endif; ?>
                            <?php if ( '' !== trim( (string) $form_section_desc ) ) : ?>
                            <p class="card-header-desc"><?php echo esc_html( $form_section_desc ); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="card-header-actions">
                            <span class="info-pill">
                                <svg class="icon-sm" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M8 13h8"/><path d="M8 17h8"/><path d="M12 9v12"/></svg> 
                                <span id="header-forms-count">0 of 0 forms</span>
                            </span>
                            <button class="action-primary-btn" id="btn-view-all-forms" style="display: none;" onclick="document.getElementById('tab-forms').click()">
                                <?php esc_html_e( 'View All Forms', 'tekra-dashhub' ); ?>
                                <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Search Bar -->
                    <div class="search-box">
                        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="text" id="form-search" placeholder="<?php esc_attr_e( 'Search forms by name, creator, or date...', 'tekra-dashhub' ); ?>" class="search-input">
                    </div>

                    <!-- Data Table -->
                    <div class="table-responsive custom-scrollbar">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Form Name', 'tekra-dashhub' ); ?></th>
                                    <th><?php esc_html_e( 'Created By', 'tekra-dashhub' ); ?></th>
                                    <th><?php esc_html_e( 'Created Date', 'tekra-dashhub' ); ?></th>
                                    <th class="text-center-cell"><?php esc_html_e( 'Total Entries', 'tekra-dashhub' ); ?></th>
                                    <th class="text-right-cell"><?php esc_html_e( 'Action', 'tekra-dashhub' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="forms-table-body">
                                <tr>
                                    <td colspan="5" class="text-center-cell" style="padding: 2rem;">
                                        <?php esc_html_e( 'Loading form data...', 'tekra-dashhub' ); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer -->
                    <div class="card-footer" style="justify-content: flex-end;">
                        <span id="footer-forms-count">Showing 0 records</span>
                    </div>

                </section>

                <!-- SECTION 2: Booking System Information -->
                <section class="content-card" id="section-bookings">
                    
                    <!-- Header -->
                    <div class="card-header">
                        <div>
                            <?php if ( '' !== trim( (string) $booking_section_title ) ) : ?>
                            <h2 class="card-header-title"><?php echo esc_html( $booking_section_title ); ?></h2>
                            <?php endif; ?>
                            <?php if ( '' !== trim( (string) $booking_section_desc ) ) : ?>
                            <p class="card-header-desc"><?php echo esc_html( $booking_section_desc ); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="card-header-actions">
                            <span class="info-pill info-pill-teal">
                                <svg class="icon-sm" style="color: var(--teal-600);" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg> 
                                <span id="header-bookings-count"><?php esc_html_e( '0 of 0 schedules', 'tekra-dashhub' ); ?></span>
                            </span>
                            <button class="action-primary-btn" id="btn-view-all-bookings" style="display: none;" onclick="document.getElementById('tab-bookings').click()">
                                <?php esc_html_e( 'View All Bookings', 'tekra-dashhub' ); ?>
                                <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Search Input -->
                    <div class="search-box">
                        <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <input type="text" id="booking-search" placeholder="<?php esc_attr_e( 'Search bookings by name, host, or date...', 'tekra-dashhub' ); ?>" class="search-input search-input-teal">
                    </div>

                    <!-- Table Data -->
                    <div class="table-responsive custom-scrollbar">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e( 'Booking Name', 'tekra-dashhub' ); ?></th>
                                    <th><?php esc_html_e( 'Created By', 'tekra-dashhub' ); ?></th>
                                    <th><?php esc_html_e( 'Created Date', 'tekra-dashhub' ); ?></th>
                                    <th class="text-center-cell"><?php esc_html_e( 'Total Bookings', 'tekra-dashhub' ); ?></th>
                                    <th class="text-right-cell"><?php esc_html_e( 'Action', 'tekra-dashhub' ); ?></th>
                                </tr>
                            </thead>
                            <tbody id="bookings-table-body">
                                <tr>
                                    <td colspan="5" class="text-center-cell" style="padding: 2rem;">
                                        <?php esc_html_e( 'Loading booking data...', 'tekra-dashhub' ); ?>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Footer -->
                    <div class="card-footer" style="justify-content: flex-end;">
                        <span id="footer-bookings-count">Showing 0 records</span>
                    </div>

                </section>

            </main>
        </div>

    </div>

<?php if ( $show_personnel_profile ) : ?>
<!-- Mobile & Tablet Personnel Profile Off-Canvas Left Drawer -->
<div class="tdh-modal-backdrop" id="tdh-profile-modal">
    <div class="tdh-modal-dialog">
        <div class="tdh-modal-header">
            <h3 class="tdh-modal-title"><?php esc_html_e( 'Personnel Profile', 'tekra-dashhub' ); ?></h3>
            <button type="button" class="tdh-modal-close-btn" id="tdh-profile-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tekra-dashhub' ); ?>">✕</button>
        </div>
        <div class="tdh-modal-body">
            <?php if ( $show_avatar ) : ?>
            <div class="avatar-container" style="margin-top: 0.5rem; margin-bottom: 1rem;">
                <div class="avatar-wrapper" style="width: 5.5rem; height: 5.5rem; margin: 0 auto;">
                    <?php if ( $avatar_url && strpos( $avatar_url, 'gravatar.com' ) === false ) : ?>
                        <img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $p_name ); ?>" style="width:100%;height:100%;object-fit:cover;" />
                    <?php else : ?>
                        <svg class="icon-lg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="profile-details" style="text-align: center;">
                <?php if ( $show_name || ( $show_role && ! empty( $p_role ) ) ) : ?>
                <div>
                    <?php if ( $show_name ) : ?>
                        <h2 class="profile-name" style="font-size: 1.25rem; font-weight: 700; color: var(--slate-900);"><?php echo esc_html( $p_name ); ?></h2>
                    <?php endif; ?>
                    <?php if ( $show_role && ! empty( $p_role ) ) : ?>
                        <p class="profile-role-title" style="font-size: 0.8125rem; font-weight: 600; color: var(--indigo-600); margin-top: 2px;"><?php echo esc_html( $p_role ); ?></p>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ( $show_email && ! empty( $p_email ) ) : ?>
                <div class="profile-email-wrap" style="margin-top: 1rem;">
                    <a href="mailto:<?php echo esc_attr( $p_email ); ?>" class="profile-email-link" title="<?php esc_attr_e( 'Send Email', 'tekra-dashhub' ); ?>">
                        <svg class="icon-sm" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                        <span><?php echo esc_html( $p_email ); ?></span>
                    </a>
                </div>
                <?php endif; ?>

                <?php if ( ( $show_location && ! empty( $p_location ) ) || ( $show_joined && ! empty( $p_join ) ) ) : ?>
                <div class="profile-meta" style="flex-direction:column; gap:8px; margin-top: 1rem; align-items: flex-start; background: var(--slate-50); padding: 0.75rem 1rem; border-radius: 0.5rem;">
                    <?php if ( $show_location && ! empty( $p_location ) ) : ?>
                    <div style="display:flex;align-items:center;gap:0.5rem; font-size: 0.8125rem; color: var(--slate-600);">
                        <svg class="icon-md" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span><?php echo esc_html( $p_location ); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ( $show_joined && ! empty( $p_join ) ) : ?>
                    <div style="display:flex;align-items:center;gap:0.5rem; font-size: 0.8125rem; color: var(--slate-600);">
                        <svg class="icon-md" style="color: var(--slate-400);" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/></svg>
                        <span><?php echo esc_html( $p_join ); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ( $show_bio && ! empty( $p_bio ) ) : ?>
                <div class="profile-bio" style="margin-top: 1rem; text-align: left;">
                    <?php echo nl2br( esc_html( $p_bio ) ); ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php
} );
