<?php
/**
 * PSR-4 Class Autoloader for Tekra DashHub
 *
 * @package TekraDashHub
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register( function ( $class ) {
	$prefix   = 'TekraDashHub\\App\\';
	$base_dir = TEKRA_DASHHUB_PATH . 'app/';

	$len = strlen( $prefix );
	if ( strncmp( $prefix, $class, $len ) !== 0 ) {
		return;
	}

	$relative_class = substr( $class, $len );
	$file           = $base_dir . str_replace( '\\', '/', $relative_class ) . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );
