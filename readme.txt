=== Cusmin Login ===
Contributors: cusmin
Tags: login, custom login, login page, login logo, branding
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Design your login page from your brand: your logo, colors and background, seven layouts, the links you want, a live preview and history.

== Description ==

The login page is the first thing your clients, members and team see. Cusmin Login puts your brand on it. You change things on the left, the preview on the right follows along, and nothing on your login page changes until you click Save.

= Start from your brand =

* **Brand kit:** set your logo, colors and fonts once under **Appearance → Brand**, and the login page starts from them. No brand yet? We suggest setting one up, and you can skip it and carry on.
* **7 layouts:** centered, split, side panel on the left or the right, full bleed, minimal and classic (the familiar WordPress shape, with the logo above the form).

= Make it yours =

* **Logo:** the logo from your brand kit (or its name in text when there is no logo yet), your own image, the WordPress logo or no logo at all. Choose its size and where it links.
* **Background:** a color, a gradient of two colors or a photo. On the split layout you can also pick the color of the half with the form.
* **Box:** square, soft or round corners, and round the logo corners too if you like.
* **Colors:** the button, the box, the text and the muted text, the fields, and the links under the form (with their hover color), from your brand or your own for this page only.
* **Links:** show or hide "Go to site", "Register" and "Lost your password?", write your own "Go to site" text, and send "Register" to your own registration page. On the classic layout, give the links their own little box color, or no box at all.
* **Contrast check:** a gentle warning when text would be hard to read where it really sits, with a color that reads well on every place it is used, or a quiet hint to change a background when no single color can.

For more ideas and CSS examples, read our guide to [customizing the WordPress login page logo, background and colors](https://cusmin.com/blog/how-to-add-wordpress-login-background-image/).

= History, export and import =

Every save is kept in the **History** tab, so you can look back and restore an earlier design. The **Settings** tab exports a design as a file and imports it on another site, with a check of what will change first. It can also leave out the Cusmin look of the editor, if you prefer the plain WordPress look.

= Safe by design =

* It styles the WordPress login form; it doesn't replace it. Two-factor, captcha and security plugins keep working.
* Installing it changes nothing on your login page until you save your first design.
* If a design ever fails to load, the login page falls back to the WordPress default, so nobody gets locked out. To see the plain WordPress login page for a moment, add `?cusmin_safe=1` to its address. To pause every Cusmin design while you look into something, add `define( 'CUSMIN_SAFE_MODE', true );` to wp-config.php.
* It adds its styles to the login page, plus a preload hint for up to two font files when your design uses bundled fonts. Fonts and images load from your own site. No JavaScript for visitors, no tracking, no requests to other servers.
* Only people who may change the site's design can change the login page.

== Installation ==

1. In **Plugins → Add New Plugin**, search for "Cusmin Login", then click **Install Now** and **Activate**.
2. Open **Appearance → Login screen**.
3. Change what you like on the Design tab and click **Save**.

== Frequently Asked Questions ==

= Where do I find my WordPress login page? =

On most sites, add `/wp-login.php` to your WordPress site address. See [how the WordPress login page works](https://cusmin.com/blog/what-is-the-wordpress-login-page/) for other ways to open it and common sign-in problems.

= I used Cusmin Login 1.0. Will my login page change? =

No. Your logo, colors, background, corners and hidden links move into the new designer on the first visit after the update and keep applying, on the Classic layout. We keep a copy of the old settings, just in case.

= Will it work with my two-factor, captcha or security plugin? =

It should. Cusmin Login only adds CSS and uses the standard WordPress login hooks, so fields and checks that other plugins add to the form keep working. If a security plugin moved your login URL, the design follows it.

= How do I go back to the standard WordPress login page? =

Restore an earlier save from the History tab, use Reset on the Settings tab, or deactivate the plugin.

= Does it style the WooCommerce "My account" login? =

No. That page is part of your theme, not of wp-login.php.

= Does it send any data anywhere? =

No. Nothing is loaded from other servers and nothing is sent anywhere.

= Does it work on multisite? =

Yes. Each site has its own design under **Appearance → Login screen**. One thing to know: WordPress always opens the "Lost your password?" form on the main site, so that form shows the main site's look. To keep it on brand, activate Cusmin Login on the main site too and give it the same design.

= What happens when I uninstall it? =

Your login design and its history stay, so installing the plugin again brings them back. To remove them when deleting the plugin, turn on **Delete my saved settings too** in Settings. A design another installed Cusmin plugin uses is kept. Your logo and background image stay in the Media Library.

== Screenshots ==

1. The Design tab under Appearance → Login screen: settings on the left, the live preview on the right.
2. The finished login page with a custom gradient.
3. The Split layout in the live preview.
4. The same login page on a phone.
5. Set the gradient’s start and end colors in the Background tab.
6. Brand colors with a separate column for the colors in use.

== Changelog ==

= 2.0.0 =
* New: a live designer under Appearance → Login screen, with the settings on the left and a preview on the right.
* New: 7 layouts, including classic and a side panel on either side; start from your brand kit, or skip it.
* New: your own logo image or no logo, the brand name as text when there is no logo, round logo corners, a background image or a two-color gradient.
* New: colors for the fields, for the links under the form and their hover, for the split layout's form half, and for the classic links box.
* New: show or hide "Register", your own "Go to site" text and your own registration page.
* New: History and Settings tabs, with restore, export, import and reset.
* New: the Settings tab lists the other Cusmin plugins, with Activate or Install & activate on a click.
* New: a contrast check, and a safe fallback to the WordPress login page.
* New: "Use default colors" clears this screen's own colors, so it follows your brand, then WordPress.
* New: nothing on the login page changes until you save your first design.
* Your 1.0 settings move into the designer by themselves and keep applying, on the Classic layout.

= 1.0.0 =
* First release: logo, logo height and link, background color and image, form, text and button colors, corners, hide "Go to site" and "Lost your password?".

== Upgrade Notice ==

= 2.0.0 =
A live login designer with seven layouts, a preview and history. Your 1.0 settings move over by themselves and keep applying.

= 1.0.0 =
Initial release
