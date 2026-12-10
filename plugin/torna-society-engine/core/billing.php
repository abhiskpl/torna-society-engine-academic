<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_get_flat_context( $flat_id ) {
    global $wpdb;

    return $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT occupancy_status
            FROM {$wpdb->prefix}torna_flats
            WHERE flat_id = %d
              AND is_active = 1
            ",
            $flat_id
        )
    );
}

// Attach standard maintenance components to a bill
function torna_attach_standard_components_to_bill( $bill_id ) {

    global $wpdb;

    $bills      = $wpdb->prefix . 'torna_maintenance_bills';
    $flats      = $wpdb->prefix . 'torna_flats';
    $components = $wpdb->prefix . 'torna_maintenance_components';
    $rates      = $wpdb->prefix . 'torna_maintenance_component_rates';
    $optional   = $wpdb->prefix . 'torna_flat_optional_components';

    /* ---------------------------------
     * Bill + Flat Context
     * --------------------------------- */
    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "
            SELECT 
                b.bill_month,
                b.flat_id,
                f.occupancy_status
            FROM $bills b
            JOIN $flats f ON f.flat_id = b.flat_id
            WHERE b.bill_id = %d
              AND b.is_active = 1
            ",
            $bill_id
        )
    );

    if ( ! $bill ) {
        return false;
    }

    $effective_date = $bill->bill_month . '-01';
    $flat_id        = intval( $bill->flat_id );
    $occupancy      = $bill->occupancy_status;

    /* ---------------------------------
     * Fetch optional component values
     * --------------------------------- */
    $optional_map = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT component_code, numeric_value, is_enabled
            FROM $optional
            WHERE flat_id = %d
            ",
            $flat_id
        ),
        OBJECT_K
    );

    /* ---------------------------------
     * Component Masters
     * --------------------------------- */
    $masters = $wpdb->get_results(
        "
        SELECT component_id, component_code, component_name
        FROM $components
        WHERE is_active = 1
        "
    );

    if ( empty( $masters ) ) {
        return false;
    }

    /* ---------------------------------
     * Resolve & Attach Components
     * --------------------------------- */
    foreach ( $masters as $c ) {

        /* ------------------------------
         * Rate resolution (carry-forward)
         * ------------------------------ */
        $rate = $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT default_amount, is_optional, applies_to
                FROM $rates
                WHERE component_master_id = %d
                  AND is_active = 1
                  AND effective_from <= %s
                ORDER BY effective_from DESC
                LIMIT 1
                ",
                $c->component_id,
                $effective_date
            )
        );

        if ( ! $rate || floatval( $rate->default_amount ) <= 0 ) {
            continue;
        }

        /* ------------------------------
         * Occupancy rule
         * ------------------------------ */
        if (
            $rate->applies_to !== 'all' &&
            $rate->applies_to !== $occupancy
        ) {
            continue;
        }

        $amount = floatval( $rate->default_amount );

        /* ------------------------------
         * 🚗 Parking logic
         * ------------------------------ */
        if ( in_array( $c->component_code, [ 'PARKING_2W', 'PARKING_4W' ], true ) ) {

            if ( empty( $optional_map[ $c->component_code ] ) ) {
                continue;
            }

            $count = intval( $optional_map[ $c->component_code ]->numeric_value );

            if ( $count <= 0 ) {
                continue;
            }

            $amount = $amount * $count;
        }

        /* ------------------------------
         * 🏠 Non-Occupancy logic
         * ------------------------------ */
        if ( $c->component_code === 'NON_OCCUPANCY' ) {

            if ( $occupancy !== 'rented' ) {
                continue;
            }

            if (
                empty( $optional_map['NON_OCCUPANCY'] ) ||
                intval( $optional_map['NON_OCCUPANCY']->is_enabled ) !== 1
            ) {
                continue;
            }
        }

        /* ------------------------------
         * Final guard
         * ------------------------------ */
        if ( $amount <= 0 ) {
            continue;
        }

        /* ------------------------------
         * Attach to bill
         * ------------------------------ */
        torna_replace_bill_component(
            $bill_id,
            $c->component_code,
            $amount,
            intval( $rate->is_optional )
        );
    }

    return true;
}

// Get full bill statement (header + components + payments)
function torna_get_bill_statement( $bill_id ) {
    global $wpdb;

    $bills      = $wpdb->prefix . 'torna_maintenance_bills';
    $components = $wpdb->prefix . 'torna_maintenance_bill_components';
    $allocs     = $wpdb->prefix . 'torna_payment_allocations';
    $payments   = $wpdb->prefix . 'torna_payments';

    // 1️⃣ Bill header
    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT bill_id, flat_id, bill_month, due_date, total_amount, bill_status
             FROM $bills
             WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    if ( ! $bill ) {
        return null;
    }

    // 2️⃣ Component breakup
    $bill_components = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT component_code, component_name, component_amount
             FROM $components
             WHERE bill_id = %d AND is_active = 1
             ORDER BY component_code",
            $bill_id
        )
    );

    // 3️⃣ Payments applied
    $payments_applied = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT 
                p.payment_id,
                p.payment_date,
                p.payment_mode,
                a.allocated_amount
             FROM $allocs a
             JOIN $payments p ON p.payment_id = a.payment_id
             WHERE a.bill_id = %d
               AND a.is_active = 1
             ORDER BY p.payment_date",
            $bill_id
        )
    );

    // 4️⃣ Derived totals
    $total_paid = 0;
    foreach ( $payments_applied as $p ) {
        $total_paid += $p->allocated_amount;
    }

    $outstanding = max( 0, $bill->total_amount - $total_paid );

    return [
        'bill'         => $bill,
        'components'   => $bill_components,
        'payments'     => $payments_applied,
        'total_paid'   => $total_paid,
        'outstanding'  => $outstanding,
    ];
}

// Generate maintenance bills for a given month (YYYY-MM)
function torna_generate_monthly_bills( $billing_month ) {
    global $wpdb;

    $flats = $wpdb->prefix . 'torna_flats';
    $bills = $wpdb->prefix . 'torna_maintenance_bills';

    $month_start = $billing_month . '-01';
    $due_date    = date( 'Y-m-d', strtotime( $month_start . ' +10 days' ) );

    // Fetch all active flats
    $flat_ids = $wpdb->get_col(
        "SELECT flat_id
         FROM $flats
         WHERE is_active = 1"
    );

    foreach ( $flat_ids as $flat_id ) {

        // STEP 1: determine liable owner
        $owner_id = torna_get_billable_owner_for_month( $flat_id, $billing_month );

        if ( ! $owner_id ) {
            continue; // not billable
        }

        // STEP 2: prevent duplicate bills
        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT bill_id
                 FROM $bills
                 WHERE flat_id = %d
                   AND bill_month = %s
                   AND is_active = 1",
                $flat_id,
                $billing_month
            )
        );

        if ( $exists ) {
            continue;
        }

        // STEP 3: create bill header (empty shell)
        $wpdb->insert(
            $bills,
            [
                'flat_id'           => $flat_id,
                'bill_month'        => $billing_month,
                'base_amount'       => 0.00,
                'adjustment_amount' => 0.00,
                'total_amount'      => 0.00,
                'due_date'          => $due_date,
                'bill_status'       => 'generated',
                'is_active'         => 1,
            ],
            [ '%d','%s','%f','%f','%f','%s','%s','%d' ]
        );

        // 🔑 Capture newly created bill_id
        $bill_id = $wpdb->insert_id;
        
        if ( ! $bill_id ) {
            continue; // safety guard
        }
        
        // 🔢 Generate human-readable bill number
        $bill_number = sprintf(
            'BILL-%s-%d-%d',
            str_replace( '-', '', $billing_month ), // YYYYMM
            $flat_id,
            $bill_id
        );
        
        // Persist bill number
        $wpdb->update(
            $bills,
            [ 'bill_number' => $bill_number ],
            [ 'bill_id' => $bill_id ],
            [ '%s' ],
            [ '%d' ]
        );
    
        // 🔗 Auto-attach Phase-1 components
        torna_attach_standard_components_to_bill( $bill_id );

    }

    return true;
}

// Determine liable owner for a flat for a given billing month
function torna_get_billable_owner_for_month( $flat_id, $billing_month ) {
    global $wpdb;

    $flats = $wpdb->prefix . 'torna_flats';
    $owns  = $wpdb->prefix . 'torna_flat_ownerships';

    $month_start = $billing_month . '-01';

    // Step 1: eligibility check
    $eligible = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT society_billing_start_date
             FROM $flats
             WHERE flat_id = %d
               AND society_billing_start_date IS NOT NULL
               AND society_billing_start_date <= %s
               AND is_active = 1",
            $flat_id,
            $month_start
        )
    );

    if ( ! $eligible ) {
        return null;
    }

    // Step 2: ownership lookup
    $owner_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT owner_id
             FROM $owns
             WHERE flat_id = %d
               AND possession_date <= %s
               AND (end_date IS NULL OR end_date >= %s)
               AND is_active = 1
             LIMIT 1",
            $flat_id,
            $month_start,
            $month_start
        )
    );

    return $owner_id ?: null;
}

function torna_recalculate_bill_totals( $bill_id ) {
    global $wpdb;
    $bills = $wpdb->prefix . 'torna_maintenance_bills';
    $components = $wpdb->prefix . 'torna_maintenance_bill_components';

    $sum = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(component_amount),0)
             FROM $components
             WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    $wpdb->query(
        $wpdb->prepare(
            "UPDATE $bills
             SET base_amount = %f,
                 total_amount = %f + adjustment_amount
             WHERE bill_id = %d",
            $sum, $sum, $bill_id
        )
    );
}

// Get outstanding balance for a bill
function torna_get_bill_balance( $bill_id ) {
    global $wpdb;

    $bills  = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs = $wpdb->prefix . 'torna_payment_allocations';

    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT total_amount, bill_status
             FROM $bills
             WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    if ( ! $bill ) {
        return null;
    }

    if ( in_array( $bill->bill_status, ['waived','adjusted'], true ) ) {
        return 0.00;
    }

    $allocated = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(allocated_amount),0)
             FROM $allocs
             WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    return max( 0, $bill->total_amount - $allocated );
}

// Bill status updater
function torna_update_bill_status( $bill_id ) {
    global $wpdb;

    $bills  = $wpdb->prefix . 'torna_maintenance_bills';
    $allocs = $wpdb->prefix . 'torna_payment_allocations';

    $bill = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT total_amount, bill_status
             FROM $bills
             WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    if ( ! $bill ) {
        return;
    }

    if ( in_array( $bill->bill_status, ['waived','adjusted'], true ) ) {
        return;
    }

    $allocated = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COALESCE(SUM(allocated_amount),0)
             FROM $allocs
             WHERE bill_id = %d AND is_active = 1",
            $bill_id
        )
    );

    if ( $allocated <= 0 ) {
        $status = 'generated';
    } elseif ( $allocated < $bill->total_amount ) {
        $status = 'partially_paid';
    } else {
        $status = 'paid';
    }

    $wpdb->update(
        $bills,
        ['bill_status' => $status],
        ['bill_id' => $bill_id],
        ['%s'],
        ['%d']
    );
}

// Replace a bill component
function torna_replace_bill_component( $bill_id, $component_code, $amount, $is_optional = 0 ) {
   
    torna_assert_bill_editable( $bill_id );
    
    global $wpdb;

    $master = $wpdb->prefix . 'torna_maintenance_components';
    $ledger = $wpdb->prefix . 'torna_maintenance_bill_components';

    $component = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT component_id, component_code, component_name
             FROM $master
             WHERE component_code = %s AND is_active = 1",
            $component_code
        )
    );

    if ( ! $component ) {
        return false;
    }

    $wpdb->query(
        $wpdb->prepare(
            "UPDATE $ledger
             SET is_active = 0
             WHERE bill_id = %d
               AND component_master_id = %d
               AND is_active = 1",
            $bill_id,
            $component->component_id
        )
    );

    $wpdb->insert(
        $ledger,
        [
            'bill_id'             => $bill_id,
            'component_master_id' => $component->component_id,
            'component_code'      => $component->component_code,
            'component_name'      => $component->component_name,
            'component_amount'    => $amount,
            'is_optional'         => $is_optional,
            'is_active'           => 1,
        ],
        [ '%d','%d','%s','%s','%f','%d','%d' ]
    );

    torna_recalculate_bill_totals( $bill_id );

    return true;
}

/* ============================================================
 * 1. GENERATE MISSING BILLS FOR SINGLE FLAT
 * ============================================================ */
function torna_generate_missing_bills_for_flat( $flat_id ) {

    global $wpdb;

    $bills = $wpdb->prefix . 'torna_maintenance_bills';

    // Get billing start date
    $start_date = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT society_billing_start_date
             FROM {$wpdb->prefix}torna_flats
             WHERE flat_id = %d",
            $flat_id
        )
    );

    if ( ! $start_date ) return false;

    $start = new DateTime($start_date);
    $end   = new DateTime(date('Y-m-01')); // current month

    while ( $start <= $end ) {

        $month = $start->format('Y-m');

        // Check if bill exists
        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT bill_id FROM $bills
                 WHERE flat_id = %d
                   AND bill_month = %s
                   AND is_active = 1",
                $flat_id,
                $month
            )
        );

        if ( ! $exists ) {

            // Create bill using existing engine
            $wpdb->insert(
                $bills,
                [
                    'flat_id'           => $flat_id,
                    'bill_month'        => $month,
                    'base_amount'       => 0,
                    'adjustment_amount' => 0,
                    'total_amount'      => 0,
                    'due_date'          => date('Y-m-d', strtotime($month . '-01 +10 days')),
                    'bill_status'       => 'generated',
                    'is_active'         => 1,
                ]
            );

            $bill_id = $wpdb->insert_id;

            if ( $bill_id ) {

                // Generate bill number
                $bill_number = sprintf(
                    'BILL-%s-%d-%d',
                    str_replace('-', '', $month),
                    $flat_id,
                    $bill_id
                );

                $wpdb->update(
                    $bills,
                    [ 'bill_number' => $bill_number ],
                    [ 'bill_id' => $bill_id ]
                );

                // Attach components
                torna_attach_standard_components_to_bill( $bill_id );
            }
        }

        $start->modify('+1 month');
    }

    return true;
}


/* ============================================================
 * 2. GENERATE MISSING BILLS FOR ALL FLATS
 * ============================================================ */
function torna_generate_missing_bills_all_flats() {

    global $wpdb;

    $flats = $wpdb->get_col(
        "SELECT flat_id FROM {$wpdb->prefix}torna_flats WHERE is_active = 1"
    );

    foreach ( $flats as $flat_id ) {
        torna_generate_missing_bills_for_flat( $flat_id );
    }

    return true;
}


/* ============================================================
 * 3. HARD RESET FLAT BILLING (CRITICAL TOOL)
 * ============================================================ */
function torna_reset_flat_billing( $flat_id ) {

    global $wpdb;

    $bills       = $wpdb->prefix . 'torna_maintenance_bills';
    $components  = $wpdb->prefix . 'torna_maintenance_bill_components';
    $payments    = $wpdb->prefix . 'torna_payments';
    $allocations = $wpdb->prefix . 'torna_payment_allocations';
    $advance     = $wpdb->prefix . 'torna_advance_balances';

    // Get all bills
    $bill_ids = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT bill_id FROM $bills WHERE flat_id = %d",
            $flat_id
        )
    );

    if ( empty($bill_ids) ) return false;

    // 1. Delete allocations
    $wpdb->query(
        "UPDATE $allocations SET is_active = 0 WHERE bill_id IN (" . implode(',', $bill_ids) . ")"
    );

    // 2. Delete payments
    $wpdb->query(
        $wpdb->prepare(
            "UPDATE $payments SET is_active = 0 WHERE flat_id = %d",
            $flat_id
        )
    );

    // 3. Delete advance
    $wpdb->query(
        $wpdb->prepare(
            "UPDATE $advance SET is_active = 0 WHERE flat_id = %d",
            $flat_id
        )
    );

    // 4. Delete components
    $wpdb->query(
        "UPDATE $components SET is_active = 0 WHERE bill_id IN (" . implode(',', $bill_ids) . ")"
    );

    // 5. Reset bills
    $wpdb->query(
        $wpdb->prepare(
            "UPDATE $bills
             SET base_amount = 0,
                 adjustment_amount = 0,
                 total_amount = 0,
                 bill_status = 'generated'
             WHERE flat_id = %d",
            $flat_id
        )
    );

    return true;
}


/* ============================================================
 * 4. FULL REBUILD FLOW (ONE CLICK FIX)
 * ============================================================ */
function torna_rebuild_flat_billing( $flat_id ) {

    // Step 1: Reset everything
    torna_reset_flat_billing( $flat_id );

    // Step 2: Generate missing bills
    torna_generate_missing_bills_for_flat( $flat_id );

    return true;
}