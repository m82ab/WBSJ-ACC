<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'includes/class-database.php', 'base_quantity decimal(18,3)' ),
    array( 'includes/class-database.php', 'purchase_invoice_id bigint(20) unsigned' ),
    array( 'includes/class-database.php', 'sold_invoice_id bigint(20) unsigned' ),
    array( 'includes/class-services.php', 'convert_quantity_to_base' ),
    array( 'includes/class-services.php', 'expand_sale_stock_items' ),
    array( 'includes/class-services.php', 'purchase_serial_duplicate' ),
    array( 'includes/class-services.php', 'serial_unavailable' ),
    array( 'includes/class-admin.php', 'wbsj-barcode-scan' ),
    array( 'includes/class-admin.php', 'function barcode_labels()' ),
    array( 'includes/class-barcode.php', 'EAN13' ),
);
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL source contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " source contract checks passed\n";
