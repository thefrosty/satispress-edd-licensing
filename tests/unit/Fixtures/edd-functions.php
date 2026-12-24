<?php

declare(strict_types=1);

// phpcs:ignoreFile
/**
 * Stand-ins for the EDD Software Licensing functions the plugin calls, when the paid plugin isn't loaded.
 */

if (!function_exists('edd_software_licensing')) {
    /**
     * EDD Software Licensing's main instance.
     */
    function edd_software_licensing(): \TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeSoftwareLicensing
    {
        return new \TheFrosty\Tests\SatisPressEddLicensing\Fixtures\FakeSoftwareLicensing();
    }
}
