<?php

defined( 'ABSPATH' ) || exit;

/**
 * Currency presentation and input conversion.
 *
 * Canonical storage unit is always Rial. Changing the display unit never
 * updates monetary columns; Toman input is converted to Rial at the boundary.
 */
final class WBSJ_ACC_Currency {
    private static function raw_unit() {
        $settings = get_option( 'wbsj_acc_settings', array() );
        $value = is_array( $settings ) ? ( $settings['currency'] ?? 'ریال' ) : 'ریال';
        $value = strtolower( trim( (string) $value ) );
        return in_array( $value, array( 'تومان', 'toman', 'irt' ), true ) ? 'toman' : 'rial';
    }

    public static function unit() {
        return self::raw_unit();
    }

    public static function label() {
        return 'toman' === self::raw_unit() ? 'تومان' : 'ریال';
    }

    public static function is_toman() {
        return 'toman' === self::raw_unit();
    }

    public static function is_money_field( $name ) {
        $name = (string) $name;
        if ( preg_match( '/\[([a-zA-Z0-9_]+)\]$/', $name, $matches ) ) {
            $name = $matches[1];
        }
        $keys = array(
            'amount', 'credit_limit', 'budget', 'opening_balance', 'closing_balance',
            'purchase_price', 'partner_price', 'wholesale_price', 'sale_price',
            'unit_price', 'unit_cost', 'average_cost', 'discount', 'tax', 'shipping',
            'debit', 'credit', 'refundable_amount', 'refunded_amount', 'refund_amount',
            'opening_debit', 'opening_credit', 'closing_debit', 'closing_credit',
        );
        return in_array( $name, $keys, true );
    }

    private static function normalize_digits( $value ) {
        return strtr(
            (string) $value,
            array(
                'ي' => 'ی', 'ك' => 'ک',
                '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
                '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
                '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            )
        );
    }

    /**
     * Convert a displayed amount to canonical Rials without floating point.
     * Explicit "ریال"/IRR or "تومان"/IRT suffixes override the selected unit.
     */
    public static function to_storage( $value, $unit = null ) {
        if ( is_array( $value ) || is_object( $value ) || null === $value ) {
            return 0;
        }
        $value = trim( self::normalize_digits( (string) $value ) );
        if ( '' === $value ) {
            return 0;
        }

        if ( preg_match( '/(?:تومان|IRT)\s*$/iu', $value ) ) {
            $unit = 'toman';
        } elseif ( preg_match( '/(?:ریال|IRR)\s*$/iu', $value ) ) {
            $unit = 'rial';
        } elseif ( null === $unit ) {
            $unit = self::raw_unit();
        }
        $unit = in_array( strtolower( (string) $unit ), array( 'تومان', 'toman', 'irt' ), true ) ? 'toman' : 'rial';

        $value = preg_replace( '/(?:تومان|ریال|IRT|IRR)/iu', '', $value );
        $value = str_replace( array( '٬', '،', ',', ' ', "\xc2\xa0" ), '', $value );
        if ( ! preg_match( '/^\+?\d{1,18}(?:\.\d{1,2})?$/', $value ) ) {
            return 0;
        }
        $value = ltrim( $value, '+' );
        $parts = explode( '.', $value, 2 );
        if ( 'toman' === $unit && strlen( $parts[0] ) > 17 ) {
            return 0;
        }
        $whole = (int) $parts[0];
        $fraction = $parts[1] ?? '';

        if ( 'toman' === $unit ) {
            $fraction = str_pad( substr( $fraction, 0, 2 ), 2, '0' );
            $tenths = (int) $fraction[0];
            $hundredths = (int) $fraction[1];
            $rials = ( $whole * 10 ) + $tenths + ( $hundredths >= 5 ? 1 : 0 );
        } else {
            $rials = $whole + ( ! empty( $fraction ) && (int) $fraction[0] >= 5 ? 1 : 0 );
        }
        return max( 0, (int) $rials );
    }

    /**
     * Numeric input value suitable for HTML inputs (no thousands separators).
     * The supplied value is always assumed to be stored in Rials.
     */
    public static function input_value( $rial_amount ) {
        $amount = (int) $rial_amount;
        if ( ! self::is_toman() ) {
            return (string) $amount;
        }
        $negative = $amount < 0;
        $amount = abs( $amount );
        $whole = intdiv( $amount, 10 );
        $remainder = $amount % 10;
        return ( $negative ? '-' : '' ) . (string) $whole . ( $remainder ? '.' . $remainder : '' );
    }

    /**
     * Format a canonical Rial amount in the selected display unit, without suffix.
     */
    public static function format_number( $rial_amount ) {
        $amount = (int) $rial_amount;
        $negative = $amount < 0;
        $absolute = abs( $amount );
        if ( self::is_toman() ) {
            $whole = intdiv( $absolute, 10 );
            $remainder = $absolute % 10;
            $formatted = number_format_i18n( $whole );
            if ( $remainder ) {
                $decimal_sample = number_format_i18n( 0.1, 1 );
                $decimal_separator = substr( $decimal_sample, 1, 1 );
                $formatted .= ( $decimal_separator ? $decimal_separator : '.' ) . $remainder;
            }
        } else {
            $formatted = number_format_i18n( $absolute );
        }
        return ( $negative ? '-' : '' ) . $formatted;
    }

    public static function format( $rial_amount, $with_unit = true ) {
        $formatted = self::format_number( $rial_amount );
        return $with_unit ? $formatted . ' ' . self::label() : $formatted;
    }

    /**
     * Convert a non-negative integer into Persian words without relying on
     * locale extensions. The input is a canonical amount in Rials.
     */
    private static function integer_to_persian_words( $number ) {
        $number = max( 0, (int) $number );
        if ( 0 === $number ) {
            return 'صفر';
        }

        $ones = array( '', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه' );
        $teens = array( 10 => 'ده', 11 => 'یازده', 12 => 'دوازده', 13 => 'سیزده', 14 => 'چهارده', 15 => 'پانزده', 16 => 'شانزده', 17 => 'هفده', 18 => 'هجده', 19 => 'نوزده' );
        $tens = array( 2 => 'بیست', 3 => 'سی', 4 => 'چهل', 5 => 'پنجاه', 6 => 'شصت', 7 => 'هفتاد', 8 => 'هشتاد', 9 => 'نود' );
        $hundreds = array( '', 'یکصد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد' );
        $scales = array( '', 'هزار', 'میلیون', 'میلیارد', 'تریلیون', 'کوادریلیون', 'کوینتیلیون' );

        $three_digit_words = static function ( $value ) use ( $ones, $teens, $tens, $hundreds ) {
            $parts = array();
            $value = (int) $value;
            $hundred = intdiv( $value, 100 );
            $remainder = $value % 100;

            if ( $hundred > 0 ) {
                $parts[] = $hundreds[ $hundred ];
            }
            if ( $remainder >= 10 && $remainder <= 19 ) {
                $parts[] = $teens[ $remainder ];
            } elseif ( $remainder >= 20 ) {
                $parts[] = $tens[ intdiv( $remainder, 10 ) ];
                $unit = $remainder % 10;
                if ( $unit > 0 ) {
                    $parts[] = $ones[ $unit ];
                }
            } elseif ( $remainder > 0 ) {
                $parts[] = $ones[ $remainder ];
            }

            return implode( ' و ', $parts );
        };

        $parts = array();
        $scale_index = 0;
        while ( $number > 0 ) {
            $group = $number % 1000;
            if ( $group > 0 ) {
                $group_words = $three_digit_words( $group );
                if ( $scale_index > 0 ) {
                    if ( 1 === $group && 1 === $scale_index ) {
                        $group_words = 'هزار';
                    } else {
                        $group_words .= ' ' . $scales[ $scale_index ];
                    }
                }
                array_unshift( $parts, $group_words );
            }
            $number = intdiv( $number, 1000 );
            $scale_index++;
        }

        return implode( ' و ', $parts );
    }

    /**
     * Return the invoice amount in Persian words using the configured display
     * currency. Storage remains Rial; a fractional Toman is represented by
     * its exact Rial remainder rather than silently rounded.
     */
    public static function amount_to_words( $rial_amount ) {
        $amount = (int) $rial_amount;
        $negative = $amount < 0;
        $amount = abs( $amount );

        if ( self::is_toman() ) {
            $toman = intdiv( $amount, 10 );
            $rial_remainder = $amount % 10;
            $words = self::integer_to_persian_words( $toman ) . ' تومان';
            if ( $rial_remainder > 0 ) {
                $words .= ' و ' . self::integer_to_persian_words( $rial_remainder ) . ' ریال';
            } else {
                $words .= ' تمام';
            }
        } else {
            $words = self::integer_to_persian_words( $amount ) . ' ریال تمام';
        }

        return ( $negative ? 'منفی ' : '' ) . $words;
    }

    /**
     * Recursively normalize monetary fields from admin form payloads to Rials.
     */
    public static function normalize_payload( $payload ) {
        if ( ! is_array( $payload ) ) {
            return $payload;
        }
        $normalized = array();
        foreach ( $payload as $key => $value ) {
            if ( is_array( $value ) ) {
                $normalized[ $key ] = self::normalize_payload( $value );
            } elseif ( self::is_money_field( (string) $key ) ) {
                $normalized[ $key ] = self::to_storage( $value );
            } else {
                $normalized[ $key ] = $value;
            }
        }
        return $normalized;
    }
}
