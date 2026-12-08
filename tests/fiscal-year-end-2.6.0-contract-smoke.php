<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$db = file_get_contents( $root . '/includes/class-database.php' );
$finance = file_get_contents( $root . '/includes/class-finance.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$reports = file_get_contents( $root . '/includes/class-reports.php' );

$checks = array(
    array( $main, 'Version: 2.23.14', 'plugin header version' ),
    array( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )", 'runtime version' ),
    array( $db, 'year_end_status varchar(20)', 'fiscal year-end status migration' ),
    array( $db, 'closing_entry_id bigint(20)', 'closing journal reference column' ),
    array( $db, 'opening_entry_id bigint(20)', 'opening journal reference column' ),
    array( $db, "'3100', 'سود و زیان انباشته'", 'retained earnings account seed' ),
    array( $finance, 'build_year_end_closing_lines', 'closing journal calculator' ),
    array( $finance, 'build_year_end_opening_lines', 'opening journal calculator' ),
    array( $finance, 'year_end_preview', 'year-end preflight preview' ),
    array( $finance, 'year_end_close_period', 'transactional year-end close workflow' ),
    array( $finance, 'year_end_close', 'idempotent closing journal source' ),
    array( $finance, 'year_end_opening', 'opening journal source' ),
    array( $finance, 'year_end_next_period_missing', 'require consecutive next fiscal period' ),
    array( $finance, 'year_end_unbalanced_journal', 'pre-close journal integrity check' ),
    array( $finance, 'fiscal_carry_start', 'current fiscal segment boundary' ),
    array( $finance, "je.source_type <> 'year_end_opening'", 'opening journals excluded from cash movement totals' ),
    array( $finance, '$carry_start', 'current fiscal segment opening balance' ),
    array( $finance, 'year_end_already_posted', 'duplicate close prevention' ),
    array( $finance, 'legacy_year_end_exception', 'narrowly scoped legacy closed-period completion' ),
    array( $finance, '$allow_closed_period_id', 'only year-end routine may post into a legacy locked period' ),
    array( $admin, 'ثبت اختتامیه و افتتاحیه', 'year-end action in admin UI' ),
    array( $admin, 'equity_account_id', 'retained earnings account selection' ),
    array( $reports, 'trial_balance( $from, $to, true )', 'exclude closing entries from P&L' ),
    array( $reports, 'year_end_status', 'balance sheet respects completed year-end' ),
    array( $reports, 'trial_balance( $balance_start, $as_of, true )', 'balance sheet avoids double-counting opening journals' ),
    array( $reports, "je.source_type <> 'year_end_opening'", 'cash flow excludes opening journals from cash movement' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " fiscal year-end contract checks passed\n";
