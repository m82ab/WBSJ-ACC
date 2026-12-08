<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );

final class WBSJ_Test_Role {
    public $name;
    private $caps = array();

    public function __construct( $name, $caps = array() ) {
        $this->name = $name;
        $this->caps = $caps;
    }

    public function add_cap( $cap ) { $this->caps[ $cap ] = true; }
    public function remove_cap( $cap ) { unset( $this->caps[ $cap ] ); }
    public function has_cap( $cap ) { return ! empty( $this->caps[ $cap ] ); }
}

final class WBSJ_Test_User {
    public $refreshed = false;
    public function get_role_caps() { $this->refreshed = true; return array(); }
}

$GLOBALS['wbsj_test_roles'] = array(
    'administrator' => new WBSJ_Test_Role( 'administrator' ),
);
$GLOBALS['wbsj_test_options'] = array();
$GLOBALS['wbsj_test_current_user'] = new WBSJ_Test_User();

function sanitize_key( $key ) { return strtolower( preg_replace( '/[^a-z0-9_\\-]/', '', (string) $key ) ); }
function get_role( $slug ) {
    return $GLOBALS['wbsj_test_roles'][ $slug ] ?? null;
}
function add_role( $slug, $label, $caps = array() ) {
    if ( ! isset( $GLOBALS['wbsj_test_roles'][ $slug ] ) ) {
        $GLOBALS['wbsj_test_roles'][ $slug ] = new WBSJ_Test_Role( $slug, $caps );
    }
    return $GLOBALS['wbsj_test_roles'][ $slug ];
}
function get_option( $key, $default = false ) {
    return $GLOBALS['wbsj_test_options'][ $key ] ?? $default;
}
function wp_get_current_user() {
    return $GLOBALS['wbsj_test_current_user'];
}

require dirname( __DIR__ ) . '/includes/class-database.php';

WBSJ_ACC_Database::refresh_role_capabilities();

$checks = array(
    array( get_role( 'wbsj_acc_manager' )->has_cap( 'wbsj_acc_manage_access' ), 'manager can manage WBSJ roles' ),
    array( get_role( 'wbsj_acc_manager' )->has_cap( 'wbsj_acc_view_any_invoice' ), 'manager can view invoices' ),
    array( get_role( 'wbsj_acc_accountant' )->has_cap( 'wbsj_acc_view_reports' ), 'accountant has both report permissions' ),
    array( get_role( 'wbsj_acc_accountant' )->has_cap( 'wbsj_acc_view_treasury' ), 'accountant has both treasury permissions' ),
    array( ! get_role( 'wbsj_acc_project_manager' )->has_cap( 'wbsj_acc_view_reports' ), 'project manager does not get reports accidentally' ),
    array( get_role( 'wbsj_acc_cashier' )->has_cap( 'wbsj_acc_access_payments' ), 'cashier can open payment page' ),
    array( ! get_role( 'wbsj_acc_cashier' )->has_cap( 'wbsj_acc_view_any_invoice' ), 'cashier cannot open invoice list without view permission' ),
    array( get_role( 'wbsj_acc_warehouse' )->has_cap( 'wbsj_acc_view_or_manage_stock' ), 'warehouse role can open products' ),
    array( get_role( 'administrator' )->has_cap( 'wbsj_acc_manage_access' ), 'administrator retains access management' ),
    array( $GLOBALS['wbsj_test_current_user']->refreshed, 'current user capability cache is refreshed' ),
);

foreach ( $checks as $check ) {
    if ( ! $check[0] ) {
        fwrite( STDERR, 'FAIL: ' . $check[1] . PHP_EOL );
        exit( 1 );
    }
}

// Verify that fine-grained role overrides recalculate derived permissions.
$GLOBALS['wbsj_test_options']['wbsj_acc_role_cap_overrides'] = array(
    'wbsj_acc_sales' => array( 'wbsj_acc_view_sales' ),
);
WBSJ_ACC_Database::refresh_role_capabilities();
$sales = get_role( 'wbsj_acc_sales' );
if ( ! $sales->has_cap( 'wbsj_acc_view_any_invoice' ) || $sales->has_cap( 'wbsj_acc_create_any_invoice' ) ) {
    fwrite( STDERR, "FAIL: derived permissions do not follow role overrides\n" );
    exit( 1 );
}

echo ( count( $checks ) + 1 ) . " runtime capability checks passed\n";
