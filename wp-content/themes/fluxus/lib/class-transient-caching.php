<?php

/**
 * Usage:
 *
 * TransientCaching::fetch( $key )
 *   If $key is found in transient cache, then the value will be returned,
 *   otherwise a $method_name will be called to calculate the data and store it to cache.
 */
class TransientCaching {

  static function fetch( $key, $args = array(), $expiration = 0, $method_name = null ) {
    $value = get_transient( $key );

    // If cache doesn't exist, then let's populate it by calling appropriate method.
    if ( false === $value ) {
      if ( !$method_name ) {
        $method_name = "store_cache_{$key}";
      }

      if ( is_callable( $method_name ) ) {
        $value = call_user_func_array( $method_name, $args );
        set_transient( $key, $value, $expiration );
      }
    }

    return $value;
  }

}
