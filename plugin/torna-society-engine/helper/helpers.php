<?php 
//helper functions

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}



add_action( 'admin_footer', 'torna_maybe_render_mobile_nav' );

function torna_maybe_render_mobile_nav() {

    if ( ! is_admin() ) {
        return;
    }

    $screen = get_current_screen();

    if ( ! $screen || strpos( $screen->id, 'torna' ) === false ) {
        return;
    }

    torna_render_mobile_bottom_nav();
}

function torna_get_bottom_nav_items() {

    $items = [];

    // Always first
    $items['torna-dashboard'] = [
        'label' => 'Dashboard',
        'icon'  => 'dashicons-dashboard'
    ];

    // Operational role
    if ( torna_user_can( 'torna_view_all_data' ) ) {

        $items['torna-bills'] = [
            'label' => 'Billing',
            'icon'  => 'dashicons-media-spreadsheet'
        ];

        if ( torna_user_can( 'torna_manage_payments' ) ) {
            $items['torna-payments'] = [
                'label' => 'Payments',
                'icon'  => 'dashicons-money-alt'
            ];
        }

        $items['torna-expenses'] = [
            'label' => 'Expenses',
            'icon'  => 'dashicons-chart-pie'
        ];

    }
    // Report-only role
    elseif ( torna_user_can( 'torna_view_reports' ) ) {

        $items['torna-reports'] = [
            'label' => 'Reports',
            'icon'  => 'dashicons-chart-bar'
        ];
    }

    // Always last
    $items['torna-my-flat'] = [
        'label' => 'My Flat',
        'icon'  => 'dashicons-admin-home'
    ];

    return $items;
}

function torna_render_mobile_bottom_nav() {

    if ( ! is_admin() ) {
        return;
    }

    $screen = get_current_screen();

    if ( ! $screen || strpos( $screen->id, 'torna' ) === false ) {
        return;
    }

    $current = $_GET['page'] ?? '';

    $items = torna_get_bottom_nav_items();

    echo '<div class="torna-bottom-nav">';

    foreach ( $items as $slug => $data ) {

        $active = ( $current === $slug ) ? 'torna-bottom-active' : '';

        echo '<a href="' . esc_url( admin_url( 'admin.php?page=' . $slug ) ) . '" class="torna-bottom-item ' . esc_attr( $active ) . '">';
                $icon_class = '';
        
        switch ( $slug ) {
            case 'torna-dashboard':
                $icon_class = 'torna-icon-dashboard';
                break;
            case 'torna-bills':
                $icon_class = 'torna-icon-billing';
                break;
            case 'torna-payments':
                $icon_class = 'torna-icon-payments';
                break;
            case 'torna-reports':
                $icon_class = 'torna-icon-reports';
                break;
            case 'torna-my-flat':
                $icon_class = 'torna-icon-myflat';
                break;
        }
        
        echo '<span class="torna-bottom-icon ' . esc_attr( $icon_class ) . '">';
        echo '<span class="dashicons ' . esc_attr( $data['icon'] ) . '"></span>';
        echo '</span>';
        echo '<span class="torna-bottom-label">' . esc_html( $data['label'] ) . '</span>';
        echo '</a>';
    }

    echo '</div>';
}

function torna_render_my_profile_tabs() {

    $current = $_GET['tab'] ?? 'overview';
    $flat_id = intval( $_GET['flat_id'] ?? 0 );

    $base = admin_url( 'admin.php?page=torna-my-profile' );
    if ( $flat_id ) {
        $base .= '&flat_id=' . $flat_id;
    }

    $tabs = [
        'overview'  => 'Overview',
        'edit'      => 'Edit Details',
        'documents' => 'Documents',
    ];

    echo '<div class="torna-myflat-tabs">';
    echo '<div class="torna-myflat-tab-scroll">';

    foreach ( $tabs as $tab => $label ) {

        $active = ( $current === $tab ) ? 'torna-myflat-tab-active' : '';

        echo '<a href="' . esc_url( $base . '&tab=' . $tab ) . '"
                class="torna-myflat-tab ' . esc_attr( $active ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</div>';
    echo '</div>';
}


function torna_render_setup_tabs() {

    $current = $_GET['page'] ?? '';

    $groups = [
        'People' => [
            'torna-owners'       => 'Owners',
            'torna-owner-assign' => 'Assign Flats',
        ],
        'Billing Rules' => [
            'torna-maintenance-rates'   => 'Maintenance Rates',
            'torna-optional-components' => 'Optional Components',
        ],
        'Assets' => [
            'torna-manage-flats' => 'Manage Flats',
        ],
    ];

    echo '<div class="torna-setup-tabs">';
    echo '<div class="torna-setup-tab-scroll">';

    foreach ( $groups as $group_label => $tabs ) {

        foreach ( $tabs as $page => $label ) {

            // Permission Guards (unchanged logic)
            if (
                ! torna_user_can( 'torna_manage_owners' ) &&
                in_array( $page, ['torna-owners','torna-owner-assign'], true )
            ) {
                continue;
            }

            if (
                ! torna_user_can( 'torna_view_all_data' ) &&
                in_array( $page, ['torna-maintenance-rates','torna-optional-components'], true )
            ) {
                continue;
            }

            $class = ( $current === $page )
                ? 'torna-setup-tab torna-setup-tab-active'
                : 'torna-setup-tab';

            $url = admin_url( 'admin.php?page=' . $page );

            echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
            echo esc_html( $label );
            echo '</a>';
        }
    }

    echo '</div>';
    echo '</div>';
}

function torna_render_my_flat_tabs() {

    $current = $_GET['tab'] ?? 'overview';
    $flat_id = intval( $_GET['flat_id'] ?? 0 );

    $base = admin_url( 'admin.php?page=torna-my-flat' );
    if ( $flat_id ) {
        $base .= '&flat_id=' . $flat_id;
    }

    $tabs = [
        'overview'  => 'Overview',
        'ownership' => 'Ownership',
        'bills'     => 'Bills',
        'payments'  => 'Payments',
        'ledger'    => 'Ledger',
        'notices'   => 'Notices',
    ];

    echo '<div class="torna-myflat-tabs">';
    echo '<div class="torna-myflat-tab-scroll">';

    foreach ( $tabs as $tab => $label ) {

        $active = ( $current === $tab ) ? 'torna-myflat-tab-active' : '';

        echo '<a href="' . esc_url( $base . '&tab=' . $tab ) . '"
                class="torna-myflat-tab ' . esc_attr( $active ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</div>';
    echo '</div>';
}

function torna_render_reports_tabs() {

    if ( ! torna_user_can( 'torna_view_reports' ) ) {
        return;
    }

    $current = $_GET['page'] ?? '';

    $tabs = [
        'torna-reports'                      => 'Overview',
        'torna-report-expense-vs-maintenance'=> 'Expense vs Maintenance',
        'torna-report-outstanding'           => 'Outstanding Dues',
        'torna-report-demand'                => 'Demand vs Collection',
        'torna-report-efficiency'            => 'Collection Efficiency',
        'torna-report-components'            => 'Component Demand',
    ];

    echo '<div class="torna-myflat-tabs">';   // reuse clean scroll system
    echo '<div class="torna-myflat-tab-scroll">';

    foreach ( $tabs as $page => $label ) {

        // Future fine-grained guard
        if ( ! torna_user_can( 'torna_view_all_data' ) && $page !== 'torna-reports' ) {
            continue;
        }

        $is_active = ( $current === $page );
        $class     = $is_active
            ? 'torna-myflat-tab torna-myflat-tab-active'
            : 'torna-myflat-tab';

        $url = admin_url( 'admin.php?page=' . $page );

        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</div>';
    echo '</div>';
}

function torna_render_billing_tabs() {

    $current = $_GET['page'] ?? '';

    $tabs = [
        'torna-bills'          => 'Bills',
        'torna-generate-bills' => 'Generate Bills',
    ];

    echo '<div class="torna-tabs">';
    echo '<div class="nav-tab-wrapper">';

    foreach ( $tabs as $page => $label ) {

        if ( ! torna_user_can( 'torna_view_all_data' ) ) {
            continue;
        }

        $class = ( $current === $page )
            ? 'nav-tab nav-tab-active'
            : 'nav-tab';

        $url = admin_url( 'admin.php?page=' . $page );

        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</div>';
    echo '</div>';
}

function torna_render_expenses_tabs() {

    $current = $_GET['page'] ?? '';

    $tabs = [
        'torna-expenses'    => 'Expense List',
        'torna-expense-add' => 'Add Expense',
    ];
    
    echo '<div class="torna-tabs">';
    echo '<div class="nav-tab-wrapper">';
    echo '<h2 class="nav-tab-wrapper" style="margin-bottom:15px;">';

    foreach ( $tabs as $page => $label ) {

        if ( ! torna_user_can( 'torna_view_all_data' ) ) {
            continue;
        }

        $class = ( $current === $page ) ? 'nav-tab nav-tab-active' : 'nav-tab';
        $url   = admin_url( 'admin.php?page=' . $page );

        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</h2></div></div>';
}

function torna_render_payments_tabs() {

    $current = $_GET['page'] ?? '';

    $tabs = [
        'torna-payments'    => 'Payments',
        'torna-add-payment' => 'Add Payment',
        'torna-flat-ledger' => 'Flat Ledger',
    ];

    echo '<div class="torna-tabs">';
    echo '<div class="nav-tab-wrapper">';

    foreach ( $tabs as $page => $label ) {

        $class = ( $current === $page )
            ? 'nav-tab nav-tab-active'
            : 'nav-tab';

        $url = admin_url( 'admin.php?page=' . $page );

        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</div>';
    echo '</div>';
}

function torna_render_system_tabs() {

    if ( ! current_user_can( 'administrator' ) ) {
        return;
    }

    $current = $_GET['page'] ?? '';

    $tabs = [
        'torna-factory-reset' => 'Factory Reset',
    ];
    
    echo '<div class="torna-tabs">';
    echo '<div class="nav-tab-wrapper">';
    echo '<h2 class="nav-tab-wrapper" style="margin-bottom:15px;">';

    foreach ( $tabs as $page => $label ) {

        $class = ( $current === $page ) ? 'nav-tab nav-tab-active' : 'nav-tab';
        $url   = admin_url( 'admin.php?page=' . $page );

        echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $class ) . '">';
        echo esc_html( $label );
        echo '</a>';
    }

    echo '</h2></div></div>';
}


function torna_get_user_flat_ids() {

    // Admins / managers → unrestricted
    if ( torna_user_can( 'torna_view_all_data' ) ) {
        return null; // NULL means unrestricted
    }

    // Owners only
    if ( ! current_user_can( 'torna_view_own_data' ) ) {
        return [];
    }

    global $wpdb;

    $user_id = get_current_user_id();

    $flat_ids = $wpdb->get_col(
        $wpdb->prepare(
            "
            SELECT o.flat_id
            FROM {$wpdb->prefix}torna_flat_ownerships o
            JOIN {$wpdb->prefix}torna_owners ow
                ON ow.owner_id = o.owner_id
            WHERE ow.wp_user_id = %d
              AND o.is_active = 1
              AND ow.is_active = 1
            ",
            $user_id
        )
    );

    // 🔐 Force integers (critical)
    return array_map( 'intval', $flat_ids );
}

function torna_get_flat_number( $flat_id ) {
    global $wpdb;
    return $wpdb->get_var(
        $wpdb->prepare(
            "SELECT flat_number FROM {$wpdb->prefix}torna_flats WHERE flat_id = %d",
            $flat_id
        )
    );
}


/**
 * Keep destructive reset execution disabled while the academic demonstration
 * dataset and evaluation accounts are in use.
 */
function torna_factory_reset_is_locked() {
    return true;
}

function torna_factory_reset_page() {

    if ( ! current_user_can( 'administrator' ) || ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    echo '<div class="wrap">';
    echo '<div class="torna-tabs">';
    echo '<h1>Factory Reset</h1>';

    torna_render_system_tabs();

    if ( torna_factory_reset_is_locked() ) {
        echo '<div class="notice notice-warning"><p>' . esc_html(
            'Factory Reset is disabled for the academic demonstration to protect project data, financial records, and evaluation accounts.'
        ) . '</p></div>';
    }

    echo '<div class="torna-form-card torna-form-card-centered torna-danger-card">';

    echo '<div class="torna-section-title" style="color:var(--torna-danger);">
            ⚠ System Reset Options
          </div>';

    echo '<p style="margin-top:8px;">
            Choose the reset level carefully. Some actions are irreversible.
          </p>';

    echo '<form method="post" style="margin-top:20px;">';

    wp_nonce_field( 'torna_factory_reset', 'torna_factory_reset_nonce' );

    /*
    |--------------------------------------------------------------------------
    | RESET MODE OPTIONS
    |--------------------------------------------------------------------------
    */

    echo '<div class="torna-reset-option">';
    echo '<label>';
    echo '<input type="radio" name="reset_mode" value="transaction" required>';
    echo '<strong>Reset Transaction Data Only</strong>';
    echo '<span>Wipes bills, payments, expenses and related records. Keeps flats and owners.</span>';
    echo '</label>';
    echo '</div>';

    echo '<div class="torna-reset-option">';
    echo '<label>';
    echo '<input type="radio" name="reset_mode" value="builder" id="torna-reset-builder">';
    echo '<strong>Reset to Builder State </strong>';
    echo '<span>Deletes all owners except Builder. Assigns all flats to Builder and clears financial data.</span>';
    echo '</label>';
    
    /* Formation Date — hidden by default */
    echo '<div id="torna-builder-date-wrapper" style="display:none;margin-top:12px;">';
    echo '<label><strong>Society Formation Date</strong></label>';
    echo '<input 
            type="date" 
            name="society_creation_date"
            value="' . esc_attr( get_option('torna_society_creation_date') ) . '"
            style="max-width:220px;">';
    echo '<small style="display:block;margin-top:4px;color:var(--torna-muted);">
            Leave empty to store NULL.
          </small>';
    echo '</div>';
    
    echo '</div>';

    echo '<div class="torna-reset-option torna-reset-full">';
    echo '<label>';
    echo '<input type="radio" name="reset_mode" value="full">';
    echo '<strong>Full Fresh Installation</strong>';
    echo '<span>Deletes all flats, owners, and all financial data. Restores system to clean install state.</span>';
    echo '</label>';
    echo '</div>';

    /*
    |--------------------------------------------------------------------------
    | CONFIRMATION
    |--------------------------------------------------------------------------
    */

    echo '<div class="torna-field" style="margin-top:20px;">';
    echo '<label class="torna-confirm-checkbox">';
    echo '<input type="checkbox" name="confirm_reset" value="1" required>';
    echo '<span>I understand this action cannot be undone.</span>';
    echo '</label>';
    echo '</div>';

    echo '<div class="torna-form-actions">';
    echo '<button type="submit"
            id="torna-reset-btn"
            class="torna-btn-danger"
            disabled>
            EXECUTE RESET
          </button>';
    echo '</div>';


    echo '</form>';
    echo '</div>'; // card
    echo '<script>
    document.addEventListener("DOMContentLoaded", function() {
    
        const checkbox      = document.querySelector("input[name=\'confirm_reset\']");
        const button        = document.getElementById("torna-reset-btn");
    
        const builderRadio  = document.getElementById("torna-reset-builder");
        const dateWrapper   = document.getElementById("torna-builder-date-wrapper");
        const radios        = document.querySelectorAll("input[name=\'reset_mode\']");
    
        /* -----------------------------
           Confirm Checkbox → Enable Button
        ----------------------------- */
        if (checkbox && button) {
            checkbox.addEventListener("change", function() {
                button.disabled = !this.checked;
            });
        }
    
        /* -----------------------------
           Builder Mode → Toggle Date Field
        ----------------------------- */
        function toggleBuilderDate() {
            if (builderRadio && builderRadio.checked) {
                dateWrapper.style.display = "block";
            } else {
                dateWrapper.style.display = "none";
            }
        }
    
        if (radios.length && dateWrapper) {
            radios.forEach(radio => {
                radio.addEventListener("change", toggleBuilderDate);
            });
    
            // Run once on load
            toggleBuilderDate();
        }
    
    });
    </script>';

    echo '</div>'; // app shell
    echo '</div>'; // wrap
}

add_action( 'admin_init', 'torna_factory_reset_execute' );

function torna_factory_reset_execute() {

    if (
        empty( $_POST['torna_factory_reset_nonce'] ) ||
        ! wp_verify_nonce( $_POST['torna_factory_reset_nonce'], 'torna_factory_reset' ) ||
        empty( $_POST['confirm_reset'] ) ||
        empty( $_POST['reset_mode'] )
    ) {
        return;
    }

    if ( ! current_user_can( 'administrator' ) || ! torna_user_can( 'torna_view_all_data' ) ) {
        wp_die( 'Access denied.' );
    }

    // Server-side safety lock: no destructive statement may run while active.
    if ( torna_factory_reset_is_locked() ) {
        wp_safe_redirect(
            add_query_arg(
                [ 'reset' => 'disabled' ],
                admin_url( 'admin.php?page=torna-factory-reset' )
            )
        );
        exit;
    }

    global $wpdb;
    $prefix = $wpdb->prefix;
    $mode   = sanitize_text_field( $_POST['reset_mode'] );

    $wpdb->query( "SET FOREIGN_KEY_CHECKS = 0" );

    /*
    |--------------------------------------------------------------------------
    | COMMON: Transactional Tables
    |--------------------------------------------------------------------------
    */
    $transaction_tables = [
        'torna_maintenance_bills',
        'torna_maintenance_bill_components',
        'torna_component_rate_history',
        'torna_maintenance_component_rates',
        'torna_payments',
        'torna_payment_allocations',
        'torna_advance_balances',
        'torna_expense_ledger',
        'torna_flat_parking',
        'torna_flat_optional_components',
        'torna_flat_notices',
    ];

    foreach ( $transaction_tables as $table ) {
        $wpdb->query( "TRUNCATE TABLE {$prefix}{$table}" );
    }

    /*
    |--------------------------------------------------------------------------
    | MODE 2: Builder Reset
    |--------------------------------------------------------------------------
    */
    if ( $mode === 'builder' || $mode === 'full' ) {

        // Clear ownerships
        $wpdb->query( "TRUNCATE TABLE {$prefix}torna_flat_ownerships" );

        // Delete non-Builder owners
        $wpdb->query(
            "DELETE FROM {$prefix}torna_owners
             WHERE owner_type != 'mhada'"
        );

        if ( $mode === 'builder' ) {

            // Ensure Builder exists
            $mhada_owner_id = $wpdb->get_var(
                "SELECT owner_id
                 FROM {$prefix}torna_owners
                 WHERE owner_type = 'mhada'
                 LIMIT 1"
            );

            if ( ! $mhada_owner_id ) {

                $wpdb->insert(
                    "{$prefix}torna_owners",
                    [
                        'owner_name' => 'MHADA',
                        'owner_type' => 'mhada',
                        'wp_user_id' => null,
                        'mobile'     => null,
                        'email'      => null,
                        'is_active'  => 1,
                        
                    ]
                );

                $mhada_owner_id = $wpdb->insert_id;
            }

            // Reset flats
            $wpdb->query(
                "UPDATE {$prefix}torna_flats
                 SET occupancy_status = 'empty',
                     society_billing_start_date = NULL,
                     is_active = 1"
            );

            // Assign flats to MHADA
            $society_creation_date = null;

            if ( $mode === 'builder' ) {
            
                $society_creation_date = ! empty($_POST['society_creation_date'])
                    ? sanitize_text_field($_POST['society_creation_date'])
                    : null;
            
                update_option(
                    'torna_society_creation_date',
                    $society_creation_date
                );
            }


            $flats = $wpdb->get_results(
                "SELECT flat_id FROM {$prefix}torna_flats"
            );

            foreach ( $flats as $flat ) {
                $wpdb->insert(
                    "{$prefix}torna_flat_ownerships",
                    [
                        'flat_id'         => $flat->flat_id,
                        'owner_id'        => $mhada_owner_id,
                        'possession_date' => $society_creation_date,
                        'end_date'        => null,
                        'is_active'       => 1,
                    ]
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | MODE 3: Full Fresh Installation
    |--------------------------------------------------------------------------
    */
    if ( $mode === 'full' ) {

        // Remove all owners
        $wpdb->query( "TRUNCATE TABLE {$prefix}torna_owners" );

        // Remove flats
        $wpdb->query( "TRUNCATE TABLE {$prefix}torna_flats" );

        // Reseed masters
        torna_seed_maintenance_components();
        torna_seed_expense_categories();
    }

    $wpdb->query( "SET FOREIGN_KEY_CHECKS = 1" );

    wp_redirect(
        add_query_arg(
            [ 'reset' => 'done', 'mode' => $mode ],
            admin_url( 'admin.php?page=torna-factory-reset' )
        )
    );

    exit;
}


//Upload

function torna_render_data_upload_tabs() {

    $current = $_GET['tab'] ?? 'flats';
    $base = admin_url('admin.php?page=torna-data-upload');

    $tabs = [
        'flats'      => 'Flats',
        'owners'     => 'Owners',
        'ownership'  => 'Ownership',
        'payments'   => 'Payments',
        'expenses'   => 'Expenses',
        'history'    => 'Import History'
    ];

    echo '<div class="torna-myflat-tabs">';
    echo '<div class="torna-myflat-tab-scroll">';

    foreach ( $tabs as $tab => $label ) {

        $active = ($current === $tab) ? 'torna-myflat-tab-active' : '';

        echo '<a href="' . esc_url($base . '&tab=' . $tab) . '"
                class="torna-myflat-tab ' . esc_attr($active) . '">';
        echo esc_html($label);
        echo '</a>';
    }

    echo '</div>';
    echo '</div>';
}

add_action( 'admin_init', 'torna_handle_data_upload_actions' );

function torna_handle_data_upload_actions() {

    /* SAMPLE DOWNLOAD */
    if ( isset($_GET['torna_download_sample']) ) {

        if ( ! torna_user_can('torna_view_all_data') ) {
            wp_die('Unauthorized');
        }

        $type = sanitize_text_field($_GET['torna_download_sample']);

        switch ($type) {
            case 'flats':       torna_download_flats_sample(); break;
            case 'owners':      torna_download_owners_sample(); break;
            case 'ownership':   torna_download_ownership_sample(); break;
            case 'payments':    torna_download_payments_sample(); break;
            case 'expenses':    torna_download_expenses_sample(); break;
        }

        exit;
    }

    /* UPLOAD HANDLER */
    if ( empty($_POST['torna_upload_action']) ) {
        return;
    }

    if ( ! torna_user_can('torna_view_all_data') ) {
        wp_die('Unauthorized');
    }

    check_admin_referer('torna_data_upload_nonce');

    $type = sanitize_text_field($_POST['torna_upload_action']);

    switch ($type) {

        case 'flats':
            torna_process_flats_upload();
            break;

        case 'owners':
            torna_process_owners_upload();
            break;

        case 'ownership':
            torna_process_ownership_upload();
            break;

        case 'payments':
            torna_process_payments_upload();
            break;

        case 'expenses':
            torna_process_expenses_upload();
            break;
    }

    wp_redirect( add_query_arg([
        'page'    => 'torna-data-upload',
        'tab'     => $type,
        'success' => 1
    ], admin_url('admin.php')) );

    exit;
}


function torna_download_flats_sample() {

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="torna_flats_sample.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'flat_number',
        'floor_number',
        'flat_type',
        'occupancy_status',
        'society_billing_start_date'
    ]);

    fputcsv($output, [
        '101',
        '1',
        'normal',
        'empty',
        '2022-04-01'
    ]);

    fclose($output);
}


function torna_process_owners_upload() {

    if ( empty($_FILES['csv_file']['tmp_name']) ) {
        torna_data_upload_error('owners','No file uploaded.');
    }

    $file = $_FILES['csv_file']['tmp_name'];
    $rows = torna_parse_csv_file($file);

    if ( empty($rows) ) {
        torna_data_upload_error('owners','CSV file empty or invalid.');
    }

    $expected_headers = [
        'owner_name',
        'owner_type',
        'email',
        'mobile'
    ];

    if ( array_keys($rows[0]) !== $expected_headers ) {
        torna_data_upload_error('owners','Column mismatch. Download latest sample.');
    }

    global $wpdb;
    $table = $wpdb->prefix . 'torna_owners';

    $wpdb->query('START TRANSACTION');

    $email_tracker = [];

    foreach ( $rows as $index => $row ) {

        $row_no = $index + 2;

        $owner_name = sanitize_text_field($row['owner_name']);
        $owner_type = $row['owner_type'] ?: 'individual';
        $email      = sanitize_email($row['email']);
        $mobile     = sanitize_text_field($row['mobile']);

        if ( empty($owner_name) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('owners',"Owner name missing at row $row_no");
        }

        if ( ! in_array($owner_type,['mhada','individual','institutional'],true) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('owners',"Invalid owner_type at row $row_no");
        }

        if ( ! empty($email) && ! is_email($email) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('owners',"Invalid email at row $row_no");
        }

        if ( isset($email_tracker[$email]) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('owners',"Duplicate email inside CSV at row $row_no");
        }

        $email_tracker[$email] = true;

        $wp_user_id = null;

        if ( ! empty($email) ) {

            $user = get_user_by('email',$email);

            if ( ! $user ) {

                $user_id = wp_create_user(
                    $email,
                    wp_generate_password(),
                    $email
                );

                if ( is_wp_error($user_id) ) {
                    $wpdb->query('ROLLBACK');
                    torna_data_upload_error('owners',"WP user creation failed at row $row_no");
                }

                $wp_user_id = $user_id;

            } else {

                $wp_user_id = $user->ID;
            }

            $exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT COUNT(*) FROM $table WHERE wp_user_id = %d",
                    $wp_user_id
                )
            );

            if ( $exists ) {
                $wpdb->query('ROLLBACK');
                torna_data_upload_error(
                    'owners',
                    "WP user already linked to another owner at row $row_no"
                );
            }
        }

        $inserted = $wpdb->insert(
            $table,
            [
                'owner_name' => $owner_name,
                'owner_type' => $owner_type,
                'wp_user_id' => $wp_user_id,
                'mobile'     => $mobile,
                'email'      => $email,
                'is_active'  => 1
            ],
            [ '%s','%s','%d','%s','%s','%d' ]
        );

        if ( ! $inserted ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('owners',"Insert failed at row $row_no");
        }
    }

    $wpdb->query('COMMIT');
}

function torna_download_owners_sample() {

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="torna_owners_sample.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'owner_name',
        'owner_type',
        'email',
        'mobile'
    ]);

    fputcsv($output, [
        'Rahul Patil',
        'individual',
        'rahul@example.com',
        '9876543210'
    ]);

    fclose($output);
}

function torna_process_payments_upload() {

    global $wpdb;

    if ( empty($_FILES['csv_file']['tmp_name']) ) {
        torna_log_import('torna_payments', '', 0, 'failed', 'No file uploaded.');
        torna_data_upload_error('payments','No file uploaded.');
    }

    $file_name = $_FILES['csv_file']['name'];
    $file = $_FILES['csv_file']['tmp_name'];
    $rows = torna_parse_csv_file($file);

    if ( empty($rows) ) {
        torna_log_import('torna_payments', $file_name, 0, 'failed', 'CSV empty or invalid.');
        torna_data_upload_error('payments','CSV file empty or invalid.');
    }

    $expected_headers = [
        'flat_number',
        'payer_type',
        'payment_date',
        'amount',
        'payment_mode',
        'reference_no',
        'notes'
    ];

    if ( array_keys($rows[0]) !== $expected_headers ) {
        torna_log_import('torna_payments', $file_name, count($rows), 'failed', 'Column mismatch.');
        torna_data_upload_error('payments','Column mismatch. Download latest sample.');
    }

    $table = $wpdb->prefix . 'torna_payments';
    $flats_table = $wpdb->prefix . 'torna_flats';

    $wpdb->query('START TRANSACTION');

    foreach ( $rows as $index => $row ) {

        $row_no = $index + 2;

        $flat_number = sanitize_text_field($row['flat_number']);
        $payer_type  = $row['payer_type'] ?: 'owner';
        $payment_date= $row['payment_date'];
        $amount      = floatval($row['amount']);
        $payment_mode= $row['payment_mode'];
        $reference   = sanitize_text_field($row['reference_no']);
        $notes       = sanitize_textarea_field($row['notes']);

        if ( empty($flat_number) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Flat number missing at row $row_no");
            torna_data_upload_error('payments',"Flat number missing at row $row_no");
        }

        $flat_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT flat_id FROM $flats_table WHERE flat_number = %s",
                $flat_number
            )
        );

        if ( ! $flat_id ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Flat not found at row $row_no");
            torna_data_upload_error('payments',"Flat not found at row $row_no");
        }

        if ( ! in_array($payer_type,['owner','tenant'],true) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Invalid payer_type at row $row_no");
            torna_data_upload_error('payments',"Invalid payer_type at row $row_no");
        }

        if ( ! torna_validate_date($payment_date) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Invalid payment_date at row $row_no");
            torna_data_upload_error('payments',"Invalid payment_date at row $row_no");
        }

        if ( $amount <= 0 ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Amount must be greater than zero at row $row_no");
            torna_data_upload_error('payments',"Amount must be greater than zero at row $row_no");
        }

        if ( ! in_array($payment_mode,['cash','cheque','upi','bank_transfer'],true) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Invalid payment_mode at row $row_no");
            torna_data_upload_error('payments',"Invalid payment_mode at row $row_no");
        }

        /* DUPLICATE CHECK */
        $duplicate = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table
                 WHERE flat_id = %d
                 AND payment_date = %s
                 AND amount = %f
                 AND payment_mode = %s
                 AND reference_no = %s
                 AND is_active = 1",
                $flat_id,
                $payment_date,
                $amount,
                $payment_mode,
                $reference
            )
        );

        if ( $duplicate ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Duplicate payment at row $row_no");
            torna_data_upload_error('payments',"Duplicate payment detected at row $row_no");
        }

        /* =========================
           INSERT PAYMENT
        ========================== */
        $inserted = $wpdb->insert(
            $table,
            [
                'flat_id'      => $flat_id,
                'payer_type'   => $payer_type,
                'payment_date' => $payment_date,
                'amount'       => $amount,
                'payment_mode' => $payment_mode,
                'reference_no' => $reference,
                'notes'        => $notes,
                'payment_status'=> 'received',
                'is_active'    => 1
            ],
            [ '%d','%s','%s','%f','%s','%s','%s','%s','%d' ]
        );

        if ( ! $inserted ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_payments', $file_name, count($rows), 'failed', "Insert failed at row $row_no");
            torna_data_upload_error('payments',"Insert failed at row $row_no");
        }

        $payment_id = $wpdb->insert_id;

        /* =========================
           APPLY FIFO ALLOCATION
        ========================== */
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

        /* =========================
           HANDLE ADVANCE
        ========================== */
        if ( $remaining > 0 ) {
            torna_record_advance(
                $payment_id,
                $flat_id,
                $remaining
            );
        }
    }

    $wpdb->query('COMMIT');

    torna_log_import('torna_payments', $file_name, count($rows), 'success');
}
function torna_download_payments_sample() {

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="torna_payments_sample.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'flat_number',
        'payer_type',
        'payment_date',
        'amount',
        'payment_mode',
        'reference_no',
        'notes'
    ]);

    fputcsv($output, [
        '101',
        'owner',
        '2024-04-10',
        '1500.00',
        'upi',
        'UPI12345',
        'April maintenance'
    ]);

    fclose($output);
}



// function torna_process_expenses_upload() {

//     if ( empty($_FILES['csv_file']['tmp_name']) ) {
//         torna_data_upload_error('expenses','No file uploaded.');
//     }

//     $file = $_FILES['csv_file']['tmp_name'];
//     $rows = torna_parse_csv_file($file);

//     if ( empty($rows) ) {
//         torna_data_upload_error('expenses','CSV file empty or invalid.');
//     }

//     $expected_headers = [
//         'category_code',
//         'expense_date',
//         'amount',
//         'payment_mode',
//         'reference_no',
//         'description',
//         'recorded_by_email'
//     ];

//     if ( array_keys($rows[0]) !== $expected_headers ) {
//         torna_data_upload_error('expenses','Column mismatch. Download latest sample.');
//     }

//     global $wpdb;
//     $table = $wpdb->prefix . 'torna_expense_ledger';
//     $cat_table = $wpdb->prefix . 'torna_expense_categories';

//     $wpdb->query('START TRANSACTION');

//     foreach ( $rows as $index => $row ) {

//         $row_no = $index + 2;

//         $category_code = sanitize_text_field($row['category_code']);
//         $expense_date  = $row['expense_date'];
//         $amount        = floatval($row['amount']);
//         $payment_mode  = $row['payment_mode'];
//         $reference     = sanitize_text_field($row['reference_no']);
//         $description   = sanitize_textarea_field($row['description']);
//         $email         = sanitize_email($row['recorded_by_email']);

//         if ( empty($category_code) ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Category code missing at row $row_no");
//         }

//         $category_id = $wpdb->get_var(
//             $wpdb->prepare(
//                 "SELECT category_id FROM $cat_table WHERE category_code = %s",
//                 $category_code
//             )
//         );

//         if ( ! $category_id ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Invalid category_code at row $row_no");
//         }

//         if ( ! torna_validate_date($expense_date) ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Invalid expense_date at row $row_no");
//         }

//         if ( $amount <= 0 ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Amount must be greater than zero at row $row_no");
//         }

//         if ( ! in_array($payment_mode,['cash','cheque','upi','bank_transfer'],true) ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Invalid payment_mode at row $row_no");
//         }

//         if ( empty($description) ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Description required at row $row_no");
//         }

//         if ( empty($email) || ! is_email($email) ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Invalid recorded_by_email at row $row_no");
//         }

//         $user = get_user_by('email',$email);

//         if ( ! $user ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"User not found for recorded_by_email at row $row_no");
//         }

//         $inserted = $wpdb->insert(
//             $table,
//             [
//                 'category_id' => $category_id,
//                 'expense_date'=> $expense_date,
//                 'amount'      => $amount,
//                 'payment_mode'=> $payment_mode,
//                 'reference_no'=> $reference,
//                 'description' => $description,
//                 'recorded_by' => $user->ID,
//                 'is_active'   => 1
//             ],
//             [ '%d','%s','%f','%s','%s','%s','%d','%d' ]
//         );

//         if ( ! $inserted ) {
//             $wpdb->query('ROLLBACK');
//             torna_data_upload_error('expenses',"Insert failed at row $row_no");
//         }
//     }

//     $wpdb->query('COMMIT');
// }

function torna_process_expenses_upload() {

    global $wpdb;

    if ( empty($_FILES['csv_file']['tmp_name']) ) {
        torna_log_import('torna_expense_ledger', '', 0, 'failed', 'No file uploaded.');
        torna_data_upload_error('expenses','No file uploaded.');
    }

    $file_name = $_FILES['csv_file']['name'];
    $file = $_FILES['csv_file']['tmp_name'];
    $rows = torna_parse_csv_file($file);

    if ( empty($rows) ) {
        torna_log_import('torna_expense_ledger', $file_name, 0, 'failed', 'CSV empty or invalid.');
        torna_data_upload_error('expenses','CSV file empty or invalid.');
    }

    $expected_headers = [
        'category_code',
        'expense_date',
        'amount',
        'payment_mode',
        'reference_no',
        'description',
        'recorded_by_email'
    ];

    if ( array_keys($rows[0]) !== $expected_headers ) {
        torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', 'Column mismatch.');
        torna_data_upload_error('expenses','Column mismatch. Download latest sample.');
    }

    $table = $wpdb->prefix . 'torna_expense_ledger';
    $cat_table = $wpdb->prefix . 'torna_expense_categories';

    $wpdb->query('START TRANSACTION');

    foreach ( $rows as $index => $row ) {

        $row_no = $index + 2;

        $category_code = sanitize_text_field($row['category_code']);
        $expense_date  = $row['expense_date'];
        $amount        = floatval($row['amount']);
        $payment_mode  = $row['payment_mode'];
        $reference     = sanitize_text_field($row['reference_no']);
        $description   = sanitize_textarea_field($row['description']);
        $email         = sanitize_email($row['recorded_by_email']);

        if ( empty($category_code) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Category missing at row $row_no");
            torna_data_upload_error('expenses',"Category missing at row $row_no");
        }

        $category_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT category_id FROM $cat_table WHERE category_code = %s",
                $category_code
            )
        );

        if ( ! $category_id ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Invalid category at row $row_no");
            torna_data_upload_error('expenses',"Invalid category at row $row_no");
        }

        if ( ! torna_validate_date($expense_date) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Invalid date at row $row_no");
            torna_data_upload_error('expenses',"Invalid date at row $row_no");
        }

        if ( $amount <= 0 ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Invalid amount at row $row_no");
            torna_data_upload_error('expenses',"Amount must be greater than zero at row $row_no");
        }

        if ( ! in_array($payment_mode,['cash','cheque','upi','bank_transfer'],true) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Invalid payment mode at row $row_no");
            torna_data_upload_error('expenses',"Invalid payment_mode at row $row_no");
        }

        if ( empty($description) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Description missing at row $row_no");
            torna_data_upload_error('expenses',"Description required at row $row_no");
        }

        $user = get_user_by('email',$email);

        if ( ! $user ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "User not found at row $row_no");
            torna_data_upload_error('expenses',"User not found at row $row_no");
        }

        /* DUPLICATE CHECK */
        $duplicate = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table
                 WHERE category_id = %d
                 AND expense_date = %s
                 AND amount = %f
                 AND payment_mode = %s
                 AND reference_no = %s
                 AND description = %s
                 AND is_active = 1",
                $category_id,
                $expense_date,
                $amount,
                $payment_mode,
                $reference,
                $description
            )
        );

        if ( $duplicate ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Duplicate expense at row $row_no");
            torna_data_upload_error('expenses',"Duplicate expense detected at row $row_no");
        }

        $inserted = $wpdb->insert(
            $table,
            [
                'category_id' => $category_id,
                'expense_date'=> $expense_date,
                'amount'      => $amount,
                'payment_mode'=> $payment_mode,
                'reference_no'=> $reference,
                'description' => $description,
                'recorded_by' => $user->ID,
                'is_active'   => 1
            ],
            [ '%d','%s','%f','%s','%s','%s','%d','%d' ]
        );

        if ( ! $inserted ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_expense_ledger', $file_name, count($rows), 'failed', "Insert failed at row $row_no");
            torna_data_upload_error('expenses',"Insert failed at row $row_no");
        }
    }

    $wpdb->query('COMMIT');

    torna_log_import('torna_expense_ledger', $file_name, count($rows), 'success');
}
function torna_download_expenses_sample() {

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="torna_expenses_sample.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'category_code',
        'expense_date',
        'amount',
        'payment_mode',
        'reference_no',
        'description',
        'recorded_by_email'
    ]);

    fputcsv($output, [
        'SECURITY',
        '2024-04-05',
        '15000.00',
        'bank_transfer',
        'NEFT12345',
        'Security staff salary - April',
        'admin@example.com'
    ]);

    fclose($output);
}

function torna_log_import($table_name, $file_name, $row_count, $status, $error = null) {

    global $wpdb;

    $log_table = $wpdb->prefix . 'torna_import_logs';

    $wpdb->insert(
        $log_table,
        [
            'table_name'   => $table_name,
            'file_name'    => $file_name,
            'row_count'    => $row_count,
            'imported_by'  => get_current_user_id(),
            'status'       => $status,
            'error_message'=> $error
        ],
        [ '%s','%s','%d','%d','%s','%s' ]
    );
}


//ownership core logic//

function torna_download_ownership_sample() {

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="torna_ownership_sample.csv"');

    $output = fopen('php://output', 'w');

    fputcsv($output, [
        'flat_number',
        'owner_email',
        'possession_date',
        'billing_start_date'
    ]);

    fputcsv($output, [
        '101',
        'owner@example.com',
        '2024-04-01',
        '2024-04-01'
    ]);

    fclose($output);
}

function torna_process_ownership_upload() {

    global $wpdb;

    if ( empty($_FILES['csv_file']['tmp_name']) ) {
        torna_log_import('torna_flat_ownerships', '', 0, 'failed', 'No file uploaded.');
        torna_data_upload_error('ownership','No file uploaded.');
    }

    $file_name = $_FILES['csv_file']['name'];
    $file = $_FILES['csv_file']['tmp_name'];
    $rows = torna_parse_csv_file($file);

    if ( empty($rows) ) {
        torna_log_import('torna_flat_ownerships', $file_name, 0, 'failed', 'CSV empty.');
        torna_data_upload_error('ownership','CSV empty or invalid.');
    }

    $expected_headers = [
        'flat_number',
        'owner_email',
        'possession_date',
        'billing_start_date'
    ];

    if ( array_keys($rows[0]) !== $expected_headers ) {
        torna_log_import('torna_flat_ownerships', $file_name, count($rows), 'failed', 'Column mismatch.');
        torna_data_upload_error('ownership','Column mismatch.');
    }

    $flats_table = $wpdb->prefix . 'torna_flats';

    $wpdb->query('START TRANSACTION');

    foreach ( $rows as $index => $row ) {

        $row_no = $index + 2;

        $flat_number = sanitize_text_field($row['flat_number']);
        $email = sanitize_email($row['owner_email']);
        $possession_date = $row['possession_date'];
        $billing_date = $row['billing_start_date'];

        if ( empty($flat_number) || empty($email) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_flat_ownerships', $file_name, count($rows), 'failed', "Missing data at row $row_no");
            torna_data_upload_error('ownership',"Missing data at row $row_no");
        }

        $flat_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT flat_id FROM $flats_table WHERE flat_number = %s",
                $flat_number
            )
        );

        if ( ! $flat_id ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_flat_ownerships', $file_name, count($rows), 'failed', "Flat not found at row $row_no");
            torna_data_upload_error('ownership',"Flat not found at row $row_no");
        }

        $user = get_user_by('email', $email);

        if ( ! $user ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_flat_ownerships', $file_name, count($rows), 'failed', "User not found at row $row_no");
            torna_data_upload_error('ownership',"User not found at row $row_no");
        }

        $result = torna_assign_flat_to_owner_core(
            $user->ID,
            $flat_id,
            $possession_date,
            $billing_date
        );

        if ( is_wp_error($result) ) {
            $wpdb->query('ROLLBACK');
            torna_log_import('torna_flat_ownerships', $file_name, count($rows), 'failed', $result->get_error_message());
            torna_data_upload_error('ownership',$result->get_error_message());
        }
    }

    $wpdb->query('COMMIT');

    torna_log_import('torna_flat_ownerships', $file_name, count($rows), 'success');
}

