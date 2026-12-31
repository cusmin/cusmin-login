# Cusmin Login

**Cusmin Login** designs the WordPress login page from your brand: ready designs, seven layouts, your own words, a live preview, history and undo, under **Appearance → Login screen**.

Download it from the [WordPress Plugin Directory](https://wordpress.org/plugins/cusmin-login/).

### Layout

- `cusmin-login.php` boots the plugin and points core at `screen/` (the `cusmin_screen_folders` filter).
- `src/` is the PHP: `Plugin.php` wiring, `Editor.php` the screen with its Design, History and Settings tabs, `Front.php` the login page, `Preview.php` the live preview, `Slim.php` the one-time move of the 1.0 settings.
- `admin/editor.js` and `admin/editor.css` are the designer (plain JS, no build step); `assets/preview.js` runs in the preview frame.
- `screen/` holds the login templates, defaults, schema and preview markup.
- `features.json` lists the features and their stage (stable, or preview until switched on).
- `lib/cusmin-core/` is the bundled Cusmin core, not in git: `node bin/bundle-core.mjs` builds it from `../../core` (its release build), and `bin/svn.mjs build` runs that first.
- `uninstall.php` runs core's uninstall rule, on every site of a multisite network too.

### Releasing to wordpress.org

This repo is the source; the wordpress.org SVN checkout only receives clean builds. No dependencies, just Node and the core repo next to this one.

- `.distignore` lists the development files that never ship (this README, `bin/`, `.wordpress-org/` and so on).
- `.wordpress-org/` holds the plugin page assets (banners, icons, screenshots, Playground blueprint); they go to SVN `assets/`.
- `wporg.json` names the slug.

```
node bin/svn.mjs link ../svn/cusmin-login   # once: where your SVN checkout is
node bin/svn.mjs status                     # versions, and whether trunk matches a fresh build
node bin/svn.mjs build                      # clean copy in dist/cusmin-login
node bin/svn.mjs trunk [--dry-run]          # mirror the build into trunk/ and .wordpress-org/ into assets/
node bin/svn.mjs tag [--dry-run]            # copy trunk/ to tags/<version>
node bin/build-zip.mjs                      # an installable zip in dist/
```

The link is kept in `svn.local.json` (not in git), or set `WPORG_SVN`. Nothing is committed to SVN: review and commit yourself. Contributions are welcome here on GitHub; releases to wordpress.org are made by the maintainers.

### Disclaimer

Use at your own risk. This plugin is provided as-is, without any warranty. We have made every effort to make it safe and reliable, but we cannot be held responsible for any damages or losses caused by its use.
