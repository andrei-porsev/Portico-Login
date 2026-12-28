<?php
/**
 * Places where a password is set: plugin screen, admin, REST, WooCommerce.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** WooCommerce REST routes with a customer password. */
const PORTICO_PASSWORDS_CUSTOMERS = '~^/wc/v\d+/customers(/|$)~i';

/**
 * Password requirements on the new password screen. A plain list without JavaScript.
 */
function portico_passwords_hints() {
	wp_enqueue_style( 'portico-passwords', plugins_url( 'passwords.css', __FILE__ ), array( 'portico' ), (string) filemtime( __DIR__ . '/passwords.css' ) );
	wp_enqueue_script(
		'portico-passwords',
		plugins_url( 'passwords.js', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/passwords.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$id    = wp_unique_id( 'portico-rules-' );
	$min   = portico_get( 'passwords', 'min' );
	$max   = portico_get( 'passwords', 'max' );
	$texts = array(
		/* translators: 1: entered number of characters, 2: smallest allowed number. */
		'short' => __( 'Length: %1$d, at least %2$d needed', 'portico-login' ),
		/* translators: 1: entered number of characters. */
		'ok'    => __( 'Length: %1$d, that is enough', 'portico-login' ),
		/* translators: 1: entered number of characters, 2: largest allowed number. */
		'long'  => __( 'Length: %1$d, no more than %2$d allowed', 'portico-login' ),
	);
	?>
	<div class="portico-rules" data-min="<?php echo esc_attr( $min ); ?>" data-max="<?php echo esc_attr( $max ); ?>"
		<?php foreach ( $texts as $key => $text ) : ?>
			data-<?php echo esc_attr( $key ); ?>="<?php echo esc_attr( $text ); ?>"
		<?php endforeach; ?>
	>
		<div class="portico-rules__length" aria-hidden="true" hidden>
			<span class="portico-rules__bar"></span>
			<span class="portico-rules__count"></span>
		</div>
		<p class="portico-rules__status" role="status"></p>
		<ul class="portico-rules__list" id="<?php echo esc_attr( $id ); ?>">
			<li class="portico-rules__item" data-rule="length">
				<?php
				/* translators: 1: smallest number of characters, 2: largest number of characters. */
				echo esc_html( sprintf( __( 'From %1$d to %2$d characters. Several words in a row are easy to remember', 'portico-login' ), $min, $max ) );
				?>
			</li>
			<?php if ( portico_get( 'passwords', 'composition' ) ) : ?>
				<li class="portico-rules__item" data-rule="composition"><?php esc_html_e( 'At least one digit and one symbol, such as ! or #', 'portico-login' ); ?></li>
			<?php endif; ?>
			<li class="portico-rules__item"><?php esc_html_e( 'Without your email, your name or the site name', 'portico-login' ); ?></li>
			<li class="portico-rules__item"><?php esc_html_e( 'Not a common password: this is checked when you save', 'portico-login' ); ?></li>
		</ul>
	</div>
	<?php
}

/**
 * User with the form data: the new name and email must not be in the password either.
 *
 * @param int   $user_id ID; 0 when there is no account yet.
 * @param array $fields  WP_User properties => values.
 * @return WP_User
 */
function portico_passwords_person( $user_id, array $fields ) {
	$user = new WP_User( (int) $user_id );
	foreach ( $fields as $key => $value ) {
		if ( is_string( $value ) && '' !== $value ) {
			$user->$key = $value;
		}
	}

	return $user;
}

/**
 * Checks a password and moves the errors to the form.
 *
 * @param WP_Error $errors   Form errors.
 * @param string   $password Unslashed password.
 * @param WP_User  $user     User.
 * @param string   $code     Error code in this form.
 * @param mixed    $data     Error data.
 */
function portico_passwords_add_errors( WP_Error $errors, $password, WP_User $user, $code, $data = '' ) {
	foreach ( portico_check_password( $password, $user )->get_error_messages() as $message ) {
		$errors->add( $code, $message, $data );
	}
}

/**
 * Password reset in a form of WooCommerce or another plugin. The handler checks the plugin screen.
 *
 * @param WP_Error         $errors Form errors.
 * @param WP_User|WP_Error $user   User.
 */
function portico_passwords_on_reset( $errors, $user ) {
	if ( portico_state()['handler'] || ! $user instanceof WP_User ) {
		return;
	}

	// All known fields are checked: an extra field with a good password does not distract from the real one.
	foreach ( array( 'pass1', 'password_1' ) as $field ) {
		$password = wp_unslash( portico_input( $_POST, $field ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- the form that fired the hook verifies the token.
		if ( '' !== $password ) {
			portico_passwords_add_errors( $errors, $password, $user, 'pass1' );
		}
	}
}

/**
 * Profile and new user in the admin.
 *
 * @param WP_Error $errors Form errors.
 * @param bool     $update The user already exists.
 * @param stdClass $user   Form data, the password is slashed.
 */
function portico_passwords_on_profile( $errors, $update, $user ) {
	if ( empty( $user->user_pass ) ) {
		return;
	}

	$fields = array_intersect_key( (array) $user, array_flip( array( 'user_login', 'user_email', 'first_name', 'last_name', 'display_name', 'nickname' ) ) );
	portico_passwords_add_errors(
		$errors,
		wp_unslash( $user->user_pass ),
		portico_passwords_person( $update ? $user->ID : 0, wp_unslash( $fields ) ),
		'pass',
		array( 'form-field' => 'pass1' )
	);
}

/**
 * REST: WordPress users, WooCommerce customers and checkout. Runs after the permission check.
 *
 * @param mixed           $result  Ready response or null.
 * @param WP_REST_Request $request Request.
 * @param string          $route   Registered route.
 * @return mixed|WP_Error
 */
function portico_passwords_on_rest( $result, $request, $route ) {
	if ( ! in_array( $request->get_method(), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
		return $result;
	}

	$items = array();
	if ( preg_match( '~^/wp/v2/users(/|$)~i', $route ) ) {
		$items[] = array(
			'id'       => str_ends_with( $route, '/me' ) ? get_current_user_id() : $request['id'],
			'password' => $request['password'],
			'email'    => $request['email'],
			'username' => $request['username'],
			'first'    => $request['first_name'],
			'last'     => $request['last_name'],
			'name'     => $request['name'],
		);
	} elseif ( preg_match( PORTICO_PASSWORDS_CUSTOMERS, $route ) ) {
		// A batch request calls create and update directly, bypassing this hook.
		$customers = str_ends_with( $route, '/batch' )
			? array_merge( array_values( (array) $request['create'] ), array_values( (array) $request['update'] ) )
			: array( $request->get_params() );
		foreach ( array_filter( $customers, 'is_array' ) as $customer ) {
			$items[] = array(
				'id'       => $customer['id'] ?? 0,
				'password' => $customer['password'] ?? null,
				'email'    => $customer['email'] ?? '',
				'username' => $customer['username'] ?? '',
				'first'    => $customer['first_name'] ?? '',
				'last'     => $customer['last_name'] ?? '',
			);
		}
	} elseif ( preg_match( '~^/wc/store(/v\d+)?/checkout(/|$)~i', $route ) ) {
		$billing = (array) $request['billing_address'];
		$items[] = array(
			'id'       => 0,
			'password' => $request['customer_password'],
			'email'    => $billing['email'] ?? '',
			'first'    => $billing['first_name'] ?? '',
			'last'     => $billing['last_name'] ?? '',
		);
	}

	foreach ( $items as $item ) {
		if ( empty( $item['password'] ) ) {
			continue;
		}
		$user   = portico_passwords_person(
			is_numeric( $item['id'] ) ? (int) $item['id'] : 0,
			array(
				'user_login'   => $item['username'] ?? '',
				'user_email'   => $item['email'],
				'first_name'   => $item['first'],
				'last_name'    => $item['last'],
				'display_name' => $item['name'] ?? '',
			)
		);
		$errors = portico_check_password( is_scalar( $item['password'] ) ? (string) $item['password'] : '', $user );
		if ( $errors->has_errors() ) {
			return new WP_Error( 'portico_password', implode( ' ', $errors->get_error_messages() ), array( 'status' => 400 ) );
		}
	}

	return $result;
}

/**
 * Registration in the WooCommerce account.
 *
 * @param WP_Error $errors   Form errors.
 * @param string   $username Username.
 * @param string   $password Slashed password; if empty, WooCommerce generates one.
 * @param string   $email    Email.
 * @return WP_Error
 */
function portico_passwords_on_wc_register( $errors, $username, $password, $email ) {
	if ( is_string( $password ) && '' !== $password ) {
		$user = portico_passwords_person(
			0,
			array(
				'user_login' => $username,
				'user_email' => $email,
			)
		);
		portico_passwords_add_errors( $errors, wp_unslash( $password ), $user, 'password' );
	}

	return $errors;
}

/**
 * Account details in the WooCommerce account.
 *
 * @param WP_Error $errors Form errors.
 * @param stdClass $user   Form data, the password is slashed.
 */
function portico_passwords_on_wc_account( $errors, $user ) {
	if ( empty( $user->user_pass ) ) {
		return;
	}

	$fields = array_intersect_key( (array) $user, array_flip( array( 'user_email', 'first_name', 'last_name', 'display_name' ) ) );
	portico_passwords_add_errors( $errors, wp_unslash( $user->user_pass ), portico_passwords_person( $user->ID, $fields ), 'password_1' );
}

/**
 * Account at checkout.
 *
 * @param array    $data   Order data.
 * @param WP_Error $errors Form errors.
 */
function portico_passwords_on_wc_checkout( $data, $errors ) {
	if ( is_user_logged_in() || empty( $data['account_password'] ) ) {
		return;
	}

	$user = portico_passwords_person(
		0,
		array(
			'user_login' => $data['account_username'] ?? '',
			'user_email' => $data['billing_email'] ?? '',
			'first_name' => $data['billing_first_name'] ?? '',
			'last_name'  => $data['billing_last_name'] ?? '',
		)
	);
	// WooCommerce adds slashes only when "Create an account" is checked.
	$password = empty( $data['createaccount'] ) ? $data['account_password'] : wp_unslash( $data['account_password'] );
	portico_passwords_add_errors( $errors, $password, $user, 'account_password', array( 'id' => 'account_password' ) );
}

/**
 * "Create an account" form on the order received page: it has no hook of its own for the password.
 *
 * @param WP_Error $errors   Registration errors.
 * @param string   $username Username.
 * @param string   $email    Email.
 * @return WP_Error
 */
function portico_passwords_on_wc_order_account( $errors, $username, $email ) {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the wc_create_account token before the call.
	if ( isset( $_POST['create-account'] ) && ! wc_string_to_bool( get_option( 'woocommerce_registration_generate_password', 'no' ) ) ) {
		$password = wp_unslash( portico_input( $_POST, 'password' ) );
		if ( '' !== $password ) {
			portico_passwords_add_errors( $errors, $password, portico_passwords_person( 0, array( 'user_email' => $email ) ), 'password' );
		}
	}
	// phpcs:enable WordPress.Security.NonceVerification.Missing

	return $errors;
}
