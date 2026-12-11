<?php
/**
 * Functions that make Fluxus comatible with older Wordpress versions
 */

if ( ! function_exists( 'wp_body_open' ) ) {
  function wp_body_open() {
    do_action( 'wp_body_open' );
  }
}
