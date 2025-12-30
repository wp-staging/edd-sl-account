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

		register_rest_route(
			'edd-sl-account/v1',
			'/licenses/(?P<id>\d+)/activations',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_license_activations' ),
				'permission_callback' => array( $this, 'check_user_permission' ),
				'args'                => array(
					'id' => array(
						'required' => true,
						'type'     => 'integer',
					),
				),
			)
		);

		register_rest_route(
			'edd-sl-account/v1',
			'/licenses/(?P<license_id>\d+)/activations/(?P<site_id>\d+)',
			array(
				'methods'             => 'DELETE',
				'callback'            => array( $this, 'deactivate_site' ),
				'permission_callback' => array( $this, 'check_user_permission' ),
				'args'                => array(
					'license_id' => array(
						'required' => true,
						'type'     => 'integer',
					),
					'site_id'    => array(
						'required' => true,
						'type'     => 'integer',
					),
				),
			)
		);

		register_rest_route(
			'edd-sl-account/v1',
			'/licenses/(?P<id>\d+)/upgrades',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_license_upgrades' ),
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
	 * Get activated sites for a license.
	 *
	 * Uses real EDD Software Licensing functions.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_license_activations( $request ) {
		$license_id = absint( $request->get_param( 'id' ) );
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return rest_ensure_response(
				array(
					'sites' => array(),
				)
			);
		}

		// EDD Software Licensing function: Get license object.
		$license = \edd_software_licensing()->get_license( $license_id );

		if ( ! $license || (int) $license->user_id !== $user_id ) {
			return new \WP_Error(
				'forbidden',
				'User does not have access to this license.',
				array( 'status' => 403 )
			);
		}

		// EDD Software Licensing: Get activated sites from activations database.
		// Note: get_sites() is private, so we query activations_db directly.
		$args  = array(
			'license_id' => $license_id,
			'activated'  => 1,
			'number'     => 999999, // Get all activations.
		);
		$sites = \edd_software_licensing()->activations_db->get_activations( $args );

		if ( empty( $sites ) ) {
			return rest_ensure_response(
				array(
					'sites' => array(),
				)
			);
		}

		$formatted_sites = array();

		foreach ( $sites as $site ) {
			// Handle both object and array formats.
			$site_id   = is_object( $site ) ? $site->id : $site['id'];
			$site_name = is_object( $site ) ? $site->site_name : $site['site_name'];
			$activated = is_object( $site ) ? $site->activated : $site['activated'];
			$is_local  = is_object( $site ) ? ( isset( $site->is_local ) ? $site->is_local : 0 ) : ( isset( $site['is_local'] ) ? $site['is_local'] : 0 );

			$formatted_sites[] = array(
				'id'        => $site_id,
				'site_name' => $site_name,
				'activated' => $activated,
				'is_local'  => $is_local,
			);
		}

		// Calculate license status based on activation count.
		// Status logic: 0 activations = inactive, >= 1 = active (unless expired/disabled).
		$license_status = $license->status;
		if ( ! in_array( $license_status, array( 'expired', 'disabled' ), true ) ) {
			// Recalculate status based on current activation count.
			$activation_count = $license->activation_count;
			$license_status   = $activation_count >= 1 ? 'active' : 'inactive';
		}

		// Include license status in response so frontend can update it.
		return rest_ensure_response(
			array(
				'sites'   => $formatted_sites,
				'license' => array(
					'id'               => $license->ID,
					'status'           => $license_status,
					'activation_count' => $license->activation_count,
					'activation_limit' => $license->activation_limit,
				),
			)
		);
	}

	/**
	 * Deactivate a site for a license.
	 *
	 * Uses real EDD Software Licensing functions.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function deactivate_site( $request ) {
		$license_id = absint( $request->get_param( 'license_id' ) );
		$site_id    = absint( $request->get_param( 'site_id' ) );
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return new \WP_Error(
				'not_available',
				'Software Licensing is not available.',
				array( 'status' => 503 )
			);
		}

		// EDD Software Licensing function: Get license object.
		$license = \edd_software_licensing()->get_license( $license_id );

		if ( ! $license || (int) $license->user_id !== $user_id ) {
			return new \WP_Error(
				'forbidden',
				'User does not have access to this license.',
				array( 'status' => 403 )
			);
		}

		// EDD Software Licensing method: Remove site (deactivate).
		$removed = $license->remove_site( $site_id );

		if ( ! $removed ) {
			return new \WP_Error(
				'deactivation_failed',
				'Failed to deactivate site.',
				array( 'status' => 500 )
			);
		}

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => 'Site deactivated successfully.',
			)
		);
	}

	/**
	 * Get available upgrades for a license.
	 *
	 * Uses real EDD Software Licensing functions.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_license_upgrades( $request ) {
		$license_id = absint( $request->get_param( 'id' ) );
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return rest_ensure_response(
				array(
					'upgrades' => array(),
				)
			);
		}

		// EDD Software Licensing function: Get license object.
		$license = \edd_software_licensing()->get_license( $license_id );

		if ( ! $license || (int) $license->user_id !== $user_id ) {
			return new \WP_Error(
				'forbidden',
				'User does not have access to this license.',
				array( 'status' => 403 )
			);
		}

		// EDD Software Licensing function: Get available upgrade paths.
		$upgrade_paths = edd_sl_get_license_upgrades( $license_id );

		if ( empty( $upgrade_paths ) ) {
			return rest_ensure_response(
				array(
					'upgrades' => array(),
				)
			);
		}

		$formatted_upgrades = array();

		foreach ( $upgrade_paths as $upgrade_id => $path ) {
			$download_id = $path['download_id'];
			$price_id    = isset( $path['price_id'] ) ? $path['price_id'] : null;

			// Get product name with price variation.
			$product_name = get_the_title( $download_id ); // WordPress core function.

			if ( ! empty( $price_id ) && edd_has_variable_prices( $download_id ) ) {
				$prices = edd_get_variable_prices( $download_id );
				if ( isset( $prices[ $price_id ] ) ) {
					$price_name    = $prices[ $price_id ]['name'];
					$product_name .= ' - ' . $price_name;
				}
			}

			// Get upgrade cost (automatically calculates proration if enabled).
			// EDD Software Licensing function: Calculates prorated cost if upgrade path has pro_rated enabled.
			$upgrade_cost    = edd_sl_get_license_upgrade_cost( $license_id, $upgrade_id );
			$price_formatted = edd_currency_filter( edd_format_amount( $upgrade_cost ) );
			// Decode HTML entities for JSON output (e.g., &#36; becomes $).
			$price_formatted = html_entity_decode( $price_formatted, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			// Get base price for comparison (non-prorated).
			if ( is_numeric( $price_id ) ) {
				$base_price = edd_get_price_option_amount( $download_id, $price_id );
			} else {
				$base_price = edd_get_download_price( $download_id );
			}
			$base_price_formatted = edd_currency_filter( edd_format_amount( $base_price ) );
			// Decode HTML entities for JSON output (e.g., &#36; becomes $).
			$base_price_formatted = html_entity_decode( $base_price_formatted, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

			// Check if proration is enabled for this upgrade path.
			$is_prorated = ! empty( $path['pro_rated'] );

			// Get license details for description.
			$description = '';

			// Use EDD_SL_Download class to get license details.
			if ( class_exists( 'EDD_SL_Download' ) ) {
				$sl_download      = new \EDD_SL_Download( $download_id );
				$activation_limit = $sl_download->get_activation_limit( $price_id );

				// Check if lifetime license.
				$is_lifetime = false;
				if ( is_numeric( $price_id ) && $sl_download->has_variable_prices() ) {
					$is_lifetime = $sl_download->is_price_lifetime( $price_id );
				} else {
					$is_lifetime = $sl_download->is_lifetime();
				}

				// Get expiration unit and length.
				$exp_unit   = $sl_download->get_expiration_unit( $price_id );
				$exp_length = $sl_download->get_expiration_length( $price_id );

				// Format period string.
				$period = '';
				if ( $is_lifetime ) {
					$period = 'lifetime';
				} elseif ( ! empty( $exp_unit ) && ! empty( $exp_length ) ) {
					// Format: "1 year", "2 years", "6 months", etc.
					$period = $exp_length . ' ' . $exp_unit;
					// Add 's' for plural if needed (years, months, etc.).
					if ( (int) $exp_length !== 1 && ! empty( $exp_unit ) ) {
						$period .= 's';
					}
				}

				if ( ! empty( $activation_limit ) && ! empty( $period ) ) {
					$description = sprintf(
						'(%d sites, %s renewal)',
						$activation_limit,
						$period
					);
				}
			}

			// Calculate expiration date (same as current license expiration if pro-rated).
			$expiration_date = null;
			if ( ! empty( $license->expiration ) && ! $license->is_lifetime ) {
				$expiration_date = date( 'Y-m-d', $license->expiration );
			}

			$formatted_upgrades[] = array(
				'upgrade_id'      => $upgrade_id,
				'download_id'     => $download_id,
				'price_id'        => $price_id,
				'name'            => $product_name,
				'description'     => $description,
				'price'           => $price_formatted, // Prorated price (if proration enabled).
				'base_price'      => $base_price_formatted, // Base price before proration.
				'is_prorated'     => $is_prorated, // Whether proration is enabled for this upgrade.
				'expiration_date' => $expiration_date,
			);
		}

		return rest_ensure_response(
			array(
				'upgrades' => $formatted_upgrades,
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
