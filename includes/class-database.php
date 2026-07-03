<?php
/**
 * Storage abstraction.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persists scan state, reports, suggestions and indexes using the Options API and Transients.
 *
 * A Pro version can extend this class (and be swapped in via the `silf_storage` filter)
 * to persist the same data in custom database tables without changing any caller.
 */
class Database {

	/**
	 * Option key for the in-progress scan state.
	 */
	public const STATE_OPTION = 'silf_scan_state';

	/**
	 * Option key for the last completed report.
	 */
	public const REPORT_OPTION = 'silf_last_report';

	/**
	 * Option key for stored link suggestions.
	 */
	public const SUGGESTIONS_OPTION = 'silf_suggestions';

	/**
	 * Option key for orphan page data.
	 */
	public const ORPHANS_OPTION = 'silf_orphans';

	/**
	 * Option key for the keyword index.
	 */
	public const INDEX_OPTION = 'silf_keyword_index';

	/**
	 * Option key prefix for per-post scan results.
	 */
	public const POST_SCAN_PREFIX = 'silf_post_scan_';

	/**
	 * Transient key for computed caches.
	 */
	public const CACHE_TRANSIENT = 'silf_computed_cache';

	/**
	 * Retrieve the current scan state.
	 *
	 * @return array<string, mixed>
	 */
	public function get_state(): array {
		$state = get_option( self::STATE_OPTION, array() );

		return is_array( $state ) ? $state : array();
	}

	/**
	 * Persist the scan state.
	 *
	 * @param array<string, mixed> $state Scan state.
	 * @return void
	 */
	public function save_state( array $state ): void {
		update_option( self::STATE_OPTION, $state, false );
	}

	/**
	 * Delete the scan state.
	 *
	 * @return void
	 */
	public function delete_state(): void {
		delete_option( self::STATE_OPTION );
	}

	/**
	 * Whether a scan is currently in progress.
	 *
	 * @return bool
	 */
	public function has_active_scan(): bool {
		$state = $this->get_state();

		return isset( $state['status'] ) && 'running' === $state['status'];
	}

	/**
	 * Retrieve the last completed report.
	 *
	 * @return array<string, mixed>
	 */
	public function get_report(): array {
		$report = get_option( self::REPORT_OPTION, array() );

		return is_array( $report ) ? $report : array();
	}

	/**
	 * Persist a completed report.
	 *
	 * @param array<string, mixed> $report Report data.
	 * @return void
	 */
	public function save_report( array $report ): void {
		update_option( self::REPORT_OPTION, $report, false );
	}

	/**
	 * Delete the stored report.
	 *
	 * @return void
	 */
	public function delete_report(): void {
		delete_option( self::REPORT_OPTION );
	}

	/**
	 * Persist scan data for a single post.
	 *
	 * @param int                  $post_id Post ID.
	 * @param array<string, mixed> $data    Scan payload.
	 * @return void
	 */
	public function save_post_scan( int $post_id, array $data ): void {
		if ( $post_id <= 0 ) {
			return;
		}

		update_option( self::POST_SCAN_PREFIX . $post_id, $data, false );
	}

	/**
	 * Retrieve scan data for a single post.
	 *
	 * @param int $post_id Post ID.
	 * @return array<string, mixed>
	 */
	public function get_post_scan( int $post_id ): array {
		if ( $post_id <= 0 ) {
			return array();
		}

		$data = get_option( self::POST_SCAN_PREFIX . $post_id, array() );

		return is_array( $data ) ? $data : array();
	}

	/**
	 * Delete all per-post scan records for the given IDs.
	 *
	 * @param array<int, int> $post_ids Post IDs.
	 * @return void
	 */
	public function delete_post_scans( array $post_ids ): void {
		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;

			if ( $post_id > 0 ) {
				delete_option( self::POST_SCAN_PREFIX . $post_id );
			}
		}
	}

	/**
	 * Persist the keyword index.
	 *
	 * @param array<string, mixed> $index Keyword index.
	 * @return void
	 */
	public function save_index( array $index ): void {
		update_option( self::INDEX_OPTION, $index, false );
	}

	/**
	 * Retrieve the keyword index.
	 *
	 * @return array<string, mixed>
	 */
	public function get_index(): array {
		$index = get_option( self::INDEX_OPTION, array() );

		return is_array( $index ) ? $index : array();
	}

	/**
	 * Delete the keyword index.
	 *
	 * @return void
	 */
	public function delete_index(): void {
		delete_option( self::INDEX_OPTION );
	}

	/**
	 * Persist link suggestions.
	 *
	 * @param array<int, array<string, mixed>> $suggestions Suggestions list.
	 * @return void
	 */
	public function save_suggestions( array $suggestions ): void {
		update_option( self::SUGGESTIONS_OPTION, $suggestions, false );
	}

	/**
	 * Retrieve stored link suggestions.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_suggestions(): array {
		$suggestions = get_option( self::SUGGESTIONS_OPTION, array() );

		return is_array( $suggestions ) ? $suggestions : array();
	}

	/**
	 * Delete a single suggestion by its ID.
	 *
	 * @param string $suggestion_id Suggestion identifier.
	 * @return bool True when removed.
	 */
	public function delete_suggestion( string $suggestion_id ): bool {
		$suggestions = $this->get_suggestions();
		$found       = false;
		$filtered    = array();

		foreach ( $suggestions as $suggestion ) {
			if ( ! is_array( $suggestion ) ) {
				continue;
			}

			if ( ( $suggestion['id'] ?? '' ) === $suggestion_id ) {
				$found = true;
				continue;
			}

			$filtered[] = $suggestion;
		}

		if ( $found ) {
			$this->save_suggestions( array_values( $filtered ) );
		}

		return $found;
	}

	/**
	 * Persist orphan page data.
	 *
	 * @param array<int, array<string, mixed>> $orphans Orphan pages.
	 * @return void
	 */
	public function save_orphans( array $orphans ): void {
		update_option( self::ORPHANS_OPTION, $orphans, false );
	}

	/**
	 * Retrieve orphan page data.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_orphans(): array {
		$orphans = get_option( self::ORPHANS_OPTION, array() );

		return is_array( $orphans ) ? $orphans : array();
	}

	/**
	 * Retrieve a cached value.
	 *
	 * @param string $key Cache key.
	 * @return mixed|null
	 */
	public function get_cache( string $key ): mixed {
		$cache = get_transient( self::CACHE_TRANSIENT );

		if ( ! is_array( $cache ) || ! array_key_exists( $key, $cache ) ) {
			return null;
		}

		return $cache[ $key ];
	}

	/**
	 * Persist a cached value.
	 *
	 * @param string $key      Cache key.
	 * @param mixed  $value    Value to store.
	 * @param int    $lifetime Lifetime in seconds.
	 * @return void
	 */
	public function set_cache( string $key, mixed $value, int $lifetime ): void {
		$cache         = get_transient( self::CACHE_TRANSIENT );
		$cache         = is_array( $cache ) ? $cache : array();
		$cache[ $key ] = $value;

		set_transient( self::CACHE_TRANSIENT, $cache, max( 0, $lifetime ) );
	}

	/**
	 * Clear all cached data.
	 *
	 * @return void
	 */
	public function clear_cache(): void {
		delete_transient( self::CACHE_TRANSIENT );
	}

	/**
	 * Remove all plugin data created during scanning.
	 *
	 * @param array<int, int> $post_ids Scanned post IDs to clean up.
	 * @return void
	 */
	public function purge_scan_data( array $post_ids = array() ): void {
		$this->delete_state();
		$this->delete_report();
		$this->delete_index();
		delete_option( self::SUGGESTIONS_OPTION );
		delete_option( self::ORPHANS_OPTION );
		$this->clear_cache();

		if ( ! empty( $post_ids ) ) {
			$this->delete_post_scans( $post_ids );
		}
	}
}
