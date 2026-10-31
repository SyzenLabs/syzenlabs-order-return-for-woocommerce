<?php
/** Merchant settings. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
?>
<div class="wrap syzerma">
<header class="syzerma-page-header"><div><p class="syzerma-eyebrow"><?php esc_html_e( 'Returns', 'syzenlabs-order-return-for-woocommerce' ); ?></p><h1><?php esc_html_e( 'Settings & return policy', 'syzenlabs-order-return-for-woocommerce' ); ?></h1><p><?php esc_html_e( 'Manage return eligibility, reasons, instructions and customer data.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></div></header>
<?php
if ( $notice ) :
	?>
	<div class="notice notice-info" role="status"><p><?php echo esc_html( $notice ); ?></p></div><?php endif; ?>
<nav class="syzerma-tabs" aria-label="<?php esc_attr_e( 'Settings sections', 'syzenlabs-order-return-for-woocommerce' ); ?>">
<?php
foreach ( array(
	'general'       => __( 'General', 'syzenlabs-order-return-for-woocommerce' ),
	'reasons'       => __( 'Reasons', 'syzenlabs-order-return-for-woocommerce' ),
	'instructions'  => __( 'Instructions', 'syzenlabs-order-return-for-woocommerce' ),
	'photos'        => __( 'Photos', 'syzenlabs-order-return-for-woocommerce' ),
	'notifications' => __( 'Notifications', 'syzenlabs-order-return-for-woocommerce' ),
	'policy'        => __( 'Return policy', 'syzenlabs-order-return-for-woocommerce' ),
	'privacy'       => __( 'Privacy & data', 'syzenlabs-order-return-for-woocommerce' ),
) as $section => $label ) :
	?>
<a href="#syzerma-<?php echo esc_attr( $section ); ?>"><?php echo esc_html( $label ); ?></a>
<?php endforeach; ?></nav>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
<input type="hidden" name="action" value="syzerma_settings"><?php wp_nonce_field( 'syzerma_settings', 'syzerma_settings_nonce' ); ?>
<section class="syzerma-card" id="syzerma-general"><h2><?php esc_html_e( 'Return eligibility', 'syzenlabs-order-return-for-woocommerce' ); ?></h2>
<fieldset><legend><?php esc_html_e( 'Return window starts from', 'syzenlabs-order-return-for-woocommerce' ); ?></legend>
<?php
foreach ( array(
	'created'   => __( 'Order created date and time', 'syzenlabs-order-return-for-woocommerce' ),
	'delivered' => __( 'Merchant-recorded delivery date', 'syzenlabs-order-return-for-woocommerce' ),
) as $value => $label ) :
	?>
	<label class="syzerma-choice"><input type="radio" name="settings[basis]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $settings['basis'], $value ); ?>> <?php echo esc_html( $label ); ?></label><?php endforeach; ?>
<p class="description"><?php esc_html_e( 'Delivery mode requires the delivery timestamp recorded on the order. Missing dates are never inferred from order completion.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></fieldset>
<div class="syzerma-grid"><div><label for="syzerma-days"><?php esc_html_e( 'Return window (1–365 days)', 'syzenlabs-order-return-for-woocommerce' ); ?></label><input id="syzerma-days" type="number" min="1" max="365" step="1" required name="settings[days]" value="<?php echo esc_attr( $settings['days'] ); ?>"></div>
<fieldset><legend><?php esc_html_e( 'Eligible order statuses', 'syzenlabs-order-return-for-woocommerce' ); ?></legend>
<?php
foreach ( array( 'processing', 'completed' ) as $status ) :
	?>
	<label class="syzerma-choice"><input type="checkbox" name="settings[statuses][]" value="<?php echo esc_attr( $status ); ?>" <?php checked( in_array( $status, $settings['statuses'], true ) ); ?>> <?php echo esc_html( wc_get_order_status_name( $status ) ); ?></label><?php endforeach; ?></fieldset></div>
<p class="syzerma-muted"><?php echo esc_html( wp_timezone_string() ); ?> · <?php esc_html_e( 'Dates are displayed in the store timezone.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></section>
<section class="syzerma-card" id="syzerma-reasons"><h2><?php esc_html_e( 'Return reasons', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><label for="syzerma-reasons-text"><?php esc_html_e( 'One reason per line. Add, delete or rearrange lines to change the list.', 'syzenlabs-order-return-for-woocommerce' ); ?></label><textarea id="syzerma-reasons-text" name="settings[reasons_text]" rows="8" maxlength="6000"><?php echo esc_textarea( implode( "\n", $settings['reasons'] ) ); ?></textarea><p><?php esc_html_e( 'Customers choose one reason for their whole request. Existing requests keep their original reason.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></section>
<section class="syzerma-card" id="syzerma-instructions"><h2><?php esc_html_e( 'Return instructions', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><label for="syzerma-address"><?php esc_html_e( 'Merchant return address', 'syzenlabs-order-return-for-woocommerce' ); ?></label><textarea id="syzerma-address" name="settings[address]" rows="4" maxlength="1500"><?php echo esc_textarea( $settings['address'] ); ?></textarea>
<label for="syzerma-instructions-text"><?php esc_html_e( 'Instructions shown after approval', 'syzenlabs-order-return-for-woocommerce' ); ?></label>
<?php
wp_editor(
	$settings['instructions'],
	'syzerma-instructions-text',
	array(
		'textarea_name' => 'settings[instructions]',
		'media_buttons' => false,
		'textarea_rows' => 6,
		'teeny'         => true,
	)
);
?>
<p><?php esc_html_e( 'Approval sends instructions only. It does not issue a payment.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></section>
<section class="syzerma-card" id="syzerma-photos"><h2><?php esc_html_e( 'Photo evidence', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><input type="hidden" name="settings[uploads]" value="0"><label class="syzerma-choice"><input type="checkbox" name="settings[uploads]" value="1" <?php checked( $settings['uploads'] ); ?>> <?php esc_html_e( 'Allow up to three optional photos per request', 'syzenlabs-order-return-for-woocommerce' ); ?></label><p><?php esc_html_e( 'JPEG, PNG or WebP; at most 2 MiB and 20 megapixels per image. Private storage outside the public document root is required.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><?php do_action( 'syzerma_photo_settings' ); ?></section>
<section class="syzerma-card" id="syzerma-notifications"><h2><?php esc_html_e( 'Notifications', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=email' ) ); ?>"><?php esc_html_e( 'Configure the seven return emails in WooCommerce', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p></section>
<section class="syzerma-card" id="syzerma-privacy"><h2><?php esc_html_e( 'Privacy & data', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><label for="syzerma-retention"><?php esc_html_e( 'Delete terminal evidence and notes after days (0 disables cleanup)', 'syzenlabs-order-return-for-woocommerce' ); ?></label><input type="number" min="0" max="3650" id="syzerma-retention" name="settings[retention_days]" value="<?php echo esc_attr( $settings['retention_days'] ); ?>"><p><?php esc_html_e( 'Open and unresolved returns are protected. Financial links remain. Hosting backups require separate handling.', 'syzenlabs-order-return-for-woocommerce' ); ?></p><input type="hidden" name="settings[delete_data]" value="0"><label class="syzerma-choice"><input type="checkbox" name="settings[delete_data]" value="1" <?php checked( $settings['delete_data'] ); ?>> <?php esc_html_e( 'Delete plugin-owned data when uninstalling (orders and refunds are preserved)', 'syzenlabs-order-return-for-woocommerce' ); ?></label><p><a href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>"><?php esc_html_e( 'Export personal data', 'syzenlabs-order-return-for-woocommerce' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>"><?php esc_html_e( 'Erase personal data', 'syzenlabs-order-return-for-woocommerce' ); ?></a></p></section>
<?php submit_button( __( 'Save settings', 'syzenlabs-order-return-for-woocommerce' ) ); ?></form>
<section class="syzerma-card" id="syzerma-policy"><h2><?php esc_html_e( 'Return policy', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><?php do_action( 'syzerma_policy_settings' ); ?></section>
</div>
