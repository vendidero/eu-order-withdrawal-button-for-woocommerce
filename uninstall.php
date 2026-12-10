<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb, $wp_version;

if ( defined( 'EU_OWB_REMOVE_ALL_DATA' ) && true === EU_OWB_REMOVE_ALL_DATA ) {
	// Delete options.
	$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE 'eu_owb_woocommerce\_%';" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	// Delete pages options and rate limit transients.
	delete_option( 'woocommerce_withdraw_from_contract_page_id' );
	delete_option( 'woocommerce_cancel_contract_page_id' );

	$wpdb->query( "DELETE FROM $wpdb->options WHERE option_name LIKE '\_transient\_eu\_owb\_%' OR option_name LIKE '\_transient\_timeout\_eu\_owb\_%';" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	// Clear any cached data that has been removed
	wp_cache_flush();
}
