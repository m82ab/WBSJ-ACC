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
class FakeWBSJDB {
    public $prefix = 'wp_';
    public function esc_like( $value ) { return addcslashes( $value, '_%\\' ); }
    public function prepare( $query, $value ) { return str_replace( '%s', "'" . $value . "'", $query ); }
    public function get_col( $query, $column = 0 ) {
        if ( false !== strpos( $query, 'SHOW TABLES LIKE' ) ) {
            return array( 'wp_wbsj_acc_backup_logs' );
        }
        if ( false !== strpos( $query, 'SHOW COLUMNS FROM `wp_wbsj_acc_backup_logs`' ) ) {
            return array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'remote_provider', 'remote_status', 'remote_key', 'remote_config', 'remote_message', 'message', 'created_by', 'created_at' );
        }
        return array();
    }
}
$GLOBALS['wpdb'] = new FakeWBSJDB();
class WBSJ_ACC_Database {
    public static function table( $name ) { return $GLOBALS['wpdb']->prefix . 'wbsj_acc_' . $name; }
}

require dirname( __DIR__ ) . '/includes/class-backup.php';

$method = new ReflectionMethod( 'WBSJ_ACC_Backup', 'validate_archive' );
$method->setAccessible( true );
$table = 'wp_wbsj_acc_backup_logs';
$legacy_columns = array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'message', 'created_by', 'created_at' );
$options = array( 'wbsj_acc_settings', 'wbsj_acc_backup_settings', 'wbsj_acc_role_cap_overrides' );

function create_archive( $version, $columns, $table ) {
    global $options;
    $path = tempnam( sys_get_temp_dir(), 'wbsjacc-legacy-' );
    $gz = gzopen( $path, 'wb9' );
    $manifest = array(
        'record' => 'manifest',
        'format' => 'wbsj-acc-backup',
        'format_version' => 1,
        'plugin_version' => $version,
        'table_count' => 1,
        'tables' => array( $table ),
        'options' => $options,
    );
    gzwrite( $gz, json_encode( $manifest ) . "\n" );
    gzwrite( $gz, json_encode( array( 'record' => 'table', 'name' => $table, 'columns' => $columns ) ) . "\n" );
    foreach ( $options as $name ) {
        gzwrite( $gz, json_encode( array( 'record' => 'option', 'name' => $name, 'exists' => true, 'value' => array() ) ) . "\n" );
    }
    gzclose( $gz );
    return $path;
}

$legacy = create_archive( '2.3.0', $legacy_columns, $table );
$result = $method->invoke( null, $legacy );
unlink( $legacy );
if ( is_wp_error( $result ) || 1 !== $result['tables'] ) {
    fwrite( STDERR, "FAIL: valid 2.3.0 archive was rejected\n" );
    exit( 1 );
}

$unsupported = create_archive( '2.2.0', $legacy_columns, $table );
$result = $method->invoke( null, $unsupported );
unlink( $unsupported );
if ( ! is_wp_error( $result ) ) {
    fwrite( STDERR, "FAIL: unsupported older schema was accepted\n" );
    exit( 1 );
}
echo "2 legacy backup compatibility tests passed\n";
