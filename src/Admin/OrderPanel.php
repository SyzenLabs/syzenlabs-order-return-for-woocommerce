<?php
/** Shared legacy/HPOS order panel using WooCommerce CRUD. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class OrderPanel {
	public function hooks(): void {
		add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'render' ) );
		add_action( 'syzerma_order_returns_panel', array( $this, 'returns' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save' ), 40, 1 );
	}
	public function render( \WC_Order $order ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return; }
		$date = (int) $order->get_meta( '_syzerma_delivered_at' );
		if ( ! $date && 'delivered' !== ( new \Syzerma\Settings\Settings() )->get()['basis'] ) {
			do_action( 'syzerma_order_returns_panel', $order );
			return;
		}
		wp_nonce_field( 'syzerma_delivery_' . $order->get_id(), 'syzerma_delivery_nonce' );
		echo '<p class="form-field form-field-wide"><label for="syzerma-delivered">' . esc_html__( 'Recorded delivery date', 'syzenlabs-order-return-for-woocommerce' ) . '</label><input type="datetime-local" id="syzerma-delivered" name="syzerma_delivered" value="' . esc_attr( $date ? wp_date( 'Y-m-d\TH:i', $date ) : '' ) . '"><span class="description">' . esc_html__( 'Use the store timezone. Leave blank if delivery is unknown.', 'syzenlabs-order-return-for-woocommerce' ) . '</span></p>';
		do_action( 'syzerma_order_returns_panel', $order );
	}
	public function returns( \WC_Order $order ): void {
		$requests = ( new \Syzerma\Storage\ReturnRepository() )->forOrder( $order->get_id() );
		echo '<div class="form-field form-field-wide"><strong>' . esc_html__( 'Returns', 'syzenlabs-order-return-for-woocommerce' ) . '</strong><ul>';
		foreach ( $requests as $request ) {
			echo '<li><a href="' . esc_url( admin_url( 'admin.php?page=syzerma-returns&return=' . $request->getId() ) ) . '">' . esc_html( $request->getDisplayId() ) . '</a> · ' . esc_html( \Syzerma\Support\Labels::status( $request->getStatus() ) ) . '</li>'; }
		if ( ! $requests ) {
			echo '<li>' . esc_html__( 'No return requests for this order.', 'syzenlabs-order-return-for-woocommerce' ) . '</li>'; }
		echo '</ul><a href="' . esc_url( admin_url( 'admin.php?page=syzerma-returns&order_id=' . $order->get_id() ) ) . '">' . esc_html__( 'View order returns', 'syzenlabs-order-return-for-woocommerce' ) . '</a></div>';
	}

	public function save( int $id ): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! current_user_can( 'edit_shop_order', $id ) || ! isset( $_POST['syzerma_delivery_nonce'], $_POST['syzerma_delivered'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['syzerma_delivery_nonce'] ) ), 'syzerma_delivery_' . $id ) ) {
			return; }
		$value = sanitize_text_field( wp_unslash( $_POST['syzerma_delivered'] ) );
		$order = wc_get_order( $id );
		if ( ! $order ) {
			return; }
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $value, wp_timezone() );
		if ( '' !== $value && ( ! $date || $date->format( 'Y-m-d\TH:i' ) !== $value || $date->getTimestamp() > time() ) ) {
			\WC_Admin_Meta_Boxes::add_error( __( 'Enter a valid delivery date in the past or leave it blank.', 'syzenlabs-order-return-for-woocommerce' ) );
			return;
		}
		if ( '' === $value ) {
			$order->delete_meta_data( '_syzerma_delivered_at' );
		} else {
			$order->update_meta_data( '_syzerma_delivered_at', $date->getTimestamp() ); }
		$order->save();
	}
}
