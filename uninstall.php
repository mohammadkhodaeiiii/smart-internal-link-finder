<?php
/**
 * Uninstall routine.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Delete all plugin data for the current site.
 *
 * @return void
 */
function silf_uninstall_site(): void {
	global $wpdb;

	delete_option( 'silf_settings' );
	delete_option( 'silf_scan_state' );
	delete_option( 'silf_last_report' );
	delete_option( 'silf_suggestions' );
	delete_option( 'silf_orphans' );
	delete_option( 'silf_keyword_index' );
	delete_transient( 'silf_computed_cache' );

	if ( isset( $wpdb->options ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'silf_post_scan_%'" );
	}
}

if ( is_multisite() ) {
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);

	foreach ( $site_ids as $site_id ) {
		switch_to_blog( (int) $site_id );
		silf_uninstall_site();
		restore_current_blog();
	}

	delete_site_option( 'silf_settings' );
} else {
	silf_uninstall_site();
}
