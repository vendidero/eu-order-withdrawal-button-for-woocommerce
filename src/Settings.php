<?php

namespace Vendidero\OrderWithdrawalButton;

use Vendidero\OrderWithdrawalButton\Admin\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Main package class.
 */
class Settings {

	public static function get_sections() {
		return array(
			'' => _x( 'General', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
		);
	}

	public static function get_description() {
		return _x( 'Configure your EU-compliant order withdrawal button. <a target="_blank" href="https://vendidero.com/implementing-legally-compliant-eu-order-withdrawal-button-in-woocommerce">Learn more</a>', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . ' <a class="page-title-action" href="' . esc_url( \Vendidero\OrderWithdrawalButton\Package::get_withdrawals_url() ) . '">' . _x( 'Withdrawals', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a>';
	}

	/**
	 * Description of the contract termination settings, e.g. used as section description within Germanized.
	 *
	 * @param bool $include_list_link Whether to append a link to the cancellations list.
	 *
	 * @return string
	 */
	public static function get_cancellation_description( $include_list_link = true ) {
		return _x( 'Offer an online contract termination function for contracts with continuing obligations (e.g. subscriptions), as required e.g. by § 312k BGB in Germany. Customers terminate without logging in and receive a confirmation by email immediately.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . ( $include_list_link && Cancellation::is_active() ? ' <a class="page-title-action" href="' . esc_url( Cancellation::get_admin_url() ) . '">' . _x( 'Cancellations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</a>' : '' );
	}

	public static function get_help_url() {
		return 'https://vendidero.com/implementing-legally-compliant-eu-order-withdrawal-button-in-woocommerce';
	}

	public static function get_settings( $current_section = '' ) {
		$default_email = get_option( 'admin_email' );
		$woo_mail      = sanitize_email( get_option( 'woocommerce_email_from_address' ) );
		$page_status   = Admin::get_current_withdrawal_page_status();

		if ( $woo_mail ) {
			$default_email = $woo_mail;
		}

		$settings = array(
			array(
				'title' => '',
				'type'  => 'title',
				'id'    => 'owb_options',
				'desc'  => Package::is_integration() ? '' : self::get_description(),
			),

			array(
				'title'    => _x( 'Withdrawal page', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'woocommerce_withdraw_from_contract_page_id',
				'type'     => 'single_select_page_with_search',
				'class'    => 'wc-page-search',
				'desc_tip' => _x( 'This page should contain your withdrawal form shortcode.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'args'     => array(
					'exclude' => array(),
				),
				'default'  => '',
				'css'      => 'min-width:300px;',
				'autoload' => false,
				'desc'     => '<a href="' . esc_url( $page_status['edit_url'] ) . '" class="withdrawal-page-status withdrawal-page-' . esc_attr( $page_status['status'] ) . '">' . ( 'valid' === $page_status['status'] ? esc_html_x( 'Valid', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : sprintf( esc_html_x( 'Invalid: %1$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_html( $page_status['invalid_reason'] ) ) ) . '</a>',
			),

			array(
				'title'    => _x( 'Embed in footer', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Embed the withdrawal button directly in the footer. Disable this option if you plan to embed the page manually.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'eu_owb_woocommerce_enable_embed',
				'type'     => Package::is_integration() ? 'gzd_toggle' : 'checkbox',
				'default'  => 'yes',
				'autoload' => true,
			),

			array(
				'title'             => _x( 'Display everywhere', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'              => _x( 'Display the button on every page, not just on shop-related pages.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'                => 'eu_owb_woocommerce_embed_everywhere',
				'type'              => Package::is_integration() ? 'gzd_toggle' : 'checkbox',
				'default'           => 'no',
				'autoload'          => true,
				'custom_attributes' => array(
					'data-show_if_eu_owb_woocommerce_enable_embed' => '',
				),
			),

			array(
				'title'    => _x( 'Guest validation', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Choose how to validate guest withdrawal requests. Spam protection via a built-in honeypot field and IP limits apply.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . ( 'DE' === Package::get_base_country() ? '<div class="eu-owb-settings-additional-desc">' . _x( 'Please note: As to current legal interpretation a validation lock would mean that a consumer who makes a typo might no longer be able to submit their withdrawal within the prescribed time limit—which directly contradicts the protective purpose of Section 356a of the German Civil Code (BGB). Please seek legal advise before using.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</div>' : '' ),
				'id'       => 'eu_owb_woocommerce_guest_order_validation',
				'default'  => 'DE' === Package::get_base_country() ? 'none' : 'order_or_email',
				'autoload' => false,
				'type'     => 'select',
				'options'  => array(
					'order_existence'   => _x( 'Enforce that the order number entered exists.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'order_email_match' => _x( 'Order must exist and email must match the one from the original order.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'order_or_email'    => _x( 'Either order number or email address must exist.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'none'              => _x( 'Do not validate', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				),
			),

			array(
				'title'    => _x( 'Partial withdrawals', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Allow customers and verified guests to select which order items to withdraw.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'eu_owb_woocommerce_enable_partial_withdrawals',
				'type'     => Package::is_integration() ? 'gzd_toggle' : 'checkbox',
				'default'  => 'yes',
				'autoload' => false,
			),

			array(
				'title'    => _x( 'Mandatory fields', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'eu_owb_woocommerce_mandatory_fields',
				'desc_tip' => _x( 'Select fields that should be mandatory while submitting a new withdrawal', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'type'     => 'multiselect',
				'class'    => 'wc-enhanced-select',
				'css'      => 'width: 400px;',
				'options'  => array(
					'first_name'             => _x( 'First name', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'last_name'              => _x( 'Last name', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'order_number'           => _x( 'Contract Identification', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
					'additional_information' => _x( 'Additional information', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				),
				'default'  => array(
					'order_number',
					'first_name',
					'last_name',
				),
				'autoload' => false,
			),

			array(
				'title'    => _x( 'Additional information', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Allow guests to enter additional information in a separate text field.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'eu_owb_woocommerce_enable_additional_information',
				'type'     => Package::is_integration() ? 'gzd_toggle' : 'checkbox',
				'default'  => 'no',
				'autoload' => false,
			),

			array(
				'title'    => _x( 'Non-refundable', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Choose certain product types to exclude from being withdrawn.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc_tip' => true,
				'id'       => 'eu_owb_woocommerce_excluded_product_types',
				'class'    => 'wc-enhanced-select',
				'type'     => 'multiselect',
				'options'  => self::get_product_type_options(),
				'default'  => array( 'virtual' ),
				'autoload' => false,
			),

			array(
				'title'     => _x( 'Withdrawal period', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc_tip'  => _x( 'Choose the number of days, starting with the orders\' completed date, to accept withdrawals for orders.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'      => _x( 'Days', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '<div class="eu-owb-settings-additional-desc">' . sprintf( _x( 'Keep in mind that the withdrawal period does not begin until the customer receives the order. If necessary add a buffer period depending on your shipping process. Use 0 to make withdrawals available at any time.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( get_admin_url( null, 'admin.php?page=wc-orders&unverified_withdrawals=yes' ) ) ) . '</div>',
				'css'       => 'max-width: 60px;',
				'row_class' => 'withdrawal-period',
				'type'      => 'number',
				'id'        => 'eu_owb_woocommerce_number_of_days_to_withdraw',
				'default'   => '14',
				'autoload'  => false,
			),

			array(
				'title'     => _x( 'Late withdrawals', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc_tip'  => _x( 'Choose the number of additional days, after the withdrawal period, to still accept withdrawals. These requests are marked as possibly late and need to be checked manually.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'      => _x( 'Days', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '<div class="eu-owb-settings-additional-desc">' . _x( 'As the actual delivery date is unknown, the calculated withdrawal period may end before the actual withdrawal period, e.g. in case orders are completed on shipment. Requests received within these additional days are accepted but marked as possibly late so that you can check them manually. Use 0 to reject requests right after the withdrawal period.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</div>',
				'css'       => 'max-width: 60px;',
				'row_class' => 'withdrawal-period',
				'type'      => 'number',
				'id'        => 'eu_owb_woocommerce_number_of_days_late_withdrawal',
				'default'   => '7',
				'autoload'  => false,
			),

			array(
				'title'    => _x( 'Unverified requests', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Do not adjust order status for unverified requests.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '<div class="eu-owb-settings-additional-desc">' . _x( 'For some requests, the email address differs from the original stored within the order. Make sure these requests do not automatically set the pending withdrawal order status.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) . '</div>',
				'id'       => 'eu_owb_woocommerce_separately_store_unverified_withdrawal_requests',
				'type'     => Package::is_integration() ? 'gzd_toggle' : 'checkbox',
				'default'  => 'yes',
				'autoload' => false,
			),

			array(
				'title'        => _x( 'Contact email', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc_tip'     => _x( 'Please provide an email address where customers can contact you if they have any issues.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'           => 'eu_owb_woocommerce_contact_email_address',
				'type'         => 'email',
				'placeholder'  => $default_email,
				'default'      => '',
				'skip_install' => true,
				'autoload'     => false,
			),

			array(
				'title'    => _x( 'My account page', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'On the my account page, add a link to create a new withdrawal request for the order in case available.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'eu_owb_woocommerce_myaccount_withdrawal_link',
				'type'     => Package::is_integration() ? 'gzd_toggle' : 'checkbox',
				'default'  => 'no',
				'autoload' => false,
			),

			array(
				'type' => 'sectionend',
				'id'   => 'owb_options',
			),
		);

		return $settings;
	}

	/**
	 * Settings for the online contract cancellation function (e.g. § 312k BGB).
	 *
	 * @return array
	 */
	public static function get_cancellation_settings() {
		$page_status = \Vendidero\OrderWithdrawalButton\Admin\CancellationAdmin::get_page_status();
		$toggle      = self::cancellation_settings_are_integrated() ? 'gzd_toggle' : 'checkbox';

		return array(
			array(
				'title' => '',
				'type'  => 'title',
				'id'    => 'owb_cancellation_options',
				'desc'  => self::cancellation_settings_are_integrated() ? '' : self::get_cancellation_description(),
			),

			array(
				'title'    => _x( 'Enable', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'     => _x( 'Enable the contract termination button, e.g. for subscriptions.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'       => 'eu_owb_woocommerce_enable_cancellations',
				'type'     => $toggle,
				'default'  => 'no',
				'autoload' => true,
			),

			array(
				'title'             => _x( 'Contract termination page', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'                => 'woocommerce_cancel_contract_page_id',
				'type'              => 'single_select_page_with_search',
				'class'             => 'wc-page-search',
				'desc_tip'          => _x( 'This page should contain your contract termination form shortcode.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'args'              => array(
					'exclude' => array(),
				),
				'default'           => '',
				'css'               => 'min-width:300px;',
				'autoload'          => false,
				'desc'              => '<a href="' . esc_url( $page_status['edit_url'] ) . '" class="withdrawal-page-status withdrawal-page-' . esc_attr( $page_status['status'] ) . '">' . ( 'valid' === $page_status['status'] ? esc_html_x( 'Valid', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) : sprintf( esc_html_x( 'Invalid: %1$s', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_html( $page_status['invalid_reason'] ) ) ) . '</a>',
				'custom_attributes' => array(
					'data-show_if_eu_owb_woocommerce_enable_cancellations' => '',
				),
			),

			array(
				'title'             => _x( 'Embed in footer', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'              => _x( 'Embed the contract termination button directly in the footer. Disable this option if you plan to embed the button manually.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'                => 'eu_owb_woocommerce_cancellation_enable_embed',
				'type'              => $toggle,
				'default'           => 'yes',
				'autoload'          => true,
				'custom_attributes' => array(
					'data-show_if_eu_owb_woocommerce_enable_cancellations' => '',
				),
			),

			array(
				'title'             => _x( 'Display everywhere', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'              => _x( 'Display the contract termination button on every page, not just on shop-related pages. The contract termination button needs to be permanently available.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'                => 'eu_owb_woocommerce_cancellation_embed_everywhere',
				'type'              => $toggle,
				'default'           => 'yes',
				'autoload'          => true,
				'custom_attributes' => array(
					'data-show_if_eu_owb_woocommerce_enable_cancellations' => '',
				),
			),

			array(
				'title'             => _x( 'My account page', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'desc'              => _x( 'Add a link to the contract termination form to the subscriptions within the customer account. Replaces the cancel button of WooCommerce Subscriptions.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'id'                => 'eu_owb_woocommerce_cancellation_myaccount_link',
				'type'              => $toggle,
				'default'           => 'no',
				'autoload'          => false,
				'custom_attributes' => array(
					'data-show_if_eu_owb_woocommerce_enable_cancellations' => '',
				),
			),

			array(
				'type' => 'sectionend',
				'id'   => 'owb_cancellation_options',
			),
		);
	}

	protected static function get_product_type_options() {
		$product_types        = wc_get_product_types();
		$product_type_options = array_merge(
			array(
				'virtual'      => _x( 'Virtual Product', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'downloadable' => _x( 'Downloadable Product', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
			),
			$product_types
		);

		return apply_filters( 'eu_owb_woocommerce_product_type_options', $product_type_options );
	}

	public static function before_save() {
	}

	public static function after_save() {
	}

	/**
	 * Germanized shows the cancellation settings within its general tab (next to the withdrawal button settings).
	 *
	 * @return bool
	 */
	public static function cancellation_settings_are_integrated() {
		return Package::is_integration() && apply_filters( 'eu_owb_woocommerce_cancellation_settings_integrated', false );
	}

	public static function get_cancellation_settings_url() {
		return self::cancellation_settings_are_integrated() ? admin_url( 'admin.php?page=wc-settings&tab=germanized-general&section=cancellation_button' ) : admin_url( 'admin.php?page=wc-settings&tab=advanced&section=owb_cancellation' );
	}

	public static function get_settings_url() {
		return Package::is_integration() ? admin_url( 'admin.php?page=wc-settings&tab=germanized-general&section=withdrawal_button' ) : admin_url( 'admin.php?page=wc-settings&tab=owb' );
	}
}
