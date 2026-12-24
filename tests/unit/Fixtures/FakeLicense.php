<?php

declare(strict_types=1);

namespace TheFrosty\Tests\SatisPressEddLicensing\Fixtures;

/**
 * Stand-in for `EDD_SL_License`, with the properties and method the plugin reads.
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
        public bool $expired = false,
        public int $ID = 0
    ) {
    }

    public function is_expired(): bool // phpcs:ignore
    {
        return $this->expired;
    }
}
