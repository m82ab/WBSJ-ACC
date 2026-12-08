<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
define( 'ABSPATH', __DIR__ . '/' );

final class WBSJ_Repair_Test_Role {
    public $name;
    private $caps = array();

    public function __construct( $name, $caps = array() ) {
        $this->name = $name;
        $this->caps = $caps;
    }

    public function add_cap( $cap ) { $this->caps[ $cap ] = true; }
    public function remove_cap( $cap ) { unset( $this->caps[ $cap ] ); }
    public function has_cap( $cap ) { return ! empty( $this->caps[ $cap ] ); }
    public function all_caps() { return $this->caps; }
}

final class WBSJ_Repair_Test_User {
    public $ID = 10;
    public $roles = array();
    public $allcaps = array();
    public $refreshed = false;

    public function get_role_caps() {
        $this->allcaps = array();
        foreach ( $this->roles as $slug ) {
            $role = get_role( $slug );
            if ( $role ) {
                foreach ( $role->all_caps() as $cap => $enabled ) {
                    if ( $enabled ) {
                        $this->allcaps[ $cap ] = true;
                    }
                }
            }
        }
        $this->refreshed = true;
        return $this->allcaps;
    }
}

$GLOBALS['wbsj_repair_roles'] = array(
    'administrator' => new WBSJ_Repair_Test_Role( 'administrator', array( 'read' => true, 'manage_options' => true ) ),
    'wbsj_acc_manager' => new WBSJ_Repair_Test_Role( 'wbsj_acc_manager', array( 'read' => true ) ),
    'editor' => new WBSJ_Repair_Test_Role( 'editor', array( 'read' => true ) ),
    'wbsj_acc_sales' => new WBSJ_Repair_Test_Role( 'wbsj_acc_sales', array( 'read' => true ) ),
);
$GLOBALS['wbsj_repair_options'] = array();
$GLOBALS['wbsj_repair_user'] = new WBSJ_Repair_Test_User();

function sanitize_key( $key ) {
    return strtolower( preg_replace( '/[^a-z0-9_\\-]/', '', (string) $key ) );
}
function get_role( $slug ) {
    return $GLOBALS['wbsj_repair_roles'][ $slug ] ?? null;
}
function add_role( $slug, $label, $caps = array() ) {
    if ( ! isset( $GLOBALS['wbsj_repair_roles'][ $slug ] ) ) {
        $GLOBALS['wbsj_repair_roles'][ $slug ] = new WBSJ_Repair_Test_Role( $slug, $caps );
    }
    return $GLOBALS['wbsj_repair_roles'][ $slug ];
}
function get_option( $key, $default = false ) {
    return $GLOBALS['wbsj_repair_options'][ $key ] ?? $default;
}
function wp_get_current_user() {
    return $GLOBALS['wbsj_repair_user'];
}
function current_user_can( $cap ) {
    $user = wp_get_current_user();
    return ! empty( $user->allcaps[ $cap ] );
}
function update_option( $key, $value, $autoload = null ) {
    $GLOBALS['wbsj_repair_options'][ $key ] = $value;
    return true;
}
function add_option( $key, $value, $deprecated = '', $autoload = 'yes' ) {
    if ( ! array_key_exists( $key, $GLOBALS['wbsj_repair_options'] ) ) {
        $GLOBALS['wbsj_repair_options'][ $key ] = $value;
        return true;
    }
    return false;
}
function __return_true() { return true; }


require dirname( __DIR__ ) . '/includes/class-database.php';

// WordPress administrator: restore the plugin capabilities before admin_menu checks.
$GLOBALS['wbsj_repair_user']->roles = array( 'administrator' );
WBSJ_ACC_Database::repair_current_user_capabilities();
$admin = get_role( 'administrator' );
if ( ! $admin->has_cap( 'wbsj_acc_manage_access' ) || ! $admin->has_cap( 'wbsj_acc_view_reports' ) || ! current_user_can( 'wbsj_acc_manage_access' ) ) {
    fwrite( STDERR, "FAIL: administrator capabilities were not repaired before page registration\n" );
    exit( 1 );
}

// WBSJ ACC manager: repair its plugin role without granting WordPress manage_options.
$GLOBALS['wbsj_repair_user'] = new WBSJ_Repair_Test_User();
$GLOBALS['wbsj_repair_user']->roles = array( 'wbsj_acc_manager' );
WBSJ_ACC_Database::repair_current_user_capabilities();
$manager = get_role( 'wbsj_acc_manager' );
if ( ! $manager->has_cap( 'wbsj_acc_manage_access' ) || ! $manager->has_cap( 'wbsj_acc_view_any_invoice' ) || $manager->has_cap( 'manage_options' ) ) {
    fwrite( STDERR, "FAIL: WBSJ manager role repair failed or elevated WordPress privileges\n" );
    exit( 1 );
}

// Ordinary editor: repair must not grant any WBSJ ACC capability.
$GLOBALS['wbsj_repair_user'] = new WBSJ_Repair_Test_User();
$GLOBALS['wbsj_repair_user']->roles = array( 'editor' );
WBSJ_ACC_Database::repair_current_user_capabilities();
if ( get_role( 'editor' )->has_cap( 'wbsj_acc_manage_access' ) || get_role( 'editor' )->has_cap( 'wbsj_acc_access' ) ) {
    fwrite( STDERR, "FAIL: ordinary editor received WBSJ ACC permissions\n" );
    exit( 1 );
}

// Existing explicit sales override must remain authoritative after repair.
$GLOBALS['wbsj_repair_options']['wbsj_acc_role_cap_overrides'] = array(
    'wbsj_acc_sales' => array( 'wbsj_acc_view_sales' ),
);
$GLOBALS['wbsj_repair_user'] = new WBSJ_Repair_Test_User();
$GLOBALS['wbsj_repair_user']->roles = array( 'wbsj_acc_sales' );
WBSJ_ACC_Database::repair_current_user_capabilities();
$sales = get_role( 'wbsj_acc_sales' );
if ( ! $sales->has_cap( 'wbsj_acc_view_sales' ) || $sales->has_cap( 'wbsj_acc_view_purchase_price' ) || $sales->has_cap( 'wbsj_acc_view_purchases' ) ) {
    fwrite( STDERR, "FAIL: fine-grained sales role override was not preserved\n" );
    exit( 1 );
}

echo "4 runtime capability repair scenarios passed\n";
