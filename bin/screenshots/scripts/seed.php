<?php
/**
 * Demo data for the wp.org screenshots, created by shots.sh before capturing and removed afterwards:
 *   wp eval-file seed.php          create pages, orders, withdrawals and cancellations (prints the ids as JSON)
 *   wp eval-file seed.php cleanup  remove everything created before
 *
 * Runs with the temporary mu-plugin of shots.sh (EU_OWB_SHOTS=1), i.e. WooCommerce + this plugin only, en_US,
 * contract cancellations enabled and all emails suppressed. Everything created is flagged with _eu_owb_shot_demo.
 */
defined( 'ABSPATH' ) || exit;

$eu_owb_shot_cleanup = function () {
	$demo = get_option( 'eu_owb_shots_demo', array() );

	$page_ids = array_merge( array_values( (array) ( $demo['pages'] ?? array() ) ), get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_eu_owb_shot_demo', 'meta_value' => 'yes' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery

	foreach ( array_unique( $page_ids ) as $page_id ) {
		wp_delete_post( $page_id, true );
	}
	foreach ( array( 'shop_order', 'shop_order_withdraw', 'shop_order_cancel' ) as $type ) {
		// All registered statuses - "any" leaves out custom ones, e.g. confirmed/rejected cancellations.
		foreach ( wc_get_orders( array( 'type' => $type, 'limit' => -1, 'meta_key' => '_eu_owb_shot_demo', 'meta_value' => 'yes', 'status' => array_keys( get_post_stati() ) ) ) as $order ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$order->delete( true );
		}
	}
	// Creating a cancellation turns on the cancellations admin menu for good - undo that unless it was on before.
	if ( isset( $demo['had_cancellations'] ) && 'yes' !== $demo['had_cancellations'] ) {
		delete_option( 'eu_owb_woocommerce_has_cancellations' );
	}
	delete_option( 'eu_owb_shots_demo' );
};

if ( in_array( 'cleanup', (array) ( $args ?? array() ), true ) ) {
	$eu_owb_shot_cleanup();
	echo "cleaned up\n";
	return;
}
$eu_owb_shot_cleanup();

$demo = array(
	'pages'             => array(),
	'had_cancellations' => get_option( 'eu_owb_woocommerce_has_cancellations', 'no' ),
);

foreach ( array(
	'withdrawal'   => array( 'Withdraw from contract', '[eu_owb_order_withdrawal_request_form]' ),
	'cancellation' => array( 'Terminate contracts', '[eu_owb_contract_cancellation_form]' ),
) as $key => $page ) {
	$demo['pages'][ $key ] = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page[0],
			'post_name'    => sanitize_title( $page[0] ) . '-demo',
			'post_content' => '<!-- wp:shortcode -->' . $page[1] . '<!-- /wp:shortcode -->',
			'meta_input'   => array( '_eu_owb_shot_demo' => 'yes' ),
		)
	);
}

$customers = array(
	'lena'  => array( 'Lena', 'Hoffmann', 'lena.hoffmann@example.com', 'Gartenstraße 12', '10115', 'Berlin', 'DE' ),
	'max'   => array( 'Max', 'Mustermann', 'max@mustermann.de', 'Schillerstr. 36', '12207', 'Berlin', 'DE' ),
	'sofie' => array( 'Sofie', 'Jansen', 'sofie.jansen@example.com', 'Prinsengracht 263', '1016 GV', 'Amsterdam', 'NL' ),
	'julia' => array( 'Julia', 'Wagner', 'julia.wagner@example.com', 'Mariahilfer Straße 45', '1060', 'Wien', 'AT' ),
	'lucas' => array( 'Lucas', 'Martin', 'lucas.martin@example.com', '12 Rue de Rivoli', '75004', 'Paris', 'FR' ),
);

$create_order = function ( $customer, $products, $days_ago ) use ( $customers ) {
	list( $first, $last, $email, $street, $postcode, $city, $country ) = $customers[ $customer ];
	$addr  = array( 'first_name' => $first, 'last_name' => $last, 'address_1' => $street, 'postcode' => $postcode, 'city' => $city, 'country' => $country );
	$order = wc_create_order( array( 'created_via' => 'checkout' ) );
	$order->set_address( $addr + array( 'email' => $email ), 'billing' );
	$order->set_address( $addr, 'shipping' );

	foreach ( $products as $product_id => $qty ) {
		$order->add_product( wc_get_product( $product_id ), $qty );
	}
	$order->set_payment_method( 'bacs' );
	$order->set_payment_method_title( 'Direct bank transfer' );
	$order->calculate_totals();
	$order->update_meta_data( '_eu_owb_shot_demo', 'yes' );
	$order->set_date_created( time() - ( $days_ago + 3 ) * DAY_IN_SECONDS );
	$order->set_date_paid( time() - ( $days_ago + 3 ) * DAY_IN_SECONDS );
	$order->set_status( 'completed' );
	$order->save();
	$order->set_date_completed( time() - $days_ago * DAY_IN_SECONDS );
	$order->save();

	return wc_get_order( $order->get_id() );
};

$flag = function ( $object ) {
	if ( is_a( $object, 'WC_Abstract_Order' ) ) {
		$object->update_meta_data( '_eu_owb_shot_demo', 'yes' );
		$object->save();
	}
};

// Spread the received dates so the lists do not show "x seconds ago" everywhere.
$withdrawal_of = function ( $order, $hours_ago ) use ( $flag ) {
	$withdrawal = eu_owb_get_withdrawal_request( wc_get_order( $order->get_id() ) );
	if ( $withdrawal ) {
		$withdrawal->set_date_received( time() - $hours_ago * HOUR_IN_SECONDS );
	}
	$flag( $withdrawal );
	return $withdrawal;
};

// Products on screenshots.local: 34 socks (3-pack), 36 beanie, 38 scarf, 42 sweater.
$o1 = $create_order( 'lena', array( 42 => 1, 36 => 2 ), 4 );
eu_owb_create_order_withdrawal_request( 'lena.hoffmann@example.com', $o1, array(), true );
$w1 = $withdrawal_of( $o1, 2 );

$o2    = $create_order( 'max', array( 34 => 2, 38 => 1 ), 6 );
$items = array();
foreach ( $o2->get_items() as $item_id => $item ) {
	if ( 38 === $item->get_product_id() ) {
		$items[ $item_id ] = array( 'quantity' => 1 );
	}
}
eu_owb_create_order_withdrawal_request( 'max@mustermann.de', $o2, $items, false );
$w2 = $withdrawal_of( $o2, 30 );
eu_owb_order_confirm_withdrawal_request( $w2 );

$o3 = $create_order( 'sofie', array( 36 => 1 ), 9 );
eu_owb_create_order_withdrawal_request( 'sofie.jansen@example.com', $o3, array(), true );
$w3 = $withdrawal_of( $o3, 52 );
eu_owb_order_confirm_withdrawal_request( $w3 );

$o4 = $create_order( 'julia', array( 42 => 1 ), 2 );
eu_owb_create_order_withdrawal_request( 'julia.wagner@example.com', $o4, array(), true );
$w4 = $withdrawal_of( $o4, 5 );
eu_owb_order_retract_withdrawal_request( $w4 );

$o5 = $create_order( 'lucas', array( 38 => 1, 34 => 1 ), 12 );
eu_owb_create_order_withdrawal_request( 'lucas.martin@example.com', $o5, array(), true );
$w5 = $withdrawal_of( $o5, 75 );
eu_owb_order_reject_withdrawal_request( $w5, 'The goods were returned used.' );

$cancellations = array(
	array( 'lena', 'ordinary', '', 'Sock subscription #1042', null, 'confirm', 50 ),
	array( 'max', 'ordinary', '', 'Yarn of the month #2210', strtotime( '+2 months' ), '', 1 ),
	array( 'sofie', 'extraordinary', 'Moving abroad, delivery no longer possible.', 'Knitting class #318', null, '', 6 ),
	array( 'julia', 'ordinary', '', 'Sock subscription #1187', null, 'confirm', 26 ),
	array( 'lucas', 'ordinary', '', 'Gift subscription #77', null, 'reject', 98 ),
);
$demo['cancellations'] = array();

foreach ( $cancellations as $c ) {
	list( $first, $last, $email ) = $customers[ $c[0] ];
	$cancellation = eu_owb_create_contract_cancellation(
		array(
			'email'                   => $email,
			'first_name'              => $first,
			'last_name'               => $last,
			'cancellation_type'       => $c[1],
			'cancellation_reason'     => $c[2],
			'contract_identification' => $c[3],
			'date_requested'          => $c[4],
		)
	);
	if ( is_wp_error( $cancellation ) ) {
		continue;
	}
	$cancellation->set_date_received( time() - $c[6] * HOUR_IN_SECONDS );
	$flag( $cancellation );

	if ( 'confirm' === $c[5] ) {
		eu_owb_confirm_contract_cancellation( $cancellation, strtotime( 'last day of next month' ) );
	} elseif ( 'reject' === $c[5] ) {
		eu_owb_reject_contract_cancellation( $cancellation, 'No active contract found for this email address.' );
	}
	$demo['cancellations'][] = $cancellation->get_id();
}

// Completed order without any withdrawal yet, used to show the form to record a withdrawal manually.
$o6 = $create_order( 'max', array( 42 => 1, 36 => 2 ), 3 );

$demo['order']        = $o1->get_id();
$demo['manual_order'] = $o6->get_id();
$demo['withdrawals'] = array_map( function ( $w ) { return $w ? $w->get_id() : 0; }, array( $w1, $w2, $w3, $w4, $w5 ) );
update_option( 'eu_owb_shots_demo', $demo, false );
echo wp_json_encode( $demo ) . "\n";
