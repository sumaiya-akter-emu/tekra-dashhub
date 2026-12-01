<?php
namespace TekraDashHub\App\IntegrationProviders\FormProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read-only live queries against Ninja Forms tables; intentionally uncached.

use TekraDashHub\App\IntegrationProviders\AbstractProvider;

/**
 * Ninja Forms Integration Driver
 */
class NinjaForms extends AbstractProvider {

	/**
	 * Transient Cache Key
	 */
	const TRANSIENT_KEY = 'tekra_dashhub_ninjaforms_items';

	public function __construct() {
		$this->key   = 'ninja_forms';
		$this->title = 'Ninja Forms Provider';
		$this->type  = 'form';
	}

	/**
	 * Register Cache Invalidation Hooks
	 */
	public static function registerHooks() {
		add_action( 'ninja_forms_save_sub', array( __CLASS__, 'clearCache' ) );
		add_action( 'ninja_forms_after_submission', array( __CLASS__, 'clearCache' ) );
		add_action( 'ninja_forms_save_form', array( __CLASS__, 'clearCache' ) );
		add_action( 'ninja_forms_delete_form', array( __CLASS__, 'clearCache' ) );
	}

	/**
	 * Clear Transient Cache
	 */
	public static function clearCache() {
		delete_transient( self::TRANSIENT_KEY );
	}

	public function isActive() {
		global $wpdb;
		$nf_table  = $wpdb->prefix . 'nf3_forms';
		$has_table = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $nf_table ) ) ) === strtolower( (string) $nf_table ) );

		return $has_table || class_exists( 'Ninja_Forms' ) || function_exists( 'Ninja_Forms' );
	}

	public function getItems() {
		if ( ! $this->isActive() ) {
			return array();
		}

		global $wpdb;
		$forms_table = $wpdb->prefix . 'nf3_forms';
		$posts_table = $wpdb->posts;
		$meta_table  = $wpdb->postmeta;

		$has_forms = ( strtolower( (string) $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $forms_table ) ) ) === strtolower( (string) $forms_table ) );

		if ( $has_forms ) {
			// Query forms along with submission counts from wp_posts/wp_postmeta
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT f.id, f.title, f.created_at,
					        COUNT(p.ID) as entry_count
					 FROM %i f
					 LEFT JOIN %i pm ON pm.meta_key = '_form_id' AND pm.meta_value = CAST(f.id AS CHAR)
					 LEFT JOIN %i p ON p.ID = pm.post_id AND p.post_type = 'nf_sub' AND p.post_status != 'trash'
					 GROUP BY f.id
					 ORDER BY f.id DESC
					 LIMIT 20",
					$forms_table,
					$meta_table,
					$posts_table
				),
				ARRAY_A
			);

			if ( ! empty( $results ) && is_array( $results ) ) {
				$items = array();
				foreach ( $results as $row ) {
					$form_id     = intval( $row['id'] );
					$entry_count = intval( $row['entry_count'] );
					$form_title  = ! empty( $row['title'] ) ? $row['title'] : ( 'Form #' . $form_id );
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
						'action_url'    => admin_url( 'edit.php?post_status=all&post_type=nf_sub&form_id=' . $form_id ),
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
			'system_version' => defined( 'Ninja_Forms::VERSION' ) ? 'Ninja Forms v' . \Ninja_Forms::VERSION : 'v3.x',
			'sync_state'     => 'Synchronized',
		);
	}
}

