<?php
/**
 * Customer contract cancellation rejected. (plain text)
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/plain/customer-contract-cancellation-rejected.php.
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

$paragraphs = array(
	_x( 'We regret to inform you that we could not accept your cancellation.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
);

if ( $cancellation->get_rejection_reason() ) {
	$paragraphs[] = $cancellation->get_rejection_reason();
}

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) );
echo "\n=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

if ( ! empty( $cancellation_name ) ) {
	/* translators: %s: Customer full name */
	echo sprintf( esc_html_x( 'Hi %s,', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_html( $cancellation_name ) ) . "\n\n";
} else {
	echo esc_html_x( 'Hi,', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . "\n\n";
}

foreach ( $paragraphs as $paragraph ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $paragraph ) ) ) . "\n\n";
}

do_action( 'eu_owb_woocommerce_contract_cancellation_details', $cancellation, $sent_to_admin, $plain_text, $email );

echo "\n\n----------------------------------------\n\n";

if ( $additional_content ) {
	echo esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) );
	echo "\n\n----------------------------------------\n\n";
}

echo wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) );
