<?php

namespace Vendidero\OrderWithdrawalButton\Admin;

use Vendidero\OrderWithdrawalButton\Cancellation;
use Vendidero\OrderWithdrawalButton\CancellationOrder;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Admin list of contract cancellations.
 */
class CancellationTable extends \WP_List_Table {

	protected $order_type = 'shop_order_cancel';

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'cancellation',
				'plural'   => 'cancellations',
				'ajax'     => false,
				'screen'   => CancellationAdmin::get_screen_id(),
			)
		);
	}

	public function get_columns() {
		return apply_filters(
			'eu_owb_woocommerce_cancellations_list_table_columns',
			array(
				'cb'            => '<input type="checkbox" />',
				'cancellation'  => _x( 'Cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'order_number'  => _x( 'Contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'order_date'    => _x( 'Date', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'requested'     => _x( 'Point in time', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'reason'        => _x( 'Reason', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'order_address' => _x( 'Address', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'order_status'  => _x( 'Status', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'wc_actions'    => _x( 'Actions', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			)
		);
	}

	protected function get_current_status() {
		$status = isset( $_REQUEST['status'] ) ? sanitize_key( wp_unslash( $_REQUEST['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'trash' === $status || array_key_exists( 'wc-ocb-' . $status, Cancellation::get_statuses() ) ) {
			return $status;
		}

		return '';
	}

	public function prepare_items() {
		$per_page = 20;
		$status   = $this->get_current_status();
		$search   = isset( $_REQUEST['s'] ) ? wc_clean( wp_unslash( $_REQUEST['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$args     = array(
			'type'     => $this->order_type,
			'limit'    => $per_page,
			'page'     => $this->get_pagenum(),
			'paginate' => true,
			'orderby'  => 'date',
			'order'    => 'DESC',
			'status'   => $status ? ( 'trash' === $status ? array( 'trash' ) : array( 'wc-ocb-' . $status ) ) : array_keys( Cancellation::get_statuses() ),
		);

		if ( ! empty( $search ) ) {
			if ( is_numeric( $search ) ) {
				$args['post__in'] = array( absint( $search ) );
			} elseif ( ! \Vendidero\OrderWithdrawalButton\Package::is_hpos_enabled() ) {
				/**
				 * The CPT order query does not support meta queries.
				 */
				$args['post__in'] = array_merge( $this->search_cpt( $search ), array( 0 ) );
			} else {
				$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'OR',
					array(
						'key'     => '_email',
						'value'   => $search,
						'compare' => 'LIKE',
					),
					array(
						'key'     => '_last_name',
						'value'   => $search,
						'compare' => 'LIKE',
					),
					array(
						'key'     => '_contract_identification',
						'value'   => $search,
						'compare' => 'LIKE',
					),
				);
			}
		}

		$result      = wc_get_orders( apply_filters( 'eu_owb_woocommerce_cancellation_table_query_args', $args ) );
		$this->items = $result->orders;

		$this->set_pagination_args(
			array(
				'total_items' => $result->total,
				'per_page'    => $per_page,
				'total_pages' => $result->max_num_pages,
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Search cancellations stored as posts by email, name and contract.
	 *
	 * @param string $search
	 *
	 * @return int[]
	 */
	protected function search_cpt( $search ) {
		global $wpdb;

		return array_map(
			'absint',
			$wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					"SELECT DISTINCT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE p.post_type = %s AND pm.meta_key IN ('_email', '_first_name', '_last_name', '_contract_identification') AND pm.meta_value LIKE %s LIMIT 500",
					$this->order_type,
					'%' . $wpdb->esc_like( $search ) . '%'
				)
			)
		);
	}

	protected function get_views() {
		$current = $this->get_current_status();
		$views   = array(
			'all' => sprintf( '<a href="%1$s" class="%2$s">%3$s</a>', esc_url( Cancellation::get_admin_url() ), '' === $current ? 'current' : '', esc_html_x( 'All', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ),
		);

		foreach ( array_merge( array_keys( Cancellation::get_statuses() ), array( 'trash' ) ) as $status ) {
			$status_slug = Cancellation::maybe_remove_status_prefix( $status );
			$count       = CancellationAdmin::get_count( $status_slug );

			if ( 'trash' === $status_slug && ! $count ) {
				continue;
			}

			$views[ $status_slug ] = sprintf( '<a href="%1$s" class="%2$s">%3$s <span class="count">(%4$s)</span></a>', esc_url( add_query_arg( array( 'status' => $status_slug ), Cancellation::get_admin_url() ) ), $status_slug === $current ? 'current' : '', esc_html( Cancellation::get_status_name( $status_slug ) ), esc_html( number_format_i18n( $count ) ) );
		}

		return $views;
	}

	protected function get_bulk_actions() {
		if ( 'trash' === $this->get_current_status() ) {
			return array(
				'untrash' => _x( 'Restore', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'delete'  => _x( 'Delete permanently', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			);
		}

		return array(
			'confirm' => _x( 'Confirm (contracts with known end date only)', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			'trash'   => _x( 'Move to Trash', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
		);
	}

	public function process_bulk_action() {
		$action = $this->current_action();

		if ( ! $action || empty( $_REQUEST['cancellation'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		check_admin_referer( 'bulk-cancellations' );

		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$changed = 0;
		$skipped = 0;

		foreach ( array_map( 'absint', (array) wp_unslash( $_REQUEST['cancellation'] ) ) as $id ) {
			$cancellation = eu_owb_get_contract_cancellation( $id );

			if ( ! $cancellation ) {
				continue;
			}

			if ( 'confirm' === $action ) {
				$result = eu_owb_confirm_contract_cancellation( $cancellation );

				if ( ! is_wp_error( $result ) ) {
					++$changed;
				} else {
					++$skipped;
				}
			} elseif ( 'trash' === $action ) {
				$cancellation->delete();
				++$changed;
			} elseif ( 'untrash' === $action ) {
				$cancellation->get_data_store()->untrash_withdrawal( $cancellation );
				++$changed;
			} elseif ( 'delete' === $action ) {
				$cancellation->delete( true );
				++$changed;
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'status'      => $this->get_current_status(),
					'bulk_action' => $action,
					'changed'     => $changed,
					'skipped'     => $skipped,
				),
				Cancellation::get_admin_url()
			)
		);
		exit;
	}

	public function no_items() {
		echo esc_html_x( 'No cancellations found.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="cancellation[]" value="%s" />', esc_attr( $item->get_id() ) );
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function single_row( $item ) {
		echo '<tr id="cancellation-' . esc_attr( $item->get_id() ) . '" class="' . esc_attr( 'status-' . Cancellation::maybe_remove_status_prefix( $item->get_status() ) ) . '">';
		$this->single_row_columns( $item );
		echo '</tr>';
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_cancellation( $item ) {
		$label = $item->is_extraordinary() ? _x( 'Extraordinary %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : _x( 'Ordinary %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		return '<mark class="order-status status-ocb-type-' . esc_attr( $item->is_extraordinary() ? 'extraordinary' : 'ordinary' ) . '"><span>' . esc_html( sprintf( $label, $item->get_id() ) ) . '</span></mark>';
	}

	/**
	 * The reason for the extraordinary cancellation (as provided by the customer).
	 *
	 * @param CancellationOrder $item
	 */
	public function column_reason( $item ) {
		if ( $item->is_extraordinary() && $item->get_cancellation_reason() ) {
			return wp_kses( nl2br( esc_html( $item->get_cancellation_reason() ) ), array( 'br' => array() ) );
		}

		return '';
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_order_number( $item ) {
		$verified = Admin::get_withdrawal_email_verified_html( $item );
		$html     = '';

		if ( $item->has_status( 'received' ) && ! $item->has_parent() ) {
			$html .= '<a class="order-preview order-search eu-owb-order-toggle-order-search" href="#" title="' . esc_attr_x( 'Assign contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '"></a>';
		}

		if ( $parent = $item->get_parent() ) {
			$html .= '<a href="' . esc_url( $parent->get_edit_order_url() ) . '" class="order-view"><strong>' . esc_html( $item->get_parent_title() ) . '</strong></a>' . $verified;
		} else {
			$html .= '<strong>' . esc_html( $item->get_contract_identification( 'edit' ) ) . '</strong>' . $verified;

			if ( $suspected_id = absint( $item->get_meta( '_suspected_parent_id' ) ) ) {
				$html .= '<span class="description">' . esc_html( sprintf( _x( 'Suspected contract: #%s (email does not match)', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $suspected_id ) ) . '</span>';
			}
		}

		if ( $item->has_status( 'received' ) && ! $item->has_parent() ) {
			$suspected = absint( $item->get_meta( '_suspected_parent_id' ) ) ? wc_get_order( absint( $item->get_meta( '_suspected_parent_id' ) ) ) : false;

			$html .= '<div class="eu-owb-order-inline-edit-wrapper eu-owb-ocb-inline inline-single-row hidden">';
			$html .= '<select class="eu-owb-cancellation-contract eu-owb-contract-search" data-placeholder="' . esc_attr_x( 'Search for a subscription or order', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '" data-allow_clear="true">';

			if ( $suspected ) {
				$html .= '<option value="' . esc_attr( $suspected->get_id() ) . '" selected="selected">' . esc_html( CancellationAdmin::get_contract_title( $suspected ) ) . '</option>';
			}

			$html .= '</select>';
			$html .= '<button type="button" class="button button-primary eu-owb-cancellation-assign eu-owb-cancellation-do" data-action="assign" data-id="' . esc_attr( $item->get_id() ) . '" title="' . esc_attr_x( 'Assign', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '"><span class="btn-text"><span class="dashicons dashicons-saved"></span></span></button>';
			$html .= '</div>';
		}

		return $html;
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_order_date( $item ) {
		$date = $item->get_date_received();

		if ( ! $date ) {
			return '&ndash;';
		}

		if ( $date->getTimestamp() > strtotime( '-1 day', time() ) && $date->getTimestamp() <= time() ) {
			$show_date = sprintf( _x( '%s ago', 'owb-human-readable-time-diff', 'eu-order-withdrawal-button-for-woocommerce' ), human_time_diff( $date->getTimestamp(), time() ) );
		} else {
			$show_date = wc_format_datetime( $date );
		}

		return sprintf( '<time datetime="%1$s" title="%2$s">%3$s</time>', esc_attr( $date->date( 'c' ) ), esc_attr( $date->date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ), esc_html( $show_date ) );
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_requested( $item ) {
		if ( $item->has_status( 'confirmed' ) && $item->get_date_effective() ) {
			return '<strong>' . esc_html( sprintf( _x( 'Ends on %s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $item->get_date_effective() ) ) ) . '</strong>';
		}

		return esc_html( eu_owb_get_contract_cancellation_requested_date_label( $item ) );
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_order_address( $item ) {
		$html = '<span class="eu-owb-cancellation-name">' . esc_html( $item->get_formatted_full_name() ) . '</span>';

		if ( $item->get_email() ) {
			$html .= '<a class="eu-owb-cancellation-email" href="' . esc_url( 'mailto:' . $item->get_email() ) . '" title="' . esc_attr( $item->get_email() ) . '">' . esc_html( $item->get_email() ) . '</a>';
		}

		return $html;
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_order_status( $item ) {
		$html = sprintf( '<mark class="order-status %s"><span>%s</span></mark>', esc_attr( sanitize_html_class( 'status-' . $item->get_status() ) ), esc_html( Cancellation::get_status_name( $item->get_status() ) ) );

		if ( $item->has_status( 'rejected' ) && $item->get_rejection_reason() ) {
			$html .= '<span class="description">' . esc_html( wp_trim_words( $item->get_rejection_reason(), 12 ) ) . '</span>';
		} elseif ( $item->is_awaiting_email_confirmation() ) {
			$html .= '<span class="description">' . esc_html_x( 'Awaiting email confirmation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</span>';
		} elseif ( $item->has_status( 'received' ) && $item->get_date_email_confirmed() ) {
			$html .= '<span class="description">' . esc_html_x( 'Email confirmed', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</span>';
		}

		return $html;
	}

	/**
	 * @param CancellationOrder $item
	 */
	public function column_wc_actions( $item ) {
		return CancellationAdmin::get_action_buttons_html( $item, true );
	}

	protected function column_default( $item, $column_name ) {
		return '';
	}
}
