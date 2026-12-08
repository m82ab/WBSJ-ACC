<?php

defined( 'ABSPATH' ) || exit;

/**
 * Generates print-ready EAN barcodes without external services.
 * Supported formats: EAN-13, EAN-8 and UPC-A.
 */
final class WBSJ_ACC_Barcode {
    private static $l = array(
        '0001101','0011001','0010011','0111101','0100011',
        '0110001','0101111','0111011','0110111','0001011',
    );
    private static $g = array(
        '0100111','0110011','0011011','0100001','0011101',
        '0111001','0000101','0010001','0001001','0010111',
    );
    private static $r = array(
        '1110010','1100110','1101100','1000010','1011100',
        '1001110','1010000','1000100','1001000','1110100',
    );
    private static $parity = array(
        'LLLLLL','LLGLGG','LLGGLG','LLGGGL','LGLLGG',
        'LGGLLG','LGGGLL','LGLGLG','LGLGGL','LGGLGL',
    );

    private static function checksum( $digits ) {
        $sum = 0;
        $length = strlen( $digits );
        for ( $i = 0; $i < $length; $i++ ) {
            $digit = (int) $digits[ $i ];
            $weight_three = ( ( $length - 1 - $i ) % 2 ) === 0;
            $sum += $weight_three ? ( 3 * $digit ) : $digit;
        }
        return ( 10 - ( $sum % 10 ) ) % 10;
    }

    private static function normalize( $value, $type ) {
        $value = preg_replace( '/\s+/', '', (string) $value );
        $type = strtoupper( str_replace( array( '-', '_' ), '', (string) $type ) );
        if ( in_array( $type, array( 'UPC', 'UPCA' ), true ) ) {
            if ( ! preg_match( '/^\d{12}$/', $value ) || self::checksum( substr( $value, 0, 11 ) ) !== (int) substr( $value, -1 ) ) {
                return new WP_Error( 'barcode_upca_invalid', 'بارکد UPC-A باید ۱۲ رقم معتبر با رقم کنترل صحیح باشد.' );
            }
            return '0' . $value;
        }
        if ( 'EAN8' === $type ) {
            if ( ! preg_match( '/^\d{8}$/', $value ) || self::checksum( substr( $value, 0, 7 ) ) !== (int) substr( $value, -1 ) ) {
                return new WP_Error( 'barcode_ean8_invalid', 'بارکد EAN-8 باید ۸ رقم معتبر با رقم کنترل صحیح باشد.' );
            }
            return $value;
        }
        if ( 'EAN13' !== $type || ! preg_match( '/^\d{13}$/', $value ) || self::checksum( substr( $value, 0, 12 ) ) !== (int) substr( $value, -1 ) ) {
            return new WP_Error( 'barcode_ean13_invalid', 'بارکد EAN-13 باید ۱۳ رقم معتبر با رقم کنترل صحیح باشد.' );
        }
        return $value;
    }

    public static function render_svg( $value, $type = 'EAN13' ) {
        $digits = self::normalize( $value, $type );
        if ( is_wp_error( $digits ) ) {
            return $digits;
        }
        $type = strtoupper( str_replace( array( '-', '_' ), '', (string) $type ) );
        if ( in_array( $type, array( 'UPC', 'UPCA' ), true ) ) {
            $type = 'EAN13';
        }
        $bits = '101';
        if ( 'EAN8' === $type ) {
            for ( $i = 0; $i < 4; $i++ ) {
                $bits .= self::$l[ (int) $digits[ $i ] ];
            }
            $bits .= '01010';
            for ( $i = 4; $i < 8; $i++ ) {
                $bits .= self::$r[ (int) $digits[ $i ] ];
            }
        } else {
            $first = (int) $digits[0];
            $parity = self::$parity[ $first ];
            for ( $i = 1; $i <= 6; $i++ ) {
                $digit = (int) $digits[ $i ];
                $bits .= ( 'L' === $parity[ $i - 1 ] ) ? self::$l[ $digit ] : self::$g[ $digit ];
            }
            $bits .= '01010';
            for ( $i = 7; $i <= 12; $i++ ) {
                $bits .= self::$r[ (int) $digits[ $i ] ];
            }
        }
        $bits .= '101';
        $module = 2;
        $quiet = 10;
        $width = ( strlen( $bits ) + ( 2 * $quiet ) ) * $module;
        $height = 74;
        $bars = '';
        $start = null;
        for ( $i = 0; $i <= strlen( $bits ); $i++ ) {
            $is_bar = $i < strlen( $bits ) && '1' === $bits[ $i ];
            if ( $is_bar && null === $start ) {
                $start = $i;
            } elseif ( ! $is_bar && null !== $start ) {
                $x = ( $start + $quiet ) * $module;
                $bar_width = ( $i - $start ) * $module;
                $bars .= '<rect x="' . $x . '" y="2" width="' . $bar_width . '" height="58" fill="#111827"/>';
                $start = null;
            }
        }
        $escaped = htmlspecialchars( $digits, ENT_QUOTES, 'UTF-8' );
        return '<svg xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Barcode ' . $escaped . '" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '"><rect width="100%" height="100%" fill="#fff"/>' . $bars . '<text x="' . ( $width / 2 ) . '" y="72" font-family="Arial,sans-serif" font-size="16" text-anchor="middle" fill="#111827">' . $escaped . '</text></svg>';
    }
}
