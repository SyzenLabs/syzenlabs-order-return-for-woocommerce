<?php
/** ReturnPage value. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class ReturnPage extends Value {
	public function getItems(): array {
		return $this->get( 'items', array() ); }
	public function getTotal(): int {
		return (int) $this->get( 'total' ); }
}
