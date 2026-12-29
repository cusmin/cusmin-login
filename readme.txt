=== Cusmin Login ===
Contributors: cusmin
Tags: login, custom login, login page, login logo, branding
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your brand on the WordPress login page in a minute: logo, colors, background image and rounded corners.

== Description ==

The login page is the first thing your clients, members and team see. Cusmin Login puts your brand on it, with one short settings page and nothing else to learn.

= What you can change =

* **Logo:** pick it from the Media Library, set its height and where it links.
* **Colors:** page background, form, form text and button. The button text turns dark or light by itself so it stays readable.
* **Background image:** a photo that covers the whole page. The links below the form get a light backing so they stay readable on it.
* **Corners:** square, soft or round, for the form, fields and button.
* **Links:** hide "Go to site" or "Lost your password?".

Open **Appearance → Login screen**, change what you like, save, and click **Preview login page**.

= Light and safe =

* It uses only what WordPress already has: the Settings API, the Media Library and the color picker.
* It adds one small stylesheet to the login page, only once something is set, and nothing else: no JavaScript, no fonts, no requests to other servers.
* It styles the WordPress login form; it doesn't replace it. Two-factor, captcha and security plugins keep working.
* Only administrators can change the settings.

== Installation ==

1. In **Plugins → Add New Plugin**, search for "Cusmin Login", then click **Install Now** and **Activate**.
2. Open **Appearance → Login screen**.
3. Choose your logo and colors and click **Save Changes**.

== Frequently Asked Questions ==

= Will it work with my two-factor, captcha or security plugin? =

It should. Cusmin Login only adds CSS and changes the logo link through the standard WordPress hooks, so fields, buttons and checks that other plugins add to the form keep working. If a security plugin moved your login URL, the design follows it.

= How do I go back to the standard WordPress login page? =

Clear the fields you changed and save, or deactivate the plugin. Empty fields keep the WordPress look.

= Does it style the WooCommerce "My account" login? =

No. That page is part of your theme, not of wp-login.php.

= Does it send any data anywhere? =

No. Nothing is loaded from other servers and nothing is sent anywhere.

= Does it work on multisite? =

Yes. Each site has its own settings under **Appearance → Login screen**. One thing to know: WordPress always opens the "Lost your password?" form on the main site, so that form shows the main site's look. To keep it on brand, activate Cusmin Login on the main site too and give it the same design.

= What happens when I uninstall it? =

Its settings are deleted. Your logo and background image stay in the Media Library.

== Screenshots ==

1. The settings page under Appearance → Login screen.
2. A login page with a logo, colors and round corners.
3. The same page over a background photo.
4. On a phone.

== Changelog ==

= 1.0.1 =
* The settings page is now in three tabs: Logo, Colors and background, and Links below the form. Save keeps the fields of every tab.

= 1.0.0 =
* First release: logo, logo height and link, background color and image, form, text and button colors, corners, hide "Go to site" and "Lost your password?".

== Upgrade Notice ==

= 1.0.1 =
The settings page is now in tabs. Your settings stay as they are.

= 1.0.0 =
Initial release
