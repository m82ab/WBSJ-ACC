<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'includes/class-woocommerce.php', "add_action( 'woocommerce_create_refund'" ),
    array( 'includes/class-woocommerce.php', "add_action( 'woocommerce_order_refunded'" ),
    array( 'includes/class-woocommerce.php', 'capture_refund_restock_snapshot' ),
    array( 'includes/class-woocommerce.php', 'sync_order_refund' ),
    array( 'includes/class-woocommerce.php', 'build_refund_return_payload' ),
    array( 'includes/class-woocommerce.php', 'actual_restocked_quantity' ),
    array( 'includes/class-woocommerce.php', 'sync_stock_for_return' ),
    array( 'includes/class-woocommerce.php', 'REFUND_RESTOCK_SNAPSHOT_META' ),
    array( 'includes/class-woocommerce.php', 'REFUND_RESTOCK_SNAPSHOT_ERROR_META' ),
    array( 'includes/class-woocommerce.php', 'woocommerce_refund_restock_snapshot_missing' ),
    array( 'includes/class-woocommerce.php', '_restock_refunded_items' ),
    array( 'includes/class-woocommerce.php', 'reduced_before' ),
    array( 'includes/class-woocommerce.php', 'REFUND_RETURN_META' ),
    array( 'includes/class-woocommerce.php', 'awaiting_payment_sync' ),
    array( 'includes/class-woocommerce.php', 'WC-REFUND-' ),
    array( 'includes/class-woocommerce.php', 'woocommerce_refund_total_mismatch' ),
    array( 'includes/class-operations.php', 'function create_return( $invoice_id, $items, $reason = \'\', $options = array() )' ),
    array( 'includes/class-operations.php', 'function refund_return' ),
    array( 'includes/class-operations.php', 'SELECT id FROM \' . self::t( \'return_refunds\' )' ),
    array( 'includes/class-operations.php', 'cash_balance_sql' ),
    array( 'includes/class-operations.php', 'cash_account_locked' ),
    array( 'includes/class-operations.php', "self::account_id( '2100' )" ),
    array( 'includes/class-database.php', 'tax_amount bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', 'adjustment_amount bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-admin.php', 'مالیات برگشتی' ),
);
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL WooCommerce refund contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " WooCommerce refund contract checks passed\n";
