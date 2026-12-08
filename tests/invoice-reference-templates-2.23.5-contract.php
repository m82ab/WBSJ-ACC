<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ ); }
if ( ! function_exists( 'sanitize_key' ) ) { function sanitize_key( $key ) { $key = strtolower( (string) $key ); return preg_replace( '/[^a-z0-9_\-]/', '', $key ); } }
require_once dirname( __DIR__ ) . '/includes/class-invoice-templates.php';
$all = WBSJ_ACC_Invoice_Templates::choices();
$need = array('ref_official_classic','ref_service_navy_gold','ref_commercial_proposal','ref_qr_compact','ref_banded_black','ref_capsule_compact','ref_invoice_receipt','ref_green_summary','ref_official_statement');
foreach ( $need as $slug ) { if ( ! isset( $all[ $slug ] ) ) { fwrite(STDERR, 'Missing ' . $slug . PHP_EOL); exit(1); } }
echo 'ok';
