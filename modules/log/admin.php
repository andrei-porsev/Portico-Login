<?php
/**
 * Log table in the admin section.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

const PORTICO_LOG_PAGE = 50;

add_action( 'portico_section_content', 'portico_log_table' );
add_action( 'admin_enqueue_scripts', 'portico_log_assets' );

/**
 * Table styles, only in the log section.
 *
 * @param string $hook_suffix Admin screen.
 */
function portico_log_assets( $hook_suffix ) {
	if ( 'toplevel_page_portico-login' === $hook_suffix && 'log' === portico_current_section() ) {
		wp_enqueue_style( 'portico-log', plugins_url( 'log.css', __FILE__ ), array( 'portico-admin' ), (string) filemtime( __DIR__ . '/log.css' ) );
	}
}

/**
 * Event table, newest first.
 *
 * @param string $section Section.
 */
function portico_log_table( $section ) {
	global $wpdb;

	if ( 'log' !== $section ) {
		return;
	}

	$page = max( 1, absint( $_GET['log_page'] ?? 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page number to show.
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- custom table, the data is needed uncached.
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', portico_table( 'log' ), PORTICO_LOG_PAGE + 1, ( $page - 1 ) * PORTICO_LOG_PAGE ) );
	$more = count( $rows ) > PORTICO_LOG_PAGE;
	$url  = portico_section_url( 'log' );
	?>
	<section class="portico-card" aria-labelledby="portico-log-title">
		<h3 class="portico-card__title" id="portico-log-title"><?php esc_html_e( 'Events', 'portico-login' ); ?></h3>
		<?php if ( ! $rows ) : ?>
			<p class="portico-card__text"><?php esc_html_e( 'Nothing has been recorded yet.', 'portico-login' ); ?></p>
		<?php else : ?>
			<div class="portico-log" role="region" aria-labelledby="portico-log-title" tabindex="0">
				<table class="portico-log__table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Time', 'portico-login' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Event', 'portico-login' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Account', 'portico-login' ); ?></th>
							<th scope="col"><?php esc_html_e( 'IP address', 'portico-login' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Details', 'portico-login' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( array_slice( $rows, 0, PORTICO_LOG_PAGE ) as $row ) : ?>
							<tr>
								<td><?php echo esc_html( wp_date( 'Y-m-d H:i:s', (int) $row->time ) ); ?></td>
								<td><?php echo esc_html( portico_log_title( $row->event ) ); ?></td>
								<td><?php echo esc_html( $row->account ); ?></td>
								<td><?php echo esc_html( $row->ip ); ?></td>
								<td><?php echo esc_html( portico_log_reason( $row->reason ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
		<?php if ( $page > 1 || $more ) : ?>
			<p class="portico-log__pages">
				<?php if ( $page > 1 ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'log_page', $page - 1, $url ) ); ?>"><?php esc_html_e( 'Newer', 'portico-login' ); ?></a>
				<?php endif; ?>
				<?php if ( $more ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'log_page', $page + 1, $url ) ); ?>"><?php esc_html_e( 'Older', 'portico-login' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</section>
	<?php
}
