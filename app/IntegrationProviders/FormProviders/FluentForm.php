<?php
namespace TekraDashHub\App\IntegrationProviders\FormProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only live queries against Fluent Forms tables; intentionally uncached.

use TekraDashHub\App\IntegrationProviders\AbstractProvider;

/**
 * Fluent Forms Integration Driver
 */
class FluentForm extends AbstractProvider {

	/**
	 * Transient Cache Key
	 */
	const TRANSIENT_KEY = 'tekra_dashhub_fluentform_items';

	public function __construct() {
		$this->key   = 'fluent_form';
		$this->title = 'Fluent Form Provider';
		$this->type  = 'form';
	}

	/**
	 * Register Cache Invalidation Hooks
	 */
	public static function registerHooks() {
		add_action( 'fluentform_submission_inserted', array( __CLASS__, 'clearCache' ) );
		add_action( 'fluentform_form_created', array( __CLASS__, 'clearCache' ) );
		add_action( 'fluentform_form_deleted', array( __CLASS__, 'clearCache' ) );
	}

	/**
	 * Clear Transient Cache
	 */
	public static function clearCache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	public function isActive() {
		global $wpdb;
		$forms_table = $wpdb->prefix . 'fluentform_forms';
		$has_table   = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) ) === strtolower( (string) $forms_table ) );

		return $has_table || defined( 'FLUENTFORM' ) || defined( 'FLUENTFORMPRO' ) || function_exists( 'wpFluent' ) || class_exists( '\FluentForm\App\FluentForm' );
	}

	public function getItems() {
		// Method 1: Use official Fluent Forms API if function exists
		if ( function_exists( 'fluentFormApi' ) ) {
			try {
				$api_response = fluentFormApi('forms')->forms([
					'per_page' => 20,
					'status'   => 'all'
				]);

				$forms_list = isset( $api_response['data'] ) ? $api_response['data'] : array();
				if ( ! empty( $forms_list ) && is_array( $forms_list ) ) {
					$items = array();
					foreach ( $forms_list as $form ) {
						$form_obj = (object) $form;
						$form_id  = intval( $form_obj->id );

						// Dynamic Author Name Resolution
						$author_name = 'Not Found';
						if ( ! empty( $form_obj->created_by ) ) {
							$user_info = get_userdata( intval( $form_obj->created_by ) );
							if ( $user_info ) {
								$first_name = $user_info->first_name;
								$last_name  = $user_info->last_name;
								if ( ! empty( $first_name ) || ! empty( $last_name ) ) {
									$author_name = trim( $first_name . ' ' . $last_name );
								} elseif ( ! empty( $user_info->display_name ) ) {
									$author_name = $user_info->display_name;
								}
							}
						}

						// Resolution for submission count property (Fluent Forms uses capital S: total_Submissions)
						$total_submissions = 0;
						if ( isset( $form_obj->total_Submissions ) ) {
							$total_submissions = intval( $form_obj->total_Submissions );
						} elseif ( isset( $form_obj->total_submissions ) ) {
							$total_submissions = intval( $form_obj->total_submissions );
						}

						$entry_url = admin_url( 'admin.php?page=fluent_forms&route=entries&form_id=' . $form_id );

						$items[] = array(
							'id'            => 'FORM-' . $form_id,
							'name'          => $form_obj->title,
							'created_by'    => $author_name,
							'created_date'  => date_i18n( 'M d, Y', strtotime( $form_obj->created_at ) ),
							'entire_number' => ( intval( $total_submissions ) === 1 ) ? '1 Entry' : intval( $total_submissions ) . ' Entries',
							'action_label'  => 'View Form Entries',
							'action_url'    => esc_url_raw( $entry_url ),
						);
					}
					return $items;
				}
			} catch ( \Exception $e ) {
				// Fallback to direct SQL if API fails
			}
		}

		// Method 2: Live SQL querying matching Fluent Forms database schema directly
		global $wpdb;
		$forms_table = $wpdb->prefix . 'fluentform_forms';
		$sub_table   = $wpdb->prefix . 'fluentform_submissions';

		$has_forms_table = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) ) === strtolower( (string) $forms_table ) );

		if ( $has_forms_table ) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT f.id, f.title, f.created_at, f.created_by, f.status
					 FROM %i f
					 WHERE (f.status IS NULL OR f.status = '' OR f.status NOT IN ('trashed', 'trash'))
					 ORDER BY f.id DESC LIMIT 20",
					$forms_table
				),
				ARRAY_A
			);

			$items = array();
			if ( ! empty( $results ) && is_array( $results ) ) {
				$sub_exists = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $sub_table ) ) ) === strtolower( (string) $sub_table ) );

				foreach ( $results as $row ) {
					$form_id = intval( $row['id'] );

					$entire_number = 0;
					if ( $sub_exists ) {
						$count_val = $wpdb->get_var( $wpdb->prepare(
							"SELECT COUNT(id) FROM %i WHERE form_id = %d AND (status IS NULL OR status NOT IN (%s, %s))",
							$sub_table,
							$form_id,
							'trashed',
							'trash'
						) );
						$entire_number = intval( $count_val );
					}

					$author_name = 'Not Found';
					if ( ! empty( $row['created_by'] ) ) {
						$user_info = get_userdata( intval( $row['created_by'] ) );
						if ( $user_info ) {
							$first_name = $user_info->first_name;
							$last_name  = $user_info->last_name;
							if ( ! empty( $first_name ) || ! empty( $last_name ) ) {
								$author_name = trim( $first_name . ' ' . $last_name );
							} elseif ( ! empty( $user_info->display_name ) ) {
								$author_name = $user_info->display_name;
							}
						}
					}

					$entry_url = admin_url( 'admin.php?page=fluent_forms&route=entries&form_id=' . $form_id );

					$items[] = array(
						'id'            => 'FORM-' . $form_id,
						'name'          => $row['title'],
						'created_by'    => $author_name,
						'created_date'  => date_i18n( 'M d, Y', strtotime( $row['created_at'] ) ),
						'entire_number' => ( intval( $entire_number ) === 1 ) ? '1 Entry' : intval( $entire_number ) . ' Entries',
						'action_label'  => 'View Form Entries',
						'action_url'    => esc_url_raw( $entry_url ),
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
			'total_forms'    => count( $items ),
			'shown_forms'    => min( 3, count( $items ) ),
			'system_version' => defined( 'FLUENTFORM_VERSION' ) ? 'v' . FLUENTFORM_VERSION : 'v5.x',
			'sync_state'     => 'Synchronized',
		);
	}
}

