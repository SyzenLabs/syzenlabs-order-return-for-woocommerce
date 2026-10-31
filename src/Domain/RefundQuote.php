<?php
/** RefundQuote value. @package Syzerma */
namespace Syzerma\Domain;

final class RefundQuote extends Value {
	public function getTotal(): string {
		return (string) $this->get( 'total' ); }
	public function getLines(): array {
		return $this->get( 'lines', array() ); }
	public function getFingerprint(): string {
		return (string) $this->get( 'fingerprint' ); }
}
