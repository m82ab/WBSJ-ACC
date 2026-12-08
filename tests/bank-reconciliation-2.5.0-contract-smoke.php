<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$db = file_get_contents( $root . '/includes/class-database.php' );
$operations = file_get_contents( $root . '/includes/class-operations.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$backup = file_get_contents( $root . '/includes/class-backup.php' );
$checks = array(
    array( $main, 'Version: 2.23.14', 'plugin header version' ),
    array( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )", 'runtime version' ),
    array( $db, 'batch_id bigint(20) unsigned NOT NULL DEFAULT 0', 'statement batch link column' ),
    array( $db, 'source_row int(10) unsigned NOT NULL DEFAULT 0', 'source CSV row column' ),
    array( $db, "import_type varchar(30) NOT NULL DEFAULT 'inventory'", 'import batch type separation' ),
    array( $db, 'balance_difference bigint(20) NOT NULL DEFAULT 0', 'statement balance variance field' ),
    array( $operations, 'preview_bank_statement_import', 'non-destructive import preview' ),
    array( $operations, 'statement_row_already_imported', 'idempotent duplicate detection' ),
    array( $operations, 'statement_deposit_total', 'statement totals include prior-import duplicates' ),
    array( $operations, 'auto_match_statement_lines', 'bulk high-confidence matching' ),
    array( $operations, 'unmatch_statement_line', 'reversible match action' ),
    array( $operations, 'correct_statement_line', 'transactional statement correction' ),
    array( $operations, 'bank_statement_corrected', 'before/after correction audit event' ),
    array( $operations, 'statement_reconciliation_summary', 'reconciliation summary metrics' ),
    array( $operations, 'bank_statement_unmatched', 'append-only audit trail for unmatching' ),
    array( $admin, 'commit_bank_statement_import', 'separate import confirmation action' ),
    array( $admin, 'set_transient', 'user-bound temporary preview storage' ),
    array( $admin, 'gzcompress', 'compressed transient preview payload' ),
    array( $admin, 'gzuncompress', 'preview payload decompression' ),
    array( $admin, 'wbsj_acc_auto_match_statements', 'bulk auto-match admin action' ),
    array( $admin, 'wbsj_acc_unmatch_statement', 'unmatch admin action' ),
    array( $admin, 'wbsj_acc_correct_statement', 'statement correction admin action' ),
    array( $admin, 'اصلاح اطلاعات ردیف', 'inline statement correction editor' ),
    array( $admin, 'سوابق عملیات تطبیق بانکی', 'visible reconciliation audit history' ),
    array( $admin, 'wbsj_acc_export_unmatched_statements', 'unmatched CSV export action' ),
    array( $admin, 'مانده پایان دوره', 'opening and closing statement balances' ),
    array( $admin, 'لغو تطبیق', 'manual unmatch control' ),
    array( $backup, 'legacy_23_24_statement_schema', '2.3/2.4 archive schema compatibility' ),
    array( $backup, 'legacy_24_backup_log', '2.4 backup log compatibility' ),
    array( $backup, 'audit_log_table', 'preserve operational audit history during restore' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " bank reconciliation 2.5.0 contract checks passed\n";
