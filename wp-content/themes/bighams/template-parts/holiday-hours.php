<?php
/**
 * Holiday hours note. $args['variant']: banner (homepage section), box (location pages),
 * footer (compact, dark) or line (location cards). Silent when nothing is coming up.
 */

defined( 'ABSPATH' ) || exit;
$days = bht_holidays();
if ( ! $days ) {
	return;
}
$variant = $args['variant'] ?? 'box';

if ( 'line' === $variant ) : ?>
	<li class="holiday-line"><?php echo bht_icon( 'calendar' ); // phpcs:ignore ?><span><strong><?php esc_html_e( 'Holiday hours:', 'bighams' ); ?></strong> <?php echo esc_html( bh_holiday_summary( $days, true ) ); ?></span></li>
	<?php
	return;
endif;

$list = function ( $tag = 'h3' ) use ( $days ) {
	echo '<dl class="hours holiday-hours__list">';
	foreach ( $days as $d ) {
		printf(
			'<div class="%1$s"><dt>%2$s <span>%3$s</span></dt><dd>%4$s</dd></div>',
			$d['closed'] ? 'is-closed' : '',
			esc_html( $d['label'] ),
			esc_html( $d['day'] ),
			esc_html( $d['value'] )
		);
	}
	echo '</dl>';
};

if ( 'footer' === $variant ) : ?>
	<div class="holiday-hours holiday-hours--footer">
		<p class="holiday-hours__title"><?php esc_html_e( 'Holiday hours', 'bighams' ); ?></p>
		<?php $list(); ?>
	</div>
	<?php
	return;
endif;

if ( 'banner' === $variant ) : ?>
	<section class="holiday-band" aria-labelledby="holiday-title">
		<div class="container holiday-band__inner">
			<div class="holiday-band__head">
				<?php echo bht_icon( 'calendar' ); // phpcs:ignore ?>
				<div>
					<h2 id="holiday-title" class="holiday-band__title"><?php esc_html_e( 'Holiday Hours', 'bighams' ); ?></h2>
					<p><?php esc_html_e( 'All three Lubbock locations. Regular hours every other day.', 'bighams' ); ?></p>
				</div>
			</div>
			<?php $list(); ?>
		</div>
	</section>
	<?php
	return;
endif;
?>
<div class="holiday-hours holiday-hours--box" role="note">
	<p class="holiday-hours__title"><?php echo bht_icon( 'calendar' ); // phpcs:ignore ?> <?php esc_html_e( 'Holiday hours', 'bighams' ); ?></p>
	<?php $list(); ?>
	<p class="holiday-hours__fine"><?php esc_html_e( 'Regular hours every other day. Online ordering follows these hours.', 'bighams' ); ?></p>
</div>
