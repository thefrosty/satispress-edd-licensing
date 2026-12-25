# SatisPress EDD Licensing

Serve your [Easy Digital Downloads](https://easydigitaldownloads.com/) products as a private Composer repository with [SatisPress](https://github.com/thefrosty/satispress), using Software Licensing keys for access.

Customers log in to Composer with their license key, and only see and install the products that key covers. Expired or revoked licenses lose access.

## Requirements

- PHP 8.4 or later and WordPress 7.0 or later
- [SatisPress](https://github.com/thefrosty/satispress) 5.0.0 or later
- Easy Digital Downloads (or EDD Pro) and EDD Software Licensing

If something is missing, the plugin does nothing and shows an admin notice saying what's needed.

## Installation

With Composer (the store's own project), which also installs SatisPress:

```bash
composer require thefrosty/satispress-edd-licensing
```

Or install [SatisPress](https://github.com/thefrosty/satispress) first, and upload `satispress-edd-licensing.zip` from the [latest release](https://github.com/thefrosty/satispress-edd-licensing/releases). Then activate both plugins.

Enter this plugin's license key on **Settings → SatisPress EDD Licensing** to receive updates on the Plugins screen. If you installed it with Composer, update it with Composer. A lapsed license only stops updates: your customers keep their access.

## Serving a download through Composer

<img src="docs/download-settings.png" width="280" align="right" alt="The Composer (SatisPress) box, with the release's status, the Serve with Composer checkbox, the package type and the package slug.">

On each download's edit screen, the **Composer (SatisPress)** box has:

- **Serve with Composer**: makes the download a SatisPress package. Only published downloads are served.
- **Package type**: plugin or theme.
- **Package slug**: the Composer package name after SatisPress' vendor, for example `satispress/premium-plugin`. Leave it empty to use the download's slug. It must not match a plugin or theme SatisPress already manages.

The package's releases come from Software Licensing: the **Version Number** and **Update File** in the download's licensing settings, under **Versions**. A download without a version number has no releases, so it isn't in `packages.json`. The first time SatisPress loads its packages with a new version, it stores a copy of that file, so every version from then on stays installable. Versions released before this plugin was installed aren't available unless you add them.

The box says whether customers can install the current version, or what's missing: a version number, a file, or a zip that Composer can install. Zips can't have a `__MACOSX` folder, which macOS adds when you compress a folder in Finder.

To store new versions right after you publish them, instead of when the first customer asks, run `wp satispress warm`. If a file can't be read or downloaded, the error is in SatisPress' log and the file is tried again after 15 minutes.

## Customer setup

Customers add your SatisPress repository to their project's `composer.json`:

```json
{
  "repositories": [
    {
      "type": "composer",
      "url": "https://example.com/satispress/"
    }
  ]
}
```

They log in with their license key as the username and the word `license` as the password:

```bash
composer config http-basic.example.com <license-key> license
```

Then they require the packages their license covers, such as `composer require satispress/premium-plugin`.

A key sees and installs only the products its license covers, including each product in a bundle. A license counts while it's `active` or `inactive` (not yet activated on a site, which Composer-only customers may never do). Expired and revoked licenses are refused on the next Composer request.

License key requests run as a dedicated `satispress-edd-licensing` user with no role. It can't log in or use application passwords, and its only access is what the license grants for that request.

## Development

```bash
composer install
composer tests
```

The tests run against WordPress and Easy Digital Downloads (installed from [WP Packages](https://wp-packages.org/)). EDD Software Licensing is a paid plugin, so it isn't installed: the tests use stand-ins for it. To check those stand-ins against the real plugin, point the tests at your copy:

```bash
EDD_SL_PLUGIN_FILE=/path/to/edd-software-licensing/edd-software-licenses.php composer phpunit
```
