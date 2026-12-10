<?php
/**
 * Email contract cancellation details.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/email-contract-cancellation-details.php.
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
$email_improvements_enabled = \Vendidero\OrderWithdrawalButton\Package::has_email_improvements_enabled();
$cancellation_name          = $cancellation->get_formatted_full_name();
$heading_class              = $email_improvements_enabled ? 'email-order-detail-heading' : '';
?>
<h2 class="<?php echo esc_attr( $heading_class ); ?>"><?php echo esc_html( $sent_to_admin ? _x( 'Cancellation details', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : _x( 'Your cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ); ?></h2>

<ul style="margin-bottom: <?php echo $email_improvements_enabled ? '24px' : '40px'; ?>;">
	<?php foreach ( eu_owb_get_contract_cancellation_summary( $cancellation, $sent_to_admin ) as $key => $row ) : ?>
		<li><strong><?php echo esc_html( $row['label'] ); ?>:</strong> <span class="text"><?php echo wp_kses_post( nl2br( esc_html( $row['value'] ) ) ); ?></span></li>
	<?php endforeach; ?>
</ul>

<?php if ( $sent_to_admin ) : ?>
	<p><a class="link" href="<?php echo esc_url( $cancellation->get_edit_order_url() ); ?>"><?php echo esc_html_x( 'View cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></a></p>
<?php endif; ?>
