<?php
/** Currency minor-unit arithmetic with exact proportional rounding. @package Syzerma */
namespace Syzerma\Refunds;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Money {
	public static function decimals( string $currency ): int {
		if ( in_array( $currency, array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' ), true ) ) {
			return 0; }
		if ( in_array( $currency, array( 'BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND' ), true ) ) {
			return 3; }
		return min( 8, max( 0, (int) apply_filters( 'syzerma_currency_decimals', wc_get_price_decimals(), $currency ) ) );
	}
	public static function units( $amount, int $decimals, bool $strict = false ): int {
		if ( ! is_scalar( $amount ) || ! preg_match( '/^\d+(?:\.\d{1,8})?$/D', (string) $amount ) ) {
			throw new \InvalidArgumentException( 'amount' ); }
		$parts    = explode( '.', (string) $amount, 2 );
		$fraction = $parts[1] ?? '';
		if ( $strict && strlen( rtrim( $fraction, '0' ) ) > $decimals ) {
			throw new \InvalidArgumentException( 'precision' ); }
		$digits = ltrim( $parts[0] . substr( str_pad( $fraction, $decimals, '0' ), 0, $decimals ), '0' );
		$digits = '' === $digits ? '0' : $digits;
		if ( self::compare( $digits, (string) PHP_INT_MAX ) >= 0 ) {
			throw new \InvalidArgumentException( 'amount_range' ); }
		$units = (int) $digits;
		if ( isset( $fraction[ $decimals ] ) && (int) $fraction[ $decimals ] >= 5 ) {
			++$units; }
		return $units;
	}
	public static function format( int $units, int $decimals ): string {
		$digits = str_pad( (string) $units, $decimals + 1, '0', STR_PAD_LEFT );
		return $decimals ? substr( $digits, 0, -$decimals ) . '.' . substr( $digits, -$decimals ) : $digits;
	}
	private static function compare( string $a, string $b ): int {
		$a = ltrim( $a, '0' );
		$b = ltrim( $b, '0' );
		return strlen( $a ) === strlen( $b ) ? strcmp( $a, $b ) : ( strlen( $a ) < strlen( $b ) ? -1 : 1 );
	}
	private static function subtract( string $a, string $b ): string {
		$carry  = 0;
		$result = '';
		$b      = str_pad( $b, strlen( $a ), '0', STR_PAD_LEFT );
		for ( $i = strlen( $a ) - 1; $i >= 0; --$i ) {
			$n      = (int) $a[ $i ] - (int) $b[ $i ] - $carry;
			$carry  = $n < 0 ? 1 : 0;
			$result = (string) ( $n < 0 ? $n + 10 : $n ) . $result; }
		$result = ltrim( $result, '0' );
		return '' === $result ? '0' : $result;
	}
	private static function multiply( string $a, string $b ): string {
		$digits = array_fill( 0, strlen( $a ) + strlen( $b ), 0 );
		for ( $i = strlen( $a ) - 1; $i >= 0; --$i ) {
			for ( $j = strlen( $b ) - 1; $j >= 0; --$j ) {
					$digits[ $i + $j + 1 ] += (int) $a[ $i ] * (int) $b[ $j ]; }
		}
		for ( $i = count( $digits ) - 1; $i > 0; --$i ) {
			$digits[ $i - 1 ] += intdiv( $digits[ $i ], 10 );
			$digits[ $i ]     %= 10; }
		$result = ltrim( implode( '', $digits ), '0' );
		return '' === $result ? '0' : $result;
	}
	public static function proportion( int $tax, int $amount, int $basis ): int {
		if ( ! $basis || ! $amount || ! $tax ) {
			return 0; }
		$product     = self::multiply( (string) $tax, (string) $amount );
		$remainder   = '0';
		$quotient    = '';
		$denominator = (string) $basis;
		foreach ( str_split( $product ) as $digit ) {
			$remainder = ltrim( $remainder . $digit, '0' );
			$remainder = '' === $remainder ? '0' : $remainder;
			$q         = 0;
			while ( self::compare( $remainder, $denominator ) >= 0 ) {
				$remainder = self::subtract( $remainder, $denominator );
				++$q; }
			$quotient .= $q;
		}
		return (int) $quotient + ( self::compare( self::multiply( $remainder, '2' ), $denominator ) >= 0 ? 1 : 0 );
	}
}
