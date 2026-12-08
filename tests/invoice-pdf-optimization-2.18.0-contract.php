<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );

$checks = array(
    'plugin header version 2.23.14' => strpos( $plugin, 'Version: 2.23.14' ) !== false,
    'runtime version 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'invoice detail provides separate PDF download action' => strpos( $admin, "add_query_arg( 'download', '1', \$print_url )" ) !== false && strpos( $admin, 'دانلود فاکتور PDF' ) !== false,
    'signed print URL security remains in place' => strpos( $telegram, 'hash_hmac( \'sha256\', $invoice_id . \'|\' . $expires . \'|\' . $wp_user_id' ) !== false && strpos( $telegram, 'hash_equals( $expected, $signature )' ) !== false,
    'standard invoice page exposes PDF action' => strpos( $telegram, 'class="download-pdf"' ) !== false && strpos( $telegram, 'window.wbsjAccPrintInvoice()' ) !== false,
    'official invoice page exposes PDF action' => substr_count( $telegram, 'دانلود فاکتور PDF' ) >= 2,
    'download query triggers native print dialog' => strpos( $telegram, 'get("download")==="1"' ) !== false && strpos( $telegram, 'window.print();' ) !== false,
    'print waits for fonts and image assets' => strpos( $telegram, 'Promise.all([ready].concat(images))' ) !== false,
    'standard print includes adaptive compact CSS' => strpos( $telegram, 'body.invoice-print-compact .meta' ) !== false,
    'official print includes adaptive compact CSS' => strpos( $telegram, 'body.invoice-print-compact .official-table' ) !== false,
    'one-page fit adaptively scales compact invoices against both paper dimensions' => substr_count( $telegram, 'var candidate=Math.min(availableWidth/Math.max(1,width),availableHeight/Math.max(1,height))*0.985;' ) === 3 && substr_count( $telegram, 'candidate>=0.72' ) === 3,
    'official blank rows adapt to item count' => strpos( $telegram, '$blank_row_target = $item_count <= 2 ? 4 : ( $item_count <= 5 ? 6 : 8 )' ) !== false,
    'A4/A5 and orientation selectors retained' => strpos( $telegram, 'name="paper"' ) !== false && strpos( $telegram, 'name="orientation"' ) !== false,
    'no new PDF vendor dependency introduced' => ! is_dir( $root . '/vendor' ),
);

$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) {
        $failed[] = $name;
    }
}
if ( $failed ) {
    fwrite( STDERR, '2.23.14 invoice PDF contract failures: ' . implode( ', ', $failed ) . PHP_EOL );
    exit( 1 );
}
