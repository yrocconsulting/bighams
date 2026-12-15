<?php
/**
 * Bigham's → Settings (business info, catering, integrations, Toast tools).
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_submenu_page( 'bighams', "Bigham's Settings", 'Settings', 'manage_options', 'bighams-settings', 'bh_render_settings_page' );
}, 20 );

add_action( 'admin_init', function () {
	register_setting(
		'bighams_settings',
		'bighams_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'bh_sanitize_settings',
		)
	);
} );

function bh_settings_sections() {
	return array(
		'Business' => array(
			'business_name' => 'Business name',
			'tagline'       => 'Tagline',
			'description'   => array( 'Business description (used by Google & AI assistants — write it as facts)', 'textarea' ),
			'founded'       => 'Year founded',
			'founder'       => 'Founder',
			'owners'        => 'Owners (comma separated)',
			'phone'         => 'Main phone',
			'email'         => 'Main email',
			'price_range'   => 'Price range ($, $$, $$$)',
			'cuisines'      => 'Cuisines (comma separated)',
			'production_domain' => 'Production domain (indexing is blocked on every other domain)',
		),
		'Catering & Events' => array(
			'catering_phone'     => 'Catering phone',
			'catering_email'     => 'Catering email',
			'catering_notify'    => 'Send new inquiry alerts to (comma separated emails)',
			'inquiry_mode'       => array( 'Where catering & party requests go', 'select', array( 'toast' => 'Toast Catering & Events inquiry forms (recommended)', 'website' => 'Website form (saved in WordPress + emailed)' ) ),
			'catering_inquiry_url' => array( 'Toast catering inquiry form URL', 'url' ),
			'party_inquiry_url'    => array( 'Toast private party inquiry form URL', 'url' ),
			'catering_order_url' => array( 'Toast catering ordering URL (default for all locations)', 'url' ),
			'lead_webhook_url'   => array( 'CRM webhook URL (optional — e.g. GoHighLevel inbound webhook; receives each inquiry as JSON)', 'url' ),
		),
		'Social & Profiles' => array(
			'facebook'  => array( 'Facebook URL', 'url' ),
			'instagram' => array( 'Instagram URL', 'url' ),
			'google'    => array( 'Google Business Profile URL', 'url' ),
			'yelp'      => array( 'Yelp URL', 'url' ),
			'tiktok'    => array( 'TikTok URL', 'url' ),
			'jobs_url'  => array( 'Jobs / careers URL', 'url' ),

			'rating_value' => 'Google rating (e.g. 4.6) — optional',
			'rating_count' => 'Google review count — optional',
		),
		'Rewards & Gift Cards' => array(
			'loyalty_url'    => array( "Pitmaster's Club sign-up URL (Toast rewards)", 'url' ),
			'gift_card_url'  => array( 'E-gift cards URL (Toast)', 'url' ),
			'giftcard_popup' => array( 'Show the e-gift card pop-up to first-time visitors', 'checkbox' ),
			'giftcard_offer' => 'Pop-up offer text',
			'giftcard_code'  => 'Promo code shown in the pop-up (leave blank for none)',
			'giftcard_until' => array( 'Stop showing the pop-up after this date (optional)', 'date' ),
		),
		'Site Banner' => array(
			'announcement'     => 'Announcement bar text (leave blank to hide)',
			'announcement_url' => array( 'Announcement link', 'url' ),
		),
		'Holiday Hours' => array(
			'holiday_hours' => array( 'Holiday hours for all locations, one day per line: YYYY-MM-DD | Holiday name | 10:00-15:00 (24-hour) or Closed. Shown in the site banner, location pages, footer, FAQ and Google schema starting 30 days before. Past dates are ignored.', 'textarea' ),
		),
		'Analytics' => array(
			'ga4_id' => 'Google Analytics 4 Measurement ID (G-XXXXXXX) — optional',
			'meta_pixel_id' => 'Meta (Facebook/Instagram) Pixel ID — fires on the live site only, not for logged-in staff',
		),
		'Toast POS' => array(
			'toast_env'           => array( 'Environment', 'select', array( 'production' => 'Production', 'sandbox' => 'Sandbox' ) ),
			'toast_client_id'     => 'Client ID',
			'toast_client_secret' => array( 'Client secret', 'password' ),
			'toast_sync_menu'     => array( 'Check website menu prices against Toast daily', 'checkbox' ),
			'toast_menu_mode'     => array( 'Website menu source', 'select', array( 'manual' => 'Import from Toast when I click "Import menu now"', 'auto' => 'Sync from Toast automatically every morning' ) ),
			'toast_menu_location' => 'Toast Restaurant GUID to copy the menu from (blank = first location)',
			'toast_hide'          => array( 'Keep in Toast but hide on the website (one Toast section or item name per line)', 'textarea' ),
			'menu_categories'     => array( 'Menu page tabs (one per line: Tab name = Section, Section). Sections not listed appear under "More".', 'textarea' ),
			'toast_merge'         => array( 'Combine sections where the size is the section (one per line: New section = Section A, Section B). Each item shows once, priced by size.', 'textarea' ),
		),
	);
}

function bh_sanitize_settings( $in ) {
	$in  = (array) $in;
	$old = (array) get_option( 'bighams_settings', array() );
	$out = array();
	foreach ( bh_settings_sections() as $fields ) {
		foreach ( $fields as $key => $def ) {
			$type = is_array( $def ) ? $def[1] : 'text';
			$val  = $in[ $key ] ?? '';
			switch ( $type ) {
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( $val );
					break;
				case 'url':
					$out[ $key ] = esc_url_raw( $val );
					break;
				case 'checkbox':
					$out[ $key ] = $val ? '1' : '0';
					break;
				case 'date':
					$out[ $key ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $val ) ? $val : '';
					break;
				case 'password':
					// Blank = keep existing secret.
					$out[ $key ] = '' === $val ? ( $old[ $key ] ?? '' ) : sanitize_text_field( $val );
					break;
				default:
					$out[ $key ] = sanitize_text_field( $val );
			}
		}
	}
	return $out;
}

function bh_render_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = wp_parse_args( (array) get_option( 'bighams_settings', array() ), bh_default_settings() );
	?>
	<div class="wrap bh-admin">
		<h1>Bigham's Settings</h1>
		<?php settings_errors(); ?>
		<?php if ( isset( $_GET['bh_msg'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-info is-dismissible"><p><?php echo esc_html( wp_unslash( $_GET['bh_msg'] ) ); // phpcs:ignore ?></p></div>
		<?php endif; ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'bighams_settings' ); ?>
			<?php foreach ( bh_settings_sections() as $section => $fields ) : ?>
				<h2><?php echo esc_html( $section ); ?></h2>
				<?php if ( 'Toast POS' === $section ) : ?>
					<p class="description" style="max-width:760px">Get credentials in <strong>Toast Web → Integrations → Toast API access → Manage credentials</strong> (Standard API access). Create one client with read access to <em>orders, menus, config, restaurants</em> covering all three locations, then paste each location's <strong>Restaurant GUID</strong> into its Location page. You can also define <code>BH_TOAST_CLIENT_ID</code> / <code>BH_TOAST_CLIENT_SECRET</code> in wp-config.php instead.</p>
				<?php endif; ?>
				<table class="form-table"><tbody>
				<?php
				foreach ( $fields as $key => $def ) :
					$label = is_array( $def ) ? $def[0] : $def;
					$type  = is_array( $def ) ? $def[1] : 'text';
					$name  = 'bighams_settings[' . $key . ']';
					$val   = $opts[ $key ] ?? '';
					$const = ( 'toast_client_id' === $key && defined( 'BH_TOAST_CLIENT_ID' ) ) || ( 'toast_client_secret' === $key && defined( 'BH_TOAST_CLIENT_SECRET' ) );
					?>
					<tr><th scope="row"><label for="bh-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th><td>
					<?php
					if ( $const ) {
						echo '<em>Set in wp-config.php</em>';
					} elseif ( 'textarea' === $type ) {
						printf( '<textarea id="bh-%1$s" name="%2$s" rows="4" class="large-text">%3$s</textarea>', esc_attr( $key ), esc_attr( $name ), esc_textarea( $val ) );
					} elseif ( 'checkbox' === $type ) {
						printf( '<input type="checkbox" id="bh-%1$s" name="%2$s" value="1"%3$s>', esc_attr( $key ), esc_attr( $name ), checked( $val, '1', false ) );
					} elseif ( 'select' === $type ) {
						printf( '<select id="bh-%1$s" name="%2$s">', esc_attr( $key ), esc_attr( $name ) );
						foreach ( $def[2] as $k => $l ) {
							printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $val, $k, false ), esc_html( $l ) );
						}
						echo '</select>';
					} elseif ( 'date' === $type ) {
						printf( '<input type="date" id="bh-%1$s" name="%2$s" value="%3$s">', esc_attr( $key ), esc_attr( $name ), esc_attr( $val ) );
					} elseif ( 'password' === $type ) {
						printf( '<input type="password" id="bh-%1$s" name="%2$s" value="" class="regular-text" autocomplete="new-password" placeholder="%3$s">', esc_attr( $key ), esc_attr( $name ), $val ? '•••••••• (saved — leave blank to keep)' : '' );
					} else {
						printf( '<input type="%4$s" id="bh-%1$s" name="%2$s" value="%3$s" class="regular-text">', esc_attr( $key ), esc_attr( $name ), esc_attr( $val ), 'url' === $type ? 'url' : 'text' );
					}
					?>
					</td></tr>
				<?php endforeach; ?>
				</tbody></table>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>

		<h2>Toast tools</h2>
		<?php
		$last = get_option( 'bh_toast_last_sync' );
		if ( $last ) {
			echo '<p>Last sync: ' . esc_html( wp_date( 'M j, Y g:ia', $last['time'] ) ) . ' (business day ' . esc_html( $last['day'] ) . ') — ' . esc_html( implode( ' · ', (array) $last['log'] ) ) . '</p>';
		}
		$next = wp_next_scheduled( 'bh_toast_sync_event' );
		if ( $next ) {
			echo '<p>Next automatic sync: ' . esc_html( wp_date( 'M j g:ia', $next ) ) . '</p>';
		}
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;gap:8px;flex-wrap:wrap">
			<input type="hidden" name="action" value="bh_toast_tool">
			<?php wp_nonce_field( 'bh_toast_tool' ); ?>
			<button class="button" name="tool" value="test">Test connection</button>
			<button class="button" name="tool" value="sync">Sync today + yesterday now</button>
			<button class="button" name="tool" value="backfill30">Backfill 30 days</button>
			<button class="button" name="tool" value="backfill90">Backfill 90 days</button>
			<button class="button" name="tool" value="menu">Check menu prices</button>
			<button class="button" name="tool" value="menu_preview">Preview menu import</button>
			<button class="button button-primary" name="tool" value="menu_import" onclick="return confirm('Make the website menu match Toast now? Items not on Toast move to Draft (nothing is deleted).');">Import menu now</button>
		</form>
		<?php
		$bh_preview = get_transient( 'bh_toast_menu_preview' );
		$bh_last    = get_option( 'bh_toast_menu_import' );
		foreach ( array( 'Menu import preview (nothing changed yet)' => $bh_preview, 'Last menu import' => $bh_last ) as $bh_title => $bh_r ) :
			if ( ! $bh_r ) {
				continue;
			}
			?>
			<div class="bh-card" style="margin-top:12px;max-width:900px">
				<h3><?php echo esc_html( $bh_title ); ?> · <?php echo esc_html( wp_date( 'M j, g:ia', $bh_r['time'] ) ); ?></h3>
				<p><?php echo esc_html( sprintf( '%d sections · %d to add · %d to update · %d unchanged · %d to move to Draft', $bh_r['sections'], count( $bh_r['added'] ), count( $bh_r['updated'] ), $bh_r['unchanged'], count( $bh_r['drafted'] ) ) ); ?></p>
				<?php foreach ( array( 'added' => 'New from Toast', 'updated' => 'Changes', 'drafted' => 'Not on Toast or hidden — moves to Draft', 'hidden' => 'Hidden on the website by your list' ) as $bh_k => $bh_label ) : ?>
					<?php $bh_r[ $bh_k ] = $bh_r[ $bh_k ] ?? array(); ?>
					<?php if ( $bh_r[ $bh_k ] ) : ?>
						<details><summary><strong><?php echo esc_html( $bh_label ); ?></strong> (<?php echo count( $bh_r[ $bh_k ] ); ?>)</summary><ul style="margin-left:18px;list-style:disc">
						<?php foreach ( $bh_r[ $bh_k ] as $bh_line ) : ?><li><?php echo esc_html( $bh_line ); ?></li><?php endforeach; ?>
						</ul></details>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>

		<h2>Photos</h2>
		<p>Copy Bigham's existing photography from the old SpotHopper site into the Media Library and attach it to menu items, catering packages, locations and homepage sections. Safe to run again: it never replaces a photo you've already set.</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="bh_import_images">
			<?php wp_nonce_field( 'bh_import_images' ); ?>
			<button class="button">Import photos from old site</button>
			<?php if ( get_option( 'bh_images_imported' ) ) : ?>
				<span class="description">Last run <?php echo esc_html( wp_date( 'M j, Y g:ia', (int) get_option( 'bh_images_imported' ) ) ); ?></span>
			<?php endif; ?>
		</form>
		<h2>AI search files</h2>
		<p><a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank">/llms.txt</a> · <a href="<?php echo esc_url( home_url( '/llms-full.txt' ) ); ?>" target="_blank">/llms-full.txt</a> · <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank">/robots.txt</a> · <a href="<?php echo esc_url( home_url( '/wp-sitemap.xml' ) ); ?>" target="_blank">sitemap</a> · <a href="https://search.google.com/test/rich-results?url=<?php echo rawurlencode( home_url( '/' ) ); ?>" target="_blank">Rich Results Test</a> · <a href="https://validator.schema.org/#url=<?php echo rawurlencode( home_url( '/' ) ); ?>" target="_blank">Schema validator</a></p>
		<p class="description">These rebuild automatically when you edit menu items, locations, packages or FAQs.</p>
	</div>
	<?php
}

add_action( 'admin_post_bh_toast_tool', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Not allowed' );
	}
	check_admin_referer( 'bh_toast_tool' );
	$tool   = sanitize_key( $_POST['tool'] ?? '' );
	$client = new BH_Toast_Client();
	$msg    = '';
	switch ( $tool ) {
		case 'test':
			$tok = $client->token( true );
			if ( is_wp_error( $tok ) ) {
				$msg = 'Toast: ' . $tok->get_error_message();
				break;
			}
			$parts = array( 'Authenticated with Toast.' );
			foreach ( bh_get_locations() as $l ) {
				if ( ! $l['toast_guid'] ) {
					$parts[] = $l['short_name'] . ': no GUID set';
					continue;
				}
				$r       = $client->restaurant( $l['toast_guid'] );
				$parts[] = $l['short_name'] . ': ' . ( is_wp_error( $r ) ? 'ERROR ' . $r->get_error_message() : 'OK (' . ( $r['general']['name'] ?? 'connected' ) . ')' );
			}
			$msg = implode( ' · ', $parts );
			break;
		case 'sync':
			$msg = 'Synced: ' . implode( ' · ', bh_toast_sync_day( bh_now()->modify( '-1 day' ) ) ) . ' / ' . implode( ' · ', bh_toast_sync_day( bh_now() ) );
			break;
		case 'backfill30':
		case 'backfill90':
			$n   = bh_toast_schedule_backfill( 'backfill90' === $tool ? 90 : 30 );
			$msg = "Backfill of $n days queued — it runs in the background (about 1 day every 20 seconds while the site gets traffic).";
			break;
		case 'menu_preview':
		case 'menu_import':
			$r = bh_toast_import_menu( 'menu_preview' === $tool );
			if ( is_wp_error( $r ) ) {
				$msg = 'Toast menu: ' . $r->get_error_message();
				break;
			}
			if ( 'menu_preview' === $tool ) {
				set_transient( 'bh_toast_menu_preview', $r, DAY_IN_SECONDS );
			} else {
				delete_transient( 'bh_toast_menu_preview' );
			}
			$msg = sprintf( '%sMenu: %d added, %d updated, %d unchanged, %d moved to Draft.', 'menu_preview' === $tool ? 'Preview only — ' : 'Done — ', count( $r['added'] ), count( $r['updated'] ), $r['unchanged'], count( $r['drafted'] ) );
			break;
		case 'menu':
			$r   = bh_toast_check_menu();
			$msg = is_wp_error( $r ) ? $r->get_error_message() : sprintf( 'Toast items: %d · matched to website: %d · price mismatches: %d (see Dashboard).', $r['toast_items'], $r['matched'], count( $r['mismatch'] ) );
			break;
	}
	wp_safe_redirect( add_query_arg( 'bh_msg', rawurlencode( $msg ), admin_url( 'admin.php?page=bighams-settings' ) ) );
	exit;
} );

/* Meta Pixel: live domain only, not for logged-in staff, skipped if another plugin already loads it. */
add_action( 'wp_head', function () {
	$id = preg_replace( '/\D/', '', (string) bh_setting( 'meta_pixel_id' ) );
	if ( ! $id || is_user_logged_in() || ! bh_is_production() || apply_filters( 'bh_skip_meta_pixel', defined( 'PIXEL_YOUR_SITE_VERSION' ) || class_exists( 'FacebookPixelPlugin\\FacebookForWordpress' ) ) ) {
		return;
	}
	?>
<!-- Meta Pixel -->
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init','<?php echo esc_js( $id ); ?>');
fbq('track','PageView');
</script>
<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=<?php echo esc_attr( $id ); ?>&amp;ev=PageView&amp;noscript=1"></noscript>
<!-- End Meta Pixel -->
	<?php
}, 1 );

/* GA4 (only if configured and no other plugin handles it). */
add_action( 'wp_head', function () {
	$id = bh_setting( 'ga4_id' );
	if ( ! $id || ! preg_match( '/^G-[A-Z0-9]+$/', $id ) || is_user_logged_in() ) {
		return;
	}
	printf( "<script async src=\"https://www.googletagmanager.com/gtag/js?id=%1\$s\"></script>\n<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','%1\$s');</script>\n", esc_attr( $id ) );
}, 1 );
