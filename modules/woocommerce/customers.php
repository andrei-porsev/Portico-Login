<?php
/**
 * New customer and store emails instead of WordPress emails.
 *
 * @package portico-login
 */

defined( 'ABSPATH' ) || exit;

/**
 * The WooCommerce email is enabled.
 *
 * @param string $name Email class.
 * @return bool
 */
function portico_wc_mail_enabled( $name ) {
	$mail = WC()->mailer()->get_emails()[ $name ] ?? null;

	return $mail instanceof WC_Email && $mail->is_enabled();
}

/**
 * Makes the registered user a store customer. WooCommerce sends the email with the password link,
 * or WordPress if that email is disabled.
 *
 * @param string $event Event code.
 * @param array  $data  user_id.
 */
function portico_wc_new_customer( $event, $data ) {
	$user = 'registered' === $event && portico_wc_can_register( false ) ? get_userdata( $data['user_id'] ) : false;
	if ( ! $user ) {
		return;
	}

	// The username is random; in the account the customer sees the start of their email, as after registration in WooCommerce.
	wp_update_user(
		array(
			'ID'           => $user->ID,
			'role'         => 'customer',
			'display_name' => strstr( $user->user_email, '@', true ),
		)
	);
	if ( portico_wc_mail_enabled( 'WC_Email_Customer_New_Account' ) ) {
		remove_action( 'register_new_user', 'wp_send_new_user_notifications' );
	}

	/** This action is documented in wc_create_new_customer() */
	do_action( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce event, the plugin replaces its form.
		'woocommerce_created_customer',
		$user->ID,
		array(
			'user_login' => $user->user_login,
			'user_pass'  => '',
			'user_email' => $user->user_email,
			'role'       => 'customer',
			'first_name' => '',
			'last_name'  => '',
			'source'     => 'portico',
		),
		true
	);
}

/**
 * WooCommerce emails a customer about a new password. WordPress emails staff: they need the service page.
 *
 * @param bool    $send    Send the WordPress email.
 * @param string  $account What the visitor entered: username or email.
 * @param WP_User $user    User.
 * @return bool
 */
function portico_wc_reset_mail( $send, $account, $user ) {
	if ( ! $send
		|| ! portico_state()['handler']
		|| $user->has_cap( 'edit_posts' )
		|| '' === portico_wc_account_url()
		|| ! portico_wc_mail_enabled( 'WC_Email_Customer_Reset_Password' )
	) {
		return $send;
	}

	$key = get_password_reset_key( $user );
	if ( is_wp_error( $key ) ) {
		return $send;
	}
	/** This action is documented in WC_Shortcode_My_Account::retrieve_password() */
	do_action( 'woocommerce_reset_password_notification', $user->user_login, $key ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce email.

	return false;
}
