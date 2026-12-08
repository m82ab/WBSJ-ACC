<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['wbsj_test_options'] = array(
    'wbsj_acc_settings' => array( 'currency' => 'ریال' ),
);
function get_option( $key, $default = false ) {
    return $GLOBALS['wbsj_test_options'][ $key ] ?? $default;
}
function number_format_i18n( $number, $decimals = 0 ) {
    return number_format( (float) $number, $decimals, '.', ',' );
}
require dirname( __DIR__ ) . '/includes/class-currency.php';

$stored_price = 123456789;
$checks = array();
$checks[] = WBSJ_ACC_Currency::format_number( $stored_price ) === '123,456,789';
$checks[] = WBSJ_ACC_Currency::to_storage( '10000000', 'toman' ) === 100000000;
$checks[] = WBSJ_ACC_Currency::to_storage( '12345678.9', 'toman' ) === 123456789;
$checks[] = WBSJ_ACC_Currency::to_storage( '100000000 تومان' ) === 1000000000;
$checks[] = WBSJ_ACC_Currency::to_storage( '100000000 ریال' ) === 100000000;
$checks[] = WBSJ_ACC_Currency::to_storage( '100000000 تومان', 'rial' ) === 1000000000;
$checks[] = WBSJ_ACC_Currency::to_storage( '100000000 ریال', 'toman' ) === 100000000;
$checks[] = WBSJ_ACC_Currency::input_value( $stored_price ) === '123456789';

$GLOBALS['wbsj_test_options']['wbsj_acc_settings']['currency'] = 'تومان';
$checks[] = WBSJ_ACC_Currency::format_number( $stored_price ) === '12,345,678.9';
$checks[] = WBSJ_ACC_Currency::input_value( $stored_price ) === '12345678.9';
$checks[] = WBSJ_ACC_Currency::to_storage( '12345678.9' ) === $stored_price;
$checks[] = WBSJ_ACC_Currency::label() === 'تومان';

$payload = WBSJ_ACC_Currency::normalize_payload( array(
    'sale_price' => '100',
    'items' => array(
        array( 'unit_price' => '20.5', 'quantity' => '2' ),
    ),
    'note' => 'unchanged',
) );
$checks[] = $payload['sale_price'] === 1000;
$checks[] = $payload['items'][0]['unit_price'] === 205;
$checks[] = $payload['items'][0]['quantity'] === '2';
$checks[] = $payload['note'] === 'unchanged';
$checks[] = $stored_price === 123456789;

if ( in_array( false, $checks, true ) ) {
    fwrite( STDERR, 'Currency conversion smoke test failed: ' . implode( ',', array_map( static function ( $v ) { return $v ? '1' : '0'; }, $checks ) ) . PHP_EOL );
    exit( 1 );
}
echo 'Currency conversion smoke test passed (' . count( $checks ) . ' checks).' . PHP_EOL;
