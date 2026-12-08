<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', sys_get_temp_dir() . '/' );
define( 'WBSJ_ACC_VERSION', '2.15.0' );
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_salt( $scheme = 'auth' ) { return 'stable-test-salt-' . $scheme . '-for-wbsj-acc-tests'; }
function home_url() { return 'https://example.test'; }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function trailingslashit( $value ) { return rtrim( (string) $value, '/\\\\' ) . '/'; }
function wp_remote_request( $url, $args ) {
    $GLOBALS['wbsj_remote_request_capture'][] = array( 'url' => $url, 'args' => $args );
    return array( 'response' => array( 'code' => 200 ), 'body' => '', 'headers' => array( 'etag' => '"test-etag"' ) );
}
function wp_remote_retrieve_response_code( $response ) { return (int) $response['response']['code']; }
function wp_remote_retrieve_body( $response ) { return (string) ( $response['body'] ?? '' ); }
function wp_remote_retrieve_header( $response, $header ) { return $response['headers'][strtolower( $header )] ?? ''; }

require dirname( __DIR__ ) . '/includes/class-remote-storage.php';
require dirname( __DIR__ ) . '/includes/class-backup.php';

$encrypt = new ReflectionMethod( 'WBSJ_ACC_Backup', 'encrypt_remote_secret' );
$decrypt = new ReflectionMethod( 'WBSJ_ACC_Backup', 'decrypt_remote_secret' );
$encrypt->setAccessible( true );
$decrypt->setAccessible( true );
$secret = 'AKIA-Example-Secret-Value';
$cipher = $encrypt->invoke( null, $secret );
if ( ! is_string( $cipher ) || $secret !== $decrypt->invoke( null, $cipher ) ) {
    fwrite( STDERR, "FAIL: encrypted remote credential round trip\n" );
    exit( 1 );
}
$tampered = base64_decode( $cipher, true );
$tampered[20] = chr( ord( $tampered[20] ) ^ 1 );
if ( '' !== $decrypt->invoke( null, base64_encode( $tampered ) ) ) {
    fwrite( STDERR, "FAIL: tampered remote credential was accepted\n" );
    exit( 1 );
}

$config = array(
    'remote_provider' => 's3',
    's3_endpoint' => 'https://s3.eu-central-1.example.test',
    's3_region' => 'eu-central-1',
    's3_bucket' => 'wbsj-accounting-backups',
    's3_prefix' => 'private/wbsj-acc',
    's3_path_style' => 1,
    's3_access_key' => 'TESTACCESSKEY',
    's3_secret_key' => 'test-secret-key',
);
$source = tempnam( sys_get_temp_dir(), 'wbsjacc-s3-test-' );
file_put_contents( $source, 'encrypted WBSJ ACC backup test payload' );
$result = WBSJ_ACC_Remote_Storage::upload_file( $source, 'private/wbsj-acc/test-backup.wbac', $config );
if ( true !== $result ) {
    fwrite( STDERR, "FAIL: S3 mock upload failed\n" );
    exit( 1 );
}
$captured = $GLOBALS['wbsj_remote_request_capture'][0] ?? null;
if ( ! $captured || 'PUT' !== $captured['args']['method'] || false === strpos( $captured['url'], '/wbsj-accounting-backups/private/wbsj-acc/test-backup.wbac' ) ) {
    fwrite( STDERR, "FAIL: S3 request URL or method is incorrect\n" );
    exit( 1 );
}
$headers = $captured['args']['headers'];
if ( empty( $headers['Authorization'] ) || ! preg_match( '/Signature=[a-f0-9]{64}$/', $headers['Authorization'] ) || empty( $headers['x-amz-content-sha256'] ) ) {
    fwrite( STDERR, "FAIL: AWS SigV4 authorization header is invalid\n" );
    exit( 1 );
}
$expected_payload_hash = hash( 'sha256', file_get_contents( $source ) );
if ( $expected_payload_hash !== $headers['x-amz-content-sha256'] ) {
    fwrite( STDERR, "FAIL: S3 payload hash mismatch\n" );
    exit( 1 );
}
// Independently reconstruct AWS Signature V4 from the captured HTTP request.
$parsed_url = parse_url( $captured['url'] );
$authorization = $headers['Authorization'];
preg_match( '/SignedHeaders=([^,]+), Signature=([a-f0-9]{64})$/', $authorization, $auth_match );
preg_match( '/Credential=[^\/]+\/([^,]+)/', $authorization, $scope_match );
$signed_headers = $auth_match[1];
$scope = $scope_match[1];
$header_map = array();
foreach ( $headers as $name => $value ) {
    $header_map[ strtolower( $name ) ] = trim( preg_replace( '/\\s+/', ' ', $value ) );
}
$canonical_headers = '';
foreach ( explode( ';', $signed_headers ) as $header_name ) {
    $canonical_headers .= $header_name . ':' . $header_map[ $header_name ] . "\n";
}
$canonical_request = "PUT\n" . $parsed_url['path'] . "\n\n" . $canonical_headers . "\n" . $signed_headers . "\n" . $headers['x-amz-content-sha256'];
$amz_date = $headers['x-amz-date'];
$date = substr( $amz_date, 0, 8 );
$string_to_sign = "AWS4-HMAC-SHA256\n" . $amz_date . "\n" . $scope . "\n" . hash( 'sha256', $canonical_request );
$date_key = hash_hmac( 'sha256', $date, 'AWS4' . $config['s3_secret_key'], true );
$region_key = hash_hmac( 'sha256', $config['s3_region'], $date_key, true );
$service_key = hash_hmac( 'sha256', 's3', $region_key, true );
$signing_key = hash_hmac( 'sha256', 'aws4_request', $service_key, true );
$expected_signature = hash_hmac( 'sha256', $string_to_sign, $signing_key );
if ( ! hash_equals( $expected_signature, $auth_match[2] ) ) {
    fwrite( STDERR, "FAIL: independently reconstructed AWS SigV4 signature mismatch\n" );
    exit( 1 );
}
$virtual_config = $config;
$virtual_config['s3_path_style'] = 0;
$virtual_config['s3_endpoint'] = 'https://s3.eu-central-1.example.test/gateway';
$virtual_result = WBSJ_ACC_Remote_Storage::upload_file( $source, 'private/wbsj-acc/test-backup.wbac', $virtual_config );
$virtual_call = $GLOBALS['wbsj_remote_request_capture'][1] ?? null;
if ( true !== $virtual_result || ! $virtual_call || false === strpos( $virtual_call['url'], 'https://wbsj-accounting-backups.s3.eu-central-1.example.test/gateway/private/wbsj-acc/test-backup.wbac' ) ) {
    fwrite( STDERR, "FAIL: virtual-hosted S3 addressing or endpoint base path failed\n" );
    exit( 1 );
}
$bad_config = $config;
$bad_config['s3_endpoint'] = 'http://remote.example.test';
if ( ! is_wp_error( WBSJ_ACC_Remote_Storage::upload_file( $source, 'backup.wbac', $bad_config ) ) ) {
    fwrite( STDERR, "FAIL: insecure remote HTTP endpoint was accepted\n" );
    exit( 1 );
}
$key_method = new ReflectionMethod( 'WBSJ_ACC_Remote_Storage', 's3_allowed_key' );
$key_method->setAccessible( true );
if ( '' !== $key_method->invoke( null, 'outside/backup.wbac', $config ) ) {
    fwrite( STDERR, "FAIL: S3 object outside configured prefix was accepted\n" );
    exit( 1 );
}
$sftp_path_method = new ReflectionMethod( 'WBSJ_ACC_Remote_Storage', 'sftp_allowed_file_path' );
$sftp_path_method->setAccessible( true );
$sftp_config = array( 'sftp_remote_dir' => '/backups/wbsj-acc' );
if ( '/backups/wbsj-acc/archive.wbac' !== $sftp_path_method->invoke( null, '/backups/wbsj-acc/archive.wbac', $sftp_config ) || '' !== $sftp_path_method->invoke( null, '/etc/archive.wbac', $sftp_config ) || '' !== $sftp_path_method->invoke( null, '/backups/../etc/archive.wbac', $sftp_config ) ) {
    fwrite( STDERR, "FAIL: SFTP remote path confinement failed\n" );
    exit( 1 );
}
$sftp_config = array( 'remote_provider' => 'sftp' );
if ( ! function_exists( 'ssh2_connect' ) && ! is_wp_error( WBSJ_ACC_Remote_Storage::test_connection( $sftp_config ) ) ) {
    fwrite( STDERR, "FAIL: SFTP was not rejected when PHP SSH2 is unavailable\n" );
    exit( 1 );
}
unlink( $source );
echo "8 remote storage crypto/S3/SFTP safety tests passed\n";
