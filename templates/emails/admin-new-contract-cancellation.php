<?php
/**
 * Admin new contract cancellation.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/admin-new-contract-cancellation.php.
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

$paragraphs = array(
	_x( 'You’ve received a new cancellation:', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
);

if ( $cancellation->has_status( 'confirmed' ) && $cancellation->get_date_effective() ) {
	$paragraphs[] = sprintf( _x( 'The cancellation has been processed automatically. The contract ends on %s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $cancellation->get_date_effective() ) );
} elseif ( $cancellation->is_awaiting_email_confirmation() ) {
	$paragraphs[] = _x( 'The customer has been asked to confirm the email address. The cancellation will be processed automatically after confirmation—you may process it manually at any time.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
} else {
	$paragraphs[] = _x( 'Please process the cancellation and confirm the date the contract ends to the customer.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
}

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<?php foreach ( $paragraphs as $paragraph ) : ?>
	<?php echo wp_kses_post( wpautop( make_clickable( esc_html( $paragraph ) ) ) ); ?>
<?php endforeach; ?>

<?php echo $email_improvements_enabled ? '</div>' : ''; ?>

<?php
do_action( 'eu_owb_woocommerce_contract_cancellation_details', $cancellation, $sent_to_admin, $plain_text, $email );

if ( $additional_content ) {
	echo $email_improvements_enabled ? '<table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation"><tr><td class="email-additional-content">' : '';
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
	echo $email_improvements_enabled ? '</td></tr></table>' : '';
}

/*
 * @hooked WC_Emails::email_footer() Output the email footer
 */
do_action( 'woocommerce_email_footer', $email );
