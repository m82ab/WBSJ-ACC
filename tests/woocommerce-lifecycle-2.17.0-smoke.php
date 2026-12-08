<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
// Standalone lifecycle tests; no WordPress/WooCommerce installation required.
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['wbsj_test_options'] = array( 'wbsj_acc_woocommerce_settings' => array( 'enabled' => 1, 'currency_mode' => 'auto' ) );
$GLOBALS['wbsj_test_hooks'] = array();
function get_option( $key, $default = false ) { return array_key_exists( $key, $GLOBALS['wbsj_test_options'] ) ? $GLOBALS['wbsj_test_options'][ $key ] : $default; }
function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['wbsj_test_hooks'][] = array( 'action', $hook ); }
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) { $GLOBALS['wbsj_test_hooks'][] = array( 'filter', $hook ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function current_time( $type ) { return '2026-12-04 00:00:00'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_schedule_single_event( $time, $hook, $args = array() ) { $GLOBALS['scheduled'][] = array( $time, $hook, $args ); }
function wc_get_order( $id ) { return $GLOBALS['orders'][ absint( $id ) ] ?? false; }
function wc_get_product( $id ) { return false; }
class WP_Error {
    private $code; private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
class WBSJ_ACC_Services { public static $logs = array(); public static function log( $event, $type, $id, $message ) { self::$logs[] = array( $event, $type, $id, $message ); } }
class FakeRefund { private $meta; public function __construct( $status ) { $this->meta = array( WBSJ_ACC_WooCommerce::REFUND_STATUS_META => $status ); } public function get_meta( $key, $single = true ) { return $this->meta[ $key ] ?? ''; } }
class FakeOrder {
    public $id; public $status; public $total; public $refunded; public $invoice; public $refunds; public $meta = array(); public $notes = array(); public $save_count = 0; public $paid = true;
    public function __construct( $id, $status, $total, $refunded = 0, $invoice = 0, $refunds = array() ) { $this->id=$id; $this->status=$status; $this->total=$total; $this->refunded=$refunded; $this->invoice=$invoice; $this->refunds=$refunds; if ( $invoice ) $this->meta[ WBSJ_ACC_WooCommerce::ORDER_INVOICE_META ]=$invoice; }
    public function get_id() { return $this->id; }
    public function get_status() { return $this->status; }
    public function get_total() { return $this->total; }
    public function get_total_refunded() { return $this->refunded; }
    public function get_refunds() { return $this->refunds; }
    public function get_meta( $key, $single = true ) { return $this->meta[$key] ?? ''; }
    public function update_meta_data( $key, $value ) { $this->meta[$key]=$value; }
    public function delete_meta_data( $key ) { unset($this->meta[$key]); }
    public function add_order_note( $note ) { $this->notes[]=$note; }
    public function save() { $this->save_count++; }
    public function is_paid() { return $this->paid; }
    public function get_date_paid() { return (object) array( 'date' => function(){ return '2026-12-04'; } ); }
}
require dirname( __DIR__ ) . '/includes/class-woocommerce.php';

// Cancel before invoice: no accounting artifacts are created.
$o1 = new FakeOrder( 1, 'cancelled', 100, 0, 0 );
$state = WBSJ_ACC_WooCommerce::on_order_cancelled( 1, $o1 );
if ( 'cancelled_before_invoice' !== $state || 1 !== count( $o1->notes ) ) { throw new RuntimeException( 'Cancellation before invoice failed.' ); }
WBSJ_ACC_WooCommerce::on_order_cancelled( 1, $o1 );
if ( 1 !== count( $o1->notes ) ) { throw new RuntimeException( 'Duplicate cancellation note was not suppressed.' ); }

// Paid invoice cancelled without Refund: keep the invoice and flag manual review.
$o2 = new FakeOrder( 2, 'cancelled', 100, 0, 77 );
$state = WBSJ_ACC_WooCommerce::on_order_cancelled( 2, $o2 );
if ( 'cancelled_after_invoice_review' !== $state || 'cancelled_after_invoice_review' !== $o2->get_meta( WBSJ_ACC_WooCommerce::ORDER_STATUS_META ) ) { throw new RuntimeException( 'Post-invoice cancellation safety failed.' ); }
if ( strpos( $o2->get_meta( WBSJ_ACC_WooCommerce::ORDER_ERROR_META ), 'Refund' ) === false ) { throw new RuntimeException( 'Cancellation review guidance missing.' ); }

// Full refund only counts as recorded when all WBSJ return states are recorded.
$o3 = new FakeOrder( 3, 'refunded', 100, 100, 78, array( new FakeRefund( 'synced' ) ) );
$state = WBSJ_ACC_WooCommerce::on_order_refunded_status( 3, $o3 );
if ( 'refunded_fully_recorded' !== $state ) { throw new RuntimeException( 'Full-refund recorded state failed.' ); }
$o4 = new FakeOrder( 4, 'cancelled', 100, 25, 79, array( new FakeRefund( 'synced' ) ) );
$state = WBSJ_ACC_WooCommerce::on_order_cancelled( 4, $o4 );
if ( 'cancelled_partial_refund_review' !== $state ) { throw new RuntimeException( 'Partial refund state failed.' ); }
$o5 = new FakeOrder( 5, 'refunded', 100, 100, 80, array( new FakeRefund( 'error' ) ) );
$state = WBSJ_ACC_WooCommerce::on_order_refunded_status( 5, $o5 );
if ( 'refunded_fully_pending_sync' !== $state ) { throw new RuntimeException( 'Pending full refund state failed.' ); }

// Reopening an order clears the terminal marker without touching invoice IDs.
$o6 = new FakeOrder( 6, 'processing', 100, 0, 81 );
$o6->update_meta_data( WBSJ_ACC_WooCommerce::ORDER_TERMINAL_STATE_META, 'cancelled_after_invoice_review' );
$o6->update_meta_data( WBSJ_ACC_WooCommerce::ORDER_STATUS_META, 'cancelled_after_invoice_review' );
WBSJ_ACC_WooCommerce::on_order_status_paid( 6, $o6 );
if ( $o6->get_meta( WBSJ_ACC_WooCommerce::ORDER_TERMINAL_STATE_META ) || $o6->get_meta( WBSJ_ACC_WooCommerce::ORDER_STATUS_META ) ) { throw new RuntimeException( 'Reopened order lifecycle marker was not cleared.' ); }
if ( 81 !== absint( $o6->get_meta( WBSJ_ACC_WooCommerce::ORDER_INVOICE_META ) ) ) { throw new RuntimeException( 'Reopening changed the existing invoice link.' ); }

// Coupon summary is informational and does not change order/invoice totals.
class FakeCouponOrder { public function get_coupon_codes(){return array('WELCOME10','WELCOME10','SHIPFREE');} public function get_currency(){return 'IRT';} public function get_discount_total(){return '12.50';} public function get_discount_tax(){return '1.25';} }
$method = new ReflectionMethod( 'WBSJ_ACC_WooCommerce', 'build_coupon_summary' );
$method->setAccessible( true );
$summary = $method->invoke( null, new FakeCouponOrder(), 'toman' );
if ( is_wp_error( $summary ) || array( 'WELCOME10', 'SHIPFREE' ) !== $summary['codes'] || 125 !== $summary['discount_rial'] || 13 !== $summary['discount_tax_rial'] ) { throw new RuntimeException( 'Coupon audit summary failed.' ); }

// Required lifecycle hooks are registered when WooCommerce is active.
eval( 'class WooCommerce {}' );
WBSJ_ACC_WooCommerce::init();
$hooks = array_map( static function($row){return $row[1];}, $GLOBALS['wbsj_test_hooks'] );
foreach ( array( 'woocommerce_order_status_cancelled', 'woocommerce_order_status_refunded' ) as $hook ) {
    if ( ! in_array( $hook, $hooks, true ) ) { throw new RuntimeException( 'Missing lifecycle hook: ' . $hook ); }
}
echo "WooCommerce lifecycle smoke tests passed.\n";
