<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$main = file_get_contents( $root . '/wbsj-acc.php' );
$db = file_get_contents( $root . '/includes/class-database.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$backup = file_get_contents( $root . '/includes/class-backup.php' );

$checks = array(
    array( $main, 'Version: 2.23.14', 'plugin header version' ),
    array( $main, "define( 'WBSJ_ACC_VERSION', '2.23.14' )", 'runtime version' ),
    array( $main, "require_once WBSJ_ACC_PATH . 'includes/class-backup.php';", 'backup class loaded' ),
    array( $main, 'WBSJ_ACC_Backup::init();', 'backup scheduler initialized' ),
    array( $db, "self::table( 'backup_logs' )", 'backup log schema registered' ),
    array( $db, "'wbsj_acc_manage_backups'", 'backup capability registered' ),
    array( $db, 'refresh_role_capabilities()', 'role capabilities can be refreshed after restore' ),
    array( $admin, "'wbsj-acc-backups'", 'backup admin page registered' ),
    array( $admin, 'public function create_backup()', 'manual backup handler' ),
    array( $admin, 'public function restore_backup()', 'restore handler' ),
    array( $admin, "current_user_can( 'manage_options' )", 'restore restricted to WordPress administrators' ),
    array( $backup, 'START TRANSACTION WITH CONSISTENT SNAPSHOT', 'consistent database snapshot' ),
    array( $backup, 'aes-256-cbc', 'AES-256 encryption' ),
    array( $backup, 'HASH_HMAC', 'authenticated archive integrity' ),
    array( $backup, '150000', 'PBKDF2 key derivation' ),
    array( $backup, 'pre-restore', 'mandatory safety backup before restore' ),
    array( $backup, 'wbsj_acc_settings', 'business settings included' ),
    array( $backup, 'wbsj_acc_role_cap_overrides', 'role overrides included' ),
    array( $backup, 'wp_schedule_event', 'daily scheduled backup support' ),
    array( $backup, 'private_dir()', 'private backup storage path' ),
    array( $backup, 'DOCUMENT_ROOT', 'document-root exclusion' ),
);
foreach ( $checks as $check ) {
    if ( false === strpos( $check[0], $check[1] ) ) {
        fwrite( STDERR, 'FAIL: ' . $check[2] . PHP_EOL );
        exit( 1 );
    }
}
echo count( $checks ) . " backup subsystem contract checks passed\n";
