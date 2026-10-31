<?php
/** Validated settings, with additive upgrade defaults. @package Syzerma */
namespace Syzerma\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Settings {
	public static function allowedHtml(): array {
		return array(
			'p'      => array(),
			'br'     => array(),
			'strong' => array(),
			'em'     => array(),
			'ul'     => array(),
			'ol'     => array(),
			'li'     => array(),
			'a'      => array(
				'href'  => true,
				'title' => true,
			),
		); }
	public function get(): array {
		return array_merge(
			array(
				'days'           => 30,
				'basis'          => 'created',
				'statuses'       => array( 'completed' ),
				'reasons'        => Reasons::defaults(),
				'instructions'   => '',
				'address'        => '',
				'uploads'        => true,
				'retention_days' => 180,
				'delete_data'    => false,
			),
			(array) get_option( 'syzerma_settings', array() )
		);
	}
	/** @return array|\WP_Error */
	public function save( array $input ) {
		$settings = $this->get();
		foreach ( array(
			'days'           => array( 1, 365 ),
			'retention_days' => array( 0, 3650 ),
		) as $field => $range ) {
			if ( isset( $input[ $field ] ) ) {
				$value = $input[ $field ];
				if ( ( ! is_int( $value ) && ! is_string( $value ) ) || ! ctype_digit( (string) $value ) || (int) $value < $range[0] || (int) $value > $range[1] ) {
					return new \WP_Error( $field, __( 'Enter a whole number within the allowed range.', 'syzenlabs-order-return-for-woocommerce' ) ); }
				$settings[ $field ] = (int) $value;
			}
		}
		if ( isset( $input['basis'] ) ) {
			if ( ! in_array( $input['basis'], array( 'created', 'delivered' ), true ) ) {
				return new \WP_Error( 'basis', __( 'Select order date or recorded delivery date.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$settings['basis'] = $input['basis'];
		}
		if ( isset( $input['statuses'] ) ) {
			if ( ! is_array( $input['statuses'] ) || ! $input['statuses'] || array_diff( $input['statuses'], array( 'processing', 'completed' ) ) ) {
				return new \WP_Error( 'statuses', __( 'Select Processing and/or Completed.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$settings['statuses'] = array_values( array_unique( $input['statuses'] ) );
		}
		if ( isset( $input['reasons_text'] ) && is_string( $input['reasons_text'] ) ) {
			$input['reasons'] = Reasons::fromText( $input['reasons_text'], $settings['reasons'] ); }
		if ( isset( $input['reasons'] ) ) {
			if ( ! is_array( $input['reasons'] ) || ! $input['reasons'] || count( $input['reasons'] ) > 30 ) {
				return new \WP_Error( 'reasons', __( 'Provide between one and thirty return reasons.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$reasons = array();
			foreach ( $input['reasons'] as $id => $label ) {
				if ( ! is_string( $label ) || '' === trim( $label ) || strlen( $label ) > 200 || sanitize_key( $id ) !== (string) $id ) {
					return new \WP_Error( 'reasons', __( 'Each reason needs a valid identifier and a label up to 200 characters.', 'syzenlabs-order-return-for-woocommerce' ) ); }
				$reasons[ $id ] = sanitize_text_field( $label );
			}
			$settings['reasons'] = $reasons;
		}
		foreach ( array(
			'instructions' => 10000,
			'address'      => 1500,
		) as $field => $limit ) {
			if ( isset( $input[ $field ] ) ) {
				if ( ! is_string( $input[ $field ] ) || strlen( $input[ $field ] ) > $limit ) {
					return new \WP_Error( $field, __( 'This text is too long.', 'syzenlabs-order-return-for-woocommerce' ) ); }
				$settings[ $field ] = 'instructions' === $field ? wp_kses( $input[ $field ], self::allowedHtml() ) : sanitize_textarea_field( $input[ $field ] );
			}
		}
		foreach ( array( 'uploads', 'delete_data' ) as $field ) {
			if ( isset( $input[ $field ] ) ) {
					$settings[ $field ] = in_array( $input[ $field ], array( true, 1, '1', 'yes' ), true ); }
		}
		update_option( 'syzerma_settings', $settings, false );
		return $settings;
	}
}
