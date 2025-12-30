<?php
/**
 * REST API Endpoints
 *
 * @package     EDD_SL_Account
 * @since       1.0.0
 *
 * Function Sources:
 * - WordPress core: get_current_user_id(), get_the_title(), is_user_logged_in(),
 *   register_rest_route(), rest_ensure_response()
 * - EDD core: edd_has_user_purchased()
 * - EDD Software Licensing: edd_software_licensing()->get_license_keys_of_user()
 */

namespace DLXPlugins\EDD_SL_Account;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * API class.
 */
class API {

	/**
	 * Register REST API routes.
	 *
	 * @since 1.0.0
	 */
	public function register_routes() {
		register_rest_route(
			'edd-sl-account/v1',
			'/products/(?P<id>\d+)/licenses',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_product_licenses' ),
				'permission_callback' => array( $this, 'check_user_permission' ),
				'args'                => array(
					'id' => array(
						'required' => true,
						'type'     => 'integer',
					),
				),
			)
		);
	}

	/**
	 * Get licenses for a specific product.
	 *
	 * Uses real EDD Software Licensing functions.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_product_licenses( $request ) {
		$product_id = absint( $request->get_param( 'id' ) );
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// EDD function: Verify user has access to this product.
		if ( ! edd_has_user_purchased( $user_id, $product_id ) ) {
			return new \WP_Error(
				'forbidden',
				'User does not have access to this product.',
				array( 'status' => 403 )
			);
		}

		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return rest_ensure_response(
				array(
					'licenses' => array(),
				)
			);
		}

		// EDD Software Licensing function: Get licenses for this product and user.
		$licenses = edd_software_licensing()->get_license_keys_of_user(
			$user_id,
			$product_id,
			'any',
			true // Include child licenses.
		);

		$formatted_licenses = array();

		foreach ( $licenses as $license ) {
			// Skip child licenses in the main list (they're included in parent).
			if ( $license->parent > 0 ) {
				continue;
			}

			$expiration      = $license->expiration;
			$expiration_date = null;

			if ( $expiration && ! $license->is_lifetime ) {
				$expiration_date = date( 'Y-m-d', $expiration );
			}

			$formatted_licenses[] = array(
				'id'               => $license->ID,
				'key'              => $license->license_key,
				'status'           => $license->status,
				'activation_count' => $license->activation_count,
				'activation_limit' => $license->activation_limit,
				'expiration_date'  => $expiration_date,
				'is_lifetime'      => $license->is_lifetime,
				'product_id'       => $product_id,
				'product_name'     => get_the_title( $product_id ), // WordPress core function.
			);
		}

		return rest_ensure_response(
			array(
				'licenses' => $formatted_licenses,
			)
		);
	}

	/**
	 * Check if user has permission to access API.
	 *
	 * @return bool
	 */
	public function check_user_permission() {
		return is_user_logged_in();
	}
}
