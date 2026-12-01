<?php
namespace TekraDashHub\App\Hooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcode Handler for [tekra_dashhub]
 */
class Shortcodes {

	public static function register() {
		$instance = new self();
		add_shortcode( 'tekra_dashhub', array( $instance, 'renderShortcode' ) );
	}

	public function renderShortcode( $atts ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			wp_register_style( 'tekra-dashhub-restricted-css', false, array(), TEKRA_DASHHUB_VERSION );
			wp_enqueue_style( 'tekra-dashhub-restricted-css' );
			wp_add_inline_style( 'tekra-dashhub-restricted-css', \TekraDashHub\App\Controllers\AppController::getRestrictedCss() );
			return \TekraDashHub\App\Controllers\AppController::getRestrictedCardHtml( get_permalink() );
		}

		// Enqueue scripts & styles ONLY when shortcode is actively executed
		wp_enqueue_style(
			'tekra-dashhub-frontend-css',
			TEKRA_DASHHUB_URL . 'assets/css/frontend-style.css',
			array(),
			TEKRA_DASHHUB_VERSION
		);

		$settings             = get_option( 'tekra_dashhub_settings', array() );
		$primary_color        = isset( $settings['primary_color'] ) ? sanitize_hex_color( $settings['primary_color'] ) : '#4f46e5';
		$header_bg_color      = isset( $settings['header_bg_color'] ) ? sanitize_hex_color( $settings['header_bg_color'] ) : '#ffffff';
		$header_text_color    = isset( $settings['header_text_color'] ) ? sanitize_hex_color( $settings['header_text_color'] ) : '#1e293b';
		$sidebar_active_bg    = isset( $settings['sidebar_active_bg'] ) ? sanitize_hex_color( $settings['sidebar_active_bg'] ) : '#0f172a';
		$sidebar_active_color = isset( $settings['sidebar_active_color'] ) ? sanitize_hex_color( $settings['sidebar_active_color'] ) : '#ffffff';
		$logo_height          = isset( $settings['logo_height'] ) ? absint( $settings['logo_height'] ) : 34;

		$inline_css = sprintf(
			':root{--indigo-600:%1$s;--bg-header:%2$s;--header-text:%3$s;--sidebar-active-bg:%4$s;--sidebar-active-text:%5$s;--logo-height:%6$dpx;}' .
			'.header-bar{background-color:var(--bg-header)!important;}' .
			'.nav-label{color:var(--header-text)!important;}' .
			'.nav-tab.active-tab{background-color:var(--sidebar-active-bg)!important;color:var(--sidebar-active-text)!important;}' .
			'.header-logo-link img{max-height:var(--logo-height)!important;width:auto;object-fit:contain;}',
			$primary_color ? $primary_color : '#4f46e5',
			$header_bg_color ? $header_bg_color : '#ffffff',
			$header_text_color ? $header_text_color : '#1e293b',
			$sidebar_active_bg ? $sidebar_active_bg : '#0f172a',
			$sidebar_active_color ? $sidebar_active_color : '#ffffff',
			$logo_height ? $logo_height : 34
		);
		wp_add_inline_style( 'tekra-dashhub-frontend-css', $inline_css );

		// System font stack is used instead of external fonts (WordPress.org GDPR compliance).

		wp_enqueue_script(
			'tekra-dashhub-frontend-js',
			TEKRA_DASHHUB_URL . 'assets/js/frontend-script.js',
			array( 'jquery' ),
			TEKRA_DASHHUB_VERSION,
			true
		);

		wp_localize_script(
			'tekra-dashhub-frontend-js',
			'tekraDashhubFrontendData',
			array(
				'restUrl'  => esc_url_raw( rest_url( 'tekra-dashhub/v1' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'settings' => $settings,
			)
		);

		ob_start();
		include TEKRA_DASHHUB_PATH . 'templates/frontend-hub.php';
		return ob_get_clean();
	}
}
