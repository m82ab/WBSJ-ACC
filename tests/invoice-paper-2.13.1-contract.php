<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$checks = array(
    'plugin header version 2.23.14' => strpos( $plugin, 'Version: 2.23.14' ) !== false,
    'runtime version 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'paper size setting rendered' => strpos( $admin, 'name="invoice_paper_size"' ) !== false,
    'orientation setting rendered' => strpos( $admin, 'name="invoice_orientation"' ) !== false,
    'paper size persisted with A4/A5 allowlist' => strpos( $admin, "array( 'A4', 'A5' )" ) !== false && strpos( $admin, "'invoice_paper_size' =>" ) !== false,
    'orientation persisted with portrait/landscape allowlist' => strpos( $admin, "array( 'portrait', 'landscape' )" ) !== false && strpos( $admin, "'invoice_orientation' =>" ) !== false,
    'all paper dimensions available' => strpos( $telegram, "'A4' => array( 'portrait' => array( '210mm', '297mm' ), 'landscape' => array( '297mm', '210mm' ) )" ) !== false && strpos( $telegram, "'A5' => array( 'portrait' => array( '148mm', '210mm' ), 'landscape' => array( '210mm', '148mm' ) )" ) !== false,
    'dynamic page size uses validated paper and orientation' => strpos( $telegram, "@page{size:' . esc_attr" ) !== false,
    'A5 compact layout rules exist' => strpos( $telegram, '.paper-a5 table{font-size:.86em;table-layout:fixed}' ) !== false,
    'print page offers paper selector' => strpos( $telegram, 'name="paper"' ) !== false && strpos( $telegram, '>A5</option>' ) !== false,
    'print page offers orientation selector' => strpos( $telegram, 'name="orientation"' ) !== false,
    'print format switch retains signed invoice parameters' => strpos( $telegram, 'name="sig" value="' ) !== false && strpos( $telegram, 'name="expires" value="' ) !== false,
    'signed invoice verification remains active' => strpos( $telegram, "hash_hmac( 'sha256'" ) !== false,
);
$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) { $failed[] = $name; }
}
if ( $failed ) { fwrite( STDERR, '2.23.14 invoice paper contract failures: ' . implode( ', ', $failed ) . PHP_EOL ); exit( 1 ); }
