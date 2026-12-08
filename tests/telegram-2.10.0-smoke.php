<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * WBSJ ACC 2.23.14 Telegram notification contract smoke test.
 */
$root = dirname( __DIR__ );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$database = file_get_contents( $root . '/includes/class-database.php' );
$services = file_get_contents( $root . '/includes/class-services.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$failures = array();
$check = static function ( $condition, $message ) use ( &$failures ) {
    if ( ! $condition ) { $failures[] = $message; }
};
$check( false !== strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ), 'runtime version is 2.23.14' );
foreach ( array(
    'wbsj_acc_telegram_process_outbox' => 'outbox cron worker is registered',
    'wbsj_acc_telegram_daily_reports' => 'daily report cron is registered',
    'process_outbox' => 'outbox worker is implemented',
    'dispatch_daily_reports' => 'daily report dispatcher is implemented',
    'queue_message' => 'queued Telegram message persistence is implemented',
    'save_notification_preferences' => 'per-user preferences can be saved',
    'notify_invoice_issued' => 'invoice notification handler exists',
    'notify_payment_created' => 'payment notification handler exists',
    'notify_expense_created' => 'expense notification handler exists',
    'notify_stock_adjusted' => 'stock notification handler exists',
    'attempts >= 5' => 'retry attempts are bounded',
    'status=\'sending\'' => 'outbox rows are claimed before sending',
    'last_daily_report_date' => 'daily duplicate prevention cursor is used',
    'wbsj_acc_five_minutes' => 'five-minute schedule is registered',
) as $needle => $message ) {
    $check( false !== strpos( $telegram, $needle ), $message );
}
foreach ( array(
    'notify_invoice tinyint(1)' => 'invoice notification preference column exists',
    'notify_payment tinyint(1)' => 'payment notification preference column exists',
    'notify_expense tinyint(1)' => 'expense notification preference column exists',
    'notify_stock tinyint(1)' => 'stock notification preference column exists',
    'daily_report tinyint(1)' => 'daily report preference column exists',
    'report_time char(5)' => 'daily report time column exists',
) as $needle => $message ) {
    $check( false !== strpos( $database, $needle ), $message );
}
foreach ( array(
    'wbsj_acc_invoice_issued' => 'invoice event is emitted from core service',
    'wbsj_acc_payment_created' => 'payment event is emitted from core service',
    'wbsj_acc_expense_created' => 'expense event is emitted from core service',
    'wbsj_acc_stock_adjusted' => 'stock event is emitted from core service',
) as $needle => $message ) {
    $check( false !== strpos( $services, $needle ), $message );
}
$check( false !== strpos( $admin, 'save_telegram_notifications' ), 'admin preference save handler is registered' );
$check( false !== strpos( $admin, 'report_time' ), 'admin daily report time control is rendered' );
if ( $failures ) {
    fwrite( STDERR, implode( "\n", $failures ) . "\n" );
    exit( 1 );
}
echo "Telegram 2.23.14 contract smoke tests passed.\n";
