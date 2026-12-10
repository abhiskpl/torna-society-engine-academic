<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Reassign flat ownership safely with history tracking
 */
function torna_reassign_flat_owner( $flat_id, $new_owner_id, $possession_date = null ) {
    global $wpdb;

    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';

    if ( ! $possession_date ) {
        $possession_date = current_time( 'Y-m-d' );
    }

    // 1. Close existing ownership (if any)
    $wpdb->update(
        $ownerships,
        [
            'end_date'  => date( 'Y-m-d', strtotime( $possession_date . ' -1 day' ) ),
            'is_active' => 0,
        ],
        [
            'flat_id'   => $flat_id,
            'is_active'=> 1,
        ],
        [ '%s', '%d' ],
        [ '%d', '%d' ]
    );

    // 2. Insert new ownership
    $wpdb->insert(
        $ownerships,
        [
            'flat_id'         => $flat_id,
            'owner_id'        => $new_owner_id,
            'possession_date' => $possession_date,
            'end_date'        => null,
            'is_active'       => 1,
        ],
        [ '%d', '%d', '%s', '%s', '%d' ]
    );

    return true;
}
