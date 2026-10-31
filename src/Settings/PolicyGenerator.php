<?php
/** One reusable, merchant-editable policy draft. @package Syzerma */
namespace Syzerma\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

final class PolicyGenerator {
	public function hooks(): void {
		add_action( 'syzerma_policy_settings', array( $this, 'controls' ) );
		add_action( 'admin_post_syzerma_policy', array( $this, 'handle' ) ); }
	/** @return int|\WP_Error */
	public function generate( int $actor_id ) {
		if ( get_current_user_id() !== $actor_id || ! user_can( $actor_id, 'manage_woocommerce' ) || ! user_can( $actor_id, 'edit_pages' ) ) {
			return new \WP_Error( 'permission', __( 'You need return-management and page-editing permission to create a policy draft.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		global $wpdb;
		$name = 'syzerma_policy_' . substr( hash( 'sha256', DB_NAME . $wpdb->prefix ), 0, 32 );
	 // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Exclusive site-scoped draft generation must not use cached state.
		$acquired = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s,0)', $name ) );
		if ( '1' !== (string) $acquired ) {
			return new \WP_Error( 'busy', __( 'Policy generation is already in progress. Refresh the settings page.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		try {
			$id = (int) get_option( 'syzerma_policy_page_id', 0 );
			if ( $id && 'page' === get_post_type( $id ) ) {
				return $id; }
			$settings = ( new Settings() )->get();
			ob_start();
			require SYZERMA_DIR . 'templates/policy/return-policy.php';
			$content = ob_get_clean();
			return \Syzerma\Storage\Database::transaction(
				static function () use ( $content, $actor_id ) {
					$id = wp_insert_post(
						array(
							'post_type'    => 'page',
							'post_status'  => 'draft',
							'post_title'   => __( 'Return Policy', 'syzenlabs-order-return-for-woocommerce' ),
							'post_content' => $content,
							'post_author'  => $actor_id,
							'meta_input'   => array( '_syzerma_policy_generated' => 1 ),
						),
						true
					);
					\Syzerma\Storage\Database::check( $id );
					\Syzerma\Storage\Database::touch( $id );
					\Syzerma\Storage\Database::check( update_option( 'syzerma_policy_page_id', (int) $id, false ) );
					return (int) $id;
				}
			);
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $name ) ); } // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Release the connection-owned mutex.
	}
	public function handle(): void {
		if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			wp_die( esc_html__( 'Use the policy draft form.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		check_admin_referer( 'syzerma_policy', 'nonce' );
		$result = $this->generate( get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			set_transient( 'syzerma_settings_notice_' . get_current_user_id(), $result->get_error_message(), 120 );
			wp_safe_redirect( admin_url( 'admin.php?page=syzerma-settings#syzerma-policy' ) ); } else {
					wp_safe_redirect( get_edit_post_link( $result, 'raw' ) );
			} exit;
	}
	public function controls(): void {
		$id = (int) get_option( 'syzerma_policy_page_id' );
		echo '<p>' . esc_html__( 'Generate one draft from the current settings. Review its wording and add store contact details before publishing. Existing linked content is never overwritten.', 'syzenlabs-order-return-for-woocommerce' ) . '</p>';
		if ( $id && get_post( $id ) ) {
			echo '<p><a href="' . esc_url( get_edit_post_link( $id, 'raw' ) ) . '">' . esc_html__( 'Review or edit existing policy', 'syzenlabs-order-return-for-woocommerce' ) . '</a></p>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="syzerma_policy">';
		wp_nonce_field( 'syzerma_policy', 'nonce' );
		echo '<button type="submit" class="button">' . esc_html__( 'Create or open policy draft', 'syzenlabs-order-return-for-woocommerce' ) . '</button></form>';
	}
}
