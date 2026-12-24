<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Edd;

use function array_key_first;
use function edd_get_download_files;
use function function_exists;
use function get_post_meta;
use function is_array;

/**
 * Reads a download's current release from EDD Software Licensing: its version and the file sent as updates.
 * @package TheFrosty\SatisPressEddLicensing\Edd
 */
class SoftwareLicensing
{

    /**
     * Download files key, in EDD's `edd_download_files` meta.
     */
    public const string FILE_KEY = 'file';

    /**
     * Meta key: which download file Software Licensing sends as updates.
     */
    public const string META_UPGRADE_FILE_KEY = '_edd_sl_upgrade_file_key';

    /**
     * Meta key: the download's current version in Software Licensing.
     */
    public const string META_VERSION = '_edd_sl_version';

    /**
     * The download's current version, or an empty string when none is set.
     * @param int $download_id EDD download ID.
     * @return string
     */
    public function getVersion(int $download_id): string
    {
        return (string)get_post_meta($download_id, self::META_VERSION, true);
    }

    /**
     * URL of the file Software Licensing sends as updates: the upgrade file, or the first file.
     * @param int $download_id EDD download ID.
     * @return string
     */
    public function getFileUrl(int $download_id): string
    {
        $files = function_exists('edd_get_download_files') ? edd_get_download_files($download_id) : [];

        if (!is_array($files) || $files === []) {
            return '';
        }

        $key = get_post_meta($download_id, self::META_UPGRADE_FILE_KEY, true);
        $file = $files[$key] ?? $files[array_key_first($files)];

        return is_array($file) ? (string)($file[self::FILE_KEY] ?? '') : '';
    }
}
