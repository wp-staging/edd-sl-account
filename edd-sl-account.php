<?php
/**
 * Plugin Name:     EDD SL Account
 * Plugin URI:      https://example.com/edd-sl-account
 * Description:     Account management for Easy Digital Downloads Software Licensing
 * Version:         1.0.0
 * Author:          Your Name
 * Author URI:      https://example.com
 * Text Domain:     edd-sl-account
 *
 * @package         EDD_SL_Account
 */

namespace DLXPlugins\EDD_SL_Account;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load Composer autoloader.
if ( file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/vendor/autoload.php';
}

if ( ! class_exists( 'EDD_SL_Account' ) ) {

	/**
	 * Main EDD_SL_Account class.
	 *
	 * @since       1.0.0
	 */
	class EDD_SL_Account {

		/**
		 * @var         EDD_SL_Account $instance The one true EDD_SL_Account
		 * @since       1.0.0
		 */
		private static $instance;

		/**
		 * Get active instance.
		 *
		 * @access      public
		 * @since       1.0.0
		 * @return      object self::$instance The one true EDD_SL_Account
		 */
		public static function instance() {
			if ( ! self::$instance ) {
				self::$instance = new self();
				self::$instance->setup_constants();
				self::$instance->includes();
				self::$instance->hooks();
			}

			return self::$instance;
		}

		/**
		 * Setup plugin constants.
		 *
		 * @access      private
		 * @since       1.0.0
		 * @return      void
		 */
		private function setup_constants() {

			// Plugin name.
			define( 'EDD_SL_ACCOUNT_NAME', 'EDD SL Account' );

			// Plugin version.
			define( 'EDD_SL_ACCOUNT_VER', '1.0.0' );

			// Plugin path.
			define( 'EDD_SL_ACCOUNT_DIR', plugin_dir_path( __FILE__ ) );

			// Plugin URL.
			define( 'EDD_SL_ACCOUNT_URL', plugin_dir_url( __FILE__ ) );
		}

		/**
		 * Include necessary files.
		 *
		 * @access      private
		 * @since       1.0.0
		 * @return      void
		 */
		private function includes() {
			// API class is autoloaded via Composer.
		}

		/**
		 * Setup hooks.
		 *
		 * @access      private
		 * @since       1.0.0
		 * @return      void
		 */
		private function hooks() {
			add_shortcode( 'edd_sl_account', array( $this, 'edd_sl_account_shortcode' ) );
			add_action( 'rest_api_init', array( $this, 'register_api_routes' ) );
		}

		/**
		 * Register REST API routes.
		 *
		 * @access      public
		 * @since       1.0.0
		 * @return      void
		 */
		public function register_api_routes() {
			$api = new \DLXPlugins\EDD_SL_Account\API();
			$api->register_routes();
		}

		/**
		 * EDD SL Account shortcode callback.
		 *
		 * @access      public
		 * @since       1.0.0
		 * @param       array $atts Shortcode attributes.
		 * @return      string Shortcode output.
		 */
		public function edd_sl_account_shortcode( $atts ) {
			// Enqueue scripts and styles.
			wp_enqueue_script(
				'edd-sl-account',
				EDD_SL_ACCOUNT_URL . 'assets/build/js/main.js',
				array(),
				EDD_SL_ACCOUNT_VER,
				true
			);

			wp_enqueue_style(
				'edd-sl-account',
				EDD_SL_ACCOUNT_URL . 'assets/build/css/main.css',
				array(),
				EDD_SL_ACCOUNT_VER
			);

			// Get products, licenses, orders, and subscriptions data using helper class.
			$data = array(
				'products'      => Functions::get_products_data(),
				'licenses'      => Functions::get_licenses_data(),
				'orders'        => Functions::get_orders_data(),
				'subscriptions' => Functions::get_subscriptions_data(),
				'api_nonce'     => wp_create_nonce( 'wp_rest' ),
				'api_url'       => rest_url( 'edd-sl-account/v1' ),
				'checkout_url'  => edd_get_checkout_uri(), // EDD function: Get checkout page URL.
			);

			// Localize script with data.
			wp_localize_script(
				'edd-sl-account',
				'edd_sl_account',
				$data
			);

			// Return the container div for React to mount to.
			return '<div data-edd-sl-account-app></div>';
		}
	}
} // End if class_exists check.

// Get EDD_SL_Account running.
add_action(
	'plugins_loaded',
	function () {
		return EDD_SL_Account::instance();
	}
);
