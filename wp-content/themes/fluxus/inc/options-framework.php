<?php

/**
 * Fluxus theme uses Options Framework plugin. It is a required
 * dependency so for convenience we include it within the theme.
 *
 * @package fluxus
 * @since 1.4.8
 */

/**
 * Options Framework is expected to be included as plugin.
 * Here we modify URI so assets can be found when
 * Options Framework is not under wp-content/plugins
 */
function options_framework_assets_url( $url, $path, $plugin ) {
	if ( $plugin === FLUXUS_INC_DIR . '/options-framework/includes' ) {
		return FLUXUS_URI . '/inc/options-framework';
	}
	return $url;
}


/**
 * A unique identifier is defined to store the options in the database and reference them from the theme.
 * By default it uses the theme name, in lowercase and without spaces, but this can be changed if needed.
 * If the identifier changes, it'll appear as if the options have been reset.
 */
function optionsframework_option_name() {
	$themename = get_option( 'stylesheet' );
	$themename = preg_replace( "/\W/", '_', strtolower( $themename ) );

	$optionsframework_settings = get_option( 'optionsframework' );
	if ( $optionsframework_settings[ 'id' ] != $themename ) {
		$optionsframework_settings[ 'id' ] = $themename;
		update_option( 'optionsframework', $optionsframework_settings );
	}
}


function fluxus_initialize_options_framework() {
	add_filter( 'plugins_url', 'options_framework_assets_url', 3, 3 );
}
add_action( 'admin_init', 'fluxus_initialize_options_framework', 1 );


/**
 * Before including check if it does not already exist. This can
 * happen when user has installed Options Framework as plugin.
 */
if ( ! function_exists( 'optionsframework_init' ) ) {
	require_once FLUXUS_INC_DIR . '/options-framework/options-framework.php';
} else {
	add_action( 'admin_init', 'deactivate_options_framework_plugin' );
}


/**
 * Returns all supported Social Networks.
 */
function fluxus_get_social_networks() {
	$networks = array(
		'500px' => '500px',
		'Behance' => 'behance',
		'Dribbble' => 'dribbble',
		'Facebook' => 'facebook',
		'Flickr' => 'flickr',
		'Instagram' => 'instagram',
		'Google Plus' => 'google',
		'Linkedin' => 'linkedin',
		'Pinterest' => 'pinterest',
		'Skype' => 'skype',
		'Tumblr' => 'tumblr',
		'Twitter' => 'twitter',
		'Vimeo' => 'vimeo',
		'YouTube' => 'youtube',
		'VKontakte' => 'vk',
		'Patreon' => 'patreon',
	);

	return $networks;
}


/**
 * The functions below provide funtionality for various Theme Options.
 */

/**
 * Tracking code
 */
function fluxus_tracking_code() {
	$option = of_get_option( 'fluxus_tracking_code' );
	if ( ! empty( $option ) ) {
		echo '<script>' . $option . '</script>';
	}
}

if ( ! is_admin() && ! is_preview() ) {
	add_action( 'wp_footer', 'fluxus_tracking_code', 1000 );
}

/**
 * Custom CSS
 */
function fluxus_custom_css() {
	$option = of_get_option( 'fluxus_custom_css' );
	if ( ! empty( $option ) ) {
		echo "<style>\n" . $option . "\n</style>\n";
	}
}

if ( ! is_admin() ) {
	add_action( 'wp_head', 'fluxus_custom_css' );
}

function fluxus_options_init() {
	global $fluxus_theme;

	$disable_meta = of_get_option( 'fluxus_disable_meta_tags' );
	if ( $disable_meta ) {
		$fluxus_theme->options['enable_meta_description'] = false;
		$fluxus_theme->options['enable_meta_image'] = false;
	} else {
		$facebook_image = get_theme_mod( 'facebook_icon' );

		if ( $facebook_image ) {
			$fluxus_theme->set_image( $facebook_image );
		}

		// Page Description
		$fluxus_theme->set_description( of_get_option( 'fluxus_site_description' ) );
	}
}
add_action( 'init', 'fluxus_options_init' );



/**
 * Share widget
 */
function fluxus_social_share_widget( $args = array() ) {
	if ( is_404() ) {
		return;
	}

	$share_enabled = of_get_option( 'fluxus_share_enabled' );
	if ( $share_enabled != '1' ) {
		return;
	}

	$share_services = of_get_option( 'fluxus_share_services' );
	$data_services = array();

	if ( is_array( $share_services ) && count( $share_services ) ) {
		foreach ( $share_services as $key => $service ) {
			if ( $service ) {
				$key = $key == 'facebookshare' ? 'facebookShare' : $key;
				$data_services[] = $key;
			}
		}
	}

	if ( count( $data_services ) == 0 ) {
		return false;
	}

	$defaults = array(
		'data-url' 		  => array( get_permalink() ),
		'data-title' 		=> array( __( 'Share', 'fluxus' ) ),
		'class' 				=> array( 'sharrre' ),
		'data-services' => array( join( ',', $data_services ) ),
	);

	$args = array_merge( $defaults, $args );
	?>
	<div <?php it_attributes( $args ); ?>></div>
	<?php
}


/**
 * Share widget that is located in the footer.
 */
function fluxus_footer_social_share() {
	$args = array(
		'class' 						 => 'js-share-footer share-widget share-widget--footer',
		'data-buttons-title' => __( 'Share this page', 'fluxus' )
	);
	fluxus_social_share_widget( $args );
}

if ( ! is_admin() && ! is_404() ) {
	add_action( 'footer_social', 'fluxus_footer_social_share' );
}


/**
 * Social networks
 */
function fluxus_social_networks() {
	$option = of_get_option( 'fluxus_social_enabled' );

	if ( ! $option || $option != '1' ) {
		return;
	}

	$networks = array();
	foreach ( fluxus_get_social_networks() as $network ) {
		$option = of_get_option( 'fluxus_' . $network . '_url' );
		if ( ! empty( $option ) ) {
			$networks[ $network ] = $network === 'skype' ?
				"skype:{$option}?call" :
				$option;
		}
	}

	if ( count( $networks ) ) :
		?>
		<div class="social-networks">
			<?php
			foreach ( $networks as $network => $url ) :
				$css = esc_attr( "icon-social icon-{$network}-with-circle" );
				?>
				<a rel="noopener" class="<?php echo esc_attr( $css ); ?>" href="<?php echo esc_url( $url ); ?>" target="_blank" title="<?php echo esc_attr( $network ) ?>" rel="nofollow">
				</a>
				<?php
			endforeach;
			?>
		</div>
		<?php
	endif;
}

if ( ! is_admin() ) {
	add_action( 'footer_social', 'fluxus_social_networks' );
}
