<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-database.php';

$admin_user = (object) array( 'ID' => 1, 'roles' => array( 'administrator' ) );
$admin_caps = WBSJ_ACC_Database::filter_privileged_user_capabilities(
    array( 'read' => true, 'manage_options' => true ),
    array( 'wbsj_acc_contacts' ),
    array( 'wbsj_acc_contacts' ),
    $admin_user
);
if ( empty( $admin_caps['wbsj_acc_contacts'] ) || empty( $admin_caps['wbsj_acc_access'] ) || empty( $admin_caps['wbsj_acc_settings'] ) ) {
    fwrite( STDERR, "FAIL: administrator cannot pass WBSJ ACC menu capability checks\n" );
    exit( 1 );
}


$broken_admin_user = (object) array( 'ID' => 4, 'roles' => array( 'administrator' ) );
$broken_admin_caps = WBSJ_ACC_Database::filter_privileged_user_capabilities(
    array( 'read' => true ),
    array( 'wbsj_acc_contacts' ),
    array( 'wbsj_acc_contacts' ),
    $broken_admin_user
);
if ( empty( $broken_admin_caps['wbsj_acc_contacts'] ) || empty( $broken_admin_caps['wbsj_acc_manage_access'] ) ) {
    fwrite( STDERR, "FAIL: administrator role without a cached manage_options grant was not repaired at capability resolution\n" );
    exit( 1 );
}

$manager_user = (object) array( 'ID' => 2, 'roles' => array( 'wbsj_acc_manager' ) );
$manager_caps = WBSJ_ACC_Database::filter_privileged_user_capabilities(
    array( 'read' => true ),
    array( 'wbsj_acc_contacts' ),
    array( 'wbsj_acc_contacts' ),
    $manager_user
);
if ( empty( $manager_caps['wbsj_acc_contacts'] ) || empty( $manager_caps['wbsj_acc_manage_access'] ) || ! empty( $manager_caps['manage_options'] ) ) {
    fwrite( STDERR, "FAIL: WBSJ ACC manager role was not granted plugin-only capabilities safely\n" );
    exit( 1 );
}

$sales_user = (object) array( 'ID' => 3, 'roles' => array( 'wbsj_acc_sales' ) );
$sales_original = array( 'read' => true, 'wbsj_acc_contacts' => true, 'wbsj_acc_view_sales' => true );
$sales_caps = WBSJ_ACC_Database::filter_privileged_user_capabilities(
    $sales_original,
    array( 'wbsj_acc_contacts' ),
    array( 'wbsj_acc_contacts' ),
    $sales_user
);
if ( ! empty( $sales_caps['wbsj_acc_manage_access'] ) || ! empty( $sales_caps['manage_options'] ) || empty( $sales_caps['wbsj_acc_view_sales'] ) ) {
    fwrite( STDERR, "FAIL: ordinary sales role was elevated\n" );
    exit( 1 );
}

$anonymous_user = (object) array( 'ID' => 0, 'roles' => array() );
$anonymous_caps = WBSJ_ACC_Database::filter_privileged_user_capabilities(
    array( 'read' => false ),
    array( 'wbsj_acc_contacts' ),
    array( 'wbsj_acc_contacts' ),
    $anonymous_user
);
if ( ! empty( $anonymous_caps['wbsj_acc_contacts'] ) ) {
    fwrite( STDERR, "FAIL: non-privileged user received plugin capabilities\n" );
    exit( 1 );
}

echo "5 privileged-capability filter scenarios passed\n";
