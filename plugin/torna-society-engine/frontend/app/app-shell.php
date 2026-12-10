<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * FRONTEND APP SHELL
 * This is the permanent UI container for logged-in users
 * with a resolved flat context.
 */
add_action('template_redirect', function () {

    if (
        is_admin()
        || wp_doing_ajax()
        || ( defined('REST_REQUEST') && REST_REQUEST )
        || is_preview()
        || is_customize_preview()
        || is_page('login')   // 🚨 critical
    ) {
        return;
    }

    if ( ! is_page('app') ) {
        return;
    }

    if ( ! is_user_logged_in() ) {
        return; // WordPress handles auth
    }

    $flat_ids = torna_get_user_flat_ids();

    if ( ! is_array($flat_ids) || count($flat_ids) !== 1 ) {
        wp_safe_redirect( site_url('/entry') );
        exit;
    }
});
;


function torna_frontend_app_shell() {

    if ( ! is_user_logged_in() ) {
        wp_safe_redirect( site_url('/login') );
        exit;
    }

    /**
     * Flat resolution (FROZEN backend logic)
     */
    $flat_ids = torna_get_user_flat_ids();

    // Safety: no flat or multiple flats should never reach here
    if ( ! is_array($flat_ids) || count($flat_ids) !== 1 ) {
        wp_safe_redirect( site_url('/entry') );
        exit;
    }

    $flat_id = (int) $flat_ids[0];

    // Minimal flat identity (display only)
    $flat_number = torna_get_flat_number( $flat_id );

    ob_start();
    ?>

    <div class="torna-app">

        <!-- TOP IDENTITY BAR -->
        <div class="torna-app-top">
            <div class="torna-flat-info">
                <strong>Flat <?php echo esc_html($flat_number); ?></strong>
                <span class="torna-flat-sub">Your Home</span>
            </div>
        </div>

        <!-- CONTENT AREA -->
        <div class="torna-app-content">
            <?php
            /**
             * Placeholder content for now
             * Next steps will replace this dynamically
             */
            ?>
            <div class="torna-card">
                App shell loaded successfully.<br>
                Content modules will appear here.
            </div>
        </div>

        <!-- BOTTOM NAVIGATION -->
        <div class="torna-app-nav">

            <a href="<?php echo site_url('/app'); ?>" class="torna-nav-item active">
                <span>🏠</span>
                <small>Home</small>
            </a>

            <a href="#" class="torna-nav-item">
                <span>📄</span>
                <small>Bills</small>
            </a>

            <a href="#" class="torna-nav-item">
                <span>💳</span>
                <small>Payments</small>
            </a>

            <a href="#" class="torna-nav-item">
                <span>📊</span>
                <small>Ledger</small>
            </a>

            <a href="#" class="torna-nav-item">
                <span>☰</span>
                <small>More</small>
            </a>

        </div>

    </div>

    <?php
    return ob_get_clean();
}

add_shortcode('torna_app', 'torna_frontend_app_shell');
