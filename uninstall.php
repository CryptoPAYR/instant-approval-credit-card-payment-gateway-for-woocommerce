<?php
/**
 * Remove the plugin's settings and cached data. Orders keep their notes and
 * payment references.
 *
 * @package IAPG
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'woocommerce_iapg_card_settings' );
delete_transient( 'iapg_payout_pairs' );
wp_clear_scheduled_hook( 'iapg_sync' );
