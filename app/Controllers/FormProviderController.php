<?php
namespace TekraDashHub\App\Controllers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use TekraDashHub\App\IntegrationProviders\FormProviders\FluentForm;
use TekraDashHub\App\IntegrationProviders\FormProviders\GravityForms;
use TekraDashHub\App\IntegrationProviders\FormProviders\NinjaForms;
use TekraDashHub\App\IntegrationProviders\FormProviders\FormidableForms;

/**
 * Form Provider REST Controller
 */
class FormProviderController {

	private $namespace = 'tekra-dashhub/v1';

	public function registerRoutes() {
		register_rest_route(
			$this->namespace,
			'/forms/entries',
			array(
				'methods'             => \WP_REST_Server::READABLE,
				'callback'            => array( $this, 'getFormEntries' ),
				'permission_callback' => array( $this, 'checkPermissions' ),
			)
		);
	}

	/**
	 * Permission check for REST API
	 */
	public function checkPermissions( $request ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
			return new \WP_Error(
				'rest_forbidden',
				__( 'You do not have permission to view form entries.', 'tekra-dashhub' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}

	public function getFormEntries() {
		$settings = get_option( 'tekra_dashhub_settings', array() );
		$active   = isset( $settings['active_form_provider'] ) ? $settings['active_form_provider'] : '';

		$provider     = null;
		$provider_name = 'Form System Provider';
		$is_installed = false;

		if ( 'fluent_form' === $active ) {
			$provider      = new FluentForm();
			$provider_name = $provider->getTitle();
			$is_installed  = $provider->isActive();
		} elseif ( 'gravity_forms' === $active ) {
			$provider      = new GravityForms();
			$provider_name = $provider->getTitle();
			$is_installed  = $provider->isActive();
		} elseif ( 'ninja_forms' === $active ) {
			$provider      = new NinjaForms();
			$provider_name = $provider->getTitle();
			$is_installed  = $provider->isActive();
		} elseif ( 'formidable_forms' === $active ) {
			$provider      = new FormidableForms();
			$provider_name = $provider->getTitle();
			$is_installed  = $provider->isActive();
		}

		if ( empty( $active ) ) {
			$items   = array();
			$stats   = array(
				'total_forms'    => 0,
				'shown_forms'    => 0,
				'system_version' => 'v2.4',
				'sync_state'     => 'Not Selected',
			);
			$message = __( 'Please select an active Form System in Tekra DashHub settings.', 'tekra-dashhub' );
		} elseif ( ! $provider || ! $is_installed ) {
			$items   = array();
			$stats   = array(
				'total_forms'    => 0,
				'shown_forms'    => 0,
				'system_version' => 'v2.4',
				'sync_state'     => 'Not Installed / Inactive',
			);
			/* translators: %s: Name of the selected form plugin. */
			$message = sprintf( __( 'Selected plugin (%s) is not installed or activated on this site.', 'tekra-dashhub' ), $provider_name );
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
