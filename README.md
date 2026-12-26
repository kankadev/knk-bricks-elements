# kanka.dev Bricks Elements

Custom Bricks Builder elements by [kanka.dev](https://kanka.dev) that can be easily updated across multiple projects.

## Description

This plugin contains custom elements for the Bricks Builder WordPress theme. Instead of embedding these elements directly in your child theme, this plugin allows you to:

1. Maintain elements in a single repository
2. Update all your websites automatically when you update the plugin
3. Keep your elements consistent across all your projects

## Installation

### Manual Installation

1. Download the plugin as a ZIP file from the GitHub repository
2. Upload the ZIP file via the WordPress admin plugins page
3. Activate the plugin

### Via GitHub

1. Install the [GitHub Updater](https://github.com/afragen/github-updater) plugin
2. Add this repository using the GitHub Updater interface
3. Install and activate the plugin

## Updating Elements

When you need to update an element:

1. Make changes to the element in the GitHub repository
2. Create a new release with an incremented version number
3. All websites using this plugin will be notified of the update in the WordPress admin

## Migrating Elements from Theme

If you're currently using these elements in your Bricks child theme, this plugin includes a migration tool:

1. Go to Tools > kanka.dev Bricks Elements in the WordPress admin
2. Click the "Migrate Elements" button
3. The plugin will copy all elements from your theme to the plugin
4. You can then deactivate the elements in your theme to avoid conflicts

## Development

### Adding New Elements

To add a new element:

1. Create a new directory in the `elements` folder with the name of your element
2. Create a PHP file with the same name as the directory
3. Implement your element following the Bricks element structure
4. Add any CSS, JS, or other assets needed by your element

### GitHub Integration

This plugin uses GitHub for updates. To set up your own repository:

1. Fork or create a new repository on GitHub
2. Update the GitHub information in the main plugin file:
   - GitHub Plugin URI: yourusername/knk-bricks-elements
   - GitHub Branch: main (or your preferred branch)
3. Push your changes to GitHub
4. Create releases to trigger updates

## License

GPL-2.0+

## Credits

Developed by [kanka.dev](https://kanka.dev)


## 1.0.15: optional bundled social SVGs

The Social Media element offers **Use bundled SVG icons**, disabled by default.
Existing `knk-social-media` options, field names, saved icon classes, URLs and font
output remain unchanged unless this is explicitly enabled per element.

Bundled icons cover Instagram, WhatsApp, Skype, LinkedIn, GitHub, XING and Telegram, including
legacy aliases such as `fa fa-xing-square`. Unsupported icons and extra modifiers
(e.g. `fa-spin` or custom classes) retain the original font markup. This fallback
still needs the site's existing Font Awesome stylesheet. No stylesheet is dequeued
or loaded globally by this feature. Audit other font-icon uses before removing
Font Awesome from a theme. Size/color controls also apply to SVG output.

Only fixed, plugin-shipped SVG files are resolved; saved values cannot select
arbitrary paths or inject SVG markup. Font Awesome 6.7.2 attribution/licence is in
`assets/social-icons/LICENSE.txt`. New styling uses native Bricks control mappings;
no CSS build is required. No database migration or option rewrite takes place.

Test locally with Bricks active:
`wp eval-file wp-content/plugins/knk-bricks-elements/tests/social-icons.php`.
This uses temporary option filters and verifies persisted options are unchanged.

## 1.0.16: optional Bricks icon-font subsets

The common frontend loader activates when the active stylesheet directory contains
`inc/icon-subsets/profile.json`. Keep the profile, licensed WOFF2 files and their
notices in the site project, outside this plugin. Sites without a profile and
Bricks builder sessions use the native stylesheets. A missing or changed source
or subset disables only that face. Characters outside its Unicode range still
resolve to the original font.

Each profile entry is keyed by `brands`, `solid`, `ionicons` or `themify` and
specifies a local WOFF2 `file` and a list of integer Unicode `codes`. Prepare a
working copy, then run `python tools/build-icon-subsets.py BRICKS_THEME PROFILE_DIR`
with fonttools and brotli installed. This writes the font files and SHA-256 values.
Deploy the verified profile with its files and refresh the site's HTML cache.

## 1.0.18 – Font Awesome fallback

The public frontend uses a separate font family for each verified Solid or
Brands profile. The subset takes priority for its listed characters. Other icons
use the original WOFF2 file in the installed Bricks parent theme. No external
font service, JavaScript loader or bundled copy of the original font is needed.
The GitHub update check is separate from frontend font loading.

Existing profiles need no migration. Without a profile, the native Bricks
styles remain in effect. Keep both original fonts available. When a new icon is
added in Bricks, rebuilding the profile is optional and only saves transfer.
After changing a profile, upgrading Bricks or installing this release, refresh
the page cache. Check both the full and optimized stylesheet if CSS is processed.

### Regression check

Run `wp eval-file wp-content/plugins/knk-bricks-elements/tests/icon-subsets.php`
with the plugin active. In a fresh browser profile, test a page with only
profiled icons, such as bars and GitHub. Confirm only the corresponding subsets
load. Switch to unprofiled icons such as heart and WordPress. Verify both
icons and their original font requests. Repeat with an unavailable subset,
with the profile disabled and in the builder. Compare the rendered icons with
native Bricks. Other uses of the native families may independently load them.

## 1.0.19 – Mobile numbers in Contact Info

The Contact Info element reads two optional text fields from the existing
`knk-kontaktinformationen` options page. Use `knk_mobilenumber_view` for the
formatted number and `knk_mobilenumber_value` for the international number
with its country code. Both choices use the international number for the
`tel:` link and support the mobile phone icon. If the target is empty, the
formatted number stays visible as plain text. Landline fields stay independent.

Run `wp eval-file wp-content/plugins/knk-bricks-elements/tests/contact-info.php`
with Bricks and the plugin active. Adjust the directory to the installed slug.
