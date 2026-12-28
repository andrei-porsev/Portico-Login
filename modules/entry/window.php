<?php
/**
 * Screens inside the window: returns a form with a new token and accepts the submitted one. Only portico_process() signs in.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Responds to the window. A redirect URL for a signed-in user, a screen for a guest.
 */
function portico_entry_respond() {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- shared constant of cache plugins.
	}
	nocache_headers();
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- opening changes nothing, portico_process() verifies the form token.
	if ( ! $_POST || ! portico_is_own_origin() ) {
		wp_send_json_error( null, 403 );
	}

	$args = array(
		'redirect_to' => sanitize_url( wp_unslash( portico_input( $_POST, 'redirect_to' ) ) ),
	);
	if ( is_user_logged_in() ) {
		wp_send_json_success( array( 'redirect' => portico_destination( wp_get_current_user(), $args['redirect_to'] ) ) );
	}

	add_filter( 'portico_screen_url', 'portico_entry_mark_url', PHP_INT_MAX, 2 );
	add_filter( 'portico_show_links', '__return_true', PHP_INT_MAX );

	$action = sanitize_key( portico_input( $_POST, 'portico_action' ) );
	if ( in_array( $action, array( 'login', 'step', 'register', 'recover' ), true ) ) {
		$args['values'] = array(
			'log'        => sanitize_text_field( wp_unslash( portico_input( $_POST, 'log' ) ) ),
			'rememberme' => ! empty( $_POST['rememberme'] ),
			'user_email' => sanitize_text_field( wp_unslash( portico_input( $_POST, 'user_email' ) ) ),
		);

		list( $screen, $args ) = portico_entry_result( $action, portico_process( $action, $_POST ), $args );
	} else {
		$screen = sanitize_key( portico_input( $_POST, 'screen' ) );
		if ( ! in_array( $screen, array( 'login', 'register', 'recover' ), true ) ) {
			// A window closed by mistake or a refreshed page: sign-in continues from the same step.
			$screen = portico_get_pending() ? 'step' : 'login';
		}
	}
	$mode = sanitize_key( portico_input( $_POST, 'mode' ) );
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	wp_send_json_success( portico_entry_answer( $screen, $args, $mode ) );
}

/**
 * Marks screen URLs: by the mark the script shows the screen in the same window.
 *
 * @param string $url    Screen URL.
 * @param string $screen Screen.
 * @return string
 */
function portico_entry_mark_url( $url, $screen ) {
	return $url . '#portico-' . $screen;
}

/**
 * Next screen after the form is submitted. On successful sign-in sends the response itself.
 *
 * @param string $screen Submitted screen.
 * @param array  $result Result of portico_process().
 * @param array  $args   Screen data.
 * @return array{0: string, 1: array} Screen and its data.
 */
function portico_entry_result( $screen, array $result, array $args ) {
	if ( 'done' === $result['status'] ) {
		wp_send_json_success( array( 'redirect' => $result['redirect'] ) );
	}
	if ( 'step' === $result['status'] ) {
		return array( 'step', $args );
	}
	if ( 'sent' === $result['status'] ) {
		$notice = 'register' === $screen
			? __( 'Check your email. If the address is correct, we have sent a message with the next steps.', 'portico-login' )
			: __( 'Check your email. If this address has an account, we have sent a link to set a new password.', 'portico-login' );

		return array( 'message', array( 'notice' => $notice ) + $args );
	}

	$args['errors'] = $result['errors'];

	return array( $result['expired'] ? 'message' : $screen, $args );
}

/**
 * Response with a screen: markup, title and styles the page does not have yet.
 *
 * @param string $screen Screen.
 * @param array  $args   Screen data.
 * @param string $mode   Mode of a new window; an empty string when the window is already open and only the screen is needed.
 * @return array
 */
function portico_entry_answer( $screen, array $args, $mode ) {
	if ( 'register' === $screen && ! portico_can_register() ) {
		$screen         = 'message';
		$args['errors'] = new WP_Error( 'portico_register', __( 'Registration is closed.', 'portico-login' ) );
	}
	if ( 'step' === $screen ) {
		$args['pending'] = portico_get_pending();
		if ( ! $args['pending'] ) {
			$screen         = 'message';
			$args['errors'] = portico_pending_expired();
		}
	}
	$args['screens'] = array( 'login' );

	$modes = portico_entry_modes();
	if ( '' !== $mode && ! isset( $modes[ $mode ] ) ) {
		wp_send_json_error( null, 400 );
	}

	ob_start();
	if ( '' === $mode ) {
		portico_render_screen( $screen, $args );
	} else {
		portico_entry_enqueue_window( $mode );
		portico_entry_window( $screen, $args );
	}

	return array(
		'screen' => $screen,
		'html'   => ob_get_clean(),
		'class'  => '' === $mode ? '' : portico_entry_window_class( $mode ),
		'styles' => portico_entry_styles(),
	);
}

/**
 * Window classes. With the Design module the window takes the frame variables.
 *
 * @param string $mode Mode.
 * @return string
 */
function portico_entry_window_class( $mode ) {
	return 'portico-window ' . portico_entry_modes()[ $mode ]['class'] . ( portico_is_active( 'design' ) ? ' portico-frame' : '' );
}

/**
 * Enqueues the styles of the screens and the window.
 *
 * @param string     $mode Mode.
 * @param array|null $look Look; null for the saved one.
 */
function portico_entry_enqueue_window( $mode, $look = null ) {
	if ( portico_is_active( 'design' ) ) {
		portico_design_enqueue( $look );
	} else {
		portico_enqueue_screens();
	}
	wp_enqueue_style( 'portico-window', plugins_url( 'window.css', __FILE__ ), array( 'portico' ), (string) filemtime( __DIR__ . '/window.css' ) );
	wp_enqueue_style( 'portico-window-' . $mode, portico_entry_modes()[ $mode ]['style'], array( 'portico-window' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the version is already in the URL.
}

/**
 * Window content: close button, screen, status line and a question on closing a pending sign-in.
 *
 * @param string     $screen Screen.
 * @param array      $args   Screen data.
 * @param array|null $look   Look; null for the saved one.
 */
function portico_entry_window( $screen, array $args, $look = null ) {
	$design = portico_is_active( 'design' );
	?>
	<button class="portico-window__close" type="button" data-window="close" aria-label="<?php esc_attr_e( 'Close', 'portico-login' ); ?>">
		<svg viewBox="0 0 18 18" aria-hidden="true" focusable="false"><path d="M3 3l12 12M15 3L3 15"/></svg>
	</button>
	<div class="portico-window__body">
		<?php
		if ( $design ) {
			portico_design_open(
				array(
					'main' => false,
					'look' => $look,
				)
			);
		}
		portico_render_screen( $screen, $args );
		if ( $design ) {
			portico_design_close( $look, false );
		}
		?>
	</div>
	<p class="portico-window__status" role="status" data-wait="<?php esc_attr_e( 'Checking…', 'portico-login' ); ?>" data-fail="<?php esc_attr_e( 'No connection to the site. Check the internet and try again.', 'portico-login' ); ?>"></p>
	<div class="portico-window__ask" role="group" aria-labelledby="portico-window-ask" hidden>
		<p id="portico-window-ask"><?php esc_html_e( 'You have not finished signing in. You can come back to this step within 10 minutes after entering the password.', 'portico-login' ); ?></p>
		<button type="button" data-window="stay"><?php esc_html_e( 'Continue signing in', 'portico-login' ); ?></button>
		<button type="button" data-window="leave"><?php esc_html_e( 'Close', 'portico-login' ); ?></button>
	</div>
	<?php
}

/**
 * Plugin styles enqueued while the screen was output.
 *
 * @return array<int, array{id: string, url: string, css: string}>
 */
function portico_entry_styles() {
	$styles = array();
	foreach ( wp_styles()->queue as $handle ) {
		$style = wp_styles()->registered[ $handle ] ?? null;
		if ( $style && str_starts_with( $handle, 'portico' ) ) {
			$styles[] = array(
				'id'  => $handle,
				'url' => $style->ver ? add_query_arg( 'ver', $style->ver, $style->src ) : $style->src,
				'css' => implode( '', $style->extra['after'] ?? array() ),
			);
		}
	}

	return $styles;
}
