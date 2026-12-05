<?php
/**
 * Block-based checkout support.
 *
 * @package IAPG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

/**
 * Registers the payment method with the Cart and Checkout blocks.
 */
final class IAPG_Blocks extends AbstractPaymentMethodType {

	/**
	 * Payment method id (the gateway id).
	 *
	 * @var string
	 */
	protected $name = 'iapg_card';

	/**
	 * Load the gateway settings.
	 *
	 * @return void
	 */
	public function initialize() {
		$this->settings = get_option( 'woocommerce_iapg_card_settings', array() );
	}

	/**
	 * Shown when the gateway itself would be offered.
	 *
	 * @return bool
	 */
	public function is_active() {
		$gateway = iapg_gateway();
		return $gateway ? $gateway->is_available() : false;
	}

	/**
	 * Script for the block checkout.
	 *
	 * @return string[]
	 */
	public function get_payment_method_script_handles() {
		wp_register_script(
			'iapg-blocks',
			plugins_url( 'assets/blocks.js', IAPG_FILE ),
			array( 'wc-blocks-registry', 'wp-element', 'wp-html-entities', 'wc-settings' ),
			IAPG_VERSION,
			true
		);
		return array( 'iapg-blocks' );
	}

	/**
	 * Data for the block checkout.
	 *
	 * @return array
	 */
	public function get_payment_method_data() {
		return array(
			'name'        => 'iapg_card',
			'title'       => isset( $this->settings['title'] ) ? $this->settings['title'] : __( 'Card, Apple Pay or Google Pay', 'instant-approval-credit-card-payment-gateway-for-woocommerce' ),
			'description' => isset( $this->settings['description'] ) ? $this->settings['description'] : __( 'Pay by card, Apple Pay, Google Pay and more. You\'ll be taken to a secure payment page.', 'instant-approval-credit-card-payment-gateway-for-woocommerce' ),
			'icon'        => plugins_url( 'assets/icon.svg', IAPG_FILE ),
			'supports'    => array( 'products' ),
		);
	}
}
