<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Release;

use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use TheFrosty\SatisPressEddLicensing\Release\DownloadReleases;
use TheFrosty\SatisPressEddLicensing\Release\ReleaseStatus;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use WP_Error;
use WP_UnitTestCase;
use ZipArchive;
use function add_filter;
use function delete_post_meta;
use function update_post_meta;
use function wp_get_upload_dir;

/**
 * Tests for a download's release status.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Release
 */
class DownloadReleasesTest extends WP_UnitTestCase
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

    public function testVersionIsReadyUntilItIsArchived(): void
    {
        $download_id = $this->createDownload(['version' => '1.2.0']);

        $this->assertSame(ReleaseStatus::Pending, $this->getReleases()->getStatus($download_id));
        $this->assertFileDoesNotExist($this->storage_directory . '/premium-plugin/premium-plugin-1.2.0.zip');

        $this->getReleases()->archive($download_id);

        $this->assertSame(ReleaseStatus::Available, $this->getReleases()->getStatus($download_id));
    }

    public function testDownloadWithoutVersion(): void
    {
        $download_id = $this->createDownload();
        delete_post_meta($download_id, SoftwareLicensing::META_VERSION);

        $this->assertSame(ReleaseStatus::MissingVersion, $this->getReleases()->getStatus($download_id));
    }

    public function testDownloadWithoutFile(): void
    {
        $download_id = $this->createDownload();
        update_post_meta($download_id, 'edd_download_files', []);

        $this->assertSame(ReleaseStatus::MissingFile, $this->getReleases()->getStatus($download_id));
    }

    public function testFileThatIsNotAZip(): void
    {
        $download_id = $this->createDownload();
        $this->setRelease($download_id, '2.0.0', $this->createZip('broken.zip', false));

        $this->assertSame(ReleaseStatus::InvalidFile, $this->getReleases()->getStatus($download_id));
    }

    public function testZipFromFinder(): void
    {
        $download_id = $this->createDownload();
        $url = $this->createZip('finder.zip');
        $zip = new ZipArchive();
        $zip->open(wp_get_upload_dir()['basedir'] . '/edd/finder.zip');
        $zip->addFromString('__MACOSX/premium-plugin/._premium-plugin.php', '');
        $zip->close();
        $this->setRelease($download_id, '2.0.0', $url);

        $this->assertSame(ReleaseStatus::InvalidFile, $this->getReleases()->getStatus($download_id));
    }

    public function testRemoteFileThatCannotBeDownloaded(): void
    {
        $download_id = $this->createDownload();
        $this->setRelease($download_id, '2.0.0', 'https://example.com/premium.zip');

        $this->assertSame(ReleaseStatus::Pending, $this->getReleases()->getStatus($download_id));

        $this->getReleases()->archive($download_id);

        $this->assertSame(ReleaseStatus::FailedDownload, $this->getReleases()->getStatus($download_id));
    }

    public function testDraftIsAvailableWhenItIsPublished(): void
    {
        $download_id = $this->createDownload(['post_status' => 'draft']);

        $this->assertSame(ReleaseStatus::NotPublished, $this->getReleases()->getStatus($download_id));

        // What's missing is more useful to know before it's published.
        delete_post_meta($download_id, SoftwareLicensing::META_VERSION);

        $this->assertSame(ReleaseStatus::MissingVersion, $this->getReleases()->getStatus($download_id));
    }
}
