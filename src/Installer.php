<?php
/** Safe lifecycle entry points. @package Syzerma */
namespace Syzerma;

final class Installer {
	public static function activate(): void {
		if ( is_multisite() && isset( $_GET['networkwide'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- activation is authorized by WordPress.
			wp_die( esc_html__( 'Network activation is not supported. Activate on an individual site.', 'syzenlabs-order-return-for-woocommerce' ) );
		}
		self::upgrade();
		add_rewrite_endpoint( 'returns', EP_ROOT | EP_PAGES );
		flush_rewrite_rules();
	}
	public static function upgrade(): void {
		// Versioned schema migrations are added by the persistence deliverable.
	}
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'syzerma_retention' );
		flush_rewrite_rules();
	}
}
