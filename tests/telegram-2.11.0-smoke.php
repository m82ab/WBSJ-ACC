<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * WBSJ ACC 2.15.0 Telegram alerts and group settings contract test.
 */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
$GLOBALS['wbsj_211_options'] = array();
function get_option( $key, $default = false ) { return $GLOBALS['wbsj_211_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['wbsj_211_options'][ $key ] = $value; return true; }
require_once __DIR__ . '/../includes/class-telegram.php';

$failures = array();
$check = static function ( $condition, $message ) use ( &$failures ) {
    if ( ! $condition ) { $failures[] = $message; }
};
$saved = WBSJ_ACC_Telegram::save_group_settings( array(
    'chat_ids' => "-1001234567890\n-1009876543210",
    'notify_low_stock' => 1,
    'notify_check_due' => 1,
    'notify_overdue_debt' => 1,
    'daily_report' => 1,
    'report_time' => '07:45',
    'alerts_time' => '09:15',
    'check_days_ahead' => 5,
    'overdue_days' => 45,
) );
$check( true === $saved, 'valid group settings are accepted' );
$settings = WBSJ_ACC_Telegram::group_settings();
$check( 2 === count( $settings['chat_ids'] ), 'multiple group destinations are persisted' );
$check( -1001234567890 === $settings['chat_ids'][0], 'negative Telegram group chat ID is preserved' );
$check( 1 === $settings['notify_low_stock'], 'group low-stock preference is persisted' );
$check( 1 === $settings['notify_check_due'], 'group check reminder preference is persisted' );
$check( 1 === $settings['notify_overdue_debt'], 'group overdue debt preference is persisted' );
$check( '07:45' === $settings['report_time'], 'daily report time is persisted' );
$check( '09:15' === $settings['alerts_time'], 'operational alert time is persisted' );
$check( 5 === $settings['check_days_ahead'], 'check look-ahead window is persisted' );
$check( 45 === $settings['overdue_days'], 'overdue invoice age threshold is persisted' );

$invalid = WBSJ_ACC_Telegram::save_group_settings( array( 'chat_ids' => '123456789' ) );
$check( is_wp_error( $invalid ), 'positive personal chat IDs are rejected as group destinations' );
$too_many = WBSJ_ACC_Telegram::save_group_settings( array( 'chat_ids' => implode( "\n", array_map( static function ( $n ) { return '-1000000000' . $n; }, range( 1, 11 ) ) ) ) );
$check( is_wp_error( $too_many ), 'more than ten group destinations are rejected' );

if ( $failures ) {
    fwrite( STDERR, implode( "\n", $failures ) . "\n" );
    exit( 1 );
}
echo "Telegram 2.23.14 group settings tests passed.\n";
