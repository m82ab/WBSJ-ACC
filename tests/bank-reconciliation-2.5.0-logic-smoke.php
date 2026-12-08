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
class FakeWBSJBankDB {
    public $prefix = 'wp_';
    public $candidate_rows = array();
    public $line = null;
    public $updates = array();
    public function prepare( $query, ...$args ) { return $query; }
    public function get_row( $query ) {
        if ( false !== strpos( $query, 'cash_bank_accounts' ) ) {
            return (object) array( 'id' => 7 );
        }
        if ( false !== strpos( $query, 'bank_statement_lines' ) ) {
            return $this->line;
        }
        return null;
    }
    public function get_var( $query ) { return null; }
    public function get_results( $query ) { return $this->candidate_rows; }
    public function update( $table, $data, $where ) {
        $this->updates[] = array( 'table' => $table, 'data' => $data, 'where' => $where );
        if ( $this->line && false !== strpos( $table, 'bank_statement_lines' ) ) {
            foreach ( $data as $key => $value ) { $this->line->$key = $value; }
        }
        return 1;
    }
}
class WBSJ_ACC_Database {
    public static function table( $name ) { return 'wp_wbsj_acc_' . $name; }
    public static function begin_transaction() { return true; }
    public static function commit_transaction() { return true; }
    public static function rollback_transaction() { return true; }
}
class WBSJ_ACC_Services {
    public static $events = array();
    public static function log( $event, $type = '', $id = 0, $details = '' ) { self::$events[] = array( $event, $type, $id, $details ); }
}
function wp_json_encode( $value, $flags = 0 ) { return json_encode( $value, $flags ); }
class WBSJ_ACC_Reports {
    public static function normalize_date( $value ) {
        $value = trim( (string) $value );
        if ( ! preg_match( '/^(\d{4})[\/-](\d{1,2})[\/-](\d{1,2})$/', $value, $m ) ) { return false; }
        return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? sprintf( '%04d-%02d-%02d', $m[1], $m[2], $m[3] ) : false;
    }
}
$GLOBALS['wpdb'] = new FakeWBSJBankDB();
require dirname( __DIR__ ) . '/includes/class-operations.php';

function expect_value( $expected, $actual, $label ) {
    if ( $expected !== $actual ) {
        fwrite( STDERR, 'FAIL: ' . $label . ' expected=' . var_export( $expected, true ) . ' actual=' . var_export( $actual, true ) . PHP_EOL );
        exit( 1 );
    }
}

$rows = array(
    array( 'date' => '2026-12-01', 'amount' => '۱,۰۰۰', 'direction' => 'واریز', 'reference' => '۱۲۳۴۵', 'description' => 'فروش اول', 'source_row' => 2 ),
    array( 'date' => '2026/12/01', 'amount' => '1000', 'direction' => 'credit', 'reference' => '12345', 'description' => 'شرح متفاوت بانک', 'source_row' => 3 ),
    array( 'date' => '2026-12-02', 'amount' => '300', 'direction' => 'برداشت', 'reference' => '', 'description' => 'کارمزد', 'source_row' => 4 ),
    array( 'date' => '2026-02-31', 'amount' => '100', 'direction' => 'واریز', 'reference' => '', 'description' => 'تاریخ نامعتبر', 'source_row' => 5 ),
);
$preview = WBSJ_ACC_Operations::preview_bank_statement_import( 7, $rows );
if ( is_wp_error( $preview ) ) {
    fwrite( STDERR, 'FAIL: preview returned WP_Error: ' . $preview->get_error_message() . PHP_EOL );
    exit( 1 );
}
expect_value( 2, $preview['valid_count'], 'valid statement rows' );
expect_value( 1, $preview['duplicates'], 'duplicate rows normalized across Persian and Latin digits' );
expect_value( 1, $preview['error_count'], 'invalid rows reported' );
expect_value( 1000, $preview['deposit_total'], 'deposit total includes valid statement lines' );
expect_value( 300, $preview['withdrawal_total'], 'withdrawal total includes valid statement lines' );
expect_value( '2026-12-01', $preview['start_date'], 'statement period start' );
expect_value( '2026-12-02', $preview['end_date'], 'statement period end' );
expect_value( 2, $preview['valid_rows'][0]['source_row'], 'source CSV row preserved' );

$GLOBALS['wpdb']->candidate_rows = array( (object) array( 'reference' => '۱۲۳۴۵', 'description' => 'شرح قدیمی' ) );
$legacy_duplicate = WBSJ_ACC_Operations::preview_bank_statement_import( 7, array(
    array( 'date' => '2026-12-01', 'amount' => '1000', 'direction' => 'deposit', 'reference' => '12345', 'description' => 'شرح جدید', 'source_row' => 2 ),
) );
expect_value( 0, $legacy_duplicate['valid_count'], 'legacy database duplicate with Persian reference' );
expect_value( 1, $legacy_duplicate['duplicates'], 'legacy database duplicate is recognized despite changed description' );
$GLOBALS['wpdb']->candidate_rows = array();

$score_tests = array(
    array( 85, WBSJ_ACC_Operations::calculate_statement_match_score( 0, false, 0 ), 'same-day no-reference score' ),
    array( 100, WBSJ_ACC_Operations::calculate_statement_match_score( 0, true, 0 ), 'same-day exact-reference score' ),
    array( 92, WBSJ_ACC_Operations::calculate_statement_match_score( 1, true, 0 ), 'one-day exact-reference score' ),
    array( 60, WBSJ_ACC_Operations::calculate_statement_match_score( 7, false, 0 ), 'seven-day weak score' ),
);
foreach ( $score_tests as $test ) { expect_value( $test[0], $test[1], $test[2] ); }

$fingerprint = new ReflectionMethod( 'WBSJ_ACC_Operations', 'statement_fingerprint' );
$fingerprint->setAccessible( true );
$first = $fingerprint->invoke( null, 7, '2026-12-01', 'deposit', 1000, '۱۲۳۴۵', 'شرح اول' );
$second = $fingerprint->invoke( null, 7, '2026-12-01', 'deposit', 1000, '12345', 'شرح تغییرکرده' );
expect_value( $first, $second, 'reference fingerprint is stable when description changes' );

$balance = new ReflectionMethod( 'WBSJ_ACC_Operations', 'normalize_statement_balance' );
$balance->setAccessible( true );
expect_value( -250000, $balance->invoke( null, '-۲۵۰,۰۰۰' ), 'negative opening/closing balance normalization' );

$invalid_range = WBSJ_ACC_Operations::auto_match_statement_lines( 7, 0, 100, 'not-a-date', '' );
expect_value( true, is_wp_error( $invalid_range ), 'bulk auto-match rejects invalid date filters' );
$reversed_range = WBSJ_ACC_Operations::auto_match_statement_lines( 7, 0, 100, '2026-12-20', '2026-12-01' );
expect_value( true, is_wp_error( $reversed_range ), 'bulk auto-match rejects reversed date ranges' );

$GLOBALS['wpdb']->line = (object) array(
    'id' => 55, 'treasury_account_id' => 7, 'batch_id' => 12, 'status' => 'unmatched',
    'statement_date' => '2026-12-01', 'direction' => 'deposit', 'amount' => 1000,
    'reference' => 'REF-OLD', 'description' => 'شرح قدیمی',
);
$GLOBALS['wpdb']->candidate_rows = array();
$corrected = WBSJ_ACC_Operations::correct_statement_line( 55, array(
    'date' => '2026-12-02', 'direction' => 'withdraw', 'amount' => '1200', 'reference' => 'REF-NEW', 'description' => 'شرح اصلاح‌شده',
) );
expect_value( true, $corrected, 'unmatched statement correction succeeds' );
expect_value( '2026-12-02', $GLOBALS['wpdb']->line->statement_date, 'corrected statement date persisted' );
expect_value( 'corrected', $GLOBALS['wpdb']->updates[1]['data']['batch_status'], 'import batch marked for re-review' );
expect_value( 'bank_statement_corrected', WBSJ_ACC_Services::$events[0][0] ?? null, 'correction audit event written' );

$GLOBALS['wpdb']->line->status = 'unmatched';
$GLOBALS['wpdb']->candidate_rows = array( (object) array( 'id' => 99, 'reference' => 'REF-DUP', 'description' => 'duplicate' ) );
$duplicate_correction = WBSJ_ACC_Operations::correct_statement_line( 55, array(
    'date' => '2026-12-02', 'direction' => 'withdraw', 'amount' => '1200', 'reference' => 'REF-DUP', 'description' => 'مورد تکراری',
) );
expect_value( true, is_wp_error( $duplicate_correction ), 'correction cannot duplicate another statement row' );
$GLOBALS['wpdb']->candidate_rows = array();

$GLOBALS['wpdb']->line->status = 'matched';
$matched_correction = WBSJ_ACC_Operations::correct_statement_line( 55, array(
    'date' => '2026-12-03', 'direction' => 'withdraw', 'amount' => '1300', 'reference' => 'REF-3', 'description' => 'مورد جدید',
) );
expect_value( true, is_wp_error( $matched_correction ), 'matched statement line cannot be edited before unmatching' );

echo "23 bank reconciliation preview/matching logic checks passed\n";
