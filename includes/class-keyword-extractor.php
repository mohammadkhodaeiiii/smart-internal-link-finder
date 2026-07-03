<?php
/**
 * Keyword extractor.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extracts meaningful keywords from text content.
 *
 * The extractor is stateless and strategy-based so an AI-backed implementation
 * can be registered later via the `silf_keyword_extractor` filter without
 * changing the core scanning pipeline.
 */
class KeywordExtractor {

	/**
	 * Cached stop-word list for the current request.
	 *
	 * @var array<int, string>|null
	 */
	private ?array $stop_words = null;

	/**
	 * Extract keywords from a text string.
	 *
	 * @param string $text Plain text content.
	 * @return array<int, string>
	 */
	public function extract( string $text ): array {
		$text = Helper::normalize_keyword( $text );

		if ( '' === $text ) {
			return array();
		}

		$min_length = Helper::clamp_int(
			Helper::get_setting( 'min_keyword_length', 3 ),
			Helper::KEYWORD_MIN,
			Helper::KEYWORD_MAX
		);

		$tokens = $this->tokenize( $text );
		$counts = array();

		foreach ( $tokens as $token ) {
			if ( Helper::length( $token ) < $min_length ) {
				continue;
			}

			if ( $this->should_ignore_stop_word() && $this->is_stop_word( $token ) ) {
				continue;
			}

			if ( ! $this->is_valid_token( $token ) ) {
				continue;
			}

			$counts[ $token ] = ( $counts[ $token ] ?? 0 ) + 1;
		}

		arsort( $counts );

		/**
		 * Filter extracted keywords before they are indexed.
		 *
		 * @param array<int, string> $keywords Keyword list.
		 * @param string             $text     Source text.
		 */
		return (array) apply_filters( 'silf_extracted_keywords', array_keys( $counts ), $text );
	}

	/**
	 * Extract multi-word phrases (bigrams) from text.
	 *
	 * @param string $text Plain text content.
	 * @return array<int, string>
	 */
	public function extract_phrases( string $text ): array {
		$text   = Helper::normalize_keyword( $text );
		$tokens = $this->tokenize( $text );
		$min    = Helper::clamp_int(
			Helper::get_setting( 'min_keyword_length', 3 ),
			Helper::KEYWORD_MIN,
			Helper::KEYWORD_MAX
		);
		$phrases = array();

		$count = count( $tokens );

		for ( $i = 0; $i < $count - 1; $i++ ) {
			$first  = $tokens[ $i ];
			$second = $tokens[ $i + 1 ];

			if ( $this->should_ignore_stop_word() && ( $this->is_stop_word( $first ) || $this->is_stop_word( $second ) ) ) {
				continue;
			}

			$phrase = $first . ' ' . $second;

			if ( Helper::length( $phrase ) >= $min ) {
				$phrases[] = $phrase;
			}
		}

		return array_values( array_unique( $phrases ) );
	}

	/**
	 * Tokenize text into normalized words.
	 *
	 * @param string $text Plain text.
	 * @return array<int, string>
	 */
	private function tokenize( string $text ): array {
		$text = (string) preg_replace( '/[^\p{L}\p{N}\s-]/u', ' ', $text );
		$text = (string) preg_replace( '/\s+/u', ' ', trim( $text ) );

		if ( '' === $text ) {
			return array();
		}

		$parts = preg_split( '/\s+/u', $text ) ?: array();

		return array_values(
			array_filter(
				array_map(
					static function ( string $part ): string {
						return Helper::normalize_keyword( $part );
					},
					$parts
				),
				static function ( string $part ): bool {
					return '' !== $part;
				}
			)
		);
	}

	/**
	 * Whether stop words should be filtered.
	 *
	 * @return bool
	 */
	private function should_ignore_stop_word(): bool {
		return Helper::to_bool( Helper::get_setting( 'ignore_stop_words', true ) );
	}

	/**
	 * Whether a token is a stop word.
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	private function is_stop_word( string $token ): bool {
		return in_array( $token, $this->get_stop_words(), true );
	}

	/**
	 * Whether a token is a valid keyword candidate.
	 *
	 * @param string $token Token.
	 * @return bool
	 */
	private function is_valid_token( string $token ): bool {
		if ( is_numeric( $token ) ) {
			return false;
		}

		return 1 === (int) preg_match( '/\p{L}/u', $token );
	}

	/**
	 * Retrieve the stop-word list.
	 *
	 * @return array<int, string>
	 */
	private function get_stop_words(): array {
		if ( null !== $this->stop_words ) {
			return $this->stop_words;
		}

		$words = array(
			'a', 'an', 'the', 'and', 'or', 'but', 'in', 'on', 'at', 'to', 'for', 'of', 'with',
			'by', 'from', 'as', 'is', 'was', 'are', 'were', 'be', 'been', 'being', 'have', 'has',
			'had', 'do', 'does', 'did', 'will', 'would', 'could', 'should', 'may', 'might',
			'shall', 'can', 'this', 'that', 'these', 'those', 'it', 'its', 'they', 'them', 'their',
			'we', 'our', 'you', 'your', 'he', 'she', 'his', 'her', 'not', 'no', 'yes', 'all',
			'any', 'each', 'every', 'both', 'few', 'more', 'most', 'other', 'some', 'such',
			'only', 'own', 'same', 'so', 'than', 'too', 'very', 'just', 'about', 'into', 'over',
			'after', 'before', 'between', 'under', 'again', 'further', 'then', 'once', 'here',
			'there', 'when', 'where', 'why', 'how', 'what', 'which', 'who', 'whom', 'while',
			'up', 'down', 'out', 'off', 'through', 'during', 'above', 'below', 'also', 'new',
			'و', 'در', 'به', 'از', 'که', 'این', 'را', 'با', 'است', 'برای', 'آن', 'یک', 'شود',
			'می', 'تا', 'بر', 'هم', 'یا', 'اما', 'چه', 'هر', 'نیز', 'پس', 'اگر', 'همه', 'بدون',
		);

		/**
		 * Filter the stop-word list used during keyword extraction.
		 *
		 * @param array<int, string> $words Stop words (lowercase).
		 */
		$this->stop_words = (array) apply_filters( 'silf_stop_words', $words );

		return $this->stop_words;
	}
}
