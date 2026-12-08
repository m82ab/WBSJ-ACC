<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Standalone quantity conversion smoke test.
 * Run: php tests/inventory-quantity-smoke.php
 */
define( 'ABSPATH', __DIR__ );
if ( ! function_exists( 'absint' ) ) {
    function absint( $value ) { return abs( (int) $value ); }
}
if ( ! function_exists( 'number_format_i18n' ) ) {
    function number_format_i18n( $number, $decimals = 0 ) { return number_format( $number, $decimals, '.', ',' ); }
}
require_once dirname( __DIR__ ) . '/includes/class-inventory.php';

$tests = array(
    array( 'qty_milli', '2.5', 2500 ),
    array( 'qty_milli', '0.125', 125 ),
    array( 'qty_milli', '-1.250', -1250 ),
    array( 'qty_milli', '1.2345', 0 ),
    array( 'qty_milli', 'abc', 0 ),
    array( 'signed_qty', -1250, '-1.250' ),
    array( 'qty', -500, '-0.500' ),
    array( 'qty', 1234, '1.234' ),
    array( 'format_quantity', 25.000, '25' ),
    array( 'format_quantity', 25.500, '25.5' ),
    array( 'format_quantity', 25.125, '25.125' ),
    array( 'format_quantity', 0.000, '0' ),
    array( 'format_quantity', -0.500, '-0.5' ),
);

$failed = 0;
foreach ( $tests as $test ) {
    $method = new ReflectionMethod( 'WBSJ_ACC_Inventory', $test[0] );
    $method->setAccessible( true );
    $actual = $method->invoke( null, $test[1] );
    if ( $actual !== $test[2] ) {
        $failed++;
        fwrite( STDERR, 'FAIL ' . $test[0] . '(' . $test[1] . '): expected ' . var_export( $test[2], true ) . ', got ' . var_export( $actual, true ) . PHP_EOL );
    }
}

if ( $failed ) {
    fwrite( STDERR, $failed . ' quantity smoke test(s) failed.' . PHP_EOL );
    exit( 1 );
}

echo count( $tests ) . ' quantity smoke tests passed.' . PHP_EOL;
