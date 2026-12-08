<?php

defined( 'ABSPATH' ) || exit;

/**
 * Central activity log for WBSJ ACC.
 *
 * The existing audit_logs table is reused. No business tables are changed.
 * Discord delivery is fire-and-forget so a webhook outage cannot block an
 * invoice, stock, payment, or accounting transaction.
 */
final class WBSJ_ACC_Audit {
    const OPTION_KEY = 'wbsj_acc_audit_settings';
    const CLEANUP_HOOK = 'wbsj_acc_audit_cleanup';

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 100 );
        add_action( 'admin_post_wbsj_acc_audit_save_settings', array( __CLASS__, 'save_settings_action' ) );
        add_action( 'admin_post_wbsj_acc_audit_test_webhook', array( __CLASS__, 'test_webhook_action' ) );
        add_action( 'admin_post_wbsj_acc_audit_cleanup', array( __CLASS__, 'cleanup_action' ) );
        add_action( self::CLEANUP_HOOK, array( __CLASS__, 'cleanup' ) );

        if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
            wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::CLEANUP_HOOK );
        }
    }

    public static function deactivate() {
        if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
            wp_clear_scheduled_hook( self::CLEANUP_HOOK );
        } else {
            $timestamp = wp_next_scheduled( self::CLEANUP_HOOK );
            while ( $timestamp ) {
                wp_unschedule_event( $timestamp, self::CLEANUP_HOOK );
                $timestamp = wp_next_scheduled( self::CLEANUP_HOOK );
            }
        }
    }

    public static function defaults() {
        return array(
            'enabled' => 1,
            'mode' => 'database',
            'retention_days' => 90,
            'max_records' => 5000,
            'webhook_cipher' => '',
        );
    }

    public static function settings() {
        $stored = get_option( self::OPTION_KEY, array() );
        if ( ! is_array( $stored ) ) {
            $stored = array();
        }
        $settings = array_merge( self::defaults(), $stored );
        $settings['enabled'] = empty( $settings['enabled'] ) ? 0 : 1;
        $settings['mode'] = in_array( $settings['mode'], array( 'database', 'both', 'discord' ), true ) ? $settings['mode'] : 'database';
        $settings['retention_days'] = min( 3650, max( 1, absint( $settings['retention_days'] ) ) );
        $settings['max_records'] = min( 100000, max( 100, absint( $settings['max_records'] ) ) );
        $settings['webhook_cipher'] = is_string( $settings['webhook_cipher'] ) ? $settings['webhook_cipher'] : '';
        return $settings;
    }

    public static function record( $event, $type = '', $object_id = 0, $details = '' ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) ) {
            return false;
        }

        $event = sanitize_key( $event );
        if ( '' === $event ) {
            return false;
        }
        $type = sanitize_key( $type );
        $details = is_scalar( $details ) ? sanitize_textarea_field( (string) $details ) : '';
        if ( function_exists( 'mb_substr' ) ) {
            $details = mb_substr( $details, 0, 1500, 'UTF-8' );
        } else {
            $details = substr( $details, 0, 1500 );
        }

        $mode = $settings['mode'];
        $stored = false;
        if ( in_array( $mode, array( 'database', 'both' ), true ) ) {
            global $wpdb;
            $ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_scalar( $_SERVER['REMOTE_ADDR'] )
                ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
                : '';
            $inserted = $wpdb->insert(
                WBSJ_ACC_Database::table( 'audit_logs' ),
                array(
                    'user_id' => get_current_user_id(),
                    'event_key' => $event,
                    'object_type' => $type,
                    'object_id' => absint( $object_id ),
                    'details' => $details,
                    'ip_address' => $ip,
                    'created_at' => current_time( 'mysql' ),
                ),
                array( '%d', '%s', '%s', '%d', '%s', '%s', '%s' )
            );
            $stored = false !== $inserted;
        }

        if ( in_array( $mode, array( 'both', 'discord' ), true ) ) {
            self::send_event_async( $event, $type, absint( $object_id ), $details );
        }

        // Cleanup runs on a separate hourly cron so logging never performs
        // extra pruning queries during invoice or stock transactions.
        return $stored || 'discord' === $mode;
    }

    public static function cleanup() {
        global $wpdb;
        $settings = self::settings();
        $table = WBSJ_ACC_Database::table( 'audit_logs' );
        $cutoff_timestamp = current_time( 'timestamp' ) - ( absint( $settings['retention_days'] ) * DAY_IN_SECONDS );
        $cutoff = date_i18n( 'Y-m-d H:i:s', $cutoff_timestamp );
        $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE created_at < %s", $cutoff ) );

        $keep = absint( $settings['max_records'] );
        if ( $keep >= 100 ) {
            $offset = $keep - 1;
            $cutoff_id = (int) $wpdb->get_var( "SELECT id FROM $table ORDER BY id DESC LIMIT 1 OFFSET $offset" );
            if ( $cutoff_id > 0 ) {
                $wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE id < %d", $cutoff_id ) );
            }
        }
        return true;
    }

    public static function register_menu() {
        add_submenu_page(
            'wbsj-acc',
            'گزارش فعالیت و LOG',
            'گزارش فعالیت',
            'wbsj_acc_view_audit_logs',
            'wbsj-acc-logs',
            array( __CLASS__, 'render_page' )
        );
    }

    private static function can_view() {
        return current_user_can( 'wbsj_acc_view_audit_logs' ) || current_user_can( 'manage_options' );
    }

    private static function can_manage() {
        return current_user_can( 'wbsj_acc_manage_audit_logs' ) || current_user_can( 'manage_options' );
    }

    private static function redirect( $message, $type = 'success' ) {
        $url = add_query_arg(
            array(
                'page' => 'wbsj-acc-logs',
                'wbsj_notice' => rawurlencode( (string) $message ),
                'wbsj_type' => sanitize_key( $type ),
            ),
            admin_url( 'admin.php' )
        );
        wp_safe_redirect( $url );
        exit;
    }

    private static function crypto_key() {
        return hash( 'sha256', wp_salt( 'auth' ) . '|wbsj-acc-discord-audit-v1', true );
    }

    private static function encrypt_webhook( $plain ) {
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'random_bytes' ) ) {
            return new WP_Error( 'audit_crypto_unavailable', 'رمزنگاری امن روی سرور در دسترس نیست؛ وب‌هوک ذخیره نشد.' );
        }
        try {
            $iv = random_bytes( 12 );
            $tag = '';
            $cipher = openssl_encrypt( (string) $plain, 'aes-256-gcm', self::crypto_key(), OPENSSL_RAW_DATA, $iv, $tag, 'wbsj-acc-audit-v1', 16 );
            if ( false === $cipher ) {
                return new WP_Error( 'audit_encrypt_failed', 'رمزگذاری وب‌هوک انجام نشد.' );
            }
            return base64_encode( $iv . $tag . $cipher );
        } catch ( Exception $exception ) {
            return new WP_Error( 'audit_encrypt_failed', 'ساخت داده رمزنگاری‌شده وب‌هوک انجام نشد.' );
        }
    }

    private static function decrypt_webhook( $encoded ) {
        if ( ! function_exists( 'openssl_decrypt' ) || ! is_string( $encoded ) || '' === $encoded ) {
            return '';
        }
        $raw = base64_decode( $encoded, true );
        if ( false === $raw || strlen( $raw ) < 29 ) {
            return '';
        }
        $plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', self::crypto_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ), 'wbsj-acc-audit-v1' );
        return false === $plain ? '' : $plain;
    }

    private static function valid_webhook_url( $url ) {
        $url = trim( (string) $url );
        if ( '' === $url || strlen( $url ) > 500 ) {
            return false;
        }
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || 'https' !== strtolower( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return false;
        }
        $host = strtolower( $parts['host'] );
        if ( 'discord.com' !== $host && 'discordapp.com' !== $host ) {
            return false;
        }
        if ( isset( $parts['port'] ) && 443 !== (int) $parts['port'] ) {
            return false;
        }
        if ( ! empty( $parts['user'] ) || ! empty( $parts['pass'] ) || ! empty( $parts['query'] ) || ! empty( $parts['fragment'] ) ) {
            return false;
        }
        $path = isset( $parts['path'] ) ? $parts['path'] : '';
        return (bool) preg_match( '#^/api/webhooks/[0-9]{17,22}/[A-Za-z0-9._-]{20,}$#', $path );
    }

    private static function webhook_url() {
        $settings = self::settings();
        $url = self::decrypt_webhook( $settings['webhook_cipher'] );
        return self::valid_webhook_url( $url ) ? $url : '';
    }

    private static function event_label( $event ) {
        $labels = array(
            'contact_created' => 'ایجاد طرف‌حساب',
            'contact_updated' => 'ویرایش طرف‌حساب',
            'product_created' => 'ایجاد کالا',
            'product_updated' => 'ویرایش کالا',
            'product_archived' => 'بایگانی کالا',
            'product_category_created' => 'ایجاد دسته‌بندی کالا',
            'product_unit_saved' => 'ثبت واحد کالا',
            'product_barcode_added' => 'ثبت بارکد کالا',
            'product_attributes_updated' => 'ویرایش مشخصات کالا',
            'product_serial_registered' => 'ثبت سریال کالا',
            'product_serial_status_changed' => 'تغییر وضعیت سریال',
            'product_bundle_component_saved' => 'ویرایش اجزای کالای ترکیبی',
            'warehouse_created' => 'ایجاد انبار',
            'warehouse_updated' => 'ویرایش انبار',
            'invoice_draft_created' => 'ایجاد پیش‌نویس فاکتور',
            'invoice_draft_updated' => 'ویرایش پیش‌نویس فاکتور',
            'invoice_draft_deleted' => 'حذف پیش‌نویس فاکتور',
            'invoice_draft_deleted_telegram' => 'حذف پیش‌نویس از تلگرام',
            'product_archived_telegram' => 'بایگانی کالا از تلگرام',
            'invoice_issued' => 'قطعی‌سازی فاکتور',
            'payment_created' => 'ثبت دریافت / پرداخت',
            'expense_created' => 'ثبت هزینه',
            'stock_adjusted' => 'اصلاح موجودی انبار',
            'stock_document_posted' => 'ثبت سند انبار',
            'stock_reserved' => 'رزرو موجودی',
            'stock_reservation_released' => 'آزادسازی رزرو',
            'invoice_return_posted' => 'ثبت برگشت از فاکتور',
            'sales_return_refunded' => 'استرداد وجه مرجوعی',
            'project_created' => 'ایجاد پروژه',
            'project_entry_created' => 'ثبت رویداد پروژه',
            'project_settlement_posted' => 'تسویه پروژه',
            'manual_journal_posted' => 'ثبت سند حسابداری',
            'account_created' => 'ایجاد حساب',
            'treasury_account_created' => 'ایجاد حساب صندوق / بانک',
            'treasury_transaction' => 'ثبت گردش خزانه',
            'treasury_transfer' => 'انتقال بین حساب‌ها',
            'check_registered' => 'ثبت چک',
            'check_status_changed' => 'تغییر وضعیت چک',
            'accounting_period_created' => 'ایجاد دوره مالی',
            'accounting_period_closed' => 'بستن دوره مالی',
            'bank_statement_imported' => 'درون‌ریزی صورت‌حساب بانکی',
            'bank_statement_matched' => 'تطبیق ردیف بانکی',
            'bank_statement_unmatched' => 'لغو تطبیق بانکی',
            'bank_statement_corrected' => 'اصلاح ردیف بانکی',
            'bank_statement_auto_match_run' => 'اجرای تطبیق خودکار بانکی',
            'accounting_year_end_completed' => 'بستن سال مالی و انتقال مانده‌ها',
            'products_imported' => 'درون‌ریزی کالاها',
            'role_capabilities_updated' => 'تغییر مجوزهای نقش',
            'access_role_assigned' => 'تخصیص نقش کاربر',
            'settings_updated' => 'تغییر تنظیمات سیستم',
            'woocommerce_order_invoiced' => 'تبدیل سفارش ووکامرس به فاکتور',
            'woocommerce_product_synced' => 'همگام‌سازی کالای ووکامرس',
            'woocommerce_order_terminal_state' => 'تغییر وضعیت نهایی سفارش ووکامرس',
            'woocommerce_refund_synced' => 'همگام‌سازی استرداد ووکامرس',
            'woocommerce_order_sync_failed' => 'خطای همگام‌سازی سفارش ووکامرس',
            'woocommerce_refund_sync_failed' => 'خطای همگام‌سازی استرداد ووکامرس',
            'woocommerce_product_sync_failed' => 'خطای همگام‌سازی کالا با ووکامرس',
            'woocommerce_product_create_sync_failed' => 'خطای ایجاد کالای ووکامرس',
            'woocommerce_product_stock_sync_failed' => 'خطای همگام‌سازی موجودی ووکامرس',
            'woocommerce_rest_product_sync_failed' => 'خطای همگام‌سازی REST ووکامرس',
            'woocommerce_stock_push_failed' => 'خطای ارسال موجودی به ووکامرس',
            'audit_settings_updated' => 'تغییر تنظیمات گزارش فعالیت',
            'sms_settings_updated' => 'تغییر تنظیمات پیامک',
            'sms_connection_tested' => 'آزمایش اتصال ملی پیامک',
            'sms_test_sent' => 'ارسال پیامک آزمایشی',
            'sms_campaign_created' => 'ایجاد کمپین پیامکی',
            'sms_invoice_sent' => 'ارسال پیامک فاکتور',
            'sms_templates_updated' => 'ویرایش قالب‌های پیامک',
            'sms_invoice_links_revoked' => 'لغو لینک امن فاکتور',
            'sms_delivery_refreshed' => 'به‌روزرسانی وضعیت تحویل پیامک',
            'sms_queue_batch_processed' => 'پردازش دسته‌ای صف پیامک',
            'backup_created' => 'ایجاد نسخه پشتیبان',
            'backup_restored' => 'بازیابی نسخه پشتیبان',
            'backup_deleted' => 'حذف نسخه پشتیبان',
            'telegram_invoice_sent' => 'ارسال فاکتور تلگرام',
            'telegram_settings_updated' => 'تغییر تنظیمات تلگرام',
            'telegram_connection_tested' => 'آزمایش اتصال تلگرام',
            'telegram_webhook_set' => 'ثبت وب‌هوک تلگرام',
            'telegram_webhook_deleted' => 'حذف وب‌هوک تلگرام',
            'telegram_link_generated' => 'تولید کد اتصال تلگرام',
            'telegram_groups_updated' => 'تغییر تنظیمات گروه‌های تلگرام',
            'telegram_health_checked' => 'بررسی سلامت ربات تلگرام',
            'backup_settings_updated' => 'تغییر تنظیمات پشتیبان‌گیری',
            'backup_verified' => 'بررسی سلامت نسخه پشتیبان',
            'backup_remote_connection_tested' => 'آزمایش اتصال فضای پشتیبان خارجی',
            'backup_remote_uploaded' => 'ارسال نسخه پشتیبان به فضای خارجی',
            'backup_remote_upload_failed' => 'خطای ارسال نسخه پشتیبان خارجی',
            'backup_remote_delete_failed' => 'خطای حذف نسخه پشتیبان خارجی',
            'backup_remote_verified' => 'بررسی سلامت نسخه پشتیبان خارجی',
            'backup_remote_deleted' => 'حذف نسخه پشتیبان خارجی',
        );
        return isset( $labels[ $event ] ) ? $labels[ $event ] : ucwords( str_replace( '_', ' ', $event ) );
    }

    private static function object_label( $type ) {
        $labels = array(
            'invoice' => 'فاکتور',
            'product' => 'کالا',
            'warehouse' => 'انبار',
            'stock_document' => 'سند انبار',
            'reservation' => 'رزرو',
            'payment' => 'تراکنش',
            'expense' => 'هزینه',
            'customer' => 'مشتری',
            'customers' => 'مشتری',
            'supplier' => 'تأمین‌کننده',
            'suppliers' => 'تأمین‌کننده',
            'account' => 'حساب',
            'treasury_account' => 'حساب خزانه',
            'treasury_transaction' => 'گردش خزانه',
            'check' => 'چک',
            'journal_entry' => 'سند حسابداری',
            'accounting_period' => 'دوره مالی',
            'return' => 'مرجوعی',
            'project' => 'پروژه',
            'project_entry' => 'رویداد پروژه',
            'role' => 'نقش کاربری',
            'user' => 'کاربر',
            'import_batch' => 'بسته درون‌ریزی',
            'bank_statement_line' => 'ردیف بانکی',
            'product_category' => 'دسته‌بندی کالا',
            'sms_campaign' => 'کمپین پیامکی',
            'sms_log' => 'گزارش پیامک',
            'sms_settings' => 'تنظیمات پیامک',
            'sms_templates' => 'قالب پیامک',
            'sms_queue' => 'صف پیامک',
            'backup' => 'نسخه پشتیبان',
            'backup_settings' => 'تنظیمات پشتیبان‌گیری',
            'telegram' => 'تلگرام',
            'settings' => 'تنظیمات',
            'wc_order' => 'سفارش ووکامرس',
            'wc_product' => 'کالای ووکامرس',
            'wc_refund' => 'استرداد ووکامرس',
            'project_settlement' => 'تسویه پروژه',
            'sms_campaign' => 'کمپین پیامکی',
            'sms_log' => 'گزارش پیامک',
            'sms_settings' => 'تنظیمات پیامک',
            'sms_templates' => 'قالب پیامک',
            'sms_queue' => 'صف پیامک',
            'backup' => 'نسخه پشتیبان',
            'product_category' => 'دسته‌بندی کالا',
        );
        return isset( $labels[ $type ] ) ? $labels[ $type ] : ( '' !== $type ? $type : '—' );
    }

    private static function discord_payload( $event, $type, $object_id, $details ) {
        $user = wp_get_current_user();
        $actor = ( $user && ! empty( $user->ID ) ) ? $user->display_name . ' (#' . absint( $user->ID ) . ')' : 'سیستم / زمان‌بند';
        $description = '' !== $details ? $details : 'جزئیات بیشتری برای این رویداد ثبت نشده است.';
        if ( function_exists( 'mb_substr' ) ) {
            $description = mb_substr( $description, 0, 3500, 'UTF-8' );
        } else {
            $description = substr( $description, 0, 3500 );
        }
        $object = self::object_label( $type );
        if ( $object_id ) {
            $object .= ' #' . absint( $object_id );
        }
        return array(
            'username' => 'WBSJ ACC LOG',
            'allowed_mentions' => array( 'parse' => array() ),
            'embeds' => array(
                array(
                    'title' => self::event_label( $event ),
                    'description' => $description,
                    'color' => 3447003,
                    'fields' => array(
                        array( 'name' => 'کاربر', 'value' => $actor, 'inline' => true ),
                        array( 'name' => 'بخش / سند', 'value' => $object, 'inline' => true ),
                        array( 'name' => 'کد رویداد', 'value' => $event, 'inline' => true ),
                    ),
                    'footer' => array( 'text' => 'WBSJ ACC • Activity Log' ),
                    'timestamp' => gmdate( 'c' ),
                ),
            ),
        );
    }

    private static function send_event_async( $event, $type, $object_id, $details ) {
        $url = self::webhook_url();
        if ( '' === $url ) {
            return false;
        }
        $response = wp_remote_post( $url, array(
            'method' => 'POST',
            'timeout' => 0.01,
            'redirection' => 0,
            'blocking' => false,
            'sslverify' => true,
            'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body' => wp_json_encode( self::discord_payload( $event, $type, $object_id, $details ) ),
        ) );
        return ! is_wp_error( $response );
    }

    private static function send_test_message( $url ) {
        if ( ! self::valid_webhook_url( $url ) ) {
            return new WP_Error( 'audit_webhook_invalid', 'آدرس وب‌هوک معتبر نیست. فقط لینک HTTPS وب‌هوک Discord پذیرفته می‌شود.' );
        }
        $payload = array(
            'username' => 'WBSJ ACC LOG',
            'allowed_mentions' => array( 'parse' => array() ),
            'embeds' => array(
                array(
                    'title' => 'اتصال گزارش فعالیت WBSJ ACC موفق است',
                    'description' => 'این پیام برای آزمایش وب‌هوک ارسال شده است. رویدادهای افزونه طبق حالت انتخاب‌شده ارسال خواهند شد.',
                    'color' => 5763719,
                    'footer' => array( 'text' => 'WBSJ ACC • Webhook Test' ),
                    'timestamp' => gmdate( 'c' ),
                ),
            ),
        );
        $response = wp_remote_post( $url, array(
            'method' => 'POST',
            'timeout' => 8,
            'redirection' => 0,
            'blocking' => true,
            'sslverify' => true,
            'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body' => wp_json_encode( $payload ),
        ) );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'audit_webhook_transport', 'ارتباط با Discord برقرار نشد: ' . $response->get_error_message() );
        }
        $status = (int) wp_remote_retrieve_response_code( $response );
        if ( ! in_array( $status, array( 200, 204 ), true ) ) {
            return new WP_Error( 'audit_webhook_http', 'Discord وب‌هوک را نپذیرفت. کد پاسخ: ' . $status );
        }
        return true;
    }

    public static function save_settings_action() {
        if ( ! self::can_manage() ) {
            wp_die( esc_html__( 'اجازه مدیریت تنظیمات گزارش فعالیت را ندارید.', 'wbsj-acc' ), 403 );
        }
        check_admin_referer( 'wbsj_acc_audit_save_settings' );
        $current = self::settings();
        $mode = isset( $_POST['mode'] ) && is_scalar( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : 'database';
        if ( ! in_array( $mode, array( 'database', 'both', 'discord' ), true ) ) {
            $mode = 'database';
        }
        $webhook_cipher = $current['webhook_cipher'];
        $remove_webhook = ! empty( $_POST['remove_webhook'] );
        $webhook_input = isset( $_POST['discord_webhook'] ) && is_scalar( $_POST['discord_webhook'] )
            ? trim( (string) wp_unslash( $_POST['discord_webhook'] ) )
            : '';

        if ( $remove_webhook ) {
            $webhook_cipher = '';
        } elseif ( '' !== $webhook_input ) {
            if ( ! self::valid_webhook_url( $webhook_input ) ) {
                self::redirect( 'آدرس وب‌هوک معتبر نیست. لینک باید HTTPS و از دامنه رسمی Discord باشد.', 'error' );
            }
            $encrypted = self::encrypt_webhook( $webhook_input );
            if ( is_wp_error( $encrypted ) ) {
                self::redirect( $encrypted->get_error_message(), 'error' );
            }
            $webhook_cipher = $encrypted;
        }

        if ( in_array( $mode, array( 'both', 'discord' ), true ) && '' === $webhook_cipher ) {
            self::redirect( 'برای انتخاب حالت‌های Discord، ابتدا وب‌هوک معتبر را وارد و ذخیره کنید.', 'error' );
        }

        $settings = array(
            'enabled' => empty( $_POST['enabled'] ) ? 0 : 1,
            'mode' => $mode,
            'retention_days' => min( 3650, max( 1, absint( $_POST['retention_days'] ?? 90 ) ) ),
            'max_records' => min( 100000, max( 100, absint( $_POST['max_records'] ?? 5000 ) ) ),
            'webhook_cipher' => $webhook_cipher,
        );
        update_option( self::OPTION_KEY, $settings, false );
        self::cleanup();
        self::record( 'audit_settings_updated', 'settings', 0, 'حالت ذخیره‌سازی: ' . $mode . '؛ نگهداری: ' . $settings['retention_days'] . ' روز؛ سقف سوابق: ' . $settings['max_records'] );
        self::redirect( 'تنظیمات گزارش فعالیت ذخیره شد.' );
    }

    public static function test_webhook_action() {
        if ( ! self::can_manage() ) {
            wp_die( esc_html__( 'اجازه آزمایش وب‌هوک را ندارید.', 'wbsj-acc' ), 403 );
        }
        check_admin_referer( 'wbsj_acc_audit_test_webhook' );
        $url = self::webhook_url();
        if ( '' === $url ) {
            self::redirect( 'وب‌هوک Discord ذخیره نشده یا قابل رمزگشایی نیست. ابتدا تنظیمات را ذخیره کنید.', 'error' );
        }
        $result = self::send_test_message( $url );
        if ( is_wp_error( $result ) ) {
            self::redirect( $result->get_error_message(), 'error' );
        }
        self::redirect( 'پیام آزمایشی با موفقیت به Discord ارسال شد.' );
    }

    public static function cleanup_action() {
        if ( ! self::can_manage() ) {
            wp_die( esc_html__( 'اجازه اجرای پاک‌سازی گزارش‌ها را ندارید.', 'wbsj-acc' ), 403 );
        }
        check_admin_referer( 'wbsj_acc_audit_cleanup' );
        self::cleanup();
        self::redirect( 'پاک‌سازی طبق مدت نگهداری و سقف تعیین‌شده انجام شد.' );
    }

    private static function valid_filter_date( $value ) {
        $value = is_scalar( $value ) ? (string) $value : '';
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
            return '';
        }
        $parts = explode( '-', $value );
        return checkdate( (int) $parts[1], (int) $parts[2], (int) $parts[0] ) ? $value : '';
    }

    private static function get_log_rows( $filters, $page, $per_page ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'audit_logs' );
        $users = $wpdb->users;
        $where = array( '1=1' );
        $params = array();

        if ( '' !== $filters['event'] ) {
            $where[] = 'l.event_key = %s';
            $params[] = $filters['event'];
        }
        if ( '' !== $filters['object'] ) {
            $where[] = 'l.object_type = %s';
            $params[] = $filters['object'];
        }
        if ( '' !== $filters['from'] ) {
            $where[] = 'l.created_at >= %s';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if ( '' !== $filters['to'] ) {
            $where[] = 'l.created_at <= %s';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        if ( '' !== $filters['search'] ) {
            $like = '%' . $wpdb->esc_like( $filters['search'] ) . '%';
            $where[] = '(l.event_key LIKE %s OR l.object_type LIKE %s OR l.details LIKE %s OR u.display_name LIKE %s OR u.user_login LIKE %s OR CAST(l.object_id AS CHAR) LIKE %s)';
            for ( $i = 0; $i < 6; $i++ ) {
                $params[] = $like;
            }
        }
        $where_sql = implode( ' AND ', $where );
        $count_sql = "SELECT COUNT(*) FROM $table l LEFT JOIN $users u ON u.ID=l.user_id WHERE $where_sql";
        $total = (int) $wpdb->get_var( $params ? $wpdb->prepare( $count_sql, $params ) : $count_sql );
        $offset = ( $page - 1 ) * $per_page;
        $query = "SELECT l.*,u.display_name,u.user_login FROM $table l LEFT JOIN $users u ON u.ID=l.user_id WHERE $where_sql ORDER BY l.id DESC LIMIT %d OFFSET %d";
        $query_params = $params;
        $query_params[] = $per_page;
        $query_params[] = $offset;
        $rows = $wpdb->get_results( $wpdb->prepare( $query, $query_params ) );
        return array( is_array( $rows ) ? $rows : array(), $total );
    }

    public static function render_page() {
        if ( ! self::can_view() ) {
            wp_die( esc_html__( 'اجازه مشاهده گزارش فعالیت را ندارید.', 'wbsj-acc' ), 403 );
        }
        global $wpdb;
        $settings = self::settings();
        $filters = array(
            'search' => isset( $_GET['log_search'] ) && is_scalar( $_GET['log_search'] ) ? sanitize_text_field( wp_unslash( $_GET['log_search'] ) ) : '',
            'event' => isset( $_GET['log_event'] ) && is_scalar( $_GET['log_event'] ) ? sanitize_key( wp_unslash( $_GET['log_event'] ) ) : '',
            'object' => isset( $_GET['log_object'] ) && is_scalar( $_GET['log_object'] ) ? sanitize_key( wp_unslash( $_GET['log_object'] ) ) : '',
            'from' => self::valid_filter_date( wp_unslash( $_GET['log_from'] ?? '' ) ),
            'to' => self::valid_filter_date( wp_unslash( $_GET['log_to'] ?? '' ) ),
        );
        $page = max( 1, absint( $_GET['paged'] ?? 1 ) );
        $per_page = 30;
        list( $rows, $total ) = self::get_log_rows( $filters, $page, $per_page );
        $table = WBSJ_ACC_Database::table( 'audit_logs' );
        $local_total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
        $since = date_i18n( 'Y-m-d H:i:s', current_time( 'timestamp' ) - DAY_IN_SECONDS );
        $last_day = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE created_at >= %s", $since ) );

        echo '<div class="wrap wbsj-acc-wrap"><div class="wbsj-acc-topbar"><div><div class="wbsj-acc-eyebrow">WBSJ / SECURITY & ACTIVITY</div><h1>گزارش فعالیت و LOG</h1><p>ردیابی عملیات کاربران، فاکتورها، کالاها، انبار و امور مالی</p></div><a class="wbsj-acc-brand" href="https://wbsj.ir/" target="_blank" rel="noopener">WBSJ<span>ACC</span></a></div>';
        if ( ! empty( $_GET['wbsj_notice'] ) ) {
            $notice = sanitize_text_field( wp_unslash( $_GET['wbsj_notice'] ) );
            $notice_type = isset( $_GET['wbsj_type'] ) ? sanitize_key( wp_unslash( $_GET['wbsj_type'] ) ) : 'success';
            if ( ! in_array( $notice_type, array( 'success', 'error', 'warning' ), true ) ) {
                $notice_type = 'success';
            }
            echo '<div class="notice notice-' . esc_attr( $notice_type ) . ' is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
        }

        echo '<div class="wbsj-acc-grid wbsj-acc-kpis">';
        echo '<div class="wbsj-acc-card"><div class="wbsj-acc-card-top"><span>کل سوابق ذخیره‌شده در سایت</span></div><strong>' . esc_html( number_format_i18n( $local_total ) ) . '</strong><small>فقط سوابق موجود در جدول گزارش فعالیت</small></div>';
        echo '<div class="wbsj-acc-card"><div class="wbsj-acc-card-top"><span>رویدادهای ۲۴ ساعت اخیر</span></div><strong>' . esc_html( number_format_i18n( $last_day ) ) . '</strong><small>بر اساس سوابق محلی</small></div>';
        echo '<div class="wbsj-acc-card"><div class="wbsj-acc-card-top"><span>روش ذخیره‌سازی فعلی</span></div><strong>' . esc_html( 'database' === $settings['mode'] ? 'دیتابیس' : ( 'both' === $settings['mode'] ? 'دیتابیس + Discord' : 'فقط Discord' ) ) . '</strong><small>' . ( empty( $settings['enabled'] ) ? 'ثبت رویدادها غیرفعال است' : 'ثبت رویدادها فعال است' ) . '</small></div>';
        echo '</div>';

        if ( self::can_manage() ) {
            echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>تنظیمات نگهداری و Discord</h2><p>تنظیمات ثبت رویدادها بدون تغییر در داده‌های عملیاتی افزونه</p></div></div>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_audit_save_settings">';
            wp_nonce_field( 'wbsj_acc_audit_save_settings' );
            echo '<div class="wbsj-acc-grid">';
            echo '<label class="wbsj-acc-field"><span>روش ذخیره‌سازی گزارش‌ها</span><select name="mode">';
            echo '<option value="database" ' . selected( $settings['mode'], 'database', false ) . '>فقط دیتابیس سایت</option>';
            echo '<option value="both" ' . selected( $settings['mode'], 'both', false ) . '>دیتابیس و Discord هم‌زمان</option>';
            echo '<option value="discord" ' . selected( $settings['mode'], 'discord', false ) . '>فقط Discord؛ بدون ثبت رویدادهای جدید در جدول لاگ سایت</option>';
            echo '</select></label>';
            echo '<label class="wbsj-acc-field"><span>مدت نگهداری سوابق دیتابیس (روز)</span><input type="number" min="1" max="3650" name="retention_days" value="' . absint( $settings['retention_days'] ) . '"><small>سوابق قدیمی‌تر به‌صورت خودکار پاک می‌شوند.</small></label>';
            echo '<label class="wbsj-acc-field"><span>حداکثر تعداد سوابق دیتابیس</span><input type="number" min="100" max="100000" step="100" name="max_records" value="' . absint( $settings['max_records'] ) . '"><small>پس از رسیدن به سقف، قدیمی‌ترین سوابق حذف می‌شوند.</small></label>';
            echo '<label class="wbsj-acc-field"><span>وب‌هوک Discord</span><input type="password" name="discord_webhook" value="" autocomplete="new-password" placeholder="' . esc_attr( '' !== $settings['webhook_cipher'] ? 'وب‌هوک ذخیره شده است؛ برای حفظ آن خالی بگذارید' : 'https://discord.com/api/webhooks/…' ) . '"><small>آدرس فقط از دامنه رسمی Discord پذیرفته و در تنظیمات به‌صورت رمزنگاری‌شده نگهداری می‌شود.</small></label>';
            echo '</div>';
            echo '<label class="wbsj-acc-check"><input type="checkbox" name="enabled" value="1" ' . checked( ! empty( $settings['enabled'] ), true, false ) . '> ثبت گزارش فعالیت فعال باشد</label>';
            if ( ! empty( $settings['webhook_cipher'] ) ) {
                echo '<label class="wbsj-acc-check"><input type="checkbox" name="remove_webhook" value="1"> حذف وب‌هوک ذخیره‌شده</label>';
            }
            echo '<p class="description">در حالت «فقط Discord»، رویدادهای جدید در جدول audit_logs ذخیره نمی‌شوند. سوابق قبلی فوراً حذف نمی‌شوند و طبق سیاست نگهداری پاک خواهند شد. جداول عملیاتی پیامک، تلگرام، فاکتور و حسابداری که برای عملکرد افزونه لازم‌اند مستقل از این تنظیم هستند.</p>';
            echo '<p><button class="button button-primary" type="submit">ذخیره تنظیمات گزارش فعالیت</button></p></form>';
            if ( '' !== $settings['webhook_cipher'] ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-left:8px"><input type="hidden" name="action" value="wbsj_acc_audit_test_webhook">';
                wp_nonce_field( 'wbsj_acc_audit_test_webhook' );
                echo '<button class="button" type="submit">ارسال پیام آزمایشی به Discord</button></form>';
            }
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block"><input type="hidden" name="action" value="wbsj_acc_audit_cleanup">';
            wp_nonce_field( 'wbsj_acc_audit_cleanup' );
            echo '<button class="button" type="submit">اجرای پاک‌سازی سوابق قدیمی</button></form>';
            echo '</div>';
        }

        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>جست‌وجو در گزارش‌ها</h2><p>جست‌وجو بر اساس کاربر، نوع عملیات، شناسه سند، شرح و بازه زمانی</p></div></div>';
        echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="wbsj-acc-grid"><input type="hidden" name="page" value="wbsj-acc-logs">';
        echo '<label class="wbsj-acc-field"><span>عبارت جست‌وجو</span><input type="search" name="log_search" value="' . esc_attr( $filters['search'] ) . '" placeholder="نام کاربر، شماره فاکتور، کالا یا شرح عملیات"></label>';
        echo '<label class="wbsj-acc-field"><span>نوع عملیات</span><select name="log_event"><option value="">همه عملیات</option>';
        $events = $wpdb->get_col( 'SELECT DISTINCT event_key FROM ' . WBSJ_ACC_Database::table( 'audit_logs' ) . ' ORDER BY event_key ASC LIMIT 150' );
        foreach ( (array) $events as $event ) {
            echo '<option value="' . esc_attr( $event ) . '" ' . selected( $filters['event'], $event, false ) . '>' . esc_html( self::event_label( $event ) ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>بخش</span><select name="log_object"><option value="">همه بخش‌ها</option>';
        $objects = $wpdb->get_col( 'SELECT DISTINCT object_type FROM ' . WBSJ_ACC_Database::table( 'audit_logs' ) . " WHERE object_type<>'' ORDER BY object_type ASC LIMIT 100" );
        foreach ( (array) $objects as $object ) {
            echo '<option value="' . esc_attr( $object ) . '" ' . selected( $filters['object'], $object, false ) . '>' . esc_html( self::object_label( $object ) ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>از تاریخ</span><input type="date" name="log_from" value="' . esc_attr( $filters['from'] ) . '"></label>';
        echo '<label class="wbsj-acc-field"><span>تا تاریخ</span><input type="date" name="log_to" value="' . esc_attr( $filters['to'] ) . '"></label>';
        echo '<div class="wbsj-acc-field" style="align-self:end"><button class="button button-primary" type="submit">جست‌وجو</button> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-logs' ) ) . '">حذف فیلترها</a></div>';
        echo '</form></div>';

        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>سوابق ثبت‌شده</h2><p>' . esc_html( number_format_i18n( $total ) ) . ' نتیجه؛ هر صفحه ' . esc_html( $per_page ) . ' رویداد</p></div></div>';
        if ( empty( $rows ) ) {
            echo '<div class="wbsj-acc-empty">موردی مطابق فیلترهای انتخاب‌شده پیدا نشد. اگر حالت فقط Discord فعال است، رویدادهای جدید را در کانال Discord بررسی کنید.</div>';
        } else {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>زمان</th><th>کاربر</th><th>عملیات</th><th>بخش / شناسه</th><th>جزئیات</th><th>IP</th></tr></thead><tbody>';
            foreach ( $rows as $row ) {
                $actor = ! empty( $row->display_name ) ? $row->display_name : ( ! empty( $row->user_login ) ? $row->user_login : ( $row->user_id ? 'کاربر #' . absint( $row->user_id ) : 'سیستم' ) );
                $object = self::object_label( $row->object_type );
                if ( absint( $row->object_id ) ) {
                    $object .= ' #' . absint( $row->object_id );
                }
                echo '<tr><td>' . esc_html( mysql2date( 'Y/m/d H:i', $row->created_at ) ) . '</td><td>' . esc_html( $actor ) . '</td><td><strong>' . esc_html( self::event_label( $row->event_key ) ) . '</strong><br><code>' . esc_html( $row->event_key ) . '</code></td><td>' . esc_html( $object ) . '</td><td>' . esc_html( $row->details ) . '</td><td><code>' . esc_html( $row->ip_address ) . '</code></td></tr>';
            }
            echo '</tbody></table></div>';
        }
        $pages = (int) ceil( $total / $per_page );
        if ( $pages > 1 ) {
            $base = add_query_arg(
                array(
                    'page' => 'wbsj-acc-logs',
                    'log_search' => $filters['search'],
                    'log_event' => $filters['event'],
                    'log_object' => $filters['object'],
                    'log_from' => $filters['from'],
                    'log_to' => $filters['to'],
                    'paged' => '%#%',
                ),
                admin_url( 'admin.php' )
            );
            echo '<div class="tablenav"><div class="tablenav-pages">' . wp_kses_post( paginate_links( array( 'base' => $base, 'format' => '', 'current' => $page, 'total' => $pages ) ) ) . '</div></div>';
        }
        echo '</div><div class="wbsj-acc-footer">WBSJ ACC <span>نسخه ' . esc_html( WBSJ_ACC_VERSION ) . '</span><a href="https://wbsj.ir/" target="_blank" rel="noopener">wbsj.ir</a></div></div>';
    }
}
