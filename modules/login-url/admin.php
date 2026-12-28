<?php
/**
 * Current login URL below the section settings.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_action( 'portico_section_content', 'portico_show_login_address' );

/**
 * Shows the URL to save before signing out.
 *
 * @param string $section Section.
 */
function portico_show_login_address( $section ) {
	$slug = portico_get( 'login-url', 'slug' );
	if ( 'login' !== $section || '' === $slug ) {
		return;
	}
	?>
	<p class="portico-message portico-message--warning">
		<?php esc_html_e( 'The sign-in page is here, save this address:', 'portico-login' ); ?>
		<a href="<?php echo esc_url( portico_login_address( $slug ) ); ?>"><?php echo esc_html( portico_login_address( $slug ) ); ?></a>
	</p>
	<?php
}
