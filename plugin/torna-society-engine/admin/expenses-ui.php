<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * EXPENSES – LIST PAGE
 */
function torna_admin_expenses_list_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    /* ==========================
       FILTERS & SORTING
    ========================== */
    $from     = $_GET['from']     ?? '';
    $to       = $_GET['to']       ?? '';
    $category = $_GET['category'] ?? '';
    $mode     = $_GET['mode']     ?? '';
    $orderby  = $_GET['orderby']  ?? 'expense_date';
    $order    = $_GET['order']    ?? 'DESC';

    $allowed_orderby = [ 'expense_date', 'amount' ];
    if ( ! in_array( $orderby, $allowed_orderby, true ) ) {
        $orderby = 'expense_date';
    }

    $order = strtoupper( $order ) === 'ASC' ? 'ASC' : 'DESC';

    $where = "WHERE e.is_active = 1";

    if ( $from ) {
        $where .= " AND e.expense_date >= '" . esc_sql( $from ) . "'";
    }
    
    if ( $to ) {
        $where .= " AND e.expense_date <= '" . esc_sql( $to ) . "'";
    }
    
    if ( $category ) {
        $where .= " AND e.category_id = " . intval( $category );
    }
    
    if ( $mode ) {
        $where .= " AND e.payment_mode = '" . esc_sql( $mode ) . "'";
    }

    if ( $category ) {
        $where .= " AND e.category_id = " . intval( $category );
    }

    /* ==========================
       FETCH DATA
    ========================== */
    $rows = $wpdb->get_results(
        "
        SELECT
            e.expense_id,
            e.expense_date,
            c.category_name,
            e.amount,
            e.payment_mode,
            e.reference_no
        FROM {$wpdb->prefix}torna_expense_ledger e
        JOIN {$wpdb->prefix}torna_expense_categories c
            ON c.category_id = e.category_id
        $where
        ORDER BY $orderby $order
        "
    );

    /* Calculate Total */
    $total_expense = 0;
    foreach ( $rows as $r ) {
        $total_expense += floatval( $r->amount );
    }

    echo '<div class="torna-app-shell">';

    /* ==========================
       HEADER
    ========================== */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Expenses</h1>';
            echo '<p class="torna-page-sub">Track and review society expenditure</p>';
        echo '</div>';

        $export_url = add_query_arg(
            array_merge( $_GET, [ 'export' => 'csv' ] ),
            admin_url( 'admin.php?page=torna-expenses' )
        );

        echo '<div class="torna-page-actions">';
            echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">Export CSV</a>';
            echo '<button type="button" class="torna-btn-primary" onclick="window.print()">Print</button>';
        echo '</div>';
    echo '</div>';

    torna_render_expenses_tabs();

    /* ==========================
       SUMMARY METRIC
    ========================== */
    
    
    if ( $from || $to || $category || $mode ) {

        echo '<div class="torna-filter-active">';
            echo '<strong>Active Filters:</strong> ';
    
            if ( $from ) echo 'From ' . esc_html($from) . ' ';
            if ( $to ) echo 'To ' . esc_html($to) . ' ';
            if ( $category ) echo 'Category selected ';
            if ( $mode ) echo strtoupper(str_replace('_',' ', $mode)) . ' ';
        echo '</div>';
    }

    echo '<div class="torna-metric-card torna-metric-highlight" style="margin-bottom:1.5rem;">';
        echo '<div class="torna-metric-label">Total Expenses</div>';
        echo '<div class="torna-metric-value">₹' . number_format( $total_expense, 2 ) . '</div>';
    echo '</div>';

    /* ==========================
       FILTER
    ========================== */

    echo '<div class="torna-filter-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-expenses">';
    
    echo '<div class="torna-filter-grid">';
    
    /* From Date */
    echo '<div class="torna-filter-field">';
        echo '<label>From Date</label>';
        echo '<input type="date" name="from" value="' . esc_attr( $from ) . '">';
    echo '</div>';
    
    /* To Date */
    echo '<div class="torna-filter-field">';
        echo '<label>To Date</label>';
        echo '<input type="date" name="to" value="' . esc_attr( $to ) . '">';
    echo '</div>';
    
    /* Category */
    echo '<div class="torna-filter-field">';
        echo '<label>Category</label>';
        echo '<select name="category"><option value="">All Categories</option>';
    
        $cats = $wpdb->get_results(
            "SELECT category_id, category_name 
             FROM {$wpdb->prefix}torna_expense_categories 
             WHERE is_active = 1
             ORDER BY category_name"
        );
    
        foreach ( $cats as $c ) {
            echo '<option value="' . esc_attr( $c->category_id ) . '" '
               . selected( $category, $c->category_id, false ) . '>'
               . esc_html( $c->category_name ) . '</option>';
        }
    
        echo '</select>';
    echo '</div>';
    
    /* Payment Mode */
    echo '<div class="torna-filter-field">';
        echo '<label>Payment Mode</label>';
        echo '<select name="mode">
                <option value="">All Modes</option>
                <option value="cash" ' . selected($mode,'cash',false) . '>Cash</option>
                <option value="cheque" ' . selected($mode,'cheque',false) . '>Cheque</option>
                <option value="upi" ' . selected($mode,'upi',false) . '>UPI</option>
                <option value="bank_transfer" ' . selected($mode,'bank_transfer',false) . '>Bank Transfer</option>
              </select>';
    echo '</div>';
    
    /* Actions */
    echo '<div class="torna-filter-actions">';
        echo '<button type="submit" class="torna-btn-primary">Apply Filters</button>';
    
        if ( $from || $to || $category || $mode ) {
            echo '<a href="' . esc_url( admin_url('admin.php?page=torna-expenses') ) . '" 
                      class="torna-btn-utility">
                    Reset
                  </a>';
        }
    
    echo '</div>';
    
    echo '</div>';
    echo '</form>';
    echo '</div>';

    /* ==========================
       SORTING LINKS
    ========================== */

    $base = admin_url( 'admin.php?page=torna-expenses' );

    $sort = function ( $label, $col ) use ( $orderby, $order, $base ) {
        $new = ( $orderby === $col && $order === 'ASC' ) ? 'DESC' : 'ASC';
        return '<a href="' . esc_url( $base . '&orderby=' . $col . '&order=' . $new ) . '" class="torna-link-primary">'
                . esc_html( $label ) .
               '</a>';
    };

    /* ==========================
       TABLE
    ========================== */

    echo '<table class="widefat striped">';
    echo '<thead><tr>';
    echo '<th>' . $sort( 'Date', 'expense_date' ) . '</th>';
    echo '<th>Category</th>';
    echo '<th>' . $sort( 'Amount', 'amount' ) . '</th>';
    echo '<th>Mode</th>';
    echo '<th>Reference</th>';
    echo '</tr></thead><tbody>';

    if ( empty( $rows ) ) {
        echo '<tr>
                <td colspan="5">
                    <div class="torna-empty-state">
                        <div class="torna-empty-title">No Expenses Found</div>
                        <div class="torna-empty-sub">
                            Try adjusting filters or add new expense entry.
                        </div>
                    </div>
                </td>
              </tr>';
    } else {
        foreach ( $rows as $r ) {
            echo '<tr>';
            echo '<td data-label="Date">' . esc_html( $r->expense_date ) . '</td>';
            echo '<td data-label="Category">' . esc_html( $r->category_name ) . '</td>';
            echo '<td data-label="Amount" class="torna-expense-amount">
                    ₹' . number_format( $r->amount, 2 ) . '
                  </td>';
            echo '<td data-label="Mode">' . esc_html( strtoupper( str_replace( '_', ' ', $r->payment_mode ) ) ) . '</td>';
            echo '<td data-label="Reference">' . esc_html( $r->reference_no ?: '-' ) . '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody></table>';

    echo '</div>';
}


/**
 * ADD EXPENSE
 */

function torna_admin_expense_add_page() {

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $success = false;

    /* ==========================
       HANDLE SUBMIT
    ========================== */
    if (
        isset( $_POST['torna_add_expense_nonce'] )
        && wp_verify_nonce( $_POST['torna_add_expense_nonce'], 'torna_add_expense' )
    ) {

        $table = $wpdb->prefix . 'torna_expense_ledger';

        $wpdb->insert(
            $table,
            [
                'category_id'   => intval( $_POST['category_id'] ),
                'expense_date'  => sanitize_text_field( $_POST['expense_date'] ),
                'amount'        => floatval( $_POST['amount'] ),
                'payment_mode'  => sanitize_text_field( $_POST['payment_mode'] ),
                'reference_no'  => sanitize_text_field( $_POST['reference_no'] ),
                'description'   => sanitize_textarea_field( $_POST['description'] ),
                'recorded_by'   => get_current_user_id(),
                'is_active'     => 1,
            ],
            [ '%d', '%s', '%f', '%s', '%s', '%s', '%d', '%d' ]
        );

        $success = true;
    }

    /* ==========================
       FETCH CATEGORIES
    ========================== */
    $categories = $wpdb->get_results(
        "SELECT category_id, category_name
         FROM {$wpdb->prefix}torna_expense_categories
         WHERE is_active = 1
         ORDER BY category_name"
    );

    echo '<div class="torna-app-shell">';

    /* ==========================
       HEADER
    ========================== */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Add Expense</h1>';
            echo '<p class="torna-page-sub">Record a new society expense entry</p>';
        echo '</div>';
    echo '</div>';

    torna_render_expenses_tabs();

    /* ==========================
       SUCCESS FEEDBACK
    ========================== */

    if ( $success ) {
        echo '<div class="torna-success-card">';
            echo '<div class="torna-success-title">Expense Recorded</div>';
            echo '<div class="torna-success-sub">
                    The expense entry has been successfully saved.
                  </div>';
        echo '</div>';
    }

    /* ==========================
       FORM
    ========================== */

    echo '<form method="post">';
    wp_nonce_field( 'torna_add_expense', 'torna_add_expense_nonce' );

    echo '<div class="torna-form-card torna-form-card-centered">';

    echo '<div class="torna-section-title">Expense Details</div>';

    echo '<div class="torna-form-grid">';

    /* Date */
    echo '<div class="torna-field">';
        echo '<label>Date</label>';
        echo '<input type="date"
                      name="expense_date"
                      value="' . esc_attr( date('Y-m-d') ) . '"
                      required>';
    echo '</div>';

    /* Category */
    echo '<div class="torna-field">';
        echo '<label>Category</label>';
        echo '<select name="category_id" required>';
        echo '<option value="">Select Category</option>';
        foreach ( $categories as $c ) {
            echo '<option value="' . esc_attr( $c->category_id ) . '">'
                . esc_html( $c->category_name )
                . '</option>';
        }
        echo '</select>';
    echo '</div>';

    /* Amount */
    echo '<div class="torna-field">';
        echo '<label>Amount</label>';
        echo '<input type="number"
                      step="0.01"
                      min="0.01"
                      name="amount"
                      class="torna-expense-input"
                      required>';
    echo '</div>';

    /* Payment Mode */
    echo '<div class="torna-field">';
        echo '<label>Payment Mode</label>';
        echo '<select name="payment_mode" required>
                <option value="cash">Cash</option>
                <option value="cheque">Cheque</option>
                <option value="upi">UPI</option>
                <option value="bank_transfer">Bank Transfer</option>
              </select>';
    echo '</div>';

    /* Reference */
    echo '<div class="torna-field">';
        echo '<label>Reference No</label>';
        echo '<input type="text" name="reference_no">';
    echo '</div>';

    /* Description */
    echo '<div class="torna-field torna-field-full">';
        echo '<label>Description</label>';
        echo '<textarea name="description" rows="3" required></textarea>';
    echo '</div>';

    echo '</div>'; // form grid

    echo '<div class="torna-form-actions">';
        echo '<button type="submit" class="torna-btn-primary torna-btn-large">
                Save Expense
              </button>';
    echo '</div>';

    echo '</div>'; // form card
    echo '</form>';

    echo '</div>'; // app shell
}


