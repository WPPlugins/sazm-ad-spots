<?php
/**
 * Spot fields: size, where it appears, preview picture, advertising page listing.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

add_action( SAZM_ADSPOTS_SPOT . '_add_form_fields', 'sazm_adspots_spot_add_fields' );
add_action( SAZM_ADSPOTS_SPOT . '_edit_form_fields', 'sazm_adspots_spot_edit_fields' );
add_action( 'created_' . SAZM_ADSPOTS_SPOT, 'sazm_adspots_spot_save' );
add_action( 'edited_' . SAZM_ADSPOTS_SPOT, 'sazm_adspots_spot_save' );

add_action(
	'admin_enqueue_scripts',
	static function () {
		$screen = get_current_screen();
		if ( $screen && 'edit-' . SAZM_ADSPOTS_SPOT === $screen->id ) {
			wp_enqueue_media();
		}
	}
);

/**
 * Field markup shared by both forms.
 *
 * @param array $spot Spot settings.
 * @return array<string,string> label => input HTML.
 */
function sazm_adspots_spot_inputs( array $spot ) {
	$preview = $spot['preview_id'] ? wp_get_attachment_image( $spot['preview_id'], 'thumbnail' ) : '';
	return array(
		__( 'Size (px)', 'sazm-ad-spots' )                 => '<input type="number" min="0" name="sazm_spot[width]" value="' . esc_attr( $spot['width'] ? (string) $spot['width'] : '' ) . '" style="width:6em"> × <input type="number" min="0" name="sazm_spot[height]" value="' . esc_attr( $spot['height'] ? (string) $spot['height'] : '' ) . '" style="width:6em">',
		__( 'Where it appears', 'sazm-ad-spots' )          => '<input type="text" class="regular-text" name="sazm_spot[location]" value="' . esc_attr( $spot['location'] ) . '" placeholder="' . esc_attr__( 'e.g. Game pages, below the player', 'sazm-ad-spots' ) . '">',
		__( 'Preview picture', 'sazm-ad-spots' )           => '<span class="sazm-spot-preview">' . $preview . '</span><input type="hidden" name="sazm_spot[preview_id]" value="' . esc_attr( (string) $spot['preview_id'] ) . '"> <button type="button" class="button sazm-pick-preview">' . esc_html__( 'Choose picture', 'sazm-ad-spots' ) . '</button> <button type="button" class="button-link sazm-clear-preview">' . esc_html__( 'Remove', 'sazm-ad-spots' ) . '</button>',
		__( 'Advertising page', 'sazm-ad-spots' )          => '<label><input type="checkbox" name="sazm_spot[rate_card]" value="1" ' . checked( $spot['rate_card'], 1, false ) . '> ' . esc_html__( 'List this spot in [sazm_ad_rate_card]', 'sazm-ad-spots' ) . '</label>',
		__( 'Order on advertising page', 'sazm-ad-spots' ) => '<input type="number" name="sazm_spot[order]" value="' . esc_attr( (string) $spot['order'] ) . '" style="width:6em">',
	);
}

/**
 * Empty settings for the add form.
 *
 * @return array
 */
function sazm_adspots_spot_blank() {
	return array(
		'width'      => 0,
		'height'     => 0,
		'location'   => '',
		'preview_id' => 0,
		'rate_card'  => 0,
		'order'      => 0,
	);
}

/** Add form. */
function sazm_adspots_spot_add_fields() {
	wp_nonce_field( 'sazm_spot_save', 'sazm_spot_nonce' );
	foreach ( sazm_adspots_spot_inputs( sazm_adspots_spot_blank() ) as $label => $input ) {
		echo '<div class="form-field"><label>' . esc_html( $label ) . '</label>' . $input . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}
	echo '<p class="description">' . esc_html__( 'Show a spot in a theme with [sazm_ad_spot spot="slug"], the "Ad Spot (SazM)" widget, or do_action( \'sazm_ad_spot\', \'slug\' ).', 'sazm-ad-spots' ) . '</p>';
}

/**
 * Edit form.
 *
 * @param WP_Term $term Spot.
 */
function sazm_adspots_spot_edit_fields( $term ) {
	wp_nonce_field( 'sazm_spot_save', 'sazm_spot_nonce' );
	foreach ( sazm_adspots_spot_inputs( sazm_adspots_get_spot( $term ) ) as $label => $input ) {
		echo '<tr class="form-field"><th scope="row">' . esc_html( $label ) . '</th><td>' . $input . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
	}
	echo '<tr><th scope="row">' . esc_html__( 'Use in a theme', 'sazm-ad-spots' ) . '</th><td><code>[sazm_ad_spot spot="' . esc_html( $term->slug ) . '"]</code></td></tr>';
}

/**
 * Save spot fields.
 *
 * @param int $term_id Spot ID.
 */
function sazm_adspots_spot_save( $term_id ) {
	if ( ! isset( $_POST['sazm_spot_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sazm_spot_nonce'] ) ), 'sazm_spot_save' ) ) {
		return;
	}
	if ( ! current_user_can( 'sazm_ads_manage_spots' ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per field.
	$in = isset( $_POST['sazm_spot'] ) && is_array( $_POST['sazm_spot'] ) ? wp_unslash( $_POST['sazm_spot'] ) : array();
	update_term_meta( $term_id, '_sazm_spot_width', isset( $in['width'] ) ? absint( $in['width'] ) : 0 );
	update_term_meta( $term_id, '_sazm_spot_height', isset( $in['height'] ) ? absint( $in['height'] ) : 0 );
	update_term_meta( $term_id, '_sazm_spot_location', isset( $in['location'] ) ? sanitize_text_field( $in['location'] ) : '' );
	update_term_meta( $term_id, '_sazm_spot_preview_id', isset( $in['preview_id'] ) ? absint( $in['preview_id'] ) : 0 );
	update_term_meta( $term_id, '_sazm_spot_rate_card', empty( $in['rate_card'] ) ? 0 : 1 );
	update_term_meta( $term_id, '_sazm_spot_order', isset( $in['order'] ) ? (int) $in['order'] : 0 );
	sazm_adspots_flush_cache();
}

add_filter(
	'manage_edit-' . SAZM_ADSPOTS_SPOT . '_columns',
	static function ( $cols ) {
		// Build the set explicitly so columns other plugins add to every taxonomy stay off this screen.
		$new = array();
		foreach ( array( 'cb', 'name' ) as $key ) { // Slug shows in the shortcode.
			if ( isset( $cols[ $key ] ) ) {
				$new[ $key ] = $cols[ $key ];
			}
		}
		$new['sazm_size']     = __( 'Size', 'sazm-ad-spots' );
		$new['sazm_location'] = __( 'Where it appears', 'sazm-ad-spots' );
		$new['sazm_code']     = __( 'Shortcode', 'sazm-ad-spots' );
		$new['posts']         = __( 'Banners', 'sazm-ad-spots' );
		return $new;
	},
	PHP_INT_MAX
);

add_filter(
	'manage_' . SAZM_ADSPOTS_SPOT . '_custom_column',
	static function ( $out, $col, $term_id ) {
		$term = get_term( $term_id, SAZM_ADSPOTS_SPOT );
		if ( ! $term instanceof WP_Term ) {
			return $out;
		}
		$spot = sazm_adspots_get_spot( $term );
		switch ( $col ) {
			case 'sazm_size':
				return $spot['width'] && $spot['height'] ? esc_html( $spot['width'] . '×' . $spot['height'] ) : '&ndash;';
			case 'sazm_location':
				return esc_html( $spot['location'] );
			case 'sazm_code':
				return '<code>[sazm_ad_spot spot="' . esc_html( $term->slug ) . '"]</code>';
		}
		return $out;
	},
	10,
	3
);
