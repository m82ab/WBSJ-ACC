<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$db = file_get_contents( $root . '/includes/class-database.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$main = file_get_contents( $root . '/wbsj-acc.php' );

$checks = array(
    array( $main, 'Version: 2.23.14', 'plugin header version' ),
    array( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )", 'runtime version' ),
    array( $db, "'wbsj_acc_manage_access'", 'dedicated WBSJ access-management capability' ),
    array( $db, "'wbsj_acc_view_any_invoice' => array( 'any'", 'invoice read aggregate capability' ),
    array( $db, "'wbsj_acc_create_any_invoice' => array( 'any'", 'invoice create aggregate capability' ),
    array( $db, "'wbsj_acc_view_reports' => array( 'all'", 'reports AND capability mapping' ),
    array( $db, "'wbsj_acc_view_treasury' => array( 'all'", 'treasury AND capability mapping' ),
    array( $db, "wp_get_current_user()", 'refresh cached current-user capabilities after migration' ),
    array( $admin, "'wbsj_acc_view_any_invoice', 'wbsj-acc-invoices'", 'invoice menu aligned to page guard' ),
    array( $admin, "'wbsj_acc_create_any_invoice', 'wbsj-acc-new-invoice'", 'new invoice menu aligned to page guard' ),
    array( $admin, "'wbsj_acc_view_reports', 'wbsj-acc-reports'", 'reports menu aligned to both page guards' ),
    array( $admin, "'wbsj_acc_view_treasury', 'wbsj-acc-treasury'", 'treasury menu aligned to both page guards' ),
    array( $admin, "'read', 'wbsj-acc-access'", 'access page available to WBSJ manager' ),
    array( $admin, "WBSJ_ACC_Database::repair_current_user_capabilities();", 'repair current privileged role before menu registration' ),
    array( $admin, "current_user_can( 'manage_options' )", 'administrator fallback in shared authorization helper' ),
    array( $admin, "'read', 'wbsj-acc-access'", 'access page reaches its callback for explicit authorization' ),
    array( $admin, '$this->user_can( \'wbsj_acc_manage_access\' )', 'access handlers retain the WBSJ manager capability and administrator fallback' ),
    array( $admin, 'WBSJ_ACC_Database::refresh_role_capabilities();', 'derived capabilities refreshed after role changes' ),
    array( $admin, "'cap' => 'wbsj_acc_manage_checks'", 'dashboard checks shortcut matches page guard' ),
    array( $admin, "'cap' => 'wbsj_acc_view_reports'", 'dashboard reports shortcut uses aggregate permission' ),
    array( $admin, "'cap' => 'wbsj_acc_manage_access'", 'dashboard access shortcut uses plugin manager permission' ),
    array( $main, "add_filter( 'user_has_cap', array( 'WBSJ_ACC_Database', 'filter_privileged_user_capabilities' ), 99, 4 )", 'capability compatibility filter registered before admin menu rendering' ),
    array( $db, 'public static function filter_privileged_user_capabilities', 'privileged capability filter implementation' ),
);

foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " capability alignment contract checks passed\\n";
