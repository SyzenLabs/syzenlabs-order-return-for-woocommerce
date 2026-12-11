<?php
/** Returns navigation within the WooCommerce admin menu. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Menu {
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ), 99 );
		add_filter( 'plugin_action_links_' . plugin_basename( SYZERMA_FILE ), array( $this, 'actionLinks' ) );
	}
	public function actionLinks( array $links ): array {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return $links;
		}
		return array_merge(
			array( 'manage_returns' => '<a href="' . esc_url( admin_url( 'admin.php?page=syzerma-returns' ) ) . '">' . esc_html__( 'Manage Returns', 'syzenlabs-order-return-for-woocommerce' ) . '</a>' ),
			$links
		);
	}
	public function menu(): void {
		global $submenu;
		$position = null;
		foreach ( array_values( $submenu['woocommerce'] ?? array() ) as $index => $item ) {
			if ( in_array( $item[2], array( 'edit.php?post_type=shop_order', 'wc-orders' ), true ) ) {
				$position = $index + 1;
				break;
			}
		}
		add_submenu_page( 'woocommerce', __( 'Returns', 'syzenlabs-order-return-for-woocommerce' ), __( 'Returns', 'syzenlabs-order-return-for-woocommerce' ), 'manage_woocommerce', 'syzerma-returns', array( $this, 'render' ), $position );
	}
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		echo '<div class="wrap syzerma">';
		$notice = get_transient( 'syzerma_admin_notice_' . get_current_user_id() );
		delete_transient( 'syzerma_admin_notice_' . get_current_user_id() );
		if ( $notice ) {
			echo '<div class="notice notice-info" role="status"><p>' . nl2br( esc_html( $notice ) ) . '</p></div>'; }
		App::render();
			echo '</div>';
	}
}
