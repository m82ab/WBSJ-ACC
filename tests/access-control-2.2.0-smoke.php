<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$db = file_get_contents( $root . '/includes/class-database.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$importer = file_get_contents( $root . '/includes/class-importer.php' );
$main = file_get_contents( $root . '/wbsj-acc.php' );

$checks = array(
    array( $main, 'Version: 2.23.14', 'plugin header version' ),
    array( $main, 'define( \'WBSJ_ACC_VERSION\', \'2.23.14\' )', 'runtime version' ),
    array( $db, '\'wbsj_acc_view_sales\'', 'sales read capability registered' ),
    array( $db, '\'wbsj_acc_create_sales\'', 'sales create capability registered' ),
    array( $db, '\'wbsj_acc_edit_sales\'', 'sales edit capability registered' ),
    array( $db, '\'wbsj_acc_issue_sales\'', 'sales issue capability registered' ),
    array( $db, '\'wbsj_acc_view_purchases\'', 'purchase read capability registered' ),
    array( $db, '\'wbsj_acc_view_finance\'', 'finance read capability registered' ),
    array( $db, '\'wbsj_acc_create_payment\'', 'payment create capability registered' ),
    array( $db, '\'wbsj_acc_view_purchase_price\'', 'purchase cost visibility capability registered' ),
    array( $db, '\'wbsj_acc_view_profit\'', 'profit visibility capability registered' ),
    array( $db, '\'wbsj_acc_manage_products\'', 'product management capability registered' ),
    array( $db, 'wbsj_acc_role_cap_overrides', 'role overrides survive migration' ),
    array( $db, '$sales_role->remove_cap( \'wbsj_acc_catalog_manage\' )', 'remove legacy sales catalogue grant' ),
    array( $db, '$project_role->remove_cap( \'wbsj_acc_reports\' )', 'remove legacy project report grant' ),
    array( $admin, 'private function access_capability_groups()', 'permission matrix definition' ),
    array( $admin, 'public function save_role_caps()', 'role permission save handler' ),
    array( $admin, '$this->user_can( \'wbsj_acc_manage_access\' )', 'plugin-manager role management' ),
    array( $admin, 'check_admin_referer( \'wbsj_acc_save_role_caps_\' . $role_slug )', 'role permission nonce' ),
    array( $admin, 'update_option( \'wbsj_acc_role_cap_overrides\'', 'persist customized role permissions' ),
    array( $admin, '$this->user_can( \'wbsj_acc_view_profit\' )', 'dashboard profit masking' ),
    array( $admin, '$this->user_can( \'wbsj_acc_view_purchase_price\' )', 'dashboard cost masking' ),
    array( $admin, 'wbsj_acc_view_sales', 'invoice list type authorization' ),
    array( $admin, 'wbsj_acc_issue_purchases', 'purchase invoice issue authorization' ),
    array( $admin, 'wbsj_acc_create_payment', 'payment creation authorization' ),
    array( $admin, 'اجازه ثبت دریافت برای این فاکتور را ندارید.', 'payment invoice type authorization' ),
    array( $admin, 'wbsj_acc_manage_products', 'product write authorization' ),
    array( $admin, 'قیمت خرید برای نقش فعلی مخفی است.', 'purchase price field hidden in product form' ),
    array( $admin, 'WBSJ_ACC_Currency::input_value( $this->user_can( \'wbsj_acc_view_purchase_price\' ) ? $product->purchase_price : 0 )', 'purchase price removed from unauthorized invoice DOM' ),
    array( $admin, 'wbsj_acc_export_data', 'export permission enforced' ),
    array( $admin, 'wbsj_acc_manage_checks', 'check management permission enforced' ),
    array( $admin, '$can_view_stock_cost = $this->user_can( \'wbsj_acc_view_purchase_price\' )', 'stock ledger cost visibility flag' ),
    array( $admin, '$item[\'unit_cost\'] = 0;', 'stock document cost input ignored without permission' ),
    array( $admin, '$this->user_can( \'wbsj_acc_manage_stock_documents\' )', 'stock document forms gated' ),
    array( $admin, '$this->require_cap( \'wbsj_acc_manage_stock_documents\' )', 'warehouse mutation endpoint gated' ),
    array( $importer, 'if ( ! WBSJ_ACC_Database::can_view_purchase_price() )', 'bulk import purchase price protection' ),
    array( $importer, '$product[\'purchase_price\'] = $existing ? (int) $existing->purchase_price : 0;', 'bulk import preserves cost price' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " granular access-control checks passed\n";
