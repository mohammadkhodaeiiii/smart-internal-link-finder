<?php
/**
 * Dashboard view.
 *
 * @package SmartInternalLinkFinder
 *
 * @var array<string, mixed> $report          Last stored report.
 * @var bool                 $has_active_scan Whether a scan is in progress.
 * @var bool                 $enabled         Whether scanning is enabled.
 * @var array<int, string>   $post_types      Selected post types.
 * @var string               $suggestions_url Suggestions page URL.
 * @var string               $orphans_url     Orphan pages URL.
 * @var string               $reports_url     Reports page URL.
 * @var string               $settings_url    Settings page URL.
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$silf_has_report = ! empty( $report ) && isset( $report['total_posts'] );
$silf_coverage   = (int) ( $report['link_coverage'] ?? 0 );
$silf_can_scan   = $enabled && ! empty( $post_types );
?>
<div class="wrap silf-wrap">
	<h1 class="silf-title">
		<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
		<?php echo esc_html__( 'لینک‌ساز داخلی هوشمند', 'smart-internal-link-finder' ); ?>
	</h1>
	<p class="silf-subtitle"><?php echo esc_html__( 'محتوای خود را اسکن کنید، فرصت‌های لینک‌سازی داخلی را بیابید و ساختار سئو را بهبود دهید.', 'smart-internal-link-finder' ); ?></p>

	<?php if ( ! $enabled ) : ?>
		<div class="notice notice-warning silf-inline-notice">
			<p>
				<?php echo esc_html__( 'اسکنر در حال حاضر غیرفعال است.', 'smart-internal-link-finder' ); ?>
				<a href="<?php echo esc_url( $settings_url ); ?>"><?php echo esc_html__( 'آن را در تنظیمات فعال کنید', 'smart-internal-link-finder' ); ?></a>
			</p>
		</div>
	<?php elseif ( empty( $post_types ) ) : ?>
		<div class="notice notice-warning silf-inline-notice">
			<p>
				<?php echo esc_html__( 'هیچ نوع نوشته‌ای برای اسکن انتخاب نشده است.', 'smart-internal-link-finder' ); ?>
				<a href="<?php echo esc_url( $settings_url ); ?>"><?php echo esc_html__( 'انواع نوشته را در تنظیمات انتخاب کنید', 'smart-internal-link-finder' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<div class="silf-card silf-scanner" data-silf-scanner data-silf-can-scan="<?php echo $silf_can_scan ? '1' : '0'; ?>" data-silf-active="<?php echo $has_active_scan ? '1' : '0'; ?>">
		<div class="silf-scanner-controls">
			<button type="button" class="button button-primary button-hero" data-silf-start <?php disabled( ! $silf_can_scan ); ?>>
				<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
				<?php echo esc_html__( 'شروع اسکن', 'smart-internal-link-finder' ); ?>
			</button>
			<button type="button" class="button button-hero" data-silf-cancel hidden>
				<span class="dashicons dashicons-no" aria-hidden="true"></span>
				<?php echo esc_html__( 'لغو', 'smart-internal-link-finder' ); ?>
			</button>
			<button type="button" class="button" data-silf-clear>
				<span class="dashicons dashicons-trash" aria-hidden="true"></span>
				<?php echo esc_html__( 'پاک‌سازی کش', 'smart-internal-link-finder' ); ?>
			</button>
		</div>

		<div class="silf-progress-wrap">
			<div class="silf-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" data-silf-progressbar>
				<span class="silf-progress-fill" data-silf-progress-fill style="width:0%;"></span>
			</div>
			<div class="silf-progress-meta">
				<span class="silf-status" data-silf-status aria-live="polite"><?php echo esc_html__( 'آماده', 'smart-internal-link-finder' ); ?></span>
				<span class="silf-progress-text" data-silf-progress-text>0%</span>
			</div>
		</div>
	</div>

	<?php if ( $silf_has_report ) : ?>
		<div class="silf-score-row">
			<div class="silf-score" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: percentage. */ __( 'پوشش لینک: %d درصد', 'smart-internal-link-finder' ), $silf_coverage ) ); ?>" style="--silf-score: <?php echo (int) $silf_coverage; ?>;">
				<span class="silf-score-value"><?php echo esc_html( number_format_i18n( $silf_coverage ) ); ?>%</span>
				<span class="silf-score-label"><?php echo esc_html__( 'پوشش لینک', 'smart-internal-link-finder' ); ?></span>
			</div>
			<div class="silf-score-meta">
				<?php
				$silf_completed = (int) ( $report['completed_at'] ?? 0 );
				if ( $silf_completed > 0 ) :
					?>
					<p>
						<strong><?php echo esc_html__( 'آخرین اسکن:', 'smart-internal-link-finder' ); ?></strong>
						<?php echo esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $silf_completed ) ); ?>
					</p>
				<?php endif; ?>
				<p>
					<strong><?php echo esc_html__( 'مدت:', 'smart-internal-link-finder' ); ?></strong>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: number of seconds. */
							__( '%s ثانیه', 'smart-internal-link-finder' ),
							Helper::format_duration( (float) ( $report['duration'] ?? 0 ) )
						)
					);
					?>
				</p>
				<p class="silf-actions">
					<a class="button button-primary" href="<?php echo esc_url( $suggestions_url ); ?>"><?php echo esc_html__( 'مشاهده پیشنهادها', 'smart-internal-link-finder' ); ?></a>
					<a class="button" href="<?php echo esc_url( $orphans_url ); ?>"><?php echo esc_html__( 'صفحات یتیم', 'smart-internal-link-finder' ); ?></a>
					<a class="button" href="<?php echo esc_url( $reports_url ); ?>"><?php echo esc_html__( 'گزارش کامل', 'smart-internal-link-finder' ); ?></a>
				</p>
			</div>
		</div>

		<div class="silf-cards">
			<?php
			$silf_cards = array(
				array(
					'label' => __( 'کل نوشته‌ها', 'smart-internal-link-finder' ),
					'value' => (int) ( $report['total_posts'] ?? 0 ),
					'icon'  => 'dashicons-admin-post',
					'tone'  => 'neutral',
				),
				array(
					'label' => __( 'کل برگه‌ها', 'smart-internal-link-finder' ),
					'value' => (int) ( $report['total_pages'] ?? 0 ),
					'icon'  => 'dashicons-admin-page',
					'tone'  => 'neutral',
				),
				array(
					'label' => __( 'لینک‌های داخلی', 'smart-internal-link-finder' ),
					'value' => (int) ( $report['total_internal_links'] ?? 0 ),
					'icon'  => 'dashicons-admin-links',
					'tone'  => 'good',
				),
				array(
					'label' => __( 'لینک‌های پیشنهادی', 'smart-internal-link-finder' ),
					'value' => (int) ( $report['suggested_links'] ?? 0 ),
					'icon'  => 'dashicons-lightbulb',
					'tone'  => 'info',
				),
				array(
					'label' => __( 'صفحات یتیم', 'smart-internal-link-finder' ),
					'value' => (int) ( $report['orphan_pages'] ?? 0 ),
					'icon'  => 'dashicons-warning',
					'tone'  => 'warn',
				),
				array(
					'label' => __( 'لینک‌های شکسته', 'smart-internal-link-finder' ),
					'value' => (int) ( $report['broken_internal'] ?? 0 ),
					'icon'  => 'dashicons-dismiss',
					'tone'  => 'bad',
				),
			);

			foreach ( $silf_cards as $silf_card ) :
				?>
				<div class="silf-card silf-card--<?php echo esc_attr( $silf_card['tone'] ); ?>">
					<span class="dashicons <?php echo esc_attr( $silf_card['icon'] ); ?>" aria-hidden="true"></span>
					<span class="silf-card-value"><?php echo esc_html( number_format_i18n( $silf_card['value'] ) ); ?></span>
					<span class="silf-card-label"><?php echo esc_html( $silf_card['label'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="silf-chart-card silf-card">
			<h2 class="silf-section-title"><?php echo esc_html__( 'توزیع لینک', 'smart-internal-link-finder' ); ?></h2>
			<canvas id="silf-distribution-chart" width="600" height="220" aria-label="<?php echo esc_attr__( 'نمودار توزیع لینک', 'smart-internal-link-finder' ); ?>" role="img"></canvas>
			<script>
			(function(){
				var canvas = document.getElementById('silf-distribution-chart');
				if (!canvas || !canvas.getContext) { return; }
				var ctx = canvas.getContext('2d');
				var data = <?php echo wp_json_encode(
					array(
						'internal' => (int) ( $report['total_internal_links'] ?? 0 ),
						'suggested'=> (int) ( $report['suggested_links'] ?? 0 ),
						'orphans'  => (int) ( $report['orphan_pages'] ?? 0 ),
						'broken'   => (int) ( $report['broken_internal'] ?? 0 ),
					)
				); ?>;
				var labels = ['<?php echo esc_js( __( 'داخلی', 'smart-internal-link-finder' ) ); ?>','<?php echo esc_js( __( 'پیشنهادی', 'smart-internal-link-finder' ) ); ?>','<?php echo esc_js( __( 'یتیم', 'smart-internal-link-finder' ) ); ?>','<?php echo esc_js( __( 'شکسته', 'smart-internal-link-finder' ) ); ?>'];
				var values = [data.internal, data.suggested, data.orphans, data.broken];
				var colors = ['#2271b1','#7c3aed','#dba617','#d63638'];
				var max = Math.max.apply(null, values.concat([1]));
				var w = canvas.width, h = canvas.height, pad = 40, barW = 90, gap = 30;
				ctx.clearRect(0,0,w,h);
				ctx.font = '12px sans-serif';
				ctx.fillStyle = '#50575e';
				values.forEach(function(v,i){
					var x = pad + i * (barW + gap);
					var barH = (v / max) * (h - pad * 2);
					var y = h - pad - barH;
					ctx.fillStyle = colors[i];
					ctx.fillRect(x, y, barW, barH);
					ctx.fillStyle = '#1d2327';
					ctx.textAlign = 'center';
					ctx.fillText(String(v), x + barW/2, y - 6);
					ctx.fillStyle = '#50575e';
					ctx.fillText(labels[i], x + barW/2, h - 12);
				});
			})();
			</script>
		</div>
	<?php else : ?>
		<div class="silf-card silf-empty-state">
			<span class="dashicons dashicons-admin-links" aria-hidden="true"></span>
			<h2><?php echo esc_html__( 'هنوز هیچ اسکنی اجرا نشده است', 'smart-internal-link-finder' ); ?></h2>
			<p><?php echo esc_html__( 'اولین اسکن خود را اجرا کنید تا فرصت‌های لینک‌سازی داخلی و صفحات یتیم را کشف کنید.', 'smart-internal-link-finder' ); ?></p>
		</div>
	<?php endif; ?>
</div>
