<?php
/**
 * Admin menus and page rendering.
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
 * Registers the native admin menu and renders plugin views.
 */
final class Admin implements ServiceInterface {

	/**
	 * Top-level menu slug.
	 */
	public const MENU_SLUG = 'smart-internal-link-finder';

	/**
	 * Suggestions page slug.
	 */
	public const SUGGESTIONS_SLUG = 'smart-internal-link-finder-suggestions';

	/**
	 * Orphan pages slug.
	 */
	public const ORPHANS_SLUG = 'smart-internal-link-finder-orphans';

	/**
	 * Reports page slug.
	 */
	public const REPORTS_SLUG = 'smart-internal-link-finder-reports';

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
	 * Constructor.
	 *
	 * @param Loader   $loader   Shared hook loader.
	 * @param Reporter $reporter Reporter.
	 * @param Database $database Storage abstraction.
	 */
	public function __construct( Loader $loader, Reporter $reporter, Database $database ) {
		$this->loader   = $loader;
		$this->reporter = $reporter;
		$this->database = $database;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->loader->add_action( 'admin_menu', $this, 'register_menu' );
	}

	/**
	 * Register admin menu and submenus.
	 *
	 * @return void
	 */
	public function register_menu(): void {
		add_menu_page(
			__( 'لینک‌ساز داخلی هوشمند', 'smart-internal-link-finder' ),
			__( 'لینک‌ساز داخلی هوشمند', 'smart-internal-link-finder' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_dashboard' ),
			'dashicons-admin-links',
			82
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'پیشخوان', 'smart-internal-link-finder' ),
			__( 'پیشخوان', 'smart-internal-link-finder' ),
			self::CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'پیشنهادها', 'smart-internal-link-finder' ),
			__( 'پیشنهادها', 'smart-internal-link-finder' ),
			self::CAPABILITY,
			self::SUGGESTIONS_SLUG,
			array( $this, 'render_suggestions' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'صفحات یتیم', 'smart-internal-link-finder' ),
			__( 'صفحات یتیم', 'smart-internal-link-finder' ),
			self::CAPABILITY,
			self::ORPHANS_SLUG,
			array( $this, 'render_orphans' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'گزارش‌ها', 'smart-internal-link-finder' ),
			__( 'گزارش‌ها', 'smart-internal-link-finder' ),
			self::CAPABILITY,
			self::REPORTS_SLUG,
			array( $this, 'render_reports' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			__( 'تنظیمات', 'smart-internal-link-finder' ),
			__( 'تنظیمات', 'smart-internal-link-finder' ),
			self::CAPABILITY,
			Settings::PAGE,
			array( $this, 'render_settings' )
		);
	}

	/**
	 * Render the Dashboard page.
	 *
	 * @return void
	 */
	public function render_dashboard(): void {
		$this->guard();

		$report          = $this->reporter->get_last_report();
		$has_active_scan = $this->database->has_active_scan();
		$enabled         = Helper::to_bool( Helper::get_setting( 'enabled', true ) );
		$post_types      = Helper::sanitize_post_types( Helper::get_setting( 'post_types', array() ) );
		$suggestions_url = $this->page_url( self::SUGGESTIONS_SLUG );
		$orphans_url     = $this->page_url( self::ORPHANS_SLUG );
		$reports_url     = $this->page_url( self::REPORTS_SLUG );
		$settings_url    = $this->page_url( Settings::PAGE );

		$this->view(
			'dashboard',
			compact( 'report', 'has_active_scan', 'enabled', 'post_types', 'suggestions_url', 'orphans_url', 'reports_url', 'settings_url' )
		);
	}

	/**
	 * Render the Suggestions page.
	 *
	 * @return void
	 */
	public function render_suggestions(): void {
		$this->guard();

		$suggestions = $this->database->get_suggestions();
		$search      = isset( $_GET['silf_search'] ) ? sanitize_text_field( wp_unslash( $_GET['silf_search'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$min_rel     = isset( $_GET['silf_min_rel'] ) ? absint( wp_unslash( $_GET['silf_min_rel'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$suggestions = $this->filter_suggestions(
			$suggestions,
			$search,
			$min_rel
		);

		$this->view( 'suggestions', compact( 'suggestions', 'search', 'min_rel' ) );
	}

	/**
	 * Render the Orphan Pages page.
	 *
	 * @return void
	 */
	public function render_orphans(): void {
		$this->guard();

		$orphans         = $this->database->get_orphans();
		$suggestions_url = $this->page_url( self::SUGGESTIONS_SLUG );

		$this->view( 'orphan-pages', compact( 'orphans', 'suggestions_url' ) );
	}

	/**
	 * Render the Reports page.
	 *
	 * @return void
	 */
	public function render_reports(): void {
		$this->guard();

		$report       = $this->reporter->get_last_report();
		$dashboard_url = $this->page_url( self::MENU_SLUG );

		$this->view( 'reports', compact( 'report', 'dashboard_url' ) );
	}

	/**
	 * Render the Settings page.
	 *
	 * @return void
	 */
	public function render_settings(): void {
		$this->guard();

		$reset_url = wp_nonce_url(
			add_query_arg( 'action', Settings::RESET_ACTION, admin_url( 'admin-post.php' ) ),
			Settings::RESET_ACTION
		);

		$notice = isset( $_GET['silf_notice'] ) ? sanitize_key( wp_unslash( $_GET['silf_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$this->view( 'settings', compact( 'reset_url', 'notice' ) );
	}

	/**
	 * Render an admin notice partial.
	 *
	 * @param string $type    Notice type.
	 * @param string $message Message text.
	 * @return void
	 */
	public function render_notice( string $type, string $message ): void {
		$partial = SILF_PATH . 'admin/partials/notice.php';

		if ( is_readable( $partial ) ) {
			require $partial;
		}
	}

	/**
	 * Include an admin view template.
	 *
	 * @param string               $name View name.
	 * @param array<string, mixed> $vars Template variables.
	 * @return void
	 */
	private function view( string $name, array $vars = array() ): void {
		$file = SILF_PATH . 'admin/views/' . sanitize_file_name( $name ) . '.php';

		if ( ! is_readable( $file ) ) {
			return;
		}

		$admin = $this;

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		extract( $vars, EXTR_SKIP );

		require $file;
	}

	/**
	 * Build an admin page URL.
	 *
	 * @param string $slug Page slug.
	 * @return string
	 */
	private function page_url( string $slug ): string {
		return add_query_arg( 'page', $slug, admin_url( 'admin.php' ) );
	}

	/**
	 * Filter suggestions for the admin table.
	 *
	 * @param array<int, array<string, mixed>> $suggestions Suggestions.
	 * @param string                           $search      Search query.
	 * @param int                              $min_rel     Minimum relevance.
	 * @return array<int, array<string, mixed>>
	 */
	private function filter_suggestions( array $suggestions, string $search, int $min_rel ): array {
		$search = Helper::normalize_keyword( $search );

		return array_values(
			array_filter(
				$suggestions,
				static function ( $item ) use ( $search, $min_rel ): bool {
					if ( ! is_array( $item ) ) {
						return false;
					}

					if ( $min_rel > 0 && (int) ( $item['relevance'] ?? 0 ) < $min_rel ) {
						return false;
					}

					if ( '' === $search ) {
						return true;
					}

					$haystack = Helper::normalize_keyword(
						(string) ( $item['keyword'] ?? '' ) . ' ' .
						(string) ( $item['source_title'] ?? '' ) . ' ' .
						(string) ( $item['target_title'] ?? '' )
					);

					return false !== strpos( $haystack, $search );
				}
			)
		);
	}

	/**
	 * Ensure the current user may view plugin pages.
	 *
	 * @return void
	 */
	private function guard(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'شما اجازه دسترسی به این صفحه را ندارید.', 'smart-internal-link-finder' ) );
		}
	}
}
