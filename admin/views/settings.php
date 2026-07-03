<?php
/**
 * Settings view.
 *
 * @package SmartInternalLinkFinder
 *
 * @var string $reset_url Nonce-protected reset URL.
 * @var string $notice    Notice key from query string.
 * @var Admin  $admin     Admin service.
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap silf-wrap silf-settings">
	<h1 class="silf-title">
		<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span>
		<?php echo esc_html__( 'تنظیمات', 'smart-internal-link-finder' ); ?>
	</h1>

	<?php
	if ( 'reset' === ( $notice ?? '' ) && isset( $admin ) && $admin instanceof Admin ) {
		$admin->render_notice( 'success', __( 'تنظیمات به مقادیر پیش‌فرض بازنشانی شد.', 'smart-internal-link-finder' ) );
	}
	?>

	<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
		<?php
		settings_fields( Settings::OPTION_GROUP );
		do_settings_sections( Settings::PAGE );
		submit_button();
		?>
	</form>

	<hr>

	<h2><?php echo esc_html__( 'بازنشانی', 'smart-internal-link-finder' ); ?></h2>
	<p class="description"><?php echo esc_html__( 'همه تنظیمات را به مقدار پیش‌فرض بازمی‌گرداند. این عمل قابل بازگشت نیست.', 'smart-internal-link-finder' ); ?></p>
	<p>
		<a
			href="<?php echo esc_url( $reset_url ); ?>"
			class="button button-secondary silf-reset"
			data-silf-confirm="<?php echo esc_attr__( 'همه تنظیمات به پیش‌فرض بازنشانی شوند؟', 'smart-internal-link-finder' ); ?>"
		>
			<?php echo esc_html__( 'بازنشانی تنظیمات', 'smart-internal-link-finder' ); ?>
		</a>
	</p>
</div>
