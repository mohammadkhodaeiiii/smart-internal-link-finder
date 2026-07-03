<?php
/**
 * Content scanner.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

use WP_Query;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Walks published content in memory-efficient batches, extracts links and keywords,
 * then delegates indexing, analysis and suggestion generation to dedicated services.
 */
class Scanner {

	/**
	 * Storage abstraction.
	 *
	 * @var Database
	 */
	private Database $database;

	/**
	 * Cache layer.
	 *
	 * @var Cache
	 */
	private Cache $cache;

	/**
	 * Keyword extractor.
	 *
	 * @var KeywordExtractor
	 */
	private KeywordExtractor $keyword_extractor;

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
	 * Link suggester.
	 *
	 * @var LinkSuggester
	 */
	private LinkSuggester $link_suggester;

	/**
	 * Orphan detector.
	 *
	 * @var OrphanDetector
	 */
	private OrphanDetector $orphan_detector;

	/**
	 * Reporter.
	 *
	 * @var Reporter
	 */
	private Reporter $reporter;

	/**
	 * Constructor.
	 *
	 * @param Database         $database          Storage abstraction.
	 * @param Cache            $cache             Cache layer.
	 * @param KeywordExtractor $keyword_extractor Keyword extractor.
	 * @param Indexer          $indexer           Indexer.
	 * @param Analyzer         $analyzer          Analyzer.
	 * @param LinkSuggester    $link_suggester    Link suggester.
	 * @param OrphanDetector   $orphan_detector   Orphan detector.
	 * @param Reporter         $reporter          Reporter.
	 */
	public function __construct(
		Database $database,
		Cache $cache,
		KeywordExtractor $keyword_extractor,
		Indexer $indexer,
		Analyzer $analyzer,
		LinkSuggester $link_suggester,
		OrphanDetector $orphan_detector,
		Reporter $reporter
	) {
		$this->database          = $database;
		$this->cache             = $cache;
		$this->keyword_extractor = $keyword_extractor;
		$this->indexer           = $indexer;
		$this->analyzer          = $analyzer;
		$this->link_suggester    = $link_suggester;
		$this->orphan_detector   = $orphan_detector;
		$this->reporter          = $reporter;
	}

	/**
	 * Start a new scan.
	 *
	 * @return array<string, mixed>
	 */
	public function start(): array {
		$settings   = Helper::get_settings();
		$post_types = Helper::sanitize_post_types( $settings['post_types'] ?? array() );

		if ( empty( $post_types ) ) {
			$post_types = array( 'post', 'page' );
		}

		$limit = Helper::clamp_int( $settings['max_scan_limit'] ?? 500, Helper::LIMIT_MIN, Helper::LIMIT_MAX );
		$queue = $this->collect_post_ids( $post_types, $limit );

		$this->database->purge_scan_data();

		$state = $this->reporter->create_state( $queue, $post_types );
		$this->database->save_state( $state );

		return $this->progress( $state );
	}

	/**
	 * Process the next batch.
	 *
	 * @return array<string, mixed>
	 */
	public function process_batch(): array {
		$state = $this->database->get_state();

		if ( empty( $state ) || 'running' !== ( $state['status'] ?? '' ) ) {
			return array(
				'status'          => 'idle',
				'processed_posts' => 0,
				'total_posts'     => 0,
				'percent'         => 0,
				'stats'           => $this->reporter->get_last_report(),
			);
		}

		$phase = (string) ( $state['phase'] ?? 'scan' );

		if ( 'scan' === $phase ) {
			return $this->process_scan_batch( $state );
		}

		if ( 'analyze' === $phase ) {
			return $this->process_analysis( $state );
		}

		return $this->progress( $state );
	}

	/**
	 * Cancel the current scan.
	 *
	 * @return array<string, mixed>
	 */
	public function cancel(): array {
		$state     = $this->database->get_state();
		$scanned   = isset( $state['scanned_ids'] ) && is_array( $state['scanned_ids'] ) ? $state['scanned_ids'] : array();
		$this->database->purge_scan_data( $scanned );

		return array(
			'status'          => 'cancelled',
			'processed_posts' => 0,
			'total_posts'     => 0,
			'percent'         => 0,
		);
	}

	/**
	 * Process one scan batch.
	 *
	 * @param array<string, mixed> $state Scan state.
	 * @return array<string, mixed>
	 */
	private function process_scan_batch( array $state ): array {
		$batch_size = Helper::clamp_int( Helper::get_setting( 'batch_size', 20 ), Helper::BATCH_MIN, Helper::BATCH_MAX );
		$queue      = isset( $state['queue'] ) && is_array( $state['queue'] ) ? $state['queue'] : array();
		$ids        = array_splice( $queue, 0, $batch_size );
		$scanned    = isset( $state['scanned_ids'] ) && is_array( $state['scanned_ids'] ) ? $state['scanned_ids'] : array();

		foreach ( $ids as $post_id ) {
			$post_id = (int) $post_id;
			$data    = $this->scan_post( $post_id );

			if ( ! empty( $data ) ) {
				$this->database->save_post_scan( $post_id, $data );
				$scanned[] = $post_id;
			}

			++$state['processed_posts'];
		}

		$state['queue']       = array_values( $queue );
		$state['scanned_ids'] = array_values( array_unique( $scanned ) );

		if ( empty( $state['queue'] ) ) {
			$state['phase'] = 'analyze';
			$this->database->save_state( $state );

			return $this->process_analysis( $state );
		}

		$this->database->save_state( $state );

		return $this->progress( $state );
	}

	/**
	 * Run indexing, analysis, suggestions and orphan detection.
	 *
	 * @param array<string, mixed> $state Scan state.
	 * @return array<string, mixed>
	 */
	private function process_analysis( array $state ): array {
		$posts = $this->load_scanned_posts( $state );
		$index = $this->indexer->build( $posts );

		$this->database->save_index( $index );

		$analysis    = $this->analyzer->analyze_all( $posts );
		$suggestions = $this->link_suggester->suggest( $posts, $index, $analysis );
		$orphans     = $this->orphan_detector->detect( $posts, $analysis );
		$report      = $this->reporter->finalize( $state, $posts, $analysis, $suggestions, $orphans );

		$this->database->delete_state();

		return array(
			'status'          => 'complete',
			'processed_posts' => (int) ( $state['processed_posts'] ?? 0 ),
			'total_posts'     => (int) ( $state['total_posts'] ?? 0 ),
			'percent'         => 100,
			'stats'           => $report,
		);
	}

	/**
	 * Load all scanned post payloads from storage.
	 *
	 * @param array<string, mixed> $state Scan state.
	 * @return array<int, array<string, mixed>>
	 */
	private function load_scanned_posts( array $state ): array {
		$posts = array();
		$ids   = isset( $state['scanned_ids'] ) && is_array( $state['scanned_ids'] ) ? $state['scanned_ids'] : array();

		foreach ( $ids as $post_id ) {
			$post_id = (int) $post_id;
			$data    = $this->database->get_post_scan( $post_id );

			if ( ! empty( $data ) ) {
				$posts[ $post_id ] = $data;
			}
		}

		return $posts;
	}

	/**
	 * Scan a single post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	private function scan_post( int $post_id ): array {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return array();
		}

		$content      = (string) $post->post_content;
		$plain        = Helper::strip_html( $content );
		$internal     = array();
		$external     = array();
		$images       = array();
		$categories   = array();
		$tags         = array();

		foreach ( $this->extract_links( $content ) as $link ) {
			if ( Helper::is_internal_url( (string) ( $link['url'] ?? '' ) ) ) {
				$target_id         = Helper::url_to_post_id( (string) ( $link['url'] ?? '' ) );
				$link['target_id'] = $target_id;
				$link['broken']    = $this->is_broken_internal( (string) ( $link['url'] ?? '' ), $target_id );
				$internal[]        = $link;
			} else {
				$external[] = $link;
			}
		}

		foreach ( $this->extract_images( $content ) as $image ) {
			$images[] = $image;
		}

		$categories = array();
		$tags       = array();

		$tax_objects = wp_get_post_terms( $post_id, array( 'category', 'post_tag' ) );

		if ( ! is_wp_error( $tax_objects ) ) {
			foreach ( $tax_objects as $term ) {
				if ( ! $term instanceof \WP_Term ) {
					continue;
				}

				if ( 'category' === $term->taxonomy ) {
					$categories[] = $term->name;
				} elseif ( 'post_tag' === $term->taxonomy ) {
					$tags[] = $term->name;
				}
			}
		}

		$url = get_permalink( $post_id );

		return array(
			'post_id'        => $post_id,
			'title'          => (string) get_the_title( $post_id ),
			'slug'           => (string) $post->post_name,
			'post_type'      => (string) $post->post_type,
			'content'        => $content,
			'plain_content'  => $plain,
			'url'            => is_string( $url ) ? $url : '',
			'internal_links' => $internal,
			'external_links' => $external,
			'images'         => $images,
			'categories'     => $categories,
			'tags'           => $tags,
		);
	}

	/**
	 * Collect post IDs to scan.
	 *
	 * @param array<int, string> $post_types Post types.
	 * @param int                $limit      Maximum posts.
	 * @return array<int, int>
	 */
	private function collect_post_ids( array $post_types, int $limit ): array {
		$query = new WP_Query(
			array(
				'post_type'              => $post_types,
				'post_status'            => 'publish',
				'posts_per_page'         => $limit,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'ignore_sticky_posts'    => true,
				'orderby'                => 'ID',
				'order'                  => 'ASC',
			)
		);

		$ids = array_map( 'absint', (array) $query->posts );

		return array_values( array_filter( $ids ) );
	}

	/**
	 * Build a progress payload.
	 *
	 * @param array<string, mixed> $state Scan state.
	 * @return array<string, mixed>
	 */
	private function progress( array $state ): array {
		$total     = (int) ( $state['total_posts'] ?? 0 );
		$processed = (int) ( $state['processed_posts'] ?? 0 );
		$percent   = $total > 0 ? (int) floor( ( $processed / $total ) * 100 ) : 0;
		$phase     = (string) ( $state['phase'] ?? 'scan' );

		if ( 'analyze' === $phase ) {
			$percent = min( 99, max( $percent, 95 ) );
		}

		return array(
			'status'          => (string) ( $state['status'] ?? 'running' ),
			'phase'           => $phase,
			'processed_posts' => $processed,
			'total_posts'     => $total,
			'percent'         => min( 100, max( 0, $percent ) ),
			'stats'           => $this->reporter->progress_stats( $state ),
		);
	}

	/**
	 * Extract anchor links from HTML.
	 *
	 * @param string $content HTML content.
	 * @return array<int, array<string, mixed>>
	 */
	private function extract_links( string $content ): array {
		if ( '' === trim( $content ) || false === stripos( $content, '<a' ) ) {
			return array();
		}

		if ( ! preg_match_all( '/<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', $content, $matches, PREG_SET_ORDER ) ) {
			return array();
		}

		$links = array();

		foreach ( $matches as $match ) {
			$url    = html_entity_decode( (string) ( $match[1] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$anchor = Helper::strip_html( (string) ( $match[2] ?? '' ) );

			if ( '' === $url ) {
				continue;
			}

			$links[] = array(
				'url'    => $url,
				'anchor' => $anchor,
			);
		}

		return $links;
	}

	/**
	 * Extract image tags from HTML.
	 *
	 * @param string $content HTML content.
	 * @return array<int, array<string, string>>
	 */
	private function extract_images( string $content ): array {
		if ( '' === trim( $content ) || false === stripos( $content, '<img' ) ) {
			return array();
		}

		if ( ! preg_match_all( '/<img\b[^>]*>/i', $content, $matches ) ) {
			return array();
		}

		$images = array();

		foreach ( $matches[0] as $tag ) {
			$src = '';

			if ( preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $tag, $src_match ) ) {
				$src = html_entity_decode( (string) ( $src_match[1] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}

			$alt = '';

			if ( preg_match( '/\balt=["\']([^"\']*)["\']/i', $tag, $alt_match ) ) {
				$alt = html_entity_decode( (string) ( $alt_match[1] ?? '' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			}

			$images[] = array(
				'src' => $src,
				'alt' => $alt,
			);
		}

		return $images;
	}

	/**
	 * Whether an internal URL is broken.
	 *
	 * @param string $url       Link URL.
	 * @param int    $target_id Resolved post ID.
	 * @return bool
	 */
	private function is_broken_internal( string $url, int $target_id ): bool {
		if ( $target_id > 0 ) {
			$target = get_post( $target_id );

			return ! ( $target instanceof \WP_Post ) || 'publish' !== $target->post_status;
		}

		if ( 0 === strpos( $url, '#' ) ) {
			return false;
		}

		return Helper::is_internal_url( $url );
	}
}
