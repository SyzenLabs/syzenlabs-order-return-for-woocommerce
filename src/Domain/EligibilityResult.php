<?php
/** EligibilityResult value. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class EligibilityResult extends Value {
	public function isEligible(): bool {
		return (bool) $this->get( 'eligible', false ); }
	public function getItems(): array {
		return $this->get( 'items', array() ); }
}
