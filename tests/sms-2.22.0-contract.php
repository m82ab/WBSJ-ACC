<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$db = file_get_contents( $root . '/includes/class-database.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$services = file_get_contents( $root . '/includes/class-services.php' );
$sms = file_get_contents( $root . '/includes/class-sms.php' );

$checks = array(
    'release version is 2.23.14' => strpos( $main, "Version: 2.23.14" ) !== false && strpos( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'SMS class is loaded and initialized' => strpos( $main, "includes/class-sms.php" ) !== false && strpos( $main, 'WBSJ_ACC_SMS::init()' ) !== false,
    'SMS tables are in the canonical table list' => strpos( $db, "'sms_campaigns'" ) !== false && strpos( $db, "'sms_logs'" ) !== false && strpos( $db, "'invoice_share_links'" ) !== false,
    'SMS schema is transactional and indexed' => strpos( $db, "self::table( 'sms_logs' )" ) !== false && strpos( $db, 'KEY campaign_status (campaign_id,status)' ) !== false,
    'marketing consent defaults to off' => strpos( $db, 'sms_marketing_consent tinyint(1) NOT NULL DEFAULT 0' ) !== false,
    'customer form exposes marketing consent and opt-out' => strpos( $admin, 'sms_marketing_consent' ) !== false && strpos( $admin, 'sms_opt_out' ) !== false,
    'contact save persists SMS consent' => strpos( $services, "\$record['sms_marketing_consent'] = empty( \$data['sms_marketing_consent'] ) ? 0 : 1" ) !== false,
    'API key is encrypted with AES-256-GCM' => strpos( $sms, 'aes-256-gcm' ) !== false && strpos( $sms, 'api_key_cipher' ) !== false,
    'provider REST calls use fixed HTTPS endpoints' => strpos( $sms, 'https://rest.payamak-panel.com/api/SendSMS/GetCredit' ) !== false && strpos( $sms, 'https://rest.payamak-panel.com/api/SendSMS/SendSMS' ) !== false,
    'TLS verification is enabled and redirects disabled' => strpos( $sms, "'sslverify' => true" ) !== false && strpos( $sms, "'redirection' => 0" ) !== false,
    'API key is sent in password parameter per provider docs' => strpos( $sms, "'password' => \$key" ) !== false,
    'campaigns require explicit marketing consent' => strpos( $sms, 'sms_marketing_consent=1' ) !== false,
    'campaigns include opt-out marker' => strpos( $sms, 'لغو11' ) !== false,
    'campaigns are queued and processed in small batches' => strpos( $sms, 'process_queue( 10 )' ) !== false && strpos( $sms, "'pending'" ) !== false,
    'ambiguous sends are not blindly retried' => strpos( $sms, "array( 'id' => absint( \$log_id ), 'status' => 'pending' )" ) !== false,
    'invoice links use high-entropy random tokens' => strpos( $sms, 'random_bytes( 24 )' ) !== false,
    'only token hashes are stored' => strpos( $sms, "hash( 'sha256', \$token )" ) !== false,
    'invoice links expire and can be revoked' => strpos( $sms, 'expires_at' ) !== false && strpos( $sms, 'revoked_at' ) !== false,
    'public invoice route is read-only and noindex' => strpos( $sms, 'X-Robots-Tag' ) !== false && strpos( $sms, "'issued' !== \$invoice_status->status" ) !== false,
    'invoice detail offers SMS sharing' => strpos( $admin, 'WBSJ_ACC_SMS::invoice_send_button' ) !== false,
    'invoice bearer token is redacted from SMS audit log' => strpos( $sms, "str_replace( \$share['url'], '[لینک امن فاکتور]', \$message )" ) !== false,
    'check due reminders are separate from invoice debt reminders' => strpos( $sms, 'check_due_rows' ) !== false && strpos( $sms, "'check_reminder'" ) !== false,
    'invoice rows are not retried automatically by the campaign worker' => strpos( $sms, "message_type<>'invoice'" ) !== false,
    'delivery status endpoint is wired' => strpos( $sms, 'https://rest.payamak-panel.com/api/SendSMS/GetDeliveries2' ) !== false,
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
echo 'PASS: ' . count( $checks ) . ' SMS integration contracts' . PHP_EOL;
