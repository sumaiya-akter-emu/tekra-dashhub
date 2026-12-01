<?php
namespace TekraDashHub\App\Hooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin Menu Handler
 */
class AdminMenu {

	public static function register() {
		$instance = new self();
		add_action( 'admin_menu', array( $instance, 'addMenuPage' ) );
		add_action( 'admin_enqueue_scripts', array( $instance, 'enqueueAssets' ) );
	}

	public function addMenuPage() {

		add_menu_page(
			__( 'Tekra DashHub', 'tekra-dashhub' ),
			__( 'Tekra DashHub', 'tekra-dashhub' ),
			'manage_options',
			'tekra-dashhub',
			array( $this, 'renderAdminPage' ),
			'dashicons-chart-pie',
			30
		);
	}

	public function enqueueAssets( $hook ) {
		if ( 'toplevel_page_tekra-dashhub' !== $hook ) {
			return;
		}

		wp_enqueue_media();

		wp_enqueue_style(
			'tekra-dashhub-admin-css',
			TEKRA_DASHHUB_URL . 'assets/css/admin-style.css',
			array(),
			filemtime( TEKRA_DASHHUB_PATH . 'assets/css/admin-style.css' )
		);

		wp_enqueue_script(
			'tekra-dashhub-admin-js',
			TEKRA_DASHHUB_URL . 'assets/js/admin-script.js',
			array( 'jquery' ),
			filemtime( TEKRA_DASHHUB_PATH . 'assets/js/admin-script.js' ),
			true
		);

		wp_localize_script(
			'tekra-dashhub-admin-js',
			'tekraDashhubAdminData',
			array(
				'restUrl'     => esc_url_raw( rest_url( 'tekra-dashhub/v1' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'settings'    => get_option( 'tekra_dashhub_settings', array() ),
				'portalUrl'   => esc_url_raw( \TekraDashHub\App\App::getPortalUrl() ),
				'homeUrl'     => esc_url_raw( trailingslashit( home_url() ) ),
				'defaultSlug' => 'tekra-dashhub',
			)
		);
	}

	public function renderAdminPage() {
		include TEKRA_DASHHUB_PATH . 'templates/admin-dashboard.php';
	}
}
