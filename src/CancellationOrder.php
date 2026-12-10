<?php

namespace Vendidero\OrderWithdrawalButton;

defined( 'ABSPATH' ) || exit;

/**
 * A contract cancellation submitted via the cancellation button.
 * The parent (if any) is the contract the cancellation refers to, e.g. a subscription or an order.
 */
class CancellationOrder extends \WC_Abstract_Order {

	/**
	 * Which data store to load.
	 *
	 * @var string
	 */
	protected $data_store_name = 'order-cancellation';

	/**
	 * This is the name of this object type.
	 *
	 * @var string
	 */
	protected $object_type = 'order_cancellation';

	/**
	 * @var null|\WC_Order
	 */
	protected $parent = null;

	/**
	 * @var array
	 */
	protected $extra_data = array(
		'cancellation_type'       => 'ordinary',
		'cancellation_reason'     => '',
		'date_requested'          => null,
		'date_effective'          => null,
		'date_confirmed'          => null,
		'date_rejected'           => null,
		'rejection_reason'        => '',
		'is_guest'                => false,
		'has_verified_email'      => false,
		'order_number'            => '',
		'customer_id'             => 0,
		'verification_code'       => '',
		'contract_identification' => '',
		'email'                   => '',
		'first_name'              => '',
		'last_name'               => '',
		'order_key'               => '',
		'customer_note'           => '',
		'customer_ip_address'     => '',
		'customer_user_agent'     => '',
		'billing_email'           => '',
	);

	/**
	 * Stores data about status changes so relevant hooks can be fired.
	 *
	 * @var bool|array
	 */
	protected $status_transition = false;

	public function get_type() {
		return 'shop_order_cancel';
	}

	public function has_changes() {
		return ! empty( $this->get_changes() );
	}

	public function get_cancellation_type( $context = 'view' ) {
		return $this->get_prop( 'cancellation_type', $context );
	}

	public function set_cancellation_type( $value ) {
		$this->set_prop( 'cancellation_type', 'extraordinary' === $value ? 'extraordinary' : 'ordinary' );
	}

	public function is_extraordinary() {
		return 'extraordinary' === $this->get_cancellation_type();
	}

	public function get_cancellation_reason( $context = 'view' ) {
		return $this->get_prop( 'cancellation_reason', $context );
	}

	public function set_cancellation_reason( $value ) {
		$this->set_prop( 'cancellation_reason', $value );
	}

	/**
	 * The point in time the customer requested the contract to end. Null means the earliest possible date.
	 *
	 * @return null|\WC_DateTime
	 */
	public function get_date_requested( $context = 'view' ) {
		return $this->get_prop( 'date_requested', $context );
	}

	public function set_date_requested( $date = null ) {
		$this->set_date_prop( 'date_requested', $date );
	}

	/**
	 * The date the contract ends (as confirmed to the customer).
	 *
	 * @return null|\WC_DateTime
	 */
	public function get_date_effective( $context = 'view' ) {
		return $this->get_prop( 'date_effective', $context );
	}

	public function set_date_effective( $date = null ) {
		$this->set_date_prop( 'date_effective', $date );
	}

	public function get_contract_identification( $context = 'view' ) {
		$contract_identification = $this->get_prop( 'contract_identification', $context );

		if ( 'view' === $context && $this->has_parent() ) {
			$parent_number = (string) $this->get_parent()->get_order_number();

			if ( in_array( ltrim( trim( $contract_identification ), '#' ), array( '', $parent_number ), true ) || trim( $contract_identification ) === $this->get_parent_title() ) {
				$contract_identification = $this->get_parent_title();
			} else {
				$contract_identification = $contract_identification . ' (' . $this->get_parent_title() . ')';
			}
		}

		return $contract_identification;
	}

	public function set_contract_identification( $value ) {
		$this->set_prop( 'contract_identification', $value );
	}

	/**
	 * E.g. Subscription #123 or Order #123.
	 *
	 * @return string
	 */
	public function get_parent_title() {
		$title = '';

		if ( $parent = $this->get_parent() ) {
			if ( 'shop_subscription' === $parent->get_type() ) {
				$title = sprintf( _x( 'Subscription #%s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $parent->get_order_number() );
			} else {
				$title = sprintf( _x( 'Order #%s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $parent->get_order_number() );
			}
		}

		return apply_filters( 'eu_owb_woocommerce_cancellation_parent_title', $title, $this );
	}

	public function get_customer_note( $context = 'view' ) {
		return $this->get_prop( 'customer_note', $context );
	}

	public function set_customer_note( $value ) {
		$this->set_prop( 'customer_note', $value );
	}

	public function get_email( $context = 'view' ) {
		return $this->get_prop( 'email', $context );
	}

	public function set_email( $value ) {
		$this->set_prop( 'email', $value );
		$this->set_billing_email( $value );
	}

	public function set_billing_email( $value ) {
		$this->set_prop( 'billing_email', $value );
	}

	public function get_billing_email( $context = 'view' ) {
		return $this->get_email( $context );
	}

	public function get_current_verification_code() {
		if ( empty( $this->get_id() ) ) {
			return '';
		}

		$to_hash = implode(
			'|',
			array(
				(string) $this->get_id(),
				$this->get_formatted_full_name( false, 'edit' ),
				$this->get_email( 'edit' ),
				$this->get_contract_identification( 'edit' ),
				$this->get_cancellation_type( 'edit' ),
				$this->get_cancellation_reason( 'edit' ),
				$this->get_date_requested( 'edit' ) ? (string) $this->get_date_requested( 'edit' )->getTimestamp() : '',
				$this->get_date_received( 'edit' ) ? (string) $this->get_date_received( 'edit' )->getTimestamp() : '',
			)
		);

		return hash( 'sha256', $to_hash );
	}

	public function get_verification_code( $context = 'view' ) {
		$value = $this->get_prop( 'verification_code', $context );

		if ( '' === $value && 'view' === $context ) {
			$value = $this->get_current_verification_code();
		}

		return $value;
	}

	public function set_verification_code( $value ) {
		$this->set_prop( 'verification_code', $value );
	}

	public function get_customer_ip_address( $context = 'view' ) {
		return $this->get_prop( 'customer_ip_address', $context );
	}

	public function set_customer_ip_address( $value ) {
		$this->set_prop( 'customer_ip_address', $value );
	}

	public function get_customer_user_agent( $context = 'view' ) {
		return $this->get_prop( 'customer_user_agent', $context );
	}

	public function set_customer_user_agent( $value ) {
		$this->set_prop( 'customer_user_agent', $value );
	}

	public function get_first_name( $context = 'view' ) {
		return $this->get_prop( 'first_name', $context );
	}

	public function get_billing_first_name( $context = 'view' ) {
		return $this->get_first_name( $context );
	}

	public function set_first_name( $value ) {
		$this->set_prop( 'first_name', $value );
	}

	public function get_last_name( $context = 'view' ) {
		return $this->get_prop( 'last_name', $context );
	}

	public function get_billing_last_name( $context = 'view' ) {
		return $this->get_last_name( $context );
	}

	public function set_last_name( $value ) {
		$this->set_prop( 'last_name', $value );
	}

	public function get_formatted_full_name( $placeholder = false, $context = 'view' ) {
		$full_name = trim( sprintf( _x( '%1$s %2$s', 'owb-full-name', 'eu-order-withdrawal-button-for-woocommerce' ), $this->get_first_name( $context ), $this->get_last_name( $context ) ) );

		if ( empty( $full_name ) && $placeholder ) {
			$full_name = is_bool( $placeholder ) ? _x( 'Not specified', 'owb-full-name-placeholder', 'eu-order-withdrawal-button-for-woocommerce' ) : $placeholder;
		}

		return $full_name;
	}

	public function get_date_confirmed( $context = 'view' ) {
		return $this->get_prop( 'date_confirmed', $context );
	}

	public function set_date_confirmed( $date = null ) {
		$this->set_date_prop( 'date_confirmed', $date );
	}

	public function get_date_rejected( $context = 'view' ) {
		return $this->get_prop( 'date_rejected', $context );
	}

	public function set_date_rejected( $date = null ) {
		$this->set_date_prop( 'date_rejected', $date );
	}

	/**
	 * @return null|\WC_DateTime
	 */
	public function get_date_received( $context = 'view' ) {
		return $this->get_date_created( $context );
	}

	public function set_date_received( $date = null ) {
		$this->set_date_created( $date );
	}

	public function get_rejection_reason( $context = 'view' ) {
		return $this->get_prop( 'rejection_reason', $context );
	}

	public function set_rejection_reason( $reason ) {
		$this->set_prop( 'rejection_reason', $reason );
	}

	public function get_is_guest( $context = 'view' ) {
		$is_guest = $this->get_prop( 'is_guest', $context );

		if ( 'view' === $context && ! empty( $this->get_customer_id() ) ) {
			$is_guest = false;
		}

		return $is_guest;
	}

	public function is_guest() {
		return $this->get_is_guest();
	}

	public function set_is_guest( $is_guest ) {
		$this->set_prop( 'is_guest', wc_string_to_bool( $is_guest ) );
	}

	public function get_has_verified_email( $context = 'view' ) {
		return $this->get_prop( 'has_verified_email', $context );
	}

	public function has_verified_email() {
		return $this->get_has_verified_email();
	}

	public function set_has_verified_email( $verified_email ) {
		$this->set_prop( 'has_verified_email', wc_string_to_bool( $verified_email ) );
	}

	public function get_order_number( $context = 'view' ) {
		$value = $this->get_prop( 'order_number', $context );

		if ( 'view' === $context && '' === $value ) {
			if ( $parent = $this->get_parent() ) {
				$value = $parent->get_order_number();
			} else {
				$value = $this->get_contract_identification( 'edit' );
			}
		}

		return $value;
	}

	public function set_order_number( $order_number ) {
		$this->set_prop( 'order_number', $order_number );
	}

	public function has_parent() {
		return $this->get_parent() ? true : false;
	}

	/**
	 * @return \WC_Order|false|null
	 */
	public function get_parent() {
		if ( is_null( $this->parent ) && $this->get_parent_id() > 0 ) {
			$this->parent = wc_get_order( $this->get_parent_id() );
		}

		return $this->parent;
	}

	public function set_parent_id( $value ) {
		parent::set_parent_id( $value );

		$this->parent = null;
	}

	/**
	 * Assign the contract (e.g. subscription) the cancellation refers to.
	 *
	 * @param \WC_Order|null $order
	 *
	 * @return void
	 */
	public function update_parent( $order ) {
		if ( $order ) {
			$this->set_parent_id( $order->get_id() );
			$this->set_order_number( $order->get_order_number() );
			$this->set_has_verified_email( eu_owb_custom_email_matches_order_email( $order, $this->get_email() ) );
			$this->delete_meta_data( '_suspected_parent_id' );

			if ( ! $this->get_customer_id() && $order->get_customer_id() && $this->has_verified_email() ) {
				$this->set_customer_id( $order->get_customer_id() );
			}
		} else {
			$this->set_parent_id( 0 );
			$this->set_order_number( '' );
			$this->set_has_verified_email( false );
		}
	}

	public function get_customer_id( $context = 'view' ) {
		return $this->get_prop( 'customer_id', $context );
	}

	public function set_customer_id( $value ) {
		$this->set_prop( 'customer_id', absint( $value ) );
	}

	public function get_user_id( $context = 'view' ) {
		return $this->get_customer_id( $context );
	}

	public function get_user() {
		return $this->get_user_id() ? get_user_by( 'id', $this->get_user_id() ) : false;
	}

	public function get_order_key( $context = 'view' ) {
		return $this->get_prop( 'order_key', $context );
	}

	public function set_order_key( $value ) {
		$this->set_prop( 'order_key', substr( $value, 0, 22 ) );
	}

	public function get_status( $context = 'view' ) {
		$status = $this->get_prop( 'status', $context );

		if ( empty( $status ) && 'view' === $context ) {
			$status = 'ocb-received';
		}

		return $status;
	}

	public function set_status( $new_status, $note = '', $manual_update = false ) {
		if ( is_bool( $note ) ) {
			$manual_update = $note;
			$note          = '';
		}

		$new_status = 'trash' === $new_status ? $new_status : 'ocb-' . Cancellation::maybe_remove_status_prefix( $new_status );
		$result     = parent::set_status( $new_status );

		if ( true === $this->object_read && ! empty( $result['from'] ) && $result['from'] !== $result['to'] ) {
			$this->status_transition = array(
				'from'   => ! empty( $this->status_transition['from'] ) ? $this->status_transition['from'] : $result['from'],
				'to'     => $result['to'],
				'manual' => (bool) $manual_update,
				'note'   => $note,
			);

			if ( $this->has_status( 'rejected' ) ) {
				$this->set_date_rejected( time() );
			} elseif ( $this->has_status( 'confirmed' ) ) {
				$this->set_date_confirmed( time() );
			}
		}

		return $result;
	}

	public function has_status( $status ) {
		$statuses = (array) $status;

		foreach ( $statuses as $k => $status ) {
			if ( 'ocb-' !== substr( $status, 0, 4 ) && 'trash' !== $status ) {
				$statuses[ $k ] = 'ocb-' . $status;
			}
		}

		return apply_filters( 'eu_owb_woocommerce_order_cancellation_has_status', in_array( $this->get_status(), $statuses, true ), $this, $statuses );
	}

	public function get_search_props() {
		return array(
			'order_number'            => $this->get_order_number( 'edit' ),
			'contract_identification' => $this->get_contract_identification( 'edit' ),
			'id'                      => $this->get_id(),
			'first_name'              => $this->get_first_name(),
			'last_name'               => $this->get_last_name(),
			'email'                   => $this->get_email(),
		);
	}

	/**
	 * Email confirmation (double opt-in), just like the withdrawal edit link: Only the owner of the mailbox receives the link.
	 * The token is bound to the cancellation, its (random) key and the email address. It becomes invalid as soon as the
	 * email address changes (the key is regenerated by the data store too).
	 *
	 * @return string
	 */
	public function get_email_confirmation_token() {
		if ( ! $this->get_id() || '' === $this->get_order_key() || '' === $this->get_email() ) {
			return '';
		}

		return hash_hmac( 'sha256', implode( '|', array( $this->get_id(), $this->get_order_key(), strtolower( trim( $this->get_email() ) ) ) ), wp_salt( 'nonce' ) );
	}

	/**
	 * @param string $token
	 *
	 * @return bool
	 */
	public function is_valid_email_confirmation_token( $token ) {
		$current = $this->get_email_confirmation_token();

		return ! empty( $current ) && is_string( $token ) && hash_equals( $current, $token );
	}

	public function get_email_confirmation_url() {
		$url   = eu_owb_get_contract_cancellation_page_permalink();
		$token = $this->get_email_confirmation_token();

		if ( empty( $url ) || empty( $token ) ) {
			return '';
		}

		return apply_filters(
			'eu_owb_woocommerce_contract_cancellation_email_confirmation_url',
			add_query_arg(
				array(
					'cancellation_id' => $this->get_id(),
					'confirm_key'     => $token,
				),
				$url
			),
			$this
		);
	}

	/**
	 * Whether the cancellation waits for the customer to confirm the email address to be processed automatically.
	 *
	 * @return bool
	 */
	public function is_awaiting_email_confirmation() {
		return 'yes' === $this->get_meta( '_awaiting_email_confirmation' ) && $this->has_status( 'received' );
	}

	/**
	 * @return \WC_DateTime|null
	 */
	public function get_date_email_confirmed() {
		$timestamp = absint( $this->get_meta( '_date_email_confirmed' ) );

		return $timestamp ? wc_string_to_datetime( '@' . $timestamp ) : null;
	}

	public function get_edit_order_url() {
		return add_query_arg( array( 's' => $this->get_id() ), Cancellation::get_admin_url() );
	}

	/**
	 * Adds a note (comment) to the cancellation.
	 */
	public function add_order_note( $note, $is_customer_note = 0, $added_by_user = false, $meta_data = array() ) {
		if ( ! $this->get_id() ) {
			return 0;
		}

		if ( is_user_logged_in() && current_user_can( 'edit_shop_orders', $this->get_id() ) && $added_by_user ) {
			$user                 = get_user_by( 'id', get_current_user_id() );
			$comment_author       = $user->display_name;
			$comment_author_email = $user->user_email;
		} else {
			$comment_author        = _x( 'WooCommerce', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$comment_author_email  = strtolower( _x( 'WooCommerce', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) . '@';
			$comment_author_email .= isset( $_SERVER['HTTP_HOST'] ) ? str_replace( 'www.', '', sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : 'noreply.com'; // WPCS: input var ok.
			$comment_author_email  = sanitize_email( $comment_author_email );
		}

		$comment_id = wp_insert_comment(
			array(
				'comment_post_ID'      => $this->get_id(),
				'comment_author'       => $comment_author,
				'comment_author_email' => $comment_author_email,
				'comment_author_url'   => '',
				'comment_content'      => $note,
				'comment_agent'        => 'WooCommerce',
				'comment_type'         => 'order_note',
				'comment_parent'       => 0,
				'comment_approved'     => 1,
			)
		);

		if ( ! empty( $meta_data ) && is_array( $meta_data ) ) {
			foreach ( $meta_data as $key => $value ) {
				if ( is_scalar( $value ) ) {
					update_comment_meta( $comment_id, sanitize_key( $key ), sanitize_text_field( $value ) );
				}
			}
		}

		return $comment_id;
	}

	public function update_status( $new_status, $note = '', $manual = false ) {
		if ( ! $this->get_id() ) {
			return false;
		}

		try {
			$this->set_status( $new_status, $note, $manual );
			$this->save();
		} catch ( \Exception $e ) {
			Package::log( sprintf( 'Error updating status for cancellation #%d', $this->get_id() ), 'error' );
			return false;
		}

		return true;
	}

	public function save() {
		parent::save();
		$this->status_transition();

		return $this->get_id();
	}

	protected function get_valid_statuses() {
		return array_keys( Cancellation::get_statuses() );
	}

	protected function status_transition() {
		$status_transition = $this->status_transition;

		$this->status_transition = false;

		if ( $status_transition ) {
			try {
				do_action( 'eu_owb_woocommerce_cancellation_order_status_' . $status_transition['to'], $this->get_id(), $this, $status_transition );

				if ( false !== $status_transition['note'] ) {
					if ( ! empty( $status_transition['from'] ) ) {
						$note = sprintf( _x( 'Cancellation status changed from %1$s to %2$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), Cancellation::get_status_name( $status_transition['from'] ), Cancellation::get_status_name( $status_transition['to'] ) );
					} else {
						$note = sprintf( _x( 'Cancellation status set to %s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), Cancellation::get_status_name( $status_transition['to'] ) );
					}

					$this->add_order_note( trim( $status_transition['note'] . ' ' . $note ), 0, $status_transition['manual'] );
				}

				if ( ! empty( $status_transition['from'] ) ) {
					do_action( 'eu_owb_woocommerce_cancellation_order_status_' . $status_transition['from'] . '_to_' . $status_transition['to'], $this->get_id(), $this );
					do_action( 'eu_owb_woocommerce_cancellation_order_status_changed', $this->get_id(), $status_transition['from'], $status_transition['to'], $this );
				}
			} catch ( \Exception $e ) {
				Package::log( sprintf( 'Status transition of cancellation #%d errored!', $this->get_id() ), 'error' );
			}
		}
	}

	public function get_data() {
		return array_merge(
			array(
				'id'            => $this->get_id(),
				'date_received' => $this->get_date_received(),
			),
			$this->data,
			array(
				'meta_data' => $this->get_meta_data(),
			)
		);
	}

	/**
	 * Cancellations do not contain any items, totals, shipping or taxes.
	 */
	public function get_items( $types = 'line_item' ) {
		return array();
	}

	public function get_shipping_methods() {
		return array();
	}

	public function get_shipping_method() {
		return '';
	}

	public function get_taxes() {
		return array();
	}

	public function get_fees() {
		return array();
	}

	public function get_coupons() {
		return array();
	}

	public function apply_coupon( $raw_coupon ) {
		return false;
	}

	public function remove_coupon( $code ) {
		return false;
	}

	public function add_product( $product, $qty = 1, $args = array() ) {
		return 0;
	}

	public function hold_applied_coupons( $billing_email ) {}

	public function add_payment_token( $token ) {
		return false;
	}

	public function get_payment_tokens() {
		return array();
	}

	public function get_items_tax_classes() {
		return array();
	}

	public function calculate_taxes( $args = array() ) {}

	public function calculate_shipping() {}

	public function calculate_totals( $and_taxes = true ) {}

	public function get_taxable_location( $args = array() ) {
		return array();
	}

	public function get_order_item_totals( $tax_display = '' ) {
		return array();
	}

	public function needs_shipping() {
		return false;
	}

	public function has_free_item() {
		return false;
	}

	public function recalculate_coupons() {}
}
