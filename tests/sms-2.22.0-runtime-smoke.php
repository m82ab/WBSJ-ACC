<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ );
define( 'MINUTE_IN_SECONDS', 60 );
define( 'DAY_IN_SECONDS', 86400 );
function add_action() {}
function add_filter() {}
function wp_next_scheduled() { return false; }
function wp_schedule_event() {}
function wp_schedule_single_event() {}
function wp_unschedule_event() {}
function flush_rewrite_rules() {}
function update_option( $key, $value, $autoload = null ) { $GLOBALS['sms_options'][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { return $GLOBALS['sms_options'][ $key ] ?? $default; }
function wp_salt( $scheme = 'auth' ) { return 'stable-test-salt-for-wbsj-sms'; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_remote_post( $url, $args = array() ) {
    $GLOBALS['sms_last_request'] = array( $url, $args );
    return array( 'response' => array( 'code' => 200 ), 'body' => $GLOBALS['sms_mock_body'] ?? '1234567' );
}
function wp_remote_retrieve_response_code( $response ) { return $response['response']['code'] ?? 0; }
function wp_remote_retrieve_body( $response ) { return $response['body'] ?? ''; }
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
$GLOBALS['sms_options'] = array();
require_once dirname( __DIR__ ) . '/includes/class-sms.php';

$encrypt = new ReflectionMethod( 'WBSJ_ACC_SMS', 'encrypt_secret' );
$encrypt->setAccessible( true );
$decrypt = new ReflectionMethod( 'WBSJ_ACC_SMS', 'decrypt_secret' );
$decrypt->setAccessible( true );
$normalize = new ReflectionMethod( 'WBSJ_ACC_SMS', 'normalize_phone' );
$normalize->setAccessible( true );
$send = new ReflectionMethod( 'WBSJ_ACC_SMS', 'send_provider' );
$send->setAccessible( true );

$cipher = $encrypt->invoke( null, 'test-api-key-123' );
if ( is_wp_error( $cipher ) || 'test-api-key-123' !== $decrypt->invoke( null, $cipher ) ) {
    fwrite( STDERR, "FAIL: API key encryption round-trip\n" );
    exit( 1 );
}
if ( '09123456789' !== $normalize->invoke( null, '+98 912 345 6789' ) ||
     '09123456789' !== $normalize->invoke( null, '۰۰۹۸۹۱۲۳۴۵۶۷۸۹' ) ) {
    fwrite( STDERR, "FAIL: Iranian mobile normalization\n" );
    exit( 1 );
}
$GLOBALS['sms_options']['wbsj_acc_sms_settings'] = array(
    'username' => 'demo-user',
    'api_key_cipher' => $cipher,
    'sender' => '5000xxxx',
    'enabled' => 1,
);
$GLOBALS['sms_mock_body'] = '{"Value":"1200","RetStatus":1,"StrRetStatus":"Ok"}';
$credit = WBSJ_ACC_SMS::test_connection();
if ( is_wp_error( $credit ) || '1200' !== $credit['credit'] ) {
    fwrite( STDERR, "FAIL: GetCredit success parsing\n" );
    exit( 1 );
}
$GLOBALS['sms_mock_body'] = '0';
$zero_credit = WBSJ_ACC_SMS::test_connection();
if ( is_wp_error( $zero_credit ) || '0' !== $zero_credit['credit'] ) {
    fwrite( STDERR, "FAIL: zero SMS credit should still mean authenticated connection\n" );
    exit( 1 );
}
$GLOBALS['sms_mock_body'] = '1234567';
$sent = $send->invoke( null, '09123456789', 'test message', false );
if ( is_wp_error( $sent ) || '1234567' !== $sent['rec_id'] ) {
    fwrite( STDERR, "FAIL: SendSMS response parsing\n" );
    exit( 1 );
}
if ( 'https://rest.payamak-panel.com/api/SendSMS/SendSMS' !== $GLOBALS['sms_last_request'][0] ||
     empty( $GLOBALS['sms_last_request'][1]['sslverify'] ) ) {
    fwrite( STDERR, "FAIL: provider request must use fixed HTTPS with TLS verification\n" );
    exit( 1 );
}
$GLOBALS['sms_options']['wbsj_acc_sms_settings']['domain_name'] = 'example.ir';
$GLOBALS['sms_mock_body'] = '<SendWithDomainResponse><SendWithDomainResult>1</SendWithDomainResult></SendWithDomainResponse>';
$domain_sent = $send->invoke( null, '09123456789', 'invoice link', true );
if ( is_wp_error( $domain_sent ) || 'accepted-domain' !== $domain_sent['code'] || '' !== $domain_sent['rec_id'] ) {
    fwrite( STDERR, "FAIL: SendWithDomain success code handling\n" );
    exit( 1 );
}
if ( 'https://api.payamak-panel.com/post/Send.asmx' !== $GLOBALS['sms_last_request'][0] ||
     empty( $GLOBALS['sms_last_request'][1]['sslverify'] ) ) {
    fwrite( STDERR, "FAIL: SendWithDomain must use HTTPS with TLS verification\n" );
    exit( 1 );
}
$GLOBALS['sms_mock_body'] = '<SendWithDomainResponse><SendWithDomainResult>2</SendWithDomainResult></SendWithDomainResponse>';
$domain_rejected = $send->invoke( null, '09123456789', 'invoice link', true );
if ( ! is_wp_error( $domain_rejected ) ) {
    fwrite( STDERR, "FAIL: SendWithDomain rejection code handling\n" );
    exit( 1 );
}
echo "PASS: encryption, phone normalization, GetCredit, SendSMS and SendWithDomain runtime smoke checks\n";
