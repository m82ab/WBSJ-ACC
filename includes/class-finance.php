<?php

defined( 'ABSPATH' ) || exit;

/**
 * Accounting ledger, treasury, checks and fiscal periods.
 *
 * Monetary values are stored as integer Rials/Tomans according to the
 * installation-wide currency setting. No floating-point arithmetic is used.
 */
final class WBSJ_ACC_Finance {
    private static function t( $name ) {
        return WBSJ_ACC_Database::table( $name );
    }

    private static function now() {
        return current_time( 'mysql' );
    }

    private static function normalize_date( $date ) {
        return WBSJ_ACC_Reports::normalize_date( (string) $date );
    }

    private static function valid_date( $date ) {
        return false !== self::normalize_date( $date );
    }

    /**
     * Return the day after the latest completed fiscal year before a date.
     * This keeps opening journals from duplicating balances from earlier years.
     */
    private static function fiscal_carry_start( $before_date ) {
        global $wpdb;
        $before_date = self::normalize_date( $before_date );
        if ( ! $before_date ) {
            return '';
        }
        $last_closed_end = $wpdb->get_var( $wpdb->prepare(
            'SELECT MAX(end_date) FROM ' . self::t( 'accounting_periods' ) . ' WHERE year_end_status=%s AND end_date < %s',
            'completed',
            $before_date
        ) );
        return $last_closed_end ? gmdate( 'Y-m-d', strtotime( $last_closed_end . ' +1 day' ) ) : '';
    }

    private static function period_allows( $date, $allow_closed_period_id = 0 ) {
        global $wpdb;
        if ( ! self::valid_date( $date ) ) {
            return new WP_Error( 'invalid_date', 'تاریخ سند معتبر نیست.' );
        }
        $periods = self::t( 'accounting_periods' );
        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $periods" );
        if ( $count > 0 ) {
            $period = $wpdb->get_row( $wpdb->prepare(
                "SELECT id,status,year_end_status FROM $periods WHERE %s BETWEEN start_date AND end_date LIMIT 1 FOR UPDATE",
                $date
            ) );
            if ( ! $period ) {
                return new WP_Error( 'period_missing', 'برای تاریخ انتخاب‌شده دوره مالی تعریف نشده است.' );
            }
            $legacy_year_end_exception = absint( $allow_closed_period_id ) === (int) $period->id
                && 'closed' === $period->status
                && 'pending' === $period->year_end_status;
            if ( 'open' !== $period->status && ! $legacy_year_end_exception ) {
                return new WP_Error( 'period_closed', 'ثبت عملیات در دوره مالی بسته‌شده مجاز نیست.' );
            }
        }
        return true;
    }

    private static function insert_entry( $date, $description, $lines, $source_type = 'manual', $source_id = 0, $allow_closed_period_id = 0 ) {
        global $wpdb;
        $date = self::normalize_date( $date );
        if ( ! $date ) {
            return new WP_Error( 'invalid_date', 'تاریخ سند معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }
        $date_check = self::period_allows( $date, $allow_closed_period_id );
        if ( is_wp_error( $date_check ) ) {
            return $date_check;
        }
        if ( ! is_array( $lines ) || count( $lines ) < 2 ) {
            return new WP_Error( 'journal_lines_required', 'سند باید حداقل دو ردیف داشته باشد.' );
        }

        $debit_total = 0;
        $credit_total = 0;
        $normalized = array();
        foreach ( $lines as $line ) {
            $account_id = absint( $line['account_id'] ?? 0 );
            $debit = (int) ( $line['debit'] ?? 0 );
            $credit = (int) ( $line['credit'] ?? 0 );
            if ( $account_id < 1 || $debit < 0 || $credit < 0 || ( $debit > 0 && $credit > 0 ) || ( 0 === $debit && 0 === $credit ) ) {
                return new WP_Error( 'invalid_journal_line', 'اطلاعات یکی از ردیف‌های سند معتبر نیست.' );
            }
            $account = $wpdb->get_row( $wpdb->prepare(
                'SELECT id FROM ' . self::t( 'accounts' ) . " WHERE id = %d AND status = 'active'",
                $account_id
            ) );
            if ( ! $account ) {
                return new WP_Error( 'invalid_account', 'یکی از حساب‌های انتخاب‌شده وجود ندارد یا غیرفعال است.' );
            }
            $debit_total += $debit;
            $credit_total += $credit;
            $normalized[] = array(
                'account_id' => $account_id,
                'debit' => $debit,
                'credit' => $credit,
                'party_type' => sanitize_key( $line['party_type'] ?? '' ),
                'party_id' => absint( $line['party_id'] ?? 0 ),
                'description' => sanitize_text_field( $line['description'] ?? '' ),
            );
        }
        if ( $debit_total < 1 || $debit_total !== $credit_total ) {
            return new WP_Error( 'journal_unbalanced', 'جمع بدهکار و بستانکار سند باید برابر و بیشتر از صفر باشد.' );
        }

        $entries = self::t( 'journal_entries' );
        $entry_no = 'JE-' . gmdate( 'ymdHis' ) . '-' . wp_rand( 1000, 9999 );
        $inserted = $wpdb->insert( $entries, array(
            'entry_no' => $entry_no,
            'source_type' => sanitize_key( $source_type ),
            'source_id' => absint( $source_id ),
            'entry_date' => $date,
            'description' => sanitize_text_field( $description ),
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ), array( '%s', '%s', '%d', '%s', '%s', '%s', '%d', '%s' ) );
        if ( ! $inserted ) {
            return new WP_Error( 'journal_insert_failed', 'ثبت سربرگ سند حسابداری انجام نشد.' );
        }
        $entry_id = (int) $wpdb->insert_id;
        foreach ( $normalized as $line ) {
            $ok = $wpdb->insert( self::t( 'journal_lines' ), array_merge( $line, array( 'entry_id' => $entry_id ) ) );
            if ( ! $ok ) {
                return new WP_Error( 'journal_line_insert_failed', 'ثبت ردیف سند حسابداری انجام نشد.' );
            }
        }
        return $entry_id;
    }

    private static function treasury_balances_nonnegative() {
        foreach ( self::treasury_accounts() as $treasury ) {
            if ( self::treasury_balance( $treasury->id ) < 0 ) {
                return new WP_Error( 'treasury_negative_balance', 'این عملیات باعث منفی شدن موجودی یکی از صندوق‌ها یا حساب‌های بانکی می‌شود.' );
            }
        }
        return true;
    }

    public static function post_manual_journal( $date, $description, $lines ) {
        global $wpdb;
        $date = self::normalize_date( $date );
        if ( ! $date ) {
            return new WP_Error( 'manual_journal_date', 'تاریخ سند معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $result = self::insert_entry( $date, $description, $lines, 'manual', 0 );
        if ( is_wp_error( $result ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $result;
        }
        foreach ( $lines as $line ) {
            $treasury_id = (int) $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM ' . self::t( 'cash_bank_accounts' ) . ' WHERE chart_account_id=%d AND status=%s',
                absint( $line['account_id'] ),
                'active'
            ) );
            $amount = (int) ( $line['debit'] ?? 0 ) > 0 ? (int) $line['debit'] : (int) ( $line['credit'] ?? 0 );
            if ( $treasury_id && $amount > 0 ) {
                $related_id = 0;
                foreach ( $lines as $other_line ) {
                    if ( absint( $other_line['account_id'] ) !== absint( $line['account_id'] ) ) {
                        $related_id = absint( $other_line['account_id'] );
                        break;
                    }
                }
                $movement_ok = $wpdb->insert( self::t( 'treasury_transactions' ), array(
                    'treasury_account_id' => $treasury_id,
                    'direction' => (int) ( $line['debit'] ?? 0 ) > 0 ? 'deposit' : 'withdraw',
                    'amount' => $amount,
                    'transaction_date' => $date,
                    'journal_entry_id' => $result,
                    'related_account_id' => $related_id,
                    'reference' => 'JE-' . $result,
                    'description' => sanitize_text_field( $description ),
                    'created_by' => get_current_user_id(),
                    'created_at' => self::now(),
                ) );
                if ( ! $movement_ok ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'manual_treasury_log_failed', 'ثبت گردش صندوق/بانک در سند دستی انجام نشد.' );
                }
            }
        }
        $balance_check = self::treasury_balances_nonnegative();
        if ( is_wp_error( $balance_check ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $balance_check;
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'manual_journal_posted', 'journal_entry', $result, $description );
        return $result;
    }

    public static function save_account( $data ) {
        global $wpdb;
        $code = sanitize_text_field( $data['code'] ?? '' );
        $name = sanitize_text_field( $data['name'] ?? '' );
        $type = sanitize_key( $data['account_type'] ?? 'asset' );
        $parent_id = absint( $data['parent_id'] ?? 0 );
        $allowed = array( 'asset', 'liability', 'equity', 'revenue', 'expense' );
        if ( '' === $code || '' === $name || ! in_array( $type, $allowed, true ) ) {
            return new WP_Error( 'account_fields_invalid', 'کد، عنوان و ماهیت معتبر حساب الزامی است.' );
        }
        $parent = null;
        if ( $parent_id ) {
            $parent = $wpdb->get_row( $wpdb->prepare( 'SELECT id,level,account_type FROM ' . self::t( 'accounts' ) . " WHERE id = %d AND status = 'active'", $parent_id ) );
            if ( ! $parent ) {
                return new WP_Error( 'parent_account_invalid', 'حساب بالادستی معتبر نیست.' );
            }
            if ( $parent->account_type !== $type ) {
                return new WP_Error( 'parent_account_type_mismatch', 'ماهیت حساب زیرمجموعه باید با حساب بالادستی یکسان باشد.' );
            }
        }
        if ( $parent && (int) $parent->level >= 4 ) {
            return new WP_Error( 'account_level_limit', 'حداکثر عمق کدینگ حساب‌ها چهار سطح است.' );
        }
        $level = $parent ? (int) $parent->level + 1 : 1;
        $normal = in_array( $type, array( 'asset', 'expense' ), true ) ? 'debit' : 'credit';
        $ok = $wpdb->insert( self::t( 'accounts' ), array(
            'code' => $code,
            'name' => $name,
            'account_type' => $type,
            'parent_id' => $parent_id,
            'level' => $level,
            'normal_balance' => $normal,
            'is_system' => 0,
            'status' => 'active',
        ), array( '%s', '%s', '%s', '%d', '%d', '%s', '%d', '%s' ) );
        if ( ! $ok ) {
            return new WP_Error( 'account_save_failed', 'ثبت حساب انجام نشد. احتمالاً کد حساب تکراری است.' );
        }
        WBSJ_ACC_Services::log( 'account_created', 'account', $wpdb->insert_id, $code . ' - ' . $name );
        return (int) $wpdb->insert_id;
    }

    private static function encrypt_bank_value( $value ) {
        $value = trim( (string) $value );
        if ( '' === $value ) {
            return '';
        }
        if ( ! function_exists( 'openssl_encrypt' ) || ! function_exists( 'random_bytes' ) ) {
            return new WP_Error( 'bank_encryption_unavailable', 'رمزگذاری اطلاعات بانکی در این سرور در دسترس نیست؛ اطلاعات حساب ذخیره نشد.' );
        }
        try {
            $iv = random_bytes( 12 );
        } catch ( Exception $exception ) {
            return new WP_Error( 'bank_encryption_failed', 'تولید مقدار تصادفی رمزگذاری اطلاعات بانکی انجام نشد.' );
        }
        $key = hash( 'sha256', wp_salt( 'auth' ), true );
        $tag = '';
        $cipher = openssl_encrypt( $value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
        if ( false === $cipher || 16 !== strlen( $tag ) ) {
            return new WP_Error( 'bank_encryption_failed', 'رمزگذاری امن اطلاعات بانکی انجام نشد.' );
        }
        return base64_encode( $iv . $tag . $cipher );
    }

    public static function create_treasury_account( $data ) {
        global $wpdb;
        $type = sanitize_key( $data['account_type'] ?? 'cash' );
        $name = sanitize_text_field( $data['name'] ?? '' );
        $code = sanitize_text_field( $data['code'] ?? '' );
        $opening = (int) ( $data['opening_balance'] ?? 0 );
        if ( ! in_array( $type, array( 'cash', 'bank' ), true ) || '' === $name || '' === $code || $opening < 0 ) {
            return new WP_Error( 'treasury_fields_invalid', 'نوع، نام، کد حساب و موجودی اولیه را به‌درستی وارد کنید.' );
        }
        $account_number_encrypted = self::encrypt_bank_value( sanitize_text_field( $data['account_number'] ?? '' ) );
        $iban_encrypted = self::encrypt_bank_value( sanitize_text_field( $data['iban'] ?? '' ) );
        if ( is_wp_error( $account_number_encrypted ) || is_wp_error( $iban_encrypted ) ) {
            return is_wp_error( $account_number_encrypted ) ? $account_number_encrypted : $iban_encrypted;
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $account_id = self::save_account( array(
            'code' => $code,
            'name' => $name,
            'account_type' => 'asset',
            'parent_id' => absint( $data['parent_id'] ?? 0 ),
        ) );
        if ( is_wp_error( $account_id ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $account_id;
        }
        $ok = $wpdb->insert( self::t( 'cash_bank_accounts' ), array(
            'account_type' => $type,
            'name' => $name,
            'bank_name' => sanitize_text_field( $data['bank_name'] ?? '' ),
            'account_number' => '',
            'iban' => '',
            'account_number_encrypted' => $account_number_encrypted,
            'iban_encrypted' => $iban_encrypted,
            'chart_account_id' => $account_id,
            'opening_balance' => $opening,
            'status' => 'active',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'treasury_create_failed', 'ایجاد صندوق یا حساب بانکی انجام نشد.' );
        }
        $treasury_id = (int) $wpdb->insert_id;
        if ( $opening > 0 ) {
            $capital_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'accounts' ) . ' WHERE code = %s', '3000' ) );
            if ( ! $capital_id ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'opening_account_missing', 'حساب سرمایه برای ثبت موجودی افتتاحیه پیدا نشد.' );
            }
            $entry = self::insert_entry( current_time( 'Y-m-d' ), 'موجودی افتتاحیه ' . $name, array(
                array( 'account_id' => $account_id, 'debit' => $opening, 'credit' => 0 ),
                array( 'account_id' => $capital_id, 'debit' => 0, 'credit' => $opening ),
            ), 'treasury_opening', $treasury_id );
            if ( is_wp_error( $entry ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $entry;
            }
            $opening_movement = $wpdb->insert( self::t( 'treasury_transactions' ), array(
                'treasury_account_id' => $treasury_id,
                'direction' => 'deposit',
                'amount' => $opening,
                'transaction_date' => current_time( 'Y-m-d' ),
                'journal_entry_id' => $entry,
                'related_account_id' => $capital_id,
                'reference' => 'OPENING',
                'description' => 'موجودی افتتاحیه ' . $name,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $opening_movement ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'treasury_opening_log_failed', 'ثبت گردش موجودی افتتاحیه انجام نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'treasury_account_created', 'treasury_account', $treasury_id, $name );
        return $treasury_id;
    }

    public static function treasury_transaction( $treasury_id, $direction, $amount, $date, $offset_account_id, $description = '', $reference = '' ) {
        global $wpdb;
        $treasury_id = absint( $treasury_id );
        $amount = (int) $amount;
        $direction = sanitize_key( $direction );
        $date = self::normalize_date( $date );
        if ( $amount < 1 || ! in_array( $direction, array( 'deposit', 'withdraw' ), true ) || ! $date ) {
            return new WP_Error( 'treasury_transaction_invalid', 'اطلاعات تراکنش صندوق یا بانک معتبر نیست.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $treasury = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id = %d AND status = 'active' FOR UPDATE", $treasury_id ) );
        if ( ! $treasury || ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'accounts' ) . " WHERE id = %d AND status = 'active'", absint( $offset_account_id ) ) ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'treasury_account_missing', 'حساب صندوق/بانک یا حساب طرف مقابل معتبر نیست.' );
        }
        $asset_id = (int) $treasury->chart_account_id;
        if ( $asset_id === absint( $offset_account_id ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'treasury_offset_same_account', 'حساب طرف مقابل باید با حساب صندوق یا بانک متفاوت باشد.' );
        }
        if ( 'withdraw' === $direction && self::treasury_balance( $treasury_id ) < $amount ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'insufficient_treasury_balance', 'موجودی صندوق یا بانک برای این برداشت کافی نیست.' );
        }
        $lines = ( 'deposit' === $direction )
            ? array(
                array( 'account_id' => $asset_id, 'debit' => $amount, 'credit' => 0 ),
                array( 'account_id' => absint( $offset_account_id ), 'debit' => 0, 'credit' => $amount ),
            )
            : array(
                array( 'account_id' => absint( $offset_account_id ), 'debit' => $amount, 'credit' => 0 ),
                array( 'account_id' => $asset_id, 'debit' => 0, 'credit' => $amount ),
            );
        $entry = self::insert_entry( $date, $description, $lines, 'treasury_transaction', 0 );
        if ( is_wp_error( $entry ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $entry;
        }
        $ok = $wpdb->insert( self::t( 'treasury_transactions' ), array(
            'treasury_account_id' => $treasury_id,
            'direction' => $direction,
            'amount' => $amount,
            'transaction_date' => $date,
            'journal_entry_id' => $entry,
            'related_account_id' => absint( $offset_account_id ),
            'reference' => sanitize_text_field( $reference ),
            'description' => sanitize_text_field( $description ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'treasury_transaction_failed', 'ثبت گردش صندوق/بانک انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'treasury_transaction', 'treasury_transaction', $wpdb->insert_id, $description );
        return (int) $wpdb->insert_id;
    }

    public static function transfer( $from_id, $to_id, $amount, $date, $description = '' ) {
        global $wpdb;
        $from_id = absint( $from_id );
        $to_id = absint( $to_id );
        $amount = (int) $amount;
        $date = self::normalize_date( $date );
        if ( $from_id === $to_id || $amount < 1 || ! $date ) {
            return new WP_Error( 'transfer_invalid', 'حساب مبدأ و مقصد باید متفاوت و مبلغ انتقال مثبت باشد.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $from = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id = %d AND status = 'active' FOR UPDATE", $from_id ) );
        $to = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id = %d AND status = 'active' FOR UPDATE", $to_id ) );
        if ( ! $from || ! $to ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'transfer_account_missing', 'حساب مبدأ یا مقصد معتبر نیست.' );
        }
        if ( self::treasury_balance( $from_id ) < $amount ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'transfer_insufficient_balance', 'موجودی حساب مبدأ برای انتقال کافی نیست.' );
        }
        $entry = self::insert_entry( $date, $description ?: 'انتقال بین حساب‌ها', array(
            array( 'account_id' => (int) $to->chart_account_id, 'debit' => $amount, 'credit' => 0 ),
            array( 'account_id' => (int) $from->chart_account_id, 'debit' => 0, 'credit' => $amount ),
        ), 'treasury_transfer', 0 );
        if ( is_wp_error( $entry ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $entry;
        }
        foreach ( array(
            array( 'treasury_account_id' => $from_id, 'direction' => 'transfer_out', 'related_account_id' => (int) $to->chart_account_id ),
            array( 'treasury_account_id' => $to_id, 'direction' => 'transfer_in', 'related_account_id' => (int) $from->chart_account_id ),
        ) as $row ) {
            $ok = $wpdb->insert( self::t( 'treasury_transactions' ), array_merge( $row, array(
                'amount' => $amount,
                'transaction_date' => $date,
                'journal_entry_id' => $entry,
                'reference' => '',
                'description' => sanitize_text_field( $description ?: 'انتقال بین حساب‌ها' ),
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) ) );
            if ( ! $ok ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'transfer_record_failed', 'ثبت گردش انتقال انجام نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'treasury_transfer', 'journal_entry', $entry, $description );
        return $entry;
    }

    public static function create_check( $data ) {
        global $wpdb;
        $direction = sanitize_key( $data['direction'] ?? '' );
        $amount = (int) ( $data['amount'] ?? 0 );
        $check_no = sanitize_text_field( $data['check_no'] ?? '' );
        $due_input = sanitize_text_field( $data['due_date'] ?? '' );
        $issue_input = sanitize_text_field( $data['issue_date'] ?? '' );
        $due = self::normalize_date( $due_input );
        $issue_date = '' === $issue_input ? current_time( 'Y-m-d' ) : self::normalize_date( $issue_input );
        $party_type = ( 'payable' === $direction ) ? 'supplier' : 'customer';
        $party_id = absint( $data['party_id'] ?? 0 );
        $treasury_id = absint( $data['treasury_account_id'] ?? 0 );
        if ( ! in_array( $direction, array( 'received', 'payable' ), true ) || $amount < 1 || '' === $check_no || ! $due || ! $issue_date ) {
            return new WP_Error( 'check_invalid', 'شماره، نوع، مبلغ و تاریخ سررسید چک الزامی و معتبر هستند.' );
        }
        $treasury = $wpdb->get_row( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active'", $treasury_id ) );
        if ( ! $treasury ) {
            return new WP_Error( 'check_treasury_invalid', 'برای ثبت چک باید صندوق یا حساب بانکی فعال انتخاب کنید.' );
        }
        if ( $issue_date > $due ) {
            return new WP_Error( 'check_date_invalid', 'تاریخ صدور چک نمی‌تواند بعد از تاریخ سررسید باشد.' );
        }
        if ( $party_id ) {
            $party_table = self::t( $party_type === 'customer' ? 'customers' : 'suppliers' );
            $party_exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $party_table WHERE id=%d", $party_id ) );
            if ( ! $party_exists ) {
                return new WP_Error( 'check_party_invalid', 'شناسه مشتری یا تأمین‌کننده انتخاب‌شده معتبر نیست.' );
            }
        }
        $invoice_id = absint( $data['invoice_id'] ?? 0 );
        if ( ! $invoice_id && ! $party_id ) {
            return new WP_Error( 'check_party_required', 'برای چک بدون فاکتور، شناسه مشتری یا تأمین‌کننده الزامی است.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $invoice = null;
        if ( $invoice_id ) {
            $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'invoices' ) . ' WHERE id=%d FOR UPDATE', $invoice_id ) );
            $expected_type = ( 'received' === $direction ) ? 'sale' : 'purchase';
            if ( ! $invoice || 'issued' !== $invoice->status || $expected_type !== $invoice->type || $amount > (int) $invoice->due ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'check_invoice_invalid', 'فاکتور انتخاب‌شده معتبر نیست، با نوع چک تطابق ندارد یا مانده کافی ندارد.' );
            }
            $party_type = ( 'sale' === $invoice->type ) ? 'customer' : 'supplier';
            $party_id = (int) $invoice->party_id;
        }
        $ok = $wpdb->insert( self::t( 'checks' ), array(
            'check_no' => $check_no,
            'direction' => $direction,
            'amount' => $amount,
            'bank_name' => sanitize_text_field( $data['bank_name'] ?? '' ),
            'issuer' => sanitize_text_field( $data['issuer'] ?? '' ),
            'beneficiary' => sanitize_text_field( $data['beneficiary'] ?? '' ),
            'issue_date' => $issue_date,
            'due_date' => $due,
            'invoice_id' => $invoice_id,
            'party_type' => $party_id ? $party_type : '',
            'party_id' => $party_id,
            'treasury_account_id' => $treasury_id,
            'status' => 'registered',
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'check_save_failed', 'ثبت چک انجام نشد.' );
        }
        $check_id = (int) $wpdb->insert_id;
        $check_account_code = ( 'received' === $direction ) ? '1130' : '2020';
        $counter_account_code = ( 'received' === $direction ) ? '1100' : '2000';
        $check_account_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'accounts' ) . ' WHERE code = %s', $check_account_code ) );
        $counter_account_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'accounts' ) . ' WHERE code = %s', $counter_account_code ) );
        if ( ! $check_account_id || ! $counter_account_id ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'check_accounts_missing', 'حساب‌های واسط چک در کدینگ حساب‌ها موجود نیستند.' );
        }
        $registration_lines = ( 'received' === $direction )
            ? array(
                array( 'account_id' => $check_account_id, 'debit' => $amount, 'credit' => 0, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'ثبت چک دریافتی ' . $check_no ),
                array( 'account_id' => $counter_account_id, 'debit' => 0, 'credit' => $amount, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'انتقال طلب به چک دریافتی' ),
            )
            : array(
                array( 'account_id' => $counter_account_id, 'debit' => $amount, 'credit' => 0, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'تسویه بدهی با چک پرداختی' ),
                array( 'account_id' => $check_account_id, 'debit' => 0, 'credit' => $amount, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'ثبت چک پرداختی ' . $check_no ),
            );
        $registration_entry = self::insert_entry( $issue_date, 'ثبت اولیه چک ' . $check_no, $registration_lines, 'check_registration', $check_id );
        if ( is_wp_error( $registration_entry ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $registration_entry;
        }
        $wpdb->update( self::t( 'checks' ), array( 'registration_entry_id' => $registration_entry ), array( 'id' => $check_id ) );
        if ( $invoice ) {
            $invoice_updated = $wpdb->update( self::t( 'invoices' ), array(
                'paid' => (int) $invoice->paid + $amount,
                'due' => (int) $invoice->due - $amount,
                'updated_at' => self::now(),
            ), array( 'id' => $invoice_id ) );
            if ( false === $invoice_updated ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'check_invoice_update_failed', 'به‌روزرسانی مانده فاکتور بابت ثبت چک انجام نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'check_registered', 'check', $check_id, $check_no );
        return $check_id;
    }

    private static function reverse_entry( $entry_id, $date, $description, $source_type, $source_id ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT account_id,debit,credit,party_type,party_id,description FROM ' . self::t( 'journal_lines' ) . ' WHERE entry_id = %d',
            absint( $entry_id )
        ), ARRAY_A );
        if ( empty( $rows ) ) {
            return new WP_Error( 'journal_to_reverse_missing', 'ردیف‌های سند مرجع برای اصلاح پیدا نشد.' );
        }
        $lines = array();
        foreach ( $rows as $row ) {
            $lines[] = array(
                'account_id' => (int) $row['account_id'],
                'debit' => (int) $row['credit'],
                'credit' => (int) $row['debit'],
                'party_type' => $row['party_type'],
                'party_id' => (int) $row['party_id'],
                'description' => $description,
            );
        }
        return self::insert_entry( $date, $description, $lines, $source_type, $source_id );
    }

    public static function update_check_status( $check_id, $new_status ) {
        global $wpdb;
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $check = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'checks' ) . ' WHERE id = %d FOR UPDATE', absint( $check_id ) ) );
        $transitions = array(
            'registered' => array( 'deposited', 'transferred', 'cleared', 'bounced', 'void' ),
            'deposited' => array( 'transferred', 'cleared', 'bounced', 'void' ),
            'transferred' => array( 'cleared', 'bounced', 'void' ),
            'cleared' => array( 'bounced', 'void' ),
        );
        if ( ! $check || empty( $transitions[ $check->status ] ) || ! in_array( $new_status, $transitions[ $check->status ], true ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'check_transition_invalid', 'تغییر وضعیت چک مجاز نیست.' );
        }
        if ( 'payable' === $check->direction && in_array( $new_status, array( 'deposited', 'transferred' ), true ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'check_direction_invalid', 'چک پرداختی وضعیت واگذاری یا خواباندن ندارد.' );
        }

        if ( 'bounced' === $new_status || 'void' === $new_status ) {
            $reverse_date = current_time( 'Y-m-d' );
            if ( (int) $check->journal_entry_id > 0 ) {
                $reversal = self::reverse_entry( (int) $check->journal_entry_id, $reverse_date, 'برگشت تسویه چک ' . $check->check_no, 'check_settlement_reversal', $check->id );
                if ( is_wp_error( $reversal ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return $reversal;
                }
                $treasury_direction = ( 'received' === $check->direction ) ? 'withdraw' : 'deposit';
                $reverse_log = $wpdb->insert( self::t( 'treasury_transactions' ), array(
                    'treasury_account_id' => (int) $check->treasury_account_id,
                    'direction' => $treasury_direction,
                    'amount' => (int) $check->amount,
                    'transaction_date' => $reverse_date,
                    'journal_entry_id' => $reversal,
                    'related_account_id' => 0,
                    'reference' => $check->check_no,
                    'description' => 'برگشت تسویه چک ' . $check->check_no,
                    'created_by' => get_current_user_id(),
                    'created_at' => self::now(),
                ) );
                if ( ! $reverse_log ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'check_reversal_log_failed', 'ثبت گردش اصلاحی چک انجام نشد.' );
                }
            }
            $registration_id = (int) ( $check->registration_entry_id ?? 0 );
            if ( $registration_id > 0 ) {
                $reversal = self::reverse_entry( $registration_id, $reverse_date, 'برگشت ثبت اولیه چک ' . $check->check_no, 'check_registration_reversal', $check->id );
                if ( is_wp_error( $reversal ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return $reversal;
                }
            }
            if ( (int) $check->invoice_id > 0 ) {
                $invoice = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'invoices' ) . ' WHERE id=%d FOR UPDATE', (int) $check->invoice_id ) );
                if ( ! $invoice || (int) $invoice->paid < (int) $check->amount ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'check_invoice_reversal_invalid', 'مانده فاکتور برای برگشت این چک معتبر نیست.' );
                }
                $invoice_updated = $wpdb->update( self::t( 'invoices' ), array(
                    'paid' => (int) $invoice->paid - (int) $check->amount,
                    'due' => (int) $invoice->due + (int) $check->amount,
                    'updated_at' => self::now(),
                ), array( 'id' => $invoice->id ) );
                if ( false === $invoice_updated ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'check_invoice_reversal_failed', 'برگشت مانده فاکتور بابت چک انجام نشد.' );
                }
            }
        }

        if ( 'cleared' === $new_status && (int) $check->journal_entry_id < 1 ) {
            $treasury = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id = %d AND status = 'active' FOR UPDATE", (int) $check->treasury_account_id ) );
            if ( ! $treasury ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'check_treasury_required', 'برای تسویه چک ابتدا حساب بانکی یا صندوق مرتبط را مشخص کنید.' );
            }
            $check_account_code = ( 'received' === $check->direction ) ? '1130' : '2020';
            $check_account_id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'accounts' ) . ' WHERE code = %s', $check_account_code ) );
            if ( ! $check_account_id ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'check_chart_missing', 'حساب واسط چک در کدینگ حساب‌ها موجود نیست.' );
            }
            if ( 'payable' === $check->direction && self::treasury_balance( (int) $treasury->id ) < (int) $check->amount ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'check_insufficient_balance', 'موجودی صندوق یا بانک برای پرداخت این چک کافی نیست.' );
            }
            $lines = ( 'received' === $check->direction )
                ? array(
                    array( 'account_id' => (int) $treasury->chart_account_id, 'debit' => (int) $check->amount, 'credit' => 0 ),
                    array( 'account_id' => $check_account_id, 'debit' => 0, 'credit' => (int) $check->amount, 'party_type' => $check->party_type, 'party_id' => (int) $check->party_id ),
                )
                : array(
                    array( 'account_id' => $check_account_id, 'debit' => (int) $check->amount, 'credit' => 0, 'party_type' => $check->party_type, 'party_id' => (int) $check->party_id ),
                    array( 'account_id' => (int) $treasury->chart_account_id, 'debit' => 0, 'credit' => (int) $check->amount ),
                );
            $entry = self::insert_entry( current_time( 'Y-m-d' ), 'تسویه چک ' . $check->check_no, $lines, 'check', $check->id );
            if ( is_wp_error( $entry ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $entry;
            }
            $wpdb->update( self::t( 'checks' ), array( 'journal_entry_id' => $entry ), array( 'id' => $check->id ) );
            $treasury_recorded = $wpdb->insert( self::t( 'treasury_transactions' ), array(
                'treasury_account_id' => (int) $treasury->id,
                'direction' => ( 'received' === $check->direction ) ? 'deposit' : 'withdraw',
                'amount' => (int) $check->amount,
                'transaction_date' => current_time( 'Y-m-d' ),
                'journal_entry_id' => $entry,
                'related_account_id' => $check_account_id,
                'reference' => $check->check_no,
                'description' => 'تسویه چک ' . $check->check_no,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $treasury_recorded ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'check_treasury_log_failed', 'ثبت گردش حساب بابت تسویه چک انجام نشد.' );
            }
        }

        $ok = $wpdb->update( self::t( 'checks' ), array( 'status' => $new_status, 'updated_at' => self::now() ), array( 'id' => $check->id ) );
        if ( false === $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'check_update_failed', 'تغییر وضعیت چک انجام نشد.' );
        }
        $balance_check = self::treasury_balances_nonnegative();
        if ( is_wp_error( $balance_check ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $balance_check;
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'check_status_changed', 'check', $check->id, $new_status );
        return true;
    }

    public static function create_period( $name, $start, $end ) {
        global $wpdb;
        $name = sanitize_text_field( $name );
        $start = self::normalize_date( $start );
        $end = self::normalize_date( $end );
        if ( '' === $name || ! $start || ! $end || $start > $end ) {
            return new WP_Error( 'period_invalid', 'نام و بازه دوره مالی معتبر نیست.' );
        }
        $overlap = $wpdb->get_var( $wpdb->prepare(
            'SELECT id FROM ' . self::t( 'accounting_periods' ) . ' WHERE NOT (end_date < %s OR start_date > %s) LIMIT 1',
            $start,
            $end
        ) );
        if ( $overlap ) {
            return new WP_Error( 'period_overlap', 'بازه دوره مالی با یک دوره دیگر تداخل دارد.' );
        }
        $ok = $wpdb->insert( self::t( 'accounting_periods' ), array(
            'name' => $name,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'open',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return new WP_Error( 'period_create_failed', 'ایجاد دوره مالی انجام نشد.' );
        }
        WBSJ_ACC_Services::log( 'accounting_period_created', 'accounting_period', $wpdb->insert_id, $name );
        return (int) $wpdb->insert_id;
    }

    /**
     * Build the closing journal lines for revenue and expense accounts.
     * The offset is posted to the selected retained-earnings/equity account.
     */
    public static function build_year_end_closing_lines( $rows, $equity_account_id ) {
        $lines = array();
        $debit_total = 0;
        $credit_total = 0;
        foreach ( (array) $rows as $row ) {
            $type = (string) ( $row->account_type ?? '' );
            $debit = (int) ( $row->debit_total ?? 0 );
            $credit = (int) ( $row->credit_total ?? 0 );
            if ( ! in_array( $type, array( 'revenue', 'expense' ), true ) ) {
                continue;
            }
            $net = ( 'revenue' === $type ) ? $credit - $debit : $debit - $credit;
            if ( 0 === $net ) {
                continue;
            }
            if ( $net > 0 ) {
                $line_debit = 'revenue' === $type ? $net : 0;
                $line_credit = 'expense' === $type ? $net : 0;
            } else {
                $amount = abs( $net );
                $line_debit = 'expense' === $type ? $amount : 0;
                $line_credit = 'revenue' === $type ? $amount : 0;
            }
            $lines[] = array(
                'account_id' => absint( $row->id ),
                'debit' => $line_debit,
                'credit' => $line_credit,
                'description' => 'بستن مانده حساب ' . sanitize_text_field( $row->name ?? '' ),
            );
            $debit_total += $line_debit;
            $credit_total += $line_credit;
        }
        $difference = $debit_total - $credit_total;
        if ( $difference > 0 ) {
            $lines[] = array(
                'account_id' => absint( $equity_account_id ),
                'debit' => 0,
                'credit' => $difference,
                'description' => 'انتقال سود خالص دوره به سود و زیان انباشته',
            );
        } elseif ( $difference < 0 ) {
            $lines[] = array(
                'account_id' => absint( $equity_account_id ),
                'debit' => abs( $difference ),
                'credit' => 0,
                'description' => 'انتقال زیان خالص دوره به سود و زیان انباشته',
            );
        }
        return array(
            'lines' => $lines,
            'debit_total' => $debit_total + max( 0, -$difference ),
            'credit_total' => $credit_total + max( 0, $difference ),
            'net_profit' => $difference,
        );
    }

    /**
     * Carry forward asset, liability and equity balances to the next period.
     */
    public static function build_year_end_opening_lines( $rows ) {
        $lines = array();
        foreach ( (array) $rows as $row ) {
            $type = (string) ( $row->account_type ?? '' );
            if ( ! in_array( $type, array( 'asset', 'liability', 'equity' ), true ) ) {
                continue;
            }
            $net = (int) ( $row->debit_total ?? 0 ) - (int) ( $row->credit_total ?? 0 );
            if ( 0 === $net ) {
                continue;
            }
            $lines[] = array(
                'account_id' => absint( $row->id ),
                'debit' => max( 0, $net ),
                'credit' => max( 0, -$net ),
                'description' => 'مانده افتتاحیه حساب ' . sanitize_text_field( $row->name ?? '' ),
            );
        }
        return $lines;
    }

    public static function year_end_preview( $period_id ) {
        global $wpdb;
        $period = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . self::t( 'accounting_periods' ) . ' WHERE id=%d',
            absint( $period_id )
        ) );
        if ( ! $period ) {
            return new WP_Error( 'year_end_period_missing', 'دوره مالی موردنظر پیدا نشد.' );
        }
        $legacy_locked = 'closed' === $period->status
            && 'pending' === ( $period->year_end_status ?? 'pending' )
            && empty( $period->closing_entry_id )
            && empty( $period->opening_entry_id );
        if ( ( 'open' !== $period->status && ! $legacy_locked ) || 'completed' === ( $period->year_end_status ?? '' ) ) {
            return new WP_Error( 'year_end_period_closed', 'این دوره قبلاً پردازش شده یا در وضعیت قابل بستن نیست.' );
        }
        $next_start = gmdate( 'Y-m-d', strtotime( $period->end_date . ' +1 day' ) );
        $next_period = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . self::t( 'accounting_periods' ) . ' WHERE start_date=%s AND status=%s ORDER BY id ASC LIMIT 1',
            $next_start,
            'open'
        ) );
        if ( ! $next_period ) {
            return new WP_Error( 'year_end_next_period_missing', 'برای ثبت سند افتتاحیه باید یک دوره مالی باز داشته باشید که دقیقاً از روز بعد پایان این دوره شروع شود.' );
        }
        $imbalance = $wpdb->get_var( $wpdb->prepare(
            'SELECT je.id FROM ' . self::t( 'journal_entries' ) . ' je INNER JOIN ' . self::t( 'journal_lines' ) . ' jl ON jl.entry_id=je.id WHERE je.status=%s AND je.entry_date BETWEEN %s AND %s GROUP BY je.id HAVING SUM(jl.debit) <> SUM(jl.credit) LIMIT 1',
            'posted',
            $period->start_date,
            $period->end_date
        ) );
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT a.id,a.code,a.name,a.account_type,COALESCE(SUM(jl.debit),0) debit_total,COALESCE(SUM(jl.credit),0) credit_total
             FROM ' . self::t( 'accounts' ) . ' a
             INNER JOIN ' . self::t( 'journal_lines' ) . ' jl ON jl.account_id=a.id
             INNER JOIN ' . self::t( 'journal_entries' ) . " je ON je.id=jl.entry_id AND je.status='posted'
             WHERE je.entry_date BETWEEN %s AND %s AND a.account_type IN ('revenue','expense')
             GROUP BY a.id ORDER BY a.code ASC",
            $period->start_date,
            $period->end_date
        ) );
        $pnl = self::build_year_end_closing_lines( $rows, 1 );
        $carry_start = self::fiscal_carry_start( $period->start_date );
        $opening_sql = 'SELECT a.id,a.name,a.account_type,COALESCE(SUM(jl.debit),0) debit_total,COALESCE(SUM(jl.credit),0) credit_total
             FROM ' . self::t( 'accounts' ) . ' a
             INNER JOIN ' . self::t( 'journal_lines' ) . ' jl ON jl.account_id=a.id
             INNER JOIN ' . self::t( 'journal_entries' ) . " je ON je.id=jl.entry_id AND je.status='posted'
             WHERE je.entry_date <= %s AND a.account_type IN ('asset','liability','equity')";
        $opening_params = array( $period->end_date );
        if ( $carry_start ) {
            $opening_sql .= ' AND je.entry_date >= %s';
            $opening_params[] = $carry_start;
        }
        $opening_sql .= ' GROUP BY a.id ORDER BY a.id ASC';
        $opening_rows = $wpdb->get_results( $wpdb->prepare( $opening_sql, $opening_params ) );
        $opening_lines = self::build_year_end_opening_lines( $opening_rows );
        $opening_debit = 0;
        $opening_credit = 0;
        foreach ( $opening_lines as $line ) {
            $opening_debit += (int) $line['debit'];
            $opening_credit += (int) $line['credit'];
        }
        // The opening preview must include the planned transfer of current-year profit/loss to equity.
        $opening_debit += max( 0, - (int) $pnl['net_profit'] );
        $opening_credit += max( 0, (int) $pnl['net_profit'] );
        return array(
            'period' => $period,
            'next_period' => $next_period,
            'next_start' => $next_start,
            'profit_loss_accounts' => count( $rows ),
            'net_profit' => (int) $pnl['net_profit'],
            'closing_debit' => (int) $pnl['debit_total'],
            'closing_credit' => (int) $pnl['credit_total'],
            'opening_accounts' => count( $opening_lines ),
            'opening_debit' => $opening_debit,
            'opening_credit' => $opening_credit,
            'opening_balanced' => $opening_debit === $opening_credit,
            'unbalanced_entry_id' => absint( $imbalance ),
        );
    }

    public static function year_end_close_period( $period_id, $equity_account_id ) {
        global $wpdb;
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $period = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . self::t( 'accounting_periods' ) . ' WHERE id=%d FOR UPDATE',
            absint( $period_id )
        ) );
        $legacy_locked = $period
            && 'closed' === $period->status
            && 'pending' === ( $period->year_end_status ?? 'pending' )
            && empty( $period->closing_entry_id )
            && empty( $period->opening_entry_id );
        if ( ! $period || ( 'open' !== $period->status && ! $legacy_locked ) || 'completed' === ( $period->year_end_status ?? '' ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'year_end_period_not_open', 'دوره مالی باز یا قفل‌شده قدیمی که هنوز اختتامیه نشده باشد پیدا نشد.' );
        }
        $existing_close = $wpdb->get_var( $wpdb->prepare(
            'SELECT id FROM ' . self::t( 'journal_entries' ) . ' WHERE source_type=%s AND source_id=%d LIMIT 1',
            'year_end_close',
            (int) $period->id
        ) );
        if ( $existing_close ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'year_end_already_posted', 'سند اختتامیه این دوره قبلاً ثبت شده است؛ برای جلوگیری از ثبت تکراری عملیات متوقف شد.' );
        }
        $preview = self::year_end_preview( $period->id );
        if ( is_wp_error( $preview ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $preview;
        }
        if ( ! empty( $preview['unbalanced_entry_id'] ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'year_end_unbalanced_journal', 'دوره دارای سند حسابداری نامتوازن است؛ ابتدا سند شماره ' . absint( $preview['unbalanced_entry_id'] ) . ' را اصلاح کنید.' );
        }
        $equity_account_id = absint( $equity_account_id );
        $equity_account = $wpdb->get_row( $wpdb->prepare(
            'SELECT id,account_type,status FROM ' . self::t( 'accounts' ) . ' WHERE id=%d',
            $equity_account_id
        ) );
        if ( ! $equity_account || 'equity' !== $equity_account->account_type || 'active' !== $equity_account->status ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'year_end_equity_account_invalid', 'حساب سود و زیان انباشته باید یک حساب حقوق مالکانه فعال باشد.' );
        }
        $pnl_rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT a.id,a.name,a.account_type,COALESCE(SUM(jl.debit),0) debit_total,COALESCE(SUM(jl.credit),0) credit_total
             FROM ' . self::t( 'accounts' ) . ' a
             INNER JOIN ' . self::t( 'journal_lines' ) . ' jl ON jl.account_id=a.id
             INNER JOIN ' . self::t( 'journal_entries' ) . " je ON je.id=jl.entry_id AND je.status='posted'
             WHERE je.entry_date BETWEEN %s AND %s AND a.account_type IN ('revenue','expense')
             GROUP BY a.id ORDER BY a.code ASC",
            $period->start_date,
            $period->end_date
        ) );
        $closing = self::build_year_end_closing_lines( $pnl_rows, $equity_account_id );
        $closing_entry_id = 0;
        if ( ! empty( $closing['lines'] ) ) {
            $closing_entry_id = self::insert_entry(
                $period->end_date,
                'سند اختتامیه ' . $period->name,
                $closing['lines'],
                'year_end_close',
                $period->id,
                $legacy_locked ? $period->id : 0
            );
            if ( is_wp_error( $closing_entry_id ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $closing_entry_id;
            }
        }
        $carry_start = self::fiscal_carry_start( $period->start_date );
        $opening_sql = 'SELECT a.id,a.name,a.account_type,COALESCE(SUM(jl.debit),0) debit_total,COALESCE(SUM(jl.credit),0) credit_total
             FROM ' . self::t( 'accounts' ) . ' a
             INNER JOIN ' . self::t( 'journal_lines' ) . ' jl ON jl.account_id=a.id
             INNER JOIN ' . self::t( 'journal_entries' ) . " je ON je.id=jl.entry_id AND je.status='posted'
             WHERE je.entry_date <= %s AND a.account_type IN ('asset','liability','equity')";
        $opening_params = array( $period->end_date );
        if ( $carry_start ) {
            $opening_sql .= ' AND je.entry_date >= %s';
            $opening_params[] = $carry_start;
        }
        $opening_sql .= ' GROUP BY a.id ORDER BY a.code ASC';
        $opening_rows = $wpdb->get_results( $wpdb->prepare( $opening_sql, $opening_params ) );
        $opening_lines = self::build_year_end_opening_lines( $opening_rows );
        $opening_debit_total = 0;
        $opening_credit_total = 0;
        foreach ( $opening_lines as $opening_line ) {
            $opening_debit_total += (int) $opening_line['debit'];
            $opening_credit_total += (int) $opening_line['credit'];
        }
        if ( $opening_debit_total !== $opening_credit_total ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'year_end_opening_unbalanced', 'مانده تجمعی حساب‌های ترازنامه پس از اختتامیه متوازن نیست؛ عملیات برای جلوگیری از انتقال مانده نادرست لغو شد.' );
        }
        $opening_entry_id = 0;
        if ( ! empty( $opening_lines ) ) {
            $opening_entry_id = self::insert_entry(
                $preview['next_start'],
                'سند افتتاحیه ' . $preview['next_period']->name,
                $opening_lines,
                'year_end_opening',
                $period->id
            );
            if ( is_wp_error( $opening_entry_id ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $opening_entry_id;
            }
        }
        $updated = $wpdb->update( self::t( 'accounting_periods' ), array(
            'status' => 'closed',
            'year_end_status' => 'completed',
            'closing_entry_id' => absint( $closing_entry_id ),
            'opening_entry_id' => absint( $opening_entry_id ),
            'closed_by' => get_current_user_id(),
            'closed_at' => self::now(),
        ), array( 'id' => $period->id ) );
        if ( false === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'year_end_period_update_failed', 'ثبت وضعیت نهایی دوره مالی انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log(
            'accounting_year_end_completed',
            'accounting_period',
            $period->id,
            'closing_entry=' . absint( $closing_entry_id ) . '; opening_entry=' . absint( $opening_entry_id ) . '; retained_earnings_account=' . $equity_account_id
        );
        return array(
            'closing_entry_id' => absint( $closing_entry_id ),
            'opening_entry_id' => absint( $opening_entry_id ),
            'net_profit' => (int) $closing['net_profit'],
            'next_period_id' => absint( $preview['next_period']->id ),
        );
    }

    public static function close_period( $period_id ) {
        global $wpdb;
        $equity_account_id = (int) $wpdb->get_var( $wpdb->prepare(
            'SELECT id FROM ' . self::t( 'accounts' ) . " WHERE code=%s AND account_type='equity' AND status='active' LIMIT 1",
            '3100'
        ) );
        if ( ! $equity_account_id ) {
            $equity_account_id = (int) $wpdb->get_var(
                'SELECT id FROM ' . self::t( 'accounts' ) . " WHERE account_type='equity' AND status='active' ORDER BY code ASC LIMIT 1"
            );
        }
        if ( ! $equity_account_id ) {
            return new WP_Error( 'year_end_equity_account_missing', 'برای بستن سال مالی حداقل یک حساب حقوق مالکانه فعال لازم است.' );
        }
        return self::year_end_close_period( $period_id, $equity_account_id );
    }

    private static function legacy_close_period_disabled( $period_id ) {
        return new WP_Error( 'period_close_requires_year_end', 'بستن دوره باید از گردش کار اختتامیه و افتتاحیه انجام شود.' );
    }

    public static function trial_balance( $from = '', $to = '', $exclude_closing_entries = false ) {
        global $wpdb;
        $from = '' === (string) $from ? '' : ( self::normalize_date( $from ) ?: '' );
        $to = '' === (string) $to ? '' : ( self::normalize_date( $to ) ?: '' );
        $join = " AND je.status = 'posted' ";
        if ( $exclude_closing_entries ) {
            $join .= " AND je.source_type <> 'year_end_close' ";
        }
        $params = array();
        if ( self::valid_date( $from ) ) {
            $join .= ' AND je.entry_date >= %s';
            $params[] = $from;
        }
        if ( self::valid_date( $to ) ) {
            $join .= ' AND je.entry_date <= %s';
            $params[] = $to;
        }
        $sql = 'SELECT a.id,a.code,a.name,a.account_type,a.normal_balance,COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jl.debit ELSE 0 END),0) debit_total,COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jl.credit ELSE 0 END),0) credit_total FROM ' . self::t( 'accounts' ) . ' a LEFT JOIN ' . self::t( 'journal_lines' ) . ' jl ON jl.account_id=a.id LEFT JOIN ' . self::t( 'journal_entries' ) . ' je ON je.id=jl.entry_id' . $join . ' GROUP BY a.id ORDER BY a.code ASC';
        return $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql );
    }

    public static function account_ledger( $account_id, $from = '', $to = '' ) {
        global $wpdb;
        $from = '' === (string) $from ? '' : ( self::normalize_date( $from ) ?: '' );
        $to = '' === (string) $to ? '' : ( self::normalize_date( $to ) ?: '' );
        $account_id = absint( $account_id );
        $account = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'accounts' ) . ' WHERE id = %d', $account_id ) );
        if ( ! $account ) {
            return new WP_Error( 'account_missing', 'حساب انتخاب‌شده پیدا نشد.' );
        }
        $where = ' WHERE jl.account_id = %d AND je.status = %s';
        $params = array( $account_id, 'posted' );
        if ( self::valid_date( $from ) ) {
            $where .= ' AND je.entry_date >= %s';
            $params[] = $from;
        }
        if ( self::valid_date( $to ) ) {
            $where .= ' AND je.entry_date <= %s';
            $params[] = $to;
        }
        $sql = 'SELECT je.entry_no,je.entry_date,je.description,jl.debit,jl.credit,jl.party_type,jl.party_id,jl.description line_description FROM ' . self::t( 'journal_lines' ) . ' jl INNER JOIN ' . self::t( 'journal_entries' ) . ' je ON je.id=jl.entry_id' . $where . ' ORDER BY je.entry_date ASC,je.id ASC,jl.id ASC';
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        $balance = 0;
        if ( self::valid_date( $from ) ) {
            $carry_start = self::fiscal_carry_start( $from );
            $opening_sql = 'SELECT COALESCE(SUM(jl.debit),0)-COALESCE(SUM(jl.credit),0) FROM ' . self::t( 'journal_lines' ) . ' jl INNER JOIN ' . self::t( 'journal_entries' ) . ' je ON je.id=jl.entry_id WHERE jl.account_id=%d AND je.status=%s AND je.entry_date < %s';
            $opening_params = array( $account_id, 'posted', $from );
            if ( $carry_start ) {
                $opening_sql .= ' AND je.entry_date >= %s';
                $opening_params[] = $carry_start;
            }
            $balance = (int) $wpdb->get_var( $wpdb->prepare( $opening_sql, $opening_params ) );
        }
        foreach ( $rows as $row ) {
            $balance += (int) $row->debit - (int) $row->credit;
            $row->running_balance = $balance;
        }
        return array( 'account' => $account, 'rows' => $rows );
    }

    public static function treasury_balance( $treasury_id ) {
        global $wpdb;
        $chart_id = (int) $wpdb->get_var( $wpdb->prepare(
            'SELECT chart_account_id FROM ' . self::t( 'cash_bank_accounts' ) . ' WHERE id = %d',
            absint( $treasury_id )
        ) );
        if ( ! $chart_id ) {
            return 0;
        }
        $carry_start = self::fiscal_carry_start( current_time( 'Y-m-d' ) );
        $sql = 'SELECT COALESCE(SUM(jl.debit),0) debit_total,COALESCE(SUM(jl.credit),0) credit_total FROM ' . self::t( 'journal_lines' ) . ' jl INNER JOIN ' . self::t( 'journal_entries' ) . " je ON je.id=jl.entry_id AND je.status='posted' WHERE jl.account_id = %d";
        $params = array( $chart_id );
        if ( $carry_start ) {
            $sql .= ' AND je.entry_date >= %s';
            $params[] = $carry_start;
        }
        $row = $wpdb->get_row( $wpdb->prepare( $sql, $params ) );
        return (int) $row->debit_total - (int) $row->credit_total;
    }

    public static function financial_summary( $from = '', $to = '' ) {
        $from = '' === (string) $from ? '' : ( self::normalize_date( $from ) ?: '' );
        $to = '' === (string) $to ? '' : ( self::normalize_date( $to ) ?: '' );
        $balance_start = self::fiscal_carry_start( $to ?: current_time( 'Y-m-d' ) );
        $period_start = self::valid_date( $from ) ? $from : $balance_start;
        $balance_rows = self::trial_balance( $balance_start, $to, true );
        $period_rows = self::trial_balance( $period_start, $to, true );
        $summary = array(
            'assets' => 0,
            'liabilities' => 0,
            'equity' => 0,
            'revenue' => 0,
            'expenses' => 0,
            'net_profit' => 0,
            'cash_movement' => 0,
        );
        foreach ( $balance_rows as $row ) {
            $debit = (int) $row->debit_total;
            $credit = (int) $row->credit_total;
            if ( 'asset' === $row->account_type ) {
                $summary['assets'] += $debit - $credit;
            } elseif ( 'liability' === $row->account_type ) {
                $summary['liabilities'] += $credit - $debit;
            } elseif ( 'equity' === $row->account_type ) {
                $summary['equity'] += $credit - $debit;
            }
        }
        foreach ( $period_rows as $row ) {
            $debit = (int) $row->debit_total;
            $credit = (int) $row->credit_total;
            if ( 'revenue' === $row->account_type ) {
                $summary['revenue'] += $credit - $debit;
            } elseif ( 'expense' === $row->account_type ) {
                $summary['expenses'] += $debit - $credit;
            }
        }
        $summary['net_profit'] = $summary['revenue'] - $summary['expenses'];
        $balance_profit = 0;
        foreach ( $balance_rows as $row ) {
            if ( 'revenue' === $row->account_type ) {
                $balance_profit += (int) $row->credit_total - (int) $row->debit_total;
            } elseif ( 'expense' === $row->account_type ) {
                $balance_profit -= (int) $row->debit_total - (int) $row->credit_total;
            }
        }
        global $wpdb;
        $treasuries = self::treasury_accounts();
        foreach ( $treasuries as $treasury ) {
            $sql = 'SELECT COALESCE(SUM(jl.debit),0)-COALESCE(SUM(jl.credit),0) FROM ' . self::t( 'journal_lines' ) . ' jl INNER JOIN ' . self::t( 'journal_entries' ) . ' je ON je.id=jl.entry_id WHERE jl.account_id=%d AND je.status=%s';
            $params = array( (int) $treasury->chart_account_id, 'posted' );
            if ( self::valid_date( $from ) ) {
                $sql .= ' AND je.entry_date >= %s';
                $params[] = $from;
            }
            if ( self::valid_date( $to ) ) {
                $sql .= ' AND je.entry_date <= %s';
                $params[] = $to;
            }
            $sql .= " AND je.source_type <> 'year_end_opening'";
            $summary['cash_movement'] += (int) $wpdb->get_var( $wpdb->prepare( $sql, $params ) );
        }
        $summary['balance_check'] = $summary['assets'] - ( $summary['liabilities'] + $summary['equity'] + $balance_profit );
        return $summary;
    }

    public static function accounts() {
        global $wpdb;
        return $wpdb->get_results( 'SELECT * FROM ' . self::t( 'accounts' ) . ' ORDER BY code ASC' );
    }

    public static function treasury_accounts() {
        global $wpdb;
        return $wpdb->get_results( 'SELECT cb.*,a.code chart_code FROM ' . self::t( 'cash_bank_accounts' ) . ' cb INNER JOIN ' . self::t( 'accounts' ) . ' a ON a.id=cb.chart_account_id ORDER BY cb.account_type,cb.name' );
    }
}
