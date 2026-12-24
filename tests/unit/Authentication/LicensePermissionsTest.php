<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Authentication;

use SatisPress\Capabilities;
use SatisPress\Package;
use SatisPress\PackageFactory;
use TheFrosty\SatisPressEddLicensing\Authentication\LicenseContext;
use TheFrosty\SatisPressEddLicensing\Authentication\LicensePermissions;
use TheFrosty\SatisPressEddLicensing\Authentication\ServiceUser;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerSettings;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\PackageTestTrait;
use WP_UnitTestCase;

/**
 * Tests for limiting a license key request to the packages its license covers.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Authentication
 */
class LicensePermissionsTest extends WP_UnitTestCase
{

    use PackageTestTrait;

    private LicenseContext $context;

    private ServiceUser $user;

    private int $covered_id;

    public function set_up(): void
    {
        parent::set_up();
        $this->setUpPackages();

        $this->covered_id = $this->createDownload(['post_name' => 'covered-plugin']);
        $this->createDownload(['post_name' => 'other-plugin']);

        $this->context = new LicenseContext();
        $this->user = new ServiceUser();
        (new LicensePermissions($this->context, $this->user, new ComposerDownloads(new ComposerSettings())))
            ->addHooks();
    }

    public function tear_down(): void
    {
        $this->tearDownPackages();
        parent::tear_down();
    }

    public function testLicensedRequestCanReachOnlyCoveredPackages(): void
    {
        $this->context->grant([$this->covered_id]);
        wp_set_current_user($this->user->getId());

        $this->assertTrue(current_user_can(Capabilities::VIEW_PACKAGES));
        $this->assertTrue(current_user_can(Capabilities::DOWNLOAD_PACKAGES));

        foreach ([Capabilities::VIEW_PACKAGE, Capabilities::DOWNLOAD_PACKAGE] as $cap) {
            $this->assertTrue(current_user_can($cap, $this->getPackage('covered-plugin')), $cap);
            $this->assertFalse(current_user_can($cap, $this->getPackage('other-plugin')), $cap);
            $this->assertFalse(current_user_can($cap, $this->getPackage('installed-plugin')), $cap);
        }
    }

    public function testServiceUserHasNoAccessWithoutALicense(): void
    {
        wp_set_current_user($this->user->getId());

        $this->assertFalse(current_user_can(Capabilities::VIEW_PACKAGES));
        $this->assertFalse(current_user_can(Capabilities::VIEW_PACKAGE, $this->getPackage('covered-plugin')));
    }

    public function testOtherUsersAreUnaffected(): void
    {
        $this->user->getId();
        $this->context->grant([$this->covered_id]);
        wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));

        $this->assertFalse(current_user_can(Capabilities::VIEW_PACKAGES));
    }

    private function getPackage(string $slug): Package
    {
        return (new PackageFactory($this->getReleaseManager()))->create('plugin')
            ->set_slug($slug)
            ->set_installed(false)
            ->build();
    }
}
