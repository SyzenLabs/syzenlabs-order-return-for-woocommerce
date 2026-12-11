<?php
/** Authenticated adapters for the React staff workspace. @package Syzerma */
namespace Syzerma\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Syzerma\Domain\ReturnQuery;
use Syzerma\Settings\Settings;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Support\Labels;

final class Rest {
	public function hooks(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		foreach ( array(
			'/bootstrap'                           => array( 'GET', 'bootstrap' ),
			'/returns'                             => array( 'GET', 'returns' ),
			'/returns/(?P<id>[1-9][0-9]*)'         => array( 'GET', 'detail' ),
			'/returns/(?P<id>[1-9][0-9]*)/actions' => array( 'POST', 'action' ),
			'/bulk'                                => array( 'POST', 'bulk' ),
			'/settings'                            => array( 'POST', 'settings' ),
		) as $path => $route ) {
			register_rest_route(
				'syzerma/v1',
				'/admin' . $path,
				array(
					'methods'             => $route[0],
					'callback'            => array( $this, $route[1] ),
					'permission_callback' => array( $this, 'permission' ),
				)
			);
		}
	}

	public function permission(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/** Translate service errors to meaningful HTTP responses. */
	private function result( $value ) {
		if ( is_wp_error( $value ) ) {
			$code   = $value->get_error_code();
			$status = 'permission' === $code ? 403 : ( 'not_found' === $code ? 404 : ( in_array( $code, array( 'stale', 'busy', 'operation' ), true ) ? 409 : 400 ) );
			$value->add_data( array( 'status' => $status ) );
		}
		return $value;
	}

	private function invalid(): \WP_Error {
		return new \WP_Error( 'invalid_input', __( 'Check the supplied values and try again.', 'syzenlabs-order-return-for-woocommerce' ), array( 'status' => 400 ) );
	}

	public function bootstrap(): array {
		$counts = array();
		$posts  = wp_count_posts( 'syzerma_return' );
		foreach ( ReturnRepository::statuses() as $status ) {
			$counts[ $status ] = (int) ( $posts->{ 'syzerma_' . $status } ?? 0 );
		}
		ob_start();
		do_action( 'syzerma_photo_settings' );
		$storage = ob_get_clean();
		ob_start();
		do_action( 'syzerma_policy_settings' );
		$policy = ob_get_clean();
		return array(
			'counts'       => $counts,
			'statuses'     => Labels::statuses(),
			'settings'     => ( new Settings() )->get(),
			'timezone'     => wp_timezone_string(),
			'store'        => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'storage_html' => $storage,
			'policy_html'  => $policy,
			'urls'         => array(
				'emails' => admin_url( 'admin.php?page=wc-settings&tab=email' ),
				'export' => admin_url( 'export-personal-data.php' ),
				'erase'  => admin_url( 'erase-personal-data.php' ),
				'orders' => wc_get_container()->get( \Automattic\WooCommerce\Internal\Admin\Orders\PageController::class )->get_orders_url(),
			),
		);
	}

	public function returns( \WP_REST_Request $request ) {
		$filters = array();
		foreach ( array( 'status', 'search', 'orderby', 'order' ) as $key ) {
			$value = $request->get_param( $key );
			if ( null !== $value ) {
				if ( ! is_string( $value ) || strlen( $value ) > 200 ) {
					return $this->invalid();
				}
				$filters[ $key ] = sanitize_text_field( $value );
			}
		}
		if ( ! in_array( $filters['status'] ?? '', array_merge( array( '' ), ReturnRepository::statuses() ), true ) || ! in_array( $filters['orderby'] ?? 'ID', array( 'ID', 'date' ), true ) || ! in_array( $filters['order'] ?? 'DESC', array( 'ASC', 'DESC' ), true ) ) {
			return $this->invalid();
		}
		foreach ( array( 'page', 'per_page', 'order_id', 'customer_id' ) as $key ) {
			$value = $request->get_param( $key );
			if ( null !== $value && '' !== $value ) {
				if ( ! is_scalar( $value ) || ! ctype_digit( (string) $value ) || (int) $value < 1 || ( 'per_page' === $key && (int) $value > 100 ) ) {
					return $this->invalid();
				}
				$filters[ $key ] = (int) $value;
			}
		}
		$page  = ( new ReturnRepository() )->query( new ReturnQuery( $filters ) );
		$items = array();
		foreach ( $page->getItems() as $item ) {
			$items[] = array(
				'id'             => $item->getId(),
				'display_id'     => $item->getDisplayId(),
				'order_id'       => $item->getOrderId(),
				'customer_id'    => $item->getCustomerId(),
				'customer_name'  => $item->get( 'customer_name' ),
				'customer_email' => $item->get( 'customer_email' ),
				'status'         => $item->getStatus(),
				'version'        => $item->getVersion(),
				'created_at'     => $item->get( 'created_at' ),
				'created_label'  => Labels::date( (int) $item->get( 'created_at' ) ),
				'reason'         => $item->get( 'reason_label' ),
				'items'          => $item->getItems(),
			);
		}
		return array(
			'items'    => $items,
			'total'    => $page->getTotal(),
			'page'     => $filters['page'] ?? 1,
			'per_page' => $filters['per_page'] ?? 20,
		);
	}

	public function detail( \WP_REST_Request $request ) {
		$view = ( new Detail() )->view( (int) $request->get_url_params()['id'], get_current_user_id() );
		if ( is_wp_error( $view ) ) {
			return $this->result( $view );
		}
		$view['created_label'] = Labels::date( (int) $view['created_at'] );
		// Native financial adapters retain their user-bound preview and action nonces.
		$preview = $request->get_param( 'preview' );
		if ( null !== $preview && ( ! is_string( $preview ) || strlen( $preview ) > 200 ) ) {
			return $this->invalid();
		}
		ob_start();
		do_action( 'syzerma_staff_refund_panel', $view, $preview ?? '' );
		$view['refund_html'] = ob_get_clean();
		ob_start();
		do_action( 'syzerma_communication_panel', $view['id'] );
		$view['communications_html'] = ob_get_clean();
		foreach ( $view['events'] as &$event ) {
			$event['date_label'] = Labels::date( (int) strtotime( $event['created_at'] . ' UTC' ) );
		}
		unset( $event );
		return $view;
	}

	public function action( \WP_REST_Request $request ) {
		$input  = $request->get_params();
		$target = $input['target'] ?? '';
		if ( ! is_string( $target ) || ! in_array( $target, array( 'approved', 'rejected', 'received', 'completed', 'note' ), true ) ) {
			return $this->invalid();
		}
		foreach ( array( 'note', 'reason', 'resolution' ) as $field ) {
			if ( isset( $input[ $field ] ) && ( ! is_string( $input[ $field ] ) || mb_strlen( $input[ $field ] ) > 5000 ) ) {
				return $this->invalid();
			}
		}
		if ( 'note' !== $target && ( ! isset( $input['version'] ) || ! is_scalar( $input['version'] ) || ! ctype_digit( (string) $input['version'] ) || (int) $input['version'] < 1 ) ) {
			return $this->invalid();
		}
		$input['return_id'] = (int) $request->get_url_params()['id'];
		$input['nonce']     = wp_create_nonce( 'syzerma_action_' . $input['return_id'] . '_' . $target );
		$result             = ( new Actions() )->command( $input, get_current_user_id() );
		return is_wp_error( $result ) ? $this->result( $result ) : array( 'success' => true );
	}

	public function bulk( \WP_REST_Request $request ) {
		$input = $request->get_params();
		if ( ! is_array( $input['versions'] ?? null ) || ! is_array( $input['returns'] ?? null ) || ! is_string( $input['bulk_action'] ?? null ) || ! is_scalar( $input['confirmed'] ?? '' ) ) {
			return $this->invalid();
		}
		foreach ( $input['returns'] as $id ) {
			if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || (int) $id < 1 || ! isset( $input['versions'][ $id ] ) || ! is_scalar( $input['versions'][ $id ] ) || ! ctype_digit( (string) $input['versions'][ $id ] ) ) {
				return $this->invalid();
			}
		}
		$input['nonce'] = wp_create_nonce( 'syzerma_bulk' );
		return $this->result( ( new Actions() )->bulk( $input, get_current_user_id() ) );
	}

	public function settings( \WP_REST_Request $request ) {
		$input   = $request->get_params();
		$allowed = array( 'days', 'basis', 'statuses', 'reasons_text', 'address', 'instructions', 'uploads', 'retention_days', 'delete_data' );
		$input   = array_intersect_key( $input, array_flip( $allowed ) );
		foreach ( $input as $key => $value ) {
			if ( 'statuses' === $key ? ! is_array( $value ) : ! is_scalar( $value ) ) {
				return $this->invalid();
			}
		}
		foreach ( array( 'reasons_text', 'address', 'instructions', 'basis' ) as $key ) {
			if ( isset( $input[ $key ] ) && ! is_string( $input[ $key ] ) ) {
				return $this->invalid();
			}
		}
		if ( isset( $input['reasons_text'] ) && strlen( $input['reasons_text'] ) > 6000 ) {
			return $this->invalid();
		}
		if ( isset( $input['statuses'] ) && array_filter(
			$input['statuses'],
			static function ( $value ) {
				return ! is_string( $value ); }
		) ) {
			return $this->invalid();
		}
		return $this->result( ( new Settings() )->save( $input ) );
	}
}
