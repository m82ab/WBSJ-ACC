<?php

defined( 'ABSPATH' ) || exit;

final class WBSJ_ACC_Services {
    private static function now() {
        return current_time( 'mysql' );
    }

    private static function idempotency_key( $token ) {
        if ( ! is_scalar( $token ) ) {
            return '';
        }
        $token = strtolower( trim( (string) $token ) );
        if ( ! preg_match( '/^[a-f0-9-]{36}$/', $token ) ) {
            return '';
        }
        return hash( 'sha256', $token );
    }

    private static function request_fingerprint( $payload ) {
        return hash( 'sha256', serialize( $payload ) );
    }

    private static function idempotent_record( $table, $request_key, $request_hash ) {
        global $wpdb;
        $record = $wpdb->get_row( $wpdb->prepare(
            "SELECT id,request_hash FROM $table WHERE request_key=%s LIMIT 1",
            $request_key
        ) );
        if ( ! $record ) {
            return null;
        }
        if ( ! is_string( $record->request_hash ) || ! hash_equals( $record->request_hash, $request_hash ) ) {
            return new WP_Error( 'idempotency_conflict', 'شناسه درخواست قبلاً با اطلاعات متفاوتی استفاده شده است. صفحه را تازه‌سازی و دوباره تلاش کنید.' );
        }
        return $record;
    }

    private static function record_serial_event( $serial_id, $event_type, $invoice_id, $invoice_item_id, $event_date, $before, $after, $notes = '' ) {
        global $wpdb;
        return (bool) $wpdb->insert( WBSJ_ACC_Database::table( 'product_serial_events' ), array(
            'serial_id' => absint( $serial_id ),
            'event_type' => sanitize_key( $event_type ),
            'invoice_id' => absint( $invoice_id ),
            'invoice_item_id' => absint( $invoice_item_id ),
            'event_date' => $event_date,
            'status_before' => sanitize_key( $before ),
            'status_after' => sanitize_key( $after ),
            'notes' => sanitize_textarea_field( $notes ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
    }

    public static function log( $event, $type = '', $object_id = 0, $details = '' ) {
        // Centralized logging is intentionally non-blocking and must never
        // interfere with the business transaction that has just completed.
        if ( class_exists( 'WBSJ_ACC_Audit' ) ) {
            WBSJ_ACC_Audit::record( $event, $type, $object_id, $details );
        }
    }

    public static function account_id( $code ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'accounts' ) . ' WHERE code = %s', $code ) );
    }

    private static function post_journal( $source_type, $source_id, $date, $description, $lines ) {
        global $wpdb;
        $periods_table = WBSJ_ACC_Database::table( 'accounting_periods' );
        $period_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $periods_table" );
        if ( $period_count > 0 ) {
            $period_status = $wpdb->get_var( $wpdb->prepare(
                "SELECT status FROM $periods_table WHERE %s BETWEEN start_date AND end_date LIMIT 1 FOR UPDATE",
                $date
            ) );
            if ( 'open' !== $period_status ) {
                return new WP_Error( 'accounting_period_locked', 'تاریخ عملیات در دوره مالی باز قرار ندارد یا دوره مربوطه بسته شده است.' );
            }
        }
        $debit = 0;
        $credit = 0;
        foreach ( $lines as $line ) {
            $debit += (int) $line['debit'];
            $credit += (int) $line['credit'];
        }
        if ( $debit !== $credit || $debit < 1 ) {
            return new WP_Error( 'unbalanced_entry', 'سند حسابداری تراز نیست.' );
        }
        $entries = WBSJ_ACC_Database::table( 'journal_entries' );
        $entry_no = 'JE-' . gmdate( 'ymdHis' ) . wp_rand( 10, 99 );
        $inserted = $wpdb->insert( $entries, array(
            'entry_no' => $entry_no,
            'source_type' => sanitize_key( $source_type ),
            'source_id' => absint( $source_id ),
            'entry_date' => $date,
            'description' => sanitize_text_field( $description ),
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $inserted ) {
            return new WP_Error( 'journal_insert_failed', 'ثبت سند حسابداری انجام نشد.' );
        }
        $entry_id = (int) $wpdb->insert_id;
        $line_table = WBSJ_ACC_Database::table( 'journal_lines' );
        foreach ( $lines as $line ) {
            $ok = $wpdb->insert( $line_table, array(
                'entry_id' => $entry_id,
                'account_id' => absint( $line['account_id'] ),
                'debit' => absint( $line['debit'] ),
                'credit' => absint( $line['credit'] ),
                'party_type' => isset( $line['party_type'] ) ? sanitize_key( $line['party_type'] ) : '',
                'party_id' => isset( $line['party_id'] ) ? absint( $line['party_id'] ) : 0,
                'description' => isset( $line['description'] ) ? sanitize_text_field( $line['description'] ) : '',
            ) );
            if ( ! $ok ) {
                return new WP_Error( 'journal_line_failed', 'ثبت ردیف سند حسابداری انجام نشد.' );
            }
        }
        return $entry_id;
    }

    private static function account_line( $code, $debit, $credit, $party_type = '', $party_id = 0, $description = '' ) {
        return array(
            'account_id' => self::account_id( $code ),
            'debit' => (int) $debit,
            'credit' => (int) $credit,
            'party_type' => $party_type,
            'party_id' => (int) $party_id,
            'description' => $description,
        );
    }

    public static function save_contact( $kind, $data, $id = 0 ) {
        global $wpdb;
        $kind = ( 'supplier' === $kind ) ? 'suppliers' : 'customers';
        $table = WBSJ_ACC_Database::table( $kind );
        $name = sanitize_text_field( $data['name'] ?? '' );
        if ( '' === $name ) {
            return new WP_Error( 'missing_name', 'نام شخص یا شرکت الزامی است.' );
        }
        $record = array(
            'name' => $name,
            'phone' => sanitize_text_field( $data['phone'] ?? '' ),
            'email' => sanitize_email( $data['email'] ?? '' ),
            'national_id' => sanitize_text_field( $data['national_id'] ?? '' ),
            'address' => sanitize_textarea_field( $data['address'] ?? '' ),
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'company_name' => sanitize_text_field( $data['company_name'] ?? '' ),
            'landline' => sanitize_text_field( $data['landline'] ?? '' ),
            'postal_code' => sanitize_text_field( $data['postal_code'] ?? '' ),
            'group_name' => sanitize_text_field( $data['group_name'] ?? '' ),
            'credit_limit' => absint( $data['credit_limit'] ?? 0 ),
            'discount_percent' => min( 100, max( 0, (float) ( $data['discount_percent'] ?? 0 ) ) ),
            'bank_details' => sanitize_textarea_field( $data['bank_details'] ?? '' ),
            'updated_at' => self::now(),
        );
        if ( 'customers' === $kind ) {
            $record['customer_type'] = in_array( $data['customer_type'] ?? 'normal', array( 'normal', 'wholesale', 'partner' ), true ) ? $data['customer_type'] : 'normal';
            $record['sms_marketing_consent'] = empty( $data['sms_marketing_consent'] ) ? 0 : 1;
            $record['sms_opt_out'] = empty( $data['sms_opt_out'] ) ? 0 : 1;
        }
        if ( $id ) {
            $updated = $wpdb->update( $table, $record, array( 'id' => absint( $id ) ) );
            if ( false === $updated ) {
                return new WP_Error( 'contact_update_failed', 'ذخیره اطلاعات انجام نشد.' );
            }
            self::log( 'contact_updated', $kind, $id, $name );
            return absint( $id );
        }
        $record['status'] = 'active';
        $record['created_at'] = self::now();
        $inserted = $wpdb->insert( $table, $record );
        if ( ! $inserted ) {
            return new WP_Error( 'contact_insert_failed', 'ثبت اطلاعات انجام نشد.' );
        }
        self::log( 'contact_created', $kind, $wpdb->insert_id, $name );
        return (int) $wpdb->insert_id;
    }

    public static function save_product( $data, $id = 0 ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'products' );
        $name = sanitize_text_field( $data['name'] ?? '' );
        if ( '' === $name ) {
            return new WP_Error( 'missing_product_name', 'نام کالا الزامی است.' );
        }
        $old_prices = array();
        $category_id = absint( $data['category_id'] ?? 0 );
        $category_name = sanitize_text_field( $data['category'] ?? '' );
        if ( $category_id ) {
            $resolved_category = $wpdb->get_var( $wpdb->prepare( 'SELECT name FROM ' . WBSJ_ACC_Database::table( 'product_categories' ) . ' WHERE id=%d AND status=%s', $category_id, 'active' ) );
            if ( ! $resolved_category ) {
                return new WP_Error( 'product_category_invalid', 'دسته‌بندی انتخاب‌شده معتبر نیست.' );
            }
            $category_name = $resolved_category;
        }
        $record = array(
            'sku' => sanitize_text_field( $data['sku'] ?? '' ),
            'barcode' => sanitize_text_field( $data['barcode'] ?? '' ),
            'name' => $name,
            'alt_name' => sanitize_text_field( $data['alt_name'] ?? '' ),
            'category' => $category_name,
            'category_id' => $category_id,
            'brand' => sanitize_text_field( $data['brand'] ?? '' ),
            'model' => sanitize_text_field( $data['model'] ?? '' ),
            'unit' => sanitize_text_field( $data['unit'] ?? 'عدد' ),
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'purchase_price' => absint( $data['purchase_price'] ?? 0 ),
            'partner_price' => absint( $data['partner_price'] ?? 0 ),
            'wholesale_price' => absint( $data['wholesale_price'] ?? 0 ),
            'sale_price' => absint( $data['sale_price'] ?? 0 ),
            'min_stock' => self::quantity( $data['min_stock'] ?? 0 ),
            'unlimited_stock' => empty( $data['unlimited_stock'] ) ? 0 : 1,
            'track_stock' => empty( $data['unlimited_stock'] ) && empty( $data['is_service'] ) && empty( $data['is_bundle'] ) && ! empty( $data['track_stock'] ) ? 1 : 0,
            'is_service' => empty( $data['is_service'] ) ? 0 : 1,
            'is_bundle' => empty( $data['is_bundle'] ) ? 0 : 1,
            'warranty_months' => min( 1200, max( 0, (int) ( $data['warranty_months'] ?? 0 ) ) ),
            'tax_item_id' => sanitize_text_field( $data['tax_item_id'] ?? '' ),
            'tax_percent' => isset( $data['tax_percent'] ) && is_numeric( $data['tax_percent'] ) ? max( 0, min( 100, (float) $data['tax_percent'] ) ) : 0,
            'last_price_update' => sanitize_text_field( $data['last_price_update'] ?? '' ),
            'updated_at' => self::now(),
        );
        if ( $id ) {
            $transaction = WBSJ_ACC_Database::begin_transaction();
            if ( is_wp_error( $transaction ) ) {
                return $transaction;
            }
            $old_price_row = $wpdb->get_row( $wpdb->prepare(
                'SELECT purchase_price,partner_price,wholesale_price,sale_price FROM ' . $table . ' WHERE id=%d FOR UPDATE',
                absint( $id )
            ), ARRAY_A );
            $old_prices = is_array( $old_price_row ) ? $old_price_row : array();
            if ( empty( $old_prices ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'product_not_found', 'کالای موردنظر برای ویرایش پیدا نشد.' );
            }
            $result = $wpdb->update( $table, $record, array( 'id' => absint( $id ) ) );
            if ( false === $result ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'product_update_failed', 'ویرایش کالا انجام نشد. کد کالا را بررسی کنید.' );
            }
            if ( class_exists( 'WBSJ_ACC_Product_Catalog' ) ) {
                $history_result = WBSJ_ACC_Product_Catalog::record_price_history( $id, $old_prices, $record, 'manual' );
                if ( is_wp_error( $history_result ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return $history_result;
                }
            }
            $committed = WBSJ_ACC_Database::commit_transaction();
            if ( is_wp_error( $committed ) ) {
                return $committed;
            }
            self::log( 'product_updated', 'product', $id, $name );
            return absint( $id );
        }
        $record['status'] = 'active';
        $record['created_at'] = self::now();
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $result = $wpdb->insert( $table, $record );
        if ( ! $result ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'product_insert_failed', 'ثبت کالا انجام نشد. احتمالاً کد کالا تکراری است.' );
        }
        $new_product_id = (int) $wpdb->insert_id;
        if ( class_exists( 'WBSJ_ACC_Product_Catalog' ) ) {
            $history_result = WBSJ_ACC_Product_Catalog::record_price_history( $new_product_id, array(), $record, 'manual' );
            if ( is_wp_error( $history_result ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $history_result;
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        self::log( 'product_created', 'product', $new_product_id, $name );
        return $new_product_id;
    }

    public static function save_warehouse( $data, $id = 0 ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'warehouses' );
        $name = sanitize_text_field( $data['name'] ?? '' );
        if ( '' === $name ) {
            return new WP_Error( 'missing_warehouse_name', 'نام انبار الزامی است.' );
        }
        $record = array(
            'code' => sanitize_text_field( $data['code'] ?? '' ),
            'name' => $name,
            'location' => sanitize_text_field( $data['location'] ?? '' ),
        );
        if ( $id ) {
            $result = $wpdb->update( $table, $record, array( 'id' => absint( $id ) ) );
            if ( false === $result ) {
                return new WP_Error( 'warehouse_update_failed', 'ویرایش انبار انجام نشد.' );
            }
            self::log( 'warehouse_updated', 'warehouse', absint( $id ), $name );
            return absint( $id );
        }
        $record['status'] = 'active';
        $record['created_at'] = self::now();
        $result = $wpdb->insert( $table, $record );
        if ( ! $result ) {
            return new WP_Error( 'warehouse_insert_failed', 'ثبت انبار انجام نشد. کد انبار را بررسی کنید.' );
        }
        self::log( 'warehouse_created', 'warehouse', $wpdb->insert_id, $name );
        return (int) $wpdb->insert_id;
    }

    private static function quantity( $value ) {
        $value = str_replace( ',', '.', trim( (string) $value ) );
        if ( ! preg_match( '/^\d+(?:\.\d+)?$/', $value ) ) {
            return '0.000';
        }
        $parts = explode( '.', $value, 2 );
        $whole = absint( $parts[0] );
        $fraction = isset( $parts[1] ) ? substr( str_pad( preg_replace( '/\D/', '', $parts[1] ), 3, '0' ), 0, 3 ) : '000';
        return $whole . '.' . $fraction;
    }

    private static function quantity_milli( $value ) {
        $value = trim( str_replace( ',', '.', (string) $value ) );
        $negative = isset( $value[0] ) && '-' === $value[0];
        $value = ltrim( $value, '-+' );
        $parts = explode( '.', self::quantity( $value ), 2 );
        $milli = ( absint( $parts[0] ) * 1000 ) + absint( $parts[1] ?? 0 );
        return $negative ? 0 - $milli : $milli;
    }

    private static function milli_quantity( $milli ) {
        $milli = (int) $milli;
        $negative = $milli < 0;
        $milli = abs( $milli );
        return ( $negative ? '-' : '' ) . intdiv( $milli, 1000 ) . '.' . str_pad( (string) ( $milli % 1000 ), 3, '0', STR_PAD_LEFT );
    }

    private static function money_for_quantity( $unit_price, $quantity ) {
        $milli = self::quantity_milli( $quantity );
        return intdiv( ( (int) $unit_price * $milli ) + 500, 1000 );
    }

    public static function save_invoice( $data, $items, $id = 0 ) {
        global $wpdb;
        $requested_type = sanitize_key( $data['type'] ?? 'sale' );
        $type = in_array( $requested_type, array( 'sale', 'purchase', 'service' ), true ) ? $requested_type : 'sale';
        $is_supplier_document = in_array( $type, array( 'purchase', 'service' ), true );
        $warehouse_id = ( 'service' === $type ) ? 0 : absint( $data['warehouse_id'] ?? 0 );
        $party_id = absint( $data['party_id'] ?? 0 );
        if ( ! $party_id && ! empty( $data['manual_party_name'] ) ) {
            $manual_party_name = function_exists( 'mb_substr' ) ? mb_substr( sanitize_text_field( $data['manual_party_name'] ), 0, 190 ) : substr( sanitize_text_field( $data['manual_party_name'] ), 0, 190 );
            $party_id = self::save_contact( $is_supplier_document ? 'supplier' : 'customer', array(
                'name' => $manual_party_name,
                'phone' => sanitize_text_field( $data['manual_party_phone'] ?? '' ),
                'company_name' => sanitize_text_field( $data['manual_party_company'] ?? '' ),
                'national_id' => sanitize_text_field( $data['manual_party_national_id'] ?? '' ),
                'postal_code' => sanitize_text_field( $data['manual_party_postal_code'] ?? '' ),
                'address' => sanitize_textarea_field( $data['manual_party_address'] ?? '' ),
            ) );
            if ( is_wp_error( $party_id ) ) {
                return $party_id;
            }
        }
        $project_id = absint( $data['project_id'] ?? 0 );
        if ( $project_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'projects' ) . " WHERE id=%d AND status NOT IN ('cancelled')", $project_id ) ) ) {
            return new WP_Error( 'invoice_project_invalid', 'پروژه انتخاب‌شده معتبر نیست.' );
        }
        $party_table = WBSJ_ACC_Database::table( $is_supplier_document ? 'suppliers' : 'customers' );
        if ( ! $party_id || ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $party_table WHERE id = %d AND status = 'active'", $party_id ) ) ) {
            return new WP_Error( 'invalid_party', 'انتخاب مشتری یا تأمین‌کننده معتبر الزامی است.' );
        }
        if ( $project_id && 'sale' === $type ) {
            $project_customer_id = (int) $wpdb->get_var( $wpdb->prepare(
                'SELECT customer_id FROM ' . WBSJ_ACC_Database::table( 'projects' ) . ' WHERE id=%d',
                $project_id
            ) );
            if ( $project_customer_id > 0 && $project_customer_id !== $party_id ) {
                return new WP_Error( 'invoice_project_customer_mismatch', 'مشتری فاکتور فروش با مشتری تعریف‌شده برای پروژه یکسان نیست.' );
            }
        }
        if ( 'service' !== $type && ( ! $warehouse_id || ! $wpdb->get_var( $wpdb->prepare( "SELECT id FROM " . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE id = %d AND status = 'active'", $warehouse_id ) ) ) ) {
            return new WP_Error( 'invalid_warehouse', 'انتخاب انبار معتبر الزامی است.' );
        }
        $prepared_items = array();
        $subtotal = 0;
        foreach ( (array) $items as $item ) {
            $product_id = absint( $item['product_id'] ?? 0 );
            $qty = self::quantity( $item['quantity'] ?? 0 );
            if ( self::quantity_milli( $qty ) <= 0 ) {
                continue;
            }

            $product = null;
            $manual_name = '';
            $manual_unit = '';
            $is_manual_line = ( 0 === $product_id );

            if ( $is_manual_line ) {
                $manual_name = function_exists( 'mb_substr' )
                    ? mb_substr( sanitize_text_field( $item['manual_name'] ?? '' ), 0, 190 )
                    : substr( sanitize_text_field( $item['manual_name'] ?? '' ), 0, 190 );
                $manual_unit = function_exists( 'mb_substr' )
                    ? mb_substr( sanitize_text_field( $item['manual_unit'] ?? 'عدد' ), 0, 40 )
                    : substr( sanitize_text_field( $item['manual_unit'] ?? 'عدد' ), 0, 40 );
                if ( '' === $manual_name || '' === $manual_unit ) {
                    return new WP_Error( 'manual_invoice_item_invalid', 'نام کالا/خدمت و واحد دستی الزامی است.' );
                }
                if ( 'sale' === $type && ! empty( $item['serial_numbers'] ) ) {
                    return new WP_Error( 'manual_invoice_serial_invalid', 'برای ردیف دستی امکان ثبت شماره سریال وجود ندارد؛ ابتدا کالا را به فهرست کالاها اضافه کنید.' );
                }
                // Preserve the established purchase workflow: manually typed purchase
                // lines are cataloged as non-stock service items. Sales lines, however,
                // stay invoice-only until the user chooses during finalization.
                if ( 'purchase' === $type ) {
                    $inserted_manual = $wpdb->insert( WBSJ_ACC_Database::table( 'products' ), array(
                        'name' => $manual_name,
                        'unit' => $manual_unit,
                        'track_stock' => 0,
                        'unlimited_stock' => 1,
                        'is_service' => 1,
                        'status' => 'active',
                        'created_at' => self::now(),
                        'updated_at' => self::now(),
                    ) );
                    if ( ! $inserted_manual ) {
                        return new WP_Error( 'manual_invoice_item_create_failed', 'ثبت ردیف دستی فاکتور خرید انجام نشد.' );
                    }
                    $product_id = (int) $wpdb->insert_id;
                    $is_manual_line = false;
                }
                $unit_name = $manual_unit;
                $unit_factor = '1.000000';
                $unit_id = 0;
                $base_quantity = $qty;
                $unit_cost = 0;
                $snapshot_name = $manual_name;
                $snapshot_sku = '';
                $unit_price = absint( $item['unit_price'] ?? 0 );
            } else {
                $product = $wpdb->get_row( $wpdb->prepare(
                    'SELECT * FROM ' . WBSJ_ACC_Database::table( 'products' ) . " WHERE id = %d AND status = 'active'",
                    $product_id
                ) );
                if ( ! $product ) {
                    return new WP_Error( 'invalid_product', 'یکی از کالاهای انتخاب‌شده معتبر نیست.' );
                }
                if ( 'service' === $type && empty( $product->is_service ) ) {
                    return new WP_Error( 'service_product_required', 'در فاکتور خدمات فقط خدمات ثبت‌شده یا شرح دستی خدمات قابل انتخاب است.' );
                }

                $unit_id = absint( $item['unit_id'] ?? 0 );
                $unit_name = (string) $product->unit;
                $unit_factor = '1.000000';
                if ( $unit_id ) {
                    $unit = $wpdb->get_row( $wpdb->prepare(
                        'SELECT * FROM ' . WBSJ_ACC_Database::table( 'product_units' ) . ' WHERE id=%d AND product_id=%d AND status=%s',
                        $unit_id,
                        $product_id,
                        'active'
                    ) );
                    if ( ! $unit || ( 'sale' === $type && empty( $unit->is_sale ) ) || ( in_array( $type, array( 'purchase', 'service' ), true ) && empty( $unit->is_purchase ) ) ) {
                        return new WP_Error( 'invalid_invoice_unit', 'واحد انتخاب‌شده برای این کالا یا نوع فاکتور معتبر نیست.' );
                    }
                    $unit_name = $unit->unit_name;
                    $unit_factor = (string) $unit->factor_to_base;
                }
                $base_quantity = WBSJ_ACC_Product_Catalog::convert_quantity_to_base( $qty, $unit_factor );
                if ( is_wp_error( $base_quantity ) || self::quantity_milli( $base_quantity ) < 1 ) {
                    return is_wp_error( $base_quantity ) ? $base_quantity : new WP_Error( 'invalid_base_quantity', 'مقدار تبدیل‌شده به واحد پایه معتبر نیست.' );
                }
                $unit_price = absint( $item['unit_price'] ?? ( 'sale' === $type ? $product->sale_price : $product->purchase_price ) );
                $unit_cost = (int) $product->purchase_price;
                $snapshot_name = sanitize_text_field( $item['product_name'] ?? $product->name );
                $snapshot_sku = sanitize_text_field( $item['sku'] ?? $product->sku );
            }

            $gross_line = self::money_for_quantity( $unit_price, $qty );
            $line_discount = min( absint( $item['discount'] ?? 0 ), $gross_line );
            $line_total = max( 0, $gross_line - $line_discount );
            $subtotal += $line_total;
            $prepared_items[] = array(
                'product_id' => $is_manual_line ? 0 : $product_id,
                'product_name' => '' !== $snapshot_name ? ( function_exists( 'mb_substr' ) ? mb_substr( $snapshot_name, 0, 190 ) : substr( $snapshot_name, 0, 190 ) ) : ( $product ? $product->name : $manual_name ),
                'sku' => function_exists( 'mb_substr' ) ? mb_substr( $snapshot_sku, 0, 80 ) : substr( $snapshot_sku, 0, 80 ),
                'quantity' => $qty,
                'unit_price' => $unit_price,
                'discount' => $line_discount,
                'line_total' => $line_total,
                'unit_cost' => $unit_cost,
                'unit_id' => $unit_id,
                'unit_name' => sanitize_text_field( $unit_name ),
                'unit_factor' => $unit_factor,
                'base_quantity' => $base_quantity,
                'serial_numbers' => sanitize_textarea_field( $item['serial_numbers'] ?? '' ),
            );
        }
        if ( empty( $prepared_items ) ) {
            return new WP_Error( 'empty_invoice', 'حداقل یک ردیف کالای معتبر به فاکتور اضافه کنید.' );
        }
        $discount = min( absint( $data['discount'] ?? 0 ), $subtotal );
        $tax = absint( $data['tax'] ?? 0 );
        $shipping = absint( $data['shipping'] ?? 0 );
        $total = max( 0, $subtotal - $discount + $tax + $shipping );
        $deduct_stock = ( 'sale' === $type && ! empty( $data['deduct_stock'] ) ) ? 1 : 0;
        if ( $total < 1 ) {
            return new WP_Error( 'zero_invoice_total', 'مبلغ نهایی فاکتور باید بیشتر از صفر باشد.' );
        }
        $date_input = sanitize_text_field( $data['invoice_date'] ?? current_time( 'Y-m-d' ) );
        $date = WBSJ_ACC_Reports::normalize_date( $date_input );
        if ( ! $date ) {
            return new WP_Error( 'invoice_date_invalid', 'تاریخ فاکتور معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }
        $request_key = '';
        $request_hash = '';
        if ( ! empty( $data['request_token'] ) ) {
            $request_key = self::idempotency_key( $data['request_token'] );
            if ( ! $request_key ) {
                return new WP_Error( 'invoice_request_token_invalid', 'شناسه یکتای درخواست فاکتور معتبر نیست؛ دوباره تلاش کنید.' );
            }
            $request_payload = array(
                'type' => $type,
                'party_id' => $party_id,
                'warehouse_id' => $warehouse_id,
                'project_id' => $project_id,
                'invoice_date' => $date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'deduct_stock' => $deduct_stock,
                'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
                'items' => $prepared_items,
            );
            $request_hash = self::request_fingerprint( $request_payload );
        }
        $invoice_table = WBSJ_ACC_Database::table( 'invoices' );
        $item_table = WBSJ_ACC_Database::table( 'invoice_items' );
        if ( $request_key && ! $id ) {
            $existing_request = self::idempotent_record( $invoice_table, $request_key, $request_hash );
            if ( is_wp_error( $existing_request ) ) {
                return $existing_request;
            }
            if ( $existing_request ) {
                return (int) $existing_request->id;
            }
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }

        if ( $request_key && ! $id ) {
            $existing_request = self::idempotent_record( $invoice_table, $request_key, $request_hash );
            if ( is_wp_error( $existing_request ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $existing_request;
            }
            if ( $existing_request ) {
                WBSJ_ACC_Database::rollback_transaction();
                return (int) $existing_request->id;
            }
        }

        if ( $id ) {
            // Lock the draft header before changing its lines. Issuance uses the same lock.
            $existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $invoice_table WHERE id=%d FOR UPDATE", absint( $id ) ) );
            if ( ! $existing || 'draft' !== $existing->status ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'invoice_locked', 'فقط فاکتور پیش‌نویس قابل ویرایش است.' );
            }
            if ( $existing->type !== $type ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'invoice_type_locked', 'نوع فاکتور پس از ایجاد قابل تغییر نیست.' );
            }
            $updated = $wpdb->update( $invoice_table, array(
                'party_id' => $party_id,
                'warehouse_id' => $warehouse_id,
                'project_id' => $project_id,
                'invoice_date' => $date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'due' => $total,
                'deduct_stock' => $deduct_stock,
                'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
                'updated_at' => self::now(),
            ), array( 'id' => absint( $id ), 'status' => 'draft' ) );
            if ( false === $updated ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'invoice_update_failed', 'ذخیره فاکتور انجام نشد.' );
            }
            $deleted = $wpdb->delete( $item_table, array( 'invoice_id' => absint( $id ) ) );
            if ( false === $deleted ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'invoice_items_replace_failed', 'حذف ردیف‌های قبلی پیش‌نویس انجام نشد.' );
            }
            $invoice_id = absint( $id );
        } else {
            $invoice_no = self::next_invoice_number( $type );
            if ( is_wp_error( $invoice_no ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $invoice_no;
            }
            $inserted = $wpdb->insert( $invoice_table, array(
                'invoice_no' => $invoice_no,
                'type' => $type,
                'party_id' => $party_id,
                'warehouse_id' => $warehouse_id,
                'project_id' => $project_id,
                'request_key' => $request_key ? $request_key : null,
                'request_hash' => $request_key ? $request_hash : null,
                'status' => 'draft',
                'invoice_date' => $date,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'shipping' => $shipping,
                'total' => $total,
                'paid' => 0,
                'due' => $total,
                'deduct_stock' => $deduct_stock,
                'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
                'updated_at' => self::now(),
            ) );
            if ( ! $inserted ) {
                WBSJ_ACC_Database::rollback_transaction();
                if ( $request_key ) {
                    $duplicate_request = self::idempotent_record( $invoice_table, $request_key, $request_hash );
                    if ( is_wp_error( $duplicate_request ) ) {
                        return $duplicate_request;
                    }
                    if ( $duplicate_request ) {
                        return (int) $duplicate_request->id;
                    }
                }
                return new WP_Error( 'invoice_insert_failed', 'ایجاد فاکتور انجام نشد.' );
            }
            $invoice_id = (int) $wpdb->insert_id;
        }

        foreach ( $prepared_items as $line ) {
            $line['invoice_id'] = $invoice_id;
            if ( false === $wpdb->insert( $item_table, $line ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'invoice_item_failed', 'ثبت ردیف‌های فاکتور انجام نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        self::log( $id ? 'invoice_draft_updated' : 'invoice_draft_created', 'invoice', $invoice_id, $type . ' / ' . $total );
        return $invoice_id;
    }

    private static function next_invoice_number( $type ) {
        global $wpdb;
        $prefix = ( 'purchase' === $type ) ? 'BUY' : ( 'service' === $type ? 'SRV' : 'SAL' );
        $year = gmdate( 'y' );
        $sequence_key = $prefix . '-' . $year;
        $sequence_table = WBSJ_ACC_Database::table( 'invoice_sequences' );
        $invoice_table = WBSJ_ACC_Database::table( 'invoices' );

        $seeded = $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO $sequence_table (sequence_key,next_number,updated_at) VALUES (%s,0,%s)",
            $sequence_key,
            self::now()
        ) );
        if ( false === $seeded ) {
            return new WP_Error( 'invoice_sequence_seed_failed', 'ایجاد ردیف شماره‌گذاری فاکتور انجام نشد.' );
        }

        $sequence = $wpdb->get_row( $wpdb->prepare(
            "SELECT sequence_key,next_number FROM $sequence_table WHERE sequence_key=%s FOR UPDATE",
            $sequence_key
        ) );
        if ( ! $sequence ) {
            return new WP_Error( 'invoice_sequence_lock_failed', 'قفل شماره‌گذاری فاکتور دریافت نشد.' );
        }

        $current = (int) $sequence->next_number;
        if ( $current < 1 ) {
            // Bootstrap the counter from historical invoices so upgrades never reuse a number.
            $last_number = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(invoice_no,'-',-1) AS UNSIGNED)),0) FROM $invoice_table WHERE invoice_no LIKE %s",
                $sequence_key . '-%'
            ) );
            $next = max( 1, $last_number + 1 );
        } else {
            $next = $current + 1;
        }

        $updated = $wpdb->update( $sequence_table, array(
            'next_number' => $next,
            'updated_at' => self::now(),
        ), array( 'sequence_key' => $sequence_key ) );
        if ( false === $updated ) {
            return new WP_Error( 'invoice_sequence_update_failed', 'به‌روزرسانی شمارنده فاکتور انجام نشد.' );
        }

        return $sequence_key . '-' . str_pad( (string) $next, 6, '0', STR_PAD_LEFT );
    }

    /**
     * Expand bundle products into their stock-controlled components.
     * Invoice revenue remains on the original bundle line; only stock and COGS
     * are calculated from the components.
     */
    private static function expand_sale_stock_items( $items ) {
        global $wpdb;
        $bundle_table = WBSJ_ACC_Database::table( 'product_bundle_items' );
        $expanded = array();

        $expand = function ( $product_id, $quantity_milli, $source_item, $path = array(), $depth = 0 ) use ( &$expand, &$expanded, $wpdb, $bundle_table ) {
            if ( $depth > 6 || in_array( (int) $product_id, $path, true ) ) {
                return new WP_Error( 'bundle_cycle', 'ساختار کالای ترکیبی دارای چرخه یا عمق بیش از حد است.' );
            }
            $components = $wpdb->get_results( $wpdb->prepare(
                "SELECT component_product_id,quantity FROM $bundle_table WHERE bundle_product_id=%d ORDER BY component_product_id",
                $product_id
            ) );
            if ( empty( $components ) ) {
                $key = (int) $product_id;
                if ( ! isset( $expanded[ $key ] ) ) {
                    $expanded[ $key ] = clone $source_item;
                    $expanded[ $key ]->product_id = $key;
                    $expanded[ $key ]->quantity = self::milli_quantity( $quantity_milli );
                    $expanded[ $key ]->base_quantity = self::milli_quantity( $quantity_milli );
                } else {
                    $sum = self::quantity_milli( $expanded[ $key ]->quantity ) + $quantity_milli;
                    $expanded[ $key ]->quantity = self::milli_quantity( $sum );
                    $expanded[ $key ]->base_quantity = $expanded[ $key ]->quantity;
                }
                return true;
            }
            $next_path = array_merge( $path, array( (int) $product_id ) );
            foreach ( $components as $component ) {
                $factor_milli = self::quantity_milli( $component->quantity );
                $component_qty = intdiv( ( $quantity_milli * $factor_milli ) + 500, 1000 );
                $result = $expand( (int) $component->component_product_id, $component_qty, $source_item, $next_path, $depth + 1 );
                if ( is_wp_error( $result ) ) {
                    return $result;
                }
            }
            return true;
        };

        foreach ( $items as $item ) {
            if ( absint( $item->product_id ) < 1 ) {
                continue;
            }
            $base_quantity = isset( $item->base_quantity ) && self::quantity_milli( $item->base_quantity ) > 0
                ? self::quantity_milli( $item->base_quantity )
                : self::quantity_milli( $item->quantity );
            $result = $expand( (int) $item->product_id, $base_quantity, $item );
            if ( is_wp_error( $result ) ) {
                return $result;
            }
        }
        return array_values( $expanded );
    }

    public static function issue_invoice( $invoice_id, $manual_item_decisions = null ) {
        global $wpdb;
        $invoice_table = WBSJ_ACC_Database::table( 'invoices' );
        $items_table = WBSJ_ACC_Database::table( 'invoice_items' );
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $invoice = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $invoice_table WHERE id = %d FOR UPDATE", absint( $invoice_id ) ) );
        if ( ! $invoice || 'draft' !== $invoice->status ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'invoice_not_draft', 'فاکتور پیدا نشد یا قبلاً قطعی شده است.' );
        }
        $items = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $items_table WHERE invoice_id = %d ORDER BY product_id ASC, id ASC", $invoice->id ) );
        if ( empty( $items ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'invoice_without_items', 'فاکتور فاقد ردیف کالا است.' );
        }

        // Manual sales lines remain invoice-only unless the user explicitly opts to add them to the catalog.
        if ( 'sale' === $invoice->type ) {
            foreach ( $items as $manual_item ) {
                if ( absint( $manual_item->product_id ) > 0 ) {
                    continue;
                }
                $decision = null;
                if ( is_array( $manual_item_decisions ) ) {
                    $decision = isset( $manual_item_decisions[ (int) $manual_item->id ] )
                        ? sanitize_key( $manual_item_decisions[ (int) $manual_item->id ] )
                        : '';
                    if ( ! in_array( $decision, array( 'add', 'keep' ), true ) ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'manual_item_decision_required', 'برای کالای دستی «' . sanitize_text_field( $manual_item->product_name ) . '» مشخص کنید به فهرست کالاها اضافه شود یا فقط در همین فاکتور بماند.' );
                    }
                } else {
                    // Programmatic integrations (e.g. Telegram) preserve the line without creating catalog records.
                    $decision = 'keep';
                }

                if ( 'add' === $decision ) {
                    $manual_name = sanitize_text_field( $manual_item->product_name );
                    $manual_unit = sanitize_text_field( $manual_item->unit_name ? $manual_item->unit_name : 'عدد' );
                    $existing_product_id = (int) $wpdb->get_var( $wpdb->prepare(
                        "SELECT id FROM " . WBSJ_ACC_Database::table( 'products' ) . " WHERE name=%s AND unit=%s AND status='active' ORDER BY id ASC LIMIT 1 FOR UPDATE",
                        $manual_name,
                        $manual_unit
                    ) );
                    if ( $existing_product_id ) {
                        $catalog_product_id = $existing_product_id;
                    } else {
                        $created = $wpdb->insert( WBSJ_ACC_Database::table( 'products' ), array(
                            'name' => $manual_name,
                            'unit' => $manual_unit,
                            'sale_price' => absint( $manual_item->unit_price ),
                            'track_stock' => 0,
                            'unlimited_stock' => 1,
                            'is_service' => 0,
                            'status' => 'active',
                            'created_at' => self::now(),
                            'updated_at' => self::now(),
                        ) );
                        if ( ! $created ) {
                            WBSJ_ACC_Database::rollback_transaction();
                            return new WP_Error( 'manual_item_catalog_create_failed', 'افزودن کالای «' . $manual_name . '» به فهرست کالاها انجام نشد.' );
                        }
                        $catalog_product_id = (int) $wpdb->insert_id;
                    }
                    $linked = $wpdb->update( $items_table, array( 'product_id' => $catalog_product_id ), array( 'id' => (int) $manual_item->id, 'invoice_id' => (int) $invoice->id, 'product_id' => 0 ) );
                    if ( false === $linked ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'manual_item_catalog_link_failed', 'اتصال کالای افزوده‌شده به فاکتور انجام نشد.' );
                    }
                    $manual_item->product_id = $catalog_product_id;
                }
            }
        }

        $stock_table = WBSJ_ACC_Database::table( 'stock' );
        $movement_table = WBSJ_ACC_Database::table( 'stock_movements' );
        if ( 'sale' === $invoice->type && ! $invoice->deduct_stock ) {
            foreach ( $items as $invoice_item ) {
                if ( ! empty( $invoice_item->serial_numbers ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'serial_requires_stock_deduction', 'ثبت شماره سریال فروخته‌شده فقط در فاکتوری مجاز است که کسر موجودی آن فعال باشد.' );
                }
            }
        }
        $cost_total = 0;
        $purchase_inventory_base = 0;
        $purchase_expense_base = 0;
        $stock_effect_items = $items;
        if ( 'sale' === $invoice->type && $invoice->deduct_stock ) {
            $stock_controlled_items = array_values( array_filter( $items, static function ( $row ) {
                return absint( $row->product_id ) > 0;
            } ) );
            $stock_effect_items = empty( $stock_controlled_items ) ? array() : self::expand_sale_stock_items( $stock_controlled_items );
            if ( is_wp_error( $stock_effect_items ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $stock_effect_items;
            }
            usort( $stock_effect_items, static function ( $left, $right ) {
                return (int) $left->product_id <=> (int) $right->product_id;
            } );
        }
        foreach ( $stock_effect_items as $item ) {
            if ( 'service' === $invoice->type ) {
                $purchase_expense_base += (int) $item->line_total;
                continue;
            }
            if ( absint( $item->product_id ) < 1 ) {
                if ( 'purchase' === $invoice->type ) {
                    $purchase_expense_base += (int) $item->line_total;
                }
                continue;
            }
            $product = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id = %d FOR UPDATE', $item->product_id ) );
            if ( ! $product ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'product_missing', 'یکی از کالاهای فاکتور دیگر در سیستم وجود ندارد.' );
            }
            if ( 'sale' === $invoice->type && $invoice->deduct_stock && $product->track_stock ) {
                $stock_seeded = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $stock_table (warehouse_id,product_id,quantity,average_cost,updated_at) VALUES (%d,%d,0,%d,%s)", $invoice->warehouse_id, $item->product_id, (int) $product->purchase_price, self::now() ) );
                if ( false === $stock_seeded ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'stock_seed_failed', 'ایجاد ردیف موجودی برای فاکتور انجام نشد.' );
                }
                $stock = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $stock_table WHERE warehouse_id = %d AND product_id = %d FOR UPDATE", $invoice->warehouse_id, $item->product_id ) );
                $physical_milli = $stock ? self::quantity_milli( $stock->quantity ) : 0;
                $available_milli = WBSJ_ACC_Inventory::available_milli( $invoice->warehouse_id, $item->product_id, $invoice->party_id );
                $available = self::milli_quantity( $available_milli );
                $settings = get_option( 'wbsj_acc_settings', array() );
                $allow_negative = ! empty( $settings['allow_negative_stock'] );
                $item_qty_milli = self::quantity_milli( $item->quantity );
                $reserved_for_others = WBSJ_ACC_Inventory::reserved_for_others_milli( $invoice->warehouse_id, $item->product_id, $invoice->party_id );
                if ( ( ! $allow_negative || $reserved_for_others > 0 ) && $available_milli < $item_qty_milli ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'insufficient_stock', sprintf( 'موجودی کالای «%s» کافی نیست. موجودی فعلی: %s', $item->product_name, $available ) );
                }
                $unit_cost = $stock && (int) $stock->average_cost > 0 ? (int) $stock->average_cost : (int) $product->purchase_price;
                $cost = self::money_for_quantity( $unit_cost, $item->quantity );
                $cost_total += $cost;
                $new_qty = self::milli_quantity( $physical_milli - $item_qty_milli );
                if ( $stock ) {
                    $updated = $wpdb->update( $stock_table, array( 'quantity' => $new_qty, 'updated_at' => self::now() ), array( 'id' => $stock->id ) );
                } else {
                    $updated = $wpdb->insert( $stock_table, array( 'warehouse_id' => $invoice->warehouse_id, 'product_id' => $item->product_id, 'quantity' => $new_qty, 'average_cost' => $unit_cost, 'updated_at' => self::now() ) );
                }
                if ( false === $updated ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'stock_update_failed', 'به‌روزرسانی موجودی انجام نشد.' );
                }
                $movement_ok = $wpdb->insert( $movement_table, array(
                    'warehouse_id' => $invoice->warehouse_id,
                    'product_id' => $item->product_id,
                    'source_item_id' => absint( $item->id ?? 0 ),
                    'movement_type' => 'sale_out',
                    'quantity' => '-' . $item->quantity,
                    'unit_cost' => $unit_cost,
                    'reference_type' => 'invoice',
                    'reference_id' => $invoice->id,
                    'note' => 'خروج بابت فاکتور فروش ' . $invoice->invoice_no,
                    'created_by' => get_current_user_id(),
                    'created_at' => self::now(),
                ) );
                if ( ! $movement_ok ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'stock_movement_failed', 'ثبت گردش انبار انجام نشد.' );
                }
                $reservation_result = WBSJ_ACC_Inventory::fulfill_customer_reservations( $invoice->warehouse_id, $item->product_id, $invoice->party_id, $item_qty_milli );
                if ( is_wp_error( $reservation_result ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return $reservation_result;
                }
            } elseif ( 'purchase' === $invoice->type && $product->track_stock ) {
                $purchase_inventory_base += (int) $item->line_total;
                $stock_seeded = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $stock_table (warehouse_id,product_id,quantity,average_cost,updated_at) VALUES (%d,%d,0,%d,%s)", $invoice->warehouse_id, $item->product_id, (int) $product->purchase_price, self::now() ) );
                if ( false === $stock_seeded ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'stock_seed_failed', 'ایجاد ردیف موجودی برای فاکتور انجام نشد.' );
                }
                $stock = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $stock_table WHERE warehouse_id = %d AND product_id = %d FOR UPDATE", $invoice->warehouse_id, $item->product_id ) );
                $old_qty_milli = $stock ? self::quantity_milli( $stock->quantity ) : 0;
                $old_cost = $stock ? (int) $stock->average_cost : 0;
                $incoming_qty_milli = isset( $item->base_quantity ) && self::quantity_milli( $item->base_quantity ) > 0
                    ? self::quantity_milli( $item->base_quantity )
                    : self::quantity_milli( $item->quantity );
                $unit_cost = $incoming_qty_milli > 0 ? intdiv( ( (int) $item->line_total * 1000 ) + intdiv( $incoming_qty_milli, 2 ), $incoming_qty_milli ) : (int) $item->unit_price;
                $new_qty_milli = $old_qty_milli + $incoming_qty_milli;
                $weighted_value = ( $old_qty_milli * $old_cost ) + ( $incoming_qty_milli * $unit_cost );
                $new_average = ( $old_qty_milli <= 0 || $new_qty_milli <= 0 ) ? $unit_cost : intdiv( $weighted_value + intdiv( $new_qty_milli, 2 ), $new_qty_milli );
                $new_qty = self::milli_quantity( $new_qty_milli );
                if ( $stock ) {
                    $updated = $wpdb->update( $stock_table, array( 'quantity' => $new_qty, 'average_cost' => $new_average, 'updated_at' => self::now() ), array( 'id' => $stock->id ) );
                } else {
                    $updated = $wpdb->insert( $stock_table, array( 'warehouse_id' => $invoice->warehouse_id, 'product_id' => $item->product_id, 'quantity' => $new_qty, 'average_cost' => $new_average, 'updated_at' => self::now() ) );
                }
                if ( false === $updated ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'stock_update_failed', 'افزایش موجودی انجام نشد.' );
                }
                $cost_updated = $wpdb->update( $items_table, array( 'unit_cost' => $unit_cost ), array( 'id' => $item->id ) );
                if ( false === $cost_updated ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'invoice_item_cost_failed', 'ثبت بهای تمام‌شده ردیف خرید انجام نشد.' );
                }
                $movement_ok = $wpdb->insert( $movement_table, array(
                    'warehouse_id' => $invoice->warehouse_id,
                    'product_id' => $item->product_id,
                    'source_item_id' => absint( $item->id ?? 0 ),
                    'movement_type' => 'purchase_in',
                    'quantity' => self::milli_quantity( $incoming_qty_milli ),
                    'unit_cost' => $unit_cost,
                    'reference_type' => 'invoice',
                    'reference_id' => $invoice->id,
                    'note' => 'ورود بابت فاکتور خرید ' . $invoice->invoice_no,
                    'created_by' => get_current_user_id(),
                    'created_at' => self::now(),
                ) );
                if ( ! $movement_ok ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'stock_movement_failed', 'ثبت گردش انبار انجام نشد.' );
                }
            } elseif ( 'purchase' === $invoice->type ) {
                $purchase_expense_base += (int) $item->line_total;
            }
        }

        if ( 'purchase' === $invoice->type ) {
            $serial_table = WBSJ_ACC_Database::table( 'product_serials' );
            foreach ( $items as $invoice_item ) {
                if ( absint( $invoice_item->product_id ) < 1 ) {
                    continue;
                }
                $raw_serials = isset( $invoice_item->serial_numbers ) ? (string) $invoice_item->serial_numbers : '';
                $serial_numbers = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/[\r\n,;]+/', $raw_serials ) ) ) ) );
                if ( empty( $serial_numbers ) ) {
                    continue;
                }
                $base_qty = isset( $invoice_item->base_quantity ) && self::quantity_milli( $invoice_item->base_quantity ) > 0
                    ? self::quantity_milli( $invoice_item->base_quantity )
                    : self::quantity_milli( $invoice_item->quantity );
                if ( $base_qty % 1000 !== 0 || count( $serial_numbers ) !== intdiv( $base_qty, 1000 ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'purchase_serial_quantity_mismatch', 'تعداد شماره‌سریال‌های خرید باید دقیقاً با تعداد واحد پایه برابر باشد.' );
                }
                $product_warranty_months = min( 1200, absint( $wpdb->get_var( $wpdb->prepare(
                    'SELECT warranty_months FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d',
                    $invoice_item->product_id
                ) ) ) );
                foreach ( $serial_numbers as $serial_no ) {
                    $serial_exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $serial_table WHERE serial_no=%s", $serial_no ) );
                    if ( $serial_exists ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'purchase_serial_duplicate', 'شماره سریال ' . $serial_no . ' قبلاً در سیستم ثبت شده است.' );
                    }
                    $serial_inserted = $wpdb->insert( $serial_table, array(
                        'product_id' => $invoice_item->product_id,
                        'warehouse_id' => $invoice->warehouse_id,
                        'serial_no' => $serial_no,
                        'status' => 'in_stock',
                        'purchase_invoice_id' => $invoice->id,
                        'purchase_invoice_item_id' => (int) $invoice_item->id,
                        'sold_invoice_id' => 0,
                        'sold_invoice_item_id' => 0,
                        'warranty_months' => $product_warranty_months,
                        'warranty_start' => null,
                        'warranty_end' => null,
                        'notes' => 'ثبت خودکار از فاکتور خرید ' . $invoice->invoice_no,
                        'created_by' => get_current_user_id(),
                        'created_at' => self::now(),
                    ) );
                    if ( ! $serial_inserted ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'purchase_serial_insert_failed', 'ثبت شماره سریال خرید انجام نشد.' );
                    }
                    if ( ! self::record_serial_event( $wpdb->insert_id, 'purchase_received', $invoice->id, $invoice_item->id, $invoice->invoice_date, '', 'in_stock', 'ورود سریال از فاکتور خرید ' . $invoice->invoice_no ) ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'purchase_serial_event_failed', 'ثبت تاریخچه ورود شماره سریال انجام نشد.' );
                    }
                }
            }
        }

        if ( 'sale' === $invoice->type && $invoice->deduct_stock ) {
            $serial_table = WBSJ_ACC_Database::table( 'product_serials' );
            foreach ( $items as $invoice_item ) {
                if ( absint( $invoice_item->product_id ) < 1 ) {
                    continue;
                }
                $raw_serials = isset( $invoice_item->serial_numbers ) ? (string) $invoice_item->serial_numbers : '';
                $serial_numbers = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/[\r\n,;]+/', $raw_serials ) ) ) ) );
                if ( empty( $serial_numbers ) ) {
                    continue;
                }
                $base_qty = isset( $invoice_item->base_quantity ) && self::quantity_milli( $invoice_item->base_quantity ) > 0
                    ? self::quantity_milli( $invoice_item->base_quantity )
                    : self::quantity_milli( $invoice_item->quantity );
                if ( $base_qty % 1000 !== 0 || count( $serial_numbers ) !== intdiv( $base_qty, 1000 ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'serial_quantity_mismatch', 'تعداد شماره‌سریال‌ها باید دقیقاً با تعداد واحد پایه فاکتور برابر باشد.' );
                }
                foreach ( $serial_numbers as $serial_no ) {
                    $serial = $wpdb->get_row( $wpdb->prepare(
                        "SELECT * FROM $serial_table WHERE serial_no=%s AND product_id=%d AND status=%s AND (warehouse_id=%d OR warehouse_id=0) FOR UPDATE",
                        $serial_no,
                        $invoice_item->product_id,
                        'in_stock',
                        $invoice->warehouse_id
                    ) );
                    if ( ! $serial ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'serial_unavailable', 'شماره سریال ' . $serial_no . ' در انبار انتخاب‌شده موجود یا قابل فروش نیست.' );
                    }
                    $warranty_start = $invoice->invoice_date;
                    $warranty_end = WBSJ_ACC_Operations::calculate_warranty_end_date( $warranty_start, (int) $serial->warranty_months );
                    $serial_updated = $wpdb->update( $serial_table, array(
                        'status' => 'sold',
                        'warehouse_id' => 0,
                        'sold_invoice_id' => $invoice->id,
                        'sold_invoice_item_id' => (int) $invoice_item->id,
                        'warranty_start' => $warranty_start,
                        'warranty_end' => $warranty_end,
                        'updated_at' => self::now(),
                    ), array( 'id' => $serial->id, 'status' => 'in_stock' ) );
                    if ( false === $serial_updated || 0 === $serial_updated ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'serial_assign_failed', 'اتصال شماره سریال به فاکتور انجام نشد.' );
                    }
                    if ( ! self::record_serial_event( $serial->id, 'sold', $invoice->id, $invoice_item->id, $warranty_start, 'in_stock', 'sold', 'فروش و شروع دوره گارانتی در فاکتور ' . $invoice->invoice_no ) ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'serial_sale_event_failed', 'ثبت تاریخچه فروش و گارانتی شماره سریال انجام نشد.' );
                    }
                }
            }
        }

        $lines = array();
        if ( 'sale' === $invoice->type ) {
            $party_type = 'customer';
            $lines[] = self::account_line( '1100', $invoice->total, 0, $party_type, $invoice->party_id, 'بدهکار بابت فاکتور فروش' );
            $revenue = (int) $invoice->subtotal - (int) $invoice->discount + (int) $invoice->shipping;
            if ( $revenue > 0 ) {
                $lines[] = self::account_line( '4000', 0, $revenue, '', 0, 'درآمد فروش' );
            }
            if ( (int) $invoice->tax > 0 ) {
                $lines[] = self::account_line( '2100', 0, $invoice->tax, '', 0, 'مالیات فروش' );
            }
            if ( $cost_total > 0 ) {
                $lines[] = self::account_line( '5000', $cost_total, 0, '', 0, 'بهای تمام‌شده کالای فروش‌رفته' );
                $lines[] = self::account_line( '1200', 0, $cost_total, '', 0, 'کاهش موجودی کالا' );
            }
        } else {
            $party_type = 'supplier';
            $purchase_base = $purchase_inventory_base + $purchase_expense_base;
            $inventory_value = $purchase_base > 0 ? intdiv( (int) $invoice->total * $purchase_inventory_base, $purchase_base ) : 0;
            $expense_value = (int) $invoice->total - $inventory_value;
            if ( $inventory_value > 0 ) {
                $lines[] = self::account_line( '1200', $inventory_value, 0, '', 0, 'افزایش موجودی ناشی از خرید' );
            }
            if ( $expense_value > 0 ) {
                $lines[] = self::account_line( '6000', $expense_value, 0, '', 0, 'خرید خدمات یا اقلام بدون کنترل موجودی' );
            }
            $lines[] = self::account_line( '2000', 0, $invoice->total, $party_type, $invoice->party_id, 'بدهی بابت فاکتور خرید' );
        }
        $entry = self::post_journal( 'invoice', $invoice->id, $invoice->invoice_date, 'قطعی‌سازی فاکتور ' . $invoice->invoice_no, $lines );
        if ( is_wp_error( $entry ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $entry;
        }
        $updated = $wpdb->update( $invoice_table, array( 'status' => 'issued', 'updated_at' => self::now() ), array( 'id' => $invoice->id, 'status' => 'draft' ) );
        if ( false === $updated || 0 === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'invoice_status_failed', 'تغییر وضعیت فاکتور انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        self::log( 'invoice_issued', 'invoice', $invoice->id, $invoice->invoice_no );
        do_action( 'wbsj_acc_invoice_issued', absint( $invoice->id ) );
        return true;
    }

    public static function add_payment( $data ) {
        global $wpdb;
        $invoice_id = absint( $data['invoice_id'] ?? 0 );
        $amount = absint( $data['amount'] ?? 0 );
        if ( $amount < 1 ) {
            return new WP_Error( 'invalid_payment_amount', 'مبلغ پرداخت باید بیشتر از صفر باشد.' );
        }
        $invoice_table = WBSJ_ACC_Database::table( 'invoices' );
        $date_input = sanitize_text_field( $data['payment_date'] ?? current_time( 'Y-m-d' ) );
        $date = WBSJ_ACC_Reports::normalize_date( $date_input );
        if ( ! $date ) {
            return new WP_Error( 'payment_date_invalid', 'تاریخ پرداخت معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }
        $method = in_array( $data['method'] ?? 'cash', array( 'cash', 'card', 'bank' ), true ) ? $data['method'] : 'cash';
        if ( 'cheque' === ( $data['method'] ?? '' ) ) {
            return new WP_Error( 'payment_use_check_register', 'برای دریافت یا پرداخت چک از بخش مدیریت چک‌ها استفاده کنید.' );
        }
        $treasury_id = absint( $data['treasury_account_id'] ?? 0 );
        $request_key = self::idempotency_key( $data['request_token'] ?? '' );
        if ( ! $request_key ) {
            return new WP_Error( 'payment_request_token_invalid', 'شناسه یکتای درخواست پرداخت معتبر نیست؛ فرم را تازه‌سازی کنید.' );
        }
        $payment_payload = array(
            'invoice_id' => $invoice_id,
            'amount' => $amount,
            'payment_date' => $date,
            'method' => $method,
            'treasury_account_id' => $treasury_id,
            'account_title' => sanitize_text_field( $data['account_title'] ?? '' ),
            'tracking_code' => sanitize_text_field( $data['tracking_code'] ?? '' ),
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
        );
        $request_hash = self::request_fingerprint( $payment_payload );
        $payments_table = WBSJ_ACC_Database::table( 'payments' );
        $existing_request = self::idempotent_record( $payments_table, $request_key, $request_hash );
        if ( is_wp_error( $existing_request ) ) {
            return $existing_request;
        }
        if ( $existing_request ) {
            do_action( 'wbsj_acc_payment_created', absint( $payment_id ), absint( $amount ), $direction );
        return true;
        }
        $cash_account_id = self::account_id( '1000' );
        if ( $treasury_id ) {
            $treasury_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active'", $treasury_id ) );
            if ( ! $treasury_row ) {
                return new WP_Error( 'payment_treasury_invalid', 'صندوق یا حساب بانکی انتخاب‌شده معتبر نیست.' );
            }
            $cash_account_id = (int) $treasury_row->chart_account_id;
        }

        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $invoice = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $invoice_table WHERE id = %d FOR UPDATE", $invoice_id ) );
        if ( ! $invoice || 'issued' !== $invoice->status ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'invalid_payment_invoice', 'برای ثبت پرداخت، فاکتور قطعی معتبر انتخاب کنید.' );
        }
        $existing_request = self::idempotent_record( $payments_table, $request_key, $request_hash );
        if ( is_wp_error( $existing_request ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $existing_request;
        }
        if ( $existing_request ) {
            WBSJ_ACC_Database::rollback_transaction();
            return true;
        }
        if ( $treasury_id ) {
            $locked_treasury = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active' FOR UPDATE", $treasury_id ) );
            if ( ! $locked_treasury ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'payment_treasury_invalid', 'صندوق یا حساب بانکی انتخاب‌شده دیگر فعال نیست.' );
            }
            $cash_account_id = (int) $locked_treasury->chart_account_id;
        }
        if ( $amount > (int) $invoice->due ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'payment_over_due', 'مبلغ پرداخت از مانده فاکتور بیشتر است.' );
        }
        $direction = in_array( $invoice->type, array( 'purchase', 'service' ), true ) ? 'out' : 'in';
        $inserted = $wpdb->insert( $payments_table, array(
            'invoice_id' => $invoice_id,
            'party_id' => $invoice->party_id,
            'direction' => $direction,
            'method' => $method,
            'treasury_account_id' => $treasury_id,
            'amount' => $amount,
            'payment_date' => $date,
            'account_title' => $payment_payload['account_title'],
            'tracking_code' => $payment_payload['tracking_code'],
            'request_key' => $request_key,
            'request_hash' => $request_hash,
            'notes' => $payment_payload['notes'],
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $inserted ) {
            $duplicate_request = self::idempotent_record( $payments_table, $request_key, $request_hash );
            WBSJ_ACC_Database::rollback_transaction();
            if ( is_wp_error( $duplicate_request ) ) {
                return $duplicate_request;
            }
            if ( $duplicate_request ) {
                return true;
            }
            return new WP_Error( 'payment_insert_failed', 'ثبت پرداخت انجام نشد.' );
        }
        $payment_id = (int) $wpdb->insert_id;
        if ( 'in' === $direction ) {
            $lines = array(
                array( 'account_id' => $cash_account_id, 'debit' => $amount, 'credit' => 0, 'description' => 'دریافت وجه' ),
                self::account_line( '1100', 0, $amount, 'customer', $invoice->party_id, 'تسویه مطالبات مشتری' ),
            );
        } else {
            if ( $treasury_id && WBSJ_ACC_Finance::treasury_balance( $treasury_id ) < $amount ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'payment_insufficient_treasury', 'موجودی صندوق یا بانک برای پرداخت کافی نیست.' );
            }
            $lines = array(
                self::account_line( '2000', $amount, 0, 'supplier', $invoice->party_id, 'تسویه بدهی تأمین‌کننده' ),
                array( 'account_id' => $cash_account_id, 'debit' => 0, 'credit' => $amount, 'description' => 'پرداخت وجه' ),
            );
        }
        $entry = self::post_journal( 'payment', $payment_id, $date, 'پرداخت فاکتور ' . $invoice->invoice_no, $lines );
        if ( is_wp_error( $entry ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $entry;
        }
        if ( $treasury_id ) {
            $treasury_recorded = $wpdb->insert( WBSJ_ACC_Database::table( 'treasury_transactions' ), array(
                'treasury_account_id' => $treasury_id,
                'direction' => ( 'in' === $direction ) ? 'deposit' : 'withdraw',
                'amount' => $amount,
                'transaction_date' => $date,
                'journal_entry_id' => $entry,
                'related_account_id' => ( 'in' === $direction ) ? self::account_id( '1100' ) : self::account_id( '2000' ),
                'reference' => sanitize_text_field( $data['tracking_code'] ?? '' ),
                'description' => 'تسویه فاکتور ' . $invoice->invoice_no,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $treasury_recorded ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'payment_treasury_log_failed', 'ثبت گردش صندوق/بانک انجام نشد.' );
            }
        }
        $updated = $wpdb->update( $invoice_table, array(
            'paid' => (int) $invoice->paid + $amount,
            'due' => (int) $invoice->due - $amount,
            'updated_at' => self::now(),
        ), array( 'id' => $invoice_id ) );
        if ( false === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'invoice_payment_update_failed', 'به‌روزرسانی مانده فاکتور انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        self::log( 'payment_created', 'payment', $payment_id, (string) $amount );
        return true;
    }

    public static function add_expense( $data ) {
        global $wpdb;
        $title = sanitize_text_field( $data['title'] ?? '' );
        $amount = absint( $data['amount'] ?? 0 );
        if ( '' === $title || $amount < 1 ) {
            return new WP_Error( 'invalid_expense', 'عنوان و مبلغ هزینه الزامی است.' );
        }
        if ( 'cheque' === ( $data['method'] ?? '' ) ) {
            return new WP_Error( 'expense_use_check_register', 'برای پرداخت با چک از بخش مدیریت چک‌ها استفاده کنید.' );
        }
        $date_input = sanitize_text_field( $data['expense_date'] ?? current_time( 'Y-m-d' ) );
        $date = WBSJ_ACC_Reports::normalize_date( $date_input );
        if ( ! $date ) {
            return new WP_Error( 'expense_date_invalid', 'تاریخ هزینه معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }
        global $wpdb;
        $treasury_id = absint( $data['treasury_account_id'] ?? 0 );
        $method = in_array( $data['method'] ?? 'cash', array( 'cash', 'card', 'bank' ), true ) ? $data['method'] : 'cash';
        $notes = sanitize_textarea_field( $data['notes'] ?? '' );
        $category = sanitize_text_field( $data['category'] ?? '' );
        $request_key = self::idempotency_key( $data['request_token'] ?? '' );
        if ( ! $request_key ) {
            return new WP_Error( 'expense_request_token_invalid', 'شناسه یکتای درخواست هزینه معتبر نیست؛ فرم را تازه‌سازی کنید.' );
        }
        $expense_payload = array(
            'title' => $title,
            'category' => $category,
            'amount' => $amount,
            'expense_date' => $date,
            'method' => $method,
            'treasury_account_id' => $treasury_id,
            'notes' => $notes,
        );
        $request_hash = self::request_fingerprint( $expense_payload );
        $expenses_table = WBSJ_ACC_Database::table( 'expenses' );
        $existing_request = self::idempotent_record( $expenses_table, $request_key, $request_hash );
        if ( is_wp_error( $existing_request ) ) {
            return $existing_request;
        }
        if ( $existing_request ) {
            return (int) $existing_request->id;
        }
        $cash_account_id = self::account_id( '1000' );
        if ( $treasury_id ) {
            $treasury_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active'", $treasury_id ) );
            if ( ! $treasury_row ) {
                return new WP_Error( 'expense_treasury_invalid', 'صندوق یا حساب بانکی انتخاب‌شده معتبر نیست.' );
            }
            $cash_account_id = (int) $treasury_row->chart_account_id;
            if ( WBSJ_ACC_Finance::treasury_balance( $treasury_id ) < $amount ) {
                return new WP_Error( 'expense_insufficient_treasury', 'موجودی صندوق یا بانک برای پرداخت هزینه کافی نیست.' );
            }
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        if ( $treasury_id ) {
            $locked_treasury = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM " . WBSJ_ACC_Database::table( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active' FOR UPDATE", $treasury_id ) );
            if ( ! $locked_treasury || WBSJ_ACC_Finance::treasury_balance( $treasury_id ) < $amount ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'expense_insufficient_treasury', 'حساب خزانه فعال نیست یا موجودی آن برای پرداخت هزینه کافی نیست.' );
            }
            $cash_account_id = (int) $locked_treasury->chart_account_id;
        }
        $inserted = $wpdb->insert( $expenses_table, array(
            'title' => $title,
            'category' => $category,
            'amount' => $amount,
            'expense_date' => $date,
            'method' => $method,
            'treasury_account_id' => $treasury_id,
            'request_key' => $request_key,
            'request_hash' => $request_hash,
            'notes' => $notes,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $inserted ) {
            $duplicate_request = self::idempotent_record( $expenses_table, $request_key, $request_hash );
            WBSJ_ACC_Database::rollback_transaction();
            if ( is_wp_error( $duplicate_request ) ) {
                return $duplicate_request;
            }
            if ( $duplicate_request ) {
                return (int) $duplicate_request->id;
            }
            return new WP_Error( 'expense_insert_failed', 'ثبت هزینه انجام نشد.' );
        }
        $expense_id = (int) $wpdb->insert_id;
        $entry = self::post_journal( 'expense', $expense_id, $date, 'ثبت هزینه ' . $title, array(
            self::account_line( '6000', $amount, 0, '', 0, $title ),
            array( 'account_id' => $cash_account_id, 'debit' => 0, 'credit' => $amount, 'description' => 'پرداخت هزینه' ),
        ) );
        if ( is_wp_error( $entry ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $entry;
        }
        if ( $treasury_id ) {
            $treasury_recorded = $wpdb->insert( WBSJ_ACC_Database::table( 'treasury_transactions' ), array(
                'treasury_account_id' => $treasury_id,
                'direction' => 'withdraw',
                'amount' => $amount,
                'transaction_date' => $date,
                'journal_entry_id' => $entry,
                'related_account_id' => self::account_id( '6000' ),
                'reference' => '',
                'description' => $title,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $treasury_recorded ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'expense_treasury_log_failed', 'ثبت گردش صندوق/بانک انجام نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        self::log( 'expense_created', 'expense', $expense_id, $title );
        do_action( 'wbsj_acc_expense_created', absint( $expense_id ), $title, absint( $amount ) );
        return $expense_id;
    }

    public static function adjust_stock( $data ) {
        global $wpdb;
        $product_id = absint( $data['product_id'] ?? 0 );
        $warehouse_id = absint( $data['warehouse_id'] ?? 0 );
        $qty = self::quantity( $data['quantity'] ?? 0 );
        $qty_milli = self::quantity_milli( $qty );
        $direction = ( 'out' === ( $data['direction'] ?? 'in' ) ) ? 'out' : 'in';
        $reason = sanitize_textarea_field( $data['reason'] ?? '' );
        if ( ! $product_id || ! $warehouse_id || $qty_milli <= 0 || '' === $reason ) {
            return new WP_Error( 'invalid_stock_adjustment', 'کالا، انبار، مقدار و علت اصلاح موجودی الزامی است.' );
        }

        $request_key = '';
        $request_hash = '';
        if ( ! empty( $data['request_token'] ) ) {
            $request_key = self::idempotency_key( $data['request_token'] );
            if ( ! $request_key ) {
                return new WP_Error( 'stock_request_token_invalid', 'شناسه یکتای درخواست اصلاح موجودی معتبر نیست.' );
            }
            $request_hash = self::request_fingerprint( array(
                'product_id' => $product_id,
                'warehouse_id' => $warehouse_id,
                'quantity' => $qty,
                'direction' => $direction,
                'reason' => $reason,
            ) );
        }
        $stock_table = WBSJ_ACC_Database::table( 'stock' );
        $document_table = WBSJ_ACC_Database::table( 'stock_documents' );
        $document_items_table = WBSJ_ACC_Database::table( 'stock_document_items' );
        $movement_table = WBSJ_ACC_Database::table( 'stock_movements' );
        if ( $request_key ) {
            $existing_request = self::idempotent_record( $document_table, $request_key, $request_hash );
            if ( is_wp_error( $existing_request ) ) {
                return $existing_request;
            }
            if ( $existing_request ) {
                do_action( 'wbsj_acc_stock_adjusted', absint( $document_id ), $document_no, $reason );
        return true;
            }
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }

        if ( $request_key ) {
            $existing_request = self::idempotent_record( $document_table, $request_key, $request_hash );
            if ( is_wp_error( $existing_request ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $existing_request;
            }
            if ( $existing_request ) {
                WBSJ_ACC_Database::rollback_transaction();
                return true;
            }
        }

        $product = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s FOR UPDATE',
            $product_id,
            'active'
        ) );
        $warehouse = $wpdb->get_var( $wpdb->prepare(
            'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' WHERE id=%d AND status=%s',
            $warehouse_id,
            'active'
        ) );
        if ( ! $product || ! $warehouse || empty( $product->track_stock ) || ! empty( $product->is_service ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'invalid_stock_target', 'کالا یا انبار فعال و معتبر نیست یا کالا کنترل موجودی ندارد.' );
        }

        $stock_seeded = $wpdb->query( $wpdb->prepare(
            "INSERT IGNORE INTO $stock_table (warehouse_id,product_id,quantity,average_cost,updated_at) VALUES (%d,%d,0,%d,%s)",
            $warehouse_id,
            $product_id,
            (int) $product->purchase_price,
            self::now()
        ) );
        if ( false === $stock_seeded ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_seed_failed', 'ایجاد ردیف موجودی برای اصلاح انجام نشد.' );
        }
        $stock = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $stock_table WHERE warehouse_id=%d AND product_id=%d FOR UPDATE",
            $warehouse_id,
            $product_id
        ) );
        if ( ! $stock ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_row_missing', 'ردیف موجودی برای اصلاح پیدا نشد.' );
        }

        $old_qty_milli = self::quantity_milli( $stock->quantity );
        if ( 'out' === $direction && $qty_milli > max( 0, $old_qty_milli - WBSJ_ACC_Inventory::reserved_milli( $warehouse_id, $product_id ) ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_reserved_quantity', 'مقدار خروج از موجودی قابل استفاده پس از کسر رزروها بیشتر است.' );
        }
        $delta_milli = ( 'in' === $direction ) ? $qty_milli : -$qty_milli;
        $new_qty_milli = $old_qty_milli + $delta_milli;
        if ( $new_qty_milli < 0 ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_below_zero', 'موجودی برای این خروج کافی نیست.' );
        }
        $cost = (int) $stock->average_cost > 0 ? (int) $stock->average_cost : (int) $product->purchase_price;
        $document_no = 'ADJ-' . current_time( 'Ymd-His' ) . '-' . wp_rand( 10, 99 );
        $document_type = ( 'in' === $direction ) ? 'adjustment_in' : 'adjustment_out';
        $document_inserted = $wpdb->insert( $document_table, array(
            'document_no' => $document_no,
            'document_type' => $document_type,
            'warehouse_id' => $warehouse_id,
            'destination_warehouse_id' => 0,
            'document_date' => current_time( 'Y-m-d' ),
            'status' => 'posted',
            'request_key' => $request_key ? $request_key : null,
            'request_hash' => $request_key ? $request_hash : null,
            'note' => $reason,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $document_inserted ) {
            WBSJ_ACC_Database::rollback_transaction();
            if ( $request_key ) {
                $duplicate_request = self::idempotent_record( $document_table, $request_key, $request_hash );
                if ( is_wp_error( $duplicate_request ) ) {
                    return $duplicate_request;
                }
                if ( $duplicate_request ) {
                    return true;
                }
            }
            return new WP_Error( 'stock_adjustment_document_failed', 'ثبت سند اصلاح موجودی انجام نشد.' );
        }
        $document_id = (int) $wpdb->insert_id;

        $updated = $wpdb->update( $stock_table, array(
            'quantity' => self::milli_quantity( $new_qty_milli ),
            'updated_at' => self::now(),
        ), array( 'id' => $stock->id ) );
        if ( false === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_adjustment_failed', 'اصلاح موجودی انجام نشد.' );
        }

        $line_inserted = $wpdb->insert( $document_items_table, array(
            'document_id' => $document_id,
            'product_id' => $product_id,
            'product_name' => $product->name,
            'quantity' => self::milli_quantity( $qty_milli ),
            'quantity_delta' => self::milli_quantity( $delta_milli ),
            'unit_cost' => $cost,
        ) );
        if ( ! $line_inserted ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_adjustment_line_failed', 'ثبت ردیف سند اصلاح موجودی انجام نشد.' );
        }

        $movement = $wpdb->insert( $movement_table, array(
            'warehouse_id' => $warehouse_id,
            'product_id' => $product_id,
            'movement_type' => $document_type,
            'quantity' => self::milli_quantity( $delta_milli ),
            'unit_cost' => $cost,
            'reference_type' => 'stock_document',
            'reference_id' => $document_id,
            'note' => $reason,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $movement ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'stock_movement_failed', 'ثبت گردش موجودی انجام نشد.' );
        }

        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        $movement_label = ( 'in' === $direction ) ? 'افزایش موجودی' : 'کاهش موجودی';
        $stock_details = $document_no . ' / ' . $movement_label . ' / کالا: ' . $product->name . ' / مقدار: ' . $qty . ' / موجودی قبل: ' . self::milli_quantity( $old_qty_milli ) . ' / موجودی بعد: ' . self::milli_quantity( $new_qty_milli ) . ' / علت: ' . $reason;
        self::log( 'stock_adjusted', 'stock_document', $document_id, $stock_details );
        return true;
    }
}
