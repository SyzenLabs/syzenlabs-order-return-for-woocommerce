<?php
/** Server-side order-time eligibility and physical reservations. @package Syzerma */
namespace Syzerma\Returns;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Domain\EligibilityResult;
use Syzerma\Settings\Settings;
use Syzerma\Storage\ReturnRepository;
final class Eligibility {
	private $settings;
	private $repository;
	private $clock;
	public function __construct( ?Settings $settings = null, ?ReturnRepository $repository = null, ?callable $clock = null ) {
		$this->settings   = $settings ? $settings : new Settings();
		$this->repository = $repository ? $repository : new ReturnRepository();
		$this->clock      = $clock ? $clock : 'time'; }
	public function evaluate( \WC_Order $order, int $customer_id ): EligibilityResult {
		$settings = $this->settings->get();
		$codes    = array();
		$items    = array();
		$now      = call_user_func( $this->clock );
		if ( $customer_id < 1 || $customer_id !== $order->get_customer_id() ) {
			$codes[] = 'ownership'; }
		if ( ! $order->is_paid() || ! in_array( $order->get_status(), $settings['statuses'], true ) || 'shop_order' !== $order->get_type() ) {
			$codes[] = 'status'; }
		$date    = $order->get_date_created();
		$basis   = 'delivered' === $settings['basis'] ? (int) $order->get_meta( '_syzerma_delivered_at' ) : ( $date ? $date->getTimestamp() : 0 );
		$expires = $basis + $settings['days'] * DAY_IN_SECONDS;
		if ( ! $basis || $now < $basis || $now > $expires ) {
			$codes[] = ! $basis ? 'missing_date' : 'window'; }
		if ( $codes ) {
			return new EligibilityResult(
				array(
					'eligible'   => false,
					'items'      => array(),
					'expires_at' => $expires,
					'reasons'    => $codes,
				)
			); }
		$reserved = $this->repository->reservations( $order );
		foreach ( $order->get_items( 'line_item' ) as $id => $item ) {
			$product = $item->get_product();
			$parent  = $item->get_variation_id() ? wc_get_product( $item->get_product_id() ) : null;
			if ( ! $product || ( $item->get_variation_id() && ! $parent ) || 'yes' === $product->get_meta( '_syzerma_not_returnable' ) || ( $parent && 'yes' === $parent->get_meta( '_syzerma_not_returnable' ) ) ) {
				$codes[] = 'product';
				continue; }
			$remaining = max( 0, (float) $item->get_quantity() - abs( (float) $order->get_qty_refunded_for_item( $id ) ) - ( $reserved[ $id ] ?? 0 ) );
			if ( $remaining > 0 ) {
				$items[ $id ] = array(
					'remaining'    => $remaining,
					'name'         => $item->get_name(),
					'product_id'   => $item->get_product_id(),
					'variation_id' => $item->get_variation_id(),
				); }
		}
		return new EligibilityResult(
			array(
				'eligible'   => (bool) $items,
				'items'      => $items,
				'expires_at' => $expires,
				'reasons'    => $items ? array() : array_unique( array_merge( $codes, array( 'no_items' ) ) ),
			)
		);
	}
}
