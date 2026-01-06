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
			'/account-data',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_account_data' ),
				'permission_callback' => array( $this, 'check_user_permission' ),
			)
		);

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
			'/bundles/(?P<id>\d+)/licenses',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_bundle_licenses' ),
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

		register_rest_route(
			'edd-sl-account/v1',
			'/subscriptions',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_subscriptions' ),
				'permission_callback' => array( $this, 'check_user_permission' ),
			)
		);

		register_rest_route(
			'edd-sl-account/v1',
			'/subscriptions/(?P<id>\d+)',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_subscription_details' ),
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
			'/subscriptions/(?P<id>\d+)/cancel-url',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'get_subscription_cancel_url' ),
				'permission_callback' => array( $this, 'check_user_permission' ),
				'args'                => array(
					'id'           => array(
						'required' => true,
						'type'     => 'integer',
					),
					'redirect_url' => array(
						'required'          => false,
						'type'              => 'string',
						'validate_callback' => function ( $param ) {
							return empty( $param ) || filter_var( $param, FILTER_VALIDATE_URL ) !== false;
						},
					),
				),
			)
		);
	}

	/**
	 * Get all account data (products, licenses, orders, subscriptions).
	 *
	 * @param \WP_REST_Request $request Request object (unused but required by REST API).
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_account_data() {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				__( 'You must be logged in to view account data.', 'edd-sl-account' ),
				array( 'status' => 401 )
			);
		}

		// Get all data using helper functions.
		$data = array(
			'success'       => true,
			'products'      => Functions::get_products_data(),
			'licenses'      => Functions::get_licenses_data(),
			'orders'        => Functions::get_orders_data(),
			'subscriptions' => Functions::get_subscriptions_data(),
		);

		return rest_ensure_response( $data );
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

		// EDD function: Verify user has access to this product (direct purchase or bundled).
		$has_access = edd_has_user_purchased( $user_id, $product_id );

		// If not directly purchased, check if it's part of a bundle the user purchased.
		if ( ! $has_access && function_exists( 'edd_is_bundled_product' ) ) {
			// EDD function: Get customer by user ID.
			$customer = edd_get_customer_by( 'user_id', $user_id );

			if ( $customer ) {
				// EDD function: Get orders for this customer.
				$orders = edd_get_orders(
					array(
						'customer_id' => $customer->id,
						'status__in'  => edd_get_complete_order_statuses(),
						'number'      => 999,
						'type'        => 'sale',
					)
				);

				foreach ( $orders as $order ) {
					// EDD function: Get all order items for this order.
					$order_items = edd_get_order_items(
						array(
							'order_id' => $order->id,
						)
					);

					foreach ( $order_items as $order_item ) {
						// Check if this order item is a bundle.
						if ( function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $order_item->product_id ) ) {
							$bundled_products = edd_get_bundled_products( $order_item->product_id, $order_item->price_id );
							if ( ! empty( $bundled_products ) ) {
								foreach ( $bundled_products as $bundle_item ) {
									// EDD function: Extract product ID from bundle item.
									$bundle_item_id = function_exists( 'edd_get_bundle_item_id' ) ? edd_get_bundle_item_id( $bundle_item ) : absint( explode( '_', $bundle_item )[0] );

									if ( (int) $bundle_item_id === (int) $product_id ) {
										$has_access = true;
										break 2; // Break out of both loops.
									}
								}
							}
						}
					}
				}
			}
		}

		if ( ! $has_access ) {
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

		// Also check if this product is part of any bundles the user purchased.
		// If so, get the bundle parent licenses and their child licenses.
		$bundle_parent_licenses = array();
		if ( function_exists( 'edd_is_bundled_product' ) ) {
			// Get all licenses for the user to find bundle parent licenses.
			$all_licenses = edd_software_licensing()->get_license_keys_of_user(
				$user_id,
				0, // All products.
				'any',
				true // Include child licenses.
			);

			foreach ( $all_licenses as $license ) {
				// Check if this is a parent license for a bundle.
				if ( $license->parent <= 0 && function_exists( 'edd_is_bundled_product' ) ) {
					$is_bundle = edd_is_bundled_product( $license->download_id );
					if ( $is_bundle ) {
						// Get child licenses for this bundle.
						$child_licenses = $license->get_child_licenses();
						if ( ! empty( $child_licenses ) ) {
							foreach ( $child_licenses as $child_license ) {
								// If child license is for the requested product, add parent to list.
								if ( (int) $child_license->download_id === (int) $product_id ) {
									$bundle_parent_licenses[] = $license->ID;
									break; // Found matching child, no need to check other children.
								}
							}
						}
					}
				}
			}
		}

		// Get child licenses from bundle parent licenses.
		$bundle_child_licenses = array();
		foreach ( $bundle_parent_licenses as $parent_license_id ) {
			$parent_license = edd_software_licensing()->get_license( $parent_license_id );
			if ( $parent_license ) {
				$child_licenses = $parent_license->get_child_licenses();
				if ( ! empty( $child_licenses ) ) {
					foreach ( $child_licenses as $child_license ) {
						// Only include child licenses for the requested product.
						if ( (int) $child_license->download_id === (int) $product_id ) {
							$bundle_child_licenses[] = $child_license;
						}
					}
				}
			}
		}

		// Merge direct licenses with bundle child licenses.
		$all_licenses_to_process = array_merge( $licenses, $bundle_child_licenses );

		$formatted_licenses    = array();
		$processed_license_ids = array(); // Track processed licenses to avoid duplicates.

		foreach ( $all_licenses_to_process as $license ) {
			// Skip if already processed.
			if ( in_array( $license->ID, $processed_license_ids, true ) ) {
				continue;
			}

			// For child licenses, check if parent is a bundle.
			// If so, include the child license (it's for a bundled product).
			// Otherwise, skip child licenses (they're included in parent).
			if ( $license->parent > 0 ) {
				// Get parent license to check if it's a bundle.
				$parent_license = \edd_software_licensing()->get_license( $license->parent );
				if ( $parent_license && function_exists( 'edd_is_bundled_product' ) ) {
					$is_parent_bundle = edd_is_bundled_product( $parent_license->download_id );
					if ( ! $is_parent_bundle ) {
						// Parent is not a bundle, skip this child license.
						continue;
					}
					// Parent is a bundle, include this child license if it matches the requested product.
					if ( (int) $license->download_id !== (int) $product_id ) {
						// Child license is for a different product, skip it.
						continue;
					}
					// Parent is a bundle and child license is for the requested product, include it.
				} else {
					// Can't determine parent type, skip child license to be safe.
					continue;
				}
			} elseif ( (int) $license->download_id !== (int) $product_id ) {
				// Parent license is for a different product, skip it.
				continue;
			}

			$expiration      = $license->expiration;
			$expiration_date = null;

			if ( $expiration && ! $license->is_lifetime ) {
				$expiration_date = gmdate( 'Y-m-d', $expiration );
			}

			$formatted_licenses[] = array(
				'id'                => absint( $license->ID ),
				'key'               => esc_html( $license->license_key ),
				'status'            => esc_html( $license->status ),
				'activation_count'  => absint( $license->activation_count ),
				'activation_limit'  => absint( $license->activation_limit ),
				'expiration_date'   => esc_html( $expiration_date ),
				'is_lifetime'       => boolval( $license->is_lifetime ),
				'product_id'        => absint( $license->download_id ),
				'product_name'      => html_entity_decode( get_the_title( $license->download_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), // WordPress core function: Decode HTML entities.
				'parent_license_id' => $license->parent > 0 ? absint( $license->parent ) : null,
			);

			$processed_license_ids[] = $license->ID;
		}

		return rest_ensure_response(
			array(
				'licenses' => $formatted_licenses,
			)
		);
	}

	/**
	 * Get licenses for all products in a bundle.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_bundle_licenses( $request ) {
		$bundle_id = absint( $request->get_param( 'id' ) );
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// EDD function: Verify user has purchased the bundle.
		$has_access = edd_has_user_purchased( $user_id, $bundle_id );

		if ( ! $has_access ) {
			return new \WP_Error(
				'forbidden',
				'User does not have access to this bundle.',
				array( 'status' => 403 )
			);
		}

		// Check if bundle product exists and is actually a bundle.
		if ( ! function_exists( 'edd_is_bundled_product' ) || ! edd_is_bundled_product( $bundle_id ) ) {
			return new \WP_Error(
				'invalid',
				'Product is not a bundle.',
				array( 'status' => 400 )
			);
		}

		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return rest_ensure_response(
				array(
					'success'  => true,
					'licenses' => array(),
				)
			);
		}

		// Get bundled product IDs from user's orders to get correct price variations.
		$customer            = edd_get_customer_by( 'user_id', $user_id );
		$bundled_product_ids = array();

		if ( $customer ) {
			// EDD function: Get orders for this customer.
			$orders = edd_get_orders(
				array(
					'customer_id' => $customer->id,
					'status__in'  => edd_get_complete_order_statuses(),
					'number'      => 999,
					'type'        => 'sale',
				)
			);

			foreach ( $orders as $order ) {
				// EDD function: Get all order items for this order.
				$order_items = edd_get_order_items(
					array(
						'order_id' => $order->id,
					)
				);

				foreach ( $order_items as $order_item ) {
					// Check if this order item is the bundle we're looking for.
					if ( (int) $order_item->product_id === (int) $bundle_id ) {
						// Get bundled products for this specific bundle purchase.
						$bundled_products = edd_get_bundled_products( $order_item->product_id, $order_item->price_id );
						if ( ! empty( $bundled_products ) ) {
							foreach ( $bundled_products as $bundle_item ) {
								// EDD function: Extract product ID from bundle item.
								$bundle_item_id = function_exists( 'edd_get_bundle_item_id' ) ? edd_get_bundle_item_id( $bundle_item ) : absint( explode( '_', $bundle_item )[0] );

								if ( ! in_array( $bundle_item_id, $bundled_product_ids, true ) ) {
									$bundled_product_ids[] = $bundle_item_id;
								}
							}
						}
					}
				}
			}
		}

		// If no bundled products found from orders, try to get them directly from the bundle.
		if ( empty( $bundled_product_ids ) ) {
			$bundled_products = edd_get_bundled_products( $bundle_id );
			if ( ! empty( $bundled_products ) ) {
				foreach ( $bundled_products as $bundle_item ) {
					$bundle_item_id = function_exists( 'edd_get_bundle_item_id' ) ? edd_get_bundle_item_id( $bundle_item ) : absint( explode( '_', $bundle_item )[0] );
					if ( ! in_array( $bundle_item_id, $bundled_product_ids, true ) ) {
						$bundled_product_ids[] = $bundle_item_id;
					}
				}
			}
		}

		if ( empty( $bundled_product_ids ) ) {
			return rest_ensure_response(
				array(
					'success'  => true,
					'licenses' => array(),
				)
			);
		}

		// Get all licenses for the user to find bundle parent licenses.
		// Similar to get_product_licenses, we need to search all licenses to find bundle parents.
		$all_licenses = edd_software_licensing()->get_license_keys_of_user(
			$user_id,
			0, // All products.
			'any',
			true // Include child licenses.
		);

		// Find bundle parent licenses for this specific bundle.
		$bundle_parent_license_ids = array();
		foreach ( $all_licenses as $license ) {
			// Check if this is a parent license for the bundle we're looking for.
			if ( $license->parent <= 0 && (int) $license->download_id === (int) $bundle_id ) {
				// Verify it's actually a bundle.
				if ( function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $license->download_id ) ) {
					$bundle_parent_license_ids[] = $license->ID;
				}
			}
		}

		// Get child licenses from bundle parent licenses, grouped by product.
		$bundle_child_licenses_by_product = array();
		foreach ( $bundle_parent_license_ids as $parent_license_id ) {
			$parent_license = \edd_software_licensing()->get_license( $parent_license_id );
			if ( $parent_license ) {
				$child_licenses = $parent_license->get_child_licenses();
				if ( ! empty( $child_licenses ) ) {
					foreach ( $child_licenses as $child_license ) {
						$child_product_id = (int) $child_license->download_id;
						// Only include child licenses for bundled products.
						$bundle_child_licenses_by_product[ $child_product_id ][] = $child_license;
					}
				}
			}
		}

		// Format licenses for each bundled product.
		$grouped_licenses = array();
		foreach ( $bundled_product_ids as $bundled_product_id ) {
			$formatted_licenses    = array();
			$processed_license_ids = array();

			// Only process child licenses from this bundle (not all licenses for the product).
			if ( isset( $bundle_child_licenses_by_product[ $bundled_product_id ] ) ) {
				foreach ( $bundle_child_licenses_by_product[ $bundled_product_id ] as $license ) {
					// Skip if already processed.
					if ( in_array( $license->ID, $processed_license_ids, true ) ) {
						continue;
					}

					// Child licenses from bundle parents are already verified to belong to this bundle.
					// No need for additional verification since we got them directly from the bundle parent.

					$expiration      = $license->expiration;
					$expiration_date = null;

					if ( $expiration && ! $license->is_lifetime ) {
						$expiration_date = gmdate( 'Y-m-d', $expiration );
					}

					$formatted_licenses[] = array(
						'id'                => absint( $license->ID ),
						'key'               => esc_html( $license->license_key ),
						'status'            => esc_html( $license->status ),
						'activation_count'  => absint( $license->activation_count ),
						'activation_limit'  => absint( $license->activation_limit ),
						'expiration_date'   => esc_html( $expiration_date ),
						'is_lifetime'       => boolval( $license->is_lifetime ),
						'product_id'        => absint( $license->download_id ),
						'product_name'      => html_entity_decode( get_the_title( $license->download_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), // WordPress core function: Decode HTML entities.
						'parent_license_id' => $license->parent > 0 ? absint( $license->parent ) : null,
					);

					$processed_license_ids[] = $license->ID;
				}
			}

			// Only add product group if it has licenses.
			if ( ! empty( $formatted_licenses ) ) {
				$product_name       = html_entity_decode( get_the_title( $bundled_product_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // WordPress core function: Decode HTML entities.
				$grouped_licenses[] = array(
					'product_id'   => absint( $bundled_product_id ),
					'product_name' => esc_html( $product_name ),
					'licenses'     => $formatted_licenses,
				);
			}
		}

		// Sort groups alphabetically by product name.
		usort(
			$grouped_licenses,
			function ( $a, $b ) {
				return strcasecmp( $a['product_name'], $b['product_name'] );
			}
		);

		return rest_ensure_response(
			array(
				'success'  => true,
				'licenses' => $grouped_licenses,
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
				'id'        => absint( $site_id ),
				'site_name' => esc_html( $site_name ),
				'activated' => boolval( $activated ),
				'is_local'  => boolval( $is_local ),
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
					'id'               => absint( $license->ID ),
					'status'           => esc_html( $license_status ),
					'activation_count' => absint( $license->activation_count ),
					'activation_limit' => absint( $license->activation_limit ),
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
			$product_name = html_entity_decode( get_the_title( $download_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // WordPress core function: Decode HTML entities.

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
					$period = $exp_length . ' ' . $exp_unit;
					if ( 1 !== (int) $exp_length && ! empty( $exp_unit ) ) {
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
				$expiration_date = gmdate( 'Y-m-d', $license->expiration );
			}

			$formatted_upgrades[] = array(
				'upgrade_id'      => absint( $upgrade_id ),
				'download_id'     => absint( $download_id ),
				'price_id'        => absint( $price_id ),
				'name'            => esc_html( $product_name ),
				'description'     => esc_html( $description ),
				'price'           => esc_html( $price_formatted ), // Prorated price (if proration enabled).
				'base_price'      => esc_html( $base_price_formatted ), // Base price before proration.
				'is_prorated'     => boolval( $is_prorated ), // Whether proration is enabled for this upgrade.
				'expiration_date' => esc_html( $expiration_date ),
			);
		}

		return rest_ensure_response(
			array(
				'upgrades' => $formatted_upgrades,
			)
		);
	}

	/**
	 * Get all subscriptions for the current user.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_subscriptions() {
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				__( 'You must be logged in to view subscriptions.', 'edd-sl-account' ),
				array( 'status' => 401 )
			);
		}

		// Get subscriptions data using helper function.
		$subscriptions = Functions::get_subscriptions_data();

		return rest_ensure_response(
			array(
				'success'       => true,
				'subscriptions' => $subscriptions,
			)
		);
	}

	/**
	 * Get subscription details.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_subscription_details( $request ) {
		$subscription_id = absint( $request->get_param( 'id' ) );
		$user_id         = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// Check if EDD Recurring is active.
		if ( ! class_exists( 'EDD_Subscription' ) ) {
			return new \WP_Error(
				'service_unavailable',
				'EDD Recurring is not active.',
				array( 'status' => 503 )
			);
		}

		// Load subscription object.
		$subscription = new \EDD_Subscription( $subscription_id );

		if ( ! $subscription || ! $subscription->id ) {
			return new \WP_Error(
				'not_found',
				'Subscription not found.',
				array( 'status' => 404 )
			);
		}

		// Verify user owns the subscription.
		$customer = edd_get_customer_by( 'user_id', $user_id );
		if ( ! $customer || $subscription->customer_id !== $customer->id ) {
			return new \WP_Error(
				'forbidden',
				'You do not have permission to view this subscription.',
				array( 'status' => 403 )
			);
		}

		// Get product name.
		$product_id   = $subscription->product_id;
		$product_name = html_entity_decode( get_the_title( $product_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		// Get price ID if available.
		$price_id = isset( $subscription->price_id ) ? $subscription->price_id : null;
		// Ensure price_id is numeric if it exists.
		if ( $price_id && ! is_numeric( $price_id ) ) {
			$price_id = null;
		}

		// Build product name with variant details if price ID exists.
		if ( $price_id ) {
			$price_name = edd_get_price_option_name( $product_id, $price_id );
			if ( $price_name ) {
				$product_name .= ' – ' . $price_name;
			}
		}

		// Get renewal price (discounted price).
		$renewal_price = $subscription->recurring_amount;
		// Ensure renewal price is numeric for comparison.
		$renewal_price = edd_sanitize_amount( $renewal_price );

		// Get original price from product.
		// Handle variable pricing vs single price.
		if ( $price_id && is_numeric( $price_id ) && edd_has_variable_prices( $product_id ) ) {
			// Get variable prices array.
			$prices = edd_get_variable_prices( $product_id );
			if ( $prices && is_array( $prices ) && isset( $prices[ $price_id ] ) ) {
				// Get raw amount from price array.
				$original_price = isset( $prices[ $price_id ]['amount'] ) ? $prices[ $price_id ]['amount'] : 0;
				$original_price = edd_sanitize_amount( $original_price );
			} else {
				// Fallback to regular download price if price_id not found.
				$original_price = edd_get_download_price( $product_id );
				$original_price = edd_sanitize_amount( $original_price );
			}
		} else {
			// Use regular download price for single-priced products.
			$original_price = edd_get_download_price( $product_id );
			$original_price = edd_sanitize_amount( $original_price );
		}

		// Calculate discount if renewal price is less than original price.
		$has_discount    = false;
		$discount_amount = '';
		if ( $renewal_price < $original_price && $original_price > 0 ) {
			$has_discount        = true;
			$discount_value      = $original_price - $renewal_price;
			$discount_percentage = round( ( $discount_value / $original_price ) * 100 );
			$discount_amount     = $discount_percentage . '%';
		}

		// Format prices.
		$price_formatted = html_entity_decode(
			edd_currency_filter( edd_format_amount( $renewal_price ) ),
			ENT_QUOTES | ENT_HTML5
		);

		$original_price_formatted = '';
		if ( $has_discount ) {
			$original_price_formatted = html_entity_decode(
				edd_currency_filter( edd_format_amount( $original_price ) ),
				ENT_QUOTES | ENT_HTML5
			);
		}

		// Get billing period/interval.
		$period   = isset( $subscription->period ) ? $subscription->period : 'month';
		$interval = ucfirst( $period );
		if ( 'month' === $period ) {
			$interval = 'Monthly';
		} elseif ( 'year' === $period ) {
			$interval = 'Yearly';
		} elseif ( 'week' === $period ) {
			$interval = 'Weekly';
		} elseif ( 'day' === $period ) {
			$interval = 'Daily';
		}

		// Format dates as ISO 8601.
		$renewal_date = '';
		if ( isset( $subscription->expiration ) && $subscription->expiration ) {
			$renewal_date = $subscription->expiration;
			if ( is_string( $renewal_date ) ) {
				$renewal_date = str_replace( ' ', 'T', $renewal_date );
			} else {
				$renewal_date = $renewal_date->format( 'Y-m-d\TH:i:s' );
			}
		}

		$expiration_date = '';
		if ( isset( $subscription->expiration ) && $subscription->expiration ) {
			$expiration_date = $subscription->expiration;
			if ( is_string( $expiration_date ) ) {
				$expiration_date = str_replace( ' ', 'T', $expiration_date );
			} else {
				$expiration_date = $expiration_date->format( 'Y-m-d\TH:i:s' );
			}
		}

		$created_date = '';
		if ( isset( $subscription->created ) && $subscription->created ) {
			$created_date = $subscription->created;
			if ( is_string( $created_date ) ) {
				$created_date = str_replace( ' ', 'T', $created_date );
			} else {
				$created_date = $created_date->format( 'Y-m-d\TH:i:s' );
			}
		}

		$next_payment_date = '';
		if ( isset( $subscription->expiration ) && $subscription->expiration ) {
			$next_payment_date = $subscription->expiration;
			if ( is_string( $next_payment_date ) ) {
				$next_payment_date = str_replace( ' ', 'T', $next_payment_date );
			} else {
				$next_payment_date = $next_payment_date->format( 'Y-m-d\TH:i:s' );
			}
		}

		// Get status label.
		$status_map = array(
			'active'    => 'Active',
			'expired'   => 'Expired',
			'cancelled' => 'Cancelled',
			'failing'   => 'Failing',
			'trialling' => 'Trialling',
			'pending'   => 'Pending',
		);

		$status_label = isset( $status_map[ $subscription->status ] )
			? $status_map[ $subscription->status ]
			: ucfirst( $subscription->status );

		// Check if subscription can be cancelled.
		$can_cancel = false;
		if ( 'active' === $subscription->status ) {
			$can_cancel = true;
		}

		// Get gateway.
		$gateway = isset( $subscription->gateway ) ? $subscription->gateway : '';

		// Format initial and recurring amounts.
		$initial_amount = '';
		if ( isset( $subscription->initial_amount ) ) {
			$initial_amount = html_entity_decode(
				edd_currency_filter( edd_format_amount( $subscription->initial_amount ) ),
				ENT_QUOTES | ENT_HTML5
			);
		}

		$recurring_amount = $price_formatted;

		// Get times billed.
		$times_billed = isset( $subscription->get_renewal_count ) ? absint( $subscription->get_renewal_count ) : 0;

		return rest_ensure_response(
			array(
				'success'      => true,
				'subscription' => array(
					'id'                  => absint( $subscription->id ),
					'subscription_number' => (string) $subscription->id,
					'product_id'          => absint( $product_id ),
					'product_name'        => esc_html( $product_name ),
					'price'               => esc_html( $price_formatted ),
					'original_price'      => esc_html( $original_price_formatted ),
					'discount_amount'     => esc_html( $discount_amount ),
					'has_discount'        => boolval( $has_discount ),
					'interval'            => esc_html( $interval ),
					'status'              => esc_html( $subscription->status ),
					'status_label'        => esc_html( $status_label ),
					'renewal_date'        => esc_html( $renewal_date ),
					'expiration_date'     => esc_html( $expiration_date ),
					'created_date'        => esc_html( $created_date ),
					'next_payment_date'   => esc_html( $next_payment_date ),
					'times_billed'        => absint( $times_billed ),
					'can_cancel'          => boolval( $can_cancel ),
					'gateway'             => esc_html( $gateway ),
					'initial_amount'      => esc_html( $initial_amount ),
					'recurring_amount'    => esc_html( $recurring_amount ),
				),
			)
		);
	}

	/**
	 * Get cancellation URL for a subscription.
	 *
	 * @param \WP_REST_Request $request Request object.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_subscription_cancel_url( $request ) {
		$subscription_id = absint( $request->get_param( 'id' ) );
		$user_id         = get_current_user_id();

		if ( ! $user_id ) {
			return new \WP_Error(
				'unauthorized',
				'User not logged in.',
				array( 'status' => 401 )
			);
		}

		// Check if EDD Recurring is active.
		if ( ! class_exists( 'EDD_Subscription' ) ) {
			return new \WP_Error(
				'service_unavailable',
				'EDD Recurring is not active.',
				array( 'status' => 503 )
			);
		}

		// Load subscription object.
		$subscription = new \EDD_Subscription( $subscription_id );

		if ( ! $subscription || ! $subscription->id ) {
			return new \WP_Error(
				'not_found',
				'Subscription not found.',
				array( 'status' => 404 )
			);
		}

		// Verify user owns the subscription.
		$customer = edd_get_customer_by( 'user_id', $user_id );
		if ( ! $customer || $subscription->customer_id !== $customer->id ) {
			return new \WP_Error(
				'forbidden',
				'You do not have permission to cancel this subscription.',
				array( 'status' => 403 )
			);
		}

		// Verify subscription can be cancelled.
		if ( 'active' !== $subscription->status ) {
			return new \WP_Error(
				'bad_request',
				'This subscription cannot be cancelled.',
				array( 'status' => 400 )
			);
		}

		// Get EDD account page URL.
		$account_page_id = edd_get_option( 'purchase_page' );
		if ( ! $account_page_id ) {
			return new \WP_Error(
				'service_unavailable',
				'Account page not configured.',
				array( 'status' => 503 )
			);
		}

		$account_page_url = get_permalink( $account_page_id );
		if ( ! $account_page_url ) {
			return new \WP_Error(
				'service_unavailable',
				'Account page URL could not be generated.',
				array( 'status' => 503 )
			);
		}

		// Generate nonce the same way EDD Recurring does it.
		// Check EDD Recurring source for exact nonce action.
		$nonce_action = 'edd-recurring-cancel-' . $subscription_id;
		$nonce        = wp_create_nonce( $nonce_action );

		// Get parameters from JSON body (POST request).
		$json_params = $request->get_json_params();
		if ( empty( $json_params ) ) {
			$json_params = array();
		}

		// Get redirect URL from request body if provided, otherwise use account page.
		$redirect_url = isset( $json_params['redirect_url'] ) ? $json_params['redirect_url'] : $request->get_param( 'redirect_url' );
		if ( ! $redirect_url || ! filter_var( $redirect_url, FILTER_VALIDATE_URL ) ) {
			$redirect_url = $account_page_url;
		}

		// Get cancellation reason and custom reason from request body.
		$cancellation_reason = isset( $json_params['cancellation_reason'] ) ? sanitize_text_field( $json_params['cancellation_reason'] ) : sanitize_text_field( $request->get_param( 'cancellation_reason' ) );
		$custom_reason       = isset( $json_params['custom_reason'] ) ? sanitize_textarea_field( $json_params['custom_reason'] ) : sanitize_textarea_field( $request->get_param( 'custom_reason' ) );

		// Store cancellation reason in order meta if provided.
		if ( ! empty( $cancellation_reason ) && ! empty( $subscription->parent_payment_id ) ) {
			$order_id = $subscription->parent_payment_id;

			// Store the reason code.
			edd_update_order_meta( $order_id, '_edd_sl_account_cancellation_reason', $cancellation_reason );

			// Store custom reason if provided.
			if ( ! empty( $custom_reason ) ) {
				edd_update_order_meta( $order_id, '_edd_sl_account_cancellation_custom_reason', $custom_reason );
			} else {
				// Remove custom reason if not provided.
				edd_delete_order_meta( $order_id, '_edd_sl_account_cancellation_custom_reason' );
			}
		}

		// Build cancellation URL with redirect parameter.
		$cancel_url = add_query_arg(
			array(
				'action'          => 'details',
				'subscription_id' => absint( $subscription_id ),
				'edd_action'      => 'cancel_subscription',
				'sub_id'          => absint( $subscription_id ),
				'_wpnonce'        => esc_html( $nonce ),
				'block'           => 1,
				'redirect_to'     => rawurlencode( esc_url_raw( $redirect_url ) ),
			),
			$account_page_url
		);

		return rest_ensure_response(
			array(
				'success'    => true,
				'cancel_url' => $cancel_url,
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
