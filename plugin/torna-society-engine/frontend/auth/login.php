<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Frontend Sign-In Screen (PURE UI)
 */
function torna_frontend_signin_shortcode() {

    // ❌ NO REDIRECTS
    // ❌ NO GUARDS
    // ❌ NO EXITS

    ob_start();
    ?>

    <div class="torna-login-wrapper">

        <div class="torna-login-card">
            <h1 class="torna-login-title">Welcome Home</h1>
            <p class="torna-login-subtitle">
                Sign in to access your apartment
            </p>

            <?php
            wp_login_form([
                'redirect' => site_url('/entry'),
                'remember' => true,
            ]);
            ?>

            <div class="torna-login-footer">
                <a href="<?php echo esc_url( wp_lostpassword_url() ); ?>">
                    Forgot password?
                </a>
            </div>
        </div>

    </div>

    <?php
    return ob_get_clean();
}

add_shortcode('torna_signin', 'torna_frontend_signin_shortcode');
