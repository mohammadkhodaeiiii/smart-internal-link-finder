<?php
/**
 * Admin notice partial.
 *
 * @package SmartInternalLinkFinder
 *
 * @var string $type    Notice type.
 * @var string $message Message text.
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$silf_allowed_types = array( 'success', 'error', 'warning', 'info' );
$silf_type          = in_array( $type ?? '', $silf_allowed_types, true ) ? $type : 'info';
$silf_message       = isset( $message ) ? (string) $message : '';

if ( '' === $silf_message ) {
	return;
}
?>
<div class="notice notice-<?php echo esc_attr( $silf_type ); ?> is-dismissible">
	<p><?php echo esc_html( $silf_message ); ?></p>
</div>
