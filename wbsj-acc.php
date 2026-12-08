<?php
/**
 * Plugin Name: WBSJ ACC
 * Plugin URI: https://wbsj.ir/
 * Description: سامانه مدیریت مالی، فروش و انبار در پیشخوان وردپرس.
 * Version: 2.23.14
 * Author: WBSJ
 * Author URI: https://wbsj.ir/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wbsj-acc
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'WBSJ_ACC_VERSION', '2.23.14' );
define( 'WBSJ_ACC_FILE', __FILE__ );
define( 'WBSJ_ACC_PATH', plugin_dir_path( __FILE__ ) );
define( 'WBSJ_ACC_URL', plugin_dir_url( __FILE__ ) );

add_action( 'before_woocommerce_init', static function () {
    if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WBSJ_ACC_FILE, true );
    }
} );

require_once WBSJ_ACC_PATH . 'includes/class-database.php';
require_once WBSJ_ACC_PATH . 'includes/class-audit.php';
require_once WBSJ_ACC_PATH . 'includes/class-currency.php';
require_once WBSJ_ACC_PATH . 'includes/class-invoice-templates.php';
require_once WBSJ_ACC_PATH . 'includes/class-services.php';
require_once WBSJ_ACC_PATH . 'includes/class-importer.php';
require_once WBSJ_ACC_PATH . 'includes/class-inventory.php';
require_once WBSJ_ACC_PATH . 'includes/class-product-catalog.php';
require_once WBSJ_ACC_PATH . 'includes/class-barcode.php';
require_once WBSJ_ACC_PATH . 'includes/class-finance.php';
require_once WBSJ_ACC_PATH . 'includes/class-operations.php';
require_once WBSJ_ACC_PATH . 'includes/class-reports.php';
require_once WBSJ_ACC_PATH . 'includes/class-admin.php';
require_once WBSJ_ACC_PATH . 'includes/class-remote-storage.php';
require_once WBSJ_ACC_PATH . 'includes/class-backup.php';
require_once WBSJ_ACC_PATH . 'includes/class-telegram.php';
require_once WBSJ_ACC_PATH . 'includes/class-woocommerce.php';
require_once WBSJ_ACC_PATH . 'includes/class-sms.php';

// Align WordPress admin-menu capability checks with WBSJ ACC's page guards.
add_filter( 'user_has_cap', array( 'WBSJ_ACC_Database', 'filter_privileged_user_capabilities' ), 99, 4 );

register_activation_hook( __FILE__, array( 'WBSJ_ACC_Database', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WBSJ_ACC_Backup', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'WBSJ_ACC_Telegram', 'deactivate' ) );
register_activation_hook( __FILE__, array( 'WBSJ_ACC_SMS', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WBSJ_ACC_SMS', 'deactivate' ) );
register_deactivation_hook( __FILE__, array( 'WBSJ_ACC_Audit', 'deactivate' ) );

add_action(
    'plugins_loaded',
    static function () {
        load_plugin_textdomain( 'wbsj-acc', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        if ( get_option( 'wbsj_acc_db_version' ) !== WBSJ_ACC_VERSION ) {
            WBSJ_ACC_Database::activate();
        } else {
            $storage_status = get_option( 'wbsj_acc_transactional_storage', array() );
            if ( is_array( $storage_status ) && empty( $storage_status['ready'] ) && ! empty( $storage_status['attempted_at'] ) && ( time() - absint( $storage_status['attempted_at'] ) ) >= HOUR_IN_SECONDS ) {
                WBSJ_ACC_Database::activate();
            } else {
                WBSJ_ACC_Database::ensure_transactional_storage();
            }
        }
        WBSJ_ACC_Backup::init();
        WBSJ_ACC_Telegram::instance();
        WBSJ_ACC_Admin::instance();
        WBSJ_ACC_SMS::init();
        WBSJ_ACC_Audit::init();
        WBSJ_ACC_WooCommerce::init();
    }
);


add_action(
    'admin_init',
    static function () {
        if ( WBSJ_ACC_Database::transactional_storage_ready() || ! isset( $_REQUEST['action'] ) || ! is_scalar( $_REQUEST['action'] ) ) {
            return;
        }
        $action = sanitize_key( (string) wp_unslash( $_REQUEST['action'] ) );
        if ( 'wbsj_acc_retry_storage' === $action ) {
            return;
        }
        if ( 0 === strpos( $action, 'wbsj_acc_' ) ) {
            wp_die( esc_html__( 'عملیات نوشتن متوقف شد؛ جدول‌های افزونه هنوز به‌صورت تراکنشی آماده نشده‌اند. مدیرکل باید وضعیت InnoDB را بررسی کند.', 'wbsj-acc' ), 503 );
        }
    }
);

add_action(
    'admin_notices',
    static function () {
        if ( ! current_user_can( 'manage_options' ) || WBSJ_ACC_Database::transactional_storage_ready() ) {
            return;
        }
        $status = get_option( 'wbsj_acc_transactional_storage', array() );
        $failed = is_array( $status ) && ! empty( $status['failed_tables'] ) ? $status['failed_tables'] : array();
        $names = array();
        foreach ( $failed as $failure ) {
            if ( is_array( $failure ) && ! empty( $failure['table'] ) ) {
                $names[] = sanitize_text_field( $failure['table'] );
            }
        }
        echo '<div class="notice notice-error"><p><strong>WBSJ ACC:</strong> ' . esc_html__( 'ذخیره‌سازی تراکنشی آماده نیست. عملیات ثبت، ویرایش و قطعی‌سازی افزونه تا اصلاح موتور جدول‌ها متوقف شده است.', 'wbsj-acc' );
        if ( $names ) {
            echo ' ' . esc_html__( 'جدول‌های نیازمند بررسی:', 'wbsj-acc' ) . ' <code>' . esc_html( implode( ', ', $names ) ) . '</code>';
        }
        if ( is_array( $status ) && ! empty( $status['expected_table_count'] ) ) {
            echo ' ' . esc_html( sprintf( 'جدول‌های بررسی‌شده: %1$d از %2$d', absint( $status['table_count'] ?? 0 ), absint( $status['expected_table_count'] ) ) );
        }
        echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="wbsj_acc_retry_storage">';
        wp_nonce_field( 'wbsj_acc_retry_storage' );
        echo '<button class="button button-secondary">' . esc_html__( 'بررسی مجدد موتور جدول‌ها', 'wbsj-acc' ) . '</button></form></div>';
    }
);

add_action(
    'admin_post_wbsj_acc_retry_storage',
    static function () {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'فقط مدیرکل وردپرس می‌تواند مهاجرت موتور جدول‌ها را اجرا کند.', 'wbsj-acc' ), 403 );
        }
        check_admin_referer( 'wbsj_acc_retry_storage' );
        WBSJ_ACC_Database::activate();
        wp_safe_redirect( admin_url() );
        exit;
    }
);
