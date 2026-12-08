<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Cashier purchase-price confidentiality tests for WBSJ ACC 2.23.14.
 * Run: php tests/cashier-purchase-price-2.23.14-smoke.php
 */
define( 'ABSPATH', __DIR__ . '/' );

final class WBSJ_Cashier_Test_Role {
    private $caps = array();
    public function __construct( $caps = array() ) { $this->caps = $caps; }
    public function add_cap( $cap ) { $this->caps[ $cap ] = true; }
    public function remove_cap( $cap ) { unset( $this->caps[ $cap ] ); }
    public function has_cap( $cap ) { return ! empty( $this->caps[ $cap ] ); }
}

final class WBSJ_Cashier_Test_User {
    public $ID = 5;
    public $roles = array();
    public $allcaps = array();
    public function get_role_caps() { return $this->allcaps; }
}

$GLOBALS['wbsj_cashier_roles'] = array(
    'administrator' => new WBSJ_Cashier_Test_Role( array( 'manage_options' => true ) ),
    'wbsj_acc_cashier' => new WBSJ_Cashier_Test_Role( array( 'wbsj_acc_view_purchase_price' => true ) ),
    'wbsj_acc_manager' => new WBSJ_Cashier_Test_Role(),
    'wbsj_acc_purchasing' => new WBSJ_Cashier_Test_Role( array( 'wbsj_acc_view_purchase_price' => true ) ),
);
$GLOBALS['wbsj_cashier_options'] = array(
    'wbsj_acc_role_cap_overrides' => array(
        'wbsj_acc_cashier' => array( 'wbsj_acc_access', 'wbsj_acc_view_purchase_price' ),
    ),
);
$GLOBALS['wbsj_cashier_user'] = new WBSJ_Cashier_Test_User();

function sanitize_key( $key ) { return strtolower( preg_replace( '/[^a-z0-9_\\-]/', '', (string) $key ) ); }
function absint( $value ) { return abs( (int) $value ); }
function get_role( $slug ) { return $GLOBALS['wbsj_cashier_roles'][ $slug ] ?? null; }
function add_role( $slug, $label, $caps = array() ) {
    if ( ! isset( $GLOBALS['wbsj_cashier_roles'][ $slug ] ) ) {
        $GLOBALS['wbsj_cashier_roles'][ $slug ] = new WBSJ_Cashier_Test_Role( $caps );
    }
    return $GLOBALS['wbsj_cashier_roles'][ $slug ];
}
function get_option( $key, $default = false ) { return $GLOBALS['wbsj_cashier_options'][ $key ] ?? $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['wbsj_cashier_options'][ $key ] = $value; return true; }
function wp_get_current_user() { return $GLOBALS['wbsj_cashier_user']; }
function user_can( $user, $capability ) { return ! empty( $user->allcaps[ $capability ] ); }

require dirname( __DIR__ ) . '/includes/class-database.php';

$admin_source = file_get_contents( dirname( __DIR__ ) . '/includes/class-admin.php' );
$importer_source = file_get_contents( dirname( __DIR__ ) . '/includes/class-importer.php' );
$telegram_source = file_get_contents( dirname( __DIR__ ) . '/includes/class-telegram.php' );

$failures = array();
$assert = static function ( $condition, $label ) use ( &$failures ) {
    if ( ! $condition ) { $failures[] = $label; }
};

// A cashier's explicit role grant and administrator fallback must not reveal cost.
$cashier_admin = new WBSJ_Cashier_Test_User();
$cashier_admin->roles = array( 'wbsj_acc_cashier', 'administrator' );
$cashier_admin->allcaps = array( 'manage_options' => true, 'wbsj_acc_view_purchase_price' => true );
$assert( ! WBSJ_ACC_Database::can_view_purchase_price( $cashier_admin ), 'cashier profile overrides administrator fallback' );
$filtered = WBSJ_ACC_Database::filter_privileged_user_capabilities( $cashier_admin->allcaps, array(), array(), $cashier_admin );
$assert( empty( $filtered['wbsj_acc_view_purchase_price'] ), 'user_has_cap filter hard-denies cashier cost capability' );

// Cashier profile cannot retain a stale or manually injected override after refresh.
WBSJ_ACC_Database::refresh_role_capabilities();
$assert( ! get_role( 'wbsj_acc_cashier' )->has_cap( 'wbsj_acc_view_purchase_price' ), 'cashier role capability removed during role refresh' );
$stored_overrides = get_option( 'wbsj_acc_role_cap_overrides', array() );
$assert( ! in_array( 'wbsj_acc_view_purchase_price', $stored_overrides['wbsj_acc_cashier'] ?? array(), true ), 'stale cashier override cleaned from option storage' );

// Non-cashier purchasing role retains its legitimate cost visibility.
$purchasing = new WBSJ_Cashier_Test_User();
$purchasing->roles = array( 'wbsj_acc_purchasing' );
$purchasing->allcaps = array( 'wbsj_acc_view_purchase_price' => true );
$assert( WBSJ_ACC_Database::can_view_purchase_price( $purchasing ), 'purchasing role retains purchase-price visibility' );

// The same policy is used by the admin forms, import path, and Telegram lookup.
$assert( false !== strpos( $admin_source, "\$cashier_cost_lock = ( 'wbsj_acc_cashier' === \$role_slug" ), 'cashier permission checkbox is locked in access screen' );
$assert( false !== strpos( $admin_source, "\$can_view_purchase_price ? '<th>قیمت خرید</th>' : ''" ), 'import preview purchase-price column is conditional' );
$assert( false !== strpos( $importer_source, 'WBSJ_ACC_Database::can_view_purchase_price()' ), 'product import uses central cashier restriction' );
$assert( false !== strpos( $telegram_source, 'WBSJ_ACC_Database::can_view_purchase_price( $wp_user )' ), 'Telegram lookup uses central cashier restriction' );

if ( $failures ) {
    fwrite( STDERR, 'Cashier purchase-price confidentiality failures: ' . implode( ', ', $failures ) . PHP_EOL );
    exit( 1 );
}

echo "Cashier purchase-price confidentiality: 9 checks passed\n";
