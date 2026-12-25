<?php
/**
 * AdRotate stand-in.
 *
 * After an import from AdRotate, and once AdRotate is switched off, theme calls
 * such as adrotate_group( 3 ) and [adrotate group="3"] keep working: they show
 * the spot that group was imported into. Nothing here runs while AdRotate is
 * active, and nothing runs before an import has recorded the group mapping.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stored mapping from the import: [ 'groups' => [ id => term_id ], 'ads' => [ id => post_id ] ].
 *
 * @return array{groups:array<int,int>,ads:array<int,int>}
 */
function sazm_adspots_adrotate_map() {
	$map = get_option( 'sazm_adspots_adrotate_map', array() );
	return array(
		'groups' => isset( $map['groups'] ) ? array_map( 'intval', (array) $map['groups'] ) : array(),
		'ads'    => isset( $map['ads'] ) ? array_map( 'intval', (array) $map['ads'] ) : array(),
	);
}

/**
 * HTML for an AdRotate group ID list such as "3" or "3,4".
 *
 * @param string|int $group_ids Group IDs.
 * @return string
 */
function sazm_adspots_adrotate_group_html( $group_ids ) {
	$map = sazm_adspots_adrotate_map();
	foreach ( array_filter( array_map( 'intval', explode( ',', (string) $group_ids ) ) ) as $gid ) {
		if ( isset( $map['groups'][ $gid ] ) ) {
			$html = sazm_adspots_render( $map['groups'][ $gid ] );
			if ( '' !== $html ) {
				return $html;
			}
		}
	}
	return '';
}

/**
 * HTML for a single AdRotate ad ID.
 *
 * @param int $ad_id AdRotate ad ID.
 * @return string
 */
function sazm_adspots_adrotate_ad_html( $ad_id ) {
	$map = sazm_adspots_adrotate_map();
	$pid = isset( $map['ads'][ (int) $ad_id ] ) ? $map['ads'][ (int) $ad_id ] : 0;
	if ( ! $pid || SAZM_ADSPOTS_AD !== get_post_type( $pid ) || 'publish' !== get_post_status( $pid ) ) {
		return '';
	}
	$ad = sazm_adspots_get_ad( $pid );
	if ( ! (int) $ad['active'] || ! sazm_adspots_in_schedule( $ad ) ) {
		return '';
	}
	$html = sazm_adspots_ad_html( $ad );
	if ( '' === trim( $html ) ) {
		return '';
	}
	return '<div class="sazm-ad-spot sazm-ad-spot--single">' . $html . '</div>';
}

add_action(
	'plugins_loaded',
	static function () {
		// Activation can include AdRotate after plugins_loaded in admin and WP-CLI.
		if ( ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		if ( shortcode_exists( 'adrotate' ) || function_exists( 'adrotate_ad' ) || function_exists( 'adrotate_group' ) || ! get_option( 'sazm_adspots_adrotate_compat', 1 ) ) {
			return;
		}
		$map = sazm_adspots_adrotate_map();
		if ( ! $map['groups'] && ! $map['ads'] ) {
			return;
		}

		require_once SAZM_ADSPOTS_DIR . 'includes/compat-adrotate-functions.php';

		add_shortcode(
			'adrotate',
			static function ( $atts ) {
				$atts = shortcode_atts(
					array(
						'group'  => '',
						'banner' => '',
					),
					$atts,
					'adrotate'
				);
				if ( '' !== $atts['banner'] ) {
					return sazm_adspots_kses( sazm_adspots_adrotate_ad_html( (int) $atts['banner'] ) );
				}
				return sazm_adspots_kses( sazm_adspots_adrotate_group_html( $atts['group'] ) );
			}
		);
	},
	99
);
