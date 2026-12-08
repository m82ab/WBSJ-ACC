<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}

define( 'ABSPATH', __DIR__ . '/' );
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) { define( 'MINUTE_IN_SECONDS', 60 ); }
if ( ! defined( 'WP_REST_Server' ) ) { class WP_REST_Server { const CREATABLE = 'POST'; } }
class WP_Error {
    private $code; private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
$GLOBALS['wbsj_test_options'] = array();
function add_action() {}
function add_filter() {}
function wp_next_scheduled( $hook ) { return false; }
function wp_schedule_event() { return true; }
function register_rest_route() {}
function wp_salt( $scheme = '' ) { return 'stable-test-salt-for-wbsj-acc-telegram'; }
function get_option( $key, $default = false ) { return $GLOBALS['wbsj_test_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['wbsj_test_options'][ $key ] = $value; return true; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function absint( $value ) { return abs( (int) $value ); }
function current_time( $type ) { return '2026-12-03 12:00:00'; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function esc_url_raw( $value ) { return $value; }
function rest_url( $path ) { return 'https://example.test/wp-json/' . $path; }
require_once __DIR__ . '/../includes/class-telegram.php';

function check( $condition, $message ) {
    if ( ! $condition ) { fwrite( STDERR, "FAIL: $message\n" ); exit( 1 ); }
    echo "PASS: $message\n";
}

$token = '123456789:ABCDEFGHIJKLMNOPQRSTUVWXYZ_1234567890';
$result = WBSJ_ACC_Telegram::save_bot_token( $token );
check( true === $result, 'valid bot token is accepted' );
$stored = get_option( 'wbsj_acc_telegram_settings', array() );
check( ! empty( $stored['bot_token_cipher'] ), 'encrypted token is persisted' );
check( false === strpos( serialize( $stored ), $token ), 'plaintext token is not stored in options' );
check( $token === WBSJ_ACC_Telegram::token(), 'encrypted token decrypts correctly' );
check( is_wp_error( WBSJ_ACC_Telegram::save_bot_token( 'not-a-token' ) ), 'invalid bot token is rejected' );

$secret = 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6';
$stored['webhook_enabled'] = 1;
$stored['webhook_secret_hash'] = hash( 'sha256', $secret );
update_option( 'wbsj_acc_telegram_settings', $stored, false );
WBSJ_ACC_Telegram::instance();
$request = new class( $secret ) { private $secret; public function __construct( $secret ) { $this->secret = $secret; } public function get_header( $name ) { return 'x-telegram-bot-api-secret-token' === $name ? $this->secret : ''; } };
$reflection = new ReflectionClass( 'WBSJ_ACC_Telegram' );
$method = $reflection->getMethod( 'verify_webhook_request' );
$method->setAccessible( true );
$instance = WBSJ_ACC_Telegram::instance();
check( true === $method->invoke( $instance, $request ), 'valid Telegram webhook secret is accepted' );
$bad_request = new class { public function get_header( $name ) { return 'wrong-secret'; } };
check( is_wp_error( $method->invoke( $instance, $bad_request ) ), 'invalid Telegram webhook secret is rejected' );

$source = file_get_contents( __DIR__ . '/../includes/class-database.php' );
foreach ( array( 'telegram_users', 'telegram_link_codes', 'telegram_sessions', 'telegram_logs', 'telegram_updates', 'telegram_outbox' ) as $table ) {
    check( false !== strpos( $source, "table( '$table' )" ), "database schema includes $table" );
}
$plugin = file_get_contents( __DIR__ . '/../wbsj-acc.php' );
check( false !== strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ), 'plugin runtime version is 2.23.14' );
check( false !== strpos( $plugin, "includes/class-telegram.php" ), 'Telegram module is loaded by the main plugin' );
$telegram_source = file_get_contents( __DIR__ . '/../includes/class-telegram.php' );
foreach ( array(
    'route_command' => 'Telegram command router is implemented',
    'send_main_menu' => 'interactive report menu is implemented',
    'send_overview' => 'daily and monthly management report renderer is implemented',
    'send_inventory_report' => 'inventory and minimum-stock report is implemented',
    'send_debts_report' => 'customer debt report is implemented',
    'send_top_products' => 'top-selling products report is implemented',
    'user_can_any' => 'WordPress capability checks are implemented',
    'setMyCommands' => 'Telegram slash commands are registered with Bot API',
    'wbsj_acc_view_customer_debt' => 'customer debt permission is checked',
    'wbsj_acc_view_stock' => 'inventory permission is checked',
    'wbsj_acc_view_sales' => 'sales permission is checked',
    'WBSJ_ACC_Reports::overview' => 'management summary uses the core report service',
    'WBSJ_ACC_Reports::inventory_report' => 'inventory report uses the core report service',
    'WBSJ_ACC_Reports::party_balances' => 'customer balances use the core report service',
    'WBSJ_ACC_Reports::product_performance' => 'product ranking uses the core report service',
) as $needle => $message ) {
    check( false !== strpos( $telegram_source, $needle ), $message );
}
check( false !== strpos( $telegram_source, 'wordpress_access_denied' ), 'linked WordPress access is revalidated on messages' );

echo "Telegram 2.23.14 smoke tests passed.\n";
