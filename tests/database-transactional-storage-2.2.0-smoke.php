<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Simulates legacy MyISAM tables and verifies the InnoDB conversion and transaction guards.
 * Run: php tests/database-transactional-storage-2.4.0-smoke.php
 */
define( 'ABSPATH', __DIR__ );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
function absint( $value ) { return abs( (int) $value ); }

class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function current_time( $type ) { return '2026-12-03 12:00:00'; }
function get_option( $key, $default = false ) { return $GLOBALS['test_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['test_options'][ $key ] = $value; return true; }

class WBSJ_Test_WPDB {
    public $prefix = 'wp_';
    public $last_error = '';
    public $engines = array(
        'wp_wbsj_acc_invoices' => 'MyISAM',
        'wp_wbsj_acc_stock' => 'InnoDB',
    );
    public $fail_alter = false;
    public function esc_like( $value ) { return addcslashes( $value, '_%\\' ); }
    public function prepare( $query, ...$args ) {
        foreach ( $args as $arg ) {
            $replacement = is_numeric( $arg ) ? (string) $arg : "'" . addslashes( (string) $arg ) . "'";
            $query = preg_replace( '/%[sd]/', $replacement, $query, 1 );
        }
        return $query;
    }
    private function pattern_name( $query ) {
        if ( preg_match( "/LIKE\\s+'((?:\\\\.|[^'])*)'/i", $query, $m ) ) {
            return str_replace( '\\', '', $m[1] );
        }
        return '';
    }
    public function get_results( $query ) {
        $rows = array();
        foreach ( $this->engines as $name => $engine ) {
            if ( 0 === strpos( $name, 'wp_wbsj_acc_' ) ) {
                $rows[] = (object) array( 'Name' => $name, 'Engine' => $engine );
            }
        }
        return $rows;
    }
    public function get_row( $query ) {
        $name = $this->pattern_name( $query );
        return isset( $this->engines[ $name ] ) ? (object) array( 'Name' => $name, 'Engine' => $this->engines[ $name ] ) : null;
    }
    public function query( $query ) {
        if ( preg_match( '/^ALTER TABLE `([^`]+)` ENGINE=InnoDB$/i', $query, $m ) ) {
            if ( $this->fail_alter ) { $this->last_error = 'simulated alter failure'; return false; }
            $this->engines[ $m[1] ] = 'InnoDB';
            return 0;
        }
        if ( in_array( $query, array( 'START TRANSACTION', 'COMMIT', 'ROLLBACK' ), true ) ) { return 0; }
        return 0;
    }
}
$GLOBALS['test_options'] = array();
$GLOBALS['wpdb'] = new WBSJ_Test_WPDB();
require_once dirname( __DIR__ ) . '/includes/class-database.php';

$assert = static function ( $condition, $message ) {
    if ( ! $condition ) { fwrite( STDERR, 'FAIL: ' . $message . PHP_EOL ); exit( 1 ); }
};

$assert( WBSJ_ACC_Database::ensure_transactional_storage( true ), 'legacy tables convert to InnoDB' );
$assert( 'InnoDB' === $GLOBALS['wpdb']->engines['wp_wbsj_acc_invoices'], 'MyISAM invoice table converted' );
$assert( WBSJ_ACC_Database::transactional_storage_ready(), 'storage readiness persisted' );
$assert( true === WBSJ_ACC_Database::begin_transaction(), 'transaction can start after engine verification' );
$assert( true === WBSJ_ACC_Database::commit_transaction(), 'transaction can commit after engine verification' );
$assert( false === WBSJ_ACC_Database::ensure_transactional_storage( true, 3 ), 'missing expected plugin tables prevent readiness' );
$assert( true === WBSJ_ACC_Database::ensure_transactional_storage( true, 2 ), 'complete expected table count restores readiness' );

$GLOBALS['wpdb']->engines['wp_wbsj_acc_stock'] = 'MyISAM';
$GLOBALS['wpdb']->fail_alter = true;
$assert( false === WBSJ_ACC_Database::ensure_transactional_storage( true ), 'failed conversion is reported' );
$assert( is_wp_error( WBSJ_ACC_Database::begin_transaction() ), 'transaction start is blocked when storage is not ready' );

echo "8 transactional-storage smoke checks passed\n";
