<?php
/** Native bounded staff queue. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Queue consumes read-only GET filters; page() checks manage_woocommerce.

use Syzerma\Storage\ReturnRepository;
use Syzerma\Domain\ReturnQuery;
use Syzerma\Support\Labels;
if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php'; }
final class Queue extends \WP_List_Table {
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'return',
				'plural'   => 'returns',
				'ajax'     => false,
			)
		); }
	/** @return \Syzerma\Domain\ReturnPage|\WP_Error */
	public function page( array $filters ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new \WP_Error( 'permission', __( 'Permission denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return ( new ReturnRepository() )->query( new ReturnQuery( $filters ) );
	}
	public function get_columns() {
		return array(
			'cb'       => '<input type="checkbox">',
			'rma'      => __( 'Return / order', 'syzenlabs-order-return-for-woocommerce' ),
			'customer' => __( 'Customer', 'syzenlabs-order-return-for-woocommerce' ),
			'items'    => __( 'Requested products', 'syzenlabs-order-return-for-woocommerce' ),
			'status'   => __( 'Status', 'syzenlabs-order-return-for-woocommerce' ),
			'created'  => __( 'Submitted', 'syzenlabs-order-return-for-woocommerce' ),
		); }
	protected function get_sortable_columns() {
		return array(
			'rma'     => array( 'ID', true ),
			'created' => array( 'date', true ),
		); }
	public function prepare_items() {
		$filters = array( 'page' => $this->get_pagenum() );
		foreach ( array( 'status', 'order_id', 'customer_id', 'search', 'orderby', 'order' ) as $key ) {
			if ( isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ) {
					$filters[ $key ] = sanitize_text_field( wp_unslash( $_GET[ $key ] ) ); }
		} // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only staff filters; page() enforces capability and repository validates query enums.
		$page                  = $this->page( $filters );
		$this->items           = is_wp_error( $page ) ? array() : $page->getItems();
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns(), 'rma' );
		$this->set_pagination_args(
			array(
				'total_items' => is_wp_error( $page ) ? 0 : $page->getTotal(),
				'per_page'    => 20,
			)
		);
	}
	protected function column_cb( $item ) {
		return '<label class="screen-reader-text" for="syzerma-select-' . esc_attr( $item->getId() ) . '">' . esc_html( $item->getDisplayId() ) . '</label><input id="syzerma-select-' . esc_attr( $item->getId() ) . '" type="checkbox" name="returns[]" value="' . esc_attr( $item->getId() ) . '"><input type="hidden" name="versions[' . esc_attr( $item->getId() ) . ']" value="' . esc_attr( $item->getVersion() ) . '">'; }
	protected function column_rma( $item ) {
		return '<strong><a href="' . esc_url( admin_url( 'admin.php?page=syzerma-returns&return=' . $item->getId() ) ) . '">' . esc_html( $item->getDisplayId() ) . '</a></strong><br>' . esc_html__( 'Order', 'syzenlabs-order-return-for-woocommerce' ) . ' #' . esc_html( $item->getOrderId() ); }
	public function column_default( $item, $column_name ) {
		if ( 'customer' === $column_name ) {
			return esc_html( $item->get( 'customer_name' ) ) . '<br><span class="syzerma-muted">' . esc_html( $item->get( 'customer_email' ) ) . '</span>'; }
		if ( 'items' === $column_name ) {
			$lines = array();
			foreach ( $item->getItems() as $line ) {
					$lines[] = esc_html( wc_format_decimal( $line['quantity'], false, true ) . ' × ' . $line['name'] );
			} return implode( '<br>', $lines ) . '<br><em>' . esc_html( $item->get( 'reason_label' ) ) . '</em>'; }
		if ( 'status' === $column_name ) {
			return '<span class="syzerma-badge syzerma-status-' . esc_attr( $item->getStatus() ) . '">' . esc_html( Labels::status( $item->getStatus() ) ) . '</span>'; }
		if ( 'created' === $column_name ) {
			return esc_html( Labels::date( (int) $item->get( 'created_at' ) ) ); }
		return '';
	}
	public function no_items() {
		esc_html_e( 'No returns match these filters.', 'syzenlabs-order-return-for-woocommerce' ); }
}
