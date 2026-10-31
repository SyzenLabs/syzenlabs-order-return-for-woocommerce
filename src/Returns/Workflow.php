<?php
/** Locked, versioned business workflow; payments have no generic status action. @package Syzerma */
namespace Syzerma\Returns;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Domain\ReturnEvent;
use Syzerma\Domain\ReturnRequest;
use Syzerma\Storage\Database;
use Syzerma\Storage\OrderLock;
use Syzerma\Storage\OperationStore;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Settings\Settings;
final class Workflow {
	public static function allowed( string $status ): array {
		$matrix = array(
			'pending'  => array( 'approved', 'rejected' ),
			'approved' => array( 'received' ),
			'received' => array( 'completed' ),
			'refunded' => array( 'completed' ),
		);
		return $matrix[ $status ] ?? array();
	}
	/** @return ReturnRequest|\WP_Error */
	public function transition( int $return_id, string $target, int $actor_id, array $context, int $expected_version ) {
		if ( ! $this->authorized( $actor_id ) ) {
			return $this->error( 'permission', __( 'You cannot manage this return.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$repo    = new ReturnRepository();
		$request = $repo->find( $return_id );
		if ( ! $request ) {
			return $this->error( 'not_found', __( 'Return not found.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		if ( ! in_array( $target, ReturnRepository::statuses(), true ) || 'refunded' === $target ) {
			return $this->error( 'transition', __( 'Use the separate refund command to record a payment.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$lock_service = new OrderLock();
		$lock         = $lock_service->acquire( $request->getOrderId() );
		if ( is_wp_error( $lock ) ) {
			return $lock; }
		try {
			$request    = $repo->find( $return_id );
			$reason     = isset( $context['reason'] ) && is_string( $context['reason'] ) ? trim( sanitize_textarea_field( $context['reason'] ) ) : '';
			$resolution = isset( $context['resolution'] ) && is_string( $context['resolution'] ) ? trim( sanitize_textarea_field( $context['resolution'] ) ) : '';
			if ( mb_strlen( $reason ) > 5000 || mb_strlen( $resolution ) > 5000 ) {
				return $this->error( 'length', __( 'Keep notes within 5,000 characters.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$key      = $context['key'] ?? 'workflow-' . $return_id . '-' . $expected_version . '-' . $target;
			$store    = new OperationStore();
			$previous = $store->byKey( $key );
			if ( ! $previous ) {
				if ( $request->getVersion() !== $expected_version ) {
					return $this->error( 'stale', __( 'This return changed. Refresh it before taking action.', 'syzenlabs-order-return-for-woocommerce' ) ); }
				if ( ! in_array( $target, self::allowed( $request->getStatus() ), true ) ) {
					return $this->error( 'transition', __( 'That action is not available for the current status.', 'syzenlabs-order-return-for-woocommerce' ) ); }
				if ( 'rejected' === $target && '' === $reason ) {
					return $this->error( 'reason', __( 'Provide a customer-visible rejection reason.', 'syzenlabs-order-return-for-woocommerce' ) ); }
				if ( 'completed' === $target && 'received' === $request->getStatus() && '' === $resolution ) {
					return $this->error( 'resolution', __( 'Provide a customer-visible no-refund resolution.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			}
			$op = $store->begin(
				$request->getOrderId(),
				$key,
				'workflow',
				array(
					'return_id'  => $return_id,
					'actor_id'   => $actor_id,
					'target'     => $target,
					'version'    => $expected_version,
					'reason'     => $reason,
					'resolution' => $resolution,
				)
			);
			if ( is_wp_error( $op ) ) {
				return $op; }
			if ( $previous ) {
				return 'succeeded' === $op->getState() ? $repo->find( $return_id ) : $this->error( 'operation', __( 'This action was already attempted. Review the operation history before retrying.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$result = Database::transaction(
				function () use ( $repo, $request, $target, $actor_id, $reason, $resolution, $store, $op ) {
					$changes = array( 'status' => $target );
					$note    = '';
					if ( 'approved' === $target ) {
						$settings                = ( new Settings() )->get();
						$changes['instructions'] = $settings['instructions'];
						$changes['address']      = $settings['address']; }
					if ( 'rejected' === $target ) {
						$changes['rejection_reason']    = $reason;
						$changes['physical_resolution'] = 'released';
						$note                           = $reason; }
					if ( 'completed' === $target && 'received' === $request->getStatus() ) {
						$changes['resolution']          = $resolution;
						$changes['physical_resolution'] = 'consumed';
						$note                           = $resolution; }
					$updated = $repo->update( $request, $changes );
					$repo->appendEvent(
						new ReturnEvent(
							array(
								'return_id'   => $request->getId(),
								'event_key'   => 'workflow-' . $op->getId(),
								'type'        => $target,
								'from_status' => $request->getStatus(),
								'to_status'   => $target,
								'actor_id'    => $actor_id,
								'actor_type'  => 'staff',
								'visibility'  => 'customer',
								'note'        => $note,
							)
						)
					);
					$store->finish( $op->getId(), 'succeeded', array( 'return_id' => $request->getId() ) );
					return $updated;
				}
			);
			if ( is_wp_error( $result ) ) {
				$store->finish(
					$op->getId(),
					'failed',
					array(
						'return_id' => $return_id,
						'error'     => 'local_write_failed',
					)
				);
			} else {
					$this->publish( $return_id ); }
			return $result;
		} finally {
			$lock_service->release( $lock ); }
	}
	public function authorized( int $actor_id ): bool {
		return get_current_user_id() === $actor_id && user_can( $actor_id, 'manage_woocommerce' ); }
	/** @return true|\WP_Error */
	public function note( int $return_id, int $actor_id, string $note ) {
		if ( ! $this->authorized( $actor_id ) ) {
			return $this->error( 'permission', __( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$note = trim( sanitize_textarea_field( $note ) );
		if ( '' === $note || mb_strlen( $note ) > 5000 ) {
			return $this->error( 'note', __( 'Enter a note of 1–5,000 characters.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$repo    = new ReturnRepository();
		$request = $repo->find( $return_id );
		if ( ! $request ) {
			return $this->error( 'not_found', __( 'Return not found.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$locks = new OrderLock();
		$lock  = $locks->acquire( $request->getOrderId() );
		if ( is_wp_error( $lock ) ) {
			return $lock; }
		try {
			return Database::transaction(
				function () use ( $repo, $return_id, $actor_id, $note ) {
					$repo->appendEvent(
						new ReturnEvent(
							array(
								'return_id'  => $return_id,
								'event_key'  => 'note-' . wp_generate_uuid4(),
								'type'       => 'note',
								'actor_id'   => $actor_id,
								'visibility' => 'internal',
								'note'       => $note,
							)
						)
					);
					$current            = $repo->find( $return_id );
					$data               = get_post_meta( $return_id, '_syzerma_data', true );
					$data['updated_at'] = time();
					$repo->saveData( $return_id, $data );
					Database::check( wp_update_post( array( 'ID' => $return_id ), true ) );
					// New private content must have a fresh retention period, including after erasure.
					if ( get_post_meta( $return_id, '_syzerma_anonymized', true ) ) {
						Database::check( delete_post_meta( $return_id, '_syzerma_anonymized' ) ); }
					return true;
				}
			);
		} finally {
			$locks->release( $lock ); }
	}
	public function publish( int $return_id ): void {
		foreach ( ( new ReturnRepository() )->events( $return_id, true ) as $row ) {
			$row['type'] = $row['event_type'];
			do_action( 'syzerma_event_committed', new ReturnEvent( $row ) );
		}
	}
	private function error( string $code, string $message ): \WP_Error {
		return new \WP_Error( $code, $message ); }
}
