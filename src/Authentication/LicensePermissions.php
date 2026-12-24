<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing\Authentication;

use TheFrosty\SatisPress\Capabilities;
use TheFrosty\SatisPress\Package;
use TheFrosty\SatisPressEddLicensing\Edd\ComposerDownloads;
use TheFrosty\WpUtilities\Plugin\AbstractHookProvider;
use WP_User;
use function array_flip;
use function array_intersect_key;
use function array_values;
use function in_array;

/**
 * Lets a license key request see and download only the packages its license covers.
 *
 * Applies to the service user only after a license authenticated the request, and nothing is saved to the user.
 * @package TheFrosty\SatisPressEddLicensing\Authentication
 */
class LicensePermissions extends AbstractHookProvider
{

    /**
     * Per-package capabilities and the primitive capability each maps to when the package is covered.
     */
    public const array PACKAGE_CAPABILITIES = [
        Capabilities::DOWNLOAD_PACKAGE => Capabilities::DOWNLOAD_PACKAGES,
        Capabilities::VIEW_PACKAGE => Capabilities::VIEW_PACKAGES,
    ];

    /**
     * Covered package slugs, worked out once per request.
     * @var string[]|null
     */
    private ?array $slugs = null;

    /**
     * LicensePermissions constructor.
     * @param LicenseContext $context The request's license context.
     * @param ServiceUser $user The user license key requests act as.
     * @param ComposerDownloads $downloads Finds the served downloads.
     */
    public function __construct(
        private readonly LicenseContext $context,
        private readonly ServiceUser $user,
        private readonly ComposerDownloads $downloads
    ) {
    }

    /**
     * Add class hooks.
     */
    public function addHooks(): void
    {
        $this->addFilter('user_has_cap', [$this, 'grantRepositoryAccess'], 10, 4);
        // After SatisPress maps its meta capabilities (priority 10).
        $this->addFilter('map_meta_cap', [$this, 'mapPackageCapability'], 20, 4);
    }

    /**
     * Give the licensed request SatisPress' view and download capabilities.
     * @param array<string, bool> $allcaps The user's capabilities.
     * @param string[] $caps Primitive capabilities being checked.
     * @param array $args The capability check's arguments.
     * @param WP_User $user The user.
     * @return array<string, bool>
     */
    protected function grantRepositoryAccess(array $allcaps, array $caps, array $args, WP_User $user): array
    {
        if ($this->appliesTo($user->ID)) {
            $allcaps[Capabilities::DOWNLOAD_PACKAGES] = true;
            $allcaps[Capabilities::VIEW_PACKAGES] = true;
        }

        return $allcaps;
    }

    /**
     * Allow viewing or downloading a package only when the license covers it.
     * @param string[] $caps Primitive capabilities required.
     * @param string $cap Capability being checked.
     * @param int $user_id User ID.
     * @param array $args The capability check's arguments; the package comes first.
     * @return string[]
     */
    protected function mapPackageCapability(array $caps, string $cap, int $user_id, array $args): array
    {
        if (!isset(self::PACKAGE_CAPABILITIES[$cap]) || !$this->appliesTo($user_id)) {
            return $caps;
        }

        $package = $args[0] ?? null;

        if ($package instanceof Package && in_array($package->getSlug(), $this->getCoveredSlugs(), true)) {
            return [self::PACKAGE_CAPABILITIES[$cap]];
        }

        return ['do_not_allow'];
    }

    /**
     * Whether a license authenticated this request as the service user.
     * @param int $user_id User ID.
     * @return bool
     */
    protected function appliesTo(int $user_id): bool
    {
        return $this->context->isGranted() && $this->user->is($user_id);
    }

    /**
     * Slugs of the served downloads the license covers.
     * @return string[]
     */
    protected function getCoveredSlugs(): array
    {
        $this->slugs ??= array_values(
            array_intersect_key($this->downloads->getSlugs(), array_flip($this->context->getDownloadIds()))
        );

        return $this->slugs;
    }
}
