<?php
/**
 * Plugin screens instead of the sign-in, recovery and new password forms in the account.
 *
 * @package portico-login
 * @var array $args WooCommerce template data.
 */

defined( 'ABSPATH' ) || exit;

woocommerce_output_all_notices();
portico_wc_render_account( (array) $args );
