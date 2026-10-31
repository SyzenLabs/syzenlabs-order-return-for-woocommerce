<?php
/** Customer request form. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
use Syzerma\Support\Labels;
?>
<div class="syzerma syzerma-account"><p><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'returns' ) ); ?>">← <?php esc_html_e( 'Your returns', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p>
<header class="syzerma-page-header"><div><p class="syzerma-eyebrow"><?php echo esc_html( $order->get_order_number() ); ?></p><h2><?php esc_html_e( 'Request a return', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Select products, tell us why and submit for merchant review.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></div></header>
<div class="syzerma-notice"><?php esc_html_e( 'Return window ends:', 'syzenlabs-order-return-for-woocommerce' ); ?> <?php echo esc_html( Labels::date( $expires ) ); ?></div>
<form class="syzerma-card" method="post" enctype="multipart/form-data" data-selection-error="<?php esc_attr_e( 'Select at least one product line.', 'syzenlabs-order-return-for-woocommerce' ); ?>" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
<input type="hidden" name="action" value="syzerma_submit"><input type="hidden" name="order_id" value="<?php echo esc_attr( $order->get_id() ); ?>"><input type="hidden" name="key" value="<?php echo esc_attr( wp_generate_uuid4() ); ?>"><?php wp_nonce_field( 'syzerma_submit_' . $order->get_id(), 'nonce' ); ?>
<fieldset><legend><?php esc_html_e( 'Products to return', 'syzenlabs-order-return-for-woocommerce' ); ?></legend><p class="syzerma-muted"><?php esc_html_e( 'Each selection includes all remaining returnable units of that product line.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<?php
foreach ( $eligible as $id => $item ) :
	?>
	<label class="syzerma-item syzerma-choice"><input type="checkbox" name="items[]" value="<?php echo esc_attr( $id ); ?>" <?php checked( in_array( $id, $saved['items'] ?? array(), true ) ); ?>><span class="syzerma-quantity"><?php echo esc_html( $item['remaining'] ); ?>×</span><span><strong><?php echo esc_html( $item['name'] ); ?></strong></span></label><?php endforeach; ?></fieldset>
<label for="syzerma-reason"><?php esc_html_e( 'Reason for this return', 'syzenlabs-order-return-for-woocommerce' ); ?></label><select id="syzerma-reason" name="reason" required><option value=""><?php esc_html_e( 'Select a reason', 'syzenlabs-order-return-for-woocommerce' ); ?></option>
<?php
foreach ( $settings['reasons'] as $id => $label ) :
	?>
	<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $saved['reason'] ?? '', $id ); ?>><?php echo esc_html( $label ); ?></option><?php endforeach; ?></select>
<label for="syzerma-notes"><?php esc_html_e( 'Additional notes (optional)', 'syzenlabs-order-return-for-woocommerce' ); ?></label><textarea id="syzerma-notes" name="notes" rows="5" maxlength="5000" aria-describedby="syzerma-note-limit"><?php echo esc_textarea( $saved['notes'] ?? '' ); ?></textarea><p id="syzerma-note-limit" class="syzerma-muted"><?php esc_html_e( 'Up to 5,000 characters. Avoid payment details or other sensitive information.', 'syzenlabs-order-return-for-woocommerce' ); ?></p>
<?php
if ( $uploads ) :
	?>
	<label for="syzerma-photos"><?php esc_html_e( 'Photo evidence (optional)', 'syzenlabs-order-return-for-woocommerce' ); ?></label><input id="syzerma-photos" data-max-bytes="<?php echo esc_attr( min( 2 * MB_IN_BYTES, wp_max_upload_size() ) ); ?>" data-limit-message="<?php esc_attr_e( 'Choose up to three photos within the upload limit.', 'syzenlabs-order-return-for-woocommerce' ); ?>" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp" aria-describedby="syzerma-photo-help"><p id="syzerma-photo-help" class="syzerma-muted"><?php esc_html_e( 'Up to three JPEG, PNG or WebP images. Each must fit the lower of 2 MiB and the host limit, and 20 megapixels. Only you and authorized staff can view them.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><div class="syzerma-previews" aria-live="polite"></div>
	<?php
elseif ( $settings['uploads'] ) :
	?>
	<p class="syzerma-notice"><?php esc_html_e( 'Photo uploads are temporarily unavailable. You can submit your return without photos.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php endif; ?>
<p class="syzerma-muted"><?php esc_html_e( 'Submitting a request does not guarantee approval or a refund. The merchant will review your return.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><button type="submit" class="button syzerma-primary"><?php esc_html_e( 'Submit return request', 'syzenlabs-order-return-for-woocommerce' ); ?></button></form></div>
