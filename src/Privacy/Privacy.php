<?php
/** WordPress privacy tools, bounded terminal retention and disclosure. @package Syzerma */
namespace Syzerma\Privacy;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Syzerma\Storage\ReturnRepository;
use Syzerma\Storage\OperationStore;
use Syzerma\Domain\ReturnQuery;
use Syzerma\Photos\PhotoStorage;
final class Privacy {
	public function hooks(): void {
		add_filter( 'wp_privacy_personal_data_exporters', array( $this, 'exporters' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( $this, 'erasers' ) );
		add_action( 'admin_init', array( $this, 'disclosure' ) );
		add_action( 'init', array( $this, 'schedule' ) );
		add_action( 'syzerma_retention', array( $this, 'cleanup' ) );
	}
	public function exporters( array $items ): array {
		$items['syzerma'] = array(
			'exporter_friendly_name' => __( 'Order returns', 'syzenlabs-order-return-for-woocommerce' ),
			'callback'               => array( $this, 'export' ),
		);
		return $items; }
	public function erasers( array $items ): array {
		$items['syzerma'] = array(
			'eraser_friendly_name' => __( 'Order returns', 'syzenlabs-order-return-for-woocommerce' ),
			'callback'             => array( $this, 'erase' ),
		);
		return $items; }
	public function disclosure(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content( __( 'Syzenlabs Order Return for WooCommerce', 'syzenlabs-order-return-for-woocommerce' ), wpautop( esc_html__( 'We store return requests linked to the owning account and order, product and reason snapshots, customer notes, status/audit history and optional private photos. Authorized staff may add internal notes. Emails use the store’s configured mail service. No telemetry or external return service is used. The default terminal evidence/notes retention is 180 days and can be changed or disabled. Open returns and unresolved payments are protected. Minimal financial linkage is retained; WooCommerce accounting data is handled separately. WordPress privacy tools export customer-visible data and can anonymize resolved returns. Hosting backups require separate retention and erasure procedures.', 'syzenlabs-order-return-for-woocommerce' ) ) );
		}
	}
	public function schedule(): void {
		if ( \Syzerma\Installer::ready() && ! wp_next_scheduled( 'syzerma_retention' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'syzerma_retention' ); } }
	private function ownedPage( string $email, int $page ) {
		$user = get_user_by( 'email', sanitize_email( $email ) );
		return $user ? ( new ReturnRepository() )->query(
			new ReturnQuery(
				array(
					'customer_id' => $user->ID,
					'page'        => max( 1, $page ),
					'per_page'    => 20,
				)
			)
		) : null;
	}
	/** Invoked by WordPress after the privacy request's email verification and administrative authorization. */
	public function export( string $email, int $page = 1 ): array {
		$results = $this->ownedPage( $email, $page );
		$data    = array();
		if ( ! $results ) {
			return array(
				'data' => array(),
				'done' => true,
			); }
		foreach ( $results->getItems() as $request ) {
			$fields   = array(
				array(
					'name'  => __( 'Return ID', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => $request->getDisplayId(),
				),
				array(
					'name'  => __( 'Order ID', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => $request->getOrderId(),
				),
				array(
					'name'  => __( 'Status', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => \Syzerma\Support\Labels::status( $request->getStatus() ),
				),
				array(
					'name'  => __( 'Reason', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => $request->get( 'reason_label' ),
				),
				array(
					'name'  => __( 'Customer notes', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => $request->get( 'notes' ),
				),
				array(
					'name'  => __( 'Resolution', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => $request->getResolution() . ' ' . $request->get( 'rejection_reason', '' ),
				),
			);
			$fields[] = array(
				'name'  => __( 'Customer snapshot', 'syzenlabs-order-return-for-woocommerce' ),
				'value' => $request->get( 'customer_name' ) . ' · ' . $request->get( 'customer_email' ),
			);
			$fields[] = array(
				'name'  => __( 'Created / updated UTC', 'syzenlabs-order-return-for-woocommerce' ),
				'value' => gmdate( 'Y-m-d H:i:s', (int) $request->get( 'created_at' ) ) . ' / ' . gmdate( 'Y-m-d H:i:s', (int) $request->get( 'updated_at' ) ),
			);
			$fields[] = array(
				'name'  => __( 'Financial linkage', 'syzenlabs-order-return-for-woocommerce' ),
				'value' => $request->get( 'currency' ) . ' · ' . $request->getRefundId() . ' · ' . $request->get( 'refund_mode', '' ),
			);

			foreach ( $request->getItems() as $item ) {
				$fields[] = array(
					'name'  => __( 'Returned product', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => wc_format_decimal( $item['quantity'], false, true ) . ' × ' . $item['name'],
				); }
			foreach ( ( new ReturnRepository() )->events( $request->getId(), true ) as $event ) {
				$fields[] = array(
					'name'  => __( 'Public event', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => $event['created_at'] . ' UTC · ' . $event['to_status'] . ' · ' . $event['note'],
				); }
			foreach ( $this->photoIds( $request->getId() ) as $id ) {
				$fields[] = array(
					'name'  => __( 'Private photo reference', 'syzenlabs-order-return-for-woocommerce' ),
					'value' => add_query_arg(
						array(
							'action' => 'syzerma_photo',
							'photo'  => $id,
						),
						admin_url( 'admin-post.php' )
					),
				); }
			$data[] = array(
				'group_id'    => 'syzerma_returns',
				'group_label' => __( 'Order returns', 'syzenlabs-order-return-for-woocommerce' ),
				'item_id'     => 'syzerma-' . $request->getId(),
				'data'        => $fields,
			);
		}
		return array(
			'data' => $data,
			'done' => $page * 20 >= $results->getTotal(),
		);
	}
	public function erase( string $email, int $page = 1 ): array {
		$user = get_user_by( 'email', sanitize_email( $email ) );
		if ( ! $user ) {
			return array(
				'items_removed'  => false,
				'items_retained' => false,
				'messages'       => array(),
				'done'           => true,
			); }
		$cursor_key = 'syzerma_erasure_' . get_current_user_id() . '_' . hash( 'sha256', strtolower( $email ) );
		$after      = 1 === $page ? 0 : (int) get_transient( $cursor_key );
		$results    = ( new ReturnRepository() )->query(
			new ReturnQuery(
				array(
					'customer_id' => $user->ID,
					'per_page'    => 20,
					'page'        => 1,
					'after_id'    => $after,
					'orderby'     => 'ID',
					'order'       => 'ASC',
				)
			)
		);
		$removed    = false;
		$retained   = false;
		$messages   = array();
		foreach ( $results->getItems() as $request ) {
			$after = max( $after, $request->getId() );
			if ( ! in_array( $request->getStatus(), array( 'rejected', 'completed' ), true ) || ( new OperationStore() )->active( $request->getOrderId() ) ) {
				$retained = true;
				continue; }
			if ( $this->anonymize( $request->getId() ) ) {
				$removed = true;
			} else {
					$retained = true; }
		}
		$done = count( $results->getItems() ) < 20;
		if ( $done ) {
			delete_transient( $cursor_key );
		} else {
			set_transient( $cursor_key, $after, HOUR_IN_SECONDS ); }
		if ( $retained ) {
			$messages[] = __( 'Open/unresolved returns or unavailable private storage require staff review before erasure. WooCommerce orders and financial records are preserved.', 'syzenlabs-order-return-for-woocommerce' ); }
		return array(
			'items_removed'  => $removed,
			'items_retained' => $retained,
			'messages'       => $messages,
			'done'           => $done,
		);
	}

	private function photoIds( int $return_id ): array {
		return ( new PhotoStorage() )->ids( $return_id ); }
	public function anonymize( int $return_id ): bool {
		$repo    = new ReturnRepository();
		$request = $repo->find( $return_id );
		if ( ! $request ) {
			return false; }
		$locks = new \Syzerma\Storage\OrderLock();
		$lock  = $locks->acquire( $request->getOrderId() );
		if ( is_wp_error( $lock ) ) {
			return false; }
		try {
			$request = $repo->find( $return_id );
			if ( ! $request || ! in_array( $request->getStatus(), array( 'rejected', 'completed' ), true ) || ( new OperationStore() )->active( $request->getOrderId() ) ) {
				return false; }
			$storage = new PhotoStorage();
			$ids     = $this->photoIds( $return_id );
			if ( $ids && ! $storage->available() ) {
				return false; }
			foreach ( $ids as $id ) {
				$storage->delete( $id );
				if ( get_metadata_by_mid( 'post', $id ) ) {
						return false; }
			}
			$result = \Syzerma\Storage\Database::transaction(
				static function () use ( $repo, $request, $return_id ) {
					\Syzerma\Storage\Database::check(
						wp_update_post(
							array(
								'ID'           => $return_id,
								'post_author'  => 0,
								'post_content' => '',
								'post_title'   => 'Return ' . $request->getOrderId(),
							),
							true
						)
					);
					$repo->update(
						$request,
						array(
							'customer_id'      => 0,
							'customer_name'    => '',
							'customer_email'   => '',
							'instructions'     => '',
							'address'          => '',
							'resolution'       => '',
							'rejection_reason' => '',
							'anonymized_at'    => time(),
						)
					);
					$repo->scrubEvents( $return_id );
					\Syzerma\Storage\Database::check( update_post_meta( $return_id, '_syzerma_anonymized', 1 ) );
					return true;
				}
			);
			return ! is_wp_error( $result );
		} finally {
			$locks->release( $lock ); }
	}

	public function cleanup( bool $dry_run = false ): array {
		$days      = ( new \Syzerma\Settings\Settings() )->get()['retention_days'];
		$eligible  = array();
		$cleaned   = array();
		$protected = array();
		if ( $days ) {
			$cutoff = time() - $days * DAY_IN_SECONDS;
			$query  = new \WP_Query(
				array(
					'post_type'      => 'syzerma_return',
					'post_status'    => array( 'syzerma_rejected', 'syzerma_completed' ),
					'posts_per_page' => 100,
					'fields'         => 'ids',
					'orderby'        => 'ID',
					'order'          => 'ASC',
					'no_found_rows'  => true,
					'date_query'     => array(
						array(
							'column'    => 'post_modified_gmt',
							'before'    => gmdate( 'Y-m-d H:i:s', $cutoff ),
							'inclusive' => true,
						),
					),
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded scheduled terminal cleanup, never an order-table query.
						array(
							'key'     => '_syzerma_anonymized',
							'compare' => 'NOT EXISTS',
						),
					),
				)
			); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Bounded daily terminal-record cleanup.
			foreach ( $query->posts as $id ) {
				$request = ( new ReturnRepository() )->find( $id );
				if ( (int) $request->get( 'updated_at' ) > $cutoff || ( new OperationStore() )->active( $request->getOrderId() ) ) {
					$protected[] = $id;
					continue; }
				$eligible[] = $id;
				if ( ! $dry_run && $this->anonymize( $id ) ) {
					$cleaned[] = $id; }
			}
		}
		$orphans = ( new PhotoStorage() )->cleanupOrphans( $dry_run );
		return array(
			'eligible'     => $eligible,
			'cleaned'      => $cleaned,
			'protected'    => $protected,
			'orphan_files' => $orphans,
		);
	}
}
