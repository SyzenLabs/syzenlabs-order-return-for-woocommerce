<?php
/** Versioned WooCommerce theme override integration. @package Syzerma */
namespace Syzerma\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Template {
	public static function render( string $name, array $data ): void {
		wc_get_template( $name, $data, 'woocommerce/syzenlabs-order-return/', SYZERMA_DIR . 'templates/' ); }
}
