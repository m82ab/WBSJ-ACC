<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', sys_get_temp_dir() . '/' );
class WP_Error {
    private $code;
    private $message;
    public function __construct( $code, $message ) { $this->code = $code; $this->message = $message; }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function wp_remote_request( $url, $args ) {
    $GLOBALS['wbsj_multipart_calls'][] = array( 'url' => $url, 'args' => $args );
    $body = '';
    $etag = '"etag-part"';
    if ( 'POST' === $args['method'] && false !== strpos( $url, 'uploads=' ) ) {
        $body = '<InitiateMultipartUploadResult><UploadId>upload-test-123</UploadId></InitiateMultipartUploadResult>';
    }
    return array( 'response' => array( 'code' => 200 ), 'body' => $body, 'headers' => array( 'etag' => $etag ) );
}
function wp_remote_retrieve_response_code( $response ) { return (int) $response['response']['code']; }
function wp_remote_retrieve_body( $response ) { return (string) ( $response['body'] ?? '' ); }
function wp_remote_retrieve_header( $response, $header ) { return $response['headers'][strtolower( $header )] ?? ''; }

require dirname( __DIR__ ) . '/includes/class-remote-storage.php';

$config = array(
    'remote_provider' => 's3',
    's3_endpoint' => 'https://s3.example.test',
    's3_region' => 'eu-central-1',
    's3_bucket' => 'wbsj-accounting-backups',
    's3_prefix' => 'wbsj-acc',
    's3_path_style' => 1,
    's3_access_key' => 'TESTACCESSKEY',
    's3_secret_key' => 'test-secret-key',
);
$file = tempnam( sys_get_temp_dir(), 'wbsjacc-multipart-' );
$handle = fopen( $file, 'wb' );
ftruncate( $handle, 33554433 ); // Just above the single PUT threshold.
fclose( $handle );

$result = WBSJ_ACC_Remote_Storage::upload_file( $file, 'wbsj-acc/large-backup.wbac', $config );
if ( true !== $result ) {
    fwrite( STDERR, "FAIL: multipart upload did not complete\n" );
    exit( 1 );
}
$calls = $GLOBALS['wbsj_multipart_calls'];
$methods = array_map( function( $call ) { return $call['args']['method']; }, $calls );
if ( 1 !== count( array_filter( $calls, function( $call ) { return 'POST' === $call['args']['method'] && false !== strpos( $call['url'], 'uploads=' ); } ) ) ) {
    fwrite( STDERR, "FAIL: multipart initialization missing\n" );
    exit( 1 );
}
if ( 1 !== count( array_filter( $calls, function( $call ) { return 'POST' === $call['args']['method'] && false !== strpos( $call['url'], 'uploadId=upload-test-123' ); } ) ) ) {
    fwrite( STDERR, "FAIL: multipart completion missing\n" );
    exit( 1 );
}
$parts = array_filter( $calls, function( $call ) { return 'PUT' === $call['args']['method'] && false !== strpos( $call['url'], 'partNumber=' ); } );
if ( 5 !== count( $parts ) || count( $calls ) !== 7 ) {
    fwrite( STDERR, "FAIL: multipart parts count incorrect\n" );
    exit( 1 );
}
// Reconstruct and verify the SigV4 signature for every multipart operation, including signed query strings.
foreach ( $calls as $call ) {
    $headers = $call['args']['headers'];
    preg_match( '/SignedHeaders=([^,]+), Signature=([a-f0-9]{64})$/', $headers['Authorization'], $auth_match );
    preg_match( '/Credential=[^\/]+\/([^,]+)/', $headers['Authorization'], $scope_match );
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
    $url = parse_url( $call['url'] );
    $query_values = array();
    parse_str( $url['query'] ?? '', $query_values );
    $query_pairs = array();
    foreach ( $query_values as $key => $value ) {
        $query_pairs[] = rawurlencode( (string) $key ) . '=' . rawurlencode( (string) $value );
    }
    sort( $query_pairs, SORT_STRING );
    $canonical_query = implode( '&', $query_pairs );
    $payload_hash = $headers['x-amz-content-sha256'];
    $canonical_request = $call['args']['method'] . "\n" . $url['path'] . "\n" . $canonical_query . "\n" . $canonical_headers . "\n" . $signed_headers . "\n" . $payload_hash;
    $amz_date = $headers['x-amz-date'];
    $date = substr( $amz_date, 0, 8 );
    $string_to_sign = "AWS4-HMAC-SHA256\n" . $amz_date . "\n" . $scope . "\n" . hash( 'sha256', $canonical_request );
    $date_key = hash_hmac( 'sha256', $date, 'AWS4test-secret-key', true );
    $region_key = hash_hmac( 'sha256', 'eu-central-1', $date_key, true );
    $service_key = hash_hmac( 'sha256', 's3', $region_key, true );
    $signing_key = hash_hmac( 'sha256', 'aws4_request', $service_key, true );
    $signature = hash_hmac( 'sha256', $string_to_sign, $signing_key );
    if ( ! hash_equals( $signature, $auth_match[2] ) ) {
        fwrite( STDERR, "FAIL: multipart request SigV4 signature mismatch\n" );
        exit( 1 );
    }
}
unlink( $file );
echo "8 S3 multipart workflow/signature tests passed\n";
