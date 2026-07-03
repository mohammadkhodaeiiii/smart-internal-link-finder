<?php
/**
 * Content analyzer.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Analyzes scanned content for internal linking issues and opportunities.
 */
class Analyzer {

	/**
	 * Minimum anchor text length considered meaningful.
	 */
	private const ANCHOR_MIN_LENGTH = 2;

	/**
	 * Maximum recommended inbound links before a page is considered overlinked.
	 */
	private const OVERLINK_THRESHOLD = 50;

	/**
	 * Analyze the full scanned dataset.
	 *
	 * @param array<int, array<string, mixed>> $posts Scanned posts keyed by post ID.
	 * @return array<string, mixed>
	 */
	public function analyze_all( array $posts ): array {
		$inbound       = array();
		$anchor_index  = array();
		$broken_links  = array();
		$outbound      = array();
		$post_analyses = array();

		foreach ( $posts as $post_id => $post_data ) {
			if ( ! is_array( $post_data ) ) {
				continue;
			}

			$post_id = (int) $post_id;
			$links   = isset( $post_data['internal_links'] ) && is_array( $post_data['internal_links'] )
				? $post_data['internal_links']
				: array();

			$outbound[ $post_id ] = count( $links );

			foreach ( $links as $link ) {
				if ( ! is_array( $link ) ) {
					continue;
				}

				$target_id = (int) ( $link['target_id'] ?? 0 );
				$anchor    = Helper::normalize_keyword( (string) ( $link['anchor'] ?? '' ) );
				$broken    = ! empty( $link['broken'] );

				if ( $broken ) {
					$broken_links[] = array(
						'source_id' => $post_id,
						'url'       => (string) ( $link['url'] ?? '' ),
						'anchor'    => (string) ( $link['anchor'] ?? '' ),
					);
					continue;
				}

				if ( $target_id > 0 ) {
					$inbound[ $target_id ] = ( $inbound[ $target_id ] ?? 0 ) + 1;
				}

				if ( '' !== $anchor ) {
					if ( ! isset( $anchor_index[ $anchor ] ) ) {
						$anchor_index[ $anchor ] = 0;
					}
					++$anchor_index[ $anchor ];
				}
			}

			$post_analyses[ $post_id ] = $this->analyze_post( $post_data, $links );
		}

		$duplicate_anchors = array();
		foreach ( $anchor_index as $anchor => $count ) {
			if ( $count > 1 ) {
				$duplicate_anchors[ $anchor ] = $count;
			}
		}

		$overlinked = array();
		foreach ( $inbound as $post_id => $count ) {
			if ( $count >= self::OVERLINK_THRESHOLD ) {
				$overlinked[ (int) $post_id ] = $count;
			}
		}

		$weak_anchors = $this->find_weak_anchors( $anchor_index );
		$distribution = $this->link_distribution( $outbound, $inbound );

		return array(
			'inbound_counts'    => $inbound,
			'outbound_counts'   => $outbound,
			'duplicate_anchors' => $duplicate_anchors,
			'broken_links'      => $broken_links,
			'overlinked'        => $overlinked,
			'weak_anchors'      => $weak_anchors,
			'distribution'      => $distribution,
			'posts'             => $post_analyses,
			'total_internal'    => array_sum( $outbound ),
		);
	}

	/**
	 * Analyze a single post.
	 *
	 * @param array<string, mixed>        $post_data Post scan payload.
	 * @param array<int, array<string,mixed>> $links   Internal links.
	 * @return array<string, mixed>
	 */
	public function analyze_post( array $post_data, array $links ): array {
		$post_id      = (int) ( $post_data['post_id'] ?? 0 );
		$link_count   = count( $links );
		$has_links    = $link_count > 0;
		$weak_count   = 0;
		$broken_count = 0;

		foreach ( $links as $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}

			if ( ! empty( $link['broken'] ) ) {
				++$broken_count;
			}

			$anchor = Helper::normalize_keyword( (string) ( $link['anchor'] ?? '' ) );

			if ( $this->is_weak_anchor( $anchor ) ) {
				++$weak_count;
			}
		}

		return array(
			'post_id'        => $post_id,
			'internal_count' => $link_count,
			'has_links'      => $has_links,
			'weak_anchors'   => $weak_count,
			'broken_links'   => $broken_count,
			'missing_links'  => ! $has_links,
		);
	}

	/**
	 * Whether a keyword occurrence is inside a protected HTML region.
	 *
	 * @param string $content  HTML content.
	 * @param int    $position Byte offset of the match.
	 * @return bool
	 */
	public function is_protected_position( string $content, int $position ): bool {
		$before = substr( $content, 0, $position );

		if ( false === $before ) {
			return true;
		}

		if ( $this->is_inside_tag( $before, 'a' ) ) {
			return true;
		}

		foreach ( array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $heading ) {
			if ( $this->is_inside_tag( $before, $heading ) ) {
				return true;
			}
		}

		if ( $this->is_inside_tag( $before, 'script' ) || $this->is_inside_tag( $before, 'style' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Whether the cursor is currently inside an open HTML tag.
	 *
	 * @param string $before   Content before the match.
	 * @param string $tag_name Tag name.
	 * @return bool
	 */
	private function is_inside_tag( string $before, string $tag_name ): bool {
		$pattern = '/<' . preg_quote( $tag_name, '/' ) . '\b[^>]*>/i';
		$closes  = '/<\/' . preg_quote( $tag_name, '/' ) . '\s*>/i';

		$opens  = preg_match_all( $pattern, $before );
		$closed = preg_match_all( $closes, $before );

		if ( false === $opens || false === $closed ) {
			return false;
		}

		return $opens > $closed;
	}

	/**
	 * Whether an anchor text is considered weak.
	 *
	 * @param string $anchor Normalized anchor text.
	 * @return bool
	 */
	private function is_weak_anchor( string $anchor ): bool {
		if ( '' === $anchor ) {
			return true;
		}

		if ( Helper::length( $anchor ) < self::ANCHOR_MIN_LENGTH ) {
			return true;
		}

		$weak_terms = array( 'click here', 'read more', 'here', 'link', 'this', 'more', 'اطلاعات بیشتر', 'بیشتر', 'اینجا', 'کلیک کنید' );

		return in_array( $anchor, $weak_terms, true );
	}

	/**
	 * Find weak anchor texts across the site.
	 *
	 * @param array<string, int> $anchor_index Anchor usage counts.
	 * @return array<string, int>
	 */
	private function find_weak_anchors( array $anchor_index ): array {
		$weak = array();

		foreach ( $anchor_index as $anchor => $count ) {
			if ( $this->is_weak_anchor( $anchor ) ) {
				$weak[ $anchor ] = $count;
			}
		}

		return $weak;
	}

	/**
	 * Calculate link distribution metrics.
	 *
	 * @param array<int, int> $outbound Outbound link counts.
	 * @param array<int, int> $inbound  Inbound link counts.
	 * @return array<string, mixed>
	 */
	private function link_distribution( array $outbound, array $inbound ): array {
		$all_ids = array_unique( array_merge( array_keys( $outbound ), array_keys( $inbound ) ) );
		$total   = count( $all_ids );

		if ( 0 === $total ) {
			return array(
				'total_pages'   => 0,
				'with_outbound' => 0,
				'with_inbound'  => 0,
				'avg_outbound'  => 0.0,
				'avg_inbound'   => 0.0,
			);
		}

		$with_out = count( array_filter( $outbound ) );
		$with_in  = count( array_filter( $inbound ) );

		return array(
			'total_pages'   => $total,
			'with_outbound' => $with_out,
			'with_inbound'  => $with_in,
			'avg_outbound'  => round( array_sum( $outbound ) / max( 1, $with_out ), 2 ),
			'avg_inbound'   => round( array_sum( $inbound ) / max( 1, $with_in ), 2 ),
		);
	}
}
