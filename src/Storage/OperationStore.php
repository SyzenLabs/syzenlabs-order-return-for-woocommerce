<?php
/** Persisted idempotency and recovery state. @package Syzerma */
namespace Syzerma\Storage;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This storage boundary needs current transactional data; cached financial/lock state is unsafe.

use Syzerma\Domain\Operation;
final class OperationStore {
	/** @return Operation|\WP_Error */
	public function begin( int $order_id, string $key, string $kind, array $payload, array $initial_result = array() ) {
		global $wpdb;
		if ( ! \Syzerma\Installer::ready() || ! preg_match( '/^[A-Za-z0-9_-]{8,128}$/D', $key ) || ! in_array( $kind, array( 'submit', 'workflow', 'refund', 'notification' ), true ) ) {
			return new \WP_Error( 'operation', __( 'Invalid operation or unavailable storage.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$initial_json = wp_json_encode( $initial_result );
		if ( false === $initial_json || strlen( $initial_json ) > 65535 ) {
			return new \WP_Error( 'operation', __( 'Invalid recovery payload.', 'syzenlabs-order-return-for-woocommerce' ) );
		}
		$fingerprint = hash( 'sha256', wp_json_encode( $payload ) );
		$this->recoverStale( $order_id );
		$existing = $this->byKey( $key );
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
				'result'           => $initial_json,
				'return_id'        => $initial_result['return_id'] ?? null,
				'wc_refund_id'     => $initial_result['refund_id'] ?? null,
			)
		);
		$wpdb->suppress_errors( $old );
		if ( false === $ok ) {
			return new \WP_Error( 'operation_busy', __( 'This order has an active or unresolved operation. Staff must review its operation history.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return $this->value( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_operations WHERE id=%d", (int) $wpdb->insert_id ), ARRAY_A ), true );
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
	private function value( $row, bool $claimed = false ): ?Operation {
		if ( ! $row ) {
			return null; }
		$row['claimed'] = $claimed;
		$row['result']  = (array) json_decode( $row['result'], true );
		return new Operation( $row );
	}
	public function finish( int $id, string $state, array $result ): void {
		global $wpdb;
		if ( ! in_array( $state, array( 'running', 'succeeded', 'failed', 'uncertain' ), true ) || strlen( wp_json_encode( $result ) ) > 65535 ) {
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
		$this->recoverStale( $order_id );
		return $this->value( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_operations WHERE active_order_key=%s", (string) $order_id ), ARRAY_A ) );
	}
	public function hold( int $id, string $reason ): void {
		global $wpdb;
		$op = $this->find( $id );
		if ( ! $op ) {
			return; }
		$payload                  = $op->getResult();
		$payload['review_reason'] = $reason;
		$old                      = $wpdb->suppress_errors( true );
		$wpdb->update(
			$wpdb->prefix . 'syzerma_operations',
			array(
				'state'            => 'uncertain',
				'active_order_key' => (string) $op->get( 'order_id' ),
				'result'           => wp_json_encode( $payload ),
				'updated_at'       => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => $id )
		);
		$wpdb->suppress_errors( $old );
		if ( ! empty( $payload['return_id'] ) ) {
			update_post_meta( (int) $payload['return_id'], '_syzerma_external_refund_review', time() ); }
	}
	private function recoverStale( int $order_id ): void {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_operations WHERE active_order_key=%s AND state='running' AND updated_at < %s", (string) $order_id, gmdate( 'Y-m-d H:i:s', time() - 5 * MINUTE_IN_SECONDS ) ), ARRAY_A );
		if ( ! $row ) {
			return; }
		$locks = new OrderLock();
		$lock  = $locks->acquire( $order_id );
		if ( is_wp_error( $lock ) ) {
			return; }
		try {
			if ( 'refund' === $row['kind'] ) {
				$this->hold( (int) $row['id'], 'stale_financial_operation' );
				return; }
			$payload = (array) json_decode( $row['result'], true );
			// A completed nonfinancial command and its outcome share one InnoDB commit.
			// A missing outcome plus exclusive connection lock proves its transaction ended without committing.
			if ( empty( $payload['return_id'] ) && in_array( $row['kind'], array( 'submit', 'workflow' ), true ) && \Syzerma\Installer::ready() ) {
				$this->finish( (int) $row['id'], 'failed', array( 'error' => 'interrupted_before_atomic_commit' ) ); }
		} finally {
			$locks->release( $lock ); }
	}
	public function forReturn( int $id, string $kind = '' ): array {
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,state,result,created_at,updated_at FROM {$wpdb->prefix}syzerma_operations WHERE return_id=%d AND (%s='' OR kind=%s) ORDER BY id DESC LIMIT 100", $id, $kind, $kind ), ARRAY_A );
		foreach ( $rows as &$row ) {
						$row['result'] = (array) json_decode( $row['result'], true ); }
		return $rows;
	}
}
