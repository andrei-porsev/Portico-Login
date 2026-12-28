<?php
/**
 * Warnings below the settings of the Display section.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

add_action( 'portico_section_content', 'portico_entry_warnings' );

/**
 * What is missing for the buttons to work as chosen.
 *
 * @param string $section Section.
 */
function portico_entry_warnings( $section ) {
	if ( 'display' !== $section ) {
		return;
	}

	$warnings = array();
	if ( '' === portico_entry_page() ) {
		$warnings[] = __( 'There is no public sign-in page. Switch on "Own sign-in page": without it the buttons do not work for visitors without JavaScript.', 'portico-login' );
	}
	if ( portico_entry_mode() !== portico_get( 'entry', 'mode' ) ) {
		$warnings[] = __( 'The chosen way to open sign-in is switched off, so the buttons lead to the page.', 'portico-login' );
	}
	foreach ( $warnings as $warning ) {
		printf( '<p class="portico-message portico-message--warning">%s</p>', esc_html( $warning ) );
	}
}
