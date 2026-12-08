<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$database = file_get_contents( $root . '/includes/class-database.php' );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );

$checks = array(
    'plugin header version 2.23.14' => strpos( $plugin, 'Version: 2.23.14' ) !== false,
    'runtime version 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'bank statement schema has no trailing comma before table close' => preg_match(
        '/KEY status \(status\)\s*\) \$charset;/',
        $database
    ) === 1,
    'canonical table inventory includes bank_statement_lines' => strpos( $database, "'bank_statement_lines'" ) !== false,
    'transactional verifier reports missing expected tables' => strpos( $database, "'reason' => 'Missing table'" ) !== false,
    'transactional verifier compares exact expected table names' => strpos( $database, 'self::expected_table_names()' ) !== false,
);

$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) {
        $failed[] = $name;
    }
}
if ( $failed ) {
    fwrite( STDERR, '2.23.14 database schema contract failures: ' . implode( ', ', $failed ) . PHP_EOL );
    exit( 1 );
}
