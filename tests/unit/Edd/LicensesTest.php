<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Edd;

use PHPUnit\Framework\Attributes\DataProvider;
use TheFrosty\SatisPressEddLicensing\Edd\Licenses;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeLicense;
use TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeSoftwareLicensing;
use WP_UnitTestCase;

/**
 * Tests for license lookups, validity and covered downloads.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Edd
 */
class LicensesTest extends WP_UnitTestCase
{

    public function set_up(): void
    {
        parent::set_up();
        FakeSoftwareLicensing::requireStandIn($this);
    }

    public function tear_down(): void
    {
        FakeSoftwareLicensing::reset();
        parent::tear_down();
    }

    public function testFindsLicenseByKey(): void
    {
        $license = FakeSoftwareLicensing::add(new FakeLicense('abc123', 10));

        $this->assertSame($license, (new Licenses())->find('abc123'));
        $this->assertNull((new Licenses())->find('unknown'));
        $this->assertNull((new Licenses())->find(''));
    }

    public static function validityProvider(): array
    {
        $past = time() - DAY_IN_SECONDS;
        $future = time() + DAY_IN_SECONDS;

        return [
            'active' => ['active', $future, false, true],
            'inactive (not activated on a site)' => ['inactive', $future, false, true],
            'no expiration date' => ['active', 0, false, true],
            'expired' => ['expired', $future, false, false],
            'revoked' => ['disabled', $future, false, false],
            'active but past its expiration date' => ['active', $past, false, false],
            'past date as a string' => ['active', gmdate('Y-m-d H:i:s', $past), false, false],
            'lifetime with a past date' => ['active', $past, true, true],
        ];
    }

    #[DataProvider('validityProvider')]
    public function testValidity(string $status, int|string $expiration, bool $lifetime, bool $valid): void
    {
        $license = new FakeLicense('key', 10, $status, [], $expiration, $lifetime);

        $this->assertSame($valid, (new Licenses())->isValid($license));
    }

    public function testCoveredDownloadsIncludeValidBundleChildren(): void
    {
        FakeSoftwareLicensing::add(new FakeLicense('child-by-key', 22));
        FakeSoftwareLicensing::add(new FakeLicense('child-by-id', 23, ID: 99));

        $bundle = new FakeLicense('bundle', 10, child_licenses: [
            new FakeLicense('child-object', 21),
            new FakeLicense('child-expired', 24, 'expired'),
            'child-by-key',
            99,
            'missing-child',
        ]);

        $this->assertSame([10, 21, 22, 23], (new Licenses())->getDownloadIds($bundle));
    }
}
