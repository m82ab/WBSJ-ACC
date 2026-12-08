<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );

$hidden_pages = array(
    'wbsj-acc-service-invoices', 'wbsj-acc-suppliers', 'wbsj-acc-product-catalog',
    'wbsj-acc-barcode-label', 'wbsj-acc-import', 'wbsj-acc-stock-documents',
    'wbsj-acc-reservations', 'wbsj-acc-stock-ledger', 'wbsj-acc-expenses',
    'wbsj-acc-woocommerce', 'wbsj-acc-telegram', 'wbsj-acc-chart',
    'wbsj-acc-journals', 'wbsj-acc-trial-balance', 'wbsj-acc-treasury',
    'wbsj-acc-checks', 'wbsj-acc-periods', 'wbsj-acc-returns',
    'wbsj-acc-projects', 'wbsj-acc-reconciliation', 'wbsj-acc-access',
    'wbsj-acc-backups',
);

if ( strpos( $admin, 'remove_submenu_page(' ) !== false ) {
    fwrite( STDERR, "FAIL: a submenu page is still removed from WordPress registration\n" );
    exit( 1 );
}
if ( strpos( $admin, "add_action( 'admin_head', array( \$this, 'compact_menu_styles' ), 99 )" ) === false ||
     strpos( $admin, "add_action( 'admin_footer', array( \$this, 'compact_menu_script' ), 99 )" ) === false ) {
    fwrite( STDERR, "FAIL: presentation-only compact menu hooks are missing\n" );
    exit( 1 );
}
foreach ( $hidden_pages as $slug ) {
    if ( false === strpos( $admin, "'" . $slug . "'" ) ) {
        fwrite( STDERR, "FAIL: compact page slug missing: " . $slug . PHP_EOL );
        exit( 1 );
    }
    if ( false === strpos( $admin, "add_submenu_page( 'wbsj-acc'" ) ) {
        fwrite( STDERR, "FAIL: WordPress submenu registration missing\n" );
        exit( 1 );
    }
}
if ( false === strpos( $admin, 'WordPress uses the registered submenu tree' ) ) {
    fwrite( STDERR, "FAIL: direct-access regression rationale missing\n" );
    exit( 1 );
}
if ( false === strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) ) {
    fwrite( STDERR, "FAIL: runtime version not updated\n" );
    exit( 1 );
}
echo "PASS: " . count( $hidden_pages ) . " compact pages remain registered and are hidden presentation-only\n";
