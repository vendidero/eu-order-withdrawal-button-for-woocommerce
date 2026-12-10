<?php
/**
 * Email confirmation link (double opt-in) within the contract cancellation receipt.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/email-contract-cancellation-confirmation-link.php.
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
 * @var string $confirmation_url
 */
$email_improvements_enabled = \Vendidero\OrderWithdrawalButton\Package::has_email_improvements_enabled();
$heading_class              = $email_improvements_enabled ? 'email-order-detail-heading' : '';
$button_label               = _x( 'Confirm email address', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
?>
<h2 class="<?php echo esc_attr( $heading_class ); ?>"><?php echo esc_html_x( 'Have your cancellation processed right away', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></h2>

<div class="cancellation__confirmation_link_wrapper" style="margin-bottom: 40px;">
	<p><?php echo esc_html_x( 'Your cancellation is effective already. Confirm your email address to have it processed right away—otherwise we will check your cancellation and confirm the date your contract ends separately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></p>

	<?php
	if ( \Vendidero\OrderWithdrawalButton\Package::email_button_template_exists() ) :
		wc_get_template(
			'emails/email-button.php',
			array(
				'url'   => $confirmation_url,
				'label' => $button_label,
			)
		);
	else :
		?>
		<a href="<?php echo esc_url( $confirmation_url ); ?>" class="cancellation__confirmation_link" id="notification__action_button">
			<?php echo esc_html( $button_label ); ?>
		</a>
	<?php endif; ?>
</div>
