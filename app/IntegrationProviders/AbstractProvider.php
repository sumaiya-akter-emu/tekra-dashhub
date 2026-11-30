<?php
namespace TekraDashHub\App\IntegrationProviders;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract Base Integration Provider
 */
abstract class AbstractProvider {

	/**
	 * Unique provider key
	 *
	 * @var string
	 */
	protected $key;

	/**
	 * Provider Human-readable Title
	 *
	 * @var string
	 */
	protected $title;

	/**
	 * Provider Type ('form' or 'booking')
	 *
	 * @var string
	 */
	protected $type;

	/**
	 * Check if target plugin is installed & active
	 *
	 * @return bool
	 */
	abstract public function isActive();

	/**
	 * Get Provider Unique Key
	 *
	 * @return string
	 */
	public function getKey() {
		return $this->key;
	}

	/**
	 * Get Provider Title
	 *
	 * @return string
	 */
	public function getTitle() {
		return $this->title;
	}

	/**
	 * Get Provider Type
	 *
	 * @return string
	 */
	public function getType() {
		return $this->type;
	}

	/**
	 * Fetch Data Items (Forms or Bookings)
	 *
	 * @return array
	 */
	abstract public function getItems();

	/**
	 * Fetch Aggregated Metrics
	 *
	 * @return array
	 */
	abstract public function getStats();

	/**
	 * Resolve WordPress Author / User Display Name Dynamically
	 *
	 * @param int|string $user_id
	 * @param string $fallback
	 * @return string
	 */
	protected function resolveAuthorName( $user_id = 0, $fallback = '' ) {
		$uid = intval( $user_id );
		if ( $uid > 0 ) {
			$user = get_userdata( $uid );
			if ( $user ) {
				$first_name = trim( (string) $user->first_name );
				$last_name  = trim( (string) $user->last_name );
				if ( ! empty( $first_name ) || ! empty( $last_name ) ) {
					return trim( $first_name . ' ' . $last_name );
				}
				if ( ! empty( $user->display_name ) ) {
					return trim( (string) $user->display_name );
				}
			}
		}

		// If specific user ID not found, attempt to resolve primary site administrator
		if ( empty( $fallback ) ) {
			$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
			if ( ! empty( $admins ) && is_array( $admins ) ) {
				$admin = $admins[0];
				$first = trim( (string) $admin->first_name );
				$last  = trim( (string) $admin->last_name );
				if ( ! empty( $first ) || ! empty( $last ) ) {
					return trim( $first . ' ' . $last );
				}
				if ( ! empty( $admin->display_name ) ) {
					return trim( (string) $admin->display_name );
				}
			}
			$fallback = 'Site Administrator';
		}

		return $fallback;
	}
}
