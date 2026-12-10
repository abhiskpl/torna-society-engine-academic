<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * My Profile Main Page
 */
function torna_admin_my_profile_page() {

    if ( ! is_user_logged_in() ) {
        wp_die( 'Access denied.' );
    }


    echo '<div class="torna-app-shell">';

    /* ==========================
       HEADER
    ========================== */

    echo '<div class="torna-page-header">';
        echo '<div class="torna-page-title">';
            echo '<h1>My Profile</h1>';
            echo '<p class="torna-page-sub">
                    Manage your personal details and documents
                  </p>';
        echo '</div>';
    echo '</div>';

    /* ==========================
       FETCH ASSIGNED FLATS
    ========================== */

    $flats = torna_my_flat_get_assigned_flats();

    if ( empty( $flats ) ) {

        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">
                    No Flat Assigned
                  </div>';
            echo '<div class="torna-empty-sub">
                    Your account is not linked to any flat.
                  </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    /* ==========================
       SELECTED FLAT
    ========================== */

    $selected_flat = intval( $_GET['flat_id'] ?? 0 );

    if ( ! $selected_flat && count( $flats ) === 1 ) {
        $selected_flat = intval( $flats[0]->flat_id );
    }

    /* ==========================
       FLAT SELECTOR
    ========================== */

    if ( count( $flats ) > 1 ) {

        echo '<div class="torna-filter-card">';
        echo '<form method="get">';
        echo '<input type="hidden" name="page" value="torna-my-profile">';

        echo '<div class="torna-filter-grid">';

        echo '<div>';
        echo '<label>Select Flat</label>';
        echo '<select name="flat_id" required>';

        foreach ( $flats as $f ) {
            echo '<option value="' . intval( $f->flat_id ) . '" ' .
                 selected( $selected_flat, $f->flat_id, false ) . '>';
            echo esc_html( $f->flat_number );
            echo '</option>';
        }

        echo '</select>';
        echo '</div>';

        echo '<div class="torna-filter-actions">';
        echo '<button type="submit" class="torna-btn-primary">
                View Profile
              </button>';
        echo '</div>';

        echo '</div>';
        echo '</form>';
        echo '</div>';
    }

    if ( ! $selected_flat ) {

        echo '<div class="torna-empty-state">';
            echo '<div class="torna-empty-title">
                    Select a Flat
                  </div>';
        echo '</div>';

        echo '</div>';
        return;
    }

    /* ==========================
       VALIDATE ACCESS
    ========================== */

    $allowed_ids = array_map(
        fn($f) => (int) $f->flat_id,
        $flats
    );

    if ( ! in_array( $selected_flat, $allowed_ids, true ) ) {
        wp_die( 'You are not allowed to access this flat.' );
    }

    /* ==========================
       TABS
    ========================== */

    torna_render_my_profile_tabs();

    $tab = $_GET['tab'] ?? 'overview';

    echo '<div class="torna-myprofile-content">';

    switch ( $tab ) {

        case 'edit':
        
            global $wpdb;
        
            $flats_table      = $wpdb->prefix . 'torna_flats';
            $owners_table     = $wpdb->prefix . 'torna_owners';
            $ownerships_table = $wpdb->prefix . 'torna_flat_ownerships';
        
            $current_user_id = get_current_user_id();
        
            // Fetch current flat data
            $flat = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT occupancy_status,
                     FROM $flats_table
                     WHERE flat_id = %d",
                    $selected_flat
                )
            );
        
            // Fetch ownership
            $ownership = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT owner_id, possession_date
                     FROM $ownerships_table
                     WHERE flat_id = %d
                     AND is_active = 1
                     AND end_date IS NULL
                     LIMIT 1",
                    $selected_flat
                )
            );
        
            $owner = null;
        
            if ( $ownership ) {
                $owner = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT owner_name, email, mobile
                         FROM $owners_table
                         WHERE owner_id = %d",
                        $ownership->owner_id
                    )
                );
            }
        
            echo '<div class="torna-form-card">';
            echo '<div class="torna-section-title">Edit Profile Details</div>';
        
            echo '<form method="post" enctype="multipart/form-data">';
            wp_nonce_field( 'torna_profile_edit_nonce' );
        
            echo '<input type="hidden" name="flat_id" value="' . esc_attr( $selected_flat ) . '">';
        
            echo '<div class="torna-form-grid">';
        
            echo '<div class="torna-field">';
            echo '<label>Owner Name</label>';
            echo '<input type="text" name="owner_name"
                  value="' . esc_attr( $owner->owner_name ?? '' ) . '" required>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Email</label>';
            echo '<input type="email" value="' . esc_attr( $owner->email ?? '' ) . '" readonly>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Mobile</label>';
            echo '<input type="text" name="mobile"
                  value="' . esc_attr( $owner->mobile ?? '' ) . '" required>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Possession Date</label>';
            echo '<input type="date" name="possession_date"
                  value="' . esc_attr( $ownership->possession_date ?? '' ) . '" required>';
            echo '</div>';
        
        
            echo '<div class="torna-field">';
            echo '<label>Occupancy Status</label>';
            echo '<select name="occupancy_status" required>
                    <option value="self_occupied" ' . selected( $flat->occupancy_status ?? '', 'self_occupied', false ) . '>Self Occupied</option>
                    <option value="rented" ' . selected( $flat->occupancy_status ?? '', 'rented', false ) . '>Rented</option>
                    <option value="empty" ' . selected( $flat->occupancy_status ?? '', 'empty', false ) . '>Empty</option>
                  </select>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Profile Image</label>';
            echo '<input type="file" name="profile_image" accept=".jpg,.jpeg,.png">';
            echo '</div>';
        
            echo '</div>';
        
            echo '<div class="torna-form-actions">';
            echo '<button type="submit"
                    name="torna_submit_profile_edit"
                    class="torna-btn-primary torna-btn-large">
                    Submit for Approval
                  </button>';
            echo '</div>';
        
            echo '</form>';
            echo '</div>';
        
            break;


        case 'documents':
        
            global $wpdb;
        
            $documents_table = $wpdb->prefix . 'torna_owner_documents';
            $current_user_id = get_current_user_id();
        
            echo '<div class="torna-form-card">';
            echo '<div class="torna-section-title">Upload Document</div>';
        
            echo '<form method="post" enctype="multipart/form-data">';
            wp_nonce_field( 'torna_upload_document_nonce' );
        
            echo '<input type="hidden" name="flat_id" value="' . esc_attr( $selected_flat ) . '">';
        
            echo '<div class="torna-form-grid">';
        
            echo '<div class="torna-field">';
            echo '<label>Document Type</label>';
            echo '<select name="document_type" required>
                    <option value="">Select</option>
                    <option value="possession_slip">Possession Slip</option>
                    <option value="rent_agreement">Rent Agreement</option>
                    <option value="police_verification">Police Verification</option>
                  </select>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Select File (PDF/JPG/PNG)</label>';
            echo '<input type="file" name="document_file" required accept=".pdf,.jpg,.jpeg,.png">';
            echo '</div>';
        
            echo '</div>';
        
            echo '<div class="torna-form-actions">';
            echo '<button type="submit"
                    name="torna_submit_document"
                    class="torna-btn-primary torna-btn-large">
                    Upload Document
                  </button>';
            echo '</div>';
        
            echo '</form>';
            echo '</div>';
        
        
            /* ==========================
               LIST DOCUMENTS
            ========================== */
        
            $documents = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT *
                     FROM $documents_table
                     WHERE wp_user_id = %d
                     AND flat_id = %d
                     ORDER BY uploaded_on DESC",
                    $current_user_id,
                    $selected_flat
                )
            );
        
            echo '<div class="torna-form-card">';
            echo '<div class="torna-section-title">Uploaded Documents</div>';
        
            if ( $documents ) {
        
                echo '<table class="widefat striped">';
                echo '<thead>
                        <tr>
                            <th>Type</th>
                            <th>File</th>
                            <th>Status</th>
                            <th>Uploaded On</th>
                            <th>Action</th>
                        </tr>
                      </thead><tbody>';
        
                foreach ( $documents as $doc ) {
        
                    $file_url = wp_get_attachment_url( $doc->attachment_id );
        
                    $status_badge = $doc->is_verified
                        ? '<span class="torna-bill-status torna-status-paid">Verified</span>'
                        : '<span class="torna-bill-status torna-status-generated">Pending</span>';
        
                    echo '<tr>';
        
                    echo '<td>' . esc_html( ucfirst( str_replace('_',' ', $doc->document_type ) ) ) . '</td>';
        
                    echo '<td>';
                    if ( $file_url ) {
                        echo '<a href="' . esc_url( $file_url ) . '" target="_blank">View File</a>';
                    } else {
                        echo '—';
                    }
                    echo '</td>';
        
                    echo '<td>' . $status_badge . '</td>';
        
                    echo '<td>' . esc_html( date( 'd M Y', strtotime( $doc->uploaded_on ) ) ) . '</td>';
                    
                    echo '<td>';

                        if ( ! $doc->is_verified ) {
                        
                            $delete_url = wp_nonce_url(
                                add_query_arg(
                                    [
                                        'page'        => 'torna-my-profile',
                                        'flat_id'     => $selected_flat,
                                        'tab'         => 'documents',
                                        'delete_doc'  => $doc->document_id,
                                    ],
                                    admin_url( 'admin.php' )
                                ),
                                'torna_delete_document_' . $doc->document_id
                            );
                        
                            echo '<a href="' . esc_url( $delete_url ) . '" 
                                     class="torna-btn-danger torna-btn-small"
                                     onclick="return confirm(\'Are you sure you want to delete this document?\');">
                                    Delete
                                  </a>';
                        
                        } else {
                        
                            echo '<span style="color:#888;">Locked</span>';
                        }
                        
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
        
            break;


        default:
        
            global $wpdb;
        
            $flats_table      = $wpdb->prefix . 'torna_flats';
            $owners_table     = $wpdb->prefix . 'torna_owners';
            $ownerships_table = $wpdb->prefix . 'torna_flat_ownerships';
            $profiles_table   = $wpdb->prefix . 'torna_owner_profiles';
        
            $current_user_id = get_current_user_id();
        
            /* ==========================
               FLAT DATA
            ========================== */
        
            $flat = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT flat_number, occupancy_status, society_billing_start_date
                     FROM $flats_table
                     WHERE flat_id = %d",
                    $selected_flat
                )
            );
        
            /* ==========================
               ACTIVE OWNERSHIP
            ========================== */
        
            $ownership = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT owner_id, possession_date
                     FROM $ownerships_table
                     WHERE flat_id = %d
                     AND is_active = 1
                     AND end_date IS NULL
                     LIMIT 1",
                    $selected_flat
                )
            );
        
            $owner = null;
        
            if ( $ownership ) {
                $owner = $wpdb->get_row(
                    $wpdb->prepare(
                        "SELECT owner_name, email, mobile
                         FROM $owners_table
                         WHERE owner_id = %d",
                        $ownership->owner_id
                    )
                );
            }
        
            /* ==========================
               STAGING PROFILE (LATEST)
            ========================== */
        
            $staging = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT status
                     FROM $profiles_table
                     WHERE wp_user_id = %d
                     AND flat_id = %d
                     ORDER BY submitted_on DESC
                     LIMIT 1",
                    $current_user_id,
                    $selected_flat
                )
            );
            /* ==========================
               PROFILE IMAGE (LATEST STAGING)
            ========================== */
            
            $profile_image = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT profile_image_id
                     FROM $profiles_table
                     WHERE wp_user_id = %d
                     AND flat_id = %d
                     AND profile_image_id IS NOT NULL
                     ORDER BY submitted_on DESC
                     LIMIT 1",
                    $current_user_id,
                    $selected_flat
                )
            );

            echo '<div class="torna-form-card">';
            echo '<div class="torna-section-title">Profile Overview</div>';
            
            /* PROFILE IMAGE DISPLAY */
            echo '<div style="text-align:center; margin-bottom:1.5rem;">';
            
            if ( $profile_image ) {
            
                echo wp_get_attachment_image(
                    $profile_image,
                    [150,150],
                    false,
                    [
                        'style' => '
                            width:150px;
                            height:150px;
                            border-radius:50%;
                            object-fit:cover;
                            border:3px solid #e5e5e5;
                            box-shadow:0 4px 10px rgba(0,0,0,0.08);
                        '
                    ]
                );
            
            } else {
            
                echo '<div style="
                        width:150px;
                        height:150px;
                        border-radius:50%;
                        background:#f2f2f2;
                        margin:0 auto;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        font-size:42px;
                        color:#aaa;
                    ">
                    👤
                    </div>';
            }
            
            if ( $profile_image ) {
        
                $delete_img_url = wp_nonce_url(
                    add_query_arg(
                        [
                            'page'        => 'torna-my-profile',
                            'flat_id'     => $selected_flat,
                            'delete_profile_image' => 1,
                        ],
                        admin_url( 'admin.php' )
                    ),
                    'torna_delete_profile_image_' . $selected_flat
                );
            
                echo '<div style="margin-top:10px;">';
                echo '<a href="' . esc_url( $delete_img_url ) . '" 
                         class="torna-btn-danger torna-btn-small"
                         onclick="return confirm(\'Are you sure you want to delete your profile image?\');">
                        Remove Profile Image
                      </a>';
                echo '</div>';
            }
            
            echo '</div>';
            
                    

        
            echo '<div class="torna-form-grid">';
        
            echo '<div class="torna-field">';
            echo '<label>Flat Number</label>';
            echo '<div><strong>' . esc_html( $flat->flat_number ?? '—' ) . '</strong></div>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Owner Name</label>';
            echo '<div>' . esc_html( $owner->owner_name ?? '—' ) . '</div>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Email</label>';
            echo '<div>' . esc_html( $owner->email ?? '—' ) . '</div>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Mobile</label>';
            echo '<div>' . esc_html( $owner->mobile ?? '—' ) . '</div>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Possession Date</label>';
            echo '<div>' .
                ( ! empty( $ownership->possession_date )
                    ? esc_html( date( 'd M Y', strtotime( $ownership->possession_date ) ) )
                    : '—'
                ) .
            '</div>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Billing Start Date</label>';
            echo '<div>' .
                ( ! empty( $flat->society_billing_start_date )
                    ? esc_html( date( 'd M Y', strtotime( $flat->society_billing_start_date ) ) )
                    : '—'
                ) .
            '</div>';
            echo '</div>';
        
            echo '<div class="torna-field">';
            echo '<label>Occupancy Status</label>';
            echo '<div>' .
                esc_html( ucfirst( str_replace('_',' ', $flat->occupancy_status ?? 'empty') ) ) .
            '</div>';
            echo '</div>';
        
            echo '</div>'; // grid
        
            /* ==========================
               STAGING STATUS BADGE
            ========================== */
        
            if ( $staging ) {
        
                $badge_class =
                    $staging->status === 'approved' ? 'torna-status-paid' :
                    ( $staging->status === 'rejected' ? 'torna-status-overdue' :
                      'torna-status-generated' );
        
                echo '<div style="margin-top:1.2rem;">';
                echo '<span class="torna-bill-status ' . esc_attr( $badge_class ) . '">';
                echo esc_html( ucfirst( $staging->status ) );
                echo '</span>';
                echo '</div>';
            }
        
            echo '</div>';
        
            break;

    }

    echo '</div>'; // content
    echo '</div>'; // app shell
}

add_action( 'admin_init', 'torna_handle_profile_image_delete' );

function torna_handle_profile_image_delete() {

    if ( ! isset( $_GET['delete_profile_image'] ) ) {
        return;
    }

    $flat_id = intval( $_GET['flat_id'] ?? 0 );

    if ( ! isset( $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce(
            $_GET['_wpnonce'],
            'torna_delete_profile_image_' . $flat_id
         )
    ) {
        wp_die( 'Security check failed.' );
    }

    if ( ! torna_user_can( 'torna_view_own_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $profiles_table = $wpdb->prefix . 'torna_owner_profiles';
    $current_user_id = get_current_user_id();

    // Fetch latest profile entry
    $profile = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT id, profile_image_id
             FROM $profiles_table
             WHERE wp_user_id = %d
             AND flat_id = %d
             AND profile_image_id IS NOT NULL
             ORDER BY submitted_on DESC
             LIMIT 1",
            $current_user_id,
            $flat_id
        )
    );

    if ( ! $profile ) {
        wp_safe_redirect(
            admin_url(
                'admin.php?page=torna-my-profile&flat_id=' . $flat_id
            )
        );
        exit;
    }

    // Delete media attachment
    if ( ! empty( $profile->profile_image_id ) ) {
        wp_delete_attachment( $profile->profile_image_id, true );
    }

    // Update staging record (set image null)
    $wpdb->update(
        $profiles_table,
        [ 'profile_image_id' => null ],
        [ 'id' => $profile->id ],
        [ '%d' ],
        [ '%d' ]
    );

    wp_safe_redirect(
        admin_url(
            'admin.php?page=torna-my-profile&flat_id=' . $flat_id
        )
    );
    exit;
}

add_action( 'admin_init', 'torna_handle_profile_edit_submission' );

function torna_handle_profile_edit_submission() {

    if ( ! isset( $_POST['torna_submit_profile_edit'] ) ) {
        return;
    }

    if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'torna_profile_edit_nonce' ) ) {
        wp_die( 'Security check failed.' );
    }

    if ( ! torna_user_can( 'torna_view_own_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $profiles_table = $wpdb->prefix . 'torna_owner_profiles';

    $current_user_id = get_current_user_id();
    $flat_id         = intval( $_POST['flat_id'] );

    // Editable fields only
    $owner_name = sanitize_text_field( $_POST['owner_name'] );
    $mobile     = sanitize_text_field( $_POST['mobile'] );
    $possession = sanitize_text_field( $_POST['possession_date'] );
    $occupancy  = sanitize_text_field( $_POST['occupancy_status'] );

    $profile_image_id = null;

    // Handle profile image upload
    if ( ! empty( $_FILES['profile_image']['name'] ) ) {

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $attachment_id = media_handle_upload( 'profile_image', 0 );

        if ( ! is_wp_error( $attachment_id ) ) {
            $profile_image_id = $attachment_id;
        }
    }

    // Insert staging record (email + billing not editable)
    $wpdb->insert(
        $profiles_table,
        [
            'wp_user_id'       => $current_user_id,
            'flat_id'          => $flat_id,
            'owner_name'       => $owner_name,
            'mobile'           => $mobile,
            'profile_image_id' => $profile_image_id,
            'possession_date'  => $possession,
            'occupancy_status' => $occupancy,
            'status'           => 'pending',
        ],
        [
            '%d','%d','%s','%s','%d','%s','%s','%s'
        ]
    );

    wp_safe_redirect(
        admin_url(
            'admin.php?page=torna-my-profile&flat_id=' . $flat_id . '&tab=overview'
        )
    );
    exit;
}

add_action( 'admin_init', 'torna_handle_document_upload' );

function torna_handle_document_upload() {

    if ( ! isset( $_POST['torna_submit_document'] ) ) {
        return;
    }

    if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'torna_upload_document_nonce' ) ) {
        wp_die( 'Security check failed.' );
    }

    if ( ! torna_user_can( 'torna_view_own_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $documents_table = $wpdb->prefix . 'torna_owner_documents';

    $current_user_id = get_current_user_id();
    $flat_id         = intval( $_POST['flat_id'] );
    $document_type   = sanitize_text_field( $_POST['document_type'] );

    if ( empty( $document_type ) || empty( $_FILES['document_file']['name'] ) ) {
        return;
    }

    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    $attachment_id = media_handle_upload( 'document_file', 0 );

    if ( is_wp_error( $attachment_id ) ) {
        return;
    }

    $wpdb->insert(
        $documents_table,
        [
            'wp_user_id'  => $current_user_id,
            'flat_id'     => $flat_id,
            'document_type' => $document_type,
            'attachment_id' => $attachment_id,
            'is_verified' => 0,
        ],
        [ '%d','%d','%s','%d','%d' ]
    );

    wp_safe_redirect(
        admin_url(
            'admin.php?page=torna-my-profile&flat_id=' . $flat_id . '&tab=documents'
        )
    );
    exit;
}

add_action( 'admin_init', 'torna_handle_document_delete' );

function torna_handle_document_delete() {

    if ( ! isset( $_GET['delete_doc'] ) ) {
        return;
    }

    $doc_id = absint( $_GET['delete_doc'] );

    if ( ! isset( $_GET['_wpnonce'] ) ||
         ! wp_verify_nonce( $_GET['_wpnonce'], 'torna_delete_document_' . $doc_id ) ) {
        wp_die( 'Security check failed.' );
    }

    if ( ! torna_user_can( 'torna_view_own_data' ) ) {
        wp_die( 'Access denied.' );
    }

    global $wpdb;

    $documents_table = $wpdb->prefix . 'torna_owner_documents';
    $current_user_id = get_current_user_id();

    // Fetch document
    $doc = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT * FROM $documents_table
             WHERE document_id = %d
             AND wp_user_id = %d",
            $doc_id,
            $current_user_id
        )
    );

    if ( ! $doc ) {
        wp_die( 'Document not found.' );
    }

    // Prevent deletion if verified
    if ( intval( $doc->is_verified ) === 1 ) {
        wp_die( 'Verified documents cannot be deleted.' );
    }

    // Delete attachment from media library
    if ( ! empty( $doc->attachment_id ) ) {
        wp_delete_attachment( $doc->attachment_id, true );
    }

    // Delete DB record
    $wpdb->delete(
        $documents_table,
        [ 'document_id' => $doc_id ],
        [ '%d' ]
    );

    // Redirect back
    wp_safe_redirect(
        admin_url(
            'admin.php?page=torna-my-profile&flat_id=' . intval($_GET['flat_id']) . '&tab=documents'
        )
    );
    exit;
}
