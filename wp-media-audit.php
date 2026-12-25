<?php
/**
 * Plugin Name: Media Alt Review
 * Description: Review Media Library image descriptions with wp media-alt review.
 * Requires PHP: 7.4
 * Version: 1.0.0
 */
namespace TalhaUmairDev\MediaAudit;

defined( 'ABSPATH' ) || exit;

function classify( $value ): string {
    if ( null === $value ) {
        return 'absent';
    }
    if ( ! is_string( $value ) ) {
        return 'invalid';
    }
    return preg_match( '/^[\s\p{Z}\x{200B}]*$/u', $value ) ? 'blank' : 'present';
}

// Prevent spreadsheet applications from interpreting a title as a formula.
function csv_title( string $title ): string {
    return preg_match( '/^[\s\p{Z}]*[=+@-]/u', $title ) ? "'" . $title : $title;
}

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
    return;
}

/**
 * Print images whose attachment alt field needs editorial review.
 *
 * ## OPTIONS
 *
 * [--format=<format>]
 * : table, csv or json. Default table.
 *
 * [--batch=<size>]
 * : Images per database read, from 1 to 500. Default 100.
 *
 * ## EXAMPLES
 *
 *     wp media-alt review --format=csv > review.csv
 */
function review( $args, $options ): void {
    global $wpdb;
    $format = $options['format'] ?? 'table';
    $batch = filter_var( $options['batch'] ?? 100, FILTER_VALIDATE_INT );
    if ( ! in_array( $format, [ 'table', 'csv', 'json' ], true ) || $batch < 1 || $batch > 500 ) {
        \WP_CLI::error( 'Use table, csv or json and a batch size from 1 to 500.' );
    }

    $last = 0;
    $rows = [];
    do {
        // Seek by ID. Deletions during a long scan cannot shift the next offset.
        $images = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT ID, post_title FROM {$wpdb->posts}
                 WHERE ID > %d AND post_type = 'attachment'
                 AND post_status = 'inherit' AND post_mime_type LIKE %s
                 ORDER BY ID ASC LIMIT %d",
                $last, 'image/%', $batch
            )
        );
        if ( $wpdb->last_error ) {
            \WP_CLI::error( 'Attachment query failed.' );
        }
        if ( ! $images ) {
            break;
        }
        update_meta_cache( 'post', wp_list_pluck( $images, 'ID' ) );
        foreach ( $images as $image ) {
            $last = (int) $image->ID;
            $values = get_post_meta( $last, '_wp_attachment_image_alt', false );
            $status = classify( $values[0] ?? null );
            if ( 'present' === $status ) {
                continue;
            }
            $rows[] = [
                'id'     => $last,
                'status' => $status,
                'title'  => 'csv' === $format ? csv_title( $image->post_title ) : $image->post_title,
                'edit'   => admin_url( 'post.php?post=' . $last . '&action=edit' ),
            ];
        }
    } while ( count( $images ) === $batch );

    \WP_CLI\Utils\format_items( $format, $rows, [ 'id', 'status', 'title', 'edit' ] );
}

\WP_CLI::add_command( 'media-alt review', __NAMESPACE__ . '\\review' );
