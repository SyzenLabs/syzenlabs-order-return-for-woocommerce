<?php
/** Authenticated POST adapter; never registers a guest submission route. @package Syzerma */
namespace Syzerma\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Actions {
	public function hooks(): void {
		add_action( 'admin_post_syzerma_submit', array( $this, 'submit' ) ); }
	public function submit(): void {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Sign in and submit the return form.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$input = array();
		foreach ( array( 'order_id', 'reason', 'notes', 'nonce', 'key' ) as $field ) {
			$input[ $field ] = isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ? wp_unslash( $_POST[ $field ] ) : ''; } // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- RequestService validates the action-specific nonce and every field before writes.
		$input['items'] = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? wp_unslash( $_POST['items'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Strict integer allowlist in RequestService.
		foreach ( array( 'quantity', 'quantities' ) as $field ) {
			if ( isset( $_POST[ $field ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Presence only; rejected by RequestService.
					$input[ $field ] = true; }
		} // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Presence forces rejection, value is never consumed.
		$files = isset( $_FILES['photos'] ) && is_array( $_FILES['photos'] ) ? array( 'photos' => $_FILES['photos'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- PhotoStorage validates transport, bytes, dimensions and private paths.
		require_once WC()->plugin_path() . '/includes/wc-notice-functions.php';
			WC()->initialize_session();
		$result = ( new \Syzerma\Returns\RequestService() )->submit( get_current_user_id(), $input, $files, $input['key'] );
		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			$saved = array(
				'notes'  => mb_substr( sanitize_textarea_field( $input['notes'] ), 0, 5000 ),
				'reason' => sanitize_key( $input['reason'] ),
				'items'  => array_slice( array_map( 'absint', array_filter( $input['items'], 'is_scalar' ) ), 0, 100 ),
			);
			WC()->session->set( 'syzerma_form_' . absint( $input['order_id'] ), $saved );
			$url = add_query_arg( 'order', absint( $input['order_id'] ), wc_get_account_endpoint_url( 'returns' ) );
		} else {
			wc_add_notice( __( 'Your return was submitted and is Pending merchant review. Approval does not promise a refund.', 'syzenlabs-order-return-for-woocommerce' ) );
			$url = add_query_arg( 'return', $result->getId(), wc_get_account_endpoint_url( 'returns' ) );
		}
		wp_safe_redirect( $url, 303 );
		exit;
	}
}
