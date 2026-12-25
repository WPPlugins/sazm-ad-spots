<?php
/**
 * Capabilities and the Ad Manager role.
 *
 * An Ad Manager can run banners and nothing else: no posts, pages, media library,
 * plugins or settings. Administrators get every capability as well.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/capabilities.php';

/**
 * Add the role and give administrators the caps. Safe to run more than once.
 */
function sazm_adspots_install_roles() {
	$caps = array_fill_keys( sazm_adspots_ad_caps(), true );

	// Raw tags also require WordPress unfiltered_html, absent from this role.
	$caps['sazm_ads_unfiltered'] = true;
	$caps['read']                = true;

	// add_role leaves an existing role and its local restrictions intact.
	add_role( 'sazm_ad_manager', __( 'Ad Manager', 'sazm-ad-spots' ), $caps );

	$admin = get_role( 'administrator' );
	if ( $admin && ! get_option( 'sazm_adspots_roles_v' ) ) {
		foreach ( array_keys( $caps ) as $cap ) {
			$admin->add_cap( $cap );
		}
		$admin->add_cap( 'sazm_ads_manage_spots' );
	}
	update_option( 'sazm_adspots_roles_v', SAZM_ADSPOTS_VERSION, false );
}

/** Respect site-wide script restrictions as well as the banner capability. */
function sazm_adspots_can_manage_code() {
	return current_user_can( 'sazm_ads_unfiltered' )
		&& current_user_can( 'unfiltered_html' )
		&& ( ! defined( 'DISALLOW_UNFILTERED_HTML' ) || ! DISALLOW_UNFILTERED_HTML )
		&& ( ! is_multisite() || is_super_admin() );
}

// Re-run after an update that changes the cap list.
add_action(
	'admin_init',
	static function () {
		if ( get_option( 'sazm_adspots_roles_v' ) !== SAZM_ADSPOTS_VERSION ) {
			sazm_adspots_install_roles();
		}
	}
);

/**
 * True for a user whose only admin job is banners.
 *
 * @param WP_User|null $user User, default current.
 * @return bool
 */
function sazm_adspots_is_ad_only_user( $user = null ) {
	$user = $user ? $user : wp_get_current_user();
	return $user && $user->exists() && user_can( $user, 'edit_sazm_ads' ) && ! user_can( $user, 'edit_posts' );
}

// Land ad managers on the banner list instead of the dashboard.
add_filter(
	'login_redirect',
	static function ( $redirect, $requested, $user ) {
		if ( $user instanceof WP_User && sazm_adspots_is_ad_only_user( $user ) ) {
			return admin_url( 'edit.php?post_type=' . SAZM_ADSPOTS_AD );
		}
		return $redirect;
	},
	10,
	3
);

/**
 * Admin screens an ad manager may open. Other plugins often register pages that
 * need only the basic "read" capability; those are hidden and blocked as well.
 *
 * @return string[] Top-level menu slugs.
 */
function sazm_adspots_ad_only_menus() {
	return (array) apply_filters( 'sazm_adspots_ad_only_menus', array( 'edit.php?post_type=' . SAZM_ADSPOTS_AD, 'profile.php' ) );
}

add_action(
	'admin_menu',
	static function () {
		global $menu;
		if ( ! sazm_adspots_is_ad_only_user() || ! is_array( $menu ) ) {
			return;
		}
		$keep = sazm_adspots_ad_only_menus();
		foreach ( $menu as $item ) {
			if ( isset( $item[2] ) && ! in_array( $item[2], $keep, true ) ) {
				remove_menu_page( $item[2] );
			}
		}
	},
	PHP_INT_MAX
);

add_action(
	'current_screen',
	static function ( $screen ) {
		if ( ! sazm_adspots_is_ad_only_user() || wp_doing_ajax() ) {
			return;
		}
		$allowed = in_array( $screen->id, array( 'edit-' . SAZM_ADSPOTS_AD, SAZM_ADSPOTS_AD, 'profile' ), true );
		if ( ! (bool) apply_filters( 'sazm_adspots_ad_only_screen_allowed', $allowed, $screen ) ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . SAZM_ADSPOTS_AD ) );
			exit;
		}
	}
);

// Keep the toolbar to the essentials for ad managers.
add_action(
	'admin_bar_menu',
	static function ( $bar ) {
		if ( ! sazm_adspots_is_ad_only_user() ) {
			return;
		}
		foreach ( array( 'wp-logo', 'comments', 'new-content', 'updates', 'customize' ) as $node ) {
			$bar->remove_node( $node );
		}
	},
	999
);

// Other plugins' notices (upsells, update nags) are not for ad managers.
add_action(
	'in_admin_header',
	static function () {
		if ( sazm_adspots_is_ad_only_user() ) {
			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}
	},
	PHP_INT_MAX
);
