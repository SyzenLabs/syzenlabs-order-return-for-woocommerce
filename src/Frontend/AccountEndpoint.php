<?php
/** Owner-only account views built from an explicit public field allowlist. @package Syzerma */
namespace Syzerma\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Storage\ReturnRepository;
use Syzerma\Domain\ReturnQuery;
use Syzerma\Support\Template;
use Syzerma\Support\Labels;
final class AccountEndpoint {
	public function hooks(): void {
		add_action( 'init', array( $this, 'endpoint' ) );
		add_filter( 'woocommerce_get_query_vars', array( $this, 'queryVars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu' ) );
		add_action( 'woocommerce_account_returns_endpoint', array( $this, 'render' ) );
	}
	public function queryVars( array $vars ): array {
		$vars['returns'] = 'returns';
		return $vars; }

	public function endpoint(): void {
		add_rewrite_endpoint( 'returns', EP_ROOT | EP_PAGES ); }
	public function menu( array $items ): array {
		$logout = $items['customer-logout'] ?? null;
		unset( $items['customer-logout'] );
		$items['returns'] = __( 'Returns', 'syzenlabs-order-return-for-woocommerce' );
		if ( $logout ) {
			$items['customer-logout'] = $logout;
		} return $items;
	}
	/** @return array|\WP_Error */
	public function view( int $id, int $viewer_id ) {
		$repo    = new ReturnRepository();
		$request = $repo->find( $id );
		if ( ! $viewer_id || get_current_user_id() !== $viewer_id || ! $request || $request->getCustomerId() !== $viewer_id ) {
			return new \WP_Error( 'not_found', __( 'Return not found or access denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$view = array(
			'id'               => $id,
			'display_id'       => $request->getDisplayId(),
			'order_id'         => $request->getOrderId(),
			'status'           => $request->getStatus(),
			'status_label'     => Labels::status( $request->getStatus() ),
			'created_at'       => (int) $request->get( 'created_at' ),
			'currency'         => $request->get( 'currency' ),
			'reason'           => $request->get( 'reason_label' ),
			'notes'            => $request->get( 'notes' ),
			'resolution'       => $request->getResolution(),
			'rejection_reason' => $request->get( 'rejection_reason', '' ),
			'refund_id'        => $request->getRefundId(),
			'refund_mode'      => $request->get( 'refund_mode', '' ),
			'items'            => array(),
			'events'           => array(),
			'photos'           => array(),
		);
		foreach ( $request->getItems() as $item ) {
			$item['quantity'] = wc_format_decimal( $item['quantity'], false, true );
			$view['items'][]  = array_intersect_key( $item, array_flip( array( 'name', 'sku', 'quantity', 'quoted_total', 'taxes' ) ) ); }
		foreach ( $repo->events( $id, true ) as $event ) {
			$view['events'][] = array(
				'type'   => $event['event_type'],
				'status' => $event['to_status'],
				'note'   => $event['note'],
				'date'   => $event['created_at'],
			); }
		if ( in_array( $request->getStatus(), array( 'approved', 'received', 'refunded', 'completed' ), true ) ) {
			$view['instructions'] = $request->get( 'instructions', '' );
			$view['address']      = $request->get( 'address', '' ); }
		global $wpdb;
	 // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- WordPress metadata API does not expose IDs for individual repeated photo metadata.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_syzerma_photo' ORDER BY meta_id LIMIT 3", $id ) );
		foreach ( $ids as $photo_id ) {
			$view['photos'][] = array(
				'id'  => (int) $photo_id,
				'url' => add_query_arg(
					array(
						'action' => 'syzerma_photo',
						'photo'  => (int) $photo_id,
					),
					admin_url( 'admin-post.php' )
				),
			); }
		return $view;
	}
	public function render(): void {
		if ( ! is_user_logged_in() ) {
			wc_print_notice( __( 'Sign in to view your returns.', 'syzenlabs-order-return-for-woocommerce' ), 'error' );
			return; }
		nocache_headers();
		$return_id = isset( $_GET['return'] ) ? absint( wp_unslash( $_GET['return'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; ownership is checked by view().
		$order_id  = isset( $_GET['order'] ) ? absint( wp_unslash( $_GET['order'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; form checks ownership.
		if ( $return_id ) {
			$view = $this->view( $return_id, get_current_user_id() );
			if ( is_wp_error( $view ) ) {
				wc_print_notice( $view->get_error_message(), 'error' );
				return; }
			Template::render( 'myaccount/return-detail.php', array( 'view' => $view ) );
			return;
		}
		if ( $order_id ) {
			( new Form() )->render( $order_id );
			return; }
		$page    = isset( $_GET['returns_page'] ) ? max( 1, absint( wp_unslash( $_GET['returns_page'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only owner-scoped pagination.
		$results = ( new ReturnRepository() )->query(
			new ReturnQuery(
				array(
					'customer_id' => get_current_user_id(),
					'page'        => $page,
				)
			)
		);
		$views   = array();
		foreach ( $results->getItems() as $request ) {
			$views[] = $this->view( $request->getId(), get_current_user_id() ); }
		Template::render(
			'myaccount/returns-list.php',
			array(
				'views' => $views,
				'total' => $results->getTotal(),
				'page'  => $page,
			)
		);
	}
}
