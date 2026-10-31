<?php
/** Atomic, owner-only full-line return submission. @package Syzerma */
namespace Syzerma\Returns;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Domain\CreateReturn;
use Syzerma\Storage\Database;
use Syzerma\Storage\OrderLock;
use Syzerma\Storage\OperationStore;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Photos\PhotoStorage;
use Syzerma\Settings\Settings;
final class RequestService {
	/** @return \Syzerma\Domain\ReturnRequest|\WP_Error */
	public function submit( int $customer_id, array $input, array $files, string $key ) {
		$order_id = isset( $input['order_id'] ) && is_scalar( $input['order_id'] ) ? absint( $input['order_id'] ) : 0;
		if ( $customer_id < 1 || get_current_user_id() !== $customer_id || ! isset( $input['nonce'] ) || ! is_string( $input['nonce'] ) || ! wp_verify_nonce( $input['nonce'], 'syzerma_submit_' . $order_id ) ) {
			return new \WP_Error( 'session', __( 'Your session expired or you do not have access. Sign in and reload the form.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		if ( ! preg_match( '/^[A-Za-z0-9_-]{8,100}$/D', $key ) || isset( $input['quantities'] ) || isset( $input['quantity'] ) ) {
			return new \WP_Error( 'input', __( 'Select whole remaining product lines. Custom quantities are not supported.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$items  = $input['items'] ?? array();
		$notes  = $input['notes'] ?? '';
		$reason = $input['reason'] ?? '';
		if ( ! is_array( $items ) || ! $items || count( $items ) > 100 || ! is_string( $notes ) || mb_strlen( $notes ) > 5000 || ! is_string( $reason ) ) {
			return new \WP_Error( 'input', __( 'Choose at least one product line and keep notes within 5,000 characters.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		foreach ( $items as $id ) {
			if ( ( ! is_int( $id ) && ! is_string( $id ) ) || ! ctype_digit( (string) $id ) || (int) $id < 1 ) {
					return new \WP_Error( 'items', __( 'Invalid product selection.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		}
		$items = array_values( array_unique( array_map( 'intval', $items ) ) );
		sort( $items );
		$notes = sanitize_textarea_field( $notes );
		$order = \Syzerma\Support\Orders::fresh( $order_id );
		if ( ! $order || 'shop_order' !== $order->get_type() || $customer_id !== $order->get_customer_id() ) {
			return new \WP_Error( 'not_found', __( 'Order not found or access denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$locks = new OrderLock();
		$lock  = $locks->acquire( $order_id );
		if ( is_wp_error( $lock ) ) {
			return $lock; }
		$photos = new PhotoStorage();
		$staged = array();
		$store  = new OperationStore();
		$op     = null;
		try {
			$operation_key = 'submit-' . $customer_id . '-' . $key;
			$payload       = array(
				'customer_id' => $customer_id,
				'items'       => $items,
				'reason'      => $reason,
				'notes_hash'  => hash( 'sha256', $notes ),
			);
			$previous      = $store->byKey( $operation_key );
			if ( $previous ) {
				$op = $store->begin( $order_id, $operation_key, 'submit', $payload );
				if ( is_wp_error( $op ) ) {
					return $op; }
				return 'succeeded' === $op->getState() ? ( new ReturnRepository() )->find( (int) $op->getResult()['return_id'] ) : new \WP_Error( 'duplicate', __( 'This submission was already attempted. Review your returns before trying again.', 'syzenlabs-order-return-for-woocommerce' ) );
			}
			$settings = ( new Settings() )->get();
			if ( ! isset( $settings['reasons'][ $reason ] ) ) {
				return new \WP_Error( 'reason', __( 'Select a currently available return reason.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$order       = \Syzerma\Support\Orders::fresh( $order_id );
			$eligibility = ( new Eligibility() )->evaluate( $order, $customer_id );
			if ( ! $eligibility->isEligible() || array_diff( $items, array_keys( $eligibility->getItems() ) ) ) {
				return new \WP_Error( 'eligibility', __( 'These products are no longer eligible. Reload the order to see current availability.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$staged = $photos->stage( $files );
			if ( is_wp_error( $staged ) ) {
				return $staged; }
			$op = $store->begin( $order_id, $operation_key, 'submit', $payload );
			if ( is_wp_error( $op ) ) {
				$photos->discard( $staged );
				return $op; }
			$snapshots = array();
			foreach ( $items as $id ) {
				$item     = $order->get_item( $id );
				$quantity = $eligibility->getItems()[ $id ]['remaining'];
				$fraction = $quantity / $item->get_quantity();
				$taxes    = array();
				foreach ( $item->get_taxes()['total'] as $rate => $amount ) {
					$taxes[ $rate ] = wc_format_decimal( max( 0, min( (float) $amount * $fraction, (float) $amount - abs( (float) $order->get_tax_refunded_for_item( $id, $rate ) ) ) ), 8 ); }
				$snapshots[] = array(
					'order_item_id' => $id,
					'product_id'    => $item->get_product_id(),
					'variation_id'  => $item->get_variation_id(),
					'quantity'      => $quantity,
					'name'          => $item->get_name(),
					'sku'           => $item->get_product()->get_sku(),
					'quoted_total'  => wc_format_decimal( max( 0, min( (float) $item->get_total() * $fraction, (float) $item->get_total() - abs( (float) $order->get_total_refunded_for_item( $id ) ) ) ), 8 ),
					'taxes'         => $taxes,
				);
			}
			$result = Database::transaction(
				function () use ( $order, $customer_id, $reason, $settings, $notes, $snapshots, $staged, $photos, $store, $op ) {
					$request = ( new ReturnRepository() )->create(
						new CreateReturn(
							array(
								'order_id'       => $order->get_id(),
								'customer_id'    => $customer_id,
								'currency'       => $order->get_currency(),
								'reason_id'      => $reason,
								'reason_label'   => $settings['reasons'][ $reason ],
								'customer_name'  => $order->get_formatted_billing_full_name(),
								'customer_email' => $order->get_billing_email(),
								'notes'          => $notes,
								'items'          => $snapshots,
							)
						)
					);
					if ( is_wp_error( $request ) ) {
						return $request; }
					$attached = $photos->attach( $request->getId(), $staged );
					if ( is_wp_error( $attached ) ) {
						return $attached; }
					$store->finish( $op->getId(), 'succeeded', array( 'return_id' => $request->getId() ) );
					return $request;
				}
			);
			if ( is_wp_error( $result ) ) {
				$photos->discard( $staged );
				$store->finish( $op->getId(), 'failed', array( 'error' => 'local_write_failed' ) ); }
		} catch ( \Throwable $error ) {
			if ( is_array( $staged ) ) {
				$photos->discard( $staged ); }
			if ( $op && ! is_wp_error( $op ) ) {
				$store->finish( $op->getId(), 'failed', array( 'error' => 'submission_failed' ) ); }
			return new \WP_Error( 'submit', __( 'Your return could not be saved. Reload and try again.', 'syzenlabs-order-return-for-woocommerce' ) );
		} finally {
			$locks->release( $lock ); }
		if ( ! is_wp_error( $result ) ) {
			( new Workflow() )->publish( $result->getId() ); }
		return $result;
	}
}
