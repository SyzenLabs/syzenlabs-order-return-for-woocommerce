<?php
/** Eligible My Account order actions. @package Syzerma */
namespace Syzerma\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class OrderAction {
	public function hooks(): void {
		add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'actions' ), 10, 2 ); }
	public function actions( array $actions, \WC_Order $order ): array {
		if ( ( new \Syzerma\Returns\Eligibility() )->evaluate( $order, get_current_user_id() )->isEligible() ) {
			$actions['syzerma_return'] = array(
				'url'  => add_query_arg( 'order', $order->get_id(), wc_get_account_endpoint_url( 'returns' ) ),
				'name' => __( 'Request return', 'syzenlabs-order-return-for-woocommerce' ),
			);
		}
		return $actions;
	}
}
