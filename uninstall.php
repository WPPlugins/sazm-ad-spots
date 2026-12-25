<?php
/**
 * Remove all plugin data when the plugin is deleted from the Plugins screen.
 *
 * @package SazM_Ad_Spots
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The plugin is not loaded during uninstall, so register the types to query them.
register_post_type( 'sazm_ad' );
register_taxonomy( 'sazm_ad_spot', 'sazm_ad' );

$sazm_ids = get_posts(
	array(
		'post_type'      => 'sazm_ad',
		'post_status'    => get_post_stati(),
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $sazm_ids as $sazm_id ) {
	wp_delete_post( $sazm_id, true );
}

$sazm_terms = get_terms(
	array(
		'taxonomy'   => 'sazm_ad_spot',
		'hide_empty' => false,
		'fields'     => 'ids',
	)
);
if ( is_array( $sazm_terms ) ) {
	foreach ( $sazm_terms as $sazm_term ) {
		wp_delete_term( $sazm_term, 'sazm_ad_spot' );
	}
}

remove_role( 'sazm_ad_manager' );
$sazm_admin = get_role( 'administrator' );
if ( $sazm_admin ) {
	require_once __DIR__ . '/includes/capabilities.php';
	$sazm_caps = array_merge( sazm_adspots_ad_caps(), array( 'sazm_ads_unfiltered', 'sazm_ads_manage_spots' ) );
	foreach ( $sazm_caps as $sazm_cap ) {
		$sazm_admin->remove_cap( $sazm_cap );
	}
}

foreach ( array( 'sazm_adspots_cache_v', 'sazm_adspots_roles_v', 'sazm_adspots_adrotate_map', 'sazm_adspots_adrotate_compat' ) as $sazm_opt ) {
	delete_option( $sazm_opt );
}
