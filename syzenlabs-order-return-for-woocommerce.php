<?php
/**
 * Plugin Name: Syzenlabs Order Return for WooCommerce
 * Description: Self-hosted customer returns, private evidence, merchant review and native WooCommerce refunds.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 11.2.1
 * Author: Syzenlabs
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: syzenlabs-order-return-for-woocommerce
 * Domain Path: /languages
 *
 * @package Syzerma
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
define( 'SYZERMA_VERSION', '1.0.0' );
define( 'SYZERMA_FILE', __FILE__ );
define( 'SYZERMA_DIR', __DIR__ . '/' );
require_once __DIR__ . '/autoload.php';
register_activation_hook( __FILE__, array( 'Syzerma\\Installer', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Syzerma\\Installer', 'deactivate' ) );
add_action( 'plugins_loaded', array( Syzerma\Plugin::instance(), 'boot' ), 20 );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
