<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'wbsj-acc.php', "includes/class-finance.php" ),
    array( 'includes/class-database.php', "table( 'cash_bank_accounts' )" ),
    array( 'includes/class-database.php', "table( 'treasury_transactions' )" ),
    array( 'includes/class-database.php', "table( 'accounting_periods' )" ),
    array( 'includes/class-database.php', "registration_entry_id bigint(20) unsigned" ),
    array( 'includes/class-database.php', "account_number_encrypted longtext" ),
    array( 'includes/class-database.php', "'wbsj_acc_accounting'" ),
    array( 'includes/class-finance.php', 'function post_manual_journal' ),
    array( 'includes/class-finance.php', 'function save_account' ),
    array( 'includes/class-finance.php', 'function create_treasury_account' ),
    array( 'includes/class-finance.php', 'function treasury_transaction' ),
    array( 'includes/class-finance.php', 'function transfer' ),
    array( 'includes/class-finance.php', 'function create_check' ),
    array( 'includes/class-finance.php', 'function update_check_status' ),
    array( 'includes/class-finance.php', 'function create_period' ),
    array( 'includes/class-finance.php', 'function close_period' ),
    array( 'includes/class-finance.php', 'function trial_balance' ),
    array( 'includes/class-finance.php', 'function account_ledger' ),
    array( 'includes/class-finance.php', 'function financial_summary' ),
    array( 'includes/class-finance.php', 'WBSJ_ACC_Database::begin_transaction()' ),
    array( 'includes/class-finance.php', 'WBSJ_ACC_Database::commit_transaction()' ),
    array( 'includes/class-finance.php', 'FOR UPDATE' ),
    array( 'includes/class-finance.php', 'journal_unbalanced' ),
    array( 'includes/class-finance.php', 'reverse_entry' ),
    array( 'includes/class-services.php', "'treasury_account_id' => \$treasury_id" ),
    array( 'includes/class-services.php', 'payment_insufficient_treasury' ),
    array( 'includes/class-services.php', 'expense_insufficient_treasury' ),
    array( 'includes/class-admin.php', 'function finance_chart()' ),
    array( 'includes/class-admin.php', 'function finance_journals()' ),
    array( 'includes/class-admin.php', 'function finance_trial_balance()' ),
    array( 'includes/class-admin.php', 'function finance_treasury()' ),
    array( 'includes/class-admin.php', 'function finance_checks()' ),
    array( 'includes/class-admin.php', 'function finance_periods()' ),
    array( 'docs/finance-operations.md', 'چک دریافتی در زمان ثبت' ),
    array( 'includes/class-database.php', 'invoice_id bigint(20) unsigned NOT NULL DEFAULT 0' ),
    array( 'includes/class-finance.php', 'aes-256-gcm' ),
    array( 'includes/class-finance.php', 'check_invoice_reversal_failed' ),
    array( 'includes/class-finance.php', 'treasury_balances_nonnegative' ),
    array( 'includes/class-services.php', 'payment_use_check_register' ),
    array( 'includes/class-services.php', 'accounting_period_locked' ),
);
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL finance contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " finance contract checks passed\n";
