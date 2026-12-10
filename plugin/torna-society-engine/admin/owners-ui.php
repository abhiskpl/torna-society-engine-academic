<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Owners management (Core Committee)
 * Owner MUST be linked to a WordPress user
*/

function torna_admin_manage_flats_page() {

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $flats   = $wpdb->prefix . 'torna_flats';
    $owners  = $wpdb->prefix . 'torna_owners';
    $owns    = $wpdb->prefix . 'torna_flat_ownerships';
    $notices = $wpdb->prefix . 'torna_flat_notices';

    /* =====================================================
       HANDLE NOTICE CREATION
    ===================================================== */
    if ( isset($_POST['torna_add_flat_notice']) ) {

        check_admin_referer( 'torna_add_flat_notice_nonce' );

        $flat_id  = intval($_POST['flat_id']);
        $title    = sanitize_text_field($_POST['title']);
        $message  = sanitize_textarea_field($_POST['message']);
        $severity = sanitize_text_field($_POST['severity']);

        if ( $flat_id && $title && $message ) {

            $wpdb->insert(
                $notices,
                [
                    'flat_id'   => $flat_id,
                    'title'     => $title,
                    'message'   => $message,
                    'severity'  => $severity,
                    'created_by'=> get_current_user_id(),
                ],
                ['%d','%s','%s','%s','%d']
            );

            echo '<div class="torna-success-card">
                    <div class="torna-success-title">Notice Added</div>
                    <div class="torna-success-sub">
                        Notice successfully published for this flat.
                    </div>
                  </div>';
        }
    }

    /* =====================================================
       HANDLE NOTICE TOGGLE
    ===================================================== */
    if ( isset( $_POST['torna_toggle_notice'] ) ) {

        check_admin_referer( 'torna_toggle_notice_nonce' );

        $notice_id = intval( $_POST['notice_id'] );
        $flat_id   = intval( $_POST['flat_id'] );

        $wpdb->query(
            $wpdb->prepare(
                "UPDATE $notices
                 SET is_active = IF(is_active = 1, 0, 1)
                 WHERE notice_id = %d AND flat_id = %d",
                $notice_id,
                $flat_id
            )
        );

        echo '<div class="torna-success-card">
                <div class="torna-success-title">Notice Status Updated</div>
              </div>';
    }

    /* =====================================================
       HANDLE FLAT STATUS UPDATE
    ===================================================== */
    if ( isset( $_POST['torna_update_flat_status'] ) ) {

        check_admin_referer( 'torna_update_flat_status_nonce' );

        $flat_id         = intval( $_POST['flat_id'] );
        $occupancy       = sanitize_text_field( $_POST['occupancy_status'] );
        $is_active       = isset( $_POST['is_active'] ) ? 1 : 0;
        $billing_start   = sanitize_text_field( $_POST['society_billing_start_date'] );

        if (
            $flat_id &&
            in_array( $occupancy, ['empty','self_occupied','rented'], true )
        ) {

            $wpdb->update(
                $flats,
                [
                    'occupancy_status'           => $occupancy,
                    'is_active'                  => $is_active,
                    'society_billing_start_date' => $billing_start,
                ],
                [ 'flat_id' => $flat_id ],
                [ '%s','%d','%s' ],
                [ '%d' ]
            );

            echo '<div class="torna-success-card">
                    <div class="torna-success-title">Flat Updated</div>
                  </div>';
        }
    }

    /* =====================================================
       DATA
    ===================================================== */

    $all_flats = $wpdb->get_results(
        "SELECT flat_id, flat_number
         FROM $flats
         WHERE is_active = 1
         ORDER BY CAST(flat_number AS UNSIGNED)"
    );

    $selected_flat = intval($_GET['flat_id'] ?? 0);

    $current_flat = null;

    if ( $selected_flat ) {
        $current_flat = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT flat_number, occupancy_status, is_active, society_billing_start_date
                 FROM $flats
                 WHERE flat_id = %d",
                $selected_flat
            )
        );
    }

    echo '<div class="torna-app-shell">';

    /* =====================================================
       HEADER
    ===================================================== */
    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Manage Flat</h1>';
            echo '<p class="torna-page-sub">
                    Control flat status, ownership history and notices
                  </p>';
        echo '</div>';
    echo '</div>';

    torna_render_setup_tabs();

    /* =====================================================
       FLAT SELECTOR
    ===================================================== */
    echo '<div class="torna-filter-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-manage-flats">';
    echo '<div class="torna-filter-grid">';
    echo '<div>';
    echo '<label>Select Flat</label>';
    echo '<select name="flat_id" required>';
    echo '<option value="">Select Flat</option>';
    foreach ( $all_flats as $f ) {
        echo '<option value="' . esc_attr($f->flat_id) . '" '
            . selected($selected_flat, $f->flat_id, false) . '>
            Flat ' . esc_html($f->flat_number) . '
            </option>';
    }
    echo '</select>';
    echo '</div>';
    echo '<div class="torna-filter-actions">';
    echo '<button type="submit" class="torna-btn-primary">Select</button>';
    echo '</div>';
    echo '</div>';
    echo '</form>';
    echo '</div>';

    if ( ! $selected_flat || ! $current_flat ) {
        echo '</div>';
        return;
    }

    /* =====================================================
       FLAT STATUS CARD
    ===================================================== */
    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Flat Status</div>';

    echo '<form method="post">';
    wp_nonce_field( 'torna_update_flat_status_nonce' );
    echo '<input type="hidden" name="flat_id" value="' . esc_attr($selected_flat) . '">';

    echo '<div class="torna-form-grid">';

    echo '<div class="torna-field">';
    echo '<label>Occupancy Status</label>';
    echo '<select name="occupancy_status" required>
            <option value="empty" ' . selected($current_flat->occupancy_status,'empty',false) . '>Empty</option>
            <option value="self_occupied" ' . selected($current_flat->occupancy_status,'self_occupied',false) . '>Self Occupied</option>
            <option value="rented" ' . selected($current_flat->occupancy_status,'rented',false) . '>Rented</option>
          </select>';
    echo '</div>';

    echo '<div class="torna-field">';
    echo '<label>Billing Start Date</label>';
    echo '<input type="date"
          name="society_billing_start_date"
          value="' . esc_attr($current_flat->society_billing_start_date) . '"
          required>';
    echo '</div>';

    echo '<div class="torna-toggle-row">';
    echo '<label class="torna-toggle-label">';
    echo '<input type="checkbox"
           name="is_active"
           value="1"
           ' . checked($current_flat->is_active,1,false) . '>';
    echo '<span>Flat is Active</span>';
    echo '</label>';
    echo '<small class="torna-toggle-hint">
            Uncheck to deactivate this flat from society operations.
          </small>';
    echo '</div>';

    echo '</div>';

    echo '<div class="torna-form-actions">';
    echo '<button type="submit"
            name="torna_update_flat_status"
            class="torna-btn-primary torna-btn-large">
            Save Changes
          </button>';
    echo '</div>';

    echo '</form>';
    echo '</div>';

    /* =====================================================
       OWNERSHIP HISTORY
    ===================================================== */
    $history = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT o.owner_name, ow.possession_date, ow.end_date
             FROM $owns ow
             JOIN $owners o ON o.owner_id = ow.owner_id
             WHERE ow.flat_id = %d
             ORDER BY ow.possession_date DESC",
            $selected_flat
        )
    );

    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Ownership History</div>';

    if ( $history ) {

        echo '<table class="widefat striped">';
        echo '<thead><tr>
                <th>Owner</th>
                <th>From</th>
                <th>To</th>
              </tr></thead><tbody>';

        foreach ( $history as $h ) {

            echo '<tr>';
            echo '<td><strong>' . esc_html($h->owner_name) . '</strong></td>';
            echo '<td>' . esc_html(date('d M Y',strtotime($h->possession_date))) . '</td>';
            echo '<td>' . ($h->end_date
                ? esc_html(date('d M Y',strtotime($h->end_date)))
                : '<span class="torna-bill-status torna-status-paid">Active</span>'
              ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

    } else {

        echo '<div class="torna-empty-state">
                <div class="torna-empty-title">No Ownership History</div>
              </div>';
    }

    echo '</div>';
    
    /* =====================================================
       FLAT DOCUMENTS
    ===================================================== */
    
    $documents_table = $wpdb->prefix . 'torna_owner_documents';
    
    $flat_docs = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT d.*, o.owner_name
             FROM $documents_table d
             LEFT JOIN {$wpdb->prefix}torna_owners o
             ON o.wp_user_id = d.wp_user_id
             WHERE d.flat_id = %d
             ORDER BY d.uploaded_on DESC",
            $selected_flat
        )
    );
    
    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Flat Documents</div>';
    
    if ( $flat_docs ) {
    
        echo '<table class="widefat striped">';
        echo '<thead>
                <tr>
                    <th>Owner</th>
                    <th>Type</th>
                    <th>File</th>
                    <th>Status / Action</th>
                </tr>
              </thead><tbody>';
    
        foreach ( $flat_docs as $doc ) {
    
            $file_url = wp_get_attachment_url( $doc->attachment_id );
    
            echo '<tr>';
    
            echo '<td>' . esc_html( $doc->owner_name ?? '—' ) . '</td>';
    
            echo '<td>' . esc_html( ucfirst( str_replace('_',' ', $doc->document_type ) ) ) . '</td>';
    
            echo '<td>';
            if ( $file_url ) {
                echo '<a href="' . esc_url( $file_url ) . '" target="_blank">View</a>';
            } else {
                echo '—';
            }
            echo '</td>';
    
            echo '<td>';
    
            // Status badge
            if ( $doc->is_verified ) {
                echo '<span class="torna-bill-status torna-status-paid">Verified</span>';
            } else {
                echo '<span class="torna-bill-status torna-status-generated">Pending</span>';
            }
    
            echo '<div style="margin-top:6px;">';
    
            // Action buttons
            if ( ! $doc->is_verified ) {
    
                $verify_url = wp_nonce_url(
                    add_query_arg(
                        [
                            'page'       => 'torna-manage-flats',
                            'flat_id'    => $selected_flat,
                            'verify_doc' => $doc->document_id,
                        ],
                        admin_url( 'admin.php' )
                    ),
                    'torna_verify_doc_' . $doc->document_id
                );
    
                echo '<a href="' . esc_url( $verify_url ) . '" 
                        class="torna-btn-primary torna-btn-small">
                        Verify
                      </a>';
    
            } else {
    
                $unverify_url = wp_nonce_url(
                    add_query_arg(
                        [
                            'page'         => 'torna-manage-flats',
                            'flat_id'      => $selected_flat,
                            'unverify_doc' => $doc->document_id,
                        ],
                        admin_url( 'admin.php' )
                    ),
                    'torna_unverify_doc_' . $doc->document_id
                );
    
                echo '<a href="' . esc_url( $unverify_url ) . '" 
                        class="torna-btn-danger torna-btn-small">
                        Unverify
                      </a>';
            }
    
            echo '</div>';
    
            echo '</td>';
    
            echo '</tr>';
        }
    
        echo '</tbody></table>';
    
    } else {
    
        echo '<div class="torna-empty-state">
                <div class="torna-empty-title">No Documents Uploaded</div>
              </div>';
    }
    
    echo '</div>';



    /* =====================================================
       FLAT NOTICES
    ===================================================== */

    $flat_notices = $wpdb->get_results(
        $wpdb->prepare(
            "SELECT notice_id, title, severity, is_active, created_at
             FROM $notices
             WHERE flat_id = %d
             ORDER BY created_at DESC",
            $selected_flat
        )
    );

    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Flat Notices</div>';

    if ( $flat_notices ) {

        echo '<table class="widefat striped">';
        echo '<thead><tr>
                <th>Title</th>
                <th>Severity</th>
                <th>Status</th>
                <th>Date</th>
              </tr></thead><tbody>';

        foreach ( $flat_notices as $n ) {

            $severity_class =
                $n->severity === 'important' ? 'torna-status-overdue' :
                ($n->severity === 'warning' ? 'torna-status-partially_paid' :
                'torna-status-published');

            echo '<tr>';
            echo '<td><strong>' . esc_html($n->title) . '</strong></td>';
            echo '<td><span class="torna-bill-status ' . $severity_class . '">' .
                    esc_html( ucfirst($n->severity) ) .
                 '</span></td>';
            echo '<td>' . ($n->is_active
                ? '<span class="torna-bill-status torna-status-paid">Active</span>'
                : '<span class="torna-bill-status torna-status-generated">Inactive</span>'
              ) . '</td>';
            echo '<td>' . esc_html(date('d M Y',strtotime($n->created_at))) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

    } else {

        echo '<div class="torna-empty-state">
                <div class="torna-empty-title">No Notices Created</div>
              </div>';
    }

    echo '</div>';

    /* =====================================================
       ADD NOTICE
    ===================================================== */

    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Add Notice</div>';

    echo '<form method="post">';
    wp_nonce_field( 'torna_add_flat_notice_nonce' );
    echo '<input type="hidden" name="flat_id" value="' . esc_attr($selected_flat) . '">';

    echo '<div class="torna-form-grid">';

    echo '<div class="torna-field">';
    echo '<label>Title</label>';
    echo '<input type="text" name="title" required>';
    echo '</div>';

    echo '<div class="torna-field torna-field-full">';
    echo '<label>Message</label>';
    echo '<textarea name="message" rows="4" required></textarea>';
    echo '</div>';

    echo '<div class="torna-field">';
    echo '<label>Severity</label>';
    echo '<select name="severity">
            <option value="info">Info</option>
            <option value="warning">Warning</option>
            <option value="important">Important</option>
          </select>';
    echo '</div>';

    echo '</div>';

    echo '<div class="torna-form-actions">';
    echo '<button class="torna-btn-primary torna-btn-large"
            name="torna_add_flat_notice">
            Publish Notice
          </button>';
    echo '</div>';

    echo '</form>';
    echo '</div>';

    echo '</div>';
}

/**
 * Handle Owner Activation
 */
function torna_handle_owner_activation() {

    if ( ! isset($_GET['torna_activate_owner']) ) {
        return;
    }

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    $owner_id = absint( $_GET['torna_activate_owner'] );

    if ( ! isset($_GET['_wpnonce']) || 
         ! wp_verify_nonce( $_GET['_wpnonce'], 'torna_activate_owner_' . $owner_id ) ) {
        wp_die( 'Security check failed.' );
    }

    global $wpdb;

    $owners = $wpdb->prefix . 'torna_owners';
    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';

    // Fetch owner
    $owner = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $owners WHERE owner_id = %d",
            $owner_id
        )
    );

    if ( ! $owner ) {
        wp_die( 'Owner not found.' );
    }

    // Must have linked WP user
    if ( empty( $owner->wp_user_id ) ) {
        wp_die( 'Owner not linked to WordPress user.' );
    }

    // Must have active flat
$active_flats = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(*) 
         FROM $ownerships 
         WHERE owner_id = %d
         AND is_active = 1
         AND end_date IS NULL",
        $owner_id
    )
);

if ( intval( $active_flats ) <= 0 ) {
    wp_die( 'Owner has no active flat assignment.' );
}

    // Activate owner
    $wpdb->update(
        $owners,
        [ 'is_active' => 1 ],
        [ 'owner_id'  => $owner_id ],
        [ '%d' ],
        [ '%d' ]
    );

    // Upgrade role to torna_owner
    $user = get_user_by( 'ID', $owner->wp_user_id );
    if ( $user ) {
        $user->set_role( 'torna_owner' );
    }

    wp_redirect( admin_url( 'admin.php?page=torna-owners' ) );
    exit;
}

add_action( 'admin_init', 'torna_handle_owner_activation' );

/**
 * Handle Owner Deactivation
 */
function torna_handle_owner_deactivation() {

    if ( ! isset($_GET['torna_deactivate_owner']) ) {
        return;
    }

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    $owner_id = absint( $_GET['torna_deactivate_owner'] );

    if ( ! isset($_GET['_wpnonce']) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'torna_deactivate_owner_' . $owner_id ) ) {
        wp_die( 'Security check failed.' );
    }

    global $wpdb;

    $owners = $wpdb->prefix . 'torna_owners';

    $owner = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $owners WHERE owner_id = %d",
            $owner_id
        )
    );

    if ( ! $owner ) {
        wp_die( 'Owner not found.' );
    }

    // Set inactive
    $wpdb->update(
        $owners,
        [ 'is_active' => 0 ],
        [ 'owner_id'  => $owner_id ],
        [ '%d' ],
        [ '%d' ]
    );

    // Downgrade role if linked
    if ( ! empty( $owner->wp_user_id ) ) {
        $user = get_user_by( 'ID', $owner->wp_user_id );
        if ( $user ) {
            $user->set_role( 'subscriber' );
        }
    }

    wp_redirect( admin_url( 'admin.php?page=torna-owners' ) );
    exit;
}
add_action( 'admin_init', 'torna_handle_owner_deactivation' );

add_action( 'admin_init', 'torna_handle_document_verification' );

function torna_handle_document_verification() {

    if ( ! isset( $_GET['verify_doc'] ) && ! isset( $_GET['unverify_doc'] ) ) {
        return;
    }

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $documents_table = $wpdb->prefix . 'torna_owner_documents';

    $doc_id = intval(
        $_GET['verify_doc'] ?? $_GET['unverify_doc']
    );

    $is_verify = isset( $_GET['verify_doc'] );

    $nonce_key = $is_verify
        ? 'torna_verify_doc_' . $doc_id
        : 'torna_unverify_doc_' . $doc_id;

    if ( ! isset( $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], $nonce_key )
    ) {
        wp_die( 'Security check failed.' );
    }

    $wpdb->update(
        $documents_table,
        [ 'is_verified' => $is_verify ? 1 : 0 ],
        [ 'document_id' => $doc_id ],
        [ '%d' ],
        [ '%d' ]
    );

    wp_safe_redirect(
        admin_url(
            'admin.php?page=torna-manage-flats&flat_id=' . intval($_GET['flat_id'])
        )
    );
    exit;
}


function torna_admin_owners_overview_page() {

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $owners     = $wpdb->prefix . 'torna_owners';
    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';
    $users      = $wpdb->users;

    $rows = $wpdb->get_results(
        "
        SELECT 
            o.owner_id,
            o.owner_name,
            o.owner_type,
            o.email AS owner_email,
            o.is_active AS owner_active,
            u.user_login,
            u.user_email,
            COUNT(DISTINCT ow.flat_id) AS active_flat_count
        FROM $owners o
        LEFT JOIN $users u 
               ON u.ID = o.wp_user_id
        LEFT JOIN $ownerships ow
               ON ow.owner_id = o.owner_id
              AND ow.is_active = 1
              AND ow.end_date IS NULL
        GROUP BY o.owner_id
        ORDER BY o.owner_name ASC
        "
    );
    
    /* ==========================
       ADD OWNER HANDLER
    ========================== */
    if ( isset($_POST['torna_add_owner']) ) {
    
        check_admin_referer('torna_add_owner_nonce');
    
        $name   = sanitize_text_field($_POST['owner_name']);
        $email  = strtolower(trim(sanitize_email($_POST['email'])));
        $mobile = sanitize_text_field($_POST['mobile']);
    
        if ( empty($name) || empty($email) ) {
    
            echo '<div class="notice notice-error"><p>Name and Email are required.</p></div>';
    
        } elseif ( ! is_email($email) ) {
    
            echo '<div class="notice notice-error"><p>Invalid email address.</p></div>';
    
        } else {
    
            // Check existing owner by email
            $exists = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT owner_id FROM $owners WHERE LOWER(email) = %s LIMIT 1",
                    $email
                )
            );
    
            if ( $exists ) {
    
                echo '<div class="notice notice-warning"><p>Owner already exists with this email.</p></div>';
    
            } else {
    
                $inserted = $wpdb->insert(
                    $owners,
                    [
                        'owner_name' => $name,
                        'owner_type' => 'individual',
                        'email'      => $email,
                        'mobile'     => $mobile,
                        'is_active'  => 1
                    ],
                    [ '%s','%s','%s','%s','%d' ]
                );
    
                if ( $inserted ) {
    
                    echo '<div class="torna-success-card">
                            <div class="torna-success-title">Owner Added</div>
                            <div class="torna-success-sub">
                                Owner created successfully. You can now invite them to register.
                            </div>
                          </div>';
    
                } else {
    
                    echo '<div class="notice notice-error"><p>Failed to add owner.</p></div>';
                }
            }
        }
    }

    /* Metrics */
    $total_owners = count( $rows );
    $active_owners = 0;
    $total_flats_linked = 0;

    foreach ( $rows as $r ) {
        if ( $r->owner_active ) {
            $active_owners++;
        }
        $total_flats_linked += intval( $r->active_flat_count );
    }

    echo '<div class="torna-app-shell">';

    /* ==========================
       HEADER
    ========================== */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Owners</h1>';
            echo '<p class="torna-page-sub">
                    Manage society owners and their flat associations
                  </p>';
        echo '</div>';
    echo '</div>';

    torna_render_setup_tabs();
    
    /* ==========================
       ADD OWNER UI
    ========================== */
    
    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Add Owner</div>';
    
    echo '<form method="post">';
    wp_nonce_field('torna_add_owner_nonce');
    
    echo '<div class="torna-form-grid">';
    
    echo '<div class="torna-field">';
    echo '<label>Owner Name</label>';
    echo '<input type="text" name="owner_name" required>';
    echo '</div>';
    
    echo '<div class="torna-field">';
    echo '<label>Email Address</label>';
    echo '<input type="email" name="email" required>';
    echo '</div>';
    
    echo '<div class="torna-field">';
    echo '<label>Mobile Number</label>';
    echo '<input type="text" name="mobile">';
    echo '</div>';
    
    echo '</div>';
    
    echo '<div class="torna-form-actions">';
    echo '<button type="submit"
            name="torna_add_owner"
            class="torna-btn-primary torna-btn-large">
            Add Owner
          </button>';
    echo '</div>';
    
    echo '</form>';
    echo '</div>';

    /* ==========================
       METRICS
    ========================== */

    echo '<div class="torna-metric-grid">';

        echo '<div class="torna-metric-card">';
            echo '<div class="torna-metric-label">Total Owners</div>';
            echo '<div class="torna-metric-value">' . $total_owners . '</div>';
        echo '</div>';

        echo '<div class="torna-metric-card torna-metric-success">';
            echo '<div class="torna-metric-label">Active Owners</div>';
            echo '<div class="torna-metric-value">' . $active_owners . '</div>';
        echo '</div>';

        echo '<div class="torna-metric-card">';
            echo '<div class="torna-metric-label">Active Flat Links</div>';
            echo '<div class="torna-metric-value">' . $total_flats_linked . '</div>';
        echo '</div>';

    echo '</div>';

    /* ==========================
       TABLE
    ========================== */

    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>Owner</th>
                <th>WP User</th>
                <th>Type</th>
                <th>Active Flats</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
          </thead><tbody>';

    if ( $rows ) {

        foreach ( $rows as $row ) {

            if ( $row->owner_active ) {
            
                $status_badge = '<span class="torna-bill-status torna-status-paid">
                                    Active
                                 </span>';
            
                // Show deactivate button
                $deactivate_url = wp_nonce_url(
                    add_query_arg(
                        [
                            'page' => 'torna-owners',
                            'torna_deactivate_owner' => $row->owner_id,
                        ],
                        admin_url( 'admin.php' )
                    ),
                    'torna_deactivate_owner_' . $row->owner_id
                );
            
                $status_badge .= '<br>
                    <a href="' . esc_url( $deactivate_url ) . '" 
                       class="torna-btn-danger torna-btn-small"
                       style="margin-top:6px; display:inline-block;">
                        Deactivate
                    </a>';
            
            } else {
            
                $status_badge = '<span class="torna-bill-status torna-status-overdue">
                                    Inactive
                                 </span>';
            
                if (
                    ! empty( $row->user_login ) &&
                    intval( $row->active_flat_count ) > 0
                ) {
            
                    $activate_url = wp_nonce_url(
                        add_query_arg(
                            [
                                'page' => 'torna-owners',
                                'torna_activate_owner' => $row->owner_id,
                            ],
                            admin_url( 'admin.php' )
                        ),
                        'torna_activate_owner_' . $row->owner_id
                    );
            
                    $status_badge .= '<br>
                        <a href="' . esc_url( $activate_url ) . '" 
                           class="torna-btn-primary torna-btn-small"
                           style="margin-top:6px; display:inline-block;">
                            Activate
                        </a>';
                }
            }


            $log_url = add_query_arg(
                [
                    'page'     => 'torna-owner-history',
                    'owner_id' => $row->owner_id,
                ],
                admin_url( 'admin.php' )
            );

            echo '<tr>';

            echo '<td data-label="Owner">
                    <strong>' . esc_html( $row->owner_name ) . '</strong>
                  </td>';

            echo '<td data-label="WP User">' .
                (
                    $row->user_login
                    ? esc_html( $row->user_login )
                        . '<br><small>' . esc_html( $row->user_email ) . '</small>'
                    : '—'
                ) .
            '</td>';

            echo '<td data-label="Type">' .
                    esc_html( ucfirst( $row->owner_type ) ) .
                 '</td>';

            echo '<td data-label="Active Flats">' .
                    intval( $row->active_flat_count ) .
                 '</td>';

            echo '<td data-label="Status">' .
                    $status_badge .
                 '</td>';

            echo '<td data-label="Action">';

            /* View Log */
            echo '<a href="' . esc_url( $log_url ) . '" 
                   class="torna-btn-utility torna-btn-small"
                   style="margin-bottom:6px; display:inline-block;">
                    View Log
                  </a>';
            
            /* ==========================
               INVITE BUTTON
            ========================== */
            
            if ( empty( $row->user_login ) && ! empty( $row->owner_email ) ) {
            
                $invite_url = add_query_arg(
                    [
                        'email' => urlencode( $row->owner_email )
                    ],
                    home_url('/torna-register/')
                );
            
                echo '<br>
                      <a href="' . esc_url( $invite_url ) . '" 
                         class="torna-btn-primary torna-btn-small"
                         style="margin-top:6px; display:inline-block;">
                         Invite
                      </a>';
            }
            
            echo '</td>';

            echo '</tr>';
        }

    } else {

        echo '<tr>
                <td colspan="6">
                    <div class="torna-empty-state">
                        <div class="torna-empty-title">No Owners Found</div>
                        <div class="torna-empty-sub">
                            No owner records are currently available.
                        </div>
                    </div>
                </td>
              </tr>';
    }

    echo '</tbody></table>';

    echo '</div>'; // app shell
}

function torna_admin_owner_assign_page() {
    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }
    
    global $wpdb;

    $owners     = $wpdb->prefix . 'torna_owners';
    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';
    $flats      = $wpdb->prefix . 'torna_flats';

    /* ---------------------------
     * HANDLE SUBMISSION
     * --------------------------- */
    if ( isset( $_POST['torna_assign_owner'] ) ) {
        
        check_admin_referer( 'torna_assign_owner_nonce' );
        
        $owner_id = intval( $_POST['owner_id'] ?? 0 );
        $flat_ids = array_map( 'intval', $_POST['flat_ids'] ?? [] );
        
        $possession_date = isset( $_POST['possession_date'] )
            ? sanitize_text_field( $_POST['possession_date'] )
            : current_time( 'Y-m-d' );
        
        $billing_start_date = isset( $_POST['billing_start_date'] )
            ? sanitize_text_field( $_POST['billing_start_date'] )
            : $possession_date;
        
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $possession_date ) ) {
            $possession_date = current_time( 'Y-m-d' );
        }
        
        if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $billing_start_date ) ) {
            $billing_start_date = $possession_date;
        }
        
        if ( ! $owner_id || empty( $flat_ids ) ) {
        
            echo '<div class="notice notice-error">
                    <p>Owner and at least one flat are required.</p>
                  </div>';
        
        } else {
        
            // Validate owner exists
            $owner = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT owner_id FROM $owners WHERE owner_id = %d",
                    $owner_id
                )
            );
        
            if ( ! $owner ) {
        
                echo '<div class="notice notice-error">
                        <p>Invalid owner selected.</p>
                      </div>';
        
            } else {
        
                foreach ( $flat_ids as $flat_id ) {
        
                    $result = torna_assign_flat_to_owner_core_by_owner(
                        $owner_id,
                        $flat_id,
                        $possession_date,
                        $billing_start_date
                    );
        
                    if ( is_wp_error( $result ) ) {
                        echo '<div class="notice notice-error"><p>' .
                             esc_html( $result->get_error_message() ) .
                             '</p></div>';
                        return;
                    }
                }
        
                echo '<div class="notice notice-success">
                        <p>Ownership assigned successfully.</p>
                      </div>';
            }
        }

    //  check_admin_referer( 'torna_assign_owner_nonce' );

    //     $wp_user_id = intval( $_POST['wp_user_id'] ?? 0 );
    //     $owner_id = intval( $_POST['owner_id'] ?? 0 );
    //     $flat_ids   = array_map( 'intval', $_POST['flat_ids'] ?? [] );
    //     $possession_date = isset( $_POST['possession_date'] )
    //         ? sanitize_text_field( $_POST['possession_date'] )
    //         : current_time( 'Y-m-d' );
    //     $previous_end_date = date(
    //         'Y-m-d',
    //         strtotime( $possession_date . ' -1 day' )
    //     );
        
    //     $billing_start_date = isset( $_POST['billing_start_date'] )
    //         ? sanitize_text_field( $_POST['billing_start_date'] )
    //         : $possession_date;
        
    //     if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $billing_start_date ) ) {
    //         $billing_start_date = $possession_date;
    //     }
        
    //     if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $possession_date ) ) {
    //         $possession_date = current_time( 'Y-m-d' );
    //     }

    //     if ( ! $owner_id || empty( $flat_ids ) ) {
    //         echo '<div class="notice notice-error"><p>User and at least one flat are required.</p></div>';
    //     } else {

    //         // Get or create owner
    //         /* Owner already selected — fetch wp_user_id if exists */
    //         $owner = $wpdb->get_row(
    //             $wpdb->prepare(
    //                 "SELECT wp_user_id FROM $owners WHERE owner_id = %d",
    //                 $owner_id
    //             )
    //         );
            
    //         $wp_user_id = $owner ? intval($owner->wp_user_id) : 0;

    //         if ( ! $owner_id ) {
    //             $user = get_userdata( $wp_user_id );

    //             $wpdb->insert(
    //                 $owners,
    //                 [
    //                     'owner_name' => $user->display_name,
    //                     'owner_type' => 'individual',
    //                     'wp_user_id' => $wp_user_id,
    //                     'is_active'  => 1,
    //                 ],
    //                 [ '%s', '%s', '%d', '%d' ]
    //             );

    //             $owner_id = $wpdb->insert_id;
    //         }
            
            
            
    //         // loop updated to support bulk upload
            
    //         foreach ( $flat_ids as $flat_id ) {

    //             $result = torna_assign_flat_to_owner_core_by_owner(
    //                 $owner_id,
    //                 $flat_id,
    //                 $possession_date,
    //                 $billing_start_date
    //             );
            
    //             if ( is_wp_error( $result ) ) {
    //                 echo '<div class="notice notice-error"><p>' .
    //                      esc_html( $result->get_error_message() ) .
    //                      '</p></div>';
    //                 return;
    //             }
    //         }


    //         echo '<div class="notice notice-success"><p>Ownership assigned successfully.</p></div>';
    //     }
    }

    /* ---------------------------
     * DATA FOR UI
     * --------------------------- */

    // WP users
    $wp_users = get_users( [ 'orderby' => 'user_login' ] );

    // Available flats
    $flats_data = $wpdb->get_results(
        "
        SELECT 
            f.flat_id,
            f.flat_number,
            f.floor_number,
            f.flat_type,
            o.owner_name
        FROM {$wpdb->prefix}torna_flats f
        LEFT JOIN {$wpdb->prefix}torna_flat_ownerships ow
            ON ow.flat_id = f.flat_id
            AND ow.is_active = 1
            AND ow.end_date IS NULL
        LEFT JOIN {$wpdb->prefix}torna_owners o
            ON o.owner_id = ow.owner_id
        WHERE f.is_active = 1
        ORDER BY f.floor_number, CAST(f.flat_number AS UNSIGNED)
        "
    );
    $flats_by_floor = [];
    
    foreach ( $flats_data as $flat ) {
        $flats_by_floor[ $flat->floor_number ][] = $flat;
    }

    echo '<div class="torna-app-shell">';
    
    /* ==========================
       HEADER
    ========================== */
    
    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Assign Owner</h1>';
            echo '<p class="torna-page-sub">
                    Assign flats to a user and update ownership timeline
                  </p>';
        echo '</div>';
    echo '</div>';
    
    torna_render_setup_tabs();
    
    /* SUCCESS / ERROR FEEDBACK already echoed above */
    
    echo '<form method="post">';
    wp_nonce_field( 'torna_assign_owner_nonce' );
    
    echo '<div class="torna-form-card">';
    
    /* OWNER SELECTION */
    echo '<div class="torna-section-title">Owner Selection</div>';

    echo '<div class="torna-form-grid">';
    
    echo '<div class="torna-field">';
    echo '<label>Select Owner</label>';
    echo '<select name="owner_id" required>';
    echo '<option value="">Select Owner</option>';
    
    /**
     * Fetch owners with linked WP user
     * We show proper owner_name instead of login ID
     */
    $owner_rows = $wpdb->get_results(
        "
        SELECT 
            o.owner_id,
            o.owner_name,
            o.email,
            o.wp_user_id,
            u.user_email
        FROM {$wpdb->prefix}torna_owners o
        LEFT JOIN {$wpdb->users} u
               ON u.ID = o.wp_user_id
        ORDER BY o.owner_name ASC
        "
    );
    
    foreach ( $owner_rows as $owner_row ) {

        echo '<option value="' . esc_attr( $owner_row->owner_id ) . '">';
    
        echo esc_html( $owner_row->owner_name );
    
        if ( $owner_row->wp_user_id ) {
            echo ' (' . esc_html( $owner_row->user_email ) . ')';
        } else {
            echo ' (Not Registered)';
        }
    
        echo '</option>';
    }
    
    echo '</select>';
    echo '</div>';
    
    echo '</div>';
    
    /* TIMELINE */
    echo '<div class="torna-section-title">Ownership & Billing Timeline</div>';
    
    echo '<div class="torna-form-grid">';
    
    echo '<div class="torna-field">';
        echo '<label>Possession Date</label>';
        echo '<input type="date"
                      name="possession_date"
                      value="' . esc_attr( date('Y-m-d') ) . '"
                      required>';
    echo '</div>';
    
    echo '<div class="torna-field">';
        echo '<label>Billing Start Date</label>';
        echo '<input type="date"
                      name="billing_start_date"
                      value="' . esc_attr( date('Y-m-d') ) . '"
                      required>';
    echo '</div>';
    
    echo '</div>';
    
    /* FLAT ASSIGNMENT */
    echo '<div class="torna-section-title">Assign Flats</div>';
    
    echo '<div class="torna-floor-grid">';
    
    foreach ( $flats_by_floor as $floor => $flats ) {
    
        echo '<div class="torna-floor-card">';
        echo '<div class="torna-floor-title">Floor ' . esc_html( $floor ) . '</div>';
    
        foreach ( $flats as $f ) {
    
            $is_refugee = ( $f->flat_type === 'refugee' );
            $disabled   = $is_refugee ? 'disabled' : '';
            $class      = $is_refugee ? 'torna-flat-refugee' : '';
    
            echo '<label class="torna-flat-option ' . esc_attr($class) . '">';
    
            echo '<input type="checkbox"
                         name="flat_ids[]"
                         value="' . esc_attr( $f->flat_id ) . '"
                         ' . $disabled . '>';
    
            echo '<span class="torna-flat-label">';
                echo 'Flat ' . esc_html( $f->flat_number );
    
                if ( $is_refugee ) {
                    echo ' <em>(Refugee)</em>';
                } elseif ( $f->owner_name ) {
                    echo '<small>Current owner: ' 
                        . esc_html( $f->owner_name ) 
                        . '</small>';
                } else {
                    echo ' <em>(Unassigned)</em>';
                }
    
            echo '</span>';
    
            echo '</label>';
        }
    
        echo '</div>';
    }
    
    echo '</div>';
    
    /* WARNING */
    echo '<div class="torna-warning-box">';
        echo '<strong>Important:</strong><br>
              Assigning a flat will close any previous ownership
              and permanently record the history.';
    echo '</div>';
    
    echo '<div class="torna-form-actions">';
    echo '<button type="submit"
            name="torna_assign_owner"
            class="torna-btn-primary torna-btn-large">
            Confirm Ownership Assignment
          </button>';
    echo '</div>';
    
    echo '</div>'; // form card
    echo '</form>';
    
    echo '</div>'; // app shell

}

function torna_assign_flat_to_owner_core( $wp_user_id, $flat_id, $possession_date, $billing_start_date ) {

    global $wpdb;

    $owners     = $wpdb->prefix . 'torna_owners';
    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';
    $flats      = $wpdb->prefix . 'torna_flats';

    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $possession_date ) ) {
        return new WP_Error( 'invalid_date', 'Invalid possession date.' );
    }

    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $billing_start_date ) ) {
        $billing_start_date = $possession_date;
    }

    $previous_end_date = date(
        'Y-m-d',
        strtotime( $possession_date . ' -1 day' )
    );

    /* Get or create owner */
    $owner_id = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT owner_id FROM $owners WHERE wp_user_id = %d",
            $wp_user_id
        )
    );

    if ( ! $owner_id ) {

        $user = get_userdata( $wp_user_id );
        if ( ! $user ) {
            return new WP_Error( 'invalid_user', 'WP user not found.' );
        }

        $wpdb->insert(
            $owners,
            [
                'owner_name' => $user->display_name,
                'owner_type' => 'individual',
                'wp_user_id' => $wp_user_id,
                'is_active'  => 1,
            ],
            [ '%s', '%s', '%d', '%d' ]
        );

        $owner_id = $wpdb->insert_id;
    }

    /* Close previous ownership */
    $wpdb->update(
        $ownerships,
        [
            'end_date'  => $previous_end_date,
            'is_active' => 0,
        ],
        [
            'flat_id'   => $flat_id,
            'is_active' => 1,
        ],
        [ '%s', '%d' ],
        [ '%d', '%d' ]
    );

    /* Insert new ownership */
    $inserted = $wpdb->insert(
        $ownerships,
        [
            'owner_id'        => $owner_id,
            'flat_id'         => $flat_id,
            'possession_date' => $possession_date,
            'is_active'       => 1,
        ],
        [ '%d', '%d', '%s', '%d' ]
    );

    if ( ! $inserted ) {
        return new WP_Error( 'insert_failed', 'Ownership insert failed.' );
    }

    /* Sync owner integrity */
    torna_sync_owner_integrity( $owner_id );

    /* Update billing date */
    $wpdb->update(
        $flats,
        [ 'society_billing_start_date' => $billing_start_date ],
        [ 'flat_id' => $flat_id ],
        [ '%s' ],
        [ '%d' ]
    );

    return true;
}

function torna_assign_flat_to_owner_core_by_owner( $owner_id, $flat_id, $possession_date, $billing_start_date ) {

    global $wpdb;

    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';
    $flats      = $wpdb->prefix . 'torna_flats';

    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $possession_date ) ) {
        return new WP_Error( 'invalid_date', 'Invalid possession date.' );
    }

    if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $billing_start_date ) ) {
        $billing_start_date = $possession_date;
    }

    $previous_end_date = date(
        'Y-m-d',
        strtotime( $possession_date . ' -1 day' )
    );

    /* Close previous ownership */
    $wpdb->update(
        $ownerships,
        [
            'end_date'  => $previous_end_date,
            'is_active' => 0,
        ],
        [
            'flat_id'   => $flat_id,
            'is_active' => 1,
        ],
        [ '%s', '%d' ],
        [ '%d', '%d' ]
    );

    /* Insert new ownership */
    $inserted = $wpdb->insert(
        $ownerships,
        [
            'owner_id'        => $owner_id,
            'flat_id'         => $flat_id,
            'possession_date' => $possession_date,
            'is_active'       => 1,
        ],
        [ '%d', '%d', '%s', '%d' ]
    );

    if ( ! $inserted ) {
        return new WP_Error( 'insert_failed', 'Ownership insert failed.' );
    }

    /* Sync integrity */
    torna_sync_owner_integrity( $owner_id );

    /* Update billing */
    $wpdb->update(
        $flats,
        [ 'society_billing_start_date' => $billing_start_date ],
        [ 'flat_id' => $flat_id ],
        [ '%s' ],
        [ '%d' ]
    );

    return true;
}

/**
 * Ensure Owner Integrity After Ownership Change
 */
function torna_sync_owner_integrity( $owner_id ) {

    global $wpdb;

    $owners     = $wpdb->prefix . 'torna_owners';
    $ownerships = $wpdb->prefix . 'torna_flat_ownerships';

    // Count active flats
    $active_count = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT COUNT(*) 
             FROM $ownerships
             WHERE owner_id = %d
             AND is_active = 1
             AND end_date IS NULL",
            $owner_id
        )
    );

    $active_count = intval( $active_count );

    $owner = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT wp_user_id, is_active 
             FROM $owners 
             WHERE owner_id = %d",
            $owner_id
        )
    );

    if ( ! $owner ) {
        return;
    }

    // If no active flats → deactivate owner
    if ( $active_count === 0 && intval( $owner->is_active ) === 1 ) {

        $wpdb->update(
            $owners,
            [ 'is_active' => 0 ],
            [ 'owner_id'  => $owner_id ],
            [ '%d' ],
            [ '%d' ]
        );

        if ( ! empty( $owner->wp_user_id ) ) {
            $user = get_user_by( 'ID', $owner->wp_user_id );
            if ( $user ) {
                $user->set_role( 'subscriber' );
            }
        }
    }
}

function torna_admin_owner_history_page() {

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $owner_id = intval( $_GET['owner_id'] ?? 0 );

    if ( ! $owner_id ) {
        wp_die( 'Invalid owner.' );
    }

    $owners_table      = $wpdb->prefix . 'torna_owners';
    $ownerships_table  = $wpdb->prefix . 'torna_flat_ownerships';
    $flats_table       = $wpdb->prefix . 'torna_flats';
    $profiles_table    = $wpdb->prefix . 'torna_owner_profiles';

    $owner = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $owners_table WHERE owner_id = %d",
            $owner_id
        )
    );

    if ( ! $owner ) {
        wp_die( 'Owner not found.' );
    }

    echo '<div class="torna-app-shell">';

    /* ==========================
       HEADER
    ========================== */

    echo '<div class="torna-page-header">';
    echo '<div class="torna-page-title">';
    echo '<h1>Owner Overview</h1>';
    echo '<p class="torna-page-sub">' . esc_html( $owner->owner_name ) . '</p>';
    echo '</div>';
    echo '</div>';

    torna_render_setup_tabs();

    /* ==========================
       PROFILE DETAILS (MASTER + STAGING)
    ========================== */
    
    $latest_profile = null;
    
    if ( $owner->wp_user_id ) {
        $latest_profile = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT *
                 FROM $profiles_table
                 WHERE wp_user_id = %d
                 ORDER BY submitted_on DESC
                 LIMIT 1",
                $owner->wp_user_id
            )
        );
    }
    
    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Profile Details</div>';
    
    echo '<div style="display:flex; gap:20px; align-items:flex-start;">';
    
    /* ==========================
       PROFILE IMAGE (Approved or Requested)
    ========================== */
    
    $profile_image_id = null;
    
    if ( $latest_profile && $latest_profile->profile_image_id ) {
        $profile_image_id = $latest_profile->profile_image_id;
    }
    
    if ( $profile_image_id ) {
        echo wp_get_attachment_image(
            $profile_image_id,
            [150,150],
            false,
            [
                'style' => '
                    width:150px;
                    height:150px;
                    border-radius:50%;
                    object-fit:cover;
                    border:3px solid #e5e5e5;
                '
            ]
        );
    }
    
    echo '<div>';
    
    /* ==========================
       MASTER DATA (ALWAYS SHOW)
    ========================== */
    
    echo '<p><strong>Email:</strong> ' . esc_html( $owner->email ?: '—' ) . '</p>';
    echo '<p><strong>Mobile:</strong> ' . esc_html( $owner->mobile ?: '—' ) . '</p>';
    echo '<p><strong>Owner Type:</strong> ' . esc_html( ucfirst( $owner->owner_type ) ) . '</p>';
    echo '<p><strong>Status:</strong> ' . ( $owner->is_active
            ? '<span class="torna-bill-status torna-status-paid">Active</span>'
            : '<span class="torna-bill-status torna-status-overdue">Inactive</span>'
        ) . '</p>';
    
    /* ==========================
       STAGING DATA (IF EXISTS)
    ========================== */
    
    if ( $latest_profile ) {
    
        echo '<hr style="margin:12px 0;">';
        echo '<p><strong>Latest Submission:</strong></p>';
    
        echo '<p><strong>Requested Mobile:</strong> ' . esc_html( $latest_profile->mobile ?: '—' ) . '</p>';
        echo '<p><strong>Requested Possession Date:</strong> ' . esc_html( $latest_profile->possession_date ?: '—' ) . '</p>';
        echo '<p><strong>Requested Occupancy:</strong> ' . esc_html(
            ucfirst( str_replace('_',' ', $latest_profile->occupancy_status ?: '' ) )
        ) . '</p>';
    
        echo '<p><strong>Submission Status:</strong> ' .
            esc_html( ucfirst( $latest_profile->status ) ) .
        '</p>';
    
        /* Approve / Reject only if pending */
    
        if ( $latest_profile->status === 'pending' ) {
    
            $approve_url = wp_nonce_url(
                add_query_arg(
                    [
                        'page'       => 'torna-owner-history',
                        'owner_id'   => $owner_id,
                        'approve_profile' => $latest_profile->id,
                    ],
                    admin_url( 'admin.php' )
                ),
                'torna_approve_profile_' . $latest_profile->id
            );
    
            $reject_url = wp_nonce_url(
                add_query_arg(
                    [
                        'page'       => 'torna-owner-history',
                        'owner_id'   => $owner_id,
                        'reject_profile' => $latest_profile->id,
                    ],
                    admin_url( 'admin.php' )
                ),
                'torna_reject_profile_' . $latest_profile->id
            );
    
            echo '<div style="margin-top:12px;">';
            echo '<a href="' . esc_url( $approve_url ) . '" 
                    class="torna-btn-primary torna-btn-small"
                    style="margin-right:10px;">
                    Approve
                  </a>';
    
            echo '<a href="' . esc_url( $reject_url ) . '" 
                    class="torna-btn-danger torna-btn-small">
                    Reject
                  </a>';
            echo '</div>';
        }
    }
    
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
        
    

    /* ==========================
       OWNERSHIP HISTORY
    ========================== */

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT f.flat_number, ow.possession_date, ow.end_date, ow.is_active
            FROM $ownerships_table ow
            JOIN $flats_table f ON f.flat_id = ow.flat_id
            WHERE ow.owner_id = %d
            ORDER BY ow.possession_date DESC
            ",
            $owner_id
        )
    );

    echo '<div class="torna-form-card">';
    echo '<div class="torna-section-title">Ownership History</div>';

    if ( $rows ) {

        echo '<table class="widefat striped">';
        echo '<thead><tr>
                <th>Flat</th>
                <th>Possession Date</th>
                <th>End Date</th>
                <th>Status</th>
              </tr></thead><tbody>';

        foreach ( $rows as $r ) {

            echo '<tr>';
            echo '<td><strong>Flat ' . esc_html( $r->flat_number ) . '</strong></td>';
            echo '<td>' . esc_html( date( 'd M Y', strtotime( $r->possession_date ) ) ) . '</td>';
            echo '<td>' . ( $r->end_date
                ? esc_html( date( 'd M Y', strtotime( $r->end_date ) ) )
                : '—'
            ) . '</td>';
            echo '<td>' . ( $r->is_active
                ? '<span class="torna-bill-status torna-status-paid">Active</span>'
                : '<span class="torna-bill-status torna-status-generated">Closed</span>'
            ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';

    } else {

        echo '<div class="torna-empty-state">
                <div class="torna-empty-title">No Ownership History</div>
              </div>';
    }

    echo '</div>';

    echo '</div>';
}

add_action( 'admin_init', 'torna_handle_profile_approval_actions' );

function torna_handle_profile_approval_actions() {

    if ( ! isset( $_GET['approve_profile'] ) ) {
        return;
    }

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $profile_id = intval( $_GET['approve_profile'] );

    $profiles_table   = $wpdb->prefix . 'torna_owner_profiles';
    $owners_table     = $wpdb->prefix . 'torna_owners';
    $ownerships_table = $wpdb->prefix . 'torna_flat_ownerships';
    $flats_table      = $wpdb->prefix . 'torna_flats';

    $profile = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $profiles_table WHERE id = %d",
            $profile_id
        )
    );

    if ( ! $profile ) {
        wp_die( 'Profile not found.' );
    }

    // Nonce check
    if ( ! wp_verify_nonce(
        $_GET['_wpnonce'],
        'torna_approve_profile_' . $profile_id
    ) ) {
        wp_die( 'Security check failed.' );
    }

    // Prevent re-approval
    if ( $profile->status !== 'pending' ) {
        wp_safe_redirect( wp_get_referer() );
        exit;
    }

    $wpdb->query( 'START TRANSACTION' );

    try {

        /* ==========================
           1️⃣ UPDATE MASTER OWNER
        ========================== */

        $wpdb->update(
            $owners_table,
            [
                'mobile' => $profile->mobile ?: null,
            ],
            [ 'wp_user_id' => $profile->wp_user_id ],
            [ '%s' ],
            [ '%d' ]
        );

        /* ==========================
           2️⃣ UPDATE OWNERSHIP DATA (if provided)
        ========================== */

        if ( $profile->possession_date ) {

            // Get active ownership for flat
            $active_ownership = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT ownership_id
                     FROM $ownerships_table
                     WHERE flat_id = %d
                     AND owner_id = (
                        SELECT owner_id FROM $owners_table WHERE wp_user_id = %d
                     )
                     AND is_active = 1
                     LIMIT 1",
                    $profile->flat_id,
                    $profile->wp_user_id
                )
            );

            if ( $active_ownership ) {

                $wpdb->update(
                    $ownerships_table,
                    [
                        'possession_date' => $profile->possession_date
                    ],
                    [ 'ownership_id' => $active_ownership->ownership_id ],
                    [ '%s' ],
                    [ '%d' ]
                );
            }
        }

        /* ==========================
           3️⃣ UPDATE FLAT OCCUPANCY (if provided)
        ========================== */

        if ( $profile->occupancy_status ) {

            $wpdb->update(
                $flats_table,
                [
                    'occupancy_status' => $profile->occupancy_status
                ],
                [ 'flat_id' => $profile->flat_id ],
                [ '%s' ],
                [ '%d' ]
            );
        }

        /* ==========================
           4️⃣ MARK PROFILE APPROVED
        ========================== */

        $wpdb->update(
            $profiles_table,
            [
                'status' => 'approved',
                'approved_on' => current_time( 'mysql' ),
            ],
            [ 'id' => $profile_id ],
            [ '%s','%s' ],
            [ '%d' ]
        );

        $wpdb->query( 'COMMIT' );

    } catch ( Exception $e ) {

        $wpdb->query( 'ROLLBACK' );
        wp_die( 'Approval failed.' );
    }

    wp_safe_redirect(
        add_query_arg(
            [
                'page'     => 'torna-owner-history',
                'owner_id' => intval( $_GET['owner_id'] )
            ],
            admin_url( 'admin.php' )
        )
    );
    exit;
}

function torna_admin_flat_history_page() {

    if ( ! torna_user_can( 'torna_manage_owners' ) ) {
        wp_die( 'You are not allowed to access this page.' );
    }

    global $wpdb;

    $flat_id = intval( $_GET['flat_id'] ?? 0 );

    echo '<div class="torna-app-shell">';

    /* ==========================
       HEADER
    ========================== */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>Flat Ownership History</h1>';
            echo '<p class="torna-page-sub">
                    View historical ownership timeline for a specific flat
                  </p>';
        echo '</div>';
    echo '</div>';

    torna_render_setup_tabs();

    /* ==========================
       FLAT SELECTOR
    ========================== */

    echo '<div class="torna-filter-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="torna-flat-history">';

    echo '<div class="torna-filter-grid">';

    echo '<div class="torna-filter-field">';
        echo '<label>Select Flat</label>';
        echo '<select name="flat_id" required>';
        echo '<option value="">Select Flat</option>';

        foreach ( torna_get_flat_options() as $flat ) {
            $sel = selected( $flat_id, $flat->flat_id, false );
            echo "<option value='{$flat->flat_id}' {$sel}>{$flat->flat_number}</option>";
        }

        echo '</select>';
    echo '</div>';

    echo '<div class="torna-filter-actions">';
        echo '<button type="submit" class="torna-btn-primary">
                View Ownership Log
              </button>';
    echo '</div>';

    echo '</div>';
    echo '</form>';
    echo '</div>';

    if ( ! $flat_id ) {
        echo '</div>';
        return;
    }

    /* ==========================
       FETCH HISTORY
    ========================== */

    $rows = $wpdb->get_results(
        $wpdb->prepare(
            "
            SELECT
                o.owner_name,
                ow.possession_date,
                ow.end_date,
                ow.is_active
            FROM {$wpdb->prefix}torna_flat_ownerships ow
            JOIN {$wpdb->prefix}torna_owners o ON o.owner_id = ow.owner_id
            WHERE ow.flat_id = %d
            ORDER BY ow.possession_date DESC
            ",
            $flat_id
        )
    );

    $record_count = count( $rows );

    /* ==========================
       SUMMARY + ACTION
    ========================== */

    echo '<div class="torna-page-header" style="margin-top:1.5rem;">';

        echo '<div class="torna-page-title">';
            echo '<p class="torna-page-sub">
                    Selected Flat: <strong>' . esc_html( torna_get_flat_number( $flat_id ) ) . '</strong>
                  </p>';
        echo '</div>';

        $csv_url = add_query_arg(
            [ 'export' => 'csv' ],
            admin_url( 'admin.php?page=torna-flat-history&flat_id=' . $flat_id )
        );

        echo '<div class="torna-page-actions">';
            echo '<a href="' . esc_url( $csv_url ) . '" class="torna-btn-utility">
                    Export CSV
                  </a>';
        echo '</div>';

    echo '</div>';

    echo '<div class="torna-metric-card" style="margin-bottom:1.5rem;">';
        echo '<div class="torna-metric-label">Total Records</div>';
        echo '<div class="torna-metric-value">' . $record_count . '</div>';
    echo '</div>';

    /* ==========================
       TABLE
    ========================== */

    echo '<table class="widefat striped">';
    echo '<thead>
            <tr>
                <th>Owner</th>
                <th>Possession Date</th>
                <th>End Date</th>
                <th>Status</th>
            </tr>
          </thead><tbody>';

    if ( $rows ) {

        foreach ( $rows as $r ) {

            $status_badge = $r->is_active
                ? '<span class="torna-bill-status torna-status-paid">Active</span>'
                : '<span class="torna-bill-status torna-status-generated">Closed</span>';

            echo '<tr>';

            echo '<td data-label="Owner">
                    <strong>' . esc_html( $r->owner_name ) . '</strong>
                  </td>';

            echo '<td data-label="Possession Date">' .
                    esc_html( date( 'd M Y', strtotime( $r->possession_date ) ) ) .
                 '</td>';

            echo '<td data-label="End Date">' .
                    ( $r->end_date
                        ? esc_html( date( 'd M Y', strtotime( $r->end_date ) ) )
                        : '—'
                    ) .
                 '</td>';

            echo '<td data-label="Status">' .
                    $status_badge .
                 '</td>';

            echo '</tr>';
        }

    } else {

        echo '<tr>
                <td colspan="4">
                    <div class="torna-empty-state">
                        <div class="torna-empty-title">No Ownership History</div>
                        <div class="torna-empty-sub">
                            This flat has no recorded ownership history.
                        </div>
                    </div>
                </td>
              </tr>';
    }

    echo '</tbody></table>';

    echo '</div>'; // app shell
}
