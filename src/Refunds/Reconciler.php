<?php
/** Staff-verified reconciliation never sends a gateway payment or restocks. @package Syzerma */
namespace Syzerma\Refunds;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Storage\OperationStore;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Storage\OrderLock;
use Syzerma\Domain\ReturnEvent;
use Syzerma\Returns\Workflow;
final class Reconciler {
	public function hooks(): void {
		add_action( 'woocommerce_refund_created', array( $this, 'created' ), 20, 1 );
		add_action( 'woocommerce_delete_order_refund', array( $this, 'deleted' ) );
		add_action( 'woocommerce_refund_deleted', array( $this, 'deleted' ) );
	}
	private function authorize( $op, int $actor ): bool {
		return $op && 'refund' === $op->get( 'kind' ) && ( new Workflow() )->authorized( $actor ) && user_can( $actor, 'edit_shop_order', (int) $op->get( 'order_id' ) ); }
	public function inspect( int $operation_id, int $actor_id ) {
		$op = ( new OperationStore() )->find( $operation_id );
		if ( ! $this->authorize( $op, $actor_id ) ) {
			return new \WP_Error( 'permission', __( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$order   = \Syzerma\Support\Orders::fresh( (int) $op->get( 'order_id' ) );
		$matches = array();
		if ( $order ) {
			foreach ( $order->get_refunds() as $refund ) {
				if ( $this->matches( $op->getResult(), $refund ) ) {
					$matches[] = array(
						'id'                => $refund->get_id(),
						'gateway_confirmed' => $refund->get_refunded_payment(),
						'operation_id'      => (int) $refund->get_meta( '_syzerma_operation_id' ),
					); }
			}
		}
		return array(
			'operation_id' => $op->getId(),
			'state'        => $op->getState(),
			'matches'      => $matches,
			'amount'       => $op->getResult()['amount'] ?? '',
			'currency'     => $op->getResult()['currency'] ?? '',
		);
	}
	public function matches( array $payload, \WC_Order_Refund $refund ): bool {
		try {
			if ( ! isset( $payload['return_id'], $payload['lines'], $payload['amount'], $payload['currency'] ) ) {
				return false; }
			$request = ( new ReturnRepository() )->find( (int) $payload['return_id'] );
			if ( ! $request || $request->getOrderId() !== $refund->get_parent_id() || $refund->get_currency() !== $payload['currency'] ) {
				return false; }
			$decimals = Money::decimals( $payload['currency'] );
			if ( Money::units( $refund->get_amount(), $decimals ) !== Money::units( $payload['amount'], $decimals ) ) {
				return false; }
			$actual = array();
			foreach ( $refund->get_items( array( 'line_item', 'shipping', 'fee' ) ) as $item ) {
				if ( ! $item->is_type( 'line_item' ) ) {
					return false; }
				$id = (int) $item->get_meta( '_refunded_item_id' );
				if ( isset( $actual[ $id ] ) ) {
						return false; }
				$taxes = array();
				foreach ( $item->get_taxes()['total'] as $rate => $amount ) {
								$taxes[ $rate ] = Money::units( wc_format_decimal( abs( (float) $amount ), 8 ), $decimals );
				} ksort( $taxes );
				$actual[ $id ] = array(
					'quantity' => abs( (float) $item->get_quantity() ),
					'total'    => Money::units( wc_format_decimal( abs( (float) $item->get_total() ), 8 ), $decimals ),
					'taxes'    => $taxes,
				);
			}
			$expected = array();
			foreach ( $payload['lines'] as $id => $line ) {
				if ( ! $line['qty'] && 0 === Money::units( $line['refund_total'], $decimals ) && ! array_sum( $line['refund_tax'] ) ) {
					continue; }
				$taxes = array();
				foreach ( $line['refund_tax'] as $rate => $amount ) {
								$taxes[ $rate ] = Money::units( $amount, $decimals );
				} ksort( $taxes );
				$expected[ $id ] = array(
					'quantity' => (float) $line['qty'],
					'total'    => Money::units( $line['refund_total'], $decimals ),
					'taxes'    => $taxes,
				);
			}
			ksort( $actual );
			ksort( $expected );
			return $actual === $expected;
		} catch ( \Throwable $error ) {
			return false; }
	}
	public function link( int $operation_id, int $refund_id, int $actor_id, string $confirmation ) {
		$store = new OperationStore();
		$op    = $store->find( $operation_id );
		if ( ! $this->authorize( $op, $actor_id ) || ! in_array( $confirmation, array( 'gateway-confirmed', 'manual-confirmed' ), true ) ) {
			return new \WP_Error( 'confirmation', __( 'Order permission and explicit financial confirmation are required.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$locks = new OrderLock();
		$lock  = $locks->acquire( (int) $op->get( 'order_id' ) );
		if ( is_wp_error( $lock ) ) {
			return $lock; }
		try {
			$op = $store->find( $operation_id );
			if ( ! $this->authorize( $op, $actor_id ) ) {
				return new \WP_Error( 'permission', __( 'Operation changed. Reload before reconciling.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$refund  = \Syzerma\Support\Orders::fresh( $refund_id );
			$payload = $op->getResult();
			if ( ! $refund instanceof \WC_Order_Refund || ! $this->matches( $payload, $refund ) || ( 'gateway-confirmed' === $confirmation && ! $refund->get_refunded_payment() ) || ( 'manual-confirmed' === $confirmation && $refund->get_refunded_payment() ) || ( $refund->get_meta( '_syzerma_return_id' ) && (int) $refund->get_meta( '_syzerma_return_id' ) !== (int) $payload['return_id'] ) || ( $refund->get_meta( '_syzerma_operation_id' ) && (int) $refund->get_meta( '_syzerma_operation_id' ) !== $operation_id ) ) {
				return new \WP_Error( 'mismatch', __( 'No matching refund with the confirmed financial outcome was found. Order, products, quantities, amount, tax and currency must all agree.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$mode = 'gateway-confirmed' === $confirmation ? 'gateway' : 'manual';
			$refund->update_meta_data( '_syzerma_return_id', (int) $payload['return_id'] );
			$refund->update_meta_data( '_syzerma_operation_id', $operation_id );
			$refund->update_meta_data( '_syzerma_refund_mode', $mode );
			$refund->save();
			$payload['refund_id']     = $refund_id;
			$payload['mode']          = $mode;
			$payload['reconciled_by'] = $actor_id;
			$result                   = ( new RefundService() )->finalize( $operation_id, $refund_id, $actor_id, $mode, $payload );
		} finally {
			$locks->release( $lock ); }
		if ( ! is_wp_error( $result ) ) {
			( new Workflow() )->publish( (int) $payload['return_id'] ); }
		return $result;
	}
	public function releaseNoPayment( int $operation_id, int $actor_id, bool $confirmed, bool $inventory_verified = false ) {
		$store = new OperationStore();
		$op    = $store->find( $operation_id );
		if ( ! $confirmed || ! $this->authorize( $op, $actor_id ) || ! in_array( $op->getState(), array( 'running', 'uncertain' ), true ) ) {
			return new \WP_Error( 'confirmation', __( 'Verify with the gateway that no payment occurred before releasing this hold.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$locks = new OrderLock();
		$lock  = $locks->acquire( (int) $op->get( 'order_id' ) );
		if ( is_wp_error( $lock ) ) {
			return $lock; }
		try {
			$op = $store->find( $operation_id );
			if ( ! $this->authorize( $op, $actor_id ) || ! in_array( $op->getState(), array( 'running', 'uncertain' ), true ) ) {
				return new \WP_Error( 'operation', __( 'Operation changed. Reload before reconciling.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			if ( ! empty( $op->getResult()['restock'] ) && 'prepared' !== ( $op->getResult()['stage'] ?? '' ) && ! $inventory_verified ) {
				return new \WP_Error( 'inventory', __( 'Check and correct any partial stock changes before releasing this hold.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$request = ( new ReturnRepository() )->find( (int) ( $op->getResult()['return_id'] ?? 0 ) );
			if ( $request && $request->getRefundId() ) {
				return new \WP_Error( 'confirmed_payment', __( 'A previously confirmed refund must be repaired with a verified matching record; its financial history cannot be cleared as no payment.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$inspection = $this->inspect( $operation_id, $actor_id );
			if ( is_wp_error( $inspection ) || $inspection['matches'] ) {
				return new \WP_Error( 'records', __( 'A matching WooCommerce refund exists. Review and reconcile that record instead.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$payload                = $op->getResult();
			$payload['resolution']  = 'staff_verified_no_payment';
			$payload['verified_by'] = $actor_id;
			( new ReturnRepository() )->appendEvent(
				new ReturnEvent(
					array(
						'return_id'  => $payload['return_id'],
						'event_key'  => 'release-' . $operation_id,
						'type'       => 'reconciliation',
						'actor_id'   => $actor_id,
						'visibility' => 'internal',
						'note'       => __( 'Staff verified with the gateway that no payment occurred. The operation hold was released.', 'syzenlabs-order-return-for-woocommerce' ),
					)
				)
			);
			$store->finish( $operation_id, 'failed', $payload );
			return true;
		} finally {
			$locks->release( $lock ); }
	}
	public function created( int $refund_id ): void {
		$refund = \Syzerma\Support\Orders::fresh( $refund_id );
		if ( ! $refund instanceof \WC_Order_Refund || $refund->get_meta( '_syzerma_operation_id' ) ) {
			return; }
		foreach ( ( new ReturnRepository() )->forOrder( $refund->get_parent_id() ) as $request ) {
			update_post_meta( $request->getId(), '_syzerma_external_refund_review', time() ); }
	}
	public function deleted( int $refund_id ): void {
		global $wpdb;
	 // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Refund metadata is already gone at the delete hook; use the durable indexed financial link.
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}syzerma_operations WHERE wc_refund_id=%d AND kind='refund'", $refund_id ) );
		foreach ( $rows as $id ) {
			( new OperationStore() )->hold( (int) $id, 'linked_refund_deleted' ); }
	}
}
