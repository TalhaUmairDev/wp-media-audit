<?php
namespace TalhaUmairDev\MediaAudit;
if ( PHP_SAPI !== 'cli' ) {
    exit;
}
define( 'ABSPATH', __DIR__ );
require dirname( __DIR__ ) . '/wp-media-audit.php';

$cases = [
    [ null, 'absent' ],
    [ '', 'blank' ],
    [ " \t\n", 'blank' ],
    [ "\u{00A0}\u{200B}", 'blank' ],
    [ '0', 'present' ],
    [ 'نیلی گاڑی', 'present' ],
    [ [], 'invalid' ],
];
foreach ( $cases as [ $value, $expected ] ) {
    if ( classify( $value ) !== $expected ) {
        throw new \RuntimeException( 'Classification failed for ' . $expected );
    }
}
foreach ( [ '=A1', ' +1', "\t@sum", '-42' ] as $title ) {
    if ( csv_title( $title ) !== "'" . $title ) {
        throw new \RuntimeException( 'Unsafe CSV title' );
    }
}
if ( 'Cover' !== csv_title( 'Cover' ) ) {
    throw new \RuntimeException( 'Plain title changed' );
}
echo "12 checks passed\n";
