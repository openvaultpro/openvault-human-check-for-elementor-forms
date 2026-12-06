=== OpenVault Human Check for Elementor Forms with Turnstile ===
Contributors: openvault
Tags: elementor, turnstile, cloudflare, spam, forms
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Cloudflare Turnstile for Elementor Pro forms: automatic on v4 atomic forms and a Turnstile field for the classic form widget, verified on the server.

== Description ==

Turnstile is Cloudflare's privacy-friendly CAPTCHA alternative. This plugin adds it
to Elementor Pro forms and checks every token on the server.

Features:

* **v4 atomic forms**: protected automatically, no field to add.
* **Classic form widget**: adds a *Cloudflare Turnstile* field type, popups included.
* Server-side verification of every submission.
* Forms keep working without protection until the keys are set, so nothing breaks during setup.

Requires Elementor Pro. Settings live in *Settings > Human Check*.

== External services ==

This plugin relies on Cloudflare Turnstile, a third-party service provided by Cloudflare, Inc., to tell humans from bots. It is only active once you enter your own Turnstile keys.

* **In the visitor's browser**, pages with a protected form load the Turnstile script from `https://challenges.cloudflare.com/turnstile/v0/api.js`. Cloudflare receives the visitor's IP address and the browser signals Turnstile uses for its challenge. Cloudflare does not allow this script to be bundled with the plugin.
* **On your server**, every form submission sends the Turnstile token, your secret key and the visitor's IP address to `https://challenges.cloudflare.com/turnstile/v0/siteverify` to confirm the token.

Cloudflare terms of service: https://www.cloudflare.com/website-terms/
Cloudflare privacy policy: https://www.cloudflare.com/privacypolicy/
Turnstile privacy addendum: https://www.cloudflare.com/turnstile-privacy-policy/

OpenVault Human Check is an independent plugin. It is not affiliated with, endorsed by or sponsored by Cloudflare or Elementor. Cloudflare and Turnstile are trademarks of Cloudflare, Inc. and Elementor is a trademark of Elementor Ltd.

== Installation ==

1. Install the plugin from the Plugins screen, or upload its folder to `/wp-content/plugins/`.
2. Activate the plugin. Elementor Pro must be active.
3. In the Cloudflare dashboard, open Turnstile and create a widget for your domain.
4. Enter the Site Key and Secret Key in *Settings > Human Check*.
5. On classic form widgets, add a field of type *Cloudflare Turnstile*. Atomic forms need nothing else.

== Frequently Asked Questions ==

= Do I need a paid Cloudflare plan? =

No. Turnstile is free, and your site does not need to use Cloudflare as its DNS or proxy.

= What happens if the keys are missing? =

Nothing is blocked: forms keep working without protection until you add the keys.

== Screenshots ==

1. An Elementor v4 form protected by Cloudflare Turnstile.
2. Settings screen: keys, widget theme, size, appearance, language and error messages.

== Changelog ==

= 1.2.3 =
* Renamed to OpenVault Human Check for Elementor Forms with Turnstile.

= 1.2.2 =
* Settings screen restyled to match the OpenVault suite.

= 1.2.1 =
* Renamed to OpenVault Form Guard with Turnstile for Elementor Forms.
* Declares Elementor as a required plugin.
* Every admin string is now translatable.

= 1.2.0 =
* Classic form widget support merged into this plugin.
