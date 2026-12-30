![OpenVault Human Check for Elementor Forms with Turnstile](.github/assets/banner.png)

# OpenVault Human Check for Elementor Forms with Turnstile

[![WordPress.org](https://img.shields.io/wordpress/plugin/v/openvault-human-check-for-elementor-forms?label=wordpress.org)](https://wordpress.org/plugins/openvault-human-check-for-elementor-forms/) [![Active installs](https://img.shields.io/wordpress/plugin/installs/openvault-human-check-for-elementor-forms)](https://wordpress.org/plugins/openvault-human-check-for-elementor-forms/) ![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-21759b) ![PHP](https://img.shields.io/badge/PHP-7.4%2B-777bb4) ![License](https://img.shields.io/badge/license-GPL--2.0--or--later-blue)

Cloudflare Turnstile for Elementor Pro forms: automatic on v4 atomic forms and a Turnstile field for the classic form widget, verified on the server.

**[Install from wordpress.org](https://wordpress.org/plugins/openvault-human-check-for-elementor-forms/)** · [Plugin page and docs](https://openvault.pro/plugins/openvault-human-check-for-elementor-forms?utm_source=github&utm_medium=readme&utm_campaign=openvault-human-check-for-elementor-forms) · [All OpenVault plugins](https://openvault.pro/plugins?utm_source=github&utm_medium=readme&utm_campaign=openvault-human-check-for-elementor-forms) · [Reviews](https://wordpress.org/support/plugin/openvault-human-check-for-elementor-forms/reviews/) · [Support forum](https://wordpress.org/support/plugin/openvault-human-check-for-elementor-forms/)

## Description

Turnstile is Cloudflare's privacy-friendly CAPTCHA alternative. This plugin adds it
to Elementor Pro forms and checks every token on the server.

Features:

* **v4 atomic forms**: protected automatically, no field to add.
* **Classic form widget**: adds a *Cloudflare Turnstile* field type, popups included.
* Server-side verification of every submission.
* Forms keep working without protection until the keys are set, so nothing breaks during setup.

Requires Elementor Pro. Settings live in *Settings > Human Check*.

## Screenshots

![An Elementor v4 form protected by Cloudflare Turnstile.](.github/assets/screenshot-1.png)
*An Elementor v4 form protected by Cloudflare Turnstile.*

![Settings screen: keys, widget theme, size, appearance, language and error messages.](.github/assets/screenshot-2.png)
*Settings screen: keys, widget theme, size, appearance, language and error messages.*

## Installation

1. Install the plugin from the Plugins screen, or upload its folder to `/wp-content/plugins/`.
2. Activate the plugin. Elementor Pro must be active.
3. In the Cloudflare dashboard, open Turnstile and create a widget for your domain.
4. Enter the Site Key and Secret Key in *Settings > Human Check*.
5. On classic form widgets, add a field of type *Cloudflare Turnstile*. Atomic forms need nothing else.

## FAQ

### Do I need a paid Cloudflare plan?

No. Turnstile is free, and your site does not need to use Cloudflare as its DNS or proxy.

### What happens if the keys are missing?

Nothing is blocked: forms keep working without protection until you add the keys.

## More from OpenVault

- **[OpenVault Pro](https://openvault.pro/pricing?utm_source=github&utm_medium=readme&utm_campaign=openvault-human-check-for-elementor-forms)**: every plugin in the catalogue, updated from your WordPress dashboard.
- **[AI Alt Text & Image Renamer](https://openvault.pro/plugins/openvault-ai-image-renamer?utm_source=github&utm_medium=readme&utm_campaign=openvault-human-check-for-elementor-forms)**: alt text and SEO filenames for your media library, written by a vision model (OpenAI, Anthropic or Gemini). Free + Pro.
- **[AI Translator for WPML](https://openvault.pro/plugins/openvault-ai-translator-for-wpml?utm_source=github&utm_medium=readme&utm_campaign=openvault-human-check-for-elementor-forms)**: translate your WordPress site with AI through WPML, with translation memory and cost per language.

Also on wordpress.org: [reCAPTCHA for Elementor Forms](https://wordpress.org/plugins/openvault-spam-shield-with-recaptcha-for-elementor/), [Mega Menu for Elementor](https://wordpress.org/plugins/openvault-mega-menu-for-elementor/), [Icon Button for Elementor](https://wordpress.org/plugins/openvault-icon-button-for-elementor/), [Mobile Carousel for Elementor](https://wordpress.org/plugins/openvault-mobile-carousel-for-elementor/), [Read More](https://wordpress.org/plugins/openvault-read-more/), [Security Guard](https://wordpress.org/plugins/openvault-security-guard/).

All our wordpress.org plugins: [profiles.wordpress.org/openvault](https://profiles.wordpress.org/openvault/).

The changelog is in [readme.txt](readme.txt). Issues and pull requests are welcome.

Made by [OpenVault](https://openvault.pro?utm_source=github&utm_medium=readme&utm_campaign=openvault-human-check-for-elementor-forms). Not affiliated with WordPress, Elementor or WPML; their names are trademarks of their owners.
