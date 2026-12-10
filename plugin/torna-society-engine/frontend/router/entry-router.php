<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * FRONTEND ENTRY ROUTER
 * Runs BEFORE theme renders
 */
add_action('template_redirect', function () {

    // 🔒 HARD STOPS — NEVER interfere with system flows
    if (
        is_admin()
        || wp_doing_ajax()
        || ( defined('REST_REQUEST') && REST_REQUEST )
        || is_preview()
        || is_customize_preview()
        || is_page('login')   // 🚨 THIS WAS MISSING
    ) {
        return;
    }

    if ( ! is_page('entry') ) {
        return;
    }

    if ( ! is_user_logged_in() ) {
        return; // Let WordPress show login naturally
    }

    $flat_ids = torna_get_user_flat_ids();

    if ( ! is_array($flat_ids) || empty($flat_ids) ) {
        wp_safe_redirect( site_url('/no-flat') );
        exit;
    }

    if ( count($flat_ids) > 1 ) {
        wp_safe_redirect( site_url('/select-flat') );
        exit;
    }

    wp_safe_redirect( site_url('/app') );
    exit;
});

