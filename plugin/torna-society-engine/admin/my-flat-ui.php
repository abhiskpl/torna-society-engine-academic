<?php 

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_my_flat_get_assigned_flats() {

    if ( ! is_user_logged_in() ) {
        return [];
    }

    global $wpdb;

    $user_id = get_current_user_id();

    return $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                f.flat_id,
                f.flat_number
            FROM {$wpdb->prefix}torna_flat_ownerships o
            JOIN {$wpdb->prefix}torna_owners ow
                ON ow.owner_id = o.owner_id
            JOIN {$wpdb->prefix}torna_flats f
                ON f.flat_id = o.flat_id
            WHERE ow.wp_user_id = %d
              AND o.is_active = 1
            ORDER BY f.flat_number
            ",
            $user_id
        )
    );
}

function torna_render_my_flat_filter() {

    $allowed = torna_get_user_flat_ids();
    if ( empty( $allowed ) ) {
        return;
    }

    $selected = intval( $_GET['flat_id'] ?? 0 );

    echo '<form method="get" style="margin-bottom:15px;">';
    echo '<input type="hidden" name="page" value="' . esc_attr( $_GET['page'] ) . '">';

    echo '<select name="flat_id">';
    echo '<option value="">Select Flat</option>';

    foreach ( torna_get_flat_options() as $flat ) {
        if ( ! in_array( $flat->flat_id, $allowed, true ) ) {
            continue;
        }

        echo '<option value="' . intval( $flat->flat_id ) . '" ' .
             selected( $selected, $flat->flat_id, false ) . '>';
        echo esc_html( $flat->flat_number );
        echo '</option>';
    }

    echo '</select> ';
    submit_button( 'Apply', 'secondary', '', false );
    echo '</form>';
}

function torna_admin_my_flat_page_old() {

    if ( ! is_user_logged_in() ) {
        wp_die( 'Access denied.' );
    }
    
    echo '<div class="torna-app-shell">';

    /* ============================
       HEADER
    ============================ */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>My Flat</h1>';
            echo '<p class="torna-page-sub">
                    View bills, payments, ledger and ownership details
                  </p>';
        echo '</div>';
    echo '</div>';

    /* ============================
       FETCH ASSIGNED FLATS
    ============================ */

    $flats = torna_my_flat_get_assigned_flats();

    if ( empty( $flats ) ) {

        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">
                    No Flat Assigned
                  </div>';
            echo '<div class="torna-empty-sub">
                    Your account is not linked to any flat.
                    Please contact the society committee.
                  </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    /* ============================
       SELECTED FLAT
    ============================ */

    $selected_flat = intval( $_GET['flat_id'] ?? 0 );

    if ( ! $selected_flat && count( $flats ) === 1 ) {
        $selected_flat = intval( $flats[0]->flat_id );
    }

    /* ============================
       FLAT SELECTOR (Only if multiple)
    ============================ */

    if ( count( $flats ) > 1 ) {

        echo '<div class="torna-filter-card">';
        echo '<form method="get">';
        echo '<input type="hidden" name="page" value="torna-my-flat">';

        echo '<div class="torna-filter-grid">';

        echo '<div>';
        echo '<label>Select Flat</label>';
        echo '<select name="flat_id" required>';

        foreach ( $flats as $f ) {
            echo '<option value="' . intval( $f->flat_id ) . '" ' .
                 selected( $selected_flat, $f->flat_id, false ) . '>';
            echo esc_html( $f->flat_number );
            echo '</option>';
        }

        echo '</select>';
        echo '</div>';

        echo '<div class="torna-filter-actions">';
        echo '<button type="submit" class="torna-btn-primary">
                View Flat
              </button>';
        echo '</div>';

        echo '</div>';
        echo '</form>';
        echo '</div>';
    }

    if ( ! $selected_flat ) {

        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">
                    Select a Flat
                  </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    /* ============================
       OWNERSHIP VALIDATION
    ============================ */

    $allowed_ids = array_map(
        fn($f) => (int) $f->flat_id,
        $flats
    );

    if ( ! in_array( $selected_flat, $allowed_ids, true ) ) {
        wp_die( 'You are not allowed to view this flat.' );
    }

    /* ============================
       TABS
    ============================ */

    torna_render_my_flat_tabs();

    $tab = $_GET['tab'] ?? 'overview';

    echo '<div class="torna-myflat-content">';

    switch ( $tab ) {

        case 'ownership':
            torna_my_flat_tab_ownership( $selected_flat );
            break;

        case 'bills':
            torna_my_flat_tab_bills( $selected_flat );
            break;

        case 'payments':
            torna_my_flat_tab_payments( $selected_flat );
            break;

        case 'ledger':
            torna_my_flat_tab_ledger( $selected_flat );
            break;

        case 'notices':
            torna_render_my_flat_notices( $selected_flat );
            break;

        default:
            torna_my_flat_tab_overview( $selected_flat );
    }

    echo '</div>'; // content
    echo '</div>'; // app shell
}

function torna_admin_my_flat_page() {

    if ( ! is_user_logged_in() ) {
        wp_die( 'Access denied.' );
    }
    

    /* ============================
       OWNER ACTIVE VALIDATION
    ============================ */

    global $wpdb;

    $owners = $wpdb->prefix . 'torna_owners';

    $owner = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT is_active 
             FROM $owners 
             WHERE wp_user_id = %d",
            get_current_user_id()
        )
    );

    if ( ! $owner || ! intval( $owner->is_active ) ) {
        wp_redirect( home_url( '/torna-pending/' ) );
        exit;
    }

    echo '<div class="torna-app-shell">';

    /* ============================
       HEADER
    ============================ */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>My Flat</h1>';
            echo '<p class="torna-page-sub">
                    View bills, payments, ledger and ownership details
                  </p>';
        echo '</div>';
    echo '</div>';

    /* ============================
       FETCH ASSIGNED FLATS
    ============================ */

    $flats = torna_my_flat_get_assigned_flats();

    if ( empty( $flats ) ) {

        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">
                    No Flat Assigned
                  </div>';
            echo '<div class="torna-empty-sub">
                    Your account is not linked to any flat.
                    Please contact the society committee.
                  </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    /* ============================
       SELECTED FLAT
    ============================ */

    $selected_flat = intval( $_GET['flat_id'] ?? 0 );

    if ( ! $selected_flat && count( $flats ) === 1 ) {
        $selected_flat = intval( $flats[0]->flat_id );
    }

    /* ============================
       FLAT SELECTOR (Only if multiple)
    ============================ */

    if ( count( $flats ) > 1 ) {

        echo '<div class="torna-filter-card">';
        echo '<form method="get">';
        echo '<input type="hidden" name="page" value="torna-my-flat">';

        echo '<div class="torna-filter-grid">';

        echo '<div>';
        echo '<label>Select Flat</label>';
        echo '<select name="flat_id" required>';

        foreach ( $flats as $f ) {
            echo '<option value="' . intval( $f->flat_id ) . '" ' .
                 selected( $selected_flat, $f->flat_id, false ) . '>';
            echo esc_html( $f->flat_number );
            echo '</option>';
        }

        echo '</select>';
        echo '</div>';

        echo '<div class="torna-filter-actions">';
        echo '<button type="submit" class="torna-btn-primary">
                View Flat
              </button>';
        echo '</div>';

        echo '</div>';
        echo '</form>';
        echo '</div>';
    }

    if ( ! $selected_flat ) {

        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">
                    Select a Flat
                  </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    /* ============================
       OWNERSHIP VALIDATION
    ============================ */

    $allowed_ids = array_map(
        fn($f) => (int) $f->flat_id,
        $flats
    );

    if ( ! in_array( $selected_flat, $allowed_ids, true ) ) {
        wp_die( 'You are not allowed to view this flat.' );
    }

    /* ============================
       TABS
    ============================ */

    torna_render_my_flat_tabs();

    $tab = $_GET['tab'] ?? 'overview';

    echo '<div class="torna-myflat-content">';

    switch ( $tab ) {

        case 'ownership':
            torna_my_flat_tab_ownership( $selected_flat );
            break;

        case 'bills':
            torna_my_flat_tab_bills( $selected_flat );
            break;

        case 'payments':
            torna_my_flat_tab_payments( $selected_flat );
            break;

        case 'ledger':
            torna_my_flat_tab_ledger( $selected_flat );
            break;

        case 'notices':
            torna_render_my_flat_notices( $selected_flat );
            break;

        default:
            torna_my_flat_tab_overview( $selected_flat );
    }

    echo '</div>'; // content
    echo '</div>'; // app shell
}


function torna_render_owner_dashboard( $flat_id ) {

    if ( ! $flat_id ) {
        return;
    }

    global $wpdb;

    /* -----------------------------
     * DATA
     * ----------------------------- */
    $ledger = torna_get_flat_ledger( $flat_id );

    $total_debit  = 0;
    $total_credit = 0;

    foreach ( $ledger as $r ) {
        $total_debit  += floatval($r->debit);
        $total_credit += floatval($r->credit);
    }

    $outstanding = $total_debit - $total_credit;

    $advance = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(advance_amount),0)
             FROM {$wpdb->prefix}torna_advance_balances
             WHERE flat_id = %d AND is_active = 1",
            $flat_id
        )
    );

    $net = $outstanding - $advance;

    // Last bill
    $last_bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT bill_month, total_amount
             FROM {$wpdb->prefix}torna_maintenance_bills
             WHERE flat_id = %d AND bill_status != 'generated'
             ORDER BY bill_month DESC
             LIMIT 1",
            $flat_id
        )
    );

    // Last payment
    $last_payment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT payment_date, amount
             FROM {$wpdb->prefix}torna_payments
             WHERE flat_id = %d AND is_active = 1
             ORDER BY payment_date DESC, payment_id DESC
             LIMIT 1",
            $flat_id
        )
    );

    /* -----------------------------
     * DASHBOARD UI
     * ----------------------------- */
    echo '<div style="
        margin-top:20px;
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(160px,1fr));
        gap:14px;
    ">';

    /* NET POSITION */
    if ( $net > 0 ) {
        echo '<div style="
            background:#fef2f2;
            border-left:4px solid #dc2626;
            padding:14px;
            border-radius:10px;
        ">
            <div style="font-size:12px;color:#991b1b;">Net Payable</div>
            <div style="font-size:22px;font-weight:700;color:#dc2626;">
                ₹' . number_format($net,2) . '
            </div>
        </div>';
    } else {
        echo '<div style="
            background:#f0fdf4;
            border-left:4px solid #16a34a;
            padding:14px;
            border-radius:10px;
        ">
            <div style="font-size:12px;color:#166534;">Advance / Credit</div>
            <div style="font-size:22px;font-weight:700;color:#16a34a;">
                ₹' . number_format(abs($net),2) . '
            </div>
        </div>';
    }

    /* LAST BILL */
    echo '<div style="
        background:#f8fafc;
        padding:14px;
        border-radius:10px;
    ">
        <div style="font-size:12px;color:#475569;">Last Bill</div>';

    if ( $last_bill ) {
        echo '<div style="font-size:18px;font-weight:600;">
            ₹' . number_format($last_bill->total_amount,2) . '
        </div>
        <div style="font-size:12px;color:#64748b;">'
            . esc_html($last_bill->bill_month) .
        '</div>';
    } else {
        echo '<div style="font-size:14px;color:#94a3b8;">No bills yet</div>';
    }

    echo '</div>';

    /* LAST PAYMENT */
    echo '<div style="
        background:#f8fafc;
        padding:14px;
        border-radius:10px;
    ">
        <div style="font-size:12px;color:#475569;">Last Payment</div>';

    if ( $last_payment ) {
        echo '<div style="font-size:18px;font-weight:600;">
            ₹' . number_format(abs($last_payment->amount),2) . '
        </div>
        <div style="font-size:12px;color:#64748b;">'
            . esc_html( date('d M Y', strtotime($last_payment->payment_date)) ) .
        '</div>';
    } else {
        echo '<div style="font-size:14px;color:#94a3b8;">No payments yet</div>';
    }

    echo '</div>';

    /* ACCOUNT INSIGHT */
    echo '<div style="
        background:#ffffff;
        padding:14px;
        border-radius:10px;
        border:1px solid #e5e7eb;
    ">';
    
    echo '<div style="font-size:12px;color:#475569;margin-bottom:6px;">
        Account Status
    </div>';
    
    if ( $net > 0 ) {
    
        echo '<div style="color:#991b1b;font-size:14px;line-height:1.4;">
            You have an outstanding balance of
            <strong>₹' . number_format($net,2) . '</strong>.
            <br><small>Please clear it before the next due date.</small>
        </div>';
    
    } elseif ( $net < 0 ) {
    
        echo '<div style="color:#166534;font-size:14px;line-height:1.4;">
            Your account is in credit.
            <br><strong>₹' . number_format(abs($net),2) . '</strong>
            will be adjusted in future bills.
        </div>';
    
    } else {
    
        echo '<div style="color:#166534;font-size:14px;">
            Your account is fully settled.
            <br><small>No action required at this time.</small>
        </div>';
    }
    
    echo '</div>';

}

function torna_my_flat_tab_overview( $flat_id ) {

    global $wpdb;

    $ledger = torna_get_flat_ledger( $flat_id );

    $total_debit  = 0;
    $total_credit = 0;

    if ( ! empty( $ledger ) ) {
        foreach ( $ledger as $row ) {
            $total_debit  += floatval( $row->debit );
            $total_credit += floatval( $row->credit );
        }
    }

    $outstanding = $total_debit - $total_credit;
    $outstanding_color = $outstanding > 0 ? '#d63638' : '#1d7f1d';

    echo '<div class="torna-form-card torna-myflat-content">';

        echo '<h2 style="margin-top:0;margin-bottom:1rem;">My Apartment</h2>';

        /* ==============================
           EMPTY STATE
        ============================== */
        if ( empty( $ledger ) ) {

            echo '<div class="torna-empty-state">';
                echo '<div class="torna-empty-title">No records yet</div>';
                echo '<div class="torna-empty-sub">
                        Once maintenance bills are generated or payments are recorded,
                        they will appear here.
                      </div>';
            echo '</div>';
        }

        /* ==============================
           FLAT IDENTITY
        ============================== */

        echo '<div style="margin-bottom:1rem;">';
            echo '<div style="font-size:0.85rem;color:#64748b;">Flat Number</div>';
            echo '<div style="font-size:1rem;font-weight:600;">'
                 . esc_html( torna_get_flat_number( $flat_id ) ) .
                 '</div>';
        echo '</div>';

        /* ==============================
           PRIMARY FINANCIAL GRID
        ============================== */

        echo '<div style="
                display:grid;
                grid-template-columns:repeat(2,1fr);
                gap:0.75rem;
            ">';

            /* Total Paid */
            echo '<div style="
                    background:#f1f5f9;
                    padding:0.85rem;
                    border-radius:0.75rem;
                ">
                    <div style="font-size:0.85rem;color:#64748b;">
                        Total Paid
                    </div>
                    <div style="font-size:1.25rem;font-weight:700;margin-top:0.35rem;">
                        ₹' . number_format( $total_credit, 2 ) . '
                    </div>
                  </div>';

            /* Outstanding */
            echo '<div style="
                    background:#fff5f5;
                    padding:0.85rem;
                    border-radius:0.75rem;
                    border-left:4px solid ' . esc_attr( $outstanding_color ) . ';
                ">
                    <div style="font-size:0.85rem;color:#64748b;">
                        Outstanding
                    </div>
                    <div style="
                        font-size:1.35rem;
                        font-weight:700;
                        margin-top:0.35rem;
                        color:' . esc_attr( $outstanding_color ) . ';
                    ">
                        ₹' . number_format( $outstanding, 2 ) . '
                    </div>
                  </div>';

        echo '</div>';

    echo '</div>';

    /* ==============================
       SECONDARY DASHBOARD GRID
    ============================== */

    echo '<div style="
            margin-top:1rem;
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(12rem,1fr));
            gap:0.75rem;
        ">';

        torna_render_owner_dashboard( $flat_id );

    echo '</div>';
}



function torna_my_flat_tab_ownership( $flat_id ) {

    global $wpdb;

    $ownerships = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                ow.owner_name,
                o.possession_date,
                o.end_date,
                o.is_active
            FROM {$wpdb->prefix}torna_flat_ownerships o
            JOIN {$wpdb->prefix}torna_owners ow
              ON ow.owner_id = o.owner_id
            WHERE o.flat_id = %d
            ORDER BY o.possession_date DESC
            ",
            $flat_id
        )
    );

    echo '<div style="
        background:#ffffff;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:16px;
    ">';

    echo '<h2 style="margin-top:0;">Ownership History</h2>';

    // Empty state
    if ( empty( $ownerships ) ) {
        echo '<div style="
            background:#f8fafc;
            border:1px dashed #cbd5e1;
            padding:14px;
            border-radius:8px;
            color:#475569;
        ">
            No ownership records are available for this flat.
            <br><small>This usually appears for newly added flats.</small>
        </div>';
        echo '</div>';
        return;
    }

    foreach ( $ownerships as $o ) {

        $is_active = (int) $o->is_active === 1;

        echo '<div style="
            margin-top:14px;
            padding:14px;
            border-radius:8px;
            background:#f9fafb;
            border-left:4px solid ' . ( $is_active ? '#16a34a' : '#94a3b8' ) . ';
        ">';

        // Owner name
        echo '<strong style="font-size:16px;">'
            . esc_html( $o->owner_name )
            . '</strong><br>';

        // Date range
        echo '<span style="color:#475569;">';
        echo esc_html( date( 'd M Y', strtotime( $o->possession_date ) ) );
        echo ' → ';
        echo $o->end_date
            ? esc_html( date( 'd M Y', strtotime( $o->end_date ) ) )
            : '<strong>Present</strong>';
        echo '</span><br>';

        // Status
        echo '<span style="
            display:inline-block;
            margin-top:6px;
            font-size:13px;
            color:' . ( $is_active ? '#166534' : '#475569' ) . ';
        ">';
        echo $is_active ? 'Current Owner' : 'Past Owner';
        echo '</span>';

        echo '</div>';
    }

    echo '</div>';
}

function torna_my_flat_tab_bills( $flat_id ) {
    
    global $wpdb;

    $month = $_GET['month'] ?? '';
    

    /* -----------------------------
     * FETCH BILLS
     * ----------------------------- */
    $where  = 'b.flat_id = %d AND b.is_active = 1 AND b.bill_status != "generated"';
    $params = [ $flat_id ];

    if ( $month ) {
        $where   .= " AND b.bill_month = %s";
        $params[] = $month;
    }

    $bills = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                b.bill_id,
                b.bill_number,
                b.bill_month,
                b.total_amount,
                b.bill_status,
                COALESCE(SUM(a.allocated_amount),0) AS paid_amount
            FROM {$wpdb->prefix}torna_maintenance_bills b
            LEFT JOIN {$wpdb->prefix}torna_payment_allocations a
              ON a.bill_id = b.bill_id
             AND a.is_active = 1
            WHERE $where
            GROUP BY b.bill_id
            ORDER BY b.bill_month DESC
            ",
            $params
        )
    );

    echo '<div style="
        background:#ffffff;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:16px;
    ">';

    echo '<h2 style="margin-top:0;">Maintenance Bills</h2>';

    /* -----------------------------
     * FILTER BAR
     * ----------------------------- */
    echo '<form method="get" style="margin-bottom:16px;">';
    echo '<input type="hidden" name="page" value="torna-my-flat">';
    echo '<input type="hidden" name="tab" value="bills">';
    echo '<input type="hidden" name="flat_id" value="' . intval( $flat_id ) . '">';

    echo '<label style="margin-right:6px;">Month</label>';
    echo '<input type="month" name="month" value="' . esc_attr( $month ) . '"> ';
    submit_button( 'Filter', 'secondary', '', false );
    echo '</form>';

    /* -----------------------------
     * EMPTY STATE
     * ----------------------------- */
    if ( empty( $bills ) ) {
        echo '<div style="
            background:#f8fafc;
            border:1px dashed #cbd5e1;
            padding:14px;
            border-radius:8px;
            color:#475569;
        ">
            No maintenance bills are available for the selected period.
            <br><small>Bills will appear here once they are generated and published.</small>
        </div>';

        echo '</div>';
        return;
    }

    /* -----------------------------
     * BILL CARDS
     * ----------------------------- */
    foreach ( $bills as $b ) {

        $outstanding = max( 0, $b->total_amount - $b->paid_amount );

        // Status color
        $status_color = '#475569';
        if ( in_array( $b->bill_status, ['overdue'], true ) ) {
            $status_color = '#dc2626';
        } elseif ( in_array( $b->bill_status, ['paid'], true ) ) {
            $status_color = '#16a34a';
        } elseif ( in_array( $b->bill_status, ['partially_paid'], true ) ) {
            $status_color = '#d97706';
        }

        $print_url = admin_url(
            'admin.php?page=torna-print-bill&bill_id=' . intval( $b->bill_id )
        );

        echo '<div style="
            margin-top:14px;
            padding:14px;
            border-radius:8px;
            background:#f9fafb;
            border-left:4px solid ' . esc_attr( $status_color ) . ';
        ">';

        echo '<div style="margin-bottom:6px;">';
        echo '<strong style="font-size:15px;color:#0f172a;">'
            . esc_html( $b->bill_number )
            . '</strong><br>';
        echo '<span style="color:#475569;font-size:13px;">'
            . esc_html( $b->bill_month )
            . '</span>';
        echo '</div>';

        echo '<span style="color:#475569;">Total: ₹'
            . number_format( $b->total_amount, 2 )
            . '</span><br>';

        echo '<span style="color:#475569;">Paid: ₹'
            . number_format( $b->paid_amount, 2 )
            . '</span><br>';

        echo '<strong style="font-size:18px;color:' . esc_attr( $status_color ) . ';">
            Outstanding: ₹' . number_format( $outstanding, 2 ) . '
        </strong><br>';

        echo '<span style="display:inline-block;margin-top:6px;color:' . esc_attr( $status_color ) . ';">
            Status: ' . esc_html( ucfirst( str_replace('_',' ', $b->bill_status ) ) ) . '
        </span><br>';

        echo '<a href="' . esc_url( $print_url ) . '" class="button button-small" style="margin-top:10px;">
            View / Print Bill
        </a>';

        echo '</div>';
    }

    /* -----------------------------
     * EXPORT CSV
     * ----------------------------- */
    $export_url = add_query_arg(
        [
            'page'    => 'torna-my-flat',
            'tab'     => 'bills',
            'flat_id' => $flat_id,
            'export'  => 'csv',
        ],
        admin_url( 'admin.php' )
    );

    echo '<p style="margin-top:18px;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="button">Export CSV</a>';
    echo '</p>';

    echo '</div>';
}

function torna_my_flat_tab_payments( $flat_id ) {

    global $wpdb;

    $month = $_GET['month'] ?? '';

    /* -----------------------------
     * FETCH PAYMENTS
     * ----------------------------- */
    $where  = "p.flat_id = %d AND p.is_active = 1";
    $params = [ $flat_id ];

    if ( $month ) {
        $where .= " AND DATE_FORMAT(p.payment_date, '%Y-%m') = %s";
        $params[] = $month;
    }

    $payments = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                p.payment_id,
                p.payment_date,
                p.amount,
                p.payment_mode,
                p.payment_status,
                p.reference_no
            FROM {$wpdb->prefix}torna_payments p
            WHERE $where
            ORDER BY p.payment_date DESC, p.payment_id DESC
            ",
            $params
        )
    );

    echo '<div style="
        background:#ffffff;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:16px;
    ">';

    echo '<h2 style="margin-top:0;">Payments</h2>';

    /* -----------------------------
     * FILTER BAR
     * ----------------------------- */
    echo '<form method="get" style="margin-bottom:16px;">';
    echo '<input type="hidden" name="page" value="torna-my-flat">';
    echo '<input type="hidden" name="tab" value="payments">';
    echo '<input type="hidden" name="flat_id" value="' . intval($flat_id) . '">';

    echo '<label style="margin-right:6px;">Month</label>';
    echo '<input type="month" name="month" value="' . esc_attr($month) . '"> ';
    submit_button( 'Filter', 'secondary', '', false );
    echo '</form>';

    /* -----------------------------
     * EMPTY STATE
     * ----------------------------- */
    if ( empty( $payments ) ) {
        echo '<div style="
            background:#f8fafc;
            border:1px dashed #cbd5e1;
            padding:14px;
            border-radius:8px;
            color:#475569;
        ">
            No payments recorded for this period.
            <br><small>Payments will appear here once they are received and recorded.</small>
        </div>';

        echo '</div>';
        return;
    }

    /* -----------------------------
     * PAYMENT CARDS
     * ----------------------------- */
    foreach ( $payments as $p ) {

        $is_refund = $p->amount < 0;
        $amount    = abs( $p->amount );

        // Status color
        $status_color = '#475569';
        if ( $p->payment_status === 'cleared' ) {
            $status_color = '#16a34a';
        } elseif ( $p->payment_status === 'received' ) {
            $status_color = '#2563eb';
        } elseif ( $p->payment_status === 'reversed' ) {
            $status_color = '#dc2626';
        }

        $receipt_url = admin_url(
            'admin.php?page=torna-print-receipt&payment_id=' . intval( $p->payment_id )
        );

        echo '<div style="
            margin-top:14px;
            padding:14px;
            border-radius:8px;
            background:#f9fafb;
            border-left:4px solid ' . esc_attr( $status_color ) . ';
        ">';

        echo '<strong style="font-size:16px;">₹' . number_format( $amount, 2 ) . '</strong>';

        if ( $is_refund ) {
            echo ' <span style="color:#b32d2e;font-size:13px;">(Refund)</span>';
        }

        echo '<br>';

        echo '<span style="color:#475569;">Date: '
            . esc_html( date( 'd M Y', strtotime( $p->payment_date ) ) )
            . '</span><br>';

        echo '<span style="color:#475569;">Mode: '
            . esc_html( ucfirst( str_replace('_',' ', $p->payment_mode ) ) )
            . '</span><br>';

        echo '<span style="color:#475569;">Reference: '
            . esc_html( $p->reference_no ?: '—' )
            . '</span><br>';

        echo '<span style="display:inline-block;margin-top:6px;color:' . esc_attr( $status_color ) . ';">
            Status: ' . esc_html( ucfirst( $p->payment_status ) ) . '
        </span><br>';

        echo '<a href="' . esc_url( $receipt_url ) . '" class="button button-small" style="margin-top:10px;">
            View / Print Receipt
        </a>';

        echo '</div>';
    }

    /* -----------------------------
     * EXPORT CSV (next step)
     * ----------------------------- */
    $export_url = add_query_arg(
        [
            'page'    => 'torna-my-flat',
            'tab'     => 'payments',
            'flat_id' => $flat_id,
            'export'  => 'csv',
        ],
        admin_url( 'admin.php' )
    );

    echo '<p style="margin-top:18px;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="button">Export CSV</a>';
    echo '</p>';

    echo '</div>';
}

function torna_my_flat_tab_ledger( $flat_id ) {

    global $wpdb;

    $from = $_GET['from'] ?? '';
    $to   = $_GET['to'] ?? '';

    echo '<div style="
        background:#ffffff;
        border:1px solid #e5e7eb;
        border-radius:10px;
        padding:16px;
    ">';

    echo '<h2 style="margin-top:0;">Ledger</h2>';

    /* -----------------------------
     * FILTER BAR
     * ----------------------------- */
    echo '<form method="get" style="margin-bottom:16px;">';
    echo '<input type="hidden" name="page" value="torna-my-flat">';
    echo '<input type="hidden" name="tab" value="ledger">';
    echo '<input type="hidden" name="flat_id" value="' . intval($flat_id) . '">';

    echo '<label style="margin-right:6px;">From</label>';
    echo '<input type="date" name="from" value="' . esc_attr($from) . '"> ';

    echo '<label style="margin:0 6px;">To</label>';
    echo '<input type="date" name="to" value="' . esc_attr($to) . '"> ';

    submit_button( 'Filter', 'secondary', '', false );
    echo '</form>';

    /* -----------------------------
     * FETCH LEDGER (FILTERED)
     * ----------------------------- */
    $rows = torna_get_flat_ledger( $flat_id );

    if ( $from || $to ) {
        $rows = array_filter( $rows, function( $r ) use ( $from, $to ) {
            if ( $from && $r->txn_date < $from ) return false;
            if ( $to   && $r->txn_date > $to )   return false;
            return true;
        });
    }

    if ( empty( $rows ) ) {
        echo '<div style="
            background:#f8fafc;
            border:1px dashed #cbd5e1;
            padding:14px;
            border-radius:8px;
            color:#475569;
        ">
            No ledger entries found for the selected period.
        </div>';

        echo '</div>';
        return;
    }

    /* -----------------------------
     * TOTALS
     * ----------------------------- */
    $total_debit  = 0;
    $total_credit = 0;

    foreach ( $rows as $r ) {
        $total_debit  += floatval( $r->debit );
        $total_credit += floatval( $r->credit );
    }

    $outstanding = $total_debit - $total_credit;

    $advance = $wpdb->get_var(
        $wpdb->prepare(
            "
            SELECT COALESCE(SUM(advance_amount),0)
            FROM {$wpdb->prefix}torna_advance_balances
            WHERE flat_id = %d
              AND is_active = 1
            ",
            $flat_id
        )
    );

    $net_position = $outstanding - $advance;

    /* -----------------------------
     * SUMMARY CARDS
     * ----------------------------- */
    echo '<div style="
        display:grid;
        grid-template-columns: repeat(auto-fit, minmax(140px,1fr));
        gap:12px;
        margin-bottom:20px;
    ">';
    
    echo '<div style="background:#f8fafc;padding:14px;border-radius:10px;">
        <div style="font-size:12px;color:#64748b;">Total Billed</div>
        <div style="font-size:18px;font-weight:600;">₹' . number_format($total_debit,2) . '</div>
    </div>';
    
    echo '<div style="background:#f0fdf4;padding:14px;border-radius:10px;">
        <div style="font-size:12px;color:#166534;">Total Paid</div>
        <div style="font-size:18px;font-weight:600;">₹' . number_format($total_credit,2) . '</div>
    </div>';
    
    echo '<div style="background:#fff7ed;padding:14px;border-radius:10px;">
        <div style="font-size:12px;color:#9a3412;">Outstanding</div>
        <div style="font-size:18px;font-weight:600;">₹' . number_format(max($outstanding,0),2) . '</div>
    </div>';
    
    echo '<div style="background:#ecfeff;padding:14px;border-radius:10px;">
        <div style="font-size:12px;color:#155e75;">Advance</div>
        <div style="font-size:18px;font-weight:600;">₹' . number_format($advance,2) . '</div>
    </div>';
    
    if ( $net_position > 0 ) {
        echo '<div style="background:#fef2f2;padding:14px;border-radius:10px;border:1px solid #fecaca;">
            <div style="font-size:12px;color:#991b1b;">Net Payable</div>
            <div style="font-size:20px;font-weight:700;color:#dc2626;">
                ₹' . number_format($net_position,2) . '
            </div>
        </div>';
    } else {
        echo '<div style="background:#f0fdf4;padding:14px;border-radius:10px;border:1px solid #bbf7d0;">
            <div style="font-size:12px;color:#166534;">Net Credit</div>
            <div style="font-size:20px;font-weight:700;color:#16a34a;">
                ₹' . number_format(abs($net_position),2) . '
            </div>
        </div>';
    }
    
    echo '</div>';


    /* -----------------------------
     * LEDGER ENTRIES (CARDS)
     * ----------------------------- */
    echo '<div style="
        display:grid;
        grid-template-columns: 72px 1fr 80px;
        background:#f1f5f9;
        padding:8px 10px;
        font-weight:600;
        font-size:12px;
    ">';
    
    echo '<div>Date</div>
          <div>Particulars</div>
          <div style="text-align:right;">Balance</div>';
    
    echo '</div>';


    
   $running_balance = 0;

foreach ( $rows as $row ) {

    $running_balance += floatval($row->debit);
    $running_balance -= floatval($row->credit);

    $balance_color = $running_balance > 0 ? '#dc2626' : '#16a34a';

    echo '<div style="
        display:grid;
        grid-template-columns: 72px 1fr 80px;
        padding:10px;
        border-top:1px solid #e5e7eb;
        font-size:13px;
        background:#ffffff;
    ">';

    // Date: dd/mm/yy
    echo '<div style="color:#475569;font-size:12px;">'
        . esc_html( date('d/m/y', strtotime($row->txn_date)) )
        . '</div>';

    echo '<div style="line-height:1.25;">
        <div style="font-weight:500;">'
            . esc_html( ucfirst(strtolower($row->txn_type)) )
        . '</div>
        <div style="font-size:11px;color:#94a3b8;">'
            . esc_html($row->ref_id)
        . '</div>';

    // Debit / Credit inline (ledger-safe)
    if ( $row->debit > 0 ) {
        echo '<div style="font-size:12px;color:#dc2626;margin-top:2px;">
            Dr ₹' . number_format($row->debit,0) . '
        </div>';
    }

    if ( $row->credit > 0 ) {
        echo '<div style="font-size:12px;color:#16a34a;margin-top:2px;">
            Cr ₹' . number_format($row->credit,0) . '
        </div>';
    }

    echo '</div>';

    echo '<div style="
        text-align:right;
        font-weight:600;
        color:' . $balance_color . ';
        font-size:13px;
    ">
        ₹' . number_format($running_balance,0) . '
    </div>';

    echo '</div>';
}


    /* -----------------------------
     * EXPORT (PASS 2)
     * ----------------------------- */
    $export_url = add_query_arg(
        [
            'page'    => 'torna-my-flat',
            'tab'     => 'ledger',
            'flat_id' => $flat_id,
            'export'  => 'csv',
        ],
        admin_url( 'admin.php' )
    );

    echo '<p style="margin-top:18px;">';
    echo '<a href="' . esc_url($export_url) . '" class="button">Export CSV</a>';
    echo '</p>';

    echo '</div>';
}

function torna_render_my_flat_notices( $flat_id ) {

    if ( ! $flat_id ) {
        echo '<p>No flat assigned.</p>';
        return;
    }

    global $wpdb;
    $notices_table = $wpdb->prefix . 'torna_flat_notices';

    $selected_notice_id = intval( $_GET['notice_id'] ?? 0 );

    /* ---------------------------
     * FETCH NOTICES
     * --------------------------- */
    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT notice_id, title, message, severity, created_at
             FROM $notices_table
             WHERE flat_id = %d
               AND is_active = 1
             ORDER BY created_at DESC",
            $flat_id
        )
    );

    echo '<div class="torna-my-flat-notices">';

    if ( empty( $rows ) ) {
        echo '<div style="
            background:#f8fafc;
            border:1px dashed #cbd5e1;
            padding:14px;
            border-radius:8px;
            color:#475569;
        ">
            No notices for your flat.
        </div>';
        echo '</div>';
        return;
    }

    /* =========================================================
     * DETAIL VIEW (single notice)
     * ========================================================= */
    if ( $selected_notice_id ) {

        $notice = null;
        foreach ( $rows as $r ) {
            if ( intval($r->notice_id) === $selected_notice_id ) {
                $notice = $r;
                break;
            }
        }

        if ( ! $notice ) {
            echo '<p>Notice not found.</p>';
            echo '</div>';
            return;
        }

        $color = '#2271b1';
        if ( $notice->severity === 'warning' )   $color = '#dba617';
        if ( $notice->severity === 'important' ) $color = '#d63638';

        echo '<div style="
            border-left:4px solid ' . esc_attr($color) . ';
            background:#ffffff;
            padding:16px;
            border-radius:10px;
        ">';

        echo '<div style="font-size:12px;color:#64748b;margin-bottom:6px;">'
            . esc_html( ucfirst($notice->severity) )
            . ' · '
            . esc_html( date('d M Y', strtotime($notice->created_at)) )
            . '</div>';

        echo '<h3 style="margin-top:0;">'
            . esc_html( $notice->title )
            . '</h3>';

        echo '<div style="line-height:1.6;color:#1f2937;">'
            . nl2br( esc_html( $notice->message ) )
            . '</div>';

        echo '<div style="margin-top:16px;">';
        echo '<a href="' . esc_url(
            remove_query_arg( 'notice_id' )
        ) . '" class="button">';
        echo '← Back to Notices';
        echo '</a>';
        echo '</div>';

        echo '</div>';
        echo '</div>';
        return;
    }

    /* =========================================================
     * LIST VIEW (compact)
     * ========================================================= */
    foreach ( $rows as $n ) {

        $color = '#2271b1';
        if ( $n->severity === 'warning' )   $color = '#dba617';
        if ( $n->severity === 'important' ) $color = '#d63638';

        $url = add_query_arg(
            'notice_id',
            intval($n->notice_id)
        );

        echo '<a href="' . esc_url($url) . '" style="text-decoration:none;">';

        echo '<div style="
            border-left:4px solid ' . esc_attr($color) . ';
            background:#ffffff;
            padding:12px;
            margin-bottom:10px;
            border-radius:8px;
            box-shadow:0 1px 2px rgba(0,0,0,0.04);
        ">';

        echo '<div style="font-weight:600;color:#111827;">'
            . esc_html( $n->title )
            . '</div>';

        echo '<div style="font-size:12px;color:#64748b;">'
            . esc_html( ucfirst($n->severity) )
            . ' · '
            . esc_html( date('d M Y', strtotime($n->created_at)) )
            . '</div>';

        echo '</div>';
        echo '</a>';
    }

    echo '</div>';
}
