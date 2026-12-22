<?php

/**
 * Class EU_OWB_Email_Retracted_Withdrawal_Request file.
 *
 * @package Vendidero/OrderWithdrawalButton/Emails
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'EU_OWB_Email_Deleted_Withdrawal_Request', false ) ) {
	include_once __DIR__ . '/class-eu-owb-email-deleted-withdrawal-request.php';
}

if ( ! class_exists( 'EU_OWB_Email_Retracted_Withdrawal_Request', false ) ) :

	/**
	 * Admin notification: The customer retracted the withdrawal request and keeps the order.
	 *
	 * @class    EU_OWB_Email_Retracted_Withdrawal_Request
	 * @version  1.0.0
	 * @extends  EU_OWB_Email_Deleted_Withdrawal_Request
	 */
	class EU_OWB_Email_Retracted_Withdrawal_Request extends EU_OWB_Email_Deleted_Withdrawal_Request {

		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->id          = 'retracted_withdrawal_request';
			$this->title       = _x( 'Withdrawal request retracted', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
			$this->description = _x( 'Withdrawal request retracted emails are sent to chosen recipient(s) when a customer retracts a withdrawal request to keep the order.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );

			$this->template_html  = 'emails/admin-retracted-withdrawal-request.php';
			$this->template_plain = 'emails/plain/admin-retracted-withdrawal-request.php';
			$this->template_base  = \Vendidero\OrderWithdrawalButton\Package::get_path() . '/templates/';

			$this->placeholders = array(
				'{site_title}'              => $this->get_blogname(),
				'{order_number}'            => '',
				'{contract_identification}' => '',
				'{order_date}'              => '',
				'{withdrawal_date}'         => '',
				'{withdrawal_email}'        => '',
			);

			WC_Email::__construct();

			$this->recipient = $this->get_option( 'recipient', get_option( 'admin_email' ) );
		}

		/**
		 * Get email subject.
		 *
		 * @return string
		 */
		public function get_default_subject() {
			return _x( '[{site_title}]: Withdrawal request to {order_number} retracted', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		/**
		 * Get email heading.
		 *
		 * @return string
		 */
		public function get_default_heading() {
			return _x( 'Withdrawal request retracted: {order_number}', 'owb', 'eu-order-withdrawal-button-for-woocommerce' );
		}
	}

endif;

return new EU_OWB_Email_Retracted_Withdrawal_Request();
