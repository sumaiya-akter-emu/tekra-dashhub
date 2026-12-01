<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

call_user_func( function() {
$settings         = get_option( 'tekra_dashhub_settings', array() );
$restricted_title = ( isset( $settings['restricted_title'] ) && '' !== trim( (string) $settings['restricted_title'] ) ) ? $settings['restricted_title'] : __( 'Restricted Portal Access', 'tekra-dashhub' );
?>
<!DOCTYPE html>
<html lang="<?php bloginfo( 'language' ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php bloginfo( 'name' ); ?> - <?php echo esc_html( $restricted_title ); ?></title>
	<?php do_action( 'tekra_dashhub_app_head' ); ?>
</head>
<body class="tdh-restricted-page">
	<?php echo \TekraDashHub\App\Controllers\AppController::getRestrictedCardHtml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside getRestrictedCardHtml() ?>
</body>
</html>
<?php
} );
