<?php
/**
 * Overview section: module status and emergency switch-off. Included from page.php.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

$portico_modules = portico_modules();
$portico_running = array_filter( array_keys( $portico_modules ), 'portico_is_active' );
?>
<section class="portico-card" aria-labelledby="portico-modules-title">
	<div class="portico-card__head">
		<h3 class="portico-card__title" id="portico-modules-title"><?php esc_html_e( 'Modules', 'portico-login' ); ?></h3>
		<p class="portico-card__count">
			<?php
			/* translators: 1: number of running modules, 2: number of installed modules. */
			echo esc_html( sprintf( __( 'Running: %1$d of %2$d', 'portico-login' ), count( $portico_running ), count( $portico_modules ) ) );
			?>
		</p>
	</div>

	<?php if ( ! $portico_modules ) : ?>
		<p class="portico-card__text"><?php esc_html_e( 'No modules are installed. The plugin does not change sign-in or protect the site yet.', 'portico-login' ); ?></p>
	<?php else : ?>
		<ul class="portico-list">
			<?php
			foreach ( $portico_sections as $portico_section => $portico_title ) :
				foreach ( portico_section_modules( $portico_section ) as $portico_slug => $portico_module ) :
					$portico_active = portico_is_active( $portico_slug );
					?>
					<li class="portico-list__item">
						<a class="portico-list__link" href="<?php echo esc_url( portico_section_url( $portico_section ) ); ?>"><?php echo esc_html( portico_module_labels( $portico_slug )['title'] ); ?></a>
						<span class="portico-list__section"><?php echo esc_html( $portico_title ); ?></span>
						<span class="portico-state portico-state--<?php echo $portico_active ? 'on' : 'off'; ?>">
							<?php $portico_active ? esc_html_e( 'Running', 'portico-login' ) : esc_html_e( 'Not running', 'portico-login' ); ?>
						</span>
					</li>
					<?php
				endforeach;
			endforeach;
			?>
		</ul>
	<?php endif; ?>
</section>

<section class="portico-card" aria-labelledby="portico-emergency-title">
	<h3 class="portico-card__title" id="portico-emergency-title"><?php esc_html_e( 'If you cannot sign in', 'portico-login' ); ?></h3>
	<dl class="portico-commands">
		<div class="portico-commands__item">
			<dt><?php esc_html_e( 'Stop the plugin: add this line to wp-config.php', 'portico-login' ); ?></dt>
			<dd><code>define( 'PORTICO_DISABLE', true );</code></dd>
		</div>
		<div class="portico-commands__item">
			<dt><?php esc_html_e( 'See the state of modules in WP-CLI', 'portico-login' ); ?></dt>
			<dd><code>wp portico status</code></dd>
		</div>
		<div class="portico-commands__item">
			<dt><?php esc_html_e( 'Turn off one module in WP-CLI', 'portico-login' ); ?></dt>
			<dd><code>wp portico disable &lt;module&gt;</code></dd>
		</div>
		<div class="portico-commands__item">
			<dt><?php esc_html_e( 'Show the sign-in address or return the standard one in WP-CLI', 'portico-login' ); ?></dt>
			<dd><code>wp portico login-url show</code> <code>wp portico login-url reset</code></dd>
		</div>
		<div class="portico-commands__item">
			<dt><?php esc_html_e( 'Remove locks after wrong attempts in WP-CLI', 'portico-login' ); ?></dt>
			<dd><code>wp portico unlock --all</code></dd>
		</div>
		<div class="portico-commands__item">
			<dt><?php esc_html_e( 'Reset all settings to defaults in WP-CLI', 'portico-login' ); ?></dt>
			<dd><code>wp portico reset</code></dd>
		</div>
	</dl>
</section>
