<?php
/**
 * Email confirmation link (double opt-in) within the contract cancellation receipt (plain text).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/plain/email-contract-cancellation-confirmation-link.php.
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
 * @var string $confirmation_url
 */
echo esc_html( wp_strip_all_tags( _x( 'Have your cancellation processed right away', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) ) . "\n\n";
echo esc_html( wp_strip_all_tags( _x( 'Your cancellation is effective already. Confirm your email address to have it processed right away—otherwise we will check your cancellation and confirm the date your contract ends separately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) ) . "\n\n";
echo sprintf( esc_html_x( 'Confirm email address: %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( $confirmation_url ) ) . "\n\n";
