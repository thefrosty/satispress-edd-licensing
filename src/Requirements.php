<?php

declare(strict_types=1);

namespace TheFrosty\SatisPressEddLicensing;

use function __;
use function array_find;
use function constant;
use function defined;
use function function_exists;
use function sprintf;
use function version_compare;

/**
 * Checks that SatisPress, Easy Digital Downloads and Software Licensing are active.
 *
 * WordPress' `Requires Plugins` header only enforces SatisPress: EDD and EDD Pro install under
 * different folder names, and Software Licensing is a separate paid plugin.
 * @package TheFrosty\SatisPressEddLicensing
 */
class Requirements
{

    /**
     * Oldest supported SatisPress version. Its pre-releases are supported too.
     */
    public const string MINIMUM_SATISPRESS_VERSION = '5.0.0';

    /**
     * Suffix that sorts before every pre-release of a version, such as 5.0.0-RC1, which PHP sorts before 5.0.0.
     */
    private const string PRE_RELEASE_SUFFIX = '-dev';

    /**
     * Constant with Software Licensing's version.
     */
    private const string SOFTWARE_LICENSING_CONSTANT = 'EDD_SL_VERSION';

    /**
     * Constants with SatisPress' version. The second one is SatisPress 4's, for the message to update.
     */
    private const array VERSION_CONSTANTS = ['TheFrosty\SatisPress\VERSION', 'SatisPress\VERSION'];

    /**
     * The plugins that aren't active, or too old. This can be translated, so don't call it before the `init` action.
     * @return string[]
     */
    public function getUnmet(): array
    {
        $unmet = [];
        $version = $this->getSatisPressVersion();

        if ($version === null) {
            $unmet[] = 'SatisPress';
        } elseif (!$this->isSupportedVersion($version)) {
            $unmet[] = sprintf(
                /* translators: 1: Required SatisPress version, 2: Installed SatisPress version. */
                __('SatisPress %1$s or later (you have %2$s)', 'satispress-edd-licensing'),
                self::MINIMUM_SATISPRESS_VERSION,
                $version
            );
        }

        if (!$this->isEasyDigitalDownloadsActive()) {
            $unmet[] = 'Easy Digital Downloads';
        }

        if (!$this->isSoftwareLicensingActive()) {
            $unmet[] = 'EDD Software Licensing';
        }

        return $unmet;
    }

    /**
     * Whether every requirement is met.
     * @return bool
     */
    public function areMet(): bool
    {
        $version = $this->getSatisPressVersion();

        return $version !== null
            && $this->isSupportedVersion($version)
            && $this->isEasyDigitalDownloadsActive()
            && $this->isSoftwareLicensingActive();
    }

    /**
     * The active SatisPress version, or null when SatisPress isn't loaded.
     * @return string|null
     */
    protected function getSatisPressVersion(): ?string
    {
        $constant = array_find(
            self::VERSION_CONSTANTS,
            static fn(string $name): bool => defined($name)
        );

        return $constant === null ? null : (string)constant($constant);
    }

    /**
     * Whether Easy Digital Downloads (or EDD Pro) is active.
     * @return bool
     */
    protected function isEasyDigitalDownloadsActive(): bool
    {
        return function_exists('EDD');
    }

    /**
     * Whether EDD Software Licensing is active. It only adds its functions on `plugins_loaded` priority 10, after this
     * is checked, so look for the constant from its main file.
     * @return bool
     */
    protected function isSoftwareLicensingActive(): bool
    {
        return defined(self::SOFTWARE_LICENSING_CONSTANT);
    }

    /**
     * Whether a SatisPress version is new enough.
     * @param string $version SatisPress version.
     * @return bool
     */
    private function isSupportedVersion(string $version): bool
    {
        return version_compare($version, self::MINIMUM_SATISPRESS_VERSION . self::PRE_RELEASE_SUFFIX, '>=');
    }
}
