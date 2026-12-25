<?php
/**
 * Banner edit screen and banner list.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

add_action( 'add_meta_boxes_' . SAZM_ADSPOTS_AD, 'sazm_adspots_meta_boxes' );
add_action( 'save_post_' . SAZM_ADSPOTS_AD, 'sazm_adspots_save_ad', 5, 2 );
add_action( 'admin_enqueue_scripts', 'sazm_adspots_admin_assets' );
add_action(
	'post_edit_form_tag',
	static function ( $post ) {
		if ( $post instanceof WP_Post && SAZM_ADSPOTS_AD === $post->post_type ) {
			echo ' enctype="multipart/form-data"';
		}
	}
);

/**
 * Register the boxes.
 */
function sazm_adspots_meta_boxes() {
	add_meta_box( 'sazm_ad_main', __( 'Banner', 'sazm-ad-spots' ), 'sazm_adspots_box_main', SAZM_ADSPOTS_AD, 'normal', 'high' );
	add_meta_box( 'sazm_ad_spots', __( 'Spots', 'sazm-ad-spots' ), 'sazm_adspots_box_spots', SAZM_ADSPOTS_AD, 'side', 'high' );
	add_meta_box( 'sazm_ad_settings', __( 'Settings', 'sazm-ad-spots' ), 'sazm_adspots_box_settings', SAZM_ADSPOTS_AD, 'side', 'default' );
}

/**
 * Styles and the small field-toggling script, on our screens only.
 *
 * @param string $hook Admin page.
 */
function sazm_adspots_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || ( SAZM_ADSPOTS_AD !== $screen->post_type && 'edit-' . SAZM_ADSPOTS_SPOT !== $screen->id ) ) {
		return;
	}
	wp_enqueue_style( 'sazm-adspots-admin', SAZM_ADSPOTS_URL . 'assets/admin.css', array(), SAZM_ADSPOTS_VERSION );
	wp_enqueue_script( 'sazm-adspots-admin', SAZM_ADSPOTS_URL . 'assets/admin.js', array(), SAZM_ADSPOTS_VERSION, true );
}

/**
 * Main box: type and creative.
 *
 * @param WP_Post $post Banner.
 */
function sazm_adspots_box_main( $post ) {
	$ad        = sazm_adspots_get_ad( $post->ID );
	$can_code  = sazm_adspots_can_manage_code();
	$image_src = $ad['image_id'] ? wp_get_attachment_image_url( (int) $ad['image_id'], 'medium' ) : $ad['image_url'];
	wp_nonce_field( 'sazm_ad_save_' . $post->ID, 'sazm_ad_nonce' );
	?>
	<div class="sazm-ad-form" data-type="<?php echo esc_attr( $ad['type'] ); ?>">
		<p class="sazm-field">
			<label for="sazm_ad_type"><strong><?php esc_html_e( 'Type', 'sazm-ad-spots' ); ?></strong></label><br>
			<select name="sazm_ad[type]" id="sazm_ad_type">
				<?php foreach ( sazm_adspots_types() as $key => $label ) : ?>
					<?php if ( 'code' === $key && ! $can_code && 'code' !== $ad['type'] ) { continue; } ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $ad['type'], $key ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>

		<div class="sazm-show sazm-show--image">
			<p class="sazm-field">
				<strong><?php esc_html_e( 'Image', 'sazm-ad-spots' ); ?></strong><br>
				<?php if ( $image_src ) : ?>
					<img class="sazm-ad-preview" src="<?php echo esc_url( $image_src ); ?>" alt=""><br>
					<label><input type="checkbox" name="sazm_ad[remove_image]" value="1"> <?php esc_html_e( 'Remove this image', 'sazm-ad-spots' ); ?></label><br>
				<?php endif; ?>
				<input type="file" name="sazm_ad_image_file" accept="image/jpeg,image/png,image/gif,image/webp">
				<span class="description"><?php esc_html_e( 'JPG, PNG, GIF or WebP. Uploading replaces the current image.', 'sazm-ad-spots' ); ?></span>
			</p>
			<p class="sazm-field">
				<label for="sazm_ad_image_url"><?php esc_html_e( 'Or image address (URL)', 'sazm-ad-spots' ); ?></label>
				<input type="url" class="widefat" name="sazm_ad[image_url]" id="sazm_ad_image_url" value="<?php echo esc_attr( $ad['image_url'] ); ?>">
			</p>
			<p class="sazm-field sazm-inline">
				<label><?php esc_html_e( 'Width', 'sazm-ad-spots' ); ?> <input type="number" min="0" name="sazm_ad[width]" value="<?php echo esc_attr( (string) ( $ad['width'] ? $ad['width'] : '' ) ); ?>"></label>
				<label><?php esc_html_e( 'Height', 'sazm-ad-spots' ); ?> <input type="number" min="0" name="sazm_ad[height]" value="<?php echo esc_attr( (string) ( $ad['height'] ? $ad['height'] : '' ) ); ?>"></label>
				<span class="description"><?php esc_html_e( 'Optional. Taken from the image when empty.', 'sazm-ad-spots' ); ?></span>
			</p>
			<p class="sazm-field">
				<label for="sazm_ad_alt"><?php esc_html_e( 'Alt text', 'sazm-ad-spots' ); ?></label>
				<input type="text" class="widefat" name="sazm_ad[alt]" id="sazm_ad_alt" value="<?php echo esc_attr( $ad['alt'] ); ?>">
			</p>
		</div>

		<div class="sazm-show sazm-show--code">
			<p class="sazm-field">
				<label for="sazm_ad_code"><strong><?php esc_html_e( 'Banner HTML', 'sazm-ad-spots' ); ?></strong></label>
				<textarea class="widefat code" rows="7" name="sazm_ad[code]" id="sazm_ad_code" <?php disabled( ! $can_code ); ?>><?php echo esc_textarea( $ad['code'] ); ?></textarea>
				<span class="description">
					<?php
					echo $can_code
						? esc_html__( 'Images, links and basic text HTML. Scripts, iframes, embeds and event handlers are removed.', 'sazm-ad-spots' )
						: esc_html__( 'Your account cannot change ad code. Ask an administrator.', 'sazm-ad-spots' );
					?>
				</span>
			</p>
		</div>

		<div class="sazm-show sazm-show--text">
			<p class="sazm-field">
				<label for="sazm_ad_text"><strong><?php esc_html_e( 'Link text', 'sazm-ad-spots' ); ?></strong></label>
				<input type="text" class="widefat" name="sazm_ad[text]" id="sazm_ad_text" value="<?php echo esc_attr( $ad['text'] ); ?>">
			</p>
		</div>

		<div class="sazm-show sazm-show--image sazm-show--text sazm-show--link">
			<p class="sazm-field">
				<label for="sazm_ad_url"><strong><?php esc_html_e( 'Destination link', 'sazm-ad-spots' ); ?></strong></label>
				<input type="url" class="widefat" name="sazm_ad[url]" id="sazm_ad_url" value="<?php echo esc_attr( $ad['url'] ); ?>" placeholder="https://">
			</p>
		</div>
		<div class="sazm-show sazm-show--image sazm-show--text">
			<p class="sazm-field sazm-inline">
				<label><input type="checkbox" name="sazm_ad[new_tab]" value="1" <?php checked( (int) $ad['new_tab'], 1 ); ?>> <?php esc_html_e( 'Open in a new tab', 'sazm-ad-spots' ); ?></label>
				<label><?php esc_html_e( 'rel', 'sazm-ad-spots' ); ?> <input type="text" name="sazm_ad[rel]" value="<?php echo esc_attr( $ad['rel'] ); ?>"></label>
			</p>
		</div>

		<p class="sazm-field">
			<label for="sazm_ad_note"><?php esc_html_e( 'Private note (advertiser, deal, contact)', 'sazm-ad-spots' ); ?></label>
			<textarea class="widefat" rows="2" name="sazm_ad[note]" id="sazm_ad_note"><?php echo esc_textarea( $ad['note'] ); ?></textarea>
		</p>
	</div>
	<?php
}

/**
 * Spot checkboxes.
 *
 * @param WP_Post $post Banner.
 */
function sazm_adspots_box_spots( $post ) {
	$terms   = get_terms(
		array(
			'taxonomy'   => SAZM_ADSPOTS_SPOT,
			'hide_empty' => false,
		)
	);
	$current = wp_get_object_terms( $post->ID, SAZM_ADSPOTS_SPOT, array( 'fields' => 'ids' ) );
	$current = is_wp_error( $current ) ? array() : array_map( 'intval', $current );
	if ( is_wp_error( $terms ) || ! $terms ) {
		echo '<p>' . esc_html__( 'No spots yet. An administrator adds them under Ad Spots → Spots.', 'sazm-ad-spots' ) . '</p>';
		return;
	}
	echo '<input type="hidden" name="sazm_ad[spots][]" value="0">';
	echo '<ul class="sazm-spot-list">';
	foreach ( $terms as $term ) {
		$spot = sazm_adspots_get_spot( $term );
		$size = $spot['width'] && $spot['height'] ? ' <span class="description">' . esc_html( $spot['width'] . '×' . $spot['height'] ) . '</span>' : '';
		printf(
			'<li><label><input type="checkbox" name="sazm_ad[spots][]" value="%1$d" %2$s> %3$s</label>%4$s</li>',
			(int) $term->term_id,
			checked( in_array( (int) $term->term_id, $current, true ), true, false ),
			esc_html( $term->name ),
			$size // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}
	echo '</ul>';
}

/**
 * On/off, paid, weight, dates.
 *
 * @param WP_Post $post Banner.
 */
function sazm_adspots_box_settings( $post ) {
	$ad = sazm_adspots_get_ad( $post->ID );
	?>
	<p><label><input type="checkbox" name="sazm_ad[active]" value="1" <?php checked( (int) $ad['active'], 1 ); ?>> <strong><?php esc_html_e( 'Active', 'sazm-ad-spots' ); ?></strong></label></p>
	<p><label><input type="checkbox" name="sazm_ad[paid]" value="1" <?php checked( (int) $ad['paid'], 1 ); ?>> <?php esc_html_e( 'Paid', 'sazm-ad-spots' ); ?></label></p>
	<p>
		<label for="sazm_ad_weight"><?php esc_html_e( 'Weight (1–100)', 'sazm-ad-spots' ); ?></label><br>
		<input type="number" min="1" max="100" name="sazm_ad[weight]" id="sazm_ad_weight" value="<?php echo esc_attr( (string) $ad['weight'] ); ?>">
		<br><span class="description"><?php esc_html_e( 'Banners sharing a spot show in proportion to their weight.', 'sazm-ad-spots' ); ?></span>
	</p>
	<p>
		<label for="sazm_ad_start"><?php esc_html_e( 'Start date (optional)', 'sazm-ad-spots' ); ?></label><br>
		<input type="date" name="sazm_ad[start]" id="sazm_ad_start" value="<?php echo esc_attr( $ad['start'] ); ?>">
	</p>
	<p>
		<label for="sazm_ad_end"><?php esc_html_e( 'End date (optional)', 'sazm-ad-spots' ); ?></label><br>
		<input type="date" name="sazm_ad[end]" id="sazm_ad_end" value="<?php echo esc_attr( $ad['end'] ); ?>">
	</p>
	<?php
}

/**
 * Save the form.
 *
 * @param int     $post_id Banner ID.
 * @param WP_Post $post    Banner.
 */
function sazm_adspots_save_ad( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['sazm_ad_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['sazm_ad_nonce'] ) ), 'sazm_ad_save_' . $post_id ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each field is sanitised below.
	$in = isset( $_POST['sazm_ad'] ) && is_array( $_POST['sazm_ad'] ) ? wp_unslash( $_POST['sazm_ad'] ) : array();
	$ad = sazm_adspots_get_ad( $post_id );

	foreach ( $in as $key => $value ) {
		if ( 'spots' !== $key && ! is_string( $value ) ) {
			return;
		}
	}
	$can_code = sazm_adspots_can_manage_code();
	$type = isset( $in['type'] ) ? sanitize_key( $in['type'] ) : 'image';
	if ( 'code' === $type && ! $can_code && 'code' !== $ad['type'] ) {
		return;
	}
	$ad['type']      = array_key_exists( $type, sazm_adspots_types() ) ? $type : 'image';
	$ad['active']    = empty( $in['active'] ) ? 0 : 1;
	$ad['paid']      = empty( $in['paid'] ) ? 0 : 1;
	$ad['new_tab']   = empty( $in['new_tab'] ) ? 0 : 1;
	$ad['weight']    = max( 1, min( 100, isset( $in['weight'] ) ? (int) $in['weight'] : 5 ) );
	$ad['url']       = isset( $in['url'] ) ? esc_url_raw( trim( $in['url'] ) ) : '';
	$ad['image_url'] = isset( $in['image_url'] ) ? esc_url_raw( trim( $in['image_url'] ) ) : '';
	$ad['width']     = isset( $in['width'] ) ? absint( $in['width'] ) : 0;
	$ad['height']    = isset( $in['height'] ) ? absint( $in['height'] ) : 0;
	$ad['alt']       = isset( $in['alt'] ) ? sanitize_text_field( $in['alt'] ) : '';
	$ad['text']      = isset( $in['text'] ) ? sanitize_text_field( $in['text'] ) : '';
	$ad['note']      = isset( $in['note'] ) ? sanitize_textarea_field( $in['note'] ) : '';
	$ad['rel']       = isset( $in['rel'] ) ? sazm_adspots_clean_rel( $in['rel'] ) : '';
	$ad['start']     = isset( $in['start'] ) ? sazm_adspots_clean_date( $in['start'] ) : '';
	$ad['end']       = isset( $in['end'] ) ? sazm_adspots_clean_date( $in['end'] ) : '';

	// Banner HTML is sanitised on save: scripts and event handlers are removed.
	if ( isset( $in['code'] ) && $can_code ) {
		$ad['code'] = sazm_adspots_kses( $in['code'] );
	}

	if ( ! empty( $in['remove_image'] ) ) {
		$ad['image_id']  = 0;
		$ad['image_url'] = '';
	}
	$uploaded = sazm_adspots_handle_upload( $post_id );
	if ( $uploaded ) {
		$ad['image_id']  = $uploaded;
		$ad['image_url'] = '';
	}

	foreach ( sazm_adspots_ad_defaults() as $key => $default ) {
		if ( 'code' === $key && ( ! $can_code || ! isset( $in['code'] ) ) ) {
			continue;
		}
		update_post_meta( $post_id, '_sazm_ad_' . $key, wp_slash( $ad[ $key ] ) );
	}

	if ( isset( $in['spots'] ) && current_user_can( 'edit_sazm_ads' ) ) {
		$ids = array_values( array_filter( array_map( 'absint', (array) $in['spots'] ) ) );
		wp_set_object_terms( $post_id, $ids, SAZM_ADSPOTS_SPOT, false );
	}

	if ( '' === trim( $post->post_title ) ) {
		remove_action( 'save_post_' . SAZM_ADSPOTS_AD, 'sazm_adspots_save_ad', 5 );
		wp_update_post(
			array(
				'ID'         => $post_id,
				/* translators: %d: banner ID. */
				'post_title' => sprintf( __( 'Banner %d', 'sazm-ad-spots' ), $post_id ),
			)
		);
		add_action( 'save_post_' . SAZM_ADSPOTS_AD, 'sazm_adspots_save_ad', 5, 2 );
	}
	sazm_adspots_flush_cache();
}

/**
 * Save an uploaded banner image to the media library without giving the user
 * media library access. The caller verifies the banner nonce.
 *
 * @param int $post_id Banner ID.
 * @return int Attachment ID, or 0.
 */
function sazm_adspots_handle_upload( $post_id ) {
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the caller.
	if ( empty( $_FILES['sazm_ad_image_file']['name'] ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by the caller.
	$tmp = isset( $_FILES['sazm_ad_image_file']['tmp_name'] ) ? sanitize_text_field( $_FILES['sazm_ad_image_file']['tmp_name'] ) : '';
	if ( '' === $tmp || ! is_uploaded_file( $tmp )
		|| ! in_array( wp_get_image_mime( $tmp ), array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
		return 0;
	}
	$id = media_handle_upload(
		'sazm_ad_image_file',
		$post_id,
		array(),
		array(
			'test_form' => false,
			'mimes'     => array(
				'jpg|jpeg|jpe' => 'image/jpeg',
				'png'          => 'image/png',
				'gif'          => 'image/gif',
				'webp'         => 'image/webp',
			),
		)
	);

	return is_wp_error( $id ) ? 0 : (int) $id;
}

/**
 * Keep only known rel keywords.
 *
 * @param string $rel Raw.
 * @return string
 */
function sazm_adspots_clean_rel( $rel ) {
	$ok = array( 'nofollow', 'sponsored', 'ugc', 'noopener', 'noreferrer' );
	return implode( ' ', array_values( array_unique( array_intersect( preg_split( '/\s+/', strtolower( (string) $rel ) ), $ok ) ) ) );
}

/**
 * A Y-m-d date or ''.
 *
 * @param string $date Raw.
 * @return string
 */
function sazm_adspots_clean_date( $date ) {
	$date = trim( (string) $date );
	return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
}

/* ---------- List screen ---------- */

add_filter(
	'manage_' . SAZM_ADSPOTS_AD . '_posts_columns',
	static function ( $cols ) {
		$new = array( 'cb' => $cols['cb'] );
		$new['sazm_preview'] = __( 'Preview', 'sazm-ad-spots' );
		$new['title']        = __( 'Name', 'sazm-ad-spots' );
		$new['taxonomy-' . SAZM_ADSPOTS_SPOT] = __( 'Spots', 'sazm-ad-spots' );
		$new['sazm_type']    = __( 'Type', 'sazm-ad-spots' );
		$new['sazm_dest']    = __( 'Destination', 'sazm-ad-spots' );
		$new['sazm_weight']  = __( 'Weight', 'sazm-ad-spots' );
		$new['sazm_share']   = __( 'Share', 'sazm-ad-spots' );
		$new['sazm_active']  = __( 'Active', 'sazm-ad-spots' );
		$new['sazm_paid']    = __( 'Paid', 'sazm-ad-spots' );
		return $new;
	},
	PHP_INT_MAX
);

add_action(
	'manage_' . SAZM_ADSPOTS_AD . '_posts_custom_column',
	static function ( $col, $post_id ) {
		$ad = sazm_adspots_get_ad( $post_id );
		switch ( $col ) {
			case 'sazm_preview':
				$src = $ad['image_id'] ? wp_get_attachment_image_url( (int) $ad['image_id'], 'medium' ) : $ad['image_url'];
				if ( 'image' === $ad['type'] && $src ) {
					echo '<img class="sazm-list-thumb" src="' . esc_url( $src ) . '" alt="">';
				} else {
					echo '<span class="sazm-badge">' . esc_html( strtoupper( $ad['type'] ) ) . '</span>';
				}
				break;
			case 'sazm_type':
				$types = sazm_adspots_types();
				echo esc_html( isset( $types[ $ad['type'] ] ) ? $types[ $ad['type'] ] : $ad['type'] );
				break;
			case 'sazm_dest':
				$dest = $ad['url'];
				// For ad code, show where its first link or frame points, so codes can be told apart.
				if ( ! $dest && 'code' === $ad['type'] && preg_match( '#(?:href|src)\s*=\s*["\'](https?://[^"\']+)#i', (string) $ad['code'], $m ) ) {
					$dest = $m[1];
				}
				$host = $dest ? wp_parse_url( $dest, PHP_URL_HOST ) : '';
				echo $host ? '<a href="' . esc_url( $dest ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $host ) . '</a>' : '&ndash;';
				break;
			case 'sazm_weight':
				echo esc_html( (string) $ad['weight'] );
				break;
			case 'sazm_share':
				echo esc_html( sazm_adspots_share_label( $post_id, $ad ) );
				break;
			case 'sazm_active':
				$url = wp_nonce_url( admin_url( 'admin-post.php?action=sazm_ad_toggle&post=' . (int) $post_id ), 'sazm_ad_toggle_' . (int) $post_id );
				printf(
					'<a class="sazm-toggle %1$s" href="%2$s">%3$s</a>',
					(int) $ad['active'] ? 'is-on' : 'is-off',
					esc_url( $url ),
					(int) $ad['active'] ? esc_html__( 'On', 'sazm-ad-spots' ) : esc_html__( 'Off', 'sazm-ad-spots' )
				);
				break;
			case 'sazm_paid':
				echo (int) $ad['paid'] ? esc_html__( 'Yes', 'sazm-ad-spots' ) : '&ndash;';
				break;
		}
	},
	10,
	2
);

/**
 * "35%" share of the banner's first spot, among live banners there.
 *
 * @param int   $post_id Banner ID.
 * @param array $ad      Banner fields.
 * @return string
 */
function sazm_adspots_share_label( $post_id, array $ad ) {
	if ( ! (int) $ad['active'] || ! sazm_adspots_in_schedule( $ad ) || 'publish' !== get_post_status( $post_id ) ) {
		return '–';
	}
	$terms = wp_get_object_terms( $post_id, SAZM_ADSPOTS_SPOT );
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '–';
	}
	$total = 0;
	$found = false;
	$same  = 'link' === $ad['type'];
	foreach ( sazm_adspots_live_ads( $terms[0] ) as $other ) {
		if ( ( 'link' === $other['type'] ) === $same && ( $same ? '' !== $other['url'] : '' !== trim( sazm_adspots_ad_html( $other ) ) ) ) {
			$found = $found || $other['id'] === (int) $post_id;
			$total += $other['weight'];
		}
	}
	return $found && $total ? round( 100 * $ad['weight'] / $total ) . '%' : '–';
}

add_action(
	'admin_post_sazm_ad_toggle',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- ID forms the nonce action verified immediately below.
		$post_id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
		check_admin_referer( 'sazm_ad_toggle_' . $post_id );
		if ( ! $post_id || SAZM_ADSPOTS_AD !== get_post_type( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_die( esc_html__( 'You cannot change this banner.', 'sazm-ad-spots' ), '', array( 'response' => 403 ) );
		}
		$on = (int) sazm_adspots_get_ad( $post_id )['active'];
		update_post_meta( $post_id, '_sazm_ad_active', $on ? 0 : 1 );
		sazm_adspots_flush_cache();
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=' . SAZM_ADSPOTS_AD ) );
		exit;
	}
);

// Filter the list by spot.
add_action(
	'restrict_manage_posts',
	static function ( $post_type ) {
		if ( SAZM_ADSPOTS_AD !== $post_type ) {
			return;
		}
		$terms = get_terms(
			array(
				'taxonomy'   => SAZM_ADSPOTS_SPOT,
				'hide_empty' => false,
			)
		);
		$cur   = isset( $_GET['sazm_spot'] ) ? absint( $_GET['sazm_spot'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<select name="sazm_spot"><option value="0">' . esc_html__( 'All spots', 'sazm-ad-spots' ) . '</option>';
		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			echo '<option value="' . esc_attr( (string) $term->term_id ) . '" ' . selected( $cur, $term->term_id, false ) . '>' . esc_html( $term->name ) . '</option>';
		}
		echo '</select>';
	}
);

add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || SAZM_ADSPOTS_AD !== $query->get( 'post_type' ) ) {
			return;
		}
		$spot = isset( $_GET['sazm_spot'] ) ? absint( $_GET['sazm_spot'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $spot ) {
			$query->set(
				'tax_query',
				array(
					array(
						'taxonomy' => SAZM_ADSPOTS_SPOT,
						'field'    => 'term_id',
						'terms'    => $spot,
					),
				)
			);
		}
	}
);

// The list's "Spots" column links to the filtered list rather than a public archive.
add_filter(
	'term_link',
	static function ( $link, $term, $taxonomy ) {
		return SAZM_ADSPOTS_SPOT === $taxonomy ? admin_url( 'edit.php?post_type=' . SAZM_ADSPOTS_AD . '&sazm_spot=' . (int) $term->term_id ) : $link;
	},
	10,
	3
);
