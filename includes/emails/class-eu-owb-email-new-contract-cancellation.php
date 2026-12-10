<?php
/**
 * Class EU_OWB_Email_New_Contract_Cancellation file.
 *
 * @package Vendidero/OrderWithdrawalButton/Emails
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'EU_OWB_Email_New_Contract_Cancellation', false ) ) :

	class EU_OWB_Email_New_Contract_Cancellation extends EU_OWB_Email_Contract_Cancellation {

		public function __construct() {
			$this->customer_email = false;
			$this->id             = 'new_contract_cancellation';
			$this->title          = _x( 'New contract termination', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->description    = _x( 'New contract termination emails are sent to chosen recipient(s) when a customer terminates a contract via the contract termination button.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->template_html  = 'emails/admin-new-contract-cancellation.php';
			$this->template_plain = 'emails/plain/admin-new-contract-cancellation.php';

			parent::__construct();

			$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
		}

		public function get_default_subject() {
			return _x( '[{site_title}]: New cancellation of {contract_identification}', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		public function get_default_heading() {
			return _x( 'New cancellation: {contract_identification}', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		public function get_recipient() {
			$recipients = parent::get_recipient();

			if ( $email = \Vendidero\OrderWithdrawalButton\Package::get_additional_admin_notification_recipient() ) {
				if ( ! strstr( $recipients, $email ) ) {
					$recipients .= ', ' . $email;
				}
			}

			return $recipients;
		}

		public function init_form_fields() {
			parent::init_form_fields();

			$this->form_fields['recipient'] = array(
				'title'       => _x( 'Recipient(s)', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'type'        => 'text',
				/* translators: %s: WP admin email */
				'description' => sprintf( _x( 'Enter recipients (comma separated) for this email. Defaults to %s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), '<code>' . esc_attr( get_option( 'admin_email' ) ) . '</code>' ),
				'placeholder' => '',
				'default'     => '',
				'desc_tip'    => true,
			);
		}
	}

endif;

return new EU_OWB_Email_New_Contract_Cancellation();
