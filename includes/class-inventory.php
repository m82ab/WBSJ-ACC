<?php

defined( 'ABSPATH' ) || exit;

/**
 * Inventory document and reservation operations.
 * All stock-changing operations are committed with an immutable movement trail.
 */
final class WBSJ_ACC_Inventory {
    private static function now() {
        return current_time( 'mysql' );
    }

    private static function qty_milli( $value ) {
        $value = str_replace( array( ',', '٬', '٫' ), array( '.', '', '.' ), trim( (string) $value ) );
        if ( ! preg_match( '/^-?\d+(?:\.\d{1,3})?$/', $value ) ) {
            return 0;
        }
        $negative = isset( $value[0] ) && '-' === $value[0];
        $unsigned = $negative ? substr( $value, 1 ) : $value;
        $parts = explode( '.', $unsigned, 2 );
        $milli = ( absint( $parts[0] ) * 1000 ) + ( isset( $parts[1] ) ? absint( str_pad( $parts[1], 3, '0' ) ) : 0 );
        return $negative ? -$milli : $milli;
    }

    private static function qty( $milli ) {
        $value = number_format( abs( (int) $milli ) / 1000, 3, '.', '' );
        return (int) $milli < 0 ? '-' . $value : $value;
    }

    private static function signed_qty( $milli ) {
        $value = self::qty( abs( (int) $milli ) );
        return (int) $milli < 0 ? '-' . $value : $value;
    }

    /**
     * Format a quantity without displaying insignificant trailing decimals.
     * Stored quantities retain their three-decimal precision; this affects
     * presentation only (e.g. 25.000 => 25 and 25.500 => 25.5).
     */
    public static function format_quantity( $value ) {
        $normalized = number_format( (float) $value, 3, '.', '' );
        $normalized = rtrim( rtrim( $normalized, '0' ), '.' );
        if ( '' === $normalized || '-0' === $normalized ) {
            $normalized = '0';
        }
        $decimals = false === strpos( $normalized, '.' ) ? 0 : strlen( substr( strrchr( $normalized, '.' ), 1 ) );
        if ( function_exists( 'number_format_i18n' ) ) {
            return number_format_i18n( (float) $normalized, $decimals );
        }
        return number_format( (float) $normalized, $decimals, '.', ',' );
    }

    private static function stock_row( $warehouse_id, $product_id, $lock = true ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'stock' );
        $product = $wpdb->get_row( $wpdb->prepare( 'SELECT id,purchase_price FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s', $product_id, 'active' ) );
        if ( ! $product ) {
            return new WP_Error( 'inventory_product_invalid', 'کالای انتخاب‌شده معتبر یا فعال نیست.' );
        }
        $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $table (warehouse_id,product_id,quantity,average_cost,updated_at) VALUES (%d,%d,0,%d,%s)", $warehouse_id, $product_id, (int) $product->purchase_price, self::now() ) );
        $sql = $wpdb->prepare( "SELECT * FROM $table WHERE warehouse_id=%d AND product_id=%d" . ( $lock ? ' FOR UPDATE' : '' ), $warehouse_id, $product_id );
        return $wpdb->get_row( $sql );
    }

    private static function write_movement( $warehouse_id, $product_id, $type, $qty_milli, $cost, $doc_id, $note ) {
        global $wpdb;
        $signed = (int) $qty_milli;
        return $wpdb->insert( WBSJ_ACC_Database::table( 'stock_movements' ), array(
            'warehouse_id' => absint( $warehouse_id ),
            'product_id' => absint( $product_id ),
            'movement_type' => sanitize_key( $type ),
            'quantity' => self::signed_qty( $signed ),
            'unit_cost' => absint( $cost ),
            'reference_type' => 'stock_document',
            'reference_id' => absint( $doc_id ),
            'note' => sanitize_textarea_field( $note ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
    }

    private static function apply_in( $warehouse_id, $product_id, $qty_milli, $unit_cost ) {
        global $wpdb;
        $row = self::stock_row( $warehouse_id, $product_id, true );
        if ( is_wp_error( $row ) || ! $row ) {
            return is_wp_error( $row ) ? $row : new WP_Error( 'inventory_stock_row', 'ردیف موجودی ایجاد نشد.' );
        }
        $old_qty = self::qty_milli( $row->quantity );
        $new_qty = $old_qty + $qty_milli;
        $old_cost = (int) $row->average_cost;
        $new_cost = $old_qty <= 0 ? $unit_cost : intdiv( ( $old_qty * $old_cost ) + ( $qty_milli * $unit_cost ) + intdiv( $new_qty, 2 ), $new_qty );
        $updated = $wpdb->update( WBSJ_ACC_Database::table( 'stock' ), array( 'quantity' => self::qty( $new_qty ), 'average_cost' => $new_cost, 'updated_at' => self::now() ), array( 'id' => $row->id ) );
        return false === $updated ? new WP_Error( 'inventory_in_update', 'افزایش موجودی انجام نشد.' ) : $new_cost;
    }

    private static function apply_out( $warehouse_id, $product_id, $qty_milli ) {
        global $wpdb;
        $row = self::stock_row( $warehouse_id, $product_id, true );
        if ( is_wp_error( $row ) || ! $row ) {
            return is_wp_error( $row ) ? $row : new WP_Error( 'inventory_stock_row', 'ردیف موجودی ایجاد نشد.' );
        }
        $old_qty = self::qty_milli( $row->quantity );
        if ( $old_qty < $qty_milli ) {
            return new WP_Error( 'inventory_insufficient', 'موجودی فیزیکی انبار برای این عملیات کافی نیست.' );
        }
        $updated = $wpdb->update( WBSJ_ACC_Database::table( 'stock' ), array( 'quantity' => self::qty( $old_qty - $qty_milli ), 'updated_at' => self::now() ), array( 'id' => $row->id ) );
        return false === $updated ? new WP_Error( 'inventory_out_update', 'کاهش موجودی انجام نشد.' ) : (int) $row->average_cost;
    }

    public static function create_document( $data, $items ) {
        global $wpdb;
        if ( ! is_array( $data ) || ! is_array( $items ) ) {
            return new WP_Error( 'inventory_document_payload', 'اطلاعات سند انبار معتبر نیست.' );
        }
        $types = array( 'receipt', 'issue', 'transfer', 'count', 'waste', 'damaged' );
        $type_raw = $data['document_type'] ?? '';
        $note_raw = $data['note'] ?? '';
        $date_raw = $data['document_date'] ?? current_time( 'Y-m-d' );
        $type = is_scalar( $type_raw ) ? sanitize_key( (string) $type_raw ) : '';
        $warehouse_id = absint( $data['warehouse_id'] ?? 0 );
        $destination_id = absint( $data['destination_warehouse_id'] ?? 0 );
        $note = is_scalar( $note_raw ) ? sanitize_textarea_field( (string) $note_raw ) : '';
        $doc_date_input = is_scalar( $date_raw ) ? sanitize_text_field( (string) $date_raw ) : '';
        $doc_date = WBSJ_ACC_Reports::normalize_date( $doc_date_input );
        if ( ! in_array( $type, $types, true ) || ! $warehouse_id || ! $doc_date || '' === $note || empty( $items ) ) {
            return new WP_Error( 'inventory_document_invalid', 'نوع سند، انبار، تاریخ و حداقل یک ردیف کالا الزامی است.' );
        }
        if ( 'transfer' === $type && ( ! $destination_id || $destination_id === $warehouse_id ) ) {
            return new WP_Error( 'inventory_transfer_target', 'برای انتقال، انبار مقصد متفاوت و معتبر انتخاب کنید.' );
        }
        $valid_warehouse = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' WHERE id=%d AND status=%s', $warehouse_id, 'active' ) );
        $valid_destination = 'transfer' !== $type || $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' WHERE id=%d AND status=%s', $destination_id, 'active' ) );
        if ( ! $valid_warehouse || ! $valid_destination ) {
            return new WP_Error( 'inventory_warehouse_invalid', 'انبار انتخاب‌شده معتبر یا فعال نیست.' );
        }
        $normalized = array();
        foreach ( $items as $item ) {
            if ( ! is_array( $item ) ) {
                return new WP_Error( 'inventory_document_line_invalid', 'ساختار یکی از ردیف‌های سند معتبر نیست.' );
            }
            $product_id = absint( $item['product_id'] ?? 0 );
            $quantity_value = $item['quantity'] ?? '';
            $quantity_raw = is_scalar( $quantity_value ) ? trim( (string) $quantity_value ) : '';
            $quantity_normalized = str_replace( array( ',', '٫' ), '.', $quantity_raw );
            $qty_milli = self::qty_milli( $quantity_normalized );
            $cost_value = $item['unit_cost'] ?? '';
            $cost_raw = is_scalar( $cost_value ) ? trim( (string) $cost_value ) : '';
            if ( '' !== $cost_raw && ! preg_match( '/^\d+$/', $cost_raw ) ) {
                return new WP_Error( 'inventory_document_cost_invalid', 'بهای واحد باید عدد صحیح و غیرمنفی باشد.' );
            }
            $cost = '' === $cost_raw ? 0 : (int) $cost_raw;
            if ( ! $product_id && '' === $quantity_raw ) {
                continue;
            }
            if ( ! $product_id || '' === $quantity_raw || ! preg_match( '/^\d+(?:\.\d{1,3})?$/', $quantity_normalized ) || ( 0 === $qty_milli && 'count' !== $type ) ) {
                return new WP_Error( 'inventory_document_line_invalid', 'هر ردیف استفاده‌شده باید کالا و مقدار معتبر داشته باشد. در انبارگردانی مقدار صفر صریح نیز مجاز است.' );
            }
            foreach ( $normalized as $existing_line ) {
                if ( (int) $existing_line['product_id'] === $product_id ) {
                    return new WP_Error( 'inventory_duplicate_line', 'یک کالا را در هر سند فقط یک‌بار وارد کنید.' );
                }
            }
            $normalized[] = array( 'product_id' => $product_id, 'qty_milli' => $qty_milli, 'unit_cost' => $cost );
        }
        if ( empty( $normalized ) ) {
            return new WP_Error( 'inventory_document_empty', 'حداقل یک ردیف کالای معتبر وارد کنید.' );
        }
        usort( $normalized, static function ( $a, $b ) { return (int) $a['product_id'] <=> (int) $b['product_id']; } );
        $doc_table = WBSJ_ACC_Database::table( 'stock_documents' );
        $line_table = WBSJ_ACC_Database::table( 'stock_document_items' );
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $doc_no = 'STK-' . current_time( 'Ymd-His' ) . '-' . wp_rand( 10, 99 );
        $inserted = $wpdb->insert( $doc_table, array(
            'document_no' => $doc_no,
            'document_type' => $type,
            'warehouse_id' => $warehouse_id,
            'destination_warehouse_id' => $destination_id,
            'document_date' => $doc_date,
            'status' => 'posted',
            'note' => $note,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $inserted ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'inventory_document_create', 'ثبت سربرگ سند انبار انجام نشد.' );
        }
        $doc_id = (int) $wpdb->insert_id;
        $audit_lines = array();
        foreach ( $normalized as $line ) {
            $product = $wpdb->get_row( $wpdb->prepare( 'SELECT id,name,track_stock,is_service,purchase_price FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s FOR UPDATE', $line['product_id'], 'active' ) );
            if ( ! $product || ! $product->track_stock || $product->is_service ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'inventory_nonstock_product', 'در اسناد انبار فقط کالاهای فعال و دارای کنترل موجودی مجاز هستند.' );
            }
            $qty_milli = $line['qty_milli'];
            $audit_lines[] = $product->name . ' × ' . self::qty( $qty_milli );
            $unit_cost = $line['unit_cost'] > 0 ? $line['unit_cost'] : (int) $product->purchase_price;
            $delta = 0;
            $lock_ids = 'transfer' === $type ? array( $warehouse_id, $destination_id ) : array( $warehouse_id );
            sort( $lock_ids, SORT_NUMERIC );
            foreach ( $lock_ids as $lock_warehouse_id ) {
                $locked_stock = self::stock_row( $lock_warehouse_id, $product->id, true );
                if ( is_wp_error( $locked_stock ) || ! $locked_stock ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return is_wp_error( $locked_stock ) ? $locked_stock : new WP_Error( 'inventory_stock_lock', 'قفل موجودی انبار انجام نشد.' );
                }
            }
            if ( in_array( $type, array( 'issue', 'transfer', 'waste', 'damaged' ), true ) && self::available_milli( $warehouse_id, $product->id ) < $qty_milli ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'inventory_reserved_or_insufficient', 'موجودی قابل برداشت پس از کسر رزروها کافی نیست.' );
            }
            if ( 'count' === $type && self::reserved_milli( $warehouse_id, $product->id ) > $qty_milli ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'inventory_count_reserved', 'مقدار شمارش‌شده از موجودی رزروشده کمتر است؛ ابتدا رزروها را تعیین تکلیف کنید.' );
            }
            if ( 'receipt' === $type ) {
                $applied = self::apply_in( $warehouse_id, $product->id, $qty_milli, $unit_cost );
                $delta = $qty_milli;
                $movement_type = 'receipt_in';
            } elseif ( 'transfer' === $type ) {
                $applied = self::apply_out( $warehouse_id, $product->id, $qty_milli );
                if ( ! is_wp_error( $applied ) ) {
                    $unit_cost = (int) $applied;
                    $dest_result = self::apply_in( $destination_id, $product->id, $qty_milli, $unit_cost );
                    if ( is_wp_error( $dest_result ) ) {
                        $applied = $dest_result;
                    }
                }
                $delta = -$qty_milli;
                $movement_type = 'transfer_out';
            } elseif ( 'issue' === $type ) {
                $applied = self::apply_out( $warehouse_id, $product->id, $qty_milli );
                if ( ! is_wp_error( $applied ) ) {
                    $unit_cost = (int) $applied;
                }
                $delta = -$qty_milli;
                $movement_type = 'issue_out';
            } elseif ( 'count' === $type ) {
                $row = self::stock_row( $warehouse_id, $product->id, true );
                if ( is_wp_error( $row ) || ! $row ) {
                    $applied = is_wp_error( $row ) ? $row : new WP_Error( 'inventory_count_row', 'موجودی کالا قابل خواندن نیست.' );
                } else {
                    $current = self::qty_milli( $row->quantity );
                    $delta = $qty_milli - $current;
                    $unit_cost = (int) $row->average_cost;
                    $updated = $wpdb->update( WBSJ_ACC_Database::table( 'stock' ), array( 'quantity' => self::qty( $qty_milli ), 'updated_at' => self::now() ), array( 'id' => $row->id ) );
                    $applied = false === $updated ? new WP_Error( 'inventory_count_update', 'ثبت نتیجه انبارگردانی انجام نشد.' ) : $unit_cost;
                }
                $movement_type = $delta >= 0 ? 'count_in' : 'count_out';
            } else {
                $applied = self::apply_out( $warehouse_id, $product->id, $qty_milli );
                if ( ! is_wp_error( $applied ) ) {
                    $unit_cost = (int) $applied;
                }
                $delta = -$qty_milli;
                $movement_type = 'waste' === $type ? 'waste_out' : ( 'damaged' === $type ? 'damaged_out' : 'issue_out' );
            }
            if ( is_wp_error( $applied ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return $applied;
            }
            $line_ok = $wpdb->insert( $line_table, array(
                'document_id' => $doc_id,
                'product_id' => $product->id,
                'product_name' => $product->name,
                'quantity' => self::qty( $qty_milli ),
                'quantity_delta' => self::signed_qty( $delta ),
                'unit_cost' => $unit_cost,
            ) );
            if ( ! $line_ok ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'inventory_document_line', 'ثبت ردیف سند انبار انجام نشد.' );
            }
            if ( 0 !== $delta ) {
                $movement_ok = self::write_movement( $warehouse_id, $product->id, $movement_type, $delta, $unit_cost, $doc_id, $note );
                if ( ! $movement_ok ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'inventory_document_movement', 'ثبت گردش انبار انجام نشد.' );
                }
                if ( 'transfer' === $type ) {
                    $movement_ok = self::write_movement( $destination_id, $product->id, 'transfer_in', $qty_milli, $unit_cost, $doc_id, $note );
                    if ( ! $movement_ok ) {
                        WBSJ_ACC_Database::rollback_transaction();
                        return new WP_Error( 'inventory_transfer_movement', 'ثبت ورود به انبار مقصد انجام نشد.' );
                    }
                }
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        $type_labels = array( 'receipt' => 'ورود کالا', 'issue' => 'خروج کالا', 'transfer' => 'انتقال بین انبارها', 'count' => 'انبارگردانی', 'waste' => 'ضایعات', 'damaged' => 'کالای آسیب‌دیده' );
        $audit_details = $doc_no . ' / ' . ( $type_labels[ $type ] ?? $type ) . ' / ' . implode( '؛ ', array_slice( $audit_lines, 0, 12 ) );
        if ( count( $audit_lines ) > 12 ) {
            $audit_details .= '؛ و ' . ( count( $audit_lines ) - 12 ) . ' ردیف دیگر';
        }
        WBSJ_ACC_Services::log( 'stock_document_posted', 'stock_document', $doc_id, $audit_details );
        do_action( 'wbsj_acc_stock_document_posted', absint( $doc_id ), sanitize_key( $type ) );
        return $doc_id;
    }

    public static function reserve( $data ) {
        global $wpdb;
        if ( ! is_array( $data ) ) {
            return new WP_Error( 'reservation_payload', 'اطلاعات رزرو معتبر نیست.' );
        }
        $product_id = absint( $data['product_id'] ?? 0 );
        $warehouse_id = absint( $data['warehouse_id'] ?? 0 );
        $quantity_value = $data['quantity'] ?? '';
        $qty_milli = is_scalar( $quantity_value ) ? self::qty_milli( $quantity_value ) : 0;
        $party_id = absint( $data['party_id'] ?? 0 );
        $party_type_value = $data['party_type'] ?? 'customer';
        $expires_value = $data['expires_at'] ?? '';
        $note_value = $data['note'] ?? '';
        $party_type = is_scalar( $party_type_value ) ? sanitize_key( (string) $party_type_value ) : '';
        $expires_input = is_scalar( $expires_value ) ? sanitize_text_field( (string) $expires_value ) : '';
        $expires = '' === $expires_input ? '' : WBSJ_ACC_Reports::normalize_date( $expires_input );
        $note = is_scalar( $note_value ) ? sanitize_textarea_field( (string) $note_value ) : '';
        if ( ! $product_id || ! $warehouse_id || $qty_milli <= 0 || ! in_array( $party_type, array( 'customer', 'internal' ), true ) ) {
            return new WP_Error( 'reservation_invalid', 'کالا، انبار و مقدار معتبر برای رزرو الزامی است.' );
        }
        if ( '' !== $expires_input && ( ! $expires || $expires < current_time( 'Y-m-d' ) ) ) {
            return new WP_Error( 'reservation_expiry', 'تاریخ انقضای رزرو باید معتبر و امروز یا در آینده باشد.' );
        }
        if ( 'customer' === $party_type && $party_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'customers' ) . ' WHERE id=%d AND status=%s', $party_id, 'active' ) ) ) {
            return new WP_Error( 'reservation_customer_invalid', 'مشتری انتخاب‌شده معتبر یا فعال نیست.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $stock = self::stock_row( $warehouse_id, $product_id, true );
        if ( is_wp_error( $stock ) || ! $stock ) {
            WBSJ_ACC_Database::rollback_transaction();
            return is_wp_error( $stock ) ? $stock : new WP_Error( 'reservation_stock', 'موجودی کالا پیدا نشد.' );
        }
        $reserved = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(quantity_milli-fulfilled_milli),0) FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE warehouse_id=%d AND product_id=%d AND status='active' AND (expires_at IS NULL OR expires_at >= %s)", $warehouse_id, $product_id, current_time( 'Y-m-d' ) ) );
        $physical = self::qty_milli( $stock->quantity );
        if ( $qty_milli > ( $physical - $reserved ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'reservation_exceeds_available', 'موجودی قابل رزرو کافی نیست.' );
        }
        $inserted = $wpdb->insert( WBSJ_ACC_Database::table( 'stock_reservations' ), array(
            'warehouse_id' => $warehouse_id,
            'product_id' => $product_id,
            'party_type' => $party_type,
            'party_id' => $party_id,
            'quantity_milli' => $qty_milli,
            'fulfilled_milli' => 0,
            'status' => 'active',
            'expires_at' => $expires ? $expires : null,
            'note' => $note,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $inserted ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'reservation_create', 'ثبت رزرو انجام نشد.' );
        }
        $id = (int) $wpdb->insert_id;
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'stock_reserved', 'reservation', $id, $note );
        return $id;
    }

    public static function release_reservation( $id ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'stock_reservations' );
        $updated = $wpdb->update( $table, array( 'status' => 'released', 'updated_at' => self::now() ), array( 'id' => absint( $id ), 'status' => 'active' ) );
        if ( false === $updated || 0 === $updated ) {
            return new WP_Error( 'reservation_release', 'رزرو فعال پیدا نشد یا آزادسازی آن انجام نشد.' );
        }
        WBSJ_ACC_Services::log( 'stock_reservation_released', 'reservation', $id, 'رزرو آزاد شد.' );
        return true;
    }

    public static function reserved_milli( $warehouse_id, $product_id ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(quantity_milli-fulfilled_milli),0) FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE warehouse_id=%d AND product_id=%d AND status='active' AND (expires_at IS NULL OR expires_at >= %s)", $warehouse_id, $product_id, current_time( 'Y-m-d' ) ) );
    }

    public static function customer_reserved_milli( $warehouse_id, $product_id, $party_id ) {
        global $wpdb;
        if ( ! $party_id ) {
            return 0;
        }
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(quantity_milli-fulfilled_milli),0) FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE warehouse_id=%d AND product_id=%d AND party_type='customer' AND party_id=%d AND status='active' AND (expires_at IS NULL OR expires_at >= %s)", $warehouse_id, $product_id, $party_id, current_time( 'Y-m-d' ) ) );
    }

    public static function reserved_for_others_milli( $warehouse_id, $product_id, $party_id = 0 ) {
        return max( 0, self::reserved_milli( $warehouse_id, $product_id ) - self::customer_reserved_milli( $warehouse_id, $product_id, $party_id ) );
    }

    public static function available_milli( $warehouse_id, $product_id, $party_id = 0 ) {
        global $wpdb;
        $stock = $wpdb->get_var( $wpdb->prepare( 'SELECT quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE warehouse_id=%d AND product_id=%d', $warehouse_id, $product_id ) );
        $physical = self::qty_milli( $stock );
        $other_reserved = self::reserved_for_others_milli( $warehouse_id, $product_id, $party_id );
        return max( 0, $physical - $other_reserved );
    }

    public static function fulfill_customer_reservations( $warehouse_id, $product_id, $party_id, $qty_milli ) {
        global $wpdb;
        if ( ! $party_id || $qty_milli <= 0 ) {
            return true;
        }
        $table = WBSJ_ACC_Database::table( 'stock_reservations' );
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE warehouse_id=%d AND product_id=%d AND party_type='customer' AND party_id=%d AND status='active' AND (expires_at IS NULL OR expires_at >= %s) ORDER BY id ASC FOR UPDATE", $warehouse_id, $product_id, $party_id, current_time( 'Y-m-d' ) ) );
        $remaining = $qty_milli;
        foreach ( $rows as $row ) {
            if ( $remaining <= 0 ) {
                break;
            }
            $open = max( 0, (int) $row->quantity_milli - (int) $row->fulfilled_milli );
            $consume = min( $open, $remaining );
            $new_fulfilled = (int) $row->fulfilled_milli + $consume;
            $status = $new_fulfilled >= (int) $row->quantity_milli ? 'fulfilled' : 'active';
            $ok = $wpdb->update( $table, array( 'fulfilled_milli' => $new_fulfilled, 'status' => $status, 'updated_at' => self::now() ), array( 'id' => $row->id ) );
            if ( false === $ok ) {
                return new WP_Error( 'reservation_fulfill', 'مصرف رزرو در زمان فروش ثبت نشد.' );
            }
            $remaining -= $consume;
        }
        return true;
    }
}
