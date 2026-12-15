<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_get_flat_options() {
    global $wpdb;

    $flats = $wpdb->prefix . 'torna_flats';

    return $wpdb->get_results(
        "SELECT flat_id, flat_number
         FROM $flats
         WHERE is_active = 1
         ORDER BY CAST(flat_number AS UNSIGNED)"
    );
}

// Fetch flat ledger entries (bills + payments) for a given flat
function torna_get_flat_ledger( $flat_id ) {

    // SECURITY CHECK
    if ( current_user_can( 'torna_view_own_data' ) && ! current_user_can( 'torna_view_all_data' ) ) {
        $allowed_flats = torna_get_user_flat_ids();

        if ( ! is_array( $allowed_flats ) || ! in_array( (int) $flat_id, $allowed_flats, true ) ) {
            return [];
        }
    }

    global $wpdb;

    $flat_id  = intval( $flat_id );
    $bills    = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs   = $wpdb->prefix . 'torna_payment_allocations';
    $payments = $wpdb->prefix . 'torna_payments';

    /* -------------------------
     * Date Filters
     * ------------------------- */
    $where = [];

    if ( ! empty( $_GET['from'] ) ) {
        $from = esc_sql( $_GET['from'] );
        $where[] = "ledger.txn_date >= '{$from}'";
    }

    if ( ! empty( $_GET['to'] ) ) {
        $to = esc_sql( $_GET['to'] );
        $where[] = "ledger.txn_date <= '{$to}'";
    }

    $date_clause = $where ? ' AND ' . implode( ' AND ', $where ) : '';

    /* -------------------------
     * Ledger Query
     * ------------------------- */
    $sql = "
        SELECT *
        FROM (

            /* -------------------------
             * DEBITS → ALL ACTIVE BILLS
             * ------------------------- */
            SELECT
                STR_TO_DATE(CONCAT(b.bill_month, '-01'), '%%Y-%%m-%%d') AS txn_date,
                'BILL' AS txn_type,
                b.bill_id AS ref_id,
                b.total_amount AS debit,
                0 AS credit
            FROM $bills b
            WHERE b.flat_id = %d
              AND b.is_active = 1
              AND b.bill_status != 'generated'

            UNION ALL

            /* -------------------------
             * CREDITS → ALLOCATED PAYMENTS
             * ------------------------- */
            SELECT
                p.payment_date AS txn_date,
                'PAYMENT' AS txn_type,
                a.payment_id AS ref_id,
                0 AS debit,
                a.allocated_amount AS credit
            FROM $allocs a
            JOIN $payments p
              ON p.payment_id = a.payment_id
            WHERE p.flat_id = %d
              AND a.is_active = 1
              AND p.payment_status != 'reversed'
            
            UNION ALL
            
            /* -------------------------
             * CREDITS → UNALLOCATED PAYMENTS (ADVANCE)
             * ------------------------- */
            SELECT
                p.payment_date AS txn_date,
                'ADVANCE' AS txn_type,
                p.payment_id AS ref_id,
                0 AS debit,
                (p.amount - COALESCE(SUM(a.allocated_amount),0)) AS credit
            FROM $payments p
            LEFT JOIN $allocs a
                ON a.payment_id = p.payment_id
                AND a.is_active = 1
            WHERE p.flat_id = %d
              AND p.is_active = 1
              AND p.payment_status = 'received'
            GROUP BY p.payment_id
            HAVING credit > 0
            
            UNION ALL
            
            /* -------------------------
             * DEBITS → REVERSED PAYMENTS
             * ------------------------- */
            SELECT
                p.payment_date AS txn_date,
                'REVERSAL' AS txn_type,
                p.payment_id AS ref_id,
                p.amount AS debit,
                0 AS credit
            FROM $payments p
            WHERE p.flat_id = %d
              AND p.payment_status = 'reversed'
              AND p.is_active = 1

        ) ledger
        WHERE 1=1
        $date_clause
        ORDER BY ledger.txn_date ASC, ledger.txn_type ASC
    ";

    return $wpdb->get_results(
        $wpdb->prepare($sql, $flat_id, $flat_id, $flat_id, $flat_id)
    );
}

// Get monthly demand vs collection report
function torna_get_monthly_demand_collection( $billing_month ) {
    global $wpdb;

    $bills  = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs = $wpdb->prefix . 'torna_payment_allocations';

    return $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT b.bill_month,
                SUM(b.total_amount) AS total_demand,
                COALESCE(SUM(x.allocated_amount), 0) AS total_collected,
                SUM(GREATEST(b.total_amount - COALESCE(x.allocated_amount, 0), 0)) AS total_outstanding
            FROM $bills b
            LEFT JOIN (SELECT bill_id, SUM(allocated_amount) AS allocated_amount FROM $allocs WHERE is_active = 1 GROUP BY bill_id) x
                ON x.bill_id = b.bill_id
            WHERE b.bill_month = %s AND b.is_active = 1
              AND b.bill_status IN ('published','partially_paid','paid','overdue')
            GROUP BY b.bill_month
            ",
            $billing_month
        )
    );
}

// Get outstanding dues report (flat-wise, as-on date)
function torna_get_outstanding_dues_report() {
    global $wpdb;

    $flats  = $wpdb->prefix . 'torna_flats';
    $bills  = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs = $wpdb->prefix . 'torna_payment_allocations';

    return $wpdb->get_results(
        "
        SELECT
            f.flat_number,
            SUM(b.total_amount) AS total_billed,
            COALESCE(SUM(x.allocated_amount), 0) AS total_paid,
            SUM(GREATEST(b.total_amount - COALESCE(x.allocated_amount, 0), 0)) AS outstanding
        FROM $flats f
        JOIN $bills b
            ON b.flat_id = f.flat_id
           AND b.is_active = 1
           AND b.bill_status IN ('published','partially_paid','paid','overdue')
        LEFT JOIN (SELECT bill_id, SUM(allocated_amount) AS allocated_amount FROM $allocs WHERE is_active = 1 GROUP BY bill_id) x
            ON x.bill_id = b.bill_id
        WHERE f.is_active = 1
        GROUP BY f.flat_id
        HAVING outstanding > 0
        ORDER BY outstanding DESC
        "
    );
}

// Get collection efficiency report for a month
function torna_get_collection_efficiency_report( $billing_month ) {
    global $wpdb;

    $bills  = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs = $wpdb->prefix . 'torna_payment_allocations';

    return $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT
                COUNT(DISTINCT b.flat_id) AS flats_billed,
                COUNT(DISTINCT CASE WHEN COALESCE(x.allocated_amount,0) > 0 THEN b.flat_id END) AS flats_paid,
                SUM(b.total_amount) AS total_demand,
                COALESCE(SUM(x.allocated_amount), 0) AS total_collected,
                ROUND(
                    (COALESCE(SUM(x.allocated_amount), 0) / NULLIF(SUM(b.total_amount),0)) * 100,
                    2
                ) AS collection_percent,
                ROUND(
                    (COUNT(DISTINCT CASE WHEN COALESCE(x.allocated_amount,0) > 0 THEN b.flat_id END) / NULLIF(COUNT(DISTINCT b.flat_id),0)) * 100,
                    2
                ) AS participation_percent
            FROM $bills b
            LEFT JOIN (SELECT bill_id, SUM(allocated_amount) AS allocated_amount FROM $allocs WHERE is_active = 1 GROUP BY bill_id) x
                ON x.bill_id = b.bill_id
            WHERE b.bill_month = %s
              AND b.is_active = 1
              AND b.bill_status IN ('published','partially_paid','paid','overdue')
            ",
            $billing_month
        )
    );
}

// Get component-wise demand report for a month
function torna_get_component_wise_demand_report( $billing_month ) {
    global $wpdb;

    $bill_components = $wpdb->prefix . 'torna_maintenance_bill_components';
    $bills           = $wpdb->prefix . 'torna_maintenance_bills';
    $components      = $wpdb->prefix . 'torna_maintenance_components';

    return $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                mc.reporting_group,
                bc.component_code,
                bc.component_name,
                SUM(bc.component_amount) AS total_demand
            FROM $bill_components bc
            JOIN $bills b
                ON b.bill_id = bc.bill_id
               AND b.bill_status IN ('published','partially_paid','paid','overdue')
            JOIN $components mc
                ON mc.component_id = bc.component_master_id
            WHERE b.bill_month = %s
              AND b.is_active = 1
              AND bc.is_active = 1
            GROUP BY
                mc.reporting_group,
                bc.component_code,
                bc.component_name
            ORDER BY
                mc.reporting_group,
                bc.component_code
            ",
            $billing_month
        )
    );
}

function torna_get_last_6_months_demand_collection() {
    global $wpdb;

    $bills  = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs = $wpdb->prefix . 'torna_payment_allocations';

    return $wpdb->get_results(
        "
        SELECT
            b.bill_month,
            SUM(b.total_amount) AS demand,
            COALESCE(SUM(a.allocated_amount),0) AS collected
        FROM $bills b
        LEFT JOIN $allocs a
            ON a.bill_id = b.bill_id
           AND a.is_active = 1
        WHERE b.is_active = 1
        GROUP BY b.bill_month
        ORDER BY b.bill_month DESC
        LIMIT 6
        "
    );
}
