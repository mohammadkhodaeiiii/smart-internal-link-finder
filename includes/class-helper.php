<?php
/**
 * Helper utilities.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stateless utility methods for sanitization, validation and option access.
 */
final class Helper {

	/**
	 * Minimum allowed batch size.
	 */
	public const BATCH_MIN = 1;

	/**
	 * Maximum allowed batch size.
	 */
	public const BATCH_MAX = 200;

	/**
	 * Minimum cache lifetime in seconds.
	 */
	public const CACHE_MIN = 60;

	/**
	 * Maximum cache lifetime in seconds.
	 */
	public const CACHE_MAX = 86400;

	/**
	 * Minimum maximum-scan-limit value.
	 */
	public const LIMIT_MIN = 1;

	/**
	 * Maximum maximum-scan-limit value.
	 */
	public const LIMIT_MAX = 100000;

	/**
	 * Minimum keyword length.
	 */
	public const KEYWORD_MIN = 2;

	/**
	 * Maximum keyword length.
	 */
	public const KEYWORD_MAX = 50;

	/**
	 * Minimum suggestions per page.
	 */
	public const SUGGESTIONS_MIN = 1;

	/**
	 * Maximum suggestions per page.
	 */
	public const SUGGESTIONS_MAX = 500;

	/**
	 * Retrieve the default settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function default_settings(): array {
		/**
		 * Filter the default plugin settings.
		 *
		 * @param array<string, mixed> $defaults Default settings.
		 */
		return (array) apply_filters(
			'silf_default_settings',
			array(
				'enabled'              => true,
				'post_types'           => array( 'post', 'page' ),
				'batch_size'           => 20,
				'min_keyword_length'   => 3,
				'max_suggestions'      => 100,
				'cache_lifetime'       => 3600,
				'ignore_stop_words'    => true,
				'enable_orphan_detection' => true,
				'auto_scan'            => false,
				'max_scan_limit'       => 500,
			)
		);
	}

	/**
	 * Retrieve the merged plugin settings.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		$stored = get_option( SILF_OPTION, array() );

		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		return wp_parse_args( $stored, self::default_settings() );
	}

	/**
	 * Retrieve a single setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Fallback when the key is missing.
	 * @return mixed
	 */
	public static function get_setting( string $key, mixed $default = null ): mixed {
		$settings = self::get_settings();

		return $settings[ $key ] ?? $default;
	}

	/**
	 * Sanitize the full settings array.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_settings( mixed $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::default_settings();

		return array(
			'enabled'                 => self::to_bool( $input['enabled'] ?? false ),
			'post_types'              => self::sanitize_post_types( $input['post_types'] ?? array() ),
			'batch_size'              => self::clamp_int( $input['batch_size'] ?? $defaults['batch_size'], self::BATCH_MIN, self::BATCH_MAX ),
			'min_keyword_length'      => self::clamp_int( $input['min_keyword_length'] ?? $defaults['min_keyword_length'], self::KEYWORD_MIN, self::KEYWORD_MAX ),
			'max_suggestions'         => self::clamp_int( $input['max_suggestions'] ?? $defaults['max_suggestions'], self::SUGGESTIONS_MIN, self::SUGGESTIONS_MAX ),
			'cache_lifetime'          => self::clamp_int( $input['cache_lifetime'] ?? $defaults['cache_lifetime'], self::CACHE_MIN, self::CACHE_MAX ),
			'ignore_stop_words'       => self::to_bool( $input['ignore_stop_words'] ?? false ),
			'enable_orphan_detection' => self::to_bool( $input['enable_orphan_detection'] ?? false ),
			'auto_scan'               => self::to_bool( $input['auto_scan'] ?? false ),
			'max_scan_limit'          => self::clamp_int( $input['max_scan_limit'] ?? $defaults['max_scan_limit'], self::LIMIT_MIN, self::LIMIT_MAX ),
		);
	}

	/**
	 * Cast a mixed value to boolean.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function to_bool( mixed $value ): bool {
		return filter_var( $value, FILTER_VALIDATE_BOOLEAN );
	}

	/**
	 * Sanitize and clamp an integer to a range.
	 *
	 * @param mixed $value Raw value.
	 * @param int   $min   Lower bound.
	 * @param int   $max   Upper bound.
	 * @return int
	 */
	public static function clamp_int( mixed $value, int $min, int $max ): int {
		$number = (int) $value;

		return (int) max( $min, min( $max, $number ) );
	}

	/**
	 * Sanitize a list of post type slugs against the registered public types.
	 *
	 * @param mixed $value Array or comma separated string.
	 * @return array<int, string>
	 */
	public static function sanitize_post_types( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = preg_split( '/[\s,]+/', $value ) ?: array();
		}

		if ( ! is_array( $value ) ) {
			return array();
		}

		$allowed = self::scannable_post_types();
		$clean   = array();

		foreach ( $value as $item ) {
			$key = sanitize_key( (string) $item );

			if ( '' !== $key && in_array( $key, $allowed, true ) ) {
				$clean[] = $key;
			}
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * Retrieve the list of post type slugs that can be scanned.
	 *
	 * @return array<int, string>
	 */
	public static function scannable_post_types(): array {
		$types = get_post_types( array( 'public' => true ), 'names' );

		unset( $types['attachment'] );

		/**
		 * Filter the post types that are eligible for scanning.
		 *
		 * @param array<int, string> $types Public post type slugs.
		 */
		$types = (array) apply_filters( 'silf_scannable_post_types', array_values( $types ) );

		return array_values( array_unique( array_map( 'sanitize_key', $types ) ) );
	}

	/**
	 * Multibyte safe string length.
	 *
	 * @param string $value String.
	 * @return int
	 */
	public static function length( string $value ): int {
		return function_exists( 'mb_strlen' ) ? (int) mb_strlen( $value, 'UTF-8' ) : strlen( $value );
	}

	/**
	 * Normalize a keyword for comparison.
	 *
	 * @param string $value Raw keyword.
	 * @return string
	 */
	public static function normalize_keyword( string $value ): string {
		$value = trim( $value );
		$value = (string) preg_replace( '/\s+/u', ' ', $value );

		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $value, 'UTF-8' ) : strtolower( $value );
	}

	/**
	 * Whether a URL belongs to this site.
	 *
	 * @param string $url URL to check.
	 * @return bool
	 */
	public static function is_internal_url( string $url ): bool {
		$url = trim( $url );

		if ( '' === $url || '#' === $url[0] ) {
			return false;
		}

		if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
			return true;
		}

		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( null === $host || '' === (string) $host ) {
			return true;
		}

		return is_string( $home ) && strtolower( (string) $host ) === strtolower( $home );
	}

	/**
	 * Resolve a URL to a post ID when it points to local content.
	 *
	 * @param string $url Link URL.
	 * @return int
	 */
	public static function url_to_post_id( string $url ): int {
		$url = trim( $url );

		if ( '' === $url ) {
			return 0;
		}

		if ( 0 === strpos( $url, '/' ) && 0 !== strpos( $url, '//' ) ) {
			$url = home_url( $url );
		}

		$post_id = url_to_postid( $url );

		if ( $post_id > 0 ) {
			return (int) $post_id;
		}

		return (int) attachment_url_to_postid( $url );
	}

	/**
	 * Strip HTML tags and decode entities from a string.
	 *
	 * @param string $html HTML content.
	 * @return string
	 */
	public static function strip_html( string $html ): string {
		$text = wp_strip_all_tags( $html, true );

		return html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Format a duration in seconds for display.
	 *
	 * @param float $seconds Duration.
	 * @return string
	 */
	public static function format_duration( float $seconds ): string {
		return number_format_i18n( max( 0.0, $seconds ), 2 );
	}
}
