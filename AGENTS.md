# AGENTS.md

Guidance for AI agents and contributors working in this repository.

## What this is

A WordPress plugin that lets an [Easy Digital Downloads](https://easydigitaldownloads.com/) store serve its products as a private Composer repository through [SatisPress](https://github.com/thefrosty/satispress). Customers authenticate with their EDD Software Licensing key and only see and install the products that key covers. Expired or revoked licenses lose access.

It runs on the store, next to SatisPress, Easy Digital Downloads and EDD Software Licensing.

## Requirements

- PHP 8.4+, WordPress 7.0+.
- SatisPress `Requirements::MINIMUM_SATISPRESS_VERSION` or later ([thefrosty/satispress](https://github.com/thefrosty/satispress), not cedaro/satispress). It's enforced with the `Requires Plugins: satispress` header plus a version check.
- Easy Digital Downloads (or EDD Pro) and EDD Software Licensing, checked at runtime in `Requirements`, because their folder names vary. Software Licensing is found by its `EDD_SL_VERSION` constant: `edd_software_licensing()` doesn't exist before `plugins_loaded` priority 10. The stand-ins in `tests` have the same timing.
- `composer.json` requires SatisPress, which Composer installs as a plugin, so Composer stores get both. The release zip must not have a second copy of it: the workflows build it with `without: thefrosty/satispress`.

## Layout

- `satispress-edd-licensing.php`: plugin header, `VERSION`, autoloader, and `Bootstrap::init()` on `plugins_loaded` priority 1, before SatisPress composes its container at priority 5.
- `src/Bootstrap.php`: builds the plugin with wp-utilities' `PluginFactory`; shows `WpAdmin\RequirementsNotice` when requirements aren't met.
- `src/Requirements.php`: SatisPress, EDD and Software Licensing checks.
- `src/WpAdmin/DownloadSettings.php`: the download meta keys and the "Composer (SatisPress)" box, with wp-utilities' `PostMeta`. `src/Edd/ComposerSettings.php` reads them.
- `src/Edd/SoftwareLicensing.php`: the download's version (`_edd_sl_version`) and upgrade file (`_edd_sl_upgrade_file_key` into `edd_get_download_files()`).
- `src/WpAdmin/ReleaseNotice.php`: says in that box whether customers can install the current version, or what's missing (`src/Release/ReleaseStatus.php`). Checking the status never archives a file, so a version that's saved before its new file isn't stored with the old one. The block editor doesn't reload meta boxes after a save, so `assets/js/release-status.js` updates the message with `src/RestApi/ReleaseStatusRoute.php`, and shows problems as an editor notice.
- `src/WpAdmin/OutdatedLibraryNotice.php`: names the plugin whose copy of wp-utilities is too old for the box. Every plugin's zip has its own copy, and PHP uses the first one it finds for all of them, so it can be older than `composer.json` says. The box is left out then, and the rest has to keep working, so customers don't lose access.
- `src/Repository/EddDownloads.php`: a SatisPress repository of the served downloads. `src/Release/DownloadReleases.php` builds their packages, and `src/Release/EddFileArchiver.php` archives each new version's file with SatisPress' `ReleaseManager`: `archiveFile()` when it's in uploads (EDD's folder refuses web requests), `archive()` when it's hosted elsewhere. A file that fails isn't tried again for `RETRY_DELAY`, because this runs in customers' Composer requests.
- `src/Integration/PackageSource.php`: on `satispress_compose`, registers the repository in SatisPress' container and adds it with the `satispress_repositories` filter. SatisPress keeps the archives of every package that filter adds.
- `src/Authentication/LicenseServer.php`: a SatisPress authentication server for HTTP Basic credentials with the license key as the username and `license` as the password. `src/Edd/Licenses.php` looks keys up with `edd_software_licensing()->get_license()`: `active` and `inactive` licenses that aren't past their expiration date are valid, and valid bundle children add their downloads.
- `src/Authentication/LicenseContext.php` holds the covered download IDs for the request; `src/Authentication/LicensePermissions.php` gives the service user SatisPress' view and download capabilities, and maps `satispress_view_package` / `satispress_download_package` to `do_not_allow` for packages the license doesn't cover.
- `src/Authentication/ServiceUser.php`: the no-role user license key requests act as. It can't log in or use application passwords.
- `src/Integration/LicenseAuthentication.php`: registers the server in SatisPress' container (PHP-DI, `$container->set()`) on `satispress_compose`, at priority 30 of `satispress_authentication_servers` (after API keys, before the unauthorized fallback).
- This plugin's own license and updates use [dwnload/edd-software-license-manager](https://github.com/dwnload/EddSoftwareLicenseManager), whose license field needs a `WpSettingsApi` page with this plugin's slug. `Bootstrap::addLicensing()` adds both for every request, not only in the admin, because cron checks licenses and updates. Composer installs don't get `PluginUpdater`. A lapsed license stops updates, never the store customers' Composer access.
- `src/WpAdmin/SlugField.php` and `src/WpAdmin/LicenseField.php` make up for what wp-utilities' and WpSettingsApi's fields don't have yet: a description, and a label that's connected to its input.
- Admin screens meet WCAG 2.2 AA.

SatisPress' extension points are described in its [docs/extending.md](https://github.com/thefrosty/satispress/blob/develop/docs/extending.md). Use those instead of replacing SatisPress' own container entries.

## Conventions

- Built on [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities): hook providers extend its `AbstractHookProvider` (`addHooks()`, `addAction()`, `addFilter()`). Classes that need the plugin implement `PluginAwareInterface` with `PluginAwareTrait` instead of taking it in the constructor. Prefer wp-utilities' helpers over the raw WordPress calls they wrap.
- No magic strings or numbers where a constant exists or belongs; keep constants in alphabetical order. Hook priorities and argument counts are written as literals.
- Write file and directory paths as literal strings.
- Don't `composer require` a package that a dependency (such as wp-utilities) already brings.

## Tests and checks

- `tests/unit/ComposerAccessTest.php` runs a customer's whole flow through SatisPress' real container and routes: authenticate with a license key, read `packages.json` and the metadata, download the zip.
- `composer phpunit` runs the WordPress test suite (`tests/unit`, PHPUnit ^11.1 via wp-phpunit) with the real Easy Digital Downloads, a dev dependency from [WP Packages](https://wp-packages.org/) (`wp-plugin/easy-digital-downloads`; use `wp-plugin/*`, never `wpackagist-plugin/*`).
- EDD Software Licensing is a paid plugin and isn't available in CI, so tests use stand-ins (`tests/unit/Fixtures/FakeSoftwareLicensing.php`, `FakeLicense.php`) for `edd_software_licensing()` and `EDD_SL_License`. `tests/unit/Contract/` checks those assumptions against the real plugin, and is skipped unless it's loaded: `EDD_SL_PLUGIN_FILE=/path/to/edd-software-licensing/edd-software-licenses.php composer phpunit`. With it loaded, the tests that need the stand-in are skipped instead.
- `composer phpcs` uses `phpcs-ruleset.xml`, built on TheFrostyCodingStandard from thefrosty/coding-standard.
- `.github/workflows/store.yml` creates a store with the scripts in `tests/ci`, installs the plugin from its release zip and with Composer, installs a product with a license key and Composer, and runs the browser and accessibility tests in `tests/e2e`.
- Releases: set the version in the plugin header and in `VERSION` on a branch named `release/<version>`, and merge its pull request. `.github/workflows/publish.yml` then builds `satispress-edd-licensing.zip` with wp-utilities-dev's `publish-plugin` action, publishes the GitHub release and its tag with `create-release`, and updates the store's download (`Bootstrap::ITEM_ID`) with `edd-release`: version, last updated date, changelog (the release notes), requirements and the zip. It fails before releasing anything if the branch's version isn't the one in the header. A version with letters, such as `1.0.0-RC1`, is a pre-release and doesn't go to the store. You can also publish a release by hand. The store needs the `EDD_STORE_USER` and `EDD_STORE_APPLICATION_PASSWORD` secrets.
