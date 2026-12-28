<?php
/**
 * Plugin page: header, sections, Overview or the section form.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

$portico_sections = portico_sections();
$portico_current  = portico_current_section();
$portico_stopped  = portico_is_stopped();
$portico_result   = get_transient( 'portico_result_' . get_current_user_id() );
delete_transient( 'portico_result_' . get_current_user_id() );
?>
<div class="wrap portico-wrap">
	<hr class="wp-header-end">
	<div class="portico">
		<header class="portico__header">
			<h1 class="portico__title"><?php esc_html_e( 'Sign-in and protection', 'portico-login' ); ?></h1>
			<p class="portico-state portico-state--<?php echo $portico_stopped ? 'warning' : 'on'; ?>">
				<?php $portico_stopped ? esc_html_e( 'Plugin stopped', 'portico-login' ) : esc_html_e( 'Plugin running', 'portico-login' ); ?>
			</p>
		</header>

		<nav class="portico__nav" aria-label="<?php esc_attr_e( 'Plugin sections', 'portico-login' ); ?>">
			<?php foreach ( $portico_sections as $portico_slug => $portico_title ) : ?>
				<a class="portico__link" href="<?php echo esc_url( portico_section_url( $portico_slug ) ); ?>"<?php echo $portico_slug === $portico_current ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $portico_title ); ?></a>
			<?php endforeach; ?>
		</nav>

		<div class="portico__main">
			<h2 class="portico__heading"><?php echo esc_html( $portico_sections[ $portico_current ] ); ?></h2>

			<?php if ( $portico_stopped ) : ?>
				<p class="portico-message portico-message--warning">
					<?php
					/* translators: %s: name of the constant in wp-config.php. */
					echo esc_html( sprintf( __( 'The plugin is stopped by the %s constant in wp-config.php. No module is running; settings can still be changed.', 'portico-login' ), 'PORTICO_DISABLE' ) );
					?>
				</p>
			<?php endif; ?>

			<?php
			$portico_broken = $portico_stopped ? array() : portico_broken_guards();
			if ( $portico_broken ) {
				/* translators: %s: names of modules. */
				printf( '<p class="portico-message portico-message--error" role="alert">%s</p>', esc_html( sprintf( __( 'New sign-ins are closed: these modules are on but do not work: %s. Restore their files or turn them off.', 'portico-login' ), implode( ', ', $portico_broken ) ) ) );
			}

			if ( 'overview' === $portico_current ) {
				require __DIR__ . '/overview.php';
			} else {
				require __DIR__ . '/section.php';
			}

			/**
			 * Section content below the form: tables, lists, forms of the modules.
			 *
			 * @param string $section Section slug.
			 */
			do_action( 'portico_section_content', $portico_current );
			?>
		</div>
	</div>
</div>
