<?php
/**
 * Email confirmation (double opt-in) of a contract cancellation, reached via the link sent by email.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/forms/contract-cancellation-email-confirmation.php.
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
 * @var \Vendidero\OrderWithdrawalButton\CancellationOrder|null $cancellation
 * @var string $token
 */
$button_class = eu_owb_wp_theme_get_element_class_name( 'button' ) ? ' ' . eu_owb_wp_theme_get_element_class_name( 'button' ) : '';
?>
<div class="contract-cancellation-summary contract-cancellation-email-confirmation" id="contract-cancellation-summary">
	<?php if ( ! $cancellation ) : ?>
		<p class="woocommerce-error" role="alert"><?php echo esc_html_x( 'This link is invalid. Please use the link from the latest email we have sent to you.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>
		<p><a class="button<?php echo esc_attr( $button_class ); ?>" href="<?php echo esc_url( eu_owb_get_contract_cancellation_page_permalink() ); ?>"><?php echo esc_html( \Vendidero\OrderWithdrawalButton\Cancellation::get_button_text() ); ?></a></p>
	<?php else : ?>
		<?php if ( $cancellation->is_awaiting_email_confirmation() ) : ?>
		<p class="woocommerce-info" role="status"><?php echo esc_html_x( 'Your cancellation has been received. Please confirm your email address to have it processed right away. Otherwise we will check your cancellation and confirm the date your contract ends separately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>
	<?php elseif ( $cancellation->has_status( 'confirmed' ) && $cancellation->get_date_effective() ) : ?>
		<p class="woocommerce-message" role="status"><?php echo esc_html( sprintf( _x( 'Your cancellation has been processed. Your contract ends on %1$s. We have sent a confirmation to %2$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $cancellation->get_date_effective() ), $cancellation->get_email() ) ); ?></p>
	<?php elseif ( $cancellation->has_status( 'received' ) ) : ?>
		<p class="woocommerce-message" role="status"><?php echo esc_html_x( 'Thank you for confirming your email address. We will check your cancellation and confirm the date your contract ends separately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>
	<?php else : ?>
		<p class="woocommerce-info" role="status"><?php echo esc_html_x( 'Your cancellation has already been processed. Please check your emails for details.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>
	<?php endif; ?>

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

		<?php if ( $cancellation->is_awaiting_email_confirmation() ) : ?>
		<form method="post" class="contract-cancellation-email-confirmation-form no-print">
			<input type="hidden" name="eu_owb_confirm_cancellation_email" value="yes" />
			<button type="submit" class="button<?php echo esc_attr( $button_class ); ?>"><?php echo esc_html_x( 'Confirm email address', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></button>
		</form>
	<?php else : ?>
		<p class="contract-cancellation-summary-actions no-print">
			<button type="button" class="button contract-cancellation-print<?php echo esc_attr( $button_class ); ?>"><?php echo esc_html_x( 'Save or print cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></button>
		</p>
	<?php endif; ?>
	<?php endif; ?>
</div>
