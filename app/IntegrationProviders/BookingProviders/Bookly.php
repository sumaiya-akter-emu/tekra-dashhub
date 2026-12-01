<?php
namespace TekraDashHub\App\IntegrationProviders\BookingProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only live queries against Bookly tables; intentionally uncached.

use TekraDashHub\App\IntegrationProviders\AbstractProvider;

/**
 * Bookly Booking Integration Driver
 */
class Bookly extends AbstractProvider {

	/**
	 * Transient Cache Key
	 */
	const TRANSIENT_KEY = 'tekra_dashhub_bookly_items';

	public function __construct() {
		$this->key   = 'bookly';
		$this->title = 'Bookly Booking Provider';
		$this->type  = 'booking';
	}

	/**
	 * Register Cache Invalidation Hooks
	 */
	public static function registerHooks() {
		// Bookly operates primarily via AJAX endpoints; clear cache on common appointment/service AJAX actions.
		add_action( 'wp_ajax_bookly_save_appointment_form', array( __CLASS__, 'clearCache' ), 1 );
		add_action( 'wp_ajax_bookly_delete_appointment', array( __CLASS__, 'clearCache' ), 1 );
		add_action( 'wp_ajax_bookly_update_service', array( __CLASS__, 'clearCache' ), 1 );
		add_action( 'wp_ajax_bookly_create_service', array( __CLASS__, 'clearCache' ), 1 );
		add_action( 'wp_ajax_bookly_delete_services', array( __CLASS__, 'clearCache' ), 1 );
	}

	/**
	 * Clear Transient Cache
	 */
	public static function clearCache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	public function isActive() {
		global $wpdb;
		$services_table = $wpdb->prefix . 'bookly_services';
		$has_table      = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $services_table ) ) ) === strtolower( (string) $services_table ) );

		return $has_table || class_exists( 'Bookly\Lib\Plugin' );
	}

	public function getItems() {
		if ( ! $this->isActive() ) {
			return array();
		}

		global $wpdb;
		$services_table      = $wpdb->prefix . 'bookly_services';
		$appointments_table  = $wpdb->prefix . 'bookly_appointments';
		$ca_table            = $wpdb->prefix . 'bookly_customer_appointments';
		$staff_table         = $wpdb->prefix . 'bookly_staff';
		$staff_service_table = $wpdb->prefix . 'bookly_staff_services';

		$has_services = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $services_table ) ) ) === strtolower( (string) $services_table ) );
		if ( ! $has_services ) {
			return array();
		}

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, title
				 FROM %i
				 WHERE (visibility IS NULL OR visibility != 'archive')
				   AND (type IS NULL OR type = 'simple')
				 ORDER BY id DESC
				 LIMIT 20",
				$services_table
			),
			ARRAY_A
		);

		$items = array();
		if ( ! empty( $results ) && is_array( $results ) ) {
			$has_apps          = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $appointments_table ) ) ) === strtolower( (string) $appointments_table ) );
			$has_ca            = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $ca_table ) ) ) === strtolower( (string) $ca_table ) );
			$has_staff         = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $staff_table ) ) ) === strtolower( (string) $staff_table ) );
			$has_staff_service = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $staff_service_table ) ) ) === strtolower( (string) $staff_service_table ) );

			foreach ( $results as $row ) {
				$service_id    = intval( $row['id'] );
				$service_title = ! empty( $row['title'] ) ? $row['title'] : ( 'Service #' . $service_id );

				// Count active customer bookings for this service.
				$booking_count = 0;
				if ( $has_apps && $has_ca ) {
					$count_val = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT COUNT(ca.id)
							 FROM %i ca
							 INNER JOIN %i a ON a.id = ca.appointment_id
							 WHERE a.service_id = %d
							   AND (ca.status IS NULL OR ca.status NOT IN (%s, %s))",
							$ca_table,
							$appointments_table,
							$service_id,
							'cancelled',
							'rejected'
						)
					);
					$booking_count = intval( $count_val );
				}

				// Resolve primary assigned staff member or site administrator.
				$host_name = '';
				if ( $has_staff && $has_staff_service ) {
					$staff_row = $wpdb->get_row(
						$wpdb->prepare(
							"SELECT st.wp_user_id, st.full_name
							 FROM %i st
							 INNER JOIN %i ss ON ss.staff_id = st.id
							 WHERE ss.service_id = %d
							 ORDER BY st.id ASC
							 LIMIT 1",
							$staff_table,
							$staff_service_table,
							$service_id
						),
						ARRAY_A
					);
					if ( ! empty( $staff_row ) ) {
						if ( ! empty( $staff_row['wp_user_id'] ) && intval( $staff_row['wp_user_id'] ) > 0 ) {
							$host_name = $this->resolveAuthorName( intval( $staff_row['wp_user_id'] ) );
						} elseif ( ! empty( $staff_row['full_name'] ) ) {
							$host_name = trim( (string) $staff_row['full_name'] );
						}
					}
				}
				if ( empty( $host_name ) ) {
					$host_name = $this->resolveAuthorName();
				}

				$action_url = admin_url( 'admin.php?page=bookly-appointments#service=' . $service_id );

				$items[] = array(
					'id'            => 'BOOK-' . $service_id,
					'name'          => $service_title,
					'created_by'    => $host_name,
					'created_date'  => date_i18n( 'M d, Y' ),
					'entire_number' => ( 1 === $booking_count ) ? '1 Booking' : $booking_count . ' Bookings',
					'action_label'  => 'View Booking Entries',
					'action_url'    => esc_url_raw( $action_url ),
				);
			}
		}

		return $items;
	}

	public function getStats() {
		$items   = $this->getItems();
		$version = 'v1.0';
		if ( class_exists( 'Bookly\Lib\Plugin' ) && method_exists( 'Bookly\Lib\Plugin', 'getVersion' ) ) {
			$version = 'Bookly v' . \Bookly\Lib\Plugin::getVersion();
		}

		return array(
			'total_bookings' => count( $items ),
			'shown_bookings' => min( 3, count( $items ) ),
			'system_version' => $version,
			'sync_state'     => $this->isActive() ? 'Synchronized' : 'Inactive',
		);
	}
}

