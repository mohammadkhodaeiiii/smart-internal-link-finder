<?php
/**
 * Suggestions view.
 *
 * @package SmartInternalLinkFinder
 *
 * @var array<int, array<string, mixed>> $suggestions Link suggestions.
 * @var string                           $search      Search query.
 * @var int                              $min_rel     Minimum relevance.
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap silf-wrap">
	<h1 class="silf-title">
		<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
		<?php echo esc_html__( 'پیشنهادهای لینک', 'smart-internal-link-finder' ); ?>
	</h1>
	<p class="silf-subtitle"><?php echo esc_html__( 'فرصت‌های لینک داخلی متنی، مرتب‌شده بر اساس امتیاز ارتباط.', 'smart-internal-link-finder' ); ?></p>

	<form method="get" class="silf-filters">
		<input type="hidden" name="page" value="<?php echo esc_attr( Admin::SUGGESTIONS_SLUG ); ?>">
		<label>
			<span class="screen-reader-text"><?php echo esc_html__( 'جستجو', 'smart-internal-link-finder' ); ?></span>
			<input type="search" name="silf_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php echo esc_attr__( 'جستجوی پیشنهادها…', 'smart-internal-link-finder' ); ?>">
		</label>
		<label>
			<span class="screen-reader-text"><?php echo esc_html__( 'حداقل ارتباط', 'smart-internal-link-finder' ); ?></span>
			<input type="number" name="silf_min_rel" value="<?php echo esc_attr( (string) $min_rel ); ?>" min="0" max="100" class="small-text" placeholder="<?php echo esc_attr__( 'حداقل ٪', 'smart-internal-link-finder' ); ?>">
		</label>
		<button type="submit" class="button"><?php echo esc_html__( 'فیلتر', 'smart-internal-link-finder' ); ?></button>
	</form>

	<?php if ( empty( $suggestions ) ) : ?>
		<div class="silf-card silf-empty-state">
			<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
			<h2><?php echo esc_html__( 'هیچ پیشنهادی موجود نیست', 'smart-internal-link-finder' ); ?></h2>
			<p><?php echo esc_html__( 'برای تولید پیشنهاد لینک، از پیشخوان یک اسکن اجرا کنید.', 'smart-internal-link-finder' ); ?></p>
			<a class="button button-primary button-hero" href="<?php echo esc_url( add_query_arg( 'page', Admin::MENU_SLUG, admin_url( 'admin.php' ) ) ); ?>">
				<?php echo esc_html__( 'رفتن به پیشخوان', 'smart-internal-link-finder' ); ?>
			</a>
		</div>
	<?php else : ?>
		<table class="widefat striped silf-suggestions-table">
			<caption class="screen-reader-text"><?php echo esc_html__( 'پیشنهادهای لینک داخلی', 'smart-internal-link-finder' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php echo esc_html__( 'مبدأ', 'smart-internal-link-finder' ); ?></th>
					<th scope="col"><?php echo esc_html__( 'متن لنگر', 'smart-internal-link-finder' ); ?></th>
					<th scope="col"><?php echo esc_html__( 'مقصد', 'smart-internal-link-finder' ); ?></th>
					<th scope="col" class="silf-num"><?php echo esc_html__( 'ارتباط', 'smart-internal-link-finder' ); ?></th>
					<th scope="col"><?php echo esc_html__( 'عملیات', 'smart-internal-link-finder' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $suggestions as $silf_row ) : ?>
					<tr data-silf-suggestion-row data-suggestion-id="<?php echo esc_attr( (string) ( $silf_row['id'] ?? '' ) ); ?>">
						<td>
							<strong><?php echo esc_html( (string) ( $silf_row['source_title'] ?? '' ) ); ?></strong>
						</td>
						<td><code><?php echo esc_html( (string) ( $silf_row['keyword'] ?? '' ) ); ?></code></td>
						<td>
							<strong><?php echo esc_html( (string) ( $silf_row['target_title'] ?? '' ) ); ?></strong>
						</td>
						<td class="silf-num">
							<span class="silf-badge silf-badge--<?php echo (int) ( $silf_row['relevance'] ?? 0 ) >= 80 ? 'high' : 'medium'; ?>">
								<?php echo esc_html( number_format_i18n( (int) ( $silf_row['relevance'] ?? 0 ) ) ); ?>%
							</span>
						</td>
						<td class="silf-actions-cell">
							<button
								type="button"
								class="button button-primary button-small"
								data-silf-insert
								data-source-id="<?php echo esc_attr( (string) (int) ( $silf_row['source_id'] ?? 0 ) ); ?>"
								data-target-id="<?php echo esc_attr( (string) (int) ( $silf_row['target_id'] ?? 0 ) ); ?>"
								data-keyword="<?php echo esc_attr( (string) ( $silf_row['keyword'] ?? '' ) ); ?>"
								data-suggestion-id="<?php echo esc_attr( (string) ( $silf_row['id'] ?? '' ) ); ?>"
							>
								<?php echo esc_html__( 'درج لینک', 'smart-internal-link-finder' ); ?>
							</button>
							<button
								type="button"
								class="button button-small"
								data-silf-delete
								data-suggestion-id="<?php echo esc_attr( (string) ( $silf_row['id'] ?? '' ) ); ?>"
								aria-label="<?php echo esc_attr__( 'حذف پیشنهاد', 'smart-internal-link-finder' ); ?>"
							>
								<span class="dashicons dashicons-trash" aria-hidden="true"></span>
							</button>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
</div>
