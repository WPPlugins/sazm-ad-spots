<?php
/**
 * [sazm_ad_rate_card]: a table of spots for an "Advertise with us" page.
 *
 * Lists every spot ticked "Show on the advertising page", in its display order,
 * with size, where it appears, and a preview picture when one is set.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'sazm_ad_rate_card', 'sazm_adspots_rate_card' );

/**
 * Shortcode output.
 *
 * @param array|string $atts { @type string $spots Optional comma-separated slugs to list instead. }.
 * @return string
 */
function sazm_adspots_rate_card( $atts ) {
	$atts  = shortcode_atts( array( 'spots' => '' ), $atts, 'sazm_ad_rate_card' );
	$terms = get_terms(
		array(
			'taxonomy'   => SAZM_ADSPOTS_SPOT,
			'hide_empty' => false,
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		return '';
	}

	$only  = array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['spots'] ) ) );
	$spots = array();
	foreach ( $terms as $term ) {
		$spot = sazm_adspots_get_spot( $term );
		if ( $only ? in_array( $term->slug, $only, true ) : $spot['rate_card'] ) {
			$spots[] = $spot;
		}
	}
	usort(
		$spots,
		static function ( $a, $b ) {
			return $a['order'] <=> $b['order'] ?: strcmp( $a['name'], $b['name'] );
		}
	);
	if ( ! $spots ) {
		return '';
	}

	wp_enqueue_style( 'sazm-adspots-rate-card', SAZM_ADSPOTS_URL . 'assets/rate-card.css', array(), SAZM_ADSPOTS_VERSION );

	ob_start();
	?>
	<div class="sazm-rate-card">
		<table>
			<thead>
				<tr>
					<th>#</th>
					<th><?php esc_html_e( 'Placement', 'sazm-ad-spots' ); ?></th>
					<th><?php esc_html_e( 'Size', 'sazm-ad-spots' ); ?></th>
					<th><?php esc_html_e( 'Where it appears', 'sazm-ad-spots' ); ?></th>
					<th><?php esc_html_e( 'Preview', 'sazm-ad-spots' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $spots as $i => $spot ) : ?>
					<tr>
						<td><?php echo esc_html( (string) ( $i + 1 ) ); ?></td>
						<td><?php echo esc_html( $spot['name'] ); ?></td>
						<td><?php echo $spot['width'] && $spot['height'] ? esc_html( $spot['width'] . '×' . $spot['height'] ) : '&ndash;'; ?></td>
						<td><?php echo esc_html( $spot['location'] ); ?></td>
						<td>
							<?php
							if ( $spot['preview_id'] ) {
								$full = wp_get_attachment_image_url( $spot['preview_id'], 'full' );
								echo '<a href="' . esc_url( (string) $full ) . '" target="_blank" rel="noopener">'
									. wp_get_attachment_image( $spot['preview_id'], 'thumbnail', false, array( 'loading' => 'lazy' ) )
									. '</a>';
							} else {
								echo '&ndash;';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
	return (string) ob_get_clean();
}
