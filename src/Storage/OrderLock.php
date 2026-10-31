<?php
/** Connection-scoped order mutex, paired with durable operation claims. @package Syzerma */
namespace Syzerma\Storage;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This storage boundary needs current transactional data; cached financial/lock state is unsafe.

use Syzerma\Domain\LockHandle;
final class OrderLock {
	private $db;
	public function __construct( $db = null ) {
		$this->db = $db ? $db : $GLOBALS['wpdb']; }
	/** @return LockHandle|\WP_Error */
	public function acquire( int $order_id ) {
		if ( $order_id < 1 ) {
			return new \WP_Error( 'order', __( 'Invalid order.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$name = 'syzerma_' . substr( hash( 'sha256', DB_NAME . $this->db->prefix . $order_id ), 0, 48 );
		if ( '1' !== (string) $this->db->get_var( $this->db->prepare( 'SELECT GET_LOCK(%s, 0)', $name ) ) ) {
			return new \WP_Error( 'busy', __( 'Another operation is processing this order. Refresh before trying again.', 'syzenlabs-order-return-for-woocommerce' ) );
		}
		return new LockHandle(
			array(
				'name'     => $name,
				'order_id' => $order_id,
			)
		);
	}
	public function release( LockHandle $lock ): void {
		$this->db->get_var( $this->db->prepare( 'SELECT RELEASE_LOCK(%s)', $lock->get( 'name' ) ) ); }
}
