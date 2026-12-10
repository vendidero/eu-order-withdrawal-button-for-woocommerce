<?php

namespace Vendidero\OrderWithdrawalButton\DataStores;

use Vendidero\OrderWithdrawalButton\Cancellation;

defined( 'ABSPATH' ) || exit;

/**
 * Post (CPT) data store for contract cancellations. Shares the logic of the withdrawal data store.
 */
class CancellationOrderCPT extends WithdrawalOrderCPT {

	protected $internal_meta_keys = array(
		'_customer_user',
		'_order_currency',
		'_cart_discount',
		'_cart_discount_tax',
		'_order_shipping',
		'_order_shipping_tax',
		'_order_tax',
		'_order_total',
		'_order_version',
		'_prices_include_tax',
		'_payment_tokens',
		'_cancellation_type',
		'_cancellation_reason',
		'_date_requested',
		'_date_effective',
		'_date_confirmed',
		'_date_rejected',
		'_rejection_reason',
		'_has_verified_email',
		'_is_guest',
		'_first_name',
		'_last_name',
		'_customer_id',
		'_email',
		'_order_number',
		'_verification_code',
		'_order_key',
		'_customer_ip_address',
		'_customer_user_agent',
		'_billing_email',
		'_contract_identification',
	);

	protected function get_request_order_type() {
		return 'shop_order_cancel';
	}

	protected function get_hook_prefix() {
		return 'cancellation';
	}

	protected function get_parent_cache_key() {
		return 'cancellations';
	}

	protected function get_bool_meta_keys() {
		return array( '_has_verified_email', '_is_guest' );
	}

	protected function get_date_meta_keys() {
		return array( '_date_requested', '_date_effective', '_date_confirmed', '_date_rejected' );
	}

	protected function get_default_post_status() {
		return 'wc-ocb-received';
	}

	protected function get_status_change_note( $status_from, $status_to ) {
		return sprintf( _x( 'Cancellation status changed from %1$s to %2$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), Cancellation::get_status_name( $status_from ), Cancellation::get_status_name( $status_to ) );
	}

	protected function before_create( &$cancellation ) {}

	protected function get_post_title() {
		return sprintf(
			/* translators: %s: Order date */
			_x( 'Cancellation &ndash; %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			( new \DateTime( 'now' ) )->format( _x( 'M d, Y @ h:i A', 'owb-order-date-format', 'eu-order-withdrawal-button-for-woocommerce' ) ) // phpcs:ignore WordPress.WP.I18n.MissingTranslatorsComment, WordPress.WP.I18n.UnorderedPlaceholdersText
		);
	}

	protected function get_order_props() {
		return Cancellation::get_order_props( true );
	}
}
