<?php

defined( 'ABSPATH' ) || exit;

final class WBSJ_ACC_Database {
    public static function table( $name ) {
        global $wpdb;
        return $wpdb->prefix . 'wbsj_acc_' . sanitize_key( $name );
    }

    /**
     * Canonical list of plugin-owned tables. Keep in sync with activate() schemas.
     */
    private static function expected_table_names() {
        return array(
            'customers',
            'suppliers',
            'products',
            'warehouses',
            'stock',
            'stock_movements',
            'invoices',
            'invoice_sequences',
            'invoice_items',
            'payments',
            'expenses',
            'accounts',
            'journal_entries',
            'journal_lines',
            'cash_bank_accounts',
            'treasury_transactions',
            'checks',
            'accounting_periods',
            'audit_logs',
            'import_batches',
            'stock_documents',
            'stock_document_items',
            'stock_reservations',
            'product_categories',
            'product_units',
            'product_barcodes',
            'product_attributes',
            'product_serials',
            'product_serial_events',
            'product_bundle_items',
            'product_price_history',
            'sales_returns',
            'sales_return_items',
            'return_stock_components',
            'return_refunds',
            'projects',
            'project_entries',
            'project_settlements',
            'bank_statement_lines',
            'telegram_users',
            'telegram_link_codes',
            'telegram_sessions',
            'telegram_logs',
            'telegram_updates',
            'telegram_outbox',
            'backup_logs',
            'sms_campaigns',
            'sms_logs',
            'invoice_share_links',
        );
    }

    /**
     * Whether every WBSJ ACC table has been verified as transactional InnoDB storage.
     */
    public static function transactional_storage_ready() {
        $status = get_option( 'wbsj_acc_transactional_storage', array() );
        return is_array( $status ) && ! empty( $status['ready'] );
    }

    /**
     * Convert legacy WBSJ ACC tables to InnoDB and verify the resulting engines.
     * The migration is deliberately scoped to this plugin's own table prefix.
     */
    public static function ensure_transactional_storage( $force = false, $expected_table_count = 0 ) {
        global $wpdb;
        $previous = get_option( 'wbsj_acc_transactional_storage', array() );
        $expected_table_count = absint( $expected_table_count ? $expected_table_count : get_option( 'wbsj_acc_expected_table_count', 0 ) );
        if ( ! $force && is_array( $previous ) && ! empty( $previous['attempted_at'] ) ) {
            $cooldown = ! empty( $previous['ready'] ) ? DAY_IN_SECONDS : HOUR_IN_SECONDS;
            if ( ( time() - absint( $previous['attempted_at'] ) ) < $cooldown ) {
                return ! empty( $previous['ready'] );
            }
        }

        $prefix = $wpdb->prefix . 'wbsj_acc_';
        $pattern = $wpdb->esc_like( $prefix ) . '%';
        $tables = $wpdb->get_results( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $pattern ) );
        if ( ! is_array( $tables ) || empty( $tables ) ) {
            update_option( 'wbsj_acc_transactional_storage', array(
                'ready' => false,
                'attempted_at' => time(),
                'checked_at' => current_time( 'mysql' ),
                'table_count' => 0,
                'expected_table_count' => $expected_table_count,
                'failed_tables' => array(),
                'error' => 'No WBSJ ACC tables were returned by SHOW TABLE STATUS.',
            ), false );
            return false;
        }

        $checked = 0;
        $failed = array();
        $actual_names = array();
        foreach ( $tables as $table_status ) {
            $table_name = isset( $table_status->Name ) ? (string) $table_status->Name : '';
            if ( 0 !== strpos( $table_name, $prefix ) || ! preg_match( '/^[A-Za-z0-9_]+$/', $table_name ) ) {
                continue;
            }
            $checked++;
            $actual_names[ $table_name ] = true;
            $engine = isset( $table_status->Engine ) ? strtolower( (string) $table_status->Engine ) : '';
            if ( 'innodb' !== $engine ) {
                $altered = $wpdb->query( 'ALTER TABLE `' . $table_name . '` ENGINE=InnoDB' );
                if ( false === $altered ) {
                    $failed[] = array( 'table' => $table_name, 'reason' => 'ALTER TABLE failed' );
                    continue;
                }
            }
            $verified = $wpdb->get_row( $wpdb->prepare( 'SHOW TABLE STATUS LIKE %s', $wpdb->esc_like( $table_name ) ) );
            $verified_engine = $verified && isset( $verified->Engine ) ? strtolower( (string) $verified->Engine ) : '';
            if ( 'innodb' !== $verified_engine ) {
                $failed[] = array( 'table' => $table_name, 'reason' => 'Engine verification failed' );
            }
        }

        if ( $expected_table_count >= count( self::expected_table_names() ) ) {
            foreach ( self::expected_table_names() as $expected_name ) {
                $full_name = $prefix . $expected_name;
                if ( ! isset( $actual_names[ $full_name ] ) ) {
                    $failed[] = array( 'table' => $full_name, 'reason' => 'Missing table' );
                }
            }
        }

        $ready = $checked > 0 && ( ! $expected_table_count || $checked >= $expected_table_count ) && empty( $failed );
        update_option( 'wbsj_acc_transactional_storage', array(
            'ready' => $ready,
            'attempted_at' => time(),
            'checked_at' => current_time( 'mysql' ),
            'table_count' => $checked,
            'expected_table_count' => $expected_table_count,
            'failed_tables' => $failed,
            'error' => $ready ? '' : 'One or more plugin tables could not be verified as InnoDB.',
        ), false );
        return $ready;
    }

    public static function begin_transaction() {
        global $wpdb;
        if ( ! self::transactional_storage_ready() ) {
            return new WP_Error( 'transactional_storage_unavailable', 'ذخیره‌سازی تراکنشی پایگاه داده آماده نیست. ابتدا وضعیت جدول‌های افزونه را بررسی کنید.' );
        }
        if ( false === $wpdb->query( 'START TRANSACTION' ) ) {
            return new WP_Error( 'transaction_start_failed', 'شروع تراکنش پایگاه داده انجام نشد.' );
        }
        return true;
    }

    public static function commit_transaction() {
        global $wpdb;
        if ( false === $wpdb->query( 'COMMIT' ) ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'transaction_commit_failed', 'ثبت نهایی تراکنش پایگاه داده انجام نشد؛ عملیات بازگردانی شد.' );
        }
        return true;
    }

    public static function rollback_transaction() {
        global $wpdb;
        return false !== $wpdb->query( 'ROLLBACK' );
    }

    public static function activate() {
        global $wpdb;
        update_option( 'wbsj_acc_transactional_storage', array(
            'ready' => false,
            'attempted_at' => time(),
            'checked_at' => current_time( 'mysql' ),
            'table_count' => 0,
            'expected_table_count' => 0,
            'failed_tables' => array(),
            'error' => 'Database migration is in progress.',
        ), false );
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();

        $schemas = array();
        $schemas[] = 'CREATE TABLE ' . self::table( 'customers' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            phone varchar(40) NOT NULL DEFAULT '',
            email varchar(190) NOT NULL DEFAULT '',
            national_id varchar(40) NOT NULL DEFAULT '',
            address text NULL,
            notes text NULL,
            customer_type varchar(30) NOT NULL DEFAULT 'normal',
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY name (name),
            KEY phone (phone),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'suppliers' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            phone varchar(40) NOT NULL DEFAULT '',
            email varchar(190) NOT NULL DEFAULT '',
            national_id varchar(40) NOT NULL DEFAULT '',
            address text NULL,
            notes text NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY name (name),
            KEY phone (phone),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'products' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            sku varchar(80) NOT NULL DEFAULT '',
            barcode varchar(100) NOT NULL DEFAULT '',
            name varchar(190) NOT NULL,
            alt_name varchar(190) NOT NULL DEFAULT '',
            category varchar(120) NOT NULL DEFAULT '',
            category_id bigint(20) unsigned NOT NULL DEFAULT 0,
            brand varchar(120) NOT NULL DEFAULT '',
            model varchar(120) NOT NULL DEFAULT '',
            unit varchar(40) NOT NULL DEFAULT 'عدد',
            notes text NULL,
            image_id bigint(20) unsigned NOT NULL DEFAULT 0,
            purchase_price bigint(20) unsigned NOT NULL DEFAULT 0,
            partner_price bigint(20) unsigned NOT NULL DEFAULT 0,
            wholesale_price bigint(20) unsigned NOT NULL DEFAULT 0,
            sale_price bigint(20) unsigned NOT NULL DEFAULT 0,
            min_stock decimal(18,3) NOT NULL DEFAULT 0,
            last_telegram_low_stock_date date NULL,
            track_stock tinyint(1) NOT NULL DEFAULT 1,
            unlimited_stock tinyint(1) NOT NULL DEFAULT 0,
            is_service tinyint(1) NOT NULL DEFAULT 0,
            is_bundle tinyint(1) NOT NULL DEFAULT 0,
            warranty_months smallint(5) unsigned NOT NULL DEFAULT 0,
            tax_item_id varchar(80) NOT NULL DEFAULT '',
            tax_percent decimal(7,3) NOT NULL DEFAULT 0,
            last_price_update varchar(60) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY sku (sku),
            KEY barcode (barcode),
            KEY name (name),
            KEY category_id (category_id),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'warehouses' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            code varchar(40) NOT NULL DEFAULT '',
            name varchar(190) NOT NULL,
            location varchar(255) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY code (code),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'stock' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            warehouse_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            quantity decimal(18,3) NOT NULL DEFAULT 0,
            average_cost bigint(20) unsigned NOT NULL DEFAULT 0,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY warehouse_product (warehouse_id,product_id),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'stock_movements' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            warehouse_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            source_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
            movement_type varchar(30) NOT NULL,
            quantity decimal(18,3) NOT NULL,
            unit_cost bigint(20) unsigned NOT NULL DEFAULT 0,
            reference_type varchar(30) NOT NULL DEFAULT '',
            reference_id bigint(20) unsigned NOT NULL DEFAULT 0,
            note text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY product_warehouse (product_id,warehouse_id),
            KEY source_item_id (source_item_id),
            KEY reference_lookup (reference_type,reference_id),
            KEY created_at (created_at)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'invoices' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            invoice_no varchar(40) NOT NULL,
            type varchar(20) NOT NULL,
            party_id bigint(20) unsigned NOT NULL,
            warehouse_id bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'draft',
            invoice_date date NOT NULL,
            subtotal bigint(20) unsigned NOT NULL DEFAULT 0,
            discount bigint(20) unsigned NOT NULL DEFAULT 0,
            tax bigint(20) unsigned NOT NULL DEFAULT 0,
            shipping bigint(20) unsigned NOT NULL DEFAULT 0,
            total bigint(20) unsigned NOT NULL DEFAULT 0,
            paid bigint(20) unsigned NOT NULL DEFAULT 0,
            due bigint(20) unsigned NOT NULL DEFAULT 0,
            last_telegram_reminder_date date NULL,
            deduct_stock tinyint(1) NOT NULL DEFAULT 0,
            project_id bigint(20) unsigned NOT NULL DEFAULT 0,
            request_key char(64) DEFAULT NULL,
            request_hash char(64) DEFAULT NULL,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY invoice_no (invoice_no),
            KEY type_status (type,status),
            KEY party_id (party_id),
            KEY invoice_date (invoice_date),
            KEY project_id (project_id),
            UNIQUE KEY request_key (request_key)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'invoice_sequences' ) . " (
            sequence_key varchar(20) NOT NULL,
            next_number bigint(20) unsigned NOT NULL DEFAULT 0,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (sequence_key)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'invoice_items' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            invoice_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            product_name varchar(190) NOT NULL,
            sku varchar(80) NOT NULL DEFAULT '',
            quantity decimal(18,3) NOT NULL,
            unit_price bigint(20) unsigned NOT NULL DEFAULT 0,
            discount bigint(20) unsigned NOT NULL DEFAULT 0,
            line_total bigint(20) unsigned NOT NULL DEFAULT 0,
            unit_cost bigint(20) unsigned NOT NULL DEFAULT 0,
            unit_id bigint(20) unsigned NOT NULL DEFAULT 0,
            unit_name varchar(80) NOT NULL DEFAULT '',
            unit_factor decimal(18,6) NOT NULL DEFAULT 1,
            base_quantity decimal(18,3) NOT NULL DEFAULT 0,
            serial_numbers text NULL,
            PRIMARY KEY  (id),
            KEY invoice_id (invoice_id),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'payments' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            invoice_id bigint(20) unsigned NOT NULL DEFAULT 0,
            party_id bigint(20) unsigned NOT NULL DEFAULT 0,
            direction varchar(10) NOT NULL,
            method varchar(30) NOT NULL DEFAULT 'cash',
            treasury_account_id bigint(20) unsigned NOT NULL DEFAULT 0,
            amount bigint(20) unsigned NOT NULL,
            payment_date date NOT NULL,
            account_title varchar(190) NOT NULL DEFAULT '',
            tracking_code varchar(100) NOT NULL DEFAULT '',
            request_key char(64) DEFAULT NULL,
            request_hash char(64) DEFAULT NULL,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY request_key (request_key),
            KEY invoice_id (invoice_id),
            KEY party_id (party_id),
            KEY payment_date (payment_date)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'expenses' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(190) NOT NULL,
            category varchar(120) NOT NULL DEFAULT '',
            amount bigint(20) unsigned NOT NULL,
            expense_date date NOT NULL,
            method varchar(30) NOT NULL DEFAULT 'cash',
            treasury_account_id bigint(20) unsigned NOT NULL DEFAULT 0,
            request_key char(64) DEFAULT NULL,
            request_hash char(64) DEFAULT NULL,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY request_key (request_key),
            KEY expense_date (expense_date),
            KEY category (category)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'accounts' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            code varchar(30) NOT NULL,
            name varchar(190) NOT NULL,
            account_type varchar(30) NOT NULL,
            parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
            level tinyint(3) unsigned NOT NULL DEFAULT 1,
            normal_balance varchar(10) NOT NULL DEFAULT 'debit',
            is_system tinyint(1) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            PRIMARY KEY  (id),
            UNIQUE KEY code (code),
            KEY parent_id (parent_id),
            KEY account_type (account_type),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'journal_entries' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            entry_no varchar(40) NOT NULL,
            source_type varchar(30) NOT NULL DEFAULT '',
            source_id bigint(20) unsigned NOT NULL DEFAULT 0,
            entry_date date NOT NULL,
            description varchar(255) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'posted',
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY entry_no (entry_no),
            KEY source (source_type,source_id),
            KEY entry_date (entry_date)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'journal_lines' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            entry_id bigint(20) unsigned NOT NULL,
            account_id bigint(20) unsigned NOT NULL,
            debit bigint(20) unsigned NOT NULL DEFAULT 0,
            credit bigint(20) unsigned NOT NULL DEFAULT 0,
            party_type varchar(20) NOT NULL DEFAULT '',
            party_id bigint(20) unsigned NOT NULL DEFAULT 0,
            description varchar(255) NOT NULL DEFAULT '',
            PRIMARY KEY  (id),
            KEY entry_id (entry_id),
            KEY account_id (account_id),
            KEY party (party_type,party_id)
        ) $charset;";

        $schemas[] = 'CREATE TABLE ' . self::table( 'cash_bank_accounts' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            account_type varchar(10) NOT NULL,
            name varchar(190) NOT NULL,
            bank_name varchar(120) NOT NULL DEFAULT '',
            account_number varchar(80) NOT NULL DEFAULT '',
            iban varchar(40) NOT NULL DEFAULT '',
            account_number_encrypted longtext NULL,
            iban_encrypted longtext NULL,
            chart_account_id bigint(20) unsigned NOT NULL,
            opening_balance bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY chart_account_id (chart_account_id),
            KEY account_type (account_type),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'treasury_transactions' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            treasury_account_id bigint(20) unsigned NOT NULL,
            direction varchar(20) NOT NULL,
            amount bigint(20) unsigned NOT NULL,
            transaction_date date NOT NULL,
            journal_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            related_account_id bigint(20) unsigned NOT NULL DEFAULT 0,
            reference varchar(100) NOT NULL DEFAULT '',
            description varchar(255) NOT NULL DEFAULT '',
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY treasury_account_id (treasury_account_id),
            KEY transaction_date (transaction_date),
            KEY journal_entry_id (journal_entry_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'checks' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            check_no varchar(100) NOT NULL,
            direction varchar(20) NOT NULL,
            amount bigint(20) unsigned NOT NULL,
            bank_name varchar(120) NOT NULL DEFAULT '',
            issuer varchar(190) NOT NULL DEFAULT '',
            beneficiary varchar(190) NOT NULL DEFAULT '',
            issue_date date NULL,
            due_date date NOT NULL,
            invoice_id bigint(20) unsigned NOT NULL DEFAULT 0,
            party_type varchar(20) NOT NULL DEFAULT '',
            party_id bigint(20) unsigned NOT NULL DEFAULT 0,
            treasury_account_id bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(24) NOT NULL DEFAULT 'registered',
            last_telegram_reminder_date date NULL,
            registration_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            journal_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NULL,
            PRIMARY KEY  (id),
            KEY check_no (check_no),
            KEY direction (direction),
            KEY due_date (due_date),
            KEY invoice_id (invoice_id),
            KEY status (status),
            KEY party (party_type,party_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'accounting_periods' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            name varchar(120) NOT NULL,
            start_date date NOT NULL,
            end_date date NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'open',
            year_end_status varchar(20) NOT NULL DEFAULT 'pending',
            closing_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            opening_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            closed_by bigint(20) unsigned NOT NULL DEFAULT 0,
            closed_at datetime NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY period_dates (start_date,end_date),
            KEY status (status)
        ) $charset;";

        $schemas[] = 'CREATE TABLE ' . self::table( 'audit_logs' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            event_key varchar(100) NOT NULL,
            object_type varchar(50) NOT NULL DEFAULT '',
            object_id bigint(20) unsigned NOT NULL DEFAULT 0,
            details text NULL,
            ip_address varchar(45) NOT NULL DEFAULT '',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY event_key (event_key),
            KEY object_ref (object_type,object_id),
            KEY created_at (created_at)
        ) $charset;";

        $schemas[] = 'CREATE TABLE ' . self::table( 'import_batches' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            file_name varchar(255) NOT NULL DEFAULT '',
            import_type varchar(30) NOT NULL DEFAULT 'inventory',
            treasury_account_id bigint(20) unsigned NOT NULL DEFAULT 0,
            file_sha256 char(64) NOT NULL DEFAULT '',
            statement_start_date date NULL,
            statement_end_date date NULL,
            opening_balance bigint(20) NOT NULL DEFAULT 0,
            closing_balance bigint(20) NOT NULL DEFAULT 0,
            deposits_total bigint(20) unsigned NOT NULL DEFAULT 0,
            withdrawals_total bigint(20) unsigned NOT NULL DEFAULT 0,
            balance_difference bigint(20) NOT NULL DEFAULT 0,
            batch_status varchar(20) NOT NULL DEFAULT 'completed',
            warehouse_id bigint(20) unsigned NOT NULL DEFAULT 0,
            duplicate_policy varchar(20) NOT NULL DEFAULT 'skip',
            stock_mode varchar(20) NOT NULL DEFAULT 'set',
            total_rows int(10) unsigned NOT NULL DEFAULT 0,
            created_rows int(10) unsigned NOT NULL DEFAULT 0,
            updated_rows int(10) unsigned NOT NULL DEFAULT 0,
            skipped_rows int(10) unsigned NOT NULL DEFAULT 0,
            error_rows int(10) unsigned NOT NULL DEFAULT 0,
            details longtext NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY created_at (created_at),
            KEY created_by (created_by)
        ) $charset;";

        $schemas[] = 'CREATE TABLE ' . self::table( 'stock_documents' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            document_no varchar(60) NOT NULL,
            document_type varchar(30) NOT NULL,
            warehouse_id bigint(20) unsigned NOT NULL,
            destination_warehouse_id bigint(20) unsigned NOT NULL DEFAULT 0,
            document_date date NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'posted',
            request_key char(64) DEFAULT NULL,
            request_hash char(64) DEFAULT NULL,
            note text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY document_no (document_no),
            KEY document_type (document_type),
            KEY warehouse_id (warehouse_id),
            KEY document_date (document_date),
            KEY status (status),
            UNIQUE KEY request_key (request_key)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'stock_document_items' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            document_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            product_name varchar(190) NOT NULL,
            quantity decimal(18,3) NOT NULL DEFAULT 0,
            quantity_delta decimal(18,3) NOT NULL DEFAULT 0,
            unit_cost bigint(20) unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY document_id (document_id),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'stock_reservations' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            warehouse_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            party_type varchar(20) NOT NULL DEFAULT 'customer',
            party_id bigint(20) unsigned NOT NULL DEFAULT 0,
            quantity_milli bigint(20) unsigned NOT NULL DEFAULT 0,
            fulfilled_milli bigint(20) unsigned NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            expires_at date NULL,
            note text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NULL,
            PRIMARY KEY  (id),
            KEY product_warehouse (product_id,warehouse_id),
            KEY party (party_type,party_id),
            KEY status_expiry (status,expires_at)
        ) $charset;";

        $schemas[] = 'CREATE TABLE ' . self::table( 'product_categories' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
            name varchar(190) NOT NULL,
            description text NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY parent_id (parent_id),
            KEY status (status),
            KEY name (name)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_units' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            product_id bigint(20) unsigned NOT NULL,
            unit_name varchar(80) NOT NULL,
            factor_to_base decimal(18,6) NOT NULL DEFAULT 1,
            is_purchase tinyint(1) NOT NULL DEFAULT 0,
            is_sale tinyint(1) NOT NULL DEFAULT 0,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY product_unit (product_id,unit_name),
            KEY product_id (product_id),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_barcodes' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            product_id bigint(20) unsigned NOT NULL,
            barcode varchar(120) NOT NULL,
            barcode_type varchar(30) NOT NULL DEFAULT 'EAN13',
            is_primary tinyint(1) NOT NULL DEFAULT 0,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY barcode (barcode),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_attributes' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            product_id bigint(20) unsigned NOT NULL,
            attribute_key varchar(80) NOT NULL,
            attribute_label varchar(120) NOT NULL,
            attribute_value varchar(255) NOT NULL DEFAULT '',
            updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY product_attribute (product_id,attribute_key),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_serials' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            product_id bigint(20) unsigned NOT NULL,
            warehouse_id bigint(20) unsigned NOT NULL DEFAULT 0,
            serial_no varchar(150) NOT NULL,
            status varchar(24) NOT NULL DEFAULT 'in_stock',
            purchase_invoice_id bigint(20) unsigned NOT NULL DEFAULT 0,
            purchase_invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
            sold_invoice_id bigint(20) unsigned NOT NULL DEFAULT 0,
            sold_invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
            warranty_months smallint(5) unsigned NOT NULL DEFAULT 0,
            warranty_start date NULL,
            warranty_end date NULL,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY serial_no (serial_no),
            KEY product_id (product_id),
            KEY warehouse_id (warehouse_id),
            KEY status (status),
            KEY purchase_invoice_id (purchase_invoice_id),
            KEY purchase_invoice_item_id (purchase_invoice_item_id),
            KEY sold_invoice_id (sold_invoice_id),
            KEY sold_invoice_item_id (sold_invoice_item_id),
            KEY warranty_end (warranty_end)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_serial_events' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            serial_id bigint(20) unsigned NOT NULL,
            event_type varchar(40) NOT NULL,
            invoice_id bigint(20) unsigned NOT NULL DEFAULT 0,
            invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
            return_id bigint(20) unsigned NOT NULL DEFAULT 0,
            return_item_id bigint(20) unsigned NOT NULL DEFAULT 0,
            event_date date NOT NULL,
            status_before varchar(24) NOT NULL DEFAULT '',
            status_after varchar(24) NOT NULL DEFAULT '',
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY serial_id (serial_id),
            KEY invoice_id (invoice_id),
            KEY return_id (return_id),
            KEY event_date (event_date)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_bundle_items' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            bundle_product_id bigint(20) unsigned NOT NULL,
            component_product_id bigint(20) unsigned NOT NULL,
            quantity decimal(18,3) NOT NULL DEFAULT 1,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY bundle_component (bundle_product_id,component_product_id),
            KEY component_product_id (component_product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'product_price_history' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            product_id bigint(20) unsigned NOT NULL,
            price_type varchar(30) NOT NULL,
            old_price bigint(20) unsigned NOT NULL DEFAULT 0,
            new_price bigint(20) unsigned NOT NULL DEFAULT 0,
            source varchar(30) NOT NULL DEFAULT 'manual',
            changed_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY product_price (product_id,price_type),
            KEY created_at (created_at)
        ) $charset;";


        $schemas[] = 'CREATE TABLE ' . self::table( 'sales_returns' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            return_no varchar(40) NOT NULL,
            invoice_id bigint(20) unsigned NOT NULL,
            return_type varchar(20) NOT NULL,
            party_id bigint(20) unsigned NOT NULL,
            warehouse_id bigint(20) unsigned NOT NULL DEFAULT 0,
            return_date date NOT NULL,
            amount bigint(20) unsigned NOT NULL DEFAULT 0,
            tax_amount bigint(20) unsigned NOT NULL DEFAULT 0,
            adjustment_amount bigint(20) unsigned NOT NULL DEFAULT 0,
            refundable_amount bigint(20) unsigned NOT NULL DEFAULT 0,
            refunded_amount bigint(20) unsigned NOT NULL DEFAULT 0,
            reason text NULL,
            status varchar(20) NOT NULL DEFAULT 'posted',
            journal_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY return_no (return_no),
            KEY invoice_id (invoice_id),
            KEY party (return_type,party_id),
            KEY return_date (return_date)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'sales_return_items' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            return_id bigint(20) unsigned NOT NULL,
            invoice_item_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            quantity decimal(18,3) NOT NULL,
            amount bigint(20) unsigned NOT NULL DEFAULT 0,
            disposition varchar(20) NOT NULL DEFAULT 'restock',
            notes text NULL,
            PRIMARY KEY  (id),
            KEY return_id (return_id),
            KEY invoice_item_id (invoice_item_id),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'return_stock_components' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            return_item_id bigint(20) unsigned NOT NULL,
            invoice_item_id bigint(20) unsigned NOT NULL,
            product_id bigint(20) unsigned NOT NULL,
            quantity decimal(18,3) NOT NULL,
            unit_cost bigint(20) unsigned NOT NULL DEFAULT 0,
            total_cost bigint(20) unsigned NOT NULL DEFAULT 0,
            movement_type varchar(30) NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY return_item_id (return_item_id),
            KEY invoice_item_id (invoice_item_id),
            KEY product_id (product_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'return_refunds' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            return_id bigint(20) unsigned NOT NULL,
            treasury_account_id bigint(20) unsigned NOT NULL,
            amount bigint(20) unsigned NOT NULL,
            method varchar(30) NOT NULL DEFAULT 'cash',
            payment_date date NOT NULL,
            tracking_code varchar(120) NOT NULL DEFAULT '',
            notes text NULL,
            journal_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            treasury_transaction_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY return_id (return_id),
            KEY treasury_account_id (treasury_account_id),
            KEY payment_date (payment_date),
            KEY journal_entry_id (journal_entry_id),
            KEY treasury_transaction_id (treasury_transaction_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'projects' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            project_no varchar(40) NOT NULL,
            title varchar(190) NOT NULL,
            customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
            address text NULL,
            manager varchar(190) NOT NULL DEFAULT '',
            start_date date NULL,
            due_date date NULL,
            status varchar(24) NOT NULL DEFAULT 'planned',
            budget bigint(20) unsigned NOT NULL DEFAULT 0,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY project_no (project_no),
            KEY customer_id (customer_id),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'project_entries' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            project_id bigint(20) unsigned NOT NULL,
            entry_type varchar(20) NOT NULL,
            entry_date date NOT NULL,
            title varchar(190) NOT NULL,
            amount bigint(20) unsigned NOT NULL DEFAULT 0,
            product_id bigint(20) unsigned NOT NULL DEFAULT 0,
            warehouse_id bigint(20) unsigned NOT NULL DEFAULT 0,
            quantity decimal(18,3) NOT NULL DEFAULT 0,
            notes text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY project_id (project_id),
            KEY entry_type (entry_type),
            KEY entry_date (entry_date)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'project_settlements' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            project_id bigint(20) unsigned NOT NULL,
            direction varchar(10) NOT NULL,
            treasury_account_id bigint(20) unsigned NOT NULL,
            amount bigint(20) unsigned NOT NULL,
            payment_date date NOT NULL,
            method varchar(20) NOT NULL DEFAULT 'bank',
            reference varchar(120) NOT NULL DEFAULT '',
            description varchar(255) NOT NULL DEFAULT '',
            journal_entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
            treasury_transaction_id bigint(20) unsigned NOT NULL DEFAULT 0,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY project_direction (project_id,direction),
            KEY treasury_account_id (treasury_account_id),
            KEY payment_date (payment_date),
            KEY journal_entry_id (journal_entry_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'bank_statement_lines' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            treasury_account_id bigint(20) unsigned NOT NULL,
            batch_id bigint(20) unsigned NOT NULL DEFAULT 0,
            source_row int(10) unsigned NOT NULL DEFAULT 0,
            statement_date date NOT NULL,
            direction varchar(10) NOT NULL,
            amount bigint(20) unsigned NOT NULL,
            reference varchar(120) NOT NULL DEFAULT '',
            description varchar(255) NOT NULL DEFAULT '',
            fingerprint char(64) DEFAULT NULL,
            matched_transaction_id bigint(20) unsigned NOT NULL DEFAULT 0,
            match_method varchar(20) NOT NULL DEFAULT '',
            match_confidence decimal(5,2) NOT NULL DEFAULT 0,
            matched_at datetime NULL,
            status varchar(20) NOT NULL DEFAULT 'unmatched',
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY treasury_date (treasury_account_id,statement_date),
            KEY batch_id (batch_id),
            KEY matched_transaction_id (matched_transaction_id),
            KEY status (status)
        ) $charset;";


        $schemas[] = 'CREATE TABLE ' . self::table( 'telegram_users' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            telegram_user_id bigint(20) unsigned NOT NULL,
            chat_id bigint(20) NOT NULL DEFAULT 0,
            wp_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            username varchar(190) NOT NULL DEFAULT '',
            first_name varchar(190) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'active',
            permissions longtext NULL,
            notify_invoice tinyint(1) NOT NULL DEFAULT 0,
            notify_payment tinyint(1) NOT NULL DEFAULT 0,
            notify_expense tinyint(1) NOT NULL DEFAULT 0,
            notify_stock tinyint(1) NOT NULL DEFAULT 0,
            daily_report tinyint(1) NOT NULL DEFAULT 0,
            report_time char(5) NOT NULL DEFAULT '08:00',
            last_daily_report_date date NULL,
            notify_low_stock tinyint(1) NOT NULL DEFAULT 0,
            notify_check_due tinyint(1) NOT NULL DEFAULT 0,
            notify_overdue_debt tinyint(1) NOT NULL DEFAULT 0,
            linked_at datetime NULL,
            last_seen_at datetime NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY telegram_user_id (telegram_user_id),
            KEY wp_user_id (wp_user_id),
            KEY status (status)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'telegram_link_codes' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            code_hash char(64) NOT NULL,
            wp_user_id bigint(20) unsigned NOT NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            expires_at datetime NOT NULL,
            used_at datetime NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY code_hash (code_hash),
            KEY wp_user_id (wp_user_id),
            KEY expires_at (expires_at)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'telegram_sessions' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            telegram_user_id bigint(20) unsigned NOT NULL,
            session_key char(64) NOT NULL,
            state varchar(80) NOT NULL DEFAULT 'idle',
            context longtext NULL,
            expires_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY session_key (session_key),
            KEY telegram_user_id (telegram_user_id),
            KEY expires_at (expires_at)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'telegram_logs' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            telegram_user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            chat_id bigint(20) NOT NULL DEFAULT 0,
            update_id bigint(20) unsigned NOT NULL DEFAULT 0,
            event_key varchar(80) NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'success',
            message text NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY telegram_user_id (telegram_user_id),
            KEY update_id (update_id),
            KEY event_key (event_key),
            KEY created_at (created_at)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'telegram_updates' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            update_id bigint(20) unsigned NOT NULL,
            received_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY update_id (update_id)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'telegram_outbox' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            chat_id bigint(20) NOT NULL,
            topic varchar(40) NOT NULL DEFAULT '',
            message_text longtext NOT NULL,
            parse_mode varchar(20) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'pending',
            attempts smallint(5) unsigned NOT NULL DEFAULT 0,
            next_attempt_at datetime NULL,
            sending_started_at datetime NULL,
            sent_at datetime NULL,
            last_error text NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status_next_attempt (status,next_attempt_at),
            KEY chat_id (chat_id)
        ) $charset;";

        $schemas[] = 'CREATE TABLE ' . self::table( 'backup_logs' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            filename varchar(190) NOT NULL DEFAULT '',
            backup_type varchar(30) NOT NULL DEFAULT 'manual',
            status varchar(20) NOT NULL DEFAULT 'complete',
            file_size bigint(20) unsigned NOT NULL DEFAULT 0,
            sha256 char(64) NOT NULL DEFAULT '',
            remote_provider varchar(20) NOT NULL DEFAULT '',
            remote_status varchar(20) NOT NULL DEFAULT 'none',
            remote_key varchar(500) NOT NULL DEFAULT '',
            remote_config longtext NULL,
            remote_message text NULL,
            message text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY status_created (status,created_at),
            KEY backup_type (backup_type)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'sms_campaigns' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            title varchar(190) NOT NULL DEFAULT '',
            campaign_type varchar(24) NOT NULL DEFAULT 'marketing',
            template_key varchar(40) NOT NULL DEFAULT '',
            message_text text NOT NULL,
            status varchar(20) NOT NULL DEFAULT 'queued',
            total_recipients int(10) unsigned NOT NULL DEFAULT 0,
            sent_count int(10) unsigned NOT NULL DEFAULT 0,
            failed_count int(10) unsigned NOT NULL DEFAULT 0,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            started_at datetime NULL,
            completed_at datetime NULL,
            updated_at datetime NULL,
            PRIMARY KEY  (id),
            KEY status_created (status,created_at),
            KEY campaign_type (campaign_type)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'sms_logs' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            campaign_id bigint(20) unsigned NOT NULL DEFAULT 0,
            customer_id bigint(20) unsigned NOT NULL DEFAULT 0,
            invoice_id bigint(20) unsigned NOT NULL DEFAULT 0,
            recipient_phone varchar(24) NOT NULL,
            message_text text NOT NULL,
            message_type varchar(24) NOT NULL DEFAULT 'manual',
            provider varchar(30) NOT NULL DEFAULT 'melipayamak',
            provider_rec_id varchar(80) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'pending',
            delivery_status varchar(30) NOT NULL DEFAULT '',
            response_code varchar(40) NOT NULL DEFAULT '',
            response_message text NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            sent_at datetime NULL,
            updated_at datetime NULL,
            PRIMARY KEY  (id),
            KEY campaign_status (campaign_id,status),
            KEY customer_created (customer_id,created_at),
            KEY invoice_id (invoice_id),
            KEY provider_rec_id (provider_rec_id),
            KEY status_created (status,created_at)
        ) $charset;";
        $schemas[] = 'CREATE TABLE ' . self::table( 'invoice_share_links' ) . " (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            invoice_id bigint(20) unsigned NOT NULL,
            token_hash char(64) NOT NULL,
            expires_at datetime NOT NULL,
            revoked_at datetime NULL,
            created_by bigint(20) unsigned NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            last_access_at datetime NULL,
            access_count int(10) unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            UNIQUE KEY token_hash (token_hash),
            KEY invoice_expiry (invoice_id,expires_at),
            KEY revoked_at (revoked_at)
        ) $charset;";

        foreach ( $schemas as $schema ) {
            dbDelta( $schema );
        }

        // 2.22.0: explicit SMS marketing consent and opt-out controls.
        $customer_table = self::table( 'customers' );
        $customer_columns = $wpdb->get_col( "SHOW COLUMNS FROM $customer_table", 0 );
        if ( ! in_array( 'sms_marketing_consent', (array) $customer_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $customer_table ADD sms_marketing_consent tinyint(1) NOT NULL DEFAULT 0" );
        }
        if ( ! in_array( 'sms_opt_out', (array) $customer_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $customer_table ADD sms_opt_out tinyint(1) NOT NULL DEFAULT 0" );
        }

        // 1.9.0: ensure legacy invoice/project and bank reconciliation columns exist.
        $invoice_table = self::table( 'invoices' );
        $invoice_columns = $wpdb->get_col( "SHOW COLUMNS FROM $invoice_table", 0 );
        if ( ! in_array( 'project_id', (array) $invoice_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $invoice_table ADD project_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER deduct_stock" );
        }
        $invoice_indexes = $wpdb->get_col( "SHOW INDEX FROM $invoice_table", 2 );
        if ( ! in_array( 'project_id', (array) $invoice_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $invoice_table ADD KEY project_id (project_id)" );
        }

        $statement_table = self::table( 'bank_statement_lines' );
        $statement_columns = $wpdb->get_col( "SHOW COLUMNS FROM $statement_table", 0 );
        $statement_additions = array(
            'fingerprint' => "ALTER TABLE $statement_table ADD fingerprint char(64) DEFAULT NULL AFTER description",
            'match_method' => "ALTER TABLE $statement_table ADD match_method varchar(20) NOT NULL DEFAULT '' AFTER matched_transaction_id",
            'match_confidence' => "ALTER TABLE $statement_table ADD match_confidence decimal(5,2) NOT NULL DEFAULT 0 AFTER match_method",
            'matched_at' => "ALTER TABLE $statement_table ADD matched_at datetime NULL AFTER match_confidence",
        );
        $statement_additions['batch_id'] = "ALTER TABLE $statement_table ADD batch_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER treasury_account_id";
        $statement_additions['source_row'] = "ALTER TABLE $statement_table ADD source_row int(10) unsigned NOT NULL DEFAULT 0 AFTER batch_id";
        foreach ( $statement_additions as $column_name => $sql ) {
            if ( ! in_array( $column_name, (array) $statement_columns, true ) ) {
                $wpdb->query( $sql );
            }
        }
        $statement_indexes = $wpdb->get_col( "SHOW INDEX FROM $statement_table", 2 );
        if ( ! in_array( 'batch_id', (array) $statement_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $statement_table ADD KEY batch_id (batch_id)" );
        }
        // Give legacy imported lines stable unique fingerprints before adding the unique key.
        $wpdb->query( "UPDATE $statement_table SET fingerprint=SHA2(CONCAT('legacy:',id),256) WHERE fingerprint IS NULL OR fingerprint=''" );
        $statement_indexes = $wpdb->get_col( "SHOW INDEX FROM $statement_table", 2 );
        if ( ! in_array( 'statement_fingerprint', (array) $statement_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $statement_table ADD UNIQUE KEY statement_fingerprint (treasury_account_id,fingerprint)" );
        }

        $batch_table = self::table( 'import_batches' );
        $batch_columns = $wpdb->get_col( "SHOW COLUMNS FROM $batch_table", 0 );
        $batch_additions = array(
            'import_type' => "ALTER TABLE $batch_table ADD import_type varchar(30) NOT NULL DEFAULT 'inventory' AFTER file_name",
            'treasury_account_id' => "ALTER TABLE $batch_table ADD treasury_account_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER import_type",
            'file_sha256' => "ALTER TABLE $batch_table ADD file_sha256 char(64) NOT NULL DEFAULT '' AFTER treasury_account_id",
            'statement_start_date' => "ALTER TABLE $batch_table ADD statement_start_date date NULL AFTER file_sha256",
            'statement_end_date' => "ALTER TABLE $batch_table ADD statement_end_date date NULL AFTER statement_start_date",
            'opening_balance' => "ALTER TABLE $batch_table ADD opening_balance bigint(20) NOT NULL DEFAULT 0 AFTER statement_end_date",
            'closing_balance' => "ALTER TABLE $batch_table ADD closing_balance bigint(20) NOT NULL DEFAULT 0 AFTER opening_balance",
            'deposits_total' => "ALTER TABLE $batch_table ADD deposits_total bigint(20) unsigned NOT NULL DEFAULT 0 AFTER closing_balance",
            'withdrawals_total' => "ALTER TABLE $batch_table ADD withdrawals_total bigint(20) unsigned NOT NULL DEFAULT 0 AFTER deposits_total",
            'balance_difference' => "ALTER TABLE $batch_table ADD balance_difference bigint(20) NOT NULL DEFAULT 0 AFTER withdrawals_total",
            'batch_status' => "ALTER TABLE $batch_table ADD batch_status varchar(20) NOT NULL DEFAULT 'completed' AFTER balance_difference",
        );
        foreach ( $batch_additions as $column_name => $sql ) {
            if ( ! in_array( $column_name, (array) $batch_columns, true ) ) {
                $wpdb->query( $sql );
            }
        }
        $batch_indexes = $wpdb->get_col( "SHOW INDEX FROM $batch_table", 2 );
        if ( ! in_array( 'import_type', (array) $batch_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $batch_table ADD KEY import_type (import_type)" );
        }

        foreach ( array( 'customers', 'suppliers' ) as $contact_table_name ) {
            $contact_table = self::table( $contact_table_name );
            $contact_columns = $wpdb->get_col( "SHOW COLUMNS FROM $contact_table", 0 );
            $extra_columns = array(
                'company_name' => "ALTER TABLE $contact_table ADD company_name varchar(190) NOT NULL DEFAULT ''",
                'landline' => "ALTER TABLE $contact_table ADD landline varchar(40) NOT NULL DEFAULT ''",
                'postal_code' => "ALTER TABLE $contact_table ADD postal_code varchar(20) NOT NULL DEFAULT ''",
                'group_name' => "ALTER TABLE $contact_table ADD group_name varchar(100) NOT NULL DEFAULT ''",
                'credit_limit' => "ALTER TABLE $contact_table ADD credit_limit bigint(20) unsigned NOT NULL DEFAULT 0",
                'discount_percent' => "ALTER TABLE $contact_table ADD discount_percent decimal(7,3) NOT NULL DEFAULT 0",
                'bank_details' => "ALTER TABLE $contact_table ADD bank_details text NULL",
            );
            foreach ( $extra_columns as $column_name => $sql ) {
                if ( ! in_array( $column_name, (array) $contact_columns, true ) ) {
                    $wpdb->query( $sql );
                }
            }
        }
        $movement_table = self::table( 'stock_movements' );
        $movement_columns = $wpdb->get_col( "SHOW COLUMNS FROM $movement_table", 0 );
        if ( ! in_array( 'source_item_id', (array) $movement_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $movement_table ADD source_item_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER product_id" );
        }
        $movement_indexes = $wpdb->get_col( "SHOW INDEX FROM $movement_table", 2 );
        if ( ! in_array( 'source_item_id', (array) $movement_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $movement_table ADD KEY source_item_id (source_item_id)" );
        }
        $product_table = self::table( 'products' );
        $product_columns = $wpdb->get_col( "SHOW COLUMNS FROM $product_table", 0 );
        if ( ! in_array( 'warranty_months', (array) $product_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $product_table ADD warranty_months smallint(5) unsigned NOT NULL DEFAULT 0 AFTER is_bundle" );
        }
        $serial_table = self::table( 'product_serials' );
        $serial_columns = $wpdb->get_col( "SHOW COLUMNS FROM $serial_table", 0 );
        if ( ! in_array( 'purchase_invoice_item_id', (array) $serial_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $serial_table ADD purchase_invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER purchase_invoice_id" );
        }
        if ( ! in_array( 'sold_invoice_item_id', (array) $serial_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $serial_table ADD sold_invoice_item_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER sold_invoice_id" );
        }
        $serial_indexes = $wpdb->get_col( "SHOW INDEX FROM $serial_table", 2 );
        if ( ! in_array( 'purchase_invoice_item_id', (array) $serial_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $serial_table ADD KEY purchase_invoice_item_id (purchase_invoice_item_id)" );
        }
        if ( ! in_array( 'sold_invoice_item_id', (array) $serial_indexes, true ) ) {
            $wpdb->query( "ALTER TABLE $serial_table ADD KEY sold_invoice_item_id (sold_invoice_item_id)" );
        }
        $return_table = self::table( 'sales_returns' );
        $return_columns = $wpdb->get_col( "SHOW COLUMNS FROM $return_table", 0 );
        if ( ! in_array( 'refundable_amount', (array) $return_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $return_table ADD refundable_amount bigint(20) unsigned NOT NULL DEFAULT 0 AFTER amount" );
        }
        if ( ! in_array( 'refunded_amount', (array) $return_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $return_table ADD refunded_amount bigint(20) unsigned NOT NULL DEFAULT 0 AFTER refundable_amount" );
        }
        $invoice_table = self::table( 'invoices' );
        $invoice_columns = $wpdb->get_col( "SHOW COLUMNS FROM $invoice_table", 0 );
        if ( ! in_array( 'project_id', (array) $invoice_columns, true ) ) {
            $wpdb->query( "ALTER TABLE $invoice_table ADD project_id bigint(20) unsigned NOT NULL DEFAULT 0 AFTER warehouse_id" );
        }

        self::seed_accounts();
        $wpdb->query( 'UPDATE ' . self::table( 'accounts' ) . " SET normal_balance = CASE WHEN account_type IN ('asset','expense') THEN 'debit' ELSE 'credit' END" );
        $wpdb->query( 'UPDATE ' . self::table( 'accounts' ) . " SET is_system = 1 WHERE code IN ('1000','1100','1130','1200','2000','2020','2100','3000','4000','5000','6000')" );
        self::seed_default_warehouse();
        self::add_capabilities();
        add_option( 'wbsj_acc_settings', array(
            'business_name' => get_bloginfo( 'name' ),
            'business_phone' => '',
            'business_address' => '',
            'currency' => 'ریال',
            'allow_negative_stock' => 0,
        ) );
        // 2.13.2: existing monetary columns are canonical Rials. Correct the
        // legacy forced-Toman display setting once; never rewrite financial data.
        if ( ! get_option( 'wbsj_acc_currency_rial_storage_migrated' ) ) {
            $currency_settings = get_option( 'wbsj_acc_settings', array() );
            if ( ! is_array( $currency_settings ) ) {
                $currency_settings = array();
            }
            $currency_settings['currency'] = 'ریال';
            update_option( 'wbsj_acc_settings', $currency_settings, false );
            add_option( 'wbsj_acc_currency_rial_storage_migrated', 1, '', false );
        }
        // 2.2.0: transaction safety requires every plugin-owned table to use InnoDB.
        update_option( 'wbsj_acc_expected_table_count', count( $schemas ), false );
        self::ensure_transactional_storage( true, count( $schemas ) );
        update_option( 'wbsj_acc_db_version', WBSJ_ACC_VERSION );
    }

    private static function seed_accounts() {
        global $wpdb;
        $table = self::table( 'accounts' );
        $accounts = array(
            array( '1000', 'صندوق و بانک', 'asset' ),
            array( '1100', 'حساب‌های دریافتنی', 'asset' ),
            array( '1130', 'چک‌های دریافتنی', 'asset' ),
            array( '1200', 'موجودی کالا', 'asset' ),
            array( '2000', 'حساب‌های پرداختنی', 'liability' ),
            array( '2020', 'چک‌های پرداختنی', 'liability' ),
            array( '2100', 'مالیات پرداختنی', 'liability' ),
            array( '3000', 'سرمایه و حقوق مالکانه', 'equity' ),
            array( '3100', 'سود و زیان انباشته', 'equity' ),
            array( '4000', 'درآمد فروش', 'revenue' ),
            array( '4100', 'برگشت از فروش و تخفیفات', 'revenue' ),
            array( '5000', 'بهای تمام‌شده کالای فروش‌رفته', 'expense' ),
            array( '6000', 'هزینه‌های عملیاتی', 'expense' ),
        );
        foreach ( $accounts as $account ) {
            $exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE code = %s", $account[0] ) );
            if ( ! $exists ) {
                $wpdb->insert( $table, array( 'code' => $account[0], 'name' => $account[1], 'account_type' => $account[2] ), array( '%s', '%s', '%s' ) );
            }
        }
    }

    private static function seed_default_warehouse() {
        global $wpdb;
        $table = self::table( 'warehouses' );
        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $table" );
        if ( 0 === $count ) {
            $wpdb->insert( $table, array(
                'code' => 'MAIN',
                'name' => 'انبار اصلی',
                'location' => '',
                'status' => 'active',
                'created_at' => current_time( 'mysql' ),
            ) );
        }
    }

    private static function role_profiles() {
        return array(
            'wbsj_acc_manager' => array(
                'label' => 'مدیر سامانه WBSJ ACC',
                'description' => 'دسترسی کامل به همه بخش‌های افزونه؛ بدون اعطای دسترسی مدیرکل وردپرس.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_manage', 'wbsj_acc_manage_access', 'wbsj_acc_reports', 'wbsj_acc_finance',
                    'wbsj_acc_inventory', 'wbsj_acc_sales', 'wbsj_acc_purchases', 'wbsj_acc_contacts',
                    'wbsj_acc_settings', 'wbsj_acc_import_export', 'wbsj_acc_catalog_manage',
                    'wbsj_acc_returns', 'wbsj_acc_projects', 'wbsj_acc_reconciliation',
                    'wbsj_acc_accounting', 'wbsj_acc_treasury', 'wbsj_acc_checks', 'wbsj_acc_periods',
                    'wbsj_acc_add_payment', 'wbsj_acc_add_expense', 'wbsj_acc_issue_invoice',
                    'wbsj_acc_adjust_stock', 'wbsj_acc_create_project', 'wbsj_acc_add_project_entry',
                    'wbsj_acc_settle_project', 'wbsj_acc_create_stock_document', 'wbsj_acc_reserve_stock',
                    'wbsj_acc_release_reservation', 'wbsj_acc_export_report', 'wbsj_acc_export_products',
                    'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_edit_sales', 'wbsj_acc_issue_sales',
                    'wbsj_acc_view_purchases', 'wbsj_acc_create_purchases', 'wbsj_acc_edit_purchases', 'wbsj_acc_issue_purchases',
                    'wbsj_acc_view_finance', 'wbsj_acc_create_payment', 'wbsj_acc_create_expense', 'wbsj_acc_view_customer_debt',
                    'wbsj_acc_view_stock', 'wbsj_acc_manage_stock_documents', 'wbsj_acc_manage_products', 'wbsj_acc_view_accounting', 'wbsj_acc_manage_accounting',
                    'wbsj_acc_view_purchase_price', 'wbsj_acc_view_profit', 'wbsj_acc_export_data', 'wbsj_acc_manage_checks', 'wbsj_acc_manage_backups',
                    'wbsj_acc_view_audit_logs', 'wbsj_acc_manage_audit_logs',
                ),
            ),
            'wbsj_acc_accountant' => array(
                'label' => 'حسابدار',
                'description' => 'امور مالی، حسابداری، خزانه، چک، دوره مالی و گزارش‌ها.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_reports', 'wbsj_acc_finance', 'wbsj_acc_contacts', 'wbsj_acc_import_export',
                    'wbsj_acc_returns', 'wbsj_acc_reconciliation', 'wbsj_acc_accounting',
                    'wbsj_acc_treasury', 'wbsj_acc_checks', 'wbsj_acc_periods',
                    'wbsj_acc_add_payment', 'wbsj_acc_add_expense', 'wbsj_acc_export_report',
                    'wbsj_acc_view_sales', 'wbsj_acc_view_purchases', 'wbsj_acc_view_finance', 'wbsj_acc_create_payment',
                    'wbsj_acc_create_expense', 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_stock', 'wbsj_acc_view_accounting',
                    'wbsj_acc_manage_accounting', 'wbsj_acc_view_purchase_price', 'wbsj_acc_view_profit', 'wbsj_acc_export_data', 'wbsj_acc_manage_checks',
                ),
            ),
            'wbsj_acc_sales' => array(
                'label' => 'کارشناس فروش',
                'description' => 'ثبت و پیگیری فروش، مشاهده مشتریان و موجودی مجاز؛ بدون دسترسی به قیمت خرید.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_sales', 'wbsj_acc_contacts',
                    'wbsj_acc_returns', 'wbsj_acc_issue_invoice', 'wbsj_acc_add_payment',
                    'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_edit_sales', 'wbsj_acc_issue_sales',
                    'wbsj_acc_create_payment', 'wbsj_acc_view_customer_debt', 'wbsj_acc_view_stock',
                ),
            ),
            'wbsj_acc_purchasing' => array(
                'label' => 'کارشناس خرید',
                'description' => 'ثبت فاکتورهای خرید، تأمین‌کنندگان و پیگیری برگشت خرید.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_purchases', 'wbsj_acc_contacts', 'wbsj_acc_returns', 'wbsj_acc_catalog_manage',
                    'wbsj_acc_view_purchases', 'wbsj_acc_create_purchases', 'wbsj_acc_edit_purchases', 'wbsj_acc_issue_purchases',
                    'wbsj_acc_view_stock', 'wbsj_acc_view_purchase_price', 'wbsj_acc_manage_products',
                ),
            ),
            'wbsj_acc_warehouse' => array(
                'label' => 'مسئول انبار',
                'description' => 'کالا، انبارها، اسناد گردش، رزرو و ورود و خروج اطلاعات انبار.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_inventory', 'wbsj_acc_catalog_manage',
                    'wbsj_acc_import_export', 'wbsj_acc_adjust_stock', 'wbsj_acc_create_stock_document',
                    'wbsj_acc_reserve_stock', 'wbsj_acc_release_reservation',
                    'wbsj_acc_view_stock', 'wbsj_acc_manage_stock_documents', 'wbsj_acc_manage_products',
                ),
            ),
            'wbsj_acc_project_manager' => array(
                'label' => 'مدیر پروژه',
                'description' => 'مدیریت پروژه‌ها و ثبت رویدادهای مالی پروژه؛ بدون دسترسی خودکار به گزارش‌های جامع مالی.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_projects', 'wbsj_acc_contacts',
                    'wbsj_acc_create_project', 'wbsj_acc_add_project_entry', 'wbsj_acc_settle_project',
                ),
            ),
            'wbsj_acc_cashier' => array(
                'label' => 'صندوقدار',
                'description' => 'ثبت دریافت‌ها و پرداخت‌های مجاز و مشاهده بخش‌های عملیاتی صندوق؛ بدون دسترسی به قیمت خرید کالا.',
                'caps' => array(
                    'wbsj_acc_access', 'wbsj_acc_add_payment',
                    'wbsj_acc_create_payment', 'wbsj_acc_view_customer_debt',
                ),
            ),
        );
    }

    /**
     * Keep WordPress' menu-level capability checks aligned with WBSJ ACC's
     * existing authorization model. WordPress administrators already pass
     * the plugin's page/action guards through manage_options; the filter makes
     * that same decision visible to add_menu_page()/add_submenu_page().
     *
     * The dedicated WBSJ ACC Manager role receives plugin capabilities only;
     * it is never granted WordPress manage_options.
     */
    /**
     * Whether a WordPress user has the dedicated WBSJ ACC cashier profile.
     * The cashier profile is a hard restriction for purchase-cost visibility,
     * even if another assigned role or manage_options would normally grant it.
     */
    public static function is_cashier_user( $user = null ) {
        if ( null === $user && function_exists( 'wp_get_current_user' ) ) {
            $user = wp_get_current_user();
        } elseif ( is_numeric( $user ) && function_exists( 'get_user_by' ) ) {
            $user = get_user_by( 'id', absint( $user ) );
        }

        return is_object( $user ) && in_array( 'wbsj_acc_cashier', (array) ( $user->roles ?? array() ), true );
    }

    /**
     * Central purchase-price permission check. Never expose purchase cost to a
     * user carrying the cashier profile, including users with multiple roles.
     */
    public static function can_view_purchase_price( $user = null ) {
        if ( self::is_cashier_user( $user ) ) {
            return false;
        }

        if ( null === $user && function_exists( 'current_user_can' ) ) {
            return current_user_can( 'wbsj_acc_view_purchase_price' ) || current_user_can( 'manage_options' );
        }

        if ( is_object( $user ) && function_exists( 'user_can' ) ) {
            return user_can( $user, 'wbsj_acc_view_purchase_price' ) || user_can( $user, 'manage_options' );
        }

        return false;
    }

    public static function filter_privileged_user_capabilities( $allcaps, $caps, $args, $user ) {
        $roles = ( is_object( $user ) && isset( $user->roles ) ) ? (array) $user->roles : array();
        $is_cashier = in_array( 'wbsj_acc_cashier', $roles, true );
        $is_wordpress_admin = ! empty( $allcaps['manage_options'] ) || in_array( 'administrator', $roles, true );
        $is_wbsj_manager = in_array( 'wbsj_acc_manager', $roles, true );

        if ( ! $is_wordpress_admin && ! $is_wbsj_manager ) {
            if ( $is_cashier ) {
                $allcaps['wbsj_acc_view_purchase_price'] = false;
            }
            return $allcaps;
        }

        foreach ( self::all_capabilities() as $capability ) {
            $allcaps[ $capability ] = true;
        }

        // The cashier restriction must win over administrator/manager fallbacks.
        if ( $is_cashier ) {
            $allcaps['wbsj_acc_view_purchase_price'] = false;
        }

        return $allcaps;
    }

    private static function all_capabilities() {
        return array(
            'wbsj_acc_access', 'wbsj_acc_manage', 'wbsj_acc_manage_access', 'wbsj_acc_view_any_invoice', 'wbsj_acc_create_any_invoice', 'wbsj_acc_view_or_manage_stock', 'wbsj_acc_access_payments', 'wbsj_acc_access_expenses', 'wbsj_acc_view_reports', 'wbsj_acc_view_treasury', 'wbsj_acc_reports', 'wbsj_acc_finance',
            'wbsj_acc_inventory', 'wbsj_acc_sales', 'wbsj_acc_purchases', 'wbsj_acc_contacts',
            'wbsj_acc_settings', 'wbsj_acc_import_export', 'wbsj_acc_catalog_manage',
            'wbsj_acc_returns', 'wbsj_acc_projects', 'wbsj_acc_reconciliation',
            'wbsj_acc_accounting', 'wbsj_acc_treasury', 'wbsj_acc_checks', 'wbsj_acc_periods',
            'wbsj_acc_add_payment', 'wbsj_acc_add_expense', 'wbsj_acc_issue_invoice',
            'wbsj_acc_adjust_stock', 'wbsj_acc_create_project', 'wbsj_acc_add_project_entry',
            'wbsj_acc_settle_project', 'wbsj_acc_create_stock_document', 'wbsj_acc_reserve_stock',
            'wbsj_acc_release_reservation', 'wbsj_acc_export_report', 'wbsj_acc_export_products',
            'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_edit_sales', 'wbsj_acc_issue_sales',
            'wbsj_acc_view_purchases', 'wbsj_acc_create_purchases', 'wbsj_acc_edit_purchases', 'wbsj_acc_issue_purchases',
            'wbsj_acc_view_finance', 'wbsj_acc_create_payment', 'wbsj_acc_create_expense', 'wbsj_acc_view_customer_debt',
            'wbsj_acc_view_stock', 'wbsj_acc_manage_stock_documents', 'wbsj_acc_manage_products', 'wbsj_acc_view_accounting', 'wbsj_acc_manage_accounting',
            'wbsj_acc_view_purchase_price', 'wbsj_acc_view_profit', 'wbsj_acc_export_data', 'wbsj_acc_manage_checks', 'wbsj_acc_manage_backups',
            'wbsj_acc_view_audit_logs', 'wbsj_acc_manage_audit_logs',
        );
    }

    public static function refresh_role_capabilities() {
        self::add_capabilities();
    }

    /**
     * Repair WBSJ capabilities for the authenticated administrator/plugin manager
     * before WordPress evaluates submenu access. Only privileged roles are repaired;
     * ordinary users never receive additional permissions.
     */
    public static function repair_current_user_capabilities() {
        if ( ! function_exists( 'wp_get_current_user' ) ) {
            return false;
        }

        $user = wp_get_current_user();
        if ( ! $user || empty( $user->ID ) ) {
            return false;
        }

        $changed = false;
        $needs_profile_refresh = false;
        $profiles = self::role_profiles();
        $overrides = get_option( 'wbsj_acc_role_cap_overrides', array() );
        $fine_caps = array(
            'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_edit_sales', 'wbsj_acc_issue_sales',
            'wbsj_acc_view_purchases', 'wbsj_acc_create_purchases', 'wbsj_acc_edit_purchases', 'wbsj_acc_issue_purchases',
            'wbsj_acc_view_finance', 'wbsj_acc_create_payment', 'wbsj_acc_create_expense', 'wbsj_acc_view_customer_debt',
            'wbsj_acc_view_stock', 'wbsj_acc_manage_stock_documents', 'wbsj_acc_manage_products',
            'wbsj_acc_view_accounting', 'wbsj_acc_manage_accounting', 'wbsj_acc_view_purchase_price',
            'wbsj_acc_view_profit', 'wbsj_acc_export_data', 'wbsj_acc_manage_checks', 'wbsj_acc_manage_backups',
            'wbsj_acc_view_audit_logs', 'wbsj_acc_manage_audit_logs',
        );

        $derived_capabilities = array(
            'wbsj_acc_view_any_invoice' => array( 'any', array( 'wbsj_acc_view_sales', 'wbsj_acc_view_purchases' ) ),
            'wbsj_acc_create_any_invoice' => array( 'any', array( 'wbsj_acc_create_sales', 'wbsj_acc_create_purchases' ) ),
            'wbsj_acc_view_or_manage_stock' => array( 'any', array( 'wbsj_acc_view_stock', 'wbsj_acc_manage_products' ) ),
            'wbsj_acc_access_payments' => array( 'any', array( 'wbsj_acc_create_payment', 'wbsj_acc_view_finance' ) ),
            'wbsj_acc_access_expenses' => array( 'any', array( 'wbsj_acc_create_expense', 'wbsj_acc_view_finance' ) ),
            'wbsj_acc_view_reports' => array( 'all', array( 'wbsj_acc_reports', 'wbsj_acc_view_profit' ) ),
            'wbsj_acc_view_treasury' => array( 'all', array( 'wbsj_acc_view_finance', 'wbsj_acc_treasury' ) ),
        );

        foreach ( (array) $user->roles as $role_slug ) {
            $role_slug = sanitize_key( $role_slug );
            $role = get_role( $role_slug );
            if ( ! $role ) {
                continue;
            }

            // WordPress administrators (including custom roles with manage_options)
            // are expected to retain the complete WBSJ ACC administrator capability set.
            if ( 'administrator' === $role_slug || $role->has_cap( 'manage_options' ) ) {
                foreach ( self::all_capabilities() as $capability ) {
                    if ( ! $role->has_cap( $capability ) ) {
                        $role->add_cap( $capability );
                        $changed = true;
                    }
                }
            }

            // Repair a WBSJ profile only when one of its non-overridden base grants
            // is missing. Explicit fine-grained role overrides remain authoritative.
            if ( isset( $profiles[ $role_slug ] ) ) {
                $enabled_overrides = isset( $overrides[ $role_slug ] ) && is_array( $overrides[ $role_slug ] )
                    ? array_map( 'sanitize_key', $overrides[ $role_slug ] )
                    : null;

                foreach ( $profiles[ $role_slug ]['caps'] as $capability ) {
                    if ( in_array( $capability, $fine_caps, true ) && null !== $enabled_overrides && ! in_array( $capability, $enabled_overrides, true ) ) {
                        continue;
                    }
                    if ( ! $role->has_cap( $capability ) ) {
                        $needs_profile_refresh = true;
                        break;
                    }
                }

                foreach ( $derived_capabilities as $derived_capability => $rule ) {
                    $checks = array_map(
                        static function ( $capability ) use ( $role ) {
                            return $role->has_cap( $capability );
                        },
                        $rule[1]
                    );
                    $expected = ( 'all' === $rule[0] )
                        ? ! in_array( false, $checks, true )
                        : in_array( true, $checks, true );
                    if ( $expected !== $role->has_cap( $derived_capability ) ) {
                        $needs_profile_refresh = true;
                        break;
                    }
                }
            }
        }

        if ( $needs_profile_refresh ) {
            self::add_capabilities();
            $changed = true;
        }

        if ( $changed && method_exists( $user, 'get_role_caps' ) ) {
            $user->get_role_caps();
        }

        return $changed;
    }

    private static function add_capabilities() {
        $all_caps = self::all_capabilities();
        $administrator = get_role( 'administrator' );
        if ( $administrator ) {
            foreach ( $all_caps as $cap ) {
                $administrator->add_cap( $cap );
            }
        }
        foreach ( self::role_profiles() as $slug => $profile ) {
            add_role( $slug, $profile['label'], array( 'read' => true ) );
            $role = get_role( $slug );
            if ( $role ) {
                foreach ( $profile['caps'] as $cap ) {
                    $role->add_cap( $cap );
                }
            }
        }
        $fine_caps = array(
            'wbsj_acc_view_sales', 'wbsj_acc_create_sales', 'wbsj_acc_edit_sales', 'wbsj_acc_issue_sales',
            'wbsj_acc_view_purchases', 'wbsj_acc_create_purchases', 'wbsj_acc_edit_purchases', 'wbsj_acc_issue_purchases',
            'wbsj_acc_view_finance', 'wbsj_acc_create_payment', 'wbsj_acc_create_expense', 'wbsj_acc_view_customer_debt',
            'wbsj_acc_view_stock', 'wbsj_acc_manage_stock_documents', 'wbsj_acc_manage_products',
            'wbsj_acc_view_accounting', 'wbsj_acc_manage_accounting', 'wbsj_acc_view_purchase_price',
            'wbsj_acc_view_profit', 'wbsj_acc_export_data', 'wbsj_acc_manage_checks', 'wbsj_acc_manage_backups',
            'wbsj_acc_view_audit_logs', 'wbsj_acc_manage_audit_logs',
        );
        // Remove legacy broad grants that are intentionally replaced by the granular permission model.
        $sales_role = get_role( 'wbsj_acc_sales' );
        if ( $sales_role ) {
            $sales_role->remove_cap( 'wbsj_acc_catalog_manage' );
        }
        $project_role = get_role( 'wbsj_acc_project_manager' );
        if ( $project_role ) {
            $project_role->remove_cap( 'wbsj_acc_reports' );
        }
        $overrides = get_option( 'wbsj_acc_role_cap_overrides', array() );
        // These audit permissions did not exist in older releases. Migrate the
        // existing full WBSJ manager profile once so prior fine-grained role
        // overrides do not accidentally hide the new LOG page from managers.
        if ( ! get_option( 'wbsj_acc_audit_caps_migrated' ) ) {
            if ( is_array( $overrides ) && isset( $overrides['wbsj_acc_manager'] ) && is_array( $overrides['wbsj_acc_manager'] ) ) {
                // These permissions did not exist in older releases. Add them once
                // to a previously customized full-manager profile; they can then be
                // changed normally from the role-permissions screen.
                $overrides['wbsj_acc_manager'] = array_values( array_unique( array_merge( $overrides['wbsj_acc_manager'], array( 'wbsj_acc_view_audit_logs', 'wbsj_acc_manage_audit_logs' ) ) ) );
                if ( function_exists( 'update_option' ) ) {
                    update_option( 'wbsj_acc_role_cap_overrides', $overrides, false );
                }
            }
            if ( function_exists( 'update_option' ) ) {
                update_option( 'wbsj_acc_audit_caps_migrated', 1, false );
            }
        }
        if ( is_array( $overrides ) ) {
            foreach ( $overrides as $slug => $enabled_caps ) {
                $role = get_role( sanitize_key( $slug ) );
                if ( ! $role || ! is_array( $enabled_caps ) ) {
                    continue;
                }
                foreach ( $fine_caps as $cap ) {
                    $role->remove_cap( $cap );
                }
                foreach ( array_intersect( $fine_caps, array_map( 'sanitize_key', $enabled_caps ) ) as $cap ) {
                    $role->add_cap( $cap );
                }
            }
        }

        // Purchase-price visibility is never configurable for the cashier profile.
        $cashier_role = get_role( 'wbsj_acc_cashier' );
        if ( $cashier_role ) {
            $cashier_role->remove_cap( 'wbsj_acc_view_purchase_price' );
        }
        if ( is_array( $overrides ) && isset( $overrides['wbsj_acc_cashier'] ) && is_array( $overrides['wbsj_acc_cashier'] ) ) {
            $safe_cashier_caps = array_values( array_diff( array_map( 'sanitize_key', $overrides['wbsj_acc_cashier'] ), array( 'wbsj_acc_view_purchase_price' ) ) );
            if ( $safe_cashier_caps !== $overrides['wbsj_acc_cashier'] ) {
                $overrides['wbsj_acc_cashier'] = $safe_cashier_caps;
                update_option( 'wbsj_acc_role_cap_overrides', $overrides, false );
            }
        }

        // Derived page capabilities must match the exact checks used by each page callback.
        // This prevents WordPress from showing a submenu that its callback later rejects.
        $derived_capabilities = array(
            'wbsj_acc_view_any_invoice' => array( 'any', array( 'wbsj_acc_view_sales', 'wbsj_acc_view_purchases' ) ),
            'wbsj_acc_create_any_invoice' => array( 'any', array( 'wbsj_acc_create_sales', 'wbsj_acc_create_purchases' ) ),
            'wbsj_acc_view_or_manage_stock' => array( 'any', array( 'wbsj_acc_view_stock', 'wbsj_acc_manage_products' ) ),
            'wbsj_acc_access_payments' => array( 'any', array( 'wbsj_acc_create_payment', 'wbsj_acc_view_finance' ) ),
            'wbsj_acc_access_expenses' => array( 'any', array( 'wbsj_acc_create_expense', 'wbsj_acc_view_finance' ) ),
            'wbsj_acc_view_reports' => array( 'all', array( 'wbsj_acc_reports', 'wbsj_acc_view_profit' ) ),
            'wbsj_acc_view_treasury' => array( 'all', array( 'wbsj_acc_view_finance', 'wbsj_acc_treasury' ) ),
        );
        foreach ( array_keys( self::role_profiles() ) as $role_slug ) {
            $role = get_role( $role_slug );
            if ( ! $role ) {
                continue;
            }
            foreach ( $derived_capabilities as $derived_cap => $rule ) {
                $checks = array_map( static function ( $cap ) use ( $role ) {
                    return $role->has_cap( $cap );
                }, $rule[1] );
                $granted = ( 'all' === $rule[0] ) ? ! in_array( false, $checks, true ) : in_array( true, $checks, true );
                if ( $granted ) {
                    $role->add_cap( $derived_cap );
                } else {
                    $role->remove_cap( $derived_cap );
                }
            }
        }

        // Rebuild the current request's cached capability set after role changes.
        if ( function_exists( 'wp_get_current_user' ) ) {
            $current_user = wp_get_current_user();
            if ( $current_user && method_exists( $current_user, 'get_role_caps' ) ) {
                $current_user->get_role_caps();
            }
        }
    }

    public static function deactivate() {
        // اطلاعات مالی هنگام غیرفعال‌سازی حفظ می‌شوند.
    }
}
