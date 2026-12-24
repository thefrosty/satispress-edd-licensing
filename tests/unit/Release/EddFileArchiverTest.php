<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Release;

use SatisPress\Package;
use SatisPress\PackageFactory;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use WP_Error;
use WP_UnitTestCase;

/**
 * Tests for storing EDD files as SatisPress releases.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Release
 */
class EddFileArchiverTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    public function set_up(): void
    {
        parent::set_up();
        $this->setUpPackages();
        // No test may reach the network.
        add_filter('pre_http_request', static fn(): WP_Error => new WP_Error('http_blocked', 'Blocked in tests.'));
    }

    public function tear_down(): void
    {
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testCopiesLocalFileIntoStorage(): void
    {
        $url = $this->createZip('premium-plugin-1.0.0.zip');

        $this->assertTrue($this->getArchiver()->archive($this->getPackage(), '1.0.0', $url));
        $this->assertFileExists($this->storage_directory . '/premium-plugin/premium-plugin-1.0.0.zip');
        $this->assertFileExists(wp_get_upload_dir()['basedir'] . '/edd/premium-plugin-1.0.0.zip', 'The EDD file is kept.');
    }

    public function testStoredReleaseIsNotCopiedAgain(): void
    {
        $archiver = $this->getArchiver();
        $archiver->archive($this->getPackage(), '1.0.0', $this->createZip('premium-plugin-1.0.0.zip'));

        // Same version, unreadable file: the stored release is kept as it is.
        $this->assertTrue($archiver->archive($this->getPackage(), '1.0.0', 'https://example.com/missing.zip'));
    }

    public function testRemoteFileThatCannotBeDownloadedFails(): void
    {
        $this->assertFalse($this->getArchiver()->archive($this->getPackage(), '1.0.0', 'https://example.com/premium.zip'));
    }

    public function testDoesNotReadFilesOutsideUploads(): void
    {
        $this->createZip('premium-plugin-1.0.0.zip');
        // A valid zip, so only the path check can reject it.
        $outside = get_temp_dir() . 'satispress-edd-outside.zip';
        copy(wp_get_upload_dir()['basedir'] . '/edd/premium-plugin-1.0.0.zip', $outside);
        $this->created_files[] = $outside;

        $url = wp_get_upload_dir()['baseurl'] . '/../../../../../../../../..' . $outside;

        $this->assertFalse($this->getArchiver()->archive($this->getPackage(), '1.0.0', $url));
        $this->assertFileDoesNotExist($this->storage_directory . '/premium-plugin/premium-plugin-1.0.0.zip');
    }

    private function getPackage(): Package
    {
        return (new PackageFactory($this->getReleaseManager()))->create('plugin')
            ->set_name('Premium Plugin')
            ->set_slug('premium-plugin')
            ->set_installed(false)
            ->build();
    }
}
