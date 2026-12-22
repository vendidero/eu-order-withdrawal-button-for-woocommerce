<?php
/**
 * Keep order form - allows the customer to retract an (unprocessed) withdrawal request, e.g. in case the customer changed its mind.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/forms/order-withdrawal-keep-order.php.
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
 * @var \Vendidero\OrderWithdrawalButton\WithdrawalOrder|null $withdrawal
 * @var \WC_Order|null $order
 * @var bool $is_retractable
 */
$button_class = eu_owb_get_element_class_name( 'button' ) ? ' ' . eu_owb_get_element_class_name( 'button' ) : '';
?>
<div class="woocommerce order-withdrawal-keep-order">
	<?php if ( ! $withdrawal ) : ?>
		<p class="woocommerce-error" role="alert"><?php echo wp_kses_post( sprintf( _x( 'Sorry, we were unable to find your withdrawal request. Please use the link from the email we have sent to you - if the issue persists, please <a href="%s">contact support</a> for help.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( eu_owb_get_contact_support_url() ) ) ); ?></p>
	<?php elseif ( $withdrawal->has_status( 'retracted' ) ) : ?>
		<p class="woocommerce-message" role="status">
			<?php
			if ( $withdrawal->get_date_retracted() ) {
				echo esc_html( sprintf( _x( 'You have retracted your withdrawal request on %1$s at %2$s. You keep your order %3$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $withdrawal->get_date_retracted() ), wc_format_datetime( $withdrawal->get_date_retracted(), wc_time_format() ), $withdrawal->get_order_number() ? $withdrawal->get_order_number() : $withdrawal->get_contract_identification() ) );
			} else {
				echo esc_html_x( 'You have retracted your withdrawal request and keep your order.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			}
			?>
		</p>
	<?php elseif ( ! $is_retractable ) : ?>
		<p class="woocommerce-info" role="status"><?php echo wp_kses_post( sprintf( _x( 'Your withdrawal request has already been processed and can no longer be retracted. Please <a href="%s">contact us</a> in case you would like to keep your order.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( eu_owb_get_contact_support_url() ) ) ); ?></p>
	<?php else : ?>
		<p><?php echo esc_html( sprintf( _x( 'You have submitted a withdrawal request for your order %1$s on %2$s at %3$s. Changed your mind? Retract your withdrawal request and keep your order instead.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), $withdrawal->get_order_number() ? $withdrawal->get_order_number() : $withdrawal->get_contract_identification(), wc_format_datetime( $withdrawal->get_date_received() ), wc_format_datetime( $withdrawal->get_date_received(), wc_time_format() ) ) ); ?></p>

		<?php if ( count( $withdrawal->get_items() ) > 0 ) : ?>
			<h3><?php echo esc_html_x( 'Your withdrawal request', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></h3>

			<ul class="order-withdrawal-keep-order-items">
				<?php foreach ( $withdrawal->get_items() as $item ) : ?>
					<li><?php echo wp_kses_post( sprintf( _x( '%1$s x %2$s', 'owb-item-quantity', 'eu-order-withdrawal-button-for-woocommerce' ), $item->get_name(), wc_stock_amount( $item->get_quantity() ) ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>

		<form method="post" class="order-withdrawal-keep-order-form">
			<?php if ( is_user_logged_in() ) : ?>
				<?php wp_nonce_field( 'eu_owb_keep_order_' . $withdrawal->get_id() ); ?>
			<?php endif; ?>
			<input type="hidden" name="eu_owb_keep_order" value="yes" />
			<button type="submit" class="button<?php echo esc_attr( $button_class ); ?>"><?php echo esc_html_x( 'Retract withdrawal and keep order', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></button>
		</form>
	<?php endif; ?>
</div>
