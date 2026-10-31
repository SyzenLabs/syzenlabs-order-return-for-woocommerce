<?php
/** Capability/nonce-checked POST adapters; services own all state changes. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Returns\Workflow;
final class Actions {
	public function hooks(): void {
		add_action( 'admin_post_syzerma_action', array( $this, 'handle' ) );
		add_action( 'admin_post_syzerma_bulk', array( $this, 'handleBulk' ) ); }
	public function command( array $input, int $actor_id ) {
		$id     = absint( $input['return_id'] ?? 0 );
		$target = is_string( $input['target'] ?? null ) ? $input['target'] : '';
		if ( ! ( new Workflow() )->authorized( $actor_id ) || ! isset( $input['nonce'] ) || ! is_string( $input['nonce'] ) || ! wp_verify_nonce( $input['nonce'], 'syzerma_action_' . $id . '_' . $target ) ) {
			return new \WP_Error( 'permission', __( 'Permission denied or session expired. Reload the return.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		if ( 'note' === $target ) {
			return ( new Workflow() )->note( $id, $actor_id, is_string( $input['note'] ?? null ) ? $input['note'] : '' ); }
		if ( ! in_array( $target, array( 'approved', 'rejected', 'received', 'completed' ), true ) ) {
			return new \WP_Error( 'action', __( 'That action is not available.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return ( new Workflow() )->transition(
			$id,
			$target,
			$actor_id,
			array(
				'reason'     => $input['reason'] ?? '',
				'resolution' => $input['resolution'] ?? '',
			),
			absint( $input['version'] ?? 0 )
		);
	}
	/** @return array|\WP_Error */
	public function bulk( array $input, int $actor_id ) {
		if ( ! ( new Workflow() )->authorized( $actor_id ) || ! isset( $input['nonce'] ) || ! is_string( $input['nonce'] ) || ! wp_verify_nonce( $input['nonce'], 'syzerma_bulk' ) ) {
			return new \WP_Error( 'permission', __( 'Permission denied or session expired.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$target = $input['bulk_action'] ?? '';
		$ids    = $input['returns'] ?? array();
		$reason = $input['reason'] ?? '';
		if ( '1' !== (string) ( $input['confirmed'] ?? '' ) || ! in_array( $target, array( 'approved', 'rejected' ), true ) || ! is_array( $ids ) || ! $ids || count( $ids ) > 100 || ! is_string( $reason ) || mb_strlen( $reason ) > 5000 || ( 'rejected' === $target && '' === trim( sanitize_textarea_field( $reason ) ) ) ) {
			return new \WP_Error( 'bulk', __( 'Select up to 100 returns to approve or reject. Rejection requires a shared customer-visible reason.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$versions = isset( $input['versions'] ) && is_array( $input['versions'] ) ? $input['versions'] : array();
		$results  = array();
		foreach ( $ids as $id ) {
			if ( ! is_scalar( $id ) ) {
				continue;
			} $id           = absint( $id );
			$result         = ( new Workflow() )->transition( $id, $target, $actor_id, array( 'reason' => $reason ), absint( $versions[ $id ] ?? 0 ) );
			$results[ $id ] = array(
				'success' => ! is_wp_error( $result ),
				'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Updated.', 'syzenlabs-order-return-for-woocommerce' ),
			);
		}
		return $results;
	}
	private function post(): array {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( esc_html__( 'Use the action form.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 405 ) ); }
		return wp_unslash( $_POST ); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- command()/bulk() validate nonce, permission and every consumed field.
	}
	public function handle(): void {
		$input  = $this->post();
		$result = $this->command( $input, get_current_user_id() );
		$this->finish( is_wp_error( $result ) ? $result->get_error_message() : __( 'Return updated.', 'syzenlabs-order-return-for-woocommerce' ), absint( $input['return_id'] ?? 0 ) );
	}
	public function handleBulk(): void {
		$result   = $this->bulk( $this->post(), get_current_user_id() );
		$messages = array();
		if ( is_wp_error( $result ) ) {
			$messages[] = $result->get_error_message(); } else {
			foreach ( $result as $id => $row ) {
				$messages[] = '#' . $id . ': ' . $row['message']; }
			}
			$this->finish( implode( "\n", $messages ) );
	}
	public function finish( string $message, int $id = 0 ): void {
		set_transient( 'syzerma_admin_notice_' . get_current_user_id(), $message, 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=syzerma-returns' . ( $id ? '&return=' . $id : '' ) ), 303 );
		exit;
	}
}
