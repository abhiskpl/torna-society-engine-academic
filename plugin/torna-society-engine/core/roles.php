<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_register_roles() {

    /* ---------------------------------
     * CORE COMMITTEE (Policy + Control)
     * --------------------------------- */
    add_role(
        'torna_core',
        'Core Committee',
        [
            'read'                   => true,
            'torna_view_all_data'    => true,
            'torna_view_own_data'    => true,
            'torna_manage_owners'    => true,
            'torna_prepare_bills'    => true,
            'torna_publish_bills'    => true,
            'torna_manage_payments'  => true,
            'torna_view_reports'     => true,
            'torna_export_data'      => true,
            'torna_print_documents'  => true,
        ]
    );

    /* ---------------------------------
     * MANAGER (Execution Only)
     * --------------------------------- */
    add_role(
        'torna_manager',
        'Manager',
        [
            'read'                   => true,
            'torna_view_all_data'    => true,
            'torna_view_own_data'    => true,
            'torna_prepare_bills'    => true,
            'torna_manage_payments'  => true,
            // ❌ no owner management
        ]
    );

    /* ---------------------------------
     * COMMITTEE MEMBER (View Only)
     * --------------------------------- */
    add_role(
        'torna_committee',
        'Committee Member',
        [
            'read'                => true,
            'torna_view_all_data' => true,
            'torna_view_own_data'    => true,
            'torna_view_reports'  => true,
        ]
    );

    /* ---------------------------------
     * OWNER (Self Data Only)
     * --------------------------------- */
    add_role(
        'torna_owner',
        'Owner',
        [
            'read'                  => true,
            'torna_view_own_data'   => true,
            'torna_print_documents' => true,
        ]
    );

    /* ---------------------------------
     * ADMIN OVERRIDE (Always Supreme)
     * --------------------------------- */
    $admin = get_role( 'administrator' );
    if ( $admin ) {

        $caps = [
            'torna_view_all_data',
            'torna_view_own_data',
            'torna_manage_owners',
            'torna_prepare_bills',
            'torna_publish_bills',
            'torna_manage_payments',
            'torna_view_reports',
            'torna_export_data',
            'torna_print_documents',
        ];

        foreach ( $caps as $cap ) {
            $admin->add_cap( $cap );
        }
    }
}

function torna_user_can( $cap ) {
    return current_user_can( 'administrator' ) || current_user_can( $cap );
}


