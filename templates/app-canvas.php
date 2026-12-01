<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<!DOCTYPE html>
<html lang="<?php bloginfo( 'language' ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php bloginfo( 'name' ); ?> - <?php esc_html_e( 'DashHub', 'tekra-dashhub' ); ?></title>
	<?php 
	// Provide a hook for enqueueing app-specific styles and scripts in the head
	do_action( 'tekra_dashhub_app_head' ); 
	?>
</head>
<body class="custom-scrollbar">

	<div id="tdh-app-root">
		<?php 
		$tekra_dashhub_ui_template = plugin_dir_path( __FILE__ ) . 'app-ui.php';
		if ( file_exists( $tekra_dashhub_ui_template ) ) {
			include $tekra_dashhub_ui_template;
		} else {
			echo '<p>' . esc_html__( 'UI Template missing.', 'tekra-dashhub' ) . '</p>';
		}
		?>
	</div>

	<?php 
	// Provide a hook for enqueueing app-specific scripts in the footer
	do_action( 'tekra_dashhub_app_footer' ); 
	?>
</body>
</html>
