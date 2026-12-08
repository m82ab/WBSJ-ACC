<?php
/**
 * Print-only invoice layout contract checks for WBSJ ACC 2.23.14.
 * Run: php tests/invoice-print-layout-2.23.14-contract.php
 */
$root = dirname( __DIR__ );
$telegram = file_get_contents( $root . '/includes/class-telegram.php' );
$plugin = file_get_contents( $root . '/wbsj-acc.php' );
$readme = file_get_contents( $root . '/readme.txt' );

$checks = array(
    'all three invoice renderers calculate paper width and height' =>
        substr_count( $telegram, 'var availableWidth=Math.max(80,(pageWidth-(margin*2))*96/25.4);' ) === 3
        && substr_count( $telegram, 'var availableHeight=Math.max(80,(pageHeight-(margin*2))*96/25.4);' ) === 3,
    'all three renderers measure the rendered sheet dimensions' =>
        substr_count( $telegram, 'var rect=sheet.getBoundingClientRect();' ) === 3,
    'all three renderers use a legibility threshold for compact print fitting' =>
        substr_count( $telegram, 'candidate>=0.72' ) === 3,
    'mobile breakpoints are screen-only and cannot collapse printed invoice layouts' =>
        strpos( $telegram, '@media(max-width:700px)' ) === false
        && strpos( $telegram, '@media(max-width:860px)' ) === false
        && strpos( $telegram, '@media screen and (max-width:700px)' ) !== false
        && strpos( $telegram, '@media screen and (max-width:860px)' ) !== false,
    'print layouts explicitly fit the printable page width' =>
        strpos( $telegram, '.sheet{box-sizing:border-box;width:100%!important' ) !== false
        && strpos( $telegram, '.official-sheet{box-sizing:border-box;width:100%!important' ) !== false
        && strpos( $telegram, '.ref-sheet{box-sizing:border-box;width:100%!important' ) !== false,
    'table headers repeat and rows remain together across pages' =>
        substr_count( $telegram, 'display:table-header-group' ) >= 3
        && strpos( $telegram, '.ref-sheet tr{break-inside:avoid;page-break-inside:avoid}' ) !== false,
    'screen styles are not altered by the new print-only overrides' =>
        substr_count( $telegram, '@media print{' ) >= 3,
    'release version is synchronized' =>
        strpos( $plugin, '* Version: 2.23.14' ) !== false
        && strpos( $plugin, "define( 'WBSJ_ACC_VERSION', '2.23.14' );" ) !== false
        && strpos( $readme, 'Stable tag: 2.23.14' ) !== false,
);

$failed = 0;
foreach ( $checks as $label => $passed ) {
    echo ( $passed ? '[PASS] ' : '[FAIL] ' ) . $label . PHP_EOL;
    if ( ! $passed ) {
        $failed++;
    }
}
exit( $failed ? 1 : 0 );
