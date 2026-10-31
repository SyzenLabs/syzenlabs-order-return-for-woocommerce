<?php
/** PHP-rendered merchant settings. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Settings\Settings;
final class SettingsPage {
	public function hooks(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_syzerma_settings', array( $this, 'save' ) );
	}
	public function menu(): void {
		add_submenu_page( 'syzerma-returns', __( 'Returns settings', 'syzenlabs-order-return-for-woocommerce' ), __( 'Returns settings', 'syzenlabs-order-return-for-woocommerce' ), 'manage_woocommerce', 'syzerma-settings', array( $this, 'render' ) ); }
	public function save(): void {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You cannot change return settings.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		check_admin_referer( 'syzerma_settings', 'syzerma_settings_nonce' );
		$input             = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Settings::save validates the entire allowlisted shape before persistence.
		$input['statuses'] = $input['statuses'] ?? array();
		$result            = ( new Settings() )->save( $input );
		set_transient( 'syzerma_settings_notice_' . get_current_user_id(), is_wp_error( $result ) ? $result->get_error_message() : __( 'Settings saved.', 'syzenlabs-order-return-for-woocommerce' ), 120 );
		wp_safe_redirect( admin_url( 'admin.php?page=syzerma-settings' ) );
		exit;
	}
	public function render(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ), '', array( 'response' => 403 ) ); }
		$settings = ( new Settings() )->get();
		$notice   = get_transient( 'syzerma_settings_notice_' . get_current_user_id() );
		delete_transient( 'syzerma_settings_notice_' . get_current_user_id() );
		require SYZERMA_DIR . 'templates/admin/settings.php';
	}
}
