=== Portico Login ===
Contributors: porsiev
Tags: login, two-factor, security, woocommerce, limit login attempts
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One secure sign-in for the whole site, with two-factor codes and attempt limits. Every feature is a module you can switch off.

== Description ==

Portico Login sends every sign-in form of the site through one handler. The WordPress sign-in page, a separate page for visitors, a modal window, a sidebar and the WooCommerce account follow the same security rules.

Protection:

* Second step at sign-in: codes from Google Authenticator or another app, and backup codes. It can be required for chosen roles. Codes by email can be allowed.
* Limit attempts: each new pause is longer than the previous one.
* Password check: length, a built-in list of common passwords and, if you turn it on, a check against known data breaches.
* Sign in with email only.
* Own sign-in address instead of the standard one.
* Closing XML-RPC and application passwords.
* Event log. Passwords and codes are never stored in it.

Forms and look:

* Own sign-in page for visitors: sign-in, registration and password reset.
* Modal window and sidebar.
* The "Sign-in" block, the `[portico]` shortcode and the `portico-open` CSS class. Without JavaScript they lead to the sign-in page.
* One look for all sign-in screens.
* WooCommerce account forms. WooCommerce is not required.

English is the source language. Russian and Ukrainian translations are included.

== External services ==

The plugin can check new passwords against the Have I Been Pwned database of leaked passwords. This check is off by default. Turn it on with the "Refuse passwords from data breaches" setting.

When it is on, the plugin sends the first 5 characters of the SHA-1 hash of a new password to `https://api.pwnedpasswords.com/`. The password itself, the email address and the site address are not sent. Like any web request, it shows the IP address of your server to the service.

* [Terms of use](https://haveibeenpwned.com/TermsOfUse)
* [Privacy policy](https://haveibeenpwned.com/Privacy)

== Installation ==

1. Go to Plugins > Add New > Upload Plugin and choose the zip file.
2. Activate the plugin.
3. Open "Secure sign-in" in the admin menu and choose the modules you need.

== Frequently Asked Questions ==

= I cannot sign in. What should I do? =

Add `define( 'PORTICO_DISABLE', true );` to `wp-config.php`. The plugin stops and the standard WordPress sign-in returns. Settings are kept.

With WP-CLI, `wp portico status` shows the state of the modules and `wp portico disable <module>` switches one off.

= Does it work on multisite? =

Multisite is not supported.

= Where does the list of common passwords come from? =

It is a part of [SecLists](https://github.com/danielmiessler/SecLists), MIT License. The license text is in `modules/passwords/common-passwords.LICENSE.txt`.

== Changelog ==

= 0.2.0 =
* Initial public version.
