<?php
/**
 * Video Post Format functionality.
 *
 * @since fluxus 1.0
 */

function fluxus_video_get_data( $post_id ) {
	$embed = get_post_meta( $post_id, 'fluxus_embed', true );
	return array( 'embed' => $embed );
}

/**
 * Displays quote markup.
 *
 * @since fluxus 1.0
 */
function fluxus_video() {
	global $post;

	if ( ! $post ) {
		return;
	}

	$data = fluxus_video_get_data( $post->ID );
	if ( empty( $data['embed']) ) {
		return;
	}

	list( $width, $height ) = fluxus_get_width_and_height_from_tag( $data['embed'], 1920, 1080 );
	$ratio = $width / $height;

	?>
	<div class="aspect aspect--fill-width">
		<div class="aspect__media">
			<?php echo wp_kses( $data['embed'], it_kses_allow_embed_tags() ); ?>
		</div>
		<img class="aspect__placeholder js-aspect__placeholder" src="<?php echo esc_url( FLUXUS_IMAGES_URI . '/16-9.png' ); ?>" alt="Placeholder" width="<?php echo esc_attr( 1080 * $ratio ); ?>" height="<?php echo esc_attr( round( 1920 / $ratio ) ) ?>" />
	</div>
	<?php
}

/**
 * Meta box contents.
 */
function fluxus_video_meta_box_contents() {
	global $post;

	if ( ! $post ) {
		return;
	}

	$embed = get_post_meta( $post->ID, 'fluxus_embed', true );

	?>
	<div class="fluxus-meta-field">
		<label for="fluxus_embed"><?php _e( 'Embed Code', 'fluxus' ); ?></label>
		<div class="field">
			<textarea name="fluxus_embed" class="embed-code-area">
				<?php echo esc_textarea( $embed ); ?>
			</textarea>
		</div>
	</div>

	<?php
}

/**
 * Save meta box.
 */
function fluxus_video_meta_box_save( $post_id ) {
		if ( ! it_check_save_action( $post_id ) ) {
				return $post_id;
		}

		$embed = isset( $_POST['fluxus_embed'] ) ? $_POST[ 'fluxus_embed' ] : '';
		update_post_meta( $post_id, 'fluxus_embed', $embed );
}
add_action( 'save_post', 'fluxus_video_meta_box_save' );

/**
 * Add Meta Box in Page.
 */
function fluxus_video_meta_box() {
	add_meta_box(
		'fluxus_video_meta_box',
		__( 'Video', 'fluxus' ),
		'fluxus_video_meta_box_contents',
		'post',
		'normal'
	);
}

/**
 * Initialize Admin-Side Post Format.
 */
function fluxus_post_format_video_admin_init() {
	add_action( 'add_meta_boxes', 'fluxus_video_meta_box' );
}
add_action( 'admin_init', 'fluxus_post_format_video_admin_init', 1 );
