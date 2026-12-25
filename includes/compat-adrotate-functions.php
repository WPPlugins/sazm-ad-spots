<?php
/**
 * Global AdRotate function names, loaded only while AdRotate is inactive and an
 * import mapping exists (see compat-adrotate.php).
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'adrotate_group' ) ) {
	/**
	 * Same signature as AdRotate's: returns the HTML of the mapped spot.
	 *
	 * @param string|int $group_ids Group IDs.
	 * @return string
	 */
	function adrotate_group( $group_ids, ...$unused ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- deliberate stand-in for AdRotate's API.
		return sazm_adspots_kses( sazm_adspots_adrotate_group_html( $group_ids ) );
	}
}

if ( ! function_exists( 'adrotate_ad' ) ) {
	/**
	 * Same signature as AdRotate's: returns the HTML of the mapped banner.
	 *
	 * @param int $banner_id AdRotate ad ID.
	 * @return string
	 */
	function adrotate_ad( $banner_id, ...$unused ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- deliberate stand-in for AdRotate's API.
		return sazm_adspots_kses( sazm_adspots_adrotate_ad_html( (int) $banner_id ) );
	}
}
