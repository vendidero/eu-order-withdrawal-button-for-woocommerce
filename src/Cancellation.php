<?php

namespace Vendidero\OrderWithdrawalButton;

defined( 'ABSPATH' ) || exit;

/**
 * Online contract cancellation function, e.g. the cancellation button according to § 312k BGB (Germany),
 * the online cancellation function in France or the termination function proposed by the EU Digital Fairness Act. Off by default.
 *
 * The order type, statuses and data stores are always registered so that existing cancellations
 * stay readable in case the feature is disabled again. The admin UI and emails load as long as cancellations
 * exist (so that open cancellations can still be processed), the frontend only loads when enabled.
 */
class Cancellation {

	protected static $localized = false;

	public static function init() {
		add_action( 'woocommerce_after_register_post_type', array( __CLASS__, 'register_order_type' ) );
		add_filter( 'woocommerce_data_stores', array( __CLASS__, 'register_data_stores' ) );
		add_action( 'init', array( __CLASS__, 'register_post_statuses' ) );
		add_action( 'init', array( __CLASS__, 'register_order_status_cache' ) );
		add_filter( 'wc_order_types', array( __CLASS__, 'disable_hpos_sync' ), 10, 2 );
		add_filter( 'wp_untrash_post_status', array( __CLASS__, 'wp_untrash_post_status' ), 10, 3 );

		include_once Package::get_path() . '/includes/eu-owb-cancellation-functions.php';

		if ( ! self::is_active() ) {
			return;
		}

		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'register_emails' ), 20 );
		add_action( 'eu_owb_woocommerce_contract_cancellation_details', array( __CLASS__, 'email_confirmation_link' ), 5, 4 );
		add_action( 'eu_owb_woocommerce_contract_cancellation_details', array( __CLASS__, 'email_details' ), 10, 4 );

		if ( is_admin() ) {
			Admin\CancellationAdmin::init();
		}

		if ( ! self::is_enabled() ) {
			return;
		}

		add_action( 'init', array( __CLASS__, 'register_shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_scripts' ) );
		add_action( 'wp_print_scripts', array( __CLASS__, 'localize_printed_scripts' ), 5 );
		add_action( 'wp_print_footer_scripts', array( __CLASS__, 'localize_printed_scripts' ), 5 );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_confirm_email' ) );

		foreach ( array( 'wp_ajax_', 'wp_ajax_nopriv_', 'wc_ajax_' ) as $prefix ) {
			add_action( $prefix . 'eu_owb_woocommerce_contract_cancellation', array( __CLASS__, 'process_cancellation' ) );
		}
	}

	/**
	 * Whether the cancellation button is enabled (frontend).
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return 'yes' === Package::get_setting( 'enable_cancellations', 'no' );
	}

	/**
	 * Whether cancellations need to be managed: The feature is enabled or cancellations have been received before.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return self::is_enabled() || 'yes' === get_option( 'eu_owb_woocommerce_has_cancellations', 'no' );
	}

	/**
	 * Statuses (max. 20 chars incl. the wc- prefix).
	 *
	 * @return array
	 */
	public static function get_statuses() {
		return array(
			'wc-ocb-received'  => _x( 'Received', 'owb-cancellation-status', 'eu-order-withdrawal-button-for-woocommerce' ),
			'wc-ocb-confirmed' => _x( 'Confirmed', 'owb-cancellation-status', 'eu-order-withdrawal-button-for-woocommerce' ),
			'wc-ocb-rejected'  => _x( 'Rejected', 'owb-cancellation-status', 'eu-order-withdrawal-button-for-woocommerce' ),
		);
	}

	public static function maybe_remove_status_prefix( $status ) {
		if ( 'wc-ocb-' === substr( $status, 0, 7 ) ) {
			$status = substr( $status, 7 );
		} elseif ( 'ocb-' === substr( $status, 0, 4 ) ) {
			$status = substr( $status, 4 );
		}

		return $status;
	}

	public static function get_status_name( $status ) {
		$status   = 'wc-ocb-' . self::maybe_remove_status_prefix( $status );
		$statuses = self::get_statuses();

		if ( 'wc-ocb-trash' === $status ) {
			return _x( 'Trash', 'owb-cancellation-status', 'eu-order-withdrawal-button-for-woocommerce' );
		}

		return array_key_exists( $status, $statuses ) ? $statuses[ $status ] : self::maybe_remove_status_prefix( $status );
	}

	/**
	 * Meta key => prop mapping.
	 *
	 * @param bool $cpt Whether to include props stored in custom columns when using HPOS.
	 *
	 * @return array
	 */
	public static function get_order_props( $cpt = false ) {
		$props = array(
			'_cancellation_type'       => 'cancellation_type',
			'_cancellation_reason'     => 'cancellation_reason',
			'_date_requested'          => 'date_requested',
			'_date_effective'          => 'date_effective',
			'_date_confirmed'          => 'date_confirmed',
			'_date_rejected'           => 'date_rejected',
			'_rejection_reason'        => 'rejection_reason',
			'_has_verified_email'      => 'has_verified_email',
			'_is_guest'                => 'is_guest',
			'_first_name'              => 'first_name',
			'_last_name'               => 'last_name',
			'_email'                   => 'email',
			'_order_number'            => 'order_number',
			'_verification_code'       => 'verification_code',
			'_contract_identification' => 'contract_identification',
		);

		if ( $cpt ) {
			$props = array_merge(
				$props,
				array(
					'_order_key'           => 'order_key',
					'_customer_id'         => 'customer_id',
					'_customer_ip_address' => 'customer_ip_address',
					'_customer_user_agent' => 'customer_user_agent',
					'_billing_email'       => 'billing_email',
				)
			);
		}

		return $props;
	}

	public static function get_admin_url() {
		return admin_url( 'admin.php?page=wc-owb-cancellations' );
	}

	public static function register_order_type() {
		wc_register_order_type(
			'shop_order_cancel', // max 20 chars
			array(
				'label'                            => _x( 'Cancellations', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ),
				'capability_type'                  => 'shop_order',
				'public'                           => false,
				'show_ui'                          => false,
				'hierarchical'                     => false,
				'supports'                         => false,
				'add_order_meta_boxes'             => false,
				'exclude_from_order_count'         => false,
				'exclude_from_order_views'         => true,
				'exclude_from_order_reports'       => true,
				'exclude_from_order_sales_reports' => true,
				'class_name'                       => '\Vendidero\OrderWithdrawalButton\CancellationOrder',
				'rewrite'                          => false,
			)
		);
	}

	public static function register_data_stores( $stores ) {
		$stores['order-cancellation'] = 'Vendidero\OrderWithdrawalButton\DataStores\CancellationOrderCPT';
		$stores['shop_order_cancel']  = 'Vendidero\OrderWithdrawalButton\DataStores\CancellationOrderCPT';

		if ( Package::is_hpos_enabled() ) {
			try {
				$meta    = wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\OrdersTableDataStoreMeta::class );
				$db_util = wc_get_container()->get( \Automattic\WooCommerce\Internal\Utilities\DatabaseUtil::class );
				$proxy   = wc_get_container()->get( \Automattic\WooCommerce\Proxies\LegacyProxy::class );

				$data_store = new \Vendidero\OrderWithdrawalButton\DataStores\CancellationOrder();
				$data_store->init( $meta, $db_util, $proxy );

				$stores['order-cancellation'] = $data_store;
				$stores['shop_order_cancel']  = $data_store;
			} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			}
		}

		return $stores;
	}

	public static function register_post_statuses() {
		foreach ( self::get_statuses() as $status => $label ) {
			register_post_status(
				$status,
				array(
					'label'                     => $label,
					'public'                    => false,
					'exclude_from_search'       => false,
					'show_in_admin_all_list'    => false,
					'show_in_admin_status_list' => false,
					/* translators: %s: number of cancellations */
					'label_count'               => _n_noop( '%s cancellation', '%s cancellations', 'eu-order-withdrawal-button-for-woocommerce' ),
				)
			);
		}
	}

	public static function register_order_status_cache() {
		try {
			$cache = wc_get_container()->get( \Automattic\WooCommerce\Caches\OrderCountCacheService::class );

			add_action( 'eu_owb_woocommerce_new_cancellation_order', array( $cache, 'update_on_new_order' ), 10, 2 );
			add_action( 'eu_owb_woocommerce_cancellation_order_status_changed', array( $cache, 'update_on_order_status_changed' ), 10, 4 );
			add_action( 'eu_owb_woocommerce_before_delete_cancellation', array( $cache, 'update_on_order_deleted' ), 10, 2 );
			add_action( 'eu_owb_woocommerce_before_trash_cancellation', array( $cache, 'update_on_order_trashed' ), 10, 2 );
		} catch ( \Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}
	}

	public static function disable_hpos_sync( $order_types, $where ) {
		if ( 'cot-migration' === $where && Package::is_hpos_enabled() ) {
			$order_types = array_diff( $order_types, array( 'shop_order_cancel' ) );
		}

		return $order_types;
	}

	public static function wp_untrash_post_status( $new_status, $post_id, $previous_status ) {
		if ( 'shop_order_cancel' === get_post_type( $post_id ) ) {
			$new_status = $previous_status;
		}

		return $new_status;
	}

	/**
	 * Frontend
	 */
	public static function register_shortcodes() {
		add_shortcode( 'eu_owb_contract_cancellation_button', array( __CLASS__, 'cancellation_button' ) );
		add_shortcode( 'eu_owb_contract_cancellation_form', array( __CLASS__, 'cancellation_form' ) );

		add_filter(
			'is_woocommerce',
			function ( $is_woocommerce ) {
				if ( self::page_has_form() ) {
					$is_woocommerce = true;
				}

				return $is_woocommerce;
			}
		);
	}

	public static function page_has_form( $the_post = null ) {
		return Package::page_has_shortcode( 'eu_owb_contract_cancellation_form', $the_post );
	}

	/**
	 * The button label, e.g. "Verträge hier kündigen" (§ 312k BGB) or "terminate the contract here" (Digital Fairness Act proposal).
	 * Labels are translatable and need to stay unambiguous.
	 *
	 * @return string
	 */
	public static function get_button_text() {
		return apply_filters( 'eu_owb_woocommerce_contract_cancellation_button_text', _x( 'Terminate the contract here', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	/**
	 * The confirmation button label, e.g. "Jetzt kündigen" (§ 312k BGB) or "confirm the contract termination" (Digital Fairness Act proposal).
	 *
	 * @return string
	 */
	public static function get_submit_button_text() {
		return apply_filters( 'eu_owb_woocommerce_contract_cancellation_submit_button_text', _x( 'Confirm the contract termination', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
	}

	/**
	 * Whether a form field is mandatory. By default, only data needed according to § 312k BGB is mandatory:
	 * identification (name), the contract (free text, e.g. the subscription number), the reason for extraordinary cancellations
	 * and the email address (needed to confirm the receipt). Data the customer may not know (e.g. a customer number) must not be required.
	 *
	 * @param string $field
	 *
	 * @return bool
	 */
	public static function is_field_required( $field ) {
		if ( 'email' === $field ) {
			return true;
		}

		$required = (array) apply_filters( 'eu_owb_woocommerce_contract_cancellation_required_fields', array( 'first_name', 'last_name', 'contract_identification', 'cancellation_reason' ) );

		return in_array( $field, $required, true );
	}

	public static function cancellation_button( $args = array(), $content = '' ) {
		$args = shortcode_atts(
			array(
				'include_wrapper' => true,
				'button_classes'  => implode( ' ', array_filter( array( 'button', eu_owb_get_element_class_name( 'button' ) ) ) ),
				'button_text'     => self::get_button_text(),
			),
			$args
		);

		$args['include_wrapper'] = wc_string_to_bool( $args['include_wrapper'] );
		$args['button_classes']  = (string) $args['button_classes'];
		$args['button_text']     = (string) $args['button_text'];

		if ( ! empty( $content ) ) {
			$args['button_text'] = $content;
		}

		return wc_get_template_html( 'global/contract-cancellation-button.php', $args );
	}

	/**
	 * The email confirmation link (double opt-in) shows the cancellation and a button to confirm the email address.
	 * The cancellation is only processed after submitting (POST) to prevent link scanners from confirming.
	 *
	 * @return array|null
	 */
	protected static function get_email_confirmation_request() {
		$cancellation_id = isset( $_GET['cancellation_id'] ) ? absint( wp_unslash( $_GET['cancellation_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token           = isset( $_GET['confirm_key'] ) && is_string( $_GET['confirm_key'] ) ? sanitize_key( wp_unslash( $_GET['confirm_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $cancellation_id || '' === $token ) {
			return null;
		}

		$cancellation = eu_owb_get_contract_cancellation( $cancellation_id );

		return array(
			'cancellation' => $cancellation && $cancellation->is_valid_email_confirmation_token( $token ) ? $cancellation : null,
			'token'        => $token,
		);
	}

	/**
	 * Handle the email confirmation submitted from the cancellation page.
	 */
	public static function maybe_confirm_email() {
		/**
		 * No nonce needed (and cached pages may contain outdated nonces): The secret token
		 * from the email is required and protects the request.
		 */
		if ( ! isset( $_POST['eu_owb_confirm_cancellation_email'] ) || ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return;
		}

		$request = self::get_email_confirmation_request();

		if ( ! $request ) {
			return;
		}

		if ( $request['cancellation'] ) {
			$result = eu_owb_confirm_contract_cancellation_email( $request['cancellation'], $request['token'] );

			if ( is_wp_error( $result ) && 'already_confirmed' !== $result->get_error_code() ) {
				wc_add_notice( $result->get_error_message(), 'error' );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'cancellation_id' => $request['cancellation'] ? $request['cancellation']->get_id() : 0,
					'confirm_key'     => $request['token'],
				),
				eu_owb_get_contract_cancellation_page_permalink()
			)
		);
		exit;
	}

	public static function cancellation_form( $args = array() ) {
		if ( $request = self::get_email_confirmation_request() ) {
			$notices = function_exists( 'wc_print_notices' ) ? wc_print_notices( true ) : '';

			return ( $notices ? '<div class="woocommerce">' . $notices . '</div>' : '' ) . wc_get_template_html(
				'forms/contract-cancellation-email-confirmation.php',
				array(
					'cancellation' => $request['cancellation'],
					'token'        => $request['token'],
				)
			);
		}

		$contracts   = array();
		$customer_id = is_user_logged_in() ? get_current_user_id() : 0;

		if ( $customer_id ) {
			$contracts = (array) apply_filters( 'eu_owb_woocommerce_contract_cancellation_customer_contracts', array(), $customer_id );
		}

		$selected = isset( $_GET['contract_id'] ) ? absint( wp_unslash( $_GET['contract_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $selected && ! array_key_exists( $selected, $contracts ) ) {
			$selected = 0;
		}

		$customer = $customer_id && WC()->customer ? WC()->customer : null;

		/**
		 * Shortcode attributes are not supported - the form args are determined by the customer session only.
		 */
		return wc_get_template_html(
			'forms/contract-cancellation.php',
			array(
				'contracts'         => $contracts,
				'selected_contract' => $selected,
				'default_email'     => $customer ? $customer->get_billing_email() : '',
				'default_first'     => $customer ? $customer->get_billing_first_name() : '',
				'default_last'      => $customer ? $customer->get_billing_last_name() : '',
			)
		);
	}

	public static function register_scripts() {
		Package::register_script( 'eu-owb-woocommerce-cancellation', 'static/contract-cancellation.js', array( 'jquery', 'woocommerce' ) );

		if ( self::page_has_form() ) {
			wp_enqueue_style( 'eu-owb-woocommerce-form' );
			wp_enqueue_script( 'eu-owb-woocommerce-cancellation' );
		}
	}

	public static function localize_printed_scripts() {
		if ( ! self::$localized && wp_script_is( 'eu-owb-woocommerce-cancellation' ) ) {
			self::$localized = true;

			wp_localize_script(
				'eu-owb-woocommerce-cancellation',
				'eu_owb_woocommerce_contract_cancellation_params',
				array(
					'wc_ajax_url'        => \WC_AJAX::get_endpoint( '%%endpoint%%' ),
					'i18n_default_error' => sprintf( _x( 'Sorry, we\'ve detected a technical issue while submitting your cancellation. Please try again - if the issue persists, please <a href="%s">contact support</a> for help.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( eu_owb_get_contact_support_url() ) ),
				)
			);
		}
	}

	public static function register_emails( $emails ) {
		include_once Package::get_path() . '/includes/emails/class-eu-owb-email-contract-cancellation.php';

		$emails['EU_OWB_Email_Customer_Contract_Cancellation_Received']  = include Package::get_path() . '/includes/emails/class-eu-owb-email-customer-contract-cancellation-received.php';
		$emails['EU_OWB_Email_Customer_Contract_Cancellation_Confirmed'] = include Package::get_path() . '/includes/emails/class-eu-owb-email-customer-contract-cancellation-confirmed.php';
		$emails['EU_OWB_Email_Customer_Contract_Cancellation_Rejected']  = include Package::get_path() . '/includes/emails/class-eu-owb-email-customer-contract-cancellation-rejected.php';
		$emails['EU_OWB_Email_New_Contract_Cancellation']                = include Package::get_path() . '/includes/emails/class-eu-owb-email-new-contract-cancellation.php';

		return $emails;
	}

	/**
	 * @param CancellationOrder $cancellation
	 * @param bool $sent_to_admin
	 * @param bool $plain_text
	 * @param \WC_Email $email
	 *
	 * @return void
	 */
	public static function email_details( $cancellation, $sent_to_admin, $plain_text, $email ) {
		$template = $plain_text ? 'emails/plain/email-contract-cancellation-details.php' : 'emails/email-contract-cancellation-details.php';

		wc_get_template(
			$template,
			array(
				'cancellation'  => $cancellation,
				'sent_to_admin' => $sent_to_admin,
				'plain_text'    => $plain_text,
				'email'         => $email,
			)
		);
	}

	/**
	 * Add the email confirmation link (double opt-in) to the receipt confirmation - just like the withdrawal edit link.
	 *
	 * @param CancellationOrder $cancellation
	 * @param bool $sent_to_admin
	 * @param bool $plain_text
	 * @param \WC_Email $email
	 *
	 * @return void
	 */
	public static function email_confirmation_link( $cancellation, $sent_to_admin, $plain_text, $email ) {
		if ( $sent_to_admin || ! is_a( $email, 'EU_OWB_Email_Customer_Contract_Cancellation_Received' ) || ! $cancellation->is_awaiting_email_confirmation() ) {
			return;
		}

		$confirmation_url = $cancellation->get_email_confirmation_url();

		if ( empty( $confirmation_url ) ) {
			return;
		}

		wc_get_template(
			$plain_text ? 'emails/plain/email-contract-cancellation-confirmation-link.php' : 'emails/email-contract-cancellation-confirmation-link.php',
			array(
				'cancellation'     => $cancellation,
				'sent_to_admin'    => $sent_to_admin,
				'plain_text'       => $plain_text,
				'email'            => $email,
				'confirmation_url' => $confirmation_url,
			)
		);
	}

	/**
	 * Process a cancellation submitted via the cancellation form (logged in or guest - a login is never required).
	 *
	 * @return void
	 */
	public static function process_cancellation() {
		check_ajax_referer( 'eu_owb_woocommerce_contract_cancellation' );

		$error        = new \WP_Error();
		$start        = ! empty( $_POST['start_timestamp'] ) ? absint( $_POST['start_timestamp'] ) : 0;
		$end          = ! empty( $_POST['end_timestamp'] ) ? absint( $_POST['end_timestamp'] ) : 0;
		$email        = ! empty( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$email_repeat = ! empty( $_POST['email_repeat'] ) ? wc_clean( wp_unslash( $_POST['email_repeat'] ) ) : '';
		$first_name   = ! empty( $_POST['first_name'] ) ? Package::substr( wc_clean( wp_unslash( $_POST['first_name'] ) ), 0, 40 ) : '';
		$last_name    = ! empty( $_POST['last_name'] ) ? Package::substr( wc_clean( wp_unslash( $_POST['last_name'] ) ), 0, 40 ) : '';
		$type         = ! empty( $_POST['cancellation_type'] ) && 'extraordinary' === $_POST['cancellation_type'] ? 'extraordinary' : 'ordinary';
		$reason       = ! empty( $_POST['cancellation_reason'] ) ? Package::substr( wc_sanitize_textarea( wp_unslash( $_POST['cancellation_reason'] ) ), 0, 1000 ) : '';
		$contract_id  = is_user_logged_in() && ! empty( $_POST['contract_id'] ) ? absint( wp_unslash( $_POST['contract_id'] ) ) : 0;
		$contract     = ! empty( $_POST['contract_identification'] ) ? Package::substr( wc_clean( wp_unslash( $_POST['contract_identification'] ) ), 0, 100 ) : '';
		$date_type    = ! empty( $_POST['cancellation_date_type'] ) && 'date' === $_POST['cancellation_date_type'] ? 'date' : 'earliest';
		$date         = ! empty( $_POST['cancellation_date'] ) ? wc_clean( wp_unslash( $_POST['cancellation_date'] ) ) : '';
		$customer_id  = is_user_logged_in() ? get_current_user_id() : 0;
		$is_post      = isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'];

		/**
		 * Honeypot: Pretend success for bots.
		 */
		if ( apply_filters( 'eu_owb_woocommerce_contract_cancellation_is_spam', ( ! empty( $email_repeat ) || ! $is_post ) ) ) {
			wp_send_json_success( array( 'html' => '' ) );
		}

		if ( ( $end - $start ) < apply_filters( 'eu_owb_woocommerce_form_submit_spam_min_duration_in_secs', 2 ) || 0 === $start ) {
			$error->add( 'too_quick', _x( 'Please wait a little longer before submitting. We’re running a quick security check.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ) );
			self::send_json_error( $error, 400 );
		}

		if ( 'extraordinary' === $type && empty( $reason ) && self::is_field_required( 'cancellation_reason' ) ) {
			$error->add( 'missing_field_cancellation_reason', _x( 'Please provide a reason for the extraordinary cancellation.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( 'field' => 'cancellation_reason' ) );
		}

		if ( empty( $contract_id ) && empty( $contract ) && self::is_field_required( 'contract_identification' ) ) {
			$error->add( 'missing_field_contract_identification', _x( 'Please provide information to identify the contract.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( 'field' => 'contract_identification' ) );
		}

		if ( empty( $first_name ) && self::is_field_required( 'first_name' ) ) {
			$error->add( 'missing_field_first_name', _x( 'Please enter your first name.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( 'field' => 'first_name' ) );
		}

		if ( empty( $last_name ) && self::is_field_required( 'last_name' ) ) {
			$error->add( 'missing_field_last_name', _x( 'Please enter your last name.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( 'field' => 'last_name' ) );
		}

		if ( empty( $email ) || ! is_email( $email ) ) {
			$error->add( 'missing_field_email', _x( 'Please check your email address.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( 'field' => 'email' ) );
		}

		$date_requested = null;

		if ( 'date' === $date_type ) {
			$date_requested = eu_owb_parse_cancellation_date( $date );

			if ( ! $date_requested || $date_requested->getTimestamp() < eu_owb_get_cancellation_today()->getTimestamp() ) {
				$error->add( 'invalid_field_cancellation_date', _x( 'Please choose a date in the future or cancel at the earliest possible date.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), array( 'field' => 'cancellation_date' ) );
			} elseif ( $date_requested->getTimestamp() > eu_owb_get_cancellation_max_date()->getTimestamp() ) {
				$error->add( 'invalid_field_cancellation_date', sprintf( _x( 'Please choose a date until %s.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( eu_owb_get_cancellation_max_date() ) ), array( 'field' => 'cancellation_date' ) );
			}
		}

		if ( eu_owb_wp_error_has_errors( $error ) ) {
			self::send_json_error( $error, 400 );
		}

		$data = array(
			'email'                   => $email,
			'first_name'              => $first_name,
			'last_name'               => $last_name,
			'cancellation_type'       => $type,
			'cancellation_reason'     => $reason,
			'contract_identification' => $contract,
			'date_requested'          => $date_requested,
			'customer_id'             => $customer_id,
			'contract_id'             => $contract_id,
		);

		$data = apply_filters( 'eu_owb_woocommerce_contract_cancellation_data', $data );

		$contract    = apply_filters( 'eu_owb_woocommerce_contract_cancellation_find_contract', null, $data );
		$is_owner    = eu_owb_is_contract_owner( $contract, $customer_id );
		$is_verified = is_a( $contract, 'WC_Order' ) && ( $is_owner || eu_owb_custom_email_matches_order_email( $contract, $email ) );

		/**
		 * Prevent duplicate cancellations of the same contract by its (logged-in) owner.
		 * Not shown to others to not reveal anything about the contract.
		 */
		if ( $is_owner && ( $existing = eu_owb_get_active_contract_cancellations( $contract ) ) ) {
			$existing = array_values( $existing )[0];

			$error->add( 'duplicate', sprintf( _x( 'You have already cancelled this contract on %1$s (cancellation #%2$s). Please contact us in case you have any questions.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), wc_format_datetime( $existing->get_date_received() ), $existing->get_id() ) );
			self::send_json_error( $error, 400 );
		}

		/**
		 * Limit cancellations per IP address and email address (unverified) or per contract (verified) - just like withdrawal requests.
		 */
		if ( apply_filters( 'eu_owb_woocommerce_enable_bulk_spam_protection', true, $email, $contract ) && self::is_bulk_spam( $email, $is_verified ? $contract : null ) ) {
			$error->add( 'unverified-request-error', sprintf( _x( 'You\'ve submitted too many cancellations. <a href="%s">Contact support</a> for help.', 'owb', 'eu-order-withdrawal-button-for-woocommerce' ), esc_url( eu_owb_get_contact_support_url() ) ) );
			self::send_json_error( $error, 400 );
		}

		$cancellation = eu_owb_create_contract_cancellation( $data );

		if ( is_wp_error( $cancellation ) ) {
			self::send_json_error( $cancellation, 500 );
		}

		wp_send_json_success(
			array(
				'html' => wc_get_template_html(
					'forms/contract-cancellation-summary.php',
					array(
						'cancellation' => $cancellation,
					)
				),
			)
		);
	}

	/**
	 * Unverified cancellations: Same limits as for unverified withdrawal requests (max. 5 requests per IP address and email address per day).
	 * Verified cancellations (matching contract): max. 3 cancellations per contract per day.
	 *
	 * @param string $email
	 * @param \WC_Order|null $contract The verified contract, if any.
	 *
	 * @return bool
	 */
	protected static function is_bulk_spam( $email, $contract = null ) {
		$is_spam    = false;
		$is_admin   = current_user_can( 'manage_woocommerce' );
		$max_by_ip  = (int) apply_filters( 'eu_owb_woocommerce_max_unverified_requests', $is_admin ? -1 : 5 );
		$max_by_key = (int) apply_filters( 'eu_owb_woocommerce_max_requests_per_email', $is_admin ? -1 : 5 );
		$ip_address = Package::get_client_ip();
		$checks     = array();

		if ( is_a( $contract, 'WC_Order' ) ) {
			$max_by_contract = (int) apply_filters( 'eu_owb_woocommerce_max_cancellations_per_contract', $is_admin ? -1 : 3, $contract );

			if ( -1 !== $max_by_contract ) {
				$checks[] = array( 'eu_owb_cancellations_by_contract_' . $contract->get_id(), $max_by_contract, apply_filters( 'eu_owb_woocommerce_max_requests_per_email_interval', DAY_IN_SECONDS ) );
			}

			$max_by_ip  = -1;
			$max_by_key = -1;
		}

		if ( -1 !== $max_by_ip && ! empty( $ip_address ) && '::1' !== $ip_address && '127.0.0.1' !== $ip_address ) {
			$checks[] = array( 'eu_owb_unverified_cancellations_' . md5( $ip_address ), $max_by_ip, apply_filters( 'eu_owb_woocommerce_max_unverified_requests_interval', DAY_IN_SECONDS ) );
		}

		if ( -1 !== $max_by_key ) {
			$checks[] = array( 'eu_owb_cancellations_by_email_' . md5( strtolower( $email ) ), $max_by_key, apply_filters( 'eu_owb_woocommerce_max_requests_per_email_interval', DAY_IN_SECONDS ) );
		}

		foreach ( $checks as $check ) {
			list( $key, $max, $interval ) = $check;

			$tries = absint( get_transient( $key ) ) + 1;

			if ( $tries > $max ) {
				$is_spam = true;
			} else {
				set_transient( $key, $tries, $interval );
			}
		}

		return $is_spam;
	}

	protected static function send_json_error( $error, $status_code = 400 ) {
		$result = array();

		foreach ( $error->errors as $code => $messages ) {
			$error_data = (array) $error->get_error_data( $code );

			foreach ( $messages as $message ) {
				$result[] = array(
					'code'    => $code,
					'message' => $message,
					'field'   => isset( $error_data['field'] ) ? $error_data['field'] : '',
				);
			}
		}

		wp_send_json(
			array(
				'success' => false,
				'data'    => $result,
			),
			$status_code
		);
	}
}
