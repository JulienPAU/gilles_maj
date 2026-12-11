<?php
/**
 * File contains Theme Option definitions for Options Framework.
 * File is loaded automatically by Options Framework.
 *
 * @since fluxus 1.4.8
 */

/**
 * Defines an array of options that will be used to generate the settings page and be saved in the database.
 * When creating the 'id' fields, make sure to use all lowercase and no spaces.
 */
function optionsframework_options() {
	/**
	 * Options page: General Settings
	 */
	$options = array();

	$options[] = array(
		'name' => __( 'General Settings', 'fluxus' ),
		'type' => 'heading'
	);

	$options[] = array(
		'name' => __( 'Footer Copyright', 'fluxus' ),
		'desc' => __( 'Short copyright text displayed at the very bottom right of the web page. You can use HTML tags.' , 'fluxus' ),
		'id' => 'fluxus_copyright_text',
		'std' => '&copy; Fluxus Wordpress Theme',
		'type' => 'textarea',
		'settings' => array(
			'rows' => 1
		)
	);

	$options[] = array(
		'name' => __( 'Site Description', 'fluxus' ),
		'desc' => __( 'Give a short description of your website. This is visible in search results and when sharing your website. The description will not be used on content pages like blog post or portfolio project.' , 'fluxus' ),
		'id' => 'fluxus_site_description',
		'type' => 'textarea'
	);

	$options[] = array(
		'name' => __( 'Disable Fluxus Meta Tags', 'fluxus' ),
		'desc' => __( 'By default Fluxus theme will create page description and page thumbnail meta tags. If you use any SEO plugin, then you should disable Fluxus meta tag generation.' , 'fluxus' ),
		'id' => 'fluxus_disable_meta_tags',
		'std' => '0',
		'type' => 'checkbox'
	);

	$options[] = array(
		'name' => __( 'Custom JS', 'fluxus' ),
		'id' => 'fluxus_tracking_code',
		'desc' => sprintf(
			__( 'Add your custom JS code here. The code goes into footer of your website. %s tag is added automatically. For adding Google Analytics code we recommend using %sGA Analytics Plugin%s. Large chunks of code should be added to %suser.js%s file, which is better for performance.' , 'fluxus' ),
			'<b>&lt;script&gt;&lt;/script&gt;</b>', '<a href="https://wordpress.org/support/plugin/ga-google-analytics" target="_blank">', '</a>',
			'<a href="' . esc_url( 'theme-editor.php?file=' . urlencode( 'user.js' ) . '&theme=' . urlencode( get_stylesheet() ) ) . '">', '</a>'
		),
		'type' => 'textarea'
	);

	$options[] = array(
		'name' => __( 'Custom CSS', 'fluxus' ),
		'id' => 'fluxus_custom_css',
		'skip_sanitize' => true,
		'desc' => sprintf(
			__( 'Add your custom CSS rules here. You can also add rules to the %suser.css%s file, which is better for performance.' , 'fluxus' ),
			'<a href="' . esc_url( 'theme-editor.php?file=' . urlencode( 'user.css' ) . '&theme=' . urlencode( get_stylesheet() ) ) . '">', '</a>'
		),
		'type' => 'textarea'
	);


	/**
	 * Options page: Portfolio
	 */
	$options[] = array(
		'name' => __( 'Portfolio', 'fluxus' ),
		'type' => 'heading'
	);

	$options[] = array(
		'name' => __( 'Clicking on project image', 'fluxus' ),
		'id' => 'fluxus_project_image_click',
		'std' => 'lightbox-or-scroll',
		'class' => 'medium',
		'options' => array(
			'disabled' => 'Does nothing',
			'lightbox' => 'Opens Lightbox',
			'lightbox-or-scroll' => 'Scrolls into view or opens lightbox',
			'scroll' => 'Scrolls to the next image'
		),
		'type' => 'select'
	);

	$options[] = array(
		'name' => __( 'Enable "View Work" button', 'fluxus' ),
		'desc' => __( 'When checked "View Work" button will be shown in Horizontal Portfolio, otherwise the whole image will be clickable.' , 'fluxus' ),
		'id' => 'fluxus_enable_view_work',
		'std' => '0',
		'type' => 'checkbox'
	);

	$options[] = array(
		'name' => __( 'Hide password protected projects', 'fluxus' ),
		'desc' => __( 'Check to hide password protected projects from appearing inside portfolios. Password protected posts will be still accessible by using direct URL.' , 'fluxus' ),
		'id' => 'fluxus_hide_password_protected_projects',
		'std' => '0',
		'type' => 'checkbox'
	);

	$options[] = array(
		'name' => __( 'Disable &quot;Like this Project?&quot;', 'fluxus' ),
		'desc' => __( 'Check to hide project sharing widget at the end of each project.' , 'fluxus' ),
		'id' => 'fluxus_disable_like_this_project',
		'std' => '0',
		'type' => 'checkbox'
	);

	$options[] = array(
		'name' => __( 'Disable &quot;Other Projects&quot; navigation', 'fluxus' ),
		'desc' => __( 'Check to hide navigation at the end of each project.' , 'fluxus' ),
		'id' => 'fluxus_disable_other_projects',
		'std' => '0',
		'type' => 'checkbox'
	);

	$options[] = array(
		'name' => __( 'Hide project types', 'fluxus' ),
		'desc' => __( 'Hide project types that are displayed under project titles on horizontal portfolio. Note: to remove project types from sidebar go to Appearance > Widgets.' , 'fluxus' ),
		'id' => 'fluxus_hide_project_types_under_titles',
		'std' => '0',
		'type' => 'checkbox'
	);


	/**
	 * Options page: Social
	 */
	$options[] = array(
		'name' => __( 'Social', 'fluxus' ),
		'type' => 'heading'
	);

	$options[] = array(
		'name' => __( 'Enable share buttons', 'fluxus' ),
		'desc' => __( 'Shows social sharing buttons in the footer.' , 'fluxus' ),
		'id' => 'fluxus_share_enabled',
		'std' => '1',
		'type' => 'checkbox'
	);

	$social_networks = array(
		'facebook' => 'Facebook Like',
		'facebookshare' => 'Facebook Share',
		'twitter' => 'Twitter',
		'pinterest' => 'Pinterest',
		'linkedin' => 'LinkedIn',
	);

	$social_networks_defaults = array(
		'facebook' => 1,
		'facebookshare' => 1,
		'twitter' => 1,
	);

	$options[] = array(
		'name' => __( 'Sharing Networks', 'fluxus' ),
		'desc' => __( 'Select social networks on which you want to share your website.' , 'fluxus' ),
		'id' => 'fluxus_share_services',
		'std' => false,
		'type' => 'multicheck',
		'options' => $social_networks,
		'std' => $social_networks_defaults
	);

	$options[] = array(
		'name' => __( 'Enable social networks', 'fluxus' ),
		'desc' => __( 'Shows social network links in the footer.' , 'fluxus' ),
		'id' => 'fluxus_social_enabled',
		'std' => '0',
		'type' => 'checkbox'
	);

	foreach ( fluxus_get_social_networks() as $label => $network) {
		$options[] = array(
			'name' => $label . ' ' . __( 'URL', 'fluxus' ),
			'id'   => 'fluxus_' . $network . '_url',
			'type' => 'text'
		);

		if ( $network == 'skype' ) {
			$options[count($options) - 1]['name'] = __( 'Skype name', 'fluxus' );
		}
	}

	return $options;
}
