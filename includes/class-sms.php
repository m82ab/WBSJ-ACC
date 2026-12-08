<?php

defined( 'ABSPATH' ) || exit;

/**
 * Secure SMS integration for WBSJ ACC using the official MeliPayamak REST/SOAP endpoints.
 * Credentials are encrypted at rest; provider calls are fixed HTTPS requests with TLS verification.
 */
final class WBSJ_ACC_SMS {
    const OPTION_KEY = 'wbsj_acc_sms_settings';
    const TEMPLATE_KEY = 'wbsj_acc_sms_templates';

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'register_menu' ), 99 );
        add_action( 'admin_post_wbsj_acc_sms_save_settings', array( __CLASS__, 'save_settings' ) );
        add_action( 'admin_post_wbsj_acc_sms_test_connection', array( __CLASS__, 'test_connection_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_test_send', array( __CLASS__, 'test_send_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_save_templates', array( __CLASS__, 'save_templates_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_create_campaign', array( __CLASS__, 'create_campaign_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_process_queue', array( __CLASS__, 'process_queue_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_send_invoice', array( __CLASS__, 'send_invoice_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_refresh_delivery', array( __CLASS__, 'refresh_delivery_action' ) );
        add_action( 'admin_post_wbsj_acc_sms_revoke_invoice_link', array( __CLASS__, 'revoke_invoice_link_action' ) );
        add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) );
        add_action( 'wbsj_acc_sms_process_queue', array( __CLASS__, 'process_queue' ) );
        add_action( 'init', array( __CLASS__, 'register_rewrite_rule' ), 1 );
        add_action( 'init', array( __CLASS__, 'maybe_flush_rewrite_rules' ), 99 );
        add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
        add_action( 'template_redirect', array( __CLASS__, 'public_invoice_route' ), 0 );

        if ( ! wp_next_scheduled( 'wbsj_acc_sms_process_queue' ) ) {
            wp_schedule_event( time() + 90, 'wbsj_acc_sms_five_minutes', 'wbsj_acc_sms_process_queue' );
        }
    }

    public static function activate() {
        self::register_rewrite_rule();
        flush_rewrite_rules();
        update_option( 'wbsj_acc_sms_rewrite_version', WBSJ_ACC_VERSION, false );
    }

    public static function maybe_flush_rewrite_rules() {
        if ( get_option( 'wbsj_acc_sms_rewrite_version' ) !== WBSJ_ACC_VERSION ) {
            flush_rewrite_rules( false );
            update_option( 'wbsj_acc_sms_rewrite_version', WBSJ_ACC_VERSION, false );
        }
    }

    public static function deactivate() {
        $timestamp = wp_next_scheduled( 'wbsj_acc_sms_process_queue' );
        while ( $timestamp ) {
            wp_unschedule_event( $timestamp, 'wbsj_acc_sms_process_queue' );
            $timestamp = wp_next_scheduled( 'wbsj_acc_sms_process_queue' );
        }
        flush_rewrite_rules();
    }

    public static function cron_schedules( $schedules ) {
        $schedules['wbsj_acc_sms_five_minutes'] = array(
            'interval' => 5 * MINUTE_IN_SECONDS,
            'display' => 'WBSJ ACC SMS queue every five minutes',
        );
        return $schedules;
    }

    public static function register_rewrite_rule() {
        add_rewrite_rule( '^i/([A-Za-z0-9_-]{32})/?$', 'index.php?wbsj_acc_sms_share=$matches[1]', 'top' );
    }

    public static function query_vars( $vars ) {
        $vars[] = 'wbsj_acc_sms_share';
        return $vars;
    }

    public static function register_menu() {
        add_submenu_page(
            'wbsj-acc',
            'مدیریت پیامک',
            'پیامک',
            'wbsj_acc_settings',
            'wbsj-acc-sms',
            array( __CLASS__, 'render_page' )
        );
    }

    private static function require_access() {
        if ( ! current_user_can( 'wbsj_acc_settings' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'شما اجازه مدیریت پیامک را ندارید.', 'wbsj-acc' ), 403 );
        }
    }

    private static function redirect( $tab, $message, $type = 'success' ) {
        $url = add_query_arg(
            array(
                'page' => 'wbsj-acc-sms',
                'tab' => sanitize_key( $tab ),
                'wbsj_notice' => rawurlencode( (string) $message ),
                'wbsj_type' => sanitize_key( $type ),
            ),
            admin_url( 'admin.php' )
        );
        wp_safe_redirect( $url );
        exit;
    }

    private static function now() {
        return current_time( 'mysql' );
    }

    private static function posted_text( $key, $default = '' ) {
        if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
            return (string) $default;
        }
        return (string) wp_unslash( $_POST[ $key ] );
    }

    private static function crypto_key() {
        return hash( 'sha256', wp_salt( 'auth' ) . '|wbsj-acc-melipayamak-v1', true );
    }

    private static function encrypt_secret( $plain ) {
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'random_bytes' ) ) {
            return new WP_Error( 'sms_crypto_unavailable', 'رمزنگاری امن روی سرور در دسترس نیست؛ کلید API ذخیره نشد.' );
        }
        try {
            $iv = random_bytes( 12 );
            $tag = '';
            $cipher = openssl_encrypt( (string) $plain, 'aes-256-gcm', self::crypto_key(), OPENSSL_RAW_DATA, $iv, $tag, 'wbsj-acc-sms-v1', 16 );
            if ( false === $cipher ) {
                return new WP_Error( 'sms_encrypt_failed', 'رمزگذاری کلید API انجام نشد.' );
            }
            return base64_encode( $iv . $tag . $cipher );
        } catch ( Exception $exception ) {
            return new WP_Error( 'sms_encrypt_failed', 'ساخت داده رمزنگاری‌شده انجام نشد.' );
        }
    }

    private static function decrypt_secret( $encoded ) {
        if ( ! function_exists( 'openssl_decrypt' ) || ! is_string( $encoded ) || '' === $encoded ) {
            return '';
        }
        $raw = base64_decode( $encoded, true );
        if ( false === $raw || strlen( $raw ) < 29 ) {
            return '';
        }
        $plain = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', self::crypto_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ), 'wbsj-acc-sms-v1' );
        return false === $plain ? '' : $plain;
    }

    public static function settings() {
        $settings = get_option( self::OPTION_KEY, array() );
        return is_array( $settings ) ? $settings : array();
    }

    private static function api_key() {
        $settings = self::settings();
        return self::decrypt_secret( $settings['api_key_cipher'] ?? '' );
    }

    public static function is_configured() {
        $settings = self::settings();
        return ! empty( $settings['enabled'] ) && ! empty( $settings['username'] ) &&
            ! empty( $settings['sender'] ) && '' !== self::api_key();
    }

    private static function default_templates() {
        return array(
            'marketing' => "سلام {customer_name}، پیشنهادهای ویژه {business_name}. برای اطلاعات بیشتر تماس بگیرید. لغو11",
            'payment_reminder' => "{customer_name} گرامی، مانده حساب: {amount}. جهت تسویه تماس بگیرید.",
            'check_due' => "{customer_name} گرامی، یادآوری سررسید مبلغ {amount} در تاریخ {due_date}.",
            'invoice_link' => "{customer_name} عزیز، فاکتور {invoice_no}: {invoice_link}",
            'payment_received' => "{customer_name} عزیز، دریافت {amount} ثبت شد. سپاسگزاریم.",
        );
    }

    public static function templates() {
        $saved = get_option( self::TEMPLATE_KEY, array() );
        if ( ! is_array( $saved ) ) {
            $saved = array();
        }
        return wp_parse_args( $saved, self::default_templates() );
    }

    public static function save_settings() {
        self::require_access();
        check_admin_referer( 'wbsj_acc_sms_save_settings' );
        $settings = self::settings();
        $old_username = (string) ( $settings['username'] ?? '' );
        $old_sender = (string) ( $settings['sender'] ?? '' );
        $username = sanitize_text_field( self::posted_text( 'username' ) );
        $sender = sanitize_text_field( self::posted_text( 'sender' ) );
        $domain = strtolower( sanitize_text_field( self::posted_text( 'domain_name' ) ) );
        if ( '' !== $domain && ! preg_match( '/^(?=.{1,190}$)[A-Za-z0-9](?:[A-Za-z0-9.-]*[A-Za-z0-9])?$/', $domain ) ) {
            self::redirect( 'settings', 'دامنه ارسال لینک معتبر نیست. فقط نام دامنه بدون https و مسیر وارد کنید.', 'error' );
        }
        $settings['username'] = $username;
        $settings['sender'] = $sender;
        $settings['domain_name'] = $domain;
        $settings['enabled'] = empty( $_POST['enabled'] ) ? 0 : 1;
        $settings['share_expiry_days'] = min( 30, max( 1, absint( self::posted_text( 'share_expiry_days', 7 ) ) ) );

        $new_key = trim( self::posted_text( 'api_key' ) );
        if ( '' !== $new_key ) {
            if ( strlen( $new_key ) > 500 ) {
                self::redirect( 'settings', 'طول API Key غیرمجاز است.', 'error' );
            }
            $encrypted = self::encrypt_secret( $new_key );
            if ( is_wp_error( $encrypted ) ) {
                self::redirect( 'settings', $encrypted->get_error_message(), 'error' );
            }
            $settings['api_key_cipher'] = $encrypted;
            $settings['last_test_ok'] = 0;
        }
        if ( $old_username !== $username || $old_sender !== $sender ) {
            $settings['last_test_ok'] = 0;
        }
        if ( empty( $settings['api_key_cipher'] ) && ! empty( $settings['enabled'] ) ) {
            self::redirect( 'settings', 'برای فعال‌سازی، API Key ملی پیامک را وارد کنید.', 'error' );
        }
        update_option( self::OPTION_KEY, $settings, false );
        WBSJ_ACC_Services::log( 'sms_settings_updated', 'sms_settings', 0, 'تنظیمات اتصال ملی پیامک به‌روزرسانی شد.' );
        if ( ! empty( $settings['enabled'] ) ) {
            self::redirect( 'settings', 'تنظیمات ذخیره شد. اکنون اتصال را آزمایش کنید.' );
        }
        self::redirect( 'settings', 'تنظیمات پیامک ذخیره شد؛ ارسال پیامک غیرفعال است.' );
    }

    private static function post_provider( $endpoint, $payload, $json = false ) {
        $args = array(
            'method' => 'POST',
            'timeout' => 20,
            'redirection' => 0,
            'sslverify' => true,
            'headers' => array(
                'Accept' => 'application/json, text/plain, text/xml',
            ),
        );
        if ( $json ) {
            $args['headers']['Content-Type'] = 'application/json; charset=utf-8';
            $args['body'] = wp_json_encode( $payload );
        } else {
            $args['headers']['Content-Type'] = 'application/x-www-form-urlencoded; charset=utf-8';
            $args['body'] = $payload;
        }
        $response = wp_remote_post( $endpoint, $args );
        if ( is_wp_error( $response ) ) {
            return new WP_Error( 'sms_transport_error', 'ارتباط امن با ملی پیامک برقرار نشد: ' . $response->get_error_message() );
        }
        $status = (int) wp_remote_retrieve_response_code( $response );
        $body = trim( (string) wp_remote_retrieve_body( $response ) );
        if ( $status < 200 || $status >= 300 || '' === $body ) {
            return new WP_Error( 'sms_http_error', 'پاسخ سرویس ملی پیامک معتبر نیست. کد HTTP: ' . $status );
        }
        return $body;
    }

    private static function parse_provider_value( $body ) {
        $body = trim( (string) $body );
        $decoded = json_decode( $body, true );
        if ( is_array( $decoded ) ) {
            foreach ( array( 'Value', 'value', 'ReturnValue', 'returnValue', 'RecId', 'recId' ) as $key ) {
                if ( isset( $decoded[ $key ] ) && is_scalar( $decoded[ $key ] ) ) {
                    return trim( (string) $decoded[ $key ] );
                }
            }
            if ( isset( $decoded['RetStatus'] ) && 1 !== (int) $decoded['RetStatus'] ) {
                return (string) $decoded['RetStatus'];
            }
        }
        if ( preg_match( '/<[^>]*(?:Result|Value)[^>]*>\s*([^<]+)\s*<\//i', $body, $matches ) ) {
            return trim( html_entity_decode( $matches[1], ENT_QUOTES, 'UTF-8' ) );
        }
        return trim( $body, " \t\n\r\0\x0B\"'" );
    }

    private static function provider_error_text( $code ) {
        $code = trim( (string) $code );
        if ( preg_match( '/^(108|109|110)-$/', $code, $matches ) ) {
            $code = '-' . $matches[1];
        }
        $map = array(
            '0' => 'نام کاربری یا API Key صحیح نیست.',
            '2' => 'اعتبار پنل پیامکی کافی نیست.',
            '3' => 'محدودیت ارسال روزانه پنل فعال شده است.',
            '4' => 'محدودیت حجم ارسال پنل فعال شده است.',
            '5' => 'شماره فرستنده معتبر نیست.',
            '6' => 'سامانه ملی پیامک در حال به‌روزرسانی است.',
            '7' => 'متن پیامک شامل واژه فیلترشده است.',
            '9' => 'ارسال از این خط عمومی از طریق وب‌سرویس مجاز نیست.',
            '10' => 'حساب ملی پیامک فعال نیست.',
            '11' => 'پیامک ارسال نشده است.',
            '12' => 'مدارک پنل کامل نیست.',
            '14' => 'سرویس ملی پیامک ارسال این پیام را به دلیل وجود لینک مسدود کرده است؛ دامنه مجاز را در پنل فعال کنید و از روش ارسال با دامنه استفاده کنید.',
            '15' => 'برای ارسال گروهی باید عبارت لغو11 در متن تبلیغاتی درج شود.',
            '16' => 'شماره گیرنده پیدا نشد.',
            '17' => 'متن پیامک خالی است.',
            '18' => 'شماره گیرنده معتبر نیست.',
            '35' => 'شماره گیرنده در فهرست سیاه مخابرات قرار دارد.',
            '-110' => 'استفاده از API Key به‌جای رمز عبور الزامی است.',
            '-109' => 'IP سرور باید در پنل ملی پیامک مجاز شود.',
            '-108' => 'IP به دلیل تلاش ناموفق موقتاً مسدود شده است.',
        );
        return isset( $map[ (string) $code ] ) ? $map[ (string) $code ] : 'خطای نامشخص از سرویس ملی پیامک (کد: ' . sanitize_text_field( (string) $code ) . ').';
    }

    public static function test_connection() {
        $settings = self::settings();
        $key = self::api_key();
        if ( empty( $settings['username'] ) || '' === $key ) {
            return new WP_Error( 'sms_missing_credentials', 'نام کاربری و API Key را ابتدا ذخیره کنید.' );
        }
        $body = self::post_provider(
            'https://rest.payamak-panel.com/api/SendSMS/GetCredit',
            array(
                'username' => (string) $settings['username'],
                'password' => $key,
            )
        );
        if ( is_wp_error( $body ) ) {
            return $body;
        }
        $value = self::parse_provider_value( $body );
        $decoded = json_decode( $body, true );
        if ( is_array( $decoded ) && isset( $decoded['RetStatus'] ) ) {
            if ( 1 !== (int) $decoded['RetStatus'] ) {
                return new WP_Error( 'sms_auth_failed', self::provider_error_text( $decoded['Value'] ?? $decoded['RetStatus'] ) );
            }
            $credit = isset( $decoded['Value'] ) && is_numeric( $decoded['Value'] )
                ? (string) $decoded['Value']
                : 'اتصال موفق';
            return array( 'credit' => $credit, 'raw' => $body );
        }
        if ( '' === $value || 'NULL' === strtoupper( $value ) || ( is_numeric( $value ) && (float) $value < 0 ) ) {
            return new WP_Error( 'sms_auth_failed', self::provider_error_text( $value ) );
        }
        return array( 'credit' => $value, 'raw' => $body );
    }

    public static function test_connection_action() {
        self::require_access();
        check_admin_referer( 'wbsj_acc_sms_test_connection' );
        $result = self::test_connection();
        $settings = self::settings();
        $settings['last_test_at'] = self::now();
        $settings['last_test_ok'] = is_wp_error( $result ) ? 0 : 1;
        $settings['last_test_message'] = is_wp_error( $result ) ? $result->get_error_message() : 'اتصال موفق؛ اعتبار پنل: ' . sanitize_text_field( $result['credit'] );
        if ( ! is_wp_error( $result ) ) {
            $settings['last_credit'] = sanitize_text_field( $result['credit'] );
        }
        update_option( self::OPTION_KEY, $settings, false );
        WBSJ_ACC_Services::log( 'sms_connection_tested', 'sms_settings', 0, is_wp_error( $result ) ? 'آزمایش اتصال ناموفق بود.' : 'آزمایش اتصال موفق بود.' );
        self::redirect( 'settings', $settings['last_test_message'], is_wp_error( $result ) ? 'error' : 'success' );
    }

    public static function test_send_action() {
        self::require_access();
        check_admin_referer( 'wbsj_acc_sms_test_send' );
        $phone = self::normalize_phone( self::posted_text( 'test_phone' ) );
        if ( ! $phone ) {
            self::redirect( 'settings', 'شماره موبایل آزمایشی معتبر نیست.', 'error' );
        }
        $message = 'پیامک آزمایشی WBSJ ACC؛ اتصال ملی پیامک با موفقیت آزمایش شد.';
        $result = self::send_provider( $phone, $message, false );
        if ( is_wp_error( $result ) ) {
            self::redirect( 'settings', $result->get_error_message(), 'error' );
        }
        $test_log_id = self::insert_log( 0, 0, 0, $phone, $message, 'test', 'sent', $result['rec_id'], $result['code'], $result['message'] );
        WBSJ_ACC_Services::log( 'sms_test_sent', 'sms_log', absint( $test_log_id ), 'پیامک آزمایشی ارسال شد؛ شماره مقصد به‌صورت کامل در گزارش فعالیت ثبت نمی‌شود.' );
        self::redirect( 'settings', 'درخواست ارسال آزمایشی پذیرفته شد. شناسه ارسال: ' . $result['rec_id'] . '؛ هزینه پیامک طبق تعرفه پنل محاسبه می‌شود.' );
    }

    private static function send_provider( $phone, $message, $with_domain = false ) {
        if ( ! self::is_configured() ) {
            return new WP_Error( 'sms_not_configured', 'اتصال ملی پیامک فعال و کامل نیست.' );
        }
        $settings = self::settings();
        $username = (string) $settings['username'];
        $key = self::api_key();
        $sender = (string) $settings['sender'];
        $domain_mode = false;

        if ( $with_domain && ! empty( $settings['domain_name'] ) ) {
            $domain_mode = true;
            $domain = (string) $settings['domain_name'];
            $xml = '<?xml version="1.0" encoding="utf-8"?>' .
                '<soap:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">' .
                '<soap:Body><SendWithDomain xmlns="http://tempuri.org/">' .
                '<username>' . self::xml_escape( $username ) . '</username>' .
                '<password>' . self::xml_escape( $key ) . '</password>' .
                '<to>' . self::xml_escape( $phone ) . '</to>' .
                '<from>' . self::xml_escape( $sender ) . '</from>' .
                '<text>' . self::xml_escape( $message ) . '</text>' .
                '<isflash>false</isflash>' .
                '<domainName>' . self::xml_escape( $domain ) . '</domainName>' .
                '</SendWithDomain></soap:Body></soap:Envelope>';
            $response = wp_remote_post( 'https://api.payamak-panel.com/post/Send.asmx', array(
                'method' => 'POST',
                'timeout' => 25,
                'redirection' => 0,
                'sslverify' => true,
                'headers' => array(
                    'Content-Type' => 'text/xml; charset=utf-8',
                    'SOAPAction' => '"http://tempuri.org/SendWithDomain"',
                ),
                'body' => $xml,
            ) );
            if ( is_wp_error( $response ) ) {
                return new WP_Error( 'sms_domain_transport', 'ارتباط امن سرویس ارسال با دامنه برقرار نشد: ' . $response->get_error_message() );
            }
            $http_code = (int) wp_remote_retrieve_response_code( $response );
            $raw = (string) wp_remote_retrieve_body( $response );
            if ( $http_code < 200 || $http_code >= 300 || '' === trim( $raw ) ) {
                return new WP_Error( 'sms_domain_http', 'پاسخ سرویس ارسال با دامنه معتبر نیست. کد HTTP: ' . $http_code );
            }
            if ( preg_match( '/<faultstring[^>]*>(.*?)<\/faultstring>/is', $raw, $fault ) ) {
                return new WP_Error( 'sms_domain_fault', 'خطای سرویس ارسال با دامنه: ' . sanitize_text_field( html_entity_decode( $fault[1], ENT_QUOTES, 'UTF-8' ) ) );
            }
            $value = self::parse_provider_value( $raw );
        } else {
            $raw = self::post_provider(
                'https://rest.payamak-panel.com/api/SendSMS/SendSMS',
                array(
                    'username' => $username,
                    'password' => $key,
                    'to' => $phone,
                    'from' => $sender,
                    'text' => $message,
                    'isflash' => 'false',
                )
            );
            if ( is_wp_error( $raw ) ) {
                return $raw;
            }
            $value = self::parse_provider_value( $raw );
        }

        if ( $domain_mode ) {
            // SendWithDomain documents 1 as success (not a delivery record ID).
            if ( '1' !== (string) $value ) {
                return new WP_Error( 'sms_provider_rejected', self::provider_error_text( $value ) );
            }
            return array(
                'rec_id' => '',
                'code' => 'accepted-domain',
                'message' => 'درخواست ارسال با دامنه توسط ملی پیامک پذیرفته شد؛ این متد شناسه دلیوری مستقل برنمی‌گرداند.',
            );
        }
        if ( '' === $value || ! is_numeric( $value ) || (float) $value <= 0 ) {
            return new WP_Error( 'sms_provider_rejected', self::provider_error_text( $value ) );
        }
        return array(
            'rec_id' => sanitize_text_field( $value ),
            'code' => 'accepted',
            'message' => 'درخواست ارسال توسط ملی پیامک پذیرفته شد.',
        );
    }

    private static function xml_escape( $value ) {
        return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8' );
    }

    private static function text_length( $value ) {
        $value = (string) $value;
        if ( function_exists( 'mb_strlen' ) ) {
            return mb_strlen( $value, 'UTF-8' );
        }
        if ( preg_match_all( '/./us', $value, $matches ) ) {
            return count( $matches[0] );
        }
        return strlen( $value );
    }

    private static function normalize_digits( $value ) {
        return strtr( (string) $value, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ) );
    }

    private static function normalize_phone( $phone ) {
        $phone = preg_replace( '/\D+/', '', self::normalize_digits( $phone ) );
        if ( 14 === strlen( $phone ) && 0 === strpos( $phone, '0098' ) ) {
            $phone = '0' . substr( $phone, 4 );
        } elseif ( 12 === strlen( $phone ) && 0 === strpos( $phone, '98' ) ) {
            $phone = '0' . substr( $phone, 2 );
        } elseif ( 10 === strlen( $phone ) && 0 === strpos( $phone, '9' ) ) {
            $phone = '0' . $phone;
        }
        return preg_match( '/^09[0-9]{9}$/', $phone ) ? $phone : '';
    }

    private static function insert_log( $campaign_id, $customer_id, $invoice_id, $phone, $message, $type, $status, $rec_id = '', $code = '', $response = '' ) {
        global $wpdb;
        $ok = $wpdb->insert( WBSJ_ACC_Database::table( 'sms_logs' ), array(
            'campaign_id' => absint( $campaign_id ),
            'customer_id' => absint( $customer_id ),
            'invoice_id' => absint( $invoice_id ),
            'recipient_phone' => self::normalize_phone( $phone ),
            'message_text' => (string) $message,
            'message_type' => sanitize_key( $type ),
            'provider' => 'melipayamak',
            'provider_rec_id' => sanitize_text_field( (string) $rec_id ),
            'status' => sanitize_key( $status ),
            'delivery_status' => '',
            'response_code' => sanitize_text_field( (string) $code ),
            'response_message' => sanitize_textarea_field( (string) $response ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
            'sent_at' => 'sent' === $status ? self::now() : null,
            'updated_at' => self::now(),
        ) );
        return $ok ? (int) $wpdb->insert_id : 0;
    }

    private static function process_log( $log_id, $with_domain = false, $message_override = null ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'sms_logs' );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id=%d AND status='pending'", absint( $log_id ) ) );
        if ( ! $row ) {
            return new WP_Error( 'sms_log_not_pending', 'پیامک در صف انتظار نیست یا قبلاً پردازش شده است.' );
        }
        $claimed = $wpdb->update(
            $table,
            array( 'status' => 'sending', 'updated_at' => self::now() ),
            array( 'id' => absint( $log_id ), 'status' => 'pending' )
        );
        if ( 1 !== (int) $claimed ) {
            return new WP_Error( 'sms_log_claimed', 'این پیامک توسط پردازش دیگری در حال ارسال است.' );
        }
        $message_to_send = is_string( $message_override ) ? $message_override : (string) $row->message_text;
        $result = self::send_provider( $row->recipient_phone, $message_to_send, $with_domain );
        if ( is_wp_error( $result ) ) {
            $ambiguous_codes = array( 'sms_transport_error', 'sms_http_error', 'sms_domain_transport', 'sms_domain_http' );
            $failure_status = in_array( $result->get_error_code(), $ambiguous_codes, true ) ? 'unknown' : 'failed';
            $wpdb->update( $table, array(
                'status' => $failure_status,
                'response_code' => $result->get_error_code(),
                'response_message' => $result->get_error_message(),
                'updated_at' => self::now(),
            ), array( 'id' => absint( $log_id ) ) );
            self::update_campaign_counts( absint( $row->campaign_id ) );
            return $result;
        }
        $wpdb->update( $table, array(
            'status' => 'sent',
            'provider_rec_id' => $result['rec_id'],
            'response_code' => $result['code'],
            'response_message' => $result['message'],
            'sent_at' => self::now(),
            'updated_at' => self::now(),
        ), array( 'id' => absint( $log_id ) ) );
        self::update_campaign_counts( absint( $row->campaign_id ) );
        return $result;
    }

    private static function update_campaign_counts( $campaign_id ) {
        global $wpdb;
        if ( ! $campaign_id ) {
            return;
        }
        $logs = WBSJ_ACC_Database::table( 'sms_logs' );
        $campaigns = WBSJ_ACC_Database::table( 'sms_campaigns' );
        $counts = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status='sent' THEN 1 ELSE 0 END) AS sent_count,
                SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS failed_count,
                SUM(CASE WHEN status='unknown' THEN 1 ELSE 0 END) AS unknown_count,
                SUM(CASE WHEN status IN ('pending','sending') THEN 1 ELSE 0 END) AS pending_count
             FROM $logs WHERE campaign_id=%d",
            $campaign_id
        ) );
        if ( ! $counts ) {
            return;
        }
        $status = ( (int) $counts->pending_count > 0 ) ? 'processing' : ( (int) $counts->unknown_count > 0 ? 'needs_review' : 'completed' );
        $wpdb->update( $campaigns, array(
            'status' => $status,
            'total_recipients' => absint( $counts->total ),
            'sent_count' => absint( $counts->sent_count ),
            'failed_count' => absint( $counts->failed_count ),
            'completed_at' => 'completed' === $status ? self::now() : null,
            'updated_at' => self::now(),
        ), array( 'id' => $campaign_id ) );
    }

    public static function process_queue( $limit = 10 ) {
        if ( ! self::is_configured() || ! WBSJ_ACC_Database::transactional_storage_ready() ) {
            return 0;
        }
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'sms_logs' );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT id,message_type FROM $table WHERE status='pending' AND message_type<>'invoice' ORDER BY id ASC LIMIT %d",
            min( 25, max( 1, absint( $limit ) ) )
        ) );
        $processed = 0;
        foreach ( (array) $rows as $row ) {
            $result = self::process_log( (int) $row->id, 'invoice' === $row->message_type );
            if ( ! is_wp_error( $result ) ) {
                ++$processed;
            }
        }
        if ( ! empty( $rows ) ) {
            WBSJ_ACC_Services::log( 'sms_queue_batch_processed', 'sms_queue', 0, 'تعداد بررسی‌شده: ' . count( $rows ) . '؛ پردازش موفق: ' . $processed . '؛ نیازمند بررسی: ' . ( count( $rows ) - $processed ) );
        }
        return $processed;
    }

    public static function process_queue_action() {
        self::require_access();
        check_admin_referer( 'wbsj_acc_sms_process_queue' );
        $count = self::process_queue( 10 );
        self::redirect( 'campaigns', 'پردازش صف انجام شد. پیامک‌های پذیرفته‌شده در این نوبت: ' . absint( $count ) . ' مورد.' );
    }

    private static function replace_tokens( $message, $context ) {
        $settings = get_option( 'wbsj_acc_settings', array() );
        $map = array(
            '{customer_name}' => (string) ( $context['customer_name'] ?? '' ),
            '{invoice_no}' => (string) ( $context['invoice_no'] ?? '' ),
            '{amount}' => isset( $context['amount'] ) ? WBSJ_ACC_Currency::format( absint( $context['amount'] ), true ) : '',
            '{due_date}' => (string) ( $context['due_date'] ?? '' ),
            '{invoice_link}' => (string) ( $context['invoice_link'] ?? '' ),
            '{business_name}' => sanitize_text_field( $settings['business_name'] ?? get_bloginfo( 'name' ) ),
        );
        return trim( strtr( (string) $message, $map ) );
    }

    public static function save_templates_action() {
        self::require_access();
        check_admin_referer( 'wbsj_acc_sms_save_templates' );
        $posted = isset( $_POST['templates'] ) && is_array( $_POST['templates'] ) ? wp_unslash( $_POST['templates'] ) : array();
        $allowed = array_keys( self::default_templates() );
        $saved = self::templates();
        foreach ( $allowed as $key ) {
            if ( isset( $posted[ $key ] ) && is_scalar( $posted[ $key ] ) ) {
                $text = sanitize_textarea_field( $posted[ $key ] );
                if ( self::text_length( $text ) > 1500 ) {
                    self::redirect( 'templates', 'طول هر متن پیامک حداکثر ۱۵۰۰ نویسه است.', 'error' );
                }
                $saved[ $key ] = $text;
            }
        }
        update_option( self::TEMPLATE_KEY, $saved, false );
        WBSJ_ACC_Services::log( 'sms_templates_updated', 'sms_templates', 0, 'قالب‌های آماده پیامک به‌روزرسانی شدند.' );
        self::redirect( 'templates', 'پیام‌های آماده با موفقیت ذخیره شدند.' );
    }

    private static function debtor_rows() {
        global $wpdb;
        $invoices = WBSJ_ACC_Database::table( 'invoices' );
        $customers = WBSJ_ACC_Database::table( 'customers' );
        return $wpdb->get_results(
            "SELECT c.id,c.name,c.phone,SUM(i.due) AS due_amount,MIN(i.invoice_date) AS oldest_invoice
             FROM $invoices i INNER JOIN $customers c ON c.id=i.party_id
             WHERE i.type='sale' AND i.status='issued' AND i.due>0 AND c.status='active' AND c.sms_opt_out=0 AND c.phone<>''
             GROUP BY c.id,c.name,c.phone ORDER BY due_amount DESC LIMIT 300"
        );
    }

    private static function check_due_rows() {
        global $wpdb;
        $checks = WBSJ_ACC_Database::table( 'checks' );
        $customers = WBSJ_ACC_Database::table( 'customers' );
        return $wpdb->get_results(
            "SELECT c.id,c.name,c.phone,SUM(ch.amount) AS due_amount,MIN(ch.due_date) AS next_due
             FROM $checks ch INNER JOIN $customers c ON c.id=ch.party_id
             WHERE ch.party_type='customer' AND ch.direction='received'
               AND ch.status IN ('registered','deposited')
               AND ch.due_date<=DATE_ADD(CURDATE(), INTERVAL 14 DAY)
               AND c.status='active' AND c.sms_opt_out=0 AND c.phone<>''
             GROUP BY c.id,c.name,c.phone ORDER BY next_due ASC LIMIT 300"
        );
    }

    public static function create_campaign_action() {
        self::require_access();
        check_admin_referer( 'wbsj_acc_sms_create_campaign' );
        if ( ! self::is_configured() ) {
            self::redirect( 'settings', 'ابتدا اتصال ملی پیامک را فعال و آزمایش کنید.', 'error' );
        }
        if ( ! WBSJ_ACC_Database::transactional_storage_ready() ) {
            self::redirect( 'campaigns', 'ذخیره‌سازی تراکنشی دیتابیس آماده نیست؛ ارسال گروهی متوقف شد.', 'error' );
        }
        $type = sanitize_key( self::posted_text( 'campaign_type', 'marketing' ) );
        if ( ! in_array( $type, array( 'marketing', 'reminder', 'check_reminder' ), true ) ) {
            self::redirect( 'campaigns', 'نوع کمپین معتبر نیست.', 'error' );
        }
        $template_key = sanitize_key( self::posted_text( 'template_key', ( 'marketing' === $type ? 'marketing' : ( 'check_reminder' === $type ? 'check_due' : 'payment_reminder' ) ) ) );
        $templates = self::templates();
        $required_template = ( 'marketing' === $type ) ? 'marketing' : ( 'check_reminder' === $type ? 'check_due' : 'payment_reminder' );
        if ( ! isset( $templates[ $template_key ] ) || $required_template !== $template_key ) {
            self::redirect( 'campaigns', 'قالب انتخاب‌شده برای این نوع ارسال معتبر نیست.', 'error' );
        }
        $message = sanitize_textarea_field( self::posted_text( 'message_text', $templates[ $template_key ] ) );
        if ( '' === trim( $message ) || self::text_length( $message ) > 1500 ) {
            self::redirect( 'campaigns', 'متن پیامک خالی یا بیش از حد طولانی است.', 'error' );
        }
        $raw_ids = isset( $_POST['customer_ids'] ) && is_array( $_POST['customer_ids'] ) ? array_filter( $_POST['customer_ids'], 'is_scalar' ) : array();
        $ids = array_values( array_unique( array_filter( array_map( 'absint', $raw_ids ) ) ) );
        if ( empty( $ids ) || count( $ids ) > 1000 ) {
            self::redirect( 'campaigns', 'حداقل یک مشتری و حداکثر ۱۰۰۰ مشتری در هر کمپین انتخاب کنید.', 'error' );
        }
        global $wpdb;
        $customers_table = WBSJ_ACC_Database::table( 'customers' );
        $invoices_table = WBSJ_ACC_Database::table( 'invoices' );
        $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
        $consent_clause = ( 'marketing' === $type ) ? ' AND sms_marketing_consent=1' : '';
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT id,name,phone,sms_marketing_consent,sms_opt_out FROM $customers_table
             WHERE id IN ($placeholders) AND status='active' AND sms_opt_out=0 $consent_clause",
            $ids
        ) );
        $valid = array();
        foreach ( (array) $rows as $customer ) {
            $phone = self::normalize_phone( $customer->phone );
            if ( ! $phone ) {
                continue;
            }
            $amount = 0;
            $due_date = '';
            if ( 'reminder' === $type ) {
                $amount = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COALESCE(SUM(due),0) FROM $invoices_table WHERE type='sale' AND status='issued' AND due>0 AND party_id=%d",
                    $customer->id
                ) );
                if ( $amount < 1 ) {
                    continue;
                }
            } elseif ( 'check_reminder' === $type ) {
                $check_summary = $wpdb->get_row( $wpdb->prepare(
                    "SELECT COALESCE(SUM(amount),0) AS due_amount,MIN(due_date) AS next_due
                     FROM " . WBSJ_ACC_Database::table( 'checks' ) . "
                     WHERE party_type='customer' AND party_id=%d AND direction='received'
                       AND status IN ('registered','deposited')
                       AND due_date<=DATE_ADD(CURDATE(), INTERVAL 14 DAY)",
                    $customer->id
                ) );
                $amount = (int) ( $check_summary->due_amount ?? 0 );
                $due_date = ! empty( $check_summary->next_due ) ? WBSJ_ACC_Reports::format_date( $check_summary->next_due ) : '';
                if ( $amount < 1 ) {
                    continue;
                }
            }
            $valid[] = array( 'id' => (int) $customer->id, 'name' => (string) $customer->name, 'phone' => $phone, 'amount' => $amount, 'due_date' => $due_date );
        }
        if ( empty( $valid ) ) {
            self::redirect( 'campaigns', 'هیچ مشتری واجد شرایط با شماره معتبر پیدا نشد. برای کمپین تبلیغاتی رضایت پیامکی لازم است.', 'error' );
        }

        $campaign_table = WBSJ_ACC_Database::table( 'sms_campaigns' );
        $logs_table = WBSJ_ACC_Database::table( 'sms_logs' );
        $wpdb->query( 'START TRANSACTION' );
        $inserted = $wpdb->insert( $campaign_table, array(
            'title' => sanitize_text_field( self::posted_text( 'campaign_title', ( 'marketing' === $type ? 'کمپین تبلیغاتی' : ( 'check_reminder' === $type ? 'یادآوری سررسید چک‌های مشتریان' : 'یادآوری بدهی مشتریان' ) ) ) ),
            'campaign_type' => $type,
            'template_key' => $template_key,
            'message_text' => $message,
            'status' => 'queued',
            'total_recipients' => count( $valid ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
            'updated_at' => self::now(),
        ) );
        if ( ! $inserted ) {
            $wpdb->query( 'ROLLBACK' );
            self::redirect( 'campaigns', 'ساخت کمپین انجام نشد.', 'error' );
        }
        $campaign_id = (int) $wpdb->insert_id;
        foreach ( $valid as $customer ) {
            $personal_message = self::replace_tokens( $message, array(
                'customer_name' => $customer['name'],
                'amount' => $customer['amount'],
                'due_date' => $customer['due_date'] ?? '',
            ) );
            if ( 'marketing' === $type && false === strpos( $personal_message, 'لغو11' ) ) {
                $personal_message .= "\nلغو11";
            }
            if ( self::text_length( $personal_message ) > 1500 ) {
                $wpdb->query( 'ROLLBACK' );
                self::redirect( 'campaigns', 'متن شخصی‌سازی‌شده با افزودن عبارت لغو11 از سقف ۱۵۰۰ نویسه عبور می‌کند.', 'error' );
            }
            $ok = $wpdb->insert( $logs_table, array(
                'campaign_id' => $campaign_id,
                'customer_id' => $customer['id'],
                'recipient_phone' => $customer['phone'],
                'message_text' => $personal_message,
                'message_type' => $type,
                'provider' => 'melipayamak',
                'status' => 'pending',
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
                'updated_at' => self::now(),
            ) );
            if ( ! $ok ) {
                $wpdb->query( 'ROLLBACK' );
                self::redirect( 'campaigns', 'ساخت صف ارسال کامل نشد؛ هیچ پیامکی ارسال نشده است.', 'error' );
            }
        }
        $wpdb->query( 'COMMIT' );
        WBSJ_ACC_Services::log( 'sms_campaign_created', 'sms_campaign', $campaign_id, 'نوع: ' . $type . '؛ تعداد گیرندگان واجد شرایط: ' . count( $valid ) . '؛ پیام‌ها در صف ارسال قرار گرفتند.' );
        wp_schedule_single_event( time() + 15, 'wbsj_acc_sms_process_queue' );
        self::redirect( 'campaigns', 'کمپین شماره ' . $campaign_id . ' با ' . count( $valid ) . ' گیرنده در صف ارسال قرار گرفت. ارسال در بسته‌های کوچک انجام می‌شود.' );
    }

    private static function create_share_link( $invoice_id ) {
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT id,type,status FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d',
            absint( $invoice_id )
        ) );
        if ( ! $invoice || 'sale' !== $invoice->type || 'issued' !== $invoice->status ) {
            return new WP_Error( 'sms_invoice_not_issued', 'فقط فاکتور فروش قطعی‌شده قابل اشتراک‌گذاری است.' );
        }
        try {
            $token = rtrim( strtr( base64_encode( random_bytes( 24 ) ), '+/', '-_' ), '=' );
        } catch ( Exception $exception ) {
            return new WP_Error( 'sms_token_failed', 'ساخت لینک امن فاکتور انجام نشد.' );
        }
        $days = min( 30, max( 1, absint( self::settings()['share_expiry_days'] ?? 7 ) ) );
        $expires = gmdate( 'Y-m-d H:i:s', time() + ( $days * DAY_IN_SECONDS ) );
        $table = WBSJ_ACC_Database::table( 'invoice_share_links' );
        $inserted = $wpdb->insert( $table, array(
            'invoice_id' => absint( $invoice_id ),
            'token_hash' => hash( 'sha256', $token ),
            'expires_at' => $expires,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
            'access_count' => 0,
        ) );
        if ( ! $inserted ) {
            return new WP_Error( 'sms_share_store_failed', 'ثبت لینک امن فاکتور در دیتابیس انجام نشد.' );
        }
        // Only after the new link is safely stored, revoke older links for this invoice.
        $wpdb->query( $wpdb->prepare(
            "UPDATE $table SET revoked_at=%s WHERE invoice_id=%d AND id<>%d AND revoked_at IS NULL",
            self::now(), absint( $invoice_id ), (int) $wpdb->insert_id
        ) );
        $url = get_option( 'permalink_structure' )
            ? home_url( '/i/' . $token . '/' )
            : add_query_arg( 'wbsj_acc_sms_share', $token, home_url( '/' ) );
        $url = set_url_scheme( $url, 'https' );
        return array( 'url' => $url, 'token' => $token, 'expires_at' => $expires, 'days' => $days );
    }

    public static function invoice_send_button( $invoice_id ) {
        if ( ! current_user_can( 'wbsj_acc_view_sales' ) && ! current_user_can( 'manage_options' ) ) {
            return '';
        }
        ob_start();
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
            <input type="hidden" name="action" value="wbsj_acc_sms_send_invoice">
            <input type="hidden" name="invoice_id" value="<?php echo absint( $invoice_id ); ?>">
            <?php wp_nonce_field( 'wbsj_acc_sms_send_invoice_' . absint( $invoice_id ) ); ?>
            <button type="submit" class="button button-secondary">ارسال پیامک فاکتور</button>
        </form>
        <?php
        return ob_get_clean();
    }

    public static function send_invoice_action() {
        if ( ! current_user_can( 'wbsj_acc_view_sales' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'شما اجازه ارسال فاکتور را ندارید.', 'wbsj-acc' ), 403 );
        }
        $invoice_id = absint( self::posted_text( 'invoice_id', 0 ) );
        check_admin_referer( 'wbsj_acc_sms_send_invoice_' . $invoice_id );
        if ( ! current_user_can( 'wbsj_acc_view_sales' ) && ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'شما اجازه ارسال فاکتور را ندارید.', 'wbsj-acc' ), 403 );
        }
        if ( ! self::is_configured() ) {
            self::redirect( 'settings', 'ابتدا اتصال ملی پیامک را فعال کنید.', 'error' );
        }
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT i.*,c.name AS customer_name,c.phone AS customer_phone,c.sms_opt_out AS customer_sms_opt_out FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' i INNER JOIN ' . WBSJ_ACC_Database::table( 'customers' ) . ' c ON c.id=i.party_id WHERE i.id=%d AND i.type=%s AND i.status=%s',
            $invoice_id, 'sale', 'issued'
        ) );
        if ( ! $invoice || ! self::normalize_phone( $invoice->customer_phone ) ) {
            self::redirect( 'campaigns', 'فاکتور قطعی یا شماره موبایل معتبر مشتری پیدا نشد.', 'error' );
        }
        if ( ! empty( $invoice->customer_sms_opt_out ) ) {
            self::redirect( 'campaigns', 'این مشتری دریافت همه پیامک‌ها را غیرفعال کرده است.', 'error' );
        }
        $share = self::create_share_link( $invoice_id );
        if ( is_wp_error( $share ) ) {
            self::redirect( 'campaigns', $share->get_error_message(), 'error' );
        }
        $template = self::templates()['invoice_link'];
        if ( false === strpos( $template, '{invoice_link}' ) ) {
            self::redirect( 'templates', 'قالب ارسال فاکتور باید متغیر {invoice_link} را داشته باشد.', 'error' );
        }
        $message = self::replace_tokens( $template, array(
            'customer_name' => $invoice->customer_name,
            'invoice_no' => $invoice->invoice_no,
            'amount' => (int) $invoice->total,
            'invoice_link' => $share['url'],
        ) );
        // Never persist the raw bearer token in the SMS audit log. The full message exists only in memory for the provider request.
        $audit_message = str_replace( $share['url'], '[لینک امن فاکتور]', $message );
        $log_id = self::insert_log( 0, (int) $invoice->party_id, $invoice_id, $invoice->customer_phone, $audit_message, 'invoice', 'pending' );
        if ( ! $log_id ) {
            self::revoke_link_by_token( $share['token'] );
            self::redirect( 'campaigns', 'ثبت گزارش ارسال انجام نشد؛ پیامک ارسال نشد.', 'error' );
        }
        $result = self::process_log( $log_id, true, $message );
        if ( is_wp_error( $result ) ) {
            $ambiguous_codes = array( 'sms_transport_error', 'sms_http_error', 'sms_domain_transport', 'sms_domain_http' );
            if ( ! in_array( $result->get_error_code(), $ambiguous_codes, true ) ) {
                self::revoke_link_by_token( $share['token'] );
                self::redirect( 'campaigns', $result->get_error_message(), 'error' );
            }
            self::redirect( 'campaigns', 'نتیجه ارسال پیامک نامشخص است؛ برای جلوگیری از ارسال تکراری، پیامک خودکار تکرار نشد و لینک امن تا پایان مهلت فعال می‌ماند. وضعیت را در گزارش ارسال‌ها بررسی کنید.', 'error' );
        }
        WBSJ_ACC_Services::log( 'sms_invoice_sent', 'invoice', $invoice_id, 'پیامک لینک امن فاکتور ارسال شد؛ شناسه ارسال: ' . sanitize_text_field( (string) ( $result['rec_id'] ?? '' ) ) );
        self::redirect( 'campaigns', 'لینک امن فاکتور برای مشتری ارسال شد. شناسه ارسال: ' . ( $result['rec_id'] ?: 'ثبت موفق با روش دامنه' ) . '؛ اعتبار لینک ' . $share['days'] . ' روز است.' );
    }

    private static function revoke_link_by_token( $token ) {
        global $wpdb;
        $wpdb->update( WBSJ_ACC_Database::table( 'invoice_share_links' ), array( 'revoked_at' => self::now() ), array( 'token_hash' => hash( 'sha256', (string) $token ) ) );
    }

    public static function revoke_invoice_link_action() {
        self::require_access();
        $invoice_id = absint( self::posted_text( 'invoice_id', 0 ) );
        check_admin_referer( 'wbsj_acc_sms_revoke_invoice_link_' . $invoice_id );
        global $wpdb;
        $revoked = $wpdb->update(
            WBSJ_ACC_Database::table( 'invoice_share_links' ),
            array( 'revoked_at' => self::now() ),
            array( 'invoice_id' => $invoice_id, 'revoked_at' => null )
        );
        if ( false !== $revoked && $revoked > 0 ) {
            WBSJ_ACC_Services::log( 'sms_invoice_links_revoked', 'invoice', $invoice_id, 'لینک‌های اشتراک‌گذاری فعال فاکتور لغو شدند.' );
        }
        self::redirect( 'logs', 'لینک‌های فعال این فاکتور لغو شدند.' );
    }

    public static function public_invoice_route() {
        $token = get_query_var( 'wbsj_acc_sms_share' );
        if ( ! is_string( $token ) || ! preg_match( '/^[A-Za-z0-9_-]{32}$/', $token ) ) {
            return;
        }
        global $wpdb;
        nocache_headers();
        header( 'X-Robots-Tag: noindex, nofollow, noarchive', true );
        header( 'Referrer-Policy: no-referrer', true );
        header( 'X-Content-Type-Options: nosniff', true );

        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        $rate_key = 'wbsj_sms_share_' . hash( 'sha256', hash( 'sha256', $token ) . '|' . $ip );
        $hits = (int) get_transient( $rate_key );
        if ( $hits >= 40 ) {
            status_header( 429 );
            wp_die( 'تعداد درخواست‌ها بیش از حد مجاز است. کمی بعد دوباره تلاش کنید.' );
        }
        set_transient( $rate_key, $hits + 1, MINUTE_IN_SECONDS );

        $link = $wpdb->get_row( $wpdb->prepare(
            'SELECT id,invoice_id,expires_at,revoked_at,access_count FROM ' . WBSJ_ACC_Database::table( 'invoice_share_links' ) . ' WHERE token_hash=%s LIMIT 1',
            hash( 'sha256', $token )
        ) );
        if ( ! $link || ! empty( $link->revoked_at ) || strtotime( $link->expires_at . ' UTC' ) < current_time( 'timestamp', true ) ) {
            status_header( 404 );
            wp_die( 'لینک فاکتور معتبر نیست یا منقضی شده است.' );
        }
        $invoice_status = $wpdb->get_row( $wpdb->prepare(
            'SELECT id,type,status FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d',
            absint( $link->invoice_id )
        ) );
        if ( ! $invoice_status || 'sale' !== $invoice_status->type || 'issued' !== $invoice_status->status ) {
            status_header( 404 );
            wp_die( 'فاکتور قابل نمایش نیست.' );
        }
        $wpdb->update(
            WBSJ_ACC_Database::table( 'invoice_share_links' ),
            array( 'last_access_at' => self::now(), 'access_count' => absint( $link->access_count ?? 0 ) + 1 ),
            array( 'id' => absint( $link->id ) )
        );
        if ( ! class_exists( 'WBSJ_ACC_Telegram' ) ) {
            status_header( 503 );
            wp_die( 'نمایش فاکتور موقتاً در دسترس نیست.' );
        }
        $invoice_id = absint( $link->invoice_id );
        $public_user_id = 1;
        $expires = time() + ( 2 * DAY_IN_SECONDS ) - 60;
        $signature = hash_hmac( 'sha256', $invoice_id . '|' . $expires . '|' . $public_user_id, wp_salt( 'auth' ) );
        $_GET = array(
            'invoice_id' => (string) $invoice_id,
            'user_id' => (string) $public_user_id,
            'expires' => (string) $expires,
            'sig' => $signature,
            'download' => '1',
        );
        WBSJ_ACC_Telegram::instance()->public_invoice_print();
        exit;
    }

    public static function refresh_delivery_action() {
        self::require_access();
        $log_id = absint( self::posted_text( 'log_id', 0 ) );
        check_admin_referer( 'wbsj_acc_sms_refresh_delivery_' . $log_id );
        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT id,provider_rec_id FROM " . WBSJ_ACC_Database::table( 'sms_logs' ) . " WHERE id=%d AND status='sent'",
            $log_id
        ) );
        if ( ! $row || '' === (string) $row->provider_rec_id ) {
            self::redirect( 'logs', 'شناسه ارسال برای دریافت وضعیت دلیوری موجود نیست.', 'error' );
        }
        $settings = self::settings();
        $raw = self::post_provider( 'https://rest.payamak-panel.com/api/SendSMS/GetDeliveries2', array(
            'username' => (string) ( $settings['username'] ?? '' ),
            'password' => self::api_key(),
            'recId' => (string) $row->provider_rec_id,
        ) );
        if ( is_wp_error( $raw ) ) {
            self::redirect( 'logs', $raw->get_error_message(), 'error' );
        }
        $delivery = self::parse_provider_value( $raw );
        $labels = array(
            '0' => 'ارسال به مخابرات',
            '1' => 'رسیده به گوشی',
            '2' => 'نرسیده به گوشی',
            '3' => 'خطای مخابراتی',
            '5' => 'خطای نامشخص',
            '8' => 'رسیده به مخابرات',
            '16' => 'نرسیده به مخابرات',
            '35' => 'لیست سیاه',
            '100' => 'نامشخص',
            '200' => 'ارسال شده',
            '300' => 'فیلتر شده',
            '400' => 'در صف ارسال',
            '500' => 'عدم پذیرش',
        );
        $delivery_label = isset( $labels[ $delivery ] ) ? $labels[ $delivery ] : 'وضعیت: ' . sanitize_text_field( $delivery );
        $wpdb->update( WBSJ_ACC_Database::table( 'sms_logs' ), array(
            'delivery_status' => $delivery_label,
            'updated_at' => self::now(),
        ), array( 'id' => $log_id ) );
        WBSJ_ACC_Services::log( 'sms_delivery_refreshed', 'sms_log', $log_id, $delivery_label );
        self::redirect( 'logs', 'وضعیت تحویل پیامک به‌روزرسانی شد: ' . ( $labels[ $delivery ] ?? $delivery ) );
    }

    public static function render_page() {
        self::require_access();
        global $wpdb;
        $tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings';
        $allowed_tabs = array( 'settings', 'templates', 'campaigns', 'reminders', 'logs' );
        if ( ! in_array( $tab, $allowed_tabs, true ) ) {
            $tab = 'settings';
        }
        $settings = self::settings();
        $notice = isset( $_GET['wbsj_notice'] ) ? sanitize_text_field( wp_unslash( $_GET['wbsj_notice'] ) ) : '';
        $notice_type = isset( $_GET['wbsj_type'] ) ? sanitize_key( wp_unslash( $_GET['wbsj_type'] ) ) : 'success';
        echo '<div class="wrap wbsj-acc-sms-wrap" dir="rtl"><h1 style="display:flex;align-items:center;gap:10px">مدیریت پیامک <span style="font-size:12px;background:#e8f1ff;color:#2457b8;padding:5px 10px;border-radius:20px">ملی پیامک</span></h1>';
        if ( $notice ) {
            echo '<div class="notice notice-' . ( 'error' === $notice_type ? 'error' : 'success' ) . ' is-dismissible"><p>' . esc_html( rawurldecode( $notice ) ) . '</p></div>';
        }
        echo '<style>
        .wbsj-sms-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0}
        .wbsj-sms-tabs a{padding:10px 15px;border:1px solid #dbe3ef;border-radius:10px;background:#fff;text-decoration:none;color:#243247}
        .wbsj-sms-tabs a.active{background:#2458df;border-color:#2458df;color:#fff}
        .wbsj-sms-card{background:#fff;border:1px solid #e1e7f0;border-radius:14px;padding:20px;margin:14px 0;box-shadow:0 3px 14px rgba(20,40,80,.035)}
        .wbsj-sms-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
        .wbsj-sms-field{display:flex;flex-direction:column;gap:6px;margin:10px 0}
        .wbsj-sms-field input,.wbsj-sms-field textarea,.wbsj-sms-field select{max-width:100%;width:100%;border:1px solid #d7dfeb;border-radius:9px;padding:9px 11px}
        .wbsj-sms-field textarea{min-height:110px}
        .wbsj-sms-muted{color:#66758b;font-size:12px}
        .wbsj-sms-stat{padding:15px;border-radius:12px;background:#f6f8fc}
        .wbsj-sms-stat strong{font-size:22px;display:block}
        .wbsj-sms-table{width:100%;border-collapse:collapse}
        .wbsj-sms-table th,.wbsj-sms-table td{padding:10px;border-bottom:1px solid #edf0f5;text-align:right;vertical-align:top}
        .wbsj-sms-table th{background:#f7f9fc}
        .wbsj-sms-checklist{max-height:380px;overflow:auto;border:1px solid #e2e8f0;border-radius:10px;padding:8px}
        .wbsj-sms-checklist label{display:flex;gap:8px;padding:8px;border-bottom:1px solid #f0f2f6}
        .wbsj-sms-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
        @media(max-width:782px){.wbsj-sms-card{padding:13px}.wbsj-sms-table{font-size:12px}}
        </style>';
        echo '<nav class="wbsj-sms-tabs">';
        $tabs = array( 'settings' => 'اتصال و تنظیمات', 'templates' => 'پیام‌های آماده', 'campaigns' => 'کمپین تبلیغاتی', 'reminders' => 'یادآوری بدهی', 'logs' => 'گزارش ارسال‌ها' );
        foreach ( $tabs as $key => $label ) {
            echo '<a class="' . ( $tab === $key ? 'active' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'wbsj-acc-sms', 'tab' => $key ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $label ) . '</a>';
        }
        echo '</nav>';
        if ( 'settings' === $tab ) {
            self::render_settings_tab( $settings );
        } elseif ( 'templates' === $tab ) {
            self::render_templates_tab();
        } elseif ( 'campaigns' === $tab ) {
            self::render_campaigns_tab();
        } elseif ( 'reminders' === $tab ) {
            self::render_reminders_tab();
        } else {
            self::render_logs_tab();
        }
        echo '</div>';
    }

    private static function render_settings_tab( $settings ) {
        $connected = ! empty( $settings['last_test_ok'] );
        echo '<div class="wbsj-sms-card"><h2>اتصال به ملی پیامک</h2><p class="wbsj-sms-muted">نام کاربری و API Key پنل را وارد کنید. API Key در دیتابیس با AES-256-GCM رمزگذاری می‌شود و در فرم دوباره نمایش داده نخواهد شد.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_save_settings">';
        wp_nonce_field( 'wbsj_acc_sms_save_settings' );
        echo '<div class="wbsj-sms-grid">';
        echo '<label class="wbsj-sms-field"><span>نام کاربری پنل</span><input type="text" name="username" autocomplete="off" value="' . esc_attr( $settings['username'] ?? '' ) . '" required></label>';
        echo '<label class="wbsj-sms-field"><span>API Key (نه رمز ورود پنل)</span><input type="password" name="api_key" autocomplete="new-password" value="" placeholder="' . ( ! empty( $settings['api_key_cipher'] ) ? 'کلید ذخیره شده است؛ برای حفظ آن خالی بگذارید' : 'API Key ملی پیامک' ) . '"></label>';
        echo '<label class="wbsj-sms-field"><span>شماره خط فرستنده</span><input type="text" name="sender" value="' . esc_attr( $settings['sender'] ?? '' ) . '" placeholder="مثلاً 5000xxxx" required></label>';
        echo '<label class="wbsj-sms-field"><span>دامنه مجاز برای ارسال لینک فاکتور (اختیاری)</span><input type="text" name="domain_name" value="' . esc_attr( $settings['domain_name'] ?? '' ) . '" placeholder="example.ir"><small class="wbsj-sms-muted">برای لینک فاکتور، دامنه باید در ملی پیامک برای متد SendWithDomain تعریف/مجاز شده باشد؛ بدون آن ممکن است خطای ۱۴ (وجود لینک) دریافت کنید.</small></label>';
        echo '<label class="wbsj-sms-field"><span>اعتبار لینک فاکتور (روز)</span><input type="number" name="share_expiry_days" min="1" max="30" value="' . absint( $settings['share_expiry_days'] ?? 7 ) . '"></label>';
        echo '</div><label><input type="checkbox" name="enabled" value="1" ' . checked( ! empty( $settings['enabled'] ), true, false ) . '> فعال‌سازی ارسال پیامک</label><p class="wbsj-sms-actions"><button class="button button-primary">ذخیره تنظیمات</button></p></form></div>';
        echo '<div class="wbsj-sms-grid"><div class="wbsj-sms-card"><h3>وضعیت اتصال</h3>';
        if ( $connected ) {
            echo '<p style="color:#16845b;font-weight:600">اتصال آخرین بار موفق بوده است.</p><div class="wbsj-sms-stat"><strong>' . esc_html( $settings['last_credit'] ?? '—' ) . '</strong><span>اعتبار پیامکی گزارش‌شده</span></div>';
        } else {
            echo '<p style="color:#a45a16">اتصال هنوز با موفقیت آزمایش نشده است.</p>';
        }
        if ( ! empty( $settings['last_test_at'] ) ) {
            echo '<p class="wbsj-sms-muted">آخرین بررسی: ' . esc_html( $settings['last_test_at'] ) . '</p><p>' . esc_html( $settings['last_test_message'] ?? '' ) . '</p>';
        }
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_test_connection">';
        wp_nonce_field( 'wbsj_acc_sms_test_connection' );
        echo '<button class="button button-secondary">بررسی اتصال و اعتبار پنل</button></form></div>';
        echo '<div class="wbsj-sms-card"><h3>ارسال پیامک آزمایشی</h3><p class="wbsj-sms-muted">این گزینه یک پیام واقعی ارسال می‌کند و هزینه آن از اعتبار پنل کسر می‌شود.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_test_send">';
        wp_nonce_field( 'wbsj_acc_sms_test_send' );
        echo '<label class="wbsj-sms-field"><span>شماره موبایل آزمایشی</span><input type="text" name="test_phone" placeholder="0912xxxxxxx" required></label><button class="button">ارسال پیامک آزمایشی</button></form></div></div>';
        echo '<div class="wbsj-sms-card"><h3>نکات امنیتی اتصال</h3><ul><li>درخواست‌ها فقط به دامنه ثابت HTTPS ملی پیامک ارسال می‌شوند و اعتبار گواهی TLS بررسی می‌شود.</li><li>کلید API در مرورگر، گزارش‌ها یا متن خطا نمایش داده نمی‌شود.</li><li>ارسال کمپین فقط برای مشتریانی انجام می‌شود که رضایت پیامک تبلیغاتی آن‌ها ثبت شده باشد.</li><li>ارسال‌ها در صف‌های کوچک انجام می‌شوند و پیامک با وضعیت نامشخص خودکار تکرار نمی‌شود.</li></ul></div>';
    }

    private static function render_templates_tab() {
        $templates = self::templates();
        $labels = array(
            'marketing' => 'تبلیغات و کمپین',
            'payment_reminder' => 'یادآوری مانده بدهی',
            'check_due' => 'یادآوری سررسید چک',
            'invoice_link' => 'ارسال لینک فاکتور',
            'payment_received' => 'تأیید دریافت وجه',
        );
        echo '<div class="wbsj-sms-card"><h2>پیام‌های آماده</h2><p class="wbsj-sms-muted">متغیرهای قابل استفاده: {customer_name}، {invoice_no}، {amount}، {due_date}، {invoice_link} و {business_name}.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_save_templates">';
        wp_nonce_field( 'wbsj_acc_sms_save_templates' );
        foreach ( $labels as $key => $label ) {
            echo '<label class="wbsj-sms-field"><strong>' . esc_html( $label ) . '</strong><textarea name="templates[' . esc_attr( $key ) . ']">' . esc_textarea( $templates[ $key ] ) . '</textarea></label>';
        }
        echo '<button class="button button-primary">ذخیره پیام‌های آماده</button></form></div>';
    }

    private static function render_campaigns_tab() {
        global $wpdb;
        $query = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
        $table = WBSJ_ACC_Database::table( 'customers' );
        if ( $query ) {
            $like = '%' . $wpdb->esc_like( $query ) . '%';
            $customers = $wpdb->get_results( $wpdb->prepare(
                "SELECT id,name,phone FROM $table WHERE status='active' AND sms_opt_out=0 AND sms_marketing_consent=1 AND phone<>'' AND (name LIKE %s OR phone LIKE %s) ORDER BY name LIMIT 300",
                $like, $like
            ) );
        } else {
            $customers = $wpdb->get_results( "SELECT id,name,phone FROM $table WHERE status='active' AND sms_opt_out=0 AND sms_marketing_consent=1 AND phone<>'' ORDER BY name LIMIT 300" );
        }
        echo '<div class="wbsj-sms-card"><h2>ساخت کمپین تبلیغاتی</h2><p class="wbsj-sms-muted">فقط مشتریان دارای رضایت ثبت‌شده نمایش داده می‌شوند. متن تبلیغاتی به‌صورت شخصی‌سازی‌شده و با عبارت لغو11 در صف قرار می‌گیرد.</p>';
        echo '<form method="get" class="wbsj-sms-actions"><input type="hidden" name="page" value="wbsj-acc-sms"><input type="hidden" name="tab" value="campaigns"><input type="search" name="q" value="' . esc_attr( $query ) . '" placeholder="جستجوی نام یا موبایل"><button class="button">جستجو</button></form>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_create_campaign"><input type="hidden" name="campaign_type" value="marketing"><input type="hidden" name="template_key" value="marketing">';
        wp_nonce_field( 'wbsj_acc_sms_create_campaign' );
        echo '<div class="wbsj-sms-grid"><label class="wbsj-sms-field"><span>نام کمپین</span><input type="text" name="campaign_title" value="کمپین تبلیغاتی" required></label><label class="wbsj-sms-field"><span>متن پیام</span><textarea name="message_text">' . esc_textarea( self::templates()['marketing'] ) . '</textarea></label></div>';
        echo '<p><button type="button" class="button" onclick="document.querySelectorAll(\'.wbsj-sms-customer-check\').forEach(function(e){e.checked=true;})">انتخاب همه نتایج</button> <button type="button" class="button" onclick="document.querySelectorAll(\'.wbsj-sms-customer-check\').forEach(function(e){e.checked=false;})">لغو انتخاب</button></p>';
        echo '<div class="wbsj-sms-checklist">';
        foreach ( (array) $customers as $customer ) {
            echo '<label><input class="wbsj-sms-customer-check" type="checkbox" name="customer_ids[]" value="' . absint( $customer->id ) . '"><span><strong>' . esc_html( $customer->name ) . '</strong><br><small>' . esc_html( $customer->phone ) . '</small></span></label>';
        }
        if ( empty( $customers ) ) {
            echo '<p class="wbsj-sms-muted">مشتری دارای رضایت پیامک تبلیغاتی و شماره معتبر پیدا نشد.</p>';
        }
        echo '</div><p class="wbsj-sms-actions"><button class="button button-primary" ' . ( empty( $customers ) ? 'disabled' : '' ) . '>ساخت کمپین و قرار دادن در صف ارسال</button></p></form></div>';
        self::render_campaign_summary();
    }

    private static function render_reminders_tab() {
        $rows = self::debtor_rows();
        echo '<div class="wbsj-sms-card"><h2>یادآوری مانده حساب مشتریان</h2><p class="wbsj-sms-muted">این فهرست از مانده فاکتورهای فروش قطعی و تسویه‌نشده ساخته می‌شود. در نسخه فعلی، برنامه اقساط مستقل در دیتابیس وجود ندارد؛ بنابراین یادآوری بر اساس مانده بدهی فاکتور و چک‌های ثبت‌شده انجام می‌شود، نه اقساطی که هنوز در سیستم تعریف نشده‌اند.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_create_campaign"><input type="hidden" name="campaign_type" value="reminder"><input type="hidden" name="template_key" value="payment_reminder">';
        wp_nonce_field( 'wbsj_acc_sms_create_campaign' );
        echo '<label class="wbsj-sms-field"><span>عنوان یادآوری</span><input type="text" name="campaign_title" value="یادآوری مانده حساب مشتریان"></label>';
        echo '<label class="wbsj-sms-field"><span>متن پیام</span><textarea name="message_text">' . esc_textarea( self::templates()['payment_reminder'] ) . '</textarea></label>';
        echo '<div class="wbsj-sms-checklist">';
        foreach ( (array) $rows as $row ) {
            echo '<label><input type="checkbox" name="customer_ids[]" value="' . absint( $row->id ) . '"><span><strong>' . esc_html( $row->name ) . '</strong> — ' . esc_html( $row->phone ) . '<br><small>مانده بدهی: ' . esc_html( WBSJ_ACC_Currency::format( $row->due_amount, true ) ) . ' | قدیمی‌ترین فاکتور: ' . esc_html( WBSJ_ACC_Reports::format_date( $row->oldest_invoice ) ) . '</small></span></label>';
        }
        if ( empty( $rows ) ) {
            echo '<p class="wbsj-sms-muted">مشتری بدهکار با شماره معتبر پیدا نشد.</p>';
        }
        echo '</div><p class="wbsj-sms-actions"><button class="button button-primary" ' . ( empty( $rows ) ? 'disabled' : '' ) . '>ارسال یادآوری برای مشتریان انتخاب‌شده</button></p></form></div>';

        $check_rows = self::check_due_rows();
        echo '<div class="wbsj-sms-card"><h2>یادآوری چک‌های دریافتی نزدیک سررسید</h2><p class="wbsj-sms-muted">چک‌های دریافتی ثبت‌شده با سررسید تا ۱۴ روز آینده یا معوق نمایش داده می‌شوند. این بخش جایگزین برنامه اقساط مستقل نیست؛ فقط سررسیدهای واقعاً ثبت‌شده در بخش چک‌ها را یادآوری می‌کند.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_create_campaign"><input type="hidden" name="campaign_type" value="check_reminder"><input type="hidden" name="template_key" value="check_due">';
        wp_nonce_field( 'wbsj_acc_sms_create_campaign' );
        echo '<label class="wbsj-sms-field"><span>عنوان یادآوری</span><input type="text" name="campaign_title" value="یادآوری سررسید چک‌های مشتریان"></label>';
        echo '<label class="wbsj-sms-field"><span>متن پیام</span><textarea name="message_text">' . esc_textarea( self::templates()['check_due'] ) . '</textarea></label><div class="wbsj-sms-checklist">';
        foreach ( (array) $check_rows as $row ) {
            echo '<label><input type="checkbox" name="customer_ids[]" value="' . absint( $row->id ) . '"><span><strong>' . esc_html( $row->name ) . '</strong> — ' . esc_html( $row->phone ) . '<br><small>مبلغ چک‌های سررسیدشده: ' . esc_html( WBSJ_ACC_Currency::format( $row->due_amount, true ) ) . ' | نزدیک‌ترین سررسید: ' . esc_html( WBSJ_ACC_Reports::format_date( $row->next_due ) ) . '</small></span></label>';
        }
        if ( empty( $check_rows ) ) {
            echo '<p class="wbsj-sms-muted">چک دریافتی نزدیک سررسید یا معوقی برای مشتریان پیدا نشد.</p>';
        }
        echo '</div><p class="wbsj-sms-actions"><button class="button button-primary" ' . ( empty( $check_rows ) ? 'disabled' : '' ) . '>ارسال یادآوری چک‌های انتخاب‌شده</button></p></form></div>';
        self::render_campaign_summary();
    }

    private static function render_campaign_summary() {
        global $wpdb;
        $campaigns = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'sms_campaigns' ) . ' ORDER BY id DESC LIMIT 15' );
        echo '<div class="wbsj-sms-card"><h2>کمپین‌های اخیر</h2><table class="wbsj-sms-table"><thead><tr><th>کمپین</th><th>وضعیت</th><th>کل</th><th>ارسال پذیرفته‌شده</th><th>ناموفق</th><th>تاریخ</th></tr></thead><tbody>';
        foreach ( (array) $campaigns as $campaign ) {
            echo '<tr><td>' . esc_html( $campaign->title ) . '</td><td>' . esc_html( self::campaign_status_label( $campaign->status ) ) . '</td><td>' . absint( $campaign->total_recipients ) . '</td><td>' . absint( $campaign->sent_count ) . '</td><td>' . absint( $campaign->failed_count ) . '</td><td>' . esc_html( $campaign->created_at ) . '</td></tr>';
        }
        if ( empty( $campaigns ) ) {
            echo '<tr><td colspan="6">هنوز کمپینی ثبت نشده است.</td></tr>';
        }
        echo '</tbody></table><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:12px"><input type="hidden" name="action" value="wbsj_acc_sms_process_queue">';
        wp_nonce_field( 'wbsj_acc_sms_process_queue' );
        echo '<button class="button">پردازش دستی ۱۰ پیامک بعدی</button></form></div>';
    }

    private static function campaign_status_label( $status ) {
        $labels = array( 'queued' => 'در صف', 'processing' => 'در حال ارسال', 'completed' => 'پایان‌یافته', 'failed' => 'ناموفق', 'needs_review' => 'نیازمند بررسی' );
        return $labels[ $status ] ?? $status;
    }

    private static function sms_status_label( $status ) {
        $labels = array(
            'pending' => 'در صف',
            'sending' => 'در حال ارسال',
            'sent' => 'پذیرفته‌شده توسط سرویس',
            'failed' => 'ناموفق',
            'unknown' => 'نامشخص؛ نیازمند بررسی',
        );
        return $labels[ $status ] ?? $status;
    }

    private static function render_logs_tab() {
        global $wpdb;
        $rows = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'sms_logs' ) . ' ORDER BY id DESC LIMIT 100' );
        echo '<div class="wbsj-sms-card"><h2>گزارش پیامک‌ها</h2><table class="wbsj-sms-table"><thead><tr><th>تاریخ</th><th>گیرنده</th><th>نوع</th><th>وضعیت ارسال</th><th>دلیوری</th><th>شناسه ملی پیامک</th><th>پیام / خطا</th><th>عملیات</th></tr></thead><tbody>';
        foreach ( (array) $rows as $row ) {
            $type_labels = array( 'marketing' => 'تبلیغاتی', 'reminder' => 'یادآوری بدهی', 'check_reminder' => 'یادآوری چک', 'invoice' => 'لینک فاکتور', 'test' => 'آزمایشی', 'manual' => 'دستی' );
            echo '<tr><td>' . esc_html( $row->created_at ) . '</td><td>' . esc_html( $row->recipient_phone ) . '</td><td>' . esc_html( $type_labels[ $row->message_type ] ?? $row->message_type ) . '</td><td>' . esc_html( self::sms_status_label( $row->status ) ) . '</td><td>' . esc_html( $row->delivery_status ?: 'بررسی نشده' ) . '</td><td>' . esc_html( $row->provider_rec_id ) . '</td><td><details><summary>مشاهده</summary><p>' . esc_html( $row->message_text ) . '</p><small>' . esc_html( $row->response_message ) . '</small></details></td><td>';
            if ( 'sent' === $row->status && $row->provider_rec_id ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_refresh_delivery"><input type="hidden" name="log_id" value="' . absint( $row->id ) . '">';
                wp_nonce_field( 'wbsj_acc_sms_refresh_delivery_' . absint( $row->id ) );
                echo '<button class="button button-small">به‌روزرسانی دلیوری</button></form>';
            }
            if ( $row->invoice_id ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_sms_revoke_invoice_link"><input type="hidden" name="invoice_id" value="' . absint( $row->invoice_id ) . '">';
                wp_nonce_field( 'wbsj_acc_sms_revoke_invoice_link_' . absint( $row->invoice_id ) );
                echo '<button class="button button-small">لغو لینک فاکتور</button></form>';
            }
            echo '</td></tr>';
        }
        if ( empty( $rows ) ) {
            echo '<tr><td colspan="8">هنوز پیامکی ارسال نشده است.</td></tr>';
        }
        echo '</tbody></table></div>';
    }
}
