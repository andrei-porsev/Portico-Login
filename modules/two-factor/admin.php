<?php
/**
 * Admin: page of the user's own factor, a link to it in the profile, exemptions.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

const PORTICO_TWO_FACTOR_PAGE = 'portico-two-factor';

add_action( 'admin_menu', 'portico_two_factor_menu' );
add_action( 'show_user_profile', 'portico_two_factor_profile' );
add_action( 'portico_section_content', 'portico_two_factor_section' );
add_action( 'admin_post_portico_exempt', 'portico_two_factor_save_exempt' );

/**
 * Page of the user's own factor: under Users, or under Profile without access to them.
 */
function portico_two_factor_menu() {
	$title = __( 'Second step at sign-in', 'portico-login' );
	$hook  = add_users_page( $title, $title, 'read', PORTICO_TWO_FACTOR_PAGE, 'portico_two_factor_page' );
	add_action( 'load-' . $hook, 'portico_two_factor_load' );
}

/**
 * Page URL.
 *
 * @return string
 */
function portico_two_factor_url() {
	return add_query_arg( 'page', PORTICO_TWO_FACTOR_PAGE, admin_url( current_user_can( 'edit_users' ) ? 'users.php' : 'profile.php' ) );
}

/**
 * Handles the form before output and enqueues the sign-in screen styles.
 */
function portico_two_factor_load() {
	if ( $_POST ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- portico_two_factor_manage() verifies the token.
		portico_two_factor_result( portico_two_factor_manage( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	add_action( 'admin_enqueue_scripts', 'portico_enqueue_screens' );
	add_action( 'admin_enqueue_scripts', 'portico_two_factor_styles' );
}

/**
 * Form result within the request.
 *
 * @param array|null $save New result.
 * @return array|null
 */
function portico_two_factor_result( $save = null ) {
	static $result = null;

	$result = $save ?? $result;

	return $result;
}

/**
 * Outputs the page.
 */
function portico_two_factor_page() {
	printf( '<div class="wrap"><h1>%s</h1>', esc_html__( 'Second step at sign-in', 'portico-login' ) );
	portico_two_factor_render_panel( portico_two_factor_result(), portico_two_factor_url() );
	echo '</div>';
}

/**
 * Status and link in the profile.
 *
 * @param WP_User $user User.
 */
function portico_two_factor_profile( $user ) {
	?>
	<h2><?php esc_html_e( 'Second step at sign-in', 'portico-login' ); ?></h2>
	<p>
		<?php echo esc_html( portico_two_factor_state( portico_two_factor_get( $user->ID ) ) ); ?>.
		<a href="<?php echo esc_url( portico_two_factor_url() ); ?>"><?php esc_html_e( 'Manage the second step', 'portico-login' ); ?></a>
	</p>
	<?php
}

/**
 * Warning about exemptions in Overview and their list in the module section.
 *
 * @param string $section Section.
 */
function portico_two_factor_section( $section ) {
	if ( ! in_array( $section, array( 'overview', 'two-factor' ), true ) ) {
		return;
	}

	$users = portico_two_factor_exempt_users();
	if ( 'overview' === $section ) {
		if ( $users ) {
			?>
			<p class="portico-message portico-message--warning">
				<?php
				/* translators: %s: list of email addresses. */
				echo esc_html( sprintf( __( 'The second step is not required for: %s. Unless the app is set up, these accounts are protected only by a password.', 'portico-login' ), implode( ', ', wp_list_pluck( $users, 'user_email' ) ) ) );
				?>
				<a href="<?php echo esc_url( portico_section_url( 'two-factor' ) ); ?>"><?php esc_html_e( 'Change', 'portico-login' ); ?></a>
			</p>
			<?php
		}
		return;
	}

	$notice = get_transient( 'portico_exempt_' . get_current_user_id() );
	delete_transient( 'portico_exempt_' . get_current_user_id() );
	?>
	<section class="portico-card" aria-labelledby="portico-exempt-title">
		<h3 class="portico-card__title" id="portico-exempt-title"><?php esc_html_e( 'Exceptions', 'portico-login' ); ?></h3>
		<p class="portico-card__text"><?php esc_html_e( 'These users may sign in with a password alone even if their role requires the second step. Whoever has set up the app is still asked for the code. Use it only for service accounts.', 'portico-login' ); ?></p>
		<?php if ( is_string( $notice ) ) : ?>
			<p class="portico-message portico-message--warning" role="status"><?php echo esc_html( $notice ); ?></p>
		<?php endif; ?>
		<?php if ( $users ) : ?>
			<ul class="portico-list">
				<?php foreach ( $users as $user ) : ?>
					<li class="portico-list__item">
						<span class="portico-list__section"><?php echo esc_html( $user->user_email ); ?></span>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'portico_exempt', '_wpnonce', false ); ?>
							<input type="hidden" name="action" value="portico_exempt">
							<input type="hidden" name="remove" value="<?php echo esc_attr( (string) $user->ID ); ?>">
							<button class="portico-button" type="submit">
								<?php esc_html_e( 'Remove', 'portico-login' ); ?>
								<span class="screen-reader-text"><?php echo esc_html( $user->user_email ); ?></span>
							</button>
						</form>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<form class="portico-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'portico_exempt', '_wpnonce', false ); ?>
			<input type="hidden" name="action" value="portico_exempt">
			<div class="portico-field">
				<label class="portico-field__label" for="portico-exempt-email"><?php esc_html_e( 'Email of the user', 'portico-login' ); ?></label>
				<input type="email" id="portico-exempt-email" name="email" autocomplete="off" required>
			</div>
			<button class="portico-button" type="submit"><?php esc_html_e( 'Add an exception', 'portico-login' ); ?></button>
		</form>
	</section>
	<?php
}

/**
 * Adds or removes an exemption.
 */
function portico_two_factor_save_exempt() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'portico-login' ), 403 );
	}
	check_admin_referer( 'portico_exempt' );

	$remove = absint( $_POST['remove'] ?? 0 );
	$user   = $remove ? get_userdata( $remove ) : get_user_by( 'email', sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) );
	if ( $user ) {
		portico_two_factor_set_exempt( $user->ID, ! $remove );
		$notice = $remove ? __( 'The exception has been removed.', 'portico-login' ) : __( 'The exception has been added.', 'portico-login' );
	} else {
		$notice = __( 'There is no user with this email.', 'portico-login' );
	}

	set_transient( 'portico_exempt_' . get_current_user_id(), $notice, MINUTE_IN_SECONDS );
	wp_safe_redirect( portico_section_url( 'two-factor' ) );
	exit;
}
