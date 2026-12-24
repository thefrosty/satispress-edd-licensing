<?php

declare(strict_types=1);

// phpcs:ignoreFile
/**
 * Stand-ins for the Easy Digital Downloads functions the plugin calls, since EDD isn't installed in tests.
 */

if (!function_exists('edd_get_download_files')) {
    /**
     * EDD stores a download's files in the `edd_download_files` meta.
     * @param int $download_id Download ID.
     * @return array<int|string, array{file?: string, name?: string}>
     */
    function edd_get_download_files(int $download_id): array
    {
        $files = get_post_meta($download_id, 'edd_download_files', true);

        return is_array($files) ? $files : [];
    }
}
