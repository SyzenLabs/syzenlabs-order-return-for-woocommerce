<?php
/** Explicit staff view model; no domain object is passed into templates. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Storage\ReturnRepository;
use Syzerma\Returns\Workflow;
final class Detail {
	/** @return array|\WP_Error */
	public function view( int $id, int $actor_id ) {
		if ( ! ( new Workflow() )->authorized( $actor_id ) ) {
			return new \WP_Error( 'permission', __( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$repo    = new ReturnRepository();
		$request = $repo->find( $id );
		if ( ! $request ) {
			return new \WP_Error( 'not_found', __( 'Return not found.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$order = wc_get_order( $request->getOrderId() );
		$view  = array(
			'id'               => $id,
			'display_id'       => $request->getDisplayId(),
			'order_id'         => $request->getOrderId(),
			'order_url'        => $order ? $order->get_edit_order_url() : '',
			'order_number'     => $order ? $order->get_order_number() : $request->getOrderId(),
			'customer_id'      => $request->getCustomerId(),
			'customer_name'    => $request->get( 'customer_name' ),
			'customer_email'   => $request->get( 'customer_email' ),
			'currency'         => $request->get( 'currency' ),
			'status'           => $request->getStatus(),
			'version'          => $request->getVersion(),
			'created_at'       => $request->get( 'created_at' ),
			'reason'           => $request->get( 'reason_label' ),
			'notes'            => $request->get( 'notes' ),
			'items'            => $request->getItems(),
			'events'           => $repo->events( $id ),
			'actions'          => Workflow::allowed( $request->getStatus() ),
			'instructions'     => $request->get( 'instructions', '' ),
			'address'          => $request->get( 'address', '' ),
			'rejection_reason' => $request->get( 'rejection_reason', '' ),
			'resolution'       => $request->getResolution(),
			'refund_id'        => $request->getRefundId(),
			'refund_mode'      => $request->get( 'refund_mode', '' ),
			'operation'        => ( new \Syzerma\Storage\OperationStore() )->active( $request->getOrderId() ),
			'photos'           => array(),
		);
		global $wpdb;
	 // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Repeated private photo metadata needs its individual IDs, not public attachment URLs.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_syzerma_photo' ORDER BY meta_id LIMIT 3", $id ) );
		foreach ( $ids as $photo_id ) {
			$view['photos'][] = add_query_arg(
				array(
					'action' => 'syzerma_photo',
					'photo'  => (int) $photo_id,
				),
				admin_url( 'admin-post.php' )
			); }
		// Keep operation objects out of template models too.
		$view['operation'] = $view['operation'] ? array(
			'id'     => $view['operation']->getId(),
			'state'  => $view['operation']->getState(),
			'kind'   => $view['operation']->get( 'kind' ),
			'result' => $view['operation']->getResult(),
		) : null;
		return $view;
	}
	public function render( int $id ): void {
		$view = $this->view( $id, get_current_user_id() );
		if ( is_wp_error( $view ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $view->get_error_message() ) . '</p></div>';
			return; }
		require SYZERMA_DIR . 'templates/admin/return-detail.php';
	}
}
