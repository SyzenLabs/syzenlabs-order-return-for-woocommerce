<?php
/** Public return detail: explicit allowlisted view only. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
use Syzerma\Support\Labels;
?>
<div class="syzerma syzerma-account"><p><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'returns' ) ); ?>">← <?php esc_html_e( 'Your returns', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p><header class="syzerma-page-header"><div><p class="syzerma-eyebrow"><?php esc_html_e( 'Return request', 'syzenlabs-order-return-for-woocommerce' ); ?></p><h2><?php echo esc_html( $view['display_id'] ); ?></h2><p class="syzerma-muted"><?php echo esc_html( Labels::date( $view['created_at'] ) ); ?></p></div><span class="syzerma-badge syzerma-status-<?php echo esc_attr( $view['status'] ); ?>"><?php echo esc_html( $view['status_label'] ); ?></span></header>
<?php
if ( 'pending' === $view['status'] ) :
	?>
	<div class="syzerma-notice" role="status"><?php esc_html_e( 'Pending merchant review. Wait for approval and return instructions before sending your products.', 'syzenlabs-order-return-for-woocommerce' ); ?></div><?php endif; ?>
<?php
if ( 'rejected' === $view['status'] ) :
	?>
	<section class="syzerma-card"><h3><?php esc_html_e( 'Return rejected', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><p><?php echo nl2br( esc_html( $view['rejection_reason'] ) ); ?></p></section><?php endif; ?>
<?php
if ( $view['refund_id'] ) :
	?>
	<div class="syzerma-notice" role="status"><?php echo esc_html( 'manual' === $view['refund_mode'] ? __( 'The merchant recorded a refund paid outside the gateway.', 'syzenlabs-order-return-for-woocommerce' ) : __( 'The gateway refund was confirmed.', 'syzenlabs-order-return-for-woocommerce' ) ); ?></div>
	<?php
elseif ( 'completed' === $view['status'] ) :
	?>
	<div class="syzerma-notice" role="status"><?php esc_html_e( 'Closed without a refund.', 'syzenlabs-order-return-for-woocommerce' ); ?> <?php echo esc_html( $view['resolution'] ); ?></div><?php endif; ?>
<section class="syzerma-card"><h3><?php esc_html_e( 'Requested products', 'syzenlabs-order-return-for-woocommerce' ); ?></h3>
<?php
$ceiling = 0;
foreach ( $view['items'] as $item ) :
	$ceiling += (float) $item['quoted_total'] + array_sum( $item['taxes'] );
	?>
	<div class="syzerma-item"><span class="syzerma-quantity"><?php echo esc_html( $item['quantity'] ); ?>×</span><span><strong><?php echo esc_html( $item['name'] ); ?></strong><small><?php echo esc_html( $item['sku'] ); ?></small></span><span class="syzerma-item-price"><?php echo wp_kses_post( Labels::money( (float) $item['quoted_total'] + array_sum( $item['taxes'] ), $view['currency'] ) ); ?></span></div><?php endforeach; ?><p class="syzerma-muted"><?php esc_html_e( 'Maximum product refund subject to review; shipping and fees are excluded:', 'syzenlabs-order-return-for-woocommerce' ); ?> <?php echo wp_kses_post( Labels::money( $ceiling, $view['currency'] ) ); ?></p><hr><p><strong><?php esc_html_e( 'Reason', 'syzenlabs-order-return-for-woocommerce' ); ?>:</strong> <?php echo esc_html( $view['reason'] ); ?></p>
<?php
if ( $view['notes'] ) :
	?>
	<p><?php echo nl2br( esc_html( $view['notes'] ) ); ?></p><?php endif; ?></section>
<?php
if ( isset( $view['address'] ) ) :
	?>
	<section class="syzerma-card"><h3><?php esc_html_e( 'Merchant return instructions', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><p><?php echo nl2br( esc_html( $view['address'] ) ); ?></p><?php echo wp_kses( $view['instructions'], \Syzerma\Settings\Settings::allowedHtml() ); ?></section><?php endif; ?>
<?php
if ( $view['photos'] ) :
	?>
	<section class="syzerma-card"><h3><?php esc_html_e( 'Photo evidence', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><div class="syzerma-photo-gallery">
	<?php
	foreach ( $view['photos'] as $position => $photo ) :
		?>
	<a href="<?php echo esc_url( $photo['url'] ); ?>" class="syzerma-photo" data-photo-index="<?php echo esc_attr( $position ); ?>"><img loading="lazy" src="<?php echo esc_url( $photo['url'] ); ?>" alt="<?php /* translators: %d: photo position. */ echo esc_attr( sprintf( __( 'Return evidence photo %d', 'syzenlabs-order-return-for-woocommerce' ), $position + 1 ) ); ?>"></a><?php endforeach; ?></div></section><?php endif; ?>
<section class="syzerma-card"><h3><?php esc_html_e( 'Return timeline', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><ol class="syzerma-timeline">
<?php
foreach ( $view['events'] as $event ) :
	?>
	<li><strong><?php echo esc_html( Labels::status( $event['status'] ) ); ?></strong><time><?php echo esc_html( Labels::date( (int) strtotime( $event['date'] . ' UTC' ) ) ); ?></time>
	<?php
	if ( $event['note'] ) :
		?>
	<p><?php echo nl2br( esc_html( $event['note'] ) ); ?></p><?php endif; ?></li><?php endforeach; ?></ol></section></div>
