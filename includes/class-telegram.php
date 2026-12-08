<?php

defined( 'ABSPATH' ) || exit;

/**
 * Secure Telegram transport, identity, reporting, and role-aware operational workflows for WBSJ ACC.
 * All financial and inventory writes are delegated to the existing core services.
 */
final class WBSJ_ACC_Telegram {
    private static $instance = null;
    private $option_key = 'wbsj_acc_telegram_settings';

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'rest_api_init', array( $this, 'register_routes' ) );
        add_action( 'admin_post_nopriv_wbsj_acc_telegram_invoice_print', array( $this, 'public_invoice_print' ) );
        add_action( 'admin_post_wbsj_acc_telegram_invoice_print', array( $this, 'public_invoice_print' ) );
        add_filter( 'cron_schedules', array( $this, 'register_cron_schedule' ) );
        add_action( 'wbsj_acc_telegram_process_outbox', array( $this, 'process_outbox' ) );
        add_action( 'wbsj_acc_telegram_daily_reports', array( $this, 'dispatch_daily_reports' ) );
        add_action( 'wbsj_acc_telegram_operational_alerts', array( $this, 'dispatch_operational_alerts' ) );
        add_action( 'wbsj_acc_invoice_issued', array( $this, 'notify_invoice_issued' ), 10, 1 );
        add_action( 'wbsj_acc_payment_created', array( $this, 'notify_payment_created' ), 10, 3 );
        add_action( 'wbsj_acc_expense_created', array( $this, 'notify_expense_created' ), 10, 3 );
        add_action( 'wbsj_acc_stock_adjusted', array( $this, 'notify_stock_adjusted' ), 10, 3 );
        if ( ! wp_next_scheduled( 'wbsj_acc_telegram_process_outbox' ) ) {
            wp_schedule_event( time() + 60, 'wbsj_acc_five_minutes', 'wbsj_acc_telegram_process_outbox' );
        }
        if ( ! wp_next_scheduled( 'wbsj_acc_telegram_daily_reports' ) ) {
            wp_schedule_event( time() + 300, 'wbsj_acc_five_minutes', 'wbsj_acc_telegram_daily_reports' );
        }
        if ( ! wp_next_scheduled( 'wbsj_acc_telegram_operational_alerts' ) ) {
            wp_schedule_event( time() + 420, 'wbsj_acc_five_minutes', 'wbsj_acc_telegram_operational_alerts' );
        }
    }

    public function register_cron_schedule( $schedules ) {
        $schedules['wbsj_acc_five_minutes'] = array(
            'interval' => 5 * MINUTE_IN_SECONDS,
            'display' => 'WBSJ ACC every five minutes',
        );
        return $schedules;
    }

    public static function deactivate() {
        $outbox = wp_next_scheduled( 'wbsj_acc_telegram_process_outbox' );
        while ( $outbox ) {
            wp_unschedule_event( $outbox, 'wbsj_acc_telegram_process_outbox' );
            $outbox = wp_next_scheduled( 'wbsj_acc_telegram_process_outbox' );
        }
        $daily = wp_next_scheduled( 'wbsj_acc_telegram_daily_reports' );
        while ( $daily ) {
            wp_unschedule_event( $daily, 'wbsj_acc_telegram_daily_reports' );
            $daily = wp_next_scheduled( 'wbsj_acc_telegram_daily_reports' );
        }
        $alerts = wp_next_scheduled( 'wbsj_acc_telegram_operational_alerts' );
        while ( $alerts ) {
            wp_unschedule_event( $alerts, 'wbsj_acc_telegram_operational_alerts' );
            $alerts = wp_next_scheduled( 'wbsj_acc_telegram_operational_alerts' );
        }
    }

    public function register_routes() {
        register_rest_route( 'wbsj-acc/v1', '/telegram/webhook', array(
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => array( $this, 'webhook' ),
            'permission_callback' => array( $this, 'verify_webhook_request' ),
        ) );
    }

    public static function settings() {
        $settings = get_option( 'wbsj_acc_telegram_settings', array() );
        return is_array( $settings ) ? $settings : array();
    }

    private static function encryption_key() {
        return hash( 'sha256', wp_salt( 'auth' ) . '|wbsj-acc-telegram-token-v1', true );
    }

    private static function encrypt( $plain ) {
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'random_bytes' ) ) {
            return new WP_Error( 'telegram_crypto_unavailable', 'امکانات رمزنگاری امن روی سرور فعال نیست.' );
        }
        try {
            $iv  = random_bytes( 12 );
            $tag = '';
            $cipher = openssl_encrypt( (string) $plain, 'aes-256-gcm', self::encryption_key(), OPENSSL_RAW_DATA, $iv, $tag, 'wbsj-acc-telegram-v1', 16 );
            if ( false === $cipher ) {
                return new WP_Error( 'telegram_encrypt_failed', 'رمزگذاری اطلاعات تلگرام انجام نشد.' );
            }
            return base64_encode( $iv . $tag . $cipher );
        } catch ( Exception $exception ) {
            return new WP_Error( 'telegram_encrypt_failed', 'تولید کلید رمزنگاری انجام نشد.' );
        }
    }

    private static function decrypt( $encoded ) {
        if ( ! function_exists( 'openssl_decrypt' ) || ! is_string( $encoded ) || '' === $encoded ) {
            return '';
        }
        $raw = base64_decode( $encoded, true );
        if ( false === $raw || strlen( $raw ) < 29 ) {
            return '';
        }
        $plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', self::encryption_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ), 'wbsj-acc-telegram-v1' );
        return false === $plain ? '' : $plain;
    }

    public static function token() {
        $settings = self::settings();
        return self::decrypt( $settings['bot_token_cipher'] ?? '' );
    }

    public static function save_bot_token( $token ) {
        $token = trim( (string) $token );
        if ( '' === $token ) {
            return new WP_Error( 'telegram_token_empty', 'توکن ربات وارد نشده است.' );
        }
        if ( ! preg_match( '/^[0-9]{5,15}:[A-Za-z0-9_-]{20,}$/', $token ) ) {
            return new WP_Error( 'telegram_token_invalid', 'ساختار Bot Token معتبر نیست.' );
        }
        $encrypted = self::encrypt( $token );
        if ( is_wp_error( $encrypted ) ) {
            return $encrypted;
        }
        $settings = self::settings();
        $settings['bot_token_cipher'] = $encrypted;
        $settings['token_fingerprint'] = substr( hash( 'sha256', $token ), 0, 12 );
        // A webhook belongs to a specific bot token; force explicit re-registration after token rotation.
        $settings['webhook_enabled'] = 0;
        unset( $settings['webhook_secret_cipher'], $settings['webhook_secret_hash'], $settings['webhook_url'] );
        $settings['updated_at'] = current_time( 'mysql' );
        update_option( 'wbsj_acc_telegram_settings', $settings, false );
        return true;
    }

    public static function api_request( $method, $args = array(), $timeout = 20 ) {
        $token = self::token();
        if ( '' === $token ) {
            return new WP_Error( 'telegram_not_configured', 'ابتدا Bot Token را در تنظیمات تلگرام ذخیره کنید.' );
        }
        $url = 'https://api.telegram.org/bot' . $token . '/' . rawurlencode( $method );
        $response = wp_remote_post( $url, array(
            'timeout'     => absint( $timeout ),
            'redirection' => 0,
            'headers'     => array( 'Content-Type' => 'application/json; charset=utf-8' ),
            'body'        => wp_json_encode( $args ),
        ) );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'telegram_http_error', 'ارتباط با تلگرام برقرار نشد: ' . $response->get_error_message() );
        }
        $status = (int) wp_remote_retrieve_response_code( $response );
        $body   = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( $status < 200 || $status >= 300 || ! is_array( $body ) || empty( $body['ok'] ) ) {
            $description = is_array( $body ) && ! empty( $body['description'] ) ? sanitize_text_field( $body['description'] ) : 'پاسخ نامعتبر از Telegram Bot API.';
            return new WP_Error( 'telegram_api_error', 'خطای Telegram API (' . $status . '): ' . $description );
        }
        return $body['result'] ?? array();
    }

    public static function test_connection() {
        $result = self::api_request( 'getMe' );
        if ( is_wp_error( $result ) ) {
            self::update_status( 'last_error', $result->get_error_message() );
            return $result;
        }
        $username = sanitize_text_field( $result['username'] ?? '' );
        self::update_status( 'bot_username', $username );
        self::update_status( 'last_error', '' );
        self::update_status( 'last_test_at', current_time( 'mysql' ) );
        return $result;
    }

    private static function update_status( $key, $value ) {
        $settings = self::settings();
        $settings[ $key ] = $value;
        update_option( 'wbsj_acc_telegram_settings', $settings, false );
    }

    public static function webhook_url() {
        return rest_url( 'wbsj-acc/v1/telegram/webhook' );
    }

    public static function set_webhook() {
        $url = self::webhook_url();
        if ( 0 !== strpos( $url, 'https://' ) ) {
            return new WP_Error( 'telegram_webhook_https_required', 'برای فعال‌سازی Webhook، نشانی سایت باید HTTPS معتبر داشته باشد.' );
        }
        $settings = self::settings();
        $secret = self::decrypt( $settings['webhook_secret_cipher'] ?? '' );
        if ( '' === $secret ) {
            try {
                $secret = bin2hex( random_bytes( 32 ) );
            } catch ( Exception $exception ) {
                return new WP_Error( 'telegram_secret_failed', 'تولید Secret Token امن انجام نشد.' );
            }
            $encrypted = self::encrypt( $secret );
            if ( is_wp_error( $encrypted ) ) {
                return $encrypted;
            }
            $settings['webhook_secret_cipher'] = $encrypted;
            $settings['webhook_secret_hash'] = hash( 'sha256', $secret );
            update_option( 'wbsj_acc_telegram_settings', $settings, false );
        }
        $result = self::api_request( 'setWebhook', array(
            'url'                  => esc_url_raw( $url ),
            'secret_token'         => $secret,
            'allowed_updates'      => array( 'message', 'callback_query' ),
            'drop_pending_updates' => false,
        ) );
        if ( is_wp_error( $result ) ) {
            self::update_status( 'last_error', $result->get_error_message() );
            return $result;
        }
        self::update_status( 'webhook_enabled', 1 );
        self::update_status( 'webhook_url', $url );
        self::update_status( 'webhook_updated_at', current_time( 'mysql' ) );
        self::update_status( 'last_error', '' );
        $commands = self::api_request( 'setMyCommands', array(
            'commands' => array(
                array( 'command' => 'start', 'description' => 'شروع و نمایش منوی اصلی' ),
                array( 'command' => 'menu', 'description' => 'نمایش منوی گزارش‌ها' ),
                array( 'command' => 'today', 'description' => 'گزارش مدیریتی امروز' ),
                array( 'command' => 'month', 'description' => 'گزارش مدیریتی ماه جاری' ),
                array( 'command' => 'inventory', 'description' => 'وضعیت موجودی و حداقل انبار' ),
                array( 'command' => 'lowstock', 'description' => 'فهرست کالاهای زیر حداقل موجودی' ),
                array( 'command' => 'checks', 'description' => 'چک‌های نزدیک سررسید و معوق' ),
                array( 'command' => 'overdue', 'description' => 'فاکتورهای دارای مطالبات معوق' ),
                array( 'command' => 'debts', 'description' => 'مطالبات از مشتریان' ),
                array( 'command' => 'topproducts', 'description' => 'کالاهای پرفروش ۳۰ روز اخیر' ),
                array( 'command' => 'newinvoice', 'description' => 'ایجاد پیش‌نویس فاکتور فروش' ),
                array( 'command' => 'payment', 'description' => 'ثبت دریافت وجه فاکتور' ),
                array( 'command' => 'expense', 'description' => 'ثبت هزینه جدید' ),
                array( 'command' => 'adjuststock', 'description' => 'اصلاح موجودی انبار' ),
                array( 'command' => 'cancel', 'description' => 'لغو عملیات جاری' ),
                array( 'command' => 'help', 'description' => 'راهنمای ربات' ),
            ),
        ) );
        if ( is_wp_error( $commands ) ) {
            self::update_status( 'commands_error', $commands->get_error_message() );
        } else {
            self::update_status( 'commands_error', '' );
        }
        return true;
    }

    public static function delete_webhook() {
        $result = self::api_request( 'deleteWebhook', array( 'drop_pending_updates' => false ) );
        if ( is_wp_error( $result ) ) {
            return $result;
        }
        self::update_status( 'webhook_enabled', 0 );
        self::update_status( 'webhook_updated_at', current_time( 'mysql' ) );
        return true;
    }

    public function verify_webhook_request( $request ) {
        $settings = self::settings();
        if ( empty( $settings['webhook_enabled'] ) || empty( $settings['webhook_secret_hash'] ) ) {
            return new WP_Error( 'telegram_webhook_disabled', 'Webhook غیرفعال است.', array( 'status' => 403 ) );
        }
        $provided = (string) $request->get_header( 'x-telegram-bot-api-secret-token' );
        if ( '' === $provided || ! hash_equals( (string) $settings['webhook_secret_hash'], hash( 'sha256', $provided ) ) ) {
            return new WP_Error( 'telegram_webhook_forbidden', 'درخواست Webhook معتبر نیست.', array( 'status' => 403 ) );
        }
        return true;
    }

    public function webhook( $request ) {
        global $wpdb;
        $update = $request->get_json_params();
        if ( ! is_array( $update ) || empty( $update['update_id'] ) ) {
            return new WP_REST_Response( array( 'ok' => false, 'message' => 'invalid_update' ), 400 );
        }
        $update_id = absint( $update['update_id'] );
        $table = WBSJ_ACC_Database::table( 'telegram_updates' );
        $inserted = $wpdb->insert( $table, array( 'update_id' => $update_id, 'received_at' => current_time( 'mysql' ) ), array( '%d', '%s' ) );
        if ( false === $inserted ) {
            // Duplicate Telegram update IDs are acknowledged without executing a command twice.
            if ( 'db_insert_error' === $wpdb->last_error || false !== stripos( (string) $wpdb->last_error, 'Duplicate' ) ) {
                return new WP_REST_Response( array( 'ok' => true, 'duplicate' => true ), 200 );
            }
            self::log_event( 0, 0, $update_id, 'webhook_store_failed', 'error', 'Update could not be stored.' );
            return new WP_REST_Response( array( 'ok' => false ), 503 );
        }
        $message = $update['message'] ?? null;
        if ( is_array( $message ) && ! empty( $message['from']['id'] ) && ! empty( $message['chat']['id'] ) ) {
            $this->handle_message( $message, $update_id );
        } elseif ( ! empty( $update['callback_query']['from']['id'] ) ) {
            self::log_event( absint( $update['callback_query']['from']['id'] ), absint( $update['callback_query']['message']['chat']['id'] ?? 0 ), $update_id, 'callback_received', 'ignored', 'Callback handler will be enabled with the interactive command module.' );
        }
        return new WP_REST_Response( array( 'ok' => true ), 200 );
    }

    private function handle_message( $message, $update_id ) {
        $from = $message['from'];
        $chat = $message['chat'];
        $telegram_id = absint( $from['id'] );
        $chat_id = (int) $chat['id'];
        $text = isset( $message['text'] ) ? trim( (string) $message['text'] ) : '';
        if ( 'private' !== ( $chat['type'] ?? '' ) ) {
            self::log_event( $telegram_id, $chat_id, $update_id, 'group_message_blocked', 'blocked', 'Bot is restricted to private chats.' );
            return;
        }
        $rate_key = 'wbsj_acc_tg_rate_' . $telegram_id;
        $count = (int) get_transient( $rate_key );
        if ( $count >= 30 ) {
            self::log_event( $telegram_id, $chat_id, $update_id, 'rate_limited', 'blocked', 'Telegram request rate limit reached.' );
            return;
        }
        set_transient( $rate_key, $count + 1, MINUTE_IN_SECONDS );
        $user = self::find_telegram_user( $telegram_id );
        if ( preg_match( '/^\/start(?:@\w+)?(?:\s+(.+))?$/u', $text, $matches ) ) {
            $payload = trim( $matches[1] ?? '' );
            if ( 0 === strpos( $payload, 'link_' ) ) {
                $this->consume_link_code( substr( $payload, 5 ), $from, $chat_id, $update_id );
                return;
            }
            if ( $user && 'active' === $user->status ) {
                $wp_user = get_user_by( 'id', absint( $user->wp_user_id ) );
                if ( $wp_user && ( user_can( $wp_user, 'wbsj_acc_access' ) || user_can( $wp_user, 'manage_options' ) ) ) {
                    self::touch_user( $telegram_id, $chat_id, $from );
                    self::clear_session( $telegram_id );
                    self::send_main_menu( $chat_id, 'سلام! حساب شما متصل است. گزارش موردنظر را انتخاب کنید:', $wp_user );
                    self::log_event( $telegram_id, $chat_id, $update_id, 'start_menu', 'success', 'Linked user opened main menu.' );
                    return;
                }
            }
            self::send_message( $chat_id, "سلام! به ربات WBSJ ACC خوش آمدید.\nبرای اتصال امن، از مدیر سامانه کد اتصال دریافت کنید و دستور زیر را ارسال کنید:\n/link کد_اتصال\n\nتا پیش از تأیید اتصال، هیچ اطلاعات مالی نمایش داده نمی‌شود." );
            self::log_event( $telegram_id, $chat_id, $update_id, 'start', 'success', 'Start command received.' );
            return;
        }
        if ( preg_match( '/^\/link\s+([A-Za-z0-9-]{8,80})$/u', $text, $matches ) ) {
            $this->consume_link_code( $matches[1], $from, $chat_id, $update_id );
            return;
        }
        if ( ! $user || 'active' !== $user->status ) {
            self::send_message( $chat_id, 'دسترسی شما هنوز فعال نشده است. برای اتصال، از مدیر سامانه کد یک‌بارمصرف دریافت کنید.' );
            self::log_event( $telegram_id, $chat_id, $update_id, 'unauthorized_message', 'blocked', 'Unlinked Telegram user attempted access.' );
            return;
        }
        self::touch_user( $telegram_id, $chat_id, $from );
        $wp_user = get_user_by( 'id', absint( $user->wp_user_id ) );
        if ( ! $wp_user || ( ! user_can( $wp_user, 'wbsj_acc_access' ) && ! user_can( $wp_user, 'manage_options' ) ) ) {
            self::clear_session( $telegram_id );
            self::send_message( $chat_id, 'دسترسی حساب وردپرس شما به WBSJ ACC فعال نیست. برای بررسی با مدیر سامانه تماس بگیرید.' );
            self::log_event( $telegram_id, $chat_id, $update_id, 'wordpress_access_denied', 'blocked', 'Linked WordPress account no longer has WBSJ ACC access.' );
            return;
        }
        if ( function_exists( 'wp_set_current_user' ) ) {
            wp_set_current_user( absint( $wp_user->ID ) );
        }
        $this->route_command( $chat_id, $telegram_id, $update_id, $text, $wp_user );
    }

        private function route_command( $chat_id, $telegram_id, $update_id, $text, $wp_user ) {
        $command = trim( preg_replace( '/@\w+/', '', (string) $text ) );
        $labels = array(
            '📊 گزارش امروز' => '/today',
            '📅 گزارش ماهانه' => '/month',
            '📦 وضعیت انبار' => '/inventory',
            '⚠️ کمبود موجودی' => '/lowstock',
            '🗓 سررسید چک‌ها' => '/checks',
            '👥 بدهکاران' => '/debts',
            '⏰ مطالبات معوق' => '/overdue',
            '🏆 کالاهای پرفروش' => '/topproducts',
            '🧾 ثبت فاکتور فروش' => '/newinvoice',
            '🔎 پرونده مشتری' => '/customer',
            '🔎 جستجوی کالا' => '/productsearch',
            '🗑 حذف پیش‌نویس فاکتور' => '/deletedraft',
            '🗑 حذف کالا از فهرست' => '/archiveproduct',
            '💳 ثبت دریافت' => '/payment',
            '🧮 ثبت هزینه' => '/expense',
            '🛠 اصلاح موجودی' => '/adjuststock',
            '🔄 بروزرسانی' => '/menu',
            '❓ راهنما' => '/help',
            'منوی اصلی' => '/menu',
            'لغو' => '/cancel',
        );
        if ( isset( $labels[ $command ] ) ) {
            $command = $labels[ $command ];
        }
        $command = strtolower( $command );
        if ( in_array( $command, array( '/menu', '/help', '/start' ), true ) ) {
            self::clear_session( $telegram_id );
            self::send_main_menu( $chat_id, 'منوی اصلی WBSJ ACC. نشست قبلی بسته شد؛ پیش‌نویس‌هایی که قبلاً ثبت شده‌اند حفظ می‌شوند.', $wp_user );
            self::log_event( $telegram_id, $chat_id, $update_id, 'menu_opened', 'success', 'Main report and operations menu displayed.' );
            return;
        }
        if ( '/cancel' === $command ) {
            self::clear_session( $telegram_id );
            self::send_main_menu( $chat_id, 'جریان جاری متوقف شد. اگر پیش‌نویس فاکتوری قبلاً ایجاد شده باشد، به‌صورت پیش‌نویس باقی می‌ماند؛ تأییدهای انجام‌نشده ثبت نمی‌شوند.', $wp_user );
            self::log_event( $telegram_id, $chat_id, $update_id, 'workflow_cancelled', 'success', 'User cancelled the active Telegram workflow.' );
            return;
        }
        switch ( $command ) {
            case '/customer':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_contacts', 'wbsj_acc_reports', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'customer_lookup' );
                    return;
                }
                self::save_session( $telegram_id, 'telegram_customer_lookup', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, 'نام، شماره تلفن یا شناسه مشتری را برای مشاهده پرونده مالی ارسال کنید.' );
                return;
            case '/productsearch':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_stock', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'product_lookup' );
                    return;
                }
                self::save_session( $telegram_id, 'telegram_product_lookup', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, 'نام کالا، کد کالا یا بارکد را برای جستجو در انبار ارسال کنید.' );
                return;
            case '/deletedraft':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_edit_sales', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'delete_draft_invoice' );
                    return;
                }
                self::save_session( $telegram_id, 'telegram_delete_draft_lookup', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, 'شماره یا شناسه فاکتور پیش‌نویس فروش را ارسال کنید. فقط پیش‌نویس حذف می‌شود؛ فاکتور قطعی قابل حذف فیزیکی نیست.' );
                return;
            case '/archiveproduct':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_manage_products', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'archive_product' );
                    return;
                }
                self::save_session( $telegram_id, 'telegram_archive_product_lookup', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, 'نام، کد یا بارکد کالایی را که می‌خواهید از فهرست فعال خارج کنید ارسال کنید.' );
                return;
            case '/newinvoice':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_create_sales', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'create_invoice' );
                    return;
                }
                self::save_session( $telegram_id, 'invoice_customer_search', array( 'wp_user_id' => absint( $wp_user->ID ), 'items' => array() ) );
                self::send_message( $chat_id, "🧾 ایجاد پیش‌نویس فاکتور فروش\nنام یا شماره تماس مشتری را ارسال کنید. برای لغو /cancel را بفرستید." );
                self::log_event( $telegram_id, $chat_id, $update_id, 'invoice_workflow_started', 'success', 'Sales invoice draft workflow started.' );
                return;
            case '/payment':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_create_payment', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'create_payment' );
                    return;
                }
                self::save_session( $telegram_id, 'payment_invoice_search', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, "💳 ثبت دریافت وجه\nشماره فاکتور، نام مشتری یا شناسه فاکتور را ارسال کنید تا فاکتور فروشِ دارای مانده پیدا شود." );
                self::log_event( $telegram_id, $chat_id, $update_id, 'payment_workflow_started', 'success', 'Invoice payment workflow started.' );
                return;
            case '/expense':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_create_expense', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'create_expense' );
                    return;
                }
                self::save_session( $telegram_id, 'expense_title', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, "🧮 ثبت هزینه جدید\nعنوان هزینه را ارسال کنید. برای لغو /cancel را بفرستید." );
                self::log_event( $telegram_id, $chat_id, $update_id, 'expense_workflow_started', 'success', 'Expense workflow started.' );
                return;
            case '/adjuststock':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_adjust_stock', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'adjust_stock' );
                    return;
                }
                self::save_session( $telegram_id, 'stock_product_search', array( 'wp_user_id' => absint( $wp_user->ID ) ) );
                self::send_message( $chat_id, "🛠 اصلاح موجودی انبار\nنام، کد کالا یا بارکد را ارسال کنید." );
                self::log_event( $telegram_id, $chat_id, $update_id, 'stock_workflow_started', 'success', 'Stock adjustment workflow started.' );
                return;
            case '/today':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_reports', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'today_report' );
                    return;
                }
                $today = current_time( 'Y-m-d' );
                $this->send_overview( $chat_id, $today, $today, 'گزارش امروز' );
                self::log_event( $telegram_id, $chat_id, $update_id, 'today_report', 'success', 'Daily management report viewed.' );
                return;
            case '/month':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_reports', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'monthly_report' );
                    return;
                }
                $today = current_time( 'Y-m-d' );
                $from = substr( $today, 0, 7 ) . '-01';
                $this->send_overview( $chat_id, $from, $today, 'گزارش ماه جاری' );
                self::log_event( $telegram_id, $chat_id, $update_id, 'monthly_report', 'success', 'Monthly management report viewed.' );
                return;
            case '/inventory':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_stock', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'inventory_report' );
                    return;
                }
                $this->send_inventory_report( $chat_id );
                self::log_event( $telegram_id, $chat_id, $update_id, 'inventory_report', 'success', 'Inventory report viewed.' );
                return;
            case '/lowstock':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_stock', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'low_stock_report' );
                    return;
                }
                $this->send_low_stock_report( $chat_id );
                self::log_event( $telegram_id, $chat_id, $update_id, 'low_stock_report', 'success', 'Low stock report viewed.' );
                return;
            case '/checks':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_manage_checks', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'check_due_report' );
                    return;
                }
                $this->send_check_due_report( $chat_id );
                self::log_event( $telegram_id, $chat_id, $update_id, 'check_due_report', 'success', 'Check due report viewed.' );
                return;
            case '/overdue':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'overdue_debt_report' );
                    return;
                }
                $this->send_overdue_debts_report( $chat_id );
                self::log_event( $telegram_id, $chat_id, $update_id, 'overdue_debt_report', 'success', 'Overdue debt report viewed.' );
                return;
            case '/debts':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'customer_debts' );
                    return;
                }
                $this->send_debts_report( $chat_id );
                self::log_event( $telegram_id, $chat_id, $update_id, 'customer_debts', 'success', 'Customer debt report viewed.' );
                return;
            case '/topproducts':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_sales', 'wbsj_acc_reports', 'manage_options' ) ) ) {
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'top_products' );
                    return;
                }
                $this->send_top_products( $chat_id );
                self::log_event( $telegram_id, $chat_id, $update_id, 'top_products', 'success', 'Top product report viewed.' );
                return;
            default:
                $session = self::get_session( $telegram_id );
                if ( ! empty( $session['state'] ) && 'idle' !== $session['state'] && '' !== $command && '/' !== substr( $command, 0, 1 ) ) {
                    $this->process_workflow_message( $chat_id, $telegram_id, $update_id, $command, $wp_user, $session );
                    return;
                }
                self::send_main_menu( $chat_id, 'دستور شناخته نشد. از دکمه‌های منو یا /help استفاده کنید:', $wp_user );
                self::log_event( $telegram_id, $chat_id, $update_id, 'unknown_command', 'ignored', 'Unknown Telegram command.' );
                return;
        }
    }


    private static function user_can_any( $wp_user, $capabilities ) {
        if ( ! $wp_user ) { return false; }
        foreach ( $capabilities as $capability ) {
            if ( user_can( $wp_user, $capability ) ) { return true; }
        }
        return false;
    }

    private static function deny_command( $chat_id, $telegram_id, $update_id, $event ) {
        self::send_message( $chat_id, 'شما مجوز مشاهده این گزارش را ندارید. سطح دسترسی از حساب وردپرس شما کنترل می‌شود.' );
        self::log_event( $telegram_id, $chat_id, $update_id, $event . '_denied', 'blocked', 'Missing required WordPress capability.' );
    }

        private static function send_main_menu( $chat_id, $intro = '', $wp_user = null ) {
        $keyboard = array();
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_reports', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '📊 گزارش امروز' ), array( 'text' => '📅 گزارش ماهانه' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_view_stock', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '📦 وضعیت انبار' ), array( 'text' => '⚠️ کمبود موجودی' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_manage_checks', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '🗓 سررسید چک‌ها' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_finance', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '👥 بدهکاران' ), array( 'text' => '⏰ مطالبات معوق' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_view_sales', 'wbsj_acc_reports', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '🏆 کالاهای پرفروش' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_create_sales', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '🧾 ثبت فاکتور فروش' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_create_payment', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '💳 ثبت دریافت' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_create_expense', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '🧮 ثبت هزینه' ) );
        }
        if ( self::user_can_any( $wp_user, array( 'wbsj_acc_adjust_stock', 'manage_options' ) ) ) {
            $keyboard[] = array( array( 'text' => '🛠 اصلاح موجودی' ) );
        }
        $keyboard[] = array( array( 'text' => '🔄 بروزرسانی' ), array( 'text' => '❓ راهنما' ) );
        return self::api_request( 'sendMessage', array(
            'chat_id' => (int) $chat_id,
            'text' => (string) $intro,
            'disable_web_page_preview' => true,
            'reply_markup' => array(
                'keyboard' => $keyboard,
                'resize_keyboard' => true,
                'is_persistent' => true,
                'input_field_placeholder' => 'انتخاب گزارش یا عملیات',
            ),
        ) );
    }


    private function send_overview( $chat_id, $from, $to, $title ) {
        $data = WBSJ_ACC_Reports::overview( $from, $to );
        $lines = array(
            '📊 ' . $title,
            'بازه: ' . WBSJ_ACC_Reports::format_date( $from ) . ' تا ' . WBSJ_ACC_Reports::format_date( $to ),
            '',
            'فروش ناخالص: ' . self::format_money( $data['sales'] ),
            'برگشت از فروش: ' . self::format_money( $data['sale_returns'] ),
            'فروش خالص: ' . self::format_money( $data['net_sales'] ),
            'خرید خالص: ' . self::format_money( $data['net_purchases'] ),
            'هزینه ثبت‌شده: ' . self::format_money( $data['expenses'] ),
            'سود / زیان حسابداری: ' . self::format_money( $data['net_profit'] ),
            '',
            'مانده صندوق و بانک: ' . self::format_money( $data['cash'] ),
            'ارزش فعلی موجودی: ' . self::format_money( $data['inventory'] ),
            'مطالبات از مشتریان: ' . self::format_money( $data['receivables'] ),
            'بدهی به تأمین‌کنندگان: ' . self::format_money( $data['payables'] ),
            '',
            'این گزارش از اطلاعات ثبت‌شده در WBSJ ACC تهیه شده است.',
        );
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_inventory_report( $chat_id ) {
        global $wpdb;
        $data = WBSJ_ACC_Reports::inventory_report( current_time( 'Y-m-d' ) );
        $products = WBSJ_ACC_Database::table( 'products' );
        $stock = WBSJ_ACC_Database::table( 'stock' );
        $rows = $wpdb->get_results(
            "SELECT p.name,p.sku,p.unit,p.min_stock,COALESCE(SUM(s.quantity),0) AS quantity
             FROM $products p
             LEFT JOIN $stock s ON s.product_id=p.id
             WHERE p.status='active' AND p.track_stock=1 AND p.unlimited_stock=0 AND p.is_service=0
             GROUP BY p.id
             HAVING COALESCE(SUM(s.quantity),0)<=p.min_stock
             ORDER BY (p.min_stock-COALESCE(SUM(s.quantity),0)) DESC,p.name ASC
             LIMIT 10"
        );
        $lines = array(
            '📦 وضعیت انبار',
            'ارزش موجودی فعلی: ' . self::format_money( $data['value'] ),
            'تعداد کالاهای دارای موجودی: ' . number_format_i18n( $data['product_count'] ),
            'کالاهای راکد (۹۰ روز یا بیشتر): ' . number_format_i18n( $data['slow_count'] ),
            '',
            '⚠️ کالاهای رسیده به حداقل موجودی:',
        );
        if ( empty( $rows ) ) {
            $lines[] = 'کالایی در حداقل موجودی یا کمتر از آن ثبت نشده است.';
        } else {
            foreach ( $rows as $row ) {
                $quantity = rtrim( rtrim( number_format( (float) $row->quantity, 3, '.', ',' ), '0' ), '.' );
                $minimum = rtrim( rtrim( number_format( (float) $row->min_stock, 3, '.', ',' ), '0' ), '.' );
                $lines[] = '• ' . $row->name . ' (' . ( $row->sku ? $row->sku : 'بدون SKU' ) . '): ' . $quantity . ' ' . $row->unit . ' / حداقل ' . $minimum;
            }
        }
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_low_stock_report( $chat_id ) {
        global $wpdb;
        $products = WBSJ_ACC_Database::table( 'products' );
        $stock = WBSJ_ACC_Database::table( 'stock' );
        $rows = $wpdb->get_results(
            "SELECT p.name,p.sku,p.unit,p.min_stock,COALESCE(SUM(s.quantity),0) AS quantity
             FROM $products p
             LEFT JOIN $stock s ON s.product_id=p.id
             WHERE p.status='active' AND p.track_stock=1 AND p.unlimited_stock=0 AND p.is_service=0 AND p.min_stock>0
             GROUP BY p.id
             HAVING COALESCE(SUM(s.quantity),0)<=p.min_stock
             ORDER BY (p.min_stock-COALESCE(SUM(s.quantity),0)) DESC,p.name ASC
             LIMIT 25"
        );
        $lines = array( '⚠️ کالاهای زیر حداقل موجودی', '' );
        foreach ( $rows as $row ) {
            $quantity = rtrim( rtrim( number_format( (float) $row->quantity, 3, '.', ',' ), '0' ), '.' );
            $minimum = rtrim( rtrim( number_format( (float) $row->min_stock, 3, '.', ',' ), '0' ), '.' );
            $lines[] = '• ' . $row->name . ( $row->sku ? ' [' . $row->sku . ']' : '' ) . ': ' . $quantity . ' ' . $row->unit . ' / حداقل ' . $minimum;
        }
        if ( empty( $rows ) ) { $lines[] = 'در حال حاضر کالایی پایین‌تر از حداقل موجودی ثبت نشده است.'; }
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_check_due_report( $chat_id ) {
        global $wpdb;
        $settings = self::group_settings();
        $until = current_datetime()->modify( '+' . absint( $settings['check_days_ahead'] ) . ' days' )->format( 'Y-m-d' );
        $table = WBSJ_ACC_Database::table( 'checks' );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT check_no,direction,amount,due_date,status FROM $table
             WHERE status IN ('registered','deposited','transferred') AND due_date<=%s
             ORDER BY due_date ASC,id ASC LIMIT 30",
            $until
        ) );
        $lines = array( '🗓 چک‌های نزدیک سررسید و معوق', 'تا تاریخ: ' . WBSJ_ACC_Reports::format_date( $until ), '' );
        foreach ( $rows as $row ) {
            $direction = 'received' === $row->direction ? 'دریافتی' : 'پرداختی';
            $due_label = $row->due_date < current_time( 'Y-m-d' ) ? 'معوق' : ( $row->due_date === current_time( 'Y-m-d' ) ? 'امروز' : 'نزدیک' );
            $lines[] = '• ' . $row->check_no . ' (' . $direction . ') — ' . self::format_money( $row->amount ) . ' — ' . WBSJ_ACC_Reports::format_date( $row->due_date ) . ' — ' . $due_label;
        }
        if ( empty( $rows ) ) { $lines[] = 'چک فعالی در این بازه سررسید ندارد.'; }
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_overdue_debts_report( $chat_id ) {
        global $wpdb;
        $settings = self::group_settings();
        $days = absint( $settings['overdue_days'] );
        $before = current_datetime()->modify( '-' . $days . ' days' )->format( 'Y-m-d' );
        $invoices = WBSJ_ACC_Database::table( 'invoices' );
        $customers = WBSJ_ACC_Database::table( 'customers' );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.invoice_no,i.invoice_date,i.due,c.name AS customer_name
             FROM $invoices i LEFT JOIN $customers c ON c.id=i.party_id
             WHERE i.type='sale' AND i.status='issued' AND i.due>0 AND i.invoice_date<=%s
             ORDER BY i.invoice_date ASC LIMIT 30",
            $before
        ) );
        $lines = array( '⏰ مطالبات معوق', 'مبنای تشخیص: فاکتور باز با سن حداقل ' . $days . ' روز از تاریخ فاکتور', '' );
        foreach ( $rows as $row ) {
            $lines[] = '• ' . ( $row->customer_name ?: 'مشتری حذف‌شده' ) . ' — ' . $row->invoice_no . ' — ' . self::format_money( $row->due );
        }
        if ( empty( $rows ) ) { $lines[] = 'مطالبه‌ای با این معیار پیدا نشد.'; }
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_debts_report( $chat_id ) {
        $to = current_time( 'Y-m-d' );
        $data = WBSJ_ACC_Reports::party_balances( '2000-01-01', $to );
        $customers = array_values( array_filter( $data['rows'], static function ( $row ) {
            return 'مشتری' === $row[0] && (int) $row[5] > 0;
        } ) );
        $lines = array(
            '👥 مطالبات از مشتریان',
            'جمع مطالبات: ' . self::format_money( $data['receivable'] ),
            '',
            'بدهکارترین مشتریان:',
        );
        foreach ( array_slice( $customers, 0, 10 ) as $row ) {
            $lines[] = '• ' . $row[1] . ': ' . self::format_money( $row[5] ) . ' (' . number_format_i18n( $row[2] ) . ' فاکتور)';
        }
        if ( empty( $customers ) ) { $lines[] = 'مانده بدهی برای مشتریان گزارش‌شده وجود ندارد.'; }
        $lines[] = '';
        $lines[] = 'توجه: مانده بر اساس فیلد فعلی مانده فاکتورهای قطعی است، نه مانده تاریخی در تاریخ انتخابی.';
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_top_products( $chat_id ) {
        $to = current_time( 'Y-m-d' );
        $from = date( 'Y-m-d', strtotime( '-29 days', strtotime( $to ) ) );
        $data = WBSJ_ACC_Reports::product_performance( $from, $to );
        $lines = array( '🏆 کالاهای با بیشترین فروش در ۳۰ روز اخیر', 'فروش خالص ردیفی: ' . self::format_money( $data['sales'] ), '' );
        foreach ( array_slice( $data['rows'], 0, 10 ) as $index => $row ) {
            $lines[] = ( $index + 1 ) . '. ' . $row[0] . ' — تعداد خالص: ' . $row[2] . ' — فروش: ' . self::format_money( $row[4] );
        }
        if ( empty( $data['rows'] ) ) { $lines[] = 'در این بازه فروش ثبت‌شده‌ای وجود ندارد.'; }
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private static function format_money( $amount ) {
        return WBSJ_ACC_Currency::format( $amount );
    }

    private static function session_key( $telegram_id ) {
        return hash_hmac( 'sha256', 'wbsj-acc-telegram-session|' . absint( $telegram_id ), wp_salt( 'auth' ) );
    }

    private static function get_session( $telegram_id ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_sessions' );
        $key = self::session_key( $telegram_id );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE session_key=%s LIMIT 1", $key ) );
        if ( ! $row ) {
            return array( 'state' => 'idle', 'context' => array(), 'session_key' => $key );
        }
        if ( empty( $row->expires_at ) || strtotime( $row->expires_at . ' UTC' ) <= time() ) {
            self::clear_session( $telegram_id );
            return array( 'state' => 'idle', 'context' => array(), 'session_key' => $key );
        }
        $context = json_decode( (string) $row->context, true );
        return array(
            'state' => sanitize_key( $row->state ),
            'context' => is_array( $context ) ? $context : array(),
            'session_key' => $key,
            'id' => absint( $row->id ),
        );
    }

    private static function save_session( $telegram_id, $state, $context = array() ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_sessions' );
        $key = self::session_key( $telegram_id );
        $now = current_time( 'mysql', true );
        $expires = gmdate( 'Y-m-d H:i:s', time() + 30 * MINUTE_IN_SECONDS );
        $json = wp_json_encode( is_array( $context ) ? $context : array() );
        $row_id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE session_key=%s LIMIT 1", $key ) );
        $data = array(
            'telegram_user_id' => absint( $telegram_id ),
            'session_key' => $key,
            'state' => sanitize_key( $state ),
            'context' => $json,
            'expires_at' => $expires,
            'updated_at' => $now,
        );
        if ( $row_id ) {
            return false !== $wpdb->update( $table, $data, array( 'id' => absint( $row_id ) ) );
        }
        return false !== $wpdb->insert( $table, $data );
    }

    private static function clear_session( $telegram_id ) {
        return self::save_session( $telegram_id, 'idle', array() );
    }

    private static function normalize_digits( $value ) {
        $persian = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        $arabic = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' );
        return strtr( (string) $value, array_combine( array_merge( $persian, $arabic ), array_merge( range( 0, 9 ), range( 0, 9 ) ) ) );
    }

    private static function parse_id( $value ) {
        $value = trim( self::normalize_digits( $value ) );
        return preg_match( '/^\d{1,12}$/', $value ) ? absint( $value ) : 0;
    }

    private static function parse_amount( $value ) {
        $value = self::normalize_digits( trim( (string) $value ) );
        $value = str_replace( array( '٬', '،', ',', ' ', "\xc2\xa0" ), '', $value );
        if ( ! preg_match( '/^\d{1,15}(?:\.\d{1,2})?(?:تومان|ریال|IRT|IRR)?$/iu', $value ) ) {
            return 0;
        }
        return WBSJ_ACC_Currency::to_storage( $value );
    }

    private static function parse_quantity( $value ) {
        $value = self::normalize_digits( trim( (string) $value ) );
        $value = str_replace( array( '٫', '،', ',' ), '.', $value );
        if ( ! preg_match( '/^\d{1,9}(?:\.\d{1,3})?$/', $value ) ) {
            return '';
        }
        $parts = explode( '.', $value, 2 );
        $whole = absint( $parts[0] );
        $fraction = isset( $parts[1] ) ? substr( str_pad( preg_replace( '/\D/', '', $parts[1] ), 3, '0' ), 0, 3 ) : '000';
        $normalized = $whole . '.' . $fraction;
        return (float) $normalized > 0 ? $normalized : '';
    }

    private static function parse_yes_no( $value ) {
        $value = trim( strtolower( (string) $value ) );
        if ( in_array( $value, array( 'بله', 'آره', 'اره', 'yes', 'y', '1', 'تأیید', 'تایید', 'تأیید نهایی' ), true ) ) {
            return true;
        }
        if ( in_array( $value, array( 'خیر', 'نه', 'no', 'n', '0', 'لغو' ), true ) ) {
            return false;
        }
        return null;
    }

    private static function format_quantity( $value ) {
        return rtrim( rtrim( number_format( (float) $value, 3, '.', ',' ), '0' ), '.' );
    }

    private static function workflow_candidates_text( $title, $rows, $formatter ) {
        $lines = array( $title );
        foreach ( $rows as $row ) {
            $lines[] = $formatter( $row );
        }
        $lines[] = '';
        $lines[] = 'شناسه موردنظر را ارسال کنید.';
        return implode( "\n", $lines );
    }

    private function process_workflow_message( $chat_id, $telegram_id, $update_id, $text, $wp_user, $session ) {
        global $wpdb;
        $state = $session['state'];
        $context = $session['context'];
        if ( ! empty( $context['wp_user_id'] ) && absint( $context['wp_user_id'] ) !== absint( $wp_user->ID ) ) {
            self::clear_session( $telegram_id );
            self::send_message( $chat_id, 'به‌دلیل تغییر حساب متصل، عملیات قبلی لغو شد. از منوی اصلی دوباره شروع کنید.' );
            return;
        }
        $input = trim( (string) $text );
        if ( '' === $input ) {
            self::send_message( $chat_id, 'پیام متنی دریافت نشد. مقدار خواسته‌شده را ارسال کنید یا /cancel را بفرستید.' );
            return;
        }

        switch ( $state ) {
            case 'telegram_customer_lookup':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_contacts', 'wbsj_acc_reports', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'customer_lookup_permission_revoked' );
                    return;
                }
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,name,phone FROM ' . WBSJ_ACC_Database::table( 'customers' ) . " WHERE status='active' AND (name LIKE %s OR phone LIKE %s OR id=%d) ORDER BY name ASC LIMIT 10", $like, $like, self::parse_id( $needle ) ) );
                if ( empty( $rows ) ) {
                    self::send_message( $chat_id, 'مشتری‌ای با این مشخصات پیدا نشد. نام یا شماره دیگری وارد کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'telegram_customer_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'مشتری موردنظر را انتخاب کنید:', $rows, static function ( $row ) { return '#' . absint( $row->id ) . ' — ' . $row->name . ( $row->phone ? ' | ' . $row->phone : '' ); } ) );
                return;

            case 'telegram_customer_select':
                $customer_id = self::parse_id( $input );
                if ( ! $customer_id || ! in_array( $customer_id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه مشتری در فهرست آخر نیست؛ یکی از شناسه‌ها را ارسال کنید.' );
                    return;
                }
                $customer = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,phone FROM ' . WBSJ_ACC_Database::table( 'customers' ) . " WHERE id=%d AND status='active'", $customer_id ) );
                if ( ! $customer ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'مشتری دیگر فعال نیست.' );
                    return;
                }
                $summary = WBSJ_ACC_Operations::contact_summary( 'customer', $customer_id );
                $invoices = $wpdb->get_results( $wpdb->prepare( "SELECT id,invoice_no,invoice_date,total,paid,due,status FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE type='sale' AND party_id=%d AND status IN ('issued','void') ORDER BY invoice_date DESC,id DESC LIMIT 20", $customer_id ) );
                $lines = array(
                    '👤 پرونده مالی مشتری: ' . $customer->name,
                    'تلفن: ' . ( $customer->phone ?: '—' ),
                    'مجموع فاکتورهای خالص: ' . self::format_money( $summary['invoice_total'] ),
                    'دریافت‌ها: ' . self::format_money( $summary['paid_total'] ),
                    'بدهی: ' . self::format_money( $summary['due_total'] ),
                    'بستانکاری محاسباتی: ' . self::format_money( max( 0, (int) $summary['paid_total'] - (int) $summary['invoice_total'] ) ),
                    '',
                    'فاکتورها:',
                );
                foreach ( $invoices as $inv ) {
                    $lines[] = $inv->invoice_no . ' | ' . WBSJ_ACC_Reports::format_date( $inv->invoice_date ) . ' | مبلغ ' . self::format_money( $inv->total ) . ' | مانده ' . self::format_money( $inv->due ) . ' | ' . ( 'issued' === $inv->status ? 'قطعی' : 'باطل' );
                }
                if ( empty( $invoices ) ) { $lines[] = 'فاکتور قطعی ثبت نشده است.'; }
                self::clear_session( $telegram_id );
                self::send_message( $chat_id, implode( "\n", $lines ) );
                return;

            case 'telegram_product_lookup':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_view_stock', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'product_lookup_permission_revoked' );
                    return;
                }
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,name,sku,barcode FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' AND (name LIKE %s OR sku LIKE %s OR barcode LIKE %s OR id=%d) ORDER BY name ASC LIMIT 10", $like, $like, $like, self::parse_id( $needle ) ) );
                if ( empty( $rows ) ) {
                    self::send_message( $chat_id, 'کالایی با این مشخصات پیدا نشد. نام یا کد دیگری وارد کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'telegram_product_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'کالای موردنظر را انتخاب کنید:', $rows, static function ( $row ) { return '#' . absint( $row->id ) . ' — ' . $row->name . ( $row->sku ? ' | ' . $row->sku : '' ); } ) );
                return;

            case 'telegram_product_select':
                $product_id = self::parse_id( $input );
                if ( ! $product_id || ! in_array( $product_id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه کالا در فهرست آخر نیست؛ یکی از شناسه‌ها را ارسال کنید.' );
                    return;
                }
                $product = $wpdb->get_row( $wpdb->prepare( "SELECT id,name,sku,unit,sale_price,purchase_price,min_stock,track_stock FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE id=%d AND status='active'", $product_id ) );
                if ( ! $product ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'کالا دیگر فعال نیست.' );
                    return;
                }
                $stocks = $wpdb->get_results( $wpdb->prepare( 'SELECT w.name,s.quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' s INNER JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=s.warehouse_id WHERE s.product_id=%d ORDER BY w.name', $product_id ) );
                $lines = array( '📦 ' . $product->name, 'کد: ' . ( $product->sku ?: '—' ), 'واحد: ' . $product->unit, 'قیمت فروش: ' . self::format_money( $product->sale_price ) );
                if ( WBSJ_ACC_Database::can_view_purchase_price( $wp_user ) ) { $lines[] = 'قیمت خرید: ' . self::format_money( $product->purchase_price ); }
                $lines[] = 'موجودی انبارها:';
                foreach ( $stocks as $stock_row ) { $lines[] = '• ' . $stock_row->name . ': ' . self::format_quantity( $stock_row->quantity ) . ' ' . $product->unit; }
                if ( empty( $stocks ) ) { $lines[] = 'برای این کالا موجودی ثبت نشده است.'; }
                self::clear_session( $telegram_id );
                self::send_message( $chat_id, implode( "\n", $lines ) );
                return;

            case 'telegram_delete_draft_lookup':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_edit_sales', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'delete_draft_permission_revoked' );
                    return;
                }
                $needle = sanitize_text_field( $input );
                $invoice = $wpdb->get_row( $wpdb->prepare( "SELECT id,invoice_no,total FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE type='sale' AND status='draft' AND (invoice_no=%s OR id=%d) LIMIT 1", $needle, self::parse_id( $needle ) ) );
                if ( ! $invoice ) {
                    self::send_message( $chat_id, 'پیش‌نویس فروش با این شماره پیدا نشد. شماره دیگری وارد کنید یا /cancel.' );
                    return;
                }
                $context['delete_invoice_id'] = absint( $invoice->id );
                $context['delete_invoice_no'] = $invoice->invoice_no;
                self::save_session( $telegram_id, 'telegram_delete_draft_confirm', $context );
                self::send_message( $chat_id, 'پیش‌نویس ' . $invoice->invoice_no . ' به مبلغ ' . self::format_money( $invoice->total ) . " پیدا شد. حذف شود؟ بله یا خیر." );
                return;

            case 'telegram_delete_draft_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای حذف «بله» یا برای انصراف «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_main_menu( $chat_id, 'حذف فاکتور لغو شد؛ هیچ تغییری انجام نشد.', $wp_user );
                    return;
                }
                $delete_id = absint( $context['delete_invoice_id'] ?? 0 );
                $delete_invoice = $wpdb->get_row( $wpdb->prepare( "SELECT id,invoice_no FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE id=%d AND type='sale' AND status='draft'", $delete_id ) );
                if ( ! $delete_invoice ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'این پیش‌نویس دیگر قابل حذف نیست یا قبلاً تغییر وضعیت داده است.' );
                    return;
                }
                $tx = WBSJ_ACC_Database::begin_transaction();
                if ( is_wp_error( $tx ) ) {
                    self::send_message( $chat_id, 'شروع عملیات حذف ناموفق بود: ' . $tx->get_error_message() );
                    return;
                }
                $wpdb->delete( WBSJ_ACC_Database::table( 'invoice_items' ), array( 'invoice_id' => $delete_id ) );
                $deleted = $wpdb->delete( WBSJ_ACC_Database::table( 'invoices' ), array( 'id' => $delete_id, 'status' => 'draft' ) );
                if ( ! $deleted ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    self::send_message( $chat_id, 'حذف پیش‌نویس انجام نشد؛ وضعیت پایگاه داده تغییر نکرد.' );
                    return;
                }
                WBSJ_ACC_Database::commit_transaction();
                WBSJ_ACC_Services::log( 'invoice_draft_deleted_telegram', 'invoice', $delete_id, $delete_invoice->invoice_no );
                self::clear_session( $telegram_id );
                self::send_main_menu( $chat_id, 'پیش‌نویس ' . $delete_invoice->invoice_no . ' حذف شد.', $wp_user );
                return;

            case 'telegram_archive_product_lookup':
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_manage_products', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'archive_product_permission_revoked' );
                    return;
                }
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,name,sku,barcode FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' AND (name LIKE %s OR sku LIKE %s OR barcode LIKE %s OR id=%d) ORDER BY name ASC LIMIT 10", $like, $like, $like, self::parse_id( $needle ) ) );
                if ( empty( $rows ) ) {
                    self::send_message( $chat_id, 'کالای فعالی پیدا نشد. نام یا کد دیگری وارد کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'telegram_archive_product_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'کالای موردنظر را انتخاب کنید:', $rows, static function ( $row ) { return '#' . absint( $row->id ) . ' — ' . $row->name . ' | ' . $row->sku; } ) );
                return;

            case 'telegram_archive_product_select':
                $product_id = self::parse_id( $input );
                if ( ! $product_id || ! in_array( $product_id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه کالا در فهرست آخر نیست؛ یکی از شناسه‌های نمایش‌داده‌شده را وارد کنید.' );
                    return;
                }
                $product = $wpdb->get_row( $wpdb->prepare( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE id=%d AND status='active'", $product_id ) );
                if ( ! $product ) {
                    self::send_message( $chat_id, 'کالا دیگر فعال نیست.' );
                    self::clear_session( $telegram_id );
                    return;
                }
                $context['archive_product_id'] = absint( $product->id );
                $context['archive_product_name'] = $product->name;
                self::save_session( $telegram_id, 'telegram_archive_product_confirm', $context );
                self::send_message( $chat_id, 'کالا: ' . $product->name . "\nاز فهرست فعال خارج شود؟ فقط در صورت صفر بودن موجودی و نبود رزرو فعال انجام می‌شود. بله یا خیر." );
                return;

            case 'telegram_archive_product_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای تأیید «بله» یا برای انصراف «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_main_menu( $chat_id, 'خروج کالا از فهرست لغو شد.', $wp_user );
                    return;
                }
                $archive_id = absint( $context['archive_product_id'] ?? 0 );
                $stock_qty = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(quantity),0) FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE product_id=%d', $archive_id ) );
                $reserved_qty = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(GREATEST(0,quantity_milli-fulfilled_milli)),0) FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE product_id=%d AND status='active'", $archive_id ) );
                if ( abs( $stock_qty ) > 0.0005 || $reserved_qty > 0 ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'کالا موجودی یا رزرو فعال دارد؛ ابتدا با سند خروج موجودی را صفر و رزروها را تعیین تکلیف کنید. هیچ تغییری انجام نشد.' );
                    return;
                }
                $updated = $wpdb->update( WBSJ_ACC_Database::table( 'products' ), array( 'status' => 'archived', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $archive_id, 'status' => 'active' ) );
                if ( false === $updated ) {
                    self::send_message( $chat_id, 'خروج کالا از فهرست فعال انجام نشد.' );
                    return;
                }
                WBSJ_ACC_Services::log( 'product_archived_telegram', 'product', $archive_id, $context['archive_product_name'] ?? '' );
                self::clear_session( $telegram_id );
                self::send_main_menu( $chat_id, 'کالا از فهرست فعال خارج شد؛ سوابق آن حفظ شده است.', $wp_user );
                return;

            case 'invoice_customer_search':
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $customers_table = WBSJ_ACC_Database::table( 'customers' );
                $id = self::parse_id( $needle );
                $rows = $wpdb->get_results( $wpdb->prepare(
                    "SELECT id,name,phone FROM $customers_table WHERE status='active' AND (name LIKE %s OR phone LIKE %s OR id=%d) ORDER BY (id=%d) DESC,name ASC LIMIT 10",
                    $like, $like, $id, $id
                ) );
                if ( empty( $rows ) ) {
                    $context['manual_customer_name'] = $needle;
                    self::save_session( $telegram_id, 'invoice_customer_manual_confirm', $context );
                    self::send_message( $chat_id, 'مشتری فعالی پیدا نشد. آیا مشتری جدیدی با نام «' . $needle . '» ایجاد شود؟ پاسخ بله یا خیر.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'invoice_customer_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'مشتریان پیدا‌شده:', $rows, static function ( $row ) {
                    return '#' . absint( $row->id ) . ' — ' . $row->name . ( $row->phone ? ' | ' . $row->phone : '' );
                } ) );
                return;

            case 'invoice_customer_manual_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای ایجاد مشتری جدید «بله» یا برای جستجوی دوباره «خیر» را بفرستید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::save_session( $telegram_id, 'invoice_customer_search', $context );
                    self::send_message( $chat_id, 'نام یا شماره مشتری را دوباره ارسال کنید.' );
                    return;
                }
                $new_customer_id = WBSJ_ACC_Services::save_contact( 'customer', array( 'name' => $context['manual_customer_name'] ?? '' ) );
                if ( is_wp_error( $new_customer_id ) ) {
                    self::send_message( $chat_id, 'ثبت مشتری انجام نشد: ' . $new_customer_id->get_error_message() );
                    return;
                }
                $context['customer_id'] = absint( $new_customer_id );
                $context['customer_name'] = sanitize_text_field( $context['manual_customer_name'] ?? '' );
                unset( $context['manual_customer_name'] );
                $warehouses = $wpdb->get_results( 'SELECT id,name FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name ASC LIMIT 15" );
                if ( empty( $warehouses ) ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'مشتری ثبت شد اما انبار فعالی وجود ندارد. ابتدا انبار تعریف کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $warehouses, 'id' ) );
                if ( 1 === count( $warehouses ) ) {
                    $context['warehouse_id'] = absint( $warehouses[0]->id );
                    $context['warehouse_name'] = $warehouses[0]->name;
                    self::save_session( $telegram_id, 'invoice_deduct_stock', $context );
                    self::send_message( $chat_id, 'مشتری جدید ثبت شد: ' . $context['customer_name'] . "\nانبار: " . $context['warehouse_name'] . "\nکسر موجودی هنگام قطعی‌سازی؟ بله یا خیر." );
                } else {
                    self::save_session( $telegram_id, 'invoice_warehouse_select', $context );
                    self::send_message( $chat_id, self::workflow_candidates_text( 'مشتری ثبت شد. انبار را انتخاب کنید:', $warehouses, static function ( $row ) { return '#' . absint( $row->id ) . ' — ' . $row->name; } ) );
                }
                return;

            case 'invoice_customer_select':
                $id = self::parse_id( $input );
                if ( ! $id || ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه مشتری در فهرست آخر نیست. یکی از شناسه‌های نمایش‌داده‌شده را وارد کنید.' );
                    return;
                }
                $customer = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name FROM ' . WBSJ_ACC_Database::table( 'customers' ) . " WHERE id=%d AND status='active'", $id ) );
                if ( ! $customer ) {
                    self::send_message( $chat_id, 'مشتری دیگر فعال نیست. نام مشتری دیگری را جستجو کنید.' );
                    self::save_session( $telegram_id, 'invoice_customer_search', $context );
                    return;
                }
                $context['customer_id'] = absint( $customer->id );
                $context['customer_name'] = $customer->name;
                $warehouses = $wpdb->get_results( 'SELECT id,name FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name ASC LIMIT 15" );
                if ( empty( $warehouses ) ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'هیچ انبار فعالی برای ثبت فاکتور وجود ندارد. ابتدا یک انبار در پیشخوان تعریف کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $warehouses, 'id' ) );
                if ( 1 === count( $warehouses ) ) {
                    $context['warehouse_id'] = absint( $warehouses[0]->id );
                    $context['warehouse_name'] = $warehouses[0]->name;
                    self::save_session( $telegram_id, 'invoice_deduct_stock', $context );
                    self::send_message( $chat_id, 'مشتری: ' . $customer->name . "\nانبار: " . $warehouses[0]->name . "\n\nکسر موجودی کالا هنگام قطعی‌سازی فاکتور انجام شود؟ پاسخ بله یا خیر را ارسال کنید." );
                    return;
                }
                self::save_session( $telegram_id, 'invoice_warehouse_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'انبار فعال را انتخاب کنید:', $warehouses, static function ( $row ) {
                    return '#' . absint( $row->id ) . ' — ' . $row->name;
                } ) );
                return;

            case 'invoice_warehouse_select':
                $id = self::parse_id( $input );
                if ( ! $id || ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه انبار در فهرست آخر نیست. یکی از شناسه‌ها را ارسال کنید.' );
                    return;
                }
                $warehouse = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE id=%d AND status='active'", $id ) );
                if ( ! $warehouse ) {
                    self::send_message( $chat_id, 'انبار انتخاب‌شده دیگر فعال نیست. دوباره تلاش کنید.' );
                    return;
                }
                $context['warehouse_id'] = absint( $warehouse->id );
                $context['warehouse_name'] = $warehouse->name;
                self::save_session( $telegram_id, 'invoice_deduct_stock', $context );
                self::send_message( $chat_id, 'انبار: ' . $warehouse->name . "\n\nکسر موجودی کالا هنگام قطعی‌سازی فاکتور انجام شود؟ پاسخ بله یا خیر را ارسال کنید." );
                return;

            case 'invoice_deduct_stock':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'لطفاً فقط «بله» یا «خیر» ارسال کنید.' );
                    return;
                }
                $context['deduct_stock'] = $yes_no ? 1 : 0;
                self::save_session( $telegram_id, 'invoice_product_search', $context );
                self::send_message( $chat_id, "نام، کد کالا یا بارکد کالا را ارسال کنید.\nپس از افزودن حداقل یک کالا، برای پایان کلمه «پایان» را بفرستید." );
                return;

            case 'invoice_product_search':
                if ( count( $context['items'] ?? array() ) >= 10 && ! in_array( strtolower( $input ), array( 'پایان', 'تمام', 'done', 'finish' ), true ) ) {
                    self::send_message( $chat_id, 'برای خوانایی پیش‌نمایش، هر فاکتور تلگرامی حداکثر ۱۰ ردیف کالا دارد. برای ادامه «پایان» را ارسال کنید.' );
                    return;
                }
                if ( in_array( strtolower( $input ), array( 'پایان', 'تمام', 'done', 'finish' ), true ) ) {
                    if ( empty( $context['items'] ) ) {
                        self::send_message( $chat_id, 'هنوز کالایی به فاکتور اضافه نشده است. ابتدا یک کالا انتخاب کنید.' );
                        return;
                    }
                    $this->send_invoice_draft_preview( $chat_id, $telegram_id, $context );
                    return;
                }
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $id = self::parse_id( $needle );
                $products = WBSJ_ACC_Database::table( 'products' );
                $rows = $wpdb->get_results( $wpdb->prepare(
                    "SELECT id,name,sku,barcode,unit,sale_price,track_stock,unlimited_stock FROM $products WHERE status='active' AND (name LIKE %s OR alt_name LIKE %s OR sku LIKE %s OR barcode LIKE %s OR id=%d) ORDER BY (id=%d) DESC,name ASC LIMIT 10",
                    $like, $like, $like, $like, $id, $id
                ) );
                if ( empty( $rows ) ) {
                    $context['manual_product_name'] = $needle;
                    self::save_session( $telegram_id, 'invoice_manual_product_confirm', $context );
                    self::send_message( $chat_id, 'کالایی پیدا نشد. آیا «' . $needle . '» به‌صورت قلم دستی (بدون کسر موجودی مستقل) به فاکتور اضافه شود؟ پاسخ بله یا خیر.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'invoice_product_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'کالاهای پیدا‌شده:', $rows, static function ( $row ) {
                    return '#' . absint( $row->id ) . ' — ' . $row->name . ' | ' . ( $row->sku ? $row->sku : 'بدون کد' ) . ' | ' . self::format_money( $row->sale_price ) . ' / ' . $row->unit;
                } ) );
                return;

            case 'invoice_manual_product_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای افزودن قلم دستی «بله» یا برای جستجوی مجدد «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    unset( $context['manual_product_name'] );
                    self::save_session( $telegram_id, 'invoice_product_search', $context );
                    self::send_message( $chat_id, 'نام، کد یا بارکد کالای دیگری را ارسال کنید.' );
                    return;
                }
                self::save_session( $telegram_id, 'invoice_manual_product_unit', $context );
                self::send_message( $chat_id, 'واحد این قلم را وارد کنید؛ مانند عدد، متر، بسته یا کیلوگرم.' );
                return;

            case 'invoice_manual_product_unit':
                $unit = sanitize_text_field( $input );
                if ( '' === $unit || strlen( $unit ) > 40 ) {
                    self::send_message( $chat_id, 'واحد معتبر وارد کنید (حداکثر ۴۰ نویسه).' );
                    return;
                }
                $context['manual_product_unit'] = $unit;
                self::save_session( $telegram_id, 'invoice_manual_product_price', $context );
                self::send_message( $chat_id, 'قیمت واحد را به ' . WBSJ_ACC_Currency::label() . ' وارد کنید.' );
                return;

            case 'invoice_manual_product_price':
                $price = self::parse_amount( $input );
                if ( $price < 1 ) {
                    self::send_message( $chat_id, 'قیمت باید بیشتر از صفر باشد؛ فقط عدد وارد کنید.' );
                    return;
                }
                $context['manual_product_price'] = $price;
                self::save_session( $telegram_id, 'invoice_manual_product_quantity', $context );
                self::send_message( $chat_id, 'مقدار را وارد کنید؛ نمونه: 2 یا 1.500.' );
                return;

            case 'invoice_manual_product_quantity':
                $quantity = self::parse_quantity( $input );
                if ( '' === $quantity ) {
                    self::send_message( $chat_id, 'مقدار معتبر وارد کنید؛ نمونه: 2 یا 1.500.' );
                    return;
                }
                $context['items'][] = array(
                    'product_id' => 0,
                    'manual_name' => sanitize_text_field( $context['manual_product_name'] ?? '' ),
                    'manual_unit' => sanitize_text_field( $context['manual_product_unit'] ?? 'عدد' ),
                    'name' => sanitize_text_field( $context['manual_product_name'] ?? '' ),
                    'unit' => sanitize_text_field( $context['manual_product_unit'] ?? 'عدد' ),
                    'quantity' => $quantity,
                    'unit_price' => absint( $context['manual_product_price'] ?? 0 ),
                );
                $manual_name = $context['manual_product_name'] ?? 'قلم دستی';
                unset( $context['manual_product_name'], $context['manual_product_unit'], $context['manual_product_price'] );
                self::save_session( $telegram_id, 'invoice_product_search', $context );
                self::send_message( $chat_id, 'قلم دستی «' . $manual_name . '» اضافه شد. این قلم به‌عنوان خدمت/قلم بدون کنترل موجودی ثبت خواهد شد. کالای بعدی را جستجو کنید یا «پایان» را بفرستید.' );
                return;

            case 'invoice_product_select':
                $id = self::parse_id( $input );
                if ( ! $id || ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه کالا در فهرست آخر نیست. یکی از شناسه‌ها را وارد کنید.' );
                    return;
                }
                $product = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,sku,unit,sale_price,track_stock,unlimited_stock FROM ' . WBSJ_ACC_Database::table( 'products' ) . " WHERE id=%d AND status='active'", $id ) );
                if ( ! $product ) {
                    self::send_message( $chat_id, 'کالای انتخاب‌شده دیگر فعال نیست. دوباره جستجو کنید.' );
                    self::save_session( $telegram_id, 'invoice_product_search', $context );
                    return;
                }
                $stock_text = 'کنترل موجودی: بدون محدودیت';
                if ( ! empty( $product->track_stock ) && empty( $product->unlimited_stock ) ) {
                    $stock_qty = $wpdb->get_var( $wpdb->prepare(
                        'SELECT quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE warehouse_id=%d AND product_id=%d',
                        absint( $context['warehouse_id'] ), absint( $product->id )
                    ) );
                    $stock_text = 'موجودی فیزیکی انبار: ' . self::format_quantity( $stock_qty ?: 0 ) . ' ' . $product->unit;
                }
                $context['current_product'] = array(
                    'product_id' => absint( $product->id ),
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'unit' => $product->unit,
                    'unit_price' => absint( $product->sale_price ),
                );
                if ( absint( $product->sale_price ) < 1 ) {
                    self::save_session( $telegram_id, 'invoice_price', $context );
                    self::send_message( $chat_id, 'برای کالای «' . $product->name . '» قیمت فروش ثبت نشده است. قیمت واحد را به ' . WBSJ_ACC_Currency::label() . ' وارد کنید.' );
                    return;
                }
                self::save_session( $telegram_id, 'invoice_quantity', $context );
                self::send_message( $chat_id, 'کالا: ' . $product->name . "\nقیمت فروش واحد: " . self::format_money( $product->sale_price ) . "\n" . $stock_text . "\n\nمقدار موردنظر را به واحد «" . $product->unit . "» ارسال کنید (مثلاً 2 یا 1.500)." );
                return;

            case 'invoice_price':
                $price = self::parse_amount( $input );
                if ( $price < 1 || empty( $context['current_product']['product_id'] ) ) {
                    self::send_message( $chat_id, 'قیمت واحد باید بیشتر از صفر و به ' . WBSJ_ACC_Currency::label() . ' باشد.' );
                    return;
                }
                $context['current_product']['unit_price'] = $price;
                self::save_session( $telegram_id, 'invoice_quantity', $context );
                self::send_message( $chat_id, 'قیمت واحد ثبت شد: ' . self::format_money( $price ) . "\nحالا مقدار را به واحد «" . $context['current_product']['unit'] . '» وارد کنید.' );
                return;

            case 'invoice_quantity':
                $quantity = self::parse_quantity( $input );
                if ( '' === $quantity || empty( $context['current_product']['product_id'] ) ) {
                    self::send_message( $chat_id, 'مقدار معتبر وارد کنید؛ نمونه: 2 یا 1.500. حداکثر سه رقم اعشار مجاز است.' );
                    return;
                }
                $product = $context['current_product'];
                $context['items'][] = array(
                    'product_id' => absint( $product['product_id'] ),
                    'quantity' => $quantity,
                    'unit_price' => absint( $product['unit_price'] ),
                );
                unset( $context['current_product'], $context['candidate_ids'] );
                self::save_session( $telegram_id, 'invoice_product_search', $context );
                self::send_message( $chat_id, 'کالای «' . $product['name'] . '» با مقدار ' . self::format_quantity( $quantity ) . ' ' . $product['unit'] . ' اضافه شد.' . "\nکالای بعدی را جستجو کنید یا «پایان» را بفرستید." );
                return;

            case 'invoice_draft_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای ثبت پیش‌نویس «بله» و برای لغو «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_main_menu( $chat_id, 'ثبت پیش‌نویس لغو شد؛ فاکتوری ایجاد نشد.', $wp_user );
                    return;
                }
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_create_sales', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'create_invoice_permission_revoked' );
                    return;
                }
                if ( empty( $context['request_token'] ) ) {
                    $context['request_token'] = wp_generate_uuid4();
                }
                self::save_session( $telegram_id, 'invoice_draft_confirm', $context );
                $invoice_id = WBSJ_ACC_Services::save_invoice( array(
                    'type' => 'sale',
                    'party_id' => absint( $context['customer_id'] ),
                    'warehouse_id' => absint( $context['warehouse_id'] ),
                    'invoice_date' => $context['invoice_date'] ?? current_time( 'Y-m-d' ),
                    'deduct_stock' => ! empty( $context['deduct_stock'] ) ? 1 : 0,
                    'request_token' => $context['request_token'],
                    'notes' => 'ایجاد از طریق ربات تلگرام WBSJ ACC',
                ), $context['items'] );
                if ( is_wp_error( $invoice_id ) ) {
                    self::send_message( $chat_id, 'پیش‌نویس ایجاد نشد: ' . $invoice_id->get_error_message() . "\nمی‌توانید دوباره «بله» را ارسال کنید یا /cancel را بفرستید." );
                    return;
                }
                $context['invoice_id'] = absint( $invoice_id );
                unset( $context['candidate_ids'], $context['current_product'] );
                $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT invoice_no,status FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', absint( $invoice_id ) ) );
                if ( $invoice && 'draft' === $invoice->status && self::user_can_any( $wp_user, array( 'wbsj_acc_issue_sales', 'manage_options' ) ) ) {
                    self::save_session( $telegram_id, 'invoice_issue_confirm', $context );
                    $this->send_invoice_summary( $chat_id, absint( $invoice_id ), absint( $wp_user->ID ) );
                    self::send_message( $chat_id, 'پیش‌نویس ' . $invoice->invoice_no . " ثبت شد.\nآیا فاکتور را قطعی و موجودی انبار را طبق تنظیم بالا اعمال کنیم؟ پاسخ بله یا خیر." );
                } else {
                    self::clear_session( $telegram_id );
                    $this->send_invoice_summary( $chat_id, absint( $invoice_id ), absint( $wp_user->ID ) );
                    self::send_message( $chat_id, 'پیش‌نویس ثبت شد. حساب شما مجوز قطعی‌سازی فاکتور را ندارد؛ برای ادامه با مدیر سامانه هماهنگ کنید.' );
                }
                self::log_event( $telegram_id, $chat_id, $update_id, 'invoice_draft_created', 'success', 'Sales invoice draft #' . absint( $invoice_id ) . ' created through Telegram.' );
                return;

            case 'invoice_issue_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای قطعی‌سازی «بله» و برای نگه‌داشتن پیش‌نویس «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'فاکتور به‌صورت پیش‌نویس باقی ماند و هنوز هیچ گردش مالی یا کسر موجودی انجام نشده است.' );
                    return;
                }
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_issue_sales', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'issue_invoice_permission_revoked' );
                    return;
                }
                $invoice_id = absint( $context['invoice_id'] ?? 0 );
                $issued = WBSJ_ACC_Services::issue_invoice( $invoice_id );
                if ( is_wp_error( $issued ) ) {
                    $current = $wpdb->get_row( $wpdb->prepare( 'SELECT status,invoice_no FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $invoice_id ) );
                    if ( ! $current || 'issued' !== $current->status ) {
                        self::send_message( $chat_id, 'قطعی‌سازی انجام نشد: ' . $issued->get_error_message() . "\nاگر مشکل موجودی یا دوره مالی است، پس از رفع آن دوباره «بله» را بفرستید؛ یا /cancel کنید." );
                        return;
                    }
                }
                self::clear_session( $telegram_id );
                $this->send_invoice_summary( $chat_id, $invoice_id, absint( $wp_user->ID ) );
                self::send_message( $chat_id, 'فاکتور با موفقیت قطعی شد. عملیات ثبت‌شده در سوابق سامانه قابل پیگیری است.' );
                self::log_event( $telegram_id, $chat_id, $update_id, 'invoice_issued', 'success', 'Sales invoice #' . $invoice_id . ' issued through Telegram.' );
                return;

            case 'payment_invoice_search':
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $id = self::parse_id( $needle );
                $invoices = WBSJ_ACC_Database::table( 'invoices' );
                $customers = WBSJ_ACC_Database::table( 'customers' );
                $rows = $wpdb->get_results( $wpdb->prepare(
                    "SELECT i.id,i.invoice_no,i.due,i.total,i.invoice_date,c.name AS customer_name FROM $invoices i INNER JOIN $customers c ON c.id=i.party_id WHERE i.type='sale' AND i.status='issued' AND i.due>0 AND (i.invoice_no LIKE %s OR c.name LIKE %s OR c.phone LIKE %s OR i.id=%d) ORDER BY (i.id=%d) DESC,i.invoice_date DESC,i.id DESC LIMIT 10",
                    $like, $like, $like, $id, $id
                ) );
                if ( empty( $rows ) ) {
                    self::send_message( $chat_id, 'فاکتور فروش قطعی با مانده مثبت پیدا نشد. شماره فاکتور یا نام مشتری دیگری وارد کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'payment_invoice_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'فاکتورهای دارای مانده:', $rows, static function ( $row ) {
                    return '#' . absint( $row->id ) . ' — ' . $row->invoice_no . ' | ' . $row->customer_name . ' | مانده: ' . self::format_money( $row->due );
                } ) );
                return;

            case 'payment_invoice_select':
                $id = self::parse_id( $input );
                if ( ! $id || ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه فاکتور در فهرست آخر نیست. یکی از شناسه‌ها را ارسال کنید.' );
                    return;
                }
                $invoice = $wpdb->get_row( $wpdb->prepare(
                    'SELECT i.id,i.invoice_no,i.due,c.name AS customer_name FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' i INNER JOIN ' . WBSJ_ACC_Database::table( 'customers' ) . " c ON c.id=i.party_id WHERE i.id=%d AND i.type='sale' AND i.status='issued' AND i.due>0",
                    $id
                ) );
                if ( ! $invoice ) {
                    self::send_message( $chat_id, 'فاکتور دیگر مانده قابل دریافت ندارد. فاکتور دیگری جستجو کنید.' );
                    self::save_session( $telegram_id, 'payment_invoice_search', $context );
                    return;
                }
                $context['invoice_id'] = absint( $invoice->id );
                $context['invoice_no'] = $invoice->invoice_no;
                $context['customer_name'] = $invoice->customer_name;
                $context['due'] = absint( $invoice->due );
                self::save_session( $telegram_id, 'payment_amount', $context );
                self::send_message( $chat_id, 'فاکتور: ' . $invoice->invoice_no . "\nمشتری: " . $invoice->customer_name . "\nمانده قابل دریافت: " . self::format_money( $invoice->due ) . "\n\nمبلغ دریافتی را به " . WBSJ_ACC_Currency::label() . " وارد کنید." );
                return;

            case 'payment_amount':
                $amount = self::parse_amount( $input );
                if ( $amount < 1 || $amount > absint( $context['due'] ?? 0 ) ) {
                    self::send_message( $chat_id, 'مبلغ باید بیشتر از صفر و حداکثر برابر مانده فاکتور (' . self::format_money( absint( $context['due'] ?? 0 ) ) . ') باشد. مبلغ را به ' . WBSJ_ACC_Currency::label() . ' وارد کنید.' );
                    return;
                }
                $context['amount'] = $amount;
                $this->prompt_treasury_selection( $chat_id, $telegram_id, $context, 'payment' );
                return;

            case 'payment_treasury_select':
                $id = self::parse_id( $input );
                if ( ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه صندوق/بانک در فهرست آخر نیست. یکی از شناسه‌ها یا 0 را وارد کنید.' );
                    return;
                }
                $context['treasury_account_id'] = $id;
                $account = null;
                if ( $id ) {
                    $account = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,account_type FROM ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active'", $id ) );
                    if ( ! $account ) {
                        self::send_message( $chat_id, 'حساب خزانه انتخاب‌شده دیگر فعال نیست. دوباره انتخاب کنید.' );
                        return;
                    }
                }
                $context['method'] = $account && 'cash' !== $account->account_type ? 'bank' : 'cash';
                $context['request_token'] = $context['request_token'] ?? wp_generate_uuid4();
                $context['payment_date'] = $context['payment_date'] ?? current_time( 'Y-m-d' );
                self::save_session( $telegram_id, 'payment_confirm', $context );
                self::send_message( $chat_id, "پیش‌نمایش دریافت وجه\nفاکتور: " . $context['invoice_no'] . "\nمشتری: " . $context['customer_name'] . "\nمبلغ: " . self::format_money( $context['amount'] ) . "\nحساب دریافت: " . ( $account ? $account->name : 'حساب پیش‌فرض سیستم' ) . "\nمانده قبل از دریافت: " . self::format_money( $context['due'] ) . "\n\nبرای ثبت نهایی «بله» و برای لغو «خیر» را ارسال کنید." );
                return;

            case 'payment_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای ثبت دریافت «بله» و برای لغو «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'ثبت دریافت لغو شد؛ هیچ پرداختی ثبت نشد.' );
                    return;
                }
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_create_payment', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'create_payment_permission_revoked' );
                    return;
                }
                $result = WBSJ_ACC_Services::add_payment( array(
                    'invoice_id' => absint( $context['invoice_id'] ),
                    'amount' => absint( $context['amount'] ),
                    'payment_date' => $context['payment_date'] ?? current_time( 'Y-m-d' ),
                    'method' => $context['method'] ?? 'cash',
                    'treasury_account_id' => absint( $context['treasury_account_id'] ?? 0 ),
                    'request_token' => $context['request_token'],
                    'notes' => 'ثبت از طریق ربات تلگرام WBSJ ACC',
                ) );
                if ( is_wp_error( $result ) ) {
                    self::send_message( $chat_id, 'ثبت دریافت انجام نشد: ' . $result->get_error_message() . "\nمی‌توانید پس از رفع مشکل دوباره «بله» را بفرستید یا /cancel کنید." );
                    return;
                }
                $due = $wpdb->get_var( $wpdb->prepare( 'SELECT due FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', absint( $context['invoice_id'] ) ) );
                self::clear_session( $telegram_id );
                self::send_message( $chat_id, '✅ دریافت با موفقیت ثبت شد.' . "\nفاکتور: " . $context['invoice_no'] . "\nمبلغ دریافتی: " . self::format_money( $context['amount'] ) . "\nمانده جدید فاکتور: " . self::format_money( absint( $due ) ) );
                self::log_event( $telegram_id, $chat_id, $update_id, 'payment_created', 'success', 'Payment recorded for invoice #' . absint( $context['invoice_id'] ) . '.' );
                return;

            case 'expense_title':
                $title = sanitize_text_field( $input );
                if ( '' === $title || strlen( $title ) > 180 ) {
                    self::send_message( $chat_id, 'عنوان هزینه را کوتاه و معتبر وارد کنید.' );
                    return;
                }
                $context['title'] = $title;
                self::save_session( $telegram_id, 'expense_amount', $context );
                self::send_message( $chat_id, 'مبلغ هزینه را به ' . WBSJ_ACC_Currency::label() . ' وارد کنید (فقط عدد؛ مثال: 1250000).' );
                return;

            case 'expense_amount':
                $amount = self::parse_amount( $input );
                if ( $amount < 1 ) {
                    self::send_message( $chat_id, 'مبلغ معتبر و بیشتر از صفر وارد کنید؛ مبلغ بر اساس واحد انتخابی تنظیمات است.' );
                    return;
                }
                $context['amount'] = $amount;
                self::save_session( $telegram_id, 'expense_category', $context );
                self::send_message( $chat_id, 'دسته‌بندی هزینه را وارد کنید؛ اگر دسته‌بندی لازم نیست، یک خط تیره (-) بفرستید.' );
                return;

            case 'expense_category':
                $context['category'] = '-' === $input ? '' : sanitize_text_field( $input );
                $this->prompt_treasury_selection( $chat_id, $telegram_id, $context, 'expense' );
                return;

            case 'expense_treasury_select':
                $id = self::parse_id( $input );
                if ( ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه صندوق/بانک در فهرست آخر نیست. یکی از شناسه‌ها یا 0 را وارد کنید.' );
                    return;
                }
                $context['treasury_account_id'] = $id;
                $account = null;
                if ( $id ) {
                    $account = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,account_type FROM ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active'", $id ) );
                    if ( ! $account ) {
                        self::send_message( $chat_id, 'حساب خزانه انتخاب‌شده دیگر فعال نیست. دوباره انتخاب کنید.' );
                        return;
                    }
                }
                $context['method'] = $account && 'cash' !== $account->account_type ? 'bank' : 'cash';
                $context['request_token'] = $context['request_token'] ?? wp_generate_uuid4();
                $context['expense_date'] = $context['expense_date'] ?? current_time( 'Y-m-d' );
                self::save_session( $telegram_id, 'expense_confirm', $context );
                self::send_message( $chat_id, "پیش‌نمایش هزینه\nعنوان: " . $context['title'] . "\nدسته: " . ( $context['category'] ?: 'بدون دسته‌بندی' ) . "\nمبلغ: " . self::format_money( $context['amount'] ) . "\nحساب پرداخت: " . ( $account ? $account->name : 'حساب پیش‌فرض سیستم' ) . "\n\nبرای ثبت نهایی «بله» و برای لغو «خیر» را ارسال کنید." );
                return;

            case 'expense_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای ثبت هزینه «بله» و برای لغو «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'ثبت هزینه لغو شد؛ هیچ هزینه‌ای ثبت نشد.' );
                    return;
                }
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_create_expense', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'create_expense_permission_revoked' );
                    return;
                }
                $expense_id = WBSJ_ACC_Services::add_expense( array(
                    'title' => $context['title'],
                    'category' => $context['category'] ?? '',
                    'amount' => absint( $context['amount'] ),
                    'expense_date' => $context['expense_date'] ?? current_time( 'Y-m-d' ),
                    'method' => $context['method'] ?? 'cash',
                    'treasury_account_id' => absint( $context['treasury_account_id'] ?? 0 ),
                    'request_token' => $context['request_token'],
                    'notes' => 'ثبت از طریق ربات تلگرام WBSJ ACC',
                ) );
                if ( is_wp_error( $expense_id ) ) {
                    self::send_message( $chat_id, 'ثبت هزینه انجام نشد: ' . $expense_id->get_error_message() . "\nپس از رفع مشکل دوباره «بله» را بفرستید یا /cancel کنید." );
                    return;
                }
                self::clear_session( $telegram_id );
                self::send_message( $chat_id, '✅ هزینه با موفقیت ثبت شد.' . "\nشناسه هزینه: #" . absint( $expense_id ) . "\nعنوان: " . $context['title'] . "\nمبلغ: " . self::format_money( $context['amount'] ) );
                self::log_event( $telegram_id, $chat_id, $update_id, 'expense_created', 'success', 'Expense #' . absint( $expense_id ) . ' recorded through Telegram.' );
                return;

            case 'stock_product_search':
                $needle = sanitize_text_field( $input );
                $like = '%' . $wpdb->esc_like( $needle ) . '%';
                $id = self::parse_id( $needle );
                $products = WBSJ_ACC_Database::table( 'products' );
                $rows = $wpdb->get_results( $wpdb->prepare(
                    "SELECT id,name,sku,barcode,unit FROM $products WHERE status='active' AND track_stock=1 AND unlimited_stock=0 AND is_service=0 AND (name LIKE %s OR alt_name LIKE %s OR sku LIKE %s OR barcode LIKE %s OR id=%d) ORDER BY (id=%d) DESC,name ASC LIMIT 10",
                    $like, $like, $like, $like, $id, $id
                ) );
                if ( empty( $rows ) ) {
                    self::send_message( $chat_id, 'کالای انبارگردانی‌شونده‌ای پیدا نشد. نام، کد یا بارکد دیگری وارد کنید.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $rows, 'id' ) );
                self::save_session( $telegram_id, 'stock_product_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'کالاهای قابل اصلاح:', $rows, static function ( $row ) {
                    return '#' . absint( $row->id ) . ' — ' . $row->name . ' | ' . ( $row->sku ? $row->sku : 'بدون کد' ) . ' | ' . $row->unit;
                } ) );
                return;

            case 'stock_product_select':
                $id = self::parse_id( $input );
                if ( ! $id || ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه کالا در فهرست آخر نیست. یکی از شناسه‌ها را ارسال کنید.' );
                    return;
                }
                $product = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,unit FROM ' . WBSJ_ACC_Database::table( 'products' ) . " WHERE id=%d AND status='active' AND track_stock=1 AND is_service=0", $id ) );
                if ( ! $product ) {
                    self::send_message( $chat_id, 'کالا دیگر قابل اصلاح نیست. دوباره جستجو کنید.' );
                    self::save_session( $telegram_id, 'stock_product_search', $context );
                    return;
                }
                $context['product_id'] = absint( $product->id );
                $context['product_name'] = $product->name;
                $context['unit'] = $product->unit;
                $warehouses = $wpdb->get_results( 'SELECT id,name FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name ASC LIMIT 15" );
                if ( empty( $warehouses ) ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'هیچ انبار فعالی وجود ندارد.' );
                    return;
                }
                $context['candidate_ids'] = array_map( 'absint', wp_list_pluck( $warehouses, 'id' ) );
                if ( 1 === count( $warehouses ) ) {
                    $context['warehouse_id'] = absint( $warehouses[0]->id );
                    $context['warehouse_name'] = $warehouses[0]->name;
                    self::save_session( $telegram_id, 'stock_direction', $context );
                    self::send_message( $chat_id, 'کالا: ' . $product->name . "\nانبار: " . $warehouses[0]->name . "\n\nنوع اصلاح را مشخص کنید: «ورود» یا «خروج»." );
                    return;
                }
                self::save_session( $telegram_id, 'stock_warehouse_select', $context );
                self::send_message( $chat_id, self::workflow_candidates_text( 'انبار را انتخاب کنید:', $warehouses, static function ( $row ) {
                    return '#' . absint( $row->id ) . ' — ' . $row->name;
                } ) );
                return;

            case 'stock_warehouse_select':
                $id = self::parse_id( $input );
                if ( ! $id || ! in_array( $id, array_map( 'absint', $context['candidate_ids'] ?? array() ), true ) ) {
                    self::send_message( $chat_id, 'شناسه انبار در فهرست آخر نیست.' );
                    return;
                }
                $warehouse = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE id=%d AND status='active'", $id ) );
                if ( ! $warehouse ) {
                    self::send_message( $chat_id, 'انبار دیگر فعال نیست. دوباره انتخاب کنید.' );
                    return;
                }
                $context['warehouse_id'] = absint( $warehouse->id );
                $context['warehouse_name'] = $warehouse->name;
                self::save_session( $telegram_id, 'stock_direction', $context );
                self::send_message( $chat_id, 'کالا: ' . $context['product_name'] . "\nانبار: " . $warehouse->name . "\n\nنوع اصلاح را مشخص کنید: «ورود» یا «خروج»." );
                return;

            case 'stock_direction':
                $direction = strtolower( self::normalize_digits( $input ) );
                if ( in_array( $direction, array( 'ورود', 'in', '+', 'افزایش' ), true ) ) {
                    $context['direction'] = 'in';
                } elseif ( in_array( $direction, array( 'خروج', 'out', '-', 'کاهش' ), true ) ) {
                    $context['direction'] = 'out';
                } else {
                    self::send_message( $chat_id, 'نوع اصلاح را فقط «ورود» یا «خروج» وارد کنید.' );
                    return;
                }
                self::save_session( $telegram_id, 'stock_quantity', $context );
                self::send_message( $chat_id, 'مقدار اصلاح را به واحد «' . $context['unit'] . '» وارد کنید.' );
                return;

            case 'stock_quantity':
                $quantity = self::parse_quantity( $input );
                if ( '' === $quantity ) {
                    self::send_message( $chat_id, 'مقدار معتبر وارد کنید؛ حداکثر سه رقم اعشار مجاز است.' );
                    return;
                }
                $context['quantity'] = $quantity;
                self::save_session( $telegram_id, 'stock_reason', $context );
                self::send_message( $chat_id, 'علت اصلاح موجودی را بنویسید (مثلاً شمارش فیزیکی، ضایعات یا اصلاح ثبت قبلی).' );
                return;

            case 'stock_reason':
                $reason = sanitize_textarea_field( $input );
                if ( '' === $reason || strlen( $reason ) > 1000 ) {
                    self::send_message( $chat_id, 'علت اصلاح را به‌صورت کوتاه و روشن وارد کنید.' );
                    return;
                }
                $context['reason'] = $reason;
                $context['request_token'] = $context['request_token'] ?? wp_generate_uuid4();
                self::save_session( $telegram_id, 'stock_confirm', $context );
                $current = $wpdb->get_var( $wpdb->prepare(
                    'SELECT quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE warehouse_id=%d AND product_id=%d',
                    absint( $context['warehouse_id'] ), absint( $context['product_id'] )
                ) );
                self::send_message( $chat_id, "پیش‌نمایش اصلاح موجودی\nکالا: " . $context['product_name'] . "\nانبار: " . $context['warehouse_name'] . "\nنوع: " . ( 'in' === $context['direction'] ? 'ورود' : 'خروج' ) . "\nمقدار: " . self::format_quantity( $context['quantity'] ) . ' ' . $context['unit'] . "\nموجودی فعلی: " . self::format_quantity( $current ?: 0 ) . ' ' . $context['unit'] . "\nعلت: " . $context['reason'] . "\n\nبرای ثبت نهایی «بله» و برای لغو «خیر» را ارسال کنید." );
                return;

            case 'stock_confirm':
                $yes_no = self::parse_yes_no( $input );
                if ( null === $yes_no ) {
                    self::send_message( $chat_id, 'برای ثبت اصلاح «بله» و برای لغو «خیر» را ارسال کنید.' );
                    return;
                }
                if ( ! $yes_no ) {
                    self::clear_session( $telegram_id );
                    self::send_message( $chat_id, 'اصلاح موجودی لغو شد؛ هیچ سندی ثبت نشد.' );
                    return;
                }
                if ( ! self::user_can_any( $wp_user, array( 'wbsj_acc_adjust_stock', 'manage_options' ) ) ) {
                    self::clear_session( $telegram_id );
                    self::deny_command( $chat_id, $telegram_id, $update_id, 'adjust_stock_permission_revoked' );
                    return;
                }
                $result = WBSJ_ACC_Services::adjust_stock( array(
                    'product_id' => absint( $context['product_id'] ),
                    'warehouse_id' => absint( $context['warehouse_id'] ),
                    'quantity' => $context['quantity'],
                    'direction' => $context['direction'],
                    'reason' => $context['reason'],
                    'request_token' => $context['request_token'],
                ) );
                if ( is_wp_error( $result ) ) {
                    self::send_message( $chat_id, 'اصلاح موجودی انجام نشد: ' . $result->get_error_message() . "\nپس از رفع مشکل دوباره «بله» را بفرستید یا /cancel کنید." );
                    return;
                }
                $new_qty = $wpdb->get_var( $wpdb->prepare(
                    'SELECT quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE warehouse_id=%d AND product_id=%d',
                    absint( $context['warehouse_id'] ), absint( $context['product_id'] )
                ) );
                self::clear_session( $telegram_id );
                self::send_message( $chat_id, '✅ اصلاح موجودی ثبت شد.' . "\nکالا: " . $context['product_name'] . "\nموجودی جدید: " . self::format_quantity( $new_qty ?: 0 ) . ' ' . $context['unit'] . "\nسند اصلاح در کاردکس انبار ثبت شده است." );
                self::log_event( $telegram_id, $chat_id, $update_id, 'stock_adjusted', 'success', 'Stock adjustment created through Telegram.' );
                return;

            default:
                self::clear_session( $telegram_id );
                self::send_message( $chat_id, 'مرحله قبلی قابل ادامه نیست. از منوی اصلی دوباره شروع کنید.' );
                return;
        }
    }

    private function send_invoice_draft_preview( $chat_id, $telegram_id, $context ) {
        $context['invoice_date'] = $context['invoice_date'] ?? current_time( 'Y-m-d' );
        $lines = array(
            '🧾 پیش‌نمایش پیش‌نویس فاکتور فروش',
            'مشتری: ' . $context['customer_name'],
            'انبار: ' . $context['warehouse_name'],
            'کسر موجودی هنگام قطعی‌سازی: ' . ( ! empty( $context['deduct_stock'] ) ? 'بله' : 'خیر' ),
            '',
        );
        $total = 0;
        foreach ( $context['items'] as $index => $item ) {
            $line_total = (int) round( (int) $item['unit_price'] * (float) $item['quantity'] );
            $total += $line_total;
            $product = $item['name'] ?? ( $item['manual_name'] ?? '' );
            if ( '' === $product ) {
                global $wpdb;
                $product = $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d', absint( $item['product_id'] ) ) );
            }
            $item_unit = $item['unit'] ?? ( $item['manual_unit'] ?? '' );
            $lines[] = ( $index + 1 ) . '. ' . $product . ' — ' . self::format_quantity( $item['quantity'] ) . ( $item_unit ? ' ' . $item_unit : '' ) . ' × ' . self::format_money( (int) $item['unit_price'] ) . ' = ' . self::format_money( $line_total );
        }
        $lines[] = '';
        $lines[] = 'جمع کل تقریبی: ' . self::format_money( $total );
        $lines[] = 'تخفیف، مالیات و حمل در این جریان ساده صفر در نظر گرفته می‌شوند.';
        $lines[] = '';
        $lines[] = 'آیا پیش‌نویس فاکتور در WBSJ ACC ایجاد شود؟ پاسخ بله یا خیر.';
        $context['request_token'] = $context['request_token'] ?? wp_generate_uuid4();
        self::save_session( $telegram_id, 'invoice_draft_confirm', $context );
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function prompt_treasury_selection( $chat_id, $telegram_id, $context, $workflow ) {
        global $wpdb;
        $accounts = $wpdb->get_results( 'SELECT id,name,account_type FROM ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE status='active' ORDER BY account_type,name ASC LIMIT 15" );
        if ( 'expense' === $workflow && empty( $accounts ) ) {
            self::clear_session( $telegram_id );
            self::send_message( $chat_id, 'برای ثبت هزینه باید ابتدا یک صندوق یا حساب بانکی فعال در WBSJ ACC تعریف شود تا موجودی آن کنترل شود. هیچ هزینه‌ای ثبت نشد.' );
            return;
        }
        $context['candidate_ids'] = ( 'payment' === $workflow ) ? array( 0 ) : array();
        foreach ( $accounts as $account ) {
            $context['candidate_ids'][] = absint( $account->id );
        }
        $state = 'payment' === $workflow ? 'payment_treasury_select' : 'expense_treasury_select';
        self::save_session( $telegram_id, $state, $context );
        $lines = array( 'حساب دریافت/پرداخت را انتخاب کنید:' );
        if ( 'payment' === $workflow ) { $lines[] = '#0 — حساب پیش‌فرض سیستم'; }
        foreach ( $accounts as $account ) {
            $kind = 'cash' === $account->account_type ? 'صندوق' : 'بانک';
            $lines[] = '#' . absint( $account->id ) . ' — ' . $account->name . ' (' . $kind . ')';
        }
        $lines[] = '';
        $lines[] = ( 'payment' === $workflow ) ? 'شناسه حساب را ارسال کنید؛ برای حساب پیش‌فرض عدد 0 را بفرستید.' : 'شناسه صندوق یا حساب بانکی را ارسال کنید.';
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private function send_invoice_summary( $chat_id, $invoice_id, $wp_user_id ) {
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT i.*,c.name AS customer_name,w.name AS warehouse_name FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' i LEFT JOIN ' . WBSJ_ACC_Database::table( 'customers' ) . ' c ON c.id=i.party_id LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=i.warehouse_id WHERE i.id=%d',
            absint( $invoice_id )
        ) );
        if ( ! $invoice ) {
            self::send_message( $chat_id, 'فاکتور ثبت شد اما بازیابی جزئیات آن امکان‌پذیر نیست. شناسه: #' . absint( $invoice_id ) );
            return;
        }
        $items = $wpdb->get_results( $wpdb->prepare(
            'SELECT product_name,quantity,unit_name,unit_price,line_total FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d ORDER BY id ASC',
            absint( $invoice_id )
        ) );
        $lines = array(
            '🧾 فاکتور ' . $invoice->invoice_no,
            'وضعیت: ' . ( 'issued' === $invoice->status ? 'قطعی' : 'پیش‌نویس' ),
            'مشتری: ' . $invoice->customer_name,
            'انبار: ' . $invoice->warehouse_name,
            'تاریخ: ' . WBSJ_ACC_Reports::format_date( $invoice->invoice_date ),
            '',
        );
        foreach ( $items as $item ) {
            $lines[] = '• ' . $item->product_name . ' — ' . self::format_quantity( $item->quantity ) . ' ' . $item->unit_name . ' — ' . self::format_money( $item->line_total );
        }
        $lines[] = '';
        $lines[] = 'جمع کل: ' . self::format_money( $invoice->total );
        $lines[] = 'پرداخت‌شده: ' . self::format_money( $invoice->paid );
        $lines[] = 'مانده: ' . self::format_money( $invoice->due );
        $print_url = self::invoice_print_url( absint( $invoice_id ), absint( $wp_user_id ) );
        $lines[] = '';
        $lines[] = 'پیش‌نمایش، چاپ یا دریافت PDF (لینک خصوصی با اعتبار ۲۴ ساعت):';
        $lines[] = $print_url;
        self::send_message( $chat_id, implode( "\n", $lines ) );
    }

    private static function invoice_print_url( $invoice_id, $wp_user_id ) {
        $expires = time() + DAY_IN_SECONDS;
        $signature = hash_hmac( 'sha256', absint( $invoice_id ) . '|' . $expires . '|' . absint( $wp_user_id ), wp_salt( 'auth' ) );
        return add_query_arg( array(
            'action' => 'wbsj_acc_telegram_invoice_print',
            'invoice_id' => absint( $invoice_id ),
            'user_id' => absint( $wp_user_id ),
            'expires' => $expires,
            'sig' => $signature,
        ), set_url_scheme( admin_url( 'admin-post.php' ), 'https' ) );
    }

    public function public_invoice_print() {
        global $wpdb;
        $invoice_id = isset( $_GET['invoice_id'] ) && is_scalar( $_GET['invoice_id'] ) ? absint( wp_unslash( $_GET['invoice_id'] ) ) : 0;
        $wp_user_id = isset( $_GET['user_id'] ) && is_scalar( $_GET['user_id'] ) ? absint( wp_unslash( $_GET['user_id'] ) ) : 0;
        $expires = isset( $_GET['expires'] ) && is_scalar( $_GET['expires'] ) ? absint( wp_unslash( $_GET['expires'] ) ) : 0;
        $signature = isset( $_GET['sig'] ) && is_scalar( $_GET['sig'] ) ? sanitize_text_field( wp_unslash( $_GET['sig'] ) ) : '';
        $expected = hash_hmac( 'sha256', $invoice_id . '|' . $expires . '|' . $wp_user_id, wp_salt( 'auth' ) );
        if ( ! $invoice_id || ! $wp_user_id || $expires < time() || $expires > time() + 2 * DAY_IN_SECONDS || ! hash_equals( $expected, $signature ) ) {
            status_header( 403 );
            nocache_headers();
            wp_die( 'لینک چاپ فاکتور معتبر نیست یا منقضی شده است.' );
        }
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT i.*,COALESCE(c.name,s.name) AS customer_name,COALESCE(c.phone,s.phone) AS customer_phone,COALESCE(c.address,s.address) AS customer_address,COALESCE(c.national_id,s.national_id) AS customer_national_id,c.postal_code AS customer_postal_code,COALESCE(c.company_name,s.name) AS customer_company_name,w.name AS warehouse_name FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' i LEFT JOIN ' . WBSJ_ACC_Database::table( 'customers' ) . ' c ON c.id=i.party_id AND i.type=\'sale\' LEFT JOIN ' . WBSJ_ACC_Database::table( 'suppliers' ) . ' s ON s.id=i.party_id AND i.type=\'service\' LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=i.warehouse_id WHERE i.id=%d',
            $invoice_id
        ) );
        if ( ! $invoice ) {
            status_header( 404 );
            wp_die( 'فاکتور پیدا نشد.' );
        }
        $items = $wpdb->get_results( $wpdb->prepare(
            'SELECT product_name,sku,quantity,unit_name,unit_price,discount,line_total,serial_numbers FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d ORDER BY id ASC',
            $invoice_id
        ) );
        $settings = get_option( 'wbsj_acc_settings', array() );
        $business_name = sanitize_text_field( $settings['business_name'] ?? get_bloginfo( 'name' ) );
        $business_phone = sanitize_text_field( $settings['business_phone'] ?? '' );
        $business_address = sanitize_textarea_field( $settings['business_address'] ?? '' );
        $business_national_id = sanitize_text_field( $settings['business_national_id'] ?? '' );
        $business_economic_code = sanitize_text_field( $settings['business_economic_code'] ?? '' );
        $business_postal_code = sanitize_text_field( $settings['business_postal_code'] ?? '' );
        $font = sanitize_text_field( $settings['invoice_font'] ?? 'Tahoma' );
        $font = in_array( $font, array( 'Tahoma', 'Vazirmatn', 'IRANSans', 'Arial', 'system-ui' ), true ) ? $font : 'Tahoma';
        $font_size = min( 16, max( 9, absint( $settings['invoice_font_size'] ?? 11 ) ) );
        $template_options = WBSJ_ACC_Invoice_Templates::choices();
        $requested_template = isset( $_GET['template'] ) && is_scalar( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : sanitize_key( $settings['invoice_template'] ?? 'classic' );
        $template = isset( $template_options[ $requested_template ] ) ? $requested_template : 'classic';
        $template_config = WBSJ_ACC_Invoice_Templates::get( $template );
        $logo_id = absint( $settings['invoice_logo_id'] ?? 0 );
        $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
        $logo_size = sanitize_key( $settings['invoice_logo_size'] ?? 'medium' );
        $logo_width = array( 'small' => '22mm', 'medium' => '32mm', 'large' => '42mm' );
        $logo_width = isset( $logo_width[ $logo_size ] ) ? $logo_width[ $logo_size ] : '32mm';
        $reference_orientation_defaults = array(
            'ref_official_classic'   => 'landscape',
            'ref_service_navy_gold'  => 'landscape',
            'ref_commercial_proposal'=> 'landscape',
            'ref_qr_compact'         => 'portrait',
            'ref_banded_black'       => 'landscape',
            'ref_capsule_compact'    => 'portrait',
            'ref_invoice_receipt'    => 'portrait',
            'ref_green_summary'      => 'portrait',
            'ref_official_statement' => 'landscape',
        );
        $is_reference_template = isset( $reference_orientation_defaults[ $template ] );
        $default_paper = $is_reference_template ? 'A4' : ( $settings['invoice_paper_size'] ?? 'A4' );
        $requested_paper = isset( $_GET['paper'] ) && is_scalar( $_GET['paper'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_GET['paper'] ) ) ) : strtoupper( sanitize_text_field( $default_paper ) );
        $paper_size = in_array( $requested_paper, array( 'A4', 'A5' ), true ) ? $requested_paper : 'A4';
        $default_orientation = ( 'official_form' === $template ) ? 'landscape' : ( $is_reference_template ? $reference_orientation_defaults[ $template ] : sanitize_key( $settings['invoice_orientation'] ?? 'portrait' ) );
        $requested_orientation = isset( $_GET['orientation'] ) && is_scalar( $_GET['orientation'] ) ? sanitize_key( wp_unslash( $_GET['orientation'] ) ) : $default_orientation;
        $orientation = in_array( $requested_orientation, array( 'portrait', 'landscape' ), true ) ? $requested_orientation : 'portrait';
        $download_requested = isset( $_GET['download'] ) && is_scalar( $_GET['download'] ) && '1' === (string) wp_unslash( $_GET['download'] );
        $paper_dimensions = array(
            'A4' => array( 'portrait' => array( '210mm', '297mm' ), 'landscape' => array( '297mm', '210mm' ) ),
            'A5' => array( 'portrait' => array( '148mm', '210mm' ), 'landscape' => array( '210mm', '148mm' ) ),
        );
        $sheet_width = $paper_dimensions[ $paper_size ][ $orientation ][0];
        $sheet_height = $paper_dimensions[ $paper_size ][ $orientation ][1];
        $page_margin = 'A5' === $paper_size ? '8mm' : '14mm';
        $theme = $template_config;
        if ( 'official_form' === $template ) {
            $this->render_official_invoice( $invoice, $items, $settings, $invoice_id, $wp_user_id, $expires, $signature, $paper_size, $orientation, $font, $font_size, $logo_url, $logo_width, $download_requested );
            exit;
        }
        if ( in_array( $template, array( 'ref_official_classic', 'ref_service_navy_gold', 'ref_commercial_proposal', 'ref_qr_compact', 'ref_banded_black', 'ref_capsule_compact', 'ref_invoice_receipt', 'ref_green_summary', 'ref_official_statement' ), true ) ) {
            $this->render_reference_invoice( $invoice, $items, $settings, $invoice_id, $wp_user_id, $expires, $signature, $paper_size, $orientation, $font, $font_size, $logo_url, $logo_width, $download_requested, $template );
            exit;
        }
        $template_selector = '<label>قالب فاکتور<select name="template">';
        foreach ( $template_options as $template_key => $template_option ) {
            $template_selector .= '<option value="' . esc_attr( $template_key ) . '"' . selected( $template, $template_key, false ) . '>' . esc_html( $template_option['label'] ) . '</option>';
        }
        $template_selector .= '</select></label>';
        $item_count = count( (array) $items );
        $compact_print = isset( $_GET['compact'] ) && is_scalar( $_GET['compact'] )
            ? '1' === (string) wp_unslash( $_GET['compact'] )
            : $item_count <= 8;
        $page_margin_mm = 'A5' === $paper_size ? 8 : 14;
        nocache_headers();
        status_header( 200 );
        header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>فاکتور ' . esc_html( $invoice->invoice_no ) . '</title><style>
        @page{size:' . esc_attr( $paper_size . ' ' . $orientation ) . ';margin:' . esc_attr( $page_margin ) . '}
        *{box-sizing:border-box}
        body{font-family:' . esc_attr( $font ) . ',Tahoma,Arial,sans-serif;background:#f2f4f7;color:#202833;margin:0;padding:24px;font-size:' . absint( $font_size ) . 'px;line-height:1.9;--accent:' . esc_attr( $theme['accent'] ) . ';--soft:' . esc_attr( $theme['soft'] ) . ';--line:#dfe3e8;--logo-width:' . esc_attr( $logo_width ) . ';print-color-adjust:exact;-webkit-print-color-adjust:exact}
        .sheet{width:' . esc_attr( $sheet_width ) . ';min-height:' . esc_attr( $sheet_height ) . ';max-width:calc(100vw - 48px);margin:0 auto;background:#fff;padding:' . ( 'A5' === $paper_size ? '8mm' : '14mm' ) . ';border:1px solid var(--line);border-radius:10px;overflow:hidden}
        .head{display:flex;justify-content:space-between;align-items:center;gap:20px;border-bottom:2px solid var(--accent);padding-bottom:18px}
        .brand-lockup{display:flex;align-items:center;gap:12px;min-width:0;flex:1}
        .brand-logo{display:block;width:var(--logo-width);max-width:var(--logo-width);height:auto;max-height:24mm;object-fit:contain;flex:0 0 auto}
        .brand-copy{min-width:0}
        .head h1{font-size:23px;margin:0 0 6px}
        .head h2{font-size:19px;margin:0 0 5px;color:var(--accent)}
        .muted{color:#697586;font-size:.92em}
        .doc-label{display:inline-block;background:var(--soft);color:var(--accent);padding:3px 12px;border-radius:20px;font-weight:700}
        .meta{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:22px 0}
        .meta section{padding:14px 16px;background:var(--soft);border-radius:8px;min-height:110px}
        .meta b{display:block;margin-bottom:5px;color:var(--accent);font-size:1.05em}
        .meta p{margin:2px 0}
        .meta .label{color:#697586;display:inline-block;min-width:100px}
        table{width:100%;border-collapse:collapse;margin-top:18px}
        th,td{border:1px solid var(--line);padding:9px 10px;text-align:right}
        th{background:var(--soft);color:var(--accent);font-weight:700}
        .totals{width:340px;max-width:100%;margin:22px 0 0 auto}
        .totals div{display:flex;justify-content:space-between;gap:20px;padding:6px 9px;border-bottom:1px solid #e6e9ed}
        .totals .grand{background:var(--soft);color:var(--accent);font-size:1.15em;font-weight:800;border-radius:6px;margin-top:5px}
        .amount-words{margin:8px 0 0;padding:8px 10px;border:1px solid var(--line);border-right:4px solid var(--accent);border-radius:5px;color:#344054;line-height:1.8;break-inside:avoid;page-break-inside:avoid}
        .amount-words strong{color:var(--accent);margin-left:5px}
        .signatures{display:flex;justify-content:space-between;margin-top:48px;color:#667085}
        .signatures span{border-top:1px solid #cbd2d9;padding:8px 22px 0;min-width:150px;text-align:center}
        .foot{border-top:1px solid #e5e8ec;margin-top:28px;padding-top:12px;color:#697586;font-size:.9em}
        .compact td,.compact th{padding:5px 7px}
        .paper-a5 table{font-size:.86em;table-layout:fixed}
        .paper-a5 th,.paper-a5 td{padding:4px 3px;overflow-wrap:anywhere}
        .invoice-layout-centered .head{display:block;text-align:center}
        .invoice-layout-centered .brand-lockup{justify-content:center}
        .invoice-layout-centered .head>div:last-child{margin-top:12px}
        .invoice-layout-band .head{background:var(--accent);color:#fff;padding:16px;border-radius:8px;border:0}
        .invoice-layout-band .head h2,.invoice-layout-band .head .muted{color:#fff}
        .invoice-layout-band .doc-label{background:#fff;color:var(--accent)}
        .invoice-layout-sidebar .brand-lockup{background:var(--soft);padding:14px;border-right:5px solid var(--accent);border-radius:6px}
        .invoice-layout-boxed .head{padding:14px;border:1px solid var(--accent);border-radius:8px}
        .invoice-layout-stacked .head{display:block}
        .invoice-layout-stacked .head>div:last-child{display:flex;align-items:center;gap:16px;margin-top:12px;flex-wrap:wrap}
        .invoice-layout-corner .head{border-bottom:5px solid var(--accent);padding-bottom:22px;position:relative}
        .invoice-layout-editorial .head{border-bottom:1px solid var(--accent);padding-bottom:22px}
        .invoice-layout-editorial .meta section{background:transparent;border-top:1px solid var(--line);border-radius:0}
        .invoice-table-filled th{background:var(--accent);color:#fff}
        .invoice-table-striped tbody tr:nth-child(even) td{background:var(--soft)}
        .invoice-table-ruled th,.invoice-table-ruled td{border-left:0;border-right:0;border-top:0}
        .invoice-table-minimal th,.invoice-table-minimal td{border:0;border-bottom:1px solid var(--line)}
        .invoice-table-compact th,.invoice-table-compact td{padding:5px 7px}
        .invoice-total-block .totals .grand{background:var(--accent);color:#fff}
        .invoice-total-badge .totals .grand{display:inline-flex;gap:22px;border:1px solid var(--accent);border-radius:999px;padding:8px 18px;background:var(--soft)}
        .invoice-total-underline .totals .grand{border-radius:0;border-top:2px solid var(--accent);background:transparent}
        .invoice-frame-double .sheet{border:3px double var(--accent)}
        .invoice-frame-leftbar .sheet{border-right:5px solid var(--accent)}
        .invoice-frame-fine .sheet{border:1px solid var(--accent)}
        .invoice-frame-none .sheet{border:0;border-radius:0}
        .print-toolbar{display:flex;align-items:end;justify-content:center;gap:12px;flex-wrap:wrap;margin:0 auto 18px;max-width:1100px;padding:12px;background:#fff;border:1px solid #e2e7ee;border-radius:9px;font:13px Tahoma,Arial,sans-serif}
        .print-toolbar label{display:flex;flex-direction:column;gap:5px;color:#536178}
        .print-toolbar select{min-width:120px;padding:7px;border:1px solid #d5dce6;border-radius:6px;background:#fff}
        .print-toolbar button{padding:8px 16px;border:0;border-radius:6px;background:#344e70;color:#fff;cursor:pointer}
        .print-toolbar .compact-toggle{display:flex;flex-direction:row;align-items:center;gap:6px;min-width:auto}
        .print-toolbar .compact-toggle input{min-width:auto;width:auto}
        .pdf-help{font-size:11px;color:#667085}
        @media screen and (max-width:700px){body{padding:10px}.sheet{width:calc(100vw - 20px);min-height:0;padding:14px}.print-toolbar{justify-content:stretch}.print-toolbar label{flex:1}}
        @media print{
            body{width:auto!important;min-width:0!important;max-width:none!important;margin:0!important;background:#fff;padding:0!important;font-size:' . absint( $font_size ) . 'px}
            .sheet{box-sizing:border-box;width:100%!important;min-width:0!important;min-height:0;border:0;border-radius:0;padding:0;max-width:none!important;margin:0;overflow:visible;zoom:var(--wbsj-print-zoom,1)}
            .print,.print-toolbar{display:none}
            .sheet table{width:100%;table-layout:fixed}
            .sheet thead{display:table-header-group}
            .sheet tfoot{display:table-footer-group}
            .meta section{break-inside:avoid;page-break-inside:avoid}
            thead{display:table-header-group}
            tr{break-inside:avoid;page-break-inside:avoid}
            body.invoice-print-compact{font-size:9px!important;line-height:1.35!important}
            body.invoice-print-compact .head{gap:8px;padding-bottom:7px}
            body.invoice-print-compact .head h1{font-size:15px;margin:0 0 2px}
            body.invoice-print-compact .head h2{font-size:13px;margin:0 0 2px}
            body.invoice-print-compact .brand-logo{max-height:17mm}
            body.invoice-print-compact .meta{gap:6px;margin:8px 0}
            body.invoice-print-compact .meta section{padding:6px 8px;min-height:0}
            body.invoice-print-compact table{margin-top:8px;font-size:8px}
            body.invoice-print-compact th,body.invoice-print-compact td{padding:3px 4px}
            body.invoice-print-compact .totals{margin-top:8px;font-size:8px}
            body.invoice-print-compact .totals div{padding:3px 6px}
            body.invoice-print-compact .amount-words{margin-top:5px;padding:4px 6px;font-size:8px}
            body.invoice-print-compact .signatures{margin-top:12px}
            body.invoice-print-compact .signatures span{padding:5px 12px 0;min-width:120px}
            body.invoice-print-compact .foot{margin-top:10px;padding-top:6px}
        }
        </style></head><body data-item-count="' . absint( $item_count ) . '" data-paper="' . esc_attr( $paper_size ) . '" data-orientation="' . esc_attr( $orientation ) . '" data-page-margin="' . absint( $page_margin_mm ) . '" class="invoice-theme-' . esc_attr( $template ) . ' invoice-layout-' . esc_attr( $theme['layout'] ) . ' invoice-table-' . esc_attr( $theme['table'] ) . ' invoice-total-' . esc_attr( $theme['total'] ) . ' invoice-frame-' . esc_attr( $theme['frame'] ) . ( $compact_print ? ' invoice-print-compact' : '' ) . '"><form class="print-toolbar" method="get" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_telegram_invoice_print"><input type="hidden" name="invoice_id" value="' . absint( $invoice_id ) . '"><input type="hidden" name="user_id" value="' . absint( $wp_user_id ) . '"><input type="hidden" name="expires" value="' . absint( $expires ) . '"><input type="hidden" name="sig" value="' . esc_attr( $signature ) . '"><input type="hidden" name="compact" id="wbsj-invoice-compact-value" value="' . ( $compact_print ? '1' : '0' ) . '">' . $template_selector . '<label>اندازه کاغذ<select name="paper"><option value="A4" ' . selected( $paper_size, 'A4', false ) . '>A4</option><option value="A5" ' . selected( $paper_size, 'A5', false ) . '>A5</option></select></label><label>جهت صفحه<select name="orientation"><option value="portrait" ' . selected( $orientation, 'portrait', false ) . '>عمودی</option><option value="landscape" ' . selected( $orientation, 'landscape', false ) . '>افقی</option></select></label><label class="compact-toggle"><input type="checkbox" id="wbsj-invoice-compact-toggle" ' . checked( $compact_print, true, false ) . '> حالت فشرده و تک‌صفحه‌ای</label><button type="submit">اعمال اندازه</button><button type="button" class="download-pdf" onclick="window.wbsjAccPrintInvoice()">دانلود فاکتور PDF</button><button type="button" class="print-invoice" onclick="window.print()">چاپ فاکتور</button><span class="pdf-help">برای دریافت PDF، در پنجره چاپ گزینه «ذخیره به‌صورت PDF» را انتخاب کنید.</span></form><main class="sheet paper-' . esc_attr( strtolower( $paper_size ) ) . ' ' . ( 'compact' === $theme['table'] ? 'compact' : '' ) . '"><header class="head"><div class="brand-lockup">' . ( $logo_url ? '<img class="brand-logo" src="' . esc_url( $logo_url ) . '" alt="لوگوی شرکت">' : '' ) . '<div class="brand-copy"><h1>' . esc_html( $business_name ) . '</h1><div class="muted">' . esc_html( $business_address ) . '</div><div class="muted">' . ( $business_phone ? 'تلفن: ' . esc_html( $business_phone ) : '' ) . '</div></div></div><div><h2>' . ( 'service' === $invoice->type ? 'صورت‌حساب خدمات' : 'فاکتور فروش' ) . '</h2><strong>' . esc_html( $invoice->invoice_no ) . '</strong><div><span class="doc-label">' . ( 'issued' === $invoice->status ? 'قطعی' : ( 'void' === $invoice->status ? 'باطل' : 'پیش‌نویس' ) ) . '</span></div><div class="muted">تاریخ: ' . esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ) . '</div></div></header>';
        if ( 'service' === $invoice->type ) {
            echo '<section class="meta"><section><b>مشخصات نصاب / ارائه‌دهنده خدمات</b><p>' . esc_html( $invoice->customer_name ?: '—' ) . '</p><p><span class="label">شناسه ملی:</span>' . esc_html( $invoice->customer_national_id ?: '—' ) . '</p><p><span class="label">تلفن:</span>' . esc_html( $invoice->customer_phone ?: '—' ) . '</p><p><span class="label">نشانی:</span>' . esc_html( $invoice->customer_address ?: '—' ) . '</p></section><section><b>مشخصات کارفرما / خریدار خدمات</b><p>' . esc_html( $business_name ) . '</p><p><span class="label">شناسه ملی:</span>' . esc_html( $business_national_id ?: '—' ) . '</p><p><span class="label">کد اقتصادی:</span>' . esc_html( $business_economic_code ?: '—' ) . '</p><p><span class="label">کد پستی:</span>' . esc_html( $business_postal_code ?: '—' ) . '</p><p><span class="label">تلفن:</span>' . esc_html( $business_phone ?: '—' ) . '</p><p><span class="label">نشانی:</span>' . esc_html( $business_address ?: '—' ) . '</p></section></section>';
        } else {
            echo '<section class="meta"><section><b>مشخصات فروشنده</b><p>' . esc_html( $business_name ) . '</p><p><span class="label">شناسه ملی:</span>' . esc_html( $business_national_id ?: '—' ) . '</p><p><span class="label">کد اقتصادی:</span>' . esc_html( $business_economic_code ?: '—' ) . '</p><p><span class="label">کد پستی:</span>' . esc_html( $business_postal_code ?: '—' ) . '</p><p><span class="label">تلفن:</span>' . esc_html( $business_phone ?: '—' ) . '</p></section><section><b>مشخصات خریدار</b><p>' . esc_html( $invoice->customer_name ?: '—' ) . '</p><p><span class="label">شرکت:</span>' . esc_html( $invoice->customer_company_name ?: '—' ) . '</p><p><span class="label">شناسه ملی:</span>' . esc_html( $invoice->customer_national_id ?: '—' ) . '</p><p><span class="label">کد پستی:</span>' . esc_html( $invoice->customer_postal_code ?: '—' ) . '</p><p><span class="label">تلفن:</span>' . esc_html( $invoice->customer_phone ?: '—' ) . '</p><p><span class="label">نشانی:</span>' . esc_html( $invoice->customer_address ?: '—' ) . '</p></section></section>';
        }
        echo '<table><thead><tr><th>ردیف</th><th>شرح کالا / خدمت</th><th>کد</th><th>تعداد و واحد</th><th>قیمت واحد (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>تخفیف (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>مبلغ کل (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th></tr></thead><tbody>';
        foreach ( $items as $index => $item ) {
            echo '<tr><td>' . ( $index + 1 ) . '</td><td>' . esc_html( $item->product_name ) . '</td><td>' . esc_html( $item->sku ?: '—' ) . '</td><td>' . esc_html( self::format_quantity( $item->quantity ) . ' ' . $item->unit_name ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( (int) $item->discount ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ) . '</td></tr>';
            if ( 'service' === $invoice->type && ! empty( $item->serial_numbers ) ) {
                echo '<tr><td colspan="7" class="muted">توضیحات: ' . esc_html( $item->serial_numbers ) . '</td></tr>';
            }
        }
        echo '</tbody></table><section class="totals"><div><span>جمع اقلام</span><b>' . esc_html( self::format_money( $invoice->subtotal ) ) . '</b></div><div><span>تخفیف کل</span><b>' . esc_html( self::format_money( $invoice->discount ) ) . '</b></div><div><span>مالیات</span><b>' . esc_html( self::format_money( $invoice->tax ) ) . '</b></div><div><span>هزینه حمل</span><b>' . esc_html( self::format_money( $invoice->shipping ) ) . '</b></div><div class="grand"><span>مبلغ نهایی</span><b>' . esc_html( self::format_money( $invoice->total ) ) . '</b></div><div><span>پرداخت‌شده</span><b>' . esc_html( self::format_money( $invoice->paid ) ) . '</b></div><div><span>مانده حساب</span><b>' . esc_html( self::format_money( $invoice->due ) ) . '</b></div></section><div class="amount-words"><strong>مبلغ نهایی به حروف:</strong> ' . esc_html( WBSJ_ACC_Currency::amount_to_words( $invoice->total ) ) . '</div><div class="signatures"><span>' . ( 'service' === $invoice->type ? 'مهر و امضای کارفرما' : 'مهر و امضای فروشنده' ) . '</span><span>' . ( 'service' === $invoice->type ? 'امضای نصاب / ارائه‌دهنده خدمات' : 'امضای خریدار' ) . '</span></div><footer class="foot">' . ( 'service' === $invoice->type ? 'نوع سند: خدمات و دستمزد' : 'انبار: ' . esc_html( $invoice->warehouse_name ?: '—' ) ) . '<br>توضیحات: ' . esc_html( $invoice->notes ?: '—' ) . '</footer><button class="print" onclick="window.wbsjAccPrintInvoice()">دانلود فاکتور PDF</button></main><script>
        (function(){
            var body=document.body, sheet=document.querySelector(".sheet");
            function fitForPrint(){
                if(!sheet){return;}
                var paper=body.getAttribute("data-paper")||"A4";
                var orientation=body.getAttribute("data-orientation")||"portrait";
                var margin=parseFloat(body.getAttribute("data-page-margin")||"8");
                var pageWidth=paper==="A5"?148:210;
                var pageHeight=paper==="A5"?210:297;
                if(orientation==="landscape"){var swap=pageWidth;pageWidth=pageHeight;pageHeight=swap;}
                var availableWidth=Math.max(80,(pageWidth-(margin*2))*96/25.4);
                var availableHeight=Math.max(80,(pageHeight-(margin*2))*96/25.4);
                body.style.setProperty("--wbsj-print-zoom","1");
                var rect=sheet.getBoundingClientRect();
                var width=Math.max(rect.width,sheet.scrollWidth);
                var height=Math.max(rect.height,sheet.scrollHeight);
                var candidate=Math.min(availableWidth/Math.max(1,width),availableHeight/Math.max(1,height))*0.985;
                var scale=1;
                if(body.classList.contains("invoice-print-compact") && candidate<1 && candidate>=0.72){scale=candidate;}
                body.style.setProperty("--wbsj-print-zoom",scale.toFixed(3));
                body.setAttribute("data-print-scale",scale.toFixed(3));
            }
            window.addEventListener("beforeprint",fitForPrint);
            window.addEventListener("load",function(){fitForPrint();});
            window.addEventListener("afterprint",function(){body.style.removeProperty("--wbsj-print-zoom");});
            var compactToggle=document.getElementById("wbsj-invoice-compact-toggle");
            var compactValue=document.getElementById("wbsj-invoice-compact-value");
            if(compactToggle){
                compactToggle.addEventListener("change",function(){
                    body.classList.toggle("invoice-print-compact",compactToggle.checked);
                    if(compactValue){compactValue.value=compactToggle.checked?"1":"0";}
                });
            }
            window.wbsjAccPrintInvoice=function(){window.print();};
            if(new URLSearchParams(window.location.search).get("download")==="1"){
                window.addEventListener("load",function(){
                    var ready=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
                    var images=Array.prototype.slice.call(document.images).map(function(img){
                        if(img.complete){return Promise.resolve();}
                        return new Promise(function(resolve){img.addEventListener("load",resolve,{once:true});img.addEventListener("error",resolve,{once:true});});
                    });
                    Promise.all([ready].concat(images)).then(function(){setTimeout(function(){window.print();},250);});
                });
            }
        })();
        </script></body></html>';
        exit;
    }


    /**
     * Render the user's requested Persian official-style invoice form.
     * Financial values are read-only and use the same stored Rial amounts as the regular invoice.
     */
    private function render_official_invoice( $invoice, $items, $settings, $invoice_id, $wp_user_id, $expires, $signature, $paper_size, $orientation, $font, $font_size, $logo_url, $logo_width, $download_requested = false ) {
        $business_name = sanitize_text_field( $settings['business_name'] ?? get_bloginfo( 'name' ) );
        $business_phone = sanitize_text_field( $settings['business_phone'] ?? '' );
        $business_address = sanitize_textarea_field( $settings['business_address'] ?? '' );
        $business_national_id = sanitize_text_field( $settings['business_national_id'] ?? '' );
        $business_economic_code = sanitize_text_field( $settings['business_economic_code'] ?? '' );
        $business_postal_code = sanitize_text_field( $settings['business_postal_code'] ?? '' );
        $currency = WBSJ_ACC_Currency::label();
        $font_size = min( 16, max( 8, absint( $font_size ) ) );
        $page_margin = 'A5' === $paper_size ? '5mm' : '7mm';
        $page_margin_mm = 'A5' === $paper_size ? 5 : 7;
        $item_count = count( (array) $items );
        $compact_print = isset( $_GET['compact'] ) && is_scalar( $_GET['compact'] )
            ? '1' === (string) wp_unslash( $_GET['compact'] )
            : $item_count <= 8;
        $blank_row_target = $item_count <= 2 ? 4 : ( $item_count <= 5 ? 6 : 8 );
        $blank_row_target = max( $item_count, $blank_row_target );
        $template_options = WBSJ_ACC_Invoice_Templates::choices();
        $template_selector = '<label>قالب فاکتور<select name="template">';
        foreach ( $template_options as $template_key => $template_option ) {
            $template_selector .= '<option value="' . esc_attr( $template_key ) . '"' . selected( 'official_form', $template_key, false ) . '>' . esc_html( $template_option['label'] ) . '</option>';
        }
        $template_selector .= '</select></label>';

        $subtotal = max( 0, (int) $invoice->subtotal );
        $invoice_discount = min( $subtotal, max( 0, (int) $invoice->discount ) );
        $tax_total = max( 0, (int) $invoice->tax );
        $shipping = max( 0, (int) $invoice->shipping );
        $net_total = max( 0, $subtotal - $invoice_discount );
        $gross_sum = 0;
        $item_discount_sum = 0;
        foreach ( (array) $items as $item ) {
            $gross_sum += (int) round( (float) $item->quantity * (int) $item->unit_price );
            $item_discount_sum += max( 0, (int) $item->discount );
        }

        nocache_headers();
        status_header( 200 );
        header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>فاکتور رسمی ' . esc_html( $invoice->invoice_no ) . '</title><style>
        @page{size:' . esc_attr( $paper_size . ' ' . $orientation ) . ';margin:' . esc_attr( $page_margin ) . '}
        *{box-sizing:border-box}
        body{font-family:' . esc_attr( $font ) . ',Tahoma,Arial,sans-serif;background:#f1f1f1;color:#111;margin:0;padding:18px;font-size:' . absint( $font_size ) . 'px;line-height:1.55;print-color-adjust:exact;-webkit-print-color-adjust:exact}
        .official-sheet{width:' . ( 'A4' === $paper_size ? ( 'landscape' === $orientation ? '297mm' : '210mm' ) : ( 'landscape' === $orientation ? '210mm' : '148mm' ) ) . ';min-height:' . ( 'A4' === $paper_size ? ( 'landscape' === $orientation ? '210mm' : '297mm' ) : ( 'landscape' === $orientation ? '148mm' : '210mm' ) ) . ';max-width:calc(100vw - 36px);margin:0 auto;background:#fff;padding:' . ( 'A5' === $paper_size ? '5mm' : '7mm' ) . ';border:1px solid #bbb}
        .official-top{display:grid;grid-template-columns:1fr 2fr 1fr;align-items:center;gap:8px;min-height:17mm;margin-bottom:4mm}
        .official-title{text-align:center;font-size:20px;font-weight:900;line-height:1.4}
        .official-logo{display:flex;align-items:center;justify-content:flex-start;min-height:16mm}
        .official-logo img{display:block;width:' . esc_attr( $logo_width ) . ';max-width:100%;height:auto;max-height:20mm;object-fit:contain}
        .official-number-fields{display:grid;gap:4px;font-size:11px}
        .official-number-fields div{display:flex;align-items:center;gap:6px;white-space:nowrap}
        .official-number-fields b{display:inline-flex;align-items:center;justify-content:center;min-width:28mm;min-height:8mm;border:1px solid #555;font-weight:700;padding:2px 5px}
        .official-section-title{border:1px solid #555;border-radius:4px;text-align:center;padding:3px 6px;font-weight:800;margin-top:3px}
        .official-party{border:1px solid #555;border-radius:4px;padding:7px 9px;margin-bottom:3px;min-height:22mm}
        .official-party-grid{display:grid;grid-template-columns:1.2fr 1fr 1fr;gap:5px 12px}
        .official-field{display:flex;gap:4px;min-width:0;align-items:baseline}
        .official-field strong{white-space:nowrap;font-weight:700}
        .official-field span{overflow-wrap:anywhere}
        .official-products-title{margin-top:3px}
        .official-table{width:100%;border-collapse:collapse;table-layout:fixed;margin-top:0;font-size:8px;line-height:1.35}
        .official-table th,.official-table td{border:1px solid #222;padding:4px 2px;text-align:center;vertical-align:middle;overflow-wrap:anywhere}
        .official-table th{font-weight:800;background:#fff;color:#111}
        .official-table thead tr:first-child th{height:7mm;font-size:9px}
        .official-table thead tr:nth-child(2) th{height:15mm}
        .official-table tbody td{height:7mm}
        .official-table tfoot td{font-weight:800;height:9mm}
        .official-table .desc{text-align:right;padding-right:5px}
        .official-summary{display:flex;justify-content:flex-start;gap:0;margin-top:3mm;border:1px solid #333}
        .official-summary div{display:flex;flex-direction:column;gap:2px;padding:5px 8px;min-width:20%;border-left:1px solid #aaa}
        .official-summary strong{font-size:10px}
        .official-summary span{font-size:8px}
        .official-amount-words{margin-top:2mm;padding:2mm 3mm;border:1px solid #555;border-right:3px solid #333;background:#fafafa;font-size:8.5px;line-height:1.5;break-inside:avoid;page-break-inside:avoid}
        .official-amount-words strong{margin-left:4px}
        .official-payment{display:flex;align-items:center;gap:20px;border:1px solid #555;border-radius:4px;padding:5px 8px;margin-top:3px}
        .official-payment b{margin-left:auto}
        .official-notes{border:1px solid #555;border-radius:4px;padding:5px 8px;min-height:9mm;margin-top:3px}
        .official-signatures{display:grid;grid-template-columns:1fr 1fr;gap:4px;margin-top:3mm}
        .official-signatures div{min-height:17mm;border:1px solid #555;border-radius:4px;padding:5px 8px;text-align:center;font-weight:800}
        .official-signatures span{display:block;font-weight:400;color:#555;margin-top:12px}
        .official-toolbar{display:flex;justify-content:center;align-items:end;gap:10px;flex-wrap:wrap;margin:0 auto 14px;max-width:1200px;padding:10px;background:#fff;border:1px solid #ddd;border-radius:7px;font:13px Tahoma,Arial,sans-serif}
        .official-toolbar label{display:flex;flex-direction:column;gap:4px}
        .official-toolbar select{min-width:110px;padding:6px}
        .official-toolbar button{padding:7px 14px;border:0;border-radius:5px;background:#222;color:#fff;cursor:pointer}
        .official-toolbar .compact-toggle{flex-direction:row;align-items:center;gap:6px}
        .official-toolbar .compact-toggle input{width:auto}
        @media screen and (max-width:700px){body{padding:8px}.official-sheet{width:100%;min-height:0;max-width:none;padding:8px}.official-party-grid{grid-template-columns:1fr 1fr}.official-table{font-size:6px}.official-table th,.official-table td{padding:2px 1px}.official-summary{flex-wrap:wrap}.official-summary div{min-width:33%}}
        @media print{
            body{width:auto!important;min-width:0!important;max-width:none!important;margin:0!important;padding:0!important;background:#fff;font-size:' . absint( $font_size ) . 'px}
            .official-sheet{box-sizing:border-box;width:100%!important;min-width:0!important;min-height:0;max-width:none!important;margin:0;border:0;padding:0;zoom:var(--wbsj-print-zoom,1)}
            .official-party-grid{grid-template-columns:1.2fr 1fr 1fr!important}
            .official-summary{flex-wrap:nowrap!important}
            .official-summary div{min-width:20%!important}
            .official-toolbar{display:none}
            .official-table{width:100%!important;table-layout:fixed}
            .official-table thead{display:table-header-group}
            .official-table tfoot{display:table-footer-group}
            .official-party,.official-section-title,.official-signatures,.official-payment,.official-notes{break-inside:avoid;page-break-inside:avoid}
            .official-table tr{break-inside:avoid;page-break-inside:avoid}
            body.invoice-print-compact{font-size:8px!important;line-height:1.2!important}
            body.invoice-print-compact .official-top{min-height:13mm;margin-bottom:2mm;gap:4px}
            body.invoice-print-compact .official-title{font-size:16px}
            body.invoice-print-compact .official-logo img{max-height:15mm}
            body.invoice-print-compact .official-section-title{padding:2px 4px;margin-top:2px}
            body.invoice-print-compact .official-party{padding:3px 6px;margin-bottom:2px;min-height:0}
            body.invoice-print-compact .official-party-grid{gap:2px 7px}
            body.invoice-print-compact .official-table{font-size:7px;line-height:1.15}
            body.invoice-print-compact .official-table th,body.invoice-print-compact .official-table td{padding:2px 1px}
            body.invoice-print-compact .official-table thead tr:first-child th{height:5mm;font-size:8px}
            body.invoice-print-compact .official-table thead tr:nth-child(2) th{height:10mm}
            body.invoice-print-compact .official-table tbody td{height:5mm}
            body.invoice-print-compact .official-table .blank-row{display:none!important}
            body.invoice-print-compact .official-table tfoot td{height:6mm}
            body.invoice-print-compact .official-summary{margin-top:2mm}
            body.invoice-print-compact .official-summary div{padding:3px 5px}
            body.invoice-print-compact .official-summary strong{font-size:9px}
            body.invoice-print-compact .official-amount-words{margin-top:1mm;padding:1mm 2mm;font-size:7.5px}
            body.invoice-print-compact .official-payment{padding:3px 5px;margin-top:2px;gap:9px}
            body.invoice-print-compact .official-notes{padding:3px 5px;min-height:6mm;margin-top:2px}
            body.invoice-print-compact .official-signatures{gap:3px;margin-top:2mm}
            body.invoice-print-compact .official-signatures div{min-height:12mm;padding:3px 5px}
            body.invoice-print-compact .official-signatures span{margin-top:6px}
        }
        </style></head><body data-item-count="' . absint( $item_count ) . '" data-paper="' . esc_attr( $paper_size ) . '" data-orientation="' . esc_attr( $orientation ) . '" data-page-margin="' . absint( $page_margin_mm ) . '" class="' . ( $compact_print ? 'invoice-print-compact' : '' ) . '"><form class="official-toolbar" method="get" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_telegram_invoice_print"><input type="hidden" name="invoice_id" value="' . absint( $invoice_id ) . '"><input type="hidden" name="user_id" value="' . absint( $wp_user_id ) . '"><input type="hidden" name="expires" value="' . absint( $expires ) . '"><input type="hidden" name="sig" value="' . esc_attr( $signature ) . '"><input type="hidden" name="compact" id="wbsj-invoice-compact-value" value="' . ( $compact_print ? '1' : '0' ) . '">' . $template_selector . '<label>اندازه کاغذ<select name="paper"><option value="A4" ' . selected( $paper_size, 'A4', false ) . '>A4</option><option value="A5" ' . selected( $paper_size, 'A5', false ) . '>A5</option></select></label><label>جهت صفحه<select name="orientation"><option value="portrait" ' . selected( $orientation, 'portrait', false ) . '>عمودی</option><option value="landscape" ' . selected( $orientation, 'landscape', false ) . '>افقی</option></select></label><label class="compact-toggle"><input type="checkbox" id="wbsj-invoice-compact-toggle" ' . checked( $compact_print, true, false ) . '> حالت فشرده و تک‌صفحه‌ای</label><button type="submit">اعمال تنظیمات چاپ</button><button type="button" onclick="window.wbsjAccPrintInvoice()">دانلود فاکتور PDF</button><button type="button" onclick="window.print()">چاپ فاکتور</button><span>برای دریافت PDF، در پنجره چاپ گزینه «ذخیره به‌صورت PDF» را انتخاب کنید.</span></form>';
        echo '<main class="official-sheet"><header class="official-top"><div class="official-logo">' . ( $logo_url ? '<img src="' . esc_url( $logo_url ) . '" alt="لوگوی شرکت">' : '' ) . '</div><h1 class="official-title">' . ( 'service' === $invoice->type ? 'صورت‌حساب خدمات و دستمزد' : 'صورت‌حساب فروش کالا و خدمات' ) . '</h1><div class="official-number-fields"><div><strong>شماره سریال:</strong><b>' . esc_html( $invoice->invoice_no ) . '</b></div><div><strong>تاریخ:</strong><b>' . esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ) . '</b></div></div></header>';

        if ( 'service' === $invoice->type ) {
            echo '<div class="official-section-title">مشخصات نصاب / ارائه‌دهنده خدمات</div><section class="official-party"><div class="official-party-grid"><div class="official-field"><strong>نام شخص حقیقی / حقوقی:</strong><span>' . esc_html( $invoice->customer_name ?: '—' ) . '</span></div><div class="official-field"><strong>شماره اقتصادی:</strong><span>—</span></div><div class="official-field"><strong>شماره ثبت / شناسه ملی:</strong><span>' . esc_html( $invoice->customer_national_id ?: '—' ) . '</span></div><div class="official-field"><strong>استان / شهرستان:</strong><span>—</span></div><div class="official-field"><strong>کد پستی ۱۰ رقمی:</strong><span>—</span></div><div class="official-field"><strong>شهر:</strong><span>—</span></div><div class="official-field"><strong>شماره تلفن / نمابر:</strong><span>' . esc_html( $invoice->customer_phone ?: '—' ) . '</span></div><div class="official-field"><strong>نشانی:</strong><span>' . esc_html( $invoice->customer_address ?: '—' ) . '</span></div></div></section>';
            echo '<div class="official-section-title">مشخصات کارفرما / خریدار خدمات</div><section class="official-party"><div class="official-party-grid"><div class="official-field"><strong>نام شخص حقیقی / حقوقی:</strong><span>' . esc_html( $business_name ?: '—' ) . '</span></div><div class="official-field"><strong>شماره اقتصادی:</strong><span>' . esc_html( $business_economic_code ?: '—' ) . '</span></div><div class="official-field"><strong>شماره ثبت / شناسه ملی:</strong><span>' . esc_html( $business_national_id ?: '—' ) . '</span></div><div class="official-field"><strong>استان / شهرستان:</strong><span>—</span></div><div class="official-field"><strong>کد پستی ۱۰ رقمی:</strong><span>' . esc_html( $business_postal_code ?: '—' ) . '</span></div><div class="official-field"><strong>شهر:</strong><span>—</span></div><div class="official-field"><strong>شماره تلفن / نمابر:</strong><span>' . esc_html( $business_phone ?: '—' ) . '</span></div><div class="official-field"><strong>نشانی:</strong><span>' . esc_html( $business_address ?: '—' ) . '</span></div></div></section>';
        } else {
            echo '<div class="official-section-title">مشخصات فروشنده</div><section class="official-party"><div class="official-party-grid"><div class="official-field"><strong>نام شخص حقیقی / حقوقی:</strong><span>' . esc_html( $business_name ?: '—' ) . '</span></div><div class="official-field"><strong>شماره اقتصادی:</strong><span>' . esc_html( $business_economic_code ?: '—' ) . '</span></div><div class="official-field"><strong>شماره ثبت / شناسه ملی:</strong><span>' . esc_html( $business_national_id ?: '—' ) . '</span></div><div class="official-field"><strong>استان / شهرستان:</strong><span>—</span></div><div class="official-field"><strong>کد پستی ۱۰ رقمی:</strong><span>' . esc_html( $business_postal_code ?: '—' ) . '</span></div><div class="official-field"><strong>شهر:</strong><span>—</span></div><div class="official-field"><strong>شماره تلفن / نمابر:</strong><span>' . esc_html( $business_phone ?: '—' ) . '</span></div><div class="official-field"><strong>نشانی:</strong><span>' . esc_html( $business_address ?: '—' ) . '</span></div></div></section>';
            echo '<div class="official-section-title">مشخصات خریدار</div><section class="official-party"><div class="official-party-grid"><div class="official-field"><strong>نام شخص حقیقی / حقوقی:</strong><span>' . esc_html( $invoice->customer_company_name ?: $invoice->customer_name ?: '—' ) . '</span></div><div class="official-field"><strong>شماره اقتصادی:</strong><span>—</span></div><div class="official-field"><strong>شماره ثبت / شناسه ملی:</strong><span>' . esc_html( $invoice->customer_national_id ?: '—' ) . '</span></div><div class="official-field"><strong>استان / شهرستان:</strong><span>—</span></div><div class="official-field"><strong>کد پستی ۱۰ رقمی:</strong><span>' . esc_html( $invoice->customer_postal_code ?: '—' ) . '</span></div><div class="official-field"><strong>شهر:</strong><span>—</span></div><div class="official-field"><strong>شماره تلفن / نمابر:</strong><span>' . esc_html( $invoice->customer_phone ?: '—' ) . '</span></div><div class="official-field"><strong>نشانی:</strong><span>' . esc_html( $invoice->customer_address ?: '—' ) . '</span></div></div></section>';
        }

        echo '<div class="official-section-title official-products-title">مشخصات کالا یا خدمات مورد معامله</div><table class="official-table"><colgroup><col style="width:4%"><col style="width:7%"><col style="width:23%"><col style="width:6%"><col style="width:8%"><col style="width:9%"><col style="width:9%"><col style="width:7%"><col style="width:9%"><col style="width:8%"><col style="width:10%"></colgroup><thead><tr><th>۱</th><th>۲</th><th>۳</th><th>۴</th><th>۵</th><th>۶</th><th>۷</th><th>۸</th><th>۹</th><th>۱۰</th><th>۱۱</th></tr><tr><th>ردیف</th><th>کد کالا</th><th>شرح کالا یا خدمات</th><th>تعداد / مقدار</th><th>واحد اندازه‌گیری</th><th>مبلغ واحد (' . esc_html( $currency ) . ')</th><th>مبلغ کل (' . esc_html( $currency ) . ')</th><th>مبلغ تخفیف (' . esc_html( $currency ) . ')</th><th>مبلغ کل پس از تخفیف (' . esc_html( $currency ) . ')</th><th>جمع مالیات و عوارض (' . esc_html( $currency ) . ')</th><th>جمع مبلغ کل با مالیات و عوارض (' . esc_html( $currency ) . ')</th></tr></thead><tbody>';

        $allocated_invoice_discount = 0;
        $allocated_tax = 0;
        $item_count = count( (array) $items );
        foreach ( (array) $items as $index => $item ) {
            $gross = (int) round( (float) $item->quantity * (int) $item->unit_price );
            $line_discount = max( 0, (int) $item->discount );
            $line_after_item_discount = max( 0, (int) $item->line_total );
            $remaining_invoice_discount = max( 0, $invoice_discount - $allocated_invoice_discount );
            $share_discount = ( $index === $item_count - 1 )
                ? $remaining_invoice_discount
                : ( $subtotal > 0 ? (int) round( $invoice_discount * $line_after_item_discount / $subtotal ) : 0 );
            $share_discount = min( $line_after_item_discount, $remaining_invoice_discount, $share_discount );
            $allocated_invoice_discount += $share_discount;
            $net = max( 0, $line_after_item_discount - $share_discount );
            $remaining_tax = max( 0, $tax_total - $allocated_tax );
            $share_tax = ( $index === $item_count - 1 )
                ? $remaining_tax
                : ( $net_total > 0 ? (int) round( $tax_total * $net / $net_total ) : 0 );
            $share_tax = min( $remaining_tax, $share_tax );
            $allocated_tax += $share_tax;
            $discount_display = $line_discount + $share_discount;
            $row_total = $net + $share_tax;
            echo '<tr><td>' . esc_html( $index + 1 ) . '</td><td>' . esc_html( $item->sku ?: '—' ) . '</td><td class="desc">' . esc_html( $item->product_name ) . '</td><td>' . esc_html( self::format_quantity( $item->quantity ) ) . '</td><td>' . esc_html( $item->unit_name ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( $gross ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( $discount_display ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( $net ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( $share_tax ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format_number( $row_total ) ) . '</td></tr>';
            if ( 'service' === $invoice->type && ! empty( $item->serial_numbers ) ) {
                echo '<tr class="official-note-row"><td colspan="11">توضیحات: ' . esc_html( $item->serial_numbers ) . '</td></tr>';
            }
        }
        for ( $blank = $item_count; $blank < $blank_row_target; $blank++ ) {
            echo '<tr class="blank-row"><td>' . esc_html( $blank + 1 ) . '</td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>';
        }
        echo '</tbody><tfoot><tr><td colspan="3">جمع کل</td><td colspan="8">' . esc_html( WBSJ_ACC_Currency::format_number( $net_total + $tax_total ) ) . ' ' . esc_html( $currency ) . '</td></tr></tfoot></table>';

        echo '<div class="official-summary"><div><span>جمع مبلغ کالاها</span><strong>' . esc_html( self::format_money( $gross_sum ) ) . '</strong></div><div><span>مجموع تخفیف‌ها</span><strong>' . esc_html( self::format_money( $item_discount_sum + $invoice_discount ) ) . '</strong></div><div><span>مالیات و عوارض</span><strong>' . esc_html( self::format_money( $tax_total ) ) . '</strong></div><div><span>هزینه حمل</span><strong>' . esc_html( self::format_money( $shipping ) ) . '</strong></div><div><span>مبلغ نهایی</span><strong>' . esc_html( self::format_money( $invoice->total ) ) . '</strong></div></div>';
        echo '<div class="official-amount-words"><strong>مبلغ نهایی به حروف:</strong> ' . esc_html( WBSJ_ACC_Currency::amount_to_words( $invoice->total ) ) . '</div>';

        $payment_status = ( 'issued' !== $invoice->status ) ? 'پیش‌نویس' : ( ( (int) $invoice->due <= 0 ) ? 'تسویه‌شده' : ( ( (int) $invoice->paid > 0 ) ? 'دارای پرداخت / مانده بدهی' : 'پرداخت‌نشده' ) );
        echo '<div class="official-payment"><b>' . ( 'service' === $invoice->type ? 'شرایط و نحوه پرداخت خدمات:' : 'شرایط و نحوه فروش:' ) . '</b><span>□ نقدی</span><span>□ غیر نقدی</span><span>وضعیت: ' . esc_html( $payment_status ) . '</span><span>پرداخت‌شده: ' . esc_html( self::format_money( $invoice->paid ) ) . '</span><span>مانده: ' . esc_html( self::format_money( $invoice->due ) ) . '</span></div>';
        echo '<div class="official-notes"><strong>توضیحات:</strong> ' . esc_html( $invoice->notes ?: '........................................................................................................................' ) . '</div>';
        echo '<div class="official-signatures"><div>' . ( 'service' === $invoice->type ? 'مهر و امضای کارفرما' : 'مهر و امضای فروشنده' ) . '<span>نام و امضا</span></div><div>' . ( 'service' === $invoice->type ? 'مهر و امضای نصاب / ارائه‌دهنده خدمات' : 'مهر و امضای خریدار' ) . '<span>نام و امضا</span></div></div></main><script>
        (function(){
            var body=document.body, sheet=document.querySelector(".official-sheet");
            function fitForPrint(){
                if(!sheet){return;}
                var paper=body.getAttribute("data-paper")||"A4";
                var orientation=body.getAttribute("data-orientation")||"portrait";
                var margin=parseFloat(body.getAttribute("data-page-margin")||"8");
                var pageWidth=paper==="A5"?148:210;
                var pageHeight=paper==="A5"?210:297;
                if(orientation==="landscape"){var swap=pageWidth;pageWidth=pageHeight;pageHeight=swap;}
                var availableWidth=Math.max(80,(pageWidth-(margin*2))*96/25.4);
                var availableHeight=Math.max(80,(pageHeight-(margin*2))*96/25.4);
                body.style.setProperty("--wbsj-print-zoom","1");
                var rect=sheet.getBoundingClientRect();
                var width=Math.max(rect.width,sheet.scrollWidth);
                var height=Math.max(rect.height,sheet.scrollHeight);
                var candidate=Math.min(availableWidth/Math.max(1,width),availableHeight/Math.max(1,height))*0.985;
                var scale=1;
                if(body.classList.contains("invoice-print-compact") && candidate<1 && candidate>=0.72){scale=candidate;}
                body.style.setProperty("--wbsj-print-zoom",scale.toFixed(3));
                body.setAttribute("data-print-scale",scale.toFixed(3));
            }
            window.addEventListener("beforeprint",fitForPrint);
            window.addEventListener("load",function(){fitForPrint();});
            window.addEventListener("afterprint",function(){body.style.removeProperty("--wbsj-print-zoom");});
            var compactToggle=document.getElementById("wbsj-invoice-compact-toggle");
            var compactValue=document.getElementById("wbsj-invoice-compact-value");
            if(compactToggle){
                compactToggle.addEventListener("change",function(){
                    body.classList.toggle("invoice-print-compact",compactToggle.checked);
                    if(compactValue){compactValue.value=compactToggle.checked?"1":"0";}
                });
            }
            window.wbsjAccPrintInvoice=function(){window.print();};
            if(' . ( $download_requested ? 'true' : 'false' ) . ' || new URLSearchParams(window.location.search).get("download")==="1"){
                window.addEventListener("load",function(){
                    var ready=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
                    var images=Array.prototype.slice.call(document.images).map(function(img){
                        if(img.complete){return Promise.resolve();}
                        return new Promise(function(resolve){img.addEventListener("load",resolve,{once:true});img.addEventListener("error",resolve,{once:true});});
                    });
                    Promise.all([ready].concat(images)).then(function(){setTimeout(function(){window.print();},250);});
                });
            }
        })();
        </script></body></html>';
    }


    /**
     * Render invoice templates that closely follow the user-provided custom reference sheets.
     */
    /**
     * Decrypt a treasury account field for display on a signed invoice print link.
     * The encryption format matches WBSJ_ACC_Finance::encrypt_bank_value().
     */
    private static function decrypt_invoice_bank_value( $encoded ) {
        $encoded = trim( (string) $encoded );
        if ( '' === $encoded || ! function_exists( 'openssl_decrypt' ) ) {
            return '';
        }
        $packed = base64_decode( $encoded, true );
        if ( false === $packed || strlen( $packed ) < 29 ) {
            return '';
        }
        $iv        = substr( $packed, 0, 12 );
        $tag       = substr( $packed, 12, 16 );
        $cipher    = substr( $packed, 28 );
        $key       = hash( 'sha256', wp_salt( 'auth' ), true );
        $plain     = openssl_decrypt( $cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '' );
        return false === $plain ? '' : sanitize_text_field( $plain );
    }

    private function render_reference_invoice( $invoice, $items, $settings, $invoice_id, $wp_user_id, $expires, $signature, $paper_size, $orientation, $font, $font_size, $logo_url, $logo_width, $download_requested, $template ) {
        $business_name = sanitize_text_field( $settings['business_name'] ?? get_bloginfo( 'name' ) );
        $business_phone = sanitize_text_field( $settings['business_phone'] ?? '' );
        $business_address = sanitize_textarea_field( $settings['business_address'] ?? '' );
        $business_national_id = sanitize_text_field( $settings['business_national_id'] ?? '' );
        $business_economic_code = sanitize_text_field( $settings['business_economic_code'] ?? '' );
        $business_postal_code = sanitize_text_field( $settings['business_postal_code'] ?? '' );
        $currency = WBSJ_ACC_Currency::label();
        $font_size = min( 16, max( 8, absint( $font_size ) ) );
        $page_margin = 'A5' === $paper_size ? '6mm' : '8mm';
        $page_margin_mm = 'A5' === $paper_size ? 6 : 8;
        $item_count = count( (array) $items );
        $compact_print = isset( $_GET['compact'] ) && is_scalar( $_GET['compact'] ) ? '1' === (string) wp_unslash( $_GET['compact'] ) : $item_count <= 8;
        $template_options = WBSJ_ACC_Invoice_Templates::choices();
        $template_selector = '<label>قالب فاکتور<select name="template">';
        foreach ( $template_options as $template_key => $template_option ) {
            $template_selector .= '<option value="' . esc_attr( $template_key ) . '"' . selected( $template, $template_key, false ) . '>' . esc_html( $template_option['label'] ) . '</option>';
        }
        $template_selector .= '</select></label>';
        $status_label = 'issued' === $invoice->status ? 'قطعی' : ( 'void' === $invoice->status ? 'باطل' : 'پیش‌نویس' );
        $subtotal = max( 0, (int) $invoice->subtotal );
        $discount_total = max( 0, (int) $invoice->discount );
        $tax_total = max( 0, (int) $invoice->tax );
        $shipping = max( 0, (int) $invoice->shipping );
        $grand_total = max( 0, (int) $invoice->total );
        $grand_total_words = WBSJ_ACC_Currency::amount_to_words( $grand_total );
        $paid_total = max( 0, (int) $invoice->paid );
        $due_total = max( 0, (int) $invoice->due );
        $payment_mode = $due_total <= 0 ? 'نقدی' : ( $paid_total > 0 ? 'نقدی / اعتباری' : 'اعتباری' );
        $notes_text = $invoice->notes ? $invoice->notes : 'از انتخاب شما سپاسگزاریم.';
        $paper_width = ( 'A4' === $paper_size ? ( 'landscape' === $orientation ? '297mm' : '210mm' ) : ( 'landscape' === $orientation ? '210mm' : '148mm' ) );
        $paper_height = ( 'A4' === $paper_size ? ( 'landscape' === $orientation ? '210mm' : '297mm' ) : ( 'landscape' === $orientation ? '148mm' : '210mm' ) );
        $reference_bank_accounts = array();
        if ( 'ref_official_classic' === $template && class_exists( 'WBSJ_ACC_Finance' ) && method_exists( 'WBSJ_ACC_Finance', 'treasury_accounts' ) ) {
            foreach ( (array) WBSJ_ACC_Finance::treasury_accounts() as $treasury_account ) {
                if ( 'bank' !== ( $treasury_account->account_type ?? '' ) || 'active' !== ( $treasury_account->status ?? '' ) ) {
                    continue;
                }
                $account_number = self::decrypt_invoice_bank_value( $treasury_account->account_number_encrypted ?? '' );
                $iban = self::decrypt_invoice_bank_value( $treasury_account->iban_encrypted ?? '' );
                if ( '' === $account_number && ! empty( $treasury_account->account_number ) ) {
                    $account_number = sanitize_text_field( $treasury_account->account_number );
                }
                if ( '' === $iban && ! empty( $treasury_account->iban ) ) {
                    $iban = sanitize_text_field( $treasury_account->iban );
                }
                $reference_bank_accounts[] = array(
                    'name' => sanitize_text_field( $treasury_account->name ?? '' ),
                    'bank' => sanitize_text_field( $treasury_account->bank_name ?? '' ),
                    'account_number' => $account_number,
                    'iban' => $iban,
                );
                if ( count( $reference_bank_accounts ) >= 2 ) {
                    break;
                }
            }
        }

        nocache_headers();
        status_header( 200 );
        header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
        ob_start();
        ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( $template_options[ $template ]['label'] ?? 'فاکتور' ); ?> - <?php echo esc_html( $invoice->invoice_no ); ?></title>
<style>
@page{size:<?php echo esc_attr( $paper_size . ' ' . $orientation ); ?>;margin:<?php echo esc_attr( $page_margin ); ?>}
*{box-sizing:border-box}
body{font-family:<?php echo esc_attr( $font ); ?>,Tahoma,Arial,sans-serif;background:#eceff3;color:#111;margin:0;padding:16px;font-size:<?php echo absint( $font_size ); ?>px;line-height:1.6;print-color-adjust:exact;-webkit-print-color-adjust:exact}
.wbsj-ref-toolbar{display:flex;justify-content:center;align-items:end;gap:10px;flex-wrap:wrap;margin:0 auto 12px;max-width:1200px;padding:10px;background:#fff;border:1px solid #d6d9dd;border-radius:8px;font:13px Tahoma,Arial,sans-serif}
.wbsj-ref-toolbar label{display:flex;flex-direction:column;gap:4px}
.wbsj-ref-toolbar select{min-width:115px;padding:6px}
.wbsj-ref-toolbar button{padding:7px 14px;border:0;border-radius:5px;background:#222;color:#fff;cursor:pointer}
.wbsj-ref-toolbar .compact-toggle{flex-direction:row;align-items:center;gap:6px}
.wbsj-ref-toolbar .compact-toggle input{width:auto}
.ref-sheet{width:<?php echo esc_attr( $paper_width ); ?>;min-height:<?php echo esc_attr( $paper_height ); ?>;max-width:calc(100vw - 32px);margin:0 auto;background:#fff;padding:8mm;border:1px solid #bfc4ca;position:relative;overflow:hidden}
.ref-amount-words{margin-top:5px;padding:5px 8px;border:1px solid #555;border-right:3px solid #344b63;background:#fafafa;font-size:.86em;line-height:1.55;direction:rtl;text-align:right;overflow-wrap:anywhere;break-inside:avoid;page-break-inside:avoid}
.ref-amount-words strong{margin-left:4px}
.ref-sheet h1,.ref-sheet h2,.ref-sheet h3,.ref-sheet p{margin:0}
.ref-logo{max-width:<?php echo esc_attr( $logo_width ); ?>;max-height:26mm;display:block;height:auto;object-fit:contain}
.ref-table{width:100%;border-collapse:collapse;table-layout:fixed}
.ref-table th,.ref-table td{border:1px solid #222;padding:4px 5px;text-align:center;vertical-align:middle;overflow-wrap:anywhere}
.ref-table th{font-weight:800}
.ref-text-right{text-align:right}
.ref-muted{color:#555}
.ref-small{font-size:.88em}
.ref-tiny{font-size:.78em}
.ref-grid-2{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.ref-grid-3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}
.ref-box{border:1px solid #333;padding:6px 8px}
.ref-pill{border:1px solid #555;border-radius:12px;padding:2px 10px;display:inline-block}
.fake-qr{width:58px;height:58px;border:1px solid #222;background:
    linear-gradient(90deg,#111 0 8px,transparent 8px 12px,#111 12px 18px,transparent 18px 22px,#111 22px 30px,transparent 30px 36px,#111 36px 44px,transparent 44px 48px,#111 48px 58px),
    linear-gradient(#111 0 8px,transparent 8px 12px,#111 12px 18px,transparent 18px 22px,#111 22px 30px,transparent 30px 36px,#111 36px 44px,transparent 44px 48px,#111 48px 58px),#fff;background-blend-mode:multiply}
.fake-barcode{height:28px;background:repeating-linear-gradient(90deg,#111 0 2px,#fff 2px 3px,#111 3px 5px,#fff 5px 7px,#111 7px 8px,#fff 8px 10px);border:1px solid #333}
.ref-signline{min-height:28px;border-top:1px solid #444;padding-top:8px;text-align:center}
.ref-total-highlight{font-weight:900}
.template-ref_official_classic .ref-sheet, .template-ref_official_statement .ref-sheet{padding:6mm}
.t-official-top{display:grid;grid-template-columns:1fr 2fr 1fr;align-items:center;gap:8px;margin-bottom:4px}
.t-official-title{text-align:center;font-size:22px;font-weight:900}
.t-official-meta{display:grid;gap:4px}
.t-official-meta .row{display:flex;align-items:center;gap:6px}
.t-official-meta .val{border:1px solid #444;min-width:28mm;min-height:8mm;display:inline-flex;align-items:center;justify-content:center;padding:2px 6px;font-weight:700}
.t-sec-title{border:1px solid #444;padding:3px;text-align:center;font-weight:800;margin:3px 0 0}
.t-party{border:1px solid #444;padding:7px 8px;margin-bottom:3px}
.t-party-grid{display:grid;grid-template-columns:1.2fr 1fr 1fr;gap:5px 12px}
.t-party .fld{display:flex;gap:4px;align-items:baseline}.t-party .fld strong{white-space:nowrap}
.t-official-table th,.t-official-table td{font-size:.86em}.t-official-table .desc{text-align:right;padding-right:6px}
.t-sign-grid{display:grid;grid-template-columns:1fr 1fr;gap:0;border:1px solid #333;border-top:0}.t-sign-grid>div{min-height:22mm;padding:6px;border-left:1px solid #333}.t-sign-grid>div:last-child{border-left:0}
.t-footer-note{border:1px solid #333;border-top:0;padding:4px 8px;text-align:center;font-size:.82em}
.template-ref_service_navy_gold .ref-sheet{padding:6mm;background:#fff}
.navy-head{text-align:center;padding-bottom:8px}.navy-head h1{font-size:22px;font-weight:900}.navy-head .line{width:120px;height:2px;background:#dfb44e;margin:6px auto}
.navy-grid{display:grid;grid-template-columns:84mm 1fr;gap:8px}
.navy-panel,.navy-main,.navy-summary-card,.navy-bottom-box{border:1px solid #19334e;border-radius:10px;overflow:hidden}
.navy-panel .cap,.navy-main .cap,.navy-summary-card .cap{background:#0f2f4f;color:#fff;padding:5px 10px;font-weight:800}
.navy-main .cap.gold{background:#e8ab14;color:#17293d}
.navy-panel .body,.navy-main .body,.navy-summary-card .body,.navy-bottom-box{padding:8px 10px}
.navy-iban{background:#dff1c7;border:1px solid #a0c16b;border-radius:6px;padding:4px 8px;font-weight:700;text-align:center;margin:5px 0}
.navy-table th{background:#0f2f4f;color:#fff;border-color:#d6dbe1}.navy-table .subhead th{background:#e8ab14;color:#17293d}
.navy-summary{display:grid;grid-template-columns:1fr 1fr 1.2fr;gap:8px;margin-top:8px}.navy-summary-card.center .body{background:#0f2f4f;color:#fff;text-align:center}.navy-summary-card.center .big{font-size:22px;font-weight:900}
.navy-bottom{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:8px;margin-top:8px}.navy-bottom-box{text-align:center;padding:10px 6px;min-height:18mm}
.navy-foot{background:#0f2f4f;color:#fff;text-align:center;padding:8px 10px;margin-top:10px;font-size:.82em}
.template-ref_commercial_proposal .ref-sheet{padding:5mm}.en-top{display:grid;grid-template-columns:1fr 1fr 1fr;align-items:start;border:1px solid #111}.en-top>div{padding:8px;min-height:26mm}.en-top .mid{text-align:center;font-weight:800}.en-top .right{text-align:left;direction:ltr}.en-icons{display:flex;gap:8px;justify-content:flex-end;font-weight:900;font-size:30px;line-height:1}.en-proposal-title{border:1px solid #111;border-top:0;text-align:center;padding:5px;font-weight:800;text-transform:uppercase}.en-table th,.en-table td{font-size:.86em}.en-footer{display:grid;grid-template-columns:1fr 1fr;gap:0;border:1px solid #111;border-top:0}.en-footer>div{min-height:20mm;padding:6px;border-left:1px solid #111}.en-contact{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid #111;border-top:0}.en-contact>div{padding:6px;border-left:1px solid #111;text-align:center;font-size:.82em}.en-contact>div:last-child{border-left:0}
.template-ref_qr_compact .ref-sheet{padding:6mm}.qr-head{display:grid;grid-template-columns:58px 1fr 58px;align-items:center;margin-bottom:6px}.qr-head .center{text-align:center}.qr-panel{border:1px solid #444;border-radius:8px;padding:7px 10px;margin-bottom:6px}.qr-slim-tag{position:absolute;writing-mode:vertical-rl;left:8px;top:0;background:#71717a;color:#fff;padding:8px 5px;border-radius:0 0 8px 8px;font-size:.78em}.qr-table th{background:#f0f0f0}.qr-breakdown{display:grid;grid-template-columns:1.2fr 1fr;gap:12px;margin-top:8px}.qr-breakdown .box{padding-top:3px;border-top:1px solid #222}.qr-lines{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:10px}.qr-lines .line{border-bottom:1px dotted #666;min-height:16px;padding-bottom:4px;margin-bottom:8px}
.template-ref_banded_black .ref-sheet{padding:7mm}.band-head{text-align:center}.band-head h1{font-size:20px;font-weight:900}.band-panes{display:grid;grid-template-columns:1fr 1fr;gap:0}.band-pane{border:2px solid #4a4a4a;border-radius:14px;padding:6px 10px;position:relative}.band-tag{position:absolute;top:-2px;right:-2px;background:#6b7280;color:#fff;padding:8px 7px;border-radius:0 12px 0 12px;writing-mode:vertical-rl;font-size:.76em}.band-table th{background:#efefef}.band-footer-grid{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:0;border:1px solid #333;border-top:0}.band-footer-grid>div{min-height:24mm;padding:6px;border-left:1px solid #333}.band-footer-grid>div:last-child{border-left:0}
.template-ref_capsule_compact .ref-sheet{padding:7mm}.caps-head{display:grid;grid-template-columns:35mm 1fr 35mm;align-items:start}.caps-head .center{text-align:center}.capsule{border:2px solid #5b5b5b;border-radius:12px;padding:6px 10px;position:relative;margin-bottom:6px}.capsule .tag{position:absolute;top:-2px;right:-2px;background:#7b7b7b;color:#fff;padding:8px 7px;border-radius:0 10px 0 10px;writing-mode:vertical-rl;font-size:.76em}.caps-table th{background:#efefef}.caps-footer{margin-top:8px;text-align:center;font-size:.82em}
.template-ref_invoice_receipt .ref-sheet{padding:7mm}.receipt-top{display:grid;grid-template-columns:1fr 1fr;align-items:start}.receipt-receiptbox{border:1px solid #222;padding:8px 10px;margin-top:8px;min-height:28mm}.receipt-receiptbox .checks span{display:inline-block;margin-left:12px}.receipt-receiptbox .sign{margin-top:16px;text-align:left}
.template-ref_green_summary .ref-sheet{padding:7mm}.green-top{display:grid;grid-template-columns:32mm 1fr 52mm;align-items:start}.green-top .center{text-align:center}.green-customer{background:#dcebef;border:1px solid #8ea5a7;border-radius:8px;padding:8px 12px;margin-top:8px}.green-table th{background:#ececec}.green-highlight{background:#d7efc9;border:1px solid #a7cf8a;padding:6px 10px;font-weight:900;text-align:center}.green-dots .line{border-bottom:1px dashed #6b7280;min-height:18px;padding-bottom:4px;margin-bottom:6px}
/* Reference 1: close reconstruction of the supplied black-and-white A4 landscape form. */
.template-ref_official_classic .ref-sheet{padding:5mm 6mm 3mm;border:1px solid #222;min-height:0}
.template-ref_official_classic .t-official-top{grid-template-columns:1fr 2fr 1fr;gap:4mm;min-height:19mm;margin-bottom:2mm}
.template-ref_official_classic .t-official-top .official-logo{justify-self:start;align-self:center;min-width:27mm}
.template-ref_official_classic .t-official-title{font-size:16px;line-height:1.4}
.template-ref_official_classic .t-official-meta{gap:2mm;font-size:8px}
.template-ref_official_classic .t-official-meta .row{justify-content:flex-start;gap:2mm;white-space:nowrap}
.template-ref_official_classic .t-official-meta .val{min-width:36mm;min-height:7mm;border-radius:2px;padding:1px 4px;font-size:8px}
.template-ref_official_classic .t-sec-title{background:#ededed;border-color:#222;padding:1.2mm 2mm;margin:0;font-size:8.5px;line-height:1.3}
.template-ref_official_classic .t-party{padding:2mm 3mm;margin:0;border-color:#222;min-height:13mm}
.template-ref_official_classic .t-party-grid{grid-template-columns:1.2fr 1fr 1fr;gap:1.5mm 3mm}
.template-ref_official_classic .t-party .fld{font-size:7.4px;line-height:1.35;gap:2px;min-width:0}
.template-ref_official_classic .t-party .fld strong{font-weight:700;white-space:nowrap}
.template-ref_official_classic .t-official-table{margin:0;table-layout:fixed}
.template-ref_official_classic .t-official-table th,.template-ref_official_classic .t-official-table td{font-size:7.1px;line-height:1.22;padding:1.2mm .7mm;border-color:#222;overflow-wrap:anywhere}
.template-ref_official_classic .t-official-table thead .t-col-numbers th{height:5mm;background:#f4f4f4;font-size:7px;padding:0}
.template-ref_official_classic .t-official-table thead .t-col-labels th{height:11mm;background:#fff;font-size:7.1px;font-weight:700}
.template-ref_official_classic .t-official-table tbody td{height:6.5mm}
.template-ref_official_classic .t-official-table tfoot td{height:6mm;background:#ededed;font-weight:800}
.template-ref_official_classic .t-official-table .desc{text-align:right;padding-right:2mm}
.template-ref_official_classic .t-invoice-lower{display:grid;grid-template-columns:1fr 1fr;border:1px solid #222;border-top:0;min-height:19mm}
.template-ref_official_classic .t-invoice-terms{display:grid;grid-template-rows:1fr 1fr;min-width:0}
.template-ref_official_classic .t-invoice-terms>div{padding:1.5mm 2mm;font-size:7.6px;line-height:1.45;min-height:8.5mm}
.template-ref_official_classic .t-invoice-terms>div+div{border-top:1px solid #222}
.template-ref_official_classic .t-invoice-bank{border-left:1px solid #222;padding:1.5mm 2mm;display:flex;flex-direction:column;justify-content:center;gap:1mm;font-size:7.4px;line-height:1.4;min-width:0}
.template-ref_official_classic .t-bank-line{overflow-wrap:anywhere}
.template-ref_official_classic .t-sign-grid{min-height:17mm;border-color:#222}
.template-ref_official_classic .t-sign-grid>div{min-height:17mm;padding:2mm 3mm;font-size:7.8px;border-color:#222}
.template-ref_official_classic .t-footer-note{border:0;padding:1mm 0 0;text-align:center;font-size:6.8px;line-height:1.25}
.template-ref_official_classic .ref-sheet .ref-muted{color:#222}
@media print{
 .template-ref_official_classic .ref-sheet{width:auto;min-height:0;padding:0;border:0}
 .template-ref_official_classic .t-official-top{min-height:18mm}
 .template-ref_official_classic .t-party{min-height:12mm}
 .template-ref_official_classic .t-official-table th,.template-ref_official_classic .t-official-table td{font-size:6.8px}
}
@media print{
 body{width:auto!important;min-width:0!important;max-width:none!important;margin:0!important;padding:0!important;background:#fff}
 .wbsj-ref-toolbar{display:none!important}
 .ref-sheet{box-sizing:border-box;width:100%!important;min-width:0!important;min-height:0;max-width:none!important;border:0;margin:0;overflow:visible!important;zoom:var(--wbsj-print-zoom,1)}
 .ref-sheet table{width:100%;table-layout:fixed}
 .ref-sheet thead{display:table-header-group}
 .ref-sheet tfoot{display:table-footer-group}
 .ref-sheet tr{break-inside:avoid;page-break-inside:avoid}
 .ref-sheet img{max-width:100%;height:auto}
}
@media screen and (max-width:860px){body{padding:8px}.ref-sheet{width:100%;min-height:0;max-width:none;padding:10px}.t-party-grid,.navy-grid,.navy-summary,.navy-bottom,.ref-grid-2,.ref-grid-3,.en-top,.en-footer,.en-contact,.qr-head,.qr-breakdown,.qr-lines,.band-panes,.band-footer-grid,.caps-head,.green-top{grid-template-columns:1fr}.t-official-top{grid-template-columns:1fr}.t-sign-grid{grid-template-columns:1fr}.fake-qr{margin:0 auto}}
</style>
</head>
<body data-item-count="<?php echo absint( $item_count ); ?>" data-paper="<?php echo esc_attr( $paper_size ); ?>" data-orientation="<?php echo esc_attr( $orientation ); ?>" data-page-margin="<?php echo absint( $page_margin_mm ); ?>" class="template-<?php echo esc_attr( $template ); ?> <?php echo $compact_print ? 'invoice-print-compact' : ''; ?>">
<form class="wbsj-ref-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
    <input type="hidden" name="action" value="wbsj_acc_telegram_invoice_print">
    <input type="hidden" name="invoice_id" value="<?php echo absint( $invoice_id ); ?>">
    <input type="hidden" name="user_id" value="<?php echo absint( $wp_user_id ); ?>">
    <input type="hidden" name="expires" value="<?php echo absint( $expires ); ?>">
    <input type="hidden" name="sig" value="<?php echo esc_attr( $signature ); ?>">
    <input type="hidden" name="compact" id="wbsj-invoice-compact-value" value="<?php echo $compact_print ? '1' : '0'; ?>">
    <?php echo $template_selector; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <label>اندازه کاغذ<select name="paper" id="wbsj-invoice-paper"><option value="A4" <?php selected( $paper_size, 'A4' ); ?>>A4</option><option value="A5" <?php selected( $paper_size, 'A5' ); ?>>A5</option></select></label>
    <label>جهت صفحه<select name="orientation" id="wbsj-invoice-orientation"><option value="portrait" <?php selected( $orientation, 'portrait' ); ?>>عمودی</option><option value="landscape" <?php selected( $orientation, 'landscape' ); ?>>افقی</option></select></label>
    <label class="compact-toggle"><input type="checkbox" id="wbsj-invoice-compact-toggle" <?php checked( $compact_print, true ); ?>> حالت فشرده و تک‌صفحه‌ای</label>
    <button type="submit">بازسازی</button>
    <button type="button" onclick="window.wbsjAccPrintInvoice()">دانلود فاکتور PDF</button>
    <small>برای هر قالب، اندازه و جهت پیشنهادی به‌صورت خودکار روی فرم اعمال می‌شود.</small>
</form>
<main class="ref-sheet">
<?php switch ( $template ) :
case 'ref_official_classic': ?>
    <section class="t-official-top">
        <div class="official-logo"><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="لوگوی کسب‌وکار"><?php endif; ?></div>
        <div class="t-official-title">صورت‌حساب فروش کالا و خدمات</div>
        <div class="t-official-meta">
            <div class="row"><span>شماره سریال:</span><span class="val"><?php echo esc_html( $invoice->invoice_no ); ?></span></div>
            <div class="row"><span>تاریخ:</span><span class="val"><?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?></span></div>
        </div>
    </section>

    <div class="t-sec-title">مشخصات فروشنده</div>
    <section class="t-party"><div class="t-party-grid">
        <div class="fld"><strong>نام شخص حقیقی / حقوقی:</strong><span><?php echo esc_html( $business_name ?: '—' ); ?></span></div>
        <div class="fld"><strong>شماره اقتصادی:</strong><span><?php echo esc_html( $business_economic_code ?: '—' ); ?></span></div>
        <div class="fld"><strong>شماره ثبت / شناسه ملی:</strong><span><?php echo esc_html( $business_national_id ?: '—' ); ?></span></div>
        <div class="fld"><strong>نشانی:</strong><span><?php echo esc_html( $business_address ?: '—' ); ?></span></div>
        <div class="fld"><strong>کد پستی:</strong><span><?php echo esc_html( $business_postal_code ?: '—' ); ?></span></div>
        <div class="fld"><strong>شماره تلفن / نمابر:</strong><span><?php echo esc_html( $business_phone ?: '—' ); ?></span></div>
    </div></section>

    <div class="t-sec-title">مشخصات خریدار</div>
    <section class="t-party"><div class="t-party-grid">
        <div class="fld"><strong>نام شخص حقیقی / حقوقی:</strong><span><?php echo esc_html( $invoice->customer_company_name ?: $invoice->customer_name ?: '—' ); ?></span></div>
        <div class="fld"><strong>شماره اقتصادی:</strong><span>—</span></div>
        <div class="fld"><strong>شماره ثبت / شناسه ملی:</strong><span><?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?></span></div>
        <div class="fld"><strong>نشانی:</strong><span><?php echo esc_html( $invoice->customer_address ?: '—' ); ?></span></div>
        <div class="fld"><strong>کد پستی:</strong><span><?php echo esc_html( $invoice->customer_postal_code ?: '—' ); ?></span></div>
        <div class="fld"><strong>شماره تلفن / نمابر:</strong><span><?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></span></div>
    </div></section>

    <div class="t-sec-title">مشخصات کالا یا خدمات مورد معامله</div>
    <?php
    $classic_line_base_total = 0;
    foreach ( (array) $items as $classic_item ) {
        $classic_line_base_total += max( 0, (int) $classic_item->line_total );
    }
    $classic_net_total = max( 0, $classic_line_base_total - $discount_total );
    $classic_remaining_discount = $discount_total;
    $classic_remaining_tax = $tax_total;
    ?>
    <table class="ref-table t-official-table">
        <colgroup>
            <col style="width:5%"><col style="width:9%"><col style="width:22%"><col style="width:7%"><col style="width:7.5%"><col style="width:9%"><col style="width:9%"><col style="width:7.5%"><col style="width:9%"><col style="width:7.5%"><col style="width:7.5%">
        </colgroup>
        <thead>
            <tr class="t-col-numbers"><th>۱</th><th>۲</th><th>۳</th><th>۴</th><th>۵</th><th>۶</th><th>۷</th><th>۸</th><th>۹</th><th>۱۰</th><th>۱۱</th></tr>
            <tr class="t-col-labels">
                <th>ردیف</th><th>کد ملی کالا</th><th>شرح کالا یا خدمات</th><th>تعداد / مقدار</th><th>واحد</th>
                <th>مبلغ واحد (<?php echo esc_html( $currency ); ?>)</th><th>مبلغ کل (<?php echo esc_html( $currency ); ?>)</th>
                <th>مبلغ تخفیف (<?php echo esc_html( $currency ); ?>)</th><th>مبلغ کل پس از تخفیف (<?php echo esc_html( $currency ); ?>)</th>
                <th>هزینه حمل و نقل (<?php echo esc_html( $currency ); ?>)</th><th>جمع مبلغ کل (<?php echo esc_html( $currency ); ?>)</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ( (array) $items as $index => $item ) :
            $classic_base = max( 0, (int) $item->line_total );
            $classic_share_discount = ( $index === count( (array) $items ) - 1 )
                ? $classic_remaining_discount
                : ( $classic_line_base_total > 0 ? (int) round( $discount_total * $classic_base / $classic_line_base_total ) : 0 );
            $classic_share_discount = min( $classic_remaining_discount, max( 0, $classic_share_discount ) );
            $classic_remaining_discount -= $classic_share_discount;
            $classic_net = max( 0, $classic_base - $classic_share_discount );
            $classic_tax_share = ( $index === count( (array) $items ) - 1 )
                ? $classic_remaining_tax
                : ( $classic_net_total > 0 ? (int) round( $tax_total * $classic_net / $classic_net_total ) : 0 );
            $classic_tax_share = min( $classic_remaining_tax, max( 0, $classic_tax_share ) );
            $classic_remaining_tax -= $classic_tax_share;
            $classic_shipping_share = ( 0 === $index ) ? $shipping : 0;
            $classic_gross = (int) round( (float) $item->quantity * (int) $item->unit_price );
            $classic_discount_display = max( 0, (int) $item->discount ) + $classic_share_discount;
            $classic_row_total = $classic_net + $classic_tax_share + $classic_shipping_share;
        ?>
            <tr>
                <td><?php echo esc_html( $index + 1 ); ?></td>
                <td><?php echo esc_html( $item->sku ?: '—' ); ?></td>
                <td class="desc"><?php echo esc_html( $item->product_name ); ?></td>
                <td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td>
                <td><?php echo esc_html( $item->unit_name ?: 'عدد' ); ?></td>
                <td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td>
                <td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $classic_gross ) ); ?></td>
                <td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $classic_discount_display ) ); ?></td>
                <td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $classic_net ) ); ?></td>
                <td><?php echo $classic_shipping_share ? esc_html( WBSJ_ACC_Currency::format_number( $classic_shipping_share ) ) : '—'; ?></td>
                <td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $classic_row_total ) ); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="10">جمع کل:</td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></td></tr></tfoot>
    </table>

    <section class="t-invoice-lower">
        <div class="t-invoice-terms">
            <div><strong>شرایط و نحوه فروش:</strong>
                <?php echo ( $paid_total > 0 ? '☑ نقدی' : '□ نقدی' ); ?>
                &nbsp; <?php echo ( $due_total > 0 ? '☑ غیر نقدی' : '□ غیر نقدی' ); ?>
                <span> &nbsp; روش تسویه: <?php echo esc_html( $payment_mode ); ?></span>
            </div>
            <div><strong>توضیحات تکمیلی:</strong> <?php echo esc_html( $notes_text ); ?></div>
        </div>
        <div class="t-invoice-bank">
            <strong>اطلاعات بانکی فروشنده</strong>
            <?php if ( $reference_bank_accounts ) : foreach ( $reference_bank_accounts as $bank_account ) : ?>
                <div class="t-bank-line">
                    <?php echo esc_html( trim( $bank_account['bank'] . ' ' . $bank_account['name'] ) ); ?>
                    <?php if ( $bank_account['account_number'] ) : ?> · شماره حساب: <?php echo esc_html( $bank_account['account_number'] ); ?><?php endif; ?>
                    <?php if ( $bank_account['iban'] ) : ?> · شبا: <?php echo esc_html( $bank_account['iban'] ); ?><?php endif; ?>
                </div>
            <?php endforeach; else : ?>
                <div class="t-bank-line">اطلاعات حساب بانکی فعال در خزانه ثبت نشده است.</div>
            <?php endif; ?>
        </div>
    </section>

    <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
    <div class="t-sign-grid"><div>مهر و امضای فروشنده</div><div>مهر و امضای خریدار</div></div>
    <div class="t-footer-note">این سند بر اساس اطلاعات ثبت‌شده در سیستم صادر شده است.</div>
<?php break; case 'ref_service_navy_gold': ?>
    <div class="navy-head"><h1>فاکتور فروش خدمات</h1><div class="line"></div><div class="ref-muted">مشخصات فروشنده / ارائه‌دهنده خدمات</div></div>
    <div class="navy-grid">
        <div class="navy-panel"><div class="cap">اطلاعات بانکی</div><div class="body">
            <?php if ( $logo_url ) : ?><div style="margin-bottom:8px;text-align:right"><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"></div><?php endif; ?>
            <div>بانک: <strong><?php echo esc_html( $business_name ?: '—' ); ?></strong></div>
            <div class="navy-iban"><?php echo esc_html( $business_phone ?: 'شماره کارت / شبا در تنظیمات درج شود' ); ?></div>
            <div class="navy-iban"><?php echo esc_html( $business_economic_code ?: 'IR______________________' ); ?></div>
        </div></div>
        <div>
            <div class="navy-main"><div class="body" style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px"><div><h1 style="font-size:21px;font-weight:900">فاکتور فروش خدمات</h1><div class="ref-muted">مشخصات فروشنده / ارائه دهنده خدمات</div></div><div style="min-width:44mm;text-align:center;border:1px solid #c9cfda;border-radius:12px;padding:6px 8px"><div style="background:#e3a816;color:#111;padding:2px 8px;border-radius:10px;font-weight:900;margin-bottom:5px"><?php echo esc_html( $invoice->invoice_no ); ?></div><div>شماره فاکتور</div><div><?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?></div></div></div></div>
            <div class="navy-main" style="margin-top:7px"><div class="cap">مشخصات فروشنده</div><div class="body ref-grid-2"><div>نام شخص حقیقی / حقوقی: <?php echo esc_html( $business_name ); ?></div><div>شماره اقتصادی: <?php echo esc_html( $business_economic_code ?: '—' ); ?></div><div>شناسه ملی: <?php echo esc_html( $business_national_id ?: '—' ); ?></div><div>شماره تلفن / نمابر: <?php echo esc_html( $business_phone ?: '—' ); ?></div><div style="grid-column:1/-1">نشانی: <?php echo esc_html( $business_address ?: '—' ); ?></div></div></div>
            <div class="navy-main" style="margin-top:7px"><div class="cap">مشخصات خریدار / دریافت کننده خدمات</div><div class="body ref-grid-2"><div>نام شخص حقیقی / حقوقی: <?php echo esc_html( $invoice->customer_name ?: '—' ); ?></div><div>شماره اقتصادی: <?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?></div><div>کدپستی: <?php echo esc_html( $invoice->customer_postal_code ?: '—' ); ?></div><div>تلفن: <?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></div><div style="grid-column:1/-1">نشانی: <?php echo esc_html( $invoice->customer_address ?: '—' ); ?></div></div></div>
            <div class="navy-main" style="margin-top:7px"><div class="cap gold">مشخصات کالا یا خدمات</div><div class="body" style="padding:0"><table class="ref-table navy-table"><thead><tr><th style="width:5%">ردیف</th><th>شرح کالا یا خدمات</th><th style="width:8%">تعداد</th><th style="width:10%">واحد</th><th style="width:14%">مبلغ واحد (<?php echo esc_html( $currency ); ?>)</th><th style="width:14%">مبلغ کل (<?php echo esc_html( $currency ); ?>)</th><th style="width:14%">مبلغ تخفیف (<?php echo esc_html( $currency ); ?>)</th><th style="width:16%">مبلغ پس از کسر تخفیف (<?php echo esc_html( $currency ); ?>)</th><th style="width:12%">توضیحات</th></tr></thead><tbody>
                <?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td class="ref-text-right"><?php echo esc_html( $item->product_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( $item->unit_name ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) round( (float) $item->quantity * (int) $item->unit_price ) ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->discount ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td><td><?php echo esc_html( $item->serial_numbers ?: '' ); ?></td></tr><?php endforeach; ?></tbody></table></div></div>
            <div class="navy-summary"><div class="navy-summary-card"><div class="body" style="text-align:center"><div>مجموع قبل از تخفیف</div><div class="big"><?php echo esc_html( WBSJ_ACC_Currency::format_number( $subtotal ) ); ?></div><div><?php echo esc_html( $currency ); ?></div></div></div><div class="navy-summary-card"><div class="body" style="text-align:center"><div>مجموع پس از تخفیف</div><div class="big"><?php echo esc_html( WBSJ_ACC_Currency::format_number( max(0,$subtotal-$discount_total) ) ); ?></div><div><?php echo esc_html( $currency ); ?></div></div></div><div class="navy-summary-card center"><div class="body"><div>مبلغ قابل پرداخت</div><div class="big"><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></div><div><?php echo esc_html( $currency ); ?></div></div></div></div>
            <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
            <div class="navy-bottom"><div class="navy-bottom-box">مهر و امضای خریدار</div><div class="navy-bottom-box">مهر و امضای ارائه دهنده خدمات</div><div class="navy-bottom-box">تاریخ ارسال: <?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?></div><div class="navy-bottom-box">موعد پرداخت: <?php echo esc_html( $payment_mode ); ?></div></div>
        </div>
    </div>
    <div class="navy-foot"><?php echo esc_html( $notes_text ); ?></div>
<?php break; case 'ref_commercial_proposal': ?>
    <div class="en-top"><div><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"><?php endif; ?></div><div class="mid"><div><?php echo esc_html( $business_name ?: 'Company Name' ); ?></div></div><div class="right"><div class="en-icons"><span>⌁</span><span>CE</span></div><div>Date : <?php echo esc_html( date_i18n( 'Y/m/d', strtotime( $invoice->invoice_date ) ) ); ?></div><div>REV : <?php echo esc_html( $invoice->invoice_no ); ?></div><div>REF. NO : <?php echo esc_html( $invoice->id ); ?></div><div>CLIENT REQ. NO : <?php echo esc_html( $invoice->party_id ); ?></div><div>TOTAL PAGES : 1</div></div></div>
    <div class="en-proposal-title">COMMERCIAL PROPOSAL</div>
    <table class="ref-table en-table"><thead><tr><th style="width:5%">NO.</th><th style="width:5%">ROW</th><th>DESCRIPTION</th><th style="width:8%">QTY</th><th style="width:8%">UNIT</th><th style="width:10%">REMARK / DEVIATION</th><th style="width:10%">BRAND</th><th style="width:14%">UNIT PRICE (IRR)</th><th style="width:16%">TOTAL PRICE (IRR)</th></tr></thead><tbody>
    <?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td><?php echo esc_html( $index + 1 ); ?></td><td class="ref-text-right" style="direction:ltr;text-align:left"><?php echo esc_html( strtoupper( $item->product_name ) ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( strtoupper( $item->unit_name ?: 'PCS' ) ); ?></td><td></td><td><?php echo esc_html( $business_name ?: 'ACC TO MOP' ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><td colspan="3">TOTAL (IRR)</td><td><?php echo esc_html( number_format_i18n( array_sum( wp_list_pluck( (array) $items, 'quantity' ) ) ) ); ?></td><td colspan="3"></td><td colspan="2"><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></td></tr></tfoot></table>
    <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
    <div class="ref-box" style="border-top:0;padding:10px 8px;text-align:right;direction:rtl">توضیحات: <br>مدت اعتبار: ۴۸ ساعت می‌باشد.<br>به قیمت‌های پیشنهادی در هنگام صدور فاکتور مالیات بر ارزش افزوده اضافه خواهد شد.<br>هزینه‌های مربوط به حمل و بیمه بر عهده خریدار است.</div>
    <div class="en-footer"><div><strong>Prepared by :</strong></div><div><strong>Approved by :</strong><div style="margin-top:10px;border-top:1px solid #333;height:18mm"></div></div></div>
    <div class="en-contact"><div><?php echo esc_html( $business_address ?: 'Address' ); ?></div><div><?php echo esc_html( $business_phone ?: 'Phone' ); ?></div><div><?php echo esc_html( $invoice->customer_phone ?: 'Mobile' ); ?></div><div><?php echo esc_html( $settings['business_email'] ?? '' ); ?></div></div>
<?php break; case 'ref_qr_compact': ?>
    <div class="qr-head"><div class="fake-qr"></div><div class="center"><h1 style="font-size:20px;font-weight:900">فاکتور فروش</h1><div><?php echo esc_html( $business_name ); ?></div><div class="ref-muted">فاکتور</div></div><div style="text-align:left"><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"><?php endif; ?></div></div>
    <div class="qr-panel" style="position:relative"><div class="qr-slim-tag">فروشنده</div><div class="ref-grid-2" style="padding-left:18px"><div>نام: <?php echo esc_html( $business_name ?: '—' ); ?></div><div>کد اقتصادی: <?php echo esc_html( $business_economic_code ?: '—' ); ?></div><div>شناسه ملی: <?php echo esc_html( $business_national_id ?: '—' ); ?></div><div>کد پستی: <?php echo esc_html( $business_postal_code ?: '—' ); ?></div><div style="grid-column:1/-1">تلفن: <?php echo esc_html( $business_phone ?: '—' ); ?></div></div></div>
    <div class="qr-panel" style="position:relative"><div class="qr-slim-tag">خریدار</div><div class="ref-grid-2" style="padding-left:18px"><div>نام شخص حقیقی / حقوقی: <?php echo esc_html( $invoice->customer_name ?: '—' ); ?></div><div>تلفن: <?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></div><div>کد پستی: <?php echo esc_html( $invoice->customer_postal_code ?: '—' ); ?></div><div>وبسایت / ایمیل: <?php echo esc_html( $invoice->customer_company_name ?: '—' ); ?></div><div style="grid-column:1/-1">نشانی: <?php echo esc_html( $invoice->customer_address ?: '—' ); ?></div></div></div>
    <div class="fake-barcode"></div>
    <table class="ref-table qr-table" style="margin-top:6px"><thead><tr><th style="width:6%">ردیف</th><th>شرح کالا یا خدمات</th><th style="width:10%">تعداد / مقدار</th><th style="width:12%">واحد کالا</th><th style="width:14%">مبلغ واحد</th><th style="width:14%">مبلغ کل</th><th style="width:14%">ملاحظات</th></tr></thead><tbody><?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td class="ref-text-right"><?php echo esc_html( $item->product_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( $item->unit_name ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td><td><?php echo esc_html( $item->serial_numbers ?: '' ); ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="qr-breakdown"><div><div class="box"><strong>مجموع (<?php echo esc_html( $currency ); ?>):</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $subtotal ) ); ?></div><div class="box"><strong>تخفیف:</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $discount_total ) ); ?></div><div class="box"><strong>مالیات (%):</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total ) ); ?></div><div class="box"><strong>بدهی قبل:</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $due_total ) ); ?></div><div class="box ref-total-highlight"><strong>جمع کل (<?php echo esc_html( $currency ); ?>):</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></div></div><div><div style="font-weight:800">جمع کل به حروف:</div><div class="ref-box" style="margin-top:6px;min-height:18px;padding:6px 8px"><?php echo esc_html( $grand_total_words ); ?></div><div style="font-weight:800;margin-top:8px">سایر شرایط:</div><div class="qr-lines"><div><div class="line">عنوان :</div><div class="line">نحوه پرداخت :</div><div class="line">مدت اعتبار :</div></div><div><div class="line">توضیحات :</div><div class="line">&nbsp;</div><div class="line">&nbsp;</div></div></div></div></div>
    <div class="ref-grid-2" style="margin-top:10px"><div class="ref-signline">امضاء فروشنده</div><div class="ref-signline">امضاء خریدار</div></div>
<?php break; case 'ref_banded_black': ?>
    <div class="band-head"><?php if ( $logo_url ) : ?><div style="float:left"><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"></div><?php endif; ?><h1>فاکتور فروش</h1><div style="font-size:20px;font-weight:900"><?php echo esc_html( $business_name ); ?></div><div class="ref-muted">توسعه و پشتیبانی نرم افزارهای مختلف شخصی، مالی و اداری</div><div style="clear:both"></div></div>
    <div class="band-panes" style="margin-top:8px"><div class="band-pane"><div class="band-tag">فروشنده</div><div>نام شخص حقیقی یا حقوقی: <strong><?php echo esc_html( $business_name ); ?></strong></div><div>نشانی: <?php echo esc_html( $business_address ?: '—' ); ?></div><div>کد پستی: <?php echo esc_html( $business_postal_code ?: '—' ); ?></div><div>تلفن: <?php echo esc_html( $business_phone ?: '—' ); ?></div></div><div class="band-pane"><div class="band-tag">خریدار</div><div>نام: <strong><?php echo esc_html( $invoice->customer_name ?: '—' ); ?></strong></div><div>نشانی: <?php echo esc_html( $invoice->customer_address ?: '—' ); ?></div><div>کد پستی: <?php echo esc_html( $invoice->customer_postal_code ?: '—' ); ?></div><div>تلفن: <?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></div></div></div>
    <table class="ref-table band-table" style="margin-top:6px"><thead><tr><th style="width:5%">ردیف</th><th style="width:12%">کد کالا</th><th>شرح کالا</th><th style="width:9%">وزن</th><th style="width:9%">متراژ</th><th style="width:9%">واحد کالا</th><th style="width:8%">تعداد</th><th style="width:12%">بهای واحد</th><th style="width:12%">مبلغ کل</th><th style="width:11%">جمع مالیات و عوارض</th><th style="width:13%">جمع مبلغ کل بعلاوه مالیات و عوارض</th></tr></thead><tbody><?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td><?php echo esc_html( $item->sku ?: '—' ); ?></td><td class="ref-text-right"><?php echo esc_html( $item->product_name ); ?></td><td>—</td><td>—</td><td><?php echo esc_html( $item->unit_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total > 0 ? (int) round( $tax_total / max(1,count((array)$items)) ) : 0 ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total + ( $tax_total > 0 ? (int) round( $tax_total / max(1,count((array)$items)) ) : 0 ) ) ); ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><td colspan="8">جمع کل</td><td colspan="3"><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></td></tr></tfoot></table>
    <div class="ref-grid-2" style="gap:0;border:1px solid #333;border-top:0"><div style="padding:6px"><strong>شرایط پرداخت:</strong> روش تسویه: <?php echo esc_html( $payment_mode ); ?> — مدت زمان تسویه: ۱۰ روز</div><div style="padding:6px">از انتخاب شما متشکریم.</div></div>
    <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
    <div class="band-footer-grid"><div>امور مالی:<br>امضا و تاریخ</div><div>نام خریدار:<br>امضا و تاریخ</div><div>نام مدیر فروش:<br>امضا و تاریخ</div><div>نام فروشنده:<br>امضا و تاریخ</div></div>
    <div class="t-footer-note">توضیح سند: ۱ — فروش / ۲ — مالی</div>
<?php break; case 'ref_capsule_compact': ?>
    <div class="caps-head"><div>شماره : <?php echo esc_html( $invoice->invoice_no ); ?><br>تاریخ : <?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?><br>پیوست: ندارد</div><div class="center"><div style="font-size:20px;font-weight:900">فاکتور فروش</div><div style="font-size:22px;font-weight:900"><?php echo esc_html( $business_name ); ?></div><div>طراحی و توسعه نرم افزار</div></div><div style="text-align:left"><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"><?php endif; ?></div></div>
    <div class="capsule"><div class="tag">فروشنده</div><div>نام شرکت: <strong><?php echo esc_html( $business_name ); ?></strong> &nbsp; تلفن: <?php echo esc_html( $business_phone ?: '—' ); ?></div><div>کد پستی: <?php echo esc_html( $business_postal_code ?: '—' ); ?> &nbsp; شماره اقتصادی: <?php echo esc_html( $business_economic_code ?: '—' ); ?></div><div>نشانی: <?php echo esc_html( $business_address ?: '—' ); ?></div></div>
    <div class="capsule"><div class="tag">خریدار</div><div>نام مشتری: <strong><?php echo esc_html( $invoice->customer_name ?: '—' ); ?></strong> &nbsp; تلفن: <?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></div><div>کد پستی: <?php echo esc_html( $invoice->customer_postal_code ?: '—' ); ?> &nbsp; شماره اقتصادی: <?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?></div><div>نشانی: <?php echo esc_html( $invoice->customer_address ?: '—' ); ?></div></div>
    <table class="ref-table caps-table"><thead><tr><th style="width:6%">ردیف</th><th>شرح</th><th style="width:9%">تعداد</th><th style="width:10%">واحد</th><th style="width:14%">قیمت واحد</th><th style="width:10%">تخفیف</th><th style="width:11%">تخفیف کل</th><th style="width:14%">قیمت کل (<?php echo esc_html( $currency ); ?>)</th></tr></thead><tbody><?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td class="ref-text-right"><?php echo esc_html( $item->product_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( $item->unit_name ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->discount ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->discount ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><td colspan="2">جمع فاکتور</td><td colspan="2"><?php echo esc_html( number_format_i18n( array_sum( wp_list_pluck( (array) $items, 'quantity' ) ) ) ); ?></td><td colspan="4"><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></td></tr></tfoot></table>
    <div class="ref-grid-2" style="gap:0;border:1px solid #333;border-top:0"><div style="padding:6px"><strong>نقدی :</strong> ● &nbsp; <strong>مالیات و عوارض (%):</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total ) ); ?><br><strong>سایر هزینه‌ها:</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $shipping ) ); ?></div><div style="padding:6px"><strong>از انتخاب شما متشکریم.</strong><br>مبلغ قابل پرداخت: <strong><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></strong></div></div>
    <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
    <div class="ref-grid-3" style="gap:0;border:1px solid #333;border-top:0"><div style="padding:8px;text-align:center">امضاء خریدار</div><div style="padding:8px;text-align:center">امضاء فروشنده</div><div style="padding:8px;text-align:center">وب سایت: <?php echo esc_html( home_url() ); ?></div></div>
    <div class="caps-footer"><?php echo esc_html( $business_name ); ?> — <?php echo esc_html( $business_phone ?: '' ); ?> — <?php echo esc_html( $business_address ?: '' ); ?></div>
<?php break; case 'ref_invoice_receipt': ?>
    <div class="receipt-top"><div><div style="font-size:20px;font-weight:900"><?php echo esc_html( $business_name ); ?></div><div>فاکتور فروش</div></div><div style="text-align:left"><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"><?php endif; ?></div></div>
    <div class="capsule" style="margin-top:8px"><div class="tag">فروشنده</div><div>نام شرکت: <strong><?php echo esc_html( $business_name ); ?></strong> &nbsp; تلفن: <?php echo esc_html( $business_phone ?: '—' ); ?></div><div>نشانی: <?php echo esc_html( $business_address ?: '—' ); ?></div></div>
    <div class="capsule"><div class="tag">خریدار / دریافت کننده نهایی</div><div>نام مشتری: <strong><?php echo esc_html( $invoice->customer_name ?: '—' ); ?></strong> &nbsp; تلفن: <?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></div><div>نشانی: <?php echo esc_html( $invoice->customer_address ?: '—' ); ?></div></div>
    <table class="ref-table caps-table"><thead><tr><th style="width:6%">ردیف</th><th>شرح کالا</th><th style="width:10%">تعداد</th><th style="width:16%">قیمت واحد</th><th style="width:16%">قیمت کل</th></tr></thead><tbody><?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td class="ref-text-right"><?php echo esc_html( $item->product_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="ref-grid-2" style="gap:0;border:1px solid #333;border-top:0"><div style="padding:6px"><strong>شرایط فروش:</strong> <?php echo esc_html( $payment_mode ); ?><br>تخفیف: <?php echo esc_html( WBSJ_ACC_Currency::format_number( $discount_total ) ); ?><br>مالیات و عوارض (%): <?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total ) ); ?></div><div style="padding:6px"><strong>جمع:</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?><br><strong>مبلغ قابل پرداخت:</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( max( $grand_total, $due_total ) ) ); ?> <?php echo esc_html( $currency ); ?></div></div>
    <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
    <div class="ref-grid-2" style="margin-top:10px"><div class="ref-signline">امضاء خریدار</div><div class="ref-signline">امضاء فروشنده</div></div>
    <div class="receipt-receiptbox"><div><strong>فاکتور شماره</strong> <?php echo esc_html( $invoice->invoice_no ); ?> — <strong>به تاریخ</strong> <?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?> — <strong>به مبلغ</strong> <?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?> <?php echo esc_html( $currency ); ?></div><div style="margin-top:8px">تحویل مشتری اول شد.</div><div class="checks" style="margin-top:8px">تسویه: <span>☑ نقدی</span><span>☐ اعتباری</span></div><div class="sign">امضاء تحویل گیرنده</div></div>
    <div class="receipt-receiptbox"><div><strong>فاکتور شماره</strong> <?php echo esc_html( $invoice->invoice_no ); ?></div><div style="margin-top:8px">بصورت امانی تحویل اینجانب گردید.</div><div class="sign">امضاء تحویل گیرنده</div></div>
<?php break; case 'ref_green_summary': ?>
    <div class="green-top"><div><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"><?php endif; ?></div><div class="center"><div style="font-size:20px;font-weight:900">به نام خدا</div><div style="font-size:22px;font-weight:900">فاکتور فروش</div><div style="font-size:20px;font-weight:900"><?php echo esc_html( $business_name ); ?></div></div><div style="text-align:left">شماره: <?php echo esc_html( $invoice->invoice_no ); ?><br>تاریخ: <?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?><br>صفحه: 1 از 1</div></div>
    <div class="green-customer">نام مشتری اول : <strong><?php echo esc_html( $invoice->customer_name ?: '—' ); ?></strong> &nbsp; تلفن: <?php echo esc_html( $invoice->customer_phone ?: '—' ); ?> &nbsp; شماره اقتصادی : <?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?><br>نشانی: <?php echo esc_html( $invoice->customer_address ?: '—' ); ?></div>
    <table class="ref-table green-table" style="margin-top:8px"><thead><tr><th style="width:6%">ردیف</th><th>شرح</th><th style="width:10%">تعداد</th><th style="width:16%">قیمت واحد</th><th style="width:16%">قیمت کل</th></tr></thead><tbody><?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td class="ref-text-right"><?php echo esc_html( $item->product_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td></tr><?php endforeach; ?></tbody></table>
    <div class="ref-grid-2" style="gap:24px;margin-top:10px"><div><div>مجموع (<?php echo esc_html( $currency ); ?>): <?php echo esc_html( WBSJ_ACC_Currency::format_number( $subtotal ) ); ?></div><div>مالیات بر ارزش افزوده (%): <?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total ) ); ?></div><div class="green-highlight" style="margin-top:6px"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div></div><div><div>قیمت‌های فوق به <?php echo esc_html( $currency ); ?> است.</div><div>تسویه به صورت نقدی می‌باشد.</div></div></div>
    <div class="ref-grid-2" style="margin-top:10px"><div class="green-dots"><div class="line">شماره کارت: <?php echo esc_html( $business_phone ?: '' ); ?></div><div class="line">شماره شبا: <?php echo esc_html( $business_economic_code ?: '' ); ?></div><div class="line">مدت اعتبار: ۲۴ ساعت</div><div class="line">شرایط حمل و نقل:</div></div><div class="green-dots"><div class="line">توضیحات: <?php echo esc_html( $notes_text ); ?></div><div class="line">اقدام کننده: </div><div class="line">با تقدیم احترام</div><div class="line">&nbsp;</div></div></div>
    <div class="ref-grid-2" style="margin-top:14px"><div class="ref-signline">امضاء و مهر</div><div class="ref-box" style="border-radius:8px;text-align:center"><?php echo esc_html( $business_address ?: '—' ); ?></div></div>
<?php break; case 'ref_official_statement': ?>
    <section class="t-official-top">
        <div class="official-logo"><?php if ( $logo_url ) : ?><img class="ref-logo" src="<?php echo esc_url( $logo_url ); ?>" alt="logo"><?php endif; ?></div>
        <div class="t-official-title">صورت‌حساب فروش کالا و خدمات</div>
        <div class="t-official-meta"><div class="row"><span>شماره :</span><span class="val"><?php echo esc_html( $invoice->invoice_no ); ?></span></div><div class="row"><span>تاریخ :</span><span class="val"><?php echo esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ); ?></span></div></div>
    </section>
    <div class="t-sec-title">مشخصات خریدار</div><section class="t-party"><div class="t-party-grid"><div class="fld"><strong>نام شخص حقیقی / حقوقی:</strong><span><?php echo esc_html( $invoice->customer_name ?: '—' ); ?></span></div><div class="fld"><strong>شماره ثبت:</strong><span><?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?></span></div><div class="fld"><strong>شماره اقتصادی:</strong><span><?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?></span></div><div class="fld"><strong>نشانی کامل استان / شهرستان:</strong><span><?php echo esc_html( $invoice->customer_address ?: '—' ); ?></span></div><div class="fld"><strong>شناسه ملی:</strong><span><?php echo esc_html( $invoice->customer_national_id ?: '—' ); ?></span></div><div class="fld"><strong>شماره تلفن / نمابر:</strong><span><?php echo esc_html( $invoice->customer_phone ?: '—' ); ?></span></div></div></section>
    <div class="t-sec-title">مشخصات کالا و خدمات مورد معامله</div>
    <table class="ref-table t-official-table"><thead><tr><th style="width:5%">ردیف</th><th>شرح کالا/خدمات</th><th style="width:8%">تعداد</th><th style="width:8%">واحد اندازه گیری</th><th style="width:10%">مبلغ واحد (<?php echo esc_html( $currency ); ?>)</th><th style="width:10%">مبلغ کل (<?php echo esc_html( $currency ); ?>)</th><th style="width:10%">منبع</th><th style="width:10%">زمان تحویل</th><th style="width:12%">جمع عوارض و مالیات ارزش افزوده</th><th style="width:12%">جمع مبلغ کل بعلاوه جمع عوارض و مالیات ارزش افزوده (<?php echo esc_html( $currency ); ?>)</th></tr></thead><tbody><?php foreach ( (array) $items as $index => $item ) : ?><tr><td><?php echo esc_html( $index + 1 ); ?></td><td class="desc"><?php echo esc_html( $item->product_name ); ?></td><td><?php echo esc_html( self::format_quantity( $item->quantity ) ); ?></td><td><?php echo esc_html( $item->unit_name ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->unit_price ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total ) ); ?></td><td><?php echo $index===0 ? 'منبع اول' : ( $index===1 ? 'منبع دوم' : 'منبع سوم' ); ?></td><td><?php echo esc_html( date_i18n( 'Y/m/d', strtotime( '+' . ( $index + 1 ) . ' day', strtotime( $invoice->invoice_date ) ) ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total > 0 ? (int) round( $tax_total / max(1,count((array)$items)) ) : 0 ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( (int) $item->line_total + ( $tax_total > 0 ? (int) round( $tax_total / max(1,count((array)$items)) ) : 0 ) ) ); ?></td></tr><?php endforeach; ?></tbody><tfoot><tr><td colspan="8">جمع کل:</td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $tax_total ) ); ?></td><td><?php echo esc_html( WBSJ_ACC_Currency::format_number( $grand_total ) ); ?></td></tr></tfoot></table>
    <div class="ref-amount-words"><strong>مبلغ نهایی به حروف:</strong> <?php echo esc_html( $grand_total_words ); ?></div>
    <div class="ref-grid-2" style="gap:0;border:1px solid #333;border-top:0"><div style="padding:6px"><strong>شرایط و نحوه فروش :</strong> □ نقدی □ غیر نقدی</div><div style="padding:6px"><strong>توضیحات:</strong> <?php echo esc_html( $notes_text ); ?></div></div>
    <div class="t-sign-grid"><div>مهر و امضای خریدار</div><div>مهر و امضای فروشنده</div></div>
    <div class="t-footer-note"><?php echo esc_html( $business_address ?: '—' ); ?></div>
<?php break; default: ?>
    <div class="band-head"><h1>فاکتور</h1></div>
<?php endswitch; ?>
</main>
<script>
(function(){
    var body=document.body, sheet=document.querySelector('.ref-sheet');
    function fitForPrint(){
        if(!sheet){return;}
        var paper=body.getAttribute('data-paper')||'A4';
        var orientation=body.getAttribute('data-orientation')||'portrait';
        var margin=parseFloat(body.getAttribute('data-page-margin')||'8');
        var pageWidth=paper==='A5'?148:210;
        var pageHeight=paper==='A5'?210:297;
        if(orientation==='landscape'){var swap=pageWidth;pageWidth=pageHeight;pageHeight=swap;}
        var availableWidth=Math.max(80,(pageWidth-(margin*2))*96/25.4);
        var availableHeight=Math.max(80,(pageHeight-(margin*2))*96/25.4);
        body.style.setProperty('--wbsj-print-zoom','1');
        var rect=sheet.getBoundingClientRect();
        var width=Math.max(rect.width,sheet.scrollWidth);
        var height=Math.max(rect.height,sheet.scrollHeight);
        var candidate=Math.min(availableWidth/Math.max(1,width),availableHeight/Math.max(1,height))*0.985;
        var scale=1;
        if(body.classList.contains('invoice-print-compact') && candidate<1 && candidate>=0.72){scale=candidate;}
        body.style.setProperty('--wbsj-print-zoom',scale.toFixed(3));
        body.setAttribute('data-print-scale',scale.toFixed(3));
    }
    window.addEventListener('beforeprint',fitForPrint);
    window.addEventListener('load',function(){
        var ready=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
        var images=Array.prototype.slice.call(document.images).map(function(img){
            if(img.complete){return Promise.resolve();}
            return new Promise(function(resolve){img.addEventListener('load',resolve,{once:true});img.addEventListener('error',resolve,{once:true});});
        });
        Promise.all([ready].concat(images)).then(function(){fitForPrint();});
    });
    window.addEventListener('afterprint',function(){body.style.removeProperty('--wbsj-print-zoom');});
    var compactToggle=document.getElementById('wbsj-invoice-compact-toggle');
    var compactValue=document.getElementById('wbsj-invoice-compact-value');
    var paperSelect=document.getElementById('wbsj-invoice-paper');
    var orientationSelect=document.getElementById('wbsj-invoice-orientation');
    var templateSelect=document.querySelector('select[name="template"]');
    var templateDefaults={
        ref_official_classic:{paper:'A4',orientation:'landscape',compact:true},
        ref_service_navy_gold:{paper:'A4',orientation:'landscape',compact:true},
        ref_commercial_proposal:{paper:'A4',orientation:'landscape',compact:true},
        ref_qr_compact:{paper:'A4',orientation:'portrait',compact:true},
        ref_banded_black:{paper:'A4',orientation:'landscape',compact:true},
        ref_capsule_compact:{paper:'A4',orientation:'portrait',compact:true},
        ref_invoice_receipt:{paper:'A4',orientation:'portrait',compact:true},
        ref_green_summary:{paper:'A4',orientation:'portrait',compact:true},
        ref_official_statement:{paper:'A4',orientation:'landscape',compact:true},
        official_form:{paper:'A4',orientation:'landscape',compact:true}
    };
    function applyTemplateDefaults(force){
        if(!templateSelect){return;}
        var cfg=templateDefaults[templateSelect.value];
        if(!cfg){return;}
        if(paperSelect && (force || !paperSelect.value)){paperSelect.value=cfg.paper;}
        if(orientationSelect && (force || !orientationSelect.value)){orientationSelect.value=cfg.orientation;}
        if(compactToggle && typeof cfg.compact!=='undefined'){
            compactToggle.checked=!!cfg.compact;
            body.classList.toggle('invoice-print-compact',!!cfg.compact);
            if(compactValue){compactValue.value=cfg.compact?'1':'0';}
        }
    }
    if(compactToggle){compactToggle.addEventListener('change',function(){body.classList.toggle('invoice-print-compact',compactToggle.checked);if(compactValue){compactValue.value=compactToggle.checked?'1':'0';}});}
    if(templateSelect){templateSelect.addEventListener('change',function(){applyTemplateDefaults(true);});}
    applyTemplateDefaults(false);
    window.wbsjAccPrintInvoice=function(){window.print();};
    if(<?php echo $download_requested ? 'true' : 'false'; ?> || new URLSearchParams(window.location.search).get('download')==='1'){
        window.addEventListener('load',function(){
            var ready=document.fonts&&document.fonts.ready?document.fonts.ready:Promise.resolve();
            var images=Array.prototype.slice.call(document.images).map(function(img){if(img.complete){return Promise.resolve();}return new Promise(function(resolve){img.addEventListener('load',resolve,{once:true});img.addEventListener('error',resolve,{once:true});});});
            Promise.all([ready].concat(images)).then(function(){setTimeout(function(){window.print();},250);});
        });
    }
})();
</script>
</body></html>
        <?php
        echo ob_get_clean();
    }

    private function consume_link_code( $code, $from, $chat_id, $update_id ) {
        global $wpdb;
        $code = strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $code ) );
        $hash = hash( 'sha256', $code );
        $codes = WBSJ_ACC_Database::table( 'telegram_link_codes' );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $codes WHERE code_hash=%s AND used_at IS NULL AND expires_at>%s LIMIT 1", $hash, current_time( 'mysql', true ) ) );
        if ( ! $row || ! get_user_by( 'id', absint( $row->wp_user_id ) ) ) {
            self::send_message( $chat_id, 'کد اتصال معتبر نیست یا منقضی شده است. کد جدیدی از مدیر دریافت کنید.' );
            self::log_event( absint( $from['id'] ), $chat_id, $update_id, 'link_code_rejected', 'blocked', 'Invalid, expired or consumed link code.' );
            return;
        }
        $now = current_time( 'mysql' );
        // Claim the one-time code before creating the account link; only one concurrent request can win.
        $claimed = $wpdb->update( $codes, array( 'used_at' => $now ), array( 'id' => absint( $row->id ), 'used_at' => null ) );
        if ( 1 !== (int) $claimed ) {
            self::send_message( $chat_id, 'این کد قبلاً استفاده شده است. کد جدیدی از مدیر دریافت کنید.' );
            self::log_event( absint( $from['id'] ), $chat_id, $update_id, 'link_code_replay', 'blocked', 'One-time link code was already consumed.' );
            return;
        }
        $users = WBSJ_ACC_Database::table( 'telegram_users' );
        $data = array(
            'telegram_user_id' => absint( $from['id'] ),
            'chat_id' => (int) $chat_id,
            'wp_user_id' => absint( $row->wp_user_id ),
            'username' => sanitize_text_field( $from['username'] ?? '' ),
            'first_name' => sanitize_text_field( $from['first_name'] ?? '' ),
            'status' => 'active',
            'permissions' => wp_json_encode( array() ),
            'linked_at' => $now,
            'last_seen_at' => $now,
            'updated_at' => $now,
        );
        $existing = self::find_telegram_user( absint( $from['id'] ) );
        if ( $existing ) {
            $saved = $wpdb->update( $users, $data, array( 'id' => absint( $existing->id ) ) );
        } else {
            $data['created_at'] = $now;
            $saved = $wpdb->insert( $users, $data );
        }
        if ( false === $saved ) {
            self::send_message( $chat_id, 'اتصال حساب انجام نشد. لطفاً با مدیر سامانه تماس بگیرید.' );
            self::log_event( absint( $from['id'] ), $chat_id, $update_id, 'link_database_error', 'error', 'Telegram user link could not be saved.' );
            return;
        }
        self::clear_session( absint( $from['id'] ) );
        self::send_message( $chat_id, 'اتصال حساب تلگرام شما با موفقیت انجام شد. منوی گزارش‌ها بر اساس مجوزهای حساب وردپرس نمایش داده می‌شود.' );
        $linked_wp_user = get_user_by( 'id', absint( $row->wp_user_id ) );
        self::send_main_menu( $chat_id, 'منوی امکانات مجاز شما:', $linked_wp_user );
        self::log_event( absint( $from['id'] ), $chat_id, $update_id, 'user_linked', 'success', 'Telegram account linked to WordPress user ID ' . absint( $row->wp_user_id ) . '.' );
    }

    private static function find_telegram_user( $telegram_id ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_users' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE telegram_user_id=%d LIMIT 1", absint( $telegram_id ) ) );
    }

    private static function touch_user( $telegram_id, $chat_id, $from ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_users' );
        $wpdb->update( $table, array(
            'chat_id' => (int) $chat_id,
            'username' => sanitize_text_field( $from['username'] ?? '' ),
            'first_name' => sanitize_text_field( $from['first_name'] ?? '' ),
            'last_seen_at' => current_time( 'mysql' ),
            'updated_at' => current_time( 'mysql' ),
        ), array( 'telegram_user_id' => absint( $telegram_id ) ) );
    }

    public static function group_settings() {
        $settings = get_option( 'wbsj_acc_telegram_group_settings', array() );
        if ( ! is_array( $settings ) ) {
            $settings = array();
        }
        $defaults = array(
            'chat_ids' => array(),
            'notify_invoice' => 0,
            'notify_payment' => 0,
            'notify_expense' => 0,
            'notify_stock' => 0,
            'notify_low_stock' => 0,
            'notify_check_due' => 0,
            'notify_overdue_debt' => 0,
            'daily_report' => 0,
            'report_time' => '08:00',
            'alerts_time' => '09:00',
            'check_days_ahead' => 3,
            'overdue_days' => 30,
            'last_daily_report_date' => '',
        );
        return array_merge( $defaults, $settings );
    }

    public static function save_group_settings( $data ) {
        $raw_ids = (string) ( $data['chat_ids'] ?? '' );
        $parts = preg_split( '/[\\r\\n,;\\s]+/', $raw_ids );
        $chat_ids = array();
        foreach ( $parts as $part ) {
            $part = trim( $part );
            if ( '' === $part ) { continue; }
            if ( ! preg_match( '/^-\\d{5,20}$/', $part ) ) {
                return new WP_Error( 'telegram_group_chat_id_invalid', 'شناسه گروه باید یک Chat ID منفی معتبر باشد؛ هر گروه را در یک خط وارد کنید.' );
            }
            $chat_ids[] = (int) $part;
        }
        $chat_ids = array_values( array_unique( $chat_ids ) );
        if ( count( $chat_ids ) > 10 ) {
            return new WP_Error( 'telegram_group_limit', 'حداکثر ۱۰ گروه مدیریتی قابل ثبت است.' );
        }
        $report_time = sanitize_text_field( $data['report_time'] ?? '08:00' );
        $alerts_time = sanitize_text_field( $data['alerts_time'] ?? '09:00' );
        if ( ! preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $report_time ) ) { $report_time = '08:00'; }
        if ( ! preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $alerts_time ) ) { $alerts_time = '09:00'; }
        $settings = array(
            'chat_ids' => $chat_ids,
            'notify_invoice' => empty( $data['notify_invoice'] ) ? 0 : 1,
            'notify_payment' => empty( $data['notify_payment'] ) ? 0 : 1,
            'notify_expense' => empty( $data['notify_expense'] ) ? 0 : 1,
            'notify_stock' => empty( $data['notify_stock'] ) ? 0 : 1,
            'notify_low_stock' => empty( $data['notify_low_stock'] ) ? 0 : 1,
            'notify_check_due' => empty( $data['notify_check_due'] ) ? 0 : 1,
            'notify_overdue_debt' => empty( $data['notify_overdue_debt'] ) ? 0 : 1,
            'daily_report' => empty( $data['daily_report'] ) ? 0 : 1,
            'report_time' => $report_time,
            'alerts_time' => $alerts_time,
            'check_days_ahead' => min( 30, max( 0, absint( $data['check_days_ahead'] ?? 3 ) ) ),
            'overdue_days' => min( 365, max( 1, absint( $data['overdue_days'] ?? 30 ) ) ),
            'last_daily_report_date' => self::group_settings()['last_daily_report_date'],
        );
        update_option( 'wbsj_acc_telegram_group_settings', $settings, false );
        return true;
    }

    private static function queue_to_groups( $preference, $text ) {
        $settings = self::group_settings();
        if ( empty( $settings[ $preference ] ) || empty( $settings['chat_ids'] ) || ! is_array( $settings['chat_ids'] ) ) {
            return 0;
        }
        $queued = 0;
        foreach ( $settings['chat_ids'] as $chat_id ) {
            if ( self::queue_message( (int) $chat_id, $text, '', $preference ) ) {
                ++$queued;
            }
        }
        return $queued;
    }

    public static function health_check() {
        $me = self::api_request( 'getMe' );
        if ( is_wp_error( $me ) ) {
            self::update_status( 'health_last_error', $me->get_error_message() );
            self::update_status( 'health_checked_at', current_time( 'mysql' ) );
            return $me;
        }
        $webhook = self::api_request( 'getWebhookInfo' );
        if ( is_wp_error( $webhook ) ) {
            self::update_status( 'health_last_error', $webhook->get_error_message() );
            self::update_status( 'health_checked_at', current_time( 'mysql' ) );
            return $webhook;
        }
        $result = array(
            'username' => sanitize_text_field( $me['username'] ?? '' ),
            'webhook_url' => esc_url_raw( $webhook['url'] ?? '' ),
            'pending_update_count' => absint( $webhook['pending_update_count'] ?? 0 ),
            'last_error_message' => sanitize_text_field( $webhook['last_error_message'] ?? '' ),
            'last_error_date' => absint( $webhook['last_error_date'] ?? 0 ),
            'max_connections' => absint( $webhook['max_connections'] ?? 0 ),
        );
        self::update_status( 'health_last_error', $result['last_error_message'] );
        self::update_status( 'health_checked_at', current_time( 'mysql' ) );
        self::update_status( 'health_pending_updates', $result['pending_update_count'] );
        self::update_status( 'health_webhook_url', $result['webhook_url'] );
        return $result;
    }

    public static function retry_outbox_message( $message_id ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_outbox' );
        $message = $wpdb->get_row( $wpdb->prepare( "SELECT chat_id,topic FROM $table WHERE id=%d AND status='failed'", absint( $message_id ) ) );
        if ( ! $message || ! self::outbox_destination_is_authorized( (int) $message->chat_id, (string) $message->topic ) ) {
            return false;
        }
        $updated = $wpdb->update(
            $table,
            array(
                'status' => 'retry',
                'attempts' => 0,
                'next_attempt_at' => current_time( 'mysql' ),
                'last_error' => null,
            ),
            array(
                'id' => absint( $message_id ),
                'status' => 'failed',
            )
        );
        return 1 === $updated;
    }

        private static function outbox_destination_is_authorized( $chat_id, $topic = '' ) {
        global $wpdb;
        $users = WBSJ_ACC_Database::table( 'telegram_users' );
        $linked = $wpdb->get_row( $wpdb->prepare(
            "SELECT wp_user_id FROM $users WHERE chat_id=%d AND status='active' ORDER BY id DESC LIMIT 1",
            (int) $chat_id
        ) );
        if ( $linked ) {
            $wp_user = get_user_by( 'id', absint( $linked->wp_user_id ) );
            if ( ! $wp_user || ( ! user_can( $wp_user, 'manage_options' ) && ! user_can( $wp_user, 'wbsj_acc_access' ) ) ) {
                return false;
            }
            if ( '' === $topic ) { return true; }
            $capabilities = array(
                'notify_invoice' => array( 'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_reports', 'wbsj_acc_view_finance', 'manage_options' ),
                'notify_payment' => array( 'wbsj_acc_create_payment', 'wbsj_acc_view_finance', 'manage_options' ),
                'notify_expense' => array( 'wbsj_acc_create_expense', 'wbsj_acc_view_finance', 'manage_options' ),
                'notify_stock' => array( 'wbsj_acc_view_stock', 'wbsj_acc_adjust_stock', 'manage_options' ),
                'notify_low_stock' => array( 'wbsj_acc_view_stock', 'manage_options' ),
                'notify_check_due' => array( 'wbsj_acc_manage_checks', 'wbsj_acc_view_finance', 'manage_options' ),
                'notify_overdue_debt' => array( 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_finance', 'manage_options' ),
                'daily_report' => array( 'wbsj_acc_reports', 'wbsj_acc_view_finance', 'manage_options' ),
            );
            return isset( $capabilities[ $topic ] ) && self::user_can_any( $wp_user, $capabilities[ $topic ] );
        }
        $groups = self::group_settings();
        return in_array( (int) $chat_id, array_map( 'intval', (array) $groups['chat_ids'] ), true ) &&
            ( '' === $topic || ! empty( $groups[ $topic ] ) );
    }

    private static function queue_message( $chat_id, $text, $parse_mode = '', $topic = '' ) {
        global $wpdb;
        $chat_id = (int) $chat_id;
        if ( ! $chat_id || '' === trim( (string) $text ) ) {
            return false;
        }
        return false !== $wpdb->insert(
            WBSJ_ACC_Database::table( 'telegram_outbox' ),
            array(
                'chat_id' => $chat_id,
                'topic' => sanitize_key( $topic ),
                'message_text' => (string) $text,
                'parse_mode' => in_array( $parse_mode, array( 'HTML', 'MarkdownV2' ), true ) ? $parse_mode : '',
                'status' => 'pending',
                'attempts' => 0,
                'next_attempt_at' => current_time( 'mysql' ),
                'created_at' => current_time( 'mysql' ),
            )
        );
    }

            private static function queue_for_preference( $preference, $text ) {
        global $wpdb;
        $allowed_preferences = array(
            'notify_invoice', 'notify_payment', 'notify_expense', 'notify_stock',
            'notify_low_stock', 'notify_check_due', 'notify_overdue_debt',
        );
        if ( ! in_array( $preference, $allowed_preferences, true ) ) {
            return 0;
        }
        $capabilities = array(
            'notify_invoice' => array( 'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_reports', 'wbsj_acc_view_finance', 'manage_options' ),
            'notify_payment' => array( 'wbsj_acc_create_payment', 'wbsj_acc_view_finance', 'manage_options' ),
            'notify_expense' => array( 'wbsj_acc_create_expense', 'wbsj_acc_view_finance', 'manage_options' ),
            'notify_stock' => array( 'wbsj_acc_view_stock', 'wbsj_acc_adjust_stock', 'manage_options' ),
            'notify_low_stock' => array( 'wbsj_acc_view_stock', 'manage_options' ),
            'notify_check_due' => array( 'wbsj_acc_manage_checks', 'wbsj_acc_view_finance', 'manage_options' ),
            'notify_overdue_debt' => array( 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_finance', 'manage_options' ),
        );
        $users = WBSJ_ACC_Database::table( 'telegram_users' );
        $rows = $wpdb->get_results(
            "SELECT chat_id,wp_user_id FROM $users WHERE status='active' AND chat_id<>0 AND $preference=1"
        );
        $queued = 0;
        foreach ( $rows as $row ) {
            $wp_user = get_user_by( 'id', absint( $row->wp_user_id ) );
            if ( ! $wp_user || ( ! user_can( $wp_user, 'manage_options' ) && ( ! user_can( $wp_user, 'wbsj_acc_access' ) || ! self::user_can_any( $wp_user, $capabilities[ $preference ] ) ) ) ) {
                continue;
            }
            if ( self::queue_message( $row->chat_id, $text, '', $preference ) ) {
                ++$queued;
            }
        }
        $queued += self::queue_to_groups( $preference, $text );
        return $queued;
    }

    public function process_outbox() {
        global $wpdb;
        if ( '' === self::token() ) {
            return;
        }
        $table = WBSJ_ACC_Database::table( 'telegram_outbox' );
        $stale_before = wp_date( 'Y-m-d H:i:s', time() - 10 * MINUTE_IN_SECONDS );
        $wpdb->query( $wpdb->prepare(
            "UPDATE $table SET status='retry',next_attempt_at=%s,sending_started_at=NULL,last_error=%s WHERE status='sending' AND (sending_started_at<%s OR (sending_started_at IS NULL AND created_at<%s)) AND attempts<5",
            current_time( 'mysql' ),
            'بازیابی خودکار پیام پس از توقف پردازش.',
            $stale_before,
            $stale_before
        ) );
        $wpdb->query( $wpdb->prepare(
            "UPDATE $table SET status='failed',sending_started_at=NULL,last_error=%s WHERE status='sending' AND (sending_started_at<%s OR (sending_started_at IS NULL AND created_at<%s)) AND attempts>=5",
            'حداکثر تلاش برای ارسال پیام به پایان رسید.',
            $stale_before,
            $stale_before
        ) );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE status IN ('pending','retry') AND (next_attempt_at IS NULL OR next_attempt_at<=%s) ORDER BY id ASC LIMIT 25",
            current_time( 'mysql' )
        ) );
        foreach ( $rows as $row ) {
            if ( ! self::outbox_destination_is_authorized( (int) $row->chat_id, (string) $row->topic ) ) {
                $wpdb->update( $table, array(
                    'status' => 'cancelled',
                    'last_error' => 'مقصد دیگر به‌عنوان کاربر فعال یا گروه مجاز ثبت نشده است.',
                    'next_attempt_at' => null,
                ), array( 'id' => (int) $row->id ) );
                continue;
            }
            $claimed = $wpdb->update(
                $table,
                array( 'status' => 'sending', 'attempts' => (int) $row->attempts + 1, 'sending_started_at' => current_time( 'mysql' ) ),
                array( 'id' => (int) $row->id, 'status' => $row->status )
            );
            if ( 1 !== $claimed ) {
                continue;
            }
            $message_args = array(
                'chat_id' => (int) $row->chat_id,
                'text' => (string) $row->message_text,
                'disable_web_page_preview' => true,
            );
            if ( in_array( $row->parse_mode, array( 'HTML', 'MarkdownV2' ), true ) ) {
                $message_args['parse_mode'] = $row->parse_mode;
            }
            $result = self::api_request( 'sendMessage', $message_args );
            if ( ! is_wp_error( $result ) ) {
                $wpdb->update( $table, array(
                    'status' => 'sent',
                    'sent_at' => current_time( 'mysql' ),
                    'sending_started_at' => null,
                    'last_error' => null,
                    'next_attempt_at' => null,
                ), array( 'id' => (int) $row->id ) );
                continue;
            }
            $attempts = (int) $row->attempts + 1;
            $terminal = $attempts >= 5;
            $delay = min( 6 * HOUR_IN_SECONDS, 60 * ( 2 ** min( 8, $attempts ) ) );
            $wpdb->update( $table, array(
                'status' => $terminal ? 'failed' : 'retry',
                'next_attempt_at' => $terminal ? null : wp_date( 'Y-m-d H:i:s', time() + $delay ),
                'last_error' => sanitize_textarea_field( $result->get_error_message() ),
                'sending_started_at' => null,
            ), array( 'id' => (int) $row->id ) );
        }
    }

    public function dispatch_daily_reports() {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_users' );
        $now = current_time( 'Y-m-d H:i:s' );
        $today = current_time( 'Y-m-d' );
        $clock = current_time( 'H:i' );
        $users = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE status='active' AND daily_report=1 AND report_time<=%s AND (last_daily_report_date IS NULL OR last_daily_report_date<%s)",
            $clock,
            $today
        ) );
        foreach ( $users as $linked ) {
            $wp_user = get_user_by( 'id', absint( $linked->wp_user_id ) );
            if ( ! $wp_user || ( ! user_can( $wp_user, 'manage_options' ) && ( ! user_can( $wp_user, 'wbsj_acc_access' ) || ! self::user_can_any( $wp_user, array( 'wbsj_acc_reports', 'wbsj_acc_view_finance' ) ) ) ) ) {
                continue;
            }
            $summary = WBSJ_ACC_Reports::overview( $today, $today );
            $message = implode( "\n", array(
                '🗓 گزارش خودکار روزانه WBSJ ACC',
                'تاریخ: ' . WBSJ_ACC_Reports::format_date( $today ),
                '',
                'فروش خالص: ' . self::format_money( $summary['net_sales'] ),
                'خرید خالص: ' . self::format_money( $summary['net_purchases'] ),
                'هزینه‌ها: ' . self::format_money( $summary['expenses'] ),
                'سود / زیان حسابداری: ' . self::format_money( $summary['net_profit'] ),
                'مانده صندوق و بانک: ' . self::format_money( $summary['cash'] ),
                'مطالبات: ' . self::format_money( $summary['receivables'] ),
                '',
                'این گزارش به‌صورت خودکار و بر اساس منطقه زمانی وردپرس ارسال شده است.',
            ) );
            if ( self::queue_message( $linked->chat_id, $message, '', 'daily_report' ) ) {
                $wpdb->update( $table, array( 'last_daily_report_date' => $today ), array( 'id' => (int) $linked->id ) );
                self::log_event( $linked->telegram_user_id, $linked->chat_id, 0, 'daily_report_queued', 'success', 'Daily management report queued.' );
            }
        }
        $group_settings = self::group_settings();
        if ( ! empty( $group_settings['daily_report'] ) && ! empty( $group_settings['chat_ids'] ) &&
            $group_settings['report_time'] <= $clock && ( empty( $group_settings['last_daily_report_date'] ) || $group_settings['last_daily_report_date'] < $today ) ) {
            $summary = WBSJ_ACC_Reports::overview( $today, $today );
            $message = implode( "\n", array(
                '🗓 گزارش خودکار روزانه WBSJ ACC — گروه مدیریتی',
                'تاریخ: ' . WBSJ_ACC_Reports::format_date( $today ),
                '',
                'فروش خالص: ' . self::format_money( $summary['net_sales'] ),
                'خرید خالص: ' . self::format_money( $summary['net_purchases'] ),
                'هزینه‌ها: ' . self::format_money( $summary['expenses'] ),
                'سود / زیان حسابداری: ' . self::format_money( $summary['net_profit'] ),
                'مانده صندوق و بانک: ' . self::format_money( $summary['cash'] ),
                'مطالبات: ' . self::format_money( $summary['receivables'] ),
            ) );
            $queued = self::queue_to_groups( 'daily_report', $message );
            if ( $queued > 0 ) {
                $group_settings['last_daily_report_date'] = $today;
                update_option( 'wbsj_acc_telegram_group_settings', $group_settings, false );
            }
        }
    }

    public function dispatch_operational_alerts() {
        global $wpdb;
        if ( '' === self::token() ) { return; }
        $settings = self::group_settings();
        $today = current_time( 'Y-m-d' );
        $clock = current_time( 'H:i' );
        if ( $clock < $settings['alerts_time'] ) { return; }

        $lock_key = 'wbsj_acc_telegram_alerts_lock';
        $lock_time = absint( get_option( $lock_key, 0 ) );
        if ( $lock_time && $lock_time > time() - 15 * MINUTE_IN_SECONDS ) { return; }
        if ( $lock_time ) { delete_option( $lock_key ); }
        if ( ! add_option( $lock_key, time(), '', false ) ) { return; }

        try {
            $products_table = WBSJ_ACC_Database::table( 'products' );
            $stock_table = WBSJ_ACC_Database::table( 'stock' );
            $wpdb->query(
                "UPDATE $products_table p
                 LEFT JOIN (SELECT product_id,SUM(quantity) AS total_quantity FROM $stock_table GROUP BY product_id) s
                    ON s.product_id=p.id
                 SET p.last_telegram_low_stock_date=NULL
                 WHERE p.last_telegram_low_stock_date IS NOT NULL
                   AND p.status='active' AND p.track_stock=1 AND p.unlimited_stock=0 AND p.is_service=0
                   AND p.min_stock>0 AND COALESCE(s.total_quantity,0)>p.min_stock"
            );

            $low_rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT p.id,p.name,p.sku,p.unit,p.min_stock,COALESCE(SUM(s.quantity),0) AS quantity
                 FROM $products_table p
                 LEFT JOIN $stock_table s ON s.product_id=p.id
                 WHERE p.status='active' AND p.track_stock=1 AND p.unlimited_stock=0 AND p.is_service=0 AND p.min_stock>0
                   AND (p.last_telegram_low_stock_date IS NULL OR p.last_telegram_low_stock_date<%s)
                 GROUP BY p.id
                 HAVING COALESCE(SUM(s.quantity),0)<=p.min_stock
                 ORDER BY (p.min_stock-COALESCE(SUM(s.quantity),0)) DESC,p.name ASC
                 LIMIT 20",
                $today
            ) );
            if ( $low_rows ) {
                $lines = array( '⚠️ هشدار خودکار کمبود موجودی', 'تاریخ: ' . WBSJ_ACC_Reports::format_date( $today ), '' );
                foreach ( $low_rows as $row ) {
                    $quantity = rtrim( rtrim( number_format( (float) $row->quantity, 3, '.', ',' ), '0' ), '.' );
                    $minimum = rtrim( rtrim( number_format( (float) $row->min_stock, 3, '.', ',' ), '0' ), '.' );
                    $lines[] = '• ' . $row->name . ( $row->sku ? ' [' . $row->sku . ']' : '' ) . ': ' . $quantity . ' ' . $row->unit . ' / حداقل ' . $minimum;
                }
                $queued = self::queue_for_preference( 'notify_low_stock', implode( "\n", $lines ) );
                if ( $queued > 0 ) {
                    foreach ( $low_rows as $row ) {
                        $wpdb->update( $products_table, array( 'last_telegram_low_stock_date' => $today ), array( 'id' => (int) $row->id ) );
                    }
                }
            }

            $checks_table = WBSJ_ACC_Database::table( 'checks' );
            $check_until = current_datetime()->modify( '+' . absint( $settings['check_days_ahead'] ) . ' days' )->format( 'Y-m-d' );
            $check_rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT id,check_no,direction,amount,due_date,status FROM $checks_table
                 WHERE status IN ('registered','deposited','transferred')
                   AND due_date<=%s
                   AND (last_telegram_reminder_date IS NULL OR last_telegram_reminder_date<%s)
                 ORDER BY due_date ASC,id ASC LIMIT 20",
                $check_until,
                $today
            ) );
            if ( $check_rows ) {
                $lines = array(
                    '🗓 هشدار سررسید چک‌ها',
                    'سررسید تا تاریخ: ' . WBSJ_ACC_Reports::format_date( $check_until ),
                    '',
                );
                foreach ( $check_rows as $check ) {
                    $direction = 'received' === $check->direction ? 'دریافتی' : 'پرداختی';
                    $due_label = $check->due_date < $today ? 'معوق' : ( $check->due_date === $today ? 'امروز' : 'نزدیک' );
                    $lines[] = '• چک ' . $direction . ' ' . $check->check_no . ' — ' . self::format_money( $check->amount ) . ' — ' . WBSJ_ACC_Reports::format_date( $check->due_date ) . ' (' . $due_label . ')';
                }
                $queued = self::queue_for_preference( 'notify_check_due', implode( "\n", $lines ) );
                if ( $queued > 0 ) {
                    foreach ( $check_rows as $check ) {
                        $wpdb->update( $checks_table, array( 'last_telegram_reminder_date' => $today ), array( 'id' => (int) $check->id ) );
                    }
                }
            }

            $overdue_days = absint( $settings['overdue_days'] );
            $overdue_before = current_datetime()->modify( '-' . $overdue_days . ' days' )->format( 'Y-m-d' );
            $invoices_table = WBSJ_ACC_Database::table( 'invoices' );
            $customers_table = WBSJ_ACC_Database::table( 'customers' );
            $remind_before = current_datetime()->modify( '-7 days' )->format( 'Y-m-d' );
            $debt_rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT i.id,i.invoice_no,i.invoice_date,i.due,c.name AS customer_name
                 FROM $invoices_table i
                 LEFT JOIN $customers_table c ON c.id=i.party_id
                 WHERE i.type='sale' AND i.status='issued' AND i.due>0 AND i.invoice_date<=%s
                   AND (i.last_telegram_reminder_date IS NULL OR i.last_telegram_reminder_date<=%s)
                 ORDER BY i.invoice_date ASC,i.id ASC LIMIT 20",
                $overdue_before,
                $remind_before
            ) );
            if ( $debt_rows ) {
                $lines = array(
                    '⏰ یادآوری مطالبات معوق',
                    'مبنای تشخیص: فاکتور فروش قطعی با مانده باز و سن حداقل ' . $overdue_days . ' روز از تاریخ فاکتور',
                    '',
                );
                foreach ( $debt_rows as $invoice ) {
                    $lines[] = '• ' . ( $invoice->customer_name ?: 'مشتری حذف‌شده' ) . ' — فاکتور ' . $invoice->invoice_no . ' — مانده ' . self::format_money( $invoice->due );
                }
                $queued = self::queue_for_preference( 'notify_overdue_debt', implode( "\n", $lines ) );
                if ( $queued > 0 ) {
                    foreach ( $debt_rows as $invoice ) {
                        $wpdb->update( $invoices_table, array( 'last_telegram_reminder_date' => $today ), array( 'id' => (int) $invoice->id ) );
                    }
                }
            }
        } finally {
            delete_option( $lock_key );
        }
    }

    public function send_invoice_link_to_telegram( $invoice_id ) {
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT invoice_no,type,total FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d',
            absint( $invoice_id )
        ) );
        if ( ! $invoice || 'sale' !== $invoice->type ) {
            return new WP_Error( 'telegram_invoice_not_found', 'فاکتور فروش معتبر پیدا نشد.' );
        }
        $linked = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . WBSJ_ACC_Database::table( 'telegram_users' ) . " WHERE status='active' AND notify_invoice=1" );
        if ( $linked < 1 ) {
            return new WP_Error( 'telegram_invoice_no_recipients', 'هیچ حساب تلگرامی فعال با اعلان فاکتور روشن وجود ندارد.' );
        }
        $url = self::invoice_print_url( absint( $invoice_id ), get_current_user_id() );
        self::queue_for_preference( 'notify_invoice', '🧾 فاکتور فروش ' . $invoice->invoice_no . " آماده است.\nمبلغ: " . self::format_money( $invoice->total ) . "\nچاپ / ذخیره PDF از لینک امن:\n" . $url );
        return true;
    }

    public function notify_invoice_issued( $invoice_id ) {
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT invoice_no,type,total FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d',
            absint( $invoice_id )
        ) );
        if ( ! $invoice ) { return; }
        $kind = 'sale' === $invoice->type ? 'فروش' : 'خرید';
        self::queue_for_preference( 'notify_invoice', '🧾 فاکتور ' . $kind . ' قطعی شد' . "\nشماره: " . $invoice->invoice_no . "\nمبلغ: " . self::format_money( $invoice->total ) );
    }

    public function notify_payment_created( $payment_id, $amount, $direction ) {
        $label = 'in' === $direction ? 'دریافت وجه' : 'پرداخت وجه';
        self::queue_for_preference( 'notify_payment', '💳 ' . $label . ' ثبت شد' . "\nشناسه عملیات: #" . absint( $payment_id ) . "\nمبلغ: " . self::format_money( $amount ) );
    }

    public function notify_expense_created( $expense_id, $title, $amount ) {
        self::queue_for_preference( 'notify_expense', '🧾 هزینه جدید ثبت شد' . "\nعنوان: " . sanitize_text_field( $title ) . "\nمبلغ: " . self::format_money( $amount ) . "\nشناسه: #" . absint( $expense_id ) );
    }

    public function notify_stock_adjusted( $document_id, $document_no, $reason ) {
        self::queue_for_preference( 'notify_stock', '📦 اصلاح موجودی ثبت شد' . "\nسند: " . sanitize_text_field( $document_no ) . "\nعلت: " . sanitize_text_field( $reason ) . "\nشناسه: #" . absint( $document_id ) );
    }

    public static function save_notification_preferences( $telegram_row_id, $data ) {
        global $wpdb;
        $row_id = absint( $telegram_row_id );
        $row = $wpdb->get_row( $wpdb->prepare(
            'SELECT id FROM ' . WBSJ_ACC_Database::table( 'telegram_users' ) . ' WHERE id=%d',
            $row_id
        ) );
        if ( ! $row ) { return false; }
        $time = sanitize_text_field( $data['report_time'] ?? '08:00' );
        if ( ! preg_match( '/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $time ) ) {
            $time = '08:00';
        }
        return false !== $wpdb->update( WBSJ_ACC_Database::table( 'telegram_users' ), array(
            'notify_invoice' => empty( $data['notify_invoice'] ) ? 0 : 1,
            'notify_payment' => empty( $data['notify_payment'] ) ? 0 : 1,
            'notify_expense' => empty( $data['notify_expense'] ) ? 0 : 1,
            'notify_stock' => empty( $data['notify_stock'] ) ? 0 : 1,
            'notify_low_stock' => empty( $data['notify_low_stock'] ) ? 0 : 1,
            'notify_check_due' => empty( $data['notify_check_due'] ) ? 0 : 1,
            'notify_overdue_debt' => empty( $data['notify_overdue_debt'] ) ? 0 : 1,
            'daily_report' => empty( $data['daily_report'] ) ? 0 : 1,
            'report_time' => $time,
        ), array( 'id' => $row_id ) );
    }

    public static function send_message( $chat_id, $text, $parse_mode = '' ) {
        $args = array( 'chat_id' => (int) $chat_id, 'text' => (string) $text, 'disable_web_page_preview' => true );
        if ( in_array( $parse_mode, array( 'HTML', 'MarkdownV2' ), true ) ) {
            $args['parse_mode'] = $parse_mode;
        }
        return self::api_request( 'sendMessage', $args );
    }

    public static function create_link_code( $wp_user_id, $created_by ) {
        global $wpdb;
        $wp_user_id = absint( $wp_user_id );
        $wp_user = get_user_by( 'id', $wp_user_id );
        if ( ! $wp_user ) {
            return new WP_Error( 'telegram_wp_user_missing', 'کاربر وردپرس انتخاب‌شده وجود ندارد.' );
        }
        if ( ! user_can( $wp_user, 'wbsj_acc_access' ) && ! user_can( $wp_user, 'manage_options' ) ) {
            return new WP_Error( 'telegram_wp_user_forbidden', 'کاربر انتخاب‌شده مجوز ورود به سامانه WBSJ ACC را ندارد.' );
        }
        try {
            $code = strtoupper( bin2hex( random_bytes( 5 ) ) );
        } catch ( Exception $exception ) {
            return new WP_Error( 'telegram_code_failed', 'تولید کد اتصال امن انجام نشد.' );
        }
        $table = WBSJ_ACC_Database::table( 'telegram_link_codes' );
        $inserted = $wpdb->insert( $table, array(
            'code_hash' => hash( 'sha256', $code ),
            'wp_user_id' => $wp_user_id,
            'created_by' => absint( $created_by ),
            'expires_at' => gmdate( 'Y-m-d H:i:s', time() + 10 * MINUTE_IN_SECONDS ),
            'created_at' => current_time( 'mysql' ),
        ) );
        if ( ! $inserted ) {
            return new WP_Error( 'telegram_code_store_failed', 'ذخیره کد اتصال انجام نشد.' );
        }
        return $code;
    }

    public static function revoke_user( $id ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_users' );
        $telegram_id = absint( $wpdb->get_var( $wpdb->prepare( "SELECT telegram_user_id FROM $table WHERE id=%d", absint( $id ) ) ) );
        if ( ! $telegram_id ) {
            return false;
        }
        $updated = $wpdb->update( $table, array( 'status' => 'revoked', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => absint( $id ) ) );
        if ( false !== $updated ) {
            self::clear_session( $telegram_id );
        }
        return $updated;
    }

    private static function log_event( $telegram_id, $chat_id, $update_id, $event, $status, $message ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'telegram_logs' );
        $wpdb->insert( $table, array(
            'telegram_user_id' => absint( $telegram_id ),
            'chat_id' => (int) $chat_id,
            'update_id' => absint( $update_id ),
            'event_key' => sanitize_key( $event ),
            'status' => sanitize_key( $status ),
            'message' => sanitize_textarea_field( $message ),
            'created_at' => current_time( 'mysql' ),
        ) );
    }
}
