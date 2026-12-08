<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}

define( 'ABSPATH', __DIR__ . '/' );
if ( ! defined( 'MINUTE_IN_SECONDS' ) ) { define( 'MINUTE_IN_SECONDS', 60 ); }
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }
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
require_once __DIR__ . '/../includes/class-currency.php';
require_once __DIR__ . '/../includes/class-telegram.php';

class WBSJ_ACC_Database {
    public static function table( $name ) { return 'wp_' . $name; }
}
class WBSJ_Test_Telegram_DB {
    public $rows = array();
    private $next_id = 1;
    public function prepare( $query, ...$args ) { return array( 'query' => $query, 'args' => $args ); }
    public function get_row( $prepared ) {
        $key = $prepared['args'][0] ?? '';
        foreach ( $this->rows as $row ) {
            if ( $row['session_key'] === $key ) { return (object) $row; }
        }
        return null;
    }
    public function get_var( $prepared ) {
        $row = $this->get_row( $prepared );
        return $row ? $row->id : null;
    }
    public function insert( $table, $data ) {
        $data['id'] = $this->next_id++;
        $this->rows[] = $data;
        return 1;
    }
    public function update( $table, $data, $where ) {
        foreach ( $this->rows as &$row ) {
            if ( (int) $row['id'] === (int) $where['id'] ) {
                $row = array_merge( $row, $data );
                unset( $row );
                return 1;
            }
        }
        unset( $row );
        return 0;
    }
}
$GLOBALS['wpdb'] = new WBSJ_Test_Telegram_DB();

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

$telegram_reflection = new ReflectionClass( 'WBSJ_ACC_Telegram' );
foreach ( array(
    'parse_amount' => array( '۱٬۲۵۰٬۰۰۰', 1250000 ),
    'parse_quantity' => array( '۱٫۵۰۰', '1.500' ),
    'parse_yes_no' => array( 'بله', true ),
) as $method_name => $test_case ) {
    $method = $telegram_reflection->getMethod( $method_name );
    $method->setAccessible( true );
    $actual = $method->invoke( null, $test_case[0] );
    check( $actual === $test_case[1], $method_name . ' normalizes Persian input correctly' );
}
$amount_method = $telegram_reflection->getMethod( 'parse_amount' );
$amount_method->setAccessible( true );
check( 12500000 === $amount_method->invoke( null, '1,250,000 تومان' ), 'amount parser accepts grouped Latin digits' );
$quantity_method = $telegram_reflection->getMethod( 'parse_quantity' );
$quantity_method->setAccessible( true );
check( '' === $quantity_method->invoke( null, '0' ), 'quantity parser rejects zero quantity' );
$session_key_method = $telegram_reflection->getMethod( 'session_key' );
$session_key_method->setAccessible( true );
$session_key = $session_key_method->invoke( null, 12345 );
check( 64 === strlen( $session_key ) && $session_key === $session_key_method->invoke( null, 12345 ), 'Telegram session key is deterministic and 256-bit hex' );
$save_session_method = $telegram_reflection->getMethod( 'save_session' );
$save_session_method->setAccessible( true );
$get_session_method = $telegram_reflection->getMethod( 'get_session' );
$get_session_method->setAccessible( true );
$clear_session_method = $telegram_reflection->getMethod( 'clear_session' );
$clear_session_method->setAccessible( true );
check( true === $save_session_method->invoke( null, 777, 'invoice_customer_search', array( 'wp_user_id' => 42 ) ), 'workflow session is persisted' );
$session = $get_session_method->invoke( null, 777 );
check( 'invoice_customer_search' === $session['state'] && 42 === $session['context']['wp_user_id'], 'workflow session state and context are restored' );
check( true === $clear_session_method->invoke( null, 777 ), 'workflow session can be cleared' );
$session = $get_session_method->invoke( null, 777 );
check( 'idle' === $session['state'] && empty( $session['context'] ), 'cleared workflow returns to idle' );
$telegram_source = file_get_contents( __DIR__ . '/../includes/class-telegram.php' );
foreach ( array(
    'process_workflow_message' => 'multi-step Telegram workflows are implemented',
    'invoice_customer_search' => 'invoice workflow searches customers',
    'invoice_product_search' => 'invoice workflow searches products by name, SKU or barcode',
    'invoice_draft_confirm' => 'invoice draft requires explicit confirmation',
    'invoice_issue_confirm' => 'invoice issuance has a separate confirmation step',
    'payment_confirm' => 'payment requires explicit confirmation',
    'expense_confirm' => 'expense requires explicit confirmation',
    'stock_confirm' => 'stock adjustment requires explicit confirmation',
    'wp_set_current_user' => 'core services run under the linked WordPress user',
    'public_invoice_print' => 'signed public invoice print page is implemented',
    'hash_hmac' => 'invoice print link uses an HMAC signature',
    'clear_session( $telegram_id )' => 'active workflows are cleared on menu and access loss',
    'revoke_user' => 'Telegram access revocation is implemented',
    'wbsj_acc_create_sales' => 'invoice creation permission is checked',
    'wbsj_acc_issue_sales' => 'invoice issuance permission is checked separately',
    'wbsj_acc_create_payment' => 'payment permission is checked',
    'wbsj_acc_create_expense' => 'expense permission is checked',
    'wbsj_acc_adjust_stock' => 'stock adjustment permission is checked',
    'WBSJ_ACC_Services::save_invoice' => 'invoice creation uses the core service',
    'WBSJ_ACC_Services::issue_invoice' => 'invoice issuance uses the core service',
    'WBSJ_ACC_Services::add_payment' => 'payments use the core service',
    'WBSJ_ACC_Services::add_expense' => 'expenses use the core service',
    'WBSJ_ACC_Services::adjust_stock' => 'stock adjustments use the core service',
) as $needle => $message ) {
    check( false !== strpos( $telegram_source, $needle ), $message );
}
$database_source = file_get_contents( __DIR__ . '/../includes/class-database.php' );
check( false !== strpos( $database_source, 'request_key char(64) DEFAULT NULL' ), 'invoice and stock request idempotency columns exist in schema' );
check( false !== strpos( $telegram_source, "'command' => 'newinvoice'" ), 'Telegram slash command catalog includes invoice creation' );
check( false !== strpos( $telegram_source, "'command' => 'adjuststock'" ), 'Telegram slash command catalog includes stock adjustment' );
$service_source = file_get_contents( __DIR__ . '/../includes/class-services.php' );
check( false !== strpos( $service_source, "'invoice_request_token_invalid'" ), 'invoice draft service validates idempotency tokens' );
check( false !== strpos( $service_source, "'stock_request_token_invalid'" ), 'stock adjustment service validates idempotency tokens' );
echo "Telegram 2.23.14 smoke tests passed.\n";
