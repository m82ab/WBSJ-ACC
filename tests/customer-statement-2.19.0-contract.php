<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$checks = array(
    'plugin header version 2.23.14' => strpos( $main, 'Version: 2.23.14' ) !== false,
    'runtime version 2.23.14' => strpos( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'customer statement export endpoint registered' => strpos( $admin, "admin_post_wbsj_acc_customer_statement" ) !== false,
    'customer profile exposes date range and three report modes' => strpos( $admin, 'name="date_from"' ) !== false && strpos( $admin, 'name="date_to"' ) !== false && strpos( $admin, 'value="all"' ) !== false && strpos( $admin, 'value="goods"' ) !== false && strpos( $admin, 'value="payments"' ) !== false,
    'date range accepts Jalali and Gregorian via shared validator' => strpos( $admin, 'WBSJ_ACC_Reports::resolve_range( $from_raw, $to_raw )' ) !== false,
    'export requires customer capability and nonce' => strpos( $admin, "require_cap( 'wbsj_acc_contacts' )" ) !== false && strpos( $admin, "check_admin_referer( 'wbsj_acc_customer_statement_' . \$customer_id )" ) !== false,
    'sales lines are restricted to issued customer invoices and selected date range' => strpos( $admin, "i.type='sale' AND i.party_id=%d AND i.status='issued' AND i.invoice_date BETWEEN %s AND %s" ) !== false,
    'customer receipts are restricted to incoming payments and selected date range' => strpos( $admin, "p.party_id=%d AND p.direction='in' AND p.payment_date BETWEEN %s AND %s" ) !== false,
    'posted sales returns and return items are included' => strpos( $admin, "sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted' AND sr.return_date BETWEEN %s AND %s" ) !== false && strpos( $admin, 'برگشت کالا' ) !== false,
    'refund transactions are shown separately' => strpos( $admin, 'استرداد وجه به مشتری' ) !== false && strpos( $admin, '$refunds_table' ) !== false,
    'combined statement calculates opening and closing balances' => strpos( $admin, '$opening_balance = $opening_sales - $opening_returns - $opening_receipts + $opening_refunds' ) !== false && strpos( $admin, '$closing_balance = $opening_balance + $sales_total - $returns_total - $receipts_total + $refunds_total' ) !== false,
    'print document includes company logo, landscape layout, and browser PDF workflow' => strpos( $admin, 'invoice_logo_id' ) !== false && strpos( $admin, 'window.wbsjAccPrintStatement()' ) !== false && strpos( $admin, 'document.fonts.ready' ) !== false && strpos( $admin, '@page{size:A4 landscape' ) !== false,
    'return disposition labels match supported values' => strpos( $admin, "'defective' => 'معیوب'" ) !== false && strpos( $admin, "'no_stock' => 'بدون بازگشت به انبار'" ) !== false,
    'payment method labels are available even if there are refunds but no receipts' => strpos( $admin, "\$method_labels = array( 'cash' => 'نقدی'" ) !== false,
    'export is read-only with no schema migration in feature implementation' => strpos( $admin, 'public function customer_statement_export()' ) !== false && strpos( $admin, '$wpdb->insert(' ) === false,
);
$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) { $failed[] = $name; }
}
if ( $failed ) {
    fwrite( STDERR, '2.23.14 customer statement contract failures: ' . implode( ', ', $failed ) . PHP_EOL );
    exit( 1 );
}
