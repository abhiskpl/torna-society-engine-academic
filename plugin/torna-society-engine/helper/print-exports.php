<?php 
//helper functions

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/* -------------------------------------------------------
 * My Flat
 * ------------------------------------------------------- */
add_action( 'admin_init', 'torna_handle_my_flat_bills_csv_export' );

function torna_handle_my_flat_bills_csv_export() {

    if (
        ! isset($_GET['page'], $_GET['tab'], $_GET['export']) ||
        $_GET['page'] !== 'torna-my-flat' ||
        $_GET['tab']  !== 'bills' ||
        $_GET['export'] !== 'csv'
    ) {
        return;
    }

    // Resolve flat safely (My Flat rule)
    $flat_ids = torna_get_user_flat_ids();


    if ( $flat_ids === [] ) {
        wp_die( 'No flat assigned.' );
    }
    
    if ( is_array( $flat_ids ) ) {
        $flat_id = intval( $flat_ids[0] );
    } else {
        // unrestricted user (admin/committee)
        $flat_id = intval( $_GET['flat_id'] ?? 0 );
        if ( ! $flat_id ) {
            wp_die( 'Flat context missing.' );
        }
    }

    global $wpdb;

    $month = $_GET['month'] ?? '';

    $where  = 'b.flat_id = %d AND b.is_active = 1 AND b.bill_status != "generated"';
    $params = [ $flat_id ];

    if ( $month ) {
        $where   .= " AND b.bill_month = %s";
        $params[] = $month;
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                b.bill_number,
                b.bill_month,
                b.total_amount,
                COALESCE(SUM(a.allocated_amount),0) AS paid_amount,
                (b.total_amount - COALESCE(SUM(a.allocated_amount),0)) AS outstanding,
                b.bill_status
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

    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename="my-flat-bills.csv"' );

    $out = fopen( 'php://output', 'w' );

    fputcsv( $out, [
        'Bill Number',
        'Bill Month',
        'Total Amount',
        'Paid Amount',
        'Outstanding',
        'Status'
    ] );

    foreach ( $rows as $r ) {
        fputcsv( $out, [
            $r->bill_number,
            $r->bill_month,
            $r->total_amount,
            $r->paid_amount,
            $r->outstanding,
            ucfirst( str_replace('_',' ', $r->bill_status ) )
        ] );
    }

    fclose( $out );
    exit;
}

add_action( 'admin_init', 'torna_handle_my_flat_payments_csv_export' );

function torna_handle_my_flat_payments_csv_export() {

    if (
        ! isset($_GET['page'], $_GET['tab'], $_GET['export']) ||
        $_GET['page'] !== 'torna-my-flat' ||
        $_GET['tab']  !== 'payments' ||
        $_GET['export'] !== 'csv'
    ) {
        return;
    }

    // Resolve flat securely (My Flat rule)
    $flat_ids = torna_get_user_flat_ids();

    if ( $flat_ids === [] ) {
        wp_die( 'No flat assigned.' );
    }

    if ( is_array( $flat_ids ) ) {
        $flat_id = intval( $flat_ids[0] );
    } else {
        // unrestricted user (committee/admin)
        $flat_id = intval( $_GET['flat_id'] ?? 0 );
        if ( ! $flat_id ) {
            wp_die( 'Flat context missing.' );
        }
    }

    global $wpdb;

    $month = $_GET['month'] ?? '';

    $where  = "p.flat_id = %d AND p.is_active = 1";
    $params = [ $flat_id ];

    if ( $month ) {
        $where .= " AND DATE_FORMAT(p.payment_date, '%Y-%m') = %s";
        $params[] = $month;
    }

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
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

    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename=my-flat-payments.csv' );

    $out = fopen( 'php://output', 'w' );

    fputcsv( $out, [
        'Payment Date',
        'Amount',
        'Type',
        'Mode',
        'Status',
        'Reference'
    ] );

    foreach ( $rows as $r ) {

        $type = $r->amount < 0 ? 'Refund' : 'Payment';

        fputcsv( $out, [
            $r->payment_date,
            abs( $r->amount ),
            $type,
            ucfirst( str_replace('_',' ', $r->payment_mode ) ),
            ucfirst( $r->payment_status ),
            $r->reference_no ?: ''
        ] );
    }

    fclose( $out );
    exit;
}

add_action( 'admin_init', 'torna_handle_my_flat_ledger_csv_export' );

function torna_handle_my_flat_ledger_csv_export() {

    if (
        ! isset($_GET['page'], $_GET['tab'], $_GET['export']) ||
        $_GET['page'] !== 'torna-my-flat' ||
        $_GET['tab']  !== 'ledger' ||
        $_GET['export'] !== 'csv'
    ) {
        return;
    }

    // Resolve flat securely (My Flat rule)
    $flat_ids = torna_get_user_flat_ids();

    if ( $flat_ids === [] ) {
        wp_die( 'No flat assigned.' );
    }

    if ( is_array( $flat_ids ) ) {
        $flat_id = intval( $flat_ids[0] );
    } else {
        // unrestricted user (committee/admin)
        $flat_id = intval( $_GET['flat_id'] ?? 0 );
        if ( ! $flat_id ) {
            wp_die( 'Flat context missing.' );
        }
    }

    $from = $_GET['from'] ?? '';
    $to   = $_GET['to'] ?? '';

    $rows = torna_get_flat_ledger( $flat_id );

    if ( $from || $to ) {
        $rows = array_filter( $rows, function( $r ) use ( $from, $to ) {
            if ( $from && $r->txn_date < $from ) return false;
            if ( $to   && $r->txn_date > $to )   return false;
            return true;
        });
    }

    header( 'Content-Type: text/csv' );
    header( 'Content-Disposition: attachment; filename=my-flat-ledger.csv' );

    $out = fopen( 'php://output', 'w' );

    fputcsv( $out, [
        'Date',
        'Type',
        'Reference',
        'Debit',
        'Credit',
        'Running Balance'
    ] );

    $running_balance = 0;

    foreach ( $rows as $r ) {

        $running_balance += floatval( $r->debit );
        $running_balance -= floatval( $r->credit );

        fputcsv( $out, [
            $r->txn_date,
            ucfirst( strtolower($r->txn_type) ),
            $r->ref_id,
            $r->debit > 0 ? $r->debit : '',
            $r->credit > 0 ? $r->credit : '',
            $running_balance
        ] );
    }

    fclose( $out );
    exit;
}


/* -------------------------------------------------------
 * Bill
 * ------------------------------------------------------- */
function torna_print_bill_page() {

    if ( ! is_admin() ) {
        return;
    }

    // Strict page guard
    if ( ($_GET['page'] ?? '') !== 'torna-print-bill' ) {
        return;
    }

    if ( empty( $_GET['bill_id'] ) ) {
        wp_die( 'Invalid bill.' );
    }

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $bill_id = intval( $_GET['bill_id'] );

    $bills      = $wpdb->prefix . 'torna_maintenance_bills';
    $components = $wpdb->prefix . 'torna_maintenance_bill_components';
    $flats      = $wpdb->prefix . 'torna_flats';

    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT b.*, f.flat_number
            FROM $bills b
            JOIN $flats f ON f.flat_id = b.flat_id
            WHERE b.bill_id = %d
              AND b.is_active = 1
            ",
            $bill_id
        )
    );

    if ( ! $bill ) {
        wp_die( 'Bill not found.' );
    }

    $items = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT component_name, component_amount
            FROM $components
            WHERE bill_id = %d
              AND is_active = 1
            ORDER BY component_name
            ",
            $bill_id
        )
    );

    // Clean admin title
    add_filter( 'admin_title', function() use ( $bill ) {
        return 'Maintenance Bill – ' . $bill->bill_number . ' – Flat ' . $bill->flat_number;
    });

    ?>
    <div id="torna-print-area" style="max-width:700px;margin:20px auto;font-family:Arial;">
        <h1 style="text-align:center;margin-bottom:5px;">
            Torna Housing Society (Proposed)
        </h1>

        <h2 style="text-align:center;margin-bottom:10px;">
            Maintenance Bill
        </h2>

        <p style="text-align:center;margin-top:0;">
            <strong>Bill No:</strong> <?php echo esc_html( $bill->bill_number ); ?>
        </p>

        <hr style="margin:15px 0;">

        <p><strong>Flat:</strong> <?php echo esc_html( $bill->flat_number ); ?></p>
        <p><strong>Bill Month:</strong> <?php echo esc_html( $bill->bill_month ); ?></p>
        <p><strong>Due Date:</strong> <?php echo esc_html( $bill->due_date ); ?></p>

        <table width="100%" border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th align="left">Particulars</th>
                    <th align="right">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $items as $i ) : ?>
                    <tr>
                        <td><?php echo esc_html( $i->component_name ); ?></td>
                        <td align="right"><?php echo number_format( $i->component_amount, 2 ); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th align="right">Total</th>
                    <th align="right"><?php echo number_format( $bill->total_amount, 2 ); ?></th>
                </tr>
            </tbody>
        </table>

        <p style="margin-top:20px;font-size:12px;">
            This is a system-generated bill. No signature required.
        </p>

        <script>
            document.title = "Maintenance Bill – <?php echo esc_js( $bill->bill_number ); ?>";
            window.print();
        </script>
    </div>
    <?php

    exit;
}


add_action( 'admin_init', 'torna_handle_bills_csv_export' );

function torna_handle_bills_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'])
        || $_GET['page'] !== 'torna-bills'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    // Security will be added later (Step 15)
    torna_export_bills_csv();
    exit;
}

function torna_export_bills_csv() {
    global $wpdb;

    $bills = $wpdb->prefix . 'torna_maintenance_bills';
    $flats = $wpdb->prefix . 'torna_flats';

    // Same ordering logic as table
    $orderby = $_GET['orderby'] ?? 'bill_month';
    $order   = $_GET['order'] ?? 'DESC';

    $allowed = [ 'flat_number', 'bill_month', 'total_amount', 'bill_status' ];
    if ( ! in_array( $orderby, $allowed, true ) ) {
        $orderby = 'bill_month';
    }

    $order = strtoupper( $order ) === 'ASC' ? 'ASC' : 'DESC';

    // 🔑 Core query (same data as UI)
    $rows = $wpdb->get_results(
        "
        SELECT
            f.flat_number,
            b.bill_month,
            b.total_amount,
            b.bill_status,
            b.due_date,
            b.generated_on
        FROM $bills b
        JOIN $flats f ON f.flat_id = b.flat_id
        WHERE b.is_active = 1
        ORDER BY $orderby $order
        ",
        ARRAY_A
    );

    // Headers
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-maintenance-bills.csv' );

    $output = fopen( 'php://output', 'w' );

    // Column headers
    fputcsv( $output, [
        'Flat Number',
        'Bill Month',
        'Total Amount',
        'Status',
        'Due Date',
        'Generated On'
    ] );

    // Data rows
    foreach ( $rows as $row ) {
        fputcsv( $output, [
            $row['flat_number'],
            $row['bill_month'],
            $row['total_amount'],
            ucfirst( str_replace('_', ' ', $row['bill_status']) ),
            $row['due_date'],
            $row['generated_on'],
        ] );
    }

    fclose( $output );
}



/* -------------------------------------------------------
 * Payments
 * ------------------------------------------------------- */
add_action( 'admin_init', 'torna_handle_payments_csv_export' );

function torna_handle_payments_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'])
        || $_GET['page'] !== 'torna-payments'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    torna_export_payments_csv();
    exit;
}

function torna_export_payments_csv() {
    global $wpdb;

    $payments = $wpdb->prefix . 'torna_payments';
    $flats    = $wpdb->prefix . 'torna_flats';

    // Sorting (same logic as table)
    $orderby = $_GET['orderby'] ?? 'payment_date';
    $order   = $_GET['order'] ?? 'DESC';

    $allowed = [ 'payment_date', 'amount', 'payment_status' ];
    if ( ! in_array( $orderby, $allowed, true ) ) {
        $orderby = 'payment_date';
    }

    $order = strtoupper( $order ) === 'ASC' ? 'ASC' : 'DESC';

    // Core query
    $rows = $wpdb->get_results(
        "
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
        WHERE p.is_active = 1
        ORDER BY $orderby $order
        ",
        ARRAY_A
    );

    // Headers
    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-payments.csv' );

    $output = fopen( 'php://output', 'w' );

    // CSV header row
    fputcsv( $output, [
        'Payment ID',
        'Flat Number',
        'Payment Date',
        'Amount',
        'Mode',
        'Status',
        'Reference'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            $row['payment_id'],
            $row['flat_number'],
            $row['payment_date'],
            $row['amount'],
            ucfirst( $row['payment_mode'] ),
            ucfirst( $row['payment_status'] ),
            $row['reference_no'],
        ] );
    }

    fclose( $output );
}


/* -------------------------------------------------------
 * Payment Receipt Print
 * ------------------------------------------------------- */
function torna_print_receipt_page() {

    if ( empty( $_GET['payment_id'] ) ) {
        return;
    }

    global $wpdb;

    $payment_id = intval( $_GET['payment_id'] );

    $payments = $wpdb->prefix . 'torna_payments';
    $flats    = $wpdb->prefix . 'torna_flats';

    $payment = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT p.*, f.flat_number
            FROM $payments p
            JOIN $flats f ON f.flat_id = p.flat_id
            WHERE p.payment_id = %d
              AND p.is_active = 1
            ",
            $payment_id
        )
    );

    if ( ! $payment ) {
        echo 'Invalid payment';
        return;
    }

    add_filter( 'admin_title', function( $title ) use ( $payment ) {
        return 'Payment Receipt – Flat ' . $payment->flat_number . ' – ' . $payment->payment_id;
    }, 10, 1 );

    $back_url = admin_url( 'admin.php?page=torna-payments' );
    ?>

    <div class="wrap">
    <div class="torna-app-shell">

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
            <h1 style="margin:0;">Payment Receipt</h1>
            <a href="<?php echo esc_url( $back_url ); ?>" class="button">← Back to Payments</a>
        </div>

        <div id="torna-print-area" style="
            max-width:600px;
            margin:0 auto;
            background:#ffffff;
            padding:24px;
            border-radius:16px;
            box-shadow:0 6px 20px rgba(0,0,0,0.08);
        ">

            <h1 style="text-align:center;margin-top:0;">
                Torna Co-operative Housing Society (Proposed)
            </h1>
            <h2 style="text-align:center;margin-top:5;">
                Payment Receipt
            </h2>

            <?php if ( $payment->payment_status === 'reversed' ): ?>
                <div style="
                    background:#fee2e2;
                    color:#991b1b;
                    padding:8px 12px;
                    border-radius:8px;
                    text-align:center;
                    font-weight:600;
                    margin-bottom:15px;
                ">
                    This receipt has been REVERSED
                </div>
            <?php endif; ?>

            <p><strong>Receipt No:</strong> <?php echo esc_html( $payment->payment_id ); ?></p>
            <p><strong>Date:</strong> <?php echo esc_html( date('d M Y', strtotime($payment->payment_date)) ); ?></p>
            <p><strong>Flat:</strong> <?php echo esc_html( $payment->flat_number ); ?></p>

            <hr style="margin:16px 0;">

            <p><strong>Amount Paid:</strong> ₹<?php echo number_format( $payment->amount, 2 ); ?></p>
            <p><strong>Payment Mode:</strong>
                <?php echo esc_html( ucfirst( str_replace('_',' ', $payment->payment_mode ) ) ); ?>
            </p>

            <?php if ( $payment->reference_no ): ?>
                <p><strong>Reference:</strong> <?php echo esc_html( $payment->reference_no ); ?></p>
            <?php endif; ?>

            <p style="margin-top:20px;font-size:12px;color:#64748b;">
                This is a system-generated receipt. No signature required.
            </p>

        </div>

        <div style="text-align:center;margin-top:20px;">
            <button onclick="window.print();" class="button button-primary">
                Print Receipt
            </button>
        </div>

        <style>
        @media print {

            #adminmenumain,
            #wpadminbar,
            #wpfooter,
            .wrap > h1,
            .wrap > div > div:first-child,
            .button {
                display: none !important;
            }

            body * {
                visibility: hidden;
            }

            #torna-print-area,
            #torna-print-area * {
                visibility: visible;
            }

            #torna-print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
        </style>
        <script>
        document.title = "Receipt-Flat-<?php echo esc_js( $payment->flat_number ); ?>-#<?php echo esc_js( $payment->payment_id ); ?>";
        </script>

    </div>
    </div>

    <?php
    exit;
}


/* -------------------------------------------------------
 * Ledger
 * ------------------------------------------------------- */
add_action( 'admin_init', 'torna_handle_ledger_csv_export' );

function torna_handle_ledger_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'], $_GET['flat_id'])
        || $_GET['page'] !== 'torna-flat-ledger'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    $flat_id = intval( $_GET['flat_id'] );

    if ( $flat_id <= 0 ) {
        return;
    }

    torna_export_flat_ledger_csv( $flat_id );
    exit;
}

function torna_export_flat_ledger_csv( $flat_id ) {
    global $wpdb;

    $bills    = $wpdb->prefix . 'torna_maintenance_bills';
    $payments = $wpdb->prefix . 'torna_payments';
    $flats    = $wpdb->prefix . 'torna_flats';

    // Resolve flat number (for filename)
    $flat_number = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT flat_number FROM $flats WHERE flat_id = %d",
            $flat_id
        )
    );

    if ( ! $flat_number ) {
        return;
    }

    $from = $_GET['from'] ?? '';
    $to   = $_GET['to']   ?? '';

    $date_filter = '';

    if ( $from ) {
        $date_filter .= " AND txn_date >= '" . esc_sql( $from ) . "'";
    }

    if ( $to ) {
        $date_filter .= " AND txn_date <= '" . esc_sql( $to ) . "'";
    }

    $sql = "
        SELECT *
        FROM (
            SELECT
                STR_TO_DATE(CONCAT(bill_month, '-01'), '%Y-%m-%d') AS txn_date,
                'BILL' AS txn_type,
                bill_id AS ref_id,
                total_amount AS debit,
                0 AS credit
            FROM $bills
            WHERE flat_id = %d
              AND is_active = 1

            UNION ALL

            SELECT
                payment_date AS txn_date,
                'PAYMENT' AS txn_type,
                payment_id AS ref_id,
                0 AS debit,
                amount AS credit
            FROM $payments
            WHERE flat_id = %d
              AND is_active = 1
        ) ledger
        WHERE 1=1
        $date_filter
        ORDER BY txn_date, txn_type
    ";

    $rows = $wpdb->get_results(
        $wpdb->prepare( $sql, $flat_id, $flat_id ),
        ARRAY_A
    );

    // Headers
    header( 'Content-Type: text/csv; charset=utf-8' );
    header(
        'Content-Disposition: attachment; filename=torna-ledger-flat-' .
        sanitize_file_name( $flat_number ) .
        '.csv'
    );

    $output = fopen( 'php://output', 'w' );

    fputcsv( $output, [
        'Date',
        'Type',
        'Reference',
        'Debit',
        'Credit'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            $row['txn_date'],
            $row['txn_type'],
            $row['ref_id'],
            $row['debit'],
            $row['credit'],
        ] );
    }

    fclose( $output );
}

/* -------------------------------------------------------
 * EXPENSES
 * ------------------------------------------------------- */
add_action( 'admin_init', 'torna_handle_expenses_csv_export' );

function torna_handle_expenses_csv_export() {

    if (
        ! is_admin()
        || ! isset( $_GET['page'], $_GET['export'] )
        || $_GET['page'] !== 'torna-expenses'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    // Clean any accidental output
    if ( ob_get_length() ) {
        ob_clean();
    }

    torna_export_expenses_csv();
    exit;
}


function torna_export_expenses_csv() {
    global $wpdb;

    $rows = $wpdb->get_results(
        "
        SELECT
            e.expense_date,
            c.category_name,
            e.amount,
            e.payment_mode,
            e.reference_no
        FROM {$wpdb->prefix}torna_expense_ledger e
        JOIN {$wpdb->prefix}torna_expense_categories c
            ON c.category_id = e.category_id
        WHERE e.is_active = 1
        ORDER BY e.expense_date DESC
        ",
        ARRAY_A
    );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-expenses.csv' );

    $output = fopen( 'php://output', 'w' );

    fputcsv( $output, [
        'Date',
        'Category',
        'Amount',
        'Payment Mode',
        'Reference'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            $row['expense_date'],
            $row['category_name'],
            $row['amount'],
            strtoupper( str_replace( '_', ' ', $row['payment_mode'] ) ),
            $row['reference_no'],
        ] );
    }

    fclose( $output );
}

function torna_print_expense_statement_page() {

    if ( empty( $_GET['month'] ) ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $month = sanitize_text_field( $_GET['month'] );

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                e.expense_date,
                c.category_name,
                e.amount,
                e.payment_mode,
                e.reference_no
            FROM {$wpdb->prefix}torna_expense_ledger e
            JOIN {$wpdb->prefix}torna_expense_categories c
                ON c.category_id = e.category_id
            WHERE e.is_active = 1
              AND DATE_FORMAT(e.expense_date,'%%Y-%%m') = %s
            ORDER BY e.expense_date
            ",
            $month
        )
    );

    add_filter( 'admin_title', function () use ( $month ) {
        return 'Expense Statement – ' . $month;
    }, 10, 1 );
    ?>
    <div id="torna-print-area" style="max-width:800px;margin:20px auto;font-family:Arial;">
        <h1 style="text-align:center;margin-top:0;">
                Torna Co-operative Housing Society (Proposed)
        </h1>
        <h2 style="text-align:center;">Expense Statement</h2>
        <p><strong>Month:</strong> <?php echo esc_html( $month ); ?></p>

        <table width="100%" border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Category</th>
                    <th align="right">Amount (₹)</th>
                    <th>Mode</th>
                    <th>Reference</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $total = 0;
                foreach ( $rows as $r ):
                    $total += $r->amount;
                ?>
                <tr>
                    <td><?php echo esc_html( $r->expense_date ); ?></td>
                    <td><?php echo esc_html( $r->category_name ); ?></td>
                    <td align="right"><?php echo number_format( $r->amount, 2 ); ?></td>
                    <td><?php echo esc_html( strtoupper( str_replace('_',' ', $r->payment_mode ) ) ); ?></td>
                    <td><?php echo esc_html( $r->reference_no ?: '-' ); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="2" align="right">Total</th>
                    <th align="right"><?php echo number_format( $total, 2 ); ?></th>
                    <th colspan="2"></th>
                </tr>
            </tbody>
        </table>

        <script>
            window.print();
        </script>
    </div>
    <?php
    exit;
}

/* -------------------------------------------------------
 * Ownership
 * ------------------------------------------------------- */

add_action( 'admin_init', 'torna_handle_flat_ownership_history_csv_export' );

function torna_handle_flat_ownership_history_csv_export() {

    if (
        ! is_admin()
        || ! isset( $_GET['page'], $_GET['export'], $_GET['flat_id'] )
        || $_GET['page'] !== 'torna-flat-history'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'You are not allowed to export this data.' );
    }

    torna_export_flat_ownership_history_csv( intval( $_GET['flat_id'] ) );
    exit;
}

function torna_export_flat_ownership_history_csv( $flat_id ) {
    global $wpdb;

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                f.flat_number,
                o.owner_name,
                ow.possession_date,
                ow.end_date,
                ow.is_active
            FROM {$wpdb->prefix}torna_flat_ownerships ow
            JOIN {$wpdb->prefix}torna_owners o ON o.owner_id = ow.owner_id
            JOIN {$wpdb->prefix}torna_flats f ON f.flat_id = ow.flat_id
            WHERE ow.flat_id = %d
            ORDER BY ow.possession_date DESC
            ",
            $flat_id
        ),
        ARRAY_A
    );

    // Headers
    header( 'Content-Type: text/csv; charset=utf-8' );
    header(
        'Content-Disposition: attachment; filename=flat-' .
        sanitize_file_name( $rows[0]['flat_number'] ?? 'ownership' ) .
        '-history.csv'
    );

    $output = fopen( 'php://output', 'w' );

    // CSV column headers
    fputcsv( $output, [
        'Flat Number',
        'Owner Name',
        'Possession Date',
        'End Date',
        'Status'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            $row['flat_number'],
            $row['owner_name'],
            $row['possession_date'],
            $row['end_date'] ?: '',
            $row['is_active'] ? 'Active' : 'Inactive',
        ] );
    }

    fclose( $output );
}

/* -------------------------------------------------------
 * Reports
 * ------------------------------------------------------- */

/** Validate a report month as a real calendar month in strict YYYY-MM form. */
function torna_reports_export_month() {
    $raw = isset( $_GET['month'] ) ? wp_unslash( $_GET['month'] ) : date( 'Y-m' );
    if ( ! is_string( $raw ) || ! preg_match( '/^\d{4}-\d{2}$/', $raw ) ) {
        wp_die( 'Invalid report month.' );
    }
    $date = DateTime::createFromFormat( '!Y-m', $raw );
    $errors = DateTime::getLastErrors();
    if ( ! $date || ( is_array( $errors ) && ( $errors['warning_count'] || $errors['error_count'] ) ) || $date->format( 'Y-m' ) !== $raw ) {
        wp_die( 'Invalid report month.' );
    }
    return $raw;
}

/** Protect text cells from spreadsheet formula interpretation without changing numeric values. */
function torna_reports_csv_text( $value ) {
    $value = (string) $value;
    $trimmed = ltrim( $value, " \t\r\n\0\x0B" );
    if ( $trimmed !== '' && in_array( $trimmed[0], [ '=', '+', '-', '@' ], true ) ) {
        return "'" . $value;
    }
    return $value;
}

function torna_reports_csv_utf8_bom( $output ) {
    fwrite( $output, "\xEF\xBB\xBF" );
}

add_action( 'admin_init', 'torna_handle_demand_collection_csv_export' );

function torna_handle_demand_collection_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'])
        || $_GET['page'] !== 'torna-report-demand'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to export this report.' );
    }

    torna_export_demand_collection_csv();
    exit;
}

function torna_export_demand_collection_csv() {
    global $wpdb;
    $month = torna_reports_export_month();

    $rows = $wpdb->get_results( $wpdb->prepare( "
        SELECT b.bill_month, SUM(b.total_amount) AS demand,
               COALESCE(SUM(x.allocated_amount),0) AS collection,
               SUM(GREATEST(b.total_amount-COALESCE(x.allocated_amount,0),0)) AS balance
        FROM {$wpdb->prefix}torna_maintenance_bills b
        LEFT JOIN (SELECT bill_id,SUM(allocated_amount) allocated_amount FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) x ON x.bill_id=b.bill_id
        WHERE b.is_active=1 AND b.bill_month=%s
          AND b.bill_status IN ('published','partially_paid','paid','overdue')
        GROUP BY b.bill_month", $month ), ARRAY_A );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-demand-vs-collection.csv' );

    $output = fopen( 'php://output', 'w' );
    torna_reports_csv_utf8_bom( $output );

    fputcsv( $output, [
        'Bill Month',
        'Total Demand',
        'Total Collection',
        'Balance'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            torna_reports_csv_text( $row['bill_month'] ),
            $row['demand'],
            $row['collection'],
            $row['balance'],
        ] );
    }

    fclose( $output );
}

add_action( 'admin_init', 'torna_handle_outstanding_dues_csv_export' );

function torna_handle_outstanding_dues_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'])
        || $_GET['page'] !== 'torna-report-outstanding'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to export this report.' );
    }

    torna_export_outstanding_dues_csv();
    exit;
}

function torna_export_outstanding_dues_csv() {
    global $wpdb;

    $bills = $wpdb->prefix . 'torna_maintenance_bills';
    $flats = $wpdb->prefix . 'torna_flats';

    $rows = $wpdb->get_results(
        "
        SELECT
            f.flat_number,
            SUM(b.total_amount) AS total_billed,
            COALESCE(SUM(x.allocated_amount),0) AS total_paid,
            SUM(GREATEST(b.total_amount-COALESCE(x.allocated_amount,0),0)) AS outstanding
        FROM $bills b
        JOIN $flats f ON f.flat_id = b.flat_id
        LEFT JOIN (SELECT bill_id,SUM(allocated_amount) allocated_amount FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) x ON x.bill_id=b.bill_id
        WHERE b.is_active = 1
          AND b.bill_status IN ('published','partially_paid','paid','overdue')
        GROUP BY f.flat_id
        HAVING (total_billed - total_paid) > 0
        ORDER BY f.flat_number+0
        ",
        ARRAY_A
    );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-outstanding-dues.csv' );

    $output = fopen( 'php://output', 'w' );
    torna_reports_csv_utf8_bom( $output );

    fputcsv( $output, [
        'Flat Number',
        'Total Billed',
        'Total Paid',
        'Outstanding Amount'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            torna_reports_csv_text( $row['flat_number'] ),
            $row['total_billed'],
            $row['total_paid'],
            $row['outstanding'],
        ] );
    }

    fclose( $output );
}

add_action( 'admin_init', 'torna_handle_efficiency_csv_export' );

function torna_handle_efficiency_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'])
        || $_GET['page'] !== 'torna-report-efficiency'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to export this report.' );
    }

    torna_export_efficiency_csv();
    exit;
}

function torna_export_efficiency_csv() {
    global $wpdb;

    $bills = $wpdb->prefix . 'torna_maintenance_bills';
    $month = torna_reports_export_month();

    // Same logic as efficiency report
    $rows = $wpdb->get_results( $wpdb->prepare( "
        SELECT b.bill_month, SUM(b.total_amount) AS demand,
               COALESCE(SUM(x.allocated_amount),0) AS collection,
               COUNT(DISTINCT b.flat_id) AS flats_billed,
               COUNT(DISTINCT CASE WHEN COALESCE(x.allocated_amount,0)>0 THEN b.flat_id END) AS flats_paid
        FROM $bills b
        LEFT JOIN (SELECT bill_id,SUM(allocated_amount) allocated_amount FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) x ON x.bill_id=b.bill_id
        WHERE b.is_active=1 AND b.bill_month=%s
          AND b.bill_status IN ('published','partially_paid','paid','overdue')
        GROUP BY b.bill_month", $month ), ARRAY_A );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-collection-efficiency.csv' );

    $output = fopen( 'php://output', 'w' );
    torna_reports_csv_utf8_bom( $output );

    fputcsv( $output, [
        'Bill Month',
        'Total Demand',
        'Total Collection',
        'Collection %'
    ] );

    foreach ( $rows as $row ) {
        $efficiency = 0;
        if ( $row['demand'] > 0 ) {
            $efficiency = round(
                ( $row['collection'] / $row['demand'] ) * 100,
                2
            );
        }

        fputcsv( $output, [
            $row['bill_month'],
            $row['demand'],
            $row['collection'],
            $efficiency,
        ] );
    }

    fclose( $output );
}

add_action( 'admin_init', 'torna_handle_component_demand_csv_export' );

function torna_handle_component_demand_csv_export() {

    if (
        ! is_admin()
        || ! isset($_GET['page'], $_GET['export'])
        || $_GET['page'] !== 'torna-report-components'
        || $_GET['export'] !== 'csv'
    ) {
        return;
    }

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        wp_die( 'You are not allowed to export this report.' );
    }

    torna_export_component_demand_csv();
    exit;
}

function torna_export_component_demand_csv() {
    global $wpdb;
    $month = torna_reports_export_month();

    $components = $wpdb->prefix . 'torna_maintenance_bill_components';
    $masters    = $wpdb->prefix . 'torna_maintenance_components';

    $rows = $wpdb->get_results( $wpdb->prepare(
        "
        SELECT
            m.component_code,
            m.component_name,
            m.reporting_group,
            SUM(c.component_amount) AS total_demand
        FROM $components c
        JOIN {$wpdb->prefix}torna_maintenance_bills b
            ON b.bill_id = c.bill_id
        JOIN $masters m
            ON m.component_id = c.component_master_id
        WHERE c.is_active = 1
          AND m.is_active = 1
          AND b.is_active = 1
          AND b.bill_month = %s
          AND b.bill_status IN ('published','partially_paid','paid','overdue')
        GROUP BY m.component_id
        ORDER BY m.reporting_group, m.component_name
        ",
        $month ), ARRAY_A );

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=torna-component-wise-demand.csv' );

    $output = fopen( 'php://output', 'w' );
    torna_reports_csv_utf8_bom( $output );

    fputcsv( $output, [
        'Component Code',
        'Component Name',
        'Reporting Group',
        'Total Demand'
    ] );

    foreach ( $rows as $row ) {
        fputcsv( $output, [
            torna_reports_csv_text( $row['component_code'] ),
            torna_reports_csv_text( $row['component_name'] ),
            torna_reports_csv_text( $row['reporting_group'] ),
            $row['total_demand'],
        ] );
    }

    fclose( $output );
}

add_action( 'admin_init', 'torna_handle_expense_vs_maintenance_csv_export' );

function torna_handle_expense_vs_maintenance_csv_export() {
        if (
            ! is_admin()
            || ! isset( $_GET['page'], $_GET['export'] )
            || $_GET['page'] !== 'torna-report-expense-vs-maintenance'
            || $_GET['export'] !== 'csv'
            ) {return;}

                    if ( ! torna_user_can( 'torna_view_reports' ) ) {
                        wp_die( 'You are not allowed to export this report.' );
                    }
                
                    torna_export_expense_vs_maintenance_csv();
                    exit;
    }

function torna_export_expense_vs_maintenance_csv() {
    global $wpdb;

    $month = torna_reports_export_month();

    // Maintenance data
    $maintenance = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT SUM(b.total_amount) AS demand,
                COALESCE(SUM(x.allocated_amount),0) AS collected
            FROM {$wpdb->prefix}torna_maintenance_bills b
            LEFT JOIN (SELECT bill_id,SUM(allocated_amount) allocated_amount FROM {$wpdb->prefix}torna_payment_allocations WHERE is_active=1 GROUP BY bill_id) x ON x.bill_id=b.bill_id
            WHERE b.is_active = 1
              AND b.bill_status IN ('published','partially_paid','paid','overdue')
              AND b.bill_month = %s
            ",
            $month
        )
    );

    // Expense data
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

    // CSV headers
    header( 'Content-Type: text/csv; charset=utf-8' );
    header(
        'Content-Disposition: attachment; filename=expense-vs-maintenance-' .
        sanitize_file_name( $month ) .
        '.csv'
    );

    $output = fopen( 'php://output', 'w' );
    torna_reports_csv_utf8_bom( $output );

    fputcsv( $output, [ 'Metric', 'Amount' ] );

    fputcsv( $output, [ 'Maintenance Demand', $demand ] );
    fputcsv( $output, [ 'Maintenance Collected', $collected ] );
    fputcsv( $output, [ 'Total Expenses', $expenses ] );
    fputcsv( $output, [ 'Surplus / Deficit', $balance ] );

    fclose( $output );
}


/* Upload data */

function torna_parse_csv_file($file) {

    $rows = [];

    if ( ! file_exists($file) ) {
        return [];
    }

    $handle = fopen($file, 'r');
    if ( ! $handle ) {
        return [];
    }

    $header = fgetcsv($handle);

    if ( ! $header ) {
        fclose($handle);
        return [];
    }

    $header = array_map('trim', $header);

    while ( ($data = fgetcsv($handle)) !== false ) {

        if ( count($data) !== count($header) ) {
            continue;
        }

        $row = array_combine($header, $data);
        $rows[] = array_map('trim', $row);
    }

    fclose($handle);

    return $rows;
}



