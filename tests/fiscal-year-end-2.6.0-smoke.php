<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', sys_get_temp_dir() . '/' );
function absint( $value ) { return abs( (int) $value ); }
function sanitize_text_field( $value ) { return trim( strip_tags( (string) $value ) ); }
require dirname( __DIR__ ) . '/includes/class-finance.php';

$profit_rows = array(
    (object) array( 'id' => 11, 'name' => 'درآمد فروش', 'account_type' => 'revenue', 'debit_total' => 0, 'credit_total' => 1000 ),
    (object) array( 'id' => 12, 'name' => 'هزینه عملیاتی', 'account_type' => 'expense', 'debit_total' => 650, 'credit_total' => 0 ),
);
$profit = WBSJ_ACC_Finance::build_year_end_closing_lines( $profit_rows, 99 );
if ( 350 !== $profit['net_profit'] || 1000 !== $profit['debit_total'] || 1000 !== $profit['credit_total'] || 3 !== count( $profit['lines'] ) ) {
    fwrite( STDERR, "FAIL: profitable year-end closing calculation\n" );
    exit( 1 );
}
if ( 99 !== $profit['lines'][2]['account_id'] || 350 !== $profit['lines'][2]['credit'] ) {
    fwrite( STDERR, "FAIL: net profit was not credited to retained earnings\n" );
    exit( 1 );
}

$loss_rows = array(
    (object) array( 'id' => 21, 'name' => 'درآمد فروش', 'account_type' => 'revenue', 'debit_total' => 0, 'credit_total' => 400 ),
    (object) array( 'id' => 22, 'name' => 'هزینه عملیاتی', 'account_type' => 'expense', 'debit_total' => 600, 'credit_total' => 0 ),
);
$loss = WBSJ_ACC_Finance::build_year_end_closing_lines( $loss_rows, 99 );
if ( -200 !== $loss['net_profit'] || 600 !== $loss['debit_total'] || 600 !== $loss['credit_total'] || 200 !== $loss['lines'][2]['debit'] ) {
    fwrite( STDERR, "FAIL: loss year-end closing calculation\n" );
    exit( 1 );
}

$opening_rows = array(
    (object) array( 'id' => 31, 'name' => 'بانک', 'account_type' => 'asset', 'debit_total' => 1200, 'credit_total' => 0 ),
    (object) array( 'id' => 32, 'name' => 'پرداختنی', 'account_type' => 'liability', 'debit_total' => 0, 'credit_total' => 300 ),
    (object) array( 'id' => 33, 'name' => 'سود انباشته', 'account_type' => 'equity', 'debit_total' => 0, 'credit_total' => 900 ),
    (object) array( 'id' => 34, 'name' => 'درآمد فروش', 'account_type' => 'revenue', 'debit_total' => 0, 'credit_total' => 500 ),
);
$opening = WBSJ_ACC_Finance::build_year_end_opening_lines( $opening_rows );
$debit = 0;
$credit = 0;
foreach ( $opening as $line ) {
    $debit += $line['debit'];
    $credit += $line['credit'];
}
if ( 1200 !== $debit || 1200 !== $credit || 3 !== count( $opening ) ) {
    fwrite( STDERR, "FAIL: opening balances must carry only balance-sheet accounts and remain balanced\n" );
    exit( 1 );
}

$empty = WBSJ_ACC_Finance::build_year_end_closing_lines( array(), 99 );
if ( ! empty( $empty['lines'] ) || 0 !== $empty['net_profit'] ) {
    fwrite( STDERR, "FAIL: empty P&L period should not create a closing journal\n" );
    exit( 1 );
}
echo "4 fiscal year-end calculation tests passed\n";
