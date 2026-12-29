# Cusmin Login

**Cusmin Login** puts your brand on the WordPress login page: logo, colors, background image and rounded corners, from one short settings page under **Appearance → Login screen**.

Download it from the [WordPress Plugin Directory](https://wordpress.org/plugins/cusmin-login/).

### Layout

- `cusmin-login.php` boots the plugin; `src/Settings.php` is the settings page (Settings API, one option), `src/Login.php` adds the stylesheet and hooks on the login page.
- `assets/login.css` is the login page stylesheet, `admin/settings.js` wires up the Media Library and the color picker.
- `uninstall.php` deletes the option, on every site of a multisite network too.

### Releasing to wordpress.org

This repo is the source; the wordpress.org SVN checkout only receives clean builds. No dependencies, just Node.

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
