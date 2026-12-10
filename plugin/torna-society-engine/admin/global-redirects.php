<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Global redirect handler for Torna
 * Prevents blank pages after POST / GET actions
 */
add_action( 'admin_init', 'torna_global_redirect_handler', 1 );

function torna_global_redirect_handler() {

    // Only in admin
    if ( ! is_admin() ) {
        return;
    }

    // If headers already sent, do nothing
    if ( headers_sent() ) {
        return;
    }

    /**
     * Pattern:
     * - After any successful action, append ?torna_done=1
     * - This handler safely redirects to clean URL
     */

    if ( isset( $_GET['torna_done'] ) ) {

        $page = sanitize_text_field( $_GET['page'] ?? 'torna-dashboard' );

        // Preserve important context
        $allowed_params = [
            'page',
            'flat_id',
            'bill_id',
            'payment_id',
        ];

        $args = [];

        foreach ( $allowed_params as $param ) {
            if ( isset( $_GET[ $param ] ) ) {
                $args[ $param ] = sanitize_text_field( $_GET[ $param ] );
            }
        }

        // Remove action flags
        unset( $args['torna_done'] );

        wp_redirect(
            add_query_arg( $args, admin_url( 'admin.php' ) )
        );
        exit;
    }
}
