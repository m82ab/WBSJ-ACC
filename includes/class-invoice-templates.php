<?php

defined( 'ABSPATH' ) || exit;

/** Original invoice style presets inspired by contemporary print/editorial invoice design references. */
final class WBSJ_ACC_Invoice_Templates {
    public static function all() {
        return array(
            'classic' => array( 'label' => 'Classic — کلاسیک رسمی', 'accent' => '#263445', 'soft' => '#e9eef4', 'layout' => 'split', 'table' => 'grid', 'total' => 'card', 'frame' => 'square' ),
            'minimal' => array( 'label' => 'Minimal — مینیمال سفید', 'accent' => '#343a40', 'soft' => '#ffffff', 'layout' => 'editorial', 'table' => 'minimal', 'total' => 'underline', 'frame' => 'none' ),
            'modern' => array( 'label' => 'Modern — مدرن فیروزه‌ای', 'accent' => '#176b87', 'soft' => '#eaf5f8', 'layout' => 'band', 'table' => 'filled', 'total' => 'block', 'frame' => 'rounded' ),
            'corporate' => array( 'label' => 'Corporate — شرکتی سرمه‌ای', 'accent' => '#263b5a', 'soft' => '#edf1f7', 'layout' => 'split', 'table' => 'filled', 'total' => 'card', 'frame' => 'square' ),
            'elegant' => array( 'label' => 'Elegant — ظریف کرم', 'accent' => '#80654b', 'soft' => '#f7f2eb', 'layout' => 'centered', 'table' => 'ruled', 'total' => 'underline', 'frame' => 'fine' ),
            'professional' => array( 'label' => 'Professional — حرفه‌ای سبز', 'accent' => '#245b48', 'soft' => '#edf5f0', 'layout' => 'sidebar', 'table' => 'striped', 'total' => 'card', 'frame' => 'leftbar' ),
            'executive' => array( 'label' => 'Executive — مدیریتی ذغالی', 'accent' => '#34313d', 'soft' => '#f1eff4', 'layout' => 'boxed', 'table' => 'grid', 'total' => 'block', 'frame' => 'double' ),
            'compact' => array( 'label' => 'Compact — فشرده اداری', 'accent' => '#46515c', 'soft' => '#f2f4f6', 'layout' => 'stacked', 'table' => 'compact', 'total' => 'underline', 'frame' => 'none' ),
            'luxury' => array( 'label' => 'Luxury — لوکس طلایی', 'accent' => '#8a6b2e', 'soft' => '#faf6ea', 'layout' => 'centered', 'table' => 'ruled', 'total' => 'badge', 'frame' => 'double' ),
            'standard' => array( 'label' => 'Standard Plus — استاندارد آبی', 'accent' => '#1f4e79', 'soft' => '#eef3f8', 'layout' => 'band', 'table' => 'striped', 'total' => 'block', 'frame' => 'square' ),
            'mono' => array( 'label' => 'Mono — تک‌رنگ خالص', 'accent' => '#111827', 'soft' => '#f3f4f6', 'layout' => 'editorial', 'table' => 'minimal', 'total' => 'underline', 'frame' => 'fine' ),
            'scandi' => array( 'label' => 'Scandinavian — اسکاندیناوی', 'accent' => '#536b62', 'soft' => '#f1f5f1', 'layout' => 'split', 'table' => 'ruled', 'total' => 'card', 'frame' => 'none' ),
            'navy' => array( 'label' => 'Navy — آبی نفتی', 'accent' => '#123b5d', 'soft' => '#e9f1f7', 'layout' => 'band', 'table' => 'filled', 'total' => 'badge', 'frame' => 'leftbar' ),
            'jade' => array( 'label' => 'Jade — سبز یشمی', 'accent' => '#087f68', 'soft' => '#e7f5f0', 'layout' => 'sidebar', 'table' => 'striped', 'total' => 'card', 'frame' => 'rounded' ),
            'burgundy' => array( 'label' => 'Burgundy — زرشکی کلاسیک', 'accent' => '#7b263a', 'soft' => '#f8edf0', 'layout' => 'boxed', 'table' => 'grid', 'total' => 'block', 'frame' => 'double' ),
            'industrial' => array( 'label' => 'Industrial — خاکستری صنعتی', 'accent' => '#4b5563', 'soft' => '#eef0f2', 'layout' => 'stacked', 'table' => 'grid', 'total' => 'card', 'frame' => 'leftbar' ),
            'navy-gold' => array( 'label' => 'Navy Gold — سرمه‌ای طلایی', 'accent' => '#9b7a35', 'soft' => '#f4f0e5', 'layout' => 'split', 'table' => 'ruled', 'total' => 'badge', 'frame' => 'double' ),
            'sky' => array( 'label' => 'Sky — آبی آسمانی', 'accent' => '#2583bd', 'soft' => '#edf7fd', 'layout' => 'centered', 'table' => 'striped', 'total' => 'card', 'frame' => 'rounded' ),
            'earth' => array( 'label' => 'Earth — خاکی طبیعی', 'accent' => '#8b684b', 'soft' => '#f5eee7', 'layout' => 'editorial', 'table' => 'ruled', 'total' => 'underline', 'frame' => 'fine' ),
            'violet' => array( 'label' => 'Violet — بنفش مدرن', 'accent' => '#6d4aa1', 'soft' => '#f2edfa', 'layout' => 'band', 'table' => 'filled', 'total' => 'block', 'frame' => 'rounded' ),
            'orange' => array( 'label' => 'Orange — نارنجی انرژی', 'accent' => '#c45b21', 'soft' => '#fff1e8', 'layout' => 'corner', 'table' => 'striped', 'total' => 'badge', 'frame' => 'leftbar' ),
            'ruby' => array( 'label' => 'Ruby — قرمز سازمانی', 'accent' => '#a8323e', 'soft' => '#faeeee', 'layout' => 'split', 'table' => 'filled', 'total' => 'card', 'frame' => 'square' ),
            'olive' => array( 'label' => 'Olive — سبز زیتونی', 'accent' => '#68733c', 'soft' => '#f2f4e8', 'layout' => 'sidebar', 'table' => 'ruled', 'total' => 'underline', 'frame' => 'leftbar' ),
            'rose-gold' => array( 'label' => 'Rose Gold — رزگلد', 'accent' => '#a66b68', 'soft' => '#fbf0ef', 'layout' => 'centered', 'table' => 'minimal', 'total' => 'badge', 'frame' => 'fine' ),
            'carbon' => array( 'label' => 'Carbon — کربنی تیره', 'accent' => '#20252b', 'soft' => '#e9edf0', 'layout' => 'boxed', 'table' => 'grid', 'total' => 'block', 'frame' => 'double' ),
            'black-white' => array( 'label' => 'Black White — سیاه و سفید', 'accent' => '#000000', 'soft' => '#f2f2f2', 'layout' => 'band', 'table' => 'minimal', 'total' => 'underline', 'frame' => 'square' ),
            'geo-blue' => array( 'label' => 'Geometric — هندسی آبی', 'accent' => '#315caa', 'soft' => '#eaf0ff', 'layout' => 'corner', 'table' => 'filled', 'total' => 'badge', 'frame' => 'leftbar' ),
            'editorial' => array( 'label' => 'Editorial — خطی ادیتوریال', 'accent' => '#263238', 'soft' => '#f4f5f5', 'layout' => 'editorial', 'table' => 'ruled', 'total' => 'underline', 'frame' => 'none' ),
            'color-header' => array( 'label' => 'Color Header — سربرگ رنگی', 'accent' => '#0f766e', 'soft' => '#e8f7f4', 'layout' => 'band', 'table' => 'striped', 'total' => 'block', 'frame' => 'rounded' ),
            'sidebar' => array( 'label' => 'Sidebar — نوار کناری', 'accent' => '#344b63', 'soft' => '#edf2f7', 'layout' => 'sidebar', 'table' => 'minimal', 'total' => 'card', 'frame' => 'leftbar' ),
            'double-frame' => array( 'label' => 'Double Frame — کادر دوخط', 'accent' => '#5b6470', 'soft' => '#f1f3f5', 'layout' => 'boxed', 'table' => 'grid', 'total' => 'badge', 'frame' => 'double' ),
            'zebra' => array( 'label' => 'Zebra — جدول راه‌راه', 'accent' => '#315a74', 'soft' => '#eaf0f4', 'layout' => 'split', 'table' => 'striped', 'total' => 'card', 'frame' => 'square' ),
            'open-table' => array( 'label' => 'Open Table — جدول مینیمال', 'accent' => '#1f2937', 'soft' => '#f8fafc', 'layout' => 'editorial', 'table' => 'minimal', 'total' => 'underline', 'frame' => 'none' ),
            'grand-total' => array( 'label' => 'Grand Total — مبلغ برجسته', 'accent' => '#166534', 'soft' => '#eaf6ed', 'layout' => 'split', 'table' => 'ruled', 'total' => 'badge', 'frame' => 'leftbar' ),
            'info-blocks' => array( 'label' => 'Info Blocks — بلوک اطلاعات', 'accent' => '#475569', 'soft' => '#eef2f6', 'layout' => 'stacked', 'table' => 'filled', 'total' => 'card', 'frame' => 'rounded' ),
            'center-title' => array( 'label' => 'Center Title — تیتر مرکزی', 'accent' => '#4c5270', 'soft' => '#f0f1f8', 'layout' => 'centered', 'table' => 'grid', 'total' => 'underline', 'frame' => 'fine' ),
            'angled' => array( 'label' => 'Angled — گوشه‌دار مدرن', 'accent' => '#0e7490', 'soft' => '#e7f7fa', 'layout' => 'corner', 'table' => 'minimal', 'total' => 'block', 'frame' => 'leftbar' ),
            'framed' => array( 'label' => 'Framed — کلاسیک قاب‌دار', 'accent' => '#5c4033', 'soft' => '#f6f0e8', 'layout' => 'boxed', 'table' => 'grid', 'total' => 'card', 'frame' => 'double' ),
            'warm-beige' => array( 'label' => 'Warm Beige — بژ گرم', 'accent' => '#8a7156', 'soft' => '#f8f3eb', 'layout' => 'split', 'table' => 'ruled', 'total' => 'underline', 'frame' => 'fine' ),
            'royal-purple' => array( 'label' => 'Royal — بنفش سلطنتی', 'accent' => '#553c80', 'soft' => '#f1ecf8', 'layout' => 'band', 'table' => 'filled', 'total' => 'badge', 'frame' => 'double' ),
            'aqua' => array( 'label' => 'Aqua — فیروزه‌ای روشن', 'accent' => '#168b8b', 'soft' => '#e8f8f7', 'layout' => 'centered', 'table' => 'striped', 'total' => 'card', 'frame' => 'rounded' ),
            'ice-blue' => array( 'label' => 'Ice Blue — آبی یخی', 'accent' => '#4f7895', 'soft' => '#edf5fa', 'layout' => 'editorial', 'table' => 'minimal', 'total' => 'underline', 'frame' => 'fine' ),
            'copper' => array( 'label' => 'Copper — مسی صنعتی', 'accent' => '#9a5738', 'soft' => '#f7eee8', 'layout' => 'sidebar', 'table' => 'grid', 'total' => 'block', 'frame' => 'leftbar' ),
            'forest' => array( 'label' => 'Forest — سبز جنگلی', 'accent' => '#285943', 'soft' => '#edf4ef', 'layout' => 'split', 'table' => 'striped', 'total' => 'card', 'frame' => 'square' ),
            'cherry' => array( 'label' => 'Cherry — آلبالویی', 'accent' => '#8f2945', 'soft' => '#f8edf1', 'layout' => 'corner', 'table' => 'filled', 'total' => 'badge', 'frame' => 'rounded' ),
            'slate-blue' => array( 'label' => 'Slate Blue — خاکستری آبی', 'accent' => '#53657a', 'soft' => '#eef1f5', 'layout' => 'stacked', 'table' => 'ruled', 'total' => 'underline', 'frame' => 'square' ),
            'neon' => array( 'label' => 'Neon Minimal — مینیمال نئونی', 'accent' => '#3c5a40', 'soft' => '#f2f7e9', 'layout' => 'editorial', 'table' => 'minimal', 'total' => 'badge', 'frame' => 'leftbar' ),
            'type' => array( 'label' => 'Typographic — تایپوگرافیک', 'accent' => '#27272a', 'soft' => '#f4f4f5', 'layout' => 'centered', 'table' => 'minimal', 'total' => 'block', 'frame' => 'none' ),
            'letterhead' => array( 'label' => 'Letterhead — نامه‌نگاری', 'accent' => '#34495e', 'soft' => '#f4f6f8', 'layout' => 'split', 'table' => 'ruled', 'total' => 'card', 'frame' => 'fine' ),
            'modern-business' => array( 'label' => 'Modern Business — مدرن شرکتی', 'accent' => '#1d6b79', 'soft' => '#e9f4f5', 'layout' => 'band', 'table' => 'grid', 'total' => 'badge', 'frame' => 'rounded' ),
        );
    }

    public static function choices() {
        $all = self::all();
        $all = array(
            'official_form' => array( 'label' => 'فاکتور رسمی — فرم جدولی مشابه نمونه ارسالی', 'accent' => '#111111', 'soft' => '#ffffff', 'layout' => 'official', 'table' => 'official', 'total' => 'official', 'frame' => 'official' ),
            'ref_official_classic' => array( 'label' => 'تصویر ۱ — صورت‌حساب رسمی کلاسیک', 'accent' => '#1f2937', 'soft' => '#ffffff', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_service_navy_gold' => array( 'label' => 'تصویر ۲ — فاکتور خدمات سرمه‌ای طلایی', 'accent' => '#12385b', 'soft' => '#f8f3df', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_commercial_proposal' => array( 'label' => 'تصویر ۳ — Commercial Proposal', 'accent' => '#222222', 'soft' => '#f2f2f2', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_qr_compact' => array( 'label' => 'تصویر ۴ — فاکتور QR و بارکد', 'accent' => '#4b5563', 'soft' => '#f7f7f7', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_banded_black' => array( 'label' => 'تصویر ۵ — فاکتور رسمی خط‌درشت', 'accent' => '#202020', 'soft' => '#f5f5f5', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_capsule_compact' => array( 'label' => 'تصویر ۶ — فاکتور کپسولی جمع‌وجور', 'accent' => '#5b6470', 'soft' => '#f5f6f7', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_invoice_receipt' => array( 'label' => 'تصویر ۷ — فاکتور و رسید تحویل', 'accent' => '#505050', 'soft' => '#f7f7f7', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_green_summary' => array( 'label' => 'تصویر ۸ — فاکتور جمع سبز', 'accent' => '#7aa65a', 'soft' => '#eef7e8', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
            'ref_official_statement' => array( 'label' => 'تصویر ۹ — صورت‌حساب رسمی جمع‌وجور', 'accent' => '#2f3e53', 'soft' => '#ffffff', 'layout' => 'reference', 'table' => 'reference', 'total' => 'reference', 'frame' => 'reference' ),
        ) + $all;
        return $all;
    }

    public static function get( $slug ) {
        $all = self::choices();
        $slug = sanitize_key( (string) $slug );
        return isset( $all[ $slug ] ) ? $all[ $slug ] : $all['classic'];
    }

    public static function is_valid( $slug ) {
        $all = self::choices();
        return isset( $all[ sanitize_key( (string) $slug ) ] );
    }
}
