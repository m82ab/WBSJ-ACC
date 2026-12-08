<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * Static contract checks for WBSJ ACC 2.23.14 dashboard navigation.
 */
$root = dirname( __DIR__ );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$css = file_get_contents( $root . '/admin/assets/css/admin.css' );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );

$checks = array(
    'plugin version is 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'less-frequent submenu pages remain registered and are hidden visually' => strpos( $admin, 'public function compact_menu_styles()' ) !== false && strpos( $admin, 'public function compact_menu_script()' ) !== false && false === strpos( $admin, 'remove_submenu_page(' ),
    'compact menu keeps warehouses visible' => strpos( $admin, "'wbsj-acc-warehouses'" ) !== false && strpos( $admin, "'wbsj-acc-stock-documents'," ) !== false,
    'dashboard renders categorized navigation' => strpos( $admin, '$this->render_dashboard_navigation();' ) !== false,
    'dashboard has five categorized groups' => strpos( $admin, 'فروش و طرف‌حساب‌ها' ) !== false && strpos( $admin, 'کالا و انبار' ) !== false && strpos( $admin, 'مالی و حسابداری' ) !== false && strpos( $admin, 'گزارش‌ها و پروژه‌ها' ) !== false && strpos( $admin, 'تنظیمات و یکپارچه‌سازی' ) !== false,
    'dashboard checks capabilities before showing shortcuts' => strpos( $admin, '$this->user_can( $required_capability )' ) !== false && strpos( $admin, "['cap']" ) !== false && strpos( $admin, "'any_caps' => array( 'wbsj_acc_view_sales', 'wbsj_acc_view_purchases' )" ) !== false,
    'WooCommerce shortcut is conditional' => strpos( $admin, "'requires_woocommerce' => true" ) !== false,
    'SMS shortcut is categorized under settings and integrations' => strpos( $admin, "'slug' => 'wbsj-acc-sms'" ) !== false && strpos( $admin, 'پیامک و کمپین‌ها' ) !== false,
    'shortcut cards use Dashicons' => strpos( $admin, 'dashicons-' ) !== false,
    'Dashicons stylesheet is enqueued' => strpos( $admin, "wp_enqueue_style( 'dashicons' )" ) !== false,
    'responsive dashboard shortcut styling exists' => strpos( $css, '.wbsj-acc-nav-grid' ) !== false && strpos( $css, '@media(max-width:782px)' ) !== false,
    'collapsible categorized groups are styled' => strpos( $css, '.wbsj-acc-nav-group[open]' ) !== false,
);
$failed = array();
foreach ( $checks as $name => $passed ) {
    if ( ! $passed ) {
        $failed[] = $name;
    }
}
if ( $failed ) {
    fwrite( STDERR, 'FAIL: ' . implode( '; ', $failed ) . PHP_EOL );
    exit( 1 );
}
echo 'PASS: ' . count( $checks ) . ' dashboard navigation contracts' . PHP_EOL;
