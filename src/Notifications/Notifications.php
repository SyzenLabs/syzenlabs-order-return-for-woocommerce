<?php
/** Persisted per-event delivery claims and safe manual resends. @package Syzerma */
namespace Syzerma\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Domain\ReturnEvent;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Storage\OperationStore;
final class Notifications {
	public function hooks(): void {
		add_filter( 'woocommerce_email_classes', array( $this, 'register' ) );
		add_action( 'syzerma_event_committed', array( $this, 'dispatch' ) );
		add_action( 'syzerma_communication_panel', array( $this, 'panel' ) );
		add_action( 'admin_post_syzerma_resend', array( $this, 'resend' ) );
	}
	public function register( array $emails ): array {
		foreach ( array_keys( ReturnEmail::titles() ) as $type ) {
			$emails[ 'syzerma_' . $type ] = new ReturnEmail( $type );
		} return $emails; }
	public function email( string $type ): ?ReturnEmail {
		$emails = WC()->mailer()->get_emails();
		return $emails[ 'syzerma_' . $type ] ?? null; }
	public function publicData( int $return_id ): array {
		$request = ( new ReturnRepository() )->find( $return_id );
		if ( ! $request ) {
			return array(); }
		$order  = wc_get_order( $request->getOrderId() );
		$user   = get_userdata( $request->getCustomerId() );
		$refund = wc_get_order( $request->getRefundId() );
		return array(
			'id'               => $return_id,
			'return_id'        => $request->getDisplayId(),
			'order_id'         => $request->getOrderId(),
			'order_number'     => $order ? $order->get_order_number() : $request->getOrderId(),
			'customer_name'    => $request->get( 'customer_name' ),
			'customer_email'   => $user ? $user->user_email : '',
			'status'           => \Syzerma\Support\Labels::status( $request->getStatus() ),
			'site_title'       => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'return_url'       => add_query_arg( 'return', $return_id, wc_get_account_endpoint_url( 'returns' ) ),
			'staff_url'        => admin_url( 'admin.php?page=syzerma-returns&return=' . $return_id ),
			'return_address'   => $request->get( 'address', '' ),
			'instructions'     => $request->get( 'instructions', '' ),
			'reason'           => $request->get( 'reason_label' ),
			'rejection_reason' => $request->get( 'rejection_reason', '' ),
			'resolution'       => $request->getResolution(),
			'refund_id'        => $request->getRefundId(),
			'refund_mode'      => $request->get( 'refund_mode', '' ),
			'refund_amount'    => $refund instanceof \WC_Order_Refund ? html_entity_decode( wp_strip_all_tags( \Syzerma\Support\Labels::money( $refund->get_amount(), $refund->get_currency() ) ) ) : '',
			'items'            => array_map(
				static function ( $item ) {
					return array(
						'name'     => $item['name'],
						'quantity' => wc_format_decimal( $item['quantity'], false, true ),
					);
				},
				$request->getItems()
			),
		);
	}
	private function event( int $id ): ?array {
		return ( new ReturnRepository() )->event( $id ); }
	public function dispatch( ReturnEvent $event ): void {
		$row = $this->event( $event->getId() );
		if ( ! $row || 'customer' !== $row['visibility'] ) {
			return; }
		$types = 'submitted' === $row['event_type'] ? array( 'merchant_new', 'submitted' ) : array( $row['event_type'] );
		foreach ( $types as $type ) {
			if ( isset( ReturnEmail::titles()[ $type ] ) ) {
					$this->deliver( $row, $type, 'notify-' . $row['id'] . '-' . $type ); }
		}
	}
	private function deliver( array $row, string $type, string $key, bool $resend = false ): void {
		$store = new OperationStore();
		$op    = null;
		try {
			if ( $store->byKey( $key ) ) {
				return; }
			$data = $this->publicData( (int) $row['return_id'] );
			if ( ! $data ) {
					return; }
			$data['status'] = \Syzerma\Support\Labels::status( $row['to_status'] );
			$op             = $store->begin(
				$data['order_id'],
				$key,
				'notification',
				array(
					'event_id'   => (int) $row['id'],
					'email_type' => $type,
				)
			);
			if ( is_wp_error( $op ) || ! $op->get( 'claimed', false ) ) {
						return; }
			$email = $this->email( $type );
			$email->prepare( $data );
			$payload = array(
				'return_id'  => (int) $row['return_id'],
				'event_id'   => (int) $row['id'],
				'email_type' => $type,
				'resend'     => $resend,
			);
			$store->finish( $op->getId(), 'running', array_merge( $payload, array( 'delivery' => 'running' ) ) );
			$delivery = ! $email->is_enabled() ? 'disabled' : ( $email->deliver() ? 'sent' : 'failed' );
			$store->finish( $op->getId(), 'failed' === $delivery ? 'failed' : 'succeeded', array_merge( $payload, array( 'delivery' => $delivery ) ) );
			if ( $resend ) {
				( new ReturnRepository() )->appendEvent(
					new ReturnEvent(
						array(
							'return_id'  => (int) $row['return_id'],
							'event_key'  => 'resend-' . $op->getId(),
							'type'       => 'notification',
							'actor_id'   => get_current_user_id(),
							'visibility' => 'internal',
							'note'       => __( 'Staff requested an email resend.', 'syzenlabs-order-return-for-woocommerce' ),
							'payload'    => array(
								'email_type' => $type,
								'delivery'   => $delivery,
							),
						)
					)
				); }
		} catch ( \Throwable $error ) {
			// A committed return/refund is never rolled back for mail failure. A persisted running claim prevents automatic replay.
			if ( $op && ! is_wp_error( $op ) ) {
				try {
							$store->finish(
								$op->getId(),
								'failed',
								array(
									'return_id'  => (int) $row['return_id'],
									'event_id'   => (int) $row['id'],
									'email_type' => $type,
									'delivery'   => 'failed',
								)
							); } catch ( \Throwable $storage_error ) {
							do_action( 'syzerma_delivery_storage_error', (int) $row['id'] ); }
			}
		}
	}
	public function deliveries( int $return_id ): array {
		return ( new OperationStore() )->forReturn( $return_id, 'notification' ); }
	public function resend(): void {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$id   = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
		$type = isset( $_POST['email_type'] ) ? sanitize_key( wp_unslash( $_POST['email_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Action nonce checked immediately below.
		check_admin_referer( 'syzerma_resend_' . $id . '_' . $type, 'nonce' );
		$row = $this->event( $id );
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		if ( ! $row || 'customer' !== $row['visibility'] || ! preg_match( '/^[a-f0-9-]{36}$/D', $key ) || ! in_array( $type, 'submitted' === $row['event_type'] ? array( 'merchant_new', 'submitted' ) : array( $row['event_type'] ), true ) || ! $this->email( $type ) ) {
			wp_die( esc_html__( 'Invalid notification request.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$this->deliver( $row, $type, 'resend-' . $id . '-' . $type . '-' . $key, true );
		( new \Syzerma\Admin\Actions() )->finish( __( 'Resend processed. Review the communication log for its mail-layer outcome.', 'syzenlabs-order-return-for-woocommerce' ), (int) $row['return_id'] );
	}
	public function panel( int $return_id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		} $deliveries = $this->deliveries( $return_id );
		require SYZERMA_DIR . 'templates/admin/communications.php';
	}
}
