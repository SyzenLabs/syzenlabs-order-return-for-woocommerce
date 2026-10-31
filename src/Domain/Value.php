<?php
/** Immutable domain values. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

abstract class Value {
	protected $data;
	public function __construct( array $data ) {
		$this->data = $data; }
	public function get( string $key, $fallback = null ) {
		return $this->data[ $key ] ?? $fallback; }
	public function getId(): int {
		return (int) $this->get( 'id', 0 ); }
}
