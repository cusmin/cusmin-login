# Changelog

## 2.0.0 (not released yet)

The settings page becomes a designer with a live preview. 1.0.1 (settings in tabs) was never released.

- **Appearance → Login screen**: settings beside a live preview of your login page, nothing live before Save. Subtabs: Layout, Background, Logo, Box, Colors, Links.
- 7 layouts: centered, split, side panel left, side panel right, full bleed, minimal, classic.
- Your own "Back to" text, your own registration page address, hide the Register, Lost your password and Back links, round logo.
- Design, History and Settings tabs (core's standard tabs): restore and delete saves, export, import with a dry run, reset, and the WordPress look switch.
- Background gradient with its own start and end colors. Older gradients use the same palette as before until a stop is set. Colors for the fields (`fields.text_color`, `fields.background_color`), the links under the form and their hover (`links.color`, `links.hover_color`), the split layout's form half (`colors.background`) and the Classic links box (`links.box`, `links.box_color`). "Brand kit" logo falls back to the brand name, then the site title, as text sized by the logo size.
- Colors subtab: "Use default colors" clears every color set on this screen, including the colors the 1.0 upgrade pinned to WordPress (`look_1_0_wp` keeps only `corners`); live in the preview, saved only on Save. The background color stays, on the Background subtab.
- Contrast warning (core's helper: each line is a color where it is really drawn; one fix passes on every surface that color is checked on, or a single note asks for a background change), safe mode (`?cusmin_safe=1`, `CUSMIN_SAFE_MODE`) and a fallback to the WordPress default when a design cannot be rendered.
- The 1.0 settings move into the login design once (logo to the brand kit, colors as overrides for this screen) and are kept as `cusmin_login_settings_backup`. Fonts and spacing follow the 2.0 Classic layout.
- Built on the bundled Cusmin core library (`lib/cusmin-core`, built by `bin/bundle-core.mjs`); the login templates and markup live in `screen/` and reach core through the `cusmin_screen_folders` filter. System and site fonts only; no font files ship.
- Uninstall keeps the login design unless “Delete my saved settings too” is enabled. A design another installed Cusmin plugin uses is kept.

## 1.0.0 (2026-12-29)

First release.

- Settings page under **Appearance → Login screen**, built on the Settings API, the Media Library and the color picker.
- Logo from the Media Library, with its height (24–160 px) and link (empty means your site).
- Background color and image; form, form text and button colors. The button text turns dark or light by contrast.
- Corners: square, soft or round.
- Hide "Go to site" and "Lost your password?".
- The color picker buttons say which color they set, for screen readers.
- Uninstall deletes the plugin's one option, on every site of a multisite network too.
