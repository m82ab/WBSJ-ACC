<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Contract checks for the 2.23.14 reference invoice refinement.
 * Run with: php tests/invoice-reference-templates-2.23.14-contract.php
 */
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ ); }
if ( ! function_exists( 'sanitize_key' ) ) {
    function sanitize_key( $key ) {
        return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
    }
}
require_once dirname( __DIR__ ) . '/includes/class-invoice-templates.php';

$failures = array();
$pass = static function ( $label, $condition ) use ( &$failures ) {
    echo ( $condition ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
    if ( ! $condition ) { $failures[] = $label; }
};

$main = file_get_contents( dirname( __DIR__ ) . '/wbsj-acc.php' );
$telegram = file_get_contents( dirname( __DIR__ ) . '/includes/class-telegram.php' );
$templates = file_get_contents( dirname( __DIR__ ) . '/includes/class-invoice-templates.php' );
$choices = WBSJ_ACC_Invoice_Templates::choices();

$pass( 'plugin header version is 2.23.14', false !== strpos( $main, 'Version: 2.23.14' ) );
$pass( 'runtime version is 2.23.14', false !== strpos( $main, "WBSJ_ACC_VERSION', '2.23.14'" ) );
$pass( 'all nine supplied reference templates remain registered', count( array_intersect( array(
    'ref_official_classic', 'ref_service_navy_gold', 'ref_commercial_proposal', 'ref_qr_compact',
    'ref_banded_black', 'ref_capsule_compact', 'ref_invoice_receipt', 'ref_green_summary', 'ref_official_statement',
), array_keys( $choices ) ) ) === 9 );
$pass( 'first reference template has its own numbered 11-column heading', false !== strpos( $telegram, '<tr class="t-col-numbers"><th>۱</th><th>۲</th><th>۳</th><th>۴</th><th>۵</th><th>۶</th><th>۷</th><th>۸</th><th>۹</th><th>۱۰</th><th>۱۱</th></tr>' ) );
$pass( 'first reference template includes seller and buyer blocks', false !== strpos( $telegram, 'مشخصات فروشنده</div>' ) && false !== strpos( $telegram, 'مشخصات خریدار</div>' ) );
$pass( 'first reference template includes payment, notes, bank and signature areas', false !== strpos( $telegram, 't-invoice-lower' ) && false !== strpos( $telegram, 'اطلاعات بانکی فروشنده' ) && false !== strpos( $telegram, 'مهر و امضای خریدار' ) );
$pass( 'bank data is sourced from active treasury accounts', false !== strpos( $telegram, 'WBSJ_ACC_Finance::treasury_accounts()' ) && false !== strpos( $telegram, "'bank' !== ( \$treasury_account->account_type ?? '' )" ) );
$pass( 'encrypted bank fields use AES-256-GCM decryption', false !== strpos( $telegram, 'openssl_decrypt' ) && false !== strpos( $telegram, "'aes-256-gcm'" ) );
$pass( 'reference templates have server-side A4 orientation defaults', false !== strpos( $telegram, "'ref_official_classic'   => 'landscape'" ) && false !== strpos( $telegram, "'ref_qr_compact'         => 'portrait'" ) );

if ( $failures ) {
    fwrite( STDERR, '2.23.14 reference template contract failures: ' . implode( ', ', $failures ) . PHP_EOL );
    exit( 1 );
}
echo '2.23.14 reference template contract: ok' . PHP_EOL;
