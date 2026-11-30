<?php
namespace TekraDashHub\App\IntegrationProviders\FormProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only live queries against Gravity Forms tables; intentionally uncached.

use TekraDashHub\App\IntegrationProviders\AbstractProvider;

/**
 * Gravity Forms Integration Driver
 */
class GravityForms extends AbstractProvider {

	/**
	 * Transient Cache Key
	 */
	const TRANSIENT_KEY = 'tdh_gf_items';

	public function __construct() {
		$this->key   = 'gravity_forms';
		$this->title = 'Gravity Forms Provider';
		$this->type  = 'form';
	}

	/**
	 * Register Cache Invalidation Hooks
	 */
	public static function registerHooks() {
		// Form lifecycle hooks
		add_action( 'gform_after_save_form', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_created', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_duplicated', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_status_changed', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_activated', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_deactivated', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_deleted', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_trashed', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_form_restored', array( __CLASS__, 'clearCache' ) );

		// Entry lifecycle hooks
		add_action( 'gform_after_submission', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_post_add_entry', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_delete_lead', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_delete_entry', array( __CLASS__, 'clearCache' ) );
		add_action( 'gform_update_status', array( __CLASS__, 'clearCache' ) );
	}

	/**
	 * Clear Transient Cache
	 */
	public static function clearCache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	public function isActive() {
		global $wpdb;
		$gf_table  = $wpdb->prefix . 'gf_form';
		$has_table = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $gf_table ) ) ) === strtolower( (string) $gf_table ) );

		return $has_table || class_exists( 'GFAPI' ) || class_exists( 'RGFormsModel' ) || class_exists( 'GFForms' );
	}

	public function getItems() {
		if ( ! $this->isActive() ) {
			return array();
		}

		$items = array();

		// Method 1: Official GFAPI (Cleanest & Most Reliable)
		if ( class_exists( 'GFAPI' ) ) {
			// Retrieve non-trashed forms ordered newest first (id DESC) matching standard DashHub provider ordering
			$forms = \GFAPI::get_forms( null, false, 'id', 'DESC' );

			if ( ! empty( $forms ) && is_array( $forms ) ) {
				foreach ( $forms as $form ) {
					$form_id = isset( $form['id'] ) ? intval( $form['id'] ) : 0;
					if ( ! $form_id ) {
						continue;
					}

					$entry_count = \GFAPI::count_entries( $form_id, array( 'status' => 'active' ) );
					$entry_count = is_numeric( $entry_count ) ? intval( $entry_count ) : 0;

					// Resolve author display name dynamically
					$created_by_user = ! empty( $form['created_by'] ) ? intval( $form['created_by'] ) : 0;
					$created_by_name = $this->resolveAuthorName( $created_by_user );

					// Resolve creation date
					$created_date = ! empty( $form['date_created'] )
						? date_i18n( 'M d, Y', strtotime( $form['date_created'] ) )
						: date_i18n( 'M d, Y' );

					$items[] = array(
						'id'            => 'FORM-' . $form_id,
						'name'          => isset( $form['title'] ) ? $form['title'] : ( 'Form #' . $form_id ),
						'created_by'    => $created_by_name,
						'created_date'  => $created_date,
						'entire_number' => ( $entry_count === 1 ) ? '1 Entry' : $entry_count . ' Entries',
						'action_label'  => 'View Form Entries',
						'action_url'    => admin_url( 'admin.php?page=gf_entries&id=' . $form_id ),
					);
				}

				return $items;
			}
		}

		// Method 2: Direct Database Fallback (if GFAPI is somehow bypassed or dormant)
		global $wpdb;
		$forms_table   = $wpdb->prefix . 'gf_form';
		$entries_table = $wpdb->prefix . 'gf_entry';

		$has_forms = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) ) === strtolower( (string) $forms_table ) );

		if ( $has_forms ) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT f.id, f.title, f.date_created, f.created_by,
					        COALESCE((SELECT COUNT(e.id) FROM %i e WHERE e.form_id = f.id AND e.status = 'active'), 0) as entry_count
					 FROM %i f
					 WHERE f.is_trash = 0
					 ORDER BY f.id DESC
					 LIMIT 20",
					$entries_table,
					$forms_table
				),
				ARRAY_A
			);

			if ( ! empty( $results ) && is_array( $results ) ) {
				foreach ( $results as $row ) {
					$form_id     = intval( $row['id'] );
					$entry_count = isset( $row['entry_count'] ) ? intval( $row['entry_count'] ) : 0;
					$form_title  = ! empty( $row['title'] ) ? $row['title'] : ( 'Form #' . $form_id );
					$created_date = ! empty( $row['date_created'] )
						? date_i18n( 'M d, Y', strtotime( $row['date_created'] ) )
						: date_i18n( 'M d, Y' );

					$author_name = $this->resolveAuthorName( isset( $row['created_by'] ) ? $row['created_by'] : 0 );

					$items[] = array(
						'id'            => 'FORM-' . $form_id,
						'name'          => $form_title,
						'created_by'    => $author_name,
						'created_date'  => $created_date,
						'entire_number' => ( $entry_count === 1 ) ? '1 Entry' : $entry_count . ' Entries',
						'action_label'  => 'View Form Entries',
						'action_url'    => admin_url( 'admin.php?page=gf_entries&id=' . $form_id ),
					);
				}

				return $items;
			}
		}

		// If Gravity Forms is active but has no forms yet, return clean empty list (NO dummy data)
		return array();
	}

	public function getStats() {
		$items = $this->getItems();
		return array(
			'total_forms'    => count( $items ),
			'shown_forms'    => min( 3, count( $items ) ),
			'system_version' => class_exists( 'GFCommon' ) && property_exists( 'GFCommon', 'version' ) ? 'GF v' . \GFCommon::$version : 'v2.8',
			'sync_state'     => $this->isActive() ? 'Synchronized' : 'Inactive',
		);
	}
}
