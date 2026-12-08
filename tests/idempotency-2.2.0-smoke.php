<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/** Tests request-token hashing and duplicate-payload conflict handling. */
define( 'ABSPATH', __DIR__ );
class WP_Error {
    private $code;
    public function __construct( $code, $message ) { $this->code = $code; }
    public function get_error_code() { return $this->code; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
class WBSJ_Idempotency_WPDB {
    public $record = null;
    public function prepare( $query, ...$args ) { return $query; }
    public function get_row( $query ) { return $this->record; }
}
require_once dirname( __DIR__ ) . '/includes/class-services.php';
$GLOBALS['wpdb'] = new WBSJ_Idempotency_WPDB();
$key_method = new ReflectionMethod( 'WBSJ_ACC_Services', 'idempotency_key' );
$key_method->setAccessible( true );
$fingerprint_method = new ReflectionMethod( 'WBSJ_ACC_Services', 'request_fingerprint' );
$fingerprint_method->setAccessible( true );
$record_method = new ReflectionMethod( 'WBSJ_ACC_Services', 'idempotent_record' );
$record_method->setAccessible( true );
$assert = static function ( $condition, $message ) {
    if ( ! $condition ) { fwrite( STDERR, 'FAIL: ' . $message . PHP_EOL ); exit( 1 ); }
};

$token = '7d444840-9dc0-11d1-b245-5ffdce74fad2';
$key = $key_method->invoke( null, $token );
$assert( 64 === strlen( $key ) && $key === hash( 'sha256', $token ), 'UUID is stored as SHA-256 token hash' );
$assert( '' === $key_method->invoke( null, 'not-a-uuid' ), 'malformed request token is rejected' );
$payload = array( 'invoice_id' => 10, 'amount' => 5000, 'method' => 'card' );
$hash = $fingerprint_method->invoke( null, $payload );
$assert( $hash === $fingerprint_method->invoke( null, $payload ), 'same payload has stable fingerprint' );
$assert( $hash !== $fingerprint_method->invoke( null, array( 'invoice_id' => 10, 'amount' => 6000, 'method' => 'card' ) ), 'changed payload has a different fingerprint' );
$GLOBALS['wpdb']->record = (object) array( 'id' => 55, 'request_hash' => $hash );
$duplicate = $record_method->invoke( null, 'wp_wbsj_acc_payments', $key, $hash );
$assert( is_object( $duplicate ) && 55 === (int) $duplicate->id, 'same token and payload resolve to existing record' );
$conflict = $record_method->invoke( null, 'wp_wbsj_acc_payments', $key, str_repeat( '0', 64 ) );
$assert( is_wp_error( $conflict ) && 'idempotency_conflict' === $conflict->get_error_code(), 'same token with changed payload is rejected' );

echo "6 idempotency unit checks passed\n";
