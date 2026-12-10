<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * On User Register - Create or Link Owner Record
 */
function torna_handle_new_user_registration($user_id) {

    if (!$user_id) {
        return;
    }

    $user = get_user_by('ID', $user_id);
    if (!$user) {
        return;
    }

    // Only act for subscribers
    if (!in_array('subscriber', $user->roles)) {
        return;
    }

    torna_reconcile_owner_with_user($user_id);
}
add_action('user_register', 'torna_handle_new_user_registration');


/**
 * Reconcile WP User with Torna Owner
 */
function torna_reconcile_owner_with_user($wp_user_id) {

    global $wpdb;

    $owners_table = $wpdb->prefix . 'torna_owners';

    $user = get_user_by('ID', $wp_user_id);
    if (!$user) {
        return;
    }

    $email = strtolower(trim($user->user_email));
    $first = sanitize_text_field($user->first_name);
    $last  = sanitize_text_field($user->last_name);
    $name  = trim($first . ' ' . $last);

    $mobile = get_user_meta($wp_user_id, 'mobile', true);

    // 1️⃣ Already linked?
    $existing_by_user = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT owner_id FROM $owners_table WHERE wp_user_id = %d LIMIT 1",
            $wp_user_id
        )
    );

    if ($existing_by_user) {
        return;
    }

    // 2️⃣ Try match by email
    $existing_by_email = $wpdb->get_row(
        $wpdb->prepare(
            "SELECT owner_id, wp_user_id FROM $owners_table WHERE LOWER(email) = %s LIMIT 1",
            $email
        )
    );

    if ($existing_by_email) {

        // Already linked to someone else → do nothing
        if (!empty($existing_by_email->wp_user_id)) {
            return;
        }

        $wpdb->update(
            $owners_table,
            [
                'wp_user_id' => $wp_user_id,
                'owner_name' => $name,
                'mobile'     => $mobile,
                'is_active'  => 0
            ],
            ['owner_id' => $existing_by_email->owner_id],
            ['%d','%s','%s','%d'],
            ['%d']
        );

        return;
    }

    // 3️⃣ Create new owner
    $wpdb->insert(
        $owners_table,
        [
            'owner_name' => $name,
            'owner_type' => 'individual',
            'mobile'     => $mobile,
            'email'      => $email,
            'wp_user_id' => $wp_user_id,
            'is_active'  => 0
        ],
        [
            '%s','%s','%s','%s','%d','%d'
        ]
    );
}

/**
 * Sync Owner Record When Profile Updates
 */
function torna_sync_owner_on_profile_update($user_id) {

    global $wpdb;

    $owners_table = $wpdb->prefix . 'torna_owners';

    $user = get_user_by('ID', $user_id);
    if (!$user) {
        return;
    }

    $email = strtolower(trim($user->user_email));
    $first = sanitize_text_field($user->first_name);
    $last  = sanitize_text_field($user->last_name);
    $name  = trim($first . ' ' . $last);

    $mobile = get_user_meta($user_id, 'mobile', true);

    $wpdb->update(
        $owners_table,
        [
            'owner_name' => $name,
            'email'      => $email,
            'mobile'     => $mobile
        ],
        ['wp_user_id' => $user_id],
        ['%s','%s','%s'],
        ['%d']
    );
}
add_action('profile_update', 'torna_sync_owner_on_profile_update');
