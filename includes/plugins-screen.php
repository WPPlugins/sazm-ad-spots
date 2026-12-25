<?php
/**
 * Plugins screen: shortcut links, a support link and a light accent on our row.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'plugin_action_links_' . plugin_basename( SAZM_ADSPOTS_FILE ),
	static function ( $links ) {
		if ( ! current_user_can( 'edit_sazm_ads' ) ) {
			return $links;
		}
		$ours = array(
			'sazm_banners' => '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . SAZM_ADSPOTS_AD ) ) . '" style="font-weight:600">' . esc_html__( 'Manage banners', 'sazm-ad-spots' ) . '</a>',
			'sazm_spots'   => '<a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . SAZM_ADSPOTS_SPOT . '&post_type=' . SAZM_ADSPOTS_AD ) ) . '">' . esc_html__( 'Spots', 'sazm-ad-spots' ) . '</a>',
		);
		return array_merge( $ours, $links );
	}
);

add_filter(
	'plugin_row_meta',
	static function ( $meta, $file ) {
		if ( plugin_basename( SAZM_ADSPOTS_FILE ) === $file ) {
			$meta[] = '<a href="https://sazm.in/contact" target="_blank" rel="noopener">' . esc_html__( 'Support', 'sazm-ad-spots' ) . '</a>';
		}
		return $meta;
	},
	10,
	2
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'plugins.php' !== $hook ) {
			return;
		}
		$row = '.plugins tr[data-slug="' . sanitize_html_class( dirname( plugin_basename( SAZM_ADSPOTS_FILE ) ) ) . '"]';
		wp_register_style( 'sazm-adspots-plugins-screen', false, array( 'dashicons' ), SAZM_ADSPOTS_VERSION );
		wp_enqueue_style( 'sazm-adspots-plugins-screen' );
		wp_add_inline_style(
			'sazm-adspots-plugins-screen',
			$row . ' th,' . $row . ' td,' . $row . '.active th,' . $row . '.active td{background-color:#f3f0ff}'
			. $row . ' .check-column,' . $row . '.active .check-column{border-left:4px solid #6c4cf1}'
			. $row . ' .plugin-title > strong::before{content:"\\f488";font-family:dashicons;color:#6c4cf1;margin-right:6px;vertical-align:-2px}'
		);
	}
);
