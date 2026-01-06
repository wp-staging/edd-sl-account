<?php
/**
 * Plugin Name:     EDD SL Account
 * Plugin URI:      https://github.com/dlxplugins/edd-sl-account
 * Description:     Account management for Easy Digital Downloads Software Licensing and Recurring.
 * Version:         1.0.9
 * Author:          DLX Plugins
 * Author URI:      https://dlxplugins.com
 * Text Domain:     edd-sl-account
 * Requires Plugins: edd-software-licensing, edd-recurring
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
			define( 'EDD_SL_ACCOUNT_VER', '1.0.9' );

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
			// Handle redirect after subscription cancellation.
			add_filter( 'edd_recurring_cancellation_redirect', array( $this, 'handle_cancellation_redirect' ), 10, 1 );
			// Capture subscription ID when cancellation happens.
			add_action( 'edd_subscription_cancelled', array( $this, 'capture_cancelling_subscription' ), 5, 1 );
			// Append cancellation reason to cancellation email.
			add_filter( 'edd_recurring_subscription_cancelled_message', array( $this, 'append_cancellation_reason_to_email' ), 10, 1 );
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
		public function edd_sl_account_shortcode( $atts = array() ) {
			// Parse shortcode attributes.
			$atts = shortcode_atts(
				array(
					'primary_color' => '', // Primary color for the dashboard.
				),
				$atts,
				'edd_sl_account'
			);
			// Make sure user is logged in.
			if ( ! is_user_logged_in() ) {
				return '';
			}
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

			// Get current page URL for redirect after subscription cancellation.
			global $wp;
			$current_url = home_url( add_query_arg( array(), $wp->request ) );
			// If we're on a page, use the page permalink.
			if ( is_page() ) {
				$current_url = get_permalink();
			}

			// Only pass API configuration. All data is loaded via REST API.
			$data = array(
				'api_nonce'    => wp_create_nonce( 'wp_rest' ),
				'api_url'      => rest_url( 'edd-sl-account/v1' ),
				'checkout_url' => edd_get_checkout_uri(), // EDD function: Get checkout page URL.
				'current_url'  => $current_url, // Current page URL for redirect after cancellation.
			);

			// Localize script with data.
			wp_localize_script(
				'edd-sl-account',
				'edd_sl_account',
				$data
			);

			// Build container div with optional inline style for primary color.
			$style = '';
			if ( ! empty( $atts['primary_color'] ) ) {
				$primary_color = sanitize_text_field( $atts['primary_color'] );
				$style         = ' style="--edd-sl-primary-color: ' . esc_attr( $primary_color ) . ';"';
			}

			return '<div data-edd-sl-account-app' . $style . '></div>';
		}

		/**
		 * Handle redirect after subscription cancellation.
		 *
		 * @param string $redirect Default redirect URL.
		 * @param object $subscription Subscription object.
		 * @return string Redirect URL.
		 */
		public function handle_cancellation_redirect( $redirect ) {
			// Check if redirect_to parameter is in the URL.
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- This is a redirect URL parameter, not a form submission.
			$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';

			if ( ! empty( $redirect_to ) && filter_var( $redirect_to, FILTER_VALIDATE_URL ) ) {
				// Remove query args that EDD adds and add our redirect.
				$redirect = remove_query_arg( array( '_wpnonce', 'edd_action', 'sub_id', 'block', 'redirect_to' ), $redirect_to );
				// Add success message parameter.
				$redirect = add_query_arg( array( 'edd-message' => 'cancelled' ), $redirect );
				$redirect = esc_url_raw( $redirect );
			}

			return $redirect;
		}

		/**
		 * Store subscription ID when cancellation happens.
		 *
		 * @var int|null
		 */
		private static $cancelling_subscription_id = null;

		/**
		 * Append cancellation reason to cancellation email.
		 *
		 * @param string $message Email message.
		 * @return string Modified email message with cancellation reason.
		 */
		public function append_cancellation_reason_to_email( $message ) {
			// Get subscription ID from static variable set by action hook.
			$subscription_id = self::$cancelling_subscription_id;
			if ( ! $subscription_id || ! class_exists( 'EDD_Subscription' ) ) {
				return $message;
			}

			// Get subscription object.
			$subscription = new \EDD_Subscription( $subscription_id );
			if ( ! $subscription || ! $subscription->id ) {
				return $message;
			}

			// Get order ID from subscription.
			$order_id = $subscription->parent_payment_id;
			if ( ! $order_id ) {
				return $message;
			}

			// Get cancellation reason from order meta.
			$cancellation_reason = edd_get_order_meta( $order_id, '_edd_sl_account_cancellation_reason', true );
			if ( empty( $cancellation_reason ) ) {
				return $message;
			}

			// Map reason codes to human-readable text.
			$reason_labels = array(
				'no-longer-need'       => __( 'I no longer need the product.', 'edd-sl-account' ),
				'not-working'          => __( "The product isn't working for me.", 'edd-sl-account' ),
				'support-unresponsive' => __( "Documentation or support wasn't responsive.", 'edd-sl-account' ),
				'too-expensive'        => __( 'Product is too expensive.', 'edd-sl-account' ),
				'other'                => __( 'Other', 'edd-sl-account' ),
			);

			$reason_text = isset( $reason_labels[ $cancellation_reason ] ) ? $reason_labels[ $cancellation_reason ] : $cancellation_reason;

			// Get custom reason if "other" was selected.
			$custom_reason = '';
			if ( 'other' === $cancellation_reason ) {
				$custom_reason = edd_get_order_meta( $order_id, '_edd_sl_account_cancellation_custom_reason', true );
			}

			// Build reason text.
			$reason_section = "\n\n" . esc_html__( 'Cancellation Reason:', 'edd-sl-account' ) . ' ' . esc_html( $reason_text );
			if ( ! empty( $custom_reason ) ) {
				$reason_section .= "\n" . esc_html__( 'Additional Details:', 'edd-sl-account' ) . ' ' . esc_html( $custom_reason );
			}

			// Append to message.
			$message .= $reason_section;

			return $message;
		}

		/**
		 * Capture subscription ID when cancellation happens.
		 *
		 * @param int               $subscription_id Subscription ID.
		 * @param \EDD_Subscription $subscription   Subscription object.
		 * @return void
		 */
		public function capture_cancelling_subscription( $subscription_id ) {
			self::$cancelling_subscription_id = $subscription_id;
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
