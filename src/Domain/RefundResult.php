<?php
/** RefundResult value. @package Syzerma */
namespace Syzerma\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class RefundResult extends Value {
	public function getRefundId(): int {
		return (int) $this->get( 'refund_id' ); }
}
