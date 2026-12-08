<?php

defined( 'ABSPATH' ) || exit;

/**
 * Advanced product catalogue records: categories, units, barcodes,
 * technical attributes, serials, bundles and price history.
 */
final class WBSJ_ACC_Product_Catalog {
    private static function now() {
        return current_time( 'mysql' );
    }

    /**
     * Convert a document quantity to the product base unit using integer
     * arithmetic. Returns a three-decimal quantity string or WP_Error.
     */
    public static function convert_quantity_to_base( $quantity, $factor ) {
        $quantity = str_replace( array( ',', '٫' ), '.', trim( (string) $quantity ) );
        $factor = trim( (string) $factor );
        if ( ! preg_match( '/^\d+(?:\.\d{1,3})?$/', $quantity ) || ! preg_match( '/^\d+(?:\.\d{1,6})?$/', $factor ) ) {
            return new WP_Error( 'catalog_conversion_format', 'مقدار یا ضریب تبدیل واحد معتبر نیست.' );
        }
        $q_parts = explode( '.', $quantity, 2 );
        $q_milli = absint( $q_parts[0] ) * 1000 + ( isset( $q_parts[1] ) ? absint( str_pad( $q_parts[1], 3, '0' ) ) : 0 );
        $f_parts = explode( '.', $factor, 2 );
        $factor_million = absint( $f_parts[0] ) * 1000000 + ( isset( $f_parts[1] ) ? absint( str_pad( $f_parts[1], 6, '0' ) ) : 0 );
        if ( $factor_million < 1 ) {
            return new WP_Error( 'catalog_conversion_factor', 'ضریب تبدیل باید بزرگ‌تر از صفر باشد.' );
        }
        $base_milli = intdiv( ( $q_milli * $factor_million ) + 500000, 1000000 );
        return intdiv( $base_milli, 1000 ) . '.' . str_pad( (string) ( $base_milli % 1000 ), 3, '0', STR_PAD_LEFT );
    }

    /**
     * Resolve an active product by its primary or alternate barcode.
     */
    public static function find_product_by_barcode( $barcode ) {
        global $wpdb;
        $barcode = sanitize_text_field( (string) $barcode );
        if ( '' === $barcode || strlen( $barcode ) > 120 ) {
            return new WP_Error( 'catalog_barcode_invalid', 'بارکد معتبر نیست.' );
        }
        $products = WBSJ_ACC_Database::table( 'products' );
        $alternate = WBSJ_ACC_Database::table( 'product_barcodes' );
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT p.* FROM $products p LEFT JOIN $alternate b ON b.product_id=p.id WHERE p.status=%s AND (p.barcode=%s OR b.barcode=%s) ORDER BY (p.barcode=%s) DESC LIMIT 1",
            'active',
            $barcode,
            $barcode,
            $barcode
        ) );
    }

    private static function product_exists( $product_id ) {
        global $wpdb;
        return (bool) $wpdb->get_var( $wpdb->prepare(
            'SELECT id FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d AND status=%s',
            absint( $product_id ), 'active'
        ) );
    }

    private static function decimal_value( $value, $scale = 3 ) {
        $value = trim( (string) $value );
        $value = str_replace(
            array( '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹','٠','١','٢','٣','٤','٥','٦','٧','٨','٩','٬','٫',',' ),
            array( '0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9','','.','' ),
            $value
        );
        if ( ! preg_match( '/^\d+(?:\.\d{1,' . absint( $scale ) . '})?$/', $value ) ) {
            return false;
        }
        return number_format( (float) $value, $scale, '.', '' );
    }

    public static function save_category( $data ) {
        global $wpdb;
        $name = sanitize_text_field( $data['name'] ?? '' );
        $parent_id = absint( $data['parent_id'] ?? 0 );
        if ( '' === $name ) {
            return new WP_Error( 'catalog_category_name', 'نام دسته‌بندی الزامی است.' );
        }
        if ( $parent_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'product_categories' ) . ' WHERE id=%d AND status=%s', $parent_id, 'active' ) ) ) {
            return new WP_Error( 'catalog_category_parent', 'دسته‌بندی والد معتبر نیست.' );
        }
        $exists = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'product_categories' ) . ' WHERE name=%s AND parent_id=%d AND status=%s', $name, $parent_id, 'active' ) );
        if ( $exists ) {
            return new WP_Error( 'catalog_category_duplicate', 'این دسته‌بندی در همین سطح قبلاً ثبت شده است.' );
        }
        $ok = $wpdb->insert( WBSJ_ACC_Database::table( 'product_categories' ), array(
            'parent_id' => $parent_id,
            'name' => $name,
            'description' => sanitize_textarea_field( $data['description'] ?? '' ),
            'status' => 'active',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return new WP_Error( 'catalog_category_save', 'ثبت دسته‌بندی انجام نشد.' );
        }
        WBSJ_ACC_Services::log( 'product_category_created', 'product_category', $wpdb->insert_id, $name );
        return (int) $wpdb->insert_id;
    }

    public static function save_unit( $data ) {
        global $wpdb;
        $product_id = absint( $data['product_id'] ?? 0 );
        $unit_name = sanitize_text_field( $data['unit_name'] ?? '' );
        $factor = self::decimal_value( $data['factor_to_base'] ?? '', 6 );
        if ( ! self::product_exists( $product_id ) || '' === $unit_name || false === $factor || (float) $factor <= 0 ) {
            return new WP_Error( 'catalog_unit_invalid', 'کالا، نام واحد و ضریب تبدیل مثبت و معتبر الزامی است.' );
        }
        $base_unit = $wpdb->get_var( $wpdb->prepare( 'SELECT unit FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d', $product_id ) );
        if ( $unit_name === $base_unit ) {
            return new WP_Error( 'catalog_unit_base_duplicate', 'واحد پایه کالا از قبل تعریف شده و نیازی به ثبت مجدد ندارد.' );
        }
        $table = WBSJ_ACC_Database::table( 'product_units' );
        $id = absint( $data['unit_id'] ?? 0 );
        $record = array(
            'product_id' => $product_id,
            'unit_name' => $unit_name,
            'factor_to_base' => $factor,
            'is_purchase' => empty( $data['is_purchase'] ) ? 0 : 1,
            'is_sale' => empty( $data['is_sale'] ) ? 0 : 1,
            'status' => 'active',
        );
        if ( $id ) {
            $ok = $wpdb->update( $table, $record, array( 'id' => $id, 'product_id' => $product_id ) );
        } else {
            $record['created_at'] = self::now();
            $ok = $wpdb->insert( $table, $record );
        }
        if ( false === $ok ) {
            return new WP_Error( 'catalog_unit_save', 'ثبت واحد انجام نشد؛ ممکن است واحد تکراری باشد.' );
        }
        WBSJ_ACC_Services::log( 'product_unit_saved', 'product', $product_id, $unit_name . ' = ' . $factor . ' ' . $base_unit );
        return $id ? $id : (int) $wpdb->insert_id;
    }

    public static function save_barcode( $data ) {
        global $wpdb;
        $product_id = absint( $data['product_id'] ?? 0 );
        $barcode = sanitize_text_field( $data['barcode'] ?? '' );
        $type = strtoupper( sanitize_key( $data['barcode_type'] ?? 'EAN13' ) );
        $allowed_types = array( 'EAN13', 'EAN8', 'UPC', 'CODE128', 'QR', 'CUSTOM' );
        if ( ! self::product_exists( $product_id ) || '' === $barcode || strlen( $barcode ) > 120 || ! in_array( $type, $allowed_types, true ) ) {
            return new WP_Error( 'catalog_barcode_invalid', 'کالا و بارکد معتبر الزامی است.' );
        }
        $legacy_owner = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE barcode=%s AND id<>%d AND status=%s', $barcode, $product_id, 'active' ) );
        if ( $legacy_owner ) {
            return new WP_Error( 'catalog_barcode_legacy_duplicate', 'این بارکد در پرونده اصلی کالای دیگری ثبت شده است.' );
        }
        $existing = $wpdb->get_row( $wpdb->prepare( 'SELECT id,product_id FROM ' . WBSJ_ACC_Database::table( 'product_barcodes' ) . ' WHERE barcode=%s', $barcode ) );
        if ( $existing ) {
            return new WP_Error( 'catalog_barcode_duplicate', (int) $existing->product_id === $product_id ? 'این بارکد قبلاً برای همین کالا ثبت شده است.' : 'این بارکد متعلق به کالای دیگری است.' );
        }
        $is_primary = empty( $data['is_primary'] ) ? 0 : 1;
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        if ( $is_primary ) {
            $wpdb->update( WBSJ_ACC_Database::table( 'product_barcodes' ), array( 'is_primary' => 0 ), array( 'product_id' => $product_id ) );
            $wpdb->update( WBSJ_ACC_Database::table( 'products' ), array( 'barcode' => $barcode, 'updated_at' => self::now() ), array( 'id' => $product_id ) );
        }
        $ok = $wpdb->insert( WBSJ_ACC_Database::table( 'product_barcodes' ), array(
            'product_id' => $product_id,
            'barcode' => $barcode,
            'barcode_type' => $type,
            'is_primary' => $is_primary,
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'catalog_barcode_save', 'ثبت بارکد انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'product_barcode_added', 'product', $product_id, $barcode );
        return (int) $wpdb->insert_id;
    }

    public static function save_attributes( $product_id, $attributes ) {
        global $wpdb;
        $product_id = absint( $product_id );
        if ( ! self::product_exists( $product_id ) || ! is_array( $attributes ) ) {
            return new WP_Error( 'catalog_attributes_invalid', 'کالای انتخاب‌شده یا اطلاعات مشخصات فنی معتبر نیست.' );
        }
        $allowed = array(
            'power_watt' => 'توان (وات)',
            'voltage' => 'ولتاژ',
            'current_amp' => 'جریان (آمپر)',
            'color_temperature' => 'دمای رنگ (کلوین)',
            'light_color' => 'رنگ نور',
            'ip_rating' => 'درجه حفاظت IP',
            'cri' => 'شاخص نمود رنگ CRI',
            'beam_angle' => 'زاویه تابش',
            'dimmable' => 'قابلیت دیمر',
            'material' => 'جنس بدنه',
            'dimensions' => 'ابعاد',
            'weight' => 'وزن',
            'warranty_note' => 'توضیحات گارانتی',
        );
        $table = WBSJ_ACC_Database::table( 'product_attributes' );
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        foreach ( $allowed as $key => $label ) {
            $value = isset( $attributes[ $key ] ) && is_scalar( $attributes[ $key ] ) ? sanitize_text_field( (string) $attributes[ $key ] ) : '';
            $ok = $wpdb->query( $wpdb->prepare(
                "INSERT INTO $table (product_id,attribute_key,attribute_label,attribute_value,updated_by,updated_at) VALUES (%d,%s,%s,%s,%d,%s) ON DUPLICATE KEY UPDATE attribute_label=VALUES(attribute_label),attribute_value=VALUES(attribute_value),updated_by=VALUES(updated_by),updated_at=VALUES(updated_at)",
                $product_id, $key, $label, $value, get_current_user_id(), self::now()
            ) );
            if ( false === $ok ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'catalog_attributes_save', 'ذخیره مشخصات فنی کامل نشد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'product_attributes_updated', 'product', $product_id, 'مشخصات فنی کالا به‌روزرسانی شد.' );
        return true;
    }

    public static function save_serial( $data ) {
        global $wpdb;
        $product_id = absint( $data['product_id'] ?? 0 );
        $warehouse_id = absint( $data['warehouse_id'] ?? 0 );
        $serial = sanitize_text_field( $data['serial_no'] ?? '' );
        $months = min( 1200, max( 0, (int) ( $data['warranty_months'] ?? 0 ) ) );
        if ( ! array_key_exists( 'warranty_months', $data ) ) {
            $months = min( 1200, max( 0, (int) $wpdb->get_var( $wpdb->prepare( 'SELECT warranty_months FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d', $product_id ) ) ) );
        }
        $start = sanitize_text_field( $data['warranty_start'] ?? '' );
        $status = sanitize_key( $data['status'] ?? 'in_stock' );
        $allowed_status = array( 'in_stock', 'sold', 'returned', 'defective', 'void' );
        if ( ! self::product_exists( $product_id ) || '' === $serial || ! in_array( $status, $allowed_status, true ) ) {
            return new WP_Error( 'catalog_serial_invalid', 'کالا، شماره سریال و وضعیت معتبر الزامی است.' );
        }
        if ( $warehouse_id && ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . ' WHERE id=%d AND status=%s', $warehouse_id, 'active' ) ) ) {
            return new WP_Error( 'catalog_serial_warehouse', 'انبار انتخاب‌شده معتبر نیست.' );
        }
        $start_date = null;
        $end_date = null;
        if ( $start ) {
            $start_date = WBSJ_ACC_Reports::normalize_date( $start );
            if ( ! $start_date ) {
                return new WP_Error( 'catalog_serial_date', 'تاریخ شروع گارانتی معتبر نیست؛ تاریخ شمسی یا میلادی وارد کنید.' );
            }
            if ( $months > 0 ) {
                $date = new DateTimeImmutable( $start . ' 00:00:00' );
                $day = (int) $date->format( 'd' );
                $target_month = $date->modify( 'first day of this month' )->modify( '+' . $months . ' months' );
                $end_date = $target_month->setDate( (int) $target_month->format( 'Y' ), (int) $target_month->format( 'm' ), min( $day, (int) $target_month->format( 't' ) ) )->format( 'Y-m-d' );
            }
        }
        $ok = $wpdb->insert( WBSJ_ACC_Database::table( 'product_serials' ), array(
            'product_id' => $product_id,
            'warehouse_id' => $warehouse_id,
            'serial_no' => $serial,
            'status' => $status,
            'warranty_months' => $months,
            'warranty_start' => $start_date,
            'warranty_end' => $end_date,
            'notes' => sanitize_textarea_field( $data['notes'] ?? '' ),
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $ok ) {
            return new WP_Error( 'catalog_serial_save', 'ثبت شماره سریال انجام نشد؛ احتمالاً این سریال قبلاً ثبت شده است.' );
        }
        $serial_id = (int) $wpdb->insert_id;
        $event_ok = $wpdb->insert( WBSJ_ACC_Database::table( 'product_serial_events' ), array(
            'serial_id' => $serial_id,
            'event_type' => 'registered',
            'event_date' => $start_date ?: current_time( 'Y-m-d' ),
            'status_before' => '',
            'status_after' => $status,
            'notes' => 'ثبت دستی شماره سریال و اطلاعات گارانتی',
            'created_by' => get_current_user_id(),
            'created_at' => self::now(),
        ) );
        if ( ! $event_ok ) {
            $wpdb->delete( WBSJ_ACC_Database::table( 'product_serials' ), array( 'id' => $serial_id ) );
            return new WP_Error( 'catalog_serial_event', 'ثبت تاریخچه شماره سریال انجام نشد؛ عملیات لغو شد.' );
        }
        WBSJ_ACC_Services::log( 'product_serial_registered', 'product', $product_id, $serial );
        return $serial_id;
    }

    public static function update_serial_status( $serial_id, $status ) {
        global $wpdb;
        $serial_id = absint( $serial_id );
        $status = sanitize_key( $status );
        $allowed = array( 'in_stock', 'sold', 'returned', 'defective', 'void' );
        if ( ! $serial_id || ! in_array( $status, $allowed, true ) ) {
            return new WP_Error( 'catalog_serial_status_invalid', 'شناسه سریال یا وضعیت انتخاب‌شده معتبر نیست.' );
        }
        $table = WBSJ_ACC_Database::table( 'product_serials' );
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $serial = $wpdb->get_row( $wpdb->prepare( "SELECT id,product_id,serial_no,status FROM $table WHERE id=%d FOR UPDATE", $serial_id ) );
        if ( ! $serial ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'catalog_serial_missing', 'شماره سریال پیدا نشد.' );
        }
        if ( $serial->status !== $status ) {
            $updated = $wpdb->update( $table, array( 'status' => $status, 'updated_at' => self::now() ), array( 'id' => $serial_id ) );
            if ( false === $updated ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'catalog_serial_status_save', 'تغییر وضعیت سریال ذخیره نشد.' );
            }
            $event_ok = $wpdb->insert( WBSJ_ACC_Database::table( 'product_serial_events' ), array(
                'serial_id' => $serial_id,
                'event_type' => 'manual_status_change',
                'event_date' => current_time( 'Y-m-d' ),
                'status_before' => $serial->status,
                'status_after' => $status,
                'notes' => 'تغییر دستی وضعیت سریال',
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $event_ok ) {
                WBSJ_ACC_Database::rollback_transaction();
                return new WP_Error( 'catalog_serial_event', 'ثبت تاریخچه شماره سریال انجام نشد؛ تغییر وضعیت لغو شد.' );
            }
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'product_serial_status_changed', 'product', $serial->product_id, $serial->serial_no . ' → ' . $status );
        return true;
    }

    private static function bundle_reaches( $start_id, $target_id, $visited = array(), $depth = 0 ) {
        global $wpdb;
        if ( (int) $start_id === (int) $target_id ) {
            return true;
        }
        if ( $depth > 6 || in_array( (int) $start_id, $visited, true ) ) {
            return true;
        }
        $visited[] = (int) $start_id;
        $children = $wpdb->get_col( $wpdb->prepare(
            'SELECT component_product_id FROM ' . WBSJ_ACC_Database::table( 'product_bundle_items' ) . ' WHERE bundle_product_id=%d',
            absint( $start_id )
        ) );
        foreach ( (array) $children as $child_id ) {
            if ( self::bundle_reaches( (int) $child_id, $target_id, $visited, $depth + 1 ) ) {
                return true;
            }
        }
        return false;
    }

    public static function save_bundle_item( $data ) {
        global $wpdb;
        $bundle_id = absint( $data['bundle_product_id'] ?? 0 );
        $component_id = absint( $data['component_product_id'] ?? 0 );
        $quantity = self::decimal_value( $data['quantity'] ?? '', 3 );
        if ( ! self::product_exists( $bundle_id ) || ! self::product_exists( $component_id ) || $bundle_id === $component_id || false === $quantity || (float) $quantity <= 0 ) {
            return new WP_Error( 'catalog_bundle_invalid', 'کالای ترکیبی، جزء تشکیل‌دهنده و مقدار معتبر الزامی است.' );
        }
        $component = $wpdb->get_row( $wpdb->prepare( 'SELECT is_bundle,is_service FROM ' . WBSJ_ACC_Database::table( 'products' ) . ' WHERE id=%d', $component_id ) );
        if ( ! $component || $component->is_service ) {
            return new WP_Error( 'catalog_bundle_component', 'جزء تشکیل‌دهنده باید یک کالا یا بسته معتبر باشد؛ خدمات را نمی‌توان به‌عنوان جزء موجودی تعریف کرد.' );
        }
        if ( self::bundle_reaches( $component_id, $bundle_id ) ) {
            return new WP_Error( 'catalog_bundle_cycle', 'این ترکیب باعث ایجاد چرخه در ساختار بسته‌ها یا عمق بیش از حد می‌شود.' );
        }
        $transaction = WBSJ_ACC_Database::begin_transaction();
        if ( is_wp_error( $transaction ) ) {
            return $transaction;
        }
        $wpdb->update( WBSJ_ACC_Database::table( 'products' ), array( 'is_bundle' => 1, 'track_stock' => 0, 'updated_at' => self::now() ), array( 'id' => $bundle_id ) );
        $table = WBSJ_ACC_Database::table( 'product_bundle_items' );
        $existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $table WHERE bundle_product_id=%d AND component_product_id=%d", $bundle_id, $component_id ) );
        if ( $existing ) {
            $ok = $wpdb->update( $table, array( 'quantity' => $quantity ), array( 'id' => $existing ) );
        } else {
            $ok = $wpdb->insert( $table, array(
                'bundle_product_id' => $bundle_id,
                'component_product_id' => $component_id,
                'quantity' => $quantity,
                'created_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
        }
        if ( false === $ok ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'catalog_bundle_save', 'ثبت جزء کالا انجام نشد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'product_bundle_component_saved', 'product', $bundle_id, 'جزء کالا #' . $component_id . ' × ' . $quantity );
        return true;
    }

    public static function record_price_history( $product_id, $old_prices, $new_prices, $source = 'manual' ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'product_price_history' );
        $types = array( 'purchase_price', 'partner_price', 'wholesale_price', 'sale_price' );
        foreach ( $types as $type ) {
            $old = isset( $old_prices[ $type ] ) ? absint( $old_prices[ $type ] ) : 0;
            $new = isset( $new_prices[ $type ] ) ? absint( $new_prices[ $type ] ) : 0;
            if ( $old === $new ) {
                continue;
            }
            $inserted = $wpdb->insert( $table, array(
                'product_id' => absint( $product_id ),
                'price_type' => $type,
                'old_price' => $old,
                'new_price' => $new,
                'source' => sanitize_key( $source ),
                'changed_by' => get_current_user_id(),
                'created_at' => self::now(),
            ) );
            if ( ! $inserted ) {
                return new WP_Error( 'catalog_price_history_write', 'ثبت تاریخچه تغییر قیمت انجام نشد.' );
            }
        }
        return true;
    }

    public static function bundle_capacity( $bundle_id, $warehouse_id ) {
        global $wpdb;
        $items = $wpdb->get_results( $wpdb->prepare( 'SELECT component_product_id,quantity FROM ' . WBSJ_ACC_Database::table( 'product_bundle_items' ) . ' WHERE bundle_product_id=%d', absint( $bundle_id ) ) );
        if ( empty( $items ) ) {
            return 0;
        }
        $capacity = null;
        foreach ( $items as $item ) {
            $physical = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT quantity FROM ' . WBSJ_ACC_Database::table( 'stock' ) . ' WHERE warehouse_id=%d AND product_id=%d', absint( $warehouse_id ), absint( $item->component_product_id ) ) );
            $reserved = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(quantity_milli-fulfilled_milli),0)/1000 FROM " . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE warehouse_id=%d AND product_id=%d AND status='active' AND (expires_at IS NULL OR expires_at >= %s)", absint( $warehouse_id ), absint( $item->component_product_id ), current_time( 'Y-m-d' ) ) );
            $component_capacity = floor( max( 0, $physical - $reserved ) / (float) $item->quantity * 1000 ) / 1000;
            $capacity = null === $capacity ? $component_capacity : min( $capacity, $component_capacity );
        }
        return null === $capacity ? 0 : $capacity;
    }
}
