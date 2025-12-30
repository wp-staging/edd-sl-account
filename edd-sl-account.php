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

namespace dlxplugins\EDD_SL_Account;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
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
			// Include files here if needed.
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
			return 'Hello world';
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
