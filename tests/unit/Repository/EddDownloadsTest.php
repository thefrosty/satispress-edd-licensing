<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Repository;

use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPress\PackageType\Plugin;
use TheFrosty\SatisPress\PackageType\Theme;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use WP_UnitTestCase;

/**
 * Tests for packages built from EDD downloads.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Repository
 */
class EddDownloadsTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    public function set_up(): void
    {
        parent::set_up();
        $this->setUpPackages();
    }

    public function tear_down(): void
    {
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testBuildsPackageFromServedDownload(): void
    {
        $download_id = $this->createDownload(['version' => '1.2.0']);

        $packages = $this->getRepository()->all();

        $this->assertCount(1, $packages);
        $package = $packages[0];
        $this->assertInstanceOf(Plugin::class, $package);
        $this->assertSame('premium-plugin', $package->getSlug());
        $this->assertSame('Premium Plugin', $package->getName());
        $this->assertSame('A premium plugin.', $package->getDescription());
        $this->assertSame(get_permalink($download_id), $package->getHomepage());
        $this->assertFalse($package->isInstalled());
        $this->assertSame(['1.2.0'], $this->getVersions($package));
        $this->assertFileExists($this->storage_directory . '/premium-plugin/premium-plugin-1.2.0.zip');
    }

    public function testKeepsEarlierVersions(): void
    {
        $download_id = $this->createDownload(['version' => '1.0.0']);
        $this->getRepository()->all();

        $this->setRelease($download_id, '1.1.0');

        $this->assertSame(['1.1.0', '1.0.0'], $this->getVersions($this->getRepository()->all()[0]));
    }

    public function testSkipsDownloadsThatAreNotServedOrNotPublished(): void
    {
        $this->createDownload(['enabled' => false, 'post_name' => 'not-served']);
        $this->createDownload(['post_name' => 'draft', 'post_status' => 'draft']);

        $this->assertSame([], $this->getRepository()->all());
    }

    public function testThemeWithCustomSlug(): void
    {
        $this->createDownload(['slug' => 'Custom Theme', 'type' => ComposerSettings::TYPE_THEME]);

        $package = $this->getRepository()->all()[0];

        $this->assertInstanceOf(Theme::class, $package);
        $this->assertSame('custom-theme', $package->getSlug());
    }

    public function testInvalidFileIsNotStored(): void
    {
        $download_id = $this->createDownload();
        $this->setRelease($download_id, '2.0.0', $this->createZip('broken.zip', false));

        $package = $this->getRepository()->all()[0];

        $this->assertSame([], $this->getVersions($package));
        $this->assertFileDoesNotExist($this->storage_directory . '/premium-plugin/premium-plugin-2.0.0.zip');
    }

    public function testDownloadWithoutVersionHasNoReleases(): void
    {
        $download_id = $this->createDownload();
        delete_post_meta($download_id, '_edd_sl_version');

        $this->assertFalse($this->getRepository()->all()[0]->hasReleases());
    }

    /**
     * @return string[]
     */
    private function getVersions(Package $package): array
    {
        return array_values(array_map(static fn($release): string => $release->getVersion(), $package->getReleases()));
    }
}
