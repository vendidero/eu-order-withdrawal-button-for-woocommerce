<?php
/**
 * Class EU_OWB_Email_Customer_Contract_Cancellation_Confirmed file.
 *
 * @package Vendidero/OrderWithdrawalButton/Emails
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'EU_OWB_Email_Customer_Contract_Cancellation_Confirmed', false ) ) :

	class EU_OWB_Email_Customer_Contract_Cancellation_Confirmed extends EU_OWB_Email_Contract_Cancellation {

		public function __construct() {
			$this->customer_email = true;
			$this->id             = 'customer_contract_cancellation_confirmed';
			$this->title          = _x( 'Contract termination confirmed', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->description    = _x( 'Informs the customer about the date the contract ends after the contract termination has been processed manually.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->template_html  = 'emails/customer-contract-cancellation-confirmed.php';
			$this->template_plain = 'emails/plain/customer-contract-cancellation-confirmed.php';

			parent::__construct();
		}

		public function get_default_subject() {
			return _x( 'Your cancellation has been processed', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		public function get_default_heading() {
			return _x( 'Your cancellation has been processed', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}
	}

endif;

return new EU_OWB_Email_Customer_Contract_Cancellation_Confirmed();
