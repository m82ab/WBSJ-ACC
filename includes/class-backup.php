<?php
defined( 'ABSPATH' ) || exit;

/**
 * Encrypted, plugin-scoped backup and restore.
 *
 * The archive contains only WBSJ ACC tables. It never exports WordPress users,
 * options, posts, or unrelated plugin data.
 */
final class WBSJ_ACC_Backup {
    const CRON_HOOK = 'wbsj_acc_run_scheduled_backup';
    const FORMAT = 'wbsj-acc-backup';
    const MAGIC = 'WBSJAC23';
    const CHUNK_SIZE = 65536;

    private static function option_names() {
        return array( 'wbsj_acc_settings', 'wbsj_acc_backup_settings', 'wbsj_acc_role_cap_overrides' );
    }

    public static function init() {
        add_action( self::CRON_HOOK, array( __CLASS__, 'scheduled_backup' ) );
        add_action( 'init', array( __CLASS__, 'ensure_schedule' ) );
    }

    public static function ensure_schedule() {
        $settings = self::settings();
        if ( ! empty( $settings['auto_enabled'] ) ) {
            if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
                wp_schedule_event( time() + 300, 'daily', self::CRON_HOOK );
            }
        } elseif ( wp_next_scheduled( self::CRON_HOOK ) ) {
            wp_clear_scheduled_hook( self::CRON_HOOK );
        }
    }

    public static function deactivate() {
        wp_clear_scheduled_hook( self::CRON_HOOK );
    }

    private static function raw_settings() {
        $saved = get_option( 'wbsj_acc_backup_settings', array() );
        return is_array( $saved ) ? $saved : array();
    }

    private static function remote_secret_key() {
        $material = wp_salt( 'auth' ) . '|' . wp_salt( 'secure_auth' ) . '|' . wp_salt( 'logged_in' ) . '|' . home_url();
        return hash_hmac( 'sha256', 'wbsj-acc-remote-storage-v1', $material, true );
    }

    private static function encrypt_remote_secret( $value ) {
        if ( '' === (string) $value ) {
            return '';
        }
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'random_bytes' ) ) {
            return new WP_Error( 'remote_crypto_unavailable', 'رمزگذاری اطلاعات اتصال فضای خارجی روی این سرور در دسترس نیست.' );
        }
        $iv = random_bytes( 12 );
        $tag = '';
        $cipher = openssl_encrypt( (string) $value, 'aes-256-gcm', self::remote_secret_key(), OPENSSL_RAW_DATA, $iv, $tag, 'wbsj-acc-remote-v1', 16 );
        if ( false === $cipher || 16 !== strlen( $tag ) ) {
            return new WP_Error( 'remote_secret_encrypt_failed', 'رمزگذاری اطلاعات محرمانه اتصال خارجی ناموفق بود.' );
        }
        return base64_encode( $iv . $tag . $cipher );
    }

    private static function decrypt_remote_secret( $value ) {
        if ( '' === (string) $value ) {
            return '';
        }
        $raw = base64_decode( (string) $value, true );
        if ( false === $raw || strlen( $raw ) < 29 || ! function_exists( 'openssl_decrypt' ) ) {
            return '';
        }
        $iv = substr( $raw, 0, 12 );
        $tag = substr( $raw, 12, 16 );
        $cipher = substr( $raw, 28 );
        $plain = openssl_decrypt( $cipher, 'aes-256-gcm', self::remote_secret_key(), OPENSSL_RAW_DATA, $iv, $tag, 'wbsj-acc-remote-v1' );
        return false === $plain ? '' : $plain;
    }

    public static function settings() {
        $saved = self::raw_settings();
        $settings = wp_parse_args( $saved, array(
            'auto_enabled' => 0,
            'retention' => 7,
            'remote_enabled' => 0,
            'remote_auto_upload' => 0,
            'remote_provider' => 's3',
            's3_endpoint' => '',
            's3_region' => 'us-east-1',
            's3_bucket' => '',
            's3_prefix' => 'wbsj-acc',
            's3_path_style' => 1,
            'sftp_host' => '',
            'sftp_port' => 22,
            'sftp_username' => '',
            'sftp_remote_dir' => '/backups/wbsj-acc',
            'sftp_fingerprint' => '',
            'sftp_auth_method' => 'password',
        ) );
        foreach ( array( 's3_access_key', 's3_secret_key', 'sftp_password', 'sftp_public_key', 'sftp_private_key', 'sftp_key_passphrase' ) as $plain_secret_key ) {
            unset( $settings[ $plain_secret_key ] );
        }
        foreach ( array(
            's3_access_key_enc' => 's3_access_key_configured',
            's3_secret_key_enc' => 's3_secret_key_configured',
            'sftp_password_enc' => 'sftp_password_configured',
            'sftp_public_key_enc' => 'sftp_public_key_configured',
            'sftp_private_key_enc' => 'sftp_private_key_configured',
            'sftp_key_passphrase_enc' => 'sftp_key_passphrase_configured',
        ) as $stored_key => $public_flag ) {
            $settings[ $public_flag ] = ! empty( $saved[ $stored_key ] );
            unset( $settings[ $stored_key ] );
        }
        return $settings;
    }

    private static function remote_config() {
        $saved = self::raw_settings();
        $config = self::settings();
        $secret_map = array(
            's3_access_key_enc' => 's3_access_key',
            's3_secret_key_enc' => 's3_secret_key',
            'sftp_password_enc' => 'sftp_password',
            'sftp_public_key_enc' => 'sftp_public_key',
            'sftp_private_key_enc' => 'sftp_private_key',
            'sftp_key_passphrase_enc' => 'sftp_key_passphrase',
        );
        foreach ( $secret_map as $stored_key => $plain_key ) {
            $config[ $plain_key ] = self::decrypt_remote_secret( $saved[ $stored_key ] ?? '' );
        }
        return $config;
    }

    private static function remote_config_snapshot( $config ) {
        $keys = array(
            'remote_provider',
            's3_endpoint', 's3_region', 's3_bucket', 's3_prefix', 's3_path_style',
            'sftp_host', 'sftp_port', 'sftp_username', 'sftp_remote_dir', 'sftp_fingerprint', 'sftp_auth_method',
        );
        $snapshot = array();
        foreach ( $keys as $key ) {
            if ( array_key_exists( $key, $config ) ) {
                $snapshot[ $key ] = $config[ $key ];
            }
        }
        return wp_json_encode( $snapshot, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
    }

    public static function save_settings( $settings ) {
        $existing = self::raw_settings();
        $provider_input = $settings['remote_provider'] ?? ( $existing['remote_provider'] ?? 's3' );
        $auth_method_input = $settings['sftp_auth_method'] ?? ( $existing['sftp_auth_method'] ?? 'password' );
        $clean = array_merge( $existing, array(
            'auto_enabled' => empty( $settings['auto_enabled'] ) ? 0 : 1,
            'retention' => max( 1, min( 60, absint( $settings['retention'] ?? 7 ) ) ),
            'remote_enabled' => empty( $settings['remote_enabled'] ) ? 0 : 1,
            'remote_auto_upload' => empty( $settings['remote_auto_upload'] ) ? 0 : 1,
            'remote_provider' => in_array( $provider_input, array( 's3', 'sftp' ), true ) ? sanitize_key( $provider_input ) : 's3',
            's3_endpoint' => substr( esc_url_raw( trim( (string) ( $settings['s3_endpoint'] ?? ( $existing['s3_endpoint'] ?? '' ) ) ) ), 0, 512 ),
            's3_region' => substr( sanitize_text_field( $settings['s3_region'] ?? ( $existing['s3_region'] ?? 'us-east-1' ) ), 0, 64 ),
            's3_bucket' => substr( sanitize_text_field( $settings['s3_bucket'] ?? ( $existing['s3_bucket'] ?? '' ) ), 0, 63 ),
            's3_prefix' => substr( trim( sanitize_text_field( $settings['s3_prefix'] ?? ( $existing['s3_prefix'] ?? 'wbsj-acc' ) ), '/' ), 0, 200 ),
            's3_path_style' => empty( $settings['s3_path_style'] ) ? 0 : 1,
            'sftp_host' => substr( sanitize_text_field( $settings['sftp_host'] ?? ( $existing['sftp_host'] ?? '' ) ), 0, 253 ),
            'sftp_port' => max( 1, min( 65535, absint( $settings['sftp_port'] ?? ( $existing['sftp_port'] ?? 22 ) ) ) ),
            'sftp_username' => substr( sanitize_text_field( $settings['sftp_username'] ?? ( $existing['sftp_username'] ?? '' ) ), 0, 128 ),
            'sftp_remote_dir' => substr( sanitize_text_field( $settings['sftp_remote_dir'] ?? ( $existing['sftp_remote_dir'] ?? '/backups/wbsj-acc' ) ), 0, 400 ),
            'sftp_fingerprint' => substr( sanitize_text_field( $settings['sftp_fingerprint'] ?? ( $existing['sftp_fingerprint'] ?? '' ) ), 0, 128 ),
            'sftp_auth_method' => in_array( $auth_method_input, array( 'password', 'key' ), true ) ? sanitize_key( $auth_method_input ) : 'password',
        ) );

        $secret_inputs = array(
            's3_access_key' => 's3_access_key_enc',
            's3_secret_key' => 's3_secret_key_enc',
            'sftp_password' => 'sftp_password_enc',
            'sftp_public_key' => 'sftp_public_key_enc',
            'sftp_private_key' => 'sftp_private_key_enc',
            'sftp_key_passphrase' => 'sftp_key_passphrase_enc',
        );
        foreach ( $secret_inputs as $input_key => $stored_key ) {
            $clear_s3 = ! empty( $settings['clear_s3_credentials'] ) && 0 === strpos( $input_key, 's3_' );
            $clear_sftp = ! empty( $settings['clear_sftp_credentials'] ) && 0 === strpos( $input_key, 'sftp_' );
            if ( ! empty( $settings[ 'clear_' . $input_key ] ) || $clear_s3 || $clear_sftp ) {
                $clean[ $stored_key ] = '';
                continue;
            }
            $value = isset( $settings[ $input_key ] ) ? (string) $settings[ $input_key ] : '';
            $secret_limits = array(
                's3_access_key' => 256,
                's3_secret_key' => 512,
                'sftp_password' => 1024,
                'sftp_public_key' => 8192,
                'sftp_private_key' => 65536,
                'sftp_key_passphrase' => 1024,
            );
            if ( strlen( $value ) > $secret_limits[ $input_key ] ) {
                return new WP_Error( 'remote_secret_too_large', 'یکی از اطلاعات محرمانه اتصال خارجی بیش از حد مجاز طولانی است.' );
            }
            if ( '' !== $value ) {
                $value = in_array( $input_key, array( 'sftp_public_key', 'sftp_private_key' ), true ) ? trim( $value ) : $value;
                $encrypted = self::encrypt_remote_secret( $value );
                if ( is_wp_error( $encrypted ) ) {
                    return $encrypted;
                }
                $clean[ $stored_key ] = $encrypted;
            }
        }

        if ( ! empty( $clean['remote_auto_upload'] ) && empty( $clean['remote_enabled'] ) ) {
            $clean['remote_auto_upload'] = 0;
        }
        update_option( 'wbsj_acc_backup_settings', $clean, false );
        self::ensure_schedule();
        return self::settings();
    }

    public static function test_remote_connection() {
        $config = self::remote_config();
        if ( empty( $config['remote_enabled'] ) ) {
            return new WP_Error( 'remote_storage_disabled', 'ابتدا ذخیره‌سازی خارجی را فعال و تنظیمات را ذخیره کنید.' );
        }
        return WBSJ_ACC_Remote_Storage::test_connection( $config );
    }

    private static function get_backup_row( $log_id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'backup_logs' ) . ' WHERE id=%d AND status=%s',
            absint( $log_id ),
            'complete'
        ) );
    }

    private static function remote_config_for_row( $row ) {
        $current_config = self::remote_config();
        $config = $current_config;
        $snapshot = ! empty( $row->remote_config ) ? json_decode( $row->remote_config, true ) : array();
        if ( is_array( $snapshot ) ) {
            $config = array_merge( $config, $snapshot );
        }
        if ( ! empty( $row->remote_provider ) ) {
            $config['remote_provider'] = $row->remote_provider;
        }
        // A server key rotation requires an explicit new fingerprint from the current admin settings.
        if ( 'sftp' === $config['remote_provider'] && ! empty( $current_config['sftp_fingerprint'] ) ) {
            $config['sftp_fingerprint'] = $current_config['sftp_fingerprint'];
        }
        return $config;
    }

    public static function upload_backup_to_remote( $log_id ) {
        global $wpdb;
        $resolved = self::resolve_backup( $log_id );
        if ( is_wp_error( $resolved ) ) {
            return $resolved;
        }
        $config = self::remote_config();
        if ( empty( $config['remote_enabled'] ) ) {
            return new WP_Error( 'remote_storage_disabled', 'ذخیره‌سازی خارجی فعال نیست.' );
        }
        $key = WBSJ_ACC_Remote_Storage::key_for_filename( $config, $resolved['row']->filename );
        $new_snapshot = self::remote_config_snapshot( $config );
        $existing_row = $resolved['row'];
        if ( ! empty( $existing_row->remote_key ) && in_array( $existing_row->remote_status, array( 'uploaded', 'failed' ), true ) ) {
            $old_snapshot = (string) ( $existing_row->remote_config ?? '' );
            if ( $existing_row->remote_provider !== $config['remote_provider'] || $existing_row->remote_key !== $key || $old_snapshot !== $new_snapshot ) {
                return new WP_Error( 'remote_previous_object_cleanup_required', 'مقصد فضای خارجی این نسخه با تنظیمات قبلی متفاوت است؛ ابتدا با گزینه «حذف خارجی» نسخه قبلی را پاک کنید و سپس دوباره ارسال کنید.' );
            }
        }
        $uploaded = WBSJ_ACC_Remote_Storage::upload_file( $resolved['path'], $key, $config );
        if ( is_wp_error( $uploaded ) ) {
            $wpdb->update( WBSJ_ACC_Database::table( 'backup_logs' ), array(
                'remote_provider' => $config['remote_provider'],
                'remote_status' => 'failed',
                'remote_key' => $key,
                'remote_config' => $new_snapshot,
                'remote_message' => sanitize_text_field( $uploaded->get_error_message() ),
            ), array( 'id' => absint( $log_id ) ) );
            WBSJ_ACC_Services::log( 'backup_remote_upload_failed', 'backup', absint( $log_id ), 'ارسال نسخه پشتیبان به فضای خارجی ناموفق بود؛ نسخه محلی حفظ شد.' );
            return $uploaded;
        }
        $wpdb->update( WBSJ_ACC_Database::table( 'backup_logs' ), array(
            'remote_provider' => $config['remote_provider'],
            'remote_status' => 'uploaded',
            'remote_key' => $key,
            'remote_config' => $new_snapshot,
            'remote_message' => 'ارسال به فضای ذخیره‌سازی خارجی موفق بود.',
        ), array( 'id' => absint( $log_id ) ) );
        WBSJ_ACC_Services::log( 'backup_remote_uploaded', 'backup', absint( $log_id ), 'ارسال نسخه پشتیبان به فضای خارجی موفق بود.' );
        return array( 'provider' => $config['remote_provider'], 'key' => $key );
    }

    private static function download_remote_to_temp( $row ) {
        if ( empty( $row->remote_key ) || 'uploaded' !== $row->remote_status || empty( $row->remote_provider ) ) {
            return new WP_Error( 'remote_backup_missing', 'برای این نسخه پشتیبان فایل خارجی ثبت‌شده‌ای وجود ندارد.' );
        }
        $config = self::remote_config_for_row( $row );
        $temp = tempnam( sys_get_temp_dir(), 'wbsjacc-remote-' );
        if ( ! $temp ) {
            return new WP_Error( 'remote_download_temp_failed', 'فایل موقت دریافت نسخه خارجی ایجاد نشد.' );
        }
        $downloaded = WBSJ_ACC_Remote_Storage::download_file( $row->remote_key, $temp, $config );
        if ( is_wp_error( $downloaded ) ) {
            @unlink( $temp );
            return $downloaded;
        }
        if ( ! empty( $row->file_size ) && (int) filesize( $temp ) !== (int) $row->file_size ) {
            @unlink( $temp );
            return new WP_Error( 'remote_backup_size_mismatch', 'اندازه فایل خارجی با اندازه نسخه ثبت‌شده مطابقت ندارد.' );
        }
        if ( ! empty( $row->sha256 ) && ! hash_equals( (string) $row->sha256, hash_file( 'sha256', $temp ) ) ) {
            @unlink( $temp );
            return new WP_Error( 'remote_backup_digest_mismatch', 'چکیده فایل خارجی با نسخه ثبت‌شده مطابقت ندارد؛ فایل ممکن است ناقص یا دستکاری شده باشد.' );
        }
        @chmod( $temp, 0600 );
        return $temp;
    }

    public static function delete_remote_backup( $log_id ) {
        global $wpdb;
        $row = self::get_backup_row( $log_id );
        if ( ! $row || empty( $row->remote_key ) || ! in_array( $row->remote_status, array( 'uploaded', 'failed' ), true ) ) {
            return new WP_Error( 'remote_backup_missing', 'نسخه خارجی قابل حذفی برای این رکورد وجود ندارد.' );
        }
        $config = self::remote_config_for_row( $row );
        $deleted = WBSJ_ACC_Remote_Storage::delete_file( $row->remote_key, $config );
        if ( is_wp_error( $deleted ) ) {
            $wpdb->update( WBSJ_ACC_Database::table( 'backup_logs' ), array(
                'remote_status' => 'failed',
                'remote_message' => sanitize_text_field( $deleted->get_error_message() ),
            ), array( 'id' => absint( $log_id ) ) );
            WBSJ_ACC_Services::log( 'backup_remote_delete_failed', 'backup', absint( $log_id ), 'حذف نسخه پشتیبان خارجی ناموفق بود.' );
            return $deleted;
        }
        $wpdb->update( WBSJ_ACC_Database::table( 'backup_logs' ), array(
            'remote_status' => 'deleted',
            'remote_message' => 'فایل خارجی حذف شد.',
        ), array( 'id' => absint( $log_id ) ) );
        WBSJ_ACC_Services::log( 'backup_remote_deleted', 'backup', absint( $log_id ), 'نسخه پشتیبان خارجی حذف شد.' );
        return true;
    }

    public static function verify_remote_backup( $log_id ) {
        $row = self::get_backup_row( $log_id );
        if ( ! $row ) {
            return new WP_Error( 'backup_not_found', 'رکورد نسخه پشتیبان پیدا نشد.' );
        }
        $download = self::download_remote_to_temp( $row );
        if ( is_wp_error( $download ) ) {
            return $download;
        }
        $plain = self::decrypt_to_temp( $download );
        @unlink( $download );
        if ( is_wp_error( $plain ) ) {
            return $plain;
        }
        $result = self::validate_archive( $plain );
        @unlink( $plain );
        if ( ! is_wp_error( $result ) ) {
            WBSJ_ACC_Services::log( 'backup_remote_verified', 'backup', absint( $log_id ), 'سلامت نسخه خارجی با موفقیت تأیید شد.' );
        }
        return $result;
    }

    public static function restore_remote_backup( $log_id, $user_id ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'restore_forbidden', 'بازیابی نسخه پشتیبان فقط توسط مدیرکل وردپرس مجاز است.' );
        }
        $row = self::get_backup_row( $log_id );
        if ( ! $row ) {
            return new WP_Error( 'backup_not_found', 'رکورد نسخه پشتیبان پیدا نشد.' );
        }
        $download = self::download_remote_to_temp( $row );
        if ( is_wp_error( $download ) ) {
            return $download;
        }
        $result = self::restore_archive_path( $row, $download, $user_id, 'remote' );
        @unlink( $download );
        return $result;
    }

    public static function scheduled_backup() {
        $settings = self::settings();
        if ( empty( $settings['auto_enabled'] ) ) {
            return;
        }
        $result = self::create_backup( 'automatic', 0 );
        if ( ! is_wp_error( $result ) ) {
            self::prune( absint( $settings['retention'] ) );
        } else {
            self::log( '', 'automatic', 'failed', $result->get_error_message() );
        }
    }

    private static function table_names() {
        global $wpdb;
        $prefix = $wpdb->prefix . 'wbsj_acc_';
        $found = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $prefix ) . '%' ) );
        $tables = array();
        foreach ( (array) $found as $table ) {
            $table = (string) $table;
            if ( 0 === strpos( $table, $prefix ) && preg_match( '/^[A-Za-z0-9_]+$/', $table ) ) {
                $tables[] = $table;
            }
        }
        sort( $tables, SORT_STRING );
        return $tables;
    }

    private static function is_public_path( $path ) {
        $real = realpath( $path );
        if ( ! $real ) {
            return false;
        }
        $roots = array( realpath( ABSPATH ) );
        if ( ! empty( $_SERVER['DOCUMENT_ROOT'] ) ) {
            $roots[] = realpath( wp_normalize_path( $_SERVER['DOCUMENT_ROOT'] ) );
        }
        foreach ( $roots as $root ) {
            if ( $root && 0 === strpos( trailingslashit( wp_normalize_path( $real ) ), trailingslashit( wp_normalize_path( $root ) ) ) ) {
                return true;
            }
        }
        return false;
    }

    private static function private_dir() {
        if ( defined( 'WBSJ_ACC_BACKUP_DIR' ) && WBSJ_ACC_BACKUP_DIR ) {
            $path = untrailingslashit( WBSJ_ACC_BACKUP_DIR );
            if ( ! is_dir( $path ) ) {
                wp_mkdir_p( $path );
            }
            if ( is_dir( $path ) && self::is_public_path( $path ) ) {
                return new WP_Error( 'backup_dir_public', 'مسیر WBSJ_ACC_BACKUP_DIR نباید داخل ریشه عمومی سایت یا document root باشد.' );
            }
            if ( is_dir( $path ) && is_writable( $path ) && ! is_link( $path ) ) {
                self::protect_directory( $path );
                return $path;
            }
            return new WP_Error( 'backup_dir_unavailable', 'مسیر WBSJ_ACC_BACKUP_DIR وجود ندارد یا قابل نوشتن نیست.' );
        }

        $suffix = substr( hash( 'sha256', home_url() . wp_salt( 'auth' ) ), 0, 10 );
        $candidate = untrailingslashit( dirname( ABSPATH ) ) . '/wbsj-acc-private-' . $suffix;
        if ( ! is_dir( $candidate ) ) {
            wp_mkdir_p( $candidate );
        }
        $real = realpath( $candidate );
        if ( $real && ! self::is_public_path( $real ) && is_writable( $real ) && ! is_link( $candidate ) ) {
            self::protect_directory( $real );
            return $real;
        }

        // Never place accounting archives in a public uploads directory.
        return new WP_Error( 'backup_dir_unavailable', 'مسیر امن پشتیبان‌گیری قابل ایجاد نیست. دسترسی نوشتن مسیر خارج از ریشه سایت را فراهم کنید یا WBSJ_ACC_BACKUP_DIR را در wp-config.php تعریف کنید.' );
    }

    private static function protect_directory( $path ) {
        if ( ! file_exists( $path . '/index.php' ) ) {
            file_put_contents( $path . '/index.php', "<?php\n// Silence is golden.\n" );
        }
        if ( ! file_exists( $path . '/.htaccess' ) ) {
            file_put_contents( $path . '/.htaccess', "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n" );
        }
        if ( ! file_exists( $path . '/web.config' ) ) {
            file_put_contents( $path . '/web.config', '<?xml version="1.0" encoding="UTF-8"?><configuration><system.webServer><authorization><deny users="*" /></authorization></system.webServer></configuration>' );
        }
        @chmod( $path, 0700 );
    }

    private static function derive_keys( $salt ) {
        $secret = wp_salt( 'auth' ) . '|' . wp_salt( 'secure_auth' ) . '|' . wp_salt( 'logged_in' ) . '|' . home_url();
        $derived = hash_pbkdf2( 'sha256', $secret, $salt, 150000, 64, true );
        return array( substr( $derived, 0, 32 ), substr( $derived, 32, 32 ) );
    }

    private static function write_all( $handle, $data ) {
        $length = strlen( $data );
        $written = 0;
        while ( $written < $length ) {
            $count = fwrite( $handle, substr( $data, $written ) );
            if ( false === $count || 0 === $count ) {
                return false;
            }
            $written += $count;
        }
        return true;
    }

    private static function read_exact( $handle, $length ) {
        $data = '';
        while ( strlen( $data ) < $length && ! feof( $handle ) ) {
            $part = fread( $handle, $length - strlen( $data ) );
            if ( false === $part || '' === $part ) {
                break;
            }
            $data .= $part;
        }
        return strlen( $data ) === $length ? $data : false;
    }

    private static function encrypt_file( $source, $destination ) {
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'hash_pbkdf2' ) ) {
            return new WP_Error( 'backup_crypto_unavailable', 'کتابخانه OpenSSL یا PBKDF2 روی سرور فعال نیست؛ فایل پشتیبان رمزگذاری نشد.' );
        }
        $in = fopen( $source, 'rb' );
        $out = fopen( $destination, 'wb' );
        if ( ! $in || ! $out ) {
            if ( $in ) { fclose( $in ); }
            if ( $out ) { fclose( $out ); }
            return new WP_Error( 'backup_file_open_failed', 'فایل موقت پشتیبان قابل خواندن یا نوشتن نیست.' );
        }
        $salt = random_bytes( 16 );
        $base_iv = random_bytes( 16 );
        list( $enc_key, $mac_key ) = self::derive_keys( $salt );
        $header = self::MAGIC . $salt . $base_iv;
        $mac = hash_init( 'sha256', HASH_HMAC, $mac_key );
        hash_update( $mac, $header );
        $ok = self::write_all( $out, $header );
        $index = 0;
        while ( $ok && ! feof( $in ) ) {
            $plain = fread( $in, self::CHUNK_SIZE );
            if ( false === $plain ) {
                $ok = false;
                break;
            }
            if ( '' === $plain ) {
                break;
            }
            $iv = substr( hash_hmac( 'sha256', pack( 'N', $index ), $base_iv, true ), 0, 16 );
            $cipher = openssl_encrypt( $plain, 'aes-256-cbc', $enc_key, OPENSSL_RAW_DATA, $iv );
            if ( false === $cipher ) {
                $ok = false;
                break;
            }
            $frame = pack( 'N', strlen( $cipher ) ) . $cipher;
            $ok = self::write_all( $out, $frame );
            if ( $ok ) {
                hash_update( $mac, $frame );
            }
            $index++;
        }
        $terminator = pack( 'N', 0 );
        if ( $ok ) {
            $ok = self::write_all( $out, $terminator );
            hash_update( $mac, $terminator );
        }
        if ( $ok ) {
            $ok = self::write_all( $out, hash_final( $mac, true ) );
        }
        fclose( $in );
        fclose( $out );
        if ( ! $ok ) {
            @unlink( $destination );
            return new WP_Error( 'backup_encrypt_failed', 'رمزگذاری فایل پشتیبان کامل نشد.' );
        }
        @chmod( $destination, 0600 );
        return true;
    }

    private static function decrypt_file( $source, $destination ) {
        $in = fopen( $source, 'rb' );
        if ( ! $in ) {
            return new WP_Error( 'backup_open_failed', 'فایل پشتیبان قابل خواندن نیست.' );
        }
        $header = self::read_exact( $in, 40 );
        if ( false === $header || self::MAGIC !== substr( $header, 0, 8 ) ) {
            fclose( $in );
            return new WP_Error( 'backup_format_invalid', 'ساختار فایل پشتیبان معتبر نیست.' );
        }
        $salt = substr( $header, 8, 16 );
        $base_iv = substr( $header, 24, 16 );
        list( $enc_key, $mac_key ) = self::derive_keys( $salt );
        $mac = hash_init( 'sha256', HASH_HMAC, $mac_key );
        hash_update( $mac, $header );

        // First pass authenticates the entire ciphertext before any plaintext is produced.
        while ( true ) {
            $length_bytes = self::read_exact( $in, 4 );
            if ( false === $length_bytes ) {
                fclose( $in );
                return new WP_Error( 'backup_truncated', 'فایل پشتیبان ناقص است.' );
            }
            $length = unpack( 'Nlength', $length_bytes );
            $length = (int) $length['length'];
            hash_update( $mac, $length_bytes );
            if ( 0 === $length ) {
                break;
            }
            if ( $length > self::CHUNK_SIZE + 32 || 0 !== $length % 16 ) {
                fclose( $in );
                return new WP_Error( 'backup_frame_invalid', 'ساختار بخش رمزگذاری‌شده معتبر نیست.' );
            }
            $cipher = self::read_exact( $in, $length );
            if ( false === $cipher ) {
                fclose( $in );
                return new WP_Error( 'backup_truncated', 'فایل پشتیبان ناقص است.' );
            }
            hash_update( $mac, $cipher );
        }
        $provided_mac = self::read_exact( $in, 32 );
        $trailing = fread( $in, 1 );
        if ( false === $provided_mac || '' !== $trailing || ! feof( $in ) || ! hash_equals( hash_final( $mac, true ), $provided_mac ) ) {
            fclose( $in );
            return new WP_Error( 'backup_auth_failed', 'صحت رمزنگاری فایل پشتیبان تأیید نشد؛ فایل دستکاری شده یا کلید سایت تغییر کرده است.' );
        }
        fclose( $in );

        $in = fopen( $source, 'rb' );
        $out = fopen( $destination, 'wb' );
        if ( ! $in || ! $out ) {
            if ( $in ) { fclose( $in ); }
            if ( $out ) { fclose( $out ); }
            return new WP_Error( 'backup_temp_failed', 'فایل موقت بازیابی قابل ایجاد نیست.' );
        }
        self::read_exact( $in, 40 );
        $index = 0;
        $ok = true;
        while ( true ) {
            $length_bytes = self::read_exact( $in, 4 );
            if ( false === $length_bytes ) { $ok = false; break; }
            $length = (int) unpack( 'Nlength', $length_bytes )['length'];
            if ( 0 === $length ) { break; }
            $cipher = self::read_exact( $in, $length );
            if ( false === $cipher ) { $ok = false; break; }
            $iv = substr( hash_hmac( 'sha256', pack( 'N', $index ), $base_iv, true ), 0, 16 );
            $plain = openssl_decrypt( $cipher, 'aes-256-cbc', $enc_key, OPENSSL_RAW_DATA, $iv );
            if ( false === $plain || ! self::write_all( $out, $plain ) ) { $ok = false; break; }
            $index++;
        }
        fclose( $in );
        fclose( $out );
        if ( ! $ok ) {
            @unlink( $destination );
            return new WP_Error( 'backup_decrypt_failed', 'رمزگشایی فایل پشتیبان انجام نشد.' );
        }
        @chmod( $destination, 0600 );
        return true;
    }

    private static function log( $file, $type, $status, $message = '', $filename_override = '' ) {
        global $wpdb;
        $wpdb->insert(
            WBSJ_ACC_Database::table( 'backup_logs' ),
            array(
                'filename' => $filename_override ? sanitize_file_name( $filename_override ) : sanitize_file_name( basename( $file ) ),
                'backup_type' => sanitize_key( $type ),
                'status' => sanitize_key( $status ),
                'file_size' => is_file( $file ) ? (int) filesize( $file ) : 0,
                'sha256' => is_file( $file ) ? hash_file( 'sha256', $file ) : '',
                'message' => sanitize_text_field( $message ),
                'created_by' => get_current_user_id(),
                'created_at' => current_time( 'mysql' ),
            )
        );
        return (int) $wpdb->insert_id;
    }

    public static function create_backup( $type = 'manual', $user_id = 0 ) {
        global $wpdb;
        if ( ! WBSJ_ACC_Database::transactional_storage_ready() ) {
            return new WP_Error( 'backup_storage_not_ready', 'تا آماده‌شدن ذخیره‌سازی InnoDB، تهیه نسخه پشتیبان متوقف است.' );
        }
        if ( ! function_exists( 'gzopen' ) || ! function_exists( 'gzwrite' ) ) {
            return new WP_Error( 'backup_gzip_unavailable', 'قابلیت فشرده‌سازی GZip روی سرور فعال نیست.' );
        }
        $dir = self::private_dir();
        if ( is_wp_error( $dir ) ) {
            return $dir;
        }
        $tables = self::table_names();
        if ( empty( $tables ) || ! in_array( WBSJ_ACC_Database::table( 'backup_logs' ), $tables, true ) ) {
            return new WP_Error( 'backup_tables_missing', 'جدول‌های افزونه یا جدول سوابق پشتیبان‌گیری پیدا نشدند.' );
        }

        $temp = tempnam( sys_get_temp_dir(), 'wbsjacc-' );
        if ( ! $temp ) {
            return new WP_Error( 'backup_temp_failed', 'فایل موقت پشتیبان ایجاد نشد.' );
        }
        $snapshot_started = false;
        if ( false !== $wpdb->query( 'SET TRANSACTION ISOLATION LEVEL REPEATABLE READ' ) && false !== $wpdb->query( 'START TRANSACTION WITH CONSISTENT SNAPSHOT' ) ) {
            $snapshot_started = true;
        }
        if ( ! $snapshot_started ) {
            @unlink( $temp );
            return new WP_Error( 'backup_snapshot_failed', 'ایجاد تصویر سازگار از پایگاه داده ممکن نشد؛ هیچ فایل پشتیبانی تولید نشد.' );
        }
        $gz = gzopen( $temp, 'wb9' );
        if ( ! $gz ) {
            $wpdb->query( 'ROLLBACK' );
            @unlink( $temp );
            return new WP_Error( 'backup_compress_failed', 'فایل فشرده پشتیبان ایجاد نشد.' );
        }
        $manifest = array(
            'record' => 'manifest',
            'format' => self::FORMAT,
            'format_version' => 1,
            'plugin_version' => WBSJ_ACC_VERSION,
            'database_version' => get_option( 'wbsj_acc_db_version', '' ),
            'created_at' => current_time( 'mysql', true ),
            'table_count' => count( $tables ),
            'tables' => $tables,
            'options' => self::option_names(),
        );
        $ok = false !== gzwrite( $gz, wp_json_encode( $manifest, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n" );
        $row_count = 0;
        foreach ( $tables as $table ) {
            if ( ! $ok ) { break; }
            $columns = $wpdb->get_col( "SHOW COLUMNS FROM `$table`", 0 );
            if ( empty( $columns ) ) { $ok = false; break; }
            $meta = array( 'record' => 'table', 'name' => $table, 'columns' => array_values( $columns ) );
            $ok = false !== gzwrite( $gz, wp_json_encode( $meta, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ) . "\n" );
            $offset = 0;
            $batch_size = 300;
            while ( $ok ) {
                $rows = $wpdb->get_results( "SELECT * FROM `$table` ORDER BY 1 LIMIT " . absint( $batch_size ) . ' OFFSET ' . absint( $offset ), ARRAY_A );
                if ( null === $rows ) { $ok = false; break; }
                if ( empty( $rows ) ) { break; }
                foreach ( $rows as $row ) {
                    $line = wp_json_encode( array( 'record' => 'row', 'data' => $row ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
                    if ( false === $line || false === gzwrite( $gz, $line . "\n" ) ) { $ok = false; break; }
                    $row_count++;
                }
                $offset += count( $rows );
                if ( count( $rows ) < $batch_size ) { break; }
            }
        }
        if ( $ok ) {
            foreach ( self::option_names() as $option_name ) {
                $missing = '__WBSJ_ACC_OPTION_MISSING__';
                $option_value = get_option( $option_name, $missing );
                $option_record = array(
                    'record' => 'option',
                    'name' => $option_name,
                    'exists' => $missing !== $option_value,
                    'value' => $missing !== $option_value ? $option_value : null,
                );
                $line = wp_json_encode( $option_record, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
                if ( false === $line || false === gzwrite( $gz, $line . "\n" ) ) {
                    $ok = false;
                    break;
                }
            }
        }
        gzclose( $gz );
        if ( $ok ) {
            $ok = false !== $wpdb->query( 'COMMIT' );
        } else {
            $wpdb->query( 'ROLLBACK' );
        }
        if ( ! $ok ) {
            $wpdb->query( 'ROLLBACK' );
            @unlink( $temp );
            return new WP_Error( 'backup_export_failed', 'خواندن کامل یکی از جدول‌های افزونه ناموفق بود؛ نسخه پشتیبان ساخته نشد.' );
        }

        $filename = 'wbsj-acc-' . gmdate( 'Ymd-His' ) . '-' . wp_generate_password( 8, false, false ) . '.wbac';
        $destination = trailingslashit( $dir ) . $filename;
        $encrypted = self::encrypt_file( $temp, $destination );
        @unlink( $temp );
        if ( is_wp_error( $encrypted ) ) {
            return $encrypted;
        }
        $old_user = get_current_user_id();
        if ( $user_id ) {
            wp_set_current_user( absint( $user_id ) );
        }
        $log_id = self::log( $destination, $type, 'complete', 'tables=' . count( $tables ) . '; rows=' . $row_count );
        if ( $user_id ) {
            wp_set_current_user( $old_user );
        }
        if ( ! $log_id ) {
            @unlink( $destination );
            return new WP_Error( 'backup_log_failed', 'فایل ساخته شد اما ثبت سابقه آن ناموفق بود؛ فایل حذف شد.' );
        }
        WBSJ_ACC_Services::log( 'backup_created', 'backup', $log_id, 'نوع نسخه پشتیبان: ' . sanitize_key( $type ) . '؛ تعداد جدول‌ها: ' . count( $tables ) . '؛ تعداد ردیف‌ها: ' . $row_count );
        $remote_status = 'none';
        $remote_error = '';
        $backup_settings = self::settings();
        if ( ! empty( $backup_settings['remote_enabled'] ) && ! empty( $backup_settings['remote_auto_upload'] ) ) {
            $remote_result = self::upload_backup_to_remote( $log_id );
            if ( is_wp_error( $remote_result ) ) {
                $remote_status = 'failed';
                $remote_error = $remote_result->get_error_message();
            } else {
                $remote_status = 'uploaded';
            }
        }
        return array(
            'id' => $log_id,
            'filename' => $filename,
            'tables' => count( $tables ),
            'rows' => $row_count,
            'size' => filesize( $destination ),
            'remote_status' => $remote_status,
            'remote_error' => $remote_error,
        );
    }

    private static function resolve_backup( $log_id ) {
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'backup_logs' ) . ' WHERE id=%d AND status=%s', absint( $log_id ), 'complete' ) );
        if ( ! $row || ! preg_match( '/^wbsj-acc-[A-Za-z0-9._-]+\.wbac$/', $row->filename ) ) {
            return new WP_Error( 'backup_not_found', 'نسخه پشتیبان موردنظر پیدا نشد.' );
        }
        $dir = self::private_dir();
        if ( is_wp_error( $dir ) ) { return $dir; }
        $path = trailingslashit( $dir ) . basename( $row->filename );
        if ( ! is_file( $path ) || ! is_readable( $path ) ) {
            return new WP_Error( 'backup_file_missing', 'فایل نسخه پشتیبان روی سرور پیدا نشد.' );
        }
        if ( ! empty( $row->sha256 ) && ! hash_equals( (string) $row->sha256, hash_file( 'sha256', $path ) ) ) {
            return new WP_Error( 'backup_digest_mismatch', 'چکیده فایل با سابقه ثبت‌شده مطابقت ندارد؛ فایل تغییر کرده است.' );
        }
        return array( 'row' => $row, 'path' => $path );
    }

    public static function download_backup( $log_id ) {
        $resolved = self::resolve_backup( $log_id );
        if ( is_wp_error( $resolved ) ) { return $resolved; }
        nocache_headers();
        header( 'Content-Type: application/octet-stream' );
        header( 'Content-Disposition: attachment; filename="' . basename( $resolved['row']->filename ) . '"' );
        header( 'Content-Length: ' . filesize( $resolved['path'] ) );
        header( 'X-Content-Type-Options: nosniff' );
        readfile( $resolved['path'] );
        exit;
    }

    private static function decrypt_to_temp( $path ) {
        $temp = tempnam( sys_get_temp_dir(), 'wbsjacc-restore-' );
        if ( ! $temp ) { return new WP_Error( 'restore_temp_failed', 'فایل موقت بازیابی ایجاد نشد.' ); }
        $result = self::decrypt_file( $path, $temp );
        if ( is_wp_error( $result ) ) {
            @unlink( $temp );
            return $result;
        }
        return $temp;
    }

    private static function validate_archive( $gzip_path ) {
        $gz = gzopen( $gzip_path, 'rb' );
        if ( ! $gz ) { return new WP_Error( 'backup_gzip_invalid', 'ساختار فایل فشرده معتبر نیست.' ); }
        $line = gzgets( $gz );
        $manifest = $line ? json_decode( $line, true ) : null;
        if ( ! is_array( $manifest ) || 'manifest' !== ( $manifest['record'] ?? '' ) || self::FORMAT !== ( $manifest['format'] ?? '' ) || 1 !== (int) ( $manifest['format_version'] ?? 0 ) ) {
            gzclose( $gz );
            return new WP_Error( 'backup_manifest_invalid', 'سربرگ نسخه پشتیبان معتبر نیست.' );
        }
        $current_tables = self::table_names();
        $backup_tables = isset( $manifest['tables'] ) && is_array( $manifest['tables'] ) ? $manifest['tables'] : array();
        sort( $backup_tables, SORT_STRING );
        if ( $current_tables !== $backup_tables ) {
            gzclose( $gz );
            return new WP_Error( 'backup_schema_mismatch', 'ساختار جدول‌های نسخه پشتیبان با نسخه فعلی افزونه یکسان نیست؛ ابتدا نسخه سازگار افزونه را نصب کنید.' );
        }
        global $wpdb;
        $expected_columns = array();
        foreach ( $current_tables as $table ) {
            $expected_columns[ $table ] = $wpdb->get_col( "SHOW COLUMNS FROM `$table`", 0 );
        }
        $active_table = '';
        $archive_columns = array();
        $seen_tables = array();
        $rows = 0;
        $seen_options = array();
        while ( ! gzeof( $gz ) ) {
            $line = gzgets( $gz );
            if ( false === $line ) { break; }
            $record = json_decode( $line, true );
            if ( ! is_array( $record ) || empty( $record['record'] ) ) {
                gzclose( $gz );
                return new WP_Error( 'backup_record_invalid', 'یکی از رکوردهای نسخه پشتیبان قابل خواندن نیست.' );
            }
            if ( 'table' === $record['record'] ) {
                $active_table = (string) ( $record['name'] ?? '' );
                $columns_in_archive = array_values( (array) ( $record['columns'] ?? array() ) );
                $manifest_version = (string) ( $manifest['plugin_version'] ?? '' );
                $legacy_backup_log_columns = array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'message', 'created_by', 'created_at' );
                $legacy_24_backup_log_columns = array( 'id', 'filename', 'backup_type', 'status', 'file_size', 'sha256', 'remote_provider', 'remote_status', 'remote_key', 'remote_config', 'remote_message', 'message', 'created_by', 'created_at' );
                $legacy_23_25_accounting_period_columns = array( 'id', 'name', 'start_date', 'end_date', 'status', 'closed_by', 'closed_at', 'created_by', 'created_at' );
                $legacy_24_statement_columns = array( 'id', 'treasury_account_id', 'statement_date', 'direction', 'amount', 'reference', 'description', 'fingerprint', 'matched_transaction_id', 'match_method', 'match_confidence', 'matched_at', 'status', 'created_by', 'created_at' );
                $legacy_24_import_batch_columns = array( 'id', 'file_name', 'warehouse_id', 'duplicate_policy', 'stock_mode', 'total_rows', 'created_rows', 'updated_rows', 'skipped_rows', 'error_rows', 'details', 'created_by', 'created_at' );
                $legacy_23_backup_log = '2.3.0' === $manifest_version
                    && WBSJ_ACC_Database::table( 'backup_logs' ) === $active_table
                    && $legacy_backup_log_columns === $columns_in_archive;
                $legacy_23_24_statement_schema = in_array( $manifest_version, array( '2.3.0', '2.4.0' ), true ) && (
                    ( WBSJ_ACC_Database::table( 'bank_statement_lines' ) === $active_table && $legacy_24_statement_columns === $columns_in_archive )
                    || ( WBSJ_ACC_Database::table( 'import_batches' ) === $active_table && $legacy_24_import_batch_columns === $columns_in_archive )
                );
                $legacy_24_backup_log = '2.4.0' === $manifest_version
                    && WBSJ_ACC_Database::table( 'backup_logs' ) === $active_table
                    && $legacy_24_backup_log_columns === $columns_in_archive;
                $legacy_23_25_accounting_periods = in_array( $manifest_version, array( '2.3.0', '2.4.0', '2.5.0' ), true )
                    && WBSJ_ACC_Database::table( 'accounting_periods' ) === $active_table
                    && $legacy_23_25_accounting_period_columns === $columns_in_archive;
                if ( ! in_array( $active_table, $current_tables, true ) || isset( $seen_tables[ $active_table ] ) || ( $columns_in_archive !== array_values( $expected_columns[ $active_table ] ) && ! $legacy_23_backup_log && ! $legacy_23_24_statement_schema && ! $legacy_24_backup_log && ! $legacy_23_25_accounting_periods ) ) {
                    gzclose( $gz );
                    return new WP_Error( 'backup_table_invalid', 'نام یا ستون‌های یکی از جدول‌های پشتیبان با ساختار پایگاه داده فعلی تطابق ندارد.' );
                }
                $archive_columns[ $active_table ] = $columns_in_archive;
                $seen_tables[ $active_table ] = true;
            } elseif ( 'row' === $record['record'] ) {
                if ( ! $active_table || ! isset( $record['data'] ) || ! is_array( $record['data'] ) ) {
                    gzclose( $gz );
                    return new WP_Error( 'backup_row_invalid', 'رکورد داده خارج از ساختار جدول قرار گرفته است.' );
                }
                $keys = array_keys( $record['data'] );
                if ( array_diff( $keys, $archive_columns[ $active_table ] ) || array_diff( $archive_columns[ $active_table ], $keys ) ) {
                    gzclose( $gz );
                    return new WP_Error( 'backup_row_columns_invalid', 'ستون‌های یک ردیف با ساختار جدول مطابقت ندارد.' );
                }
                $rows++;
            } elseif ( 'option' === $record['record'] ) {
                $option_name = (string) ( $record['name'] ?? '' );
                if ( ! in_array( $option_name, self::option_names(), true ) || isset( $seen_options[ $option_name ] ) || ! array_key_exists( 'exists', $record ) ) {
                    gzclose( $gz );
                    return new WP_Error( 'backup_option_invalid', 'نام یا ساختار یکی از تنظیمات داخل نسخه پشتیبان معتبر نیست.' );
                }
                $seen_options[ $option_name ] = true;
            } else {
                gzclose( $gz );
                return new WP_Error( 'backup_record_type_invalid', 'نوع رکورد در فایل پشتیبان ناشناخته است.' );
            }
        }
        $gzip_error = function_exists( 'gzerror' ) ? gzerror( $gz ) : 'No error';
        gzclose( $gz );
        if ( 'No error' !== $gzip_error ) {
            return new WP_Error( 'backup_gzip_corrupt', 'ساختار فشرده فایل پشتیبان سالم نیست.' );
        }
        if ( count( $seen_tables ) !== count( $current_tables ) || (int) ( $manifest['table_count'] ?? 0 ) !== count( $current_tables ) ) {
            return new WP_Error( 'backup_incomplete', 'نسخه پشتیبان شامل همه جدول‌های فعلی نیست.' );
        }
        if ( count( $seen_options ) !== count( self::option_names() ) || array_diff( self::option_names(), array_keys( $seen_options ) ) ) {
            return new WP_Error( 'backup_options_incomplete', 'نسخه پشتیبان شامل همه تنظیمات ضروری افزونه نیست.' );
        }
        return array( 'manifest' => $manifest, 'rows' => $rows, 'tables' => count( $current_tables ) );
    }

    public static function verify_backup( $log_id ) {
        $resolved = self::resolve_backup( $log_id );
        if ( is_wp_error( $resolved ) ) { return $resolved; }
        $temp = self::decrypt_to_temp( $resolved['path'] );
        if ( is_wp_error( $temp ) ) { return $temp; }
        $result = self::validate_archive( $temp );
        @unlink( $temp );
        return $result;
    }

    public static function restore_backup( $log_id, $user_id ) {
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'restore_forbidden', 'بازیابی نسخه پشتیبان فقط توسط مدیرکل وردپرس مجاز است.' );
        }
        $resolved = self::resolve_backup( $log_id );
        if ( is_wp_error( $resolved ) ) {
            return $resolved;
        }
        return self::restore_archive_path( $resolved['row'], $resolved['path'], $user_id, 'local' );
    }

    private static function restore_archive_path( $source_row, $source_path, $user_id, $source ) {
        global $wpdb;
        if ( ! current_user_can( 'manage_options' ) ) {
            return new WP_Error( 'restore_forbidden', 'بازیابی نسخه پشتیبان فقط توسط مدیرکل وردپرس مجاز است.' );
        }
        if ( ! WBSJ_ACC_Database::transactional_storage_ready() ) {
            return new WP_Error( 'restore_storage_not_ready', 'بازیابی تا آماده‌شدن جدول‌های InnoDB مجاز نیست.' );
        }
        $temp = self::decrypt_to_temp( $source_path );
        if ( is_wp_error( $temp ) ) {
            return $temp;
        }
        $validation = self::validate_archive( $temp );
        if ( is_wp_error( $validation ) ) {
            @unlink( $temp );
            return $validation;
        }

        // A complete safety snapshot is mandatory before any destructive restore.
        $safety = self::create_backup( 'pre-restore', $user_id );
        if ( is_wp_error( $safety ) ) {
            @unlink( $temp );
            return new WP_Error( 'restore_safety_backup_failed', 'بازیابی متوقف شد؛ تهیه نسخه پشتیبان ایمنی از اطلاعات فعلی ناموفق بود: ' . $safety->get_error_message() );
        }

        $gz = gzopen( $temp, 'rb' );
        if ( ! $gz ) {
            @unlink( $temp );
            return new WP_Error( 'restore_archive_open_failed', 'فایل پشتیبان پس از اعتبارسنجی دوباره باز نشد.' );
        }
        gzgets( $gz ); // Manifest.
        $begun = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $begun ) ) {
            gzclose( $gz );
            @unlink( $temp );
            return $begun;
        }
        $tables = self::table_names();
        $backup_log_table = WBSJ_ACC_Database::table( 'backup_logs' );
        $audit_log_table = WBSJ_ACC_Database::table( 'audit_logs' );
        foreach ( $tables as $table ) {
            // Backup and operational audit histories are append-only and must not be overwritten by restore.
            if ( $table === $backup_log_table || $table === $audit_log_table ) {
                continue;
            }
            if ( false === $wpdb->query( "DELETE FROM `$table`" ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                gzclose( $gz );
                @unlink( $temp );
                return new WP_Error( 'restore_clear_failed', 'پاک‌سازی تراکنشی جدول برای بازیابی ناموفق بود: ' . $table );
            }
        }
        $active_table = '';
        $inserted = 0;
        $restore_options = array();
        while ( ! gzeof( $gz ) ) {
            $line = gzgets( $gz );
            if ( false === $line ) {
                break;
            }
            $record = json_decode( $line, true );
            if ( 'table' === ( $record['record'] ?? '' ) ) {
                $active_table = $record['name'];
            } elseif ( 'row' === ( $record['record'] ?? '' ) ) {
                if ( $active_table === $backup_log_table || $active_table === $audit_log_table ) {
                    continue;
                }
                $inserted_result = $wpdb->insert( $active_table, $record['data'] );
                if ( false === $inserted_result ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    gzclose( $gz );
                    @unlink( $temp );
                    return new WP_Error( 'restore_insert_failed', 'درج داده در جدول ' . $active_table . ' ناموفق بود؛ همه تغییرات بازگردانده شد.' );
                }
                $inserted++;
            } elseif ( 'option' === ( $record['record'] ?? '' ) ) {
                $restore_options[ $record['name'] ] = $record;
            }
        }
        gzclose( $gz );
        @unlink( $temp );
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        foreach ( self::option_names() as $option_name ) {
            $option_record = $restore_options[ $option_name ];
            if ( ! empty( $option_record['exists'] ) ) {
                $restore_value = $option_record['value'];
                if ( 'wbsj_acc_backup_settings' === $option_name && version_compare( (string) ( $validation['manifest']['plugin_version'] ?? '0.0.0' ), '2.4.0', '<' ) ) {
                    $current_settings = self::raw_settings();
                    if ( ! is_array( $restore_value ) ) {
                        $restore_value = array();
                    }
                    foreach ( $current_settings as $setting_key => $setting_value ) {
                        if ( 0 === strpos( $setting_key, 'remote_' ) || 0 === strpos( $setting_key, 's3_' ) || 0 === strpos( $setting_key, 'sftp_' ) ) {
                            $restore_value[ $setting_key ] = $setting_value;
                        }
                    }
                }
                update_option( $option_name, $restore_value, false );
            } else {
                delete_option( $option_name );
            }
        }
        WBSJ_ACC_Database::refresh_role_capabilities();
        self::ensure_schedule();
        self::log( $source_path, 'restore', 'complete', 'source_backup_id=' . absint( $source_row->id ) . '; source=' . sanitize_key( $source ) . '; rows=' . $inserted . '; safety_backup_id=' . absint( $safety['id'] ), $source_row->filename );
        WBSJ_ACC_Services::log( 'backup_restored', 'backup', absint( $log_id ), 'بازیابی نسخه پشتیبان انجام شد؛ ردیف‌های بازیابی‌شده: ' . absint( $inserted ) );
        return array( 'rows' => $inserted, 'safety_backup' => $safety, 'source' => sanitize_key( $source ) );
    }

    public static function delete_backup( $log_id ) {
        global $wpdb;
        $resolved = self::resolve_backup( $log_id );
        if ( is_wp_error( $resolved ) ) {
            return $resolved;
        }
        if ( ! empty( $resolved['row']->remote_key ) && in_array( $resolved['row']->remote_status, array( 'uploaded', 'failed' ), true ) ) {
            $remote_deleted = self::delete_remote_backup( $log_id );
            if ( is_wp_error( $remote_deleted ) ) {
                return new WP_Error( 'backup_remote_delete_failed', 'نسخه خارجی حذف نشد؛ برای جلوگیری از باقی‌ماندن نسخه یتیم، فایل محلی نیز حذف نشد. ' . $remote_deleted->get_error_message() );
            }
        }
        if ( is_file( $resolved['path'] ) && ! unlink( $resolved['path'] ) ) {
            return new WP_Error( 'backup_delete_failed', 'حذف فایل نسخه پشتیبان محلی ناموفق بود.' );
        }
        $wpdb->update( WBSJ_ACC_Database::table( 'backup_logs' ), array( 'status' => 'deleted' ), array( 'id' => absint( $log_id ) ) );
        WBSJ_ACC_Services::log( 'backup_deleted', 'backup', absint( $log_id ), 'نسخه پشتیبان محلی و در صورت وجود نسخه خارجی حذف شد.' );
        return true;
    }

    public static function prune( $keep = 7 ) {
        global $wpdb;
        $keep = max( 1, min( 60, absint( $keep ) ) );
        $rows = $wpdb->get_results(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'backup_logs' ) . " WHERE status='complete' AND backup_type IN ('manual','automatic','pre-restore') ORDER BY id DESC"
        );
        if ( count( (array) $rows ) <= $keep ) {
            return 0;
        }
        $removed = 0;
        foreach ( array_slice( $rows, $keep ) as $row ) {
            if ( ! preg_match( '/^wbsj-acc-[A-Za-z0-9._-]+\.wbac$/', $row->filename ) ) {
                continue;
            }
            if ( ! empty( $row->remote_key ) && in_array( $row->remote_status, array( 'uploaded', 'failed' ), true ) ) {
                $remote_deleted = self::delete_remote_backup( $row->id );
                if ( is_wp_error( $remote_deleted ) ) {
                    continue;
                }
            }
            $dir = self::private_dir();
            if ( is_wp_error( $dir ) ) {
                break;
            }
            $path = trailingslashit( $dir ) . basename( $row->filename );
            if ( is_file( $path ) && ! unlink( $path ) ) {
                continue;
            }
            $wpdb->update( WBSJ_ACC_Database::table( 'backup_logs' ), array( 'status' => 'deleted' ), array( 'id' => absint( $row->id ) ) );
            $removed++;
        }
        return $removed;
    }

    public static function list_backups( $limit = 50 ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'backup_logs' ) . ' ORDER BY id DESC LIMIT %d',
            max( 1, min( 100, absint( $limit ) ) )
        ) );
    }
}
