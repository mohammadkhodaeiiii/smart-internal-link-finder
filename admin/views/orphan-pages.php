<?php
/**
 * Orphan pages view.
 *
 * @package SmartInternalLinkFinder
 *
 * @var array<int, array<string, mixed>> $orphans         Orphan pages.
 * @var string                           $suggestions_url Suggestions page URL.
 */

declare(strict_types=1);

namespace SmartInternalLinkFinder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap silf-wrap">
	<h1 class="silf-title">
		<span class="dashicons dashicons-warning" aria-hidden="true"></span>
		<?php echo esc_html__( 'صفحات یتیم', 'smart-internal-link-finder' ); ?>
	</h1>
	<p class="silf-subtitle"><?php echo esc_html__( 'برگه‌های منتشرشده‌ای که هیچ لینک داخلی از سایر محتواها دریافت نمی‌کنند.', 'smart-internal-link-finder' ); ?></p>

	<?php if ( empty( $orphans ) ) : ?>
		<div class="silf-card silf-empty-state">
			<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<h2><?php echo esc_html__( 'هیچ صفحه یتیمی شناسایی نشد', 'smart-internal-link-finder' ); ?></h2>
			<p><?php echo esc_html__( 'هر صفحه اسکن‌شده حداقل یک لینک داخلی دریافت می‌کند، یا تشخیص صفحات یتیم غیرفعال است.', 'smart-internal-link-finder' ); ?></p>
		</div>
	<?php else : ?>
		<table class="widefat striped silf-orphans-table">
			<caption class="screen-reader-text"><?php echo esc_html__( 'فهرست صفحات یتیم', 'smart-internal-link-finder' ); ?></caption>
			<thead>
				<tr>
					<th scope="col"><?php echo esc_html__( 'صفحه', 'smart-internal-link-finder' ); ?></th>
					<th scope="col"><?php echo esc_html__( 'نوع', 'smart-internal-link-finder' ); ?></th>
					<th scope="col"><?php echo esc_html__( 'صفحات والد پیشنهادی', 'smart-internal-link-finder' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $orphans as $silf_orphan ) : ?>
					<tr>
						<td>
							<strong>
								<?php if ( ! empty( $silf_orphan['url'] ) ) : ?>
									<a href="<?php echo esc_url( (string) $silf_orphan['url'] ); ?>" target="_blank" rel="noopener noreferrer">
										<?php echo esc_html( (string) ( $silf_orphan['title'] ?? '' ) ); ?>
									</a>
								<?php else : ?>
									<?php echo esc_html( (string) ( $silf_orphan['title'] ?? '' ) ); ?>
								<?php endif; ?>
							</strong>
							<br><code><?php echo esc_html( (string) ( $silf_orphan['slug'] ?? '' ) ); ?></code>
						</td>
						<td><?php echo esc_html( (string) ( $silf_orphan['post_type'] ?? '' ) ); ?></td>
						<td>
							<?php
							$silf_parents = isset( $silf_orphan['parents'] ) && is_array( $silf_orphan['parents'] ) ? $silf_orphan['parents'] : array();

							if ( empty( $silf_parents ) ) :
								echo '&mdash;';
							else :
								$silf_links = array();
								foreach ( $silf_parents as $silf_parent ) {
									if ( ! is_array( $silf_parent ) ) {
										continue;
									}
									$silf_links[] = sprintf(
										'<a href="%s">%s</a>',
										esc_url( (string) ( $silf_parent['url'] ?? '#' ) ),
										esc_html( (string) ( $silf_parent['title'] ?? '' ) )
									);
								}
								echo wp_kses_post( implode( ', ', $silf_links ) );
							endif;
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<p class="silf-actions">
			<a class="button button-primary" href="<?php echo esc_url( $suggestions_url ); ?>">
				<?php echo esc_html__( 'مشاهده پیشنهادهای لینک', 'smart-internal-link-finder' ); ?>
			</a>
		</p>
	<?php endif; ?>
</div>
