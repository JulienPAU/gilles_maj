<?php
/**
 * Contains various functions for general tasks.
 *
 * @since intheme 1.0
 */


if ( ! function_exists( 'it_get_post_thumbnail' ) ) {
	/**
	 * Returns:
	 *     false - if failed
	 *     thumbnail URL - if $return_array == false
	 *     array('src', 'width', 'height') - if $return_array == true
	 */
	function it_get_post_thumbnail( $post_id, $size = 'thumbnail', $return_array = false ) {
			$image = wp_get_attachment_image_src( get_post_thumbnail_id( $post_id ), $size );

			if ( $return_array ) {
				return $image;
			} else {
				return $image[0] ? $image[0] : false;
			}
	}
}


if ( ! function_exists( 'it_get_attachment_alt' ) ) {
	function it_get_attachment_alt( $attachment_id ) {
		$alt = get_post_meta( $attachment_id, '_wp_attachment_image_alt', true );
		return trim( strip_tags( $alt ) );
	}
}


if ( ! function_exists( 'it_regenerate_wp_images' ) ) {
		function it_regenerate_wp_images() {
			return false;

			set_time_limit( 0 );

			echo "<pre>";
			echo "Regenerating thumbnails...\n";

			$args = array(
					'post_type' => 'attachment',
					'numberposts' => -1,
					'post_status' => null
			);

			$attachments = get_posts($args);
			if ( $attachments ) {
					echo count( $attachments ) . " images were found.\n";
					foreach ( $attachments as $attachment ) {
						$full_size_path = get_attached_file( $attachment->ID );

						if ( false === $full_size_path || ! file_exists( $full_size_path ) ) {
							echo "Image ID " . $attachment->ID . " was not found.\n";
							continue;
						}

						$meta_data = wp_generate_attachment_metadata( $attachment->ID, $full_size_path );

						if ( is_wp_error( $meta_data ) ) {
							echo "Image ID " . $attachment->ID . " raised an error: " . $mata_data->get_error_message() . "\n";
							continue;
						}

						if ( empty( $meta_data ) ) {
							echo "Image ID " . $attachment->ID . " failed with unknown reason\n";
							continue;
						}

						wp_update_attachment_metadata( $attachment->ID, $meta_data );
					}
					echo "Done.";
			}
			echo "</pre>";
		}
}


if ( ! function_exists( 'it_flush_rewrite_rules' ) ) {
	function it_flush_rewrite_rules() {
		global $wp_rewrite;

		$wp_rewrite->flush_rules();
		flush_rewrite_rules();
	}
}


if ( ! function_exists( 'it_find_page_by_template' ) ) {
	function it_find_page_by_template( $template_filename, $args = array() ) {
		$defaults = array(
			'post_type' => 'page',
			'posts_per_page' => -1,
			'meta_query' => array(
				array(
					'key' => '_wp_page_template',
					'value' => $template_filename,
					'compare' => '='
				)
			),
			'orderby' => 'ID',
			'order' => 'asc',
		);

		$args = wp_parse_args( $args, $defaults );

		return get_posts( $args );
	}
}


/**
 * Checks, if page has a specified template assigned to it.
 */
if ( ! function_exists( 'it_is_template' ) ) {
	function it_is_template( $post_id, $template_filename ) {
		$post_template = get_post_meta( $post_id, '_wp_page_template', true );

		return $template_filename == $post_template;
	}
}


/**
 * Returns post ID from $_GET / $_POST arrays.
 */
if ( ! function_exists( 'it_get_post_id' ) ) {
	function it_get_post_id() {
		if ( isset($_GET['post']) ) {
			return $_GET['post'];
		}

		if ( isset($_POST['post_ID']) ) {
			return $_POST['post_ID'];
		}

		if ( isset($_GET['post_ID']) ) {
			return $_GET['post_ID'];
		}

		if ( isset($_POST['post']) ) {
			return $_POST['post'];
		}

		if ( isset($_POST['post_id']) ) {
			return $_POST['post_id'];
		}

		if ( isset($_GET['post_id']) ) {
			return $_GET['post_id'];
		}

		return false;
	}
}


if ( ! function_exists( 'it_array_to_select_options' ) ) {
	function it_array_to_select_options( $array, $active = '' ) {
		$html = '';

		foreach ( $array as $value => $label ) {
			$selected = $active == $value ? ' selected="selected"' : '';
			$html .= '<option value="' . esc_attr( $value ) . '"' . $selected . '>' . $label . '</option>';
		}

		return $html;
	}
}


if ( ! function_exists( 'it_array_to_attributes' ) ) {
	function it_array_to_attributes( $array ) {
		$html = '';

		foreach ( $array as $attr => $value ) {
			if ( ! is_array( $value ) ) {
				$value = array( $value );
			}

			if ( 'style' == $attr ) {
				$html .= ' style="' . esc_attr( join( '; ', $value ) ) . '"';
				continue;
			}

			if ( 'class' == $attr ) {
				$html .= ' class="' . esc_attr( it_classnames( $value ) ) . '"';
				continue;
			}

			if ( $value[ 0 ] === null ) {
				$html .= ' ' . esc_attr( $attr );
			} else {
				$html .= ' ' . esc_attr( $attr ) . '="' . esc_attr( join( ' ', $value ) ) . '"';
			}
		}

		return $html;
	}
}


if ( ! function_exists( 'it_attributes' ) ) {
	function it_attributes( $array ) {
		echo it_array_to_attributes( $array );
	}
}


if ( ! function_exists( 'it_select_tag' ) ) {
	function it_select_tag( $attrs = array(), $options = array(), $active = false ) {
		echo '<select ' . it_array_to_attributes( $attrs ) . '>' . it_array_to_select_options( $options, $active ) . '</select>';
	}
}


if ( ! function_exists( 'it_check_save_action' ) ) {
	function it_check_save_action( $id, $post_type = 'post', $no_inline_save = true ) {
		// verify if this is an auto save routine. If it is our form has not been submitted, so we dont want
		// to do anything
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}

		if ( ! isset( $_POST['post_type'] ) ) {
			return false;
		}

		if ( $no_inline_save ) {
			if ( isset( $_POST['action'] ) && ( 'inline-save' == $_POST['action'] ) ) {
				return false;
			}
		}

		// Check permissions
		if ( $post_type == $_POST['post_type'] ) {
			if ( $post_type == 'page' ) {
				if ( ! current_user_can( 'edit_page', $id ) ) {
					return false;
				}
			} else {
				if ( ! current_user_can( 'edit_post', $id ) ) {
					return false;
				}
			}
		} else {
			// it's not our post type, we are good to go.
			return $id;
		}

		return true;
	}
}


if ( ! function_exists( 'it_key_is_numeric' ) ) {
	function it_key_is_numeric( $array, $key ) {
		return is_array( $array ) && isset( $array[$key] ) && is_numeric( $array[$key] );
	}
}


if ( ! function_exists( 'it_key_is_array' ) ) {
	function it_key_is_array( $array, $key ) {
		return is_array( $array ) && isset( $array[$key] ) && is_array( $array[$key] );
	}
}


if ( ! function_exists( 'it_key_is_truthey' ) ) {
	function it_key_is_truthey( $array, $key ) {
		return is_array( $array ) && isset( $array[$key] ) && $array[$key];
	}
}


if ( ! function_exists( 'it_media_url_to_path' ) ) {
	/**
	 * Takes URL pointing to wp-contents directory and returns a corresponding path.
	 * @return String Path to a file or empty string if URL is not pointing to wp-contents directory.
	 */
	function it_media_url_to_path( $wp_content_file_url ) {
		$wp_content_url = content_url();
		$pattern = '/^' . preg_quote( $wp_content_url, '/' ) . '/';
		$path = '';

		if ( preg_match( $pattern, $wp_content_file_url ) ) {
			$file = preg_replace( $pattern, '', $wp_content_file_url );
			$path = WP_CONTENT_DIR . $file;
		}

		return $path;
	}
}


if ( ! function_exists( 'it_fetch' ) ) {
	/**
	 * Fetches key or returns default value.
	 */
	function it_fetch( $array, $key, $default = null ) {
		return isset( $array[ $key ] ) ? $array[ $key ] : $default;
	}
}

if ( ! function_exists( 'it_classnames' ) ) {
	/**
	 * Returns contents of HTML class="" attribute.
	 * Inspired by classNames JS library.
	 */
	function it_classnames( $array ) {
		$css_classes = array();

		foreach ( $array as $key => $value ) {
			if ( is_array( $value ) ) {
				$css_classes = array_merge( $css_classes, explode( ' ', it_classnames( $value ) ) );
			} else if ( is_integer( $key ) ) {
				$css_classes = array_merge( $css_classes, explode( ' ', $value ) );
			} else if ( is_string( $key ) && is_bool( $value ) ) {
				if ( $value ) {
					$css_classes[] = $key;
				}
			} else {
				$value_type = gettype( $value );
				throw new Exception(
					"Unknown type provided to 'it_classnames': '$value_type'"
				);
			}
		}

		return join( " ", array_unique( $css_classes ) );
	}
}


if ( ! function_exists( 'it_echo_tag' ) ) {
	/**
	 * Helper for echo'ing tags dynamically.
	 *
	 * @param $tag Taganme
	 * @param $attribute_array array of attributes that will
	 *   be passed to `it_array_to_attributes` for processing.
	 * @since fluxus 1.7
	 */
	function it_echo_tag( $tag, $attribute_array ) {
		echo "<{$tag} " . it_array_to_attributes( $attribute_array ) . '>';
	}
}

if ( ! function_exists( 'it_echo_tag_close' ) ) {
	function it_echo_tag_close( $tag ) {
		echo "</{$tag}>";
	}
}

if ( ! function_exists( 'it_kses_allow_embed_tags' ) ) {
	function it_kses_allow_embed_tags() {
		return array(
			'div' => array(
				'class' => true,
				'data-plyr-repeat-mode' => true,
				'data-plyr-provider' => true,
				'data-plyr-embed-id' => true,
			),
			'video' => array(
				'autoplay' => true,
				'autoPictureInPicture' => true,
				'buffered' => true,
				'controls' => true,
				'controlslist' => true,
				'crossorigin' => true,
				'currentTime' => true,
				'height' => true,
				'intrinsicsize' => true,
				'loop' => true,
				'muted' => true,
				'playsinline' => true,
				'poster' => true,
				'preload' => true,
				'src' => true,
				'width' => true,
			),
			'source' => array(
				'media' => true,
				'sizes' => true,
				'src' => true,
				'srcset' => true,
				'type' => true
			),
			'iframe' => array(
				'align' => true,
				'width' => true,
				'height' => true,
				'frameborder' => true,
				'name' => true,
				'src' => true,
				'id' => true,
				'class' => true,
				'style' => true,
				'scrolling' => true,
				'marginwidth' => true,
				'marginheight' => true,
			)
		);
	}
}
