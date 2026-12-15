<?php
/**
 * Holiday hours for every location (Settings → Holiday Hours).
 *
 * One line per day:  YYYY-MM-DD | Label | 10:00-15:00   (or "Closed")
 * Feeds: "Open now" status, the site banner, location/footer/contact hours,
 * the hours FAQ answer, llms.txt and Google's special-hours schema.
 */

defined( 'ABSPATH' ) || exit;

/** Days before a holiday that the banner and notes start showing. */
const BH_HOLIDAY_LEAD_DAYS = 30;

/**
 * Parsed holiday hours, sorted by date.
 *
 * @param bool $upcoming Only today and later.
 * @return array<int,array{date:string,label:string,closed:bool,open:string,close:string,day:string,value:string,text:string}>
 */
function bh_holiday_hours( $upcoming = true ) {
	$today = bh_now()->format( 'Y-m-d' );
	$out   = array();
	foreach ( preg_split( '/\R/', (string) bh_setting( 'holiday_hours' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( count( $parts ) < 3 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $parts[0] ) ) {
			continue;
		}
		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $parts[0], wp_timezone() );
		if ( ! $date || ( $upcoming && $parts[0] < $today ) ) {
			continue;
		}
		$closed = (bool) preg_match( '/^closed$/i', $parts[2] );
		$open   = '';
		$close  = '';
		if ( ! $closed ) {
			if ( ! preg_match( '/^(\d{1,2}:\d{2})\s*[-–]\s*(\d{1,2}:\d{2})$/', $parts[2], $m ) ) {
				continue;
			}
			$open  = str_pad( $m[1], 5, '0', STR_PAD_LEFT );
			$close = str_pad( $m[2], 5, '0', STR_PAD_LEFT );
		}
		$value = $closed ? 'Closed' : bh_fmt_time( $open ) . '–' . bh_fmt_time( $close );
		$day   = $date->format( 'D, M j' );
		$out[] = array(
			'date'   => $parts[0],
			'label'  => $parts[1],
			'closed' => $closed,
			'open'   => $open,
			'close'  => $close,
			'day'    => $day,
			'value'  => $value,
			'text'   => $closed ? sprintf( 'Closed %s (%s)', $parts[1], $day ) : sprintf( '%s (%s): %s', $parts[1], $day, $value ),
		);
	}
	usort( $out, fn( $a, $b ) => strcmp( $a['date'], $b['date'] ) );
	return $out;
}

/**
 * Holiday hours to announce now: upcoming days starting within the lead window.
 */
function bh_holiday_notice() {
	$limit = bh_now()->modify( '+' . BH_HOLIDAY_LEAD_DAYS . ' days' )->format( 'Y-m-d' );
	$list  = bh_holiday_hours();
	if ( ! $list || $list[0]['date'] > $limit ) {
		return array();
	}
	return $list;
}

/**
 * Today's holiday entry, if any.
 */
function bh_holiday_today() {
	$today = bh_now()->format( 'Y-m-d' );
	foreach ( bh_holiday_hours() as $h ) {
		if ( $h['date'] === $today ) {
			return $h;
		}
	}
	return null;
}

/**
 * One-line summary, e.g. "Christmas Eve (Thu, Dec 24) 10am–3pm · Closed Christmas Day (Fri, Dec 25)".
 * $short drops the dates: "Christmas Eve 10am–3pm · Closed Christmas Day".
 */
function bh_holiday_summary( $list = null, $short = false ) {
	$list = null === $list ? bh_holiday_notice() : $list;
	return implode(
		' · ',
		array_map(
			function ( $h ) use ( $short ) {
				$name = $short ? $h['label'] : $h['label'] . ' (' . $h['day'] . ')';
				return $h['closed'] ? 'Closed ' . $name : $name . ' ' . $h['value'];
			},
			$list
		)
	);
}

/**
 * Google special hours: OpeningHoursSpecification with validFrom/validThrough.
 */
function bh_schema_holiday_hours() {
	return array_map(
		fn( $h ) => array(
			'@type'        => 'OpeningHoursSpecification',
			'name'         => $h['label'],
			'opens'        => $h['closed'] ? '00:00' : $h['open'],
			'closes'       => $h['closed'] ? '00:00' : $h['close'],
			'validFrom'    => $h['date'],
			'validThrough' => $h['date'],
		),
		bh_holiday_hours()
	);
}

/**
 * Add the holiday sentence to the hours FAQ answer (page + FAQ schema).
 */
add_filter( 'bh_faqs', function ( $faqs ) {
	$list = bh_holiday_notice();
	if ( ! $list ) {
		return $faqs;
	}
	$note = 'Holiday hours at all three locations: ' . bh_holiday_summary( $list ) . '. Regular hours every other day.';
	foreach ( $faqs as &$f ) {
		if ( preg_match( '/\bhours\b/i', $f['question'] ) && preg_match( '/\b(what|when)\b/i', $f['question'] ) ) {
			$f['answer'] .= '<p><strong>' . esc_html( $note ) . '</strong></p>';
			$f['text']   .= ' ' . $note;
		}
	}
	return $faqs;
} );
