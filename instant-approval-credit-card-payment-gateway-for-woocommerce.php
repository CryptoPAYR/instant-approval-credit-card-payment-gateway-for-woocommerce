<?php
/**
 * Plugin Name:       Instant Approval Credit Card Payment Gateway for WooCommerce
 * Plugin URI:        https://cryptopayr.com/docs-reseller#wordpress
 * Description:       Accept credit card, debit card, Apple Pay and Google Pay payments in WooCommerce with instant approval: no merchant account, no wait. Instant payouts to your own wallet.
 * Version:           1.0.0
 * Author:            CryptoPayr
 * Author URI:        https://cryptopayr.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       instant-approval-credit-card-payment-gateway-for-woocommerce
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.0
 * WC tested up to:   11.3
 *
 * @package IAPG
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'IAPG_FILE', __FILE__ );
define( 'IAPG_VERSION', '1.0.0' );

require_once __DIR__ . '/includes/class-iapg-api.php';

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', IAPG_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', IAPG_FILE, true );
		}
	}
);

add_action( 'plugins_loaded', 'iapg_init', 11 );

/**
 * Load the gateway once WooCommerce is there.
 *
 * @return void
 */
function iapg_init() {
	if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
		return;
	}
	require_once __DIR__ . '/includes/class-iapg-gateway.php';
	add_filter( 'woocommerce_payment_gateways', 'iapg_register_gateway' );
}

/**
 * Add the gateway to WooCommerce.
 *
 * @param array $gateways Gateway class names.
 * @return array
 */
function iapg_register_gateway( $gateways ) {
	$gateways[] = 'IAPG_Gateway';
	return $gateways;
}

/**
 * The gateway instance WooCommerce made, or null.
 *
 * @return IAPG_Gateway|null
 */
function iapg_gateway() {
	if ( ! function_exists( 'WC' ) || ! class_exists( 'IAPG_Gateway' ) ) {
		return null;
	}
	$all = WC()->payment_gateways()->payment_gateways();
	return isset( $all['iapg_card'] ) ? $all['iapg_card'] : null;
}

add_action( 'woocommerce_blocks_loaded', 'iapg_blocks' );

/**
 * Register the payment method with the block-based checkout.
 *
 * @return void
 */
function iapg_blocks() {
	if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
		return;
	}
	require_once __DIR__ . '/includes/class-iapg-blocks.php';
	add_action(
		'woocommerce_blocks_payment_method_type_registration',
		function ( $registry ) {
			$registry->register( new IAPG_Blocks() );
		}
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'iapg_action_links' );

/**
 * "Settings" link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function iapg_action_links( $links ) {
	$url = admin_url( 'admin.php?page=wc-settings&tab=checkout&section=iapg_card' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'instant-approval-credit-card-payment-gateway-for-woocommerce' ) . '</a>' );
	return $links;
}

/*
 * Backstop for payments whose confirmation never reached the store (a
 * firewall, a store on a private network): every 5 minutes, re-check the
 * store's unpaid orders of the last two days.
 */
add_filter( 'cron_schedules', 'iapg_cron_schedules' );

/**
 * A five-minute schedule.
 *
 * @param array $schedules Schedules.
 * @return array
 */
function iapg_cron_schedules( $schedules ) {
	if ( ! isset( $schedules['iapg_5min'] ) ) {
		$schedules['iapg_5min'] = array(
			'interval' => 300,
			'display'  => __( 'Every 5 minutes', 'instant-approval-credit-card-payment-gateway-for-woocommerce' ),
		);
	}
	return $schedules;
}

add_action( 'iapg_sync', 'iapg_run_sync' );

/**
 * Whether the store owner switched the payment method on.
 *
 * @return bool
 */
function iapg_enabled() {
	$settings = get_option( 'woocommerce_iapg_card_settings', array() );
	return is_array( $settings ) && isset( $settings['enabled'] ) && 'yes' === $settings['enabled'];
}

/**
 * Re-check unpaid orders. Does nothing (and contacts nobody) unless the
 * payment method is switched on and set up.
 *
 * @return void
 */
function iapg_run_sync() {
	if ( ! iapg_enabled() ) {
		return;
	}
	$gateway = iapg_gateway();
	if ( $gateway && 'yes' === $gateway->enabled && $gateway->configured() ) {
		$gateway->sync_open_orders();
	}
}

add_action( 'init', 'iapg_schedule' );

/**
 * Run the re-check only while the payment method is switched on.
 *
 * @return void
 */
function iapg_schedule() {
	$next = wp_next_scheduled( 'iapg_sync' );
	if ( ! iapg_enabled() ) {
		if ( $next ) {
			wp_clear_scheduled_hook( 'iapg_sync' );
		}
		return;
	}
	if ( ! $next ) {
		wp_schedule_event( time() + 300, 'iapg_5min', 'iapg_sync' );
	}
}

register_deactivation_hook( __FILE__, 'iapg_deactivate' );

/**
 * Stop the re-check on deactivation.
 *
 * @return void
 */
function iapg_deactivate() {
	wp_clear_scheduled_hook( 'iapg_sync' );
}
