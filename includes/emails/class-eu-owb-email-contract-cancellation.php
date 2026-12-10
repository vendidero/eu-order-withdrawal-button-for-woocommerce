<?php
/**
 * Base class for contract cancellation emails.
 *
 * @package Vendidero/OrderWithdrawalButton/Emails
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'EU_OWB_Email_Contract_Cancellation', false ) ) :

	abstract class EU_OWB_Email_Contract_Cancellation extends WC_Email {

		use \Vendidero\OrderWithdrawalButton\EmailTranslationHelper;

		/**
		 * @var \Vendidero\OrderWithdrawalButton\CancellationOrder|null
		 */
		public $cancellation = null;

		public function __construct() {
			$this->template_base = \Vendidero\OrderWithdrawalButton\Package::get_path() . '/templates/';
			$this->placeholders  = array(
				'{site_title}'              => $this->get_blogname(),
				'{contract_identification}' => '',
				'{cancellation_date}'       => '',
				'{contract_end}'            => '',
			);

			parent::__construct();
		}

		/**
		 * @param int $cancellation_id
		 * @param \Vendidero\OrderWithdrawalButton\CancellationOrder|false $cancellation
		 */
		public function trigger( $cancellation_id, $cancellation = false ) {
			$this->setup_locale();

			if ( $cancellation_id && ! is_a( $cancellation, '\Vendidero\OrderWithdrawalButton\CancellationOrder' ) ) {
				$cancellation = eu_owb_get_contract_cancellation( $cancellation_id );
			}

			if ( $cancellation ) {
				$this->cancellation = $cancellation;
				$this->object       = $cancellation;

				if ( $this->is_customer_email() ) {
					$this->recipient = $cancellation->get_email();
				}

				$this->setup_email_locale();
				$this->setup_placeholders( $cancellation );
			}

			if ( $this->cancellation && $this->is_enabled() && $this->get_recipient() ) {
				$this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
			}

			$this->restore_email_locale();
			$this->restore_locale();
		}

		/**
		 * Customers only see the contract as declared - admins see the matched contract.
		 *
		 * @param \Vendidero\OrderWithdrawalButton\CancellationOrder $cancellation
		 *
		 * @return void
		 */
		public function setup_placeholders( $cancellation ) {
			$this->placeholders['{contract_identification}'] = eu_owb_sanitize_email_placeholder( $cancellation->get_contract_identification( $this->is_customer_email() ? 'edit' : 'view' ) );
			$this->placeholders['{cancellation_date}']       = wc_format_datetime( $cancellation->get_date_received() );
			$this->placeholders['{contract_end}']            = eu_owb_format_cancellation_date( $cancellation->get_date_effective() );
		}

		public function get_additional_content() {
			if ( method_exists( get_parent_class( $this ), 'get_additional_content' ) ) {
				return parent::get_additional_content();
			}

			return '';
		}

		protected function get_template_args( $plain_text = false ) {
			return array(
				'cancellation'       => $this->cancellation,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'sent_to_admin'      => ! $this->is_customer_email(),
				'plain_text'         => $plain_text,
				'email'              => $this,
			);
		}

		public function get_content_html() {
			return wc_get_template_html( $this->template_html, $this->get_template_args( false ) );
		}

		public function get_content_plain() {
			return wc_get_template_html( $this->template_plain, $this->get_template_args( true ) );
		}

		public function get_default_additional_content() {
			return '';
		}
	}

endif;
