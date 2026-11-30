<?php
namespace TekraDashHub\App\Controllers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use TekraDashHub\App\IntegrationProviders\BookingProviders\FluentBooking;
use TekraDashHub\App\IntegrationProviders\BookingProviders\Bookly;

/**
 * Booking Provider REST Controller
 */
class BookingController {

	private $namespace = 'tekra-dashhub/v1';

	public function registerRoutes() {
		register_rest_route(
			$this->namespace,
			'/bookings/schedules',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'getBookingSchedules' ),
				'permission_callback' => array( $this, 'checkPermissions' ),
			)
		);
	}

	/**
	 * Permission check for REST API
	 *
	 * @param \WP_REST_Request $request
	 * @return bool
	 */
	public function checkPermissions( $request ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to view booking schedules.', 'tekra-dashhub' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	public function getBookingSchedules() {
		$settings = get_option( 'tekra_dashhub_settings', array() );
		$active   = isset( $settings['active_booking_provider'] ) ? $settings['active_booking_provider'] : 'fluent_booking';

		$provider      = null;
		$provider_name = 'Booking Provider';
		$is_installed  = false;

		if ( 'fluent_booking' === $active ) {
			$provider      = new FluentBooking();
			$provider_name = $provider->getTitle();
			$is_installed  = $provider->isActive();
		} elseif ( 'bookly' === $active ) {
			$provider      = new Bookly();
			$provider_name = $provider->getTitle();
			$is_installed  = $provider->isActive();
		}

		if ( ! $provider || ! $is_installed ) {
			$items   = array();
			$stats   = array(
				'total_bookings' => 0,
				'shown_bookings' => 0,
				'system_version' => 'v2.4',
				'sync_state'     => 'Not Installed / Inactive',
			);
			/* translators: %s: Name of the selected booking plugin. */
			$message = sprintf( __( 'Selected booking plugin (%s) is not active on this site.', 'tekra-dashhub' ), $provider_name );
		} else {
			$items   = $provider->getItems();
			$stats   = $provider->getStats();
			$message = __( 'Synchronized successfully.', 'tekra-dashhub' );
		}

		return rest_ensure_response( array(
			'success'      => true,
			'provider'     => $provider_name,
			'is_installed' => $is_installed,
			'items'        => $items,
			'stats'        => $stats,
			'message'      => $message,
		) );
	}
}
