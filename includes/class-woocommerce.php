<?php

defined( 'ABSPATH' ) || exit;

/**
 * Optional WooCommerce bridge.
 *
 * WBSJ ACC remains fully usable without WooCommerce. When WooCommerce is active,
 * this bridge can mirror products/stock and post paid WooCommerce orders into the
 * WBSJ ACC sales, inventory and accounting ledgers.
 */
final class WBSJ_ACC_WooCommerce {
    const OPTION = 'wbsj_acc_woocommerce_settings';
    const PRODUCT_META = '_wbsj_acc_product_id';
    const ORDER_INVOICE_META = '_wbsj_acc_invoice_id';
    const ORDER_INVOICE_UUID_META = '_wbsj_acc_invoice_uuid';
    const ORDER_PAYMENT_UUID_META = '_wbsj_acc_payment_uuid';
    const ORDER_CUSTOMER_META = '_wbsj_acc_customer_id';
    const ORDER_WAREHOUSE_META = '_wbsj_acc_warehouse_id';
    const ORDER_CURRENCY_MODE_META = '_wbsj_acc_currency_mode';
    const ORDER_STATUS_META = '_wbsj_acc_sync_status';
    const ORDER_ERROR_META = '_wbsj_acc_sync_error';
    const ORDER_TERMINAL_STATE_META = '_wbsj_acc_terminal_state';
    const ORDER_TERMINAL_NOTE_HASH_META = '_wbsj_acc_terminal_note_hash';
    const ORDER_COUPON_SUMMARY_META = '_wbsj_acc_coupon_summary';
    const REFUND_RETURN_META = '_wbsj_acc_return_id';
    const REFUND_STATUS_META = '_wbsj_acc_refund_sync_status';
    const REFUND_ERROR_META = '_wbsj_acc_refund_sync_error';
    const REFUND_RESTOCK_SNAPSHOT_META = '_wbsj_acc_refund_restock_snapshot';
    const REFUND_RESTOCK_SNAPSHOT_ERROR_META = '_wbsj_acc_refund_restock_snapshot_error';
    const REFUND_ERROR_HASH_META = '_wbsj_acc_refund_error_hash';

    private static $booted = false;
    private static $syncing_wc_stock = false;
    private static $syncing_product = false;

    public static function init() {
        if ( self::$booted || ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
            return;
        }
        self::$booted = true;

        add_action( 'woocommerce_new_product', array( __CLASS__, 'on_product_created' ), 30, 1 );
        add_action( 'woocommerce_update_product', array( __CLASS__, 'on_product_saved' ), 30, 1 );
        add_action( 'woocommerce_new_product_variation', array( __CLASS__, 'on_product_created' ), 30, 1 );
        add_action( 'woocommerce_update_product_variation', array( __CLASS__, 'on_product_saved' ), 30, 1 );
        add_action( 'woocommerce_product_import_inserted_product_object', array( __CLASS__, 'on_rest_product_saved' ), 30, 3 );
        add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'on_admin_product_saved' ), 100, 1 );
        add_action( 'woocommerce_rest_insert_product_object', array( __CLASS__, 'on_rest_product_saved' ), 30, 3 );
        add_action( 'woocommerce_rest_insert_product_variation_object', array( __CLASS__, 'on_rest_product_saved' ), 30, 3 );

        // The later priority lets WooCommerce finish its own stock reduction first.
        add_action( 'woocommerce_payment_complete', array( __CLASS__, 'on_order_paid' ), 30, 2 );
        add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'on_order_status_paid' ), 30, 2 );
        add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'on_order_status_paid' ), 30, 2 );
        add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'on_order_cancelled' ), 40, 2 );
        add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'on_order_refunded_status' ), 40, 2 );
        add_action( 'wbsj_acc_wc_deferred_order_paid', array( __CLASS__, 'process_deferred_paid_order' ), 10, 1 );
        add_filter( 'woocommerce_order_actions', array( __CLASS__, 'add_order_retry_action' ) );
        add_action( 'woocommerce_order_action_wbsj_acc_retry_invoice_sync', array( __CLASS__, 'retry_order_sync' ) );
        add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'render_order_sync_status' ) );
        add_action( 'woocommerce_create_refund', array( __CLASS__, 'capture_refund_restock_snapshot' ), 10, 2 );
        add_action( 'woocommerce_order_refunded', array( __CLASS__, 'on_order_refunded' ), 30, 2 );
        add_action( 'woocommerce_order_action_wbsj_acc_retry_refund_sync', array( __CLASS__, 'retry_refund_sync' ) );

        add_action( 'wbsj_acc_invoice_issued', array( __CLASS__, 'sync_stock_for_invoice' ), 30, 1 );
        add_action( 'wbsj_acc_stock_document_posted', array( __CLASS__, 'sync_stock_for_document' ), 30, 2 );
        add_action( 'wbsj_acc_stock_adjusted', array( __CLASS__, 'sync_stock_for_document' ), 30, 3 );

        add_action( 'admin_post_wbsj_acc_save_woocommerce_settings', array( __CLASS__, 'save_settings' ) );
        add_action( 'admin_post_wbsj_acc_wc_sync_products', array( __CLASS__, 'bulk_sync_products' ) );
    }

    public static function settings() {
        $saved = get_option( self::OPTION, array() );
        $saved = is_array( $saved ) ? $saved : array();
        $warehouse_id = absint( $saved['warehouse_id'] ?? 0 );
        if ( ! $warehouse_id ) {
            $warehouse_id = self::default_warehouse_id();
        }
        return array_merge(
            array(
                'enabled' => 0,
                'sync_products' => 1,
                'sync_orders' => 1,
                'sync_refunds' => 1,
                'sync_refund_payments' => 1,
                'sync_stock_to_woocommerce' => 1,
                'warehouse_id' => $warehouse_id,
                'treasury_account_id' => 0,
                'currency_mode' => 'auto',
            ),
            $saved,
            array( 'warehouse_id' => $warehouse_id )
        );
    }

    private static function default_warehouse_id() {
        global $wpdb;
        if ( ! class_exists( 'WBSJ_ACC_Database' ) ) {
            return 0;
        }
        return absint( $wpdb->get_var( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY id ASC LIMIT 1" ) );
    }

    private static function active_warehouses() {
        global $wpdb;
        return $wpdb->get_results( 'SELECT id,name,code FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY id ASC" );
    }

    private static function active_treasury_accounts() {
        global $wpdb;
        return $wpdb->get_results( 'SELECT id,name,account_number FROM ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE status='active' ORDER BY id ASC" );
    }

    public static function settings_page() {
        if ( ! current_user_can( 'wbsj_acc_settings' ) ) {
            wp_die( esc_html__( 'شما اجازه دسترسی به این صفحه را ندارید.', 'wbsj-acc' ), 403 );
        }
        $settings = self::settings();
        $warehouses = self::active_warehouses();
        $treasuries = self::active_treasury_accounts();
        $currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
        $last_sync = get_option( 'wbsj_acc_wc_last_bulk_sync', array() );
        $last_sync = is_array( $last_sync ) ? $last_sync : array();

        echo '<div class="wrap"><h1>اتصال WooCommerce به WBSJ ACC</h1>';
        if ( isset( $_GET['wbsj_wc_notice'] ) ) {
            $notice = sanitize_text_field( wp_unslash( $_GET['wbsj_wc_notice'] ) );
            $notice_type = sanitize_key( wp_unslash( $_GET['wbsj_wc_notice_type'] ?? 'success' ) );
            $notice_class = in_array( $notice_type, array( 'error', 'warning', 'success' ), true ) ? $notice_type : 'success';
            echo '<div class="notice notice-' . esc_attr( $notice_class ) . ' is-dismissible"><p>' . esc_html( $notice ) . '</p></div>';
        }
        echo '<p>اتصال اختیاری فروشگاه آنلاین به حسابداری و انبار. اگر ووکامرس فعال نباشد، این بخش و رویدادهای اتصال اجرا نمی‌شوند و WBSJ ACC مستقل کار می‌کند.</p>';
        echo '<div class="notice notice-info inline"><p><strong>واحد پول:</strong> مبنای WBSJ ACC ریال است. حالت خودکار فقط ارزهای IRR و IRT را تشخیص می‌دهد؛ برای ارزهای سفارشی یا دیگر ارزها، حالت ریال یا تومان را صریحاً انتخاب کنید. تبدیل نرخ ارز خارجی انجام نمی‌شود.</p></div>';
        echo '<div class="notice notice-warning inline"><p><strong>نکته برگشت:</strong> برای کالاهای سریال‌دار، اگر شناسه سریال در ردیف سفارش ذخیره نشده باشد، برگشت خودکار متوقف و برای بررسی دستی علامت‌گذاری می‌شود. موجودی فقط مطابق گزینه Restock انتخاب‌شده در ووکامرس به انبار بازمی‌گردد.</p></div>';

        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_woocommerce_settings">';
        wp_nonce_field( 'wbsj_acc_save_woocommerce_settings' );
        echo '<table class="form-table" role="presentation"><tbody>';
        self::settings_checkbox_row( 'enabled', 'فعال‌سازی اتصال ووکامرس', $settings['enabled'], 'با فعال‌سازی، رویدادهای همگام‌سازی محصول و سفارش‌های پرداخت‌شده اجرا می‌شوند.' );
        self::settings_checkbox_row( 'sync_products', 'همگام‌سازی خودکار محصولات', $settings['sync_products'], 'محصولات جدید و ویرایش‌شده ووکامرس در فهرست کالاهای WBSJ ACC ایجاد یا به‌روزرسانی می‌شوند.' );
        self::settings_checkbox_row( 'sync_orders', 'صدور خودکار فاکتور سفارش پرداخت‌شده', $settings['sync_orders'], 'فقط سفارش‌هایی که پرداخت آن‌ها در ووکامرس تأیید شده باشد، به فاکتور فروش قطعی تبدیل می‌شوند.' );
        self::settings_checkbox_row( 'sync_refunds', 'همگام‌سازی خودکار برگشت کالا و اصلاح فاکتور', $settings['sync_refunds'], 'با ثبت Refund در ووکامرس، سند برگشت فروش در WBSJ ACC ایجاد می‌شود؛ تعداد برگشتی از روی اقلام Refund خوانده می‌شود.' );
        self::settings_checkbox_row( 'sync_refund_payments', 'ثبت خودکار استرداد وجه در حسابداری', $settings['sync_refund_payments'], 'فقط وقتی ووکامرس تأیید کند وجه از طریق درگاه برگشت داده شده است، خروج وجه در صندوق/بانک WBSJ ACC ثبت می‌شود. Refund دستی به‌صورت اعتبار مشتری باقی می‌ماند.' );
        self::settings_checkbox_row( 'sync_stock_to_woocommerce', 'ارسال موجودی WBSJ ACC به ووکامرس', $settings['sync_stock_to_woocommerce'], 'پس از صدور فاکتور یا سند انبار در WBSJ ACC، موجودی کالای متصل در ووکامرس به‌روزرسانی می‌شود.' );

        echo '<tr><th scope="row"><label for="wbsj-wc-warehouse">انبار متصل به فروشگاه</label></th><td><select id="wbsj-wc-warehouse" name="warehouse_id">';
        foreach ( $warehouses as $warehouse ) {
            echo '<option value="' . absint( $warehouse->id ) . '" ' . selected( absint( $settings['warehouse_id'] ), absint( $warehouse->id ), false ) . '>' . esc_html( $warehouse->name . ( $warehouse->code ? ' (' . $warehouse->code . ')' : '' ) ) . '</option>';
        }
        echo '</select><p class="description">فاکتورهای آنلاین از این انبار کسر می‌شوند و موجودی همین انبار به ووکامرس ارسال خواهد شد.</p>';
        if ( empty( $warehouses ) ) {
            echo '<p class="description" style="color:#b32d2e">هیچ انبار فعالی پیدا نشد؛ ابتدا یک انبار فعال بسازید.</p>';
        }
        echo '</td></tr>';

        echo '<tr><th scope="row"><label for="wbsj-wc-treasury">حساب دریافت وجه سفارش‌ها</label></th><td><select id="wbsj-wc-treasury" name="treasury_account_id"><option value="0" ' . selected( absint( $settings['treasury_account_id'] ), 0, false ) . '>حساب پیش‌فرض صندوق (کد ۱۰۰۰)</option>';
        foreach ( $treasuries as $treasury ) {
            echo '<option value="' . absint( $treasury->id ) . '" ' . selected( absint( $settings['treasury_account_id'] ), absint( $treasury->id ), false ) . '>' . esc_html( $treasury->name ) . '</option>';
        }
        echo '</select><p class="description">پرداخت ثبت‌شده در ووکامرس به‌عنوان دریافت مشتری در این حساب ثبت می‌شود. حساب انتخابی باید در WBSJ ACC فعال باشد.</p></td></tr>';

        echo '<tr><th scope="row"><label for="wbsj-wc-currency">واحد پول قیمت‌های ووکامرس</label></th><td><select id="wbsj-wc-currency" name="currency_mode"><option value="auto" ' . selected( $settings['currency_mode'], 'auto', false ) . '>تشخیص خودکار بر اساس کد ارز ووکامرس</option><option value="rial" ' . selected( $settings['currency_mode'], 'rial', false ) . '>مبالغ ووکامرس به ریال هستند</option><option value="toman" ' . selected( $settings['currency_mode'], 'toman', false ) . '>مبالغ ووکامرس به تومان هستند</option></select><p class="description">کد ارز فعلی ووکامرس: <code dir="ltr">' . esc_html( $currency ) . '</code>. در حالت خودکار IRR برابر ریال و IRT برابر تومان در نظر گرفته می‌شود.</p></td></tr>';
        echo '</tbody></table><p><button class="button button-primary button-large">ذخیره تنظیمات اتصال</button></p></form>';

        echo '<hr><h2>همگام‌سازی محصولات موجود</h2><p>برای کالاهایی که پیش از فعال‌سازی این اتصال در ووکامرس ساخته شده‌اند، این عملیات محصول را در WBSJ ACC ایجاد/به‌روزرسانی می‌کند و در صورت فعال بودن مدیریت موجودی ووکامرس، مقدار فعلی را در انبار انتخاب‌شده همگام می‌کند.</p>';
        if ( ! empty( $last_sync['at'] ) ) {
            echo '<p>آخرین اجرا: ' . esc_html( $last_sync['at'] ) . ' — موفق: ' . number_format_i18n( absint( $last_sync['success'] ?? 0 ) ) . ' — ناموفق: ' . number_format_i18n( absint( $last_sync['failed'] ?? 0 ) ) . '</p>';
        }
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_wc_sync_products' );
        echo '<input type="hidden" name="action" value="wbsj_acc_wc_sync_products"><button class="button">همگام‌سازی محصولات فعلی ووکامرس</button></form>';

        echo '<hr><h2>رفتار و محدودیت‌های مهم</h2><ul style="list-style:disc;padding-right:24px">';
        echo '<li>فاکتور فقط پس از پرداخت موفق صادر می‌شود؛ سفارش در انتظار پرداخت، ناموفق یا لغوشده فاکتور قطعی ایجاد نمی‌کند.</li>';
        echo '<li>کدهای کوپن و مبلغ تخفیف سفارش در یادداشت فاکتور و پرونده سفارش ذخیره می‌شوند؛ تخفیف‌ها در محاسبه مبلغ نهایی دوباره کسر نمی‌شوند، چون از قبل در جمع ردیف‌های ووکامرس لحاظ شده‌اند.</li>';
        echo '<li>لغو سفارش پس از صدور فاکتور، به‌تنهایی باعث حذف فاکتور، برگشت موجودی یا خروج وجه نمی‌شود. برای اصلاح حسابداری باید Refund معتبر در ووکامرس ثبت شود؛ وضعیت‌های لغو/بازپرداخت در پرونده سفارش مشخص و موارد ناقص برای بررسی علامت‌گذاری می‌شوند.</li>';
        echo '<li>برای کسر موجودی، گزینه «مدیریت موجودی» باید برای محصول در ووکامرس فعال باشد و مقدار موجودی مشخص باشد.</li>';
        echo '<li>شناسه یکتا و متادیتای سفارش مانع صدور فاکتور یا ثبت پرداخت تکراری در اجرای دوباره رویداد می‌شود.</li>';
        echo '<li>اگر موجودی کافی نباشد، فاکتور در حالت پیش‌نویس باقی می‌ماند و خطا در یادداشت سفارش ثبت می‌شود؛ از بخش عملیات سفارش می‌توان همگام‌سازی را دوباره اجرا کرد.</li>';
        echo '<li>اطلاعات و قیمت فروش از ووکامرس به WBSJ ACC می‌آیند؛ قیمت خرید و بهای تمام‌شده در WBSJ ACC مستقل می‌مانند. موجودی از انبار انتخاب‌شده به ووکامرس برمی‌گردد.</li>';
        echo '<li>برای کنترل دوطرفه موجودی، مدیریت موجودی را در تنظیمات هر محصول ووکامرس فعال کنید. در کالاهای جدید، کنترل موجودی WBSJ مطابق همین وضعیت ساخته می‌شود.</li>';
        echo '<li>برای چاپ فاکتورهای سفارش آنلاین با قالب نمونه، در تنظیمات عمومی WBSJ ACC قالب پیش‌فرض «فاکتور رسمی» را انتخاب کنید؛ قالب و تنظیمات چاپ فعلی سیستم استفاده می‌شوند.</li>';
        echo '<li>برگشت کالا و اصلاح مالیات/هزینه جانبی از Refund ووکامرس همگام می‌شود. اگر گزینه بازگرداندن موجودی در ووکامرس فعال باشد، همان مقدار به انبار WBSJ بازمی‌گردد؛ در غیر این صورت سند برگشت بدون افزایش موجودی ثبت می‌شود.</li>';
        echo '<li>استرداد وجه فقط وقتی به‌عنوان خروج وجه در WBSJ ثبت می‌شود که خود ووکامرس وضعیت بازپرداخت درگاه را تأیید کرده باشد. بازپرداخت دستی، اعتبار قابل استرداد مشتری باقی می‌ماند تا در بخش برگشت‌ها تسویه شود.</li>';
        echo '<li>این اتصال فاکتور فروش داخلی WBSJ ACC را صادر می‌کند؛ ارسال صورتحساب الکترونیکی به سامانه مؤدیان، اشتراک‌ها و تبدیل نرخ ارز خارجی هنوز جزو این مرحله نیستند.</li>';
        echo '</ul></div>';
    }

    private static function settings_checkbox_row( $name, $label, $checked, $description ) {
        echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . checked( ! empty( $checked ), true, false ) . '> فعال</label><p class="description">' . esc_html( $description ) . '</p></td></tr>';
    }

    public static function save_settings() {
        if ( ! current_user_can( 'wbsj_acc_settings' ) ) {
            wp_die( esc_html__( 'شما اجازه تغییر تنظیمات را ندارید.', 'wbsj-acc' ), 403 );
        }
        check_admin_referer( 'wbsj_acc_save_woocommerce_settings' );
        $warehouse_id = absint( $_POST['warehouse_id'] ?? 0 );
        $treasury_id = absint( $_POST['treasury_account_id'] ?? 0 );
        global $wpdb;
        $valid_warehouse = $warehouse_id ? $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE id=%d AND status='active'", $warehouse_id ) ) : 0;
        if ( ! $valid_warehouse && ! empty( $_POST['enabled'] ) ) {
            self::redirect_settings( 'برای فعال‌سازی اتصال، یک انبار فعال انتخاب کنید.', 'error' );
        }
        if ( $treasury_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active'", $treasury_id ) ) ) {
            self::redirect_settings( 'حساب صندوق یا بانک انتخاب‌شده معتبر یا فعال نیست.', 'error' );
        }
        $currency_mode = sanitize_key( wp_unslash( $_POST['currency_mode'] ?? 'auto' ) );
        if ( ! in_array( $currency_mode, array( 'auto', 'rial', 'toman' ), true ) ) {
            $currency_mode = 'auto';
        }
        $settings = array(
            'enabled' => empty( $_POST['enabled'] ) ? 0 : 1,
            'sync_products' => empty( $_POST['sync_products'] ) ? 0 : 1,
            'sync_orders' => empty( $_POST['sync_orders'] ) ? 0 : 1,
            'sync_refunds' => empty( $_POST['sync_refunds'] ) ? 0 : 1,
            'sync_refund_payments' => empty( $_POST['sync_refund_payments'] ) ? 0 : 1,
            'sync_stock_to_woocommerce' => empty( $_POST['sync_stock_to_woocommerce'] ) ? 0 : 1,
            'warehouse_id' => absint( $valid_warehouse ),
            'treasury_account_id' => $treasury_id,
            'currency_mode' => $currency_mode,
        );
        update_option( self::OPTION, $settings, false );
        self::redirect_settings( 'تنظیمات اتصال ووکامرس ذخیره شد.' );
    }

    public static function bulk_sync_products() {
        if ( ! current_user_can( 'wbsj_acc_settings' ) ) {
            wp_die( esc_html__( 'شما اجازه اجرای همگام‌سازی را ندارید.', 'wbsj-acc' ), 403 );
        }
        check_admin_referer( 'wbsj_acc_wc_sync_products' );
        if ( ! class_exists( 'WooCommerce' ) ) {
            self::redirect_settings( 'ووکامرس فعال نیست.', 'error' );
        }
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_products'] ) ) {
            self::redirect_settings( 'ابتدا اتصال و همگام‌سازی محصولات را در تنظیمات فعال کنید.', 'error' );
        }
        $success = 0;
        $failed = 0;
        $offset = 0;
        $batch_size = 100;
        do {
            $ids = get_posts( array(
                'post_type' => array( 'product', 'product_variation' ),
                'post_status' => array( 'publish', 'private', 'draft' ),
                'numberposts' => $batch_size,
                'offset' => $offset,
                'orderby' => 'ID',
                'order' => 'ASC',
                'fields' => 'ids',
                'suppress_filters' => true,
            ) );
            foreach ( $ids as $product_id ) {
                $result = self::sync_product( absint( $product_id ), true, true );
                if ( is_wp_error( $result ) ) {
                    $failed++;
                    WBSJ_ACC_Services::log( 'woocommerce_product_sync_failed', 'wc_product', absint( $product_id ), $result->get_error_message() );
                } else {
                    $success++;
                }
            }
            $offset += $batch_size;
        } while ( count( $ids ) === $batch_size && $offset < 5000 );

        update_option( 'wbsj_acc_wc_last_bulk_sync', array(
            'at' => current_time( 'mysql' ),
            'success' => $success,
            'failed' => $failed,
        ), false );
        self::redirect_settings( sprintf( 'همگام‌سازی محصولات پایان یافت؛ موفق: %1$d، ناموفق: %2$d.', $success, $failed ), $failed ? 'warning' : 'success' );
    }

    private static function redirect_settings( $message, $type = 'success' ) {
        $url = add_query_arg( array( 'page' => 'wbsj-acc-woocommerce', 'wbsj_wc_notice' => $message, 'wbsj_wc_notice_type' => sanitize_key( $type ) ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    public static function on_product_created( $product_id ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_products'] ) || self::$syncing_product || self::$syncing_wc_stock ) {
            return;
        }
        $result = self::sync_product( absint( $product_id ), true, false );
        if ( is_wp_error( $result ) ) {
            WBSJ_ACC_Services::log( 'woocommerce_product_create_sync_failed', 'wc_product', absint( $product_id ), $result->get_error_message() );
        }
    }

    public static function on_product_saved( $product_id ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_products'] ) || self::$syncing_product || self::$syncing_wc_stock ) {
            return;
        }
        $result = self::sync_product( absint( $product_id ), false, false );
        if ( is_wp_error( $result ) ) {
            WBSJ_ACC_Services::log( 'woocommerce_product_sync_failed', 'wc_product', absint( $product_id ), $result->get_error_message() );
        }
    }

    public static function on_admin_product_saved( $product_id ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_products'] ) || self::$syncing_product || self::$syncing_wc_stock ) {
            return;
        }
        $result = self::sync_product( absint( $product_id ), true, false );
        if ( is_wp_error( $result ) ) {
            WBSJ_ACC_Services::log( 'woocommerce_product_stock_sync_failed', 'wc_product', absint( $product_id ), $result->get_error_message() );
        }
    }

    public static function on_rest_product_saved( $product, $request, $creating ) {
        if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
            return;
        }
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_products'] ) || self::$syncing_product || self::$syncing_wc_stock ) {
            return;
        }
        $result = self::sync_product( absint( $product->get_id() ), true, false );
        if ( is_wp_error( $result ) ) {
            WBSJ_ACC_Services::log( 'woocommerce_rest_product_sync_failed', 'wc_product', absint( $product->get_id() ), $result->get_error_message() );
        }
    }

    /**
     * Create/update the WBSJ catalogue record for a WooCommerce product.
     * Variations using their parent's shared stock point to the parent record;
     * individually stock-managed variations get their own inventory record.
     */
    public static function sync_product( $wc_product_id, $sync_stock = false, $force = false, $currency_mode_override = null ) {
        global $wpdb;
        if ( ! function_exists( 'wc_get_product' ) ) {
            return new WP_Error( 'woocommerce_unavailable', 'ووکامرس در دسترس نیست.' );
        }
        $settings = self::settings();
        if ( ! $force && ( empty( $settings['enabled'] ) || empty( $settings['sync_products'] ) ) ) {
            return new WP_Error( 'woocommerce_product_sync_disabled', 'همگام‌سازی محصولات ووکامرس فعال نیست.' );
        }
        if ( self::$syncing_product ) {
            return new WP_Error( 'woocommerce_sync_reentry', 'از همگام‌سازی تودرتوی محصول جلوگیری شد.' );
        }
        $wc_product = wc_get_product( absint( $wc_product_id ) );
        if ( ! $wc_product ) {
            return new WP_Error( 'woocommerce_product_missing', 'محصول ووکامرس پیدا نشد.' );
        }
        $source_product = $wc_product;
        if ( $wc_product->is_type( 'variation' ) ) {
            $parent = wc_get_product( $wc_product->get_parent_id() );
            if ( $parent && ! $wc_product->managing_stock() ) {
                $source_product = $parent;
            }
        }
        $source_id = absint( $source_product->get_id() );
        $mapped_id = absint( get_post_meta( $source_id, self::PRODUCT_META, true ) );
        $sku = trim( (string) $source_product->get_sku() );
        if ( '' === $sku ) {
            $sku = 'WC-' . $source_id;
        }
        $products_table = WBSJ_ACC_Database::table( 'products' );
        $existing = $mapped_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $products_table WHERE id=%d", $mapped_id ) ) : null;
        if ( ! $existing ) {
            $sku_matches = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $products_table WHERE sku=%s ORDER BY id ASC LIMIT 2", $sku ) );
            if ( count( (array) $sku_matches ) > 1 ) {
                return new WP_Error( 'woocommerce_sku_ambiguous', 'کد SKU «' . $sku . '» در انبار WBSJ ACC تکراری است؛ ابتدا کالاهای تکراری را تعیین تکلیف کنید.' );
            }
            if ( ! empty( $sku_matches[0] ) ) {
                $existing = $sku_matches[0];
                $mapped_id = absint( $existing->id );
            }
        }

        $currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
        if ( $source_product->is_type( 'variable' ) && method_exists( $source_product, 'get_variation_price' ) ) {
            $price = $source_product->get_variation_price( 'min', false );
        } else {
            $price = $wc_product->get_price();
        }
        $sale_price = '' === (string) $price ? 0 : self::amount_to_rial( $price, $currency, $currency_mode_override );
        if ( is_wp_error( $sale_price ) ) {
            return $sale_price;
        }
        $barcode = self::product_barcode( $source_product );
        $category_name = self::product_category_name( $source_product );
        $name = self::product_display_name( $wc_product, $source_product );
        $manages_stock = (bool) $source_product->managing_stock();
        $stock_qty = $manages_stock ? $source_product->get_stock_quantity() : null;
        $data = array(
            'sku' => $sku,
            'barcode' => $barcode,
            'name' => $name,
            'category' => $category_name,
            'brand' => sanitize_text_field( (string) $source_product->get_meta( '_product_brand', true ) ),
            'model' => '',
            'unit' => sanitize_text_field( (string) $source_product->get_meta( '_wbsj_acc_unit', true ) ) ?: 'عدد',
            'purchase_price' => $existing ? absint( $existing->purchase_price ) : 0,
            'partner_price' => $existing ? absint( $existing->partner_price ) : 0,
            'wholesale_price' => $existing ? absint( $existing->wholesale_price ) : 0,
            'sale_price' => absint( $sale_price ),
            'min_stock' => $existing ? $existing->min_stock : 0,
            'track_stock' => $manages_stock ? 1 : ( $existing ? absint( $existing->track_stock ) : 0 ),
            'unlimited_stock' => $manages_stock ? 0 : ( $existing ? absint( $existing->unlimited_stock ) : 1 ),
            'is_service' => 0,
            'is_bundle' => 0,
            'warranty_months' => $existing ? absint( $existing->warranty_months ) : 0,
            'tax_percent' => 0,
        );

        self::$syncing_product = true;
        try {
            $saved_id = WBSJ_ACC_Services::save_product( $data, $mapped_id );
        } finally {
            self::$syncing_product = false;
        }
        if ( is_wp_error( $saved_id ) ) {
            return $saved_id;
        }
        $saved_id = absint( $saved_id );
        $wpdb->update( $products_table, array( 'status' => 'active' ), array( 'id' => $saved_id ) );
        update_post_meta( $source_id, self::PRODUCT_META, $saved_id );
        if ( $source_id !== absint( $wc_product_id ) ) {
            update_post_meta( absint( $wc_product_id ), self::PRODUCT_META, $saved_id );
        }
        $image_id = absint( $source_product->get_image_id() );
        if ( $image_id ) {
            $wpdb->update( $products_table, array( 'image_id' => $image_id ), array( 'id' => $saved_id ) );
        }

        if ( $sync_stock && $manages_stock && null !== $stock_qty && '' !== (string) $stock_qty ) {
            $stock_result = self::sync_stock_to_wbsj( $saved_id, $stock_qty, $settings['warehouse_id'], 'همگام‌سازی موجودی محصول از ووکامرس #' . $source_id );
            if ( is_wp_error( $stock_result ) ) {
                return $stock_result;
            }
        }
        WBSJ_ACC_Services::log( 'woocommerce_product_synced', 'product', $saved_id, 'WooCommerce product #' . $source_id );
        return $saved_id;
    }

    private static function product_display_name( $requested_product, $source_product ) {
        $name = (string) $source_product->get_name();
        if ( $requested_product && $requested_product->is_type( 'variation' ) && $requested_product->managing_stock() ) {
            $variation = function_exists( 'wc_get_formatted_variation' ) ? wp_strip_all_tags( wc_get_formatted_variation( $requested_product, true, false, true ) ) : '';
            if ( '' !== trim( $variation ) ) {
                $name .= ' - ' . $variation;
            }
        }
        return function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( $name ), 0, 190 ) : substr( sanitize_text_field( $name ), 0, 190 );
    }

    private static function product_category_name( $product ) {
        $names = array();
        foreach ( (array) $product->get_category_ids() as $term_id ) {
            $term = get_term( absint( $term_id ), 'product_cat' );
            if ( $term && ! is_wp_error( $term ) ) {
                $names[] = $term->name;
            }
        }
        return sanitize_text_field( implode( '، ', $names ) );
    }

    private static function product_barcode( $product ) {
        foreach ( array( '_barcode', 'barcode', '_alg_ean', '_ywbc_barcode', '_wpm_gtin_code', '_gtin' ) as $key ) {
            $value = $product->get_meta( $key, true );
            if ( is_scalar( $value ) && '' !== trim( (string) $value ) ) {
                return sanitize_text_field( (string) $value );
            }
        }
        return '';
    }

    private static function sync_stock_to_wbsj( $product_id, $quantity, $warehouse_id, $note ) {
        global $wpdb;
        $product_id = absint( $product_id );
        $warehouse_id = absint( $warehouse_id );
        $quantity = self::normalize_quantity( $quantity );
        if ( ! $product_id || ! $warehouse_id || null === $quantity || (float) $quantity < 0 ) {
            return new WP_Error( 'woocommerce_stock_quantity_invalid', 'مقدار موجودی ووکامرس یا انبار متصل معتبر نیست.' );
        }
        $product = $wpdb->get_row( $wpdb->prepare( 'SELECT id,track_stock,purchase_price FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s', $product_id, 'active' ) );
        if ( ! $product || empty( $product->track_stock ) ) {
            return true;
        }
        $stock_table = WBSJ_ACC_Database::table( 'stock' );
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT quantity,average_cost FROM $stock_table WHERE warehouse_id=%d AND product_id=%d", $warehouse_id, $product_id ) );
        if ( $row && self::quantity_milli( $row->quantity ) === self::quantity_milli( $quantity ) ) {
            return true;
        }
        $cost = $row ? absint( $row->average_cost ) : absint( $product->purchase_price );
        return WBSJ_ACC_Inventory::create_document(
            array(
                'document_type' => 'count',
                'warehouse_id' => $warehouse_id,
                'document_date' => current_time( 'Y-m-d' ),
                'note' => sanitize_textarea_field( $note ),
            ),
            array( array( 'product_id' => $product_id, 'quantity' => $quantity, 'unit_cost' => $cost ) )
        );
    }

    private static function normalize_quantity( $value ) {
        if ( ! is_scalar( $value ) ) {
            return null;
        }
        $value = strtr( trim( (string) $value ), array( '٫' => '.', ',' => '.', '٬' => '' ) );
        if ( ! preg_match( '/^\d+(?:\.\d{1,6})?$/', $value ) ) {
            return null;
        }
        return number_format( (float) $value, 3, '.', '' );
    }

    private static function quantity_milli( $value ) {
        $parts = explode( '.', (string) $value, 2 );
        return ( absint( $parts[0] ?? 0 ) * 1000 ) + absint( str_pad( substr( $parts[1] ?? '', 0, 3 ), 3, '0' ) );
    }

    private static function resolved_currency_mode( $currency, $configured_mode = 'auto' ) {
        if ( in_array( $configured_mode, array( 'rial', 'toman' ), true ) ) {
            return $configured_mode;
        }
        $currency = strtoupper( (string) $currency );
        if ( in_array( $currency, array( 'IRR', 'RIAL', 'RIYAL' ), true ) ) {
            return 'rial';
        }
        if ( in_array( $currency, array( 'IRT', 'TOMAN', 'TOM' ), true ) ) {
            return 'toman';
        }
        return new WP_Error( 'woocommerce_currency_unsupported', 'کد ارز ووکامرس (' . $currency . ') در حالت خودکار قابل تبدیل نیست. در تنظیمات اتصال، واحد ریال یا تومان را مشخص کنید؛ نرخ ارز خارجی به‌صورت خودکار حدس زده نمی‌شود.' );
    }

    /** Convert a WooCommerce monetary value to canonical WBSJ ACC Rials. */
    public static function amount_to_rial( $value, $currency = '', $mode_override = null ) {
        if ( is_array( $value ) || is_object( $value ) || null === $value ) {
            return new WP_Error( 'woocommerce_amount_invalid', 'مبلغ ووکامرس معتبر نیست.' );
        }
        $value = strtr( trim( (string) $value ), array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٬' => '', ',' => '', ' ' => '',
        ) );
        if ( '' === $value ) {
            return 0;
        }
        if ( ! preg_match( '/^\+?\d{1,18}(?:\.\d{1,6})?$/', $value ) ) {
            return new WP_Error( 'woocommerce_amount_invalid', 'مبلغ ووکامرس عددی معتبر و غیرمنفی نیست.' );
        }
        $settings = self::settings();
        $mode = in_array( $mode_override, array( 'rial', 'toman' ), true ) ? $mode_override : $settings['currency_mode'];
        if ( 'auto' === $mode ) {
            $currency = strtoupper( (string) $currency );
            if ( in_array( $currency, array( 'IRR', 'RIAL', 'RIYAL' ), true ) ) {
                $mode = 'rial';
            } elseif ( in_array( $currency, array( 'IRT', 'TOMAN', 'TOM' ), true ) ) {
                $mode = 'toman';
            } else {
                return new WP_Error( 'woocommerce_currency_unsupported', 'کد ارز ووکامرس (' . $currency . ') در حالت خودکار قابل تبدیل نیست. در تنظیمات اتصال، واحد ریال یا تومان را مشخص کنید؛ نرخ ارز خارجی به‌صورت خودکار حدس زده نمی‌شود.' );
            }
        }
        $parts = explode( '.', ltrim( $value, '+' ), 2 );
        $whole = (int) $parts[0];
        $fraction = str_pad( substr( $parts[1] ?? '', 0, 2 ), 2, '0' );
        if ( 'toman' === $mode ) {
            $tenths = (int) $fraction[0] + ( (int) $fraction[1] >= 5 ? 1 : 0 );
            if ( $tenths >= 10 ) {
                $whole++;
                $tenths = 0;
            }
            return ( $whole * 10 ) + $tenths;
        }
        return $whole + ( (int) $fraction[0] >= 5 ? 1 : 0 );
    }

    private static function resolve_customer( $order ) {
        global $wpdb;
        $stored_customer_id = absint( $order->get_meta( self::ORDER_CUSTOMER_META, true ) );
        if ( $stored_customer_id ) {
            $stored_active = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'customers' ) . " WHERE id=%d AND status='active'", $stored_customer_id ) );
            if ( $stored_active ) {
                return $stored_customer_id;
            }
        }
        $billing = $order->get_address( 'billing' );
        $first = sanitize_text_field( $billing['first_name'] ?? '' );
        $last = sanitize_text_field( $billing['last_name'] ?? '' );
        $company = sanitize_text_field( $billing['company'] ?? '' );
        $name = trim( $first . ' ' . $last );
        $email = sanitize_email( $billing['email'] ?? '' );
        $phone = sanitize_text_field( $billing['phone'] ?? '' );
        $customer_table = WBSJ_ACC_Database::table( 'customers' );
        $customer = null;
        if ( $email ) {
            $customer = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $customer_table WHERE email=%s AND status='active' ORDER BY id ASC LIMIT 1", $email ) );
        }
        if ( ! $customer && $phone ) {
            $customer = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $customer_table WHERE phone=%s AND status='active' ORDER BY id ASC LIMIT 1", $phone ) );
        }
        if ( '' === $name ) {
            $name = $company ?: ( $customer ? (string) $customer->name : 'مشتری سفارش ووکامرس ' . $order->get_order_number() );
        }
        $address = trim( sanitize_text_field( $billing['address_1'] ?? '' ) . ' ' . sanitize_text_field( $billing['address_2'] ?? '' ) );
        $national_id = sanitize_text_field( $order->get_meta( '_billing_national_id', true ) ?: $order->get_meta( 'billing_national_id', true ) );
        $data = array(
            'name' => $name,
            'phone' => ( '' !== $phone ) ? $phone : ( $customer ? (string) $customer->phone : '' ),
            'email' => ( '' !== $email ) ? $email : ( $customer ? (string) $customer->email : '' ),
            'company_name' => ( '' !== $company ) ? $company : ( $customer ? (string) ( $customer->company_name ?? '' ) : '' ),
            'address' => ( '' !== $address ) ? $address : ( $customer ? (string) $customer->address : '' ),
            'postal_code' => sanitize_text_field( $billing['postcode'] ?? '' ) ?: ( $customer ? (string) ( $customer->postal_code ?? '' ) : '' ),
            'national_id' => ( '' !== $national_id ) ? $national_id : ( $customer ? (string) $customer->national_id : '' ),
            'landline' => $customer ? (string) ( $customer->landline ?? '' ) : '',
            'group_name' => $customer ? (string) ( $customer->group_name ?? '' ) : '',
            'customer_type' => $customer ? (string) $customer->customer_type : 'normal',
            'credit_limit' => $customer ? absint( $customer->credit_limit ?? 0 ) : 0,
            'discount_percent' => $customer ? (float) ( $customer->discount_percent ?? 0 ) : 0,
            'bank_details' => $customer ? (string) ( $customer->bank_details ?? '' ) : '',
            'notes' => $customer ? (string) $customer->notes : 'ثبت از سفارش ووکامرس #' . $order->get_order_number(),
        );
        $customer_id = WBSJ_ACC_Services::save_contact( 'customer', $data, $customer ? absint( $customer->id ) : 0 );
        if ( ! is_wp_error( $customer_id ) ) {
            $order->update_meta_data( self::ORDER_CUSTOMER_META, absint( $customer_id ) );
            $order->save();
        }
        return $customer_id;
    }

    /**
     * Capture WooCommerce coupon details for audit/display only. The order line
     * totals already include coupon discounts, so these values must never be
     * subtracted from the WBSJ invoice a second time.
     */
    private static function build_coupon_summary( $order, $currency_mode ) {
        $codes = array();
        if ( method_exists( $order, 'get_coupon_codes' ) ) {
            foreach ( (array) $order->get_coupon_codes() as $code ) {
                $code = sanitize_text_field( (string) $code );
                if ( '' !== $code ) {
                    $codes[] = $code;
                }
            }
        }
        $codes = array_values( array_unique( $codes ) );
        $currency = method_exists( $order, 'get_currency' ) ? (string) $order->get_currency() : '';
        $discount = method_exists( $order, 'get_discount_total' ) ? $order->get_discount_total() : 0;
        $discount_tax = method_exists( $order, 'get_discount_tax' ) ? $order->get_discount_tax() : 0;
        $discount_rial = self::amount_to_rial( $discount, $currency, $currency_mode );
        $discount_tax_rial = self::amount_to_rial( $discount_tax, $currency, $currency_mode );
        if ( is_wp_error( $discount_rial ) || is_wp_error( $discount_tax_rial ) ) {
            return is_wp_error( $discount_rial ) ? $discount_rial : $discount_tax_rial;
        }
        return array(
            'codes' => array_slice( $codes, 0, 30 ),
            'discount_rial' => absint( $discount_rial ),
            'discount_tax_rial' => absint( $discount_tax_rial ),
            'currency' => sanitize_text_field( $currency ),
            'captured_at' => current_time( 'mysql' ),
            'accounting_note' => 'صرفاً اطلاعاتی؛ تخفیف در جمع ردیف‌های سفارش لحاظ شده است.',
        );
    }

    public static function on_order_paid( $order_id, $transaction_id = '' ) {
        $order = wc_get_order( absint( $order_id ) );
        if ( $order ) {
            self::sync_paid_order( $order );
        }
    }

    public static function on_order_status_paid( $order_id, $order = null ) {
        if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'is_paid' ) ) {
            $order = wc_get_order( absint( $order_id ) );
        }
        if ( $order && method_exists( $order, 'get_status' ) && ! in_array( $order->get_status(), array( 'cancelled', 'refunded' ), true ) ) {
            // A deliberately re-opened order may become payable again. Clear only
            // the terminal review marker; accounting documents remain untouched.
            $terminal_state = (string) $order->get_meta( self::ORDER_TERMINAL_STATE_META, true );
            if ( $terminal_state ) {
                $order->delete_meta_data( self::ORDER_TERMINAL_STATE_META );
                $order->delete_meta_data( self::ORDER_TERMINAL_NOTE_HASH_META );
                $sync_state = (string) $order->get_meta( self::ORDER_STATUS_META, true );
                if ( 0 === strpos( $sync_state, 'cancelled_' ) || 0 === strpos( $sync_state, 'refunded_' ) ) {
                    $order->delete_meta_data( self::ORDER_STATUS_META );
                    $order->delete_meta_data( self::ORDER_ERROR_META );
                }
                $order->save();
            }
        }
        // Status-transition hooks can fire before WooCommerce's stock-reduction
        // callback. Defer this fallback so the payment_complete hook remains the
        // primary post-stock-reduction trigger and stock is never deducted twice.
        if ( $order && $order->is_paid() && $order->get_date_paid() && function_exists( 'wp_schedule_single_event' ) ) {
            wp_schedule_single_event( time() + 30, 'wbsj_acc_wc_deferred_order_paid', array( absint( $order->get_id() ) ) );
        }
    }

    public static function on_order_cancelled( $order_id, $order = null ) {
        return self::reconcile_terminal_order( $order_id, $order, 'cancelled' );
    }

    public static function on_order_refunded_status( $order_id, $order = null ) {
        return self::reconcile_terminal_order( $order_id, $order, 'refunded' );
    }

    /**
     * Track terminal WooCommerce order states without silently reversing a paid
     * invoice. Stock and money are reversed only by the explicit Refund workflow.
     */
    private static function reconcile_terminal_order( $order_id, $order, $terminal_status ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) ) {
            return false;
        }
        if ( ! $order || ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) ) {
            $order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $order_id ) ) : false;
        }
        if ( ! $order || ! method_exists( $order, 'update_meta_data' ) ) {
            return false;
        }

        $invoice_id = absint( $order->get_meta( self::ORDER_INVOICE_META, true ) );
        $total = method_exists( $order, 'get_total' ) ? (float) $order->get_total() : 0.0;
        $refunded = method_exists( $order, 'get_total_refunded' ) ? (float) $order->get_total_refunded() : 0.0;
        $total_minor = (int) round( max( 0, $total ) * 100 );
        $refunded_minor = (int) round( max( 0, $refunded ) * 100 );
        $fully_refunded = $total_minor > 0 && $refunded_minor >= $total_minor;

        if ( ! $invoice_id ) {
            $state = ( 'refunded' === $terminal_status ) ? 'refunded_before_invoice' : 'cancelled_before_invoice';
            $message = ( 'refunded' === $terminal_status )
                ? 'سفارش پیش از صدور فاکتور در ووکامرس بازپرداخت‌شده شده است؛ هیچ فاکتور یا سند انباری در WBSJ ACC ایجاد نشد.'
                : 'سفارش پیش از صدور فاکتور لغو شده است؛ هیچ فاکتور، دریافت وجه یا تغییر موجودی در WBSJ ACC ایجاد نشد.';
        } elseif ( $fully_refunded ) {
            $refunds = method_exists( $order, 'get_refunds' ) ? (array) $order->get_refunds() : array();
            $all_returns_recorded = ! empty( $refunds );
            foreach ( $refunds as $refund ) {
                if ( ! is_object( $refund ) || ! method_exists( $refund, 'get_meta' ) ) {
                    $all_returns_recorded = false;
                    break;
                }
                $refund_state = (string) $refund->get_meta( self::REFUND_STATUS_META, true );
                if ( ! in_array( $refund_state, array( 'synced', 'return_posted' ), true ) ) {
                    $all_returns_recorded = false;
                    break;
                }
            }
            $state = $all_returns_recorded ? 'refunded_fully_recorded' : 'refunded_fully_pending_sync';
            $message = $all_returns_recorded
                ? 'سفارش به‌طور کامل در ووکامرس بازپرداخت شده و اسناد برگشت متناظر در WBSJ ACC ثبت شده‌اند. وضعیت تسویه اعتبار مشتری/استرداد وجه را در پرونده برگشت بررسی کنید.'
                : 'ووکامرس سفارش را کاملاً بازپرداخت‌شده اعلام کرده است، اما همه اسناد برگشت در WBSJ ACC تأیید نشده‌اند؛ همگام‌سازی Refundها را بررسی و در صورت نیاز تکرار کنید.';
        } elseif ( $refunded_minor > 0 ) {
            $state = ( 'refunded' === $terminal_status ) ? 'refunded_partial_review' : 'cancelled_partial_refund_review';
            $message = ( 'refunded' === $terminal_status )
                ? 'وضعیت سفارش در ووکامرس بازپرداخت‌شده است اما مبلغ Refund ثبت‌شده کمتر از مبلغ سفارش است؛ اختلاف و مانده حساب را بررسی کنید.'
                : 'سفارش پس از صدور فاکتور لغو شده اما بازپرداخت ووکامرس جزئی است؛ مانده سفارش و تکلیف برگشت کامل را بررسی کنید. موجودی یا وجه به‌صورت خودکار و خارج از Refund تغییر نمی‌کند.';
        } else {
            $state = ( 'refunded' === $terminal_status ) ? 'refunded_status_without_refund_review' : 'cancelled_after_invoice_review';
            $message = ( 'refunded' === $terminal_status )
                ? 'وضعیت سفارش در ووکامرس «بازپرداخت‌شده» است اما مبلغ Refund قابل تشخیصی ثبت نشده؛ فاکتور و حساب‌ها دست‌نخورده باقی مانده و بررسی دستی لازم است.'
                : 'سفارش پس از صدور فاکتور لغو شده است. لغو سفارش به‌تنهایی فاکتور، دریافت وجه یا موجودی را معکوس نمی‌کند؛ برای اصلاح حسابداری Refund معتبر ثبت کنید.';
        }

        $order->update_meta_data( self::ORDER_TERMINAL_STATE_META, $state );
        $order->update_meta_data( self::ORDER_STATUS_META, $state );
        if ( false !== strpos( $state, 'review' ) || false !== strpos( $state, 'pending_sync' ) ) {
            $order->update_meta_data( self::ORDER_ERROR_META, $message );
        } else {
            $order->delete_meta_data( self::ORDER_ERROR_META );
        }
        $note_hash = hash( 'sha256', $state . '|' . $invoice_id . '|' . $refunded_minor );
        $previous_hash = (string) $order->get_meta( self::ORDER_TERMINAL_NOTE_HASH_META, true );
        if ( $note_hash !== $previous_hash && method_exists( $order, 'add_order_note' ) ) {
            $order->add_order_note( 'وضعیت اتصال WBSJ ACC: ' . $message );
            $order->update_meta_data( self::ORDER_TERMINAL_NOTE_HASH_META, $note_hash );
        }
        $order->save();
        if ( class_exists( 'WBSJ_ACC_Services' ) ) {
            WBSJ_ACC_Services::log( 'woocommerce_order_terminal_state', 'wc_order', absint( $order->get_id() ), $state . ' — ' . $message );
        }
        return $state;
    }

    public static function process_deferred_paid_order( $order_id ) {
        $order = function_exists( 'wc_get_order' ) ? wc_get_order( absint( $order_id ) ) : false;
        if ( $order && $order->is_paid() && $order->get_date_paid() ) {
            self::sync_paid_order( $order );
        }
    }

    private static function sync_paid_order( $order ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_orders'] ) ) {
            return new WP_Error( 'woocommerce_order_sync_disabled', 'صدور خودکار فاکتور سفارش‌های ووکامرس فعال نیست.' );
        }
        if ( ! is_object( $order ) || ! method_exists( $order, 'is_paid' ) || ! $order->is_paid() ) {
            return new WP_Error( 'woocommerce_order_not_paid', 'سفارش ووکامرس هنوز پرداخت‌شده نیست.' );
        }
        if ( method_exists( $order, 'get_status' ) && in_array( $order->get_status(), array( 'cancelled', 'refunded' ), true ) ) {
            return new WP_Error( 'woocommerce_order_terminal', 'سفارش لغو یا بازپرداخت‌شده است؛ صدور/همگام‌سازی مجدد فاکتور متوقف شد. برای اصلاح مالی و موجودی، Refund متناظر را بررسی کنید.' );
        }
        if ( ! WBSJ_ACC_Database::transactional_storage_ready() ) {
            return self::order_sync_error( $order, 'ذخیره‌سازی تراکنشی دیتابیس WBSJ ACC آماده نیست؛ فاکتور صادر نشد.' );
        }
        $order_warehouse_id = absint( $order->get_meta( self::ORDER_WAREHOUSE_META, true ) );
        if ( ! $order_warehouse_id ) {
            $order_warehouse_id = absint( $settings['warehouse_id'] );
            if ( $order_warehouse_id ) {
                $order->update_meta_data( self::ORDER_WAREHOUSE_META, $order_warehouse_id );
            }
        }
        if ( ! $order_warehouse_id ) {
            return self::order_sync_error( $order, 'برای اتصال ووکامرس، انبار فعال انتخاب نشده است.' );
        }
        $order_currency_mode = (string) $order->get_meta( self::ORDER_CURRENCY_MODE_META, true );
        if ( ! in_array( $order_currency_mode, array( 'rial', 'toman' ), true ) ) {
            $order_currency_mode = self::resolved_currency_mode( $order->get_currency(), $settings['currency_mode'] );
            if ( is_wp_error( $order_currency_mode ) ) {
                return self::order_sync_error( $order, $order_currency_mode->get_error_message() );
            }
            $order->update_meta_data( self::ORDER_CURRENCY_MODE_META, $order_currency_mode );
        }
        $coupon_summary = self::build_coupon_summary( $order, $order_currency_mode );
        if ( is_wp_error( $coupon_summary ) ) {
            return self::order_sync_error( $order, $coupon_summary->get_error_message() );
        }
        $order->update_meta_data( self::ORDER_COUPON_SUMMARY_META, $coupon_summary );
        $order->save();

        $order_id = absint( $order->get_id() );
        $invoice_id = absint( $order->get_meta( self::ORDER_INVOICE_META, true ) );
        $invoice_uuid = (string) $order->get_meta( self::ORDER_INVOICE_UUID_META, true );
        if ( ! $invoice_uuid ) {
            $invoice_uuid = wp_generate_uuid4();
            $order->update_meta_data( self::ORDER_INVOICE_UUID_META, $invoice_uuid );
            $order->save();
        }

        global $wpdb;
        $invoice = $invoice_id ? $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $invoice_id ) ) : null;
        if ( ! $invoice ) {
            $customer_id = self::resolve_customer( $order );
            if ( is_wp_error( $customer_id ) ) {
                return self::order_sync_error( $order, 'ثبت مشتری سفارش ناموفق بود: ' . $customer_id->get_error_message() );
            }
            $items = array();
            $line_net_total = 0;
            foreach ( $order->get_items( 'line_item' ) as $order_item_id => $order_item ) {
                $wc_product = $order_item->get_product();
                if ( ! $wc_product ) {
                    return self::order_sync_error( $order, 'محصول یکی از ردیف‌های سفارش در ووکامرس پیدا نشد: ' . $order_item->get_name() );
                }
                $inventory_wc_product = self::inventory_source_product( $wc_product );
                $wbsj_product_id = absint( $order_item->get_meta( '_wbsj_acc_product_id', true ) );
                if ( ! $wbsj_product_id ) {
                    $wbsj_product_id = absint( get_post_meta( $inventory_wc_product->get_id(), self::PRODUCT_META, true ) );
                }
                if ( ! $wbsj_product_id ) {
                    $wbsj_product_id = self::sync_product( $wc_product->get_id(), false, true, $order_currency_mode );
                    if ( is_wp_error( $wbsj_product_id ) ) {
                        return self::order_sync_error( $order, 'همگام‌سازی محصول «' . $order_item->get_name() . '» ناموفق بود: ' . $wbsj_product_id->get_error_message() );
                    }
                }
                $snapshot_name = (string) $order_item->get_meta( '_wbsj_acc_snapshot_product_name', true );
                $snapshot_sku = (string) $order_item->get_meta( '_wbsj_acc_snapshot_sku', true );
                if ( '' === $snapshot_name ) {
                    $snapshot_name = sanitize_text_field( $order_item->get_name() );
                    $order_item->update_meta_data( '_wbsj_acc_snapshot_product_name', $snapshot_name );
                }
                if ( '' === $snapshot_sku ) {
                    $snapshot_sku = sanitize_text_field( (string) $wc_product->get_sku() );
                    $order_item->update_meta_data( '_wbsj_acc_snapshot_sku', $snapshot_sku );
                }
                $order_item->update_meta_data( '_wbsj_acc_product_id', absint( $wbsj_product_id ) );
                $order_item->save();
                $quantity_milli = (int) round( (float) $order_item->get_quantity() * 1000 );
                if ( $quantity_milli <= 0 ) {
                    continue;
                }
                $currency = $order->get_currency();
                $gross = self::amount_to_rial( $order_item->get_subtotal(), $currency, $order_currency_mode );
                $net = self::amount_to_rial( $order_item->get_total(), $currency, $order_currency_mode );
                if ( is_wp_error( $gross ) || is_wp_error( $net ) ) {
                    $error = is_wp_error( $gross ) ? $gross : $net;
                    return self::order_sync_error( $order, $error->get_error_message() );
                }
                $gross = max( absint( $gross ), absint( $net ) );
                $unit_price = intdiv( ( $gross * 1000 ) + $quantity_milli - 1, $quantity_milli );
                $calculated_gross = intdiv( ( $unit_price * $quantity_milli ) + 500, 1000 );
                while ( $calculated_gross < $net ) {
                    $unit_price++;
                    $calculated_gross = intdiv( ( $unit_price * $quantity_milli ) + 500, 1000 );
                }
                $line_discount = min( $calculated_gross, max( 0, $calculated_gross - absint( $net ) ) );
                $line_net = $calculated_gross - $line_discount;
                $line_net_total += $line_net;
                $quantity = intdiv( $quantity_milli, 1000 ) . '.' . str_pad( (string) ( $quantity_milli % 1000 ), 3, '0', STR_PAD_LEFT );
                $items[] = array(
                    'product_id' => $wbsj_product_id,
                    'quantity' => $quantity,
                    'unit_price' => $unit_price,
                    'discount' => $line_discount,
                    'product_name' => $snapshot_name,
                    'sku' => $snapshot_sku,
                    '_wc_order_item_id' => absint( $order_item_id ),
                );
            }
            if ( empty( $items ) ) {
                return self::order_sync_error( $order, 'سفارش هیچ ردیف کالای قابل صدوری ندارد.' );
            }
            $currency = $order->get_currency();
            $tax = self::amount_to_rial( $order->get_total_tax(), $currency, $order_currency_mode );
            $target_total = self::amount_to_rial( $order->get_total(), $currency, $order_currency_mode );
            if ( is_wp_error( $tax ) || is_wp_error( $target_total ) ) {
                $error = is_wp_error( $tax ) ? $tax : $target_total;
                return self::order_sync_error( $order, $error->get_error_message() );
            }
            $residual = (int) $target_total - $line_net_total - (int) $tax;
            $global_discount = max( 0, 0 - $residual );
            $shipping_and_fees = max( 0, $residual );
            if ( $global_discount > $line_net_total ) {
                return self::order_sync_error( $order, 'تخفیف و جمع سفارش با ساختار فاکتور WBSJ ACC قابل تطبیق نیست.' );
            }
            $paid_date = $order->get_date_paid();
            $invoice_date = $paid_date ? $paid_date->date( 'Y-m-d' ) : current_time( 'Y-m-d' );
            $notes = 'فروش آنلاین از طریق WooCommerce — سفارش #' . $order->get_order_number();
            if ( $order->get_payment_method_title() ) {
                $notes .= ' — روش پرداخت: ' . sanitize_text_field( $order->get_payment_method_title() );
            }
            if ( ! empty( $coupon_summary['codes'] ) ) {
                $notes .= ' — کدهای تخفیف: ' . implode( '، ', $coupon_summary['codes'] );
            }
            if ( ! empty( $coupon_summary['discount_rial'] ) ) {
                $notes .= ' — تخفیف ثبت‌شده ووکامرس: ' . number_format_i18n( absint( $coupon_summary['discount_rial'] ) ) . ' ریال';
            }
            if ( ! empty( $coupon_summary['discount_tax_rial'] ) ) {
                $notes .= ' — مالیات تخفیف: ' . number_format_i18n( absint( $coupon_summary['discount_tax_rial'] ) ) . ' ریال';
            }
            $invoice_id = WBSJ_ACC_Services::save_invoice(
                array(
                    'type' => 'sale',
                    'party_id' => absint( $customer_id ),
                    'warehouse_id' => $order_warehouse_id,
                    'invoice_date' => $invoice_date,
                    'discount' => $global_discount,
                    'tax' => absint( $tax ),
                    'shipping' => $shipping_and_fees,
                    'deduct_stock' => 1,
                    'notes' => $notes,
                    'request_token' => $invoice_uuid,
                ),
                $items
            );
            if ( is_wp_error( $invoice_id ) ) {
                return self::order_sync_error( $order, 'ایجاد فاکتور فروش ناموفق بود: ' . $invoice_id->get_error_message() );
            }
            $invoice_id = absint( $invoice_id );
            $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $invoice_id ) );
            if ( ! $invoice || (int) $invoice->total !== (int) $target_total ) {
                return self::order_sync_error( $order, 'مبلغ نهایی فاکتور با مبلغ سفارش ووکامرس یکسان نشد؛ برای جلوگیری از ثبت مغایرت، فاکتور قطعی نشد.' );
            }
            $order->update_meta_data( self::ORDER_INVOICE_META, $invoice_id );
            $order->save();
        }

        if ( ! $invoice ) {
            return self::order_sync_error( $order, 'فاکتور متناظر با سفارش ووکامرس پیدا نشد.' );
        }
        self::map_order_items_to_invoice( $order, $invoice_id );
        if ( 'draft' === $invoice->status ) {
            $issued = WBSJ_ACC_Services::issue_invoice( $invoice_id );
            if ( is_wp_error( $issued ) ) {
                self::sync_order_products_stock_back( $order );
                return self::order_sync_error( $order, 'قطعی‌سازی فاکتور یا کسر موجودی ناموفق بود: ' . $issued->get_error_message() );
            }
            $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $invoice_id ) );
        }
        if ( ! $invoice || 'issued' !== $invoice->status ) {
            return self::order_sync_error( $order, 'وضعیت فاکتور متناظر با سفارش معتبر نیست.' );
        }

        if ( (int) $invoice->due > 0 ) {
            $payment_uuid = (string) $order->get_meta( self::ORDER_PAYMENT_UUID_META, true );
            if ( ! $payment_uuid ) {
                $payment_uuid = wp_generate_uuid4();
                $order->update_meta_data( self::ORDER_PAYMENT_UUID_META, $payment_uuid );
                $order->save();
            }
            $request_key = hash( 'sha256', strtolower( trim( $payment_uuid ) ) );
            $existing_payment = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'payments' ) . ' WHERE request_key=%s LIMIT 1', $request_key ) );
            if ( ! $existing_payment ) {
                $gateway = strtolower( (string) $order->get_payment_method() );
                $method = self::payment_method( $gateway );
                $paid_date = $order->get_date_paid();
                $payment_date = $paid_date ? $paid_date->date( 'Y-m-d' ) : current_time( 'Y-m-d' );
                $payment_result = WBSJ_ACC_Services::add_payment( array(
                    'invoice_id' => $invoice_id,
                    'amount' => absint( $invoice->due ),
                    'payment_date' => $payment_date,
                    'method' => $method,
                    'treasury_account_id' => absint( $settings['treasury_account_id'] ),
                    'account_title' => sanitize_text_field( $order->get_payment_method_title() ),
                    'tracking_code' => sanitize_text_field( (string) $order->get_transaction_id() ),
                    'request_token' => $payment_uuid,
                    'notes' => 'دریافت خودکار بابت سفارش ووکامرس #' . $order->get_order_number(),
                ) );
                if ( is_wp_error( $payment_result ) ) {
                    return self::order_sync_error( $order, 'ثبت دریافت وجه سفارش ناموفق بود: ' . $payment_result->get_error_message() );
                }
            }
        }

        $fresh_invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT invoice_no,paid,due FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $invoice_id ) );
        if ( ! $fresh_invoice || (int) $fresh_invoice->due > 0 ) {
            return self::order_sync_error( $order, 'فاکتور صادر شده اما مانده آن هنوز تسویه نشده است.' );
        }
        $order->update_meta_data( self::ORDER_STATUS_META, 'synced' );
        $order->delete_meta_data( self::ORDER_ERROR_META );
        $order->save();
        if ( 'yes' !== $order->get_meta( '_wbsj_acc_success_note_added', true ) ) {
            $order->add_order_note( 'فاکتور فروش WBSJ ACC با شماره ' . $fresh_invoice->invoice_no . ' صادر و پرداخت سفارش در حسابداری ثبت شد.' );
            $order->update_meta_data( '_wbsj_acc_success_note_added', 'yes' );
            $order->save();
        }
        WBSJ_ACC_Services::log( 'woocommerce_order_invoiced', 'wc_order', $order_id, 'WBSJ invoice ' . $fresh_invoice->invoice_no );
        return $invoice_id;
    }

    /**
     * Snapshot stock metadata before WooCommerce's own refund-restock routine runs.
     * The post-refund deltas are checked before WBSJ restores any stock.
     */
    public static function capture_refund_restock_snapshot( $refund, $args ) {
        if ( ! is_object( $refund ) || ! method_exists( $refund, 'update_meta_data' ) ) {
            return;
        }
        try {
            $refund->delete_meta_data( self::REFUND_RESTOCK_SNAPSHOT_ERROR_META );
            $snapshot = array();
            if ( ! empty( $args['restock_items'] ) && ! empty( $args['line_items'] ) ) {
                if ( ! method_exists( $refund, 'get_parent_id' ) ) {
                    throw new RuntimeException( 'Refund parent order ID is unavailable for stock snapshot.' );
                }
                $order = wc_get_order( absint( $refund->get_parent_id() ) );
                if ( ! $order ) {
                    throw new RuntimeException( 'Parent WooCommerce order could not be loaded for stock snapshot.' );
                }
                foreach ( (array) $args['line_items'] as $order_item_id => $refund_line ) {
                        $order_item_id = absint( $order_item_id );
                        $quantity = isset( $refund_line['qty'] ) ? round( abs( (float) $refund_line['qty'] ), 3 ) : 0;
                        if ( ! $order_item_id || $quantity <= 0 ) {
                            continue;
                        }
                        $order_item = $order->get_item( $order_item_id );
                        $product = $order_item && method_exists( $order_item, 'get_product' ) ? $order_item->get_product() : false;
                        $reduced = $order_item && method_exists( $order_item, 'get_meta' ) ? (float) $order_item->get_meta( '_reduced_stock', true ) : 0;
                        if ( ! $product || ! method_exists( $product, 'managing_stock' ) || ! $product->managing_stock() || $reduced <= 0 ) {
                            continue;
                        }
                        // Snapshot before WooCommerce's own restock callback. The post-refund
                        // delta confirms that stock was actually restored (filters can veto it).
                        $snapshot[ $order_item_id ] = array(
                            'requested' => $quantity,
                            'reduced_before' => $reduced,
                            'restocked_before' => (float) $order_item->get_meta( '_restock_refunded_items', true ),
                        );
                    }
            }
            $refund->update_meta_data( self::REFUND_RESTOCK_SNAPSHOT_META, $snapshot );
        } catch ( Throwable $error ) {
            // A snapshot failure must never prevent WooCommerce from creating its refund.
            try {
                $refund->update_meta_data( self::REFUND_RESTOCK_SNAPSHOT_META, array() );
                $refund->update_meta_data( self::REFUND_RESTOCK_SNAPSHOT_ERROR_META, sanitize_textarea_field( $error->getMessage() ) );
            } catch ( Throwable $ignored ) {
                // No-op: if even error metadata cannot be saved, the refund will be held for manual review.
            }
        }
    }

    public static function on_order_refunded( $order_id, $refund_id ) {
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_refunds'] ) || ! function_exists( 'wc_get_order' ) ) {
            return;
        }
        $order = wc_get_order( absint( $order_id ) );
        $refund = wc_get_order( absint( $refund_id ) );
        if ( ! $order || ! $refund || ! method_exists( $refund, 'get_amount' ) ) {
            return;
        }
        try {
            self::sync_order_refund( $order, $refund );
        } catch ( Throwable $error ) {
            // Never let an optional accounting integration abort WooCommerce's refund flow.
            try {
                self::refund_sync_error( $order, $refund, 'خطای پیش‌بینی‌نشده در اتصال حسابداری: ' . $error->getMessage() );
            } catch ( Throwable $ignored ) {
                // The WooCommerce refund itself remains valid; diagnostics may be unavailable.
            }
        }
        // WooCommerce may fire its terminal-status transition before the refund
        // integration finishes. Re-evaluate the parent order after this refund.
        if ( method_exists( $order, 'get_status' ) && in_array( $order->get_status(), array( 'cancelled', 'refunded' ), true ) ) {
            self::reconcile_terminal_order( absint( $order->get_id() ), $order, $order->get_status() );
        }
    }

    private static function refund_tax_to_rial( $refund_item, $currency, $mode ) {
        if ( ! is_object( $refund_item ) || ! method_exists( $refund_item, 'get_taxes' ) ) {
            return 0;
        }
        $taxes = $refund_item->get_taxes();
        $total_taxes = isset( $taxes['total'] ) ? (array) $taxes['total'] : array();
        $sum = 0;
        foreach ( $total_taxes as $tax_value ) {
            $converted = self::amount_to_rial( (string) abs( (float) $tax_value ), $currency, $mode );
            if ( is_wp_error( $converted ) ) {
                return $converted;
            }
            $sum += absint( $converted );
        }
        return $sum;
    }

    public static function actual_restocked_quantity( $snapshot, $restocked_after, $reduced_after ) {
        if ( ! is_array( $snapshot ) ) {
            return 0;
        }
        $requested = max( 0, (float) ( $snapshot['requested'] ?? 0 ) );
        $restocked_delta = max( 0, (float) $restocked_after - (float) ( $snapshot['restocked_before'] ?? 0 ) );
        $reduced_delta = max( 0, (float) ( $snapshot['reduced_before'] ?? 0 ) - (float) $reduced_after );
        return round( min( $requested, $restocked_delta, $reduced_delta ), 3 );
    }

    private static function build_refund_return_payload( $order, $refund, $invoice_id, $currency_mode ) {
        global $wpdb;
        $currency = (string) $order->get_currency();
        $refund_amount = self::amount_to_rial( (string) abs( (float) $refund->get_amount() ), $currency, $currency_mode );
        if ( is_wp_error( $refund_amount ) ) {
            return $refund_amount;
        }
        if ( $refund_amount < 1 ) {
            return new WP_Error( 'woocommerce_refund_zero', 'مبلغ Refund ووکامرس پس از تبدیل به ریال صفر است؛ این برگشت به بررسی دستی نیاز دارد.' );
        }

        self::map_order_items_to_invoice( $order, $invoice_id );
        $snapshot_error = (string) $refund->get_meta( self::REFUND_RESTOCK_SNAPSHOT_ERROR_META, true );
        if ( $snapshot_error ) {
            return new WP_Error( 'woocommerce_refund_restock_snapshot_failed', 'وضعیت واقعی بازگشت موجودی در ووکامرس قابل بررسی نیست؛ برای جلوگیری از مغایرت انبار، این Refund باید دستی بررسی شود.' );
        }
        if ( method_exists( $refund, 'meta_exists' ) && ! $refund->meta_exists( self::REFUND_RESTOCK_SNAPSHOT_META ) ) {
            return new WP_Error( 'woocommerce_refund_restock_snapshot_missing', 'اطلاعات اولیه Restock برای این Refund ثبت نشده است؛ همگام‌سازی خودکار متوقف شد تا موجودی اشتباه نشود.' );
        }
        $restock_snapshot = $refund->get_meta( self::REFUND_RESTOCK_SNAPSHOT_META, true );
        $restock_snapshot = is_array( $restock_snapshot ) ? $restock_snapshot : array();
        $restock_map = array();
        foreach ( $restock_snapshot as $order_item_id => $snapshot ) {
            $order_item_id = absint( $order_item_id );
            if ( ! $order_item_id || ! is_array( $snapshot ) ) {
                continue;
            }
            $snapshot_item = $order->get_item( $order_item_id );
            if ( ! $snapshot_item ) {
                continue;
            }
            $actually_restocked = self::actual_restocked_quantity(
                $snapshot,
                $snapshot_item->get_meta( '_restock_refunded_items', true ),
                $snapshot_item->get_meta( '_reduced_stock', true )
            );
            if ( $actually_restocked > 0 ) {
                $restock_map[ $order_item_id ] = round( $actually_restocked, 3 );
            }
        }
        $items_by_invoice_item = array();
        $line_amounts = array();
        $tax_amount = 0;
        $adjustment_amount = 0;
        $refund_items = method_exists( $refund, 'get_items' ) ? $refund->get_items( array( 'line_item', 'fee', 'shipping' ) ) : array();

        foreach ( (array) $refund_items as $refund_item ) {
            if ( ! is_object( $refund_item ) || ! method_exists( $refund_item, 'get_total' ) ) {
                continue;
            }
            $net = self::amount_to_rial( (string) abs( (float) $refund_item->get_total() ), $currency, $currency_mode );
            if ( is_wp_error( $net ) ) {
                return $net;
            }
            $line_tax = self::refund_tax_to_rial( $refund_item, $currency, $currency_mode );
            if ( is_wp_error( $line_tax ) ) {
                return $line_tax;
            }
            $tax_amount += absint( $line_tax );

            $is_product_line = method_exists( $refund_item, 'is_type' ) && $refund_item->is_type( 'line_item' );
            if ( ! $is_product_line ) {
                $adjustment_amount += absint( $net );
                continue;
            }

            $original_order_item_id = method_exists( $refund_item, 'get_meta' ) ? absint( $refund_item->get_meta( '_refunded_item_id', true ) ) : 0;
            if ( ! $original_order_item_id ) {
                return new WP_Error( 'woocommerce_refund_item_unmapped', 'یکی از ردیف‌های Refund به ردیف سفارش اصلی متصل نیست؛ برای جلوگیری از برگشت اشتباه، عملیات متوقف شد.' );
            }
            $order_item = $order->get_item( $original_order_item_id );
            if ( ! $order_item ) {
                return new WP_Error( 'woocommerce_refund_order_item_missing', 'ردیف سفارش اصلی مربوط به Refund پیدا نشد.' );
            }
            $invoice_item_id = absint( $order_item->get_meta( '_wbsj_acc_invoice_item_id', true ) );
            if ( ! $invoice_item_id ) {
                return new WP_Error( 'woocommerce_refund_invoice_item_unmapped', 'ارتباط ردیف سفارش با ردیف فاکتور WBSJ ACC پیدا نشد؛ فاکتور و نگاشت اقلام را بررسی کنید.' );
            }
            $quantity = round( abs( (float) $refund_item->get_quantity() ), 3 );
            if ( $quantity <= 0 ) {
                $adjustment_amount += absint( $net );
                continue;
            }

            if ( ! isset( $items_by_invoice_item[ $invoice_item_id ] ) ) {
                $items_by_invoice_item[ $invoice_item_id ] = array(
                    'invoice_item_id' => $invoice_item_id,
                    'quantity' => 0,
                    'disposition' => 'no_stock',
                    'serial_ids' => array(),
                );
                $line_amounts[ $invoice_item_id ] = 0;
            }
            $items_by_invoice_item[ $invoice_item_id ]['quantity'] = round( $items_by_invoice_item[ $invoice_item_id ]['quantity'] + $quantity, 3 );
            $line_amounts[ $invoice_item_id ] += absint( $net );

            $restock_quantity = isset( $restock_map[ $original_order_item_id ] ) ? round( abs( (float) $restock_map[ $original_order_item_id ] ), 3 ) : 0;
            if ( $restock_quantity + 0.0001 >= $quantity ) {
                $items_by_invoice_item[ $invoice_item_id ]['disposition'] = 'restock';
            }
            $serial_ids = $order_item->get_meta( '_wbsj_acc_serial_ids', true );
            if ( empty( $serial_ids ) ) {
                $serial_ids = $refund_item->get_meta( '_wbsj_acc_serial_ids', true );
            }
            if ( is_string( $serial_ids ) ) {
                $serial_ids = preg_split( '/[\\r\\n,;]+/', $serial_ids );
            }
            if ( is_array( $serial_ids ) ) {
                $items_by_invoice_item[ $invoice_item_id ]['serial_ids'] = array_values( array_unique( array_merge( $items_by_invoice_item[ $invoice_item_id ]['serial_ids'], array_filter( array_map( 'absint', $serial_ids ) ) ) ) );
            }
        }

        if ( empty( $refund_items ) ) {
            return new WP_Error( 'woocommerce_refund_no_lines', 'این Refund هیچ ردیف کالا، حمل یا هزینه‌ای ندارد؛ مبلغ و مالیات آن قابل تخصیص امن به فاکتور نیست و باید دستی بررسی شود.' );
        }
        $computed_total = array_sum( $line_amounts ) + $tax_amount + $adjustment_amount;
        $difference = (int) $refund_amount - (int) $computed_total;
        if ( abs( $difference ) > 1 ) {
            return new WP_Error( 'woocommerce_refund_total_mismatch', 'جمع ردیف‌ها و مالیات Refund با مبلغ کل بازپرداخت ووکامرس یکسان نیست؛ سند برگشت خودکار صادر نشد.' );
        }
        if ( 1 === $difference ) {
            $adjustment_amount++;
        } elseif ( -1 === $difference ) {
            if ( $adjustment_amount > 0 ) {
                $adjustment_amount--;
            } elseif ( $tax_amount > 0 ) {
                $tax_amount--;
            } elseif ( ! empty( $line_amounts ) ) {
                $last_key = array_key_last( $line_amounts );
                if ( $line_amounts[ $last_key ] < 1 ) {
                    return new WP_Error( 'woocommerce_refund_rounding', 'اختلاف گرد کردن مبلغ Refund قابل تخصیص نیست.' );
                }
                $line_amounts[ $last_key ]--;
            }
        }
        if ( empty( $items_by_invoice_item ) && $adjustment_amount <= 0 && $tax_amount <= 0 ) {
            return new WP_Error( 'woocommerce_refund_no_effect', 'Refund فاقد قلم یا تعدیل مالی قابل ثبت است.' );
        }

        return array(
            'items' => array_values( $items_by_invoice_item ),
            'line_amounts' => $line_amounts,
            'tax_amount' => $tax_amount,
            'adjustment_amount' => $adjustment_amount,
            'refund_amount' => absint( $refund_amount ),
        );
    }

    private static function refund_treasury_account_id( $invoice_id, $settings ) {
        global $wpdb;
        $configured = absint( $settings['treasury_account_id'] ?? 0 );
        if ( $configured ) {
            return $configured;
        }
        return absint( $wpdb->get_var( $wpdb->prepare(
            'SELECT treasury_account_id FROM ' . WBSJ_ACC_Database::table( 'payments' ) . " WHERE invoice_id=%d AND direction='in' ORDER BY id ASC LIMIT 1",
            absint( $invoice_id )
        ) ) );
    }

    private static function sync_stock_for_return( $return_id ) {
        global $wpdb;
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_stock_to_woocommerce'] ) ) {
            return true;
        }
        $product_ids = $wpdb->get_col( $wpdb->prepare(
            "SELECT DISTINCT product_id FROM " . WBSJ_ACC_Database::table( 'stock_movements' ) . " WHERE reference_type='return' AND reference_id=%d",
            absint( $return_id )
        ) );
        foreach ( (array) $product_ids as $product_id ) {
            if ( false === self::sync_stock_to_woocommerce( absint( $product_id ) ) ) {
                return false;
            }
        }
        return true;
    }

    private static function refund_sync_error( $order, $refund, $message ) {
        $message = sanitize_textarea_field( (string) $message );
        $refund->update_meta_data( self::REFUND_STATUS_META, 'error' );
        $refund->update_meta_data( self::REFUND_ERROR_META, $message );
        $refund->save();
        $previous_hash = (string) $refund->get_meta( self::REFUND_ERROR_HASH_META, true );
        $hash = hash( 'sha256', $message );
        if ( $hash !== $previous_hash ) {
            $order->add_order_note( 'خطای همگام‌سازی برگشت WBSJ ACC برای Refund #' . absint( $refund->get_id() ) . ': ' . $message );
            $refund->update_meta_data( self::REFUND_ERROR_HASH_META, $hash );
            $refund->save();
        }
        WBSJ_ACC_Services::log( 'woocommerce_refund_sync_failed', 'wc_refund', absint( $refund->get_id() ), $message );
        return new WP_Error( 'woocommerce_refund_sync_failed', $message );
    }

    private static function sync_order_refund( $order, $refund ) {
        global $wpdb;
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_refunds'] ) ) {
            return new WP_Error( 'woocommerce_refund_sync_disabled', 'همگام‌سازی برگشت‌های ووکامرس فعال نیست.' );
        }
        $refund_id = absint( $refund->get_id() );
        $order_id = absint( $order->get_id() );
        $status = (string) $refund->get_meta( self::REFUND_STATUS_META, true );
        if ( in_array( $status, array( 'synced', 'return_posted' ), true ) ) {
            return absint( $refund->get_meta( self::REFUND_RETURN_META, true ) );
        }
        $invoice_id = absint( $order->get_meta( self::ORDER_INVOICE_META, true ) );
        if ( ! $invoice_id ) {
            return self::refund_sync_error( $order, $refund, 'برای این سفارش فاکتور متناظر در WBSJ ACC پیدا نشد؛ ابتدا همگام‌سازی فاکتور سفارش را انجام دهید.' );
        }
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d',
            $invoice_id
        ) );
        if ( ! $invoice || 'issued' !== $invoice->status || 'sale' !== $invoice->type ) {
            return self::refund_sync_error( $order, $refund, 'فاکتور فروش WBSJ ACC برای این سفارش قطعی یا معتبر نیست.' );
        }
        $currency_mode = (string) $order->get_meta( self::ORDER_CURRENCY_MODE_META, true );
        if ( ! in_array( $currency_mode, array( 'rial', 'toman' ), true ) ) {
            $currency_mode = self::resolved_currency_mode( $order->get_currency(), $settings['currency_mode'] );
            if ( is_wp_error( $currency_mode ) ) {
                return self::refund_sync_error( $order, $refund, $currency_mode->get_error_message() );
            }
        }

        $return_id = absint( $refund->get_meta( self::REFUND_RETURN_META, true ) );
        if ( ! $return_id ) {
            $payload = self::build_refund_return_payload( $order, $refund, $invoice_id, $currency_mode );
            if ( is_wp_error( $payload ) ) {
                return self::refund_sync_error( $order, $refund, $payload->get_error_message() );
            }
            $reason = method_exists( $refund, 'get_reason' ) ? sanitize_textarea_field( $refund->get_reason() ) : '';
            $reason = trim( 'WooCommerce order #' . $order->get_order_number() . ' / refund #' . $refund_id . ' — ' . $reason );
            $return_id = WBSJ_ACC_Operations::create_return(
                $invoice_id,
                $payload['items'],
                $reason,
                array(
                    'external_reference' => 'wc-refund-' . $refund_id,
                    'line_amounts' => $payload['line_amounts'],
                    'tax_amount' => $payload['tax_amount'],
                    'adjustment_amount' => $payload['adjustment_amount'],
                )
            );
            if ( is_wp_error( $return_id ) ) {
                return self::refund_sync_error( $order, $refund, 'ثبت سند برگشت در WBSJ ACC ناموفق بود: ' . $return_id->get_error_message() );
            }
            $return_id = absint( $return_id );
            $refund->update_meta_data( self::REFUND_RETURN_META, $return_id );
            $refund->save();
        }

        $return = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'sales_returns' ) . ' WHERE id=%d AND invoice_id=%d',
            $return_id,
            $invoice_id
        ) );
        if ( ! $return || 'posted' !== $return->status ) {
            return self::refund_sync_error( $order, $refund, 'سند برگشت متناظر با Refund پیدا نشد یا وضعیت آن قطعی نیست.' );
        }

        $gateway_refunded = method_exists( $refund, 'get_refunded_payment' ) && $refund->get_refunded_payment();
        if ( $gateway_refunded && ! empty( $settings['sync_refund_payments'] ) ) {
            $currency_amount = self::amount_to_rial( (string) abs( (float) $refund->get_amount() ), $order->get_currency(), $currency_mode );
            if ( is_wp_error( $currency_amount ) ) {
                return self::refund_sync_error( $order, $refund, $currency_amount->get_error_message() );
            }
            $tracking_code = 'WC-REFUND-' . $refund_id;
            $already_recorded = absint( $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM ' . WBSJ_ACC_Database::table( 'return_refunds' ) . ' WHERE return_id=%d AND tracking_code=%s LIMIT 1',
                $return_id,
                $tracking_code
            ) ) );
            if ( ! $already_recorded ) {
                $treasury_id = self::refund_treasury_account_id( $invoice_id, $settings );
                $refund_date = method_exists( $refund, 'get_date_created' ) && $refund->get_date_created() ? $refund->get_date_created()->date( 'Y-m-d' ) : current_time( 'Y-m-d' );
                $refund_result = WBSJ_ACC_Operations::refund_return( $return_id, array(
                    'amount' => absint( $currency_amount ),
                    'treasury_account_id' => $treasury_id,
                    'method' => self::payment_method( strtolower( (string) $order->get_payment_method() ) ),
                    'payment_date' => $refund_date,
                    'tracking_code' => $tracking_code,
                    'notes' => 'استرداد خودکار از WooCommerce — سفارش #' . $order->get_order_number() . ' / Refund #' . $refund_id,
                ) );
                if ( is_wp_error( $refund_result ) ) {
                    return self::refund_sync_error( $order, $refund, 'سند برگشت ثبت شد اما ثبت خروج وجه ناموفق بود: ' . $refund_result->get_error_message() );
                }
            }
        }

        if ( ! self::sync_stock_for_return( $return_id ) ) {
            return self::refund_sync_error( $order, $refund, 'سند برگشت و عملیات مالی ثبت شد، اما همگام‌سازی موجودی برگشتی با ووکامرس کامل نشد؛ از عملیات سفارش دوباره تلاش کنید.' );
        }
        $final_status = $gateway_refunded ? ( ! empty( $settings['sync_refund_payments'] ) ? 'synced' : 'awaiting_payment_sync' ) : 'return_posted';
        $refund->update_meta_data( self::REFUND_STATUS_META, $final_status );
        $refund->delete_meta_data( self::REFUND_ERROR_META );
        $refund->save();
        if ( 'yes' !== $refund->get_meta( '_wbsj_acc_refund_note_added', true ) ) {
            $note = 'سند برگشت WBSJ ACC #' . $return_id . ' برای Refund #' . $refund_id . ' ثبت شد.';
            if ( 'return_posted' === $final_status ) {
                $note .= ' وجه در درگاه به‌عنوان بازپرداخت تأیید نشده است؛ اعتبار مشتری در WBSJ ACC باقی می‌ماند.';
            } elseif ( 'awaiting_payment_sync' === $final_status ) {
                $note .= ' ثبت خروج وجه در تنظیمات اتصال غیرفعال است؛ برای ثبت آن، گزینه استرداد وجه را فعال و همگام‌سازی برگشت را دوباره اجرا کنید.';
            } else {
                $note .= ' استرداد وجه نیز در حسابداری ثبت شد.';
            }
            $order->add_order_note( $note );
            $refund->update_meta_data( '_wbsj_acc_refund_note_added', 'yes' );
            $refund->save();
        }
        WBSJ_ACC_Services::log( 'woocommerce_refund_synced', 'wc_refund', $refund_id, 'WBSJ return ' . $return_id . ' / ' . $final_status );
        return $return_id;
    }

    private static function inventory_source_product( $wc_product ) {
        if ( $wc_product && $wc_product->is_type( 'variation' ) && ! $wc_product->managing_stock() ) {
            $parent = wc_get_product( $wc_product->get_parent_id() );
            if ( $parent ) {
                return $parent;
            }
        }
        return $wc_product;
    }

    private static function map_order_items_to_invoice( $order, $invoice_id ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id,product_id FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d ORDER BY id ASC', absint( $invoice_id ) ) );
        $order_items = $order->get_items( 'line_item' );
        $index = 0;
        foreach ( $order_items as $order_item ) {
            if ( (int) round( (float) $order_item->get_quantity() * 1000 ) <= 0 ) {
                continue;
            }
            if ( ! isset( $rows[ $index ] ) ) {
                break;
            }
            $order_item->update_meta_data( '_wbsj_acc_invoice_item_id', absint( $rows[ $index ]->id ) );
            $order_item->update_meta_data( '_wbsj_acc_product_id', absint( $rows[ $index ]->product_id ) );
            $order_item->save();
            $index++;
        }
    }

    private static function payment_method( $gateway ) {
        if ( false !== strpos( $gateway, 'cod' ) || false !== strpos( $gateway, 'cash' ) ) {
            return 'cash';
        }
        if ( preg_match( '/bank|bacs|transfer|zarin|saman|mellat|sep|idpay|payir|pay\-ir/', $gateway ) ) {
            return 'bank';
        }
        return 'card';
    }

    private static function order_sync_error( $order, $message ) {
        $message = sanitize_textarea_field( (string) $message );
        $order->update_meta_data( self::ORDER_STATUS_META, 'error' );
        $order->update_meta_data( self::ORDER_ERROR_META, $message );
        $order->save();
        $previous_hash = (string) $order->get_meta( '_wbsj_acc_error_note_hash', true );
        $hash = hash( 'sha256', $message );
        if ( $hash !== $previous_hash ) {
            $order->add_order_note( 'خطای همگام‌سازی WBSJ ACC: ' . $message );
            $order->update_meta_data( '_wbsj_acc_error_note_hash', $hash );
            $order->save();
        }
        WBSJ_ACC_Services::log( 'woocommerce_order_sync_failed', 'wc_order', absint( $order->get_id() ), $message );
        return new WP_Error( 'woocommerce_order_sync_failed', $message );
    }

    private static function sync_order_products_stock_back( $order ) {
        foreach ( $order->get_items( 'line_item' ) as $item ) {
            $product = $item->get_product();
            if ( ! $product ) {
                continue;
            }
            $source = self::inventory_source_product( $product );
            $acc_id = absint( get_post_meta( $source->get_id(), self::PRODUCT_META, true ) );
            if ( $acc_id ) {
                self::sync_stock_to_woocommerce( $acc_id );
            }
        }
    }

    public static function sync_stock_for_invoice( $invoice_id ) {
        global $wpdb;
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_stock_to_woocommerce'] ) ) {
            return;
        }
        $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT type,deduct_stock FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', absint( $invoice_id ) ) );
        if ( ! $invoice || ( 'sale' === $invoice->type && empty( $invoice->deduct_stock ) ) ) {
            return;
        }
        $product_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT product_id FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d', absint( $invoice_id ) ) );
        foreach ( $product_ids as $product_id ) {
            self::sync_stock_to_woocommerce( absint( $product_id ) );
        }
    }

    public static function sync_stock_for_document( $document_id, $document_type = '', $legacy_reason = '' ) {
        global $wpdb;
        $settings = self::settings();
        if ( empty( $settings['enabled'] ) || empty( $settings['sync_stock_to_woocommerce'] ) ) {
            return;
        }
        $product_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT product_id FROM ' . WBSJ_ACC_Database::table( 'stock_document_items' ) . ' WHERE document_id=%d', absint( $document_id ) ) );
        foreach ( $product_ids as $product_id ) {
            self::sync_stock_to_woocommerce( absint( $product_id ) );
        }
    }

    private static function sync_stock_to_woocommerce( $wbsj_product_id ) {
        global $wpdb;
        $settings = self::settings();
        if ( self::$syncing_wc_stock || empty( $settings['sync_stock_to_woocommerce'] ) ) {
            return true;
        }
        if ( ! function_exists( 'wc_get_product' ) ) {
            return false;
        }
        $warehouse_id = absint( $settings['warehouse_id'] );
        if ( ! $warehouse_id ) {
            return false;
        }
        $quantity = $wpdb->get_var( $wpdb->prepare( 'SELECT quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE warehouse_id=%d AND product_id=%d', $warehouse_id, absint( $wbsj_product_id ) ) );
        if ( null === $quantity ) {
            $quantity = 0;
        }
        $post_ids = $wpdb->get_col( $wpdb->prepare( 'SELECT post_id FROM ' . $wpdb->postmeta . ' WHERE meta_key=%s AND meta_value=%s', self::PRODUCT_META, (string) absint( $wbsj_product_id ) ) );
        if ( empty( $post_ids ) ) {
            return true;
        }
        self::$syncing_wc_stock = true;
        try {
            foreach ( $post_ids as $post_id ) {
                $wc_product = wc_get_product( absint( $post_id ) );
                if ( ! $wc_product || ! $wc_product->managing_stock() ) {
                    continue;
                }
                $wc_product->set_stock_quantity( (float) $quantity );
                $wc_product->set_stock_status( ( (float) $quantity > 0 ) ? 'instock' : 'outofstock' );
                if ( ! $wc_product->save() ) {
                    throw new RuntimeException( 'WooCommerce product stock save returned false.' );
                }
            }
        } catch ( Throwable $error ) {
            WBSJ_ACC_Services::log( 'woocommerce_stock_push_failed', 'product', absint( $wbsj_product_id ), $error->getMessage() );
            return false;
        } finally {
            self::$syncing_wc_stock = false;
        }
        return true;
    }

    public static function add_order_retry_action( $actions ) {
        $settings = self::settings();
        if ( ! empty( $settings['enabled'] ) && ! empty( $settings['sync_orders'] ) ) {
            $actions['wbsj_acc_retry_invoice_sync'] = 'همگام‌سازی مجدد فاکتور WBSJ ACC';
        }
        if ( ! empty( $settings['enabled'] ) && ! empty( $settings['sync_refunds'] ) ) {
            $actions['wbsj_acc_retry_refund_sync'] = 'همگام‌سازی مجدد برگشت‌های WBSJ ACC';
        }
        return $actions;
    }

    public static function retry_order_sync( $order ) {
        if ( is_numeric( $order ) ) {
            $order = wc_get_order( absint( $order ) );
        }
        if ( $order && $order->is_paid() ) {
            self::sync_paid_order( $order );
        }
    }

    public static function retry_refund_sync( $order ) {
        if ( is_numeric( $order ) ) {
            $order = wc_get_order( absint( $order ) );
        }
        if ( ! $order || ! method_exists( $order, 'get_refunds' ) ) {
            return;
        }
        foreach ( $order->get_refunds() as $refund ) {
            $status = (string) $refund->get_meta( self::REFUND_STATUS_META, true );
            if ( ! in_array( $status, array( 'synced', 'return_posted' ), true ) ) {
                try {
                    self::sync_order_refund( $order, $refund );
                } catch ( Throwable $error ) {
                    try {
                        self::refund_sync_error( $order, $refund, 'خطای پیش‌بینی‌نشده در اتصال حسابداری: ' . $error->getMessage() );
                    } catch ( Throwable $ignored ) {
                        // Continue with the remaining refunds in this order.
                    }
                }
            }
        }
        if ( method_exists( $order, 'get_status' ) && in_array( $order->get_status(), array( 'cancelled', 'refunded' ), true ) ) {
            self::reconcile_terminal_order( absint( $order->get_id() ), $order, $order->get_status() );
        }
    }

    public static function render_order_sync_status( $order ) {
        if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'wbsj_acc_settings' ) ) {
            return;
        }
        $status = (string) $order->get_meta( self::ORDER_STATUS_META, true );
        $invoice_id = absint( $order->get_meta( self::ORDER_INVOICE_META, true ) );
        $error = (string) $order->get_meta( self::ORDER_ERROR_META, true );
        if ( ! $status && ! $invoice_id ) {
            return;
        }
        echo '<div class="wbsj-acc-wc-order-status" style="margin-top:12px;padding:10px;border:1px solid #dcdcde;background:#fff"><strong>WBSJ ACC:</strong> ';
        $status_labels = array(
            'synced' => 'فاکتور و پرداخت همگام شده است.',
            'error' => 'نیازمند بررسی',
            'cancelled_before_invoice' => 'سفارش پیش از صدور فاکتور لغو شده است.',
            'refunded_before_invoice' => 'سفارش پیش از صدور فاکتور بازپرداخت شده است.',
            'cancelled_after_invoice_review' => 'سفارش پس از صدور فاکتور لغو شده؛ بررسی Refund لازم است.',
            'cancelled_partial_refund_review' => 'لغو با بازپرداخت جزئی؛ مانده نیازمند تعیین تکلیف است.',
            'refunded_partial_review' => 'وضعیت بازپرداخت‌شده با مبلغ Refund جزئی؛ اختلاف نیازمند بررسی است.',
            'refunded_status_without_refund_review' => 'وضعیت بازپرداخت بدون سند Refund قابل تطبیق است.',
            'refunded_fully_recorded' => 'بازپرداخت کامل و اسناد برگشت در WBSJ ثبت شده‌اند.',
            'refunded_fully_pending_sync' => 'بازپرداخت کامل در ووکامرس؛ همگام‌سازی برگشت WBSJ ناقص است.',
        );
        $status_label = $status_labels[ $status ] ?? $status;
        $status_color = ( 'synced' === $status || 'refunded_fully_recorded' === $status || 'cancelled_before_invoice' === $status || 'refunded_before_invoice' === $status ) ? '#008a20' : '#b32d2e';
        echo '<span style="color:' . esc_attr( $status_color ) . '">' . esc_html( $status_label ) . '</span>';
        if ( $invoice_id ) {
            echo ' — شناسه فاکتور: ' . absint( $invoice_id );
        }
        if ( $error ) {
            echo '<p>' . esc_html( $error ) . '</p>';
        }
        $coupon_summary = $order->get_meta( self::ORDER_COUPON_SUMMARY_META, true );
        if ( is_array( $coupon_summary ) && ( ! empty( $coupon_summary['codes'] ) || ! empty( $coupon_summary['discount_rial'] ) ) ) {
            echo '<p><strong>تخفیف ووکامرس:</strong> ';
            if ( ! empty( $coupon_summary['codes'] ) ) {
                echo 'کدها: ' . esc_html( implode( '، ', array_map( 'sanitize_text_field', (array) $coupon_summary['codes'] ) ) ) . ' — ';
            }
            echo esc_html( number_format_i18n( absint( $coupon_summary['discount_rial'] ?? 0 ) ) ) . ' ریال';
            echo ' <span style="color:#646970">(در مبلغ فاکتور لحاظ شده؛ دوباره کسر نمی‌شود)</span></p>';
        }
        if ( method_exists( $order, 'get_refunds' ) ) {
            $refunds = $order->get_refunds();
            if ( $refunds ) {
                echo '<hr><strong>برگشت‌ها:</strong><ul style="margin:6px 0 0 18px">';
                foreach ( $refunds as $refund ) {
                    $refund_status = (string) $refund->get_meta( self::REFUND_STATUS_META, true );
                    $refund_return_id = absint( $refund->get_meta( self::REFUND_RETURN_META, true ) );
                    $refund_label = 'synced' === $refund_status ? 'همگام‌شده' : ( 'return_posted' === $refund_status ? 'سند برگشت ثبت شد؛ وجه نیازمند تسویه/بررسی است' : ( 'awaiting_payment_sync' === $refund_status ? 'سند برگشت ثبت شد؛ خروج وجه در انتظار فعال‌سازی است' : ( 'error' === $refund_status ? 'نیازمند بررسی' : 'در انتظار همگام‌سازی' ) ) );
                    echo '<li>Refund #' . absint( $refund->get_id() ) . ': ' . esc_html( $refund_label );
                    if ( $refund_return_id ) { echo ' — سند برگشت WBSJ #' . $refund_return_id; }
                    $refund_error = (string) $refund->get_meta( self::REFUND_ERROR_META, true );
                    if ( $refund_error ) { echo '<br><span style="color:#b32d2e">' . esc_html( $refund_error ) . '</span>'; }
                    echo '</li>';
                }
                echo '</ul>';
            }
        }
        echo '<p class="description">برای اجرای دوباره، از فهرست «اقدامات سفارش» گزینه همگام‌سازی مجدد فاکتور یا برگشت WBSJ ACC را انتخاب کنید.</p></div>';
    }
}
