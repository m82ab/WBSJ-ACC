<?php

defined( 'ABSPATH' ) || exit;

final class WBSJ_ACC_Admin {
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'menus' ) );
        add_action( 'admin_post_wbsj_acc_assign_role', array( $this, 'assign_role' ) );
        add_action( 'admin_post_wbsj_acc_save_role_caps', array( $this, 'save_role_caps' ) );
        add_action( 'admin_post_wbsj_acc_create_backup', array( $this, 'create_backup' ) );
        add_action( 'admin_post_wbsj_acc_download_backup', array( $this, 'download_backup' ) );
        add_action( 'admin_post_wbsj_acc_verify_backup', array( $this, 'verify_backup' ) );
        add_action( 'admin_post_wbsj_acc_restore_backup', array( $this, 'restore_backup' ) );
        add_action( 'admin_post_wbsj_acc_delete_backup', array( $this, 'delete_backup' ) );
        add_action( 'admin_post_wbsj_acc_save_backup_settings', array( $this, 'save_backup_settings' ) );
        add_action( 'admin_post_wbsj_acc_test_remote_storage', array( $this, 'test_remote_storage' ) );
        add_action( 'admin_post_wbsj_acc_upload_remote_backup', array( $this, 'upload_remote_backup' ) );
        add_action( 'admin_post_wbsj_acc_verify_remote_backup', array( $this, 'verify_remote_backup' ) );
        add_action( 'admin_post_wbsj_acc_restore_remote_backup', array( $this, 'restore_remote_backup' ) );
        add_action( 'admin_post_wbsj_acc_delete_remote_backup', array( $this, 'delete_remote_backup' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
        add_action( 'admin_head', array( $this, 'compact_menu_styles' ), 99 );
        add_action( 'admin_footer', array( $this, 'compact_menu_script' ), 99 );
        add_action( 'admin_post_wbsj_acc_save_contact', array( $this, 'save_contact' ) );
        add_action( 'admin_post_wbsj_acc_customer_statement', array( $this, 'customer_statement_export' ) );
        add_action( 'admin_post_wbsj_acc_create_return', array( $this, 'create_return' ) );
        add_action( 'admin_post_wbsj_acc_refund_return', array( $this, 'refund_return' ) );
        add_action( 'admin_post_wbsj_acc_create_project', array( $this, 'create_project' ) );
        add_action( 'admin_post_wbsj_acc_add_project_entry', array( $this, 'add_project_entry' ) );
        add_action( 'admin_post_wbsj_acc_settle_project', array( $this, 'settle_project' ) );
        add_action( 'admin_post_wbsj_acc_import_bank_statement', array( $this, 'import_bank_statement' ) );
        add_action( 'admin_post_wbsj_acc_commit_bank_statement_import', array( $this, 'commit_bank_statement_import' ) );
        add_action( 'admin_post_wbsj_acc_match_statement', array( $this, 'match_statement' ) );
        add_action( 'admin_post_wbsj_acc_unmatch_statement', array( $this, 'unmatch_statement' ) );
        add_action( 'admin_post_wbsj_acc_correct_statement', array( $this, 'correct_statement' ) );
        add_action( 'admin_post_wbsj_acc_auto_match_statements', array( $this, 'auto_match_statements' ) );
        add_action( 'admin_post_wbsj_acc_export_unmatched_statements', array( $this, 'export_unmatched_statements' ) );
        add_action( 'admin_post_wbsj_acc_export_report', array( $this, 'export_report' ) );
        add_action( 'admin_post_wbsj_acc_save_product', array( $this, 'save_product' ) );
        add_action( 'admin_post_wbsj_acc_adjust_product_stock', array( $this, 'adjust_product_stock' ) );
        add_action( 'admin_post_wbsj_acc_save_product_category', array( $this, 'save_product_category' ) );
        add_action( 'admin_post_wbsj_acc_save_product_unit', array( $this, 'save_product_unit' ) );
        add_action( 'admin_post_wbsj_acc_save_product_barcode', array( $this, 'save_product_barcode' ) );
        add_action( 'admin_post_wbsj_acc_save_product_attributes', array( $this, 'save_product_attributes' ) );
        add_action( 'admin_post_wbsj_acc_save_product_serial', array( $this, 'save_product_serial' ) );
        add_action( 'admin_post_wbsj_acc_update_product_serial_status', array( $this, 'update_product_serial_status' ) );
        add_action( 'admin_post_wbsj_acc_save_bundle_item', array( $this, 'save_bundle_item' ) );
        add_action( 'admin_post_wbsj_acc_save_warehouse', array( $this, 'save_warehouse' ) );
        add_action( 'admin_post_wbsj_acc_save_invoice', array( $this, 'save_invoice' ) );
        add_action( 'admin_post_wbsj_acc_delete_draft_invoice', array( $this, 'delete_draft_invoice' ) );
        add_action( 'admin_post_wbsj_acc_send_invoice_telegram', array( $this, 'send_invoice_telegram' ) );
        add_action( 'admin_post_wbsj_acc_archive_product', array( $this, 'archive_product' ) );
        add_action( 'admin_post_wbsj_acc_issue_invoice', array( $this, 'issue_invoice' ) );
        add_action( 'admin_post_wbsj_acc_add_payment', array( $this, 'add_payment' ) );
        add_action( 'admin_post_wbsj_acc_add_expense', array( $this, 'add_expense' ) );
        add_action( 'admin_post_wbsj_acc_adjust_stock', array( $this, 'adjust_stock' ) );
        add_action( 'admin_post_wbsj_acc_save_settings', array( $this, 'save_settings' ) );
        add_action( 'admin_post_wbsj_acc_save_telegram_settings', array( $this, 'save_telegram_settings' ) );
        add_action( 'admin_post_wbsj_acc_test_telegram', array( $this, 'test_telegram' ) );
        add_action( 'admin_post_wbsj_acc_set_telegram_webhook', array( $this, 'set_telegram_webhook' ) );
        add_action( 'admin_post_wbsj_acc_delete_telegram_webhook', array( $this, 'delete_telegram_webhook' ) );
        add_action( 'admin_post_wbsj_acc_generate_telegram_link', array( $this, 'generate_telegram_link' ) );
        add_action( 'admin_post_wbsj_acc_revoke_telegram_user', array( $this, 'revoke_telegram_user' ) );
        add_action( 'admin_post_wbsj_acc_save_telegram_notifications', array( $this, 'save_telegram_notifications' ) );
        add_action( 'admin_post_wbsj_acc_save_telegram_group_settings', array( $this, 'save_telegram_group_settings' ) );
        add_action( 'admin_post_wbsj_acc_check_telegram_health', array( $this, 'check_telegram_health' ) );
        add_action( 'admin_post_wbsj_acc_retry_telegram_outbox_message', array( $this, 'retry_telegram_outbox_message' ) );
        add_action( 'admin_post_wbsj_acc_import_upload', array( $this, 'upload_import' ) );
        add_action( 'admin_post_wbsj_acc_commit_import', array( $this, 'commit_import' ) );
        add_action( 'admin_post_wbsj_acc_export_products', array( $this, 'export_products' ) );
        add_action( 'admin_post_wbsj_acc_create_stock_document', array( $this, 'create_stock_document' ) );
        add_action( 'admin_post_wbsj_acc_reserve_stock', array( $this, 'reserve_stock' ) );
        add_action( 'admin_post_wbsj_acc_release_reservation', array( $this, 'release_reservation' ) );
        add_action( 'admin_post_wbsj_acc_finance_save_account', array( $this, 'finance_save_account' ) );
        add_action( 'admin_post_wbsj_acc_finance_post_journal', array( $this, 'finance_post_journal' ) );
        add_action( 'admin_post_wbsj_acc_finance_create_treasury', array( $this, 'finance_create_treasury' ) );
        add_action( 'admin_post_wbsj_acc_finance_treasury_transaction', array( $this, 'finance_treasury_transaction' ) );
        add_action( 'admin_post_wbsj_acc_finance_transfer', array( $this, 'finance_transfer' ) );
        add_action( 'admin_post_wbsj_acc_finance_create_check', array( $this, 'finance_create_check' ) );
        add_action( 'admin_post_wbsj_acc_finance_update_check', array( $this, 'finance_update_check' ) );
        add_action( 'admin_post_wbsj_acc_finance_create_period', array( $this, 'finance_create_period' ) );
        add_action( 'admin_post_wbsj_acc_finance_close_period', array( $this, 'finance_close_period' ) );
    }

    public function menus() {
        WBSJ_ACC_Database::repair_current_user_capabilities();
        add_menu_page( 'WBSJ ACC', 'WBSJ ACC', 'wbsj_acc_access', 'wbsj-acc', array( $this, 'dashboard' ), 'dashicons-chart-area', 26 );
        add_submenu_page( 'wbsj-acc', 'داشبورد', 'داشبورد', 'wbsj_acc_access', 'wbsj-acc', array( $this, 'dashboard' ) );
        add_submenu_page( 'wbsj-acc', 'فاکتورها', 'فاکتورها', 'wbsj_acc_view_any_invoice', 'wbsj-acc-invoices', array( $this, 'invoices' ) );
        add_submenu_page( 'wbsj-acc', 'فاکتور جدید', 'فاکتور جدید', 'wbsj_acc_create_any_invoice', 'wbsj-acc-new-invoice', array( $this, 'invoice_form' ) );
        add_submenu_page( 'wbsj-acc', 'فاکتور خدمات', 'فاکتور خدمات', 'wbsj_acc_view_purchases', 'wbsj-acc-service-invoices', array( $this, 'invoices' ) );
        add_submenu_page( 'wbsj-acc', 'مشتریان', 'مشتریان', 'wbsj_acc_contacts', 'wbsj-acc-customers', array( $this, 'customers' ) );
        add_submenu_page( 'wbsj-acc', 'تأمین‌کنندگان', 'تأمین‌کنندگان', 'wbsj_acc_contacts', 'wbsj-acc-suppliers', array( $this, 'suppliers' ) );
        add_submenu_page( 'wbsj-acc', 'کالاها', 'کالاها', 'wbsj_acc_view_or_manage_stock', 'wbsj-acc-products', array( $this, 'products' ) );
        add_submenu_page( 'wbsj-acc', 'کاتالوگ پیشرفته کالا', 'کاتالوگ پیشرفته', 'wbsj_acc_catalog_manage', 'wbsj-acc-product-catalog', array( $this, 'product_catalog' ) );
        add_submenu_page( 'wbsj-acc', 'چاپ برچسب بارکد', 'چاپ برچسب بارکد', 'wbsj_acc_catalog_manage', 'wbsj-acc-barcode-label', array( $this, 'barcode_labels' ) );
        add_submenu_page( 'wbsj-acc', 'ورود و خروج اطلاعات', 'ورود و خروج اطلاعات', 'wbsj_acc_import_export', 'wbsj-acc-import', array( $this, 'imports' ) );
        add_submenu_page( 'wbsj-acc', 'انبارها', 'انبارها', 'wbsj_acc_inventory', 'wbsj-acc-warehouses', array( $this, 'warehouses' ) );
        add_submenu_page( 'wbsj-acc', 'اسناد انبار', 'اسناد انبار', 'wbsj_acc_inventory', 'wbsj-acc-stock-documents', array( $this, 'stock_documents' ) );
        add_submenu_page( 'wbsj-acc', 'رزرو موجودی', 'رزرو موجودی', 'wbsj_acc_inventory', 'wbsj-acc-reservations', array( $this, 'reservations' ) );
        add_submenu_page( 'wbsj-acc', 'کاردکس انبار', 'کاردکس انبار', 'wbsj_acc_inventory', 'wbsj-acc-stock-ledger', array( $this, 'stock_ledger' ) );
        add_submenu_page( 'wbsj-acc', 'دریافت و پرداخت', 'دریافت و پرداخت', 'wbsj_acc_access_payments', 'wbsj-acc-payments', array( $this, 'payments' ) );
        add_submenu_page( 'wbsj-acc', 'هزینه‌ها', 'هزینه‌ها', 'wbsj_acc_access_expenses', 'wbsj-acc-expenses', array( $this, 'expenses' ) );
        add_submenu_page( 'wbsj-acc', 'گزارش‌ها', 'گزارش‌ها', 'wbsj_acc_view_reports', 'wbsj-acc-reports', array( $this, 'reports' ) );
        add_submenu_page( 'wbsj-acc', 'تنظیمات', 'تنظیمات', 'wbsj_acc_settings', 'wbsj-acc-settings', array( $this, 'settings' ) );
        if ( class_exists( 'WooCommerce' ) && class_exists( 'WBSJ_ACC_WooCommerce' ) ) {
            add_submenu_page( 'wbsj-acc', 'اتصال WooCommerce', 'اتصال WooCommerce', 'wbsj_acc_settings', 'wbsj-acc-woocommerce', array( 'WBSJ_ACC_WooCommerce', 'settings_page' ) );
        }
        add_submenu_page( 'wbsj-acc', 'اتصال تلگرام', 'اتصال تلگرام', 'wbsj_acc_settings', 'wbsj-acc-telegram', array( $this, 'telegram_page' ) );
        add_submenu_page( 'wbsj-acc', 'کدینگ حساب‌ها', 'کدینگ حساب‌ها', 'wbsj_acc_manage_accounting', 'wbsj-acc-chart', array( $this, 'finance_chart' ) );
        add_submenu_page( 'wbsj-acc', 'اسناد حسابداری', 'اسناد حسابداری', 'wbsj_acc_manage_accounting', 'wbsj-acc-journals', array( $this, 'finance_journals' ) );
        add_submenu_page( 'wbsj-acc', 'تراز آزمایشی و دفاتر', 'تراز آزمایشی و دفاتر', 'wbsj_acc_view_accounting', 'wbsj-acc-trial-balance', array( $this, 'finance_trial_balance' ) );
        add_submenu_page( 'wbsj-acc', 'صندوق و بانک', 'صندوق و بانک', 'wbsj_acc_view_treasury', 'wbsj-acc-treasury', array( $this, 'finance_treasury' ) );
        add_submenu_page( 'wbsj-acc', 'مدیریت چک‌ها', 'مدیریت چک‌ها', 'wbsj_acc_manage_checks', 'wbsj-acc-checks', array( $this, 'finance_checks' ) );
        add_submenu_page( 'wbsj-acc', 'دوره‌های مالی', 'دوره‌های مالی', 'wbsj_acc_periods', 'wbsj-acc-periods', array( $this, 'finance_periods' ) );
        add_submenu_page( 'wbsj-acc', 'برگشت از خرید و فروش', 'برگشت از خرید و فروش', 'wbsj_acc_returns', 'wbsj-acc-returns', array( $this, 'returns_page' ) );
        add_submenu_page( 'wbsj-acc', 'مدیریت پروژه‌ها', 'پروژه‌ها و خدمات', 'wbsj_acc_projects', 'wbsj-acc-projects', array( $this, 'projects_page' ) );
        add_submenu_page( 'wbsj-acc', 'تطبیق بانکی', 'تطبیق بانکی', 'wbsj_acc_reconciliation', 'wbsj-acc-reconciliation', array( $this, 'reconciliation_page' ) );
        add_submenu_page( 'wbsj-acc', 'مدیریت دسترسی کاربران', 'سطوح دسترسی', 'read', 'wbsj-acc-access', array( $this, 'access_page' ) );
        add_submenu_page( 'wbsj-acc', 'پشتیبان‌گیری و بازیابی', 'پشتیبان‌گیری', 'wbsj_acc_manage_backups', 'wbsj-acc-backups', array( $this, 'backups_page' ) );
        // The LOG page remains registered for direct access; its shortcut lives on the dashboard.
        // WBSJ_ACC_Audit registers the actual callback after this menu tree is ready.

        // IMPORTANT: Do not unregister compact pages from the WordPress submenu tree.
        // WordPress uses the registered submenu tree when validating direct
        // admin.php?page=... requests. Removing an item can make its page appear
        // inaccessible even to administrators. Keep every page registered and
        // hide only its visual menu row; dashboard shortcuts remain fully usable.
    }

    /**
     * Less-frequently used pages stay registered with WordPress so direct
     * access checks continue to work. Only their sidebar presentation is hidden.
     */
    private function compact_menu_page_slugs() {
        return array(
            'wbsj-acc-service-invoices',
            'wbsj-acc-suppliers',
            'wbsj-acc-product-catalog',
            'wbsj-acc-barcode-label',
            'wbsj-acc-import',
            'wbsj-acc-stock-documents',
            'wbsj-acc-reservations',
            'wbsj-acc-stock-ledger',
            'wbsj-acc-expenses',
            'wbsj-acc-woocommerce',
            'wbsj-acc-telegram',
            'wbsj-acc-chart',
            'wbsj-acc-journals',
            'wbsj-acc-trial-balance',
            'wbsj-acc-treasury',
            'wbsj-acc-checks',
            'wbsj-acc-periods',
            'wbsj-acc-returns',
            'wbsj-acc-projects',
            'wbsj-acc-reconciliation',
            'wbsj-acc-access',
            'wbsj-acc-backups',
            'wbsj-acc-logs',
        );
    }

    public function compact_menu_styles() {
        $selectors = array();
        foreach ( $this->compact_menu_page_slugs() as $slug ) {
            $selectors[] = '#adminmenu #toplevel_page_wbsj-acc .wp-submenu li:has(> a[href*="page=' . esc_attr( $slug ) . '"])';
        }
        if ( empty( $selectors ) ) {
            return;
        }
        echo '<style id="wbsj-acc-compact-menu">' . implode( ",\n", $selectors ) . '{display:none!important}</style>';
    }

    public function compact_menu_script() {
        $slugs = wp_json_encode( $this->compact_menu_page_slugs() );
        if ( ! $slugs ) {
            return;
        }
        echo '<script id="wbsj-acc-compact-menu-fallback">
        (function(){
            var run = function(){
                var menu = document.querySelector("#adminmenu #toplevel_page_wbsj-acc .wp-submenu");
                if (!menu) return;
                var slugs = ' . $slugs . ';
                slugs.forEach(function(slug){
                    var links = menu.querySelectorAll("a[href*=\\"page=" + slug + "\\"]");
                    links.forEach(function(link){
                        var item = link.closest("li");
                        if (item) {
                            item.style.display = "none";
                            item.setAttribute("aria-hidden", "true");
                        }
                    });
                });
            };
            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", run);
            } else {
                run();
            }
        })();
        </script>';
    }

    private function access_profiles() {
        return array(
            'wbsj_acc_manager' => array( 'label' => 'مدیر سامانه WBSJ ACC', 'description' => 'دسترسی کامل به افزونه، بدون دسترسی مدیرکل وردپرس.' ),
            'wbsj_acc_accountant' => array( 'label' => 'حسابدار', 'description' => 'امور مالی، حسابداری، خزانه، چک، دوره مالی و گزارش‌ها.' ),
            'wbsj_acc_sales' => array( 'label' => 'کارشناس فروش', 'description' => 'فروش، مشتریان، برگشت فروش و مشاهده کالاهای مجاز.' ),
            'wbsj_acc_purchasing' => array( 'label' => 'کارشناس خرید', 'description' => 'ثبت فاکتورهای خرید، تأمین‌کنندگان و پیگیری برگشت خرید.' ),
            'wbsj_acc_warehouse' => array( 'label' => 'مسئول انبار', 'description' => 'کالا، انبار، اسناد گردش، رزرو و ورود و خروج اطلاعات.' ),
            'wbsj_acc_project_manager' => array( 'label' => 'مدیر پروژه', 'description' => 'مدیریت پروژه‌ها، ثبت رویدادهای مالی و گزارش پروژه.' ),
            'wbsj_acc_cashier' => array( 'label' => 'صندوقدار', 'description' => 'ثبت دریافت‌های مجاز و مشاهده مانده مطالبات؛ بدون دسترسی به گردش کامل مالی و قیمت خرید کالا.' ),
        );
    }

    private function access_capability_groups() {
        return array(
            'فاکتور فروش' => array(
                'wbsj_acc_view_sales' => 'مشاهده فاکتورهای فروش',
                'wbsj_acc_create_sales' => 'ایجاد پیش‌نویس فروش',
                'wbsj_acc_edit_sales' => 'ویرایش پیش‌نویس فروش',
                'wbsj_acc_issue_sales' => 'قطعی‌سازی فاکتور فروش',
            ),
            'فاکتور خرید' => array(
                'wbsj_acc_view_purchases' => 'مشاهده فاکتورهای خرید',
                'wbsj_acc_create_purchases' => 'ایجاد پیش‌نویس خرید',
                'wbsj_acc_edit_purchases' => 'ویرایش پیش‌نویس خرید',
                'wbsj_acc_issue_purchases' => 'قطعی‌سازی فاکتور خرید',
                'wbsj_acc_view_purchase_price' => 'مشاهده قیمت خرید کالا',
            ),
            'امور مالی' => array(
                'wbsj_acc_view_finance' => 'مشاهده گردش مالی و تراکنش‌ها',
                'wbsj_acc_create_payment' => 'ثبت دریافت و پرداخت فاکتور',
                'wbsj_acc_create_expense' => 'ثبت هزینه',
                'wbsj_acc_view_customer_debt' => 'مشاهده مانده بدهی مشتریان',
                'wbsj_acc_manage_checks' => 'ثبت و تغییر وضعیت چک‌ها',
            ),
            'انبار' => array(
                'wbsj_acc_view_stock' => 'مشاهده موجودی و کاردکس',
                'wbsj_acc_manage_products' => 'ایجاد و ویرایش اطلاعات کالا',
                'wbsj_acc_adjust_stock' => 'اصلاح موجودی کالا',
                'wbsj_acc_manage_stock_documents' => 'ثبت اسناد ورود، خروج و انتقال انبار',
            ),
            'حسابداری' => array(
                'wbsj_acc_view_accounting' => 'مشاهده کدینگ، اسناد و دفاتر',
                'wbsj_acc_manage_accounting' => 'ثبت سند دستی و مدیریت کدینگ',
                'wbsj_acc_view_profit' => 'مشاهده سود و زیان و سودآوری',
            ),
            'مدیریت اطلاعات' => array(
                'wbsj_acc_export_data' => 'خروجی گرفتن از اطلاعات و گزارش‌ها',
            ),
            'پشتیبان‌گیری' => array(
                'wbsj_acc_manage_backups' => 'ایجاد، بررسی، دانلود و حذف نسخه‌های پشتیبان',
            ),
            'گزارش فعالیت و امنیت' => array(
                'wbsj_acc_view_audit_logs' => 'مشاهده گزارش فعالیت کاربران و عملیات',
                'wbsj_acc_manage_audit_logs' => 'مدیریت نگهداری گزارش‌ها و اتصال Discord',
            ),
        );
    }

    public function access_page() {
        if ( ! $this->user_can( 'wbsj_acc_manage_access' ) ) {
            wp_die( esc_html__( 'فقط مدیر سامانه WBSJ ACC یا مدیرکل وردپرس می‌تواند سطح دسترسی‌های افزونه را مدیریت کند.', 'wbsj-acc' ), 403 );
        }
        $profiles = $this->access_profiles();
        $users = get_users( array( 'orderby' => 'display_name', 'order' => 'ASC', 'number' => 250 ) );
        $this->header( 'سطوح دسترسی کاربران', 'تعریف نقش‌های تخصصی و واگذاری دسترسی حداقلی در WBSJ ACC' );
        echo '<div class="wbsj-acc-panel"><h2>نقش‌های آماده</h2><div class="wbsj-acc-grid">';
        foreach ( $profiles as $slug => $profile ) {
            echo '<div class="wbsj-acc-stat"><strong>' . esc_html( $profile['label'] ) . '</strong><p>' . esc_html( $profile['description'] ) . '</p><code>' . esc_html( $slug ) . '</code></div>';
        }
        echo '</div><p class="description">نقش‌های بالا فقط مجوزهای افزونه را اعطا می‌کنند و به کاربر اختیار مدیریت قالب، افزونه‌ها یا تنظیمات اصلی وردپرس نمی‌دهند.</p></div>';
        echo '<div class="wbsj-acc-panel"><h2>مجوزهای جزئی هر نقش</h2><p class="description">دسترسی هر نقش را به تفکیک مشاهده، ایجاد، ویرایش و قطعی‌سازی تنظیم کن. این مجوزها در سمت سرور نیز کنترل می‌شوند.</p>';
        $capability_groups = $this->access_capability_groups();
        foreach ( $profiles as $role_slug => $profile ) {
            $role_object = get_role( $role_slug );
            echo '<section class="wbsj-acc-role-permissions"><h3>' . esc_html( $profile['label'] ) . '</h3>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_role_caps"><input type="hidden" name="role_slug" value="' . esc_attr( $role_slug ) . '">';
            wp_nonce_field( 'wbsj_acc_save_role_caps_' . $role_slug );
            echo '<div class="wbsj-acc-grid">';
            foreach ( $capability_groups as $group_label => $capabilities ) {
                echo '<div class="wbsj-acc-stat"><strong>' . esc_html( $group_label ) . '</strong>';
                foreach ( $capabilities as $capability => $capability_label ) {
                    $cashier_cost_lock = ( 'wbsj_acc_cashier' === $role_slug && 'wbsj_acc_view_purchase_price' === $capability );
                    $enabled = ! $cashier_cost_lock && $role_object && $role_object->has_cap( $capability );
                    $disabled = $cashier_cost_lock ? ' disabled="disabled"' : '';
                    echo '<label class="wbsj-acc-check"><input type="checkbox" name="capabilities[]" value="' . esc_attr( $capability ) . '" ' . checked( $enabled, true, false ) . $disabled . '> ' . esc_html( $capability_label ) . '</label>';
                    if ( $cashier_cost_lock ) {
                        echo '<small class="description">این مجوز برای نقش صندوقدار همیشه غیرفعال است.</small>';
                    }
                }
                echo '</div>';
            }
            echo '</div><p><button class="button button-primary">ذخیره مجوزهای ' . esc_html( $profile['label'] ) . '</button></p></form></section>';
        }
        echo '</div>';
        echo '<div class="wbsj-acc-panel"><h2>اختصاص نقش به کاربران</h2>';
        if ( empty( $users ) ) {
            echo '<p class="wbsj-acc-empty">کاربری برای نمایش وجود ندارد.</p>';
        } else {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کاربر</th><th>نام کاربری</th><th>نقش فعلی افزونه</th><th>نقش جدید</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $users as $user ) {
                $current = '';
                foreach ( array_keys( $profiles ) as $role_slug ) {
                    if ( in_array( $role_slug, (array) $user->roles, true ) ) {
                        $current = $role_slug;
                        break;
                    }
                }
                echo '<tr><td>' . esc_html( $user->display_name ) . '</td><td>' . esc_html( $user->user_login ) . '</td><td>' . esc_html( $current && isset( $profiles[ $current ] ) ? $profiles[ $current ]['label'] : 'بدون نقش اختصاصی' ) . '</td><td>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbsj-acc-inline-form">';
                echo '<input type="hidden" name="action" value="wbsj_acc_assign_role"><input type="hidden" name="user_id" value="' . absint( $user->ID ) . '">';
                wp_nonce_field( 'wbsj_acc_assign_role_' . absint( $user->ID ) );
                echo '<select name="plugin_role"><option value="">بدون نقش اختصاصی</option>';
                foreach ( $profiles as $slug => $profile ) {
                    echo '<option value="' . esc_attr( $slug ) . '" ' . selected( $current, $slug, false ) . '>' . esc_html( $profile['label'] ) . '</option>';
                }
                echo '</select> <button class="button button-primary">ذخیره نقش</button></form></td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '<p class="description">تغییر نقش، نقش اصلی وردپرس کاربر را حذف نمی‌کند؛ فقط نقش‌های اختصاصی WBSJ ACC را جایگزین می‌کند. مدیرکل وردپرس همچنان همه دسترسی‌های افزونه را حفظ می‌کند.</p></div>';
        $this->footer();
    }

    public function save_role_caps() {
        if ( ! $this->user_can( 'wbsj_acc_manage_access' ) ) {
            wp_die( esc_html__( 'اجازه مدیریت نقش‌ها و مجوزهای WBSJ ACC را ندارید.', 'wbsj-acc' ), 403 );
        }
        $role_slug_value = $this->post_value( 'role_slug', '' );
        $role_slug = is_scalar( $role_slug_value ) ? sanitize_key( (string) $role_slug_value ) : '';
        $profiles = $this->access_profiles();
        if ( ! isset( $profiles[ $role_slug ] ) ) {
            $this->redirect( 'wbsj-acc-access', 'نقش انتخاب‌شده معتبر نیست.', 'error' );
        }
        check_admin_referer( 'wbsj_acc_save_role_caps_' . $role_slug );
        $role = get_role( $role_slug );
        if ( ! $role ) {
            $this->redirect( 'wbsj-acc-access', 'ساختار نقش پیدا نشد.', 'error' );
        }
        $allowed_caps = array();
        foreach ( $this->access_capability_groups() as $capabilities ) {
            $allowed_caps = array_merge( $allowed_caps, array_keys( $capabilities ) );
        }
        $submitted = array();
        if ( isset( $_POST['capabilities'] ) && is_array( $_POST['capabilities'] ) ) {
            foreach ( wp_unslash( $_POST['capabilities'] ) as $candidate_capability ) {
                if ( is_scalar( $candidate_capability ) ) {
                    $submitted[] = sanitize_key( (string) $candidate_capability );
                }
            }
        }
        $submitted = array_values( array_unique( array_intersect( $allowed_caps, $submitted ) ) );
        if ( 'wbsj_acc_cashier' === $role_slug ) {
            $submitted = array_values( array_diff( $submitted, array( 'wbsj_acc_view_purchase_price' ) ) );
        }
        foreach ( $allowed_caps as $capability ) {
            if ( in_array( $capability, $submitted, true ) ) {
                $role->add_cap( $capability );
            } else {
                $role->remove_cap( $capability );
            }
        }
        $overrides = get_option( 'wbsj_acc_role_cap_overrides', array() );
        if ( ! is_array( $overrides ) ) {
            $overrides = array();
        }
        $overrides[ $role_slug ] = $submitted;
        update_option( 'wbsj_acc_role_cap_overrides', $overrides, false );
        WBSJ_ACC_Database::refresh_role_capabilities();
        WBSJ_ACC_Services::log(
            'role_capabilities_updated',
            'role',
            0,
            $profiles[ $role_slug ]['label'] . ': ' . implode( ', ', $submitted )
        );
        $this->redirect( 'wbsj-acc-access', 'مجوزهای نقش با موفقیت ذخیره شد.' );
    }

    public function assign_role() {
        if ( ! $this->user_can( 'wbsj_acc_manage_access' ) ) {
            wp_die( esc_html__( 'اجازه اختصاص نقش‌های WBSJ ACC را ندارید.', 'wbsj-acc' ), 403 );
        }
        $user_id = absint( $this->post_value( 'user_id', 0 ) );
        check_admin_referer( 'wbsj_acc_assign_role_' . $user_id );
        $user = get_user_by( 'id', $user_id );
        if ( ! $user ) {
            $this->redirect( 'wbsj-acc-access', 'کاربر انتخاب‌شده پیدا نشد.', 'error' );
        }
        if ( in_array( 'administrator', (array) $user->roles, true ) ) {
            $this->redirect( 'wbsj-acc-access', 'برای حفظ دسترسی مدیرکل، نقش افزونه این حساب از این صفحه تغییر نمی‌کند.', 'warning' );
        }
        $profiles = $this->access_profiles();
        $new_role = sanitize_key( $this->post_value( 'plugin_role', '' ) );
        if ( '' !== $new_role && ! isset( $profiles[ $new_role ] ) ) {
            $this->redirect( 'wbsj-acc-access', 'نقش انتخاب‌شده معتبر نیست.', 'error' );
        }
        foreach ( array_keys( $profiles ) as $role_slug ) {
            $user->remove_role( $role_slug );
        }
        if ( '' !== $new_role ) {
            $user->add_role( $new_role );
        }
        WBSJ_ACC_Services::log( 'access_role_assigned', 'user', $user_id, $new_role ? $profiles[ $new_role ]['label'] : 'بدون نقش اختصاصی' );
        $this->redirect( 'wbsj-acc-access', 'سطح دسترسی کاربر با موفقیت به‌روزرسانی شد.' );
    }

    public function assets( $hook ) {
        if ( false === strpos( (string) $hook, 'wbsj-acc' ) ) {
            return;
        }

        $page_slug = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        $is_settings_page = ( 'wbsj-acc-settings' === $page_slug ) || ( false !== strpos( (string) $hook, 'wbsj-acc-settings' ) );
        if ( $is_settings_page ) {
            // Enqueue the complete WordPress media stack before our picker script.
            wp_enqueue_media();
        }

        wp_enqueue_style( 'dashicons' );
        wp_enqueue_style( 'wbsj-acc-admin', WBSJ_ACC_URL . 'admin/assets/css/admin.css', array( 'dashicons' ), WBSJ_ACC_VERSION );
        $script_dependencies = $is_settings_page ? array( 'jquery', 'media-editor' ) : array( 'jquery' );
        wp_enqueue_script( 'wbsj-acc-admin', WBSJ_ACC_URL . 'admin/assets/js/admin.js', $script_dependencies, WBSJ_ACC_VERSION, true );
        wp_localize_script( 'wbsj-acc-admin', 'WBSJACC', array( 'confirmIssue' => 'فاکتور قطعی شود؟ پس از قطعی‌سازی، ویرایش مستقیم آن امکان‌پذیر نیست.', 'invoiceFormUrl' => admin_url( 'admin.php?page=wbsj-acc-new-invoice' ), 'mediaUnavailable' => 'پنجره رسانه وردپرس در دسترس نیست؛ از قسمت بارگذاری مستقیم فایل لوگو استفاده کنید.' ) );
    }

    private function header( $title, $subtitle = '' ) {
        echo '<div class="wrap wbsj-acc-wrap"><div class="wbsj-acc-topbar"><div><div class="wbsj-acc-eyebrow">WBSJ / FINANCE SUITE</div><h1>' . esc_html( $title ) . '</h1>';
        if ( $subtitle ) {
            echo '<p>' . esc_html( $subtitle ) . '</p>';
        }
        echo '</div><a class="wbsj-acc-brand" href="https://wbsj.ir/" target="_blank" rel="noopener">WBSJ<span>ACC</span></a></div>';
        $this->notice();
    }

    private function footer() {
        echo '<div class="wbsj-acc-footer">WBSJ ACC <span>نسخه ' . esc_html( WBSJ_ACC_VERSION ) . '</span><a href="https://wbsj.ir/" target="_blank" rel="noopener">wbsj.ir</a></div></div>';
    }

    private function notice() {
        if ( empty( $_GET['wbsj_notice'] ) ) {
            return;
        }
        $message = sanitize_text_field( wp_unslash( $_GET['wbsj_notice'] ) );
        $type = empty( $_GET['wbsj_type'] ) ? 'success' : sanitize_key( wp_unslash( $_GET['wbsj_type'] ) );
        if ( ! in_array( $type, array( 'success', 'error', 'warning' ), true ) ) {
            $type = 'success';
        }
        echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
    }

    private function redirect( $page, $message, $type = 'success' ) {
        $url = add_query_arg( array( 'page' => $page, 'wbsj_notice' => rawurlencode( $message ), 'wbsj_type' => $type ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    private function redirect_catalog( $product_id, $message, $type = 'success' ) {
        $url = add_query_arg( array( 'page' => 'wbsj-acc-product-catalog', 'product_id' => absint( $product_id ), 'wbsj_notice' => rawurlencode( $message ), 'wbsj_type' => $type ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    private function user_can( $capability ) {
        if ( 'wbsj_acc_view_purchase_price' === $capability ) {
            return WBSJ_ACC_Database::can_view_purchase_price();
        }
        return current_user_can( $capability ) || current_user_can( 'manage_options' );
    }

    private function require_cap( $cap = 'wbsj_acc_manage' ) {
        if ( ! $this->user_can( $cap ) ) {
            wp_die( esc_html__( 'شما اجازه دسترسی به این بخش را ندارید.', 'wbsj-acc' ), 403 );
        }
    }

    private function post_value( $key, $default = '' ) {
        return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : $default;
    }

    private function money( $amount ) {
        return WBSJ_ACC_Currency::format( $amount );
    }

    private function date_value() {
        return WBSJ_ACC_Reports::format_date( current_time( 'Y-m-d' ) );
    }

    public function dashboard() {
        $this->require_cap( 'wbsj_acc_access' );
        global $wpdb;
        $invoices = WBSJ_ACC_Database::table( 'invoices' );
        $expenses = WBSJ_ACC_Database::table( 'expenses' );
        $stock = WBSJ_ACC_Database::table( 'stock' );
        $products = WBSJ_ACC_Database::table( 'products' );
        $today = current_time( 'Y-m-d' );
        $month = current_time( 'Y-m' );
        $can_sales = $this->user_can( 'wbsj_acc_view_sales' );
        $can_purchases = $this->user_can( 'wbsj_acc_view_purchases' );
        $can_finance = $this->user_can( 'wbsj_acc_view_finance' );
        $can_debt = $this->user_can( 'wbsj_acc_view_customer_debt' );
        $can_stock = $this->user_can( 'wbsj_acc_view_stock' );
        $can_profit = $this->user_can( 'wbsj_acc_view_profit' );
        $can_cost = $this->user_can( 'wbsj_acc_view_purchase_price' );
        $this->header( 'داشبورد مدیریت', 'نمای کلی عملکرد مالی و عملیاتی کسب‌وکار' );
        echo '<div class="wbsj-acc-grid wbsj-acc-kpis">';
        $has_metrics = false;
        if ( $can_sales ) {
            $sales_today = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='sale' AND status='issued' AND invoice_date=%s", $today ) );
            $sales_month = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='sale' AND status='issued' AND DATE_FORMAT(invoice_date,'%%Y-%%m')=%s", $month ) );
            $this->metric( 'فروش امروز', $this->money( $sales_today ), 'فاکتورهای قطعی امروز', 'blue' );
            $this->metric( 'فروش این ماه', $this->money( $sales_month ), 'مجموع فروش قطعی', 'violet' );
            $has_metrics = true;
        }
        if ( $can_purchases ) {
            $purchase_month = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='purchase' AND status='issued' AND DATE_FORMAT(invoice_date,'%%Y-%%m')=%s", $month ) );
            $service_month = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='service' AND status='issued' AND DATE_FORMAT(invoice_date,'%%Y-%%m')=%s", $month ) );
            $payable = (int) $wpdb->get_var( "SELECT COALESCE(SUM(due),0) FROM $invoices WHERE type IN ('purchase','service') AND status='issued'" );
            $this->metric( 'خرید این ماه', $this->money( $purchase_month ), 'مجموع خرید قطعی کالا', 'orange' );
            $this->metric( 'دستمزد و خدمات این ماه', $this->money( $service_month ), 'فاکتورهای خدمات قطعی نصاب‌ها', 'violet' );
            $this->metric( 'بدهی تأمین‌کنندگان و نصاب‌ها', $this->money( $payable ), 'مانده فاکتورهای خرید و خدمات', 'slate' );
            $has_metrics = true;
        }
        if ( $can_finance ) {
            $expense_month = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $expenses WHERE DATE_FORMAT(expense_date,'%%Y-%%m')=%s", $month ) );
            $month_start = current_time( 'Y-m-01' );
            $cash_position = WBSJ_ACC_Reports::cash_flow( $month_start, $today );
            $this->metric( 'هزینه این ماه', $this->money( $expense_month ), 'هزینه‌های ثبت‌شده', 'rose' );
            $this->metric( 'مانده صندوق و بانک', $this->money( $cash_position['closing'] ), 'مانده حساب‌های متصل به خزانه', 'green' );
            $has_metrics = true;
        }
        if ( $can_debt ) {
            $receivable = (int) $wpdb->get_var( "SELECT COALESCE(SUM(due),0) FROM $invoices WHERE type='sale' AND status='issued'" );
            $this->metric( 'مطالبات مشتریان', $this->money( $receivable ), 'مانده فاکتورهای فروش', 'green' );
            $has_metrics = true;
        }
        if ( $can_stock ) {
            $product_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $products WHERE status='active'" );
            $low_stock = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $products p LEFT JOIN (SELECT product_id,SUM(quantity) qty FROM $stock GROUP BY product_id) s ON s.product_id=p.id WHERE p.status='active' AND p.track_stock=1 AND COALESCE(s.qty,0)<=p.min_stock" );
            $this->metric( 'کالاهای فعال', number_format_i18n( $product_count ), 'تعداد کالاهای تعریف‌شده', 'blue' );
            $this->metric( 'کالاهای کم‌موجود', number_format_i18n( $low_stock ), 'بر اساس حداقل موجودی', $low_stock ? 'rose' : 'green' );
            $has_metrics = true;
        }
        if ( $can_profit ) {
            $month_profit = WBSJ_ACC_Reports::profit_and_loss( current_time( 'Y-m-01' ), $today );
            $this->metric( 'سود / زیان خالص این ماه', $this->money( $month_profit['net_profit'] ), 'بر اساس اسناد حسابداری قطعی', 'violet' );
            $has_metrics = true;
        }
        if ( $can_cost ) {
            $inventory_position = WBSJ_ACC_Reports::inventory_report( $today );
            $this->metric( 'ارزش موجودی انبار', $this->money( $inventory_position['value'] ), 'مقدار × میانگین بهای ثبت‌شده', 'orange' );
            $has_metrics = true;
        }
        if ( ! $has_metrics ) {
            echo '<div class="wbsj-acc-empty">برای نمایش شاخص‌های داشبورد، مجوز مشاهده مربوطه باید توسط مدیر سامانه فعال شود.</div>';
        }
        echo '</div>';
        $this->render_dashboard_navigation();
        $visible_types = array();
        if ( $can_sales ) { $visible_types[] = 'sale'; }
        if ( $can_purchases ) { $visible_types[] = 'purchase'; $visible_types[] = 'service'; }
        if ( $visible_types ) {
            $quoted_types = "'" . implode( "','", array_map( 'esc_sql', $visible_types ) ) . "'";
            $latest = $wpdb->get_results( "SELECT * FROM $invoices WHERE type IN ($quoted_types) ORDER BY id DESC LIMIT 6" );
            echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>آخرین فاکتورها</h2><p>فقط اسنادی که مجوز مشاهده آن‌ها را داری.</p></div><div>';
            if ( $this->user_can( 'wbsj_acc_create_sales' ) ) {
                echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=sale' ) ) . '">فاکتور فروش</a> ';
            }
            if ( $this->user_can( 'wbsj_acc_create_purchases' ) ) {
                echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=purchase' ) ) . '">فاکتور خرید</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=service' ) ) . '">فاکتور خدمات</a>';
            }
            echo '</div></div>';
            $this->invoice_table( $latest );
            echo '</div>';
        }
        echo '<div class="wbsj-acc-footnote">مبالغ به ' . esc_html( WBSJ_ACC_Currency::label() ) . ' نمایش داده می‌شوند. هر شاخص فقط برای کاربران دارای مجوز مربوطه نمایش داده می‌شود.</div>';
        $this->footer();
    }


    /**
     * Categorized shortcuts for the dashboard. Capability checks are repeated
     * at render time so hidden menu links never expose pages to unauthorized users.
     */
    private function dashboard_navigation_groups() {
        $groups = array(
            'فروش و طرف‌حساب‌ها' => array(
                'icon' => 'cart',
                'items' => array(
                    array( 'slug' => 'wbsj-acc-invoices', 'title' => 'فاکتورها', 'description' => 'مشاهده و پیگیری فاکتورهای فروش و خرید', 'icon' => 'media-spreadsheet', 'any_caps' => array( 'wbsj_acc_view_sales', 'wbsj_acc_view_purchases' ) ),
                    array( 'slug' => 'wbsj-acc-new-invoice&type=sale', 'title' => 'فاکتور فروش جدید', 'description' => 'ثبت فروش کالا و خدمات به مشتری', 'icon' => 'plus-alt', 'cap' => 'wbsj_acc_create_sales' ),
                    array( 'slug' => 'wbsj-acc-new-invoice&type=purchase', 'title' => 'فاکتور خرید جدید', 'description' => 'ثبت خرید کالا از تأمین‌کننده', 'icon' => 'download', 'cap' => 'wbsj_acc_create_purchases' ),
                    array( 'slug' => 'wbsj-acc-service-invoices', 'title' => 'فاکتورهای خدمات', 'description' => 'مشاهده دستمزد نصاب‌ها و خدمات ثبت‌شده', 'icon' => 'admin-tools', 'cap' => 'wbsj_acc_view_purchases' ),
                    array( 'slug' => 'wbsj-acc-customers', 'title' => 'مشتریان', 'description' => 'پرونده مالی، بدهی و گردش حساب مشتریان', 'icon' => 'groups', 'cap' => 'wbsj_acc_contacts' ),
                    array( 'slug' => 'wbsj-acc-suppliers', 'title' => 'تأمین‌کنندگان و نصاب‌ها', 'description' => 'مدیریت فروشندگان و ارائه‌دهندگان خدمات', 'icon' => 'businessperson', 'cap' => 'wbsj_acc_contacts' ),
                    array( 'slug' => 'wbsj-acc-returns', 'title' => 'برگشت از خرید و فروش', 'description' => 'ثبت مرجوعی کالا و اصلاح حساب‌ها', 'icon' => 'undo', 'cap' => 'wbsj_acc_returns' ),
                ),
            ),
            'کالا و انبار' => array(
                'icon' => 'products',
                'items' => array(
                    array( 'slug' => 'wbsj-acc-products', 'title' => 'مدیریت کالاها', 'description' => 'تعریف کالا، قیمت و موجودی', 'icon' => 'products', 'any_caps' => array( 'wbsj_acc_view_stock', 'wbsj_acc_manage_products' ) ),
                    array( 'slug' => 'wbsj-acc-warehouses', 'title' => 'انبارها', 'description' => 'مدیریت انبارها و محل نگهداری کالا', 'icon' => 'database', 'cap' => 'wbsj_acc_inventory' ),
                    array( 'slug' => 'wbsj-acc-stock-documents', 'title' => 'اسناد انبار', 'description' => 'رسید، حواله و انتقال بین انبارها', 'icon' => 'archive', 'cap' => 'wbsj_acc_inventory' ),
                    array( 'slug' => 'wbsj-acc-stock-ledger', 'title' => 'کاردکس انبار', 'description' => 'مشاهده گردش ورود و خروج کالا', 'icon' => 'list-view', 'cap' => 'wbsj_acc_inventory' ),
                    array( 'slug' => 'wbsj-acc-reservations', 'title' => 'رزرو موجودی', 'description' => 'مشاهده و آزادسازی کالاهای رزروشده', 'icon' => 'lock', 'cap' => 'wbsj_acc_inventory' ),
                    array( 'slug' => 'wbsj-acc-product-catalog', 'title' => 'کاتالوگ پیشرفته کالا', 'description' => 'دسته‌بندی، ویژگی‌ها و اطلاعات تکمیلی', 'icon' => 'screenoptions', 'cap' => 'wbsj_acc_catalog_manage' ),
                    array( 'slug' => 'wbsj-acc-barcode-label', 'title' => 'چاپ برچسب بارکد', 'description' => 'طراحی و چاپ برچسب کالاها', 'icon' => 'tag', 'cap' => 'wbsj_acc_catalog_manage' ),
                    array( 'slug' => 'wbsj-acc-import', 'title' => 'ورود و خروج اطلاعات', 'description' => 'درون‌ریزی و خروجی گرفتن از اطلاعات', 'icon' => 'migrate', 'cap' => 'wbsj_acc_import_export' ),
                ),
            ),
            'مالی و حسابداری' => array(
                'icon' => 'money-alt',
                'items' => array(
                    array( 'slug' => 'wbsj-acc-payments', 'title' => 'دریافت و پرداخت', 'description' => 'ثبت و مشاهده دریافت‌ها و پرداخت‌ها', 'icon' => 'money-alt', 'cap' => 'wbsj_acc_access_payments' ),
                    array( 'slug' => 'wbsj-acc-expenses', 'title' => 'هزینه‌ها', 'description' => 'ثبت هزینه‌های جاری و عملیاتی', 'icon' => 'money', 'cap' => 'wbsj_acc_access_expenses' ),
                    array( 'slug' => 'wbsj-acc-treasury', 'title' => 'صندوق و بانک', 'description' => 'مدیریت حساب‌ها و گردش خزانه', 'icon' => 'bank', 'cap' => 'wbsj_acc_view_treasury' ),
                    array( 'slug' => 'wbsj-acc-checks', 'title' => 'مدیریت چک‌ها', 'description' => 'ثبت، پیگیری و تغییر وضعیت چک‌ها', 'icon' => 'media-spreadsheet', 'cap' => 'wbsj_acc_manage_checks' ),
                    array( 'slug' => 'wbsj-acc-chart', 'title' => 'کدینگ حساب‌ها', 'description' => 'مدیریت سرفصل‌ها و حساب‌های مالی', 'icon' => 'editor-table', 'cap' => 'wbsj_acc_manage_accounting' ),
                    array( 'slug' => 'wbsj-acc-journals', 'title' => 'اسناد حسابداری', 'description' => 'مشاهده اسناد و ثبت‌های حسابداری', 'icon' => 'media-text', 'cap' => 'wbsj_acc_manage_accounting' ),
                    array( 'slug' => 'wbsj-acc-trial-balance', 'title' => 'تراز آزمایشی و دفاتر', 'description' => 'بررسی مانده حساب‌ها و دفاتر', 'icon' => 'chart-bar', 'cap' => 'wbsj_acc_view_accounting' ),
                    array( 'slug' => 'wbsj-acc-periods', 'title' => 'دوره‌های مالی', 'description' => 'مدیریت دوره‌ها و بستن سال مالی', 'icon' => 'calendar-alt', 'cap' => 'wbsj_acc_periods' ),
                    array( 'slug' => 'wbsj-acc-reconciliation', 'title' => 'تطبیق بانکی', 'description' => 'تطبیق گردش بانک با اسناد مالی', 'icon' => 'randomize', 'cap' => 'wbsj_acc_reconciliation' ),
                ),
            ),
            'گزارش‌ها و پروژه‌ها' => array(
                'icon' => 'chart-pie',
                'items' => array(
                    array( 'slug' => 'wbsj-acc-reports', 'title' => 'گزارش‌های مدیریتی', 'description' => 'گزارش فروش، خرید، انبار و سود و زیان', 'icon' => 'chart-pie', 'cap' => 'wbsj_acc_view_reports' ),
                    array( 'slug' => 'wbsj-acc-projects', 'title' => 'پروژه‌ها و خدمات', 'description' => 'هزینه‌ها، درآمدها و تسویه پروژه‌ها', 'icon' => 'clipboard', 'cap' => 'wbsj_acc_projects' ),
                ),
            ),
            'تنظیمات و یکپارچه‌سازی' => array(
                'icon' => 'admin-generic',
                'items' => array(
                    array( 'slug' => 'wbsj-acc-settings', 'title' => 'تنظیمات سیستم', 'description' => 'اطلاعات شرکت، لوگو، قالب فاکتور و واحد پول', 'icon' => 'admin-generic', 'cap' => 'wbsj_acc_settings' ),
                    array( 'slug' => 'wbsj-acc-sms', 'title' => 'پیامک و کمپین‌ها', 'description' => 'اتصال ملی پیامک، پیام‌های آماده، یادآوری و ارسال لینک فاکتور', 'icon' => 'email-alt', 'cap' => 'wbsj_acc_settings' ),
                    array( 'slug' => 'wbsj-acc-telegram', 'title' => 'اتصال تلگرام', 'description' => 'ربات، اعلان‌ها و ارسال فاکتورها', 'icon' => 'format-chat', 'cap' => 'wbsj_acc_settings' ),
                    array( 'slug' => 'wbsj-acc-woocommerce', 'title' => 'اتصال WooCommerce', 'description' => 'همگام‌سازی فروشگاه، سفارش‌ها و موجودی', 'icon' => 'cart', 'cap' => 'wbsj_acc_settings', 'requires_woocommerce' => true ),
                    array( 'slug' => 'wbsj-acc-access', 'title' => 'سطوح دسترسی', 'description' => 'مدیریت نقش‌ها و مجوز کاربران', 'icon' => 'admin-users', 'cap' => 'wbsj_acc_manage_access' ),
                    array( 'slug' => 'wbsj-acc-logs', 'title' => 'گزارش فعالیت و LOG', 'description' => 'ردیابی عملیات کاربران، فاکتورها، انبار و امور مالی', 'icon' => 'list-view', 'cap' => 'wbsj_acc_view_audit_logs' ),
                    array( 'slug' => 'wbsj-acc-backups', 'title' => 'پشتیبان‌گیری و بازیابی', 'description' => 'ساخت و بازیابی نسخه پشتیبان', 'icon' => 'backup', 'cap' => 'wbsj_acc_manage_backups' ),
                ),
            ),
        );
        return $groups;
    }

    private function render_dashboard_navigation() {
        $groups = $this->dashboard_navigation_groups();
        echo '<div class="wbsj-acc-dashboard-nav">';
        echo '<div class="wbsj-acc-dashboard-nav-heading"><div><span class="wbsj-acc-dashboard-eyebrow">QUICK ACCESS</span><h2>دسترسی سریع به بخش‌ها</h2><p>ابزارهای پرکاربرد و تخصصی، مرتب‌شده بر اساس نوع فعالیت</p></div><span class="wbsj-acc-dashboard-nav-count">' . number_format_i18n( count( $groups ) ) . ' دسته‌بندی</span></div>';
        $group_index = 0;
        foreach ( $groups as $group_title => $group ) {
            $visible_items = array();
            foreach ( $group['items'] as $item ) {
                if ( ! empty( $item['requires_woocommerce'] ) && ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WBSJ_ACC_WooCommerce' ) ) ) {
                    continue;
                }
                if ( ! empty( $item['any_caps'] ) ) {
                    $has_any_capability = false;
                    foreach ( $item['any_caps'] as $required_capability ) {
                        if ( $this->user_can( $required_capability ) ) {
                            $has_any_capability = true;
                            break;
                        }
                    }
                    if ( ! $has_any_capability ) {
                        continue;
                    }
                } elseif ( empty( $item['cap'] ) || ! $this->user_can( $item['cap'] ) ) {
                    continue;
                }
                $visible_items[] = $item;
            }
            if ( empty( $visible_items ) ) {
                continue;
            }
            $group_index++;
            echo '<details class="wbsj-acc-nav-group" ' . ( 1 === $group_index ? 'open' : '' ) . '>';
            echo '<summary><span class="wbsj-acc-nav-group-icon"><span class="dashicons dashicons-' . esc_attr( $group['icon'] ) . '"></span></span><span class="wbsj-acc-nav-group-title">' . esc_html( $group_title ) . '<small>' . number_format_i18n( count( $visible_items ) ) . ' بخش</small></span><span class="wbsj-acc-nav-chevron dashicons dashicons-arrow-down-alt2"></span></summary>';
            echo '<div class="wbsj-acc-nav-grid">';
            foreach ( $visible_items as $item ) {
                $parts = explode( '&', $item['slug'], 2 );
                $slug = $parts[0];
                $query = isset( $parts[1] ) ? '&' . $parts[1] : '';
                $url = admin_url( 'admin.php?page=' . $slug . $query );
                echo '<a class="wbsj-acc-nav-card" href="' . esc_url( $url ) . '">';
                echo '<span class="wbsj-acc-nav-card-icon"><span class="dashicons dashicons-' . esc_attr( $item['icon'] ) . '"></span></span>';
                echo '<span class="wbsj-acc-nav-card-copy"><strong>' . esc_html( $item['title'] ) . '</strong><small>' . esc_html( $item['description'] ) . '</small></span>';
                echo '<span class="wbsj-acc-nav-card-arrow dashicons dashicons-arrow-left-alt2"></span>';
                echo '</a>';
            }
            echo '</div></details>';
        }
        echo '</div>';
    }

    private function metric( $label, $value, $hint, $tone ) {
        echo '<div class="wbsj-acc-card"><div class="wbsj-acc-card-top"><span>' . esc_html( $label ) . '</span><i class="tone-' . esc_attr( $tone ) . '"></i></div><strong>' . esc_html( $value ) . '</strong><small>' . esc_html( $hint ) . '</small></div>';
    }

    private function invoice_table( $rows ) {
        global $wpdb;
        if ( empty( $rows ) ) {
            echo '<div class="wbsj-acc-empty">هنوز فاکتوری ثبت نشده است.</div>';
            return;
        }
        echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>شماره</th><th>نوع</th><th>طرف حساب</th><th>تاریخ</th><th>مبلغ کل</th><th>مانده (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
        foreach ( $rows as $row ) {
            $is_supplier_document = in_array( $row->type, array( 'purchase', 'service' ), true );
            $table = WBSJ_ACC_Database::table( $is_supplier_document ? 'suppliers' : 'customers' );
            $party = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM $table WHERE id = %d", $row->party_id ) );
            $type_label = ( 'sale' === $row->type ) ? 'فروش' : ( 'service' === $row->type ? 'خدمات' : 'خرید' );
            $status_label = ( 'issued' === $row->status ) ? 'قطعی' : ( 'void' === $row->status ? 'باطل' : 'پیش‌نویس' );
            echo '<tr><td><strong>' . esc_html( $row->invoice_no ) . '</strong></td><td>' . esc_html( $type_label ) . '</td><td>' . esc_html( $party ?: '—' ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $row->invoice_date ) ) . '</td><td>' . esc_html( $this->money( $row->total ) ) . '</td><td>' . esc_html( $this->money( $row->due ) ) . '</td><td><span class="wbsj-acc-status status-' . esc_attr( $row->status ) . '">' . esc_html( $status_label ) . '</span></td><td><a href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-invoices&view=' . absint( $row->id ) ) ) . '">مشاهده</a></td></tr>';
        }
        echo '</tbody></table></div>';
    }

    public function customers() { $this->contacts_page( 'customer' ); }
    public function suppliers() { $this->contacts_page( 'supplier' ); }

    private function contacts_page( $kind ) {
        $this->require_cap( 'wbsj_acc_contacts' );
        global $wpdb;
        $is_supplier = ( 'supplier' === $kind );
        $table = WBSJ_ACC_Database::table( $is_supplier ? 'suppliers' : 'customers' );
        $edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
        $editing = $edit_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id=%d AND status='active'", $edit_id ) ) : null;
        if ( $edit_id && ! $editing ) {
            $this->redirect( $is_supplier ? 'wbsj-acc-suppliers' : 'wbsj-acc-customers', 'طرف‌حساب موردنظر پیدا نشد.', 'error' );
        }
        $search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $selected_customer_id = ( ! $is_supplier && isset( $_GET['customer_id'] ) ) ? absint( $_GET['customer_id'] ) : 0;
        $debtors_only = ( ! $is_supplier && ! empty( $_GET['debtors_only'] ) );
        if ( $search ) {
            $like = '%' . $wpdb->esc_like( $search ) . '%';
            $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status='active' AND (name LIKE %s OR phone LIKE %s OR company_name LIKE %s) ORDER BY name ASC LIMIT 300", $like, $like, $like ) );
        } else {
            $rows = $wpdb->get_results( "SELECT * FROM $table WHERE status='active' ORDER BY name ASC LIMIT 300" );
        }
        $title = $is_supplier ? 'مدیریت تأمین‌کنندگان' : 'مدیریت مشتریان';
        $this->header( $title, 'پرونده اشخاص، اطلاعات تجاری و خلاصه گردش مالی' );
        echo '<div class="wbsj-acc-columns"><div class="wbsj-acc-panel"><h2>' . ( $editing ? 'ویرایش اطلاعات' : 'ثبت ' . ( $is_supplier ? 'تأمین‌کننده' : 'مشتری' ) ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="wbsj_acc_save_contact"><input type="hidden" name="kind" value="' . esc_attr( $kind ) . '"><input type="hidden" name="contact_id" value="' . absint( $editing->id ?? 0 ) . '">';
        wp_nonce_field( 'wbsj_acc_save_contact' );
        $v = static function ( $key, $default = '' ) use ( $editing ) { return $editing && isset( $editing->$key ) ? $editing->$key : $default; };
        $this->field( 'نام شخص / شرکت', 'name', $v( 'name' ), 'text', true );
        $this->field( 'نام حقوقی شرکت', 'company_name', $v( 'company_name' ) );
        $this->field( 'شماره موبایل', 'phone', $v( 'phone' ) );
        $this->field( 'تلفن ثابت', 'landline', $v( 'landline' ) );
        $this->field( 'ایمیل', 'email', $v( 'email' ), 'email' );
        $this->field( 'کد ملی / شناسه ملی', 'national_id', $v( 'national_id' ) );
        $this->field( 'کد پستی', 'postal_code', $v( 'postal_code' ) );
        $this->field( 'گروه طرف‌حساب', 'group_name', $v( 'group_name' ) );
        if ( ! $is_supplier ) {
            echo '<label class="wbsj-acc-field"><span>نوع مشتری</span><select name="customer_type">';
            foreach ( array( 'normal' => 'عادی', 'wholesale' => 'عمده', 'partner' => 'همکار' ) as $key => $label ) {
                echo '<option value="' . esc_attr( $key ) . '" ' . selected( $v( 'customer_type', 'normal' ), $key, false ) . '>' . esc_html( $label ) . '</option>';
            }
            echo '</select></label>';
            echo '<div class="wbsj-acc-panel" style="padding:12px;margin:12px 0;background:#f8fafc"><strong>تنظیمات پیامک مشتری</strong>';
            echo '<label class="wbsj-acc-check" style="display:block;margin-top:8px"><input type="checkbox" name="sms_marketing_consent" value="1" ' . checked( ! empty( $v( 'sms_marketing_consent', 0 ) ), true, false ) . '> رضایت دریافت پیامک‌های تبلیغاتی و کمپین‌ها</label>';
            echo '<label class="wbsj-acc-check" style="display:block;margin-top:6px"><input type="checkbox" name="sms_opt_out" value="1" ' . checked( ! empty( $v( 'sms_opt_out', 0 ) ), true, false ) . '> عدم ارسال پیامک (مسدودسازی همه پیام‌ها)</label></div>';
        }
        $this->field( 'سقف اعتبار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'credit_limit', $v( 'credit_limit', 0 ), 'number' );
        $this->field( 'تخفیف اختصاصی (%)', 'discount_percent', $v( 'discount_percent', 0 ), 'number' );
        $this->field( 'اطلاعات بانکی', 'bank_details', $v( 'bank_details' ), 'textarea' );
        $this->field( 'نشانی', 'address', $v( 'address' ), 'textarea' );
        $this->field( 'یادداشت', 'notes', $v( 'notes' ), 'textarea' );
        echo '<button class="button button-primary button-large">' . ( $editing ? 'ذخیره تغییرات' : 'ثبت اطلاعات' ) . '</button>';
        if ( $editing ) {
            echo ' <a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . ( $is_supplier ? 'wbsj-acc-suppliers' : 'wbsj-acc-customers' ) ) ) . '">انصراف</a>';
        }
        echo '</form></div><div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><h2>فهرست ' . ( $is_supplier ? 'تأمین‌کنندگان' : 'مشتریان' ) . '</h2><span class="wbsj-acc-count">' . number_format_i18n( count( $rows ) ) . ' مورد</span></div>';
        echo '<form method="get" class="wbsj-acc-inline-form"><input type="hidden" name="page" value="' . esc_attr( $is_supplier ? 'wbsj-acc-suppliers' : 'wbsj-acc-customers' ) . '"><label class="wbsj-acc-field"><span>جستجوی نام، شرکت یا تلفن</span><input type="search" name="s" value="' . esc_attr( $search ) . '" placeholder="نام مشتری یا شماره تماس"></label><button class="button">جستجو</button>';
        if ( ! $is_supplier ) { echo '<a class="button ' . ( $debtors_only ? 'button-primary' : '' ) . '" href="' . esc_url( add_query_arg( array( 'page' => 'wbsj-acc-customers', 'debtors_only' => 1, 's' => $search ), admin_url( 'admin.php' ) ) ) . '">فقط بدهکاران (بیشترین بدهی اول)</a>'; }
        echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . ( $is_supplier ? 'wbsj-acc-suppliers' : 'wbsj-acc-customers' ) ) ) . '">پاک کردن</a></form>';
        if ( $rows ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>نام</th><th>تلفن</th><th>مجموع فاکتور</th><th>پرداخت‌شده</th><th>مانده (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>عملیات</th></tr></thead><tbody>';
            $contact_rows = array();
            foreach ( $rows as $row ) {
                $row->_wbsj_summary = WBSJ_ACC_Operations::contact_summary( $kind, $row->id );
                $contact_rows[] = $row;
            }
            if ( $debtors_only ) {
                $contact_rows = array_values( array_filter( $contact_rows, static function ( $row ) { return (int) $row->_wbsj_summary['due_total'] > 0; } ) );
            }
            if ( ! $is_supplier ) {
                usort( $contact_rows, static function ( $a, $b ) { return (int) $b->_wbsj_summary['due_total'] <=> (int) $a->_wbsj_summary['due_total']; } );
            }
            foreach ( $contact_rows as $row ) {
                $summary = $row->_wbsj_summary;
                $edit_url = add_query_arg( array( 'page' => ( $is_supplier ? 'wbsj-acc-suppliers' : 'wbsj-acc-customers' ), 'edit' => (int) $row->id ), admin_url( 'admin.php' ) );
                $detail_url = add_query_arg( array( 'page' => 'wbsj-acc-customers', 'customer_id' => (int) $row->id ), admin_url( 'admin.php' ) );
                if ( $can_manage_products ) {
                    $product_actions[] = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline" onsubmit="return confirm(\'کالا از فهرست فعال خارج شود؟\')"><input type="hidden" name="action" value="wbsj_acc_archive_product"><input type="hidden" name="product_id" value="' . absint( $row->id ) . '">';
                    ob_start(); wp_nonce_field( 'wbsj_acc_archive_product_' . absint( $row->id ) ); $product_actions[] = ob_get_clean();
                    $product_actions[] = '<button class="button-link-delete">حذف از فهرست</button></form>';
                }
                echo '<tr><td><strong>' . esc_html( $row->name ) . '</strong><br><small>' . esc_html( $row->company_name ) . '</small></td><td>' . esc_html( $row->phone ) . '</td><td>' . esc_html( $this->money( $summary['invoice_total'] ) ) . '</td><td>' . esc_html( $this->money( $summary['paid_total'] ) ) . '</td><td>' . esc_html( $this->money( $summary['due_total'] ) ) . '</td><td>';
                if ( ! $is_supplier ) { echo '<a class="button button-small" href="' . esc_url( $detail_url ) . '">پرونده مالی</a> '; }
                echo '<a class="button button-small" href="' . esc_url( $edit_url ) . '">ویرایش پرونده</a></td></tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="wbsj-acc-empty">هنوز موردی ثبت نشده است.</div>';
        }
        echo '</div></div>';
        if ( ! $is_supplier && $selected_customer_id ) {
            $customer = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id=%d", $selected_customer_id ) );
            if ( $customer ) {
                $invoice_rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,invoice_no,invoice_date,total,paid,due,status FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE type='sale' AND party_id=%d AND status IN ('issued','void') ORDER BY invoice_date DESC,id DESC", $selected_customer_id ) );
                $payment_rows = $wpdb->get_results( $wpdb->prepare( "SELECT id,amount,payment_date,method,tracking_code,invoice_id FROM " . WBSJ_ACC_Database::table( 'payments' ) . " WHERE party_id=%d AND direction='in' ORDER BY payment_date DESC,id DESC", $selected_customer_id ) );
                $summary = WBSJ_ACC_Operations::contact_summary( 'customer', $selected_customer_id );
                echo '<div class="wbsj-acc-panel"><h2>پرونده مالی: ' . esc_html( $customer->name ) . '</h2><div class="wbsj-acc-detail-grid"><div><span>مجموع فاکتورها</span><strong>' . esc_html( $this->money( $summary['invoice_total'] ) ) . '</strong></div><div><span>دریافت‌ها</span><strong>' . esc_html( $this->money( $summary['paid_total'] ) ) . '</strong></div><div><span>بدهی</span><strong>' . esc_html( $this->money( $summary['due_total'] ) ) . '</strong></div><div><span>بستانکاری محاسباتی</span><strong>' . esc_html( $this->money( max( 0, $summary['paid_total'] - $summary['invoice_total'] ) ) ) . '</strong></div></div>';
                echo '<div class="wbsj-acc-panel" style="margin:18px 0;background:#f8fafc;border:1px solid #e2e8f0"><h3>خروجی صورت‌حساب مشتری</h3><p>بازه زمانی را مشخص کن و گزارش کامل یا تفکیک‌شده را برای چاپ یا ذخیره PDF دریافت کن.</p><form method="get" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" target="_blank" class="wbsj-acc-inline-form"><input type="hidden" name="action" value="wbsj_acc_customer_statement"><input type="hidden" name="customer_id" value="' . absint( $customer->id ) . '">';
                wp_nonce_field( 'wbsj_acc_customer_statement_' . absint( $customer->id ) );
                echo '<label class="wbsj-acc-field"><span>از تاریخ</span><input type="text" class="wbsj-acc-jalali-date" name="date_from" value="' . esc_attr( WBSJ_ACC_Reports::format_date( current_time( 'Y-m-01' ) ) ) . '" placeholder="۱۴۰۵/۰۹/۰۱" required></label><label class="wbsj-acc-field"><span>تا تاریخ</span><input type="text" class="wbsj-acc-jalali-date" name="date_to" value="' . esc_attr( WBSJ_ACC_Reports::format_date( current_time( 'Y-m-d' ) ) ) . '" placeholder="۱۴۰۵/۰۹/۳۰" required></label><div class="wbsj-acc-statement-actions"><button class="button button-primary" type="submit" name="mode" value="all">خروجی کامل: کالاها و پرداخت‌ها</button> <button class="button" type="submit" name="mode" value="goods">فقط کالاهای تحویلی</button> <button class="button" type="submit" name="mode" value="payments">فقط پرداخت‌ها</button></div></form><p class="description">گزارش کامل شامل مانده اول دوره، خریدها، برگشت کالا، دریافت‌ها، استردادها و مانده پایان دوره است. فایل PDF از پنجره چاپ مرورگر و گزینه «ذخیره به‌صورت PDF» دریافت می‌شود.</p></div>';
                echo '<h3>فاکتورهای صادرشده</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>شماره فاکتور</th><th>تاریخ</th><th>مبلغ</th><th>پرداخت‌شده</th><th>مانده (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>وضعیت</th></tr></thead><tbody>';
                foreach ( $invoice_rows as $invrow ) { echo '<tr><td><a href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-invoices&view=' . absint( $invrow->id ) ) ) . '">' . esc_html( $invrow->invoice_no ) . '</a></td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $invrow->invoice_date ) ) . '</td><td>' . esc_html( $this->money( $invrow->total ) ) . '</td><td>' . esc_html( $this->money( $invrow->paid ) ) . '</td><td>' . esc_html( $this->money( $invrow->due ) ) . '</td><td>' . esc_html( $invrow->status ) . '</td></tr>'; }
                if ( ! $invoice_rows ) { echo '<tr><td colspan="6">فاکتوری ثبت نشده است.</td></tr>'; }
                echo '</tbody></table></div><h3>دریافت‌ها</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>تاریخ</th><th>مبلغ</th><th>روش</th><th>شماره پیگیری</th></tr></thead><tbody>';
                foreach ( $payment_rows as $payrow ) { echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $payrow->payment_date ) ) . '</td><td>' . esc_html( $this->money( $payrow->amount ) ) . '</td><td>' . esc_html( $payrow->method ) . '</td><td>' . esc_html( $payrow->tracking_code ) . '</td></tr>'; }
                if ( ! $payment_rows ) { echo '<tr><td colspan="4">دریافتی ثبت نشده است.</td></tr>'; }
                echo '</tbody></table></div></div>';
            }
        }
        $this->footer();
    }

    /**
     * Render a customer activity statement for a requested date range.
     * This is a read-only export: it never posts payments, invoices, or stock movements.
     */
    public function customer_statement_export() {
        $this->require_cap( 'wbsj_acc_contacts' );
        $customer_id = isset( $_GET['customer_id'] ) && is_scalar( $_GET['customer_id'] ) ? absint( wp_unslash( $_GET['customer_id'] ) ) : 0;
        if ( ! $customer_id ) {
            wp_die( 'شناسه مشتری معتبر نیست.', 'درخواست نامعتبر', array( 'response' => 400 ) );
        }
        check_admin_referer( 'wbsj_acc_customer_statement_' . $customer_id );

        $from_raw = isset( $_GET['date_from'] ) && is_scalar( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
        $to_raw = isset( $_GET['date_to'] ) && is_scalar( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
        $range = WBSJ_ACC_Reports::resolve_range( $from_raw, $to_raw );
        if ( is_wp_error( $range ) ) {
            wp_die( esc_html( $range->get_error_message() ), 'بازه زمانی نامعتبر', array( 'response' => 400 ) );
        }
        $mode = isset( $_GET['mode'] ) && is_scalar( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : 'all';
        if ( ! in_array( $mode, array( 'all', 'goods', 'payments' ), true ) ) {
            $mode = 'all';
        }

        global $wpdb;
        $customer = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'customers' ) . ' WHERE id=%d',
            $customer_id
        ) );
        if ( ! $customer ) {
            wp_die( 'مشتری موردنظر پیدا نشد.', 'مشتری پیدا نشد', array( 'response' => 404 ) );
        }

        $invoices_table = WBSJ_ACC_Database::table( 'invoices' );
        $items_table = WBSJ_ACC_Database::table( 'invoice_items' );
        $payments_table = WBSJ_ACC_Database::table( 'payments' );
        $returns_table = WBSJ_ACC_Database::table( 'sales_returns' );
        $return_items_table = WBSJ_ACC_Database::table( 'sales_return_items' );
        $refunds_table = WBSJ_ACC_Database::table( 'return_refunds' );

        $invoices = array();
        $items = array();
        $returns = array();
        $return_items = array();
        $payments = array();
        $refunds = array();

        if ( 'payments' !== $mode ) {
            $invoices = $wpdb->get_results( $wpdb->prepare(
                "SELECT id,invoice_no,invoice_date,subtotal,discount,tax,shipping,total,paid,due,deduct_stock
                 FROM $invoices_table
                 WHERE type='sale' AND party_id=%d AND status='issued' AND invoice_date BETWEEN %s AND %s
                 ORDER BY invoice_date ASC,id ASC",
                $customer_id,
                $range['from'],
                $range['to']
            ) );
            $items = $wpdb->get_results( $wpdb->prepare(
                "SELECT ii.product_name,ii.sku,ii.quantity,ii.unit_name,ii.unit_price,ii.discount,ii.line_total,
                        i.invoice_no,i.invoice_date,i.id AS invoice_id
                 FROM $items_table ii
                 INNER JOIN $invoices_table i ON i.id=ii.invoice_id
                 WHERE i.type='sale' AND i.party_id=%d AND i.status='issued' AND i.invoice_date BETWEEN %s AND %s
                 ORDER BY i.invoice_date ASC,i.id ASC,ii.id ASC",
                $customer_id,
                $range['from'],
                $range['to']
            ) );
            $returns = $wpdb->get_results( $wpdb->prepare(
                "SELECT sr.id,sr.return_no,sr.return_date,sr.amount,sr.tax_amount,sr.adjustment_amount,
                        sr.refundable_amount,sr.refunded_amount,i.invoice_no
                 FROM $returns_table sr
                 LEFT JOIN $invoices_table i ON i.id=sr.invoice_id
                 WHERE sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted' AND sr.return_date BETWEEN %s AND %s
                 ORDER BY sr.return_date ASC,sr.id ASC",
                $customer_id,
                $range['from'],
                $range['to']
            ) );
            $return_items = $wpdb->get_results( $wpdb->prepare(
                "SELECT sri.quantity,sri.amount,sri.disposition,sri.notes,ii.product_name,ii.unit_name,
                        sr.return_no,sr.return_date,i.invoice_no
                 FROM $return_items_table sri
                 INNER JOIN $returns_table sr ON sr.id=sri.return_id
                 LEFT JOIN $items_table ii ON ii.id=sri.invoice_item_id
                 LEFT JOIN $invoices_table i ON i.id=sr.invoice_id
                 WHERE sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted' AND sr.return_date BETWEEN %s AND %s
                 ORDER BY sr.return_date ASC,sr.id ASC,sri.id ASC",
                $customer_id,
                $range['from'],
                $range['to']
            ) );
        }

        if ( 'goods' !== $mode ) {
            $payments = $wpdb->get_results( $wpdb->prepare(
                "SELECT p.id,p.amount,p.payment_date,p.method,p.tracking_code,p.account_title,p.notes,
                        i.invoice_no
                 FROM $payments_table p
                 LEFT JOIN $invoices_table i ON i.id=p.invoice_id
                 WHERE p.party_id=%d AND p.direction='in' AND p.payment_date BETWEEN %s AND %s
                 ORDER BY p.payment_date ASC,p.id ASC",
                $customer_id,
                $range['from'],
                $range['to']
            ) );
            $refunds = $wpdb->get_results( $wpdb->prepare(
                "SELECT rr.id,rr.amount,rr.payment_date,rr.method,rr.tracking_code,rr.notes,
                        sr.return_no,i.invoice_no
                 FROM $refunds_table rr
                 INNER JOIN $returns_table sr ON sr.id=rr.return_id
                 LEFT JOIN $invoices_table i ON i.id=sr.invoice_id
                 WHERE sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted' AND rr.payment_date BETWEEN %s AND %s
                 ORDER BY rr.payment_date ASC,rr.id ASC",
                $customer_id,
                $range['from'],
                $range['to']
            ) );
        }

        $sum_query = static function ( $sql, $args ) use ( $wpdb ) {
            return (int) $wpdb->get_var( $wpdb->prepare( $sql, $args ) );
        };
        $sales_total = 0;
        $returns_total = 0;
        $receipts_total = 0;
        $refunds_total = 0;
        foreach ( (array) $invoices as $row ) { $sales_total += (int) $row->total; }
        foreach ( (array) $returns as $row ) { $returns_total += (int) $row->amount; }
        foreach ( (array) $payments as $row ) { $receipts_total += (int) $row->amount; }
        foreach ( (array) $refunds as $row ) { $refunds_total += (int) $row->amount; }

        $opening_balance = 0;
        $closing_balance = 0;
        if ( 'all' === $mode ) {
            $opening_sales = $sum_query( "SELECT COALESCE(SUM(total),0) FROM $invoices_table WHERE type='sale' AND party_id=%d AND status='issued' AND invoice_date < %s", array( $customer_id, $range['from'] ) );
            $opening_returns = $sum_query( "SELECT COALESCE(SUM(amount),0) FROM $returns_table WHERE return_type='sale' AND party_id=%d AND status='posted' AND return_date < %s", array( $customer_id, $range['from'] ) );
            $opening_receipts = $sum_query( "SELECT COALESCE(SUM(amount),0) FROM $payments_table WHERE party_id=%d AND direction='in' AND payment_date < %s", array( $customer_id, $range['from'] ) );
            $opening_refunds = $sum_query(
                "SELECT COALESCE(SUM(rr.amount),0) FROM $refunds_table rr INNER JOIN $returns_table sr ON sr.id=rr.return_id
                 WHERE sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted' AND rr.payment_date < %s",
                array( $customer_id, $range['from'] )
            );
            $opening_balance = $opening_sales - $opening_returns - $opening_receipts + $opening_refunds;
            $closing_balance = $opening_balance + $sales_total - $returns_total - $receipts_total + $refunds_total;
        }

        $settings = get_option( 'wbsj_acc_settings', array() );
        $business_name = sanitize_text_field( $settings['business_name'] ?? get_bloginfo( 'name' ) );
        $business_phone = sanitize_text_field( $settings['business_phone'] ?? '' );
        $business_address = sanitize_textarea_field( $settings['business_address'] ?? '' );
        $logo_id = absint( $settings['invoice_logo_id'] ?? 0 );
        $logo_url = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
        $font = sanitize_text_field( $settings['invoice_font'] ?? 'Tahoma' );
        $font = in_array( $font, array( 'Tahoma', 'Vazirmatn', 'IRANSans', 'Arial', 'system-ui' ), true ) ? $font : 'Tahoma';
        $font_size = min( 14, max( 9, absint( $settings['invoice_font_size'] ?? 10 ) ) );
        $logo_size = sanitize_key( $settings['invoice_logo_size'] ?? 'medium' );
        $logo_width = array( 'small' => '22mm', 'medium' => '32mm', 'large' => '42mm' );
        $logo_width = $logo_width[ $logo_size ] ?? '32mm';
        $mode_titles = array( 'all' => 'صورت‌حساب کامل مشتری', 'goods' => 'گزارش اقلام تحویلی مشتری', 'payments' => 'گزارش پرداخت‌های مشتری' );
        $period_label = WBSJ_ACC_Reports::format_date( $range['from'] ) . ' تا ' . WBSJ_ACC_Reports::format_date( $range['to'] );
        $document_title = $mode_titles[ $mode ] . ' - ' . $customer->name;

        nocache_headers();
        status_header( 200 );
        header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
        echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . esc_html( $document_title ) . '</title><style>
            @page{size:A4 landscape;margin:10mm}*{box-sizing:border-box}body{font-family:' . esc_attr( $font ) . ',Tahoma,Arial,sans-serif;background:#eef1f5;color:#1f2937;margin:0;padding:20px;font-size:' . absint( $font_size ) . 'px;line-height:1.75;print-color-adjust:exact;-webkit-print-color-adjust:exact}.toolbar{max-width:277mm;margin:0 auto 14px;display:flex;gap:8px;align-items:center;flex-wrap:wrap}.toolbar button{border:0;border-radius:7px;padding:9px 14px;background:#1f2937;color:#fff;font:inherit;cursor:pointer}.toolbar .primary{background:#1769aa}.toolbar small{color:#64748b}.sheet{width:277mm;max-width:100%;min-height:0;margin:0 auto;background:#fff;padding:10mm;border:1px solid #dce2e9;box-shadow:0 8px 30px rgba(15,23,42,.08)}.doc-head{display:flex;justify-content:space-between;align-items:center;gap:18px;border-bottom:2px solid #263746;padding-bottom:14px;margin-bottom:16px}.brand{display:flex;align-items:center;gap:12px;min-width:0}.brand img{width:auto;max-width:' . esc_attr( $logo_width ) . ';max-height:24mm;object-fit:contain}.brand h1{font-size:17px;margin:0 0 4px}.muted{color:#64748b;font-size:10px}.doc-title{text-align:left}.doc-title h2{font-size:18px;margin:0 0 5px}.meta-grid,.summary-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin:12px 0}.meta-card,.summary-card{border:1px solid #e2e8f0;border-radius:7px;padding:9px 11px;background:#fbfcfe}.meta-card strong,.summary-card strong{display:block;font-size:12px;margin-top:3px}.summary-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.summary-card span{color:#64748b;font-size:9px}.summary-card strong{font-size:12px}.section-title{font-size:13px;margin:18px 0 7px;padding-right:8px;border-right:3px solid #64748b}table{width:100%;border-collapse:collapse;margin:7px 0 14px;font-size:9.5px}thead{display:table-header-group}tr{page-break-inside:avoid;break-inside:avoid}th,td{border:1px solid #dce2e9;padding:6px 5px;text-align:right;vertical-align:middle}th{background:#f1f5f9;font-weight:700}.amount{text-align:left;white-space:nowrap}.empty{padding:12px;text-align:center;color:#64748b;border:1px dashed #cbd5e1;border-radius:7px}.balance{margin-top:14px;padding:12px;border:1px solid #cbd5e1;border-radius:8px;display:flex;justify-content:space-between;gap:12px}.footer{border-top:1px solid #e2e8f0;margin-top:24px;padding-top:8px;color:#64748b;font-size:9px;display:flex;justify-content:space-between}.note{font-size:9px;color:#64748b;margin-top:12px}@media print{body{background:#fff;padding:0}.toolbar{display:none!important}.sheet{width:auto;max-width:none;min-height:0;margin:0;padding:0;border:0;box-shadow:none}.meta-card,.summary-card,th{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
            </style></head><body><div class="toolbar"><button class="primary" type="button" onclick="window.wbsjAccPrintStatement()">دانلود / ذخیره PDF</button><button type="button" onclick="window.wbsjAccPrintStatement()">چاپ صورت‌حساب</button><small>در پنجره چاپ، مقصد «ذخیره به‌صورت PDF» را انتخاب کن.</small></div><main class="sheet"><header class="doc-head"><div class="brand">' . ( $logo_url ? '<img src="' . esc_url( $logo_url ) . '" alt="لوگوی شرکت">' : '' ) . '<div><h1>' . esc_html( $business_name ) . '</h1><div class="muted">' . esc_html( $business_address ) . '</div><div class="muted">' . ( $business_phone ? 'تلفن: ' . esc_html( $business_phone ) : '' ) . '</div></div></div><div class="doc-title"><h2>' . esc_html( $mode_titles[ $mode ] ) . '</h2><strong>' . esc_html( $period_label ) . '</strong></div></header>';

        echo '<div class="meta-grid"><div class="meta-card"><span class="muted">مشتری</span><strong>' . esc_html( $customer->name ) . '</strong><div class="muted">' . esc_html( $customer->company_name ?? '' ) . '</div></div><div class="meta-card"><span class="muted">اطلاعات تماس</span><strong>' . esc_html( $customer->phone ?? '—' ) . '</strong><div class="muted">' . esc_html( $customer->national_id ?? '' ) . '</div></div></div>';

        if ( 'all' === $mode ) {
            $opening_label = $opening_balance > 0 ? 'بدهکار' : ( $opening_balance < 0 ? 'بستانکار' : 'تسویه' );
            $closing_label = $closing_balance > 0 ? 'بدهکار' : ( $closing_balance < 0 ? 'بستانکار' : 'تسویه' );
            echo '<div class="summary-grid"><div class="summary-card"><span>مانده اول دوره</span><strong>' . esc_html( $this->money( abs( $opening_balance ) ) . ' · ' . $opening_label ) . '</strong></div><div class="summary-card"><span>فروش دوره</span><strong>' . esc_html( $this->money( $sales_total ) ) . '</strong></div><div class="summary-card"><span>برگشت از فروش</span><strong>' . esc_html( $this->money( $returns_total ) ) . '</strong></div><div class="summary-card"><span>دریافت از مشتری</span><strong>' . esc_html( $this->money( $receipts_total ) ) . '</strong></div><div class="summary-card"><span>استرداد وجه</span><strong>' . esc_html( $this->money( $refunds_total ) ) . '</strong></div><div class="summary-card"><span>مانده پایان دوره</span><strong>' . esc_html( $this->money( abs( $closing_balance ) ) . ' · ' . $closing_label ) . '</strong></div></div>';
        } elseif ( 'goods' === $mode ) {
            echo '<div class="summary-grid"><div class="summary-card"><span>تعداد ردیف کالای تحویلی</span><strong>' . number_format_i18n( count( (array) $items ) ) . '</strong></div><div class="summary-card"><span>جمع فاکتورهای فروش</span><strong>' . esc_html( $this->money( $sales_total ) ) . '</strong></div><div class="summary-card"><span>جمع اسناد برگشت</span><strong>' . esc_html( $this->money( $returns_total ) ) . '</strong></div><div class="summary-card"><span>تعداد اقلام برگشتی</span><strong>' . number_format_i18n( count( (array) $return_items ) ) . '</strong></div></div>';
        } else {
            echo '<div class="summary-grid"><div class="summary-card"><span>تعداد دریافت‌ها</span><strong>' . number_format_i18n( count( (array) $payments ) ) . '</strong></div><div class="summary-card"><span>مجموع دریافت‌ها</span><strong>' . esc_html( $this->money( $receipts_total ) ) . '</strong></div><div class="summary-card"><span>مجموع استرداد وجه</span><strong>' . esc_html( $this->money( $refunds_total ) ) . '</strong></div><div class="summary-card"><span>خالص دریافتی</span><strong>' . esc_html( $this->money( $receipts_total - $refunds_total ) ) . '</strong></div></div>';
        }

        if ( 'payments' !== $mode ) {
            echo '<h3 class="section-title">اقلام فروخته‌شده / تحویل‌شده</h3>';
            if ( $items ) {
                echo '<table><thead><tr><th>تاریخ</th><th>شماره فاکتور</th><th>شرح کالا</th><th>تعداد</th><th>واحد</th><th>قیمت واحد</th><th>تخفیف</th><th>جمع ردیف</th></tr></thead><tbody>';
                foreach ( $items as $item ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $item->invoice_date ) ) . '</td><td>' . esc_html( $item->invoice_no ) . '</td><td>' . esc_html( $item->product_name ) . ( $item->sku ? '<br><span class="muted">SKU: ' . esc_html( $item->sku ) . '</span>' : '' ) . '</td><td>' . esc_html( number_format_i18n( (float) $item->quantity, 3 ) ) . '</td><td>' . esc_html( $item->unit_name ?: 'عدد' ) . '</td><td class="amount">' . esc_html( $this->money( $item->unit_price ) ) . '</td><td class="amount">' . esc_html( $this->money( $item->discount ) ) . '</td><td class="amount">' . esc_html( $this->money( $item->line_total ) ) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else { echo '<div class="empty">در این بازه کالای فروخته‌شده‌ای ثبت نشده است.</div>'; }

            echo '<h3 class="section-title">اسناد برگشت از فروش</h3>';
            if ( $returns ) {
                echo '<table><thead><tr><th>تاریخ</th><th>شماره برگشت</th><th>فاکتور اصلی</th><th>مبلغ برگشت</th><th>مالیات برگشتی</th><th>تعدیل هزینه</th><th>مبلغ قابل استرداد</th><th>مبلغ مستردشده</th></tr></thead><tbody>';
                foreach ( $returns as $return_doc ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $return_doc->return_date ) ) . '</td><td>' . esc_html( $return_doc->return_no ) . '</td><td>' . esc_html( $return_doc->invoice_no ?: '—' ) . '</td><td class="amount">' . esc_html( $this->money( $return_doc->amount ) ) . '</td><td class="amount">' . esc_html( $this->money( $return_doc->tax_amount ) ) . '</td><td class="amount">' . esc_html( $this->money( $return_doc->adjustment_amount ) ) . '</td><td class="amount">' . esc_html( $this->money( $return_doc->refundable_amount ) ) . '</td><td class="amount">' . esc_html( $this->money( $return_doc->refunded_amount ) ) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else { echo '<div class="empty">در این بازه سند برگشت فروشی ثبت نشده است.</div>'; }

            echo '<h3 class="section-title">اقلام برگشتی</h3>';
            if ( $return_items ) {
                echo '<table><thead><tr><th>تاریخ</th><th>شماره برگشت</th><th>فاکتور اصلی</th><th>شرح کالا</th><th>تعداد برگشتی</th><th>واحد</th><th>مبلغ برگشت</th><th>وضعیت کالا</th></tr></thead><tbody>';
                $disposition_labels = array( 'restock' => 'بازگشت به انبار', 'defective' => 'معیوب', 'no_stock' => 'بدون بازگشت به انبار' );
                foreach ( $return_items as $item ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $item->return_date ) ) . '</td><td>' . esc_html( $item->return_no ) . '</td><td>' . esc_html( $item->invoice_no ?: '—' ) . '</td><td>' . esc_html( $item->product_name ?: 'کالای ثبت‌شده در فاکتور' ) . '</td><td>' . esc_html( number_format_i18n( (float) $item->quantity, 3 ) ) . '</td><td>' . esc_html( $item->unit_name ?: 'عدد' ) . '</td><td class="amount">' . esc_html( $this->money( $item->amount ) ) . '</td><td>' . esc_html( $disposition_labels[ $item->disposition ] ?? $item->disposition ) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else { echo '<div class="empty">در این بازه برگشت کالایی ثبت نشده است.</div>'; }

            if ( $invoices ) {
                echo '<h3 class="section-title">خلاصه فاکتورهای فروش</h3><table><thead><tr><th>تاریخ</th><th>شماره فاکتور</th><th>جمع کالا</th><th>تخفیف</th><th>مالیات</th><th>حمل و هزینه‌ها</th><th>مبلغ نهایی</th><th>پرداخت‌شده</th><th>مانده</th><th>وضعیت خروج انبار</th></tr></thead><tbody>';
                foreach ( $invoices as $invoice ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ) . '</td><td>' . esc_html( $invoice->invoice_no ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->subtotal ) ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->discount ) ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->tax ) ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->shipping ) ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->total ) ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->paid ) ) . '</td><td class="amount">' . esc_html( $this->money( $invoice->due ) ) . '</td><td>' . ( ! empty( $invoice->deduct_stock ) ? 'کسر از انبار' : 'بدون کسر از انبار' ) . '</td></tr>';
                }
                echo '</tbody></table>';
            }
        }

        if ( 'goods' !== $mode ) {
            $method_labels = array( 'cash' => 'نقدی', 'card' => 'کارت‌خوان / کارت', 'bank' => 'انتقال بانکی', 'cheque' => 'چک' );
            echo '<h3 class="section-title">دریافت وجه از مشتری</h3>';
            if ( $payments ) {
                echo '<table><thead><tr><th>تاریخ</th><th>شماره فاکتور</th><th>روش دریافت</th><th>حساب / شرح</th><th>شماره پیگیری</th><th>مبلغ دریافتی</th></tr></thead><tbody>';
                foreach ( $payments as $payment ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $payment->payment_date ) ) . '</td><td>' . esc_html( $payment->invoice_no ?: 'بدون فاکتور' ) . '</td><td>' . esc_html( $method_labels[ $payment->method ] ?? $payment->method ) . '</td><td>' . esc_html( $payment->account_title ?: $payment->notes ) . '</td><td>' . esc_html( $payment->tracking_code ) . '</td><td class="amount">' . esc_html( $this->money( $payment->amount ) ) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else { echo '<div class="empty">در این بازه دریافتی ثبت نشده است.</div>'; }

            echo '<h3 class="section-title">استرداد وجه به مشتری</h3>';
            if ( $refunds ) {
                echo '<table><thead><tr><th>تاریخ</th><th>شماره برگشت</th><th>فاکتور اصلی</th><th>روش استرداد</th><th>شماره پیگیری</th><th>مبلغ مستردشده</th></tr></thead><tbody>';
                foreach ( $refunds as $refund ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $refund->payment_date ) ) . '</td><td>' . esc_html( $refund->return_no ) . '</td><td>' . esc_html( $refund->invoice_no ?: '—' ) . '</td><td>' . esc_html( $method_labels[ $refund->method ] ?? $refund->method ) . '</td><td>' . esc_html( $refund->tracking_code ) . '</td><td class="amount">' . esc_html( $this->money( $refund->amount ) ) . '</td></tr>';
                }
                echo '</tbody></table>';
            } else { echo '<div class="empty">در این بازه استرداد وجهی ثبت نشده است.</div>'; }
        }

        if ( 'all' === $mode ) {
            echo '<div class="balance"><div><span class="muted">مانده نهایی حساب مشتری</span><br><strong>' . esc_html( $this->money( abs( $closing_balance ) ) ) . ' · ' . esc_html( $closing_label ) . '</strong></div><div><span class="muted">محاسبه مانده</span><br><strong>مانده اول دوره + فروش − برگشت − دریافت + استرداد</strong></div></div>';
        }
        echo '<p class="note">این سند، گزارش گردش حساب مشتری در بازه انتخاب‌شده است و جایگزین فاکتور مالیاتی یا صورتحساب الکترونیکی سامانه مؤدیان نیست. مبالغ بر اساس واحد پول نمایشی تنظیم‌شده در WBSJ ACC نمایش داده شده‌اند.</p><footer class="footer"><span>تهیه‌شده توسط ' . esc_html( $business_name ) . '</span><span>تاریخ تهیه: ' . esc_html( WBSJ_ACC_Reports::format_date( current_time( 'Y-m-d' ) ) ) . '</span></footer></main><script>window.wbsjAccPrintStatement=function(){var fontReady=(document.fonts&&document.fonts.ready)?document.fonts.ready:Promise.resolve();var images=Array.prototype.map.call(document.images,function(img){if(img.complete){return Promise.resolve();}return new Promise(function(resolve){img.onload=resolve;img.onerror=resolve;});});Promise.all([fontReady].concat(images)).then(function(){window.print();});};</script></body></html>';
        exit;
    }

    public function returns_page() {
        $this->require_cap( 'wbsj_acc_returns' );
        global $wpdb;
        $invoice_id = isset( $_GET['invoice_id'] ) ? absint( $_GET['invoice_id'] ) : 0;
        $invoice = $invoice_id ? $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE id=%d AND status='issued'",
            $invoice_id
        ) ) : null;
        $this->header( 'برگشت از خرید و فروش', 'برگشت سریال‌دار و کالای ترکیبی، اصلاح انبار و ثبت استرداد وجه' );
        $invoices = $wpdb->get_results( "SELECT id,invoice_no,type,party_id,invoice_date,total FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE status='issued' ORDER BY id DESC LIMIT 150" );
        echo '<div class="wbsj-acc-panel"><h2>انتخاب فاکتور قطعی</h2><form method="get"><input type="hidden" name="page" value="wbsj-acc-returns"><label class="wbsj-acc-field"><span>فاکتور</span><select name="invoice_id"><option value="">انتخاب فاکتور</option>';
        foreach ( $invoices as $inv ) {
            $party_table = WBSJ_ACC_Database::table( 'purchase' === $inv->type ? 'suppliers' : 'customers' );
            $party_name = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM $party_table WHERE id=%d", $inv->party_id ) );
            echo '<option value="' . absint( $inv->id ) . '" ' . selected( $invoice_id, $inv->id, false ) . '>' . esc_html( $inv->invoice_no . ' | ' . ( 'purchase' === $inv->type ? 'خرید' : 'فروش' ) . ' | ' . $party_name . ' | ' . $this->money( $inv->total ) ) . '</option>';
        }
        echo '</select></label><button class="button button-primary">نمایش اقلام</button></form></div>';

        if ( $invoice ) {
            $items = $wpdb->get_results( $wpdb->prepare(
                'SELECT ii.*,p.is_bundle,p.warranty_months AS product_warranty_months
                 FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' ii
                 LEFT JOIN ' . WBSJ_ACC_Database::table( 'products' ) . ' p ON p.id=ii.product_id
                 WHERE ii.invoice_id=%d ORDER BY ii.id',
                $invoice->id
            ) );
            echo '<div class="wbsj-acc-panel"><h2>اقلام فاکتور ' . esc_html( $invoice->invoice_no ) . '</h2>';
            echo '<p class="description">در برگشت سالم کالای ترکیبی، اجزای واقعی بسته به انبار بازگردانده می‌شوند. برای کالای سریال‌دار، انتخاب شماره سریال الزامی است.</p>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_create_return"><input type="hidden" name="invoice_id" value="' . absint( $invoice->id ) . '">';
            wp_nonce_field( 'wbsj_acc_create_return' );
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کالا</th><th>تعداد فاکتور</th><th>قبلاً برگشت</th><th>تعداد برگشتی</th><th>وضعیت برگشت</th><th>سریال‌ها</th></tr></thead><tbody>';
            foreach ( $items as $item ) {
                $returned = (float) $wpdb->get_var( $wpdb->prepare(
                    'SELECT COALESCE(SUM(quantity),0) FROM ' . WBSJ_ACC_Database::table( 'sales_return_items' ) . ' WHERE invoice_item_id=%d',
                    $item->id
                ) );
                $remaining = max( 0, (float) $item->quantity - $returned );
                if ( $remaining <= 0 ) {
                    continue;
                }
                $expected_serials = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/[\r\n,;]+/', (string) $item->serial_numbers ) ) ) ) );
                $serials = array();
                if ( ! empty( $expected_serials ) ) {
                    $same_product_lines = (int) $wpdb->get_var( $wpdb->prepare(
                        'SELECT COUNT(*) FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d AND product_id=%d',
                        $invoice->id,
                        $item->product_id
                    ) );
                    if ( 'sale' === $invoice->type ) {
                        $serials = $wpdb->get_results( $wpdb->prepare(
                            "SELECT id,serial_no,status,warranty_end FROM " . WBSJ_ACC_Database::table( 'product_serials' ) . "
                             WHERE product_id=%d AND sold_invoice_id=%d AND status='sold'
                               AND (sold_invoice_item_id=%d OR (sold_invoice_item_id=0 AND %d=1))
                             ORDER BY serial_no",
                            $item->product_id, $invoice->id, $item->id, $same_product_lines
                        ) );
                    } else {
                        $serials = $wpdb->get_results( $wpdb->prepare(
                            "SELECT id,serial_no,status,warranty_end FROM " . WBSJ_ACC_Database::table( 'product_serials' ) . "
                             WHERE product_id=%d AND purchase_invoice_id=%d AND status='in_stock'
                               AND (purchase_invoice_item_id=%d OR (purchase_invoice_item_id=0 AND %d=1))
                             ORDER BY serial_no",
                            $item->product_id, $invoice->id, $item->id, $same_product_lines
                        ) );
                    }
                }
                $item_name = $item->product_name . ( ! empty( $item->is_bundle ) ? ' · کالای ترکیبی' : '' );
                echo '<tr><td>' . esc_html( $item_name ) . '</td><td>' . esc_html( number_format_i18n( (float) $item->quantity, 3 ) ) . '</td><td>' . esc_html( number_format_i18n( $returned, 3 ) ) . '</td>';
                echo '<td><input type="hidden" name="items[' . absint( $item->id ) . '][invoice_item_id]" value="' . absint( $item->id ) . '"><input type="number" min="0" max="' . esc_attr( $remaining ) . '" step="0.001" name="items[' . absint( $item->id ) . '][quantity]" value="0" style="width:100px"></td>';
                echo '<td><select name="items[' . absint( $item->id ) . '][disposition]">';
                if ( 'sale' === $invoice->type ) {
                    echo '<option value="restock">سالم و بازگشت به انبار</option><option value="defective">معیوب (بدون افزایش موجودی سالم)</option><option value="no_stock">بدون اثر انبار</option>';
                } else {
                    echo '<option value="restock">سالم و خروج از موجودی / برگشت به تأمین‌کننده</option><option value="defective">معیوب و خروج از موجودی</option>';
                }
                echo '</select></td><td>';
                if ( ! empty( $expected_serials ) ) {
                    echo '<details class="wbsj-acc-serial-return"><summary>انتخاب سریال (' . count( $serials ) . ' موجود)</summary>';
                    if ( $serials ) {
                        foreach ( $serials as $serial ) {
                            $warranty_label = $serial->warranty_end ? ' · گارانتی تا ' . $serial->warranty_end : '';
                            echo '<label class="wbsj-acc-check"><input type="checkbox" name="items[' . absint( $item->id ) . '][serial_ids][]" value="' . absint( $serial->id ) . '"> ' . esc_html( $serial->serial_no . $warranty_label ) . '</label>';
                        }
                    } else {
                        echo '<span class="description">سریال قابل برگشت پیدا نشد؛ وضعیت سریال‌های این فاکتور را بررسی کنید.</span>';
                    }
                    echo '</details>';
                } else {
                    echo '<span class="description">بدون سریال</span>';
                }
                if ( ! empty( $item->is_bundle ) ) {
                    echo '<small class="wbsj-acc-subline">در برگشت سالم، اجزای بسته بر اساس ساختار ثبت‌شده بازمی‌گردند.</small>';
                }
                echo '</td></tr>';
            }
            echo '</tbody></table></div>';
            $this->field( 'علت برگشت', 'reason', '', 'textarea' );
            echo '<button class="button button-primary button-large">ثبت قطعی برگشت</button></form></div>';
        } elseif ( $invoice_id ) {
            echo '<div class="notice notice-error"><p>فاکتور انتخاب‌شده پیدا نشد یا قطعی نیست.</p></div>';
        }

        $returns = $wpdb->get_results(
            'SELECT r.*,i.invoice_no FROM ' . WBSJ_ACC_Database::table( 'sales_returns' ) . ' r
             LEFT JOIN ' . WBSJ_ACC_Database::table( 'invoices' ) . ' i ON i.id=r.invoice_id
             ORDER BY r.id DESC LIMIT 50'
        );
        $treasury_accounts = WBSJ_ACC_Finance::treasury_accounts();
        echo '<div class="wbsj-acc-panel"><h2>آخرین اسناد برگشت و استرداد وجه</h2>';
        if ( $returns ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>شماره برگشت</th><th>نوع</th><th>فاکتور مرجع</th><th>مبلغ برگشت</th><th>مالیات برگشتی</th><th>هزینه جانبی برگشتی</th><th>قابل استرداد</th><th>استردادشده</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $returns as $ret ) {
                $remaining_refund = max( 0, (int) $ret->refundable_amount - (int) $ret->refunded_amount );
                echo '<tr><td>' . esc_html( $ret->return_no ) . '</td><td>' . esc_html( 'sale' === $ret->return_type ? 'برگشت از فروش' : 'برگشت از خرید' ) . '</td><td>' . esc_html( $ret->invoice_no ?: ( '#' . absint( $ret->invoice_id ) ) ) . '</td><td>' . esc_html( $this->money( $ret->amount ) ) . '</td><td>' . esc_html( $this->money( $ret->tax_amount ?? 0 ) ) . '</td><td>' . esc_html( $this->money( $ret->adjustment_amount ?? 0 ) ) . '</td><td>' . esc_html( $this->money( $ret->refundable_amount ) ) . '</td><td>' . esc_html( $this->money( $ret->refunded_amount ) ) . '</td><td>';
                if ( 'sale' === $ret->return_type && $remaining_refund > 0 ) {
                    echo '<details class="wbsj-acc-refund-details"><summary>ثبت استرداد وجه</summary>';
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_refund_return"><input type="hidden" name="return_id" value="' . absint( $ret->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_refund_return_' . absint( $ret->id ) );
                    echo '<p class="description">مانده قابل استرداد: ' . esc_html( $this->money( $remaining_refund ) ) . '</p>';
                    $this->field( 'مبلغ استرداد (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'amount', $remaining_refund, 'number', true );
                    echo '<label class="wbsj-acc-field"><span>صندوق / بانک</span><select name="treasury_account_id" required><option value="">انتخاب حساب</option>';
                    foreach ( $treasury_accounts as $treasury ) {
                        echo '<option value="' . absint( $treasury->id ) . '">' . esc_html( ( 'bank' === $treasury->account_type ? 'بانک: ' : 'صندوق: ' ) . $treasury->name ) . '</option>';
                    }
                    echo '</select></label><label class="wbsj-acc-field"><span>روش پرداخت</span><select name="method"><option value="cash">نقدی</option><option value="card">کارت</option><option value="bank">انتقال بانکی</option></select></label>';
                    $this->field( 'تاریخ استرداد (شمسی یا میلادی)', 'payment_date', current_time( 'Y-m-d' ) );
                    $this->field( 'شماره پیگیری', 'tracking_code' );
                    $this->field( 'توضیحات', 'notes', '', 'textarea' );
                    echo '<button class="button button-primary">ثبت استرداد و سند حسابداری</button></form></details>';
                } elseif ( 'sale' === $ret->return_type && (int) $ret->refundable_amount > 0 ) {
                    echo '<span class="wbsj-acc-status status-issued">استرداد تکمیل شد</span>';
                } elseif ( 'sale' === $ret->return_type ) {
                    echo '<span class="description">اعتبار قابل استرداد ثبت نشده</span>';
                } else {
                    echo '<span class="description">—</span>';
                }
                echo '</td></tr>';
                $refunds = $wpdb->get_results( $wpdb->prepare(
                    'SELECT rr.*,cb.name AS treasury_name FROM ' . WBSJ_ACC_Database::table( 'return_refunds' ) . ' rr
                     LEFT JOIN ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' cb ON cb.id=rr.treasury_account_id
                     WHERE rr.return_id=%d ORDER BY rr.id',
                    $ret->id
                ) );
                if ( $refunds ) {
                    echo '<tr><td colspan="9"><strong>تاریخچه استرداد:</strong> ';
                    foreach ( $refunds as $refund ) {
                        $method_labels = array( 'cash' => 'نقدی', 'card' => 'کارت', 'bank' => 'انتقال بانکی' );
                        $treasury_label = ! empty( $refund->treasury_account_id ) ? ( $refund->treasury_name ?: 'حساب نامشخص' ) : 'صندوق عمومی (کد ۱۰۰۰)';
                        $details = $this->money( $refund->amount ) . ' · ' . $refund->payment_date . ' · ' . ( $method_labels[ $refund->method ] ?? $refund->method ) . ' · ' . $treasury_label;
                        if ( $refund->tracking_code ) { $details .= ' · پیگیری ' . $refund->tracking_code; }
                        echo esc_html( $details ) . ' ';
                    }
                    echo '</td></tr>';
                }
            }
            echo '</tbody></table></div>';
            echo '<p class="description">برای برگشت‌های ثبت‌شده در نسخه‌های قدیمی، مبلغ قابل استرداد به‌صورت خودکار حدس زده نمی‌شود؛ استرداد آن‌ها از این صفحه فعال نیست.</p>';
        } else {
            echo '<p class="wbsj-acc-empty">سندی ثبت نشده است.</p>';
        }
        echo '</div>';
        $this->footer();
    }

    public function projects_page() {
        $this->require_cap( 'wbsj_acc_projects' );
        global $wpdb;
        $customers = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'customers' ) . " WHERE status='active' ORDER BY name" );
        $projects = $wpdb->get_results( 'SELECT p.*,c.name AS customer_name FROM ' . WBSJ_ACC_Database::table( 'projects' ) . ' p LEFT JOIN ' . WBSJ_ACC_Database::table( 'customers' ) . ' c ON c.id=p.customer_id ORDER BY p.id DESC LIMIT 100' );
        $project_id = isset( $_GET['project_id'] ) ? absint( $_GET['project_id'] ) : 0;
        $this->header( 'مدیریت پروژه‌ها و خدمات', 'ثبت سفارش نصب، تعمیر، اجرا و کنترل هزینه، درآمد و جریان نقدی پروژه' );
        echo '<div class="wbsj-acc-columns"><div class="wbsj-acc-panel"><h2>تعریف پروژه</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_create_project">';
        wp_nonce_field( 'wbsj_acc_create_project' );
        $this->field( 'عنوان پروژه', 'title', '', 'text', true );
        echo '<label class="wbsj-acc-field"><span>مشتری</span><select name="customer_id"><option value="0">بدون مشتری</option>';
        foreach ( $customers as $customer ) { echo '<option value="' . absint( $customer->id ) . '">' . esc_html( $customer->name ) . '</option>'; }
        echo '</select></label>';
        $this->field( 'آدرس پروژه', 'address', '', 'textarea' );
        $this->field( 'مسئول پروژه', 'manager' );
        $this->field( 'تاریخ شروع (شمسی یا میلادی)', 'start_date', '', 'date' );
        $this->field( 'تاریخ تحویل (شمسی یا میلادی)', 'due_date', '', 'date' );
        $this->field( 'بودجه (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'budget', 0, 'number' );
        echo '<label class="wbsj-acc-field"><span>وضعیت</span><select name="status"><option value="planned">برنامه‌ریزی‌شده</option><option value="in_progress">در حال اجرا</option><option value="on_hold">متوقف</option></select></label>';
        $this->field( 'توضیحات', 'notes', '', 'textarea' );
        echo '<button class="button button-primary">ثبت پروژه</button></form></div><div class="wbsj-acc-panel"><h2>فهرست پروژه‌ها</h2>';
        if ( $projects ) {
            echo '<table class="widefat striped"><thead><tr><th>پروژه</th><th>مشتری</th><th>وضعیت</th><th>بودجه</th><th>درآمد</th><th>هزینه مستقیم</th><th>سود</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $projects as $p ) {
                $summary = WBSJ_ACC_Reports::project_financial_summary( $p->id );
                $url = add_query_arg( array( 'page' => 'wbsj-acc-projects', 'project_id' => (int) $p->id ), admin_url( 'admin.php' ) );
                $income = is_wp_error( $summary ) ? 0 : $summary['income'];
                $costs = is_wp_error( $summary ) ? 0 : $summary['costs'];
                $profit = is_wp_error( $summary ) ? 0 : $summary['profit'];
                echo '<tr><td><strong>' . esc_html( $p->title ) . '</strong><br><small>' . esc_html( $p->project_no ) . '</small></td><td>' . esc_html( $p->customer_name ) . '</td><td>' . esc_html( $p->status ) . '</td><td>' . esc_html( $this->money( $p->budget ) ) . '</td><td>' . esc_html( $this->money( $income ) ) . '</td><td>' . esc_html( $this->money( $costs ) ) . '</td><td>' . esc_html( $this->money( $profit ) ) . '</td><td><a class="button button-small" href="' . esc_url( $url ) . '">جزئیات و گردش مالی</a></td></tr>';
            }
            echo '</tbody></table>';
        } else { echo '<p class="wbsj-acc-empty">پروژه‌ای ثبت نشده است.</p>'; }
        echo '</div></div>';

        if ( $project_id ) {
            $project = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'projects' ) . ' WHERE id=%d', $project_id ) );
            if ( $project ) {
                $summary = WBSJ_ACC_Reports::project_financial_summary( $project_id );
                if ( ! is_wp_error( $summary ) ) {
                    echo '<div class="wbsj-acc-panel"><h2>داشبورد مالی پروژه: ' . esc_html( $project->title ) . '</h2><div class="wbsj-acc-grid wbsj-acc-kpis">';
                    $kpis = array(
                        array( 'درآمد شناسایی‌شده', $summary['income'], 'tone-blue' ),
                        array( 'دریافت‌شده', $summary['received'], 'tone-green' ),
                        array( 'مطالبات باقی‌مانده', $summary['receivable'], 'tone-orange' ),
                        array( 'هزینه مستقیم', $summary['costs'], 'tone-rose' ),
                        array( 'پرداخت هزینه‌ها', $summary['paid_costs'], 'tone-violet' ),
                        array( 'سود پروژه', $summary['profit'], 'tone-green' ),
                    );
                    foreach ( $kpis as $kpi ) {
                        echo '<div class="wbsj-acc-card"><div class="wbsj-acc-card-top"><span>' . esc_html( $kpi[0] ) . '</span><i class="' . esc_attr( $kpi[2] ) . '"></i></div><strong>' . esc_html( WBSJ_ACC_Currency::format( $kpi[1], false ) ) . '</strong><small>' . esc_html( WBSJ_ACC_Currency::label() ) . '</small></div>';
                    }
                    echo '</div><div class="wbsj-acc-project-finance-meta"><span>مانده پرداخت هزینه‌ها: <strong>' . esc_html( $this->money( $summary['payable'] ) ) . '</strong></span><span>خالص جریان نقدی: <strong>' . esc_html( $this->money( $summary['cash_net'] ) ) . '</strong></span><span>درصد حاشیه سود: <strong>' . esc_html( null === $summary['margin_percent'] ? '—' : $summary['margin_percent'] . '%' ) . '</strong></span><span>مصرف بودجه: <strong>' . esc_html( null === $summary['budget_used_percent'] ? 'بودجه تعیین نشده' : $summary['budget_used_percent'] . '%' ) . '</strong></span></div>';
                    echo '<p class="description">' . esc_html( $summary['note'] ) . '</p>';
                    echo '<p class="description">فاکتورهای خرید و خدمات مرتبط: ' . esc_html( $this->money( $summary['purchase_invoices'] ) ) . '؛ پرداخت‌شده: ' . esc_html( $this->money( $summary['purchase_paid'] ) ) . '؛ مانده: ' . esc_html( $this->money( $summary['purchase_due'] ) ) . '.</p></div>';
                }

                echo '<div class="wbsj-acc-columns"><div class="wbsj-acc-panel"><h2>ثبت رویداد پروژه</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_add_project_entry"><input type="hidden" name="project_id" value="' . absint( $project_id ) . '">';
                wp_nonce_field( 'wbsj_acc_add_project_entry' );
                echo '<label class="wbsj-acc-field"><span>نوع رویداد</span><select name="entry_type"><option value="expense">هزینه</option><option value="labor">دستمزد</option><option value="income">درآمد</option><option value="material">مصرف کالا از انبار</option></select></label>';
                $this->field( 'شرح', 'title', '', 'text', true );
                $this->field( 'تاریخ رویداد (شمسی یا میلادی)', 'entry_date', $this->date_value(), 'date', true );
                $this->field( 'مبلغ (تومان؛ برای مصرف کالا محاسبه می‌شود)', 'amount', 0, 'number' );
                $this->field( 'شناسه کالا (برای مصرف کالا)', 'product_id', 0, 'number' );
                $this->field( 'شناسه انبار (برای مصرف کالا)', 'warehouse_id', 0, 'number' );
                $this->field( 'مقدار مصرف', 'quantity', 0, 'number' );
                $this->field( 'توضیحات', 'notes', '', 'textarea' );
                echo '<button class="button button-primary">ثبت رویداد پروژه</button></form></div>';

                $treasury_accounts = WBSJ_ACC_Finance::treasury_accounts();
                echo '<div class="wbsj-acc-panel"><h2>دریافت و پرداخت پروژه</h2><p class="description">این بخش برای تسویه درآمدها و هزینه‌هایی است که در رویدادهای همین پروژه ثبت شده‌اند. تسویه فاکتورهای مرتبط از صفحه پرداخت فاکتور انجام می‌شود.</p>';
                if ( $treasury_accounts ) {
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_settle_project"><input type="hidden" name="project_id" value="' . absint( $project_id ) . '">';
                    wp_nonce_field( 'wbsj_acc_settle_project_' . absint( $project_id ) );
                    echo '<label class="wbsj-acc-field"><span>نوع تسویه</span><select name="direction"><option value="in">دریافت از مشتری</option><option value="out">پرداخت هزینه پروژه</option></select></label>';
                    $this->field( 'مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'amount', 0, 'number', true );
                    $this->field( 'تاریخ تسویه (شمسی یا میلادی)', 'payment_date', $this->date_value(), 'date', true );
                    echo '<label class="wbsj-acc-field"><span>صندوق / بانک</span><select name="treasury_account_id" required><option value="">انتخاب حساب</option>';
                    foreach ( $treasury_accounts as $treasury ) {
                        echo '<option value="' . absint( $treasury->id ) . '">' . esc_html( ( 'bank' === $treasury->account_type ? 'بانک: ' : 'صندوق: ' ) . $treasury->name ) . '</option>';
                    }
                    echo '</select></label><label class="wbsj-acc-field"><span>روش پرداخت</span><select name="method"><option value="bank">انتقال بانکی</option><option value="card">کارت</option><option value="cash">نقدی</option></select></label>';
                    $this->field( 'شماره پیگیری', 'reference' );
                    $this->field( 'شرح تسویه', 'description' );
                    echo '<button class="button button-primary">ثبت تسویه و سند حسابداری</button></form>';
                } else {
                    echo '<p class="wbsj-acc-empty">برای تسویه، ابتدا یک صندوق یا حساب بانکی فعال تعریف کنید.</p>';
                }
                echo '</div></div>';

                $entries = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'project_entries' ) . ' WHERE project_id=%d ORDER BY entry_date DESC,id DESC LIMIT 150', $project_id ) );
                echo '<div class="wbsj-acc-panel"><h2>گردش رویدادهای پروژه</h2><table class="widefat striped"><thead><tr><th>تاریخ</th><th>نوع</th><th>شرح</th><th>مبلغ</th><th>مقدار</th></tr></thead><tbody>';
                foreach ( $entries as $entry ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $entry->entry_date ) ) . '</td><td>' . esc_html( $entry->entry_type ) . '</td><td>' . esc_html( $entry->title ) . '</td><td>' . esc_html( $this->money( $entry->amount ) ) . '</td><td>' . esc_html( $entry->quantity ) . '</td></tr>';
                }
                echo '</tbody></table></div>';

                $settlements = $wpdb->get_results( $wpdb->prepare(
                    'SELECT ps.*,cb.name AS treasury_name FROM ' . WBSJ_ACC_Database::table( 'project_settlements' ) . ' ps
                     LEFT JOIN ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' cb ON cb.id=ps.treasury_account_id
                     WHERE ps.project_id=%d ORDER BY ps.payment_date DESC,ps.id DESC LIMIT 150',
                    $project_id
                ) );
                echo '<div class="wbsj-acc-panel"><h2>تاریخچه دریافت و پرداخت</h2>';
                if ( $settlements ) {
                    echo '<table class="widefat striped"><thead><tr><th>تاریخ</th><th>نوع</th><th>حساب</th><th>مبلغ</th><th>روش</th><th>پیگیری</th><th>شرح</th></tr></thead><tbody>';
                    foreach ( $settlements as $settlement ) {
                        $method_labels = array( 'cash' => 'نقدی', 'card' => 'کارت', 'bank' => 'بانکی' );
                        echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $settlement->payment_date ) ) . '</td><td>' . esc_html( 'in' === $settlement->direction ? 'دریافت' : 'پرداخت' ) . '</td><td>' . esc_html( $settlement->treasury_name ) . '</td><td>' . esc_html( $this->money( $settlement->amount ) ) . '</td><td>' . esc_html( $method_labels[ $settlement->method ] ?? $settlement->method ) . '</td><td>' . esc_html( $settlement->reference ) . '</td><td>' . esc_html( $settlement->description ) . '</td></tr>';
                    }
                    echo '</tbody></table>';
                } else {
                    echo '<p class="wbsj-acc-empty">هنوز دریافت یا پرداختی برای رویدادهای پروژه ثبت نشده است.</p>';
                }
                echo '</div>';

                $project_invoices = $wpdb->get_results( $wpdb->prepare(
                    'SELECT invoice_no,type,invoice_date,total,paid,due,status FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE project_id=%d ORDER BY id DESC LIMIT 100',
                    $project_id
                ) );
                echo '<div class="wbsj-acc-panel"><h2>فاکتورهای مرتبط با پروژه</h2>';
                if ( $project_invoices ) {
                    echo '<table class="widefat striped"><thead><tr><th>فاکتور</th><th>نوع</th><th>تاریخ</th><th>مبلغ</th><th>پرداخت‌شده</th><th>مانده (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th></tr></thead><tbody>';
                    foreach ( $project_invoices as $invoice_row ) {
                        echo '<tr><td>' . esc_html( $invoice_row->invoice_no ) . '</td><td>' . esc_html( 'sale' === $invoice_row->type ? 'فروش' : 'خرید' ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $invoice_row->invoice_date ) ) . '</td><td>' . esc_html( $this->money( $invoice_row->total ) ) . '</td><td>' . esc_html( $this->money( $invoice_row->paid ) ) . '</td><td>' . esc_html( $this->money( $invoice_row->due ) ) . '</td></tr>';
                    }
                    echo '</tbody></table>';
                } else {
                    echo '<p class="wbsj-acc-empty">فاکتور مرتبطی ثبت نشده است.</p>';
                }
                echo '</div>';
            }
        }
        $this->footer();
    }

    private function bank_statement_preview_key( $token ) {
        return 'wbsj_acc_bank_preview_' . get_current_user_id() . '_' . sanitize_key( $token );
    }

    public function reconciliation_page() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        global $wpdb;
        $banks = $wpdb->get_results( "SELECT * FROM " . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE account_type='bank' AND status='active' ORDER BY name" );
        $bank_filter = isset( $_GET['bank_id'] ) && is_scalar( $_GET['bank_id'] ) ? absint( $_GET['bank_id'] ) : 0;
        $batch_filter = isset( $_GET['batch_id'] ) && is_scalar( $_GET['batch_id'] ) ? absint( $_GET['batch_id'] ) : 0;
        $status_input = isset( $_GET['status'] ) && is_scalar( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
        $status_filter = in_array( $status_input, array( 'matched', 'unmatched' ), true ) ? $status_input : '';
        $date_from_input = isset( $_GET['date_from'] ) && is_scalar( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : '';
        $date_to_input = isset( $_GET['date_to'] ) && is_scalar( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : '';
        $from_date = '' !== $date_from_input ? WBSJ_ACC_Reports::normalize_date( $date_from_input ) : false;
        $to_date = '' !== $date_to_input ? WBSJ_ACC_Reports::normalize_date( $date_to_input ) : false;
        $where = array( '1=1' );
        $params = array();
        if ( $bank_filter ) { $where[] = 's.treasury_account_id=%d'; $params[] = $bank_filter; }
        if ( $batch_filter ) { $where[] = 's.batch_id=%d'; $params[] = $batch_filter; }
        if ( $status_filter ) { $where[] = 's.status=%s'; $params[] = $status_filter; }
        if ( $from_date ) { $where[] = 's.statement_date >= %s'; $params[] = $from_date; }
        if ( $to_date ) { $where[] = 's.statement_date <= %s'; $params[] = $to_date; }
        $rows_sql = 'SELECT s.*,b.name AS bank_name FROM ' . WBSJ_ACC_Database::table( 'bank_statement_lines' ) . ' s LEFT JOIN ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' b ON b.id=s.treasury_account_id WHERE ' . implode( ' AND ', $where ) . ' ORDER BY s.statement_date DESC,s.id DESC LIMIT 150';
        $rows = $params ? $wpdb->get_results( $wpdb->prepare( $rows_sql, $params ) ) : $wpdb->get_results( $rows_sql );
        $summary = WBSJ_ACC_Operations::statement_reconciliation_summary( $bank_filter, $batch_filter );
        $batches = $wpdb->get_results(
            'SELECT ib.*,cb.name AS bank_name,
                (SELECT COUNT(*) FROM ' . WBSJ_ACC_Database::table( 'bank_statement_lines' ) . ' sl WHERE sl.batch_id=ib.id) AS line_count,
                (SELECT COUNT(*) FROM ' . WBSJ_ACC_Database::table( 'bank_statement_lines' ) . " sl WHERE sl.batch_id=ib.id AND sl.status='matched') AS matched_count
             FROM " . WBSJ_ACC_Database::table( 'import_batches' ) . ' ib LEFT JOIN ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' cb ON cb.id=ib.treasury_account_id
             WHERE ib.import_type=\'bank_statement\' ORDER BY ib.id DESC LIMIT 10'
        );
        $this->header( 'تطبیق صورت‌حساب بانکی', 'درون‌ریزی پیش‌نمایش‌دار، کنترل مانده، تطبیق خودکار مطمئن و ثبت تاریخچه عملیات' );

        echo '<div class="wbsj-acc-stats-grid">';
        $stat_cards = array(
            array( 'کل ردیف‌ها', $summary['total_count'], 'blue' ),
            array( 'تطبیق‌شده', $summary['matched_count'], 'green' ),
            array( 'تطبیق‌نشده', $summary['unmatched_count'], 'orange' ),
            array( 'درصد تطبیق', $summary['total_count'] ? number_format_i18n( 100 * $summary['matched_count'] / $summary['total_count'], 1 ) . '%' : '۰٪', 'purple' ),
        );
        foreach ( $stat_cards as $card ) {
            echo '<div class="wbsj-acc-stat"><span>' . esc_html( $card[0] ) . '</span><strong>' . esc_html( $card[1] ) . '</strong></div>';
        }
        echo '</div><p class="description">مبلغ تطبیق‌شده: ' . esc_html( $this->money( $summary['matched_amount'] ) ) . ' · مبلغ تطبیق‌نشده: ' . esc_html( $this->money( $summary['unmatched_amount'] ) ) . ' · آمار بر اساس حساب/دسته انتخابی است.</p>';

        $preview_token = isset( $_GET['preview'] ) && is_scalar( $_GET['preview'] ) ? sanitize_key( wp_unslash( $_GET['preview'] ) ) : '';
        $stored_preview = '' !== $preview_token ? get_transient( $this->bank_statement_preview_key( $preview_token ) ) : false;
        $preview = false;
        if ( is_array( $stored_preview ) && isset( $stored_preview['payload'], $stored_preview['encoding'] ) ) {
            if ( 'gz' === $stored_preview['encoding'] ) {
                $compressed = base64_decode( (string) $stored_preview['payload'], true );
                $preview_json = false !== $compressed ? @gzuncompress( $compressed ) : false;
            } else {
                $preview_json = (string) $stored_preview['payload'];
            }
            if ( is_string( $preview_json ) ) {
                $preview = json_decode( $preview_json, true );
            }
        }
        if ( is_array( $preview ) ) {
            echo '<div class="wbsj-acc-panel wbsj-acc-bank-preview"><h2>پیش‌نمایش صورت‌حساب</h2>';
            echo '<p>فایل: <strong>' . esc_html( $preview['file_name'] ) . '</strong> · حساب: <strong>' . esc_html( $preview['bank_name'] ) . '</strong></p>';
            echo '<div class="wbsj-acc-inline-stats"><span>ردیف قابل ورود: <strong>' . absint( count( $preview['rows'] ) ) . '</strong></span><span>تکراری: <strong>' . absint( $preview['duplicates'] ) . '</strong></span><span>دارای خطا: <strong>' . absint( count( $preview['errors'] ) ) . '</strong></span></div>';
            if ( ! empty( $preview['rows'] ) ) {
                echo '<div class="wbsj-acc-table-scroll"><table class="widefat striped"><thead><tr><th>ردیف فایل</th><th>تاریخ</th><th>نوع</th><th>مبلغ</th><th>شماره مرجع</th><th>شرح</th></tr></thead><tbody>';
                foreach ( array_slice( $preview['rows'], 0, 8 ) as $preview_row ) {
                    echo '<tr><td>' . absint( $preview_row['source_row'] ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $preview_row['date'] ) ) . '</td><td>' . esc_html( 'deposit' === $preview_row['direction'] ? 'واریز' : 'برداشت' ) . '</td><td>' . esc_html( $this->money( $preview_row['amount'] ) ) . '</td><td>' . esc_html( $preview_row['reference'] ) . '</td><td>' . esc_html( $preview_row['description'] ) . '</td></tr>';
                }
                echo '</tbody></table></div>';
                if ( count( $preview['rows'] ) > 8 ) { echo '<p class="description">۸ ردیف نخست نمایش داده شده‌اند؛ تمام ردیف‌های معتبر در زمان تأیید وارد می‌شوند.</p>'; }
            }
            if ( ! empty( $preview['errors'] ) ) {
                echo '<div class="notice notice-warning inline"><p>ردیف‌های دارای خطا وارد نمی‌شوند:</p><ul>';
                foreach ( array_slice( $preview['errors'], 0, 12 ) as $preview_error ) {
                    echo '<li>ردیف ' . absint( $preview_error['row'] ) . ': ' . esc_html( $preview_error['message'] ) . '</li>';
                }
                echo '</ul></div>';
            }
            if ( ! empty( $preview['rows'] ) ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_commit_bank_statement_import"><input type="hidden" name="preview_token" value="' . esc_attr( $preview_token ) . '">';
                wp_nonce_field( 'wbsj_acc_commit_bank_statement_import_' . $preview_token );
                echo '<button class="button button-primary">تأیید و ثبت ' . absint( count( $preview['rows'] ) ) . ' ردیف معتبر</button> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-reconciliation' ) ) . '">لغو پیش‌نمایش</a></form>';
            } else {
                echo '<p class="description">هیچ ردیف معتبری برای ثبت وجود ندارد. فایل را اصلاح و دوباره بارگذاری کنید.</p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-reconciliation' ) ) . '">بازگشت</a>';
            }
            echo '</div>';
        }

        echo '<div class="wbsj-acc-panel"><h2>درون‌ریزی صورت‌حساب CSV</h2><p>ابتدا فایل بررسی می‌شود؛ هیچ ردیفی تا زمان تأیید پیش‌نمایش وارد پایگاه داده نخواهد شد. ستون‌های الزامی: تاریخ، مبلغ و نوع گردش. مبالغ فایل CSV صورت‌حساب بانکی به ریالِ درج‌شده در فایل خوانده می‌شوند؛ مانده‌های دستی با واحد انتخابی تنظیمات دریافت می‌شوند. شماره مرجع و شرح اختیاری هستند.</p>';
        echo '<form enctype="multipart/form-data" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_import_bank_statement">';
        wp_nonce_field( 'wbsj_acc_import_bank_statement' );
        echo '<div class="wbsj-acc-form-grid"><label class="wbsj-acc-field"><span>حساب بانکی</span><select name="treasury_account_id" required><option value="">انتخاب حساب</option>';
        foreach ( $banks as $bank ) { echo '<option value="' . absint( $bank->id ) . '">' . esc_html( $bank->name ) . '</option>'; }
        echo '</select></label><label class="wbsj-acc-field"><span>مانده اول دوره (' . esc_html( WBSJ_ACC_Currency::label() ) . '؛ اختیاری)</span><input type="number" step="any" name="opening_balance" placeholder="مثلاً 25000000"></label><label class="wbsj-acc-field"><span>مانده پایان دوره (' . esc_html( WBSJ_ACC_Currency::label() ) . '؛ اختیاری)</span><input type="number" step="any" name="closing_balance" placeholder="مثلاً 31200000"></label><label class="wbsj-acc-field"><span>فایل CSV</span><input type="file" name="statement_file" accept=".csv,text/csv" required></label></div><button class="button button-primary">بررسی و پیش‌نمایش فایل</button></form><p><a href="' . esc_url( WBSJ_ACC_URL . 'templates/bank-statement-template.csv' ) . '" download>دانلود قالب CSV</a></p></div>';

        echo '<div class="wbsj-acc-panel"><h2>دسته‌های درون‌ریزی اخیر</h2>';
        if ( $batches ) {
            echo '<div class="wbsj-acc-table-scroll"><table class="widefat striped"><thead><tr><th>شناسه</th><th>حساب</th><th>فایل</th><th>بازه</th><th>ردیف‌ها</th><th>وضعیت مانده</th><th>اختلاف مانده</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $batches as $batch ) {
                $batch_status_label = array( 'balanced' => 'مانده تأیید شد', 'variance' => 'دارای مغایرت', 'not_provided' => 'مانده اعلام نشده', 'corrected' => 'اصلاح‌شده؛ نیازمند کنترل مجدد' );
                $batch_label = $batch_status_label[ $batch->batch_status ] ?? 'ثبت‌شده';
                $range = $batch->statement_start_date ? WBSJ_ACC_Reports::format_date( $batch->statement_start_date ) . ' تا ' . WBSJ_ACC_Reports::format_date( $batch->statement_end_date ) : '—';
                echo '<tr><td>#' . absint( $batch->id ) . '</td><td>' . esc_html( $batch->bank_name ) . '</td><td>' . esc_html( $batch->file_name ) . '</td><td>' . esc_html( $range ) . '</td><td>' . absint( $batch->line_count ) . ' / ' . absint( $batch->matched_count ) . ' تطبیق</td><td>' . esc_html( $batch_label ) . '</td><td>' . esc_html( $this->money( $batch->balance_difference ) ) . '</td><td>';
                echo '<a href="' . esc_url( add_query_arg( array( 'page' => 'wbsj-acc-reconciliation', 'batch_id' => absint( $batch->id ) ), admin_url( 'admin.php' ) ) ) . '">مشاهده ردیف‌ها</a> ';
                echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_auto_match_statements"><input type="hidden" name="batch_id" value="' . absint( $batch->id ) . '">';
                wp_nonce_field( 'wbsj_acc_auto_match_statements_' . absint( $batch->id ) );
                echo '<button class="button button-small">تطبیق خودکار</button></form></td></tr>';
            }
            echo '</tbody></table></div>';
        } else { echo '<p class="wbsj-acc-empty">هنوز صورت‌حسابی درون‌ریزی نشده است.</p>'; }
        echo '</div>';

        echo '<div class="wbsj-acc-panel"><h2>تطبیق و مغایرت‌گیری</h2><p>تطبیق خودکار فقط برای پیشنهادهای با اطمینان بالا انجام می‌شود. ردیف‌های مبهم یا کم‌اطمینان برای تصمیم حسابدار باقی می‌مانند.</p>';
        echo '<form class="wbsj-acc-toolbar-form" method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '"><input type="hidden" name="page" value="wbsj-acc-reconciliation"><label>حساب بانکی<select name="bank_id"><option value="0">همه حساب‌ها</option>';
        foreach ( $banks as $bank ) { echo '<option value="' . absint( $bank->id ) . '" ' . selected( $bank_filter, $bank->id, false ) . '>' . esc_html( $bank->name ) . '</option>'; }
        echo '</select></label><label>وضعیت<select name="status"><option value="">همه</option><option value="unmatched" ' . selected( $status_filter, 'unmatched', false ) . '>تطبیق‌نشده</option><option value="matched" ' . selected( $status_filter, 'matched', false ) . '>تطبیق‌شده</option></select></label><label>از تاریخ<input name="date_from" placeholder="۱۴۰۵/۰۹/۰۱" value="' . esc_attr( $date_from_input ) . '"></label><label>تا تاریخ<input name="date_to" placeholder="۱۴۰۵/۰۹/۳۰" value="' . esc_attr( $date_to_input ) . '"></label><button class="button">اعمال فیلتر</button></form>';
        echo '<div class="wbsj-acc-toolbar-actions">';
        if ( 'matched' !== $status_filter ) {
            echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_auto_match_statements"><input type="hidden" name="treasury_account_id" value="' . absint( $bank_filter ) . '"><input type="hidden" name="date_from" value="' . esc_attr( $date_from_input ) . '"><input type="hidden" name="date_to" value="' . esc_attr( $date_to_input ) . '">';
            wp_nonce_field( 'wbsj_acc_auto_match_statements_0' );
            echo '<button class="button button-primary">تطبیق خودکار ردیف‌های فیلترشده</button></form>';
        }
        echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_export_unmatched_statements"><input type="hidden" name="treasury_account_id" value="' . absint( $bank_filter ) . '"><input type="hidden" name="date_from" value="' . esc_attr( $date_from_input ) . '"><input type="hidden" name="date_to" value="' . esc_attr( $date_to_input ) . '">';
        wp_nonce_field( 'wbsj_acc_export_unmatched_statements' );
        echo '<button class="button">خروجی CSV مغایرت‌ها</button></form></div>';

        if ( $rows ) {
            echo '<div class="wbsj-acc-table-scroll"><table class="widefat striped"><thead><tr><th>بانک</th><th>تاریخ</th><th>نوع</th><th>مبلغ</th><th>شرح / مرجع</th><th>وضعیت و اطمینان</th><th>پیشنهاد / عملیات</th></tr></thead><tbody>';
            foreach ( $rows as $row ) {
                $status_label = ( 'matched' === $row->status ) ? 'تطبیق‌شده' : 'تطبیق‌نشده';
                $match_label = '';
                if ( 'matched' === $row->status ) {
                    $match_label = ( 'manual' === $row->match_method ? 'دستی' : 'خودکار' ) . ' · ' . number_format_i18n( (float) $row->match_confidence, 0 ) . '% · تراکنش #' . absint( $row->matched_transaction_id );
                }
                echo '<tr><td>' . esc_html( $row->bank_name ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $row->statement_date ) ) . '<small class="wbsj-acc-muted">دسته #' . absint( $row->batch_id ) . ' / ردیف ' . absint( $row->source_row ) . '</small></td><td>' . esc_html( 'deposit' === $row->direction ? 'واریز' : 'برداشت' ) . '</td><td>' . esc_html( $this->money( $row->amount ) ) . '</td><td>' . esc_html( $row->description . ' ' . $row->reference ) . '</td><td>' . esc_html( $status_label . ( $match_label ? ' · ' . $match_label : '' ) ) . '</td><td>';
                if ( 'unmatched' === $row->status ) {
                    $candidates = WBSJ_ACC_Operations::statement_match_candidates( $row->id, 5 );
                    if ( $candidates ) {
                        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbsj-acc-match-form"><input type="hidden" name="action" value="wbsj_acc_match_statement"><input type="hidden" name="line_id" value="' . absint( $row->id ) . '">';
                        wp_nonce_field( 'wbsj_acc_match_statement_' . $row->id );
                        echo '<select name="transaction_id" required><option value="">انتخاب تراکنش پیشنهادی</option>';
                        foreach ( $candidates as $candidate ) {
                            $candidate_label = '#' . $candidate['id'] . ' · ' . WBSJ_ACC_Reports::format_date( $candidate['date'] ) . ' · ' . $this->money( $candidate['amount'] ) . ' · ' . $candidate['score'] . '%';
                            if ( $candidate['reference'] ) { $candidate_label .= ' · ' . $candidate['reference']; }
                            echo '<option value="' . absint( $candidate['id'] ) . '">' . esc_html( $candidate_label ) . '</option>';
                        }
                        echo '</select><button class="button button-small">تأیید تطبیق دستی</button></form>';
                    } else {
                        echo '<span class="description">تراکنش مشابهی پیدا نشد.</span>';
                    }
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbsj-acc-inline-form"><input type="hidden" name="action" value="wbsj_acc_match_statement"><input type="hidden" name="line_id" value="' . absint( $row->id ) . '"><input type="hidden" name="transaction_id" value="0">';
                    wp_nonce_field( 'wbsj_acc_match_statement_' . $row->id );
                    echo '<button class="button button-small">تلاش برای تطبیق خودکار</button></form>';
                    echo '<details class="wbsj-acc-row-correction"><summary>اصلاح اطلاعات ردیف</summary><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_correct_statement"><input type="hidden" name="line_id" value="' . absint( $row->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_correct_statement_' . $row->id );
                    echo '<label>تاریخ<input name="date" value="' . esc_attr( WBSJ_ACC_Reports::format_date( $row->statement_date ) ) . '" required></label><label>مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')<input type="number" step="any" name="amount" value="' . esc_attr( WBSJ_ACC_Currency::input_value( $row->amount ) ) . '" required></label><label>نوع گردش<select name="direction"><option value="deposit" ' . selected( $row->direction, 'deposit', false ) . '>واریز</option><option value="withdraw" ' . selected( $row->direction, 'withdraw', false ) . '>برداشت</option></select></label><label>شماره مرجع<input name="reference" value="' . esc_attr( $row->reference ) . '"></label><label>شرح<input name="description" value="' . esc_attr( $row->description ) . '"></label><button class="button button-small">ذخیره اصلاحات</button></form></details>';
                } else {
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbsj-acc-inline-form"><input type="hidden" name="action" value="wbsj_acc_unmatch_statement"><input type="hidden" name="line_id" value="' . absint( $row->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_unmatch_statement_' . $row->id );
                    echo '<button class="button button-small">لغو تطبیق</button></form>';
                }
                echo '</td></tr>';
            }
            echo '</tbody></table></div>';
        } else { echo '<p class="wbsj-acc-empty">ردیفی با فیلترهای انتخاب‌شده پیدا نشد.</p>'; }
        echo '<p class="description">برای حفظ صحت حسابداری، تطبیق فقط ارتباط ردیف صورت‌حساب با گردش ثبت‌شده را مشخص می‌کند و سند یا گردش مالی جدید ایجاد نمی‌کند.</p></div>';

        $audit_rows = $wpdb->get_results(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'audit_logs' ) . " WHERE event_key IN ('bank_statement_imported','bank_statement_matched','bank_statement_unmatched','bank_statement_corrected','bank_statement_auto_match_run') ORDER BY id DESC LIMIT 30"
        );
        echo '<div class="wbsj-acc-panel"><h2>سوابق عملیات تطبیق بانکی</h2>';
        if ( $audit_rows ) {
            $audit_labels = array(
                'bank_statement_imported' => 'درون‌ریزی صورت‌حساب',
                'bank_statement_matched' => 'تطبیق ردیف',
                'bank_statement_unmatched' => 'لغو تطبیق',
                'bank_statement_corrected' => 'اصلاح اطلاعات ردیف',
                'bank_statement_auto_match_run' => 'اجرای تطبیق گروهی',
            );
            echo '<div class="wbsj-acc-table-scroll"><table class="widefat striped"><thead><tr><th>زمان</th><th>عملیات</th><th>شناسه رکورد</th><th>کاربر</th><th>جزئیات</th></tr></thead><tbody>';
            foreach ( $audit_rows as $audit_row ) {
                echo '<tr><td>' . esc_html( $audit_row->created_at ) . '</td><td>' . esc_html( $audit_labels[ $audit_row->event_key ] ?? $audit_row->event_key ) . '</td><td>' . esc_html( $audit_row->object_type ) . ' #' . absint( $audit_row->object_id ) . '</td><td>#' . absint( $audit_row->user_id ) . '</td><td>' . esc_html( wp_trim_words( (string) $audit_row->details, 28, '…' ) ) . '</td></tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<p class="wbsj-acc-empty">هنوز عملیات تطبیق بانکی ثبت نشده است.</p>';
        }
        echo '</div>';
        $this->footer();
    }

    public function products() {
        if ( ! $this->user_can( 'wbsj_acc_view_stock' ) && ! $this->user_can( 'wbsj_acc_manage_products' ) ) {
            wp_die( esc_html__( 'شما اجازه مشاهده اطلاعات کالا و انبار را ندارید.', 'wbsj-acc' ), 403 );
        }
        $can_manage_products = $this->user_can( 'wbsj_acc_manage_products' );
        global $wpdb;
        $products = WBSJ_ACC_Database::table( 'products' );
        $stock = WBSJ_ACC_Database::table( 'stock' );
        $warehouses = $wpdb->get_results( "SELECT * FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY id ASC" );
        $product_categories = $wpdb->get_results( "SELECT id,name,parent_id FROM " . WBSJ_ACC_Database::table( 'product_categories' ) . " WHERE status='active' ORDER BY parent_id,name" );
        $edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
        $editing = $edit_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $products WHERE id=%d AND status='active'", $edit_id ) ) : null;
        if ( $edit_id && ! $can_manage_products ) {
            wp_die( esc_html__( 'مجوز ویرایش اطلاعات کالا را ندارید.', 'wbsj-acc' ), 403 );
        }
        if ( $edit_id && ! $editing ) {
            $this->redirect( 'wbsj-acc-products', 'کالای موردنظر برای ویرایش پیدا نشد.', 'error' );
        }
        $product_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $product_where = "p.status='active'";
        if ( $product_search ) {
            $like = '%' . $wpdb->esc_like( $product_search ) . '%';
            $product_where .= $wpdb->prepare( ' AND (p.name LIKE %s OR p.sku LIKE %s OR p.barcode LIKE %s)', $like, $like, $like );
        }
        $rows = $wpdb->get_results( "SELECT p.*, COALESCE(s.qty,0) AS stock_qty FROM $products p LEFT JOIN (SELECT product_id,SUM(quantity) qty FROM $stock GROUP BY product_id) s ON s.product_id=p.id WHERE $product_where ORDER BY p.id DESC LIMIT 300" );
        $this->header( 'مدیریت کالاها', 'تعریف، ویرایش و قیمت‌گذاری کالاها و خدمات' );
        if ( $this->user_can( 'wbsj_acc_catalog_manage' ) || $this->user_can( 'wbsj_acc_import_export' ) ) {
            echo '<div class="wbsj-acc-panel wbsj-acc-import-shortcut"><strong>عملیات پیشرفته کالا</strong><p>واحدهای چندگانه، بارکدها، مشخصات فنی، سریال، گارانتی و ورود گروهی اطلاعات.</p>';
            if ( $this->user_can( 'wbsj_acc_catalog_manage' ) ) {
                echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-product-catalog' ) ) . '">مدیریت کاتالوگ پیشرفته</a> ';
            }
            if ( $this->user_can( 'wbsj_acc_import_export' ) ) {
                echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-import' ) ) . '">ورود و خروج Excel / CSV</a>';
            }
            echo '</div>';
        }
        echo '<div class="wbsj-acc-columns">';
        if ( $can_manage_products ) {
            echo '<div class="wbsj-acc-panel"><h2>' . ( $editing ? 'ویرایش کالا' : 'تعریف کالای جدید' ) . '</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product"><input type="hidden" name="product_id" value="' . absint( $editing->id ?? 0 ) . '">';
        wp_nonce_field( 'wbsj_acc_save_product' );
        $value = static function ( $key, $default = '' ) use ( $editing ) { return $editing && isset( $editing->$key ) ? $editing->$key : $default; };
        $this->field( 'نام کالا', 'name', $value( 'name' ), 'text', true );
        $this->field( 'شرح دوم', 'alt_name', $value( 'alt_name' ) );
        $this->field( 'کد کالا / SKU', 'sku', $value( 'sku' ) );
        $this->field( 'بارکد اصلی', 'barcode', $value( 'barcode' ) );
        echo '<label class="wbsj-acc-field"><span>دسته‌بندی</span><select name="category_id"><option value="0">بدون دسته‌بندی ساختاریافته</option>'; foreach ( $product_categories as $cat ) { echo '<option value="' . absint( $cat->id ) . '" ' . selected( (int) $value( 'category_id', 0 ), (int) $cat->id, false ) . '>' . esc_html( ( $cat->parent_id ? '— ' : '' ) . $cat->name ) . '</option>'; } echo '</select><small>برای ساخت و مدیریت دسته‌ها از بخش کاتالوگ پیشرفته استفاده کنید.</small></label>';
        if ( $editing && empty( $editing->category_id ) && ! empty( $editing->category ) ) { echo '<input type="hidden" name="category" value="' . esc_attr( $editing->category ) . '">'; }
        $this->field( 'برند', 'brand', $value( 'brand' ) );
        $this->field( 'مدل', 'model', $value( 'model' ) );
        $this->field( 'واحد پایه اندازه‌گیری', 'unit', $value( 'unit', 'عدد' ) );
        if ( $this->user_can( 'wbsj_acc_view_purchase_price' ) ) {
            $this->field( 'قیمت خرید (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'purchase_price', $value( 'purchase_price', '0' ), 'number' );
        } else {
            echo '<p class="description">قیمت خرید برای نقش فعلی مخفی است.</p>';
        }
        $this->field( 'قیمت همکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'partner_price', $value( 'partner_price', '0' ), 'number' );
        $this->field( 'قیمت عمده (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'wholesale_price', $value( 'wholesale_price', '0' ), 'number' );
        $this->field( 'قیمت فروش (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'sale_price', $value( 'sale_price', '0' ), 'number' );
        $this->field( 'مدت گارانتی پیش‌فرض (ماه)', 'warranty_months', $value( 'warranty_months', '0' ), 'number' );
        $this->field( 'حداقل موجودی', 'min_stock', $value( 'min_stock', '0' ), 'number' );
        $this->field( 'شناسه کالا/خدماتی سامانه مؤدیان', 'tax_item_id', $value( 'tax_item_id' ) );
        $this->field( 'درصد مالیات', 'tax_percent', $value( 'tax_percent', '0' ), 'number' );
        $this->field( 'ملاحظات', 'notes', $value( 'notes' ), 'textarea' );
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="track_stock" value="1" ' . checked( (int) $value( 'track_stock', 1 ), 1, false ) . '> کنترل موجودی این کالا فعال باشد</label><label class="wbsj-acc-check"><input type="checkbox" name="unlimited_stock" value="1" ' . checked( (int) $value( 'unlimited_stock', 0 ), 1, false ) . '> موجودی نامحدود / بدون کنترل انبار</label><label class="wbsj-acc-check"><input type="checkbox" name="is_service" value="1" ' . checked( (int) $value( 'is_service', 0 ), 1, false ) . '> این مورد خدمت است، نه کالای انباری</label><label class="wbsj-acc-check"><input type="checkbox" name="is_bundle" value="1" ' . checked( (int) $value( 'is_bundle', 0 ), 1, false ) . '> این کالا یک بسته / کالای ترکیبی است</label><div class="wbsj-acc-form-actions"><button class="button button-primary button-large">' . ( $editing ? 'ذخیره تغییرات کالا' : 'ثبت کالا' ) . '</button>' . ( $editing ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-products' ) ) . '">لغو ویرایش</a>' : '' ) . '</div></form>';
        if ( $editing ) {
            echo '<p class="description"><a href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-product-catalog&product_id=' . absint( $editing->id ) ) ) . '">باز کردن پرونده پیشرفته این کالا</a></p>';
            if ( $this->user_can( 'wbsj_acc_manage_stock_documents' ) ) {
                echo '<div class="wbsj-acc-panel" style="margin-top:16px"><h2>مدیریت موجودی این کالا</h2>';
                if ( ! empty( $editing->track_stock ) && empty( $editing->is_service ) && empty( $editing->is_bundle ) ) {
                    $product_stock_rows = $wpdb->get_results( $wpdb->prepare( "SELECT warehouse_id,quantity FROM $stock WHERE product_id=%d", absint( $editing->id ) ) );
                    $product_stock_by_warehouse = array();
                    foreach ( (array) $product_stock_rows as $product_stock_row ) {
                        $product_stock_by_warehouse[ (int) $product_stock_row->warehouse_id ] = $product_stock_row->quantity;
                    }
                    echo '<p class="description">موجودی هر انبار جداگانه مدیریت می‌شود. می‌توانید مقدار را به موجودی فعلی اضافه کنید یا موجودی نهایی آن انبار را ثبت کنید.</p>';
                    if ( $warehouses ) {
                        echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>انبار</th><th>موجودی فعلی</th></tr></thead><tbody>';
                        foreach ( $warehouses as $warehouse ) {
                            $warehouse_quantity = $product_stock_by_warehouse[ (int) $warehouse->id ] ?? 0;
                            echo '<tr><td>' . esc_html( $warehouse->name ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( $warehouse_quantity ) . ' ' . $editing->unit ) . '</td></tr>';
                        }
                        echo '</tbody></table></div>';
                        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:14px"><input type="hidden" name="action" value="wbsj_acc_adjust_product_stock"><input type="hidden" name="product_id" value="' . absint( $editing->id ) . '">';
                        wp_nonce_field( 'wbsj_acc_adjust_product_stock_' . absint( $editing->id ) );
                        echo '<div class="wbsj-acc-form-grid"><label class="wbsj-acc-field"><span>انبار</span><select name="warehouse_id" required><option value="">انتخاب انبار</option>';
                        foreach ( $warehouses as $warehouse ) {
                            echo '<option value="' . absint( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>';
                        }
                        echo '</select></label><label class="wbsj-acc-field"><span>نوع تغییر موجودی</span><select name="stock_mode"><option value="add">افزودن به موجودی فعلی</option><option value="set">ثبت موجودی نهایی (جایگزینی مقدار فعلی)</option></select></label><label class="wbsj-acc-field"><span>مقدار (' . esc_html( $editing->unit ) . ')</span><input type="number" name="quantity" min="0" step="0.001" inputmode="decimal" placeholder="مثلاً 12 یا 12.5 یا 12.125" required></label></div>';
                        echo '<label class="wbsj-acc-field"><span>شرح / توضیحات (اختیاری)</span><textarea name="stock_note" rows="2" placeholder="مثلاً موجودی اولیه یا اصلاح شمارش انبار"></textarea></label>';
                        echo '<p class="wbsj-acc-import-note"><strong>توجه:</strong> «افزودن» مقدار واردشده را به موجودی فعلی اضافه می‌کند؛ «ثبت موجودی نهایی» موجودی آن انبار را دقیقاً برابر مقدار واردشده قرار می‌دهد. در صورت وجود رزرو فعال، نمی‌توان موجودی نهایی را کمتر از مقدار رزروشده ثبت کرد. تمام تغییرات به‌صورت سند و گردش انبار ثبت می‌شوند.</p><button class="button button-primary">ثبت تغییر موجودی</button></form>';
                    } else {
                        echo '<p class="wbsj-acc-empty">برای ثبت موجودی ابتدا از بخش انبارها یک انبار فعال تعریف کنید.</p>';
                    }
                } else {
                    echo '<p class="description">برای ثبت موجودی، ابتدا گزینه «کنترل موجودی این کالا فعال باشد» را در اطلاعات پایه فعال کنید. خدمات، کالاهای ترکیبی و کالاهای دارای موجودی نامحدود موجودی مستقل ندارند.</p>';
                }
                echo '</div>';
            }
        }
        echo '</div>';
        }
        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><h2>فهرست کالاها</h2><span class="wbsj-acc-count">' . number_format_i18n( count( $rows ) ) . ' کالا</span></div><form method="get" class="wbsj-acc-inline-form"><input type="hidden" name="page" value="wbsj-acc-products"><label class="wbsj-acc-field"><span>جستجوی کالا، کد یا بارکد</span><input type="search" name="s" value="' . esc_attr( $product_search ) . '" placeholder="نام کالا، SKU یا بارکد"></label><button class="button">جستجو</button><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-products' ) ) . '">پاک کردن</a></form>';
        if ( $rows ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کالا</th><th>کد</th><th>قیمت فروش</th><th>موجودی کل</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $rows as $row ) {
                $low = $row->track_stock && (float) $row->stock_qty <= (float) $row->min_stock;
                $kind = $row->is_service ? 'خدمت' : ( $row->is_bundle ? 'ترکیبی' : 'کالا' );
                $product_actions = array();
                if ( $can_manage_products ) {
                    $product_actions[] = '<a href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-products&edit=' . absint( $row->id ) ) ) . '">ویرایش</a>';
                }
                if ( $this->user_can( 'wbsj_acc_catalog_manage' ) ) {
                    $product_actions[] = '<a href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-product-catalog&product_id=' . absint( $row->id ) ) ) . '">پرونده پیشرفته</a>';
                }
                echo '<tr><td><strong>' . esc_html( $row->name ) . '</strong><small class="wbsj-acc-subline">' . esc_html( $row->category . ' · ' . $kind ) . '</small></td><td>' . esc_html( $row->sku ?: '—' ) . '</td><td>' . esc_html( $this->money( $row->sale_price ) ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( $row->stock_qty ) ) . ' ' . esc_html( $row->unit ) . '</td><td><span class="wbsj-acc-status ' . ( $low ? 'status-warning' : 'status-issued' ) . '">' . ( $low ? 'نیازمند بررسی' : 'عادی' ) . '</span></td><td>' . implode( ' · ', $product_actions ) . '</td></tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="wbsj-acc-empty">هنوز کالایی تعریف نشده است.</div>';
        }
        echo '</div></div>';
        if ( $warehouses && $this->user_can( 'wbsj_acc_adjust_stock' ) ) {
            echo '<div class="wbsj-acc-panel"><h2>اصلاح موجودی</h2><p class="description">هر اصلاح موجودی با علت و سابقه مستقل ثبت می‌شود.</p><form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_adjust_stock">';
            wp_nonce_field( 'wbsj_acc_adjust_stock' );
            echo '<label class="wbsj-acc-field"><span>کالا</span><select name="product_id" required><option value="">انتخاب کالا</option>';
            foreach ( $rows as $row ) { echo '<option value="' . absint( $row->id ) . '">' . esc_html( $row->name ) . '</option>'; }
            echo '</select></label>';
        if ( ! $edit_id ) {
            $this->field( 'یا نام مشتری / تأمین‌کننده را دستی وارد کنید', 'manual_party_name', '', 'text' );
            $this->field( 'نام شرکت طرف‌حساب (اختیاری)', 'manual_party_company', '' );
            $this->field( 'تلفن طرف‌حساب (اختیاری)', 'manual_party_phone', '' );
            $this->field( 'شناسه ملی / کد ملی (اختیاری)', 'manual_party_national_id', '' );
            $this->field( 'کد پستی (اختیاری)', 'manual_party_postal_code', '' );
            $this->field( 'نشانی طرف‌حساب (اختیاری)', 'manual_party_address', '' );
        }
        echo '<label class="wbsj-acc-field"><span>انبار</span><select name="warehouse_id" required><option value="">انتخاب انبار</option>';
            foreach ( $warehouses as $warehouse ) { echo '<option value="' . absint( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>'; }
            echo '</select></label><label class="wbsj-acc-field"><span>نوع عملیات</span><select name="direction"><option value="in">ورود</option><option value="out">خروج</option></select></label>';
            $this->field( 'مقدار', 'quantity', '1', 'number' );
            $this->field( 'علت اصلاح', 'reason', '', 'text', true );
            echo '<button class="button button-primary">ثبت اصلاح موجودی</button></form></div>';
        }
        $this->footer();
    }

    public function barcode_labels() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        global $wpdb;
        $products = $wpdb->get_results( "SELECT id,name,sku,barcode FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' ORDER BY name ASC" );
        $product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
        $selected_product = null;
        foreach ( $products as $product ) {
            if ( (int) $product->id === $product_id ) {
                $selected_product = $product;
                break;
            }
        }
        $barcodes = array();
        if ( $selected_product ) {
            if ( ! empty( $selected_product->barcode ) ) {
                $barcodes[] = (object) array( 'id' => 0, 'barcode' => $selected_product->barcode, 'barcode_type' => 'EAN13', 'label' => 'بارکد اصلی کالا' );
            }
            $alternate = $wpdb->get_results( $wpdb->prepare(
                'SELECT id,barcode,barcode_type FROM ' . WBSJ_ACC_Database::table( 'product_barcodes' ) . ' WHERE product_id=%d ORDER BY is_primary DESC,id ASC',
                $product_id
            ) );
            foreach ( $alternate as $barcode ) {
                $barcodes[] = (object) array(
                    'id' => (int) $barcode->id,
                    'barcode' => $barcode->barcode,
                    'barcode_type' => $barcode->barcode_type,
                    'label' => $barcode->barcode . ' (' . $barcode->barcode_type . ')',
                );
            }
        }
        $barcode_id = isset( $_GET['barcode_id'] ) ? absint( $_GET['barcode_id'] ) : 0;
        $copies = isset( $_GET['copies'] ) ? min( 100, max( 1, absint( $_GET['copies'] ) ) ) : 1;
        $chosen = null;
        foreach ( $barcodes as $barcode ) {
            if ( (int) $barcode->id === $barcode_id ) {
                $chosen = $barcode;
                break;
            }
        }
        if ( ! $chosen && ! empty( $barcodes ) ) {
            $chosen = $barcodes[0];
        }

        $this->header( 'چاپ برچسب بارکد', 'چاپ برچسب قابل اسکن برای بارکدهای استاندارد EAN-13، EAN-8 و UPC-A' );
        echo '<div class="wbsj-acc-panel wbsj-barcode-controls"><form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="wbsj-acc-form-grid">';
        echo '<input type="hidden" name="page" value="wbsj-acc-barcode-label">';
        echo '<label class="wbsj-acc-field"><span>کالا</span><select name="product_id" required onchange="this.form.submit()"><option value="">انتخاب کالا</option>';
        foreach ( $products as $product ) {
            echo '<option value="' . absint( $product->id ) . '" ' . selected( $product_id, $product->id, false ) . '>' . esc_html( $product->name . ( $product->sku ? ' — ' . $product->sku : '' ) ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>بارکد</span><select name="barcode_id">';
        foreach ( $barcodes as $barcode ) {
            echo '<option value="' . absint( $barcode->id ) . '" ' . selected( $barcode_id, $barcode->id, false ) . '>' . esc_html( $barcode->label ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>تعداد نسخه چاپ</span><input type="number" name="copies" min="1" max="100" value="' . absint( $copies ) . '"></label>';
        echo '<button class="button button-primary">نمایش برچسب</button></form>';
        if ( ! $selected_product ) {
            echo '<div class="wbsj-acc-empty">ابتدا کالا را انتخاب کنید.</div>';
        } elseif ( ! $chosen ) {
            echo '<div class="notice notice-warning inline"><p>برای این کالا بارکدی ثبت نشده است. ابتدا بارکد اصلی یا بارکد جایگزین را در کاتالوگ کالا ثبت کنید.</p></div>';
        } else {
            $svg = WBSJ_ACC_Barcode::render_svg( $chosen->barcode, $chosen->barcode_type );
            if ( is_wp_error( $svg ) ) {
                echo '<div class="notice notice-error inline"><p>' . esc_html( $svg->get_error_message() ) . '</p><p>برای چاپ بارکد، نوع و مقدار بارکد باید با استاندارد انتخاب‌شده مطابقت داشته باشد.</p></div>';
            } else {
                echo '<div class="wbsj-barcode-toolbar"><button type="button" class="button button-primary" onclick="window.print()">چاپ برچسب‌ها</button><span>تعداد: ' . absint( $copies ) . ' نسخه</span></div>';
                echo '<div class="wbsj-barcode-sheet">';
                for ( $i = 0; $i < $copies; $i++ ) {
                    echo '<div class="wbsj-barcode-label"><strong>' . esc_html( $selected_product->name ) . '</strong>';
                    if ( $selected_product->sku ) {
                        echo '<small>' . esc_html( $selected_product->sku ) . '</small>';
                    }
                    echo $svg . '</div>';
                }
                echo '</div>';
            }
        }
        echo '</div>';
        echo '<style>
            .wbsj-barcode-controls{max-width:980px}.wbsj-barcode-toolbar{display:flex;align-items:center;gap:14px;margin:18px 0}
            .wbsj-barcode-sheet{display:flex;flex-wrap:wrap;gap:8px}.wbsj-barcode-label{width:62mm;min-height:34mm;box-sizing:border-box;border:1px dashed #cbd5e1;background:#fff;padding:3mm;display:flex;flex-direction:column;align-items:center;justify-content:center;break-inside:avoid}
            .wbsj-barcode-label strong{font-size:11px;color:#111827;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
            .wbsj-barcode-label small{font-size:9px;color:#475569}.wbsj-barcode-label svg{width:100%;max-width:54mm;height:auto}
            @media print{#adminmenumain,#wpadminbar,#wpfooter,.notice,.wbsj-acc-topbar,.wbsj-barcode-controls form,.wbsj-barcode-toolbar{display:none!important}#wpcontent{margin:0!important;padding:0!important}.wbsj-acc-wrap{margin:0!important}.wbsj-barcode-sheet{gap:0}.wbsj-barcode-label{border:0;margin:0;page-break-inside:avoid}}
        </style>';
        $this->footer();
    }

    public function product_catalog() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        global $wpdb;
        $product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
        $products = $wpdb->get_results( "SELECT id,name,sku,unit,is_bundle FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' ORDER BY name ASC" );
        if ( ! $product_id && $products ) { $product_id = (int) $products[0]->id; }
        $selected = $product_id ? $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE id=%d AND status='active'", $product_id ) ) : null;
        if ( $product_id && ! $selected ) { $product_id = 0; }
        $categories = $wpdb->get_results( "SELECT c.*,p.name AS parent_name FROM " . WBSJ_ACC_Database::table( 'product_categories' ) . ' c LEFT JOIN ' . WBSJ_ACC_Database::table( 'product_categories' ) . " p ON p.id=c.parent_id WHERE c.status='active' ORDER BY c.parent_id,c.name" );
        $units = $product_id ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'product_units' ) . ' WHERE product_id=%d AND status=%s ORDER BY unit_name', $product_id, 'active' ) ) : array();
        $barcodes = $product_id ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'product_barcodes' ) . ' WHERE product_id=%d ORDER BY is_primary DESC,id DESC', $product_id ) ) : array();
        $attributes = $product_id ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'product_attributes' ) . ' WHERE product_id=%d ORDER BY id', $product_id ) ) : array();
        $attribute_values = array(); foreach ( $attributes as $attribute ) { $attribute_values[ $attribute->attribute_key ] = $attribute->attribute_value; }
        $serials = $product_id ? $wpdb->get_results( $wpdb->prepare( 'SELECT s.*,w.name AS warehouse_name FROM ' . WBSJ_ACC_Database::table( 'product_serials' ) . ' s LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=s.warehouse_id WHERE s.product_id=%d ORDER BY s.id DESC LIMIT 100', $product_id ) ) : array();
        $bundle_items = $product_id ? $wpdb->get_results( $wpdb->prepare( 'SELECT bi.*,p.name AS component_name,p.sku FROM ' . WBSJ_ACC_Database::table( 'product_bundle_items' ) . ' bi INNER JOIN ' . WBSJ_ACC_Database::table( 'products' ) . ' p ON p.id=bi.component_product_id WHERE bi.bundle_product_id=%d ORDER BY p.name', $product_id ) ) : array();
        $prices = $product_id ? $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'product_price_history' ) . ' WHERE product_id=%d ORDER BY id DESC LIMIT 50', $product_id ) ) : array();
        if ( ! $this->user_can( 'wbsj_acc_view_purchase_price' ) ) {
            $prices = array_values( array_filter( (array) $prices, static function ( $price_row ) {
                return 'purchase_price' !== $price_row->price_type;
            } ) );
        }
        $warehouses = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name" );
        $this->header( 'کاتالوگ پیشرفته کالا', 'واحدها، بارکدها، مشخصات فنی، سریال، گارانتی و تاریخچه قیمت' );
        echo '<div class="wbsj-acc-panel"><form class="wbsj-acc-filter" method="get"><input type="hidden" name="page" value="wbsj-acc-product-catalog"><label>انتخاب کالا<select name="product_id" onchange="this.form.submit()"><option value="0">انتخاب کالا</option>';
        foreach ( $products as $product ) { echo '<option value="' . absint( $product->id ) . '" ' . selected( $product_id, $product->id, false ) . '>' . esc_html( $product->name . ( $product->sku ? ' · ' . $product->sku : '' ) ) . '</option>'; }
        echo '</select></label><button class="button">نمایش پرونده</button>' . ( $selected ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-products&edit=' . $product_id ) ) . '">ویرایش اطلاعات پایه کالا</a>' : '' ) . '</form></div>';
        if ( ! $selected ) {
            echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-empty">برای مدیریت واحدها، بارکدها و مشخصات فنی ابتدا یک کالا ایجاد کنید؛ اما می‌توانید دسته‌بندی‌ها را از همین بخش بسازید.</div></div>';
            echo '<div class="wbsj-acc-panel"><h2>مدیریت دسته‌بندی‌های درختی</h2><form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product_category">'; wp_nonce_field( 'wbsj_acc_save_product_category' ); $this->field( 'نام دسته‌بندی', 'name', '', 'text', true ); echo '<label class="wbsj-acc-field"><span>دسته‌بندی والد</span><select name="parent_id"><option value="0">دسته اصلی</option>'; foreach ( $categories as $category ) { echo '<option value="' . absint( $category->id ) . '">' . esc_html( ( $category->parent_id ? '— ' : '' ) . $category->name ) . '</option>'; } echo '</select></label>'; $this->field( 'توضیحات', 'description' ); echo '<button class="button button-primary">ثبت دسته</button></form>';
            if ( $categories ) { echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>دسته</th><th>والد</th><th>توضیحات</th></tr></thead><tbody>'; foreach ( $categories as $category ) { echo '<tr><td>' . esc_html( $category->name ) . '</td><td>' . esc_html( $category->parent_name ?: '—' ) . '</td><td>' . esc_html( $category->description ) . '</td></tr>'; } echo '</tbody></table></div>'; }
            echo '</div>';
            $this->footer();
            return;
        }
        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>' . esc_html( $selected->name ) . '</h2><p>واحد پایه: ' . esc_html( $selected->unit ) . ' · کد کالا: ' . esc_html( $selected->sku ?: '—' ) . '</p></div><span class="wbsj-acc-status status-issued">پرونده کالا #' . absint( $selected->id ) . '</span></div></div>';
        echo '<div class="wbsj-acc-columns"><div class="wbsj-acc-panel"><h2>تعریف واحد و ضریب تبدیل</h2><p class="description">ضریب نشان می‌دهد هر یک واحد جایگزین معادل چند واحد پایه است؛ مثلاً هر بسته = ۱۰ عدد.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product_unit"><input type="hidden" name="product_id" value="' . $product_id . '">'; wp_nonce_field( 'wbsj_acc_save_product_unit' );
        $this->field( 'نام واحد جایگزین', 'unit_name', '', 'text', true ); $this->field( 'ضریب تبدیل به واحد پایه', 'factor_to_base', '1', 'number', true );
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="is_purchase" value="1"> قابل انتخاب در خرید</label><label class="wbsj-acc-check"><input type="checkbox" name="is_sale" value="1"> قابل انتخاب در فروش</label><button class="button button-primary">ثبت واحد</button></form>';
        if ( $units ) { echo '<h3>واحدهای تعریف‌شده</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>واحد</th><th>ضریب</th><th>خرید</th><th>فروش</th></tr></thead><tbody>'; foreach ( $units as $unit ) { echo '<tr><td>' . esc_html( $unit->unit_name ) . '</td><td>' . esc_html( $unit->factor_to_base ) . ' ' . esc_html( $selected->unit ) . '</td><td>' . ( $unit->is_purchase ? 'بله' : 'خیر' ) . '</td><td>' . ( $unit->is_sale ? 'بله' : 'خیر' ) . '</td></tr>'; } echo '</tbody></table></div>'; }
        echo '</div><div class="wbsj-acc-panel"><h2>بارکدهای متعدد</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product_barcode"><input type="hidden" name="product_id" value="' . $product_id . '">'; wp_nonce_field( 'wbsj_acc_save_product_barcode' );
        $this->field( 'بارکد', 'barcode', '', 'text', true ); echo '<label class="wbsj-acc-field"><span>نوع بارکد</span><select name="barcode_type"><option value="EAN13">EAN-13</option><option value="EAN8">EAN-8</option><option value="UPC">UPC</option><option value="CODE128">Code 128</option><option value="QR">QR</option><option value="CUSTOM">سفارشی</option></select></label><label class="wbsj-acc-check"><input type="checkbox" name="is_primary" value="1"> بارکد اصلی کالا باشد</label><button class="button button-primary">ثبت بارکد</button></form>';
        if ( $barcodes || ! empty( $selected->barcode ) ) { echo '<h3>بارکدهای ثبت‌شده</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>بارکد</th><th>نوع</th><th>وضعیت</th></tr></thead><tbody>'; $listed_barcodes = array(); foreach ( $barcodes as $barcode ) { $listed_barcodes[] = $barcode->barcode; echo '<tr><td>' . esc_html( $barcode->barcode ) . '</td><td>' . esc_html( $barcode->barcode_type ) . '</td><td>' . ( $barcode->is_primary ? 'اصلی' : 'جایگزین' ) . '</td></tr>'; } if ( ! empty( $selected->barcode ) && ! in_array( $selected->barcode, $listed_barcodes, true ) ) { echo '<tr><td>' . esc_html( $selected->barcode ) . '</td><td>ثبت‌شده در پرونده پایه</td><td>اصلی</td></tr>'; } echo '</tbody></table></div>'; }
        echo '</div></div>';
        echo '<div class="wbsj-acc-panel"><h2>مشخصات فنی کالا</h2><p class="description">فیلدهای اختصاصی متناسب با تجهیزات روشنایی و کالاهای الکتریکی.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product_attributes"><input type="hidden" name="product_id" value="' . $product_id . '">'; wp_nonce_field( 'wbsj_acc_save_product_attributes' );
        $technical = array( 'power_watt'=>'توان (وات)', 'voltage'=>'ولتاژ', 'current_amp'=>'جریان (آمپر)', 'color_temperature'=>'دمای رنگ (کلوین)', 'light_color'=>'رنگ نور', 'ip_rating'=>'درجه حفاظت IP', 'cri'=>'شاخص نمود رنگ CRI', 'beam_angle'=>'زاویه تابش', 'dimmable'=>'قابلیت دیمر', 'material'=>'جنس بدنه', 'dimensions'=>'ابعاد', 'weight'=>'وزن', 'warranty_note'=>'توضیحات گارانتی' );
        echo '<div class="wbsj-acc-form-grid">'; foreach ( $technical as $key => $label ) { $this->field( $label, 'attributes[' . $key . ']', $attribute_values[ $key ] ?? '' ); } echo '</div><button class="button button-primary">ذخیره مشخصات فنی</button></form></div>';
        echo '<div class="wbsj-acc-columns"><div class="wbsj-acc-panel"><h2>ثبت شماره سریال و گارانتی</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product_serial"><input type="hidden" name="product_id" value="' . $product_id . '">'; wp_nonce_field( 'wbsj_acc_save_product_serial' );
        $this->field( 'شماره سریال', 'serial_no', '', 'text', true ); $this->field( 'مدت گارانتی (ماه)', 'warranty_months', (int) $selected->warranty_months, 'number' ); $this->field( 'شروع گارانتی (شمسی یا میلادی)', 'warranty_start', '', 'date' );
        echo '<label class="wbsj-acc-field"><span>انبار</span><select name="warehouse_id"><option value="0">بدون تعیین انبار</option>'; foreach ( $warehouses as $warehouse ) { echo '<option value="' . absint( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>'; } echo '</select></label><label class="wbsj-acc-field"><span>وضعیت سریال</span><select name="status"><option value="in_stock">موجود در انبار</option><option value="sold">فروخته‌شده</option><option value="returned">مرجوع‌شده</option><option value="defective">معیوب</option></select></label>'; $this->field( 'توضیحات', 'notes', '', 'textarea' ); echo '<button class="button button-primary">ثبت سریال</button></form>';
        if ( $serials ) { echo '<h3>سریال‌های ثبت‌شده</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>سریال</th><th>وضعیت</th><th>گارانتی تا</th><th>انبار</th><th>تغییر وضعیت</th></tr></thead><tbody>'; foreach ( $serials as $serial ) { $status_labels = array( 'in_stock'=>'موجود', 'sold'=>'فروخته‌شده', 'returned'=>'مرجوعی', 'defective'=>'معیوب', 'void'=>'باطل' ); echo '<tr><td>' . esc_html( $serial->serial_no ) . '</td><td>' . esc_html( $status_labels[ $serial->status ] ?? $serial->status ) . '</td><td>' . esc_html( $serial->warranty_end ? WBSJ_ACC_Reports::format_date( $serial->warranty_end ) : '—' ) . '</td><td>' . esc_html( $serial->warehouse_name ?: '—' ) . '</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_update_product_serial_status"><input type="hidden" name="product_id" value="' . $product_id . '"><input type="hidden" name="serial_id" value="' . absint( $serial->id ) . '">'; wp_nonce_field( 'wbsj_acc_update_product_serial_status_' . absint( $serial->id ) ); echo '<select name="status">'; foreach ( $status_labels as $status_key => $status_label ) { echo '<option value="' . esc_attr( $status_key ) . '" ' . selected( $serial->status, $status_key, false ) . '>' . esc_html( $status_label ) . '</option>'; } echo '</select> <button class="button button-small">ذخیره</button></form></td></tr>'; } echo '</tbody></table></div><p class="description">تغییر وضعیت سریال در این مرحله صرفاً پرونده سریال را به‌روزرسانی می‌کند و هنوز گردش انبار یا فاکتور را تغییر نمی‌دهد.</p>'; }
        $serial_events = $wpdb->get_results( $wpdb->prepare(
            'SELECT e.*,s.serial_no,i.invoice_no,r.return_no FROM ' . WBSJ_ACC_Database::table( 'product_serial_events' ) . ' e
             INNER JOIN ' . WBSJ_ACC_Database::table( 'product_serials' ) . ' s ON s.id=e.serial_id
             LEFT JOIN ' . WBSJ_ACC_Database::table( 'invoices' ) . ' i ON i.id=e.invoice_id
             LEFT JOIN ' . WBSJ_ACC_Database::table( 'sales_returns' ) . ' r ON r.id=e.return_id
             WHERE s.product_id=%d ORDER BY e.id DESC LIMIT 100',
            $product_id
        ) );
        if ( $serial_events ) {
            $event_labels = array(
                'registered' => 'ثبت سریال',
                'purchase_received' => 'ورود از خرید',
                'sold' => 'فروش و شروع گارانتی',
                'sale_return_restocked' => 'برگشت سالم به انبار',
                'sale_return_defective' => 'برگشت معیوب',
                'sale_return_no_stock' => 'برگشت بدون اثر انبار',
                'purchase_returned' => 'برگشت به تأمین‌کننده',
                'manual_status_change' => 'تغییر دستی وضعیت',
            );
            echo '<h3>تاریخچه سریال و گارانتی</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>تاریخ</th><th>سریال</th><th>رویداد</th><th>وضعیت قبل / بعد</th><th>سند</th><th>توضیحات</th></tr></thead><tbody>';
            foreach ( $serial_events as $event ) {
                $document = $event->return_no ?: $event->invoice_no ?: '—';
                echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $event->event_date ) ) . '</td><td>' . esc_html( $event->serial_no ?: '—' ) . '</td><td>' . esc_html( $event_labels[ $event->event_type ] ?? $event->event_type ) . '</td><td>' . esc_html( ( $event->status_before ?: '—' ) . ' / ' . ( $event->status_after ?: '—' ) ) . '</td><td>' . esc_html( $document ) . '</td><td>' . esc_html( $event->notes ) . '</td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '</div><div class="wbsj-acc-panel"><h2>اجزای کالای ترکیبی</h2><p class="description">ابتدا کالا را در فرم اطلاعات پایه به‌عنوان کالای ترکیبی علامت بزنید؛ سپس اجزای بسته را تعریف کنید.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_bundle_item"><input type="hidden" name="bundle_product_id" value="' . $product_id . '">'; wp_nonce_field( 'wbsj_acc_save_bundle_item' );
        echo '<label class="wbsj-acc-field"><span>کالای تشکیل‌دهنده</span><select name="component_product_id" required><option value="">انتخاب کالا</option>'; foreach ( $products as $product ) { if ( (int) $product->id !== $product_id && ! $product->is_bundle ) { echo '<option value="' . absint( $product->id ) . '">' . esc_html( $product->name . ( $product->sku ? ' · ' . $product->sku : '' ) ) . '</option>'; } } echo '</select></label>'; $this->field( 'تعداد از این جزء در هر بسته', 'quantity', '1', 'number', true ); echo '<button class="button button-primary">افزودن / به‌روزرسانی جزء</button></form>';
        if ( $bundle_items ) {
            echo '<h3>ترکیب بسته</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>جزء</th><th>کد</th><th>مقدار در بسته</th></tr></thead><tbody>'; foreach ( $bundle_items as $item ) { echo '<tr><td>' . esc_html( $item->component_name ) . '</td><td>' . esc_html( $item->sku ) . '</td><td>' . esc_html( $item->quantity ) . '</td></tr>'; } echo '</tbody></table></div>';
            echo '<h3>ظرفیت نظری بسته در هر انبار</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>انبار</th><th>حداکثر بسته قابل تشکیل</th></tr></thead><tbody>'; foreach ( $warehouses as $bundle_warehouse ) { echo '<tr><td>' . esc_html( $bundle_warehouse->name ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( WBSJ_ACC_Product_Catalog::bundle_capacity( $product_id, $bundle_warehouse->id ) ) ) . '</td></tr>'; } echo '</tbody></table></div><p class="description">این ظرفیت بر اساس موجودی فیزیکی اجزا پس از کسر رزروهای فعال محاسبه می‌شود؛ در فروش، اجزای بسته به‌صورت خودکار کسر و در برگشت سالم، دوباره به انبار بازگردانده می‌شوند.</p>';
        } else { echo '<div class="wbsj-acc-empty">برای این کالا هنوز ترکیبی تعریف نشده است.</div>'; }
        echo '</div></div>';
        echo '<div class="wbsj-acc-panel"><h2>تاریخچه تغییر قیمت</h2>';
        if ( $prices ) { echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>نوع قیمت</th><th>قیمت قبلی</th><th>قیمت جدید</th><th>منبع</th><th>تاریخ</th></tr></thead><tbody>'; $price_labels = array( 'purchase_price'=>'خرید', 'partner_price'=>'همکاری', 'wholesale_price'=>'عمده', 'sale_price'=>'فروش' ); foreach ( $prices as $price ) { echo '<tr><td>' . esc_html( $price_labels[ $price->price_type ] ?? $price->price_type ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( $price->old_price ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( $price->new_price ) ) . '</td><td>' . esc_html( $price->source ) . '</td><td>' . esc_html( $price->created_at ) . '</td></tr>'; } echo '</tbody></table></div>'; } else { echo '<div class="wbsj-acc-empty">تغییر قیمتی ثبت نشده است. تغییرات بعدی قیمت در این بخش ثبت می‌شوند.</div>'; }
        echo '</div>';
        echo '<div class="wbsj-acc-panel"><h2>مدیریت دسته‌بندی‌های درختی</h2><form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_product_category">'; wp_nonce_field( 'wbsj_acc_save_product_category' ); $this->field( 'نام دسته‌بندی', 'name', '', 'text', true ); echo '<label class="wbsj-acc-field"><span>دسته‌بندی والد</span><select name="parent_id"><option value="0">دسته اصلی</option>'; foreach ( $categories as $category ) { echo '<option value="' . absint( $category->id ) . '">' . esc_html( ( $category->parent_id ? '— ' : '' ) . $category->name ) . '</option>'; } echo '</select></label>'; $this->field( 'توضیحات', 'description' ); echo '<button class="button button-primary">ثبت دسته</button></form>';
        if ( $categories ) { echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>دسته</th><th>والد</th><th>توضیحات</th></tr></thead><tbody>'; foreach ( $categories as $category ) { echo '<tr><td>' . esc_html( $category->name ) . '</td><td>' . esc_html( $category->parent_name ?: '—' ) . '</td><td>' . esc_html( $category->description ) . '</td></tr>'; } echo '</tbody></table></div>'; } else { echo '<div class="wbsj-acc-empty">هنوز دسته‌بندی‌ای ثبت نشده است.</div>'; }
        echo '</div>';
        $this->footer();
    }

    public function imports() {
        $this->require_cap( 'wbsj_acc_import_export' );
        global $wpdb;
        $this->header( 'ورود و خروج اطلاعات کالا', 'انتقال گروهی کالاها و موجودی بین نرم‌افزارها و WBSJ ACC؛ قیمت‌های فایل بدون پسوند بر اساس واحد انتخابی تنظیمات خوانده می‌شوند.' );

        echo '<div class="wbsj-acc-import-grid">';
        if ( $this->user_can( 'wbsj_acc_manage_products' ) ) {
        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>درون‌ریزی فایل</h2><p>CSV، XLSX و فایل قدیمی XLS در صورت وجود مبدل روی سرور</p></div><span class="wbsj-acc-count">حداکثر ۱۵ مگابایت</span></div>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_import_upload">';
        wp_nonce_field( 'wbsj_acc_import_upload' );
        echo '<label class="wbsj-acc-upload-zone"><span class="dashicons dashicons-media-spreadsheet"></span><strong>فایل پشتیبان یا فهرست کالاها را انتخاب کنید</strong><small>فرمت‌های مجاز: CSV، XLS، XLSX</small><input type="file" name="inventory_file" accept=".csv,.xls,.xlsx" required></label>';
        echo '<p class="description">پس از بارگذاری، ابتدا پیش‌نمایش، تطبیق ستون‌ها و خطاهای احتمالی نمایش داده می‌شود. هیچ اطلاعاتی قبل از تأیید نهایی وارد نمی‌شود.</p><button class="button button-primary button-large">بارگذاری و بررسی فایل</button></form>';
        echo '<div class="wbsj-acc-template-links"><a href="' . esc_url( WBSJ_ACC_URL . 'templates/product-import-template.xlsx' ) . '" download>دانلود قالب Excel استاندارد</a><span>·</span><a href="' . esc_url( WBSJ_ACC_URL . 'templates/product-import-template.csv' ) . '" download>دانلود قالب CSV</a></div></div>';
        }

        $warehouses = $wpdb->get_results( "SELECT * FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY id ASC" );
        if ( $this->user_can( 'wbsj_acc_export_data' ) && $this->user_can( 'wbsj_acc_view_purchase_price' ) ) {
        echo '<div class="wbsj-acc-panel"><h2>خروجی اطلاعات کالاها</h2><p>خروجی CSV با کدگذاری UTF-8 و سازگار با Excel تولید می‌شود. موجودی مربوط به انبار انتخاب‌شده خواهد بود.</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_export_products">';
        wp_nonce_field( 'wbsj_acc_export_products' );
        echo '<label class="wbsj-acc-field"><span>انبار برای خروجی موجودی</span><select name="warehouse_id" required>';
        foreach ( $warehouses as $warehouse ) {
            echo '<option value="' . absint( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>';
        }
        echo '</select></label><button class="button">دریافت خروجی Excel-compatible CSV</button></form></div>';
        }
        echo '</div>';

        $token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';
        if ( $token ) {
            $preview = WBSJ_ACC_Importer::get_preview( $token );
            if ( $preview ) {
                $this->render_import_preview( $preview, $token, $warehouses );
            } else {
                echo '<div class="notice notice-error"><p>پیش‌نمایش منقضی شده یا متعلق به کاربر دیگری است. فایل را دوباره بارگذاری کنید.</p></div>';
            }
        }

        $batch_id = isset( $_GET['batch'] ) ? absint( $_GET['batch'] ) : 0;
        if ( $batch_id ) {
            $batch = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'import_batches' ) . ' WHERE id = %d', $batch_id ) );
            if ( $batch ) {
                $details = json_decode( (string) $batch->details, true );
                echo '<div class="wbsj-acc-panel"><h2>جزئیات عملیات #' . absint( $batch->id ) . '</h2>';
                if ( ! empty( $details['errors'] ) ) {
                    echo '<h3>ردیف‌های دارای خطا</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>ردیف فایل</th><th>شرح خطا</th></tr></thead><tbody>';
                    foreach ( $details['errors'] as $error ) {
                        echo '<tr><td>' . absint( $error['row'] ?? 0 ) . '</td><td>' . esc_html( $error['message'] ?? '' ) . '</td></tr>';
                    }
                    echo '</tbody></table></div>';
                } else {
                    echo '<div class="wbsj-acc-empty">برای این عملیات خطای ردیفی ثبت نشده است.</div>';
                }
                if ( ! empty( $details['warnings'] ) ) {
                    echo '<h3>هشدارها</h3><ul class="wbsj-acc-import-warnings">';
                    foreach ( array_slice( $details['warnings'], 0, 30 ) as $warning ) {
                        echo '<li>ردیف ' . absint( $warning['row'] ?? 0 ) . ': ' . esc_html( $warning['message'] ?? '' ) . '</li>';
                    }
                    echo '</ul>';
                }
                echo '</div>';
            }
        }

        $batches = WBSJ_ACC_Importer::get_batches( 15 );
        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>سوابق ورود اطلاعات</h2><p>تاریخچه فایل‌های واردشده و نتیجه هر عملیات</p></div></div>';
        if ( $batches ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>فایل</th><th>تاریخ</th><th>ایجاد</th><th>به‌روزرسانی</th><th>ردشده</th><th>خطا</th><th>گزارش</th></tr></thead><tbody>';
            foreach ( $batches as $batch ) {
                echo '<tr><td>' . esc_html( $batch->file_name ) . '</td><td>' . esc_html( $batch->created_at ) . '</td><td>' . number_format_i18n( $batch->created_rows ) . '</td><td>' . number_format_i18n( $batch->updated_rows ) . '</td><td>' . number_format_i18n( $batch->skipped_rows ) . '</td><td>' . number_format_i18n( $batch->error_rows ) . '</td><td><a href="' . esc_url( add_query_arg( array( 'page' => 'wbsj-acc-import', 'batch' => absint( $batch->id ) ), admin_url( 'admin.php' ) ) ) . '">مشاهده</a></td></tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="wbsj-acc-empty">هنوز عملیات ورود اطلاعاتی انجام نشده است.</div>';
        }
        echo '</div>';
        $this->footer();
    }

    private function render_import_preview( $preview, $token, $warehouses ) {
        $mapping = $preview['mapping'];
        $analysis = WBSJ_ACC_Importer::analyze_preview( $preview, $mapping );
        $headers = $preview['headers'];
        echo '<div class="wbsj-acc-panel wbsj-acc-import-preview"><div class="wbsj-acc-panel-head"><div><h2>پیش‌نمایش و تطبیق ستون‌ها</h2><p>' . esc_html( $preview['file_name'] ) . ' · ' . number_format_i18n( count( $preview['rows'] ) ) . ' ردیف اطلاعات</p></div><span class="wbsj-acc-status status-issued">فایل بررسی شد</span></div>';
        echo '<div class="wbsj-acc-grid wbsj-acc-kpis wbsj-acc-import-kpis">';
        $this->metric( 'ردیف قابل ورود', number_format_i18n( $analysis['valid'] ), 'پس از بررسی اولیه', 'blue' );
        $this->metric( 'ردیف دارای خطا', number_format_i18n( $analysis['invalid'] ), 'در زمان ثبت رد می‌شوند', 'rose' );
        $this->metric( 'کالای موجود در سیستم', number_format_i18n( $analysis['existing'] ), 'طبق کد کالا یا بارکد', 'orange' );
        echo '</div>';
        if ( ! empty( $analysis['errors'] ) ) {
            echo '<div class="notice notice-warning inline"><p><strong>نمونه خطاها:</strong></p><ul>';
            foreach ( $analysis['errors'] as $error ) {
                echo '<li>ردیف ' . absint( $error['row'] ) . ': ' . esc_html( $error['message'] ) . '</li>';
            }
            echo '</ul></div>';
        }
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_commit_import"><input type="hidden" name="token" value="' . esc_attr( $token ) . '">';
        wp_nonce_field( 'wbsj_acc_commit_import_' . $token );
        echo '<h3>تطبیق ستون‌های فایل</h3><p class="description">تطبیق خودکار بر اساس نام ستون انجام شده است. اگر لازم است، هر فیلد را به ستون صحیح متصل کنید.</p><div class="wbsj-acc-mapping-grid">';
        foreach ( WBSJ_ACC_Importer::fields() as $field => $label ) {
            $selected = isset( $mapping[ $field ] ) ? (int) $mapping[ $field ] : -1;
            echo '<label class="wbsj-acc-field"><span>' . esc_html( $label ) . '</span><select name="mapping[' . esc_attr( $field ) . ']">';
            echo '<option value="-1" ' . selected( $selected, -1, false ) . '>نادیده گرفتن</option>';
            foreach ( $headers as $index => $header ) {
                echo '<option value="' . absint( $index ) . '" ' . selected( $selected, $index, false ) . '>' . esc_html( $header ) . '</option>';
            }
            echo '</select></label>';
        }
        echo '</div><div class="wbsj-acc-import-options">';
        echo '<label class="wbsj-acc-field"><span>انبار مقصد</span><select name="warehouse_id" required>';
        foreach ( $warehouses as $warehouse ) {
            echo '<option value="' . absint( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>کالای تکراری در سیستم</span><select name="duplicate_policy"><option value="skip">رد کردن و حفظ اطلاعات فعلی</option><option value="update">به‌روزرسانی اطلاعات موجود</option></select></label>';
        echo '<label class="wbsj-acc-field"><span>رفتار با موجودی فایل</span><select name="stock_mode"><option value="set">تطبیق موجودی انبار با فایل (پیشنهادی)</option><option value="add">افزودن مقدار فایل به موجودی فعلی</option><option value="ignore">عدم تغییر موجودی</option></select></label>';
        echo '</div><div class="wbsj-acc-import-note"><strong>توجه:</strong> مقدار خالی در ستون موجودی باعث تغییر موجودی قبلی نمی‌شود؛ مقدار صریح صفر، موجودی انبار مقصد را صفر می‌کند. در حالت تطبیق، اختلاف موجودی با سند گردش ثبت می‌شود. برای کالاهای نامحدود، موجودی فیزیکی تغییر نمی‌کند.</div>';
        $can_view_purchase_price = $this->user_can( 'wbsj_acc_view_purchase_price' );
        echo '<h3>نمونه ردیف‌های فایل</h3><div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کد</th><th>نام کالا</th>' . ( $can_view_purchase_price ? '<th>قیمت خرید</th>' : '' ) . '<th>قیمت فروش</th><th>موجودی</th><th>نامحدود</th></tr></thead><tbody>';
        foreach ( array_slice( $preview['rows'], 0, 8 ) as $raw_row ) {
            $get = static function ( $field ) use ( $mapping, $raw_row ) {
                $index = isset( $mapping[ $field ] ) ? (int) $mapping[ $field ] : -1;
                return ( $index >= 0 && isset( $raw_row[ $index ] ) ) ? WBSJ_ACC_Importer::clean_cell( $raw_row[ $index ] ) : '';
            };
            echo '<tr><td>' . esc_html( $get( 'sku' ) ) . '</td><td>' . esc_html( $get( 'name' ) ) . '</td>' . ( $can_view_purchase_price ? '<td>' . esc_html( $get( 'purchase_price' ) ) . '</td>' : '' ) . '<td>' . esc_html( $get( 'sale_price' ) ) . '</td><td>' . esc_html( $get( 'opening_stock' ) ) . '</td><td>' . esc_html( $get( 'unlimited_stock' ) ) . '</td></tr>';
        }
        echo '</tbody></table></div><p class="wbsj-acc-form-actions"><button class="button button-primary button-large" ' . ( $analysis['valid'] < 1 ? 'disabled' : '' ) . '>تأیید و شروع درون‌ریزی</button><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-import' ) ) . '">لغو پیش‌نمایش</a></p></form></div>';
    }

    public function upload_import() {
        $this->require_cap( 'wbsj_acc_manage_products' );
        check_admin_referer( 'wbsj_acc_import_upload' );
        $result = WBSJ_ACC_Importer::create_preview( $_FILES['inventory_file'] ?? array() );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-import', $result->get_error_message(), 'error' );
        }
        wp_safe_redirect( add_query_arg( array( 'page' => 'wbsj-acc-import', 'token' => $result['token'] ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function commit_import() {
        $this->require_cap( 'wbsj_acc_manage_products' );
        $token = sanitize_text_field( $this->post_value( 'token' ) );
        check_admin_referer( 'wbsj_acc_commit_import_' . $token );
        $preview = WBSJ_ACC_Importer::get_preview( $token );
        if ( ! $preview ) {
            $this->redirect( 'wbsj-acc-import', 'پیش‌نمایش فایل منقضی شده است؛ فایل را دوباره بارگذاری کنید.', 'error' );
        }
        $posted_mapping = isset( $_POST['mapping'] ) ? wp_unslash( $_POST['mapping'] ) : array();
        $mapping = array();
        $used_columns = array();
        foreach ( WBSJ_ACC_Importer::fields() as $field => $label ) {
            $index = isset( $posted_mapping[ $field ] ) ? (int) $posted_mapping[ $field ] : -1;
            if ( $index >= count( $preview['headers'] ) ) { $index = -1; }
            if ( $index >= 0 && isset( $used_columns[ $index ] ) ) {
                $this->redirect( 'wbsj-acc-import', 'یک ستون فایل را به چند فیلد متصل کرده‌اید. تطبیق ستون‌ها را اصلاح کنید.', 'error' );
            }
            if ( $index >= 0 ) { $used_columns[ $index ] = true; }
            $mapping[ $field ] = $index;
        }
        if ( -1 === $mapping['name'] ) {
            $this->redirect( 'wbsj-acc-import', 'ستون نام کالا باید به فیلد شرح / نام کالا متصل شود.', 'error' );
        }
        $options = array(
            'warehouse_id' => absint( $this->post_value( 'warehouse_id', 0 ) ),
            'duplicate_policy' => sanitize_key( $this->post_value( 'duplicate_policy', 'skip' ) ),
            'stock_mode' => sanitize_key( $this->post_value( 'stock_mode', 'set' ) ),
        );
        $result = WBSJ_ACC_Importer::import( $preview, $mapping, $options );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-import', $result->get_error_message(), 'error' );
        }
        WBSJ_ACC_Importer::delete_preview( $token );
        $summary = $result['summary'];
        $message = sprintf( 'درون‌ریزی پایان یافت؛ ایجاد: %1$s، به‌روزرسانی: %2$s، ردشده: %3$s، خطا: %4$s.', number_format_i18n( $summary['created'] ), number_format_i18n( $summary['updated'] ), number_format_i18n( $summary['skipped'] ), number_format_i18n( $summary['error_count'] ) );
        wp_safe_redirect( add_query_arg( array( 'page' => 'wbsj-acc-import', 'batch' => absint( $result['batch_id'] ), 'wbsj_notice' => rawurlencode( $message ) ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function export_products() {
        $this->require_cap( 'wbsj_acc_export_data' );
        $this->require_cap( 'wbsj_acc_view_purchase_price' );
        check_admin_referer( 'wbsj_acc_export_products' );
        $result = WBSJ_ACC_Importer::export_csv( absint( $this->post_value( 'warehouse_id', 0 ) ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-import', $result->get_error_message(), 'error' );
        }
    }

    public function warehouses() {
        $this->require_cap( 'wbsj_acc_inventory' );
        global $wpdb;
        $rows = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' ORDER BY id DESC' );
        $this->header( 'مدیریت انبارها', 'تعریف محل‌های نگهداری و مدیریت موجودی مستقل' );
        echo '<div class="wbsj-acc-columns">';
        if ( $this->user_can( 'wbsj_acc_manage_stock_documents' ) ) {
            echo '<div class="wbsj-acc-panel"><h2>افزودن انبار</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_warehouse">';
            wp_nonce_field( 'wbsj_acc_save_warehouse' );
            $this->field( 'نام انبار', 'name', '', 'text', true );
            $this->field( 'کد انبار', 'code' );
            $this->field( 'موقعیت', 'location' );
            echo '<button class="button button-primary">ثبت انبار</button></form></div>';
        }
        echo '<div class="wbsj-acc-panel"><h2>فهرست انبارها</h2>';
        if ( $rows ) {
            echo '<table class="widefat striped wbsj-acc-table"><thead><tr><th>کد</th><th>نام انبار</th><th>موقعیت</th></tr></thead><tbody>';
            foreach ( $rows as $row ) { echo '<tr><td>' . esc_html( $row->code ) . '</td><td><strong>' . esc_html( $row->name ) . '</strong></td><td>' . esc_html( $row->location ) . '</td></tr>'; }
            echo '</tbody></table>';
        } else { echo '<div class="wbsj-acc-empty">انبار تعریف نشده است.</div>'; }
        echo '</div></div>';
        $this->footer();
    }

    public function stock_documents() {
        $this->require_cap( 'wbsj_acc_inventory' );
        global $wpdb;
        $warehouses = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name ASC" );
        $products = $wpdb->get_results( "SELECT id,name,sku,unit FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' AND track_stock=1 AND is_service=0 ORDER BY name ASC LIMIT 1500" );
        $documents = $wpdb->get_results( 'SELECT d.*,w.name AS warehouse_name,dw.name AS destination_name FROM ' . WBSJ_ACC_Database::table( 'stock_documents' ) . ' d LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=d.warehouse_id LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' dw ON dw.id=d.destination_warehouse_id ORDER BY d.id DESC LIMIT 100' );
        $this->header( 'اسناد انبار', 'ثبت رسید، حواله، انتقال، انبارگردانی و ضایعات با گردش قابل پیگیری' );
        if ( $this->user_can( 'wbsj_acc_manage_stock_documents' ) ) {
        echo '<div class="wbsj-acc-panel"><h2>ثبت سند جدید</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_create_stock_document">';
        wp_nonce_field( 'wbsj_acc_create_stock_document' );
        echo '<div class="wbsj-acc-form-grid">';
        echo '<label class="wbsj-acc-field"><span>نوع سند</span><select name="document_type" id="wbsj-stock-document-type"><option value="receipt">رسید ورود</option><option value="issue">حواله خروج</option><option value="transfer">انتقال بین انبارها</option><option value="count">انبارگردانی (موجودی شمارش‌شده)</option><option value="waste">ضایعات</option><option value="damaged">کالای معیوب</option></select></label>';
        echo '<label class="wbsj-acc-field"><span>انبار مبدأ / انبار عملیات</span><select name="warehouse_id" required><option value="">انتخاب انبار</option>';
        foreach ( $warehouses as $warehouse ) { echo '<option value="' . esc_attr( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>'; }
        echo '</select></label><label class="wbsj-acc-field" id="wbsj-stock-destination-wrap"><span>انبار مقصد (فقط انتقال)</span><select name="destination_warehouse_id"><option value="">انتخاب انبار مقصد</option>';
        foreach ( $warehouses as $warehouse ) { echo '<option value="' . esc_attr( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>'; }
        echo '</select></label>';
        $this->field( 'تاریخ سند', 'document_date', current_time( 'Y-m-d' ), 'date', true );
        echo '</div><div class="wbsj-acc-panel-subhead"><h3>اقلام سند</h3><span>برای انبارگردانی، مقدار شمارش‌شده را وارد کنید.</span></div><div class="wbsj-acc-stock-lines" data-wbsj-stock-lines>';
        for ( $i = 0; $i < 4; $i++ ) {
            echo '<div class="wbsj-acc-stock-line" data-stock-line><label class="wbsj-acc-field"><span>کالا</span><select name="items[' . $i . '][product_id]"><option value="">انتخاب کالا</option>';
            foreach ( $products as $product ) { echo '<option value="' . esc_attr( $product->id ) . '">' . esc_html( $product->name . ( $product->sku ? ' — ' . $product->sku : '' ) ) . '</option>'; }
            echo '</select></label><label class="wbsj-acc-field"><span>مقدار</span><input type="number" min="0" step="0.001" name="items[' . $i . '][quantity]" placeholder="0.000"></label>';
            if ( $this->user_can( 'wbsj_acc_view_purchase_price' ) ) {
                echo '<label class="wbsj-acc-field"><span>بهای واحد (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</span><input type="number" min="0" step="any" name="items[' . $i . '][unit_cost]" placeholder="اختیاری"></label>';
            } else {
                echo '<input type="hidden" name="items[' . $i . '][unit_cost]" value="0">';
            }
            echo '<button type="button" class="button wbsj-acc-remove-line" aria-label="حذف ردیف">×</button></div>';
        }
        echo '</div><button type="button" class="button" data-wbsj-add-stock-line>افزودن ردیف کالا</button>';
        $this->field( 'شرح و علت سند', 'note', '', 'textarea', true );
        echo '<p class="wbsj-acc-import-note"><strong>نکته عملیاتی:</strong> ثبت سند بلافاصله موجودی را تغییر می‌دهد و قابل حذف یا ویرایش مستقیم نیست. در صورت اشتباه، سند معکوس/اصلاحی جدید ثبت کنید. در انتقال، خروج و ورود دو انبار در یک تراکنش انجام می‌شود.</p><button class="button button-primary button-large">ثبت و قطعی‌سازی سند انبار</button></form></div>';
        }
        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><h2>آخرین اسناد انبار</h2><a href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-stock-ledger' ) ) . '">مشاهده کاردکس</a></div>';
        if ( $documents ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>شماره سند</th><th>نوع</th><th>انبار</th><th>مقصد</th><th>تاریخ</th><th>شرح</th><th>وضعیت</th></tr></thead><tbody>';
            $labels = array( 'receipt' => 'رسید ورود', 'issue' => 'حواله خروج', 'transfer' => 'انتقال', 'count' => 'انبارگردانی', 'waste' => 'ضایعات', 'damaged' => 'کالای معیوب', 'adjustment_in' => 'اصلاح افزایشی', 'adjustment_out' => 'اصلاح کاهشی' );
            foreach ( $documents as $doc ) {
                $doc_items = $wpdb->get_results( $wpdb->prepare( 'SELECT product_name,quantity,quantity_delta,unit_cost FROM ' . WBSJ_ACC_Database::table( 'stock_document_items' ) . ' WHERE document_id=%d ORDER BY id ASC', $doc->id ) );
                $item_summary = array();
                foreach ( $doc_items as $doc_item ) {
                    $item_summary[] = esc_html( $doc_item->product_name ) . ' — ' . esc_html( WBSJ_ACC_Inventory::format_quantity( $doc_item->quantity ) ) . ' (تغییر: ' . esc_html( WBSJ_ACC_Inventory::format_quantity( $doc_item->quantity_delta ) ) . ')';
                }
                echo '<tr><td><strong>' . esc_html( $doc->document_no ) . '</strong></td><td>' . esc_html( $labels[ $doc->document_type ] ?? $doc->document_type ) . '</td><td>' . esc_html( $doc->warehouse_name ) . '</td><td>' . esc_html( $doc->destination_name ?: '—' ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $doc->document_date ) ) . '</td><td>' . esc_html( $doc->note ) . '<details><summary>مشاهده اقلام (' . count( $doc_items ) . ')</summary><small>' . implode( '<br>', $item_summary ) . '</small></details></td><td><span class="wbsj-acc-status status-issued">قطعی</span></td></tr>';
            }
            echo '</tbody></table></div>';
        } else { echo '<div class="wbsj-acc-empty">هنوز سند انباری ثبت نشده است.</div>'; }
        echo '</div>';
        $this->footer();
    }

    public function reservations() {
        $this->require_cap( 'wbsj_acc_inventory' );
        global $wpdb;
        $products = $wpdb->get_results( "SELECT id,name,sku FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' AND track_stock=1 ORDER BY name ASC LIMIT 1500" );
        $warehouses = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name ASC" );
        $customers = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'customers' ) . " WHERE status='active' ORDER BY name ASC LIMIT 1000" );
        $rows = $wpdb->get_results( 'SELECT r.*,p.name AS product_name,w.name AS warehouse_name,c.name AS customer_name FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . ' r LEFT JOIN ' . WBSJ_ACC_Database::table( 'products' ) . ' p ON p.id=r.product_id LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=r.warehouse_id LEFT JOIN ' . WBSJ_ACC_Database::table( 'customers' ) . ' c ON c.id=r.party_id ORDER BY r.id DESC LIMIT 200' );
        $this->header( 'رزرو موجودی', 'مدیریت کالاهای رزروشده و محاسبه موجودی قابل فروش' );
        echo '<div class="wbsj-acc-columns">';
        if ( $this->user_can( 'wbsj_acc_manage_stock_documents' ) ) {
        echo '<div class="wbsj-acc-panel"><h2>ثبت رزرو جدید</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_reserve_stock">';
        wp_nonce_field( 'wbsj_acc_reserve_stock' );
        echo '<label class="wbsj-acc-field"><span>کالا</span><select name="product_id" required><option value="">انتخاب کالا</option>';
        foreach ( $products as $product ) { echo '<option value="' . esc_attr( $product->id ) . '">' . esc_html( $product->name . ( $product->sku ? ' — ' . $product->sku : '' ) ) . '</option>'; }
        echo '</select></label>';
        if ( ! $edit_id ) {
            $this->field( 'یا نام مشتری / تأمین‌کننده را دستی وارد کنید', 'manual_party_name', '', 'text' );
            $this->field( 'تلفن طرف‌حساب (اختیاری)', 'manual_party_phone', '' );
            $this->field( 'نشانی طرف‌حساب (اختیاری)', 'manual_party_address', '' );
        }
        echo '<label class="wbsj-acc-field"><span>انبار</span><select name="warehouse_id" required><option value="">انتخاب انبار</option>';
        foreach ( $warehouses as $warehouse ) { echo '<option value="' . esc_attr( $warehouse->id ) . '">' . esc_html( $warehouse->name ) . '</option>'; }
        echo '</select></label><label class="wbsj-acc-field"><span>مشتری</span><select name="party_id"><option value="0">رزرو داخلی / بدون مشتری</option>';
        foreach ( $customers as $customer ) { echo '<option value="' . esc_attr( $customer->id ) . '">' . esc_html( $customer->name ) . '</option>'; }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>مقدار رزرو</span><input type="number" name="quantity" min="0.001" step="0.001" required></label>';
        $this->field( 'تاریخ انقضا (اختیاری)', 'expires_at', '', 'date' );
        $this->field( 'توضیحات', 'note', '', 'textarea' );
        echo '<button class="button button-primary">ثبت رزرو</button></form></div>';
        }
        echo '<div class="wbsj-acc-panel"><h2>نحوه محاسبه موجودی</h2><div class="wbsj-acc-import-note">موجودی فیزیکی منهای رزروهای فعال و منقضی‌نشده برابر موجودی قابل فروش است. هنگام فروش به همان مشتری، رزرو متعلق به او قابل مصرف خواهد بود. رزرو به‌تنهایی موجودی فیزیکی را تغییر نمی‌دهد.</div><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-stock-ledger' ) ) . '">مشاهده کاردکس انبار</a></p></div></div>';
        echo '<div class="wbsj-acc-panel"><h2>فهرست رزروها</h2>';
        if ( $rows ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کالا</th><th>انبار</th><th>مشتری</th><th>رزرو</th><th>تحویل‌شده</th><th>انقضا</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $rows as $row ) {
                $is_expired = 'active' === $row->status && $row->expires_at && $row->expires_at < current_time( 'Y-m-d' );
                $status = $is_expired ? 'منقضی‌شده' : ( 'active' === $row->status ? 'فعال' : ( 'fulfilled' === $row->status ? 'تکمیل‌شده' : 'آزادشده' ) );
                echo '<tr><td>' . esc_html( $row->product_name ) . '</td><td>' . esc_html( $row->warehouse_name ) . '</td><td>' . esc_html( $row->customer_name ?: 'داخلی' ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( (int) $row->quantity_milli / 1000 ) ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( (int) $row->fulfilled_milli / 1000 ) ) . '</td><td>' . esc_html( $row->expires_at ? WBSJ_ACC_Reports::format_date( $row->expires_at ) : 'بدون انقضا' ) . '</td><td>' . esc_html( $status ) . '</td><td>';
                if ( 'active' === $row->status && $this->user_can( 'wbsj_acc_manage_stock_documents' ) ) {
                    echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'رزرو آزاد شود؟\')"><input type="hidden" name="action" value="wbsj_acc_release_reservation"><input type="hidden" name="reservation_id" value="' . esc_attr( $row->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_release_reservation_' . $row->id );
                    echo '<button class="button button-small">آزادسازی</button></form>';
                } else { echo '—'; }
                echo '</td></tr>';
            }
            echo '</tbody></table></div>';
        } else { echo '<div class="wbsj-acc-empty">رزروی ثبت نشده است.</div>'; }
        echo '</div>';
        $this->footer();
    }

    public function stock_ledger() {
        $this->require_cap( 'wbsj_acc_inventory' );
        $can_view_stock_cost = $this->user_can( 'wbsj_acc_view_purchase_price' );
        global $wpdb;
        $warehouse_id = isset( $_GET['warehouse_id'] ) ? absint( $_GET['warehouse_id'] ) : 0;
        $product_id = isset( $_GET['product_id'] ) ? absint( $_GET['product_id'] ) : 0;
        $where = ' WHERE 1=1';
        $params = array();
        if ( $warehouse_id ) { $where .= ' AND m.warehouse_id=%d'; $params[] = $warehouse_id; }
        if ( $product_id ) { $where .= ' AND m.product_id=%d'; $params[] = $product_id; }
        $sql = 'SELECT m.*,p.name AS product_name,p.sku,p.unit,w.name AS warehouse_name FROM ' . WBSJ_ACC_Database::table( 'stock_movements' ) . ' m LEFT JOIN ' . WBSJ_ACC_Database::table( 'products' ) . ' p ON p.id=m.product_id LEFT JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=m.warehouse_id' . $where . ' ORDER BY m.id DESC LIMIT 300';
        $rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
        $warehouses = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE status='active' ORDER BY name ASC" );
        $products = $wpdb->get_results( "SELECT id,name FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE status='active' ORDER BY name ASC LIMIT 1500" );
        $this->header( 'کاردکس انبار', 'دفتر گردش غیرقابل‌حذف کالاها در تمام انبارها' );
        echo '<div class="wbsj-acc-panel"><form method="get" class="wbsj-acc-filter"><input type="hidden" name="page" value="wbsj-acc-stock-ledger"><label>انبار<select name="warehouse_id"><option value="0">همه انبارها</option>';
        foreach ( $warehouses as $warehouse ) { echo '<option value="' . esc_attr( $warehouse->id ) . '" ' . selected( $warehouse_id, $warehouse->id, false ) . '>' . esc_html( $warehouse->name ) . '</option>'; }
        echo '</select></label><label>کالا<select name="product_id"><option value="0">همه کالاها</option>';
        foreach ( $products as $product ) { echo '<option value="' . esc_attr( $product->id ) . '" ' . selected( $product_id, $product->id, false ) . '>' . esc_html( $product->name ) . '</option>'; }
        echo '</select></label><button class="button button-primary">اعمال فیلتر</button></form></div>';
        $summary_where = ' WHERE 1=1';
        $summary_params = array( current_time( 'Y-m-d' ) );
        if ( $warehouse_id ) { $summary_where .= ' AND s.warehouse_id=%d'; $summary_params[] = $warehouse_id; }
        if ( $product_id ) { $summary_where .= ' AND s.product_id=%d'; $summary_params[] = $product_id; }
        $summary_sql = 'SELECT s.warehouse_id,s.product_id,s.quantity,s.average_cost,p.name AS product_name,p.sku,p.unit,w.name AS warehouse_name,COALESCE(r.reserved_milli,0) AS reserved_milli FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' s INNER JOIN ' . WBSJ_ACC_Database::table( 'products' ) . ' p ON p.id=s.product_id INNER JOIN ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' w ON w.id=s.warehouse_id LEFT JOIN (SELECT warehouse_id,product_id,SUM(quantity_milli-fulfilled_milli) AS reserved_milli FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE status='active' AND (expires_at IS NULL OR expires_at >= %s) GROUP BY warehouse_id,product_id" . ') r ON r.warehouse_id=s.warehouse_id AND r.product_id=s.product_id' . $summary_where . ' ORDER BY w.name,p.name LIMIT 500';
        $summary_rows = $wpdb->get_results( $wpdb->prepare( $summary_sql, $summary_params ) );
        echo '<div class="wbsj-acc-panel"><h2>وضعیت فعلی موجودی</h2>';
        if ( $summary_rows ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کالا</th><th>انبار</th><th>موجودی فیزیکی</th><th>رزروشده</th><th>قابل فروش</th>' . ( $can_view_stock_cost ? '<th>میانگین بهای خرید</th>' : '' ) . '</tr></thead><tbody>';
            foreach ( $summary_rows as $summary ) {
                $physical = (int) round( (float) $summary->quantity * 1000 );
                $available = max( 0, $physical - (int) $summary->reserved_milli );
                echo '<tr><td><strong>' . esc_html( $summary->product_name ) . '</strong><small class="wbsj-acc-subline">' . esc_html( $summary->sku ) . '</small></td><td>' . esc_html( $summary->warehouse_name ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( $physical / 1000 ) . ' ' . $summary->unit ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( (int) $summary->reserved_milli / 1000 ) ) . '</td><td><strong>' . esc_html( WBSJ_ACC_Inventory::format_quantity( $available / 1000 ) . ' ' . $summary->unit ) . '</strong></td>' . ( $can_view_stock_cost ? '<td>' . esc_html( $this->money( $summary->average_cost ) ) . '</td>' : '' ) . '</tr>';
            }
            echo '</tbody></table></div>';
        } else { echo '<div class="wbsj-acc-empty">موجودی ثبت‌شده‌ای برای فیلتر انتخاب‌شده وجود ندارد.</div>'; }
        echo '</div><div class="wbsj-acc-panel"><h2>گردش‌های اخیر</h2>';
        if ( $rows ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>تاریخ و ساعت</th><th>کالا</th><th>انبار</th><th>نوع گردش</th><th>مقدار</th>' . ( $can_view_stock_cost ? '<th>بهای واحد</th>' : '' ) . '<th>مرجع</th><th>شرح</th></tr></thead><tbody>';
            $movement_labels = array( 'receipt_in' => 'ورود دستی', 'issue' => 'خروج دستی', 'transfer_out' => 'خروج انتقال', 'transfer_in' => 'ورود انتقال', 'issue_out' => 'حواله خروج', 'count_in' => 'اضافه انبارگردانی', 'count_out' => 'کسر انبارگردانی', 'waste_out' => 'ضایعات', 'damaged_out' => 'کالای معیوب', 'sale_out' => 'فروش', 'purchase_in' => 'خرید', 'adjustment_in' => 'اصلاح افزایشی', 'adjustment_out' => 'اصلاح کاهشی', 'import_in' => 'ورود از فایل', 'import_out' => 'اصلاح از فایل' );
            foreach ( $rows as $row ) {
                $movement_label = $movement_labels[ $row->movement_type ] ?? $row->movement_type;
                echo '<tr><td>' . esc_html( $row->created_at ) . '</td><td><strong>' . esc_html( $row->product_name ) . '</strong><small class="wbsj-acc-subline">' . esc_html( $row->sku ) . '</small></td><td>' . esc_html( $row->warehouse_name ) . '</td><td>' . esc_html( $movement_label ) . '</td><td>' . esc_html( WBSJ_ACC_Inventory::format_quantity( $row->quantity ) . ' ' . $row->unit ) . '</td>' . ( $can_view_stock_cost ? '<td>' . esc_html( $this->money( $row->unit_cost ) ) . '</td>' : '' ) . '<td>' . esc_html( $row->reference_type . ' #' . $row->reference_id ) . '</td><td>' . esc_html( $row->note ) . '</td></tr>';
            }
            echo '</tbody></table></div>';
        } else { echo '<div class="wbsj-acc-empty">گردشی برای فیلتر انتخاب‌شده وجود ندارد.</div>'; }
        echo '</div>';
        $this->footer();
    }

    public function create_stock_document() {
        $this->require_cap( 'wbsj_acc_manage_stock_documents' );
        check_admin_referer( 'wbsj_acc_create_stock_document' );
        $data = WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) );
        $items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
        if ( ! $this->user_can( 'wbsj_acc_view_purchase_price' ) ) {
            foreach ( $items as &$item ) {
                if ( is_array( $item ) ) {
                    $item['unit_cost'] = 0;
                }
            }
            unset( $item );
        }
        $result = WBSJ_ACC_Inventory::create_document( $data, $items );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-stock-documents', $result->get_error_message(), 'error' ); }
        global $wpdb;
        $doc_no = $wpdb->get_var( $wpdb->prepare( 'SELECT document_no FROM ' . WBSJ_ACC_Database::table( 'stock_documents' ) . ' WHERE id=%d', $result ) );
        $this->redirect( 'wbsj-acc-stock-documents', 'سند انبار ' . $doc_no . ' با موفقیت قطعی شد.' );
    }

    public function reserve_stock() {
        $this->require_cap( 'wbsj_acc_manage_stock_documents' );
        check_admin_referer( 'wbsj_acc_reserve_stock' );
        $data = wp_unslash( $_POST );
        $data['party_type'] = absint( $data['party_id'] ?? 0 ) ? 'customer' : 'internal';
        $result = WBSJ_ACC_Inventory::reserve( $data );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-reservations', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-reservations', 'رزرو موجودی ثبت شد.' );
    }

    public function release_reservation() {
        $this->require_cap( 'wbsj_acc_manage_stock_documents' );
        $id = absint( $_POST['reservation_id'] ?? 0 );
        check_admin_referer( 'wbsj_acc_release_reservation_' . $id );
        $result = WBSJ_ACC_Inventory::release_reservation( $id );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-reservations', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-reservations', 'رزرو آزاد شد.' );
    }

    public function invoices() {
        $page_slug = isset( $_GET['page'] ) && is_scalar( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
        $is_service_page = ( 'wbsj-acc-service-invoices' === $page_slug );
        $can_sales = $this->user_can( 'wbsj_acc_view_sales' );
        $can_purchases = $this->user_can( 'wbsj_acc_view_purchases' );
        if ( $is_service_page && ! $can_purchases ) {
            wp_die( esc_html__( 'شما اجازه مشاهده فاکتورهای خدمات را ندارید.', 'wbsj-acc' ), 403 );
        }
        if ( ! $can_sales && ! $can_purchases ) {
            wp_die( esc_html__( 'شما اجازه مشاهده فاکتورها را ندارید.', 'wbsj-acc' ), 403 );
        }
        global $wpdb;
        if ( ! empty( $_GET['view'] ) ) {
            $this->invoice_detail( absint( $_GET['view'] ) );
            return;
        }
        $invoice_table = WBSJ_ACC_Database::table( 'invoices' );
        $visible_types = array();
        if ( $is_service_page ) {
            $visible_types[] = 'service';
        } else {
            if ( $can_sales ) { $visible_types[] = 'sale'; }
            if ( $can_purchases ) { $visible_types[] = 'purchase'; }
        }
        $quoted_types = "'" . implode( "','", array_map( 'esc_sql', $visible_types ) ) . "'";
        $invoice_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $invoice_where = "type IN ($quoted_types)";
        if ( $invoice_search ) {
            $like = '%' . $wpdb->esc_like( $invoice_search ) . '%';
            $invoice_where .= $wpdb->prepare( " AND (invoice_no LIKE %s OR (type='sale' AND party_id IN (SELECT id FROM " . WBSJ_ACC_Database::table( 'customers' ) . " WHERE name LIKE %s)) OR (type IN ('purchase','service') AND party_id IN (SELECT id FROM " . WBSJ_ACC_Database::table( 'suppliers' ) . " WHERE name LIKE %s)))", $like, $like, $like );
        }
        $rows = $wpdb->get_results( "SELECT * FROM $invoice_table WHERE $invoice_where ORDER BY id DESC LIMIT 200" );
        $this->header( $is_service_page ? 'فاکتورهای خدمات' : 'مدیریت فاکتورها', $is_service_page ? 'ثبت و پیگیری دستمزد نصاب‌ها و صورت‌حساب خدمات؛ بدون گردش انبار' : 'فاکتورهای فروش و خرید، پیش‌نویس‌ها و اسناد قطعی' );
        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>' . ( $is_service_page ? 'فهرست فاکتورهای خدمات' : 'فهرست اسناد' ) . '</h2><p>پیش‌نویس‌ها تا زمان قطعی‌سازی اثر مالی و انباری ندارند.</p></div><div class="wbsj-acc-panel-links">';
        if ( $is_service_page ) {
            if ( $this->user_can( 'wbsj_acc_create_purchases' ) ) { echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=service' ) ) . '">فاکتور خدمات جدید</a>'; }
            echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-invoices' ) ) . '">فاکتورهای فروش و خرید</a>';
        } else {
            if ( $this->user_can( 'wbsj_acc_create_sales' ) ) { echo '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=sale' ) ) . '">فاکتور فروش</a>'; }
            if ( $this->user_can( 'wbsj_acc_create_purchases' ) ) { echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=purchase' ) ) . '">فاکتور خرید</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&type=service' ) ) . '">فاکتور خدمات</a>'; }
        }
        echo '</div></div>';
        $current_invoice_page = $is_service_page ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices';
        echo '<form method="get" class="wbsj-acc-inline-form"><input type="hidden" name="page" value="' . esc_attr( $current_invoice_page ) . '"><label class="wbsj-acc-field"><span>جستجوی شماره فاکتور یا نام طرف‌حساب</span><input type="search" name="s" value="' . esc_attr( $invoice_search ) . '" placeholder="شماره فاکتور یا نام طرف‌حساب"></label><button class="button">جستجو</button><a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . $current_invoice_page ) ) . '">پاک کردن</a></form>';
        $this->invoice_table( $rows );
        echo '</div>';
        $this->footer();
    }


    private function invoice_detail( $id ) {
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $id ) );
        if ( ! $invoice ) {
            $this->redirect( 'wbsj-acc-invoices', 'فاکتور پیدا نشد.', 'error' );
        }
        $is_supplier_document = in_array( $invoice->type, array( 'purchase', 'service' ), true );
        $this->require_cap( $is_supplier_document ? 'wbsj_acc_view_purchases' : 'wbsj_acc_view_sales' );
        $party_table = WBSJ_ACC_Database::table( $is_supplier_document ? 'suppliers' : 'customers' );
        $party = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $party_table WHERE id=%d", $invoice->party_id ) );
        $items = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d', $id ) );
        $this->header( 'فاکتور ' . $invoice->invoice_no, 'جزئیات سند و وضعیت عملیات مالی و انبار' );
        $status_text = ( 'issued' === $invoice->status ) ? 'قطعی' : ( 'void' === $invoice->status ? 'باطل' : 'پیش‌نویس' );
        echo '<div class="wbsj-acc-panel">';
        if ( in_array( $invoice->type, array( 'sale', 'service' ), true ) ) {
            $print_expires = time() + DAY_IN_SECONDS;
            $print_user_id = get_current_user_id();
            $print_sig = hash_hmac( 'sha256', absint( $invoice->id ) . '|' . $print_expires . '|' . absint( $print_user_id ), wp_salt( 'auth' ) );
            $print_url = add_query_arg( array( 'action' => 'wbsj_acc_telegram_invoice_print', 'invoice_id' => absint( $invoice->id ), 'user_id' => absint( $print_user_id ), 'expires' => $print_expires, 'sig' => $print_sig ), admin_url( 'admin-post.php' ) );
            $download_url = add_query_arg( 'download', '1', $print_url );
            echo '<p><a class="button" target="_blank" rel="noopener" href="' . esc_url( $print_url ) . '">پیش‌نمایش و چاپ فاکتور</a> <a class="button button-primary" target="_blank" rel="noopener" href="' . esc_url( $download_url ) . '">دانلود فاکتور PDF</a>';
            if ( 'sale' === $invoice->type && 'issued' === $invoice->status && $this->user_can( 'wbsj_acc_view_sales' ) ) {
                echo ' <form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline"><input type="hidden" name="action" value="wbsj_acc_send_invoice_telegram"><input type="hidden" name="invoice_id" value="' . absint( $invoice->id ) . '">';
                ob_start(); wp_nonce_field( 'wbsj_acc_send_invoice_telegram_' . absint( $invoice->id ) ); echo ob_get_clean();
                echo '<button class="button">ارسال لینک فاکتور در تلگرام</button></form>';
                if ( class_exists( 'WBSJ_ACC_SMS' ) ) {
                    echo ' ' . WBSJ_ACC_SMS::invoice_send_button( absint( $invoice->id ) );
                }
            }
            echo '</p>';
        }
        $invoice_type_label = ( 'sale' === $invoice->type ) ? 'فروش' : ( 'service' === $invoice->type ? 'خدمات' : 'خرید' );
        echo '<div class="wbsj-acc-detail-grid"><div><span>نوع سند</span><strong>' . esc_html( $invoice_type_label ) . '</strong></div><div><span>' . ( $is_supplier_document ? 'نصاب / تأمین‌کننده' : 'مشتری' ) . '</span><strong>' . esc_html( $party ? $party->name : '—' ) . '</strong></div><div><span>تاریخ</span><strong>' . esc_html( WBSJ_ACC_Reports::format_date( $invoice->invoice_date ) ) . '</strong></div><div><span>وضعیت</span><strong>' . esc_html( $status_text ) . '</strong></div></div>';
        echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>کالا</th><th>واحد</th><th>تعداد</th><th>مقدار پایه</th><th>قیمت واحد (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>تخفیف ردیف (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>جمع</th></tr></thead><tbody>';
        foreach ( $items as $item ) {
            $base_quantity = isset( $item->base_quantity ) && (float) $item->base_quantity > 0 ? $item->base_quantity : $item->quantity;
            echo '<tr><td>' . esc_html( $item->product_name ) . '</td><td>' . esc_html( $item->unit_name ? $item->unit_name : 'واحد پایه' ) . '</td><td>' . esc_html( number_format_i18n( (float) $item->quantity, 3 ) ) . '</td><td>' . esc_html( number_format_i18n( (float) $base_quantity, 3 ) ) . '</td><td>' . esc_html( $this->money( $item->unit_price ) ) . '</td><td>' . esc_html( $this->money( $item->discount ) ) . '</td><td>' . esc_html( $this->money( $item->line_total ) ) . '</td></tr>';
            if ( ! empty( $item->serial_numbers ) ) {
                echo '<tr><td colspan="7"><small>' . ( 'service' === $invoice->type ? 'توضیحات ردیف: ' : 'شماره سریال: ' ) . esc_html( $item->serial_numbers ) . '</small></td></tr>';
            }
        }
        echo '</tbody></table></div><div class="wbsj-acc-total-box"><div><span>جمع کالاها</span><strong>' . esc_html( $this->money( $invoice->subtotal ) ) . '</strong></div><div><span>تخفیف کل</span><strong>' . esc_html( $this->money( $invoice->discount ) ) . '</strong></div><div><span>مالیات</span><strong>' . esc_html( $this->money( $invoice->tax ) ) . '</strong></div><div><span>هزینه حمل</span><strong>' . esc_html( $this->money( $invoice->shipping ) ) . '</strong></div><div class="grand"><span>مبلغ نهایی</span><strong>' . esc_html( $this->money( $invoice->total ) ) . '</strong></div><div><span>پرداخت‌شده</span><strong>' . esc_html( $this->money( $invoice->paid ) ) . '</strong></div><div><span>مانده</span><strong>' . esc_html( $this->money( $invoice->due ) ) . '</strong></div></div>';
        if ( $invoice->notes ) { echo '<p class="wbsj-acc-notes">' . esc_html( $invoice->notes ) . '</p>'; }
        if ( 'draft' === $invoice->status ) {
            $can_issue = $this->user_can( $is_supplier_document ? 'wbsj_acc_issue_purchases' : 'wbsj_acc_issue_sales' );
            $can_edit = $this->user_can( $is_supplier_document ? 'wbsj_acc_edit_purchases' : 'wbsj_acc_edit_sales' );
            $manual_sale_items = array();
            if ( 'sale' === $invoice->type ) {
                foreach ( $items as $draft_item ) {
                    if ( absint( $draft_item->product_id ) < 1 ) {
                        $manual_sale_items[] = $draft_item;
                    }
                }
            }
            if ( $can_issue ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wbsj-acc-actions" data-wbsj-issue-form' . ( $manual_sale_items ? ' data-wbsj-manual-items="1"' : '' ) . '><input type="hidden" name="action" value="wbsj_acc_issue_invoice"><input type="hidden" name="invoice_id" value="' . absint( $invoice->id ) . '">';
                wp_nonce_field( 'wbsj_acc_issue_invoice_' . $invoice->id );
                if ( $manual_sale_items ) {
                    echo '<button type="submit" class="button button-primary">قطعی‌سازی فاکتور</button>';
                    echo '<div class="wbsj-acc-modal" data-wbsj-manual-modal hidden><div class="wbsj-acc-modal-backdrop" data-wbsj-modal-close></div><section class="wbsj-acc-modal-card" role="dialog" aria-modal="true" aria-labelledby="wbsj-manual-modal-title"><div class="wbsj-acc-modal-icon">?</div><h2 id="wbsj-manual-modal-title">چند قلم در فهرست کالاها ثبت نشده است</h2><p class="description">برای هر قلم مشخص کن به فهرست کالاها اضافه شود یا فقط در همین فاکتور باقی بماند. افزودن، کالا را بدون موجودی اولیه ثبت می‌کند.</p><div class="wbsj-acc-modal-items">';
                    foreach ( $manual_sale_items as $manual_sale_item ) {
                        echo '<article class="wbsj-acc-modal-item"><div><strong>' . esc_html( $manual_sale_item->product_name ) . '</strong><small>' . esc_html( number_format_i18n( (float) $manual_sale_item->quantity, 3 ) . ' ' . ( $manual_sale_item->unit_name ? $manual_sale_item->unit_name : 'واحد' ) ) . '</small></div><div class="wbsj-acc-modal-choices"><label><input type="radio" name="manual_item_decisions[' . absint( $manual_sale_item->id ) . ']" value="add"> افزودن به فهرست کالاها</label><label><input type="radio" name="manual_item_decisions[' . absint( $manual_sale_item->id ) . ']" value="keep"> فقط در همین فاکتور</label></div></article>';
                    }
                    echo '</div><p class="wbsj-acc-modal-error" data-wbsj-modal-error hidden>برای تمام ردیف‌ها یکی از گزینه‌ها را انتخاب کن.</p><div class="wbsj-acc-modal-actions"><button type="button" class="button" data-wbsj-modal-close>بازگشت</button><button type="button" class="button button-primary" data-wbsj-manual-confirm>تأیید و قطعی‌سازی</button></div></section></div>';
                } else {
                    echo '<button type="submit" class="button button-primary" data-wbsj-confirm>قطعی‌سازی فاکتور</button>';
                }
                echo '</form>';
            }
            if ( $can_edit ) {
                echo '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=wbsj-acc-new-invoice&edit=' . absint( $invoice->id ) ) ) . '">ویرایش پیش‌نویس</a>';
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline" onsubmit="return confirm(\'پیش‌نویس فاکتور حذف شود؟\')"><input type="hidden" name="action" value="wbsj_acc_delete_draft_invoice"><input type="hidden" name="invoice_id" value="' . absint( $invoice->id ) . '">';
                ob_start(); wp_nonce_field( 'wbsj_acc_delete_draft_invoice_' . absint( $invoice->id ) ); echo ob_get_clean();
                echo '<button class="button button-link-delete">حذف پیش‌نویس</button></form>';
            }
        }
        echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=' . ( 'service' === $invoice->type ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices' ) ) ) . '">بازگشت به فهرست فاکتورها</a></p></div>';
        $this->footer();
    }

    public function invoice_form() {
        global $wpdb;
        $edit_id = empty( $_GET['edit'] ) ? 0 : absint( $_GET['edit'] );
        $requested_type = isset( $_GET['type'] ) && in_array( sanitize_key( wp_unslash( $_GET['type'] ) ), array( 'sale', 'purchase', 'service' ), true ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : 'sale';
        if ( ! isset( $_GET['type'] ) && ! $this->user_can( 'wbsj_acc_create_sales' ) && $this->user_can( 'wbsj_acc_create_purchases' ) ) {
            $requested_type = 'purchase';
        }
        if ( $edit_id ) {
            $type_lookup = $wpdb->get_var( $wpdb->prepare( 'SELECT type FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $edit_id ) );
            if ( in_array( $type_lookup, array( 'purchase', 'service' ), true ) ) { $requested_type = $type_lookup; }
        }
        $required_invoice_cap = $edit_id
            ? ( in_array( $requested_type, array( 'purchase', 'service' ), true ) ? 'wbsj_acc_edit_purchases' : 'wbsj_acc_edit_sales' )
            : ( in_array( $requested_type, array( 'purchase', 'service' ), true ) ? 'wbsj_acc_create_purchases' : 'wbsj_acc_create_sales' );
        $this->require_cap( $required_invoice_cap );
        $invoice = null;
        $existing_items = array();
        if ( $edit_id ) {
            $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d AND status="draft"', $edit_id ) );
            if ( ! $invoice ) { $this->redirect( 'wbsj-acc-invoices', 'فاکتور پیش‌نویس برای ویرایش پیدا نشد.', 'error' ); }
            $existing_items = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoice_items' ) . ' WHERE invoice_id=%d', $edit_id ) );
        }
        $type = $invoice ? $invoice->type : $requested_type;
        $is_supplier_document = in_array( $type, array( 'purchase', 'service' ), true );
        $parties = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( $is_supplier_document ? 'suppliers' : 'customers' ) . ' WHERE status="active" ORDER BY name ASC' );
        $product_where = ( 'service' === $type ) ? "status='active' AND is_service=1" : "status='active'";
        $products = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'products' ) . " WHERE $product_where ORDER BY name ASC" );
        $unit_map = array();
        $barcode_map = array();
        foreach ( $products as $catalog_product ) {
            $unit_map[ (int) $catalog_product->id ] = array(
                array( 'id' => 0, 'name' => (string) $catalog_product->unit, 'factor' => '1.000000' ),
            );
            $product_units = $wpdb->get_results( $wpdb->prepare(
                'SELECT id,unit_name,factor_to_base,is_sale,is_purchase FROM ' . WBSJ_ACC_Database::table( 'product_units' ) . ' WHERE product_id=%d AND status=%s ORDER BY unit_name',
                $catalog_product->id,
                'active'
            ) );
            foreach ( $product_units as $product_unit ) {
                if ( ( 'sale' === $type && ! $product_unit->is_sale ) || ( in_array( $type, array( 'purchase', 'service' ), true ) && ! $product_unit->is_purchase ) ) {
                    continue;
                }
                $unit_map[ (int) $catalog_product->id ][] = array(
                    'id' => (int) $product_unit->id,
                    'name' => (string) $product_unit->unit_name,
                    'factor' => (string) $product_unit->factor_to_base,
                );
            }
            $barcode_map[ (int) $catalog_product->id ] = array_values( array_unique( array_filter( array_merge(
                array( (string) $catalog_product->barcode ),
                array_map( static function ( $row ) { return (string) $row->barcode; }, $wpdb->get_results( $wpdb->prepare(
                    'SELECT barcode FROM ' . WBSJ_ACC_Database::table( 'product_barcodes' ) . ' WHERE product_id=%d',
                    $catalog_product->id
                ) ) )
            ) ) ) );
        }
        $warehouses = ( 'service' === $type ) ? array() : $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' WHERE status="active" ORDER BY name ASC' );
        $this->header( $edit_id ? 'ویرایش پیش‌نویس' : ( 'service' === $type ? 'ایجاد فاکتور خدمات' : 'ایجاد فاکتور' ), 'ثبت پیش‌نویس و سپس قطعی‌سازی کنترل‌شده' );
        if ( ( empty( $parties ) && 'service' !== $type ) || ( 'service' !== $type && empty( $warehouses ) ) ) {
            echo '<div class="notice notice-warning"><p>برای ثبت این فاکتور، ابتدا حداقل یک ' . ( 'sale' === $type ? 'مشتری' : 'تأمین‌کننده' ) . ' و یک انبار تعریف کنید.</p></div>';
        } elseif ( empty( $parties ) && 'service' === $type ) {
            echo '<div class="notice notice-info"><p>نصاب در فهرست ثبت نشده است؟ نام او را در فیلد «نام نصاب جدید» وارد کنید.</p></div>';
        }
        echo '<div class="wbsj-acc-panel"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="wbsj-acc-invoice-form"><input type="hidden" name="action" value="wbsj_acc_save_invoice"><input type="hidden" name="invoice_id" value="' . absint( $edit_id ) . '">';
        wp_nonce_field( 'wbsj_acc_save_invoice' );
        echo '<div class="wbsj-acc-form-grid"><label class="wbsj-acc-field"><span>نوع فاکتور</span><select name="type" id="wbsj-invoice-type" ' . ( $edit_id ? 'disabled' : '' ) . '>';
        if ( $this->user_can( 'wbsj_acc_create_sales' ) || ( $edit_id && 'sale' === $type && $this->user_can( 'wbsj_acc_edit_sales' ) ) ) { echo '<option value="sale" ' . selected( $type, 'sale', false ) . '>فروش</option>'; }
        if ( $this->user_can( 'wbsj_acc_create_purchases' ) || ( $edit_id && 'purchase' === $type && $this->user_can( 'wbsj_acc_edit_purchases' ) ) ) { echo '<option value="purchase" ' . selected( $type, 'purchase', false ) . '>خرید</option>'; }
        if ( $this->user_can( 'wbsj_acc_create_purchases' ) || ( $edit_id && 'service' === $type && $this->user_can( 'wbsj_acc_edit_purchases' ) ) ) { echo '<option value="service" ' . selected( $type, 'service', false ) . '>خدمات / دستمزد نصاب</option>'; }
        echo '</select></label>';
        if ( $edit_id ) { echo '<input type="hidden" name="type" value="' . esc_attr( $type ) . '">'; }
        $party_label = ( 'sale' === $type ) ? 'مشتری' : ( 'service' === $type ? 'نصاب / ارائه‌دهنده خدمات' : 'تأمین‌کننده' );
        echo '<label class="wbsj-acc-field"><span>' . esc_html( $party_label ) . '</span><select name="party_id" class="wbsj-live-search-select" data-search-placeholder="' . esc_attr( 'service' === $type ? 'جستجوی نام نصاب...' : ( 'sale' === $type ? 'جستجوی نام مشتری...' : 'جستجوی نام تأمین‌کننده...' ) ) . '"><option value="">انتخاب ' . esc_html( $party_label ) . '</option>';
        foreach ( $parties as $party ) { echo '<option value="' . absint( $party->id ) . '" data-search="' . esc_attr( trim( $party->name . ' ' . ( $party->phone ?? '' ) . ' ' . ( $party->national_id ?? '' ) ) ) . '" ' . selected( $invoice ? $invoice->party_id : 0, $party->id, false ) . '>' . esc_html( $party->name . ( ! empty( $party->phone ) ? ' — ' . $party->phone : '' ) ) . '</option>'; }
        echo '</select></label>';
        if ( 'service' === $type ) {
            $this->field( 'یا نام نصاب جدید', 'manual_party_name', '', 'text' );
            $this->field( 'شماره تماس نصاب (اختیاری)', 'manual_party_phone', '' );
            echo '<input type="hidden" name="warehouse_id" value="0">';
        } else {
            echo '<label class="wbsj-acc-field"><span>انبار</span><select name="warehouse_id" required><option value="">انتخاب انبار</option>';
            foreach ( $warehouses as $warehouse ) { echo '<option value="' . absint( $warehouse->id ) . '" ' . selected( $invoice ? $invoice->warehouse_id : 0, $warehouse->id, false ) . '>' . esc_html( $warehouse->name ) . '</option>'; }
            echo '</select></label>';
        }
        $active_projects = $wpdb->get_results( "SELECT id,project_no,title FROM " . WBSJ_ACC_Database::table( 'projects' ) . " WHERE status NOT IN ('cancelled','completed') ORDER BY id DESC" );
        echo '<label class="wbsj-acc-field"><span>پروژه مرتبط (اختیاری)</span><select name="project_id"><option value="0">بدون پروژه</option>';
        foreach ( $active_projects as $project_option ) {
            echo '<option value="' . absint( $project_option->id ) . '" ' . selected( $invoice ? (int) $invoice->project_id : 0, $project_option->id, false ) . '>' . esc_html( $project_option->project_no . ' — ' . $project_option->title ) . '</option>';
        }
        echo '</select></label>';
        $this->field( 'تاریخ فاکتور', 'invoice_date', $invoice ? $invoice->invoice_date : $this->date_value(), 'date', true );
        echo '</div>';
        if ( 'service' === $type ) {
            echo '<div class="wbsj-acc-service-hint"><strong>فاکتور خدمات و دستمزد</strong><span>این فاکتور به نام نصاب یا ارائه‌دهنده خدمات ثبت می‌شود و هیچ کالایی از موجودی انبار کم یا به آن اضافه نخواهد شد.</span></div>';
        } else {
            echo '<div class="wbsj-acc-barcode-scan"><label class="wbsj-acc-field"><span>اسکن بارکد کالا</span><input type="text" id="wbsj-barcode-scan" autocomplete="off" placeholder="بارکد را اسکن کنید و Enter بزنید"></label><p class="description">با اسکن بارکد، کالا به ردیف فاکتور اضافه می‌شود.</p></div>';
        }
        echo '<div class="wbsj-acc-panel-subhead"><h3>اقلام فاکتور</h3><span>' . ( 'service' === $type ? 'شرح خدمات و دستمزد نصاب را وارد کنید.' : 'قیمت‌ها بر اساس واحد انتخابی در تنظیمات نمایش داده می‌شوند؛ مقدار واحد انتخابی به واحد پایه تبدیل می‌شود.' ) . '</span></div><div class="wbsj-acc-table-wrap"><table class="widefat wbsj-acc-lines"><thead><tr><th>' . ( 'service' === $type ? 'شرح خدمت' : 'کالا' ) . '</th><th>واحد</th><th>تعداد</th><th>قیمت واحد (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>تخفیف ردیف (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>' . ( 'service' === $type ? 'توضیحات' : 'شماره سریال (هر خط یک عدد)' ) . '</th><th></th></tr></thead><tbody id="wbsj-invoice-lines">';
        $line_rows = $existing_items ? $existing_items : array( (object) array( 'product_id' => 0, 'quantity' => 1, 'unit_price' => 0, 'discount' => 0 ) );
        foreach ( $line_rows as $index => $line ) {
            echo '<tr><td><select name="items[' . absint( $index ) . '][product_id]" class="wbsj-product-select wbsj-live-search-select" data-search-placeholder="جستجوی کالا..." ><option value="">انتخاب کالا / خدمت</option>';
            foreach ( $products as $product ) {
                echo '<option value="' . absint( $product->id ) . '" data-search="' . esc_attr( trim( $product->name . ' ' . $product->sku . ' ' . $product->barcode ) ) . '" data-sale="' . esc_attr( WBSJ_ACC_Currency::input_value( $product->sale_price ) ) . '" data-purchase="' . esc_attr( WBSJ_ACC_Currency::input_value( $this->user_can( 'wbsj_acc_view_purchase_price' ) ? $product->purchase_price : 0 ) ) . '" data-units="' . esc_attr( wp_json_encode( $unit_map[ (int) $product->id ] ) ) . '" data-barcodes="' . esc_attr( wp_json_encode( $barcode_map[ (int) $product->id ] ) ) . '" ' . selected( $line->product_id, $product->id, false ) . '>' . esc_html( $product->name ) . '</option>';
            }
            echo '</select><input type="text" name="items[' . absint( $index ) . '][manual_name]" value="' . esc_attr( empty( $line->product_id ) ? ( $line->product_name ?? '' ) : '' ) . '" placeholder="یا شرح کالا/خدمت را دستی وارد کنید" class="wbsj-manual-item-name"></td><td><select name="items[' . absint( $index ) . '][unit_id]" class="wbsj-unit-select" data-selected-unit="' . absint( $line->unit_id ?? 0 ) . '"><option value="0">واحد پایه</option></select><input type="text" name="items[' . absint( $index ) . '][manual_unit]" value="' . esc_attr( empty( $line->product_id ) ? ( $line->unit_name ?? '' ) : '' ) . '" placeholder="واحد دلخواه" class="wbsj-manual-item-unit"></td><td><input type="number" min="0.001" step="0.001" name="items[' . absint( $index ) . '][quantity]" value="' . esc_attr( $line->quantity ) . '"></td><td><input type="number" min="0" step="1" name="items[' . absint( $index ) . '][unit_price]" step="any" value="' . esc_attr( WBSJ_ACC_Currency::input_value( $line->unit_price ) ) . '"></td><td><input type="number" min="0" step="1" name="items[' . absint( $index ) . '][discount]" step="any" value="' . esc_attr( WBSJ_ACC_Currency::input_value( $line->discount ) ) . '"></td><td><textarea name="items[' . absint( $index ) . '][serial_numbers]" rows="1" placeholder="' . ( 'service' === $type ? 'توضیح خدمت (اختیاری)' : 'شماره سریال (اختیاری)' ) . '">' . esc_textarea( $line->serial_numbers ?? '' ) . '</textarea></td><td><button type="button" class="button-link-delete wbsj-remove-line">حذف</button></td></tr>';
        }
        echo '</tbody></table></div><button type="button" class="button" id="wbsj-add-line">+ افزودن ردیف</button><div class="wbsj-acc-form-grid wbsj-acc-form-grid-small">';
        $this->field( 'تخفیف کل (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'discount', $invoice ? $invoice->discount : '0', 'number' );
        $this->field( 'مالیات (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'tax', $invoice ? $invoice->tax : '0', 'number' );
        $this->field( 'هزینه حمل (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'shipping', $invoice ? $invoice->shipping : '0', 'number' );
        echo '</div>';
        if ( 'sale' === $type ) {
            echo '<label class="wbsj-acc-check"><input type="checkbox" name="deduct_stock" value="1" ' . checked( $invoice ? $invoice->deduct_stock : 1, 1, false ) . '> هنگام قطعی‌سازی، کالا از موجودی انبار کسر شود</label>';
        }
        $this->field( 'توضیحات', 'notes', $invoice ? $invoice->notes : '', 'textarea' );
        echo '<div class="wbsj-acc-form-actions"><button class="button button-primary button-large">ذخیره پیش‌نویس</button><a class="button" href="' . esc_url( admin_url( 'admin.php?page=' . ( 'service' === $type ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices' ) ) ) . '">انصراف</a></div></form></div>';
        echo '<script type="text/template" id="wbsj-invoice-product-options"><option value="">انتخاب کالا</option>';
        foreach ( $products as $product ) { echo '<option value="' . absint( $product->id ) . '" data-search="' . esc_attr( trim( $product->name . ' ' . $product->sku . ' ' . $product->barcode ) ) . '" data-sale="' . esc_attr( WBSJ_ACC_Currency::input_value( $product->sale_price ) ) . '" data-purchase="' . esc_attr( WBSJ_ACC_Currency::input_value( $this->user_can( 'wbsj_acc_view_purchase_price' ) ? $product->purchase_price : 0 ) ) . '" data-units="' . esc_attr( wp_json_encode( $unit_map[ (int) $product->id ] ) ) . '" data-barcodes="' . esc_attr( wp_json_encode( $barcode_map[ (int) $product->id ] ) ) . '">' . esc_html( $product->name ) . '</option>'; }
        echo '</script>';
        $this->footer();
    }

    public function payments() {
        $can_create = $this->user_can( 'wbsj_acc_create_payment' );
        $can_view = $this->user_can( 'wbsj_acc_view_finance' );
        if ( ! $can_create && ! $can_view ) {
            wp_die( esc_html__( 'شما اجازه دسترسی به دریافت و پرداخت را ندارید.', 'wbsj-acc' ), 403 );
        }
        global $wpdb;
        $visible_types = array();
        if ( $this->user_can( 'wbsj_acc_view_customer_debt' ) ) { $visible_types[] = 'sale'; }
        if ( $this->user_can( 'wbsj_acc_view_purchases' ) ) { $visible_types[] = 'purchase'; $visible_types[] = 'service'; }
        $invoices = array();
        if ( $can_create && $visible_types ) {
            $quoted_types = "'" . implode( "','", array_map( 'esc_sql', $visible_types ) ) . "'";
            $invoices = $wpdb->get_results( "SELECT id,invoice_no,type,party_id,due FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE status='issued' AND due>0 AND type IN ($quoted_types) ORDER BY invoice_date DESC LIMIT 200" );
        }
        $rows = $can_view
            ? $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'payments' ) . ' ORDER BY id DESC LIMIT 100' )
            : array();
        $this->header( 'دریافت و پرداخت', 'ثبت تراکنش با تفکیک مجوز ثبت از مشاهده سوابق مالی' );
        if ( $can_create ) {
            echo '<div class="wbsj-acc-panel"><h2>ثبت دریافت / پرداخت فاکتور</h2>';
            if ( empty( $invoices ) ) {
                echo '<p class="wbsj-acc-empty">فاکتور دارای مانده‌ای که مجوز مشاهده آن را داشته باشی پیدا نشد.</p>';
            } else {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_add_payment">';
                wp_nonce_field( 'wbsj_acc_add_payment' );
                echo '<input type="hidden" name="request_token" value="' . esc_attr( wp_generate_uuid4() ) . '">';
                echo '<label class="wbsj-acc-field"><span>فاکتور دارای مانده</span><select name="invoice_id" required><option value="">انتخاب فاکتور</option>';
                foreach ( $invoices as $invoice ) {
                    $table = WBSJ_ACC_Database::table( in_array( $invoice->type, array( 'purchase', 'service' ), true ) ? 'suppliers' : 'customers' );
                    $party = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM $table WHERE id=%d", $invoice->party_id ) );
                    echo '<option value="' . absint( $invoice->id ) . '">' . esc_html( $invoice->invoice_no . ' — ' . $party . ' — مانده: ' . $this->money( $invoice->due ) ) . '</option>';
                }
                echo '</select></label>';
                if ( $can_view ) {
                    echo '<label class="wbsj-acc-field"><span>واریز/برداشت از صندوق یا بانک</span><select name="treasury_account_id"><option value="0">حساب پیش‌فرض سیستم (صندوق و بانک)</option>';
                    $this->finance_treasury_options();
                    echo '</select></label>';
                } else {
                    echo '<input type="hidden" name="treasury_account_id" value="0">';
                }
                $this->field( 'مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'amount', '', 'number', true );
                $this->field( 'تاریخ پرداخت', 'payment_date', $this->date_value(), 'date', true );
                echo '<label class="wbsj-acc-field"><span>روش پرداخت</span><select name="method"><option value="cash">نقدی</option><option value="card">کارت‌خوان</option><option value="bank">انتقال بانکی</option></select></label>';
                $this->field( 'نام حساب / بانک', 'account_title' );
                $this->field( 'شماره پیگیری', 'tracking_code' );
                $this->field( 'توضیحات', 'notes', '', 'textarea' );
                echo '<button class="button button-primary">ثبت تراکنش</button></form>';
            }
            echo '</div>';
        }
        if ( $can_view ) {
            echo '<div class="wbsj-acc-panel"><h2>آخرین تراکنش‌ها</h2>';
            if ( $rows ) {
                echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>تاریخ</th><th>جهت</th><th>روش</th><th>مبلغ</th><th>پیگیری</th></tr></thead><tbody>';
                foreach ( $rows as $row ) {
                    $method_labels = array( 'cash' => 'نقدی', 'card' => 'کارت‌خوان', 'bank' => 'انتقال بانکی', 'cheque' => 'چک' );
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $row->payment_date ) ) . '</td><td>' . ( 'in' === $row->direction ? 'دریافت' : 'پرداخت' ) . '</td><td>' . esc_html( $method_labels[ $row->method ] ?? $row->method ) . '</td><td>' . esc_html( $this->money( $row->amount ) ) . '</td><td>' . esc_html( $row->tracking_code ) . '</td></tr>';
                }
                echo '</tbody></table></div>';
            } else {
                echo '<div class="wbsj-acc-empty">تراکنشی ثبت نشده است.</div>';
            }
            echo '</div>';
        }
        $this->footer();
    }


    public function expenses() {
        $can_create = $this->user_can( 'wbsj_acc_create_expense' );
        $can_view = $this->user_can( 'wbsj_acc_view_finance' );
        if ( ! $can_create && ! $can_view ) {
            wp_die( esc_html__( 'شما اجازه دسترسی به هزینه‌ها را ندارید.', 'wbsj-acc' ), 403 );
        }
        global $wpdb;
        $rows = $can_view
            ? $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'expenses' ) . ' ORDER BY id DESC LIMIT 100' )
            : array();
        $this->header( 'مدیریت هزینه‌ها', 'ثبت هزینه با تفکیک مجوز ثبت از مشاهده سوابق' );
        if ( $can_create ) {
            echo '<div class="wbsj-acc-panel"><h2>ثبت هزینه جدید</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_add_expense">';
            wp_nonce_field( 'wbsj_acc_add_expense' );
            echo '<input type="hidden" name="request_token" value="' . esc_attr( wp_generate_uuid4() ) . '">';
            $this->field( 'عنوان هزینه', 'title', '', 'text', true );
            $this->field( 'دسته‌بندی', 'category' );
            $this->field( 'مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')', 'amount', '', 'number', true );
            $this->field( 'تاریخ', 'expense_date', $this->date_value(), 'date', true );
            echo '<label class="wbsj-acc-field"><span>روش پرداخت</span><select name="method"><option value="cash">نقدی</option><option value="card">کارت‌خوان</option><option value="bank">انتقال بانکی</option></select></label>';
            echo '<label class="wbsj-acc-field"><span>صندوق / بانک پرداخت‌کننده</span><select name="treasury_account_id"><option value="0">حساب پیش‌فرض سیستم</option>';
            if ( $can_view ) { $this->finance_treasury_options(); }
            echo '</select></label>';
            $this->field( 'توضیحات', 'notes', '', 'textarea' );
            echo '<button class="button button-primary">ثبت هزینه</button></form></div>';
        }
        if ( $can_view ) {
            echo '<div class="wbsj-acc-panel"><h2>آخرین هزینه‌ها</h2>';
            if ( $rows ) {
                echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>عنوان</th><th>دسته‌بندی</th><th>تاریخ</th><th>مبلغ</th></tr></thead><tbody>';
                foreach ( $rows as $row ) { echo '<tr><td><strong>' . esc_html( $row->title ) . '</strong></td><td>' . esc_html( $row->category ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $row->expense_date ) ) . '</td><td>' . esc_html( $this->money( $row->amount ) ) . '</td></tr>'; }
                echo '</tbody></table></div>';
            } else { echo '<div class="wbsj-acc-empty">هزینه‌ای ثبت نشده است.</div>'; }
            echo '</div>';
        }
        $this->footer();
    }


    public function reports() {
        $this->require_cap( 'wbsj_acc_reports' );
        $this->require_cap( 'wbsj_acc_view_profit' );
        $from_default = WBSJ_ACC_Reports::format_date( current_time( 'Y-m-01' ) );
        $to_default = WBSJ_ACC_Reports::format_date( current_time( 'Y-m-d' ) );
        $from_input = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : $from_default;
        $to_input = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : $to_default;
        $range = WBSJ_ACC_Reports::resolve_range( $from_input, $to_input );
        $this->header( 'گزارش‌های مدیریتی و مالی', 'تحلیل عملکرد، سود و زیان، ترازنامه، خزانه، کالاها و طرف‌حساب‌ها' );
        if ( is_wp_error( $range ) ) {
            echo '<div class="notice notice-error"><p>' . esc_html( $range->get_error_message() ) . '</p></div>';
            $range = WBSJ_ACC_Reports::resolve_range( $from_default, $to_default );
            $from_input = $from_default;
            $to_input = $to_default;
        }
        $from = $range['from'];
        $to = $range['to'];
        $type = isset( $_GET['report'] ) ? sanitize_key( wp_unslash( $_GET['report'] ) ) : 'overview';
        $types = WBSJ_ACC_Reports::report_types();
        if ( ! isset( $types[ $type ] ) ) {
            $type = 'overview';
        }
        $report = WBSJ_ACC_Reports::get_report( $type, $from, $to );
        $report['columns'] = array_map( static function ( $label ) { return str_replace( 'تومان', WBSJ_ACC_Currency::label(), $label ); }, $report['columns'] );
        if ( ! empty( $report['metrics'] ) ) {
            $dynamic_metrics = array();
            foreach ( $report['metrics'] as $label => $value ) {
                $dynamic_metrics[ str_replace( 'تومان', WBSJ_ACC_Currency::label(), $label ) ] = $value;
            }
            $report['metrics'] = $dynamic_metrics;
        }
        $export_url = wp_nonce_url(
            add_query_arg(
                array(
                    'action' => 'wbsj_acc_export_report',
                    'report' => $type,
                    'from' => $from_input,
                    'to' => $to_input,
                ),
                admin_url( 'admin-post.php' )
            ),
            'wbsj_acc_export_report'
        );
        $print_url = add_query_arg(
            array(
                'page' => 'wbsj-acc-reports',
                'report' => $type,
                'from' => $from_input,
                'to' => $to_input,
                'print' => '1',
            ),
            admin_url( 'admin.php' )
        );

        echo '<div class="wbsj-acc-panel wbsj-acc-report-filter"><form method="get" class="wbsj-acc-filter"><input type="hidden" name="page" value="wbsj-acc-reports">';
        echo '<label class="wbsj-acc-field"><span>نوع گزارش</span><select name="report">';
        foreach ( $types as $key => $label ) {
            echo '<option value="' . esc_attr( $key ) . '" ' . selected( $type, $key, false ) . '>' . esc_html( $label ) . '</option>';
        }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>از تاریخ (شمسی یا میلادی)</span><input type="text" name="from" value="' . esc_attr( $from_input ) . '" placeholder="۱۴۰۵/۰۹/۰۱" inputmode="numeric"></label>';
        echo '<label class="wbsj-acc-field"><span>تا تاریخ (شمسی یا میلادی)</span><input type="text" name="to" value="' . esc_attr( $to_input ) . '" placeholder="۱۴۰۵/۰۹/۳۰" inputmode="numeric"></label>';
        echo '<button class="button button-primary">نمایش گزارش</button></form>';
        echo '<div class="wbsj-acc-report-actions"><a class="button" href="' . esc_url( $export_url ) . '">خروجی Excel</a> <a class="button" target="_blank" rel="noopener" href="' . esc_url( $print_url ) . '">چاپ / ذخیره PDF</a></div>';
        echo '<p class="description">تاریخ‌ها را شمسی مانند ۱۴۰۵/۰۹/۱۲ یا میلادی مانند ۲۰۲۶-۱۲-۰۳ وارد کنید. تاریخ‌های پایگاه داده به میلادی ذخیره می‌شوند.</p></div>';

        echo '<div class="wbsj-acc-panel"><div class="wbsj-acc-panel-head"><div><h2>' . esc_html( $report['title'] ) . '</h2><p>بازه گزارش: ' . esc_html( WBSJ_ACC_Reports::format_date( $from ) ) . ' تا ' . esc_html( WBSJ_ACC_Reports::format_date( $to ) ) . '</p></div></div>';
        if ( ! empty( $report['metrics'] ) ) {
            echo '<div class="wbsj-acc-grid wbsj-acc-kpis">';
            $tone_index = 0;
            $tones = array( 'blue', 'violet', 'green', 'orange', 'slate', 'rose' );
            foreach ( $report['metrics'] as $label => $value ) {
                $is_money_metric = (bool) preg_match( '/ریال|تومان|مبلغ|بهای|سود|مانده|ورودی|خروجی|خالص|دارایی|بدهی|حقوق|درآمد|هزینه|فروش|خرید|اختلاف|ارزش|مطالبات|دریافت|پرداخت/', (string) $label );
                $display = is_numeric( $value )
                    ? ( $is_money_metric ? $this->money( $value ) : number_format_i18n( $value ) )
                    : (string) $value;
                $this->metric( $label, $display, 'بر اساس اطلاعات ثبت‌شده', $tones[ $tone_index % count( $tones ) ] );
                $tone_index++;
            }
            echo '</div>';
        }
        if ( ! empty( $report['rows'] ) ) {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr>';
            foreach ( $report['columns'] as $column ) {
                echo '<th>' . esc_html( $column ) . '</th>';
            }
            echo '</tr></thead><tbody>';
            foreach ( $report['rows'] as $row ) {
                echo '<tr>';
                foreach ( $row as $cell_index => $cell ) {
                    $column_label = $report['columns'][ $cell_index ] ?? '';
                    $is_money_column = (bool) preg_match( '/ریال|تومان|مبلغ|بهای|سود|مانده|ورودی|خروجی|خالص|دارایی|بدهی|حقوق|درآمد|هزینه|فروش|خرید|اختلاف|ارزش|مطالبات|دریافت|پرداخت/', $column_label );
                    if ( $is_money_column && is_numeric( $cell ) ) {
                        $cell = WBSJ_ACC_Currency::format_number( $cell );
                    }
                    echo '<td>' . esc_html( (string) $cell ) . '</td>';
                }
                echo '</tr>';
            }
            echo '</tbody></table></div>';
        } else {
            echo '<div class="wbsj-acc-empty">برای بازه انتخاب‌شده داده‌ای وجود ندارد.</div>';
        }
        if ( ! empty( $report['note'] ) ) {
            echo '<div class="wbsj-acc-footnote">' . esc_html( $report['note'] ) . '</div>';
        }
        echo '</div>';

        if ( isset( $_GET['print'] ) && '1' === $_GET['print'] ) {
            echo '<style>
                @media print {
                    #adminmenumain,#wpadminbar,#wpfooter,#screen-meta-links,.notice,.wbsj-acc-report-filter,.wbsj-acc-footer,.update-nag { display:none !important; }
                    #wpcontent,#wpbody-content { margin:0 !important; padding:0 !important; }
                    .wbsj-acc-wrap { margin:0 !important; max-width:none !important; }
                    .wbsj-acc-panel { box-shadow:none !important; border:0 !important; padding:8px 0 !important; break-inside:avoid; }
                    .wbsj-acc-topbar { border-bottom:1px solid #999 !important; }
                    .wbsj-acc-kpis { grid-template-columns:repeat(3,1fr) !important; }
                    table { width:100% !important; font-size:10pt !important; }
                    th,td { padding:5px !important; }
                    body { background:#fff !important; }
                }
            </style><script>window.addEventListener("load",function(){window.print();});</script>';
        }
        $this->footer();
    }

    private function xlsx_column_name( $number ) {
        $name = '';
        while ( $number > 0 ) {
            $remainder = ( $number - 1 ) % 26;
            $name = chr( 65 + $remainder ) . $name;
            $number = (int) floor( ( $number - 1 ) / 26 );
        }
        return $name;
    }

    private function build_xlsx_file( $rows, $path ) {
        if ( ! class_exists( 'ZipArchive' ) ) {
            return false;
        }
        $zip = new ZipArchive();
        if ( true !== $zip->open( $path, ZipArchive::OVERWRITE ) ) {
            return false;
        }
        $sheet_rows = '';
        foreach ( $rows as $row_index => $row ) {
            $excel_row = $row_index + 1;
            $sheet_rows .= '<row r="' . $excel_row . '">';
            foreach ( array_values( $row ) as $column_index => $value ) {
                $cell_ref = $this->xlsx_column_name( $column_index + 1 ) . $excel_row;
                if ( is_int( $value ) || is_float( $value ) ) {
                    $sheet_rows .= '<c r="' . $cell_ref . '"><v>' . ( 0 + $value ) . '</v></c>';
                } else {
                    $text = htmlspecialchars( (string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
                    $sheet_rows .= '<c r="' . $cell_ref . '" t="inlineStr"><is><t xml:space="preserve">' . $text . '</t></is></c>';
                }
            }
            $sheet_rows .= '</row>';
        }
        $sheet_xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $sheet_rows . '</sheetData></worksheet>';
        $content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>';
        $root_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="گزارش" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $workbook_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>';
        $zip->addFromString( '[Content_Types].xml', $content_types );
        $zip->addFromString( '_rels/.rels', $root_rels );
        $zip->addFromString( 'xl/workbook.xml', $workbook );
        $zip->addFromString( 'xl/_rels/workbook.xml.rels', $workbook_rels );
        $zip->addFromString( 'xl/worksheets/sheet1.xml', $sheet_xml );
        return $zip->close();
    }

    public function export_report() {
        $this->require_cap( 'wbsj_acc_export_data' );
        $this->require_cap( 'wbsj_acc_view_profit' );
        check_admin_referer( 'wbsj_acc_export_report' );
        $type = isset( $_GET['report'] ) ? sanitize_key( wp_unslash( $_GET['report'] ) ) : 'overview';
        $types = WBSJ_ACC_Reports::report_types();
        if ( ! isset( $types[ $type ] ) ) {
            wp_die( esc_html__( 'نوع گزارش معتبر نیست.', 'wbsj-acc' ) );
        }
        $from_input = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
        $to_input = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
        $range = WBSJ_ACC_Reports::resolve_range( $from_input, $to_input );
        if ( is_wp_error( $range ) ) {
            wp_die( esc_html( $range->get_error_message() ) );
        }
        $rows = WBSJ_ACC_Reports::export_rows( $type, $range['from'], $range['to'] );
        $base_name = 'wbsj-acc-' . sanitize_file_name( $type ) . '-' . $range['from'];
        if ( class_exists( 'ZipArchive' ) && function_exists( 'wp_tempnam' ) ) {
            $temp_file = wp_tempnam( $base_name . '.xlsx' );
            if ( $temp_file && $this->build_xlsx_file( $rows, $temp_file ) ) {
                nocache_headers();
                header( 'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' );
                header( 'Content-Disposition: attachment; filename="' . $base_name . '.xlsx"' );
                header( 'Content-Length: ' . filesize( $temp_file ) );
                readfile( $temp_file );
                unlink( $temp_file );
                exit;
            }
            if ( $temp_file && file_exists( $temp_file ) ) {
                unlink( $temp_file );
            }
        }
        nocache_headers();
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $base_name . '.csv"' );
        echo "\xEF\xBB\xBF";
        $output = fopen( 'php://output', 'w' );
        foreach ( $rows as $row ) {
            $safe_row = array();
            foreach ( $row as $cell ) {
                $cell = (string) $cell;
                if ( ! is_numeric( $cell ) && preg_match( '/^[\s]*[=+@\-]/u', $cell ) ) {
                    $cell = "'" . $cell;
                }
                $safe_row[] = $cell;
            }
            fputcsv( $output, $safe_row );
        }
        fclose( $output );
        exit;
    }

    public function telegram_page() {
        $this->require_cap( 'wbsj_acc_settings' );
        global $wpdb;
        $settings = WBSJ_ACC_Telegram::settings();
        $group_settings = WBSJ_ACC_Telegram::group_settings();
        $users_table = WBSJ_ACC_Database::table( 'telegram_users' );
        $users = $wpdb->get_results( "SELECT * FROM $users_table ORDER BY id DESC LIMIT 100" );
        $one_time_code = get_transient( 'wbsj_acc_tg_link_' . get_current_user_id() );
        delete_transient( 'wbsj_acc_tg_link_' . get_current_user_id() );
        $this->header( 'اتصال تلگرام', 'اتصال امن ربات مدیریتی به هسته WBSJ ACC' );
        if ( $one_time_code ) {
            echo '<div class="notice notice-success"><p><strong>کد اتصال یک‌بارمصرف (فقط همین بار نمایش داده می‌شود):</strong> <code style="font-size:18px;direction:ltr;display:inline-block">' . esc_html( $one_time_code ) . '</code> — اعتبار: ۱۰ دقیقه. کاربر در ربات دستور <code>/link ' . esc_html( $one_time_code ) . '</code> را ارسال کند.</p></div>';
        }
        echo '<section class="wbsj-acc-panel"><h2>۱. تنظیمات ربات</h2><p>توکن به‌صورت رمزگذاری‌شده ذخیره می‌شود و مقدار کامل آن در پیشخوان نمایش داده نخواهد شد.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_save_telegram_settings' );
        echo '<input type="hidden" name="action" value="wbsj_acc_save_telegram_settings">';
        echo '<label class="wbsj-acc-field"><span>Bot Token</span><input type="password" name="bot_token" value="" autocomplete="new-password" dir="ltr" placeholder="' . ( ! empty( $settings['token_fingerprint'] ) ? 'توکن ذخیره شده؛ برای تعویض، توکن جدید وارد کنید' : '123456789:ABC...' ) . '"></label>';
        echo '<p class="description">وضعیت توکن: ' . ( ! empty( $settings['token_fingerprint'] ) ? '<strong>ذخیره شده · شناسه اثرانگشت ' . esc_html( $settings['token_fingerprint'] ) . '</strong>' : '<strong>تنظیم نشده</strong>' ) . '</p>';
        echo '<button class="button button-primary">ذخیره تنظیمات ربات</button></form>';
        echo '<hr><p><strong>نام کاربری ربات:</strong> ' . ( ! empty( $settings['bot_username'] ) ? '@' . esc_html( $settings['bot_username'] ) : 'هنوز آزمایش نشده' ) . '</p>';
        echo '<p><strong>نشانی Webhook:</strong> <code dir="ltr">' . esc_html( WBSJ_ACC_Telegram::webhook_url() ) . '</code></p>';
        echo '<p><strong>وضعیت Webhook:</strong> ' . ( ! empty( $settings['webhook_enabled'] ) ? '<span style="color:green">فعال</span>' : '<span>غیرفعال</span>' ) . '</p>';
        if ( ! empty( $settings['last_test_at'] ) ) { echo '<p><strong>آخرین تست ارتباط:</strong> ' . esc_html( $settings['last_test_at'] ) . '</p>'; }
        if ( ! empty( $settings['last_error'] ) ) { echo '<div class="notice notice-error inline"><p>' . esc_html( $settings['last_error'] ) . '</p></div>'; }
        if ( ! empty( $settings['health_checked_at'] ) ) {
            echo '<p><strong>آخرین بررسی سلامت:</strong> ' . esc_html( $settings['health_checked_at'] ) . ' — <strong>به‌روزرسانی‌های در انتظار:</strong> ' . number_format_i18n( absint( $settings['health_pending_updates'] ?? 0 ) ) . '</p>';
            if ( ! empty( $settings['health_webhook_url'] ) ) {
                echo '<p><strong>Webhook ثبت‌شده در تلگرام:</strong> <code dir="ltr">' . esc_html( $settings['health_webhook_url'] ) . '</code></p>';
            }
            if ( ! empty( $settings['health_last_error'] ) ) {
                echo '<div class="notice notice-warning inline"><p><strong>خطای گزارش‌شده توسط Webhook:</strong> ' . esc_html( $settings['health_last_error'] ) . '</p></div>';
            }
        }
        echo '<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">';
        $actions = array(
            array( 'wbsj_acc_test_telegram', 'آزمایش ارتباط', 'wbsj_acc_test_telegram' ),
            array( 'wbsj_acc_set_telegram_webhook', 'فعال‌سازی Webhook', 'wbsj_acc_set_telegram_webhook' ),
            array( 'wbsj_acc_delete_telegram_webhook', 'غیرفعال‌سازی Webhook', 'wbsj_acc_delete_telegram_webhook' ),
            array( 'wbsj_acc_check_telegram_health', 'بررسی سلامت ربات', 'wbsj_acc_check_telegram_health' ),
        );
        foreach ( $actions as $action ) {
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
            wp_nonce_field( $action[2] );
            echo '<input type="hidden" name="action" value="' . esc_attr( $action[0] ) . '"><button class="button">' . esc_html( $action[1] ) . '</button></form>';
        }
        if ( ! empty( $settings['commands_error'] ) ) {
            echo '<div class="notice notice-warning inline"><p>Webhook فعال است، اما ثبت فهرست دستورات تلگرام کامل نشد: ' . esc_html( $settings['commands_error'] ) . '</p></div>';
        }
        echo '<div class="notice notice-info inline"><p><strong>دستورات فعال ربات:</strong> <code>/menu</code>، <code>/today</code>، <code>/month</code>، <code>/inventory</code>، <code>/lowstock</code>، <code>/checks</code>، <code>/debts</code>، <code>/overdue</code>، <code>/topproducts</code>، <code>/newinvoice</code>، <code>/payment</code>، <code>/expense</code>، <code>/adjuststock</code> و <code>/cancel</code>. دسترسی هر گزارش و عملیات در زمان اجرا از مجوزهای حساب وردپرس کنترل می‌شود. پس از ارتقای افزونه، یک‌بار «فعال‌سازی Webhook» را بزنید تا فهرست دستورات جدید نیز در تلگرام به‌روزرسانی شود.</p></div>';
        echo '</div></section>';

        echo '<section class="wbsj-acc-panel"><h2>۲. گروه‌های مدیریتی و هشدارهای خودکار</h2><p>ربات را به گروه مدیریتی اضافه کنید و شناسه عددی منفی گروه را وارد کنید. حداکثر ۱۰ گروه قابل ثبت است. پیام‌های ورودی گروه پردازش نمی‌شوند؛ فقط اعلان‌های خروجی به مقصدهای تأییدشده ارسال خواهند شد.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_save_telegram_group_settings' );
        echo '<input type="hidden" name="action" value="wbsj_acc_save_telegram_group_settings">';
        echo '<label class="wbsj-acc-field"><span>شناسه گروه‌ها (هر شناسه در یک خط)</span><textarea name="chat_ids" rows="3" dir="ltr" placeholder="-1001234567890">' . esc_textarea( implode( "\n", array_map( 'strval', $group_settings['chat_ids'] ) ) ) . '</textarea></label>';
        echo '<p><strong>نوع اعلان‌های گروه:</strong><br>';
        foreach ( array(
            'notify_invoice' => 'فاکتور',
            'notify_payment' => 'دریافت / پرداخت',
            'notify_expense' => 'هزینه',
            'notify_stock' => 'اصلاح موجودی',
            'notify_low_stock' => 'کمبود موجودی',
            'notify_check_due' => 'سررسید چک',
            'notify_overdue_debt' => 'مطالبات معوق',
            'daily_report' => 'گزارش روزانه',
        ) as $key => $label ) {
            echo '<label style="display:inline-block;margin:4px 12px 4px 0"><input type="checkbox" name="' . esc_attr( $key ) . '" value="1" ' . checked( ! empty( $group_settings[ $key ] ), true, false ) . '> ' . esc_html( $label ) . '</label>';
        }
        echo '</p><div style="display:flex;gap:12px;flex-wrap:wrap">';
        echo '<label class="wbsj-acc-field"><span>ساعت گزارش روزانه</span><input type="time" name="report_time" value="' . esc_attr( $group_settings['report_time'] ) . '"></label>';
        echo '<label class="wbsj-acc-field"><span>ساعت هشدارهای روزانه</span><input type="time" name="alerts_time" value="' . esc_attr( $group_settings['alerts_time'] ) . '"></label>';
        echo '<label class="wbsj-acc-field"><span>چند روز مانده به سررسید چک</span><input type="number" min="0" max="30" name="check_days_ahead" value="' . absint( $group_settings['check_days_ahead'] ) . '"></label>';
        echo '<label class="wbsj-acc-field"><span>سن فاکتور برای هشدار بدهی (روز)</span><input type="number" min="1" max="365" name="overdue_days" value="' . absint( $group_settings['overdue_days'] ) . '"></label>';
        echo '</div><p class="description">گزارش و هشدارها بر اساس منطقه زمانی وردپرس اجرا می‌شوند. هشدار مطالبات معوق با توجه به تاریخ فاکتور محاسبه می‌شود، زیرا در ساختار فاکتور تاریخ سررسید مستقل وجود ندارد.</p>';
        echo '<button class="button button-primary">ذخیره تنظیمات گروه و هشدارها</button></form></section>';

        echo '<section class="wbsj-acc-panel"><h2>۳. اتصال حساب وردپرس به تلگرام</h2><p>کد اتصال فقط یک‌بار قابل استفاده است و پس از ۱۰ دقیقه منقضی می‌شود. حساب تلگرام پس از ارائه کد به حساب وردپرس انتخاب‌شده متصل می‌شود.</p>';
        $wp_users = get_users( array( 'number' => 200, 'orderby' => 'display_name', 'order' => 'ASC', 'fields' => array( 'ID', 'display_name', 'user_email' ) ) );
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_generate_telegram_link' );
        echo '<input type="hidden" name="action" value="wbsj_acc_generate_telegram_link"><label class="wbsj-acc-field"><span>کاربر وردپرس</span><select name="wp_user_id" required><option value="">انتخاب کاربر</option>';
        foreach ( $wp_users as $wp_user ) {
            echo '<option value="' . absint( $wp_user->ID ) . '">' . esc_html( $wp_user->display_name . ' — ' . $wp_user->user_email . ' (#' . $wp_user->ID . ')' ) . '</option>';
        }
        echo '</select></label><button class="button button-primary">تولید کد اتصال ۱۰ دقیقه‌ای</button></form></section>';

        echo '<section class="wbsj-acc-panel"><h2>۴. کاربران متصل و تنظیمات اعلان</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>شناسه تلگرام</th><th>نام / نام کاربری</th><th>کاربر وردپرس</th><th>وضعیت</th><th>آخرین فعالیت</th><th>عملیات</th></tr></thead><tbody>';
        foreach ( $users as $user ) {
            $wp_user = get_user_by( 'id', absint( $user->wp_user_id ) );
            echo '<tr><td>' . esc_html( $user->telegram_user_id ) . '</td><td>' . esc_html( $user->first_name . ( $user->username ? ' (@' . $user->username . ')' : '' ) ) . '</td><td>' . esc_html( $wp_user ? $wp_user->display_name : 'کاربر حذف‌شده' ) . '</td><td>' . esc_html( $user->status ) . '</td><td>' . esc_html( $user->last_seen_at ?: '—' ) . '</td><td>';
            if ( 'active' === $user->status ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="min-width:220px">';
                wp_nonce_field( 'wbsj_acc_save_telegram_notifications_' . absint( $user->id ) );
                echo '<input type="hidden" name="action" value="wbsj_acc_save_telegram_notifications"><input type="hidden" name="telegram_user_id" value="' . absint( $user->id ) . '">';
                echo '<label><input type="checkbox" name="notify_invoice" value="1" ' . checked( ! empty( $user->notify_invoice ), true, false ) . '> فاکتور</label> ';
                echo '<label><input type="checkbox" name="notify_payment" value="1" ' . checked( ! empty( $user->notify_payment ), true, false ) . '> دریافت/پرداخت</label> ';
                echo '<label><input type="checkbox" name="notify_expense" value="1" ' . checked( ! empty( $user->notify_expense ), true, false ) . '> هزینه</label> ';
                echo '<label><input type="checkbox" name="notify_stock" value="1" ' . checked( ! empty( $user->notify_stock ), true, false ) . '> اصلاح انبار</label> ';
                echo '<label><input type="checkbox" name="notify_low_stock" value="1" ' . checked( ! empty( $user->notify_low_stock ), true, false ) . '> کمبود موجودی</label><br>';
                echo '<label><input type="checkbox" name="notify_check_due" value="1" ' . checked( ! empty( $user->notify_check_due ), true, false ) . '> سررسید چک</label> ';
                echo '<label><input type="checkbox" name="notify_overdue_debt" value="1" ' . checked( ! empty( $user->notify_overdue_debt ), true, false ) . '> مطالبات معوق</label><br>';
                echo '<label><input type="checkbox" name="daily_report" value="1" ' . checked( ! empty( $user->daily_report ), true, false ) . '> گزارش روزانه</label> ';
                echo '<input type="time" name="report_time" value="' . esc_attr( $user->report_time ?: '08:00' ) . '" style="width:105px">';
                echo ' <button class="button button-small">ذخیره اعلان‌ها</button></form>';
            }
            if ( 'revoked' !== $user->status ) {
                echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'دسترسی این کاربر لغو شود؟\')">';
                wp_nonce_field( 'wbsj_acc_revoke_telegram_user_' . absint( $user->id ) );
                echo '<input type="hidden" name="action" value="wbsj_acc_revoke_telegram_user"><input type="hidden" name="telegram_user_id" value="' . absint( $user->id ) . '"><button class="button button-small">لغو دسترسی</button></form>';
            } else { echo '—'; }
            echo '</td></tr>';
        }
        if ( empty( $users ) ) { echo '<tr><td colspan="6">هنوز حسابی به تلگرام متصل نشده است.</td></tr>'; }
        echo '</tbody></table></div><p class="description">کاربران فعال علاوه بر گزارش‌ها، می‌توانند بر اساس مجوز خود پیش‌نویس فاکتور فروش ایجاد و قطعی کنند، دریافت وجه و هزینه ثبت کنند و اصلاح موجودی انجام دهند. هر عملیات نوشتنی با پیش‌نمایش و تأیید جداگانه انجام می‌شود و در سوابق ممیزی هسته ثبت خواهد شد.</p></section>';

        $outbox_table = WBSJ_ACC_Database::table( 'telegram_outbox' );
        $outbox_stats = $wpdb->get_results( "SELECT status,COUNT(*) AS total FROM $outbox_table GROUP BY status", OBJECT_K );
        $pending_count = absint( $outbox_stats['pending']->total ?? 0 ) + absint( $outbox_stats['retry']->total ?? 0 );
        $failed_count = absint( $outbox_stats['failed']->total ?? 0 );
        $sent_count = absint( $outbox_stats['sent']->total ?? 0 );
        $cancelled_count = absint( $outbox_stats['cancelled']->total ?? 0 );
        echo '<section class="wbsj-acc-panel"><h2>۵. وضعیت صف اعلان‌ها</h2><p>در انتظار / تلاش مجدد: <strong>' . number_format_i18n( $pending_count ) . '</strong> — ارسال‌شده: <strong>' . number_format_i18n( $sent_count ) . '</strong> — ناموفق: <strong>' . number_format_i18n( $failed_count ) . '</strong> — لغوشده به‌دلیل عدم مجوز مقصد: <strong>' . number_format_i18n( $cancelled_count ) . '</strong></p><p class="description">ارسال‌ها به‌صورت زمان‌بندی‌شده پردازش می‌شوند. پیام‌های ناموفق پس از پنج تلاش در وضعیت failed باقی می‌مانند.</p></section>';
        $failed_messages = $wpdb->get_results( "SELECT id,chat_id,message_text,attempts,last_error,created_at FROM $outbox_table WHERE status='failed' ORDER BY id DESC LIMIT 20" );
        echo '<section class="wbsj-acc-panel"><h2>ارسال مجدد پیام‌های ناموفق</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>شناسه</th><th>مقصد</th><th>پیام</th><th>تلاش</th><th>خطای آخر</th><th>عملیات</th></tr></thead><tbody>';
        foreach ( $failed_messages as $failed_message ) {
            echo '<tr><td>#' . absint( $failed_message->id ) . '</td><td dir="ltr">' . esc_html( $failed_message->chat_id ) . '</td><td>' . esc_html( wp_html_excerpt( wp_strip_all_tags( $failed_message->message_text ), 100, '…' ) ) . '</td><td>' . absint( $failed_message->attempts ) . '</td><td>' . esc_html( wp_html_excerpt( (string) $failed_message->last_error, 100, '…' ) ) . '</td><td>';
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
            wp_nonce_field( 'wbsj_acc_retry_telegram_outbox_message_' . absint( $failed_message->id ) );
            echo '<input type="hidden" name="action" value="wbsj_acc_retry_telegram_outbox_message"><input type="hidden" name="message_id" value="' . absint( $failed_message->id ) . '"><button class="button button-small">ارسال مجدد</button></form>';
            echo '</td></tr>';
        }
        if ( empty( $failed_messages ) ) { echo '<tr><td colspan="6">پیام ناموفقی در صف وجود ندارد.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $logs_table = WBSJ_ACC_Database::table( 'telegram_logs' );
        $logs = $wpdb->get_results( "SELECT * FROM $logs_table ORDER BY id DESC LIMIT 30" );
        echo '<section class="wbsj-acc-panel"><h2>۶. آخرین رویدادهای ربات</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>زمان</th><th>شناسه تلگرام</th><th>رویداد</th><th>وضعیت</th><th>جزئیات</th></tr></thead><tbody>';
        foreach ( $logs as $log ) {
            echo '<tr><td>' . esc_html( $log->created_at ) . '</td><td>' . esc_html( $log->telegram_user_id ) . '</td><td>' . esc_html( $log->event_key ) . '</td><td>' . esc_html( $log->status ) . '</td><td>' . esc_html( $log->message ) . '</td></tr>';
        }
        if ( empty( $logs ) ) { echo '<tr><td colspan="5">رویدادی ثبت نشده است.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $this->footer();
    }

    public function save_telegram_settings() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_save_telegram_settings' );
        $token = trim( (string) $this->post_value( 'bot_token' ) );
        if ( '' !== $token ) {
            $result = WBSJ_ACC_Telegram::save_bot_token( $token );
            if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-telegram', $result->get_error_message(), 'error' ); }
            WBSJ_ACC_Services::log( 'telegram_settings_updated', 'telegram', 0, 'توکن ربات به‌روزرسانی شد؛ مقدار توکن در گزارش ثبت نمی‌شود.' );
        }
        $this->redirect( 'wbsj-acc-telegram', '' !== $token ? 'توکن ربات به‌صورت رمزگذاری‌شده ذخیره شد.' : 'تنظیمات حفظ شد؛ توکن تغییری نکرد.' );
    }

    public function test_telegram() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_test_telegram' );
        $result = WBSJ_ACC_Telegram::test_connection();
        WBSJ_ACC_Services::log( 'telegram_connection_tested', 'telegram', 0, is_wp_error( $result ) ? 'آزمایش اتصال ربات ناموفق بود.' : 'آزمایش اتصال ربات موفق بود.' );
        $this->redirect( 'wbsj-acc-telegram', is_wp_error( $result ) ? $result->get_error_message() : 'ارتباط با ربات برقرار است: @' . sanitize_text_field( $result['username'] ?? '' ), is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function set_telegram_webhook() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_set_telegram_webhook' );
        $result = WBSJ_ACC_Telegram::set_webhook();
        if ( ! is_wp_error( $result ) ) { WBSJ_ACC_Services::log( 'telegram_webhook_set', 'telegram', 0, 'Webhook ربات روی Telegram ثبت شد.' ); }
        $this->redirect( 'wbsj-acc-telegram', is_wp_error( $result ) ? $result->get_error_message() : 'Webhook با موفقیت روی Telegram ثبت شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function delete_telegram_webhook() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_delete_telegram_webhook' );
        $result = WBSJ_ACC_Telegram::delete_webhook();
        if ( ! is_wp_error( $result ) ) { WBSJ_ACC_Services::log( 'telegram_webhook_deleted', 'telegram', 0, 'Webhook ربات غیرفعال شد.' ); }
        $this->redirect( 'wbsj-acc-telegram', is_wp_error( $result ) ? $result->get_error_message() : 'Webhook غیرفعال شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function generate_telegram_link() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_generate_telegram_link' );
        $result = WBSJ_ACC_Telegram::create_link_code( absint( $this->post_value( 'wp_user_id' ) ), get_current_user_id() );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-telegram', $result->get_error_message(), 'error' ); }
        set_transient( 'wbsj_acc_tg_link_' . get_current_user_id(), $result, 2 * MINUTE_IN_SECONDS );
        WBSJ_ACC_Services::log( 'telegram_link_generated', 'user', absint( $this->post_value( 'wp_user_id' ) ), 'کد اتصال تلگرام تولید شد؛ خود کد در گزارش ثبت نمی‌شود.' );
        $this->redirect( 'wbsj-acc-telegram', 'کد اتصال تولید شد؛ آن را فقط در اختیار کاربر موردنظر قرار دهید.' );
    }

    public function save_telegram_group_settings() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_save_telegram_group_settings' );
        $data = array(
            'chat_ids' => (string) $this->post_value( 'chat_ids' ),
            'notify_invoice' => isset( $_POST['notify_invoice'] ),
            'notify_payment' => isset( $_POST['notify_payment'] ),
            'notify_expense' => isset( $_POST['notify_expense'] ),
            'notify_stock' => isset( $_POST['notify_stock'] ),
            'notify_low_stock' => isset( $_POST['notify_low_stock'] ),
            'notify_check_due' => isset( $_POST['notify_check_due'] ),
            'notify_overdue_debt' => isset( $_POST['notify_overdue_debt'] ),
            'daily_report' => isset( $_POST['daily_report'] ),
            'report_time' => sanitize_text_field( $this->post_value( 'report_time' ) ),
            'alerts_time' => sanitize_text_field( $this->post_value( 'alerts_time' ) ),
            'check_days_ahead' => absint( $this->post_value( 'check_days_ahead' ) ),
            'overdue_days' => absint( $this->post_value( 'overdue_days' ) ),
        );
        $saved = WBSJ_ACC_Telegram::save_group_settings( $data );
        if ( ! is_wp_error( $saved ) ) { WBSJ_ACC_Services::log( 'telegram_groups_updated', 'telegram', 0, 'تنظیمات گروه‌ها و اعلان‌های مدیریتی تغییر کرد.' ); }
        $this->redirect( 'wbsj-acc-telegram', is_wp_error( $saved ) ? $saved->get_error_message() : 'تنظیمات گروه‌های مدیریتی و هشدارها ذخیره شد.', is_wp_error( $saved ) ? 'error' : 'success' );
    }

    public function check_telegram_health() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_check_telegram_health' );
        $result = WBSJ_ACC_Telegram::health_check();
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-telegram', $result->get_error_message(), 'error' );
        }
        WBSJ_ACC_Services::log( 'telegram_health_checked', 'telegram', 0, 'بررسی سلامت ربات موفق بود؛ به‌روزرسانی‌های در انتظار: ' . absint( $result['pending_update_count'] ) );
        $message = 'ربات @' . sanitize_text_field( $result['username'] ) . ' پاسخ‌گو است. تعداد به‌روزرسانی‌های در انتظار: ' . absint( $result['pending_update_count'] );
        if ( ! empty( $result['last_error_message'] ) ) {
            $message .= ' — خطای Webhook: ' . sanitize_text_field( $result['last_error_message'] );
        }
        $this->redirect( 'wbsj-acc-telegram', $message, empty( $result['last_error_message'] ) ? 'success' : 'warning' );
    }

    public function retry_telegram_outbox_message() {
        $this->require_cap( 'wbsj_acc_settings' );
        $id = absint( $this->post_value( 'message_id' ) );
        check_admin_referer( 'wbsj_acc_retry_telegram_outbox_message_' . $id );
        $retried = WBSJ_ACC_Telegram::retry_outbox_message( $id );
        $this->redirect( 'wbsj-acc-telegram', $retried ? 'پیام به صف تلاش مجدد بازگردانده شد.' : 'پیام پیدا نشد یا دیگر در وضعیت ناموفق نیست.', $retried ? 'success' : 'error' );
    }

    public function save_telegram_notifications() {
        $this->require_cap( 'wbsj_acc_settings' );
        $id = absint( $this->post_value( 'telegram_user_id' ) );
        check_admin_referer( 'wbsj_acc_save_telegram_notifications_' . $id );
        $data = array(
            'notify_invoice' => isset( $_POST['notify_invoice'] ),
            'notify_payment' => isset( $_POST['notify_payment'] ),
            'notify_expense' => isset( $_POST['notify_expense'] ),
            'notify_stock' => isset( $_POST['notify_stock'] ),
            'notify_low_stock' => isset( $_POST['notify_low_stock'] ),
            'notify_check_due' => isset( $_POST['notify_check_due'] ),
            'notify_overdue_debt' => isset( $_POST['notify_overdue_debt'] ),
            'daily_report' => isset( $_POST['daily_report'] ),
            'report_time' => sanitize_text_field( $this->post_value( 'report_time' ) ),
        );
        $saved = WBSJ_ACC_Telegram::save_notification_preferences( $id, $data );
        $this->redirect( 'wbsj-acc-telegram', $saved ? 'تنظیمات اعلان تلگرام ذخیره شد.' : 'ذخیره تنظیمات اعلان انجام نشد.', $saved ? 'success' : 'error' );
    }

    public function revoke_telegram_user() {
        $this->require_cap( 'wbsj_acc_settings' );
        $id = absint( $this->post_value( 'telegram_user_id' ) );
        check_admin_referer( 'wbsj_acc_revoke_telegram_user_' . $id );
        $result = WBSJ_ACC_Telegram::revoke_user( $id );
        $this->redirect( 'wbsj-acc-telegram', false === $result ? 'لغو دسترسی انجام نشد.' : 'دسترسی کاربر تلگرام لغو شد.', false === $result ? 'error' : 'success' );
    }

    public function settings() {
        $this->require_cap( 'wbsj_acc_settings' );
        $settings = get_option( 'wbsj_acc_settings', array() );
        $this->header( 'تنظیمات سیستم', 'مشخصات کسب‌وکار و قواعد پایه مدیریت موجودی' );
        echo '<div class="wbsj-acc-panel wbsj-acc-settings-panel"><form method="post" enctype="multipart/form-data" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_settings">';
        wp_nonce_field( 'wbsj_acc_save_settings' );
        $this->field( 'نام کسب‌وکار', 'business_name', $settings['business_name'] ?? get_bloginfo( 'name' ) );
        $this->field( 'تلفن', 'business_phone', $settings['business_phone'] ?? '' );
        $this->field( 'نشانی', 'business_address', $settings['business_address'] ?? '', 'textarea' );
        echo '<h2>اطلاعات تکمیلی فروشنده در فاکتور</h2>';
        $this->field( 'کد ملی / شناسه ملی فروشنده', 'business_national_id', $settings['business_national_id'] ?? '' );
        $this->field( 'کد اقتصادی فروشنده', 'business_economic_code', $settings['business_economic_code'] ?? '' );
        $this->field( 'کد پستی فروشنده', 'business_postal_code', $settings['business_postal_code'] ?? '' );
        $logo_id = absint( $settings['invoice_logo_id'] ?? 0 );
        $logo_preview = $logo_id ? wp_get_attachment_image_url( $logo_id, 'medium' ) : '';
        $logo_size = sanitize_key( $settings['invoice_logo_size'] ?? 'medium' );
        if ( ! in_array( $logo_size, array( 'small', 'medium', 'large' ), true ) ) { $logo_size = 'medium'; }
        echo '<h2>لوگوی شرکت</h2><p class="description">لوگو را یک‌بار انتخاب کنید تا در سربرگ تمام قالب‌های فاکتور درج شود. اندازه چاپی به‌صورت استاندارد و بدون کشیدگی تنظیم می‌شود؛ نسبت تصویر اصلی حفظ خواهد شد.</p>';
        echo '<div class="wbsj-acc-logo-setting"><input type="hidden" id="wbsj-acc-invoice-logo-id" name="invoice_logo_id" value="' . absint( $logo_id ) . '"><div id="wbsj-acc-invoice-logo-preview" class="wbsj-acc-logo-preview">' . ( $logo_preview ? '<img src="' . esc_url( $logo_preview ) . '" alt="پیش‌نمایش لوگوی شرکت">' : '<span>لوگویی انتخاب نشده است</span>' ) . '</div><div class="wbsj-acc-logo-actions"><div class="wbsj-acc-logo-buttons"><button type="button" class="button button-primary" id="wbsj-acc-select-invoice-logo">انتخاب از کتابخانه رسانه</button> <button type="button" class="button" id="wbsj-acc-remove-invoice-logo">حذف لوگو</button></div><label class="wbsj-acc-field wbsj-acc-logo-upload-field"><span>یا بارگذاری مستقیم فایل لوگو (PNG، JPG، GIF یا WebP)</span><input type="file" id="wbsj-acc-invoice-logo-upload" name="invoice_logo_upload" accept="image/png,image/jpeg,image/gif,image/webp"></label><p class="description wbsj-acc-logo-status" id="wbsj-acc-logo-status" aria-live="polite">اگر پنجره کتابخانه رسانه باز نشد، فایل لوگو را از قسمت بارگذاری مستقیم انتخاب کنید.</p><label class="wbsj-acc-field"><span>اندازه استاندارد لوگو در فاکتور</span><select name="invoice_logo_size"><option value="small" ' . selected( $logo_size, 'small', false ) . '>کوچک — حداکثر ۲۲ میلی‌متر</option><option value="medium" ' . selected( $logo_size, 'medium', false ) . '>متوسط — حداکثر ۳۲ میلی‌متر</option><option value="large" ' . selected( $logo_size, 'large', false ) . '>بزرگ — حداکثر ۴۲ میلی‌متر</option></select></label></div></div>';
        echo '<h2>ظاهر فاکتور</h2><p class="description">۵۰ قالب طراحی‌شده به‌همراه قالب اختصاصی «فاکتور رسمی» مشابه نمونه ارسالی، در اندازه‌های A4 و A5 و جهت عمودی یا افقی. قالب را انتخاب کنید؛ پیش‌نمایش چاپ نیز امکان تغییر موقت قالب و اندازه را دارد. خروجی PDF از مسیر چاپ مرورگر و گزینه Save as PDF انجام می‌شود.</p>';
        $templates = WBSJ_ACC_Invoice_Templates::choices();
        $selected_template = sanitize_key( $settings['invoice_template'] ?? 'classic' );
        if ( ! isset( $templates[ $selected_template ] ) ) { $selected_template = 'classic'; }
        echo '<label class="wbsj-acc-field"><span>قالب پیش‌فرض فاکتور</span><select id="wbsj-acc-invoice-template" name="invoice_template">';
        foreach ( $templates as $key => $template_config ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $selected_template, $key, false ) . '>' . esc_html( $template_config['label'] ) . '</option>'; }
        echo '</select></label><div class="wbsj-acc-template-picker"><label class="wbsj-acc-field"><span>جستجوی قالب</span><input type="search" id="wbsj-acc-template-search" placeholder="نام قالب را جستجو کنید..."></label><div class="wbsj-acc-template-gallery" id="wbsj-acc-template-gallery">';
        foreach ( $templates as $key => $template_config ) {
            $is_official = ( 'official_form' === $key );
            $thumb_style = '--preview-accent:' . $template_config['accent'] . ';--preview-soft:' . $template_config['soft'] . ';';
            echo '<button type="button" class="wbsj-acc-template-card' . ( $selected_template === $key ? ' is-selected' : '' ) . '" data-template="' . esc_attr( $key ) . '" data-search="' . esc_attr( strtolower( $template_config['label'] ) ) . '" aria-pressed="' . ( $selected_template === $key ? 'true' : 'false' ) . '"><span class="wbsj-acc-template-thumb ' . ( $is_official ? 'is-official' : 'layout-' . esc_attr( $template_config['layout'] ) . ' table-' . esc_attr( $template_config['table'] ) . ' total-' . esc_attr( $template_config['total'] ) . ' frame-' . esc_attr( $template_config['frame'] ) ) . '" style="' . esc_attr( $thumb_style ) . '"><span class="thumb-logo"></span><span class="thumb-title">' . ( $is_official ? 'صورت‌حساب فروش کالا و خدمات' : 'INVOICE' ) . '</span><span class="thumb-meta"></span><span class="thumb-table"><i></i><i></i><i></i><i></i></span><span class="thumb-total"></span></span><strong>' . esc_html( $template_config['label'] ) . '</strong>' . ( $is_official ? '<em>مشابه نمونه شما</em>' : '' ) . '</button>';
        }
        echo '</div></div><label class="wbsj-acc-field"><span>فونت فاکتور</span><select name="invoice_font">';
        foreach ( array( 'Tahoma'=>'Tahoma', 'Vazirmatn'=>'Vazirmatn', 'IRANSans'=>'IRANSans', 'Arial'=>'Arial', 'system-ui'=>'System UI' ) as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '" ' . selected( $settings['invoice_font'] ?? 'Tahoma', $key, false ) . '>' . esc_html( $label ) . '</option>'; }
        echo '</select></label>';
        echo '<label class="wbsj-acc-field"><span>اندازه کاغذ پیش‌فرض</span><select name="invoice_paper_size"><option value="A4" ' . selected( strtoupper( $settings['invoice_paper_size'] ?? 'A4' ), 'A4', false ) . '>A4 — استاندارد (۲۱۰ × ۲۹۷ میلی‌متر)</option><option value="A5" ' . selected( strtoupper( $settings['invoice_paper_size'] ?? 'A4' ), 'A5', false ) . '>A5 — نیم‌برگ (۱۴۸ × ۲۱۰ میلی‌متر)</option></select><small>این اندازه برای تمام قالب‌ها اعمال می‌شود و هنگام پیش‌نمایش نیز قابل تغییر است.</small></label>';
        echo '<label class="wbsj-acc-field"><span>جهت صفحه</span><select name="invoice_orientation"><option value="portrait" ' . selected( $settings['invoice_orientation'] ?? 'portrait', 'portrait', false ) . '>عمودی</option><option value="landscape" ' . selected( $settings['invoice_orientation'] ?? 'portrait', 'landscape', false ) . '>افقی</option></select><small>برای فاکتورهای دارای ستون‌های زیاد، حالت افقی فضای بیشتری فراهم می‌کند.</small></label>';
        $this->field( 'اندازه متن فاکتور (۹ تا ۱۶ پیکسل)', 'invoice_font_size', $settings['invoice_font_size'] ?? 11, 'number' );
        echo '<h2>واحد پولی</h2>';
        $currency_value = WBSJ_ACC_Currency::label();
        echo '<label class="wbsj-acc-field"><span>واحد نمایش مبالغ</span><select name="currency"><option value="ریال" ' . selected( $currency_value, 'ریال', false ) . '>ریال</option><option value="تومان" ' . selected( $currency_value, 'تومان', false ) . '>تومان</option></select><small>مبنای ذخیره‌سازی تمام مبالغ در پایگاه داده همیشه ریال است. تغییر این گزینه فقط نمایش و ورودی‌ها را تبدیل می‌کند؛ هیچ قیمت یا سابقه مالی در دیتابیس تغییر نمی‌کند. هر ۱ تومان برابر ۱۰ ریال است.</small></label>';
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="allow_negative_stock" value="1" ' . checked( ! empty( $settings['allow_negative_stock'] ), true, false ) . '> اجازه فروش با موجودی منفی</label><p class="description">فعال‌سازی این گزینه فقط برای مدیرانی توصیه می‌شود که فرآیند کنترل موجودی جداگانه دارند.</p><button class="button button-primary button-large">ذخیره تنظیمات</button></form></div>';
        $this->footer();
    }

    private function field( $label, $name, $value = '', $type = 'text', $required = false ) {
        $label = str_replace( 'تومان', WBSJ_ACC_Currency::label(), (string) $label );
        if ( WBSJ_ACC_Currency::is_money_field( $name ) ) {
            $value = WBSJ_ACC_Currency::input_value( $value );
        }
        echo '<label class="wbsj-acc-field"><span>' . esc_html( $label ) . '</span>';
        if ( 'textarea' === $type ) {
            echo '<textarea name="' . esc_attr( $name ) . '" rows="3">' . esc_textarea( $value ) . '</textarea>';
        } elseif ( 'date' === $type ) {
            $date_value = WBSJ_ACC_Reports::format_date( (string) $value );
            echo '<input type="text" class="wbsj-acc-jalali-date" name="' . esc_attr( $name ) . '" value="' . esc_attr( $date_value ) . '" placeholder="۱۴۰۵/۰۹/۱۲" inputmode="numeric" autocomplete="off" ' . ( $required ? 'required' : '' ) . '>';
            echo '<small class="description">تاریخ شمسی (YYYY/MM/DD) یا میلادی قابل قبول است.</small>';
        } else {
            echo '<input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . ( $required ? 'required' : '' ) . ( 'number' === $type ? ' min="0" step="any"' : '' ) . '>';
        }
        echo '</label>';
    }

    public function save_contact() {
        $this->require_cap( 'wbsj_acc_contacts' );
        check_admin_referer( 'wbsj_acc_save_contact' );
        $kind = ( 'supplier' === $this->post_value( 'kind' ) ) ? 'supplier' : 'customer';
        $result = WBSJ_ACC_Services::save_contact( $kind, WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ), absint( $this->post_value( 'contact_id' ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-' . ( 'supplier' === $kind ? 'suppliers' : 'customers' ), $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-' . ( 'supplier' === $kind ? 'suppliers' : 'customers' ), 'اطلاعات با موفقیت ثبت شد.' );
    }

    public function create_return() {
        $this->require_cap( 'wbsj_acc_returns' );
        check_admin_referer( 'wbsj_acc_create_return' );
        $result = WBSJ_ACC_Operations::create_return( absint( $this->post_value( 'invoice_id' ) ), wp_unslash( $_POST['items'] ?? array() ), $this->post_value( 'reason' ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-returns', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-returns', 'سند برگشت با موفقیت ثبت شد. شناسه: ' . absint( $result ) );
    }

    public function refund_return() {
        $this->require_cap( 'wbsj_acc_returns' );
        $return_id = absint( $this->post_value( 'return_id', 0 ) );
        check_admin_referer( 'wbsj_acc_refund_return_' . $return_id );
        $result = WBSJ_ACC_Operations::refund_return( $return_id, WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-returns', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-returns', 'استرداد وجه و سند حسابداری با موفقیت ثبت شد. شناسه: ' . absint( $result ) );
    }

    public function create_project() {
        $this->require_cap( 'wbsj_acc_projects' );
        check_admin_referer( 'wbsj_acc_create_project' );
        $result = WBSJ_ACC_Operations::create_project( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-projects', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-projects', 'پروژه با موفقیت ثبت شد. شناسه: ' . absint( $result ) );
    }

    public function add_project_entry() {
        $this->require_cap( 'wbsj_acc_projects' );
        check_admin_referer( 'wbsj_acc_add_project_entry' );
        $project_id = absint( $this->post_value( 'project_id' ) );
        $result = WBSJ_ACC_Operations::add_project_entry( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) {
            $url = add_query_arg( array( 'page' => 'wbsj-acc-projects', 'project_id' => $project_id, 'wbsj_notice' => rawurlencode( $result->get_error_message() ), 'wbsj_type' => 'error' ), admin_url( 'admin.php' ) );
            wp_safe_redirect( $url );
            exit;
        }
        $url = add_query_arg( array( 'page' => 'wbsj-acc-projects', 'project_id' => $project_id, 'wbsj_notice' => rawurlencode( 'رویداد پروژه ثبت شد و سند حسابداری آن ایجاد شد.' ), 'wbsj_type' => 'success' ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    public function settle_project() {
        $this->require_cap( 'wbsj_acc_projects' );
        $project_id = absint( $this->post_value( 'project_id' ) );
        check_admin_referer( 'wbsj_acc_settle_project_' . $project_id );
        $result = WBSJ_ACC_Operations::settle_project( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        $url = add_query_arg( array(
            'page' => 'wbsj-acc-projects',
            'project_id' => $project_id,
            'wbsj_notice' => rawurlencode( is_wp_error( $result ) ? $result->get_error_message() : 'تسویه پروژه و سند حسابداری و گردش خزانه ثبت شد.' ),
            'wbsj_type' => is_wp_error( $result ) ? 'error' : 'success',
        ), admin_url( 'admin.php' ) );
        wp_safe_redirect( $url );
        exit;
    }

    public function import_bank_statement() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        check_admin_referer( 'wbsj_acc_import_bank_statement' );
        $file = isset( $_FILES['statement_file'] ) && is_array( $_FILES['statement_file'] ) ? $_FILES['statement_file'] : array();
        $temporary_path = isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ? $file['tmp_name'] : '';
        if ( '' === $temporary_path || ! is_uploaded_file( $temporary_path ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'فایل CSV دریافت نشد.', 'error' );
        }
        $file_size = is_scalar( $file['size'] ?? null ) ? (int) $file['size'] : 0;
        $file_error = is_scalar( $file['error'] ?? null ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;
        $file_name = is_scalar( $file['name'] ?? null ) ? sanitize_file_name( (string) $file['name'] ) : '';
        if ( UPLOAD_ERR_OK !== $file_error || $file_size < 1 || $file_size > 5 * MB_IN_BYTES || 'csv' !== strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'فقط فایل CSV سالم و غیرخالی تا سقف ۵ مگابایت مجاز است.', 'error' );
        }
        $treasury_id = absint( $this->post_value( 'treasury_account_id' ) );
        $opening_raw = sanitize_text_field( $this->post_value( 'opening_balance', '' ) );
        $opening_balance = '' !== $opening_raw ? WBSJ_ACC_Currency::to_storage( $opening_raw ) : '';
        $closing_raw = sanitize_text_field( $this->post_value( 'closing_balance', '' ) );
        $closing_balance = '' !== $closing_raw ? WBSJ_ACC_Currency::to_storage( $closing_raw ) : '';
        $handle = fopen( $temporary_path, 'r' );
        if ( ! $handle ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'خواندن فایل امکان‌پذیر نیست.', 'error' );
        }
        $first_line = fgets( $handle );
        $delimiter = ( substr_count( (string) $first_line, ';' ) > substr_count( (string) $first_line, ',' ) ) ? ';' : ',';
        rewind( $handle );
        $header = fgetcsv( $handle, 0, $delimiter, '"', '' );
        if ( ! is_array( $header ) ) {
            fclose( $handle );
            $this->redirect( 'wbsj-acc-reconciliation', 'فایل CSV خالی یا نامعتبر است.', 'error' );
        }
        $header[0] = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $header[0] );
        $aliases = array(
            'date' => 'date', 'تاریخ' => 'date', 'تاریخ تراکنش' => 'date', 'تاریخ عملیات' => 'date',
            'amount' => 'amount', 'amount_rial' => 'amount', 'amount (rial)' => 'amount', 'مبلغ' => 'amount', 'مبلغ تراکنش' => 'amount', 'مبلغ (تومان)' => 'amount', 'مبلغ (ریال)' => 'amount',
            'direction' => 'direction', 'type' => 'direction', 'نوع' => 'direction', 'نوع تراکنش' => 'direction', 'واریز/برداشت' => 'direction',
            'reference' => 'reference', 'ref' => 'reference', 'شماره پیگیری' => 'reference', 'شماره مرجع' => 'reference', 'شناسه' => 'reference',
            'description' => 'description', 'شرح' => 'description', 'توضیحات' => 'description', 'شرح تراکنش' => 'description',
        );
        $header = array_map( static function ( $value ) use ( $aliases ) {
            $value = strtolower( trim( strtr( (string) $value, array( 'ي' => 'ی', 'ك' => 'ک' ) ) ) );
            return $aliases[ $value ] ?? $value;
        }, $header );
        if ( array_diff( array( 'date', 'amount', 'direction' ), $header ) ) {
            fclose( $handle );
            $this->redirect( 'wbsj-acc-reconciliation', 'ستون‌های تاریخ، مبلغ و نوع گردش در فایل وجود ندارند.', 'error' );
        }
        $rows = array();
        $total_rows = 0;
        $file_row_number = 1;
        while ( ( $cells = fgetcsv( $handle, 0, $delimiter, '"', '' ) ) !== false ) {
            $file_row_number++;
            if ( count( array_filter( $cells, 'strlen' ) ) === 0 ) { continue; }
            $total_rows++;
            if ( $total_rows > 10000 ) {
                fclose( $handle );
                $this->redirect( 'wbsj-acc-reconciliation', 'تعداد ردیف‌های فایل از سقف ۱۰٬۰۰۰ ردیف بیشتر است.', 'error' );
            }
            $row = array();
            foreach ( $header as $index => $key ) { $row[ $key ] = $cells[ $index ] ?? ''; }
            $rows[] = array(
                'date' => trim( (string) ( $row['date'] ?? '' ) ),
                'amount' => (string) ( $row['amount'] ?? '' ),
                'direction' => trim( (string) ( $row['direction'] ?? '' ) ),
                'reference' => $row['reference'] ?? '',
                'description' => $row['description'] ?? '',
                'source_row' => $file_row_number,
            );
        }
        fclose( $handle );
        if ( empty( $rows ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'فایل هیچ ردیف تراکنش قابل بررسی ندارد.', 'error' );
        }
        $preview_result = WBSJ_ACC_Operations::preview_bank_statement_import( $treasury_id, $rows );
        if ( is_wp_error( $preview_result ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', $preview_result->get_error_message(), 'error' );
        }
        global $wpdb;
        $bank_name = $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' WHERE id=%d', $treasury_id ) );
        $token = wp_generate_password( 32, false, false );
        $preview = array(
            'treasury_account_id' => $treasury_id,
            'bank_name' => (string) $bank_name,
            'file_name' => $file_name,
            'file_sha256' => hash_file( 'sha256', $temporary_path ),
            'opening_balance' => $opening_balance,
            'closing_balance' => $closing_balance,
            'total_rows' => $total_rows,
            'rows' => $preview_result['valid_rows'],
            'errors' => $preview_result['errors'],
            'duplicates' => $preview_result['duplicates'],
            'deposit_total' => $preview_result['deposit_total'],
            'withdrawal_total' => $preview_result['withdrawal_total'],
            'start_date' => $preview_result['start_date'],
            'end_date' => $preview_result['end_date'],
            'created_at' => time(),
        );
        $preview_json = wp_json_encode( $preview, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        if ( ! is_string( $preview_json ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'ساخت پیش‌نمایش صورت‌حساب ناموفق بود.', 'error' );
        }
        if ( function_exists( 'gzcompress' ) ) {
            $compressed_preview = gzcompress( $preview_json, 6 );
            $stored_preview = false !== $compressed_preview
                ? array( 'encoding' => 'gz', 'payload' => base64_encode( $compressed_preview ) )
                : array( 'encoding' => 'json', 'payload' => $preview_json );
        } else {
            $stored_preview = array( 'encoding' => 'json', 'payload' => $preview_json );
        }
        set_transient( $this->bank_statement_preview_key( $token ), $stored_preview, 15 * MINUTE_IN_SECONDS );
        wp_safe_redirect( add_query_arg( array( 'page' => 'wbsj-acc-reconciliation', 'preview' => $token ), admin_url( 'admin.php' ) ) );
        exit;
    }

    public function commit_bank_statement_import() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        $token = sanitize_key( $this->post_value( 'preview_token', '' ) );
        if ( ! preg_match( '/^[a-zA-Z0-9]{20,64}$/', $token ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'شناسه پیش‌نمایش معتبر نیست یا منقضی شده است.', 'error' );
        }
        check_admin_referer( 'wbsj_acc_commit_bank_statement_import_' . $token );
        $preview = get_transient( $this->bank_statement_preview_key( $token ) );
        if ( ! is_array( $preview ) || empty( $preview['treasury_account_id'] ) || ! isset( $preview['rows'] ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'پیش‌نمایش پیدا نشد یا زمان آن به پایان رسیده است؛ فایل را دوباره بارگذاری کنید.', 'error' );
        }
        $metadata = array(
            'file_name' => $preview['file_name'],
            'file_sha256' => $preview['file_sha256'],
            'opening_balance' => $preview['opening_balance'],
            'closing_balance' => $preview['closing_balance'],
            'total_rows' => $preview['total_rows'],
            'preview_errors' => $preview['errors'],
            'preview_duplicates' => $preview['duplicates'],
            'statement_deposit_total' => $preview['deposit_total'],
            'statement_withdrawal_total' => $preview['withdrawal_total'],
            'start_date' => $preview['start_date'],
            'end_date' => $preview['end_date'],
        );
        $result = WBSJ_ACC_Operations::import_bank_statement( absint( $preview['treasury_account_id'] ), $preview['rows'], $metadata );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', $result->get_error_message(), 'error' );
        }
        delete_transient( $this->bank_statement_preview_key( $token ) );
        $message = 'دسته #' . absint( $result['batch_id'] ) . ' ثبت شد؛ ردیف جدید: ' . absint( $result['inserted'] ) . '، ردیف تکراری نادیده گرفته‌شده: ' . absint( $result['duplicates'] ) . '، خطا: ' . count( $result['errors'] ) . '.';
        if ( 'variance' === $result['batch_status'] ) {
            $message .= ' اختلاف مانده صورت‌حساب: ' . $this->money( $result['balance_difference'] ) . '؛ بررسی حسابدار لازم است.';
        } elseif ( 'balanced' === $result['batch_status'] ) {
            $message .= ' مانده ابتدا و انتهای دوره با جمع گردش‌ها سازگار است.';
        }
        $this->redirect( 'wbsj-acc-reconciliation', $message, ( ! empty( $result['errors'] ) || 'variance' === $result['batch_status'] ) ? 'warning' : 'success' );
    }

    public function match_statement() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        $line_id = absint( $this->post_value( 'line_id' ) );
        check_admin_referer( 'wbsj_acc_match_statement_' . $line_id );
        $transaction_id = absint( $this->post_value( 'transaction_id', 0 ) );
        $result = WBSJ_ACC_Operations::match_statement_line( $line_id, $transaction_id );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', $result->get_error_message(), 'warning' );
        }
        $this->redirect( 'wbsj-acc-reconciliation', 'ردیف صورت‌حساب با تراکنش شماره ' . absint( $result ) . ' تطبیق داده شد.' );
    }

    public function unmatch_statement() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        $line_id = absint( $this->post_value( 'line_id' ) );
        check_admin_referer( 'wbsj_acc_unmatch_statement_' . $line_id );
        $result = WBSJ_ACC_Operations::unmatch_statement_line( $line_id, $this->post_value( 'note', '' ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-reconciliation', 'تطبیق قبلی لغو شد؛ گردش مالی حذف یا تغییر نکرد و سابقه عملیات ثبت شد.' );
    }

    public function correct_statement() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        $line_id = absint( $this->post_value( 'line_id' ) );
        check_admin_referer( 'wbsj_acc_correct_statement_' . $line_id );
        $result = WBSJ_ACC_Operations::correct_statement_line( $line_id, array(
            'date' => $this->post_value( 'date', '' ),
            'amount' => WBSJ_ACC_Currency::to_storage( $this->post_value( 'amount', '' ) ),
            'direction' => $this->post_value( 'direction', '' ),
            'reference' => $this->post_value( 'reference', '' ),
            'description' => $this->post_value( 'description', '' ),
        ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-reconciliation', 'اطلاعات ردیف اصلاح شد؛ مقادیر قبل و بعد در سوابق ممیزی ثبت شدند و دسته برای کنترل مجدد علامت‌گذاری شد.' );
    }

    public function auto_match_statements() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        $batch_id = absint( $this->post_value( 'batch_id', 0 ) );
        check_admin_referer( 'wbsj_acc_auto_match_statements_' . $batch_id );
        $treasury_id = absint( $this->post_value( 'treasury_account_id', 0 ) );
        $date_from = sanitize_text_field( $this->post_value( 'date_from', '' ) );
        $date_to = sanitize_text_field( $this->post_value( 'date_to', '' ) );
        $result = WBSJ_ACC_Operations::auto_match_statement_lines( $treasury_id, $batch_id, 250, $date_from, $date_to );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-reconciliation', $result->get_error_message(), 'error' );
        }
        $message = 'بررسی ' . absint( $result['checked'] ) . ' ردیف پایان یافت؛ تطبیق خودکار: ' . absint( $result['matched'] ) . '، مبهم: ' . absint( $result['ambiguous'] ) . '، اطمینان پایین: ' . absint( $result['low_confidence'] ) . '، بدون پیشنهاد: ' . absint( $result['not_found'] ) . '، خطا: ' . absint( $result['failed'] ) . '.';
        $this->redirect( 'wbsj-acc-reconciliation', $message, ( $result['ambiguous'] || $result['low_confidence'] || $result['not_found'] || $result['failed'] ) ? 'warning' : 'success' );
    }

    public function export_unmatched_statements() {
        $this->require_cap( 'wbsj_acc_reconciliation' );
        check_admin_referer( 'wbsj_acc_export_unmatched_statements' );
        global $wpdb;
        $treasury_id = absint( $this->post_value( 'treasury_account_id', 0 ) );
        $where = array( "s.status='unmatched'" );
        $params = array();
        if ( $treasury_id ) { $where[] = 's.treasury_account_id=%d'; $params[] = $treasury_id; }
        $date_from = sanitize_text_field( $this->post_value( 'date_from', '' ) );
        $date_to = sanitize_text_field( $this->post_value( 'date_to', '' ) );
        if ( '' !== $date_from ) {
            $normalized_from = WBSJ_ACC_Reports::normalize_date( $date_from );
            if ( ! $normalized_from ) { $this->redirect( 'wbsj-acc-reconciliation', 'تاریخ شروع خروجی CSV معتبر نیست.', 'error' ); }
            $where[] = 's.statement_date >= %s'; $params[] = $normalized_from;
        }
        if ( '' !== $date_to ) {
            $normalized_to = WBSJ_ACC_Reports::normalize_date( $date_to );
            if ( ! $normalized_to ) { $this->redirect( 'wbsj-acc-reconciliation', 'تاریخ پایان خروجی CSV معتبر نیست.', 'error' ); }
            $where[] = 's.statement_date <= %s'; $params[] = $normalized_to;
        }
        if ( isset( $normalized_from, $normalized_to ) && $normalized_from > $normalized_to ) {
            $this->redirect( 'wbsj-acc-reconciliation', 'تاریخ شروع خروجی CSV نباید بعد از تاریخ پایان باشد.', 'error' );
        }
        $sql = 'SELECT s.*,b.name AS bank_name FROM ' . WBSJ_ACC_Database::table( 'bank_statement_lines' ) . ' s LEFT JOIN ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' b ON b.id=s.treasury_account_id WHERE ' . implode( ' AND ', $where ) . ' ORDER BY s.statement_date ASC,s.id ASC LIMIT 10000';
        $rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="wbsj-acc-unmatched-bank-lines-' . gmdate( 'Ymd-His' ) . '.csv"' );
        header( 'X-Content-Type-Options: nosniff' );
        $output = fopen( 'php://output', 'w' );
        fwrite( $output, "\xEF\xBB\xBF" );
        fputcsv( $output, array( 'bank', 'date', 'direction', 'amount_rial', 'reference', 'description', 'batch_id', 'source_row' ) );
        $safe_csv_cell = static function ( $value ) {
            $value = (string) $value;
            return preg_match( '/^[\x00-\x20]*[=+@\-]/u', $value ) ? "'" . $value : $value;
        };
        foreach ( (array) $rows as $row ) {
            fputcsv( $output, array_map( $safe_csv_cell, array( $row->bank_name, $row->statement_date, $row->direction, $row->amount, $row->reference, $row->description, $row->batch_id, $row->source_row ) ) );
        }
        fclose( $output );
        exit;
    }

    public function save_product() {
        $this->require_cap( 'wbsj_acc_manage_products' );
        check_admin_referer( 'wbsj_acc_save_product' );
        $data = WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) );
        $product_id = absint( $data['product_id'] ?? 0 );
        if ( ! $this->user_can( 'wbsj_acc_view_purchase_price' ) ) {
            if ( $product_id ) {
                global $wpdb;
                $existing_purchase_price = $wpdb->get_var( $wpdb->prepare(
                    'SELECT purchase_price FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d',
                    $product_id
                ) );
                if ( null === $existing_purchase_price ) {
                    $this->redirect( 'wbsj-acc-products', 'کالای موردنظر پیدا نشد.', 'error' );
                }
                $data['purchase_price'] = (int) $existing_purchase_price;
            } else {
                $data['purchase_price'] = 0;
            }
        }
        $result = WBSJ_ACC_Services::save_product( $data, $product_id );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-products', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-products', $product_id ? 'تغییرات کالا با موفقیت ذخیره شد.' : 'کالا با موفقیت ثبت شد.' );
    }

    public function adjust_product_stock() {
        $this->require_cap( 'wbsj_acc_manage_stock_documents' );
        $product_id = absint( $this->post_value( 'product_id', 0 ) );
        check_admin_referer( 'wbsj_acc_adjust_product_stock_' . $product_id );

        $return_to_product = static function ( $message, $type = 'success' ) use ( $product_id ) {
            $url = add_query_arg(
                array(
                    'page' => 'wbsj-acc-products',
                    'edit' => $product_id,
                    'wbsj_notice' => rawurlencode( $message ),
                    'wbsj_type' => $type,
                ),
                admin_url( 'admin.php' )
            );
            wp_safe_redirect( $url );
            exit;
        };

        if ( ! $product_id ) {
            $this->redirect( 'wbsj-acc-products', 'شناسه کالا معتبر نیست.', 'error' );
        }

        global $wpdb;
        $product = $wpdb->get_row( $wpdb->prepare(
            'SELECT id,name,unit,track_stock,is_service,is_bundle,purchase_price FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s',
            $product_id,
            'active'
        ) );
        if ( ! $product || empty( $product->track_stock ) || ! empty( $product->is_service ) || ! empty( $product->is_bundle ) ) {
            $return_to_product( 'این کالا فعال نیست یا امکان کنترل موجودی مستقل برای آن وجود ندارد.', 'error' );
        }

        $warehouse_id = absint( $this->post_value( 'warehouse_id', 0 ) );
        $mode_value = $this->post_value( 'stock_mode', 'add' );
        $mode = is_scalar( $mode_value ) ? sanitize_key( (string) $mode_value ) : 'add';
        if ( ! $warehouse_id || ! in_array( $mode, array( 'add', 'set' ), true ) ) {
            $return_to_product( 'انبار یا نوع تغییر موجودی معتبر نیست.', 'error' );
        }

        $quantity_value = $this->post_value( 'quantity', '' );
        $quantity = is_scalar( $quantity_value ) ? trim( (string) $quantity_value ) : '';
        $quantity = strtr( $quantity, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ) );
        $quantity = str_replace( array( '٬', '٫', ',' ), array( '', '.', '.' ), $quantity );
        $quantity = preg_replace( '/\s+/', '', $quantity );
        if ( 0 === strpos( $quantity, '.' ) ) {
            $quantity = '0' . $quantity;
        }
        if ( '.' === substr( $quantity, -1 ) ) {
            $quantity = substr( $quantity, 0, -1 );
        }
        if ( ! preg_match( '/^\d+(?:\.\d{1,3})?$/', $quantity ) || ( 'add' === $mode && (float) $quantity <= 0 ) ) {
            $return_to_product( 'مقدار موجودی معتبر نیست. عدد صحیح یا اعشاری با حداکثر سه رقم اعشار وارد کنید؛ مقدار افزودن باید بیشتر از صفر باشد.', 'error' );
        }

        $note_value = $this->post_value( 'stock_note', '' );
        $note = is_scalar( $note_value ) ? sanitize_textarea_field( (string) $note_value ) : '';
        if ( '' === $note ) {
            $note = 'ثبت موجودی از صفحه ویرایش کالا: ' . $product->name;
        } else {
            $note = 'ویرایش موجودی کالا ' . $product->name . ' — ' . $note;
        }

        $document = array(
            'document_type' => 'add' === $mode ? 'receipt' : 'count',
            'warehouse_id' => $warehouse_id,
            'document_date' => current_time( 'Y-m-d' ),
            'note' => $note,
        );
        $unit_cost = $this->user_can( 'wbsj_acc_view_purchase_price' ) ? absint( $product->purchase_price ) : 0;
        $result = WBSJ_ACC_Inventory::create_document(
            $document,
            array(
                array(
                    'product_id' => $product_id,
                    'quantity' => $quantity,
                    'unit_cost' => $unit_cost,
                ),
            )
        );
        if ( is_wp_error( $result ) ) {
            $return_to_product( $result->get_error_message(), 'error' );
        }

        $doc_no = $wpdb->get_var( $wpdb->prepare( 'SELECT document_no FROM ' . WBSJ_ACC_Database::table( 'stock_documents' ) . ' WHERE id=%d', absint( $result ) ) );
        $success_message = ( 'add' === $mode ? 'مقدار ' . $quantity . ' ' . $product->unit . ' به موجودی انبار اضافه شد.' : 'موجودی نهایی انبار روی ' . $quantity . ' ' . $product->unit . ' تنظیم شد.' );
        if ( $doc_no ) {
            $success_message .= ' شماره سند: ' . $doc_no;
        }
        $return_to_product( $success_message, 'success' );
    }

    public function save_product_category() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        check_admin_referer( 'wbsj_acc_save_product_category' );
        $result = WBSJ_ACC_Product_Catalog::save_category( wp_unslash( $_POST ) );
        $this->redirect( 'wbsj-acc-product-catalog', is_wp_error( $result ) ? $result->get_error_message() : 'دسته‌بندی با موفقیت ثبت شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function save_product_unit() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        check_admin_referer( 'wbsj_acc_save_product_unit' );
        $data = wp_unslash( $_POST ); $product_id = absint( $data['product_id'] ?? 0 );
        $result = WBSJ_ACC_Product_Catalog::save_unit( $data );
        $this->redirect_catalog( $product_id, is_wp_error( $result ) ? $result->get_error_message() : 'واحد و ضریب تبدیل ثبت شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function save_product_barcode() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        check_admin_referer( 'wbsj_acc_save_product_barcode' );
        $data = wp_unslash( $_POST ); $product_id = absint( $data['product_id'] ?? 0 );
        $result = WBSJ_ACC_Product_Catalog::save_barcode( $data );
        $this->redirect_catalog( $product_id, is_wp_error( $result ) ? $result->get_error_message() : 'بارکد ثبت شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function save_product_attributes() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        check_admin_referer( 'wbsj_acc_save_product_attributes' );
        $product_id = absint( $this->post_value( 'product_id', 0 ) );
        $attributes = isset( $_POST['attributes'] ) ? wp_unslash( $_POST['attributes'] ) : array();
        $result = WBSJ_ACC_Product_Catalog::save_attributes( $product_id, $attributes );
        $this->redirect_catalog( $product_id, is_wp_error( $result ) ? $result->get_error_message() : 'مشخصات فنی ذخیره شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function save_product_serial() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        check_admin_referer( 'wbsj_acc_save_product_serial' );
        $data = wp_unslash( $_POST ); $product_id = absint( $data['product_id'] ?? 0 );
        $result = WBSJ_ACC_Product_Catalog::save_serial( $data );
        $this->redirect_catalog( $product_id, is_wp_error( $result ) ? $result->get_error_message() : 'شماره سریال و اطلاعات گارانتی ثبت شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function update_product_serial_status() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        $serial_id = absint( $this->post_value( 'serial_id', 0 ) );
        check_admin_referer( 'wbsj_acc_update_product_serial_status_' . $serial_id );
        $product_id = absint( $this->post_value( 'product_id', 0 ) );
        $result = WBSJ_ACC_Product_Catalog::update_serial_status( $serial_id, $this->post_value( 'status' ) );
        $this->redirect_catalog( $product_id, is_wp_error( $result ) ? $result->get_error_message() : 'وضعیت سریال به‌روزرسانی شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function save_bundle_item() {
        $this->require_cap( 'wbsj_acc_catalog_manage' );
        check_admin_referer( 'wbsj_acc_save_bundle_item' );
        $data = wp_unslash( $_POST ); $product_id = absint( $data['bundle_product_id'] ?? 0 );
        $result = WBSJ_ACC_Product_Catalog::save_bundle_item( $data );
        $this->redirect_catalog( $product_id, is_wp_error( $result ) ? $result->get_error_message() : 'جزء کالای ترکیبی ثبت شد.', is_wp_error( $result ) ? 'error' : 'success' );
    }

    public function save_warehouse() {
        $this->require_cap( 'wbsj_acc_manage_stock_documents' );
        check_admin_referer( 'wbsj_acc_save_warehouse' );
        $result = WBSJ_ACC_Services::save_warehouse( wp_unslash( $_POST ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-warehouses', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-warehouses', 'انبار با موفقیت ثبت شد.' );
    }



    public function send_invoice_telegram() {
        $id = absint( $this->post_value( 'invoice_id', 0 ) );
        check_admin_referer( 'wbsj_acc_send_invoice_telegram_' . $id );
        $this->require_cap( 'wbsj_acc_view_sales' );
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT status,type FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $id ) );
        if ( ! $invoice || 'sale' !== $invoice->type || 'issued' !== $invoice->status ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'wbsj-acc-invoices', 'view' => $id, 'wbsj_notice' => rawurlencode( 'فقط فاکتور فروش قطعی قابل ارسال است.' ), 'wbsj_type' => 'error' ), admin_url( 'admin.php' ) ) ); exit;
        }
        $result = WBSJ_ACC_Telegram::instance()->send_invoice_link_to_telegram( $id );
        if ( is_wp_error( $result ) ) {
            wp_safe_redirect( add_query_arg( array( 'page' => 'wbsj-acc-invoices', 'view' => $id, 'wbsj_notice' => rawurlencode( $result->get_error_message() ), 'wbsj_type' => 'error' ), admin_url( 'admin.php' ) ) ); exit;
        }
        WBSJ_ACC_Services::log( 'telegram_invoice_sent', 'invoice', $id, 'لینک امن فاکتور برای ارسال در تلگرام در صف قرار گرفت.' );
        wp_safe_redirect( add_query_arg( array( 'page' => 'wbsj-acc-invoices', 'view' => $id, 'wbsj_notice' => rawurlencode( 'لینک امن فاکتور در صف ارسال تلگرام قرار گرفت.' ) ), admin_url( 'admin.php' ) ) ); exit;
    }

    public function delete_draft_invoice() {
        $id = absint( $this->post_value( 'invoice_id', 0 ) );
        check_admin_referer( 'wbsj_acc_delete_draft_invoice_' . $id );
        global $wpdb;
        $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $id ) );
        if ( ! $invoice || 'draft' !== $invoice->status ) {
            wp_die( esc_html__( 'فقط فاکتور پیش‌نویس قابل حذف است؛ فاکتور قطعی باید از مسیر اصلاحی مدیریت شود.', 'wbsj-acc' ), 400 );
        }
        $this->require_cap( in_array( $invoice->type, array( 'purchase', 'service' ), true ) ? 'wbsj_acc_edit_purchases' : 'wbsj_acc_edit_sales' );
        $started = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $started ) ) { $this->redirect( 'service' === $invoice->type ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices', $started->get_error_message(), 'error' ); }
        $wpdb->delete( WBSJ_ACC_Database::table( 'invoice_items' ), array( 'invoice_id' => $id ) );
        $deleted = $wpdb->delete( WBSJ_ACC_Database::table( 'invoices' ), array( 'id' => $id, 'status' => 'draft' ) );
        if ( ! $deleted ) {
            WBSJ_ACC_Database::rollback_transaction();
            $this->redirect( 'service' === $invoice->type ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices', 'حذف پیش‌نویس انجام نشد.', 'error' );
        }
        WBSJ_ACC_Database::commit_transaction();
        WBSJ_ACC_Services::log( 'invoice_draft_deleted', 'invoice', $id, $invoice->invoice_no );
        $this->redirect( 'service' === $invoice->type ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices', 'پیش‌نویس فاکتور حذف شد.' );
    }

    public function archive_product() {
        $id = absint( $this->post_value( 'product_id', 0 ) );
        check_admin_referer( 'wbsj_acc_archive_product_' . $id );
        $this->require_cap( 'wbsj_acc_manage_products' );
        global $wpdb;
        $product = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s', $id, 'active' ) );
        if ( ! $product ) { $this->redirect( 'wbsj-acc-products', 'کالا پیدا نشد.', 'error' ); }
        $qty = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(quantity),0) FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE product_id=%d', $id ) );
        $reserved = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(GREATEST(0,quantity_milli-fulfilled_milli)),0) FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . ' WHERE product_id=%d AND status=%s', $id, 'active' ) );
        if ( abs( $qty ) > 0.0005 || $reserved > 0 ) {
            $this->redirect( 'wbsj-acc-products', 'این کالا موجودی یا رزرو فعال دارد؛ ابتدا موجودی را با سند خروج/اصلاح موجودی صفر کنید.', 'error' );
        }
        $updated = $wpdb->update( WBSJ_ACC_Database::table( 'products' ), array( 'status' => 'archived', 'updated_at' => current_time( 'mysql' ) ), array( 'id' => $id, 'status' => 'active' ) );
        if ( false === $updated ) { $this->redirect( 'wbsj-acc-products', 'غیرفعال‌سازی کالا انجام نشد.', 'error' ); }
        WBSJ_ACC_Services::log( 'product_archived', 'product', $id, $product->name );
        $this->redirect( 'wbsj-acc-products', 'کالا از فهرست فعال خارج شد؛ سوابق آن حفظ شده است.' );
    }

    public function save_invoice() {
        $posted_type = sanitize_key( $this->post_value( 'type', 'sale' ) );
        if ( ! in_array( $posted_type, array( 'sale', 'purchase', 'service' ), true ) ) { $posted_type = 'sale'; }
        $posted_invoice_id = absint( $this->post_value( 'invoice_id', 0 ) );
        if ( $posted_invoice_id ) {
            global $wpdb;
            $stored_type = $wpdb->get_var( $wpdb->prepare(
                'SELECT type FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d AND status=%s',
                $posted_invoice_id,
                'draft'
            ) );
            if ( ! in_array( $stored_type, array( 'sale', 'purchase', 'service' ), true ) ) {
                wp_die( esc_html__( 'فاکتور پیش‌نویس معتبر برای ویرایش پیدا نشد.', 'wbsj-acc' ), 404 );
            }
            $posted_type = $stored_type;
        }
        $required_invoice_cap = $posted_invoice_id
            ? ( in_array( $posted_type, array( 'purchase', 'service' ), true ) ? 'wbsj_acc_edit_purchases' : 'wbsj_acc_edit_sales' )
            : ( in_array( $posted_type, array( 'purchase', 'service' ), true ) ? 'wbsj_acc_create_purchases' : 'wbsj_acc_create_sales' );
        $this->require_cap( $required_invoice_cap );
        check_admin_referer( 'wbsj_acc_save_invoice' );
        $data = WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) );
        $data['type'] = $posted_type;
        $items = isset( $data['items'] ) && is_array( $data['items'] ) ? $data['items'] : array();
        $result = WBSJ_ACC_Services::save_invoice( $data, $items, $posted_invoice_id );
        if ( is_wp_error( $result ) ) {
            $error_url = add_query_arg( array(
                'page' => 'wbsj-acc-new-invoice',
                'type' => $posted_type,
                'edit' => $posted_invoice_id ? $posted_invoice_id : null,
                'wbsj_notice' => rawurlencode( $result->get_error_message() ),
                'wbsj_type' => 'error',
            ), admin_url( 'admin.php' ) );
            wp_safe_redirect( $error_url );
            exit;
        }
        $invoice_list_page = ( 'service' === $posted_type ) ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices';
        wp_safe_redirect( admin_url( 'admin.php?page=' . $invoice_list_page . '&view=' . absint( $result ) . '&wbsj_notice=' . rawurlencode( 'پیش‌نویس فاکتور ذخیره شد.' ) ) );
        exit;
    }

    public function issue_invoice() {
        $id = absint( $this->post_value( 'invoice_id', 0 ) );
        check_admin_referer( 'wbsj_acc_issue_invoice_' . $id );
        global $wpdb;
        $invoice_type = $wpdb->get_var( $wpdb->prepare( 'SELECT type FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d', $id ) );
        if ( ! in_array( $invoice_type, array( 'sale', 'purchase', 'service' ), true ) ) {
            wp_die( esc_html__( 'نوع فاکتور معتبر نیست.', 'wbsj-acc' ), 400 );
        }
        $required_cap = in_array( $invoice_type, array( 'purchase', 'service' ), true ) ? 'wbsj_acc_issue_purchases' : 'wbsj_acc_issue_sales';
        $this->require_cap( $required_cap );
        $manual_item_decisions = isset( $_POST['manual_item_decisions'] ) && is_array( $_POST['manual_item_decisions'] ) ? wp_unslash( $_POST['manual_item_decisions'] ) : array();
        $result = WBSJ_ACC_Services::issue_invoice( $id, $manual_item_decisions );
        $invoice_list_page = ( 'service' === $invoice_type ) ? 'wbsj-acc-service-invoices' : 'wbsj-acc-invoices';
        if ( is_wp_error( $result ) ) { $this->redirect( $invoice_list_page, $result->get_error_message(), 'error' ); }
        wp_safe_redirect( admin_url( 'admin.php?page=' . $invoice_list_page . '&view=' . $id . '&wbsj_notice=' . rawurlencode( 'فاکتور با موفقیت قطعی شد.' ) ) );
        exit;
    }

    public function add_payment() {
        $this->require_cap( 'wbsj_acc_create_payment' );
        check_admin_referer( 'wbsj_acc_add_payment' );
        $invoice_id = absint( $this->post_value( 'invoice_id', 0 ) );
        global $wpdb;
        $invoice_type = $wpdb->get_var( $wpdb->prepare(
            'SELECT type FROM ' . WBSJ_ACC_Database::table( 'invoices' ) . ' WHERE id=%d AND status=%s',
            $invoice_id,
            'issued'
        ) );
        if ( 'sale' === $invoice_type && ! $this->user_can( 'wbsj_acc_view_customer_debt' ) && ! $this->user_can( 'wbsj_acc_view_sales' ) ) {
            wp_die( esc_html__( 'اجازه ثبت دریافت برای این فاکتور را ندارید.', 'wbsj-acc' ), 403 );
        }
        if ( in_array( $invoice_type, array( 'purchase', 'service' ), true ) && ! $this->user_can( 'wbsj_acc_view_purchases' ) ) {
            wp_die( esc_html__( 'اجازه ثبت پرداخت برای این فاکتور را ندارید.', 'wbsj-acc' ), 403 );
        }
        if ( ! in_array( $invoice_type, array( 'sale', 'purchase', 'service' ), true ) ) {
            wp_die( esc_html__( 'فاکتور انتخاب‌شده معتبر نیست.', 'wbsj-acc' ), 400 );
        }
        $result = WBSJ_ACC_Services::add_payment( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-payments', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-payments', 'تراکنش با موفقیت ثبت شد.' );
    }

    public function add_expense() {
        $this->require_cap( 'wbsj_acc_create_expense' );
        check_admin_referer( 'wbsj_acc_add_expense' );
        $result = WBSJ_ACC_Services::add_expense( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-expenses', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-expenses', 'هزینه با موفقیت ثبت شد.' );
    }

    public function adjust_stock() {
        $this->require_cap( 'wbsj_acc_adjust_stock' );
        check_admin_referer( 'wbsj_acc_adjust_stock' );
        $result = WBSJ_ACC_Services::adjust_stock( wp_unslash( $_POST ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-products', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-products', 'اصلاح موجودی و گردش انبار ثبت شد.' );
    }

    public function save_settings() {
        $this->require_cap( 'wbsj_acc_settings' );
        check_admin_referer( 'wbsj_acc_save_settings' );

        // A direct file-upload fallback keeps logo setup usable even when the Media modal is blocked.
        $submitted_logo_id = absint( $this->post_value( 'invoice_logo_id', 0 ) );
        if ( isset( $_FILES['invoice_logo_upload'] ) && is_array( $_FILES['invoice_logo_upload'] ) ) {
            $logo_file = $_FILES['invoice_logo_upload'];
            $logo_error = isset( $logo_file['error'] ) ? (int) $logo_file['error'] : UPLOAD_ERR_NO_FILE;
            if ( UPLOAD_ERR_NO_FILE !== $logo_error ) {
                if ( ! current_user_can( 'upload_files' ) ) {
                    $this->redirect( 'wbsj-acc-settings', 'برای بارگذاری لوگو، دسترسی بارگذاری پرونده در وردپرس لازم است.', 'error' );
                }
                if ( UPLOAD_ERR_OK !== $logo_error ) {
                    $this->redirect( 'wbsj-acc-settings', 'بارگذاری لوگو کامل نشد. حجم فایل و محدودیت آپلود هاست را بررسی کنید.', 'error' );
                }
                require_once ABSPATH . 'wp-admin/includes/file.php';
                require_once ABSPATH . 'wp-admin/includes/media.php';
                require_once ABSPATH . 'wp-admin/includes/image.php';
                $uploaded_logo_id = media_handle_upload( 'invoice_logo_upload', 0 );
                if ( is_wp_error( $uploaded_logo_id ) ) {
                    $this->redirect( 'wbsj-acc-settings', 'بارگذاری لوگو ناموفق بود: ' . $uploaded_logo_id->get_error_message(), 'error' );
                }
                if ( ! wp_attachment_is_image( $uploaded_logo_id ) ) {
                    wp_delete_attachment( $uploaded_logo_id, true );
                    $this->redirect( 'wbsj-acc-settings', 'فایل انتخاب‌شده تصویر معتبر نیست. لطفاً PNG، JPG، GIF یا WebP بارگذاری کنید.', 'error' );
                }
                $submitted_logo_id = absint( $uploaded_logo_id );
            }
        }

        $settings = array(
            'business_name' => sanitize_text_field( $this->post_value( 'business_name' ) ),
            'business_phone' => sanitize_text_field( $this->post_value( 'business_phone' ) ),
            'business_address' => sanitize_textarea_field( $this->post_value( 'business_address' ) ),
            'business_national_id' => sanitize_text_field( $this->post_value( 'business_national_id' ) ),
            'business_economic_code' => sanitize_text_field( $this->post_value( 'business_economic_code' ) ),
            'business_postal_code' => sanitize_text_field( $this->post_value( 'business_postal_code' ) ),
            'invoice_template' => WBSJ_ACC_Invoice_Templates::is_valid( $this->post_value( 'invoice_template', 'classic' ) ) ? sanitize_key( $this->post_value( 'invoice_template', 'classic' ) ) : 'classic',
            'invoice_logo_id' => ( $submitted_logo_id && wp_attachment_is_image( $submitted_logo_id ) ) ? $submitted_logo_id : 0,
            'invoice_logo_size' => in_array( sanitize_key( $this->post_value( 'invoice_logo_size', 'medium' ) ), array( 'small', 'medium', 'large' ), true ) ? sanitize_key( $this->post_value( 'invoice_logo_size', 'medium' ) ) : 'medium',
            'invoice_font' => sanitize_text_field( $this->post_value( 'invoice_font', 'Tahoma' ) ),
            'invoice_font_size' => min( 16, max( 9, absint( $this->post_value( 'invoice_font_size', 11 ) ) ) ),
            'invoice_paper_size' => in_array( strtoupper( sanitize_text_field( $this->post_value( 'invoice_paper_size', 'A4' ) ) ), array( 'A4', 'A5' ), true ) ? strtoupper( sanitize_text_field( $this->post_value( 'invoice_paper_size', 'A4' ) ) ) : 'A4',
            'invoice_orientation' => in_array( sanitize_key( $this->post_value( 'invoice_orientation', 'portrait' ) ), array( 'portrait', 'landscape' ), true ) ? sanitize_key( $this->post_value( 'invoice_orientation', 'portrait' ) ) : 'portrait',
            'currency' => in_array( sanitize_text_field( $this->post_value( 'currency', 'ریال' ) ), array( 'تومان', 'toman' ), true ) ? 'تومان' : 'ریال',
            'allow_negative_stock' => empty( $_POST['allow_negative_stock'] ) ? 0 : 1,
        );
        update_option( 'wbsj_acc_settings', $settings, false );
        WBSJ_ACC_Services::log( 'settings_updated', 'settings', 0, 'تنظیمات عمومی تغییر کرد.' );
        $this->redirect( 'wbsj-acc-settings', 'تنظیمات ذخیره شد.' );
    }

    private function finance_account_options( $selected = 0 ) {
        $accounts = WBSJ_ACC_Finance::accounts();
        foreach ( $accounts as $account ) {
            echo '<option value="' . absint( $account->id ) . '"' . selected( $selected, $account->id, false ) . '>' . esc_html( $account->code . ' - ' . $account->name ) . '</option>';
        }
    }

    private function finance_treasury_options( $selected = 0 ) {
        foreach ( WBSJ_ACC_Finance::treasury_accounts() as $account ) {
            echo '<option value="' . absint( $account->id ) . '"' . selected( $selected, $account->id, false ) . '>' . esc_html( ( 'bank' === $account->account_type ? 'بانک: ' : 'صندوق: ' ) . $account->name ) . '</option>';
        }
    }

    public function finance_chart() {
        $this->require_cap( 'wbsj_acc_manage_accounting' );
        global $wpdb;
        $this->header( 'کدینگ حساب‌ها', 'ساختار حساب‌های گروه، کل، معین و تفصیلی' );
        $accounts = WBSJ_ACC_Finance::accounts();
        echo '<div class="wbsj-acc-grid"><section class="wbsj-acc-panel"><h2>تعریف حساب جدید</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_save_account' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_save_account"><div class="wbsj-acc-form-grid"><label>کد حساب<input name="code" required maxlength="30"></label><label>عنوان حساب<input name="name" required></label><label>ماهیت<select name="account_type"><option value="asset">دارایی</option><option value="liability">بدهی</option><option value="equity">حقوق مالکانه</option><option value="revenue">درآمد</option><option value="expense">هزینه</option></select></label><label>حساب بالادستی<select name="parent_id"><option value="0">بدون والد / گروه اصلی</option>';
        $this->finance_account_options();
        echo '</select></label></div><p><button class="button button-primary">ثبت حساب</button></p></form></section>';
        echo '<section class="wbsj-acc-panel"><h2>راهنمای ساختار کدینگ</h2><p>سطح حساب بر اساس حساب بالادستی تعیین می‌شود. حداکثر چهار سطح قابل تعریف است.</p><p>ماهیت حساب برای محاسبه مانده بدهکار یا بستانکار نگهداری می‌شود. اسناد قطعی به‌صورت مستقیم حذف نمی‌شوند.</p></section></div>';
        echo '<section class="wbsj-acc-panel"><h2>فهرست حساب‌ها</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>کد</th><th>عنوان</th><th>سطح</th><th>ماهیت</th><th>مانده طبیعی</th><th>وضعیت</th></tr></thead><tbody>';
        foreach ( $accounts as $account ) {
            $type_names = array( 'asset' => 'دارایی', 'liability' => 'بدهی', 'equity' => 'حقوق مالکانه', 'revenue' => 'درآمد', 'expense' => 'هزینه' );
            echo '<tr><td>' . esc_html( $account->code ) . '</td><td>' . str_repeat( '— ', max( 0, (int) $account->level - 1 ) ) . esc_html( $account->name ) . '</td><td>' . esc_html( $account->level ) . '</td><td>' . esc_html( $type_names[ $account->account_type ] ?? $account->account_type ) . '</td><td>' . esc_html( 'debit' === $account->normal_balance ? 'بدهکار' : 'بستانکار' ) . '</td><td>' . esc_html( $account->status ) . '</td></tr>';
        }
        echo '</tbody></table></div></section>';
        $this->footer();
    }

    public function finance_journals() {
        $this->require_cap( 'wbsj_acc_manage_accounting' );
        global $wpdb;
        $this->header( 'اسناد حسابداری', 'ثبت سند دستی با کنترل تراز بدهکار و بستانکار' );
        $accounts = WBSJ_ACC_Finance::accounts();
        echo '<section class="wbsj-acc-panel"><h2>ثبت سند جدید</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_post_journal' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_post_journal"><div class="wbsj-acc-form-grid">';
        $this->field( 'تاریخ سند (شمسی یا میلادی)', 'entry_date', $this->date_value(), 'date', true );
        echo '<label>شرح سند<input name="description" required></label></div><div class="wbsj-acc-table-wrap"><table class="widefat"><thead><tr><th>حساب</th><th>بدهکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>بستانکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>شرح ردیف</th></tr></thead><tbody>';
        for ( $i = 0; $i < 6; $i++ ) {
            echo '<tr><td><select name="lines[' . $i . '][account_id]"><option value="">انتخاب حساب</option>';
            $this->finance_account_options();
            echo '</select></td><td><input type="number" min="0" step="any" name="lines[' . $i . '][debit]" placeholder="0"></td><td><input type="number" min="0" step="any" name="lines[' . $i . '][credit]" placeholder="0"></td><td><input name="lines[' . $i . '][description]"></td></tr>';
        }
        echo '</tbody></table></div><p><button class="button button-primary">ثبت و قطعی‌سازی سند</button></p><p class="description">سند فقط در صورت تراز بودن و معتبر بودن همه حساب‌ها ثبت می‌شود. پس از ثبت، حذف مستقیم سند امکان‌پذیر نیست.</p></form></section>';
        $entries = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'journal_entries' ) . ' ORDER BY id DESC LIMIT 50' );
        echo '<section class="wbsj-acc-panel"><h2>آخرین اسناد</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>شماره</th><th>تاریخ</th><th>شرح</th><th>منبع</th><th>وضعیت</th></tr></thead><tbody>';
        foreach ( $entries as $entry ) {
            echo '<tr><td>' . esc_html( $entry->entry_no ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $entry->entry_date ) ) . '</td><td>' . esc_html( $entry->description ) . '</td><td>' . esc_html( $entry->source_type ) . '</td><td>' . esc_html( $entry->status ) . '</td></tr>';
        }
        if ( empty( $entries ) ) { echo '<tr><td colspan="5">هنوز سندی ثبت نشده است.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $this->footer();
    }

    public function finance_trial_balance() {
        $this->require_cap( 'wbsj_acc_view_accounting' );
        global $wpdb;
        $from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '';
        $to = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : '';
        $this->header( 'تراز آزمایشی و دفاتر', 'گزارش گردش بدهکار و بستانکار حساب‌ها' );
        echo '<section class="wbsj-acc-panel"><form method="get"><input type="hidden" name="page" value="wbsj-acc-trial-balance"><div class="wbsj-acc-form-grid">';
        $this->field( 'از تاریخ (شمسی یا میلادی)', 'from', WBSJ_ACC_Reports::format_date( $from ), 'date' );
        $this->field( 'تا تاریخ (شمسی یا میلادی)', 'to', WBSJ_ACC_Reports::format_date( $to ), 'date' );
        echo '</div><p><button class="button button-primary">اعمال فیلتر</button></p></form></section>';
        $rows = WBSJ_ACC_Finance::trial_balance( $from, $to );
        $sum_debit = 0;
        $sum_credit = 0;
        echo '<section class="wbsj-acc-panel"><h2>تراز آزمایشی</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>کد</th><th>حساب</th><th>بدهکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>بستانکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>مانده (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th></tr></thead><tbody>';
        foreach ( $rows as $row ) {
            $debit = (int) $row->debit_total;
            $credit = (int) $row->credit_total;
            $sum_debit += $debit;
            $sum_credit += $credit;
            $balance = $debit - $credit;
            echo '<tr><td>' . esc_html( $row->code ) . '</td><td><a href="' . esc_url( add_query_arg( array( 'page' => 'wbsj-acc-trial-balance', 'account_id' => $row->id, 'from' => $from, 'to' => $to ), admin_url( 'admin.php' ) ) ) . '">' . esc_html( $row->name ) . '</a></td><td>' . esc_html( WBSJ_ACC_Currency::format( $debit, false ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( $credit, false ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( abs( $balance ), false ) . ( $balance > 0 ? ' بدهکار' : ( $balance < 0 ? ' بستانکار' : '' ) ) ) . '</td></tr>';
        }
        echo '<tr><th colspan="2">جمع</th><th>' . esc_html( WBSJ_ACC_Currency::format( $sum_debit, false ) ) . '</th><th>' . esc_html( WBSJ_ACC_Currency::format( $sum_credit, false ) ) . '</th><th>' . esc_html( $sum_debit === $sum_credit ? 'تراز' : 'اختلاف: ' . WBSJ_ACC_Currency::format( abs( $sum_debit - $sum_credit ), false ) ) . '</th></tr></tbody></table></div></section>';
        $summary = WBSJ_ACC_Finance::financial_summary( $from, $to );
        echo '<section class="wbsj-acc-panel"><h2>خلاصه صورت‌های مالی</h2><div class="wbsj-acc-grid wbsj-acc-kpis">';
        $this->metric( 'جمع دارایی‌ها تا تاریخ پایان', $this->money( $summary['assets'] ), $to ?: 'کل دوره‌ها', 'blue' );
        $this->metric( 'جمع بدهی‌ها', $this->money( $summary['liabilities'] ), 'مانده دفتری', 'orange' );
        $this->metric( 'حقوق مالکانه', $this->money( $summary['equity'] ), 'مانده دفتری', 'violet' );
        $this->metric( 'درآمد دوره', $this->money( $summary['revenue'] ), $from . ' تا ' . $to, 'green' );
        $this->metric( 'هزینه دوره', $this->money( $summary['expenses'] ), $from . ' تا ' . $to, 'rose' );
        $this->metric( 'سود / زیان محاسباتی', $this->money( $summary['net_profit'] ), 'درآمد منهای هزینه', 'slate' );
        $this->metric( 'خالص گردش صندوق و بانک', $this->money( $summary['cash_movement'] ), $from . ' تا ' . $to, 'blue' );
        echo '</div><p><strong>کنترل تراز:</strong> ' . esc_html( WBSJ_ACC_Currency::format( abs( (int) $summary['balance_check'] ), false ) ) . ' ' . esc_html( WBSJ_ACC_Currency::label() ) . ' اختلاف در معادله دارایی = بدهی + حقوق مالکانه + سود/زیان محاسبه‌شده.</p><p class="description">این خلاصه بر اساس گردش اسناد ثبت‌شده محاسبه می‌شود. طبقه‌بندی نهایی صورت‌های مالی به تکمیل کدینگ و ثبت افتتاحیه/اختتامیه وابسته است.</p></section>';
        $account_id = isset( $_GET['account_id'] ) ? absint( $_GET['account_id'] ) : 0;
        if ( $account_id ) {
            $ledger = WBSJ_ACC_Finance::account_ledger( $account_id, $from, $to );
            if ( ! is_wp_error( $ledger ) ) {
                echo '<section class="wbsj-acc-panel"><h2>دفتر معین: ' . esc_html( $ledger['account']->code . ' - ' . $ledger['account']->name ) . '</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>تاریخ</th><th>شماره سند</th><th>شرح</th><th>بدهکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>بستانکار (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th><th>مانده جاری (' . esc_html( WBSJ_ACC_Currency::label() ) . ')</th></tr></thead><tbody>';
                foreach ( $ledger['rows'] as $line ) {
                    echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $line->entry_date ) ) . '</td><td>' . esc_html( $line->entry_no ) . '</td><td>' . esc_html( $line->line_description ?: $line->description ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( (int) $line->debit, false ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( (int) $line->credit, false ) ) . '</td><td>' . esc_html( WBSJ_ACC_Currency::format( abs( (int) $line->running_balance ), false ) . ( (int) $line->running_balance > 0 ? ' بدهکار' : ( (int) $line->running_balance < 0 ? ' بستانکار' : '' ) ) ) . '</td></tr>';
                }
                echo '</tbody></table></div></section>';
            }
        }
        $this->footer();
    }

    public function finance_treasury() {
        $this->require_cap( 'wbsj_acc_view_finance' );
        $this->require_cap( 'wbsj_acc_treasury' );
        global $wpdb;
        $this->header( 'صندوق و بانک', 'مدیریت حساب‌های نقدی، بانکی، دریافت، برداشت و انتقال داخلی' );
        $treasuries = WBSJ_ACC_Finance::treasury_accounts();
        echo '<div class="wbsj-acc-grid"><section class="wbsj-acc-panel"><h2>تعریف صندوق یا حساب بانکی</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_create_treasury' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_create_treasury"><div class="wbsj-acc-form-grid"><label>نوع حساب<select name="account_type"><option value="cash">صندوق</option><option value="bank">بانک</option></select></label><label>نام حساب<input name="name" required></label><label>کد حساب در کدینگ<input name="code" placeholder="مثلاً 1010" required></label><label>موجودی افتتاحیه (' . esc_html( WBSJ_ACC_Currency::label() ) . ')<input type="number" min="0" step="any" name="opening_balance" value="0"></label><label>نام بانک<input name="bank_name"></label><label>شماره حساب<input name="account_number"></label><label>شماره شبا<input name="iban" maxlength="40"></label><label>حساب بالادستی<select name="parent_id"><option value="0">بدون والد</option>';
        $default_parent = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'accounts' ) . ' WHERE code=%s', '1000' ) );
        $this->finance_account_options( $default_parent );
        echo '</select></label></div><p><button class="button button-primary">ایجاد حساب</button></p></form></section>';
        echo '<section class="wbsj-acc-panel"><h2>ثبت دریافت یا برداشت</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_treasury_transaction' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_treasury_transaction"><div class="wbsj-acc-form-grid"><label>صندوق / بانک<select name="treasury_id" required><option value="">انتخاب کنید</option>';
        $this->finance_treasury_options();
        echo '</select></label><label>نوع عملیات<select name="direction"><option value="deposit">واریز / دریافت</option><option value="withdraw">برداشت / پرداخت</option></select></label><label>حساب طرف مقابل<select name="offset_account_id" required><option value="">انتخاب حساب</option>';
        $this->finance_account_options();
        echo '</select></label><label>مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')<input type="number" min="1" step="any" name="amount" required></label>';
        $this->field( 'تاریخ (شمسی یا میلادی)', 'transaction_date', $this->date_value(), 'date', true );
        echo '<label>شماره پیگیری<input name="reference"></label><label>شرح<input name="description"></label></div><p><button class="button button-primary">ثبت تراکنش</button></p></form></section></div>';
        echo '<section class="wbsj-acc-panel"><h2>انتقال بین صندوق و بانک</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_transfer' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_transfer"><div class="wbsj-acc-form-grid"><label>حساب مبدأ<select name="from_id" required><option value="">انتخاب کنید</option>';
        $this->finance_treasury_options();
        echo '</select></label><label>حساب مقصد<select name="to_id" required><option value="">انتخاب کنید</option>';
        $this->finance_treasury_options();
        echo '</select></label><label>مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')<input type="number" min="1" step="any" name="amount" required></label>';
        $this->field( 'تاریخ انتقال (شمسی یا میلادی)', 'transaction_date', $this->date_value(), 'date', true );
        echo '<label>شرح<input name="description"></label></div><p><button class="button">ثبت انتقال داخلی</button></p><p class="description">انتقال داخلی درآمد یا هزینه محسوب نمی‌شود و تنها بین دو حساب خزانه ثبت می‌شود.</p></form></section>';
        echo '<section class="wbsj-acc-panel"><h2>حساب‌های فعال</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>نوع</th><th>نام</th><th>بانک</th><th>کد حساب</th><th>مانده دفتری</th></tr></thead><tbody>';
        foreach ( $treasuries as $account ) {
            echo '<tr><td>' . esc_html( 'bank' === $account->account_type ? 'بانک' : 'صندوق' ) . '</td><td>' . esc_html( $account->name ) . '</td><td>' . esc_html( $account->bank_name ) . '</td><td>' . esc_html( $account->chart_code ) . '</td><td>' . esc_html( $this->money( WBSJ_ACC_Finance::treasury_balance( $account->id ) ) ) . '</td></tr>';
        }
        if ( empty( $treasuries ) ) { echo '<tr><td colspan="5">حسابی تعریف نشده است.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $movements = $wpdb->get_results( 'SELECT tt.*,cb.name treasury_name FROM ' . WBSJ_ACC_Database::table( 'treasury_transactions' ) . ' tt INNER JOIN ' . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . ' cb ON cb.id=tt.treasury_account_id ORDER BY tt.id DESC LIMIT 100' );
        echo '<section class="wbsj-acc-panel"><h2>گردش اخیر صندوق و بانک</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>تاریخ</th><th>حساب</th><th>نوع گردش</th><th>مبلغ</th><th>شرح</th><th>مرجع</th></tr></thead><tbody>';
        foreach ( $movements as $movement ) {
            $direction_labels = array( 'deposit' => 'واریز / دریافت', 'withdraw' => 'برداشت / پرداخت', 'transfer_in' => 'انتقال ورودی', 'transfer_out' => 'انتقال خروجی' );
            echo '<tr><td>' . esc_html( WBSJ_ACC_Reports::format_date( $movement->transaction_date ) ) . '</td><td>' . esc_html( $movement->treasury_name ) . '</td><td>' . esc_html( $direction_labels[ $movement->direction ] ?? $movement->direction ) . '</td><td>' . esc_html( $this->money( $movement->amount ) ) . '</td><td>' . esc_html( $movement->description ) . '</td><td>' . esc_html( $movement->reference ) . '</td></tr>';
        }
        if ( empty( $movements ) ) { echo '<tr><td colspan="6">گردشی ثبت نشده است.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $this->footer();
    }

    public function finance_checks() {
        $this->require_cap( 'wbsj_acc_manage_checks' );
        global $wpdb;
        $this->header( 'مدیریت چک‌ها', 'ثبت و پیگیری چک‌های دریافتی و پرداختی' );
        $open_invoices = $wpdb->get_results( "SELECT id,invoice_no,type,party_id,due FROM " . WBSJ_ACC_Database::table( 'invoices' ) . " WHERE status='issued' AND due>0 ORDER BY invoice_date DESC LIMIT 300" );
        echo '<section class="wbsj-acc-panel"><h2>ثبت چک جدید</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_create_check' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_create_check"><div class="wbsj-acc-form-grid"><label>نوع چک<select name="direction"><option value="received">دریافتی</option><option value="payable">پرداختی</option></select></label><label>شماره چک<input name="check_no" required></label><label>مبلغ (' . esc_html( WBSJ_ACC_Currency::label() ) . ')<input type="number" min="1" step="any" name="amount" required></label><label>بانک<input name="bank_name"></label><label>صادرکننده<input name="issuer"></label><label>ذی‌نفع<input name="beneficiary"></label><label>فاکتور مرتبط (اختیاری)<select name="invoice_id"><option value="0">بدون اتصال به فاکتور</option>';
        foreach ( $open_invoices as $open_invoice ) {
            $party_table = WBSJ_ACC_Database::table( 'purchase' === $open_invoice->type ? 'suppliers' : 'customers' );
            $party_name = $wpdb->get_var( $wpdb->prepare( "SELECT name FROM $party_table WHERE id=%d", $open_invoice->party_id ) );
            echo '<option value="' . absint( $open_invoice->id ) . '">' . esc_html( ( 'sale' === $open_invoice->type ? 'فروش ' : 'خرید ' ) . $open_invoice->invoice_no . ' — ' . $party_name . ' — مانده ' . $this->money( $open_invoice->due ) ) . '</option>';
        }
        echo '</select></label><label>شناسه مشتری/تأمین‌کننده (بدون فاکتور الزامی)<input type="number" min="0" name="party_id" value="0"></label>';
        $this->field( 'تاریخ صدور (شمسی یا میلادی)', 'issue_date', '', 'date' );
        $this->field( 'سررسید (شمسی یا میلادی)', 'due_date', $this->date_value(), 'date', true );
        echo '<label>حساب تسویه<select name="treasury_account_id" required><option value="">انتخاب حساب</option>';
        $this->finance_treasury_options();
        echo '</select></label><label>توضیحات<input name="notes"></label></div><p><button class="button button-primary">ثبت چک</button></p></form></section>';
        $checks = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'checks' ) . ' ORDER BY due_date ASC,id DESC LIMIT 200' );
        $labels = array( 'registered' => 'ثبت‌شده', 'deposited' => 'خوابانده‌شده', 'transferred' => 'واگذارشده', 'cleared' => 'وصول/پرداخت‌شده', 'bounced' => 'برگشتی', 'void' => 'باطل' );
        echo '<section class="wbsj-acc-panel"><h2>فهرست چک‌ها</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>شماره</th><th>نوع</th><th>بانک</th><th>مبلغ</th><th>سررسید</th><th>وضعیت</th><th>تغییر وضعیت</th></tr></thead><tbody>';
        foreach ( $checks as $check ) {
            echo '<tr><td>' . esc_html( $check->check_no ) . '</td><td>' . esc_html( 'received' === $check->direction ? 'دریافتی' : 'پرداختی' ) . '</td><td>' . esc_html( $check->bank_name ) . '</td><td>' . esc_html( $this->money( $check->amount ) ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $check->due_date ) ) . '</td><td>' . esc_html( $labels[ $check->status ] ?? $check->status ) . '</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
            wp_nonce_field( 'wbsj_acc_finance_update_check_' . $check->id );
            echo '<input type="hidden" name="action" value="wbsj_acc_finance_update_check"><input type="hidden" name="check_id" value="' . absint( $check->id ) . '"><select name="status">';
            if ( 'received' === $check->direction ) { echo '<option value="deposited">خواباندن</option><option value="transferred">واگذاری</option>'; }
            echo '<option value="cleared">تسویه</option><option value="bounced">برگشت</option><option value="void">ابطال</option></select> <button class="button button-small">ثبت</button></form></td></tr>';
        }
        if ( empty( $checks ) ) { echo '<tr><td colspan="7">چکی ثبت نشده است.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $this->footer();
    }

    public function finance_periods() {
        $this->require_cap( 'wbsj_acc_periods' );
        global $wpdb;
        $this->header( 'دوره‌های مالی', 'مدیریت دوره‌ها، محاسبه سود و زیان و ثبت اسناد اختتامیه و افتتاحیه' );
        echo '<section class="wbsj-acc-panel"><h2>ایجاد دوره مالی</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        wp_nonce_field( 'wbsj_acc_finance_create_period' );
        echo '<input type="hidden" name="action" value="wbsj_acc_finance_create_period"><div class="wbsj-acc-form-grid"><label>نام دوره<input name="name" placeholder="سال مالی ۱۴۰۶" required></label>';
        $this->field( 'شروع دوره (شمسی یا میلادی)', 'start_date', '', 'date', true );
        $this->field( 'پایان دوره (شمسی یا میلادی)', 'end_date', '', 'date', true );
        echo '</div><p><button class="button button-primary">ایجاد دوره</button></p></form></section>';

        $periods = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'accounting_periods' ) . ' ORDER BY start_date DESC' );
        $equity_accounts = $wpdb->get_results( 'SELECT id,code,name FROM ' . WBSJ_ACC_Database::table( 'accounts' ) . " WHERE account_type='equity' AND status='active' ORDER BY code ASC" );
        echo '<section class="wbsj-acc-panel"><h2>دوره‌های تعریف‌شده</h2><div class="wbsj-acc-table-wrap"><table class="widefat striped"><thead><tr><th>نام</th><th>شروع</th><th>پایان</th><th>وضعیت</th><th>عملیات و اسناد</th></tr></thead><tbody>';
        foreach ( $periods as $period ) {
            echo '<tr><td>' . esc_html( $period->name ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $period->start_date ) ) . '</td><td>' . esc_html( WBSJ_ACC_Reports::format_date( $period->end_date ) ) . '</td><td>' . esc_html( 'open' === $period->status ? 'باز' : 'بسته' ) . '</td><td>';
            $legacy_locked = 'closed' === $period->status
                && 'pending' === ( $period->year_end_status ?? 'pending' )
                && empty( $period->closing_entry_id )
                && empty( $period->opening_entry_id );
            if ( 'open' === $period->status || $legacy_locked ) {
                $preview = WBSJ_ACC_Finance::year_end_preview( $period->id );
                if ( is_wp_error( $preview ) ) {
                    echo '<span class="description">' . esc_html( $preview->get_error_message() ) . '</span>';
                } else {
                    $profit_label = (int) $preview['net_profit'] >= 0 ? 'سود خالص' : 'زیان خالص';
                    echo '<div class="wbsj-acc-year-end-preview"><strong>' . esc_html( $profit_label ) . ': ' . esc_html( $this->money( abs( (int) $preview['net_profit'] ) ) ) . '</strong><br>';
                    echo '<span class="description">افتتاحیه: ' . esc_html( number_format_i18n( (int) $preview['opening_accounts'] ) ) . ' حساب؛ جمع بدهکار ' . esc_html( $this->money( $preview['opening_debit'] ) ) . ' / بستانکار ' . esc_html( $this->money( $preview['opening_credit'] ) ) . '</span>';
                    if ( ! empty( $equity_accounts ) ) {
                        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'این عملیات سند اختتامیه و افتتاحیه ایجاد می‌کند و دوره قبلی را قفل می‌کند. پس از ثبت، اصلاحات فقط با سند اصلاحی در دوره باز بعدی ممکن است. ادامه می‌دهید؟\')">';
                        wp_nonce_field( 'wbsj_acc_finance_close_period_' . $period->id );
                        echo '<input type="hidden" name="action" value="wbsj_acc_finance_close_period"><input type="hidden" name="period_id" value="' . absint( $period->id ) . '"><label class="wbsj-acc-inline-label">حساب سود و زیان انباشته <select name="equity_account_id">';
                        foreach ( $equity_accounts as $equity_account ) {
                            $selected = '3100' === (string) $equity_account->code ? ' selected' : '';
                            echo '<option value="' . absint( $equity_account->id ) . '"' . $selected . '>' . esc_html( $equity_account->code . ' — ' . $equity_account->name ) . '</option>';
                        }
                        echo '</select></label> <button class="button button-primary">' . ( $legacy_locked ? 'تکمیل اختتامیه و افتتاحیه دوره قدیمی' : 'ثبت اختتامیه و افتتاحیه' ) . '</button></form>';
                    } else {
                        echo '<p class="description">برای بستن دوره، ابتدا یک حساب حقوق مالکانه فعال ایجاد کنید.</p>';
                    }
                    echo '</div>';
                }
            } else {
                echo '<strong>اختتامیه و افتتاحیه: ' . esc_html( 'completed' === ( $period->year_end_status ?? '' ) ? 'ثبت شده' : 'فقط قفل شده' ) . '</strong>';
                if ( ! empty( $period->closing_entry_id ) ) {
                    echo '<br><span class="description">سند اختتامیه #' . absint( $period->closing_entry_id ) . '</span>';
                }
                if ( ! empty( $period->opening_entry_id ) ) {
                    echo '<br><span class="description">سند افتتاحیه #' . absint( $period->opening_entry_id ) . '</span>';
                }
            }
            echo '</td></tr>';
        }
        if ( empty( $periods ) ) { echo '<tr><td colspan="5">دوره‌ای تعریف نشده است.</td></tr>'; }
        echo '</tbody></table></div></section>';
        $this->footer();
    }

    public function finance_save_account() {
        $this->require_cap( 'wbsj_acc_manage_accounting' );
        check_admin_referer( 'wbsj_acc_finance_save_account' );
        $result = WBSJ_ACC_Finance::save_account( wp_unslash( $_POST ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-chart', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-chart', 'حساب جدید ثبت شد.' );
    }

    public function finance_post_journal() {
        $this->require_cap( 'wbsj_acc_manage_accounting' );
        check_admin_referer( 'wbsj_acc_finance_post_journal' );
        $raw = isset( $_POST['lines'] ) ? wp_unslash( $_POST['lines'] ) : array();
        $lines = array();
        foreach ( (array) $raw as $line ) {
            $account_id = absint( $line['account_id'] ?? 0 );
            $debit = WBSJ_ACC_Currency::to_storage( (string) ( $line['debit'] ?? '0' ) );
            $credit = WBSJ_ACC_Currency::to_storage( (string) ( $line['credit'] ?? '0' ) );
            if ( $account_id && ( $debit > 0 || $credit > 0 ) ) {
                $lines[] = array( 'account_id' => $account_id, 'debit' => $debit, 'credit' => $credit, 'description' => sanitize_text_field( $line['description'] ?? '' ) );
            }
        }
        $result = WBSJ_ACC_Finance::post_manual_journal( sanitize_text_field( $this->post_value( 'entry_date' ) ), sanitize_text_field( $this->post_value( 'description' ) ), $lines );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-journals', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-journals', 'سند حسابداری تراز و قطعی ثبت شد.' );
    }


    public function backups_page() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $settings = WBSJ_ACC_Backup::settings();
        $rows = WBSJ_ACC_Backup::list_backups( 50 );
        $this->header( 'پشتیبان‌گیری و بازیابی', 'نسخه رمزگذاری‌شده از جدول‌های اختصاصی WBSJ ACC' );

        echo '<div class="wbsj-acc-panel"><h2>ایجاد نسخه پشتیبان</h2><p>از تمام جدول‌های اختصاصی افزونه، در یک تصویر سازگار پایگاه داده، نسخه فشرده و رمزگذاری‌شده تهیه می‌شود. فایل فقط از مسیر محافظت‌شده و پس از بررسی مجوز قابل دریافت است.</p>';
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_create_backup">';
        wp_nonce_field( 'wbsj_acc_create_backup' );
        echo '<button class="button button-primary button-large">ایجاد پشتیبان همین حالا</button></form></div>';

        echo '<div class="wbsj-acc-panel"><h2>زمان‌بندی پشتیبان‌گیری</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_save_backup_settings">';
        wp_nonce_field( 'wbsj_acc_save_backup_settings' );
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="auto_enabled" value="1" ' . checked( ! empty( $settings['auto_enabled'] ), true, false ) . '> تهیه خودکار نسخه پشتیبان روزانه با زمان‌بندی WP-Cron</label>';
        echo '<label class="wbsj-acc-field"><span>تعداد نسخه‌های قابل نگهداری</span><input type="number" name="retention" min="1" max="60" value="' . absint( $settings['retention'] ) . '"><small>نسخه‌های قدیمی‌تر پس از موفقیت پشتیبان‌گیری پاک می‌شوند. اگر نسخه خارجی موجود باشد، حذف آن نیز کنترل می‌شود.</small></label>';

        echo '<hr><h2>ذخیره‌سازی خارجی</h2>';
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="remote_enabled" value="1" ' . checked( ! empty( $settings['remote_enabled'] ), true, false ) . '> فعال‌سازی فضای ذخیره‌سازی خارجی</label>';
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="remote_auto_upload" value="1" ' . checked( ! empty( $settings['remote_auto_upload'] ), true, false ) . '> ارسال خودکار هر نسخه جدید به فضای خارجی</label>';
        echo '<label class="wbsj-acc-field"><span>نوع فضای ذخیره‌سازی</span><select name="remote_provider"><option value="s3" ' . selected( $settings['remote_provider'], 's3', false ) . '>S3-compatible (AWS / MinIO / Wasabi و سرویس‌های سازگار)</option><option value="sftp" ' . selected( $settings['remote_provider'], 'sftp', false ) . '>SFTP</option></select></label>';

        echo '<div class="wbsj-acc-remote-grid"><section><h3>تنظیمات S3-compatible</h3>';
        echo '<label class="wbsj-acc-field"><span>Endpoint</span><input type="url" name="s3_endpoint" value="' . esc_attr( $settings['s3_endpoint'] ) . '" placeholder="https://s3.eu-central-1.amazonaws.com" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Region</span><input type="text" name="s3_region" value="' . esc_attr( $settings['s3_region'] ) . '" placeholder="eu-central-1" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Bucket</span><input type="text" name="s3_bucket" value="' . esc_attr( $settings['s3_bucket'] ) . '" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Prefix / پوشه</span><input type="text" name="s3_prefix" value="' . esc_attr( $settings['s3_prefix'] ) . '" dir="ltr"></label>';
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="s3_path_style" value="1" ' . checked( ! empty( $settings['s3_path_style'] ), true, false ) . '> استفاده از Path-style addressing (برای بسیاری از سرویس‌های سازگار مناسب است)</label>';
        echo '<label class="wbsj-acc-field"><span>Access Key ' . ( ! empty( $settings['s3_access_key_configured'] ) ? '<small class="wbsj-acc-secret-state">ذخیره شده؛ برای تغییر مقدار جدید وارد کنید.</small>' : '' ) . '</span><input type="password" name="s3_access_key" value="" autocomplete="new-password" placeholder="Access Key" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Secret Key ' . ( ! empty( $settings['s3_secret_key_configured'] ) ? '<small class="wbsj-acc-secret-state">ذخیره شده؛ برای تغییر مقدار جدید وارد کنید.</small>' : '' ) . '</span><input type="password" name="s3_secret_key" value="" autocomplete="new-password" placeholder="Secret Key" dir="ltr"></label>';
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="clear_s3_credentials" value="1"> پاک کردن کلیدهای ذخیره‌شده S3</label>';
        echo '</section><section><h3>تنظیمات SFTP</h3>';
        echo '<label class="wbsj-acc-field"><span>Host</span><input type="text" name="sftp_host" value="' . esc_attr( $settings['sftp_host'] ) . '" placeholder="backup.example.com" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Port</span><input type="number" min="1" max="65535" name="sftp_port" value="' . absint( $settings['sftp_port'] ) . '" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Username</span><input type="text" name="sftp_username" value="' . esc_attr( $settings['sftp_username'] ) . '" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Remote directory</span><input type="text" name="sftp_remote_dir" value="' . esc_attr( $settings['sftp_remote_dir'] ) . '" dir="ltr"><small>مسیر مطلق مانند /home/account/backups/wbsj-acc</small></label>';
        echo '<label class="wbsj-acc-field"><span>Host Key SHA-256 Fingerprint</span><input type="text" name="sftp_fingerprint" value="' . esc_attr( $settings['sftp_fingerprint'] ) . '" placeholder="SHA256:... (OpenSSH) or 64 hexadecimal characters" dir="ltr"><small>برای جلوگیری از اتصال به میزبان جعلی الزامی است؛ قالب SHA256:... در OpenSSH یا ۶۴ رقم hex پذیرفته می‌شود.</small></label>';
        echo '<label class="wbsj-acc-field"><span>روش احراز هویت</span><select name="sftp_auth_method"><option value="password" ' . selected( $settings['sftp_auth_method'], 'password', false ) . '>Password</option><option value="key" ' . selected( $settings['sftp_auth_method'], 'key', false ) . '>SSH Key pair</option></select></label>';
        echo '<label class="wbsj-acc-field"><span>Password ' . ( ! empty( $settings['sftp_password_configured'] ) ? '<small class="wbsj-acc-secret-state">ذخیره شده</small>' : '' ) . '</span><input type="password" name="sftp_password" value="" autocomplete="new-password" dir="ltr"></label>';
        echo '<label class="wbsj-acc-field"><span>Public key ' . ( ! empty( $settings['sftp_public_key_configured'] ) ? '<small class="wbsj-acc-secret-state">ذخیره شده</small>' : '' ) . '</span><textarea name="sftp_public_key" rows="2" dir="ltr" placeholder="ssh-ed25519 AAAA..."></textarea></label>';
        echo '<label class="wbsj-acc-field"><span>Private key ' . ( ! empty( $settings['sftp_private_key_configured'] ) ? '<small class="wbsj-acc-secret-state">ذخیره شده</small>' : '' ) . '</span><textarea name="sftp_private_key" rows="4" dir="ltr" placeholder="-----BEGIN OPENSSH PRIVATE KEY-----"></textarea></label>';
        echo '<label class="wbsj-acc-field"><span>Private key passphrase ' . ( ! empty( $settings['sftp_key_passphrase_configured'] ) ? '<small class="wbsj-acc-secret-state">ذخیره شده</small>' : '' ) . '</span><input type="password" name="sftp_key_passphrase" value="" autocomplete="new-password" dir="ltr"></label>';
        echo '<label class="wbsj-acc-check"><input type="checkbox" name="clear_sftp_credentials" value="1"> پاک کردن اطلاعات محرمانه SFTP</label>';
        if ( ! function_exists( 'ssh2_connect' ) ) {
            echo '<p class="wbsj-acc-warning">افزونه PHP SSH2 روی این سرور شناسایی نشد؛ برای استفاده از SFTP باید این افزونه PHP توسط میزبان فعال شود.</p>';
        }
        echo '</section></div>';
        echo '<p class="description">کلیدها و رمزهای اتصال با AES-256-GCM و کلید مشتق‌شده از Saltهای وردپرس رمزگذاری می‌شوند. مقادیر ذخیره‌شده هرگز در فرم دوباره نمایش داده نمی‌شوند.</p>';
        echo '<button class="button button-primary">ذخیره تنظیمات</button></form>';

        echo '<form class="wbsj-acc-remote-test" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_test_remote_storage">';
        wp_nonce_field( 'wbsj_acc_test_remote_storage' );
        echo '<button class="button">آزمایش اتصال فضای خارجی</button><span class="description">ابتدا تنظیمات را ذخیره کنید. آزمایش، فایل موقت می‌فرستد و سپس آن را حذف می‌کند.</span></form></div>';

        echo '<div class="wbsj-acc-panel"><h2>فهرست نسخه‌های پشتیبان</h2>';
        if ( empty( $rows ) ) {
            echo '<div class="wbsj-acc-empty">هنوز نسخه پشتیبانی ثبت نشده است.</div>';
        } else {
            echo '<div class="wbsj-acc-table-wrap"><table class="widefat striped wbsj-acc-table"><thead><tr><th>تاریخ</th><th>نوع</th><th>نام فایل</th><th>حجم</th><th>وضعیت محلی</th><th>وضعیت خارجی</th><th>عملیات</th></tr></thead><tbody>';
            foreach ( $rows as $row ) {
                $type_labels = array( 'manual' => 'دستی', 'automatic' => 'خودکار', 'pre-restore' => 'پیش از بازیابی', 'restore' => 'رویداد بازیابی' );
                $status_label = 'complete' === $row->status ? 'کامل' : ( 'deleted' === $row->status ? 'حذف‌شده' : $row->status );
                $remote_labels = array( 'none' => 'تنظیم نشده', 'uploaded' => 'ارسال شده', 'failed' => 'خطا', 'deleted' => 'حذف شده' );
                $remote_label = $remote_labels[ $row->remote_status ] ?? $row->remote_status;
                echo '<tr><td>' . esc_html( $row->created_at ) . '</td><td>' . esc_html( $type_labels[ $row->backup_type ] ?? $row->backup_type ) . '</td><td><code>' . esc_html( $row->filename ?: '—' ) . '</code></td><td>' . esc_html( size_format( (int) $row->file_size ) ) . '</td><td>' . esc_html( $status_label ) . '</td><td>' . esc_html( $remote_label ) . '</td><td>';
                if ( 'complete' === $row->status && 'restore' !== $row->backup_type ) {
                    echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_download_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_download_backup_' . absint( $row->id ) );
                    echo '<button class="button button-small">دانلود</button></form> ';
                    echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_verify_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_verify_backup_' . absint( $row->id ) );
                    echo '<button class="button button-small">بررسی سلامت</button></form> ';
                    if ( current_user_can( 'manage_options' ) ) {
                        echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_restore_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                        wp_nonce_field( 'wbsj_acc_restore_backup_' . absint( $row->id ) );
                        echo '<label class="wbsj-acc-check"><input type="checkbox" name="confirm_restore" value="RESTORE" required> تأیید بازیابی</label><button class="button button-small" onclick="return confirm(\'تمام اطلاعات فعلی جایگزین می‌شود. ابتدا نسخه ایمنی ساخته خواهد شد. ادامه می‌دهید؟\')">بازیابی</button></form> ';
                    }
                    if ( 'uploaded' === $row->remote_status ) {
                        echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_verify_remote_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                        wp_nonce_field( 'wbsj_acc_verify_remote_backup_' . absint( $row->id ) );
                        echo '<button class="button button-small">بررسی خارجی</button></form> ';
                        if ( current_user_can( 'manage_options' ) ) {
                            echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_restore_remote_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                            wp_nonce_field( 'wbsj_acc_restore_remote_backup_' . absint( $row->id ) );
                            echo '<label class="wbsj-acc-check"><input type="checkbox" name="confirm_restore" value="RESTORE" required> تأیید</label><button class="button button-small" onclick="return confirm(\'اطلاعات فعلی جایگزین می‌شود. ابتدا نسخه ایمنی ساخته خواهد شد. ادامه می‌دهید؟\')">بازیابی خارجی</button></form> ';
                        }
                        echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_delete_remote_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                        wp_nonce_field( 'wbsj_acc_delete_remote_backup_' . absint( $row->id ) );
                        echo '<button class="button button-small">حذف خارجی</button></form> ';
                    } elseif ( ! empty( $settings['remote_enabled'] ) && 'restore' !== $row->backup_type ) {
                        echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_upload_remote_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                        wp_nonce_field( 'wbsj_acc_upload_remote_backup_' . absint( $row->id ) );
                        echo '<button class="button button-small">ارسال خارجی</button></form> ';
                        if ( ! empty( $row->remote_key ) && 'failed' === $row->remote_status ) {
                            echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_delete_remote_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                            wp_nonce_field( 'wbsj_acc_delete_remote_backup_' . absint( $row->id ) );
                            echo '<button class="button button-small">پاک‌سازی خارجی</button></form> ';
                        }
                    }
                    echo '<form class="wbsj-acc-inline-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_delete_backup"><input type="hidden" name="backup_id" value="' . absint( $row->id ) . '">';
                    wp_nonce_field( 'wbsj_acc_delete_backup_' . absint( $row->id ) );
                    echo '<button class="button button-small" onclick="return confirm(\'نسخه محلی و در صورت وجود نسخه خارجی حذف شود؟\')">حذف</button></form>';
                } else {
                    echo '—';
                }
                echo '</td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '<p class="description">بازیابی فقط برای مدیرکل وردپرس فعال است و قبل از جایگزینی اطلاعات، ایجاد یک نسخه پشتیبان ایمنی الزامی است.</p></div>';

        echo '<div class="wbsj-acc-panel"><h2>نکات امنیتی و محدودیت‌ها</h2><ul><li>فایل‌ها با AES-256-CBC و HMAC-SHA256 رمزگذاری و صحت‌سنجی می‌شوند؛ کلید از Saltهای وردپرس و نشانی سایت مشتق می‌شود.</li><li>برای بازیابی روی همان سایت، wp-config.php و Saltهای آن باید حفظ شده باشند.</li><li>نسخه فعلی فقط جدول‌های اختصاصی WBSJ ACC را پشتیبان می‌گیرد؛ فایل‌های رسانه‌ای، سایر افزونه‌ها و کل دیتابیس وردپرس در آن نیستند.</li><li>ارسال مستقیم به S3-compatible و SFTP، بررسی نسخه خارجی و بازیابی مستقیم از آن پشتیبانی می‌شود. برای SFTP فعال بودن PHP SSH2 و ثبت SHA-256 Fingerprint میزبان الزامی است.</li><li>زمان‌بندی WP-Cron به بازدید سایت وابسته است؛ برای زمان‌بندی دقیق، Cron واقعی هاست را به wp-cron.php متصل کنید.</li></ul></div>';
        $this->footer();
    }

    public function create_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        check_admin_referer( 'wbsj_acc_create_backup' );
        $result = WBSJ_ACC_Backup::create_backup( 'manual', get_current_user_id() );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $message = 'نسخه پشتیبان رمزگذاری‌شده ایجاد شد. تعداد جدول: ' . absint( $result['tables'] ) . '، تعداد ردیف: ' . absint( $result['rows'] );
        if ( 'uploaded' === ( $result['remote_status'] ?? 'none' ) ) {
            $message .= ' نسخه خارجی نیز با موفقیت ارسال شد.';
        } elseif ( 'failed' === ( $result['remote_status'] ?? 'none' ) ) {
            $message .= ' ارسال خارجی ناموفق بود، اما نسخه محلی حفظ شد: ' . $result['remote_error'];
        }
        $this->redirect( 'wbsj-acc-backups', $message, 'uploaded' === ( $result['remote_status'] ?? 'none' ) || 'none' === ( $result['remote_status'] ?? 'none' ) ? 'success' : 'error' );
    }

    public function download_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_download_backup_' . $id );
        WBSJ_ACC_Backup::download_backup( $id );
    }

    public function verify_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_verify_backup_' . $id );
        $result = WBSJ_ACC_Backup::verify_backup( $id );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        WBSJ_ACC_Services::log( 'backup_verified', 'backup', $id, 'سلامت فایل نسخه پشتیبان تأیید شد.' );
        $this->redirect( 'wbsj-acc-backups', 'سلامت نسخه پشتیبان تأیید شد. جدول: ' . absint( $result['tables'] ) . '، ردیف: ' . absint( $result['rows'] ) );
    }

    public function restore_backup() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'بازیابی فقط برای مدیرکل وردپرس مجاز است.', 'wbsj-acc' ), 403 );
        }
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_restore_backup_' . $id );
        if ( 'RESTORE' !== $this->post_value( 'confirm_restore', '' ) ) {
            $this->redirect( 'wbsj-acc-backups', 'برای بازیابی باید تأیید صریح انجام شود.', 'error' );
        }
        $result = WBSJ_ACC_Backup::restore_backup( $id, get_current_user_id() );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-backups', 'بازیابی انجام شد. ردیف‌های بازگردانی‌شده: ' . absint( $result['rows'] ) . '. نسخه ایمنی قبل از بازیابی نیز ثبت شد.' );
    }

    public function delete_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_delete_backup_' . $id );
        $result = WBSJ_ACC_Backup::delete_backup( $id );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-backups', 'فایل نسخه پشتیبان حذف شد.' );
    }

    public function save_backup_settings() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        check_admin_referer( 'wbsj_acc_save_backup_settings' );
        $result = WBSJ_ACC_Backup::save_settings( array(
            'auto_enabled' => isset( $_POST['auto_enabled'] ) ? 1 : 0,
            'retention' => absint( $this->post_value( 'retention', 7 ) ),
            'remote_enabled' => isset( $_POST['remote_enabled'] ) ? 1 : 0,
            'remote_auto_upload' => isset( $_POST['remote_auto_upload'] ) ? 1 : 0,
            'remote_provider' => sanitize_key( $this->post_value( 'remote_provider', 's3' ) ),
            's3_endpoint' => $this->post_value( 's3_endpoint' ),
            's3_region' => $this->post_value( 's3_region' ),
            's3_bucket' => $this->post_value( 's3_bucket' ),
            's3_prefix' => $this->post_value( 's3_prefix' ),
            's3_path_style' => isset( $_POST['s3_path_style'] ) ? 1 : 0,
            's3_access_key' => $this->post_value( 's3_access_key' ),
            's3_secret_key' => $this->post_value( 's3_secret_key' ),
            'clear_s3_credentials' => isset( $_POST['clear_s3_credentials'] ) ? 1 : 0,
            'sftp_host' => $this->post_value( 'sftp_host' ),
            'sftp_port' => absint( $this->post_value( 'sftp_port', 22 ) ),
            'sftp_username' => $this->post_value( 'sftp_username' ),
            'sftp_remote_dir' => $this->post_value( 'sftp_remote_dir' ),
            'sftp_fingerprint' => $this->post_value( 'sftp_fingerprint' ),
            'sftp_auth_method' => sanitize_key( $this->post_value( 'sftp_auth_method', 'password' ) ),
            'sftp_password' => $this->post_value( 'sftp_password' ),
            'sftp_public_key' => $this->post_value( 'sftp_public_key' ),
            'sftp_private_key' => $this->post_value( 'sftp_private_key' ),
            'sftp_key_passphrase' => $this->post_value( 'sftp_key_passphrase' ),
            'clear_sftp_credentials' => isset( $_POST['clear_sftp_credentials'] ) ? 1 : 0,
        ) );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        WBSJ_ACC_Services::log( 'backup_settings_updated', 'backup_settings', 0, 'تنظیمات زمان‌بندی و فضای ذخیره‌سازی خارجی تغییر کرد؛ کلیدها و رمزها در گزارش ثبت نمی‌شوند.' );
        $this->redirect( 'wbsj-acc-backups', 'تنظیمات پشتیبان‌گیری و فضای ذخیره‌سازی خارجی ذخیره شد.' );
    }

    public function test_remote_storage() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        check_admin_referer( 'wbsj_acc_test_remote_storage' );
        $result = WBSJ_ACC_Backup::test_remote_connection();
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        WBSJ_ACC_Services::log( 'backup_remote_connection_tested', 'backup_settings', 0, 'آزمایش فضای ذخیره‌سازی خارجی موفق بود.' );
        $this->redirect( 'wbsj-acc-backups', 'اتصال فضای ذخیره‌سازی خارجی، نوشتن و حذف فایل آزمایشی با موفقیت انجام شد.' );
    }

    public function upload_remote_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_upload_remote_backup_' . $id );
        $result = WBSJ_ACC_Backup::upload_backup_to_remote( $id );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-backups', 'نسخه پشتیبان به فضای خارجی ارسال شد.' );
    }

    public function verify_remote_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_verify_remote_backup_' . $id );
        $result = WBSJ_ACC_Backup::verify_remote_backup( $id );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-backups', 'نسخه خارجی با موفقیت دریافت، رمزگشایی و بررسی شد. جدول: ' . absint( $result['tables'] ) . '، ردیف: ' . absint( $result['rows'] ) );
    }

    public function restore_remote_backup() {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'بازیابی فقط برای مدیرکل وردپرس مجاز است.', 'wbsj-acc' ), 403 );
        }
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_restore_remote_backup_' . $id );
        if ( 'RESTORE' !== $this->post_value( 'confirm_restore', '' ) ) {
            $this->redirect( 'wbsj-acc-backups', 'برای بازیابی خارجی باید تأیید صریح انجام شود.', 'error' );
        }
        $result = WBSJ_ACC_Backup::restore_remote_backup( $id, get_current_user_id() );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-backups', 'بازیابی مستقیم از فضای خارجی انجام شد. ردیف‌های بازگردانی‌شده: ' . absint( $result['rows'] ) . '. نسخه ایمنی نیز ایجاد شد.' );
    }

    public function delete_remote_backup() {
        $this->require_cap( 'wbsj_acc_manage_backups' );
        $id = absint( $this->post_value( 'backup_id', 0 ) );
        check_admin_referer( 'wbsj_acc_delete_remote_backup_' . $id );
        $result = WBSJ_ACC_Backup::delete_remote_backup( $id );
        if ( is_wp_error( $result ) ) {
            $this->redirect( 'wbsj-acc-backups', $result->get_error_message(), 'error' );
        }
        $this->redirect( 'wbsj-acc-backups', 'نسخه خارجی حذف شد؛ نسخه محلی بدون تغییر باقی ماند.' );
    }

    public function finance_create_treasury() {
        $this->require_cap( 'wbsj_acc_view_finance' );
        $this->require_cap( 'wbsj_acc_treasury' );
        check_admin_referer( 'wbsj_acc_finance_create_treasury' );
        $result = WBSJ_ACC_Finance::create_treasury_account( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-treasury', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-treasury', 'صندوق یا حساب بانکی ایجاد شد.' );
    }

    public function finance_treasury_transaction() {
        $this->require_cap( 'wbsj_acc_view_finance' );
        $this->require_cap( 'wbsj_acc_treasury' );
        check_admin_referer( 'wbsj_acc_finance_treasury_transaction' );
        $result = WBSJ_ACC_Finance::treasury_transaction( absint( $this->post_value( 'treasury_id' ) ), sanitize_key( $this->post_value( 'direction' ) ), WBSJ_ACC_Currency::to_storage( $this->post_value( 'amount', '0' ) ), sanitize_text_field( $this->post_value( 'transaction_date' ) ), absint( $this->post_value( 'offset_account_id' ) ), sanitize_text_field( $this->post_value( 'description' ) ), sanitize_text_field( $this->post_value( 'reference' ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-treasury', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-treasury', 'تراکنش صندوق یا بانک ثبت شد.' );
    }

    public function finance_transfer() {
        $this->require_cap( 'wbsj_acc_view_finance' );
        $this->require_cap( 'wbsj_acc_treasury' );
        check_admin_referer( 'wbsj_acc_finance_transfer' );
        $result = WBSJ_ACC_Finance::transfer( absint( $this->post_value( 'from_id' ) ), absint( $this->post_value( 'to_id' ) ), WBSJ_ACC_Currency::to_storage( $this->post_value( 'amount', '0' ) ), sanitize_text_field( $this->post_value( 'transaction_date' ) ), sanitize_text_field( $this->post_value( 'description' ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-treasury', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-treasury', 'انتقال داخلی بین حساب‌ها ثبت شد.' );
    }

    public function finance_create_check() {
        $this->require_cap( 'wbsj_acc_manage_checks' );
        check_admin_referer( 'wbsj_acc_finance_create_check' );
        $result = WBSJ_ACC_Finance::create_check( WBSJ_ACC_Currency::normalize_payload( wp_unslash( $_POST ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-checks', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-checks', 'چک ثبت شد.' );
    }

    public function finance_update_check() {
        $this->require_cap( 'wbsj_acc_manage_checks' );
        $id = absint( $this->post_value( 'check_id' ) );
        check_admin_referer( 'wbsj_acc_finance_update_check_' . $id );
        $result = WBSJ_ACC_Finance::update_check_status( $id, sanitize_key( $this->post_value( 'status' ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-checks', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-checks', 'وضعیت چک به‌روزرسانی شد.' );
    }

    public function finance_create_period() {
        $this->require_cap( 'wbsj_acc_periods' );
        check_admin_referer( 'wbsj_acc_finance_create_period' );
        $result = WBSJ_ACC_Finance::create_period( sanitize_text_field( $this->post_value( 'name' ) ), sanitize_text_field( $this->post_value( 'start_date' ) ), sanitize_text_field( $this->post_value( 'end_date' ) ) );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-periods', $result->get_error_message(), 'error' ); }
        $this->redirect( 'wbsj-acc-periods', 'دوره مالی ایجاد شد.' );
    }

    public function finance_close_period() {
        $this->require_cap( 'wbsj_acc_periods' );
        $id = absint( $this->post_value( 'period_id' ) );
        check_admin_referer( 'wbsj_acc_finance_close_period_' . $id );
        $equity_account_id = absint( $this->post_value( 'equity_account_id' ) );
        $result = WBSJ_ACC_Finance::year_end_close_period( $id, $equity_account_id );
        if ( is_wp_error( $result ) ) { $this->redirect( 'wbsj-acc-periods', $result->get_error_message(), 'error' ); }
        $message = 'اختتامیه و افتتاحیه با موفقیت ثبت شد. شماره سند اختتامیه: ' . absint( $result['closing_entry_id'] ) . '؛ شماره سند افتتاحیه: ' . absint( $result['opening_entry_id'] ) . '؛ سود/زیان: ' . $this->money( abs( (int) $result['net_profit'] ) );
        $this->redirect( 'wbsj-acc-periods', $message );
    }

}
