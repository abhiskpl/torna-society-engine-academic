<?php
/**
 * Plugin Name: Torna Society Engine
 * Plugin URI: https://devraiwebsolutions.in
 * Description: Core system for managing Torna proposed society data. Flat-centric, transparent and future-ready.
 * Version: 0.7.0
 * Author: Torna Society Tech Team
 * License: GPL2
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$base = plugin_dir_path( __FILE__ );

if ( file_exists( $base . 'core/' ) ) {}
if ( file_exists( $base . 'admin/' ) ) {}
if ( file_exists( $base . 'helper/' ) ) {}
if ( file_exists( $base . 'assets/' ) ) {}

require_once plugin_dir_path( __FILE__ ) . 'admin/dashboard-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/global-redirects.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/menus.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/owners-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/bills-payments-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/payments-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/reports-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/expenses-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/components-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/optional-components-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/my-flat-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/profile-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'admin/data-upload-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'core/roles.php';
require_once plugin_dir_path( __FILE__ ) . 'core/tables.php';
require_once plugin_dir_path( __FILE__ ) . 'core/ownership.php';
require_once plugin_dir_path( __FILE__ ) . 'core/billing.php';
require_once plugin_dir_path( __FILE__ ) . 'core/ledger-reports.php';
require_once plugin_dir_path( __FILE__ ) . 'core/onboarding-engine.php';
require_once plugin_dir_path( __FILE__ ) . 'core/auth-controller.php';
require_once plugin_dir_path( __FILE__ ) . 'helper/helpers.php';
require_once plugin_dir_path( __FILE__ ) . 'helper/print-exports.php';


register_activation_hook( __FILE__, 'torna_engine_activate' );

register_activation_hook( __FILE__, 'torna_register_roles' );


/**
 * -------------------------------------------------------
 * TORNA ADMIN ASSETS (GLOBAL)
 * Ensures CSS always loads inside wp-admin
 * -------------------------------------------------------
 */
add_action('admin_enqueue_scripts','torna_admin_assets');

function torna_admin_assets(){

    wp_enqueue_style(
        'torna-ui',
        plugin_dir_url(__FILE__) . 'assets/style.css',
        array(),
        filemtime(plugin_dir_path(__FILE__) . 'assets/style.css')
    );

    wp_enqueue_script(
        'chartjs',
        'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
        array(),
        '4.4.1',
        true
    );

}

/**
 * -------------------------------------------------------
 * TORNA FRONTEND ASSETS
 * -------------------------------------------------------
 */
add_action( 'wp_enqueue_scripts', 'torna_enqueue_frontend_assets' );

function torna_enqueue_frontend_assets() {

    $base_url  = plugin_dir_url( __FILE__ );
    $base_path = plugin_dir_path( __FILE__ );

    wp_enqueue_style(
        'torna-frontend-style',
        $base_url . 'assets/front-style.css',
        array(),
        filemtime( $base_path . 'assets/front-style.css' )
    );

}


add_filter( 'login_redirect', 'torna_custom_login_redirect', 10, 3 );

function torna_custom_login_redirect( $redirect_to, $requested_redirect_to, $user ) {

    if ( ! $user || is_wp_error( $user ) ) {
        return $redirect_to;
    }

    // Always send Torna roles to Torna dashboard
    $torna_roles = [
        'torna_owner',
        'torna_manager',
        'torna_committee',
        'torna_core',
        'administrator'
    ];

    if ( array_intersect( $torna_roles, (array) $user->roles ) ) {
        return admin_url( 'admin.php?page=torna-dashboard' );
    }

    // Default fallback
    return $redirect_to;
}

add_action( 'admin_init', 'torna_block_default_dashboard' );

function torna_block_default_dashboard() {

    if ( ! is_admin() ) {
        return;
    }

    if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) {
        return;
    }

    global $pagenow;

    if ( $pagenow === 'index.php' ) {

        if ( current_user_can( 'torna_view_own_data' ) ||
             current_user_can( 'torna_view_all_data' ) ) {

            wp_redirect( admin_url( 'admin.php?page=torna-dashboard' ) );
            exit;
        }
    }
}

add_action( 'admin_menu', 'torna_cleanup_admin_menu', 999 );

function torna_cleanup_admin_menu() {

    if ( current_user_can( 'administrator' ) ) {
        return; // Do not affect admin
    }

    // Remove default WordPress menus
    remove_menu_page( 'index.php' );                 // Dashboard
    remove_menu_page( 'edit.php' );                  // Posts
    remove_menu_page( 'upload.php' );                // Media
    remove_menu_page( 'edit.php?post_type=page' );  // Pages
    remove_menu_page( 'edit-comments.php' );         // Comments
    remove_menu_page( 'themes.php' );                // Appearance
    remove_menu_page( 'plugins.php' );               // Plugins
    remove_menu_page( 'users.php' );                 // Users
    remove_menu_page( 'tools.php' );                 // Tools
    remove_menu_page( 'options-general.php' );      // Settings
}

add_action( 'admin_bar_menu', 'torna_cleanup_admin_bar', 999 );

function torna_cleanup_admin_bar( $wp_admin_bar ) {

    if ( current_user_can( 'administrator' ) ) {
        return;
    }

    $wp_admin_bar->remove_node( 'wp-logo' );
    $wp_admin_bar->remove_node( 'about' );
    $wp_admin_bar->remove_node( 'wporg' );
    $wp_admin_bar->remove_node( 'documentation' );
    $wp_admin_bar->remove_node( 'support-forums' );
    $wp_admin_bar->remove_node( 'feedback' );
    $wp_admin_bar->remove_node( 'updates' );
    $wp_admin_bar->remove_node( 'comments' );
    $wp_admin_bar->remove_node( 'new-content' );
}

add_filter( 'logout_redirect', 'torna_custom_logout_redirect', 10, 3 );

function torna_custom_logout_redirect( $redirect_to, $requested_redirect_to, $user ) {

    // Always send users to home page after logout
    return home_url( '/' );
}
