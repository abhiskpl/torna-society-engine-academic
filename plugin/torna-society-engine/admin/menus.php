<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
// Admin Menus
add_action( 'admin_menu', 'torna_register_admin_menus', 20 );

function torna_register_admin_menus() {

    /* =============================
     * ROOT DASHBOARD
     * ============================= */
    add_menu_page(
        'Torna Dashboard',
        'Torna',
        'read',
        'torna-dashboard',
        'torna_admin_dashboard_placeholder',
        'dashicons-building',
        25
    );
    
    add_submenu_page(
        'torna-dashboard',
        'My Profile',
        'My Profile',
        'read',
        'torna-my-profile',
        'torna_admin_my_profile_page'
    );
    
    add_submenu_page(
        'torna-dashboard',
        'My Flat',
        'My Flat',
        'read',
        'torna-my-flat',
        'torna_admin_my_flat_page'
    );

    /* =============================
     * SETUP
     * ============================= */
    if ( torna_user_can( 'torna_manage_owners' ) ) {

        add_submenu_page(
            'torna-dashboard',
            'Owners',
            'Setup',
            'torna_manage_owners',
            'torna-owners',
            'torna_admin_owners_overview_page'
        );
        
        add_submenu_page(
            null,
            'Manage Flats',
            'Manage Flats',
            'torna_manage_owners',
            'torna-manage-flats',
            'torna_admin_manage_flats_page'
        );

        add_submenu_page(
            null,
            'Assign Flats',
            'Setup → Assign Flats',
            'torna_manage_owners',
            'torna-owner-assign',
            'torna_admin_owner_assign_page'
        );
    }

    if ( torna_user_can( 'torna_view_all_data' ) ) {

        add_submenu_page(
            null,
            'Maintenance Rates',
            'Setup → Maintenance Rates',
            'torna_view_all_data',
            'torna-maintenance-rates',
            'torna_admin_component_rates_page'
        );

        add_submenu_page(
            null,
            'Optional Components',
            'Setup → Optional Components',
            'torna_view_all_data',
            'torna-optional-components',
            'torna_admin_optional_components_page'
        );
    }

    /* =============================
     * BILLING
     * ============================= */
    if ( torna_user_can( 'torna_view_all_data' ) ) {

        add_submenu_page(
            'torna-dashboard',
            'Maintenance Bills',
            'Billing',
            'torna_view_all_data',
            'torna-bills',
            'torna_admin_bills_placeholder'
        );
        
        add_submenu_page(
            null,
            'Generate Bills',
            'Generate Bills',
            'torna_view_all_data',
            'torna-generate-bills',
            'torna_admin_generate_bills_page'
        );
    }

    /* =============================
     * PAYMENTS
     * ============================= */
    if ( torna_user_can( 'torna_manage_payments' ) ) {

        add_submenu_page(
            'torna-dashboard',
            'Payments',
            'Payments',
            'torna_manage_payments',
            'torna-payments',
            'torna_admin_payments_placeholder'
        );

        add_submenu_page(
            null,
            'Flat Ledger',
            'Payments → Flat Ledger',
            'torna_manage_payments',
            'torna-flat-ledger',
            'torna_admin_flat_ledger_placeholder'
        );
    }

    /* =============================
     * EXPENSES
     * ============================= */
    if ( torna_user_can( 'torna_view_all_data' ) ) {

        add_submenu_page(
            'torna-dashboard',
            'Expenses',
            'Expenses',
            'torna_view_all_data',
            'torna-expenses',
            'torna_admin_expenses_list_page'
        );

        add_submenu_page(
            null,
            'Add Expense',
            'Add Expense',
            'torna_view_all_data',
            'torna-expense-add',
            'torna_admin_expense_add_page'
        );
        
        add_submenu_page(
            'torna-dashboard',
            'Data Upload',
            'Data Upload',
            'torna_view_all_data',
            'torna-data-upload',
            'torna_admin_data_upload_page'
        );
    }

    /* =============================
     * REPORTS
     * ============================= */
    if ( torna_user_can( 'torna_view_reports' ) ) {

        add_submenu_page(
            'torna-dashboard',
            'Reports',
            'Reports',
            'torna_view_reports',
            'torna-reports',
            'torna_admin_reports_placeholder'
        );

        add_submenu_page(
            null,
            'Demand vs Collection',
            'Demand vs Collection',
            'torna_view_all_data',
            'torna-report-demand',
            'torna_report_demand_page'
        );

        add_submenu_page(
            null,
            'Outstanding Dues',
            'Outstanding Dues',
            'torna_view_all_data',
            'torna-report-outstanding',
            'torna_report_outstanding_page'
        );

        add_submenu_page(
            null,
            'Collection Efficiency',
            'Collection Efficiency',
            'torna_view_all_data',
            'torna-report-efficiency',
            'torna_report_efficiency_page'
        );

        add_submenu_page(
            null,
            'Component-wise Demand',
            'Component Demand',
            'torna_view_all_data',
            'torna-report-components',
            'torna_report_components_page'
        );

        add_submenu_page(
            null,
            'Expense vs Maintenance',
            'Expense vs Maintenance',
            'torna_view_all_data',
            'torna-report-expense-vs-maintenance',
            'torna_report_expense_vs_maintenance_page'
        );
    }

    /* =============================
     * ADMIN / SYSTEM
     * ============================= */
    if ( current_user_can( 'administrator' ) ) {

        add_submenu_page(
            'torna-dashboard',
            'Factory Reset',
            'Factory Reset',
            'administrator',
            'torna-factory-reset',
            'torna_factory_reset_page'
        );
        
    }
    


    /* =============================
     * HIDDEN PAGES (UNCHANGED)
     * ============================= */
    add_submenu_page( null, 'Add Payment', 'Add Payment', 'torna_manage_payments', 'torna-add-payment', 'torna_admin_add_payment_page' );
    add_submenu_page( null, 'Payment Preview', 'Payment Preview', 'torna_manage_payments', 'torna-payment-preview', 'torna_admin_payment_preview_page' );
    add_submenu_page( null, 'Confirm Payment', 'Confirm Payment', 'torna_manage_payments', 'torna-payment-confirm', 'torna_admin_payment_confirm_page' );
    add_submenu_page( null, 'Reverse Payment', 'Reverse Payment', 'torna_manage_payments', 'torna-reverse-payment', 'torna_admin_reverse_payment_page' );
    add_submenu_page( null, 'Refund Advance', 'Refund Advance', 'torna_manage_payments', 'torna-refund-advance', 'torna_admin_refund_advance_page' );
    add_submenu_page( null, 'Adjust Advance', 'Adjust Advance', 'torna_manage_payments', 'torna-adjust-advance', 'torna_admin_adjust_advance_page' );
    add_submenu_page( null, 'Bill Preview', 'Bill Preview', 'torna_view_all_data', 'torna-bill-preview', 'torna_admin_bill_preview_page' );
    add_submenu_page( null, 'Edit Bill Components', 'Edit Bill Components', 'torna_prepare_bills', 'torna-bill-components', 'torna_admin_bill_components_page' );
    add_submenu_page( null, 'Component Rate History', 'Component Rate History', 'torna_view_all_data', 'torna-component-rate-history', 'torna_admin_component_rate_history_page' );
    add_submenu_page( null, 'Owner History', 'Owner History', 'torna_view_all_data', 'torna-owner-history', 'torna_admin_owner_history_page' );
    add_submenu_page( null, 'Flat History', 'Flat History', 'torna_view_all_data', 'torna-flat-history', 'torna_admin_flat_history_page' );
    add_submenu_page( null, 'Print Bill', 'Print Bill', 'read', 'torna-print-bill', 'torna_print_bill_page' );
    add_submenu_page( null, 'Print Receipt', 'Print Receipt', 'read', 'torna-print-receipt', 'torna_print_receipt_page' );
    add_submenu_page( null, 'Print Expense Statement', 'Print Expense Statement', 'read', 'torna-print-expenses', 'torna_print_expense_statement_page' );
    add_submenu_page( null,'My Ledger','My Ledger','read','torna-my-flat-ledger','torna_admin_my_flat_ledger_page');
    add_submenu_page( null,'My Bills','My Bills','read','torna-my-flat-bills','torna_admin_my_flat_bills_page');
    add_submenu_page( null,'My Payments','My Payments','read','torna-my-flat-payments','torna_admin_my_flat_payments_page');
    add_submenu_page( null,'My Dues','My Dues','read','torna-my-flat-dues','torna_admin_my_flat_dues_page');
    add_submenu_page( null,'My History','My History','read','torna-my-flat-history','torna_admin_my_flat_history_page');
}
