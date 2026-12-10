<?php
/**
 * Class EU_OWB_Email_Customer_Contract_Cancellation_Rejected file.
 *
 * @package Vendidero/OrderWithdrawalButton/Emails
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'EU_OWB_Email_Customer_Contract_Cancellation_Rejected', false ) ) :

	class EU_OWB_Email_Customer_Contract_Cancellation_Rejected extends EU_OWB_Email_Contract_Cancellation {

		public function __construct() {
			$this->customer_email = true;
			$this->id             = 'customer_contract_cancellation_rejected';
			$this->title          = _x( 'Contract termination rejected', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->description    = _x( 'Informs the customer that their contract termination has been rejected.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->template_html  = 'emails/customer-contract-cancellation-rejected.php';
			$this->template_plain = 'emails/plain/customer-contract-cancellation-rejected.php';

			parent::__construct();
		}

		public function get_default_subject() {
			return _x( 'Your cancellation has been rejected', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		public function get_default_heading() {
			return _x( 'Your cancellation has been rejected', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}
	}

endif;

return new EU_OWB_Email_Customer_Contract_Cancellation_Rejected();
