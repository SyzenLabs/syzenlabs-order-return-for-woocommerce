<?php
/** Operation value. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Operation extends Value {
	public function getState(): string {
		return (string) $this->get( 'state' ); }
	public function getResult(): array {
		return $this->get( 'result', array() ); }
}
