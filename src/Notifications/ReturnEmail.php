<?php
/** Seven independently configured WC_Email instances with bounded public copy. @package Syzerma */
namespace Syzerma\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class ReturnEmail extends \WC_Email {
	private $kind;
	private $public_data       = array();
	protected $supports_cc_bcc = false;
	public function __construct( string $kind ) {
		$this->kind           = $kind;
		$this->id             = 'syzerma_' . $kind;
		$this->customer_email = 'merchant_new' !== $kind;
		$titles               = self::titles();
		$this->title          = $titles[ $kind ];
		$this->description    = __( 'Committed return events only. Accepted delivery means the mail layer accepted the message, not proof of inbox delivery.', 'syzenlabs-order-return-for-woocommerce' );
		$this->template_base  = SYZERMA_DIR . 'templates/';
		$this->template_html  = 'merchant_new' === $kind || 'submitted' === $kind ? 'emails/return-requested.php' : 'emails/return-status.php';
		$this->template_plain = 'merchant_new' === $kind || 'submitted' === $kind ? 'emails/plain/return-requested.php' : 'emails/plain/return-status.php';
		parent::__construct();
	}
	public static function titles(): array {
		return array(
			'merchant_new' => __( 'Return: merchant new request', 'syzenlabs-order-return-for-woocommerce' ),
			'submitted'    => __( 'Return: customer submitted', 'syzenlabs-order-return-for-woocommerce' ),
			'approved'     => __( 'Return: approved', 'syzenlabs-order-return-for-woocommerce' ),
			'rejected'     => __( 'Return: rejected', 'syzenlabs-order-return-for-woocommerce' ),
			'received'     => __( 'Return: goods received', 'syzenlabs-order-return-for-woocommerce' ),
			'refunded'     => __( 'Return: refunded', 'syzenlabs-order-return-for-woocommerce' ),
			'completed'    => __( 'Return: completed', 'syzenlabs-order-return-for-woocommerce' ),
		);
	}
	public static function allowedPlaceholders(): array {
		return array( 'site_title', 'return_id', 'order_number', 'status', 'customer_name', 'return_url', 'return_address', 'instructions', 'reason', 'resolution', 'refund_amount', 'refund_mode' ); }
	public function init_form_fields() {
		$this->form_fields = array(
			'enabled' => array(
				'title'   => __( 'Enable/Disable', 'syzenlabs-order-return-for-woocommerce' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable this email', 'syzenlabs-order-return-for-woocommerce' ),
				'default' => 'yes',
			),
		);
		if ( ! $this->customer_email ) {
			$this->form_fields['recipient'] = array(
				'title'       => __( 'Merchant recipient(s)', 'syzenlabs-order-return-for-woocommerce' ),
				'type'        => 'text',
				'default'     => get_option( 'admin_email' ),
				'description' => __( 'Separate valid email addresses with commas.', 'syzenlabs-order-return-for-woocommerce' ),
			); }
		$this->form_fields += array(
			'subject'    => array(
				'title'             => __( 'Subject', 'syzenlabs-order-return-for-woocommerce' ),
				'type'              => 'text',
				'default'           => $this->get_default_subject(),
				'custom_attributes' => array( 'maxlength' => 200 ),
			),
			'heading'    => array(
				'title'             => __( 'Heading', 'syzenlabs-order-return-for-woocommerce' ),
				'type'              => 'text',
				'default'           => $this->get_default_heading(),
				'custom_attributes' => array( 'maxlength' => 200 ),
			),
			'body'       => array(
				'title'             => __( 'Introduction/body', 'syzenlabs-order-return-for-woocommerce' ),
				'type'              => 'textarea',
				'default'           => '',
				'custom_attributes' => array( 'maxlength' => 5000 ),
				'description'       => __( 'Optional introduction. The verified status and next steps remain below. Allowed placeholders:', 'syzenlabs-order-return-for-woocommerce' ) . ' {' . implode( '}, {', self::allowedPlaceholders() ) . '}',
			),
			'email_type' => array(
				'title'   => __( 'Email type', 'syzenlabs-order-return-for-woocommerce' ),
				'type'    => 'select',
				'default' => 'html',
				'options' => $this->get_email_type_options(),
			),
		);
	}
	public function get_default_subject() {
		return __( '[{site_title}] {return_id} — return update', 'syzenlabs-order-return-for-woocommerce' ); }
	public function get_default_heading() {
		return $this->title; }
	private function validateCopy( $value, int $limit, bool $rich ): string {
		if ( ! is_string( $value ) || mb_strlen( $value ) > $limit ) {
			throw new \Exception( esc_html__( 'Email copy exceeds the allowed length.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		preg_match_all( '/\{([^{}]+)\}/', $value, $matches );
		if ( array_diff( $matches[1], self::allowedPlaceholders() ) ) {
			throw new \Exception( esc_html__( 'Use only the documented public email placeholders.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return $rich ? wp_kses( $value, \Syzerma\Settings\Settings::allowedHtml() ) : sanitize_text_field( $value );
	}
	public function validate_body_field( $key, $value ) {
		return $this->validateCopy( $value ?? '', 5000, true ); }
	public function validate_subject_field( $key, $value ) {
		return $this->validateCopy( $value ?? '', 200, false ); }
	public function validate_heading_field( $key, $value ) {
		return $this->validateCopy( $value ?? '', 200, false ); }
	public function validate_recipient_field( $key, $value ) {
		if ( ! is_string( $value ) || strlen( $value ) > 1000 ) {
			throw new \Exception( esc_html__( 'Enter valid merchant email recipients.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$addresses = array_map( 'trim', explode( ',', $value ) );
		foreach ( $addresses as $address ) {
			if ( ! is_email( $address ) ) {
					throw new \Exception( esc_html__( 'Enter valid merchant email recipients.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		}
		return implode( ', ', $addresses );
	}
	public function prepare( array $data ): void {
		$this->init_settings();
		$this->enabled     = $this->get_option( 'enabled', 'yes' );
		$this->email_type  = $this->get_option( 'email_type', 'html' );
		$this->public_data = $data;
		$this->object      = wc_get_order( (int) $data['order_id'] );
		$this->recipient   = $this->customer_email ? $data['customer_email'] : $this->get_option( 'recipient', get_option( 'admin_email' ) );
		foreach ( self::allowedPlaceholders() as $key ) {
			$this->placeholders[ '{' . $key . '}' ] = wp_strip_all_tags( (string) ( $data[ $key ] ?? '' ) ); }
	}
	private function body(): string {
		return wp_kses( $this->format_string( $this->get_option( 'body', '' ) ), \Syzerma\Settings\Settings::allowedHtml() ); }
	public function outcome(): string {
		if ( 'merchant_new' === $this->kind ) {
			return __( 'A customer submitted a return. Review the request in the Returns queue.', 'syzenlabs-order-return-for-woocommerce' ); }
		if ( 'submitted' === $this->kind ) {
			return __( 'Your request is Pending merchant review. Wait for approval and instructions before sending products.', 'syzenlabs-order-return-for-woocommerce' ); }
		if ( 'approved' === $this->kind ) {
			return __( 'Your return was approved. Follow the merchant instructions below. Approval does not promise a refund.', 'syzenlabs-order-return-for-woocommerce' ); }
		if ( 'rejected' === $this->kind ) {
			return __( 'Your return was rejected. The merchant’s reason is shown below.', 'syzenlabs-order-return-for-woocommerce' ); }
		if ( 'received' === $this->kind ) {
			return __( 'The merchant marked the returned products as Received. A refund has not yet been confirmed.', 'syzenlabs-order-return-for-woocommerce' ); }
		if ( 'refunded' === $this->kind ) {
			return 'manual' === $this->public_data['refund_mode'] ? __( 'The merchant recorded a refund already paid outside the gateway.', 'syzenlabs-order-return-for-woocommerce' ) : __( 'The gateway refund was confirmed and linked to your return.', 'syzenlabs-order-return-for-woocommerce' ); }
		return $this->public_data['refund_id'] ? __( 'Your return is Completed. The previously recorded refund is preserved; completion creates no additional payment.', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Your return was closed without a refund. The merchant’s resolution is shown below.', 'syzenlabs-order-return-for-woocommerce' );
	}
	private function arguments( bool $plain ): array {
		return array(
			'data'          => $this->public_data,
			'kind'          => $this->kind,
			'intro'         => $this->body(),
			'outcome'       => $this->outcome(),
			'email_heading' => $this->get_heading(),
			'sent_to_admin' => ! $this->customer_email,
			'plain_text'    => $plain,
			'email'         => $this,
		); }
	public function get_content_html() {
		return wc_get_template_html( $this->template_html, $this->arguments( false ), 'woocommerce/syzenlabs-order-return/', $this->template_base ); }
	public function get_content_plain() {
		return wc_get_template_html( $this->template_plain, $this->arguments( true ), 'woocommerce/syzenlabs-order-return/', $this->template_base ); }
	public function deliver(): bool {
		if ( ! $this->is_enabled() || ! $this->get_recipient() ) {
			return false; }
		$this->setup_locale();
		try {
			return (bool) $this->send( $this->get_recipient(), wp_strip_all_tags( $this->get_subject() ), $this->get_content(), $this->get_headers(), $this->get_attachments() ); } finally {
					$this->restore_locale(); }
	}
}
