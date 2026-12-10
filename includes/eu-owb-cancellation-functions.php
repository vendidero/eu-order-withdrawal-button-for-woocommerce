<?php
/**
 * Contract cancellation functions.
 *
 * @version 2.5.0
 */

use Vendidero\OrderWithdrawalButton\CancellationOrder;

defined( 'ABSPATH' ) || exit;

/**
 * @param int|CancellationOrder $cancellation
 *
 * @return CancellationOrder|false
 */
function eu_owb_get_contract_cancellation( $cancellation ) {
	if ( is_numeric( $cancellation ) ) {
		$cancellation = wc_get_order( $cancellation );
	}

	return is_a( $cancellation, '\Vendidero\OrderWithdrawalButton\CancellationOrder' ) ? $cancellation : false;
}

/**
 * Cancellations referring to a certain contract (e.g. subscription or order).
 *
 * @param WC_Order|int $parent_order
 *
 * @return CancellationOrder[]
 */
function eu_owb_get_contract_cancellations( $parent_order ) {
	$parent_id = is_numeric( $parent_order ) ? absint( $parent_order ) : ( is_a( $parent_order, 'WC_Order' ) ? $parent_order->get_id() : 0 );

	if ( ! $parent_id ) {
		return array();
	}

	$cache_key     = WC_Cache_Helper::get_cache_prefix( 'orders' ) . 'cancellations' . $parent_id;
	$cancellations = wp_cache_get( $cache_key, 'orders' );

	if ( false === $cancellations ) {
		$cancellations = wc_get_orders(
			array(
				'type'   => 'shop_order_cancel',
				'status' => array_keys( \Vendidero\OrderWithdrawalButton\Cancellation::get_statuses() ),
				'parent' => $parent_id,
				'limit'  => -1,
			)
		);

		wp_cache_set( $cache_key, $cancellations, 'orders' );
	}

	return array_filter(
		(array) $cancellations,
		function ( $cancellation ) {
			return is_a( $cancellation, '\Vendidero\OrderWithdrawalButton\CancellationOrder' );
		}
	);
}

/**
 * Parse a date (Y-m-d) entered by the customer as the end of that day in the store's timezone.
 *
 * @param string $date
 *
 * @return WC_DateTime|null
 */
function eu_owb_parse_cancellation_date( $date ) {
	if ( ! is_string( $date ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return null;
	}

	try {
		$datetime = wc_string_to_datetime( "{$date} 23:59:59" );
	} catch ( Exception $e ) {
		return null;
	}

	/**
	 * Use the (offset-aware) local date for comparison - sites using a manual UTC offset instead of
	 * a timezone string store the date in UTC.
	 */
	return $datetime->date( 'Y-m-d' ) === $date ? $datetime : null;
}

/**
 * The beginning of the current day in the store's timezone.
 *
 * @return WC_DateTime
 */
function eu_owb_get_cancellation_today() {
	return wc_string_to_datetime( current_time( 'Y-m-d' ) . ' 00:00:00' );
}

/**
 * The latest date a customer may choose as the end of the contract.
 *
 * @return WC_DateTime
 */
function eu_owb_get_cancellation_max_date() {
	$years = absint( apply_filters( 'eu_owb_woocommerce_contract_cancellation_max_years', 5 ) );

	return wc_string_to_datetime( ( (int) current_time( 'Y' ) + max( 1, $years ) ) . current_time( '-m-d' ) . ' 23:59:59' );
}

/**
 * Open or confirmed cancellations of a contract, e.g. to prevent duplicate cancellations.
 *
 * @param WC_Order|int $contract
 *
 * @return CancellationOrder[]
 */
function eu_owb_get_active_contract_cancellations( $contract ) {
	return array_filter(
		eu_owb_get_contract_cancellations( $contract ),
		function ( $cancellation ) {
			return $cancellation->has_status( array( 'received', 'confirmed' ) );
		}
	);
}

/**
 * Whether the customer currently logged in is the owner of the contract.
 *
 * @param WC_Order $contract
 * @param int $customer_id
 *
 * @return bool
 */
function eu_owb_is_contract_owner( $contract, $customer_id ) {
	return $customer_id > 0 && is_a( $contract, 'WC_Order' ) && (int) $contract->get_customer_id() === (int) $customer_id;
}

/**
 * @param WC_DateTime|null $date
 *
 * @return string
 */
function eu_owb_format_cancellation_date( $date ) {
	return $date ? wc_format_datetime( $date ) : '';
}

/**
 * Human-readable point in time the contract should end.
 *
 * @param CancellationOrder $cancellation
 *
 * @return string
 */
function eu_owb_get_contract_cancellation_requested_date_label( $cancellation ) {
	if ( $cancellation->get_date_requested() ) {
		return sprintf( _x( 'As of %s', 'owb-cancellation-date', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $cancellation->get_date_requested() ) );
	}

	return _x( 'At the earliest possible date', 'owb-cancellation-date', 'eu-order-withdrawal-button-for-woocommerce' );
}

/**
 * @param CancellationOrder $cancellation
 *
 * @return string
 */
function eu_owb_get_contract_cancellation_type_label( $cancellation ) {
	return $cancellation->is_extraordinary() ? _x( 'Extraordinary cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : _x( 'Ordinary cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
}

/**
 * Create a new cancellation, try to match the contract and (if possible) process it right away.
 * Sends the receipt confirmation to the customer and the notification to the shop owner.
 *
 * @param array $data
 *
 * @return CancellationOrder|WP_Error
 */
function eu_owb_create_contract_cancellation( $data ) {
	$data = wp_parse_args(
		$data,
		array(
			'email'                   => '',
			'first_name'              => '',
			'last_name'               => '',
			'cancellation_type'       => 'ordinary',
			'cancellation_reason'     => '',
			'contract_identification' => '',
			'date_requested'          => null,
			'customer_id'             => 0,
			'contract_id'             => 0,
			'meta'                    => array(),
		)
	);

	$cancellation = new CancellationOrder();

	foreach ( (array) $data['meta'] as $meta_key => $meta_value ) {
		$cancellation->update_meta_data( '_' . sanitize_key( $meta_key ), $meta_value );
	}

	$cancellation->set_email( $data['email'] );
	$cancellation->set_first_name( $data['first_name'] );
	$cancellation->set_last_name( $data['last_name'] );
	$cancellation->set_cancellation_type( $data['cancellation_type'] );
	$cancellation->set_cancellation_reason( $data['cancellation_reason'] );
	$cancellation->set_contract_identification( $data['contract_identification'] );
	$cancellation->set_date_requested( $data['date_requested'] );
	$cancellation->set_customer_id( $data['customer_id'] );
	$cancellation->set_is_guest( empty( $data['customer_id'] ) );
	$cancellation->set_date_received( time() );
	$cancellation->set_status( 'received' );

	if ( apply_filters( 'eu_owb_woocommerce_store_withdrawal_request_ip', true ) ) {
		$cancellation->set_customer_ip_address( WC_Geolocation::get_ip_address() );
		$cancellation->set_customer_user_agent( wc_get_user_agent() );
	}

	/**
	 * Find the contract, e.g. a subscription. A contract is only attached in case the submitter
	 * proved to be related to it (logged in as the owner or a matching email address).
	 *
	 * @param WC_Order|null $contract
	 * @param array $data
	 */
	$contract = apply_filters( 'eu_owb_woocommerce_contract_cancellation_find_contract', null, $data );

	$is_owner = false;

	if ( is_a( $contract, 'WC_Order' ) ) {
		$is_owner = eu_owb_is_contract_owner( $contract, $data['customer_id'] );

		if ( $is_owner || eu_owb_custom_email_matches_order_email( $contract, $data['email'] ) ) {
			$cancellation->update_parent( $contract );
			$cancellation->set_has_verified_email( true );

			/**
			 * Store the contract as declared (e.g. a subscription chosen from the list) so that the
			 * declaration stays complete even if the contract is deleted later on.
			 */
			if ( '' === $cancellation->get_contract_identification( 'edit' ) ) {
				$cancellation->set_contract_identification( $cancellation->get_parent_title() );
			}
		} else {
			$cancellation->update_meta_data( '_suspected_parent_id', $contract->get_id() );
		}
	}

	if ( ! $cancellation->save() ) {
		return new WP_Error( 'cancellation_error', _x( 'Error while saving the cancellation.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	if ( 'yes' !== get_option( 'eu_owb_woocommerce_has_cancellations' ) ) {
		update_option( 'eu_owb_woocommerce_has_cancellations', 'yes', false );
	}

	if ( $parent = $cancellation->get_parent() ) {
		$parent->add_order_note( sprintf( _x( 'A new cancellation has been submitted to this contract (cancellation #%1$s, %2$s): %3$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id(), eu_owb_get_contract_cancellation_type_label( $cancellation ), eu_owb_get_contract_cancellation_requested_date_label( $cancellation ) ) );
	}

	do_action( 'eu_owb_woocommerce_contract_cancellation_created', $cancellation );

	/**
	 * Process ordinary cancellations automatically in case the customer is logged in as the owner of the contract.
	 * A matching email address alone is no proof of identity (the submitter does not need access to the inbox) -
	 * such cancellations are attached to the contract but need to be confirmed by the shop owner.
	 *
	 * @param bool $process_automatically
	 * @param CancellationOrder $cancellation
	 */
	if ( $cancellation->has_parent() && ! $cancellation->is_extraordinary() && apply_filters( 'eu_owb_woocommerce_contract_cancellation_process_automatically', $is_owner, $cancellation ) ) {
		$result = eu_owb_process_contract_cancellation( $cancellation );

		if ( is_wp_error( $result ) ) {
			$cancellation->add_order_note( sprintf( _x( 'The cancellation could not be processed automatically: %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $result->get_error_message() ) );
		}
	} elseif ( eu_owb_contract_cancellation_supports_email_confirmation( $cancellation ) ) {
		/**
		 * The email address matches the contract but the submitter is not logged in: Ask the customer to confirm
		 * the email address (double opt-in) to process the cancellation automatically.
		 */
		$cancellation->update_meta_data( '_awaiting_email_confirmation', 'yes' );
		$cancellation->save();
	}

	$mailer = WC()->mailer();

	if ( isset( $mailer->emails['EU_OWB_Email_Customer_Contract_Cancellation_Received'] ) ) {
		$mailer->emails['EU_OWB_Email_Customer_Contract_Cancellation_Received']->trigger( $cancellation->get_id(), $cancellation );
	}

	if ( isset( $mailer->emails['EU_OWB_Email_New_Contract_Cancellation'] ) ) {
		$mailer->emails['EU_OWB_Email_New_Contract_Cancellation']->trigger( $cancellation->get_id(), $cancellation );
	}

	return $cancellation;
}

/**
 * Whether the customer may confirm the email address to have the cancellation processed automatically:
 * An ordinary, open cancellation attached to a contract with a matching email address.
 *
 * @param CancellationOrder $cancellation
 *
 * @return bool
 */
function eu_owb_contract_cancellation_supports_email_confirmation( $cancellation ) {
	$parent   = $cancellation->get_parent();
	$supports = $parent && $cancellation->has_status( 'received' ) && ! $cancellation->is_extraordinary() && $cancellation->has_verified_email() && eu_owb_custom_email_matches_order_email( $parent, $cancellation->get_email() );

	return (bool) apply_filters( 'eu_owb_woocommerce_contract_cancellation_supports_email_confirmation', $supports, $cancellation );
}

/**
 * The customer confirmed the email address via the link sent by email (double opt-in): Process the cancellation automatically
 * and send the confirmation including the date the contract ends. In case the cancellation cannot be processed automatically,
 * it stays open for the shop owner.
 *
 * @param CancellationOrder|int $cancellation
 * @param string $token
 *
 * @return true|WP_Error
 */
function eu_owb_confirm_contract_cancellation_email( $cancellation, $token ) {
	$cancellation = eu_owb_get_contract_cancellation( $cancellation );

	if ( ! $cancellation || ! $cancellation->is_valid_email_confirmation_token( $token ) ) {
		return new WP_Error( 'invalid_link', _x( 'This link is invalid. Please use the link from the latest email we have sent to you.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	if ( ! $cancellation->is_awaiting_email_confirmation() ) {
		return new WP_Error( 'already_confirmed', _x( 'Your cancellation has already been processed.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	$cancellation->delete_meta_data( '_awaiting_email_confirmation' );
	$cancellation->update_meta_data( '_date_email_confirmed', time() );
	$cancellation->save();

	$cancellation->add_order_note( _x( 'The customer confirmed the email address.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );

	/**
	 * Check again in case the contract changed meanwhile (e.g. the email address of the subscription).
	 */
	if ( ! eu_owb_contract_cancellation_supports_email_confirmation( $cancellation ) || ! apply_filters( 'eu_owb_woocommerce_contract_cancellation_process_automatically', true, $cancellation ) ) {
		return true;
	}

	$result = eu_owb_confirm_contract_cancellation( $cancellation );

	if ( is_wp_error( $result ) ) {
		$cancellation->add_order_note( sprintf( _x( 'The cancellation could not be processed automatically: %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $result->get_error_message() ) );
	}

	do_action( 'eu_owb_woocommerce_contract_cancellation_email_confirmed', $cancellation );

	return true;
}

/**
 * Actually cancel the contract (e.g. schedule the subscription's cancellation) and confirm the cancellation.
 * Does not send any emails.
 *
 * @param CancellationOrder $cancellation
 * @param WC_DateTime|int|null $date_effective The date the contract ends, in case it cannot be determined automatically (e.g. a custom contract).
 *
 * @return true|WP_Error
 */
function eu_owb_process_contract_cancellation( $cancellation, $date_effective = null ) {
	if ( ! $cancellation->has_status( 'received' ) ) {
		return new WP_Error( 'invalid_status', _x( 'This cancellation has already been processed.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	if ( is_numeric( $date_effective ) ) {
		$date_effective = $date_effective > 0 ? wc_string_to_datetime( '@' . $date_effective ) : null;
	}

	/**
	 * Cancel the contract, e.g. a subscription. Return the timestamp/date the contract ends or a WP_Error.
	 * In case the shop owner explicitly chose a date the contract ends, it is passed as third argument and needs to be respected.
	 *
	 * @param null|int|WC_DateTime|WP_Error $result
	 * @param CancellationOrder $cancellation
	 * @param WC_DateTime|null $date_effective
	 */
	$result = apply_filters( 'eu_owb_woocommerce_contract_cancellation_process', null, $cancellation, $date_effective );

	if ( is_wp_error( $result ) ) {
		/**
		 * The contract could not be cancelled automatically: Allow the shop owner to confirm with a date of their choice
		 * (e.g. after having cancelled the subscription manually).
		 */
		if ( empty( $date_effective ) ) {
			return $result;
		}

		$cancellation->add_order_note( sprintf( _x( 'Confirmed manually: %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $result->get_error_message() ) );
	} elseif ( ! is_null( $result ) ) {
		/**
		 * The contract has been cancelled by the integration (which needs to respect the date chosen by the shop owner).
		 */
		$date_effective = $result;
	}

	if ( empty( $date_effective ) ) {
		return new WP_Error( 'missing_date', _x( 'Please choose the date the contract ends.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	$cancellation->set_date_effective( $date_effective );
	$cancellation->set_status( 'confirmed' );
	$cancellation->save();

	if ( $parent = $cancellation->get_parent() ) {
		$parent->add_order_note( sprintf( _x( 'Cancellation #%1$s has been confirmed. The contract ends on %2$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id(), eu_owb_format_cancellation_date( $cancellation->get_date_effective() ) ) );
	}

	do_action( 'eu_owb_woocommerce_contract_cancellation_processed', $cancellation );

	return true;
}

/**
 * Confirm a (received) cancellation manually and notify the customer.
 *
 * @param CancellationOrder|int $cancellation
 * @param WC_DateTime|int|null $date_effective
 *
 * @return true|WP_Error
 */
function eu_owb_confirm_contract_cancellation( $cancellation, $date_effective = null ) {
	$cancellation = eu_owb_get_contract_cancellation( $cancellation );

	if ( ! $cancellation ) {
		return new WP_Error( 'not_found', _x( 'Cancellation not found.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	$result = eu_owb_process_contract_cancellation( $cancellation, $date_effective );

	if ( is_wp_error( $result ) ) {
		return $result;
	}

	$mailer = WC()->mailer();

	if ( isset( $mailer->emails['EU_OWB_Email_Customer_Contract_Cancellation_Confirmed'] ) ) {
		$mailer->emails['EU_OWB_Email_Customer_Contract_Cancellation_Confirmed']->trigger( $cancellation->get_id(), $cancellation );
	}

	return true;
}

/**
 * @param CancellationOrder|int $cancellation
 * @param string $reason
 *
 * @return true|WP_Error
 */
function eu_owb_reject_contract_cancellation( $cancellation, $reason = '' ) {
	$cancellation = eu_owb_get_contract_cancellation( $cancellation );

	if ( ! $cancellation ) {
		return new WP_Error( 'not_found', _x( 'Cancellation not found.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	if ( ! $cancellation->has_status( 'received' ) ) {
		return new WP_Error( 'invalid_status', _x( 'This cancellation has already been processed.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	$cancellation->set_rejection_reason( $reason );
	$cancellation->set_status( 'rejected' );
	$cancellation->save();

	if ( $parent = $cancellation->get_parent() ) {
		$parent->add_order_note( $reason ? sprintf( _x( 'Cancellation #%1$s has been rejected: %2$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id(), esc_html( $reason ) ) : sprintf( _x( 'Cancellation #%s has been rejected.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id() ) );
	}

	do_action( 'eu_owb_woocommerce_contract_cancellation_rejected', $cancellation, $reason );

	$mailer = WC()->mailer();

	if ( isset( $mailer->emails['EU_OWB_Email_Customer_Contract_Cancellation_Rejected'] ) ) {
		$mailer->emails['EU_OWB_Email_Customer_Contract_Cancellation_Rejected']->trigger( $cancellation->get_id(), $cancellation );
	}

	return true;
}

function eu_owb_get_contract_cancellation_page_id() {
	return wc_get_page_id( 'cancel_contract' );
}

function eu_owb_get_contract_cancellation_page_permalink() {
	return apply_filters( 'eu_owb_woocommerce_contract_cancellation_page_permalink', get_permalink( eu_owb_get_contract_cancellation_page_id() ) );
}

function eu_owb_has_public_contract_cancellation_page() {
	$page_id = eu_owb_get_contract_cancellation_page_id();

	return apply_filters( 'eu_owb_woocommerce_contract_cancellation_page_is_public', $page_id > 0 && 'publish' === get_post_status( $page_id ) );
}

/**
 * The content of the cancellation (as declared by the customer) used within the summary and emails.
 *
 * @param CancellationOrder $cancellation
 * @param bool $sent_to_admin
 *
 * @return array[]
 */
function eu_owb_get_contract_cancellation_summary( $cancellation, $sent_to_admin = false ) {
	$received = $cancellation->get_date_received();
	$rows     = array(
		'reference' => array(
			'label' => _x( 'Reference', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			'value' => sprintf( _x( 'Cancellation #%s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id() ),
		),
		'received'  => array(
			'label' => _x( 'Received on', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			'value' => $received ? sprintf( _x( '%1$s at %2$s', 'owb-datetime', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $received ), wc_format_datetime( $received, wc_time_format() ) ) : '',
		),
		'contract'  => array(
			'label' => _x( 'Contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			/**
			 * Show the contract as declared to the customer - it must not be revealed whether the
			 * declaration matches a certain contract (e.g. to someone not logged in).
			 */
			'value' => $sent_to_admin ? $cancellation->get_contract_identification() : $cancellation->get_contract_identification( 'edit' ),
		),
		'type'      => array(
			'label' => _x( 'Type of cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			'value' => eu_owb_get_contract_cancellation_type_label( $cancellation ),
		),
	);

	if ( $cancellation->is_extraordinary() ) {
		$rows['reason'] = array(
			'label' => _x( 'Reason', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			'value' => $cancellation->get_cancellation_reason(),
		);
	}

	$rows['requested'] = array(
		'label' => _x( 'Point in time', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
		'value' => eu_owb_get_contract_cancellation_requested_date_label( $cancellation ),
	);

	if ( $cancellation->has_status( 'confirmed' ) && $cancellation->get_date_effective() ) {
		$rows['effective'] = array(
			'label' => _x( 'Contract ends on', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			'value' => eu_owb_format_cancellation_date( $cancellation->get_date_effective() ),
		);
	}

	$rows['name']  = array(
		'label' => _x( 'Name', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
		'value' => $cancellation->get_formatted_full_name(),
	);
	$rows['email'] = array(
		'label' => _x( 'Email', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
		'value' => $cancellation->get_email(),
	);

	if ( $sent_to_admin ) {
		$rows['email']['value'] .= ' (' . ( $cancellation->has_verified_email() ? _x( 'verified', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : _x( 'unknown', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) . ')';
	}

	return apply_filters( 'eu_owb_woocommerce_contract_cancellation_summary', $rows, $cancellation, $sent_to_admin );
}

/**
 * Output a simple, accessible radio group used within the cancellation form.
 *
 * @param string $name
 * @param array $options
 * @param string $default_value
 *
 * @return void
 */
function eu_owb_contract_cancellation_radio_field( $name, $options, $default_value ) {
	$id = 'contract-cancellation-' . str_replace( '_', '-', $name );
	?>
	<div class="form-row form-row-full form-row-radio form-row-<?php echo esc_attr( str_replace( '_', '-', $name ) ); ?>" id="<?php echo esc_attr( $id ); ?>_field">
		<?php foreach ( $options as $value => $label ) : ?>
			<label class="contract-cancellation-radio" for="<?php echo esc_attr( $id . '-' . $value ); ?>">
				<input type="radio" class="input-radio" name="<?php echo esc_attr( $name ); ?>" id="<?php echo esc_attr( $id . '-' . $value ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $value, $default_value ); ?> />
				<?php echo esc_html( $label ); ?>
			</label>
		<?php endforeach; ?>
	</div>
	<?php
}
