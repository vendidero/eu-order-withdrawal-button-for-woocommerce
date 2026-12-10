<?php
/**
 * Contract cancellation form (confirmation page).
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/forms/contract-cancellation.php.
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

use Vendidero\OrderWithdrawalButton\Cancellation;
use Vendidero\OrderWithdrawalButton\Package;

$form_row_tag = Package::force_div_form_field() ? 'div' : 'p';
?>
<form class="woocommerce-form woocommerce-form-contract-cancellation contract-cancellation" method="post">
	<?php do_action( 'eu_owb_woocommerce_return_request_form_start' ); ?>
	<?php do_action( 'eu_owb_woocommerce_contract_cancellation_form_start' ); ?>

	<div class="eu-owb-notice-wrapper"></div>

	<div class="eu-owb-form-fields">
		<fieldset class="contract-cancellation-fieldset contract-cancellation-type">
			<legend><?php echo esc_html_x( 'Type of cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></legend>
			<?php
			eu_owb_contract_cancellation_radio_field(
				'cancellation_type',
				array(
					'ordinary'      => _x( 'Ordinary cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'extraordinary' => _x( 'Extraordinary cancellation (e.g. for good cause)', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				),
				'ordinary'
			);

			woocommerce_form_field(
				'cancellation_reason',
				array(
					'type'              => 'textarea',
					'label'             => _x( 'Reason for the extraordinary cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'             => array( 'form-row-full', 'form-row-cancellation-reason', 'hidden' ),
					'id'                => 'contract-cancellation-cancellation-reason',
					'required'          => Cancellation::is_field_required( 'cancellation_reason' ),
					'custom_attributes' => array(
						'maxlength' => 1000,
					),
				)
			);
			?>
		</fieldset>

		<fieldset class="contract-cancellation-fieldset contract-cancellation-contract">
			<legend><?php echo esc_html_x( 'Contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></legend>
			<?php
			if ( ! empty( $contracts ) ) {
				woocommerce_form_field(
					'contract_id',
					array(
						'type'     => 'select',
						'label'    => _x( 'Which contract do you want to cancel?', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
						'class'    => array( 'form-row-full', 'form-row-contract-id' ),
						'id'       => 'contract-cancellation-contract-id',
						'default'  => $selected_contract,
						'required' => Cancellation::is_field_required( 'contract_identification' ),
						'options'  => array( '' => _x( 'Other contract', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) ) + $contracts,
					)
				);
			}

			woocommerce_form_field(
				'contract_identification',
				array(
					'label'             => _x( 'Contract identification, e.g. subscription number', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'             => array_filter( array( 'form-row-full', 'form-row-contract-identification', ( ! empty( $contracts ) && $selected_contract ) ? 'hidden' : '' ) ),
					'id'                => 'contract-cancellation-contract-identification',
					'autocomplete'      => 'off',
					'required'          => Cancellation::is_field_required( 'contract_identification' ),
					'custom_attributes' => array(
						'maxlength' => 100,
					),
				)
			);
			?>
		</fieldset>

		<fieldset class="contract-cancellation-fieldset contract-cancellation-date">
			<legend><?php echo esc_html_x( 'Point in time', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></legend>
			<?php
			eu_owb_contract_cancellation_radio_field(
				'cancellation_date_type',
				array(
					'earliest' => _x( 'At the earliest possible date', 'owb-cancellation-date', 'eu-order-withdrawal-button-for-woocommerce' ),
					'date'     => _x( 'As of a certain date', 'owb-cancellation-date', 'eu-order-withdrawal-button-for-woocommerce' ),
				),
				'earliest'
			);

			woocommerce_form_field(
				'cancellation_date',
				array(
					'type'              => 'date',
					'label'             => _x( 'Date', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'             => array( 'form-row-full', 'form-row-cancellation-date', 'hidden' ),
					'id'                => 'contract-cancellation-cancellation-date',
					'required'          => true,
					'custom_attributes' => array(
						'min' => eu_owb_get_local_datetime()->date( 'Y-m-d' ),
					),
				)
			);
			?>
		</fieldset>

		<fieldset class="contract-cancellation-fieldset contract-cancellation-personal">
			<legend><?php echo esc_html_x( 'Your details', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ); ?></legend>
			<?php
			woocommerce_form_field(
				'first_name',
				array(
					'label'             => _x( 'First name', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'             => array( 'form-row-first', 'form-row-first-name' ),
					'id'                => 'contract-cancellation-first-name',
					'autocomplete'      => 'given-name',
					'default'           => $default_first,
					'required'          => Cancellation::is_field_required( 'first_name' ),
					'custom_attributes' => array(
						'maxlength' => 40,
					),
				)
			);

			woocommerce_form_field(
				'last_name',
				array(
					'label'             => _x( 'Last name', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'             => array( 'form-row-last', 'form-row-last-name' ),
					'id'                => 'contract-cancellation-last-name',
					'autocomplete'      => 'family-name',
					'default'           => $default_last,
					'required'          => Cancellation::is_field_required( 'last_name' ),
					'custom_attributes' => array(
						'maxlength' => 40,
					),
				)
			);
			?>
			<div class="clear"></div>
			<?php
			woocommerce_form_field(
				'email',
				array(
					'type'         => 'email',
					'label'        => _x( 'Email', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'        => array( 'form-row-full', 'form-row-email', 'validate-email' ),
					'id'           => 'contract-cancellation-email',
					'autocomplete' => 'email',
					'default'      => $default_email,
					'required'     => true,
				)
			);

			woocommerce_form_field(
				'email_repeat',
				array(
					'label'        => _x( 'Email (repeat)', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'class'        => array( 'form-row-full', 'form-row-email-repeat' ),
					'id'           => 'contract-cancellation-email-repeat',
					'autocomplete' => 'email',
					'default'      => '',
					'required'     => true,
				)
			);
			?>
		</fieldset>

		<?php do_action( 'eu_owb_woocommerce_contract_cancellation_form_before_submit' ); ?>

		<<?php echo esc_html( $form_row_tag ); ?> class="form-row form-row-submit" id="contract-cancellation-submit">
			<?php wp_nonce_field( 'eu_owb_woocommerce_contract_cancellation' ); ?>
			<button type="submit" class="woocommerce-button button contract-cancellation__submit<?php echo esc_attr( eu_owb_wp_theme_get_element_class_name( 'button' ) ? ' ' . eu_owb_wp_theme_get_element_class_name( 'button' ) : '' ); ?>" name="contract_cancellation" value="<?php echo esc_attr( Cancellation::get_submit_button_text() ); ?>"><?php echo esc_html( Cancellation::get_submit_button_text() ); ?></button>
		</<?php echo esc_html( $form_row_tag ); ?>>
	</div>

	<div class="contract-cancellation-summary-wrapper"></div>

	<div class="clear"></div>
	<?php do_action( 'eu_owb_woocommerce_contract_cancellation_form_end' ); ?>
	<?php do_action( 'eu_owb_woocommerce_return_request_form_end' ); ?>
</form>
