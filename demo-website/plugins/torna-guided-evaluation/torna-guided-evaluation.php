<?php
/**
 * Plugin Name: Torna Guided Evaluation Access
 * Description: Secure, server-side role selection and evaluation login for the Torna Society Engine demonstration.
 * Version: 1.1.0
 * Requires at least: 6.7
 * Requires PHP: 7.2
 * Text Domain: torna-guided-evaluation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Torna_Guided_Evaluation_Access {
	const VERSION = '1.1.0';
	const OPTION_KEY = 'torna_guided_evaluation_accounts';
	const SETUP_PAGE = 'torna-guided-evaluation';
	const SAVE_ACTION = 'torna_guided_evaluation_save_accounts';
	const SHORTCODE = 'torna_guided_evaluation';
	const MARKER = '<!-- TORNA_GUIDED_EVALUATION_SHORTCODE -->';
	const ACTION = 'torna_guided_evaluation_login';
	const NONCE_ACTION = 'torna_guided_evaluation_login';
	const NONCE_FIELD = 'torna_guided_evaluation_nonce';
	const ERROR_QUERY = 'torna_eval_error';
	const MAX_FAILURES = 10;
	const WINDOW_SECONDS = 900;

	/** Register the public login integration and Administrator-only setup page. */
	public static function init() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render' ) );
		add_filter( 'render_block', array( __CLASS__, 'replace_template_marker' ), 20, 2 );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle_login' ) );
		add_action( 'admin_menu', array( __CLASS__, 'register_setup_page' ) );
		add_action( 'admin_post_' . self::SAVE_ACTION, array( __CLASS__, 'save_setup' ) );
	}

	/** Fixed role definitions are checked against live WordPress capabilities. */
	private static function role_definitions() {
		return array(
			'administrator' => array(
				'label' => 'Administrator',
				'wp_role' => 'administrator',
				'description' => 'Access application administration and configuration.',
				'capabilities' => array(),
			),
			'core' => array(
				'label' => 'Core Committee',
				'wp_role' => 'torna_core',
				'description' => 'Explore society management and financial oversight.',
				'capabilities' => array( 'torna_view_all_data', 'torna_view_own_data', 'torna_manage_owners', 'torna_prepare_bills', 'torna_publish_bills', 'torna_manage_payments', 'torna_view_reports', 'torna_export_data', 'torna_print_documents' ),
			),
			'manager' => array(
				'label' => 'Manager',
				'wp_role' => 'torna_manager',
				'description' => 'Explore maintenance billing and payment management.',
				'capabilities' => array( 'torna_view_all_data', 'torna_view_own_data', 'torna_prepare_bills', 'torna_manage_payments' ),
			),
			'committee' => array(
				'label' => 'Committee Member',
				'wp_role' => 'torna_committee',
				'description' => 'Review society records and financial reports.',
				'capabilities' => array( 'torna_view_all_data', 'torna_view_own_data', 'torna_view_reports' ),
			),
			'owner' => array(
				'label' => 'Owner',
				'wp_role' => 'torna_owner',
				'description' => 'View flat details, maintenance bills and payment history.',
				'capabilities' => array( 'torna_view_own_data' ),
			),
		);
	}

	/** Add the account management screen under Settings; only manage_options users see it. */
	public static function register_setup_page() {
		add_options_page(
			__( 'Guided Evaluation Setup', 'torna-guided-evaluation' ),
			__( 'Guided Evaluation', 'torna-guided-evaluation' ),
			'manage_options',
			self::SETUP_PAGE,
			array( __CLASS__, 'render_setup_page' )
		);
	}

	/** Return role-specific account IDs from the existing wp-config.php constants. */
	private static function configured_ids() {
		$ids = array();
		if ( defined( 'TORNA_EVALUATION_ADMIN_USER_ID' ) ) {
			$ids['administrator'] = absint( TORNA_EVALUATION_ADMIN_USER_ID );
		}

		$allowlist = defined( 'TORNA_EVALUATION_AUTO_USER_IDS' ) && is_array( TORNA_EVALUATION_AUTO_USER_IDS )
			? TORNA_EVALUATION_AUTO_USER_IDS
			: array();
		foreach ( array( 'core', 'manager', 'committee', 'owner' ) as $role_key ) {
			if ( isset( $allowlist[ $role_key ] ) ) {
				$ids[ $role_key ] = absint( $allowlist[ $role_key ] );
			}
		}
		return $ids;
	}

	/** Opaque, stable token for legacy config entries; user IDs never enter public markup. */
	private static function account_token( $role_key, $user_id ) {
		return substr( hash_hmac( 'sha256', $role_key . ':' . absint( $user_id ), wp_salt( 'auth' ) ), 0, 40 );
	}

	/** Build the original five-account configuration when no Setup list has been saved. */
	private static function default_accounts() {
		$accounts = array();
		$position = 1;
		foreach ( self::configured_ids() as $expected_role => $user_id ) {
			if ( ! $user_id ) {
				continue;
			}
			$user = get_user_by( 'id', $user_id );
			if ( ! $user instanceof WP_User || ! self::user_is_eligible_for_role( $user, $expected_role ) ) {
				continue;
			}
			$token = self::account_token( $expected_role, $user_id );
			$accounts[ $token ] = array(
				'user_id' => (int) $user_id,
				'label' => self::role_definitions()[ $expected_role ]['label'],
				'enabled' => 1,
				'position' => $position++,
			);
		}
		return $accounts;
	}

	/** Load saved Setup entries, or fall back to the existing five wp-config mappings. */
	private static function accounts() {
		$saved = get_option( self::OPTION_KEY, null );
		if ( null === $saved ) {
			return self::default_accounts();
		}
		if ( ! is_array( $saved ) ) {
			return array();
		}

		$accounts = array();
		foreach ( $saved as $token => $entry ) {
			$token = sanitize_key( $token );
			if ( ! $token || ! is_array( $entry ) || empty( $entry['user_id'] ) ) {
				continue;
			}
			$accounts[ $token ] = array(
				'user_id' => absint( $entry['user_id'] ),
				'label' => isset( $entry['label'] ) ? sanitize_text_field( $entry['label'] ) : '',
				'enabled' => empty( $entry['enabled'] ) ? 0 : 1,
				'position' => isset( $entry['position'] ) ? absint( $entry['position'] ) : count( $accounts ) + 1,
			);
		}
		self::sort_accounts( $accounts );
		return $accounts;
	}

	/** Keep entry ordering stable when positions tie. */
	private static function sort_accounts( &$accounts ) {
		uasort(
			$accounts,
			static function ( $left, $right ) {
				return (int) $left['position'] <=> (int) $right['position'];
			}
		);
	}

	/** Resolve an eligible role for a user without changing the user's stored roles. */
	private static function role_key_for_user( $user ) {
		if ( ! $user instanceof WP_User ) {
			return false;
		}
		if ( in_array( 'administrator', (array) $user->roles, true ) && user_can( $user, 'manage_options' ) ) {
			return 'administrator';
		}
		foreach ( self::role_definitions() as $role_key => $definition ) {
			if ( 'administrator' === $role_key ) {
				continue;
			}
			if ( self::user_is_eligible_for_role( $user, $role_key ) ) {
				return $role_key;
			}
		}
		return false;
	}

	/** Verify exact role and access requirements before enabling an automatic account. */
	private static function user_is_eligible_for_role( $user, $role_key ) {
		$definitions = self::role_definitions();
		if ( ! $user instanceof WP_User || ! isset( $definitions[ $role_key ] ) ) {
			return false;
		}
		$definition = $definitions[ $role_key ];
		if ( 'administrator' === $role_key ) {
			return in_array( 'administrator', (array) $user->roles, true ) && user_can( $user, 'manage_options' );
		}

		if (
			count( (array) $user->roles ) !== 1
			|| ! in_array( $definition['wp_role'], (array) $user->roles, true )
			|| in_array( 'administrator', (array) $user->roles, true )
			|| user_can( $user, 'manage_options' )
			|| ( function_exists( 'is_super_admin' ) && is_super_admin( $user->ID ) )
		) {
			return false;
		}

		$forbidden_caps = array( 'activate_plugins', 'create_users', 'delete_plugins', 'delete_themes', 'delete_users', 'edit_plugins', 'edit_themes', 'edit_users', 'install_plugins', 'install_themes', 'manage_network', 'promote_users', 'switch_themes', 'update_core', 'update_plugins', 'update_themes' );
		foreach ( $forbidden_caps as $capability ) {
			if ( user_can( $user, $capability ) ) {
				return false;
			}
		}
		foreach ( $definition['capabilities'] as $capability ) {
			if ( ! user_can( $user, $capability ) ) {
				return false;
			}
		}
		if ( 'owner' === $role_key && ! self::owner_has_active_flat( $user->ID ) ) {
			return false;
		}
		return true;
	}

	/** Filter saved account entries to enabled, currently eligible users. */
	private static function enabled_accounts() {
		$enabled = array();
		foreach ( self::accounts() as $token => $entry ) {
			if ( empty( $entry['enabled'] ) ) {
				continue;
			}
			$user = get_user_by( 'id', $entry['user_id'] );
			$role_key = self::role_key_for_user( $user );
			if ( ! $role_key || ! self::user_is_eligible_for_role( $user, $role_key ) ) {
				continue;
			}
			$entry['token'] = $token;
			$entry['user'] = $user;
			$entry['role_key'] = $role_key;
			$entry['label'] = $entry['label'] ? $entry['label'] : self::role_definitions()[ $role_key ]['label'];
			$enabled[] = $entry;
		}
		return $enabled;
	}

	/** Read-only check that the selected owner has an active flat relationship. */
	private static function owner_has_active_flat( $user_id ) {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return false;
		}
		$owners_table = $wpdb->prefix . 'torna_owners';
		$ownerships_table = $wpdb->prefix . 'torna_flat_ownerships';
		$query = $wpdb->prepare(
			"SELECT 1 FROM {$ownerships_table} AS ownership
			 INNER JOIN {$owners_table} AS owner ON owner.owner_id = ownership.owner_id
			 WHERE owner.wp_user_id = %d AND owner.is_active = 1 AND ownership.is_active = 1 LIMIT 1",
			$user_id
		);
		return (bool) $wpdb->get_var( $query );
	}

	/** Render the Administrator-only account Setup interface. */
	public static function render_setup_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage guided evaluation accounts.', 'torna-guided-evaluation' ) );
		}

		$accounts = self::accounts();
		$assigned_ids = array();
		foreach ( $accounts as $entry ) {
			$assigned_ids[] = (int) $entry['user_id'];
		}
		$eligible_users = array();
		foreach ( get_users( array( 'orderby' => 'user_login', 'order' => 'ASC' ) ) as $user ) {
			if ( ! in_array( (int) $user->ID, $assigned_ids, true ) && self::role_key_for_user( $user ) ) {
				$eligible_users[] = $user;
			}
		}

		$notice = isset( $_GET['torna_setup_notice'] ) ? sanitize_key( wp_unslash( $_GET['torna_setup_notice'] ) ) : '';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Guided Evaluation Setup', 'torna-guided-evaluation' ); ?></h1>
			<p><?php esc_html_e( 'Choose existing WordPress accounts for the homepage evaluation dropdown. Account roles and permissions are not changed. Administrator accounts continue to require their WordPress password; eligible non-administrator accounts use server-side automatic sign-in.', 'torna-guided-evaluation' ); ?></p>
			<?php if ( 'saved' === $notice ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Guided evaluation accounts saved.', 'torna-guided-evaluation' ); ?></p></div><?php endif; ?>
			<?php if ( 'added' === $notice ) : ?><div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'The selected account was added.', 'torna-guided-evaluation' ); ?></p></div><?php endif; ?>
			<?php if ( 'exists' === $notice ) : ?><div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'That account is already in the evaluation list.', 'torna-guided-evaluation' ); ?></p></div><?php endif; ?>
			<?php if ( 'invalid' === $notice ) : ?><div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'Select an eligible existing account before adding it.', 'torna-guided-evaluation' ); ?></p></div><?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::SAVE_ACTION ); ?>">
				<?php wp_nonce_field( self::SAVE_ACTION ); ?>
				<h2><?php esc_html_e( 'Evaluation accounts', 'torna-guided-evaluation' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'WordPress account', 'torna-guided-evaluation' ); ?></th><th><?php esc_html_e( 'Role', 'torna-guided-evaluation' ); ?></th><th><?php esc_html_e( 'Homepage display label', 'torna-guided-evaluation' ); ?></th><th><?php esc_html_e( 'Order', 'torna-guided-evaluation' ); ?></th><th><?php esc_html_e( 'Enabled', 'torna-guided-evaluation' ); ?></th><th><?php esc_html_e( 'Remove', 'torna-guided-evaluation' ); ?></th></tr></thead>
					<tbody>
					<?php if ( empty( $accounts ) ) : ?>
						<tr><td colspan="6"><?php esc_html_e( 'No evaluation accounts are configured. Add an eligible existing account below.', 'torna-guided-evaluation' ); ?></td></tr>
					<?php endif; ?>
					<?php foreach ( $accounts as $token => $entry ) : ?>
						<?php $user = get_user_by( 'id', $entry['user_id'] ); $role_key = self::role_key_for_user( $user ); ?>
						<tr>
							<td><?php echo $user instanceof WP_User ? esc_html( $user->user_login ) : esc_html__( 'Unavailable account', 'torna-guided-evaluation' ); ?></td>
							<td><?php echo $role_key ? esc_html( self::role_definitions()[ $role_key ]['label'] ) : esc_html__( 'Not currently eligible', 'torna-guided-evaluation' ); ?></td>
							<td><label class="screen-reader-text" for="torna-label-<?php echo esc_attr( $token ); ?>"><?php esc_html_e( 'Homepage display label', 'torna-guided-evaluation' ); ?></label><input class="regular-text" id="torna-label-<?php echo esc_attr( $token ); ?>" type="text" maxlength="80" required name="accounts[<?php echo esc_attr( $token ); ?>][label]" value="<?php echo esc_attr( $entry['label'] ); ?>"></td>
							<td><label class="screen-reader-text" for="torna-position-<?php echo esc_attr( $token ); ?>"><?php esc_html_e( 'Display order', 'torna-guided-evaluation' ); ?></label><input id="torna-position-<?php echo esc_attr( $token ); ?>" type="number" min="1" step="1" class="small-text" name="accounts[<?php echo esc_attr( $token ); ?>][position]" value="<?php echo esc_attr( $entry['position'] ); ?>"></td>
							<td><label><input type="checkbox" name="accounts[<?php echo esc_attr( $token ); ?>][enabled]" value="1" <?php checked( ! empty( $entry['enabled'] ) ); ?>> <?php esc_html_e( 'Enabled', 'torna-guided-evaluation' ); ?></label></td>
							<td><label><input type="checkbox" name="remove[<?php echo esc_attr( $token ); ?>]" value="1"> <?php esc_html_e( 'Remove', 'torna-guided-evaluation' ); ?></label></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p class="submit"><button type="submit" class="button button-primary" name="torna_submit_action" value="save"><?php esc_html_e( 'Save Changes', 'torna-guided-evaluation' ); ?></button></p>
				<hr>
				<h2><?php esc_html_e( 'Add an existing account', 'torna-guided-evaluation' ); ?></h2>
				<label for="torna-add-account"><?php esc_html_e( 'Eligible WordPress account', 'torna-guided-evaluation' ); ?></label>
				<select id="torna-add-account" name="add_user_id">
					<option value="0"><?php esc_html_e( 'Select an account', 'torna-guided-evaluation' ); ?></option>
					<?php foreach ( $eligible_users as $eligible_user ) : $role_key = self::role_key_for_user( $eligible_user ); ?>
						<option value="<?php echo esc_attr( $eligible_user->ID ); ?>"><?php echo esc_html( $eligible_user->user_login . ' — ' . self::role_definitions()[ $role_key ]['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
				<p><label for="torna-add-label"><?php esc_html_e( 'Homepage display label', 'torna-guided-evaluation' ); ?></label> <input id="torna-add-label" type="text" maxlength="80" name="add_label" class="regular-text"></p>
				<p class="description"><?php esc_html_e( 'Only existing accounts with a supported role and required access are listed. An account already assigned to another role or with elevated WordPress permissions is not eligible for automatic sign-in.', 'torna-guided-evaluation' ); ?></p>
				<p><button type="submit" class="button" name="torna_submit_action" value="add"><?php esc_html_e( 'Add Selected Account', 'torna-guided-evaluation' ); ?></button></p>
			</form>
		</div>
		<?php
	}

	/** Save labels, enabled state, order, removals, and an optional existing account. */
	public static function save_setup() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage guided evaluation accounts.', 'torna-guided-evaluation' ) );
		}
		check_admin_referer( self::SAVE_ACTION );

		$existing = self::accounts();
		$submitted = isset( $_POST['accounts'] ) && is_array( $_POST['accounts'] ) ? wp_unslash( $_POST['accounts'] ) : array();
		$remove = isset( $_POST['remove'] ) && is_array( $_POST['remove'] ) ? wp_unslash( $_POST['remove'] ) : array();
		$accounts = array();
		$position = 1;
		foreach ( $existing as $token => $entry ) {
			if ( isset( $remove[ $token ] ) ) {
				continue;
			}
			$values = isset( $submitted[ $token ] ) && is_array( $submitted[ $token ] ) ? $submitted[ $token ] : array();
			$user = get_user_by( 'id', $entry['user_id'] );
			$role_key = self::role_key_for_user( $user );
			$label = isset( $values['label'] ) ? sanitize_text_field( $values['label'] ) : $entry['label'];
			if ( '' === $label ) {
				$label = $role_key ? self::role_definitions()[ $role_key ]['label'] : __( 'Evaluation account', 'torna-guided-evaluation' );
			}
			$requested_position = isset( $values['position'] ) ? absint( $values['position'] ) : $position;
			$accounts[ $token ] = array(
				'user_id' => (int) $entry['user_id'],
				'label' => $label,
				'enabled' => $role_key && isset( $values['enabled'] ) ? 1 : 0,
				'position' => $requested_position ? $requested_position : $position,
			);
			$position++;
		}

		$notice = 'saved';
		$submit_action = isset( $_POST['torna_submit_action'] ) ? sanitize_key( wp_unslash( $_POST['torna_submit_action'] ) ) : 'save';
		if ( 'add' === $submit_action ) {
			$new_user_id = isset( $_POST['add_user_id'] ) ? absint( $_POST['add_user_id'] ) : 0;
			$new_user = $new_user_id ? get_user_by( 'id', $new_user_id ) : false;
			$new_role = self::role_key_for_user( $new_user );
			$assigned_ids = array_map( 'intval', wp_list_pluck( $accounts, 'user_id' ) );
			if ( ! $new_role || in_array( $new_user_id, $assigned_ids, true ) ) {
				$notice = $new_user_id && in_array( $new_user_id, $assigned_ids, true ) ? 'exists' : 'invalid';
			} else {
				$token = wp_generate_uuid4();
				$new_label = isset( $_POST['add_label'] ) ? sanitize_text_field( wp_unslash( $_POST['add_label'] ) ) : '';
				$accounts[ $token ] = array(
					'user_id' => (int) $new_user_id,
					'label' => '' !== $new_label ? $new_label : self::role_definitions()[ $new_role ]['label'],
					'enabled' => 1,
					'position' => count( $accounts ) + 1,
				);
				$notice = 'added';
			}
		}

		self::sort_accounts( $accounts );
		update_option( self::OPTION_KEY, $accounts, false );
		$redirect = add_query_arg(
			array( 'page' => self::SETUP_PAGE, 'torna_setup_notice' => $notice ),
			admin_url( 'options-general.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/** Render the role picker, password controls, expandable instructions, or signed-in actions. */
	public static function render() {
		wp_enqueue_script(
			'torna-guided-evaluation',
			plugin_dir_url( __FILE__ ) . 'assets/guided-evaluation.js',
			array(),
			self::VERSION,
			true
		);

		$accounts = self::enabled_accounts();
		ob_start();
		?>
		<div class="evaluation-card">
			<div class="evaluation-copy">
				<div class="evaluation-heading">
					<span class="evaluation-icon" aria-hidden="true">✦</span>
					<div><p class="card-kicker">Step inside</p><h2 id="evaluation-title">Academic Demonstration</h2></div>
				</div>
				<p class="evaluation-intro">Guided evaluation of the Torna Society Engine</p>
				<details class="user-instructions">
					<summary>User Instructions</summary>
					<p>Select an evaluation account to explore the application. Administrator access requires the password provided in the project report. Other eligible demonstration accounts are accessible automatically. This academic demonstration uses synthetic data.</p>
				</details>
			</div>
			<div class="evaluation-controls">
				<?php if ( ! is_ssl() ) : ?>
					<p class="evaluation-error" role="alert">Sign-in is available only over HTTPS. <a href="<?php echo esc_url( set_url_scheme( home_url( '/' ), 'https' ) . '#evaluation' ); ?>">Open the secure site</a>.</p>
				<?php elseif ( is_user_logged_in() ) : ?>
					<div class="evaluation-auth-actions">
						<p class="evaluation-intro">You are signed in.</p>
						<a class="launch-button evaluation-dashboard-link" href="<?php echo esc_url( self::dashboard_url( wp_get_current_user() ) ); ?>">My Dashboard <span aria-hidden="true">→</span></a>
						<a class="evaluation-logout-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>">Log out</a>
					</div>
				<?php else : ?>
					<?php self::render_error(); ?>
					<form class="evaluation-form" data-torna-guided-evaluation method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
						<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>
						<label for="evaluation-role">Select evaluation account</label>
						<select id="evaluation-role" name="torna_evaluation_account" required aria-describedby="role-description evaluation-note">
							<option value="">Select evaluation account</option>
							<?php foreach ( $accounts as $account ) : ?>
								<?php $definition = self::role_definitions()[ $account['role_key'] ]; ?>
								<option value="<?php echo esc_attr( $account['token'] ); ?>" data-description="<?php echo esc_attr( $definition['description'] ); ?>" data-requires-password="<?php echo 'administrator' === $account['role_key'] ? 'true' : 'false'; ?>"><?php echo esc_html( $account['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="role-description" id="role-description" aria-live="polite">Choose an available evaluation account to see its access description.</p>
						<div class="evaluation-password" data-evaluation-password hidden>
							<label for="evaluation-password">Administrator password</label>
							<div class="evaluation-password-row">
								<input id="evaluation-password" name="torna_evaluation_password" type="password" autocomplete="current-password" disabled>
								<button type="button" class="evaluation-password-toggle" aria-controls="evaluation-password" aria-pressed="false">Show</button>
							</div>
						</div>
						<p class="evaluation-note" id="evaluation-note">Only Administrator accounts require a password. Other eligible accounts use automatic sign-in.</p>
						<button class="launch-button" data-evaluation-submit type="submit" disabled>Launch Application <span aria-hidden="true">→</span></button>
						<p class="evaluation-loading" data-evaluation-loading role="status" hidden><span class="evaluation-spinner" aria-hidden="true"></span>Signing in securely…</p>
					</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	private static function render_error() {
		$code = isset( $_GET[ self::ERROR_QUERY ] ) ? sanitize_key( wp_unslash( $_GET[ self::ERROR_QUERY ] ) ) : '';
		$messages = array(
			'invalid_credentials' => 'Sign-in failed. Check the password and try again.',
			'role_unavailable' => 'This evaluation account is not configured for this site.',
			'too_many_attempts' => 'Too many unsuccessful attempts. Please wait 15 minutes before trying again.',
			'https_required' => 'Secure HTTPS access is required to sign in.',
			'security_check' => 'This sign-in form expired. Reload the page and try again.',
			'role_required' => 'Select an available evaluation account first.',
		);
		if ( isset( $messages[ $code ] ) ) {
			echo '<p class="evaluation-error" role="alert">' . esc_html( $messages[ $code ] ) . '</p>';
		}
	}

	/** Resolve an enabled account token on the server and perform the configured login flow. */
	public static function handle_login() {
		if ( is_user_logged_in() ) {
			wp_safe_redirect( self::dashboard_url( wp_get_current_user() ), 303 );
			exit;
		}
		$nonce = isset( $_POST[ self::NONCE_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ) : '';
		if ( ! $nonce || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			self::redirect_error( 'security_check' );
		}
		if ( ! is_ssl() ) {
			self::redirect_error( 'https_required' );
		}
		$rate_key = self::rate_limit_key();
		$failures = (int) get_transient( $rate_key );
		if ( $failures >= self::MAX_FAILURES ) {
			self::redirect_error( 'too_many_attempts' );
		}

		$token = isset( $_POST['torna_evaluation_account'] ) ? sanitize_key( wp_unslash( $_POST['torna_evaluation_account'] ) ) : '';
		$account = false;
		foreach ( self::enabled_accounts() as $candidate ) {
			if ( hash_equals( $candidate['token'], $token ) ) {
				$account = $candidate;
				break;
			}
		}
		if ( ! $account ) {
			self::record_failure( $rate_key, $failures );
			self::redirect_error( 'role_required' );
		}
		$user = $account['user'];
		if ( 'administrator' === $account['role_key'] ) {
			$password = isset( $_POST['torna_evaluation_password'] ) ? (string) wp_unslash( $_POST['torna_evaluation_password'] ) : '';
			if ( '' === $password ) {
				self::record_failure( $rate_key, $failures );
				self::redirect_error( 'invalid_credentials' );
			}
			$authenticated = wp_signon(
				array(
					'user_login' => $user->user_login,
					'user_password' => $password,
					'remember' => false,
				),
				true
			);
			unset( $password );
			if ( is_wp_error( $authenticated ) || (int) $authenticated->ID !== (int) $user->ID ) {
				self::record_failure( $rate_key, $failures );
				self::redirect_error( 'invalid_credentials' );
			}
			$user = $authenticated;
		} else {
			wp_set_current_user( $user->ID );
			wp_set_auth_cookie( $user->ID, false, true );
			do_action( 'wp_login', $user->user_login, $user );
		}
		delete_transient( $rate_key );
		wp_safe_redirect( self::dashboard_url( $user ), 303 );
		exit;
	}

	private static function record_failure( $key, $failures ) {
		set_transient( $key, (int) $failures + 1, self::WINDOW_SECONDS );
	}

	private static function rate_limit_key() {
		$remote_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : 'unknown';
		$secret = wp_salt( 'auth' );
		return 'torna_eval_' . substr( hash_hmac( 'sha256', $remote_ip, $secret ), 0, 32 );
	}

	private static function redirect_error( $error_code ) {
		$url = add_query_arg( self::ERROR_QUERY, sanitize_key( $error_code ), home_url( '/' ) ) . '#evaluation';
		wp_safe_redirect( $url, 303 );
		exit;
	}

	private static function dashboard_url( $user ) {
		if ( in_array( 'torna_owner', (array) $user->roles, true ) && ! in_array( 'administrator', (array) $user->roles, true ) ) {
			return admin_url( 'admin.php?page=torna-my-flat' );
		}
		if (
			in_array( 'administrator', (array) $user->roles, true )
			|| in_array( 'torna_core', (array) $user->roles, true )
			|| in_array( 'torna_manager', (array) $user->roles, true )
			|| in_array( 'torna_committee', (array) $user->roles, true )
		) {
			return admin_url( 'admin.php?page=torna-dashboard' );
		}
		return home_url( '/' );
	}

	/** Replace only the dedicated marker in a core HTML block with the shortcode output. */
	public static function replace_template_marker( $content, $block ) {
		if ( isset( $block['blockName'] ) && 'core/html' === $block['blockName'] && false !== strpos( $content, self::MARKER ) ) {
			return str_replace( self::MARKER, do_shortcode( '[' . self::SHORTCODE . ']' ), $content );
		}
		return $content;
	}
}

Torna_Guided_Evaluation_Access::init();
