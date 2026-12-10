<?php
/**
 * Contract cancellation summary shown after submitting the cancellation (to be saved/printed by the customer).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/forms/contract-cancellation-summary.php.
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
$received = $cancellation->get_date_received();
?>
<div class="contract-cancellation-summary" id="contract-cancellation-summary">
	<p class="woocommerce-message" role="status">
		<?php echo esc_html( sprintf( _x( 'Thank you. We received your cancellation on %1$s at %2$s. We have sent a confirmation to %3$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $received ), wc_format_datetime( $received, wc_time_format() ), $cancellation->get_email() ) ); ?>
	</p>

	<h3><?php echo esc_html_x( 'Your cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></h3>

	<table class="shop_table contract-cancellation-summary-table">
		<tbody>
			<?php foreach ( eu_owb_get_contract_cancellation_summary( $cancellation ) as $row ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $row['label'] ); ?></th>
					<td><?php echo nl2br( esc_html( $row['value'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<p class="contract-cancellation-summary-actions no-print">
		<button type="button" class="button contract-cancellation-print<?php echo esc_attr( eu_owb_wp_theme_get_element_class_name( 'button' ) ? ' ' . eu_owb_wp_theme_get_element_class_name( 'button' ) : '' ); ?>"><?php echo esc_html_x( 'Save or print cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></button>
	</p>
</div>
