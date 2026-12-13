<?php
/**
 * Plugin Name: TBB Login Activity Tracker
 * Plugin URI: https://lehartpro.co.uk
 * Description: Tracks user login activity, session status, IP addresses, and visited pages during each session.
 * Version: 1.0.2.1
 * Author: James Lehart | Lehart Productions Limited
 * Author URI: https://lehartpro.co.uk
 * Text Domain: tbb-login-tracker
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TBB_Login_Activity_Tracker {

	const VERSION        = '1.0.2.1';
	const OPTION_VERSION = 'tbb_login_tracker_db_version';
	const TABLE_SESSIONS = 'tbb_login_sessions';
	const TABLE_PAGES    = 'tbb_login_pageviews';

	/**
	 * @var TBB_Login_Activity_Tracker|null
	 */
	private static $instance = null;

	/**
	 * Prevent running schema checks multiple times in a single request.
	 *
	 * @var bool
	 */
	private static $schema_checked = false;

	/**
	 * Cache of the current request session (if any).
	 *
	 * @var object|null
	 */
	private $current_session = null;

	/**
	 * Get singleton instance.
	 *
	 * @return TBB_Login_Activity_Tracker
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_login', array( $this, 'handle_login' ), 10, 2 );
		add_action( 'wp_logout', array( $this, 'handle_logout' ) );
		add_action( 'clear_auth_cookie', array( $this, 'handle_logout' ) );
		add_action( 'wp_destroy_user_session', array( $this, 'handle_session_destroy' ), 10, 2 );
		add_action( 'init', array( $this, 'maybe_track_current_request' ), 20 );
		add_action( 'admin_menu', array( $this, 'register_admin_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'wp_ajax_tbb_login_tracker_session_details', array( $this, 'ajax_session_details' ) );
		add_action( 'show_user_profile', array( $this, 'render_user_profile_summary' ) );
		add_action( 'edit_user_profile', array( $this, 'render_user_profile_summary' ) );
	}

	/**
	 * Plugin activation hook.
	 */
	public static function activate() {
		self::create_tables();
	}

	/**
	 * Ensure DB schema exists for runtime operations.
	 */
	private function ensure_schema() {
		if ( self::$schema_checked ) {
			return;
		}

		self::$schema_checked = true;

		$version = get_option( self::OPTION_VERSION );
		if ( self::VERSION !== $version ) {
			self::create_tables();
		}
	}

	/**
	 * Create or upgrade custom tables.
	 */
	private static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$sessions_table = $wpdb->prefix . self::TABLE_SESSIONS;
		$pages_table    = $wpdb->prefix . self::TABLE_PAGES;
		$charset        = $wpdb->get_charset_collate();

		$sql_sessions = "CREATE TABLE $sessions_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			user_id BIGINT UNSIGNED NOT NULL,
			session_token VARCHAR(64) NOT NULL,
			login_time DATETIME NOT NULL,
			last_seen DATETIME NOT NULL,
			logout_time DATETIME NULL,
			session_duration INT UNSIGNED NULL,
			ip_address VARCHAR(100) NULL,
			user_agent TEXT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY session_token (session_token),
			KEY user_id (user_id),
			KEY login_time (login_time),
			KEY logout_time (logout_time)
		) $charset;";

		$sql_pages = "CREATE TABLE $pages_table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			session_id BIGINT UNSIGNED NOT NULL,
			user_id BIGINT UNSIGNED NOT NULL,
			visited_at DATETIME NOT NULL,
			url TEXT NOT NULL,
			referrer TEXT NULL,
			context VARCHAR(50) NULL,
			PRIMARY KEY (id),
			KEY session_id (session_id),
			KEY visited_at (visited_at)
		) $charset;";

		dbDelta( $sql_sessions );
		dbDelta( $sql_pages );

		update_option( self::OPTION_VERSION, self::VERSION );
	}

	/**
	 * Handle a successful login.
	 *
	 * @param string  $user_login Username.
	 * @param WP_User $user       User object.
	 */
	public function handle_login( $user_login, $user ) {
		$this->ensure_schema();

		$token = $this->get_session_token();
		if ( ! $token ) {
			$token = wp_generate_password( 64, false );
		}

		$hash       = $this->hash_token( $token );
		$now        = current_time( 'mysql' );
		$ip         = $this->get_client_ip();
		$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		global $wpdb;
		$table = $this->get_sessions_table();

		$wpdb->insert(
			$table,
			array(
				'user_id'       => $user->ID,
				'session_token' => $hash,
				'login_time'    => $now,
				'last_seen'     => $now,
				'ip_address'    => $ip,
				'user_agent'    => $user_agent,
			),
			array( '%d', '%s', '%s', '%s', '%s', '%s' )
		);

		$session_id = $wpdb->insert_id;
		if ( $session_id ) {
			update_user_meta( $user->ID, 'tbb_login_tracker_last_session_id', $session_id );
		}

		$login_count = (int) get_user_meta( $user->ID, 'tbb_login_tracker_login_count', true );
		update_user_meta( $user->ID, 'tbb_login_tracker_login_count', $login_count + 1 );
	}

	/**
	 * Handle logout initiated by the current user.
	 */
	public function handle_logout() {
		$this->finalize_current_session( get_current_user_id(), $this->get_session_token() );
	}

	/**
	 * Handle destroyed sessions (e.g., via Manage Sessions or expiration).
	 *
	 * @param int    $user_id User ID.
	 * @param string $token   Session token.
	 */
	public function handle_session_destroy( $user_id, $token ) {
		$this->finalize_current_session( $user_id, $token );
	}

	/**
	 * Update activity and page views for the current request.
	 */
	public function maybe_track_current_request() {
		if ( is_user_logged_in() ) {
			$this->ensure_schema();
			$this->record_activity_for_request();
		}
	}

	/**
	 * Register admin page.
	 */
	public function register_admin_page() {
		add_users_page(
			__( 'Login Activity', 'tbb-login-tracker' ),
			__( 'Login Activity', 'tbb-login-tracker' ),
			'list_users',
			'tbb-login-activity',
			array( $this, 'render_admin_page' )
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'users_page_tbb-login-activity' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'tbb-login-tracker-admin',
			plugin_dir_url( __FILE__ ) . 'assets/admin.css',
			array(),
			self::VERSION
		);

		wp_register_script(
			'tbb-login-tracker-admin',
			plugin_dir_url( __FILE__ ) . 'assets/admin.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);

		wp_localize_script(
			'tbb-login-tracker-admin',
			'TBBLoginTracker',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'tbb_login_tracker_session_details' ),
				'strings' => array(
					'noPages'   => __( 'No pages recorded for this session.', 'tbb-login-tracker' ),
					'referrer'  => __( 'Referrer', 'tbb-login-tracker' ),
					'duration'  => __( 'Duration', 'tbb-login-tracker' ),
					'close'     => __( 'Close', 'tbb-login-tracker' ),
					'noPreview' => __( 'Preview not available for this resource.', 'tbb-login-tracker' ),
					'error'     => __( 'Unable to load session details.', 'tbb-login-tracker' ),
					'loading'   => __( 'Loading…', 'tbb-login-tracker' ),
				),
			)
		);

		wp_enqueue_script( 'tbb-login-tracker-admin' );
	}

	/**
	 * Register/enqueue frontend assets.
	 */
	public function enqueue_frontend_assets() {
		if ( ! is_user_logged_in() ) {
			return;
		}

		wp_register_script(
			'tbb-login-tracker-frontend',
			plugin_dir_url( __FILE__ ) . 'assets/frontend.js',
			array( 'jquery' ),
			self::VERSION,
			true
		);

		if ( is_page_template( 'template-user-activity.php' ) ) {
			wp_enqueue_script( 'tbb-login-tracker-frontend' );
			wp_localize_script(
				'tbb-login-tracker-frontend',
				'TBBLoginTrackerFrontend',
				array(
					'ajaxUrl' => admin_url( 'admin-ajax.php' ),
					'nonce'   => wp_create_nonce( 'tbb_login_tracker_session_details' ),
					'strings' => array(
						'loading'   => __( 'Loading…', 'tbb-login-tracker' ),
						'noPages'   => __( 'No pages recorded for this session.', 'tbb-login-tracker' ),
						'referrer'  => __( 'Referrer', 'tbb-login-tracker' ),
						'duration'  => __( 'Duration', 'tbb-login-tracker' ),
						'close'     => __( 'Close', 'tbb-login-tracker' ),
						'noPreview' => __( 'Preview not available for this resource.', 'tbb-login-tracker' ),
						'error'     => __( 'Unable to load session details.', 'tbb-login-tracker' ),
					),
				)
			);
		}
	}

	/**
	 * AJAX callback returning session page views.
	 */
	public function ajax_session_details() {
		if ( ! is_user_logged_in() ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tbb-login-tracker' ) ), 401 );
		}

		check_ajax_referer( 'tbb_login_tracker_session_details', 'nonce' );

		$session_id = isset( $_POST['session_id'] ) ? absint( $_POST['session_id'] ) : 0;
		if ( ! $session_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid session.', 'tbb-login-tracker' ) ), 400 );
		}

		global $wpdb;
		$sessions_table = $this->get_sessions_table();
		$pages_table    = $this->get_pageviews_table();

		$session = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM $sessions_table WHERE id = %d", $session_id )
		);

		if ( ! $session ) {
			wp_send_json_error( array( 'message' => __( 'Session not found.', 'tbb-login-tracker' ) ), 404 );
		}

		if ( ! $this->current_user_can_view_session( $session ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'tbb-login-tracker' ) ), 403 );
		}

		$pageviews = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT visited_at, url, referrer, context FROM $pages_table WHERE session_id = %d ORDER BY visited_at ASC",
				$session_id
			),
			ARRAY_A
		);

		$session_end_ts = $session->logout_time
			? strtotime( $session->logout_time )
			: max(
				strtotime( $session->last_seen ),
				current_time( 'timestamp' )
			);

		$session_end_ts = $session_end_ts ? $session_end_ts : current_time( 'timestamp' );

		$total_views = count( $pageviews );

		foreach ( $pageviews as $index => &$view ) {
			$start_ts = strtotime( $view['visited_at'] );
			$next_ts  = $session_end_ts;

			if ( $index + 1 < $total_views ) {
				$next_ts_candidate = strtotime( $pageviews[ $index + 1 ]['visited_at'] );
				if ( $next_ts_candidate ) {
					$next_ts = $next_ts_candidate;
				}
			}

			if ( ! $start_ts || $next_ts < $start_ts ) {
				$next_ts = $start_ts;
			}

			$duration = max( 0, $next_ts - $start_ts );

			$view['visited_at_human'] = $this->format_datetime( $view['visited_at'] );
			$view['duration_seconds'] = $duration;
			$view['duration_human']   = $this->format_duration_seconds( $duration );
			$view['label']            = $this->get_pageview_label( $view['url'] );
		}
		unset( $view );

		wp_send_json_success(
			array(
				'session'   => array(
					'id'             => $session->id,
					'user_id'        => $session->user_id,
					'login_time'     => $this->format_datetime( $session->login_time ),
					'logout_time'    => $session->logout_time ? $this->format_datetime( $session->logout_time ) : null,
					'last_seen'      => $this->format_datetime( $session->last_seen ),
					'ip_address'     => $session->ip_address,
					'session_length' => $this->format_duration_seconds( $this->calculate_duration_seconds( $session->login_time, $session->logout_time ?: current_time( 'mysql' ) ) ),
					'is_active'      => empty( $session->logout_time ),
				),
				'pageviews' => $pageviews,
			)
		);
	}

	/**
	 * Determine if current user can view a session's activity.
	 *
	 * @param object $session Session record.
	 *
	 * @return bool
	 */
	private function current_user_can_view_session( $session ) {
		if ( current_user_can( 'list_users' ) ) {
			return true;
		}

		$current_user_id = get_current_user_id();

		if ( ! $current_user_id ) {
			return false;
		}

		if ( (int) $session->user_id === (int) $current_user_id ) {
			return true;
		}

		if ( class_exists( 'MPCA_Corporate_Account' ) ) {
			$corporate_accounts = MPCA_Corporate_Account::get_all_by_user_id( $current_user_id );
			if ( ! empty( $corporate_accounts ) ) {
				$ca_id = get_user_meta( $session->user_id, 'mpca_corporate_account_id', true );
				foreach ( $corporate_accounts as $ca ) {
					if ( intval( $ca->id ) === intval( $ca_id ) ) {
						return true;
					}
				}
			}
		}

		global $wpdb;

		$relationship_table = $wpdb->prefix . 'tbb_school_relationships';
		$relation_exists    = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT 1 FROM $relationship_table WHERE school_user_id = %d AND subuser_id = %d LIMIT 1",
				$current_user_id,
				$session->user_id
			)
		);

		return (bool) $relation_exists;
	}

	/**
	 * Display quick stats on the user profile screen.
	 *
	 * @param WP_User $user User being viewed.
	 */
	public function render_user_profile_summary( $user ) {
		if ( ! current_user_can( 'list_users' ) ) {
			return;
		}

		global $wpdb;
		$sessions_table = $this->get_sessions_table();

		$total_logins = (int) get_user_meta( $user->ID, 'tbb_login_tracker_login_count', true );
		$active_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM $sessions_table WHERE user_id = %d AND logout_time IS NULL",
				$user->ID
			)
		);
		$last_session = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT login_time, last_seen FROM $sessions_table WHERE user_id = %d ORDER BY login_time DESC LIMIT 1",
				$user->ID
			)
		);
		?>
		<h2><?php esc_html_e( 'Login Activity', 'tbb-login-tracker' ); ?></h2>
		<table class="form-table">
			<tr>
				<th><label><?php esc_html_e( 'Total Logins', 'tbb-login-tracker' ); ?></label></th>
				<td><?php echo esc_html( $total_logins ); ?></td>
			</tr>
			<tr>
				<th><label><?php esc_html_e( 'Active Sessions', 'tbb-login-tracker' ); ?></label></th>
				<td><?php echo esc_html( $active_count ); ?></td>
			</tr>
			<?php if ( $last_session ) : ?>
				<tr>
					<th><label><?php esc_html_e( 'Last Login', 'tbb-login-tracker' ); ?></label></th>
					<td><?php echo esc_html( $this->format_datetime( $last_session->login_time ) ); ?></td>
				</tr>
				<tr>
					<th><label><?php esc_html_e( 'Last Seen', 'tbb-login-tracker' ); ?></label></th>
					<td><?php echo esc_html( $this->format_datetime( $last_session->last_seen ) ); ?></td>
				</tr>
			<?php endif; ?>
		</table>
		<?php
	}

	/**
	 * Render the admin interface.
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'list_users' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this report.', 'tbb-login-tracker' ) );
		}

		$view         = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'corporate';
		$corporate_id = isset( $_GET['ca_id'] ) ? absint( $_GET['ca_id'] ) : 0;
		$user_id      = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;

		if ( $user_id ) {
			$this->render_admin_user_sessions(
				$user_id,
				array(
					'corporate_id' => $corporate_id,
				)
			);
			return;
		}

		if ( $corporate_id ) {
			$this->render_admin_corporate_detail( $corporate_id );
			return;
		}

		if ( 'sessions' === $view ) {
			$this->render_admin_sessions_list();
		} else {
			$this->render_admin_corporate_index();
		}
	}

	/**
	 * Render the corporate account index view.
	 */
	private function render_admin_corporate_index() {
		$this->render_admin_tabs( 'corporate' );

		if ( ! class_exists( 'MPCA_Corporate_Account' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'MemberPress Corporate Accounts is not available. Corporate activity cannot be displayed.', 'tbb-login-tracker' ) . '</p></div>';
			$this->render_admin_sessions_list( array( 'show_tabs' => false ) );
			return;
		}

		$accounts = $this->get_corporate_accounts_summary();

		?>
		<div class="wrap tbb-login-tracker">
			<h2><?php esc_html_e( 'Corporate Account Activity', 'tbb-login-tracker' ); ?></h2>
			<p><?php esc_html_e( 'Monitor school (corporate) accounts and drill down into the login history for their sub-users.', 'tbb-login-tracker' ); ?></p>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Corporate Account', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Owner', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Sub-Users', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Active Sessions', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Total Logins', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Last Login', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'tbb-login-tracker' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $accounts ) ) : ?>
						<tr>
							<td colspan="7"><?php esc_html_e( 'No corporate accounts found.', 'tbb-login-tracker' ); ?></td>
						</tr>
					<?php else : ?>
						<?php foreach ( $accounts as $account ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $account['name'] ); ?></strong><br />
									<small><?php echo esc_html( $account['product'] ); ?></small>
								</td>
								<td>
									<?php if ( $account['owner'] ) : ?>
										<strong><?php echo esc_html( $account['owner']->display_name ); ?></strong><br />
										<small><?php echo esc_html( $account['owner']->user_email ); ?></small>
									<?php else : ?>
										<em><?php esc_html_e( 'Unknown', 'tbb-login-tracker' ); ?></em>
									<?php endif; ?>
								</td>
								<td>
									<?php
									printf(
										/* translators: 1: current sub users, 2: allowed sub users */
										esc_html__( '%1$d of %2$d seats', 'tbb-login-tracker' ),
										$account['sub_user_count'],
										$account['allowed_seats']
									);
									?>
								</td>
								<td><?php echo esc_html( number_format_i18n( $account['stats']['active_sessions'] ) ); ?></td>
								<td><?php echo esc_html( number_format_i18n( $account['stats']['total_logins'] ) ); ?></td>
								<td>
									<?php
									if ( $account['stats']['last_login'] ) {
										echo esc_html( $this->format_datetime( $account['stats']['last_login'] ) );
									} else {
										echo '<em>' . esc_html__( 'No logins yet', 'tbb-login-tracker' ) . '</em>';
									}
									?>
								</td>
								<td>
									<a class="button button-primary" href="<?php echo esc_url( add_query_arg( array( 'page' => 'tbb-login-activity', 'ca_id' => $account['id'] ), admin_url( 'users.php' ) ) ); ?>">
										<?php esc_html_e( 'View Sub-User Activity', 'tbb-login-tracker' ); ?>
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render the corporate account detail view.
	 *
	 * @param int $corporate_id Corporate account ID.
	 */
	private function render_admin_corporate_detail( $corporate_id ) {
		$detail = $this->get_corporate_account_detail( $corporate_id );

		echo '<div class="wrap tbb-login-tracker">';

		printf(
			'<a href="%s" class="page-title-action">%s</a>',
			esc_url( add_query_arg( array( 'page' => 'tbb-login-activity' ), admin_url( 'users.php' ) ) ),
			esc_html__( '← Back to Corporate Accounts', 'tbb-login-tracker' )
		);

		if ( ! $detail ) {
			echo '<h1>' . esc_html__( 'Corporate Account Not Found', 'tbb-login-tracker' ) . '</h1>';
			echo '</div>';
			return;
		}

		$corporate = $detail['account'];
		$owner     = $detail['owner'];

		echo '<h1>' . esc_html__( 'Corporate Account Activity', 'tbb-login-tracker' ) . '</h1>';

		echo '<div class="tbb-login-tracker__summary-cards">';
		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Corporate Account', 'tbb-login-tracker' ) . '</h3>';
		echo '<p><strong>' . esc_html( $detail['name'] ) . '</strong></p>';
		if ( $detail['product'] ) {
			echo '<p>' . esc_html( $detail['product'] ) . '</p>';
		}
		echo '</div>';

		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Owner', 'tbb-login-tracker' ) . '</h3>';
		if ( $owner ) {
			echo '<p><strong>' . esc_html( $owner->display_name ) . '</strong><br /><small>' . esc_html( $owner->user_email ) . '</small></p>';
		} else {
			echo '<p><em>' . esc_html__( 'Unknown', 'tbb-login-tracker' ) . '</em></p>';
		}
		echo '</div>';

		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Seat Usage', 'tbb-login-tracker' ) . '</h3>';
		printf(
			'<p><strong>%1$d</strong> %2$s<br /><small>%3$s</small></p>',
			$detail['sub_user_count'],
			esc_html__( 'active sub-users', 'tbb-login-tracker' ),
			sprintf(
				/* translators: %d: seat limit */
				esc_html__( 'Allowed seats: %d', 'tbb-login-tracker' ),
				$detail['allowed_seats']
			)
		);
		echo '</div>';

		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Activity', 'tbb-login-tracker' ) . '</h3>';
		printf(
			'<p><strong>%1$s</strong><br /><small>%2$s</small></p>',
			esc_html(
				sprintf(
					/* translators: %d: total logins */
					_n( '%d login', '%d logins', $detail['stats']['total_logins'], 'tbb-login-tracker' ),
					number_format_i18n( $detail['stats']['total_logins'] )
				)
			),
			$detail['stats']['last_login']
				? esc_html( sprintf( __( 'Last login: %s', 'tbb-login-tracker' ), $this->format_datetime( $detail['stats']['last_login'] ) ) )
				: esc_html__( 'No logins yet', 'tbb-login-tracker' )
		);
		echo '</div>';
		echo '</div>'; // summary cards.

		echo '<h2>' . esc_html__( 'Sub-User Activity', 'tbb-login-tracker' ) . '</h2>';

		if ( empty( $detail['sub_users'] ) ) {
			echo '<p>' . esc_html__( 'No sub-users have been added to this corporate account yet.', 'tbb-login-tracker' ) . '</p>';
			echo '</div>';
			return;
		}

		$nonce = wp_create_nonce( 'tbb_login_tracker_session_details' );

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'User', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Role(s)', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Total Logins', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Active Sessions', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Last Login', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Last Seen', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Actions', 'tbb-login-tracker' ) . '</th>';
		echo '</tr></thead><tbody>';

		foreach ( $detail['sub_users'] as $sub_user ) {
			$user  = $sub_user['user'];
			$stats = $sub_user['stats'];

			echo '<tr>';
			echo '<td><strong>' . esc_html( $user->display_name ) . '</strong><br /><small>' . esc_html( $user->user_email ) . '</small></td>';
			echo '<td>' . esc_html( implode( ', ', $user->roles ) ) . '</td>';
			echo '<td>' . esc_html( number_format_i18n( $stats['total_logins'] ) ) . '</td>';
			echo '<td>' . esc_html( number_format_i18n( $stats['active_sessions'] ) ) . '</td>';
			echo '<td>';
			echo $stats['last_login'] ? esc_html( $this->format_datetime( $stats['last_login'] ) ) : '<em>' . esc_html__( 'Never', 'tbb-login-tracker' ) . '</em>';
			echo '</td>';
			echo '<td>';
			echo $stats['last_seen'] ? esc_html( $this->format_datetime( $stats['last_seen'] ) ) : '<em>' . esc_html__( 'Never', 'tbb-login-tracker' ) . '</em>';
			echo '</td>';
			echo '<td>';
			echo '<a class="button" href="' . esc_url(
				add_query_arg(
					array(
						'page'    => 'tbb-login-activity',
						'user_id' => $user->ID,
						'ca_id'   => $corporate->id,
					),
					admin_url( 'users.php' )
				)
			) . '">' . esc_html__( 'View Sessions', 'tbb-login-tracker' ) . '</a>';
			echo '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
		echo '</div>';
	}

	/**
	 * Render a single user's sessions.
	 *
	 * @param int   $user_id User ID.
	 * @param array $args    Additional arguments.
	 */
	private function render_admin_user_sessions( $user_id, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'corporate_id' => 0,
			)
		);

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'User not found.', 'tbb-login-tracker' ) . '</h1></div>';
			return;
		}

		$sessions = $this->get_user_sessions(
			$user_id,
			array(
				'limit'  => 100,
				'offset' => 0,
			)
		);

		$stats       = $this->get_user_stats( $user_id );
		$page_counts = $this->get_pageview_counts( wp_list_pluck( $sessions, 'id' ) );
		$nonce       = wp_create_nonce( 'tbb_login_tracker_session_details' );

		$back_url = add_query_arg( array( 'page' => 'tbb-login-activity' ), admin_url( 'users.php' ) );
		if ( $args['corporate_id'] ) {
			$back_url = add_query_arg(
				array(
					'page'  => 'tbb-login-activity',
					'ca_id' => $args['corporate_id'],
				),
				admin_url( 'users.php' )
			);
		}

		echo '<div class="wrap tbb-login-tracker">';
		printf(
			'<a href="%s" class="page-title-action">%s</a>',
			esc_url( $back_url ),
			$args['corporate_id']
				? esc_html__( '← Back to Corporate Account', 'tbb-login-tracker' )
				: esc_html__( '← Back to Corporate Accounts', 'tbb-login-tracker' )
		);

		echo '<h1>' . esc_html__( 'User Login Activity', 'tbb-login-tracker' ) . '</h1>';

		echo '<div class="tbb-login-tracker__summary-cards">';
		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'User', 'tbb-login-tracker' ) . '</h3>';
		echo '<p><strong>' . esc_html( $user->display_name ) . '</strong><br /><small>' . esc_html( $user->user_email ) . '</small></p>';
		echo '</div>';

		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Total Logins', 'tbb-login-tracker' ) . '</h3>';
		echo '<p><strong>' . esc_html( number_format_i18n( $stats['total_logins'] ) ) . '</strong></p>';
		echo '</div>';

		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Active Sessions', 'tbb-login-tracker' ) . '</h3>';
		echo '<p><strong>' . esc_html( number_format_i18n( $stats['active_sessions'] ) ) . '</strong></p>';
		echo '</div>';

		echo '<div class="tbb-login-tracker__card">';
		echo '<h3>' . esc_html__( 'Average Session', 'tbb-login-tracker' ) . '</h3>';
		echo '<p><strong>' . esc_html( $this->format_duration_seconds( $stats['average_duration'] ) ) . '</strong></p>';
		echo '</div>';
		echo '</div>';

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th>' . esc_html__( 'Login Time', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Last Seen', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Logout Time', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Duration', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'IP Address', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Status', 'tbb-login-tracker' ) . '</th>';
		echo '<th>' . esc_html__( 'Page Views', 'tbb-login-tracker' ) . '</th>';
		echo '</tr></thead><tbody>';

		if ( empty( $sessions ) ) {
			echo '<tr><td colspan="7">' . esc_html__( 'No sessions recorded yet.', 'tbb-login-tracker' ) . '</td></tr>';
		} else {
			foreach ( $sessions as $session ) {
				$is_active = empty( $session->logout_time );
				$duration  = $is_active
					? $this->calculate_duration_seconds( $session->login_time, current_time( 'mysql' ) )
					: (int) $session->session_duration;

				echo '<tr data-session-id="' . esc_attr( $session->id ) . '">';
				echo '<td>' . esc_html( $this->format_datetime( $session->login_time ) ) . '</td>';
				echo '<td>' . esc_html( $this->format_datetime( $session->last_seen ) ) . '</td>';
				echo '<td>';
				echo $session->logout_time ? esc_html( $this->format_datetime( $session->logout_time ) ) : '<em>' . esc_html__( 'Active', 'tbb-login-tracker' ) . '</em>';
				echo '</td>';
				echo '<td>' . esc_html( $this->format_duration_seconds( $duration ) ) . '</td>';
				echo '<td><code>' . esc_html( $session->ip_address ) . '</code></td>';
				echo '<td>';
				echo $is_active
					? '<span class="tbb-login-tracker__status tbb-login-tracker__status--active">' . esc_html__( 'Online', 'tbb-login-tracker' ) . '</span>'
					: '<span class="tbb-login-tracker__status tbb-login-tracker__status--ended">' . esc_html__( 'Ended', 'tbb-login-tracker' ) . '</span>';
				echo '</td>';
				echo '<td>';
				echo '<button type="button" class="button view-session-pages" data-nonce="' . esc_attr( $nonce ) . '">';
				printf(
					/* translators: %d: number of page views */
					esc_html__( 'View Pages (%d)', 'tbb-login-tracker' ),
					isset( $page_counts[ $session->id ] ) ? $page_counts[ $session->id ] : 0
				);
				echo '</button>';
				echo '</td>';
				echo '</tr>';
				echo '<tr class="tbb-login-tracker__pages-row" style="display:none;"><td colspan="7"><div class="tbb-login-tracker__pages-content"><p class="tbb-login-tracker__pages-placeholder">' . esc_html__( 'Loading…', 'tbb-login-tracker' ) . '</p></div></td></tr>';
			}
		}

		echo '</tbody></table>';
		echo '</div>';
	}

	/**
	 * Render the sessions list view (all users).
	 *
	 * @param array $args Options (supports disabling tabs when embedded).
	 */
	private function render_admin_sessions_list( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'show_tabs' => true,
			)
		);

		if ( $args['show_tabs'] ) {
			$this->render_admin_tabs( 'sessions' );
		}

		global $wpdb;

		$sessions_table = $this->get_sessions_table();
		$pages_table    = $this->get_pageviews_table();

		$user_id = isset( $_GET['user_id'] ) ? absint( $_GET['user_id'] ) : 0;
		$limit   = 100;

		if ( $user_id ) {
			$sessions = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.*, u.display_name, u.user_email
					 FROM $sessions_table s
					 INNER JOIN $wpdb->users u ON u.ID = s.user_id
					 WHERE s.user_id = %d
					 ORDER BY s.login_time DESC
					 LIMIT %d",
					$user_id,
					$limit
				)
			);
		} else {
			$sessions = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT s.*, u.display_name, u.user_email
					 FROM $sessions_table s
					 INNER JOIN $wpdb->users u ON u.ID = s.user_id
					 ORDER BY s.login_time DESC
					 LIMIT %d",
					$limit
				)
			);
		}

		$session_ids = wp_list_pluck( $sessions, 'id' );
		$page_counts = array();

		if ( $session_ids ) {
			$page_counts = $this->get_pageview_counts( $session_ids );
		}

		$nonce = wp_create_nonce( 'tbb_login_tracker_session_details' );

		?>
		<div class="wrap tbb-login-tracker">
			<h2><?php esc_html_e( 'All Login Sessions', 'tbb-login-tracker' ); ?></h2>

			<form method="get" class="tbb-login-tracker__filters">
				<input type="hidden" name="page" value="tbb-login-activity" />
				<input type="hidden" name="view" value="sessions" />
				<label for="tbb-login-tracker-user-id">
					<?php esc_html_e( 'Filter by User ID', 'tbb-login-tracker' ); ?>
				</label>
				<input type="number" min="1" name="user_id" id="tbb-login-tracker-user-id" value="<?php echo $user_id ? esc_attr( $user_id ) : ''; ?>" />
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'tbb-login-tracker' ); ?></button>
				<?php if ( $user_id ) : ?>
					<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'tbb-login-activity', 'view' => 'sessions' ), admin_url( 'users.php' ) ) ); ?>">
						<?php esc_html_e( 'Clear Filter', 'tbb-login-tracker' ); ?>
					</a>
				<?php endif; ?>
			</form>

			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'User', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Login Time', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Last Seen', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Logout Time', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Duration', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'IP Address', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Status', 'tbb-login-tracker' ); ?></th>
						<th><?php esc_html_e( 'Page Views', 'tbb-login-tracker' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( $sessions ) : ?>
						<?php foreach ( $sessions as $session ) : ?>
							<?php
							$is_active = empty( $session->logout_time );
							$duration  = $is_active
								? $this->calculate_duration_seconds( $session->login_time, current_time( 'mysql' ) )
								: (int) $session->session_duration;
							?>
							<tr data-session-id="<?php echo esc_attr( $session->id ); ?>">
								<td>
									<strong><?php echo esc_html( $session->display_name ); ?></strong><br />
									<small><?php echo esc_html( $session->user_email ); ?></small>
								</td>
								<td><?php echo esc_html( $this->format_datetime( $session->login_time ) ); ?></td>
								<td><?php echo esc_html( $this->format_datetime( $session->last_seen ) ); ?></td>
								<td>
									<?php
									if ( $session->logout_time ) {
										echo esc_html( $this->format_datetime( $session->logout_time ) );
									} else {
										echo '<em>' . esc_html__( 'Active', 'tbb-login-tracker' ) . '</em>';
									}
									?>
								</td>
								<td><?php echo esc_html( $this->format_duration_seconds( $duration ) ); ?></td>
								<td><?php echo esc_html( $session->ip_address ); ?></td>
								<td>
									<?php if ( $is_active ) : ?>
										<span class="tbb-login-tracker__status tbb-login-tracker__status--active">
											<?php esc_html_e( 'Online', 'tbb-login-tracker' ); ?>
										</span>
									<?php else : ?>
										<span class="tbb-login-tracker__status tbb-login-tracker__status--ended">
											<?php esc_html_e( 'Ended', 'tbb-login-tracker' ); ?>
										</span>
									<?php endif; ?>
								</td>
								<td>
									<button type="button" class="button view-session-pages" data-nonce="<?php echo esc_attr( $nonce ); ?>">
										<?php
										printf(
											/* translators: %d: count of pages */
											esc_html__( 'View Pages (%d)', 'tbb-login-tracker' ),
											isset( $page_counts[ $session->id ] ) ? $page_counts[ $session->id ] : 0
										);
										?>
									</button>
								</td>
							</tr>
							<tr class="tbb-login-tracker__pages-row" style="display:none;">
								<td colspan="8">
									<div class="tbb-login-tracker__pages-content">
										<p class="tbb-login-tracker__pages-placeholder"><?php esc_html_e( 'Loading…', 'tbb-login-tracker' ); ?></p>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php else : ?>
						<tr>
							<td colspan="8"><?php esc_html_e( 'No sessions recorded yet.', 'tbb-login-tracker' ); ?></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Output admin navigation tabs.
	 *
	 * @param string $active Active tab slug.
	 */
	private function render_admin_tabs( $active ) {
		$base_url = add_query_arg( array( 'page' => 'tbb-login-activity' ), admin_url( 'users.php' ) );

		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Login Activity', 'tbb-login-tracker' ) . '</h1>';
		echo '<h2 class="nav-tab-wrapper">';

		$tabs = array(
			'corporate' => array(
				'label' => __( 'Corporate Accounts', 'tbb-login-tracker' ),
				'url'   => $base_url,
			),
			'sessions'  => array(
				'label' => __( 'All Sessions', 'tbb-login-tracker' ),
				'url'   => add_query_arg( array( 'view' => 'sessions' ), $base_url ),
			),
		);

		foreach ( $tabs as $slug => $tab ) {
			printf(
				'<a href="%s" class="nav-tab %s">%s</a>',
				esc_url( $tab['url'] ),
				$slug === $active ? 'nav-tab-active' : '',
				esc_html( $tab['label'] )
			);
		}

		echo '</h2>';
	}

	/**
	 * Update session activity and optionally record a page view.
	 */
	private function record_activity_for_request() {
		$user_id = get_current_user_id();
		if ( ! $user_id ) {
			return;
		}

		$token = $this->get_session_token();
		if ( ! $token ) {
			return;
		}

		$session = $this->get_or_create_session( $user_id, $token );
		if ( ! $session ) {
			return;
		}

		global $wpdb;

		$now      = current_time( 'mysql' );
		$duration = $this->calculate_duration_seconds( $session->login_time, $now );

		$wpdb->update(
			$this->get_sessions_table(),
			array(
				'last_seen'        => $now,
				'session_duration' => $duration,
			),
			array( 'id' => $session->id ),
			array( '%s', '%d' ),
			array( '%d' )
		);

		if ( $this->should_log_pageview() ) {
			$this->log_pageview( $session->id, $user_id );
		}
	}

	/**
	 * Decide whether to capture a page view for this request.
	 *
	 * @return bool
	 */
	private function should_log_pageview() {
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return false;
		}
		if ( wp_doing_ajax() ) {
			return false;
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'GET' !== $method ) {
			return false;
		}
		if ( isset( $_REQUEST['action'] ) && 'heartbeat' === $_REQUEST['action'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}

		return true;
	}

	/**
	 * Persist a page view.
	 *
	 * @param int $session_id Session ID.
	 * @param int $user_id    User ID.
	 */
	private function log_pageview( $session_id, $user_id ) {
		global $wpdb;

		$url       = $this->get_current_url();
		$referrer  = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$context   = is_admin() ? 'admin' : 'frontend';
		$timestamp = current_time( 'mysql' );

		if ( empty( $url ) ) {
			return;
		}

		$wpdb->insert(
			$this->get_pageviews_table(),
			array(
				'session_id' => $session_id,
				'user_id'    => $user_id,
				'visited_at' => $timestamp,
				'url'        => $url,
				'referrer'   => $referrer,
				'context'    => $context,
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s' )
		);
	}

	/**
	 * Finalize a session when the user logs out or the session is destroyed.
	 *
	 * @param int    $user_id User ID.
	 * @param string $token   Session token.
	 */
	private function finalize_current_session( $user_id, $token ) {
		if ( ! $user_id || ! $token ) {
			return;
		}

		$this->ensure_schema();

		global $wpdb;

		$hash    = $this->hash_token( $token );
		$session = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->get_sessions_table()} WHERE user_id = %d AND session_token = %s ORDER BY login_time DESC LIMIT 1",
				$user_id,
				$hash
			)
		);

		if ( ! $session || $session->logout_time ) {
			return;
		}

		$logout_time = current_time( 'mysql' );
		$duration    = $this->calculate_duration_seconds( $session->login_time, $logout_time );

		$wpdb->update(
			$this->get_sessions_table(),
			array(
				'logout_time'     => $logout_time,
				'last_seen'       => $logout_time,
				'session_duration'=> $duration,
			),
			array( 'id' => $session->id ),
			array( '%s', '%s', '%d' ),
			array( '%d' )
		);
	}

	/**
	 * Retrieve or create a session entry for the current token.
	 *
	 * @param int    $user_id User ID.
	 * @param string $token   Session token.
	 *
	 * @return object|null
	 */
	private function get_or_create_session( $user_id, $token ) {
		if ( $this->current_session ) {
			return $this->current_session;
		}

		global $wpdb;

		$hash    = $this->hash_token( $token );
		$table   = $this->get_sessions_table();
		$session = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM $table WHERE user_id = %d AND session_token = %s ORDER BY login_time DESC LIMIT 1",
				$user_id,
				$hash
			)
		);

		if ( ! $session ) {
			$now = current_time( 'mysql' );
			$ip  = $this->get_client_ip();

			$wpdb->insert(
				$table,
				array(
					'user_id'       => $user_id,
					'session_token' => $hash,
					'login_time'    => $now,
					'last_seen'     => $now,
					'ip_address'    => $ip,
					'user_agent'    => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_textarea_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
				),
				array( '%d', '%s', '%s', '%s', '%s', '%s' )
			);

			if ( $wpdb->insert_id ) {
				$session = $wpdb->get_row(
					$wpdb->prepare(
						"SELECT * FROM $table WHERE id = %d",
						$wpdb->insert_id
					)
				);
			}
		}

		$this->current_session = $session;

		return $session;
	}

	/**
	 * Retrieve sessions for a given user.
	 *
	 * @param int   $user_id User ID.
	 * @param array $args    Query arguments.
	 *
	 * @return array
	 */
	public function get_user_sessions( $user_id, $args = array() ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return array();
		}

		$this->ensure_schema();

		$args = wp_parse_args(
			$args,
			array(
				'limit'  => 100,
				'offset' => 0,
				'order'  => 'DESC',
			)
		);

		$limit  = max( 1, (int) $args['limit'] );
		$offset = max( 0, (int) $args['offset'] );
		$order  = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';

		global $wpdb;

		$sql = $wpdb->prepare(
			"SELECT * FROM {$this->get_sessions_table()} WHERE user_id = %d ORDER BY login_time {$order} LIMIT %d OFFSET %d",
			$user_id,
			$limit,
			$offset
		);

		$sessions = $wpdb->get_results( $sql );

		return $sessions ? $sessions : array();
	}

	/**
	 * Retrieve aggregated stats for a user.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return array
	 */
	public function get_user_stats( $user_id ) {
		$user_id = absint( $user_id );
		$defaults = array(
			'user_id'            => $user_id,
			'total_logins'       => 0,
			'active_sessions'    => 0,
			'total_duration'     => 0,
			'average_duration'   => 0,
			'last_login'         => null,
			'last_seen'          => null,
			'last_ip'            => '',
			'sessions_with_time' => 0,
		);

		if ( ! $user_id ) {
			return $defaults;
		}

		$this->ensure_schema();

		global $wpdb;
		$table = $this->get_sessions_table();

		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT
					COUNT(*) AS total_sessions,
					SUM(CASE WHEN logout_time IS NULL THEN 1 ELSE 0 END) AS active_sessions,
					SUM(COALESCE(session_duration, 0)) AS total_duration,
					SUM(CASE WHEN session_duration IS NOT NULL AND session_duration > 0 THEN 1 ELSE 0 END) AS sessions_with_duration,
					MAX(login_time) AS last_login,
					MAX(last_seen) AS last_seen
				FROM $table
				WHERE user_id = %d",
				$user_id
			),
			ARRAY_A
		);

		if ( ! $row ) {
			return $defaults;
		}

		$last_ip = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ip_address FROM $table WHERE user_id = %d ORDER BY login_time DESC LIMIT 1",
				$user_id
			)
		);

		$total_logins     = (int) $row['total_sessions'];
		$sessions_with_dt = (int) $row['sessions_with_duration'];
		$total_duration   = (int) $row['total_duration'];
		$average_duration = $sessions_with_dt > 0 ? (int) floor( $total_duration / $sessions_with_dt ) : 0;

		return array(
			'user_id'            => $user_id,
			'total_logins'       => $total_logins,
			'active_sessions'    => (int) $row['active_sessions'],
			'total_duration'     => $total_duration,
			'average_duration'   => $average_duration,
			'last_login'         => $row['last_login'],
			'last_seen'          => $row['last_seen'],
			'last_ip'            => $last_ip,
			'sessions_with_time' => $sessions_with_dt,
		);
	}

	/**
	 * Retrieve unique IP addresses for a user.
	 *
	 * @param int $user_id User ID.
	 *
	 * @return array
	 */
	public function get_unique_ips_for_user( $user_id ) {
		$user_id = absint( $user_id );
		if ( ! $user_id ) {
			return array();
		}

		$this->ensure_schema();

		global $wpdb;
		$table = $this->get_sessions_table();

		$ips = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT ip_address FROM $table WHERE user_id = %d AND ip_address <> ''",
				$user_id
			)
		);

		return $ips ? array_values( array_filter( array_map( 'trim', $ips ) ) ) : array();
	}

	/**
	 * Retrieve a summary of all corporate accounts.
	 *
	 * @return array
	 */
	public function get_corporate_accounts_summary() {
		if ( ! class_exists( 'MPCA_Corporate_Account' ) ) {
			return array();
		}

		$records = MPCA_Corporate_Account::get_all( 'id DESC' );
		if ( empty( $records ) ) {
			return array();
		}

		$summaries = array();
		foreach ( $records as $record ) {
			$account = ( $record instanceof MPCA_Corporate_Account ) ? $record : new MPCA_Corporate_Account( $record );
			if ( empty( $account->id ) ) {
				continue;
			}

			$owner         = get_userdata( $account->user_id );
			$sub_user_ids  = $this->get_corporate_account_user_ids( $account->id );
			$aggregate     = $this->get_aggregate_stats_for_users( $sub_user_ids );
			$product_label = $this->build_corporate_account_label( $account, $owner );

			$summaries[] = array(
				'id'              => (int) $account->id,
				'name'            => $product_label['name'],
				'product'         => $product_label['product'],
				'owner'           => $owner,
				'sub_user_count'  => count( $sub_user_ids ),
				'allowed_seats'   => isset( $account->num_sub_accounts ) ? (int) $account->num_sub_accounts : 0,
				'stats'           => $aggregate,
			);
		}

		return $summaries;
	}

	/**
	 * Retrieve detail for a specific corporate account.
	 *
	 * @param int $corporate_id Corporate account ID.
	 *
	 * @return array|null
	 */
	public function get_corporate_account_detail( $corporate_id ) {
		if ( ! class_exists( 'MPCA_Corporate_Account' ) ) {
			return null;
		}

		$record = MPCA_Corporate_Account::get_one( $corporate_id );
		if ( ! $record ) {
			return null;
		}

		$account = ( $record instanceof MPCA_Corporate_Account ) ? $record : new MPCA_Corporate_Account( $record );
		if ( empty( $account->id ) ) {
			return null;
		}

		$owner        = get_userdata( $account->user_id );
		$sub_user_ids = $this->get_corporate_account_user_ids( $account->id );
		$aggregate    = $this->get_aggregate_stats_for_users( $sub_user_ids );
		$labels       = $this->build_corporate_account_label( $account, $owner );

		$sub_users = array();
		foreach ( $sub_user_ids as $sub_user_id ) {
			$user = get_userdata( $sub_user_id );
			if ( ! $user ) {
				continue;
			}

			$sub_users[] = array(
				'user'  => $user,
				'stats' => $this->get_user_stats( $user->ID ),
			);
		}

		usort(
			$sub_users,
			function ( $a, $b ) {
				return strcasecmp( $a['user']->display_name, $b['user']->display_name );
			}
		);

		return array(
			'id'              => (int) $account->id,
			'account'         => $account,
			'owner'           => $owner,
			'name'            => $labels['name'],
			'product'         => $labels['product'],
			'allowed_seats'   => isset( $account->num_sub_accounts ) ? (int) $account->num_sub_accounts : 0,
			'sub_user_count'  => count( $sub_user_ids ),
			'sub_users'       => $sub_users,
			'stats'           => $aggregate,
		);
	}

	/**
	 * Get IDs of sub-users associated with a corporate account.
	 *
	 * @param int $corporate_id Corporate account ID.
	 *
	 * @return array
	 */
	private function get_corporate_account_user_ids( $corporate_id ) {
		global $wpdb;

		$meta_key = 'mpca_corporate_account_id';
		$results  = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key = %s AND meta_value = %s",
				$meta_key,
				$corporate_id
			)
		);

		return $results ? array_map( 'intval', $results ) : array();
	}

	/**
	 * Aggregate stats for a set of users.
	 *
	 * @param array $user_ids User IDs.
	 *
	 * @return array
	 */
	private function get_aggregate_stats_for_users( array $user_ids ) {
		$user_ids = array_filter( array_map( 'absint', $user_ids ) );
		$defaults = array(
			'total_logins'    => 0,
			'active_sessions' => 0,
			'total_duration'  => 0,
			'last_login'      => null,
		);

		if ( empty( $user_ids ) ) {
			return $defaults;
		}

		$this->ensure_schema();

		global $wpdb;
		$table = $this->get_sessions_table();

		$ids_sql = implode( ',', $user_ids );
		$row     = $wpdb->get_row(
			"SELECT
				COUNT(*) AS total_sessions,
				SUM(CASE WHEN logout_time IS NULL THEN 1 ELSE 0 END) AS active_sessions,
				SUM(COALESCE(session_duration, 0)) AS total_duration,
				MAX(login_time) AS last_login
			FROM $table
			WHERE user_id IN ($ids_sql)",
			ARRAY_A
		);

		if ( ! $row ) {
			return $defaults;
		}

		return array(
			'total_logins'    => (int) $row['total_sessions'],
			'active_sessions' => (int) $row['active_sessions'],
			'total_duration'  => (int) $row['total_duration'],
			'last_login'      => $row['last_login'],
		);
	}

	/**
	 * Build a display label for a corporate account.
	 *
	 * @param MPCA_Corporate_Account $account Account object.
	 * @param WP_User|null           $owner   Owner user object.
	 *
	 * @return array
	 */
	private function build_corporate_account_label( $account, $owner ) {
		$name    = $owner ? sprintf( __( '%s\'s Corporate Account', 'tbb-login-tracker' ), $owner->display_name ) : sprintf( __( 'Corporate Account #%d', 'tbb-login-tracker' ), $account->id );
		$product = '';

		if ( method_exists( $account, 'get_obj' ) ) {
			try {
				$obj = $account->get_obj();
				if ( $obj && method_exists( $obj, 'product' ) ) {
					$product_obj = $obj->product();
					if ( $product_obj && isset( $product_obj->post_title ) ) {
						$product = $product_obj->post_title;
					}
				}
			} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
				// Ignore errors retrieving product info.
			}
		}

		return array(
			'name'    => $name,
			'product' => $product,
		);
	}

	/**
	 * Count page views for the provided session IDs.
	 *
	 * @param array $session_ids Session IDs.
	 *
	 * @return array
	 */
	private function get_pageview_counts( array $session_ids ) {
		$session_ids = array_filter( array_map( 'absint', $session_ids ) );
		if ( empty( $session_ids ) ) {
			return array();
		}

		global $wpdb;
		$table = $this->get_pageviews_table();

		$ids_sql = implode( ',', $session_ids );
		$results = $wpdb->get_results(
			"SELECT session_id, COUNT(*) AS total FROM $table WHERE session_id IN ($ids_sql) GROUP BY session_id",
			OBJECT_K
		);

		$counts = array();
		foreach ( (array) $results as $session_id => $row ) {
			$counts[ (int) $session_id ] = isset( $row->total ) ? (int) $row->total : 0;
		}

		return $counts;
	}

	/**
	 * Public helper to retrieve pageview counts.
	 *
	 * @param array $session_ids Session IDs.
	 *
	 * @return array
	 */
	public function get_session_pageview_counts( array $session_ids ) {
		return $this->get_pageview_counts( $session_ids );
	}

	/**
	 * Calculate duration in seconds.
	 *
	 * @param string $start Start datetime (mysql format).
	 * @param string $end   End datetime (mysql format).
	 *
	 * @return int
	 */
	private function calculate_duration_seconds( $start, $end ) {
		$start_ts = strtotime( $start );
		$end_ts   = strtotime( $end );

		if ( ! $start_ts || ! $end_ts ) {
			return 0;
		}

		$diff = $end_ts - $start_ts;

		return $diff > 0 ? $diff : 0;
	}

	/**
	 * Format duration as human readable string.
	 *
	 * @param int $seconds Duration in seconds.
	 *
	 * @return string
	 */
	private function format_duration_seconds( $seconds ) {
		if ( $seconds < 60 ) {
			return sprintf( _n( '%s second', '%s seconds', $seconds, 'tbb-login-tracker' ), number_format_i18n( $seconds ) );
		}

		$minutes = floor( $seconds / 60 );
		$remaining_seconds = $seconds % 60;

		if ( $minutes < 60 ) {
			return sprintf(
				/* translators: 1: minutes, 2: seconds */
				__( '%1$s min %2$s sec', 'tbb-login-tracker' ),
				number_format_i18n( $minutes ),
				number_format_i18n( $remaining_seconds )
			);
		}

		$hours   = floor( $minutes / 60 );
		$minutes = $minutes % 60;

		return sprintf(
			/* translators: 1: hours, 2: minutes */
			__( '%1$s hr %2$s min', 'tbb-login-tracker' ),
			number_format_i18n( $hours ),
			number_format_i18n( $minutes )
		);
	}

	/**
	 * Format datetime for display respecting site timezone.
	 *
	 * @param string $datetime MySQL datetime string.
	 *
	 * @return string
	 */
	private function format_datetime( $datetime ) {
		$timestamp = strtotime( $datetime );
		if ( ! $timestamp ) {
			return $datetime;
		}

		return date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Determine the client's IP address.
	 *
	 * @return string
	 */
	private function get_client_ip() {
		$ip = '';

		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			$ip  = trim( $ips[0] );
		} elseif ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CLIENT_IP'] ) );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		return $ip;
	}

	/**
	 * Build a readable label for a logged page view URL.
	 *
	 * @param string $url Page URL.
	 *
	 * @return string
	 */
	private function get_pageview_label( $url ) {
		if ( empty( $url ) ) {
			return '';
		}

		$post_id = url_to_postid( $url );
		if ( $post_id ) {
			$title = get_the_title( $post_id );
			if ( $title ) {
				return $title;
			}
		}

		$parsed_url = wp_parse_url( $url );
		if ( empty( $parsed_url['path'] ) ) {
			return $url;
		}

		$path = trim( $parsed_url['path'], '/' );
		if ( '' === $path ) {
			return __( 'Home', 'tbb-login-tracker' );
		}

		$segments = explode( '/', $path );
		$last     = end( $segments );

		if ( '' === $last && count( $segments ) > 1 ) {
			$last = prev( $segments );
		}

		if ( false !== strpos( $path, 'wp-json' ) ) {
			$endpoint = trim( str_replace( 'wp-json', '', $path ), '/' );
			if ( '' === $endpoint ) {
				return __( 'REST API', 'tbb-login-tracker' );
			}

			$endpoint = str_replace( array( '-', '_' ), ' ', $endpoint );
			$endpoint = preg_replace( '#/{2,}#', '/', $endpoint );
			$endpoint = str_replace( '/', ' › ', $endpoint );

			return sprintf(
				/* translators: %s: REST API endpoint path */
				__( 'REST: %s', 'tbb-login-tracker' ),
				ucwords( $endpoint )
			);
		}

		if ( ! $last ) {
			return $url;
		}

		$label = ucwords( str_replace( array( '-', '_' ), ' ', $last ) );

		return $label ? $label : $url;
	}

	/**
	 * Build full current URL.
	 *
	 * @return string
	 */
	private function get_current_url() {
		$host        = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';
		if ( empty( $host ) || empty( $request_uri ) ) {
			return '';
		}

		$scheme = is_ssl() ? 'https://' : 'http://';

		return esc_url_raw( $scheme . $host . $request_uri );
	}

	/**
	 * Retrieve current session token (if any).
	 *
	 * @return string
	 */
	private function get_session_token() {
		if ( ! function_exists( 'wp_get_session_token' ) ) {
			require_once ABSPATH . WPINC . '/pluggable.php';
		}

		$token = wp_get_session_token();

		if ( ! $token && isset( $_COOKIE[ LOGGED_IN_COOKIE ] ) ) {
			$cookie = wp_unslash( $_COOKIE[ LOGGED_IN_COOKIE ] );
			$parts  = explode( '|', $cookie );
			if ( isset( $parts[2] ) ) {
				$token = $parts[2];
			}
		}

		return $token;
	}

	/**
	 * Get hashed session token.
	 *
	 * @param string $token Raw session token.
	 *
	 * @return string
	 */
	private function hash_token( $token ) {
		return hash( 'sha256', $token );
	}

	/**
	 * Get fully qualified name of the sessions table.
	 *
	 * @return string
	 */
	private function get_sessions_table() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_SESSIONS;
	}

	/**
	 * Get fully qualified name of the pageviews table.
	 *
	 * @return string
	 */
	private function get_pageviews_table() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_PAGES;
	}
}

register_activation_hook( __FILE__, array( 'TBB_Login_Activity_Tracker', 'activate' ) );
TBB_Login_Activity_Tracker::instance();

