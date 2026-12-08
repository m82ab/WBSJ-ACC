<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
// Pure logic smoke test; no WordPress or WooCommerce installation required.
if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        public function __construct( $code = '', $message = '' ) {}
    }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function absint( $value ) { return abs( (int) $value ); }
function get_option( $key, $default = false ) { return $default; }
function wc_get_product( $id ) { return null; }
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-woocommerce.php';

$before = array( 'requested' => 2, 'reduced_before' => 2, 'restocked_before' => 0 );
if ( 1.0 !== WBSJ_ACC_WooCommerce::actual_restocked_quantity( $before, 1, 1 ) ) {
    throw new RuntimeException( 'Partial WooCommerce restock delta was not detected.' );
}
if ( 0.0 !== WBSJ_ACC_WooCommerce::actual_restocked_quantity( $before, 0, 2 ) ) {
    throw new RuntimeException( 'A restock veto/failure was incorrectly treated as stock restoration.' );
}
if ( 1.0 !== WBSJ_ACC_WooCommerce::actual_restocked_quantity( $before, 3, 1 ) ) {
    throw new RuntimeException( 'Restock delta was not capped to the refund quantity.' );
}
if ( 0.0 !== WBSJ_ACC_WooCommerce::actual_restocked_quantity( array(), 1, 1 ) ) {
    throw new RuntimeException( 'Missing snapshot must not restore stock.' );
}
echo "WooCommerce refund restock delta tests passed (4 cases).\n";
