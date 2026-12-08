<?php

defined( 'ABSPATH' ) || exit;

/**
 * Operational modules for contacts, returns, projects and bank reconciliation.
 */
final class WBSJ_ACC_Operations {
    private static function now() {
        return current_time( 'mysql' );
    }

    private static function t( $name ) {
        return WBSJ_ACC_Database::table( $name );
    }

    private static function fail( $code, $message ) {
        return new WP_Error( $code, $message );
    }

    private static function milli( $quantity ) {
        return (int) round( (float) $quantity * 1000 );
    }

    private static function quantity( $milli ) {
        return number_format( $milli / 1000, 3, '.', '' );
    }

    private static function normalize_date( $date ) {
        return WBSJ_ACC_Reports::normalize_date( (string) $date );
    }

    private static function account_id( $code ) {
        global $wpdb;
        return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'accounts' ) . ' WHERE code=%s AND status=%s', $code, 'active' ) );
    }

    private static function rollback_fail( $code, $message ) {
        global $wpdb;
        WBSJ_ACC_Database::rollback_transaction();
        return self::fail( $code, $message );
    }

    public static function calculate_warranty_end_date( $start, $months ) {
        $months = min( 1200, max( 0, (int) $months ) );
        $start = (string) $start;
        if ( $months < 1 || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ) {
            return null;
        }
        $parts = array_map( 'intval', explode( '-', $start ) );
        if ( ! checkdate( $parts[1], $parts[2], $parts[0] ) ) {
            return null;
        }
        try {
            $date = new DateTimeImmutable( $start . ' 00:00:00' );
            $day = (int) $date->format( 'd' );
            $target = $date->modify( 'first day of this month' )->modify( '+' . $months . ' months' );
            return $target->setDate(
                (int) $target->format( 'Y' ),
                (int) $target->format( 'm' ),
                min( $day, (int) $target->format( 't' ) )
            )->format( 'Y-m-d' );
        } catch ( Exception $exception ) {
            return null;
        }
    }

    public static function calculate_refundable_amount( $return_amount, $invoice_due ) {
        return max( 0, (int) $return_amount - max( 0, (int) $invoice_due ) );
    }

    public static function project_settlement_remaining( $accrued, $settled ) {
        return max( 0, (int) $accrued - max( 0, (int) $settled ) );
    }

    public static function calculate_statement_match_score( $days_difference, $reference_match = false, $description_similarity = 0 ) {
        $days = abs( (int) $days_difference );
        $score = 55 + ( 0 === $days ? 30 : ( $days <= 1 ? 22 : ( $days <= 3 ? 14 : ( $days <= 7 ? 5 : 0 ) ) ) );
        if ( $reference_match ) {
            $score += 15;
        }
        $score += (int) round( min( 10, max( 0, (float) $description_similarity ) / 10 ) );
        return min( 100, $score );
    }

    public static function expand_bundle_quantities( $bundle_id, $quantity_milli, $component_map, $path = array(), $depth = 0 ) {
        $bundle_id = absint( $bundle_id );
        $quantity_milli = absint( $quantity_milli );
        if ( ! $bundle_id || $quantity_milli < 1 || $depth > 6 || in_array( $bundle_id, $path, true ) ) {
            return new WP_Error( 'return_bundle_cycle', 'ساختار کالای ترکیبی نامعتبر، دارای چرخه یا بیش از حد عمیق است.' );
        }
        $children = $component_map[ $bundle_id ] ?? array();
        if ( empty( $children ) ) {
            return array( $bundle_id => $quantity_milli );
        }
        $next_path = array_merge( $path, array( $bundle_id ) );
        $expanded = array();
        foreach ( $children as $child ) {
            $child_id = absint( $child['product_id'] ?? 0 );
            $factor_milli = self::milli( $child['quantity'] ?? 0 );
            if ( ! $child_id || $factor_milli < 1 ) {
                return new WP_Error( 'return_bundle_component_invalid', 'یکی از اجزای کالای ترکیبی مقدار یا شناسه نامعتبر دارد.' );
            }
            $child_quantity = intdiv( ( $quantity_milli * $factor_milli ) + 500, 1000 );
            if ( $child_quantity < 1 ) {
                return new WP_Error( 'return_bundle_component_rounding', 'مقدار یکی از اجزای کالای ترکیبی پس از محاسبه صفر شده است.' );
            }
            $nested = self::expand_bundle_quantities( $child_id, $child_quantity, $component_map, $next_path, $depth + 1 );
            if ( is_wp_error( $nested ) ) {
                return $nested;
            }
            foreach ( $nested as $product_id => $nested_quantity ) {
                $expanded[ $product_id ] = ( $expanded[ $product_id ] ?? 0 ) + (int) $nested_quantity;
            }
        }
        return $expanded;
    }

    private static function expand_return_components( $bundle_id, $quantity_milli ) {
        global $wpdb;
        $rows = $wpdb->get_results( 'SELECT bundle_product_id,component_product_id,quantity FROM ' . self::t( 'product_bundle_items' ) );
        $component_map = array();
        foreach ( (array) $rows as $row ) {
            $component_map[ (int) $row->bundle_product_id ][] = array(
                'product_id' => (int) $row->component_product_id,
                'quantity' => $row->quantity,
            );
        }
        if ( empty( $component_map[ (int) $bundle_id ] ) ) {
            return self::fail( 'return_bundle_empty', 'برای این کالای ترکیبی جزء تشکیل‌دهنده ثبت نشده است؛ برگشت با اثر انبار ممکن نیست.' );
        }
        $expanded = self::expand_bundle_quantities( $bundle_id, $quantity_milli, $component_map );
        if ( is_wp_error( $expanded ) ) {
            return $expanded;
        }
        $result = array();
        foreach ( $expanded as $product_id => $component_quantity ) {
            $product = $wpdb->get_row( $wpdb->prepare(
                'SELECT id,name,is_bundle,is_service,track_stock FROM ' . self::t( 'products' ) . ' WHERE id=%d',
                $product_id
            ) );
            if ( ! $product ) {
                return self::fail( 'return_bundle_product_missing', 'یکی از اجزای کالای ترکیبی دیگر در سیستم وجود ندارد.' );
            }
            if ( $product->is_bundle ) {
                return self::fail( 'return_bundle_incomplete', 'ساختار یکی از بسته‌های تو‌در‌تو کامل نیست؛ اجزای آن را بررسی کنید.' );
            }
            if ( ! $product->track_stock ) {
                continue;
            }
            $result[] = array(
                'product_id' => (int) $product->id,
                'product_name' => $product->name,
                'quantity_milli' => (int) $component_quantity,
            );
        }
        if ( empty( $result ) ) {
            return self::fail( 'return_bundle_no_stock_components', 'هیچ جزء دارای کنترل موجودی برای بازگشت به انبار پیدا نشد.' );
        }
        return $result;
    }

    private static function movement_unit_cost( $invoice_item_id, $product_id, $movement_type ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            'SELECT COUNT(*) AS movement_count,
                    CASE WHEN SUM(ABS(quantity))>0 THEN ROUND(SUM(ABS(quantity)*unit_cost)/SUM(ABS(quantity))) ELSE 0 END AS unit_cost
             FROM ' . self::t( 'stock_movements' ) . '
             WHERE source_item_id=%d AND product_id=%d AND movement_type=%s',
            absint( $invoice_item_id ),
            absint( $product_id ),
            sanitize_key( $movement_type )
        ) );
    }

    private static function record_serial_event( $serial_id, $event_type, $invoice_id, $invoice_item_id, $return_id, $return_item_id, $event_date, $before, $after, $notes = '' ) {
        global $wpdb;
        $ok = $wpdb->insert( self::t( 'product_serial_events' ), array(
            'serial_id' => absint( $serial_id ),
            'event_type' => sanitize_key( $event_type ),
            'invoice_id' => absint( $invoice_id ),
            'invoice_item_id' => absint( $invoice_item_id ),
            'return_id' => absint( $return_id ),
            'return_item_id' => absint( $return_item_id ),
            'event_date' => $event_date,
            'status_before' => sanitize_key( $before ),
            'status_after' => sanitize_key( $after ),
            'notes' => sanitize_textarea_field( $notes ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        return (bool) $ok;
    }

    private static function post_return_journal( $return_id, $type, $party_id, $amount, $date, $return_no, $cost_total = 0, $purchase_inventory_amount = 0, $tax_amount = 0 ) {
        global $wpdb;
        if ( 'sale' === $type ) {
            $debit_id = self::account_id( '4100' );
            $credit_id = self::account_id( '1100' );
        } else {
            $debit_id = self::account_id( '2000' );
            $credit_id = self::account_id( '1200' );
        }
        if ( ! $debit_id || ! $credit_id || $amount <= 0 ) {
            return self::fail( 'return_accounts_missing', 'حساب‌های لازم برای ثبت سند برگشت در کدینگ پیدا نشدند.' );
        }
        $entry_no = 'RET-' . str_pad( (string) $return_id, 8, '0', STR_PAD_LEFT );
        $ok = $wpdb->insert( self::t( 'journal_entries' ), array(
            'entry_no' => $entry_no,
            'source_type' => 'return',
            'source_id' => $return_id,
            'entry_date' => $date,
            'description' => 'سند برگشت ' . $return_no,
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return self::fail( 'return_journal_failed', 'ایجاد سند حسابداری برگشت انجام نشد.' );
        }
        $entry_id = (int) $wpdb->insert_id;
        $party_type = ( 'sale' === $type ) ? 'customer' : 'supplier';
        $lines = array();
        if ( 'sale' === $type ) {
            $tax_amount = min( max( 0, (int) $tax_amount ), (int) $amount );
            $net_return_amount = max( 0, (int) $amount - $tax_amount );
            if ( $net_return_amount > 0 ) {
                $lines[] = array( 'account_id' => $debit_id, 'debit' => $net_return_amount, 'credit' => 0, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'ثبت برگشت خالص از فروش' );
            }
            if ( $tax_amount > 0 ) {
                $tax_account_id = self::account_id( '2100' );
                if ( ! $tax_account_id ) {
                    return self::fail( 'return_tax_account_missing', 'حساب مالیات پرداختنی برای اصلاح مالیات برگشتی پیدا نشد.' );
                }
                $lines[] = array( 'account_id' => $tax_account_id, 'debit' => $tax_amount, 'credit' => 0, 'party_type' => '', 'party_id' => 0, 'description' => 'اصلاح مالیات فروش بابت برگشت' );
            }
            $lines[] = array( 'account_id' => $credit_id, 'debit' => 0, 'credit' => $amount, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'کاهش مطالبات مشتری بابت برگشت فروش' );
            if ( $cost_total > 0 ) {
                $inventory_id = self::account_id( '1200' );
                $cogs_id = self::account_id( '5000' );
                if ( ! $inventory_id || ! $cogs_id ) {
                    return self::fail( 'return_cogs_accounts_missing', 'حساب موجودی کالا یا بهای تمام‌شده پیدا نشد.' );
                }
                $lines[] = array( 'account_id' => $inventory_id, 'debit' => $cost_total, 'credit' => 0, 'party_type' => '', 'party_id' => 0, 'description' => 'بازگشت بهای کالای سالم به انبار' );
                $lines[] = array( 'account_id' => $cogs_id, 'debit' => 0, 'credit' => $cost_total, 'party_type' => '', 'party_id' => 0, 'description' => 'اصلاح بهای تمام‌شده کالای برگشتی' );
            }
        } else {
            $inventory_amount = min( $amount, max( 0, (int) $purchase_inventory_amount ) );
            $expense_amount = $amount - $inventory_amount;
            $lines[] = array( 'account_id' => $debit_id, 'debit' => $amount, 'credit' => 0, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => 'کاهش بدهی به تأمین‌کننده بابت برگشت خرید' );
            if ( $inventory_amount > 0 ) {
                $lines[] = array( 'account_id' => $credit_id, 'debit' => 0, 'credit' => $inventory_amount, 'party_type' => '', 'party_id' => 0, 'description' => 'کاهش موجودی ناشی از برگشت خرید' );
            }
            if ( $expense_amount > 0 ) {
                $expense_id = self::account_id( '6000' );
                if ( ! $expense_id ) {
                    return self::fail( 'return_expense_account_missing', 'حساب هزینه خرید یا خدمات در کدینگ پیدا نشد.' );
                }
                $lines[] = array( 'account_id' => $expense_id, 'debit' => 0, 'credit' => $expense_amount, 'party_type' => '', 'party_id' => 0, 'description' => 'اصلاح هزینه اقلام بدون کنترل موجودی' );
            }
        }
        foreach ( $lines as $line ) {
            $line['entry_id'] = $entry_id;
            if ( ! $wpdb->insert( self::t( 'journal_lines' ), $line ) ) {
                return self::fail( 'return_journal_line_failed', 'ثبت ردیف سند حسابداری برگشت انجام نشد.' );
            }
        }
        return $entry_id;
    }

    public static function create_return( $invoice_id, $items, $reason = '', $options = array() ) {
        global $wpdb;
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $invoice = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . self::t( 'invoices' ) . ' WHERE id=%d FOR UPDATE',
            absint( $invoice_id )
        ) );
        if ( ! $invoice || 'issued' !== $invoice->status ) {
            return self::rollback_fail( 'return_invoice_invalid', 'فقط برای فاکتور قطعی می‌توان برگشت ثبت کرد.' );
        }
        $type = ( 'purchase' === $invoice->type ) ? 'purchase' : 'sale';
        $external_reference = sanitize_key( $options['external_reference'] ?? '' );
        $external_marker = '' !== $external_reference ? '[WBSJ-EXT:' . $external_reference . ']' : '';
        if ( $external_marker ) {
            $existing_return_id = absint( $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM ' . self::t( 'sales_returns' ) . ' WHERE invoice_id=%d AND reason LIKE %s ORDER BY id ASC LIMIT 1 FOR UPDATE',
                absint( $invoice->id ),
                '%' . $wpdb->esc_like( $external_marker ) . '%'
            ) ) );
            if ( $existing_return_id ) {
                $committed = WBSJ_ACC_Database::commit_transaction();
                return is_wp_error( $committed ) ? $committed : $existing_return_id;
            }
        }
        $line_amount_overrides = isset( $options['line_amounts'] ) && is_array( $options['line_amounts'] ) ? $options['line_amounts'] : array();
        $tax_amount = ( 'sale' === $type ) ? max( 0, (int) ( $options['tax_amount'] ?? 0 ) ) : 0;
        $adjustment_amount = ( 'sale' === $type ) ? max( 0, (int) ( $options['adjustment_amount'] ?? 0 ) ) : 0;
        $prepared = array();
        $seen_items = array();
        $total = 0;
        $restocked_cost_total = 0;
        $purchase_inventory_return_total = 0;
        $return_date = current_time( 'Y-m-d' );
        $period_table = self::t( 'accounting_periods' );
        $period_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $period_table" );
        if ( $period_count > 0 ) {
            $period_status = $wpdb->get_var( $wpdb->prepare(
                "SELECT status FROM $period_table WHERE %s BETWEEN start_date AND end_date LIMIT 1 FOR UPDATE",
                $return_date
            ) );
            if ( 'open' !== $period_status ) {
                return self::rollback_fail( 'return_accounting_period_locked', 'تاریخ برگشت در دوره مالی باز قرار ندارد یا دوره مربوطه بسته شده است.' );
            }
        }

        foreach ( (array) $items as $item ) {
            $invoice_item_id = absint( $item['invoice_item_id'] ?? 0 );
            $qty_milli = self::milli( $item['quantity'] ?? 0 );
            if ( ! $invoice_item_id || $qty_milli <= 0 ) {
                continue;
            }
            if ( isset( $seen_items[ $invoice_item_id ] ) ) {
                return self::rollback_fail( 'return_duplicate_line', 'یک ردیف فاکتور بیش از یک بار در درخواست برگشت ارسال شده است.' );
            }
            $seen_items[ $invoice_item_id ] = true;

            $original = $wpdb->get_row( $wpdb->prepare(
                'SELECT * FROM ' . self::t( 'invoice_items' ) . ' WHERE id=%d AND invoice_id=%d FOR UPDATE',
                $invoice_item_id,
                $invoice->id
            ) );
            if ( ! $original ) {
                return self::rollback_fail( 'return_item_invalid', 'یکی از ردیف‌های انتخاب‌شده متعلق به فاکتور نیست.' );
            }
            $product = $wpdb->get_row( $wpdb->prepare(
                'SELECT id,name,is_bundle,is_service,track_stock FROM ' . self::t( 'products' ) . ' WHERE id=%d FOR UPDATE',
                $original->product_id
            ) );
            if ( ! $product ) {
                return self::rollback_fail( 'return_product_missing', 'کالای یکی از ردیف‌های فاکتور دیگر در سیستم وجود ندارد.' );
            }

            $already = (int) $wpdb->get_var( $wpdb->prepare(
                'SELECT COALESCE(SUM(ROUND(quantity*1000)),0) FROM ' . self::t( 'sales_return_items' ) . ' WHERE invoice_item_id=%d',
                $invoice_item_id
            ) );
            $original_milli = self::milli( $original->quantity );
            if ( $qty_milli + $already > $original_milli ) {
                return self::rollback_fail( 'return_quantity_exceeded', 'مقدار برگشتی از مقدار باقی‌مانده این ردیف بیشتر است: ' . $original->product_name );
            }
            $amount = intdiv( ( (int) $original->line_total * $qty_milli ) + intdiv( $original_milli, 2 ), max( 1, $original_milli ) );
            if ( array_key_exists( $invoice_item_id, $line_amount_overrides ) ) {
                $override_amount = max( 0, (int) $line_amount_overrides[ $invoice_item_id ] );
                if ( $override_amount > $amount + 1 ) {
                    return self::rollback_fail( 'return_line_amount_exceeded', 'مبلغ برگشت ردیف کالا از مبلغ خالص همان مقدار در فاکتور بیشتر است.' );
                }
                $amount = min( $amount, $override_amount );
            }
            $disposition = sanitize_key( $item['disposition'] ?? 'restock' );
            if ( ! in_array( $disposition, array( 'restock', 'defective', 'no_stock' ), true ) ) {
                $disposition = 'restock';
            }
            if ( 'purchase' === $type && 'no_stock' === $disposition ) {
                return self::rollback_fail( 'purchase_return_stock_required', 'برگشت از خرید باید از موجودی یا هزینه ثبت‌شده کسر شود؛ گزینه بدون اثر انبار برای برگشت خرید مجاز نیست.' );
            }

            $base_original_milli = self::milli( $original->base_quantity > 0 ? $original->base_quantity : $original->quantity );
            $base_qty_milli = intdiv( ( $base_original_milli * $qty_milli ) + intdiv( $original_milli, 2 ), max( 1, $original_milli ) );
            $serial_ids = array_values( array_unique( array_filter( array_map( 'absint', (array) ( $item['serial_ids'] ?? array() ) ) ) ) );
            $expected_serials = array_values( array_unique( array_filter( array_map( 'trim', preg_split( '/[\r\n,;]+/', (string) ( $original->serial_numbers ?? '' ) ) ) ) ) );
            $serial_required = ! empty( $expected_serials );
            if ( $serial_required ) {
                if ( $base_qty_milli % 1000 !== 0 || count( $serial_ids ) !== intdiv( $base_qty_milli, 1000 ) ) {
                    return self::rollback_fail( 'return_serial_quantity_mismatch', 'برای کالای سریال‌دار باید دقیقاً به تعداد واحد پایه برگشتی، شماره سریال انتخاب شود.' );
                }
            } elseif ( ! empty( $serial_ids ) ) {
                return self::rollback_fail( 'return_serial_unexpected', 'برای این ردیف فاکتور سریال ثبت نشده است؛ سریال انتخاب‌شده را بررسی کنید.' );
            }

            $validated_serials = array();
            if ( $serial_required ) {
                $same_product_lines = (int) $wpdb->get_var( $wpdb->prepare(
                    'SELECT COUNT(*) FROM ' . self::t( 'invoice_items' ) . ' WHERE invoice_id=%d AND product_id=%d',
                    $invoice->id,
                    $original->product_id
                ) );
                foreach ( $serial_ids as $serial_id ) {
                    if ( 'sale' === $type ) {
                        $serial = $wpdb->get_row( $wpdb->prepare(
                            "SELECT * FROM " . self::t( 'product_serials' ) . " WHERE id=%d AND product_id=%d AND sold_invoice_id=%d AND status='sold'
                             AND (sold_invoice_item_id=%d OR (sold_invoice_item_id=0 AND %d=1)) FOR UPDATE",
                            $serial_id, $original->product_id, $invoice->id, $invoice_item_id, $same_product_lines
                        ) );
                    } else {
                        $serial = $wpdb->get_row( $wpdb->prepare(
                            "SELECT * FROM " . self::t( 'product_serials' ) . " WHERE id=%d AND product_id=%d AND purchase_invoice_id=%d AND status='in_stock'
                             AND (purchase_invoice_item_id=%d OR (purchase_invoice_item_id=0 AND %d=1)) FOR UPDATE",
                            $serial_id, $original->product_id, $invoice->id, $invoice_item_id, $same_product_lines
                        ) );
                    }
                    if ( ! $serial || ( ! empty( $expected_serials ) && ! in_array( $serial->serial_no, $expected_serials, true ) ) ) {
                        return self::rollback_fail( 'return_serial_invalid', 'یکی از شماره‌سریال‌ها متعلق به این ردیف فاکتور یا در وضعیت قابل برگشت نیست.' );
                    }
                    $validated_serials[] = $serial;
                }
            }

            $stock_components = array();
            $sale_stock_return = ( 'sale' === $type && ! empty( $invoice->deduct_stock ) && 'restock' === $disposition );
            $purchase_stock_return = ( 'purchase' === $type && ! empty( $product->track_stock ) && 'no_stock' !== $disposition );
            if ( $sale_stock_return && ! empty( $product->is_bundle ) ) {
                $expanded = self::expand_return_components( $product->id, $base_qty_milli );
                if ( is_wp_error( $expanded ) ) {
                    return self::rollback_fail( $expanded->get_error_code(), $expanded->get_error_message() );
                }
                foreach ( $expanded as $component ) {
                    $cost_row = self::movement_unit_cost( $invoice_item_id, $component['product_id'], 'sale_out' );
                    if ( ! $cost_row || (int) $cost_row->movement_count < 1 ) {
                        return self::rollback_fail( 'return_bundle_cost_missing', 'بهای تمام‌شده جزء «' . $component['product_name'] . '» در فاکتور مرجع قابل ردیابی نیست؛ برای جلوگیری از ثبت سود و موجودی نادرست، برگشت انباری این بسته انجام نشد.' );
                    }
                    $unit_cost = (int) $cost_row->unit_cost;
                    $component_cost = intdiv( ( $unit_cost * $component['quantity_milli'] ) + 500, 1000 );
                    $component['unit_cost'] = $unit_cost;
                    $component['total_cost'] = $component_cost;
                    $component['movement_type'] = 'sale_return_in';
                    $stock_components[] = $component;
                    $restocked_cost_total += $component_cost;
                }
            } elseif ( $sale_stock_return && ! empty( $product->track_stock ) ) {
                $cost_row = self::movement_unit_cost( $invoice_item_id, $product->id, 'sale_out' );
                $unit_cost = ( $cost_row && (int) $cost_row->movement_count > 0 ) ? (int) $cost_row->unit_cost : (int) $original->unit_cost;
                $component_cost = intdiv( ( $unit_cost * $base_qty_milli ) + 500, 1000 );
                $stock_components[] = array(
                    'product_id' => (int) $product->id,
                    'product_name' => $product->name,
                    'quantity_milli' => $base_qty_milli,
                    'unit_cost' => $unit_cost,
                    'total_cost' => $component_cost,
                    'movement_type' => 'sale_return_in',
                );
                $restocked_cost_total += $component_cost;
            } elseif ( $purchase_stock_return ) {
                $cost_row = self::movement_unit_cost( $invoice_item_id, $product->id, 'purchase_in' );
                $unit_cost = ( $cost_row && (int) $cost_row->movement_count > 0 ) ? (int) $cost_row->unit_cost : (int) $original->unit_cost;
                $stock_components[] = array(
                    'product_id' => (int) $product->id,
                    'product_name' => $product->name,
                    'quantity_milli' => $base_qty_milli,
                    'unit_cost' => $unit_cost,
                    'total_cost' => intdiv( ( $unit_cost * $base_qty_milli ) + 500, 1000 ),
                    'movement_type' => 'purchase_return_out',
                );
                $purchase_inventory_return_total += $amount;
            }

            $prepared[] = array(
                'invoice_item_id' => $invoice_item_id,
                'product_id' => (int) $original->product_id,
                'quantity' => self::quantity( $qty_milli ),
                'quantity_milli' => $qty_milli,
                'base_quantity_milli' => $base_qty_milli,
                'amount' => $amount,
                'disposition' => $disposition,
                'product_name' => $original->product_name,
                'serials' => $validated_serials,
                'stock_components' => $stock_components,
            );
            $total += $amount;
        }

        $gross_return_total = $total + $tax_amount + $adjustment_amount;
        if ( ( empty( $prepared ) && 0 === $adjustment_amount && 0 === $tax_amount ) || $gross_return_total <= 0 ) {
            return self::rollback_fail( 'return_empty', 'حداقل یک ردیف معتبر یا تعدیل مالی مثبت برای ثبت برگشت لازم است.' );
        }
        if ( 'sale' === $type && $tax_amount > 0 ) {
            $previous_tax = (int) $wpdb->get_var( $wpdb->prepare(
                'SELECT COALESCE(SUM(tax_amount),0) FROM ' . self::t( 'sales_returns' ) . " WHERE invoice_id=%d AND return_type='sale' AND status='posted'",
                absint( $invoice->id )
            ) );
            if ( $tax_amount + $previous_tax > (int) $invoice->tax ) {
                return self::rollback_fail( 'return_tax_exceeded', 'مالیات برگشتی از مالیات ثبت‌شده در فاکتور بیشتر است.' );
            }
        }
        if ( 'sale' === $type && $adjustment_amount > 0 ) {
            $previous_adjustment = (int) $wpdb->get_var( $wpdb->prepare(
                'SELECT COALESCE(SUM(adjustment_amount),0) FROM ' . self::t( 'sales_returns' ) . " WHERE invoice_id=%d AND return_type='sale' AND status='posted'",
                absint( $invoice->id )
            ) );
            if ( $adjustment_amount + $previous_adjustment > (int) $invoice->shipping ) {
                return self::rollback_fail( 'return_adjustment_exceeded', 'مبلغ برگشت هزینه‌های جانبی از هزینه‌های ثبت‌شده در فاکتور بیشتر است.' );
            }
        }

        $return_reason = sanitize_textarea_field( $reason );
        if ( $external_marker ) {
            $return_reason = trim( $return_reason . "\n" . $external_marker );
        }
        $refundable_amount = ( 'sale' === $type ) ? self::calculate_refundable_amount( $gross_return_total, $invoice->due ) : 0;
        $return_no = ( 'sale' === $type ? 'SR' : 'PR' ) . '-' . gmdate( 'ymd' ) . '-' . wp_generate_password( 6, false, false );
        $ok = $wpdb->insert( self::t( 'sales_returns' ), array(
            'return_no' => $return_no,
            'invoice_id' => $invoice->id,
            'return_type' => $type,
            'party_id' => $invoice->party_id,
            'warehouse_id' => $invoice->warehouse_id,
            'return_date' => $return_date,
            'amount' => $gross_return_total,
            'tax_amount' => $tax_amount,
            'adjustment_amount' => $adjustment_amount,
            'refundable_amount' => $refundable_amount,
            'refunded_amount' => 0,
            'reason' => $return_reason,
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return self::rollback_fail( 'return_insert_failed', 'ثبت سند برگشت انجام نشد.' );
        }
        $return_id = (int) $wpdb->insert_id;

        foreach ( $prepared as $line ) {
            $item_ok = $wpdb->insert( self::t( 'sales_return_items' ), array(
                'return_id' => $return_id,
                'invoice_item_id' => $line['invoice_item_id'],
                'product_id' => $line['product_id'],
                'quantity' => $line['quantity'],
                'amount' => $line['amount'],
                'disposition' => $line['disposition'],
                'notes' => '',
            ) );
            if ( ! $item_ok ) {
                return self::rollback_fail( 'return_line_failed', 'ثبت اقلام برگشت انجام نشد.' );
            }
            $return_item_id = (int) $wpdb->insert_id;

            foreach ( $line['stock_components'] as $component ) {
                $stock_table = self::t( 'stock' );
                $stock = $wpdb->get_row( $wpdb->prepare(
                    "SELECT * FROM $stock_table WHERE warehouse_id=%d AND product_id=%d FOR UPDATE",
                    $invoice->warehouse_id,
                    $component['product_id']
                ) );
                $old_milli = $stock ? self::milli( $stock->quantity ) : 0;
                $incoming_milli = (int) $component['quantity_milli'];
                $delta = ( 'sale_return_in' === $component['movement_type'] ) ? $incoming_milli : -$incoming_milli;
                if ( $old_milli + $delta < 0 ) {
                    return self::rollback_fail( 'return_stock_insufficient', 'موجودی کافی برای برگشت از خرید کالای «' . $component['product_name'] . '» وجود ندارد.' );
                }
                if ( $stock ) {
                    $new_average = (int) $stock->average_cost;
                    if ( $delta > 0 ) {
                        $new_qty_milli = $old_milli + $incoming_milli;
                        $old_value = max( 0, $old_milli ) * (int) $stock->average_cost;
                        $incoming_value = $incoming_milli * (int) $component['unit_cost'];
                        $new_average = $new_qty_milli > 0 ? intdiv( $old_value + $incoming_value + intdiv( $new_qty_milli, 2 ), $new_qty_milli ) : (int) $component['unit_cost'];
                    }
                    $updated = $wpdb->update( $stock_table, array(
                        'quantity' => self::quantity( $old_milli + $delta ),
                        'average_cost' => $new_average,
                        'updated_at' => self::now(),
                    ), array( 'id' => $stock->id ) );
                } else {
                    $updated = $wpdb->insert( $stock_table, array(
                        'warehouse_id' => $invoice->warehouse_id,
                        'product_id' => $component['product_id'],
                        'quantity' => self::quantity( $delta ),
                        'average_cost' => (int) $component['unit_cost'],
                        'updated_at' => self::now(),
                    ) );
                }
                if ( false === $updated ) {
                    return self::rollback_fail( 'return_stock_update_failed', 'اصلاح موجودی انبار انجام نشد.' );
                }
                $movement = $wpdb->insert( self::t( 'stock_movements' ), array(
                    'warehouse_id' => $invoice->warehouse_id,
                    'product_id' => $component['product_id'],
                    'source_item_id' => $line['invoice_item_id'],
                    'movement_type' => $component['movement_type'],
                    'quantity' => self::quantity( $delta ),
                    'unit_cost' => (int) $component['unit_cost'],
                    'reference_type' => 'return',
                    'reference_id' => $return_id,
                    'note' => 'برگشت ' . $return_no . ' / ' . $component['product_name'],
                    'created_by' => get_current_user_id(),
                    'created_at' => self::now(),
                ) );
                if ( ! $movement ) {
                    return self::rollback_fail( 'return_movement_failed', 'ثبت گردش انبار برگشت انجام نشد.' );
                }
                if ( ! $wpdb->insert( self::t( 'return_stock_components' ), array(
                    'return_item_id' => $return_item_id,
                    'invoice_item_id' => $line['invoice_item_id'],
                    'product_id' => $component['product_id'],
                    'quantity' => self::quantity( $incoming_milli ),
                    'unit_cost' => (int) $component['unit_cost'],
                    'total_cost' => (int) $component['total_cost'],
                    'movement_type' => $component['movement_type'],
                    'created_at' => self::now(),
                ) ) ) {
                    return self::rollback_fail( 'return_component_insert_failed', 'ثبت جزئیات اجزای برگشتی انجام نشد.' );
                }
            }

            foreach ( $line['serials'] as $serial ) {
                $before = $serial->status;
                if ( 'purchase' === $type ) {
                    $after = 'returned';
                    $serial_warehouse = 0;
                    $event_type = 'purchase_returned';
                } else {
                    $after = ( 'restock' === $line['disposition'] ) ? 'in_stock' : ( ( 'defective' === $line['disposition'] ) ? 'defective' : 'returned' );
                    $serial_warehouse = ( 'in_stock' === $after ) ? (int) $invoice->warehouse_id : 0;
                    $event_type = ( 'in_stock' === $after ) ? 'sale_return_restocked' : ( ( 'defective' === $after ) ? 'sale_return_defective' : 'sale_return_no_stock' );
                }
                $serial_updated = $wpdb->update( self::t( 'product_serials' ), array(
                    'status' => $after,
                    'warehouse_id' => $serial_warehouse,
                    'updated_at' => self::now(),
                ), array( 'id' => $serial->id, 'status' => $before ) );
                if ( false === $serial_updated || 0 === $serial_updated ) {
                    return self::rollback_fail( 'return_serial_update_failed', 'تغییر وضعیت یکی از شماره‌سریال‌ها انجام نشد.' );
                }
                if ( ! self::record_serial_event(
                    $serial->id,
                    $event_type,
                    $invoice->id,
                    $line['invoice_item_id'],
                    $return_id,
                    $return_item_id,
                    $return_date,
                    $before,
                    $after,
                    'ثبت خودکار از سند برگشت ' . $return_no
                ) ) {
                    return self::rollback_fail( 'return_serial_event_failed', 'ثبت تاریخچه شماره سریال انجام نشد.' );
                }
            }
        }

        $journal_id = self::post_return_journal(
            $return_id,
            $type,
            (int) $invoice->party_id,
            $gross_return_total,
            $return_date,
            $return_no,
            $restocked_cost_total,
            $purchase_inventory_return_total,
            $tax_amount
        );
        if ( is_wp_error( $journal_id ) ) {
            return self::rollback_fail( $journal_id->get_error_code(), $journal_id->get_error_message() );
        }
        $wpdb->update( self::t( 'sales_returns' ), array( 'journal_entry_id' => $journal_id ), array( 'id' => $return_id ) );
        $new_due = max( 0, (int) $invoice->due - $gross_return_total );
        if ( false === $wpdb->update( self::t( 'invoices' ), array( 'due' => $new_due, 'updated_at' => self::now() ), array( 'id' => $invoice->id ) ) ) {
            return self::rollback_fail( 'return_invoice_balance_failed', 'به‌روزرسانی مانده فاکتور انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'invoice_return_posted', 'return', $return_id, $return_no . ' / ' . $gross_return_total );
        return $return_id;
    }

    public static function refund_return( $return_id, $data ) {
        global $wpdb;
        $return_id = absint( $return_id );
        $amount = (int) ( $data['amount'] ?? 0 );
        $treasury_id = absint( $data['treasury_account_id'] ?? 0 );
        $method = sanitize_key( $data['method'] ?? 'cash' );
        $date = sanitize_text_field( $data['payment_date'] ?? current_time( 'Y-m-d' ) );
        if ( $amount < 1 ) {
            return self::fail( 'return_refund_fields', 'مبلغ استرداد باید بیشتر از صفر باشد.' );
        }
        if ( ! in_array( $method, array( 'cash', 'card', 'bank' ), true ) ) {
            return self::fail( 'return_refund_method', 'روش استرداد معتبر نیست.' );
        }
        $date = self::normalize_date( $date );
        if ( ! $date ) {
            return self::fail( 'return_refund_date', 'تاریخ استرداد معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }

        $transaction = WBSJ_ACC_Database::begin_transaction();

        if ( is_wp_error( $transaction ) ) {

            return $transaction;

        }
        $return = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . self::t( 'sales_returns' ) . ' WHERE id=%d FOR UPDATE',
            $return_id
        ) );
        if ( ! $return || 'sale' !== $return->return_type || 'posted' !== $return->status ) {
            return self::rollback_fail( 'return_refund_invalid', 'فقط سند برگشت از فروش قطعی قابل استرداد است.' );
        }
        $tracking_code = sanitize_text_field( $data['tracking_code'] ?? '' );
        if ( '' !== $tracking_code ) {
            $existing_refund_id = absint( $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM ' . self::t( 'return_refunds' ) . ' WHERE return_id=%d AND tracking_code=%s ORDER BY id ASC LIMIT 1 FOR UPDATE',
                $return_id,
                $tracking_code
            ) ) );
            if ( $existing_refund_id ) {
                $committed = WBSJ_ACC_Database::commit_transaction();
                return is_wp_error( $committed ) ? $committed : $existing_refund_id;
            }
        }
        $remaining = max( 0, (int) $return->refundable_amount - (int) $return->refunded_amount );
        if ( $amount > $remaining ) {
            return self::rollback_fail( 'return_refund_exceeded', 'مبلغ استرداد از مانده قابل استرداد این سند بیشتر است.' );
        }
        $treasury = null;
        $cash_chart_account_id = self::account_id( '1000' );
        if ( $treasury_id ) {
            $treasury = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM " . self::t( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active' FOR UPDATE",
                $treasury_id
            ) );
            if ( ! $treasury ) {
                return self::rollback_fail( 'return_refund_treasury_invalid', 'حساب صندوق یا بانک انتخاب‌شده معتبر یا فعال نیست.' );
            }
            $cash_chart_account_id = (int) $treasury->chart_account_id;
            $available_treasury = WBSJ_ACC_Finance::treasury_balance( $treasury_id );
        } else {
            $cash_account_locked = $cash_chart_account_id ? $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM ' . self::t( 'accounts' ) . ' WHERE id=%d FOR UPDATE',
                $cash_chart_account_id
            ) ) : 0;
            if ( ! $cash_account_locked ) {
                return self::rollback_fail( 'return_refund_accounts_missing', 'حساب صندوق عمومی با کد ۱۰۰۰ در کدینگ پیدا نشد.' );
            }
            $period_table = self::t( 'accounting_periods' );
            $last_closed_end = $wpdb->get_var( $wpdb->prepare(
                'SELECT MAX(end_date) FROM ' . $period_table . ' WHERE year_end_status=%s AND end_date < %s',
                'completed',
                current_time( 'Y-m-d' )
            ) );
            $carry_start = $last_closed_end ? gmdate( 'Y-m-d', strtotime( $last_closed_end . ' +1 day' ) ) : '';
            $cash_balance_sql = 'SELECT COALESCE(SUM(jl.debit),0)-COALESCE(SUM(jl.credit),0) FROM ' . self::t( 'journal_lines' ) . ' jl INNER JOIN ' . self::t( 'journal_entries' ) . ' je ON je.id=jl.entry_id WHERE jl.account_id=%d AND je.status=%s';
            $cash_balance_params = array( $cash_chart_account_id, 'posted' );
            if ( $carry_start ) {
                $cash_balance_sql .= ' AND je.entry_date >= %s';
                $cash_balance_params[] = $carry_start;
            }
            $available_treasury = (int) $wpdb->get_var( $wpdb->prepare( $cash_balance_sql, $cash_balance_params ) );
        }
        if ( ! $cash_chart_account_id || ! self::account_id( '1100' ) ) {
            return self::rollback_fail( 'return_refund_accounts_missing', 'حساب خزانه یا حساب دریافتنی مشتری در کدینگ موجود نیست.' );
        }
        if ( $available_treasury < $amount ) {
            return self::rollback_fail( 'return_refund_insufficient_funds', 'موجودی ثبت‌شده صندوق یا بانک برای این استرداد کافی نیست.' );
        }
        $period_table = self::t( 'accounting_periods' );
        $period_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $period_table" );
        if ( $period_count > 0 ) {
            $period_status = $wpdb->get_var( $wpdb->prepare(
                "SELECT status FROM $period_table WHERE %s BETWEEN start_date AND end_date LIMIT 1 FOR UPDATE",
                $date
            ) );
            if ( 'open' !== $period_status ) {
                return self::rollback_fail( 'return_refund_period_locked', 'تاریخ استرداد در دوره مالی باز قرار ندارد یا دوره مربوطه بسته شده است.' );
            }
        }

        $ok = $wpdb->insert( self::t( 'return_refunds' ), array(
            'return_id' => $return_id,
            'treasury_account_id' => $treasury_id,
            'amount' => $amount,
            'method' => $method,
            'payment_date' => $date,
            'tracking_code' => $tracking_code,
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return self::rollback_fail( 'return_refund_insert_failed', 'ثبت اطلاعات استرداد وجه انجام نشد.' );
        }
        $refund_id = (int) $wpdb->insert_id;
        $entry_no = 'RFD-' . str_pad( (string) $refund_id, 8, '0', STR_PAD_LEFT );
        if ( ! $wpdb->insert( self::t( 'journal_entries' ), array(
            'entry_no' => $entry_no,
            'source_type' => 'return_refund',
            'source_id' => $refund_id,
            'entry_date' => $date,
            'description' => 'استرداد وجه سند برگشت ' . $return->id,
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) ) ) {
            return self::rollback_fail( 'return_refund_journal_failed', 'ایجاد سند حسابداری استرداد وجه انجام نشد.' );
        }
        $entry_id = (int) $wpdb->insert_id;
        $lines = array(
            array(
                'entry_id' => $entry_id,
                'account_id' => self::account_id( '1100' ),
                'debit' => $amount,
                'credit' => 0,
                'party_type' => 'customer',
                'party_id' => (int) $return->party_id,
                'description' => 'تسویه اعتبار مشتری بابت برگشت کالا',
            ),
            array(
                'entry_id' => $entry_id,
                'account_id' => (int) $cash_chart_account_id,
                'debit' => 0,
                'credit' => $amount,
                'party_type' => '',
                'party_id' => 0,
                'description' => 'پرداخت وجه استرداد به مشتری',
            ),
        );
        foreach ( $lines as $line ) {
            if ( ! $wpdb->insert( self::t( 'journal_lines' ), $line ) ) {
                return self::rollback_fail( 'return_refund_journal_line_failed', 'ثبت ردیف سند حسابداری استرداد وجه انجام نشد.' );
            }
        }
        $treasury_transaction_id = 0;
        if ( $treasury_id ) {
            $treasury_recorded = $wpdb->insert( self::t( 'treasury_transactions' ), array(
                'treasury_account_id' => $treasury_id,
                'direction' => 'withdraw',
                'amount' => $amount,
                'transaction_date' => $date,
                'journal_entry_id' => $entry_id,
                'related_account_id' => self::account_id( '1100' ),
                'reference' => $tracking_code ?: $entry_no,
                'description' => 'استرداد وجه سند برگشت ' . $return->id,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $treasury_recorded ) {
                return self::rollback_fail( 'return_refund_treasury_log_failed', 'ثبت گردش صندوق/بانک برای استرداد انجام نشد.' );
            }
            $treasury_transaction_id = (int) $wpdb->insert_id;
        }
        if ( false === $wpdb->update( self::t( 'return_refunds' ), array(
            'journal_entry_id' => $entry_id,
            'treasury_transaction_id' => $treasury_transaction_id,
        ), array( 'id' => $refund_id ) ) ) {
            return self::rollback_fail( 'return_refund_link_failed', 'اتصال سند حسابداری و گردش خزانه به استرداد وجه انجام نشد.' );
        }
        if ( false === $wpdb->update( self::t( 'sales_returns' ), array( 'refunded_amount' => (int) $return->refunded_amount + $amount ), array( 'id' => $return_id ) ) ) {
            return self::rollback_fail( 'return_refund_balance_failed', 'به‌روزرسانی مانده قابل استرداد انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'sales_return_refunded', 'return', $return_id, $amount . ' / ' . $entry_no );
        return $refund_id;
    }

    public static function create_project( $data ) {
        global $wpdb;
        $title = sanitize_text_field( $data['title'] ?? '' );
        if ( '' === $title ) {
            return self::fail( 'project_title_required', 'عنوان پروژه الزامی است.' );
        }
        $customer_id = absint( $data['customer_id'] ?? 0 );
        if ( $customer_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'customers' ) . " WHERE id=%d AND status='active'", $customer_id ) ) ) {
            return self::fail( 'project_customer_invalid', 'مشتری انتخاب‌شده معتبر نیست.' );
        }
        $start_input = sanitize_text_field( $data['start_date'] ?? '' );
        $due_input = sanitize_text_field( $data['due_date'] ?? '' );
        $start = '' === $start_input ? '' : self::normalize_date( $start_input );
        $due = '' === $due_input ? '' : self::normalize_date( $due_input );
        if ( ( '' !== $start_input && ! $start ) || ( '' !== $due_input && ! $due ) || ( $start && $due && $start > $due ) ) {
            return self::fail( 'project_date_invalid', 'تاریخ شروع یا تحویل پروژه معتبر نیست یا تاریخ تحویل قبل از شروع است.' );
        }
        $number = 'PRJ-' . gmdate( 'ymd' ) . '-' . wp_generate_password( 5, false, false );
        $status = sanitize_key( $data['status'] ?? 'planned' );
        if ( ! in_array( $status, array( 'planned', 'in_progress', 'completed', 'on_hold', 'cancelled' ), true ) ) {
            $status = 'planned';
        }
        $ok = $wpdb->insert( self::t( 'projects' ), array(
            'project_no' => $number,
            'title' => $title,
            'customer_id' => $customer_id,
            'address' => sanitize_textarea_field( $data['address'] ?? '' ),
            'manager' => sanitize_text_field( $data['manager'] ?? '' ),
            'start_date' => $start ?: null,
            'due_date' => $due ?: null,
            'status' => $status,
            'budget' => absint( $data['budget'] ?? 0 ),
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
            'updated_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return self::fail( 'project_insert_failed', 'ثبت پروژه انجام نشد.' );
        }
        $id = (int) $wpdb->insert_id;
        WBSJ_ACC_Services::log( 'project_created', 'project', $id, $number );
        return $id;
    }

    private static function post_project_journal( $entry_id, $project, $type, $amount, $date, $title ) {
        global $wpdb;
        if ( $amount <= 0 ) {
            return true;
        }
        if ( 'income' === $type ) {
            $debit_code = '1100';
            $credit_code = '4000';
            $party_type = 'customer';
            $party_id = (int) $project->customer_id;
        } elseif ( 'material' === $type ) {
            $debit_code = '6000';
            $credit_code = '1200';
            $party_type = '';
            $party_id = 0;
        } else {
            $debit_code = '6000';
            $credit_code = '2000';
            $party_type = '';
            $party_id = 0;
        }
        $debit_id = self::account_id( $debit_code );
        $credit_id = self::account_id( $credit_code );
        if ( ! $debit_id || ! $credit_id ) {
            return self::fail( 'project_accounts_missing', 'حساب‌های لازم برای ثبت رویداد پروژه در کدینگ موجود نیستند.' );
        }
        $entry_no = 'PJE-' . str_pad( (string) $entry_id, 8, '0', STR_PAD_LEFT );
        if ( ! $wpdb->insert( self::t( 'journal_entries' ), array(
            'entry_no' => $entry_no,
            'source_type' => 'project_entry',
            'source_id' => $entry_id,
            'entry_date' => $date,
            'description' => sanitize_text_field( $title ),
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) ) ) {
            return self::fail( 'project_journal_insert', 'ایجاد سند حسابداری پروژه انجام نشد.' );
        }
        $journal_id = (int) $wpdb->insert_id;
        $lines = array(
            array( 'entry_id' => $journal_id, 'account_id' => $debit_id, 'debit' => $amount, 'credit' => 0, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => $title ),
            array( 'entry_id' => $journal_id, 'account_id' => $credit_id, 'debit' => 0, 'credit' => $amount, 'party_type' => $party_type, 'party_id' => $party_id, 'description' => $title ),
        );
        foreach ( $lines as $line ) {
            if ( ! $wpdb->insert( self::t( 'journal_lines' ), $line ) ) {
                return self::fail( 'project_journal_line', 'ثبت ردیف سند حسابداری پروژه انجام نشد.' );
            }
        }
        return true;
    }

    public static function add_project_entry( $data ) {
        global $wpdb;
        $project_id = absint( $data['project_id'] ?? 0 );
        $type = sanitize_key( $data['entry_type'] ?? 'expense' );
        if ( ! in_array( $type, array( 'expense', 'labor', 'income', 'material' ), true ) ) {
            return self::fail( 'project_entry_type_invalid', 'نوع رویداد پروژه معتبر نیست.' );
        }
        $title = sanitize_text_field( $data['title'] ?? '' );
        if ( '' === $title ) {
            return self::fail( 'project_entry_title_required', 'شرح رویداد الزامی است.' );
        }
        $amount = absint( $data['amount'] ?? 0 );
        $product_id = absint( $data['product_id'] ?? 0 );
        $warehouse_id = absint( $data['warehouse_id'] ?? 0 );
        $quantity_milli = self::milli( $data['quantity'] ?? 0 );
        $entry_date_input = sanitize_text_field( $data['entry_date'] ?? current_time( 'Y-m-d' ) );
        $entry_date = self::normalize_date( $entry_date_input );
        if ( ! $entry_date ) {
            return self::fail( 'project_entry_date_invalid', 'تاریخ رویداد پروژه معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $project = $wpdb->get_row( $wpdb->prepare(
            'SELECT * FROM ' . self::t( 'projects' ) . " WHERE id=%d AND status NOT IN ('completed','cancelled') FOR UPDATE",
            $project_id
        ) );
        if ( ! $project ) {
            return self::rollback_fail( 'project_not_active', 'پروژه فعال برای ثبت هزینه یا درآمد پیدا نشد.' );
        }
        if ( 'material' === $type ) {
            if ( ! $product_id || ! $warehouse_id || $quantity_milli <= 0 ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'project_material_fields', 'برای مصرف کالا، کالا، انبار و مقدار معتبر لازم است.' );
            }
            $stock_table = self::t( 'stock' );
            $stock = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $stock_table WHERE warehouse_id=%d AND product_id=%d FOR UPDATE", $warehouse_id, $product_id ) );
            $available_milli = WBSJ_ACC_Inventory::available_milli( $warehouse_id, $product_id, 0 );
            if ( ! $stock || self::milli( $stock->quantity ) < $quantity_milli || $available_milli < $quantity_milli ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'project_material_stock', 'موجودی آزاد انبار برای مصرف پروژه کافی نیست یا بخشی از آن رزرو شده است.' );
            }
            $amount = intdiv( ( $quantity_milli * (int) $stock->average_cost ) + 500, 1000 );
            $new_quantity = self::quantity( self::milli( $stock->quantity ) - $quantity_milli );
            if ( false === $wpdb->update( $stock_table, array( 'quantity' => $new_quantity, 'updated_at' => self::now() ), array( 'id' => $stock->id ) ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'project_material_update', 'کسر موجودی مصرف پروژه انجام نشد.' );
            }
            $movement_ok = $wpdb->insert( self::t( 'stock_movements' ), array(
                'warehouse_id' => $warehouse_id,
                'product_id' => $product_id,
                'movement_type' => 'project_material_out',
                'quantity' => '-' . self::quantity( $quantity_milli ),
                'unit_cost' => (int) $stock->average_cost,
                'reference_type' => 'project',
                'reference_id' => $project_id,
                'note' => 'مصرف کالا در پروژه ' . $project->project_no,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $movement_ok ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'project_material_movement', 'ثبت گردش مصرف کالا انجام نشد.' );
            }
        } elseif ( $amount <= 0 ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'project_amount_required', 'مبلغ رویداد باید بیشتر از صفر باشد.' );
        }
        $ok = $wpdb->insert( self::t( 'project_entries' ), array(
            'project_id' => $project_id,
            'entry_type' => $type,
            'entry_date' => $entry_date,
            'title' => $title,
            'amount' => $amount,
            'product_id' => $product_id,
            'warehouse_id' => $warehouse_id,
            'quantity' => self::quantity( $quantity_milli ),
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'project_entry_insert', 'ثبت رویداد پروژه انجام نشد.' );
        }
        $entry_id = (int) $wpdb->insert_id;
        $journal_result = self::post_project_journal( $entry_id, $project, $type, $amount, $entry_date, $title );
        if ( is_wp_error( $journal_result ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return $journal_result;
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'project_entry_created', 'project_entry', $entry_id, $title );
        return $entry_id;
    }

    private static function normalize_statement_amount( $value ) {
        $value = is_scalar( $value ) ? (string) $value : '';
        $value = strtr( $value, array(
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
        ) );
        $value = preg_replace( '/[^\d]/u', '', $value );
        return '' === $value ? 0 : (int) $value;
    }

    private static function date_difference_days( $left, $right ) {
        try {
            $left_date = new DateTimeImmutable( (string) $left . ' 00:00:00' );
            $right_date = new DateTimeImmutable( (string) $right . ' 00:00:00' );
            return (int) $left_date->diff( $right_date )->days;
        } catch ( Exception $exception ) {
            return PHP_INT_MAX;
        }
    }

    private static function normalize_statement_direction( $value ) {
        $value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
        $value = strtr( $value, array( 'ي'=>'ی', 'ك'=>'ک' ) );
        if ( in_array( $value, array( 'deposit', 'credit', 'cr', 'واریز', 'بستانکار', 'دریافت', 'دریافتی' ), true ) ) {
            return 'deposit';
        }
        if ( in_array( $value, array( 'withdraw', 'debit', 'dr', 'برداشت', 'بدهکار', 'پرداخت', 'پرداختی' ), true ) ) {
            return 'withdraw';
        }
        return '';
    }

    private static function normalize_statement_text( $value, $max_length ) {
        $value = sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );
        $max_length = max( 1, absint( $max_length ) );
        if ( function_exists( 'mb_substr' ) ) {
            return mb_substr( $value, 0, $max_length, 'UTF-8' );
        }
        if ( preg_match_all( '/./us', $value, $characters ) ) {
            return implode( '', array_slice( $characters[0], 0, $max_length ) );
        }
        return substr( $value, 0, $max_length );
    }

    private static function normalize_statement_reference( $value ) {
        $value = strtr( is_scalar( $value ) ? (string) $value : '', array(
            '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
            '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
            'ي'=>'ی','ك'=>'ک',
        ) );
        $value = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $value ), 'UTF-8' ) : strtolower( trim( $value ) );
        return preg_replace( '/\s+/u', '', $value );
    }

    private static function statement_fingerprint( $treasury_id, $date, $direction, $amount, $reference, $description ) {
        $identity = self::normalize_statement_reference( $reference );
        if ( '' === $identity ) {
            $identity = self::normalize_statement_reference( $description );
        }
        return hash( 'sha256', implode( '|', array( absint( $treasury_id ), $date, $direction, absint( $amount ), $identity ) ) );
    }

    private static function statement_row_already_imported( $treasury_id, $date, $direction, $amount, $reference, $description, $fingerprint, $exclude_line_id = 0 ) {
        global $wpdb;
        $table = self::t( 'bank_statement_lines' );
        $exclude_line_id = absint( $exclude_line_id );
        $fingerprint_sql = "SELECT id FROM $table WHERE treasury_account_id=%d AND fingerprint=%s";
        $fingerprint_params = array( absint( $treasury_id ), $fingerprint );
        if ( $exclude_line_id ) {
            $fingerprint_sql .= ' AND id<>%d';
            $fingerprint_params[] = $exclude_line_id;
        }
        $fingerprint_sql .= ' LIMIT 1';
        $exists = $wpdb->get_var( $wpdb->prepare( $fingerprint_sql, $fingerprint_params ) );
        if ( $exists ) {
            return true;
        }
        // Older versions included the raw reference and description in the fingerprint.
        // Compare a small same-date/same-amount candidate set after digit normalization
        // so Persian/Arabic and Latin reference numbers remain idempotent across upgrades.
        $possible_sql = "SELECT id,reference,description FROM $table WHERE treasury_account_id=%d AND statement_date=%s AND direction=%s AND amount=%d";
        $possible_params = array( absint( $treasury_id ), $date, $direction, absint( $amount ) );
        if ( $exclude_line_id ) {
            $possible_sql .= ' AND id<>%d';
            $possible_params[] = $exclude_line_id;
        }
        $possible_sql .= ' ORDER BY id DESC LIMIT 100';
        $possible_rows = $wpdb->get_results( $wpdb->prepare( $possible_sql, $possible_params ) );
        $normalized_reference = self::normalize_statement_reference( $reference );
        $normalized_description = self::normalize_statement_reference( $description );
        foreach ( (array) $possible_rows as $possible_row ) {
            $existing_reference = self::normalize_statement_reference( $possible_row->reference ?? '' );
            if ( '' !== $normalized_reference && '' !== $existing_reference && $normalized_reference === $existing_reference ) {
                return true;
            }
            if ( '' === $normalized_reference && '' === $existing_reference && '' !== $normalized_description && $normalized_description === self::normalize_statement_reference( $possible_row->description ?? '' ) ) {
                return true;
            }
        }
        return false;
    }

    private static function normalize_statement_balance( $value ) {
        $value = trim( is_scalar( $value ) ? (string) $value : '' );
        $negative = (bool) preg_match( '/^\s*-/', $value );
        $amount = self::normalize_statement_amount( $value );
        return $negative ? -$amount : $amount;
    }

    public static function preview_bank_statement_import( $treasury_id, $rows ) {
        global $wpdb;
        $treasury_id = absint( $treasury_id );
        $treasury = $wpdb->get_row( $wpdb->prepare(
            'SELECT id FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id=%d AND account_type='bank' AND status='active'",
            $treasury_id
        ) );
        if ( ! $treasury ) {
            return self::fail( 'statement_bank_invalid', 'حساب بانکی فعال انتخاب کنید.' );
        }
        $valid_rows = array();
        $errors = array();
        $duplicates = 0;
        $seen = array();
        $deposits = 0;
        $withdrawals = 0;
        $dates = array();
        foreach ( (array) $rows as $index => $row ) {
            $row = is_array( $row ) ? $row : array();
            $source_value = $row['source_row'] ?? ( $index + 2 );
            $source_row = is_scalar( $source_value ) ? max( 1, absint( $source_value ) ) : ( $index + 2 );
            $date = self::normalize_date( self::normalize_statement_text( $row['date'] ?? '', 20 ) );
            $direction = self::normalize_statement_direction( $row['direction'] ?? '' );
            $amount = self::normalize_statement_amount( $row['amount'] ?? 0 );
            $reference = self::normalize_statement_text( $row['reference'] ?? '', 120 );
            $description = self::normalize_statement_text( $row['description'] ?? '', 255 );
            if ( ! $date || ! $direction || $amount <= 0 ) {
                $errors[] = array( 'row' => $source_row, 'message' => 'تاریخ، نوع گردش یا مبلغ معتبر نیست.' );
                continue;
            }
            $fingerprint = self::statement_fingerprint( $treasury_id, $date, $direction, $amount, $reference, $description );
            if ( isset( $seen[ $fingerprint ] ) ) {
                $duplicates++;
                continue;
            }
            $seen[ $fingerprint ] = true;
            // Statement balance validation must include valid lines that were already
            // imported in an earlier batch, while the new batch still skips those rows.
            $dates[] = $date;
            if ( 'deposit' === $direction ) {
                $deposits += $amount;
            } else {
                $withdrawals += $amount;
            }
            if ( self::statement_row_already_imported( $treasury_id, $date, $direction, $amount, $reference, $description, $fingerprint ) ) {
                $duplicates++;
                continue;
            }
            $valid_rows[] = array(
                'date' => $date,
                'direction' => $direction,
                'amount' => $amount,
                'reference' => $reference,
                'description' => $description,
                'source_row' => $source_row,
            );
        }
        sort( $dates, SORT_STRING );
        return array(
            'valid_rows' => $valid_rows,
            'errors' => $errors,
            'duplicates' => $duplicates,
            'valid_count' => count( $valid_rows ),
            'error_count' => count( $errors ),
            'deposit_total' => $deposits,
            'withdrawal_total' => $withdrawals,
            'start_date' => empty( $dates ) ? '' : reset( $dates ),
            'end_date' => empty( $dates ) ? '' : end( $dates ),
        );
    }

    public static function import_bank_statement( $treasury_id, $rows, $metadata = array() ) {
        global $wpdb;
        $treasury_id = absint( $treasury_id );
        $treasury = $wpdb->get_row( $wpdb->prepare(
            'SELECT id FROM ' . self::t( 'cash_bank_accounts' ) . " WHERE id=%d AND account_type='bank' AND status='active'",
            $treasury_id
        ) );
        if ( ! $treasury ) {
            return self::fail( 'statement_bank_invalid', 'حساب بانکی فعال انتخاب کنید.' );
        }
        $metadata = is_array( $metadata ) ? $metadata : array();
        $preview_errors = isset( $metadata['preview_errors'] ) && is_array( $metadata['preview_errors'] ) ? $metadata['preview_errors'] : array();
        $preview_duplicates = is_scalar( $metadata['preview_duplicates'] ?? 0 ) ? absint( $metadata['preview_duplicates'] ?? 0 ) : 0;
        $inserted = 0;
        $duplicates = $preview_duplicates;
        $errors = array();
        $table = self::t( 'bank_statement_lines' );
        $batch_table = self::t( 'import_batches' );
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $metadata_total_rows = is_scalar( $metadata['total_rows'] ?? 0 ) ? absint( $metadata['total_rows'] ?? 0 ) : 0;
        $total_rows = max( count( (array) $rows ) + count( $preview_errors ) + $preview_duplicates, $metadata_total_rows );
        $batch_data = array(
            'file_name' => self::normalize_statement_text( sanitize_file_name( is_scalar( $metadata['file_name'] ?? '' ) ? (string) ( $metadata['file_name'] ?? 'bank-statement.csv' ) : 'bank-statement.csv' ), 255 ),
            'import_type' => 'bank_statement',
            'treasury_account_id' => $treasury_id,
            'file_sha256' => is_scalar( $metadata['file_sha256'] ?? '' ) && preg_match( '/^[a-f0-9]{64}$/i', (string) ( $metadata['file_sha256'] ?? '' ) ) ? strtolower( (string) $metadata['file_sha256'] ) : '',
            'statement_start_date' => '' !== self::normalize_statement_text( $metadata['start_date'] ?? '', 20 ) ? self::normalize_date( self::normalize_statement_text( $metadata['start_date'], 20 ) ) : null,
            'statement_end_date' => '' !== self::normalize_statement_text( $metadata['end_date'] ?? '', 20 ) ? self::normalize_date( self::normalize_statement_text( $metadata['end_date'], 20 ) ) : null,
            'opening_balance' => self::normalize_statement_balance( $metadata['opening_balance'] ?? 0 ),
            'closing_balance' => self::normalize_statement_balance( $metadata['closing_balance'] ?? 0 ),
            'deposits_total' => 0,
            'withdrawals_total' => 0,
            'balance_difference' => 0,
            'batch_status' => 'not_provided',
            'duplicate_policy' => 'skip',
            'stock_mode' => 'set',
            'total_rows' => $total_rows,
            'created_rows' => 0,
            'updated_rows' => 0,
            'skipped_rows' => $duplicates,
            'error_rows' => count( $preview_errors ),
            'details' => wp_json_encode( array( 'preview_errors' => array_slice( $preview_errors, 0, 100 ) ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        );
        if ( false === $wpdb->insert( $batch_table, $batch_data ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_batch_create_failed', 'ثبت سابقه دسته درون‌ریزی صورت‌حساب انجام نشد.' );
        }
        $batch_id = (int) $wpdb->insert_id;
        $deposits = 0;
        $withdrawals = 0;
        $dates = array();
        foreach ( (array) $rows as $index => $row ) {
            $row = is_array( $row ) ? $row : array();
            $date = self::normalize_date( self::normalize_statement_text( $row['date'] ?? '', 20 ) );
            $direction = self::normalize_statement_direction( $row['direction'] ?? '' );
            $amount = self::normalize_statement_amount( $row['amount'] ?? 0 );
            $reference = self::normalize_statement_text( $row['reference'] ?? '', 120 );
            $description = self::normalize_statement_text( $row['description'] ?? '', 255 );
            $source_value = $row['source_row'] ?? ( $index + 2 );
            $source_row = is_scalar( $source_value ) ? max( 1, absint( $source_value ) ) : ( $index + 2 );
            if ( ! $date || ! $direction || $amount <= 0 ) {
                $errors[] = array( 'row' => $source_row, 'message' => 'تاریخ، نوع گردش یا مبلغ معتبر نیست.' );
                continue;
            }
            $fingerprint = self::statement_fingerprint( $treasury_id, $date, $direction, $amount, $reference, $description );
            if ( self::statement_row_already_imported( $treasury_id, $date, $direction, $amount, $reference, $description, $fingerprint ) ) {
                $duplicates++;
                continue;
            }
            $ok = $wpdb->insert( $table, array(
                'treasury_account_id' => $treasury_id,
                'batch_id' => $batch_id,
                'source_row' => $source_row,
                'statement_date' => $date,
                'direction' => $direction,
                'amount' => $amount,
                'reference' => $reference,
                'description' => $description,
                'fingerprint' => $fingerprint,
                'status' => 'unmatched',
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( $ok ) {
                $inserted++;
                $dates[] = $date;
                if ( 'deposit' === $direction ) {
                    $deposits += $amount;
                } else {
                    $withdrawals += $amount;
                }
            } else {
                $duplicate_after_race = $wpdb->get_var( $wpdb->prepare(
                    "SELECT id FROM $table WHERE treasury_account_id=%d AND fingerprint=%s LIMIT 1",
                    $treasury_id,
                    $fingerprint
                ) );
                if ( $duplicate_after_race ) {
                    $duplicates++;
                } else {
                    $errors[] = array( 'row' => $source_row, 'message' => 'ذخیره ردیف انجام نشد.' );
                }
            }
        }
        sort( $dates, SORT_STRING );
        $start_meta = self::normalize_statement_text( $metadata['start_date'] ?? '', 20 );
        $end_meta = self::normalize_statement_text( $metadata['end_date'] ?? '', 20 );
        $start_date = '' !== $start_meta ? self::normalize_date( $start_meta ) : ( empty( $dates ) ? '' : reset( $dates ) );
        $end_date = '' !== $end_meta ? self::normalize_date( $end_meta ) : ( empty( $dates ) ? '' : end( $dates ) );
        $statement_deposits = array_key_exists( 'statement_deposit_total', $metadata ) && is_scalar( $metadata['statement_deposit_total'] ) ? absint( $metadata['statement_deposit_total'] ) : $deposits;
        $statement_withdrawals = array_key_exists( 'statement_withdrawal_total', $metadata ) && is_scalar( $metadata['statement_withdrawal_total'] ) ? absint( $metadata['statement_withdrawal_total'] ) : $withdrawals;
        $opening_provided = '' !== self::normalize_statement_text( $metadata['opening_balance'] ?? '', 50 );
        $closing_provided = '' !== self::normalize_statement_text( $metadata['closing_balance'] ?? '', 50 );
        $opening_balance = self::normalize_statement_balance( $metadata['opening_balance'] ?? 0 );
        $closing_balance = self::normalize_statement_balance( $metadata['closing_balance'] ?? 0 );
        $balance_difference = ( $opening_provided && $closing_provided ) ? ( $opening_balance + $statement_deposits - $statement_withdrawals - $closing_balance ) : 0;
        $batch_status = ( ! $opening_provided || ! $closing_provided ) ? 'not_provided' : ( 0 === $balance_difference ? 'balanced' : 'variance' );
        $all_errors = array_merge( $preview_errors, $errors );
        $details = wp_json_encode( array(
            'errors' => array_slice( $all_errors, 0, 100 ),
            'opening_balance_provided' => $opening_provided,
            'closing_balance_provided' => $closing_provided,
            'balance_formula' => 'opening + deposits - withdrawals - closing',
        ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE );
        $updated = $wpdb->update( $batch_table, array(
            'statement_start_date' => $start_date ? $start_date : null,
            'statement_end_date' => $end_date ? $end_date : null,
            'opening_balance' => $opening_balance,
            'closing_balance' => $closing_balance,
            'deposits_total' => $statement_deposits,
            'withdrawals_total' => $statement_withdrawals,
            'balance_difference' => $balance_difference,
            'batch_status' => $batch_status,
            'created_rows' => $inserted,
            'skipped_rows' => $duplicates,
            'error_rows' => count( $all_errors ),
            'details' => $details,
        ), array( 'id' => $batch_id ) );
        if ( false === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_batch_update_failed', 'به‌روزرسانی خلاصه دسته صورت‌حساب انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'bank_statement_imported', 'import_batch', $batch_id, 'bank=' . $treasury_id . ' / inserted=' . $inserted . ' / duplicate=' . $duplicates . ' / errors=' . count( $all_errors ) . ' / balance=' . $batch_status . ' / difference=' . $balance_difference );
        return array(
            'batch_id' => $batch_id,
            'inserted' => $inserted,
            'duplicates' => $duplicates,
            'errors' => $all_errors,
            'deposit_total' => $statement_deposits,
            'withdrawal_total' => $statement_withdrawals,
            'balance_difference' => $balance_difference,
            'batch_status' => $batch_status,
            'start_date' => $start_date,
            'end_date' => $end_date,
        );
    }

    public static function correct_statement_line( $line_id, $data ) {
        global $wpdb;
        $line_id = absint( $line_id );
        $data = is_array( $data ) ? $data : array();
        $date = self::normalize_date( self::normalize_statement_text( $data['date'] ?? '', 20 ) );
        $direction = self::normalize_statement_direction( $data['direction'] ?? '' );
        $amount = self::normalize_statement_amount( $data['amount'] ?? 0 );
        $reference = self::normalize_statement_text( $data['reference'] ?? '', 120 );
        $description = self::normalize_statement_text( $data['description'] ?? '', 255 );
        if ( ! $line_id || ! $date || ! $direction || $amount < 1 ) {
            return self::fail( 'statement_correction_invalid', 'تاریخ، جهت گردش و مبلغ اصلاح‌شده باید معتبر و مبلغ مثبت باشد.' );
        }
        $started = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $started ) ) {
            return $started;
        }
        $table = self::t( 'bank_statement_lines' );
        $line = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id=%d FOR UPDATE", $line_id ) );
        if ( ! $line ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_correction_missing', 'ردیف صورت‌حساب برای اصلاح پیدا نشد.' );
        }
        if ( 'unmatched' !== $line->status ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_correction_requires_unmatch', 'برای اصلاح ردیف ابتدا تطبیق فعلی را لغو کنید.' );
        }
        $fingerprint = self::statement_fingerprint( $line->treasury_account_id, $date, $direction, $amount, $reference, $description );
        if ( self::statement_row_already_imported( $line->treasury_account_id, $date, $direction, $amount, $reference, $description, $fingerprint, $line_id ) ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_correction_duplicate', 'اصلاح جدید با ردیف دیگری از همین حساب بانکی تکراری است.' );
        }
        $before = array(
            'date' => $line->statement_date,
            'direction' => $line->direction,
            'amount' => (int) $line->amount,
            'reference' => $line->reference,
            'description' => $line->description,
        );
        $after = array(
            'date' => $date,
            'direction' => $direction,
            'amount' => $amount,
            'reference' => $reference,
            'description' => $description,
        );
        if ( $before === $after ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_correction_unchanged', 'اطلاعات جدید با مقادیر فعلی تفاوتی ندارد.' );
        }
        $updated = $wpdb->update( $table, array(
            'statement_date' => $date,
            'direction' => $direction,
            'amount' => $amount,
            'reference' => $reference,
            'description' => $description,
            'fingerprint' => $fingerprint,
        ), array( 'id' => $line_id, 'status' => 'unmatched' ) );
        if ( false === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_correction_failed', 'ذخیره اصلاحات ردیف صورت‌حساب انجام نشد.' );
        }
        if ( absint( $line->batch_id ) ) {
            $batch_updated = $wpdb->update( self::t( 'import_batches' ), array( 'batch_status' => 'corrected' ), array( 'id' => absint( $line->batch_id ) ) );
            if ( false === $batch_updated ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_correction_batch_failed', 'ثبت وضعیت اصلاح‌شده برای دسته صورت‌حساب انجام نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log(
            'bank_statement_corrected',
            'bank_statement_line',
            $line_id,
            wp_json_encode( array( 'before' => $before, 'after' => $after, 'batch_id' => absint( $line->batch_id ) ), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE )
        );
        return true;
    }

    public static function statement_match_candidates( $line_id, $limit = 5 ) {
        global $wpdb;
        $line = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM " . self::t( 'bank_statement_lines' ) . " WHERE id=%d AND status='unmatched'",
            absint( $line_id )
        ) );
        if ( ! $line ) {
            return array();
        }
        $direction_values = ( 'deposit' === $line->direction ) ? array( 'deposit', 'transfer_in' ) : array( 'withdraw', 'transfer_out' );
        $placeholders = implode( ',', array_fill( 0, count( $direction_values ), '%s' ) );
        $sql = "SELECT * FROM " . self::t( 'treasury_transactions' ) . "
                WHERE treasury_account_id=%d AND amount=%d AND direction IN ($placeholders)
                  AND transaction_date BETWEEN DATE_SUB(%s, INTERVAL 7 DAY) AND DATE_ADD(%s, INTERVAL 7 DAY)
                ORDER BY transaction_date DESC,id DESC LIMIT 50";
        $params = array_merge(
            array( (int) $line->treasury_account_id, (int) $line->amount ),
            $direction_values,
            array( $line->statement_date, $line->statement_date )
        );
        $transactions = $wpdb->get_results( $wpdb->prepare( $sql, $params ) );
        $candidates = array();
        foreach ( (array) $transactions as $transaction ) {
            $already_matched = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM " . self::t( 'bank_statement_lines' ) . " WHERE matched_transaction_id=%d AND status='matched'",
                $transaction->id
            ) );
            if ( $already_matched ) {
                continue;
            }
            $days = self::date_difference_days( $transaction->transaction_date, $line->statement_date );
            $reference_match = ( '' !== self::normalize_statement_reference( $line->reference ) && self::normalize_statement_reference( $line->reference ) === self::normalize_statement_reference( $transaction->reference ) );
            $description_similarity = 0;
            if ( '' !== trim( (string) $line->description ) && '' !== trim( (string) $transaction->description ) ) {
                similar_text( ( function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $line->description ), 'UTF-8' ) : strtolower( trim( $line->description ) ) ), ( function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $transaction->description ), 'UTF-8' ) : strtolower( trim( $transaction->description ) ) ), $description_similarity );
            }
            $score = self::calculate_statement_match_score( $days, $reference_match, $description_similarity );
            $candidates[] = array(
                'id' => (int) $transaction->id,
                'date' => $transaction->transaction_date,
                'direction' => $transaction->direction,
                'amount' => (int) $transaction->amount,
                'reference' => $transaction->reference,
                'description' => $transaction->description,
                'days_difference' => $days,
                'reference_match' => $reference_match,
                'score' => min( 100, $score ),
            );
        }
        usort( $candidates, static function ( $a, $b ) {
            if ( $a['score'] === $b['score'] ) {
                return $a['days_difference'] <=> $b['days_difference'];
            }
            return $b['score'] <=> $a['score'];
        } );
        return array_slice( $candidates, 0, max( 1, min( 10, absint( $limit ) ) ) );
    }

    public static function match_statement_line( $line_id, $transaction_id = 0 ) {
        global $wpdb;
        $line_table = self::t( 'bank_statement_lines' );
        $transaction_table = self::t( 'treasury_transactions' );
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $line = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $line_table WHERE id=%d AND status='unmatched' FOR UPDATE",
            absint( $line_id )
        ) );
        if ( ! $line ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_line_not_available', 'ردیف صورت‌حساب موجود یا قبلاً تطبیق شده است.' );
        }

        $manual = absint( $transaction_id ) > 0;
        if ( $manual ) {
            $transaction = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM $transaction_table WHERE id=%d AND treasury_account_id=%d FOR UPDATE",
                absint( $transaction_id ),
                (int) $line->treasury_account_id
            ) );
            if ( ! $transaction ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_manual_transaction_missing', 'تراکنش انتخاب‌شده متعلق به این حساب بانکی نیست.' );
            }
            $valid_directions = ( 'deposit' === $line->direction ) ? array( 'deposit', 'transfer_in' ) : array( 'withdraw', 'transfer_out' );
            $days = self::date_difference_days( $transaction->transaction_date, $line->statement_date );
            if ( (int) $transaction->amount !== (int) $line->amount || ! in_array( $transaction->direction, $valid_directions, true ) || $days > 7 ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_manual_transaction_mismatch', 'مبلغ، جهت گردش یا اختلاف تاریخ تراکنش انتخاب‌شده با صورت‌حساب سازگار نیست.' );
            }
            $reference_match = ( '' !== self::normalize_statement_reference( $line->reference ) && self::normalize_statement_reference( $line->reference ) === self::normalize_statement_reference( $transaction->reference ) );
            $score = self::calculate_statement_match_score( $days, $reference_match, 0 );
        } else {
            $candidates = self::statement_match_candidates( $line_id, 5 );
            if ( empty( $candidates ) ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_match_not_found', 'تراکنش مشابه پیدا نشد؛ تطبیق دستی یا ثبت تراکنش لازم است.' );
            }
            if ( count( $candidates ) > 1 && ( $candidates[0]['score'] - $candidates[1]['score'] ) < 8 ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_match_ambiguous', 'امتیاز دو یا چند تراکنش پیشنهادی به هم نزدیک است؛ از فهرست پیشنهادها تطبیق دستی انجام دهید.' );
            }
            if ( $candidates[0]['score'] < 90 ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_match_low_confidence', 'اطمینان تطبیق خودکار به حد ۹۰ درصد نرسیده است؛ پیشنهادها را بررسی و دستی تأیید کنید.' );
            }
            $transaction = $wpdb->get_row( $wpdb->prepare(
                "SELECT * FROM $transaction_table WHERE id=%d AND treasury_account_id=%d FOR UPDATE",
                $candidates[0]['id'],
                (int) $line->treasury_account_id
            ) );
            if ( ! $transaction ) {
                WBSJ_ACC_Database::rollback_transaction();
                return self::fail( 'statement_candidate_disappeared', 'تراکنش پیشنهادی هم‌زمان تغییر کرده یا حذف شده است؛ پیشنهادها را دوباره بررسی کنید.' );
            }
            $score = (int) $candidates[0]['score'];
        }
        $already_matched = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM $line_table WHERE matched_transaction_id=%d AND status='matched'",
            $transaction->id
        ) );
        if ( $already_matched ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_transaction_already_matched', 'این تراکنش قبلاً با ردیف دیگری تطبیق داده شده است.' );
        }
        $updated = $wpdb->update( $line_table, array(
            'matched_transaction_id' => (int) $transaction->id,
            'match_method' => $manual ? 'manual' : 'automatic',
            'match_confidence' => $score,
            'matched_at' => self::now(),
            'status' => 'matched',
        ), array( 'id' => (int) $line->id, 'status' => 'unmatched' ) );
        if ( false === $updated || 0 === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_match_update', 'ثبت تطبیق انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'bank_statement_matched', 'bank_statement_line', $line->id, 'old_status=unmatched / new_status=matched / transaction=' . $transaction->id . ' / method=' . ( $manual ? 'manual' : 'automatic' ) . ' / confidence=' . $score );
        return (int) $transaction->id;
    }

    public static function unmatch_statement_line( $line_id, $note = '' ) {
        global $wpdb;
        $line_table = self::t( 'bank_statement_lines' );
        $started = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $started ) ) {
            return $started;
        }
        $line = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM $line_table WHERE id=%d AND status='matched' FOR UPDATE",
            absint( $line_id )
        ) );
        if ( ! $line ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_match_not_found', 'ردیف تطبیق‌شده پیدا نشد یا قبلاً از تطبیق خارج شده است.' );
        }
        $old_transaction_id = absint( $line->matched_transaction_id );
        $updated = $wpdb->update( $line_table, array(
            'matched_transaction_id' => 0,
            'match_method' => '',
            'match_confidence' => 0,
            'matched_at' => null,
            'status' => 'unmatched',
        ), array( 'id' => absint( $line_id ), 'status' => 'matched' ) );
        if ( false === $updated || 0 === $updated ) {
            WBSJ_ACC_Database::rollback_transaction();
            return self::fail( 'statement_unmatch_failed', 'خارج‌کردن ردیف از تطبیق انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log(
            'bank_statement_unmatched',
            'bank_statement_line',
            absint( $line_id ),
            'old_status=matched / new_status=unmatched / previous_transaction=' . $old_transaction_id . ' / note=' . sanitize_textarea_field( $note )
        );
        return $old_transaction_id;
    }

    public static function auto_match_statement_lines( $treasury_id = 0, $batch_id = 0, $limit = 500, $from_date = '', $to_date = '' ) {
        global $wpdb;
        $where = array( "status='unmatched'" );
        $params = array();
        if ( absint( $treasury_id ) ) {
            $where[] = 'treasury_account_id=%d';
            $params[] = absint( $treasury_id );
        }
        if ( absint( $batch_id ) ) {
            $where[] = 'batch_id=%d';
            $params[] = absint( $batch_id );
        }
        $from_raw = trim( (string) $from_date );
        $to_raw = trim( (string) $to_date );
        $from_date = '' !== $from_raw ? self::normalize_date( $from_raw ) : '';
        $to_date = '' !== $to_raw ? self::normalize_date( $to_raw ) : '';
        if ( '' !== $from_raw && ! $from_date ) {
            return self::fail( 'statement_auto_match_from_date_invalid', 'تاریخ شروع برای تطبیق خودکار معتبر نیست.' );
        }
        if ( '' !== $to_raw && ! $to_date ) {
            return self::fail( 'statement_auto_match_to_date_invalid', 'تاریخ پایان برای تطبیق خودکار معتبر نیست.' );
        }
        if ( $from_date && $to_date && $from_date > $to_date ) {
            return self::fail( 'statement_auto_match_date_order', 'تاریخ شروع تطبیق خودکار نباید بعد از تاریخ پایان باشد.' );
        }
        if ( $from_date ) { $where[] = 'statement_date >= %s'; $params[] = $from_date; }
        if ( $to_date ) { $where[] = 'statement_date <= %s'; $params[] = $to_date; }
        $limit = max( 1, min( 250, absint( $limit ) ) );
        $sql = 'SELECT id FROM ' . self::t( 'bank_statement_lines' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY statement_date ASC,id ASC LIMIT ' . $limit;
        $ids = $params ? $wpdb->get_col( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_col( $sql );
        $summary = array(
            'checked' => count( (array) $ids ),
            'matched' => 0,
            'ambiguous' => 0,
            'low_confidence' => 0,
            'not_found' => 0,
            'failed' => 0,
        );
        foreach ( (array) $ids as $line_id ) {
            $result = self::match_statement_line( absint( $line_id ), 0 );
            if ( ! is_wp_error( $result ) ) {
                $summary['matched']++;
                continue;
            }
            switch ( $result->get_error_code() ) {
                case 'statement_match_ambiguous':
                    $summary['ambiguous']++;
                    break;
                case 'statement_match_low_confidence':
                    $summary['low_confidence']++;
                    break;
                case 'statement_match_not_found':
                    $summary['not_found']++;
                    break;
                default:
                    $summary['failed']++;
                    break;
            }
        }
        WBSJ_ACC_Services::log(
            'bank_statement_auto_match_run',
            absint( $batch_id ) ? 'import_batch' : 'treasury_account',
            absint( $batch_id ) ? absint( $batch_id ) : absint( $treasury_id ),
            'checked=' . $summary['checked'] . ' / matched=' . $summary['matched'] . ' / ambiguous=' . $summary['ambiguous'] . ' / low_confidence=' . $summary['low_confidence'] . ' / not_found=' . $summary['not_found'] . ' / failed=' . $summary['failed']
        );
        return $summary;
    }

    public static function statement_reconciliation_summary( $treasury_id = 0, $batch_id = 0 ) {
        global $wpdb;
        $where = array( '1=1' );
        $params = array();
        if ( absint( $treasury_id ) ) {
            $where[] = 'treasury_account_id=%d';
            $params[] = absint( $treasury_id );
        }
        if ( absint( $batch_id ) ) {
            $where[] = 'batch_id=%d';
            $params[] = absint( $batch_id );
        }
        $sql = 'SELECT COUNT(*) AS total_count,
                       SUM(CASE WHEN status=\'matched\' THEN 1 ELSE 0 END) AS matched_count,
                       SUM(CASE WHEN status=\'unmatched\' THEN 1 ELSE 0 END) AS unmatched_count,
                       SUM(CASE WHEN status=\'matched\' THEN amount ELSE 0 END) AS matched_amount,
                       SUM(CASE WHEN status=\'unmatched\' THEN amount ELSE 0 END) AS unmatched_amount
                FROM ' . self::t( 'bank_statement_lines' ) . ' WHERE ' . implode( ' AND ', $where );
        $row = $params ? $wpdb->get_row( $wpdb->prepare( $sql, $params ), ARRAY_A ) : $wpdb->get_row( $sql, ARRAY_A );
        $row = is_array( $row ) ? $row : array();
        return array(
            'total_count' => absint( $row['total_count'] ?? 0 ),
            'matched_count' => absint( $row['matched_count'] ?? 0 ),
            'unmatched_count' => absint( $row['unmatched_count'] ?? 0 ),
            'matched_amount' => (int) ( $row['matched_amount'] ?? 0 ),
            'unmatched_amount' => (int) ( $row['unmatched_amount'] ?? 0 ),
        );
    }

    public static function settle_project( $data ) {
        global $wpdb;
        $project_id = absint( $data['project_id'] ?? 0 );
        $direction = sanitize_key( $data['direction'] ?? '' );
        $amount = (int) ( $data['amount'] ?? 0 );
        $treasury_id = absint( $data['treasury_account_id'] ?? 0 );
        $date_input = sanitize_text_field( $data['payment_date'] ?? current_time( 'Y-m-d' ) );
        $date = self::normalize_date( $date_input );
        $method = sanitize_key( $data['method'] ?? 'bank' );
        if ( ! in_array( $direction, array( 'in', 'out' ), true ) || $amount < 1 || ! $treasury_id || ! $date || ! in_array( $method, array( 'cash', 'card', 'bank' ), true ) ) {
            return self::fail( 'project_settlement_fields', 'نوع تسویه، مبلغ، تاریخ شمسی/میلادی، روش پرداخت و حساب خزانه را بررسی کنید.' );
        }

        $transaction = WBSJ_ACC_Database::begin_transaction();

        if ( is_wp_error( $transaction ) ) {

            return $transaction;

        }
        $project = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM " . self::t( 'projects' ) . " WHERE id=%d AND status<>'cancelled' FOR UPDATE",
            $project_id
        ) );
        if ( ! $project ) {
            return self::rollback_fail( 'project_settlement_project', 'پروژه پیدا نشد یا لغو شده است.' );
        }
        $treasury = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM " . self::t( 'cash_bank_accounts' ) . " WHERE id=%d AND status='active' FOR UPDATE",
            $treasury_id
        ) );
        if ( ! $treasury ) {
            return self::rollback_fail( 'project_settlement_treasury', 'حساب صندوق یا بانک انتخاب‌شده فعال نیست.' );
        }
        if ( ! $treasury->chart_account_id || ! $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM " . self::t( 'accounts' ) . " WHERE id=%d AND status='active'",
            $treasury->chart_account_id
        ) ) ) {
            return self::rollback_fail( 'project_settlement_chart_account', 'حساب معین متصل به صندوق یا بانک فعال نیست.' );
        }
        $period_table = self::t( 'accounting_periods' );
        $period_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM $period_table" );
        if ( $period_count > 0 ) {
            $period_status = $wpdb->get_var( $wpdb->prepare(
                "SELECT status FROM $period_table WHERE %s BETWEEN start_date AND end_date LIMIT 1 FOR UPDATE",
                $date
            ) );
            if ( 'open' !== $period_status ) {
                return self::rollback_fail( 'project_settlement_period', 'تاریخ تسویه در دوره مالی باز قرار ندارد یا دوره مربوطه بسته شده است.' );
            }
        }

        $entries_table = self::t( 'project_entries' );
        $settlements_table = self::t( 'project_settlements' );
        if ( 'in' === $direction ) {
            if ( (int) $project->customer_id < 1 || ! $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM ' . self::t( 'customers' ) . ' WHERE id=%d',
                $project->customer_id
            ) ) ) {
                return self::rollback_fail( 'project_settlement_customer', 'برای ثبت دریافت پروژه، ابتدا مشتری معتبر را در پرونده پروژه مشخص کنید.' );
            }
            $accrued = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0) FROM $entries_table WHERE project_id=%d AND entry_type='income'",
                $project_id
            ) );
            $settled = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0) FROM $settlements_table WHERE project_id=%d AND direction='in'",
                $project_id
            ) );
            $remaining = self::project_settlement_remaining( $accrued, $settled );
            if ( $amount > $remaining ) {
                return self::rollback_fail( 'project_settlement_income_exceeded', 'مبلغ دریافت از درآمد ثبت‌شده و تسویه‌نشده پروژه بیشتر است.' );
            }
            $debit_account = (int) $treasury->chart_account_id;
            $credit_account = self::account_id( '1100' );
            $party_type = 'customer';
            $party_id = (int) $project->customer_id;
            $treasury_direction = 'deposit';
            $related_account = $credit_account;
        } else {
            $accrued = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0) FROM $entries_table WHERE project_id=%d AND entry_type IN ('expense','labor','material')",
                $project_id
            ) );
            $settled = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(amount),0) FROM $settlements_table WHERE project_id=%d AND direction='out'",
                $project_id
            ) );
            $remaining = self::project_settlement_remaining( $accrued, $settled );
            if ( $amount > $remaining ) {
                return self::rollback_fail( 'project_settlement_cost_exceeded', 'مبلغ پرداخت از هزینه ثبت‌شده و پرداخت‌نشده پروژه بیشتر است.' );
            }
            if ( WBSJ_ACC_Finance::treasury_balance( $treasury_id ) < $amount ) {
                return self::rollback_fail( 'project_settlement_funds', 'موجودی صندوق یا بانک برای پرداخت پروژه کافی نیست.' );
            }
            $debit_account = self::account_id( '2000' );
            $credit_account = (int) $treasury->chart_account_id;
            $party_type = '';
            $party_id = 0;
            $treasury_direction = 'withdraw';
            $related_account = $debit_account;
        }
        if ( ! $debit_account || ! $credit_account ) {
            return self::rollback_fail( 'project_settlement_accounts', 'حساب‌های لازم برای ثبت تسویه پروژه در کدینگ موجود نیستند.' );
        }
        if ( ! $wpdb->insert( $settlements_table, array(
            'project_id' => $project_id,
            'direction' => $direction,
            'treasury_account_id' => $treasury_id,
            'amount' => $amount,
            'payment_date' => $date,
            'method' => $method,
            'reference' => sanitize_text_field( $data['reference'] ?? '' ),
            'description' => sanitize_text_field( $data['description'] ?? ( 'in' === $direction ? 'دریافت وجه پروژه' : 'پرداخت هزینه پروژه' ) ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) ) ) {
            return self::rollback_fail( 'project_settlement_insert', 'ثبت اطلاعات تسویه پروژه انجام نشد.' );
        }
        $settlement_id = (int) $wpdb->insert_id;
        $journal_no = 'PJS-' . str_pad( (string) $settlement_id, 8, '0', STR_PAD_LEFT );
        if ( ! $wpdb->insert( self::t( 'journal_entries' ), array(
            'entry_no' => $journal_no,
            'source_type' => 'project_settlement',
            'source_id' => $settlement_id,
            'entry_date' => $date,
            'description' => sanitize_text_field( $data['description'] ?? ( 'in' === $direction ? 'دریافت وجه پروژه ' . $project->project_no : 'پرداخت هزینه پروژه ' . $project->project_no ) ),
            'status' => 'posted',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) ) ) {
            return self::rollback_fail( 'project_settlement_journal', 'ایجاد سند حسابداری تسویه پروژه انجام نشد.' );
        }
        $journal_id = (int) $wpdb->insert_id;
        $journal_lines = array(
            array(
                'entry_id' => $journal_id,
                'account_id' => $debit_account,
                'debit' => $amount,
                'credit' => 0,
                'party_type' => ( 'in' === $direction ) ? $party_type : '',
                'party_id' => ( 'in' === $direction ) ? $party_id : 0,
                'description' => ( 'in' === $direction ) ? 'دریافت از مشتری پروژه' : 'تسویه بدهی هزینه‌های پروژه',
            ),
            array(
                'entry_id' => $journal_id,
                'account_id' => $credit_account,
                'debit' => 0,
                'credit' => $amount,
                'party_type' => ( 'in' === $direction ) ? $party_type : '',
                'party_id' => ( 'in' === $direction ) ? $party_id : 0,
                'description' => ( 'in' === $direction ) ? 'کاهش مطالبات پروژه' : 'پرداخت از خزانه پروژه',
            ),
        );
        foreach ( $journal_lines as $journal_line ) {
            if ( ! $wpdb->insert( self::t( 'journal_lines' ), $journal_line ) ) {
                return self::rollback_fail( 'project_settlement_journal_line', 'ثبت ردیف سند تسویه پروژه انجام نشد.' );
            }
        }
        if ( ! $wpdb->insert( self::t( 'treasury_transactions' ), array(
            'treasury_account_id' => $treasury_id,
            'direction' => $treasury_direction,
            'amount' => $amount,
            'transaction_date' => $date,
            'journal_entry_id' => $journal_id,
            'related_account_id' => $related_account,
            'reference' => sanitize_text_field( $data['reference'] ?? '' ),
            'description' => sanitize_text_field( $data['description'] ?? ( 'in' === $direction ? 'دریافت وجه پروژه ' . $project->project_no : 'پرداخت هزینه پروژه ' . $project->project_no ) ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) ) ) {
            return self::rollback_fail( 'project_settlement_treasury', 'ثبت گردش صندوق/بانک تسویه پروژه انجام نشد.' );
        }
        $treasury_transaction_id = (int) $wpdb->insert_id;
        if ( false === $wpdb->update( $settlements_table, array(
            'journal_entry_id' => $journal_id,
            'treasury_transaction_id' => $treasury_transaction_id,
        ), array( 'id' => $settlement_id ) ) ) {
            return self::rollback_fail( 'project_settlement_link', 'اتصال سند حسابداری و گردش خزانه به تسویه پروژه انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'project_settlement_posted', 'project_settlement', $settlement_id, $journal_no . ' / ' . $amount );
        return $settlement_id;
    }

    public static function contact_summary( $kind, $party_id ) {
        global $wpdb;
        $is_supplier = ( 'supplier' === $kind );
        $type = $is_supplier ? 'purchase' : 'sale';
        $party_id = absint( $party_id );
        $invoices = self::t( 'invoices' );
        $payments = self::t( 'payments' );
        $returns = self::t( 'sales_returns' );
        $refunds = self::t( 'return_refunds' );
        $invoice_total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE " . ( $is_supplier ? "type IN ('purchase','service')" : "type='sale'" ) . " AND party_id=%d AND status='issued'",
            $party_id
        ) );
        $return_total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0) FROM $returns WHERE return_type=%s AND party_id=%d AND status='posted'",
            $type,
            $party_id
        ) );
        $invoice_total = max( 0, $invoice_total - $return_total );
        $due_total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(due),0) FROM $invoices WHERE " . ( $is_supplier ? "type IN ('purchase','service')" : "type='sale'" ) . " AND party_id=%d AND status='issued'",
            $party_id
        ) );
        $payment_direction = ( 'supplier' === $kind ) ? 'out' : 'in';
        $paid_total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(amount),0) FROM $payments WHERE party_id=%d AND direction=%s",
            $party_id,
            $payment_direction
        ) );
        $refund_total = 0;
        if ( 'customer' === $kind ) {
            $refund_total = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COALESCE(SUM(rr.amount),0) FROM $refunds rr
                 INNER JOIN $returns sr ON sr.id=rr.return_id
                 WHERE sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted'",
                $party_id
            ) );
            $paid_total = max( 0, $paid_total - $refund_total );
        }
        return array(
            'invoice_total' => $invoice_total,
            'due_total' => $due_total,
            'paid_total' => $paid_total,
            'return_total' => $return_total,
            'refund_total' => $refund_total,
        );
    }
}
