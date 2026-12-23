<?php
/**
 * Bigham's → Dashboard.
 *
 *  1. Sales (Toast): net sales, orders, avg ticket, online share, catering — vs prior period
 *  2. Sales by location + daily trend (stacked bars)
 *  3. Top items, channel mix, busiest-times heatmap
 *  4. Catering pipeline (website leads → booked revenue)
 *  5. Website conversions (order / call / directions clicks per location)
 *  6. Menu price mismatches + AI-search readiness checklist
 *  7. Day by day: any single day (?day=Y-m-d) vs the same weekday last week,
 *     plus a daily table with "What we did" notes to line efforts up with results
 *
 * Charts are dependency-free inline SVG with native tooltips + table fallbacks.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false !== strpos( $hook, 'bighams' ) || in_array( get_current_screen()->post_type ?? '', array( 'bh_lead', 'bh_location', 'bh_menu_item' ), true ) || 'index.php' === $hook ) {
		wp_enqueue_style( 'bh-admin', BH_CORE_URL . 'assets/admin.css', array(), BH_CORE_VERSION . '.' . filemtime( BH_CORE_DIR . 'assets/admin.css' ) );
	}
} );

/** Fixed location → series color (entity-bound, never rank-bound). */
function bh_location_colors() {
	$palette = array( 'var(--bh-s1)', 'var(--bh-s2)', 'var(--bh-s3)', 'var(--bh-s4)' );
	$out     = array();
	$i       = 0;
	$all     = get_posts( array( 'post_type' => 'bh_location', 'posts_per_page' => 20, 'orderby' => 'ID', 'order' => 'ASC', 'post_status' => 'any', 'fields' => 'ids' ) );
	foreach ( $all as $id ) {
		$out[ $id ] = $palette[ $i % count( $palette ) ];
		$i++;
	}
	return $out;
}

function bh_dash_period() {
	$days = isset( $_GET['days'] ) ? (int) $_GET['days'] : 30; // phpcs:ignore WordPress.Security.NonceVerification
	return in_array( $days, array( 7, 30, 90, 365 ), true ) ? $days : 30;
}

/**
 * Single day being viewed (?day=Y-m-d), or '' for a date range.
 */
function bh_dash_day() {
	$d = isset( $_GET['day'] ) ? sanitize_text_field( wp_unslash( $_GET['day'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ) {
		return '';
	}
	$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $d, wp_timezone() );
	if ( ! $dt || $dt->format( 'Y-m-d' ) !== $d ) {
		return '';
	}
	$today = bh_now()->format( 'Y-m-d' );
	return $d > $today ? $today : $d;
}

function bh_dash_day_url( $day ) {
	return add_query_arg( 'day', $day, admin_url( 'admin.php?page=bighams' ) );
}

/** Noon on a Y-m-d day in the site's timezone (safe for wp_date labels). */
function bh_day_ts( $day ) {
	return ( new DateTimeImmutable( substr( (string) $day, 0, 10 ) . ' 12:00:00', wp_timezone() ) )->getTimestamp();
}

function bh_day_shift( $day, $n ) {
	return ( new DateTimeImmutable( $day, wp_timezone() ) )->modify( ( $n >= 0 ? '+' : '' ) . $n . ' days' )->format( 'Y-m-d' );
}

/* Day notes: what was done that day (posts, press, promos), shown beside the numbers. */
function bh_day_notes() {
	$n = get_option( 'bh_day_notes', array() );
	return is_array( $n ) ? $n : array();
}

add_action( 'admin_post_bh_day_note', function () {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( 'Not allowed.' );
	}
	check_admin_referer( 'bh_day_note' );
	$day = isset( $_POST['day'] ) ? sanitize_text_field( wp_unslash( $_POST['day'] ) ) : '';
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $day ) ) {
		$notes = bh_day_notes();
		$text  = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( '' === trim( $text ) ) {
			unset( $notes[ $day ] );
		} else {
			$notes[ $day ] = $text;
		}
		ksort( $notes );
		update_option( 'bh_day_notes', $notes, false );
	}
	wp_safe_redirect( add_query_arg( 'saved', 1, bh_dash_day_url( $day ) ) );
	exit;
} );

function bh_delta_html( $now, $prev ) {
	if ( ! $prev ) {
		return '<span class="bh-delta bh-delta--na">no prior data</span>';
	}
	$pct = ( $now - $prev ) / $prev * 100;
	$cls = $pct >= 0 ? 'up' : 'down';
	$arr = $pct >= 0 ? '▲' : '▼';
	return sprintf( '<span class="bh-delta bh-delta--%s">%s %s%% %s</span>', $cls, $arr, number_format( abs( $pct ), 1 ), esc_html( $GLOBALS['bh_delta_vs'] ?? 'vs prior' ) );
}

function bh_render_dashboard_page() {
	$days      = bh_dash_period();
	$day       = bh_dash_day();
	$today     = bh_now()->format( 'Y-m-d' );
	if ( $day ) {
		$from = $to = $day;
		$prev_from = $prev_to = bh_day_shift( $day, -7 );
		$GLOBALS['bh_delta_vs'] = 'vs last ' . wp_date( 'l', bh_day_ts( $day ) );
	} else {
		$to        = $today;
		$from      = bh_now()->modify( '-' . ( $days - 1 ) . ' days' )->format( 'Y-m-d' );
		$prev_to   = bh_now()->modify( "-$days days" )->format( 'Y-m-d' );
		$prev_from = bh_now()->modify( '-' . ( 2 * $days - 1 ) . ' days' )->format( 'Y-m-d' );
	}
	$locs      = bh_get_locations();
	$colors    = bh_location_colors();
	$has_toast = bh_toast_has_data();
	?>
	<div class="wrap bh-admin bh-dash">
		<div class="bh-dash__head">
			<h1>Bigham's Dashboard</h1>
			<nav class="bh-range" aria-label="Date range">
				<?php foreach ( array( 7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '12 months' ) as $d => $label ) : ?>
					<a class="<?php echo ( ! $day && $d === $days ) ? 'is-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'days', $d, admin_url( 'admin.php?page=bighams' ) ) ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form class="bh-daypick" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
				<input type="hidden" name="page" value="bighams">
				<?php if ( $day ) : ?>
					<a class="bh-daypick__step" href="<?php echo esc_url( bh_dash_day_url( bh_day_shift( $day, -1 ) ) ); ?>" aria-label="Previous day">‹</a>
				<?php endif; ?>
				<label class="screen-reader-text" for="bh-day">Pick a day</label>
				<input type="date" id="bh-day" name="day" value="<?php echo esc_attr( $day ); ?>" max="<?php echo esc_attr( $today ); ?>" onchange="this.form.submit()">
				<?php if ( $day && $day < $today ) : ?>
					<a class="bh-daypick__step" href="<?php echo esc_url( bh_dash_day_url( bh_day_shift( $day, 1 ) ) ); ?>" aria-label="Next day">›</a>
				<?php endif; ?>
				<button type="submit" class="button">View day</button>
			</form>
		</div>
		<?php if ( $day ) : ?>
			<p class="bh-sub"><strong><?php echo esc_html( wp_date( 'l, M j, Y', bh_day_ts( $day ) ) ); ?></strong><?php echo $day === $today ? ' (today, so far)' : ''; ?> · compared with <?php echo esc_html( wp_date( 'l, M j', bh_day_ts( $prev_from ) ) ); ?> · <a href="<?php echo esc_url( add_query_arg( 'days', $days, admin_url( 'admin.php?page=bighams' ) ) ); ?>">Back to all days</a></p>
			<?php bh_dash_day_note_card( $day ); ?>
		<?php else : ?>
			<p class="bh-sub"><?php echo esc_html( wp_date( 'M j, Y', bh_day_ts( $from ) ) . ' – ' . wp_date( 'M j, Y', bh_day_ts( $to ) ) ); ?> · Pick a day above, or click a date or bar below, to see one day.</p>
		<?php endif; ?>

		<?php if ( ! $day ) : ?>
			<?php bh_dash_daily_table( $from, $to, $has_toast ); ?>
		<?php endif; ?>
		<?php bh_dash_sales( $has_toast, $from, $to, $prev_from, $prev_to, $locs, $colors, $days, $day ); ?>
		<?php bh_dash_catering( $from, $to, $prev_from, $prev_to ); ?>
		<?php bh_dash_web( $from, $to, $prev_from, $prev_to, $locs ); ?>
		<?php bh_dash_health( $locs ); ?>
	</div>
	<?php
}

/* ---------------------------------------------------------------- Sales */

function bh_dash_sales( $has_toast, $from, $to, $prev_from, $prev_to, $locs, $colors, $days, $day = '' ) {
	echo '<h2 class="bh-h2">Sales <small>from Toast POS</small></h2>';
	if ( ! $has_toast ) {
		echo '<div class="bh-card bh-card--setup"><h3>Connect Toast to see sales here</h3><ol>';
		echo '<li>In Toast Web go to <strong>Integrations → Toast API access → Manage credentials</strong> and create a read-only client (orders, menus, config, restaurants) for all 3 locations.</li>';
		echo '<li>Paste the Client ID + Secret in <a href="' . esc_url( admin_url( 'admin.php?page=bighams-settings' ) ) . '">Bigham\'s → Settings</a>, then add each location\'s Restaurant GUID on its <a href="' . esc_url( admin_url( 'edit.php?post_type=bh_location' ) ) . '">Location</a> page.</li>';
		echo '<li>Click <em>Test connection</em>, then <em>Backfill 90 days</em>. Sales, top items and busiest hours appear here and refresh hourly.</li>';
		echo '</ol></div>';
		return;
	}
	$now  = bh_toast_totals( $from, $to );
	$prev = bh_toast_totals( $prev_from, $prev_to );
	$tiles = array(
		array( 'Net sales', bh_money( $now['net_sales'] ), bh_delta_html( $now['net_sales'], $prev['net_sales'] ) ),
		array( 'Orders', number_format( $now['orders'] ), bh_delta_html( $now['orders'], $prev['orders'] ) ),
		array( 'Average ticket', bh_money( $now['avg_ticket'] ), bh_delta_html( $now['avg_ticket'], $prev['avg_ticket'] ) ),
		array( 'Online & delivery apps', number_format( $now['online_pct'], 1 ) . '%', number_format( $now['online_orders'] ) . ' orders · ' . bh_money( $now['online_sales'] ) ),
		array( 'Catering & events', bh_money( $now['catering_sales'] ), number_format( $now['catering_orders'] ) . ' orders · ' . bh_delta_html( $now['catering_sales'], $prev['catering_sales'] ) ),
	);
	bh_dash_tiles( $tiles );

	// By location.
	echo '<div class="bh-grid bh-grid--2">';
	echo '<div class="bh-card"><h3>Sales by location</h3><table class="bh-table"><thead><tr><th>Location</th><th class="num">Net sales</th><th class="num">Orders</th><th class="num">Avg ticket</th><th class="num">Online</th><th class="num">vs prior</th></tr></thead><tbody>';
	foreach ( $locs as $l ) {
		$t = bh_toast_totals( $from, $to, $l['id'] );
		$p = bh_toast_totals( $prev_from, $prev_to, $l['id'] );
		printf(
			'<tr><td><span class="bh-key" style="background:%s"></span>%s%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s%%</td><td class="num">%s</td></tr>',
			esc_attr( $colors[ $l['id'] ] ?? 'var(--bh-s1)' ),
			esc_html( $l['short_name'] ),
			$l['toast_guid'] ? '' : ' <em class="bh-muted">(no Toast GUID)</em>',
			esc_html( bh_money( $t['net_sales'] ) ),
			esc_html( number_format( $t['orders'] ) ),
			esc_html( bh_money( $t['avg_ticket'] ) ),
			esc_html( number_format( $t['online_pct'], 0 ) ),
			wp_kses_post( bh_delta_html( $t['net_sales'], $p['net_sales'] ) )
		);
	}
	echo '</tbody></table></div>';

	if ( $day ) {
		echo '<div class="bh-card"><h3>Orders by hour <small>all locations</small></h3>';
		bh_dash_hourly_day( $day, $prev_from );
		echo '</div></div>';
	} else {
		// Daily stacked bars.
		$series_days = min( $days, 90 );
		echo '<div class="bh-card"><h3>Daily net sales <small>last ' . (int) $series_days . ' days · click a bar for that day</small></h3>';
		bh_svg_stacked_bars( bh_toast_daily_series( $series_days ), $locs, $colors );
		echo '</div></div>';
	}

	echo '<div class="bh-grid bh-grid--3">';
	// Top items.
	echo '<div class="bh-card"><h3>Top sellers</h3><table class="bh-table"><thead><tr><th>Item</th><th class="num">Qty</th><th class="num">Sales</th></tr></thead><tbody>';
	$top = bh_toast_top_items( $from, $to, 12 );
	$max = $top ? max( array_map( fn( $r ) => (float) $r['sales'], $top ) ) : 0;
	foreach ( $top as $r ) {
		printf(
			'<tr><td>%s<span class="bh-inline-bar" style="width:%s%%"></span></td><td class="num">%s</td><td class="num">%s</td></tr>',
			esc_html( $r['item_name'] ),
			esc_attr( $max ? round( 100 * $r['sales'] / $max ) : 0 ),
			esc_html( number_format( (float) $r['qty'] ) ),
			esc_html( bh_money( $r['sales'] ) )
		);
	}
	echo '</tbody></table></div>';

	// Channels.
	echo '<div class="bh-card"><h3>How guests order</h3><table class="bh-table"><thead><tr><th>Channel</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Avg</th><th class="num">Share</th></tr></thead><tbody>';
	$ch     = function_exists( 'bh_toast_channel_totals' ) ? bh_toast_channel_totals( $from, $to ) : array();
	$labels = function_exists( 'bh_toast_channel_labels' ) ? bh_toast_channel_labels() : array();
	$total  = array_sum( array_column( $ch, 'sales' ) );
	foreach ( $ch as $key => $c ) {
		printf( '<tr><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s%%</td></tr>', esc_html( $labels[ $key ] ?? $key ), esc_html( number_format( $c['orders'] ) ), esc_html( bh_money( $c['sales'] ) ), esc_html( $c['orders'] ? bh_money( $c['sales'] / $c['orders'] ) : '—' ), esc_html( $total ? number_format( 100 * $c['sales'] / $total, 1 ) : '0' ) );
	}
	if ( ! $ch ) {
		echo '<tr><td colspan="5" class="bh-muted">Appears after the next Toast sync.</td></tr>';
	}
	echo '</tbody></table></div>';

	// Heatmap.
	echo '<div class="bh-card"><h3>Busiest times <small>avg orders, last 8 weeks, all locations</small></h3>';
	bh_heatmap( bh_toast_heatmap( 56 ) );
	echo '</div></div>';
}

function bh_dash_tiles( $tiles ) {
	echo '<div class="bh-tiles">';
	foreach ( $tiles as $t ) {
		printf( '<div class="bh-tile"><div class="bh-tile__label">%s</div><div class="bh-tile__value">%s</div><div class="bh-tile__meta">%s</div></div>', esc_html( $t[0] ), esc_html( $t[1] ), wp_kses_post( $t[2] ) );
	}
	echo '</div>';
}

/**
 * Stacked daily bars (one series per location) as inline SVG.
 */
function bh_svg_stacked_bars( $series, $locs, $colors ) {
	$w      = 640;
	$h      = 220;
	$pad_l  = 48;
	$pad_b  = 22;
	$n      = max( 1, count( $series ) );
	$totals = array_map( 'array_sum', $series );
	$max    = max( 1, max( $totals ?: array( 1 ) ) );
	$step   = ( $w - $pad_l ) / $n;
	$bw     = max( 2, $step - 2 ); // 2px surface gap between bars.
	$nice   = bh_nice_max( $max );
	echo '<svg class="bh-chart" viewBox="0 0 ' . (int) $w . ' ' . (int) $h . '" role="img" aria-label="Daily net sales by location">';
	// Grid + y labels.
	for ( $g = 0; $g <= 4; $g++ ) {
		$y = $h - $pad_b - ( $h - $pad_b - 8 ) * $g / 4;
		printf( '<line x1="%d" x2="%d" y1="%.1f" y2="%.1f" class="bh-grid-line"/>', $pad_l, $w, $y, $y );
		printf( '<text x="%d" y="%.1f" class="bh-axis" text-anchor="end">%s</text>', $pad_l - 6, $y + 4, esc_html( '$' . bh_short_num( $nice * $g / 4 ) ) );
	}
	$i = 0;
	foreach ( $series as $day => $by_loc ) {
		$x = $pad_l + $i * $step + 1;
		$y = $h - $pad_b;
		$k = 0;
		$stack = array_values( array_filter( $locs, fn( $l ) => ! empty( $by_loc[ $l['id'] ] ) ) );
		foreach ( $stack as $l ) {
			$v   = $by_loc[ $l['id'] ];
			$bh  = ( $h - $pad_b - 8 ) * $v / $nice;
			$top = $k === count( $stack ) - 1;
			$y  -= $bh;
			$seg_h = max( 0, $bh - ( $top ? 0 : 2 ) ); // 2px gap between stacked segments.
			printf(
				'<rect x="%.1f" y="%.1f" width="%.1f" height="%.1f" rx="%d" fill="%s"><title>%s — %s: %s</title></rect>',
				$x, $y + ( $top ? 0 : 2 ), $bw, $seg_h, $top && $bw > 6 ? 2 : 0, esc_attr( $colors[ $l['id'] ] ?? 'var(--bh-s1)' ),
				esc_html( wp_date( 'D M j', bh_day_ts( $day ) ) ), esc_html( $l['short_name'] ), esc_html( bh_money( $v ) )
			);
			$k++;
		}
		// Invisible full-height hit target with total.
		printf( '<a href="%s"><rect x="%.1f" y="0" width="%.1f" height="%d" fill="transparent" class="bh-hit"><title>%s total: %s (click for that day)</title></rect></a>', esc_url( bh_dash_day_url( $day ) ), $x, $bw, $h - $pad_b, esc_html( wp_date( 'D M j', bh_day_ts( $day ) ) ), esc_html( bh_money( array_sum( $by_loc ) ) ) );
		if ( 0 === $i || $i === $n - 1 || ( $n > 14 && 0 === $i % 7 && $i < $n - 4 ) ) {
			printf( '<text x="%.1f" y="%d" class="bh-axis" text-anchor="middle">%s</text>', $x + $bw / 2, $h - 6, esc_html( wp_date( 'M j', bh_day_ts( $day ) ) ) );
		}
		$i++;
	}
	echo '</svg><ul class="bh-legend">';
	foreach ( $locs as $l ) {
		printf( '<li><span class="bh-key" style="background:%s"></span>%s</li>', esc_attr( $colors[ $l['id'] ] ?? 'var(--bh-s1)' ), esc_html( $l['short_name'] ) );
	}
	echo '</ul>';
}

function bh_nice_max( $v ) {
	$exp  = pow( 10, floor( log10( max( 1, $v ) ) ) );
	$frac = $v / $exp;
	$nice = $frac <= 1 ? 1 : ( $frac <= 2 ? 2 : ( $frac <= 5 ? 5 : 10 ) );
	return $nice * $exp;
}

function bh_short_num( $v ) {
	if ( $v >= 1000000 ) {
		return round( $v / 1000000, 1 ) . 'M';
	}
	if ( $v >= 1000 ) {
		return round( $v / 1000, 1 ) . 'k';
	}
	return (string) round( $v );
}

/**
 * Weekday × hour heatmap (sequential single-hue).
 */
function bh_heatmap( $grid ) {
	if ( ! $grid ) {
		echo '<p class="bh-muted">No hourly data yet.</p>';
		return;
	}
	$hours = range( 10, 21 );
	$max   = 0;
	foreach ( $grid as $row ) {
		$max = max( $max, max( $row ?: array( 0 ) ) );
	}
	$days = array( 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' );
	echo '<table class="bh-heat"><thead><tr><th></th>';
	foreach ( $hours as $h ) {
		echo '<th>' . esc_html( bh_fmt_time( sprintf( '%02d:00', $h ) ) ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( $days as $wd => $label ) {
		echo '<tr><th>' . esc_html( $label ) . '</th>';
		foreach ( $hours as $h ) {
			$v    = $grid[ $wd ][ $h ] ?? 0;
			$step = $max ? (int) min( 5, ceil( 5 * $v / $max ) ) : 0;
			printf( '<td class="bh-heat--%d" title="%s %s: %s orders avg">%s</td>', $step, esc_attr( $label ), esc_attr( bh_fmt_time( sprintf( '%02d:00', $h ) ) ), esc_attr( number_format( $v, 1 ) ), $v >= 1 ? esc_html( round( $v ) ) : '' );
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
}

/* ------------------------------------------------------------- Catering */

function bh_leads_between( $from, $to ) {
	return get_posts(
		array(
			'post_type'      => 'bh_lead',
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'date_query'     => array( array( 'after' => $from . ' 00:00:00', 'before' => $to . ' 23:59:59', 'inclusive' => true ) ),
		)
	);
}

function bh_dash_catering( $from, $to, $prev_from, $prev_to ) {
	if ( 'toast' === bh_setting( 'inquiry_mode', 'toast' ) ) {
		bh_dash_catering_toast( $from, $to, $prev_from, $prev_to );
		return;
	}
	$leads = bh_leads_between( $from, $to );
	$prev  = bh_leads_between( $prev_from, $prev_to );
	$by    = array_fill_keys( array_keys( bh_lead_statuses() ), 0 );
	$pipe  = 0;
	$won   = 0;
	$guests = 0;
	foreach ( $leads as $l ) {
		$s           = get_post_meta( $l->ID, '_bh_status', true ) ?: 'new';
		$by[ $s ]    = ( $by[ $s ] ?? 0 ) + 1;
		$val         = (float) get_post_meta( $l->ID, '_bh_quote', true ) ?: (float) get_post_meta( $l->ID, '_bh_estimate', true );
		$guests     += (int) get_post_meta( $l->ID, '_bh_guests', true );
		if ( in_array( $s, array( 'booked', 'completed' ), true ) ) {
			$won += $val;
		} elseif ( 'lost' !== $s ) {
			$pipe += $val;
		}
	}
	$closed = $by['booked'] + $by['completed'] + $by['lost'];
	$conv   = $closed ? 100 * ( $by['booked'] + $by['completed'] ) / $closed : 0;

	echo '<h2 class="bh-h2">Catering & events <small>website inquiries</small></h2>';
	bh_dash_tiles(
		array(
			array( 'New inquiries', number_format( count( $leads ) ), bh_delta_html( count( $leads ), count( $prev ) ) ),
			array( 'Guests requested', number_format( $guests ), count( $leads ) ? 'avg ' . round( $guests / count( $leads ) ) . ' per event' : '—' ),
			array( 'Open pipeline', bh_money( $pipe ), 'quoted or estimated value' ),
			array( 'Booked revenue', bh_money( $won ), 'booked + completed' ),
			array( 'Close rate', number_format( $conv, 0 ) . '%', $closed . ' decided inquiries' ),
		)
	);

	echo '<div class="bh-grid bh-grid--2"><div class="bh-card"><h3>Pipeline by status</h3><ul class="bh-funnel">';
	$max = max( 1, max( $by ) );
	foreach ( bh_lead_statuses() as $k => $label ) {
		printf( '<li><span class="bh-funnel__label">%s</span><span class="bh-funnel__bar"><span style="width:%d%%"></span></span><span class="bh-funnel__n">%d</span></li>', esc_html( $label ), (int) round( 100 * $by[ $k ] / $max ), (int) $by[ $k ] );
	}
	echo '</ul><p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=bh_lead' ) ) . '">Work the leads →</a></p></div>';

	// Upcoming events.
	$upcoming = get_posts(
		array(
			'post_type'      => 'bh_lead',
			'posts_per_page' => 12,
			'meta_key'       => '_bh_event_date', // phpcs:ignore
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore
				array( 'key' => '_bh_event_date', 'value' => array( bh_now()->format( 'Y-m-d' ), bh_now()->modify( '+21 days' )->format( 'Y-m-d' ) ), 'compare' => 'BETWEEN', 'type' => 'DATE' ),
				array( 'key' => '_bh_status', 'value' => 'lost', 'compare' => '!=' ),
			),
		)
	);
	echo '<div class="bh-card"><h3>Events in the next 3 weeks</h3>';
	if ( ! $upcoming ) {
		echo '<p class="bh-muted">Nothing on the books from website inquiries.</p>';
	} else {
		echo '<table class="bh-table"><thead><tr><th>Date</th><th>Client</th><th class="num">Guests</th><th>Service</th><th>Status</th></tr></thead><tbody>';
		foreach ( $upcoming as $u ) {
			$s = get_post_meta( $u->ID, '_bh_status', true ) ?: 'new';
			printf(
				'<tr><td>%s</td><td><a href="%s">%s</a></td><td class="num">%d</td><td>%s</td><td><span class="bh-pill bh-pill--%s">%s</span></td></tr>',
				esc_html( wp_date( 'D M j', bh_day_ts( get_post_meta( $u->ID, '_bh_event_date', true ) ) ) ),
				esc_url( get_edit_post_link( $u->ID ) ),
				esc_html( get_post_meta( $u->ID, '_bh_name', true ) ),
				(int) get_post_meta( $u->ID, '_bh_guests', true ),
				esc_html( get_post_meta( $u->ID, '_bh_service', true ) ),
				esc_attr( $s ),
				esc_html( bh_lead_statuses()[ $s ] ?? $s )
			);
		}
		echo '</tbody></table>';
	}
	echo '</div></div>';
}

/**
 * Catering & events from Toast: sales, headcount, by location, by type,
 * and what is already booked for the coming weeks.
 */
function bh_dash_catering_toast( $from, $to, $prev_from, $prev_to ) {
	echo '<h2 class="bh-h2">Catering &amp; events <small>from Toast Catering &amp; Events orders</small></h2>';
	if ( ! function_exists( 'bh_toast_has_channel_data' ) || ! bh_toast_has_channel_data() ) {
		echo '<div class="bh-card bh-card--setup"><p>Catering and event numbers appear after the next Toast sync. To fill in history now, run <em>Backfill 90 days</em> in Settings.</p></div>';
		return;
	}
	$now  = bh_toast_channel_totals( $from, $to );
	$prev = bh_toast_channel_totals( $prev_from, $prev_to );
	$z    = array( 'orders' => 0, 'sales' => 0, 'guests' => 0 );
	$cat  = $now['catering'] ?? $z;
	$ev   = $now['events'] ?? $z;
	$pcat = $prev['catering'] ?? $z;
	$pev  = $prev['events'] ?? $z;
	$all  = array_sum( array_column( $now, 'sales' ) );

	bh_dash_tiles(
		array(
			array( 'Catering sales', bh_money( $cat['sales'] ), bh_delta_html( $cat['sales'], $pcat['sales'] ) ),
			array( 'Catering orders', number_format( $cat['orders'] ), bh_delta_html( $cat['orders'], $pcat['orders'] ) ),
			array( 'Guests catered', number_format( $cat['guests'] ), 'headcount entered in Toast' ),
			array( 'Average catering order', $cat['orders'] ? bh_money( $cat['sales'] / $cat['orders'] ) : '—', $all ? number_format( 100 * $cat['sales'] / $all, 1 ) . '% of all sales' : '' ),
			array( 'Events & parties', bh_money( $ev['sales'] ), number_format( $ev['orders'] ) . ' events · ' . bh_delta_html( $ev['sales'], $pev['sales'] ) ),
		)
	);

	echo '<div class="bh-grid bh-grid--2">';

	// By location.
	echo '<div class="bh-card"><h3>By location</h3><table class="bh-table"><thead><tr><th>Location</th><th class="num">Catering orders</th><th class="num">Guests</th><th class="num">Catering sales</th><th class="num">Events</th><th class="num">Event sales</th></tr></thead><tbody>';
	foreach ( bh_get_locations() as $l ) {
		$c = bh_toast_channel_totals( $from, $to, $l['id'] );
		$a = $c['catering'] ?? $z;
		$e = $c['events'] ?? $z;
		printf( '<tr><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td></tr>', esc_html( $l['short_name'] ), esc_html( number_format( $a['orders'] ) ), esc_html( number_format( $a['guests'] ) ), esc_html( bh_money( $a['sales'] ) ), esc_html( number_format( $e['orders'] ) ), esc_html( bh_money( $e['sales'] ) ) );
	}
	echo '</tbody></table></div>';

	// By type.
	$types = array();
	foreach ( bh_toast_event_orders( $from, $to ) as $r ) {
		$k = $r['service'];
		if ( ! isset( $types[ $k ] ) ) {
			$types[ $k ] = array( 'orders' => 0, 'guests' => 0, 'sales' => 0 );
		}
		$types[ $k ]['orders']++;
		$types[ $k ]['guests'] += (int) $r['guests'];
		$types[ $k ]['sales']  += (float) $r['net_sales'];
	}
	uasort( $types, fn( $x, $y ) => $y['sales'] <=> $x['sales'] );
	$tsum = array_sum( array_column( $types, 'sales' ) );
	echo '<div class="bh-card"><h3>By type</h3>';
	if ( ! $types ) {
		echo '<p class="bh-muted">No catering or event orders in this period.</p>';
	} else {
		echo '<table class="bh-table"><thead><tr><th>Type</th><th class="num">Orders</th><th class="num">Guests</th><th class="num">Sales</th><th class="num">Share</th></tr></thead><tbody>';
		foreach ( $types as $k => $v ) {
			printf( '<tr><td>%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s%%</td></tr>', esc_html( $k ), esc_html( number_format( $v['orders'] ) ), esc_html( number_format( $v['guests'] ) ), esc_html( bh_money( $v['sales'] ) ), esc_html( $tsum ? number_format( 100 * $v['sales'] / $tsum, 0 ) : '0' ) );
		}
		echo '</tbody></table>';
	}
	echo '</div></div>';

	// Upcoming.
	$up   = bh_toast_event_orders( bh_now()->format( 'Y-m-d' ), bh_now()->modify( '+21 days' )->format( 'Y-m-d' ) );
	$locs = array();
	foreach ( bh_get_locations() as $l ) {
		$locs[ $l['id'] ] = $l['short_name'];
	}
	echo '<div class="bh-card"><h3>Booked in Toast — next 3 weeks <small>catering &amp; events already on the calendar';
	$synced = get_option( 'bh_toast_upcoming_sync' );
	if ( $synced ) {
		echo ' · updated ' . esc_html( human_time_diff( (int) $synced ) ) . ' ago';
	}
	echo '</small></h3>';
	if ( ! $up ) {
		echo '<p class="bh-muted">Nothing booked yet for the next 3 weeks.</p>';
	} else {
		$g = array_sum( array_column( $up, 'guests' ) );
		$v = array_sum( array_map( 'floatval', array_column( $up, 'net_sales' ) ) );
		printf( '<p><strong>%d</strong> orders · <strong>%s</strong> guests · <strong>%s</strong> booked</p>', count( $up ), esc_html( number_format( $g ) ), esc_html( bh_money( $v ) ) );
		echo '<table class="bh-table"><thead><tr><th>Date</th><th>Time</th><th>Location</th><th>Type</th><th class="num">Guests</th><th class="num">Amount</th></tr></thead><tbody>';
		foreach ( $up as $r ) {
			printf(
				'<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td class="num">%s</td><td class="num">%s</td></tr>',
				esc_html( wp_date( 'D M j', bh_day_ts( $r['day'] ) ) ),
				esc_html( $r['promised_at'] ? wp_date( 'g:ia', bh_day_ts( $r['promised_at'] ) ) : '—' ),
				esc_html( $locs[ (int) $r['location_id'] ] ?? '' ),
				esc_html( $r['service'] ),
				esc_html( number_format( (int) $r['guests'] ) ),
				esc_html( bh_money( $r['net_sales'] ) )
			);
		}
		echo '</tbody></table><p class="bh-muted">Customer names and contact details stay in Toast Web → Catering &amp; Events.</p>';
	}
	echo '</div>';

	// Website requests feeding Toast.
	$w  = bh_tracking_totals( $from, $to );
	$wp = bh_tracking_totals( $prev_from, $prev_to );
	printf(
		'<p class="bh-muted"><strong>From the website:</strong> %s catering requests started (%s) · %s party requests started (%s) · %s "order catering online" clicks (%s)</p>',
		esc_html( number_format( $w['lead_catering'] ) ),
		wp_kses_post( bh_delta_html( $w['lead_catering'], $wp['lead_catering'] ) ),
		esc_html( number_format( $w['lead_party'] ) ),
		wp_kses_post( bh_delta_html( $w['lead_party'], $wp['lead_party'] ) ),
		esc_html( number_format( $w['catering_order'] ) ),
		wp_kses_post( bh_delta_html( $w['catering_order'], $wp['catering_order'] ) )
	);
}

/* ------------------------------------------------------------ Day views */

/**
 * Notes card on the single-day view.
 */
function bh_dash_day_note_card( $day ) {
	$note = bh_day_notes()[ $day ] ?? '';
	echo '<form class="bh-card bh-daynote" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	echo '<h3>What we did this day <small>GBP posts, press, promos, specials, events. Shows in the day-by-day table.</small></h3>';
	wp_nonce_field( 'bh_day_note' );
	echo '<input type="hidden" name="action" value="bh_day_note"><input type="hidden" name="day" value="' . esc_attr( $day ) . '">';
	echo '<textarea name="note" rows="2" class="large-text" placeholder="e.g. GBP post: Christmas catering · Press release went out">' . esc_textarea( $note ) . '</textarea>';
	echo '<p><button type="submit" class="button button-primary">Save note</button>';
	if ( isset( $_GET['saved'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo ' <span class="bh-delta--up">Saved.</span>';
	}
	echo '</p></form>';
}

/**
 * Orders by hour for one day, beside the same weekday last week.
 */
function bh_dash_hourly_day( $day, $cmp ) {
	global $wpdb;
	$t   = bh_toast_tables();
	$get = function ( $d ) use ( $wpdb, $t ) {
		return $wpdb->get_results( $wpdb->prepare( "SELECT hour, SUM(orders) orders, SUM(sales) sales FROM {$t['hourly']} WHERE day = %s GROUP BY hour", $d ), OBJECT_K ); // phpcs:ignore
	};
	$now  = $get( $day );
	$prev = $get( $cmp );
	if ( ! $now && ! $prev ) {
		echo '<p class="bh-muted">No hourly data for this day yet.</p>';
		return;
	}
	$hours = array_unique( array_merge( range( 10, 21 ), array_map( 'intval', array_keys( $now ) ), array_map( 'intval', array_keys( $prev ) ) ) );
	sort( $hours );
	$max = 1;
	foreach ( $now as $r ) {
		$max = max( $max, (int) $r->orders );
	}
	echo '<table class="bh-table"><thead><tr><th>Hour</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Last ' . esc_html( wp_date( 'D', bh_day_ts( $cmp ) ) ) . '</th></tr></thead><tbody>';
	foreach ( $hours as $h ) {
		$o = isset( $now[ $h ] ) ? (int) $now[ $h ]->orders : 0;
		$p = isset( $prev[ $h ] ) ? (int) $prev[ $h ]->orders : 0;
		if ( ! $o && ! $p && ( $h < 10 || $h > 21 ) ) {
			continue;
		}
		printf(
			'<tr><td>%s<span class="bh-inline-bar" style="width:%s%%"></span></td><td class="num">%s</td><td class="num">%s</td><td class="num bh-muted">%s</td></tr>',
			esc_html( bh_fmt_time( sprintf( '%02d:00', $h ) ) ),
			esc_attr( round( 100 * $o / $max ) ),
			esc_html( number_format( $o ) ),
			esc_html( isset( $now[ $h ] ) ? bh_money( $now[ $h ]->sales ) : '—' ),
			esc_html( number_format( $p ) )
		);
	}
	echo '</tbody></table>';
}

/**
 * Day-by-day table for the selected range (newest first): sales, orders,
 * website actions and notes, with each day vs the same weekday a week earlier.
 */
function bh_dash_daily_table( $from, $to, $has_toast ) {
	global $wpdb;
	$cap   = 90;
	$start = max( $from, bh_day_shift( $to, -( $cap - 1 ) ) );
	$look  = bh_day_shift( $start, -7 );
	$sales = array();
	if ( $has_toast ) {
		$t = bh_toast_tables();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT day, SUM(net_sales) net_sales, SUM(orders) orders, SUM(online_orders) online_orders, SUM(catering_sales) catering_sales FROM {$t['daily']} WHERE day BETWEEN %s AND %s GROUP BY day", $look, $to ), ARRAY_A ) as $r ) { // phpcs:ignore
			$sales[ $r['day'] ] = $r;
		}
	}
	$web = array();
	foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT day, event, SUM(hits) n FROM ' . bh_tracking_table() . ' WHERE day BETWEEN %s AND %s GROUP BY day, event', $start, $to ), ARRAY_A ) as $r ) { // phpcs:ignore
		$web[ $r['day'] ][ $r['event'] ] = (int) $r['n'];
	}
	$notes = bh_day_notes();

	echo '<h2 class="bh-h2">Day by day <small>each day vs the same weekday the week before · click a date for the full day</small></h2>';
	echo '<div class="bh-card bh-card--scroll"><table class="bh-table bh-daily"><thead><tr><th>Day</th>';
	if ( $has_toast ) {
		echo '<th class="num">Net sales</th><th class="num">vs last wk</th><th class="num">Orders</th><th class="num">Avg ticket</th><th class="num">Online</th><th class="num">Catering</th>';
	}
	echo '<th class="num">Order clicks</th><th class="num">Calls</th><th class="num">Directions</th><th>What we did</th></tr></thead><tbody>';
	for ( $d = $to; $d >= $start; $d = bh_day_shift( $d, -1 ) ) {
		$s  = $sales[ $d ] ?? null;
		$w  = $web[ $d ] ?? array();
		$ly = $sales[ bh_day_shift( $d, -7 ) ] ?? null;
		$we = in_array( (int) wp_date( 'N', bh_day_ts( $d ) ), array( 6, 7 ), true ) ? ' class="bh-weekend"' : '';
		$is_today = bh_now()->format( 'Y-m-d' ) === $d;
		echo '<tr' . $we . '><td><a href="' . esc_url( bh_dash_day_url( $d ) ) . '">' . esc_html( wp_date( 'D, M j', bh_day_ts( $d ) ) ) . '</a>' . ( $is_today ? ' <span class="bh-muted">so far</span>' : '' ) . '</td>';
		if ( $has_toast ) {
			$net = $s ? (float) $s['net_sales'] : 0;
			$ord = $s ? (int) $s['orders'] : 0;
			$cmp = $ly ? bh_delta_html( $net, (float) $ly['net_sales'] ) : '';
			printf(
				'<td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="num">%s</td>',
				esc_html( $s ? bh_money( $net ) : '—' ),
				$s && $ly && ! $is_today ? wp_kses_post( str_replace( ' ' . ( $GLOBALS['bh_delta_vs'] ?? 'vs prior' ), '', $cmp ) ) : '',
				esc_html( $s ? number_format( $ord ) : '—' ),
				esc_html( $ord ? bh_money( $net / $ord ) : '—' ),
				esc_html( $s ? number_format( (int) $s['online_orders'] ) : '—' ),
				esc_html( $s && (float) $s['catering_sales'] ? bh_money( $s['catering_sales'] ) : '—' )
			);
		}
		printf(
			'<td class="num">%s</td><td class="num">%s</td><td class="num">%s</td><td class="bh-daily__note">%s</td></tr>',
			esc_html( number_format( $w['order'] ?? 0 ) ),
			esc_html( number_format( $w['call'] ?? 0 ) ),
			esc_html( number_format( $w['directions'] ?? 0 ) ),
			isset( $notes[ $d ] ) ? esc_html( $notes[ $d ] ) : '<a class="bh-muted" href="' . esc_url( bh_dash_day_url( $d ) ) . '#bh-day">+ add</a>'
		);
	}
	echo '</tbody></table>';
	if ( $start > $from ) {
		echo '<p class="bh-muted">Showing the latest ' . (int) $cap . ' days. Pick a date above to see any earlier day.</p>';
	}
	echo '</div>';
}

/* -------------------------------------------------------------- Website */

function bh_dash_web( $from, $to, $prev_from, $prev_to, $locs ) {
	$now  = bh_tracking_totals( $from, $to );
	$prev = bh_tracking_totals( $prev_from, $prev_to );
	echo '<h2 class="bh-h2">Website actions <small>clicks that lead to revenue (staff logged in are excluded)</small></h2>';
	bh_dash_tiles(
		array(
			array( 'Order Online clicks', number_format( $now['order'] ), bh_delta_html( $now['order'], $prev['order'] ) ),
			array( 'Catering order clicks', number_format( $now['catering_order'] ), bh_delta_html( $now['catering_order'], $prev['catering_order'] ) ),
			array( 'Calls', number_format( $now['call'] ), bh_delta_html( $now['call'], $prev['call'] ) ),
			array( 'Directions', number_format( $now['directions'] ), bh_delta_html( $now['directions'], $prev['directions'] ) ),
			array( 'Delivery app clicks', number_format( $now['delivery'] ), bh_delta_html( $now['delivery'], $prev['delivery'] ) ),
			array( "Pitmaster's Club sign-ups started", number_format( $now['loyalty'] ), bh_delta_html( $now['loyalty'], $prev['loyalty'] ) ),
			array( 'Gift card clicks', number_format( $now['gift_card'] ), bh_delta_html( $now['gift_card'], $prev['gift_card'] ) ),
		)
	);
	echo '<div class="bh-card"><h3>By location</h3><table class="bh-table"><thead><tr><th>Location</th>';
	$events = array( 'order', 'catering_order', 'call', 'directions', 'delivery' );
	foreach ( $events as $e ) {
		echo '<th class="num">' . esc_html( str_replace( array( ' clicks', ' app' ), '', bh_track_events()[ $e ] ) ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	foreach ( array_merge( $locs, array( array( 'id' => 0, 'short_name' => 'Site-wide (no location)' ) ) ) as $l ) {
		$t = bh_tracking_totals( $from, $to, $l['id'] );
		echo '<tr><td>' . esc_html( $l['short_name'] ) . '</td>';
		foreach ( $events as $e ) {
			echo '<td class="num">' . esc_html( number_format( $t[ $e ] ) ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table><p class="bh-muted">Add a GA4 ID in Settings for full traffic analytics; these counts are first-party and cookie-free.</p></div>';
}

/* -------------------------------------------------------------- Health */

function bh_dash_health( $locs ) {
	$checks = array();
	foreach ( $locs as $l ) {
		$miss = array();
		foreach ( array( 'street' => 'address', 'zip' => 'ZIP', 'lat' => 'map coordinates', 'order_url' => 'Toast order link', 'toast_guid' => 'Toast GUID', 'maps_url' => 'Google Business Profile link' ) as $k => $label ) {
			if ( empty( $l[ $k ] ) ) {
				$miss[] = $label;
			}
		}
		if ( ! $l['hours'] ) {
			$miss[] = 'hours';
		}
		if ( ! $l['image_id'] ) {
			$miss[] = 'photo';
		}
		$checks[] = array( ! $miss, $l['short_name'] . ' location' . ( $miss ? ': add ' . implode( ', ', $miss ) : ' is complete' ), get_edit_post_link( $l['id'] ) );
	}
	$faqs     = count( bh_get_faqs() );
	$checks[] = array( $faqs >= 10, "$faqs FAQs published (aim for 10+ real customer questions — AI assistants quote these)", admin_url( 'edit.php?post_type=bh_faq' ) );
	$reviews  = count( bh_get_reviews( 50 ) );
	$checks[] = array( $reviews >= 3, "$reviews reviews featured on the site", admin_url( 'edit.php?post_type=bh_review' ) );
	$checks[] = array( (bool) get_theme_mod( 'custom_logo' ), 'Logo uploaded (used in Google/AI knowledge panels)', admin_url( 'customize.php' ) );
	$checks[] = array( (bool) bh_setting( 'google' ), 'Google Business Profile URL in Settings (connects the website entity to Google Maps)', admin_url( 'admin.php?page=bighams-settings' ) );
	$checks[] = array( count( bh_social_links() ) >= 3, count( bh_social_links() ) . ' social / review profiles linked (sameAs)', admin_url( 'admin.php?page=bighams-settings' ) );
	$checks[] = array( bh_is_production(), bh_is_production() ? 'Indexing enabled (production domain)' : 'Staging — indexing intentionally blocked', '' );
	$no_img   = count( get_posts( array( 'post_type' => 'bh_menu_item', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ) ) ) ); // phpcs:ignore
	$checks[] = array( $no_img < 10, "$no_img menu items without a photo (photos lift clicks from Google & AI results)", admin_url( 'edit.php?post_type=bh_menu_item' ) );

	$mc = get_option( 'bh_toast_menu_check' );
	echo '<div class="bh-grid bh-grid--2">';
	echo '<div class="bh-card"><h3>Search & AI readiness</h3><ul class="bh-checks">';
	$ok = 0;
	foreach ( $checks as $c ) {
		$ok += $c[0] ? 1 : 0;
		printf( '<li class="%s"><span aria-hidden="true">%s</span> <span class="screen-reader-text">%s</span>%s</li>', $c[0] ? 'ok' : 'todo', $c[0] ? '✔' : '!', $c[0] ? 'Done:' : 'To do:', $c[2] ? '<a href="' . esc_url( $c[2] ) . '">' . esc_html( $c[1] ) . '</a>' : esc_html( $c[1] ) );
	}
	echo '</ul><p><strong>' . (int) $ok . ' / ' . count( $checks ) . '</strong> complete.</p></div>';

	echo '<div class="bh-card"><h3>Menu prices vs Toast</h3>';
	if ( ! $mc ) {
		echo '<p class="bh-muted">Run <em>Check menu prices</em> in Settings once Toast is connected. The website menu is never overwritten — mismatches are listed here so you can fix them.</p>';
	} elseif ( ! $mc['mismatch'] ) {
		echo '<p>✔ All ' . (int) $mc['matched'] . ' matched items agree with Toast (checked ' . esc_html( wp_date( 'M j g:ia', $mc['time'] ) ) . ').</p>';
	} else {
		echo '<table class="bh-table"><thead><tr><th>Item</th><th class="num">Website</th><th class="num">Toast</th></tr></thead><tbody>';
		foreach ( $mc['mismatch'] as $m ) {
			printf( '<tr><td><a href="%s">%s</a></td><td class="num">%s</td><td class="num">%s</td></tr>', esc_url( get_edit_post_link( $m['id'] ) ), esc_html( $m['name'] ), esc_html( bh_money( $m['site'] ) ), esc_html( bh_money( $m['toast'] ) ) );
		}
		echo '</tbody></table>';
	}
	echo '</div></div>';
}

/* WP dashboard widget. */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'bh_summary', "Bigham's — last 7 days", function () {
		$from = bh_now()->modify( '-6 days' )->format( 'Y-m-d' );
		$to   = bh_now()->format( 'Y-m-d' );
		$t    = bh_toast_has_data() ? bh_toast_totals( $from, $to ) : null;
		$w    = bh_tracking_totals( $from, $to );
		$new  = count( get_posts( array( 'post_type' => 'bh_lead', 'posts_per_page' => -1, 'fields' => 'ids', 'meta_key' => '_bh_status', 'meta_value' => 'new' ) ) ); // phpcs:ignore
		echo '<ul>';
		if ( $t ) {
			echo '<li><strong>' . esc_html( bh_money( $t['net_sales'] ) ) . '</strong> net sales · ' . esc_html( number_format( $t['orders'] ) ) . ' orders</li>';
		}
		echo '<li><strong>' . (int) $new . '</strong> new catering inquiries waiting · <a href="' . esc_url( admin_url( 'edit.php?post_type=bh_lead' ) ) . '">view</a></li>';
		echo '<li>' . (int) $w['order'] . ' order clicks · ' . (int) $w['call'] . ' calls · ' . (int) $w['directions'] . ' directions</li>';
		echo '</ul><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=bighams' ) ) . '">Open full dashboard</a></p>';
	} );
} );
