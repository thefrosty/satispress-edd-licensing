<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Integration;

use DI\Container;
use TheFrosty\SatisPress\Bootstrap as SatisPress;
use TheFrosty\SatisPress\Repository\CachedRepository;
use TheFrosty\SatisPress\Repository\ManagedPackages;
use TheFrosty\SatisPress\Repository\PackageRepository;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Release\DownloadReleases;
use TheFrosty\SatisPressEddLicensing\Release\EddFileArchiver;
use TheFrosty\SatisPressEddLicensing\Repository\EddDownloads;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use TheFrosty\WpUtilities\Plugin\PluginInterface;

/**
 * Adds the served EDD downloads to SatisPress' packages, which also keeps their archives.
 * @package TheFrosty\SatisPressEddLicensing\Integration
 */
class PackageSource extends AbstractHookProvider
{

    /**
     * SatisPress container entry for the releases of EDD downloads.
     */
    public const string RELEASES_ID = 'releases.edd_downloads';

    /**
     * SatisPress container entry for the EDD package repository.
     */
    public const string REPOSITORY_ID = 'repository.edd_downloads';

    /**
     * SatisPress' container, once it's composed.
     * @var Container|null
     */
    private ?Container $container = null;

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
        $this->addAction(SatisPress::ACTION_COMPOSE, [$this, 'compose'], 10, 2);
    }

    /**
     * The releases of EDD downloads, or null if SatisPress isn't running.
     * @return DownloadReleases|null
     */
    public function getReleases(): ?DownloadReleases
    {
        return $this->container?->get(self::RELEASES_ID);
    }

    /**
     * Register the EDD repository and add it to the packages SatisPress serves.
     * @param PluginInterface $satispress SatisPress plugin instance.
     * @param Container $container SatisPress container.
     */
    protected function compose(PluginInterface $satispress, Container $container): void
    {
        $this->container = $container;
        $container->set(self::RELEASES_ID, fn(): DownloadReleases => new DownloadReleases(
            $container->get(ServiceProvider::PACKAGE_FACTORY),
            new EddFileArchiver(
                $container->get(ServiceProvider::RELEASE_MANAGER),
                $container->get(ServiceProvider::LOGGER),
                $container->get(ServiceProvider::VALIDATORS_ARTIFACT)
            ),
            $this->settings,
            $this->licensing
        ));
        $container->set(self::REPOSITORY_ID, fn(): PackageRepository => new CachedRepository(
            new EddDownloads($this->downloads, $container->get(self::RELEASES_ID))
        ));

        $this->addFilter(
            ManagedPackages::FILTER_REPOSITORIES,
            static fn(array $repositories): array => [...$repositories, $container->get(self::REPOSITORY_ID)]
        );
    }
}
