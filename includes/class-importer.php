<?php

defined( 'ABSPATH' ) || exit;

/**
 * Product import and export tools for WBSJ ACC.
 */
final class WBSJ_ACC_Importer {
    const MAX_FILE_SIZE = 15728640;
    const PREVIEW_TTL = 1800;

    public static function fields() {
        return array(
            'sku'              => 'کد کالا',
            'barcode'          => 'بارکد',
            'name'             => 'شرح / نام کالا',
            'alt_name'         => 'شرح دوم',
            'category'         => 'دسته‌بندی',
            'brand'            => 'برند',
            'model'            => 'مدل',
            'notes'            => 'ملاحظات',
            'image'            => 'مسیر تصویر (وارد نمی‌شود)',
            'unit'             => 'واحد اندازه‌گیری',
            'purchase_price'   => 'قیمت خرید',
            'partner_price'    => 'قیمت همکار',
            'wholesale_price'  => 'قیمت عمده',
            'sale_price'       => 'قیمت فروش / مبلغ واحد',
            'min_stock'        => 'حداقل موجودی',
            'opening_stock'    => 'موجودی اولیه',
            'unlimited_stock'  => 'موجودی نامحدود',
            'tax_item_id'      => 'شناسه کالا/خدماتی مالیاتی',
            'tax_percent'      => 'درصد مالیات',
            'last_price_update'=> 'آخرین تغییر قیمت',
        );
    }

    public static function create_preview( $file ) {
        if ( empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new WP_Error( 'import_file_missing', 'فایل معتبر برای بارگذاری دریافت نشد.' );
        }
        if ( ! empty( $file['size'] ) && (int) $file['size'] > self::MAX_FILE_SIZE ) {
            return new WP_Error( 'import_file_too_large', 'حجم فایل نباید بیشتر از ۱۵ مگابایت باشد.' );
        }

        $filename = sanitize_file_name( $file['name'] ?? '' );
        $extension = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
        if ( ! in_array( $extension, array( 'csv', 'xls', 'xlsx' ), true ) ) {
            return new WP_Error( 'import_file_type', 'فرمت فایل باید CSV، XLS یا XLSX باشد.' );
        }

        $signature = file_get_contents( $file['tmp_name'], false, null, 0, 8 );
        if ( 'xlsx' === $extension && 0 !== strpos( (string) $signature, "PK\x03\x04" ) ) {
            return new WP_Error( 'import_xlsx_signature', 'ساختار فایل XLSX معتبر نیست.' );
        }
        if ( 'xls' === $extension && 0 !== strpos( (string) $signature, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1" ) ) {
            return new WP_Error( 'import_xls_signature', 'ساختار فایل XLS معتبر نیست.' );
        }

        $rows = self::read_file( $file['tmp_name'], $extension );
        if ( is_wp_error( $rows ) ) {
            return $rows;
        }
        if ( count( $rows ) < 2 ) {
            return new WP_Error( 'import_empty_file', 'فایل باید حداقل یک ردیف عنوان و یک ردیف اطلاعات داشته باشد.' );
        }

        $headers = array_map( array( __CLASS__, 'clean_cell' ), array_shift( $rows ) );
        while ( ! empty( $headers ) && '' === trim( (string) end( $headers ) ) ) {
            array_pop( $headers );
        }
        if ( empty( $headers ) ) {
            return new WP_Error( 'import_headers_missing', 'عنوان ستون‌ها در ردیف اول فایل پیدا نشد.' );
        }

        $clean_rows = array();
        foreach ( $rows as $row ) {
            $row = array_slice( (array) $row, 0, count( $headers ) );
            $non_empty = false;
            foreach ( $row as $value ) {
                if ( '' !== trim( (string) $value ) ) {
                    $non_empty = true;
                    break;
                }
            }
            if ( $non_empty ) {
                $clean_rows[] = array_values( $row );
            }
        }
        if ( empty( $clean_rows ) ) {
            return new WP_Error( 'import_no_data', 'هیچ ردیف اطلاعاتی در فایل پیدا نشد.' );
        }
        if ( count( $clean_rows ) > 10000 ) {
            return new WP_Error( 'import_too_many_rows', 'در هر نوبت حداکثر ۱۰٬۰۰۰ ردیف قابل ورود است.' );
        }

        $token = wp_generate_password( 32, false, false );
        $preview = array(
            'user_id' => get_current_user_id(),
            'file_name' => $filename,
            'headers' => $headers,
            'rows' => $clean_rows,
            'mapping' => self::detect_mapping( $headers ),
            'created_at' => time(),
        );
        set_transient( self::transient_key( $token ), $preview, self::PREVIEW_TTL );

        return array(
            'token' => $token,
            'headers' => $headers,
            'row_count' => count( $clean_rows ),
            'file_name' => $filename,
            'mapping' => $preview['mapping'],
        );
    }

    public static function get_preview( $token ) {
        $preview = get_transient( self::transient_key( $token ) );
        if ( ! is_array( $preview ) || empty( $preview['user_id'] ) || (int) $preview['user_id'] !== get_current_user_id() ) {
            return false;
        }
        return $preview;
    }

    public static function delete_preview( $token ) {
        delete_transient( self::transient_key( $token ) );
    }

    private static function transient_key( $token ) {
        return 'wbsj_acc_import_' . preg_replace( '/[^a-zA-Z0-9]/', '', (string) $token );
    }

    private static function read_file( $path, $extension ) {
        if ( class_exists( '\\PhpOffice\\PhpSpreadsheet\\IOFactory' ) ) {
            try {
                $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile( $path );
                $reader->setReadDataOnly( true );
                $spreadsheet = $reader->load( $path );
                $rows = $spreadsheet->getActiveSheet()->toArray( null, true, true, false );
                $spreadsheet->disconnectWorksheets();
                return $rows;
            } catch ( Exception $exception ) {
                return new WP_Error( 'import_spreadsheet_read', 'خواندن فایل صفحه‌گسترده انجام نشد. ساختار فایل را بررسی کنید.' );
            }
        }

        if ( 'csv' === $extension ) {
            return self::read_csv( $path );
        }
        if ( 'xlsx' === $extension ) {
            return self::read_xlsx( $path );
        }
        return self::read_legacy_xls( $path );
    }

    private static function read_csv( $path ) {
        $contents = file_get_contents( $path );
        if ( false === $contents ) {
            return new WP_Error( 'import_csv_read', 'خواندن فایل CSV ممکن نشد.' );
        }
        if ( 0 === strpos( $contents, "\xFF\xFE" ) ) {
            $contents = function_exists( 'iconv' ) ? iconv( 'UTF-16LE', 'UTF-8//IGNORE', substr( $contents, 2 ) ) : false;
        } elseif ( 0 === strpos( $contents, "\xFE\xFF" ) ) {
            $contents = function_exists( 'iconv' ) ? iconv( 'UTF-16BE', 'UTF-8//IGNORE', substr( $contents, 2 ) ) : false;
        } elseif ( 0 === strpos( $contents, "\xEF\xBB\xBF" ) ) {
            $contents = substr( $contents, 3 );
        } elseif ( ! preg_match( '//u', $contents ) && function_exists( 'iconv' ) ) {
            $converted = @iconv( 'Windows-1256', 'UTF-8//IGNORE', $contents );
            if ( false !== $converted ) {
                $contents = $converted;
            }
        }
        if ( ! is_string( $contents ) ) {
            return new WP_Error( 'import_csv_encoding', 'تبدیل کدگذاری فایل CSV انجام نشد. فایل را با UTF-8 ذخیره کنید.' );
        }

        $first_line = strtok( $contents, "\r\n" );
        if ( 0 === strpos( trim( (string) $first_line ), 'sep=' ) ) {
            $declared = substr( trim( $first_line ), 4, 1 );
            $contents = substr( $contents, strlen( $first_line ) );
            $delimiter = in_array( $declared, array( ',', ';', "\t", '|' ), true ) ? $declared : ';';
        } else {
            $counts = array(
                ';' => substr_count( (string) $first_line, ';' ),
                ',' => substr_count( (string) $first_line, ',' ),
                "\t" => substr_count( (string) $first_line, "\t" ),
                '|' => substr_count( (string) $first_line, '|' ),
            );
            arsort( $counts );
            $delimiter = key( $counts );
            if ( empty( $counts[ $delimiter ] ) ) {
                $delimiter = ',';
            }
        }

        $stream = fopen( 'php://temp', 'r+' );
        fwrite( $stream, $contents );
        rewind( $stream );
        $rows = array();
        while ( ( $row = fgetcsv( $stream, 0, $delimiter, '"', '\\' ) ) !== false ) {
            $rows[] = $row;
        }
        fclose( $stream );
        return $rows;
    }

    private static function read_xlsx( $path ) {
        $zip = self::open_zip( $path );
        if ( is_wp_error( $zip ) ) {
            return $zip;
        }
        $workbook_xml = self::zip_get( $zip, 'xl/workbook.xml' );
        $rels_xml = self::zip_get( $zip, 'xl/_rels/workbook.xml.rels' );
        if ( ! is_string( $workbook_xml ) || ! is_string( $rels_xml ) ) {
            self::close_zip( $zip );
            return new WP_Error( 'import_xlsx_structure', 'ساختار فایل XLSX استاندارد نیست.' );
        }

        $sheet_id = '';
        if ( preg_match( '/<sheet\b([^>]*)\/?\s*>/i', $workbook_xml, $sheet_match ) ) {
            $sheet_attrs = self::xml_attributes( $sheet_match[1] );
            foreach ( $sheet_attrs as $key => $value ) {
                if ( 'id' === strtolower( substr( $key, strrpos( $key, ':' ) !== false ? strrpos( $key, ':' ) + 1 : 0 ) ) ) {
                    $sheet_id = $value;
                    break;
                }
            }
        }
        $target = '';
        if ( $sheet_id && preg_match_all( '/<Relationship\b([^>]*)\/?\s*>/i', $rels_xml, $relationship_matches ) ) {
            foreach ( $relationship_matches[1] as $attributes_text ) {
                $attrs = self::xml_attributes( $attributes_text );
                if ( isset( $attrs['Id'] ) && $attrs['Id'] === $sheet_id && isset( $attrs['Target'] ) ) {
                    $target = $attrs['Target'];
                    break;
                }
            }
        }
        if ( '' === $target ) {
            $target = 'worksheets/sheet1.xml';
        }
        $target = ltrim( str_replace( '\\', '/', $target ), '/' );
        if ( 0 !== strpos( $target, 'xl/' ) ) {
            $target = 'xl/' . $target;
        }
        $target = preg_replace( '#(^|/)\./#', '$1', $target );
        $sheet_xml = self::zip_get( $zip, $target );
        $shared_xml = self::zip_get( $zip, 'xl/sharedStrings.xml' );
        self::close_zip( $zip );
        if ( ! is_string( $sheet_xml ) ) {
            return new WP_Error( 'import_xlsx_sheet', 'برگه اصلی فایل XLSX خوانده نشد.' );
        }

        $shared = array();
        if ( is_string( $shared_xml ) && preg_match_all( '/<si\b[^>]*>(.*?)<\/si>/si', $shared_xml, $si_matches ) ) {
            foreach ( $si_matches[1] as $si ) {
                $text = '';
                if ( preg_match_all( '/<t(?:\s[^>]*)?>(.*?)<\/t>/si', $si, $t_matches ) ) {
                    foreach ( $t_matches[1] as $part ) {
                        $text .= self::xml_text( $part );
                    }
                }
                $shared[] = $text;
            }
        }

        $rows = array();
        if ( preg_match_all( '/<row\b([^>]*)>(.*?)<\/row>/si', $sheet_xml, $row_matches, PREG_SET_ORDER ) ) {
            foreach ( $row_matches as $row_match ) {
                $row = array();
                if ( preg_match_all( '/<c\b([^>]*?)(?<!\/)>(.*?)<\/c>/si', $row_match[2], $cell_matches, PREG_SET_ORDER ) ) {
                    foreach ( $cell_matches as $cell_match ) {
                        $attrs = self::xml_attributes( $cell_match[1] );
                        $reference = $attrs['r'] ?? '';
                        if ( ! preg_match( '/^([A-Z]+)/i', $reference, $column_match ) ) {
                            continue;
                        }
                        $column_index = self::column_index( strtoupper( $column_match[1] ) );
                        $type = $attrs['t'] ?? '';
                        $value = '';
                        if ( 'inlineStr' === $type ) {
                            if ( preg_match_all( '/<t(?:\s[^>]*)?>(.*?)<\/t>/si', $cell_match[2], $inline_matches ) ) {
                                foreach ( $inline_matches[1] as $part ) {
                                    $value .= self::xml_text( $part );
                                }
                            }
                        } elseif ( preg_match( '/<v(?:\s[^>]*)?>(.*?)<\/v>/si', $cell_match[2], $value_match ) ) {
                            $value = self::xml_text( $value_match[1] );
                            if ( 's' === $type ) {
                                $index = (int) $value;
                                $value = isset( $shared[ $index ] ) ? $shared[ $index ] : '';
                            } elseif ( 'b' === $type ) {
                                $value = ( '1' === $value ) ? '1' : '0';
                            }
                        }
                        $row[ $column_index ] = $value;
                    }
                }
                if ( ! empty( $row ) ) {
                    ksort( $row );
                    $max = max( array_keys( $row ) );
                    $dense = array_fill( 0, $max + 1, '' );
                    foreach ( $row as $index => $value ) {
                        $dense[ $index ] = $value;
                    }
                    $rows[] = $dense;
                } else {
                    $rows[] = array();
                }
            }
        }
        return $rows;
    }

    private static function read_legacy_xls( $path ) {
        $binary = self::office_binary();
        if ( $binary && function_exists( 'proc_open' ) ) {
            $directory = trailingslashit( get_temp_dir() ) . 'wbsj-acc-xls-' . wp_generate_password( 12, false, false );
            if ( ! wp_mkdir_p( $directory ) ) {
                return new WP_Error( 'import_xls_temp', 'ساخت پوشه موقت برای تبدیل فایل XLS انجام نشد.' );
            }
            $source = trailingslashit( $directory ) . 'inventory.xls';
            $target = trailingslashit( $directory ) . 'inventory.xlsx';
            if ( ! copy( $path, $source ) ) {
                self::remove_directory( $directory );
                return new WP_Error( 'import_xls_copy', 'کپی موقت فایل XLS انجام نشد.' );
            }
            $command = array( $binary, '--headless', '--convert-to', 'xlsx', '--outdir', $directory, $source );
            $descriptors = array(
                0 => array( 'pipe', 'r' ),
                1 => array( 'pipe', 'w' ),
                2 => array( 'pipe', 'w' ),
            );
            $process = @proc_open( $command, $descriptors, $pipes, $directory, null, array( 'bypass_shell' => true ) );
            if ( is_resource( $process ) ) {
                fclose( $pipes[0] );
                stream_get_contents( $pipes[1] );
                fclose( $pipes[1] );
                stream_get_contents( $pipes[2] );
                fclose( $pipes[2] );
                proc_close( $process );
            }
            if ( is_file( $target ) ) {
                $rows = self::read_xlsx( $target );
                self::remove_directory( $directory );
                return $rows;
            }
            self::remove_directory( $directory );
        }
        return new WP_Error( 'import_xls_reader_missing', 'برای خواندن فایل قدیمی XLS، کتابخانه PhpSpreadsheet یا LibreOffice روی سرور لازم است. در غیر این صورت فایل را با Excel به XLSX یا CSV UTF-8 تبدیل کنید.' );
    }

    private static function office_binary() {
        foreach ( array( '/usr/bin/libreoffice', '/usr/bin/soffice', '/usr/local/bin/libreoffice', '/usr/local/bin/soffice' ) as $binary ) {
            if ( is_file( $binary ) && is_executable( $binary ) ) {
                return $binary;
            }
        }
        return '';
    }

    private static function remove_directory( $directory ) {
        if ( ! is_dir( $directory ) ) {
            return;
        }
        $files = glob( trailingslashit( $directory ) . '*' );
        if ( is_array( $files ) ) {
            foreach ( $files as $file ) {
                if ( is_file( $file ) ) {
                    @unlink( $file );
                }
            }
        }
        @rmdir( $directory );
    }

    private static function open_zip( $path ) {
        if ( class_exists( 'ZipArchive' ) ) {
            $zip = new ZipArchive();
            if ( true === $zip->open( $path ) ) {
                return array( 'type' => 'ziparchive', 'object' => $zip );
            }
        }
        if ( ! class_exists( 'PclZip' ) && defined( 'ABSPATH' ) && is_file( ABSPATH . 'wp-admin/includes/class-pclzip.php' ) ) {
            require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';
        }
        if ( class_exists( 'PclZip' ) ) {
            return array( 'type' => 'pclzip', 'object' => new PclZip( $path ) );
        }
        return new WP_Error( 'import_zip_unavailable', 'امکان بازکردن فایل XLSX در این سرور فراهم نیست. افزونه Zip PHP یا ابزار PclZip وردپرس لازم است.' );
    }

    private static function zip_get( $zip, $name ) {
        if ( 'ziparchive' === $zip['type'] ) {
            $value = $zip['object']->getFromName( $name );
            return false === $value ? null : $value;
        }
        $result = $zip['object']->extract( PCLZIP_OPT_BY_NAME, $name, PCLZIP_OPT_EXTRACT_AS_STRING );
        if ( is_array( $result ) && ! empty( $result[0]['content'] ) ) {
            return $result[0]['content'];
        }
        if ( is_array( $result ) && isset( $result[0]['content'] ) ) {
            return $result[0]['content'];
        }
        return null;
    }

    private static function close_zip( $zip ) {
        if ( is_array( $zip ) && 'ziparchive' === $zip['type'] ) {
            $zip['object']->close();
        }
    }

    private static function xml_attributes( $text ) {
        $attributes = array();
        if ( preg_match_all( '/([a-zA-Z_:][a-zA-Z0-9_.:-]*)\s*=\s*(["\'])(.*?)\2/s', $text, $matches, PREG_SET_ORDER ) ) {
            foreach ( $matches as $match ) {
                $attributes[ $match[1] ] = self::xml_text( $match[3] );
            }
        }
        return $attributes;
    }

    private static function xml_text( $text ) {
        return html_entity_decode( strip_tags( (string) $text ), ENT_QUOTES | ENT_XML1, 'UTF-8' );
    }

    private static function column_index( $letters ) {
        $index = 0;
        $length = strlen( $letters );
        for ( $i = 0; $i < $length; $i++ ) {
            $index = ( $index * 26 ) + ( ord( $letters[ $i ] ) - 64 );
        }
        return $index - 1;
    }

    public static function clean_cell( $value ) {
        if ( is_bool( $value ) ) {
            return $value ? '1' : '0';
        }
        if ( null === $value ) {
            return '';
        }
        if ( is_float( $value ) && floor( $value ) === $value ) {
            return sprintf( '%.0f', $value );
        }
        return trim( str_replace( array( "\xC2\xA0", "\xEF\xBB\xBF" ), array( ' ', '' ), (string) $value ) );
    }

    private static function normalize_header( $value ) {
        $value = self::clean_cell( $value );
        $value = str_replace( array( 'ي', 'ك', 'ۀ', 'ة' ), array( 'ی', 'ک', 'ه', 'ه' ), $value );
        $value = strtolower( $value );
        $value = preg_replace( '/[\s\x{200c}\x{200f}\x{200e}_\-\/\\()\[\]،,:؛]+/u', '', $value );
        return $value;
    }

    public static function detect_mapping( $headers ) {
        $aliases = array(
            'sku' => array( 'کد', 'کد کالا', 'کد محصول', 'کدکالا', 'sku', 'product code', 'item code' ),
            'barcode' => array( 'بارکد', 'barcode', 'ean', 'upc' ),
            'name' => array( 'شرح', 'نام', 'نام کالا', 'نام محصول', 'شرح کالا', 'product name', 'name', 'title' ),
            'alt_name' => array( 'شرح 2', 'شرح دوم', 'نام دوم', 'عنوان دوم', 'alt name' ),
            'category' => array( 'دسته بندی', 'گروه کالا', 'گروه', 'category' ),
            'brand' => array( 'برند', 'brand' ),
            'model' => array( 'مدل', 'model' ),
            'notes' => array( 'ملاحظات', 'توضیحات', 'شرح کامل', 'description', 'notes', 'note' ),
            'image' => array( 'تصویر', 'عکس', 'image', 'image path', 'photo' ),
            'unit' => array( 'واحد', 'واحد اندازه گیری', 'واحد سنجش', 'unit' ),
            'purchase_price' => array( 'قیمت خرید', 'بهای خرید', 'خرید', 'purchase price', 'buy price' ),
            'partner_price' => array( 'قیمت همکار', 'قیمت همکاری', 'همکار', 'partner price' ),
            'wholesale_price' => array( 'قیمت عمده', 'عمده', 'wholesale price' ),
            'sale_price' => array( 'مبلغ واحد', 'قیمت فروش', 'قیمت واحد', 'فروش', 'sale price', 'unit price', 'price' ),
            'min_stock' => array( 'حداقل موجودی', 'حداقل انبار', 'نقطه سفارش', 'minimum stock', 'min stock' ),
            'opening_stock' => array( 'موجودی', 'موجودی اولیه', 'تعداد موجودی', 'stock', 'quantity', 'qty', 'opening stock' ),
            'unlimited_stock' => array( 'موجودی نامحدود', 'نامحدود', 'بدون کنترل موجودی', 'unlimited stock' ),
            'tax_item_id' => array( 'شناسه کالا/خدماتی سامانه مودیان', 'شناسه کالا خدماتی سامانه مودیان', 'شناسه مالیاتی', 'شناسه کالا مالیاتی', 'tax item id' ),
            'tax_percent' => array( 'درصد مالیات', 'نرخ مالیات', 'مالیات', 'tax percent', 'tax rate' ),
            'last_price_update' => array( 'آخرین تغییر قیمت', 'تاریخ آخرین تغییر قیمت', 'last price update' ),
        );
        $normalized = array();
        foreach ( $headers as $index => $header ) {
            $normalized[ self::normalize_header( $header ) ] = (int) $index;
        }
        $mapping = array();
        foreach ( $aliases as $field => $names ) {
            $mapping[ $field ] = -1;
            foreach ( $names as $alias ) {
                $key = self::normalize_header( $alias );
                if ( isset( $normalized[ $key ] ) ) {
                    $mapping[ $field ] = $normalized[ $key ];
                    break;
                }
            }
        }
        return $mapping;
    }

    public static function analyze_preview( $preview, $mapping ) {
        $valid = 0;
        $invalid = 0;
        $existing = 0;
        $errors = array();
        $seen = array();
        foreach ( $preview['rows'] as $index => $raw_row ) {
            $row = self::mapped_row( $raw_row, $mapping );
            $normalized = self::normalize_product_row( $row );
            if ( is_wp_error( $normalized ) ) {
                $invalid++;
                if ( count( $errors ) < 8 ) {
                    $errors[] = array( 'row' => $index + 2, 'message' => $normalized->get_error_message() );
                }
                continue;
            }
            $keys = array();
            if ( '' !== $normalized['sku'] ) { $keys[] = 'sku:' . self::normalize_key( $normalized['sku'] ); }
            if ( '' !== $normalized['barcode'] ) { $keys[] = 'barcode:' . self::normalize_key( $normalized['barcode'] ); }
            $duplicate_in_file = false;
            foreach ( $keys as $key ) { if ( isset( $seen[ $key ] ) ) { $duplicate_in_file = true; break; } }
            if ( $duplicate_in_file ) {
                $invalid++;
                if ( count( $errors ) < 8 ) {
                    $errors[] = array( 'row' => $index + 2, 'message' => 'کد یا بارکد این ردیف در خود فایل تکراری است.' );
                }
                continue;
            }
            foreach ( $keys as $key ) { $seen[ $key ] = true; }
            $match = self::find_existing( $normalized );
            if ( is_wp_error( $match ) ) {
                $invalid++;
                if ( count( $errors ) < 8 ) {
                    $errors[] = array( 'row' => $index + 2, 'message' => $match->get_error_message() );
                }
                continue;
            }
            $valid++;
            if ( $match ) {
                $existing++;
            }
        }
        return array( 'valid' => $valid, 'invalid' => $invalid, 'existing' => $existing, 'errors' => $errors );
    }

    public static function import( $preview, $mapping, $options ) {
        global $wpdb;
        $warehouse_id = absint( $options['warehouse_id'] ?? 0 );
        $duplicate_policy = in_array( $options['duplicate_policy'] ?? 'skip', array( 'skip', 'update' ), true ) ? $options['duplicate_policy'] : 'skip';
        $stock_mode = in_array( $options['stock_mode'] ?? 'set', array( 'set', 'add', 'ignore' ), true ) ? $options['stock_mode'] : 'set';
        if ( ! $warehouse_id || ! $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE id = %d AND status = 'active'", $warehouse_id ) ) ) {
            return new WP_Error( 'import_warehouse_invalid', 'برای ورود موجودی، یک انبار فعال انتخاب کنید.' );
        }

        $summary = array(
            'total' => count( $preview['rows'] ),
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => array(),
            'warnings' => array(),
        );
        $seen = array();
        $product_table = WBSJ_ACC_Database::table( 'products' );
        $stock_table = WBSJ_ACC_Database::table( 'stock' );
        $movement_table = WBSJ_ACC_Database::table( 'stock_movements' );
        $batch_table = WBSJ_ACC_Database::table( 'import_batches' );

        $transaction = WBSJ_ACC_Database::begin_transaction();

        if ( is_wp_error( $transaction ) ) {

            return $transaction;

        }
        $batch_inserted = $wpdb->insert( $batch_table, array(
            'file_name' => sanitize_file_name( $preview['file_name'] ),
            'warehouse_id' => $warehouse_id,
            'duplicate_policy' => $duplicate_policy,
            'stock_mode' => $stock_mode,
            'total_rows' => $summary['total'],
            'created_by' => get_current_user_id(),
            'created_at' => current_time( 'mysql' ),
        ) );
        if ( ! $batch_inserted ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'import_batch_failed', 'ثبت سابقه عملیات ورود اطلاعات انجام نشد.' );
        }
        $batch_id = (int) $wpdb->insert_id;

        foreach ( $preview['rows'] as $index => $raw_row ) {
            $row_number = $index + 2;
            $mapped = self::mapped_row( $raw_row, $mapping );
            $product = self::normalize_product_row( $mapped );
            if ( is_wp_error( $product ) ) {
                $summary['skipped']++;
                $summary['errors'][] = array( 'row' => $row_number, 'message' => $product->get_error_message() );
                continue;
            }

            $duplicate_keys = array();
            if ( '' !== $product['sku'] ) { $duplicate_keys[] = 'sku:' . self::normalize_key( $product['sku'] ); }
            if ( '' !== $product['barcode'] ) { $duplicate_keys[] = 'barcode:' . self::normalize_key( $product['barcode'] ); }
            $duplicate_in_file = false;
            foreach ( $duplicate_keys as $duplicate_key ) { if ( isset( $seen[ $duplicate_key ] ) ) { $duplicate_in_file = true; break; } }
            if ( $duplicate_in_file ) {
                $summary['skipped']++;
                $summary['errors'][] = array( 'row' => $row_number, 'message' => 'کد یا بارکد این ردیف در فایل تکراری است.' );
                continue;
            }
            foreach ( $duplicate_keys as $duplicate_key ) { $seen[ $duplicate_key ] = true; }

            $existing = self::find_existing( $product );
            if ( is_wp_error( $existing ) ) {
                $summary['skipped']++;
                $summary['errors'][] = array( 'row' => $row_number, 'message' => $existing->get_error_message() );
                continue;
            }
            if ( $existing && 'skip' === $duplicate_policy ) {
                $summary['skipped']++;
                continue;
            }
            if ( ! WBSJ_ACC_Database::can_view_purchase_price() ) {
                $product['purchase_price'] = $existing ? (int) $existing->purchase_price : 0;
            }

            $record = self::product_record( $product, (bool) $existing );
            if ( $existing ) {
                $updated = $wpdb->update( $product_table, $record, array( 'id' => (int) $existing->id ) );
                if ( false === $updated ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'import_product_update_failed', 'خطای پایگاه داده هنگام به‌روزرسانی یکی از کالاها رخ داد؛ کل عملیات لغو شد.' );
                }
                $product_id = (int) $existing->id;
                $summary['updated']++;
            } else {
                $record['status'] = 'active';
                $record['created_at'] = current_time( 'mysql' );
                $inserted = $wpdb->insert( $product_table, $record );
                if ( ! $inserted ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return new WP_Error( 'import_product_insert_failed', 'ثبت یکی از کالاها در پایگاه داده انجام نشد؛ کل عملیات لغو شد.' );
                }
                $product_id = (int) $wpdb->insert_id;
                $summary['created']++;
            }

            if ( class_exists( 'WBSJ_ACC_Product_Catalog' ) ) {
                $old_price_values = $existing ? array(
                    'purchase_price' => $existing->purchase_price,
                    'partner_price' => $existing->partner_price,
                    'wholesale_price' => $existing->wholesale_price,
                    'sale_price' => $existing->sale_price,
                ) : array();
                $new_price_values = $existing ? array_merge( (array) $existing, $record ) : $record;
                $history_result = WBSJ_ACC_Product_Catalog::record_price_history( $product_id, $old_price_values, $new_price_values, 'import' );
                if ( is_wp_error( $history_result ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return $history_result;
                }
            }

            if ( ! empty( $product['image_path'] ) ) {
                $summary['warnings'][] = array( 'row' => $row_number, 'message' => 'مسیر تصویر از فایل منبع وارد نشد؛ تصویر باید در رسانه‌های وردپرس بارگذاری شود.' );
            }

            $is_unlimited = null !== $product['unlimited_stock'] ? (bool) $product['unlimited_stock'] : ( $existing ? ( ! empty( $existing->unlimited_stock ) || empty( $existing->track_stock ) ) : false );
            if ( 'ignore' !== $stock_mode && null !== $product['opening_stock'] && ! $is_unlimited ) {
                $stock_result = self::apply_import_stock( $product_id, $warehouse_id, $product, $stock_mode, $batch_id, $stock_table, $movement_table );
                if ( is_wp_error( $stock_result ) ) {
                    WBSJ_ACC_Database::rollback_transaction();
                    return $stock_result;
                }
            }
        }

        $summary['error_count'] = count( $summary['errors'] );
        $summary['warning_count'] = count( $summary['warnings'] );
        $updated_batch = $wpdb->update( $batch_table, array(
            'created_rows' => $summary['created'],
            'updated_rows' => $summary['updated'],
            'skipped_rows' => $summary['skipped'],
            'error_rows' => $summary['error_count'],
            'details' => wp_json_encode( $summary, JSON_UNESCAPED_UNICODE ),
        ), array( 'id' => $batch_id ) );
        if ( false === $updated_batch ) {
            WBSJ_ACC_Database::rollback_transaction();
            return new WP_Error( 'import_summary_failed', 'ذخیره گزارش عملیات ورود اطلاعات انجام نشد؛ عملیات لغو شد.' );
        }
        $committed = WBSJ_ACC_Database::commit_transaction();
        if ( is_wp_error( $committed ) ) {
            return $committed;
        }
        WBSJ_ACC_Services::log( 'products_imported', 'import_batch', $batch_id, 'ایجاد: ' . $summary['created'] . '، ویرایش: ' . $summary['updated'] . '، ردشده: ' . $summary['skipped'] );
        return array( 'batch_id' => $batch_id, 'summary' => $summary );
    }

    private static function mapped_row( $raw_row, $mapping ) {
        $mapped = array();
        foreach ( self::fields() as $field => $label ) {
            $index = isset( $mapping[ $field ] ) ? (int) $mapping[ $field ] : -1;
            $mapped[ $field ] = ( $index >= 0 && array_key_exists( $index, $raw_row ) ) ? self::clean_cell( $raw_row[ $index ] ) : '';
        }
        return $mapped;
    }

    private static function normalize_product_row( $row ) {
        $name = sanitize_text_field( $row['name'] ?? '' );
        if ( '' === $name ) {
            return new WP_Error( 'import_name_required', 'نام یا شرح کالا خالی است.' );
        }
        $sku = sanitize_text_field( $row['sku'] ?? '' );
        $barcode = sanitize_text_field( $row['barcode'] ?? '' );
        if ( strlen( $sku ) > 80 || strlen( $barcode ) > 100 ) {
            return new WP_Error( 'import_code_too_long', 'طول کد کالا یا بارکد بیش از حد مجاز است.' );
        }

        $money_fields = array( 'purchase_price', 'partner_price', 'wholesale_price', 'sale_price' );
        $money = array();
        foreach ( $money_fields as $field ) {
            $money[ $field ] = self::parse_money( $row[ $field ] ?? '' );
            if ( is_wp_error( $money[ $field ] ) ) {
                return new WP_Error( 'import_invalid_money', 'مقدار «' . self::fields()[ $field ] . '» معتبر نیست.' );
            }
        }

        $min_stock = self::parse_quantity( $row['min_stock'] ?? '', true );
        if ( is_wp_error( $min_stock ) ) {
            return new WP_Error( 'import_invalid_min_stock', 'حداقل موجودی باید عدد صفر یا مثبت باشد.' );
        }
        $opening_stock = self::parse_quantity( $row['opening_stock'] ?? '', false );
        if ( is_wp_error( $opening_stock ) ) {
            return new WP_Error( 'import_invalid_opening_stock', 'موجودی اولیه باید عدد صفر یا مثبت باشد.' );
        }
        $tax_percent = self::parse_decimal( $row['tax_percent'] ?? '', 3 );
        if ( is_wp_error( $tax_percent ) || ( null !== $tax_percent && (float) $tax_percent > 100 ) ) {
            return new WP_Error( 'import_invalid_tax', 'درصد مالیات باید بین صفر تا ۱۰۰ باشد.' );
        }
        $unlimited = self::parse_boolean( $row['unlimited_stock'] ?? '' );
        if ( is_wp_error( $unlimited ) ) {
            return $unlimited;
        }

        return array(
            'sku' => $sku,
            'barcode' => $barcode,
            'name' => $name,
            'alt_name' => sanitize_text_field( $row['alt_name'] ?? '' ),
            'category' => sanitize_text_field( $row['category'] ?? '' ),
            'brand' => sanitize_text_field( $row['brand'] ?? '' ),
            'model' => sanitize_text_field( $row['model'] ?? '' ),
            'notes' => sanitize_textarea_field( $row['notes'] ?? '' ),
            'unit' => sanitize_text_field( $row['unit'] ?? '' ),
            'purchase_price' => $money['purchase_price'],
            'partner_price' => $money['partner_price'],
            'wholesale_price' => $money['wholesale_price'],
            'sale_price' => $money['sale_price'],
            'min_stock' => $min_stock,
            'opening_stock' => $opening_stock,
            'unlimited_stock' => $unlimited,
            'tax_item_id' => sanitize_text_field( $row['tax_item_id'] ?? '' ),
            'tax_percent' => $tax_percent,
            'last_price_update' => sanitize_text_field( $row['last_price_update'] ?? '' ),
            'image_path' => sanitize_text_field( $row['image'] ?? '' ),
        );
    }

    private static function product_record( $product, $is_update ) {
        global $wpdb;
        $record = array(
            'name' => $product['name'],
            'updated_at' => current_time( 'mysql' ),
        );
        if ( '' !== $product['category'] ) {
            $category_id = $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . WBSJ_ACC_Database::table( 'product_categories' ) . ' WHERE name=%s AND status=%s ORDER BY id ASC LIMIT 1', $product['category'], 'active' ) );
            $record['category_id'] = absint( $category_id );
        }
        $text_fields = array( 'sku', 'barcode', 'alt_name', 'category', 'brand', 'model', 'notes', 'unit', 'tax_item_id', 'last_price_update' );
        foreach ( $text_fields as $field ) {
            if ( ! $is_update || '' !== $product[ $field ] ) {
                $record[ $field ] = ( 'unit' === $field && '' === $product[ $field ] ) ? 'عدد' : $product[ $field ];
            }
        }
        $money_fields = array( 'purchase_price', 'partner_price', 'wholesale_price', 'sale_price' );
        foreach ( $money_fields as $field ) {
            if ( null !== $product[ $field ] && ( ! $is_update || '' !== (string) $product[ $field ] ) ) {
                $record[ $field ] = (int) $product[ $field ];
            }
        }
        if ( null !== $product['min_stock'] && ( ! $is_update || null !== $product['min_stock'] ) ) {
            $record['min_stock'] = $product['min_stock'];
        } elseif ( ! $is_update ) {
            $record['min_stock'] = '0.000';
        }
        if ( null !== $product['unlimited_stock'] ) {
            $record['unlimited_stock'] = $product['unlimited_stock'] ? 1 : 0;
            $record['track_stock'] = $product['unlimited_stock'] ? 0 : 1;
        } elseif ( ! $is_update ) {
            $record['unlimited_stock'] = 0;
            $record['track_stock'] = 1;
        }
        if ( null !== $product['tax_percent'] ) {
            $record['tax_percent'] = $product['tax_percent'];
        } elseif ( ! $is_update ) {
            $record['tax_percent'] = '0.000';
        }
        return $record;
    }

    private static function find_existing( $product ) {
        global $wpdb;
        $table = WBSJ_ACC_Database::table( 'products' );
        $by_sku = null;
        $by_barcode = null;
        if ( '' !== $product['sku'] ) {
            $by_sku = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE sku = %s AND sku <> '' ORDER BY id ASC LIMIT 1", $product['sku'] ) );
        }
        if ( '' !== $product['barcode'] ) {
            $by_barcode = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE barcode = %s AND barcode <> '' ORDER BY id ASC LIMIT 1", $product['barcode'] ) );
        }
        if ( $by_sku && $by_barcode && (int) $by_sku->id !== (int) $by_barcode->id ) {
            return new WP_Error( 'import_code_conflict', 'کد کالا و بارکد به دو کالای متفاوت در سیستم اشاره می‌کنند.' );
        }
        return $by_sku ? $by_sku : $by_barcode;
    }

    private static function apply_import_stock( $product_id, $warehouse_id, $product, $mode, $batch_id, $stock_table, $movement_table ) {
        global $wpdb;
        $qty_milli = self::quantity_milli( $product['opening_stock'] );
        $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO $stock_table (warehouse_id,product_id,quantity,average_cost,updated_at) VALUES (%d,%d,0,%d,%s)", $warehouse_id, $product_id, (int) $product['purchase_price'], current_time( 'mysql' ) ) );
        $stock = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $stock_table WHERE warehouse_id = %d AND product_id = %d FOR UPDATE", $warehouse_id, $product_id ) );
        if ( ! $stock ) {
            return new WP_Error( 'import_stock_row_missing', 'رکورد موجودی کالا در انبار ایجاد یا قفل نشد.' );
        }
        $old_milli = self::quantity_milli( $stock->quantity );
        $new_milli = ( 'add' === $mode ) ? $old_milli + $qty_milli : $qty_milli;
        if ( 'set' === $mode ) {
            $reserved_milli = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COALESCE(SUM(quantity_milli-fulfilled_milli),0) FROM ' . WBSJ_ACC_Database::table( 'stock_reservations' ) . " WHERE warehouse_id=%d AND product_id=%d AND status='active' AND (expires_at IS NULL OR expires_at >= %s)", $warehouse_id, $product_id, current_time( 'Y-m-d' ) ) );
            if ( $new_milli < $reserved_milli ) {
                return new WP_Error( 'import_stock_reserved', 'موجودی واردشده از مقدار رزروشده کمتر است؛ رزروها را آزاد یا تعیین تکلیف کنید.' );
            }
        }
        $delta_milli = $new_milli - $old_milli;
        if ( 0 === $delta_milli ) {
            return true;
        }
        $updated = $wpdb->update( $stock_table, array(
            'quantity' => self::format_milli( $new_milli ),
            'average_cost' => ( (int) $stock->average_cost > 0 ) ? (int) $stock->average_cost : (int) $product['purchase_price'],
            'updated_at' => current_time( 'mysql' ),
        ), array( 'id' => (int) $stock->id ) );
        if ( false === $updated ) {
            return new WP_Error( 'import_stock_update', 'به‌روزرسانی موجودی یکی از کالاها انجام نشد.' );
        }
        $movement = $wpdb->insert( $movement_table, array(
            'warehouse_id' => $warehouse_id,
            'product_id' => $product_id,
            'movement_type' => ( $delta_milli > 0 ) ? 'import_in' : 'import_out',
            'quantity' => self::format_milli( $delta_milli ),
            'unit_cost' => (int) $stock->average_cost > 0 ? (int) $stock->average_cost : (int) $product['purchase_price'],
            'reference_type' => 'import',
            'reference_id' => $batch_id,
            'note' => ( 'add' === $mode ? 'افزودن موجودی از فایل' : 'تطبیق موجودی با فایل' ) . ' / دسته ورود #' . $batch_id,
            'created_by' => get_current_user_id(),
            'created_at' => current_time( 'mysql' ),
        ) );
        if ( ! $movement ) {
            return new WP_Error( 'import_stock_movement', 'ثبت گردش موجودی یکی از کالاها انجام نشد.' );
        }
        return true;
    }

    private static function parse_boolean( $value ) {
        $value = self::normalize_digits( self::clean_cell( $value ) );
        $value = strtolower( trim( $value ) );
        if ( '' === $value ) {
            return null;
        }
        if ( in_array( $value, array( 'بله', 'بلی', 'آری', 'اره', 'yes', 'true', '1', 'نامحدود' ), true ) ) {
            return true;
        }
        if ( in_array( $value, array( 'خیر', 'نه', 'no', 'false', '0', 'محدود' ), true ) ) {
            return false;
        }
        return new WP_Error( 'import_invalid_boolean', 'مقدار ستون موجودی نامحدود باید بله یا خیر باشد.' );
    }

    private static function parse_money( $value ) {
        $value = self::normalize_digits( self::clean_cell( $value ) );
        if ( '' === $value ) {
            return null;
        }
        $unit = null;
        if ( preg_match( '/(?:تومان|IRT)/iu', $value ) ) {
            $unit = 'toman';
        } elseif ( preg_match( '/(?:ریال|IRR)/iu', $value ) ) {
            $unit = 'rial';
        }
        $value = str_ireplace( array( 'تومان', 'ریال', 'IRR', 'IRT', ' ' ), '', $value );
        $value = str_replace( array( '٬', '،' ), ',', $value );
        $comma = strrpos( $value, ',' );
        $dot = strrpos( $value, '.' );

        if ( false !== $comma && false !== $dot ) {
            if ( $comma > $dot ) {
                $integer = str_replace( array( '.', ',' ), '', substr( $value, 0, $comma ) );
                $fraction = substr( $value, $comma + 1 );
            } else {
                $integer = str_replace( array( ',', '.' ), '', substr( $value, 0, $dot ) );
                $fraction = substr( $value, $dot + 1 );
            }
            $value = $integer . ( '' !== $fraction ? '.' . $fraction : '' );
        } elseif ( false !== $comma ) {
            if ( preg_match( '/^\+?\d{1,3}(?:,\d{3})+$/', $value ) ) {
                $value = str_replace( ',', '', $value );
            } elseif ( preg_match( '/^\+?\d+,\d{1,2}$/', $value ) ) {
                $value = str_replace( ',', '.', $value );
            } else {
                return new WP_Error( 'import_money_invalid', 'invalid' );
            }
        } elseif ( false !== $dot ) {
            if ( preg_match( '/^\+?\d{1,3}(?:\.\d{3})+$/', $value ) ) {
                $value = str_replace( '.', '', $value );
            } elseif ( preg_match( '/^\+?\d+\.\d{1,2}$/', $value ) ) {
                // Decimal Toman values are supported; Rial values are rounded by the currency converter.
            } elseif ( preg_match( '/^\+?\d+\.0+$/', $value ) ) {
                $value = preg_replace( '/\.0+$/', '', $value );
            } else {
                return new WP_Error( 'import_money_invalid', 'invalid' );
            }
        }
        if ( ! preg_match( '/^\+?\d+(?:\.\d{1,2})?$/', $value ) ) {
            return new WP_Error( 'import_money_invalid', 'invalid' );
        }
        $digits = preg_replace( '/\D+/', '', $value );
        if ( strlen( $digits ) > 18 ) {
            return new WP_Error( 'import_money_overflow', 'invalid' );
        }
        return WBSJ_ACC_Currency::to_storage( $value, $unit );
    }

    private static function parse_quantity( $value, $allow_empty ) {
        $value = self::normalize_digits( self::clean_cell( $value ) );
        if ( '' === $value ) {
            return $allow_empty ? null : null;
        }
        $value = str_replace( array( '٬', ' ' ), '', $value );
        if ( false !== strpos( $value, ',' ) ) {
            if ( preg_match( '/^\d{1,3}(?:,\d{3})+$/', $value ) ) {
                $value = str_replace( ',', '', $value );
            } else {
                $value = str_replace( ',', '.', $value );
            }
        }
        if ( ! preg_match( '/^\+?\d+(?:\.\d{1,3})?$/', $value ) ) {
            return new WP_Error( 'import_quantity_invalid', 'invalid' );
        }
        $parts = explode( '.', $value, 2 );
        $whole = ltrim( $parts[0], '+' );
        if ( strlen( $whole ) > 12 ) {
            return new WP_Error( 'import_quantity_overflow', 'invalid' );
        }
        $fraction = isset( $parts[1] ) ? str_pad( $parts[1], 3, '0' ) : '000';
        return $whole . '.' . substr( $fraction, 0, 3 );
    }

    private static function parse_decimal( $value, $precision ) {
        $value = self::normalize_digits( self::clean_cell( $value ) );
        if ( '' === $value ) {
            return null;
        }
        $value = str_replace( array( '٬', ' ', '%' ), '', $value );
        if ( false !== strpos( $value, ',' ) && false === strpos( $value, '.' ) ) {
            $value = str_replace( ',', '.', $value );
        }
        if ( ! preg_match( '/^\+?\d+(?:\.\d{1,3})?$/', $value ) ) {
            return new WP_Error( 'import_decimal_invalid', 'invalid' );
        }
        $parts = explode( '.', $value, 2 );
        return ltrim( $parts[0], '+' ) . '.' . str_pad( $parts[1] ?? '', $precision, '0' );
    }

    private static function normalize_digits( $value ) {
        return strtr( (string) $value, array(
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ) );
    }

    private static function normalize_key( $value ) {
        $value = self::normalize_digits( self::clean_cell( $value ) );
        $value = str_replace( array( 'ي', 'ك', ' ' ), array( 'ی', 'ک', '' ), $value );
        return strtolower( $value );
    }

    private static function quantity_milli( $quantity ) {
        $parts = explode( '.', (string) $quantity, 2 );
        return ( (int) $parts[0] * 1000 ) + (int) ( $parts[1] ?? 0 );
    }

    private static function format_milli( $milli ) {
        $milli = (int) $milli;
        $negative = $milli < 0;
        $milli = abs( $milli );
        return ( $negative ? '-' : '' ) . intdiv( $milli, 1000 ) . '.' . str_pad( (string) ( $milli % 1000 ), 3, '0', STR_PAD_LEFT );
    }

    public static function export_csv( $warehouse_id ) {
        global $wpdb;
        $warehouse_id = absint( $warehouse_id );
        $warehouse = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'warehouses' ) . " WHERE id = %d AND status = 'active'", $warehouse_id ) );
        if ( ! $warehouse ) {
            return new WP_Error( 'export_warehouse_invalid', 'انبار انتخاب‌شده معتبر نیست.' );
        }
        $products = $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'products' ) . " WHERE status = 'active' ORDER BY sku ASC, id ASC" );
        $stock_table = WBSJ_ACC_Database::table( 'stock' );
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="wbsj-acc-products-' . gmdate( 'Ymd-His' ) . '.csv"' );
        echo "\xEF\xBB\xBF";
        $output = fopen( 'php://output', 'w' );
        $headers = array( 'کد', 'بارکد', 'شرح', 'شرح 2', 'دسته‌بندی', 'برند', 'مدل', 'ملاحظات', 'تصویر', 'واحد', 'قیمت خرید', 'قیمت همکار', 'قیمت عمده', 'مبلغ واحد', 'حداقل موجودی', 'موجودی', 'موجودی نامحدود', 'شناسه کالا/خدماتی سامانه مودیان', 'درصد مالیات', 'آخرین تغییر قیمت' );
        fputcsv( $output, $headers, ';', '"', '\\' );
        foreach ( $products as $product ) {
            $quantity = $wpdb->get_var( $wpdb->prepare( "SELECT quantity FROM $stock_table WHERE warehouse_id = %d AND product_id = %d", $warehouse_id, $product->id ) );
            $row = array(
                $product->sku,
                $product->barcode,
                $product->name,
                $product->alt_name,
                $product->category,
                $product->brand,
                $product->model,
                $product->notes,
                '',
                $product->unit,
                WBSJ_ACC_Currency::input_value( $product->purchase_price ) . ' ' . WBSJ_ACC_Currency::label(),
                WBSJ_ACC_Currency::input_value( $product->partner_price ) . ' ' . WBSJ_ACC_Currency::label(),
                WBSJ_ACC_Currency::input_value( $product->wholesale_price ) . ' ' . WBSJ_ACC_Currency::label(),
                WBSJ_ACC_Currency::input_value( $product->sale_price ) . ' ' . WBSJ_ACC_Currency::label(),
                $product->min_stock,
                null === $quantity ? '' : $quantity,
                ! empty( $product->unlimited_stock ) ? 'بله' : 'خیر',
                $product->tax_item_id,
                $product->tax_percent,
                $product->last_price_update,
            );
            $row = array_map( array( __CLASS__, 'csv_safe' ), $row );
            fputcsv( $output, $row, ';', '"', '\\' );
        }
        fclose( $output );
        exit;
    }

    public static function csv_safe( $value ) {
        $value = (string) $value;
        return preg_match( '/^[=+@\-\t\r]/', $value ) ? "'" . $value : $value;
    }

    public static function get_batches( $limit = 20 ) {
        global $wpdb;
        $limit = max( 1, min( 100, absint( $limit ) ) );
        return $wpdb->get_results( 'SELECT * FROM ' . WBSJ_ACC_Database::table( 'import_batches' ) . ' ORDER BY id DESC LIMIT ' . $limit );
    }
}
