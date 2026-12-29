<?php

namespace Vendidero\OrderWithdrawalButton\Admin;

use Vendidero\OrderWithdrawalButton\Cancellation;
use Vendidero\OrderWithdrawalButton\Install;
use Vendidero\OrderWithdrawalButton\Package;

defined( 'ABSPATH' ) || exit;

/**
 * Admin integration for contract cancellations (only loaded in case the feature is enabled).
 */
class CancellationAdmin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 20 );
		add_filter( 'woocommerce_screen_ids', array( __CLASS__, 'register_screen_ids' ), 10 );
		add_action( 'admin_init', array( __CLASS__, 'register_order_views' ) );
		add_action( 'wp_ajax_eu_owb_woocommerce_cancellation_action', array( __CLASS__, 'ajax_action' ) );
		add_action( 'wp_ajax_eu_owb_woocommerce_json_search_contracts', array( __CLASS__, 'json_search_contracts' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_boxes' ), 35, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'bulk_notices' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( __CLASS__, 'output_open_cancellations' ), 110, 1 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_scripts' ), 20 );
		add_action( 'admin_footer', array( __CLASS__, 'print_script' ) );
	}

	/**
	 * Screens showing cancellations: the cancellation list and the edit screens of contracts (orders, subscriptions).
	 *
	 * @return string[]
	 */
	protected static function get_screen_ids() {
		$screen_ids = array( self::get_screen_id(), 'shop_order', 'shop_subscription' );

		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screen_ids[] = wc_get_page_screen_id( 'shop-order' );
			$screen_ids[] = wc_get_page_screen_id( 'shop_subscription' );
		}

		return array_unique( array_filter( $screen_ids ) );
	}

	protected static function is_cancellation_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && in_array( $screen->id, self::get_screen_ids(), true );
	}

	/**
	 * @param \WC_Order $contract
	 *
	 * @return string
	 */
	public static function get_contract_title( $contract ) {
		$title = 'shop_subscription' === $contract->get_type() ? sprintf( _x( 'Subscription #%s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $contract->get_order_number() ) : sprintf( _x( 'Order #%s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $contract->get_order_number() );
		$name  = trim( $contract->get_formatted_billing_full_name() );

		if ( $name ) {
			$title .= ' – ' . $name;
		}

		if ( $contract->get_billing_email() ) {
			$title .= ' (' . $contract->get_billing_email() . ')';
		}

		return $title;
	}

	/**
	 * Search contracts (orders and subscriptions) to assign a cancellation to.
	 */
	public static function json_search_contracts() {
		check_ajax_referer( 'eu_owb_woocommerce_cancellation_action', 'security' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( -1 );
		}

		$term      = isset( $_GET['term'] ) ? wc_clean( wp_unslash( $_GET['term'] ) ) : '';
		$contracts = array();

		if ( '' === $term ) {
			wp_send_json( array() );
		}

		foreach ( (array) eu_owb_find_orders(
			array(
				'order_id' => $term,
				'limit'    => 10,
			)
		) as $order_id ) {
			$contracts[] = $order_id;
		}

		if ( function_exists( 'wcs_get_subscription' ) ) {
			$id = eu_owb_get_order_id_from_string( $term );

			if ( $id && ( $subscription = wcs_get_subscription( absint( $id ) ) ) ) {
				$contracts[] = $subscription->get_id();
			}

			if ( is_email( $term ) ) {
				$contracts = array_merge(
					$contracts,
					wc_get_orders(
						array(
							'type'          => 'shop_subscription',
							'billing_email' => $term,
							'limit'         => 10,
							'return'        => 'ids',
						)
					)
				);
			} elseif ( Package::is_hpos_enabled() && strlen( $term ) >= 3 ) {
				$contracts = array_merge(
					$contracts,
					wc_get_orders(
						array(
							'type'   => 'shop_subscription',
							's'      => $term,
							'limit'  => 10,
							'return' => 'ids',
						)
					)
				);
			}
		}

		$found = array();

		foreach ( array_unique( array_map( 'absint', $contracts ) ) as $contract_id ) {
			$contract = wc_get_order( $contract_id );

			if ( $contract && in_array( $contract->get_type(), apply_filters( 'eu_owb_woocommerce_contract_cancellation_contract_types', array( 'shop_order', 'shop_subscription' ) ), true ) ) {
				$found[ $contract_id ] = self::get_contract_title( $contract );
			}
		}

		wp_send_json( $found );
	}

	public static function enqueue_scripts() {
		if ( self::is_cancellation_screen() ) {
			wp_enqueue_style( 'eu-owb-woocommerce-admin-styles' );
			wp_enqueue_script( 'eu-owb-woocommerce-admin-order' );
		}
	}

	/**
	 * Action buttons for a (received) cancellation. Compact icons are used within the list table.
	 *
	 * @param \Vendidero\OrderWithdrawalButton\CancellationOrder $cancellation
	 * @param bool $compact
	 *
	 * @return string
	 */
	public static function get_action_buttons_html( $cancellation, $compact = true ) {
		$id              = $cancellation->get_id();
		$is_subscription = is_a( $cancellation->get_parent(), 'WC_Subscription' );
		$confirm_label   = _x( 'Confirm and notify customer', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );

		/**
		 * The date the contract ends. Optional for subscriptions (defaults to the end of the prepaid term or the later date requested),
		 * e.g. to end a subscription immediately due to an extraordinary cancellation.
		 */
		$date_title = $is_subscription ? _x( 'Contract ends on (optional, defaults to the end of the prepaid term or the later date requested)', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : _x( 'Contract ends on', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		$date_value = ! $is_subscription && $cancellation->get_date_requested() ? $cancellation->get_date_requested()->date( 'Y-m-d' ) : '';
		$date_input = '<input type="date" class="eu-owb-cancellation-date" aria-label="' . esc_attr( $date_title ) . '" title="' . esc_attr( $date_title ) . '" value="' . esc_attr( $date_value ) . '" />';
		$date_hint  = $is_subscription ? '<span class="description eu-owb-cancellation-date-hint">' . esc_html_x( 'Leave the date empty to end the subscription at the end of the prepaid term (or the later date requested).', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</span>' : '';
		$reject     = '<div class="eu-owb-ocb-inline hidden" data-for="reject"><textarea class="eu-owb-cancellation-reason" placeholder="' . esc_attr_x( 'Reason', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '"></textarea><button type="button" class="button button-primary eu-owb-cancellation-do" data-action="reject" data-id="' . esc_attr( $id ) . '">' . ( $compact ? '<span class="dashicons dashicons-saved"></span>' : esc_html_x( 'Reject and notify customer', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) . '</button></div>';

		if ( ! $cancellation->has_status( 'received' ) ) {
			if ( $compact && ! $cancellation->has_status( 'trash' ) ) {
				return '<p><a href="#" class="button wc-action-button wc-action-button-delete delete eu-owb-cancellation-do" data-action="trash" data-id="' . esc_attr( $id ) . '" title="' . esc_attr_x( 'Move to Trash', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '">' . esc_html_x( 'Move to Trash', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a></p>';
			}

			return '';
		}

		$html = '<div class="eu-owb-ocb-actions' . ( $compact ? ' eu-owb-ocb-actions-compact' : '' ) . '" data-id="' . esc_attr( $id ) . '">';

		if ( $compact ) {
			$html .= '<p>';
			$html .= '<a href="#" class="button wc-action-button wc-action-button-complete complete eu-owb-ocb-toggle" data-toggle="confirm" title="' . esc_attr( $confirm_label ) . '">' . esc_html( $confirm_label ) . '</a>';
			$html .= '<a href="#" class="button wc-action-button wc-action-button-reject reject eu-owb-ocb-toggle" data-toggle="reject" title="' . esc_attr_x( 'Reject and notify customer', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '">' . esc_html_x( 'Reject and notify customer', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a>';
			$html .= '<a href="#" class="button wc-action-button wc-action-button-delete delete eu-owb-cancellation-do" data-action="trash" data-id="' . esc_attr( $id ) . '" title="' . esc_attr_x( 'Move to Trash', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '">' . esc_html_x( 'Move to Trash', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a>';
			$html .= '</p>';
			$html .= '<div class="eu-owb-ocb-inline hidden" data-for="confirm">' . $date_input . '<button type="button" class="button button-primary eu-owb-cancellation-do" data-action="confirm" data-id="' . esc_attr( $id ) . '" title="' . esc_attr( $confirm_label ) . '"><span class="dashicons dashicons-saved"></span></button>' . $date_hint . '</div>';
			$html .= $reject;
		} else {
			$html .= '<div class="eu-owb-order-withdrawal-request-buttons">';
			$html .= $date_input;
			$html .= '<button type="button" class="button button-primary eu-owb-cancellation-do" data-action="confirm" data-id="' . esc_attr( $id ) . '">' . esc_html_x( 'Confirm termination', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</button>';
			$html .= '<a href="#" class="eu-owb-ocb-reject-start eu-owb-ocb-toggle" data-toggle="reject">' . esc_html_x( 'Reject termination', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a>';
			$html .= '</div>';
			$html .= $date_hint;
			$html .= $reject;
		}

		$html .= '</div>';

		return $html;
	}

	/**
	 * Show open cancellations of the contract within the order data panel (just like open withdrawal requests).
	 *
	 * @param \WC_Order $order
	 */
	public static function output_open_cancellations( $order ) {
		if ( ! is_a( $order, 'WC_Order' ) ) {
			return;
		}

		foreach ( eu_owb_get_contract_cancellations( $order ) as $cancellation ) {
			if ( ! $cancellation->has_status( 'received' ) ) {
				continue;
			}

			$received = $cancellation->get_date_received();
			?>
			<div class="eu-owb-order-withdrawal-request eu-owb-order-contract-cancellation">
				<h3><?php echo esc_html( eu_owb_get_contract_cancellation_type_label( $cancellation ) ); ?></h3>
				<p><?php echo wp_kses_post( sprintf( _x( 'Received on %1$s @ %2$s by <a href="mailto:%3$s">%4$s</a> %5$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $received ), wc_format_datetime( $received, get_option( 'time_format' ) ), esc_attr( $cancellation->get_email() ), esc_html( $cancellation->get_formatted_full_name( $cancellation->get_email() ) ), Admin::get_withdrawal_email_verified_html( $cancellation ) ) ); ?></p>
				<p><?php echo esc_html( eu_owb_get_contract_cancellation_requested_date_label( $cancellation ) ); ?></p>

				<?php if ( $cancellation->is_awaiting_email_confirmation() ) : ?>
					<p class="description"><?php echo esc_html_x( 'Awaiting email confirmation: The termination will be processed automatically as soon as the customer confirms the email address.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>
				<?php endif; ?>

				<?php if ( $cancellation->is_extraordinary() && $cancellation->get_cancellation_reason() ) : ?>
					<?php echo wp_kses_post( wpautop( esc_html( $cancellation->get_cancellation_reason() ) ) ); ?>
				<?php endif; ?>

				<?php echo self::get_action_buttons_html( $cancellation, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php
		}
	}

	public static function print_script() {
		if ( ! self::is_cancellation_screen() ) {
			return;
		}

		$nonce = wp_create_nonce( 'eu_owb_woocommerce_cancellation_action' );
		?>
		<script>
			jQuery( function( $ ) {
				var initContractSearch = function() {
					if ( ! $.fn.selectWoo ) {
						return;
					}

					$( 'select.eu-owb-contract-search' ).filter( ':not(.enhanced)' ).each( function() {
						$( this ).selectWoo( {
							allowClear: true,
							placeholder: $( this ).data( 'placeholder' ),
							minimumInputLength: 1,
							width: '240px',
							ajax: {
								url: ajaxurl,
								dataType: 'json',
								delay: 500,
								data: function( params ) {
									return {
										term: params.term,
										action: 'eu_owb_woocommerce_json_search_contracts',
										security: <?php echo wp_json_encode( $nonce ); ?>
									};
								},
								processResults: function( data ) {
									var terms = [];

									$.each( data || {}, function( id, text ) {
										terms.push( { id: id, text: text } );
									} );

									return { results: terms };
								},
								cache: true
							}
						} ).addClass( 'enhanced' );
					} );
				};

				initContractSearch();
				$( document.body ).on( 'wc-enhanced-select-init', initContractSearch );

				$( document ).on( 'click', '.eu-owb-ocb-toggle', function() {
					var $wrapper = $( this ).closest( '.eu-owb-ocb-actions' ),
						target = $( this ).data( 'toggle' );

					$wrapper.find( '.eu-owb-ocb-inline' ).not( '[data-for="' + target + '"]' ).addClass( 'hidden' );
					$wrapper.find( '.eu-owb-ocb-inline[data-for="' + target + '"]' ).toggleClass( 'hidden' ).find( 'input, textarea' ).first().trigger( 'focus' );

					return false;
				} );

				$( document ).on( 'click', '.eu-owb-cancellation-do', function() {
					var $button = $( this ),
						$content = $button.closest( '.eu-owb-ocb-inline, .eu-owb-order-inline-edit-wrapper' );

					if ( ! $content.length ) {
						$content = $button.closest( '.eu-owb-ocb-actions' );
					}

					if ( $button.hasClass( 'disabled' ) ) {
						return false;
					}

					$button.addClass( 'disabled' ).prop( 'disabled', true );

					$.post( ajaxurl, {
						action: 'eu_owb_woocommerce_cancellation_action',
						security: <?php echo wp_json_encode( $nonce ); ?>,
						cancellation_action: $button.data( 'action' ),
						id: $button.data( 'id' ),
						date: $content.find( '.eu-owb-cancellation-date' ).val() || '',
						reason: $content.find( '.eu-owb-cancellation-reason' ).val() || '',
						contract_id: $content.find( '.eu-owb-cancellation-contract' ).val() || ''
					} ).done( function( response ) {
						if ( response.success ) {
							window.location.reload();
						} else {
							$button.removeClass( 'disabled' ).prop( 'disabled', false );
							$content.find( '.eu-owb-cancellation-error' ).remove();
							$( '<p class="eu-owb-cancellation-error"></p>' ).text( response.data ).insertAfter( $button.closest( 'p, .eu-owb-order-withdrawal-request-buttons, .eu-owb-ocb-inline, .eu-owb-order-inline-edit-wrapper' ) );
						}
					} ).fail( function() {
						$button.removeClass( 'disabled' ).prop( 'disabled', false );
					} );

					return false;
				} );
			} );
		</script>
		<?php
	}

	public static function get_screen_id() {
		return Admin::can_view_woocommerce_menu_item() ? 'woocommerce_page_wc-owb-cancellations' : 'admin_page_wc-owb-cancellations';
	}

	public static function register_screen_ids( $screen_ids ) {
		$screen_ids[] = self::get_screen_id();

		return $screen_ids;
	}

	/**
	 * @param string $status
	 *
	 * @return int
	 */
	public static function get_count( $status ) {
		if ( 'trash' === $status ) {
			$status_key = 'trash';
		} else {
			$status_key = 'wc-ocb-' . Cancellation::maybe_remove_status_prefix( $status );
		}

		$result = wc_get_orders(
			array(
				'type'     => 'shop_order_cancel',
				'status'   => array( $status_key ),
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
			)
		);

		return absint( $result->total );
	}

	public static function register_menu() {
		/**
		 * Just like withdrawals, cancellations are reached via the orders list (view link) and
		 * the settings - the menu item is only registered while viewing the page.
		 */
		$show_in_menu = apply_filters( 'eu_owb_woocommerce_show_cancellations_in_menu', ! empty( $_GET['page'] ) && 'wc-owb-cancellations' === wc_clean( wp_unslash( $_GET['page'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $show_in_menu ) {
			return;
		}

		$count = current_user_can( 'edit_others_shop_orders' ) ? self::get_count( 'received' ) : 0;
		$title = _x( 'Terminations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );

		$hook = add_submenu_page(
			Admin::can_view_woocommerce_menu_item() ? 'woocommerce' : 'admin.php',
			$title,
			$title . ( $count ? ' <span class="menu-counter count-' . esc_attr( $count ) . '"><span class="processing-count">' . number_format_i18n( $count ) . '</span></span>' : '' ),
			'edit_shop_orders',
			'wc-owb-cancellations',
			array( __CLASS__, 'output_table' )
		);

		add_action( 'load-' . $hook, array( __CLASS__, 'setup_table' ) );
	}

	/**
	 * @var CancellationTable|null
	 */
	protected static $table = null;

	public static function setup_table() {
		self::$table = new CancellationTable();
		self::$table->process_bulk_action();
	}

	public static function output_table() {
		$table = self::$table ? self::$table : new CancellationTable();
		$table->prepare_items();
		?>
		<div class="wrap woocommerce_page_wc-orders eu-owb-cancellations">
			<h1 class="wp-heading-inline"><?php echo esc_html_x( 'Terminations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></h1>
			<?php echo wp_kses_post( Admin::get_list_switcher( 'cancellations' ) ); ?>
			<hr class="wp-header-end" />
			<?php $table->views(); ?>
			<form method="get">
				<input type="hidden" name="page" value="wc-owb-cancellations" />
				<?php if ( ! empty( $_GET['status'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
					<input type="hidden" name="status" value="<?php echo esc_attr( sanitize_key( wp_unslash( $_GET['status'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>" />
				<?php endif; ?>
				<?php $table->search_box( _x( 'Search terminations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), 'cancellation' ); ?>
				<?php $table->display(); ?>
			</form>
		</div>
		<?php
	}

	public static function bulk_notices() {
		$screen = get_current_screen();

		if ( ! $screen || self::get_screen_id() !== $screen->id || empty( $_GET['bulk_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$changed = isset( $_GET['changed'] ) ? absint( $_GET['changed'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$skipped = isset( $_GET['skipped'] ) ? absint( $_GET['skipped'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		/* translators: %s: number of cancellations */
		$message = sprintf( _nx( '%s termination updated.', '%s terminations updated.', $changed, 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), number_format_i18n( $changed ) );

		echo '<div class="updated"><p>' . esc_html( $message ) . '</p></div>';

		if ( $skipped > 0 ) {
			/* translators: %s: number of cancellations */
			$skipped_message = sprintf( _nx( '%s termination could not be confirmed automatically, e.g. because the date the contract ends is unknown. Please confirm it individually and choose the date the contract ends.', '%s terminations could not be confirmed automatically, e.g. because the date the contract ends is unknown. Please confirm them individually and choose the date the contract ends.', $skipped, 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), number_format_i18n( $skipped ) );

			echo '<div class="notice notice-warning"><p>' . esc_html( $skipped_message ) . '</p></div>';
		}
	}

	public static function ajax_action() {
		check_ajax_referer( 'eu_owb_woocommerce_cancellation_action', 'security' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( _x( 'Sorry, you are not allowed to do that.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
		}

		$id           = isset( $_POST['id'] ) ? absint( wp_unslash( $_POST['id'] ) ) : 0;
		$action       = isset( $_POST['cancellation_action'] ) ? sanitize_key( wp_unslash( $_POST['cancellation_action'] ) ) : '';
		$cancellation = eu_owb_get_contract_cancellation( $id );

		if ( ! $cancellation ) {
			wp_send_json_error( _x( 'Termination not found.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
		}

		$result = true;

		if ( 'confirm' === $action ) {
			$date = isset( $_POST['date'] ) ? eu_owb_parse_cancellation_date( wc_clean( wp_unslash( $_POST['date'] ) ) ) : null;

			$result = eu_owb_confirm_contract_cancellation( $cancellation, $date );
		} elseif ( 'reject' === $action ) {
			$result = eu_owb_reject_contract_cancellation( $cancellation, isset( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '' );
		} elseif ( 'trash' === $action ) {
			$parent = $cancellation->get_parent();
			$cancellation->delete();

			if ( $parent ) {
				$parent->add_order_note( sprintf( _x( 'Termination #%s has been deleted.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id() ), 0, true );
			}
		} elseif ( 'assign' === $action ) {
			$contract = isset( $_POST['contract_id'] ) ? wc_get_order( absint( wp_unslash( $_POST['contract_id'] ) ) ) : false;

			if ( ! $contract || ! in_array( $contract->get_type(), apply_filters( 'eu_owb_woocommerce_contract_cancellation_contract_types', array( 'shop_order', 'shop_subscription' ) ), true ) ) {
				$result = new \WP_Error( 'not_found', _x( 'Contract not found.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
			} else {
				$cancellation->update_parent( $contract );
				$cancellation->save();
				$cancellation->add_order_note( sprintf( _x( 'Contract #%s assigned manually.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $contract->get_order_number() ), 0, true );
				$contract->add_order_note( sprintf( _x( 'Termination #%s has been assigned to this contract.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $cancellation->get_id() ), 0, true );
			}
		} else {
			$result = new \WP_Error( 'invalid_action', _x( 'Invalid action.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
		}

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success();
	}

	public static function register_order_views() {
		$screen_id = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';

		add_filter( 'views_' . $screen_id, array( __CLASS__, 'register_order_view' ) );
		add_filter( 'views_edit-' . $screen_id, array( __CLASS__, 'register_order_view' ) );
	}

	public static function register_order_view( $views ) {
		$views['cancellations'] = '<a href="' . esc_url( Cancellation::get_admin_url() ) . '">' . esc_html_x( 'Terminations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . ' <span class="count">(' . esc_html( self::get_count( 'received' ) ) . ')</span></a>';

		return $views;
	}

	/**
	 * List processed cancellations within the edit screen of the contract (e.g. subscription) - just like withdrawals.
	 *
	 * @param string $screen_id
	 * @param \WP_Post|\WC_Order|null $post_or_order
	 */
	public static function add_meta_boxes( $screen_id, $post_or_order = null ) {
		if ( ! in_array( $screen_id, self::get_screen_ids(), true ) || self::get_screen_id() === $screen_id ) {
			return;
		}

		$order = is_a( $post_or_order, 'WC_Order' ) ? $post_or_order : ( is_a( $post_or_order, 'WP_Post' ) ? wc_get_order( $post_or_order->ID ) : null );

		if ( ! $order || empty( self::get_processed_cancellations( $order ) ) ) {
			return;
		}

		add_meta_box( 'eu-owb-contract-cancellations', _x( 'Terminations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( __CLASS__, 'output_meta_box' ), $screen_id, 'side', 'default' );
	}

	protected static function get_processed_cancellations( $order ) {
		return array_filter(
			eu_owb_get_contract_cancellations( $order ),
			function ( $cancellation ) {
				return $cancellation->has_status( array( 'confirmed', 'rejected' ) );
			}
		);
	}

	public static function output_meta_box( $post_or_order ) {
		$order = is_a( $post_or_order, 'WC_Order' ) ? $post_or_order : wc_get_order( $post_or_order->ID );

		if ( ! $order ) {
			return;
		}
		?>
		<ul class="withdrawals">
			<?php
			foreach ( self::get_processed_cancellations( $order ) as $cancellation ) :
				$received = $cancellation->get_date_received();
				?>
				<li class="withdrawal withdrawal-<?php echo esc_attr( Cancellation::maybe_remove_status_prefix( $cancellation->get_status() ) ); ?>">
					<div class="withdrawal-content">
						<p><?php echo wp_kses_post( sprintf( _x( '%1$s received on %2$s @ %3$s by <a href="mailto:%4$s">%5$s</a> %6$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_html( eu_owb_get_contract_cancellation_type_label( $cancellation ) ), wc_format_datetime( $received ), wc_format_datetime( $received, get_option( 'time_format' ) ), esc_attr( $cancellation->get_email() ), esc_html( $cancellation->get_formatted_full_name( $cancellation->get_email() ) ), Admin::get_withdrawal_email_verified_html( $cancellation ) ) ); ?></p>
						<p class="withdrawal-items">
							<?php
							if ( $cancellation->has_status( 'confirmed' ) && $cancellation->get_date_effective() ) {
								echo esc_html( sprintf( _x( 'Ends on %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $cancellation->get_date_effective() ) ) );
							} else {
								echo esc_html( eu_owb_get_contract_cancellation_requested_date_label( $cancellation ) );
							}
							?>
						</p>

						<?php if ( $cancellation->is_extraordinary() && $cancellation->get_cancellation_reason() ) : ?>
							<?php echo wp_kses_post( wpautop( esc_html( $cancellation->get_cancellation_reason() ) ) ); ?>
						<?php endif; ?>

						<?php if ( $cancellation->has_status( 'rejected' ) && $cancellation->get_rejection_reason() ) : ?>
							<?php echo wp_kses_post( wpautop( make_clickable( esc_html( $cancellation->get_rejection_reason() ) ) ) ); ?>
						<?php endif; ?>
					</div>

					<p class="meta">
						<?php if ( $cancellation->has_status( 'confirmed' ) && $cancellation->get_date_confirmed() ) : ?>
							<abbr class="confirmed-date"><?php echo esc_html( sprintf( _x( 'Confirmed %1$s at %2$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $cancellation->get_date_confirmed() ), wc_format_datetime( $cancellation->get_date_confirmed(), get_option( 'time_format' ) ) ) ); ?></abbr>
						<?php elseif ( $cancellation->has_status( 'rejected' ) && $cancellation->get_date_rejected() ) : ?>
							<abbr class="rejected-date"><?php echo esc_html( sprintf( _x( 'Rejected %1$s at %2$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $cancellation->get_date_rejected() ), wc_format_datetime( $cancellation->get_date_rejected(), get_option( 'time_format' ) ) ) ); ?></abbr>
						<?php endif; ?>

						<a href="#" class="delete_withdrawal eu-owb-cancellation-do" data-action="trash" data-id="<?php echo esc_attr( $cancellation->get_id() ); ?>" role="button"><?php echo esc_html_x( 'Delete termination', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></a>
					</p>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	/**
	 * Status of the cancellation page shown within the settings.
	 *
	 * @return array
	 */
	public static function get_page_status() {
		$page_id     = eu_owb_get_contract_cancellation_page_id();
		$page_exists = $page_id > 0 ? get_post( $page_id ) : false;
		$create_url  = wp_nonce_url( admin_url( 'admin-post.php?action=eu_owb_woocommerce_create_cancellation_page' ), 'eu_owb_woocommerce_create_cancellation_page' );
		$status      = 'valid';
		$reason      = '';
		$edit_url    = $page_exists ? admin_url( 'post.php?post=' . absint( $page_id ) . '&action=edit' ) : $create_url;

		if ( ! $page_exists ) {
			$status = 'invalid';
			$reason = _x( 'Page is missing', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		} elseif ( ! Cancellation::page_has_form( $page_id ) ) {
			$status   = 'invalid';
			$reason   = _x( 'Shortcode is missing', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$edit_url = $create_url;
		} elseif ( 'publish' !== get_post_status( $page_id ) ) {
			$status = 'invalid';
			$reason = _x( 'Invisible to visitors', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		return array(
			'status'         => $status,
			'invalid_reason' => $reason,
			'edit_url'       => $edit_url,
		);
	}

	public static function create_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( wc_clean( wp_unslash( $_GET['_wpnonce'] ) ), 'eu_owb_woocommerce_create_cancellation_page' ) ) {
			wp_die( '', 400 );
		}

		$page_id = eu_owb_get_contract_cancellation_page_id();

		if ( $page_id > 0 && get_post( $page_id ) && ! Cancellation::page_has_form( $page_id ) ) {
			Install::update_page_content( $page_id, '[eu_owb_contract_cancellation_form]' );
		} elseif ( $page_id <= 0 || ! get_post( $page_id ) ) {
			Install::maybe_create_cancellation_page();
		}

		wp_safe_redirect( esc_url_raw( wp_get_referer() ? wp_get_referer() : \Vendidero\OrderWithdrawalButton\Settings::get_cancellation_settings_url() ) );
		exit;
	}
}
