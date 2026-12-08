<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );
function absint( $value ) { return abs( (int) $value ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message = '' ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
require dirname( __DIR__ ) . '/includes/class-operations.php';

$checks = 0;
function expect_value( $expected, $actual, $label ) {
    global $checks;
    $checks++;
    if ( $expected !== $actual ) {
        fwrite( STDERR, 'FAIL ' . $label . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . PHP_EOL );
        exit( 1 );
    }
}
function expect_error( $actual, $label ) {
    global $checks;
    $checks++;
    if ( ! $actual instanceof WP_Error ) {
        fwrite( STDERR, 'FAIL ' . $label . ': expected WP_Error' . PHP_EOL );
        exit( 1 );
    }
}

expect_value( '2024-02-29', WBSJ_ACC_Operations::calculate_warranty_end_date( '2024-01-31', 1 ), 'leap-year month end' );
expect_value( '2025-02-28', WBSJ_ACC_Operations::calculate_warranty_end_date( '2025-01-31', 1 ), 'non-leap month end' );
expect_value( '2025-02-28', WBSJ_ACC_Operations::calculate_warranty_end_date( '2024-02-29', 12 ), 'leap-day annual expiry' );
expect_value( '2026-03-15', WBSJ_ACC_Operations::calculate_warranty_end_date( '2025-03-15', 12 ), 'one-year warranty' );
expect_value( null, WBSJ_ACC_Operations::calculate_warranty_end_date( '2025-03-15', 0 ), 'zero-month warranty' );
expect_value( null, WBSJ_ACC_Operations::calculate_warranty_end_date( '2025-02-30', 12 ), 'invalid start date' );
expect_value( 3000, WBSJ_ACC_Operations::calculate_refundable_amount( 5000, 2000 ), 'return amount exceeds invoice due' );
expect_value( 0, WBSJ_ACC_Operations::calculate_refundable_amount( 5000, 8000 ), 'return offsets remaining due' );
expect_value( 5000, WBSJ_ACC_Operations::calculate_refundable_amount( 5000, 0 ), 'fully paid invoice refund' );
expect_value( 0, WBSJ_ACC_Operations::calculate_refundable_amount( -100, 0 ), 'negative return amount rejected' );
expect_value( 3000, WBSJ_ACC_Operations::project_settlement_remaining( 5000, 2000 ), 'project balance remaining' );
expect_value( 0, WBSJ_ACC_Operations::project_settlement_remaining( 5000, 8000 ), 'project settlement cannot over-apply' );
expect_value( 85, WBSJ_ACC_Operations::calculate_statement_match_score( 0, false, 0 ), 'same-day statement candidate without reference' );
expect_value( 100, WBSJ_ACC_Operations::calculate_statement_match_score( 0, true, 0 ), 'same-day exact-reference match' );
expect_value( 92, WBSJ_ACC_Operations::calculate_statement_match_score( 1, true, 0 ), 'one-day reference match' );
expect_value( 60, WBSJ_ACC_Operations::calculate_statement_match_score( 7, false, 0 ), 'seven-day weak candidate' );

$map = array(
    100 => array(
        array( 'product_id' => 101, 'quantity' => '2' ),
        array( 'product_id' => 102, 'quantity' => '1.5' ),
    ),
    101 => array(
        array( 'product_id' => 103, 'quantity' => '3' ),
        array( 'product_id' => 104, 'quantity' => '0.5' ),
    ),
);
$expanded = WBSJ_ACC_Operations::expand_bundle_quantities( 100, 2000, $map );
expect_value( array( 103 => 12000, 104 => 2000, 102 => 3000 ), $expanded, 'nested bundle expansion' );

$aggregate_map = array(
    200 => array(
        array( 'product_id' => 201, 'quantity' => '1' ),
        array( 'product_id' => 202, 'quantity' => '2' ),
    ),
    201 => array( array( 'product_id' => 203, 'quantity' => '1' ) ),
    202 => array( array( 'product_id' => 203, 'quantity' => '1' ) ),
);
expect_value( array( 203 => 3000 ), WBSJ_ACC_Operations::expand_bundle_quantities( 200, 1000, $aggregate_map ), 'duplicate component aggregation' );
expect_value( array( 999 => 2500 ), WBSJ_ACC_Operations::expand_bundle_quantities( 999, 2500, array() ), 'plain product remains a leaf' );
expect_value( array( 302 => 333 ), WBSJ_ACC_Operations::expand_bundle_quantities( 301, 1000, array( 301 => array( array( 'product_id' => 302, 'quantity' => '0.333' ) ) ) ), 'fractional component quantity' );
expect_error( WBSJ_ACC_Operations::expand_bundle_quantities( 400, 1000, array( 400 => array( array( 'product_id' => 401, 'quantity' => '1' ) ), 401 => array( array( 'product_id' => 400, 'quantity' => '1' ) ) ) ), 'bundle cycle' );
expect_error( WBSJ_ACC_Operations::expand_bundle_quantities( 500, 0, array() ), 'zero quantity' );
expect_error( WBSJ_ACC_Operations::expand_bundle_quantities( 0, 1000, array() ), 'zero product id' );
expect_error( WBSJ_ACC_Operations::expand_bundle_quantities( 600, 1000, array( 600 => array( array( 'product_id' => 601, 'quantity' => '0' ) ) ) ), 'zero component factor' );

echo $checks . " warranty/bundle unit tests passed\n";
