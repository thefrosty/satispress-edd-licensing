<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Fixtures;

/**
 * Stand-in for `EDD_SL_License`, with the documented properties the plugin reads.
 * @package TheFrosty\Tests\SatisPressEddLicensing\Fixtures
 */
class FakeLicense
{

    /**
     * @param array<int, object|int|string> $child_licenses
     */
    public function __construct(
        public string $key,
        public int $download_id,
        public string $status = 'active',
        public array $child_licenses = [],
        public int|string $expiration = 0,
        public bool $is_lifetime = false,
        public int $ID = 0
    ) {
    }
}
