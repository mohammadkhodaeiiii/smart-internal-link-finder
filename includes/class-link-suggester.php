<?php
/**
 * Link suggester.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Suggests contextual internal links based on the keyword index and analyzer output.
 */
class LinkSuggester {

	/**
	 * Indexer.
	 *
	 * @var Indexer
	 */
	private Indexer $indexer;

	/**
	 * Analyzer.
	 *
	 * @var Analyzer
	 */
	private Analyzer $analyzer;

	/**
	 * Keyword extractor.
	 *
	 * @var KeywordExtractor
	 */
	private KeywordExtractor $extractor;

	/**
	 * Constructor.
	 *
	 * @param Indexer          $indexer   Indexer.
	 * @param Analyzer         $analyzer  Analyzer.
	 * @param KeywordExtractor $extractor Keyword extractor.
	 */
	public function __construct( Indexer $indexer, Analyzer $analyzer, KeywordExtractor $extractor ) {
		$this->indexer   = $indexer;
		$this->analyzer  = $analyzer;
		$this->extractor = $extractor;
	}

	/**
	 * Generate link suggestions for all scanned posts.
	 *
	 * @param array<int, array<string, mixed>> $posts   Scanned posts keyed by post ID.
	 * @param array<string, array<int, int>>   $index   Keyword index.
	 * @param array<string, mixed>             $analysis Analyzer output.
	 * @return array<int, array<string, mixed>>
	 */
	public function suggest( array $posts, array $index, array $analysis ): array {
		$max       = Helper::clamp_int( Helper::get_setting( 'max_suggestions', 100 ), Helper::SUGGESTIONS_MIN, Helper::SUGGESTIONS_MAX );
		$suggestions = array();

		foreach ( $posts as $source_id => $post_data ) {
			if ( ! is_array( $post_data ) ) {
				continue;
			}

			$source_id = (int) $source_id;

			if ( $source_id <= 0 ) {
				continue;
			}

			$existing_targets = $this->existing_targets( $post_data );
			$content          = (string) ( $post_data['content'] ?? '' );
			$plain            = (string) ( $post_data['plain_content'] ?? '' );
			$candidates       = array_merge(
				$this->extractor->extract( $plain ),
				$this->extractor->extract_phrases( $plain )
			);

			foreach ( array_unique( $candidates ) as $keyword ) {
				$related = $this->indexer->related_posts( $index, $keyword );

				foreach ( $related as $target_id => $score ) {
					$target_id = (int) $target_id;

					if ( $target_id === $source_id || in_array( $target_id, $existing_targets, true ) ) {
						continue;
					}

					if ( ! isset( $posts[ $target_id ] ) ) {
						continue;
					}

					$position = $this->find_keyword_position( $content, $keyword );

					if ( null === $position ) {
						continue;
					}

					$relevance = $this->score( $keyword, $score, $post_data, $posts[ $target_id ] );

					$suggestions[] = array(
						'id'          => $this->suggestion_id( $source_id, $target_id, $keyword ),
						'source_id'   => $source_id,
						'source_title'=> (string) ( $post_data['title'] ?? '' ),
						'target_id'   => $target_id,
						'target_title'=> (string) ( $posts[ $target_id ]['title'] ?? '' ),
						'keyword'     => $keyword,
						'anchor'      => $keyword,
						'relevance'   => $relevance,
						'position'    => $position,
					);
				}
			}
		}

		usort(
			$suggestions,
			static function ( array $a, array $b ): int {
				return ( $b['relevance'] ?? 0 ) <=> ( $a['relevance'] ?? 0 );
			}
		);

		$unique = array();
		$seen   = array();

		foreach ( $suggestions as $suggestion ) {
			$key = $suggestion['source_id'] . ':' . $suggestion['target_id'];

			if ( isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$unique[]     = $suggestion;

			if ( count( $unique ) >= $max ) {
				break;
			}
		}

		/**
		 * Filter generated link suggestions.
		 *
		 * @param array<int, array<string, mixed>> $unique    Suggestions.
		 * @param array<int, array<string, mixed>> $posts     Scanned posts.
		 * @param array<string, mixed>             $analysis  Analyzer output.
		 */
		return (array) apply_filters( 'silf_link_suggestions', $unique, $posts, $analysis );
	}

	/**
	 * Filter suggestions by query parameters.
	 *
	 * @param array<int, array<string, mixed>> $suggestions Suggestions.
	 * @param array<string, mixed>             $filters     Filter args.
	 * @return array<int, array<string, mixed>>
	 */
	public function filter( array $suggestions, array $filters ): array {
		$search   = Helper::normalize_keyword( (string) ( $filters['search'] ?? '' ) );
		$min_rel  = isset( $filters['min_relevance'] ) ? (int) $filters['min_relevance'] : 0;
		$source   = isset( $filters['source_id'] ) ? (int) $filters['source_id'] : 0;
		$target   = isset( $filters['target_id'] ) ? (int) $filters['target_id'] : 0;
		$filtered = array();

		foreach ( $suggestions as $suggestion ) {
			if ( ! is_array( $suggestion ) ) {
				continue;
			}

			if ( $source > 0 && (int) ( $suggestion['source_id'] ?? 0 ) !== $source ) {
				continue;
			}

			if ( $target > 0 && (int) ( $suggestion['target_id'] ?? 0 ) !== $target ) {
				continue;
			}

			if ( (int) ( $suggestion['relevance'] ?? 0 ) < $min_rel ) {
				continue;
			}

			if ( '' !== $search ) {
				$haystack = Helper::normalize_keyword(
					(string) ( $suggestion['keyword'] ?? '' ) . ' ' .
					(string) ( $suggestion['source_title'] ?? '' ) . ' ' .
					(string) ( $suggestion['target_title'] ?? '' )
				);

				if ( false === strpos( $haystack, $search ) ) {
					continue;
				}
			}

			$filtered[] = $suggestion;
		}

		return $filtered;
	}

	/**
	 * Build a stable suggestion identifier.
	 *
	 * @param int    $source_id Source post ID.
	 * @param int    $target_id Target post ID.
	 * @param string $keyword   Keyword.
	 * @return string
	 */
	public function suggestion_id( int $source_id, int $target_id, string $keyword ): string {
		return md5( $source_id . '|' . $target_id . '|' . Helper::normalize_keyword( $keyword ) );
	}

	/**
	 * Calculate a relevance score.
	 *
	 * @param string               $keyword    Keyword.
	 * @param int                  $index_score Index frequency score.
	 * @param array<string, mixed> $source     Source post data.
	 * @param array<string, mixed> $target     Target post data.
	 * @return int Score from 0-100.
	 */
	private function score( string $keyword, int $index_score, array $source, array $target ): int {
		$score = min( 40, $index_score * 10 );

		$target_title = Helper::normalize_keyword( (string) ( $target['title'] ?? '' ) );

		if ( false !== strpos( $target_title, $keyword ) ) {
			$score += 30;
		}

		$source_title = Helper::normalize_keyword( (string) ( $source['title'] ?? '' ) );

		if ( false !== strpos( $source_title, $keyword ) ) {
			$score += 10;
		}

		if ( Helper::length( $keyword ) >= 5 ) {
			$score += 10;
		}

		if ( false !== strpos( Helper::normalize_keyword( (string) ( $target['slug'] ?? '' ) ), str_replace( ' ', '-', $keyword ) ) ) {
			$score += 10;
		}

		return (int) min( 100, max( 1, $score ) );
	}

	/**
	 * Find the byte offset of a keyword in HTML content.
	 *
	 * @param string $content HTML content.
	 * @param string $keyword Keyword.
	 * @return int|null
	 */
	private function find_keyword_position( string $content, string $keyword ): ?int {
		if ( '' === trim( $content ) || '' === trim( $keyword ) ) {
			return null;
		}

		$pattern = '/' . preg_quote( $keyword, '/' ) . '/iu';

		if ( ! preg_match( $pattern, $content, $matches, PREG_OFFSET_CAPTURE ) ) {
			return null;
		}

		$position = (int) ( $matches[0][1] ?? -1 );

		if ( $position < 0 || $this->analyzer->is_protected_position( $content, $position ) ) {
			return null;
		}

		return $position;
	}

	/**
	 * Collect target post IDs already linked from a source post.
	 *
	 * @param array<string, mixed> $post_data Source post data.
	 * @return array<int, int>
	 */
	private function existing_targets( array $post_data ): array {
		$targets = array();
		$links   = isset( $post_data['internal_links'] ) && is_array( $post_data['internal_links'] )
			? $post_data['internal_links']
			: array();

		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}

			$target_id = (int) ( $link['target_id'] ?? 0 );

			if ( $target_id > 0 ) {
				$targets[] = $target_id;
			}
		}

		return array_values( array_unique( $targets ) );
	}
}
