<?php
/**
 * Email keep order link - allows the customer to retract the withdrawal request and keep the order.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/plain/email-withdrawal-keep-order-link.php.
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

echo "\n" . esc_html_x( 'Changed your mind?', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . "\n\n";
echo esc_html_x( 'As long as we have not processed your withdrawal request, you may retract it and keep your order instead.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . "\n\n";
echo sprintf( esc_html_x( 'Keep my order: %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( $keep_order_url ) ) . "\n\n";
