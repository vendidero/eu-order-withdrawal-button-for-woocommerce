<?php
/**
 * Class EU_OWB_Email_Customer_Contract_Cancellation_Received file.
 *
 * @package Vendidero/OrderWithdrawalButton/Emails
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'EU_OWB_Email_Customer_Contract_Cancellation_Received', false ) ) :

	class EU_OWB_Email_Customer_Contract_Cancellation_Received extends EU_OWB_Email_Contract_Cancellation {

		public function __construct() {
			$this->customer_email = true;
			$this->id             = 'customer_contract_cancellation_received';
			$this->title          = _x( 'Contract termination received', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->description    = _x( 'Confirms the receipt of the contract termination to the customer immediately including the date the contract ends, in case known.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->template_html  = 'emails/customer-contract-cancellation-received.php';
			$this->template_plain = 'emails/plain/customer-contract-cancellation-received.php';

			parent::__construct();
		}

		public function get_default_subject() {
			return _x( 'Confirmation of your cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		public function get_default_heading() {
			return _x( 'We received your cancellation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}
	}

endif;

return new EU_OWB_Email_Customer_Contract_Cancellation_Received();
