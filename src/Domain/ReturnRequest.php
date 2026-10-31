<?php
/** ReturnRequest value. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class ReturnRequest extends Value {
	public function getOrderId(): int {
		return (int) $this->get( 'order_id' ); }
	public function getCustomerId(): int {
		return (int) $this->get( 'customer_id' ); }
	public function getStatus(): string {
		return (string) $this->get( 'status' ); }
	public function getVersion(): int {
		return (int) $this->get( 'version', 1 ); }
	public function getItems(): array {
		return $this->get( 'items', array() ); }
	public function getRefundId(): int {
		return (int) $this->get( 'refund_id', 0 ); }
	public function getResolution(): string {
		return (string) $this->get( 'resolution', '' ); }
	public function getDisplayId(): string {
		return 'RMA-' . gmdate( 'Y', (int) $this->get( 'created_at' ) ) . '-' . $this->getId(); }
}
