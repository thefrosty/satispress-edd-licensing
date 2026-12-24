<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Integration;

use DI\Container;
use Psr\Log\NullLogger;
use TheFrosty\SatisPress\Bootstrap;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\Provider\ArchiveCleanup;
use TheFrosty\SatisPress\ServiceProvider;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use TheFrosty\WpUtilities\Plugin\Plugin;
use WP_UnitTestCase;

/**
 * Tests for adding EDD downloads to SatisPress, with SatisPress' own container.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Integration
 */
class PackageSourceTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    private Container $container;

    public function set_up(): void
    {
        parent::set_up();
        $this->setUpPackages();

        $settings = new ComposerSettings();
        (new PackageSource(new ComposerDownloads($settings), $settings, new SoftwareLicensing()))->addHooks();

        $this->container = new Container();

        foreach ((new ServiceProvider())->getDefinitions() as $id => $definition) {
            $this->container->set($id, $definition);
        }

        $this->container->set(ServiceProvider::LOGGER, new NullLogger());
        $this->container->set(ServiceProvider::STORAGE_LOCAL, $this->getStorage());

        do_action(Bootstrap::ACTION_COMPOSE, new Plugin(), $this->container);
    }

    public function tear_down(): void
    {
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testDownloadsAreAddedToTheManagedPackages(): void
    {
        $this->createDownload(['version' => '1.2.0']);

        $packages = $this->container->get(ServiceProvider::REPOSITORY_MANAGED)->all();

        $this->assertSame(
            ['premium-plugin'],
            array_map(static fn(Package $package): string => $package->getSlug(), $packages)
        );
        $this->assertSame('1.2.0', $packages[0]->getLatestVersion());
    }

    public function testArchivesOfServedDownloadsAreKept(): void
    {
        $this->createDownload();
        $this->container->get(ServiceProvider::REPOSITORY_MANAGED)->all();
        wp_mkdir_p($this->storage_directory . '/deleted-plugin');

        $this->assertSame(['deleted-plugin'], $this->container->get(ArchiveCleanup::class)->deleteOrphanedArchives());
        $this->assertFileExists($this->storage_directory . '/premium-plugin/premium-plugin-1.0.0.zip');
    }
}
