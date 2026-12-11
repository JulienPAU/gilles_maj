<?php

require_once FLUXUS_ADMIN_DIR . '/media-meta-box/class-media-meta-box.php';

class SliderMetaBox extends MediaMetaBox {
  function __construct( $post_id ) {
    parent::__construct( $post_id, 'slider' );
  }

  function enqueue_styles() {
    parent::enqueue_styles();
    wp_enqueue_style( 'wp-color-picker' );
  }

  function enqueue_scripts() {
    parent::enqueue_scripts();
    wp_enqueue_script(
      'slider-meta-box',
      get_template_directory_uri() . '/admin/slider-meta-box/js/slider-meta-box.js',
      array( 'media-meta-box', 'wp-color-picker' ),
      FLUXUS_VERSION,
      true
    );
  }

  function meta_box_contents() {
    parent::meta_box_contents();
    $portfolio_items = fluxus_query_portfolio( array( 'post_status' => '' ) );
    $projects = array();
    foreach ( $portfolio_items as $item ) {
      $projects[ $item->ID ] = $item->post_title;
    }
    ?>
    <script>
      window.fluxusPortfolioProjects = <?php echo json_encode( $projects ); ?>;
    </script>
    <?php
  }

  function slides( $options = array() ) {
    $defaults = array( 'published' => null );
    $options = wp_parse_args( $options, $defaults );
    $data = $this->data_with_defaults( self::item_defaults() );
    $slides = array();

    if ( isset( $data[ 'items' ] ) ) {
      foreach ( $data[ 'items' ] as $slide ) {
        if ( $options[ 'published' ] === true ) {
          if ( $slide[ 'published' ] != 1 ) {
            continue;
          }
        }
        $image = null; // $image local variable is shared between iterations, make it null.

        if ( $slide[ 'embed' ] && ! $slide[ 'backgroundVideo' ] ) {
          $slide[ 'type' ] = 'raw-embed';
          $slide[ 'cropping' ] = 'fit';
        }

        if ( $slide[ 'type' ] !== 'raw-embed' ) {
          if ( ! empty( $slide[ 'attachmentId' ] ) ) {
            $slide[ 'mime' ] = get_post_mime_type( $slide[ 'attachmentId' ] );

            if ( $slide['type'] == 'video' ) {
              $slide[ 'videoUrl' ] = wp_get_attachment_url( $slide[ 'attachmentId' ] );
              $featured_image_id = get_post_thumbnail_id( $slide[ 'attachmentId' ] );
              if ( $featured_image_id ) {
                $image = wp_get_attachment_image_src( $featured_image_id, FLUXUS_HD_IMAGE_SIZE );
              }
            } else {
              $image = wp_get_attachment_image_src( $slide[ 'attachmentId' ], FLUXUS_HD_IMAGE_SIZE );
            }
          }

          if ( ! empty( $slide[ 'posterAttachmentId' ] ) ) {
            $image = wp_get_attachment_image_src( $slide[ 'posterAttachmentId' ], FLUXUS_HD_IMAGE_SIZE );
          }

          if ( $image ) {
            $slide[ 'imageUrl' ] = $image[ 0 ];

            if ( is_numeric( $image[ 1 ] ) && is_numeric( $image[ 1 ] ) && $image[ 2 ] > 0 ) {
              $slide[ 'aspect' ] = $image[ 1 ] / $image[ 2 ];
            }
          }

          $slide[ 'url' ] = $slide[ 'buttonCustomUrl' ];
          if ( empty( $slide['url'] ) && ! empty( $slide[ 'buttonProjectId' ] ) ) {
            $slide[ 'url' ] = get_permalink( $slide[ 'buttonProjectId' ] );
          }
        }

        $slides[ $slide[ 'order' ] ] = $slide;
      }
      krsort( $slides );
    }

    return $slides;
  }

  /**
   *  Protected & Private
   */
  protected function add_meta_box( $id, $title, $callback, $context = 'advanced', $priority = 'default', $callback_args = null ) {
    $title = __( 'Slider Media', 'fluxus' );
    parent::add_meta_box( $id, $title, $callback, $context, $priority, $callback_args );
  }

  protected function item_details_template() {
    $custom_content_position = add_query_arg(
      array( 'set-infobox-position' => 1 ),
      get_permalink( $this->post_id )
    );

    return <<<JSTEMPLATE
      <% if (type == 'embed') { %>
        <h3><%- t('embed_options') %></h3>
        <div class="control-group">
          <label><%- t('embed_code') %></label>
          <div class="control">
            <textarea name="embed" cols="30" rows="10"><%- embed %></textarea>
          </div>
          <div class="control-info"></div>
        </div>
        <div class="control-group">
          <label><%- t('background_video') %></label>
          <div class="control">
            <input type="checkbox" name="backgroundVideo" value="1"<% if (backgroundVideo) { print(' checked="checked"'); } %> />
          </div>
          <div class="control-info"><%- t('background_video_hint') %></div>
        </div>
      <% } %>
      <% if (!backgroundVideo) { %>
        <div class="control-group">
          <label>Padding color</label>
          <div class="control">
            <input class="js-color-picker" name="padding_color" value="<%- padding_color %>" />
          </div>
          <div class="control-info"></div>
        </div>
      <% } %>
      <div <% if (!backgroundVideo) { print('class="intheme-media-box-item-group--hidden"'); } %>">
        <h3><%- t('content') %></h3>
        <div class="control-group">
          <label><%- t('title') %></label>
          <div class="control">
            <input type="text" name="title" value="<%- title %>" />
          </div>
          <div class="control-info"></div>
        </div>
        <div class="control-group">
          <label><%- t('subtitle') %></label>
          <div class="control">
            <input type="text" name="subtitle" value="<%- subtitle %>" />
          </div>
          <div class="control-info"></div>
        </div>
        <div class="control-group">
          <label><%- t('content') %></label>
          <div class="control control--wide js-intheme-editor-container">
            <textarea name="description" class="textarea--blended"><%- description %></textarea>
          </div>
        </div>
        <h3><%- t('button_configuration') %></h3>
        <div class="control-group">
          <label><%- t('button_label') %></label>
          <div class="control">
            <input type="text" name="buttonLabel" value="<%- buttonLabel %>" />
          </div>
          <div class="control-info"></div>
        </div>
        <div class="control-group">
          <label><%- t('link_to_project') %></label>
          <div class="control">
            <select name="buttonProjectId">
              <option value=""></option>
              <% _.each(projects, function (projectName, projectId) { %>
                <% var selected = projectId == buttonProjectId ? ' selected="selected"' : '' %>
                <option value="<%- projectId %>" <%- selected %>><%- projectName %></option>
              <% }) %>
            </select>
          </div>
          <div class="control-info"></div>
        </div>
        <div class="control-group">
          <label><%- t('custom_url') %></label>
          <div class="control">
            <input type="text" name="buttonCustomUrl" value="<%- buttonCustomUrl %>" />
          </div>
          <div class="control-info"><%- t('custom_url_description') %></div>
        </div>
        <h3><%- t('appearance') %></h3>
        <div class="control-group">
          <label><%- t('text_color') %></label>
          <div class="control">
            <select name="textColor">
              <option value="dark" <% if (textColor == 'dark') { %> selected="selected" <% } %>><%- t('dark') %></option>
              <option value="light" <% if (textColor == 'light') { %> selected="selected" <% } %>><%- t('light') %></option>
            </select>
          </div>
          <div class="control-info"><%- t('text_color_description') %></div>
        </div>
        <div class="control-group">
          <label><%- t('content_style') %></label>
          <div class="control">
            <select name="contentStyle">
              <option value="" <% if (contentStyle == '') { %> selected="selected" <% } %>><%- t('default') %></option>
              <option value="left-aligned" <% if (contentStyle == 'left-aligned') { %> selected="selected" <% } %>><%- t('left_aligned') %></option>
            </select>
          </div>
        </div>
        <div class="control-group">
          <label><%- t('content_position') %></label>
          <div class="control">
            <select name="contentPosition">
              <option value="center" <% if (contentPosition == 'center') { %> selected="selected" <% } %>><%- t('center') %></option>
              <option value="custom" <% if (contentPosition != 'center') { %> selected="selected" <% } %> data-label="<%- t('custom') %>">
                <%- t('custom') %>
              </option>
            </select>
          </div>
          <div class="control-info">
            <a href="{$custom_content_position}" class="js-set-content-position"><b><%- t('set_position_manually') %></b></a>
            <br>
            <%- t('set_position_manually_hint') %>
          </div>
        </div>
        <div class="control-group">
          <label><%- t('fill_mode') %></label>
          <div class="control">
            <select name="cropping">
              <option value="top center" <% if (cropping == 'top center') { %> selected="selected" <% } %>><%- t('crop_bottom') %></option>
              <option value="center center" <% if (cropping == 'center center') { %> selected="selected" <% } %>><%- t('crop_top_bottom') %></option>
              <option value="bottom center" <% if (cropping == 'bottom center') { %> selected="selected" <% } %>><%- t('crop_top') %></option>
              <option value="fit" <% if (cropping == 'fit') { %> selected="selected" <% } %>><%- t('fit') %></option>
            </select>
          </div>
          <div class="control-info"></div>
        </div>
        <% if (cropping == 'fit') { %>
          <div class="control-group">
            <label>Padding color</label>
            <div class="control">
              <input class="js-color-picker" name="padding_color" value="<%- padding_color %>" />
            </div>
            <div class="control-info"></div>
          </div>
        <% } %>
        <div class="control-group">
          <label><%- t('overlay') %></label>
          <div class="control">
            <select name="overlay">
              <option value="" <% if (overlay == '') { %> selected="selected" <% } %>><%- t('none') %></option>
              <option value="dark" <% if (overlay == 'dark') { %> selected="selected" <% } %>><%- t('dark') %></option>
              <option value="dark_2" <% if (overlay == 'dark_2') { %> selected="selected" <% } %>><%- t('more_dark') %></option>
              <option value="dark_under_content" <% if (overlay == 'dark_under_content') { %> selected="selected" <% } %>><%- t('dark_under_content') %></option>
              <option value="dark_solid_under_content" <% if (overlay == 'dark_solid_under_content') { %> selected="selected" <% } %>><%- t('dark_solid_under_content') %></option>
              <option value="light" <% if (overlay == 'light') { %> selected="selected" <% } %>><%- t('light') %></option>
              <option value="light_2" <% if (overlay == 'light_2') { %> selected="selected" <% } %>><%- t('more_light') %></option>
              <option value="light_under_content" <% if (overlay == 'light_under_content') { %> selected="selected" <% } %>><%- t('light_under_content') %></option>
              <option value="light_solid_under_content" <% if (overlay == 'light_solid_under_content') { %> selected="selected" <% } %>><%- t('light_solid_under_content') %></option>
            </select>
          </div>
        </div>
      </div>
      <input type="hidden" name="attachmentId" value="<% if (typeof(attachmentId) != 'undefined') { print(attachmentId); } %>" />
      <input type="hidden" name="left" value="<%- left %>" />
      <input type="hidden" name="right" value="<%- right %>" />
      <input type="hidden" name="top" value="<%- top %>" />
      <input type="hidden" name="bottom" value="<%- bottom %>" />
      <input type="hidden" name="anchor" value="<%- anchor %>" />
      <input type="hidden" name="autoAnchor" value="<%- autoAnchor %>" />
JSTEMPLATE;
  }

  protected function translations() {
    return array_merge(parent::translations(), array(
      'title'                      => __( 'Title', 'fluxus' ),
      'subtitle'                   => __( 'Subtitle', 'fluxus' ),
      'content'                    => __( 'Content', 'fluxus' ),
      'button_configuration'       => __( 'Button Settings', 'fluxus' ),
      'button_label'               => __( 'Button Label', 'fluxus' ),
      'link_to_project'            => __( 'Link to project', 'fluxus' ),
      'custom_url'                 => __( 'Custom URL', 'fluxus' ),
      'custom_url_description'     => __( 'If custom URL is provided then "Link to project" setting is ignored.', 'fluxus' ),
      'appearance'                 => __( 'Appearance', 'fluxus' ),
      'text_color'                 => __( 'Text color', 'fluxus' ),
      'text_color_description'     => __( 'Choose one that contrasts well with background image.', 'fluxus' ),
      'content_style'              => __( 'Style', 'fluxus' ),
      'default'                    => __( 'Default', 'fluxus' ),
      'left_aligned'               => __( 'Aligned to left', 'fluxus' ),
      'content_position'           => __( 'Content position & size', 'fluxus' ),
      'set_position_manually'      => __( 'Configure custom position & size', 'fluxus' ),
      'set_position_manually_hint' => __( 'Note that any unsaved changes will not be visible when setting custom position.', 'fluxus' ),
      'fill_mode'                  => __( 'Fill mode', 'fluxus' ),
      'overlay'                    => __( 'Background overlay', 'fluxus' ),
      'center'                     => __( 'Center', 'fluxus' ),
      'custom'                     => __( 'Custom', 'fluxus' ),
      'crop_bottom'                => __( 'Crop bottom', 'fluxus' ),
      'crop_top_bottom'            => __( 'Crop top and bottom', 'fluxus' ),
      'crop_top'                   => __( 'Crop top', 'fluxus' ),
      'fit'                        => __( 'Fit (padding will appear)', 'fluxus' ),
      'dark'                       => __( 'Dark', 'fluxus' ),
      'more_dark'                  => __( 'Dark (x2)', 'fluxus' ),
      'dark_under_content'         => __( 'Dark (under content only)', 'fluxus' ),
      'dark_solid_under_content'   => __( 'Dark (solid, under under only)', 'fluxus' ),
      'light'                      => __( 'Light', 'fluxus' ),
      'more_light'                 => __( 'Light (x2)', 'fluxus' ),
      'light_under_content'        => __( 'Light (under content only)', 'fluxus' ),
      'light_solid_under_content'  => __( 'Light (solid, under content only)', 'fluxus' ),
      'embed_options'              => __( 'Embed Options', 'fluxus' ),
      'background_video'           => __( 'Use as background video', 'fluxus' ),
      'background_video_hint'      => __( 'Disable if you want to show your embed code as is. This will prevent any other options.', 'fluxus' ),
      'select_image'               => __( 'Select image', 'fluxus' ),
      'remove_image'               => __( 'Remove image', 'fluxus' ),
      'poster'                     => __( 'Poster image', 'fluxus' ),
      'poster_hint'                => __( 'Image shown when video cannot be played. On iOS YouTube and Vimeo poster image will be shown because videos cannot be autoplayed. Poster image is also shown while video is loading.', 'fluxus' ),
      'none'                       => __( 'None', 'fluxus' ),
    ));
  }

  static function item_defaults() {
    return array_merge(
      parent::item_defaults(),
      array(
        'buttonCustomUrl' => '',
        'subtitle' => '',
      )
    );
  }
}
