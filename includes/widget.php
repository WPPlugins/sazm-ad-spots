<?php
/**
 * Sidebar widget: shows one spot.
 *
 * @package SazM_Ad_Spots
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ad spot widget.
 */
class SazM_AdSpots_Widget extends WP_Widget {

	/** Set up. */
	public function __construct() {
		parent::__construct(
			'sazm_ad_spot',
			__( 'Ad Spot (SazM)', 'sazm-ad-spots' ),
			array(
				'description'                 => __( 'Shows the banners of one ad spot.', 'sazm-ad-spots' ),
				'customize_selective_refresh' => true,
			)
		);
	}

	/**
	 * Front end.
	 *
	 * @param array $args     Sidebar args.
	 * @param array $instance Settings.
	 */
	public function widget( $args, $instance ) {
		$html = sazm_adspots_render( isset( $instance['spot'] ) ? (int) $instance['spot'] : 0 );
		if ( '' === $html ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( $instance['title'] ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		echo wp_kses( $html, sazm_adspots_allowed_html() );
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Settings form.
	 *
	 * @param array $instance Settings.
	 * @return string
	 */
	public function form( $instance ) {
		$title = isset( $instance['title'] ) ? $instance['title'] : '';
		$spot  = isset( $instance['spot'] ) ? (int) $instance['spot'] : 0;
		$terms = get_terms(
			array(
				'taxonomy'   => SAZM_ADSPOTS_SPOT,
				'hide_empty' => false,
			)
		);
		?>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title (optional):', 'sazm-ad-spots' ); ?></label>
			<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>">
		</p>
		<p>
			<label for="<?php echo esc_attr( $this->get_field_id( 'spot' ) ); ?>"><?php esc_html_e( 'Spot:', 'sazm-ad-spots' ); ?></label>
			<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'spot' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'spot' ) ); ?>">
				<option value="0"><?php esc_html_e( 'Choose a spot', 'sazm-ad-spots' ); ?></option>
				<?php foreach ( is_array( $terms ) ? $terms : array() as $term ) : ?>
					<option value="<?php echo esc_attr( (string) $term->term_id ); ?>" <?php selected( $spot, $term->term_id ); ?>><?php echo esc_html( $term->name ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
		return '';
	}

	/**
	 * Save.
	 *
	 * @param array $new_instance New.
	 * @param array $old_instance Old.
	 * @return array
	 */
	public function update( $new_instance, $old_instance ) {
		return array(
			'title' => sanitize_text_field( isset( $new_instance['title'] ) ? $new_instance['title'] : '' ),
			'spot'  => absint( isset( $new_instance['spot'] ) ? $new_instance['spot'] : 0 ),
		);
	}
}

add_action(
	'widgets_init',
	static function () {
		register_widget( 'SazM_AdSpots_Widget' );
	}
);
