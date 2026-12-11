<?php
/** React mount shared by the legacy menu entry points. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class App {
	public static function available(): bool {
		return file_exists( SYZERMA_DIR . 'assets/build/admin.js' ) && file_exists( SYZERMA_DIR . 'assets/build/admin.css' ) && file_exists( SYZERMA_DIR . 'assets/build/admin.asset.php' );
	}

	public static function render(): void {
		if ( ! self::available() ) {
			echo '<div class="notice notice-error" role="alert"><p><strong>' . esc_html__( 'Returns workspace unavailable', 'syzenlabs-order-return-for-woocommerce' ) . '</strong></p><p>' . esc_html__( 'The plugin is missing required workspace files. Reinstall a complete copy of the plugin or contact your site administrator.', 'syzenlabs-order-return-for-woocommerce' ) . '</p></div>';
			return;
		}
		echo '<div id="syzerma-admin"><div class="syzerma-boot" role="status"><span></span>' . esc_html__( 'Opening your returns workspace…', 'syzenlabs-order-return-for-woocommerce' ) . '</div></div><noscript><p>' . esc_html__( 'Enable JavaScript to use the returns workspace.', 'syzenlabs-order-return-for-woocommerce' ) . '</p></noscript>';
	}
}
