<?php
/**
 * Report builder.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns raw scan data into dashboard statistics and stores the final report.
 */
class Reporter {

	/**
	 * Storage abstraction.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Constructor.
	 *
	 * @param Database $database Storage abstraction.
	 */
	public function __construct( Database $database ) {
		$this->database = $database;
	}

	/**
	 * Create a fresh scan-state accumulator.
	 *
	 * @param array<int, int>    $queue      Post IDs queued for scanning.
	 * @param array<int, string> $post_types Post type slugs being scanned.
	 * @return array<string, mixed>
	 */
	public function create_state( array $queue, array $post_types ): array {
		return array(
			'status'          => 'running',
			'phase'           => 'scan',
			'queue'           => array_values( array_map( 'absint', $queue ) ),
			'scanned_ids'     => array(),
			'total_posts'     => count( $queue ),
			'processed_posts' => 0,
			'started_at'      => microtime( true ),
			'post_types'      => array_values( $post_types ),
		);
	}

	/**
	 * Build the derived statistics from scan results.
	 *
	 * @param array<int, array<string, mixed>> $posts        Scanned posts.
	 * @param array<string, mixed>             $analysis     Analyzer output.
	 * @param array<int, array<string, mixed>> $suggestions  Link suggestions.
	 * @param array<int, array<string, mixed>> $orphans      Orphan pages.
	 * @param float                              $duration   Scan duration.
	 * @return array<string, mixed>
	 */
	public function summarize(
		array $posts,
		array $analysis,
		array $suggestions,
		array $orphans,
		float $duration
	): array {
		$total_posts    = count( $posts );
		$total_pages    = 0;
		$total_internal = (int) ( $analysis['total_internal'] ?? 0 );
		$broken         = isset( $analysis['broken_links'] ) && is_array( $analysis['broken_links'] )
			? count( $analysis['broken_links'] )
			: 0;
		$with_links     = 0;

		foreach ( $posts as $post_data ) {
			if ( ! is_array( $post_data ) ) {
				continue;
			}

			if ( 'page' === ( $post_data['post_type'] ?? '' ) ) {
				++$total_pages;
			}

			if ( ! empty( $post_data['internal_links'] ) ) {
				++$with_links;
			}
		}

		$avg_links = $total_posts > 0 ? round( $total_internal / $total_posts, 2 ) : 0.0;
		$coverage  = $total_posts > 0 ? (int) round( ( $with_links / $total_posts ) * 100 ) : 0;

		return array(
			'total_posts'         => $total_posts,
			'total_pages'         => $total_pages,
			'total_internal_links'=> $total_internal,
			'avg_links_per_post'  => $avg_links,
			'orphan_pages'        => count( $orphans ),
			'broken_internal'     => $broken,
			'suggested_links'     => count( $suggestions ),
			'link_coverage'       => $coverage,
			'duration'            => round( max( 0.0, $duration ), 2 ),
			'duplicate_anchors' => count( $analysis['duplicate_anchors'] ?? array() ),
			'overlinked_pages'    => count( $analysis['overlinked'] ?? array() ),
			'weak_anchors'        => count( $analysis['weak_anchors'] ?? array() ),
			'distribution'        => $analysis['distribution'] ?? array(),
		);
	}

	/**
	 * Finalize a completed scan into a stored report.
	 *
	 * @param array<string, mixed>             $state       Scan state.
	 * @param array<int, array<string, mixed>> $posts       Scanned posts.
	 * @param array<string, mixed>             $analysis    Analyzer output.
	 * @param array<int, array<string, mixed>> $suggestions Suggestions.
	 * @param array<int, array<string, mixed>> $orphans     Orphans.
	 * @return array<string, mixed>
	 */
	public function finalize(
		array $state,
		array $posts,
		array $analysis,
		array $suggestions,
		array $orphans
	): array {
		$started  = (float) ( $state['started_at'] ?? microtime( true ) );
		$duration = max( 0.0, microtime( true ) - $started );

		$report = $this->summarize( $posts, $analysis, $suggestions, $orphans, $duration );
		$report['post_types']   = array_values( (array) ( $state['post_types'] ?? array() ) );
		$report['completed_at'] = time();

		$this->database->save_report( $report );
		$this->database->save_suggestions( $suggestions );
		$this->database->save_orphans( $orphans );

		return $report;
	}

	/**
	 * Retrieve the last stored report.
	 *
	 * @return array<string, mixed>
	 */
	public function get_last_report(): array {
		return $this->database->get_report();
	}

	/**
	 * Build a lightweight progress summary for AJAX responses.
	 *
	 * @param array<string, mixed> $state Scan state.
	 * @return array<string, mixed>
	 */
	public function progress_stats( array $state ): array {
		$report = $this->get_last_report();

		if ( ! empty( $report ) ) {
			return $report;
		}

		return array(
			'total_posts'    => (int) ( $state['processed_posts'] ?? 0 ),
			'queued_posts'   => (int) ( $state['total_posts'] ?? 0 ),
			'link_coverage'  => 0,
			'suggested_links'=> count( $this->database->get_suggestions() ),
			'orphan_pages'   => count( $this->database->get_orphans() ),
			'duration'       => round( max( 0.0, microtime( true ) - (float) ( $state['started_at'] ?? microtime( true ) ) ), 2 ),
		);
	}
}
