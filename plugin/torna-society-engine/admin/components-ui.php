<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_redirect_component_rates( $args = [] ) {
    wp_redirect(
        add_query_arg(
            $args,
            admin_url( 'admin.php?page=torna-maintenance-rates' )
        )
    );
    exit;
}

function torna_component_rate_changed( $component_id, $new ) {
    global $wpdb;

    $rates = $wpdb->prefix . 'torna_maintenance_component_rates';

    $current = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT default_amount, applies_to, is_optional, effective_from
            FROM $rates
            WHERE component_master_id = %d
              AND is_active = 1
            LIMIT 1
            ",
            $component_id
        ),
        ARRAY_A
    );

    if ( ! $current ) {
        return true; // no rate exists → must insert
    }

    return (
        floatval($current['default_amount']) !== floatval($new['amount']) ||
        $current['applies_to']            !== $new['applies_to'] ||
        intval($current['is_optional'])  !== intval(isset($new['is_optional'])) ||
        $current['effective_from']        !== $new['effective_from']
    );
}


function torna_admin_component_rates_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $components = $wpdb->prefix . 'torna_maintenance_components';
    $rates      = $wpdb->prefix . 'torna_maintenance_component_rates';

    $rows = $wpdb->get_results(
        "
        SELECT
            c.component_id,
            c.component_name,
            c.component_code,
            c.reporting_group,
            c.is_active,
            r.default_amount,
            r.applies_to,
            r.is_optional,
            r.effective_from
        FROM $components c
        LEFT JOIN $rates r
            ON r.component_master_id = c.component_id
           AND r.is_active = 1
        ORDER BY c.reporting_group, c.component_name
        "
    );

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';

    /* =====================================================
     * HEADER
     * ===================================================== */
    echo '<div class="torna-page-header">';
    echo '<div class="torna-page-title">';
    echo '<h1>Maintenance Component Rates</h1>';
    echo '<p class="torna-page-sub">
            Configure billing rules for maintenance components.
            Changes apply to future bills only.
          </p>';
    echo '</div>';
    echo '</div>';

    torna_render_setup_tabs();

    /* =====================================================
     * INFO CARD
     * ===================================================== */
    echo '<div class="torna-info-card torna-info-warn">';
    echo '<strong>Important:</strong><br>';
    echo 'Rate changes will affect only future maintenance bills.
          Previously generated bills remain unchanged.';
    echo '</div>';

    if ( isset($_GET['msg']) ) {
        echo '<div class="torna-success-card">';
        echo '<div class="torna-success-title">Changes saved successfully.</div>';
        echo '<div class="torna-success-sub">Rate configuration updated.</div>';
        echo '</div>';
    }

    /* =====================================================
     * ADD COMPONENT
     * ===================================================== */
    echo '<div class="torna-form-card" style="margin-bottom:24px;">';
    echo '<div class="torna-section-title">Add New Component</div>';

    echo '<details style="margin-top:12px;">';
    echo '<summary class="torna-btn-utility">➕ Add Component</summary>';

    echo '<form method="post" style="margin-top:16px;">';
    wp_nonce_field('torna_add_component');
    echo '<input type="hidden" name="action" value="add_component">';

    echo '<div class="torna-form-grid">';

    echo '<div class="torna-field">
            <label>Name</label>
            <input required name="component_name">
          </div>';

    echo '<div class="torna-field">
            <label>Group</label>
            <select name="reporting_group" required>
                <option value="">Select Category</option>
                <option value="Utility Charges">Utility Charges</option>
                <option value="Service Charges">Service Charges</option>
                <option value="Repairs and Maintenance">Repairs and Maintenance</option>
                <option value="Reserve Fund">Reserve Fund</option>
                <option value="Administrative Charges">Administrative Charges</option>
                <option value="Miscellaneous">Miscellaneous</option>
            </select>
          </div>';


    echo '<div class="torna-field">
            <label>Rate</label>
            <input type="number" step="0.01" name="amount" required>
          </div>';

    echo '<div class="torna-field">
            <label>Applies To</label>
            <select name="applies_to">
                <option value="all">All</option>
                <option value="self_occupied">Self Occupied</option>
                <option value="rented">Rented</option>
            </select>
          </div>';

    echo '<div class="torna-field">
            <label>Optional</label>
            <input type="checkbox" name="is_optional">
          </div>';

    echo '<div class="torna-field">
            <label>Effective From</label>
            <input type="date" name="effective_from" value="' . date('Y-m-01') . '">
          </div>';

    echo '</div>';

    echo '<div class="torna-form-actions">';
    echo '<button class="torna-btn-primary">Create Component</button>';
    echo '</div>';

    echo '</form>';
    echo '</details>';
    echo '</div>';

    /* =====================================================
     * RATE TABLE
     * ===================================================== */
    echo '<form method="post">';
    wp_nonce_field( 'torna_save_rates' );
    echo '<input type="hidden" name="torna_action" value="save_rates">';

    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>Group</th>
                <th>Component</th>
                <th>Rate</th>
                <th>Applies</th>
                <th>Optional</th>
                <th>Effective</th>
                <th>Action</th>
            </tr>
          </thead>';
    echo '<tbody>';

    $prev_group = '';

    foreach ( $rows as $r ) {

        if ( $prev_group !== $r->reporting_group ) {
            echo '<tr class="torna-group-row">';
            echo '<td colspan="7"><strong>' . esc_html($r->reporting_group) . '</strong></td>';
            echo '</tr>';
            $prev_group = $r->reporting_group;
        }

        echo '<tr>';

        echo '<td data-label="Group">' . esc_html($r->reporting_group) . '</td>';

        echo '<td data-label="Component">';
        echo esc_html($r->component_name);
        if ( ! $r->is_active ) {
            echo '<br><small style="color:var(--torna-danger);">(Inactive)</small>';
        }
        echo '</td>';

        echo '<td data-label="Rate">';
        echo '<input
                type="number"
                step="0.01"
                class="torna-rate-input"
                name="rate[' . $r->component_id . '][amount]"
                value="' . esc_attr($r->default_amount) . '">';
        echo '<div class="torna-rate-actions">';
        echo '<a href="' . esc_url(
            admin_url(
                'admin.php?page=torna-component-rate-history&component_id=' . $r->component_id
            )
        ) . '">View rate history</a>';
        echo '</div>';
        echo '</td>';

        echo '<td data-label="Applies">';
        echo '<select name="rate[' . $r->component_id . '][applies_to]">
                <option value="all" ' . selected($r->applies_to,'all',false) . '>All</option>
                <option value="self_occupied" ' . selected($r->applies_to,'self_occupied',false) . '>Self</option>
                <option value="rented" ' . selected($r->applies_to,'rented',false) . '>Rented</option>
              </select>';
        echo '</td>';

        echo '<td data-label="Optional">';
        echo '<input type="checkbox"
                name="rate[' . $r->component_id . '][is_optional]"
                ' . checked($r->is_optional,1,false) . '>';
        echo '</td>';

        echo '<td data-label="Effective">';
        echo '<input type="date"
                name="rate[' . $r->component_id . '][effective_from]"
                value="' . esc_attr($r->effective_from) . '">';
        echo '</td>';

        $toggle_url = wp_nonce_url(
            admin_url(
                'admin.php?page=torna-maintenance-rates&action=' .
                ( $r->is_active ? 'deactivate' : 'activate' ) .
                '&component_id=' . $r->component_id
            ),
            'torna_toggle_component'
        );

        echo '<td data-label="Action">';
        echo '<a href="' . esc_url($toggle_url) . '" class="torna-btn-utility torna-btn-small">';
        echo $r->is_active ? 'Deactivate' : 'Activate';
        echo '</a>';
        echo '</td>';

        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';

    echo '<div class="torna-form-actions" style="margin-top:20px;">';
    echo '<button type="submit" class="torna-btn-primary torna-btn-large">';
    echo 'Save Rate Changes';
    echo '</button>';
    echo '</div>';

    echo '</form>';

    echo '</div>';
    echo '</div>';
}

add_action( 'admin_init', 'torna_handle_component_rates_post', 1 );

function torna_handle_component_rates_post() {

    if ( ! is_admin() ) {
        return;
    }

    if ( ($_GET['page'] ?? '') !== 'torna-maintenance-rates' ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die('Access denied.');
    }

    global $wpdb;

    $components = $wpdb->prefix . 'torna_maintenance_components';
    $rates      = $wpdb->prefix . 'torna_maintenance_component_rates';

    /* =========================
       1️⃣ ADD COMPONENT
    ========================= */
    if ( ($_POST['action'] ?? '') === 'add_component' ) {

        check_admin_referer( 'torna_add_component' );

        $name  = sanitize_text_field($_POST['component_name']);
        $group = sanitize_text_field($_POST['reporting_group']);
        $code  = strtoupper(preg_replace('/[^A-Z0-9]+/', '_', $name));

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT component_id FROM $components WHERE component_code = %s",
                $code
            )
        );

        if ( ! $exists ) {

            $wpdb->insert(
                $components,
                [
                    'component_code'  => $code,
                    'component_name'  => $name,
                    'reporting_group' => $group,
                    'is_active'       => 1,
                ],
                [ '%s','%s','%s','%d' ]
            );

            $component_id = $wpdb->insert_id;

            $wpdb->insert(
                $rates,
                [
                    'component_master_id' => $component_id,
                    'default_amount'      => floatval($_POST['amount']),
                    'applies_to'          => sanitize_text_field($_POST['applies_to']),
                    'is_optional'         => isset($_POST['is_optional']) ? 1 : 0,
                    'effective_from'      => sanitize_text_field($_POST['effective_from']),
                    'is_active'           => 1,
                ],
                [ '%d','%f','%s','%d','%s','%d' ]
            );
        }

        torna_redirect_component_rates(['msg' => 'added']);
    }

    /* =========================
       2️⃣ SAVE RATES
    ========================= */
    if ( ($_POST['torna_action'] ?? '') === 'save_rates' ) {

        check_admin_referer( 'torna_save_rates' );

        if ( empty($_POST['rate']) ) {
            torna_redirect_component_rates();
        }

        foreach ( $_POST['rate'] as $component_id => $data ) {

            $component_id = intval($component_id);

            $current = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT * FROM $rates WHERE component_master_id = %d",
                    $component_id
                ),
                ARRAY_A
            );

            if ( ! $current ) {
                continue;
            }

            $new_amount   = floatval($data['amount']);
            $new_applies  = sanitize_text_field($data['applies_to']);
            $new_optional = isset($data['is_optional']) ? 1 : 0;
            $new_effect   = sanitize_text_field($data['effective_from']);

            $changed =
                floatval($current['default_amount']) !== $new_amount ||
                $current['applies_to'] !== $new_applies ||
                intval($current['is_optional']) !== $new_optional ||
                $current['effective_from'] !== $new_effect;

            if ( ! $changed ) {
                continue;
            }

            /* 1️⃣ Save history */
            $wpdb->insert(
                $wpdb->prefix . 'torna_component_rate_history',
                [
                    'component_master_id' => $component_id,
                    'rate_amount'         => $current['default_amount'],
                    'effective_from'      => $current['effective_from'],
                    'changed_by'          => get_current_user_id(),
                    'change_reason'       => 'Manual update',
                    'created_on'          => current_time('mysql'),
                ],
                [ '%d','%f','%s','%d','%s','%s' ]
            );

            /* 2️⃣ Update current */
            $wpdb->update(
                $rates,
                [
                    'default_amount' => $new_amount,
                    'applies_to'     => $new_applies,
                    'is_optional'    => $new_optional,
                    'effective_from' => $new_effect,
                ],
                [ 'component_master_id' => $component_id ],
                [ '%f','%s','%d','%s' ],
                [ '%d' ]
            );
        }

        torna_redirect_component_rates(['msg' => 'updated']);
    }
}

add_action( 'admin_init', 'torna_handle_component_actions', 1 );

function torna_handle_component_actions() {

    if ( ! is_admin() ) {
        return;
    }

    if ( ($_GET['page'] ?? '') !== 'torna-maintenance-rates' ) {
        return;
    }

    if ( empty($_GET['action']) || empty($_GET['component_id']) ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die('Access denied.');
    }

    $action = sanitize_text_field($_GET['action']);
    $cid    = intval($_GET['component_id']);

    if ( ! in_array( $action, ['activate','deactivate'], true ) ) {
        return;
    }

    if ( ! wp_verify_nonce(
        $_GET['_wpnonce'] ?? '',
        'torna_toggle_component'
    ) ) {
        wp_die('Invalid request.');
    }

    global $wpdb;

    $components = $wpdb->prefix . 'torna_maintenance_components';
    $rates      = $wpdb->prefix . 'torna_maintenance_component_rates';

    if ( $action === 'deactivate' ) {

        $wpdb->update(
            $components,
            ['is_active' => 0],
            ['component_id' => $cid]
        );

        $wpdb->update(
            $rates,
            ['is_active' => 0],
            ['component_master_id' => $cid]
        );

    } else {

        $wpdb->update(
            $components,
            ['is_active' => 1],
            ['component_id' => $cid]
        );

    }

    torna_redirect_component_rates(['msg' => 'State Changed']);
}


function torna_admin_component_rate_history_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    $component_id = intval( $_GET['component_id'] ?? 0 );

    if ( ! $component_id ) {
        wp_die( 'Invalid component.' );
    }

    global $wpdb;

    $component = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT component_name, reporting_group 
             FROM {$wpdb->prefix}torna_maintenance_components
             WHERE component_id = %d",
            $component_id
        )
    );

    $history = torna_get_component_rate_history( $component_id );

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';

    /* ================================
       HEADER
    ================================= */
    echo '<div class="torna-page-header">';
    echo '<div class="torna-page-title">';
    echo '<h1>Rate History</h1>';

    if ( $component ) {
        echo '<p class="torna-page-sub">
                ' . esc_html( $component->component_name ) . '
                <span style="color:var(--torna-muted);">
                (' . esc_html( $component->reporting_group ) . ')
                </span>
              </p>';
    }

    echo '</div>';

    echo '<div class="torna-page-actions">';
    echo '<a href="' . esc_url( admin_url('admin.php?page=torna-maintenance-rates') ) . '" 
             class="torna-btn-utility torna-btn-small">
            ← Back to Rates
          </a>';
    echo '</div>';
    echo '</div>';

    /* ================================
       TABLE CARD
    ================================= */
    echo '<div class="torna-form-card" style="margin-top:20px;">';

    if ( $history ) {

        echo '<table class="widefat striped">';
        echo '<thead>
                <tr>
                    <th>Rate</th>
                    <th>Effective From</th>
                    <th>Changed On</th>
                    <th>Changed By</th>
                    <th>Reason</th>
                </tr>
              </thead>';
        echo '<tbody>';

        foreach ( $history as $h ) {

            echo '<tr>';

            echo '<td>
                    <strong style="color:var(--torna-primary);">
                        ₹' . number_format( $h->rate_amount, 2 ) . '
                    </strong>
                  </td>';

            echo '<td>' . esc_html( $h->effective_from ) . '</td>';

            echo '<td style="color:var(--torna-muted);">
                    ' . esc_html( $h->created_on ) . '
                  </td>';

            echo '<td>
                    ' . esc_html( $h->changed_by ?: 'System' ) . '
                  </td>';

            echo '<td style="color:var(--torna-muted);">
                    ' . esc_html( $h->change_reason ?: '—' ) . '
                  </td>';

            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';

    } else {

        echo '<div class="torna-empty-state">';
        echo '<div class="torna-empty-title">No Rate Changes Recorded</div>';
        echo '<div class="torna-empty-sub">
                This component has not undergone any rate revisions yet.
              </div>';
        echo '</div>';
    }

    echo '</div>'; // card
    echo '</div>'; // app shell
    echo '</div>'; // wrap
}


function torna_get_component_rate_history( $component_id ) {
    global $wpdb;

    return $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                rate_amount,
                effective_from,
                created_on,
                changed_by,
                change_reason
            FROM {$wpdb->prefix}torna_component_rate_history
            WHERE component_master_id = %d
            ORDER BY created_on DESC
            ",
            $component_id
        )
    );
}





