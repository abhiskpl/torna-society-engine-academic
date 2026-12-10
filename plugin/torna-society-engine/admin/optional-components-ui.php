<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_admin_optional_components_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    $tab = $_GET['tab'] ?? 'parking';

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Optional Components</h1>';
    
    echo '<div style="
        display:flex;
        align-items:center;
        gap:12px;
        margin:12px 0 18px;
    ">';
    
    echo '<a href="' . esc_url( admin_url('admin.php?page=torna-owners') ) . '"
       class="button">
       ← Back to Setup
    </a>';
    
    echo '<span style="color:#64748b;font-size:13px;">
        Manage flat-level optional charges
    </span>';
    
    echo '</div>';

    echo '<h2 class="nav-tab-wrapper">';
    echo '<a class="nav-tab ' . ( $tab === 'parking' ? 'nav-tab-active' : '' ) . '" 
          href="?page=torna-optional-components&tab=parking">Parking</a>';

    echo '<a class="nav-tab ' . ( $tab === 'non_occupancy' ? 'nav-tab-active' : '' ) . '" 
          href="?page=torna-optional-components&tab=non_occupancy">Non-Occupancy</a>';
    echo '</h2>';

    if ( $tab === 'parking' ) {
        torna_admin_parking_optional_page();
    }

    if ( $tab === 'non_occupancy' ) {
        torna_admin_non_occupancy_optional_page();
    }

    echo '</div>';
    echo '</div>';
}

function torna_admin_parking_optional_page() {

    global $wpdb;

    $selected_floor = isset($_GET['floor']) ? intval($_GET['floor']) : 0;

    /* ---------- Fetch Floors ---------- */
    $floors = $wpdb->get_col(
        "SELECT DISTINCT floor_number
         FROM {$wpdb->prefix}torna_flats
         WHERE is_active = 1
         ORDER BY floor_number"
    );

    echo '<form method="get" style="margin-bottom:16px;">';
    echo '<input type="hidden" name="page" value="torna-optional-components">';
    echo '<input type="hidden" name="tab" value="parking">';

    echo '<label><strong>Select Floor:</strong></label> ';
    echo '<select name="floor">';
    echo '<option value="">— Select Floor —</option>';

    foreach ( $floors as $floor ) {
        echo '<option value="' . esc_attr($floor) . '" ' . selected($selected_floor, $floor, false) . '>';
        echo 'Floor ' . esc_html($floor);
        echo '</option>';
    }

    echo '</select> ';
    echo '<button class="button">Load</button>';
    echo '</form>';

    /* ---------- No floor selected ---------- */
    if ( ! $selected_floor ) {
        echo '<p style="color:#64748b;">Please select a floor to manage parking.</p>';
        return;
    }

    /* ---------- Fetch Flats for Floor ---------- */
    $flats = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT 
                f.flat_id,
                f.flat_number,
                f.floor_number,
                COALESCE(o2.numeric_value,0) AS two_wheeler,
                COALESCE(o4.numeric_value,0) AS four_wheeler
            FROM {$wpdb->prefix}torna_flats f
            JOIN {$wpdb->prefix}torna_flat_ownerships ow
                 ON ow.flat_id = f.flat_id
                AND ow.is_active = 1
                AND ow.end_date IS NULL
            JOIN {$wpdb->prefix}torna_owners o
                 ON o.owner_id = ow.owner_id
            LEFT JOIN {$wpdb->prefix}torna_flat_optional_components o2
                 ON o2.flat_id = f.flat_id AND o2.component_code = 'PARKING_2W'
            LEFT JOIN {$wpdb->prefix}torna_flat_optional_components o4
                 ON o4.flat_id = f.flat_id AND o4.component_code = 'PARKING_4W'
            WHERE f.is_active = 1
              AND f.flat_type = 'normal'
              AND f.occupancy_status IN ('self_occupied','rented')
              AND o.owner_type = 'individual'
              AND f.floor_number = %d
            ORDER BY CAST(f.flat_number AS UNSIGNED)
            ",
            $selected_floor
        )
    );

    if ( empty( $flats ) ) {
        echo '<p>No flats found on this floor.</p>';
        return;
    }

    echo '<div class="torna-parking-list">';

    foreach ( $flats as $f ) {

        echo '<form method="post" class="torna-parking-row">';
        wp_nonce_field( 'torna_save_parking_' . $f->flat_id );

        echo '<div class="torna-flat-label">';
        echo 'Flat ' . esc_html( $f->flat_number );
        echo '</div>';

        echo '<div class="torna-inline-field">';
        echo '<span>2W:</span>';
        echo '<input type="number" min="0" max="9"
                name="two_wheeler"
                value="' . esc_attr($f->two_wheeler) . '"
                class="torna-input-xs">';
        echo '</div>';

        echo '<div class="torna-inline-field">';
        echo '<span>4W:</span>';
        echo '<input type="number" min="0" max="9"
                name="four_wheeler"
                value="' . esc_attr($f->four_wheeler) . '"
                class="torna-input-xs">';
        echo '</div>';

        echo '<input type="hidden" name="flat_id" value="' . intval($f->flat_id) . '">';
        echo '<input type="hidden" name="action" value="save_parking">';

        echo '<button type="submit" class="button button-primary button-small">
                Save
              </button>';

        echo '</form>';
    }

    echo '</div>';
}


// function torna_admin_parking_optional_page() {

//     global $wpdb;

//     $flats = $wpdb->get_results("
//         SELECT f.flat_id, f.flat_number,
//               COALESCE(o2.numeric_value,0) AS two_wheeler,
//               COALESCE(o4.numeric_value,0) AS four_wheeler
//         FROM {$wpdb->prefix}torna_flats f
//         LEFT JOIN {$wpdb->prefix}torna_flat_optional_components o2
//             ON o2.flat_id = f.flat_id AND o2.component_code = 'PARKING_2W'
//         LEFT JOIN {$wpdb->prefix}torna_flat_optional_components o4
//             ON o4.flat_id = f.flat_id AND o4.component_code = 'PARKING_4W'
//         WHERE f.is_active = 1
//         ORDER BY CAST(f.flat_number AS UNSIGNED)
//     ");

//     echo '<table class="widefat striped">';
//     echo '<thead>
//         <tr>
//             <th>Flat</th>
//             <th>2-Wheeler</th>
//             <th>4-Wheeler</th>
//             <th>Action</th>
//         </tr>
//     </thead><tbody>';

//     foreach ( $flats as $f ) {

//         echo '<tr><form method="post">';
//         wp_nonce_field( 'torna_save_parking_' . $f->flat_id );

//         echo '<td>' . esc_html( $f->flat_number ) . '</td>';

//         echo '<td><input type="number" min="0" name="two_wheeler"
//                 value="' . esc_attr( $f->two_wheeler ) . '" class="torna-input-xs"></td>';

//         echo '<td><input type="number" min="0" name="four_wheeler"
//                 value="' . esc_attr( $f->four_wheeler ) . '" class="torna-input-xs"></td>';

//         echo '<td>
//             <input type="hidden" name="flat_id" value="' . $f->flat_id . '">
//             <input type="hidden" name="action" value="save_parking">
//             <input type="submit" class="button button-primary button-small" value="Save">
//         </td>';

//         echo '</form></tr>';
//     }

//     echo '</tbody></table>';
// }

function torna_admin_non_occupancy_optional_page() {

    global $wpdb;

    $flats = $wpdb->get_results("
        SELECT 
            f.flat_id,
            f.flat_number,
            f.occupancy_status,
            COALESCE(o.is_enabled, 0) AS is_enabled
        FROM {$wpdb->prefix}torna_flats f
        LEFT JOIN {$wpdb->prefix}torna_flat_optional_components o
            ON o.flat_id = f.flat_id
           AND o.component_code = 'NON_OCCUPANCY'
        WHERE f.is_active = 1 AND f.occupancy_status = 'rented'
        ORDER BY CAST(f.flat_number AS UNSIGNED)
    ");

    echo '<table class="widefat striped">';
    echo '<thead>
        <tr>
            <th>Flat</th>
            <th>Occupancy</th>
            <th>Non-Occupancy Charges</th>
            <th>Action</th>
        </tr>
    </thead><tbody>';

    foreach ( $flats as $f ) {

        $disabled = $f->occupancy_status !== 'rented';

        echo '<tr><form method="post">';
        wp_nonce_field( 'torna_save_non_occupancy_' . $f->flat_id );

        echo '<td>' . esc_html( $f->flat_number ) . '</td>';
        echo '<td>' . esc_html( ucfirst( str_replace('_',' ', $f->occupancy_status ) ) ) . '</td>';

        echo '<td>';
        echo '<input type="checkbox" name="enabled" value="1"
                ' . checked( $f->is_enabled, 1, false ) . '
                ' . disabled( $disabled, true, false ) . '>';

        if ( $disabled ) {
            echo '<br><small style="color:#999;">Only for rented flats</small>';
        }

        echo '</td>';

        echo '<td>
            <input type="hidden" name="flat_id" value="' . intval( $f->flat_id ) . '">
            <input type="hidden" name="action" value="save_non_occupancy">
            <input type="submit" class="button button-small button-primary" value="Save">
        </td>';

        echo '</form></tr>';
    }

    echo '</tbody></table>';
}

add_action( 'admin_init', 'torna_handle_parking_save' );

function torna_handle_parking_save() {

    // Only handle our action
    if ( ($_POST['action'] ?? '') !== 'save_parking' ) {
        return;
    }

    // Capability check (MANDATORY)
    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    $flat_id = intval( $_POST['flat_id'] ?? 0 );

    if ( ! $flat_id ) {
        wp_die( 'Invalid flat.' );
    }

    // Nonce check (safe)
    if (
        empty( $_POST['_wpnonce'] ) ||
        ! wp_verify_nonce( $_POST['_wpnonce'], 'torna_save_parking_' . $flat_id )
    ) {
        wp_die( 'Invalid request.' );
    }

    global $wpdb;

    // Sanitize & normalize values (no negatives)
    $two_wheeler  = max( 0, intval( $_POST['two_wheeler'] ?? 0 ) );
    $four_wheeler = max( 0, intval( $_POST['four_wheeler'] ?? 0 ) );

    $table = $wpdb->prefix . 'torna_flat_optional_components';

    // 2-Wheeler Parking
    $wpdb->replace(
        $table,
        [
            'flat_id'         => $flat_id,
            'component_code'  => 'PARKING_2W',
            'numeric_value'   => $two_wheeler,
            'is_enabled'      => $two_wheeler > 0 ? 1 : 0,
            'updated_on'      => current_time( 'mysql' ),
        ],
        [ '%d', '%s', '%d', '%d', '%s' ]
    );

    // 4-Wheeler Parking
    $wpdb->replace(
        $table,
        [
            'flat_id'         => $flat_id,
            'component_code'  => 'PARKING_4W',
            'numeric_value'   => $four_wheeler,
            'is_enabled'      => $four_wheeler > 0 ? 1 : 0,
            'updated_on'      => current_time( 'mysql' ),
        ],
        [ '%d', '%s', '%d', '%d', '%s' ]
    );

    // Redirect back to parking tab
    wp_redirect(
        admin_url( 'admin.php?page=torna-optional-components&tab=parking' )
    );
    exit;
}

add_action( 'admin_init', 'torna_handle_non_occupancy_save' );

function torna_handle_non_occupancy_save() {

    if ( ($_POST['action'] ?? '') !== 'save_non_occupancy' ) {
        return;
    }

    $flat_id = intval( $_POST['flat_id'] );

    if ( ! wp_verify_nonce(
        $_POST['_wpnonce'] ?? '',
        'torna_save_non_occupancy_' . $flat_id
    ) ) {
        wp_die( 'Invalid request.' );
    }

    global $wpdb;

    // Fetch occupancy
    $occupancy = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT occupancy_status
             FROM {$wpdb->prefix}torna_flats
             WHERE flat_id = %d",
            $flat_id
        )
    );

    // Safety: only rented flats allowed
    if ( $occupancy !== 'rented' ) {
        wp_redirect(
            admin_url( 'admin.php?page=torna-optional-components&tab=non_occupancy' )
        );
        exit;
    }

    $enabled = isset( $_POST['enabled'] ) ? 1 : 0;

    $wpdb->replace(
        $wpdb->prefix . 'torna_flat_optional_components',
        [
            'flat_id'        => $flat_id,
            'component_code'=> 'NON_OCCUPANCY',
            'numeric_value' => null,
            'is_enabled'    => $enabled,
            'updated_on'    => current_time( 'mysql' ),
        ],
        [ '%d','%s','%d','%d','%s' ]
    );

    wp_redirect(
        admin_url( 'admin.php?page=torna-optional-components&tab=non_occupancy' )
    );
    exit;
}
