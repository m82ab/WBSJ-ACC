<?php

defined( 'ABSPATH' ) || exit;

/**
 * Reporting and analytics for WBSJ ACC.
 *
 * Operational reports are based on issued invoices, posted returns,
 * stock movements and posted journal entries. Amounts are stored in Toman.
 */
final class WBSJ_ACC_Reports {
    private static function t( $name ) {
        return WBSJ_ACC_Database::table( $name );
    }

    private static function db() {
        global $wpdb;
        return $wpdb;
    }

    private static function normalize_digits( $value ) {
        return strtr( (string) $value, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ) );
    }

    private static function leap_gregorian( $year ) {
        return ( 0 === $year % 4 && 0 !== $year % 100 ) || 0 === $year % 400;
    }

    public static function jalali_to_gregorian( $jy, $jm, $jd ) {
        $jy = (int) $jy;
        $jm = (int) $jm;
        $jd = (int) $jd;
        if ( $jy < 1200 || $jy > 1600 || $jm < 1 || $jm > 12 || $jd < 1 || $jd > 31 ) {
            return false;
        }
        $jy += 1595;
        $days = -355668 + ( 365 * $jy ) + (int) floor( $jy / 33 ) * 8 + (int) floor( ( ( $jy % 33 ) + 3 ) / 4 ) + $jd;
        if ( $jm < 7 ) {
            $days += ( $jm - 1 ) * 31;
        } else {
            $days += ( ( $jm - 7 ) * 30 ) + 186;
        }
        $gy = 400 * (int) floor( $days / 146097 );
        $days %= 146097;
        if ( $days > 36524 ) {
            $gy += 100 * (int) floor( --$days / 36524 );
            $days %= 36524;
            if ( $days >= 365 ) {
                $days++;
            }
        }
        $gy += 4 * (int) floor( $days / 1461 );
        $days %= 1461;
        if ( $days > 365 ) {
            $gy += (int) floor( ( $days - 1 ) / 365 );
            $days = ( $days - 1 ) % 365;
        }
        $gd = $days + 1;
        $month_days = array( 0, 31, self::leap_gregorian( $gy ) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
        $gm = 1;
        while ( $gm <= 12 && $gd > $month_days[ $gm ] ) {
            $gd -= $month_days[ $gm ];
            $gm++;
        }
        if ( $gm > 12 || ! checkdate( $gm, $gd, $gy ) ) {
            return false;
        }
        return sprintf( '%04d-%02d-%02d', $gy, $gm, $gd );
    }

    public static function gregorian_to_jalali( $gy, $gm, $gd ) {
        $gy = (int) $gy;
        $gm = (int) $gm;
        $gd = (int) $gd;
        if ( ! checkdate( $gm, $gd, $gy ) ) {
            return false;
        }
        $g_days_in_month = array( 31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31 );
        $j_days_in_month = array( 31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, 29 );
        $gy -= 1600;
        $gm--;
        $gd--;
        $g_day_no = 365 * $gy + (int) floor( ( $gy + 3 ) / 4 ) - (int) floor( ( $gy + 99 ) / 100 ) + (int) floor( ( $gy + 399 ) / 400 );
        for ( $i = 0; $i < $gm; $i++ ) {
            $g_day_no += $g_days_in_month[ $i ];
        }
        if ( $gm > 1 && self::leap_gregorian( $gy + 1600 ) ) {
            $g_day_no++;
        }
        $g_day_no += $gd;
        $j_day_no = $g_day_no - 79;
        $j_np = (int) floor( $j_day_no / 12053 );
        $j_day_no %= 12053;
        $jy = 979 + ( 33 * $j_np ) + ( 4 * (int) floor( $j_day_no / 1461 ) );
        $j_day_no %= 1461;
        if ( $j_day_no >= 366 ) {
            $jy += (int) floor( ( $j_day_no - 1 ) / 365 );
            $j_day_no = ( $j_day_no - 1 ) % 365;
        }
        $jm = 1;
        for ( $i = 0; $i < 11 && $j_day_no >= $j_days_in_month[ $i ]; $i++ ) {
            $j_day_no -= $j_days_in_month[ $i ];
            $jm++;
        }
        $jd = $j_day_no + 1;
        return sprintf( '%04d/%02d/%02d', $jy, $jm, $jd );
    }

    public static function normalize_date( $value ) {
        $value = trim( self::normalize_digits( $value ) );
        if ( ! preg_match( '/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})$/', $value, $matches ) ) {
            return false;
        }
        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];
        if ( $year >= 1200 && $year <= 1600 ) {
            if ( $month < 1 || $month > 12 || $day < 1 || $day > ( $month <= 6 ? 31 : ( $month <= 11 ? 30 : 30 ) ) ) {
                return false;
            }
            $date = self::jalali_to_gregorian( $year, $month, $day );
            if ( ! $date ) {
                return false;
            }
            // Round-trip validation rejects invalid Esfand dates.
            $parts = array_map( 'intval', explode( '/', self::gregorian_to_jalali( (int) substr( $date, 0, 4 ), (int) substr( $date, 5, 2 ), (int) substr( $date, 8, 2 ) ) ) );
            return ( $parts[0] === $year && $parts[1] === $month && $parts[2] === $day ) ? $date : false;
        }
        return checkdate( $month, $day, $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : false;
    }

    public static function format_date( $date ) {
        if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $matches ) ) {
            return (string) $date;
        }
        return self::gregorian_to_jalali( $matches[1], $matches[2], $matches[3] );
    }

    public static function resolve_range( $from, $to ) {
        $from_raw = trim( (string) $from );
        $to_raw = trim( (string) $to );
        $from_date = '' === $from_raw ? current_time( 'Y-m-01' ) : self::normalize_date( $from_raw );
        $to_date = '' === $to_raw ? current_time( 'Y-m-d' ) : self::normalize_date( $to_raw );
        if ( ! $from_date || ! $to_date ) {
            return new WP_Error( 'report_date_invalid', 'تاریخ را به‌صورت شمسی مانند ۱۴۰۵/۰۹/۱۲ یا میلادی مانند ۲۰۲۶-۱۲-۰۳ وارد کنید.' );
        }
        if ( $from_date > $to_date ) {
            return new WP_Error( 'report_date_order', 'تاریخ شروع نباید بعد از تاریخ پایان باشد.' );
        }
        return array( 'from' => $from_date, 'to' => $to_date );
    }

    private static function money( $value ) {
        return (int) round( (float) $value );
    }

    public static function profit_and_loss( $from, $to ) {
        $rows = WBSJ_ACC_Finance::trial_balance( $from, $to, true );
        $revenue = 0;
        $expenses = 0;
        $details = array();
        foreach ( $rows as $row ) {
            if ( 'revenue' === $row->account_type ) {
                $amount = (int) $row->credit_total - (int) $row->debit_total;
                $revenue += $amount;
                if ( 0 !== $amount ) {
                    $details[] = array( $row->code, $row->name, 'درآمد', $amount );
                }
            } elseif ( 'expense' === $row->account_type ) {
                $amount = (int) $row->debit_total - (int) $row->credit_total;
                $expenses += $amount;
                if ( 0 !== $amount ) {
                    $details[] = array( $row->code, $row->name, 'هزینه', $amount );
                }
            }
        }
        return array(
            'revenue' => $revenue,
            'expenses' => $expenses,
            'net_profit' => $revenue - $expenses,
            'rows' => $details,
        );
    }

    public static function balance_sheet( $as_of ) {
        global $wpdb;
        $last_closed_end = $wpdb->get_var( $wpdb->prepare(
            'SELECT MAX(end_date) FROM ' . self::t( 'accounting_periods' ) . " WHERE year_end_status=%s AND end_date < %s",
            'completed',
            $as_of
        ) );
        $balance_start = $last_closed_end ? gmdate( 'Y-m-d', strtotime( $last_closed_end . ' +1 day' ) ) : '';
        // Exclude the closing journal itself; its profit is shown separately as current-period profit.
        $rows = WBSJ_ACC_Finance::trial_balance( $balance_start, $as_of, true );
        $assets = 0;
        $liabilities = 0;
        $equity = 0;
        $details = array();
        foreach ( $rows as $row ) {
            $debit = (int) $row->debit_total;
            $credit = (int) $row->credit_total;
            if ( 'asset' === $row->account_type ) {
                $amount = $debit - $credit;
                $assets += $amount;
                if ( $amount ) { $details[] = array( $row->code, $row->name, 'دارایی', $amount ); }
            } elseif ( 'liability' === $row->account_type ) {
                $amount = $credit - $debit;
                $liabilities += $amount;
                if ( $amount ) { $details[] = array( $row->code, $row->name, 'بدهی', $amount ); }
            } elseif ( 'equity' === $row->account_type ) {
                $amount = $credit - $debit;
                $equity += $amount;
                if ( $amount ) { $details[] = array( $row->code, $row->name, 'حقوق مالکانه', $amount ); }
            }
        }
        $period = self::profit_and_loss( $balance_start, $as_of );
        $equity_with_profit = $equity + $period['net_profit'];
        return array(
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'accumulated_profit' => $period['net_profit'],
            'equity_total' => $equity_with_profit,
            'balance_check' => $assets - $liabilities - $equity_with_profit,
            'rows' => $details,
        );
    }

    public static function cash_flow( $from, $to ) {
        global $wpdb;
        $journal_lines = self::t( 'journal_lines' );
        $journal_entries = self::t( 'journal_entries' );
        $cash_accounts = self::t( 'cash_bank_accounts' );
        $last_closed_end = $wpdb->get_var( $wpdb->prepare(
            'SELECT MAX(end_date) FROM ' . self::t( 'accounting_periods' ) . " WHERE year_end_status=%s AND end_date < %s",
            'completed',
            $from
        ) );
        $carry_start = $last_closed_end ? gmdate( 'Y-m-d', strtotime( $last_closed_end . ' +1 day' ) ) : '';
        $opening_sql = "SELECT COALESCE(SUM(jl.debit),0)-COALESCE(SUM(jl.credit),0)
             FROM $journal_lines jl
             INNER JOIN $journal_entries je ON je.id=jl.entry_id AND je.status='posted'
             INNER JOIN $cash_accounts cb ON cb.chart_account_id=jl.account_id AND cb.status='active'
             WHERE (je.entry_date < %s OR (je.entry_date = %s AND je.source_type='year_end_opening'))";
        $opening_params = array( $from, $from );
        if ( $carry_start ) {
            $opening_sql .= ' AND je.entry_date >= %s';
            $opening_params[] = $carry_start;
        }
        $opening = (int) $wpdb->get_var( $wpdb->prepare( $opening_sql, $opening_params ) );
        $totals = $wpdb->get_row( $wpdb->prepare(
            "SELECT COALESCE(SUM(jl.debit),0) AS inflow,COALESCE(SUM(jl.credit),0) AS outflow
             FROM $journal_lines jl
             INNER JOIN $journal_entries je ON je.id=jl.entry_id AND je.status='posted'
             INNER JOIN $cash_accounts cb ON cb.chart_account_id=jl.account_id AND cb.status='active'
             WHERE je.entry_date BETWEEN %s AND %s AND je.source_type <> 'year_end_opening'",
            $from,
            $to
        ) );
        $by_account = $wpdb->get_results( $wpdb->prepare(
            "SELECT cb.name,cb.account_type,COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jl.debit ELSE 0 END),0) AS inflow,COALESCE(SUM(CASE WHEN je.id IS NOT NULL THEN jl.credit ELSE 0 END),0) AS outflow
             FROM $cash_accounts cb
             LEFT JOIN $journal_lines jl ON jl.account_id=cb.chart_account_id
             LEFT JOIN $journal_entries je ON je.id=jl.entry_id AND je.status='posted' AND je.entry_date BETWEEN %s AND %s AND je.source_type <> 'year_end_opening'
             WHERE cb.status='active'
             GROUP BY cb.id
             ORDER BY cb.account_type,cb.name",
            $from,
            $to
        ) );
        $inflow = (int) $totals->inflow;
        $outflow = (int) $totals->outflow;
        return array(
            'opening' => $opening,
            'inflow' => $inflow,
            'outflow' => $outflow,
            'net_change' => $inflow - $outflow,
            'closing' => $opening + $inflow - $outflow,
            'rows' => array_map( static function ( $row ) {
                return array( $row->name, 'cash' === $row->account_type ? 'صندوق' : 'بانک', (int) $row->inflow, (int) $row->outflow, (int) $row->inflow - (int) $row->outflow );
            }, $by_account ),
        );
    }


    public static function invoice_profit( $from, $to ) {
        global $wpdb;
        $invoices = self::t( 'invoices' );
        $customers = self::t( 'customers' );
        $journal_entries = self::t( 'journal_entries' );
        $journal_lines = self::t( 'journal_lines' );
        $accounts = self::t( 'accounts' );
        $returns = self::t( 'sales_returns' );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.id,i.invoice_no,i.invoice_date,i.total,i.subtotal,i.discount,i.shipping,c.name AS party_name
             FROM $invoices i
             LEFT JOIN $customers c ON c.id=i.party_id
             WHERE i.type='sale' AND i.status='issued' AND i.invoice_date BETWEEN %s AND %s
             ORDER BY i.invoice_date DESC,i.id DESC LIMIT 500",
            $from,
            $to
        ) );
        $result = array();
        $totals = array( 'revenue' => 0, 'cogs' => 0, 'profit' => 0 );
        foreach ( $rows as $invoice ) {
            $sale = $wpdb->get_row( $wpdb->prepare(
                "SELECT COALESCE(SUM(CASE WHEN a.code IN ('4000','4100') THEN jl.credit-jl.debit ELSE 0 END),0) AS revenue,
                        COALESCE(SUM(CASE WHEN a.code='5000' THEN jl.debit-jl.credit ELSE 0 END),0) AS cogs
                 FROM $journal_entries je
                 INNER JOIN $journal_lines jl ON jl.entry_id=je.id
                 INNER JOIN $accounts a ON a.id=jl.account_id
                 WHERE je.status='posted' AND je.source_type='invoice' AND je.source_id=%d",
                $invoice->id
            ) );
            $returned = $wpdb->get_row( $wpdb->prepare(
                "SELECT COALESCE(SUM(CASE WHEN a.code IN ('4000','4100') THEN jl.credit-jl.debit ELSE 0 END),0) AS revenue,
                        COALESCE(SUM(CASE WHEN a.code='5000' THEN jl.debit-jl.credit ELSE 0 END),0) AS cogs
                 FROM $returns sr
                 INNER JOIN $journal_entries je ON je.id=sr.journal_entry_id AND je.status='posted'
                 INNER JOIN $journal_lines jl ON jl.entry_id=je.id
                 INNER JOIN $accounts a ON a.id=jl.account_id
                 WHERE sr.invoice_id=%d AND sr.return_type='sale' AND sr.status='posted' AND sr.return_date BETWEEN %s AND %s",
                $invoice->id,
                $from,
                $to
            ) );
            $revenue = (int) $sale->revenue + (int) $returned->revenue;
            $cogs = (int) $sale->cogs + (int) $returned->cogs;
            $profit = $revenue - $cogs;
            $result[] = array( $invoice->invoice_no, self::format_date( $invoice->invoice_date ), $invoice->party_name ?: '—', $revenue, $cogs, $profit );
            $totals['revenue'] += $revenue;
            $totals['cogs'] += $cogs;
            $totals['profit'] += $profit;
        }
        return array( 'totals' => $totals, 'rows' => $result );
    }

    public static function product_performance( $from, $to ) {
        global $wpdb;
        $items = self::t( 'invoice_items' );
        $invoices = self::t( 'invoices' );
        $products = self::t( 'products' );
        $returns = self::t( 'sales_returns' );
        $return_items = self::t( 'sales_return_items' );
        $movements = self::t( 'stock_movements' );

        $sales_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT ii.id AS item_id,ii.product_id,ii.product_name,ii.sku,ii.quantity,ii.line_total,i.invoice_no,i.deduct_stock,p.is_bundle
             FROM $items ii
             INNER JOIN $invoices i ON i.id=ii.invoice_id
             INNER JOIN $products p ON p.id=ii.product_id
             WHERE i.type='sale' AND i.status='issued' AND i.invoice_date BETWEEN %s AND %s
             ORDER BY ii.product_name",
            $from,
            $to
        ) );
        $return_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT sri.invoice_item_id,sri.product_id,p.name AS product_name,p.sku,sri.quantity,sri.amount,sri.disposition,sr.return_no,p.is_bundle
             FROM $return_items sri
             INNER JOIN $returns sr ON sr.id=sri.return_id
             INNER JOIN $products p ON p.id=sri.product_id
             WHERE sr.return_type='sale' AND sr.status='posted' AND sr.return_date BETWEEN %s AND %s",
            $from,
            $to
        ) );
        $item_ids = array();
        foreach ( $sales_rows as $row ) { $item_ids[] = (int) $row->item_id; }
        foreach ( $return_rows as $row ) { $item_ids[] = (int) $row->invoice_item_id; }
        $item_ids = array_values( array_unique( array_filter( $item_ids ) ) );
        $cost_map = array();
        if ( $item_ids ) {
            $placeholders = implode( ',', array_fill( 0, count( $item_ids ), '%d' ) );
            $sale_cost_sql = $wpdb->prepare(
                "SELECT sm.source_item_id,COUNT(*) AS movement_count,COALESCE(SUM(ABS(sm.quantity)*sm.unit_cost),0) AS cost
                 FROM $movements sm
                 INNER JOIN $items ii ON ii.id=sm.source_item_id
                 INNER JOIN $invoices i ON i.id=ii.invoice_id
                 WHERE sm.source_item_id IN ($placeholders) AND sm.movement_type='sale_out'
                   AND i.type='sale' AND i.status='issued'
                 GROUP BY sm.source_item_id",
                $item_ids
            );
            foreach ( $wpdb->get_results( $sale_cost_sql ) as $cost_row ) {
                $cost_map[ (int) $cost_row->source_item_id ] = array( 'sale' => (int) $cost_row->cost, 'return' => 0, 'sale_count' => (int) $cost_row->movement_count, 'return_count' => 0 );
            }
            $return_cost_sql = $wpdb->prepare(
                "SELECT sm.source_item_id,COUNT(*) AS movement_count,COALESCE(SUM(ABS(sm.quantity)*sm.unit_cost),0) AS cost
                 FROM $movements sm
                 INNER JOIN $returns sr ON sr.id=sm.reference_id
                 WHERE sm.source_item_id IN ($placeholders) AND sm.movement_type='sale_return_in'
                   AND sm.reference_type='return' AND sr.return_type='sale' AND sr.status='posted'
                   AND sr.return_date BETWEEN %s AND %s
                 GROUP BY sm.source_item_id",
                array_merge( $item_ids, array( $from, $to ) )
            );
            foreach ( $wpdb->get_results( $return_cost_sql ) as $cost_row ) {
                $item_id = (int) $cost_row->source_item_id;
                if ( ! isset( $cost_map[ $item_id ] ) ) {
                    $cost_map[ $item_id ] = array( 'sale' => 0, 'return' => 0, 'sale_count' => 0, 'return_count' => 0 );
                }
                $cost_map[ $item_id ]['return'] = (int) $cost_row->cost;
                $cost_map[ $item_id ]['return_count'] = (int) $cost_row->movement_count;
            }
        }
        $by_product = array();
        foreach ( $sales_rows as $row ) {
            $id = (int) $row->product_id;
            if ( ! isset( $by_product[ $id ] ) ) {
                $by_product[ $id ] = array( 'name' => $row->product_name, 'sku' => $row->sku, 'sold' => 0.0, 'returned' => 0.0, 'sales' => 0, 'returns' => 0, 'cogs' => 0, 'cost_covered' => 0, 'cost_missing' => 0, 'is_bundle' => (int) $row->is_bundle );
            }
            $by_product[ $id ]['sold'] += (float) $row->quantity;
            $by_product[ $id ]['sales'] += (int) $row->line_total;
            if ( isset( $cost_map[ (int) $row->item_id ] ) && $cost_map[ (int) $row->item_id ]['sale_count'] > 0 ) {
                $by_product[ $id ]['cogs'] += $cost_map[ (int) $row->item_id ]['sale'];
                $by_product[ $id ]['cost_covered']++;
            } else {
                $by_product[ $id ]['cost_missing']++;
            }
        }
        foreach ( $return_rows as $row ) {
            $id = (int) $row->product_id;
            if ( ! isset( $by_product[ $id ] ) ) {
                $by_product[ $id ] = array( 'name' => $row->product_name, 'sku' => $row->sku, 'sold' => 0.0, 'returned' => 0.0, 'sales' => 0, 'returns' => 0, 'cogs' => 0, 'cost_covered' => 0, 'cost_missing' => 0, 'is_bundle' => (int) $row->is_bundle );
            }
            $by_product[ $id ]['returned'] += (float) $row->quantity;
            $by_product[ $id ]['returns'] += (int) $row->amount;
            if ( 'restock' === $row->disposition ) {
                $return_cost = $cost_map[ (int) $row->invoice_item_id ] ?? array( 'sale_count' => 0, 'return_count' => 0, 'return' => 0 );
                if ( $return_cost['sale_count'] > 0 && $return_cost['return_count'] > 0 ) {
                    $by_product[ $id ]['cogs'] -= $return_cost['return'];
                    $by_product[ $id ]['cost_covered']++;
                } else {
                    $by_product[ $id ]['cost_missing']++;
                }
            }
        }
        $result = array();
        $returns_total = 0;
        foreach ( $by_product as $row ) {
            $net_sales = $row['sales'] - $row['returns'];
            $returns_total += $row['returns'];
            $gross_profit = ( $row['cost_covered'] > 0 && 0 === $row['cost_missing'] ) ? $net_sales - $row['cogs'] : null;
            $result[] = array(
                $row['name'],
                $row['sku'],
                number_format( $row['sold'], 3, '.', '' ),
                number_format( $row['returned'], 3, '.', '' ),
                $net_sales,
                $row['cost_covered'] > 0 ? $row['cogs'] : 'ثبت نشده',
                null === $gross_profit ? 'نامشخص' : $gross_profit,
                $row['cost_missing'],
            );
        }
        usort( $result, static function ( $a, $b ) { return ( is_numeric( $b[4] ) ? $b[4] : 0 ) <=> ( is_numeric( $a[4] ) ? $a[4] : 0 ); } );
        return array( 'rows' => $result, 'sales' => array_sum( array_column( $result, 4 ) ), 'returns' => $returns_total, 'product_count' => count( $result ) );
    }

    public static function party_balances( $from, $to ) {
        global $wpdb;
        $invoices = self::t( 'invoices' );
        $customers = self::t( 'customers' );
        $suppliers = self::t( 'suppliers' );
        $returns = self::t( 'sales_returns' );
        $refunds = self::t( 'return_refunds' );
        $rows = array();
        foreach ( array( 'sale' => array( $customers, 'مشتری' ), 'supplier' => array( $suppliers, 'تأمین‌کننده' ) ) as $type => $config ) {
            $table = $config[0];
            $label = $config[1];
            $type_condition = ( 'supplier' === $type ) ? "i.type IN ('purchase','service')" : "i.type='sale'";
            $party_rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT p.id,p.name,COUNT(i.id) AS invoice_count,COALESCE(SUM(i.total),0) AS total,COALESCE(SUM(i.paid),0) AS paid,COALESCE(SUM(i.due),0) AS due
                 FROM $invoices i
                 INNER JOIN $table p ON p.id=i.party_id
                 WHERE $type_condition AND i.status='issued' AND i.invoice_date BETWEEN %s AND %s
                 GROUP BY p.id ORDER BY due DESC,p.name ASC LIMIT 300",
                $from,
                $to
            ) );
            foreach ( $party_rows as $row ) {
                $returned = (int) $wpdb->get_var( $wpdb->prepare(
                    "SELECT COALESCE(SUM(sr.amount),0) FROM $returns sr
                     INNER JOIN $invoices ri ON ri.id=sr.invoice_id
                     WHERE sr.return_type=%s AND sr.party_id=%d AND sr.status='posted'
                       AND ri.invoice_date BETWEEN %s AND %s",
                    ( 'supplier' === $type ? 'purchase' : 'sale' ),
                    $row->id,
                    $from,
                    $to
                ) );
                $refunded = 0;
                if ( 'sale' === $type ) {
                    $refunded = (int) $wpdb->get_var( $wpdb->prepare(
                        "SELECT COALESCE(SUM(rr.amount),0) FROM $refunds rr
                         INNER JOIN $returns sr ON sr.id=rr.return_id
                         INNER JOIN $invoices ri ON ri.id=sr.invoice_id
                         WHERE sr.return_type='sale' AND sr.party_id=%d AND sr.status='posted'
                           AND ri.invoice_date BETWEEN %s AND %s",
                        $row->id,
                        $from,
                        $to
                    ) );
                }
                $rows[] = array(
                    $label,
                    $row->name,
                    (int) $row->invoice_count,
                    max( 0, (int) $row->total - $returned ),
                    max( 0, (int) $row->paid - $refunded ),
                    (int) $row->due,
                );
            }
        }
        usort( $rows, static function ( $a, $b ) { return $b[5] <=> $a[5]; } );
        return array(
            'rows' => $rows,
            'receivable' => array_sum( array_map( static function ( $r ) { return 'مشتری' === $r[0] ? $r[5] : 0; }, $rows ) ),
            'payable' => array_sum( array_map( static function ( $r ) { return 'تأمین‌کننده' === $r[0] ? $r[5] : 0; }, $rows ) ),
        );
    }

    public static function project_financial_summary( $project_id ) {
        global $wpdb;
        $project_id = absint( $project_id );
        $projects = self::t( 'projects' );
        $project = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $projects WHERE id=%d", $project_id ) );
        if ( ! $project ) {
            return new WP_Error( 'project_report_missing', 'پروژه موردنظر پیدا نشد.' );
        }
        $entries = self::t( 'project_entries' );
        $settlements = self::t( 'project_settlements' );
        $invoices = self::t( 'invoices' );
        $returns = self::t( 'sales_returns' );
        $refunds = self::t( 'return_refunds' );
        $entry_totals = $wpdb->get_row( $wpdb->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN entry_type='income' THEN amount ELSE 0 END),0) AS income,
                COALESCE(SUM(CASE WHEN entry_type IN ('expense','labor','material') THEN amount ELSE 0 END),0) AS costs
             FROM $entries WHERE project_id=%d",
            $project_id
        ) );
        $settlement_totals = $wpdb->get_row( $wpdb->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN direction='in' THEN amount ELSE 0 END),0) AS received,
                COALESCE(SUM(CASE WHEN direction='out' THEN amount ELSE 0 END),0) AS paid
             FROM $settlements WHERE project_id=%d",
            $project_id
        ) );
        $invoice_totals = $wpdb->get_row( $wpdb->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN type='sale' AND status='issued' THEN total ELSE 0 END),0) AS sales_invoices,
                COALESCE(SUM(CASE WHEN type='sale' AND status='issued' THEN paid ELSE 0 END),0) AS sales_collected,
                COALESCE(SUM(CASE WHEN type='sale' AND status='issued' THEN due ELSE 0 END),0) AS sales_due,
                COALESCE(SUM(CASE WHEN type IN ('purchase','service') AND status='issued' THEN total ELSE 0 END),0) AS purchase_invoices,
                COALESCE(SUM(CASE WHEN type IN ('purchase','service') AND status='issued' THEN paid ELSE 0 END),0) AS purchase_paid,
                COALESCE(SUM(CASE WHEN type IN ('purchase','service') AND status='issued' THEN due ELSE 0 END),0) AS purchase_due
             FROM $invoices WHERE project_id=%d",
            $project_id
        ) );
        $return_totals = $wpdb->get_row( $wpdb->prepare(
            "SELECT COALESCE(SUM(CASE WHEN sr.return_type='sale' THEN sr.amount ELSE 0 END),0) AS sale_returns,
                    COALESCE(SUM(CASE WHEN sr.return_type='purchase' THEN sr.amount ELSE 0 END),0) AS purchase_returns
             FROM $returns sr INNER JOIN $invoices i ON i.id=sr.invoice_id
             WHERE i.project_id=%d AND sr.status='posted'",
            $project_id
        ) );
        $refund_total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(SUM(rr.amount),0) FROM $refunds rr
             INNER JOIN $returns sr ON sr.id=rr.return_id
             INNER JOIN $invoices i ON i.id=sr.invoice_id
             WHERE i.project_id=%d AND sr.return_type='sale' AND sr.status='posted'",
            $project_id
        ) );
        $entry_income = (int) $entry_totals->income;
        $entry_costs = (int) $entry_totals->costs;
        $entry_received = (int) $settlement_totals->received;
        $entry_paid = (int) $settlement_totals->paid;
        $invoice_sales = max( 0, (int) $invoice_totals->sales_invoices - (int) $return_totals->sale_returns );
        $invoice_received = max( 0, (int) $invoice_totals->sales_collected - $refund_total );
        $invoice_due = (int) $invoice_totals->sales_due;
        $income = $entry_income + $invoice_sales;
        $costs = $entry_costs;
        $received = $entry_received + $invoice_received;
        $receivable = max( 0, $entry_income - $entry_received ) + $invoice_due;
        $payable = max( 0, $entry_costs - $entry_paid );
        $profit = $income - $costs;
        $budget = (int) $project->budget;
        return array(
            'project' => $project,
            'income' => $income,
            'entry_income' => $entry_income,
            'invoice_sales' => $invoice_sales,
            'received' => $received,
            'entry_received' => $entry_received,
            'invoice_received' => $invoice_received,
            'receivable' => $receivable,
            'costs' => $costs,
            'entry_costs' => $entry_costs,
            'paid_costs' => $entry_paid,
            'payable' => $payable,
            'profit' => $profit,
            'cash_net' => $received - $entry_paid - (int) $invoice_totals->purchase_paid,
            'budget' => $budget,
            'budget_remaining' => $budget > 0 ? $budget - $costs : null,
            'budget_used_percent' => $budget > 0 ? round( ( $costs / $budget ) * 100, 1 ) : null,
            'margin_percent' => $income > 0 ? round( ( $profit / $income ) * 100, 1 ) : null,
            'purchase_invoices' => max( 0, (int) $invoice_totals->purchase_invoices - (int) $return_totals->purchase_returns ),
            'purchase_paid' => (int) $invoice_totals->purchase_paid,
            'purchase_due' => (int) $invoice_totals->purchase_due,
            'settlement_count' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $settlements WHERE project_id=%d", $project_id ) ),
            'note' => 'درآمد فاکتورهای فروش مرتبط با پروژه به درآمد رویدادهای پروژه اضافه می‌شود؛ یک درآمد را هم‌زمان در رویداد پروژه و فاکتور فروش ثبت نکنید. دریافت و پرداخت رویدادهای پروژه در تسویه‌های پروژه ثبت می‌شود؛ تسویه فاکتورهای مرتبط از بخش پرداخت فاکتور مدیریت می‌شود. برگشت فروش از درآمد و استرداد وجه از دریافتی کسر می‌شود. فاکتورهای خرید به‌عنوان تدارکات جداگانه نمایش داده می‌شوند تا با مصرف مواد از انبار دوباره‌شماری نشوند.',
        );
    }

    public static function project_profitability( $from, $to ) {
        global $wpdb;
        $projects = self::t( 'projects' );
        $entries = self::t( 'project_entries' );
        $settlements = self::t( 'project_settlements' );
        $invoices = self::t( 'invoices' );
        $payments = self::t( 'payments' );
        $returns = self::t( 'sales_returns' );
        $refunds = self::t( 'return_refunds' );

        $entry_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT project_id,
                COALESCE(SUM(CASE WHEN entry_type='income' THEN amount ELSE 0 END),0) AS income,
                COALESCE(SUM(CASE WHEN entry_type IN ('expense','labor','material') THEN amount ELSE 0 END),0) AS costs
             FROM $entries WHERE entry_date BETWEEN %s AND %s GROUP BY project_id",
            $from,
            $to
        ) );
        $settlement_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT project_id,
                COALESCE(SUM(CASE WHEN direction='in' THEN amount ELSE 0 END),0) AS received,
                COALESCE(SUM(CASE WHEN direction='out' THEN amount ELSE 0 END),0) AS paid
             FROM $settlements WHERE payment_date BETWEEN %s AND %s GROUP BY project_id",
            $from,
            $to
        ) );
        $invoice_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT project_id,
                COALESCE(SUM(CASE WHEN type='sale' THEN total ELSE 0 END),0) AS sales,
                COALESCE(SUM(CASE WHEN type IN ('purchase','service') THEN total ELSE 0 END),0) AS purchases
             FROM $invoices
             WHERE project_id>0 AND status='issued' AND invoice_date BETWEEN %s AND %s
             GROUP BY project_id",
            $from,
            $to
        ) );
        $payment_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.project_id,
                COALESCE(SUM(CASE WHEN p.direction='in' THEN p.amount ELSE 0 END),0) AS received,
                COALESCE(SUM(CASE WHEN p.direction='out' THEN p.amount ELSE 0 END),0) AS paid
             FROM $payments p
             INNER JOIN $invoices i ON i.id=p.invoice_id
             WHERE i.project_id>0 AND p.payment_date BETWEEN %s AND %s
             GROUP BY i.project_id",
            $from,
            $to
        ) );
        $return_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.project_id,
                COALESCE(SUM(CASE WHEN sr.return_type='sale' THEN sr.amount ELSE 0 END),0) AS sale_returns,
                COALESCE(SUM(CASE WHEN sr.return_type='purchase' THEN sr.amount ELSE 0 END),0) AS purchase_returns
             FROM $returns sr
             INNER JOIN $invoices i ON i.id=sr.invoice_id
             WHERE i.project_id>0 AND sr.status='posted' AND sr.return_date BETWEEN %s AND %s
             GROUP BY i.project_id",
            $from,
            $to
        ) );
        $refund_rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT i.project_id,COALESCE(SUM(rr.amount),0) AS refunded
             FROM $refunds rr
             INNER JOIN $returns sr ON sr.id=rr.return_id
             INNER JOIN $invoices i ON i.id=sr.invoice_id
             WHERE i.project_id>0 AND sr.return_type='sale' AND sr.status='posted'
               AND rr.payment_date BETWEEN %s AND %s
             GROUP BY i.project_id",
            $from,
            $to
        ) );

        $index = static function ( $rows ) {
            $result = array();
            foreach ( (array) $rows as $row ) {
                $result[ (int) $row->project_id ] = $row;
            }
            return $result;
        };
        $entry_map = $index( $entry_rows );
        $settlement_map = $index( $settlement_rows );
        $invoice_map = $index( $invoice_rows );
        $payment_map = $index( $payment_rows );
        $return_map = $index( $return_rows );
        $refund_map = $index( $refund_rows );
        $project_rows = $wpdb->get_results( "SELECT id,project_no,title,status,budget FROM $projects WHERE status<>'cancelled' ORDER BY id DESC LIMIT 500" );
        $rows = array();
        $totals = array( 'income' => 0, 'received' => 0, 'costs' => 0, 'paid' => 0, 'profit' => 0, 'purchases' => 0, 'purchase_paid' => 0 );
        foreach ( (array) $project_rows as $project ) {
            $id = (int) $project->id;
            $entry = $entry_map[ $id ] ?? (object) array( 'income' => 0, 'costs' => 0 );
            $settlement = $settlement_map[ $id ] ?? (object) array( 'received' => 0, 'paid' => 0 );
            $invoice = $invoice_map[ $id ] ?? (object) array( 'sales' => 0, 'purchases' => 0 );
            $payment = $payment_map[ $id ] ?? (object) array( 'received' => 0, 'paid' => 0 );
            $return = $return_map[ $id ] ?? (object) array( 'sale_returns' => 0, 'purchase_returns' => 0 );
            $refund = $refund_map[ $id ] ?? (object) array( 'refunded' => 0 );
            $income = (int) $entry->income + max( 0, (int) $invoice->sales - (int) $return->sale_returns );
            $received = (int) $settlement->received + (int) $payment->received - (int) $refund->refunded;
            $costs = (int) $entry->costs;
            $paid = (int) $settlement->paid;
            $purchases = max( 0, (int) $invoice->purchases - (int) $return->purchase_returns );
            $purchase_paid = (int) $payment->paid;
            if ( ! ( $income || $received || $costs || $paid || $purchases || $purchase_paid ) ) {
                continue;
            }
            $profit = $income - $costs;
            $rows[] = array(
                $project->project_no,
                $project->title,
                $income,
                $received,
                $costs,
                $paid,
                $profit,
                $purchases,
                $purchase_paid,
            );
            $totals['income'] += $income;
            $totals['received'] += $received;
            $totals['costs'] += $costs;
            $totals['paid'] += $paid;
            $totals['profit'] += $profit;
            $totals['purchases'] += $purchases;
            $totals['purchase_paid'] += $purchase_paid;
        }
        usort( $rows, static function ( $a, $b ) { return $b[6] <=> $a[6]; } );
        return array(
            'totals' => $totals,
            'project_count' => count( $rows ),
            'rows' => $rows,
            'note' => 'درآمد فاکتورهای فروش و درآمد رویدادهای پروژه در یک ستون جمع می‌شوند؛ یک درآمد را هم‌زمان در هر دو مسیر ثبت نکنید. هزینه مستقیم از رویدادهای هزینه، دستمزد و مصرف مواد محاسبه می‌شود. برگشت‌های ثبت‌شده از فروش از درآمد و برگشت‌های خرید از تدارکات کسر می‌شوند. فاکتورهای خرید و پرداخت آن‌ها جداگانه به‌عنوان تدارکات نمایش داده می‌شوند تا خرید کالا با مصرف مواد از انبار دوباره‌شماری نشود. دریافتی فاکتور فروش پس از کسر استرداد وجه و پرداختی فاکتور خرید بر اساس تاریخ پرداخت محاسبه می‌شود؛ رویدادهای پروژه بر اساس تاریخ ثبت آن‌ها در بازه انتخابی منظور می‌شوند.',
        );
    }

    public static function inventory_report( $as_of ) {
        global $wpdb;
        $products = self::t( 'products' );
        $stock = self::t( 'stock' );
        $movements = self::t( 'stock_movements' );
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT p.name,p.sku,p.unit,
                    COALESCE(s.quantity,0) AS quantity,
                    COALESCE(s.value,0) AS value,
                    COALESCE(s.average_cost,0) AS average_cost,
                    m.last_movement
             FROM $products p
             LEFT JOIN (
                SELECT product_id,SUM(quantity) AS quantity,SUM(quantity*average_cost) AS value,
                       CASE WHEN SUM(quantity)>0 THEN SUM(quantity*average_cost)/SUM(quantity) ELSE 0 END AS average_cost
                FROM $stock GROUP BY product_id
             ) s ON s.product_id=p.id
             LEFT JOIN (
                SELECT product_id,MAX(DATE(created_at)) AS last_movement
                FROM $movements WHERE DATE(created_at)<=%s GROUP BY product_id
             ) m ON m.product_id=p.id
             WHERE p.status='active' AND p.track_stock=1 AND p.is_service=0 AND COALESCE(s.quantity,0)>0
             ORDER BY value DESC,p.name ASC",
            $as_of
        ) );
        $result = array();
        $value_total = 0;
        $slow_count = 0;
        foreach ( $rows as $row ) {
            $last = $row->last_movement ? $row->last_movement : '';
            $days = null;
            if ( $last ) {
                $days = (int) floor( ( strtotime( $as_of . ' 12:00:00' ) - strtotime( $last . ' 12:00:00' ) ) / DAY_IN_SECONDS );
            }
            $slow = null === $days || $days >= 90;
            if ( $slow ) { $slow_count++; }
            $value = (int) round( $row->value );
            $value_total += $value;
            $result[] = array( $row->name, $row->sku, $row->unit, (float) $row->quantity, (int) $row->average_cost, $value, $last ? self::format_date( $last ) : 'بدون گردش', null === $days ? '—' : $days, $slow ? 'راکد (۹۰ روز یا بیشتر)' : 'فعال' );
        }
        return array( 'rows' => $result, 'value' => $value_total, 'product_count' => count( $result ), 'slow_count' => $slow_count );
    }

    public static function overview( $from, $to ) {
        global $wpdb;
        $invoices = self::t( 'invoices' );
        $returns = self::t( 'sales_returns' );
        $expenses = self::t( 'expenses' );
        $sales = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='sale' AND status='issued' AND invoice_date BETWEEN %s AND %s", $from, $to ) );
        $purchases = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='purchase' AND status='issued' AND invoice_date BETWEEN %s AND %s", $from, $to ) );
        $service_expenses = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(total),0) FROM $invoices WHERE type='service' AND status='issued' AND invoice_date BETWEEN %s AND %s", $from, $to ) );
        $sale_returns = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $returns WHERE return_type='sale' AND status='posted' AND return_date BETWEEN %s AND %s", $from, $to ) );
        $purchase_returns = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $returns WHERE return_type='purchase' AND status='posted' AND return_date BETWEEN %s AND %s", $from, $to ) );
        $expense_total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(amount),0) FROM $expenses WHERE expense_date BETWEEN %s AND %s", $from, $to ) );
        $pl = self::profit_and_loss( $from, $to );
        $cash = self::cash_flow( $from, $to );
        $balance = self::balance_sheet( $to );
        $inventory = self::inventory_report( current_time( 'Y-m-d' ) );
        return array(
            'sales' => $sales,
            'sale_returns' => $sale_returns,
            'net_sales' => $sales - $sale_returns,
            'purchases' => $purchases,
            'purchase_returns' => $purchase_returns,
            'net_purchases' => $purchases - $purchase_returns,
            'service_expenses' => $service_expenses,
            'expenses' => $expense_total,
            'net_profit' => $pl['net_profit'],
            'cash' => $cash['closing'],
            'inventory' => $inventory['value'],
            'receivables' => (int) $wpdb->get_var( "SELECT COALESCE(SUM(due),0) FROM $invoices WHERE type='sale' AND status='issued'" ),
            'payables' => (int) $wpdb->get_var( "SELECT COALESCE(SUM(due),0) FROM $invoices WHERE type IN ('purchase','service') AND status='issued'" ),
            'assets' => $balance['assets'],
        );
    }

    public static function get_report( $type, $from, $to ) {
        $type = sanitize_key( $type );
        switch ( $type ) {
            case 'pnl':
                $data = self::profit_and_loss( $from, $to );
                return array(
                    'title' => 'صورت سود و زیان',
                    'metrics' => array( 'درآمد شناسایی‌شده' => $data['revenue'], 'هزینه شناسایی‌شده' => $data['expenses'], 'سود / زیان خالص' => $data['net_profit'] ),
                    'columns' => array( 'کد حساب', 'عنوان حساب', 'گروه', 'مبلغ (تومان)' ),
                    'rows' => $data['rows'],
                    'note' => 'این گزارش از اسناد حسابداری قطعی و حساب‌های گروه درآمد و هزینه محاسبه شده است. برای ثبت‌های خارج از دفتر حسابداری یا اسناد پیش‌نویس، رقمی منظور نمی‌شود.',
                );
            case 'balance':
                $data = self::balance_sheet( $to );
                return array(
                    'title' => 'ترازنامه / وضعیت مالی',
                    'metrics' => array( 'جمع دارایی‌ها' => $data['assets'], 'جمع بدهی‌ها' => $data['liabilities'], 'حقوق مالکانه ثبت‌شده' => $data['equity'], 'سود انباشته محاسباتی' => $data['accumulated_profit'], 'اختلاف تراز' => $data['balance_check'] ),
                    'columns' => array( 'کد حساب', 'عنوان حساب', 'گروه', 'مانده (تومان)' ),
                    'rows' => $data['rows'],
                    'note' => 'مانده‌ها تا تاریخ پایان و بر اساس اسناد قطعی محاسبه شده‌اند. پس از ثبت اختتامیه، مانده افتتاحیه دوره جاری مبنای محاسبه قرار می‌گیرد و سود/زیان محاسباتی فقط فعالیت پس از آخرین سال مالی بسته‌شده را دربر می‌گیرد.',
                );
            case 'cashflow':
                $data = self::cash_flow( $from, $to );
                return array(
                    'title' => 'جریان وجوه نقد',
                    'metrics' => array( 'مانده ابتدای دوره' => $data['opening'], 'ورودی ثبت‌شده' => $data['inflow'], 'خروجی ثبت‌شده' => $data['outflow'], 'خالص تغییر وجه نقد' => $data['net_change'], 'مانده پایان دوره' => $data['closing'] ),
                    'columns' => array( 'حساب خزانه', 'نوع', 'ورودی (تومان)', 'خروجی (تومان)', 'خالص (تومان)' ),
                    'rows' => $data['rows'],
                    'note' => 'گزارش بر مبنای بدهکار و بستانکار حساب‌های متصل به صندوق و بانک در اسناد قطعی است. انتقال بین حساب‌های خزانه در ورودی و خروجی ناخالص دیده می‌شود اما اثر خالص آن صفر است.',
                );
            case 'products':
                $data = self::product_performance( $from, $to );
                return array(
                    'title' => 'عملکرد فروش کالاها',
                    'metrics' => array( 'فروش خالص ردیفی' => $data['sales'], 'تعداد کالاهای دارای گردش' => $data['product_count'] ),
                    'columns' => array( 'کالا', 'SKU', 'تعداد فروش', 'تعداد برگشت', 'فروش خالص ردیفی (تومان)', 'بهای تمام‌شده ثبت‌شده (تومان)', 'سود ناخالص برآوردی (تومان)', 'ردیف فاقد بهای متصل' ),
                    'rows' => $data['rows'],
                    'note' => 'بهای تمام‌شده کالا بر اساس گردش انبار متصل به ردیف فاکتور از طریق شناسه ردیف محاسبه می‌شود. برای اسناد قدیمی نسخه‌های قبل از ۱.۷ که این اتصال را ندارند، بهای تمام‌شده نامشخص می‌ماند. تخفیف کل فاکتور، مالیات و حمل به ردیف کالا تخصیص داده نشده‌اند؛ بنابراین سود این گزارش برآوردی است. در فروش کالای ترکیبی، بهای اجزا به ردیف کالای اصلی فاکتور منتسب می‌شود؛ سود کالای ترکیبی دارای برگشت تا زمان اصلاح برگشت اجزا نامشخص نمایش داده می‌شود.',
                );
            case 'invoices':
                $data = self::invoice_profit( $from, $to );
                return array(
                    'title' => 'سود ناخالص فاکتورهای فروش',
                    'metrics' => array( 'درآمد خالص فاکتورها' => $data['totals']['revenue'], 'بهای تمام‌شده خالص' => $data['totals']['cogs'], 'سود ناخالص ثبت‌شده' => $data['totals']['profit'] ),
                    'columns' => array( 'شماره فاکتور', 'تاریخ', 'مشتری', 'درآمد خالص (تومان)', 'بهای تمام‌شده (تومان)', 'سود ناخالص (تومان)' ),
                    'rows' => $data['rows'],
                    'note' => 'درآمد و بهای تمام‌شده از سند حسابداری فاکتور و اسناد برگشت مرتبط استخراج شده‌اند. فاکتورهای بدون کسر موجودی، مطابق سند حسابداری ممکن است بهای تمام‌شده صفر داشته باشند.',
                );
            case 'parties':
                $data = self::party_balances( $from, $to );
                return array(
                    'title' => 'مانده مشتریان و تأمین‌کنندگان',
                    'metrics' => array( 'مطالبات از مشتریان' => $data['receivable'], 'بدهی به تأمین‌کنندگان' => $data['payable'] ),
                    'columns' => array( 'نوع طرف‌حساب', 'نام', 'تعداد فاکتور', 'جمع فاکتورها (تومان)', 'پرداخت‌شده (تومان)', 'مانده (تومان)' ),
                    'rows' => $data['rows'],
                    'note' => 'جمع فاکتورها با کسر تمام برگشت‌های مرتبط با همان فاکتورها و پرداخت خالص مشتری با کسر استرداد وجه محاسبه می‌شود. مانده از فیلد فعلی due فاکتورهای قطعی است؛ این عدد مانده تاریخی در روز پایان بازه نیست.',
                );
            case 'projects':
                $data = self::project_profitability( $from, $to );
                return array(
                    'title' => 'سودآوری و جریان مالی پروژه‌ها',
                    'metrics' => array(
                        'درآمد پروژه‌ها' => $data['totals']['income'],
                        'دریافت‌شده' => $data['totals']['received'],
                        'هزینه مستقیم' => $data['totals']['costs'],
                        'پرداخت هزینه‌های پروژه' => $data['totals']['paid'],
                        'سود / زیان پروژه‌ها' => $data['totals']['profit'],
                        'تدارکات فاکتور خرید' => $data['totals']['purchases'],
                    ),
                    'columns' => array( 'شماره پروژه', 'عنوان پروژه', 'درآمد (تومان)', 'دریافتی دوره (تومان)', 'هزینه مستقیم (تومان)', 'پرداخت هزینه پروژه (تومان)', 'سود / زیان (تومان)', 'فاکتور خرید / تدارکات (تومان)', 'پرداخت خرید (تومان)' ),
                    'rows' => $data['rows'],
                    'note' => $data['note'],
                );
            case 'inventory':
                $data = self::inventory_report( current_time( 'Y-m-d' ) );
                return array(
                    'title' => 'ارزش موجودی و کالاهای راکد',
                    'metrics' => array( 'ارزش موجودی (تومان)' => $data['value'], 'تعداد کالاهای موجود' => $data['product_count'], 'کالاهای بدون گردش ۹۰ روزه' => $data['slow_count'] ),
                    'columns' => array( 'کالا', 'SKU', 'واحد', 'موجودی', 'میانگین بهای واحد (تومان)', 'ارزش موجودی (تومان)', 'آخرین گردش', 'روز از آخرین گردش', 'وضعیت' ),
                    'rows' => $data['rows'],
                    'note' => 'ارزش موجودی از snapshot فعلی انبار و بر اساس مقدار فعلی ضربدر میانگین بهای ثبت‌شده محاسبه می‌شود؛ این بخش تاریخی نیست و به تاریخ پایان بازه انتخابی وابسته نیست. کالای دارای موجودی و بدون گردش در ۹۰ روز اخیر راکد تلقی شده است.',
                );
            case 'overview':
            default:
                $data = self::overview( $from, $to );
                return array(
                    'title' => 'خلاصه مدیریتی',
                    'metrics' => array(
                        'فروش ناخالص' => $data['sales'],
                        'برگشت از فروش' => $data['sale_returns'],
                        'فروش خالص' => $data['net_sales'],
                        'خرید خالص' => $data['net_purchases'],
                        'هزینه ثبت‌شده' => $data['expenses'],
                        'سود / زیان حسابداری' => $data['net_profit'],
                        'مانده صندوق و بانک' => $data['cash'],
                        'ارزش موجودی' => $data['inventory'],
                        'مطالبات کل' => $data['receivables'],
                        'بدهی کل' => $data['payables'],
                    ),
                    'columns' => array( 'شاخص', 'مبلغ (تومان)' ),
                    'rows' => array(
                        array( 'خرید ناخالص', $data['purchases'] ),
                        array( 'برگشت از خرید', $data['purchase_returns'] ),
                        array( 'جمع دارایی‌ها', $data['assets'] ),
                    ),
                    'note' => 'شاخص سود و زیان از اسناد حسابداری قطعی استخراج می‌شود. فروش و خرید عملیاتی از فاکتورهای قطعی و برگشت‌های ثبت‌شده محاسبه می‌شوند.',
                );
        }
    }

    public static function report_types() {
        return array(
            'overview' => 'خلاصه مدیریتی',
            'pnl' => 'سود و زیان',
            'balance' => 'ترازنامه',
            'cashflow' => 'جریان وجوه نقد',
            'products' => 'عملکرد کالاها',
            'invoices' => 'سود فاکتورها',
            'parties' => 'مشتریان و تأمین‌کنندگان',
            'projects' => 'سودآوری پروژه‌ها',
            'inventory' => 'ارزش و رکود موجودی',
        );
    }

    public static function export_rows( $type, $from, $to ) {
        $report = self::get_report( $type, $from, $to );
        $columns = array_map( static function ( $label ) {
            return str_replace( 'تومان', WBSJ_ACC_Currency::label(), $label );
        }, $report['columns'] );
        $rows = array();
        foreach ( (array) $report['rows'] as $row ) {
            foreach ( $row as $index => $cell ) {
                $column = $columns[ $index ] ?? '';
                if ( is_numeric( $cell ) && preg_match( '/ریال|تومان|مبلغ|بهای|سود|مانده|ورودی|خروجی|خالص|دارایی|بدهی|حقوق|درآمد|هزینه|فروش|خرید|اختلاف|ارزش|مطالبات|دریافت|پرداخت/', $column ) ) {
                    $row[ $index ] = WBSJ_ACC_Currency::input_value( $cell );
                }
            }
            $rows[] = $row;
        }
        return array_merge( array( $columns ), $rows );
    }
}
