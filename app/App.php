<?php
namespace TekraDashHub\App;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use TekraDashHub\App\Controllers\SettingsController;
use TekraDashHub\App\Controllers\FormProviderController;
use TekraDashHub\App\Controllers\BookingController;
use TekraDashHub\App\Controllers\AppController;
use TekraDashHub\App\Hooks\AdminMenu;
use TekraDashHub\App\Hooks\AppRouter;

/**
 * Core Service Container for Tekra DashHub
 */
final class App {

	/**
	 * Instance of App
	 *
	 * @var App|null
	 */
	private static $instance = null;

	/**
	 * Get Singleton Instance
	 *
	 * @return App
	 */
	public static function getInstance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Activation Hook Callback
	 */
	public static function onActivate() {
		$instance = self::getInstance();
		$instance->ensureDefaultOptions();
		AppRouter::flushRules();
	}

	/**
	 * Deactivation Hook Callback
	 */
	public static function onDeactivate() {
		remove_filter( 'rewrite_rules_array', array( '\TekraDashHub\App\Hooks\AppRouter', 'filterRewriteRules' ) );
		global $wp_rewrite;
		if ( is_object( $wp_rewrite ) && is_array( $wp_rewrite->extra_rules_top ) ) {
			foreach ( $wp_rewrite->extra_rules_top as $rule => $rewrite ) {
				if ( strpos( $rewrite, 'tekra_dashhub_app_route=1' ) !== false || strpos( $rewrite, 'tdh_app_route=1' ) !== false ) {
					unset( $wp_rewrite->extra_rules_top[ $rule ] );
				}
			}
		}
		flush_rewrite_rules( false );
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->boot();
	}

	/**
	 * Boot services & components
	 */
	private function boot() {
		// Initialize REST Controllers
		add_action( 'rest_api_init', array( $this, 'registerRestRoutes' ) );

		// Initialize Routing & App Controllers
		AppRouter::register();
		AppController::register();
		\TekraDashHub\App\Hooks\Shortcodes::register();

		// Initialize Hooks
		if ( is_admin() ) {
			AdminMenu::register();
		}

		// Set default options
		$this->ensureDefaultOptions();

		// Register integration provider lifecycle hooks (ensures cache invalidation works on admin actions)
		\TekraDashHub\App\IntegrationProviders\FormProviders\GravityForms::registerHooks();
		\TekraDashHub\App\IntegrationProviders\FormProviders\FluentForm::registerHooks();
		\TekraDashHub\App\IntegrationProviders\FormProviders\NinjaForms::registerHooks();
		\TekraDashHub\App\IntegrationProviders\FormProviders\FormidableForms::registerHooks();
		\TekraDashHub\App\IntegrationProviders\BookingProviders\FluentBooking::registerHooks();
		\TekraDashHub\App\IntegrationProviders\BookingProviders\Bookly::registerHooks();
	}

	/**
	 * Register REST API Endpoints
	 */
	public function registerRestRoutes() {
		( new SettingsController() )->registerRoutes();
		( new FormProviderController() )->registerRoutes();
		( new BookingController() )->registerRoutes();
	}

	/**
	 * Get the App Portal URL
	 *
	 * @return string
	 */
	public static function getPortalUrl() {
		$options = get_option( 'tekra_dashhub_settings', array() );
		$slug    = ( ! empty( $options['app_slug'] ) ) ? sanitize_title( $options['app_slug'] ) : 'tekra-dashhub';
		return home_url( '/' . $slug . '/' );
	}

	/**
	 * Ensure default plugin settings exist in wp_options
	 */
	private function ensureDefaultOptions() {
		$defaults = array(
			'app_slug'                => 'tekra-dashhub',
			'active_form_provider'    => 'fluent_form',
			'active_booking_provider' => 'fluent_booking',
			'hub_main_title'          => 'Operations & Submission Hub',
			'hub_subtitle'            => 'Live applicant logs paired with reviewer profile management.',
			'form_section_title'      => 'Form System Information',
			'form_section_desc'       => 'Registry of intake forms, creators, creation dates, and submission metrics.',
			'booking_section_title'   => 'Booking System Information',
			'booking_section_desc'    => 'Registry of appointment schedules, hosts, created dates, and reservation counts.',
			'personnel_name'          => '',
			'personnel_role'          => 'Operations Specialist',
			'personnel_email'         => '',
			'personnel_verified'      => true,
			'personnel_badge_text'    => 'Verified Lead',
			'personnel_location'      => '',
			'personnel_joined'        => '',
			'personnel_avatar_url'    => '',
			'dynamic_name'            => true,
			'dynamic_role'            => false,    // WP roles like 'Administrator' look awkward, default to manual role
			'dynamic_email'           => true,
			'dynamic_avatar'          => true,
			'dynamic_location'        => false,    // WP has no native location, default to manual location
			'dynamic_joined'          => true,
			'show_avatar'             => true,
			'show_name'               => true,
			'show_role'               => true,
			'show_email'              => true,
			'show_location'           => true,
			'show_joined'             => true,

			'override_name'           => false,
			'override_role'           => true,
			'override_email'          => false,
			'override_avatar'         => false,
			'override_location'       => true,
			'override_joined'         => false,
			'logo_height'             => 34,
			'restricted_title'        => 'Restricted Portal Access',
			'restricted_message'      => 'This operations hub is restricted to logged-in administrators and authorized users.',
			'restricted_bg_color'     => '#f8fafc',
			'restricted_card_bg'      => '#ffffff',
			'restricted_text_color'   => '#0f172a',
			'restricted_btn_color'           => '#4f46e5',
			'restricted_login_btn_text_color'=> '#ffffff',
			'restricted_home_btn_bg'         => '#ffffff',
			'restricted_home_btn_text_color' => '#0f172a',
			'restricted_show_icon'           => true,
			'restricted_icon_color'          => '#4f46e5',
			'restricted_icon_bg'             => '#eef2ff',
			'restricted_show_login_btn'      => true,
			'restricted_login_btn_text' => 'Log In',
			'restricted_login_btn_url'  => '',
			'restricted_show_home_btn'  => true,
			'restricted_home_btn_text'  => 'Back to Home',
			'restricted_home_btn_url'   => '',
		);

		if ( false === get_option( 'tekra_dashhub_settings' ) ) {
			update_option( 'tekra_dashhub_settings', $defaults, true );
		} elseif ( function_exists( 'wp_set_options_autoload' ) ) {
			wp_set_options_autoload( array( 'tekra_dashhub_settings' ), true );
		}
	}
}
