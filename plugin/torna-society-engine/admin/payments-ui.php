<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Torna_Payments_Table extends WP_List_Table {

    public function get_columns() {
        return [
            'payment_id'   => 'Payment',
            'payment_mode' => 'Mode',
            'reference'    => 'Reference',
        ];
    }

    protected function get_sortable_columns() {
        return [
            'payment_date' => [ 'payment_date', false ],
            'amount'       => [ 'amount', false ],
            'status'       => [ 'payment_status', false ],
        ];
    }
    
    protected function column_payment_id( $item ) {
    
        $status_class = 'torna-status-' . $item['payment_status'];
    
        $receipt_url = admin_url(
            'admin.php?page=torna-print-receipt&payment_id=' . intval( $item['payment_id'] )
        );
    
        $actions  = '<div class="torna-payment-actions">';
    
        // Primary Action – Receipt
        $actions .= '<a href="' . esc_url( $receipt_url ) . '" class="torna-btn-utility torna-btn-small">
                        View Receipt
                     </a>';
    
        // Destructive Action – Reverse (if allowed)
        if ( in_array( $item['payment_status'], ['received','cleared'], true ) ) {
    
            $reverse_url = wp_nonce_url(
                admin_url(
                    'admin.php?page=torna-reverse-payment&payment_id=' . intval( $item['payment_id'] )
                ),
                'torna_reverse_payment_' . intval( $item['payment_id'] )
            );
    
            $actions .= '<a href="' . esc_url( $reverse_url ) . '" class="torna-btn-danger torna-btn-small">
                            Reverse
                         </a>';
        }
    
        $actions .= '</div>';
    
        return '
            <div class="torna-payment-card torna-payment-card--royal">
    
                <div class="torna-payment-card-head">
                    <div class="torna-payment-title">
                        Receipt #' . esc_html( $item['payment_id'] ) . '
                    </div>
    
                    <span class="torna-bill-status ' . esc_attr( $status_class ) . '">
                        ' . esc_html( ucfirst( $item['payment_status'] ) ) . '
                    </span>
                </div>
    
                <div class="torna-payment-meta">
                    Flat ' . esc_html( $item['flat_number'] ) . ' · 
                    ' . esc_html( date('d M Y', strtotime($item['payment_date'])) ) . '
                </div>
    
                <div class="torna-payment-amount">
                    ₹' . number_format( $item['amount'], 2 ) . '
                </div>
    
                ' . $actions . '
    
            </div>
        ';
    }



    public function prepare_items() {
        global $wpdb;

        $payments = $wpdb->prefix . 'torna_payments';
        $flats    = $wpdb->prefix . 'torna_flats';

        $per_page = 20;
        $paged    = $this->get_pagenum();
        $offset   = ( $paged - 1 ) * $per_page;

        $orderby = $_GET['orderby'] ?? 'payment_date';
        $order   = $_GET['order'] ?? 'DESC';
        
        // Filters
        $month = $_GET['month'] ?? '';
        $mode  = $_GET['mode']  ?? '';

        $allowed = [ 'payment_date', 'amount', 'payment_status' ];
        if ( ! in_array( $orderby, $allowed, true ) ) {
            $orderby = 'payment_date';
        }

        $order = strtoupper( $order ) === 'ASC' ? 'ASC' : 'DESC';
        
        $where  = "WHERE p.is_active = 1";
        $params = [];
        
        if ( $month ) {
            $where   .= " AND DATE_FORMAT(p.payment_date, '%Y-%m') = %s";
            $params[] = sanitize_text_field( $month );
        }
        
        if ( $mode ) {
            $where   .= " AND p.payment_mode = %s";
            $params[] = sanitize_text_field( $mode );
        }

        $sql = "
            SELECT
                p.payment_id,
                f.flat_number,
                p.payment_date,
                p.amount,
                p.payment_mode,
                p.payment_status,
                p.reference_no
            FROM $payments p
            JOIN $flats f ON f.flat_id = p.flat_id
            $where
            ORDER BY $orderby $order
            LIMIT %d OFFSET %d
        ";

        $prepare_args = array_merge( $params, [ $per_page, $offset ] );

        $this->items = $wpdb->get_results(
            $wpdb->prepare( $sql, $prepare_args ),
            ARRAY_A
        );

        $count_sql = "
            SELECT COUNT(*)
            FROM $payments p
            $where
        ";
        
        $total_items = $params
            ? $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) )
            : $wpdb->get_var( $count_sql );

        $this->set_pagination_args( [
            'total_items' => $total_items,
            'per_page'    => $per_page,
        ] );

        $this->_column_headers = [ $this->get_columns(), [], $this->get_sortable_columns() ];
    }

    protected function column_default( $item, $column_name ) {
        switch ( $column_name ) {
            case 'amount':
                return '₹' . number_format( $item['amount'], 2 );
            case 'status':
                return ucfirst( $item['payment_status'] );
            case 'reference':
                return esc_html( $item['reference_no'] ?? '-' );
            default:
                return esc_html( $item[ $column_name ] ?? '' );
        }
    }
}


function torna_admin_flat_ledger_placeholder() {

    global $wpdb;

    echo '<div class="torna-app-shell">';

    /* ==============================
       HEADER
    ============================== */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Flat Ledger</h1>';
            echo '<p class="torna-page-sub">Complete transaction history and balance summary</p>';
        echo '</div>';
    echo '</div>';

    torna_render_payments_tabs();

    $selected_flat = isset( $_GET['flat_id'] ) ? intval( $_GET['flat_id'] ) : 0;
    $from          = $_GET['from'] ?? '';
    $to            = $_GET['to'] ?? '';
    $allowed_flats = torna_get_user_flat_ids();

    if (
        $selected_flat &&
        is_array( $allowed_flats ) &&
        ! in_array( (int) $selected_flat, $allowed_flats, false )
    ) {
        wp_die( 'You are not allowed to view this flat ledger.' );
    }

    /* ==============================
       FILTER
    ============================== */

    echo '<div class="torna-filter-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-flat-ledger" />';

    echo '<div class="torna-filter-grid">';

    echo '<div class="torna-filter-field">';
    echo '<label>Flat</label>';
    echo '<select name="flat_id">';
    echo '<option value="">Select Flat</option>';
    foreach ( torna_get_flat_options() as $flat ) {
        $selected = selected( $selected_flat, $flat->flat_id, false );
        echo "<option value='{$flat->flat_id}' {$selected}>{$flat->flat_number}</option>";
    }
    echo '</select>';
    echo '</div>';

    echo '<div class="torna-filter-field">';
    echo '<label>From</label>';
    echo '<input type="date" name="from" value="' . esc_attr( $from ) . '" />';
    echo '</div>';

    echo '<div class="torna-filter-field">';
    echo '<label>To</label>';
    echo '<input type="date" name="to" value="' . esc_attr( $to ) . '" />';
    echo '</div>';

    echo '<div class="torna-filter-actions">';
    echo '<button type="submit" class="torna-btn-primary">View Ledger</button>';
    echo '</div>';

    echo '</div>';
    echo '</form>';
    echo '</div>';

    /* ==============================
       LEDGER OUTPUT
    ============================== */

    if ( $selected_flat ) {

        $rows = torna_get_flat_ledger( $selected_flat );

        if ( $rows ) {

            $total_debit  = 0;
            $total_credit = 0;

            foreach ( $rows as $r ) {
                $total_debit  += floatval( $r->debit );
                $total_credit += floatval( $r->credit );
            }

            $outstanding = $total_debit - $total_credit;
            
            if($outstanding < 0 ) {
                $outstanding = 0;
            }

            $advance_balance = $wpdb->get_var(
                $wpdb->prepare(
                    "
                    SELECT COALESCE(SUM(advance_amount),0)
                    FROM {$wpdb->prefix}torna_advance_balances
                    WHERE flat_id = %d
                      AND is_active = 1
                    ",
                    $selected_flat
                )
            );

            /* ==============================
               SUMMARY METRIC CARDS
            ============================== */

            echo '<div class="torna-metric-grid">';

            echo '<div class="torna-metric-card">';
            echo '<div class="torna-metric-label">Total Debit</div>';
            echo '<div class="torna-metric-value">₹' . number_format( $total_debit, 2 ) . '</div>';
            echo '</div>';

            echo '<div class="torna-metric-card">';
            echo '<div class="torna-metric-label">Total Credit</div>';
            echo '<div class="torna-metric-value">₹' . number_format( $total_credit, 2 ) . '</div>';
            echo '</div>';

            echo '<div class="torna-metric-card torna-metric-highlight">';
            echo '<div class="torna-metric-label">Outstanding</div>';
            echo '<div class="torna-metric-value">₹' . number_format( $outstanding, 2 ) . '</div>';
            echo '</div>';

            if ( $advance_balance > 0 ) {
                echo '<div class="torna-metric-card torna-metric-success">';
                echo '<div class="torna-metric-label">Advance Balance</div>';
                echo '<div class="torna-metric-value">₹' . number_format( $advance_balance, 2 ) . '</div>';
                echo '</div>';
            }

            echo '</div>';

            /* Advance Actions */
            if ( $advance_balance > 0 && torna_user_can( 'torna_manage_payments' ) ) {

                $refund_url = admin_url(
                    'admin.php?page=torna-refund-advance&flat_id=' . $selected_flat
                );

                $adjust_url = admin_url(
                    'admin.php?page=torna-adjust-advance&flat_id=' . $selected_flat
                );

                echo '<div class="torna-advance-actions">';
                echo '<a href="' . esc_url( $adjust_url ) . '" class="torna-btn-utility">Adjust Advance</a>';
                echo '<a href="' . esc_url( $refund_url ) . '" 
                        class="torna-btn-danger"
                        onclick="return confirm(\'Refund advance amount to member?\');">
                        Refund Advance
                      </a>';
                echo '</div>';
            }
        }

        /* ==============================
           LEDGER TABLE
        ============================== */

        echo '<table class="widefat striped">';
        echo '<thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Reference</th>
                    <th>Debit</th>
                    <th>Credit</th>
                </tr>
              </thead><tbody>';

        if ( $rows ) {
            foreach ( $rows as $row ) {
                echo '<tr>';
                echo '<td data-label="Date">' . esc_html( $row->txn_date ) . '</td>';
                echo '<td data-label="Type">' . esc_html( $row->txn_type ) . '</td>';
                echo '<td data-label="Reference">' . esc_html( $row->ref_id ) . '</td>';
                echo '<td data-label="Debit">' .
                        ( $row->debit ? '₹' . number_format( $row->debit, 2 ) : '-' ) .
                     '</td>';
                echo '<td data-label="Credit">' .
                        ( $row->credit ? '₹' . number_format( $row->credit, 2 ) : '-' ) .
                     '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="5">No ledger entries found.</td></tr>';
        }

        echo '</tbody></table>';
    }

    echo '</div>'; // app shell
}

function torna_admin_payments_placeholder() {

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }

    echo '<div class="torna-app-shell">';

        /* =========================
           HEADER
        ========================== */

        $export_url = add_query_arg(
            array_merge( $_GET, [ 'export' => 'csv' ] ),
            admin_url( 'admin.php' )
        );

        echo '<div class="torna-page-header">';

            echo '<div class="torna-page-title">';
                echo '<h1>Payments</h1>';
                echo '<p class="torna-page-sub">Manage society receipts and allocations</p>';
            echo '</div>';

            echo '<div class="torna-page-actions">';
                echo '<a href="' . esc_url( $export_url ) . '" class="torna-btn-utility">
                        Export CSV
                      </a>';
            echo '</div>';

        echo '</div>';

        torna_render_payments_tabs();

        /* =========================
           SUCCESS / ERROR FEEDBACK
        ========================== */

        if ( isset($_GET['payment_saved']) ) {

            echo '<div class="torna-success-card">';
                echo '<div class="torna-success-title">Payment Saved Successfully</div>';
                echo '<div class="torna-success-sub">
                        The payment has been recorded and allocated automatically.
                      </div>';
            echo '</div>';
        }

        if ( isset($_GET['payment_error']) ) {

            echo '<div class="torna-error-card">';
                echo '<div class="torna-error-title">Payment Failed</div>';
                echo '<div class="torna-error-sub">
                        Something went wrong while saving the payment.
                        No changes were committed.
                      </div>';
            echo '</div>';
        }

        if ( isset( $_GET['msg'] ) ) {

            if ( $_GET['msg'] === 'reversed' ) {

                echo '<div class="torna-success-card">';
                    echo '<div class="torna-success-title">Payment Reversed</div>';
                    echo '<div class="torna-success-sub">
                            The payment has been successfully reversed.
                          </div>';
                echo '</div>';
            }

            if ( $_GET['msg'] === 'invalid' ) {

                echo '<div class="torna-error-card">';
                    echo '<div class="torna-error-title">Reverse Not Allowed</div>';
                    echo '<div class="torna-error-sub">
                            This payment cannot be reversed.
                          </div>';
                echo '</div>';
            }
        }

        /* =========================
           FILTER BAR
        ========================== */

        echo '<div class="torna-filter-card">';
            torna_payments_filter_bar();
        echo '</div>';

        /* =========================
           TABLE
        ========================== */

        $table = new Torna_Payments_Table();
        $table->prepare_items();
        $table->display();

    echo '</div>';
}

function torna_admin_add_payment_page() {

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }

    echo '<div class="torna-app-shell">';

        /* =========================
           HEADER
        ========================== */

        echo '<div class="torna-page-header">';
            echo '<div class="torna-page-title">';
                echo '<h1>Add Payment</h1>';
                echo '<p class="torna-page-sub">Record a new society payment and preview allocation</p>';
            echo '</div>';
        echo '</div>';

        torna_render_payments_tabs();

        /* =========================
           FORM
        ========================== */

        echo '<form method="post"
              action="' . esc_url( admin_url( 'admin.php?page=torna-payment-preview' ) ) . '">';

        wp_nonce_field( 'torna_add_payment', 'torna_add_payment_nonce' );

        echo '<div class="torna-form-card torna-form-card-centered">';

            /* ==== SECTION: PAYMENT DETAILS ==== */
            echo '<div class="torna-section-block">';

                echo '<div class="torna-section-title">Payment Details</div>';

                echo '<div class="torna-form-grid">';

                    /* Flat */
                    echo '<div class="torna-field">';
                        echo '<label for="torna-flat">Flat</label>';
                        echo '<select id="torna-flat" name="flat_id" required>';
                            echo '<option value="">Select Flat</option>';
                            foreach ( torna_get_flat_options() as $flat ) {
                                echo '<option value="' . intval( $flat->flat_id ) . '">' .
                                     esc_html( $flat->flat_number ) .
                                     '</option>';
                            }
                        echo '</select>';
                    echo '</div>';

                    /* Date */
                    echo '<div class="torna-field">';
                        echo '<label for="torna-date">Payment Date</label>';
                        echo '<input type="date"
                                      id="torna-date"
                                      name="payment_date"
                                      value="' . esc_attr( date('Y-m-d') ) . '"
                                      required>';
                    echo '</div>';

                    /* Amount */
                    echo '<div class="torna-field">';
                        echo '<label for="torna-amount">Amount</label>';
                        echo '<input type="number"
                                      id="torna-amount"
                                      step="0.01"
                                      min="0.01"
                                      name="amount"
                                      required>';
                    echo '</div>';

                    /* Mode */
                    echo '<div class="torna-field">';
                        echo '<label for="torna-mode">Payment Mode</label>';
                        echo '<select id="torna-mode" name="payment_mode" required>
                                <option value="">Select Mode</option>
                                <option value="cash">Cash</option>
                                <option value="cheque">Cheque</option>
                                <option value="upi">UPI</option>
                                <option value="bank_transfer">Bank Transfer</option>
                              </select>';
                    echo '</div>';

                echo '</div>'; // form grid

            echo '</div>'; // section block

            /* ==== SECTION: ADDITIONAL ==== */
            echo '<div class="torna-section-block torna-section-muted">';

                echo '<div class="torna-section-title">Additional Information</div>';

                echo '<div class="torna-form-grid">';

                    echo '<div class="torna-field">';
                        echo '<label for="torna-reference">Reference No</label>';
                        echo '<input type="text" id="torna-reference" name="reference_no">';
                    echo '</div>';

                    echo '<div class="torna-field torna-field-full">';
                        echo '<label for="torna-notes">Notes</label>';
                        echo '<textarea id="torna-notes" name="notes" rows="3"></textarea>';
                    echo '</div>';

                echo '</div>';

            echo '</div>';

            /* ==== ACTION ==== */
            echo '<div class="torna-form-actions">';
                echo '<button type="submit" class="torna-btn-primary torna-btn-large">
                        Preview & Allocate Payment
                      </button>';
            echo '</div>';

        echo '</div>'; // form card

        echo '</form>';

    echo '</div>'; // app shell
}


function torna_admin_payment_preview_page() {

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }
    
    // if ( $flat_id <= 0 || $amount <= 0 ) {
    //     wp_die( 'Invalid payment data.' );
    // }
    
    if (
        empty( $_POST['torna_add_payment_nonce'] ) ||
        ! wp_verify_nonce( $_POST['torna_add_payment_nonce'], 'torna_add_payment' )
    ) {
        wp_die( 'Invalid request.' );
    }
    


    $flat_id      = intval( $_POST['flat_id'] );
    $payment_date = sanitize_text_field( $_POST['payment_date'] );
    $amount       = floatval( $_POST['amount'] );
    $mode         = sanitize_text_field( $_POST['payment_mode'] );
    $reference    = sanitize_text_field( $_POST['reference_no'] ?? '' );
    $notes        = sanitize_textarea_field( $_POST['notes'] ?? '' );

    if ( $amount <= 0 ) {
        wp_die( 'Invalid payment amount.' );
    }

    /* ---------------------------------
     * FETCH OUTSTANDING BILLS
     * --------------------------------- */
    global $wpdb;

    $bills = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT 
                b.bill_id,
                b.bill_month,
                b.total_amount,
                COALESCE(SUM(a.allocated_amount),0) AS paid
            FROM {$wpdb->prefix}torna_maintenance_bills b
            LEFT JOIN {$wpdb->prefix}torna_payment_allocations a
                ON a.bill_id = b.bill_id
               AND a.is_active = 1
            WHERE b.flat_id = %d
              AND b.is_active = 1
              AND b.bill_status IN ('published','partially_paid')
            GROUP BY b.bill_id
            ORDER BY b.bill_month ASC
            ",
            $flat_id
        )
    );

    /* ---------------------------------
     * AUTO-ALLOCATION (FIFO)
     * --------------------------------- */
    $remaining = $amount;
    $allocations = [];

    foreach ( $bills as $b ) {

        $due = floatval( $b->total_amount - $b->paid );

        if ( $due <= 0 || $remaining <= 0 ) {
            continue;
        }

        $allocate = min( $due, $remaining );

        $allocations[] = [
            'bill_id'    => $b->bill_id,
            'bill_month' => $b->bill_month,
            'amount'     => $allocate,
        ];

        $remaining -= $allocate;
    }

    /* ---------------------------------
     * UI
     * --------------------------------- */
    
    echo '<div class="torna-app-shell">';
    
    /* Header */
    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Payment Allocation Preview</h1>';
            echo '<p class="torna-page-sub">Review how this payment will be applied</p>';
        echo '</div>';
    echo '</div>';
    
    torna_render_payments_tabs();
    
    /* Payment Summary Metric */
    echo '<div class="torna-metric-card torna-metric-highlight" style="margin-bottom:1.5rem;">';
        echo '<div class="torna-metric-label">Payment Amount</div>';
        echo '<div class="torna-metric-value">₹' . number_format( $amount, 2 ) . '</div>';
    echo '</div>';
    
    /* Allocation Breakdown */
    echo '<div class="torna-form-card">';
    
    echo '<div class="torna-section-title">Bill Allocations</div>';
    
    if ( $allocations ) {
    
        echo '<div class="torna-allocation-table-wrapper">';
        echo '<table class="widefat striped">';
        echo '<thead>
            <tr>
                <th>Bill Month</th>
                <th>Allocated</th>
            </tr>
        </thead><tbody>';
    
        foreach ( $allocations as $a ) {
            echo '<tr>';
            echo '<td data-label="Bill Month">' . esc_html( $a['bill_month'] ) . '</td>';
            echo '<td data-label="Allocated">₹' . number_format( $a['amount'], 2 ) . '</td>';
            echo '</tr>';
        }
    
        if ( $remaining > 0 ) {
            echo '<tr class="torna-advance-row">';
            echo '<td data-label="Type"><strong>Advance Balance</strong></td>';
            echo '<td data-label="Amount"><strong>₹' . number_format( $remaining, 2 ) . '</strong></td>';
            echo '</tr>';
        }
    
        echo '</tbody></table>';
        echo '</div>';
    
    } else {
    
        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">No Outstanding Bills</div>';
            echo '<div class="torna-empty-sub">Full amount will be recorded as advance.</div>';
        echo '</div>';
    
        if ( $remaining > 0 ) {
            echo '<div class="torna-metric-card torna-metric-success" style="margin-top:1rem;">';
                echo '<div class="torna-metric-label">Advance Balance</div>';
                echo '<div class="torna-metric-value">₹' . number_format( $remaining, 2 ) . '</div>';
            echo '</div>';
        }
    }
    
    echo '</div>'; // form card
    
    /* Confirmation */
    echo '<form method="post"
            action="' . esc_url( admin_url( 'admin.php?page=torna-payment-confirm' ) ) . '"
            class="torna-confirm-form">';
    
    wp_nonce_field( 'torna_confirm_payment', 'torna_confirm_payment_nonce' );
    
    foreach ( $_POST as $k => $v ) {
        echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '">';
    }
    
    echo '<div class="torna-confirm-actions">';
    echo '<button type="submit" class="torna-btn-primary torna-btn-large">
            Confirm & Save Payment
          </button>';
    echo '</div>';
    
    echo '</form>';
    
    echo '</div>'; // app shell

}

add_action( 'admin_init', 'torna_handle_payment_confirm' );

function torna_handle_payment_confirm() {

    if ( ($_GET['page'] ?? '') !== 'torna-payment-confirm' ) {
        return;
    }

    if ( $_SERVER['REQUEST_METHOD'] !== 'POST' ) {
        wp_redirect( admin_url( 'admin.php?page=torna-payments' ) );
        exit;
    }

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }

    if (
        empty( $_POST['torna_confirm_payment_nonce'] ) ||
        ! wp_verify_nonce(
            $_POST['torna_confirm_payment_nonce'],
            'torna_confirm_payment'
        )
    ) {
        wp_die( 'Invalid request.' );
    }

    global $wpdb;

    $flat_id      = intval( $_POST['flat_id'] );
    $payment_date = sanitize_text_field( $_POST['payment_date'] );
    $amount       = floatval( $_POST['amount'] );
    $mode         = sanitize_text_field( $_POST['payment_mode'] );
    $reference    = sanitize_text_field( $_POST['reference_no'] ?? '' );
    $notes        = sanitize_textarea_field( $_POST['notes'] ?? '' );

    if ( $flat_id <= 0 || $amount <= 0 ) {
        wp_die( 'Invalid payment data.' );
    }

    $wpdb->query( 'START TRANSACTION' );

    try {

        $wpdb->insert(
            $wpdb->prefix . 'torna_payments',
            [
                'flat_id'        => $flat_id,
                'payment_date'   => $payment_date,
                'amount'         => $amount,
                'payment_mode'   => $mode,
                'reference_no'   => $reference,
                'payment_status' => 'received',
                'notes'          => $notes,
                'is_active'      => 1,
            ],
            [ '%d','%s','%f','%s','%s','%s','%s','%d' ]
        );

        $payment_id = $wpdb->insert_id;

        if ( ! $payment_id ) {
            throw new Exception( 'Payment insert failed.' );
        }

        $bills = $wpdb->get_results(
            $wpdb->prepare(
                "
                SELECT 
                    b.bill_id,
                    b.total_amount,
                    COALESCE(SUM(a.allocated_amount),0) AS paid
                FROM {$wpdb->prefix}torna_maintenance_bills b
                LEFT JOIN {$wpdb->prefix}torna_payment_allocations a
                    ON a.bill_id = b.bill_id
                   AND a.is_active = 1
                WHERE b.flat_id = %d
                  AND b.is_active = 1
                  AND b.bill_status IN ('published','partially_paid')
                GROUP BY b.bill_id
                ORDER BY b.bill_month ASC
                ",
                $flat_id
            )
        );

        $remaining = $amount;

        foreach ( $bills as $b ) {

            if ( $remaining <= 0 ) break;

            $due = floatval( $b->total_amount - $b->paid );
            if ( $due <= 0 ) continue;

            $allocate = min( $due, $remaining );

            torna_allocate_payment_to_bill(
                $payment_id,
                $b->bill_id,
                $allocate
            );

            $remaining -= $allocate;
        }

        if ( $remaining > 0 ) {
            $wpdb->insert(
                $wpdb->prefix . 'torna_advance_balances',
                [
                    'flat_id'        => $flat_id,
                    'payment_id'     => $payment_id,
                    'advance_amount' => $remaining,
                    'is_active'      => 1,
                ],
                [ '%d','%d','%f','%d' ]
            );
        }

        $wpdb->query( 'COMMIT' );

    } catch ( Exception $e ) {

        $wpdb->query( 'ROLLBACK' );

        wp_redirect(
            admin_url( 'admin.php?page=torna-payments&payment_error=1' )
        );
        exit;
    }

    wp_redirect(
        admin_url( 'admin.php?page=torna-payments&payment_saved=1' )
    );
    exit;
}

function torna_admin_reverse_payment_page() {

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }

    if ( empty( $_GET['payment_id'] ) ) {
        wp_die( 'Invalid payment.' );
    }

    $payment_id = intval( $_GET['payment_id'] );

    if ( ! wp_verify_nonce(
        $_GET['_wpnonce'] ?? '',
        'torna_reverse_payment_' . $payment_id
    ) ) {
        wp_die( 'Invalid request.' );
    }

    global $wpdb;

    $wpdb->query( 'START TRANSACTION' );

    try {

        /* -----------------------------
         * LOCK PAYMENT
         * ----------------------------- */
        $payment = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}torna_payments
                 WHERE payment_id = %d
                   AND is_active = 1
                 FOR UPDATE",
                $payment_id
            )
        );

        if ( ! $payment ) {
            throw new Exception( 'Payment not found.' );
        }

        if ( $payment->payment_status === 'reversed' ) {
            throw new Exception( 'Payment already reversed.' );
        }

        /* -----------------------------
         * REVERSE ALLOCATIONS
         * ----------------------------- */
        $allocs = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}torna_payment_allocations
                 WHERE payment_id = %d
                   AND is_active = 1",
                $payment_id
            )
        );

        foreach ( $allocs as $a ) {

            // deactivate allocation
            $wpdb->update(
                $wpdb->prefix . 'torna_payment_allocations',
                [ 'is_active' => 0 ],
                [ 'allocation_id' => $a->allocation_id ],
                [ '%d' ],
                [ '%d' ]
            );

            // reopen bill status
            torna_update_bill_status( $a->bill_id );
        }

        /* -----------------------------
         * REVERSE ADVANCE (IF ANY)
         * ----------------------------- */
        $wpdb->update(
            $wpdb->prefix . 'torna_advance_balances',
            [ 'is_active' => 0 ],
            [ 'payment_id' => $payment_id ],
            [ '%d' ],
            [ '%d' ]
        );

        /* -----------------------------
         * MARK PAYMENT REVERSED
         * ----------------------------- */
        $wpdb->update(
            $wpdb->prefix . 'torna_payments',
            [ 'payment_status' => 'reversed' ],
            [ 'payment_id' => $payment_id ],
            [ '%s' ],
            [ '%d' ]
        );

        $wpdb->query( 'COMMIT' );

    } catch ( Exception $e ) {

        $wpdb->query( 'ROLLBACK' );
        wp_die( 'Reversal failed: ' . esc_html( $e->getMessage() ) );
    }

    wp_redirect(
        admin_url( 'admin.php?page=torna-payments&torna_done=1' )
    );
    exit;
    
}

add_action( 'admin_init', 'torna_handle_reverse_payment' );

function torna_handle_reverse_payment() {

    if (
        empty( $_GET['page'] ) ||
        $_GET['page'] !== 'torna-reverse-payment' ||
        empty( $_GET['payment_id'] )
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }

    $payment_id = intval( $_GET['payment_id'] );

    if ( ! wp_verify_nonce(
        $_GET['_wpnonce'] ?? '',
        'torna_reverse_payment_' . $payment_id
    ) ) {
        wp_die( 'Invalid request.' );
    }

    global $wpdb;

    $table = $wpdb->prefix . 'torna_payments';

    $status = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT payment_status
             FROM $table
             WHERE payment_id = %d
               AND is_active = 1",
            $payment_id
        )
    );

    if ( ! in_array( $status, [ 'received', 'cleared' ], true ) ) {
        wp_redirect(
            admin_url( 'admin.php?page=torna-payments&msg=invalid' )
        );
        exit;
    }

    $wpdb->update(
        $table,
        [ 'payment_status' => 'reversed' ],
        [ 'payment_id' => $payment_id ],
        [ '%s' ],
        [ '%d' ]
    );

    wp_redirect(
        admin_url( 'admin.php?page=torna-payments&msg=reversed' )
    );
    exit;
}

//refund

add_action( 'admin_init', 'torna_handle_refund_advance' );

function torna_handle_refund_advance() {

    if (
        empty($_POST['torna_refund_nonce']) ||
        ! wp_verify_nonce($_POST['torna_refund_nonce'], 'torna_refund_advance')
    ) {
        return;
    }

    if ( ! torna_user_can('torna_manage_payments') ) {
        wp_die('Access denied.');
    }

    $flat_id   = intval($_POST['flat_id']);
    $amount    = floatval($_POST['amount']);
    $reference = sanitize_text_field($_POST['reference'] ?? '');

    if ( $flat_id <= 0 || $amount <= 0 ) {
        wp_redirect(
            admin_url("admin.php?page=torna-flat-ledger&flat_id={$flat_id}&refund=invalid")
        );
        exit;
    }

    $result = torna_issue_refund( $flat_id, $amount, $reference );

    wp_redirect(
        admin_url(
            "admin.php?page=torna-flat-ledger&flat_id={$flat_id}&refund=" .
            ( $result ? 'success' : 'failed' )
        )
    );
    exit;
}

function torna_admin_refund_advance_page() {

    if ( ! torna_user_can( 'torna_manage_payments' ) ) {
        wp_die( 'Access denied.' );
    }

    if ( empty($_GET['flat_id']) ) {
        wp_die( 'Invalid flat.' );
    }

    global $wpdb;
    $flat_id = intval($_GET['flat_id']);

    $advance = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT SUM(advance_amount)
             FROM {$wpdb->prefix}torna_advance_balances
             WHERE flat_id = %d AND is_active = 1",
            $flat_id
        )
    );

    echo '<div class="torna-app-shell">';

        /* =========================
           HEADER
        ========================== */

        echo '<div class="torna-page-header">';
            echo '<div class="torna-page-title">';
                echo '<h1>Refund Advance</h1>';
                echo '<p class="torna-page-sub">Return excess balance to member</p>';
            echo '</div>';
        echo '</div>';

        torna_render_payments_tabs();

        /* =========================
           NO ADVANCE CASE
        ========================== */

        if ( $advance <= 0 ) {
            echo '<div class="torna-empty-state">';
                echo '<div class="torna-empty-title">No Advance Available</div>';
                echo '<div class="torna-empty-sub">This flat has no refundable advance balance.</div>';
            echo '</div>';
            echo '</div>';
            return;
        }

        /* =========================
           NOTICES
        ========================== */

        if ( ($_GET['refund'] ?? '') === 'success' ) {
            echo '<div class="notice notice-success"><p>Refund processed successfully.</p></div>';
        } elseif ( ($_GET['refund'] ?? '') === 'failed' ) {
            echo '<div class="notice notice-error"><p>Refund failed.</p></div>';
        }

        /* =========================
           ADVANCE SUMMARY
        ========================== */

        echo '<div class="torna-metric-card torna-metric-success" style="margin-bottom:1.5rem;">';
            echo '<div class="torna-metric-label">Available Advance</div>';
            echo '<div class="torna-metric-value">₹' . number_format($advance, 2) . '</div>';
        echo '</div>';

        /* =========================
           REFUND FORM
        ========================== */

        echo '<form method="post">';
        wp_nonce_field( 'torna_refund_advance', 'torna_refund_nonce' );

        echo '<input type="hidden" name="flat_id" value="' . esc_attr($flat_id) . '">';

        echo '<div class="torna-form-card torna-form-card-centered">';

            echo '<div class="torna-section-title">Refund Details</div>';

            echo '<div class="torna-form-grid">';

                echo '<div class="torna-field">';
                    echo '<label for="torna-refund-amount">Refund Amount</label>';
                    echo '<input type="number"
                                  id="torna-refund-amount"
                                  step="0.01"
                                  min="0.01"
                                  max="' . esc_attr($advance) . '"
                                  name="amount"
                                  required>';
                echo '</div>';

                echo '<div class="torna-field">';
                    echo '<label for="torna-refund-reference">Reference</label>';
                    echo '<input type="text"
                                  id="torna-refund-reference"
                                  name="reference">';
                echo '</div>';

            echo '</div>';

            echo '<div class="torna-form-actions torna-danger-zone">';
                echo '<button type="submit" class="torna-btn-danger torna-btn-large">
                        Process Refund
                      </button>';
            echo '</div>';

        echo '</div>';

        echo '</form>';

    echo '</div>';
}


function torna_issue_refund( $flat_id, $amount, $reference = '' ) {

    global $wpdb;

    if ( $amount <= 0 ) {
        return false;
    }

    $advance_table  = $wpdb->prefix . 'torna_advance_balances';
    $payments_table = $wpdb->prefix . 'torna_payments';

    // Fetch active advance rows FIFO
    $advances = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT advance_id, advance_amount
            FROM $advance_table
            WHERE flat_id = %d AND is_active = 1
            ORDER BY advance_id ASC
            ",
            $flat_id
        )
    );

    if ( ! $advances ) {
        return false;
    }

    $total_advance = array_sum( wp_list_pluck( $advances, 'advance_amount' ) );

    if ( $total_advance < $amount ) {
        return false;
    }

    $wpdb->query('START TRANSACTION');

    try {

        // 1️⃣ Insert refund payment (negative)
        $wpdb->insert(
            $payments_table,
            [
                'flat_id'        => $flat_id,
                'payment_date'   => current_time('Y-m-d'),
                'amount'         => -1 * $amount,
                'payment_mode'   => 'bank_transfer',
                'payment_status' => 'cleared',
                'notes'          => 'Advance refund',
                'reference_no'   => $reference,
                'is_active'      => 1,
            ],
            [ '%d','%s','%f','%s','%s','%s','%s','%d' ]
        );

        if ( ! $wpdb->insert_id ) {
            throw new Exception('Refund payment insert failed.');
        }

        // 2️⃣ Consume advance FIFO
        $remaining = $amount;

        foreach ( $advances as $a ) {

            if ( $remaining <= 0 ) {
                break;
            }

            if ( $a->advance_amount <= $remaining ) {

                // Fully consume this row
                $wpdb->update(
                    $advance_table,
                    [ 'is_active' => 0 ],
                    [ 'advance_id' => $a->advance_id ],
                    [ '%d' ],
                    [ '%d' ]
                );

                $remaining -= $a->advance_amount;

            } else {

                // Partial consume → reduce amount
                $wpdb->update(
                    $advance_table,
                    [ 'advance_amount' => $a->advance_amount - $remaining ],
                    [ 'advance_id' => $a->advance_id ],
                    [ '%f' ],
                    [ '%d' ]
                );

                $remaining = 0;
            }
        }

        $wpdb->query('COMMIT');
        return true;

    } catch ( Exception $e ) {

        $wpdb->query('ROLLBACK');
        return false;
    }
}

function torna_admin_adjust_advance_page() {

    if ( ! torna_user_can('torna_manage_payments') ) {
        wp_die('Access denied.');
    }

    if ( empty($_GET['flat_id']) ) {
        wp_die('Invalid flat.');
    }

    global $wpdb;

    $flat_id = intval($_GET['flat_id']);

    /* =====================================================
     * FETCH ADVANCE BALANCE
     * ===================================================== */
    $advance = floatval(
        $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COALESCE(SUM(advance_amount),0)
                 FROM {$wpdb->prefix}torna_advance_balances
                 WHERE flat_id=%d AND is_active=1",
                $flat_id
            )
        )
    );

    if ( $advance <= 0 ) {
        wp_die('No advance available.');
    }

    /* =====================================================
     * HANDLE POST (APPLY ADJUSTMENT)
     * ===================================================== */
    if (
        isset($_POST['_wpnonce']) &&
        wp_verify_nonce($_POST['_wpnonce'], 'torna_adjust_advance') &&
        ! empty($_POST['adjust'])
    ) {

        $adjustments = array_map('floatval', $_POST['adjust']);
        
        if ( $total_adjust <= 0 ) {
            wp_die('No adjustment entered.');
        }

        if ( $total_adjust > $advance ) {
            wp_die('Adjustment exceeds available advance.');
        }

        $wpdb->query('START TRANSACTION');

        try {

            /* -----------------------------
             *  CREATE SYSTEM PAYMENT
             * ----------------------------- */
            $wpdb->insert(
                $wpdb->prefix . 'torna_payments',
                [
                    'flat_id'        => $flat_id,
                    'payment_date'   => current_time('Y-m-d'),
                    'amount'         => $total_adjust,
                    'payment_mode'   => 'advance',
                    'payment_status' => 'cleared',
                    'notes'          => 'Advance adjustment',
                    'is_active'      => 1,
                ],
                [ '%d','%s','%f','%s','%s','%s','%d' ]
            );

            $payment_id = $wpdb->insert_id;

            if ( ! $payment_id ) {
                throw new Exception('Failed to create adjustment payment.');
            }

            /* -----------------------------
             *  ALLOCATE TO BILLS
             * ----------------------------- */
            $total_adjust = 0;

            foreach ( $adjustments as $bill_id => $amount ) {
            
                $bill_id = intval($bill_id);
                $amount  = floatval($amount);
            
                if ( $amount <= 0 ) {
                    continue;
                }
            
                /* =========================
                   VALIDATE AGAINST ACTUAL DUE
                ========================== */
                $bill_due = torna_get_bill_balance( $bill_id );
            
                if ( $bill_due <= 0 ) {
                    continue;
                }
            
                if ( $amount > $bill_due ) {
                    $amount = $bill_due; // hard cap (no failure, safe)
                }
            
                /* =========================
                   ALLOCATE
                ========================== */
                $allocated = torna_allocate_payment_to_bill(
                    $payment_id,
                    $bill_id,
                    $amount
                );
            
                if ( $allocated ) {
                    $total_adjust += $allocated;
                }
            }

            /* -----------------------------
             *  UPDATE ADVANCE BALANCE
             * ----------------------------- */
            // deactivate existing advance rows
            $wpdb->update(
                $wpdb->prefix . 'torna_advance_balances',
                [ 'is_active' => 0 ],
                [ 'flat_id' => $flat_id ],
                [ '%d' ],
                [ '%d' ]
            );

            $remaining = $advance - $total_adjust;

            if ( $remaining > 0 ) {
                $wpdb->insert(
                    $wpdb->prefix . 'torna_advance_balances',
                    [
                        'flat_id'        => $flat_id,
                        'payment_id'     => $payment_id,
                        'advance_amount' => $remaining,
                        'is_active'      => 1,
                    ],
                    [ '%d','%d','%f','%d' ]
                );
            }

            $wpdb->query('COMMIT');

        } catch ( Exception $e ) {

            $wpdb->query('ROLLBACK');
            wp_die('Advance adjustment failed: ' . esc_html($e->getMessage()));
        }

        /* -----------------------------
         *  REDIRECT BACK TO LEDGER
         * ----------------------------- */
        wp_redirect(
            admin_url('admin.php?page=torna-flat-ledger&flat_id=' . $flat_id . '&adjusted=1')
        );
        exit;
    }

    /* =====================================================
     * FETCH UNPAID BILLS (UI)
     * ===================================================== */
    $bills = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT b.bill_id, b.bill_month,
                   (b.total_amount - COALESCE(SUM(a.allocated_amount),0)) AS due
            FROM {$wpdb->prefix}torna_maintenance_bills b
            LEFT JOIN {$wpdb->prefix}torna_payment_allocations a
                ON a.bill_id=b.bill_id AND a.is_active=1
            WHERE b.flat_id=%d
              AND b.bill_status IN ('published','partially_paid')
              AND b.is_active=1
            GROUP BY b.bill_id
            ORDER BY b.bill_month ASC
            ",
            $flat_id
        )
    );

    /* =====================================================
     * UI
     * ===================================================== */
    
    echo '<div class="torna-app-shell">';
    
    /* Header */
    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Adjust Advance</h1>';
            echo '<p class="torna-page-sub">Apply available advance against unpaid bills</p>';
        echo '</div>';
    echo '</div>';
    
    torna_render_payments_tabs();
    
    /* Available Advance Metric */
    echo '<div class="torna-metric-card torna-metric-success" style="margin-bottom:1.5rem;">';
        echo '<div class="torna-metric-label">Available Advance</div>';
        echo '<div class="torna-metric-value">₹' . number_format($advance,2) . '</div>';
    echo '</div>';
    
    if ( empty($bills) ) {
    
        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">No Unpaid Bills</div>';
            echo '<div class="torna-empty-sub">There are no eligible bills to adjust against.</div>';
        echo '</div>';
    
        echo '</div>';
        return;
    }
    
    /* Adjustment Form */
    echo '<form method="post">';
    wp_nonce_field('torna_adjust_advance');
    
    echo '<div class="torna-form-card">';
    
    echo '<div class="torna-section-title">Unpaid Bills</div>';
    
    echo '<div class="torna-adjust-table-wrapper">';
    
    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>Bill Month</th>
                <th>Due</th>
                <th>Adjust Amount</th>
            </tr>
          </thead><tbody>';
    
    foreach ($bills as $b) {
    
        echo '<tr>';
        echo '<td data-label="Bill Month">' . esc_html($b->bill_month) . '</td>';
        echo '<td data-label="Due">₹' . number_format($b->due,2) . '</td>';
        echo '<td data-label="Adjust">';
        echo '<input type="number"
                    step="0.01"
                    name="adjust['.$b->bill_id.']"
                    max="'.esc_attr($b->due).'"
                    min="0"
                    class="torna-adjust-input">';
        echo '</td>';
        echo '</tr>';
    }
    
    echo '</tbody></table>';
    echo '</div>';
    
    echo '<div class="torna-form-actions">';
    echo '<button type="submit"
            class="torna-btn-primary torna-btn-large">
            Apply Adjustment
         </button>';
    echo '</div>';
    
    echo '</div>'; // form card
    echo '</form>';
    
    echo '</div>'; // app shell

}

// Record advance balance for a flat
function torna_record_advance( $payment_id, $flat_id, $amount ) {
    global $wpdb;

    if ( $amount <= 0 ) {
        return false;
    }

    $advance = $wpdb->prefix . 'torna_advance_balances';

    $wpdb->insert(
        $advance,
        [
            'flat_id'        => $flat_id,
            'payment_id'     => $payment_id,
            'advance_amount' => $amount,
            'is_active'      => 1,
        ],
        [ '%d', '%d', '%f', '%d' ]
    );

    return true;
}

// Get receipt view for a payment (payment + allocations)
function torna_get_receipt_view( $payment_id ) {
    global $wpdb;

    $payments = $wpdb->prefix . 'torna_payments';
    $allocs   = $wpdb->prefix . 'torna_payment_allocations';
    $bills    = $wpdb->prefix . 'torna_maintenance_bills';

    // 1️⃣ Payment header
    $payment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT payment_id, flat_id, payment_date, amount,
                    payment_mode, reference_no, payment_status
             FROM $payments
             WHERE payment_id = %d AND is_active = 1",
            $payment_id
        )
    );

    if ( ! $payment ) {
        return null;
    }

    // 2️⃣ Allocations (where money went)
    $allocations = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT
                a.bill_id,
                b.bill_month,
                b.due_date,
                a.allocated_amount
             FROM $allocs a
             JOIN $bills b ON b.bill_id = a.bill_id
             WHERE a.payment_id = %d
               AND a.is_active = 1
             ORDER BY b.due_date",
            $payment_id
        )
    );

    // 3️⃣ Derived totals
    $allocated_total = 0;
    foreach ( $allocations as $a ) {
        $allocated_total += $a->allocated_amount;
    }

    $unallocated = max( 0, $payment->amount - $allocated_total );

    return [
        'payment'          => $payment,
        'allocations'      => $allocations,
        'allocated_total'  => $allocated_total,
        'unallocated'      => $unallocated,
    ];
}

// Payment allocation helper
function torna_allocate_payment_to_bill( $payment_id, $bill_id, $amount = null ) {
    global $wpdb;

    $payments = $wpdb->prefix . 'torna_payments';
    $allocs   = $wpdb->prefix . 'torna_payment_allocations';

    $payment = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT amount, payment_status
             FROM $payments
             WHERE payment_id = %d AND is_active = 1",
            $payment_id
        )
    );

    if ( ! $payment || $payment->payment_status === 'reversed' ) {
        return false;
    }

    $allocated_so_far = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(allocated_amount),0)
             FROM $allocs
             WHERE payment_id = %d AND is_active = 1",
            $payment_id
        )
    );

    $payment_balance = $payment->amount - $allocated_so_far;
    $bill_balance    = torna_get_bill_balance( $bill_id );

    if ( $payment_balance <= 0 || $bill_balance <= 0 ) {
        return false;
    }

    $allocate_amount = $amount === null
        ? min( $payment_balance, $bill_balance )
        : min( $amount, $payment_balance, $bill_balance );

    $wpdb->insert(
        $allocs,
        [
            'payment_id'       => $payment_id,
            'bill_id'          => $bill_id,
            'allocated_amount' => $allocate_amount,
            'is_active'        => 1,
        ],
        [ '%d', '%d', '%f', '%d' ]
    );

    torna_update_bill_status( $bill_id );

    return $allocate_amount;
}

function torna_payments_filter_bar() {

    $month = $_GET['month'] ?? '';
    $mode  = $_GET['mode']  ?? '';

    echo '<form method="get" class="torna-filter-form">';

        echo '<input type="hidden" name="page" value="torna-payments">';

        echo '<div class="torna-filter-grid">';

            /* Month */
            echo '<div class="torna-filter-field">';
                echo '<label for="torna-filter-month">Month</label>';
                echo '<input 
                        type="month" 
                        id="torna-filter-month"
                        name="month" 
                        value="' . esc_attr($month) . '"
                      >';
            echo '</div>';

            /* Mode */
            echo '<div class="torna-filter-field">';
                echo '<label for="torna-filter-mode">Payment Mode</label>';
                echo '<select id="torna-filter-mode" name="mode">';
                    echo '<option value="">All Modes</option>';

                    foreach ( ['cash','cheque','upi','bank_transfer'] as $m ) {
                        $sel = selected( $mode, $m, false );
                        echo "<option value='$m' $sel>" . strtoupper(str_replace('_',' ',$m)) . "</option>";
                    }

                echo '</select>';
            echo '</div>';

            /* Actions */
            echo '<div class="torna-filter-actions">';
                echo '<button type="submit" class="torna-btn-primary">
                        Apply Filters
                      </button>';

                if ( $month || $mode ) {
                    echo '<a href="' . esc_url( admin_url('admin.php?page=torna-payments') ) . '" 
                              class="torna-btn-utility">
                            Reset
                          </a>';
                }
            echo '</div>';

        echo '</div>';

    echo '</form>';
}

