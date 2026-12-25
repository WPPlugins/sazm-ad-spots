<?php
/**
 * Post type, taxonomy and data helpers.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'sazm_adspots_register_types' );

/**
 * Register the ad post type and the spot taxonomy.
 */
function sazm_adspots_register_types() {
	register_post_type(
		SAZM_ADSPOTS_AD,
		array(
			'labels'          => array(
				'name'               => __( 'Ad Spots', 'sazm-ad-spots' ),
				'singular_name'      => __( 'Banner', 'sazm-ad-spots' ),
				'menu_name'          => __( 'Ad Spots', 'sazm-ad-spots' ),
				'all_items'          => __( 'All banners', 'sazm-ad-spots' ),
				'add_new'            => __( 'Add banner', 'sazm-ad-spots' ),
				'add_new_item'       => __( 'Add banner', 'sazm-ad-spots' ),
				'edit_item'          => __( 'Edit banner', 'sazm-ad-spots' ),
				'new_item'           => __( 'New banner', 'sazm-ad-spots' ),
				'search_items'       => __( 'Search banners', 'sazm-ad-spots' ),
				'not_found'          => __( 'No banners yet.', 'sazm-ad-spots' ),
				'not_found_in_trash' => __( 'No banners in the trash.', 'sazm-ad-spots' ),
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'show_in_rest'    => false,
			'menu_position'   => 58,
			'menu_icon'       => 'dashicons-megaphone',
			'supports'        => array( 'title' ),
			'capability_type' => array( 'sazm_ad', 'sazm_ads' ),
			'map_meta_cap'    => true,
			'rewrite'         => false,
			'query_var'       => false,
		)
	);

	register_taxonomy(
		SAZM_ADSPOTS_SPOT,
		SAZM_ADSPOTS_AD,
		array(
			'labels'            => array(
				'name'          => __( 'Spots', 'sazm-ad-spots' ),
				'singular_name' => __( 'Spot', 'sazm-ad-spots' ),
				'menu_name'     => __( 'Spots', 'sazm-ad-spots' ),
				'all_items'     => __( 'All spots', 'sazm-ad-spots' ),
				'edit_item'     => __( 'Edit spot', 'sazm-ad-spots' ),
				'add_new_item'  => __( 'Add spot', 'sazm-ad-spots' ),
				'search_items'  => __( 'Search spots', 'sazm-ad-spots' ),
				'not_found'     => __( 'No spots yet.', 'sazm-ad-spots' ),
			),
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => false,
			'show_admin_column' => true,
			'hierarchical'      => false,
			'meta_box_cb'       => false,
			'rewrite'           => false,
			'query_var'         => false,
			'capabilities'      => array(
				'manage_terms' => 'sazm_ads_manage_spots',
				'edit_terms'   => 'sazm_ads_manage_spots',
				'delete_terms' => 'sazm_ads_manage_spots',
				// Core accepts new term names. Managers use the existing-ID picker instead.
				'assign_terms' => 'sazm_ads_manage_spots',
			),
		)
	);
}

/**
 * Banner types.
 *
 * @return array<string,string>
 */
function sazm_adspots_types() {
	return array(
		'image' => __( 'Image with link', 'sazm-ad-spots' ),
		'code'  => __( 'HTML banner (images and links)', 'sazm-ad-spots' ),
		'text'  => __( 'Text link', 'sazm-ad-spots' ),
		'link'  => __( 'Destination only (for popunders)', 'sazm-ad-spots' ),
	);
}

/**
 * Field defaults for a banner.
 *
 * @return array<string,mixed>
 */
function sazm_adspots_ad_defaults() {
	return array(
		'type'      => 'image',
		'active'    => 1,
		'paid'      => 0,
		'weight'    => 5,
		'url'       => '',
		'new_tab'   => 1,
		'rel'       => 'nofollow sponsored',
		'image_id'  => 0,
		'image_url' => '',
		'width'     => 0,
		'height'    => 0,
		'alt'       => '',
		'code'      => '',
		'text'      => '',
		'start'     => '',
		'end'       => '',
		'note'      => '',
	);
}

/**
 * Read one banner's fields.
 *
 * @param int $post_id Banner ID.
 * @return array<string,mixed>
 */
function sazm_adspots_get_ad( $post_id ) {
	$ad = array();
	foreach ( sazm_adspots_ad_defaults() as $key => $default ) {
		$value      = get_post_meta( $post_id, '_sazm_ad_' . $key, true );
		$ad[ $key ] = ( '' === $value && ! in_array( $key, array( 'code', 'text', 'url', 'image_url', 'alt', 'start', 'end', 'note' ), true ) ) ? $default : $value;
	}
	$ad['id']     = (int) $post_id;
	$ad['title']  = get_the_title( $post_id );
	$ad['weight'] = max( 1, min( 100, (int) $ad['weight'] ) );
	return $ad;
}

/**
 * Spot settings, from term meta.
 *
 * @param WP_Term $term Spot.
 * @return array<string,mixed>
 */
function sazm_adspots_get_spot( $term ) {
	return array(
		'id'          => (int) $term->term_id,
		'slug'        => $term->slug,
		'name'        => $term->name,
		'description' => $term->description,
		'width'       => (int) get_term_meta( $term->term_id, '_sazm_spot_width', true ),
		'height'      => (int) get_term_meta( $term->term_id, '_sazm_spot_height', true ),
		'location'    => (string) get_term_meta( $term->term_id, '_sazm_spot_location', true ),
		'preview_id'  => (int) get_term_meta( $term->term_id, '_sazm_spot_preview_id', true ),
		'rate_card'   => (int) get_term_meta( $term->term_id, '_sazm_spot_rate_card', true ),
		'order'       => (int) get_term_meta( $term->term_id, '_sazm_spot_order', true ),
	);
}

/**
 * Find a spot by slug, ID or WP_Term.
 *
 * @param string|int|WP_Term $spot Spot reference.
 * @return WP_Term|null
 */
function sazm_adspots_find_spot( $spot ) {
	if ( $spot instanceof WP_Term ) {
		return $spot;
	}
	$term = is_numeric( $spot )
		? get_term( (int) $spot, SAZM_ADSPOTS_SPOT )
		: get_term_by( 'slug', sanitize_title( (string) $spot ), SAZM_ADSPOTS_SPOT );
	return ( $term instanceof WP_Term ) ? $term : null;
}

/**
 * Banners that may show in a spot right now: active, inside their dates.
 *
 * Cached per request and in the object cache; the cache is cleared whenever a
 * banner or spot changes.
 *
 * @param WP_Term $term Spot.
 * @return array<int,array<string,mixed>>
 */
function sazm_adspots_live_ads( WP_Term $term ) {
	$key   = 'live_' . $term->term_id . '_' . md5( wp_cache_get_last_changed( 'sazm_adspots' ) );
	$found = false;
	$ads   = wp_cache_get( $key, 'sazm_adspots', false, $found );
	if ( ! $found ) {
		$ids = get_posts(
			array(
				'post_type'        => SAZM_ADSPOTS_AD,
				'post_status'      => 'publish',
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'no_found_rows'    => true,
				'suppress_filters' => false,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => SAZM_ADSPOTS_SPOT,
						'field'    => 'term_id',
						'terms'    => $term->term_id,
					),
				),
			)
		);
		$ads = array();
		foreach ( $ids as $id ) {
			$ad = sazm_adspots_get_ad( $id );
			if ( (int) $ad['active'] ) {
				$ads[] = $ad;
			}
		}
		wp_cache_set( $key, $ads, 'sazm_adspots', HOUR_IN_SECONDS );
	}

	// Dates are checked on every call so a cached list never outlives a schedule.
	return array_values( array_filter( $ads, 'sazm_adspots_in_schedule' ) );
}

/** Banner dates are inclusive, in the site's timezone. */
function sazm_adspots_in_schedule( $ad ) {
	$now = current_time( 'Y-m-d' );
	return ( '' === $ad['start'] || $ad['start'] <= $now )
		&& ( '' === $ad['end'] || $ad['end'] >= $now );
}

/** Invalidate the object cache without writing an option on every save. */
function sazm_adspots_flush_cache() {
	wp_cache_delete( 'last_changed', 'sazm_adspots' );
}

add_action(
	'clean_post_cache',
	static function ( $id, $post ) {
		if ( SAZM_ADSPOTS_AD === $post->post_type ) {
			sazm_adspots_flush_cache();
		}
	},
	10,
	2
);

foreach ( array( 'added', 'updated', 'deleted' ) as $sazm_event ) {
	add_action(
		$sazm_event . '_post_meta',
		static function ( $meta_id, $post_id, $key ) {
			if ( 0 === strpos( $key, '_sazm_ad_' ) ) {
				sazm_adspots_flush_cache();
			}
		},
		10,
		3
	);
}

foreach ( array( 'added_term_relationship', 'deleted_term_relationships' ) as $sazm_event ) {
	add_action(
		$sazm_event,
		static function ( $id, $terms, $taxonomy ) {
			if ( SAZM_ADSPOTS_SPOT === $taxonomy ) {
				sazm_adspots_flush_cache();
			}
		},
		10,
		3
	);
}
unset( $sazm_event );

/**
 * Tags and attributes allowed in an HTML banner and in spot output.
 * Post HTML only. Never scripts, styles, forms or embedded frames, so a banner
 * cannot load code from another site.
 *
 * @return array<string,array<string,bool>>
 */
function sazm_adspots_allowed_html() {
	$tags = wp_kses_allowed_html( 'post' );
	unset( $tags['script'], $tags['style'], $tags['form'], $tags['input'], $tags['button'], $tags['textarea'], $tags['select'] );
	$tags['template'] = array( 'data-w' => true );
	$tags['div']      = array_merge(
		isset( $tags['div'] ) ? $tags['div'] : array(),
		array(
			'class'            => true,
			'style'            => true,
			'data-sazm-rotate' => true,
		)
	);
	/**
	 * Filter the tags allowed in banners. Scripts and embedded frames are removed
	 * whatever this returns.
	 *
	 * @param array $tags Allowed tags.
	 */
	$tags = (array) apply_filters( 'sazm_adspots_allowed_html', $tags );
	unset( $tags['script'], $tags['style'], $tags['iframe'], $tags['frame'], $tags['object'], $tags['embed'] );
	return $tags;
}

/**
 * Sanitise banner or spot HTML: scripts, frames, event handlers and unsafe URLs are removed.
 *
 * @param string $html HTML.
 * @return string
 */
function sazm_adspots_kses( $html ) {
	return wp_kses( (string) $html, sazm_adspots_allowed_html() );
}
