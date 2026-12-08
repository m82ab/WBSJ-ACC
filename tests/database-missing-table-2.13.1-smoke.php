<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ );
define( 'HOUR_IN_SECONDS', 3600 );
define( 'DAY_IN_SECONDS', 86400 );
function absint( $value ) { return abs( (int) $value ); }
function current_time( $type ) { return '2026-12-03 12:00:00'; }
function get_option( $key, $default = false ) { return $GLOBALS['test_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['test_options'][ $key ] = $value; return true; }

class WBSJ_Missing_Table_Test_WPDB {
    public $prefix = 'wp_';
    public $last_error = '';
    public $engines = array();
    public function __construct() {
        $names = array(
            'customers','suppliers','products','warehouses','stock','stock_movements','invoices','invoice_sequences',
            'invoice_items','payments','expenses','accounts','journal_entries','journal_lines','cash_bank_accounts',
            'treasury_transactions','checks','accounting_periods','audit_logs','import_batches','stock_documents',
            'stock_document_items','stock_reservations','product_categories','product_units','product_barcodes',
            'product_attributes','product_serials','product_serial_events','product_bundle_items','product_price_history',
            'sales_returns','sales_return_items','return_stock_components','return_refunds','projects','project_entries',
            'project_settlements','telegram_users','telegram_link_codes','telegram_sessions','telegram_logs',
            'telegram_updates','telegram_outbox','backup_logs','sms_campaigns','sms_logs','invoice_share_links'
        );
        foreach ( $names as $name ) {
            $this->engines[ 'wp_wbsj_acc_' . $name ] = 'InnoDB';
        }
    }
    public function esc_like( $value ) { return addcslashes( $value, '_%\\' ); }
    public function prepare( $query, ...$args ) {
        foreach ( $args as $arg ) {
            $query = preg_replace( '/%[sd]/', "'" . addslashes( (string) $arg ) . "'", $query, 1 );
        }
        return $query;
    }
    public function get_results( $query ) {
        $rows = array();
        foreach ( $this->engines as $name => $engine ) {
            $rows[] = (object) array( 'Name' => $name, 'Engine' => $engine );
        }
        return $rows;
    }
    public function get_row( $query ) {
        if ( preg_match( "/LIKE\\s+'((?:\\\\.|[^'])*)'/i", $query, $m ) ) {
            $name = str_replace( '\\', '', $m[1] );
            if ( isset( $this->engines[ $name ] ) ) {
                return (object) array( 'Name' => $name, 'Engine' => $this->engines[ $name ] );
            }
        }
        return null;
    }
    public function query( $query ) { return 0; }
}
$GLOBALS['test_options'] = array();
$GLOBALS['wpdb'] = new WBSJ_Missing_Table_Test_WPDB();
require_once dirname( __DIR__ ) . '/includes/class-database.php';

$ready = WBSJ_ACC_Database::ensure_transactional_storage( true, 49 );
$status = get_option( 'wbsj_acc_transactional_storage', array() );
$missing = array_filter(
    (array) ( $status['failed_tables'] ?? array() ),
    static function ( $failure ) {
        return isset( $failure['table'] ) && 'wp_wbsj_acc_bank_statement_lines' === $failure['table'];
    }
);
if ( true === $ready || 48 !== (int) ( $status['table_count'] ?? 0 ) || empty( $missing ) ) {
    fwrite( STDERR, 'FAIL: missing bank_statement_lines table is not identified correctly' . PHP_EOL );
    exit( 1 );
}
echo "PASS: missing bank_statement_lines is explicitly identified; 48/49 tables remain blocked safely" . PHP_EOL;
