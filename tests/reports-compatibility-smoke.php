<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'wbsj-acc.php', "includes/class-reports.php" ),
    array( 'includes/class-database.php', 'source_item_id bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'ADD source_item_id bigint(20)' ),
    array( 'includes/class-services.php', '\'source_item_id\' => absint( $item->id ?? 0 )' ),
    array( 'includes/class-operations.php', "'source_item_id' => \$line['invoice_item_id']" ),
    array( 'includes/class-reports.php', 'function profit_and_loss' ),
    array( 'includes/class-reports.php', 'function balance_sheet' ),
    array( 'includes/class-reports.php', 'function cash_flow' ),
    array( 'includes/class-reports.php', 'function invoice_profit' ),
    array( 'includes/class-reports.php', 'function product_performance' ),
    array( 'includes/class-reports.php', 'function party_balances' ),
    array( 'includes/class-reports.php', 'function inventory_report' ),
    array( 'includes/class-reports.php', 'function jalali_to_gregorian' ),
    array( 'includes/class-reports.php', 'function gregorian_to_jalali' ),
    array( 'includes/class-admin.php', 'function export_report()' ),
    array( 'includes/class-admin.php', 'function build_xlsx_file' ),
    array( 'includes/class-admin.php', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ),
    array( 'includes/class-admin.php', "preg_match( '/^[\\s]*[=+@\\-]/u'" ),
    array( 'includes/class-admin.php', 'window.print()' ),
    array( 'includes/class-admin.php', 'سود / زیان خالص این ماه' ),
    array( 'docs/reports-1.7.0.md', 'CSV سازگار با Excel' ),
);
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL reports contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " reports contract checks passed\n";
