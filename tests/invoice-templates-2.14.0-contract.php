<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );
function sanitize_key( $key ) { return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $key ) ); }
require_once dirname( __DIR__ ) . '/includes/class-invoice-templates.php';

$root = dirname( __DIR__ );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$css = file_get_contents( $root . '/admin/assets/css/admin.css' );
$templates = WBSJ_ACC_Invoice_Templates::all();
$choices = WBSJ_ACC_Invoice_Templates::choices();

$checks = array(
    'plugin header version 2.23.14' => strpos( $plugin, 'Version: 2.23.14' ) !== false,
    'runtime version 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'template registry contains exactly 50 style presets' => count( $templates ) === 50,
    'official form and nine reference layouts are available alongside the 50 base presets' => isset( $choices['official_form'] ) && count( $choices ) === 60,
    'settings render searchable template gallery' => strpos( $admin, 'wbsj-acc-template-gallery' ) !== false && strpos( $admin, 'wbsj-acc-template-search' ) !== false,
    'settings render company logo attachment control' => strpos( $admin, 'invoice_logo_id' ) !== false && strpos( $admin, 'wp_attachment_is_image' ) !== false,
    'media library is enqueued on settings screen' => strpos( $admin, 'wp_enqueue_media()' ) !== false,
    'template selection is validated against registry' => strpos( $admin, 'WBSJ_ACC_Invoice_Templates::is_valid' ) !== false,
    'print page accepts signed template override' => strpos( $telegram, "isset( \$_GET['template'] )" ) !== false && strpos( $telegram, 'name="template"' ) !== false,
    'regular invoice print includes normalized logo' => strpos( $telegram, 'class="brand-logo"' ) !== false && strpos( $telegram, 'object-fit:contain' ) !== false,
    'official form title matches requested Persian form' => strpos( $telegram, 'صورت‌حساب فروش کالا و خدمات' ) !== false,
    'official form contains 11-column structure' => strpos( $telegram, 'official-table' ) !== false && substr_count( $telegram, '<th>' ) >= 22,
    'official form contains seller and buyer panels' => strpos( $telegram, 'مشخصات فروشنده' ) !== false && strpos( $telegram, 'مشخصات خریدار' ) !== false,
    'official form has signature and stamp areas' => strpos( $telegram, 'مهر و امضای فروشنده' ) !== false && strpos( $telegram, 'مهر و امضای خریدار' ) !== false,
    'A4 and A5 paper sizes retained' => strpos( $telegram, "'A4' => array( 'portrait' => array( '210mm', '297mm' ), 'landscape' => array( '297mm', '210mm' ) )" ) !== false && strpos( $telegram, "'A5' => array( 'portrait' => array( '148mm', '210mm' ), 'landscape' => array( '210mm', '148mm' ) )" ) !== false,
    'logo size presets are bounded' => strpos( $telegram, "'small' => '22mm', 'medium' => '32mm', 'large' => '42mm'" ) !== false,
    'gallery and logo styles are included' => strpos( $css, '.wbsj-acc-template-gallery' ) !== false && strpos( $css, '.wbsj-acc-logo-preview' ) !== false,
);
$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) { $failed[] = $name; }
}
if ( $failed ) {
    fwrite( STDERR, '2.23.14 invoice template contract failures: ' . implode( ', ', $failed ) . PHP_EOL );
    exit( 1 );
}
