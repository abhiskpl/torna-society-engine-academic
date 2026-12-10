<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function torna_engine_activate() {
    global $wpdb;
    $charset_collate = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    dbDelta("CREATE TABLE {$wpdb->prefix}torna_flats (
        flat_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        flat_number VARCHAR(20) NOT NULL,
        floor_number INT NOT NULL,
        flat_type ENUM('normal','refugee') DEFAULT 'normal',
        occupancy_status ENUM('self_occupied','rented','empty') DEFAULT 'empty',
        society_billing_start_date DATE NULL,
        is_active TINYINT(1) DEFAULT 1,
        PRIMARY KEY (flat_id),
        UNIQUE KEY flat_number_unique (flat_number)
    ) $charset_collate;");

    dbDelta("CREATE TABLE {$wpdb->prefix}torna_owners (
        owner_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        owner_name VARCHAR(255) NOT NULL,
        owner_type ENUM('mhada','individual','institutional') DEFAULT 'mhada',
        mobile VARCHAR(20) DEFAULT NULL,
        email VARCHAR(255) DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        PRIMARY KEY (owner_id)
    ) $charset_collate;");

    dbDelta("CREATE TABLE {$wpdb->prefix}torna_flat_ownerships (
        ownership_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        flat_id BIGINT UNSIGNED NOT NULL,
        owner_id BIGINT UNSIGNED NOT NULL,
        possession_date DATE NOT NULL,
        end_date DATE DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        PRIMARY KEY (ownership_id),
        KEY flat_id_idx (flat_id),
        KEY owner_id_idx (owner_id)
    ) $charset_collate;");

    dbDelta("CREATE TABLE {$wpdb->prefix}torna_maintenance_bills (
        bill_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        bill_number VARCHAR(50) NOT NULL,
        flat_id BIGINT UNSIGNED NOT NULL,
        bill_month CHAR(7) NOT NULL,
        base_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        adjustment_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        total_amount DECIMAL(10,2) NOT NULL,
        due_date DATE NOT NULL,
        bill_status ENUM('generated','published', 'partially_paid','paid','overdue','waived','adjusted') NOT NULL DEFAULT 'generated',
        generated_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (bill_id),
        UNIQUE KEY uq_flat_month (flat_id, bill_month)
    ) $charset_collate;");

    dbDelta("CREATE TABLE {$wpdb->prefix}torna_maintenance_components (
        component_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        component_code VARCHAR(50) NOT NULL,
        component_name VARCHAR(100) NOT NULL,
        reporting_group VARCHAR(50) NOT NULL,
        is_conditional TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (component_id),
        UNIQUE KEY uq_component_code (component_code)
    ) $charset_collate;");

    dbDelta("CREATE TABLE {$wpdb->prefix}torna_maintenance_bill_components (
        component_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        bill_id BIGINT UNSIGNED NOT NULL,
        component_master_id BIGINT UNSIGNED NOT NULL,
        component_code VARCHAR(50) NOT NULL,
        component_name VARCHAR(100) NOT NULL,
        component_amount DECIMAL(10,2) NOT NULL,
        is_optional TINYINT(1) NOT NULL DEFAULT 0,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (component_id),
        KEY bill_id_idx (bill_id),
        KEY component_master_idx (component_master_id)
    ) $charset_collate;");

    // torna_seed_maintenance_components();
    
    /**
     * MAINTENANCE COMPONENT RATE HISTORY
     */
    $rate_history = $wpdb->prefix . 'torna_component_rate_history';
    
    $sql_rate_history = "CREATE TABLE $rate_history (
        history_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        component_master_id BIGINT UNSIGNED NOT NULL,
    
        rate_amount DECIMAL(10,2) NOT NULL,
        effective_from DATE NOT NULL,
    
        changed_by BIGINT UNSIGNED NOT NULL,
        
        change_reason VARCHAR(255) DEFAULT NULL,
    
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
        PRIMARY KEY (history_id),
        KEY component_idx (component_master_id),
        KEY effective_idx (effective_from),
        KEY changed_by_idx (changed_by)
    ) $charset_collate;";
    
    dbDelta( $sql_rate_history );
    
    /**
     * 8. PAYMENTS TABLE (FLAT-CENTRIC)
     */
    $payments_table = $wpdb->prefix . 'torna_payments';
    
    $sql_payments = "CREATE TABLE $payments_table (
        payment_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        flat_id BIGINT UNSIGNED NOT NULL,
    
        payer_type ENUM('owner','tenant') NOT NULL DEFAULT 'owner',
        payer_id BIGINT UNSIGNED DEFAULT NULL,
    
        payment_date DATE NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
    
        payment_mode ENUM('cash','cheque','upi','bank_transfer') NOT NULL,
        reference_no VARCHAR(100) DEFAULT NULL,
    
        payment_status ENUM(
            'received',
            'cleared',
            'bounced',
            'reversed'
        ) NOT NULL DEFAULT 'received',
    
        notes TEXT DEFAULT NULL,
    
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
    
        PRIMARY KEY (payment_id),
        KEY flat_id_idx (flat_id),
        KEY payer_id_idx (payer_id)
    ) $charset_collate;";
    
    dbDelta( $sql_payments );
    /**
     * 9. PAYMENT ↔ BILL ALLOCATIONS (BRIDGE TABLE)
     */
    $allocations_table = $wpdb->prefix . 'torna_payment_allocations';
    
    $sql_allocations = "CREATE TABLE $allocations_table (
        allocation_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        payment_id BIGINT UNSIGNED NOT NULL,
        bill_id BIGINT UNSIGNED NOT NULL,
    
        allocated_amount DECIMAL(10,2) NOT NULL,
    
        allocated_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
    
        PRIMARY KEY (allocation_id),
        KEY payment_id_idx (payment_id),
        KEY bill_id_idx (bill_id)
    ) $charset_collate;";
    
    dbDelta( $sql_allocations );
    
    /**
     * 10. ADVANCE BALANCE LEDGER
     */
    $advance_table = $wpdb->prefix . 'torna_advance_balances';
    
    $sql_advance = "CREATE TABLE $advance_table (
        advance_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        flat_id BIGINT UNSIGNED NOT NULL,
        payment_id BIGINT UNSIGNED NOT NULL,
    
        advance_amount DECIMAL(10,2) NOT NULL,
    
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
    
        PRIMARY KEY (advance_id),
        KEY flat_id_idx (flat_id),
        KEY payment_id_idx (payment_id)
    ) $charset_collate;";
    
    dbDelta( $sql_advance );
    
    /**
     * 11. EXPENSE CATEGORIES (MASTER)
    */
    $expense_categories = $wpdb->prefix . 'torna_expense_categories';
    
    $sql_expense_categories = "CREATE TABLE $expense_categories (
        category_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        category_code VARCHAR(50) NOT NULL,
        category_name VARCHAR(100) NOT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (category_id),
        UNIQUE KEY uq_category_code (category_code)
    ) $charset_collate;";
    
    dbDelta( $sql_expense_categories );
    torna_seed_expense_categories();
    
    /**
     * 12. EXPENSE LEDGER (SOCIETY LEVEL)
     */
    $expense_ledger = $wpdb->prefix . 'torna_expense_ledger';
    
    $sql_expense_ledger = "CREATE TABLE $expense_ledger (
        expense_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        category_id BIGINT UNSIGNED NOT NULL,
    
        expense_date DATE NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
    
        payment_mode ENUM(
            'cash',
            'cheque',
            'upi',
            'bank_transfer'
        ) NOT NULL,
    
        reference_no VARCHAR(100) DEFAULT NULL,
    
        description TEXT NOT NULL,
    
        reversal_of_expense_id BIGINT UNSIGNED DEFAULT NULL,
    
        recorded_by BIGINT UNSIGNED NOT NULL,
    
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
    
        PRIMARY KEY (expense_id),
        KEY category_id_idx (category_id),
        KEY expense_date_idx (expense_date),
        KEY reversal_idx (reversal_of_expense_id),
        KEY recorded_by_idx (recorded_by)
    ) $charset_collate;";
    
    dbDelta( $sql_expense_ledger );
    
    /**
     * 13. MAINTENANCE COMPONENT RATES (POLICY)
     */
    $rates_table = $wpdb->prefix . 'torna_maintenance_component_rates';
    
    $sql_rates = "CREATE TABLE $rates_table (
        rate_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        component_master_id BIGINT UNSIGNED NOT NULL,
    
        default_amount DECIMAL(10,2) NOT NULL,
    
        applies_to ENUM('all','rented','self_occupied') NOT NULL DEFAULT 'all',
    
        is_optional TINYINT(1) NOT NULL DEFAULT 0,
    
        is_active TINYINT(1) NOT NULL DEFAULT 1,
    
        effective_from DATE NOT NULL,
    
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
        PRIMARY KEY (rate_id),
        KEY component_master_idx (component_master_id),
        KEY effective_from_idx (effective_from)
    ) $charset_collate;";
    
    dbDelta( $sql_rates );
    
    /**
     * 14. FLAT PARKING DETAILS
     */
    $flat_parking = $wpdb->prefix . 'torna_flat_parking';
    
    $sql_flat_parking = "CREATE TABLE $flat_parking (
        parking_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        flat_id BIGINT UNSIGNED NOT NULL,
    
        two_wheeler_count INT NOT NULL DEFAULT 0,
        four_wheeler_count INT NOT NULL DEFAULT 0,
    
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        updated_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
        PRIMARY KEY (parking_id),
        UNIQUE KEY uq_flat_parking (flat_id),
        KEY flat_id_idx (flat_id)
    ) $charset_collate;";
    
    dbDelta( $sql_flat_parking );
    
    dbDelta("
        CREATE TABLE {$wpdb->prefix}torna_flat_optional_components (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        flat_id BIGINT UNSIGNED NOT NULL,
        component_code VARCHAR(50) NOT NULL,
    
        numeric_value INT DEFAULT NULL,   -- for parking counts
        is_enabled TINYINT(1) DEFAULT 1,
    
        created_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_on DATETIME DEFAULT NULL,
    
        PRIMARY KEY (id),
        UNIQUE KEY uq_flat_component (flat_id, component_code),
        KEY flat_id_idx (flat_id),
        KEY component_code_idx (component_code)
    ) $charset_collate;
    ");
    
    $notices_table = $wpdb->prefix . 'torna_flat_notices';

    $sql = "CREATE TABLE $notices_table (
        notice_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        flat_id BIGINT UNSIGNED NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        severity ENUM('info','warning','important') DEFAULT 'info',
        is_active TINYINT(1) DEFAULT 1,
        created_by BIGINT UNSIGNED NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (notice_id),
        KEY flat_id (flat_id),
        KEY is_active (is_active)
    ) {$wpdb->get_charset_collate()};";
    dbDelta( $sql );
    
    torna_upgrade_owners_table();
    
    // Create profile staging tables
    torna_create_profile_staging_tables();
    
    $import_logs = $wpdb->prefix . 'torna_import_logs';

    $sql_import_logs = "CREATE TABLE $import_logs (
        import_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    
        table_name VARCHAR(100) NOT NULL,
        file_name VARCHAR(255) NOT NULL,
        row_count INT NOT NULL,
    
        imported_by BIGINT UNSIGNED NOT NULL,
        imported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    
        status ENUM('success','failed') NOT NULL,
        error_message TEXT DEFAULT NULL,
    
        PRIMARY KEY (import_id),
        KEY table_name_idx (table_name),
        KEY imported_by_idx (imported_by),
        KEY imported_at_idx (imported_at)
    ) $charset_collate;";
    
    dbDelta($sql_import_logs);

}

/**
 * Harden Owners Table Structure (Safe Upgrade)
 */
function torna_upgrade_owners_table() {

    global $wpdb;

    $table = $wpdb->prefix . 'torna_owners';

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        owner_id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        owner_name VARCHAR(255) NOT NULL,
        owner_type ENUM('mhada','individual','institutional') DEFAULT 'individual',
        wp_user_id BIGINT(20) UNSIGNED DEFAULT NULL,
        mobile VARCHAR(20) DEFAULT NULL,
        email VARCHAR(255) DEFAULT NULL,
        is_active TINYINT(1) DEFAULT 1,
        PRIMARY KEY (owner_id),
        UNIQUE KEY uq_wp_user (wp_user_id),
        KEY email_idx (email)
    ) $charset_collate;";

    dbDelta($sql);
}

// function torna_seed_maintenance_components() {
//     global $wpdb;
//     $table = $wpdb->prefix . 'torna_maintenance_components';

//     $components = [
//         ['SECURITY','Security Charges','MAINTENANCE',0],
//         ['MANAGER_SALARY','Manager / Supervisor Salary','MAINTENANCE',0],
//         ['CLEANING','Cleaning & Housekeeping','MAINTENANCE',0],
//         ['ACCOUNTING','Accounting & Audit','MAINTENANCE',0],
//         ['CCTV_AMC','CCTV AMC','MAINTENANCE',0],
//         ['LIFT_AMC','Lift AMC','MAINTENANCE',0],
//         ['COMMON_LIGHT','Common Electricity','UTILITIES',0],
//         ['WATER','Water Charges','UTILITIES',0],
//         ['SINKING_FUND','Sinking Fund','RESERVE',0],
//         ['NON_OCCUPANCY','Non-Occupancy Charges','POLICY',1],
//         ['PARKING_2W','Two Wheeler Parking','POLICY',1],
//         ['PARKING_4W','Four Wheeler Parking','POLICY',1],
//     ];

//     foreach ($components as $c) {
//         $exists = $wpdb->get_var(
//             $wpdb->prepare("SELECT component_id FROM $table WHERE component_code = %s", $c[0])
//         );
//         if (!$exists) {
//             $wpdb->insert($table, [
//                 'component_code'  => $c[0],
//                 'component_name'  => $c[1],
//                 'reporting_group' => $c[2],
//                 'is_conditional'  => $c[3],
//                 'is_active'       => 1
//             ]);
//         }
//     }
// }

function torna_seed_expense_categories() {
    global $wpdb;
    $table = $wpdb->prefix . 'torna_expense_categories';

    $categories = [
        ['SECURITY',        'Security Expenses'],
        ['MANAGER_SALARY',  'Manager / Staff Salary'],
        ['ELECTRICITY',     'Common Electricity'],
        ['WATER',           'Water Charges'],
        ['CLEANING',        'Cleaning & Housekeeping'],
        ['LIFT_AMC',        'Lift AMC'],
        ['CCTV_AMC',        'CCTV AMC'],
        ['REPAIRS',         'Repairs & Maintenance'],
        ['STATIONERY',      'Office & Stationery'],
        ['MISC',            'Miscellaneous Expenses'],
    ];

    foreach ( $categories as $c ) {
        $exists = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT category_id FROM $table WHERE category_code = %s",
                $c[0]
            )
        );

        if ( ! $exists ) {
            $wpdb->insert(
                $table,
                [
                    'category_code' => $c[0],
                    'category_name' => $c[1],
                    'is_active'     => 1,
                ],
                [ '%s', '%s', '%d' ]
            );
        }
    }
}

/**
 * Create Owner Profile & Document Staging Tables
 */
function torna_create_profile_staging_tables() {

    global $wpdb;

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $charset_collate = $wpdb->get_charset_collate();

    /*
     * 1. OWNER PROFILE STAGING TABLE
     */
    $profiles_table = $wpdb->prefix . 'torna_owner_profiles';

    $sql_profiles = "CREATE TABLE $profiles_table (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

        wp_user_id BIGINT UNSIGNED NOT NULL,
        flat_id BIGINT UNSIGNED NOT NULL,

        owner_name VARCHAR(255) DEFAULT NULL,
        email VARCHAR(255) DEFAULT NULL,
        mobile VARCHAR(20) DEFAULT NULL,

        profile_image_id BIGINT UNSIGNED DEFAULT NULL,

        possession_date DATE DEFAULT NULL,
        billing_start_date DATE DEFAULT NULL,

        occupancy_status ENUM('self_occupied','rented','empty') DEFAULT 'empty',

        status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',

        admin_notes TEXT DEFAULT NULL,

        submitted_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        reviewed_by BIGINT UNSIGNED DEFAULT NULL,
        reviewed_on DATETIME DEFAULT NULL,

        PRIMARY KEY (id),

        KEY wp_user_id_idx (wp_user_id),
        KEY flat_id_idx (flat_id),
        KEY status_idx (status)
    ) $charset_collate;";

    dbDelta( $sql_profiles );


    /*
     * 2. OWNER DOCUMENTS TABLE
     */
    $documents_table = $wpdb->prefix . 'torna_owner_documents';

    $sql_documents = "CREATE TABLE $documents_table (
        document_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,

        wp_user_id BIGINT UNSIGNED NOT NULL,
        flat_id BIGINT UNSIGNED NOT NULL,

        document_type ENUM('possession_slip','rent_agreement','police_verification') NOT NULL,

        attachment_id BIGINT UNSIGNED NOT NULL,

        uploaded_on DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

        is_verified TINYINT(1) NOT NULL DEFAULT 0,
        verified_by BIGINT UNSIGNED DEFAULT NULL,
        verified_on DATETIME DEFAULT NULL,

        PRIMARY KEY (document_id),

        KEY wp_user_id_idx (wp_user_id),
        KEY flat_id_idx (flat_id),
        KEY doc_type_idx (document_type),
        KEY verified_idx (is_verified)
    ) $charset_collate;";

    dbDelta( $sql_documents );
}


