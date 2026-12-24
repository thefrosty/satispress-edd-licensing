<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Integration;

use Psr\Log\NullLogger;
use SatisPress\Container;
use SatisPress\PackageFactory;
use SatisPress\Plugin;
use SatisPress\Repository\MultiRepository;
use SatisPress\Validator\ZipValidator;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Integration\PackageSource;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use WP_UnitTestCase;

/**
 * Tests for adding EDD downloads to SatisPress.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Integration
 */
class PackageSourceTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    public function set_up(): void
    {
        parent::set_up();
        $this->setUpPackages();

        $settings = new ComposerSettings();
        (new PackageSource(new ComposerDownloads($settings), $settings, new SoftwareLicensing()))->addHooks();
    }

    public function tear_down(): void
    {
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testDownloadsAreAddedToTheManagedPackages(): void
    {
        $this->createDownload();
        $container = $this->getContainer();

        do_action('satispress_compose', new Plugin(), $container);

        $slugs = array_map(static fn($package): string => $package->get_slug(), $container['repository.managed']->all());

        $this->assertSame(['premium-plugin'], $slugs);
    }

    public function testArchivesOfServedDownloadsAreKept(): void
    {
        $this->createDownload();

        $this->assertFalse(apply_filters('satispress_is_orphaned_package', true, 'premium-plugin'));
        $this->assertTrue(apply_filters('satispress_is_orphaned_package', true, 'deleted-plugin'));
        $this->assertFalse(apply_filters('satispress_is_orphaned_package', false, 'installed-plugin'));
    }

    /**
     * A SatisPress container with the entries the package source uses.
     */
    private function getContainer(): Container
    {
        $container = new Container();
        $container['logger'] = static fn(): NullLogger => new NullLogger();
        $container['release.manager'] = fn() => $this->getReleaseManager();
        $container['package.factory'] = static fn(Container $c): PackageFactory => new PackageFactory(
            $c['release.manager']
        );
        $container['repository.managed'] = static fn(): MultiRepository => new MultiRepository([]);
        $container['storage.packages'] = fn() => $this->getStorage();
        $container['validators.artifact'] = static fn(): array => [new ZipValidator()];

        return $container;
    }
}
