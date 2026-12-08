<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Contract/runtime checks for the centralized WBSJ ACC activity log.
 * Run with: php tests/audit-2.23.9-contract.php
 */
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ ); }
if ( ! defined( 'HOUR_IN_SECONDS' ) ) { define( 'HOUR_IN_SECONDS', 3600 ); }
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }

$GLOBALS['wbsj_audit_test_options'] = array();
$GLOBALS['wbsj_audit_test_transients'] = array();
$GLOBALS['wbsj_audit_test_http'] = array();

class WP_Error {
    private $code;
    private $message;
    public function __construct( $code = '', $message = '' ) { $this->code = $code; $this->message = $message; }
    public function get_error_message() { return $this->message; }
}
class WBSJ_ACC_Database {
    public static function table( $name ) { return 'wp_wbsj_acc_' . $name; }
}
class WBSJ_Audit_Test_WPDB {
    public $users = 'wp_users';
    public $inserted = array();
    public function insert( $table, $data, $formats = array() ) { $this->inserted[] = array( $table, $data, $formats ); return 1; }
}
$GLOBALS['wpdb'] = new WBSJ_Audit_Test_WPDB();

function get_option( $name, $default = false ) { return array_key_exists( $name, $GLOBALS['wbsj_audit_test_options'] ) ? $GLOBALS['wbsj_audit_test_options'][ $name ] : $default; }
function update_option( $name, $value, $autoload = null ) { $GLOBALS['wbsj_audit_test_options'][ $name ] = $value; return true; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_textarea_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_unslash( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function get_current_user_id() { return 7; }
function wp_get_current_user() { return (object) array( 'ID' => 7, 'display_name' => 'مدیر آزمایشی' ); }
function current_time( $type ) { return 'timestamp' === $type ? time() : '2026-12-08 12:00:00'; }
function wp_salt( $scheme = 'auth' ) { return 'wbsj-audit-test-salt-' . $scheme; }
function wp_parse_url( $url ) { return parse_url( $url ); }
function wp_json_encode( $value ) { return json_encode( $value, JSON_UNESCAPED_UNICODE ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_transient( $key ) { return $GLOBALS['wbsj_audit_test_transients'][ $key ] ?? false; }
function set_transient( $key, $value, $expiration = 0 ) { $GLOBALS['wbsj_audit_test_transients'][ $key ] = $value; return true; }
function delete_transient( $key ) { unset( $GLOBALS['wbsj_audit_test_transients'][ $key ] ); return true; }
function wp_next_scheduled( $hook ) { return false; }
function wp_schedule_single_event( $timestamp, $hook ) { return true; }
function wp_remote_post( $url, $args = array() ) { $GLOBALS['wbsj_audit_test_http'][] = array( $url, $args ); return array( 'response' => array( 'code' => 204 ) ); }

require_once dirname( __DIR__ ) . '/includes/class-audit.php';

$failures = array();
$pass = static function ( $label, $condition ) use ( &$failures ) {
    echo ( $condition ? 'PASS: ' : 'FAIL: ' ) . $label . PHP_EOL;
    if ( ! $condition ) { $failures[] = $label; }
};

$reflection = new ReflectionClass( 'WBSJ_ACC_Audit' );
$valid_method = $reflection->getMethod( 'valid_webhook_url' );
$valid_method->setAccessible( true );
$encrypt_method = $reflection->getMethod( 'encrypt_webhook' );
$encrypt_method->setAccessible( true );
$decrypt_method = $reflection->getMethod( 'decrypt_webhook' );
$decrypt_method->setAccessible( true );

$webhook = 'https://discord.com/api/webhooks/123456789012345678/ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghi';
$pass( 'official Discord HTTPS webhook is accepted', true === $valid_method->invoke( null, $webhook ) );
$pass( 'non-Discord host is rejected', false === $valid_method->invoke( null, 'https://discord.com.evil.example/api/webhooks/123456789012345678/ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghi' ) );
$pass( 'HTTP webhook is rejected', false === $valid_method->invoke( null, str_replace( 'https://', 'http://', $webhook ) ) );
$pass( 'webhook query strings are rejected', false === $valid_method->invoke( null, $webhook . '?wait=true' ) );

$cipher = $encrypt_method->invoke( null, $webhook );
$pass( 'webhook is encrypted before persistence', is_string( $cipher ) && $cipher !== $webhook && $decrypt_method->invoke( null, $cipher ) === $webhook );

$GLOBALS['wbsj_audit_test_options']['wbsj_acc_audit_settings'] = array(
    'enabled' => 1,
    'mode' => 'database',
    'retention_days' => 30,
    'max_records' => 1000,
    'webhook_cipher' => '',
);
$before_db = count( $GLOBALS['wpdb']->inserted );
WBSJ_ACC_Audit::record( 'invoice_draft_created', 'invoice', 123, 'پیش‌نویس فاکتور آزمایشی' );
$pass( 'database mode stores an audit event', count( $GLOBALS['wpdb']->inserted ) === $before_db + 1 );
$pass( 'stored event includes actor and object reference', isset( $GLOBALS['wpdb']->inserted[ $before_db ][1]['user_id'] ) && 7 === $GLOBALS['wpdb']->inserted[ $before_db ][1]['user_id'] && 123 === $GLOBALS['wpdb']->inserted[ $before_db ][1]['object_id'] );

$GLOBALS['wbsj_audit_test_options']['wbsj_acc_audit_settings'] = array(
    'enabled' => 1,
    'mode' => 'discord',
    'retention_days' => 30,
    'max_records' => 1000,
    'webhook_cipher' => $cipher,
);
$before_db = count( $GLOBALS['wpdb']->inserted );
$before_http = count( $GLOBALS['wbsj_audit_test_http'] );
WBSJ_ACC_Audit::record( 'stock_adjusted', 'stock_document', 88, 'افزایش موجودی کالا' );
$pass( 'Discord-only mode does not write to the audit table', count( $GLOBALS['wpdb']->inserted ) === $before_db );
$pass( 'Discord-only mode dispatches the event to the saved webhook', count( $GLOBALS['wbsj_audit_test_http'] ) === $before_http + 1 && $GLOBALS['wbsj_audit_test_http'][ $before_http ][0] === $webhook );
$pass( 'Discord event dispatch is non-blocking and verifies TLS', false === $GLOBALS['wbsj_audit_test_http'][ $before_http ][1]['blocking'] && true === $GLOBALS['wbsj_audit_test_http'][ $before_http ][1]['sslverify'] );
$pass( 'Discord event payload disables mention parsing', false !== strpos( $GLOBALS['wbsj_audit_test_http'][ $before_http ][1]['body'], '"allowed_mentions":{"parse":[]}' ) );

$GLOBALS['wbsj_audit_test_options']['wbsj_acc_audit_settings']['mode'] = 'both';
$before_db = count( $GLOBALS['wpdb']->inserted );
$before_http = count( $GLOBALS['wbsj_audit_test_http'] );
WBSJ_ACC_Audit::record( 'invoice_issued', 'invoice', 321, 'فاکتور قطعی شد' );
$pass( 'combined mode stores locally and dispatches to Discord', count( $GLOBALS['wpdb']->inserted ) === $before_db + 1 && count( $GLOBALS['wbsj_audit_test_http'] ) === $before_http + 1 );

$GLOBALS['wbsj_audit_test_options']['wbsj_acc_audit_settings']['enabled'] = 0;
$GLOBALS['wbsj_audit_test_options']['wbsj_acc_audit_settings']['mode'] = 'database';
$before_db = count( $GLOBALS['wpdb']->inserted );
$before_http = count( $GLOBALS['wbsj_audit_test_http'] );
WBSJ_ACC_Audit::record( 'payment_created', 'payment', 44, 'دریافت ثبت شد' );
$pass( 'disabled logging leaves business log storage untouched', count( $GLOBALS['wpdb']->inserted ) === $before_db && count( $GLOBALS['wbsj_audit_test_http'] ) === $before_http );

$main = file_get_contents( dirname( __DIR__ ) . '/wbsj-acc.php' );
$admin = file_get_contents( dirname( __DIR__ ) . '/includes/class-admin.php' );
$services = file_get_contents( dirname( __DIR__ ) . '/includes/class-services.php' );
$database = file_get_contents( dirname( __DIR__ ) . '/includes/class-database.php' );
$audit = file_get_contents( dirname( __DIR__ ) . '/includes/class-audit.php' );
$inventory = file_get_contents( dirname( __DIR__ ) . '/includes/class-inventory.php' );
$sms = file_get_contents( dirname( __DIR__ ) . '/includes/class-sms.php' );
$backup = file_get_contents( dirname( __DIR__ ) . '/includes/class-backup.php' );

$pass( 'plugin bootstrap loads the audit module and initializes it', false !== strpos( $main, "includes/class-audit.php" ) && false !== strpos( $main, 'WBSJ_ACC_Audit::init()' ) );
$pass( 'existing service logger delegates to the central audit module', false !== strpos( $services, 'WBSJ_ACC_Audit::record( $event, $type, $object_id, $details )' ) );
$pass( 'LOG page is registered and linked from the dashboard', false !== strpos( $audit, "'wbsj-acc-logs'" ) && false !== strpos( $admin, "'slug' => 'wbsj-acc-logs'" ) );
$pass( 'log page supports search, event, object and date filters', false !== strpos( $audit, 'log_search' ) && false !== strpos( $audit, 'log_event' ) && false !== strpos( $audit, 'log_object' ) && false !== strpos( $audit, 'log_from' ) && false !== strpos( $audit, 'log_to' ) );
$pass( 'retention and maximum row count cleanup are implemented on an hourly schedule', false !== strpos( $audit, 'retention_days' ) && false !== strpos( $audit, 'max_records' ) && false !== strpos( $audit, 'DELETE FROM $table WHERE id < %d' ) && false !== strpos( $audit, "'hourly', self::CLEANUP_HOOK" ) );
$pass( 'no additional audit table is introduced', false === strpos( $database, "table( 'activity_logs' )" ) && false !== strpos( $database, "table( 'audit_logs' )" ) );
$pass( 'inventory receipts and issues include product/quantity detail', false !== strpos( $inventory, '$audit_lines[] = $product->name' ) && false !== strpos( $inventory, 'stock_document_posted' ) );
$pass( 'SMS campaign, invoice and queue operations are forwarded to central audit', false !== strpos( $sms, "'sms_campaign_created'" ) && false !== strpos( $sms, "'sms_invoice_sent'" ) && false !== strpos( $sms, "'sms_queue_batch_processed'" ) );
$pass( 'Telegram and backup administration changes are audited', false !== strpos( $admin, "'telegram_groups_updated'" ) && false !== strpos( $admin, "'backup_settings_updated'" ) && false !== strpos( $backup, "'backup_remote_verified'" ) );

if ( $failures ) {
    fwrite( STDERR, '2.23.9 audit contract failures: ' . implode( ', ', $failures ) . PHP_EOL );
    exit( 1 );
}
echo '2.23.9 audit contract: ok' . PHP_EOL;
