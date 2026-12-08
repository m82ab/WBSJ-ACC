<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
/**
 * WBSJ ACC 2.23.14 operational alert integration contract test.
 */
$root = dirname( __DIR__ );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$database = file_get_contents( $root . '/includes/class-database.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$failures = array();
$check = static function ( $condition, $message ) use ( &$failures ) {
    if ( ! $condition ) { $failures[] = $message; }
};
$check( false !== strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ), 'runtime version is 2.23.14' );
foreach ( array(
    'dispatch_operational_alerts' => 'operational alert dispatcher exists',
    'notify_low_stock' => 'low stock preference is supported',
    'notify_check_due' => 'check due preference is supported',
    'notify_overdue_debt' => 'overdue debt preference is supported',
    'outbox_destination_is_authorized' => 'outbox destinations are revalidated before sending',
    'retry_outbox_message' => 'failed outbox messages can be retried',
    'health_check' => 'Bot API and webhook health can be checked',
    'getWebhookInfo' => 'Webhook diagnostics use Telegram Bot API',
    'send_low_stock_report' => 'low stock command report exists',
    'send_check_due_report' => 'check due command report exists',
    'send_overdue_debts_report' => 'overdue debt command report exists',
    'sending_started_at' => 'outbox attempts track their own start time',
    'topic' => 'queued notifications retain their permission topic',
    'cancelled' => 'messages to revoked users or removed groups are cancelled',
    'current_datetime()' => 'alert date calculations use WordPress site timezone',
    'wbsj_acc_telegram_operational_alerts' => 'operational alert cron is registered',
) as $needle => $message ) {
    $check( false !== strpos( $telegram, $needle ), $message );
}
foreach ( array(
    'notify_low_stock tinyint(1)' => 'user low-stock preference column exists',
    'notify_check_due tinyint(1)' => 'user check reminder preference column exists',
    'notify_overdue_debt tinyint(1)' => 'user overdue debt preference column exists',
    'last_telegram_low_stock_date date' => 'product low-stock de-duplication column exists',
    'last_telegram_reminder_date date' => 'invoice/check reminder de-duplication column exists',
    'sending_started_at datetime' => 'outbox send start timestamp column exists',
    'topic varchar(40)' => 'outbox permission topic column exists',
) as $needle => $message ) {
    $check( false !== strpos( $database, $needle ), $message );
}
foreach ( array(
    'save_telegram_group_settings' => 'group destination settings are administered in WordPress',
    'check_telegram_health' => 'health check is exposed in WordPress admin',
    'retry_telegram_outbox_message' => 'failed message retry is exposed in WordPress admin',
    'notify_low_stock' => 'per-user low-stock controls are rendered',
    'notify_check_due' => 'per-user check reminder controls are rendered',
    'notify_overdue_debt' => 'per-user overdue debt controls are rendered',
) as $needle => $message ) {
    $check( false !== strpos( $admin, $needle ), $message );
}
if ( $failures ) {
    fwrite( STDERR, implode( "\n", $failures ) . "\n" );
    exit( 1 );
}
echo "Telegram 2.23.14 operational alert contract tests passed.\n";
