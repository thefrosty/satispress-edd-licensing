<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Contract;

use EDD_SL_License;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeSoftwareLicensing;
use WP_UnitTestCase;

/**
 * Checks the plugin's assumptions against the real EDD Software Licensing.
 *
 * Software Licensing is a paid plugin, so these tests are skipped in CI. Run them on a machine that has it:
 * `EDD_SL_PLUGIN_FILE=/path/to/edd-software-licensing/edd-software-licenses.php composer phpunit`
 * @package TheFrosty\Tests\SatisPressEddLicensing\Contract
 */
class SoftwareLicensingContractTest extends WP_UnitTestCase
{

    private Licenses $licenses;

    public function set_up(): void
    {
        parent::set_up();

        if (!class_exists(EDD_SL_License::class) || edd_software_licensing() instanceof FakeSoftwareLicensing) {
            $this->markTestSkipped('EDD Software Licensing is not loaded; set EDD_SL_PLUGIN_FILE to run these.');
        }

        $this->licenses = new Licenses();
    }

    public function testNewLicenseIsFoundByKeyAndValid(): void
    {
        $download_id = $this->createDownload();
        $license = $this->createLicense($download_id);

        $found = $this->licenses->find((string)$license->key);

        $this->assertIsObject($found);
        $this->assertSame($download_id, (int)$found->download_id);
        $this->assertContains($found->status, Licenses::VALID_STATUSES, 'A new license has a status that grants access.');
        $this->assertTrue($this->licenses->isValid($found));
        $this->assertSame([$download_id], $this->licenses->getDownloadIds($found));
    }

    public function testDisabledLicenseIsRefused(): void
    {
        $license = $this->createLicense($this->createDownload());
        $license->disable();

        $found = $this->licenses->find((string)$license->key);

        $this->assertSame('disabled', $found->status);
        $this->assertFalse($this->licenses->isValid($found));
    }

    public function testLicensePastItsExpirationDateIsRefused(): void
    {
        $license = $this->createLicense($this->createDownload(), ['expiration_date' => time() - DAY_IN_SECONDS]);

        $this->assertFalse($this->licenses->isValid($this->licenses->find((string)$license->key)));
    }

    public function testLifetimeLicenseIsValid(): void
    {
        $license = $this->createLicense($this->createDownload(), ['is_lifetime' => true]);

        $this->assertTrue($this->licenses->isValid($this->licenses->find((string)$license->key)));
    }

    public function testBundleChildrenAddTheirDownloads(): void
    {
        $bundle_id = $this->createDownload();
        $child_id = $this->createDownload();
        $parent = $this->createLicense($bundle_id);
        $this->createLicense($child_id, ['parent_license_id' => $parent->ID]);

        $found = $this->licenses->find((string)$parent->key);

        $this->assertNotEmpty($found->child_licenses, 'child_licenses lists the bundle\'s licenses.');
        $this->assertContains($child_id, $this->licenses->getDownloadIds($found));
    }

    private function createDownload(): int
    {
        $download_id = self::factory()->post->create(['post_type' => 'download', 'post_status' => 'publish']);
        update_post_meta($download_id, '_edd_sl_enabled', 1);

        return $download_id;
    }

    /**
     * Create a license for an order, with the documented `EDD_SL_License::create()`.
     * @param array<string, mixed> $options Options: parent_license_id, activation_limit, license_length,
     *     expiration_date, is_lifetime.
     */
    private function createLicense(int $download_id, array $options = []): EDD_SL_License
    {
        $order_id = edd_add_order(['email' => 'customer@example.org', 'status' => 'complete']);
        $license = new EDD_SL_License();
        $license->create($download_id, $order_id, false, 0, $options);

        return $license;
    }
}
