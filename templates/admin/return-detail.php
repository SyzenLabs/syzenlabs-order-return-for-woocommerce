<?php
/** Staff return detail. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
use Syzerma\Support\Labels;
?>
<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=syzerma-returns' ) ); ?>">← <?php esc_html_e( 'All returns', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p><header class="syzerma-page-header"><div><p class="syzerma-eyebrow"><?php esc_html_e( 'Return request', 'syzenlabs-order-return-for-woocommerce' ); ?></p><h1><?php echo esc_html( $view['display_id'] ); ?></h1><p><?php echo esc_html( Labels::date( (int) $view['created_at'] ) ); ?></p></div><span class="syzerma-badge syzerma-status-<?php echo esc_attr( $view['status'] ); ?>"><?php echo esc_html( Labels::status( $view['status'] ) ); ?></span></header>
<?php
if ( $view['operation'] ) :
	?>
	<div class="syzerma-notice syzerma-error" role="status"><strong><?php esc_html_e( 'Order operation requires review', 'syzenlabs-order-return-for-woocommerce' ); ?></strong><p><?php echo esc_html( $view['operation']['kind'] . ' · ' . $view['operation']['state'] ); ?></p><p><?php esc_html_e( 'The business status is unchanged. Do not issue another payment while this operation is unresolved.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></div><?php endif; ?>
<div class="syzerma-staff-layout"><div><section class="syzerma-card"><h2><?php esc_html_e( 'Requested products', 'syzenlabs-order-return-for-woocommerce' ); ?></h2>
<?php
foreach ( $view['items'] as $item ) :
	?>
	<div class="syzerma-item"><span class="syzerma-quantity"><?php echo esc_html( wc_format_decimal( $item['quantity'], false, true ) ); ?>×</span><span><strong><?php echo esc_html( $item['name'] ); ?></strong><small><?php echo esc_html( $item['sku'] ); ?></small></span><span class="syzerma-item-price"><?php echo wp_kses_post( Labels::money( (float) $item['quoted_total'] + array_sum( $item['taxes'] ), $view['currency'] ) ); ?></span></div><?php endforeach; ?><p><strong><?php esc_html_e( 'Reason', 'syzenlabs-order-return-for-woocommerce' ); ?>:</strong> <?php echo esc_html( $view['reason'] ); ?></p><p><?php echo nl2br( esc_html( $view['notes'] ) ); ?></p>
<?php
if ( $view['photos'] ) :
	?>
	<div class="syzerma-photo-gallery">
	<?php
	foreach ( $view['photos'] as $i => $url ) :
		?>
	<a class="syzerma-photo" href="<?php echo esc_url( $url ); ?>"><img src="<?php echo esc_url( $url ); ?>" loading="lazy" alt="<?php /* translators: %d: photo position. */ echo esc_attr( sprintf( __( 'Return evidence photo %d', 'syzenlabs-order-return-for-woocommerce' ), $i + 1 ) ); ?>"></a><?php endforeach; ?></div><?php endif; ?></section>
<?php
if ( $view['rejection_reason'] || $view['resolution'] || $view['refund_id'] ) :
	?>
	<section class="syzerma-card"><h2><?php esc_html_e( 'Resolution', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php echo nl2br( esc_html( $view['rejection_reason'] . $view['resolution'] ) ); ?></p>
	<?php
	if ( $view['refund_id'] ) :
		?>
	<p><?php esc_html_e( 'Linked WooCommerce refund', 'syzenlabs-order-return-for-woocommerce' ); ?> #<?php echo esc_html( $view['refund_id'] ); ?> · <?php echo esc_html( 'manual' === $view['refund_mode'] ? __( 'Externally paid', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Gateway confirmed', 'syzenlabs-order-return-for-woocommerce' ) ); ?></p><?php endif; ?></section><?php endif; ?>
<?php do_action( 'syzerma_staff_refund_panel', $view ); ?>
<section class="syzerma-card"><h2><?php esc_html_e( 'Timeline & internal notes', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><ol class="syzerma-timeline">
<?php
foreach ( $view['events'] as $event ) :
	?>
	<li class="<?php echo 'internal' === $event['visibility'] ? 'syzerma-internal' : ''; ?>"><strong><?php echo esc_html( $event['to_status'] ? Labels::status( $event['to_status'] ) : __( 'Staff note', 'syzenlabs-order-return-for-woocommerce' ) ); ?></strong><time><?php echo esc_html( Labels::date( (int) strtotime( $event['created_at'] . ' UTC' ) ) ); ?></time><small><?php echo esc_html( $event['actor_type'] . ' #' . $event['actor_id'] ); ?> · <?php echo esc_html( 'internal' === $event['visibility'] ? __( 'Private', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Customer visible', 'syzenlabs-order-return-for-woocommerce' ) ); ?></small><p><?php echo nl2br( esc_html( $event['note'] ) ); ?></p></li><?php endforeach; ?></ol>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="syzerma_action"><input type="hidden" name="return_id" value="<?php echo esc_attr( $view['id'] ); ?>"><input type="hidden" name="target" value="note"><?php wp_nonce_field( 'syzerma_action_' . $view['id'] . '_note', 'nonce' ); ?><label for="syzerma-staff-note"><?php esc_html_e( 'Add private staff note', 'syzenlabs-order-return-for-woocommerce' ); ?></label><textarea id="syzerma-staff-note" name="note" rows="3" maxlength="5000" required></textarea><p><button class="button" type="submit"><?php esc_html_e( 'Save private note', 'syzenlabs-order-return-for-woocommerce' ); ?></button></p></form></section><?php do_action( 'syzerma_communication_panel', $view['id'] ); ?></div>
<aside><section class="syzerma-card syzerma-summary"><h2><?php esc_html_e( 'Order & customer', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><dl><dt><?php esc_html_e( 'Order', 'syzenlabs-order-return-for-woocommerce' ); ?></dt><dd>
<?php
if ( $view['order_url'] ) :
	?>
	<a href="<?php echo esc_url( $view['order_url'] ); ?>">#<?php echo esc_html( $view['order_number'] ); ?></a>
	<?php
else :
	?>
	<?php esc_html_e( 'Order unavailable', 'syzenlabs-order-return-for-woocommerce' ); ?><?php endif; ?></dd><dt><?php esc_html_e( 'Customer', 'syzenlabs-order-return-for-woocommerce' ); ?></dt><dd><?php echo esc_html( $view['customer_name'] ); ?><br><?php echo esc_html( $view['customer_email'] ); ?></dd></dl></section>
<section class="syzerma-card"><h2><?php esc_html_e( 'Next action', 'syzenlabs-order-return-for-woocommerce' ); ?></h2>
<?php
if ( ! $view['actions'] ) :
	?>
	<p><?php esc_html_e( 'This return is resolved. You can still add private notes.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?>
<?php foreach ( $view['actions'] as $target ) : ?>
	<?php
	$labels = array(
		'approved'  => __( 'Approve return', 'syzenlabs-order-return-for-woocommerce' ),
		'rejected'  => __( 'Reject return', 'syzenlabs-order-return-for-woocommerce' ),
		'received'  => __( 'Mark received', 'syzenlabs-order-return-for-woocommerce' ),
		'completed' => 'received' === $view['status'] ? __( 'Close without refund', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Complete return', 'syzenlabs-order-return-for-woocommerce' ),
	);
	?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php echo esc_attr( $labels[ $target ] ); ?>"><input type="hidden" name="action" value="syzerma_action"><input type="hidden" name="return_id" value="<?php echo esc_attr( $view['id'] ); ?>"><input type="hidden" name="target" value="<?php echo esc_attr( $target ); ?>"><input type="hidden" name="version" value="<?php echo esc_attr( $view['version'] ); ?>"><?php wp_nonce_field( 'syzerma_action_' . $view['id'] . '_' . $target, 'nonce' ); ?>
	<?php
	if ( 'rejected' === $target || ( 'completed' === $target && 'received' === $view['status'] ) ) :
		?>
	<label for="syzerma-public-<?php echo esc_attr( $target ); ?>"><?php echo esc_html( 'rejected' === $target ? __( 'Public rejection reason', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Public no-refund resolution', 'syzenlabs-order-return-for-woocommerce' ) ); ?></label><textarea id="syzerma-public-<?php echo esc_attr( $target ); ?>" name="<?php echo 'rejected' === $target ? 'reason' : 'resolution'; ?>" rows="3" maxlength="5000" required></textarea><?php endif; ?><p><button type="submit" class="button <?php echo 'rejected' === $target ? '' : 'button-primary'; ?>" <?php disabled( (bool) $view['operation'] ); ?>><?php echo esc_html( $labels[ $target ] ); ?></button></p></form><?php endforeach; ?>
<?php
if ( 'approved' === $view['status'] ) :
	?>
	<p class="syzerma-muted"><?php esc_html_e( 'Approval sends return instructions only. Mark received after the products arrive.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?></section>
<?php
if ( $view['address'] || $view['instructions'] ) :
	?>
	<section class="syzerma-card"><h2><?php esc_html_e( 'Approved instructions', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php echo nl2br( esc_html( $view['address'] ) ); ?></p><?php echo wp_kses( $view['instructions'], \Syzerma\Settings\Settings::allowedHtml() ); ?></section><?php endif; ?></aside></div>
