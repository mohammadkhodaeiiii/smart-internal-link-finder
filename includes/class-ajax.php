<?php
/**
 * AJAX endpoints.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

use SmartInternalLinkFinder\Interfaces\ServiceInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Secure AJAX endpoints for scanning, caching and link management.
 */
final class Ajax implements ServiceInterface {

	/**
	 * Nonce action.
	 */
	public const NONCE_ACTION = 'silf_scan';

	/**
	 * Start scan action.
	 */
	public const ACTION_START = 'silf_start_scan';

	/**
	 * Continue scan action.
	 */
	public const ACTION_CONTINUE = 'silf_continue_scan';

	/**
	 * Cancel scan action.
	 */
	public const ACTION_CANCEL = 'silf_cancel_scan';

	/**
	 * Clear cache action.
	 */
	public const ACTION_CLEAR = 'silf_clear_cache';

	/**
	 * Refresh report action.
	 */
	public const ACTION_REFRESH = 'silf_refresh_report';

	/**
	 * Insert link action.
	 */
	public const ACTION_INSERT = 'silf_insert_link';

	/**
	 * Delete suggestion action.
	 */
	public const ACTION_DELETE = 'silf_delete_suggestion';

	/**
	 * Required capability.
	 */
	private const CAPABILITY = 'manage_options';

	/**
	 * Shared hook loader.
	 *
	 * @var Loader
	 */
	private Loader $loader;

	/**
	 * Scanner.
	 *
	 * @var Scanner
	 */
	private Scanner $scanner;

	/**
	 * Reporter.
	 *
	 * @var Reporter
	 */
	private Reporter $reporter;

	/**
	 * Storage abstraction.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Link manager.
	 *
	 * @var LinkManager
	 */
	private LinkManager $link_manager;

	/**
	 * Constructor.
	 *
	 * @param Loader      $loader       Shared hook loader.
	 * @param Scanner     $scanner      Scanner.
	 * @param Reporter    $reporter     Reporter.
	 * @param Database    $database     Storage abstraction.
	 * @param LinkManager $link_manager Link manager.
	 */
	public function __construct( Loader $loader, Scanner $scanner, Reporter $reporter, Database $database, LinkManager $link_manager ) {
		$this->loader       = $loader;
		$this->scanner      = $scanner;
		$this->reporter     = $reporter;
		$this->database     = $database;
		$this->link_manager = $link_manager;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_START, $this, 'start' );
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_CONTINUE, $this, 'continue_scan' );
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_CANCEL, $this, 'cancel' );
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_CLEAR, $this, 'clear_cache' );
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_REFRESH, $this, 'refresh' );
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_INSERT, $this, 'insert_link' );
		$this->loader->add_action( 'wp_ajax_' . self::ACTION_DELETE, $this, 'delete_suggestion' );
	}

	/**
	 * Start a new scan.
	 *
	 * @return void
	 */
	public function start(): void {
		$this->guard();

		if ( ! Helper::to_bool( Helper::get_setting( 'enabled', true ) ) ) {
			wp_send_json_error(
				array( 'message' => __( 'اسکنر در تنظیمات غیرفعال است.', 'smart-internal-link-finder' ) ),
				403
			);
		}

		wp_send_json_success( $this->scanner->start() );
	}

	/**
	 * Continue the current scan.
	 *
	 * @return void
	 */
	public function continue_scan(): void {
		$this->guard();

		wp_send_json_success( $this->scanner->process_batch() );
	}

	/**
	 * Cancel the current scan.
	 *
	 * @return void
	 */
	public function cancel(): void {
		$this->guard();

		wp_send_json_success( $this->scanner->cancel() );
	}

	/**
	 * Clear cached data.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		$this->guard();

		$this->database->clear_cache();

		wp_send_json_success(
			array( 'message' => __( 'کش پاک شد.', 'smart-internal-link-finder' ) )
		);
	}

	/**
	 * Return the latest report.
	 *
	 * @return void
	 */
	public function refresh(): void {
		$this->guard();

		wp_send_json_success(
			array(
				'stats'       => $this->reporter->get_last_report(),
				'suggestions' => $this->database->get_suggestions(),
				'orphans'     => $this->database->get_orphans(),
			)
		);
	}

	/**
	 * Insert a suggested link.
	 *
	 * @return void
	 */
	public function insert_link(): void {
		$this->guard();

		$source_id = isset( $_POST['source_id'] ) ? absint( wp_unslash( $_POST['source_id'] ) ) : 0;
		$target_id = isset( $_POST['target_id'] ) ? absint( wp_unslash( $_POST['target_id'] ) ) : 0;
		$keyword   = isset( $_POST['keyword'] ) ? sanitize_text_field( wp_unslash( $_POST['keyword'] ) ) : '';
		$suggestion_id = isset( $_POST['suggestion_id'] ) ? sanitize_text_field( wp_unslash( $_POST['suggestion_id'] ) ) : '';

		$suggestion = array();
		foreach ( $this->database->get_suggestions() as $item ) {
			if ( is_array( $item ) && ( $item['id'] ?? '' ) === $suggestion_id ) {
				$suggestion = $item;
				break;
			}
		}

		$result = $this->link_manager->insert_link( $source_id, $target_id, $keyword, $suggestion );

		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => (string) ( $result['message'] ?? '' ) ), 400 );
		}

		if ( '' !== $suggestion_id ) {
			$this->database->delete_suggestion( $suggestion_id );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Delete a suggestion.
	 *
	 * @return void
	 */
	public function delete_suggestion(): void {
		$this->guard();

		$suggestion_id = isset( $_POST['suggestion_id'] ) ? sanitize_text_field( wp_unslash( $_POST['suggestion_id'] ) ) : '';

		if ( '' === $suggestion_id ) {
			wp_send_json_error(
				array( 'message' => __( 'پیشنهاد نامعتبر است.', 'smart-internal-link-finder' ) ),
				400
			);
		}

		$deleted = $this->database->delete_suggestion( $suggestion_id );

		if ( ! $deleted ) {
			wp_send_json_error(
				array( 'message' => __( 'پیشنهاد یافت نشد.', 'smart-internal-link-finder' ) ),
				404
			);
		}

		wp_send_json_success(
			array( 'message' => __( 'پیشنهاد حذف شد.', 'smart-internal-link-finder' ) )
		);
	}

	/**
	 * Verify nonce and capability.
	 *
	 * @return void
	 */
	private function guard(): void {
		if ( ! check_ajax_referer( self::NONCE_ACTION, 'nonce', false ) ) {
			wp_send_json_error(
				array( 'message' => __( 'بررسی امنیتی ناموفق بود.', 'smart-internal-link-finder' ) ),
				403
			);
		}

		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_send_json_error(
				array( 'message' => __( 'شما اجازه انجام این کار را ندارید.', 'smart-internal-link-finder' ) ),
				403
			);
		}
	}
}
