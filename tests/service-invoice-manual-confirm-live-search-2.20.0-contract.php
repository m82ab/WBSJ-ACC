<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Static integration contract checks for WBSJ ACC 2.23.14.
 */
$root = dirname( __DIR__ );
$services = file_get_contents( $root . '/includes/class-services.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$reports = file_get_contents( $root . '/includes/class-reports.php' );
$operations = file_get_contents( $root . '/includes/class-operations.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$js = file_get_contents( $root . '/admin/assets/js/admin.js' );
$css = file_get_contents( $root . '/admin/assets/css/admin.css' );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );

$service_warehouse = '$warehouse_id = ( ' . "'service'" . ' === $type ) ? 0';
$service_expense = "if ( 'service' === " . '$invoice->type' . ' )';
$service_payment = "in_array( " . '$invoice->type' . ", array( 'purchase', 'service' ), true ) ? 'out' : 'in'";

$checks = array(
    'version bumped to 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'service type accepted by invoice service' => strpos( $services, "array( 'sale', 'purchase', 'service' )" ) !== false,
    'service invoice has no warehouse requirement' => strpos( $services, $service_warehouse ) !== false,
    'service invoice does not deduct stock' => strpos( $services, "'deduct_stock' => " . '$deduct_stock' ) !== false,
    'manual lines are saved without product auto-creation' => strpos( substr( $services, strpos( $services, 'public static function save_invoice' ), strpos( $services, 'public static function issue_invoice' ) - strpos( $services, 'public static function save_invoice' ) ), "'product_id' => " . '$is_manual_line ? 0 : $product_id' ) !== false,
    'manual line decision is required in admin flow' => strpos( $services, 'manual_item_decision_required' ) !== false,
    'manual catalog addition does not fabricate stock' => strpos( $services, "'track_stock' => 0" ) !== false && strpos( $services, "'unlimited_stock' => 1" ) !== false,
    'service invoices post as service expense' => strpos( $services, $service_expense ) !== false,
    'service payments are outgoing' => strpos( $services, $service_payment ) !== false,
    'service invoice submenu exists' => strpos( $admin, "'wbsj-acc-service-invoices'" ) !== false,
    'service manual item confirmation modal exists' => strpos( $admin, 'data-wbsj-manual-modal' ) !== false,
    'service manual decision array is passed to service layer' => strpos( $admin, '$manual_item_decisions' ) !== false,
    'live searchable party selector exists' => strpos( $admin, 'wbsj-live-search-select' ) !== false,
    'live searchable dropdown implementation exists' => strpos( $js, 'enhanceSearchableSelect' ) !== false && strpos( $js, 'normalizeSearchText' ) !== false,
    'dropdown is rendered in viewport layer' => strpos( $js, 'document.body.appendChild(panel)' ) !== false,
    'searchable dropdown styling exists' => strpos( $css, '.wbsj-live-select-options' ) !== false,
    'supplier balances include service invoices' => strpos( $operations, "type IN ('purchase','service')" ) !== false,
    'payable report includes service invoices' => strpos( $reports, "type IN ('purchase','service')" ) !== false,
    'service invoice print joins suppliers' => strpos( $telegram, "WBSJ_ACC_Database::table( 'suppliers' )" ) !== false,
    'service invoice print identifies the installer as service provider' => strpos( $telegram, 'مشخصات نصاب / ارائه‌دهنده خدمات' ) !== false,
    'service invoice print identifies the company as employer' => strpos( $telegram, 'مشخصات کارفرما / خریدار خدمات' ) !== false,
    'service invoice signature roles are reversed correctly' => strpos( $telegram, 'مهر و امضای کارفرما' ) !== false && strpos( $telegram, 'مهر و امضای نصاب / ارائه‌دهنده خدمات' ) !== false,
);

$failed = array();
foreach ( $checks as $name => $passed ) {
    if ( ! $passed ) {
        $failed[] = $name;
    }
}
if ( $failed ) {
    fwrite( STDERR, "FAIL: " . implode( '; ', $failed ) . PHP_EOL );
    exit( 1 );
}
echo "PASS: " . count( $checks ) . " service/manual-item/search contracts" . PHP_EOL;
