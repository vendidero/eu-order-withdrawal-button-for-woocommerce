<?php
/**
 * Email contract cancellation details (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/plain/email-contract-cancellation-details.php.
 *
 * HOWEVER, on occasion EU OWB will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @package Vendidero/OrderWithdrawalButton/Templates
 * @version 2.5.0
 */
defined( 'ABSPATH' ) || exit;

/**
 * @var \Vendidero\OrderWithdrawalButton\CancellationOrder $cancellation
 */
$email_improvements_enabled = \Vendidero\OrderWithdrawalButton\Package::has_email_improvements_enabled();
$cancellation_name          = $cancellation->get_formatted_full_name();

echo "\n" . esc_html( wp_strip_all_tags( $sent_to_admin ? _x( 'Cancellation details', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : _x( 'Your cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) ) . "\n==========\n\n";

foreach ( eu_owb_get_contract_cancellation_summary( $cancellation, $sent_to_admin ) as $key => $row ) {
	echo esc_html( $row['label'] ) . ': ' . esc_html( wp_strip_all_tags( $row['value'] ) ) . "\n";
}

if ( $sent_to_admin ) {
	echo "\n" . esc_html_x( 'View cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . ': ' . esc_url( $cancellation->get_edit_order_url() ) . "\n";
}
