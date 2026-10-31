<?php
/** Native product and variation exclusions. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class ProductEligibility {
	public function hooks(): void {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'field' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
		add_action( 'woocommerce_variation_options_pricing', array( $this, 'variation' ), 10, 3 );
		add_action( 'woocommerce_save_product_variation', array( $this, 'saveVariation' ), 10, 1 );
	}
	public function field(): void {
		wp_nonce_field( 'syzerma_product', 'syzerma_product_nonce' );
		woocommerce_wp_checkbox(
			array(
				'id'          => '_syzerma_not_returnable',
				'label'       => __( 'Not returnable', 'syzenlabs-order-return-for-woocommerce' ),
				'description' => __( 'Exclude this product and all its variations from new return requests.', 'syzenlabs-order-return-for-woocommerce' ),
			)
		);
	}
	public function save( \WC_Product $product ): void {
		if ( ! current_user_can( 'edit_post', $product->get_id() ) || ! isset( $_POST['syzerma_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['syzerma_product_nonce'] ) ), 'syzerma_product' ) ) {
			return; }
		$product->update_meta_data( '_syzerma_not_returnable', isset( $_POST['_syzerma_not_returnable'] ) ? 'yes' : 'no' );
	}
	public function variation( $loop, $data, $post ): void {
		$product = wc_get_product( $post->ID );
		if ( ! $product ) {
			return; }
		echo '<p class="form-row form-row-full"><label><input type="checkbox" name="syzerma_variation[' . esc_attr( $post->ID ) . ']" value="1" ' . checked( $product->get_meta( '_syzerma_not_returnable' ), 'yes', false ) . '> ' . esc_html__( 'Not returnable (parent exclusion also applies)', 'syzenlabs-order-return-for-woocommerce' ) . '</label></p>';
		wp_nonce_field( 'syzerma_variation_' . $post->ID, 'syzerma_variation_nonce[' . $post->ID . ']' );
	}
	public function saveVariation( int $id ): void {
		if ( ! current_user_can( 'edit_post', $id ) || ! isset( $_POST['syzerma_variation_nonce'][ $id ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['syzerma_variation_nonce'][ $id ] ) ), 'syzerma_variation_' . $id ) ) {
			return; }
		$product = wc_get_product( $id );
		if ( $product ) {
			$product->update_meta_data( '_syzerma_not_returnable', isset( $_POST['syzerma_variation'][ $id ] ) ? 'yes' : 'no' );
			$product->save(); }
	}
}
