<?php
/**
 * Shared banner capability list for installation and uninstall.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

/**
 * Capabilities for running banners (the post type's own caps).
 *
 * @return string[]
 */
function sazm_adspots_ad_caps() {
	return array(
		'edit_sazm_ad',
		'read_sazm_ad',
		'delete_sazm_ad',
		'edit_sazm_ads',
		'edit_others_sazm_ads',
		'publish_sazm_ads',
		'read_private_sazm_ads',
		'delete_sazm_ads',
		'delete_private_sazm_ads',
		'delete_published_sazm_ads',
		'delete_others_sazm_ads',
		'edit_private_sazm_ads',
		'edit_published_sazm_ads',
		'create_sazm_ads',
	);
}
