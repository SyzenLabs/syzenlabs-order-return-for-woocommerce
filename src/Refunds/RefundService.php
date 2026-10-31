<?php
/** Explicit native refunds with a durable claim before any possible gateway call. @package Syzerma */
namespace Syzerma\Refunds;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Domain\RefundQuote;
use Syzerma\Domain\RefundResult;
use Syzerma\Domain\ReturnEvent;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Storage\OperationStore;
use Syzerma\Storage\OrderLock;
use Syzerma\Storage\Database;
use Syzerma\Returns\Workflow;
final class RefundService {
	/** @return RefundResult|\WP_Error */
	public function execute( int $return_id, RefundQuote $quote, string $mode, bool $restock, int $actor_id, string $key ) {
		$repo    = new ReturnRepository();
		$request = $repo->find( $return_id );
		if ( ! $request || ! ( new Workflow() )->authorized( $actor_id ) || ! user_can( $actor_id, 'edit_shop_order', $request->getOrderId() ) ) {
			return $this->error( 'permission', __( 'You cannot refund this order.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		if ( ! in_array( $mode, array( 'gateway', 'manual' ), true ) || ! preg_match( '/^[A-Za-z0-9_-]{8,100}$/D', $key ) || (int) $quote->get( 'return_id' ) !== $return_id || ( 'manual' === $mode && ! $quote->get( 'manual_confirmed' ) ) ) {
			return $this->error( 'confirmation', __( 'Confirm the refund method. For a manual record, confirm that this amount has already been paid outside the gateway.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$locks = new OrderLock();
		$lock  = $locks->acquire( $request->getOrderId() );
		if ( is_wp_error( $lock ) ) {
			return $lock; }
		$store     = new OperationStore();
		$op        = null;
		$payload   = array();
		$attempted = false;
		try {
			$op_key   = 'refund-' . $return_id . '-' . $key;
			$identity = array(
				'return_id'   => $return_id,
				'actor_id'    => $actor_id,
				'fingerprint' => $quote->getFingerprint(),
				'amounts'     => $quote->get( 'amounts' ),
				'mode'        => $mode,
				'restock'     => $restock,
			);
			$previous = $store->byKey( $op_key );
			if ( $previous ) {
				$op = $store->begin( $request->getOrderId(), $op_key, 'refund', $identity );
				if ( is_wp_error( $op ) ) {
					return $op; }
				$refund = \Syzerma\Support\Orders::fresh( (int) ( $op->getResult()['refund_id'] ?? 0 ) );
				if ( 'succeeded' === $op->getState() && $refund instanceof \WC_Order_Refund && (int) $refund->get_meta( '_syzerma_return_id' ) === $return_id ) {
					return new RefundResult(
						array(
							'refund_id' => $refund->get_id(),
							'mode'      => $mode,
							'replayed'  => true,
						)
					); }
				return $this->error( 'unresolved', __( 'This refund command was already attempted. Review its recorded outcome; it will not send another payment.', 'syzenlabs-order-return-for-woocommerce' ) );
			}
			$request = $repo->find( $return_id );
			$fresh   = ( new RefundCalculator() )->quote( $request, $quote->get( 'amounts', array() ) );
			if ( is_wp_error( $fresh ) || ! hash_equals( $quote->getFingerprint(), $fresh->getFingerprint() ) || $quote->getTotal() !== $fresh->getTotal() || $quote->getLines() !== $fresh->getLines() ) {
				return $this->error( 'stale_quote', __( 'The order or return changed. Generate a new refund preview before confirming.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$order    = \Syzerma\Support\Orders::fresh( $request->getOrderId() );
			$gateways = WC()->payment_gateways()->payment_gateways();
			$gateway  = $gateways[ $order->get_payment_method() ] ?? null;
			if ( 'gateway' === $mode && ( ! $gateway || ! $gateway->supports( 'refunds' ) ) ) {
				return $this->error( 'gateway', __( 'The original gateway does not support automatic refunds. Handle the payment separately, then record an externally paid refund.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$payload = array(
				'return_id'   => $return_id,
				'mode'        => $mode,
				'restock'     => $restock,
				'actor_id'    => $actor_id,
				'currency'    => $fresh->get( 'currency' ),
				'amount'      => $fresh->getTotal(),
				'lines'       => $fresh->getLines(),
				'fingerprint' => $fresh->getFingerprint(),
				'stage'       => 'prepared',
			);
			// Recovery identity is in the same durable insert as the exclusive claim.
			$op = $store->begin( $request->getOrderId(), $op_key, 'refund', $identity, $payload );
			if ( is_wp_error( $op ) ) {
				return $op; }

			$reason = $request->getDisplayId() . ' / operation ' . $op->getId();
			$tag    = static function ( $refund ) use ( $request, $op, $mode, $reason ) {
				if ( $refund instanceof \WC_Order_Refund && $refund->get_parent_id() === $request->getOrderId() && $refund->get_reason() === $reason ) {
					$refund->update_meta_data( '_syzerma_return_id', $request->getId() );
					$refund->update_meta_data( '_syzerma_operation_id', $op->getId() );
					$refund->update_meta_data( '_syzerma_refund_mode', $mode );
				}
			};
			$saved  = static function ( $refund ) use ( &$payload, $store, $op ) {
				if ( $refund instanceof \WC_Order_Refund && (int) $refund->get_meta( '_syzerma_operation_id' ) === $op->getId() ) {
					$payload['refund_id'] = $refund->get_id();
					$store->finish( $op->getId(), 'running', $payload ); }
			};
			add_action( 'woocommerce_before_order_refund_object_save', $tag, 1 );
			add_action( 'woocommerce_create_refund', $tag, 1 );
			add_action( 'woocommerce_after_order_refund_object_save', $saved, 1 );
			try {
				$payload['stage'] = 'native_started';
				$store->finish( $op->getId(), 'running', $payload );
				$attempted    = true;
				$native_lines = $fresh->getLines();
				// WC 8.0 uses callback-less array_filter: a literal string 0 loses its tax-rate ID.
				foreach ( $native_lines as &$native_line ) {
					foreach ( $native_line['refund_tax'] as &$native_tax ) {
						if ( '0' === $native_tax ) {
							$native_tax = '0.0'; }
					}
					unset( $native_tax );
				}
				unset( $native_line );
				$refund = wc_create_refund(
					array(
						'order_id'       => $request->getOrderId(),
						'amount'         => $fresh->getTotal(),
						'reason'         => $reason,
						'line_items'     => $native_lines,
						'refund_payment' => 'gateway' === $mode,
						'restock_items'  => $restock,
					)
				);
			} finally {
				remove_action( 'woocommerce_before_order_refund_object_save', $tag, 1 );
				remove_action( 'woocommerce_create_refund', $tag, 1 );
				remove_action( 'woocommerce_after_order_refund_object_save', $saved, 1 );
			}
			if ( is_wp_error( $refund ) ) {
						$payload['stage'] = 'wc_reported_error';
					$store->finish( $op->getId(), 'uncertain', $payload );
						return $this->error( 'refund_error', 'gateway' === $mode ? __( 'WooCommerce reported an error after a possible gateway attempt. The return remains Received. Verify the gateway outcome and reconcile before any further refund.', 'syzenlabs-order-return-for-woocommerce' ) : __( 'The manual refund outcome is unresolved. Review WooCommerce accounting and any stock changes, then reconcile before retrying.', 'syzenlabs-order-return-for-woocommerce' ) );
			}
			$payload['refund_id'] = $refund->get_id();
			$payload['stage']     = 'wc_confirmed';
			$result               = $this->finalize( $op->getId(), $refund->get_id(), $actor_id, $mode, $payload );
			if ( is_wp_error( $result ) ) {
				$store->finish( $op->getId(), 'uncertain', $payload );
				return $this->error( 'uncertain', __( 'The WooCommerce refund exists, but local finalization failed. Do not send another payment. Reconcile the existing refund.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		} catch ( \Throwable $error ) {
			if ( $op && ! is_wp_error( $op ) ) {
				$payload['stage'] = 'interrupted';
				$store->finish( $op->getId(), $attempted ? 'uncertain' : 'failed', $payload ); }
			return $this->error( 'uncertain', __( 'The operation did not finish normally. Review the order and operation history before retrying.', 'syzenlabs-order-return-for-woocommerce' ) );
		} finally {
			$locks->release( $lock ); }
		( new Workflow() )->publish( $return_id );
		return $result;
	}
	/** Internal financial transition: only after the caller verifies a real matching WC refund. */
	public function finalize( int $operation_id, int $refund_id, int $actor_id, string $mode, array $payload ) {
		$store  = new OperationStore();
		$op     = $store->find( $operation_id );
		$refund = \Syzerma\Support\Orders::fresh( $refund_id );
		if ( ! $op || 'refund' !== $op->get( 'kind' ) || ! $refund instanceof \WC_Order_Refund || $refund->get_parent_id() !== (int) $op->get( 'order_id' ) || ! ( new Workflow() )->authorized( $actor_id ) || ! user_can( $actor_id, 'edit_shop_order', $refund->get_parent_id() ) ) {
			return $this->error( 'refund', __( 'A verified refund record and order permission are required.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$request = ( new ReturnRepository() )->find( (int) $payload['return_id'] );
		if ( ! ( new Reconciler() )->matches( $payload, $refund ) || ! $request || (int) $refund->get_meta( '_syzerma_operation_id' ) !== $operation_id || (int) $refund->get_meta( '_syzerma_return_id' ) !== $request->getId() || ( 'gateway' === $mode && ! $refund->get_refunded_payment() ) ) {
			return $this->error( 'refund', __( 'Refund identity or financial outcome does not match.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return Database::transaction(
			function () use ( $request, $operation_id, $refund_id, $actor_id, $mode, $payload, $store, $op ) {
				$repo = new ReturnRepository();
				if ( $request->getRefundId() === $refund_id && in_array( $request->getStatus(), array( 'refunded', 'completed' ), true ) ) {
					$store->finish( $operation_id, 'succeeded', $payload );
					return new RefundResult(
						array(
							'refund_id' => $refund_id,
							'mode'      => $mode,
						)
					); }
				if ( in_array( $request->getStatus(), array( 'refunded', 'completed' ), true ) && 'uncertain' === $op->getState() && $request->getRefundId() && ! \Syzerma\Support\Orders::fresh( $request->getRefundId() ) ) {
					$repo->update(
						$request,
						array(
							'refund_id'   => $refund_id,
							'refund_mode' => $mode,
						)
					);
					$repo->appendEvent(
						new ReturnEvent(
							array(
								'return_id'  => $request->getId(),
								'event_key'  => 'repair-' . $operation_id . '-' . $refund_id,
								'type'       => 'reconciliation',
								'actor_id'   => $actor_id,
								'visibility' => 'internal',
								'note'       => __( 'Staff repaired the deleted financial record using a verified matching existing refund. No new payment or restock was made.', 'syzenlabs-order-return-for-woocommerce' ),
								'payload'    => array(
									'old_refund_id' => $request->getRefundId(),
									'refund_id'     => $refund_id,
									'mode'          => $mode,
								),
							)
						)
					);
					$payload['refund_id'] = $refund_id;
					$payload['mode']      = $mode;
					$store->finish( $operation_id, 'succeeded', $payload );
					return new RefundResult(
						array(
							'refund_id' => $refund_id,
							'mode'      => $mode,
						)
					);
				}
				if ( 'received' !== $request->getStatus() ) {
					throw new \RuntimeException( 'status' ); }
				$repo->update(
					$request,
					array(
						'status'              => 'refunded',
						'refund_id'           => $refund_id,
						'refund_mode'         => $mode,
						'physical_resolution' => 'refunded',
					)
				);
				$repo->appendEvent(
					new ReturnEvent(
						array(
							'return_id'   => $request->getId(),
							'event_key'   => 'refund-' . $operation_id,
							'type'        => 'refunded',
							'from_status' => 'received',
							'to_status'   => 'refunded',
							'actor_id'    => $actor_id,
							'actor_type'  => 'staff',
							'visibility'  => 'customer',
							'note'        => 'manual' === $mode ? __( 'The merchant recorded an externally paid refund.', 'syzenlabs-order-return-for-woocommerce' ) : __( 'The gateway refund was confirmed.', 'syzenlabs-order-return-for-woocommerce' ),
							'payload'     => array(
								'refund_id' => $refund_id,
								'mode'      => $mode,
								'amount'    => $payload['amount'],
							),
						)
					)
				);
				$repo->recordRefundedTotals( $request->getId(), $payload['lines'] );
				$payload['refund_id'] = $refund_id;
				$payload['mode']      = $mode;
				$store->finish( $operation_id, 'succeeded', $payload );
				return new RefundResult(
					array(
						'refund_id' => $refund_id,
						'mode'      => $mode,
					)
				);
			}
		);
	}
	private function error( string $code, string $message ): \WP_Error {
		return new \WP_Error( $code, $message ); }
}
