<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Release;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\VersionSanitizer;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use function get_bloginfo;
use function get_permalink;
use function get_post_field;
use function get_post_status;
use function home_url;
use function in_array;
use function wp_strip_all_tags;

/**
 * The SatisPress package of an EDD download, and the release for its current Software Licensing version.
 * @package TheFrosty\SatisPressEddLicensing\Release
 */
class DownloadReleases
{

    /**
     * Statuses that need a change to the download.
     */
    public const array PROBLEMS = [
        ReleaseStatus::FailedDownload,
        ReleaseStatus::InvalidFile,
        ReleaseStatus::MissingFile,
        ReleaseStatus::MissingVersion,
    ];

    /**
     * DownloadReleases constructor.
     * @param PackageFactory $factory SatisPress package factory.
     * @param EddFileArchiver $archiver Stores each download's current file.
     * @param ComposerSettings $settings Download Composer settings.
     * @param SoftwareLicensing $licensing Software Licensing release data.
     */
    public function __construct(
        private readonly PackageFactory $factory,
        private readonly EddFileArchiver $archiver,
        private readonly ComposerSettings $settings,
        private readonly SoftwareLicensing $licensing
    ) {
    }

    /**
     * Archive the download's current release, unless it already is, and get its package.
     * @param int $download_id EDD download ID.
     * @return Package
     */
    public function archive(int $download_id): Package
    {
        $package = $this->getPackage($download_id);
        $version = $this->getVersion($download_id);
        $file_url = $this->licensing->getFileUrl($download_id);

        if ($version !== '' && $file_url !== '') {
            $this->archiver->archive($package, $version, $file_url);
        }

        return $package;
    }

    /**
     * Whether customers can install the download's current version. This doesn't archive it.
     * @param int $download_id EDD download ID.
     * @return ReleaseStatus
     */
    public function getStatus(int $download_id): ReleaseStatus
    {
        $version = $this->getVersion($download_id);
        $file_url = $this->licensing->getFileUrl($download_id);

        if ($version === '') {
            return ReleaseStatus::MissingVersion;
        }

        if ($file_url === '') {
            return ReleaseStatus::MissingFile;
        }

        $status = $this->archiver->getStatus($this->getPackage($download_id), $version, $file_url);

        if (in_array($status, self::PROBLEMS, true)) {
            return $status;
        }

        return get_post_status($download_id) === ComposerDownloads::POST_STATUS ?
            $status : ReleaseStatus::NotPublished;
    }

    /**
     * The download's current version, as SatisPress uses it.
     * @param int $download_id EDD download ID.
     * @return string
     */
    public function getVersion(int $download_id): string
    {
        return VersionSanitizer::sanitize($this->licensing->getVersion($download_id));
    }

    /**
     * Build a package from a download.
     * @param int $download_id EDD download ID.
     * @return Package
     */
    protected function getPackage(int $download_id): Package
    {
        $type = $this->settings->getType($download_id);

        return $this->factory->create($type)
            ->setAuthor(get_bloginfo('name'))
            ->setAuthorUrl(home_url('/'))
            ->setDescription(wp_strip_all_tags((string)get_post_field('post_excerpt', $download_id)))
            ->setHomepage((string)get_permalink($download_id))
            ->setName((string)get_post_field('post_title', $download_id))
            ->setSlug($this->settings->getSlug($download_id))
            ->setType($type)
            ->build();
    }
}
