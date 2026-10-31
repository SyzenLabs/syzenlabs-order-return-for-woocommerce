<?php
/** Owner-scoped history. @version 1.0.0 @package Syzerma */
if ( ! defined( 'ABSPATH' ) ) {
	exit; }
use Syzerma\Support\Labels;
?>
<div class="syzerma syzerma-account"><header class="syzerma-page-header"><div><h2><?php esc_html_e( 'Your returns', 'syzenlabs-order-return-for-woocommerce' ); ?></h2><p><?php esc_html_e( 'Review the status and next steps for your return requests.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></div><a class="button" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'View orders', 'syzenlabs-order-return-for-woocommerce' ); ?></a></header>
<?php
if ( ! $views ) :
	?>
	<div class="syzerma-card" role="status"><h3><?php esc_html_e( 'No returns found', 'syzenlabs-order-return-for-woocommerce' ); ?></h3><p><?php esc_html_e( 'Eligible orders offer a Request return action in your order history.', 'syzenlabs-order-return-for-woocommerce' ); ?></p></div><?php endif; ?>
<?php
foreach ( $views as $view ) :
	?>
	<article class="syzerma-card syzerma-return-row"><div><h3><a href="<?php echo esc_url( add_query_arg( 'return', $view['id'], wc_get_account_endpoint_url( 'returns' ) ) ); ?>"><?php echo esc_html( $view['display_id'] ); ?></a></h3><p class="syzerma-muted"><?php echo esc_html( Labels::date( $view['created_at'] ) ); ?></p>
	<?php
	foreach ( $view['items'] as $item ) :
		?>
	<p><?php echo esc_html( $item['quantity'] . ' × ' . $item['name'] ); ?></p><?php endforeach; ?></div><span class="syzerma-badge syzerma-status-<?php echo esc_attr( $view['status'] ); ?>"><?php echo esc_html( $view['status_label'] ); ?></span></article><?php endforeach; ?>
<nav class="syzerma-pagination" aria-label="<?php esc_attr_e( 'Returns pages', 'syzenlabs-order-return-for-woocommerce' ); ?>">
<?php
if ( $page > 1 ) :
	?>
	<a href="<?php echo esc_url( add_query_arg( 'returns_page', $page - 1, wc_get_account_endpoint_url( 'returns' ) ) ); ?>"><?php esc_html_e( 'Previous', 'syzenlabs-order-return-for-woocommerce' ); ?></a><?php endif; ?>
	<?php
	if ( $total > $page * 20 ) :
		?>
	<a href="<?php echo esc_url( add_query_arg( 'returns_page', $page + 1, wc_get_account_endpoint_url( 'returns' ) ) ); ?>"><?php esc_html_e( 'Next', 'syzenlabs-order-return-for-woocommerce' ); ?></a><?php endif; ?></nav></div>
