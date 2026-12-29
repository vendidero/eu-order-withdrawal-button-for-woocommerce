<?php

namespace Vendidero\OrderWithdrawalButton\Compatibility;

use Vendidero\OrderWithdrawalButton\Cancellation;
use Vendidero\OrderWithdrawalButton\CancellationOrder;
use Vendidero\OrderWithdrawalButton\Package;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Subscriptions integration for the contract cancellation button.
 */
class Subscriptions implements Compatibility {

	public static function is_active() {
		return Cancellation::is_active() && function_exists( 'wcs_get_subscription' ) && class_exists( 'WC_Subscription' );
	}

	public static function init() {
		add_filter( 'eu_owb_woocommerce_contract_cancellation_customer_contracts', array( __CLASS__, 'customer_contracts' ), 10, 2 );
		add_filter( 'eu_owb_woocommerce_contract_cancellation_find_contract', array( __CLASS__, 'find_contract' ), 10, 2 );
		add_filter( 'eu_owb_woocommerce_contract_cancellation_process', array( __CLASS__, 'process' ), 10, 3 );
		add_filter( 'wcs_view_subscription_actions', array( __CLASS__, 'register_subscription_action' ), 10, 3 );
		add_action( 'woocommerce_my_subscriptions_actions', array( __CLASS__, 'render_subscriptions_list_action' ), 20 );
	}

	/**
	 * @param \WC_Subscription $subscription
	 *
	 * @return bool
	 */
	public static function subscription_can_be_cancelled( $subscription ) {
		$can_be_cancelled = ! $subscription->has_status( array( 'cancelled', 'expired', 'pending-cancel', 'switched', 'trash' ) ) && ( $subscription->can_be_updated_to( 'pending-cancel' ) || $subscription->can_be_updated_to( 'cancelled' ) );

		return apply_filters( 'eu_owb_woocommerce_subscription_can_be_cancelled', $can_be_cancelled, $subscription );
	}

	/**
	 * @param \WC_Subscription $subscription
	 *
	 * @return string
	 */
	public static function get_subscription_title( $subscription ) {
		$names = array();

		foreach ( $subscription->get_items() as $item ) {
			$names[] = $item->get_name();
		}

		$title = sprintf( _x( 'Subscription #%s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $subscription->get_order_number() );

		if ( ! empty( $names ) ) {
			$title .= ' – ' . implode( ', ', $names );
		}

		return $title;
	}

	/**
	 * Subscriptions of the current customer which may be cancelled.
	 *
	 * @param array $contracts
	 * @param int $customer_id
	 *
	 * @return array
	 */
	public static function customer_contracts( $contracts, $customer_id ) {
		foreach ( wcs_get_users_subscriptions( $customer_id ) as $subscription ) {
			if ( self::subscription_can_be_cancelled( $subscription ) ) {
				$contracts[ $subscription->get_id() ] = self::get_subscription_title( $subscription );
			}
		}

		return $contracts;
	}

	/**
	 * Find the subscription by the id selected (logged-in customers) or by the subscription number entered.
	 *
	 * @param \WC_Order|null $contract
	 * @param array $data
	 *
	 * @return \WC_Order|null
	 */
	public static function find_contract( $contract, $data ) {
		if ( ! is_null( $contract ) ) {
			return $contract;
		}

		/**
		 * Subscriptions chosen from the list are only accepted for their (logged-in) owner.
		 */
		if ( ! empty( $data['contract_id'] ) ) {
			$subscription = wcs_get_subscription( absint( $data['contract_id'] ) );

			return $subscription && eu_owb_is_contract_owner( $subscription, isset( $data['customer_id'] ) ? absint( $data['customer_id'] ) : 0 ) ? $subscription : null;
		}

		if ( ! empty( $data['contract_identification'] ) ) {
			$number = eu_owb_parse_custom_order_number( $data['contract_identification'] );
			$id     = eu_owb_get_order_id_from_string( $data['contract_identification'] );

			if ( $id && ( $subscription = wcs_get_subscription( absint( $id ) ) ) ) {
				if ( (string) $subscription->get_order_number() === (string) $number || (string) $subscription->get_order_number() === (string) $id ) {
					return $subscription;
				}
			}
		}

		return null;
	}

	/**
	 * Cancel the subscription:
	 *
	 * - At the earliest possible date (or a date before the end of the prepaid term): The subscription is set to
	 *   pending cancellation and ends at the end of the prepaid term.
	 * - At a later date: The subscription stays active (renewals continue) and ends (expires) on that date.
	 * - The shop owner may explicitly choose the date the subscription ends, e.g. for extraordinary cancellations.
	 *
	 * @param null|int|\WP_Error $result
	 * @param CancellationOrder $cancellation
	 * @param \WC_DateTime|null $date_effective The date chosen by the shop owner, if any.
	 *
	 * @return null|int|\WP_Error Timestamp of the date the subscription ends.
	 */
	public static function process( $result, $cancellation, $date_effective = null ) {
		$subscription = $cancellation->get_parent();

		if ( ! is_null( $result ) || ! is_a( $subscription, 'WC_Subscription' ) ) {
			return $result;
		}

		try {
			$note       = sprintf( _x( 'Subscription cancelled due to termination #%s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id() );
			$admin_date = is_a( $date_effective, 'WC_DateTime' ) ? $date_effective->getTimestamp() : null;
			$requested  = $cancellation->get_date_requested() ? $cancellation->get_date_requested()->getTimestamp() : null;
			$target     = $admin_date ? $admin_date : $requested;

			/**
			 * The subscription has already ended (e.g. cancelled by the shop owner) - needs to be confirmed manually.
			 */
			if ( $subscription->has_status( array( 'cancelled', 'expired' ) ) ) {
				return new \WP_Error( 'already_ended', sprintf( _x( 'The subscription has already ended (status: %s). Please choose the date the contract ended.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wcs_get_subscription_status_name( $subscription->get_status() ) ) );
			}

			$is_pending_cancel = $subscription->has_status( 'pending-cancel' );

			if ( ! $is_pending_cancel && ! self::subscription_can_be_cancelled( $subscription ) ) {
				return new \WP_Error( 'cannot_cancel', sprintf( _x( 'The subscription cannot be cancelled automatically (status: %s). Please cancel the subscription manually and choose the date the contract ends.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wcs_get_subscription_status_name( $subscription->get_status() ) ) );
			}

			/**
			 * End of the prepaid term: The next payment of an active subscription or the end date of a subscription pending cancellation.
			 */
			$prepaid_end = $is_pending_cancel ? $subscription->get_time( 'end' ) : $subscription->get_time( 'next_payment' );

			if ( $target && $target <= time() ) {
				/**
				 * The shop owner chose to end the subscription immediately.
				 */
				$subscription->update_status( 'cancelled', $note );

				return time();
			} elseif ( $target && $prepaid_end && $target > $prepaid_end ) {
				if ( $is_pending_cancel && ! $admin_date ) {
					return new \WP_Error( 'pending_cancel', sprintf( _x( 'The subscription is already pending cancellation and ends on %s. Please check the later date requested and choose the date the contract ends.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), date_i18n( wc_date_format(), $prepaid_end ) ) );
				}

				/**
				 * Keep the subscription active (renewals continue) until the date requested.
				 */
				$subscription->update_dates( array( 'end' => gmdate( 'Y-m-d H:i:s', $target ) ) );
				$subscription->save();
				$subscription->add_order_note( sprintf( _x( 'The subscription ends on %1$s due to termination #%2$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), date_i18n( wc_date_format(), $target ), $cancellation->get_id() ) );

				return apply_filters( 'eu_owb_woocommerce_subscription_cancellation_end', $target, $subscription, $cancellation );
			}

			if ( ! $is_pending_cancel ) {
				$subscription->cancel_order( $note );
				$subscription = wcs_get_subscription( $subscription->get_id() );
			}

			$end = $subscription->get_time( 'end' );
			$end = $end ? $end : time();

			/**
			 * The shop owner chose an earlier date than the end of the prepaid term.
			 */
			if ( $admin_date && $admin_date < $end && $subscription->has_status( 'pending-cancel' ) ) {
				$subscription->update_dates( array( 'end' => gmdate( 'Y-m-d H:i:s', $admin_date ) ) );
				$subscription->save();

				$end = $admin_date;
			}

			return apply_filters( 'eu_owb_woocommerce_subscription_cancellation_end', $end, $subscription, $cancellation );
		} catch ( \Exception $e ) {
			Package::log( sprintf( 'Error while cancelling subscription #%d: %s', $subscription->get_id(), $e->getMessage() ), 'error' );

			return new \WP_Error( 'cannot_cancel', $e->getMessage() );
		}
	}

	/**
	 * Whether to link the cancellation form within the customer account (optional, just like the withdrawal link for orders).
	 *
	 * @param \WC_Subscription $subscription
	 *
	 * @return bool
	 */
	protected static function show_myaccount_link( $subscription ) {
		$show = Cancellation::is_enabled() && 'yes' === Package::get_setting( 'cancellation_myaccount_link', 'no' ) && eu_owb_has_public_contract_cancellation_page() && self::subscription_can_be_cancelled( $subscription );

		return (bool) apply_filters( 'eu_owb_woocommerce_contract_cancellation_show_myaccount_link', $show, $subscription );
	}

	/**
	 * @param \WC_Subscription $subscription
	 *
	 * @return string
	 */
	protected static function get_myaccount_link_url( $subscription ) {
		return add_query_arg( array( 'contract_id' => $subscription->get_id() ), eu_owb_get_contract_cancellation_page_permalink() );
	}

	/**
	 * Add a link to the cancellation form to the subscription's actions (view subscription).
	 * Replaces the cancel action of WooCommerce Subscriptions (at the same position) to prevent two different ways of cancelling.
	 */
	public static function register_subscription_action( $actions, $subscription, $user_id ) {
		if ( self::show_myaccount_link( $subscription ) ) {
			$action = array(
				'url'  => self::get_myaccount_link_url( $subscription ),
				'name' => _x( 'Terminate contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			);

			if ( array_key_exists( 'cancel', $actions ) && apply_filters( 'eu_owb_woocommerce_contract_cancellation_replace_subscription_cancel_action', true, $subscription ) ) {
				$replaced = array();

				foreach ( $actions as $key => $value ) {
					if ( 'cancel' === $key ) {
						$replaced['eu_owb_cancel_contract'] = $action;
					} else {
						$replaced[ $key ] = $value;
					}
				}

				$actions = $replaced;
			} else {
				$actions['eu_owb_cancel_contract'] = $action;
			}
		}

		return $actions;
	}

	/**
	 * Add a link to the cancellation form to the subscriptions list (my account > subscriptions), next to the view button.
	 *
	 * @param \WC_Subscription $subscription
	 */
	public static function render_subscriptions_list_action( $subscription ) {
		if ( ! is_a( $subscription, 'WC_Subscription' ) || ! self::show_myaccount_link( $subscription ) ) {
			return;
		}

		$button_class = function_exists( 'wc_wp_theme_get_element_class_name' ) && wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '';

		echo '<a href="' . esc_url( self::get_myaccount_link_url( $subscription ) ) . '" class="woocommerce-button button eu_owb_cancel_contract' . esc_attr( $button_class ) . '">' . esc_html_x( 'Terminate contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a>';
	}
}
