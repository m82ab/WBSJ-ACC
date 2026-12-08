<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$db = file_get_contents( $root . '/includes/class-database.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$backup = file_get_contents( $root . '/includes/class-backup.php' );
$remote = file_get_contents( $root . '/includes/class-remote-storage.php' );

$checks = array(
    array( $main, 'Version: 2.23.14', 'plugin header version' ),
    array( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )", 'runtime version' ),
    array( $main, "includes/class-remote-storage.php", 'remote storage adapter loaded' ),
    array( $db, 'remote_provider varchar(20)', 'remote provider audit column' ),
    array( $db, 'remote_status varchar(20)', 'remote status audit column' ),
    array( $db, 'remote_key varchar(500)', 'remote object key audit column' ),
    array( $db, 'remote_config longtext', 'non-secret provider snapshot column' ),
    array( $backup, 'aes-256-gcm', 'encrypted remote credentials' ),
    array( $backup, 'remote_secret_key()', 'site-specific remote secret key' ),
    array( $backup, 'remote_config_snapshot', 'provider metadata snapshot' ),
    array( $backup, 'upload_backup_to_remote', 'manual remote upload support' ),
    array( $backup, 'restore_remote_backup', 'direct remote restore support' ),
    array( $backup, 'verify_remote_backup', 'remote archive verification' ),
    array( $backup, 'delete_remote_backup', 'remote object deletion' ),
    array( $backup, 'remote_auto_upload', 'automatic remote upload option' ),
    array( $backup, 'legacy_backup_log_columns', '2.3.0 archive schema compatibility' ),
    array( $backup, 'version_compare', 'preserve remote credentials when restoring legacy archives' ),
    array( $backup, 'backup_log_table', 'append-only backup audit during restore' ),
    array( $backup, 'audit_log_table', 'append-only operational audit during restore' ),
    array( $remote, 'AWS4-HMAC-SHA256', 'AWS Signature Version 4' ),
    array( $remote, 's3_multipart_init_failed', 'multipart S3 upload' ),
    array( $remote, 'S3_SINGLE_PUT_LIMIT', 'large object upload threshold' ),
    array( $remote, 'ssh2_connect', 'SFTP connection support' ),
    array( $remote, 'ssh2_fingerprint', 'SFTP host-key pinning' ),
    array( $remote, 'SSH2_FINGERPRINT_SHA256', 'SHA-256 host fingerprint validation' ),
    array( $remote, 'sftp_extension_missing', 'fail-closed when PHP SSH2 is missing' ),
    array( $admin, 'wbsj_acc_test_remote_storage', 'remote connectivity test action' ),
    array( $admin, 'wbsj_acc_restore_remote_backup', 'remote restore admin action' ),
    array( $admin, 'wbsj_acc_upload_remote_backup', 'manual upload admin action' ),
    array( $admin, 'Host Key SHA-256 Fingerprint', 'SFTP host fingerprint setting' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " remote storage contract checks passed\n";
