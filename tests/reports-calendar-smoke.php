<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
    public $code;
    public $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
}
function current_time( $format ) { return '2026-12-03'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
require dirname( __DIR__ ) . '/includes/class-reports.php';

$cases = array(
    array( '1403/01/01', '2024-03-20' ),
    array( '1405/09/12', '2026-12-03' ),
    array( '1400/01/01', '2021-03-21' ),
    array( '۱۴۰۵/۰۹/۱۲', '2026-12-03' ),
);
foreach ( $cases as $case ) {
    $actual = WBSJ_ACC_Reports::normalize_date( $case[0] );
    if ( $actual !== $case[1] ) {
        fwrite( STDERR, 'FAIL Jalali to Gregorian: ' . $case[0] . ' => ' . var_export( $actual, true ) . PHP_EOL );
        exit( 1 );
    }
    $reverse = WBSJ_ACC_Reports::format_date( $case[1] );
    $expected = strtr( $case[0], array( '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9' ) );
    if ( $reverse !== $expected ) {
        fwrite( STDERR, 'FAIL Gregorian to Jalali: ' . $case[1] . ' => ' . $reverse . PHP_EOL );
        exit( 1 );
    }
}
if ( false !== WBSJ_ACC_Reports::normalize_date( '1404/12/30' ) ) {
    fwrite( STDERR, "FAIL invalid Esfand date accepted\n" );
    exit( 1 );
}
if ( false !== WBSJ_ACC_Reports::normalize_date( '2026-02-30' ) ) {
    fwrite( STDERR, "FAIL invalid Gregorian date accepted\n" );
    exit( 1 );
}
$range = WBSJ_ACC_Reports::resolve_range( '۱۴۰۵/۰۹/۰۱', '۱۴۰۵/۰۹/۱۲' );
if ( is_wp_error( $range ) || '2026-11-22' !== $range['from'] || '2026-12-03' !== $range['to'] ) {
    fwrite( STDERR, "FAIL Jalali range normalization\n" );
    exit( 1 );
}
$bad_range = WBSJ_ACC_Reports::resolve_range( '۱۴۰۵/۱۰/۰۱', '۱۴۰۵/۰۹/۱۲' );
if ( ! is_wp_error( $bad_range ) ) {
    fwrite( STDERR, "FAIL reversed range accepted\n" );
    exit( 1 );
}
echo "13 Jalali/Gregorian date tests passed\n";
