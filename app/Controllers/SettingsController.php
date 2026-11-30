<?php
namespace TekraDashHub\App\Controllers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * REST API & Option Settings Controller
 */
class SettingsController {

	/**
	 * Namespace for REST API
	 *
	 * @var string
	 */
	private $namespace = 'tekra-dashhub/v1';

	/**
	 * Register REST Routes
	 */
	public function registerRoutes() {
		register_rest_route(
			$this->namespace,
			'/settings',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'getSettings' ),
					'permission_callback' => array( $this, 'checkReadPermissions' ),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'updateSettings' ),
					'permission_callback' => array( $this, 'checkAdminPermissions' ),
				),
			)
		);
	}

	/**
	 * Permission check for reading plugin settings
	 *
	 * @param \WP_REST_Request $request
	 * @return bool|\WP_Error
	 */
	public function checkReadPermissions( $request ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to view settings.', 'tekra-dashhub' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Permission check for Admin operations
	 *
	 * @param \WP_REST_Request $request
	 * @return bool|\WP_Error
	 */
	public function checkAdminPermissions( $request ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have administrative permissions to modify settings.', 'tekra-dashhub' ),
				array( 'status' => 403 )
			);
		}
		return true;
	}

	/**
	 * Get Current Plugin Settings
	 *
	 * @return \WP_REST_Response
	 */
	public function getSettings() {
		$settings = get_option( 'tekra_dashhub_settings', array() );
		return rest_ensure_response( array(
			'success'  => true,
			'settings' => $settings,
		) );
	}

	/**
	 * Update Plugin Settings
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function updateSettings( $request ) {
		$params   = $request->get_json_params();
		$current  = get_option( 'tekra_dashhub_settings', array() );
		$updated  = array_merge( $current, array() );

		if ( isset( $params['active_form_provider'] ) ) {
			$form_provider = sanitize_text_field( $params['active_form_provider'] );
			$allowed_forms = array( '', 'fluent_form', 'gravity_forms', 'ninja_forms', 'formidable_forms' );
			if ( in_array( $form_provider, $allowed_forms, true ) ) {
				$updated['active_form_provider'] = $form_provider;
			}
		}

		if ( isset( $params['active_booking_provider'] ) ) {
			$booking_provider = sanitize_text_field( $params['active_booking_provider'] );
			$allowed_bookings = array( '', 'fluent_booking', 'bookly' );
			if ( in_array( $booking_provider, $allowed_bookings, true ) ) {
				$updated['active_booking_provider'] = $booking_provider;
			}
		}

		// Appearance & Profile Fields
		if ( isset( $params['hub_main_title'] ) ) {
			$updated['hub_main_title'] = sanitize_text_field( $params['hub_main_title'] );
		}
		if ( isset( $params['hub_subtitle'] ) ) {
			$updated['hub_subtitle'] = sanitize_text_field( $params['hub_subtitle'] );
		}
		if ( isset( $params['form_section_title'] ) ) {
			$updated['form_section_title'] = sanitize_text_field( $params['form_section_title'] );
		}
		if ( isset( $params['form_section_desc'] ) ) {
			$updated['form_section_desc'] = sanitize_text_field( $params['form_section_desc'] );
		}
		if ( isset( $params['booking_section_title'] ) ) {
			$updated['booking_section_title'] = sanitize_text_field( $params['booking_section_title'] );
		}
		if ( isset( $params['booking_section_desc'] ) ) {
			$updated['booking_section_desc'] = sanitize_text_field( $params['booking_section_desc'] );
		}

		// Personnel Profile Fallback Overrides
		if ( isset( $params['personnel_name'] ) ) {
			$updated['personnel_name'] = sanitize_text_field( $params['personnel_name'] );
		}
		if ( isset( $params['personnel_role'] ) ) {
			$updated['personnel_role'] = sanitize_text_field( $params['personnel_role'] );
		}
		if ( isset( $params['personnel_email'] ) ) {
			$updated['personnel_email'] = sanitize_email( $params['personnel_email'] );
		}
		if ( isset( $params['personnel_location'] ) ) {
			$updated['personnel_location'] = sanitize_text_field( $params['personnel_location'] );
		}
		if ( isset( $params['personnel_joined'] ) ) {
			$updated['personnel_joined'] = sanitize_text_field( $params['personnel_joined'] );
		}
		if ( isset( $params['personnel_bio'] ) ) {
			$updated['personnel_bio'] = sanitize_textarea_field( $params['personnel_bio'] );
		}
		if ( isset( $params['personnel_badge_text'] ) ) {
			$updated['personnel_badge_text'] = sanitize_text_field( $params['personnel_badge_text'] );
		}
		if ( isset( $params['personnel_avatar_url'] ) ) {
			$updated['personnel_avatar_url'] = esc_url_raw( $params['personnel_avatar_url'] );
		}

		// Master Personnel Profile Visibility
		if ( isset( $params['show_personnel_profile'] ) ) {
			$updated['show_personnel_profile'] = (bool) $params['show_personnel_profile'];
		}

		// Dynamic vs Manual Profile Settings
		if ( isset( $params['dynamic_name'] ) ) {
			$updated['dynamic_name'] = (bool) $params['dynamic_name'];
		}
		if ( isset( $params['dynamic_role'] ) ) {
			$updated['dynamic_role'] = (bool) $params['dynamic_role'];
		}
		if ( isset( $params['dynamic_email'] ) ) {
			$updated['dynamic_email'] = (bool) $params['dynamic_email'];
		}
		if ( isset( $params['dynamic_avatar'] ) ) {
			$updated['dynamic_avatar'] = (bool) $params['dynamic_avatar'];
		}
		if ( isset( $params['dynamic_location'] ) ) {
			$updated['dynamic_location'] = (bool) $params['dynamic_location'];
		}
		if ( isset( $params['dynamic_joined'] ) ) {
			$updated['dynamic_joined'] = (bool) $params['dynamic_joined'];
		}
		if ( isset( $params['dynamic_bio'] ) ) {
			$updated['dynamic_bio'] = (bool) $params['dynamic_bio'];
		}

		// Field Visibility / Display Settings (Show vs Hide)
		if ( isset( $params['show_avatar'] ) ) {
			$updated['show_avatar'] = (bool) $params['show_avatar'];
		}
		if ( isset( $params['show_name'] ) ) {
			$updated['show_name'] = (bool) $params['show_name'];
		}
		if ( isset( $params['show_role'] ) ) {
			$updated['show_role'] = (bool) $params['show_role'];
		}
		if ( isset( $params['show_email'] ) ) {
			$updated['show_email'] = (bool) $params['show_email'];
		}
		if ( isset( $params['show_location'] ) ) {
			$updated['show_location'] = (bool) $params['show_location'];
		}
		if ( isset( $params['show_joined'] ) ) {
			$updated['show_joined'] = (bool) $params['show_joined'];
		}
		if ( isset( $params['show_bio'] ) ) {
			$updated['show_bio'] = (bool) $params['show_bio'];
		}

		if ( isset( $params['override_name'] ) ) {
			$updated['override_name'] = (bool) $params['override_name'];
		}
		if ( isset( $params['override_role'] ) ) {
			$updated['override_role'] = (bool) $params['override_role'];
		}
		if ( isset( $params['override_email'] ) ) {
			$updated['override_email'] = (bool) $params['override_email'];
		}
		if ( isset( $params['override_avatar'] ) ) {
			$updated['override_avatar'] = (bool) $params['override_avatar'];
		}
		if ( isset( $params['override_location'] ) ) {
			$updated['override_location'] = (bool) $params['override_location'];
		}
		if ( isset( $params['override_joined'] ) ) {
			$updated['override_joined'] = (bool) $params['override_joined'];
		}
		if ( isset( $params['override_bio'] ) ) {
			$updated['override_bio'] = (bool) $params['override_bio'];
		}

		if ( isset( $params['primary_color'] ) ) {
			$updated['primary_color'] = sanitize_hex_color( $params['primary_color'] );
		}
		if ( isset( $params['header_bg_color'] ) ) {
			$updated['header_bg_color'] = sanitize_hex_color( $params['header_bg_color'] );
		}
		if ( isset( $params['header_text_color'] ) ) {
			$updated['header_text_color'] = sanitize_hex_color( $params['header_text_color'] );
		}
		if ( isset( $params['sidebar_active_bg'] ) ) {
			$updated['sidebar_active_bg'] = sanitize_hex_color( $params['sidebar_active_bg'] );
		}
		if ( isset( $params['sidebar_active_color'] ) ) {
			$updated['sidebar_active_color'] = sanitize_hex_color( $params['sidebar_active_color'] );
		}
		if ( isset( $params['logo_height'] ) ) {
			$lh = absint( $params['logo_height'] );
			$updated['logo_height'] = ( $lh >= 16 && $lh <= 120 ) ? $lh : 34;
		}

		// Restricted Access Screen Settings
		if ( isset( $params['restricted_title'] ) ) {
			$updated['restricted_title'] = sanitize_text_field( $params['restricted_title'] );
		}
		if ( isset( $params['restricted_message'] ) ) {
			$updated['restricted_message'] = sanitize_textarea_field( $params['restricted_message'] );
		}
		if ( isset( $params['restricted_bg_color'] ) ) {
			$updated['restricted_bg_color'] = sanitize_hex_color( $params['restricted_bg_color'] );
		}
		if ( isset( $params['restricted_card_bg'] ) ) {
			$updated['restricted_card_bg'] = sanitize_hex_color( $params['restricted_card_bg'] );
		}
		if ( isset( $params['restricted_text_color'] ) ) {
			$updated['restricted_text_color'] = sanitize_hex_color( $params['restricted_text_color'] );
		}
		if ( isset( $params['restricted_btn_color'] ) ) {
			$updated['restricted_btn_color'] = sanitize_hex_color( $params['restricted_btn_color'] );
		}
		if ( isset( $params['restricted_login_btn_text_color'] ) ) {
			$updated['restricted_login_btn_text_color'] = sanitize_hex_color( $params['restricted_login_btn_text_color'] );
		}
		if ( isset( $params['restricted_home_btn_bg'] ) ) {
			$updated['restricted_home_btn_bg'] = sanitize_hex_color( $params['restricted_home_btn_bg'] );
		}
		if ( isset( $params['restricted_home_btn_text_color'] ) ) {
			$updated['restricted_home_btn_text_color'] = sanitize_hex_color( $params['restricted_home_btn_text_color'] );
		}
		if ( isset( $params['restricted_show_icon'] ) ) {
			$updated['restricted_show_icon'] = (bool) $params['restricted_show_icon'];
		}
		if ( isset( $params['restricted_icon_color'] ) ) {
			$updated['restricted_icon_color'] = sanitize_hex_color( $params['restricted_icon_color'] );
		}
		if ( isset( $params['restricted_icon_bg'] ) ) {
			$updated['restricted_icon_bg'] = sanitize_hex_color( $params['restricted_icon_bg'] );
		}
		if ( isset( $params['restricted_show_login_btn'] ) ) {
			$updated['restricted_show_login_btn'] = (bool) $params['restricted_show_login_btn'];
		}
		if ( isset( $params['restricted_login_btn_text'] ) ) {
			$updated['restricted_login_btn_text'] = sanitize_text_field( $params['restricted_login_btn_text'] );
		}
		if ( isset( $params['restricted_login_btn_url'] ) ) {
			$raw_login_url = trim( (string) $params['restricted_login_btn_url'] );
			$updated['restricted_login_btn_url'] = ! empty( $raw_login_url ) ? esc_url_raw( $raw_login_url ) : '';
		}
		if ( isset( $params['restricted_show_home_btn'] ) ) {
			$updated['restricted_show_home_btn'] = (bool) $params['restricted_show_home_btn'];
		}
		if ( isset( $params['restricted_home_btn_text'] ) ) {
			$updated['restricted_home_btn_text'] = sanitize_text_field( $params['restricted_home_btn_text'] );
		}
		if ( isset( $params['restricted_home_btn_url'] ) ) {
			$raw_home_url = trim( (string) $params['restricted_home_btn_url'] );
			$updated['restricted_home_btn_url'] = ! empty( $raw_home_url ) ? esc_url_raw( $raw_home_url ) : '';
		}

		$slug_changed = false;
		if ( isset( $params['app_slug'] ) ) {
			$new_slug = sanitize_title( $params['app_slug'] );
			if ( empty( $new_slug ) ) {
				$new_slug = 'tekra-dashhub'; // fallback default
			}

			$old_slug = isset( $current['app_slug'] ) ? sanitize_title( $current['app_slug'] ) : 'tekra-dashhub';
			if ( $old_slug !== $new_slug ) {
				$reserved_slugs = array(
					'wp-admin',
					'wp-login',
					'wp-content',
					'wp-includes',
					'wp-json',
					'feed',
					'rss',
					'rss2',
					'atom',
					'rdf',
					'comments',
					'embed',
					'search',
					'author',
					'category',
					'tag',
					'admin',
					'login',
					'dashboard',
					'xmlrpc',
				);
				if ( in_array( $new_slug, $reserved_slugs, true ) ) {
					return new \WP_Error(
						'invalid_portal_slug',
						__( 'This slug is reserved by WordPress and cannot be used as your portal URL. Please choose a different slug.', 'tekra-dashhub' ),
						array( 'status' => 400 )
					);
				}

				$existing_post = get_page_by_path( $new_slug, OBJECT, array( 'page', 'post' ) );
				if ( $existing_post ) {
					return new \WP_Error(
						'conflicting_portal_slug',
						__( 'A page or post with this slug already exists on your site. Please choose a different slug to avoid overwriting it.', 'tekra-dashhub' ),
						array( 'status' => 400 )
					);
				}

				$slug_changed = true;
			}
			$updated['app_slug'] = $new_slug;
		}

		update_option( 'tekra_dashhub_settings', $updated, true );
		if ( function_exists( 'wp_set_options_autoload' ) ) {
			wp_set_options_autoload( array( 'tekra_dashhub_settings' ), true );
		}

		// Flush rewrite rules safely when the slug changes
		if ( $slug_changed ) {
			\TekraDashHub\App\Hooks\AppRouter::flushRules();
		}

		// Clear Page Caches
		if ( has_action( 'litespeed_purge_all' ) ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party LiteSpeed Cache purge hook.
			do_action( 'litespeed_purge_all' );
		}
		
		// Clear WP Rocket
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}

		return rest_ensure_response( array(
			'success'    => true,
			'message'    => __( 'Settings saved successfully.', 'tekra-dashhub' ),
			'settings'   => $updated,
			'portal_url' => \TekraDashHub\App\App::getPortalUrl(),
		) );
	}
}
