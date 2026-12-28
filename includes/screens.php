<?php
/**
 * Form screens: output of templates from templates/. The same ones for the page, the window and the sidebar.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Screen title.
 *
 * @param string $screen login, step, register, recover, reset, message.
 * @return string
 */
function portico_screen_title( $screen ) {
	$titles = array(
		'login'    => __( 'Sign in', 'portico-login' ),
		'step'     => __( 'Confirm it is you', 'portico-login' ),
		'register' => __( 'Create an account', 'portico-login' ),
		'recover'  => __( 'Reset password', 'portico-login' ),
		'reset'    => __( 'New password', 'portico-login' ),
		'message'  => __( 'Sign-in', 'portico-login' ),
	);

	return $titles[ $screen ];
}

/**
 * Screen URL.
 *
 * @param string $screen login, step, register, recover, reset.
 * @return string
 */
function portico_screen_url( $screen ) {
	$actions = array(
		'login'    => '',
		'step'     => '?action=portico_step',
		'register' => '?action=register',
		'recover'  => '?action=lostpassword',
		'reset'    => '?action=rp',
	);

	/**
	 * Screen URL: lets the screens be shown on a custom page.
	 *
	 * @param string $url    URL on the standard login page.
	 * @param string $screen Screen.
	 */
	return apply_filters( 'portico_screen_url', site_url( 'wp-login.php' . $actions[ $screen ], 'login' ), $screen );
}

/**
 * Whether the visitor can see links to sign-in, registration and recovery.
 *
 * @return bool
 */
function portico_show_links() {
	/**
	 * Show links to the sign-in screens.
	 *
	 * @param bool $show Whether to show.
	 */
	return (bool) apply_filters( 'portico_show_links', true );
}

/**
 * Whether registration is open.
 *
 * @return bool
 */
function portico_can_register() {
	/**
	 * Registration is open.
	 *
	 * @param bool $can WordPress setting "Anyone can register".
	 */
	return (bool) apply_filters( 'portico_can_register', (bool) get_option( 'users_can_register' ) );
}

/**
 * Outputs a screen.
 *
 * @param string $screen login, step, register, recover, reset, message.
 * @param array  $args {
 *     Screen data.
 *
 *     @type WP_Error $errors      Errors. The code of a field error equals the field name.
 *     @type string   $notice      Message, not an error.
 *     @type array    $values      Field values: name => value.
 *     @type string   $redirect_to Where to return after sign-in.
 *     @type array    $hidden      Custom hidden fields: name => value.
 *     @type array    $pending     Pending sign-in, only for step.
 *     @type bool     $links       Show links to other screens.
 * }
 */
function portico_render_screen( $screen, array $args = array() ) {
	$args = array_merge(
		array(
			'errors'      => new WP_Error(),
			'notice'      => '',
			'values'      => array(),
			'redirect_to' => '',
			'hidden'      => array(),
			'pending'     => array(),
			'links'       => portico_show_links(),
		),
		$args,
		// The window and the page can be shown together: field ids do not repeat.
		array( 'id' => wp_unique_id( 'portico-' ) )
	);

	printf(
		'<section class="portico portico--%s" aria-labelledby="%s-title">',
		esc_attr( $screen ),
		esc_attr( $args['id'] )
	);
	printf( '<h2 class="portico__title" id="%s-title">%s</h2>', esc_attr( $args['id'] ), esc_html( portico_screen_title( $screen ) ) );
	portico_render_notices( $args );
	require PORTICO_DIR . '/templates/' . $screen . '.php';
	echo '</section>';
}

/**
 * Message and errors that do not belong to fields.
 *
 * @param array $args Screen data.
 */
function portico_render_notices( array $args ) {
	if ( '' !== $args['notice'] ) {
		printf( '<p class="portico__notice" role="status">%s</p>', esc_html( $args['notice'] ) );
	}

	$messages = array();
	foreach ( $args['errors']->get_error_codes() as $code ) {
		if ( ! in_array( $code, array( 'log', 'pwd', 'user_email', 'pass1', 'pass2' ), true ) ) {
			$messages = array_merge( $messages, $args['errors']->get_error_messages( $code ) );
		}
	}
	if ( $messages ) {
		echo '<div class="portico__error" role="alert">';
		foreach ( $messages as $message ) {
			printf( '<p>%s</p>', wp_kses_post( $message ) );
		}
		echo '</div>';
	}
}

/**
 * Form start: URL, token, hidden fields.
 *
 * @param string $screen Screen.
 * @param array  $args   Screen data.
 */
function portico_form_open( $screen, array $args ) {
	$hidden = array_merge(
		array(
			'portico_action' => $screen,
			'portico_token'  => wp_create_nonce( 'portico_' . $screen ),
			'redirect_to'    => $args['redirect_to'],
		),
		$args['hidden']
	);

	printf( '<form class="portico__form" method="post" action="%s" novalidate>', esc_url( portico_screen_url( $screen ) ) );
	foreach ( $hidden as $name => $value ) {
		printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
	}
}

/**
 * Form field with a label and an error.
 *
 * @param array  $args  Screen data.
 * @param string $name  Field name.
 * @param string $label Label.
 * @param array  $attrs Field attributes: type, autocomplete and others.
 */
function portico_render_input( array $args, $name, $label, array $attrs ) {
	$id     = $args['id'] . '-' . $name;
	$errors = $args['errors']->get_error_messages( $name );
	$attrs  = array_merge(
		array(
			'class' => 'portico__input',
			'id'    => $id,
			'name'  => $name,
			'value' => 'password' === $attrs['type'] ? '' : ( $args['values'][ $name ] ?? '' ),
		),
		$attrs
	);
	if ( $errors ) {
		$attrs['aria-invalid']     = 'true';
		$attrs['aria-describedby'] = $id . '-error';
	}

	echo '<div class="portico__field">';
	printf( '<label class="portico__label" for="%s">%s</label>', esc_attr( $id ), esc_html( $label ) );
	echo '<input';
	foreach ( $attrs as $attr => $value ) {
		printf( ' %s="%s"', esc_attr( $attr ), esc_attr( $value ) );
	}
	echo ' required>';
	if ( $errors ) {
		printf( '<p class="portico__field-error" id="%s-error">%s</p>', esc_attr( $id ), esc_html( implode( ' ', $errors ) ) );
	}
	echo '</div>';
}

/**
 * Links to other screens.
 *
 * @param array    $args    Screen data.
 * @param string[] $screens Screens: login, register, recover.
 */
function portico_render_links( array $args, array $screens ) {
	$labels = array(
		'login'    => __( 'Sign in', 'portico-login' ),
		'register' => __( 'Create an account', 'portico-login' ),
		'recover'  => __( 'Forgot your password?', 'portico-login' ),
	);
	if ( ! portico_can_register() ) {
		$screens = array_diff( $screens, array( 'register' ) );
	}
	if ( ! $args['links'] || ! $screens ) {
		return;
	}

	echo '<ul class="portico__links">';
	foreach ( $screens as $screen ) {
		$url = portico_screen_url( $screen );
		if ( '' !== $args['redirect_to'] ) {
			$url = add_query_arg( 'redirect_to', rawurlencode( $args['redirect_to'] ), $url );
		}
		printf( '<li><a class="portico__link" href="%s">%s</a></li>', esc_url( $url ), esc_html( $labels[ $screen ] ) );
	}
	echo '</ul>';
}

/**
 * Enqueues the screen styles.
 */
function portico_enqueue_screens() {
	wp_enqueue_style( 'portico', plugins_url( 'assets/auth.css', PORTICO_FILE ), array(), (string) filemtime( PORTICO_DIR . '/assets/auth.css' ) );
}
