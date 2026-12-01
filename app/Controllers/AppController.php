<?php
namespace TekraDashHub\App\Controllers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles the virtual app template hijacking and rendering
 */
class AppController {

	public static function register() {
		add_filter( 'template_include', array( __CLASS__, 'loadAppTemplate' ) );
	}

	public static function loadAppTemplate( $template ) {
		if ( get_query_var( 'tekra_dashhub_app_route' ) ) {
			
			// 1. Strict Security Check: show branded Restricted Access screen instead of redirecting to wp-login.php
			if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
				nocache_headers();
				status_header( 403 );
				add_action( 'tekra_dashhub_app_head', array( __CLASS__, 'enqueueRestrictedStyles' ) );

				$restricted_template = plugin_dir_path( dirname( __DIR__ ) ) . 'templates/restricted-access.php';
				if ( file_exists( $restricted_template ) ) {
					return $restricted_template;
				}

				wp_die(
					esc_html__( 'This operations hub is restricted to logged-in administrators and authorized users.', 'tekra-dashhub' ),
					esc_html__( 'Restricted Portal Access', 'tekra-dashhub' ),
					array( 'response' => 403 )
				);
			}

			// 2. Enqueue App Assets
			add_action( 'tekra_dashhub_app_head', array( __CLASS__, 'enqueueAppStyles' ) );
			add_action( 'tekra_dashhub_app_footer', array( __CLASS__, 'enqueueAppScripts' ) );

			// 3. Load the Blank Canvas Template
			$app_template = plugin_dir_path( dirname( __DIR__ ) ) . 'templates/app-canvas.php';
			if ( file_exists( $app_template ) ) {
				return $app_template;
			}
		}
		
		return $template;
	}

	public static function enqueueAppStyles() {
		$settings             = get_option( 'tekra_dashhub_settings', array() );
		$primary_color        = isset( $settings['primary_color'] ) ? sanitize_hex_color( $settings['primary_color'] ) : '#4f46e5';
		$header_bg_color      = isset( $settings['header_bg_color'] ) ? sanitize_hex_color( $settings['header_bg_color'] ) : '#ffffff';
		$header_text_color    = isset( $settings['header_text_color'] ) ? sanitize_hex_color( $settings['header_text_color'] ) : '#1e293b';
		$sidebar_active_bg    = isset( $settings['sidebar_active_bg'] ) ? sanitize_hex_color( $settings['sidebar_active_bg'] ) : '#0f172a';
		$sidebar_active_color = isset( $settings['sidebar_active_color'] ) ? sanitize_hex_color( $settings['sidebar_active_color'] ) : '#ffffff';
		$logo_height          = isset( $settings['logo_height'] ) ? absint( $settings['logo_height'] ) : 34;

		wp_enqueue_style(
			'tekra-dashhub-app-css',
			TEKRA_DASHHUB_URL . 'assets/css/app.css',
			array(),
			filemtime( TEKRA_DASHHUB_PATH . 'assets/css/app.css' )
		);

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
		wp_add_inline_style( 'tekra-dashhub-app-css', $inline_css );
		wp_print_styles( 'tekra-dashhub-app-css' );
	}

	public static function enqueueAppScripts() {
		wp_enqueue_script(
			'tekra-dashhub-app-js',
			TEKRA_DASHHUB_URL . 'assets/js/app.js',
			array(),
			filemtime( TEKRA_DASHHUB_PATH . 'assets/js/app.js' ),
			true
		);

		wp_localize_script(
			'tekra-dashhub-app-js',
			'tekraDashhubConfig',
			array(
				'apiUrl' => esc_url_raw( rest_url( 'tekra-dashhub/v1/' ) ),
				'nonce'  => wp_create_nonce( 'wp_rest' ),
			)
		);
		wp_print_scripts( 'tekra-dashhub-app-js' );
	}

	/**
	 * Build restricted access CSS string from saved settings.
	 *
	 * @return string
	 */
	public static function getRestrictedCss() {
		$settings             = get_option( 'tekra_dashhub_settings', array() );
		$bg_color             = ! empty( $settings['restricted_bg_color'] ) ? sanitize_hex_color( $settings['restricted_bg_color'] ) : '#f8fafc';
		$card_bg              = ! empty( $settings['restricted_card_bg'] ) ? sanitize_hex_color( $settings['restricted_card_bg'] ) : '#ffffff';
		$text_color           = ! empty( $settings['restricted_text_color'] ) ? sanitize_hex_color( $settings['restricted_text_color'] ) : '#0f172a';
		$login_btn_bg         = ! empty( $settings['restricted_btn_color'] ) ? sanitize_hex_color( $settings['restricted_btn_color'] ) : '#4f46e5';
		$login_btn_text_color = ! empty( $settings['restricted_login_btn_text_color'] ) ? sanitize_hex_color( $settings['restricted_login_btn_text_color'] ) : '#ffffff';
		$home_btn_bg          = ! empty( $settings['restricted_home_btn_bg'] ) ? sanitize_hex_color( $settings['restricted_home_btn_bg'] ) : '#ffffff';
		$home_btn_text_color  = ! empty( $settings['restricted_home_btn_text_color'] ) ? sanitize_hex_color( $settings['restricted_home_btn_text_color'] ) : '#0f172a';
		$icon_color           = ! empty( $settings['restricted_icon_color'] ) ? sanitize_hex_color( $settings['restricted_icon_color'] ) : '#4f46e5';
		$icon_bg              = ! empty( $settings['restricted_icon_bg'] ) ? sanitize_hex_color( $settings['restricted_icon_bg'] ) : '#eef2ff';

		return sprintf(
			'.tdh-restricted-page{min-height:100vh;margin:0;display:flex;align-items:center;justify-content:center;padding:24px;background-color:%1$s;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;box-sizing:border-box;}' .
			'.tdh-restricted-card{width:100%%;max-width:460px;background-color:%2$s;color:%3$s;border:1px solid rgba(148,163,184,0.28);border-radius:16px;padding:36px 32px;text-align:center;box-shadow:0 10px 30px rgba(15,23,42,0.08);box-sizing:border-box;margin:24px auto;}' .
			'.tdh-restricted-icon{width:56px;height:56px;margin:0 auto 18px;border-radius:14px;background-color:%8$s;color:%9$s;display:flex;align-items:center;justify-content:center;}' .
			'.tdh-restricted-title{margin:0 0 10px;font-size:22px;font-weight:700;line-height:1.3;color:%3$s;}' .
			'.tdh-restricted-msg{margin:0 0 24px;font-size:15px;line-height:1.6;opacity:0.8;color:%3$s;}' .
			'.tdh-restricted-actions{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap;}' .
			'.tdh-restricted-btn-primary{display:inline-flex;align-items:center;justify-content:center;padding:10px 20px;border-radius:8px;background-color:%4$s;color:%5$s;font-size:14px;font-weight:600;text-decoration:none;transition:opacity 0.2s;}' .
			'.tdh-restricted-btn-primary:hover{opacity:0.9;color:%5$s;}' .
			'.tdh-restricted-btn-secondary{display:inline-flex;align-items:center;justify-content:center;padding:10px 18px;border-radius:8px;border:1px solid rgba(148,163,184,0.45);background-color:%6$s;color:%7$s;font-size:14px;font-weight:600;text-decoration:none;transition:opacity 0.2s;}' .
			'.tdh-restricted-btn-secondary:hover{opacity:0.85;color:%7$s;}',
			$bg_color ? $bg_color : '#f8fafc',
			$card_bg ? $card_bg : '#ffffff',
			$text_color ? $text_color : '#0f172a',
			$login_btn_bg ? $login_btn_bg : '#4f46e5',
			$login_btn_text_color ? $login_btn_text_color : '#ffffff',
			$home_btn_bg ? $home_btn_bg : '#ffffff',
			$home_btn_text_color ? $home_btn_text_color : '#0f172a',
			$icon_bg ? $icon_bg : '#eef2ff',
			$icon_color ? $icon_color : '#4f46e5'
		);
	}

	/**
	 * Build restricted access card HTML (shared by standalone portal & shortcode).
	 *
	 * @param string $redirect_url URL to redirect back to after login.
	 * @return string
	 */
	public static function getRestrictedCardHtml( $redirect_url = '' ) {
		$settings       = get_option( 'tekra_dashhub_settings', array() );
		$title          = isset( $settings['restricted_title'] ) ? $settings['restricted_title'] : __( 'Restricted Portal Access', 'tekra-dashhub' );
		$message        = isset( $settings['restricted_message'] ) ? $settings['restricted_message'] : __( 'This operations hub is restricted to logged-in administrators and authorized users.', 'tekra-dashhub' );
		$show_login_btn = isset( $settings['restricted_show_login_btn'] ) ? (bool) $settings['restricted_show_login_btn'] : true;
		$login_btn_text = ! empty( $settings['restricted_login_btn_text'] ) ? $settings['restricted_login_btn_text'] : __( 'Log In', 'tekra-dashhub' );
		$login_target   = ! empty( $redirect_url ) ? $redirect_url : \TekraDashHub\App\App::getPortalUrl();
		$login_btn_url  = ! empty( $settings['restricted_login_btn_url'] ) ? $settings['restricted_login_btn_url'] : wp_login_url( $login_target );
		$show_home_btn  = isset( $settings['restricted_show_home_btn'] ) ? (bool) $settings['restricted_show_home_btn'] : true;
		$home_btn_text  = ! empty( $settings['restricted_home_btn_text'] ) ? $settings['restricted_home_btn_text'] : __( 'Back to Home', 'tekra-dashhub' );
		$home_btn_url   = ! empty( $settings['restricted_home_btn_url'] ) ? $settings['restricted_home_btn_url'] : home_url( '/' );
		$show_icon      = isset( $settings['restricted_show_icon'] ) ? (bool) $settings['restricted_show_icon'] : true;

		ob_start();
		?>
		<div class="tdh-restricted-card">
			<?php if ( $show_icon ) : ?>
			<div class="tdh-restricted-icon">
				<svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
			</div>
			<?php endif; ?>
			<?php if ( '' !== trim( (string) $title ) ) : ?>
			<h1 class="tdh-restricted-title"><?php echo esc_html( $title ); ?></h1>
			<?php endif; ?>
			<?php if ( '' !== trim( (string) $message ) ) : ?>
			<p class="tdh-restricted-msg"><?php echo nl2br( esc_html( $message ) ); ?></p>
			<?php endif; ?>
			<?php if ( ( $show_login_btn && ! is_user_logged_in() ) || $show_home_btn ) : ?>
			<div class="tdh-restricted-actions">
				<?php if ( $show_login_btn && ! is_user_logged_in() ) : ?>
					<a href="<?php echo esc_url( $login_btn_url ); ?>" class="tdh-restricted-btn-primary"><?php echo esc_html( $login_btn_text ); ?></a>
				<?php endif; ?>
				<?php if ( $show_home_btn ) : ?>
					<a href="<?php echo esc_url( $home_btn_url ); ?>" class="tdh-restricted-btn-secondary"><?php echo esc_html( $home_btn_text ); ?></a>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Enqueue styles for the standalone Restricted Access page.
	 */
	public static function enqueueRestrictedStyles() {
		wp_register_style( 'tekra-dashhub-restricted-css', false, array(), TEKRA_DASHHUB_VERSION );
		wp_enqueue_style( 'tekra-dashhub-restricted-css' );
		wp_add_inline_style( 'tekra-dashhub-restricted-css', self::getRestrictedCss() );
		wp_print_styles( 'tekra-dashhub-restricted-css' );
	}
}
