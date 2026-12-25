<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Release;

use Psr\Log\LoggerInterface;
use TheFrosty\SatisPress\Exception\SatispressException;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Release;
use TheFrosty\SatisPress\ReleaseManager;
use TheFrosty\WpUtilities\Api\TransientsTrait;
use function is_file;
use function realpath;
use function str_starts_with;
use function strlen;
use function substr;
use function wp_get_upload_dir;
use const DIRECTORY_SEPARATOR;
use const MINUTE_IN_SECONDS;

/**
 * Archives a download's current file as a SatisPress release.
 *
 * EDD's files usually live in a folder that refuses web requests, so local files are copied from disk. Files hosted
 * elsewhere are downloaded.
 * @package TheFrosty\SatisPressEddLicensing\Release
 */
class EddFileArchiver
{

    use TransientsTrait;

    /**
     * Seconds to wait before a file that couldn't be archived is tried again.
     */
    public const int RETRY_DELAY = 15 * MINUTE_IN_SECONDS;

    /**
     * Prefix of the transients for files that couldn't be archived.
     */
    public const string TRANSIENT_FAILED = '_satispress_edd_failed_';

    /**
     * EddFileArchiver constructor.
     * @param ReleaseManager $release_manager SatisPress release manager.
     * @param LoggerInterface $logger SatisPress logger.
     * @param iterable $validators SatisPress' `ArtifactValidator` objects.
     */
    public function __construct(
        private readonly ReleaseManager $release_manager,
        private readonly LoggerInterface $logger,
        private readonly iterable $validators
    ) {
    }

    /**
     * Archive a release of the package from the file, unless it's already archived.
     *
     * This runs in customers' Composer requests. A file that fails isn't tried again for a while, so that one broken
     * download doesn't slow down every request.
     * @param Package $package SatisPress package.
     * @param string $version Release version.
     * @param string $file_url URL of the download file.
     * @return bool Whether the release is archived.
     */
    public function archive(Package $package, string $version, string $file_url): bool
    {
        $release = new Release($package, $version, $file_url);

        if ($this->release_manager->exists($release)) {
            return true;
        }

        $transient = $this->getFailedTransient($package, $version, $file_url);

        if ($this->getTransient($transient) !== false) {
            return false;
        }

        $path = $this->getLocalPath($file_url);

        try {
            $path === null
                ? $this->release_manager->archive($release)
                : $this->release_manager->archiveFile($release, $path);
        } catch (SatispressException $exception) {
            $this->setTransient($transient, true, self::RETRY_DELAY);
            $this->logger->error('Error archiving {package} {version} from Easy Digital Downloads.', [
                'exception' => $exception,
                'package' => $package->getName(),
                'version' => $version,
            ]);

            return false;
        }

        return true;
    }

    /**
     * Whether a release is archived, or can be. This doesn't archive it.
     * @param Package $package SatisPress package.
     * @param string $version Release version.
     * @param string $file_url URL of the download file.
     * @return ReleaseStatus
     */
    public function getStatus(Package $package, string $version, string $file_url): ReleaseStatus
    {
        $release = new Release($package, $version, $file_url);
        $path = $this->getLocalPath($file_url);

        return match (true) {
            $this->release_manager->exists($release) => ReleaseStatus::Available,
            $path !== null => $this->isValid($path, $release) ? ReleaseStatus::Pending : ReleaseStatus::InvalidFile,
            $this->getTransient($this->getFailedTransient($package, $version, $file_url)) !== false
                => ReleaseStatus::FailedDownload,
            default => ReleaseStatus::Pending,
        };
    }

    /**
     * Key of the transient that says a file couldn't be archived.
     * @param Package $package SatisPress package.
     * @param string $version Release version.
     * @param string $file_url URL of the download file.
     * @return string
     */
    protected function getFailedTransient(Package $package, string $version, string $file_url): string
    {
        return $this->getTransientKey("{$package->getSlug()}|{$version}|{$file_url}", self::TRANSIENT_FAILED);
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

    /**
     * Whether SatisPress accepts the file.
     * @param string $path Absolute path of the file.
     * @param Release $release Release.
     * @return bool
     */
    protected function isValid(string $path, Release $release): bool
    {
        try {
            foreach ($this->validators as $validator) {
                if (!$validator->validate($path, $release)) {
                    return false;
                }
            }
        } catch (SatispressException) {
            return false;
        }

        return true;
    }
}
