<?php
/** Transaction and mutation availability boundary. @package Syzerma */
namespace Syzerma\Storage;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This storage boundary needs current transactional data; cached financial/lock state is unsafe.

use Syzerma\Installer;

final class Database {
	private static $depth   = 0;
	private static $touched = array();
	public static function transaction( callable $work ) {
		global $wpdb;
		if ( ! Installer::ready() ) {
			return new \WP_Error( 'schema', __( 'Returns storage is unavailable. Ask the store administrator to review the setup notice.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$outer = 0 === self::$depth;
		if ( $outer && false === $wpdb->query( 'START TRANSACTION' ) ) {
			return new \WP_Error( 'storage', __( 'Could not start a safe transaction.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		++self::$depth;
		try {
			$result = $work();
			if ( is_wp_error( $result ) ) {
				throw new \RuntimeException( $result->get_error_code() ); }
			if ( $outer && false === $wpdb->query( 'COMMIT' ) ) {
				throw new \RuntimeException( 'commit' ); }
			return $result;
		} catch ( \Throwable $error ) {
			if ( $outer ) {
				$wpdb->query( 'ROLLBACK' ); }
			if ( ! $outer ) {
				throw $error; }
			return new \WP_Error( 'storage', __( 'The return could not be saved. No local changes were committed.', 'syzenlabs-order-return-for-woocommerce' ) );
		} finally {
			--self::$depth;
			if ( $outer ) {
				foreach ( self::$touched as $id ) {
					clean_post_cache( $id );
					wp_cache_delete( $id, 'post_meta' ); }
				self::$touched = array();
			}
		}
	}
	public static function touch( int $id ): void {
		self::$touched[] = $id; }
	public static function check( $result ): void {
		if ( false === $result || is_wp_error( $result ) ) {
			throw new \RuntimeException( 'storage_write' ); }
	}
}
