<?php
/** Quotes use recorded order amounts and tax-rate IDs, never current product prices/taxes. @package Syzerma */
namespace Syzerma\Refunds;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Domain\ReturnRequest;
use Syzerma\Domain\RefundQuote;
final class RefundCalculator {
	/** @return RefundQuote|\WP_Error */
	public function quote( ReturnRequest $request, array $line_amounts ) {
		$order = \Syzerma\Support\Orders::fresh( $request->getOrderId() );
		if ( ! $order || 'received' !== $request->getStatus() || $order->get_currency() !== $request->get( 'currency' ) ) {
			return new \WP_Error( 'quote', __( 'Receive the return and verify the original order currency before quoting a refund.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		try {
			$decimals = Money::decimals( $order->get_currency() );
			$lines    = array();
			$amounts  = array();
			$total    = 0;
			$source   = array( $order->get_id(), $request->getId(), $request->getVersion(), $order->get_currency(), $order->get_total(), $order->get_total_refunded(), $request->getItems() );
			foreach ( array_keys( $line_amounts ) as $line_key ) {
				if ( ! ctype_digit( (string) $line_key ) || (string) (int) $line_key !== (string) $line_key || (int) $line_key < 1 ) {
					throw new \InvalidArgumentException( 'line_key' ); }
			}
			$allowed = array_map( 'intval', array_column( $request->getItems(), 'order_item_id' ) );
			if ( array_diff( array_map( 'intval', array_keys( $line_amounts ) ), $allowed ) ) {
				throw new \InvalidArgumentException( 'line' ); }
			foreach ( $request->getItems() as $row ) {
				$id   = (int) $row['order_item_id'];
				$item = $order->get_item( $id );
				if ( ! $item || ! $item->is_type( 'line_item' ) ) {
					throw new \InvalidArgumentException( 'line' ); }
				$paid     = Money::units( $item->get_total(), $decimals );
				$previous = Money::units( wc_format_decimal( abs( $order->get_total_refunded_for_item( $id ) ), 8 ), $decimals );
				$basis    = min( Money::units( $row['quoted_total'], $decimals ), max( 0, $paid - $previous ) );
				$amount   = isset( $line_amounts[ $id ] ) ? Money::units( $line_amounts[ $id ], $decimals, true ) : $basis;
				if ( $amount > $basis ) {
					throw new \InvalidArgumentException( 'line_limit' ); }
				$taxes      = array();
				$line_total = $amount;
				foreach ( $item->get_taxes()['total'] as $rate => $original_tax ) {
					$remaining_tax  = max( 0, Money::units( $original_tax, $decimals ) - Money::units( wc_format_decimal( abs( $order->get_tax_refunded_for_item( $id, $rate ) ), 8 ), $decimals ) );
					$ceiling        = min( $remaining_tax, Money::units( $row['taxes'][ $rate ] ?? '0', $decimals ) );
					$tax            = min( $ceiling, Money::proportion( $ceiling, $amount, $basis ) );
					$taxes[ $rate ] = Money::format( $tax, $decimals );
					$line_total    += $tax;
				}
				if ( $line_total > PHP_INT_MAX - $total ) {
					throw new \InvalidArgumentException( 'total_range' );
				} $total       += $line_total;
				$quantity       = max( 0, min( (float) $row['quantity'], (float) $item->get_quantity() - abs( (float) $order->get_qty_refunded_for_item( $id ) ) ) );
				$lines[ $id ]   = array(
					'qty'          => $quantity,
					'refund_total' => Money::format( $amount, $decimals ),
					'refund_tax'   => $taxes,
				);
				$amounts[ $id ] = Money::format( $amount, $decimals );
				$source[]       = array( $id, $item->get_quantity(), $item->get_total(), $item->get_taxes(), $order->get_qty_refunded_for_item( $id ), $order->get_total_refunded_for_item( $id ) );
			}
			foreach ( $order->get_refunds() as $refund ) {
				$details = array();
				foreach ( $refund->get_items() as $item ) {
						$details[] = array( $item->get_meta( '_refunded_item_id' ), $item->get_quantity(), $item->get_total(), $item->get_taxes() ); }
				$source[] = array( $refund->get_id(), $refund->get_amount(), $refund->get_refunded_payment(), $details );
			}
			if ( $total < 1 || $total > Money::units( wc_format_decimal( max( 0, $order->get_remaining_refund_amount() ), 8 ), $decimals ) ) {
				throw new \InvalidArgumentException( 'total_limit' ); }
			return new RefundQuote(
				array(
					'return_id'        => $request->getId(),
					'version'          => $request->getVersion(),
					'currency'         => $order->get_currency(),
					'decimals'         => $decimals,
					'lines'            => $lines,
					'amounts'          => $amounts,
					'total'            => Money::format( $total, $decimals ),
					'fingerprint'      => hash( 'sha256', wp_json_encode( $source ) ),
					'manual_confirmed' => false,
				)
			);
		} catch ( \Throwable $error ) {
			return new \WP_Error( 'amount', __( 'Enter valid nonnegative product amounts within the remaining paid totals and currency precision. A zero-money outcome must use Close without refund.', 'syzenlabs-order-return-for-woocommerce' ) ); }
	}
}
