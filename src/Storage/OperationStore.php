<?php
/** Persisted idempotency and recovery state. @package Syzerma */
namespace Syzerma\Storage;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This storage boundary needs current transactional data; cached financial/lock state is unsafe.

use Syzerma\Domain\Operation;
final class OperationStore {
	/** @return Operation|\WP_Error */
	public function begin( int $order_id, string $key, string $kind, array $payload ) {
		global $wpdb;
		if ( ! \Syzerma\Installer::ready() || ! preg_match( '/^[A-Za-z0-9_-]{8,128}$/D', $key ) || ! in_array( $kind, array( 'submit', 'workflow', 'refund', 'notification' ), true ) ) {
			return new \WP_Error( 'operation', __( 'Invalid operation or unavailable storage.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$fingerprint = hash( 'sha256', wp_json_encode( $payload ) );
		$existing    = $this->byKey( $key );
		if ( $existing ) {
			if ( $existing->get( 'fingerprint' ) !== $fingerprint || (int) $existing->get( 'order_id' ) !== $order_id || $existing->get( 'kind' ) !== $kind ) {
				return new \WP_Error( 'replay_conflict', __( 'This command key was already used for a different action.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			return $existing;
		}
		$table = $wpdb->prefix . 'syzerma_operations';
		$old   = $wpdb->suppress_errors( true );
		$ok    = $wpdb->insert(
			$table,
			array(
				'order_id'         => $order_id,
				'idempotency_key'  => $key,
				'kind'             => $kind,
				'state'            => 'running',
				'active_order_key' => 'notification' === $kind ? null : (string) $order_id,
				'fingerprint'      => $fingerprint,
				'created_at'       => gmdate( 'Y-m-d H:i:s' ),
				'updated_at'       => gmdate( 'Y-m-d H:i:s' ),
				'result'           => '{}',
			)
		);
		$wpdb->suppress_errors( $old );
		if ( false === $ok ) {
			return new \WP_Error( 'operation_busy', __( 'This order has an active or unresolved operation. Staff must review its operation history.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return $this->find( (int) $wpdb->insert_id );
	}
	public function find( int $id ): ?Operation {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_operations WHERE id=%d", $id ), ARRAY_A );
		return $this->value( $row );
	}
	public function byKey( string $key ): ?Operation {
		global $wpdb;
		return $this->value( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_operations WHERE idempotency_key=%s", $key ), ARRAY_A ) );
	}
	private function value( $row ): ?Operation {
		if ( ! $row ) {
			return null; }
		$row['result'] = (array) json_decode( $row['result'], true );
		return new Operation( $row );
	}
	public function finish( int $id, string $state, array $result ): void {
		global $wpdb;
		if ( ! in_array( $state, array( 'running', 'succeeded', 'failed', 'uncertain' ), true ) || strlen( wp_json_encode( $result ) ) > 12000 ) {
			throw new \InvalidArgumentException( 'operation_result' ); }
		$data = array(
			'state'        => $state,
			'result'       => wp_json_encode( $result ),
			'return_id'    => $result['return_id'] ?? null,
			'wc_refund_id' => $result['refund_id'] ?? null,
			'updated_at'   => gmdate( 'Y-m-d H:i:s' ),
		);
		if ( in_array( $state, array( 'succeeded', 'failed' ), true ) ) {
			$data['active_order_key'] = null; }
		Database::check( $wpdb->update( $wpdb->prefix . 'syzerma_operations', $data, array( 'id' => $id ) ) );
	}
	public function active( int $order_id ): ?Operation {
		global $wpdb;
		return $this->value( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_operations WHERE active_order_key=%s", (string) $order_id ), ARRAY_A ) );
	}
}
