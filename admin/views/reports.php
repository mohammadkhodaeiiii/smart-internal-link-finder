<?php
/**
 * Reports view.
 *
 * @package SmartInternalLinkFinder
 *
 * @var array<string, mixed> $report        Last stored report.
 * @var string               $dashboard_url Dashboard page URL.
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$silf_has_report = ! empty( $report ) && isset( $report['total_posts'] );
?>
<div class="wrap silf-wrap">
	<h1 class="silf-title">
		<span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>
		<?php echo esc_html__( 'گزارش‌ها', 'smart-internal-link-finder' ); ?>
	</h1>

	<?php if ( ! $silf_has_report ) : ?>
		<div class="silf-card silf-empty-state">
			<span class="dashicons dashicons-chart-bar" aria-hidden="true"></span>
			<h2><?php echo esc_html__( 'هیچ گزارشی موجود نیست', 'smart-internal-link-finder' ); ?></h2>
			<p><?php echo esc_html__( 'برای تولید گزارش تفصیلی لینک‌سازی داخلی یک اسکن اجرا کنید.', 'smart-internal-link-finder' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( $dashboard_url ); ?>">
				<?php echo esc_html__( 'رفتن به پیشخوان', 'smart-internal-link-finder' ); ?>
			</a>
		</div>
	<?php else : ?>
		<div class="silf-summary-line">
			<?php
			$silf_completed = (int) ( $report['completed_at'] ?? 0 );
			if ( $silf_completed > 0 ) {
				printf(
					/* translators: %s: formatted date/time. */
					esc_html__( 'آخرین اسکن در %s کامل شد.', 'smart-internal-link-finder' ),
					'<strong>' . esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $silf_completed ) ) . '</strong>'
				);
			}
			?>
		</div>

		<table class="widefat striped silf-report-table">
			<caption class="screen-reader-text"><?php echo esc_html__( 'خلاصه گزارش لینک‌سازی داخلی', 'smart-internal-link-finder' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php echo esc_html__( 'شاخص', 'smart-internal-link-finder' ); ?></th>
					<th scope="col" class="silf-num"><?php echo esc_html__( 'مقدار', 'smart-internal-link-finder' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$silf_rows = array(
					__( 'کل نوشته‌ها', 'smart-internal-link-finder' )           => (int) ( $report['total_posts'] ?? 0 ),
					__( 'کل برگه‌ها', 'smart-internal-link-finder' )           => (int) ( $report['total_pages'] ?? 0 ),
					__( 'کل لینک‌های داخلی', 'smart-internal-link-finder' )  => (int) ( $report['total_internal_links'] ?? 0 ),
					__( 'میانگین لینک در هر نوشته', 'smart-internal-link-finder' )=> (float) ( $report['avg_links_per_post'] ?? 0 ),
					__( 'صفحات یتیم', 'smart-internal-link-finder' )          => (int) ( $report['orphan_pages'] ?? 0 ),
					__( 'لینک‌های داخلی شکسته', 'smart-internal-link-finder' ) => (int) ( $report['broken_internal'] ?? 0 ),
					__( 'لینک‌های پیشنهادی', 'smart-internal-link-finder' )         => (int) ( $report['suggested_links'] ?? 0 ),
					__( 'پوشش لینک', 'smart-internal-link-finder' )           => (int) ( $report['link_coverage'] ?? 0 ) . '%',
					__( 'متن‌های لنگر تکراری', 'smart-internal-link-finder' )  => (int) ( $report['duplicate_anchors'] ?? 0 ),
					__( 'صفحات بیش‌ازحد لینک‌شده', 'smart-internal-link-finder' )      => (int) ( $report['overlinked_pages'] ?? 0 ),
					__( 'متن‌های لنگر ضعیف', 'smart-internal-link-finder' )     => (int) ( $report['weak_anchors'] ?? 0 ),
				);

				foreach ( $silf_rows as $silf_label => $silf_value ) :
					?>
					<tr>
						<th scope="row"><?php echo esc_html( $silf_label ); ?></th>
						<td class="silf-num">
							<?php
							echo is_float( $silf_value )
								? esc_html( number_format_i18n( $silf_value, 2 ) )
								: esc_html( is_int( $silf_value ) ? number_format_i18n( $silf_value ) : (string) $silf_value );
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
			<tfoot>
				<tr>
					<th scope="row"><?php echo esc_html__( 'مدت اسکن', 'smart-internal-link-finder' ); ?></th>
					<td class="silf-num">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: number of seconds. */
								__( '%s ثانیه', 'smart-internal-link-finder' ),
								Helper::format_duration( (float) ( $report['duration'] ?? 0 ) )
							)
						);
						?>
					</td>
				</tr>
			</tfoot>
		</table>

		<p class="silf-actions">
			<a class="button button-primary" href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo esc_html__( 'اجرای اسکن جدید', 'smart-internal-link-finder' ); ?></a>
		</p>
	<?php endif; ?>
</div>
