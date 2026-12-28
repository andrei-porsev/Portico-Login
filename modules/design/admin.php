<?php
/**
 * Design section: styles and script of the settings, preview, transfer of the look as a file.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Maximum size of a look file, bytes. */
const PORTICO_LOOK_FILE_MAX = 65536;

add_action( 'admin_enqueue_scripts', 'portico_design_admin_assets', 20 );
add_action( 'portico_section_content', 'portico_design_transfer' );
add_action( 'wp_ajax_portico_design_preview', 'portico_design_preview' );
add_action( 'admin_post_portico_design_export', 'portico_design_export' );
add_action( 'admin_post_portico_design_import', 'portico_design_import' );

/**
 * Styles and script, only in the Design section.
 *
 * @param string $hook_suffix Admin screen.
 */
function portico_design_admin_assets( $hook_suffix ) {
	if ( 'toplevel_page_portico-login' !== $hook_suffix || 'design' !== portico_current_section() ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_style( 'portico-design-form', plugins_url( 'form.css', __FILE__ ), array( 'portico-admin' ), (string) filemtime( __DIR__ . '/form.css' ) );
	wp_enqueue_script(
		'portico-design-form',
		plugins_url( 'form.js', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/form.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'portico-design-form',
		'window.porticoDesign = ' . wp_json_encode(
			array(
				'url'   => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'portico_design_preview' ),
				'title' => __( 'Choose image', 'portico-login' ),
				'fail'  => __( 'The preview did not load. Reload the page and try again.', 'portico-login' ),
			)
		) . ';',
		'before'
	);
}

/**
 * Returns a screen with settings that are not saved yet. Writes nothing.
 */
function portico_design_preview() {
	if ( ! check_ajax_referer( 'portico_design_preview', '_ajax_nonce', false ) || ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'You are not allowed to change these settings.', 'portico-login' ), 403 );
	}

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- portico_sanitize_look() takes only known fields and sanitizes them by type.
	$raw  = wp_unslash( $_POST['portico']['design']['look'] ?? array() );
	$look = portico_sanitize_look( is_array( $raw ) ? $raw : array() );
	if ( is_wp_error( $look ) ) {
		wp_send_json_error( $look->get_error_message() );
	}

	$palette = portico_look_palette( $look, $look['preset'] );
	$ratio   = portico_color_contrast( $palette['accent'], array( 'outline' === $look['button'] ? $palette['panel'] : $palette['on-accent'] ) );
	/* translators: %s: contrast ratio, for example 7.2. */
	$status = sprintf( __( 'Button contrast %s : 1, easy to read.', 'portico-login' ), number_format_i18n( floor( $ratio * 10 ) / 10, 1 ) );
	if ( '' !== $look['accent'] && strtolower( $look['accent'] ) !== $palette['accent'] ) {
		/* translators: %s: color, for example #d6007b. */
		$status .= ' ' . sprintf( __( 'The chosen color was hard to read, %s is used instead.', 'portico-login' ), $palette['accent'] );
	}

	wp_send_json_success(
		array(
			'html'   => portico_design_preview_page( sanitize_key( wp_unslash( $_POST['screen'] ?? '' ) ), $look, sanitize_key( wp_unslash( $_POST['mode'] ?? '' ) ) ),
			'status' => $status,
		)
	);
}

/**
 * Preview page: a real screen with sample data.
 *
 * @param string $name Screen from portico_preview_screens().
 * @param array  $look Look.
 * @param string $mode Mode from portico_preview_modes(); an empty string is the page.
 * @return string
 */
function portico_design_preview_page( $name, array $look, $mode = '' ) {
	require_once __DIR__ . '/form.php';
	$mode   = isset( portico_preview_modes()[ $mode ] ) ? $mode : '';
	$screen = isset( portico_preview_screens()[ $name ] ) && 'error' !== $name ? $name : 'login';
	$user   = wp_get_current_user();
	$args   = array(
		'links'   => true,
		'screens' => array( 'login' ),
		'hidden'  => array(
			'rp_login' => '',
			'rp_key'   => '',
		),
	);

	if ( 'error' === $name ) {
		$args['errors'] = new WP_Error( 'portico_preview', __( 'Wrong email or password.', 'portico-login' ) );
		$args['errors']->add( 'pwd', __( 'Enter the password again.', 'portico-login' ) );
		$args['values'] = array( 'log' => 'anna@example.com' );
	} elseif ( 'message' === $name ) {
		$args['notice'] = __( 'Check your email. If this address has an account, we have sent a link to set a new password.', 'portico-login' );
	} elseif ( 'step' === $name ) {
		// Real steps are marked as passed: showing them creates secrets and codes.
		$args['pending'] = array(
			'user' => $user,
			'done' => array_keys( portico_steps() ),
		);
		portico_register_step(
			'portico_preview',
			array(
				'required' => '__return_true',
				'verify'   => '__return_false',
				'render'   => 'portico_design_preview_step',
			)
		);
	}

	ob_start();
	if ( '' === $mode ) {
		portico_design_open(
			array(
				'page' => true,
				'look' => $look,
			)
		);
		portico_render_screen( $screen, $args );
		portico_design_close( $look );
	} else {
		portico_entry_enqueue_window( $mode, $look );
		printf( '<dialog open class="%s">', esc_attr( portico_entry_window_class( $mode ) ) );
		portico_entry_window( $screen, $args, $look );
		echo '</dialog>';
	}
	$body = ob_get_clean();

	ob_start();
	echo '<!DOCTYPE html><html ';
	language_attributes();
	echo '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width">';
	portico_design_print_fonts( $look );
	if ( '' === $mode ) {
		portico_design_enqueue( $look );
	}
	wp_styles()->do_items( array_filter( wp_styles()->queue, static fn( $handle ) => str_starts_with( $handle, 'portico' ) ) );
	printf( '<style>body{margin:0%s}</style></head><body inert>', '' === $mode ? '' : ';background:#7d8790' );

	return ob_get_clean() . $body . '</body></html>';
}

/**
 * Second step fields for the preview.
 *
 * @param WP_User $user User.
 */
function portico_design_preview_step( WP_User $user ) {
	if ( function_exists( 'portico_two_factor_render_code' ) ) {
		portico_two_factor_styles();
		portico_two_factor_render_code( $user, '', false );
		return;
	}

	portico_render_input(
		array(
			'id'     => wp_unique_id( 'portico-' ),
			'errors' => new WP_Error(),
			'values' => array(),
		),
		'portico_code',
		__( 'Code', 'portico-login' ),
		array(
			'type'         => 'text',
			'autocomplete' => 'one-time-code',
		)
	);
}

/**
 * Card for moving the look to another site.
 *
 * @param string $section Section.
 */
function portico_design_transfer( $section ) {
	if ( 'design' !== $section ) {
		return;
	}

	$key    = 'portico_design_import_' . get_current_user_id();
	$result = get_transient( $key );
	delete_transient( $key );
	?>
	<section class="portico-card" aria-labelledby="portico-transfer-title">
		<div class="portico-card__head">
			<h3 class="portico-card__title" id="portico-transfer-title"><?php esc_html_e( 'Move to another site', 'portico-login' ); ?></h3>
			<p class="portico-card__text"><?php esc_html_e( 'The file holds only the look: colors, texts, layout. It has no secrets and no sign-in address. Images stay on this site, choose them again on the new one.', 'portico-login' ); ?></p>
		</div>
		<?php if ( is_array( $result ) ) : ?>
			<p class="portico-message portico-message--<?php echo $result['ok'] ? 'success' : 'error'; ?>" role="<?php echo $result['ok'] ? 'status' : 'alert'; ?>"><?php echo esc_html( $result['text'] ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'portico_design_export', '_wpnonce', false ); ?>
			<input type="hidden" name="action" value="portico_design_export">
			<button class="portico-button portico-look__ghost" type="submit"><?php esc_html_e( 'Download the saved look', 'portico-login' ); ?></button>
		</form>
		<form class="portico-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'portico_design_import', '_wpnonce', false ); ?>
			<input type="hidden" name="action" value="portico_design_import">
			<div class="portico-field">
				<label class="portico-field__label" for="portico-look-file"><?php esc_html_e( 'File with a look', 'portico-login' ); ?></label>
				<input type="file" id="portico-look-file" name="look" accept=".json,application/json" required>
				<p class="portico-field__help"><?php esc_html_e( 'The look from the file replaces the saved one at once.', 'portico-login' ); ?></p>
			</div>
			<button class="portico-button portico-look__ghost" type="submit"><?php esc_html_e( 'Upload the look', 'portico-login' ); ?></button>
		</form>
	</section>
	<?php
}

/**
 * Keys transferred in the file: everything except media library images.
 *
 * @return array<string, array>
 */
function portico_design_portable() {
	return array_filter( portico_look_fields(), static fn( $field ) => 'image' !== $field['type'] );
}

/**
 * Downloads the saved look.
 */
function portico_design_export() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'portico-login' ), 403 );
	}
	check_admin_referer( 'portico_design_export' );

	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="portico-look.json"' );
	echo wp_json_encode(
		array(
			'type'    => 'portico-look',
			'version' => 1,
			'look'    => array_intersect_key( portico_look(), portico_design_portable() ),
		),
		JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
	);
	exit;
}

/**
 * Uploads a look from a file. One wrong value rejects the whole file.
 */
function portico_design_import() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'portico-login' ), 403 );
	}
	check_admin_referer( 'portico_design_import' );

	$look = portico_design_read_file();
	if ( ! is_wp_error( $look ) ) {
		$settings                   = portico_stored_settings();
		$settings['design']['look'] = $look;
		update_option( PORTICO_OPTION, $settings );
	}

	set_transient(
		'portico_design_import_' . get_current_user_id(),
		array(
			'ok'   => ! is_wp_error( $look ),
			'text' => is_wp_error( $look ) ? $look->get_error_message() : __( 'The look from the file is applied.', 'portico-login' ),
		),
		MINUTE_IN_SECONDS
	);
	wp_safe_redirect( portico_section_url( 'design' ) );
	exit;
}

/**
 * Reads and validates the uploaded file. Images stay from the saved look.
 *
 * @return array|WP_Error
 */
function portico_design_read_file() {
	$wrong = new WP_Error( 'portico_file', __( 'This is not a file with a look saved by this plugin.', 'portico-login' ) );
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput, WordPress.Security.NonceVerification.Missing -- PHP sets the path, is_uploaded_file() checks it; the token is verified above.
	$path = $_FILES['look']['tmp_name'] ?? '';
	if ( ! is_string( $path ) || ! is_uploaded_file( $path ) || filesize( $path ) > PORTICO_LOOK_FILE_MAX ) {
		return $wrong;
	}

	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temporary file.
	$data = json_decode( (string) file_get_contents( $path ), true, 4 );
	if ( ! is_array( $data ) || 'portico-look' !== ( $data['type'] ?? '' ) || ! is_array( $data['look'] ?? null ) ) {
		return $wrong;
	}

	$look = portico_sanitize_look( array_intersect_key( $data['look'], portico_design_portable() ) );

	return is_wp_error( $look ) ? $look : array_merge( $look, array_diff_key( portico_look(), portico_design_portable() ) );
}
