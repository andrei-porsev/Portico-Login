<?php
/**
 * Module: second sign-in factor.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

return array(
	'section' => 'two-factor',
	'enabled' => true,
	'order'   => 20,
	'guard'   => true,
	'step'    => true,
	'fields'  => array(
		'roles' => array(
			'type'     => 'multiselect',
			// Null means everyone who can edit posts; each site has its own list of roles.
			'default'  => null,
			'sanitize' => static fn( $raw ) => array_values( array_intersect( array_keys( wp_roles()->roles ), is_array( $raw ) ? array_filter( $raw, 'is_string' ) : array() ) ),
			'render'   => static function ( $id, $name, $value ) {
				foreach ( wp_roles()->roles as $role => $data ) {
					printf(
						'<label class="portico-field__option"><input type="checkbox" name="%s[]" value="%s"%s> %s</label>',
						esc_attr( $name ),
						esc_attr( $role ),
						checked( is_array( $value ) ? in_array( $role, $value, true ) : ! empty( $data['capabilities']['edit_posts'] ), true, false ),
						esc_html( translate_user_role( $data['name'] ) )
					);
				}
			},
		),
		'email' => array(
			'type'    => 'bool',
			'default' => false,
		),
	),
	'labels'  => static fn() => array(
		'title'       => __( 'Second step at sign-in', 'portico-login' ),
		'description' => __( 'After the password, sign-in asks for a code from Google Authenticator or another app. If the phone is lost, a backup code helps. Users who are not required to use it can turn it on in their profile.', 'portico-login' ),
		'fields'      => array(
			'roles' => array(
				'label' => __( 'Required for roles', 'portico-login' ),
				'help'  => __( 'A user with one of these roles sets up the app at the next sign-in and cannot turn it off. Until then, anyone who knows the password can connect their own app, so ask these users to sign in soon.', 'portico-login' ),
			),
			'email' => array(
				'label' => __( 'Allow a code by email instead of the app', 'portico-login' ),
				'help'  => __( 'Weaker than the app. Whoever gets into the mailbox can reset the password and receive the code too, so both steps depend on one mailbox. Only for users who have already set up the app.', 'portico-login' ),
			),
		),
	),
);
