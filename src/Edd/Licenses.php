<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Edd;

use SensitiveParameter;
use function array_filter;
use function array_unique;
use function array_values;
use function edd_software_licensing;
use function function_exists;
use function in_array;
use function is_int;
use function is_numeric;
use function is_object;
use function is_string;
use function strtotime;
use function time;

/**
 * Looks up EDD Software Licensing licenses and decides which downloads they cover.
 * @package TheFrosty\SatisPressEddLicensing\Edd
 */
class Licenses
{

    /**
     * License statuses that grant access: `active` (activated on a site) and `inactive` (not yet activated).
     * Expired and revoked (`disabled`) licenses are refused.
     */
    public const array VALID_STATUSES = ['active', 'inactive'];

    /**
     * Find a license by its key.
     * @param string $key License key.
     * @return object|null The `EDD_SL_License`, or null when there's none.
     */
    public function find(#[SensitiveParameter] string $key): ?object
    {
        if ($key === '' || !function_exists('edd_software_licensing')) {
            return null;
        }

        $license = edd_software_licensing()->get_license($key, true);

        return is_object($license) ? $license : null;
    }

    /**
     * Whether the license grants access: an allowed status, and not past its expiration date.
     * @param object $license An `EDD_SL_License`.
     * @return bool
     */
    public function isValid(object $license): bool
    {
        if (!in_array((string)($license->status ?? ''), self::VALID_STATUSES, true)) {
            return false;
        }

        // The status is only updated by EDD's daily cron, so check the date too.
        return !$this->isPastExpiration($license);
    }

    /**
     * IDs of the downloads the license covers: its own, and its valid bundle children's.
     * @param object $license An `EDD_SL_License`.
     * @return int[]
     */
    public function getDownloadIds(object $license): array
    {
        $ids = [(int)($license->download_id ?? 0)];

        foreach ((array)($license->child_licenses ?? []) as $child) {
            $child = $this->resolveChild($child);

            if ($child !== null && $this->isValid($child)) {
                $ids[] = (int)($child->download_id ?? 0);
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }

    /**
     * Whether a license that isn't lifetime is past its `expiration` (a timestamp, or a date string).
     * @param object $license An `EDD_SL_License`.
     * @return bool
     */
    protected function isPastExpiration(object $license): bool
    {
        if (!empty($license->is_lifetime) || empty($license->expiration)) {
            return false;
        }

        $expiration = is_numeric($license->expiration)
            ? (int)$license->expiration
            : strtotime((string)$license->expiration);

        return $expiration !== false && $expiration < time();
    }

    /**
     * Child licenses can be license objects, IDs or keys.
     * @param mixed $child Child license.
     * @return object|null
     */
    protected function resolveChild(mixed $child): ?object
    {
        if (is_object($child)) {
            return $child;
        }

        if (!function_exists('edd_software_licensing') || (!is_int($child) && !is_string($child))) {
            return null;
        }

        $license = edd_software_licensing()->get_license($child, is_string($child));

        return is_object($license) ? $license : null;
    }
}
