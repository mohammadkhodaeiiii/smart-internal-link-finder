<?php
/**
 * Keyword indexer.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds a keyword-to-post index from scanned content.
 */
class Indexer {

	/**
	 * Keyword extractor.
	 *
	 * @var KeywordExtractor
	 */
	private KeywordExtractor $extractor;

	/**
	 * Constructor.
	 *
	 * @param KeywordExtractor $extractor Keyword extractor.
	 */
	public function __construct( KeywordExtractor $extractor ) {
		$this->extractor = $extractor;
	}

	/**
	 * Build a keyword index from scanned post data.
	 *
	 * @param array<int, array<string, mixed>> $posts Scanned post payloads keyed by post ID.
	 * @return array<string, array<int, int>>
	 */
	public function build( array $posts ): array {
		$index = array();

		foreach ( $posts as $post_id => $post_data ) {
			if ( ! is_array( $post_data ) ) {
				continue;
			}

			$post_id = (int) $post_id;

			if ( $post_id <= 0 ) {
				continue;
			}

			$keywords = $this->keywords_for_post( $post_data );

			foreach ( $keywords as $keyword ) {
				if ( ! isset( $index[ $keyword ] ) ) {
					$index[ $keyword ] = array();
				}

				$index[ $keyword ][ $post_id ] = ( $index[ $keyword ][ $post_id ] ?? 0 ) + 1;
			}
		}

		/**
		 * Filter the built keyword index.
		 *
		 * @param array<string, array<int, int>> $index Keyword to post ID map.
		 */
		return (array) apply_filters( 'silf_keyword_index', $index );
	}

	/**
	 * Merge a new post into an existing index incrementally.
	 *
	 * @param array<string, array<int, int>> $index    Existing index.
	 * @param array<string, mixed>           $post_data Post scan payload.
	 * @return array<string, array<int, int>>
	 */
	public function add_post( array $index, array $post_data ): array {
		$post_id = (int) ( $post_data['post_id'] ?? 0 );

		if ( $post_id <= 0 ) {
			return $index;
		}

		foreach ( $this->keywords_for_post( $post_data ) as $keyword ) {
			if ( ! isset( $index[ $keyword ] ) ) {
				$index[ $keyword ] = array();
			}

			$index[ $keyword ][ $post_id ] = ( $index[ $keyword ][ $post_id ] ?? 0 ) + 1;
		}

		return $index;
	}

	/**
	 * Retrieve posts related to a keyword sorted by relevance.
	 *
	 * @param array<string, array<int, int>> $index   Keyword index.
	 * @param string                          $keyword Keyword.
	 * @return array<int, int> Post IDs keyed by score.
	 */
	public function related_posts( array $index, string $keyword ): array {
		$keyword = Helper::normalize_keyword( $keyword );

		if ( '' === $keyword || ! isset( $index[ $keyword ] ) ) {
			return array();
		}

		$related = $index[ $keyword ];
		arsort( $related );

		return $related;
	}

	/**
	 * Extract all keywords for one post.
	 *
	 * @param array<string, mixed> $post_data Post scan payload.
	 * @return array<int, string>
	 */
	private function keywords_for_post( array $post_data ): array {
		$title   = (string) ( $post_data['title'] ?? '' );
		$content = (string) ( $post_data['plain_content'] ?? '' );
		$slug    = (string) ( $post_data['slug'] ?? '' );
		$tags    = isset( $post_data['tags'] ) && is_array( $post_data['tags'] ) ? $post_data['tags'] : array();
		$cats    = isset( $post_data['categories'] ) && is_array( $post_data['categories'] ) ? $post_data['categories'] : array();

		$keywords = array_merge(
			$this->extractor->extract( $title ),
			$this->extractor->extract( $content ),
			$this->extractor->extract_phrases( $title ),
			$this->extractor->extract_phrases( $content ),
			$this->extractor->extract( $slug )
		);

		foreach ( array_merge( $tags, $cats ) as $term ) {
			$keywords = array_merge( $keywords, $this->extractor->extract( (string) $term ) );
		}

		return array_values( array_unique( $keywords ) );
	}
}
