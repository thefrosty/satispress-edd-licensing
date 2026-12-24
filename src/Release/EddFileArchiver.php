<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Release;

use Psr\Log\LoggerInterface;
use SatisPress\Package;
use SatisPress\Release;
use SatisPress\ReleaseManager;
use SatisPress\Storage\Storage;
use SatisPress\Validator\ArtifactValidator;
use Throwable;
use function copy;
use function download_url;
use function is_file;
use function is_wp_error;
use function realpath;
use function str_starts_with;
use function strlen;
use function substr;
use function wp_delete_file;
use function wp_get_upload_dir;
use function wp_tempnam;
use const DIRECTORY_SEPARATOR;

/**
 * Copies a download's current file into SatisPress storage as a release.
 *
 * SatisPress only archives installed plugins and themes, and EDD's files usually live in a folder that refuses web
 * requests, so local files are copied from disk. Files hosted elsewhere are downloaded.
 * @package TheFrosty\SatisPressEddLicensing\Release
 */
class EddFileArchiver
{

    /**
     * EddFileArchiver constructor.
     * @param ReleaseManager $release_manager SatisPress release manager.
     * @param Storage $storage SatisPress package storage.
     * @param iterable<ArtifactValidator> $validators SatisPress artifact validators.
     * @param LoggerInterface $logger SatisPress logger.
     */
    public function __construct(
        private readonly ReleaseManager $release_manager,
        private readonly Storage $storage,
        private readonly iterable $validators,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Store a release of the package from the file, unless it's already stored.
     * @param Package $package SatisPress package.
     * @param string $version Release version.
     * @param string $file_url URL of the download file.
     * @return bool Whether the release is stored.
     */
    public function archive(Package $package, string $version, string $file_url): bool
    {
        $release = new Release($package, $version);

        if ($this->release_manager->exists($release)) {
            return true;
        }

        $tmpfname = $this->copyToTemporaryFile($file_url);

        if ($tmpfname === null) {
            $this->logger->error(
                'Unable to read the file for {package} {version}.',
                ['package' => $package->get_name(), 'version' => $version]
            );

            return false;
        }

        if (!$this->isValid($tmpfname, $release)) {
            wp_delete_file($tmpfname);
            $this->logger->error(
                'The file for {package} {version} is not a valid package.',
                ['package' => $package->get_name(), 'version' => $version]
            );

            return false;
        }

        if (!$this->storage->move($tmpfname, $release->get_file_path())) {
            wp_delete_file($tmpfname);
            $this->logger->error(
                'Unable to store {package} {version}.',
                ['package' => $package->get_name(), 'version' => $version]
            );

            return false;
        }

        $this->logger->info(
            'Archived {package} {version} from Easy Digital Downloads.',
            ['package' => $package->get_name(), 'version' => $version]
        );

        return true;
    }

    /**
     * Whether every SatisPress validator accepts the file. Validators throw for unreadable archives.
     * @param string $filename Temporary file.
     * @param Release $release The release being stored.
     * @return bool
     */
    protected function isValid(string $filename, Release $release): bool
    {
        // SatisPress' validators use PclZip, which its own autoloader maps.
        require_once ABSPATH . 'wp-admin/includes/class-pclzip.php';

        try {
            foreach ($this->validators as $validator) {
                if (!$validator->validate($filename, $release)) {
                    return false;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return true;
    }

    /**
     * Copy the file to a temporary file: from disk when it's in the uploads folder, otherwise by downloading it.
     * @param string $file_url URL of the download file.
     * @return string|null The temporary file, or null on failure.
     */
    protected function copyToTemporaryFile(string $file_url): ?string
    {
        require_once ABSPATH . 'wp-admin/includes/file.php';

        $path = $this->getLocalPath($file_url);

        if ($path === null) {
            $tmpfname = download_url($file_url);

            return is_wp_error($tmpfname) ? null : $tmpfname;
        }

        $tmpfname = wp_tempnam($path);

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
        if (!copy($path, $tmpfname)) {
            wp_delete_file($tmpfname);

            return null;
        }

        return $tmpfname;
    }

    /**
     * The file's path on disk when it's in the uploads folder, which includes EDD's protected `edd` folder.
     * @param string $file_url URL of the download file.
     * @return string|null
     */
    protected function getLocalPath(string $file_url): ?string
    {
        $uploads = wp_get_upload_dir();

        if (!str_starts_with($file_url, $uploads['baseurl'])) {
            return null;
        }

        $path = realpath($uploads['basedir'] . substr($file_url, strlen($uploads['baseurl'])));
        $basedir = realpath($uploads['basedir']);

        // Only read files that resolve inside the uploads folder.
        if ($path === false || $basedir === false || !str_starts_with($path, $basedir . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return is_file($path) ? $path : null;
    }
}
