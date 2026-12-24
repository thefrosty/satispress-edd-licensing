# SatisPress EDD Licensing

Serve your [Easy Digital Downloads](https://easydigitaldownloads.com/) products as a private Composer repository with [SatisPress](https://github.com/thefrosty/satispress), using Software Licensing keys for access.

Customers log in to Composer with their license key, and only see and install the products that key covers. Expired or revoked licenses lose access.

> Work in progress: the plugin is being built in pull requests.

## Requirements

- PHP 8.4 or later and WordPress 7.0 or later
- [SatisPress](https://github.com/thefrosty/satispress) 4.2.0 or later
- Easy Digital Downloads (or EDD Pro) and EDD Software Licensing

If something is missing, the plugin does nothing and shows an admin notice saying what's needed.

## Installation

Install the plugin on your store, next to SatisPress, and activate it.

With Composer (the store's own project):

```bash
composer require thefrosty/satispress-edd-licensing
```

Or upload `satispress-edd-licensing.zip` from the [latest release](https://github.com/thefrosty/satispress-edd-licensing/releases).

Enter this plugin's license key under its settings to receive updates.

## Serving a download through Composer

On each download's edit screen, the **Composer (SatisPress)** box has:

- **Serve with Composer**: makes the download a SatisPress package. Only published downloads are served.
- **Package type**: plugin or theme.
- **Package slug**: the Composer package name after SatisPress' vendor, for example `satispress/premium-plugin`. Leave it empty to use the download's slug. It must not match a plugin or theme SatisPress already manages.

The package's releases come from Software Licensing: the download's version and the file it sends as updates. The first time SatisPress sees a version, it stores a copy of that file, so every version from then on stays installable. Versions released before this plugin was installed aren't available unless you add them.
