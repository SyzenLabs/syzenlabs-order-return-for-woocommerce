<?php
/** Request-level reasons with stable identifiers. @package Syzerma */
namespace Syzerma\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Reasons {
	public static function defaults(): array {
		return array(
			'wrong-size'    => __( 'Wrong size', 'syzenlabs-order-return-for-woocommerce' ),
			'damaged'       => __( 'Damaged/defective', 'syzenlabs-order-return-for-woocommerce' ),
			'not-described' => __( 'Not as described', 'syzenlabs-order-return-for-woocommerce' ),
			'changed-mind'  => __( 'Changed my mind', 'syzenlabs-order-return-for-woocommerce' ),
			'wrong-item'    => __( 'Received wrong item', 'syzenlabs-order-return-for-woocommerce' ),
			'other'         => __( 'Other', 'syzenlabs-order-return-for-woocommerce' ),
		);
	}
	public static function fromText( string $text, array $existing ): array {
		$result = array();
		foreach ( preg_split( '/\r?\n/', $text ) as $label ) {
			$label = trim( sanitize_text_field( $label ) );
			if ( '' === $label ) {
				continue; }
			$id = array_search( $label, $existing, true );
			$id = false === $id ? sanitize_title( $label ) : $id;
			if ( '' === $id ) {
				$id = 'reason-' . substr( hash( 'sha256', $label ), 0, 12 ); }
			$result[ $id ] = $label;
		}
		return $result;
	}
}
