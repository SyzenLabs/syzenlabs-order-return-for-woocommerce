<?php
/** Merchant-reviewable operational policy draft. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
?>
<h2><?php esc_html_e( 'Return requests', 'syzenlabs-order-return-for-woocommerce' ); ?></h2>
<p><?php /* translators: 1: window days, 2: basis description. */ echo esc_html( sprintf( __( 'You may request a return of eligible products within %1$d days of %2$s.', 'syzenlabs-order-return-for-woocommerce' ), $settings['days'], 'delivered' === $settings['basis'] ? __( 'the delivery date recorded by our staff', 'syzenlabs-order-return-for-woocommerce' ) : __( 'the order-created date and time', 'syzenlabs-order-return-for-woocommerce' ) ) ); ?></p>
<?php
if ( 'delivered' === $settings['basis'] ) :
	?>
	<p><?php esc_html_e( 'Self-service returns require a recorded delivery date. Contact us if delivery information is missing.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?>
<p><?php esc_html_e( 'Sign in to My Account, open an eligible order and choose Request return. Select the product lines, choose one reason and add any helpful notes. Each selected line includes all remaining returnable units. Guest customers should contact the store for assistance.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<p><?php esc_html_e( 'Products marked not returnable are excluded. We review each request before approval. Wait for our approval and instructions before sending goods. Approval and receipt do not guarantee a refund.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<h2><?php esc_html_e( 'Sending approved returns', 'syzenlabs-order-return-for-woocommerce' ); ?></h2>
<?php
if ( $settings['address'] ) :
	?>
	<p><?php echo nl2br( esc_html( $settings['address'] ) ); ?></p>
	<?php
else :
	?>
	<p><?php esc_html_e( '[Merchant: add your return address before publishing.]', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?>
<?php echo wp_kses( $settings['instructions'], \Syzerma\Settings\Settings::allowedHtml() ); ?>
<h2><?php esc_html_e( 'Refund review', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'After goods are marked received, we review the paid product amounts and their recorded taxes. Shipping and fees are not included in the self-service return refund. A refund may be reduced after review. We communicate the actual refund or a public no-refund resolution in your return history. Payment timing depends on the original gateway or the separate payment method used by the store.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<h2><?php esc_html_e( 'Photos and personal data', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Optional evidence photos are stored privately and are available only to the request owner and authorized store staff. Return information is used to process requests, maintain their history and notify you. See our privacy policy for retention and personal-data requests.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<h2><?php esc_html_e( 'Contact', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( '[Merchant: add your support email or contact-page link before publishing.]', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<p><em><?php esc_html_e( 'Merchant review required: this draft describes the configured return workflow. Review and adapt it for your products, store practices and applicable obligations before publication.', 'syzenlabs-order-return-for-woocommerce' ); ?></em></p>
