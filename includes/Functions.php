<?php
/**
 * Helper Functions
 *
 * @package     EDD_SL_Account
 * @since       1.0.0
 *
 * Function Sources:
 * - Local methods: Methods defined in this class
 * - WordPress core: get_current_user_id(), get_the_title()
 * - EDD core: edd_get_users_purchased_products(), edd_get_download_file_url(),
 *   edd_get_customer_by(), edd_get_orders(), edd_get_order_items(),
 *   edd_get_complete_order_statuses(), edd_has_user_purchased(), edd_get_download_files()
 * - EDD Software Licensing: edd_software_licensing()->get_license_keys_of_user(),
 *   edd_software_licensing()->get_download_version()
 * - EDD Recurring: EDD_Recurring_Subscriber class and get_subscriptions() method
 */

namespace DLXPlugins\EDD_SL_Account;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Functions class.
 *
 * Static helper methods for EDD SL Account.
 */
class Functions {

	/**
	 * Get products data for the current user.
	 *
	 * @return array Products array with license summaries and download URLs.
	 */
	public static function get_products_data() {
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		// EDD function: Get customer by user ID.
		$customer = edd_get_customer_by( 'user_id', $user_id );

		if ( ! $customer ) {
			return array();
		}

		// EDD function: Get all orders for this customer.
		$orders = edd_get_orders(
			array(
				'customer_id' => $customer->id,
				'status__in'  => edd_get_complete_order_statuses(),
				'number'      => 999,
				'type'        => 'sale',
			)
		);

		if ( empty( $orders ) ) {
			return array();
		}

		$products_data         = array();
		$processed_product_ids = array(); // Track processed products to avoid duplicates.
		$all_product_ids       = array(); // Track all product IDs found in orders.
		$bundled_product_ids   = array(); // Track products that are part of bundles.

		// First pass: Collect all product IDs from orders and identify bundled products.
		foreach ( $orders as $order ) {
			// EDD function: Get all order items for this order.
			$order_items = edd_get_order_items(
				array(
					'order_id' => $order->id,
				)
			);

			foreach ( $order_items as $order_item ) {
				$product_id = $order_item->product_id;

				// If it's a bundle, extract bundled products and mark them as bundled.
				if ( function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $product_id ) ) {
					$bundled_products = edd_get_bundled_products( $product_id, $order_item->price_id );
					if ( ! empty( $bundled_products ) ) {
						foreach ( $bundled_products as $bundle_item ) {
							// EDD function: Extract product ID from bundle item.
							$bundle_item_id = function_exists( 'edd_get_bundle_item_id' ) ? edd_get_bundle_item_id( $bundle_item ) : absint( explode( '_', $bundle_item )[0] );

							// Mark this product as a bundled product.
							if ( ! in_array( $bundle_item_id, $bundled_product_ids, true ) ) {
								$bundled_product_ids[] = $bundle_item_id;
							}

							// Add to all product IDs list.
							if ( ! in_array( $bundle_item_id, $all_product_ids, true ) ) {
								$all_product_ids[] = $bundle_item_id;
							}
						}
					}
				}

				// Add direct product to list (only if it's not a bundle, bundles are handled separately).
				if ( ! in_array( $product_id, $all_product_ids, true ) ) {
					$all_product_ids[] = $product_id;
				}
			}
		}

		// Second pass: Process each product.
		foreach ( $all_product_ids as $product_id ) {
			// Skip if already processed.
			if ( in_array( $product_id, $processed_product_ids, true ) ) {
				continue;
			}

			// Skip direct purchases if this product is also part of a bundle.
			// We'll show it as a bundled product instead.
			if ( in_array( $product_id, $bundled_product_ids, true ) ) {
				// Check if it's also a bundle itself (bundle can contain other bundles).
				$is_bundle = false;
				if ( function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $product_id ) ) {
					$is_bundle = true;
				}

				// Only skip if it's NOT a bundle itself (if it's a bundle, we still want to show it).
				if ( ! $is_bundle ) {
					continue; // Skip this direct purchase, it will be shown as a bundled product.
				}
			}

			// Check if this product is a bundle.
			$is_bundle        = false;
			$bundled_products = array();
			if ( function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $product_id ) ) {
				$is_bundle = true;
				// EDD function: Get bundled product IDs (without price_id to get all variations).
				$bundled_products = edd_get_bundled_products( $product_id );
			}

			// Local method: Get license summary for this product.
			$license_summary = self::get_license_summary( $product_id, $user_id );

			// Only show products that have at least one active license.
			if ( empty( $license_summary['total'] ) || $license_summary['total'] < 1 || $license_summary['expired'] === $license_summary['total'] ) {
				// If it's a bundle, still check bundled products.
				if ( $is_bundle && ! empty( $bundled_products ) ) {
					// Process bundled products even if bundle itself has no licenses.
					foreach ( $bundled_products as $bundled_product_id ) {
						// Parse bundled product ID (format: "ID" or "ID_priceID").
						$bundled_id_parts = explode( '_', $bundled_product_id );
						$bundled_id       = absint( $bundled_id_parts[0] );

						// Skip if already processed.
						if ( in_array( $bundled_id, $processed_product_ids, true ) ) {
							continue;
						}

						// Get license summary for bundled product.
						$bundled_license_summary = self::get_license_summary( $bundled_id, $user_id );

						// Only include if it has at least one active license.
						if ( ! empty( $bundled_license_summary['total'] ) && $bundled_license_summary['total'] >= 1 && $bundled_license_summary['expired'] !== $bundled_license_summary['total'] ) {
							$bundled_product_data                       = self::build_product_data( $bundled_id, $user_id, $bundled_license_summary );
							$bundled_product_data['is_bundled_product'] = true;
							$bundled_product_data['parent_bundle_id']   = $product_id;
							$bundled_product_data['parent_bundle_name'] = html_entity_decode( get_the_title( $product_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
							$products_data[]                            = $bundled_product_data;
							$processed_product_ids[]                    = $bundled_id;
						}
					}
				}
				continue;
			}

			// Build product data for the bundle or regular product.
			$product_data              = self::build_product_data( $product_id, $user_id, $license_summary );
			$product_data['is_bundle'] = $is_bundle;
			if ( $is_bundle ) {
				$product_data['bundled_product_ids'] = array_map(
					'absint',
					array_map(
						function ( $id ) {
							$parts = explode( '_', $id );
							return $parts[0];
						},
						$bundled_products
					)
				);
			}
			$products_data[]         = $product_data;
			$processed_product_ids[] = $product_id;

			// If it's a bundle, also add bundled products that have licenses.
			if ( $is_bundle && ! empty( $bundled_products ) ) {
				foreach ( $bundled_products as $bundled_product_id ) {
					// Parse bundled product ID (format: "ID" or "ID_priceID").
					$bundled_id_parts = explode( '_', $bundled_product_id );
					$bundled_id       = absint( $bundled_id_parts[0] );

					// Skip if already processed.
					if ( in_array( $bundled_id, $processed_product_ids, true ) ) {
						continue;
					}

					// Get license summary for bundled product.
					$bundled_license_summary = self::get_license_summary( $bundled_id, $user_id );

					// Only include if it has at least one active license.
					if ( ! empty( $bundled_license_summary['total'] ) && $bundled_license_summary['total'] >= 1 && $bundled_license_summary['expired'] !== $bundled_license_summary['total'] ) {
						$bundled_product_data                       = self::build_product_data( $bundled_id, $user_id, $bundled_license_summary );
						$bundled_product_data['is_bundled_product'] = true;
						$bundled_product_data['parent_bundle_id']   = $product_id;
						$bundled_product_data['parent_bundle_name'] = html_entity_decode( get_the_title( $product_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
						$products_data[]                            = $bundled_product_data;
						$processed_product_ids[]                    = $bundled_id;
					}
				}
			}
		}

		return $products_data;
	}

	/**
	 * Build product data array for a given product.
	 *
	 * @since 1.0.0
	 * @param int   $product_id      Product ID.
	 * @param int   $user_id         User ID.
	 * @param array $license_summary  License summary data.
	 * @return array Product data array.
	 */
	private static function build_product_data( $product_id, $user_id, $license_summary ) {
		// Local method: Get the most relevant download URL.
		$download_url = self::get_download_url( $product_id, $user_id );

		// Local method: Get subscription info if EDD Recurring is active.
		$subscription_info = self::get_subscription_info( $product_id, $user_id );

		// Get product version if EDD Software Licensing is active.
		$version = null;
		if ( function_exists( 'edd_software_licensing' ) ) {
			// EDD Software Licensing function: Get download version.
			$version = edd_software_licensing()->get_download_version( $product_id );
		}

		// Get product post object for slug.
		$product_post = get_post( $product_id );

		return array(
			'id'                         => absint( $product_id ),
			'name'                       => html_entity_decode( get_the_title( $product_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), // WordPress core function: Decode HTML entities.
			'slug'                       => $product_post ? sanitize_title( $product_post->post_name ) : '',
			'download_id'                => absint( $product_id ),
			'license_count'              => absint( $license_summary['total'] ),
			'active_license_count'       => absint( $license_summary['active'] ),
			'expired_license_count'      => absint( $license_summary['expired'] ),
			'download_url'               => esc_url_raw( $download_url ),
			'has_subscription'           => ! empty( $subscription_info ),
			'subscription_id'            => isset( $subscription_info['id'] ) ? absint( $subscription_info['id'] ) : null,
			'subscription_status'        => isset( $subscription_info['status'] ) ? esc_html( $subscription_info['status'] ) : null,
			'subscription_purchase_date' => isset( $subscription_info['purchase_date'] ) ? esc_html( $subscription_info['purchase_date'] ) : null,
			'version'                    => esc_html( $version ),
		);
	}

	/**
	 * Get license summary for a product.
	 *
	 * @param int $product_id Product ID.
	 * @param int $user_id    User ID.
	 * @return array License summary counts.
	 */
	public static function get_license_summary( $product_id, $user_id ) {
		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return array(
				'total'   => 0,
				'active'  => 0,
				'expired' => 0,
			);
		}

		// EDD Software Licensing function: Get all licenses for this product and user.
		$licenses = edd_software_licensing()->get_license_keys_of_user(
			$user_id,
			$product_id,
			'any',
			true // Include child licenses.
		);

		$summary = array(
			'total'   => count( $licenses ),
			'active'  => 0,
			'expired' => 0,
		);

		foreach ( $licenses as $license ) {
			$status = $license->status;
			if ( 'active' === $status ) {
				++$summary['active'];
			} elseif ( 'expired' === $status ) {
				++$summary['expired'];
			}
		}

		return $summary;
	}

	/**
	 * Get subscription info for a product.
	 *
	 * @param int $product_id Product ID.
	 * @param int $user_id    User ID.
	 * @return array|false Subscription info or false.
	 */
	public static function get_subscription_info( $product_id, $user_id ) {
		// Check if EDD Recurring is active.
		if ( ! class_exists( 'EDD_Recurring_Subscriber' ) ) {
			return false;
		}

		// EDD Recurring class: Get subscriber object for this user.
		$subscriber = new \EDD_Recurring_Subscriber( $user_id, true );

		// EDD Recurring method: Get user subscriptions for this product with active status.
		$subscriptions = $subscriber->get_subscriptions( $product_id, array( 'active' ) );

		if ( empty( $subscriptions ) ) {
			return false;
		}

		// Get the most recently renewed subscription.
		usort(
			$subscriptions,
			function ( $a, $b ) {
				$date_a = isset( $a->expiration ) ? strtotime( $a->expiration ) : 0;
				$date_b = isset( $b->expiration ) ? strtotime( $b->expiration ) : 0;
				return $date_b - $date_a;
			}
		);

		$latest = $subscriptions[0];

		// Format the purchase/creation date.
		$purchase_date = null;
		if ( ! empty( $latest->created ) ) {
			$purchase_date = gmdate( 'Y-m-d', strtotime( $latest->created ) );
		}

		return array(
			'id'            => absint( $latest->id ),
			'status'        => esc_html( $latest->status ),
			'purchase_date' => esc_html( $purchase_date ),
		);
	}

	/**
	 * Get the most relevant download URL for a product.
	 *
	 * Uses real EDD functions to determine the best download link.
	 *
	 * @param int $product_id Product ID.
	 * @param int $user_id    User ID.
	 * @return string|false Download URL or false if none available.
	 */
	public static function get_download_url( $product_id, $user_id ) {
		// 1. Check for active subscriptions first (EDD Recurring).
		if ( class_exists( 'EDD_Recurring_Subscriber' ) ) {
			// EDD Recurring class: Get subscriber object for this user.
			$subscriber = new \EDD_Recurring_Subscriber( $user_id, true );

			// EDD Recurring method: Get user subscriptions for this product with active status.
			$subscriptions = $subscriber->get_subscriptions( $product_id, array( 'active' ) );

			if ( ! empty( $subscriptions ) ) {
				// Sort by expiration date, newest first.
				usort(
					$subscriptions,
					function ( $a, $b ) {
						$date_a = isset( $a->expiration ) ? strtotime( $a->expiration ) : 0;
						$date_b = isset( $b->expiration ) ? strtotime( $b->expiration ) : 0;
						return $date_b - $date_a;
					}
				);

				$latest_subscription = $subscriptions[0];
				$payment_id          = isset( $latest_subscription->parent_payment_id )
					? $latest_subscription->parent_payment_id
					: 0;

				if ( $payment_id ) {
					// EDD function: Get order object from payment ID.
					$order = edd_get_order( $payment_id );

					if ( $order ) {
						// EDD function: Get order items for this product.
						$order_items = edd_get_order_items(
							array(
								'order_id'   => $order->id,
								'product_id' => $product_id,
							)
						);

						if ( ! empty( $order_items ) ) {
							$order_item = $order_items[0];

							// EDD function: Get download files for this product and price ID.
							$files = edd_get_download_files( $product_id, $order_item->price_id );

							if ( ! empty( $files ) ) {
								// Get the first file key.
								$file_keys = array_keys( $files );
								$file_key  = $file_keys[0];

								// EDD function: Get download URL using the order item object.
								// First parameter: Order_Item object, second: email, third: filekey.
								$download_url = edd_get_download_file_url(
									$order_item,
									$order->email,
									$file_key
								);

								if ( $download_url ) {
									return $download_url;
								}
							}
						}
					}
				}
			}
		}

		// 2. Check for latest purchase/order.
		// EDD function: Get customer by user ID.
		$customer = edd_get_customer_by( 'user_id', $user_id );

		if ( ! $customer ) {
			return false;
		}

		// EDD function: Get orders for this customer.
		$orders = edd_get_orders(
			array(
				'customer_id' => $customer->id,
				'status__in'  => edd_get_complete_order_statuses(), // EDD function.
				'number'      => 999,
				'type'        => 'sale',
			)
		);

		$product_order_items = array();
		$bundle_order_items  = array();

		foreach ( $orders as $order ) {
			// EDD function: Get all order items for this order.
			$order_items = edd_get_order_items(
				array(
					'order_id' => $order->id,
				)
			);

			foreach ( $order_items as $order_item ) {
				// Check if this order item is for the product directly.
				if ( (int) $order_item->product_id === (int) $product_id ) {
					$product_order_items[] = array(
						'order'      => $order,
						'order_item' => $order_item,
					);
				} elseif ( function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $order_item->product_id ) ) {
					// Check if this order item is a bundle that contains the product.
					$bundled_products = edd_get_bundled_products( $order_item->product_id, $order_item->price_id );
					if ( ! empty( $bundled_products ) ) {
						foreach ( $bundled_products as $bundle_item ) {
							// EDD function: Extract product ID from bundle item.
							$bundle_item_id = function_exists( 'edd_get_bundle_item_id' ) ? edd_get_bundle_item_id( $bundle_item ) : absint( explode( '_', $bundle_item )[0] );

							if ( (int) $bundle_item_id === (int) $product_id ) {
								// EDD function: Extract price ID from bundle item (may be null for products without variations).
								$bundle_item_price_id = function_exists( 'edd_get_bundle_item_price_id' ) ? edd_get_bundle_item_price_id( $bundle_item ) : ( isset( explode( '_', $bundle_item )[1] ) ? absint( explode( '_', $bundle_item )[1] ) : null );
								if ( null === $bundle_item_price_id ) {
									$bundle_item_price_id = false;
								}

								$bundle_order_items[] = array(
									'order'                => $order,
									'bundle_order_item'    => $order_item,
									'bundle_item'          => $bundle_item, // Store the bundle item string (e.g., "13" or "13_2").
									'bundle_item_id'       => $bundle_item_id,
									'bundle_item_price_id' => $bundle_item_price_id,
								);
								break; // Found in this bundle, no need to check other bundled products.
							}
						}
					}
				}
			}
		}

		// First, try direct product purchases.
		if ( ! empty( $product_order_items ) ) {
			// Sort by date created, newest first.
			usort(
				$product_order_items,
				function ( $a, $b ) {
					return strtotime( $b['order']->date_created ) - strtotime( $a['order']->date_created );
				}
			);

			$latest     = $product_order_items[0];
			$order_item = $latest['order_item'];
			$order      = $latest['order'];

			// EDD function: Get download files for this product and price ID.
			$files = edd_get_download_files( $product_id, $order_item->price_id );

			if ( ! empty( $files ) ) {
				// Get the first file key.
				$file_keys = array_keys( $files );
				$file_key  = $file_keys[0];

				// EDD function: Get download URL using the order item object.
				$download_url = edd_get_download_file_url(
					$order_item,
					$order->email,
					$file_key
				);

				if ( $download_url ) {
					return $download_url;
				}
			}
		}

		// Second, try bundled product purchases.
		if ( ! empty( $bundle_order_items ) ) {
			// Sort by date created, newest first.
			usort(
				$bundle_order_items,
				function ( $a, $b ) {
					return strtotime( $b['order']->date_created ) - strtotime( $a['order']->date_created );
				}
			);

			$latest               = $bundle_order_items[0];
			$bundle_order_item    = $latest['bundle_order_item'];
			$bundle_item          = $latest['bundle_item']; // Bundle item string (e.g., "13" or "13_2").
			$bundle_item_id       = $latest['bundle_item_id'];
			$bundle_item_price_id = $latest['bundle_item_price_id'];
			$order                = $latest['order'];

			// EDD function: Get download files for the bundled product using extracted product ID.
			$files = edd_get_download_files( $bundle_item_id, $bundle_item_price_id );

			if ( ! empty( $files ) ) {
				$file_keys = array_keys( $files );
				$file_key  = $file_keys[0];

				// EDD function: Get download URL for bundled product.
				// Pass order object, bundle item string, price ID, and bundle order item.
				// This matches how EDD generates URLs for bundled products.
				$download_url = edd_get_download_file_url(
					$order,
					$order->email,
					$file_key,
					$bundle_item,
					$bundle_item_price_id,
					$bundle_order_item
				);

				if ( $download_url ) {
					return $download_url;
				}
			}
		}

		return false;
	}

	/**
	 * Get all licenses data for the current user.
	 *
	 * @return array Licenses array with product and license details.
	 */
	public static function get_licenses_data() {
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		// Check if EDD Software Licensing is active.
		if ( ! function_exists( 'edd_software_licensing' ) ) {
			return array();
		}

		// EDD Software Licensing function: Get all licenses for this user.
		$licenses = \edd_software_licensing()->get_license_keys_of_user(
			$user_id,
			0, // All products.
			'any', // All statuses.
			true // Include child licenses.
		);

		if ( ! $licenses ) {
			return array();
		}

		$licenses_data = array();

		foreach ( $licenses as $license ) {
			// Skip parent licenses that are bundles (we only want to show child licenses for bundles).
			if ( $license->parent <= 0 && function_exists( 'edd_is_bundled_product' ) && edd_is_bundled_product( $license->download_id ) ) {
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
					// Parent is a bundle, include this child license (it's for a bundled product).
				} else {
					// Can't determine parent type, skip child license to be safe.
					continue;
				}
			}

			$expiration      = $license->expiration;
			$expiration_date = null;

			if ( $expiration && ! $license->is_lifetime ) {
				$expiration_date = gmdate( 'Y-m-d', $expiration );
			}

			// Get product name (without price variation name).
			$product_name = html_entity_decode( get_the_title( $license->download_id ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ); // WordPress core function: Decode HTML entities.

			// Check if license has available upgrades.
			// EDD Software Licensing function: Check if license has available upgrade paths.
			// Note: Child licenses typically don't have upgrades, but check anyway.
			$has_upgrades = false;
			if ( function_exists( 'edd_sl_license_has_upgrades' ) && $license->parent <= 0 ) {
				// Only check upgrades for parent licenses (child licenses don't have upgrades).
				$has_upgrades = edd_sl_license_has_upgrades( $license->ID );
			}

			// Check if this license is part of a bundle.
			$is_bundle_license = false;
			if ( $license->parent > 0 ) {
				// Get parent license to check if it's a bundle.
				$parent_license = \edd_software_licensing()->get_license( $license->parent );
				if ( $parent_license && function_exists( 'edd_is_bundled_product' ) ) {
					$is_bundle_license = edd_is_bundled_product( $parent_license->download_id );
				}
			}

			$licenses_data[] = array(
				'id'                => absint( $license->ID ),
				'key'               => esc_html( $license->license_key ),
				'status'            => esc_html( $license->status ),
				'activation_count'  => absint( $license->activation_count ),
				'activation_limit'  => absint( $license->activation_limit ),
				'expiration_date'   => esc_html( $expiration_date ),
				'is_lifetime'       => boolval( $license->is_lifetime ),
				'product_id'        => absint( $license->download_id ),
				'product_name'      => esc_html( $product_name ),
				'price_id'          => absint( $license->price_id ),
				'has_upgrades'      => boolval( $has_upgrades ),
				'parent_license_id' => $license->parent > 0 ? absint( $license->parent ) : null,
				'is_bundle_license' => boolval( $is_bundle_license ),
			);
		}

		return $licenses_data;
	}

	/**
	 * Get orders data for the current user.
	 *
	 * @return array Orders array with order details.
	 */
	public static function get_orders_data() {
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		// EDD function: Get customer by user ID.
		$customer = edd_get_customer_by( 'user_id', $user_id );

		if ( ! $customer ) {
			return array();
		}

		// EDD function: Get orders for this customer.
		$orders = edd_get_orders(
			array(
				'customer_id'    => $customer->id,
				'type'           => 'sale',
				'status__not_in' => array( 'trash', 'abandoned' ),
				'number'         => 999999, // Get all orders.
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		if ( empty( $orders ) ) {
			return array();
		}

		$orders_data = array();

		foreach ( $orders as $order ) {
			// Get order number with prefix/postfix if sequential numbers are enabled.
			$order_number = $order->get_number();

			// Format order date as ISO 8601.
			// EDD stores date_created as a string (MySQL datetime format: 'Y-m-d H:i:s').
			// Convert to ISO 8601 format ('Y-m-d\TH:i:s') by replacing space with 'T'.
			$order_date = $order->date_created;
			if ( is_string( $order_date ) ) {
				// Convert MySQL datetime (Y-m-d H:i:s) to ISO 8601 (Y-m-d\TH:i:s).
				$date_iso = str_replace( ' ', 'T', $order_date );
			} else {
				// If it's a DateTime object, format it.
				$date_iso = $order_date->format( 'Y-m-d\TH:i:s' );
			}

			// EDD functions: Format order total with currency.
			$total_formatted = html_entity_decode(
				edd_currency_filter( edd_format_amount( $order->total ) ),
				ENT_QUOTES | ENT_HTML5
			);

			// Map EDD order status to display-friendly label.
			$status_map = array(
				'complete'   => 'Completed',
				'pending'    => 'Pending',
				'processing' => 'Processing',
				'failed'     => 'Failed',
				'refunded'   => 'Refunded',
				'cancelled'  => 'Cancelled',
			);

			$status_label = isset( $status_map[ $order->status ] )
				? $status_map[ $order->status ]
				: ucfirst( $order->status );

			// EDD function: Get receipt page URL.
			$details_url = edd_get_receipt_page_uri( $order->id );

			// EDD Pro function: Get invoice URL (if Invoices addon is active).
			$invoice_url = '';
			if ( function_exists( 'edd_invoices_get_invoice_url' ) ) {
				$invoice_url = edd_invoices_get_invoice_url( $order->id );
			}

			$orders_data[] = array(
				'id'           => absint( $order->id ),
				'order_number' => esc_html( $order_number ),
				'date'         => esc_html( $date_iso ),
				'total'        => esc_html( $total_formatted ),
				'status'       => esc_html( $order->status ),
				'status_label' => esc_html( $status_label ),
				'details_url'  => esc_url_raw( $details_url ),
				'invoice_url'  => esc_url_raw( $invoice_url ),
			);
		}

		return $orders_data;
	}

	/**
	 * Get subscriptions data for the current user.
	 *
	 * @return array Subscriptions array with subscription details.
	 */
	public static function get_subscriptions_data() {
		// WordPress core function.
		$user_id = get_current_user_id();

		if ( ! $user_id ) {
			return array();
		}

		// Check if EDD Recurring is active.
		if ( ! class_exists( 'EDD_Recurring_Subscriber' ) ) {
			return array();
		}

		// EDD Recurring class: Get subscriber object for this user.
		$subscriber = new \EDD_Recurring_Subscriber( $user_id, true );

		if ( ! $subscriber || ! $subscriber->id ) {
			return array();
		}

		// EDD Recurring method: Get all subscriptions for this subscriber.
		$subscriptions = $subscriber->get_subscriptions(
			0,
			array( 'active', 'expired', 'cancelled', 'failing', 'trialling', 'pending' )
		);

		if ( empty( $subscriptions ) ) {
			return array();
		}

		$subscriptions_data = array();

		foreach ( $subscriptions as $subscription ) {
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

			// Get subscription details URL.
			$details_url = '';
			if ( function_exists( 'edd_get_recurring_subscription_cancel_url' ) ) {
				// Try to get account page URL from EDD Recurring.
				$account_page = edd_get_option( 'purchase_page' );
				if ( $account_page ) {
					$details_url = get_permalink( $account_page );
				}
			}

			// Check if subscription can be cancelled.
			$can_cancel = false;
			if ( 'active' === $subscription->status ) {
				$can_cancel = true;
			}

			$subscriptions_data[] = array(
				'id'                  => absint( $subscription->id ),
				'subscription_number' => sanitize_text_field( (string) $subscription->id ),
				'product_id'          => absint( $product_id ),
				'product_name'        => esc_html( $product_name ),
				'price'               => esc_html( $price_formatted ),
				'original_price'      => esc_html( $original_price_formatted ),
				'discount_amount'     => esc_html( $discount_amount ),
				'has_discount'        => boolval( $has_discount ),
				'interval'            => esc_html( $interval ),
				'price_display'       => esc_html( $price_formatted . ' / ' . $interval ),
				'status'              => $subscription->status,
				'renewal_date'        => esc_html( $renewal_date ),
				'expiration_date'     => esc_html( $expiration_date ),
				'details_url'         => $details_url,
				'can_cancel'          => boolval( $can_cancel ),
			);
		}

		return $subscriptions_data;
	}
}
