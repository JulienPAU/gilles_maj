<?php
/**
 * Shortcodes.
 *
 * @since fluxus 1.0
 */

/**
 * Removes everything that is not in between [$code]...[/$code]
 */
function fluxus_fix_shortcode_content( $content, $code ) {

    if ( is_array( $code ) ) {
        // don't preg-escape if it is an array
        $code = $code[0];
    } else {
        $code = preg_quote( $code );
    }

    /* Matches the contents and the open and closing tags */
    $pattern_full = '{(\[' . $code . '.*?\].*?\[/' . $code . '\])}is';

    /* Matches just the contents */
    $pattern_contents = '{\[' . $code . '.*?\](.*?)\[/' . $code . '\]}is';

    /* Divide content into pieces */
    $pieces = preg_split( $pattern_full, $content, -1, PREG_SPLIT_DELIM_CAPTURE );
    $new_content = '';

    /* Loop over pieces and look if there are pieces that do not contain $code */
    foreach ( $pieces as $piece ) {

        // if is wrapped in shortcode, then include it.
        if ( preg_match($pattern_contents, $piece, $matches) ) {
            $new_content .= $piece;
        }
    }

    return $new_content;

}

/**
 * Removes </p> in the front of the content,
 * and <p> in the end of the content.
 */
function fluxus_remove_broken_tags( $content ) {

    // removes </p> at the front of the content
    $content = preg_replace( '/^\s*\<\/p\>/is', '', $content );

    // removes <p> at the end of the content
    $content = preg_replace( '/\<p\>\s*$/is', '', $content );

    return $content;

}


/**
 * Social shortcode.
 */
function fluxus_shortcode_social( $args = null, $content = null ) {

    if ( isset( $args['icon'] ) && ! empty( $args['icon'] ) ) {
        $icon = $args['icon'];
    } else {
        return '';
    }

    $url = isset( $args['url'] ) && ! empty( $args['url'] ) ? $args['url'] : '#';

    $html = '<a target="_blank" href="' . esc_url( $url ) . '" class="' . esc_attr( 'icon-social icon-' . $icon ) . '"></a>';

    return $html;

}
add_shortcode( 'social', 'fluxus_shortcode_social' );


/**
 * Services shortcode.
 */
function fluxus_shortcode_service( $args = null, $content = null, $code = null ) {
    global $fluxus_shortcode_service_count;
    global $fluxus_shortcode_service_index;
    global $fluxus_shortcode_service_columns;

    $column_to_span = array(
        2 => 'span6',
        3 => 'span4',
        4 => 'span3',
        5 => 'span2',
        6 => 'span2'
    );

    $content = fluxus_remove_broken_tags( $content );

    $html = '';

    if ( 'service' == $code ) {
        $columns = $fluxus_shortcode_service_columns;
        $fluxus_shortcode_service_index++;

        if ( $fluxus_shortcode_service_count > $columns ) {
            if ( ($fluxus_shortcode_service_index > $columns) && ($fluxus_shortcode_service_index % $columns == 1) ) {
                // start new row
                $html .= '</div><div class="services row-fluid">';
            }
        }

        $span = '<div class="' . $column_to_span[$fluxus_shortcode_service_columns] . '">';

        $html .= $span . '<div class="service">';

        $title = isset( $args['title'] ) ? $args['title'] : "";
        if ( ! empty( $title ) ) {
            $html .= "<h2 class='service-name'>{$title}</h2>";
        }

        $icon = '';
        if ( isset( $args['icon'] ) && ! empty( $args['icon']) ) {
            $icon = '<div class="icon icon-' . esc_attr( $args['icon'] ) . '"></div>';
        }

        $service_attributes = array(
            'class' => array( 'service-icon' )
        );

        if ( isset( $args['href'] ) && !empty( $args['href'] ) ) {
            $service_tag = 'a';
            $service_attributes['href'] = $args['href'];
            $service_attributes['target'] = '_blank';
        } else {
            $service_tag = 'div';
        }

        if ( isset( $args['image'] ) && ! empty( $args['image'] ) ) {
            $image_tag = '<img src="' . esc_url( $args['image'] ) . '" alt="' . esc_attr( $title ) . '" />';
        } else {
            $image_tag = '';
            $service_attributes = array( 'class' => 'service-icon-no-image' );
        }

        $html .= "<{$service_tag} " . it_array_to_attributes( $service_attributes ) . ">";
        $html .=    $image_tag;
        $html .=    '<div class="service-mask"></div>';
        $html .=    $icon;
        $html .= "</{$service_tag}>";

        if ( ! empty( $content )) {
            $html .= '<div class="service-content">' . do_shortcode( $content ) . '</div></div>';
        } else {
            $html .= '</div>';
        }

        $html .= '</div>';
    }

    if ( 'services' == $code ) {
        $content = fluxus_fix_shortcode_content( $content, 'service' );
        $count = count( explode( '[/service]', $content ) ) - 1;

        if ( isset( $args['columns'] ) && in_array( $args['columns'], array( 2, 3, 4, 5, 6 ) ) ) {
            // if we have a valid column setting, then use it
            $columns = $args['columns'];
        } else {
            // otherwise automatically select the best option
            if ( $count <= 2 ) {
                $columns = 2;
            } elseif ( $count == 3 ) {
                $columns = 3;
            } else {
                $columns = 4;
            }
        }

        $fluxus_shortcode_service_index = 0;
        $fluxus_shortcode_service_count = $count;
        $fluxus_shortcode_service_columns = $columns;

        $html .= '<div class="services row-fluid">' . do_shortcode( $content ) . '</div>';
    }

    return $html;
}
add_shortcode( 'services', 'fluxus_shortcode_service' );
add_shortcode( 'service', 'fluxus_shortcode_service' );

/**
 * Accordion shortcode.
 */
function fluxus_shortcode_accordion( $args = null, $content = null, $code = null ) {

    global $fluxus_shortcode_accordion_panel_index;
    global $fluxus_shortcode_accordion_panel_length;

    $content = fluxus_remove_broken_tags( $content );

    if ( 'accordion' == $code ) {

        $content = fluxus_fix_shortcode_content( $content, 'panel' );

        $fluxus_shortcode_accordion_panel_index = 0;
        $fluxus_shortcode_accordion_panel_length = count( explode('[/panel]', $content) ) - 1;

        return '<div class="accordion">' . do_shortcode( $content ) . '</div>';

    }

    if ( 'panel' == $code ) {

        $fluxus_shortcode_accordion_panel_index++;
        $last = $fluxus_shortcode_accordion_panel_length == $fluxus_shortcode_accordion_panel_index;
        $last = $last ? ' panel-last' : '';

        $active = 1 == $fluxus_shortcode_accordion_panel_index;
        $active = $active ? ' panel-active' : '';

        $html = '<div class="panel panel-' . $fluxus_shortcode_accordion_panel_index . $last . $active . '">';

        if ( isset( $args['title'] ) && !empty( $args['title'] ) ) {
            $html .= '<h3 class="panel-title"><a href="#">' . $args['title'] . '</a></h3>';
        } else {
            $html .= '<h3 class="panel-title"><a href="#">' . __( 'Untitled', 'fluxus' ) . '</a></h3>';
        }

        $html .= '<div class="panel-content">' . do_shortcode( $content ) . '</div></div>';

        return $html;

    }

}
add_shortcode( 'accordion', 'fluxus_shortcode_accordion' );
add_shortcode( 'panel', 'fluxus_shortcode_accordion' );

/**
 * Alert shortcode.
 */
function fluxus_shortcode_alert( $args = null, $content = null) {
    $class = isset( $args['type'] ) ? ' alert-' . $args['type'] : '';
    $content = fluxus_remove_broken_tags( $content );
    return '<div class="alert'.$class.'">' . do_shortcode( $content ) . '</div>';
}
add_shortcode( 'alert', 'fluxus_shortcode_alert' );

/**
 * Disables shortcodes for wrapped content.
 */
function fluxus_shortcode_raw( $args = null, $content = null ) {
    return $content;
}
add_shortcode( 'raw', 'fluxus_shortcode_raw' );


/**
 * Button shortcode.
 */
function fluxus_shortcode_button( $args = null, $content = null ) {
    $url    = isset( $args['url'] ) ? esc_url( $args['url'] ) : '#';
    $class  = isset( $args['style'] ) ? 'button button-' . $args['style'] : 'button';
    $size   = isset( $args['size'] ) && ( $args['size'] == 'big' ) ? ' button-big' : '';
    $style  = isset( $args['css_style'] ) ? ' style="' . esc_attr( $args['css_style'] ) . '"' : '';

    $html = '<a' . $style . ' href="' . $url . '" class="' . esc_attr( $class . $size ) . '">' . $content . '</a>';

    return $html;
}
add_shortcode( 'button', 'fluxus_shortcode_button' );


/**
 * Breaking line shortcut.
 */
function fluxus_shortcode_break( $args = null, $content = null ) {
    return '<div class="horizontal-break"></div>';
}
add_shortcode( 'break', 'fluxus_shortcode_break' );


/**
 * Shortcode for pushing content to the sidebar.
 */
function fluxus_shortcode_aside( $args = null, $content = null ) {
    $css = '';

    if ( isset( $args['position'] ) && ( $args['position'] == 'absolute' ) ) {
        return '<aside class="aside-content"><div class="position-absolute">' . do_shortcode( $content ) . '</div></aside>';
    }

    return '<aside class="aside-content' . esc_attr( $css ) . '">' . do_shortcode( $content ) . '</aside>';
}
add_shortcode( 'aside', 'fluxus_shortcode_aside' );


/**
 * Tabs Shortcode.
 */
function fluxus_shortcode_tabs( $args = null, $content = null, $code = '' ) {

    global $fluxus_shortcode_tabs;

    $html = '';

    $content = fluxus_remove_broken_tags( $content );

    if ( !is_array( $fluxus_shortcode_tabs ) ) {

        $fluxus_shortcode_tabs = array();

        $html = '<div class="tabs">';

    }

    if ( $code == 'tabs' ) {

        $fluxus_shortcode_tabs = array();

        $content = fluxus_fix_shortcode_content( $content, 'tab' );

        $content = do_shortcode( $content );

        if ( $fluxus_shortcode_tabs && ( count($fluxus_shortcode_tabs) > 0 ) ) {

            $html .= '<nav class="tabs-menu"><ul>';

            foreach ( $fluxus_shortcode_tabs as $k => $tab_menu_item ) {
                $act = $k == 0 ? ' class="active"' : '';
                $html .= '<li' . $act . '><a href="#">' . $tab_menu_item . '</a></li>';
            }

            $html .= '</ul></nav>';

        }

        $content = preg_replace( '/<p>\s+?<\/p>/', '<p class="pidar"></p>', $content );

        $html .= '<div class="tabs-content">' . $content . '</div></div>';

    } else {

        $fluxus_shortcode_tabs[] = isset( $args['title'] ) ? $args['title'] : 'Untitled tab';

        $css = " tab-index-" . count( $fluxus_shortcode_tabs );
        $html = '<div class="tab' . $css . '">' . do_shortcode( $content ) . '</div>';

    }

    return $html;

}
add_shortcode( 'tabs', 'fluxus_shortcode_tabs' );
add_shortcode( 'tab', 'fluxus_shortcode_tabs' );


function fluxus_shortcode_standfirst( $args = null, $content = null ) {

    $content = fluxus_remove_broken_tags( $content );

    return '<div class="standfirst">' . $content . '</div>';

}
add_shortcode( 'standfirst', 'fluxus_shortcode_standfirst' );


/**
 * Columns shortcode.
 */
function fluxus_shortcode_columns( $args = null, $content = null, $code = null ) {

    global $fluxus_shortcode_columns;

    $content = fluxus_remove_broken_tags( $content );

    if ( 'columns' == $code ) {

        $content = fluxus_fix_shortcode_content( $content, array( 'column\d+' ) );

        $content = '<div class="row-fluid">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column1' == $code ) {
        $content = '<div class="span1">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column2' == $code ) {
        $content = '<div class="span2">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column3' == $code ) {
        $content = '<div class="span3">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column4' == $code ) {
        $content = '<div class="span4">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column5' == $code ) {
        $content = '<div class="span5">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column6' == $code ) {
        $content = '<div class="span6">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column7' == $code ) {
        $content = '<div class="span7">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column8' == $code ) {
        $content = '<div class="span8">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column9' == $code ) {
        $content = '<div class="span9">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column10' == $code ) {
        $content = '<div class="span10">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column11' == $code ) {
        $content = '<div class="span11">' . do_shortcode( $content ) . '</div>';
    }

    if ( 'column12' == $code ) {
        $content = '<div class="span12">' . do_shortcode( $content ) . '</div>';
    }

    return $content;

}
add_shortcode( 'columns', 'fluxus_shortcode_columns' );
add_shortcode( 'column1', 'fluxus_shortcode_columns' );
add_shortcode( 'column2', 'fluxus_shortcode_columns' );
add_shortcode( 'column3', 'fluxus_shortcode_columns' );
add_shortcode( 'column4', 'fluxus_shortcode_columns' );
add_shortcode( 'column5', 'fluxus_shortcode_columns' );
add_shortcode( 'column6', 'fluxus_shortcode_columns' );
add_shortcode( 'column7', 'fluxus_shortcode_columns' );
add_shortcode( 'column8', 'fluxus_shortcode_columns' );
add_shortcode( 'column9', 'fluxus_shortcode_columns' );
add_shortcode( 'column10', 'fluxus_shortcode_columns' );
add_shortcode( 'column11', 'fluxus_shortcode_columns' );
add_shortcode( 'column12', 'fluxus_shortcode_columns' );


/**
 * When WP gallery is set "Link to file" we want to use
 * Fluxus Lightbox for opening image files.
 *
 * Since there are very few hooks in WP Gallery we need following
 * workaraound.
 *
 * 1. Store Gallery Settings in post_gallery filter
 * 2. Add class to WP Gallery by using gallery_style and stored gallery settings
 */
function fluxus_shortcode_gallery( $output = '', $attrs = null, $instance = 0 ) {
    global $wp_gallery_attrs;
    if ( ! is_array( $wp_gallery_attrs ) ) {
        $wp_gallery_attrs = array();
    }

    $wp_gallery_attrs[ $instance ] = $attrs;
}
add_filter( 'post_gallery', 'fluxus_shortcode_gallery', 10, 3 );

function fluxus_gallery_style( $html ) {
    global $wp_gallery_attrs;

    if ( ! is_array( $wp_gallery_attrs ) ) {
        return $html;
    }

    if ( ! preg_match( '/gallery-(\d+)/i', $html, $matches ) ) {
        return $html;
    }

    $gallery_id = $matches[1];
    $attrs = $wp_gallery_attrs[ $gallery_id ];

    if ( ! is_array( $attrs ) || ! isset( $attrs['link'] ) ) {
        return $html;
    }

    if ( $attrs['link'] === 'file' ) {
        return preg_replace( '/galleryid/i', 'gallery--link-to-file galleryid', $html );
    } else {
        return $html;
    }
}

add_filter( 'gallery_style', 'fluxus_gallery_style', 10, 1 );
