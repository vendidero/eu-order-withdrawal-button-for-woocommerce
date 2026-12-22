<?php
/**
 * Email keep order link - allows the customer to retract the withdrawal request and keep the order.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/email-withdrawal-keep-order-link.php.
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

$email_improvements_enabled = \Vendidero\OrderWithdrawalButton\Package::has_email_improvements_enabled();
$heading_class              = $email_improvements_enabled ? 'email-order-detail-heading' : '';
$keep_order_label           = esc_html_x( 'Keep my order', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
?>
<h2 class="<?php echo esc_attr( $heading_class ); ?>"><?php echo esc_html_x( 'Changed your mind?', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></h2>

<div class="withdrawal__keep_order_link_wrapper" style="margin-bottom: 40px;">
	<p><?php echo esc_html_x( 'As long as we have not processed your withdrawal request, you may retract it and keep your order instead.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>

	<?php
	if ( \Vendidero\OrderWithdrawalButton\Package::email_button_template_exists() ) :
		wc_get_template(
			'emails/email-button.php',
			array(
				'url'   => $keep_order_url,
				'label' => $keep_order_label,
			)
		);
	else :
		?>
		<a href="<?php echo esc_url( $keep_order_url ); ?>" class="withdrawal__keep_order_link">
			<?php echo esc_html( $keep_order_label ); ?>
		</a>
	<?php endif; ?>
</div>
