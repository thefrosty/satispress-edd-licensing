<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Fixtures;

/**
 * Stand-in for the object `edd_software_licensing()` returns: looks up the licenses a test registers.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Fixtures
 */
class FakeSoftwareLicensing
{

    /**
     * @var FakeLicense[]
     */
    public static array $licenses = [];

    public static function add(FakeLicense $license): FakeLicense
    {
        self::$licenses[] = $license;

        return $license;
    }

    public static function reset(): void
    {
        self::$licenses = [];
    }

    /**
     * Like `EDD_Software_Licensing::get_license()`: by ID, or by key when `$by_key` is true.
     */
    public function get_license(int|string $id_or_key, bool $by_key = false): FakeLicense|false // phpcs:ignore
    {
        foreach (self::$licenses as $license) {
            if ($by_key ? $license->key === $id_or_key : $license->ID === (int)$id_or_key) {
                return $license;
            }
        }

        return false;
    }
}
