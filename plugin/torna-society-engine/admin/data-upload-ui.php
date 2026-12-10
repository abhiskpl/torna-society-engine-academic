<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_admin_data_upload_page() {

    if ( ! torna_user_can('torna_view_all_data') ) {
        wp_die('Access denied.');
    }

    echo '<div class="wrap">';
    echo '<div class="torna-app-shell">';

    /* ==========================================
       HEADER
    ========================================== */
    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Data Upload</h1>';
            echo '<p class="torna-page-sub">
                    Append-only bulk upload with lifecycle integrity.
                    Existing records will not be overwritten.
                  </p>';
        echo '</div>';
    echo '</div>';

    /* ==========================================
       INFO CARD (Contextual Safety Layer)
    ========================================== */
    echo '<div class="torna-info-card torna-info-warn" style="margin-top:18px;">';
        echo '<strong>Before You Upload:</strong><br>';
        echo 'Ensure your Excel structure matches the required template.
              Uploads are append-only and maintain billing history integrity.
              Invalid rows will be skipped and logged.';
    echo '</div>';

    /* ==========================================
       TABS
    ========================================== */
    torna_render_data_upload_tabs();

    $tab = $_GET['tab'] ?? 'flats';

    /* ==========================================
       CONTENT WRAPPER
    ========================================== */
    echo '<div class="torna-form-card" style="margin-top:22px;">';

    switch ($tab) {

        case 'owners':
            torna_data_upload_tab_owners();
            break;

        case 'ownership':
            torna_data_upload_tab_ownership();
            break;

        case 'payments':
            torna_data_upload_tab_payments();
            break;

        case 'expenses':
            torna_data_upload_tab_expenses();
            break;

        case 'history':
            torna_data_upload_tab_history();
            break;

        default:
            torna_data_upload_tab_flats();
    }

    echo '</div>'; // card
    echo '</div>'; // app shell
    echo '</div>'; // wrap
}




/*Flat upload */

function torna_data_upload_tab_flats() {

    if ( isset($_GET['error']) ) {
        echo '<div class="notice notice-error"><p>' .
             esc_html( urldecode($_GET['error']) ) .
             '</p></div>';
    }

    if ( isset($_GET['success']) ) {
        echo '<div class="notice notice-success">
                <p>Flats uploaded successfully.</p>
              </div>';
    }

    echo '<div class="torna-filter-card">';

    echo '<h3>Upload Flats</h3>';

    echo '<p>
        Required: flat_number, floor_number<br>
        Optional: flat_type, occupancy_status, society_billing_start_date (YYYY-MM-DD)
    </p>';
    
    echo '<p>
            <a href="' . esc_url(
                add_query_arg([
                    'page' => 'torna-data-upload',
                    'tab'  => 'flats',
                    'torna_download_sample' => 'flats'
                ], admin_url('admin.php'))
            ) . '" class="torna-btn-secondary">
                Download Sample CSV
            </a>
        </p>';

    echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('torna_data_upload_nonce');
        echo '<input type="hidden" name="torna_upload_action" value="flats">';
        echo '<input type="file" name="csv_file" accept=".csv" required>';
        echo '<br><br>';
        echo '<button type="submit" class="torna-btn-primary">
                Upload CSV
              </button>';
    echo '</form>';
    
    echo '</div>';
}

function torna_validate_date($date) {

    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function torna_data_upload_error($tab, $message) {

    wp_redirect( add_query_arg([
        'page'  => 'torna-data-upload',
        'tab'   => $tab,
        'error' => urlencode($message)
    ], admin_url('admin.php')) );

    exit;
}

function torna_process_flats_upload() {

    if ( empty($_FILES['csv_file']['tmp_name']) ) {
        torna_data_upload_error('flats','No file uploaded.');
    }

    $file = $_FILES['csv_file']['tmp_name'];

    $rows = torna_parse_csv_file($file);

    if ( empty($rows) ) {
        torna_data_upload_error('flats','CSV file empty or invalid.');
    }

    $expected_headers = [
        'flat_number',
        'floor_number',
        'flat_type',
        'occupancy_status',
        'society_billing_start_date'
    ];

    if ( array_keys($rows[0]) !== $expected_headers ) {
        torna_data_upload_error(
            'flats',
            'Column mismatch. Download latest sample format.'
        );
    }

    global $wpdb;
    $table = $wpdb->prefix . 'torna_flats';

    $wpdb->query('START TRANSACTION');

    foreach ( $rows as $index => $row ) {

        $row_no = $index + 2;

        $flat_number  = sanitize_text_field($row['flat_number']);
        $floor_number = intval($row['floor_number']);
        $flat_type    = $row['flat_type'] ?: 'normal';
        $occupancy    = $row['occupancy_status'] ?: 'empty';
        $billing_date = $row['society_billing_start_date'];

        if ( empty($flat_number) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('flats',"Flat number missing at row $row_no");
        }

        if ( ! in_array($flat_type,['normal','refugee'],true) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('flats',"Invalid flat_type at row $row_no");
        }

        if ( ! in_array($occupancy,['self_occupied','rented','empty'],true) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('flats',"Invalid occupancy_status at row $row_no");
        }

        if ( ! empty($billing_date) && ! torna_validate_date($billing_date) ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('flats',"Invalid date at row $row_no");
        }

        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE flat_number = %s",
                $flat_number
            )
        );

        if ( $exists ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error(
                'flats',
                "Duplicate flat_number '{$flat_number}' at row $row_no"
            );
        }

        $inserted = $wpdb->insert(
            $table,
            [
                'flat_number'                => $flat_number,
                'floor_number'               => $floor_number,
                'flat_type'                  => $flat_type,
                'occupancy_status'           => $occupancy,
                'society_billing_start_date' => !empty($billing_date) ? $billing_date : null,
                'is_active'                  => 1
            ],
            [ '%s','%d','%s','%s','%s','%d' ]
        );

        if ( ! $inserted ) {
            $wpdb->query('ROLLBACK');
            torna_data_upload_error('flats',"Insert failed at row $row_no");
        }
    }

    $wpdb->query('COMMIT');
}

/*Owner upload */
function torna_data_upload_tab_owners() {

    if ( isset($_GET['error']) ) {
        echo '<div class="notice notice-error"><p>' .
             esc_html( urldecode($_GET['error']) ) .
             '</p></div>';
    }

    if ( isset($_GET['success']) ) {
        echo '<div class="notice notice-success">
                <p>Owners uploaded successfully.</p>
              </div>';
    }

    echo '<div class="torna-filter-card">';

    echo '<h3>Upload Owners</h3>';

    echo '<p>
        Required: owner_name<br>
        Optional: owner_type (mhada|individual|institutional), email, mobile
    </p>';

    echo '<p>
        <a href="' . esc_url(
            add_query_arg([
                'page' => 'torna-data-upload',
                'tab'  => 'owners',
                'torna_download_sample' => 'owners'
            ], admin_url('admin.php'))
        ) . '" class="torna-btn-secondary">
            Download Sample CSV
        </a>
    </p>';

    echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('torna_data_upload_nonce');
        echo '<input type="hidden" name="torna_upload_action" value="owners">';
        echo '<input type="file" name="csv_file" accept=".csv" required>';
        echo '<br><br>';
        echo '<button type="submit" class="torna-btn-primary">
                Upload Owners CSV
              </button>';
    echo '</form>';

    echo '</div>';
}

/*Ownership upload */
function torna_data_upload_tab_ownership() {

    if ( isset($_GET['error']) ) {
        echo '<div class="notice notice-error"><p>' .
             esc_html( urldecode($_GET['error']) ) .
             '</p></div>';
    }

    if ( isset($_GET['success']) ) {
        echo '<div class="notice notice-success">
                <p>Ownership records processed successfully.</p>
              </div>';
    }

    echo '<div class="torna-filter-card">';

    echo '<h3>Bulk Ownership Assignment</h3>';

    echo '<p>
        Required: flat_number, owner_email, possession_date<br>
        Optional: billing_start_date<br><br>
        ⚠ This will automatically close previous ownership and maintain history.
    </p>';

    echo '<p>
        <a href="' . esc_url(
            add_query_arg([
                'page' => 'torna-data-upload',
                'tab'  => 'ownership',
                'torna_download_sample' => 'ownership'
            ], admin_url('admin.php'))
        ) . '" class="torna-btn-secondary">
            Download Sample CSV
        </a>
    </p>';

    echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('torna_data_upload_nonce');
        echo '<input type="hidden" name="torna_upload_action" value="ownership">';
        echo '<input type="file" name="csv_file" accept=".csv" required>';
        echo '<br><br>';
        echo '<button type="submit" class="torna-btn-primary">
                Upload Ownership CSV
              </button>';
    echo '</form>';

    echo '</div>';
}


/*Payment upload */

function torna_data_upload_tab_payments() {

    if ( isset($_GET['error']) ) {
        echo '<div class="notice notice-error"><p>' .
             esc_html( urldecode($_GET['error']) ) .
             '</p></div>';
    }

    if ( isset($_GET['success']) ) {
        echo '<div class="notice notice-success">
                <p>Payments uploaded successfully.</p>
              </div>';
    }

    echo '<div class="torna-filter-card">';

    echo '<h3>Upload Payments</h3>';

    echo '<p>
        Required: flat_number, payment_date, amount, payment_mode<br>
        Optional: payer_type, reference_no, notes
    </p>';

    echo '<p>
        <a href="' . esc_url(
            add_query_arg([
                'page' => 'torna-data-upload',
                'tab'  => 'payments',
                'torna_download_sample' => 'payments'
            ], admin_url('admin.php'))
        ) . '" class="torna-btn-secondary">
            Download Sample CSV
        </a>
    </p>';

    echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('torna_data_upload_nonce');
        echo '<input type="hidden" name="torna_upload_action" value="payments">';
        echo '<input type="file" name="csv_file" accept=".csv" required>';
        echo '<br><br>';
        echo '<button type="submit" class="torna-btn-primary">
                Upload CSV
              </button>';
    echo '</form>';

    echo '</div>';
}


/*Expenses upload */
function torna_data_upload_tab_expenses() {

    if ( isset($_GET['error']) ) {
        echo '<div class="notice notice-error"><p>' .
             esc_html( urldecode($_GET['error']) ) .
             '</p></div>';
    }

    if ( isset($_GET['success']) ) {
        echo '<div class="notice notice-success">
                <p>Expenses uploaded successfully.</p>
              </div>';
    }

    echo '<div class="torna-filter-card">';

    echo '<h3>Upload Expenses</h3>';

    echo '<p>
        Required: category_code, expense_date, amount, payment_mode, description, recorded_by_email<br>
        Optional: reference_no
    </p>';

    echo '<p>
        <a href="' . esc_url(
            add_query_arg([
                'page' => 'torna-data-upload',
                'tab'  => 'expenses',
                'torna_download_sample' => 'expenses'
            ], admin_url('admin.php'))
        ) . '" class="torna-btn-secondary">
            Download Sample CSV
        </a>
    </p>';

    echo '<form method="post" enctype="multipart/form-data">';
        wp_nonce_field('torna_data_upload_nonce');
        echo '<input type="hidden" name="torna_upload_action" value="expenses">';
        echo '<input type="file" name="csv_file" accept=".csv" required>';
        echo '<br><br>';
        echo '<button type="submit" class="torna-btn-primary">
                Upload CSV
              </button>';
    echo '</form>';

    echo '</div>';
}

/* Upload History */

function torna_data_upload_tab_history() {

    global $wpdb;

    $table = $wpdb->prefix . 'torna_import_logs';

    $per_page = 20;
    $paged = max(1, intval($_GET['paged'] ?? 1));
    $offset = ($paged - 1) * $per_page;

    $filter_table = sanitize_text_field($_GET['filter_table'] ?? '');

    $where = '';
    $params = [];

    if ( ! empty($filter_table) ) {
        $where = "WHERE table_name = %s";
        $params[] = $filter_table;
    }

    $total = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) FROM $table $where",
            ...$params
        )
    );

    $logs = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT * FROM $table
             $where
             ORDER BY imported_at DESC
             LIMIT %d OFFSET %d",
            ...array_merge($params, [$per_page, $offset])
        )
    );

    echo '<div class="torna-filter-card">';
    echo '<h3>Import History</h3>';

    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-data-upload">';
    echo '<input type="hidden" name="tab" value="history">';

    echo '<select name="filter_table">';
    echo '<option value="">All Tables</option>';

    $tables = [
        'torna_flats' => 'Flats',
        'torna_owners' => 'Owners',
        'torna_payments' => 'Payments',
        'torna_expense_ledger' => 'Expenses'
    ];

    foreach ($tables as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' .
             selected($filter_table, $key, false) . '>' .
             esc_html($label) . '</option>';
    }

    echo '</select> ';
    echo '<button type="submit" class="torna-btn-secondary">Filter</button>';
    echo '</form>';

    echo '<br>';

    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>ID</th>
                <th>Table</th>
                <th>File</th>
                <th>Rows</th>
                <th>Status</th>
                <th>Imported By</th>
                <th>Date</th>
                <th>Error</th>
            </tr>
          </thead>';
    echo '<tbody>';

    if ( empty($logs) ) {
        echo '<tr><td colspan="8">No import history found.</td></tr>';
    } else {

        foreach ( $logs as $log ) {

            $user = get_user_by('id', $log->imported_by);
            $username = $user ? $user->user_login : 'Unknown';

            $status_color = ($log->status === 'success')
                ? 'style="color:green;font-weight:bold;"'
                : 'style="color:red;font-weight:bold;"';

            echo '<tr>';
            echo '<td>' . intval($log->import_id) . '</td>';
            echo '<td>' . esc_html($log->table_name) . '</td>';
            echo '<td>' . esc_html($log->file_name) . '</td>';
            echo '<td>' . intval($log->row_count) . '</td>';
            echo '<td ' . $status_color . '>' . esc_html($log->status) . '</td>';
            echo '<td>' . esc_html($username) . '</td>';
            echo '<td>' . esc_html($log->imported_at) . '</td>';
            echo '<td>' . esc_html($log->error_message) . '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody>';
    echo '</table>';

    /* Pagination */
    $total_pages = ceil($total / $per_page);

    if ( $total_pages > 1 ) {

        echo '<div style="margin-top:15px;">';

        for ($i = 1; $i <= $total_pages; $i++) {

            $url = add_query_arg([
                'page' => 'torna-data-upload',
                'tab' => 'history',
                'paged' => $i,
                'filter_table' => $filter_table
            ], admin_url('admin.php'));

            $active = ($i == $paged) ? 'font-weight:bold;' : '';

            echo '<a href="' . esc_url($url) . '" style="margin-right:10px;' . $active . '">' . $i . '</a>';
        }

        echo '</div>';
    }

    echo '</div>';
}
