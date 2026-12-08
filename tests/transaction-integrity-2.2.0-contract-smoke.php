<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$db = file_get_contents( $root . '/includes/class-database.php' );
$services = file_get_contents( $root . '/includes/class-services.php' );
$inventory = file_get_contents( $root . '/includes/class-inventory.php' );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$finance = file_get_contents( $root . '/includes/class-finance.php' );
$operations = file_get_contents( $root . '/includes/class-operations.php' );
$catalog = file_get_contents( $root . '/includes/class-product-catalog.php' );
$importer = file_get_contents( $root . '/includes/class-importer.php' );

$checks = array(
    array( $db, "CREATE TABLE ' . self::table( 'invoice_sequences' )", 'dedicated invoice sequence table exists' ),
    array( $db, "ALTER TABLE `' . \$table_name . '` ENGINE=InnoDB", 'legacy tables are converted to InnoDB' ),
    array( $db, 'public static function begin_transaction()', 'checked transaction begin helper exists' ),
    array( $db, 'public static function commit_transaction()', 'checked transaction commit helper exists' ),
    array( $db, 'self::ensure_transactional_storage( true, count( $schemas ) )', 'storage migration runs before version update' ),
    array( $db, 'DAY_IN_SECONDS', 'ready storage engine is periodically rechecked' ),
    array( $db, 'expected_table_count', 'migration verifies the expected number of plugin tables' ),
    array( $db, '$checked >= $expected_table_count', 'missing plugin tables prevent transaction readiness' ),
    array( $main, 'WBSJ_ACC_Database::activate();', 'failed migration can rerun full schema upgrade' ),
    array( $services, 'SELECT * FROM $invoice_table WHERE id=%d FOR UPDATE', 'draft invoice header is locked while editing' ),
    array( $services, 'invoice_type_locked', 'invoice type cannot be changed after creation' ),
    array( $services, 'invoice_items_replace_failed', 'invoice line deletion errors are checked' ),
    array( $services, 'WHERE id=%d FOR UPDATE', 'product price history is read under a row lock' ),
    array( $services, 'usort( $stock_effect_items', 'sale stock rows use deterministic lock order' ),
    array( $services, 'WHERE id = %d FOR UPDATE', 'product rows are locked during stock issue/adjustment' ),
    array( $services, "WBSJ_ACC_Database::table( 'stock_documents' )", 'manual stock adjustments create formal stock documents' ),
    array( $services, "'reference_type' => 'stock_document'", 'stock adjustment movement references its document' ),
    array( $admin, "'adjustment_in' => 'اصلاح افزایشی'", 'stock adjustment document types are translated in the admin list' ),
    array( $services, 'SELECT sequence_key,next_number FROM $sequence_table WHERE sequence_key=%s FOR UPDATE', 'invoice sequence row is locked' ),
    array( $services, 'Bootstrap the counter from historical invoices', 'existing invoice numbers seed the new counter' ),
    array( $services, 'SELECT * FROM $invoice_table WHERE id = %d FOR UPDATE', 'invoice is locked before issuance validation' ),
    array( $services, 'WBSJ_ACC_Database::begin_transaction()', 'invoice operations use checked transactions' ),
    array( $services, 'WBSJ_ACC_Database::commit_transaction()', 'invoice commit result is checked' ),
    array( $services, 'stock_seed_failed', 'stock row seed errors are checked during issuance' ),
    array( $services, 'private static function idempotency_key( $token )', 'idempotency token validator exists' ),
    array( $services, 'private static function idempotent_record(', 'duplicate request lookup exists' ),
    array( $services, 'payment_request_token_invalid', 'payment request token is required' ),
    array( $services, 'expense_request_token_invalid', 'expense request token is required' ),
    array( $db, 'UNIQUE KEY request_key (request_key)', 'payment and expense request keys are unique' ),
    array( $admin, 'name="request_token"', 'payment and expense forms include request token fields' ),
    array( $admin, 'wp_generate_uuid4()', 'forms generate fresh request tokens' ),
    array( $inventory, 'WBSJ_ACC_Database::begin_transaction()', 'inventory operations use checked transactions' ),
    array( $inventory, 'WBSJ_ACC_Database::commit_transaction()', 'inventory commit result is checked' ),
    array( $finance, 'WBSJ_ACC_Database::begin_transaction()', 'finance workflows use checked transaction start' ),
    array( $finance, 'WBSJ_ACC_Database::commit_transaction()', 'finance workflows check commit result' ),
    array( $operations, 'WBSJ_ACC_Database::begin_transaction()', 'operations workflows use checked transaction start' ),
    array( $operations, 'WBSJ_ACC_Database::commit_transaction()', 'operations workflows check commit result' ),
    array( $catalog, 'WBSJ_ACC_Database::begin_transaction()', 'catalog workflows use checked transaction start' ),
    array( $catalog, 'WBSJ_ACC_Database::commit_transaction()', 'catalog workflows check commit result' ),
    array( $importer, 'WBSJ_ACC_Database::begin_transaction()', 'bulk import uses checked transaction start' ),
    array( $importer, 'WBSJ_ACC_Database::commit_transaction()', 'bulk import checks commit result' ),
    array( $main, "Version: 2.23.14", 'plugin header version updated' ),
    array( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )", 'runtime version updated' ),
    array( $main, 'strpos( $action, \'wbsj_acc_\' )', 'writes are blocked if transactional storage is unavailable' ),
    array( $main, 'admin_post_wbsj_acc_retry_storage', 'administrator can retry failed engine migration' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " transaction-integrity contract checks passed\n";
