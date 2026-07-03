<?php
/**
 * Admin asset registration and enqueueing.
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
 * Registers and enqueues admin assets on plugin screens only.
 */
final class Assets implements ServiceInterface {

	/**
	 * Admin handle prefix.
	 */
	private const HANDLE = 'smart-internal-link-finder';

	/**
	 * Shared hook loader.
	 *
	 * @var Loader
	 */
	private Loader $loader;

	/**
	 * Constructor.
	 *
	 * @param Loader $loader Shared hook loader.
	 */
	public function __construct( Loader $loader ) {
		$this->loader = $loader;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->loader->add_action( 'admin_enqueue_scripts', $this, 'enqueue_admin', 10, 1 );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin( string $hook_suffix ): void {
		if ( ! $this->is_plugin_screen( $hook_suffix ) ) {
			return;
		}

		wp_enqueue_style(
			self::HANDLE . '-admin',
			SILF_URL . 'assets/css/admin.css',
			array(),
			$this->asset_version( 'assets/css/admin.css' )
		);

		wp_enqueue_script(
			self::HANDLE . '-admin',
			SILF_URL . 'assets/js/admin.js',
			array(),
			$this->asset_version( 'assets/js/admin.js' ),
			array( 'in_footer' => true )
		);

		wp_enqueue_script(
			self::HANDLE . '-scanner',
			SILF_URL . 'assets/js/scanner.js',
			array(),
			$this->asset_version( 'assets/js/scanner.js' ),
			array( 'in_footer' => true )
		);

		wp_localize_script( self::HANDLE . '-scanner', 'silfScan', $this->script_data() );
	}

	/**
	 * Build scanner script data.
	 *
	 * @return array<string, mixed>
	 */
	private function script_data(): array {
		return array(
			'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( Ajax::NONCE_ACTION ),
			'actions'  => array(
				'start'    => Ajax::ACTION_START,
				'continue' => Ajax::ACTION_CONTINUE,
				'cancel'   => Ajax::ACTION_CANCEL,
				'clear'    => Ajax::ACTION_CLEAR,
				'refresh'  => Ajax::ACTION_REFRESH,
				'insert'   => Ajax::ACTION_INSERT,
				'delete'   => Ajax::ACTION_DELETE,
			),
			'autoScan' => Helper::to_bool( Helper::get_setting( 'auto_scan', false ) ),
			'i18n'     => array(
				'starting'    => __( 'در حال آغاز اسکن…', 'smart-internal-link-finder' ),
				'scanning'    => __( 'در حال اسکن…', 'smart-internal-link-finder' ),
				'analyzing'   => __( 'در حال تحلیل لینک‌ها…', 'smart-internal-link-finder' ),
				'complete'    => __( 'اسکن کامل شد.', 'smart-internal-link-finder' ),
				'cancelled'   => __( 'اسکن لغو شد.', 'smart-internal-link-finder' ),
				'error'       => __( 'خطایی رخ داد. لطفاً دوباره تلاش کنید.', 'smart-internal-link-finder' ),
				'confirm'     => __( 'آیا مطمئن هستید؟', 'smart-internal-link-finder' ),
				'cleaveWarn'  => __( 'یک اسکن در حال انجام است. خروج آن را متوقف می‌کند.', 'smart-internal-link-finder' ),
				'cacheClear'  => __( 'کش پاک شد.', 'smart-internal-link-finder' ),
				'posts'       => __( 'نوشته', 'smart-internal-link-finder' ),
				'inserted'    => __( 'لینک درج شد.', 'smart-internal-link-finder' ),
				'deleted'     => __( 'پیشنهاد حذف شد.', 'smart-internal-link-finder' ),
				'insertFail'  => __( 'درج لینک ممکن نشد.', 'smart-internal-link-finder' ),
			),
		);
	}

	/**
	 * Whether the current screen belongs to this plugin.
	 *
	 * @param string $hook_suffix Hook suffix.
	 * @return bool
	 */
	private function is_plugin_screen( string $hook_suffix ): bool {
		return false !== strpos( $hook_suffix, 'smart-internal-link-finder' );
	}

	/**
	 * Resolve asset version.
	 *
	 * @param string $relative_path Path relative to plugin root.
	 * @return string
	 */
	private function asset_version( string $relative_path ): string {
		$absolute = SILF_PATH . ltrim( $relative_path, '/' );

		if ( ( defined( 'WP_DEBUG' ) && WP_DEBUG ) && is_readable( $absolute ) ) {
			$mtime = filemtime( $absolute );

			if ( false !== $mtime ) {
				return (string) $mtime;
			}
		}

		return SILF_VERSION;
	}
}
