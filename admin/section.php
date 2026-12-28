<?php
/**
 * Section with module settings. Included from page.php.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

$portico_modules = portico_section_modules( $portico_current );
$portico_errors  = $portico_result['errors'] ?? array();

if ( ! $portico_modules ) {
	printf( '<p class="portico-message">%s</p>', esc_html__( 'This version of the plugin has nothing to set up here yet.', 'portico-login' ) );
	return;
}

if ( $portico_errors ) :
	?>
	<div class="portico-message portico-message--error" role="alert">
		<p><?php esc_html_e( 'These modules were not saved and keep their previous settings:', 'portico-login' ); ?></p>
		<ul>
			<?php
			foreach ( $portico_errors as $portico_slug => $portico_fields ) {
				$portico_labels = portico_module_labels( $portico_slug );
				foreach ( $portico_fields as $portico_key => $portico_error ) {
					printf(
						'<li><a href="#%s">%s: %s</a> — %s</li>',
						esc_attr( "portico-$portico_slug-$portico_key" ),
						esc_html( $portico_labels['title'] ),
						esc_html( $portico_labels['fields'][ $portico_key ]['label'] ?? $portico_key ),
						esc_html( $portico_error )
					);
				}
			}
			?>
		</ul>
	</div>
<?php elseif ( $portico_result ) : ?>
	<p class="portico-message portico-message--success" role="status"><?php esc_html_e( 'Settings saved.', 'portico-login' ); ?></p>
<?php endif; ?>

<form class="portico-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="portico_save">
	<input type="hidden" name="section" value="<?php echo esc_attr( $portico_current ); ?>">
	<?php
	wp_nonce_field( 'portico_save' );
	foreach ( $portico_modules as $portico_slug => $portico_module ) {
		// Hidden field: a disabled module without fields is submitted too.
		printf( '<input type="hidden" name="portico[%s][enabled]" value="">', esc_attr( $portico_slug ) );
		portico_render_module( $portico_slug, $portico_module, $portico_errors[ $portico_slug ] ?? array() );
	}
	?>
	<button class="portico-button" type="submit"><?php esc_html_e( 'Save settings', 'portico-login' ); ?></button>
</form>
