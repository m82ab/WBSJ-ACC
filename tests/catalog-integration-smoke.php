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
function absint( $value ) { return abs( (int) $value ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
require __DIR__ . '/../includes/class-product-catalog.php';
require __DIR__ . '/../includes/class-barcode.php';

$conversion_cases = array(
    array( '2', '12', '24.000' ),
    array( '1.5', '6', '9.000' ),
    array( '0.250', '4', '1.000' ),
    array( '3', '0.500', '1.500' ),
    array( '12.125', '1.250000', '15.156' ),
);
foreach ( $conversion_cases as $case ) {
    $actual = WBSJ_ACC_Product_Catalog::convert_quantity_to_base( $case[0], $case[1] );
    if ( $actual !== $case[2] ) {
        fwrite( STDERR, 'FAIL conversion ' . $case[0] . ' x ' . $case[1] . PHP_EOL );
        exit( 1 );
    }
}
$invalid = WBSJ_ACC_Product_Catalog::convert_quantity_to_base( '1', '0' );
if ( ! ( $invalid instanceof WP_Error ) ) {
    fwrite( STDERR, "FAIL zero conversion factor accepted\n" );
    exit( 1 );
}
$barcodes = array(
    array( '4006381333931', 'EAN13' ),
    array( '96385074', 'EAN8' ),
    array( '036000291452', 'UPC' ),
);
foreach ( $barcodes as $case ) {
    $svg = WBSJ_ACC_Barcode::render_svg( $case[0], $case[1] );
    if ( ! is_string( $svg ) || false === strpos( $svg, '<svg' ) || false === strpos( $svg, '<rect' ) ) {
        fwrite( STDERR, 'FAIL barcode ' . $case[1] . PHP_EOL );
        exit( 1 );
    }
}
$bad = WBSJ_ACC_Barcode::render_svg( '4006381333932', 'EAN13' );
if ( ! ( $bad instanceof WP_Error ) ) {
    fwrite( STDERR, "FAIL invalid EAN-13 checksum accepted\n" );
    exit( 1 );
}
$unsupported = WBSJ_ACC_Barcode::render_svg( 'ABC123', 'CODE128' );
if ( ! ( $unsupported instanceof WP_Error ) ) {
    fwrite( STDERR, "FAIL unsupported symbology was rendered\n" );
    exit( 1 );
}
echo "11 catalog integration tests passed\n";
