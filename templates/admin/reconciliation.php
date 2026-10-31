<?php
/** Explicit financial recovery with no payment side effect. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
?>
<section class="syzerma-card"><h2><?php esc_html_e( 'Reconcile uncertain refund', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Check the original gateway and the WooCommerce order. A matching record alone does not prove money moved. Linking never sends money or restocks.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<?php
if ( ! is_wp_error( $inspection ) ) :
	?>
	<p><?php esc_html_e( 'Matching WooCommerce records:', 'syzenlabs-order-return-for-woocommerce' ); ?> <?php echo esc_html( implode( ', ', array_column( $inspection['matches'], 'id' ) ) ); ?>
	<?php
	if ( ! $inspection['matches'] ) :
		?>
		<?php esc_html_e( 'None found.', 'syzenlabs-order-return-for-woocommerce' ); ?><?php endif; ?></p><?php endif; ?>
<p><?php esc_html_e( 'If money was paid but its refund record is missing, create a matching manual refund in WooCommerce without sending another payment, then link it as externally paid. Verify every amount, tax rate and product quantity.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Save the verified financial outcome?', 'syzenlabs-order-return-for-woocommerce' ); ?>"><input type="hidden" name="action" value="syzerma_reconcile"><input type="hidden" name="return_id" value="<?php echo esc_attr( $view['id'] ); ?>"><input type="hidden" name="operation_id" value="<?php echo esc_attr( $view['operation']['id'] ); ?>"><?php wp_nonce_field( 'syzerma_refund_' . $view['id'], 'nonce' ); ?><label for="syzerma-existing-refund"><?php esc_html_e( 'Existing WooCommerce refund ID (for linking)', 'syzenlabs-order-return-for-woocommerce' ); ?></label><input type="number" min="1" name="refund_id" id="syzerma-existing-refund"><fieldset><legend><?php esc_html_e( 'Verified financial outcome', 'syzenlabs-order-return-for-woocommerce' ); ?></legend><label class="syzerma-choice"><input type="radio" name="financial_confirmation" value="gateway-confirmed" required> <?php esc_html_e( 'I verified this gateway payment and matching gateway-confirmed refund record', 'syzenlabs-order-return-for-woocommerce' ); ?></label><label class="syzerma-choice"><input type="radio" name="financial_confirmation" value="manual-confirmed"> <?php esc_html_e( 'I have already refunded this amount outside the payment gateway', 'syzenlabs-order-return-for-woocommerce' ); ?></label><label class="syzerma-choice"><input type="radio" name="financial_confirmation" value="no-payment"> <?php esc_html_e( 'I verified with the gateway that no payment occurred and no matching refund record exists', 'syzenlabs-order-return-for-woocommerce' ); ?></label></fieldset><label class="syzerma-choice"><input type="checkbox" name="confirmed" value="1" required> <?php esc_html_e( 'I checked the order, lines, amount, tax, currency and actual financial outcome.', 'syzenlabs-order-return-for-woocommerce' ); ?></label>
<?php
if ( ! empty( $view['operation']['result']['restock'] ) ) :
	?>
	<label class="syzerma-choice"><input type="checkbox" name="inventory_verified" value="1"> <?php esc_html_e( 'I checked and corrected any stock changes before releasing this hold.', 'syzenlabs-order-return-for-woocommerce' ); ?></label><?php endif; ?><p><button type="submit" class="button"><?php esc_html_e( 'Save reconciliation', 'syzenlabs-order-return-for-woocommerce' ); ?></button></p></form></section>
