<?php

class MediaMetaBox {
  protected $namespace = '';
  protected $post_id = null;
  public $meta_box_screen = 'page';
  public $meta_box_title = '';

  function __construct( $post_id, $namespace ) {
    $this->post_id = $post_id;
    $this->namespace = "{$namespace}-media-meta-box";
    $this->meta_box_screen = 'page';
    $this->meta_box_title = __( 'Page Media', 'fluxus' );
  }

  function initialize_admin() {
    $this->enqueue_scripts();
    $this->enqueue_styles();

    $this->add_meta_box(
      $this->namespace,
      $this->meta_box_title,
      array( $this, 'meta_box_contents' )
    );

    add_action( 'save_post', array( $this, 'save_post' ) );
  }

  function enqueue_scripts() {
    wp_enqueue_media();
    wp_enqueue_editor();
    wp_enqueue_script(
      'media-meta-box',
      get_template_directory_uri() . '/admin/media-meta-box/js/media-meta-box.js',
      array( 'jquery', 'jquery-ui-draggable', 'jquery-ui-sortable', 'backbone' ),
      FLUXUS_VERSION,
      true
    );
    wp_localize_script( 'media-meta-box', 'mediaMetaBoxTranslations', $this->translations() );
  }

  function enqueue_styles() {
    wp_enqueue_style(
      'fluxus-wp-admin-slider',
      get_template_directory_uri() . '/admin/media-meta-box/css/media-meta-box.css',
      null,
      FLUXUS_VERSION
    );
  }

  function data() {
    return get_post_meta( $this->post_id, $this->data_input_name(), true );
  }

  /**
   * We need to pass $defaults instead of using self::item_defaults
   * because when called from child class self refers to MediaMetaBox
   * and not the child class.
   */
  function data_with_defaults( $item_defaults ) {
    $data = $this->data();

    if ( isset( $data[ 'items' ] ) ) {
      foreach ( $data[ 'items' ] as $key => $item ) {
        $data[ 'items' ][ $key ] = array_merge(
          $item_defaults,
          $item
        );
      }
    }

    return $data;
  }

  function data_input_name() {
    return $this->namespace . '-data';
  }

  protected function add_meta_box( $id, $title, $callback, $context = 'advanced', $priority = 'default', $callback_args = null ) {
    add_meta_box(
      $id,
      $title,
      $callback,
      $this->meta_box_screen,
      $context,
      $priority,
      $callback_args
    );
  }

  function meta_box_contents() { ?>
    <input type="hidden" name="<?php echo esc_attr( $this->data_input_name() ) ?>" class="js-data-input" value="<?php echo esc_attr( json_encode( $this->data() ) ); ?>" />
    <div class="intheme-media-meta-box">
      <div class="intheme-media-meta-box-list-controls">
        <button type="button" class="button js-button-add-item" data-type="media">
          <?php _e( 'Add Media', 'fluxus' ); ?>
        </button>
        <button type="button" class="button js-button-add-item" data-type="embed">
          <?php _e( 'Add Embed Code', 'fluxus' ); ?>
        </button>
      </div>
      <div class="intheme-media-meta-box-items-container"></div>
    </div>
    <?php
    $this->item_template();
  }

  protected function translations() {
    return array(
      'image'           => __( 'Image', 'fluxus' ),
      'video'           => __( 'Video', 'fluxus' ),
      'embed'           => __( 'Embed', 'fluxus' ),
      'change_image'    => __( 'Change image', 'fluxus' ),
      'change_video'    => __( 'Change video', 'fluxus' ),
      'edit_details'    => __( 'Edit details »', 'fluxus' ),
      'hide_details'    => __( 'Hide details «', 'fluxus' ),
      'featured'        => __( 'Featured', 'fluxus' ),
      'featured_info'   => __( 'Featured item is used to represent the project on horizontal and grid portfolios.', 'fluxus' ),
      'description'     => __( 'Description', 'fluxus' ),
      'close'           => __( 'Close', 'fluxus' ),
      'remove'          => __( 'Remove', 'fluxus' ),
      'published'       => __( 'Published', 'fluxus' ),
      'published_info'  => __( 'Only published items appear on website.', 'fluxus' ),
      'not_published'   => __( 'Not published', 'fluxus' ),
      'published'       => __( 'Published', 'fluxus' ),
      'embed_code'      => __( 'Embed code', 'fluxus' ),
      'remove'          => __( 'Remove', 'fluxus' ),
      'unknown_format'  => __( 'Unknown format', 'fluxus' ),
    );
  }

  protected function item_template() {
    ?>
      <script type="text/template" class="item-template">
        <div class="item-overview">
          <div class="media-preview" style="background-image: url(<%- thumbnailUrl %>);">
            <div class="spinner"></div>
          </div>
          <div class="details">
            <div class="item-type">
              <span>
                <%- t(type) || t('unknown_format') %>
              </span>
              <% if (published != '1') { %>
                <span class="unpublished">&mdash; <%- t('not_published') %></span>
              <% } else { %>
                <span class="published">&mdash; <%- t('published') %></span>
              <% } %>
              <% if ((type == 'image') && (featured == '1')) { %>
                <span class="published">&mdash; <%- t('featured') %></span>
              <% } %>
            </div>
            <div class="item-info">
              <div class="item-filename"><%= filename %></div>
              <% if (description && description.length > 0) { %>
                <div class="item-description"><%- (wp.oldEditor || wp.editor).removep(description) %></div>
              <% } %>
            </div>
            <div class="item-actions">
              <a href="#" class="btn-toggle-details">
                <span class="edit-details"><%- t('edit_details') %></span>
                <span class="hide-details"><%- t('hide_details') %></span>
              </a>
            </div>
            <div class="drag-icon"></div>
          </div>
        </div>
        <div class="item-details">
          <?php
            echo $this->item_details_template();
          ?>
          <div class="control-group">
            <label><%- t('published') %></label>
            <div class="control">
              <input type="checkbox" name="published" value="1"<% if (published == '1') { print(' checked="checked"'); } %> />
            </div>
            <div class="control-info"><%- t('published_info') %></div>
          </div>
          <div class="control-group">
            <label>&nbsp;</label>
            <button type="button" class="js-collapse button button-primary"><%- t('close') %></button>
            <a href="#" class="js-remove secondary-action link-danger"><%- t('remove') %></a>
            <a href="#" class="js-change-media secondary-action"><%- t('change_' + type) %></a>
          </div>
          <input type="hidden" name="id" value="<% if (typeof(id) != 'undefined') { print(id); } %>" />
        </div>
      </script>
    <?php
  }

  protected function item_details_template() {
    ?>
    <% if (type == 'image') { %>
      <div class="control-group">
        <label><%- t('description') %></label>
        <div class="control">
          <textarea name="description" cols="30" rows="10"><%- description %></textarea>
        </div>
        <div class="control-info"></div>
      </div>
    <% } %>
    <% if (type == 'video') { %>
      <div class="control-group">
        <label><%- t('embed_code') %></label>
        <div class="control">
          <textarea name="embed" cols="30" rows="10"><%- embed %></textarea>
        </div>
        <div class="control-info"></div>
      </div>
    <% } %>
    <?php
  }

  function save( $data ) {
    return update_post_meta( $this->post_id, $this->data_input_name(), $data );
  }

  function save_post( $post_id ) {
    if ( ! it_check_save_action( $post_id, 'page' ) ) {
      return $post_id;
    }

    $data = json_decode( stripslashes( $_POST[ $this->data_input_name() ] ), true );

    if ( is_array( $data ) ) {
      update_post_meta( $post_id, $this->data_input_name(), $data );
    }
  }

  static function item_defaults() {
    return array(
      'thumbnailUrl' => '',
      'description' => '',
      'embed' => '',
      'embedId' => '',
      'embedType' => '',
      'type' => '',
      'published' => '',
      'filename' => '',
      'order' => 1
    );
  }
}
