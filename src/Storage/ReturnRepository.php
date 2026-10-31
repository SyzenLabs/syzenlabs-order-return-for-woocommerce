<?php
/** Persistence for plugin-owned returns only. Never reads order tables. @package Syzerma */
namespace Syzerma\Storage;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This storage boundary needs current transactional data; cached financial/lock state is unsafe.

use Syzerma\Domain\CreateReturn;
use Syzerma\Domain\ReturnRequest;
use Syzerma\Domain\ReturnEvent;
use Syzerma\Domain\ReturnQuery;
use Syzerma\Domain\ReturnPage;
final class ReturnRepository {
	public static function register(): void {
		register_post_type(
			'syzerma_return',
			array(
				'public'              => false,
				'publicly_queryable'  => false,
				'show_ui'             => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array(),
				'can_export'          => false,
				'capability_type'     => array( 'syzerma_return', 'syzerma_returns' ),
				'map_meta_cap'        => false,
				// Only custom service entry points may read or mutate return records.
				'capabilities'        => array_fill_keys( array( 'read', 'read_post', 'edit_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ), 'do_not_allow' ),
			)
		);
		foreach ( self::statuses() as $status ) {
			register_post_status(
				'syzerma_' . $status,
				array(
					'public'              => false,
					'internal'            => true,
					'exclude_from_search' => true,
				)
			); }
	}
	public static function statuses(): array {
		return array( 'pending', 'approved', 'rejected', 'received', 'refunded', 'completed' ); }
	/** @return ReturnRequest|\WP_Error */
	public function create( CreateReturn $command ) {
		return Database::transaction(
			function () use ( $command ) {
				global $wpdb;
				$id = wp_insert_post(
					array(
						'post_type'    => 'syzerma_return',
						'post_status'  => 'syzerma_pending',
						'post_author'  => (int) $command->get( 'customer_id' ),
						'post_content' => sanitize_textarea_field( $command->get( 'notes', '' ) ),
						'post_title'   => sanitize_text_field( 'Return ' . $command->get( 'order_id' ) . ' ' . $command->get( 'customer_name', '' ) . ' ' . $command->get( 'customer_email', '' ) ),
					),
					true
				);
				Database::check( $id );
				Database::touch( $id );
				$data = array();
				foreach ( array( 'order_id', 'customer_id', 'currency', 'reason_id', 'reason_label', 'customer_name', 'customer_email' ) as $field ) {
					$data[ $field ] = $command->get( $field, '' ); }
				$data = array_merge(
					$data,
					array(
						'id'                  => $id,
						'status'              => 'pending',
						'version'             => 1,
						'created_at'          => time(),
						'updated_at'          => time(),
						'physical_resolution' => 'reserved',
						'refund_id'           => 0,
						'resolution'          => '',
					)
				);
				$this->saveData( $id, $data );
				Database::check( update_post_meta( $id, '_syzerma_order_id', (int) $command->get( 'order_id' ) ) );
				foreach ( $command->get( 'items', array() ) as $item ) {
					Database::check(
						$wpdb->insert(
							$wpdb->prefix . 'syzerma_items',
							array(
								'return_id'      => $id,
								'order_id'       => (int) $command->get( 'order_id' ),
								'order_item_id'  => (int) $item['order_item_id'],
								'product_id'     => (int) ( $item['product_id'] ?? 0 ),
								'variation_id'   => (int) ( $item['variation_id'] ?? 0 ),
								'quantity'       => $item['quantity'],
								'name'           => sanitize_text_field( $item['name'] ),
								'sku'            => sanitize_text_field( $item['sku'] ?? '' ),
								'quoted_total'   => $item['quoted_total'],
								'refunded_total' => '0',
								'tax_map'        => wp_json_encode( $item['taxes'] ),
							)
						)
					);
				}
				$this->appendEvent(
					new ReturnEvent(
						array(
							'return_id'   => $id,
							'event_key'   => 'submit-' . $id,
							'type'        => 'submitted',
							'from_status' => '',
							'to_status'   => 'pending',
							'actor_id'    => (int) $command->get( 'customer_id' ),
							'actor_type'  => 'customer',
							'visibility'  => 'customer',
							'note'        => '',
						)
					)
				);
				return $this->find( $id );
			}
		);
	}
	public function find( int $id ): ?ReturnRequest {
		// A pre-lock read must never survive a later worker's commit in process-local caches.
		wp_cache_delete( $id, 'posts' );
		wp_cache_delete( $id, 'post_meta' );
		$post = get_post( $id );
		if ( ! $post || 'syzerma_return' !== $post->post_type ) {
			return null; }
		$data = get_post_meta( $id, '_syzerma_data', true );
		if ( ! is_array( $data ) ) {
			return null; }
		global $wpdb;
		$items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_items WHERE return_id=%d ORDER BY id", $id ), ARRAY_A );
		foreach ( $items as &$item ) {
			$item['taxes'] = (array) json_decode( $item['tax_map'], true ); }
		$data['items'] = $items;
		$data['notes'] = $post->post_content;
		return new ReturnRequest( $data );
	}
	public function saveData( int $id, array $data ): void {
		Database::touch( $id );
		$old = get_post_meta( $id, '_syzerma_data', true );
		if ( $old !== $data ) {
			Database::check( update_post_meta( $id, '_syzerma_data', $data ) ); }
	}
	public function update( ReturnRequest $request, array $changes ): ReturnRequest {
		$data = get_post_meta( $request->getId(), '_syzerma_data', true );
		$data = array_merge(
			$data,
			$changes,
			array(
				'version'    => $request->getVersion() + 1,
				'updated_at' => time(),
			)
		);
		$this->saveData( $request->getId(), $data );
		if ( isset( $changes['status'] ) ) {
			Database::check(
				wp_update_post(
					array(
						'ID'          => $request->getId(),
						'post_status' => 'syzerma_' . $changes['status'],
					),
					true
				)
			); }
		return $this->find( $request->getId() );
	}
	public function appendEvent( ReturnEvent $event ): void {
		global $wpdb;
		$payload = $event->get( 'payload', array() );
		if ( strlen( wp_json_encode( $payload ) ) > 12000 ) {
			throw new \InvalidArgumentException( 'event_payload' ); }
		Database::check(
			$wpdb->insert(
				$wpdb->prefix . 'syzerma_log',
				array(
					'return_id'   => $event->get( 'return_id' ),
					'event_key'   => $event->get( 'event_key' ),
					'event_type'  => $event->get( 'type' ),
					'from_status' => $event->get( 'from_status', '' ),
					'to_status'   => $event->get( 'to_status', '' ),
					'actor_type'  => $event->get( 'actor_type', 'staff' ),
					'actor_id'    => $event->get( 'actor_id', 0 ),
					'visibility'  => $event->get( 'visibility', 'internal' ),
					'note'        => sanitize_textarea_field( $event->get( 'note', '' ) ),
					'payload'     => wp_json_encode( $payload ),
					'created_at'  => gmdate( 'Y-m-d H:i:s' ),
				)
			)
		);
	}
	public function events( int $request_id, bool $public_only = false ): array {
		global $wpdb;

		return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_log WHERE return_id=%d AND (%d=0 OR visibility=%s) ORDER BY id ASC LIMIT 500", $request_id, $public_only ? 1 : 0, 'customer' ), ARRAY_A );
	}
	public function query( ReturnQuery $query ): ReturnPage {
		$args = array(
			'post_type'      => 'syzerma_return',
			'post_status'    => array_map(
				static function ( $s ) {
					return 'syzerma_' . $s;
				},
				self::statuses()
			),
			'posts_per_page' => min( 100, max( 1, (int) $query->get( 'per_page', 20 ) ) ),
			'paged'          => max( 1, (int) $query->get( 'page', 1 ) ),
			'orderby'        => 'ID',
			'order'          => 'DESC',
			'fields'         => 'ids',
		);
		if ( in_array( $query->get( 'status' ), self::statuses(), true ) ) {
			$args['post_status'] = 'syzerma_' . $query->get( 'status' ); }
		if ( $query->get( 'customer_id' ) ) {
			$args['author'] = (int) $query->get( 'customer_id' ); }
		if ( $query->get( 'order_id' ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded order-specific filter; no order-table SQL.
				array(
					'key'   => '_syzerma_order_id',
					'value' => (int) $query->get( 'order_id' ),
				),
			); }
		$sort            = $query->get( 'orderby', 'ID' );
		$args['orderby'] = in_array( $sort, array( 'ID', 'date' ), true ) ? $sort : 'ID';
		$args['order']   = 'ASC' === $query->get( 'order' ) ? 'ASC' : 'DESC';
		$search          = $query->get( 'search', '' );
		if ( is_string( $search ) && '' !== trim( $search ) ) {
			if ( preg_match( '/^RMA-\d{4}-(\d+)$/i', trim( $search ), $matches ) ) {
				$args['p'] = (int) $matches[1]; } else {
				$args['s'] = mb_substr( sanitize_text_field( $search ), 0, 200 ); }
		}

		$after_id                 = max( 0, (int) $query->get( 'after_id', 0 ) );
		$where                    = static function ( $sql, $wp_query ) use ( $after_id ) {
			global $wpdb;
			return $after_id && $wp_query->get( 'syzerma_after_id' ) === $after_id ? $sql . $wpdb->prepare( ' AND %i.ID>%d', $wpdb->posts, $after_id ) : $sql;
		};
		$args['syzerma_after_id'] = $after_id;
		add_filter( 'posts_where', $where, 10, 2 );
		try {
			$wp_query = new \WP_Query( $args );
		} finally {
			remove_filter( 'posts_where', $where, 10 ); }
		return new ReturnPage(
			array(
				'items' => $this->hydrateIds( $wp_query->posts ),
				'total' => (int) $wp_query->found_posts,
			)
		);
	}
	public function forOrder( int $order_id ): array {
		return $this->query(
			new ReturnQuery(
				array(
					'order_id' => $order_id,
					'per_page' => 100,
				)
			)
		)->getItems();
	}
	public function reservations( \WC_Order $order ): array {
		global $wpdb;
		$rows    = $wpdb->get_results( $wpdb->prepare( "SELECT i.*, p.post_status, m.meta_value FROM {$wpdb->prefix}syzerma_items i JOIN {$wpdb->posts} p ON p.ID=i.return_id JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_syzerma_data' WHERE i.order_id=%d AND p.post_type='syzerma_return' AND p.post_status!='syzerma_rejected'", $order->get_id() ), ARRAY_A );
		$refunds = array();
		foreach ( $order->get_refunds() as $refund ) {
			$refunds[ $refund->get_id() ] = $refund; }
		$reserved = array();
		foreach ( $rows as $row ) {
			$data        = maybe_unserialize( $row['meta_value'] );
			$represented = 0;
			if ( ! empty( $data['refund_id'] ) && isset( $refunds[ $data['refund_id'] ] ) ) {
				foreach ( $refunds[ $data['refund_id'] ]->get_items() as $item ) {
					if ( (int) $item->get_meta( '_refunded_item_id' ) === (int) $row['order_item_id'] ) {
						$represented += abs( (float) $item->get_quantity() ); }
				}
			}
			$id              = (int) $row['order_item_id'];
			$reserved[ $id ] = ( $reserved[ $id ] ?? 0 ) + max( 0, (float) $row['quantity'] - $represented );
		}
		return $reserved;
	}
	public function recordRefundedTotals( int $id, array $lines ): void {
		global $wpdb;
		foreach ( $lines as $item_id => $line ) {
			Database::check(
				$wpdb->update(
					$wpdb->prefix . 'syzerma_items',
					array( 'refunded_total' => $line['refund_total'] ),
					array(
						'return_id'     => $id,
						'order_item_id' => $item_id,
					)
				)
			); }
	}
	public function event( int $id ): ?array {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_log WHERE id=%d", $id ), ARRAY_A );
		return $row ? $row : null;
	}
	public function scrubEvents( int $return_id ): void {
		global $wpdb;
		// Financial linkage lives in return metadata, the operation record and WooCommerce.
		// Scrub the complete log in one bounded SQL update, not only the 500-row display window.
		Database::check( $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}syzerma_log SET note=%s,payload=%s,actor_id=CASE WHEN actor_type=%s THEN 0 ELSE actor_id END WHERE return_id=%d", '', '{}', 'customer', $return_id ) ) );
	}
	private function hydrateIds( array $ids ): array {
		if ( ! $ids ) {
			return array(); }
		global $wpdb;
		$ids = array_map( 'intval', $ids );
		_prime_post_caches( $ids, false, true );
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
	 // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Placeholder list is generated only from a bounded count; every ID is bound below.
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}syzerma_items WHERE return_id IN ({$placeholders}) ORDER BY id", $ids ), ARRAY_A );
		$items = array();
		foreach ( $rows as $row ) {
			$row['taxes']                       = (array) json_decode( $row['tax_map'], true );
			$items[ (int) $row['return_id'] ][] = $row; }
		$requests = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			$data = get_post_meta( $id, '_syzerma_data', true );
			if ( $post && 'syzerma_return' === $post->post_type && is_array( $data ) ) {
				$data['items'] = $items[ $id ] ?? array();
				$data['notes'] = $post->post_content;
				$requests[]    = new ReturnRequest( $data ); }
		}
		return $requests;
	}
}
