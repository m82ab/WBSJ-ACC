<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'wbsj-acc.php', 'Version: 2.23.14' ),
    array( 'includes/class-database.php', 'project_id bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-database.php', "self::table( 'project_settlements' )" ),
    array( 'includes/class-database.php', 'fingerprint char(64) DEFAULT NULL' ),
    array( 'includes/class-database.php', 'UNIQUE KEY statement_fingerprint' ),
    array( 'includes/class-operations.php', 'function settle_project' ),
    array( 'includes/class-operations.php', 'function statement_match_candidates' ),
    array( 'includes/class-operations.php', 'function calculate_statement_match_score' ),
    array( 'includes/class-operations.php', 'function project_settlement_remaining' ),
    array( 'includes/class-operations.php', 'project_settlement_income_exceeded' ),
    array( 'includes/class-operations.php', 'statement_match_low_confidence' ),
    array( 'includes/class-operations.php', "'match_method' =>" ),
    array( 'includes/class-reports.php', 'function project_financial_summary' ),
    array( 'includes/class-reports.php', 'function project_profitability' ),
    array( 'includes/class-reports.php', "'projects' => 'سودآوری پروژه‌ها'" ),
    array( 'includes/class-reports.php', 'purchase_invoices' ),
    array( 'includes/class-services.php', 'invoice_date_invalid' ),
    array( 'includes/class-services.php', 'payment_date_invalid' ),
    array( 'includes/class-services.php', 'expense_date_invalid' ),
    array( 'includes/class-finance.php', 'private static function normalize_date' ),
    array( 'includes/class-inventory.php', 'WBSJ_ACC_Reports::normalize_date( $doc_date_input )' ),
    array( 'includes/class-product-catalog.php', 'WBSJ_ACC_Reports::normalize_date( $start )' ),
    array( 'includes/class-admin.php', 'wbsj_acc_settle_project' ),
    array( 'includes/class-admin.php', 'wbsj-acc-jalali-date' ),
    array( 'includes/class-admin.php', 'تأیید تطبیق' ),
    array( 'includes/class-admin.php', 'ردیف تکراری نادیده گرفته‌شده' ),
 );
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL 1.9.0 contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " version 1.9.0 contract checks passed\n";
