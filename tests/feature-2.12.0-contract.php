<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$services = file_get_contents( $root . '/includes/class-services.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$checks = array(
    'runtime version 2.23.14' => strpos( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'manual party creation' => strpos( $services, 'manual_party_name' ) !== false && strpos( $services, 'save_contact' ) !== false,
    'manual invoice item and unit' => strpos( $services, 'manual_name' ) !== false && strpos( $services, 'manual_unit' ) !== false,
    'customer ledger and search' => strpos( $admin, 'customer_id' ) !== false && strpos( $admin, 'name LIKE %s OR phone LIKE %s' ) !== false,
    'debtors sort and filter' => strpos( $admin, 'debtors_only' ) !== false && strpos( $admin, "_wbsj_summary['due_total']" ) !== false,
    'product search' => strpos( $admin, 'p.sku LIKE %s OR p.barcode LIKE %s' ) !== false,
    'safe draft deletion' => strpos( $admin, 'delete_draft_invoice' ) !== false && strpos( $admin, "'status' => 'draft'" ) !== false,
    'safe product archival' => strpos( $admin, 'archive_product' ) !== false && strpos( $admin, 'stock_reservations' ) !== false && strpos( $admin, 'quantity_milli-fulfilled_milli' ) !== false,
    '60 invoice template designs include 50 base styles, official form and nine references' => strpos( file_get_contents( dirname( __DIR__ ) . '/includes/class-invoice-templates.php' ), "'standard' => array" ) !== false && substr_count( file_get_contents( dirname( __DIR__ ) . '/includes/class-invoice-templates.php' ), "'accent' =>" ) === 60,
    'seller invoice identity' => strpos( $admin, 'business_economic_code' ) !== false,
    'print template and buyer identity' => strpos( $telegram, 'customer_national_id' ) !== false && strpos( $telegram, 'invoice_font_size' ) !== false,
    'telegram manual invoice item' => strpos( $telegram, 'invoice_manual_product_quantity' ) !== false,
    'telegram manual customer' => strpos( $telegram, 'invoice_customer_manual_confirm' ) !== false,
    'telegram customer ledger search' => strpos( $telegram, 'telegram_customer_select' ) !== false && strpos( $telegram, 'contact_summary' ) !== false,
    'telegram product search' => strpos( $telegram, 'telegram_product_select' ) !== false && strpos( $telegram, 'productsearch' ) !== false,
    'telegram draft deletion' => strpos( $telegram, 'telegram_delete_draft_confirm' ) !== false,
    'telegram product archival' => strpos( $telegram, 'telegram_archive_product_confirm' ) !== false,
    'telegram invoice share' => strpos( $telegram, 'send_invoice_to_telegram' ) !== false || strpos( $telegram, 'send_invoice_link_to_telegram' ) !== false,
);
$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) { $failed[] = $name; }
}
if ( $failed ) { fwrite( STDERR, '2.23.14 contract failures: ' . implode( ', ', $failed ) . PHP_EOL ); exit( 1 ); }
