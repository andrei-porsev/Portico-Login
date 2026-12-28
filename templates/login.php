<?php
/**
 * Sign-in screen. Field names match the WordPress form: password managers and other plugins know them.
 *
 * @package portico-login
 * @var array $args Screen data from portico_render_screen().
 */

defined( 'ABSPATH' ) || exit;

portico_form_open( 'login', $args );
portico_render_input(
	$args,
	'log',
	__( 'Email', 'portico-login' ),
	array(
		'type'           => 'email',
		'autocomplete'   => 'username',
		'autocapitalize' => 'none',
		'spellcheck'     => 'false',
	)
);
portico_render_input(
	$args,
	'pwd',
	__( 'Password', 'portico-login' ),
	array(
		'type'         => 'password',
		'autocomplete' => 'current-password',
	)
);
?>
	<label class="portico__check">
		<input type="checkbox" name="rememberme" value="forever"<?php checked( ! empty( $args['values']['rememberme'] ) ); ?>>
		<span><?php esc_html_e( 'Remember me', 'portico-login' ); ?></span>
	</label>
	<?php
	/** This action is documented in wp-login.php */
	do_action( 'login_form' );
	?>
	<button class="portico__button" type="submit"><?php esc_html_e( 'Sign in', 'portico-login' ); ?></button>
</form>
<?php
portico_render_links( $args, array( 'recover', 'register' ) );
