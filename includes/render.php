<?php
/**
 * Front-end output.
 *
 * One banner: rendered as plain HTML. Several: each is rendered into a <template>
 * and a tiny script picks one by weight in the browser, so rotation keeps working
 * when the page itself comes from a full-page cache or a CDN.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

/**
 * HTML for a spot, or '' when it has nothing to show.
 *
 * @param string|int|WP_Term $spot Spot slug, ID or term.
 * @param array              $args { @type string $class Extra wrapper class. }.
 * @return string
 */
function sazm_adspots_render( $spot, $args = array() ) {
	$term = sazm_adspots_find_spot( $spot );
	if ( ! $term ) {
		return '';
	}
	$ads = array_values(
		array_filter(
			sazm_adspots_live_ads( $term ),
			static function ( $ad ) {
				return 'link' !== $ad['type'];
			}
		)
	);

	/**
	 * Filter the banners about to be shown in a spot.
	 *
	 * @param array   $ads  Banner field arrays.
	 * @param WP_Term $term Spot.
	 */
	$candidates = (array) apply_filters( 'sazm_adspots_ads', $ads, $term );
	$ads        = array();
	$creative   = array();
	foreach ( $candidates as $ad ) {
		$html = sazm_adspots_ad_html( $ad );
		if ( '' !== trim( $html ) ) {
			$ads[]      = $ad;
			$creative[] = $html;
		}
	}
	if ( ! $ads ) {
		return (string) apply_filters( 'sazm_adspots_empty', '', $term );
	}

	$info    = sazm_adspots_get_spot( $term );
	$classes = array( 'sazm-ad-spot', 'sazm-ad-spot--' . $term->slug );
	if ( ! empty( $args['class'] ) ) {
		$classes[] = $args['class'];
	}
	$style = $info['width'] > 0 ? 'max-width:' . $info['width'] . 'px;' : '';

	if ( 1 === count( $ads ) ) {
		$inner = $creative[0];
		$attrs = '';
	} else {
		$inner = '';
		foreach ( $ads as $index => $ad ) {
			$inner .= '<template data-w="' . esc_attr( (string) $ad['weight'] ) . '">' . $creative[ $index ] . '</template>';
		}
		$attrs = ' data-sazm-rotate="1"';
		if ( $info['width'] > 0 && $info['height'] > 0 ) {
			// Reserve the space until the script drops a banner in, so the page does not jump.
			$style .= 'aspect-ratio:' . $info['width'] . '/' . $info['height'] . ';';
		}
		sazm_adspots_enqueue_rotation();
	}

	$html = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . ( $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . $attrs . '>' . $inner . '</div>';

	/**
	 * Filter a spot's final HTML.
	 *
	 * @param string  $html HTML.
	 * @param WP_Term $term Spot.
	 * @param array   $ads  Banners.
	 */
	return (string) apply_filters( 'sazm_adspots_html', $html, $term, $ads );
}

/**
 * Echo a spot. For themes: `<?php do_action( 'sazm_ad_spot', 'header' ); ?>`.
 *
 * @param string|int $spot Spot slug or ID.
 * @param array      $args See sazm_adspots_render().
 */
function sazm_adspots_the_spot( $spot, $args = array() ) {
	echo wp_kses( sazm_adspots_render( $spot, $args ), sazm_adspots_allowed_html() );
}
add_action( 'sazm_ad_spot', 'sazm_adspots_the_spot', 10, 2 );

add_shortcode(
	'sazm_ad_spot',
	static function ( $atts ) {
		$atts = shortcode_atts(
			array(
				'spot'  => '',
				'class' => '',
			),
			$atts,
			'sazm_ad_spot'
		);
		return sazm_adspots_kses( sazm_adspots_render( $atts['spot'], array( 'class' => sanitize_html_class( $atts['class'] ) ) ) );
	}
);

/**
 * Markup for one banner.
 *
 * @param array $ad Banner fields.
 * @return string
 */
function sazm_adspots_ad_html( array $ad ) {
	switch ( $ad['type'] ) {
		case 'code':
			$html = sazm_adspots_kses( $ad['code'] );
			break;

		case 'text':
			$html = '' === $ad['url'] ? '' : '<a class="sazm-ad__text" href="' . esc_url( $ad['url'] ) . '"' . sazm_adspots_link_attrs( $ad ) . '>' . esc_html( '' !== $ad['text'] ? $ad['text'] : $ad['title'] ) . '</a>';
			break;

		case 'image':
			$src    = '';
			$width  = (int) $ad['width'];
			$height = (int) $ad['height'];
			if ( (int) $ad['image_id'] ) {
				$img = wp_get_attachment_image_src( (int) $ad['image_id'], 'full' );
				if ( $img ) {
					list( $src, $iw, $ih ) = $img;
					$width                 = $width ? $width : (int) $iw;
					$height                = $height ? $height : (int) $ih;
				}
			}
			if ( ! $src ) {
				$src = (string) $ad['image_url'];
			}
			if ( ! $src ) {
				$html = '';
				break;
			}
			$img_tag = '<img class="sazm-ad__img" src="' . esc_url( $src ) . '" alt="' . esc_attr( $ad['alt'] ) . '"'
				. ( $width ? ' width="' . $width . '"' : '' ) . ( $height ? ' height="' . $height . '"' : '' )
				. ' loading="lazy" decoding="async" style="max-width:100%;height:auto;display:block">';
			$html    = '' === $ad['url'] ? $img_tag : '<a class="sazm-ad__link" href="' . esc_url( $ad['url'] ) . '"' . sazm_adspots_link_attrs( $ad ) . '>' . $img_tag . '</a>';
			break;

		default:
			$html = '';
	}

	return (string) apply_filters( 'sazm_adspots_ad_html', $html, $ad );
}

/**
 * Target and rel attributes for a banner link.
 *
 * @param array $ad Banner fields.
 * @return string
 */
function sazm_adspots_link_attrs( array $ad ) {
	$out = '';
	if ( (int) $ad['new_tab'] ) {
		$out .= ' target="_blank"';
	}
	$rel = trim( (string) $ad['rel'] );
	if ( (int) $ad['new_tab'] && false === strpos( $rel, 'noopener' ) ) {
		$rel = trim( $rel . ' noopener' );
	}
	if ( '' !== $rel ) {
		$out .= ' rel="' . esc_attr( $rel ) . '"';
	}
	return $out;
}

/**
 * Load the rotation script once, in the footer.
 */
function sazm_adspots_enqueue_rotation() {
	wp_enqueue_script( 'sazm-adspots-rotate', SAZM_ADSPOTS_URL . 'assets/rotate.js', array(), SAZM_ADSPOTS_VERSION, true );
}

/**
 * Destination-only banners in a spot, for scripts such as popunders.
 *
 * @param string|int $spot Spot slug or ID.
 * @return array<int,array{url:string,weight:int}>
 */
function sazm_adspots_destinations( $spot ) {
	$term = sazm_adspots_find_spot( $spot );
	if ( ! $term ) {
		return array();
	}
	$out = array();
	foreach ( sazm_adspots_live_ads( $term ) as $ad ) {
		if ( 'link' === $ad['type'] && '' !== $ad['url'] ) {
			$out[] = array(
				'url'    => esc_url_raw( $ad['url'] ),
				'weight' => (int) $ad['weight'],
			);
		}
	}
	return $out;
}

/**
 * Publish destination lists as window.sazmAdDestinations = { spot: [ {url, weight} ] }
 * for any spot that holds destination-only banners.
 */
function sazm_adspots_print_destinations() {
	$spots = get_terms(
		array(
			'taxonomy'   => SAZM_ADSPOTS_SPOT,
			'hide_empty' => true,
		)
	);
	if ( is_wp_error( $spots ) || ! $spots ) {
		return;
	}
	$data = array();
	foreach ( $spots as $term ) {
		$list = sazm_adspots_destinations( $term );
		if ( $list ) {
			$data[ $term->slug ] = $list;
		}
	}
	if ( ! $data ) {
		return;
	}
	wp_print_inline_script_tag( 'window.sazmAdDestinations=' . wp_json_encode( $data ) . ';' );
}
add_action( 'wp_head', 'sazm_adspots_print_destinations', 5 );
