<?php
/**
 * Custom login page: shows the screens at its URL and passes the form to portico_process().
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

if ( '' === (string) get_option( 'permalink_structure' ) ) {
	return;
}

add_filter( 'portico_public_login_url', 'portico_own_page_public_url' );
add_filter( 'portico_screen_url', 'portico_own_page_screen_url', 10, 2 );
add_filter( 'portico_show_links', 'portico_own_page_show_links', 20 );

if ( portico_is_own_page() ) {
	add_action( 'wp_loaded', 'portico_own_page', PHP_INT_MAX );
}

/**
 * The request came to the custom page.
 *
 * @return bool
 */
function portico_is_own_page() {
	static $is = null;

	if ( null === $is ) {
		$is = 'index.php' === portico_main_script() && portico_request_path() === portico_get( 'own-page', 'slug' );
	}

	return $is;
}

/**
 * Public login page for core and other modules.
 *
 * @return string
 */
function portico_own_page_public_url() {
	return portico_own_page_url();
}

/**
 * Screens lead to the custom page from the page itself and where the visitor does not know the service URL.
 *
 * @param string $url    URL on the standard page.
 * @param string $screen Screen.
 * @return string
 */
function portico_own_page_screen_url( $url, $screen ) {
	return portico_is_own_page() || portico_own_page_hides_staff() ? portico_own_page_url( $screen ) : $url;
}

/**
 * Links can be shown to everyone: for those who do not know the service URL they lead to the custom page.
 *
 * @param bool $show Whether to show.
 * @return bool
 */
function portico_own_page_show_links( $show ) {
	return $show || portico_is_own_page() || portico_own_page_hides_staff();
}

/**
 * A service URL is set and the visitor does not know it.
 *
 * @return bool
 */
function portico_own_page_hides_staff() {
	return portico_is_active( 'login-url' ) && '' !== portico_get( 'login-url', 'slug' ) && ! portico_knows_login_url();
}

/**
 * Handles the form and shows the screen.
 */
function portico_own_page() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- shared constant of cache plugins.
	}
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	portico_referrer_header();

	// phpcs:disable WordPress.Security.NonceVerification -- portico_process() verifies the token.
	$screen = sanitize_key( portico_input( $_GET, 'screen' ) );
	$screen = in_array( $screen, array( 'step', 'register', 'recover', 'reset' ), true ) ? $screen : 'login';
	$args   = array(
		'redirect_to' => sanitize_url( wp_unslash( portico_input( $_REQUEST, 'redirect_to' ) ) ),
	);
	if ( 'reset' === $screen ) {
		$args['hidden'] = portico_reset_fields();
	}

	if ( $_POST ) {
		$args['errors'] = portico_own_page_result( $screen, portico_process( $screen, $_POST ) );
		$args['values'] = array(
			'log'        => sanitize_text_field( wp_unslash( portico_input( $_POST, 'log' ) ) ),
			'rememberme' => ! empty( $_POST['rememberme'] ),
			'user_email' => sanitize_text_field( wp_unslash( portico_input( $_POST, 'user_email' ) ) ),
		);
	} elseif ( in_array( $screen, array( 'login', 'register' ), true ) && is_user_logged_in() ) {
		wp_safe_redirect( portico_destination( wp_get_current_user(), $args['redirect_to'] ) );
		exit;
	} elseif ( 'login' === $screen ) {
		$args['notice'] = portico_login_notice( false );
	} elseif ( 'reset' === $screen && ! portico_reset_user( $args['hidden']['rp_login'], $args['hidden']['rp_key'] ) ) {
		portico_own_page_message( array( 'errors' => portico_reset_link_error() ), 'recover' );
	}
	// phpcs:enable WordPress.Security.NonceVerification

	if ( 'register' === $screen && ! portico_can_register() ) {
		portico_own_page_message( array( 'errors' => new WP_Error( 'portico_register', __( 'Registration is closed.', 'portico-login' ) ) ) );
	}
	if ( 'step' === $screen ) {
		$args['pending'] = portico_get_pending();
		if ( ! $args['pending'] ) {
			portico_own_page_message( array( 'errors' => portico_pending_expired() ) );
		}
	}

	portico_own_page_show( $screen, $args );
}

/**
 * Shows the form result. Returns only on an error the visitor can fix.
 *
 * @param string $screen Screen.
 * @param array  $result Result of portico_process().
 * @return WP_Error
 */
function portico_own_page_result( $screen, array $result ) {
	switch ( $result['status'] ) {
		case 'error':
			if ( $result['expired'] ) {
				portico_own_page_message( array( 'errors' => $result['errors'] ), 'reset' === $screen ? 'recover' : 'login' );
			}
			return $result['errors'];

		case 'step':
			wp_safe_redirect( portico_own_page_url( 'step' ) );
			exit;

		case 'sent':
			$notice = 'register' === $screen
				? __( 'Check your email. If the address is correct, we have sent a message with the next steps.', 'portico-login' )
				: __( 'Check your email. If this address has an account, we have sent a link to set a new password.', 'portico-login' );
			portico_own_page_message( array( 'notice' => $notice ) );
	}

	if ( 'reset' === $screen ) {
		portico_own_page_message( array( 'notice' => __( 'The password has been changed. Sign in with the new password.', 'portico-login' ) ) );
	}
	wp_safe_redirect( $result['redirect'] );
	exit;
}

/**
 * Screen with a message instead of the form.
 *
 * @param array  $args errors or notice.
 * @param string $next Screen the link leads to.
 */
function portico_own_page_message( array $args, $next = 'login' ) {
	$args['screens'] = array( $next );
	portico_own_page_show( 'message', $args );
}

/**
 * Outputs the whole page. Theme styles and scripts are not loaded: the look comes entirely from the plugin.
 *
 * @param string $screen Screen.
 * @param array  $args   Screen data.
 */
function portico_own_page_show( $screen, array $args ) {
	$design = portico_is_active( 'design' );
	if ( $design ) {
		portico_design_enqueue();
	} else {
		portico_enqueue_screens();
	}
	wp_enqueue_style( 'portico-own-page', plugins_url( 'own-page.css', __FILE__ ), array( 'portico' ), (string) filemtime( __DIR__ . '/own-page.css' ) );
	/** This action is documented in wp-login.php: step modules and captchas of other plugins attach to it. */
	do_action( 'login_enqueue_scripts' );
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<meta name="referrer" content="strict-origin">
	<title><?php echo esc_html( portico_screen_title( $screen ) . ' — ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ); ?></title>
	<?php
	wp_site_icon();
	if ( $design ) {
		portico_design_print_fonts();
	}
	wp_print_styles();
	wp_print_head_scripts();
	?>
</head>
<body class="portico-page">
	<h1 class="portico-page__title"><?php echo esc_html( portico_screen_title( $screen ) ); ?></h1>
	<?php
	if ( $design ) {
		portico_design_open( array( 'page' => true ) );
	} else {
		echo '<main class="portico-page__main">';
	}
	portico_render_screen( $screen, $args );
	/* translators: %s: site title. */
	$back = sprintf( __( 'Back to %s', 'portico-login' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
	printf( '<p class="portico-page__back"><a href="%s">%s</a></p>', esc_url( home_url( '/' ) ), esc_html( $back ) );
	if ( $design ) {
		portico_design_close();
	} else {
		echo '</main>';
	}
	_wp_footer_scripts();
	?>
</body>
</html>
	<?php
	exit;
}
