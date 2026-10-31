<?php
/** Top-level native WordPress Returns navigation. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Menu {
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 5 ); }
	public function menu(): void {
		add_menu_page( __( 'Returns', 'syzenlabs-order-return-for-woocommerce' ), __( 'Returns', 'syzenlabs-order-return-for-woocommerce' ), 'manage_woocommerce', 'syzerma-returns', array( $this, 'render' ), 'dashicons-undo', 56 );
		foreach ( array(
			''          => __( 'All returns', 'syzenlabs-order-return-for-woocommerce' ),
			'pending'   => __( 'Pending', 'syzenlabs-order-return-for-woocommerce' ),
			'approved'  => __( 'Approved', 'syzenlabs-order-return-for-woocommerce' ),
			'completed' => __( 'Completed', 'syzenlabs-order-return-for-woocommerce' ),
		) as $status => $label ) {
			add_submenu_page( 'syzerma-returns', $label, $label, 'manage_woocommerce', 'syzerma-returns' . ( $status ? '&status=' . $status : '' ), array( $this, 'render' ) );
		}
	}
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$id = isset( $_GET['return'] ) ? absint( wp_unslash( $_GET['return'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Staff read-only detail selection.
		echo '<div class="wrap syzerma">';
		$notice = get_transient( 'syzerma_admin_notice_' . get_current_user_id() );
		delete_transient( 'syzerma_admin_notice_' . get_current_user_id() );
		if ( $notice ) {
			echo '<div class="notice notice-info" role="status"><p>' . nl2br( esc_html( $notice ) ) . '</p></div>'; }
		if ( $id ) {
			( new Detail() )->render( $id ); } else {
				$queue = new Queue();
					$queue->prepare_items();
					require SYZERMA_DIR . 'templates/admin/queue.php';
			}
			echo '</div>';
	}
}
