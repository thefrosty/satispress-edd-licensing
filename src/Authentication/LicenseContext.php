<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Authentication;

use function array_map;
use function array_values;

/**
 * The downloads the current request's license covers, set when a license key authenticates.
 * @package TheFrosty\SatisPressEddLicensing\Authentication
 */
class LicenseContext
{

    /**
     * Covered download IDs, or null before a license authenticates.
     * @var int[]|null
     */
    private ?array $download_ids = null;

    /**
     * Grant this request access to the downloads.
     * @param int[] $download_ids Download IDs the license covers.
     */
    public function grant(array $download_ids): void
    {
        $this->download_ids = array_values(array_map('intval', $download_ids));
    }

    /**
     * Whether a license authenticated this request.
     * @return bool
     */
    public function isGranted(): bool
    {
        return $this->download_ids !== null;
    }

    /**
     * Download IDs the license covers.
     * @return int[]
     */
    public function getDownloadIds(): array
    {
        return $this->download_ids ?? [];
    }
}
