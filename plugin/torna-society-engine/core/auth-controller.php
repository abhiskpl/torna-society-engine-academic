<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render Torna Register Form
 */
function torna_render_register_form() {

    if (is_user_logged_in()) {
        return '<div class="torna-auth-app">
                    <div class="torna-auth-surface">
                        <div class="torna-success-card">
                            <div class="torna-success-title">You are already logged in.</div>
                            <div class="torna-success-sub">No need to create another account.</div>
                        </div>
                    </div>
                </div>';
    }
    
    $prefill_email = '';
    
    if ( isset($_GET['email']) ) {
        $prefill_email = sanitize_email( $_GET['email'] );
    }

    ob_start();
    ?>

    <div class="torna-auth-app">
        <div class="torna-auth-surface">

            <div class="torna-auth-brand-title">Welcome to Torna CHS (P)</div>
            <div class="torna-auth-brand-sub">
            Create secure access to your society dashboard
            </div>

            <form method="POST">

                <?php wp_nonce_field('torna_register_action', 'torna_register_nonce'); ?>

                <div class="torna-auth-section">
                    <div class="torna-auth-section-title">Personal Details</div>

                    <div class="torna-field">
                        <label>First Name</label>
                        <input type="text" name="first_name" required>
                    </div>

                    <div class="torna-field">
                        <label>Last Name</label>
                        <input type="text" name="last_name">
                    </div>
                </div>

                <div class="torna-auth-section">
                    <div class="torna-auth-section-title">Account Details</div>

                    <div class="torna-field">
                        <label>Email Address</label>
                        <input 
                            type="email" 
                            name="email" 
                            value="<?php echo esc_attr( $prefill_email ); ?>"
                            <?php echo $prefill_email ? 'readonly' : ''; ?>
                            required
                        >
                    </div>

                    <div class="torna-field">
                        <label>Mobile Number</label>
                        <input type="text" name="mobile">
                    </div>

                    <div class="torna-field">
                        <label>Password</label>
                        <input type="password" name="password" required>
                        <p style="font-size:12px;color:#64748b;margin-top:6px;">
                        Your account will be verified before activation.
                        </p>
                    </div>
                </div>

                <div class="torna-auth-actions">
                    <button type="submit" class="torna-btn-primary torna-btn-large">
                        Register
                    </button>
                </div>
                
                <div class="torna-auth-divider">or</div>

                <div class="torna-auth-alt">
                    Already registered?
                    <a href="<?php echo esc_url(home_url('/torna-signin/')); ?>">
                        Sign In
                    </a>
                </div>

            </form>

        </div>
    </div>

    <?php
    return ob_get_clean();
}

add_shortcode('torna_register', 'torna_render_register_form');

/**
 * Handle Torna Register Submission
 */
function torna_handle_register_submission() {

    if (!isset($_POST['torna_register_nonce'])) {
        return;
    }

    if (!wp_verify_nonce($_POST['torna_register_nonce'], 'torna_register_action')) {
        wp_die('Security verification failed.');
    }

    $first_name = sanitize_text_field($_POST['first_name'] ?? '');
    $last_name  = sanitize_text_field($_POST['last_name'] ?? '');
    $email      = sanitize_email($_POST['email'] ?? '');
    $mobile     = preg_replace('/[^0-9]/', '', $_POST['mobile'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (empty($first_name) || empty($email) || empty($password)) {
        wp_die('Required fields are missing.');
    }

    if (!is_email($email)) {
        wp_die('Invalid email address.');
    }

    if (email_exists($email)) {
        wp_die('Email already registered.');
    }

    if (strlen($password) < 6) {
        wp_die('Password must be at least 6 characters.');
    }

    // Create WP user
    global $wpdb;
    
    $owners_table = $wpdb->prefix . 'torna_owners';
    
    $normalized_email = strtolower(trim($email));
    
    /* ==========================
       CHECK IF OWNER EXISTS
    ========================== */
    
    $owner_exists = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT owner_id 
             FROM $owners_table 
             WHERE LOWER(email) = %s 
             LIMIT 1",
            $normalized_email
        )
    );
    
    /* ==========================
       DECIDE ROLE
    ========================== */
    
    $user_role = $owner_exists ? 'torna_owner' : 'subscriber';
    
    /* ==========================
       CREATE WP USER
    ========================== */
    
    $user_id = wp_insert_user([
        'user_login' => $email,
        'user_email' => $email,
        'user_pass'  => $password,
        'first_name' => $first_name,
        'last_name'  => $last_name,
        'role'       => $user_role
    ]);

    if (is_wp_error($user_id)) {
        wp_die($user_id->get_error_message());
    }

    // Save mobile first
    if (!empty($mobile)) {
        update_user_meta($user_id, 'mobile', $mobile);
    }

    /**
     * Force sync after mobile is saved
     * This ensures owner table gets updated correctly
     */
    if (function_exists('torna_sync_owner_on_profile_update')) {
        torna_sync_owner_on_profile_update($user_id);
    }

    // Auto login
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id);

    wp_redirect(torna_get_post_login_redirect($user_id));
    exit;
}


add_action('init', 'torna_handle_register_submission');

/**
 * Render Torna Sign In Form
 */
function torna_render_signin_form() {

    if ( is_user_logged_in() ) {
        return '
        <div class="torna-auth-app">
            <div class="torna-auth-surface">
                <div class="torna-success-card">
                    <div class="torna-success-title">You are already logged in.</div>
                    <div class="torna-success-sub">Access your dashboard from the menu.</div>
                </div>
            </div>
        </div>';
    }

    $error = isset($_GET['login']) && $_GET['login'] === 'failed';

    ob_start();
    ?>

    <div class="torna-auth-app">
        <div class="torna-auth-surface">

            <div class="torna-auth-brand">
                <div class="torna-auth-brand-title">Torna Society Portal</div>
                <div class="torna-auth-brand-sub">
                    Secure access for verified residents
                </div>
            </div>

            <?php if ( $error ) : ?>
                <div class="torna-error-card">
                    Invalid email or password. Please try again.
                </div>
            <?php endif; ?>

            <form method="POST" class="torna-auth-form">

                <?php wp_nonce_field('torna_signin_action', 'torna_signin_nonce'); ?>

                <div class="torna-auth-section">

                    <div class="torna-field">
                        <label for="torna-email">Email Address</label>
                        <input 
                            type="email" 
                            id="torna-email"
                            name="email" 
                            required
                            autocomplete="email"
                        >
                    </div>

                    <div class="torna-field">
                        <label for="torna-password">Password</label>
                        <input 
                            type="password" 
                            id="torna-password"
                            name="password" 
                            required
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="torna-auth-row">
                        <label class="torna-checkbox">
                            <input type="checkbox" name="remember_me" value="1">
                            <span>Remember me</span>
                        </label>

                        <a class="torna-forgot-link" href="<?php echo esc_url( wp_lostpassword_url() ); ?>">
                            Forgot password?
                        </a>
                    </div>

                </div>

                <div class="torna-auth-actions">
                    <button type="submit" class="torna-btn-primary torna-btn-large">
                        Sign In
                    </button>
                </div>

                <div class="torna-auth-alt">
                    New to the society portal?
                    <a href="<?php echo esc_url( home_url('/torna-register/') ); ?>">
                        Create Account
                    </a>
                </div>

            </form>

        </div>
    </div>

    <?php
    return ob_get_clean();
}

add_shortcode('torna_signin', 'torna_render_signin_form');

/**
 * Handle Torna Sign In Submission
 */
function torna_handle_signin_submission() {

    if (!isset($_POST['torna_signin_nonce'])) {
        return;
    }

    if (!wp_verify_nonce($_POST['torna_signin_nonce'], 'torna_signin_action')) {
        wp_die('Security verification failed.');
    }

    $email    = sanitize_email($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        wp_die('Email and password are required.');
    }

    if (!is_email($email)) {
        wp_die('Invalid email format.');
    }

    $creds = [
        'user_login'    => $email,
        'user_password' => $password,
        'remember'      => true
    ];

    $user = wp_signon($creds, false);

    if (is_wp_error($user)) {
        wp_die('Invalid credentials.');
    }

    // Successful login
    wp_set_current_user($user->ID);
    wp_set_auth_cookie($user->ID);
    
    wp_redirect(torna_get_post_login_redirect($user->ID));
    exit;
}

add_action('init', 'torna_handle_signin_submission');

/**
 * Determine Post-Login Redirect URL
 */
function torna_get_post_login_redirect($user_id) {

    $user = get_user_by('ID', $user_id);
    if (!$user) {
        return home_url();
    }

    // Admin always go to wp-admin
    if (in_array('administrator', $user->roles)) {
        return admin_url();
    }

    // Core / Manager / Committee
    if (
        in_array('torna_core', $user->roles) ||
        in_array('torna_manager', $user->roles) ||
        in_array('torna_committee', $user->roles)
    ) {
        return admin_url('admin.php?page=torna-dashboard');
    }

    // Owner
    if (in_array('torna_owner', $user->roles)) {

        if (function_exists('torna_get_user_flat_ids')) {

            $flats = torna_get_user_flat_ids();

            if (!empty($flats)) {
                return admin_url('admin.php?page=torna-my-flat');
            }
        }

        return home_url('/torna-pending/');
    }

    // Subscriber (default new user)
    return home_url('/torna-pending/');
}

/**
 * Render Torna Pending Page
 */
function torna_render_pending_page() {

    if (!is_user_logged_in()) {
        wp_redirect(home_url('/torna-signin/'));
        exit;
    }

    $user = wp_get_current_user();

    // If admin or elevated role, redirect immediately
    if (
        in_array('administrator', $user->roles) ||
        in_array('torna_core', $user->roles) ||
        in_array('torna_manager', $user->roles) ||
        in_array('torna_committee', $user->roles)
    ) {
        wp_redirect(torna_get_post_login_redirect($user->ID));
        exit;
    }

    // If owner with flat, redirect to My Flat
    if (in_array('torna_owner', $user->roles)) {

        if (function_exists('torna_get_user_flat_ids')) {
            $flats = torna_get_user_flat_ids();

            if (!empty($flats)) {
                wp_redirect(admin_url('admin.php?page=torna-my-flat'));
                exit;
            }
        }
    }

    ob_start();
    ?>
    
    <div class="torna-auth-app">
        <div class="torna-auth-surface">
    
            <div class="torna-auth-brand">
                <div class="torna-auth-brand-title">Account Under Review</div>
                <div class="torna-auth-brand-sub">
                    Your registration is being verified by the society committee
                </div>
            </div>
    
            <div class="torna-pending-card">
    
                <div class="torna-pending-icon">
                    ⏳
                </div>
    
                <div class="torna-pending-title">
                    Registration Received
                </div>
    
                <div class="torna-pending-text">
                    Thank you for registering.  
                    Your account is currently awaiting approval and flat assignment.
                </div>
    
                <div class="torna-pending-steps">
                    <div>• Committee verifies your details</div>
                    <div>• Flat is assigned to your account</div>
                    <div>• Access is automatically activated</div>
                </div>
    
                <div class="torna-pending-note">
                    This usually takes 24–48 hours.
                </div>
    
            </div>
    
            <div class="torna-auth-actions">
                <a href="<?php echo esc_url(wp_logout_url(home_url('/torna-signin/'))); ?>" 
                   class="torna-btn-secondary torna-btn-large">
                    Log Out
                </a>
            </div>
    
        </div>
    </div>
    
    <?php
    return ob_get_clean();

}

add_shortcode('torna_pending', 'torna_render_pending_page');


