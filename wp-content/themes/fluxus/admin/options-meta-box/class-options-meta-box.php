<?php

require_once dirname(__FILE__) . '/class-options-meta-box-input.php';

class OptionsMetaBox {
  protected $namespace = '';
  protected $post_id = null;

  function __construct( $post_id, $namespace ) {
    $this->post_id = $post_id;
    $this->namespace = "{$namespace}-media-meta-box";
  }

  function meta_box_options() {
    return array(
      'id'       => "options-{$this->namespace}",
      'title'    => __( 'Options', 'fluxus' ),
      'callback' => array( $this, 'render' ),
      'screen'   => 'page',
      'context'  => 'advanced',
      'priority' => 'default'
    );
  }

  function initialize_admin() {
    $meta_box_options = $this->meta_box_options();

    add_meta_box(
      $meta_box_options['id'],
      $meta_box_options['title'],
      $meta_box_options['callback'],
      $meta_box_options['screen'],
      $meta_box_options['context'],
      $meta_box_options['priority']
    );

    add_action( 'save_post', array( $this, 'save_post' ) );
  }

  function inputs() {
    return array();
  }

  function data() {
    $data = array();
    foreach ( $this->inputs() as $input ) {
      $data[ $input->id ] = $input->value;
    }
    return $data;
  }

  function translation( $key ) {
    $translations = $this->translations();
    return $translations[ $key ];
  }

  protected function translations() {
    return array();
  }

  /*
   * Override in child class.
   */
  function contents() {
    $html = '<div class="fluxus-meta-container">';
    $inputs = $this->inputs();
    if ( count( $inputs ) === 0 ) {
      $html = __( 'No options specified.', 'fluxus' );
    } else {
      foreach ( $this->inputs() as $input ) {
        $html .= $input->render();
      }
    }
    $html .= '</div>';
    return $html;
  }

  function render() {
    $inputs = $this->inputs();
    ?>
    <div class="fluxus-meta-container">
      <?php

      if ( count( $inputs ) === 0 ) {
        echo __( 'No options specified.', 'fluxus' );
      } else {
        foreach ( $this->inputs() as $input ) {
          $input->render();
        }
      }

      ?>
    </div>
    <?php
  }

  function save_post( $post_id ) {
    if ( ! it_check_save_action( $post_id, 'page' ) ) {
      return $post_id;
    }

    foreach ( $this->inputs() as $input ) {
      $value = $_POST[ $input->name ];
      if ( ( $input->type === 'checkbox' ) && ( $value === null ) ) {
        $value = false;
      }
      update_post_meta( $post_id, $input->id, $value );
    }
  }
}
