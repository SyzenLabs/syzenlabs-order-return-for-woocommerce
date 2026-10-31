<?php
/** Protected evidence storage: no attachments, public URLs or caller-supplied paths. @package Syzerma */
namespace Syzerma\Photos;

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

// phpcs:disable WordPress.WP.AlternativeFunctions -- Private local evidence needs direct atomic filesystem access; FTP/HTTP storage is prohibited.

use Syzerma\Storage\ReturnRepository;
use Syzerma\Settings\Settings;
final class PhotoStorage {
	private $root;
	public function __construct( ?string $root = null ) {
		$this->root = rtrim( $root ?? ( defined( 'SYZERMA_PRIVATE_UPLOAD_DIR' ) ? SYZERMA_PRIVATE_UPLOAD_DIR : dirname( rtrim( ABSPATH, '/\\' ) ) . '/.syzerma-evidence-' . substr( hash( 'sha256', ABSPATH ), 0, 12 ) ), '/\\' );
	}
	public function hooks(): void {
		add_action( 'admin_post_syzerma_photo', array( $this, 'handleStream' ) );
		add_action( 'syzerma_photo_settings', array( $this, 'settingsNotice' ) );
	}
	public function settingsNotice(): void {
		echo '<p role="status">' . esc_html( $this->available() ? __( 'Private photo storage is available.', 'syzenlabs-order-return-for-woocommerce' ) : $this->notice() ) . '</p>';
	}
	public function handleStream(): void {
		// Read-only retrieval still requires the authenticated owner/staff check in stream().
		$id = isset( $_GET['photo'] ) ? absint( wp_unslash( $_GET['photo'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, resource authorization is mandatory in stream().
		$this->stream( $id, get_current_user_id() );
	}

	private function marker(): string {
		return 'syzerma:' . hash( 'sha256', realpath( ABSPATH ) . '|' . DB_NAME . '|' . $GLOBALS['wpdb']->prefix ); }
	private function safeRoot(): bool {
		if ( '' === $this->root || '/' !== substr( $this->root, 0, 1 ) || preg_match( '~(?:^|/)\.\.(?:/|$)~', $this->root ) ) {
			return false; }
		$walk = '';
		foreach ( explode( '/', $this->root ) as $part ) {
			if ( '' === $part ) {
					continue;
			} $walk .= '/' . $part;
			if ( is_link( $walk ) ) {
					return false; }
		}
		$parent = $this->root;
		while ( ! file_exists( $parent ) && dirname( $parent ) !== $parent ) {
			$parent = dirname( $parent ); }
		$resolved = realpath( $parent );
		$docroot  = realpath( sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ?? '' ) ) );
		if ( ! $resolved || ! $docroot ) {
			return false; }
		$candidate = $resolved . substr( $this->root, strlen( $parent ) );
		foreach ( array( $docroot, realpath( ABSPATH ), realpath( WP_CONTENT_DIR ) ) as $public ) {
			if ( $public && ( $candidate === $public || 0 === strpos( $candidate . '/', rtrim( $public, '/' ) . '/' ) ) ) {
				return false; }
		}
		return true;
	}
	public function available(): bool {
		if ( ! $this->safeRoot() ) {
			return false; }
		if ( ! is_dir( $this->root ) && ! wp_mkdir_p( $this->root ) ) {
			return false; }
		$marker = $this->root . '/.syzerma-owner';
		if ( is_link( $marker ) ) {
			return false; }
		if ( file_exists( $marker ) && $this->marker() !== trim( (string) file_get_contents( $marker ) ) ) {
			return false; }
		if ( ! file_exists( $marker ) && array_diff( scandir( $this->root ), array( '.', '..' ) ) ) {
			return false; }
		if ( ! file_exists( $marker ) && false === file_put_contents( $marker, $this->marker(), LOCK_EX ) ) {
			return false; }
		if ( ! is_dir( $this->root . '/staged' ) && ! wp_mkdir_p( $this->root . '/staged' ) ) {
			return false; }
		return ! is_link( $this->root . '/staged' ) && is_writable( $this->root ) && is_writable( $this->root . '/staged' );
	}
	public function notice(): string {
		return __( 'Photo uploads are unavailable. Configure SYZERMA_PRIVATE_UPLOAD_DIR to a writable, dedicated directory outside the web server document root. Returns can still be submitted without photos.', 'syzenlabs-order-return-for-woocommerce' ); }
	public static function normalize( array $files ): array {
		if ( isset( $files['photos']['name'] ) ) {
			$files = $files['photos']; }
		if ( isset( $files['name'] ) && is_array( $files['name'] ) ) {
			$normalized = array();
			foreach ( $files['name'] as $i => $name ) {
				$normalized[] = array(
					'name'     => $name,
					'tmp_name' => $files['tmp_name'][ $i ] ?? '',
					'error'    => $files['error'][ $i ] ?? UPLOAD_ERR_NO_FILE,
					'size'     => $files['size'][ $i ] ?? 0,
				); }
			$files = $normalized;
		}
		return array_values(
			array_filter(
				$files,
				static function ( $file ) {
					return is_array( $file ) && UPLOAD_ERR_NO_FILE !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE );
				}
			)
		);
	}
	/** @return array|\WP_Error */
	public function stage( array $files ) {
		$files = self::normalize( $files );
		if ( ! $files ) {
			return array(); }
		if ( ! ( new Settings() )->get()['uploads'] || ! $this->available() ) {
			return new \WP_Error( 'photos_unavailable', $this->notice() ); }
		if ( count( $files ) > 3 ) {
			return new \WP_Error( 'photos_count', __( 'Choose at most three photos.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$limit      = min( 2 * MB_IN_BYTES, wp_max_upload_size() );
		$post_limit = wp_convert_hr_to_bytes( ini_get( 'post_max_size' ) );
		$sum        = 0;
		foreach ( $files as $file ) {
			$sum += (int) ( $file['size'] ?? 0 ); }
		if ( $post_limit > 0 && $sum > $post_limit ) {
			return new \WP_Error( 'photos_size', __( 'The combined photos exceed the host upload limit.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$staged = array();
		require_once ABSPATH . 'wp-admin/includes/image.php';
		foreach ( $files as $index => $file ) {
			$path       = $file['tmp_name'] ?? '';
			$image      = is_string( $path ) && is_file( $path ) && ! is_link( $path ) ? wp_getimagesize( $path ) : false;
			$mime       = $image['mime'] ?? '';
			$extensions = array(
				'image/jpeg' => 'jpg',
				'image/png'  => 'png',
				'image/webp' => 'webp',
			);
			if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? -1 ) || ! $image || ! isset( $extensions[ $mime ] ) || (int) ( $file['size'] ?? 0 ) > $limit || filesize( $path ) > $limit || $image[0] < 1 || $image[1] < 1 || $image[0] * $image[1] > 20000000 || ( 'cli' !== PHP_SAPI && ! is_uploaded_file( $path ) ) ) {
				$this->discard( $staged );
				/* translators: %d: file position. */
				return new \WP_Error( 'photo_invalid', sprintf( __( 'Photo %d must be a valid JPEG, PNG or WebP within the size and pixel limits.', 'syzenlabs-order-return-for-woocommerce' ), $index + 1 ) );
			}
			$editor      = wp_get_image_editor( $path, array( 'methods' => array( 'save' ) ) );
			$token       = bin2hex( random_bytes( 24 ) ) . '.' . $extensions[ $mime ];
			$destination = $this->root . '/staged/' . $token;
			$saved       = is_wp_error( $editor ) ? $editor : $editor->save( $destination, $mime );
			if ( is_wp_error( $saved ) || ! is_file( $destination ) || filesize( $destination ) > $limit ) {
				if ( is_file( $destination ) ) {
					wp_delete_file( $destination ); }
				$this->discard( $staged );
				return new \WP_Error( 'photo_decode', __( 'This photo could not be processed safely. Try another image.', 'syzenlabs-order-return-for-woocommerce' ) );
			}
			chmod( $destination, 0600 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod -- Private files require restrictive permissions.
			$staged[] = array(
				'token'  => $token,
				'mime'   => $mime,
				'width'  => $image[0],
				'height' => $image[1],
			);
		}
		return $staged;
	}
	private function validToken( string $token ): bool {
		return (bool) preg_match( '/^[a-f0-9]{48}\.(jpg|png|webp)$/D', $token ); }
	/** @return array|\WP_Error */
	public function attach( int $return_id, array $staged ) {
		if ( ! $staged ) {
			return array(); }
		$request = ( new ReturnRepository() )->find( $return_id );
		if ( ! $request || ! $this->available() || count( $staged ) + count( get_post_meta( $return_id, '_syzerma_photo', false ) ) > 3 ) {
			$this->discard( $staged );
			return new \WP_Error( 'photo_attach', __( 'Photos could not be attached.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$ids = array();
		foreach ( $staged as $photo ) {
			$token  = $photo['token'] ?? '';
			$source = $this->root . '/staged/' . $token;
			$dest   = $this->root . '/' . $token;
			if ( ! $this->validToken( $token ) || is_link( $source ) || ! is_file( $source ) || file_exists( $dest ) || ! rename( $source, $dest ) ) {
				foreach ( $ids as $id ) {
					$this->delete( $id );
				} $this->discard( $staged );
				return new \WP_Error( 'photo_attach', __( 'Photos could not be attached.', 'syzenlabs-order-return-for-woocommerce' ) );
			}
			$photo['attached_at'] = time();
			$id                   = add_post_meta( $return_id, '_syzerma_photo', $photo );
			if ( ! $id ) {
				wp_delete_file( $dest );
				foreach ( $ids as $existing_id ) {
						$this->delete( $existing_id );
				} $this->discard( $staged );
				return new \WP_Error( 'photo_attach', __( 'Photos could not be attached.', 'syzenlabs-order-return-for-woocommerce' ) ); }
			$ids[] = (int) $id;
		}
		return $ids;
	}
	public function discard( array $staged ): void {
		if ( ! $this->available() ) {
			return; }
		foreach ( $staged as $photo ) {
			$token = $photo['token'] ?? '';
			if ( $this->validToken( $token ) ) {
				foreach ( array( '/staged/', '/' ) as $sub ) {
							$path = $this->root . $sub . $token;
					if ( is_file( $path ) && ! is_link( $path ) ) {
						wp_delete_file( $path ); }
				}
			}
		}
	}
	/** @return array|\WP_Error */
	public function describe( int $photo_id, int $viewer_id ) {
		$meta    = get_metadata_by_mid( 'post', $photo_id );
		$request = $meta && '_syzerma_photo' === $meta->meta_key ? ( new ReturnRepository() )->find( (int) $meta->post_id ) : null;
		if ( ! $request || ! $viewer_id || get_current_user_id() !== $viewer_id || ( $request->getCustomerId() !== $viewer_id && ! user_can( $viewer_id, 'manage_woocommerce' ) ) || ! $this->available() ) {
			return new \WP_Error( 'photo_not_found', __( 'Photo not found or access denied.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		$photo = $meta->meta_value;
		$token = $photo['token'] ?? '';
		$path  = $this->root . '/' . $token;
		if ( ! $this->validToken( $token ) || is_link( $path ) || ! is_file( $path ) || realpath( dirname( $path ) ) !== realpath( $this->root ) ) {
			return new \WP_Error( 'photo_not_found', __( 'Photo is unavailable.', 'syzenlabs-order-return-for-woocommerce' ) ); }
		return array(
			'path'      => $path,
			'mime'      => $photo['mime'],
			'return_id' => $request->getId(),
		);
	}
	public function stream( int $photo_id, int $viewer_id ): void {
		$photo = $this->describe( $photo_id, $viewer_id );
		nocache_headers();
		header( 'Cache-Control: private, no-store, max-age=0' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		if ( is_wp_error( $photo ) ) {
			status_header( 404 );
			exit; }
		header( 'Content-Type: ' . $photo['mime'] );
		header( 'Content-Disposition: inline; filename="evidence"' );
		header( 'Content-Length: ' . filesize( $photo['path'] ) );
		readfile( $photo['path'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- Validated private streaming, no public URL exists.
		exit;
	}
	public function delete( int $photo_id ): void {
		$meta = get_metadata_by_mid( 'post', $photo_id );
		if ( ! $meta || '_syzerma_photo' !== $meta->meta_key || 'syzerma_return' !== get_post_type( $meta->post_id ) || ! $this->available() ) {
			return; }
		$token = is_array( $meta->meta_value ) ? ( $meta->meta_value['token'] ?? '' ) : '';
		if ( ! $this->validToken( $token ) ) {
			return; }
		$candidate = $this->root . '/' . $token;
		if ( is_link( $candidate ) ) {
			return; }
		if ( $this->validToken( $token ) ) {
			$path = $this->root . '/' . $token;
			if ( is_file( $path ) && ! is_link( $path ) ) {
					wp_delete_file( $path ); }
		}
		if ( is_file( $candidate ) ) {
			return; }
		delete_metadata_by_mid( 'post', $photo_id );
	}
	public function ids( int $return_id ): array {
		global $wpdb;
	 // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Private repeated metadata IDs are not exposed by get_post_meta().
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT meta_id FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_syzerma_photo' ORDER BY meta_id LIMIT 3", $return_id ) ) );
	}
	/** Delete only generated regular files in an independently verified owned root. */
	public function purgeGeneratedFiles(): bool {
		if ( ! $this->available() ) {
			return false; }
		foreach ( array( '/staged', '' ) as $sub ) {
			foreach ( new \DirectoryIterator( $this->root . $sub ) as $entry ) {
				if ( ! $entry->isLink() && $entry->isFile() && $this->validToken( $entry->getFilename() ) ) {
					$path = $entry->getPathname();
					wp_delete_file( $path );
					if ( is_file( $path ) ) {
						return false; }
				}
			}
		}
		return true;
	}
	public function cleanupOrphans( bool $dry_run = false ): array {
		$eligible       = array();
		$eligible_count = 0;
		if ( ! $this->available() ) {
			return $eligible; }
		global $wpdb;
		foreach ( array( '/staged', '' ) as $sub ) {
			$key      = 'syzerma_orphan_cursor_' . substr( hash( 'sha256', $this->root . $sub ), 0, 24 );
			$iterator = new \DirectoryIterator( $this->root . $sub );
			$offset   = $dry_run ? 0 : max( 0, (int) get_option( $key, 0 ) );
			try {
				$iterator->seek( $offset );
			} catch ( \OutOfBoundsException $error ) {
				$iterator->rewind(); }
			$scanned = 0;
			while ( $iterator->valid() && $scanned++ < 1000 && $eligible_count < 100 ) {
				$token = $iterator->getFilename();
				if ( $this->validToken( $token ) && ! $iterator->isLink() && $iterator->isFile() && $iterator->getMTime() <= time() - DAY_IN_SECONDS ) {
					$used = false;
					if ( '' === $sub ) {
						// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Current reference check before deleting an old generated private file.
						$used = $wpdb->get_var( $wpdb->prepare( "SELECT m.meta_id FROM {$wpdb->postmeta} m JOIN {$wpdb->posts} p ON p.ID=m.post_id WHERE p.post_type='syzerma_return' AND m.meta_key='_syzerma_photo' AND m.meta_value LIKE %s LIMIT 1", '%' . $wpdb->esc_like( $token ) . '%' ) );
					}
					if ( ! $used ) {
						$eligible[] = $token;
						++$eligible_count;
						if ( ! $dry_run ) {
							wp_delete_file( $iterator->getPathname() ); }
					}
				}
				$iterator->next();
			}
			// Directory changes can shift offsets; wrap at EOF so skipped entries are revisited.
			if ( ! $dry_run ) {
				update_option( $key, $iterator->valid() ? (int) $iterator->key() : 0, false ); }
			if ( $eligible_count >= 100 ) {
				break; }
		}
		return $eligible;
	}
}
