<?php
/** Stable translated business labels. @package Syzerma */
namespace Syzerma\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Labels {
	public static function statuses(): array {
		return array(
			'pending'   => __( 'Pending', 'syzenlabs-order-return-for-woocommerce' ),
			'approved'  => __( 'Approved', 'syzenlabs-order-return-for-woocommerce' ),
			'rejected'  => __( 'Rejected', 'syzenlabs-order-return-for-woocommerce' ),
			'received'  => __( 'Received', 'syzenlabs-order-return-for-woocommerce' ),
			'refunded'  => __( 'Refunded', 'syzenlabs-order-return-for-woocommerce' ),
			'completed' => __( 'Completed', 'syzenlabs-order-return-for-woocommerce' ),
		);
	}
	public static function status( string $status ): string {
		return self::statuses()[ $status ] ?? $status; }
	public static function date( int $timestamp ): string {
		return wp_date( get_option( 'date_format' ) . ' H:i', $timestamp ); }
	public static function money( $amount, string $currency ): string {
		return wc_price( $amount, array( 'currency' => $currency ) ); }
}
