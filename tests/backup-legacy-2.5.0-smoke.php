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
    public function prepare( $query, $value = '' ) { return $query; }
    public function get_col( $query, $column = 0 ) {
        if ( false !== strpos( $query, 'SHOW TABLES LIKE' ) ) {
            return array( 'wp_wbsj_acc_backup_logs', 'wp_wbsj_acc_bank_statement_lines', 'wp_wbsj_acc_import_batches', 'wp_wbsj_acc_accounting_periods' );
        }
        if ( false !== strpos( $query, 'SHOW COLUMNS FROM `wp_wbsj_acc_backup_logs`' ) ) {
            return array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'remote_provider', 'remote_status', 'remote_key', 'remote_config', 'remote_message', 'message', 'created_by', 'created_at' );
        }
        if ( false !== strpos( $query, 'SHOW COLUMNS FROM `wp_wbsj_acc_bank_statement_lines`' ) ) {
            return array( 'id', 'treasury_account_id', 'batch_id', 'source_row', 'statement_date', 'direction', 'amount', 'reference', 'description', 'fingerprint', 'matched_transaction_id', 'match_method', 'match_confidence', 'matched_at', 'status', 'created_by', 'created_at' );
        }
        if ( false !== strpos( $query, 'SHOW COLUMNS FROM `wp_wbsj_acc_import_batches`' ) ) {
            return array( 'id', 'file_name', 'import_type', 'treasury_account_id', 'file_sha256', 'statement_start_date', 'statement_end_date', 'opening_balance', 'closing_balance', 'deposits_total', 'withdrawals_total', 'balance_difference', 'batch_status', 'warehouse_id', 'duplicate_policy', 'stock_mode', 'total_rows', 'created_rows', 'updated_rows', 'skipped_rows', 'error_rows', 'details', 'created_by', 'created_at' );
        }
        if ( false !== strpos( $query, 'SHOW COLUMNS FROM `wp_wbsj_acc_accounting_periods`' ) ) {
            return array( 'id', 'name', 'start_date', 'end_date', 'status', 'year_end_status', 'closing_entry_id', 'opening_entry_id', 'closed_by', 'closed_at', 'created_by', 'created_at' );
        }
        return array();
    }
}
class WBSJ_ACC_Database {
    public static function table( $name ) { return 'wp_wbsj_acc_' . $name; }
}
$GLOBALS['wpdb'] = new FakeWBSJDB();
require dirname( __DIR__ ) . '/includes/class-backup.php';

$method = new ReflectionMethod( 'WBSJ_ACC_Backup', 'validate_archive' );
$method->setAccessible( true );
$tables = array(
    'wp_wbsj_acc_backup_logs',
    'wp_wbsj_acc_bank_statement_lines',
    'wp_wbsj_acc_import_batches',
    'wp_wbsj_acc_accounting_periods',
);
$legacy_backup_23 = array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'message', 'created_by', 'created_at' );
$legacy_backup_24 = array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'remote_provider', 'remote_status', 'remote_key', 'remote_config', 'remote_message', 'message', 'created_by', 'created_at' );
$legacy_statement = array( 'id', 'treasury_account_id', 'statement_date', 'direction', 'amount', 'reference', 'description', 'fingerprint', 'matched_transaction_id', 'match_method', 'match_confidence', 'matched_at', 'status', 'created_by', 'created_at' );
$legacy_import_batches = array( 'id', 'file_name', 'warehouse_id', 'duplicate_policy', 'stock_mode', 'total_rows', 'created_rows', 'updated_rows', 'skipped_rows', 'error_rows', 'details', 'created_by', 'created_at' );
$legacy_accounting_periods = array( 'id', 'name', 'start_date', 'end_date', 'status', 'closed_by', 'closed_at', 'created_by', 'created_at' );
$options = array( 'wbsj_acc_settings', 'wbsj_acc_backup_settings', 'wbsj_acc_role_cap_overrides' );

function create_legacy_archive( $version, $tables, $columns_by_table, $options ) {
    $path = tempnam( sys_get_temp_dir(), 'wbsjacc-archive-25-' );
    $gz = gzopen( $path, 'wb9' );
    gzwrite( $gz, json_encode( array(
        'record' => 'manifest',
        'format' => 'wbsj-acc-backup',
        'format_version' => 1,
        'plugin_version' => $version,
        'table_count' => count( $tables ),
        'tables' => $tables,
        'options' => $options,
    ) ) . "\n" );
    foreach ( $tables as $table ) {
        gzwrite( $gz, json_encode( array( 'record' => 'table', 'name' => $table, 'columns' => $columns_by_table[ $table ] ) ) . "\n" );
    }
    foreach ( $options as $name ) {
        gzwrite( $gz, json_encode( array( 'record' => 'option', 'name' => $name, 'exists' => true, 'value' => array() ) ) . "\n" );
    }
    gzclose( $gz );
    return $path;
}

$columns_24 = array(
    'wp_wbsj_acc_backup_logs' => $legacy_backup_24,
    'wp_wbsj_acc_bank_statement_lines' => $legacy_statement,
    'wp_wbsj_acc_import_batches' => $legacy_import_batches,
    'wp_wbsj_acc_accounting_periods' => $legacy_accounting_periods,
);
$archive_24 = create_legacy_archive( '2.4.0', $tables, $columns_24, $options );
$result_24 = $method->invoke( null, $archive_24 );
unlink( $archive_24 );
if ( is_wp_error( $result_24 ) || 4 !== $result_24['tables'] ) {
    fwrite( STDERR, 'FAIL: valid 2.4.0 archive rejected: ' . ( is_wp_error( $result_24 ) ? $result_24->get_error_message() : 'table count mismatch' ) . PHP_EOL );
    exit( 1 );
}

$columns_23 = $columns_24;
$columns_23['wp_wbsj_acc_backup_logs'] = $legacy_backup_23;
$archive_23 = create_legacy_archive( '2.3.0', $tables, $columns_23, $options );
$result_23 = $method->invoke( null, $archive_23 );
unlink( $archive_23 );
if ( is_wp_error( $result_23 ) || 4 !== $result_23['tables'] ) {
    fwrite( STDERR, 'FAIL: valid 2.3.0 archive rejected: ' . ( is_wp_error( $result_23 ) ? $result_23->get_error_message() : 'table count mismatch' ) . PHP_EOL );
    exit( 1 );
}

$columns_25 = $columns_24;
$columns_25['wp_wbsj_acc_bank_statement_lines'] = array( 'id', 'treasury_account_id', 'batch_id', 'source_row', 'statement_date', 'direction', 'amount', 'reference', 'description', 'fingerprint', 'matched_transaction_id', 'match_method', 'match_confidence', 'matched_at', 'status', 'created_by', 'created_at' );
$columns_25['wp_wbsj_acc_import_batches'] = array( 'id', 'file_name', 'import_type', 'treasury_account_id', 'file_sha256', 'statement_start_date', 'statement_end_date', 'opening_balance', 'closing_balance', 'deposits_total', 'withdrawals_total', 'balance_difference', 'batch_status', 'warehouse_id', 'duplicate_policy', 'stock_mode', 'total_rows', 'created_rows', 'updated_rows', 'skipped_rows', 'error_rows', 'details', 'created_by', 'created_at' );
$archive_25 = create_legacy_archive( '2.5.0', $tables, $columns_25, $options );
$result_25 = $method->invoke( null, $archive_25 );
unlink( $archive_25 );
if ( is_wp_error( $result_25 ) || 4 !== $result_25['tables'] ) {
    fwrite( STDERR, 'FAIL: valid 2.5.0 archive rejected: ' . ( is_wp_error( $result_25 ) ? $result_25->get_error_message() : 'table count mismatch' ) . PHP_EOL );
    exit( 1 );
}

$archive_22 = create_legacy_archive( '2.2.0', $tables, $columns_24, $options );
$result_22 = $method->invoke( null, $archive_22 );
unlink( $archive_22 );
if ( ! is_wp_error( $result_22 ) ) {
    fwrite( STDERR, "FAIL: unsupported 2.2.0 archive schema was accepted\n" );
    exit( 1 );
}
echo "4 legacy backup schema compatibility tests passed\n";
