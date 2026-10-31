<?php
/** Opt-in deletion limited to plugin-owned records and verified private files. @package Syzerma */
namespace Syzerma\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Uninstaller {
	public static function run(): void {
		$settings = ( new \Syzerma\Settings\Settings() )->get();
		if ( ! $settings['delete_data'] ) {
			return; }
		\Syzerma\Storage\ReturnRepository::register();
		$storage = new \Syzerma\Photos\PhotoStorage();
		global $wpdb;
	 // phpcs:disable WordPress.DB.DirectDatabaseQuery -- Uninstall cleans only this plugin's explicitly named tables/records.
		$photos = $wpdb->get_col( $wpdb->prepare( "SELECT m.meta_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type=%s AND m.meta_key=%s", 'syzerma_return', '_syzerma_photo' ) );
		if ( $photos && ! $storage->available() ) {
			return; } // Preserve mappings if safe physical deletion cannot be verified.
		foreach ( $photos as $id ) {
			$storage->delete( (int) $id );
			if ( get_metadata_by_mid( 'post', (int) $id ) ) {
					return; }
		}
		if ( ! $storage->purgeGeneratedFiles() ) {
			return; }
		do {
			// Private prefixed statuses are internal, so query all explicit business statuses instead of core's "any".
			$ids = get_posts(
				array(
					'post_type'   => 'syzerma_return',
					'post_status' => array_map(
						static function ( $status ) {
							return 'syzerma_' . $status;
						},
						\Syzerma\Storage\ReturnRepository::statuses()
					),
					'numberposts' => 100,
					'fields'      => 'ids',
				)
			);
			foreach ( $ids as $id ) {
				if ( ! wp_delete_post( $id, true ) ) {
					return; }
			}
			$batch_count = count( $ids );
		} while ( 100 === $batch_count );
		foreach ( array( 'items', 'log', 'operations' ) as $table ) {
			$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'syzerma_' . $table ) ); }
		foreach ( array( 'syzerma_settings', 'syzerma_schema_version', 'syzerma_schema_error', 'syzerma_policy_page_id', 'syzerma_retention_cursor' ) as $option ) {
			delete_option( $option ); }
		// Merchant policy pages remain independent content, even when originally generated here.
		$prefixes = array( 'syzerma_orphan_cursor_', 'woocommerce_syzerma_', '_transient_syzerma_', '_transient_timeout_syzerma_' );
		foreach ( $prefixes as $prefix ) {
			$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
			foreach ( $names as $name ) {
				delete_option( $name ); }
		}
		wp_clear_scheduled_hook( 'syzerma_retention' );
	}
}
