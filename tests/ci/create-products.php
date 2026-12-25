<?php

/**
 * Creates two products that are served through Composer, license keys for the first one, and a product without a
 * version. Run with `wp eval-file`.
 */

$uploads = wp_get_upload_dir();
$ids = [];

foreach (['premium-plugin' => '1.2.0', 'other-plugin' => '2.0.0'] as $slug => $version) {
    $file = "edd/{$slug}.zip";
    wp_mkdir_p("{$uploads['basedir']}/edd");
    $zip = new ZipArchive();
    $zip->open("{$uploads['basedir']}/{$file}", ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString("{$slug}/{$slug}.php", "<?php\n/**\n * Plugin Name: {$slug}\n * Version: {$version}\n */\n");
    $zip->close();

    $ids[$slug] = wp_insert_post([
        'post_name' => $slug,
        'post_status' => 'publish',
        'post_title' => ucwords(str_replace('-', ' ', $slug)),
        'post_type' => 'download',
    ]);
    update_post_meta($ids[$slug], '_edd_sl_version', $version);
    update_post_meta($ids[$slug], '_edd_sl_upgrade_file_key', '1');
    update_post_meta($ids[$slug], '_satispress_edd_enabled', 'yes');
    update_post_meta($ids[$slug], 'edd_download_files', [
        1 => ['index' => '0', 'name' => $slug, 'file' => "{$uploads['baseurl']}/{$file}", 'condition' => 'all'],
    ]);
}

$unversioned = wp_insert_post(['post_status' => 'publish', 'post_title' => 'Unversioned Plugin', 'post_type' => 'download']);
update_post_meta($unversioned, '_satispress_edd_enabled', 'yes');

$license = ['download_id' => $ids['premium-plugin'], 'child_licenses' => [], 'is_lifetime' => false];
update_option('ci_licenses', [
    'active-key' => [...$license, 'status' => 'active', 'expiration' => time() + YEAR_IN_SECONDS],
    'disabled-key' => [...$license, 'status' => 'disabled', 'expiration' => time() + YEAR_IN_SECONDS],
    // Software Licensing only changes the status once a day, so the date has to be enough.
    'expired-key' => [...$license, 'status' => 'active', 'expiration' => time() - 1],
]);
