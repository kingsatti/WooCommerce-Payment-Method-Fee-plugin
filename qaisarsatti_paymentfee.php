<?php
/**
 * Plugin Name: Qaisar Satti Payment Method Fee
 * Plugin URI: https://store.qaisarsatti.com/download/free-woocommerce-payment-method-fee-plugin/
 * Description: Adds an offline payment method to WooCommerce that charges an extra fee (fixed or percentage) when the customer chooses it.
 * Version: 1.1.0
 * Requires Plugins: woocommerce
 * Text Domain: qaisarsatti-paymentfee
 * Author: Qaisar Satti
 * Author URI: https://store.qaisarsatti.com
 * License: GPLv2 or later
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action( 'admin_notices', 'qaisarsatti_paymentfee_admin_notice' );
function qaisarsatti_paymentfee_admin_notice() {
	if ( ! class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Payment Method Fee is inactive.', 'qaisarsatti-paymentfee' ) . '</strong> ' . esc_html__( 'Please install and activate WooCommerce.', 'qaisarsatti-paymentfee' ) . '</p></div>';
	}
}

add_action( 'plugins_loaded', 'qaisarsatti_paymentfee_init' );
function qaisarsatti_paymentfee_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}

	class Qaisarsatti_Payment_Fee_Gateway extends WC_Payment_Gateway {

		public $instructions;

		public function __construct() {
			$this->id                 = 'qaisarsatti_payment_fee';
			$this->has_fields         = false;
			$this->method_title       = __( 'Payment with Fee', 'qaisarsatti-paymentfee' );
			$this->method_description = __( 'Take orders and collect payment offline, with an extra fee for this payment method.', 'qaisarsatti-paymentfee' );

			$this->init_form_fields();
			$this->init_settings();

			$this->title        = $this->get_option( 'title' );
			$this->description  = $this->get_option( 'description' );
			$this->instructions = $this->get_option( 'instructions' );

			add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
			add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );
		}

		public function init_form_fields() {
			$this->form_fields = array(
				'enabled'      => array(
					'title'   => __( 'Enable/Disable', 'qaisarsatti-paymentfee' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable Payment with Fee', 'qaisarsatti-paymentfee' ),
					'default' => 'no',
				),
				'title'        => array(
					'title'       => __( 'Title', 'qaisarsatti-paymentfee' ),
					'type'        => 'text',
					'description' => __( 'The name the customer sees at checkout.', 'qaisarsatti-paymentfee' ),
					'default'     => __( 'Pay Offline', 'qaisarsatti-paymentfee' ),
					'desc_tip'    => true,
				),
				'description'  => array(
					'title'   => __( 'Description', 'qaisarsatti-paymentfee' ),
					'type'    => 'textarea',
					'default' => __( 'Pay for your order offline. An extra fee applies to this payment method.', 'qaisarsatti-paymentfee' ),
				),
				'instructions' => array(
					'title'   => __( 'Instructions', 'qaisarsatti-paymentfee' ),
					'type'    => 'textarea',
					'description' => __( 'Shown on the thank-you page.', 'qaisarsatti-paymentfee' ),
					'default' => __( 'Thank you for your order. We will contact you with the payment details.', 'qaisarsatti-paymentfee' ),
					'desc_tip'    => true,
				),
				'fee_label'    => array(
					'title'   => __( 'Fee label', 'qaisarsatti-paymentfee' ),
					'type'    => 'text',
					'default' => __( 'Payment fee', 'qaisarsatti-paymentfee' ),
				),
				'fee_type'     => array(
					'title'   => __( 'Fee type', 'qaisarsatti-paymentfee' ),
					'type'    => 'select',
					'default' => 'fixed',
					'options' => array(
						'fixed'   => __( 'Fixed amount', 'qaisarsatti-paymentfee' ),
						'percent' => __( 'Percentage of order total', 'qaisarsatti-paymentfee' ),
					),
				),
				'fee_amount'   => array(
					'title'       => __( 'Fee amount', 'qaisarsatti-paymentfee' ),
					'type'        => 'price',
					'description' => __( 'A fixed amount, or a percentage such as 2.5. Use 0 for no fee.', 'qaisarsatti-paymentfee' ),
					'default'     => '0',
					'desc_tip'    => true,
				),
			);
		}

		/**
		 * The fee for a cart, based on its products and shipping.
		 */
		public function get_fee( $cart ) {
			$amount = max( 0, (float) wc_format_decimal( $this->get_option( 'fee_amount' ) ) );
			if ( 'percent' === $this->get_option( 'fee_type' ) ) {
				$amount = ( (float) $cart->get_cart_contents_total() + (float) $cart->get_shipping_total() ) * $amount / 100;
			}
			return round( $amount, wc_get_price_decimals() );
		}

		public function thankyou_page() {
			if ( $this->instructions ) {
				echo wp_kses_post( wpautop( wptexturize( $this->instructions ) ) );
			}
		}

		public function process_payment( $order_id ) {
			$order = wc_get_order( $order_id );

			// Payment is collected offline, so hold the order until it arrives.
			$order->update_status( 'on-hold', __( 'Awaiting offline payment.', 'qaisarsatti-paymentfee' ) );
			wc_reduce_stock_levels( $order_id );
			WC()->cart->empty_cart();

			return array(
				'result'   => 'success',
				'redirect' => $this->get_return_url( $order ),
			);
		}
	}
}

add_filter( 'woocommerce_payment_gateways', 'qaisarsatti_paymentfee_register' );
function qaisarsatti_paymentfee_register( $gateways ) {
	$gateways[] = 'Qaisarsatti_Payment_Fee_Gateway';
	return $gateways;
}

// Add the fee to the cart when the customer chooses this payment method.
add_action( 'woocommerce_cart_calculate_fees', 'qaisarsatti_paymentfee_add_fee' );
function qaisarsatti_paymentfee_add_fee( $cart ) {
	if ( ! WC()->session || 'qaisarsatti_payment_fee' !== WC()->session->get( 'chosen_payment_method' ) ) {
		return;
	}
	$gateways = WC()->payment_gateways()->payment_gateways();
	if ( empty( $gateways['qaisarsatti_payment_fee'] ) || 'yes' !== $gateways['qaisarsatti_payment_fee']->enabled ) {
		return;
	}
	$gateway = $gateways['qaisarsatti_payment_fee'];
	$fee     = $gateway->get_fee( $cart );
	if ( $fee > 0 ) {
		$cart->add_fee( $gateway->get_option( 'fee_label' ), $fee );
	}
}

// Recalculate the checkout totals when the customer switches payment method.
// Priority 20: WooCommerce registers wc-checkout on wp_enqueue_scripts at 10.
add_action( 'wp_enqueue_scripts', 'qaisarsatti_paymentfee_checkout_script', 20 );
function qaisarsatti_paymentfee_checkout_script() {
	if ( function_exists( 'is_checkout' ) && is_checkout() ) {
		wp_add_inline_script( 'wc-checkout', "jQuery( function( $ ) { $( 'form.checkout' ).on( 'change', 'input[name=\"payment_method\"]', function() { $( document.body ).trigger( 'update_checkout' ); } ); } );" );
	}
}

// Show the payment method in the Checkout block.
add_action( 'woocommerce_blocks_payment_method_type_registration', 'qaisarsatti_paymentfee_blocks_register' );
function qaisarsatti_paymentfee_blocks_register( $registry ) {

	class Qaisarsatti_Payment_Fee_Blocks extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {

		protected $name = 'qaisarsatti_payment_fee';

		public function initialize() {
			$this->settings = get_option( 'woocommerce_qaisarsatti_payment_fee_settings', array() );
		}

		public function is_active() {
			return 'yes' === $this->get_setting( 'enabled' );
		}

		public function get_payment_method_script_handles() {
			wp_register_script(
				'qaisarsatti-paymentfee-blocks',
				plugins_url( 'assets/checkout-block.js', __FILE__ ),
				array( 'wc-blocks-registry', 'wc-settings', 'wc-blocks-data-store', 'wc-blocks-checkout', 'wp-data', 'wp-element', 'wp-html-entities' ),
				'1.1.0',
				true
			);
			return array( 'qaisarsatti-paymentfee-blocks' );
		}

		public function get_payment_method_data() {
			return array(
				'title'       => $this->get_setting( 'title' ),
				'description' => $this->get_setting( 'description' ),
			);
		}
	}

	$registry->register( new Qaisarsatti_Payment_Fee_Blocks() );
}

// The Checkout block only saves the chosen payment method when the order is placed,
// so its script reports each change here to add or remove the fee in the totals.
add_action( 'woocommerce_blocks_loaded', 'qaisarsatti_paymentfee_blocks_cart_update' );
function qaisarsatti_paymentfee_blocks_cart_update() {
	if ( ! function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
		return;
	}
	woocommerce_store_api_register_update_callback(
		array(
			'namespace' => 'qaisarsatti-paymentfee',
			'callback'  => function ( $data ) {
				$method   = sanitize_key( $data['payment_method'] ?? '' );
				$gateways = WC()->payment_gateways()->get_available_payment_gateways();
				if ( isset( $gateways[ $method ] ) ) {
					WC()->session->set( 'chosen_payment_method', $method );
				}
			},
		)
	);
}
