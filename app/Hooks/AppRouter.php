<?php
namespace TekraDashHub\App\Hooks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles virtual route registration
 */
class AppRouter {

	public static function register() {
		add_action( 'init', array( __CLASS__, 'addRewriteRules' ) );
		add_filter( 'query_vars', array( __CLASS__, 'addQueryVars' ) );
		add_filter( 'rewrite_rules_array', array( __CLASS__, 'filterRewriteRules' ) );
	}

	public static function getSlug() {
		$options = get_option( 'tekra_dashhub_settings', array() );
		$slug    = ( ! empty( $options['app_slug'] ) ) ? sanitize_title( $options['app_slug'] ) : 'tekra-dashhub';
		return ! empty( $slug ) ? $slug : 'tekra-dashhub';
	}

	public static function addRewriteRules() {
		$slug = self::getSlug();

		// Rule for the base app route
		add_rewrite_rule( '^' . $slug . '/?$', 'index.php?tekra_dashhub_app_route=1', 'top' );
		
		// Rule for sub-routes
		add_rewrite_rule( '^' . $slug . '/(.*)?$', 'index.php?tekra_dashhub_app_route=1', 'top' );
	}

	public static function filterRewriteRules( $rules ) {
		$slug = self::getSlug();

		// Purge any stale tekra_dashhub_app_route or legacy tdh_app_route rules from previous/hardcoded slugs
		if ( is_array( $rules ) ) {
			foreach ( $rules as $regex => $query ) {
				if ( strpos( $query, 'tekra_dashhub_app_route=1' ) !== false || strpos( $query, 'tdh_app_route=1' ) !== false ) {
					unset( $rules[ $regex ] );
				}
			}
		} else {
			$rules = array();
		}

		$portal_rules = array(
			'^' . $slug . '/?$'     => 'index.php?tekra_dashhub_app_route=1',
			'^' . $slug . '/(.*)?$' => 'index.php?tekra_dashhub_app_route=1',
		);

		return $portal_rules + $rules;
	}

	public static function addQueryVars( $vars ) {
		$vars[] = 'tekra_dashhub_app_route';
		return $vars;
	}
	
	public static function flushRules() {
		global $wp_rewrite;
		if ( is_object( $wp_rewrite ) && is_array( $wp_rewrite->extra_rules_top ) ) {
			foreach ( $wp_rewrite->extra_rules_top as $rule => $rewrite ) {
				if ( strpos( $rewrite, 'tekra_dashhub_app_route=1' ) !== false || strpos( $rewrite, 'tdh_app_route=1' ) !== false ) {
					unset( $wp_rewrite->extra_rules_top[ $rule ] );
				}
			}
		}
		self::addRewriteRules();
		flush_rewrite_rules( false );
	}
}
