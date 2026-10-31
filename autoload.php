<?php
/**
 * Runtime PSR-4 loader. Composer is not needed on the merchant's host.
 *
 * @package Syzerma
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
spl_autoload_register(
 static function ( $class ) {
  $prefix = 'Syzerma\\';
  if ( 0 !== strpos( $class, $prefix ) ) { return; }
  $relative = substr( $class, strlen( $prefix ) );
  if ( ! preg_match( '/^[A-Za-z0-9_\\\\]+$/D', $relative ) ) { return; }
  $file = __DIR__ . '/src/' . str_replace( '\\', '/', $relative ) . '.php';
  if ( is_file( $file ) ) { require_once $file; }
 }
);
