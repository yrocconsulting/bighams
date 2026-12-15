<?php
/**
 * Neighborhood / community pages (bh_area → /areas/{slug}/).
 *
 * Built for AI search and local SEO: each page answers "where's the closest
 * Bigham's to {place}?" with real locations, hours, distance and FAQs.
 * They are deliberately NOT in the nav menu or under /locations/; crawlers
 * find them through the sitemap, llms.txt and schema.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type(
		'bh_area',
		array(
			'labels'            => bh_labels( 'Area Page', 'Area Pages' ),
			'public'            => true,
			'show_in_rest'      => true,
			'show_in_menu'      => 'bighams',
			'show_in_nav_menus' => false,
			'has_archive'       => false,
			'rewrite'           => array( 'slug' => 'areas', 'with_front' => false ),
			'menu_icon'         => 'dashicons-location-alt',
			'supports'          => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
		)
	);
} );

/**
 * Area page data.
 *
 * @return array{id:int,title:string,place:string,kind:string,headline:string,summary:string,distance:string,locations:array,faqs:array,permalink:string}|null
 */
function bh_get_area( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'bh_area' !== $post->post_type ) {
		return null;
	}
	$m    = fn( $k ) => (string) get_post_meta( $post->ID, '_bh_area_' . $k, true );
	$all  = array();
	foreach ( bh_get_locations() as $l ) {
		$all[ $l['slug'] ] = $l;
	}
	$locs = array();
	foreach ( array_filter( array_map( 'trim', explode( ',', $m( 'locations' ) ) ) ) as $slug ) {
		if ( isset( $all[ $slug ] ) ) {
			$locs[] = $all[ $slug ];
		}
	}
	$faqs = array();
	foreach ( preg_split( '/\R/', $m( 'faqs' ) ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( 2 === count( $parts ) && $parts[0] && $parts[1] ) {
			$faqs[] = array( 'question' => $parts[0], 'answer' => wpautop( esc_html( $parts[1] ) ), 'text' => $parts[1] );
		}
	}
	return array(
		'id'        => $post->ID,
		'title'     => bh_title( $post ),
		'place'     => $m( 'place' ) ?: bh_title( $post ),
		'kind'      => $m( 'kind' ) ?: 'neighborhood',
		'headline'  => $m( 'headline' ) ?: 'Texas BBQ near ' . bh_title( $post ),
		'summary'   => $post->post_excerpt,
		'distance'  => $m( 'distance' ),
		'locations' => $locs,
		'faqs'      => $faqs,
		'permalink' => get_permalink( $post ),
	);
}

function bh_get_areas() {
	return array_filter(
		array_map(
			'bh_get_area',
			get_posts(
				array(
					'post_type'      => 'bh_area',
					'posts_per_page' => 100,
					'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				)
			)
		)
	);
}

/* ---------------------------------------------------------------------------
 * Admin fields
 * ------------------------------------------------------------------------ */

function bh_area_fields() {
	return array(
		'place'     => array( 'Place name for Google/AI (e.g. "Wolfforth, Texas")', 'text' ),
		'kind'      => array( 'Type', 'select', array( 'neighborhood' => 'Lubbock neighborhood', 'city' => 'Nearby town' ) ),
		'headline'  => array( 'Page headline (H1)', 'text' ),
		'locations' => array( 'Closest locations, nearest first (location slugs, comma separated: 82nd-street, 19th-street-quaker, milwaukee-avenue)', 'text' ),
		'distance'  => array( 'Distance / drive note (e.g. "about 4 miles, roughly 10 minutes")', 'text' ),
		'faqs'      => array( 'FAQs, one per line: Question? | Answer', 'textarea' ),
	);
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'bh_area', 'Area details', 'bh_render_area_box', 'bh_area', 'normal', 'high' );
	if ( ! bh_seo_plugin_active() ) {
		add_meta_box( 'bh_seo', 'Search & Social', 'bh_render_seo_box', 'bh_area', 'normal', 'low' );
	}
} );

function bh_render_area_box( $post ) {
	wp_nonce_field( 'bh_area_save', 'bh_area_nonce' );
	echo '<p class="description">Area pages are for search engines and AI assistants. They are not linked from the menu or the Locations page. The excerpt is used as the short answer at the top of the page.</p>';
	foreach ( bh_area_fields() as $key => $f ) {
		$val = get_post_meta( $post->ID, '_bh_area_' . $key, true );
		echo '<p><label><strong>' . esc_html( $f[0] ) . '</strong><br>';
		if ( 'textarea' === $f[1] ) {
			echo '<textarea name="bh_area[' . esc_attr( $key ) . ']" rows="6" class="large-text">' . esc_textarea( $val ) . '</textarea>';
		} elseif ( 'select' === $f[1] ) {
			echo '<select name="bh_area[' . esc_attr( $key ) . ']">';
			foreach ( $f[2] as $v => $label ) {
				echo '<option value="' . esc_attr( $v ) . '"' . selected( $val, $v, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input type="text" name="bh_area[' . esc_attr( $key ) . ']" value="' . esc_attr( $val ) . '" class="large-text">';
		}
		echo '</label></p>';
	}
}

add_action( 'save_post_bh_area', function ( $post_id ) {
	if ( ! isset( $_POST['bh_area_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bh_area_nonce'] ) ), 'bh_area_save' ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in = (array) wp_unslash( $_POST['bh_area'] ?? array() ); // phpcs:ignore
	foreach ( bh_area_fields() as $key => $f ) {
		$val = $in[ $key ] ?? '';
		update_post_meta( $post_id, '_bh_area_' . $key, 'textarea' === $f[1] ? sanitize_textarea_field( $val ) : sanitize_text_field( $val ) );
	}
} );

/* ---------------------------------------------------------------------------
 * SEO, schema, llms.txt
 * ------------------------------------------------------------------------ */

add_filter( 'pre_get_document_title', function ( $title ) {
	if ( ! is_singular( 'bh_area' ) || bh_seo_plugin_active() ) {
		return $title;
	}
	$custom = get_post_meta( get_queried_object_id(), '_bh_seo_title', true );
	if ( $custom ) {
		return $custom;
	}
	$a = bh_get_area( get_queried_object_id() );
	return $a['headline'] . ' | ' . bh_setting( 'business_name' );
}, 20 );

/** Place entity for an area. */
function bh_schema_area_place( $a ) {
	$county = array( '@type' => 'AdministrativeArea', 'name' => 'Lubbock County, Texas' );
	if ( 'city' === $a['kind'] ) {
		return array( '@type' => 'City', 'name' => $a['place'], 'containedInPlace' => $county );
	}
	return array(
		'@type'            => 'Place',
		'name'             => $a['place'],
		'containedInPlace' => array( '@type' => 'City', 'name' => 'Lubbock, Texas', 'containedInPlace' => $county ),
	);
}

add_filter( 'bh_schema_graph', function ( $graph ) {
	$areas = bh_get_areas();
	if ( ! $areas ) {
		return $graph;
	}
	$ids = bh_schema_ids();
	foreach ( $graph as &$node ) {
		// Organization: Lubbock plus every area we have a page for.
		if ( isset( $node['@id'] ) && $node['@id'] === $ids['org'] ) {
			$node['areaServed'] = array_merge( array( $node['areaServed'] ), array_map( 'bh_schema_area_place', array_values( $areas ) ) );
		}
	}
	unset( $node );

	if ( ! is_singular( 'bh_area' ) ) {
		return $graph;
	}
	$a = bh_get_area( get_queried_object_id() );
	foreach ( $graph as &$node ) {
		if ( isset( $node['@id'] ) && $node['@id'] === $a['permalink'] . '#webpage' ) {
			$node['about']    = bh_schema_area_place( $a );
			$node['mentions'] = array_map( fn( $l ) => array( '@id' => $l['permalink'] . '#restaurant' ), $a['locations'] );
			if ( $a['locations'] ) {
				$node['mainEntity'] = array( '@id' => $a['locations'][0]['permalink'] . '#restaurant' );
			}
		}
	}
	unset( $node );
	if ( $a['faqs'] ) {
		$graph[] = array(
			'@type'      => 'FAQPage',
			'@id'        => $a['permalink'] . '#faq',
			'mainEntity' => array_map(
				fn( $f ) => array(
					'@type'          => 'Question',
					'name'           => $f['question'],
					'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $f['text'] ),
				),
				$a['faqs']
			),
		);
	}
	return $graph;
} );

/* Breadcrumbs: Home › {Area}. */
add_filter( 'bh_breadcrumb_trail', function ( $trail ) {
	if ( is_singular( 'bh_area' ) ) {
		return array(
			array( 'name' => 'Home', 'url' => home_url( '/' ) ),
			array( 'name' => get_the_title(), 'url' => get_permalink() ),
		);
	}
	return $trail;
} );

/* ---------------------------------------------------------------------------
 * Starter pages (created once; edit freely afterwards)
 * ------------------------------------------------------------------------ */

add_action( 'init', function () {
	if ( get_option( 'bh_migr_areas_v1' ) ) {
		return;
	}
	require_once __DIR__ . '/areas-seed.php';
	foreach ( bh_area_seed_data() as $i => $a ) {
		if ( get_page_by_path( $a['slug'], OBJECT, 'bh_area' ) ) {
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'bh_area',
				'post_status'  => 'publish',
				'post_title'   => $a['title'],
				'post_name'    => $a['slug'],
				'post_excerpt' => $a['summary'],
				'post_content' => $a['content'],
				'menu_order'   => $i,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		foreach ( array( 'place', 'kind', 'headline', 'locations', 'distance', 'faqs' ) as $k ) {
			update_post_meta( $id, '_bh_area_' . $k, $a[ $k ] );
		}
		update_post_meta( $id, '_bh_seo_title', $a['seo_title'] );
		update_post_meta( $id, '_bh_seo_desc', $a['seo_desc'] );
	}
	update_option( 'bh_migr_areas_v1', 1, false );
	flush_rewrite_rules( false );
}, 30 );
