<?php
/** Customer return status email. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
do_action( 'woocommerce_email_header', $email_heading, $email );
?>
<?php
if ( $intro ) :
	?>
	<?php echo wp_kses( wpautop( $intro ), \Syzerma\Settings\Settings::allowedHtml() ); ?><?php endif; ?>
<h2><?php echo esc_html( $data['return_id'] ); ?></h2><p><?php echo esc_html( $outcome ); ?></p><p><strong><?php esc_html_e( 'Status', 'syzenlabs-order-return-for-woocommerce' ); ?>:</strong> <?php echo esc_html( $data['status'] ); ?></p>
<ul>
<?php
foreach ( $data['items'] as $item ) :
	?>
	<li><?php echo esc_html( $item['quantity'] . ' × ' . $item['name'] ); ?></li><?php endforeach; ?></ul><p><?php esc_html_e( 'Reason', 'syzenlabs-order-return-for-woocommerce' ); ?>: <?php echo esc_html( $data['reason'] ); ?></p>
<?php
if ( 'approved' === $kind ) :
	?>
	<h3><?php esc_html_e( 'Merchant return instructions', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><p><?php echo nl2br( esc_html( $data['return_address'] ) ); ?></p><?php echo wp_kses( $data['instructions'], \Syzerma\Settings\Settings::allowedHtml() ); ?><?php endif; ?>
<?php
if ( 'rejected' === $kind ) :
	?>
	<p><?php echo nl2br( esc_html( $data['rejection_reason'] ) ); ?></p><?php endif; ?>
<?php
if ( 'completed' === $kind && ! $data['refund_id'] ) :
	?>
	<p><?php echo nl2br( esc_html( $data['resolution'] ) ); ?></p><?php endif; ?>
<?php
if ( in_array( $kind, array( 'refunded', 'completed' ), true ) && $data['refund_id'] ) :
	?>
	<p><?php echo esc_html( $data['refund_amount'] ); ?> · <?php echo esc_html( 'manual' === $data['refund_mode'] ? __( 'Externally paid refund recorded', 'syzenlabs-order-return-for-woocommerce' ) : __( 'Gateway refund confirmed', 'syzenlabs-order-return-for-woocommerce' ) ); ?></p><?php endif; ?>
<p><a href="<?php echo esc_url( $sent_to_admin ? $data['staff_url'] : $data['return_url'] ); ?>"><?php esc_html_e( 'View return', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p>
<?php do_action( 'woocommerce_email_footer', $email ); ?>
