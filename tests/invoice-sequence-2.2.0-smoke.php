<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Tests the locked invoice sequence allocator with a deterministic wpdb mock.
 * Run: php tests/invoice-sequence-2.4.0-smoke.php
 */
define( 'ABSPATH', __DIR__ );
function current_time( $type ) { return '2026-12-03 12:00:00'; }
function absint( $value ) { return abs( (int) $value ); }
class WBSJ_ACC_Database {
    public static function table( $name ) { return 'wp_wbsj_acc_' . $name; }
}
class WBSJ_Sequence_WPDB {
    public $sequences = array();
    public $history = array(
        'SAL-26' => 12,
        'BUY-26' => 3,
    );
    public $insert_id = 0;
    public function prepare( $query, ...$args ) {
        foreach ( $args as $arg ) {
            $value = is_numeric( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
            $query = preg_replace( '/%[sd]/', $value, $query, 1 );
        }
        return $query;
    }
    public function query( $query ) {
        if ( preg_match( "/INSERT IGNORE INTO .*invoice_sequences.*VALUES \\('([^']+)',0,'[^']+'\\)/", $query, $m ) ) {
            if ( ! isset( $this->sequences[ $m[1] ] ) ) { $this->sequences[ $m[1] ] = 0; return 1; }
            return 0;
        }
        return 0;
    }
    public function get_row( $query ) {
        if ( preg_match( "/WHERE sequence_key='([^']+)' FOR UPDATE/i", $query, $m ) && isset( $this->sequences[ $m[1] ] ) ) {
            return (object) array( 'sequence_key' => $m[1], 'next_number' => $this->sequences[ $m[1] ] );
        }
        return null;
    }
    public function get_var( $query ) {
        if ( preg_match( "/WHERE invoice_no LIKE '([^']+)'/i", $query, $m ) ) {
            $key = rtrim( substr( $m[1], 0, -1 ), '-' );
            return $this->history[ $key ] ?? 0;
        }
        return 0;
    }
    public function update( $table, $data, $where ) {
        $key = $where['sequence_key'];
        $this->sequences[ $key ] = (int) $data['next_number'];
        return 1;
    }
}
require_once dirname( __DIR__ ) . '/includes/class-services.php';
$GLOBALS['wpdb'] = new WBSJ_Sequence_WPDB();
$method = new ReflectionMethod( 'WBSJ_ACC_Services', 'next_invoice_number' );
$method->setAccessible( true );

$assert = static function ( $actual, $expected, $message ) {
    if ( $actual !== $expected ) {
        fwrite( STDERR, 'FAIL ' . $message . ': expected ' . $expected . ', got ' . var_export( $actual, true ) . PHP_EOL );
        exit( 1 );
    }
};

$assert( $method->invoke( null, 'sale' ), 'SAL-26-000013', 'legacy sales history seeds the sequence' );
$assert( $method->invoke( null, 'sale' ), 'SAL-26-000014', 'subsequent sales increment the locked sequence' );
$assert( $method->invoke( null, 'purchase' ), 'BUY-26-000004', 'purchase numbering is independent' );
$assert( $GLOBALS['wpdb']->sequences['SAL-26'], 14, 'sales counter persists latest number' );
$assert( $GLOBALS['wpdb']->sequences['BUY-26'], 4, 'purchase counter persists latest number' );

echo "5 invoice-sequence smoke checks passed\n";
