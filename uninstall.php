<?php
/**
 * Tekra DashHub Uninstall
 *
 * Fired when the plugin is uninstalled.
 *
 * @package TekraDashHub
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Delete options
delete_option( 'tekra_dashhub_settings' );
