<?php
/**
 * Orphan page detector.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects pages that receive zero internal links and suggests parent pages.
 */
class OrphanDetector {

	/**
	 * Detect orphan pages from analyzer output.
	 *
	 * @param array<int, array<string, mixed>> $posts    Scanned posts keyed by post ID.
	 * @param array<string, mixed>             $analysis Analyzer output.
	 * @return array<int, array<string, mixed>>
	 */
	public function detect( array $posts, array $analysis ): array {
		if ( ! Helper::to_bool( Helper::get_setting( 'enable_orphan_detection', true ) ) ) {
			return array();
		}

		$inbound = isset( $analysis['inbound_counts'] ) && is_array( $analysis['inbound_counts'] )
			? $analysis['inbound_counts']
			: array();

		$orphans = array();

		foreach ( $posts as $post_id => $post_data ) {
			if ( ! is_array( $post_data ) ) {
				continue;
			}

			$post_id = (int) $post_id;
			$count   = (int) ( $inbound[ $post_id ] ?? 0 );

			if ( $count > 0 ) {
				continue;
			}

			$orphans[] = array(
				'post_id'    => $post_id,
				'title'      => (string) ( $post_data['title'] ?? '' ),
				'slug'       => (string) ( $post_data['slug'] ?? '' ),
				'post_type'  => (string) ( $post_data['post_type'] ?? 'post' ),
				'url'        => (string) ( $post_data['url'] ?? '' ),
				'parents'    => $this->suggest_parents( $post_id, $posts, $analysis ),
			);
		}

		usort(
			$orphans,
			static function ( array $a, array $b ): int {
				return strcmp( (string) ( $a['title'] ?? '' ), (string) ( $b['title'] ?? '' ) );
			}
		);

		/**
		 * Filter detected orphan pages.
		 *
		 * @param array<int, array<string, mixed>> $orphans Orphan pages.
		 * @param array<int, array<string, mixed>> $posts   Scanned posts.
		 */
		return (array) apply_filters( 'silf_orphan_pages', $orphans, $posts );
	}

	/**
	 * Suggest possible parent pages for an orphan.
	 *
	 * @param int                              $post_id  Orphan post ID.
	 * @param array<int, array<string, mixed>> $posts    All scanned posts.
	 * @param array<string, mixed>             $analysis Analyzer output.
	 * @return array<int, array<string, mixed>>
	 */
	private function suggest_parents( int $post_id, array $posts, array $analysis ): array {
		$orphan = $posts[ $post_id ] ?? null;

		if ( ! is_array( $orphan ) ) {
			return array();
		}

		$inbound = isset( $analysis['inbound_counts'] ) && is_array( $analysis['inbound_counts'] )
			? $analysis['inbound_counts']
			: array();

		$orphan_terms = array_merge(
			isset( $orphan['categories'] ) && is_array( $orphan['categories'] ) ? $orphan['categories'] : array(),
			isset( $orphan['tags'] ) && is_array( $orphan['tags'] ) ? $orphan['tags'] : array()
		);

		$candidates = array();

		foreach ( $posts as $candidate_id => $candidate ) {
			if ( ! is_array( $candidate ) ) {
				continue;
			}

			$candidate_id = (int) $candidate_id;

			if ( $candidate_id === $post_id ) {
				continue;
			}

			$score = (int) ( $inbound[ $candidate_id ] ?? 0 );

			if ( $score <= 0 ) {
				continue;
			}

			$candidate_terms = array_merge(
				isset( $candidate['categories'] ) && is_array( $candidate['categories'] ) ? $candidate['categories'] : array(),
				isset( $candidate['tags'] ) && is_array( $candidate['tags'] ) ? $candidate['tags'] : array()
			);

			$shared = count( array_intersect( $orphan_terms, $candidate_terms ) );

			if ( $shared > 0 ) {
				$score += $shared * 5;
			}

			if ( ( $candidate['post_type'] ?? '' ) === ( $orphan['post_type'] ?? '' ) ) {
				$score += 2;
			}

			$candidates[] = array(
				'post_id' => $candidate_id,
				'title'   => (string) ( $candidate['title'] ?? '' ),
				'url'     => (string) ( $candidate['url'] ?? '' ),
				'score'   => $score,
			);
		}

		usort(
			$candidates,
			static function ( array $a, array $b ): int {
				return ( $b['score'] ?? 0 ) <=> ( $a['score'] ?? 0 );
			}
		);

		return array_slice( $candidates, 0, 5 );
	}
}
