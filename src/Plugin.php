<?php
/** Plugin lifecycle. @package Syzerma */
namespace Syzerma;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Plugin {
	private static $instance;
	private $booted = false;
	public static function instance(): self {
		if ( ! self::$instance ) {
			self::$instance = new self(); }
		return self::$instance;
	}
	public static function compatible( string $wc, string $wp, string $php ): bool {
		return (bool) preg_match( '/^\d+\.\d+/', $wc ) && version_compare( $wc, '8.0', '>=' ) && version_compare( $wp, '6.5', '>=' ) && version_compare( $php, '7.4', '>=' );
	}
	public function boot(): void {
		if ( $this->booted ) {
			return; }
		if ( ! class_exists( 'WooCommerce' ) || ! self::compatible( defined( 'WC_VERSION' ) ? WC_VERSION : '', get_bloginfo( 'version' ), PHP_VERSION ) ) {
			add_action( 'admin_notices', array( $this, 'dependencyNotice' ) );
			return;
		}
		$this->booted = true;
		add_action( 'admin_notices', array( $this, 'storageNotice' ) );
		( new \Syzerma\Privacy\Privacy() )->hooks();
		( new \Syzerma\Settings\PolicyGenerator() )->hooks();
		( new \Syzerma\Notifications\Notifications() )->hooks();
		( new \Syzerma\Admin\RefundPanel() )->hooks();
		( new \Syzerma\Refunds\Reconciler() )->hooks();
		( new \Syzerma\Admin\Menu() )->hooks();
		( new \Syzerma\Admin\Actions() )->hooks();
		( new \Syzerma\Admin\Rest() )->hooks();
		( new \Syzerma\Support\Assets() )->hooks();
		( new \Syzerma\Frontend\AccountEndpoint() )->hooks();
		( new \Syzerma\Frontend\OrderAction() )->hooks();
		( new \Syzerma\Frontend\Actions() )->hooks();
		( new \Syzerma\Photos\PhotoStorage() )->hooks();
		( new \Syzerma\Admin\SettingsPage() )->hooks();
		( new \Syzerma\Admin\ProductEligibility() )->hooks();
		( new \Syzerma\Admin\OrderPanel() )->hooks();
		add_action( 'init', array( $this, 'init' ) );
	}
	public function init(): void {
		// WordPress 4.6+ loads directory translations just in time; defer all translated work to init.
		Installer::upgrade();
	}
	public function storageNotice(): void {
		if ( current_user_can( 'manage_woocommerce' ) && get_option( 'syzerma_schema_error' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Syzenlabs Order Return storage setup failed. Return and refund changes are disabled. Ask your administrator to check database permissions, InnoDB tables and the database error log, then reload to retry setup.', 'syzenlabs-order-return-for-woocommerce' ) . '</p></div>';
		}
	}
	public function dependencyNotice(): void {
		if ( current_user_can( 'activate_plugins' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Syzenlabs Order Return requires WordPress 6.5+, WooCommerce 8.0+ and PHP 7.4+.', 'syzenlabs-order-return-for-woocommerce' ) . '</p></div>';
		}
	}
}
