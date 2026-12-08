<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Contract checks for product edit stock entry in WBSJ ACC 2.23.14.
 * Run: php tests/product-stock-adjustment-2.23.14-contract.php
 */
$root = dirname( __DIR__ );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$inventory = file_get_contents( $root . '/includes/class-inventory.php' );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$mode_map = "'document_type' => 'add' === \$mode ? 'receipt' : 'count'";
$trim_expression = "rtrim( rtrim( \$normalized, '0' ), '.' )";

$checks = array(
    'product stock action is registered' => false !== strpos( $admin, "admin_post_wbsj_acc_adjust_product_stock" ),
    'product edit stock panel exists' => false !== strpos( $admin, 'مدیریت موجودی این کالا' ),
    'warehouse selector exists' => false !== strpos( $admin, 'name="warehouse_id" required' ),
    'add-to-stock mode exists' => false !== strpos( $admin, 'value="add">افزودن به موجودی فعلی' ),
    'set-final-stock mode exists' => false !== strpos( $admin, 'value="set">ثبت موجودی نهایی' ),
    'stock changes use inventory document transaction' => false !== strpos( $admin, 'WBSJ_ACC_Inventory::create_document(' ),
    'add mode maps to receipt document' => false !== strpos( $admin, $mode_map ),
    'quantity accepts at most three decimals' => false !== strpos( $admin, "preg_match( '/^\\d+(?:\\.\\d{1,3})?$/'" ),
    'Persian and Arabic digits are normalized' => false !== strpos( $admin, "'۰' => '0'" ) && false !== strpos( $admin, "'٩' => '9'" ),
    'stock quantity formatter trims trailing zeros' => false !== strpos( $inventory, 'public static function format_quantity' ) && false !== strpos( $inventory, $trim_expression ),
    'version bumped to 2.23.14' => false !== strpos( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ),
);

$failed = array();
foreach ( $checks as $label => $passed ) {
    echo ( $passed ? 'PASS ' : 'FAIL ' ) . $label . PHP_EOL;
    if ( ! $passed ) {
        $failed[] = $label;
    }
}

if ( $failed ) {
    fwrite( STDERR, count( $failed ) . " contract check(s) failed.\n" );
    exit( 1 );
}

echo count( $checks ) . " contract checks passed.\n";
