<?php
/** Native refund review/confirmation. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
use Syzerma\Support\Labels;
?>
<section class="syzerma-card"><h2><?php esc_html_e( 'Review refund', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Refund selected product amounts and recorded taxes only. Shipping and fees are excluded.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<?php
if ( get_post_meta( $view['id'], '_syzerma_external_refund_review', true ) ) :
	?>
	<div class="syzerma-notice"><?php esc_html_e( 'WooCommerce refund records changed outside this return. Review the order and a fresh preview before proceeding.', 'syzenlabs-order-return-for-woocommerce' ); ?></div><?php endif; ?>
<?php
if ( is_wp_error( $quote ) ) :
	?>
	<p class="syzerma-notice"><?php echo esc_html( $quote->get_error_message() ); ?></p><?php endif; ?>
<?php if ( ! is_wp_error( $quote ) || $amount_error ) : ?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
	<?php
	if ( $preview ) :
		?>
	data-confirm="<?php esc_attr_e( 'Confirm this explicit financial command?', 'syzenlabs-order-return-for-woocommerce' ); ?>"<?php endif; ?>><input type="hidden" name="action" value="syzerma_refund"><input type="hidden" name="return_id" value="<?php echo esc_attr( $view['id'] ); ?>"><?php wp_nonce_field( 'syzerma_refund_' . $view['id'], 'nonce' ); ?>
	<?php
	if ( $preview ) :
		?>
		<h3><?php esc_html_e( 'Confirm reviewed amount', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><p><strong><?php echo wp_kses_post( Labels::money( $preview['total'], $preview['currency'] ) ); ?></strong></p><p><?php echo esc_html( 'manual' === $preview['mode'] ? __( 'Record externally paid refund', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Refund through original gateway', 'syzenlabs-order-return-for-woocommerce' ) ); ?></p>
		<?php
		foreach ( $preview['lines'] as $id => $line ) :
			?>
			<p>#<?php echo esc_html( $id ); ?>: <?php echo wp_kses_post( Labels::money( $line['refund_total'], $preview['currency'] ) ); ?> + <?php echo wp_kses_post( Labels::money( array_sum( $line['refund_tax'] ), $preview['currency'] ) ); ?> <?php esc_html_e( 'recorded tax', 'syzenlabs-order-return-for-woocommerce' ); ?></p><input type="hidden" name="amounts[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $line['refund_total'] ); ?>"><?php endforeach; ?>
<input type="hidden" name="step" value="execute"><input type="hidden" name="mode" value="<?php echo esc_attr( $preview['mode'] ); ?>"><input type="hidden" name="restock" value="<?php echo $preview['restock'] ? '1' : '0'; ?>"><input type="hidden" name="fingerprint" value="<?php echo esc_attr( $preview['fingerprint'] ); ?>"><input type="hidden" name="key" value="<?php echo esc_attr( $preview['key'] ); ?>"><p><?php echo esc_html( $preview['restock'] ? __( 'Restock selected: yes', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Restock selected: no', 'syzenlabs-order-return-for-woocommerce' ) ); ?></p>
		<?php
		if ( 'manual' === $preview['mode'] ) :
			?>
			<label class="syzerma-choice"><input type="checkbox" name="manual_confirmed" value="1" required> <?php esc_html_e( 'I have already refunded this amount outside the payment gateway', 'syzenlabs-order-return-for-woocommerce' ); ?></label><?php endif; ?><p><button type="submit" class="button button-primary"><?php echo esc_html( 'manual' === $preview['mode'] ? __( 'Record externally paid refund', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Process gateway refund', 'syzenlabs-order-return-for-woocommerce' ) ); ?></button></p><p><a href="<?php echo esc_url( admin_url( 'admin.php?page=syzerma-returns&return=' . $view['id'] ) ); ?>"><?php esc_html_e( 'Cancel preview', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p>
		<?php
else :
	?>
	<input type="hidden" name="step" value="preview">
	<?php
	foreach ( $view['items'] as $item ) :
		$line_id = (int) $item['order_item_id'];
		?>
	<label for="syzerma-amount-<?php echo esc_attr( $line_id ); ?>"><?php echo esc_html( $item['name'] ); ?> · <?php esc_html_e( 'Refund amount excluding tax', 'syzenlabs-order-return-for-woocommerce' ); ?></label><input type="number" min="0" step="<?php echo esc_attr( $decimals ? '0.' . str_repeat( '0', $decimals - 1 ) . '1' : '1' ); ?>" id="syzerma-amount-<?php echo esc_attr( $line_id ); ?>" name="amounts[<?php echo esc_attr( $line_id ); ?>]" max="<?php echo esc_attr( $quote_lines[ $line_id ]['refund_total'] ?? $item['quoted_total'] ); ?>" value="<?php echo esc_attr( $quote_lines[ $line_id ]['refund_total'] ?? '' ); ?>" required><?php endforeach; ?><fieldset><legend><?php esc_html_e( 'Refund method', 'syzenlabs-order-return-for-woocommerce' ); ?></legend><label class="syzerma-choice"><input type="radio" name="mode" value="gateway" <?php checked( (bool) $gateway_available ); ?> <?php disabled( ! $gateway_available ); ?>> <?php esc_html_e( 'Original payment gateway', 'syzenlabs-order-return-for-woocommerce' ); ?></label><label class="syzerma-choice"><input type="radio" name="mode" value="manual" <?php checked( ! $gateway_available ); ?>> <?php esc_html_e( 'Record money already paid outside the gateway', 'syzenlabs-order-return-for-woocommerce' ); ?></label>
	<?php
	if ( ! $gateway_available ) :
		?>
	<p class="syzerma-muted"><?php esc_html_e( 'Automatic refunds are unavailable for this order’s gateway.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?></fieldset><label class="syzerma-choice"><input type="checkbox" name="restock" value="1"> <?php esc_html_e( 'Restock selected returned units once with this refund', 'syzenlabs-order-return-for-woocommerce' ); ?></label><p><button type="submit" class="button button-primary"><?php esc_html_e( 'Preview refund', 'syzenlabs-order-return-for-woocommerce' ); ?></button></p><?php endif; ?></form><?php endif; ?></section>
