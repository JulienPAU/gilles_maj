<?php

class FluxusUpgrade {
    const VERSION_OPTION_NAME = 'fluxus_version';
    const UPGRADES_COMPLETED_OPTION_NAME = 'fluxus_upgrades_completed';

    protected $version_in_db = '';

    function __construct() {
        $this->version_in_db = get_option( self::VERSION_OPTION_NAME );
    }

    function upgrade() {
        $upgraded = false;

        // If there is a version change or version is blank then let's do upgrades one-by-one.
        if ( ! $this->version_in_db || ( $this->version_in_db != FLUXUS_VERSION ) ) {
            $upgrades_completed = get_option( self::UPGRADES_COMPLETED_OPTION_NAME, array() );

            /**
             * In versions up to 1.2.3 Project Types widget was hard-coded into a sidebar.
             * Instead we should import it automatically into Portfolio and Project sidebars.
             */
            if ( ! it_key_is_truthey( $upgrades_completed, 'add_project_types_widget_to_sidebars' ) ) {
                $this->add_project_types_widget_to_sidebars();
                $upgrades_completed['add_project_types_widget_to_sidebars'] = true;
            }

            /**
             * 1.2.5 allows comments on pages using standard Wordpress functionality. By default they should
             * be turned off.
             */
            if ( ! it_key_is_truthey( $upgrades_completed, 'disable_comments_on_existing_pages' ) ) {
                $this->disable_comments_on_existing_pages();
                $upgrades_completed['disable_comments_on_existing_pages'] = true;
            }

            /**
             * 1.3 moves logo and retina_logo settings from Options Framework to Wordpress'
             * default get_theme_mod. We need to update those values.
             */
            if ( ! it_key_is_truthey( $upgrades_completed, 'migrate_logo_settings' ) ) {
                $this->migrate_logo_settings();
                $upgrades_completed['migrate_logo_settings'] = true;
            }

            /**
             * 1.3.2 moves favicon from Options Framework to Wordpress. Let's import old values.
             */
            if ( ! it_key_is_truthey( $upgrades_completed, 'migrate_favicon_settings' ) ) {
                $this->migrate_favicon_settings();
                $upgrades_completed['migrate_favicon_settings'] = true;
            }

            /**
             * 1.5 Completely refactors Full Page Slider.
             */
            if ( ! it_key_is_truthey( $upgrades_completed, 'migrate_full_page_slider' ) ) {
                $this->migrate_full_page_slider();
                $upgrades_completed[ 'migrate_full_page_slider' ] = true;
            }

            if ( ! it_key_is_truthey( $upgrades_completed, 'migrate_pages_with_background' ) ) {
                $this->migrate_pages_with_background();
                $upgrades_completed[ 'migrate_pages_with_background' ] = true;
            }

            /**
             * 1.7 Uses different data model for fluxus_portfolio media items. New data model
             * is same as in Full Page Slider.
             */
            if ( ! it_key_is_truthey( $upgrades_completed, 'migrate_fluxus_portfolio_to_media_box' ) ) {
                $this->migrate_fluxus_portfolio_to_media_box();
                $upgrades_completed[ 'migrate_fluxus_portfolio_to_media_box' ] = true;
            }

            $upgraded = true;
            update_option( self::UPGRADES_COMPLETED_OPTION_NAME, $upgrades_completed );
        }

        if ( $upgraded ) {
            $this->upgrade_finish();
            $this->clear_cache();
        }
    }

    function upgrade_finish() {
        // Update theme version in db
        update_option( self::VERSION_OPTION_NAME, FLUXUS_VERSION );

        // Sets the default values for any possibly new theme options.
        $optionsframework_settings = get_option( 'optionsframework' );
        $option_name = $optionsframework_settings['id'];

        $options_in_db = get_option( $option_name );
        $options_framework = new Options_Framework_Admin;
        $default_values = $options_framework->get_default_values();

        foreach ( $default_values as $option_id => $default_value ) {
            if ( ! isset( $options_in_db[$option_id] ) ) {
                $options_in_db[$option_id] = $default_value;
            }
        }

        update_option( $option_name, $options_in_db );
    }

    function clear_cache() {
        wp_cache_flush();
        it_flush_rewrite_rules();
    }

    function migrate_favicon_settings() {
        $old_favicon = of_get_option( 'fluxus_favicon' );
        $current_favicon = get_theme_mod( 'favicon' );

        if ( empty( $current_favicon ) && !empty( $old_favicon ) ) {
            if ( is_numeric( $old_favicon ) ) {
                $output = wp_get_attachment_image_src( $old_favicon, false );

                if ( $output ) {
                    $option = $output[0];
                    set_theme_mod( 'favicon', $output );
                }
            }
        }
    }

    function migrate_logo_settings() {
        $old_logo = of_get_option( 'fluxus_logo' );
        $current_logo = get_theme_mod( 'logo' );

        if ( empty( $current_logo ) && !empty( $old_logo ) ) {
            set_theme_mod( 'logo', $old_logo );
        }

        $old_retina_logo = of_get_option( 'fluxus_logo_retina' );
        $current_retina_logo = get_theme_mod( 'logo_retina' );

        if ( empty( $current_retina_logo ) && !empty( $old_retina_logo ) ) {
            set_theme_mod( 'logo_retina', $old_retina_logo );
        }
    }

    function add_project_types_widget_to_sidebars() {
        intheme_add_widget_to_sidebar( 'fluxus-project-types-widget', array(), 'sidebar-portfolio' );
        intheme_add_widget_to_sidebar( 'fluxus-project-types-widget', array(), 'sidebar-portfolio-single' );
    }

    function disable_comments_on_existing_pages() {
        global $wpdb;

        // Disable comments on existing pages
        $sql = "UPDATE {$wpdb->posts} SET `comment_status` = 'closed' WHERE `post_type` = 'page'";
        $wpdb->query( $sql );

        // Disable trackbacks on existing pages
        $sql = "UPDATE {$wpdb->posts} SET `ping_status` = 'closed' WHERE `post_type` = 'page'";
        $wpdb->query( $sql );
    }

    function migrate_full_page_slider() {
        $slider_pages = it_find_page_by_template( 'template-full-page-slider.php' );

        foreach ( $slider_pages as $slider_page ) {
            $args = array(
                'post_type'      => 'attachment',
                'post_mime_type' => 'image',
                'post_status'    => 'any',
                'orderby'        => 'meta_value_num',
                'meta_key'       => 'slide_order',
                'order'          => 'ASC',
                'posts_per_page' => -1,
                'post_parent'    => $slider_page->ID,
            );
            $slides = get_posts( $args );

            $data = array( 'items' => array() );
            $max_order = 0;
            foreach ( $slides as $slide ) {
                $slide_info = get_post_meta( $slide->ID, 'slide_info', true );
                $thumbnail = wp_get_attachment_image_src( $slide->ID, 'thumbnail' );
                $thumbnail_meta = wp_get_attachment_metadata( $slide->ID );

                $order = get_post_meta( $slide->ID, 'slide_order', true );
                if ( $order == '' ) {
                    $max_order++;
                    $order = $max_order;
                } else {
                    $max_order = $order >= $max_order ? $order + 1 : $max_order + 1;
                }

                $item = array(
                  'id'                  => $slide->ID,
                  'title'               => it_fetch( $slide_info, 'slide_title', '' ),
                  'subtitle'            => it_fetch( $slide_info, 'slide_subtitle', '' ),
                  'description'         => it_fetch( $slide_info, 'slide_description', '' ),
                  'buttonLabel'         => it_fetch( $slide_info, 'slide_link_title', '' ),
                  'buttonProjectId'     => it_fetch( $slide_info, 'slide_link_portfolio', '' ),
                  'buttonCustomUrl'     => it_fetch( $slide_info, 'slide_link', '' ),
                  'textColor'           => it_fetch( $slide_info, 'slide_text_color', 'black' ) == 'black' ? 'dark' : 'light',
                  'cropping'            => it_fetch( $slide_info, 'background_position', '' ),
                  'type'                => 'image',
                  'attachmentId'        => $slide->ID,
                  'thumbnailUrl'        => $thumbnail[ 0 ],
                  'filename'            => basename( $thumbnail_meta[ 'file' ] ),
                  'published'           => it_fetch( $slide_info, 'slide_published', '1' ),
                  'order'               => 100 - intval( $order ), // Reversed
                  'overlay'             => it_fetch( $slide_info, 'slide_dim_background' ) == '1' ? 'dark' : '',
                );

                $info_box_position = it_fetch( $slide_info, 'slide_info_box_position', 'center' );
                if ($info_box_position != 'center') {
                    $left = it_fetch( $slide_info, 'slide_info_box_left' );
                    $top = it_fetch( $slide_info, 'slide_info_box_top' );
                    if ( ! empty( $left ) && ! empty( $top ) ) {
                        $item[ 'contentPosition' ] = 'custom';
                        $item[ 'left' ] = $left;
                        $item[ 'top' ] = $top;
                        $item[ 'anchor' ] = 'left-top';
                        $item[ 'autoAnchor' ] = '1';
                    }
                }

                $data[ 'items' ][] = $item;
            }

            $slider_meta_box = new SliderMetaBox( $slider_page->ID );
            update_post_meta( $slider_page->ID, $slider_meta_box->data_input_name(), $data );
        }
    }

    function migrate_pages_with_background() {
        $pages_with_background = it_find_page_by_template( 'template-background.php' );
        foreach ( $pages_with_background as $page ) {
            $this->migrate_page_with_background( $page->ID );
        }
    }

    function migrate_page_with_background( $page_id ) {
        $page = get_page( $page_id );

        $text_color = get_post_meta( $page_id, 'fluxus_background_text_color', true );
        if ( $text_color == 'black' ) {
            $text_color = 'dark';
        } else if ( $text_color == 'white' ) {
            $text_color = 'light';
        } else {
            $text_color = 'dark';
        }

        $dim_background = get_post_meta( $page_id, 'fluxus_background_dim_background', true );
        if ( $dim_background == '1' ) {
            $overlay = 'dark';
        } else {
            $overlay = '';
        }

        update_post_meta( $page_id, '_wp_page_template', 'template-full-page-slider.php' );
        $item = array(
            'id' => 1,
            'type' => 'image',
            'title' => $page->post_title,
            'description' => $page->post_content,
            'published' => 1,
            'cropping' => 'center center',
            'textColor' => $text_color,
            'overlay' => $overlay,
            'contentStyle' => 'left-aligned',
        );

        $info_box_position = get_post_meta( $page_id, 'fluxus_background_content_position', true );
        if ( $info_box_position == 'custom' ) {
            $left = get_post_meta( $page_id, 'fluxus_box_position_left', true );
            $top = get_post_meta( $page_id, 'fluxus_box_position_top', true );
            if ( ! empty( $left ) && ! empty( $top ) ) {
                $item[ 'contentPosition' ] = 'custom';
                $item[ 'left' ] = $left;
                $item[ 'top' ] = $top;
                $item[ 'anchor' ] = 'left-top';
                $item[ 'autoAnchor' ] = '1';
            }
        }

        $data = array( 'items' => array( $item ) );

        $featured_attachment_id = get_post_thumbnail_id( $page_id );
        if ( $featured_attachment_id ) {
            $thumbnail = wp_get_attachment_image_src( $featured_attachment_id, 'thumbnail' );
            $data[ 'items' ][ 0 ][ 'attachmentId' ] = $featured_attachment_id;
            $data[ 'items' ][ 0 ][ 'thumbnailUrl' ] = $thumbnail[ 0 ];
        }

        $slider_meta_box = new SliderMetaBox( $page_id );
        $slider_meta_box->save( $data );
    }


    function migrate_fluxus_portfolio_to_media_box() {
        $meta_data_defaults = array(
            'type'          => 'image',
            'description'   => '',
            'attachment_id' => '',
            'screenshot_id' => '',
            'embed'         => '',
            'featured'      => 0,
            'published'     => 1,
        );
        $META_PREFIX = 'project_media_';
        $projects = get_posts( array(
            'numberposts' => -1,
            'post_type'   => 'fluxus_portfolio',
            'post_status' => 'any',
            'suppress_filters' => true,
        ) );

        foreach ( $projects as $project ) {
            $meta_data = array();

            $args = array(
                'posts_per_page'   => -1,
                'post_type'        => 'project_media',
                'post_parent'      => $project->ID,
                'post_status'      => 'any',
                'suppress_filters' => true,
            );
            $project_media_posts = get_posts( $args );
            $json = array();

            foreach ( $project_media_posts as $project_media_post ) {
                $meta_data = array();

                foreach ( $meta_data_defaults as $key => $value ) {
                    if ( metadata_exists( 'post', $project_media_post->ID, $META_PREFIX . $key) ) {
                        $meta_data[$key] = get_post_meta( $project_media_post->ID, $META_PREFIX . $key, true );
                    } else {
                        $meta_data[$key] = $meta_data_defaults[$key];
                    }
                }

                $media = array(
                    'id' => $project_media_post->ID,
                    'description' => $meta_data[ 'description' ],
                    'embed' => $meta_data[ 'embed' ],
                    'featured' => ( $meta_data[ 'type' ] == 'image' ) && ( $meta_data[ 'featured' ] == '1' ),
                    'published' => $meta_data[ 'published' ] == '1',
                    'order' => $project_media_post->menu_order,
                    'filename' => '',
                );

                if ( is_numeric( $meta_data[ 'attachment_id' ] ) ) {
                    $media[ 'attachmentId' ] = $meta_data[ 'attachment_id' ];
                    $media[ 'filename' ] = basename( get_attached_file( $media[ 'attachmentId' ] ) );
                }

                if ( $meta_data[ 'type' ] == 'video' ) {
                    $media[ 'featured' ] = false;
                    $media[ 'type' ] = 'embed';
                    $media[ 'thumbnailUrl' ] = wp_get_attachment_thumb_url(
                        $meta_data[ 'screenshot_id' ]
                    );
                } else {
                    $media[ 'type' ] = $meta_data[ 'type' ];
                    if ( $meta_data[ 'attachment_id' ] ) {
                        $media[ 'thumbnailUrl' ] = wp_get_attachment_thumb_url(
                            $meta_data[ 'attachment_id' ]
                        );
                        $media[ 'filename' ] = basename(
                            get_attached_file( $meta_data[ 'attachment_id'] )
                        );
                    }
                }

                array_push( $json, $media );
            }

            update_post_meta( $project->ID, 'project-media-meta-box-data', array( 'items' => $json ) );
        }
    }
}

function fluxus_theme_upgrade() {
     if ( current_user_can( 'edit_theme_options' ) ) {
        $upgrade = new FluxusUpgrade();
        $upgrade->upgrade();
    }
}

add_action( 'admin_init', 'fluxus_theme_upgrade' );
