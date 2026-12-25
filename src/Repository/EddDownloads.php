<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Repository;

use Override;
use TheFrosty\SatisPress\Repository\AbstractRepository;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Release\DownloadReleases;
use function array_map;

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
     * @param DownloadReleases $releases Builds the packages, and archives their current releases.
     */
    public function __construct(
        private readonly ComposerDownloads $downloads,
        private readonly DownloadReleases $releases
    ) {
    }

    /**
     * Get all packages.
     * @return \TheFrosty\SatisPress\Package[]
     */
    #[Override]
    public function all(): array
    {
        return array_map($this->releases->archive(...), $this->downloads->getIds());
    }
}
