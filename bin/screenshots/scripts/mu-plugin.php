<?php
/**
 * TEMPORARY (wp.org screenshots of EU Order Withdrawal & Contract Termination Button, bin/screenshots/shots.sh),
 * removed again when shots.sh exits. Applies to local headless Chrome requests carrying the vd_shot / vd_shot_demo
 * cookies and to WP-CLI calls with EU_OWB_SHOTS=1 only:
 * - authenticates vd_shot requests (token:user_login)
 * - loads WooCommerce + this plugin only (no Germanized, which bundles an older copy and integrates the settings)
 * - en_US, English demo product names, contract cancellations enabled, demo pages from seed.php, no emails
 */
$vd_shot_is_cli   = defined( 'WP_CLI' ) && WP_CLI && getenv( 'EU_OWB_SHOTS' );
$vd_shot_is_local = in_array( $_SERVER['REMOTE_ADDR'] ?? '', array( '127.0.0.1', '::1' ), true ) && ( ! empty( $_COOKIE['vd_shot'] ) || ! empty( $_COOKIE['vd_shot_demo'] ) );

if ( ! $vd_shot_is_cli && ! $vd_shot_is_local ) {
	return;
}

if ( $vd_shot_is_local && ! empty( $_COOKIE['vd_shot'] ) ) {
	$vd_shot_parts = explode( ':', $_COOKIE['vd_shot'], 2 );

	if ( 2 === count( $vd_shot_parts ) && hash_equals( '__TOKEN__', $vd_shot_parts[0] ) && ! function_exists( 'wp_validate_auth_cookie' ) ) {
		function wp_validate_auth_cookie( $cookie = '', $scheme = '' ) {
			global $vd_shot_parts;
			$user = get_user_by( 'login', $vd_shot_parts[1] );
			return $user ? $user->ID : false;
		}
	}
}

// The Jetpack autoloader remembers the plugin paths of earlier requests (incl. Germanized and its bundled, older copy
// of this plugin) and prefers released versions - let the dev checkout win.
if ( ! defined( 'JETPACK_AUTOLOAD_DEV' ) ) {
	define( 'JETPACK_AUTOLOAD_DEV', true );
}

add_filter(
	'option_active_plugins',
	function () {
		return array( 'woocommerce/woocommerce.php', 'eu-order-withdrawal-button-for-woocommerce/eu-order-withdrawal-button-for-woocommerce.php' );
	}
);

add_filter( 'locale', function () { return 'en_US'; } );
add_filter( 'determine_locale', function () { return 'en_US'; } );
// German strings of the Purple theme (screenshots-site.php) are not wanted here.
remove_all_filters( 'gettext_purple' );

add_filter( 'pre_wp_mail', '__return_false' );
// Demo orders must not touch the stock of the real products.
add_filter( 'woocommerce_can_reduce_order_stock', '__return_false' );
add_filter( 'woocommerce_can_restore_order_stock', '__return_false' );
add_filter( 'woocommerce_prevent_adjust_line_item_product_stock', '__return_true' );

$vd_shot_demo = get_option( 'eu_owb_shots_demo', array() );

foreach ( array(
	'eu_owb_woocommerce_enable_cancellations'           => 'yes',
	'eu_owb_woocommerce_enable_additional_information'  => 'yes',
	'woocommerce_withdraw_from_contract_page_id'        => $vd_shot_demo['pages']['withdrawal'] ?? false,
	'woocommerce_cancel_contract_page_id'               => $vd_shot_demo['pages']['cancellation'] ?? false,
) as $vd_shot_option => $vd_shot_value ) {
	if ( false !== $vd_shot_value ) {
		add_filter( "pre_option_{$vd_shot_option}", function () use ( $vd_shot_value ) { return $vd_shot_value; } );
	}
}

// Keep the site's stored plugin version untouched (no install/update routine against the real data).
add_filter(
	'pre_option_eu_owb_woocommerce_version',
	function () {
		return class_exists( '\Vendidero\OrderWithdrawalButton\Package' ) ? \Vendidero\OrderWithdrawalButton\Package::get_version() : false;
	}
);

// English names for the German demo shop.
$vd_shot_names = array(
	'Socken-Händlerpaket Grau (50 Paar)' => 'Retailer sock pack grey (50 pairs)',
	'Merino-Strickpullover'              => 'Merino knit sweater',
	'Beanie Lavendel'                    => 'Lavender beanie',
	'Wollschal Schwarz'                  => 'Black wool scarf',
	'Merino-Wollsocken (3er-Pack)'       => 'Merino wool socks (3-pack)',
	'Mein Konto'                         => 'My account',
	'Warenkorb'                          => 'Cart',
	'Kasse'                              => 'Checkout',
	'Datenschutzerklärung'               => 'Privacy policy',
	'Impressum'                          => 'Legal notice',
	'AGB'                                => 'Terms',
	'Widerrufsbelehrung'                 => 'Cancellation policy',
	'Versandarten'                       => 'Shipping',
	'Zahlungsarten'                      => 'Payment methods',
	'Registrierung'                      => 'Register',
);
$vd_shot_translate = function ( $name ) use ( $vd_shot_names ) {
	return is_string( $name ) && isset( $vd_shot_names[ $name ] ) ? $vd_shot_names[ $name ] : $name;
};
foreach ( array( 'the_title', 'woocommerce_product_get_name', 'woocommerce_product_variation_get_name', 'woocommerce_order_item_get_name', 'nav_menu_item_title', 'render_block_core/navigation-link' ) as $vd_shot_hook ) {
	add_filter( $vd_shot_hook, $vd_shot_translate, 99 );
}

// German tax rate labels (e.g. "MwSt. 19 % DE").
$vd_shot_tax = function ( $label ) {
	return is_string( $label ) ? str_replace( 'MwSt.', 'VAT', $label ) : $label;
};
add_filter( 'woocommerce_order_item_get_label', $vd_shot_tax, 99 );
add_filter( 'woocommerce_rate_label', $vd_shot_tax, 99 );

// Demo contracts for the logged-in customer view of the termination form (no WooCommerce Subscriptions on the site).
add_filter(
	'eu_owb_woocommerce_contract_cancellation_customer_contracts',
	function ( $contracts ) {
		return $contracts + array(
			9042 => 'Subscription #1042 – Merino wool socks (3-pack)',
			9210 => 'Subscription #2210 – Yarn of the month',
			9318 => 'Subscription #318 – Knitting class',
		);
	}
);
