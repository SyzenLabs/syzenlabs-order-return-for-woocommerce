<?php
/** Fresh native CRUD reads at the financial/authorization boundary. @package Syzerma */
namespace Syzerma\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }
final class Orders {
	public static function fresh( int $id ) {
		wp_cache_delete( $id, 'posts' );
		wp_cache_delete( $id, 'post_meta' );
		// WC 8 caches refund objects; newer WC caches IDs and may cache whole HPOS objects.
		\WC_Cache_Helper::invalidate_cache_group( 'orders' );
		if ( class_exists( '\Automattic\WooCommerce\Caches\OrderCache' ) ) {
			wc_get_container()->get( \Automattic\WooCommerce\Caches\OrderCache::class )->remove( $id );
		}
		$store = \WC_Data_Store::load( 'order' );
		if ( method_exists( $store->get_current_class_name(), 'clear_cached_data' ) ) {
			$ids = array( $id );
			$store->clear_cached_data( $ids );
		}
		$order = wc_get_order( $id );
		if ( ! $order ) {
			return false; }
		foreach ( $order->get_items() as $item ) {
			wp_cache_delete( $item->get_id(), 'order_item_meta' );
			wp_cache_delete( 'item-' . $item->get_id(), 'order-items' );
		}
		\WC_Cache_Helper::invalidate_cache_group( 'order-items' );
		// A new instance also discards any already-hydrated line objects/refunds in this process.
		$class = get_class( $order );
		$fresh = new $class( $id );
		$fresh->read_meta_data( true );
		return $fresh;
	}
}
