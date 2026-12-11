<?php
/** Compatibility entry point for existing settings links. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class SettingsPage {
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}
	public function menu(): void {
		// An empty parent registers the existing settings URL without visible navigation.
		add_submenu_page( '', __( 'Returns settings', 'syzenlabs-order-return-for-woocommerce' ), __( 'Returns settings', 'syzenlabs-order-return-for-woocommerce' ), 'manage_woocommerce', 'syzerma-settings', array( $this, 'render' ) );
	}
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$notice = get_transient( 'syzerma_settings_notice_' . get_current_user_id() );
		delete_transient( 'syzerma_settings_notice_' . get_current_user_id() );
		if ( $notice ) {
			echo '<div class="notice notice-info" role="status"><p>' . esc_html( $notice ) . '</p></div>';
		}
		App::render();
	}
}
