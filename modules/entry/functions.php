<?php
/**
 * Sign-in button: modes, URLs, markup, block and shortcode.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * Modes that open over the page. Each one is added by its own module.
 *
 * @return array<string, array{class: string, style: string}> Mode => window classes and style URL.
 */
function portico_entry_modes() {
	/**
	 * Window modes.
	 *
	 * @param array $modes Mode => class, style.
	 */
	return (array) apply_filters( 'portico_entry_modes', array() );
}

/**
 * Mode that will actually be used.
 *
 * @param string $mode Requested mode; an empty string takes it from the settings.
 * @return string page or a key from portico_entry_modes().
 */
function portico_entry_mode( $mode = '' ) {
	$mode = '' === $mode ? portico_get( 'entry', 'mode' ) : $mode;

	return isset( portico_entry_modes()[ $mode ] ) ? $mode : 'page';
}

/**
 * Public login page.
 *
 * @return string An empty string when there is no such page.
 */
function portico_entry_page() {
	/** This filter is documented in modules/login-url/load.php */
	return (string) apply_filters( 'portico_public_login_url', '' );
}

/**
 * Sign-in button for a guest, account and sign-out for a signed-in user.
 *
 * @param array $args {
 *     Optional.
 *
 *     @type string $text      Label; empty for the default "Sign in".
 *     @type string $mode      page, modal, sidebar; empty takes it from the settings.
 *     @type string $look      button or link.
 *     @type string $signed_in What a signed-in user sees: both, account, logout, none.
 *     @type string $redirect  Where to return after sign-in; empty for the same page.
 * }
 * @return string
 */
function portico_entry_html( array $args = array() ) {
	$args  = array_merge(
		array(
			'text'      => '',
			'mode'      => '',
			'look'      => 'button',
			'signed_in' => 'both',
			'redirect'  => '',
		),
		$args
	);
	$class = 'link' === $args['look'] ? '' : ' wp-element-button';

	if ( is_user_logged_in() ) {
		$links = array(
			'account' => array( portico_entry_account_url(), __( 'My account', 'portico-login' ) ),
			'logout'  => array( wp_logout_url(), __( 'Sign out', 'portico-login' ) ),
		);
		$links = 'both' === $args['signed_in'] ? $links : array_intersect_key( $links, array( $args['signed_in'] => 1 ) );
		$html  = array();
		foreach ( $links as $name => $link ) {
			$html[] = sprintf( '<a class="portico-entry portico-entry--%s%s" href="%s">%s</a>', esc_attr( $name ), $class, esc_url( $link[0] ), esc_html( $link[1] ) );
		}
		return implode( ' ', $html );
	}

	$mode = portico_entry_mode( $args['mode'] );
	if ( 'page' !== $mode ) {
		portico_entry_enqueue();
	}
	$url = portico_entry_page();
	$url = '' === $url ? wp_login_url() : $url;
	if ( '' !== $args['redirect'] ) {
		$url = add_query_arg( 'redirect_to', rawurlencode( $args['redirect'] ), $url );
	}

	return sprintf(
		'<a class="portico-entry portico-open portico-open--%s%s" href="%s" rel="nofollow">%s</a>',
		esc_attr( $mode ),
		$class,
		esc_url( $url ),
		esc_html( '' === $args['text'] ? __( 'Sign in', 'portico-login' ) : $args['text'] )
	);
}

/**
 * Account of the signed-in user.
 *
 * @return string
 */
function portico_entry_account_url() {
	$user = wp_get_current_user();

	/**
	 * Account URL in the block and shortcode.
	 *
	 * @param string  $url  Dashboard for staff, profile for everyone else.
	 * @param WP_User $user User.
	 */
	return (string) apply_filters( 'portico_account_url', $user->has_cap( 'edit_posts' ) ? admin_url() : admin_url( 'profile.php' ), $user );
}

/**
 * Enqueues the window script. Call where the theme outputs a sign-in link itself.
 */
function portico_entry_enqueue() {
	if ( is_user_logged_in() || wp_script_is( 'portico-entry' ) || ! portico_entry_modes() ) {
		return;
	}

	wp_enqueue_script(
		'portico-entry',
		plugins_url( 'entry.js', __FILE__ ),
		array(),
		(string) filemtime( __DIR__ . '/entry.js' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
	wp_add_inline_script(
		'portico-entry',
		'window.porticoEntry = ' . wp_json_encode(
			array(
				'url'  => admin_url( 'admin-ajax.php' ),
				'mode' => portico_entry_mode(),
				'page' => portico_get( 'entry', 'links' ) ? portico_entry_page() : '',
			)
		) . ';',
		'before'
	);
}

/**
 * Looks for the CSS class and login page links in the ready markup, so that the script loads only where there is a sign-in.
 *
 * @param string $html Markup of a block, post, menu or widget.
 * @return string Unchanged.
 */
function portico_entry_detect( $html ) {
	static $path = null;

	if ( is_admin() || ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	if ( null === $path ) {
		// A page at the site root looks like any other link: its path is empty.
		$path = 'page' !== portico_entry_mode() && portico_get( 'entry', 'links' ) ? untrailingslashit( (string) wp_parse_url( portico_entry_page(), PHP_URL_PATH ) ) : '';
	}
	if ( str_contains( $html, 'portico-open' ) || ( '' !== $path && str_contains( $html, $path ) ) ) {
		portico_entry_enqueue();
	}

	return $html;
}

/**
 * Registers the block and shortcode.
 */
function portico_entry_register() {
	wp_register_script(
		'portico-entry-editor',
		plugins_url( 'editor.js', __FILE__ ),
		array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element' ),
		(string) filemtime( __DIR__ . '/editor.js' ),
		true
	);
	register_block_type(
		__DIR__ . '/block.json',
		array(
			'title'           => __( 'Sign-in', 'portico-login' ),
			'description'     => __( 'A button that opens sign-in. Signed-in visitors see their account and sign-out.', 'portico-login' ),
			'render_callback' => 'portico_entry_block',
		)
	);
	add_shortcode( 'portico', 'portico_entry_shortcode' );
}

/**
 * Block output.
 *
 * @param array $attributes Attributes from block.json.
 * @return string
 */
function portico_entry_block( array $attributes ) {
	$html = portico_entry_html(
		array(
			'text'      => wp_strip_all_tags( $attributes['text'] ),
			'mode'      => $attributes['mode'],
			'look'      => $attributes['look'],
			'signed_in' => $attributes['signedIn'],
		)
	);

	return '' === $html ? '' : sprintf( '<div %s>%s</div>', get_block_wrapper_attributes(), $html );
}

/**
 * Shortcode [portico text="" mode="" look="" signed_in="" redirect=""].
 *
 * @param array|string $atts Attributes.
 * @return string
 */
function portico_entry_shortcode( $atts ) {
	return portico_entry_html(
		shortcode_atts(
			array(
				'text'      => '',
				'mode'      => '',
				'look'      => 'button',
				'signed_in' => 'both',
				'redirect'  => '',
			),
			$atts,
			'portico'
		)
	);
}

/**
 * Texts and available modes for the block in the editor.
 */
function portico_entry_editor_data() {
	$titles = array(
		'page'    => __( 'Page', 'portico-login' ),
		'modal'   => __( 'Modal window', 'portico-login' ),
		'sidebar' => __( 'Sidebar', 'portico-login' ),
	);
	$modes  = array(
		array(
			'value' => '',
			'label' => __( 'As in the plugin settings', 'portico-login' ),
		),
	);
	foreach ( array_merge( array( 'page' ), array_keys( portico_entry_modes() ) ) as $mode ) {
		$modes[] = array(
			'value' => $mode,
			'label' => $titles[ $mode ] ?? $mode,
		);
	}

	wp_add_inline_script(
		'portico-entry-editor',
		'window.porticoEntryEditor = ' . wp_json_encode(
			array(
				'modes'    => $modes,
				'panel'    => __( 'Sign-in', 'portico-login' ),
				'text'     => __( 'Sign in', 'portico-login' ),
				'mode'     => __( 'Open sign-in as', 'portico-login' ),
				'look'     => __( 'Look', 'portico-login' ),
				'looks'    => array(
					array(
						'value' => 'button',
						'label' => __( 'Button', 'portico-login' ),
					),
					array(
						'value' => 'link',
						'label' => __( 'Link', 'portico-login' ),
					),
				),
				'signedIn' => __( 'Signed-in visitors see', 'portico-login' ),
				'states'   => array(
					array(
						'value' => 'both',
						'label' => __( 'Account and sign-out', 'portico-login' ),
					),
					array(
						'value' => 'account',
						'label' => __( 'My account', 'portico-login' ),
					),
					array(
						'value' => 'logout',
						'label' => __( 'Sign-out', 'portico-login' ),
					),
					array(
						'value' => 'none',
						'label' => __( 'Nothing', 'portico-login' ),
					),
				),
			)
		) . ';',
		'before'
	);
}
