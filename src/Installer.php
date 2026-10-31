<?php
/** Safe lifecycle entry points. @package Syzerma */
namespace Syzerma;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Schema inspection requires uncached database metadata.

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
		\Syzerma\Storage\ReturnRepository::register();
		if ( '2' === get_option( 'syzerma_schema_version' ) && self::ready() ) {
			return; }
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$collate = $wpdb->get_charset_collate();
		$prefix  = $wpdb->prefix;
		$schemas = array(
			"CREATE TABLE {$prefix}syzerma_items (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                return_id bigint unsigned NOT NULL,
                order_id bigint unsigned NOT NULL,
                order_item_id bigint unsigned NOT NULL,
                product_id bigint unsigned NOT NULL DEFAULT 0,
                variation_id bigint unsigned NOT NULL DEFAULT 0,
                quantity decimal(18,6) NOT NULL,
                name varchar(255) NOT NULL,
                sku varchar(100) NOT NULL DEFAULT '',
                quoted_total decimal(26,8) NOT NULL DEFAULT 0,
                refunded_total decimal(26,8) NOT NULL DEFAULT 0,
                tax_map longtext NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY return_item (return_id,order_item_id),
                KEY order_item (order_id,order_item_id),
                KEY return_id (return_id)
            ) ENGINE=InnoDB {$collate};",
			"CREATE TABLE {$prefix}syzerma_log (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                return_id bigint unsigned NOT NULL,
                event_key varchar(191) NOT NULL,
                event_type varchar(40) NOT NULL,
                from_status varchar(20) NOT NULL DEFAULT '',
                to_status varchar(20) NOT NULL DEFAULT '',
                actor_type varchar(20) NOT NULL,
                actor_id bigint unsigned NOT NULL DEFAULT 0,
                visibility varchar(20) NOT NULL,
                note text NOT NULL,
                payload longtext NOT NULL,
                created_at datetime NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY event_key (event_key),
                KEY return_event (return_id,id)
            ) ENGINE=InnoDB {$collate};",
			"CREATE TABLE {$prefix}syzerma_operations (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                order_id bigint unsigned NOT NULL,
                return_id bigint unsigned NULL,
                idempotency_key varchar(128) NOT NULL,
                kind varchar(30) NOT NULL,
                state varchar(20) NOT NULL,
                active_order_key varchar(40) NULL,
                fingerprint char(64) NOT NULL,
                wc_refund_id bigint unsigned NULL,
                result longtext NOT NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY  (id),
                UNIQUE KEY command_key (idempotency_key),
                UNIQUE KEY active_order (active_order_key),
                KEY return_operation (return_id,id),
                KEY state_updated (state,updated_at),
                KEY wc_refund_id (wc_refund_id)
            ) ENGINE=InnoDB {$collate};",
		);
		$failed  = false;
		foreach ( $schemas as $sql ) {
			dbDelta( $sql );
			if ( $wpdb->last_error ) {
				$failed = true; }
		}
		if ( $failed || ! self::enginesReady() ) {
			update_option( 'syzerma_schema_error', 'transactional_storage' );
			return;
		}
		// Validate required unique indexes, not only table existence.
		foreach ( array(
			'items'      => 'return_item',
			'log'        => 'event_key',
			'operations' => 'active_order',
		) as $table => $index ) {
			$indexes = $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i', $prefix . 'syzerma_' . $table ), ARRAY_A );
			if ( ! in_array( $index, array_column( $indexes, 'Key_name' ), true ) ) {
				update_option( 'syzerma_schema_error', 'indexes' );
				return; }
		}
		delete_option( 'syzerma_schema_error' );
		add_option( 'syzerma_settings', array() );
		update_option( 'syzerma_schema_version', '2' );
	}
	public static function enginesReady(): bool {
		global $wpdb;
		foreach ( array( $wpdb->posts, $wpdb->postmeta, $wpdb->options, $wpdb->prefix . 'syzerma_items', $wpdb->prefix . 'syzerma_log', $wpdb->prefix . 'syzerma_operations' ) as $table ) {
			$engine = $wpdb->get_var( $wpdb->prepare( 'SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table ) );
			if ( 'InnoDB' !== $engine ) {
				return false; }
		}
		return true;
	}
	public static function ready(): bool {
		return '2' === get_option( 'syzerma_schema_version' ) && ! get_option( 'syzerma_schema_error' ) && self::enginesReady();
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'syzerma_retention' );
		global $wp_rewrite;
		$wp_rewrite->endpoints = array_values(
			array_filter(
				$wp_rewrite->endpoints,
				static function ( $endpoint ) {
					return 'returns' !== $endpoint[1];
				}
			)
		);
		flush_rewrite_rules();
	}
}
