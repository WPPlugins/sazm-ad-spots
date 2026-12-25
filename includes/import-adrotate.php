<?php
/**
 * Import from AdRotate: groups become spots, active ads become banners.
 *
 * Read-only towards AdRotate (its tables are never changed). Safe to run again:
 * groups and ads already imported are matched by their AdRotate ID and skipped.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function () {
		if ( ! sazm_adspots_can_manage_code() ) {
			return;
		}
		add_submenu_page(
			'edit.php?post_type=' . SAZM_ADSPOTS_AD,
			__( 'Import from AdRotate', 'sazm-ad-spots' ),
			__( 'Import', 'sazm-ad-spots' ),
			'manage_options',
			'sazm-adspots-import',
			'sazm_adspots_import_page'
		);
	}
);

/**
 * Do the AdRotate tables exist?
 *
 * @return bool
 */
function sazm_adspots_adrotate_present() {
	global $wpdb;
	foreach ( array( 'adrotate', 'adrotate_groups', 'adrotate_linkmeta' ) as $suffix ) {
		$table = $wpdb->prefix . $suffix;
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return false;
		}
	}
	return true;
}

/**
 * Active ads per group, from AdRotate.
 *
 * @return array{groups:array<int,object>,links:array<int,int[]>,ads:array<int,object>}
 */
function sazm_adspots_adrotate_read() {
	global $wpdb;
	$p = $wpdb->prefix;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery -- read the source tables only during import and preview.
	$groups = $wpdb->get_results( $wpdb->prepare( 'SELECT id, name, adwidth, adheight FROM %i ORDER BY id', $p . 'adrotate_groups' ), OBJECT_K );
	$ads    = $wpdb->get_results( $wpdb->prepare( 'SELECT id, title, bannercode, image, weight FROM %i WHERE type = %s ORDER BY id', $p . 'adrotate', 'active' ), OBJECT_K );
	$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT DISTINCT ad, `group` FROM %i WHERE `group` > 0 AND user = 0', $p . 'adrotate_linkmeta' ) );
	// phpcs:enable
	$links = array();
	foreach ( $rows as $row ) {
		if ( isset( $ads[ $row->ad ], $groups[ $row->group ] ) ) {
			$links[ (int) $row->group ][] = (int) $row->ad;
		}
	}
	return array(
		'groups' => $groups,
		'links'  => $links,
		'ads'    => $ads,
	);
}

/**
 * Turn one AdRotate ad into banner fields.
 *
 * @param object $row AdRotate row.
 * @return array<string,mixed>
 */
function sazm_adspots_adrotate_convert( $row ) {
	$code  = (string) $row->bannercode;
	if ( false === strpos( $code, '<' ) ) {
		$code = html_entity_decode( $code, ENT_QUOTES, 'UTF-8' );
	}
	// AdRotate saves its code slashed (it runs stripslashes on output).
	if ( false !== strpos( $code, '\\"' ) || false !== strpos( $code, "\\'" ) ) {
		$code = stripslashes( $code );
	}
	$image = trim( (string) $row->image );
	if ( '' !== $image ) {
		$code = str_replace( array( '%asset%', '%image%' ), $image, $code );
	}

	$ad = array(
		'type'   => 'code',
		'code'   => trim( sazm_adspots_kses( $code ) ),
		'weight' => max( 1, min( 100, (int) $row->weight ) ),
	);

	// A plain linked image becomes an editable image banner; anything else stays as code.
	if ( preg_match( '#^\s*<a\s([^>]*)>\s*<img\s([^>]*)/?>\s*</a>\s*$#is', $code, $m ) ) {
		$a   = sazm_adspots_attrs( $m[1] );
		$img = sazm_adspots_attrs( $m[2] );
		// Extra attributes (for example srcset or tracking hooks) require the original tag.
		if ( ! empty( $a['href'] ) && ! empty( $img['src'] )
			&& ! array_diff( array_keys( $a ), array( 'href', 'target', 'rel' ) )
			&& ! array_diff( array_keys( $img ), array( 'src', 'width', 'height', 'alt', 'rel' ) )
			&& ( ! isset( $a['target'] ) || in_array( $a['target'], array( '_self', '_blank' ), true ) )
			&& preg_match( '#^https?://#i', $img['src'] ) ) {
			$image = $img['src'];
			$ad = array(
				'type'      => 'image',
				'url'       => $a['href'],
				'new_tab'   => ( isset( $a['target'] ) && '_blank' === $a['target'] ) ? 1 : 0,
				'rel'       => isset( $a['rel'] ) ? $a['rel'] : ( isset( $img['rel'] ) ? $img['rel'] : '' ), // rel on the <img> belongs on the link.
				'image_url' => $image,
				'image_id'  => attachment_url_to_postid( $image ),
				'width'     => isset( $img['width'] ) ? absint( $img['width'] ) : 0,
				'height'    => isset( $img['height'] ) ? absint( $img['height'] ) : 0,
				'alt'       => isset( $img['alt'] ) ? $img['alt'] : '',
				'weight'    => $ad['weight'],
			);
		}
	}
	return $ad;
}

/**
 * Parse HTML attributes.
 *
 * @param string $str Attribute string.
 * @return array<string,string>
 */
function sazm_adspots_attrs( $str ) {
	$out = array();
	$pattern = '/^\s*([a-zA-Z_:-]+)\s*=\s*("([^"]*)"|\'([^\']*)\')/';
	while ( preg_match( $pattern, $str, $m ) ) {
		$value = isset( $m[4] ) ? $m[4] : $m[3];
		$out[ strtolower( $m[1] ) ] = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
		$str = substr( $str, strlen( $m[0] ) );
	}
	if ( '' !== trim( $str ) && '/' !== trim( $str ) ) {
		return array();
	}
	return $out;
}

/**
 * Run the import.
 *
 * @return array{spots:int,ads:int,skipped:int}
 */
function sazm_adspots_adrotate_import() {
	if ( ! current_user_can( 'manage_options' ) || ! sazm_adspots_can_manage_code() ) {
		wp_die( esc_html__( 'You cannot import ad code.', 'sazm-ad-spots' ), '', array( 'response' => 403 ) );
	}
	$data   = sazm_adspots_adrotate_read();
	$map    = sazm_adspots_adrotate_map();
	$original_ads = $map['ads'];
	$report = array(
		'spots'   => 0,
		'ads'     => 0,
		'skipped' => 0,
	);

	foreach ( $data['links'] as $gid => $ad_ids ) {
		$group = $data['groups'][ $gid ];

		$existing_group = isset( $map['groups'][ $gid ] ) && get_term( $map['groups'][ $gid ], SAZM_ADSPOTS_SPOT ) instanceof WP_Term;
		// Spot: reuse the one made from this group before, else create it.
		$term_id = $existing_group ? $map['groups'][ $gid ] : 0;
		if ( ! $term_id ) {
			$name = trim( str_replace( '_', ' ', (string) $group->name ) );
			$name = '' !== $name ? $name : sprintf( 'AdRotate group %d', $gid );
			$base_name = $name;
			$suffix    = 0;
			do {
				if ( $suffix > 0 ) {
					$name = $base_name . sprintf( ' (AdRotate %d%s)', $gid, $suffix > 1 ? ' ' . $suffix : '' );
				}
				++$suffix;
		} while ( term_exists( $name, SAZM_ADSPOTS_SPOT ) );
			$made = wp_insert_term( $name, SAZM_ADSPOTS_SPOT );
			if ( is_wp_error( $made ) ) {
				$report['skipped'] += count( $ad_ids );
				continue;
			}
			$term_id = (int) $made['term_id'];
			++$report['spots'];
			update_term_meta( $term_id, '_sazm_spot_width', absint( $group->adwidth ) );
			update_term_meta( $term_id, '_sazm_spot_height', absint( $group->adheight ) );
			$map['groups'][ $gid ] = $term_id;
		}

		foreach ( $ad_ids as $aid ) {
			$post_id = isset( $map['ads'][ $aid ] ) && SAZM_ADSPOTS_AD === get_post_type( $map['ads'][ $aid ] ) ? $map['ads'][ $aid ] : 0;
			// Keep manual removals on repeat runs, but link new groups and new banners.
			if ( $existing_group && $post_id && isset( $original_ads[ $aid ] ) && $original_ads[ $aid ] === $post_id ) {
				continue;
			}
			if ( ! $post_id ) {
				$row     = $data['ads'][ $aid ];
				$post_id = wp_insert_post(
					array(
						'post_type'   => SAZM_ADSPOTS_AD,
						'post_status' => 'publish',
						/* translators: %d: AdRotate ad ID. */
						'post_title'  => '' !== trim( (string) $row->title ) ? (string) $row->title : sprintf( __( 'AdRotate ad %d', 'sazm-ad-spots' ), $aid ),
					),
					true
				);
				if ( is_wp_error( $post_id ) ) {
					++$report['skipped'];
					continue;
				}
				$fields = array_merge( sazm_adspots_ad_defaults(), sazm_adspots_adrotate_convert( $row ) );
				foreach ( $fields as $key => $value ) {
					update_post_meta( $post_id, '_sazm_ad_' . $key, wp_slash( $value ) );
				}
				update_post_meta( $post_id, '_sazm_ad_note', sprintf( 'Imported from AdRotate ad %d', $aid ) );
				$map['ads'][ $aid ] = (int) $post_id;
				++$report['ads'];
			}
			wp_set_object_terms( $post_id, array( (int) $term_id ), SAZM_ADSPOTS_SPOT, true );
		}
	}

	update_option( 'sazm_adspots_adrotate_map', $map, false );
	sazm_adspots_flush_cache();
	return $report;
}

/**
 * Tools screen.
 */
function sazm_adspots_import_page() {
	if ( ! current_user_can( 'manage_options' ) || ! sazm_adspots_can_manage_code() ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Import from AdRotate', 'sazm-ad-spots' ) . '</h1>';

	if ( ! sazm_adspots_adrotate_present() ) {
		echo '<p>' . esc_html__( 'No AdRotate data found on this site.', 'sazm-ad-spots' ) . '</p></div>';
		return;
	}

	if ( isset( $_POST['submit'] ) ) {
		check_admin_referer( 'sazm_import', 'sazm_import_nonce' );
		$r = sazm_adspots_adrotate_import();
		echo '<div class="notice notice-success"><p>' . esc_html(
			sprintf(
				/* translators: 1: spots, 2: banners, 3: skipped. */
				__( 'Done: %1$d spots and %2$d banners created, %3$d skipped. Run it again any time; nothing is imported twice.', 'sazm-ad-spots' ),
				$r['spots'],
				$r['ads'],
				$r['skipped']
			)
		) . '</p></div>';
	}

	$data = sazm_adspots_adrotate_read();
	$map  = sazm_adspots_adrotate_map();
	echo '<p>' . esc_html__( 'Each AdRotate group that has active ads becomes a spot, and each active ad in those groups becomes a banner. AdRotate itself is not changed.', 'sazm-ad-spots' ) . '</p>';
	echo '<table class="widefat striped" style="max-width:780px"><thead><tr><th>' . esc_html__( 'AdRotate group', 'sazm-ad-spots' ) . '</th><th>' . esc_html__( 'Size', 'sazm-ad-spots' ) . '</th><th>' . esc_html__( 'Active ads', 'sazm-ad-spots' ) . '</th><th>' . esc_html__( 'Status', 'sazm-ad-spots' ) . '</th></tr></thead><tbody>';
	foreach ( $data['groups'] as $gid => $group ) {
		$count = isset( $data['links'][ $gid ] ) ? count( $data['links'][ $gid ] ) : 0;
		$done  = isset( $map['groups'][ $gid ] ) ? __( 'Imported', 'sazm-ad-spots' ) : ( $count ? __( 'Ready', 'sazm-ad-spots' ) : __( 'Nothing to import', 'sazm-ad-spots' ) );
		printf(
			'<tr><td>%1$s <span class="description">(#%2$d)</span></td><td>%3$s</td><td>%4$d</td><td>%5$s</td></tr>',
			esc_html( '' !== $group->name ? $group->name : '–' ),
			(int) $gid,
			esc_html( $group->adwidth . '×' . $group->adheight ),
			(int) $count,
			esc_html( $done )
		);
	}
	echo '</tbody></table>';
	echo '<form method="post" style="margin-top:1em">';
	wp_nonce_field( 'sazm_import', 'sazm_import_nonce' );
	submit_button( __( 'Import', 'sazm-ad-spots' ), 'primary', 'submit', false );
	echo '</form>';
	echo '<p class="description" style="max-width:780px">' . esc_html__( 'After importing, switch AdRotate off. Theme calls to adrotate_group() and adrotate_ad(), and [adrotate] shortcodes, then show the matching spot or banner from here. Replace AdRotate widgets with the "Ad Spot (SazM)" widget.', 'sazm-ad-spots' ) . '</p>';
	echo '</div>';
}
