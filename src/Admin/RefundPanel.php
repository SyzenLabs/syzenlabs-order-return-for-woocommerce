<?php
/** Server-generated financial previews, confirmations and reconciliation forms. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Storage\ReturnRepository;
use Syzerma\Refunds\RefundCalculator;
use Syzerma\Refunds\RefundService;
use Syzerma\Refunds\Reconciler;
use Syzerma\Support\Labels;
final class RefundPanel {
	public function hooks(): void {
		add_action( 'syzerma_staff_refund_panel', array( $this, 'render' ), 10, 2 );
		add_action( 'admin_post_syzerma_refund', array( $this, 'handle' ) );
		add_action( 'admin_post_syzerma_reconcile', array( $this, 'reconcile' ) ); }
	private function requestFromPost() {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$id = isset( $_POST['return_id'] ) ? absint( wp_unslash( $_POST['return_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Action-specific nonce verified immediately below.
		check_admin_referer( 'syzerma_refund_' . $id, 'nonce' );
		$request = ( new ReturnRepository() )->find( $id );
		if ( ! $request || ! current_user_can( 'edit_shop_order', $request->getOrderId() ) ) {
			wp_die( esc_html__( 'Order permission required.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		return $request;
	}
	public function handle(): void {
		$request = $this->requestFromPost();
		$amounts = isset( $_POST['amounts'] ) && is_array( $_POST['amounts'] ) ? wp_unslash( $_POST['amounts'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- requestFromPost verifies nonce; calculator validates keys/decimal amounts.
		$quote   = ( new RefundCalculator() )->quote( $request, $amounts );
		if ( is_wp_error( $quote ) ) {
			( new Actions() )->finish( $quote->get_error_message(), $request->getId() ); }
		$mode    = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in requestFromPost.
		$restock = isset( $_POST['restock'] ) && '1' === $_POST['restock']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in requestFromPost; enum comparison only.
		$step    = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked in requestFromPost.
		if ( 'preview' === $step ) {
			$token = wp_generate_uuid4();
			set_transient(
				'syzerma_quote_' . get_current_user_id() . '_' . $token,
				array(
					'return_id'   => $request->getId(),
					'fingerprint' => $quote->getFingerprint(),
					'amounts'     => $quote->get( 'amounts' ),
					'total'       => $quote->getTotal(),
					'currency'    => $quote->get( 'currency' ),
					'lines'       => $quote->getLines(),
					'mode'        => $mode,
					'restock'     => $restock,
					'key'         => wp_generate_uuid4(),
				),
				10 * MINUTE_IN_SECONDS
			);
			wp_safe_redirect( admin_url( 'admin.php?page=syzerma-returns&return=' . $request->getId() . '&preview=' . $token ), 303 );
			exit;
		}
		$fingerprint = isset( $_POST['fingerprint'] ) ? sanitize_text_field( wp_unslash( $_POST['fingerprint'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above.
		if ( 'execute' !== $step || ! hash_equals( $quote->getFingerprint(), $fingerprint ) ) {
			( new Actions() )->finish( __( 'This preview is stale. Review a fresh quote before confirming.', 'syzenlabs-order-return-for-woocommerce' ), $request->getId() ); }
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- requestFromPost verifies the action-specific nonce.
		if ( 'manual' === $mode && isset( $_POST['manual_confirmed'] ) && '1' === $_POST['manual_confirmed'] ) {
			$quote = $quote->confirmManual(); } // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above; explicit confirmation flag.
		$key    = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce checked above; strict key shape in service.
		$result = ( new RefundService() )->execute( $request->getId(), $quote, $mode, $restock, get_current_user_id(), $key );
		( new Actions() )->finish( is_wp_error( $result ) ? $result->get_error_message() : ( 'manual' === $mode ? __( 'The externally paid refund was recorded in WooCommerce.', 'syzenlabs-order-return-for-woocommerce' ) : __( 'The gateway refund was confirmed and linked.', 'syzenlabs-order-return-for-woocommerce' ) ), $request->getId() );
	}
	public function render( array $view, ?string $preview_token = null ): void {
		if ( ! current_user_can( 'edit_shop_order', $view['order_id'] ) ) {
			return; }
		if ( $view['operation'] && 'refund' === $view['operation']['kind'] ) {
			$this->recovery( $view );
			return; }
		if ( 'received' !== $view['status'] ) {
			return; }
		$request       = ( new ReturnRepository() )->find( $view['id'] );
		$quote         = ( new RefundCalculator() )->quote( $request, array() );
		$preview_token = null !== $preview_token ? sanitize_key( $preview_token ) : ( isset( $_GET['preview'] ) ? sanitize_key( wp_unslash( $_GET['preview'] ) ) : '' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, user-bound transient plus staff order permission.
		$preview       = $preview_token ? get_transient( 'syzerma_quote_' . get_current_user_id() . '_' . $preview_token ) : false;
		if ( $preview && (int) $preview['return_id'] !== $view['id'] ) {
			$preview = false; }
		$order             = wc_get_order( $view['order_id'] );
		$gateways          = WC()->payment_gateways()->payment_gateways();
		$gateway           = $order ? ( $gateways[ $order->get_payment_method() ] ?? null ) : null;
		$gateway_available = $gateway && $gateway->supports( 'refunds' );
		$amount_error      = is_wp_error( $quote ) && 'amount' === $quote->get_error_code();
		$quote_lines       = is_wp_error( $quote ) ? array() : $quote->getLines();
		$decimals          = \Syzerma\Refunds\Money::decimals( $view['currency'] );
		require SYZERMA_DIR . 'templates/admin/refund-panel.php';
	}
	private function recovery( array $view ): void {
		$inspection = ( new Reconciler() )->inspect( $view['operation']['id'], get_current_user_id() );
		require SYZERMA_DIR . 'templates/admin/reconciliation.php';
	}
	public function reconcile(): void {
		$request      = $this->requestFromPost();
		$operation_id = isset( $_POST['operation_id'] ) ? absint( $_POST['operation_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Shared refund action nonce verified in requestFromPost.
		$op           = ( new \Syzerma\Storage\OperationStore() )->find( $operation_id );
		if ( ! $op || (int) $op->get( 'order_id' ) !== $request->getOrderId() || (int) ( $op->getResult()['return_id'] ?? 0 ) !== $request->getId() ) {
			( new Actions() )->finish( __( 'Operation does not match this return.', 'syzenlabs-order-return-for-woocommerce' ), $request->getId() ); }
		$confirmation = isset( $_POST['financial_confirmation'] ) ? sanitize_key( wp_unslash( $_POST['financial_confirmation'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		if ( 'no-payment' === $confirmation ) {
			$result = ( new Reconciler() )->releaseNoPayment( $operation_id, get_current_user_id(), isset( $_POST['confirmed'] ) && '1' === $_POST['confirmed'], isset( $_POST['inventory_verified'] ) && '1' === $_POST['inventory_verified'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Explicit confirmation; action nonce checked in requestFromPost.
		} else {
			$refund_id = isset( $_POST['refund_id'] ) ? absint( $_POST['refund_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above; record matched by service.
			$confirmed = isset( $_POST['confirmed'] ) && '1' === $_POST['confirmed']; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Explicit checkbox.
			$result    = ( new Reconciler() )->link( $operation_id, $refund_id, get_current_user_id(), $confirmed ? $confirmation : '' );
		}
		( new Actions() )->finish( is_wp_error( $result ) ? $result->get_error_message() : __( 'Reconciliation saved. No new gateway payment or restock was performed.', 'syzenlabs-order-return-for-woocommerce' ), $request->getId() );
	}
}
