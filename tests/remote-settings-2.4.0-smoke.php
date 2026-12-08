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
function get_option( $name, $default = false ) { return $GLOBALS['wbsj_options'][ $name ] ?? $default; }
function update_option( $name, $value, $autoload = null ) { $GLOBALS['wbsj_options'][ $name ] = $value; return true; }
function wp_parse_args( $args, $defaults = array() ) { return array_merge( $defaults, is_array( $args ) ? $args : array() ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $value ) ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
function esc_url_raw( $value ) { return filter_var( $value, FILTER_SANITIZE_URL ); }
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
function wp_next_scheduled( $hook ) { return false; }
function wp_schedule_event( $timestamp, $recurrence, $hook ) { return true; }
function wp_clear_scheduled_hook( $hook ) { return true; }

require dirname( __DIR__ ) . '/includes/class-backup.php';
$GLOBALS['wbsj_options'] = array();

$saved = WBSJ_ACC_Backup::save_settings( array(
    'remote_enabled' => 1,
    'remote_auto_upload' => 1,
    'remote_provider' => 's3',
    's3_endpoint' => 'https://s3.eu-central-1.example.test',
    's3_region' => 'eu-central-1',
    's3_bucket' => 'wbsj-accounting-backups',
    's3_prefix' => 'private/wbsj-acc',
    's3_path_style' => 1,
    's3_access_key' => 'ACCESS-KEY-TEST',
    's3_secret_key' => 'SECRET-KEY-TEST',
) );
if ( is_wp_error( $saved ) ) {
    fwrite( STDERR, "FAIL: save remote settings\n" );
    exit( 1 );
}
$raw = $GLOBALS['wbsj_options']['wbsj_acc_backup_settings'];
if ( isset( $raw['s3_access_key'] ) || isset( $raw['s3_secret_key'] ) || false !== strpos( $raw['s3_access_key_enc'], 'ACCESS-KEY-TEST' ) ) {
    fwrite( STDERR, "FAIL: remote credentials were stored as plaintext\n" );
    exit( 1 );
}
$public = WBSJ_ACC_Backup::settings();
if ( isset( $public['s3_access_key'] ) || empty( $public['s3_access_key_configured'] ) || empty( $public['s3_secret_key_configured'] ) ) {
    fwrite( STDERR, "FAIL: public settings exposed or misreported credentials\n" );
    exit( 1 );
}
$method = new ReflectionMethod( 'WBSJ_ACC_Backup', 'remote_config' );
$method->setAccessible( true );
$config = $method->invoke( null );
if ( 'ACCESS-KEY-TEST' !== $config['s3_access_key'] || 'SECRET-KEY-TEST' !== $config['s3_secret_key'] ) {
    fwrite( STDERR, "FAIL: remote credentials did not decrypt\n" );
    exit( 1 );
}
$snapshot_method = new ReflectionMethod( 'WBSJ_ACC_Backup', 'remote_config_snapshot' );
$snapshot_method->setAccessible( true );
$snapshot = $snapshot_method->invoke( null, $config );
if ( false !== strpos( $snapshot, 'ACCESS-KEY-TEST' ) || false !== strpos( $snapshot, 'SECRET-KEY-TEST' ) || false === strpos( $snapshot, 's3_endpoint' ) ) {
    fwrite( STDERR, "FAIL: remote provider snapshot leaked credentials or omitted endpoint metadata\n" );
    exit( 1 );
}

// Saving blank secret fields must preserve the previously encrypted credentials.
WBSJ_ACC_Backup::save_settings( array(
    'remote_enabled' => 1,
    'remote_provider' => 's3',
    's3_endpoint' => 'https://new-s3.example.test',
    's3_region' => 'eu-central-1',
    's3_bucket' => 'wbsj-accounting-backups',
    's3_prefix' => 'private/wbsj-acc',
    's3_path_style' => 1,
) );
$config = $method->invoke( null );
if ( 'ACCESS-KEY-TEST' !== $config['s3_access_key'] || 'SECRET-KEY-TEST' !== $config['s3_secret_key'] ) {
    fwrite( STDERR, "FAIL: blank form fields erased existing credentials\n" );
    exit( 1 );
}

// Explicit clear action must remove stored S3 credentials.
WBSJ_ACC_Backup::save_settings( array( 'clear_s3_credentials' => 1, 'remote_enabled' => 0 ) );
$raw = $GLOBALS['wbsj_options']['wbsj_acc_backup_settings'];
if ( ! empty( $raw['s3_access_key_enc'] ) || ! empty( $raw['s3_secret_key_enc'] ) ) {
    fwrite( STDERR, "FAIL: explicit credential clearing did not work\n" );
    exit( 1 );
}
echo "5 remote settings/credential storage tests passed\n";
