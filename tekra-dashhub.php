<?php
/**
 * Plugin Name:       Tekra DashHub
 * Plugin URI:        https://github.com/sumaiya-akter-emu/tekra-dashhub
 * Description:       An administrator portal that lists the forms and booking types from your form and booking plugins, with entry counts and quick links.
 * Version:           1.0.0
 * Author:            Sumaiya Akter
 * Author URI:        https://tekrawab.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tekra-dashhub
 * Domain Path:       /languages
 * Requires at least: 6.2
 * Requires PHP:      7.4
 */

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants
define( 'TEKRA_DASHHUB_VERSION', '1.0.0' );
define( 'TEKRA_DASHHUB_PATH', plugin_dir_path( __FILE__ ) );
define( 'TEKRA_DASHHUB_URL', plugin_dir_url( __FILE__ ) );

// Load Autoloader
require_once TEKRA_DASHHUB_PATH . 'boot/autoloader.php';

/**
 * Bootstrap Tekra DashHub
 */
function tekra_dashhub() {
	return \TekraDashHub\App\App::getInstance();
}

// Activation & Deactivation Hooks
register_activation_hook( __FILE__, array( '\TekraDashHub\App\App', 'onActivate' ) );
register_deactivation_hook( __FILE__, array( '\TekraDashHub\App\App', 'onDeactivate' ) );

// Initialize Plugin
add_action( 'plugins_loaded', function() {
	tekra_dashhub();
} );
