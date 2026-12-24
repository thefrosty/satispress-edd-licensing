<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Integration;

use Pimple\Container;
use SatisPress\Plugin as SatisPress;
use SatisPress\Repository\CachedRepository;
use SatisPress\Repository\MultiRepository;
use SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Release\EddFileArchiver;
use TheFrosty\SatisPressEddLicensing\Repository\EddDownloads;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use function in_array;

/**
 * Adds the served EDD downloads to SatisPress' packages and keeps their archives.
 * @package TheFrosty\SatisPressEddLicensing\Integration
 */
class PackageSource extends AbstractHookProvider
{

    /**
     * SatisPress container entry for the EDD package repository.
     */
    public const string REPOSITORY_ID = 'repository.edd_downloads';

    /**
     * SatisPress container entry for the packages it serves.
     */
    public const string SATISPRESS_MANAGED_ID = 'repository.managed';

    /**
     * PackageSource constructor.
     * @param ComposerDownloads $downloads Finds the served downloads.
     * @param ComposerSettings $settings Download Composer settings.
     * @param SoftwareLicensing $licensing Software Licensing release data.
     */
    public function __construct(
        private readonly ComposerDownloads $downloads,
        private readonly ComposerSettings $settings,
        private readonly SoftwareLicensing $licensing
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addAction('satispress_compose', [$this, 'compose'], 10, 2);
        $this->addFilter('satispress_is_orphaned_package', [$this, 'keepArchives'], 10, 2);
    }

    /**
     * Register the EDD repository and add it to the packages SatisPress serves.
     * @param SatisPress $satispress SatisPress plugin instance.
     * @param Container $container SatisPress container.
     */
    protected function compose(SatisPress $satispress, Container $container): void
    {
        $container[self::REPOSITORY_ID] = fn(Container $container): PackageRepository => new CachedRepository(
            new EddDownloads(
                $this->downloads,
                $container['package.factory'],
                new EddFileArchiver(
                    $container['release.manager'],
                    $container['storage.packages'],
                    $container['validators.artifact'],
                    $container['logger']
                ),
                $this->settings,
                $this->licensing
            )
        );

        $container->extend(
            self::SATISPRESS_MANAGED_ID,
            static fn(PackageRepository $repository, Container $container): PackageRepository => new MultiRepository(
                [$repository, $container[self::REPOSITORY_ID]]
            )
        );
    }

    /**
     * Keep the archives of served downloads, which are never installed plugins or themes.
     * @param bool $is_orphaned Whether no installed plugin or theme has the slug.
     * @param string $slug Package slug.
     * @return bool
     */
    protected function keepArchives(bool $is_orphaned, string $slug): bool
    {
        return $is_orphaned && !in_array($slug, $this->downloads->getSlugs(), true);
    }
}
