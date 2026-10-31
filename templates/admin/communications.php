<?php
/** Staff delivery history and explicit replay-safe resend. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
?>
<section class="syzerma-card"><h2><?php esc_html_e( 'Communication log', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p class="syzerma-muted"><?php esc_html_e( 'Sent means accepted by the mail layer. It does not prove inbox delivery. Review running/unknown outcomes before manually resending.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<?php
if ( ! $deliveries ) :
	?>
	<p><?php esc_html_e( 'No notification attempts recorded.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?>
<?php
foreach ( $deliveries as $delivery ) :
	$result   = $delivery['result'];
	$type     = $result['email_type'] ?? '';
	$event_id = (int) ( $result['event_id'] ?? 0 );
	?>
<div class="syzerma-item"><div><strong><?php echo esc_html( \Syzerma\Notifications\ReturnEmail::titles()[ $type ] ?? $type ); ?></strong><p>
	<?php
	$states = array(
		'sent'     => __( 'Sent (mail layer accepted)', 'syzenlabs-order-return-for-woocommerce' ),
		'failed'   => __( 'Failed', 'syzenlabs-order-return-for-woocommerce' ),
		'disabled' => __( 'Disabled', 'syzenlabs-order-return-for-woocommerce' ),
		'running'  => __( 'Running / outcome not confirmed', 'syzenlabs-order-return-for-woocommerce' ),
	);
	echo esc_html( $states[ $result['delivery'] ?? 'running' ] ?? __( 'Unknown', 'syzenlabs-order-return-for-woocommerce' ) );
	?>
</p><small><?php echo esc_html( \Syzerma\Support\Labels::date( (int) strtotime( $delivery['created_at'] . ' UTC' ) ) ); ?></small></div>
	<?php
	if ( $event_id && $type ) :
		?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Resend this notification? This does not repeat the return action or payment.', 'syzenlabs-order-return-for-woocommerce' ); ?>"><input type="hidden" name="action" value="syzerma_resend"><input type="hidden" name="event_id" value="<?php echo esc_attr( $event_id ); ?>"><input type="hidden" name="email_type" value="<?php echo esc_attr( $type ); ?>"><input type="hidden" name="key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>"><?php wp_nonce_field( 'syzerma_resend_' . $event_id . '_' . $type, 'nonce' ); ?><button type="submit" class="button"><?php esc_html_e( 'Resend email', 'syzenlabs-order-return-for-woocommerce' ); ?></button></form><?php endif; ?></div><?php endforeach; ?></section>
