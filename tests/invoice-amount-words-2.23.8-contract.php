<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Contract checks for automatic invoice amount in Persian words.
 * Run with: php tests/invoice-amount-words-2.23.14-contract.php
 */
if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', __DIR__ );
}
$GLOBALS['wbsj_acc_test_currency'] = 'ریال';
if ( ! function_exists( 'get_option' ) ) {
    function get_option( $name, $default = false ) {
        if ( 'wbsj_acc_settings' === $name ) {
            return array( 'currency' => $GLOBALS['wbsj_acc_test_currency'] );
        }
        return $default;
    }
}
require_once dirname( __DIR__ ) . '/includes/class-currency.php';

$root     = dirname( __DIR__ );
$plugin   = file_get_contents( $root . '/wbsj-acc.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$failures = array();
$pass     = static function ( $label, $condition ) use ( &$failures ) {
    echo ( $condition ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
    if ( ! $condition ) {
        $failures[] = $label;
    }
};

$pass( 'plugin header version is 2.23.14', false !== strpos( $plugin, 'Version: 2.23.14' ) );
$pass( 'runtime version is 2.23.14', false !== strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) );
$pass( 'zero Rial amount is written correctly', 'صفر ریال تمام' === WBSJ_ACC_Currency::amount_to_words( 0 ) );
$pass( 'large Rial amount is converted into Persian words', 'یک میلیارد و دویست و پنجاه و هفت میلیون و پانصد هزار ریال تمام' === WBSJ_ACC_Currency::amount_to_words( 1257500000 ) );

$GLOBALS['wbsj_acc_test_currency'] = 'تومان';
$pass( 'Toman display uses the selected currency unit', 'یکصد و بیست و پنج میلیون و هفتصد و پنجاه هزار تومان تمام' === WBSJ_ACC_Currency::amount_to_words( 1257500000 ) );
$pass( 'fractional Toman is represented by its exact Rial remainder', 'یکصد و بیست و پنج میلیون و هفتصد و پنجاه هزار تومان و یک ریال' === WBSJ_ACC_Currency::amount_to_words( 1257500001 ) );

$pass( 'standard invoice renderer includes the dynamic amount in words', false !== strpos( $telegram, 'WBSJ_ACC_Currency::amount_to_words( $invoice->total )' ) && false !== strpos( $telegram, 'class="amount-words"' ) );
$pass( 'official 11-column invoice includes the dynamic amount in words', false !== strpos( $telegram, 'class="official-amount-words"' ) );
$pass( 'all nine custom reference layouts use the computed total in words', substr_count( $telegram, '$grand_total_words' ) >= 10 );
$pass( 'old hard-coded green-template sample amount is removed', false === strpos( $telegram, 'یکصد و نود و پنج میلیون و ششصد هزار' ) );
$pass( 'QR template placeholder is populated rather than left blank', false !== strpos( $telegram, 'جمع کل به حروف:</div><div class="ref-box" style="margin-top:6px;min-height:18px;padding:6px 8px"><?php echo esc_html( $grand_total_words ); ?>' ) );

if ( $failures ) {
    fwrite( STDERR, '2.23.14 invoice amount-in-words contract failures: ' . implode( ', ', $failures ) . PHP_EOL );
    exit( 1 );
}
echo '2.23.14 invoice amount-in-words contract: ok' . PHP_EOL;
