<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Runtime smoke test for the customer statement renderer using a small WordPress/WPDB stub.
 * Run: php customer-statement-2.23.14-smoke.php all|goods|payments
 */
define( 'ABSPATH', __DIR__ . '/' );

function current_user_can( $cap ) { return 'wbsj_acc_contacts' === $cap; }
function wp_unslash( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function check_admin_referer( $action ) { return true; }
function is_wp_error( $value ) { return false; }
function esc_html( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $value ) { return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' ); }
function number_format_i18n( $value, $decimals = 0 ) { return number_format( (float) $value, $decimals, '.', ',' ); }
function get_option( $key, $default = array() ) { return array( 'business_name' => 'فروشگاه آزمایشی', 'business_phone' => '02100000000', 'business_address' => 'تهران', 'invoice_logo_id' => 12, 'invoice_font' => 'Tahoma', 'invoice_font_size' => 10, 'invoice_logo_size' => 'medium' ); }
function get_bloginfo( $show = '' ) { return 'charset' === $show ? 'UTF-8' : 'فروشگاه'; }
function wp_get_attachment_image_url( $id, $size = 'full' ) { return 'https://example.test/logo.png'; }
function current_time( $format ) { return 'Y-m-01' === $format ? '2026-12-01' : '2026-12-04'; }
function nocache_headers() {}
function status_header( $status ) {}
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( (string) $message ); }

class WBSJ_ACC_Database {
    public static function table( $name ) { return 'wp_wbsj_acc_' . $name; }
}
class WBSJ_ACC_Currency {
    public static function label() { return 'ریال'; }
    public static function format( $amount ) { return number_format( (int) $amount ) . ' ریال'; }
}
class WBSJ_ACC_Reports {
    public static function resolve_range( $from, $to ) {
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) || $from > $to ) {
            return new stdClass();
        }
        return array( 'from' => $from, 'to' => $to );
    }
    public static function format_date( $date ) { return (string) $date; }
}

class WBSJ_ACC_Test_WPDB {
    public function prepare( $sql ) {
        $args = func_get_args();
        array_shift( $args );
        if ( 1 === count( $args ) && is_array( $args[0] ) ) { $args = $args[0]; }
        return (object) array( 'sql' => $sql, 'args' => $args );
    }
    public function get_row( $query ) {
        $sql = is_object( $query ) ? $query->sql : (string) $query;
        if ( false !== strpos( $sql, 'wp_wbsj_acc_customers' ) ) {
            return (object) array( 'id' => 10, 'name' => 'مشتری آزمایشی', 'company_name' => 'شرکت نمونه', 'phone' => '09120000000', 'national_id' => '1234567890' );
        }
        return null;
    }
    public function get_results( $query ) {
        $sql = is_object( $query ) ? $query->sql : (string) $query;
        if ( false !== strpos( $sql, 'FROM wp_wbsj_acc_invoices' ) && false === strpos( $sql, 'JOIN wp_wbsj_acc_invoice_items' ) ) {
            return array( (object) array( 'id' => 1, 'invoice_no' => 'S-100', 'invoice_date' => '2026-12-02', 'subtotal' => 3000, 'discount' => 0, 'tax' => 0, 'shipping' => 0, 'total' => 3000, 'paid' => 1200, 'due' => 1800, 'deduct_stock' => 1 ) );
        }
        if ( false !== strpos( $sql, 'FROM wp_wbsj_acc_invoice_items ii' ) ) {
            return array( (object) array( 'product_name' => 'کالای آزمایشی', 'sku' => 'SKU-1', 'quantity' => 2, 'unit_name' => 'عدد', 'unit_price' => 1500, 'discount' => 0, 'line_total' => 3000, 'invoice_no' => 'S-100', 'invoice_date' => '2026-12-02', 'invoice_id' => 1 ) );
        }
        if ( false !== strpos( $sql, 'FROM wp_wbsj_acc_sales_returns sr' ) ) {
            return array( (object) array( 'id' => 2, 'return_no' => 'SR-100', 'return_date' => '2026-12-03', 'amount' => 200, 'tax_amount' => 0, 'adjustment_amount' => 0, 'refundable_amount' => 200, 'refunded_amount' => 100, 'invoice_no' => 'S-100' ) );
        }
        if ( false !== strpos( $sql, 'FROM wp_wbsj_acc_sales_return_items sri' ) ) {
            return array( (object) array( 'quantity' => 1, 'amount' => 200, 'disposition' => 'restock', 'notes' => '', 'product_name' => 'کالای آزمایشی', 'unit_name' => 'عدد', 'return_no' => 'SR-100', 'return_date' => '2026-12-03', 'invoice_no' => 'S-100' ) );
        }
        if ( false !== strpos( $sql, 'FROM wp_wbsj_acc_payments p' ) ) {
            return array( (object) array( 'id' => 3, 'amount' => 1200, 'payment_date' => '2026-12-02', 'method' => 'card', 'tracking_code' => 'TRX-1', 'account_title' => 'بانک نمونه', 'notes' => '', 'invoice_no' => 'S-100' ) );
        }
        if ( false !== strpos( $sql, 'FROM wp_wbsj_acc_return_refunds rr' ) ) {
            return array( (object) array( 'id' => 4, 'amount' => 100, 'payment_date' => '2026-12-03', 'method' => 'bank', 'tracking_code' => 'REF-1', 'notes' => '', 'return_no' => 'SR-100', 'invoice_no' => 'S-100' ) );
        }
        return array();
    }
    public function get_var( $query ) {
        $sql = is_object( $query ) ? $query->sql : (string) $query;
        if ( false !== strpos( $sql, 'SUM(rr.amount)' ) ) { return 50; }
        if ( false !== strpos( $sql, 'SUM(total)' ) ) { return 1000; }
        if ( false !== strpos( $sql, 'SUM(amount)' ) && false !== strpos( $sql, 'wp_wbsj_acc_sales_returns' ) ) { return 100; }
        if ( false !== strpos( $sql, 'SUM(amount)' ) && false !== strpos( $sql, 'wp_wbsj_acc_payments' ) ) { return 500; }
        return 0;
    }
}

require_once dirname( __DIR__ ) . '/includes/class-admin.php';
$GLOBALS['wpdb'] = new WBSJ_ACC_Test_WPDB();
$mode = isset( $argv[1] ) ? $argv[1] : 'all';
$_GET = array(
    'customer_id' => 10,
    '_wpnonce' => 'test',
    'date_from' => '2026-12-01',
    'date_to' => '2026-12-31',
    'mode' => $mode,
);

ob_start();
register_shutdown_function( static function () use ( $mode ) {
    $html = ob_get_contents();
    ob_end_clean();
    $checks = array(
        'customer identity rendered' => false !== strpos( $html, 'مشتری آزمایشی' ),
        'company logo rendered' => false !== strpos( $html, 'https://example.test/logo.png' ),
        'period rendered' => false !== strpos( $html, '2026-12-01 تا 2026-12-31' ),
        'print-to-PDF control rendered' => false !== strpos( $html, 'دانلود / ذخیره PDF' ) && false !== strpos( $html, 'window.wbsjAccPrintStatement' ),
    );
    if ( 'all' === $mode ) {
        $checks['sales items rendered'] = false !== strpos( $html, 'کالای آزمایشی' );
        $checks['receipts and refunds rendered'] = false !== strpos( $html, 'TRX-1' ) && false !== strpos( $html, 'REF-1' );
        $checks['opening balance calculated'] = false !== strpos( $html, '450 ریال' );
        $checks['closing balance calculated'] = false !== strpos( $html, '2,150 ریال' );
    } elseif ( 'goods' === $mode ) {
        $checks['goods report contains item lines'] = false !== strpos( $html, 'کالای آزمایشی' );
        $checks['goods report excludes payment ledger'] = false === strpos( $html, 'دریافت وجه از مشتری' );
    } else {
        $checks['payment report contains receipt and refund'] = false !== strpos( $html, 'TRX-1' ) && false !== strpos( $html, 'REF-1' );
        $checks['payment report excludes item ledger'] = false === strpos( $html, 'اقلام فروخته‌شده / تحویل‌شده' );
    }
    $failed = array();
    foreach ( $checks as $name => $ok ) {
        echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
        if ( ! $ok ) { $failed[] = $name; }
    }
    if ( $failed ) {
        fwrite( STDERR, 'Customer statement runtime smoke failures (' . $mode . '): ' . implode( ', ', $failed ) . PHP_EOL );
    }
} );

$reflection = new ReflectionClass( 'WBSJ_ACC_Admin' );
$admin = $reflection->newInstanceWithoutConstructor();
$admin->customer_statement_export();
