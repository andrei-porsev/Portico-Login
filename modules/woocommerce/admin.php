<?php
/**
 * Warning in the Integrations section.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_action( 'portico_section_content', 'portico_wc_warning' );

/**
 * Why the module is enabled but does not work.
 *
 * @param string $section Section.
 */
function portico_wc_warning( $section ) {
	if ( 'integrations' !== $section ) {
		return;
	}

	$warning = '';
	if ( ! class_exists( 'WooCommerce' ) ) {
		$warning = __( 'WooCommerce is not active, so this module does nothing.', 'portico-login' );
	} elseif ( '' === portico_wc_account_url() ) {
		$warning = __( 'The account page is not chosen in WooCommerce → Settings → Advanced, so the forms of WooCommerce stay in place.', 'portico-login' );
	}
	if ( '' !== $warning ) {
		printf( '<p class="portico-message portico-message--warning">%s</p>', esc_html( $warning ) );
	}
}
