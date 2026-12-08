<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
}
function wp_salt( $scheme = 'auth' ) { return 'stable-test-salt-' . $scheme . '-for-wbsj-acc-tests'; }
function home_url() { return 'https://example.test'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
define( 'ABSPATH', sys_get_temp_dir() . '/' );
define( 'WBSJ_ACC_VERSION', '2.15.0' );
require dirname( __DIR__ ) . '/includes/class-backup.php';

$encrypt = new ReflectionMethod( 'WBSJ_ACC_Backup', 'encrypt_file' );
$decrypt = new ReflectionMethod( 'WBSJ_ACC_Backup', 'decrypt_file' );
$encrypt->setAccessible( true );
$decrypt->setAccessible( true );

$source = tempnam( sys_get_temp_dir(), 'wbsjacc-test-src-' );
$encrypted = tempnam( sys_get_temp_dir(), 'wbsjacc-test-enc-' );
$restored = tempnam( sys_get_temp_dir(), 'wbsjacc-test-out-' );
$payload = str_repeat( "WBSJ ACC backup integrity test\n", 6000 ) . random_bytes( 137 );
file_put_contents( $source, $payload );

$result = $encrypt->invoke( null, $source, $encrypted );
if ( true !== $result ) {
    fwrite( STDERR, "FAIL: encryption failed\n" );
    exit( 1 );
}
$result = $decrypt->invoke( null, $encrypted, $restored );
if ( true !== $result || file_get_contents( $restored ) !== $payload ) {
    fwrite( STDERR, "FAIL: decrypt round trip mismatch\n" );
    exit( 1 );
}

$contents = file_get_contents( $encrypted );
$contents[50] = chr( ord( $contents[50] ) ^ 1 );
file_put_contents( $encrypted, $contents );
$tamper_result = $decrypt->invoke( null, $encrypted, $restored );
if ( ! is_wp_error( $tamper_result ) ) {
    fwrite( STDERR, "FAIL: tampered archive was accepted\n" );
    exit( 1 );
}

foreach ( array( $source, $encrypted, $restored ) as $file ) {
    if ( is_file( $file ) ) { unlink( $file ); }
}
echo "3 backup encryption/integrity tests passed\n";
