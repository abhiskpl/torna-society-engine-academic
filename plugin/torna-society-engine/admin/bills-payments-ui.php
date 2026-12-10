<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Torna_Maintenance_Bills_Table extends WP_List_Table {

    public function get_columns() {
        return [
            'bill_number' => 'Bill No',
            'flat_number' => 'Flat',
            'bill_month'  => 'Month',
            'total'       => 'Amount',
            'status'      => 'Status',
            'due_date'    => 'Due Date',
            'generated'   => 'Generated',
        ];
    }

    protected function get_sortable_columns() {
        return [
            'bill_number' => [ 'bill_number', false ],
            'flat_number' => [ 'flat_number', false ],
            'bill_month'  => [ 'bill_month', false ],
            'total'       => [ 'total_amount', false ],
            'status'      => [ 'bill_status', false ],
        ];
    }
    

    protected function column_flat_number( $item ) {
        return 'Flat ' . esc_html( $item['flat_number'] );
    }

    public function prepare_items() {
    
        global $wpdb;
    
        $bills = $wpdb->prefix . 'torna_maintenance_bills';
        $flats = $wpdb->prefix . 'torna_flats';
    
        $per_page = 20;
        $paged    = $this->get_pagenum();
        $offset   = ( $paged - 1 ) * $per_page;
    
        // -------------------------
        // Filters
        // -------------------------
        $month  = $_GET['month']  ?? '';
        $status = $_GET['status'] ?? '';
    
        $where  = "WHERE b.is_active = 1";
        $params = [];
    
        if ( $month ) {
            $where   .= " AND b.bill_month = %s";
            $params[] = sanitize_text_field( $month );
        }
    
        if ( $status ) {
            $where   .= " AND b.bill_status = %s";
            $params[] = sanitize_text_field( $status );
        }
    
        // -------------------------
        // Ordering (Fully Qualified)
        // -------------------------
        $orderby_map = [
            'bill_number' => 'b.bill_number',
            'flat_number' => 'f.flat_number',
            'bill_month'  => 'b.bill_month',
            'total'       => 'b.total_amount',
            'status'      => 'b.bill_status',
        ];
            
        $orderby_key = $_GET['orderby'] ?? 'bill_month';
    
        if ( ! array_key_exists( $orderby_key, $orderby_map ) ) {
            $orderby_key = 'bill_month';
        }
    
        $order = strtoupper( $_GET['order'] ?? 'DESC' );
        $order = $order === 'ASC' ? 'ASC' : 'DESC';
    
        $orderby_sql = $orderby_map[ $orderby_key ];
        
        error_log(print_r($_GET, true));
    
        // -------------------------
        // Main Query
        // -------------------------
        $sql = "
            SELECT
                b.bill_id,
                b.bill_number,
                f.flat_number,
                b.bill_month,
                b.total_amount,
                b.bill_status,
                b.due_date,
                b.generated_on
            FROM $bills b
            JOIN $flats f ON f.flat_id = b.flat_id
            $where
            ORDER BY $orderby_sql $order
            LIMIT %d OFFSET %d
        ";
    
        $prepare_args = array_merge( $params, [ $per_page, $offset ] );
    
        $this->items = $wpdb->get_results(
            $wpdb->prepare( $sql, $prepare_args ),
            ARRAY_A
        );
    
        // -------------------------
        // Count Query (Matches Structure)
        // -------------------------
        $count_sql = "
            SELECT COUNT(*)
            FROM $bills b
            JOIN $flats f ON f.flat_id = b.flat_id
            $where
        ";
    
        $total_items = $params
            ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) )
            : $wpdb->get_var( $count_sql );
    
        $this->set_pagination_args( [
            'total_items' => (int) $total_items,
            'per_page'    => $per_page,
        ] );
    
        $this->_column_headers = [
            $this->get_columns(),
            [],
            $this->get_sortable_columns()
        ];
    }


    protected function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'total':
                return '<strong>₹' . number_format( $item['total_amount'], 2 ) . '</strong>';
            case 'status':
                $cls = 'torna-bill-status torna-status-' . esc_attr( $item['bill_status'] );
                return '<span class="' . $cls . '">' .
                    ucwords(str_replace('_',' ', $item['bill_status'])) .
                    '</span>';
            case 'generated':
                return date( 'd-m-Y', strtotime( $item['generated_on'] ) );
            default:
                return esc_html( $item[ $column_name ] ?? '' );
        }
    }
    
    protected function column_bill_number( $item ) {

        $preview_url = admin_url(
            'admin.php?page=torna-bill-preview&bill_id=' . intval( $item['bill_id'] )
        );
    
        $edit_url = admin_url(
            'admin.php?page=torna-bill-components&bill_id=' . intval( $item['bill_id'] )
        );
    
        $status_class = 'torna-status-' . $item['bill_status'];
    
        $actions  = '<div style="margin-top:4px;font-size:12px;">';
        $actions .= '<a href="' . esc_url( $preview_url ) . '">Preview</a>';
    
        if ( $item['bill_status'] === 'generated' ) {
            $actions .= ' · <a href="' . esc_url( $edit_url ) . '">Edit</a>';
        }
    
        $actions .= '</div>';
    
        return '
            <div class="torna-bill-primary">
                <strong>' . esc_html( $item['bill_number'] ?: '—' ) . '</strong>
                <div class="torna-bill-mobile-summary">
                    Flat ' . esc_html( $item['flat_number'] ) . ' · ' .
                    esc_html( date( 'M Y', strtotime( $item['bill_month'] . '-01' ) ) ) .
                    ' · ₹' . number_format( $item['total_amount'], 2 ) . '
                    · <span class="torna-bill-status ' . esc_attr( $status_class ) . '">' .
                        esc_html( ucfirst(str_replace('_',' ', $item['bill_status'])) ) .
                    '</span>
                </div>
                ' . $actions . '
            </div>
        ';
    }

}

function torna_admin_bills_placeholder() {
    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }
    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Maintenance Bills</h1>';
    if ( isset($_GET['published']) ) {
        echo '<div class="notice notice-success is-dismissible">
            <p>Bill published successfully.</p>
        </div>';
    }
    if ( isset($_GET['bulk_done']) ) {

        $count = intval($_GET['bulk_done']);
    
        echo '<div class="notice notice-success is-dismissible">
            <p>' . $count . ' bills published successfully.</p>
        </div>';
    }
    torna_render_billing_tabs();
    $export_url = add_query_arg(
        [
            'page'   => 'torna-bills',
            'export' => 'csv',
            'month'  => $_GET['month']  ?? '',
            'status' => $_GET['status'] ?? '',
        ],
        admin_url( 'admin.php' )
    );

    echo '<a href="' . esc_url( $export_url ) . '" 
          class="torna-btn-utility">
            Export CSV
        </a>';
    torna_bills_filter_bar();

    $table = new Torna_Maintenance_Bills_Table();
    $table->prepare_items();
    $table->display();

    echo '</div></div>';
}

// Generate Monthly Maintenance Bills (Manager Action)

function torna_admin_generate_bills_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $bills_table = $wpdb->prefix . 'torna_maintenance_bills';

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Generate Maintenance Bills</h1>';
    torna_render_billing_tabs();

    /* =========================
       HANDLE GENERATE
    ========================== */
    if (
        isset( $_POST['torna_generate_bills_nonce'] ) &&
        wp_verify_nonce( $_POST['torna_generate_bills_nonce'], 'torna_generate_bills' )
    ) {

        $billing_month = sanitize_text_field( $_POST['billing_month'] ?? '' );

        if ( preg_match( '/^\d{4}-\d{2}$/', $billing_month ) ) {

            $result = torna_generate_monthly_bills( $billing_month );

            if ( $result ) {
                echo '<div class="notice notice-success"><p>
                    Bills generated (new flats only) for <strong>' . esc_html( $billing_month ) . '</strong>.
                </p></div>';
            }
        }
    }

    /* =========================
       HANDLE BULK PUBLISH
    ========================== */
    if (
        isset( $_POST['torna_bulk_publish_nonce'] ) &&
        wp_verify_nonce( $_POST['torna_bulk_publish_nonce'], 'torna_bulk_publish' )
    ) {

        $month = sanitize_text_field( $_POST['publish_month'] ?? '' );

        if ( $month ) {

            $updated = $wpdb->query(
                $wpdb->prepare(
                    "UPDATE $bills_table
                     SET bill_status = 'published'
                     WHERE bill_month = %s
                     AND bill_status = 'generated'
                     AND is_active = 1",
                    $month
                )
            );

            /* =========================
               AUTO ADJUST ADVANCE
            ========================== */
            $bills = $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT bill_id FROM $bills_table
                     WHERE bill_month = %s
                     AND bill_status = 'published'
                     AND is_active = 1",
                    $month
                )
            );

            foreach ( $bills as $bill_id ) {
                do_action( 'torna_auto_adjust_advance', $bill_id );
            }

            echo '<div class="notice notice-success"><p>'
                . intval($updated)
                . ' bills published successfully for <strong>'
                . esc_html($month)
                . '</strong>.</p></div>';
        }
    }

    /* =========================
       UI
    ========================== */

    /* ============================================================
     * FLAT-WISE BILLING TOOLS
     * ============================================================ */

    echo '<div class="torna-form-card torna-form-card-centered" style="margin-top:20px;">';
    echo '<h2>New Flats Missing Bill Generation / Reset Tool</h2>';
    echo '<p>⚠️ WARNING: Use only if new flat added, Esle use monthly billing tool</p>';
    
    echo '<form method="post">';
    wp_nonce_field('torna_flat_tools','torna_flat_tools_nonce');
    
    /* ---------- FLAT SELECT ---------- */
    echo '<div class="torna-field">';
    echo '<label>Select Flat</label>';
    
    echo '<select name="flat_id" required>';
    echo '<option value="">Select Flat</option>';
    
    $flats = $wpdb->get_results(
        "SELECT flat_id, flat_number 
         FROM {$wpdb->prefix}torna_flats 
         WHERE is_active = 1
         AND flat_type != 'refugee'
         ORDER BY 
            CAST(flat_number AS UNSIGNED) ASC,
            flat_number ASC"
    );
    
    foreach ( $flats as $f ) {
        echo '<option value="' . intval($f->flat_id) . '">'
            . esc_html( $f->flat_number )
            . '</option>';
    }
    
    echo '</select>';
    echo '</div>';
    
    /* ---------- ACTION BUTTONS ---------- */
    echo '<div class="torna-form-actions">';
    
    echo '<button type="submit" name="action" value="generate_missing" class="torna-btn-primary">
            Generate Missing Bills
          </button>';
    
    echo '<button type="submit" name="action" value="reset_rebuild" 
            class="torna-btn-danger"
            onclick="return confirm(\'⚠️ WARNING: This will DELETE all payments, allocations, and advances for this flat. Continue?\')">
            Reset & Rebuild
          </button>';
    
    echo '</div>';
    
    echo '</form>';
    echo '</div>';
    
    
    echo '<div class="torna-form-card torna-form-card-centered" style="margin-top:20px;">';
    echo '<h3>Monthly Billing Tools</h3>';
    echo '<form method="post">';
    wp_nonce_field( 'torna_generate_bills', 'torna_generate_bills_nonce' );

    echo '<div class="torna-field">';
    echo '<label>Billing Month</label>';
    echo '<input type="month" name="billing_month" required>';
    echo '</div>';

    echo '<div class="torna-form-actions">';
    echo '<button type="submit" class="torna-btn-primary">Generate Bills</button>';
    echo '</div>';

    echo '</form>';
    echo '</div>';

    echo '<div class="torna-form-card torna-form-card-centered" style="margin-top:20px;">';
    echo '<h3>Publish Generated Bills</h3>';

    echo '<form method="post">';
    wp_nonce_field( 'torna_bulk_publish', 'torna_bulk_publish_nonce' );

    echo '<div class="torna-field">';
    echo '<label>Select Month</label>';
    echo '<input type="month" name="publish_month" required>';
    echo '</div>';

    echo '<div class="torna-form-actions">';
    echo '<button type="submit" class="torna-btn-primary">Publish All Generated Bills</button>';
    echo '</div>';

    echo '</form>';
    echo '</div>';

    echo '</div></div>';
}

add_action( 'torna_auto_adjust_advance', 'torna_auto_adjust_advance_handler' );

function torna_auto_adjust_advance_handler( $bill_id ) {

    global $wpdb;

    /* =========================
       FETCH BILL
    ========================== */
    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT flat_id FROM {$wpdb->prefix}torna_maintenance_bills WHERE bill_id = %d",
            $bill_id
        )
    );

    if ( ! $bill ) return;

    $flat_id = intval( $bill->flat_id );

    /* =========================
       CHECK EXISTING ALLOCATION
    ========================== */
    $already = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*)
             FROM {$wpdb->prefix}torna_payment_allocations
             WHERE bill_id = %d
             AND is_active = 1",
            $bill_id
        )
    );

    if ( $already > 0 ) return;

    /* =========================
       GET ADVANCE & DUE
    ========================== */
    $advance = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(advance_amount),0)
             FROM {$wpdb->prefix}torna_advance_balances
             WHERE flat_id = %d AND is_active = 1",
            $flat_id
        )
    );

    $bill_due = torna_get_bill_balance( $bill_id );

    if ( $advance <= 0 || $bill_due <= 0 ) return;

    $adjust_amount = min( $advance, $bill_due );
    
    

    /* =========================
       CREATE PAYMENT
    ========================== */
    
    $existing_payment = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*)
             FROM {$wpdb->prefix}torna_payments
             WHERE reference_no = 'AUTO-ADVANCE'
             AND flat_id = %d
             AND payment_date = %s",
            $flat_id,
            current_time('Y-m-d')
        )
    );
    
    if ( $existing_payment > 0 ) {
        return;
    }
    
    $wpdb->insert(
        $wpdb->prefix . 'torna_payments',
        [
            'flat_id'        => $flat_id,
            'payment_date'   => current_time('Y-m-d'),
            'amount'         => $adjust_amount,
            'payment_mode'   => 'adjustment',
            'reference_no'   => 'AUTO-ADVANCE',
            'payment_status' => 'received',
            'notes'          => 'Auto adjustment from advance',
            'is_active'      => 1,
        ],
        [ '%d','%s','%f','%s','%s','%s','%s','%d' ]
    );

    $payment_id = $wpdb->insert_id;

    if ( ! $payment_id ) return;

    /* =========================
       ALLOCATE
    ========================== */
    torna_allocate_payment_to_bill(
        $payment_id,
        $bill_id,
        $adjust_amount
    );

    /* =========================
       RESET ADVANCE
    ========================== */
    $wpdb->update(
        $wpdb->prefix . 'torna_advance_balances',
        [ 'is_active' => 0 ],
        [ 'flat_id' => $flat_id ],
        [ '%d' ],
        [ '%d' ]
    );

    $remaining = $advance - $adjust_amount;

    if ( $remaining > 0 ) {
        torna_record_advance(
            $payment_id,
            $flat_id,
            $remaining
        );
    }
}

function torna_admin_bill_preview_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    if ( empty( $_GET['bill_id'] ) ) {
        wp_die( 'Invalid bill.' );
    }

    global $wpdb;

    $bill_id = intval( $_GET['bill_id'] );
    $data    = torna_get_bill_statement( $bill_id );

    if ( ! $data ) {
        wp_die( 'Bill not found.' );
    }

    $bill       = $data['bill'];
    $components = $data['components'];

    echo '<div class="wrap">';
    echo '<h1>Bill Preview — Flat ' . esc_html( torna_get_flat_number( $bill->flat_id ) ) . '</h1>';
    torna_render_billing_tabs();
    echo '<p><strong>Status:</strong> ' . esc_html( ucfirst( $bill->bill_status ) ) . '</p>';

    echo '<table class="widefat striped" style="max-width:600px">';
    echo '<thead><tr><th>Component</th><th align="right">Amount</th></tr></thead><tbody>';

    foreach ( $components as $c ) {
        echo '<tr>';
        echo '<td>' . esc_html( $c->component_name ) . '</td>';
        echo '<td align="right">₹' . number_format( $c->component_amount, 2 ) . '</td>';
        echo '</tr>';
    }

    echo '<tr>';
    echo '<th align="right">Total</th>';
    echo '<th align="right">₹' . number_format( $bill->total_amount, 2 ) . '</th>';
    echo '</tr>';

    echo '</tbody></table>';

    if ( $bill->bill_status === 'generated' ) {

        $publish_url = wp_nonce_url(
            admin_url(
                'admin.php?page=torna-bill-preview&bill_id=' . $bill_id . '&action=publish'
            ),
            'torna_publish_bill_' . $bill_id
        );

        echo '<p style="margin-top:20px;">
            <a href="' . esc_url( $publish_url ) . '" class="button button-primary">
                Publish Bill
            </a>
        </p>';
    }

    echo '</div>';
}

add_action( 'admin_init', 'torna_handle_bill_publish' );

function torna_handle_bill_publish() {

    if ( ! is_admin() ) {
        return;
    }

    // Only run on preview page
    if ( ($_GET['page'] ?? '') !== 'torna-bill-preview' ) {
        return;
    }

    if (
        ($_GET['action'] ?? '') !== 'publish' ||
        empty( $_GET['bill_id'] )
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    $bill_id = intval( $_GET['bill_id'] );

    if ( ! wp_verify_nonce(
        $_GET['_wpnonce'] ?? '',
        'torna_publish_bill_' . $bill_id
    ) ) {
        wp_die( 'Invalid request.' );
    }

    global $wpdb;

    $table = $wpdb->prefix . 'torna_maintenance_bills';

    $status = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT bill_status FROM $table WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    if ( $status !== 'generated' ) {
        wp_die( 'Bill already locked.' );
    }

    $wpdb->update(
        $table,
        [ 'bill_status' => 'published' ],
        [ 'bill_id' => $bill_id ],
        [ '%s' ],
        [ '%d' ]
    );
    
    /* =========================
       AUTO ADJUST ADVANCE
    ========================= */
    
    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT flat_id FROM {$wpdb->prefix}torna_maintenance_bills WHERE bill_id = %d",
            $bill_id
        )
    );
    
    if ( $bill ) {
    
        $flat_id = intval( $bill->flat_id );
    
        // Get total advance
        $advance = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(advance_amount),0)
                 FROM {$wpdb->prefix}torna_advance_balances
                 WHERE flat_id = %d AND is_active = 1",
                $flat_id
            )
        );
    
        $bill_due = torna_get_bill_balance( $bill_id );
    
        if ( $advance > 0 && $bill_due > 0 ) {
    
            $adjust_amount = min( $advance, $bill_due );
    
            // Create adjustment payment
            $wpdb->insert(
                $wpdb->prefix . 'torna_payments',
                [
                    'flat_id'        => $flat_id,
                    'payment_date'   => current_time('Y-m-d'),
                    'amount'         => $adjust_amount,
                    'payment_mode'   => 'adjustment',
                    'reference_no'   => 'AUTO-ADVANCE',
                    'payment_status' => 'received',
                    'notes'          => 'Auto adjustment from advance',
                    'is_active'      => 1,
                ],
                [ '%d','%s','%f','%s','%s','%s','%s','%d' ]
            );
    
            $payment_id = $wpdb->insert_id;
    
            if ( $payment_id ) {
    
                // Allocate to bill
                torna_allocate_payment_to_bill(
                    $payment_id,
                    $bill_id,
                    $adjust_amount
                );
    
                // Reset advance
                $wpdb->update(
                    $wpdb->prefix . 'torna_advance_balances',
                    [ 'is_active' => 0 ],
                    [ 'flat_id' => $flat_id ],
                    [ '%d' ],
                    [ '%d' ]
                );
    
                $remaining = $advance - $adjust_amount;
    
                if ( $remaining > 0 ) {
                    torna_record_advance(
                        $payment_id,
                        $flat_id,
                        $remaining
                    );
                }
            }
        }
    }

    wp_safe_redirect(
        admin_url( 'admin.php?page=torna-bills&published=1' )
    );
    exit;
}

add_action( 'admin_init', 'torna_handle_bill_component_update' );

function torna_admin_bill_components_page() {

    if ( ! torna_user_can( 'torna_prepare_bills' ) ) {
        wp_die( 'Access denied.' );
    }

    if ( empty( $_GET['bill_id'] ) ) {
        wp_die( 'Invalid bill.' );
    }

    global $wpdb;

    $bill_id = intval( $_GET['bill_id'] );

    // ---------- HANDLE POST ----------
    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && ! empty( $_POST['torna_action'] ) ) {
    
        $action = sanitize_text_field( $_POST['torna_action'] );
    
        check_admin_referer(
            $action === 'update_component'
                ? 'torna_update_component_' . $bill_id
                : 'torna_add_component_' . $bill_id
        );
    
        torna_replace_bill_component(
            $bill_id,
            sanitize_text_field( $_POST['component_code'] ),
            floatval( $_POST['amount'] ),
            $action === 'add_component' ? 1 : 0
        );
    
        // Redirect back safely
        wp_safe_redirect(
            add_query_arg(
                [
                    'page'    => 'torna-bill-components',
                    'bill_id' => $bill_id,
                    'updated' => 1
                ],
                admin_url( 'admin.php' )
            )
        );
        exit;
    }

    $bill = torna_get_bill_statement( $bill_id );

    if ( empty( $bill['bill'] ) ) {
        wp_die( 'Invalid bill data.' );
    }
    
    if ( $bill['bill']->bill_status !== 'generated' ) {
        echo '<div class="notice notice-warning">
                <p>This bill is already published and cannot be edited.</p>
              </div>';
        return;
    }

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Edit Bill Components</h1>';
    if ( isset( $_GET['updated'] ) ) {
        echo '<div class="notice notice-success is-dismissible">
                <p>Component updated successfully.</p>
              </div>';
    }
    torna_render_billing_tabs();

    echo '<table class="widefat striped" style="max-width:700px">';
    echo '<thead>
            <tr>
                <th>Component</th>
                <th>Amount</th>
            </tr>
          </thead><tbody>';

    foreach ( $bill['components'] as $c ) {

        echo '<tr>';
        echo '<td>' . esc_html( $c->component_name ) . '</td>';
        echo '<td>';

        echo '<form method="post" style="display:flex;gap:8px;align-items:center;">';
        wp_nonce_field( 'torna_update_component_' . $bill_id );
        echo '<input type="hidden" name="torna_action" value="update_component">';
        echo '<input type="hidden" name="component_code" value="' . esc_attr( $c->component_code ) . '">';

        echo '<input type="number"
                    step="0.01"
                    name="amount"
                    value="' . esc_attr( $c->component_amount ) . '"
                    class="torna-input-xs"
                    required>';

        echo '<input type="submit"
                    class="button button-small button-primary"
                    value="Update">';

        echo '</form>';

        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';
    echo '</div>';
}

function torna_handle_bill_component_update() {

    if ( ($_POST['torna_action'] ?? '') !== 'update_component' ) {
        return;
    }

    if ( ! torna_user_can( 'torna_prepare_bills' ) ) {
        wp_die( 'Access denied.' );
    }

    $bill_id = intval( $_GET['bill_id'] ?? 0 );

    if ( ! $bill_id ) {
        wp_die( 'Invalid bill.' );
    }

    check_admin_referer( 'torna_update_component_' . $bill_id );

    torna_replace_bill_component(
        $bill_id,
        sanitize_text_field( $_POST['component_code'] ),
        floatval( $_POST['amount'] ),
        0
    );

    wp_safe_redirect(
        add_query_arg(
            [
                'page'    => 'torna-bill-components',
                'bill_id' => $bill_id,
                'updated' => 1
            ],
            admin_url( 'admin.php' )
        )
    );

    exit;
}

add_action( 'admin_init', 'torna_handle_bill_component_actions' );

function torna_handle_bill_component_actions() {

    if ( ! torna_user_can( 'torna_prepare_bills' ) ) {
        return;
    }

    if ( empty( $_POST['torna_action'] ) || empty( $_POST['bill_id'] ) ) {
        return;
    }

    global $wpdb;

    $bill_id = intval( $_POST['bill_id'] );

    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT bill_status FROM {$wpdb->prefix}torna_maintenance_bills WHERE bill_id = %d",
            $bill_id
        )
    );

    if ( ! $bill || $bill->bill_status !== 'generated' ) {
        wp_die( 'Bill is locked.' );
    }

    switch ( $_POST['torna_action'] ) {

        case 'update_component':
            check_admin_referer( 'torna_update_component_' . $bill_id );

            torna_replace_bill_component(
                $bill_id,
                sanitize_text_field( $_POST['component_code'] ),
                floatval( $_POST['amount'] ),
                0
            );
            break;

        case 'add_component':
            check_admin_referer( 'torna_add_component_' . $bill_id );

            torna_replace_bill_component(
                $bill_id,
                sanitize_text_field( $_POST['component_code'] ),
                floatval( $_POST['amount'] ),
                1
            );
            break;
    }

    wp_redirect(
        admin_url( 'admin.php?page=torna-bills&torna_done=1' )
    );
    exit;
}

function torna_assert_bill_editable( $bill_id ) {
    global $wpdb;

    $status = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT bill_status
             FROM {$wpdb->prefix}torna_maintenance_bills
             WHERE bill_id = %d
               AND is_active = 1",
            $bill_id
        )
    );

    if ( ! $status ) {
        wp_die( 'Invalid bill.' );
    }

    if ( $status !== 'generated' ) {
        wp_die( 'This bill has been published and cannot be modified.' );
    }
}

function torna_bills_filter_bar() {

    $month  = isset($_GET['month'])  ? sanitize_text_field($_GET['month'])  : '';
    $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';

    $statuses = [
        'generated'      => 'Generated',
        'published'      => 'Published',
        'partially_paid' => 'Partially Paid',
        'paid'           => 'Paid',
        'overdue'        => 'Overdue',
    ];

    echo '<div class="torna-filter-card">';
    echo '<form method="get" action="' . esc_url( admin_url('admin.php') ) . '">';

    echo '<input type="hidden" name="page" value="torna-bills">';

    echo '<div class="torna-filter-grid">';

        // Month
        echo '<div class="torna-field">';
        echo '<label for="torna-filter-month">Billing Month</label>';
        echo '<input 
                type="month"
                id="torna-filter-month"
                name="month"
                value="' . esc_attr($month) . '">';
        echo '</div>';

        // Status
        echo '<div class="torna-field">';
        echo '<label for="torna-filter-status">Status</label>';
        echo '<select id="torna-filter-status" name="status">';
        echo '<option value="">All Statuses</option>';

        foreach ( $statuses as $key => $label ) {
            echo '<option value="' . esc_attr($key) . '" ' . selected($status, $key, false) . '>'
                . esc_html($label)
                . '</option>';
        }

        echo '</select>';
        echo '</div>';

        // Buttons
        echo '<div class="torna-filter-action" style="align-self:flex-end;">';
        echo '<button type="submit" class="torna-btn-primary">Apply Filter</button>';
        echo '<a href="' . esc_url( admin_url('admin.php?page=torna-bills') ) . '" 
                 class="torna-btn-utility" 
                 style="margin-left:8px;">
                 Reset
              </a>';
        echo '</div>';

    echo '</div>'; // grid

    echo '</form>';
    echo '</div>';
}





