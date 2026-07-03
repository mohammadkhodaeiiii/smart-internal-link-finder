<?php
/**
 * Settings registration and Settings API integration.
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
 * Registers plugin settings with the WordPress Settings API.
 */
final class Settings implements ServiceInterface {

	/**
	 * Settings page identifier.
	 */
	public const PAGE = 'smart-internal-link-finder-settings';

	/**
	 * Settings group name.
	 */
	public const OPTION_GROUP = 'silf_settings_group';

	/**
	 * Reset action name.
	 */
	public const RESET_ACTION = 'silf_reset_settings';

	/**
	 * General section ID.
	 */
	private const SECTION_GENERAL = 'silf_section_general';

	/**
	 * Performance section ID.
	 */
	private const SECTION_PERFORMANCE = 'silf_section_performance';

	/**
	 * Required capability.
	 */
	public const CAPABILITY = 'manage_options';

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
		$this->loader->add_action( 'admin_init', $this, 'register_settings' );
		$this->loader->add_action( 'admin_post_' . self::RESET_ACTION, $this, 'handle_reset' );
	}

	/**
	 * Register the setting, sections and fields.
	 *
	 * @return void
	 */
	public function register_settings(): void {
		register_setting(
			self::OPTION_GROUP,
			SILF_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Helper::class, 'sanitize_settings' ),
				'default'           => Helper::default_settings(),
				'show_in_rest'      => false,
			)
		);

		add_settings_section(
			self::SECTION_GENERAL,
			__( 'عمومی', 'smart-internal-link-finder' ),
			array( $this, 'render_general_intro' ),
			self::PAGE
		);

		$this->add_field( 'enabled', __( 'فعال‌سازی اسکنر', 'smart-internal-link-finder' ), 'render_enabled_field', self::SECTION_GENERAL );
		$this->add_field( 'post_types', __( 'انواع نوشته', 'smart-internal-link-finder' ), 'render_post_types_field', self::SECTION_GENERAL );
		$this->add_field( 'min_keyword_length', __( 'حداقل طول کلیدواژه', 'smart-internal-link-finder' ), 'render_min_keyword_field', self::SECTION_GENERAL );
		$this->add_field( 'max_suggestions', __( 'حداکثر پیشنهادها', 'smart-internal-link-finder' ), 'render_max_suggestions_field', self::SECTION_GENERAL );
		$this->add_field( 'ignore_stop_words', __( 'نادیده‌گرفتن کلمات ایست', 'smart-internal-link-finder' ), 'render_ignore_stop_words_field', self::SECTION_GENERAL );
		$this->add_field( 'enable_orphan_detection', __( 'فعال‌سازی تشخیص صفحات یتیم', 'smart-internal-link-finder' ), 'render_orphan_field', self::SECTION_GENERAL );
		$this->add_field( 'auto_scan', __( 'اسکن خودکار', 'smart-internal-link-finder' ), 'render_auto_scan_field', self::SECTION_GENERAL );

		add_settings_section(
			self::SECTION_PERFORMANCE,
			__( 'کارایی', 'smart-internal-link-finder' ),
			array( $this, 'render_performance_intro' ),
			self::PAGE
		);

		$this->add_field( 'batch_size', __( 'اندازه دسته', 'smart-internal-link-finder' ), 'render_batch_size_field', self::SECTION_PERFORMANCE );
		$this->add_field( 'max_scan_limit', __( 'حداکثر تعداد اسکن', 'smart-internal-link-finder' ), 'render_max_scan_limit_field', self::SECTION_PERFORMANCE );
		$this->add_field( 'cache_lifetime', __( 'مدت اعتبار کش', 'smart-internal-link-finder' ), 'render_cache_lifetime_field', self::SECTION_PERFORMANCE );
	}

	/**
	 * Register a single settings field.
	 *
	 * @param string $id       Field ID.
	 * @param string $label    Field label.
	 * @param string $callback Render callback.
	 * @param string $section  Section ID.
	 * @return void
	 */
	private function add_field( string $id, string $label, string $callback, string $section ): void {
		add_settings_field(
			'silf_field_' . $id,
			$label,
			array( $this, $callback ),
			self::PAGE,
			$section,
			array( 'label_for' => 'silf-field-' . $id )
		);
	}

	/**
	 * General section description.
	 *
	 * @return void
	 */
	public function render_general_intro(): void {
		echo '<p>' . esc_html__( 'تنظیم کنید اسکنر چه چیزی را بررسی کند و پیشنهادها چگونه ساخته شوند.', 'smart-internal-link-finder' ) . '</p>';
	}

	/**
	 * Performance section description.
	 *
	 * @return void
	 */
	public function render_performance_intro(): void {
		echo '<p>' . esc_html__( 'پردازش دسته‌ای و کش را برای سایت‌های بزرگ تنظیم کنید.', 'smart-internal-link-finder' ) . '</p>';
	}

	/**
	 * Render the enable checkbox.
	 *
	 * @return void
	 */
	public function render_enabled_field(): void {
		$this->checkbox( 'enabled', __( 'اجازه اجرای اسکنر روی این سایت.', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render post type checkboxes.
	 *
	 * @return void
	 */
	public function render_post_types_field(): void {
		$selected = Helper::sanitize_post_types( Helper::get_setting( 'post_types', array() ) );
		$types    = Helper::scannable_post_types();

		if ( empty( $types ) ) {
			echo '<p class="description">' . esc_html__( 'هیچ نوع نوشته عمومی یافت نشد.', 'smart-internal-link-finder' ) . '</p>';
			return;
		}

		echo '<fieldset>';
		foreach ( $types as $slug ) {
			$object = get_post_type_object( $slug );
			$label  = $object instanceof \WP_Post_Type ? $object->labels->singular_name : $slug;

			printf(
				'<label class="silf-checkbox-row"><input type="checkbox" name="%1$s[]" value="%2$s" %3$s> %4$s</label>',
				esc_attr( $this->name( 'post_types' ) ),
				esc_attr( $slug ),
				checked( in_array( $slug, $selected, true ), true, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset>';
	}

	/**
	 * Render minimum keyword length field.
	 *
	 * @return void
	 */
	public function render_min_keyword_field(): void {
		$this->number( 'min_keyword_length', Helper::KEYWORD_MIN, Helper::KEYWORD_MAX, 1, __( 'کاراکتر', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render maximum suggestions field.
	 *
	 * @return void
	 */
	public function render_max_suggestions_field(): void {
		$this->number( 'max_suggestions', Helper::SUGGESTIONS_MIN, Helper::SUGGESTIONS_MAX, 1, __( 'پیشنهاد', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render ignore stop words checkbox.
	 *
	 * @return void
	 */
	public function render_ignore_stop_words_field(): void {
		$this->checkbox( 'ignore_stop_words', __( 'فیلتر کلمات ایست رایج هنگام استخراج کلیدواژه.', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render orphan detection checkbox.
	 *
	 * @return void
	 */
	public function render_orphan_field(): void {
		$this->checkbox( 'enable_orphan_detection', __( 'شناسایی صفحاتی که هیچ لینک داخلی دریافت نمی‌کنند.', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render automatic scan checkbox.
	 *
	 * @return void
	 */
	public function render_auto_scan_field(): void {
		$this->checkbox( 'auto_scan', __( 'هنگام باز کردن پیشخوان، اسکن به‌صورت خودکار آغاز شود.', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render batch size field.
	 *
	 * @return void
	 */
	public function render_batch_size_field(): void {
		$this->number( 'batch_size', Helper::BATCH_MIN, Helper::BATCH_MAX, 1, __( 'نوشته در هر دسته', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render maximum scan limit field.
	 *
	 * @return void
	 */
	public function render_max_scan_limit_field(): void {
		$this->number( 'max_scan_limit', Helper::LIMIT_MIN, Helper::LIMIT_MAX, 1, __( 'نوشته', 'smart-internal-link-finder' ) );
	}

	/**
	 * Render cache lifetime field.
	 *
	 * @return void
	 */
	public function render_cache_lifetime_field(): void {
		$this->number( 'cache_lifetime', Helper::CACHE_MIN, Helper::CACHE_MAX, 60, __( 'ثانیه', 'smart-internal-link-finder' ) );
	}

	/**
	 * Handle reset to defaults.
	 *
	 * @return void
	 */
	public function handle_reset(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'شما اجازه انجام این عمل را ندارید.', 'smart-internal-link-finder' ) );
		}

		check_admin_referer( self::RESET_ACTION );

		update_option( SILF_OPTION, Helper::default_settings() );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'       => self::PAGE,
					'silf_notice'=> 'reset',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render a checkbox control.
	 *
	 * @param string $key         Setting key.
	 * @param string $description Description.
	 * @return void
	 */
	private function checkbox( string $key, string $description ): void {
		$checked = Helper::to_bool( Helper::get_setting( $key ) );

		printf(
			'<label class="silf-checkbox-row"><input type="checkbox" id="silf-field-%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
			esc_attr( $key ),
			esc_attr( $this->name( $key ) ),
			checked( $checked, true, false ),
			esc_html( $description )
		);
	}

	/**
	 * Render a number control.
	 *
	 * @param string $key  Setting key.
	 * @param int    $min  Minimum.
	 * @param int    $max  Maximum.
	 * @param int    $step Step.
	 * @param string $unit Unit label.
	 * @return void
	 */
	private function number( string $key, int $min, int $max, int $step, string $unit ): void {
		printf(
			'<input type="number" id="silf-field-%1$s" class="small-text" name="%2$s" value="%3$d" min="%4$d" max="%5$d" step="%6$d">',
			esc_attr( $key ),
			esc_attr( $this->name( $key ) ),
			(int) Helper::get_setting( $key ),
			$min,
			$max,
			$step
		);

		if ( '' !== $unit ) {
			echo ' <span class="silf-unit">' . esc_html( $unit ) . '</span>';
		}
	}

	/**
	 * Build a settings field name.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	private function name( string $key ): string {
		return SILF_OPTION . '[' . $key . ']';
	}
}
