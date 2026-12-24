<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Repository;

use SatisPress\Package;
use SatisPress\PackageFactory;
use SatisPress\Repository\AbstractRepository;
use SatisPress\Repository\PackageRepository;
use SatisPress\VersionSanitizer;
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
 * Each download's current Software Licensing version is stored as a release the first time it's seen, and the
 * versions stored before it stay available.
 * @package TheFrosty\SatisPressEddLicensing\Repository
 */
class EddDownloads extends AbstractRepository implements PackageRepository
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
     * Retrieve all packages.
     * @return Package[]
     */
    public function all(): array
    {
        return array_map(fn(int $download_id): Package => $this->build($download_id), $this->downloads->getIds());
    }

    /**
     * Build a package from a download, storing its current release first.
     * @param int $download_id EDD download ID.
     * @return Package
     */
    protected function build(int $download_id): Package
    {
        $builder = $this->factory->create($this->settings->getType($download_id))
            ->set_author(get_bloginfo('name'))
            ->set_author_url(home_url('/'))
            ->set_description(wp_strip_all_tags((string)get_post_field('post_excerpt', $download_id)))
            ->set_homepage((string)get_permalink($download_id))
            ->set_installed(false)
            ->set_name((string)get_post_field('post_title', $download_id))
            ->set_slug($this->settings->getSlug($download_id));

        $version = VersionSanitizer::sanitize($this->licensing->getVersion($download_id));
        $file_url = $this->licensing->getFileUrl($download_id);

        if ($version !== '' && $file_url !== '') {
            $this->archiver->archive($builder->build(), $version, $file_url);
        }

        return $builder->add_cached_releases()->build();
    }
}
