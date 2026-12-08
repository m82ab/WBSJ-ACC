<?php

if ( 'cli' !== PHP_SAPI ) {
    exit;
}
$root = dirname( __DIR__ );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$admin = file_get_contents( $root . '/includes/class-admin.php' );
$js = file_get_contents( $root . '/admin/assets/js/admin.js' );
$checks = array(
    'plugin version is 2.23.14' => strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' )" ) !== false,
    'settings form supports multipart uploads' => strpos( $admin, 'enctype="multipart/form-data"' ) !== false,
    'media modal enqueued on explicit settings slug' => strpos( $admin, "'wbsj-acc-settings' === \$page_slug" ) !== false && strpos( $admin, 'wp_enqueue_media();' ) !== false,
    'admin script depends on media editor' => strpos( $admin, "array( 'jquery', 'media-editor' )" ) !== false,
    'direct upload field is rendered' => strpos( $admin, 'name="invoice_logo_upload"' ) !== false,
    'server handles upload into media library' => strpos( $admin, "media_handle_upload( 'invoice_logo_upload', 0 )" ) !== false,
    'server rejects non-image attachments' => strpos( $admin, '! wp_attachment_is_image( $uploaded_logo_id )' ) !== false,
    'picker handler is not gated by wp.media availability' => strpos( $js, 'if (logoSelect && logoIdInput && logoPreview)' ) !== false,
    'picker has direct upload fallback' => strpos( $js, 'logoUploadInput.click()' ) !== false,
    'picker displays status messages' => strpos( $js, 'setLogoStatus(' ) !== false,
);
$failed = array();
foreach ( $checks as $name => $ok ) {
    echo ( $ok ? 'PASS: ' : 'FAIL: ' ) . $name . PHP_EOL;
    if ( ! $ok ) { $failed[] = $name; }
}
if ( $failed ) {
    fwrite( STDERR, '2.23.14 logo upload contract failures: ' . implode( ', ', $failed ) . PHP_EOL );
    exit( 1 );
}
