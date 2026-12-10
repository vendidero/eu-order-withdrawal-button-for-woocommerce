<?php
/**
 * Customer contract cancellation received (receipt confirmation).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-contract-cancellation-received.php.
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

$received   = $cancellation->get_date_received();
$paragraphs = array(
	sprintf( _x( 'We hereby confirm that we received your cancellation on %1$s at %2$s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $received ), wc_format_datetime( $received, wc_time_format() ) ),
);

if ( $cancellation->has_status( 'confirmed' ) && $cancellation->get_date_effective() ) {
	$paragraphs[] = sprintf( _x( 'Your contract ends on %s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $cancellation->get_date_effective() ) );
} elseif ( $cancellation->get_date_requested() ) {
	$paragraphs[] = sprintf( _x( 'You requested to end your contract as of %s. We will check your cancellation and confirm the date your contract ends separately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), eu_owb_format_cancellation_date( $cancellation->get_date_requested() ) );
} else {
	$paragraphs[] = _x( 'Your contract ends at the earliest possible date. We will check your cancellation and confirm the exact date your contract ends separately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
}

/*
 * @hooked WC_Emails::email_header() Output the email header
 */
do_action( 'woocommerce_email_header', $email_heading, $email ); ?>

<?php echo $email_improvements_enabled ? '<div class="email-introduction">' : ''; ?>

<p>
<?php
if ( ! empty( $cancellation_name ) ) {
	/* translators: %s: Customer full name */
	printf( esc_html_x( 'Hi %s,', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_html( $cancellation_name ) );
} else {
	echo esc_html_x( 'Hi,', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
}
?>
</p>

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
