<?php
/**
 * Customer contract cancellation rejected.
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/emails/customer-contract-cancellation-rejected.php.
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
	_x( 'We regret to inform you that we could not accept your cancellation.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
);

if ( $cancellation->get_rejection_reason() ) {
	$paragraphs[] = $cancellation->get_rejection_reason();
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
