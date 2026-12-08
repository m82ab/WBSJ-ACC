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
    array( $main, 'define( \'WBSJ_ACC_VERSION\', \'2.23.14\' )', 'runtime version' ),
    array( $db, 'private static function role_profiles()', 'role profile source' ),
    array( $db, 'add_role( $slug, $profile[\'label\']', 'custom role creation' ),
    array( $db, '\'wbsj_acc_manager\' => array(', 'manager profile' ),
    array( $db, '\'wbsj_acc_accountant\' => array(', 'accountant profile' ),
    array( $db, '\'wbsj_acc_sales\' => array(', 'sales profile' ),
    array( $db, '\'wbsj_acc_purchasing\' => array(', 'purchasing profile' ),
    array( $db, '\'wbsj_acc_warehouse\' => array(', 'warehouse profile' ),
    array( $db, '\'wbsj_acc_project_manager\' => array(', 'project profile' ),
    array( $db, '\'wbsj_acc_cashier\' => array(', 'cashier profile' ),
    array( $admin, 'add_submenu_page( \'wbsj-acc\', \'مدیریت دسترسی کاربران\'', 'access submenu' ),
    array( $admin, '$this->user_can( \'wbsj_acc_manage_access\' )', 'WBSJ manager access manager' ),
    array( $admin, 'public function assign_role()', 'role assignment handler' ),
    array( $admin, '$user->remove_role( $role_slug )', 'replace only plugin roles' ),
    array( $admin, '$user->add_role( $new_role )', 'add selected plugin role' ),
    array( $admin, 'in_array( \'administrator\', (array) $user->roles, true )', 'protect administrator account' ),
    array( $admin, 'WBSJ_ACC_Services::log( \'access_role_assigned\'', 'audit role changes' ),
    array( $admin, '$this->require_cap( \'wbsj_acc_create_payment\' )', 'payment page least privilege' ),
    array( $admin, '$this->require_cap( \'wbsj_acc_create_expense\' )', 'expense page least privilege' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " access-control contract checks passed\n";
