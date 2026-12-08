<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
// Standalone smoke test; no WordPress or WooCommerce installation required.
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['wbsj_test_options'] = array();
$GLOBALS['wbsj_test_hooks'] = array();
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function absint( $value ) { return abs( (int) $value ); }
function wc_get_product( $id ) { return null; }
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['wbsj_test_options'] ) ? $GLOBALS['wbsj_test_options'][ $key ] : $default; }
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['wbsj_test_hooks'][] = array( 'action', $hook ); }
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['wbsj_test_hooks'][] = array( 'filter', $hook ); }
require dirname( __DIR__ ) . '/includes/class-woocommerce.php';

// WooCommerce absent: init must be silent and register no hooks.
WBSJ_ACC_WooCommerce::init();
if ( ! empty( $GLOBALS['wbsj_test_hooks'] ) ) { throw new RuntimeException( 'WooCommerce-absent init registered hooks.' ); }

// Auto Rial/Toman currency mapping.
$irr = WBSJ_ACC_WooCommerce::amount_to_rial( '123456.00', 'IRR' );
$irt = WBSJ_ACC_WooCommerce::amount_to_rial( '123.45', 'IRT' );
if ( 123456 !== $irr ) { throw new RuntimeException( 'IRR conversion failed.' ); }
if ( 1235 !== $irt ) { throw new RuntimeException( 'IRT conversion failed.' ); }
$unsupported = WBSJ_ACC_WooCommerce::amount_to_rial( '12.00', 'USD' );
if ( ! is_wp_error( $unsupported ) ) { throw new RuntimeException( 'Unknown currency was silently converted.' ); }

// Explicit override must win over the WooCommerce currency code.
$GLOBALS['wbsj_test_options']['wbsj_acc_woocommerce_settings'] = array( 'currency_mode' => 'toman' );
$override = WBSJ_ACC_WooCommerce::amount_to_rial( '10.5', 'USD' );
if ( 105 !== $override ) { throw new RuntimeException( 'Explicit Toman override failed.' ); }

// WooCommerce present: core order/product hooks should be registered.
eval( 'class WooCommerce {}' );
WBSJ_ACC_WooCommerce::init();
$hook_names = array_map( static function ( $row ) { return $row[1]; }, $GLOBALS['wbsj_test_hooks'] );
foreach ( array( 'woocommerce_payment_complete', 'woocommerce_update_product', 'wbsj_acc_wc_deferred_order_paid', 'wbsj_acc_invoice_issued', 'wbsj_acc_stock_document_posted', 'woocommerce_create_refund', 'woocommerce_order_refunded', 'woocommerce_order_action_wbsj_acc_retry_refund_sync', 'woocommerce_order_status_cancelled', 'woocommerce_order_status_refunded' ) as $required ) {
    if ( ! in_array( $required, $hook_names, true ) ) { throw new RuntimeException( 'Missing integration hook: ' . $required ); }
}

$source = file_get_contents( dirname( __DIR__ ) . '/includes/class-woocommerce.php' );
foreach ( array( '_wbsj_acc_invoice_uuid', '_wbsj_acc_payment_uuid', '_wbsj_acc_return_id', 'woocommerce_order_action_wbsj_acc_retry_invoice_sync', 'woocommerce_order_action_wbsj_acc_retry_refund_sync', 'wbsj_acc_save_woocommerce_settings', 'sync_refund_payments', 'build_refund_return_payload', 'ORDER_TERMINAL_STATE_META', 'ORDER_COUPON_SUMMARY_META', 'build_coupon_summary', 'cancelled_after_invoice_review', 'WC-REFUND-' ) as $token ) {
    if ( false === strpos( $source, $token ) ) { throw new RuntimeException( 'Missing integration contract: ' . $token ); }
}
$defaults = WBSJ_ACC_WooCommerce::settings();
if ( empty( $defaults['sync_refunds'] ) || empty( $defaults['sync_refund_payments'] ) ) { throw new RuntimeException( 'WooCommerce refund sync defaults are not enabled.' ); }
echo "WooCommerce integration smoke tests passed.\n";
