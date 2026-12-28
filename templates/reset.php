<?php
/**
 * New password screen. The username and link key are in hidden fields.
 *
 * @package portico-login
 * @var array $args Screen data from portico_render_screen().
 */

defined( 'ABSPATH' ) || exit;

$portico_attrs = array(
	'type'         => 'password',
	'autocomplete' => 'new-password',
);

portico_form_open( 'reset', $args );
portico_render_input( $args, 'pass1', __( 'New password', 'portico-login' ), $portico_attrs );
portico_render_input( $args, 'pass2', __( 'Repeat the new password', 'portico-login' ), $portico_attrs );
/** This action is documented in wp-login.php */
do_action( 'resetpass_form', portico_reset_user( $args['hidden']['rp_login'], $args['hidden']['rp_key'] ) );
?>
	<button class="portico__button" type="submit"><?php esc_html_e( 'Save the password', 'portico-login' ); ?></button>
</form>
