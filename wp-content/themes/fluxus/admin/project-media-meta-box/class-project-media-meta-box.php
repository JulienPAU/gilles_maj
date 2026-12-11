<?php

require_once FLUXUS_ADMIN_DIR . '/media-meta-box/class-media-meta-box.php';

class ProjectMediaMetaBox extends MediaMetaBox {
  function __construct( $post_id ) {
    parent::__construct( $post_id, 'project' );
    $this->meta_box_screen = 'fluxus_portfolio';
    $this->meta_box_title = __( 'Project Media', 'fluxus' );
  }

  function enqueue_styles() {
    parent::enqueue_styles();
    wp_enqueue_style( 'wp-color-picker' );
  }

  function enqueue_scripts() {
    parent::enqueue_scripts();
    wp_enqueue_script(
      'slider-meta-box',
      get_template_directory_uri() . '/admin/project-media-meta-box/js/project-media-meta-box.js',
      array( 'media-meta-box', 'wp-color-picker' ),
      FLUXUS_VERSION,
      true
    );
  }

  static function item_defaults() {
    return array_merge(
      parent::item_defaults(),
      array(
        'featured' => false,
        'hideControls' => false,
        'autoplay' => false,
        'imageUrl' => null,
        'width' => null,
        'height' => null,
        'srcset' => null,
        'attachmentAlt' => '',
        'aspectRatio' => 16 / 9,
      )
    );
  }

  function items( $options = array() ) {
    $default_options = array( 'published' => null );
    $options = wp_parse_args( $options, $default_options );
    $return_only_published = $options['published'] === true;

    $data = $this->data_with_defaults( self::item_defaults() );

    if ( ! isset( $data['items'] ) ) {
      return array();
    }

    $items = array();
    foreach ( $data['items'] as $item ) {
      // Do not include unpublished items
      if ( $return_only_published && ( (int) $item['published'] !== 1 ) ) {
        continue;
      }

      // $image local variable is shared between iterations, make it null.
      $image = null;

      if ( $item['type'] === 'embed' ) {
        list( $item['width'], $item['height'] ) = fluxus_get_width_and_height_from_tag(
            $item['embed']
        );
      }

      if ( ! empty( $item['attachmentId'] ) ) {
        $meta = get_post_meta( $item['attachmentId'], '_wp_attachment_metadata', true );

        if ( $item['type'] == 'video' ) {
          $item['videoUrl'] = wp_get_attachment_url( $item['attachmentId'] );
          $item['width']    = $meta['width'];
          $item['height']   = $meta['height'];
          $item['mime']     = $meta['mime_type'];

          // Video attachment can have featured image, which will act as poster attachment.
          $item['posterAttachmentId'] = get_post_thumbnail_id( $item['attachmentId'] );
          if ( ! empty( $item['posterAttachmentId'] ) ) {
            $poster_image = wp_get_attachment_image_src(
              $item['posterAttachmentId'],
              FLUXUS_HD_IMAGE_SIZE
            );
            $item['imageUrl'] = $poster_image[0];
          }

        } elseif ( $item['type'] === 'image' ) {
          $image = wp_get_attachment_image_src( $item['attachmentId'], FLUXUS_HD_IMAGE_SIZE );
          if ( $image ) {
            $item['imageUrl'] = $image[0];
            $item['width']    = $image[1];
            $item['height']   = $image[2];
            $item['srcset']   = wp_calculate_image_srcset(
              array( $item['width'], $item['height'] ),
              $image[0],
              $meta,
              $item['attachmentId']
            );
          }

          // Use WP attachment alt text as alt text
          $item['attachmentAlt'] = get_post_meta(
            $item['attachmentId'],
            '_wp_attachment_image_alt',
            true
          );
        }
      }

      // Trim description
      $item['description'] = trim( $item['description'] );

      // Aspect ratio
      $has_width_and_height = is_numeric( $item['width'] ) &&
        is_numeric( $item['height'] )
        && $item['height'] !== 0;
      if ( $has_width_and_height ) {
        $item['aspectRatio'] = $item['width'] / $item['height'];
      }

      $items[$item['order']] = $item;
    }
    krsort( $items );

    return $items;
  }

  function get_featured_item() {
    $first_image_media = null;

    foreach ( $this->items() as $item ) {
      if ( ! $first_image_media && ( $item['type'] == 'image' ) ) {
        $first_image_media = $item;
      }

      if ( $item['featured'] ) {
        return $item;
      }
    }

    return $first_image_media;
  }

  protected function item_details_template() {
    $custom_content_position = add_query_arg(
      array( 'set-infobox-position' => 1 ),
      get_permalink( $this->post_id )
    );

    ?>
    <% if (type == 'embed') { %>
      <div class="control-group">
        <label><%- t('embed_code') %></label>
        <div class="control">
          <textarea name="embed" cols="30" rows="10"><%- embed %></textarea>
        </div>
        <div class="control-info"></div>
      </div>
    <% } %>
    <% if (type == 'embed' || type == 'video') { %>
      <div class="control-group">
        <label><%- t('loop_mode') %></label>
        <div class="control">
          <input type="checkbox" name="hideControls" value="1"<% if (hideControls) { print(' checked="checked"'); } %> />
        </div>
        <div class="control-info"><%- t('loop_mode_hint') %></div>
      </div>
      <% if (type == 'video') { %>
        <div class="control-group">
          <label><%- t('autoplay') %></label>
          <div class="control">
            <input type="checkbox" name="autoplay" value="1"<% if (autoplay || hideControls) { print(' checked="checked"'); } %><% if (hideControls) { print(' disabled="disabled"'); } %> />
          </div>
          <div class="control-info"><%- t('autoplay_hint') %></div>
        </div>
      <% } %>
    <% } %>
    <div class="control-group">
      <label><%- t('description') %></label>
      <div class="control">
        <textarea name="description" cols="30" rows="10"><%- description %></textarea>
      </div>
      <div class="control-info"></div>
    </div>
    <% if (type == 'image') { %>
      <div class="control-group">
        <label><%- t('featured') %></label>
        <div class="control">
          <input type="checkbox" name="featured" value="1"<% if (featured) { print(' checked="checked"'); } %> />
        </div>
        <div class="control-info"><%- t('featured_hint') %></div>
      </div>
    <% } %>
    <input type="hidden" name="attachmentId" value="<% if (typeof(attachmentId) != 'undefined') { print(attachmentId); } %>" />
    <?php
  }

  protected function translations() {
    return array_merge(parent::translations(), array(
      'title' => __( 'Title', 'fluxus' ),
      'title_hint' => __( 'Title to be displayed at the bottom of the image. You can use HTML to include links.', 'fluxus' ),
      'featured' => __( 'Featured', 'fluxus' ),
      'featured_hint' => __( 'Featured image will be used as thumbnail on Grid Portfolio and Horizontal Portfolio. Tip: You can feature unpublished image if you want to have a thumbnail that is now shown inside the project.', 'fluxus' ),
      'published_hint' => __( 'Not published items do not appear on project page.', 'fluxus' ),
      'loop_mode' => __( 'Loop mode', 'fluxus' ),
      'loop_mode_hint' => __( 'Hides player controls, mutes and autoplays video.', 'fluxus' ),
      'autoplay' => __( 'Autoplay', 'fluxus' ),
      'autoplay_hint' => __( 'Attempts to autoplay video.', 'fluxus' ),
    ));
  }
}
