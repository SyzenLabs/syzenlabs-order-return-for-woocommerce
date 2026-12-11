<?php
/** Screen-scoped styles and progressive enhancements. @package Syzerma */
namespace Syzerma\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Assets {
	public function hooks(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin' ) ); }
	public function frontend(): void {
		if ( is_account_page() && is_wc_endpoint_url( 'returns' ) ) {
			$this->enqueue( 'frontend' ); } }
	public function admin( string $hook ): void {
		if ( false !== strpos( $hook, 'syzerma' ) ) {
			if ( \Syzerma\Admin\App::available() ) {
				$asset = require SYZERMA_DIR . 'assets/build/admin.asset.php';
				wp_enqueue_style( 'syzerma-react-admin', plugins_url( 'assets/build/admin.css', SYZERMA_FILE ), array(), (string) filemtime( SYZERMA_DIR . 'assets/build/admin.css' ) );
				wp_style_add_data( 'syzerma-react-admin', 'rtl', 'replace' );
				wp_enqueue_script( 'syzerma-react-admin', plugins_url( 'assets/build/admin.js', SYZERMA_FILE ), $asset['dependencies'], $asset['version'], true );
				wp_localize_script(
					'syzerma-react-admin',
					'syzermaAdmin',
					array(
						'restUrl' => esc_url_raw( rest_url( 'syzerma/v1/admin/' ) ),
						'nonce'   => wp_create_nonce( 'wp_rest' ),
						'version' => SYZERMA_VERSION,
					)
				);
				wp_set_script_translations( 'syzerma-react-admin', 'syzenlabs-order-return-for-woocommerce', SYZERMA_DIR . 'languages' );
				return;
			}
		} }
	private function enqueue( string $context ): void {
		wp_enqueue_style( 'syzerma-' . $context, plugins_url( 'assets/css/' . $context . '.css', SYZERMA_FILE ), array(), SYZERMA_VERSION );
		wp_enqueue_script( 'syzerma-shared', plugins_url( 'assets/js/shared.js', SYZERMA_FILE ), array(), SYZERMA_VERSION, true );
		wp_enqueue_script( 'syzerma-' . $context, plugins_url( 'assets/js/' . $context . '.js', SYZERMA_FILE ), array( 'syzerma-shared' ), SYZERMA_VERSION, true );
		wp_localize_script(
			'syzerma-shared',
			'syzermaText',
			array(
				'close'    => __( 'Close', 'syzenlabs-order-return-for-woocommerce' ),
				'previous' => __( 'Previous', 'syzenlabs-order-return-for-woocommerce' ),
				'next'     => __( 'Next', 'syzenlabs-order-return-for-woocommerce' ),
				'remove'   => __( 'Remove photo', 'syzenlabs-order-return-for-woocommerce' ),
				'loading'  => __( 'Loading photo…', 'syzenlabs-order-return-for-woocommerce' ),
				'failed'   => __( 'The photo could not be loaded.', 'syzenlabs-order-return-for-woocommerce' ),
				'position' => __( 'Photo', 'syzenlabs-order-return-for-woocommerce' ),
				'confirm'  => __( 'Confirm this action?', 'syzenlabs-order-return-for-woocommerce' ),
			)
		);
	}
}
