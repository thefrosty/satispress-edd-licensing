<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Repository;

use Override;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageFactory;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPress\VersionSanitizer;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Release\EddFileArchiver;
use function array_map;
use function get_bloginfo;
use function get_permalink;
use function get_post_field;
use function home_url;
use function wp_strip_all_tags;

/**
 * SatisPress packages built from published EDD downloads that are served through Composer.
 *
 * Each download's current Software Licensing version is archived the first time it's seen. SatisPress adds the
 * archived releases to the packages, so earlier versions stay available.
 * @package TheFrosty\SatisPressEddLicensing\Repository
 */
class EddDownloads extends AbstractRepository
{

    /**
     * EddDownloads constructor.
     * @param ComposerDownloads $downloads Finds the served downloads.
     * @param PackageFactory $factory SatisPress package factory.
     * @param EddFileArchiver $archiver Stores each download's current file.
     * @param ComposerSettings $settings Download Composer settings.
     * @param SoftwareLicensing $licensing Software Licensing release data.
     */
    public function __construct(
        private readonly ComposerDownloads $downloads,
        private readonly PackageFactory $factory,
        private readonly EddFileArchiver $archiver,
        private readonly ComposerSettings $settings,
        private readonly SoftwareLicensing $licensing
    ) {
    }

    /**
     * Get all packages.
     * @return Package[]
     */
    #[Override]
    public function all(): array
    {
        return array_map(fn(int $download_id): Package => $this->build($download_id), $this->downloads->getIds());
    }

    /**
     * Build a package from a download, and archive its current release.
     * @param int $download_id EDD download ID.
     * @return Package
     */
    protected function build(int $download_id): Package
    {
        $type = $this->settings->getType($download_id);
        $package = $this->factory->create($type)
            ->setAuthor(get_bloginfo('name'))
            ->setAuthorUrl(home_url('/'))
            ->setDescription(wp_strip_all_tags((string)get_post_field('post_excerpt', $download_id)))
            ->setHomepage((string)get_permalink($download_id))
            ->setName((string)get_post_field('post_title', $download_id))
            ->setSlug($this->settings->getSlug($download_id))
            ->setType($type)
            ->build();

        $version = VersionSanitizer::sanitize($this->licensing->getVersion($download_id));
        $file_url = $this->licensing->getFileUrl($download_id);

        if ($version !== '' && $file_url !== '') {
            $this->archiver->archive($package, $version, $file_url);
        }

        return $package;
    }
}
