<?php
/** Progressive multipart full-line request form. @package Syzerma */
namespace Syzerma\Frontend;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class Form {
	public function render( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order || $order->get_customer_id() !== get_current_user_id() || ! get_current_user_id() ) {
			wc_print_notice( __( 'Order not found or access denied.', 'syzenlabs-order-return-for-woocommerce' ), 'error' );
			return; }
		$eligibility = ( new \Syzerma\Returns\Eligibility() )->evaluate( $order, get_current_user_id() );
		if ( ! $eligibility->isEligible() ) {
			wc_print_notice( __( 'No products in this order are currently eligible. Check your existing returns or contact the store.', 'syzenlabs-order-return-for-woocommerce' ), 'notice' );
			return; }
		$settings = ( new \Syzerma\Settings\Settings() )->get();
		$photos   = new \Syzerma\Photos\PhotoStorage();
		$saved    = WC()->session ? WC()->session->get( 'syzerma_form_' . $order_id, array() ) : array();
		if ( WC()->session ) {
			WC()->session->set( 'syzerma_form_' . $order_id, null ); }
		\Syzerma\Support\Template::render(
			'myaccount/return-form.php',
			array(
				'order'        => $order,
				'eligible'     => $eligibility->getItems(),
				'expires'      => $eligibility->get( 'expires_at' ),
				'settings'     => $settings,
				'uploads'      => $settings['uploads'] && $photos->available(),
				'photo_notice' => $photos->notice(),
				'saved'        => $saved,
			)
		);
	}
}
