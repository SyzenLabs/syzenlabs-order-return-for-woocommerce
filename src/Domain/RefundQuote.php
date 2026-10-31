<?php
/** RefundQuote value. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class RefundQuote extends Value {
	public function getTotal(): string {
		return (string) $this->get( 'total' ); }
	public function getLines(): array {
		return $this->get( 'lines', array() ); }
	public function getFingerprint(): string {
		return (string) $this->get( 'fingerprint' ); }
	public function confirmManual(): self {
		return new self( array_merge( $this->data, array( 'manual_confirmed' => true ) ) ); }
}
