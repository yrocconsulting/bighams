<?php
/**
 * Area page (/areas/{slug}/): "Texas BBQ near {neighborhood or town}".
 * For search engines and AI assistants; not linked from the nav menu.
 */

defined( 'ABSPATH' ) || exit;
get_header();

while ( have_posts() ) :
	the_post();
	$area = function_exists( 'bh_get_area' ) ? bh_get_area( get_the_ID() ) : null;
	if ( ! $area ) {
		echo '<div class="container section"><h1>' . esc_html( get_the_title() ) . '</h1>';
		the_content();
		echo '</div>';
		continue;
	}
	$name    = bht_setting( 'business_name' );
	$nearest = $area['locations'][0] ?? null;

	$actions = '';
	if ( $nearest && $nearest['order_url'] ) {
		$actions .= '<a class="btn btn--primary btn--lg" href="' . esc_url( $nearest['order_url'] ) . '" target="_blank" rel="noopener"' . bht_track( 'order', $nearest['id'] ) . '>' . bht_icon( 'bag' ) . ' ' . esc_html__( 'Order Online', 'bighams' ) . '</a>';
	}
	$actions .= '<a class="btn btn--outline-light btn--lg" href="' . esc_url( home_url( '/catering/' ) ) . '">' . bht_icon( 'users' ) . ' ' . esc_html__( 'Plan Catering', 'bighams' ) . '</a>';

	get_template_part(
		'template-parts/page-hero',
		null,
		array(
			'title'    => $area['headline'],
			'eyebrow'  => sprintf( __( 'Serving %s', 'bighams' ), $area['title'] ),
			'summary'  => $area['summary'],
			'image_id' => has_post_thumbnail() ? 0 : ( $nearest['image_id'] ?? 0 ),
			'actions'  => $actions,
		)
	);
	?>

	<?php if ( $nearest ) : ?>
		<section class="section section--paper area-answer" aria-labelledby="closest-title">
			<div class="container">
				<div class="area-answer__card card">
					<p class="eyebrow"><?php printf( esc_html__( 'Closest to %s', 'bighams' ), esc_html( $area['title'] ) ); ?></p>
					<h2 id="closest-title" class="area-answer__title"><?php echo esc_html( $name . ' — ' . $nearest['short_name'] ); ?></h2>
					<dl class="area-answer__facts">
						<div><dt><?php esc_html_e( 'Address', 'bighams' ); ?></dt><dd><?php echo esc_html( $nearest['full_address'] ); ?><?php echo $nearest['cross_street'] ? ' (' . esc_html( $nearest['cross_street'] ) . ')' : ''; ?></dd></div>
						<?php if ( $area['distance'] ) : ?>
							<div><dt><?php esc_html_e( 'From here', 'bighams' ); ?></dt><dd><?php echo esc_html( ucfirst( $area['distance'] ) ); ?></dd></div>
						<?php endif; ?>
						<div><dt><?php esc_html_e( 'Today', 'bighams' ); ?></dt><dd><?php echo esc_html( $nearest['status']['today'] ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Hours', 'bighams' ); ?></dt><dd><?php echo esc_html( implode( ' · ', array_map( fn( $r ) => $r['days'] . ' ' . $r['value'], $nearest['hours_rows'] ) ) ); ?></dd></div>
						<div><dt><?php esc_html_e( 'Phone', 'bighams' ); ?></dt><dd><a href="tel:<?php echo esc_attr( $nearest['phone_e164'] ); ?>"><?php echo esc_html( $nearest['phone'] ); ?></a></dd></div>
					</dl>
					<?php get_template_part( 'template-parts/holiday-hours', null, array( 'variant' => 'box' ) ); ?>
					<div class="btn-row">
						<a class="btn btn--primary" href="<?php echo esc_url( $nearest['directions_url'] ); ?>" target="_blank" rel="noopener"<?php echo bht_track( 'directions', $nearest['id'] ); // phpcs:ignore ?>><?php echo bht_icon( 'directions' ); // phpcs:ignore ?> <?php esc_html_e( 'Get directions', 'bighams' ); ?></a>
						<a class="btn btn--outline" href="<?php echo esc_url( $nearest['permalink'] ); ?>"><?php esc_html_e( 'Location details', 'bighams' ); ?></a>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<section class="section" aria-label="<?php echo esc_attr( $area['headline'] ); ?>">
		<div class="container container--narrow entry-content">
			<?php the_content(); ?>
			<p><?php printf( wp_kses( __( 'See the <a href="%1$s">full menu with prices</a> or <a href="%2$s">plan your catering</a>.', 'bighams' ), array( 'a' => array( 'href' => array() ) ) ), esc_url( home_url( '/menu/' ) ), esc_url( home_url( '/catering/' ) ) ); ?></p>
		</div>
	</section>

	<?php if ( count( $area['locations'] ) > 1 ) : ?>
		<section class="section section--paper" aria-labelledby="area-locs-title">
			<div class="container">
				<h2 id="area-locs-title" class="section-title"><?php printf( esc_html__( 'Bigham\'s Locations Near %s', 'bighams' ), esc_html( $area['title'] ) ); ?></h2>
				<div class="loc-grid loc-grid--2">
					<?php foreach ( $area['locations'] as $l ) : ?>
						<?php get_template_part( 'template-parts/location-card', null, array( 'loc' => $l ) ); ?>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $area['faqs'] ) : ?>
		<section class="section faq" aria-labelledby="area-faq">
			<div class="container container--narrow">
				<?php bht_heading( 'area-faq', sprintf( __( '%s BBQ FAQ', 'bighams' ), $area['title'] ), __( 'Good to know', 'bighams' ) ); ?>
				<div class="faq__list">
					<?php foreach ( $area['faqs'] as $i => $faq ) : ?>
						<details class="faq__item"<?php echo 0 === $i ? ' open' : ''; ?>>
							<summary><h3 class="faq__q"><?php echo esc_html( $faq['question'] ); ?></h3><span class="faq__icon" aria-hidden="true"></span></summary>
							<div class="faq__a"><?php echo wp_kses_post( $faq['answer'] ); ?></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php get_template_part( 'template-parts/cta-band' ); ?>
	<?php
endwhile;

get_footer();
