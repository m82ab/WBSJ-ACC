<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$checks = array(
    array( 'wbsj-acc.php', "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
    array( 'wbsj-acc.php', "includes/class-operations.php" ),
    array( 'includes/class-database.php', "table( 'sales_returns' )" ),
    array( 'includes/class-database.php', "table( 'sales_return_items' )" ),
    array( 'includes/class-database.php', "table( 'projects' )" ),
    array( 'includes/class-database.php', "table( 'project_entries' )" ),
    array( 'includes/class-database.php', "table( 'bank_statement_lines' )" ),
    array( 'includes/class-database.php', "ADD project_id bigint(20)" ),
    array( 'includes/class-database.php', "ADD company_name varchar(190)" ),
    array( 'includes/class-operations.php', 'function create_return' ),
    array( 'includes/class-operations.php', 'return_duplicate_line' ),
    array( 'includes/class-operations.php', 'sale_return_in' ),
    array( 'includes/class-operations.php', 'purchase_return_out' ),
    array( 'includes/class-operations.php', 'post_return_journal' ),
    array( 'includes/class-operations.php', 'function create_project' ),
    array( 'includes/class-operations.php', 'function add_project_entry' ),
    array( 'includes/class-operations.php', 'project_material_stock' ),
    array( 'includes/class-operations.php', 'post_project_journal' ),
    array( 'includes/class-operations.php', 'function import_bank_statement' ),
    array( 'includes/class-operations.php', 'function match_statement_line' ),
    array( 'includes/class-operations.php', 'statement_transaction_already_matched' ),
    array( 'includes/class-admin.php', 'function returns_page()' ),
    array( 'includes/class-admin.php', 'function projects_page()' ),
    array( 'includes/class-admin.php', 'function reconciliation_page()' ),
    array( 'includes/class-admin.php', 'function create_return()' ),
    array( 'includes/class-admin.php', 'function import_bank_statement()' ),
    array( 'includes/class-services.php', "'credit_limit' => absint" ),
    array( 'includes/class-services.php', "'project_id' => \$project_id" ),
    array( 'includes/class-admin.php', 'name="project_id"' ),
    array( 'docs/operations-1.6.0.md', 'تطبیق مبهم به‌صورت خودکار انجام نمی‌شود' ),
);
foreach ( $checks as $check ) {
    $source = file_get_contents( $root . '/' . $check[0] );
    if ( false === $source || false === strpos( $source, $check[1] ) ) {
        fwrite( STDERR, 'FAIL operations contract: ' . $check[0] . ' / ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " operations contract checks passed\n";
