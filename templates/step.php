<?php
/**
 * Additional step screen. The step module outputs the fields.
 *
 * @package portico-login
 * @var array $args Screen data from portico_render_screen().
 */

defined( 'ABSPATH' ) || exit;

$portico_step = portico_steps()[ portico_current_step( $args['pending'] ) ] ?? null;

portico_form_open( 'step', $args );
if ( $portico_step ) {
	$portico_step['render']( $args['pending']['user'], $args['errors'], $args['pending'] );
}
?>
	<button class="portico__button" type="submit"><?php esc_html_e( 'Continue', 'portico-login' ); ?></button>
</form>
<?php
portico_render_links( $args, array( 'login' ) );
