<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Edd;

use TheFrosty\SatisPressEddLicensing\Edd\SoftwareLicensing;
use WP_UnitTestCase;

/**
 * Tests for reading a download's current release from Software Licensing.
 *
 * EDD only returns files for `download` posts.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Edd
 */
class SoftwareLicensingTest extends WP_UnitTestCase
{

    private const array FILES = [
        1 => ['name' => 'Documentation', 'file' => 'https://example.com/docs.pdf'],
        4 => ['name' => 'Plugin', 'file' => 'https://example.com/plugin.zip'],
    ];

    public function testReadsVersionAndUpgradeFile(): void
    {
        $download_id = self::factory()->post->create(['post_type' => 'download']);
        update_post_meta($download_id, SoftwareLicensing::META_VERSION, '2.3.1');
        update_post_meta($download_id, 'edd_download_files', self::FILES);
        update_post_meta($download_id, SoftwareLicensing::META_UPGRADE_FILE_KEY, 4);
        $licensing = new SoftwareLicensing();

        $this->assertSame('2.3.1', $licensing->getVersion($download_id));
        $this->assertSame('https://example.com/plugin.zip', $licensing->getFileUrl($download_id));
    }

    public function testFallsBackToTheFirstFile(): void
    {
        $download_id = self::factory()->post->create(['post_type' => 'download']);
        update_post_meta($download_id, 'edd_download_files', self::FILES);

        $this->assertSame('https://example.com/docs.pdf', (new SoftwareLicensing())->getFileUrl($download_id));
    }

    public function testNoFilesOrVersion(): void
    {
        $download_id = self::factory()->post->create(['post_type' => 'download']);
        $licensing = new SoftwareLicensing();

        $this->assertSame('', $licensing->getVersion($download_id));
        $this->assertSame('', $licensing->getFileUrl($download_id));
    }
}
