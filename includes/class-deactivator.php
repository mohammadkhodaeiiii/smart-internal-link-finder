<?php
/**
 * Deactivation routine.
 *
 * @package SmartInternalLinkFinder
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Handles cleanup of transient/temporary data on deactivation.
 *
 * Persistent settings, reports and suggestions are intentionally preserved;
 * they are only removed on uninstall.
 */
final class Deactivator {

	/**
	 * Remove temporary data created by the plugin.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		delete_option( Database::STATE_OPTION );

		/**
		 * Fires during plugin deactivation so add-ons can clean up too.
		 */
		do_action( 'silf_deactivate' );
	}
}
