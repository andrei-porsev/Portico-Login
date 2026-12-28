# Portico Login

One secure sign-in for the whole WordPress site. The login page, a separate page for visitors, a modal window, a sidebar and the WooCommerce account all go through one handler and follow the same security rules. Every feature is a module you can switch off.

> [!WARNING]
> Early development version. Features and settings may change, and not every supported WordPress and PHP version has been tested yet. Try it on a test site first.

- **Version:** 0.2.0
- **Requires:** WordPress 6.8, PHP 8.1
- **WooCommerce:** supported, not required
- **Languages:** English, Russian, Ukrainian
- **License:** GPL-2.0-or-later

## Features

**Protection**

- Two-factor sign-in with an authenticator app and one-time backup codes. It can be required for chosen roles; codes by email can be allowed.
- Attempt limits by IP address and by account, with growing delays.
- Password check: length, a built-in list of common passwords and, if you turn it on, a check against known data breaches.
- Sign-in by email only.
- Own sign-in address instead of `wp-login.php`.
- XML-RPC and application passwords closed.
- Event log that never stores passwords or codes.

**Forms and look**

- Own page for visitors: sign-in, registration and password reset.
- Modal window and sidebar.
- "Sign-in" block, `[portico]` shortcode and `portico-open` CSS class.
- One look for all screens: presets, colors, fonts, logo and a live preview.
- WooCommerce account and checkout forms.

## Installation

1. Download the plugin zip and upload it in **Plugins → Add New → Upload Plugin**.
2. Activate the plugin.
3. Open **Secure sign-in** in the admin menu and choose the modules you need.

> [!IMPORTANT]
> The protection modules are on right after activation:
>
> - users who can edit posts, administrators included, set up an authenticator app at their next sign-in;
> - XML-RPC and application passwords are closed, so check first whether any external service uses them.

The own page for visitors, the buttons, the modal window and the sidebar are off until you enable them.

## Sign-in buttons

Shortcode, all attributes are optional:

```text
[portico text="Sign in" mode="modal" look="button" signed_in="account" redirect="/shop/"]
```

| Attribute | Values | If omitted |
|-----------|--------|-------|
| `text` | any text | "Sign in" |
| `mode` | `page`, `modal`, `sidebar` | from the settings |
| `look` | `button`, `link` | `button` |
| `signed_in` | what a signed-in user sees: `both`, `account`, `logout`, `none` | `both` |
| `redirect` | address to open after sign-in | the same page |

To open the form from your own link, add the `portico-open` class to it. `portico-open--modal`, `portico-open--sidebar` and `portico-open--page` set the mode for one link. Without JavaScript the link leads to the sign-in page.

## If you cannot sign in

Add this line to `wp-config.php`. The plugin stops, the standard WordPress login returns and the settings are kept:

```php
define( 'PORTICO_DISABLE', true );
```

With WP-CLI you can fix one thing at a time:

| Command | What it does |
|---------|--------------|
| `wp portico status` | shows the modules and whether they work |
| `wp portico enable <module>`, `wp portico disable <module>` | switches a module |
| `wp portico locks`, `wp portico unlock` | shows and removes locks after failed attempts |
| `wp portico login-url show`, `set <slug>`, `reset` | manages the sign-in address |
| `wp portico two-factor status`, `reset <user>`, `exempt add <user>`, `exempt remove <user>` | manages the second step |

`wp help portico <command>` lists the options.

## For developers

| Hook | Type | Purpose |
|------|------|---------|
| `portico_user` | filter | deny sign-in to a user with the correct password: return a `WP_Error` |
| `portico_password_errors` | filter | add your own password rules |
| `portico_can_register` | filter | open or close registration |
| `portico_account_url` | filter | account address in the block and shortcode |
| `portico_event` | action | sign-in events, for logs and notifications |

```php
add_filter(
	'portico_password_errors',
	function ( $errors, $password, $user ) {
		if ( str_contains( strtolower( $password ), 'acme' ) ) {
			$errors->add( 'acme_password', 'Do not use the company name in the password.' );
		}
		return $errors;
	},
	10,
	3
);
```

Each module is a folder in `modules/` with a `module.php` that describes its settings and a `load.php` that runs only when the module is on.

## Privacy

The plugin sends no statistics. The breach check is off by default. When it is on, only the first 5 characters of the SHA-1 hash of a new password go to [Have I Been Pwned](https://haveibeenpwned.com/Passwords). Details are in [readme.txt](readme.txt).

Deleting the plugin removes its settings, tables and scheduled tasks. Deactivation keeps them.

## Limitations

- Multisite is not supported.
- No plugin gives absolute protection. Keep WordPress and other plugins up to date and make backups.

## Reporting a vulnerability

Please do not open a public issue. Use **Security → Report a vulnerability** in this repository.

## Credits

The list of common passwords is a part of [SecLists](https://github.com/danielmiessler/SecLists), MIT License. Its text is in [common-passwords.LICENSE.txt](modules/passwords/common-passwords.LICENSE.txt).

## License

[GPL-2.0-or-later](LICENSE). Copyright © 2026 [Andrii Porsiev](https://porsiev.com/).
