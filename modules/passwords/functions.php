<?php
/**
 * Password rules.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/** Shorter than this, a repeated piece is not a password on its own. */
const PORTICO_PASSWORDS_UNIT = 8;

/**
 * Checks a password against all rules. The external database comes last and only if everything else is fine.
 *
 * @param WP_Error     $errors   Errors of other modules.
 * @param string       $password Unslashed password.
 * @param WP_User|null $user     User.
 * @return WP_Error
 */
function portico_passwords_rules( $errors, $password, $user ) {
	// WordPress hashes the password trimmed: spaces at the ends do not count toward the length.
	$password = trim( $password );
	if ( 1 !== preg_match( '//u', $password ) ) {
		$errors->add( 'portico_password_encoding', __( 'The password contains characters that cannot be read. Type it again.', 'portico-login' ) );
		return $errors;
	}

	$length = mb_strlen( $password, 'UTF-8' );
	$min    = portico_get( 'passwords', 'min' );
	$max    = portico_get( 'passwords', 'max' );
	if ( $length > $max ) {
		/* translators: %d: number of characters. */
		$errors->add( 'portico_password_long', sprintf( __( 'The password is too long. The maximum number of characters is %d.', 'portico-login' ), $max ) );
		return $errors;
	}
	if ( $length < $min ) {
		/* translators: %d: number of characters. */
		$errors->add( 'portico_password_short', sprintf( __( 'The password is too short. The minimum number of characters is %d. Several words in a row work well.', 'portico-login' ), $min ) );
	}

	if ( portico_get( 'passwords', 'composition' ) && ! ( preg_match( '/\p{N}/u', $password ) && preg_match( '/[^\p{L}\p{M}\p{N}\s]/u', $password ) ) ) {
		$errors->add( 'portico_password_composition', __( 'Add at least one digit and one symbol, such as ! or #.', 'portico-login' ) );
	}

	$part = portico_passwords_personal_part( $password, $user );
	if ( '' !== $part ) {
		/* translators: %s: part of the password, letters and digits only. */
		$errors->add( 'portico_password_personal', sprintf( __( 'The password contains your email, your name or the site name: %s. Choose something unrelated.', 'portico-login' ), $part ) );
	}

	if ( portico_passwords_is_common( $password ) ) {
		$errors->add( 'portico_password_common', __( 'This password is too common and easy to guess. Choose another one.', 'portico-login' ) );
	}

	if ( ! $errors->has_errors() && portico_get( 'passwords', 'breached' ) && portico_passwords_is_breached( $password ) ) {
		$errors->add( 'portico_password_breached', __( 'This password has appeared in a data breach, so attackers already know it. Choose another one.', 'portico-login' ) );
	}

	return $errors;
}

/**
 * String in lower case.
 *
 * @param string $text Text.
 * @return string
 */
function portico_passwords_lower( $text ) {
	return function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
}

/**
 * Only letters and digits in lower case: "Anna-Maria 90" and "annamaria90" match.
 *
 * @param string $text Text.
 * @return string
 */
function portico_passwords_plain( $text ) {
	return portico_passwords_lower( (string) preg_replace( '/[^\p{L}\p{M}\p{N}]+/u', '', $text ) );
}

/**
 * Part of the email, name or site title found in the password.
 *
 * @param string       $password Password.
 * @param WP_User|null $user     User.
 * @return string An empty string when there are no such parts.
 */
function portico_passwords_personal_part( $password, $user ) {
	$name  = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$whole = array( $name );
	$words = array();
	$hosts = array( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );

	if ( $user instanceof WP_User ) {
		$email   = explode( '@', (string) $user->user_email, 2 );
		$whole[] = (string) $user->user_login;
		$whole[] = $email[0];
		$words[] = $email[0];
		$hosts[] = $email[1] ?? '';
		foreach ( array( 'first_name', 'last_name', 'display_name', 'nickname' ) as $field ) {
			$words[] = (string) $user->$field;
		}
	}

	$parts = $whole;
	foreach ( $words as $text ) {
		array_push( $parts, ...(array) preg_split( '/[^\p{L}\p{M}\p{N}]+/u', $text ) );
	}
	foreach ( $hosts as $host ) {
		// Without the top-level domain; short names like "shop" and "mail" are common words.
		$labels = array_slice( explode( '.', $host ), 0, -1 );
		array_push( $parts, ...array_filter( $labels, static fn( $label ) => strlen( $label ) > 4 ) );
	}

	$plain = portico_passwords_plain( $password );
	$parts = array_unique( array_map( 'portico_passwords_plain', $parts ) );
	// The longest match is clearer to the visitor.
	usort( $parts, static fn( $a, $b ) => strlen( $b ) <=> strlen( $a ) );
	foreach ( $parts as $part ) {
		if ( mb_strlen( $part, 'UTF-8' ) > 3 && str_contains( $plain, $part ) ) {
			return $part;
		}
	}

	return '';
}

/**
 * Common password, or a repeated short or common piece.
 *
 * @param string $password Password.
 * @return bool
 * @throws RuntimeException The list file is missing: the password is not accepted.
 */
function portico_passwords_is_common( $password ) {
	$file = __DIR__ . '/common-passwords.txt';
	$list = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local module file.
	if ( '' === $list ) {
		throw new RuntimeException( 'common-passwords.txt is missing' );
	}

	$password = portico_passwords_lower( $password );
	$found    = static fn( $text ) => str_contains( "\n" . $list, "\n" . $text . "\n" );
	if ( $found( $password ) ) {
		return true;
	}

	return preg_match( '/^(.+?)\1+$/us', $password, $match )
		&& ( mb_strlen( $match[1], 'UTF-8' ) < PORTICO_PASSWORDS_UNIT || $found( $match[1] ) );
}

/**
 * The password is in the Have I Been Pwned database. Only 5 characters of SHA-1 leave the site.
 *
 * @param string $password Password.
 * @return bool false when it is not in the database or the service is unavailable.
 */
function portico_passwords_is_breached( $password ) {
	$hash     = strtoupper( sha1( $password ) );
	$response = wp_remote_get(
		'https://api.pwnedpasswords.com/range/' . substr( $hash, 0, 5 ),
		array(
			'timeout'     => 2,
			'redirection' => 0,
			// The standard WordPress User-Agent contains the site URL.
			'user-agent'  => 'portico-login',
			// The response size does not reveal which range was requested.
			'headers'     => array( 'Add-Padding' => 'true' ),
		)
	);
	if ( 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return false;
	}

	// Padding lines come with a count of 0.
	return 1 === preg_match( '/^' . substr( $hash, 5 ) . ':0*[1-9]/mi', wp_remote_retrieve_body( $response ) );
}
