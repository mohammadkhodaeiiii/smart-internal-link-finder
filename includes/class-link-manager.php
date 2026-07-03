<?php
/**
 * Link manager.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Inserts internal links safely into post content.
 */
class LinkManager {

	/**
	 * Insert a link into a post based on a suggestion.
	 *
	 * @param int                  $source_id  Source post ID.
	 * @param int                  $target_id  Target post ID.
	 * @param string               $keyword    Anchor keyword.
	 * @param array<string, mixed> $suggestion Optional full suggestion payload.
	 * @return array{success:bool, message:string, content?:string}
	 */
	public function insert_link( int $source_id, int $target_id, string $keyword, array $suggestion = array() ): array {
		$source_id = absint( $source_id );
		$target_id = absint( $target_id );
		$keyword   = trim( $keyword );

		if ( $source_id <= 0 || $target_id <= 0 || '' === $keyword ) {
			return array(
				'success' => false,
				'message' => __( 'پارامترهای لینک نامعتبر است.', 'smart-internal-link-finder' ),
			);
		}

		if ( $source_id === $target_id ) {
			return array(
				'success' => false,
				'message' => __( 'یک نوشته نمی‌تواند به خودش لینک دهد.', 'smart-internal-link-finder' ),
			);
		}

		if ( ! current_user_can( 'edit_post', $source_id ) ) {
			return array(
				'success' => false,
				'message' => __( 'شما اجازه ویرایش این نوشته را ندارید.', 'smart-internal-link-finder' ),
			);
		}

		$post = get_post( $source_id );

		if ( ! $post instanceof \WP_Post ) {
			return array(
				'success' => false,
				'message' => __( 'نوشته مبدأ یافت نشد.', 'smart-internal-link-finder' ),
			);
		}

		$target = get_post( $target_id );

		if ( ! $target instanceof \WP_Post || 'publish' !== $target->post_status ) {
			return array(
				'success' => false,
				'message' => __( 'نوشته مقصد یافت نشد یا منتشر نشده است.', 'smart-internal-link-finder' ),
			);
		}

		$content  = (string) $post->post_content;
		$target_url = get_permalink( $target_id );

		if ( ! is_string( $target_url ) || '' === $target_url ) {
			return array(
				'success' => false,
				'message' => __( 'نشانی مقصد قابل تشخیص نبود.', 'smart-internal-link-finder' ),
			);
		}

		if ( $this->link_exists( $content, $target_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'این لینک از قبل در محتوا وجود دارد.', 'smart-internal-link-finder' ),
			);
		}

		$position = isset( $suggestion['position'] ) ? (int) $suggestion['position'] : null;
		$updated  = $this->wrap_keyword( $content, $keyword, $target_url, $position );

		if ( null === $updated ) {
			return array(
				'success' => false,
				'message' => __( 'جای امنی برای درج لینک یافت نشد.', 'smart-internal-link-finder' ),
			);
		}

		$result = wp_update_post(
			array(
				'ID'           => $source_id,
				'post_content' => $updated,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'message' => $result->get_error_message(),
			);
		}

		/**
		 * Fires after an internal link has been inserted.
		 *
		 * @param int    $source_id  Source post ID.
		 * @param int    $target_id  Target post ID.
		 * @param string $keyword    Anchor keyword.
		 * @param string $updated    Updated content.
		 */
		do_action( 'silf_link_inserted', $source_id, $target_id, $keyword, $updated );

		return array(
			'success' => true,
			'message' => __( 'لینک با موفقیت درج شد.', 'smart-internal-link-finder' ),
			'content' => $updated,
		);
	}

	/**
	 * Whether a URL is already linked in the content.
	 *
	 * @param string $content HTML content.
	 * @param string $url     Target URL.
	 * @return bool
	 */
	private function link_exists( string $content, string $url ): bool {
		$normalized = trailingslashit( untrailingslashit( $url ) );
		$pattern    = '/<a\b[^>]*href=["\']' . preg_quote( $normalized, '/' ) . '\/?["\'][^>]*>/i';

		if ( 1 === preg_match( $pattern, $content ) ) {
			return true;
		}

		$alternate = rtrim( $normalized, '/' );
		$pattern   = '/<a\b[^>]*href=["\']' . preg_quote( $alternate, '/' ) . '["\'][^>]*>/i';

		return 1 === preg_match( $pattern, $content );
	}

	/**
	 * Wrap the first safe occurrence of a keyword with a link.
	 *
	 * @param string   $content  HTML content.
	 * @param string   $keyword  Keyword to link.
	 * @param string   $url      Target URL.
	 * @param int|null $position Optional byte offset.
	 * @return string|null
	 */
	private function wrap_keyword( string $content, string $keyword, string $url, ?int $position = null ): ?string {
		$analyzer = new Analyzer();
		$pattern  = '/' . preg_quote( $keyword, '/' ) . '/iu';

		if ( null !== $position && $position >= 0 ) {
			$before = substr( $content, 0, $position );
			$match  = substr( $content, $position, Helper::length( $keyword ) );
			$after  = substr( $content, $position + Helper::length( $keyword ) );

			if ( false === $before || false === $match || false === $after ) {
				return null;
			}

			if ( 0 !== strcasecmp( $match, $keyword ) || $analyzer->is_protected_position( $content, $position ) ) {
				return null;
			}

			$link = $this->build_anchor( $match, $url );

			return $before . $link . $after;
		}

		if ( ! preg_match_all( $pattern, $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return null;
		}

		foreach ( $matches[0] as $match ) {
			$offset = (int) ( $match[1] ?? -1 );
			$text   = (string) ( $match[0] ?? '' );

			if ( $offset < 0 || '' === $text ) {
				continue;
			}

			if ( $analyzer->is_protected_position( $content, $offset ) ) {
				continue;
			}

			$before = substr( $content, 0, $offset );
			$after  = substr( $content, $offset + Helper::length( $text ) );

			if ( false === $before || false === $after ) {
				continue;
			}

			return $before . $this->build_anchor( $text, $url ) . $after;
		}

		return null;
	}

	/**
	 * Build a sanitized anchor element.
	 *
	 * @param string $text Anchor text.
	 * @param string $url  Target URL.
	 * @return string
	 */
	private function build_anchor( string $text, string $url ): string {
		return sprintf(
			'<a href="%s">%s</a>',
			esc_url( $url ),
			esc_html( $text )
		);
	}
}
