<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Standalone smoke test for pure catalogue normalization helpers.
 * Run: php tests/product-catalog-smoke.php
 */
define( 'ABSPATH', __DIR__ . '/' );
function absint( $value ) { return abs( (int) $value ); }
require_once dirname( __DIR__ ) . '/includes/class-product-catalog.php';

$method = new ReflectionMethod( 'WBSJ_ACC_Product_Catalog', 'decimal_value' );
$method->setAccessible( true );
$cases = array(
    array( '۱۲٫۵', 3, '12.500' ),
    array( '1,250.75', 3, '1250.750' ),
    array( '0.125', 3, '0.125' ),
    array( '3', 6, '3.000000' ),
    array( '-2', 3, false ),
    array( 'abc', 3, false ),
    array( '1.12345', 3, false ),
);
$failed = 0;
foreach ( $cases as $index => $case ) {
    $actual = $method->invoke( null, $case[0], $case[1] );
    if ( $actual !== $case[2] ) {
        $failed++;
        fwrite( STDERR, 'FAIL case ' . ( $index + 1 ) . ': expected ' . var_export( $case[2], true ) . ', got ' . var_export( $actual, true ) . PHP_EOL );
    }
}
$required_methods = array( 'save_category', 'save_unit', 'save_barcode', 'save_attributes', 'save_serial', 'save_bundle_item', 'record_price_history', 'bundle_capacity' );
foreach ( $required_methods as $name ) {
    if ( ! method_exists( 'WBSJ_ACC_Product_Catalog', $name ) ) {
        $failed++;
        fwrite( STDERR, 'FAIL missing method: ' . $name . PHP_EOL );
    }
}
if ( $failed ) {
    fwrite( STDERR, $failed . " smoke test(s) failed.\n" );
    exit( 1 );
}
echo count( $cases ) . ' normalization cases and ' . count( $required_methods ) . " catalogue method checks passed.\n";
