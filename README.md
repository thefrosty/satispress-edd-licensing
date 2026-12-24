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
