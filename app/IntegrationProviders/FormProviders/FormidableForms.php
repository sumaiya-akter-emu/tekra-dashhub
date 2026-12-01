<?php
namespace TekraDashHub\App\IntegrationProviders\FormProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only live queries against Formidable Forms tables; intentionally uncached.

use TekraDashHub\App\IntegrationProviders\AbstractProvider;

/**
 * Formidable Forms Integration Driver
 */
class FormidableForms extends AbstractProvider {

	/**
	 * Transient Cache Key
	 */
	const TRANSIENT_KEY = 'tekra_dashhub_formidable_items';

	public function __construct() {
		$this->key   = 'formidable_forms';
		$this->title = 'Formidable Forms Provider';
		$this->type  = 'form';
	}

	/**
	 * Register Cache Invalidation Hooks
	 */
	public static function registerHooks() {
		add_action( 'frm_after_create_entry', array( __CLASS__, 'clearCache' ) );
		add_action( 'frm_after_destroy_entry', array( __CLASS__, 'clearCache' ) );
		add_action( 'frm_after_update_form', array( __CLASS__, 'clearCache' ) );
		add_action( 'frm_destroy_form', array( __CLASS__, 'clearCache' ) );
	}

	/**
	 * Clear Transient Cache
	 */
	public static function clearCache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	public function isActive() {
		global $wpdb;
		$forms_table = $wpdb->prefix . 'frm_forms';
		$has_table   = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) ) === strtolower( (string) $forms_table ) );

		return $has_table || class_exists( 'FrmAppHelper' ) || class_exists( 'FrmForm' );
	}

	public function getItems() {
		if ( ! $this->isActive() ) {
			return array();
		}

		global $wpdb;
		$forms_table = $wpdb->prefix . 'frm_forms';
		$items_table = $wpdb->prefix . 'frm_items';

		$has_forms = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) ) === strtolower( (string) $forms_table ) );

		if ( $has_forms ) {
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT f.id, f.name, f.created_at,
					        COUNT(i.id) as entry_count
					 FROM %i f
					 LEFT JOIN %i i ON i.form_id = f.id
					 WHERE f.status = 'published' OR f.status IS NULL OR f.status = ''
					 GROUP BY f.id
					 ORDER BY f.id DESC
					 LIMIT 20",
					$forms_table,
					$items_table
				),
				ARRAY_A
			);

			if ( ! empty( $results ) && is_array( $results ) ) {
				$items = array();
				foreach ( $results as $row ) {
					$form_id     = intval( $row['id'] );
					$entry_count = intval( $row['entry_count'] );
					$form_title  = ! empty( $row['name'] ) ? $row['name'] : ( 'Form #' . $form_id );
					$created_date = ! empty( $row['created_at'] )
						? date_i18n( 'M d, Y', strtotime( $row['created_at'] ) )
						: date_i18n( 'M d, Y' );

					$author_name = $this->resolveAuthorName();

					$items[] = array(
						'id'            => 'FORM-' . $form_id,
						'name'          => $form_title,
						'created_by'    => $author_name,
						'created_date'  => $created_date,
						'entire_number' => ( $entry_count === 1 ) ? '1 Entry' : $entry_count . ' Entries',
						'action_label'  => 'View Form Entries',
						'action_url'    => admin_url( 'admin.php?page=formidable-entries&form=' . $form_id ),
					);
				}

				return $items;
			}
		}

		return array();
	}

	public function getStats() {
		$items = $this->getItems();
		return array(
			'total_forms'    => count( $items ),
			'shown_forms'    => min( 3, count( $items ) ),
			'system_version' => defined( 'FrmAppHelper::plugin_version' ) ? 'Formidable v' . \FrmAppHelper::plugin_version() : 'v6.x',
			'sync_state'     => 'Synchronized',
		);
	}
}

