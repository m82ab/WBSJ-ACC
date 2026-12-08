<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'wbsj-acc.php', 'Version: 2.23.14' ),
    array( 'includes/class-database.php', 'purchase_invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'sold_invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'warranty_months smallint(5) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'refundable_amount bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'tax_amount bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'adjustment_amount bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', "self::table( 'product_serial_events' )" ),
    array( 'includes/class-database.php', "self::table( 'return_stock_components' )" ),
    array( 'includes/class-database.php', "self::table( 'return_refunds' )" ),
    array( 'includes/class-database.php', 'treasury_transaction_id bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-operations.php', 'function calculate_warranty_end_date' ),
    array( 'includes/class-operations.php', 'function expand_bundle_quantities' ),
    array( 'includes/class-operations.php', 'function create_return' ),
    array( 'includes/class-operations.php', 'function refund_return' ),
    array( 'includes/class-operations.php', 'function calculate_refundable_amount' ),
    array( 'includes/class-operations.php', 'paid_total - $refund_total' ),
    array( 'includes/class-operations.php', 'return_bundle_cost_missing' ),
    array( 'includes/class-operations.php', 'return_refund_insufficient_funds' ),
    array( 'includes/class-operations.php', '[WBSJ-EXT:' ),
    array( 'includes/class-operations.php', 'return_refund_insufficient_funds' ),
    array( 'includes/class-operations.php', "self::t( 'treasury_transactions' )" ),
    array( 'includes/class-operations.php', 'return_accounting_period_locked' ),
    array( 'includes/class-services.php', '\'sold_invoice_item_id\' => (int) $invoice_item->id' ),
    array( 'includes/class-services.php', '\'purchase_invoice_item_id\' => (int) $invoice_item->id' ),
    array( 'includes/class-services.php', '\'warranty_start\' => $warranty_start' ),
    array( 'includes/class-services.php', 'purchase_received' ),
    array( 'includes/class-product-catalog.php', 'manual_status_change' ),
    array( 'includes/class-admin.php', 'wbsj_acc_refund_return' ),
    array( 'includes/class-admin.php', 'serial_ids][]' ),
    array( 'includes/class-admin.php', 'تاریخچه سریال و گارانتی' ),
    array( 'includes/class-admin.php', 'مدت گارانتی پیش‌فرض (ماه)' ),
    array( 'includes/class-reports.php', 'sale_return_in' ),
    array( 'includes/class-reports.php', 'ri.invoice_date BETWEEN' ),
);
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL compatibility contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " version compatibility contract checks passed\n";
