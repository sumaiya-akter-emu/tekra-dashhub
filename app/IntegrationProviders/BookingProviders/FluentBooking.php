<?php
namespace TekraDashHub\App\IntegrationProviders\BookingProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only live queries against FluentBooking tables; intentionally uncached.

use TekraDashHub\App\IntegrationProviders\AbstractProvider;

/**
 * Fluent Booking Integration Driver
 */
class FluentBooking extends AbstractProvider {

	const TRANSIENT_KEY = 'tekra_dashhub_fluentbooking_items';

	public function __construct() {
		$this->key   = 'fluent_booking';
		$this->title = 'Fluent Booking Provider';
		$this->type  = 'booking';
	}

	/**
	 * Register Cache Invalidation Hooks
	 */
	public static function registerHooks() {
		add_action( 'fluent_booking/booking_created', array( __CLASS__, 'clearCache' ) );
		add_action( 'fluent_booking/booking_status_changed', array( __CLASS__, 'clearCache' ) );
		add_action( 'fluent_booking/calendar_event_created', array( __CLASS__, 'clearCache' ) );
		add_action( 'fluent_booking/calendar_event_deleted', array( __CLASS__, 'clearCache' ) );
	}

	/**
	 * Clear Transient Cache
	 */
	public static function clearCache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	public function isActive() {
		global $wpdb;
		$events_table = $wpdb->prefix . 'fcal_calendar_events';
		$has_table    = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $events_table ) ) ) === strtolower( (string) $events_table ) );

		return $has_table || defined( 'FLUENT_BOOKING_VERSION' ) || class_exists( 'FluentBooking\App\Services\BookingService' );
	}

	public function getItems() {
		if ( ! $this->isActive() ) {
			return array();
		}

		global $wpdb;
		$events_table   = $wpdb->prefix . 'fcal_calendar_events';
		$bookings_table = $wpdb->prefix . 'fcal_bookings';

		$has_events_table = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $events_table ) ) ) === strtolower( (string) $events_table ) );

		if ( $has_events_table ) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id, user_id, calendar_id, title, duration, status, created_at
					 FROM %i
					 WHERE (status IS NULL OR status = '' OR status NOT IN ('trashed', 'trash'))
					 ORDER BY id DESC LIMIT 20",
					$events_table
				),
				ARRAY_A
			);

			$items = array();
			if ( ! empty( $results ) && is_array( $results ) ) {
				$bookings_table_exists = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $bookings_table ) ) ) === strtolower( (string) $bookings_table ) );

				foreach ( $results as $row ) {
					$event_id = intval( $row['id'] );

					// Count live scheduled bookings for this event slot
					$booking_count = 0;
					if ( $bookings_table_exists ) {
						$count_val = $wpdb->get_var( $wpdb->prepare(
							"SELECT COUNT(id) FROM %i WHERE event_id = %d AND (status IS NULL OR status NOT IN (%s, %s))",
							$bookings_table,
							$event_id,
							'cancelled',
							'trash'
						) );
						$booking_count = intval( $count_val );
					}

					// Resolve host creator display name
					$host_name = 'Host';
					if ( ! empty( $row['user_id'] ) ) {
						$user_info = get_userdata( intval( $row['user_id'] ) );
						if ( $user_info ) {
							$first_name = $user_info->first_name;
							$last_name  = $user_info->last_name;
							if ( ! empty( $first_name ) || ! empty( $last_name ) ) {
								$host_name = trim( $first_name . ' ' . $last_name );
							} elseif ( ! empty( $user_info->display_name ) ) {
								$host_name = $user_info->display_name;
							}
						}
					}

					$action_url = admin_url( 'admin.php?page=fluent-booking#/scheduled-events?period=all&event=' . $event_id );

					$items[] = array(
						'id'            => 'BOOK-' . $event_id,
						'name'          => $row['title'],
						'created_by'    => $host_name,
						'created_date'  => date_i18n( 'M d, Y', strtotime( $row['created_at'] ) ),
						'entire_number' => ( intval( $booking_count ) === 1 ) ? '1 Booking' : intval( $booking_count ) . ' Bookings',
						'action_label'  => 'View Booking Entries',
						'action_url'    => esc_url_raw( $action_url ),
					);
				}
			}

			return $items;
		}

		return array();
	}

	public function getStats() {
		$items = $this->getItems();
		return array(
			'total_bookings' => count( $items ),
			'shown_bookings' => min( 3, count( $items ) ),
			'system_version' => defined( 'FLUENT_BOOKING_VERSION' ) ? 'v' . FLUENT_BOOKING_VERSION : 'v2.1',
			'sync_state'     => 'Synchronized',
		);
	}
}
