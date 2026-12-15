<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_admin_reports_placeholder() {

    if ( ! is_user_logged_in() ) {
        wp_die( 'Access denied.' );
    }

    // Reports are strictly committee/admin only
    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'You are not allowed to access financial reports.' );
    }

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';

    echo '<h1>Financial Reports</h1>';

    torna_render_reports_tabs();

    echo '<div class="torna-metric-grid" style="margin-top:1.5rem;">';

    /* ==============================
       Collection Report
    ============================== */
    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Collection Analysis</div>';
    echo '<div class="torna-metric-value">Demand vs Collection</div>';
    echo '<p style="margin-top:0.5rem;color:var(--torna-muted);font-size:0.85rem;">
            View collection efficiency, outstanding trends, and monthly performance.
          </p>';
    echo '<a href="' . esc_url( admin_url( 'admin.php?page=torna-report-demand' ) ) . '" 
            class="torna-btn-primary torna-btn-small"
            style="margin-top:0.75rem;display:inline-block;">
            Open Report
          </a>';
    echo '</div>';

    /* ==============================
       Outstanding Report
    ============================== */
    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Outstanding Summary</div>';
    echo '<div class="torna-metric-value">Flat-wise Dues</div>';
    echo '<p style="margin-top:0.5rem;color:var(--torna-muted);font-size:0.85rem;">
            Analyse overdue and partially paid bills across flats.
          </p>';
    echo '<a href="' . esc_url( admin_url( 'admin.php?page=torna-report-outstanding' ) ) . '" 
            class="torna-btn-primary torna-btn-small"
            style="margin-top:0.75rem;display:inline-block;">
            Open Report
          </a>';
    echo '</div>';

    /* ==============================
       Expense Report
    ============================== */
    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Expense Breakdown</div>';
    echo '<div class="torna-metric-value">Category Analysis</div>';
    echo '<p style="margin-top:0.5rem;color:var(--torna-muted);font-size:0.85rem;">
            Track spending patterns and monthly expense distribution.
          </p>';
    echo '<a href="' . esc_url( admin_url( 'admin.php?page=torna-report-expenses' ) ) . '" 
            class="torna-btn-primary torna-btn-small"
            style="margin-top:0.75rem;display:inline-block;">
            Open Report
          </a>';
    echo '</div>';

    /* ==============================
       Income vs Expense
    ============================== */
    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Financial Health</div>';
    echo '<div class="torna-metric-value">Income vs Expense</div>';
    echo '<p style="margin-top:0.5rem;color:var(--torna-muted);font-size:0.85rem;">
            Evaluate surplus or deficit across selected periods.
          </p>';
    echo '<a href="' . esc_url( admin_url( 'admin.php?page=torna-report-income-expense' ) ) . '" 
            class="torna-btn-primary torna-btn-small"
            style="margin-top:0.75rem;display:inline-block;">
            Open Report
          </a>';
    echo '</div>';

    echo '</div>'; // grid
    echo '</div>'; // app shell
    echo '</div>'; // wrap
}


function torna_report_expense_vs_maintenance_page() {

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to access this page.' );
    }

    global $wpdb;

    $month = $_GET['month'] ?? date('Y-m');

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Expense vs Maintenance</h1>';

    torna_render_reports_tabs();

    /* ==========================
       EXPORT
    ========================== */
    $export_url = add_query_arg(
        array_merge( $_GET, [ 'export' => 'csv' ] ),
        admin_url( 'admin.php' )
    );

    echo '<div style="margin-bottom:1rem;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">Export CSV</a>';
    echo '</div>';

    /* ==========================
       FILTER
    ========================== */
    echo '<div class="torna-filter-card">';
    echo '<form method="get" class="torna-filter-form">';
    echo '<input type="hidden" name="page" value="torna-report-expense-vs-maintenance">';
    echo '<div class="torna-filter-grid">';
    echo '<div class="torna-filter-field">';
    echo '<label>Month</label>';
    echo '<input type="month" name="month" value="' . esc_attr($month) . '">';
    echo '</div>';
    echo '<div class="torna-filter-actions">';
    submit_button('View Report', 'secondary', '', false);
    echo '</div>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    /* ==========================
       DATA
    ========================== */
    $maintenance = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT
                SUM(b.total_amount) AS demand,
                COALESCE(SUM(x.allocated_amount),0) AS collected
            FROM {$wpdb->prefix}torna_maintenance_bills b
            LEFT JOIN (SELECT bill_id, SUM(allocated_amount) AS allocated_amount FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active = 1 GROUP BY bill_id) x
                ON x.bill_id = b.bill_id
            WHERE b.is_active = 1
              AND b.bill_status IN ('published','partially_paid','paid','overdue')
              AND b.bill_month = %s
            ",
            $month
        )
    );

    $expenses = $wpdb->get_var(
        $wpdb->prepare(
            "
            SELECT SUM(amount)
            FROM {$wpdb->prefix}torna_expense_ledger
            WHERE is_active = 1
              AND reversal_of_expense_id IS NULL
              AND DATE_FORMAT(expense_date,'%%Y-%%m') = %s
            ",
            $month
        )
    );

    $demand    = floatval( $maintenance->demand ?? 0 );
    $collected = floatval( $maintenance->collected ?? 0 );
    $expenses  = floatval( $expenses ?? 0 );
    $balance   = $collected - $expenses;

    if ( $demand == 0 && $collected == 0 && $expenses == 0 ) {
        echo '<div class="torna-empty-state" style="margin-top:1.5rem;">';
        echo '<div class="torna-empty-title">No financial data</div>';
        echo '<div class="torna-empty-sub">
                No maintenance or expense records found for selected month.
              </div>';
        echo '</div>';
        echo '</div></div>';
        return;
    }

    $status_label = $balance >= 0 ? 'Surplus' : 'Deficit';
    $status_color = $balance >= 0 ? 'var(--torna-success)' : 'var(--torna-danger)';

    /* ==========================
       METRIC GRID
    ========================== */
    echo '<div class="torna-metric-grid" style="margin-top:1.5rem;">';

    echo '<div class="torna-metric-card torna-metric-highlight">';
    echo '<div class="torna-metric-label">Maintenance Demand</div>';
    echo '<div class="torna-metric-value">₹' . number_format($demand,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card torna-metric-success">';
    echo '<div class="torna-metric-label">Collected</div>';
    echo '<div class="torna-metric-value">₹' . number_format($collected,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Expenses</div>';
    echo '<div class="torna-metric-value">₹' . number_format($expenses,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Collections less Expenses — Analytical Difference</div>';
    echo '<div class="torna-metric-value" style="color:' . esc_attr($status_color) . ';">
            ₹' . number_format($balance,2) . '
          </div>';
    echo '</div>';

    echo '</div>';

    /* ==========================
       VISUAL BALANCE INDICATOR
    ========================== */
    if ( $collected > 0 ) {

        $expense_ratio = min( ($expenses / $collected) * 100, 100 );

        echo '<div style="margin-top:1.5rem;">';
        echo '<div style="font-size:0.8rem;color:var(--torna-muted);margin-bottom:0.4rem;">
                Expense Utilisation: ' . number_format($expense_ratio,1) . '%
              </div>';

        echo '<div style="
                background:#e5e7eb;
                border-radius:8px;
                height:10px;
                overflow:hidden;">
                <div style="
                    width:' . esc_attr($expense_ratio) . '%;
                    background:' . esc_attr($status_color) . ';
                    height:10px;">
                </div>
              </div>';

        echo '</div>';
    }

    echo '</div>'; // app shell
    echo '</div>'; // wrap
}

function torna_report_demand_page() {

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to access this page.' );
    }

    $month = $_GET['month'] ?? date('Y-m');

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Monthly Demand vs Collection</h1>';

    torna_render_reports_tabs();

    /* ==========================
       EXPORT
    ========================== */
    $export_url = add_query_arg(
        array_merge( $_GET, [ 'export' => 'csv' ] ),
        admin_url( 'admin.php' )
    );

    echo '<div style="margin-bottom:1rem;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">Export CSV</a>';
    echo '</div>';

    /* ==========================
       FILTER
    ========================== */
    echo '<div class="torna-filter-card">';
    echo '<form method="get" class="torna-filter-form">';
    echo '<input type="hidden" name="page" value="torna-report-demand">';
    echo '<div class="torna-filter-grid">';
    echo '<div class="torna-filter-field">';
    echo '<label>Month</label>';
    echo '<input type="month" name="month" value="' . esc_attr($month) . '">';
    echo '</div>';
    echo '<div class="torna-filter-actions">';
    submit_button('View Report', 'secondary', '', false);
    echo '</div>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    /* ==========================
       DATA
    ========================== */
    $report = torna_get_monthly_demand_collection($month);

    if ( ! $report ) {
        echo '<div class="torna-empty-state" style="margin-top:1.5rem;">';
        echo '<div class="torna-empty-title">No data available</div>';
        echo '<div class="torna-empty-sub">
                No published bills or payments found for selected month.
              </div>';
        echo '</div>';
        echo '</div></div>';
        return;
    }

    $demand      = floatval( $report->total_demand );
    $collected   = floatval( $report->total_collected );
    $outstanding = floatval( $report->total_outstanding );
    $efficiency  = $demand > 0 ? round( ($collected / $demand) * 100, 1 ) : 0;

    $eff_color = 'var(--torna-success)';
    if ( $efficiency < 70 ) $eff_color = '#d97706';
    if ( $efficiency < 40 ) $eff_color = 'var(--torna-danger)';

    /* ==========================
       METRIC GRID
    ========================== */
    echo '<div class="torna-metric-grid" style="margin-top:1.5rem;">';

    echo '<div class="torna-metric-card torna-metric-highlight">';
    echo '<div class="torna-metric-label">Total Demand</div>';
    echo '<div class="torna-metric-value">₹' . number_format($demand,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card torna-metric-success">';
    echo '<div class="torna-metric-label">Total Collected</div>';
    echo '<div class="torna-metric-value">₹' . number_format($collected,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Outstanding</div>';
    echo '<div class="torna-metric-value" style="color:' . esc_attr(
        $outstanding > 0 ? 'var(--torna-danger)' : 'var(--torna-success)'
    ) . ';">₹' . number_format($outstanding,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Collection Efficiency</div>';
    echo '<div class="torna-metric-value" style="color:' . esc_attr($eff_color) . ';">
            ' . esc_html($efficiency) . '%
          </div>';

    echo '<div style="margin-top:0.75rem;">
            <div style="
                background:#e5e7eb;
                border-radius:8px;
                height:8px;
                overflow:hidden;">
                <div style="
                    width:' . esc_attr($efficiency) . '%;
                    background:' . esc_attr($eff_color) . ';
                    height:8px;"></div>
            </div>
          </div>';

    echo '</div>';

    echo '</div>'; // metric grid

    echo '</div>'; // app shell
    echo '</div>'; // wrap
}


function torna_report_outstanding_page() {

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to access this page.' );
    }

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Outstanding Dues</h1>';
    echo '<p>Shows only flats with outstanding balances. Billed and allocated payment totals exclude fully settled flats.</p>';

    torna_render_reports_tabs();

    /* ==========================
       EXPORT
    ========================== */
    $export_url = add_query_arg(
        array_merge( $_GET, [ 'export' => 'csv' ] ),
        admin_url( 'admin.php' )
    );

    echo '<div style="margin-bottom:1rem;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">Export CSV</a>';
    echo '</div>';

    /* ==========================
       DATA
    ========================== */
    $rows = torna_get_outstanding_dues_report();

    if ( empty( $rows ) ) {
        echo '<div class="torna-empty-state" style="margin-top:1.5rem;">';
        echo '<div class="torna-empty-title">All Clear</div>';
        echo '<div class="torna-empty-sub">
                There are currently no outstanding dues across flats.
              </div>';
        echo '</div>';
        echo '</div></div>';
        return;
    }

    $total_billed = 0;
    $total_paid = 0;
    $total_outstanding = 0;

    foreach ( $rows as $r ) {
        $total_billed += floatval( $r->total_billed );
        $total_paid += floatval( $r->total_paid );
        $total_outstanding += floatval( $r->outstanding );
    }

    /* ==========================
       SUMMARY METRIC GRID
    ========================== */
    echo '<div class="torna-metric-grid" style="margin-top:1.5rem;">';

    echo '<div class="torna-metric-card torna-metric-highlight">';
    echo '<div class="torna-metric-label">Billed Amount — Flats with Dues</div>';
    echo '<div class="torna-metric-value">₹' . number_format($total_billed,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card torna-metric-success">';
    echo '<div class="torna-metric-label">Allocated Payments — Flats with Dues</div>';
    echo '<div class="torna-metric-value">₹' . number_format($total_paid,2) . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Total Outstanding Dues</div>';
    echo '<div class="torna-metric-value" style="color:var(--torna-danger);">
            ₹' . number_format($total_outstanding,2) . '
          </div>';
    echo '</div>';

    echo '</div>';

    /* ==========================
       TABLE
    ========================== */
    echo '<div style="margin-top:1.5rem;">';
    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>Flat</th>
                <th>Total Billed</th>
                <th>Allocated Payments</th>
                <th>Outstanding</th>
            </tr>
          </thead><tbody>';

    foreach ( $rows as $r ) {

        $row_outstanding = floatval( $r->outstanding );
        $color = $row_outstanding > 0 ? 'var(--torna-danger)' : 'var(--torna-success)';
        $bg    = $row_outstanding > 0 ? 'rgba(220,38,38,0.05)' : 'transparent';

        echo '<tr style="background:' . esc_attr($bg) . ';">';
        echo '<td data-label="Flat"><strong>' . esc_html($r->flat_number) . '</strong></td>';
        echo '<td data-label="Total Billed">₹' . number_format($r->total_billed,2) . '</td>';
        echo '<td data-label="Allocated Payments">₹' . number_format($r->total_paid,2) . '</td>';
        echo '<td data-label="Outstanding" style="color:' . esc_attr($color) . ';font-weight:600;">
                ₹' . number_format($r->outstanding,2) . '
              </td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    echo '</div>'; // app shell
    echo '</div>'; // wrap
}


function torna_report_efficiency_page() {

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to access this page.' );
    }

    $month = $_GET['month'] ?? date('Y-m');

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Collection Efficiency</h1>';

    torna_render_reports_tabs();

    /* ==========================
       EXPORT
    ========================== */
    $export_url = add_query_arg(
        array_merge( $_GET, [ 'export' => 'csv' ] ),
        admin_url( 'admin.php' )
    );

    echo '<div style="margin-bottom:1rem;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">Export CSV</a>';
    echo '</div>';

    /* ==========================
       FILTER
    ========================== */
    echo '<div class="torna-filter-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-report-efficiency">';
    echo '<div class="torna-filter-grid">';
    echo '<div>';
    echo '<label>Month</label>';
    echo '<input type="month" name="month" value="' . esc_attr($month) . '">';
    echo '</div>';
    echo '<div>';
    submit_button('View', 'secondary', '', false);
    echo '</div>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    /* ==========================
       DATA
    ========================== */
    $r = torna_get_collection_efficiency_report($month);

    if ( ! $r ) {
        echo '<div class="torna-empty-state" style="margin-top:1.5rem;">';
        echo '<div class="torna-empty-title">No Data Found</div>';
        echo '<div class="torna-empty-sub">
                No billing activity found for this month.
              </div>';
        echo '</div>';
        echo '</div></div>';
        return;
    }

    $flats_billed          = intval( $r->flats_billed );
    $flats_paid            = intval( $r->flats_paid );
    $collection_percent    = floatval( $r->collection_percent );
    $participation_percent = floatval( $r->participation_percent );

    $collection_color =
        $collection_percent >= 90 ? 'var(--torna-success)' :
        ( $collection_percent >= 70 ? '#f59e0b' : 'var(--torna-danger)' );

    $participation_color =
        $participation_percent >= 90 ? 'var(--torna-success)' :
        ( $participation_percent >= 70 ? '#f59e0b' : 'var(--torna-danger)' );

    /* ==========================
       METRIC GRID
    ========================== */
    echo '<div class="torna-metric-grid" style="margin-top:1.5rem;">';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Flats Billed</div>';
    echo '<div class="torna-metric-value">' . $flats_billed . '</div>';
    echo '</div>';

    echo '<div class="torna-metric-card">';
    echo '<div class="torna-metric-label">Flats Paid</div>';
    echo '<div class="torna-metric-value">' . $flats_paid . '</div>';
    echo '</div>';

    echo '</div>';

    /* ==========================
       COLLECTION % CARD
    ========================== */
    echo '<div class="torna-form-card" style="margin-top:1.5rem;">';
    echo '<div class="torna-section-title">Collection Performance</div>';

    echo '<div style="margin-top:0.75rem;">';
    echo '<div style="display:flex;justify-content:space-between;margin-bottom:0.4rem;">';
    echo '<strong style="color:' . esc_attr($collection_color) . ';">
            ' . number_format($collection_percent,2) . '%
          </strong>';
    echo '<span style="font-size:0.85rem;color:var(--torna-muted);">
            Amount Collected vs Billed
          </span>';
    echo '</div>';

    echo '<div style="
            height:0.6rem;
            background:#e5e7eb;
            border-radius:0.5rem;
            overflow:hidden;
        ">
            <div style="
                width:' . esc_attr($collection_percent) . '%;
                background:' . esc_attr($collection_color) . ';
                height:100%;
            "></div>
          </div>';
    echo '</div>';
    echo '</div>';

    /* ==========================
       PARTICIPATION % CARD
    ========================== */
    echo '<div class="torna-form-card" style="margin-top:1rem;">';
    echo '<div class="torna-section-title">Participation Rate</div>';

    echo '<div style="margin-top:0.75rem;">';
    echo '<div style="display:flex;justify-content:space-between;margin-bottom:0.4rem;">';
    echo '<strong style="color:' . esc_attr($participation_color) . ';">
            ' . number_format($participation_percent,2) . '%
          </strong>';
    echo '<span style="font-size:0.85rem;color:var(--torna-muted);">
            Flats that paid vs Flats billed
          </span>';
    echo '</div>';

    echo '<div style="
            height:0.6rem;
            background:#e5e7eb;
            border-radius:0.5rem;
            overflow:hidden;
        ">
            <div style="
                width:' . esc_attr($participation_percent) . '%;
                background:' . esc_attr($participation_color) . ';
                height:100%;
            "></div>
          </div>';
    echo '</div>';
    echo '</div>';

    echo '</div>'; // app shell
    echo '</div>'; // wrap
}


function torna_report_components_page() {

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to access this page.' );
    }

    $month = $_GET['month'] ?? date('Y-m');

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';
    echo '<h1>Component-wise Demand</h1>';

    torna_render_reports_tabs();

    /* ==========================
       EXPORT
    ========================== */
    $export_url = add_query_arg(
        array_merge( $_GET, [ 'export' => 'csv' ] ),
        admin_url( 'admin.php' )
    );

    echo '<div style="margin-bottom:1rem;">';
    echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">Export CSV</a>';
    echo '</div>';

    /* ==========================
       FILTER
    ========================== */
    echo '<div class="torna-filter-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-report-components">';
    echo '<div class="torna-filter-grid">';
    echo '<div>';
    echo '<label>Month</label>';
    echo '<input type="month" name="month" value="' . esc_attr($month) . '">';
    echo '</div>';
    echo '<div>';
    submit_button('View', 'secondary', '', false);
    echo '</div>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    /* ==========================
       DATA
    ========================== */
    $rows = torna_get_component_wise_demand_report($month);

    if ( empty( $rows ) ) {
        echo '<div class="torna-empty-state" style="margin-top:1.5rem;">';
        echo '<div class="torna-empty-title">No Data Found</div>';
        echo '<div class="torna-empty-sub">
                No component demand found for selected month.
              </div>';
        echo '</div>';
        echo '</div></div>';
        return;
    }

    $total_demand = 0;
    foreach ( $rows as $r ) {
        $total_demand += floatval( $r->total_demand );
    }

    /* ==========================
       TOTAL SUMMARY
    ========================== */
    echo '<div class="torna-metric-card torna-metric-highlight" style="margin-top:1.5rem;">';
    echo '<div class="torna-metric-label">Total Demand (All Components)</div>';
    echo '<div class="torna-metric-value">₹' . number_format($total_demand,2) . '</div>';
    echo '</div>';

    /* ==========================
       TABLE
    ========================== */
    echo '<div style="margin-top:1.5rem;">';
    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>Group</th>
                <th>Component</th>
                <th>Total</th>
                <th style="width:180px;">Share</th>
            </tr>
          </thead><tbody>';

    foreach ( $rows as $r ) {

        $amount = floatval( $r->total_demand );
        $percent = $total_demand > 0
            ? round( ($amount / $total_demand) * 100, 1 )
            : 0;

        echo '<tr>';
        echo '<td data-label="Group">' . esc_html($r->reporting_group) . '</td>';
        echo '<td data-label="Component">' . esc_html($r->component_name) . '</td>';
        echo '<td data-label="Total">₹' . number_format($amount,2) . '</td>';

        echo '<td data-label="Share">';
        echo '<div style="font-size:12px;margin-bottom:4px;">
                ' . esc_html($percent) . '%
              </div>';
        echo '<div style="
                height:6px;
                background:#e5e7eb;
                border-radius:6px;
                overflow:hidden;
            ">
                <div style="
                    width:' . esc_attr($percent) . '%;
                    background:var(--torna-primary);
                    height:100%;
                "></div>
              </div>';
        echo '</td>';

        echo '</tr>';
    }

    echo '</tbody></table>';
    echo '</div>';

    echo '</div>'; // app shell
    echo '</div>'; // wrap
}




